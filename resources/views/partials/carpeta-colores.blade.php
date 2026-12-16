            <fieldset class="campo en-colores">
                <legend class="campo-etiqueta">Color</legend>
                @foreach (\App\Models\CarpetaEnemigo::COLORES as $clave => $nombre)
                    <label class="en-color en-fol--{{ $clave }}" title="{{ $nombre }}">
                        <input type="radio" name="color" value="{{ $clave }}" class="sr-only" @checked($clave === '')>
                        <span aria-hidden="true"></span><span class="sr-only">{{ $nombre }}</span>
                    </label>
                @endforeach
                <div class="en-color-propio">
                    <label class="en-color-otro"><input type="radio" name="color" value="otro"> Otro</label>
                    <input type="color" value="#fbcb1c" data-color-selector aria-label="Elegir color">
                    <input type="text" name="color_hex" class="control" value="#fbcb1c" maxlength="7" pattern="#[0-9a-fA-F]{6}" placeholder="#rrggbb" spellcheck="false" data-color-hex aria-label="Código del color">
                </div>
            </fieldset>
