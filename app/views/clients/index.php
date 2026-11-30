
<h2>Gestión de clientes</h2>

<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="text-muted mb-0">
        Clientes registrados en el taller
    </p>
</div>

<?php if (!empty($clientes)): ?>

    <div class="card">
        <div class="card-body">

            <!-- Buscador -->
            <div class="mb-3">
                <label for="buscarCliente" class="form-label">
                    Buscar cliente
                </label>

                <input
                    type="search"
                    id="buscarCliente"
                    class="form-control"
                    placeholder="Escribe un nombre o número de teléfono..."
                    autocomplete="off"
                >

                <small class="text-muted" id="contadorClientes">
                    <?= count($clientes) ?> cliente(s) registrado(s)
                </small>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle">

                    <thead>
                        <tr>
                            <th>Cliente</th>
                            <th>Teléfono</th>
                            <th>Correo</th>
                            <th>Vehículos</th>
                            <th>Registro</th>
                            <th></th>
                        </tr>
                    </thead>

                    <tbody id="tablaClientes">

                        <?php foreach ($clientes as $cliente): ?>

                            <tr class="fila-cliente"
                                data-nombre="<?= htmlspecialchars(mb_strtolower($cliente['nombre']), ENT_QUOTES, 'UTF-8') ?>"
                                data-telefono="<?= htmlspecialchars($cliente['telefono'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

                                <td>
                                    <strong>
                                        <?= htmlspecialchars($cliente['nombre']) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= htmlspecialchars($cliente['telefono'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($cliente['correo'] ?? '-') ?>
                                </td>

                                <td>
                                    <span class="badge bg-info text-dark">
                                        <?= (int)$cliente['total_vehiculos'] ?>
                                    </span>
                                </td>

                                <td>
                                    <?= htmlspecialchars($cliente['fecha_creacion'] ?? '-') ?>
                                </td>

                                <td class="text-end">
                                    <a
                                        class="btn btn-primary btn-sm"
                                        href="index.php?controller=cliente&action=show&id=<?= (int)$cliente['id'] ?>">
                                        Ver ficha
                                    </a>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>
            </div>

            <div id="sinResultados" class="alert alert-warning d-none">
                No se encontraron clientes con ese nombre o teléfono.
            </div>

        </div>
    </div>

<?php else: ?>

    <div class="alert alert-info">
        Todavía no hay clientes registrados.
    </div>

<?php endif; ?>

<div class="mt-3">
    <a
        href="index.php?controller=mechanic&action=dashboard"
        class="btn btn-secondary">
        ← Volver al panel
    </a>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const buscador = document.getElementById('buscarCliente');

    if (!buscador) return;

    const filas = document.querySelectorAll('.fila-cliente');
    const mensaje = document.getElementById('sinResultados');
    const contador = document.getElementById('contadorClientes');

    buscador.addEventListener('input', function () {

        const termino = this.value.trim().toLowerCase();
        let visibles = 0;

        filas.forEach(function (fila) {

            const nombre = fila.dataset.nombre || '';
            const telefono = fila.dataset.telefono || '';

            const coincide =
                nombre.includes(termino) ||
                telefono.includes(termino);

            fila.classList.toggle('d-none', !coincide);

            if (coincide) {
                visibles++;
            }
        });

        mensaje.classList.toggle('d-none', visibles !== 0);

        contador.textContent =
            visibles + ' de ' + filas.length + ' cliente(s)';

    });

});
</script>
