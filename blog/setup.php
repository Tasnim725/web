<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>BlogSite Setup</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; }
        .setup-card { max-width: 560px; margin: 60px auto; background: #fff; border-radius: 16px; padding: 36px; box-shadow: 0 4px 24px rgba(0,0,0,0.08); border: 1.5px solid #eee; }
        h2 { color: #2d6cdf; font-weight: 800; }
    </style>
</head>
<body>
<div class="container">
<div class="setup-card">
<h2>⚙️ BlogSite Setup</h2>
<p class="text-muted">Creates tables and admin account with correct password hash.</p>
<hr>
<?php
require_once 'includes/db.php';
$messages = []; $errors = [];

// Users table
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','author','viewer') DEFAULT 'viewer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)") ? $messages[] = "✅ Users table ready." : $errors[] = "❌ Users: ".mysqli_error($conn);

// Categories table
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    slug VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)") ? $messages[] = "✅ Categories table ready." : $errors[] = "❌ Categories: ".mysqli_error($conn);

// Posts table
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    author_id INT NOT NULL,
    category_id INT DEFAULT NULL,
    status ENUM('published','draft') DEFAULT 'draft',
    approval_status ENUM('pending','approved','rejected') DEFAULT 'pending',
    admin_note VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
)") ? $messages[] = "✅ Posts table ready." : $errors[] = "❌ Posts: ".mysqli_error($conn);

// Upgrade: add columns if upgrading from old version
mysqli_query($conn, "ALTER TABLE posts ADD COLUMN IF NOT EXISTS approval_status ENUM('pending','approved','rejected') DEFAULT 'pending'");
mysqli_query($conn, "ALTER TABLE posts ADD COLUMN IF NOT EXISTS admin_note VARCHAR(255) DEFAULT NULL");
mysqli_query($conn, "ALTER TABLE posts ADD COLUMN IF NOT EXISTS category_id INT DEFAULT NULL");

// Admin user
$check = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM users WHERE username='admin'"));
if (!$check) {
    $hash = password_hash('admin123', PASSWORD_DEFAULT);
    $h = mysqli_real_escape_string($conn, $hash);
    mysqli_query($conn, "INSERT INTO users (username,email,password,role) VALUES ('admin','admin@blog.com','$h','admin')")
        ? $messages[] = "✅ Admin created — <strong>admin / admin123</strong>"
        : $errors[]    = "❌ Admin: ".mysqli_error($conn);
    $admin_id = mysqli_insert_id($conn);
} else {
    $messages[] = "ℹ️ Admin already exists.";
    $admin_id = $check['id'];
}

// Default categories
$default_cats = [
    ['Technology', 'technology'],
    ['Lifestyle',  'lifestyle'],
    ['Travel',     'travel'],
    ['Education',  'education'],
    ['Health',     'health'],
    ['Business',   'business'],
    ['Science',    'science'],
    ['Sports',     'sports'],
];
$cat_count = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM categories"))['c'];
if ($cat_count == 0) {
    foreach ($default_cats as $cat) {
        $n = mysqli_real_escape_string($conn, $cat[0]);
        $s = mysqli_real_escape_string($conn, $cat[1]);
        mysqli_query($conn, "INSERT INTO categories (name,slug) VALUES ('$n','$s')");
    }
    $messages[] = "✅ Default categories added (" . count($default_cats) . " categories).";
} else {
    $messages[] = "ℹ️ Categories already exist.";
}

// Sample posts
$cnt = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM posts"))['c'];
if ($cnt == 0 && $admin_id) {
    $tech_id = mysqli_fetch_assoc(mysqli_query($conn,"SELECT id FROM categories WHERE slug='technology'"))['id'] ?? 'NULL';
    $life_id = mysqli_fetch_assoc(mysqli_query($conn,"SELECT id FROM categories WHERE slug='lifestyle'"))['id']  ?? 'NULL';
    $sample = [
        ["Welcome to BlogSite!", "This is the first post on BlogSite!\n\nBlogSite is a platform where authors share thoughts and ideas. Register as an Author to start writing, or browse as a Viewer to read content.", $tech_id],
        ["How to Get Started",   "Getting started is easy:\n\n1. Register and choose Author or Viewer role\n2. Authors submit posts for admin approval\n3. Approved posts are published for all readers\n4. Use categories to organize and find content easily!", $life_id]
    ];
    foreach ($sample as $p) {
        $t  = mysqli_real_escape_string($conn, $p[0]);
        $c  = mysqli_real_escape_string($conn, $p[1]);
        $cid = (int)$p[2];
        mysqli_query($conn, "INSERT INTO posts (title,content,author_id,category_id,status,approval_status) VALUES ('$t','$c',$admin_id,$cid,'published','approved')");
    }
    $messages[] = "✅ Sample posts added.";
}

foreach ($messages as $m) echo "<div class='alert alert-success py-2'>$m</div>";
foreach ($errors   as $e) echo "<div class='alert alert-danger py-2'>$e</div>";
?>
<?php if (empty($errors)): ?>
<div class="alert alert-info mt-2">
    🎉 <strong>Setup complete!</strong> Login: <code>admin</code> / <code>admin123</code><br>
    <small class="text-muted">⚠️ Delete setup.php after use!</small>
</div>
<a href="login.php" class="btn btn-primary w-100 mt-1">Go to Login →</a>
<?php endif; ?>
</div></div>
</body></html>
