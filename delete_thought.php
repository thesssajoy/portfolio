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

    // Validate thought ID
    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["thought_id"])) {
        $thoughtId = (int)$_POST["thought_id"];
        
        // Delete the thought
        $stmt = $conn->prepare("DELETE FROM thoughts WHERE id = ?");
        if ($stmt->execute([$thoughtId])) {
            header("Location: index.php#Thoughts?success=Thought deleted successfully");
        } else {
            throw new Exception("Failed to delete thought");
        }
    } else {
        throw new Exception("Invalid request");
    }
} catch(Exception $e) {
    header("Location: index.php#Thoughts?error=" . urlencode($e->getMessage()));
}
exit();
?> 