<?php
// admin/return_book.php — Process book returns
require_once '../includes/auth.php';
require_once '../config/db.php';
requireAdmin();

$pageTitle = 'Return Book';
$cssPath   = '../css/style.css';
$jsPath    = '../js/script.js';
$rootPath  = '../';
$adminPath = '';

$msg = $err = '';
$issue = null;

// ── Pre-load issue if id is provided (from issued_list link) ──
$preloadId = (int)($_GET['issue_id'] ?? 0);
if ($preloadId) {
    $issue = $conn->query("
        SELECT ib.*, b.title AS book_title, b.author AS book_author, u.name AS user_name, u.email AS user_email
        FROM issued_books ib
        JOIN books b ON ib.book_id = b.id
        JOIN users u ON ib.user_id = u.id
        WHERE ib.id=$preloadId AND ib.status='issued'
    ")->fetch_assoc();
}

// ── Handle return form ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $issueId    = (int)$_POST['issue_id'];
    $returnDate = trim($_POST['return_date'] ?? date('Y-m-d'));
    $fine       = floatval($_POST['fine'] ?? 0);

    $stmt_check = $conn->prepare("SELECT * FROM issued_books WHERE id=? AND status='issued'");
    $stmt_check->bind_param('i', $issueId);
    $stmt_check->execute();
    $rec = $stmt_check->get_result()->fetch_assoc();
    $stmt_check->close();
    if (!$rec) {
        $err = 'Issue record not found or already returned.';
    } elseif ($returnDate < $rec['issue_date']) {
        $err = 'Return date cannot be before the issue date (' . date('d M Y', strtotime($rec['issue_date'])) . ').';
    } else {
        // Recalculate fine server-side (₹1/day after due date) — never trust client value
        $daysLate = max(0, (int)((strtotime($returnDate) - strtotime($rec['due_date'])) / 86400));
        $fine = $daysLate * 1.00;

        // Mark as returned
        $stmt = $conn->prepare("UPDATE issued_books SET status='returned', return_date=?, fine=? WHERE id=?");
        $stmt->bind_param('sdi', $returnDate, $fine, $issueId);
        if ($stmt->execute()) {
            // Restore book availability
            $conn->query("UPDATE books SET available = available + 1 WHERE id={$rec['book_id']}");
            $msg = 'Book returned successfully!' . ($fine > 0 ? " Fine collected: ₹$fine" : '');
            $issue = null;
        } else {
            $err = 'Return processing failed.';
        }
        $stmt->close();
    }
}

