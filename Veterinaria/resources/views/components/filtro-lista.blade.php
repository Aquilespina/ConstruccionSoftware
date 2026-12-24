{{-- Pastillas que filtran por data-tipo los elementos de una lista de la misma página --}}
@props(['lista', 'total', 'opciones'])
<div class="pastillas" data-filtra="{{ $lista }}">
  <button type="button" data-valor="" aria-pressed="true">Todos ({{ $total }})</button>
  @foreach ($opciones as $valor => $texto)
    <button type="button" data-valor="{{ $valor }}" aria-pressed="false">{{ $texto }}</button>
  @endforeach
</div>
@once
  @push('scripts')
  <script>
  document.querySelectorAll('[data-filtra]').forEach((grupo) => grupo.addEventListener('click', (ev) => {
    const boton = ev.target.closest('button');
    if (!boton) return;
    grupo.querySelectorAll('button').forEach((b) => b.setAttribute('aria-pressed', String(b === boton)));
    document.querySelectorAll(`#${grupo.dataset.filtra} [data-tipo]`).forEach((el) => { el.hidden = Boolean(boton.dataset.valor) && el.dataset.tipo !== boton.dataset.valor; });
  }));
  </script>
  @endpush
@endonce
