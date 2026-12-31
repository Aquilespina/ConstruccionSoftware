@php($conCorreo = \App\Support\Correo::configurado())
<dialog id="enlaceDialogo" class="dialogo-confirmar dialogo-ancho" aria-labelledby="enlaceTexto">
    <p id="enlaceTexto"></p>
    <p id="enlaceEstado" role="status" hidden></p>
    <p id="enlaceCampo" hidden>
        <label for="enlaceUrl">Enlace para crear la contraseña</label>
        <input type="text" id="enlaceUrl" class="form-control" readonly>
        <small class="field-hint">Sirve una sola vez y caduca en 24 horas. Compártelo solo con esa persona.</small>
    </p>
    @unless ($conCorreo)
        <p class="field-hint">El envío por correo aún no está configurado: copia el enlace y compártelo tú.</p>
    @endunless
    <div>
        <button type="button" class="btn-secondary" data-enlace="cerrar">Cerrar</button>
        <button type="button" class="{{ $conCorreo ? 'btn-secondary' : 'btn-primary' }}" data-enlace="copiar">Copiar enlace</button>
        @if ($conCorreo)
            <button type="button" class="btn-primary" data-enlace="enviar">Enviar por correo</button>
        @endif
    </div>
</dialog>
