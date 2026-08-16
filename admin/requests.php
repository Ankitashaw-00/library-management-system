<?php
// admin/requests.php — Manage user book requests
require_once '../includes/auth.php';
require_once '../config/db.php';
requireAdmin();

$pageTitle = 'Book Requests';
$cssPath   = '../css/style.css';
$jsPath    = '../js/script.js';
$rootPath  = '../';
$adminPath = '';

$msg = $err = '';

// ── Approve request: auto-issue the book ──
if (isset($_GET['approve'])) {
    $reqId = (int)$_GET['approve'];
    $req   = $conn->query("SELECT * FROM book_requests WHERE id=$reqId AND status='pending'")->fetch_assoc();
    if ($req) {
        $book = $conn->query("SELECT * FROM books WHERE id={$req['book_id']}")->fetch_assoc();
        // Check user doesn't already have this book issued
        $dup_stmt = $conn->prepare("SELECT id FROM issued_books WHERE book_id=? AND user_id=? AND status='issued'");
        $dup_stmt->bind_param('ii', $req['book_id'], $req['user_id']);
        $dup_stmt->execute();
        $already_issued = $dup_stmt->get_result()->num_rows > 0;
        $dup_stmt->close();

        if ($book && $book['available'] > 0 && !$already_issued) {
            $issueDate = date('Y-m-d');
            $dueDate   = date('Y-m-d', strtotime('+14 days'));
            $adminId   = $_SESSION['user_id'];
            $stmt = $conn->prepare("INSERT INTO issued_books (book_id, user_id, issued_by, issue_date, due_date) VALUES (?,?,?,?,?)");
            $stmt->bind_param('iiiss', $req['book_id'], $req['user_id'], $adminId, $issueDate, $dueDate);
            $stmt->execute(); $stmt->close();
            $conn->query("UPDATE books SET available=available-1 WHERE id={$req['book_id']}");
            $conn->query("UPDATE book_requests SET status='approved' WHERE id=$reqId");
            $msg = 'Request approved and book issued (due: ' . date('d M Y', strtotime($dueDate)) . ').';
        } elseif ($already_issued) {
            $err = 'This user already has a copy of this book currently issued.';
        } else {
            $err = 'No copies available to approve this request.';
        }
    }
}

// ── Reject request ──
if (isset($_GET['reject'])) {
    $reqId = (int)$_GET['reject'];
    $conn->query("UPDATE book_requests SET status='rejected' WHERE id=$reqId");
    $msg = 'Request rejected.';
}

$requests = $conn->query("
    SELECT br.*, b.title AS book_title, b.available, u.name AS user_name, u.email
    FROM book_requests br
    JOIN books b ON br.book_id = b.id
    JOIN users u ON br.user_id = u.id
    ORDER BY FIELD(br.status,'pending','approved','rejected'), br.request_date DESC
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
        <a href="dashboard.php"  class="nav-link"><i class="bi bi-speedometer2"></i> Dashboard</a>
        <div class="sidebar-section">Books</div>
        <a href="books.php"      class="nav-link"><i class="bi bi-journals"></i> All Books</a>
        <a href="add_book.php"   class="nav-link"><i class="bi bi-plus-circle"></i> Add Book</a>
        <div class="sidebar-section">Circulation</div>
        <a href="issue_book.php"   class="nav-link"><i class="bi bi-arrow-right-circle"></i> Issue Book</a>
        <a href="issued_list.php"  class="nav-link"><i class="bi bi-list-check"></i> Issued List</a>
        <a href="return_book.php"  class="nav-link"><i class="bi bi-arrow-left-circle"></i> Return Book</a>
        <a href="requests.php"     class="nav-link active"><i class="bi bi-bell"></i> Requests</a>
        <div class="sidebar-section">Users</div>
        <a href="manage_users.php" class="nav-link"><i class="bi bi-people"></i> Manage Users</a>
    </nav>
</div>

<div class="with-sidebar">
    <div class="page-hero">
        <div class="container-fluid px-4">
            <h1><i class="bi bi-bell me-2"></i>Book Requests</h1>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Requests</li>
            </ol></nav>
        </div>
    </div>

    <div class="container-fluid px-4 pb-5">
        <?php if ($msg): ?><div class="alert alert-success auto-dismiss"><i class="bi bi-check-circle me-2"></i><?php echo $msg; ?></div><?php endif; ?>
        <?php if ($err): ?><div class="alert alert-danger auto-dismiss"><i class="bi bi-exclamation-circle me-2"></i><?php echo $err; ?></div><?php endif; ?>

        <div class="lms-table">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Book</th>
                            <th>Requested By</th>
                            <th>Request Date</th>
                            <th>Availability</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($requests->num_rows === 0): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">No book requests yet.</td></tr>
                    <?php else: ?>
                        <?php $i = 1; while ($r = $requests->fetch_assoc()): ?>
                        <tr>
                            <td class="text-muted"><?php echo $i++; ?></td>
                            <td><strong><?php echo htmlspecialchars($r['book_title']); ?></strong></td>
                            <td>
                                <?php echo htmlspecialchars($r['user_name']); ?><br>
                                <small class="text-muted"><?php echo htmlspecialchars($r['email']); ?></small>
                            </td>
                            <td class="small"><?php echo date('d M Y, h:i A', strtotime($r['request_date'])); ?></td>
                            <td>
                                <?php if ($r['available'] > 0): ?>
                                    <span class="badge-available"><?php echo $r['available']; ?> copies</span>
                                <?php else: ?>
                                    <span class="badge-overdue">Unavailable</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge-<?php echo $r['status']; ?>"><?php echo ucfirst($r['status']); ?></span></td>
                            <td>
                                <?php if ($r['status'] === 'pending'): ?>
                                    <a href="requests.php?approve=<?php echo $r['id']; ?>"
                                       class="btn btn-sm btn-outline-success me-1"
                                       <?php echo $r['available'] < 1 ? 'disabled title="No copies available"' : 'data-confirm="Approve and issue this book?"'; ?>>
                                        <i class="bi bi-check-lg"></i> Approve
                                    </a>
                                    <a href="requests.php?reject=<?php echo $r['id']; ?>"
                                       class="btn btn-sm btn-outline-danger"
                                       data-confirm="Reject this request?">
                                        <i class="bi bi-x-lg"></i> Reject
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted small">—</span>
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

<?php include '../includes/footer.php'; ?>
</body>
</html>
