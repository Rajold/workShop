
<h2>Gestión de clientes</h2>

<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="text-muted mb-0">
        Clientes registrados en el taller
    </p>
</div>

<?php if (!empty($clientes)): ?>

    <div class="card">
        <div class="card-body">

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

                    <tbody>
                        <?php foreach ($clientes as $cliente): ?>
                            <tr>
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
