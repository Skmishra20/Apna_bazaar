<?php
require_once __DIR__.'/../../includes/auth.php';

require_role('SHOPKEEPER');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

verify_csrf();

$pdo = db();
$userId = (int)user()['id'];
$orderId = (int)($_POST['order_id'] ?? 0);
$partnerId = (int)($_POST['delivery_partner_id'] ?? 0);

if ($orderId < 1 || $partnerId < 1) {
    exit('Invalid order or delivery partner.');
}

try {
    $pdo->beginTransaction();

    // Verify that this order belongs to the shopkeeper's shop.
    $q = $pdo->prepare("
        SELECT o.id, o.status, o.delivery_partner_id
        FROM orders o
        WHERE o.id = ?
          AND EXISTS (
              SELECT 1
              FROM order_items oi
              JOIN products p ON p.id = oi.product_id
              JOIN shops s ON s.id = p.shop_id
              WHERE oi.order_id = o.id
                AND s.owner_id = ?
          )
        FOR UPDATE
    ");
    $q->execute([$orderId, $userId]);
    $order = $q->fetch();

    if (!$order) {
        throw new Exception('Order not found or not owned by your shop.');
    }

    if ($order['status'] !== 'READY_FOR_PICKUP' ||
        $order['delivery_partner_id'] !== null) {
        throw new Exception('This order is not available for assignment.');
    }

    // Verify delivery partner and lock their profile.
    $q = $pdo->prepare("
        SELECT dp.id, dp.availability
        FROM delivery_partners dp
        JOIN users u ON u.id = dp.id
        WHERE dp.id = ?
          AND u.role = 'DELIVERY_PARTNER'
          AND u.status = 'ACTIVE'
        FOR UPDATE
    ");
    $q->execute([$partnerId]);
    $partner = $q->fetch();

    if (!$partner || $partner['availability'] !== 'AVAILABLE') {
        throw new Exception('Delivery partner is unavailable.');
    }

    // Assign the order and update its status.
    $q = $pdo->prepare("
        UPDATE orders
        SET delivery_partner_id = ?,
            status = 'DELIVERY_ASSIGNED',
            updated_at = CURRENT_TIMESTAMP
        WHERE id = ?
    ");
    $q->execute([$partnerId, $orderId]);

    // Mark the delivery partner busy.
    $q = $pdo->prepare("
        UPDATE delivery_partners
        SET availability = 'BUSY'
        WHERE id = ?
    ");
    $q->execute([$partnerId]);

    // Record order status history.
    add_status($pdo, $orderId, 'DELIVERY_ASSIGNED', $userId);

    $pdo->commit();

    redirect('/shopkeeper/dashboard.php');

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(400);
    exit('Assignment failed: ' . e($e->getMessage()));
}
