<?php
// includes/header.php — Common navbar (no <html>/<head> — each page has its own)
?>

<!-- ======= Top Navbar ======= -->
<nav class="navbar navbar-expand-lg lms-navbar">
    <div class="container-fluid px-4">
        <a class="navbar-brand lms-brand" href="<?php echo $homePath ?? '../index.php'; ?>">
            <i class="bi bi-book-half me-2"></i>LibraryMS
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarMain">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-1">
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                    <li class="nav-item"><a class="nav-link" href="<?php echo $adminPath ?? '../admin/'; ?>dashboard.php"><i class="bi bi-speedometer2 me-1"></i>Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?php echo $adminPath ?? '../admin/'; ?>books.php"><i class="bi bi-journals me-1"></i>Books</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?php echo $adminPath ?? '../admin/'; ?>issue_book.php"><i class="bi bi-arrow-right-circle me-1"></i>Issue Book</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?php echo $adminPath ?? '../admin/'; ?>issued_list.php"><i class="bi bi-list-check me-1"></i>Issued List</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?php echo $adminPath ?? '../admin/'; ?>manage_users.php"><i class="bi bi-people me-1"></i>Users</a></li>
                <?php elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'user'): ?>
                    <li class="nav-item"><a class="nav-link" href="<?php echo $userPath ?? '../user/'; ?>dashboard.php"><i class="bi bi-house me-1"></i>Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?php echo $userPath ?? '../user/'; ?>books.php"><i class="bi bi-search me-1"></i>Browse Books</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?php echo $userPath ?? '../user/'; ?>history.php"><i class="bi bi-clock-history me-1"></i>My History</a></li>
                <?php endif; ?>

                <?php if (isset($_SESSION['user_id'])): ?>
                    <li class="nav-item ms-2">
                        <div class="dropdown">
                            <button class="btn btn-outline-light btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                                <i class="bi bi-person-circle me-1"></i><?php echo htmlspecialchars($_SESSION['name']); ?>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><span class="dropdown-item-text text-muted small"><?php echo htmlspecialchars($_SESSION['email']); ?></span></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="<?php echo $rootPath ?? '../'; ?>logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                            </ul>
                        </div>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="btn btn-outline-light btn-sm me-2" href="<?php echo $rootPath ?? '../'; ?>login.php">Login</a></li>
                    <li class="nav-item"><a class="btn btn-accent btn-sm" href="<?php echo $rootPath ?? '../'; ?>register.php">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<!-- end navbar -->
