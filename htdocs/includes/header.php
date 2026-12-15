<?php require_once __DIR__ . '/auth.php'; ?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= e($title ?? 'Apna Bazaar') ?></title>
  <link rel="stylesheet" href="/assets/css/style.css">
</head>

<body>
  <header class="topbar">

    <a class="brand" href="/">
      <span class="brand-mark">A</span> Apna Bazaar
    </a>

    <?php if (user()): ?>

      <div class="top-actions">

        <?php if (user()['role'] === 'CUSTOMER'): ?>

          <a href="/">
            Home
          </a>

          <a href="/customer/cart.php">
            Cart 🛒
          </a>

          <a href="/customer/orders.php">
            My Orders
          </a>

          <a href="/customer/profile.php">
            My Profile
          </a>

        <?php elseif (user()['role'] === 'SHOPKEEPER'): ?>

          <a href="/shopkeeper/dashboard.php">
            Dashboard
          </a>

          <a href="/shopkeeper/products.php">
            Products
          </a>

        <?php elseif (user()['role'] === 'DELIVERY_PARTNER'): ?>

          <a href="/delivery/dashboard.php">
            My Deliveries
          </a>

        <?php elseif (user()['role'] === 'ADMIN'): ?>

          <a href="/admin/dashboard.php">
            Dashboard
          </a>

        <?php endif; ?>

        <span class="role-pill">
          <?= e(user()['role']) ?>
        </span>

        <a href="/logout.php">
          Logout
        </a>

      </div>

    <?php else: ?>

    <a href="/login.php">Login</a>
    <?php endif; ?>

  </header>

  <main class="container">