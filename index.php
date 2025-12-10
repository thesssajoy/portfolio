<?php
// Database connection
$servername = "localhost";
$username = "root";  // Default XAMPP username
$password = "";      // Default XAMPP password
$dbname = "portfolio";

// Create uploads directory if it doesn't exist
$uploadsDir = "uploads";
if (!file_exists($uploadsDir)) {
    mkdir($uploadsDir, 0777, true);
}

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
}

// Function to get projects by category
function getProjects($conn, $category) {
    $stmt = $conn->prepare("SELECT * FROM projects WHERE category = ? ORDER BY created_at DESC");
    $stmt->execute([$category]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Handle file upload
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES["project_image"]) && isset($_POST["add_project"])) {
    $category = $_POST["category"];
    $title = $_POST["title"];
    $description = $_POST["description"];
    
    $target_dir = "uploads/";
    $file_extension = strtolower(pathinfo($_FILES["project_image"]["name"], PATHINFO_EXTENSION));
    $allowed_types = array('jpg', 'jpeg', 'png', 'gif');
    
    if (!in_array($file_extension, $allowed_types)) {
        echo "<script>alert('Sorry, only JPG, JPEG, PNG & GIF files are allowed.');</script>";
    } else {
        $file_name = uniqid() . "." . $file_extension;
        $target_file = $target_dir . $file_name;
        
        if (move_uploaded_file($_FILES["project_image"]["tmp_name"], $target_file)) {
            try {
                $stmt = $conn->prepare("INSERT INTO projects (title, description, image_url, category) VALUES (?, ?, ?, ?)");
                $stmt->execute([$title, $description, $target_file, $category]);
                echo "<script>alert('Project uploaded successfully!'); window.location.href = '#" . $category . "';</script>";
            } catch(PDOException $e) {
                echo "<script>alert('Database error: " . str_replace("'", "\\'", $e->getMessage()) . "');</script>";
                if (file_exists($target_file)) {
                    unlink($target_file);
                }
            }
        } else {
            echo "<script>alert('Sorry, there was an error uploading your file.');</script>";
        }
    }
}

// Handle project deletion
if (isset($_POST["delete_project"])) {
    $project_id = $_POST["project_id"];
    $stmt = $conn->prepare("SELECT image_url FROM projects WHERE id = ?");
    $stmt->execute([$project_id]);
    $project = $stmt->fetch();
    
    if ($project && file_exists($project["image_url"])) {
        unlink($project["image_url"]);
    }
    
    $stmt = $conn->prepare("DELETE FROM projects WHERE id = ?");
    $stmt->execute([$project_id]);
}

