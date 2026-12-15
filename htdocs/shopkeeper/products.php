<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('SHOPKEEPER');

$pdo = db();
$userId = (int)user()['id'];

$q = $pdo->prepare("
    SELECT id, shop_name
    FROM shops
    WHERE owner_id = ?
    LIMIT 1
");
$q->execute([$userId]);
$shop = $q->fetch();

if (!$shop) {
    exit('No shop found.');
}

$shopId = (int)$shop['id'];

$message = '';
$error = '';

// Active categories
$categories = $pdo->query("
    SELECT id, name
    FROM categories
    WHERE active = 1
    ORDER BY name
")->fetchAll();

// Activate or deactivate a product
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'status'
) {
    verify_csrf();

    $productId = (int)($_POST['product_id'] ?? 0);
    $active = $_POST['active'] ?? '';

    if (
        $productId < 1 ||
        !in_array($active, ['0', '1'], true)
    ) {
        $error = 'Invalid product information.';
    } else {
        $q = $pdo->prepare("
            UPDATE products
            SET active = ?
            WHERE id = ? AND shop_id = ?
        ");

        $q->execute([
            (int)$active,
            $productId,
            $shopId
        ]);

        $message = $q->rowCount() > 0
            ? 'Product status updated successfully!'
            : 'No changes made or product not found.';
    }
}

// Save new or edited product
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? 'save') === 'save'
) {
    verify_csrf();

    $productId = (int)($_POST['product_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $emoji = trim($_POST['emoji'] ?? '🛒');
    $unit = trim($_POST['unit'] ?? '');

    $price = filter_var(
        $_POST['price'] ?? '',
        FILTER_VALIDATE_FLOAT
    );

    $discountInput = trim($_POST['discount_price'] ?? '');

    $discountPrice = $discountInput === ''
        ? null
        : filter_var($discountInput, FILTER_VALIDATE_FLOAT);

    $stock = filter_var(
        $_POST['stock_quantity'] ?? '',
        FILTER_VALIDATE_INT
    );

    // Validate category
    $q = $pdo->prepare("
        SELECT id FROM categories
        WHERE id = ? AND active = 1
    ");
    $q->execute([$categoryId]);
    $validCategory = $q->fetch();

    // Validate existing product ownership when editing
    $validProduct = true;

    if ($productId > 0) {
        $q = $pdo->prepare("
            SELECT id FROM products
            WHERE id = ? AND shop_id = ?
        ");
        $q->execute([$productId, $shopId]);
        $validProduct = (bool)$q->fetch();
    }

    if (
        !$validProduct ||
        !$validCategory ||
        $name === '' ||
        strlen($name) > 150 ||
        $unit === '' ||
        strlen($unit) > 50 ||
        strlen($emoji) > 10 ||
        $price === false ||
        $price <= 0 ||
        ($discountPrice !== null &&
            ($discountPrice === false ||
                $discountPrice <= 0 ||
                $discountPrice >= $price)) ||
        $stock === false ||
        $stock < 0
    ) {
        $error = 'Please enter valid product information.';
    } else {

        if ($productId > 0) {

            // Update existing product
            $q = $pdo->prepare("
                UPDATE products
                SET category_id = ?,
                    name = ?,
                    description = ?,
                    emoji = ?,
                    unit = ?,
                    price = ?,
                    discount_price = ?,
                    stock_quantity = ?
                WHERE id = ? AND shop_id = ?
            ");

            $q->execute([
                $categoryId,
                $name,
                $description ?: null,
                $emoji ?: '🛒',
                $unit,
                $price,
                $discountPrice,
                $stock,
                $productId,
                $shopId
            ]);

            $message = 'Product updated successfully!';
        } else {

            // Add new product
            $q = $pdo->prepare("
                INSERT INTO products (
                    shop_id,
                    category_id,
                    name,
                    description,
                    emoji,
                    unit,
                    price,
                    discount_price,
                    stock_quantity,
                    active
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
            ");

            $q->execute([
                $shopId,
                $categoryId,
                $name,
                $description ?: null,
                $emoji ?: '🛒',
                $unit,
                $price,
                $discountPrice,
                $stock
            ]);

            $message = 'Product added successfully!';
        }
    }
}

// Load product for editing
$editId = (int)($_GET['edit'] ?? 0);
$editProduct = null;

if ($editId > 0) {
    $q = $pdo->prepare("
        SELECT *
        FROM products
        WHERE id = ? AND shop_id = ?
    ");
    $q->execute([$editId, $shopId]);
    $editProduct = $q->fetch();

    if (!$editProduct) {
        $error = 'Product not found in your shop.';
        $editId = 0;
    }
}

// Fetch products belonging to this shop
$q = $pdo->prepare("
    SELECT p.*, c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    WHERE p.shop_id = ?
    ORDER BY p.id DESC
");
$q->execute([$shopId]);
$products = $q->fetchAll();

$title = 'Manage My Products';
include __DIR__ . '/../includes/header.php';
?>

<div class="section-head">
    <h2>Manage My Products</h2>
    <p class="muted"><?= e($shop['shop_name']) ?></p>
</div>

<?php if ($message): ?>
    <div class="notice"><?= e($message) ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="notice error"><?= e($error) ?></div>
<?php endif; ?>

<div class="card">

    <h3>
        <?= $editProduct ? 'Edit Product' : 'Add New Product' ?>
    </h3>

    <?php if (!$categories): ?>

        <p class="notice error">No active categories available.</p>

    <?php else: ?>

        <form method="post">

            <?= csrf_field() ?>

            <input type="hidden" name="product_id"
                value="<?= (int)($editProduct['id'] ?? 0) ?>">

            <label>Product Name</label>
            <input type="text" name="name" class="input"
                maxlength="150" required
                value="<?= e($editProduct['name'] ?? '') ?>">

            <label>Category</label>
            <select name="category_id" class="input" required>
                <?php foreach ($categories as $category): ?>
                    <option
                        value="<?= (int)$category['id'] ?>"
                        <?= (int)($editProduct['category_id'] ?? 0) === (int)$category['id'] ? 'selected' : '' ?>>
                        <?= e($category['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Description</label>
            <textarea name="description" class="input" rows="3"><?= e($editProduct['description'] ?? '') ?></textarea>

            <label>Emoji</label>
            <input type="text" name="emoji" class="input"
                maxlength="10"
                value="<?= e($editProduct['emoji'] ?? '🛒') ?>">

            <label>Unit</label>
            <input type="text" name="unit" class="input"
                maxlength="50" required
                value="<?= e($editProduct['unit'] ?? '') ?>">

            <label>Price (₹)</label>
            <input type="number" name="price" class="input"
                min="0.01" step="0.01" required
                value="<?= e($editProduct['price'] ?? '') ?>">

            <label>Discount Price (₹) — Optional</label>
            <input type="number" name="discount_price"
                class="input" min="0.01" step="0.01"
                value="<?= e($editProduct['discount_price'] ?? '') ?>">

            <label>Stock Quantity</label>
            <input type="number" name="stock_quantity"
                class="input" min="0" step="1"
                value="<?= e($editProduct['stock_quantity'] ?? '0') ?>"
                required>

            <button class="btn" type="submit"
                style="margin-top:15px">
                <?= $editProduct ? 'Save Changes' : 'Add Product' ?>
            </button>

            <?php if ($editProduct): ?>
                <a class="btn"
                    href="/shopkeeper/products.php"
                    style="display:inline-block;margin-top:10px">
                    Cancel
                </a>
            <?php endif; ?>

        </form>

    <?php endif; ?>

</div>

<div class="card">
    <h3>My Products: <?= count($products) ?></h3>
</div>

<?php foreach ($products as $p): ?>

    <div class="card order-card">

        <h3><?= e(($p['emoji'] ?? '🛒') . ' ' . $p['name']) ?></h3>

        <p>
            <b>Category:</b> <?= e($p['category_name'] ?? 'Unknown') ?><br>
            <b>Price:</b> <?= money((float)$p['price']) ?><br>
            <b>Discount:</b>
            <?= $p['discount_price'] !== null
                ? money((float)$p['discount_price'])
                : 'No discount' ?><br>
            <b>Unit:</b> <?= e($p['unit']) ?><br>
            <b>Stock:</b> <?= (int)$p['stock_quantity'] ?>
        </p>


        <a class="btn"
            href="/shopkeeper/products.php?edit=<?= (int)$p['id'] ?>">
            Edit Product
        </a>

        <p>
            <b>Status:</b>
            <?= $p['active'] ? 'ACTIVE' : 'INACTIVE' ?>
        </p>

        <form method="post" style="margin-top:12px">
            <?= csrf_field() ?>

            <input type="hidden" name="action" value="status">

            <input type="hidden" name="product_id"
                value="<?= (int)$p['id'] ?>">

            <select name="active" class="input" required>
                <option value="1" <?= $p['active'] ? 'selected' : '' ?>>
                    ACTIVE
                </option>

                <option value="0" <?= !$p['active'] ? 'selected' : '' ?>>
                    INACTIVE
                </option>
            </select>

            <button class="btn" type="submit" style="margin-top:10px">
                Update Status
            </button>
        </form>

    </div>

<?php endforeach; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>