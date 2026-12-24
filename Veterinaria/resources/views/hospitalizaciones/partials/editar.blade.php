{{-- Ventana para añadir una nota o cambiar el estado; la usan la lista y el detalle --}}
<div id="modal-editar-hospitalizacion" class="modal">
    <div class="modal-overlay" onclick="cerrarModalEditar()"></div>
    <div class="modal-content">
        <div class="modal-header">
            <h3>Editar Hospitalización</h3>
            <button class="modal-close" onclick="cerrarModalEditar()">&times;</button>
        </div>
        <div class="modal-body">
            <form id="form-editar-hospitalizacion">
                @csrf
                <input type="hidden" id="editar-hosp-id">
                <input type="hidden" id="editar-estado-anterior">

                <div class="form-row">
                    <div class="form-group">
                        <label>Mascota</label>
                        <input type="text" id="editar-mascota-display" class="form-control" readonly
                               >
                    </div>
                    <div class="form-group">
                        <label for="editar-estado">Nuevo Estado *</label>
                        <select id="editar-estado" name="estado" class="form-control" required>
                            <option value="Internado">Internado</option>
                            <option value="Tratamiento">Tratamiento</option>
                            <option value="Alta">Alta</option>
                        </select>
                    </div>
                </div>

                {{-- fecha_egreso se genera automáticamente en el JS al seleccionar Alta --}}
                <input type="hidden" id="editar-fecha-egreso">

                {{-- Historial existente (solo lectura) --}}
                <div class="form-group">
                    <label>Historial de Observaciones</label>
                    <div id="editar-historial"
                         class="alert historial-previo">
                    </div>
                </div>

                {{-- Nuevo comentario --}}
                <div class="form-group">
                    <label for="editar-nuevo-comentario">
                        Nuevo Comentario *
                        <span id="lbl-cambio-estado" class="field-hint" style="display:inline"></span>
                    </label>
                    <textarea id="editar-nuevo-comentario" name="nuevo_comentario"
                              class="form-control" rows="3" maxlength="800" required
                              placeholder="Describe la evolución, tratamiento o motivo del cambio de estado..."></textarea>
                    <small class="form-text text-muted">Se agregará al historial con fecha, hora y cambio de estado.</small>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="cerrarModalEditar()">Cancelar</button>
            <button type="button" class="btn-primary" id="btn-guardar-editar" onclick="guardarEdicionHospitalizacion()">
                Guardar Cambios
            </button>
        </div>
    </div>
</div>
