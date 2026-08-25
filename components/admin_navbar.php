<?php
// components/admin_navbar.php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar">
    <div class="container">
        <a href="index.php" class="brand">
            <span class="brand-logo-icon">
                <img src="../assets/img/logo.png" alt="Logo" class="navbar-logo-img">
            </span>
            <span>ADMIN PANEL</span>
        </a>

        <ul class="nav-links">
            <li><a href="index.php" class="nav-link <?php echo $current_page == 'index.php' ? 'active' : ''; ?>">USERS</a></li>
        </ul>

        <div class="nav-user">
            <?php if (isset($_SESSION['name'])): ?>
                <span class="username">Hello, <?php echo htmlspecialchars($_SESSION['name']); ?></span>
            <?php endif; ?>

            <button id="themeToggle" class="btn btn-icon btn-sm" aria-label="Toggle Theme">🌙</button>

            <a href="../logout.php" class="btn btn-secondary btn-sm nav-logout-btn" style="display: inline-flex; align-items: center; justify-content: center; height: 36px; padding: 0 16px;">LOGOUT</a>

            <button id="menuToggle" class="btn btn-icon btn-sm mobile-menu-btn" aria-label="Toggle Menu">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/></svg>
            </button>
        </div>
    </div>
</nav>

<div id="mobileDrawer" class="mobile-drawer">
    <div class="mobile-drawer-backdrop" id="drawerBackdrop"></div>
    <div class="mobile-drawer-content">
        <div class="mobile-drawer-header">
            <a href="index.php" class="brand">
                <span class="brand-logo-icon">
                    <img src="../assets/img/logo.png" alt="Logo" class="navbar-logo-img">
                </span>
                <span>ADMIN PANEL</span>
            </a>
            <button id="drawerClose" class="btn btn-icon btn-sm" aria-label="Close Menu">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" x2="6" y1="6" y2="18"/><line x1="6" x2="18" y1="6" y2="18"/></svg>
            </button>
        </div>

        <div class="mobile-drawer-body">
            <a href="index.php" class="drawer-link <?php echo $current_page == 'index.php' ? 'active' : ''; ?>">USERS</a>
        </div>

        <div class="mobile-drawer-footer">
            <?php if (isset($_SESSION['name'])): ?>
                <span class="drawer-username">Hello, <?php echo htmlspecialchars($_SESSION['name']); ?></span>
            <?php endif; ?>
            <a href="../logout.php" class="btn btn-secondary" style="width: 100%; text-align: center; height: 36px; line-height: 36px; padding: 0;">LOGOUT</a>
        </div>
    </div>
</div>
