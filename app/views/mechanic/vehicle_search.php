<h2>Resultado de la búsqueda</h2>

<?php
$clientes = $clientes ?? [];
$busquedaCliente = $busquedaCliente ?? '';
$datosVehiculo = $datosVehiculo ?? [];
$errorBusqueda = $errorBusqueda ?? '';
$mostrarResultadosClientes = $mostrarResultadosClientes ?? false;
?>

<?php if (!empty($vehicles)): ?>

    <div class="alert alert-success">
        Se encontraron <strong><?= count($vehicles) ?></strong> vehículo(s).
    </div>

    <div class="card">
        <div class="card-body">

            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Placa</th>
                        <th>Marca</th>
                        <th>Modelo</th>
                        <th>Propietario</th>
                        <th>Estado</th>
                        <th>Último ingreso</th>
                        <th></th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($vehicles as $vehicle): ?>

                        <tr>

                            <td>
                                <strong><?= htmlspecialchars($vehicle['placa']) ?></strong>
                            </td>

                            <td>
                                <?= htmlspecialchars($vehicle['marca']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($vehicle['modelo']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($vehicle['propietario']) ?>
                            </td>

                            <td>
                                <?php
                                if (($vehicle['estado'] ?? '') === 'abierto') {
                                    echo '<span class="badge bg-success">🟢 Abierto</span>';
                                } elseif (($vehicle['estado'] ?? '') === 'cerrado') {
                                    echo '<span class="badge bg-secondary">⚪ Cerrado</span>';
                                } else {
                                    echo '<span class="badge bg-light text-dark">Sin casos</span>';
                                }
                                ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($vehicle['fecha_ingreso'] ?? '-') ?>
                            </td>

                            <td class="text-end">

                                <a
                                    class="btn btn-primary btn-sm"
                                    href="index.php?controller=mechanic&action=viewCase&veh_id=<?= $vehicle['id'] ?>">
                                    Ver ficha
                                </a>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>
    </div>

<?php else: ?>

    <div class="alert alert-warning">
        No se encontraron vehículos.
    </div>



    <h4>Registrar nuevo vehículo</h4>

    <form method="post"
        action="index.php?controller=mechanic&action=saveVehicle"
        onsubmit="return validateVehicleForm(this)">

        <div class="mb-2">
            <input
                name="placa"
                class="form-control"
                placeholder="Placa"
                value="<?= ($criterio ?? '') === 'placa' ? htmlspecialchars($valor ?? '') : '' ?>"
                required>
        </div>

        <?php require __DIR__ . '/../components/motorcycle_picker.php'; ?>

        <div class="mb-2">
            <input
                name="color"
                class="form-control"
                placeholder="Color">
        </div>

        <div class="mb-3 position-relative">
            <label for="cliente_busqueda" class="form-label">
                Propietario / Cliente
            </label>

            <input
                type="text"
                id="cliente_busqueda"
                name="nuevo_cliente_nombre"
                class="form-control"
                placeholder="Escribe el nombre del propietario"
                autocomplete="off"
                required>

            <input
                type="hidden"
                name="cliente_id"
                id="cliente_id">

            <div
                id="sugerencias_clientes"
                class="list-group position-absolute w-100"
                style="z-index: 1000;">
            </div>

            <small id="estado_cliente" class="form-text text-muted">
                Escribe el nombre para buscar clientes existentes.
            </small>
        </div>

        <div class="mb-2">
            <label for="nuevo_cliente_telefono" class="form-label">
                Teléfono del cliente (opcional)
            </label>

            <input
                type="text"
                name="nuevo_cliente_telefono"
                id="nuevo_cliente_telefono"
                class="form-control"
                placeholder="Teléfono"
                maxlength="20">
        </div>

        <div class="mb-3">
            <label for="nuevo_cliente_correo" class="form-label">
                Correo electrónico (opcional)
            </label>

            <input
                type="email"
                name="nuevo_cliente_correo"
                id="nuevo_cliente_correo"
                class="form-control"
                placeholder="Correo electrónico"
                maxlength="150">
        </div>

        <div class="mb-2">
            <textarea
                name="causa"
                class="form-control"
                rows="3"
                placeholder="Falla reportada por el propietario"
                required></textarea>
        </div>

        <button class="btn btn-success">
            Guardar vehículo y registrar caso
        </button>

    </form>
<?php endif; ?>

<div class="mt-3">

    <a href="index.php?controller=mechanic&action=dashboard"
        class="btn btn-secondary">

        ← Nueva búsqueda

    </a>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {

        // Selector de motocicletas
        const picker = document.getElementById('modelo_moto_id');

        if (picker) {
            picker.addEventListener('change', function() {
                const option = this.options[this.selectedIndex];

                document.getElementById('marca').value =
                    option.dataset.brand ?? '';

                document.getElementById('modelo').value =
                    option.dataset.model ?? '';
            });
        }

        // Autocompletado de clientes
        const inputCliente = document.getElementById('cliente_busqueda');
        const clienteId = document.getElementById('cliente_id');
        const telefono = document.getElementById('nuevo_cliente_telefono');
        const correo = document.getElementById('nuevo_cliente_correo');
        const sugerencias = document.getElementById('sugerencias_clientes');
        const estado = document.getElementById('estado_cliente');

        if (!inputCliente) return;

        inputCliente.addEventListener('input', async function() {

         // Al modificar el nombre, deja de estar seleccionado el cliente anterior
clienteId.value = '';

telefono.value = '';
correo.value = '';

telefono.readOnly = false;
correo.readOnly = false;

sugerencias.replaceChildren();// Al modificar el nombre, deja de estar seleccionado el cliente anterior
clienteId.value = '';

telefono.value = '';
correo.value = '';

telefono.readOnly = false;
correo.readOnly = false;

sugerencias.replaceChildren();

            const nombre = this.value.trim();

            if (nombre.length < 2) {
                estado.textContent =
                    'Escribe al menos dos caracteres para buscar clientes.';
                return;
            }

            try {
                const respuesta = await fetch(
                    'index.php?controller=mechanic&action=searchClients&nombre=' +
                    encodeURIComponent(nombre)
                );

                if (!respuesta.ok) {
                    throw new Error('Error al consultar clientes');
                }

                const clientes = await respuesta.json();

                if (clientes.error) {
                    throw new Error(clientes.error);
                }

                if (clientes.length === 0) {
                    estado.textContent =
                        'No hay coincidencias. Puedes registrar este cliente como nuevo.';
                    return;
                }

                estado.textContent = 'Selecciona el cliente correcto:';

                clientes.forEach(function(cliente) {

                    const opcion = document.createElement('button');
                    opcion.type = 'button';
                    opcion.className = 'list-group-item list-group-item-action';

                    const nombre = document.createElement('strong');
                    nombre.textContent = cliente.nombre;

                    const datos = document.createElement('small');
                    datos.className = 'd-block text-muted';

                    datos.textContent =
                        (cliente.telefono || 'Sin teléfono') +
                        (cliente.correo ? ' · ' + cliente.correo : '');

                    opcion.appendChild(nombre);
                    opcion.appendChild(datos);

                    opcion.addEventListener('click', function() {

                        inputCliente.value = cliente.nombre;
                        clienteId.value = cliente.id;

                        telefono.value = cliente.telefono || '';
                        correo.value = cliente.correo || '';

                        telefono.readOnly = true;
                        correo.readOnly = true;

                        sugerencias.replaceChildren();

                        estado.textContent =
                            'Cliente existente seleccionado.';

                    });

                    sugerencias.appendChild(opcion);
                });

            } catch (error) {
                console.error(error);
                estado.textContent =
                    'No fue posible consultar los clientes. Intenta nuevamente.';
            }
        });

    });
</script>