<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('ADMIN');

$pdo = db();

$q = $pdo->query("
    SELECT
        o.id,
        o.order_number,
        o.subtotal,
        o.delivery_charge,
        o.total,
        o.payment_method,
        o.status,
        o.created_at,

        customer.name AS customer_name,
        customer.email AS customer_email,

        a.name AS address_name,
        a.mobile,
        a.village,
        a.address_line,
        a.landmark,
        a.pincode,

        partner.name AS partner_name

    FROM orders o

    JOIN users customer
        ON customer.id = o.user_id

    LEFT JOIN addresses a
        ON a.id = o.address_id

    LEFT JOIN users partner
        ON partner.id = o.delivery_partner_id

    ORDER BY o.id DESC
");

$orders = $q->fetchAll();

$title = 'Manage Orders';
include __DIR__ . '/../includes/header.php';
?>

<div class="section-head">
    <h2>Manage Orders</h2>
    <p class="muted">View and track all Apna Bazaar orders.</p>
</div>

<div class="card">
    <h3>Total Orders: <?= count($orders) ?></h3>
</div>

<?php foreach ($orders as $o): ?>

    <div class="card order-card">

        <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">

            <div>
                <h3><?= e($o['order_number']) ?></h3>
                <p class="muted">
                    Order ID: <?= (int)$o['id'] ?>
                </p>
            </div>

            <span class="badge">
                <?= e(order_status_label($o['status'])) ?>
            </span>

        </div>

        <hr>

        <h4>Customer Details</h4>

        <p>
            <b>Name:</b> <?= e($o['customer_name']) ?><br>
            <b>Email:</b> <?= e($o['customer_email']) ?><br>
        </p>

        <h4>Delivery Address</h4>

        <p>
            <b>Name:</b> <?= e($o['address_name'] ?? 'Not available') ?><br>
            <b>Mobile:</b> <?= e($o['mobile'] ?? 'Not available') ?><br>
            <b>Village:</b> <?= e($o['village'] ?? '') ?><br>
            <b>Address:</b> <?= e($o['address_line'] ?? '') ?><br>
            <b>Landmark:</b> <?= e($o['landmark'] ?? 'Not provided') ?><br>
            <b>Pincode:</b> <?= e($o['pincode'] ?? '') ?>
        </p>

        <h4>Order Information</h4>

        <p>
            <b>Subtotal:</b> <?= money((float)$o['subtotal']) ?><br>
            <b>Delivery Charge:</b> <?= money((float)$o['delivery_charge']) ?><br>
            <b>Total:</b> <?= money((float)$o['total']) ?><br>
            <b>Payment:</b> <?= e($o['payment_method']) ?><br>
            <b>Placed:</b> <?= e($o['created_at']) ?>
        </p>

        <h4>Delivery Partner</h4>

        <p>
            <?= e($o['partner_name'] ?? 'Not assigned yet') ?>
        </p>

    </div>

<?php endforeach; ?>

<?php if (!$orders): ?>
    <div class="empty">No orders found.</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
