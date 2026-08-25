<?php
// admin/users.php
require_once __DIR__ . '/../core/admin_auth.php';
require_once __DIR__ . '/../config/db.php';

// CSRF token bootstrap
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['csrf'];
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// Helper for relative time
if (!function_exists('time_elapsed_string')) {
    function time_elapsed_string($timestamp) {
        $seconds = time() - $timestamp;
        if ($seconds < 0) $seconds = 0;
        if ($seconds < 60) {
            return "Just now";
        }
        $minutes = round($seconds / 60);
        if ($minutes < 60) {
            return $minutes . " min" . ($minutes > 1 ? "s" : "") . " ago";
        }
        $hours = round($seconds / 3600);
        if ($hours < 24) {
            return $hours . " hour" . ($hours > 1 ? "s" : "") . " ago";
        }
        $days = round($seconds / 86400);
        if ($days < 7) {
            return $days . " day" . ($days > 1 ? "s" : "") . " ago";
        }
        return date('M j, Y', $timestamp);
    }
}

// Fetch total stats for KPI cards
$kpi_total = (int) db_fetch_scalar($conn, "SELECT COUNT(*) FROM users", '', [], 0);
$kpi_active = (int) db_fetch_scalar($conn, "SELECT COUNT(*) FROM users WHERE status = 'active'", '', [], 0);
$kpi_inactive = (int) db_fetch_scalar($conn, "SELECT COUNT(*) FROM users WHERE status = 'inactive'", '', [], 0);
$kpi_new = (int) db_fetch_scalar($conn, "SELECT COUNT(*) FROM users WHERE created_at >= NOW() - INTERVAL 30 DAY", '', [], 0);

// Percentages
$active_pct = $kpi_total > 0 ? round(($kpi_active / $kpi_total) * 100) : 0;
$inactive_pct = $kpi_total > 0 ? round(($kpi_inactive / $kpi_total) * 100) : 0;

// Filter params
$q = trim($_GET['q'] ?? '');
$role_filter = trim($_GET['role'] ?? '');
$status_filter = trim($_GET['status'] ?? '');

