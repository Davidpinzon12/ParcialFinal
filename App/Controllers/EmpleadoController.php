<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\JsonResponse;
use App\Helpers\Validator;
use App\Models\Empleado;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * ── Controlador de empleados ──
 * Implementa el requerimiento 8.2.1: crear, editar, consultar y cambiar estado de
 * empleados, aplicando las validaciones obligatorias:
 *   - No permitir documentos duplicados.   - No permitir correos duplicados.
 *   - Validar campos obligatorios.         - No permitir fechas inválidas.
 */
final class EmpleadoController
{
    // ── Campos del formulario y sus etiquetas (para mensajes de error) ──
    private const CAMPOS = [
        'nombres'       => 'Nombres',
        'apellidos'     => 'Apellidos',
        'documento'     => 'Documento de identificación',
        'correo'        => 'Correo electrónico',
        'telefono'      => 'Teléfono',
        'cargo'         => 'Cargo',
        'area'          => 'Área',
        'fecha_ingreso' => 'Fecha de ingreso',
    ];

    private const ESTADOS = ['activo', 'inactivo'];

    /**
     * ── Listar y buscar empleados ──
     * GET /empleados admite filtros opcionales por query string:
     *   ?documento=1000   → documentos que empiezan por ese valor
     *   ?area=Tecnologia  → empleados de un área
     *   ?estado=activo    → empleados activos o inactivos
     *   ?buscar=laura     → coincidencia en nombres, apellidos o correo
     * Los filtros se pueden combinar; Eloquent agrega un WHERE por cada uno.
     */
    public function index(Request $request, Response $response): Response
    {
        $filtros = $request->getQueryParams();
        $consulta = Empleado::query();

        if (!empty($filtros['documento'])) {
            $consulta->where('documento', 'like', trim((string) $filtros['documento']) . '%');
        }
        if (!empty($filtros['area'])) {
            $consulta->where('area', trim((string) $filtros['area']));
        }
        if (!empty($filtros['estado'])) {
            $consulta->where('estado', $filtros['estado']);
        }
        if (!empty($filtros['buscar'])) {
            $texto = '%' . trim((string) $filtros['buscar']) . '%';
            // La función anónima agrupa las condiciones entre paréntesis:
            // WHERE (nombres LIKE ? OR apellidos LIKE ? OR correo LIKE ?)
            $consulta->where(function ($q) use ($texto): void {
                $q->where('nombres', 'like', $texto)
                    ->orWhere('apellidos', 'like', $texto)
                    ->orWhere('correo', 'like', $texto);
            });
        }

        $empleados = $consulta->orderBy('apellidos')->orderBy('nombres')->get();

        return JsonResponse::success($response, "Se encontraron {$empleados->count()} empleado(s)", $empleados);
    }

    // ── Listado de áreas existentes (para los filtros del frontend) ──
    public function areas(Request $request, Response $response): Response
    {
        $areas = Empleado::query()->distinct()->orderBy('area')->pluck('area');

        return JsonResponse::success($response, 'Áreas registradas', $areas);
    }

    // ── Consultar un empleado por id ──
    public function show(Request $request, Response $response, array $args): Response
    {
        $empleado = Empleado::find((int) $args['id']);
        if ($empleado === null) {
            return JsonResponse::error($response, 'El empleado no existe', 404);
        }

        return JsonResponse::success($response, 'Empleado encontrado', $empleado);
    }

    /**
     * ── Crear empleado ──
     * 1. Limpia los datos (espacios, correo en minúsculas).
     * 2. Valida formato y obligatoriedad (422 si hay errores).
     * 3. Verifica duplicados de documento y correo (409 Conflict).
     * 4. Guarda con estado "activo" y responde 201 Created.
     */
    public function store(Request $request, Response $response): Response
    {
        $datos = $this->limpiar((array) ($request->getParsedBody() ?? []));

        $errores = $this->validar($datos);
        if ($errores !== []) {
            return JsonResponse::error($response, 'Revise los datos del empleado', 422, $errores);
        }

        $duplicados = $this->buscarDuplicados($datos);
        if ($duplicados !== []) {
            return JsonResponse::error($response, 'Ya existe un empleado con esos datos', 409, $duplicados);
        }

        $empleado = Empleado::create($datos + ['estado' => 'activo']);

        return JsonResponse::success($response, 'Empleado registrado correctamente', $empleado->fresh(), 201);
    }

    /**
     * ── Editar empleado ──
     * Permite modificar información personal, cargo, área y estado. Se combinan los
     * datos actuales con los recibidos para validar el registro completo, y al
     * buscar duplicados se excluye al propio empleado.
     */
    public function update(Request $request, Response $response, array $args): Response
    {
        $empleado = Empleado::find((int) $args['id']);
        if ($empleado === null) {
            return JsonResponse::error($response, 'El empleado no existe', 404);
        }

        // getAttributes() devuelve los valores "crudos" de la fila (fechas como texto).
        $actuales = array_intersect_key($empleado->getAttributes(), self::CAMPOS + ['estado' => true]);
        $datos = array_merge($actuales, $this->limpiar((array) ($request->getParsedBody() ?? [])));

        $errores = $this->validar($datos);
        if ($errores !== []) {
            return JsonResponse::error($response, 'Revise los datos del empleado', 422, $errores);
        }

        $duplicados = $this->buscarDuplicados($datos, (int) $empleado->id);
        if ($duplicados !== []) {
            return JsonResponse::error($response, 'Ya existe otro empleado con esos datos', 409, $duplicados);
        }

        $empleado->fill($datos)->save();

        return JsonResponse::success($response, 'Empleado actualizado correctamente', $empleado->fresh());
    }

