<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('CUSTOMER');

$pdo = db();
$userId = (int) user()['id'];
$orderId = (int) ($_GET['id'] ?? 0);

if ($orderId < 1) {
    http_response_code(404);
    exit('Invalid order.');
}

// Fetch order and its saved delivery address snapshot.
$q = $pdo->prepare("
    SELECT o.*
    FROM orders o
    WHERE o.id = ? AND o.user_id = ?
    LIMIT 1
");
$q->execute([$orderId, $userId]);
$order = $q->fetch();

if (!$order) {
    http_response_code(404);
    exit('Order not found.');
}

// Fetch ordered products.
$q = $pdo->prepare("
    SELECT product_name, unit, quantity, purchase_price
    FROM order_items
    WHERE order_id = ?
");
$q->execute([$orderId]);
$items = $q->fetchAll();

// Fetch order status history.
$q = $pdo->prepare("
    SELECT status, created_at
    FROM order_status_history
    WHERE order_id = ?
    ORDER BY id ASC
");
$q->execute([$orderId]);
$history = $q->fetchAll();

// All possible tracking stages.
$trackingSteps = [
    'PLACED' => 'Order Placed',
    'SHOP_ACCEPTED' => 'Order Confirmed',
    'PREPARING' => 'Preparing Order',
    'READY_FOR_PICKUP' => 'Ready for Pickup',
    'DELIVERY_ASSIGNED' => 'Delivery Partner Assigned',
    'PICKED_UP' => 'Picked Up',
    'OUT_FOR_DELIVERY' => 'Out for Delivery',
    'DELIVERED' => 'Delivered'
];

// Find completed stages from actual history.
$completedStatuses = array_column($history, 'status');

// Use snapshot for new orders.
// Fall back to addresses table for older orders.
if (!empty($order['delivery_name'])) {

    $deliveryAddress = [
        'name' => $order['delivery_name'],
        'mobile' => $order['delivery_mobile'],
        'village' => $order['delivery_village'],
        'address_line' => $order['delivery_address_line'],
        'landmark' => $order['delivery_landmark'],
        'pincode' => $order['delivery_pincode']
    ];
} else {

    $addressQuery = $pdo->prepare("
        SELECT name, mobile, village,
               address_line, landmark, pincode
        FROM addresses
        WHERE id = ?
        LIMIT 1
    ");

    $addressQuery->execute([$order['address_id']]);
    $deliveryAddress = $addressQuery->fetch();

    if (!$deliveryAddress) {
        $deliveryAddress = [
            'name' => 'Address unavailable',
            'mobile' => '',
            'village' => '',
            'address_line' => '',
            'landmark' => '',
            'pincode' => ''
        ];
    }
}

$title = 'Order Details';
include __DIR__ . '/../includes/header.php';
?>

<div class="container">

    <h2>Order Details</h2>

    <div class="card order-card">
        <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap">
            <b><?= e($order['order_number']) ?></b>
            <span class="badge">
                <?= e(order_status_label($order['status'])) ?>
            </span>
        </div>

        <p class="muted">
            Payment: <?= e($order['payment_method']) ?>
        </p>
    </div>

    <h3>Track Your Order</h3>

    <div class="card" style="margin-bottom:20px">

        <?php foreach ($trackingSteps as $status => $label): ?>

            <?php
            $isCompleted = in_array(
                $status,
                $completedStatuses,
                true
            );

            $stepTime = '';

            foreach ($history as $record) {
                if ($record['status'] === $status) {
                    $stepTime = date(
                        'd M Y, h:i A',
                        strtotime($record['created_at'])
                    );
                }
            }
            ?>

            <div style="
                display:flex;
                gap:14px;
                position:relative;
                padding-bottom:22px;
            ">

                <div style="
                    width:25px;
                    height:25px;
                    min-width:25px;
                    border-radius:50%;
                    background:<?= $isCompleted ? '#16a34a' : '#e5e7eb' ?>;
                    color:white;
                    display:flex;
                    align-items:center;
                    justify-content:center;
                    font-weight:bold;
                    z-index:1;
                ">
                    <?= $isCompleted ? '✓' : '•' ?>
                </div>

                <div>
                    <b style="color:<?= $isCompleted ? '#15803d' : '#777' ?>">
                        <?= e($label) ?>
                    </b>

                    <?php if ($isCompleted && $stepTime): ?>
                        <p class="muted" style="margin:4px 0 0">
                            <?= e($stepTime) ?>
                        </p>
                    <?php else: ?>
                        <p class="muted" style="margin:4px 0 0">
                            Pending
                        </p>
                    <?php endif; ?>
                </div>

            </div>

        <?php endforeach; ?>

    </div>

    <h3>Ordered Products</h3>

    <?php foreach ($items as $item): ?>
        <div class="card" style="margin-bottom:12px">
            <div style="display:flex;justify-content:space-between;gap:12px">
                <div>
                    <b><?= e($item['product_name']) ?></b>
                    <p class="muted">
                        <?= (int)$item['quantity'] ?>
                        × <?= e($item['unit']) ?>
                    </p>
                </div>

                <b>
                    <?= money(
                        (float)$item['purchase_price'] *
                            (int)$item['quantity']
                    ) ?>
                </b>
            </div>
        </div>
    <?php endforeach; ?>

    <h3>Price Summary</h3>

    <div class="card">
        <p>
            Subtotal:
            <b><?= money((float)$order['subtotal']) ?></b>
        </p>

        <p>
            Delivery Charge:
            <b><?= money((float)$order['delivery_charge']) ?></b>
        </p>

        <hr>

        <h3>Total: <?= money((float)$order['total']) ?></h3>
    </div>

    <h3>Delivery Address</h3>

    <div class="card">
        <b><?= e($deliveryAddress['name']) ?></b>

        <p><?= e($deliveryAddress['mobile']) ?></p>

        <p>
            <?= e($deliveryAddress['address_line']) ?>,
            <?= e($deliveryAddress['village']) ?>
        </p>

        <?php if (!empty($deliveryAddress['landmark'])): ?>
            <p>
                Landmark:
                <?= e($deliveryAddress['landmark']) ?>
            </p>
        <?php endif; ?>

        <p>
            Pincode:
            <?= e($deliveryAddress['pincode']) ?>
        </p>
    </div>

    <p>
        <a class="btn"
            href="/customer/orders.php">
            Back to My Orders
        </a>
    </p>

</div>

<script>
    (function() {
        let refreshTimer;

        function scheduleRefresh() {
            clearTimeout(refreshTimer);

            if (!document.hidden) {
                refreshTimer = setTimeout(function() {
                    window.location.reload();
                }, 15000);
            }
        }

        document.addEventListener(
            'visibilitychange',
            scheduleRefresh
        );

        scheduleRefresh();
    })();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>