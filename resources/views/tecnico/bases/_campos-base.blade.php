{{-- Nombre, ubicación y notas de una estación: al agregarla (Estaciones) y al editarla (su página).
     Ubicación y notas están ocultas mientras config('bases.ubicacion_y_notas') sea false. --}}
@php($valor = fn ($campo) => $errors->base->any() ? old($campo) : ($base?->{$campo} ?? ''))
<div class="bs-campos-base">
    <div class="bs-campo">
        <label for="base-nombre" class="bs-label">Nombre</label>
        <input type="text" id="base-nombre" name="nombre" value="{{ $valor('nombre') }}" x-ref="nombre" maxlength="120" autocomplete="off" required
               class="form-control @if ($errors->base->has('nombre')) is-invalid @endif" placeholder="Ej. Saverio">
        @if ($errors->base->has('nombre'))
            <div class="invalid-feedback">{{ $errors->base->first('nombre') }}</div>
        @endif
    </div>
    @if (config('bases.ubicacion_y_notas'))
    <div class="bs-campo">
        <label for="base-coordenadas" class="bs-label">Ubicación <span class="bs-opcional">opcional</span></label>
        <input type="text" id="base-coordenadas" name="coordenadas" value="{{ $errors->base->any() ? old('coordenadas') : str_replace(',', ', ', (string) $base?->coordenadas) }}" autocomplete="off" spellcheck="false"
               class="form-control bs-mono @if ($errors->base->has('coordenadas')) is-invalid @endif" placeholder="21.298194, -100.526667">
        @if ($errors->base->has('coordenadas'))
            <div class="invalid-feedback">{{ $errors->base->first('coordenadas') }}</div>
        @else
            <p class="bs-ayuda">Pega las coordenadas de Google Maps.</p>
        @endif
    </div>
    <div class="bs-campo bs-campo-ancho">
        <label for="base-notas" class="bs-label">Notas <span class="bs-opcional">opcional</span></label>
        <textarea id="base-notas" name="notas" rows="2" maxlength="1000"
                  class="form-control @if ($errors->base->has('notas')) is-invalid @endif" placeholder="Cómo llegar, quién tiene la llave, altura de la torre…">{{ $valor('notas') }}</textarea>
        @if ($errors->base->has('notas'))
            <div class="invalid-feedback">{{ $errors->base->first('notas') }}</div>
        @endif
    </div>
    @endif
</div>
