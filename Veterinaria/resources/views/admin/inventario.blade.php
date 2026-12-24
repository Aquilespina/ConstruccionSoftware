        <!-- Inventario Module -->
        <section id="mod-inventario" class="module">
          <div class="module-header">
            <h2 class="module-title">Gestión de Inventario</h2>
            <div class="module-actions">
              <button type="button" class="btn-primary" id="nuevoProducto">Nuevo Producto</button>
              <a class="btn-outline" data-reporte="inventario" href="#">Exportar</a>
            </div>
          </div>
          <div class="mensajes"></div>
          <form id="productoForm" class="form-section" hidden>
            <h3 class="form-section-title" id="productoTitulo">Nuevo Producto</h3>
            <div class="form-row">
              <div class="form-group"><label for="prodNombre">Producto *</label>
                <input type="text" id="prodNombre" name="nombre" class="form-control" maxlength="120" required></div>
              <div class="form-group"><label for="prodCategoria">Categoría *</label>
                <input type="text" id="prodCategoria" name="categoria" class="form-control" maxlength="60" list="prodCategorias" required>
                <datalist id="prodCategorias"><option>Medicamentos</option><option>Vacunas</option><option>Alimentos</option><option>Accesorios</option><option>Material médico</option></datalist></div>
            </div>
            <div class="form-row">
              <div class="form-group" id="prodStockGrupo"><label for="prodStock">Stock inicial *</label>
                <input type="number" id="prodStock" name="stock" class="form-control" min="0" step="1" value="0" required></div>
              <div class="form-group"><label for="prodMinimo">Stock mínimo *</label>
                <input type="number" id="prodMinimo" name="stock_minimo" class="form-control" min="0" step="1" value="0" required></div>
              <div class="form-group"><label for="prodPrecio">Precio unitario *</label>
                <input type="number" id="prodPrecio" name="precio" class="form-control" min="0" step="0.01" required></div>
            </div>
            <div class="form-actions">
              <button type="submit" class="btn-primary">Guardar</button>
              <button type="button" class="btn-outline" data-ocultar="productoForm">Cancelar</button>
            </div>
          </form>
          <form id="stockForm" class="form-section" hidden>
            <h3 class="form-section-title" id="stockTitulo">Ajustar stock</h3>
            <div class="form-row">
              <div class="form-group"><label for="stockTipo">Movimiento *</label>
                <select id="stockTipo" class="form-control"><option value="1">Entrada</option><option value="-1">Salida</option></select></div>
              <div class="form-group"><label for="stockCantidad">Cantidad *</label>
                <input type="number" id="stockCantidad" class="form-control" min="1" step="1" required></div>
            </div>
            <div class="form-actions">
              <button type="submit" class="btn-primary">Guardar</button>
              <button type="button" class="btn-outline" data-ocultar="stockForm">Cancelar</button>
            </div>
          </form>
          <div class="table-container">
            <table class="data-table">
              <thead><tr><th>Producto</th><th>Categoría</th><th>Stock</th><th>Stock mínimo</th><th>Precio unitario</th><th>Estado</th><th>Acciones</th></tr></thead>
              <tbody id="inventarioTabla"></tbody>
            </table>
          </div>
        </section>
