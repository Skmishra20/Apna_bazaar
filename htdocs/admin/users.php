<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('ADMIN');

$pdo = db();
$adminId = (int)user()['id'];
$message = '';
$error = '';

// Update user status
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $targetId = (int)($_POST['user_id'] ?? 0);
    $newStatus = $_POST['status'] ?? '';

    if ($targetId === $adminId) {
        $error = 'You cannot change your own account status.';
    } elseif (!in_array($newStatus, ['ACTIVE', 'INACTIVE'], true)) {
        $error = 'Invalid account status.';
    } else {
        $q = $pdo->prepare("
            UPDATE users
            SET status = ?
            WHERE id = ?
              AND role <> 'ADMIN'
        ");
        $q->execute([$newStatus, $targetId]);

        if ($q->rowCount() > 0) {
            $message = 'User status updated successfully.';
        } else {
            $error = 'User not found or status was unchanged.';
        }
    }
}

// Fetch users
$q = $pdo->query("
    SELECT id, name, email, phone, role, status, created_at
    FROM users
    ORDER BY id DESC
");
$users = $q->fetchAll();

$title = 'Manage Users';
include __DIR__ . '/../includes/header.php';
?>

<div class="section-head">
    <h2>Manage Users</h2>
    <p class="muted">View and manage Apna Bazaar accounts.</p>
</div>

<?php if ($message): ?>
    <div class="notice"><?= e($message) ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="notice error"><?= e($error) ?></div>
<?php endif; ?>

<div class="card">
    <h3>Total Users: <?= count($users) ?></h3>
    <p class="muted">Admin accounts cannot be modified from this page.</p>
</div>

<?php foreach ($users as $u): ?>
    <div class="card order-card">
        <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
            <div>
                <h3><?= e($u['name']) ?></h3>
                <p class="muted">User ID: <?= (int)$u['id'] ?></p>
            </div>

            <span class="badge"><?= e($u['status']) ?></span>
        </div>

        <p>
            <b>Email:</b> <?= e($u['email']) ?><br>
            <b>Phone:</b> <?= e($u['phone'] ?? 'Not provided') ?><br>
            <b>Role:</b> <?= e($u['role']) ?><br>
            <b>Joined:</b> <?= e($u['created_at']) ?>
        </p>

        <?php if ($u['role'] !== 'ADMIN'): ?>
            <form method="post">
                <?= csrf_field() ?>

                <input
                    type="hidden"
                    name="user_id"
                    value="<?= (int)$u['id'] ?>"
                >

                <select name="status" class="input" required>
                    <option value="ACTIVE"
                        <?= $u['status'] === 'ACTIVE' ? 'selected' : '' ?>>
                        ACTIVE
                    </option>

                    <option value="INACTIVE"
                        <?= $u['status'] === 'INACTIVE' ? 'selected' : '' ?>>
                        INACTIVE
                    </option>
                </select>

                <button class="btn" type="submit" style="margin-top:10px">
                    Update Status
                </button>
            </form>
        <?php endif; ?>
    </div>
<?php endforeach; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
