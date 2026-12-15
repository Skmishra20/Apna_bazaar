<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('ADMIN');

$pdo = db();
$message = '';
$error = '';

// Add or update category
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');

        if ($name === '' || strlen($name) > 100) {
            $error = 'Enter a category name (maximum 100 characters).';
        } else {
            try {
                $q = $pdo->prepare("
                    INSERT INTO categories (name, active)
                    VALUES (?, 1)
                ");
                $q->execute([$name]);

                $message = 'Category added successfully.';
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $error = 'This category already exists.';
                } else {
                    throw $e;
                }
            }
        }
    }

    if ($action === 'update') {
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');

        if ($categoryId < 1 || $name === '' || strlen($name) > 100) {
            $error = 'Invalid category information.';
        } else {
            try {
                $q = $pdo->prepare("
                    UPDATE categories
                    SET name = ?
                    WHERE id = ?
                ");
                $q->execute([$name, $categoryId]);

                $message = $q->rowCount() > 0
                    ? 'Category updated successfully.'
                    : 'Category name is unchanged or category not found.';
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $error = 'Another category already uses this name.';
                } else {
                    throw $e;
                }
            }
        }
    }

    if ($action === 'status') {
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $active = $_POST['active'] ?? '';

        if ($categoryId < 1 || !in_array($active, ['0', '1'], true)) {
            $error = 'Invalid category status.';
        } else {
            $q = $pdo->prepare("
                UPDATE categories
                SET active = ?
                WHERE id = ?
            ");
            $q->execute([(int)$active, $categoryId]);

            $message = 'Category status updated.';
        }
    }
}

// Fetch categories
$q = $pdo->query("
    SELECT id, name, active
    FROM categories
    ORDER BY id DESC
");

$categories = $q->fetchAll();

$title = 'Manage Categories';
include __DIR__ . '/../includes/header.php';
?>

<div class="section-head">
    <h2>Manage Categories</h2>
    <p class="muted">Add and manage grocery categories.</p>
</div>

<?php if ($message): ?>
    <div class="notice"><?= e($message) ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="notice error"><?= e($error) ?></div>
<?php endif; ?>

<div class="card">
    <h3>Add New Category</h3>

    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">

        <label>Category Name</label>
        <input
            type="text"
            name="name"
            class="input"
            maxlength="100"
            placeholder="Example: Fruits"
            required
        >

        <button class="btn" type="submit" style="margin-top:10px">
            Add Category
        </button>
    </form>
</div>

<div class="card">
    <h3>Total Categories: <?= count($categories) ?></h3>
</div>

<?php foreach ($categories as $category): ?>
    <div class="card order-card">

        <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
            <div>
                <h3><?= e($category['name']) ?></h3>
                <p class="muted">Category ID: <?= (int)$category['id'] ?></p>
            </div>

            <span class="badge">
                <?= $category['active'] ? 'ACTIVE' : 'INACTIVE' ?>
            </span>
        </div>

        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update">
            <input
                type="hidden"
                name="category_id"
                value="<?= (int)$category['id'] ?>"
            >

            <label>Edit Category Name</label>
            <input
                type="text"
                name="name"
                class="input"
                maxlength="100"
                value="<?= e($category['name']) ?>"
                required
            >

            <button class="btn" type="submit" style="margin-top:10px">
                Update Name
            </button>
        </form>

        <hr>

        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="status">
            <input
                type="hidden"
                name="category_id"
                value="<?= (int)$category['id'] ?>"
            >

            <select name="active" class="input" required>
                <option value="1" <?= $category['active'] ? 'selected' : '' ?>>
                    ACTIVE
                </option>
                <option value="0" <?= !$category['active'] ? 'selected' : '' ?>>
                    INACTIVE
                </option>
            </select>

            <button class="btn" type="submit" style="margin-top:10px">
                Update Status
            </button>
        </form>

    </div>
<?php endforeach; ?>

<?php if (!$categories): ?>
    <div class="empty">No categories found. Add your first category above.</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
