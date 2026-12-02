<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * ── Modelo Eloquent: tabla "usuarios" ──
 * Un modelo representa una tabla. Cada instancia de Usuario es una fila.
 * Eloquent genera el SQL automáticamente, por ejemplo:
 *   Usuario::where('usuario', 'admin')->first()
 *   => SELECT * FROM usuarios WHERE usuario = 'admin' LIMIT 1
 */
final class Usuario extends Model
{
    // ── Configuración de la tabla ──
    protected $table = 'usuarios';

    // $fillable: columnas que se pueden asignar de forma masiva (create/update).
    protected $fillable = ['nombre', 'correo', 'usuario', 'contrasena', 'rol', 'token', 'sesion_activa', 'estado'];

    // $hidden: columnas que NUNCA se envían en el JSON (seguridad).
    protected $hidden = ['contrasena', 'token'];

    // $casts: convierte sesion_activa (0/1 en MySQL) en booleano true/false de PHP.
    protected $casts = ['sesion_activa' => 'boolean'];

    // ── Datos públicos del usuario que se envían al frontend ──
    public function perfil(): array
    {
        return [
            'id'      => $this->id,
            'nombre'  => $this->nombre,
            'correo'  => $this->correo,
            'usuario' => $this->usuario,
            'rol'     => $this->rol,
            'estado'  => $this->estado,
        ];
    }

    // ── Formato de fechas en el JSON (created_at / updated_at) ──
    protected function serializeDate(DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }
}
