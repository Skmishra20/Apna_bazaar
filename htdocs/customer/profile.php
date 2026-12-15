<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('CUSTOMER');

$pdo = db();
$userId = (int) user()['id'];

$msg = '';
$error = '';
$editAddress = null;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $action = $_POST['action'] ?? '';

    if ($action === 'save_address') {

        $addressId = (int)($_POST['address_id'] ?? 0);

        $name = trim($_POST['name'] ?? '');
        $mobile = trim($_POST['mobile'] ?? '');
        $village = trim($_POST['village'] ?? '');
        $addressLine = trim($_POST['address_line'] ?? '');
        $landmark = trim($_POST['landmark'] ?? '');
        $pincode = trim($_POST['pincode'] ?? '');

        if (
            $name === '' ||
            $mobile === '' ||
            $village === '' ||
            $addressLine === '' ||
            $pincode === ''
        ) {
            $error = 'Please fill in all required fields.';
        } elseif (!preg_match('/^[0-9+\-\s]{10,20}$/', $mobile)) {
            $error = 'Please enter a valid mobile number.';
        } elseif (!preg_match('/^[0-9]{6}$/', $pincode)) {
            $error = 'Please enter a valid 6-digit PIN code.';
        } else {

            if ($addressId > 0) {

                // Update only the customer's own address
                $q = $pdo->prepare("
                    UPDATE addresses
                    SET name = ?,
                        mobile = ?,
                        village = ?,
                        address_line = ?,
                        landmark = ?,
                        pincode = ?
                    WHERE id = ? AND user_id = ?
                ");

                $q->execute([
                    $name,
                    $mobile,
                    $village,
                    $addressLine,
                    $landmark ?: null,
                    $pincode,
                    $addressId,
                    $userId
                ]);

                if ($q->rowCount() > 0) {
                    $msg = 'Address updated successfully.';
                } else {
                    $check = $pdo->prepare("
                        SELECT id FROM addresses
                        WHERE id = ? AND user_id = ?
                    ");
                    $check->execute([$addressId, $userId]);

                    $msg = $check->fetch()
                        ? 'No changes were made.'
                        : 'Address not found.';
                }
            } else {

                // Add new address
                $q = $pdo->prepare("
                    INSERT INTO addresses
                    (
                        user_id,
                        name,
                        mobile,
                        village,
                        address_line,
                        landmark,
                        pincode
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");

                $q->execute([
                    $userId,
                    $name,
                    $mobile,
                    $village,
                    $addressLine,
                    $landmark ?: null,
                    $pincode
                ]);

                $msg = 'Address added successfully.';
            }
        }
    } elseif ($action === 'delete_address') {

        $addressId = (int)($_POST['address_id'] ?? 0);

        // Check whether an order uses this address
        $check = $pdo->prepare("
            SELECT id
            FROM orders
            WHERE address_id = ? AND user_id = ?
            LIMIT 1
        ");

        $check->execute([$addressId, $userId]);

        if ($check->fetch()) {

            $error = 'This address is linked to an order and cannot be deleted.';
        } else {

            $delete = $pdo->prepare("
                DELETE FROM addresses
                WHERE id = ? AND user_id = ?
            ");

            $delete->execute([$addressId, $userId]);

            $msg = $delete->rowCount() > 0
                ? 'Address deleted successfully.'
                : 'Address not found.';
        }
    }
}

// Load address for editing
$editId = (int)($_GET['edit'] ?? 0);

if ($editId > 0) {

    $q = $pdo->prepare("
        SELECT *
        FROM addresses
        WHERE id = ? AND user_id = ?
    ");

    $q->execute([$editId, $userId]);
    $editAddress = $q->fetch();

    if (!$editAddress) {
        $error = 'Address not found.';
    }
}

// Fetch all saved addresses
$q = $pdo->prepare("
    SELECT *
    FROM addresses
    WHERE user_id = ?
    ORDER BY id DESC
");

$q->execute([$userId]);
$addresses = $q->fetchAll();

$title = 'My Profile';
include __DIR__ . '/../includes/header.php';
?>

<div class="form-card">

    <h2>My Profile</h2>

    <div class="card" style="margin-bottom:20px">
        <h3><?= e(user()['name']) ?></h3>
        <p class="muted"><?= e(user()['email']) ?></p>
    </div>

    <?php if ($msg): ?>
        <div class="notice success">
            <?= e($msg) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="notice error">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <h3>
        <?= $editAddress ? 'Edit Address' : 'Add New Address' ?>
    </h3>

    <form method="post">

        <?= csrf_field() ?>

        <input type="hidden" name="action" value="save_address">

        <input
            type="hidden"
            name="address_id"
            value="<?= e((string)($editAddress['id'] ?? 0)) ?>">

        <?php
        $fields = [
            ['name', 'Full Name', 120],
            ['mobile', 'Mobile Number', 20],
            ['village', 'Village / Locality', 120],
            ['address_line', 'House / Address', 255],
            ['landmark', 'Landmark (Optional)', 150],
            ['pincode', 'PIN Code', 6]
        ];
        ?>

        <?php foreach ($fields as $field): ?>

            <div class="form-group">

                <label for="<?= e($field[0]) ?>">
                    <?= e($field[1]) ?>
                </label>

                <input
                    class="input"
                    type="text"
                    id="<?= e($field[0]) ?>"
                    name="<?= e($field[0]) ?>"
                    maxlength="<?= e((string)$field[2]) ?>"
                    value="<?= e($editAddress[$field[0]] ?? '') ?>"
                    <?= $field[0] === 'pincode' ? 'inputmode="numeric"' : '' ?>
                    <?= $field[0] === 'mobile' ? 'inputmode="tel"' : '' ?>
                    <?= $field[0] !== 'landmark' ? 'required' : '' ?>>

            </div>

        <?php endforeach; ?>

        <button class="btn" type="submit">
            <?= $editAddress ? 'Update Address' : 'Save Address' ?>
        </button>

        <?php if ($editAddress): ?>

            <a
                class="btn btn-secondary"
                href="/customer/profile.php">
                Cancel
            </a>

        <?php endif; ?>

    </form>

</div>

<div class="container" style="padding-top:0">

    <h3>My Saved Addresses</h3>

    <?php if (!$addresses): ?>

        <div class="notice">
            You haven't saved any delivery addresses yet.
        </div>

    <?php else: ?>

        <?php foreach ($addresses as $address): ?>

            <div class="card" style="margin:12px 0">

                <h3><?= e($address['name']) ?></h3>

                <p>
                    <?= e($address['mobile']) ?>
                </p>

                <p class="muted">
                    <?= e($address['address_line']) ?>,
                    <?= e($address['village']) ?>,
                    <?= e($address['landmark'] ?? '') ?>,
                    <?= e($address['pincode']) ?>
                </p>

                <div style="display:flex;gap:10px;flex-wrap:wrap">

                    <a
                        class="btn"
                        href="/customer/profile.php?edit=<?= (int)$address['id'] ?>">
                        Edit
                    </a>

                    <form
                        method="post"
                        onsubmit="return confirm('Are you sure you want to delete this address?');">

                        <?= csrf_field() ?>

                        <input
                            type="hidden"
                            name="action"
                            value="delete_address">

                        <input
                            type="hidden"
                            name="address_id"
                            value="<?= (int)$address['id'] ?>">

                        <button
                            type="submit"
                            class="btn btn-danger">
                            Delete
                        </button>

                    </form>

                </div>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>