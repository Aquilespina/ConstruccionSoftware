{{-- Cifra destacada. Tonos: marca, azul, ambar, rojo, gris. Los atributos extra van en el valor (id, data-total…) --}}
@props(['titulo', 'valor' => '—', 'icono', 'tono' => 'marca', 'nota' => null, 'aviso' => null])
<article class="stat-card">
  <div>
    <h3 class="stat-title">{{ $titulo }}</h3>
    <div {{ $attributes->class('stat-value') }}>{{ $valor }}</div>
    @if ($nota)<p class="stat-change">{{ $nota }}</p>@endif
    @if ($aviso)<span class="status-badge status-pending">{{ $aviso }}</span>@endif
  </div>
  <span class="stat-icon tono-{{ $tono }}"><x-icono :n="$icono" /></span>
</article>
