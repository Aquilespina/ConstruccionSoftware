{{-- Barra horizontal con su etiqueta y su cifra --}}
@props(['texto', 'valor', 'maximo', 'cifra' => null, 'tono' => 'marca'])
<div class="barra">
  <div class="barra-texto"><span>{{ $texto }}</span><span class="mono">{{ $cifra ?? $valor }}</span></div>
  <div class="barra-fondo"><span class="barra-valor tono-{{ $tono }}" style="width: {{ $maximo > 0 ? round(min(1, $valor / $maximo) * 100, 1) : 0 }}%"></span></div>
</div>
