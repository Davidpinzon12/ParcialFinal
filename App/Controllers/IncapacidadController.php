<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\JsonResponse;
use App\Helpers\Validator;
use App\Models\Empleado;
use App\Models\Incapacidad;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * ── Controlador de incapacidades médicas ──
 * Implementa el requerimiento 8.3.1: registrar, consultar, editar y finalizar
 * incapacidades, con las validaciones obligatorias:
 *   - No permitir fechas inválidas.
 *   - La fecha fin no puede ser menor a la fecha inicio.
 *   - Validar existencia del empleado.
 *   - No permitir incapacidades duplicadas para el mismo rango de fechas.
 * y el cálculo automático de la cantidad total de días.
 */
final class IncapacidadController
{
    // ── Campos obligatorios para registrar ──
    private const CAMPOS = [
        'empleado_id'         => 'Empleado',
        'fecha_inicio'        => 'Fecha de inicio',
        'fecha_fin'           => 'Fecha de fin',
        'tipo'                => 'Tipo de incapacidad',
        'diagnostico_general' => 'Diagnóstico general',
        'entidad_medica'      => 'Entidad médica',
    ];

    /**
     * ── Listar y buscar incapacidades ──
     * Filtros opcionales (se pueden combinar):
     *   ?empleado_id=1             → por empleado
     *   ?empleado=carlos           → por nombre o documento del empleado
     *   ?fecha=2026-06-03          → incapacidades vigentes en esa fecha
     *   ?fecha_desde=&fecha_hasta= → incapacidades que se cruzan con el rango
     *   ?estado=aprobada           → por estado
     *   ?tipo=licencia_medica      → por tipo
     */
    public function index(Request $request, Response $response): Response
    {
        $f = $request->getQueryParams();
        $consulta = Incapacidad::query();

        if (!empty($f['empleado_id'])) {
            $consulta->where('empleado_id', (int) $f['empleado_id']);
        }

        // ── Búsqueda por nombre o documento del empleado ──
        // Se consultan los ids en db_empleados (conexión de lectura) y luego se
        // filtran las incapacidades con WHERE empleado_id IN (...).
        if (!empty($f['empleado'])) {
            $texto = '%' . trim((string) $f['empleado']) . '%';
            $ids = Empleado::where('documento', 'like', $texto)
                ->orWhere('nombres', 'like', $texto)
                ->orWhere('apellidos', 'like', $texto)
                ->pluck('id');
            $consulta->whereIn('empleado_id', $ids);
        }

        // ── Búsqueda por fecha ──
        if (!empty($f['fecha'])) {
            if (!Validator::fechaValida($f['fecha'])) {
                return JsonResponse::error($response, 'La fecha de búsqueda no es válida', 422, ['fecha' => 'Use el formato AAAA-MM-DD']);
            }
            $consulta->where('fecha_inicio', '<=', $f['fecha'])->where('fecha_fin', '>=', $f['fecha']);
        }
        if (!empty($f['fecha_desde']) && Validator::fechaValida($f['fecha_desde'])) {
            $consulta->where('fecha_fin', '>=', $f['fecha_desde']);
        }
        if (!empty($f['fecha_hasta']) && Validator::fechaValida($f['fecha_hasta'])) {
            $consulta->where('fecha_inicio', '<=', $f['fecha_hasta']);
        }

        if (!empty($f['estado'])) {
            $consulta->where('estado', $f['estado']);
        }
        if (!empty($f['tipo'])) {
            $consulta->where('tipo', $f['tipo']);
        }

        $incapacidades = $consulta->orderByDesc('fecha_inicio')->orderByDesc('id')->get();

        return JsonResponse::success($response, "Se encontraron {$incapacidades->count()} incapacidad(es)", $incapacidades);
    }

    // ── Catálogos de tipos y estados (para llenar listas en el frontend) ──
    public function catalogos(Request $request, Response $response): Response
    {
        return JsonResponse::success($response, 'Catálogos de incapacidades', [
            'tipos'   => Incapacidad::TIPOS,
            'estados' => Incapacidad::ESTADOS,
        ]);
    }

    // ── Consultar una incapacidad por id ──
    public function show(Request $request, Response $response, array $args): Response
    {
        $incapacidad = Incapacidad::find((int) $args['id']);
        if ($incapacidad === null) {
            return JsonResponse::error($response, 'La incapacidad no existe', 404);
        }

        return JsonResponse::success($response, 'Incapacidad encontrada', $incapacidad);
    }

