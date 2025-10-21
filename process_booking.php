<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $from = $_POST['from'] ?? '';
    $to = $_POST['to'] ?? '';
    $date = $_POST['date'] ?? '';
    $passengers = (int)($_POST['passengers'] ?? 1);

    try {
        // Get available buses for the selected route and date
        $stmt = $pdo->prepare("
            SELECT s.*, b.bus_name, b.bus_number, r.from_location, r.to_location 
            FROM schedules s 
            JOIN buses b ON s.bus_id = b.bus_id 
            JOIN routes r ON s.route_id = r.route_id 
            WHERE r.from_location = ? 
            AND r.to_location = ? 
            AND s.journey_date = ? 
            AND s.available_seats >= ?
            ORDER BY s.departure_time
        ");
        $stmt->execute([$from, $to, $date, $passengers]);
        $buses = $stmt->fetchAll();

        // Store search results in session for display
        $_SESSION['search_results'] = $buses;
        $_SESSION['search_params'] = [
            'from' => $from,
            'to' => $to,
            'date' => $date,
            'passengers' => $passengers
        ];

        header("Location: index.php#bus-results");
        exit();

    } catch(PDOException $e) {
        $_SESSION['error'] = "Error searching for buses. Please try again.";
        header("Location: index.php");
        exit();
    }
} else {
    header("Location: index.php");
    exit();
} 