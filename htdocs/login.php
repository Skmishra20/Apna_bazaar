<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pdo = db();

$destinations = [
    'CUSTOMER' => '/',
    'SHOPKEEPER' => '/shopkeeper/dashboard.php',
    'DELIVERY_PARTNER' => '/delivery/dashboard.php',
    'ADMIN' => '/admin/dashboard.php'
];

if (user()) {
    $role = user()['role'];
    redirect($destinations[$role] ?? '/');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {

        $error = 'Please enter your email and password.';

    } else {

        $q = $pdo->prepare("
            SELECT id, name, email, password_hash, role, status
            FROM users
            WHERE email = ?
            LIMIT 1
        ");

        $q->execute([$email]);
        $u = $q->fetch();

        if (
            !$u ||
            $u['status'] !== 'ACTIVE' ||
            !password_verify($password, $u['password_hash']) ||
            !isset($destinations[$u['role']])
        ) {

            $error = 'Invalid email or password.';

        } else {

            session_regenerate_id(true);

            $_SESSION['user'] = [
                'id' => (int) $u['id'],
                'name' => $u['name'],
                'email' => $u['email'],
                'role' => $u['role'],
                'status' => $u['status']
            ];

            redirect(
                $destinations[$u['role']] ?? '/'
            );
        }
    }
}

$title = 'Login';

include __DIR__ . '/includes/header.php';
?>

<div class="form-card">

    <h2>Welcome back</h2>

    <p class="muted">
        Sign in to Apna Bazaar.
    </p>

    <?php if ($error): ?>

        <div class="notice error">
            <?= e($error) ?>
        </div>

    <?php endif; ?>

    <form method="post">

        <?= csrf_field() ?>

        <div class="form-group">

            <label>Email</label>

            <input
                class="input"
                type="email"
                name="email"
                autocomplete="username"
                required>

        </div>

        <div class="form-group">

            <label>Password</label>

            <input
                class="input"
                type="password"
                name="password"
                autocomplete="current-password"
                required>

        </div>

        <p class="muted" style="text-align:right;">

            <a href="/forgot-password.php">
                Forgot Password?
            </a>

        </p>

        <button class="btn" type="submit">
            Login
        </button>

    </form>

    <p class="muted">

        New customer?

        <a href="/register.php">
            Create account
        </a>

    </p>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>