    /**
     * ── Registrar incapacidad ──
     * Pasos: validar campos y fechas → validar que el empleado exista y esté activo
     * → verificar que no haya otra incapacidad en el mismo rango → calcular días →
     * guardar con estado inicial "registrada".
     */
    public function store(Request $request, Response $response): Response
    {
        $d = $this->limpiar((array) ($request->getParsedBody() ?? []));

        // ── Validaciones de campos y fechas ──
        $errores = Validator::requeridos($d, self::CAMPOS);
        if (!isset($errores['tipo']) && !array_key_exists($d['tipo'], Incapacidad::TIPOS)) {
            $errores['tipo'] = 'Tipo de incapacidad no válido';
        }
        if (!isset($errores['empleado_id']) && (int) $d['empleado_id'] <= 0) {
            $errores['empleado_id'] = 'Seleccione un empleado válido';
        }
        $errores += $this->validarFechas($d);
        if ($errores !== []) {
            return JsonResponse::error($response, 'Revise los datos de la incapacidad', 422, $errores);
        }

        // ── Validar existencia del empleado ──
        $empleado = Empleado::find((int) $d['empleado_id']);
        if ($empleado === null) {
            return JsonResponse::error($response, 'El empleado seleccionado no existe', 404, ['empleado_id' => 'El empleado no existe']);
        }
        if ($empleado->estado !== 'activo') {
            return JsonResponse::error($response, 'No se pueden registrar incapacidades a un empleado inactivo', 422, ['empleado_id' => 'El empleado está inactivo']);
        }

        // ── Evitar incapacidades duplicadas en el mismo rango ──
        $cruce = $this->buscarCruce((int) $d['empleado_id'], $d['fecha_inicio'], $d['fecha_fin']);
        if ($cruce !== null) {
            return JsonResponse::error($response, $this->mensajeCruce($cruce), 409, ['fecha_inicio' => 'Rango de fechas ocupado']);
        }

        // ── Cálculo automático de días y guardado ──
        $incapacidad = Incapacidad::create([
            'empleado_id'         => (int) $d['empleado_id'],
            'fecha_inicio'        => $d['fecha_inicio'],
            'fecha_fin'           => $d['fecha_fin'],
            'tipo'                => $d['tipo'],
            'diagnostico_general' => $d['diagnostico_general'],
            'entidad_medica'      => $d['entidad_medica'],
            'observaciones'       => ($d['observaciones'] ?? '') !== '' ? $d['observaciones'] : null,
            'dias_incapacidad'    => Incapacidad::calcularDias($d['fecha_inicio'], $d['fecha_fin']),
            'estado'              => 'registrada',
        ]);

        return JsonResponse::success($response, "Incapacidad registrada por {$incapacidad->dias_incapacidad} día(s)", $incapacidad->fresh(), 201);
    }

    /**
     * ── Editar incapacidad ──
     * Permite modificar fechas, observaciones y estado. Reglas de negocio:
     *   - Una incapacidad "finalizada" ya está cerrada y no se puede modificar.
     *   - Solo una incapacidad "aprobada" puede pasar a "finalizada".
     *   - Si cambian las fechas se recalculan los días y se revisan cruces.
     */
    public function update(Request $request, Response $response, array $args): Response
    {
        $incapacidad = Incapacidad::find((int) $args['id']);
        if ($incapacidad === null) {
            return JsonResponse::error($response, 'La incapacidad no existe', 404);
        }
        if ($incapacidad->estado === 'finalizada') {
            return JsonResponse::error($response, 'La incapacidad está finalizada y no admite cambios', 422);
        }

        // ── Combinar datos actuales con los recibidos ──
        $entrada = $this->limpiar((array) ($request->getParsedBody() ?? []));
        $d = [
            'fecha_inicio'  => $entrada['fecha_inicio'] ?? $incapacidad->getRawOriginal('fecha_inicio'),
            'fecha_fin'     => $entrada['fecha_fin'] ?? $incapacidad->getRawOriginal('fecha_fin'),
            'observaciones' => array_key_exists('observaciones', $entrada) ? $entrada['observaciones'] : $incapacidad->observaciones,
            'estado'        => $entrada['estado'] ?? $incapacidad->estado,
        ];

        $errores = $this->validarFechas($d);
        if (!array_key_exists($d['estado'], Incapacidad::ESTADOS)) {
            $errores['estado'] = 'Estado no válido';
        } elseif ($d['estado'] === 'finalizada' && $incapacidad->estado !== 'aprobada') {
            $errores['estado'] = 'Solo una incapacidad aprobada puede finalizarse';
        }
        if ($errores !== []) {
            return JsonResponse::error($response, 'Revise los datos de la incapacidad', 422, $errores);
        }

        $cruce = $this->buscarCruce((int) $incapacidad->empleado_id, $d['fecha_inicio'], $d['fecha_fin'], (int) $incapacidad->id);
        if ($cruce !== null) {
            return JsonResponse::error($response, $this->mensajeCruce($cruce), 409, ['fecha_inicio' => 'Rango de fechas ocupado']);
        }

        // ── Guardado con recálculo de días ──
        $incapacidad->fill([
            'fecha_inicio'     => $d['fecha_inicio'],
            'fecha_fin'        => $d['fecha_fin'],
            'observaciones'    => ($d['observaciones'] ?? '') !== '' ? $d['observaciones'] : null,
            'estado'           => $d['estado'],
            'dias_incapacidad' => Incapacidad::calcularDias($d['fecha_inicio'], $d['fecha_fin']),
        ])->save();

        return JsonResponse::success($response, 'Incapacidad actualizada correctamente', $incapacidad->fresh());
    }

