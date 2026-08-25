<?php
// core/admin_actions.php
// One endpoint for admin mutations. POST + CSRF token + role check.
require_once __DIR__ . '/admin_auth.php';
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin/index.php');
    exit;
}

// CSRF: tiny token stored in session on first admin page load.
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}
$token = $_POST['csrf'] ?? '';
if (!hash_equals($_SESSION['csrf'], $token)) {
    $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Invalid session token. Try again.'];
    header('Location: ../admin/' . ($_POST['redirect'] ?? 'index.php'));
    exit;
}

$action = $_POST['action'] ?? '';
$redirect = $_POST['redirect'] ?? 'index.php';

switch ($action) {
    case 'toggle_role': {
        $user_id = (int) ($_POST['user_id'] ?? 0);
        if ($user_id && $user_id !== (int) $_SESSION['user_id']) {
            $current = db_fetch_scalar($conn, "SELECT role FROM users WHERE user_id = ?", 'i', [$user_id], 'user');
            $next = ($current === 'admin') ? 'user' : 'admin';
            db_execute($conn, "UPDATE users SET role = ? WHERE user_id = ?", 'si', [$next, $user_id]);
            $_SESSION['flash'] = ['type' => 'success', 'msg' => "User #$user_id is now $next."];
        } else {
            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Cannot change your own role.'];
        }
        break;
    }
    case 'delete_user': {
        $user_id = (int) ($_POST['user_id'] ?? 0);
        if ($user_id && $user_id !== (int) $_SESSION['user_id']) {
            db_execute($conn, "DELETE FROM users WHERE user_id = ?", 'i', [$user_id]);
            $_SESSION['flash'] = ['type' => 'success', 'msg' => "User #$user_id deleted."];
        } else {
            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Cannot delete your own account.'];
        }
        break;
    }
    case 'delete_note': {
        $note_id = (int) ($_POST['note_id'] ?? 0);
        if ($note_id) {
            db_execute($conn, "DELETE FROM study_notes WHERE note_id = ?", 'i', [$note_id]);
            $_SESSION['flash'] = ['type' => 'success', 'msg' => "Note #$note_id deleted."];
        }
        break;
    }
    case 'delete_attempt': {
        $attempt_id = (int) ($_POST['attempt_id'] ?? 0);
        if ($attempt_id) {
            db_execute($conn, "DELETE FROM quiz_attempts WHERE attempt_id = ?", 'i', [$attempt_id]);
            $_SESSION['flash'] = ['type' => 'success', 'msg' => "Attempt #$attempt_id deleted."];
        }
        break;
    }
    case 'delete_flashcard': {
        $flashcard_id = (int) ($_POST['flashcard_id'] ?? 0);
        if ($flashcard_id) {
            db_execute($conn, "DELETE FROM flashcards WHERE flashcard_id = ?", 'i', [$flashcard_id]);
            $_SESSION['flash'] = ['type' => 'success', 'msg' => "Flashcard #$flashcard_id deleted."];
        }
        break;
    }
    case 'delete_quiz': {
        $note_id = (int) ($_POST['note_id'] ?? 0);
        if ($note_id) {
            db_execute($conn, "DELETE FROM quiz_questions WHERE note_id = ?", 'i', [$note_id]);
            // Also clean up any attempts on this quiz
            db_execute($conn, "DELETE FROM quiz_attempts WHERE note_id = ?", 'i', [$note_id]);
            $_SESSION['flash'] = ['type' => 'success', 'msg' => "Quiz and associated attempts deleted."];
        }
        break;
    }
    case 'add_user': {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role_display = $_POST['role_display'] ?? 'Student';
        $status = $_POST['status'] ?? 'active';
        
        if ($name === '' || $email === '' || $password === '') {
            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Name, email, and password are required.'];
            break;
        }
        
        // Check duplicate email
        $dup = db_fetch_one($conn, "SELECT user_id FROM users WHERE email = ?", 's', [$email]);
        if ($dup) {
            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Email address already registered.'];
            break;
        }
        
        $role = ($role_display === 'Admin') ? 'admin' : 'user';
        $hash = password_hash($password, PASSWORD_DEFAULT);
        
        db_execute(
            $conn,
            "INSERT INTO users (name, email, password, role, role_display, status, last_active) VALUES (?, ?, ?, ?, ?, ?, NOW())",
            "ssssss",
            [$name, $email, $hash, $role, $role_display, $status]
        );
        $_SESSION['flash'] = ['type' => 'success', 'msg' => "User '$name' added successfully."];
        break;
    }
    case 'edit_user': {
        $user_id = (int) ($_POST['user_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role_display = $_POST['role_display'] ?? 'Student';
        $status = $_POST['status'] ?? 'active';
        
        if (!$user_id || $name === '' || $email === '') {
            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'User ID, name, and email are required.'];
            break;
        }
        
        // Check duplicate email (excluding this user)
        $dup = db_fetch_one($conn, "SELECT user_id FROM users WHERE email = ? AND user_id != ?", 'si', [$email, $user_id]);
        if ($dup) {
            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Email address is already in use by another user.'];
            break;
        }
        
        $role = ($role_display === 'Admin') ? 'admin' : 'user';
        
        // Optional password update
        $password = $_POST['password'] ?? '';
        if ($password !== '') {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            db_execute(
                $conn,
                "UPDATE users SET name = ?, email = ?, password = ?, role = ?, role_display = ?, status = ? WHERE user_id = ?",
                "ssssssi",
                [$name, $email, $hash, $role, $role_display, $status, $user_id]
            );
        } else {
            db_execute(
                $conn,
                "UPDATE users SET name = ?, email = ?, role = ?, role_display = ?, status = ? WHERE user_id = ?",
                "sssssi",
                [$name, $email, $role, $role_display, $status, $user_id]
            );
        }
        $_SESSION['flash'] = ['type' => 'success', 'msg' => "User information updated."];
        break;
    }
    case 'review_feedback': {
        $feedback_id = (int) ($_POST['feedback_id'] ?? 0);
        if ($feedback_id) {
            db_execute($conn, "UPDATE feedbacks SET status = 'Reviewed' WHERE feedback_id = ?", 'i', [$feedback_id]);
            $_SESSION['flash'] = ['type' => 'success', 'msg' => "Feedback #$feedback_id marked as reviewed."];
        }
        break;
    }
    case 'delete_feedback': {
        $feedback_id = (int) ($_POST['feedback_id'] ?? 0);
        if ($feedback_id) {
            db_execute($conn, "DELETE FROM feedbacks WHERE feedback_id = ?", 'i', [$feedback_id]);
            $_SESSION['flash'] = ['type' => 'success', 'msg' => "Feedback #$feedback_id deleted."];
        }
        break;
    }
    default:
        $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Unknown action.'];
}

header('Location: ../admin/' . $redirect);
exit;
