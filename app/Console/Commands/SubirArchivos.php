<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Copia una carpeta local (p. ej. el storage/app/public del servidor anterior) al disco 'public',
 * que con AWS_BUCKET es el bucket. Conserva las rutas relativas (avatares/x.png, enemigos/y.jpg...),
 * que son las que guarda la base de datos, así que las fotos vuelven a verse sin tocar nada más.
 */
class SubirArchivos extends Command
{
    protected $signature = 'archivos:subir {carpeta : Carpeta local con avatares/, enemigos/, personajes/... }
                            {--forzar : Sobrescribe los archivos que ya existen en el destino}
                            {--simular : Solo lista lo que se subiría}';

    protected $description = 'Sube una carpeta local de imágenes al almacenamiento (bucket) conservando las rutas';

    private const EXTENSIONES = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    public function handle(): int
    {
        $carpeta = rtrim((string) $this->argument('carpeta'), '/\\');

        if (! is_dir($carpeta)) {
            $this->error("No existe la carpeta: {$carpeta}");

            return self::FAILURE;
        }

        $disco = Storage::disk('public');
        $base = realpath($carpeta);
        $subidos = $existentes = $omitidos = $fallos = 0;

        $iterador = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, RecursiveDirectoryIterator::SKIP_DOTS));

        foreach ($iterador as $archivo) {
            if (! $archivo->isFile()) {
                continue;
            }

            $relativa = str_replace('\\', '/', substr($archivo->getPathname(), strlen($base) + 1));

            // Solo imágenes con rutas simples (las mismas que acepta /archivos).
            if (! in_array(strtolower($archivo->getExtension()), self::EXTENSIONES, true)
                || ! preg_match('#^[A-Za-z0-9_\-./]+$#', $relativa) || str_contains($relativa, '..')) {
                $omitidos++;
                $this->line("  omitido: {$relativa}");

                continue;
            }

            if (! $this->option('forzar') && $disco->exists($relativa)) {
                $existentes++;

                continue;
            }

            if ($this->option('simular')) {
                $this->line("  subiría: {$relativa}");
                $subidos++;

                continue;
            }

            try {
                $flujo = fopen($archivo->getPathname(), 'r');
                $disco->put($relativa, $flujo);
                is_resource($flujo) && fclose($flujo);
                $subidos++;
                $this->line("  subido: {$relativa}");
            } catch (\Throwable $e) {
                $fallos++;
                $this->error("  fallo: {$relativa} — " . class_basename($e) . ': ' . $e->getMessage());
            }
        }

        $this->info(($this->option('simular') ? 'Simulación: ' : '') . "{$subidos} subidos, {$existentes} ya existían, {$omitidos} omitidos, {$fallos} con error.");

        return $fallos ? self::FAILURE : self::SUCCESS;
    }
}