// Pagination config
$limit = 8; // 8 rows per page matching mockup
$page = max(1, (int) ($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

// SQL construction
$sql_where = " WHERE 1=1";
$types = '';
$params = [];

if ($q !== '') {
    $sql_where .= " AND (name LIKE ? OR email LIKE ? OR role_display LIKE ?)";
    $types .= 'sss';
    $q_param = "%$q%";
    array_push($params, $q_param, $q_param, $q_param);
}

if ($role_filter !== '') {
    $sql_where .= " AND role_display = ?";
    $types .= 's';
    $params[] = $role_filter;
}

if ($status_filter !== '') {
    $sql_where .= " AND status = ?";
    $types .= 's';
    $params[] = $status_filter;
}

// Get total matching for pagination count
$sql_count = "SELECT COUNT(*) FROM users" . $sql_where;
$total_matching = (int) db_fetch_scalar($conn, $sql_count, $types, $params, 0);
$total_pages = ceil($total_matching / $limit);
if ($page > $total_pages && $total_pages > 0) {
    $page = $total_pages;
    $offset = ($page - 1) * $limit;
}

// Fetch users
$sql_select = "SELECT user_id, name, email, role, role_display, status, last_active, created_at FROM users" . $sql_where . " ORDER BY created_at DESC LIMIT ?, ?";
$types_select = $types . 'ii';
$params_select = array_merge($params, [$offset, $limit]);

$users = db_fetch_all($conn, $sql_select, $types_select, $params_select);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users — Admin Panel</title>
    <link rel="stylesheet" href="assets/admin.css?v=<?php echo filemtime(__DIR__ . '/assets/admin.css'); ?>">
</head>
<body>
<div class="admin-shell">
    <?php $active = 'users'; include __DIR__ . '/components/sidebar.php'; ?>
    <main class="admin-main">
        
        <!-- Breadcrumb & Header -->
        <div class="breadcrumb-container">
            <span class="breadcrumb-item">Dashboard</span>
            <span class="breadcrumb-separator">></span>
            <span class="breadcrumb-item active">Users</span>
        </div>
        
        <div class="admin-header" style="margin-bottom: 24px;">
            <div class="welcome-title">
                <h1 style="font-size: 1.8rem; font-weight:700; margin:0 0 6px 0;">Users</h1>
                <p style="margin:0; color:var(--text-secondary); font-size:0.95rem;">Manage and monitor all registered users on StudyMate.</p>
            </div>
            
            <div class="date-chip">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5m-9-6h.008v.008H12v-.008ZM12 15h.008v.008H12V15Zm0 2.25h.008v.008H12v-.008ZM9.75 15h.008v.008H9.75V15Zm0 2.25h.008v.008H9.75v-.008ZM7.5 15h.008v.008H7.5V15Zm0 2.25h.008v.008H7.5v-.008Zm6.75-4.5h.008v.008h-.008v-.008Zm0 2.25h.008v.008h-.008V15Zm0 2.25h.008v.008h-.008v-.008Zm2.25-4.5h.008v.008H16.5v-.008Zm0 2.25h.008v.008H16.5V15Z" />
                </svg>
                <span><?php echo date('M j, Y'); ?></span>
            </div>
        </div>

        <?php if ($flash): ?>
            <div class="alert <?php echo $flash['type'] === 'success' ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($flash['msg']); ?>
            </div>
        <?php endif; ?>

        <!-- KPI Grid -->
        <div class="grid grid-4" style="margin-bottom: 24px;">
            <!-- Card 1: Total -->
            <div class="card kpi-card">
                <div class="kpi-icon-wrapper kpi-users">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                    </svg>
                </div>
                <div class="kpi-details">
                    <span class="kpi-label">Total Users</span>
                    <span class="kpi-value"><?php echo number_format($kpi_total); ?></span>
                    <span class="kpi-growth positive">+12% from last month</span>
                </div>
            </div>

            <!-- Card 2: Active -->
            <div class="card kpi-card">
                <div class="kpi-icon-wrapper kpi-flashcards"> <!-- matcha green style -->
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM3 19.235A8.902 8.902 0 0 1 9 18c2.282 0 4.356.853 5.932 2.264l-.042.028a6.002 6.002 0 0 1-11.833 0a8.987 8.987 0 0 1-.057-.057Z" />
                    </svg>
                </div>
                <div class="kpi-details">
                    <span class="kpi-label">Active Users</span>
                    <span class="kpi-value"><?php echo number_format($kpi_active); ?></span>
                    <span class="kpi-growth positive"><?php echo $active_pct; ?>% of total users</span>
                </div>
            </div>

            <!-- Card 3: New this Month -->
            <div class="card kpi-card">
                <div class="kpi-icon-wrapper kpi-notes"> <!-- greige/yellow style -->
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </div>
                <div class="kpi-details">
                    <span class="kpi-label">New This Month</span>
                    <span class="kpi-value"><?php echo number_format($kpi_new); ?></span>
                    <span class="kpi-growth positive">+18% from last month</span>
                </div>
            </div>

            <!-- Card 4: Inactive -->
            <div class="card kpi-card">
                <div class="kpi-icon-wrapper kpi-quizzes" style="background-color:#A33E2B;"> <!-- red-terracotta style -->
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M22 10.5h-6m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM3 19.235A8.902 8.902 0 0 1 9 18c2.282 0 4.356.853 5.932 2.264l-.042.028a6.002 6.002 0 0 1-11.833 0a8.987 8.987 0 0 1-.057-.057Z" />
                    </svg>
                </div>
                <div class="kpi-details">
                    <span class="kpi-label">Inactive Users</span>
                    <span class="kpi-value"><?php echo number_format($kpi_inactive); ?></span>
                    <span class="kpi-growth negative" style="color:var(--danger);"><?php echo $inactive_pct; ?>% of total users</span>
                </div>
            </div>
        </div>

        <!-- Main Card "All Users" -->
        <div class="card" style="padding: 24px 0;">
            
            <!-- Filters Toolbar -->
            <div style="display:flex; justify-content:space-between; align-items:center; padding:0 24px 20px 24px; border-bottom:1px solid var(--border); flex-wrap:wrap; gap:16px;">
                <h2 style="margin:0; font-size:1.2rem; font-weight:700; color:var(--text-primary);">All Users</h2>
                
                <form method="get" action="users.php" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                    <!-- Search -->
                    <div style="position:relative;">
                        <input class="search" style="padding-left:36px; min-width:280px;" type="search" name="q" placeholder="Search by name, email or role..." value="<?php echo htmlspecialchars($q); ?>">
                        <span style="position:absolute; left:12px; top:50%; transform:translateY(-50%); color:var(--text-secondary);">
                            <svg style="width:16px; height:16px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </span>
                    </div>
                    
                    <!-- Role filter -->
                    <select class="search" style="min-width:140px;" name="role" onchange="this.form.submit()">
                        <option value="">All Roles</option>
                        <option value="Student" <?php echo $role_filter === 'Student' ? 'selected' : ''; ?>>Student</option>
                        <option value="Teacher" <?php echo $role_filter === 'Teacher' ? 'selected' : ''; ?>>Teacher</option>
                        <option value="Admin"   <?php echo $role_filter === 'Admin' ? 'selected' : ''; ?>>Admin</option>
                    </select>

                    <!-- Status Filter -->
                    <select class="search" style="min-width:140px;" name="status" onchange="this.form.submit()">
                        <option value="">Status: All</option>
                        <option value="active"   <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                    
                    <?php if ($q !== '' || $role_filter !== '' || $status_filter !== ''): ?>
                        <a class="btn secondary" href="users.php" style="padding:9px 12px;">Reset</a>
                    <?php endif; ?>
                </form>

                <button class="btn" onclick="openAddUserModal()">
                    <svg style="width:18px; height:18px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Add New User</span>
                </button>
            </div>

            <!-- Users Table -->
            <table class="data" style="margin-top: 0;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--border);">
                        <th style="padding: 16px 24px;">ID</th>
                        <th>User</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Joined On</th>
                        <th>Last Active</th>
                        <th style="text-align:right; padding-right:24px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($users)): ?>
                    <tr><td colspan="8" class="muted" style="padding: 24px; text-align:center;">No users found matching the criteria.</td></tr>
                <?php else: foreach ($users as $u):
                    $user_id_fmt = '#U' . str_pad($u['user_id'], 4, '0', STR_PAD_LEFT);
                    $is_active = ($u['status'] === 'active');
                ?>
                    <tr>
                        <td style="padding: 16px 24px;" class="muted"><?php echo $user_id_fmt; ?></td>
                        <td>
                            <div class="user-cell">
                                <span class="user-name-text"><?php echo htmlspecialchars($u['name']); ?></span>
                            </div>
                        </td>
                        <td class="muted"><?php echo htmlspecialchars($u['email']); ?></td>
                        <td>
                            <?php 
                            $role_class = 'role-student';
                            if ($u['role_display'] === 'Admin') $role_class = 'role-admin';
                            elseif ($u['role_display'] === 'Teacher') $role_class = 'role-teacher';
                            ?>
                            <span class="role-badge <?php echo $role_class; ?>"><?php echo htmlspecialchars($u['role_display']); ?></span>
                        </td>
                        <td>
                            <div class="status-cell">
                                <span class="status-dot <?php echo $is_active ? 'active' : 'inactive'; ?>"></span>
                                <span class="status-text <?php echo $is_active ? 'active' : 'inactive'; ?>">
                                    <?php echo $is_active ? 'Active' : 'Inactive'; ?>
                                </span>
                            </div>
                        </td>
                        <td class="muted"><?php echo date('M j, Y', strtotime($u['created_at'])); ?></td>
                        <td class="muted"><?php echo time_elapsed_string(strtotime($u['last_active'] ?? $u['created_at'])); ?></td>
                        <td style="text-align:right; padding-right:24px;">
                            <div style="display:inline-flex; gap:6px;">
                                <!-- Edit trigger -->
                                <button class="action-btn edit" 
                                        data-id="<?php echo (int) $u['user_id']; ?>" 
                                        data-name="<?php echo htmlspecialchars($u['name']); ?>" 
                                        data-email="<?php echo htmlspecialchars($u['email']); ?>" 
                                        data-role="<?php echo htmlspecialchars($u['role_display']); ?>" 
                                        data-status="<?php echo htmlspecialchars($u['status']); ?>"
                                        onclick="openEditUserModal(this)">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                    </svg>
                                </button>
                                
                                <!-- Delete Form -->
                                <?php if ((int) $u['user_id'] !== (int) $_SESSION['user_id']): ?>
                                    <form method="post" action="../core/admin_actions.php" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this user and all their notes/attempts?');">
                                        <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
                                        <input type="hidden" name="action" value="delete_user">
                                        <input type="hidden" name="user_id" value="<?php echo (int) $u['user_id']; ?>">
                                        <input type="hidden" name="redirect" value="users.php">
                                        <button class="action-btn delete" type="submit">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                            </svg>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="muted" style="line-height:32px; font-size:0.85rem; padding: 0 8px;">you</span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>

            <!-- Pagination Row -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination-container" style="padding-left: 24px; padding-right: 24px;">
                    <div class="pagination-info">
                        Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total_matching); ?> of <?php echo number_format($total_matching); ?> users
                    </div>
                    <div class="pagination-controls">
                        <!-- Previous Page -->
                        <a href="?page=<?php echo $page - 1; ?>&q=<?php echo urlencode($q); ?>&role=<?php echo urlencode($role_filter); ?>&status=<?php echo urlencode($status_filter); ?>" 
                           class="page-btn <?php echo $page <= 1 ? 'disabled' : ''; ?>" 
                           onclick="<?php echo $page <= 1 ? 'event.preventDefault()' : ''; ?>">&lt;</a>
                        
                        <!-- Page indices -->
                        <?php 
                        for ($i = 1; $i <= $total_pages; $i++): 
                            // Render first, last, current, and surrounding pages
                            if ($i === 1 || $i === $total_pages || ($i >= $page - 1 && $i <= $page + 1)):
                        ?>
                            <a href="?page=<?php echo $i; ?>&q=<?php echo urlencode($q); ?>&role=<?php echo urlencode($role_filter); ?>&status=<?php echo urlencode($status_filter); ?>" 
                               class="page-btn <?php echo $page === $i ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php elseif ($i === 2 || $i === $total_pages - 1): ?>
                            <span class="page-btn disabled" style="border:none;">...</span>
                        <?php endif; endfor; ?>

                        <!-- Next Page -->
                        <a href="?page=<?php echo $page + 1; ?>&q=<?php echo urlencode($q); ?>&role=<?php echo urlencode($role_filter); ?>&status=<?php echo urlencode($status_filter); ?>" 
                           class="page-btn <?php echo $page >= $total_pages ? 'disabled' : ''; ?>" 
                           onclick="<?php echo $page >= $total_pages ? 'event.preventDefault()' : ''; ?>">&gt;</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="pagination-container" style="padding-left: 24px; padding-right: 24px;">
                    <div class="pagination-info">
                        Showing 1 to <?php echo $total_matching; ?> of <?php echo $total_matching; ?> users
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- Modal: Add New User -->
<div id="add-user-modal" class="modal-overlay" onclick="closeAddUserModal(event)">
    <div class="modal-card">
        <div class="modal-header">
            <h3>Add New User</h3>
            <button class="modal-close-btn" onclick="closeAddUserModal(event, true)">&times;</button>
        </div>
        
        <form method="post" action="../core/admin_actions.php">
            <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
            <input type="hidden" name="action" value="add_user">
            <input type="hidden" name="redirect" value="users.php">
            
            <div style="margin-bottom:16px;">
                <label style="display:block; margin-bottom:6px; font-size:0.85rem; font-weight:600;">Full Name</label>
                <input type="text" name="name" required class="search" style="width:100%; min-width:auto;" placeholder="e.g. Riya Patel">
            </div>

            <div style="margin-bottom:16px;">
                <label style="display:block; margin-bottom:6px; font-size:0.85rem; font-weight:600;">Email Address</label>
                <input type="email" name="email" required class="search" style="width:100%; min-width:auto;" placeholder="riya.patel@example.com">
            </div>

            <div style="margin-bottom:16px;">
                <label style="display:block; margin-bottom:6px; font-size:0.85rem; font-weight:600;">Account Password</label>
                <input type="password" name="password" required class="search" style="width:100%; min-width:auto;" placeholder="Minimum 6 characters">
            </div>

            <div style="margin-bottom:16px;">
                <label style="display:block; margin-bottom:6px; font-size:0.85rem; font-weight:600;">System Role</label>
                <select name="role_display" class="search" style="width:100%; min-width:auto;">
                    <option value="Student">Student</option>
                    <option value="Teacher">Teacher</option>
                    <option value="Admin">Admin (Full Control)</option>
                </select>
            </div>

            <div style="margin-bottom:20px;">
                <label style="display:block; margin-bottom:6px; font-size:0.85rem; font-weight:600;">Status</label>
                <select name="status" class="search" style="width:100%; min-width:auto;">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>

            <div style="text-align:right; display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" class="btn secondary" onclick="closeAddUserModal(event, true)">Cancel</button>
                <button type="submit" class="btn">Add User</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit User -->
<div id="edit-user-modal" class="modal-overlay" onclick="closeEditUserModal(event)">
    <div class="modal-card">
        <div class="modal-header">
            <h3>Edit User Profile</h3>
            <button class="modal-close-btn" onclick="closeEditUserModal(event, true)">&times;</button>
        </div>
        
        <form method="post" action="../core/admin_actions.php">
            <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
            <input type="hidden" name="action" value="edit_user">
            <input type="hidden" name="redirect" value="users.php">
            <input type="hidden" name="user_id" id="edit-user-id">
            
            <div style="margin-bottom:16px;">
                <label style="display:block; margin-bottom:6px; font-size:0.85rem; font-weight:600;">Full Name</label>
                <input type="text" name="name" id="edit-user-name" required class="search" style="width:100%; min-width:auto;">
            </div>

            <div style="margin-bottom:16px;">
                <label style="display:block; margin-bottom:6px; font-size:0.85rem; font-weight:600;">Email Address</label>
                <input type="email" name="email" id="edit-user-email" required class="search" style="width:100%; min-width:auto;">
            </div>

            <div style="margin-bottom:16px;">
                <label style="display:block; margin-bottom:6px; font-size:0.85rem; font-weight:600;">New Password (Optional)</label>
                <input type="password" name="password" class="search" style="width:100%; min-width:auto;" placeholder="Leave empty to keep current">
            </div>

            <div style="margin-bottom:16px;">
                <label style="display:block; margin-bottom:6px; font-size:0.85rem; font-weight:600;">System Role</label>
                <select name="role_display" id="edit-user-role" class="search" style="width:100%; min-width:auto;">
                    <option value="Student">Student</option>
                    <option value="Teacher">Teacher</option>
                    <option value="Admin">Admin</option>
                </select>
            </div>

            <div style="margin-bottom:20px;">
                <label style="display:block; margin-bottom:6px; font-size:0.85rem; font-weight:600;">Status</label>
                <select name="status" id="edit-user-status" class="search" style="width:100%; min-width:auto;">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>

            <div style="text-align:right; display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" class="btn secondary" onclick="closeEditUserModal(event, true)">Cancel</button>
                <button type="submit" class="btn">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
// Modal Toggle functions
const addModal = document.getElementById('add-user-modal');
const editModal = document.getElementById('edit-user-modal');

function openAddUserModal() {
    addModal.classList.add('active');
}

function closeAddUserModal(e, force = false) {
    if (force || e.target === addModal) {
        addModal.classList.remove('active');
    }
}

function openEditUserModal(btn) {
    // Populate form fields from data attributes of clicked button
    document.getElementById('edit-user-id').value = btn.getAttribute('data-id');
    document.getElementById('edit-user-name').value = btn.getAttribute('data-name');
    document.getElementById('edit-user-email').value = btn.getAttribute('data-email');
    document.getElementById('edit-user-role').value = btn.getAttribute('data-role');
    document.getElementById('edit-user-status').value = btn.getAttribute('data-status');
    
    editModal.classList.add('active');
}

function closeEditUserModal(e, force = false) {
    if (force || e.target === editModal) {
        editModal.classList.remove('active');
    }
}
</script>
</body>
</html>
