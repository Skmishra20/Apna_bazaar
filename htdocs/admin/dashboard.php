<?php
require_once __DIR__ . '/../includes/auth.php';

require_role('ADMIN');

$pdo = db();

// Dashboard statistics
$totalUsers = (int)$pdo->query("
    SELECT COUNT(*) FROM users
")->fetchColumn();

$totalCustomers = (int)$pdo->query("
    SELECT COUNT(*) FROM users WHERE role = 'CUSTOMER'
")->fetchColumn();

$totalShopkeepers = (int)$pdo->query("
    SELECT COUNT(*) FROM users WHERE role = 'SHOPKEEPER'
")->fetchColumn();

$totalDeliveryPartners = (int)$pdo->query("
    SELECT COUNT(*) FROM users WHERE role = 'DELIVERY_PARTNER'
")->fetchColumn();

$totalProducts = (int)$pdo->query("
    SELECT COUNT(*) FROM products
")->fetchColumn();

$totalOrders = (int)$pdo->query("
    SELECT COUNT(*) FROM orders
")->fetchColumn();

$title = 'Admin Dashboard';

include __DIR__ . '/../includes/header.php';
?>

<div class="section-head">
    <h2>Admin Dashboard</h2>
    <p class="muted">Welcome to Apna Bazaar administration.</p>
</div>

<!-- Dashboard Statistics -->
<h3>Overview</h3>

<div class="grid">
    <div class="card">
        <h3>Total Users</h3>
        <h2><?= $totalUsers ?></h2>
    </div>

    <div class="card">
        <h3>Customers</h3>
        <h2><?= $totalCustomers ?></h2>
    </div>

    <div class="card">
        <h3>Shopkeepers</h3>
        <h2><?= $totalShopkeepers ?></h2>
    </div>

    <div class="card">
        <h3>Delivery Partners</h3>
        <h2><?= $totalDeliveryPartners ?></h2>
    </div>

    <div class="card">
        <h3>Total Products</h3>
        <h2><?= $totalProducts ?></h2>
    </div>

    <div class="card">
        <h3>Total Orders</h3>
        <h2><?= $totalOrders ?></h2>
    </div>
</div>

<!-- Admin Navigation -->
<div class="section-head" style="margin-top:30px">
    <h2>Management Panel</h2>
    <p class="muted">Manage your Apna Bazaar application.</p>
</div>

<div class="grid">

    <a href="/admin/users.php"
       class="card" style="text-decoration:none;color:inherit">
        <h3>👥 User Management</h3>
        <p class="muted">View and manage customers, shopkeepers and delivery partners.</p>
        <b>Manage Users →</b>
    </a>

    <a href="/admin/products.php"
       class="card" style="text-decoration:none;color:inherit">
        <h3>🛒 Product Management</h3>
        <p class="muted">View products and manage their active status.</p>
        <b>Manage Products →</b>
    </a>

    <a href="/admin/orders.php"
       class="card" style="text-decoration:none;color:inherit">
        <h3>📦 Order Management</h3>
        <p class="muted">View customer orders and track delivery status.</p>
        <b>Manage Orders →</b>
    </a>

    <a href="/admin/shops.php"
       class="card" style="text-decoration:none;color:inherit">
        <h3>🏪 Shop Management</h3>
        <p class="muted">View shops and manage shop status.</p>
        <b>Manage Shops →</b>
    </a>

    <a href="/admin/categories.php"
       class="card" style="text-decoration:none;color:inherit">
        <h3>📂 Category Management</h3>
        <p class="muted">Add, edit and manage grocery categories.</p>
        <b>Manage Categories →</b>
    </a>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
