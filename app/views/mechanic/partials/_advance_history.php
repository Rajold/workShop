<div class="case-section-title">
    <span class="section-icon">🛠️</span>
    Historial de trabajos
</div>

<?php if (!empty($avances)): ?>

    <div class="case-advance-history">

        <?php foreach ($avances as $a): ?>

            <?php
            $isLabor = ($a['tipo'] === 'Mano de obra');

            $badgeClass = $isLabor
                ? 'case-advance-labor'
                : 'case-advance-part';

            $icono = $isLabor
                ? '🔧'
                : '📦';
            ?>

            <div class="case-advance-item">

                <div class="case-advance-card">

                    <div class="case-advance-header">

                        <div>
                            <div class="case-advance-mechanic">
                                <?= htmlspecialchars($a['mecanico']) ?>
                            </div>

                            <div class="case-advance-date">
                                <?= htmlspecialchars($a['fecha']) ?>
                            </div>
                        </div>

                        <span class="case-advance-type <?= $badgeClass ?>">
                            <?= $icono ?>
                            <?= htmlspecialchars($a['tipo']) ?>
                        </span>

                    </div>

                    <div class="case-advance-description">
                        <?= nl2br(
                            htmlspecialchars(
                                $a['descripcion'],
                                ENT_QUOTES,
                                'UTF-8'
                            )
                        ) ?>
                    </div>

                    <div class="case-advance-footer">

                        <strong class="case-advance-value">
                            $<?= number_format(
                                    $a['valor'],
                                    0,
                                    ",",
                                    "."
                                ) ?>
                        </strong>

                        <div class="case-actions">

                            <button
                                type="button"
                                class="btn btn-outline-primary btn-sm editar-avance"
                                data-bs-toggle="modal"
                                data-bs-target="#modalEditarAvance"
                                data-id="<?= $a['id'] ?>"
                                data-descripcion="<?= htmlspecialchars(
                                                        $a['descripcion'],
                                                        ENT_QUOTES
                                                    ) ?>"
                                data-tipo="<?= htmlspecialchars(
                                                $a['tipo'],
                                                ENT_QUOTES
                                            ) ?>"
                                data-valor="<?= $a['valor'] ?>">

                                ✏ Editar

                            </button>

                            <form
                                method="post"
                                action="index.php?controller=mechanic&action=deleteAdvance"
                                class="d-inline"
                                onsubmit="return confirm('¿Está seguro de eliminar este avance?');">

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= $a['id'] ?>">

                                <button
                                    type="submit"
                                    class="btn btn-outline-danger btn-sm">

                                    🗑 Eliminar

                                </button>

                            </form>

                        </div>

                    </div>

                </div>

            </div>

        <?php endforeach; ?>

    </div>

<?php else: ?>

    <div class="alert alert-warning">

        No hay avances registrados.

    </div>

<?php endif; ?>