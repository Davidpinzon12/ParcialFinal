<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * ── Modelo Eloquent: tabla "usuarios" ──
 */
final class Usuario extends Model
{
    // ── Configuración de la tabla ──
    protected $table = 'usuarios';

    protected $fillable = ['nombre', 'correo', 'usuario', 'contrasena', 'rol', 'token', 'sesion_activa', 'estado'];

    protected $hidden = ['contrasena', 'token'];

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
