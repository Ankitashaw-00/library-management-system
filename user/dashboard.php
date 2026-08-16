<?php
// user/dashboard.php — Student/Member Dashboard
require_once '../includes/auth.php';
require_once '../config/db.php';
requireUser();

$pageTitle = 'My Dashboard';
$cssPath   = '../css/style.css';
$jsPath    = '../js/script.js';
$rootPath  = '../';
$userPath  = '';

$uid = $_SESSION['user_id'];

// ── User stats ──
$activeIssued = $conn->query("SELECT COUNT(*) AS c FROM issued_books WHERE user_id=$uid AND status='issued'")->fetch_assoc()['c'];
$totalIssued  = $conn->query("SELECT COUNT(*) AS c FROM issued_books WHERE user_id=$uid")->fetch_assoc()['c'];
$returned     = $conn->query("SELECT COUNT(*) AS c FROM issued_books WHERE user_id=$uid AND status='returned'")->fetch_assoc()['c'];
$pendingReqs  = $conn->query("SELECT COUNT(*) AS c FROM book_requests WHERE user_id=$uid AND status='pending'")->fetch_assoc()['c'];

// ── Currently issued books ──
$issued = $conn->query("
    SELECT ib.*, b.title, b.author, b.category,
           DATEDIFF(ib.due_date, CURDATE()) AS days_left
    FROM issued_books ib
    JOIN books b ON ib.book_id = b.id
    WHERE ib.user_id=$uid AND ib.status='issued'
    ORDER BY ib.due_date ASC
");

// ── Recently returned ──
$recent = $conn->query("
    SELECT ib.*, b.title, b.author
    FROM issued_books ib
    JOIN books b ON ib.book_id = b.id
    WHERE ib.user_id=$uid AND ib.status='returned'
    ORDER BY ib.return_date DESC LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> | LibraryMS</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<?php include '../includes/header.php'; ?>

<div class="page-hero">
    <div class="container">
        <h1><i class="bi bi-house me-2"></i>Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?>!</h1>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
            <li class="breadcrumb-item active">My Dashboard</li>
        </ol></nav>
    </div>
</div>

<main>
<div class="container pb-5">
    <!-- Stats Row -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-card issued">
                <div class="stat-icon issued"><i class="bi bi-book-fill"></i></div>
                <div><div class="stat-value"><?php echo $activeIssued; ?></div><div class="stat-label">Currently Issued</div></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card books">
                <div class="stat-icon books"><i class="bi bi-journals"></i></div>
                <div><div class="stat-value"><?php echo $totalIssued; ?></div><div class="stat-label">Total Borrowed</div></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card users">
                <div class="stat-icon users"><i class="bi bi-check-circle"></i></div>
                <div><div class="stat-value"><?php echo $returned; ?></div><div class="stat-label">Returned</div></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card overdue">
                <div class="stat-icon overdue"><i class="bi bi-hourglass-split"></i></div>
                <div><div class="stat-value"><?php echo $pendingReqs; ?></div><div class="stat-label">Pending Requests</div></div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Currently Issued -->
        <div class="col-lg-8">
            <div class="lms-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-book-fill me-2"></i>My Issued Books</span>
                    <a href="history.php" class="btn btn-sm btn-gold">Full History</a>
                </div>
                <?php if ($issued->num_rows === 0): ?>
                    <div class="p-4 text-center text-muted">
                        <i class="bi bi-book" style="font-size:2.5rem;opacity:0.3;"></i>
                        <p class="mt-2">You have no books currently issued.</p>
                        <a href="books.php" class="btn btn-gold btn-sm">Browse Books</a>
                    </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead style="background:var(--cream-dark);">
                            <tr>
                                <th style="color:var(--navy);">Book</th>
                                <th style="color:var(--navy);">Issue Date</th>
                                <th style="color:var(--navy);">Due Date</th>
                                <th style="color:var(--navy);">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php while ($row = $issued->fetch_assoc()): ?>
                        <?php $overdue = $row['days_left'] < 0; ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($row['title']); ?></strong><br>
                                <small class="text-muted"><?php echo htmlspecialchars($row['author']); ?></small>
                            </td>
                            <td class="small"><?php echo date('d M Y', strtotime($row['issue_date'])); ?></td>
                            <td class="<?php echo $overdue ? 'text-danger fw-bold' : ''; ?> small">
                                <?php echo date('d M Y', strtotime($row['due_date'])); ?>
                                <?php if ($overdue): ?>
                                    <br><small class="badge-overdue"><?php echo abs($row['days_left']); ?>d overdue</small>
                                <?php elseif ($row['days_left'] <= 3): ?>
                                    <br><small class="badge-pending">Due soon (<?php echo $row['days_left']; ?>d)</small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($overdue): ?>
                                    <span class="badge-overdue">Overdue</span>
                                <?php else: ?>
                                    <span class="badge-issued">Issued</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Sidebar: Quick Links + Recently Returned -->
        <div class="col-lg-4">
            <!-- Quick Links -->
            <div class="lms-card mb-4">
                <div class="card-header"><i class="bi bi-lightning me-2"></i>Quick Links</div>
                <div class="p-3 d-grid gap-2">
                    <a href="books.php"   class="btn btn-navy btn-sm"><i class="bi bi-search me-2"></i>Browse & Search Books</a>
                    <a href="history.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-clock-history me-2"></i>My Borrow History</a>
                </div>
            </div>

            <!-- Recently Returned -->
            <div class="lms-card">
                <div class="card-header"><i class="bi bi-check2-circle me-2"></i>Recently Returned</div>
                <div class="p-3">
                    <?php if ($recent->num_rows === 0): ?>
                        <p class="text-muted small text-center">No returned books yet.</p>
                    <?php else: ?>
                        <?php while ($r = $recent->fetch_assoc()): ?>
                        <div class="d-flex gap-2 mb-2 pb-2 border-bottom">
                            <i class="bi bi-check-circle-fill text-success mt-1" style="font-size:0.9rem;"></i>
                            <div>
                                <div class="small fw-600"><?php echo htmlspecialchars($r['title']); ?></div>
                                <div class="text-muted" style="font-size:0.76rem;">
                                    Returned: <?php echo $r['return_date'] ? date('d M Y', strtotime($r['return_date'])) : '—'; ?>
                                    <?php if ($r['fine'] > 0): ?>
                                        · <span class="text-danger">Fine: ₹<?php echo number_format($r['fine'],2); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
</main>

<?php include '../includes/footer.php'; ?>
</body>
</html>
