<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Arma u objeto creado por un jugador o máster. */
class Objeto extends Model
{
    use Concerns\EsPublicable;

    protected $table = 'objetos';

    public const TIPOS = [
        'arma' => 'Arma', 'armadura' => 'Armadura', 'escudo' => 'Escudo',
        'maravilloso' => 'Objeto maravilloso', 'consumible' => 'Poción o consumible', 'otro' => 'Otro',
    ];

    public const RAREZAS = [
        'común' => 'Común', 'infrecuente' => 'Infrecuente', 'raro' => 'Raro',
        'muy_raro' => 'Muy raro', 'legendario' => 'Legendario', 'artefacto' => 'Artefacto',
    ];

    protected $fillable = [
        'nombre', 'tipo', 'rareza', 'magico', 'requiere_sintonizacion',
        'dano', 'tipo_dano', 'clase_armadura', 'propiedades', 'valor_po', 'descripcion',
    ];

    protected $casts = ['magico' => 'boolean', 'requiere_sintonizacion' => 'boolean'];

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function campanas()
    {
        return $this->belongsToMany(Campana::class, 'campana_objeto')->withPivot('visible_jugadores')->withTimestamps();
    }

    /** Los datos que tenga, para pintar la ficha: etiqueta → valor. */
    public function datos(): array
    {
        return array_filter([
            'Tipo' => self::TIPOS[$this->tipo] ?? $this->tipo,
            'Rareza' => self::RAREZAS[$this->rareza] ?? $this->rareza,
            'Daño' => trim($this->dano . ' ' . $this->tipo_dano),
            'CA' => $this->clase_armadura,
            'Propiedades' => $this->propiedades,
            'Valor' => $this->valor_po === null ? null : $this->valor_po . ' po',
            'Sintonización' => $this->requiere_sintonizacion ? 'Sí' : null,
        ], fn ($v) => filled($v));
    }
}
