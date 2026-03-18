<?php $current = basename($_SERVER['PHP_SELF']); ?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    * { font-family: 'Poppins', sans-serif; }
    body { background: #f4f6fb; margin: 0; }

    /* ── SIDEBAR ── */
    .sidebar {
        width: 250px; height: 100vh;
        position: fixed; left: 0; top: 0;
        background: linear-gradient(180deg, #1a1a2e 0%, #16213e 60%, #0f3460 100%);
        display: flex; flex-direction: column;
        z-index: 1000;
        box-shadow: 4px 0 24px rgba(0,0,0,0.25);
    }
    .sidebar-brand {
        padding: 24px 20px 18px;
        border-bottom: 1px solid rgba(255,255,255,0.07);
    }
    .sidebar-brand .brand-name {
        font-size: 1.35rem; font-weight: 800; color: #fff; letter-spacing: 1px;
    }
    .sidebar-brand .brand-name span { color: #e94560; }
    .sidebar-brand small {
        display: block; font-size: 0.7rem;
        color: rgba(255,255,255,0.4); margin-top: 2px; letter-spacing: 0.5px;
        text-transform: uppercase;
    }
    .sidebar-user {
        padding: 14px 20px;
        border-bottom: 1px solid rgba(255,255,255,0.07);
        display: flex; align-items: center; gap: 10px;
    }
    .sidebar-user .avatar {
        width: 36px; height: 36px; border-radius: 50%;
        background: rgba(233,69,96,0.25); border: 2px solid rgba(233,69,96,0.5);
        display: flex; align-items: center; justify-content: center;
        color: #e94560; font-size: 0.9rem;
    }
    .sidebar-user .user-info .name { font-size: 0.85rem; font-weight: 600; color: #fff; }
    .sidebar-user .user-info .role { font-size: 0.7rem; color: rgba(255,255,255,0.4); }
    .sidebar-nav { flex: 1; padding: 16px 12px; overflow-y: auto; }
    .nav-section-label {
        font-size: 0.65rem; font-weight: 700; color: rgba(255,255,255,0.3);
        text-transform: uppercase; letter-spacing: 1px;
        padding: 8px 10px 4px;
    }
    .sidebar-nav a {
        display: flex; align-items: center; gap: 10px;
        padding: 10px 12px; color: rgba(255,255,255,0.6);
        text-decoration: none; border-radius: 10px;
        font-size: 0.88rem; font-weight: 500;
        margin-bottom: 2px; transition: all 0.2s;
    }
    .sidebar-nav a:hover { background: rgba(255,255,255,0.08); color: #fff; }
    .sidebar-nav a.active {
        background: linear-gradient(135deg, #e94560, #c73652);
        color: #fff;
        box-shadow: 0 4px 12px rgba(233,69,96,0.35);
    }
    .sidebar-nav a i { width: 18px; text-align: center; font-size: 0.9rem; }
    .sidebar-divider { height: 1px; background: rgba(255,255,255,0.07); margin: 10px 0; }
    .sidebar-footer {
        padding: 12px; border-top: 1px solid rgba(255,255,255,0.07);
    }
    .sidebar-footer a {
        display: flex; align-items: center; gap: 10px;
        padding: 10px 12px; color: rgba(255,255,255,0.5);
        text-decoration: none; border-radius: 10px;
        font-size: 0.88rem; font-weight: 500; transition: all 0.2s;
    }
    .sidebar-footer a:hover { background: rgba(239,68,68,0.15); color: #ef4444; }

    /* ── MAIN CONTENT ── */
    .main-content { margin-left: 250px; padding: 28px 32px; min-height: 100vh; }

    /* ── TOP BAR ── */
    .topbar {
        display: flex; justify-content: space-between; align-items: center;
        margin-bottom: 28px;
    }
    .topbar .page-title { font-size: 1.6rem; font-weight: 800; color: #1a1a2e; }
    .topbar .page-subtitle { color: #888; font-size: 0.88rem; margin-top: 2px; }

    /* ── STAT CARDS ── */
    .stat-card {
        border: none; border-radius: 18px;
        padding: 22px; color: #fff;
        box-shadow: 0 6px 24px rgba(0,0,0,0.12);
        transition: transform 0.2s, box-shadow 0.2s;
        position: relative; overflow: hidden;
    }
    .stat-card::after {
        content: ''; position: absolute;
        right: -20px; bottom: -20px;
        width: 80px; height: 80px;
        background: rgba(255,255,255,0.08);
        border-radius: 50%;
    }
    .stat-card:hover { transform: translateY(-4px); box-shadow: 0 12px 32px rgba(0,0,0,0.18); }
    .stat-card .stat-value { font-size: 2rem; font-weight: 800; line-height: 1; }
    .stat-card .stat-label { font-size: 0.82rem; opacity: 0.85; margin-top: 4px; }
    .stat-card .stat-icon { font-size: 2rem; opacity: 0.7; }

    /* ── CARDS ── */
    .admin-card {
        background: #fff; border: none;
        border-radius: 18px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.07);
        overflow: hidden;
    }
    .admin-card .card-header {
        background: #fff; border-bottom: 1px solid #f0f0f0;
        font-weight: 700; font-size: 0.95rem; color: #1a1a2e;
        padding: 18px 24px; display: flex; align-items: center; gap: 8px;
    }
    .admin-card .card-header .header-icon { color: #e94560; }
    .admin-card .card-body { padding: 20px 24px; }

    /* ── TABLES ── */
    .admin-table { width: 100%; border-collapse: collapse; }
    .admin-table thead th {
        font-size: 0.75rem; text-transform: uppercase;
        letter-spacing: 0.6px; color: #888;
        border-bottom: 2px solid #f0f0f0;
        padding: 12px 16px; font-weight: 600;
        background: #fafbfc;
    }
    .admin-table tbody td {
        padding: 14px 16px; font-size: 0.88rem;
        border-bottom: 1px solid #f8f8f8;
        vertical-align: middle; color: #333;
    }
    .admin-table tbody tr:hover { background: #fafbfc; }
    .admin-table tbody tr:last-child td { border-bottom: none; }

    /* ── BADGES ── */
    .badge-pendiente { background: #fff8e1; color: #f59e0b; border: 1px solid #fde68a; }
    .badge-completado, .badge-entregado { background: #e8f5e9; color: #27ae60; border: 1px solid #a7f3d0; }
    .badge-cancelado { background: #fff0f3; color: #e94560; border: 1px solid #ffd0d8; }
    .badge-enviado { background: #e3f2fd; color: #0f3460; border: 1px solid #bfdbfe; }
    .status-badge {
        padding: 4px 12px; border-radius: 20px;
        font-size: 0.75rem; font-weight: 600;
    }

    /* ── FORMS ── */
    .form-label { font-weight: 600; font-size: 0.88rem; color: #444; }
    .form-control, .form-select {
        border-radius: 10px; border: 1.5px solid #e0e0e0;
        padding: 10px 14px; font-size: 0.9rem;
        transition: border-color 0.2s;
    }
    .form-control:focus, .form-select:focus {
        border-color: #e94560; box-shadow: 0 0 0 3px rgba(233,69,96,0.1);
    }

    /* ── BUTTONS ── */
    .btn-primary-admin {
        background: linear-gradient(135deg, #e94560, #c73652);
        color: #fff; border: none; border-radius: 10px;
        padding: 10px 20px; font-weight: 600; font-size: 0.9rem;
        transition: opacity 0.2s; cursor: pointer;
    }
    .btn-primary-admin:hover { opacity: 0.88; color: #fff; }
    .btn-secondary-admin {
        background: #f4f6fb; color: #1a1a2e;
        border: 1.5px solid #e0e0e0; border-radius: 10px;
        padding: 10px 20px; font-weight: 600; font-size: 0.9rem;
        transition: background 0.2s; cursor: pointer; text-decoration: none;
        display: inline-block;
    }
    .btn-secondary-admin:hover { background: #e8ecf4; color: #1a1a2e; }
    .btn-icon {
        width: 34px; height: 34px; border-radius: 8px;
        display: inline-flex; align-items: center; justify-content: center;
        font-size: 0.85rem; border: none; cursor: pointer; transition: all 0.15s;
        text-decoration: none;
    }
    .btn-icon-edit { background: #fff8e1; color: #f59e0b; }
    .btn-icon-edit:hover { background: #f59e0b; color: #fff; }
    .btn-icon-delete { background: #fff0f3; color: #e94560; }
    .btn-icon-delete:hover { background: #e94560; color: #fff; }
    .btn-icon-view { background: #e3f2fd; color: #0f3460; }
    .btn-icon-view:hover { background: #0f3460; color: #fff; }
    .btn-icon-success { background: #e8f5e9; color: #27ae60; }
    .btn-icon-success:hover { background: #27ae60; color: #fff; }

    /* ── MODALS ── */
    .modal-content { border: none; border-radius: 20px; overflow: hidden; }
    .modal-header {
        background: linear-gradient(135deg, #1a1a2e, #0f3460);
        color: #fff; border: none; padding: 20px 24px;
    }
    .modal-header .btn-close { filter: invert(1); }
    .modal-title { font-weight: 700; }
    .modal-body { padding: 24px; }
    .modal-footer { border-top: 1px solid #f0f0f0; padding: 16px 24px; }

    /* ── ALERTS ── */
    .alert-success { background: #e8f5e9; border: 1px solid #a7f3d0; color: #27ae60; border-radius: 12px; }
    .alert-danger { background: #fff0f3; border: 1px solid #ffd0d8; color: #e94560; border-radius: 12px; }
    .alert-warning { background: #fff8e1; border: 1px solid #fde68a; color: #f59e0b; border-radius: 12px; }

    /* ── TABS ── */
    .nav-tabs { border-bottom: 2px solid #f0f0f0; }
    .nav-tabs .nav-link {
        border: none; color: #888; font-weight: 600;
        padding: 10px 20px; border-radius: 0;
        border-bottom: 2px solid transparent; margin-bottom: -2px;
    }
    .nav-tabs .nav-link.active { color: #e94560; border-bottom-color: #e94560; background: transparent; }
    .nav-tabs .nav-link:hover { color: #1a1a2e; }

    /* ── PROGRESS ── */
    .progress { height: 6px; border-radius: 3px; background: #f0f0f0; }
    .progress-bar { border-radius: 3px; }

    @media (max-width: 768px) {
        .sidebar { transform: translateX(-100%); }
        .main-content { margin-left: 0; padding: 16px; }
    }
</style>

<div class="sidebar">
    <div class="sidebar-brand">
        <div class="brand-name"><i class="fas fa-shopping-basket me-2"></i>MARKET<span>SOFT</span></div>
        <small>Panel Administrativo</small>
    </div>
    <div class="sidebar-user">
        <div class="avatar"><i class="fas fa-user-shield"></i></div>
        <div class="user-info">
            <div class="name"><?= htmlspecialchars($_SESSION['user_name'] ?? 'Admin') ?></div>
            <div class="role">Administrador</div>
        </div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-section-label">Principal</div>
        <a href="dashboard.php" class="<?= $current === 'dashboard.php' ? 'active' : '' ?>">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
        <div class="nav-section-label">Gestión</div>
        <a href="gestion_inventario.php" class="<?= $current === 'gestion_inventario.php' ? 'active' : '' ?>">
            <i class="fas fa-boxes"></i> Inventario
        </a>
        <a href="descuentos.php" class="<?= $current === 'descuentos.php' ? 'active' : '' ?>">
            <i class="fas fa-tags"></i> Descuentos
        </a>
        <a href="gestion_clientes.php" class="<?= $current === 'gestion_clientes.php' ? 'active' : '' ?>">
            <i class="fas fa-users"></i> Clientes
        </a>
        <a href="finanzas.php" class="<?= $current === 'finanzas.php' ? 'active' : '' ?>">
            <i class="fas fa-chart-line"></i> Finanzas
        </a>
        <div class="sidebar-divider"></div>
        <div class="nav-section-label">Otros</div>
        <a href="../perfil.php">
            <i class="fas fa-user-circle"></i> Mi Perfil
        </a>
        <a href="../index.php" target="_blank">
            <i class="fas fa-external-link-alt"></i> Ver Tienda
        </a>
    </nav>
    <div class="sidebar-footer">
        <a href="../logout.php">
            <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
        </a>
    </div>
</div>
