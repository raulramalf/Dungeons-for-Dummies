{{-- Atributos data-* del <html> con la personalización del grimorio del usuario (o los valores por defecto) --}}
@php $g = \App\Support\Grimorio::de(auth()->user()); @endphp
@foreach ($g as $clave => $valor)data-{{ $clave }}="{{ $valor }}" @endforeach
