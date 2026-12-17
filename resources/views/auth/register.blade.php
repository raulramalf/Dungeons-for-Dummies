<x-guest-layout titulo="Crear cuenta">
    <form method="POST" action="{{ route('register') }}">
        @csrf

        <div class="campo">
            <label for="nombre">Nombre de usuario</label>
            <input id="nombre" type="text" name="nombre" value="{{ old('nombre') }}" required autofocus
                   autocomplete="nickname" />
            <x-input-error :messages="$errors->get('nombre')" />
        </div>

        <div class="campo">
            <label for="email">Correo electrónico</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required
                   autocomplete="username" inputmode="email" autocapitalize="none" spellcheck="false" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="campo">
            <label for="password">Contraseña</label>
            <input id="password" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div class="campo">
            <label for="password_confirmation">Confirmar contraseña</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" />
        </div>

        <div class="campo-recordar">
            <input id="acepto_privacidad" type="checkbox" name="acepto_privacidad" value="1" required @checked(old('acepto_privacidad'))>
            <label for="acepto_privacidad">He leído y acepto la <a href="{{ route('legal.privacidad') }}" target="_blank" rel="noopener">política de privacidad</a></label>
        </div>
        <x-input-error :messages="$errors->get('acepto_privacidad')" />

        <div class="campo-recordar">
            <input id="edad_minima" type="checkbox" name="edad_minima" value="1" required @checked(old('edad_minima'))>
            <label for="edad_minima">Tengo {{ config('legal.edad_minima') }} años o más, o cuento con el permiso de mis tutores</label>
        </div>
        <x-input-error :messages="$errors->get('edad_minima')" />

        <button type="submit">Crear cuenta</button>

        <div class="auth-pie">
            <a href="{{ route('login') }}">¿Ya tienes cuenta? Inicia sesión</a>
        </div>
    </form>
</x-guest-layout>
