<?php
session_start();
require_once 'config.php';
require_once 'vendor/autoload.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit();
}

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);
$scheduleId = $data['scheduleId'] ?? null;
$amount = $data['amount'] ?? 0;

if (!$scheduleId || !$amount) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request data']);
    exit();
}

try {
    // Initialize Stripe
    \Stripe\Stripe::setApiKey('your_secret_key');

    // Create payment intent
    $paymentIntent = \Stripe\PaymentIntent::create([
        'amount' => $amount * 100, // Convert to cents
        'currency' => 'inr',
        'metadata' => [
            'schedule_id' => $scheduleId,
            'user_id' => $_SESSION['user_id']
        ]
    ]);

    // Create booking record
    $stmt = $pdo->prepare("
        INSERT INTO bookings (user_id, schedule_id, amount, status, payment_intent_id)
        VALUES (?, ?, ?, 'pending', ?)
    ");
    $stmt->execute([
        $_SESSION['user_id'],
        $scheduleId,
        $amount,
        $paymentIntent->id
    ]);

    echo json_encode([
        'success' => true,
        'clientSecret' => $paymentIntent->client_secret
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Payment processing failed: ' . $e->getMessage()
    ]);
} 