<?php
session_start();
require_once 'config.php';

header("Content-Type: application/json");

// Allow only POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents("php://input"), true);

if (!isset($input['order_id'], $input['reference'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing parameters']);
    exit;
}

$orderId = (int)$input['order_id'];
$reference = $input['reference'];

// VERIFY PAYMENT WITH PAYSTACK
$secretKey = "sk_test_11e67348332cdd39b26c2d7a77b3b4c3517325d5";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "https://api.paystack.co/transaction/verify/" . $reference);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: Bearer $secretKey"
]);

$response = curl_exec($ch);
curl_close($ch);

if (!$response) {
    echo json_encode(['error' => 'Unable to verify payment']);
    exit;
}

$result = json_decode($response, true);

if ($result['status'] && $result['data']['status'] === 'success') {
    $method = $result['data']['channel'];
    $status = 'Paid';
    $amount = $result['data']['amount'] / 100; // back to Naira
    $reference = $result['data']['reference'];

    // Save into payments table
    $stmt = $conn->prepare("INSERT INTO payments (order_id, payment_method, payment_status, amount, reference) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issds", $orderId, $method, $status, $amount, $reference);
    $success = $stmt->execute();

    if ($success) {
        $conn->query("UPDATE orders SET order_status='Paid' WHERE order_id=$orderId");
        echo json_encode(['success' => true]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to save payment']);
    }
} else {
    echo json_encode(['error' => 'Payment verification failed']);
}
