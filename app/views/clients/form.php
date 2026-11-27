
<h2>Editar cliente</h2>

<div class="card">
    <div class="card-header">
        <strong>Datos personales</strong>
    </div>

    <div class="card-body">
        <form method="POST" action="index.php?controller=cliente&action=update">

            <input
                type="hidden"
                name="id"
                value="<?= (int)$cliente['id'] ?>"
            >

            <div class="mb-3">
                <label for="nombre" class="form-label">
                    Nombre completo *
                </label>
                <input
                    type="text"
                    class="form-control"
                    id="nombre"
                    name="nombre"
                    maxlength="200"
                    value="<?= htmlspecialchars($cliente['nombre']) ?>"
                    required
                >
            </div>

            <div class="mb-3">
                <label for="telefono" class="form-label">
                    Teléfono
                </label>
                <input
                    type="text"
                    class="form-control"
                    id="telefono"
                    name="telefono"
                    maxlength="20"
                    value="<?= htmlspecialchars($cliente['telefono'] ?? '') ?>"
                >
            </div>

            <div class="mb-3">
                <label for="correo" class="form-label">
                    Correo electrónico
                </label>
                <input
                    type="email"
                    class="form-control"
                    id="correo"
                    name="correo"
                    maxlength="150"
                    value="<?= htmlspecialchars($cliente['correo'] ?? '') ?>"
                >
            </div>

            <button type="submit" class="btn btn-primary">
                Guardar cambios
            </button>

            <a
                href="index.php?controller=cliente&action=show&id=<?= (int)$cliente['id'] ?>"
                class="btn btn-secondary"
            >
                Cancelar
            </a>

        </form>
    </div>
</div>
