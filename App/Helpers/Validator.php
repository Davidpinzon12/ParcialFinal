<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * ── Utilidades de validación reutilizables ──
 * Funciones pequeñas y sin estado que usan los controladores para validar los
 * datos recibidos antes de guardarlos en la base de datos.
 */
final class Validator
{
    // ── Campos obligatorios ──
    // Recibe los datos y un arreglo ['campo' => 'Etiqueta visible'].
    // Devuelve ['campo' => 'mensaje'] por cada campo vacío o ausente.
    public static function requeridos(array $datos, array $campos): array
    {
        $errores = [];
        foreach ($campos as $campo => $etiqueta) {
            $valor = $datos[$campo] ?? null;
            if ($valor === null || (is_string($valor) && trim($valor) === '')) {
                $errores[$campo] = "El campo «{$etiqueta}» es obligatorio";
            }
        }

        return $errores;
    }

    // ── Fecha válida en formato AAAA-MM-DD ──
    // Además del formato, checkdate() confirma que la fecha exista en el
    // calendario (rechaza, por ejemplo, 2025-02-30 o 2025-13-01).
    public static function fechaValida(mixed $fecha): bool
    {
        if (!is_string($fecha) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) !== 1) {
            return false;
        }
        [$anio, $mes, $dia] = array_map('intval', explode('-', $fecha));

        return checkdate($mes, $dia, $anio);
    }

    // ── Fecha de hoy en formato AAAA-MM-DD ──
    public static function hoy(): string
    {
        return date('Y-m-d');
    }
}
