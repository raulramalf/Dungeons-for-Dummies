<?php

namespace App\Support;

use App\Models\Usuario;
use Illuminate\Support\Facades\Schema;

/**
 * Catálogo de marcos de la lotería, leído de public/images/marcos/marcos.json
 * (lo genera scripts/marcos/generar_marcos.py).
 */
class Marcos
{
    /** @var array<string, array{id: string, rareza: string, tipo: string, nombre: string, archivo: string, animado: bool}>|null */
    private static ?array $catalogo = null;

    private static bool $hayTabla = false;

    /** @return array<string, array{id: string, rareza: string, tipo: string, nombre: string, archivo: string, animado: bool}> */
    public static function todos(): array
    {
        if (self::$catalogo === null) {
            $ruta = public_path('images/marcos/marcos.json');
            $lista = is_file($ruta) ? json_decode((string) file_get_contents($ruta), true) : [];
            self::$catalogo = collect($lista ?: [])->keyBy('id')->all();
        }

        return self::$catalogo;
    }

    /**
     * ¿Está creada la tabla de la colección? Si falta la migración, las páginas
     * funcionan igual (sin marcos) en vez de dar error 500.
     */
    public static function disponible(): bool
    {
        // Solo se recuerda el «sí»: tras migrar, un proceso que siga vivo lo nota.
        return self::$hayTabla = self::$hayTabla || Schema::hasTable('marcos_usuario');
    }

    /** Olvida lo recordado (para los tests). */
    public static function reiniciar(): void
    {
        self::$catalogo = null;
        self::$hayTabla = false;
    }

    public static function buscar(?string $id): ?array
    {
        return $id === null ? null : (self::todos()[$id] ?? null);
    }

    /** Un marco al azar de esa rareza (de perfil o de personaje). */
    public static function aleatorio(string $rareza): ?array
    {
        $deRareza = array_values(array_filter(self::todos(), fn ($m) => $m['rareza'] === $rareza));

        return $deRareza ? $deRareza[random_int(0, count($deRareza) - 1)] : null;
    }

    public static function url(?string $id): ?string
    {
        $marco = self::buscar($id);

        return $marco ? asset($marco['archivo']) : null;
    }

    /** Datos para mostrar un marco en la página (JSON de la tirada, colecciones). */
    public static function publico(array $marco): array
    {
        return [
            'id' => $marco['id'],
            'nombre' => $marco['nombre'],
            'tipo' => $marco['tipo'],
            'rareza' => $marco['rareza'],
            'url' => asset($marco['archivo']),
        ];
    }

    /**
     * Marcos de un tipo que tiene el usuario, de la rareza más alta a la más baja.
     *
     * @return list<array{id: string, rareza: string, tipo: string, nombre: string, archivo: string, animado: bool}>
     */
    public static function deUsuario(Usuario $usuario, string $tipo): array
    {
        if (! self::disponible()) {
            return [];
        }
        $orden = array_flip(array_reverse(array_keys(Loteria::RAREZAS)));

        return collect($usuario->marcos()->pluck('marco'))
            ->map(fn ($id) => self::buscar($id))
            ->filter(fn ($m) => $m !== null && $m['tipo'] === $tipo)
            ->sortBy(fn ($m) => [$orden[$m['rareza']] ?? 9, $m['id']])
            ->values()
            ->all();
    }
}
