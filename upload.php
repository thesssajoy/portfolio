<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Function to show error message
function showError($message) {
    echo "<script>
        alert('Error: " . addslashes($message) . "');
        window.location.href = 'index.php#Activities';
    </script>";
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Database connection
    $servername = "localhost";
    $username = "root";
    $password = "";
    $dbname = "portfolio";

    try {
        $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    } catch(PDOException $e) {
        showError("Database connection failed: " . $e->getMessage());
    }

    // Debug information
    error_log("POST data: " . print_r($_POST, true));
    error_log("FILES data: " . print_r($_FILES, true));

    // Check if file was uploaded
    if (!isset($_FILES["project_image"])) {
        showError("No file was uploaded");
    }

    // Get form data
    $category = $_POST["category"] ?? '';
    $title = $_POST["title"] ?? '';
    $description = $_POST["description"] ?? '';

    if (empty($category) || empty($title) || empty($description)) {
        showError("All fields are required");
    }

    $file = $_FILES["project_image"];
    
    // Check upload errors
    if ($file["error"] !== 0) {
        $uploadErrors = array(
            1 => "File exceeds upload_max_filesize directive in php.ini",
            2 => "File exceeds MAX_FILE_SIZE directive specified in the HTML form",
            3 => "File was only partially uploaded",
            4 => "No file was uploaded",
            6 => "Missing a temporary folder",
            7 => "Failed to write file to disk",
            8 => "A PHP extension stopped the file upload"
        );
        $errorMessage = isset($uploadErrors[$file["error"]]) ? $uploadErrors[$file["error"]] : "Unknown upload error";
        showError($errorMessage);
    }

    // Create uploads directory if it doesn't exist
    $uploadDir = "uploads";
    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0777, true)) {
            showError("Failed to create uploads directory");
        }
    }

    // Make sure the directory is writable
    if (!is_writable($uploadDir)) {
        chmod($uploadDir, 0777);
        if (!is_writable($uploadDir)) {
            showError("Uploads directory is not writable");
        }
    }

    // Validate file type
    $allowed = ["jpg", "jpeg", "png", "gif"];
    $ext = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    
    if (!in_array($ext, $allowed)) {
        showError("Only JPG, JPEG, PNG & GIF files allowed");
    }

    // Check file size (5MB limit)
    if ($file["size"] > 5 * 1024 * 1024) {
        showError("File is too large (max 5MB)");
    }

    // Generate unique filename
    $new_filename = uniqid() . "." . $ext;
    $target_file = $uploadDir . "/" . $new_filename;

    error_log("Attempting to upload to: " . $target_file);

    // Try to move the uploaded file
    if (move_uploaded_file($file["tmp_name"], $target_file)) {
        try {
            $stmt = $conn->prepare("INSERT INTO projects (title, description, image_url, category) VALUES (?, ?, ?, ?)");
            $stmt->execute([$title, $description, $target_file, $category]);
            
            // Redirect back to projects section
            header("Location: index.php#Activities");
            exit();
        } catch(PDOException $e) {
            unlink($target_file); // Delete the uploaded file if database insert fails
            showError("Database Error: " . $e->getMessage());
        }
    } else {
        $phpError = error_get_last();
        $errorMsg = $phpError ? $phpError["message"] : "Unknown error";
        showError("Failed to move uploaded file: " . $errorMsg);
    }
}
?> 