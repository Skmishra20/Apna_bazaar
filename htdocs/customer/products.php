<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('CUSTOMER');
$pdo = db();
$cats = $pdo->query("SELECT * FROM categories WHERE active=1 ORDER BY name")->fetchAll();
$where = ["p.active=1", "p.stock_quantity>0", "s.status='ACTIVE'"];
$args = [];
if (!empty($_GET['q'])) {
    $where[] = "p.name LIKE ?";
    $args[] = '%' . $_GET['q'] . '%';
}
if (!empty($_GET['category'])) {
    $where[] = "p.category_id=?";
    $args[] = (int)$_GET['category'];
}
$sql = "SELECT p.*,c.name category FROM products p JOIN categories c ON c.id=p.category_id JOIN shops s ON s.id=p.shop_id WHERE " . implode(' AND ', $where) . " ORDER BY p.name";
$q = $pdo->prepare($sql);
$q->execute($args);
$products = $q->fetchAll();
$title = 'Products';
include __DIR__ . '/../includes/header.php';
?>
<div class="section-head">
    <h2>Shop groceries</h2>
    <a class="btn secondary" href="/customer/cart.php">Cart (<?= cart_count($pdo, user()['id']) ?>)</a>
</div>
<form class="search" method="GET" action="/customer/products.php">
    <input class="input" name="q" placeholder="Search products" value="<?= e($_GET['q'] ?? '') ?>">
    <button class="btn">Search</button>
</form>
<div class="categories">
    <a class="cat <?= empty($_GET['category']) ? 'active' : '' ?>" href="?">All</a>
    <?php foreach ($cats as $c): ?>
        <a class="cat <?= ($_GET['category'] ?? '') == $c['id'] ? 'active' : '' ?>" href="?category=<?= $c['id'] ?>"><?= e($c['name']) ?></a>
    <?php endforeach; ?>
</div>
<div class="grid" style="margin-top:16px"><?php foreach ($products as $p): ?>
        <div class="card product">
            <div class="product-img"><?= e($p['emoji'] ?: '🛒') ?>
            </div>
            <div class="muted">
                <?= e($p['category']) ?> · <?= e($p['unit']) ?>
            </div>
            <h3>
                <?= e($p['name']) ?>
            </h3>
            <div class="price">
                <?= money((float)($p['discount_price'] ?? $p['price'])) ?>
            </div>
            <button class="btn" data-add-cart="<?= $p['id'] ?>" data-csrf="<?= e(csrf_token()) ?>">Add</button>
        </div>
    <?php endforeach; ?>
</div>
<?php if (!$products): ?>
    <div class="empty">
        No products found.
    </div>
<?php endif; ?>
<nav class="bottom-nav">
    <a href="/">Home</a>
    <a href="/customer/products.php">Categories</a>
    <a href="/customer/cart.php">Cart</a>
    <a href="/customer/orders.php">Orders</a>
    <a href="/customer/profile.php">Profile</a>
</nav>
<?php include __DIR__ . '/../includes/footer.php'; ?>