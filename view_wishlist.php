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

// Get user's wishlist
$wishlist_stmt = $conn->prepare("SELECT * FROM wishlist WHERE user_id = ? ORDER BY id DESC");
$wishlist_stmt->bind_param("i", $view_user_id);
$wishlist_stmt->execute();
$wishlist_result = $wishlist_stmt->get_result();
$wishlist_stmt->close();

// Get wishlist count
$count_stmt = $conn->prepare("SELECT COUNT(*) as count FROM wishlist WHERE user_id = ?");
$count_stmt->bind_param("i", $view_user_id);
$count_stmt->execute();
$wishlist_count = $count_stmt->get_result()->fetch_assoc()['count'];
$count_stmt->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title><?= htmlspecialchars($user['name']) ?>'s Wishlist</title>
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
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        .user-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 40px;
            margin-bottom: 30px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            text-align: center;
        }

        .user-avatar {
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

        .user-name {
            font-size: 2.5rem;
            font-weight: 700;
            color: #333;
            margin-bottom: 10px;
        }

        .user-username {
            color: #667eea;
            font-weight: 600;
            font-size: 1.2rem;
            margin-bottom: 15px;
        }

        .user-bio {
            color: #666;
            font-size: 1.1rem;
            line-height: 1.6;
            max-width: 600px;
            margin: 0 auto 20px;
        }

        .user-stats {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin-top: 20px;
        }

        .stat-item {
            text-align: center;
        }

        .stat-number {
            font-size: 1.8rem;
            font-weight: 700;
            color: #667eea;
        }

        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }

        .wishlist-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .section-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .section-title {
            font-size: 2rem;
            color: #333;
            margin-bottom: 10px;
        }

        .section-subtitle {
            color: #666;
            font-size: 1.1rem;
        }

        .wishlist-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
        }

        .wishlist-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border: 1px solid #f0f0f0;
        }

        .wishlist-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }

        .card-image {
            width: 100%;
            height: 200px;
            background: linear-gradient(45deg, #f0f0f0, #e0e0e0);
            position: relative;
            overflow: hidden;
        }

        .card-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s ease;
        }

        .wishlist-card:hover .card-image img {
            transform: scale(1.1);
        }

        .card-content {
            padding: 25px;
        }

        .card-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 15px;
            line-height: 1.3;
        }

        .card-actions {
            display: flex;
            gap: 10px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            cursor: pointer;
            font-size: 14px;
        }

        .btn-primary {
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
            flex: 1;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.3);
        }

        .empty-wishlist {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }

        .empty-wishlist i {
            font-size: 4rem;
            color: #667eea;
            margin-bottom: 20px;
            opacity: 0.7;
        }

        .empty-wishlist h3 {
            font-size: 1.5rem;
            margin-bottom: 10px;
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
            .user-header { padding: 25px; }
            .user-name { font-size: 2rem; }
            .wishlist-grid { grid-template-columns: 1fr; }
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
        <div class="user-header">
            <div class="user-avatar">
                <i class="fas fa-user"></i>
            </div>
            <h1 class="user-name"><?= htmlspecialchars($user['name']) ?></h1>
            <div class="user-username">@<?= htmlspecialchars($user['username']) ?></div>
            
            <?php if (!empty($user['bio'])): ?>
                <div class="user-bio"><?= htmlspecialchars($user['bio']) ?></div>
            <?php endif; ?>
            
            <div class="user-stats">
                <div class="stat-item">
                    <div class="stat-number"><?= $wishlist_count ?></div>
                    <div class="stat-label">Wishlist Items</div>
                </div>
            </div>
        </div>

        <div class="wishlist-section">
            <div class="section-header">
                <h2 class="section-title">Wishlist</h2>
                <p class="section-subtitle">Items that <?= htmlspecialchars($user['name']) ?> wants</p>
            </div>

            <?php if ($wishlist_count > 0): ?>
                <div class="wishlist-grid">
                    <?php while ($item = $wishlist_result->fetch_assoc()): ?>
                        <div class="wishlist-card">
                            <div class="card-image">
                                <img src="<?= htmlspecialchars($item['image_url']) ?: 'https://via.placeholder.com/300x200/667eea/ffffff?text=No+Image' ?>" 
                                     alt="<?= htmlspecialchars($item['title']) ?>"
                                     onerror="this.src='https://via.placeholder.com/300x200/667eea/ffffff?text=No+Image'">
                            </div>
                            <div class="card-content">
                                <h3 class="card-title"><?= htmlspecialchars($item['title']) ?></h3>
                                <div class="card-actions">
                                    <a href="<?= htmlspecialchars($item['link']) ?>" target="_blank" class="btn btn-primary">
                                        <i class="fas fa-external-link-alt" target="_blank"></i> View Item
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-wishlist">
                    <i class="fas fa-gift"></i>
                    <h3>No wishlist items yet</h3>
                    <p><?= htmlspecialchars($user['name']) ?> hasn't added any items to their wishlist</p>
                </div>
            <?php endif; ?>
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