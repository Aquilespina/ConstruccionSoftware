{{-- Título de sección con su descripción y sus acciones --}}
@props(['titulo', 'texto' => null])
<div class="module-header">
  <div>
    <h2 class="module-title">{{ $titulo }}</h2>
    @if ($texto)<p class="module-subtitle">{{ $texto }}</p>@endif
  </div>
  @if (trim($slot))<div class="module-actions">{{ $slot }}</div>@endif
</div>
