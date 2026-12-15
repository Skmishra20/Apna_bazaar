<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('CUSTOMER');
$pdo = db();
$q = $pdo->prepare("SELECT o.*,a.village,a.address_line,a.landmark FROM orders o JOIN addresses a ON a.id=o.address_id WHERE o.user_id=? ORDER BY o.id DESC");
$q->execute([user()['id']]);
$orders = $q->fetchAll();
$title = 'Orders';
include __DIR__ . '/../includes/header.php'; ?>
<h2>Your orders</h2>
<?php foreach ($orders as $o): ?>
    <div class="card order-card">
        <div style="display:flex;justify-content:space-between">
            <b>
                <?= e($o['order_number']) ?>
            </b>
            <span class="badge">
                <?= e(order_status_label($o['status'])) ?>
            </span>
        </div>
        <p class="muted">
            <?= e($o['village'] . ' · ' . $o['address_line']) ?>
        </p>
        <p>
            <a class="btn" href="/customer/order-details.php?id=<?= (int)$o['id'] ?>">
                View Details
            </a>
        </p>
        <div style="display:flex;justify-content:space-between">
            <span>
                <?= e($o['payment_method']) ?>
            </span>
            <b>
                <?= money((float)$o['total']) ?>
            </b>
        </div>
    </div>
<?php endforeach; ?>
<?php if (!$orders): ?>
    <div class="empty">No orders found.</div><?php endif; ?>
<nav class="bottom-nav">
    <a href="/">Home</a>
    <a href="/customer/products.php">Categories</a>
    <a href="/customer/cart.php">Cart</a>
    <a href="/customer/orders.php">Orders</a>
    <a href="/customer/profile.php">Profile</a>
</nav>
<?php include __DIR__ . '/../includes/footer.php'; ?>