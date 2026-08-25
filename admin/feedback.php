<?php
// admin/feedback.php
require_once __DIR__ . '/../core/admin_auth.php';
require_once __DIR__ . '/../config/db.php';

if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
$csrf = $_SESSION['csrf'];
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// Fetch actual feedback from feedbacks table, ordered by created_at DESC
$feedbacks = db_fetch_all($conn, "SELECT feedback_id, user_id, name, email, phone, message, status, created_at FROM feedbacks ORDER BY created_at DESC LIMIT 100", '', []);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback — Admin</title>
    <link rel="stylesheet" href="assets/admin.css?v=<?php echo filemtime(__DIR__ . '/assets/admin.css'); ?>">
</head>
<body>
<div class="admin-shell">
    <?php $active = 'feedback'; include __DIR__ . '/components/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-header">
            <div class="welcome-title">
                <h1>Feedback</h1>
                <p>Review contact form submissions and user suggestions.</p>
            </div>
        </div>

        <?php if ($flash): ?>
            <div class="alert <?php echo $flash['type'] === 'success' ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($flash['msg']); ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <table class="data">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Message</th>
                        <th>Status</th>
                        <th>Submitted On</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($feedbacks)): ?>
                    <tr><td colspan="6" class="muted" style="text-align:center; padding: 24px;">No feedback submissions found yet.</td></tr>
                <?php else: foreach ($feedbacks as $fb): ?>
                    <tr>
                        <td>#FB<?php echo str_pad($fb['feedback_id'], 4, '0', STR_PAD_LEFT); ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars($fb['name']); ?></strong><br>
                            <span class="muted" style="font-size:0.8rem;"><?php echo htmlspecialchars($fb['email']); ?></span><br>
                            <span class="muted" style="font-size:0.8rem;">Phone: <?php echo htmlspecialchars($fb['phone']); ?></span>
                        </td>
                        <td style="max-width: 400px; white-space: pre-line;"><?php echo htmlspecialchars($fb['message']); ?></td>
                        <td>
                            <span class="pill <?php echo $fb['status'] === 'Reviewed' ? 'pill-done' : 'pill-pending'; ?>">
                                <?php echo htmlspecialchars($fb['status']); ?>
                            </span>
                        </td>
                        <td class="muted"><?php echo date('M j, Y h:i A', strtotime($fb['created_at'])); ?></td>
                        <td style="text-align:right;">
                            <div style="display:inline-flex; gap:8px; align-items:center; justify-content:flex-end;">
                                <?php if ($fb['status'] === 'Pending'): ?>
                                    <form method="post" action="../core/admin_actions.php" style="display:inline;">
                                        <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
                                        <input type="hidden" name="action" value="review_feedback">
                                        <input type="hidden" name="feedback_id" value="<?php echo (int) $fb['feedback_id']; ?>">
                                        <input type="hidden" name="redirect" value="feedback.php">
                                        <button class="btn secondary sm" type="submit">Mark Reviewed</button>
                                    </form>
                                <?php else: ?>
                                    <span class="muted" style="font-size: 0.85rem;">Reviewed</span>
                                <?php endif; ?>
                                
                                <form method="post" action="../core/admin_actions.php" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this feedback?');">
                                    <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
                                    <input type="hidden" name="action" value="delete_feedback">
                                    <input type="hidden" name="feedback_id" value="<?php echo (int) $fb['feedback_id']; ?>">
                                    <input type="hidden" name="redirect" value="feedback.php">
                                    <button class="action-btn delete" type="submit" title="Delete Feedback">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>
</body>
</html>
