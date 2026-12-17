<!doctype html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="icon" type="image/png" href="assets/img/favicon.png?v=2">
  <title><?= htmlspecialchars($title ?? 'WorkShop', ENT_QUOTES, 'UTF-8') ?> | WorkShop</title>

  <!-- Bootstrap local -->
  <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">

  <!-- Estilos propios -->
  <link rel="stylesheet" href="css/style.css?v=<?= time() ?>">

  <!-- Bootstrap Icons local -->
  <link rel="stylesheet" href="bootstrap/icons/bootstrap-icons.min.css">
</head>


<body>

  <div class="app-layout">

    <aside class="app-sidebar">

      <div class="sidebar-brand">
        <a href="index.php?controller=mechanic&action=dashboard">
          WorkShop
        </a>
      </div>

      <?php if (!empty($_SESSION['user_id'])): ?>

        <?php $activeController = $_GET['controller'] ?? ''; ?>

        <nav class="sidebar-nav">

          <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?>
            <div class="sidebar-section">

              <span class="sidebar-section-title">
                ADMINISTRACIÓN
              </span>

              <a href="index.php?controller=admin&action=dashboard"
                class="<?= $activeController === 'admin' ? 'active' : '' ?>">
                <i class="bi bi-speedometer2"></i>
                <span>Admin</span>
              </a>

              <a href="index.php?controller=finance&action=index"
                class="<?= $activeController === 'finance' ? 'active' : '' ?>">
                <i class="bi bi-bank"></i>
                <span>Caja y bancos</span>
              </a>

            </div>
          <?php endif; ?>

          <div class="sidebar-section">

            <span class="sidebar-section-title">
              OPERACIONES
            </span>

            <a href="index.php?controller=mechanic&action=dashboard"
              class="<?= $activeController === 'mechanic' ? 'active' : '' ?>">
              <i class="bi bi-tools"></i>
              <span>Taller</span>
            </a>

            <a href="index.php?controller=inventory&action=index"
              class="<?= $activeController === 'inventory' ? 'active' : '' ?>">
              <i class="bi bi-box-seam"></i>
              <span>Inventario</span>
            </a>

            <a href="index.php?controller=modelo_moto&action=index"
              class="<?= $activeController === 'modelo_moto' ? 'active' : '' ?>">
              <i class="bi bi-scooter"></i>
              <span>Motocicletas</span>
            </a>

            <a href="index.php?controller=expense&action=index"
              class="<?= $activeController === 'expense' ? 'active' : '' ?>">
              <i class="bi bi-cash-coin"></i>
              <span>Gastos</span>
            </a>

            <a href="index.php?controller=report&action=form"
              class="<?= $activeController === 'report' ? 'active' : '' ?>">
              <i class="bi bi-file-earmark-text"></i>
              <span>Reportes</span>
            </a>

          </div>

        </nav>



        <div class="sidebar-user">

          <?php
          $userName = $_SESSION['user_name'] ?? 'Usuario';
          $userRole = $_SESSION['user_role'] ?? '';
          $userInitials = strtoupper(substr(trim($userName), 0, 1));
          $roleLabel = $userRole === 'admin' ? 'Administrador' : 'Mecánico';
          ?>

          <div class="sidebar-user-profile">

            <div class="sidebar-user-avatar">
              <?= htmlspecialchars($userInitials, ENT_QUOTES, 'UTF-8') ?>
            </div>

            <div class="sidebar-user-info">
              <strong>
                <?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>
              </strong>

              <small>
                <?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8') ?>
              </small>
            </div>

          </div>

          <a class="sidebar-logout"
            href="index.php?controller=auth&action=logout">

            <i class="bi bi-box-arrow-right"></i>
            <span>Cerrar sesión</span>

          </a>

        </div>


      <?php endif; ?>

    </aside>

    <main class="app-main">

      <div class="container-fluid mt-4">