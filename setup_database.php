<?php
require 'config.php';

echo "<h2>Database Setup for Wishlist Application</h2>";

try {
    // Check current table structure
    echo "<h3>Checking current database structure...</h3>";
    
    // Check users table
    $result = $conn->query("DESCRIBE users");
    $users_columns = [];
    while ($row = $result->fetch_assoc()) {
        $users_columns[] = $row['Field'];
    }
    
    echo "<p>Users table columns: " . implode(', ', $users_columns) . "</p>";
    
    // Check wishlist table
    $result = $conn->query("DESCRIBE wishlist");
    $wishlist_columns = [];
    while ($row = $result->fetch_assoc()) {
        $wishlist_columns[] = $row['Field'];
    }
    
    echo "<p>Wishlist table columns: " . implode(', ', $wishlist_columns) . "</p>";
    
    // Add missing columns to users table
    echo "<h3>Updating users table...</h3>";
    
    if (!in_array('username', $users_columns)) {
        $conn->query("ALTER TABLE users ADD COLUMN username VARCHAR(50) UNIQUE");
        echo "<p>✓ Added username column to users table</p>";
    } else {
        echo "<p>✓ Username column already exists</p>";
    }
    
    if (!in_array('bio', $users_columns)) {
        $conn->query("ALTER TABLE users ADD COLUMN bio TEXT");
        echo "<p>✓ Added bio column to users table</p>";
    } else {
        echo "<p>✓ Bio column already exists</p>";
    }
    
    if (!in_array('created_at', $users_columns)) {
        $conn->query("ALTER TABLE users ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
        echo "<p>✓ Added created_at column to users table</p>";
    } else {
        echo "<p>✓ Created_at column already exists</p>";
    }
    
    // Update wishlist table
    echo "<h3>Updating wishlist table...</h3>";
    
    // Check if wishlist table has an auto-increment id
    $result = $conn->query("SHOW CREATE TABLE wishlist");
    $create_table = $result->fetch_assoc()['Create Table'];
    
    if (strpos($create_table, 'id') !== false && strpos($create_table, 'AUTO_INCREMENT') !== false) {
        echo "<p>✓ Wishlist table has auto-increment id</p>";
        
        // Check if user_id column exists
        if (!in_array('user_id', $wishlist_columns)) {
            $conn->query("ALTER TABLE wishlist ADD COLUMN user_id INT");
            echo "<p>✓ Added user_id column to wishlist table</p>";
            
            // Update existing records to set user_id = id (assuming current id is user_id)
            $conn->query("UPDATE wishlist SET user_id = id WHERE user_id IS NULL");
            echo "<p>✓ Updated existing records with user_id</p>";
        } else {
            echo "<p>✓ User_id column already exists</p>";
        }
    } else {
        // If no auto-increment id, we need to restructure
        echo "<p>⚠️ Wishlist table needs restructuring. Creating backup and new structure...</p>";
        
        // Create backup of current data
        $result = $conn->query("SELECT * FROM wishlist");
        $backup_data = [];
        while ($row = $result->fetch_assoc()) {
            $backup_data[] = $row;
        }
        
        // Drop and recreate wishlist table
        $conn->query("DROP TABLE IF EXISTS wishlist");
        $conn->query("CREATE TABLE wishlist (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            title VARCHAR(255) NOT NULL,
            link VARCHAR(500),
            image_url VARCHAR(500),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )");
        echo "<p>✓ Recreated wishlist table with proper structure</p>";
        
        // Restore data
        if (!empty($backup_data)) {
            foreach ($backup_data as $row) {
                $stmt = $conn->prepare("INSERT INTO wishlist (user_id, title, link, image_url) VALUES (?, ?, ?, ?)");
                $user_id = $row['id'] ?? $row['user_id'] ?? 1; // Use existing id as user_id, or default to 1
                $title = $row['title'] ?? '';
                $link = $row['link'] ?? $row['url'] ?? '';
                $image_url = $row['image_url'] ?? '';
                $stmt->bind_param("isss", $user_id, $title, $link, $image_url);
                $stmt->execute();
                $stmt->close();
            }
            echo "<p>✓ Restored " . count($backup_data) . " wishlist items</p>";
        }
    }
    
    // Rename url column to link if it exists
    if (in_array('url', $wishlist_columns) && !in_array('link', $wishlist_columns)) {
        $conn->query("ALTER TABLE wishlist CHANGE COLUMN url link VARCHAR(500)");
        echo "<p>✓ Renamed url column to link</p>";
    }
    
    // Add image_url column if it doesn't exist
    if (!in_array('image_url', $wishlist_columns)) {
        $conn->query("ALTER TABLE wishlist ADD COLUMN image_url VARCHAR(500)");
        echo "<p>✓ Added image_url column to wishlist table</p>";
    }
    
    // Create indexes for better performance
    echo "<h3>Creating indexes...</h3>";
    
    $conn->query("CREATE INDEX IF NOT EXISTS idx_wishlist_user_id ON wishlist(user_id)");
    echo "<p>✓ Created index on wishlist.user_id</p>";
    
    $conn->query("CREATE INDEX IF NOT EXISTS idx_users_username ON users(username)");
    echo "<p>✓ Created index on users.username</p>";
    
    $conn->query("CREATE INDEX IF NOT EXISTS idx_users_email ON users(email)");
    echo "<p>✓ Created index on users.email</p>";
    
    echo "<h3>✅ Database setup completed successfully!</h3>";
    echo "<p><a href='index.php'>Go to your wishlist dashboard</a></p>";
    
} catch (Exception $e) {
    echo "<h3>❌ Error during database setup:</h3>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "<p>Please check your database connection and try again.</p>";
}

$conn->close();
?> 