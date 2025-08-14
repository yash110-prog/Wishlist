-- Database structure update for wishlist application
-- Run these SQL commands to update your database

-- Add new columns to users table
ALTER TABLE users ADD COLUMN IF NOT EXISTS username VARCHAR(50) UNIQUE;
ALTER TABLE users ADD COLUMN IF NOT EXISTS bio TEXT;
ALTER TABLE users ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP;

-- Update wishlist table structure
-- First, rename the 'id' column to 'user_id' if it exists and is being used as user_id
-- (This depends on your current structure - you may need to adjust this)

-- If your wishlist table uses 'id' as user_id, rename it:
-- ALTER TABLE wishlist CHANGE COLUMN id user_id INT;

-- If you need to add a proper id column:
ALTER TABLE wishlist ADD COLUMN IF NOT EXISTS id INT AUTO_INCREMENT PRIMARY KEY FIRST;

-- Make sure user_id column exists and references users table
ALTER TABLE wishlist ADD COLUMN IF NOT EXISTS user_id INT;
ALTER TABLE wishlist ADD FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;

-- Rename 'url' column to 'link' for consistency
ALTER TABLE wishlist CHANGE COLUMN url link VARCHAR(500);

-- Add image_url column if it doesn't exist
ALTER TABLE wishlist ADD COLUMN IF NOT EXISTS image_url VARCHAR(500);

-- Update existing records to have proper user_id (if needed)
-- This assumes existing records have user_id in the 'id' column
-- UPDATE wishlist SET user_id = id WHERE user_id IS NULL;

-- Create indexes for better performance
CREATE INDEX IF NOT EXISTS idx_wishlist_user_id ON wishlist(user_id);
CREATE INDEX IF NOT EXISTS idx_users_username ON users(username);
CREATE INDEX IF NOT EXISTS idx_users_email ON users(email);

-- Sample data for testing (optional)
-- INSERT INTO users (name, email, password, username, bio) VALUES 
-- ('John Doe', 'john@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'johndoe', 'I love collecting gadgets and tech items!'),
-- ('Jane Smith', 'jane@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'janesmith', 'Book lover and coffee enthusiast');

-- Sample wishlist items (optional)
-- INSERT INTO wishlist (user_id, title, link, image_url) VALUES 
-- (1, 'iPhone 15 Pro', 'https://www.apple.com/iphone-15-pro/', 'https://example.com/iphone.jpg'),
-- (1, 'MacBook Air', 'https://www.apple.com/macbook-air/', 'https://example.com/macbook.jpg'),
-- (2, 'Kindle Paperwhite', 'https://www.amazon.com/kindle-paperwhite/', 'https://example.com/kindle.jpg'); 