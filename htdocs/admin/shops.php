<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('ADMIN');

$pdo = db();
$message = '';
$error = '';

// Update shop status
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $shopId = (int)($_POST['shop_id'] ?? 0);
    $status = $_POST['status'] ?? '';

    if ($shopId < 1 || !in_array($status, ['ACTIVE', 'INACTIVE'], true)) {
        $error = 'Invalid shop information.';
    } else {
        $q = $pdo->prepare("
            UPDATE shops
            SET status = ?
            WHERE id = ?
        ");
        $q->execute([$status, $shopId]);

        if ($q->rowCount() > 0) {
            $message = 'Shop status updated successfully.';
        } else {
            $q = $pdo->prepare("SELECT id FROM shops WHERE id = ?");
            $q->execute([$shopId]);

            $message = $q->fetch()
                ? 'Shop status is unchanged.'
                : 'Shop not found.';
        }
    }
}

// Fetch shops and their owners
$q = $pdo->query("
    SELECT
        s.id,
        s.shop_name,
        s.phone,
        s.address,
        s.village,
        s.status,
        s.opening_time,
        s.closing_time,
        u.name AS owner_name,
        u.email AS owner_email
    FROM shops s
    LEFT JOIN users u ON u.id = s.owner_id
    ORDER BY s.id DESC
");

$shops = $q->fetchAll();

$title = 'Manage Shops';
include __DIR__ . '/../includes/header.php';
?>

<div class="section-head">
    <h2>Manage Shops</h2>
    <p class="muted">View and manage registered Apna Bazaar shops.</p>
</div>

<?php if ($message): ?>
    <div class="notice"><?= e($message) ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="notice error"><?= e($error) ?></div>
<?php endif; ?>

<div class="card">
    <h3>Total Shops: <?= count($shops) ?></h3>
</div>

<?php foreach ($shops as $shop): ?>
    <div class="card order-card">

        <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
            <div>
                <h3><?= e($shop['shop_name']) ?></h3>
                <p class="muted">Shop ID: <?= (int)$shop['id'] ?></p>
            </div>

            <span class="badge">
                <?= e($shop['status'] ?? 'INACTIVE') ?>
            </span>
        </div>

        <p>
            <b>Owner:</b> <?= e($shop['owner_name'] ?? 'Unknown') ?><br>
            <b>Owner Email:</b> <?= e($shop['owner_email'] ?? 'Not available') ?><br>
            <b>Phone:</b> <?= e($shop['phone'] ?? 'Not provided') ?><br>
            <b>Address:</b> <?= e($shop['address'] ?? 'Not provided') ?><br>
            <b>Village:</b> <?= e($shop['village'] ?? 'Not provided') ?><br>
            <b>Opening:</b> <?= e($shop['opening_time'] ?? '') ?><br>
            <b>Closing:</b> <?= e($shop['closing_time'] ?? '') ?>
        </p>

        <form method="post">
            <?= csrf_field() ?>

            <input
                type="hidden"
                name="shop_id"
                value="<?= (int)$shop['id'] ?>"
            >

            <select name="status" class="input" required>
                <option value="ACTIVE"
                    <?= $shop['status'] === 'ACTIVE' ? 'selected' : '' ?>>
                    ACTIVE
                </option>

                <option value="INACTIVE"
                    <?= $shop['status'] !== 'ACTIVE' ? 'selected' : '' ?>>
                    INACTIVE
                </option>
            </select>

            <button class="btn" type="submit" style="margin-top:10px">
                Update Shop Status
            </button>
        </form>

    </div>
<?php endforeach; ?>

<?php if (!$shops): ?>
    <div class="empty">No shops found.</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
