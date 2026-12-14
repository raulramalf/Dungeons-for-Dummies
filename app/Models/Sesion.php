<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sesion extends Model
{
    protected $table = 'sesiones';

    protected $fillable = [
        'campana_id', 'titulo', 'numero_sesion', 'resumen',
        'notas_dm', 'fecha_sesion', 'duracion_minutos', 'estado',
    ];

    protected $casts = [
        'fecha_sesion' => 'datetime',
    ];

    /**
     * Estado que corresponde a una fecha: con fecha futura (o de hoy) la sesión está
     * planificada; con fecha pasada o sin fecha, completada.
     */
    public static function estadoParaFecha($fecha): string
    {
        return $fecha && ! self::haPasado(\Carbon\Carbon::parse($fecha)) ? 'planificada' : 'completada';
    }

    /**
     * Una fecha sin hora (00:00) cuenta hasta el final de ese día; con hora, hasta esa hora.
     */
    public static function haPasado(\Carbon\Carbon $fecha): bool
    {
        $limite = $fecha->format('H:i') === '00:00' ? $fecha->copy()->endOfDay() : $fecha;

        return $limite->lt(now());
    }

    /** Sesión ya celebrada: fecha pasada, o marcada como completada/cancelada. */
    public function getFinalizadaAttribute(): bool
    {
        if (in_array($this->estado, ['completada', 'cancelada'], true)) {
            return true;
        }

        return $this->fecha_sesion !== null && self::haPasado($this->fecha_sesion);
    }

    /** Une la fecha (Y-m-d) y la hora opcional (H:i) que llegan del formulario. */
    public static function combinarFechaHora(?string $fecha, ?string $hora): ?string
    {
        if (! $fecha) {
            return null;
        }

        return $fecha.' '.($hora ?: '00:00').':00';
    }

    public function campana()
    {
        return $this->belongsTo(Campana::class);
    }
}
