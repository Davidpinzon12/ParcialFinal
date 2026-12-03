<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\JsonResponse;
use App\Helpers\Validator;
use App\Models\Incapacidad;
use App\Models\Seguimiento;
use App\Models\Usuario;
use Illuminate\Database\Capsule\Manager as Capsule;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * ── Controlador de seguimiento y trazabilidad ──
 */
final class SeguimientoController
{
    /**
     * ── Listar seguimientos ──
     */
    public function index(Request $request, Response $response): Response
    {
        $f = $request->getQueryParams();
        $consulta = Seguimiento::query();

        if (!empty($f['incapacidad_id'])) {
            $consulta->where('incapacidad_id', (int) $f['incapacidad_id']);
        }
        if (!empty($f['estado'])) {
            $consulta->where('estado', $f['estado']);
        }
        if (!empty($f['usuario'])) {
            $consulta->where('usuario_responsable', $f['usuario']);
        }

        $seguimientos = $consulta->orderByDesc('fecha')->orderByDesc('id')->get();

        return JsonResponse::success($response, "Se encontraron {$seguimientos->count()} seguimiento(s)", $seguimientos);
    }

    /**
     * ── Historial completo de una incapacidad ──
     */
    public function historial(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];
        $incapacidad = Incapacidad::find($id);
        if ($incapacidad === null) {
            return JsonResponse::error($response, "La incapacidad #{$id} no existe", 404);
        }

        $seguimientos = Seguimiento::where('incapacidad_id', $id)->orderBy('fecha')->orderBy('id')->get();

        // ── Detección de cambios de estado ──
        $anterior = null;
        $historial = [];
        foreach ($seguimientos as $seguimiento) {
            $item = $seguimiento->toArray();
            $item['estado_anterior'] = $anterior;
            $item['cambio_estado'] = $anterior !== $seguimiento->estado;
            $historial[] = $item;
            $anterior = $seguimiento->estado;
        }

        return JsonResponse::success($response, 'Historial de la incapacidad', [
            'incapacidad' => $incapacidad,
            'historial'   => $historial,
            'resumen'     => [
                'total_registros' => count($historial),
                'cambios_estado'  => count(array_filter($historial, fn ($h) => $h['cambio_estado'])),
                'estado_actual'   => $incapacidad->estado,
                'ultimo_registro' => $historial === [] ? null : end($historial)['fecha'],
            ],
        ]);
    }

    /**
     * ── Registrar seguimiento ──
     */
    public function store(Request $request, Response $response): Response
    {
        $entrada = (array) ($request->getParsedBody() ?? []);

        return $this->registrar($entrada, $request, $response, 201);
    }

    /**
     * ── Actualizar estado de una incapacidad ──
     */
    public function actualizarEstado(Request $request, Response $response, array $args): Response
    {
        $entrada = (array) ($request->getParsedBody() ?? []);
        $estado = (string) ($entrada['estado'] ?? '');
        $comentario = trim((string) ($entrada['comentario'] ?? ''));

        return $this->registrar([
            'incapacidad_id' => (int) $args['id'],
            'fecha'          => Validator::hoy(),
            'estado'         => $estado,
            'comentario'     => $comentario !== '' ? $comentario : 'Cambio de estado a «' . (Seguimiento::ESTADOS[$estado] ?? $estado) . '»',
        ], $request, $response, 200);
    }

    // ── Lógica común de registro (validaciones + guardado) ──
    private function registrar(array $d, Request $request, Response $response, int $statusExito): Response
    {
        /** @var Usuario $usuarioSesion */
        $usuarioSesion = $request->getAttribute('usuario');
        $responsable = trim((string) ($d['usuario_responsable'] ?? $usuarioSesion->usuario));
        $comentario = trim((string) ($d['comentario'] ?? ''));
        $fecha = trim((string) ($d['fecha'] ?? ''));
        $estado = trim((string) ($d['estado'] ?? ''));
        $incapacidadId = (int) ($d['incapacidad_id'] ?? 0);

        // ── Validaciones de formato: no permitir seguimientos vacíos ──
        $errores = [];
        if ($incapacidadId <= 0) {
            $errores['incapacidad_id'] = 'Seleccione la incapacidad asociada';
        }
        if ($comentario === '') {
            $errores['comentario'] = 'El comentario del seguimiento no puede estar vacío';
        } elseif (mb_strlen($comentario) < 5) {
            $errores['comentario'] = 'El comentario debe tener al menos 5 caracteres';
        }
        if (!Validator::fechaValida($fecha)) {
            $errores['fecha'] = 'La fecha no es válida (AAAA-MM-DD)';
        } elseif ($fecha > Validator::hoy()) {
            $errores['fecha'] = 'La fecha del seguimiento no puede ser futura';
        }
        if (!array_key_exists($estado, Seguimiento::ESTADOS)) {
            $errores['estado'] = 'Seleccione un estado válido';
        }
        if ($errores !== []) {
            return JsonResponse::error($response, 'Revise los datos del seguimiento', 422, $errores);
        }

        // ── Validar usuario responsable ──
        $usuarioResponsable = Usuario::where('usuario', $responsable)->where('estado', 'activo')->first();
        if ($usuarioResponsable === null) {
            return JsonResponse::error($response, 'El usuario responsable no existe o está inactivo', 422, ['usuario_responsable' => 'Usuario no válido']);
        }

        // ── Validar existencia de la incapacidad ──
        $incapacidad = Incapacidad::find($incapacidadId);
        if ($incapacidad === null) {
            return JsonResponse::error($response, "La incapacidad #{$incapacidadId} no existe", 404, ['incapacidad_id' => 'Incapacidad no encontrada']);
        }

        // ── Reglas de negocio del flujo de estados ──
        $estadoAnterior = $incapacidad->estado;
        if ($estadoAnterior === 'finalizada' && $estado !== 'finalizada') {
            return JsonResponse::error($response, 'La incapacidad ya está finalizada; no se puede cambiar su estado', 422, ['estado' => 'Incapacidad cerrada']);
        }
        if ($estado === 'finalizada' && !in_array($estadoAnterior, ['aprobada', 'finalizada'], true)) {
            return JsonResponse::error($response, 'Solo una incapacidad aprobada puede pasar a «Finalizada»', 422, ['estado' => 'Transición no permitida']);
        }

        // ── Guardado del seguimiento y actualización del estado ──
        $seguimiento = Capsule::connection()->transaction(function () use ($incapacidad, $incapacidadId, $fecha, $comentario, $estado, $responsable, $estadoAnterior) {
            $nuevo = Seguimiento::create([
                'incapacidad_id'      => $incapacidadId,
                'fecha'               => $fecha,
                'comentario'          => $comentario,
                'estado'              => $estado,
                'usuario_responsable' => $responsable,
            ]);

            if ($estadoAnterior !== $estado) {
                $incapacidad->estado = $estado;
                $incapacidad->save();
            }

            return $nuevo;
        });

        $cambio = $estadoAnterior !== $estado;
        $mensaje = $cambio
            ? sprintf('Seguimiento registrado. Estado: %s → %s', Seguimiento::ESTADOS[$estadoAnterior] ?? $estadoAnterior, Seguimiento::ESTADOS[$estado])
            : 'Seguimiento registrado correctamente';

        return JsonResponse::success($response, $mensaje, [
            'seguimiento'        => $seguimiento->fresh(),
            'estado_anterior'    => $estadoAnterior,
            'estado_actual'      => $estado,
            'estado_actualizado' => $cambio,
        ], $statusExito);
    }
}