// Issued books list for search dropdown
$issuedList = $conn->query("
    SELECT ib.id, b.title, u.name, u.email, ib.due_date
    FROM issued_books ib
    JOIN books b ON ib.book_id = b.id
    JOIN users u ON ib.user_id = u.id
    WHERE ib.status='issued'
    ORDER BY ib.due_date ASC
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

<div class="lms-sidebar d-none d-lg-block">
    <div class="sidebar-section">Main</div>
    <nav class="sidebar-nav">
        <a href="dashboard.php" class="nav-link"><i class="bi bi-speedometer2"></i> Dashboard</a>
        <div class="sidebar-section">Books</div>
        <a href="books.php"    class="nav-link"><i class="bi bi-journals"></i> All Books</a>
        <a href="add_book.php" class="nav-link"><i class="bi bi-plus-circle"></i> Add Book</a>
        <div class="sidebar-section">Circulation</div>
        <a href="issue_book.php"   class="nav-link"><i class="bi bi-arrow-right-circle"></i> Issue Book</a>
        <a href="issued_list.php"  class="nav-link"><i class="bi bi-list-check"></i> Issued List</a>
        <a href="return_book.php"  class="nav-link active"><i class="bi bi-arrow-left-circle"></i> Return Book</a>
        <a href="requests.php"     class="nav-link"><i class="bi bi-bell"></i> Requests</a>
        <div class="sidebar-section">Users</div>
        <a href="manage_users.php" class="nav-link"><i class="bi bi-people"></i> Manage Users</a>
    </nav>
</div>

<div class="with-sidebar">
    <div class="page-hero">
        <div class="container-fluid px-4">
            <h1><i class="bi bi-arrow-left-circle me-2"></i>Return Book</h1>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Return Book</li>
            </ol></nav>
        </div>
    </div>

    <div class="container-fluid px-4 pb-5">
        <?php if ($msg): ?><div class="alert alert-success auto-dismiss"><i class="bi bi-check-circle me-2"></i><?php echo $msg; ?></div><?php endif; ?>
        <?php if ($err): ?><div class="alert alert-danger auto-dismiss"><i class="bi bi-exclamation-circle me-2"></i><?php echo $err; ?></div><?php endif; ?>

        <div class="row g-4">
            <!-- Return Form -->
            <div class="col-lg-6">
                <div class="lms-form-card">
                    <h5 class="mb-4"><i class="bi bi-arrow-left-circle text-gold me-2"></i>Process Return</h5>

                    <?php if (!$issue): ?>
                    <!-- Step 1: Select issue record -->
                    <div class="mb-3">
                        <label class="form-label">Select Issued Record</label>
                        <select class="form-select" id="issueSelect" onchange="loadIssue(this.value)">
                            <option value="">-- Select a book to return --</option>
                            <?php while ($row = $issuedList->fetch_assoc()): ?>
                                <option value="<?php echo $row['id']; ?>">
                                    <?php echo htmlspecialchars($row['title']); ?> → <?php echo htmlspecialchars($row['name']); ?>
                                    (Due: <?php echo date('d M Y', strtotime($row['due_date'])); ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                        <div class="form-text">Select to auto-load return form</div>
                    </div>
                    <p class="text-muted small">Or <a href="issued_list.php">go to Issued List</a> and click the return button.</p>
                    <?php else: ?>
                    <!-- Return form for pre-loaded issue -->
                    <div class="alert alert-info mb-3">
                        <strong><?php echo htmlspecialchars($issue['book_title']); ?></strong><br>
                        <small>Issued to: <?php echo htmlspecialchars($issue['user_name']); ?> (<?php echo htmlspecialchars($issue['user_email']); ?>)</small><br>
                        <small>Issue Date: <?php echo date('d M Y', strtotime($issue['issue_date'])); ?> | Due: <strong id="due_date_display"><?php echo date('Y-m-d', strtotime($issue['due_date'])); ?></strong></small>
                    </div>
                    <form method="POST" action="return_book.php">
                        <input type="hidden" name="issue_id" value="<?php echo $issue['id']; ?>">
                        <div class="mb-3">
                            <label class="form-label">Return Date</label>
                            <input type="date" name="return_date" id="return_date" class="form-control"
                                   value="<?php echo date('Y-m-d'); ?>"
                                   max="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Late Fine</label>
                            <div class="input-group">
                                <span class="input-group-text">₹</span>
                                <input type="number" name="fine" id="fine_input" class="form-control" value="0" min="0" step="0.01" readonly title="Auto-calculated from return date">
                            </div>
                            <div class="form-text">
                                Auto-calculated: <span id="fine_display" class="fw-bold text-success">₹0.00 (no fine)</span>
                                <br><small>Fine rate: ₹1.00 per day after due date. Recalculated on server.</small>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-gold px-4">
                            <i class="bi bi-arrow-left-circle me-2"></i>Confirm Return
                        </button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Currently Issued Table -->
            <div class="col-lg-6">
                <div class="lms-card">
                    <div class="card-header"><i class="bi bi-clock me-2"></i>Pending Returns</div>
                    <div class="table-responsive">
                        <?php
                        $pending = $conn->query("
                            SELECT ib.id, b.title, u.name, ib.due_date,
                                   DATEDIFF(CURDATE(), ib.due_date) AS days_overdue
                            FROM issued_books ib
                            JOIN books b ON ib.book_id = b.id
                            JOIN users u ON ib.user_id = u.id
                            WHERE ib.status='issued'
                            ORDER BY ib.due_date ASC
                            LIMIT 15
                        ");
                        ?>
                        <table class="table table-hover mb-0" style="font-size:0.85rem;">
                            <thead style="background:var(--cream-dark);">
                                <tr>
                                    <th style="color:var(--navy);">Book</th>
                                    <th style="color:var(--navy);">User</th>
                                    <th style="color:var(--navy);">Due</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if ($pending->num_rows === 0): ?>
                                <tr><td colspan="4" class="text-center text-muted py-3">No pending returns.</td></tr>
                            <?php else: ?>
                                <?php while ($p = $pending->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars(substr($p['title'], 0, 25)) . (strlen($p['title']) > 25 ? '…' : ''); ?></td>
                                    <td><?php echo htmlspecialchars($p['name']); ?></td>
                                    <td class="<?php echo $p['days_overdue'] > 0 ? 'text-danger' : ''; ?>">
                                        <?php echo date('d M', strtotime($p['due_date'])); ?>
                                        <?php if ($p['days_overdue'] > 0): ?>
                                            <br><small class="badge-overdue"><?php echo $p['days_overdue']; ?>d late</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="return_book.php?issue_id=<?php echo $p['id']; ?>" class="btn btn-xs btn-outline-success btn-sm py-0 px-2">
                                            <i class="bi bi-arrow-left-circle"></i>
                                        </a>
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
</div>

<script>
function loadIssue(id) {
    if (id) window.location.href = 'return_book.php?issue_id=' + id;
}
</script>
<?php include '../includes/footer.php'; ?>
</body>
</html>
