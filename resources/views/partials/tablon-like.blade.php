{{-- Corazón de una publicación. Parámetro: $p --}}
<form method="POST" action="{{ route('tablon.like', $p) }}" data-like>
    @csrf
    <button type="submit" class="tb-like" aria-pressed="{{ $p->me_gusta ? 'true' : 'false' }}" aria-label="Me gusta">
        <span aria-hidden="true">♥</span> <span data-n>{{ $p->likes_count }}</span>
    </button>
</form>
