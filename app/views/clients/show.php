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


<!-- HISTORIAL DE REPARACIONES -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4>Historial de reparaciones</h4>

    <span class="badge bg-primary">
        <?= count($historial) ?> reparación(es)
    </span>
</div>

<?php if (!empty($historial)): ?>

    <div class="card mb-4">
        <div class="card-body">

            <div class="table-responsive">
                <table class="table table-hover align-middle">

                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Motocicleta</th>
                            <th>Causa / Diagnóstico</th>
                            <th>Estado</th>
                            <th>Valor cobrado</th>
                            <th></th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($historial as $caso): ?>

                            <tr>
                                <td>
                                    <?= htmlspecialchars($caso['fecha_ingreso'] ?? '-') ?>
                                </td>

                                <td>
                                    <strong>
                                        <?= htmlspecialchars($caso['placa']) ?>
                                    </strong>
                                    <br>
                                    <small class="text-muted">
                                        <?= htmlspecialchars(trim(($caso['marca'] ?? '') . ' ' . ($caso['modelo'] ?? ''))) ?>
                                    </small>
                                </td>

                                <td>
                                    <strong>
                                        <?= htmlspecialchars($caso['causa'] ?: 'Sin causa registrada') ?>
                                    </strong>

                                    <?php if (!empty($caso['diagnostico'])): ?>
                                        <br>
                                        <small class="text-muted">
                                            <?= htmlspecialchars($caso['diagnostico']) ?>
                                        </small>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php if ($caso['estado'] === 'abierto'): ?>
                                        <span class="badge bg-warning text-dark">
                                            Abierto
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-success">
                                            Cerrado
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php if ($caso['precio_cobrado'] !== null): ?>
                                        $<?= number_format((float)$caso['precio_cobrado'], 0, ',', '.') ?>
                                    <?php else: ?>
                                        <span class="text-muted">Pendiente</span>
                                    <?php endif; ?>
                                </td>

                                <td class="text-end">
                                    <a
                                        href="index.php?controller=mechanic&action=viewCase&veh_id=<?= (int)$caso['vehiculo_id'] ?>"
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

    <div class="alert alert-info">
        Este cliente todavía no tiene reparaciones registradas.
    </div>

<?php endif; ?>


<!-- HISTORIAL DE CRÉDITO DEL CLIENTE -->
<div class="d-flex justify-content-between align-items-center mb-3 mt-4">
    <h4>Cuenta de crédito</h4>

    <span class="badge bg-primary">
        Saldo disponible:
        $<?= number_format((float)$saldoCredito, 0, ',', '.') ?>
    </span>
</div>

<div class="card mb-4">
    <div class="card-body">

        <?php if (!empty($historialCredito)): ?>

            <div class="table-responsive">
                <table class="table table-hover align-middle">

                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Movimiento</th>
                            <th>Reparación</th>
                            <th>Descripción</th>
                            <th>Registrado por</th>
                            <th class="text-end">Valor</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($historialCredito as $movimiento): ?>

                            <tr>
                                <td>
                                    <?= htmlspecialchars($movimiento['fecha']) ?>
                                </td>

                                <td>
                                    <?php if ($movimiento['tipo'] === 'generado'): ?>
                                        <span class="badge bg-success">
                                            Crédito generado
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-info text-dark">
                                            Crédito aplicado
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    Caso #<?= (int)$movimiento['caso_id'] ?>
                                    <br>
                                    <small class="text-muted">
                                        <?= htmlspecialchars($movimiento['placa'] ?? '') ?>
                                    </small>
                                </td>

                                <td>
                                    <?= htmlspecialchars($movimiento['descripcion'] ?? '') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($movimiento['usuario_nombre'] ?? '') ?>
                                </td>

                                <td class="text-end fw-bold">
                                    <?php if ($movimiento['tipo'] === 'generado'): ?>
                                        <span class="text-success">
                                            +$<?= number_format((float)$movimiento['monto'], 0, ',', '.') ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-danger">
                                            -$<?= number_format((float)$movimiento['monto'], 0, ',', '.') ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>
            </div>

        <?php else: ?>

            <div class="text-muted">
                Este cliente todavía no tiene movimientos de crédito.
            </div>

        <?php endif; ?>

    </div>
</div>



<div class="mt-3">

    <a
        href="index.php?controller=cliente&action=index"
        class="btn btn-secondary">
        ← Volver a clientes
    </a>

</div>