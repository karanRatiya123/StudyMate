<?php
// components/navbar.php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!-- ==========================================================================
   1. NAVIGATION BAR CONTAINER
   ========================================================================== -->
<nav class="navbar">
    <div class="container">
        <!-- Left Side: Brand Logo & Title -->
        <a href="dashboard.php" class="brand">
            <span class="brand-logo-icon">
                <img src="assets/img/logo.png" alt="Logo" class="navbar-logo-img">
            </span>
            <span>AI STUDY NOTES</span>
        </a>
        
        <!-- Center: Navigation Menu Links (Desktop) -->
        <ul class="nav-links">
            <li><a href="dashboard.php" class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">DASHBOARD</a></li>
            <li><a href="my_notes.php" class="nav-link <?php echo $current_page == 'my_notes.php' ? 'active' : ''; ?>">MY NOTES</a></li>
            <li><a href="submit_notes.php" class="nav-link <?php echo $current_page == 'submit_notes.php' ? 'active' : ''; ?>">SUBMIT NOTES</a></li>
            <li><a href="score_history.php" class="nav-link <?php echo $current_page == 'score_history.php' ? 'active' : ''; ?>">SCORE HISTORY</a></li>
            <li><a href="contact.php" class="nav-link <?php echo $current_page == 'contact.php' ? 'active' : ''; ?>">CONTACT</a></li>
        </ul>
        
        <!-- Right Side: User Details, Theme Toggle, CTAs -->
        <div class="nav-user">
            <?php if (isset($_SESSION['name'])): ?>
                <span class="username">Hello, <?php echo htmlspecialchars($_SESSION['name']); ?></span>
            <?php endif; ?>
            
            <!-- Theme Toggle Button -->
            <button id="themeToggle" class="btn btn-icon btn-sm" aria-label="Toggle Theme">🌙</button>
            
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                    <a href="admin/index.php" class="btn btn-primary btn-sm nav-logout-btn" style="display: inline-flex; align-items: center; justify-content: center; height: 36px; padding: 0 16px;">ADMIN</a>
                <?php endif; ?>
                <!-- Logout Button (CTAs) -->
                <a href="logout.php" class="btn btn-secondary btn-sm nav-logout-btn" style="display: inline-flex; align-items: center; justify-content: center; height: 36px; padding: 0 16px;">LOGOUT</a>
            <?php endif; ?>
            
            <!-- Hamburger Menu Toggle (Mobile) -->
            <button id="menuToggle" class="btn btn-icon btn-sm mobile-menu-btn" aria-label="Toggle Menu">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/></svg>
            </button>
        </div>
    </div>
</nav>

<!-- ==========================================================================
   2. MOBILE DRAWER OVERLAY (Sheet Content)
   ========================================================================== -->
<div id="mobileDrawer" class="mobile-drawer">
    <div class="mobile-drawer-backdrop" id="drawerBackdrop"></div>
    <div class="mobile-drawer-content">
        <div class="mobile-drawer-header">
            <a href="dashboard.php" class="brand">
                <span class="brand-logo-icon">
                    <img src="assets/img/logo.png" alt="Logo" class="navbar-logo-img">
                </span>
                <span>AI STUDY NOTES</span>
            </a>
            <button id="drawerClose" class="btn btn-icon btn-sm" aria-label="Close Menu">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" x2="6" y1="6" y2="18"/><line x1="6" x2="18" y1="6" y2="18"/></svg>
            </button>
        </div>
        
        <div class="mobile-drawer-body">
            <a href="dashboard.php" class="drawer-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">DASHBOARD</a>
            <a href="my_notes.php" class="drawer-link <?php echo $current_page == 'my_notes.php' ? 'active' : ''; ?>">MY NOTES</a>
            <a href="submit_notes.php" class="drawer-link <?php echo $current_page == 'submit_notes.php' ? 'active' : ''; ?>">SUBMIT NOTES</a>
            <a href="score_history.php" class="drawer-link <?php echo $current_page == 'score_history.php' ? 'active' : ''; ?>">SCORE HISTORY</a>
            <a href="contact.php" class="drawer-link <?php echo $current_page == 'contact.php' ? 'active' : ''; ?>">CONTACT</a>
        </div>
        
        <div class="mobile-drawer-footer">
            <?php if (isset($_SESSION['name'])): ?>
                <span class="drawer-username">Hello, <?php echo htmlspecialchars($_SESSION['name']); ?></span>
            <?php endif; ?>
            <a href="logout.php" class="btn btn-secondary" style="width: 100%; text-align: center; height: 36px; line-height: 36px; padding: 0;">LOGOUT</a>
        </div>
    </div>
</div>