    /**
     * ── Finalizar incapacidad ──
     * PATCH /incapacidades/{id}/finalizar. Solo aplica a incapacidades aprobadas,
     * porque una incapacidad registrada, en revisión o rechazada aún no ha sido
     * avalada por gestión humana.
     */
    public function finalizar(Request $request, Response $response, array $args): Response
    {
        $incapacidad = Incapacidad::find((int) $args['id']);
        if ($incapacidad === null) {
            return JsonResponse::error($response, 'La incapacidad no existe', 404);
        }
        if ($incapacidad->estado === 'finalizada') {
            return JsonResponse::error($response, 'La incapacidad ya se encuentra finalizada', 422);
        }
        if ($incapacidad->estado !== 'aprobada') {
            return JsonResponse::error($response, 'Solo las incapacidades aprobadas pueden finalizarse', 422);
        }

        $incapacidad->estado = 'finalizada';
        $incapacidad->save();

        return JsonResponse::success($response, 'Incapacidad finalizada correctamente', $incapacidad->fresh());
    }

    // ── Limpieza de datos de entrada ──
    private function limpiar(array $entrada): array
    {
        $permitidos = array_merge(array_keys(self::CAMPOS), ['observaciones', 'estado']);
        $datos = [];
        foreach ($permitidos as $campo) {
            if (array_key_exists($campo, $entrada)) {
                $datos[$campo] = is_string($entrada[$campo]) ? trim($entrada[$campo]) : $entrada[$campo];
            }
        }

        return $datos;
    }

    // ── Validación de fechas ──
    // 1. Ambas fechas deben existir en el calendario (formato AAAA-MM-DD).
    // 2. La fecha fin no puede ser menor que la fecha inicio.
    // 3. Límite razonable: una incapacidad no supera 540 días (18 meses).
    private function validarFechas(array $d): array
    {
        $errores = [];
        foreach (['fecha_inicio' => 'inicio', 'fecha_fin' => 'fin'] as $campo => $nombre) {
            if (isset($d[$campo]) && $d[$campo] !== '' && !Validator::fechaValida($d[$campo])) {
                $errores[$campo] = "La fecha de {$nombre} no es válida (AAAA-MM-DD)";
            }
        }
        if ($errores === [] && !empty($d['fecha_inicio']) && !empty($d['fecha_fin'])) {
            if ($d['fecha_fin'] < $d['fecha_inicio']) {
                $errores['fecha_fin'] = 'La fecha fin no puede ser menor a la fecha inicio';
            } elseif (Incapacidad::calcularDias($d['fecha_inicio'], $d['fecha_fin']) > 540) {
                $errores['fecha_fin'] = 'El periodo no puede superar 540 días';
            }
        }

        return $errores;
    }

    // ── Detección de incapacidades que se cruzan en fechas ──
    // Dos rangos [A_inicio, A_fin] y [B_inicio, B_fin] se cruzan cuando
    // A_inicio <= B_fin  Y  A_fin >= B_inicio. Las rechazadas no cuentan,
    // porque no tienen validez y el empleado puede volver a radicarlas.
    private function buscarCruce(int $empleadoId, string $inicio, string $fin, ?int $excluirId = null): ?Incapacidad
    {
        return Incapacidad::where('empleado_id', $empleadoId)
            ->where('estado', '!=', 'rechazada')
            ->where('fecha_inicio', '<=', $fin)
            ->where('fecha_fin', '>=', $inicio)
            ->when($excluirId !== null, fn ($q) => $q->where('id', '!=', $excluirId))
            ->first();
    }

    // ── Mensaje descriptivo del cruce encontrado ──
    private function mensajeCruce(Incapacidad $cruce): string
    {
        return sprintf(
            'El empleado ya tiene la incapacidad #%d del %s al %s que se cruza con esas fechas',
            $cruce->id,
            $cruce->getRawOriginal('fecha_inicio'),
            $cruce->getRawOriginal('fecha_fin')
        );
    }
}
