<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pdo = db();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = 'Please enter a valid email address.';

    } elseif (strlen($password) < 8) {

        $error = 'New password must contain at least 8 characters.';

    } elseif ($password !== $confirmPassword) {

        $error = 'Passwords do not match.';

    } else {

        $q = $pdo->prepare("
            SELECT id
            FROM users
            WHERE email = ?
              AND status = 'ACTIVE'
            LIMIT 1
        ");

        $q->execute([$email]);
        $userId = $q->fetchColumn();

        if (!$userId) {

            $error = 'No active account was found with this email address.';

        } else {

            $q = $pdo->prepare("
                UPDATE users
                SET password_hash = ?, updated_at = NOW()
                WHERE id = ?
                  AND status = 'ACTIVE'
            ");

            $q->execute([
                password_hash($password, PASSWORD_DEFAULT),
                $userId
            ]);

            $success = 'Password changed successfully. Please log in with your new password.';
        }
    }
}

$title = 'Forgot Password';

include __DIR__ . '/includes/header.php';
?>

<div class="form-card">

    <h2>Reset Password</h2>

    <p class="muted">
        Enter your registered email address and choose a new password.
    </p>

    <?php if ($error): ?>

        <div class="notice error">
            <?= e($error) ?>
        </div>

    <?php endif; ?>

    <?php if ($success): ?>

        <div class="notice success">
            <?= e($success) ?>
        </div>

    <?php endif; ?>

    <?php if (!$success): ?>

        <form method="post">

            <?= csrf_field() ?>

            <div class="form-group">

                <label>Registered Email</label>

                <input
                    class="input"
                    type="email"
                    name="email"
                    autocomplete="email"
                    required>

            </div>

            <div class="form-group">

                <label>New Password</label>

                <input
                    class="input"
                    type="password"
                    name="password"
                    autocomplete="new-password"
                    minlength="8"
                    required>

            </div>

            <div class="form-group">

                <label>Confirm New Password</label>

                <input
                    class="input"
                    type="password"
                    name="confirm_password"
                    autocomplete="new-password"
                    minlength="8"
                    required>

            </div>

            <button class="btn" type="submit">
                Change Password
            </button>

        </form>

    <?php endif; ?>

    <p class="muted">

        <a href="/login.php">
            Back to Login
        </a>

    </p>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>