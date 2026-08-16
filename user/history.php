<?php
// user/history.php — Full borrowing history for logged-in user
require_once '../includes/auth.php';
require_once '../config/db.php';
requireUser();

$pageTitle = 'My Borrow History';
$cssPath   = '../css/style.css';
$jsPath    = '../js/script.js';
$rootPath  = '../';
$userPath  = '';

$uid = $_SESSION['user_id'];
$msg = $err = '';

// ── Cancel a pending book request ──
if (isset($_GET['cancel_request'])) {
    $reqId = (int)$_GET['cancel_request'];
    $stmt  = $conn->prepare("DELETE FROM book_requests WHERE id=? AND user_id=? AND status='pending'");
    $stmt->bind_param('ii', $reqId, $uid);
    $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();
    $msg = $affected > 0 ? 'Request cancelled successfully.' : 'Could not cancel request.';
}

// ── Filter ──
$filter = $_GET['filter'] ?? 'all';
$where  = "WHERE ib.user_id=$uid";
if ($filter === 'issued')   $where .= " AND ib.status='issued'";
if ($filter === 'returned') $where .= " AND ib.status='returned'";
if ($filter === 'overdue')  $where .= " AND ib.status='issued' AND ib.due_date < CURDATE()";

$history = $conn->query("
    SELECT ib.*, b.title, b.author, b.category,
           DATEDIFF(CURDATE(), ib.due_date) AS days_overdue
    FROM issued_books ib
    JOIN books b ON ib.book_id = b.id
    $where
    ORDER BY ib.issue_date DESC
");

// ── Summary counts ──
$totalBorrowed = $conn->query("SELECT COUNT(*) AS c FROM issued_books WHERE user_id=$uid")->fetch_assoc()['c'];
$totalFine     = $conn->query("SELECT COALESCE(SUM(fine),0) AS f FROM issued_books WHERE user_id=$uid")->fetch_assoc()['f'];

// ── Pending requests ──
$pendingReqs = $conn->query("
    SELECT br.*, b.title, b.author
    FROM book_requests br
    JOIN books b ON br.book_id = b.id
    WHERE br.user_id=$uid
    ORDER BY br.request_date DESC
    LIMIT 10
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
        <h1><i class="bi bi-clock-history me-2"></i>My Borrow History</h1>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item active">History</li>
        </ol></nav>
    </div>
</div>

<main>
<div class="container pb-5">

    <?php if ($msg): ?><div class="alert alert-success auto-dismiss"><i class="bi bi-check-circle me-2"></i><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-danger auto-dismiss"><i class="bi bi-exclamation-circle me-2"></i><?php echo htmlspecialchars($err); ?></div><?php endif; ?>

    <!-- Summary -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-card books">
                <div class="stat-icon books"><i class="bi bi-journals"></i></div>
                <div><div class="stat-value"><?php echo $totalBorrowed; ?></div><div class="stat-label">Total Borrowed</div></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card overdue">
                <div class="stat-icon overdue"><i class="bi bi-currency-rupee"></i></div>
                <div><div class="stat-value">₹<?php echo number_format($totalFine, 0); ?></div><div class="stat-label">Total Fine Paid</div></div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Issue History -->
        <div class="col-lg-8">
            <div class="d-flex gap-2 mb-3 flex-wrap align-items-center justify-content-between">
                <div class="d-flex gap-2 flex-wrap">
                    <a href="history.php?filter=all"      class="btn btn-sm <?php echo $filter==='all'      ? 'btn-navy' : 'btn-outline-secondary'; ?>">All</a>
                    <a href="history.php?filter=issued"   class="btn btn-sm <?php echo $filter==='issued'   ? 'btn-navy' : 'btn-outline-secondary'; ?>">Issued</a>
                    <a href="history.php?filter=returned" class="btn btn-sm <?php echo $filter==='returned' ? 'btn-navy' : 'btn-outline-secondary'; ?>">Returned</a>
                    <a href="history.php?filter=overdue"  class="btn btn-sm <?php echo $filter==='overdue'  ? 'btn-navy' : 'btn-outline-secondary'; ?>">Overdue</a>
                </div>
                <button class="btn btn-sm btn-outline-secondary no-print" data-action="print">
                    <i class="bi bi-printer me-1"></i>Print
                </button>
            </div>

            <div class="lms-table">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Book</th>
                                <th>Issue Date</th>
                                <th>Due Date</th>
                                <th>Return Date</th>
                                <th>Fine</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($history->num_rows === 0): ?>
                            <tr><td colspan="7" class="text-center text-muted py-4">No records found.</td></tr>
                        <?php else: ?>
                            <?php $i = 1; while ($row = $history->fetch_assoc()): ?>
                            <?php
                                $overdue = ($row['status'] === 'issued' && $row['days_overdue'] > 0);
                                $badge   = $overdue ? 'overdue' : $row['status'];
                            ?>
                            <tr>
                                <td class="text-muted"><?php echo $i++; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($row['title']); ?></strong><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($row['author']); ?></small>
                                </td>
                                <td class="small"><?php echo date('d M Y', strtotime($row['issue_date'])); ?></td>
                                <td class="small <?php echo $overdue ? 'text-danger fw-bold' : ''; ?>">
                                    <?php echo date('d M Y', strtotime($row['due_date'])); ?>
                                    <?php if ($overdue): ?>
                                        <br><small class="badge-overdue"><?php echo $row['days_overdue']; ?>d late</small>
                                    <?php endif; ?>
                                </td>
                                <td class="small">
                                    <?php echo $row['return_date'] ? date('d M Y', strtotime($row['return_date'])) : '—'; ?>
                                </td>
                                <td>
                                    <?php echo $row['fine'] > 0 ? '<span class="text-danger">₹' . number_format($row['fine'],2) . '</span>' : '—'; ?>
                                </td>
                                <td><span class="badge-<?php echo $badge; ?>"><?php echo ucfirst($badge); ?></span></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Requests History -->
        <div class="col-lg-4">
            <div class="lms-card">
                <div class="card-header"><i class="bi bi-bell me-2"></i>My Requests</div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0" style="font-size:0.85rem;">
                        <thead style="background:var(--cream-dark);">
                            <tr>
                                <th style="color:var(--navy);">Book</th>
                                <th style="color:var(--navy);">Date</th>
                                <th style="color:var(--navy);">Status / Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($pendingReqs->num_rows === 0): ?>
                            <tr><td colspan="3" class="text-center text-muted py-3">No requests made.</td></tr>
                        <?php else: ?>
                            <?php while ($r = $pendingReqs->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <strong style="font-size:0.82rem;"><?php echo htmlspecialchars(substr($r['title'],0,22)) . (strlen($r['title'])>22?'…':''); ?></strong><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($r['author']); ?></small>
                                </td>
                                <td class="small text-muted"><?php echo date('d M', strtotime($r['request_date'])); ?></td>
                                <td>
                                    <span class="badge-<?php echo $r['status']; ?>"><?php echo ucfirst($r['status']); ?></span>
                                    <?php if ($r['status'] === 'pending'): ?>
                                        <br><a href="history.php?cancel_request=<?php echo $r['id']; ?>"
                                               class="small text-danger"
                                               data-confirm="Cancel this request?">Cancel</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
</main>

<?php include '../includes/footer.php'; ?>
</body>
</html>
