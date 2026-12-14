{{-- Resumen de una raza o clase homebrew, para revisarla. Parámetros: $tipo, $x --}}
<p>{{ $tipo === 'raza' ? $x->{'tamaño'}.' · '.str_replace('.', ',', (string) $x->velocidad).' m' : $x->dado_golpe.' · '.implode(', ', $x->tiradas_salvacion ?? []) }}</p>
<p>{{ $x->descripcion }}</p>
<ul>@foreach ($x->rasgos ?? [] as $r)<li>{{ is_array($r) ? 'Nivel '.($r['nivel'] ?? 1).' · '.($r['nombre'] ?? '').': '.($r['descripcion'] ?? '') : $r }}</li>@endforeach</ul>
@if ($tipo === 'clase')
    @foreach ($x->subclases as $s)
        <p><strong>Subclase {{ $s->nombre }}</strong>: {{ collect($s->rasgos)->map(fn ($r) => ($r['nombre'] ?? '').' ('.($r['descripcion'] ?? '').')')->implode('; ') }}</p>
    @endforeach
@endif
