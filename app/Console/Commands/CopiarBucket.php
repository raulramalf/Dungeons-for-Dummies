<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Copia todos los archivos del bucket antiguo (disco «origen», variables ORIGEN_AWS_*)
 * al almacenamiento actual (disco «public», variables AWS_*), conservando las rutas
 * (avatares/x.png, enemigos/y.jpg...), que son las que guarda la base de datos.
 * Solo lee del origen: nunca lo modifica.
 */
class CopiarBucket extends Command
{
    protected $signature = 'archivos:copiar-bucket
                            {--forzar : Sobrescribe los archivos que ya existen en el destino}
                            {--simular : Solo lista lo que se copiaría}';

    protected $description = 'Copia los archivos del bucket antiguo (ORIGEN_AWS_*) al almacenamiento actual';

    public function handle(): int
    {
        if (blank(config('filesystems.disks.origen.bucket'))) {
            $this->error('Faltan las variables ORIGEN_AWS_* del bucket antiguo en el .env.');

            return self::FAILURE;
        }

        if (config('filesystems.disks.public.driver') !== 's3') {
            $this->error('El destino no es un bucket: define las variables AWS_* del almacenamiento nuevo.');

            return self::FAILURE;
        }

        $origen = Storage::disk('origen');
        $destino = Storage::disk('public');

        try {
            $archivos = $origen->allFiles();
        } catch (Throwable $e) {
            $this->error('No se pudo leer el bucket antiguo: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info(count($archivos).' archivos en el bucket antiguo.');
        $copiados = $existentes = $fallos = 0;

        foreach ($archivos as $ruta) {
            try {
                if (! $this->option('forzar') && $destino->exists($ruta)) {
                    $existentes++;

                    continue;
                }

                if ($this->option('simular')) {
                    $this->line("  copiaría {$ruta}");
                    $copiados++;

                    continue;
                }

                $flujo = $origen->readStream($ruta);
                $destino->writeStream($ruta, $flujo, array_filter(['ContentType' => $origen->mimeType($ruta) ?: null]));
                if (is_resource($flujo)) {
                    fclose($flujo);
                }

                $this->line("  · {$ruta}");
                $copiados++;
            } catch (Throwable $e) {
                $this->warn("  ✗ {$ruta}: ".$e->getMessage());
                $fallos++;
            }
        }

        $verbo = $this->option('simular') ? 'Se copiarían' : 'Copiados';
        $this->info("{$verbo}: {$copiados} · ya estaban: {$existentes} · fallos: {$fallos}");

        return $fallos ? self::FAILURE : self::SUCCESS;
    }
}
