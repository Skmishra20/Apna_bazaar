<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('ADMIN');

$pdo = db();
$message = '';
$error = '';

// Fetch active shops and categories
$shops = $pdo->query("
    SELECT id, shop_name
    FROM shops
    WHERE status = 'ACTIVE'
    ORDER BY shop_name
")->fetchAll();

$categories = $pdo->query("
    SELECT id, name
    FROM categories
    WHERE active = 1
    ORDER BY name
")->fetchAll();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = $_POST['action'] ?? '';

    // Add or edit product
    if ($action === 'save') {
        $productId = (int)($_POST['product_id'] ?? 0);
        $shopId = (int)($_POST['shop_id'] ?? 0);
        $categoryId = (int)($_POST['category_id'] ?? 0);

        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $image = trim($_POST['image'] ?? '');
        $emoji = trim($_POST['emoji'] ?? '🛒');
        $unit = trim($_POST['unit'] ?? '');

        $priceInput = $_POST['price'] ?? '';
        $discountInput = trim($_POST['discount_price'] ?? '');
        $stockInput = $_POST['stock_quantity'] ?? '';

        $price = filter_var($priceInput, FILTER_VALIDATE_FLOAT);
        $discountPrice = $discountInput === ''
            ? null
            : filter_var($discountInput, FILTER_VALIDATE_FLOAT);

        $stock = filter_var($stockInput, FILTER_VALIDATE_INT);

        $validShop = false;
        foreach ($shops as $shop) {
            if ((int)$shop['id'] === $shopId) {
                $validShop = true;
                break;
            }
        }

        $validCategory = false;
        foreach ($categories as $category) {
            if ((int)$category['id'] === $categoryId) {
                $validCategory = true;
                break;
            }
        }

        if (
            !$validShop ||
            !$validCategory ||
            $name === '' ||
            strlen($name) > 150 ||
            $unit === '' ||
            strlen($unit) > 50 ||
            strlen($image) > 255 ||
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
            $error = 'Please enter valid product information. Discount must be lower than the original price.';
        } else {
            if ($productId > 0) {
                $q = $pdo->prepare("
                    UPDATE products
                    SET shop_id = ?,
                        category_id = ?,
                        name = ?,
                        description = ?,
                        image = ?,
                        emoji = ?,
                        unit = ?,
                        price = ?,
                        discount_price = ?,
                        stock_quantity = ?
                    WHERE id = ?
                ");

                $q->execute([
                    $shopId,
                    $categoryId,
                    $name,
                    $description ?: null,
                    $image ?: null,
                    $emoji ?: '🛒',
                    $unit,
                    $price,
                    $discountPrice,
                    $stock,
                    $productId
                ]);

                $message = 'Product updated successfully.';
            } else {
                $q = $pdo->prepare("
                    INSERT INTO products (
                        shop_id,
                        category_id,
                        name,
                        description,
                        image,
                        emoji,
                        unit,
                        price,
                        discount_price,
                        stock_quantity,
                        active
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
                ");

                $q->execute([
                    $shopId,
                    $categoryId,
                    $name,
                    $description ?: null,
                    $image ?: null,
                    $emoji ?: '🛒',
                    $unit,
                    $price,
                    $discountPrice,
                    $stock
                ]);

                $message = 'Product added successfully.';
            }
        }
    }

    // Update product active status
    if ($action === 'status') {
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
                WHERE id = ?
            ");
            $q->execute([(int)$active, $productId]);

            $message = 'Product status updated.';
        }
    }
}

// Fetch product for editing
$editId = (int)($_GET['edit'] ?? 0);
$editProduct = null;

if ($editId > 0) {
    $q = $pdo->prepare("
        SELECT *
        FROM products
        WHERE id = ?
    ");
    $q->execute([$editId]);
    $editProduct = $q->fetch();

    if (!$editProduct) {
        $error = 'Product not found.';
        $editId = 0;
    }
}

// Fetch all products
$q = $pdo->query("
    SELECT
        p.*,
        c.name AS category_name,
        s.shop_name
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    LEFT JOIN shops s ON s.id = p.shop_id
    ORDER BY p.id DESC
");

$products = $q->fetchAll();

$title = 'Manage Products';
include __DIR__ . '/../includes/header.php';
?>

<div class="section-head">
    <h2>Product Management</h2>
    <p class="muted">Add, edit and manage grocery products.</p>
</div>

<?php if ($message): ?>
    <div class="notice"><?= e($message) ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="notice error"><?= e($error) ?></div>
<?php endif; ?>

<!-- Add/Edit Product Form -->
<div class="card">

    <h3>
        <?= $editProduct ? 'Edit Product' : 'Add New Product' ?>
    </h3>

    <?php if (!$shops || !$categories): ?>
        <p class="notice error">
            An active shop and at least one active category are required.
        </p>
    <?php else: ?>

    <form method="post">
        <?= csrf_field() ?>

        <input type="hidden" name="action" value="save">

        <input
            type="hidden"
            name="product_id"
            value="<?= (int)($editProduct['id'] ?? 0) ?>"
        >

        <label>Product Name</label>
        <input
            type="text"
            name="name"
            class="input"
            maxlength="150"
            placeholder="Example: Fresh Milk"
            value="<?= e($editProduct['name'] ?? '') ?>"
            required
        >

        <label>Shop</label>
        <select name="shop_id" class="input" required>
            <?php foreach ($shops as $shop): ?>
                <option
                    value="<?= (int)$shop['id'] ?>"
                    <?= (int)($editProduct['shop_id'] ?? 0) === (int)$shop['id'] ? 'selected' : '' ?>
                >
                    <?= e($shop['shop_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Category</label>
        <select name="category_id" class="input" required>
            <?php foreach ($categories as $category): ?>
                <option
                    value="<?= (int)$category['id'] ?>"
                    <?= (int)($editProduct['category_id'] ?? 0) === (int)$category['id'] ? 'selected' : '' ?>
                >
                    <?= e($category['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Description</label>
        <textarea
            name="description"
            class="input"
            rows="3"
            placeholder="Product description"
        ><?= e($editProduct['description'] ?? '') ?></textarea>

        <label>Image Path (optional)</label>
        <input
            type="text"
            name="image"
            class="input"
            maxlength="255"
            placeholder="Example: assets/images/milk.jpg"
            value="<?= e($editProduct['image'] ?? '') ?>"
        >

        <label>Emoji</label>
        <input
            type="text"
            name="emoji"
            class="input"
            maxlength="10"
            placeholder="🥛"
            value="<?= e($editProduct['emoji'] ?? '🛒') ?>"
        >

        <label>Unit</label>
        <input
            type="text"
            name="unit"
            class="input"
            maxlength="50"
            placeholder="Example: 500 ml, 1 kg, 1 packet"
            value="<?= e($editProduct['unit'] ?? '') ?>"
            required
        >

        <label>Price (₹)</label>
        <input
            type="number"
            name="price"
            class="input"
            min="0.01"
            step="0.01"
            placeholder="100"
            value="<?= e($editProduct['price'] ?? '') ?>"
            required
        >

        <label>Discount Price (₹) — optional</label>
        <input
            type="number"
            name="discount_price"
            class="input"
            min="0.01"
            step="0.01"
            placeholder="90"
            value="<?= e($editProduct['discount_price'] ?? '') ?>"
        >

        <label>Stock Quantity</label>
        <input
            type="number"
            name="stock_quantity"
            class="input"
            min="0"
            step="1"
            placeholder="50"
            value="<?= e($editProduct['stock_quantity'] ?? '0') ?>"
            required
        >

        <button class="btn" type="submit" style="margin-top:15px">
            <?= $editProduct ? 'Save Changes' : 'Add Product' ?>
        </button>

        <?php if ($editProduct): ?>
            <a
                href="/admin/products.php"
                class="btn"
                style="display:inline-block;margin-top:10px"
            >
                Cancel Edit
            </a>
        <?php endif; ?>

    </form>

    <?php endif; ?>

</div>

<!-- Product List -->
<div class="card">
    <h3>Total Products: <?= count($products) ?></h3>
</div>

<?php foreach ($products as $p): ?>

    <div class="card order-card">

        <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">

            <div>
                <h3>
                    <?= e(($p['emoji'] ?? '🛒') . ' ' . $p['name']) ?>
                </h3>

                <p class="muted">
                    Product ID: <?= (int)$p['id'] ?>
                </p>
            </div>

            <span class="badge">
                <?= $p['active'] ? 'ACTIVE' : 'INACTIVE' ?>
            </span>

        </div>

        <p>
            <b>Shop:</b> <?= e($p['shop_name'] ?? 'Unknown') ?><br>
            <b>Category:</b> <?= e($p['category_name'] ?? 'Uncategorized') ?><br>
            <b>Price:</b> <?= money((float)$p['price']) ?><br>
            <b>Discount:</b>
            <?= $p['discount_price'] !== null
                ? money((float)$p['discount_price'])
                : 'No discount' ?><br>
            <b>Unit:</b> <?= e($p['unit']) ?><br>
            <b>Stock:</b> <?= (int)$p['stock_quantity'] ?>
        </p>

        <a
            href="/admin/products.php?edit=<?= (int)$p['id'] ?>"
            class="btn"
            style="display:inline-block;text-decoration:none"
        >
            Edit Product
        </a>

        <form method="post" style="margin-top:12px">
            <?= csrf_field() ?>

            <input type="hidden" name="action" value="status">

            <input
                type="hidden"
                name="product_id"
                value="<?= (int)$p['id'] ?>"
            >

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

<?php if (!$products): ?>
    <div class="empty">No products found.</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
