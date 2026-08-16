<?php
// index.php — Landing page
session_start();

// Redirect logged-in users to their dashboard
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: admin/dashboard.php'); exit;
    } else {
        header('Location: user/dashboard.php'); exit;
    }
}

$pageTitle = 'Welcome';
$cssPath   = 'css/style.css';
$homePath  = 'index.php';
$rootPath  = '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LibraryMS — Library Management System</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg lms-navbar">
    <div class="container-fluid px-4">
        <a class="navbar-brand lms-brand" href="index.php"><i class="bi bi-book-half me-2"></i>LibraryMS</a>
        <div class="ms-auto d-flex gap-2">
            <a href="login.php" class="btn btn-outline-light btn-sm">Login</a>
            <a href="register.php" class="btn btn-accent btn-sm">Register</a>
        </div>
    </div>
</nav>

<!-- Hero -->
<section class="hero-section">
    <div class="container">
        <span class="hero-badge"><i class="bi bi-stars me-1"></i>BCA Project — Library MS</span>
        <h1>Your Digital Library,<br>Simplified.</h1>
        <p>Browse thousands of books, track issues & returns, and manage your reading journey — all in one place.</p>
        <div class="d-flex gap-3 justify-content-center">
            <a href="register.php" class="btn btn-gold btn-lg px-4">Get Started <i class="bi bi-arrow-right ms-1"></i></a>
            <a href="login.php" class="btn btn-outline-light btn-lg px-4">Login</a>
        </div>
    </div>
</section>

<!-- Features -->
<section class="py-5">
    <div class="container">
        <h2 class="text-center mb-5">Everything You Need</h2>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="lms-card p-4 text-center h-100">
                    <div class="mb-3" style="font-size:2.5rem; color:var(--navy)"><i class="bi bi-search"></i></div>
                    <h5>Search & Browse</h5>
                    <p class="text-muted small">Find books by title, author, or category instantly with our smart search.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="lms-card p-4 text-center h-100">
                    <div class="mb-3" style="font-size:2.5rem; color:var(--gold)"><i class="bi bi-arrow-left-right"></i></div>
                    <h5>Issue & Return</h5>
                    <p class="text-muted small">Seamlessly request books and manage your borrowing history.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="lms-card p-4 text-center h-100">
                    <div class="mb-3" style="font-size:2.5rem; color:#2d6a4f"><i class="bi bi-bar-chart-line"></i></div>
                    <h5>Admin Dashboard</h5>
                    <p class="text-muted small">Complete admin control — manage books, users, issues, and reports.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<footer class="lms-footer">
    <div class="container text-center py-3">
        <small>&copy; <?php echo date('Y'); ?> LibraryMS — BCA Library Management Project</small>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/script.js"></script>
</body>
</html>