    /**
     * ── Cambiar estado (Activo / Inactivo) ──
     * PATCH /empleados/{id}/estado con cuerpo {"estado": "inactivo"}.
     */
    public function cambiarEstado(Request $request, Response $response, array $args): Response
    {
        $empleado = Empleado::find((int) $args['id']);
        if ($empleado === null) {
            return JsonResponse::error($response, 'El empleado no existe', 404);
        }

        $estado = strtolower(trim((string) (((array) $request->getParsedBody())['estado'] ?? '')));
        if (!in_array($estado, self::ESTADOS, true)) {
            return JsonResponse::error($response, 'Estado no válido', 422, ['estado' => 'Use "activo" o "inactivo"']);
        }

        if ($empleado->estado === $estado) {
            return JsonResponse::success($response, "El empleado ya se encontraba {$estado}", $empleado);
        }

        $empleado->estado = $estado;
        $empleado->save();

        return JsonResponse::success($response, "{$empleado->nombre_completo} ahora está {$estado}", $empleado->fresh());
    }

    // ── Limpieza de datos de entrada ──
    // Solo se aceptan columnas conocidas (evita que se envíen campos no
    // permitidos), se quitan espacios sobrantes y el correo se guarda en minúsculas.
    private function limpiar(array $entrada): array
    {
        $permitidos = array_keys(self::CAMPOS + ['estado' => true]);
        $datos = [];
        foreach ($permitidos as $campo) {
            if (array_key_exists($campo, $entrada)) {
                $datos[$campo] = is_string($entrada[$campo]) ? trim($entrada[$campo]) : $entrada[$campo];
            }
        }
        if (isset($datos['correo']) && is_string($datos['correo'])) {
            $datos['correo'] = mb_strtolower($datos['correo']);
        }
        if (isset($datos['estado']) && is_string($datos['estado'])) {
            $datos['estado'] = mb_strtolower($datos['estado']);
        }

        return $datos;
    }

    // ── Validaciones obligatorias del empleado ──
    private function validar(array $d): array
    {
        $errores = Validator::requeridos($d, self::CAMPOS);

        // Cada regla se evalúa solo si el campo no tiene ya un error de "obligatorio".
        foreach (['nombres', 'apellidos'] as $campo) {
            if (!isset($errores[$campo]) && preg_match("/^[\p{L}\s'.-]{2,100}$/u", (string) $d[$campo]) !== 1) {
                $errores[$campo] = 'Solo letras y espacios (mínimo 2 caracteres)';
            }
        }
        if (!isset($errores['documento']) && preg_match('/^[A-Za-z0-9]{5,20}$/', (string) $d['documento']) !== 1) {
            $errores['documento'] = 'Entre 5 y 20 caracteres, solo letras y números (sin puntos ni espacios)';
        }
        if (!isset($errores['correo']) && filter_var($d['correo'], FILTER_VALIDATE_EMAIL) === false) {
            $errores['correo'] = 'El correo electrónico no tiene un formato válido';
        }
        if (!isset($errores['telefono']) && preg_match('/^[0-9+()\s-]{7,20}$/', (string) $d['telefono']) !== 1) {
            $errores['telefono'] = 'Entre 7 y 20 dígitos (se permiten +, -, espacios y paréntesis)';
        }

        // ── Fechas inválidas ──
        // Se rechazan fechas inexistentes, futuras o anteriores a 1950.
        if (!isset($errores['fecha_ingreso'])) {
            $fecha = $d['fecha_ingreso'];
            if (!Validator::fechaValida($fecha)) {
                $errores['fecha_ingreso'] = 'La fecha no es válida (formato AAAA-MM-DD)';
            } elseif ($fecha > Validator::hoy()) {
                $errores['fecha_ingreso'] = 'La fecha de ingreso no puede ser futura';
            } elseif ($fecha < '1950-01-01') {
                $errores['fecha_ingreso'] = 'La fecha de ingreso no puede ser anterior a 1950';
            }
        }

        if (isset($d['estado']) && !in_array($d['estado'], self::ESTADOS, true)) {
            $errores['estado'] = 'El estado debe ser "activo" o "inactivo"';
        }

        return $errores;
    }

    // ── Detección de documento o correo duplicado ──
    // $excluirId evita que, al editar, el empleado se detecte como duplicado de sí mismo.
    private function buscarDuplicados(array $d, ?int $excluirId = null): array
    {
        $errores = [];
        $existe = fn (string $campo): bool => Empleado::where($campo, $d[$campo])
            ->when($excluirId !== null, fn ($q) => $q->where('id', '!=', $excluirId))
            ->exists();

        if ($existe('documento')) {
            $errores['documento'] = 'Ya existe un empleado con este documento';
        }
        if ($existe('correo')) {
            $errores['correo'] = 'Ya existe un empleado con este correo';
        }

        return $errores;
    }
}
