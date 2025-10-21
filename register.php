<?php
session_start();
require_once 'config.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Log the start of registration process
error_log("Registration process started");

// Check if the request is POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Log POST data
    error_log("POST data received: " . print_r($_POST, true));

    // Get form data with null coalescing operator
    $fullName = $_POST['fullName'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirmPassword'] ?? '';

    // Validate required fields
    if (empty($fullName) || empty($email) || empty($phone) || empty($password)) {
        error_log("Missing required fields");
        header("Location: register.html?error=missing_fields");
        exit();
    }

    error_log("Registration attempt for email: " . $email);

    // Validate password match
    if ($password !== $confirmPassword) {
        error_log("Password mismatch");
        header("Location: register.html?error=password_mismatch");
        exit();
    }

    // Check if email already exists
    try {
        // First check if the database connection is working
        if (!$pdo) {
            error_log("Database connection failed");
            throw new Exception("Database connection failed");
        }

        // Check if email exists
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetchColumn() > 0) {
            error_log("Email already exists: " . $email);
            header("Location: register.html?error=email_exists");
            exit();
        }

        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Insert new user
        $stmt = $pdo->prepare("INSERT INTO users (full_name, email, phone_number, password) VALUES (?, ?, ?, ?)");
        $result = $stmt->execute([$fullName, $email, $phone, $hashedPassword]);

        if ($result) {
            error_log("User registered successfully. ID: " . $pdo->lastInsertId());

            // Set session variables
            $_SESSION['user_id'] = $pdo->lastInsertId();
            $_SESSION['user_email'] = $email;
            $_SESSION['user_name'] = $fullName;

            header("Location: index.php");
            exit();
        } else {
            error_log("Failed to insert user into database");
            header("Location: register.html?error=server_error");
            exit();
        }
    } catch(PDOException $e) {
        error_log("Registration error: " . $e->getMessage());
        header("Location: register.html?error=server_error");
        exit();
    } catch(Exception $e) {
        error_log("General error: " . $e->getMessage());
        header("Location: register.html?error=server_error");
        exit();
    }
} else {
    error_log("Register.php accessed without POST data");
    header("Location: register.html");
    exit();
}
?> 