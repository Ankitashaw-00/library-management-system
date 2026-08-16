<?php
// admin/dashboard.php — Admin Dashboard with stats
require_once '../includes/auth.php';
require_once '../config/db.php';
requireAdmin();

$pageTitle  = 'Admin Dashboard';
$cssPath    = '../css/style.css';
$jsPath     = '../js/script.js';
$homePath   = '../index.php';
$adminPath  = '';
$rootPath   = '../';

// ── Fetch stats ──
$totalBooks   = $conn->query("SELECT COUNT(*) AS c FROM books")->fetch_assoc()['c'];
$totalUsers   = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role='user'")->fetch_assoc()['c'];
$totalIssued  = $conn->query("SELECT COUNT(*) AS c FROM issued_books WHERE status='issued'")->fetch_assoc()['c'];
$totalOverdue = $conn->query("SELECT COUNT(*) AS c FROM issued_books WHERE status='issued' AND due_date < CURDATE()")->fetch_assoc()['c'];

// ── Recent issues (last 10) ──
$recentIssues = $conn->query("
    SELECT ib.*, b.title AS book_title, u.name AS user_name, u.email AS user_email
    FROM issued_books ib
    JOIN books b ON ib.book_id = b.id
    JOIN users u ON ib.user_id = u.id
    ORDER BY ib.issue_date DESC
    LIMIT 10
");

// ── Recent book requests ──
$requests = $conn->query("
    SELECT br.*, b.title AS book_title, u.name AS user_name
    FROM book_requests br
    JOIN books b ON br.book_id = b.id
    JOIN users u ON br.user_id = u.id
    WHERE br.status = 'pending'
    ORDER BY br.request_date DESC
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> | LibraryMS</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<?php include '../includes/header.php'; ?>

<!-- Sidebar -->
<div class="lms-sidebar d-none d-lg-block">
    <div class="sidebar-section">Main</div>
    <nav class="sidebar-nav">
        <a href="dashboard.php" class="nav-link"><i class="bi bi-speedometer2"></i> Dashboard</a>
        <div class="sidebar-section">Books</div>
        <a href="books.php"     class="nav-link"><i class="bi bi-journals"></i> All Books</a>
        <a href="add_book.php"  class="nav-link"><i class="bi bi-plus-circle"></i> Add Book</a>
        <div class="sidebar-section">Circulation</div>
        <a href="issue_book.php"  class="nav-link"><i class="bi bi-arrow-right-circle"></i> Issue Book</a>
        <a href="issued_list.php" class="nav-link"><i class="bi bi-list-check"></i> Issued List</a>
        <a href="return_book.php" class="nav-link"><i class="bi bi-arrow-left-circle"></i> Return Book</a>
        <a href="requests.php"    class="nav-link"><i class="bi bi-bell"></i> Requests</a>
        <div class="sidebar-section">Users</div>
        <a href="manage_users.php" class="nav-link"><i class="bi bi-people"></i> Manage Users</a>
    </nav>
</div>

<div class="with-sidebar">
    <!-- Page Hero -->
    <div class="page-hero">
        <div class="container-fluid px-4">
            <h1><i class="bi bi-speedometer2 me-2"></i>Admin Dashboard</h1>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
                <li class="breadcrumb-item active">Dashboard</li>
            </ol></nav>
        </div>
    </div>

    <div class="container-fluid px-4 pb-5">
        <!-- Stat Cards -->
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="stat-card books">
                    <div class="stat-icon books"><i class="bi bi-journals"></i></div>
                    <div>
                        <div class="stat-value"><?php echo $totalBooks; ?></div>
                        <div class="stat-label">Total Books</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="stat-card users">
                    <div class="stat-icon users"><i class="bi bi-people"></i></div>
                    <div>
                        <div class="stat-value"><?php echo $totalUsers; ?></div>
                        <div class="stat-label">Registered Users</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="stat-card issued">
                    <div class="stat-icon issued"><i class="bi bi-arrow-right-circle"></i></div>
                    <div>
                        <div class="stat-value"><?php echo $totalIssued; ?></div>
                        <div class="stat-label">Currently Issued</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="stat-card overdue">
                    <div class="stat-icon overdue"><i class="bi bi-exclamation-triangle"></i></div>
                    <div>
                        <div class="stat-value"><?php echo $totalOverdue; ?></div>
                        <div class="stat-label">Overdue Books</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Recent Issues Table -->
            <div class="col-lg-8">
                <div class="lms-card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-list-check me-2"></i>Recent Issues</span>
                        <a href="issued_list.php" class="btn btn-sm btn-gold">View All</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead style="background:var(--cream-dark);">
                                <tr>
                                    <th style="color:var(--navy);">Book</th>
                                    <th style="color:var(--navy);">User</th>
                                    <th style="color:var(--navy);">Issue Date</th>
                                    <th style="color:var(--navy);">Due Date</th>
                                    <th style="color:var(--navy);">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if ($recentIssues->num_rows === 0): ?>
                                <tr><td colspan="5" class="text-center text-muted py-4">No books issued yet.</td></tr>
                            <?php else: ?>
                                <?php while ($row = $recentIssues->fetch_assoc()): ?>
                                <?php
                                    $isOverdue = ($row['status'] === 'issued' && strtotime($row['due_date']) < time());
                                    $status = $isOverdue ? 'overdue' : $row['status'];
                                ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($row['book_title']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($row['user_name']); ?></td>
                                    <td><?php echo date('d M Y', strtotime($row['issue_date'])); ?></td>
                                    <td><?php echo date('d M Y', strtotime($row['due_date'])); ?></td>
                                    <td><span class="badge-<?php echo $status; ?>"><?php echo ucfirst($status); ?></span></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Pending Requests + Quick Links -->
            <div class="col-lg-4">
                <!-- Pending Requests -->
                <div class="lms-card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-bell me-2"></i>Pending Requests</span>
                        <a href="requests.php" class="btn btn-sm btn-gold">Manage</a>
                    </div>
                    <div class="p-3">
                        <?php if ($requests->num_rows === 0): ?>
                            <p class="text-muted small text-center py-2">No pending requests.</p>
                        <?php else: ?>
                            <?php while ($req = $requests->fetch_assoc()): ?>
                            <div class="d-flex align-items-start gap-2 mb-2 pb-2 border-bottom">
                                <i class="bi bi-book text-gold mt-1"></i>
                                <div>
                                    <div class="small fw-600"><?php echo htmlspecialchars($req['book_title']); ?></div>
                                    <div class="text-muted" style="font-size:0.78rem;"><?php echo htmlspecialchars($req['user_name']); ?> — <span class="badge-pending">Pending</span></div>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="lms-card">
                    <div class="card-header"><i class="bi bi-lightning me-2"></i>Quick Actions</div>
                    <div class="p-3 d-grid gap-2">
                        <a href="add_book.php"      class="btn btn-navy btn-sm"><i class="bi bi-plus-lg me-2"></i>Add New Book</a>
                        <a href="issue_book.php"     class="btn btn-gold btn-sm"><i class="bi bi-arrow-right-circle me-2"></i>Issue a Book</a>
                        <a href="return_book.php"    class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left-circle me-2"></i>Process Return</a>
                        <a href="manage_users.php"   class="btn btn-outline-secondary btn-sm"><i class="bi bi-person-plus me-2"></i>Manage Users</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
</body>
</html>
