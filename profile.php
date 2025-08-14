<?php
require 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Check which columns exist in users table (do this first)
$columns_result = $conn->query("SHOW COLUMNS FROM users");
$existing_columns = [];
while ($row = $columns_result->fetch_assoc()) {
    $existing_columns[] = $row['Field'];
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $bio = trim($_POST['bio'] ?? '');
    $username = trim($_POST['username'] ?? '');
    
    // Check if username column exists and username is provided
    if (in_array('username', $existing_columns) && !empty($username)) {
        // Check if username is already taken by another user
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $check_stmt->bind_param("si", $username, $user_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $error = "Username already taken!";
        }
        $check_stmt->close();
    }
    
    if (!isset($error)) {
        // Build UPDATE query based on existing columns
        $update_fields = ['name = ?'];
        $update_values = [$name];
        $update_types = 's';
        
        if (in_array('bio', $existing_columns)) {
            $update_fields[] = 'bio = ?';
            $update_values[] = $bio;
            $update_types .= 's';
        }
        
        if (in_array('username', $existing_columns)) {
            $update_fields[] = 'username = ?';
            $update_values[] = $username;
            $update_types .= 's';
        }
        
        $update_values[] = $user_id;
        $update_types .= 'i';
        
        $update_query = "UPDATE users SET " . implode(', ', $update_fields) . " WHERE id = ?";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bind_param($update_types, ...$update_values);
        
        if ($update_stmt->execute()) {
            $success = "Profile updated successfully!";
        } else {
            $error = "Failed to update profile!";
        }
        $update_stmt->close();
    }
}

// Build SELECT query based on existing columns
$select_fields = ['name', 'email'];
if (in_array('bio', $existing_columns)) {
    $select_fields[] = 'bio';
}
if (in_array('username', $existing_columns)) {
    $select_fields[] = 'username';
}

$select_query = "SELECT " . implode(', ', $select_fields) . " FROM users WHERE id = ?";
$stmt = $conn->prepare($select_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Get user's wishlist count (check if user_id column exists)
$check_result = $conn->query("SHOW COLUMNS FROM wishlist LIKE 'user_id'");
if ($check_result->num_rows > 0) {
    $count_stmt = $conn->prepare("SELECT COUNT(*) as count FROM wishlist WHERE user_id = ?");
    $count_stmt->bind_param("i", $user_id);
} else {
    $count_stmt = $conn->prepare("SELECT COUNT(*) as count FROM wishlist WHERE id = ?");
    $count_stmt->bind_param("i", $user_id);
}
$count_stmt->execute();
$wishlist_count = $count_stmt->get_result()->fetch_assoc()['count'];
$count_stmt->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Profile - My Wishlist</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #333;
        }

        .container {
            max-width: 800px;
            margin: 40px auto;
            padding: 20px;
        }

        .profile-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .profile-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(45deg, #667eea, #764ba2);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 3rem;
            color: white;
        }

        .profile-name {
            font-size: 2rem;
            font-weight: 700;
            color: #333;
            margin-bottom: 10px;
        }

        .profile-email {
            color: #666;
            font-size: 1.1rem;
        }

        .profile-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
            padding: 20px;
            border-radius: 15px;
            text-align: center;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 15px;
            border: 2px solid #e1e5e9;
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.9);
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .btn {
            padding: 15px 30px;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .btn-primary {
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
        }

        .btn-secondary {
            background: linear-gradient(45deg, #6c757d, #495057);
            color: white;
        }

        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(108, 117, 125, 0.3);
        }

        .button-group {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .alert-success {
            background: linear-gradient(45deg, #4CAF50, #45a049);
            color: white;
        }

        .alert-error {
            background: linear-gradient(45deg, #f44336, #d32f2f);
            color: white;
        }

        @media (max-width: 768px) {
            .container { padding: 15px; }
            .profile-card { padding: 25px; }
            .button-group { flex-direction: column; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="profile-card">
            <div class="profile-header">
                <div class="profile-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <h1 class="profile-name"><?= htmlspecialchars($user['name']) ?></h1>
                <p class="profile-email"><?= htmlspecialchars($user['email']) ?></p>
            </div>

            <div class="profile-stats">
                <div class="stat-card">
                    <div class="stat-number"><?= $wishlist_count ?></div>
                    <div class="stat-label">Wishlist Items</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= date('Y') - 2020 ?></div>
                    <div class="stat-label">Years Member</div>
                </div>
            </div>

            <?php if(isset($success)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check"></i> <?= $success ?>
                </div>
            <?php endif; ?>

            <?php if(isset($error)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i> <?= $error ?>
                </div>
            <?php endif; ?>

            <?php if (!in_array('bio', $existing_columns) || !in_array('username', $existing_columns)): ?>
                <div class="alert alert-info" style="background: linear-gradient(45deg, #17a2b8, #138496); color: white;">
                    <i class="fas fa-info-circle"></i> 
                    <strong>Database Update Required:</strong> Some profile features are not available yet. 
                    <a href="setup_database.php" style="color: white; text-decoration: underline; font-weight: bold;">Click here to update your database</a> 
                    and unlock all features including username and bio fields.
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label for="name"><i class="fas fa-user"></i> Full Name</label>
                    <input type="text" id="name" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>
                </div>

                <?php if (in_array('username', $existing_columns)): ?>
                <div class="form-group">
                    <label for="username"><i class="fas fa-at"></i> Username</label>
                    <input type="text" id="username" name="username" value="<?= htmlspecialchars($user['username'] ?? '') ?>" required>
                </div>
                <?php endif; ?>

                <?php if (in_array('bio', $existing_columns)): ?>
                <div class="form-group">
                    <label for="bio"><i class="fas fa-info-circle"></i> Bio</label>
                    <textarea id="bio" name="bio" placeholder="Tell us about yourself..."><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
                </div>
                <?php endif; ?>

                <div class="button-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Profile
                    </button>
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
            </form>
        </div>
    </div>
</body>
</html> 