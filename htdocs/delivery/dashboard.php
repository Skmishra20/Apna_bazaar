<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('DELIVERY_PARTNER');

$pdo = db();
$userId = (int) user()['id'];

$q = $pdo->prepare("
    SELECT
        o.*,
        COALESCE(NULLIF(o.delivery_name, ''), u.name) AS customer,
        COALESCE(NULLIF(o.delivery_mobile, ''), u.phone) AS customer_phone,
        COALESCE(NULLIF(o.delivery_village, ''), a.village) AS delivery_village,
        COALESCE(NULLIF(o.delivery_address_line, ''), a.address_line) AS delivery_address_line,
        COALESCE(NULLIF(o.delivery_landmark, ''), a.landmark) AS delivery_landmark,
        COALESCE(NULLIF(o.delivery_pincode, ''), a.pincode) AS delivery_pincode
    FROM orders o
    JOIN users u ON u.id = o.user_id
    LEFT JOIN addresses a ON a.id = o.address_id
    WHERE o.delivery_partner_id = ?
    ORDER BY o.id DESC
");

$q->execute([$userId]);
$orders = $q->fetchAll();

$title = 'Delivery Partner Dashboard';
include __DIR__ . '/../includes/header.php';
?>

<div class="section-head">
    <h2>My Deliveries</h2>
</div>

<?php foreach ($orders as $o): ?>
    <div class="card order-card">

        <div style="display:flex;justify-content:space-between">
            <b><?= e($o['order_number']) ?></b>
            <span class="badge">
                <?= e(order_status_label($o['status'])) ?>
            </span>
        </div>

        <p>
            <b>Customer:</b> <?= e($o['customer']) ?><br>
            <b>Phone:</b> <?= e($o['customer_phone'] ?? 'Not provided') ?><br>
            <b>Address:</b>
            <?= e(
                ($o['delivery_village'] ?? '') . ' · ' .
                    ($o['delivery_address_line'] ?? '') . ' · ' .
                    ($o['delivery_landmark'] ?? '') . ' · ' .
                    ($o['delivery_pincode'] ?? '')
            ) ?>
        </p>

        <p class="muted">
            Amount: <?= money((float)$o['total']) ?>
            · Payment: <?= e($o['payment_method']) ?>
        </p>

        <?php
        $next = [
            'DELIVERY_ASSIGNED' => 'PICKED_UP',
            'PICKED_UP' => 'OUT_FOR_DELIVERY',
            'OUT_FOR_DELIVERY' => 'DELIVERED'
        ][$o['status']] ?? null;
        ?>

        <?php if ($next): ?>
            <form method="post"
                action="/api/orders/status.php">

                <?= csrf_field() ?>

                <input type="hidden" name="order_id"
                    value="<?= (int)$o['id'] ?>">

                <input type="hidden" name="to_status"
                    value="<?= e($next) ?>">

                <button class="btn">
                    <?= $next === 'PICKED_UP'
                        ? 'Picked Up'
                        : ($next === 'OUT_FOR_DELIVERY'
                            ? 'Out for Delivery'
                            : 'Delivered') ?>
                </button>
            </form>
        <?php endif; ?>

    </div>
<?php endforeach; ?>

<?php if (!$orders): ?>
    <div class="empty">No assigned deliveries yet.</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>