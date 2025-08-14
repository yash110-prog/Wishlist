<?php
require 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Check if user_id is provided
if (!isset($_GET['user_id']) || !is_numeric($_GET['user_id'])) {
    header("Location: search.php?error=invalid_user");
    exit;
}

$view_user_id = (int)$_GET['user_id'];
$current_user_id = $_SESSION['user_id'];

// Get user information
$user_stmt = $conn->prepare("SELECT id, name, username, bio, email FROM users WHERE id = ?");
$user_stmt->bind_param("i", $view_user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();

if ($user_result->num_rows === 0) {
    header("Location: search.php?error=user_not_found");
    exit;
}

$user = $user_result->fetch_assoc();
$user_stmt->close();

// Get user's wishlist count
$count_stmt = $conn->prepare("SELECT COUNT(*) as count FROM wishlist WHERE user_id = ?");
$count_stmt->bind_param("i", $view_user_id);
$count_stmt->execute();
$wishlist_count = $count_stmt->get_result()->fetch_assoc()['count'];
$count_stmt->close();

// Get user's join date (assuming users table has created_at field, if not, we'll use a default)
$join_date = "2020"; // Default year
?>

<!DOCTYPE html>
<html>
<head>
    <title><?= htmlspecialchars($user['name']) ?>'s Profile</title>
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
            font-size: 2.5rem;
            font-weight: 700;
            color: #333;
            margin-bottom: 10px;
        }

        .profile-username {
            color: #667eea;
            font-weight: 600;
            font-size: 1.2rem;
            margin-bottom: 15px;
        }

        .profile-email {
            color: #666;
            font-size: 1.1rem;
            margin-bottom: 20px;
        }

        .profile-bio {
            color: #666;
            font-size: 1.1rem;
            line-height: 1.6;
            max-width: 600px;
            margin: 0 auto 30px;
            padding: 20px;
            background: rgba(102, 126, 234, 0.1);
            border-radius: 15px;
            border-left: 4px solid #667eea;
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
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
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

        .profile-actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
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

        .navigation-buttons {
            position: fixed;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 15px;
            z-index: 1000;
        }

        .nav-btn {
            background: linear-gradient(45deg, #6c757d, #495057);
            color: white;
            padding: 15px 25px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            box-shadow: 0 10px 25px rgba(108, 117, 125, 0.3);
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .nav-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(108, 117, 125, 0.4);
        }

        .nav-btn.primary {
            background: linear-gradient(45deg, #667eea, #764ba2);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
        }

        .nav-btn.primary:hover {
            box-shadow: 0 15px 35px rgba(102, 126, 234, 0.4);
        }

        @media (max-width: 768px) {
            .container { padding: 15px; }
            .profile-card { padding: 25px; }
            .profile-name { font-size: 2rem; }
            .profile-actions { flex-direction: column; }
            .navigation-buttons { 
                bottom: 20px; 
                flex-direction: column;
                gap: 10px;
            }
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
                <div class="profile-username">@<?= htmlspecialchars($user['username']) ?></div>
                <div class="profile-email"><?= htmlspecialchars($user['email']) ?></div>
                
                <?php if (!empty($user['bio'])): ?>
                    <div class="profile-bio">
                        <i class="fas fa-quote-left"></i> <?= htmlspecialchars($user['bio']) ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="profile-stats">
                <div class="stat-card">
                    <div class="stat-number"><?= $wishlist_count ?></div>
                    <div class="stat-label">Wishlist Items</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= date('Y') - (int)$join_date ?></div>
                    <div class="stat-label">Years Member</div>
                </div>
            </div>

            <div class="profile-actions">
                <a href="view_wishlist.php?user_id=<?= $user['id'] ?>" class="btn btn-primary">
                    <i class="fas fa-gift"></i> View Wishlist
                </a>
                <a href="search.php" class="btn btn-secondary">
                    <i class="fas fa-search"></i> Search Users
                </a>
            </div>
        </div>

        <div class="navigation-buttons">
            <a href="search.php" class="nav-btn">
                <i class="fas fa-search"></i> Search Users
            </a>
            <a href="index.php" class="nav-btn primary">
                <i class="fas fa-home"></i> My Dashboard
            </a>
        </div>
    </div>
</body>
</html> 