<?php
// ============================================================
// config/db.php — Database connection configuration
// Author: Surojit Singha
// ============================================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // Change if your MySQL user is different
define('DB_PASS', '');            // Change to your MySQL password
define('DB_NAME', 'library_db');

// Create connection using MySQLi
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die('<div style="font-family:sans-serif;color:red;padding:20px;">
        <strong>Database Connection Failed:</strong> ' . $conn->connect_error . '
        <br><small>Check config/db.php credentials.</small>
        </div>');
}

// Set charset to UTF-8
$conn->set_charset('utf8mb4');
?>
