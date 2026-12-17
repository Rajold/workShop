<?php
// app/views/mechanic/case_view.php
?>

<!-- Estilos específicos de la ficha -->
<link
    href="css/case_view.css"
    rel="stylesheet">

<script>
    document.title = <?= json_encode(
        strtoupper((string)($vehicle['placa'] ?? 'CASO')) . ' | WorkShop',
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
    ) ?>;
</script>

<div class="container mt-4 case-view">

    <!-- CABECERA SUPERIOR -->
    <div class="case-topbar">

        <!-- IZQUIERDA: PDF -->
        <div class="case-topbar-left">

            <a
                href="index.php?controller=case&action=imprimir&case_id=<?= $caso['id'] ?>"
                target="_blank"
                class="btn btn-danger">

                <i class="bi bi-file-earmark-pdf"></i>
                Imprimir PDF

            </a>

        </div>


        <!-- DERECHA: USUARIO + TIEMPO -->
        <div class="case-topbar-right">




            <?php if (!empty($tiempoCaso)): ?>

                <div
                    class="case-duration"
                    data-case-duration
                    data-seconds="<?= (int)$tiempoCaso['segundos'] ?>"
                    data-active="<?= $tiempoCaso['activo'] ? '1' : '0' ?>">

                    <div class="case-duration-icon">
                        <i class="bi bi-clock-history"></i>
                    </div>

                    <div class="case-duration-content">

                        <span class="case-duration-label">
                            Tiempo en taller
                        </span>

                        <strong
                            class="case-duration-value"
                            data-case-duration-value>
                            Calculando...
                        </strong>

                    </div>

                    <span
                        class="case-duration-status"
                        data-case-duration-status>
                    </span>

                </div>

            <?php endif; ?>

        </div>

    </div>


    <h2 class="mb-4">Ficha del vehículo</h2>



    <?php if ($vehicle): ?>


        <?php if (!empty($pendingItems)): ?>

            <div class="alert alert-warning shadow-sm mb-4">

                <h5 class="mb-3">
                    ⚠ Pendientes del vehículo
                </h5>

                <ul class="mb-0">

                    <?php foreach ($pendingItems as $pending): ?>

                        <li>

                            <?= htmlspecialchars($pending['descripcion']) ?>

                        </li>

                    <?php endforeach; ?>

                </ul>

            </div>

        <?php endif; ?>

        <div class="card mb-4 case-vehicle-header">
            <div class="card-body p-4">

                <div class="case-vehicle-top">

                    <div>
                        <h3 class="mb-1 case-vehicle-title">

                            <?php if (!empty($vehicle['display_name'])): ?>

                                🏍️ <?= htmlspecialchars($vehicle['display_name']) ?>

                            <?php else: ?>

                                🏍️ <?= htmlspecialchars($vehicle['marca']) ?>
                                <?= htmlspecialchars($vehicle['modelo']) ?>

                            <?php endif; ?>

                        </h3>

                        <?php if (!empty($vehicle['tipo_moto'])): ?>

                            <div class="case-vehicle-subtitle mb-2">

                                <?= htmlspecialchars($vehicle['tipo_moto']) ?>

                                <?php if (!empty($vehicle['cilindrada'])): ?>

                                    • <?= (int)$vehicle['cilindrada'] ?> cc

                                <?php endif; ?>

                            </div>

                        <?php endif; ?>

                        <?php
                        $plate = $vehicle['placa'];
                        include __DIR__ . '/../components/license_plate.php';
                        ?>

                        <!-- <div class="license-plate">
        <div class="plate-number">
            <?= strtoupper($vehicle['placa']) ?>
        </div> 
        <div class="country">
            COLOMBIA
        </div>
    </div> -->

                        <p class="mb-1 case-vehicle-info-item">
                            <strong>Propietario:</strong>
                            <?= htmlspecialchars($vehicle['propietario']) ?>
                        </p>
                        <p class="case-vehicle-info-item">
                            <strong>Teléfono:</strong>
                            <?= htmlspecialchars($vehicle['telefono'] ?? '-') ?>
                        </p>

                        <?php
                        $telefono = preg_replace('/\D/', '', $vehicle['telefono']);

                        $mensaje = urlencode(
                            "Hola {$vehicle['propietario']}, le escribimos desde el taller respecto a su vehículo de placa {$vehicle['placa']}."
                        );
                        ?>

                        <a class="btn btn-success"
                            target="_blank"
                            href="https://wa.me/57<?= $telefono ?>?text=<?= $mensaje ?>">
                            💬 WhatsApp
                        </a>

                        <p class="mb-0 case-vehicle-info-item">
                            <strong>Color:</strong>
                            <?= htmlspecialchars($vehicle['color']) ?>
                        </p>

                        <div class="case-vehicle-edit">
                            <button
                                type="button"
                                class="btn btn-outline-primary"
                                data-bs-toggle="modal"
                                data-bs-target="#modalEditarVehiculo">

                                ✏️ Editar datos del vehículo

                            </button>
                        </div>

                    </div>

                    <div class="text-end">

                        <?php if (!empty($caso)): ?>

                            <?php if ($caso['estado'] === 'abierto'): ?>

                                <span class="badge bg-success fs-6">
                                    🟢 Caso abierto
                                </span>

                            <?php else: ?>

                                <span class="badge bg-secondary fs-6">
                                    ⚫ Caso cerrado
                                </span>



                                <?php if ($caso['estado'] === 'cerrado'): ?>

                                    <?php if (!empty($hasOpenCase)): ?>

                                        <button
                                            class="btn btn-secondary mt-3 w-100"
                                            disabled
                                            title="Ya existe un caso abierto para este vehículo">

                                            🆕 Nuevo caso (no disponible)

                                        </button>

                                    <?php else: ?>

                                        <!-- Botón abre el modal -->
                                        <button
                                            type="button"
                                            class="btn btn-success mt-3 w-100"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalNuevoCaso">

                                            🆕 Crear nuevo caso

                                        </button>



                                    <?php endif; ?>

                                <?php endif; ?>



                            <?php endif; ?>

                            <div class="mt-3">

                                <small class="text-muted">

                                    Caso #<?= $caso['id'] ?><br>

                                    <?= htmlspecialchars($caso['fecha_ingreso']) ?>

                                </small>

                            </div>

                        <?php endif; ?>

                    </div>

                </div>

            </div>
        </div>
    <?php else: ?>

        <div class="alert alert-warning">
            Ningún vehículo seleccionado.
        </div>

    <?php endif; ?>


    <!-- =========================================================
     HISTORIAL DEL VEHÍCULO
     ========================================================= -->

    <details class="case-collapsible case-collapsible-history">
        <summary>
            <span class="case-collapsible-title">
                <span class="case-collapsible-icon">📚</span>
                <span>Historial del vehículo</span>
            </span>
            <span class="case-collapsible-meta">
                <?= count($cases) ?> <?= count($cases) === 1 ? 'caso' : 'casos' ?>
            </span>
        </summary>

        <div class="case-collapsible-body">
            <?php if (!empty($cases)): ?>
                <div class="case-history">
                    <?php foreach ($cases as $c): ?>
                        <?php
                        $isCurrent = ((int)$c['id'] === (int)$caso['id']);
                        $isOpen = ($c['estado'] === 'abierto');
                        ?>
                        <div class="case-history-item">
                            <div class="card shadow-sm case-history-card <?= $isCurrent ? 'case-history-current' : '' ?>">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start gap-3">
                                        <div>
                                            <div class="case-history-number">Caso #<?= (int)$c['id'] ?></div>
                                            <div class="case-history-date"><?= htmlspecialchars($c['fecha_ingreso'], ENT_QUOTES, 'UTF-8') ?></div>
                                        </div>
                                        <div>
                                            <?php if ($isOpen): ?>
                                                <span class="case-status case-status-open">🟢 Abierto</span>
                                            <?php else: ?>
                                                <span class="case-status case-status-closed">⚫ Cerrado</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="case-history-cause">
                                        <?= htmlspecialchars($c['causa'] ?: 'Sin descripción', ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                    <div class="case-actions mt-3">
                                        <a class="btn btn-sm btn-outline-primary" href="index.php?controller=mechanic&action=viewCase&veh_id=<?= $vehicle['id'] ?>&case_id=<?= $c['id'] ?>">
                                            👁 Ver caso
                                        </a>
                                        <?php if ($c['estado'] === 'cerrado'): ?>
                                            <a class="btn btn-sm btn-outline-secondary" target="_blank" href="index.php?controller=case&action=imprimir&case_id=<?= $c['id'] ?>">
                                                📄 PDF
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-info mb-0">El vehículo no tiene casos registrados.</div>
            <?php endif; ?>
        </div>
    </details>

    <div class="case-section-title">
        <span class="section-icon">🔧</span>
        Ficha del caso
    </div>

    <?php if ($caso): ?>
        <div class="card shadow-sm mb-4 border-0">

            <div class="card-body">

                <div class="case-data-grid">

                    <div class="case-data-item">
                        <span class="case-data-label">
                            Causa del ingreso
                        </span>

                        <div class="case-data-value">
                            <?= htmlspecialchars(
                                $caso['causa'] ?? '',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </div>
                    </div>


                    <div class="case-data-item">
                        <span class="case-data-label">
                            Estado
                        </span>

                        <div class="case-data-value">
                            <?php if ($caso['estado'] === 'abierto'): ?>

                                <span class="case-status case-status-open">
                                    🟢 Caso abierto
                                </span>

                            <?php else: ?>

                                <span class="case-status case-status-closed">
                                    ⚫ Caso cerrado
                                </span>

                            <?php endif; ?>
                        </div>
                    </div>


                    <div class="case-data-item">
                        <span class="case-data-label">
                            Observaciones
                        </span>

                        <div class="case-data-value">
                            <?= nl2br(htmlspecialchars(
                                $caso['observaciones'] ?? '',
                                ENT_QUOTES,
                                'UTF-8'
                            )) ?>
                        </div>
                    </div>


                    <div class="case-data-item">
                        <span class="case-data-label">
                            Diagnóstico
                        </span>

                        <div class="case-data-value">
                            <?= nl2br(htmlspecialchars(
                                $caso['diagnostico'] ?? '',
                                ENT_QUOTES,
                                'UTF-8'
                            )) ?>
                        </div>
                    </div>

                </div>

            </div>

        </div>

        <?php if (!empty($pendingItems)): ?>

            <div class="case-pending-panel">

                <div class="case-pending-header">

                    <div>
                        <div class="case-pending-title">
                            📌 Pendientes del vehículo
                        </div>

                        <div class="case-pending-subtitle">
                            Trabajos o elementos pendientes de resolver
                        </div>
                    </div>

                    <span class="case-pending-count">
                        <?= count($pendingItems) ?>
                    </span>

                </div>

                <div class="case-pending-body">

                    <?php foreach ($pendingItems as $pending): ?>

                        <div class="case-pending-item">

                            <div class="case-pending-description">

                                <?= nl2br(
                                    htmlspecialchars(
                                        $pending['descripcion'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    )
                                ) ?>

                            </div>

                            <small class="text-muted">

                                Creado en caso #<?= $pending['caso_origen'] ?>

                                ·

                                <?= htmlspecialchars($pending['usuario']) ?>

                            </small>

                            <div class="case-pending-actions">
                                <button
                                    type="button"
                                    class="btn btn-success btn-sm btn-resolve-pending"

                                    data-bs-toggle="modal"
                                    data-bs-target="#resolvePendingModal"

                                    data-pending-id="<?= $pending['id'] ?>"
                                    data-case-id="<?= $caso['id'] ?>"
                                    data-veh-id="<?= $veh_id ?>"
                                    data-description="<?= htmlspecialchars($pending['descripcion'], ENT_QUOTES) ?>">

                                    👨‍🔧 Convertir en mano de obra

                                </button>

                                <a
                                    href="index.php?controller=inventory&action=selectForCase&case_id=<?= $caso['id'] ?>&veh_id=<?= $veh_id ?>&pending_id=<?= $pending['id'] ?>"
                                    class="btn btn-primary btn-sm">

                                    🔩 Convertir en repuesto

                                </a>

                                <a
                                    href="index.php?controller=mechanic&action=discardPending&pending_id=<?= $pending['id'] ?>&case_id=<?= $caso['id'] ?>&veh_id=<?= $veh_id ?>"
                                    class="btn btn-outline-danger btn-sm"

                                    onclick="return confirm('¿Descartar este pendiente?');">

                                    ❌ Descartar

                                </a>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>

        <?php endif; ?>


        <?php if (!empty($compatibleParts)): ?>

            <details class="case-collapsible case-collapsible-compatible">
                <summary>
                    <span class="case-collapsible-title">
                        <span class="case-collapsible-icon">🔩</span>
                        <span>Repuestos compatibles</span>
                    </span>
                    <span class="case-collapsible-meta">
                        <?= count($compatibleParts) ?> encontrados
                    </span>
                </summary>

                <div class="case-collapsible-body">
                    <div class="list-group list-group-flush">

                        <?php foreach ($compatibleParts as $part): ?>
                            <?php
                            $stock = (float)$part['stock_actual'];
                            $precioVenta = (float)($part['precio_venta'] ?? 0);

                            if ($stock <= 0) {
                                $badge = 'danger';
                                $texto = 'Agotado';
                            } elseif ($stock <= (float)$part['stock_minimo']) {
                                $badge = 'warning';
                                $texto = 'Stock bajo';
                            } else {
                                $badge = 'success';
                                $texto = 'Disponible';
                            }
                            ?>

                            <div class="list-group-item case-compatible-item">

                                <div class="d-flex justify-content-between align-items-center gap-3">
                                    <div>
                                        <strong>
                                            <?= htmlspecialchars($part['nombre']) ?>
                                        </strong>
                                        <br>
                                        <small class="text-muted">
                                            <?= htmlspecialchars($part['codigo']) ?>
                                        </small>
                                    </div>

                                    <div class="text-end">
                                        <span class="badge bg-<?= $badge ?>">
                                            <?= $texto ?>
                                        </span>
                                        <br>
                                        <small>
                                            Stock: <?= $stock ?>
                                        </small>
                                    </div>
                                </div>

                                <?php if (
                                    !empty($caso) &&
                                    $caso['estado'] === 'abierto' &&
                                    $stock > 0
                                ): ?>

                                    <form
                                        method="POST"
                                        action="index.php?controller=inventory&action=addCompatiblePart"
                                        class="mt-3">
                                        <input
                                            type="hidden"
                                            name="case_id"
                                            value="<?= (int)$caso['id'] ?>">

                                        <input
                                            type="hidden"
                                            name="veh_id"
                                            value="<?= (int)$veh_id ?>">

                                        <input
                                            type="hidden"
                                            name="parte_id"
                                            value="<?= (int)$part['id'] ?>">

                                        <div class="row g-2 align-items-end">

                                            <div class="col-6 col-md-3">
                                                <label class="form-label small">
                                                    Cantidad
                                                </label>

                                                <input
                                                    type="number"
                                                    name="cantidad"
                                                    class="form-control form-control-sm"
                                                    min="0.01"
                                                    max="<?= htmlspecialchars((string)$stock) ?>"
                                                    step="0.01"
                                                    value="1"
                                                    required>
                                            </div>

                                            <div class="col-6 col-md-4">
                                                <label class="form-label small">
                                                    Precio de venta
                                                </label>

                                                <input
                                                    type="number"
                                                    name="precio_venta"
                                                    class="form-control form-control-sm"
                                                    min="0"
                                                    step="0.01"
                                                    value="<?= htmlspecialchars((string)$precioVenta) ?>"
                                                    required>
                                            </div>

                                            <div class="col-12 col-md-5">
                                                <button
                                                    type="submit"
                                                    class="btn btn-sm btn-primary w-100">
                                                    ➕ Agregar al caso
                                                </button>
                                            </div>

                                        </div>
                                    </form>

                                <?php endif; ?>

                            </div>

                        <?php endforeach; ?>

                    </div>
                </div>
            </details>

        <?php endif; ?>


        <?php if ($caso['estado'] === 'abierto'): ?>
            <div class="case-work-panel">
                <?php if (empty($activeSession)): ?>
                    <div class="case-work-header">

                        <div>
                            <div class="case-work-title">
                                🔧 Sesión de trabajo
                            </div>

                            <div class="case-work-subtitle">
                                Inicie una sesión para registrar trabajos realizados en este caso.
                            </div>
                        </div>

                        <span class="case-work-status case-work-status-inactive">
                            ● Sin sesión activa
                        </span>

                    </div>

                    <form
                        method="post"
                        action="index.php?controller=mechanic&action=startSession">

                        <input
                            type="hidden"
                            name="case_id"
                            value="<?= $caso['id'] ?>">

                        <button
                            type="submit"
                            class="btn btn-primary case-work-start">

                            ▶ Iniciar sesión de trabajo

                        </button>

                    </form>
                <?php else: ?>
                    <div class="case-work-header">

                        <div>
                            <div class="case-work-title">
                                🔧 Sesión de trabajo
                            </div>

                            <div class="case-work-subtitle">
                                Registre aquí los trabajos y elementos utilizados.
                            </div>
                        </div>

                        <span class="case-work-status case-work-status-active">
                            ● Sesión activa
                        </span>

                    </div>

                    <div class="case-work-actions-title">
                        Acciones del caso
                    </div>
                    <div class="case-work-actions">

                        <a
                            href="index.php?controller=inventory&action=selectForCase&case_id=<?= $caso['id'] ?>&veh_id=<?= $veh_id ?>"
                            class="btn btn-primary">

                            <i class="bi bi-box-seam"></i>
                            Agregar repuesto

                        </a>

                        <button
                            id="btnGuardarCompra"
                            type="button"
                            class="btn btn-outline-primary"
                            data-bs-toggle="modal"
                            data-bs-target="#modalCompraDirecta">

                            🛒 Registrar compra directa

                        </button>

                    </div>
                    <div class="case-work-form-title">
                        Registrar avance
                    </div>
                    <form method="post">
                        <div class="mb-3">
                            <textarea name="nuevo_avance" rows="4" class="form-control" placeholder="Describa el avance..." required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tipo de avance</label>

                            <select name="tipo" class="form-control" required>
                                <option value="">Seleccione...</option>

                                <option value="Mano de obra">
                                    Mano de obra
                                </option>

                                <option value="Pendiente">
                                    Pendiente
                                </option>
                            </select>
                        </div>

                        <div class="mb-3" id="valorContainer">

                            <label class="form-label">Valor</label>

                            <input
                                type="number"
                                class="form-control"
                                id="valor"
                                name="valor"
                                min="0"
                                step="0.01">

                        </div>
                        <button type="submit" class="btn btn-success">Guardar avance</button>
                    </form>

                    <div class="case-work-end">

                        <form
                            method="post"
                            action="index.php?controller=mechanic&action=endSession">

                            <input
                                type="hidden"
                                name="session_id"
                                value="<?= $activeSession['id'] ?>">

                            <button
                                type="submit"
                                class="btn btn-outline-danger">

                                ■ Terminar sesión de trabajo

                            </button>

                        </form>

                    </div>
                <?php endif; ?>
            </div>
            <!-- =========================================================
     RESUMEN COMERCIAL DEL CASO
     ========================================================= -->

            <div class="case-section-title">
                <span class="section-icon">💰</span>
                Resumen del servicio
            </div>

            <div class="case-financial-summary">

                <!-- Mano de obra -->
                <div class="case-financial-card">
                    <div class="case-financial-label">
                        👨‍🔧 Mano de obra
                    </div>

                    <div class="case-financial-value">
                        $<?= number_format(
                                (float)$financial['mano_obra'],
                                0,
                                ',',
                                '.'
                            ) ?>
                    </div>
                </div>


                <!-- Repuestos -->
                <div class="case-financial-card">
                    <div class="case-financial-label">
                        🔩 Repuestos
                    </div>

                    <div class="case-financial-value">
                        $<?= number_format(
                                (float)$financial['total_repuestos_venta'],
                                0,
                                ',',
                                '.'
                            ) ?>
                    </div>
                </div>


                <!-- Total -->
                <div class="case-financial-card case-financial-total">
                    <div class="case-financial-label">
                        Total del servicio
                    </div>

                    <div class="case-financial-value">
                        $<?= number_format(
                                (float)$financial['total_venta_teorica'],
                                0,
                                ',',
                                '.'
                            ) ?>
                    </div>
                </div>

            </div>


        <?php else: ?>

            <div class="alert alert-success">
                <h5 class="mb-0">✅ Caso cerrado</h5>
            </div>

            <!-- Botón para reabrir caso -->
            <button
                type="button"
                class="btn btn-outline-danger w-100 mb-4 py-2 fw-semibold"
                data-bs-toggle="modal"
                data-bs-target="#modalReabrirCaso">

                🔓 Reabrir caso

            </button>

            <div class="card border-success shadow-sm mb-4">

                <div class="card-header bg-success text-white">
                    <strong>📊 Resumen del casos</strong>
                </div>

                <div class="card-body">

                    <div class="row mb-4">

                        <div class="col-md-6 mx-auto">

                            <div class="card border-success shadow-sm h-100">

                                <div class="card-body text-center">

                                    <h6 class="text-muted mb-2">
                                        💰 Total cobrado
                                    </h6>

                                    <h2 class="text-success mb-0">
                                        $<?= number_format(
                                                (float)$caso['precio_cobrado'] -
                                                    (float)($caso['descuento'] ?? 0),
                                                0,
                                                ',',
                                                '.'
                                            ) ?>
                                    </h2>

                                </div>

                            </div>

                        </div>

                    </div>

                </div>

            </div>



        <?php endif; ?>


        <details class="case-collapsible case-collapsible-advances">

            <summary>
                <span class="case-collapsible-title">
                    <span class="case-collapsible-icon">📋</span>
                    <span>Historial de avances</span>
                </span>

                <span class="case-collapsible-meta">
                    <?= count($avances) ?>
                    <?= count($avances) === 1 ? 'registro' : 'registros' ?>
                </span>
            </summary>

            <div class="case-collapsible-body">
                <?php require __DIR__ . '/partials/_advance_history.php'; ?>
            </div>

        </details>

        <details class="case-collapsible case-collapsible-parts">

            <summary>
                <span class="case-collapsible-title">
                    <span class="case-collapsible-icon">🔩</span>
                    <span>Repuestos utilizados</span>
                </span>

                <span class="case-collapsible-meta">
                    <?= count($caseParts) ?>
                    <?= count($caseParts) === 1 ? 'artículo' : 'artículos' ?>
                </span>
            </summary>

            <div class="case-collapsible-body">

                <?php
                $puedeGestionarRepuestos =
                    ($caso['estado'] ?? '') === 'abierto'
                    && (
                        (int)($caso['mecanico_id'] ?? 0) === (int)($_SESSION['user_id'] ?? 0)
                        || ($_SESSION['user_role'] ?? '') === 'admin'
                    );
                ?>
                <?php if (!empty($caseParts)): ?>

                    <section class="case-parts-section mb-4">

                        <div class="case-parts-heading">
                            <div>
                                <div class="case-parts-eyebrow">DETALLE DEL SERVICIO</div>
                                <h5 class="case-parts-title">🔩 Repuestos utilizados</h5>
                                <p class="case-parts-subtitle">
                                    Piezas y materiales registrados en este caso
                                </p>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table case-parts-table">
                                <thead>
                                    <tr>
                                        <th>Artículo</th>
                                        <th class="text-center">Cant.</th>
                                        <th class="text-end">Precio unitario</th>
                                        <th class="text-end">Subtotal</th>
                                        <?php if ($puedeGestionarRepuestos): ?>
                                            <th class="text-center">Acciones</th>
                                        <?php endif; ?>
                                    </tr>
                                </thead>

                                <tbody>
                                    <?php foreach ($caseParts as $part): ?>
                                        <tr>
                                            <td>
                                                <div class="case-part-name">
                                                    <?= htmlspecialchars(
                                                        $part['nombre'],
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ) ?>
                                                </div>

                                                <div class="case-part-brand">
                                                    <?= htmlspecialchars(
                                                        $part['marca'] ?? '',
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ) ?>
                                                </div>
                                            </td>

                                            <td class="text-center">
                                                <span class="case-part-quantity">
                                                    <?= htmlspecialchars(
                                                        (string)$part['cantidad'],
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ) ?>
                                                </span>
                                            </td>

                                            <td class="text-end text-nowrap">
                                                $<?= number_format(
                                                        (float)$part['precio_unitario'],
                                                        0,
                                                        ',',
                                                        '.'
                                                    ) ?>
                                            </td>

                                            <td class="text-end text-nowrap">
                                                <strong class="case-part-subtotal">
                                                    $<?= number_format(
                                                            (float)$part['subtotal'],
                                                            0,
                                                            ',',
                                                            '.'
                                                        ) ?>
                                                </strong>
                                            </td>
                                            <?php if ($puedeGestionarRepuestos): ?>
                                                <td class="text-center text-nowrap">

                                                    <form
                                                        method="POST"
                                                        action="index.php?controller=inventory&action=updateCasePart"
                                                        class="d-inline-flex align-items-center gap-1 mb-1">
                                                        <input
                                                            type="hidden"
                                                            name="case_id"
                                                            value="<?= (int)$caso['id'] ?>">

                                                        <input
                                                            type="hidden"
                                                            name="case_part_id"
                                                            value="<?= (int)$part['id'] ?>">

                                                        <input
                                                            type="number"
                                                            name="cantidad"
                                                            class="form-control form-control-sm"
                                                            style="width: 75px;"
                                                            min="0.01"
                                                            step="0.01"
                                                            value="<?= htmlspecialchars((string)$part['cantidad'], ENT_QUOTES, 'UTF-8') ?>"
                                                            title="Cantidad"
                                                            required>

                                                        <input
                                                            type="number"
                                                            name="precio_venta"
                                                            class="form-control form-control-sm"
                                                            style="width: 105px;"
                                                            min="0"
                                                            step="0.01"
                                                            value="<?= htmlspecialchars((string)$part['precio_unitario'], ENT_QUOTES, 'UTF-8') ?>"
                                                            title="Precio unitario"
                                                            required>

                                                        <button
                                                            type="submit"
                                                            class="btn btn-sm btn-outline-primary"
                                                            title="Guardar cambios">
                                                            💾
                                                        </button>
                                                    </form>

                                                    <form
                                                        method="POST"
                                                        action="index.php?controller=inventory&action=deleteCasePart"
                                                        class="d-inline"
                                                        onsubmit="return confirm('¿Eliminar este repuesto del caso y devolver la cantidad al inventario?');">
                                                        <input
                                                            type="hidden"
                                                            name="case_id"
                                                            value="<?= (int)$caso['id'] ?>">

                                                        <input
                                                            type="hidden"
                                                            name="case_part_id"
                                                            value="<?= (int)$part['id'] ?>">

                                                        <button
                                                            type="submit"
                                                            class="btn btn-sm btn-outline-danger"
                                                            title="Eliminar repuesto">
                                                            🗑
                                                        </button>
                                                    </form>

                                                </td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                    </section>

                <?php else: ?>

                    <div class="alert alert-warning mb-0">
                        No hay repuestos registrados en este caso.
                    </div>

                <?php endif; ?>

            </div>

        </details>


        <?php
        $puedeGestionarCompras =
            ($caso['estado'] ?? '') === 'abierto'
            && (
                (int)($caso['mecanico_id'] ?? 0) ===
                (int)($_SESSION['user_id'] ?? 0)
                || ($_SESSION['user_role'] ?? '') === 'admin'
            );
        ?>

        <details class="case-collapsible case-collapsible-purchases">
            <summary>
                <span class="case-collapsible-title">
                    <span class="case-collapsible-icon">🛒</span>
                    <span>Compras directas</span>
                </span>
                <span class="case-collapsible-meta">
                    <?= count($casePurchases ?? []) ?>
                    <?= count($casePurchases ?? []) === 1 ? 'registro' : 'registros' ?>
                </span>
            </summary>

            <div class="case-collapsible-body p-0">
                <div class="card shadow-sm">

                    <div class="card-header bg-primary text-white">
                        <strong>🛒 Compras directas</strong>
                    </div>

                    <div class="card-body p-0">
                        <div class="table-responsive">

                            <table class="table table-hover table-sm mb-0">

                                <thead class="table-light">
                                    <tr>
                                        <th>Descripción</th>
                                        <th>Proveedor</th>
                                        <th class="text-end">Cantidad</th>
                                        <th class="text-end">Precio unitario</th>
                                        <th class="text-end">Subtotal</th>

                                        <?php if ($puedeGestionarCompras): ?>
                                            <th class="text-center">Acciones</th>
                                        <?php endif; ?>
                                    </tr>
                                </thead>

                                <tbody>

                                    <?php if (empty($casePurchases)): ?>

                                        <tr>
                                            <td
                                                colspan="<?= $puedeGestionarCompras ? 6 : 5 ?>"
                                                class="text-center text-muted py-3">
                                                No hay compras directas registradas
                                                en este caso.
                                            </td>
                                        </tr>

                                    <?php else: ?>

                                        <?php foreach ($casePurchases as $purchase): ?>

                                            <tr>

                                                <?php if ($puedeGestionarCompras): ?>

                                                    <td colspan="5">

                                                        <div class="d-flex flex-wrap align-items-center gap-2">

                                                            <div class="flex-grow-1">

                                                                <strong>
                                                                    <?= htmlspecialchars(
                                                                        $purchase['descripcion'] ?? '',
                                                                        ENT_QUOTES,
                                                                        'UTF-8'
                                                                    ) ?>
                                                                </strong>

                                                                <div class="small text-muted">

                                                                    Proveedor:
                                                                    <?= htmlspecialchars(
                                                                        $purchase['proveedor'] ?? 'No especificado',
                                                                        ENT_QUOTES,
                                                                        'UTF-8'
                                                                    ) ?>

                                                                    <span class="mx-2">|</span>

                                                                    Cantidad:
                                                                    <?= number_format(
                                                                        (float)$purchase['cantidad'],
                                                                        2,
                                                                        ',',
                                                                        '.'
                                                                    ) ?>

                                                                    <span class="mx-2">|</span>

                                                                    Precio unitario:
                                                                    $<?= number_format(
                                                                            (float)$purchase['precio_unitario'],
                                                                            0,
                                                                            ',',
                                                                            '.'
                                                                        ) ?>

                                                                    <span class="mx-2">|</span>

                                                                    Subtotal:
                                                                    <strong>
                                                                        $<?= number_format(
                                                                                (float)$purchase['subtotal'],
                                                                                0,
                                                                                ',',
                                                                                '.'
                                                                            ) ?>
                                                                    </strong>

                                                                </div>

                                                            </div>

                                                            <button
                                                                type="button"
                                                                class="btn btn-sm btn-outline-primary btn-editar-compra"
                                                                data-compra-id="<?= (int)$purchase['id'] ?>"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#modalCompraDirecta"
                                                                title="Editar compra">

                                                                <i class="bi bi-pencil-square"></i>
                                                                Editar

                                                            </button>

                                                        </div>

                                                    </td>

                                                    <td class="text-center">

                                                        <?php if ((int)($purchase['total_financiaciones'] ?? 0) === 0): ?>

                                                            <form
                                                                method="POST"
                                                                action="index.php?controller=case&action=deleteCompraDirecta"
                                                                onsubmit="return confirm('¿Eliminar esta compra directa? Esta acción no se puede deshacer.');">

                                                                <input
                                                                    type="hidden"
                                                                    name="caso_id"
                                                                    value="<?= (int)$caso['id'] ?>">

                                                                <input
                                                                    type="hidden"
                                                                    name="compra_id"
                                                                    value="<?= (int)$purchase['id'] ?>">

                                                                <button
                                                                    type="submit"
                                                                    class="btn btn-sm btn-outline-danger"
                                                                    title="Eliminar compra">
                                                                    🗑
                                                                </button>

                                                            </form>

                                                        <?php else: ?>

                                                            <button
                                                                type="button"
                                                                class="btn btn-sm btn-outline-secondary"
                                                                disabled
                                                                title="No se puede eliminar: tiene financiación registrada">
                                                                🔒
                                                            </button>

                                                        <?php endif; ?>

                                                    </td>

                                                <?php else: ?>

                                                    <td>
                                                        <?= htmlspecialchars($purchase['descripcion'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                                    </td>

                                                    <td>
                                                        <?= htmlspecialchars($purchase['proveedor'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                                    </td>

                                                    <td class="text-end">
                                                        <?= number_format((float)$purchase['cantidad'], 2, ',', '.') ?>
                                                    </td>

                                                    <td class="text-end">
                                                        $<?= number_format((float)$purchase['precio_unitario'], 0, ',', '.') ?>
                                                    </td>

                                                    <td class="text-end fw-bold">
                                                        $<?= number_format((float)$purchase['subtotal'], 0, ',', '.') ?>
                                                    </td>

                                                <?php endif; ?>

                                            </tr>

                                        <?php endforeach; ?>

                                    <?php endif; ?>

                                </tbody>

                            </table>

                        </div>
                    </div>
                </div>
            </div>
        </details>


        <?php if (!empty($caso['id'])): ?>

            <?php
            $casoCerrado = ($caso['estado'] === 'cerrado');
            $puedePagar = !$casoCerrado ||
                ($saldoPendiente !== null && $saldoPendiente > 0);
            ?>

            <div class="card mt-4 border-primary">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Cuenta del cliente</h5>
                </div>

                <div class="card-body">

                    <div class="row mb-3">

                        <div class="col-md-4 mb-3">
                            <strong>Abonado en efectivo:</strong>
                            <div class="fs-5 text-success">
                                $<?= number_format((float)$totalPagado, 0, ',', '.') ?>
                            </div>
                        </div>

                        <?php if (!empty($vehicle['cliente_id'])): ?>

                            <div class="col-md-4 mb-3">
                                <strong>Crédito aplicado:</strong>
                                <div class="fs-5 text-primary">
                                    $<?= number_format((float)$creditoAplicado, 0, ',', '.') ?>
                                </div>
                            </div>

                            <div class="col-md-4 mb-3">
                                <strong>Crédito disponible:</strong>
                                <div class="fs-5 text-info">
                                    $<?= number_format((float)$creditoDisponible, 0, ',', '.') ?>
                                </div>
                            </div>

                        <?php endif; ?>

                        <?php if ($casoCerrado): ?>

                            <div class="col-md-4 mb-3">
                                <strong>Valor neto:</strong>
                                <div class="fs-5">
                                    $<?= number_format((float)$valorNeto, 0, ',', '.') ?>
                                </div>
                            </div>

                            <div class="col-md-4 mb-3">
                                <strong>Total cubierto:</strong>
                                <div class="fs-5 text-success">
                                    $<?= number_format((float)$totalCubierto, 0, ',', '.') ?>
                                </div>
                            </div>

                            <div class="col-md-4 mb-3">
                                <strong>Saldo pendiente:</strong>
                                <div class="fs-5 <?= $saldoPendiente > 0 ? 'text-danger' : 'text-success' ?>">
                                    $<?= number_format(max(0, (float)$saldoPendiente), 0, ',', '.') ?>
                                </div>
                            </div>

                        <?php else: ?>

                            <div class="col-md-8 mb-3">
                                <strong>Estado de la cuenta:</strong>
                                <div class="text-muted">
                                    Reparación abierta. El valor definitivo se establecerá al cerrar el caso.
                                </div>
                            </div>

                        <?php endif; ?>

                    </div>

                    <hr>

                    <?php if ($puedePagar): ?>
                        <h6>Registrar abono</h6>

                        <?php if (!empty($cuentasPago)): ?>

                            <form method="POST"
                                action="index.php?controller=case&action=pagar">

                                <input type="hidden"
                                    name="caso_id"
                                    value="<?= (int)$caso['id'] ?>">

                                <input type="hidden"
                                    name="veh_id"
                                    value="<?= (int)$veh_id ?>">

                                <input type="hidden"
                                    name="token_pago"
                                    value="<?= htmlspecialchars($tokenPago ?? '', ENT_QUOTES, 'UTF-8') ?>">

                                <div class="row g-3">

                                    <div class="col-md-4">
                                        <label class="form-label">Cuenta de ingreso</label>

                                        <select name="cuenta_id" class="form-select" required>
                                            <option value="">Seleccionar cuenta</option>

                                            <?php foreach ($cuentasPago as $cuenta): ?>
                                                <option value="<?= (int)$cuenta['id'] ?>">
                                                    <?= htmlspecialchars($cuenta['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                                </option>
                                            <?php endforeach; ?>

                                        </select>
                                    </div>

                                    <div class="col-md-3">
                                        <label class="form-label">Monto del abono</label>

                                        <input type="number"
                                            name="monto"
                                            class="form-control"
                                            min="0.01"
                                            step="0.01"
                                            required>
                                    </div>

                                    <div class="col-md-5">
                                        <label class="form-label">Observación</label>

                                        <input type="text"
                                            name="observacion"
                                            class="form-control"
                                            maxlength="255"
                                            placeholder="Opcional">
                                    </div>

                                    <div class="col-12">
                                        <button type="submit" class="btn btn-success">
                                            Registrar abono
                                        </button>
                                    </div>

                                </div>
                            </form>

                        <?php else: ?>

                            <div class="alert alert-warning mb-0">
                                No hay cuentas financieras activas para recibir pagos.
                            </div>

                        <?php endif; ?>

                    <?php else: ?>

                        <div class="alert alert-success">
                            La cuenta está completamente pagada.
                        </div>

                    <?php endif; ?>

                    <?php
                    $puedeAplicarCredito =
                        $casoCerrado
                        && !empty($vehicle['cliente_id'])
                        && $creditoDisponible > 0
                        && $saldoPendiente > 0;

                    $tokenCredito = bin2hex(random_bytes(16));
                    ?>

                    <?php if ($puedeAplicarCredito): ?>

                        <hr>

                        <h6>Aplicar crédito del cliente</h6>

                        <form method="POST"
                            action="index.php?controller=case&action=aplicarCredito">

                            <input type="hidden"
                                name="caso_id"
                                value="<?= (int)$caso['id'] ?>">

                            <input type="hidden"
                                name="veh_id"
                                value="<?= (int)$veh_id ?>">

                            <input type="hidden"
                                name="token_credito"
                                value="<?= htmlspecialchars($tokenCredito, ENT_QUOTES, 'UTF-8') ?>">

                            <div class="row g-3">

                                <div class="col-md-4">
                                    <label class="form-label">Crédito disponible</label>
                                    <input type="text"
                                        class="form-control"
                                        value="$<?= number_format((float)$creditoDisponible, 0, ',', '.') ?>"
                                        readonly>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">Saldo pendiente</label>
                                    <input type="text"
                                        class="form-control"
                                        value="$<?= number_format((float)$saldoPendiente, 0, ',', '.') ?>"
                                        readonly>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">Monto a aplicar</label>
                                    <input type="number"
                                        name="monto_credito"
                                        class="form-control"
                                        min="0.01"
                                        max="<?= number_format(min($creditoDisponible, $saldoPendiente), 2, '.', '') ?>"
                                        step="0.01"
                                        required>
                                </div>

                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary">
                                        Aplicar crédito
                                    </button>
                                </div>

                            </div>
                        </form>

                    <?php endif; ?>

                    <hr>

                    <h6>Historial de abonos</h6>

                    <?php if (!empty($pagos)): ?>

                        <div class="table-responsive">
                            <table class="table table-sm table-striped align-middle">
                                <thead>
                                    <tr>
                                        <th>Fecha</th>
                                        <th>Cuenta</th>
                                        <th>Registrado por</th>
                                        <th>Observación</th>
                                        <th class="text-end">Monto</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <?php foreach ($pagos as $pago): ?>
                                        <tr>
                                            <td>
                                                <?= htmlspecialchars($pago['fecha_pago'], ENT_QUOTES, 'UTF-8') ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($pago['cuenta_nombre'], ENT_QUOTES, 'UTF-8') ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($pago['usuario_nombre'], ENT_QUOTES, 'UTF-8') ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($pago['observacion'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                            </td>

                                            <td class="text-end">
                                                $<?= number_format((float)$pago['monto'], 0, ',', '.') ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                    <?php else: ?>

                        <p class="text-muted mb-0">
                            Todavía no se han registrado abonos para esta reparación.
                        </p>

                    <?php endif; ?>

                </div>
            </div>

        <?php endif; ?>


        <div class="row mt-4">

            <div class="col-12">



            </div>

        </div>

        <?php if (!empty($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= htmlspecialchars($_SESSION['success_message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <?php if (!empty($_SESSION['error_message'])): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($_SESSION['error_message']) ?>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>









        <?php if (!empty($caseObligations)): ?>

            <?php
            $totalObligaciones = 0;
            $totalAbonadoObligaciones = 0;
            $totalPendienteObligaciones = 0;

            foreach ($caseObligations as $obligacion) {
                $totalObligaciones += (float)$obligacion['monto'];
                $totalAbonadoObligaciones += (float)$obligacion['abonado'];
                $totalPendienteObligaciones += (float)$obligacion['pendiente'];
            }
            ?>

            <details class="case-collapsible case-collapsible-obligations">
                <summary>
                    <span class="case-collapsible-title">
                        <span class="case-collapsible-icon">💳</span>
                        <span>Obligaciones de compras directas</span>
                    </span>

                    <span class="case-collapsible-meta">
                        Pendiente:
                        $<?= number_format($totalPendienteObligaciones, 0, ',', '.') ?>
                    </span>
                </summary>

                <div class="case-collapsible-body p-0">

                    <div class="card shadow-sm">

                        <div class="card-header bg-warning text-dark">
                            <strong>💳 Obligaciones pendientes</strong>
                        </div>

                        <div class="card-body">

                            <div class="row g-3 mb-3">

                                <div class="col-md-4">
                                    <small class="text-muted">Valor financiado</small>
                                    <div class="fw-bold">
                                        $<?= number_format($totalObligaciones, 0, ',', '.') ?>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <small class="text-muted">Total abonado</small>
                                    <div class="fw-bold text-success">
                                        $<?= number_format($totalAbonadoObligaciones, 0, ',', '.') ?>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <small class="text-muted">Saldo pendiente</small>
                                    <div class="fw-bold text-danger">
                                        $<?= number_format($totalPendienteObligaciones, 0, ',', '.') ?>
                                    </div>
                                </div>

                            </div>

                            <div class="table-responsive">

                                <table class="table table-hover table-sm align-middle">

                                    <thead class="table-light">
                                        <tr>
                                            <th>Compra</th>
                                            <th>Origen</th>
                                            <th class="text-end">Valor</th>
                                            <th class="text-end">Abonado</th>
                                            <th class="text-end">Pendiente</th>
                                            <th>Estado</th>
                                            <th>Registrar pago</th>
                                        </tr>
                                    </thead>

                                    <tbody>

                                        <?php foreach ($caseObligations as $obligacion): ?>

                                            <tr>
                                                <td>
                                                    <strong>
                                                        <?= htmlspecialchars($obligacion['descripcion']) ?>
                                                    </strong>

                                                    <?php if (!empty($obligacion['proveedor'])): ?>
                                                        <br>
                                                        <small class="text-muted">
                                                            <?= htmlspecialchars($obligacion['proveedor']) ?>
                                                        </small>
                                                    <?php endif; ?>
                                                </td>

                                                <td>
                                                    <?php if ($obligacion['origen'] === 'personal'): ?>
                                                        Dinero personal
                                                    <?php else: ?>
                                                        Crédito proveedor
                                                    <?php endif; ?>
                                                </td>

                                                <td class="text-end">
                                                    $<?= number_format((float)$obligacion['monto'], 0, ',', '.') ?>
                                                </td>

                                                <td class="text-end text-success">
                                                    $<?= number_format((float)$obligacion['abonado'], 0, ',', '.') ?>
                                                </td>

                                                <td class="text-end fw-bold">
                                                    $<?= number_format((float)$obligacion['pendiente'], 0, ',', '.') ?>
                                                </td>

                                                <td>
                                                    <?php if ($obligacion['estado'] === 'pagada'): ?>
                                                        <span class="badge bg-success">Pagada</span>
                                                    <?php elseif ($obligacion['estado'] === 'abono parcial'): ?>
                                                        <span class="badge bg-warning text-dark">Abono parcial</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-danger">Pendiente</span>
                                                    <?php endif; ?>

                                                </td>

                                                <td style="min-width: 260px;">

                                                    <?php if ((float)$obligacion['pendiente'] > 0): ?>

                                                        <form method="POST"
                                                            action="index.php?controller=case&action=pagarObligacionCompra">

                                                            <input type="hidden"
                                                                name="caso_id"
                                                                value="<?= (int)$caso['id'] ?>">

                                                            <input type="hidden"
                                                                name="veh_id"
                                                                value="<?= (int)$veh_id ?>">

                                                            <input type="hidden"
                                                                name="financiacion_id"
                                                                value="<?= (int)$obligacion['financiacion_id'] ?>">

                                                            <input type="hidden"
                                                                name="token_pago_obligacion"
                                                                value="<?= bin2hex(random_bytes(16)) ?>">

                                                            <div class="mb-2">
                                                                <select
                                                                    name="cuenta_id"
                                                                    class="form-select form-select-sm"
                                                                    required>

                                                                    <option value="">
                                                                        Cuenta de pago
                                                                    </option>

                                                                    <?php foreach ($cuentasPago as $cuenta): ?>

                                                                        <?php if (in_array($cuenta['tipo'], ['caja', 'banco'], true)): ?>

                                                                            <option value="<?= (int)$cuenta['id'] ?>">
                                                                                <?= htmlspecialchars($cuenta['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                                                                (<?= ucfirst($cuenta['tipo']) ?>)
                                                                            </option>

                                                                        <?php endif; ?>

                                                                    <?php endforeach; ?>

                                                                </select>
                                                            </div>

                                                            <div class="mb-2">
                                                                <input
                                                                    type="number"
                                                                    name="monto"
                                                                    class="form-control form-control-sm"
                                                                    min="0.01"
                                                                    max="<?= number_format((float)$obligacion['pendiente'], 2, '.', '') ?>"
                                                                    step="0.01"
                                                                    placeholder="Valor a pagar"
                                                                    required>
                                                            </div>

                                                            <div class="mb-2">
                                                                <input
                                                                    type="text"
                                                                    name="observacion"
                                                                    class="form-control form-control-sm"
                                                                    maxlength="255"
                                                                    placeholder="Observación (opcional)">
                                                            </div>

                                                            <button
                                                                type="submit"
                                                                class="btn btn-sm btn-outline-primary w-100">
                                                                Registrar pago
                                                            </button>

                                                        </form>

                                                    <?php else: ?>

                                                        <span class="text-success">
                                                            <i class="bi bi-check-circle"></i>
                                                            Obligación saldada
                                                        </span>

                                                    <?php endif; ?>

                                                </td>
                                            </tr>

                                        <?php endforeach; ?>


                                    </tbody>

                                </table>

                            </div>

                        </div>
                    </div>

                    <?php if (!empty($obligationPayments)): ?>

                        <div class="card shadow-sm mt-3">

                            <div class="card-header">
                                <strong>📜 Historial de pagos de obligaciones</strong>
                            </div>

                            <div class="table-responsive">

                                <table class="table table-sm table-hover mb-0">

                                    <thead class="table-light">
                                        <tr>
                                            <th>Fecha</th>
                                            <th>Compra</th>
                                            <th>Cuenta utilizada</th>
                                            <th class="text-end">Monto</th>
                                            <th>Registrado por</th>
                                        </tr>
                                    </thead>

                                    <tbody>

                                        <?php foreach ($obligationPayments as $pagoObligacion): ?>

                                            <tr>
                                                <td>
                                                    <?= htmlspecialchars($pagoObligacion['fecha_pago']) ?>
                                                </td>

                                                <td>
                                                    <?= htmlspecialchars($pagoObligacion['compra_descripcion']) ?>
                                                </td>

                                                <td>
                                                    <?= htmlspecialchars($pagoObligacion['cuenta_nombre']) ?>
                                                </td>

                                                <td class="text-end fw-bold">
                                                    $<?= number_format((float)$pagoObligacion['monto'], 0, ',', '.') ?>
                                                </td>

                                                <td>
                                                    <?= htmlspecialchars($pagoObligacion['usuario_nombre']) ?>
                                                </td>
                                            </tr>

                                        <?php endforeach; ?>

                                    </tbody>

                                </table>

                            </div>
                        </div>

                    <?php endif; ?>

                </div>
            </details>

        <?php endif; ?>







        <?php if ($caso['estado'] === 'abierto'): ?>
            <!-- Acción final: cerrar el caso después de revisar los registros y el balance -->
            <button
                type="button"
                class="btn btn-warning w-100 mt-3 py-2 fw-semibold"
                data-bs-toggle="modal"
                data-bs-target="#modalCerrarCaso">
                🏁 Cerrar caso
            </button>
        <?php endif; ?>

        <div class="modal fade" id="modalEditarAvance" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">

                    <form method="post" action="index.php?controller=mechanic&action=editAdvance">

                        <div class="modal-header">
                            <h5 class="modal-title">Editar avance</h5>

                            <button
                                type="button"
                                class="btn-close"
                                data-bs-dismiss="modal">
                            </button>
                        </div>

                        <div class="modal-body">

                            <input type="hidden" id="edit-id" name="id">

                            <div class="mb-3">
                                <label class="form-label">Descripción</label>

                                <textarea
                                    id="edit-descripcion"
                                    name="descripcion"
                                    class="form-control"
                                    rows="4"
                                    required></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Tipo</label>

                                <select name="tipo" class="form-control" required>

                                    <option value="">Seleccione...</option>

                                    <option value="Mano de obra">
                                        Mano de obra
                                    </option>

                                    <option value="Pendiente">
                                        Pendiente
                                    </option>

                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Valor</label>

                                <input
                                    id="edit-valor"
                                    type="number"
                                    name="valor"
                                    class="form-control"
                                    required>
                            </div>

                        </div>

                        <div class="modal-footer">

                            <button
                                type="button"
                                class="btn btn-secondary"
                                data-bs-dismiss="modal">

                                Cancelar

                            </button>

                            <button
                                type="submit"
                                class="btn btn-primary">

                                Guardar cambios

                            </button>

                        </div>

                    </form>

                </div>
            </div>
        </div>

    <?php else: ?>
        <div class="alert alert-warning">No hay caso seleccionado.</div>
    <?php endif; ?>
</div>

<!-- Modal Cerrar Caso -->
<div class="modal fade" id="modalCerrarCaso" tabindex="-1" aria-labelledby="modalCerrarCasoLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">

            <form method="post" action="index.php?controller=case&action=cerrar">

                <div class="modal-header bg-warning">
                    <h5 class="modal-title" id="modalCerrarCasoLabel">
                        🏁 Cerrar caso
                    </h5>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal">
                    </button>
                </div>

                <div class="modal-body">

                    <input
                        type="hidden"
                        name="caso_id"
                        value="<?= $caso['id'] ?>">



                    <hr>

                    <div class="mb-3">
                        <label class="form-label">
                            Precio cobrado al cliente
                        </label>

                        <input
                            type="number"
                            class="form-control"
                            id="precio_cobrado"
                            name="precio_cobrado"
                            min="0"
                            value="<?= (int)$financial['total_venta_teorica'] ?>"
                            required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            Descuento
                        </label>

                        <input
                            type="number"
                            class="form-control"
                            id="descuento"
                            name="descuento"
                            min="0"
                            value="0">
                    </div>


                    <div class="alert alert-success">

                        <h5>Resultado</h5>

                        <p>
                            Total facturado:
                            <strong id="totalCobrado">
                                $<?= number_format($financial['total_venta_teorica'], 0, ',', '.') ?>
                            </strong>
                        </p>

                        <p class="mb-0">
                            Anticipos recibidos:
                            <strong>
                                $<?= number_format($totalPagado, 0, ',', '.') ?>
                            </strong>
                        </p>

                    </div>

                    <?php if (!empty($vehicle['cliente_id'])): ?>

                        <div class="border rounded p-3 mb-3">

                            <h6>Distribución de excedentes</h6>

                            <p class="small text-muted">
                                Si los anticipos superan el valor neto de la reparación,
                                distribuye el excedente entre devolución y crédito del cliente.
                            </p>

                            <div class="alert alert-warning">
                                Excedente por distribuir:
                                <strong id="excedenteCalculado">$0</strong>
                                <div id="estadoDistribucion" class="small mt-1">
                                    No hay excedente pendiente de distribuir.
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">
                                    Devolución al cliente
                                </label>

                                <input
                                    type="number"
                                    class="form-control"
                                    name="devolucion_excedente"
                                    id="devolucion_excedente"
                                    min="0"
                                    step="1"
                                    value="0">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">
                                    Crédito a favor del cliente
                                </label>

                                <input
                                    type="number"
                                    class="form-control"
                                    name="credito_excedente"
                                    id="credito_excedente"
                                    min="0"
                                    step="1"
                                    value="0">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">
                                    Cuenta desde la que se hará la devolución
                                </label>

                                <select
                                    class="form-select"
                                    name="cuenta_devolucion_id"
                                    id="cuenta_devolucion_id">

                                    <option value="">
                                        Selecciona una cuenta
                                    </option>

                                    <?php foreach ($cuentasPago as $cuenta): ?>
                                        <option value="<?= (int)$cuenta['id'] ?>">
                                            <?= htmlspecialchars($cuenta['nombre']) ?>
                                        </option>
                                    <?php endforeach; ?>

                                </select>
                            </div>

                            <div class="alert alert-info mb-0">
                                <strong>Importante:</strong>
                                la devolución más el crédito deben coincidir con el excedente.
                            </div>

                        </div>

                    <?php endif; ?>


                    <p class="text-danger mb-0">
                        ¿Está seguro de cerrar este caso?
                    </p>

                </div>

                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal">

                        Cancelar

                    </button>

                    <button
                        type="submit"
                        class="btn btn-warning">

                        🏁 Cerrar caso

                    </button>

                </div>

            </form>

        </div>
    </div>
</div>

<!-- Modal Reabrir Caso -->
<div
    class="modal fade"
    id="modalReabrirCaso"
    tabindex="-1"
    aria-labelledby="modalReabrirCasoLabel"
    aria-hidden="true">

    <div class="modal-dialog">

        <div class="modal-content">

            <form
                method="post"
                action="index.php?controller=case&action=reabrir">

                <div class="modal-header bg-danger text-white">

                    <h5
                        class="modal-title"
                        id="modalReabrirCasoLabel">

                        🔓 Reabrir caso

                    </h5>

                    <button
                        type="button"
                        class="btn-close btn-close-white"
                        data-bs-dismiss="modal">
                    </button>

                </div>

                <div class="modal-body">

                    <input
                        type="hidden"
                        name="caso_id"
                        value="<?= $caso['id'] ?>">

                    <div class="alert alert-warning">

                        <strong>⚠️ Atención</strong>

                        <p class="mb-0 mt-2">
                            El cierre actual quedará registrado como histórico
                            y el caso volverá a estado abierto para continuar
                            trabajando en él.
                        </p>

                    </div>

                    <div class="mb-3">

                        <label
                            for="motivoReapertura"
                            class="form-label">

                            Motivo de la reapertura

                        </label>

                        <input
                            type="text"
                            class="form-control"
                            id="motivoReapertura"
                            name="motivo"
                            maxlength="100"
                            placeholder="Ej.: Trabajo adicional solicitado por el cliente"
                            required>

                    </div>

                    <div class="mb-3">

                        <label
                            for="comentarioReapertura"
                            class="form-label">

                            Comentario
                            <span class="text-muted">(opcional)</span>

                        </label>

                        <textarea
                            class="form-control"
                            id="comentarioReapertura"
                            name="comentario"
                            rows="4"
                            placeholder="Describa brevemente qué debe hacerse después de la reapertura..."></textarea>

                    </div>

                    <p class="text-danger mb-0">
                        ¿Está seguro de reabrir este caso?
                    </p>

                </div>

                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal">

                        Cancelar

                    </button>

                    <button
                        type="submit"
                        class="btn btn-danger">

                        🔓 Reabrir caso

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

<!-- Modal convertir pendiente a mano de obra -->
<div
    class="modal fade"
    id="resolvePendingModal"
    tabindex="-1">

    <div class="modal-dialog">

        <div class="modal-content">

            <form
                method="post"
                action="index.php?controller=mechanic&action=resolvePending">

                <div class="modal-header">

                    <h5 class="modal-title">

                        Resolver pendiente

                    </h5>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal">
                    </button>

                </div>

                <div class="modal-body">

                    <input
                        type="hidden"
                        name="pending_id"
                        id="pending_id">

                    <input
                        type="hidden"
                        name="case_id"
                        id="case_id">

                    <input
                        type="hidden"
                        name="veh_id"
                        id="veh_id">

                    <div class="mb-3">

                        <label class="form-label">

                            Descripción

                        </label>

                        <textarea
                            class="form-control"
                            rows="4"
                            name="descripcion"
                            id="descripcion"
                            required></textarea>

                    </div>

                    <div class="mb-3">

                        <label class="form-label">

                            Valor mano de obra

                        </label>

                        <input
                            type="number"
                            class="form-control"
                            name="valor"
                            value="0"
                            min="0"
                            required>

                    </div>

                </div>

                <div class="modal-footer">

                    <button
                        class="btn btn-secondary"
                        data-bs-dismiss="modal"
                        type="button">

                        Cancelar

                    </button>

                    <button
                        class="btn btn-success"
                        type="submit">

                        Guardar

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

<script type="application/json" id="datosComprasDirectas">
    <?=
    json_encode(
        $casePurchases,
        JSON_HEX_TAG |
            JSON_HEX_APOS |
            JSON_HEX_QUOT |
            JSON_HEX_AMP |
            JSON_UNESCAPED_UNICODE
    )
    ?>
</script>

<!-- Modal registrar compra directa -->
<div
    class="modal fade"
    id="modalCompraDirecta"
    tabindex="-1"
    aria-labelledby="modalCompraDirectaLabel"
    aria-hidden="true">

    <div class="modal-dialog">

        <div class="modal-content">

            <form method="post" action="index.php?controller=case&action=registrarCompraDirecta">

                <div class="modal-header bg-primary text-white">

                    <span id="tituloModalCompra">Registrar compra directa</span>

                    <button
                        type="button"
                        class="btn-close btn-close-white"
                        data-bs-dismiss="modal">
                    </button>

                </div>

                <div class="modal-body">

                    <input
                        type="hidden"
                        name="caso_id"
                        value="<?= $caso['id'] ?>">

                    <input
                        type="hidden"
                        name="compra_id"
                        id="compra_id"
                        value="">

                    <div class="alert alert-info">

                        Este artículo se comprará específicamente
                        para este caso y no se agregará al inventario general.

                    </div>

                    <div class="mb-3">

                        <label class="form-label fw-bold">
                            Descripción
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            name="descripcion"
                            placeholder=""
                            required>

                    </div>

                    <div class="mb-3">

                        <label class="form-label">
                            Proveedor
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            name="proveedor"
                            placeholder="">

                    </div>

                    <div class="row">

                        <div class="col-md-4 mb-3">

                            <label class="form-label">
                                Cantidad
                            </label>

                            <input
                                type="number"
                                class="form-control"
                                id="cantidadCompra"
                                name="cantidad"
                                min="0.01"
                                step="0.01"
                                value="1"
                                required>

                        </div>

                        <div class="col-md-4 mb-3">

                            <label class="form-label">
                                Costo unitario
                            </label>

                            <input
                                type="number"
                                class="form-control"
                                id="costoUnitarioCompra"
                                name="costo_unitario"
                                min="0"
                                step="1"
                                placeholder="$">

                            <small class="text-muted">
                                Lo que pagó el taller
                            </small>

                        </div>

                        <div class="col-md-4 mb-3">

                            <label class="form-label">
                                Precio unitario
                            </label>

                            <input
                                type="number"
                                class="form-control"
                                name="precio_unitario"
                                min="0"
                                step="1"
                                placeholder="$"
                                required>

                            <small class="text-muted">
                                Lo que se cobra al cliente
                            </small>

                        </div>

                    </div>


                    <!-- FINANCIACIÓN DE LA COMPRA -->

                    <div class="card border-primary mb-3">

                        <div class="card-header bg-light">
                            <strong>💰 ¿Cómo se financiará esta compra?</strong>
                        </div>

                        <div class="card-body">

                            <div class="alert alert-info py-2">
                                El costo de adquisición debe distribuirse entre las
                                fuentes de financiación seleccionadas.
                            </div>

                            <div class="mb-3">
                                <label class="form-label">
                                    Costo total de adquisición
                                </label>

                                <div class="form-control bg-light fw-bold"
                                    id="costoTotalFinanciacion">
                                    $0
                                </div>
                            </div>

                            <div id="listaFinanciacion">

                                <div class="fila-financiacion border rounded p-3 mb-3"
                                    data-index="0">

                                    <div class="row align-items-end">

                                        <div class="col-md-5 mb-2">

                                            <div class="col-md-7 mb-2">

                                                <label class="form-label">
                                                    Origen del dinero
                                                </label>

                                                <select
                                                    class="form-select medio-financiacion"
                                                    required>

                                                    <option value="">Seleccionar origen...</option>

                                                    <option value="personal">Dinero personal</option>

                                                    <option value="credito">Crédito proveedor</option>

                                                    <?php foreach ($cuentasPago as $cuenta): ?>

                                                        <option
                                                            value="<?= htmlspecialchars($cuenta['tipo'] . '|' . (int)$cuenta['id'], ENT_QUOTES, 'UTF-8') ?>">

                                                            <?= htmlspecialchars(ucfirst($cuenta['tipo']) . ' — ' . $cuenta['nombre'], ENT_QUOTES, 'UTF-8') ?>

                                                        </option>

                                                    <?php endforeach; ?>

                                                </select>

                                                <input
                                                    type="hidden"
                                                    class="origen-financiacion"
                                                    name="financiacion[0][origen]"
                                                    value="">

                                                <input
                                                    type="hidden"
                                                    class="cuenta-financiacion"
                                                    name="financiacion[0][cuenta_id]"
                                                    value="">

                                            </div>

                                            <div class="col-md-5 mb-2">

                                                <label class="form-label">
                                                    Monto financiado
                                                </label>

                                                <input
                                                    type="number"
                                                    class="form-control monto-financiacion"
                                                    name="financiacion[0][monto]"
                                                    min="0.01"
                                                    step="0.01"
                                                    placeholder="$"
                                                    required>

                                            </div>

                                            <div class="col-md-3 mb-2">

                                                <button
                                                    type="button"
                                                    class="btn btn-outline-danger w-100 eliminar-financiacion"
                                                    disabled>

                                                    <i class="bi bi-trash"></i>

                                                </button>

                                            </div>

                                        </div>

                                        <div class="mb-1">

                                            <input
                                                type="text"
                                                class="form-control"
                                                name="financiacion[0][observacion]"
                                                placeholder="Observación (opcional)">

                                        </div>

                                    </div>

                                </div>

                                <template id="plantillaFinanciacion">

                                    <div class="fila-financiacion border rounded p-3 mb-3"
                                        data-index="__INDEX__">

                                        <div class="row align-items-end">

                                            <div class="col-md-7 mb-2">

                                                <label class="form-label">
                                                    Origen del dinero
                                                </label>

                                                <select
                                                    class="form-select medio-financiacion"
                                                    required>

                                                    <option value="">Seleccionar origen...</option>

                                                    <option value="personal">Dinero personal</option>

                                                    <option value="credito">Crédito proveedor</option>

                                                    <?php foreach ($cuentasPago as $cuenta): ?>

                                                        <option
                                                            value="<?= htmlspecialchars($cuenta['tipo'] . '|' . (int)$cuenta['id'], ENT_QUOTES, 'UTF-8') ?>">

                                                            <?= htmlspecialchars(ucfirst($cuenta['tipo']) . ' — ' . $cuenta['nombre'], ENT_QUOTES, 'UTF-8') ?>

                                                        </option>

                                                    <?php endforeach; ?>

                                                </select>

                                                <input
                                                    type="hidden"
                                                    class="origen-financiacion"
                                                    name="financiacion[__INDEX__][origen]"
                                                    value="">

                                                <input
                                                    type="hidden"
                                                    class="cuenta-financiacion"
                                                    name="financiacion[__INDEX__][cuenta_id]"
                                                    value="">

                                            </div>



                                            <div class="col-md-5 mb-2">

                                                <label class="form-label">
                                                    Monto financiado
                                                </label>

                                                <input
                                                    type="number"
                                                    class="form-control monto-financiacion"
                                                    name="financiacion[__INDEX__][monto]"
                                                    min="0.01"
                                                    step="0.01"
                                                    placeholder="$"
                                                    required>

                                            </div>

                                            <div class="col-md-3 mb-2">

                                                <button
                                                    type="button"
                                                    class="btn btn-outline-danger w-100 eliminar-financiacion">

                                                    <i class="bi bi-trash"></i>

                                                </button>

                                            </div>

                                        </div>

                                        <div class="mb-1">

                                            <input
                                                type="text"
                                                class="form-control"
                                                name="financiacion[__INDEX__][observacion]"
                                                placeholder="Observación (opcional)">

                                        </div>

                                    </div>

                                </template>

                                <button
                                    type="button"
                                    class="btn btn-outline-primary btn-sm"
                                    id="agregarFinanciacion">

                                    <i class="bi bi-plus-circle"></i>
                                    Agregar otro medio de financiación

                                </button>

                                <hr>

                                <div class="d-flex justify-content-between">
                                    <strong>Total financiado:</strong>
                                    <strong id="totalFinanciado">$0</strong>
                                </div>

                                <div class="d-flex justify-content-between mt-2">
                                    <strong>Saldo por distribuir:</strong>
                                    <strong id="saldoFinanciacion">$0</strong>
                                </div>

                                <div id="estadoFinanciacion"
                                    class="alert alert-warning mt-3 mb-0 py-2">

                                    Pendiente de completar la financiación.

                                </div>

                            </div>

                        </div>
                        <!-- FIN DE FINANCIACIÓN -->


                        <div class="mb-3">

                            <label class="form-label">
                                Observación
                            </label>

                            <textarea
                                class="form-control"
                                name="observacion"
                                rows="3"
                                placeholder="Información adicional sobre la compra..."></textarea>

                        </div>

                    </div>

                    <div class="modal-footer">

                        <button
                            type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">

                            Cancelar

                        </button>

                        <button
                            type="submit"
                            class="btn btn-primary"
                            id="btnGuardarCompraModal">

                            🛒 Registrar compra

                        </button>

                    </div>

            </form>

        </div>

    </div>

</div>

<!-- Modal para Editar datos del vehículo -->
<div
    class="modal fade"
    id="modalEditarVehiculo"
    tabindex="-1"
    aria-labelledby="modalEditarVehiculoLabel"
    aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">

            <form
                method="post"
                action="index.php?controller=mechanic&action=updateVehicle">

                <div class="modal-header">

                    <h5
                        class="modal-title"
                        id="modalEditarVehiculoLabel">

                        ✏️ Editar datos del vehículo

                    </h5>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Cerrar">
                    </button>

                </div>

                <div class="modal-body">

                    <input
                        type="hidden"
                        name="veh_id"
                        value="<?= (int)$vehicle['id'] ?>">

                    <input
                        type="hidden"
                        name="case_id"
                        value="<?= (int)($caso['id'] ?? 0) ?>">

                    <div class="mb-3">

                        <label
                            for="editarPlaca"
                            class="form-label">

                            Placa

                        </label>

                        <input
                            type="text"
                            class="form-control text-uppercase"
                            id="editarPlaca"
                            name="placa"
                            value="<?= htmlspecialchars($vehicle['placa']) ?>"
                            maxlength="10"
                            required>

                    </div>

                    <div class="mb-3">

                        <label
                            for="editarPropietario"
                            class="form-label">

                            Propietario

                        </label>

                        <input
                            type="text"
                            class="form-control"
                            id="editarPropietario"
                            name="propietario"
                            value="<?= htmlspecialchars($vehicle['propietario']) ?>"
                            required>

                    </div>

                    <div class="mb-3">

                        <label
                            for="editarTelefono"
                            class="form-label">

                            Teléfono

                        </label>

                        <input
                            type="text"
                            class="form-control"
                            id="editarTelefono"
                            name="telefono"
                            value="<?= htmlspecialchars($vehicle['telefono'] ?? '') ?>"
                            maxlength="20">

                    </div>

                    <div class="mb-3">

                        <label
                            for="editarColor"
                            class="form-label">

                            Color

                        </label>

                        <input
                            type="text"
                            class="form-control"
                            id="editarColor"
                            name="color"
                            value="<?= htmlspecialchars($vehicle['color'] ?? '') ?>"
                            maxlength="50">

                    </div>

                    <div class="alert alert-info mb-0">

                        <small>
                            Estos cambios actualizarán los datos actuales del
                            vehículo sin modificar el historial de sus casos.
                        </small>

                    </div>

                </div>

                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal">

                        Cancelar

                    </button>

                    <button
                        type="submit"
                        class="btn btn-primary">

                        💾 Guardar cambios

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

<script>
    document.querySelectorAll('.btn-resolve-pending').forEach(function(button) {

        button.addEventListener('click', function() {

            document.getElementById('pending_id').value =
                this.dataset.pendingId;

            document.getElementById('case_id').value =
                this.dataset.caseId;

            document.getElementById('veh_id').value =
                this.dataset.vehId;

            document.getElementById('descripcion').value =
                this.dataset.description;

        });

    });
</script>

<script>
    const costoRepuestos = <?= (float)$financial['total_repuestos_costo'] ?>;
    const totalPagado = <?= json_encode((float)$totalPagado) ?>;

    const precio = document.getElementById('precio_cobrado');
    const descuento = document.getElementById('descuento');

    const lblTotal = document.getElementById('totalCobrado');
    const lblUtilidad = document.getElementById('utilidad');

    const devolucion = document.getElementById('devolucion_excedente');
    const credito = document.getElementById('credito_excedente');
    const cuentaDevolucion = document.getElementById('cuenta_devolucion_id');

    const lblExcedente = document.getElementById('excedenteCalculado');
    const estadoDistribucion = document.getElementById('estadoDistribucion');

    const formatoMoneda = valor =>
        '$' + valor.toLocaleString('es-CO');

    function actualizarResumen() {

        const p = Math.max(0, parseFloat(precio.value) || 0);
        const d = Math.max(0, parseFloat(descuento.value) || 0);

        const total = Math.max(0, p - d);
        const utilidad = total - costoRepuestos;

        const excedente = Math.max(0, totalPagado - total);

        lblTotal.textContent = formatoMoneda(total);

        if (lblUtilidad) {
            lblUtilidad.textContent = formatoMoneda(utilidad);
        }

        if (lblExcedente && devolucion && credito) {

            lblExcedente.textContent = formatoMoneda(excedente);

            const montoDevolucion = Math.max(
                0,
                parseFloat(devolucion.value) || 0
            );

            const montoCredito = Math.max(
                0,
                parseFloat(credito.value) || 0
            );

            const distribuido = montoDevolucion + montoCredito;
            const diferencia = Math.round((excedente - distribuido) * 100) / 100;

            if (excedente === 0) {

                estadoDistribucion.textContent =
                    'No hay excedente pendiente de distribuir.';

                estadoDistribucion.className = 'small mt-1 text-muted';

            } else if (Math.abs(diferencia) < 0.01) {

                estadoDistribucion.textContent =
                    'Distribución completa.';

                estadoDistribucion.className = 'small mt-1 text-success';

            } else if (diferencia > 0) {

                estadoDistribucion.textContent =
                    'Faltan por distribuir ' + formatoMoneda(diferencia);

                estadoDistribucion.className = 'small mt-1 text-danger';

            } else {

                estadoDistribucion.textContent =
                    'Hay un exceso de ' + formatoMoneda(Math.abs(diferencia));

                estadoDistribucion.className = 'small mt-1 text-danger';
            }
        }
    }

    precio.addEventListener('input', actualizarResumen);
    descuento.addEventListener('input', actualizarResumen);

    if (devolucion) {
        devolucion.addEventListener('input', actualizarResumen);
    }


    if (credito) {
        credito.addEventListener('input', actualizarResumen);
    }

    const formularioCierre = document.querySelector(
        '#modalCerrarCaso form'
    );

    if (formularioCierre) {
        formularioCierre.addEventListener('submit', function(event) {

            const p = Math.max(0, parseFloat(precio.value) || 0);
            const d = Math.max(0, parseFloat(descuento.value) || 0);

            const excedente = Math.max(0, totalPagado - (p - d));

            const montoDevolucion = devolucion ?
                Math.max(0, parseFloat(devolucion.value) || 0) :
                0;

            const montoCredito = credito ?
                Math.max(0, parseFloat(credito.value) || 0) :
                0;

            if (excedente > 0) {

                const distribuido = montoDevolucion + montoCredito;

                if (Math.abs(distribuido - excedente) > 0.01) {
                    event.preventDefault();
                    alert('La devolución y el crédito deben sumar exactamente el excedente.');
                    return;
                }

                if (montoDevolucion > 0 && cuentaDevolucion && !cuentaDevolucion.value) {
                    event.preventDefault();
                    alert('Selecciona la cuenta desde la que se hará la devolución.');
                    cuentaDevolucion.focus();
                    return;
                }
            }
        });
    }

    actualizarResumen();
</script>

<script>
    document.addEventListener('DOMContentLoaded', function() {

        document.querySelectorAll('.editar-avance').forEach(function(btn) {

            btn.addEventListener('click', function() {

                document.getElementById('edit-id').value = this.dataset.id;

                document.getElementById('edit-descripcion').value =
                    this.dataset.descripcion;

                document.getElementById('edit-tipo').value =
                    this.dataset.tipo;

                document.getElementById('edit-valor').value =
                    this.dataset.valor;

            });

        });

    });
</script>

<script>
    document.addEventListener('DOMContentLoaded', function() {

        const tipo = document.querySelector('select[name="tipo"]');
        const valorContainer = document.getElementById('valorContainer');
        const valor = document.getElementById('valor');

        function actualizarFormulario() {

            if (!tipo || !valorContainer || !valor) {
                return;
            }

            if (tipo.value === 'Pendiente') {

                valorContainer.style.display = 'none';
                valor.required = false;
                valor.value = '';

            } else {

                valorContainer.style.display = '';
                valor.required = true;

            }
        }

        if (tipo) {
            tipo.addEventListener('change', actualizarFormulario);
            actualizarFormulario();
        }

    });
</script>

<?php if (
    !empty($caso) &&
    $caso['estado'] === 'cerrado' &&
    empty($hasOpenCase)
): ?>

    <div
        class="modal fade"
        id="modalNuevoCaso"
        tabindex="-1"
        aria-labelledby="modalNuevoCasoLabel"
        aria-hidden="true">

        <div class="modal-dialog modal-lg modal-dialog-centered">

            <div class="modal-content">

                <div class="modal-header">

                    <div>
                        <h5
                            class="modal-title"
                            id="modalNuevoCasoLabel">

                            🆕 Crear nuevo caso

                        </h5>

                        <small class="text-muted">
                            <?= htmlspecialchars($vehicle['marca'] ?? '') ?>
                            <?= htmlspecialchars($vehicle['modelo'] ?? '') ?>
                            ·
                            <?= htmlspecialchars($vehicle['placa'] ?? '') ?>
                        </small>
                    </div>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Cerrar">
                    </button>

                </div>


                <form
                    method="POST"
                    action="index.php?controller=case&action=nuevoDesdeExistente">

                    <div class="modal-body">

                        <input
                            type="hidden"
                            name="vehiculo_id"
                            value="<?= htmlspecialchars($caso['vehiculo_id']) ?>">

                        <input
                            type="hidden"
                            name="referencia_anterior"
                            value="<?= htmlspecialchars($caso['id']) ?>">


                        <!-- TIPO DE INGRESO -->

                        <div class="mb-4">

                            <label class="form-label fw-bold">
                                Tipo de nuevo ingreso
                            </label>

                            <div class="row g-3">

                                <div class="col-md-6">

                                    <label class="border rounded p-3 d-block h-100">

                                        <div class="form-check">

                                            <input
                                                class="form-check-input"
                                                type="radio"
                                                name="tipo_ingreso"
                                                id="ingresoRelacionado"
                                                value="relacionado"
                                                checked>

                                            <label
                                                class="form-check-label fw-semibold"
                                                for="ingresoRelacionado">

                                                🔄 Continuación del caso anterior

                                            </label>

                                        </div>

                                        <small class="text-muted d-block mt-2 ms-4">

                                            El vehículo regresa por la misma falla
                                            o por un problema relacionado.

                                        </small>

                                    </label>

                                </div>


                                <div class="col-md-6">

                                    <label class="border rounded p-3 d-block h-100">

                                        <div class="form-check">

                                            <input
                                                class="form-check-input"
                                                type="radio"
                                                name="tipo_ingreso"
                                                id="ingresoNuevo"
                                                value="nuevo">

                                            <label
                                                class="form-check-label fw-semibold"
                                                for="ingresoNuevo">

                                                🆕 Falla o servicio diferente

                                            </label>

                                        </div>

                                        <small class="text-muted d-block mt-2 ms-4">

                                            Se inicia un trabajo diferente al
                                            realizado anteriormente.

                                        </small>

                                    </label>

                                </div>

                            </div>

                        </div>


                        <!-- MOTIVO -->

                        <div class="mb-4">

                            <label
                                for="motivo_ingreso"
                                class="form-label fw-bold">

                                Motivo del ingreso

                            </label>

                            <textarea
                                class="form-control"
                                name="motivo_ingreso"
                                id="motivo_ingreso"
                                rows="3"
                                placeholder="Describa por qué el vehículo ingresa nuevamente al taller..."
                                required></textarea>

                        </div>


                        <!-- OBSERVACIONES -->

                        <div class="mb-2">

                            <label
                                for="observaciones"
                                class="form-label fw-bold">

                                Observaciones

                            </label>

                            <textarea
                                class="form-control"
                                name="observaciones"
                                id="observaciones"
                                rows="3"
                                placeholder="Información adicional proporcionada por el cliente o relevante para el ingreso..."></textarea>

                        </div>

                    </div>


                    <div class="modal-footer">

                        <button
                            type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">

                            Cancelar

                        </button>

                        <button
                            type="submit"
                            class="btn btn-success">

                            <i class="bi bi-plus-circle"></i>

                            Crear nuevo caso

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

<?php endif; ?>

<script>
   (function() {
    function ubicarModales() {
        const modales = [
            'modalNuevoCaso',
            'modalEditarVehiculo'
        ];

        modales.forEach(function(id) {
            const modal = document.getElementById(id);

            if (modal && modal.parentElement !== document.body) {
                document.body.appendChild(modal);
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener(
            'DOMContentLoaded',
            ubicarModales
        );
    } else {
        ubicarModales();
    }
})();
</script>


<script>
    document.addEventListener('DOMContentLoaded', function() {

        const form = document.querySelector('#modalCompraDirecta form');
        const cantidad = document.getElementById('cantidadCompra');
        const costoUnitario = document.getElementById('costoUnitarioCompra');

        const lista = document.getElementById('listaFinanciacion');
        const plantilla = document.getElementById('plantillaFinanciacion');
        const botonAgregar = document.getElementById('agregarFinanciacion');

        const lblCosto = document.getElementById('costoTotalFinanciacion');
        const lblTotal = document.getElementById('totalFinanciado');
        const lblSaldo = document.getElementById('saldoFinanciacion');
        const estado = document.getElementById('estadoFinanciacion');

        if (!form || !cantidad || !costoUnitario || !lista || !plantilla) {
            console.error('No se encontró la estructura del formulario de financiación.');
            return;
        }

        let indice = 1;
        let costoAnterior = 0;

        function aCentavos(valor) {
            return Math.round((parseFloat(valor) || 0) * 100);
        }

        function formatoCOP(centavos) {
            return '$' + (centavos / 100).toLocaleString('es-CO', {
                minimumFractionDigits: 0,
                maximumFractionDigits: 2
            });
        }

        function obtenerCostoTotal() {
            const unidades = parseFloat(cantidad.value) || 0;
            const costo = parseFloat(costoUnitario.value) || 0;

            return Math.round(unidades * costo * 100);
        }

        function obtenerFilas() {
            return lista.querySelectorAll('.fila-financiacion');
        }


        function actualizarCuenta(fila) {

            const medio = fila.querySelector('.medio-financiacion');
            const origen = fila.querySelector('.origen-financiacion');
            const cuenta = fila.querySelector('.cuenta-financiacion');

            if (!medio || !origen || !cuenta) return;

            const seleccion = medio.value;

            // Limpiar los campos ocultos antes de procesar la selección.
            origen.value = '';
            cuenta.value = '';

            if (!seleccion) {
                return;
            }

            // Dinero personal o crédito proveedor.
            if (seleccion === 'personal' || seleccion === 'credito') {

                origen.value = seleccion;

                return;
            }

            // Cuenta de caja o banco: formato "tipo|id".
            const partes = seleccion.split('|');

            if (partes.length !== 2) {
                return;
            }

            const tipo = partes[0];
            const cuentaId = partes[1];

            if (tipo !== 'caja' && tipo !== 'banco') {
                return;
            }

            origen.value = tipo;
            cuenta.value = cuentaId;
        }


        function reindexarFilas() {

            const filas = obtenerFilas();

            filas.forEach(function(fila, index) {

                fila.dataset.index = index;

                fila.querySelectorAll('[name]').forEach(function(campo) {

                    campo.name = campo.name.replace(
                        /financiacion\[\d+\]/g,
                        'financiacion[' + index + ']'
                    );

                });

                const botonEliminar =
                    fila.querySelector('.eliminar-financiacion');

                if (botonEliminar) {
                    botonEliminar.disabled = filas.length === 1;
                }

            });

            indice = filas.length;
        }

        function actualizarEstado() {

            const costoTotal = obtenerCostoTotal();

            let totalFinanciado = 0;
            let filasValidas = true;

            const filas = obtenerFilas();

            filas.forEach(function(fila) {

                const origen =
                    fila.querySelector('.origen-financiacion');

                const monto =
                    fila.querySelector('.monto-financiacion');

                const cuenta =
                    fila.querySelector('.cuenta-financiacion');

                const valor = aCentavos(monto.value);

                totalFinanciado += valor;

                if (!origen.value || valor <= 0) {
                    filasValidas = false;
                }

                if (
                    (origen.value === 'caja' || origen.value === 'banco') &&
                    (!cuenta || !cuenta.value)
                ) {
                    filasValidas = false;
                }

            });

            const saldo = costoTotal - totalFinanciado;

            lblCosto.textContent = formatoCOP(costoTotal);
            lblTotal.textContent = formatoCOP(totalFinanciado);
            lblSaldo.textContent = formatoCOP(saldo);

            let correcto =
                costoTotal > 0 &&
                filasValidas &&
                saldo === 0;

            estado.className = 'alert mt-3 mb-0 py-2';

            if (correcto) {

                estado.classList.add('alert-success');
                estado.textContent =
                    'Financiación completa. La distribución coincide con el costo de adquisición.';

            } else if (saldo > 0) {

                estado.classList.add('alert-warning');
                estado.textContent =
                    'Faltan ' + formatoCOP(saldo) +
                    ' por distribuir. Revisa los medios de financiación.';

            } else if (saldo < 0) {

                estado.classList.add('alert-danger');
                estado.textContent =
                    'La financiación supera el costo de adquisición por ' +
                    formatoCOP(Math.abs(saldo)) + '.';

            } else if (costoTotal <= 0) {

                estado.classList.add('alert-warning');
                estado.textContent =
                    'Ingresa una cantidad y un costo unitario mayores que cero.';

            } else {

                estado.classList.add('alert-warning');
                estado.textContent =
                    'Completa los montos y selecciona las cuentas correspondientes.';

            }

            const botonGuardar = form.querySelector('button[type="submit"]');

            if (botonGuardar) {
                botonGuardar.disabled = !correcto;
            }

        }

        function sincronizarFila(fila) {
            actualizarCuenta(fila);
            actualizarEstado();
        }

        function agregarFila() {

            const contenido = plantilla.innerHTML.replace(
                /__INDEX__/g,
                indice
            );

            lista.insertAdjacentHTML('beforeend', contenido);

            const filaNueva = obtenerFilas()[obtenerFilas().length - 1];

            indice++;

            reindexarFilas();
            actualizarCuenta(filaNueva);
            actualizarEstado();
        }

        // Cambios en los campos de la compra.
        function actualizarCosto() {

            const nuevoCosto = obtenerCostoTotal();

            const filas = obtenerFilas();

            // Si existe una sola fuente, actualizar su monto automáticamente
            // cuando el usuario modifica el costo de adquisición.
            if (filas.length === 1) {

                const monto = filas[0].querySelector('.monto-financiacion');

                const montoActual = aCentavos(monto.value);

                if (
                    monto.value.trim() === '' ||
                    montoActual === costoAnterior
                ) {
                    monto.value = (nuevoCosto / 100).toFixed(2);
                }

            }

            costoAnterior = nuevoCosto;

            actualizarEstado();
        }

        cantidad.addEventListener('input', actualizarCosto);
        costoUnitario.addEventListener('input', actualizarCosto);

        // Agregar una fuente de financiación.
        botonAgregar.addEventListener('click', agregarFila);

        // Eventos de las filas actuales y futuras.

        lista.addEventListener('change', function(evento) {

            const fila = evento.target.closest('.fila-financiacion');

            if (!fila) return;

            if (evento.target.classList.contains('medio-financiacion')) {
                actualizarCuenta(fila);
            }

            actualizarEstado();
        });


        lista.addEventListener('input', function(evento) {

            if (
                evento.target.classList.contains('monto-financiacion')
            ) {
                actualizarEstado();
            }

        });

        // Eliminar una fuente de financiación.
        lista.addEventListener('click', function(evento) {

            const boton = evento.target.closest('.eliminar-financiacion');

            if (!boton) return;

            const fila = boton.closest('.fila-financiacion');

            if (obtenerFilas().length <= 1) return;

            fila.remove();

            reindexarFilas();
            actualizarEstado();

        });

        // Validación final antes de enviar al servidor.
        form.addEventListener('submit', function(evento) {

            actualizarEstado();

            const costoTotal = obtenerCostoTotal();

            let total = 0;

            obtenerFilas().forEach(function(fila) {

                const monto = fila.querySelector('.monto-financiacion');

                total += aCentavos(monto.value);

            });

            if (costoTotal <= 0 || total !== costoTotal) {

                evento.preventDefault();

                alert(
                    'No se puede registrar la compra. ' +
                    'La suma de la financiación debe coincidir exactamente ' +
                    'con el costo total de adquisición.'
                );

            }

        });

        // Preparar el formulario al cargar la página.
        obtenerFilas().forEach(function(fila) {
            actualizarCuenta(fila);
        });

        actualizarCosto();

    });
</script>


<script>
    document.addEventListener('DOMContentLoaded', function() {

        const modal = document.getElementById('modalCompraDirecta');
        const form = modal.querySelector('form');

        const datosElement = document.getElementById('datosComprasDirectas');

        const datosCompras = JSON.parse(datosElement.textContent);

        const campoCompraId = document.getElementById('compra_id');
        const titulo = document.getElementById('tituloModalCompra');
        const botonGuardar = document.getElementById('btnGuardarCompraModal');

        const campoDescripcion = form.querySelector('[name="descripcion"]');
        const campoProveedor = form.querySelector('[name="proveedor"]');
        const campoCantidad = form.querySelector('[name="cantidad"]');
        const campoCosto = form.querySelector('[name="costo_unitario"]');
        const campoPrecio = form.querySelector('[name="precio_unitario"]');
        const campoObservacion = form.querySelector('[name="observacion"]');

        const listaFinanciacion = document.getElementById('listaFinanciacion');
        const plantillaFinanciacion = document.getElementById('plantillaFinanciacion');

        function limpiarFinanciaciones() {

            listaFinanciacion.innerHTML = '';

            const filaInicial = plantillaFinanciacion.innerHTML
                .replace(/__INDEX__/g, '0');

            listaFinanciacion.insertAdjacentHTML('beforeend', filaInicial);
        }

        function prepararRegistroNuevo() {

            form.action = 'index.php?controller=case&action=registrarCompraDirecta';

            campoCompraId.value = '';

            titulo.textContent = 'Registrar compra directa';

            botonGuardar.textContent = '🛒 Registrar compra';

            campoDescripcion.value = '';
            campoProveedor.value = '';
            campoCantidad.value = '1';
            campoCosto.value = '';
            campoPrecio.value = '';
            campoObservacion.value = '';

            limpiarFinanciaciones();
        }

        function cargarCompra(compra) {

            form.action = 'index.php?controller=case&action=updateCompraDirecta';

            campoCompraId.value = compra.id;

            titulo.textContent = 'Editar compra directa';

            botonGuardar.textContent = '💾 Guardar cambios';

            campoDescripcion.value = compra.descripcion || '';
            campoProveedor.value = compra.proveedor || '';
            campoCantidad.value = compra.cantidad || '1';
            campoCosto.value = compra.costo_unitario || '0';
            campoPrecio.value = compra.precio_unitario || '0';
            campoObservacion.value = compra.observacion || '';

            limpiarFinanciaciones();

            const financiaciones = compra.financiaciones || [];

            financiaciones.forEach(function(financiacion, index) {

                // Crear filas adicionales si la compra tiene varias fuentes.
                if (index > 0) {

                    const contenido = plantillaFinanciacion.innerHTML
                        .replace(/__INDEX__/g, index);

                    listaFinanciacion.insertAdjacentHTML('beforeend', contenido);
                }

                const filas = listaFinanciacion.querySelectorAll(
                    '.fila-financiacion'
                );

                const fila = filas[index];

                const medio = fila.querySelector('.medio-financiacion');
                const origen = fila.querySelector('.origen-financiacion');
                const cuenta = fila.querySelector('.cuenta-financiacion');
                const monto = fila.querySelector('.monto-financiacion');

                // Reconstruir la opción del selector visible.
                if (
                    financiacion.origen === 'personal' ||
                    financiacion.origen === 'credito'
                ) {

                    medio.value = financiacion.origen;

                } else if (
                    (financiacion.origen === 'caja' ||
                        financiacion.origen === 'banco') &&
                    financiacion.cuenta_id
                ) {

                    medio.value =
                        financiacion.origen + '|' + financiacion.cuenta_id;

                } else {

                    medio.value = '';
                }

                // Sincronizar los campos ocultos que recibe el controlador.
                actualizarCuenta(fila);

                // Restaurar monto.
                monto.value = financiacion.monto || '';

                // Restaurar observación de esta fuente.
                const observacion = fila.querySelector(
                    '[name$="[observacion]"]'
                );

                if (observacion) {
                    observacion.value = financiacion.observacion || '';
                }

                // Actualizar la validación y los totales.
                medio.dispatchEvent(new Event('change', {
                    bubbles: true
                }));

            });

        }

        modal.addEventListener('show.bs.modal', function(evento) {

            const boton = evento.relatedTarget;

            if (!boton) {
                prepararRegistroNuevo();
                return;
            }

            const compraId = boton.dataset.compraId;

            if (!compraId) {
                prepararRegistroNuevo();
                return;
            }

            const compra = datosCompras.find(function(item) {
                return String(item.id) === String(compraId);
            });

            if (!compra) {
                alert('No se encontraron los datos de la compra seleccionada.');
                prepararRegistroNuevo();
                return;
            }

            cargarCompra(compra);

        });

    });
</script>