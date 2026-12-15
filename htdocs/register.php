<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (user()) {
    redirect('/');
}

$pdo = db();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    if (
        strlen($name) < 2 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        !preg_match('/^[6-9][0-9]{9}$/', $phone) ||
        strlen($password) < 6
    ) {

        $error = 'Enter valid details. Mobile number must be 10 digits and password at least 6 characters.';

    } else {

        $q = $pdo->prepare("
            SELECT id, email, phone
            FROM users
            WHERE email = ? OR phone = ?
            LIMIT 1
        ");

        $q->execute([$email, $phone]);
        $existing = $q->fetch();

        if ($existing) {

            if ($existing['email'] === $email) {
                $error = 'This email is already registered.';
            } else {
                $error = 'This mobile number is already registered.';
            }

        } else {

            try {

                $passwordHash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $q = $pdo->prepare("
                    INSERT INTO users
                    (name, email, phone, password_hash, role, status)
                    VALUES (?, ?, ?, ?, 'CUSTOMER', 'ACTIVE')
                ");

                $q->execute([
                    $name,
                    $email,
                    $phone,
                    $passwordHash
                ]);

                $success = 'Registration successful! Your account has been created. Please log in.';

            } catch (PDOException $e) {

                $error = 'Account could not be created. Email or mobile number may already be registered.';
            }
        }
    }
}

$title = 'Register';

include __DIR__ . '/includes/header.php';
?>

<div class="form-card">

    <h2>Create account</h2>

    <p class="muted">
        Create your Apna Bazaar customer account.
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

    <form method="post">

        <?= csrf_field() ?>

        <div class="form-group">

            <label>Name</label>

            <input
                class="input"
                name="name"
                minlength="2"
                required>

        </div>

        <div class="form-group">

            <label>Email</label>

            <input
                class="input"
                type="email"
                name="email"
                autocomplete="email"
                required>

        </div>

        <div class="form-group">

            <label>Mobile Number</label>

            <input
                class="input"
                type="tel"
                name="phone"
                inputmode="numeric"
                pattern="[6-9][0-9]{9}"
                maxlength="10"
                placeholder="10-digit mobile number"
                required>

        </div>

        <div class="form-group">

            <label>Password</label>

            <input
                class="input"
                type="password"
                name="password"
                autocomplete="new-password"
                minlength="6"
                required>

        </div>

        <button class="btn" type="submit">
            Create Account
        </button>

    </form>

    <p class="muted">

        Already registered?

        <a href="/login.php">
            Login
        </a>

    </p>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>