// Handle project update
if (isset($_POST["update_project"])) {
    $project_id = $_POST["project_id"];
    $title = $_POST["title"];
    $description = $_POST["description"];
    
    if (isset($_FILES["project_image"]) && $_FILES["project_image"]["error"] == 0) {
        $target_dir = "uploads/";
        $file_extension = strtolower(pathinfo($_FILES["project_image"]["name"], PATHINFO_EXTENSION));
        $file_name = uniqid() . "." . $file_extension;
        $target_file = $target_dir . $file_name;
        
        if (move_uploaded_file($_FILES["project_image"]["tmp_name"], $target_file)) {
            $stmt = $conn->prepare("UPDATE projects SET title = ?, description = ?, image_url = ? WHERE id = ?");
            $stmt->execute([$title, $description, $target_file, $project_id]);
        }
    } else {
        $stmt = $conn->prepare("UPDATE projects SET title = ?, description = ? WHERE id = ?");
        $stmt->execute([$title, $description, $project_id]);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css">
    <link rel="stylesheet" href="style.css?v=<?php echo time(); ?>">
    <title>Portfolio</title>
</head>
<body>
    <header class="header">
        <a href="#home" class="logo"> 
        <span>Thessa's Portfolio</span></a>

        <i class='bx bx-menu' id="menu-icon"></i>

        <nav class="navbar">
            <a href="#home" class="active">HOME</a>
            <a href="#Activities">ACTIVITIES</a>
            <a href="#Hobby">HOBBY</a>
            <a href="#Thoughts">THOUGHTS</a>
        </nav>
    </header>
        
    <section class="home" id="home">
        <div class="about-content">
            <h1>Thessa Joy Sumibcay</h1>
            <h3 class="text-animation">I'm a <span></span></h3>
            <p class="text-animation-p">A student who can't be move.</p>
        </div>
        
        <div class="social-icons">
            <a href="https://www.facebook.com/" target="_blank"><i class='bx bxl-facebook-circle'></i></a>
            <a href="https://www.tiktok.com/"><i class='bx bxl-tiktok'></i></a>
            <a href="https://www.instagram.com/"><i class='bx bxl-instagram'></i></a>
            <a href="https://web.telegram.org/a/"><i class='bx bxl-telegram'></i></a>
        </div>
        
        <div class="about-img">
            <img src="thessa.jpg" alt="">
        </div>
    </section>

    <div class="holder">
        <div class="boxes">
            <?php for($i = 0; $i < 10; $i++): ?>
                <div></div>
            <?php endfor; ?>
        </div>
    </div>
    
    <section id="Activities">
        <a href="#" class="activity-item" data-activity="1" id="float">
            <img src="java-icon-256x256-k4ufhihr.png" alt="Java Programming">
        </a>
        <a href="#" class="activity-item" data-activity="2" id="float2">
            <img src="729317.png" alt="Python Programming">
        </a>
        <a href="#" class="activity-item" data-activity="3" id="float3">
            <img src="Logo HTML5.JPG" alt="Web Development">
        </a>
    </section>

    <!-- Activity Popups -->
    <?php
    $categories = [
        1 => ["title" => "Java Projects", "id" => "gallery1"],
        2 => ["title" => "Python Projects", "id" => "gallery2"],
        3 => ["title" => "Web Development", "id" => "gallery3"]
    ];

    foreach ($categories as $key => $category):
        $projects = getProjects($conn, $category["title"]);
    ?>
    <div class="popup-overlay" id="popup<?php echo $key; ?>">
        <div class="popup-content">
            <div class="close-popup">&times;</div>
            <h2><?php echo $category["title"]; ?></h2>
            <button class="add-project-btn" onclick="showAddProjectForm(<?php echo $key; ?>)">
                <i class='bx bx-plus'></i> Add New Project
            </button>
            <div class="project-gallery" id="<?php echo $category["id"]; ?>">
                <?php foreach ($projects as $project): ?>
                <div class="gallery-item" data-id="<?php echo $project['id']; ?>">
                    <div class="item-actions">
                        <button class="item-action-btn view-btn" onclick="showImageView('<?php echo htmlspecialchars($project['image_url']); ?>', '<?php echo htmlspecialchars($project['title']); ?>')">
                            <i class='bx bx-fullscreen'></i>
                        </button>
                        <button class="item-action-btn edit-btn" onclick="showEditProjectForm(<?php echo $key; ?>, <?php echo $project['id']; ?>, '<?php echo addslashes(htmlspecialchars($project['title'])); ?>', '<?php echo addslashes(htmlspecialchars($project['description'])); ?>', '<?php echo addslashes(htmlspecialchars($project['image_url'])); ?>')">
                            <i class='bx bx-edit'></i>
                        </button>
                        <button class="item-action-btn delete-btn" onclick="showDeleteConfirmation(<?php echo $key; ?>, <?php echo $project['id']; ?>)">
                            <i class='bx bx-trash'></i>
                        </button>
                    </div>
                    <img src="<?php echo htmlspecialchars($project['image_url']); ?>" alt="<?php echo htmlspecialchars($project['title']); ?>">
                    <div class="gallery-caption">
                        <h3><?php echo htmlspecialchars($project['title']); ?></h3>
                        <p><?php echo htmlspecialchars($project['description']); ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Add Project Popup Form -->
    <div class="add-project-popup" id="addProjectPopup<?php echo $key; ?>">
        <div class="add-project-popup-content">
            <div class="popup-header">
                <h3>Add New <?php echo htmlspecialchars($category["title"]); ?> Project</h3>
                <span class="close-add-project" onclick="hideAddProjectForm(<?php echo $key; ?>)">&times;</span>
            </div>
            <form action="" method="POST" enctype="multipart/form-data" class="add-project-form">
                <input type="hidden" name="category" value="<?php echo htmlspecialchars($category["title"]); ?>">
                <div class="form-group">
                    <label for="title<?php echo $key; ?>">Project Title</label>
                    <input type="text" id="title<?php echo $key; ?>" name="title" required>
                </div>
                <div class="form-group">
                    <label for="description<?php echo $key; ?>">Project Description</label>
                    <textarea id="description<?php echo $key; ?>" name="description" rows="4" required></textarea>
                </div>
                <div class="form-group">
                    <label for="project_image<?php echo $key; ?>" class="file-upload-label">
                        <i class='bx bx-upload'></i>
                        <span>Choose Image</span>
                    </label>
                    <input type="file" id="project_image<?php echo $key; ?>" name="project_image" accept="image/*" required class="file-upload-input">
                    <div class="file-name" id="fileName<?php echo $key; ?>">No file chosen</div>
                </div>
                <div class="form-actions">
                    <button type="button" class="cancel-btn" onclick="hideAddProjectForm(<?php echo $key; ?>)">
                        <i class='bx bx-x'></i> Cancel
                    </button>
                    <button type="submit" name="add_project" class="submit-btn">
                        <i class='bx bx-save'></i> Save Project
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Project Popup Form -->
        <div class="add-project-popup-content">
            <div class="popup-header">
                <h3>Edit Project</h3>
                <span class="close-edit-project" onclick="hideEditProjectForm(<?php echo $key; ?>)">&times;</span>
            </div>
            <form action="" method="POST" enctype="multipart/form-data" class="edit-project-form">
                <input type="hidden" name="update_project" value="1">
                <input type="hidden" name="project_id" id="edit_project_id<?php echo $key; ?>">
                <input type="hidden" name="category" value="<?php echo htmlspecialchars($category["title"]); ?>">
                <div class="form-group">
                    <label for="edit_title<?php echo $key; ?>">Project Title</label>
                    <input type="text" id="edit_title<?php echo $key; ?>" name="title" required>
                </div>
                <div class="form-group">
                    <label for="edit_description<?php echo $key; ?>">Project Description</label>
                    <textarea id="edit_description<?php echo $key; ?>" name="description" rows="4" required></textarea>
                </div>
                <div class="form-group">
                    <div class="current-image">
                        <label>Current Image:</label>
                        <img id="current_image<?php echo $key; ?>" src="" alt="Current Project Image">
                    </div>
                    <label for="edit_project_image<?php echo $key; ?>" class="file-upload-label">
                        <i class='bx bx-upload'></i>
                        <span>Change Image</span>
                    </label>
                    <input type="file" id="edit_project_image<?php echo $key; ?>" name="project_image" accept="image/*" class="file-upload-input">
                    <div class="file-name" id="editFileName<?php echo $key; ?>">No file chosen</div>
                </div>
                <div class="form-actions">
                    <button type="button" class="cancel-btn" onclick="hideEditProjectForm(<?php echo $key; ?>)">
                        <i class='bx bx-x'></i> Cancel
                    </button>
                    <button type="submit" class="submit-btn">
                        <i class='bx bx-save'></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Popup -->
    <div class="delete-confirmation-popup" id="deleteConfirmPopup<?php echo $key; ?>">
        <div class="delete-popup-content">
            <div class="popup-header">
                <h3>Delete Project</h3>
                <span class="close-delete-popup" onclick="hideDeleteConfirmation(<?php echo $key; ?>)">&times;</span>
            </div>
            <div class="delete-message">
                <i class='bx bx-error-circle'></i>
                <p>Are you sure you want to delete this project? This action cannot be undone.</p>
            </div>
            <div class="form-actions">
                <button type="button" class="cancel-btn" onclick="hideDeleteConfirmation(<?php echo $key; ?>)">
                    <i class='bx bx-x'></i> Cancel
                </button>
                <form action="" method="POST" style="display: inline;">
                    <input type="hidden" name="delete_project" value="1">
                    <input type="hidden" name="project_id" id="delete_project_id<?php echo $key; ?>">
                    <button type="submit" class="delete-btn">
                        <i class='bx bx-trash'></i> Delete Project
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Image View Popup -->
    <div class="image-view-popup" id="imageViewPopup">
        <div class="image-view-content">
            <span class="close-image-view" onclick="hideImageView()">&times;</span>
            <img id="fullSizeImage" src="" alt="Full size image">
        </div>
    </div>
    <?php endforeach; ?>

    <section id="Hobby">
        <h1>HOBBIES</h1>
        <div class="hobbies-container">
            <div class="hobby-card">
                <i class='bx bx-game'></i>
                <h3>Watching Movies</h3>
                <p>Love watching movies, especially horror and love stories.</p>
            </div>
            <div class="hobby-card">
                <i class='bx bx-book-reader'></i>
                <h3>Reading</h3>
                <p>Passionate about reading tech blogs and programming books. And also affiction to read novels and Wattpad stories.</p>
            </div>
            <div class="hobby-card">
                <i class='bx bx-music'></i>
                <h3>Music</h3>
                <p>Love listening to music while coding and working</p>
            </div>
            <div class="hobby-card">
                <i class='bx bx-game'></i>
                <h3>Cooking</h3>
                <p>Love learning new recipes and cooking for my family.</p>
            </div>
        </div>
    </section>

    <section id="Thoughts">
        <h1>Share Your Thoughts!</h1>
        <div class="thoughts-container">
            <div class="message-form">
                <?php if (isset($_GET['error'])): ?>
                    <div class="error-alert">
                        <?php echo htmlspecialchars($_GET['error']); ?>
                    </div>
                <?php endif; ?>
                <form action="save_thought.php" method="POST" onsubmit="return validateForm(this);">
                    <div class="input-box">
                        <input type="text" name="name" id="name">
                        <label for="name">Your Name</label>
                        <div class="input-line"></div>
                        <div class="error-message">Please enter your name</div>
                    </div>
                    <div class="input-box">
                        <textarea name="thought" id="thought" maxlength="60"></textarea>
                        <label for="thought">Share Your Thoughts</label>
                        <div class="input-line"></div>
                        <div class="char-counter"><span>0</span>/60</div>
                        <div class="error-message">Please share your thoughts</div>
                    </div>
                    <button type="submit" class="btn">Share Your Thoughts</button>
                </form>
            </div>
            <div class="thoughts-display">
                <h2>Recent Thoughts</h2>
                <?php if (isset($_GET['success'])): ?>
                    <div class="success-alert">
                        <?php echo htmlspecialchars($_GET['success']); ?>
                    </div>
                <?php endif; ?>
                <div class="thoughts-list">
                    <?php
                    try {
                        // Create database connection
                        $thoughtsConn = new PDO("mysql:host=localhost;dbname=portfolio", "root", "");
                        $thoughtsConn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                        
                        // Fetch thoughts
                        $stmt = $thoughtsConn->query("SELECT * FROM thoughts ORDER BY created_at DESC LIMIT 5");
                        $thoughts = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        
                        if (!empty($thoughts)): 
                            foreach ($thoughts as $thought): ?>
                                <div class="thought-card">
                                    <div class="thought-header">
                                        <h3><?php echo htmlspecialchars($thought['name']); ?></h3>
                                        <span class="thought-date"><?php echo date('M d, Y', strtotime($thought['created_at'])); ?></span>
                                    </div>
                                    <p><?php echo htmlspecialchars($thought['thought']); ?></p>
                                    <form action="delete_thought.php" method="POST" class="delete-thought-form" onsubmit="return confirm('Are you sure you want to delete this thought?');">
                                        <input type="hidden" name="thought_id" value="<?php echo $thought['id']; ?>">
                                        <button type="submit" class="delete-thought-btn">
                                            <i class='bx bx-trash'></i>
                                        </button>
                                    </form>
                                </div>
                            <?php endforeach;
                        else: ?>
                            <div class="no-thoughts">
                                <i class='bx bx-message-square-dots'></i>
                                <p>No thoughts shared yet. Be the first one!</p>
                            </div>
                        <?php endif;
                    } catch(PDOException $e) {
                        echo "<div class='error-message'>Unable to load thoughts at the moment.</div>";
                    }
                    ?>
                </div>
            </div>
        </div>
    </section>

    <script src="script.js"></script>
    <script>
    function validateForm(form) {
        const name = form.name.value.trim();
        const thought = form.thought.value.trim();
        
        if (!name || !thought) {
            alert('Please fill in all fields');
            return false;
        }
        
        if (thought.length > 60) {
            alert('Your thought must be 60 characters or less');
            return false;
        }
        
        return true;
    }
    </script>
</body>
</html> 