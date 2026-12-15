<?php

require_once __DIR__ . '/../../includes/auth.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

verify_csrf();

$pdo = db();

$orderId = (int)($_POST['order_id'] ?? 0);
$toStatus = $_POST['to_status'] ?? '';
$userId = (int)user()['id'];
$role = user()['role'];

if ($orderId < 1) {
    http_response_code(400);
    exit('Invalid order ID');
}

try {

    $pdo->beginTransaction();

    if ($role === 'SHOPKEEPER') {

        $q = $pdo->prepare("
            SELECT o.id, o.status, o.user_id, o.order_number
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

        $allowed = [
            'PLACED' => 'SHOP_ACCEPTED',
            'SHOP_ACCEPTED' => 'PREPARING',
            'PREPARING' => 'READY_FOR_PICKUP'
        ];

        $returnUrl = '/shopkeeper/dashboard.php';
    } elseif ($role === 'DELIVERY_PARTNER') {

        $q = $pdo->prepare("
            SELECT o.id, o.status, o.user_id, o.order_number
            FROM orders o
            WHERE o.id = ?
              AND o.delivery_partner_id = ?
            FOR UPDATE
        ");

        $q->execute([$orderId, $userId]);
        $order = $q->fetch();

        $allowed = [
            'DELIVERY_ASSIGNED' => 'PICKED_UP',
            'PICKED_UP' => 'OUT_FOR_DELIVERY',
            'OUT_FOR_DELIVERY' => 'DELIVERED'
        ];

        $returnUrl = '/delivery/dashboard.php';
    } else {
        throw new Exception('You are not authorized to update orders.');
    }

    if (!$order) {
        throw new Exception('Order not found or not assigned to your account.');
    }

    if (
        !isset($allowed[$order['status']]) ||
        $allowed[$order['status']] !== $toStatus
    ) {
        throw new Exception('Invalid status transition.');
    }

    // Update order status and history.
    add_status($pdo, $orderId, $toStatus, $userId);

    // Create customer notification.
    $notificationMessages = [
        'SHOP_ACCEPTED' => [
            'title' => 'Order Confirmed',
            'message' => 'Your order ' . $order['order_number'] . ' has been confirmed by the shop.'
        ],
        'PREPARING' => [
            'title' => 'Order Being Prepared',
            'message' => 'Your order ' . $order['order_number'] . ' is being prepared.'
        ],
        'READY_FOR_PICKUP' => [
            'title' => 'Order Ready',
            'message' => 'Your order ' . $order['order_number'] . ' is ready for pickup.'
        ],
        'PICKED_UP' => [
            'title' => 'Order Picked Up',
            'message' => 'Your order ' . $order['order_number'] . ' has been picked up by the delivery partner.'
        ],
        'OUT_FOR_DELIVERY' => [
            'title' => 'Out for Delivery',
            'message' => 'Your order ' . $order['order_number'] . ' is on its way.'
        ],
        'DELIVERED' => [
            'title' => 'Order Delivered',
            'message' => 'Your order ' . $order['order_number'] . ' has been delivered successfully.'
        ]
    ];

    if (isset($notificationMessages[$toStatus])) {

        $notification = $notificationMessages[$toStatus];

        $q = $pdo->prepare("
            INSERT INTO notifications
                (user_id, order_id, title, message)
            VALUES (?, ?, ?, ?)
        ");

        $q->execute([
            (int)$order['user_id'],
            $orderId,
            $notification['title'],
            $notification['message']
        ]);
    }

    // Make delivery partner available again after delivery.
    if ($role === 'DELIVERY_PARTNER' && $toStatus === 'DELIVERED') {

        $q = $pdo->prepare("
            UPDATE delivery_partners
            SET availability = 'AVAILABLE'
            WHERE id = ?
        ");

        $q->execute([$userId]);
    }

    $pdo->commit();

    redirect($returnUrl);
} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(400);
    exit('Status update failed: ' . e($e->getMessage()));
}
