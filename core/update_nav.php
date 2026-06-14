<?php
// update_nav.php
$dir = __DIR__;
$files = ['dashboard.php', 'my_notes.php', 'submit_notes.php', 'score_history.php', 'note_detail.php', 'flashcards.php', 'quiz.php', 'quiz_result.php', 'contact.php'];

$nav_template = <<<'HTML'
    <!-- ==========================================================================
       1. NAVIGATION BAR CONTAINER
       ========================================================================== -->
    <nav class="navbar">
        <div class="container">
            <!-- Left Side: Brand Logo & Title -->
            <a href="dashboard.php" class="brand">
                <span class="brand-logo-icon">
                    <img src="logo for website.png" alt="Logo" class="navbar-logo-img">
                </span>
                <span>AI STUDY NOTES</span>
            </a>
            
            <!-- Center: Navigation Menu Links (Desktop) -->
            <ul class="nav-links">
                <li><a href="dashboard.php" class="nav-link">DASHBOARD</a></li>
                <li><a href="my_notes.php" class="nav-link">MY NOTES</a></li>
                <li><a href="submit_notes.php" class="nav-link">SUBMIT NOTES</a></li>
                <li><a href="score_history.php" class="nav-link">SCORE HISTORY</a></li>
                <li><a href="contact.php" class="nav-link">CONTACT</a></li>
            </ul>
            
            <!-- Right Side: User Details, Theme Toggle, CTAs -->
            <div class="nav-user">
                <span class="username">Hello, <?php echo htmlspecialchars($user_name ?? $_SESSION['name'] ?? 'User'); ?></span>
                
                <!-- Theme Toggle Button -->
                <button id="themeToggle" class="btn btn-icon btn-sm" aria-label="Toggle Theme">🌙</button>
                
                <!-- Logout Button (CTAs) -->
                <a href="logout.php" class="btn btn-secondary btn-sm nav-logout-btn" style="display: inline-flex; align-items: center; justify-content: center; height: 36px; padding: 0 16px;">LOGOUT</a>
                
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
                        <img src="logo for website.png" alt="Logo" class="navbar-logo-img">
                    </span>
                    <span>AI STUDY NOTES</span>
                </a>
                <button id="drawerClose" class="btn btn-icon btn-sm" aria-label="Close Menu">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" x2="6" y1="6" y2="18"/><line x1="6" x2="18" y1="6" y2="18"/></svg>
                </button>
            </div>
            
            <div class="mobile-drawer-body">
                <a href="dashboard.php" class="drawer-link">DASHBOARD</a>
                <a href="my_notes.php" class="drawer-link">MY NOTES</a>
                <a href="submit_notes.php" class="drawer-link">SUBMIT NOTES</a>
                <a href="score_history.php" class="drawer-link">SCORE HISTORY</a>
                <a href="contact.php" class="drawer-link">CONTACT</a>
            </div>
            
            <div class="mobile-drawer-footer">
                <span class="drawer-username">Hello, <?php echo htmlspecialchars($user_name ?? $_SESSION['name'] ?? 'User'); ?></span>
                <a href="logout.php" class="btn btn-secondary" style="width: 100%; text-align: center; height: 36px; line-height: 36px; padding: 0;">LOGOUT</a>
            </div>
        </div>
    </div>
HTML;

foreach ($files as $filename) {
    $path = $dir . '/' . $filename;
    $content = file_get_contents($path);
    
    // Replace the old navbar and mobile drawer overlay with the template
    $pattern = '/(?:<!-- Navigation Bar -->|<!-- =+.*?NAVIGATION BAR CONTAINER.*?=+ -->)\s*<nav class="navbar">.*?<\/nav>\s*(?:<!-- =+.*?MOBILE DRAWER OVERLAY.*?=+ -->\s*<div id="mobileDrawer" class="mobile-drawer">.*?<\/div>)?/is';
    $content = preg_replace($pattern, $nav_template, $content);
    
    // Set active link properly for both desktop and mobile drawer
    if ($filename == 'dashboard.php') {
        $content = str_replace('href="dashboard.php" class="nav-link"', 'href="dashboard.php" class="nav-link active"', $content);
        $content = str_replace('href="dashboard.php" class="drawer-link"', 'href="dashboard.php" class="drawer-link active"', $content);
    } elseif ($filename == 'my_notes.php') {
        $content = str_replace('href="my_notes.php" class="nav-link"', 'href="my_notes.php" class="nav-link active"', $content);
        $content = str_replace('href="my_notes.php" class="drawer-link"', 'href="my_notes.php" class="drawer-link active"', $content);
    } elseif ($filename == 'submit_notes.php') {
        $content = str_replace('href="submit_notes.php" class="nav-link"', 'href="submit_notes.php" class="nav-link active"', $content);
        $content = str_replace('href="submit_notes.php" class="drawer-link"', 'href="submit_notes.php" class="drawer-link active"', $content);
    } elseif ($filename == 'score_history.php') {
        $content = str_replace('href="score_history.php" class="nav-link"', 'href="score_history.php" class="nav-link active"', $content);
        $content = str_replace('href="score_history.php" class="drawer-link"', 'href="score_history.php" class="drawer-link active"', $content);
    } elseif ($filename == 'contact.php') {
        $content = str_replace('href="contact.php" class="nav-link"', 'href="contact.php" class="nav-link active"', $content);
        $content = str_replace('href="contact.php" class="drawer-link"', 'href="contact.php" class="drawer-link active"', $content);
    }
    
    // Bump version from v=9, v=10, v=11 or v=12 to v=13
    $content = str_replace('style.css?v=9', 'style.css?v=13', $content);
    $content = str_replace('style.css?v=10', 'style.css?v=13', $content);
    $content = str_replace('style.css?v=11', 'style.css?v=13', $content);
    $content = str_replace('style.css?v=12', 'style.css?v=13', $content);
    $content = str_replace('theme.js?v=9', 'theme.js?v=13', $content);
    $content = str_replace('theme.js?v=10', 'theme.js?v=13', $content);
    $content = str_replace('theme.js?v=11', 'theme.js?v=13', $content);
    $content = str_replace('theme.js?v=12', 'theme.js?v=13', $content);
    
    file_put_contents($path, $content);
}

// Update login.php and register.php version
$auth_files = ['login.php', 'register.php'];
foreach($auth_files as $f) {
    $c = file_get_contents($dir . '/' . $f);
    $c = str_replace('style.css?v=9', 'style.css?v=13', $c);
    $c = str_replace('style.css?v=10', 'style.css?v=13', $c);
    $c = str_replace('style.css?v=11', 'style.css?v=13', $c);
    $c = str_replace('style.css?v=12', 'style.css?v=13', $c);
    $c = str_replace('theme.js?v=9', 'theme.js?v=13', $c);
    $c = str_replace('theme.js?v=10', 'theme.js?v=13', $c);
    $c = str_replace('theme.js?v=11', 'theme.js?v=13', $c);
    $c = str_replace('theme.js?v=12', 'theme.js?v=13', $c);
    file_put_contents($dir . '/' . $f, $c);
}

echo "Navbar updated in all files and version bumped to v=13.\n";
