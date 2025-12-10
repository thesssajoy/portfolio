<?php
session_start();

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "portfolio";

try {
    // Create database connection
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Validate form data
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        // Get and sanitize input
        $name = trim($_POST["name"] ?? "");
        $thought = trim($_POST["thought"] ?? "");

        // Validate inputs
        if (empty($name) || empty($thought)) {
            throw new Exception("Please fill in all fields");
        }

        if (strlen($thought) > 60) {
            throw new Exception("Thought must be 60 characters or less");
        }

        // Insert into database
        $stmt = $conn->prepare("INSERT INTO thoughts (name, thought, created_at) VALUES (?, ?, NOW())");
        if ($stmt->execute([$name, $thought])) {
            // Redirect back with success
            header("Location: index.php?success=Your thought has been shared successfully#Thoughts");
            exit();
        } else {
            throw new Exception("Failed to save your thought. Please try again.");
        }
    } else {
        throw new Exception("Invalid request method");
    }
} catch(Exception $e) {
    // Log error for debugging (in a production environment)
    error_log("Error in save_thought.php: " . $e->getMessage());
    
    // Redirect back with error message
    header("Location: index.php?error=" . urlencode($e->getMessage()) . "#Thoughts");
    exit();
}
?> 