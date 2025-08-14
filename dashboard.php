<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// Database connection
$conn = new mysqli("localhost", "root", "", "wishlist_db");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Add item
if (isset($_POST['add_item'])) {
    $title = $_POST['title'];
    $desc = $_POST['description'];
    $link = $_POST['link'];
    $img = $_POST['image_url'];
    $user = $_SESSION['username'];

    $sql = "INSERT INTO wishlist (username, title, description, link, image_url) 
            VALUES ('$user', '$title', '$desc', '$link', '$img')";
    $conn->query($sql);
}

// Delete item
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM wishlist WHERE id=$id");
}

// Fetch items
$user = $_SESSION['username'];
$result = $conn->query("SELECT * FROM wishlist WHERE username='$user'");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Dashboard - My Wishlist</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #1E90FF, #00BFFF);
            color: #fff;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 1100px;
            margin: auto;
            padding: 20px;
        }
        h2 {
            text-align: center;
        }
        .logout-btn {
            float: right;
            padding: 8px 12px;
            background: crimson;
            border: none;
            color: white;
            border-radius: 6px;
            text-decoration: none;
            font-weight: bold;
        }
        .logout-btn:hover {
            background: darkred;
        }
        .add-form {
            background: rgba(255,255,255,0.1);
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        .add-form input, .add-form textarea {
            width: 100%;
            padding: 8px;
            margin: 8px 0;
            border-radius: 6px;
            border: none;
            outline: none;
        }
        .add-form button {
            background: #003366;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
        }
        .add-form button:hover {
            background: #0055aa;
        }
        .wishlist-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        .wishlist-item {
            background: white;
            padding: 15px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            color: black;
            text-align: center;
            transition: 0.3s ease;
        }
        .wishlist-item:hover {
            transform: translateY(-5px);
        }
        .wishlist-item img {
            width: 100%;
            height: 180px;
            object-fit: cover;
            border-radius: 10px;
        }
        .wishlist-item h3 {
            margin: 10px 0;
            color: #003366;
        }
        .wishlist-item a {
            display: inline-block;
            margin-top: 10px;
            padding: 8px 12px;
            background: linear-gradient(90deg, #1E90FF, #00BFFF);
            color: white;
            border-radius: 6px;
            text-decoration: none;
            font-weight: bold;
        }
        .wishlist-item a:hover {
            background: linear-gradient(90deg, #00BFFF, #4682B4);
        }
        .delete-btn {
            display: inline-block;
            margin-top: 10px;
            padding: 6px 10px;
            background: crimson;
            color: white;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
        }
        .delete-btn:hover {
            background: darkred;
        }
    </style>
</head>
<body>
    <div class="container">
        <a class="logout-btn" href="logout.php">Logout</a>
        <h2>Welcome, <?php echo $_SESSION['username']; ?> 👋</h2>
        <p style="text-align:center;">Add your favorite items from Amazon & Flipkart</p>

        <!-- Add Item Form -->
        <div class="add-form">
            <form method="POST">
                <input type="text" name="title" placeholder="Item Title" required>
                <textarea name="description" placeholder="Item Description" required></textarea>
                <input type="url" name="link" placeholder="Product Link" required>
                <input type="url" name="image_url" placeholder="Image URL" required>
                <button type="submit" name="add_item">Add to Wishlist</button>
            </form>
        </div>

        <!-- Wishlist Items -->
        <div class="wishlist-grid">
            <?php while ($row = $result->fetch_assoc()) { ?>
                <div class="wishlist-item">
                    <img src="<?php echo $row['image_url']; ?>" alt="<?php echo $row['title']; ?>">
                    <h3><?php echo $row['title']; ?></h3>
                    <p><?php echo $row['description']; ?></p>
                    <a href="<?php echo $row['link']; ?>" target="_blank">View on Store</a>
                    <br>
                    <a class="delete-btn" href="?delete=<?php echo $row['id']; ?>">Delete</a>
                </div>
            <?php } ?>
        </div>
    </div>
</body>
</html>
