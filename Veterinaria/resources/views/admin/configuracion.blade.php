        <!-- Configuración Module -->
        <section id="mod-configuracion" class="module">
          <div class="module-header"><h2 class="module-title">Configuración del Sistema</h2></div>
          <div class="mensajes"></div>
          <form id="configuracionForm" action="{{ route('admin.configuracion') }}">
            <div class="form-section">
              <h3 class="form-section-title">Datos de la clínica</h3>
              <p class="ayuda">El nombre aparece en el inicio de sesión, los menús y los PDF. El contacto aparece en el PDF de honorarios.</p>
              <div class="form-row">
                <div class="form-group"><label for="cfgNombre">Nombre de la clínica *</label>
                  <input type="text" id="cfgNombre" name="nombre" class="form-control" maxlength="80" value="{{ $clinica['nombre'] }}" required></div>
                <div class="form-group"><label for="cfgTelefono">Teléfono</label>
                  <input type="text" id="cfgTelefono" name="telefono" class="form-control" maxlength="30" value="{{ $clinica['telefono'] }}"></div>
              </div>
              <div class="form-row">
                <div class="form-group"><label for="cfgCorreo">Correo</label>
                  <input type="email" id="cfgCorreo" name="correo" class="form-control" maxlength="100" value="{{ $clinica['correo'] }}"></div>
                <div class="form-group"><label for="cfgDireccion">Dirección</label>
                  <input type="text" id="cfgDireccion" name="direccion" class="form-control" maxlength="200" value="{{ $clinica['direccion'] }}"></div>
              </div>
            </div>
            <div class="form-section">
              <h3 class="form-section-title">Horario de citas</h3>
              <p class="ayuda">Se aplica al agendar citas, salvo las de tipo «Urgencia». Lo que dejes vacío no tendrá restricción.</p>
              <div class="form-row">
                <div class="form-group"><label for="cfgApertura">Apertura</label>
                  <input type="time" id="cfgApertura" name="hora_apertura" class="form-control" value="{{ $clinica['hora_apertura'] }}"></div>
                <div class="form-group"><label for="cfgCierre">Cierre</label>
                  <input type="time" id="cfgCierre" name="hora_cierre" class="form-control" value="{{ $clinica['hora_cierre'] }}"></div>
                <div class="form-group"><label for="cfgDuracion">Duración de las citas (minutos)</label>
                  <input type="number" id="cfgDuracion" name="duracion_cita" class="form-control" min="5" max="480" value="{{ $clinica['duracion_cita'] }}"></div>
              </div>
              <fieldset class="dias">
                <legend>Días de atención</legend>
                @foreach (\App\Support\Clinica::DIAS as $numero => $dia)
                  <label><input type="checkbox" name="dias_trabajo[]" value="{{ $numero }}" @checked(in_array((string) $numero, explode(',', (string) $clinica['dias_trabajo']), true))> {{ $dia }}</label>
                @endforeach
              </fieldset>
            </div>
            <div class="form-actions">
              <button type="submit" class="btn-primary">Guardar Cambios</button>
              <button type="reset" class="btn-outline">Restablecer</button>
            </div>
          </form>
        </section>
