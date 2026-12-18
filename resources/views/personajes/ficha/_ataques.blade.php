<div class="f-caja">
    <div class="f-titulo">Armas y trucos de daño</div>
    @if(count($f['ataques']) > 0)
        <table class="f-tabla">
            <tr><th>Nombre</th><th style="width:19%">Ataque / CD</th><th style="width:34%">Daño y tipo</th></tr>
            @foreach($f['ataques'] as $a)
                <tr><td><b>{{ $a['nombre'] ?? '—' }}</b></td><td>{{ $a['bonificador'] ?? '—' }}</td><td>{{ $a['daño'] ?? '—' }}</td></tr>
            @endforeach
        </table>
    @else
        <div class="f-vacio"><div></div><div></div><div></div></div>
    @endif
</div>
