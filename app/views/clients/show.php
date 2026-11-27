<h2>Ficha del cliente</h2>

<div class="card mb-4">
    <div class="card-header">
        <strong>Información personal</strong>
    </div>

    <div class="card-body">

        <h4><?= htmlspecialchars($cliente['nombre']) ?></h4>

        <div class="row mt-3">

            <div class="col-md-6 mb-3">
                <strong>Teléfono:</strong><br>
                <?= htmlspecialchars($cliente['telefono'] ?: 'No registrado') ?>
            </div>

            <div class="col-md-6 mb-3">
                <strong>Correo electrónico:</strong><br>
                <?= htmlspecialchars($cliente['correo'] ?: 'No registrado') ?>
            </div>

        </div>

        <div class="text-muted">
            Cliente N.º <?= (int)$cliente['id'] ?>
        </div>

        <div class="mt-3">
            <a
                href="index.php?controller=cliente&action=edit&id=<?= (int)$cliente['id'] ?>"
                class="btn btn-warning">
                Editar cliente
            </a>
        </div>

    </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4>Vehículos asociados</h4>

    <span class="badge bg-info text-dark">
        <?= count($vehiculos) ?> vehículo(s)
    </span>
</div>

<?php if (!empty($vehiculos)): ?>

    <div class="card">
        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead>
                        <tr>
                            <th>Placa</th>
                            <th>Marca</th>
                            <th>Modelo</th>
                            <th>Color</th>
                            <th></th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($vehiculos as $vehiculo): ?>

                            <tr>

                                <td>
                                    <strong>
                                        <?= htmlspecialchars($vehiculo['placa']) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= htmlspecialchars($vehiculo['marca']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($vehiculo['modelo']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($vehiculo['color'] ?: '-') ?>
                                </td>

                                <td class="text-end">
                                    <a
                                        href="index.php?controller=mechanic&action=viewCase&veh_id=<?= (int)$vehiculo['id'] ?>"
                                        class="btn btn-primary btn-sm">
                                        Ver motocicleta
                                    </a>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </div>
    </div>

<?php else: ?>

    <div class="alert alert-warning">
        Este cliente todavía no tiene vehículos asociados.
    </div>

<?php endif; ?>

<div class="mt-3">

    <a
        href="index.php?controller=cliente&action=index"
        class="btn btn-secondary">
        ← Volver a clientes
    </a>

</div>