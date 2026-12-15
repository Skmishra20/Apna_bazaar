<?php
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/includes/auth.php';

$title = 'Apna Bazaar';
$pdo = db();

$cats = $pdo->query("
    SELECT * FROM categories
    WHERE active = 1
    ORDER BY name
")->fetchAll();


$q = trim($_GET['q'] ?? '');

$sql = "
    SELECT p.*, c.name category
    FROM products p
    JOIN categories c ON c.id = p.category_id
    JOIN shops s ON s.id = p.shop_id
    WHERE p.active = 1
      AND p.stock_quantity > 0
      AND s.status = 'ACTIVE'
";

$params = [];

if ($q !== '') {
    $sql .= "
        AND (
            p.name LIKE ?
            OR c.name LIKE ?
            OR p.description LIKE ?
        )
    ";

    $searchTerm = '%' . $q . '%';

    $params = [
        $searchTerm,
        $searchTerm,
        $searchTerm
    ];
}

$sql .= " ORDER BY p.id DESC LIMIT 12";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<section class="hero">
  <div class="muted">DELIVERY TO YOUR LOCALITY</div>
  <h1>Groceries from your nearby shops.</h1>
  <p>Simple ordering, local stores, local delivery.</p>

  <form class="search" method="get">
    <input name="q"
      placeholder="Search rice, milk, biscuits..."
      value="<?= e($_GET['q'] ?? '') ?>">
    <button class="btn">Search</button>
  </form>
</section>

<div class="section-head">
  <h2>Categories</h2>
  <a class="muted"
    href="/customer/products.php">
    View all
  </a>
</div>

<div class="categories">
  <?php foreach ($cats as $c): ?>
    <a class="cat"
      href="/customer/products.php?category=<?= (int)$c['id'] ?>">
      <?= e($c['name']) ?>
    </a>
  <?php endforeach; ?>
</div>

<div class="section-head">
  <h2>Popular products</h2>
</div>

<div class="grid">
  <?php foreach ($products as $p): ?>
    <div class="card product">

      <div class="product-img">
        <?= e($p['emoji'] ?: '🛒') ?>
      </div>

      <div class="muted">
        <?= e($p['category']) ?> · <?= e($p['unit']) ?>
      </div>

      <h3><?= e($p['name']) ?></h3>

      <div class="price">
        <?= money((float)($p['discount_price'] ?? $p['price'])) ?>

        <?php if ($p['discount_price']): ?>
          <span class="old">
            <?= money((float)$p['price']) ?>
          </span>
        <?php endif; ?>
      </div>

      <?php if (user() && user()['role'] === 'CUSTOMER'): ?>
        <button class="btn"
          data-add-cart="<?= $p['id'] ?>"
          data-csrf="<?= e(csrf_token()) ?>">
          Add
        </button>
      <?php else: ?>
        <a class="btn"
          href="/login.php">
          Login to order
        </a>
      <?php endif; ?>

    </div>
  <?php endforeach; ?>
</div>

<?php if (!$products): ?>
  <div class="empty">
    No products available.
  </div>
<?php endif; ?>

<?php if (user() && user()['role'] === 'CUSTOMER'): ?>
  <nav class="bottom-nav">
    <a href="/">Home</a>
    <a href="/customer/products.php">Categories</a>
    <a href="/customer/cart.php">Cart</a>
    <a href="/customer/orders.php">Orders</a>
    <a href="/customer/profile.php">Profile</a>
  </nav>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>

<?php
echo "Apna Bazaar is running successfully!";
?>