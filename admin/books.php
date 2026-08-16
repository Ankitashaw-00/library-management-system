<?php
// admin/books.php — View, Search, Delete Books
require_once '../includes/auth.php';
require_once '../config/db.php';
requireAdmin();

$pageTitle = 'Manage Books';
$cssPath   = '../css/style.css';
$jsPath    = '../js/script.js';
$rootPath  = '../';
$adminPath = '';

$msg = $err = '';

// ── Handle delete book ──
if (isset($_GET['delete'])) {
    $deleteId = (int)$_GET['delete'];
    // Prevent delete if copies are issued
    $stmt = $conn->prepare("SELECT COUNT(*) AS c FROM issued_books WHERE book_id=? AND status='issued'");
    $stmt->bind_param('i', $deleteId);
    $stmt->execute();
    $issued_count = $stmt->get_result()->fetch_assoc()['c'];
    $stmt->close();
    if ($issued_count > 0) {
        $err = 'Cannot delete book — copies are currently issued.';
    } else {
        $stmt2 = $conn->prepare("DELETE FROM books WHERE id=?");
        $stmt2->bind_param('i', $deleteId);
        $stmt2->execute();
        $stmt2->close();
        $msg = 'Book deleted successfully.';
    }
}

// ── Search ──
$search = trim($_GET['search'] ?? '');
$where  = '';
if ($search !== '') {
    $s     = $conn->real_escape_string($search);
    $where = "WHERE title LIKE '%$s%' OR author LIKE '%$s%' OR isbn LIKE '%$s%' OR category LIKE '%$s%'";
}

$books = $conn->query("SELECT * FROM books $where ORDER BY added_at DESC");
$totalBookCount = $books ? $books->num_rows : 0;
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
        <a href="books.php"     class="nav-link active"><i class="bi bi-journals"></i> All Books</a>
        <a href="add_book.php"  class="nav-link"><i class="bi bi-plus-circle"></i> Add Book</a>
        <div class="sidebar-section">Circulation</div>
        <a href="issue_book.php"   class="nav-link"><i class="bi bi-arrow-right-circle"></i> Issue Book</a>
        <a href="issued_list.php"  class="nav-link"><i class="bi bi-list-check"></i> Issued List</a>
        <a href="return_book.php"  class="nav-link"><i class="bi bi-arrow-left-circle"></i> Return Book</a>
        <a href="requests.php"     class="nav-link"><i class="bi bi-bell"></i> Requests</a>
        <div class="sidebar-section">Users</div>
        <a href="manage_users.php" class="nav-link"><i class="bi bi-people"></i> Manage Users</a>
    </nav>
</div>

<div class="with-sidebar">
    <div class="page-hero">
        <div class="container-fluid px-4">
            <h1><i class="bi bi-journals me-2"></i>Manage Books</h1>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Books</li>
            </ol></nav>
        </div>
    </div>

    <div class="container-fluid px-4 pb-5">
        <?php if ($msg): ?><div class="alert alert-success auto-dismiss"><i class="bi bi-check-circle me-2"></i><?php echo $msg; ?></div><?php endif; ?>
        <?php if ($err): ?><div class="alert alert-danger auto-dismiss"><i class="bi bi-exclamation-circle me-2"></i><?php echo $err; ?></div><?php endif; ?>

        <!-- Search + Add -->
        <div class="d-flex flex-wrap gap-3 justify-content-between align-items-center mb-3">
            <form method="GET" class="d-flex search-bar" style="min-width:280px;">
                <input type="text" name="search" id="liveSearch" class="form-control" placeholder="Search title, author, ISBN..." value="<?php echo htmlspecialchars($search); ?>">
                <button class="btn btn-navy" type="submit"><i class="bi bi-search"></i></button>
                <?php if ($search): ?><a href="books.php" class="btn btn-outline-secondary ms-1">Clear</a><?php endif; ?>
            </form>
            <a href="add_book.php" class="btn btn-gold"><i class="bi bi-plus-lg me-2"></i>Add New Book</a>
        </div>

        <!-- Table -->
        <div class="lms-table">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Title</th>
                            <th>Author</th>
                            <th>Category</th>
                            <th>ISBN</th>
                            <th>Copies</th>
                            <th>Available</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($books->num_rows === 0): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">No books found.</td></tr>
                    <?php else: ?>
                        <?php $i = 1; while ($row = $books->fetch_assoc()): ?>
                        <tr>
                            <td class="text-muted"><?php echo $i++; ?></td>
                            <td><strong><?php echo htmlspecialchars($row['title']); ?></strong></td>
                            <td><?php echo htmlspecialchars($row['author']); ?></td>
                            <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($row['category'] ?? '—'); ?></span></td>
                            <td class="text-muted small"><?php echo htmlspecialchars($row['isbn'] ?? '—'); ?></td>
                            <td><?php echo $row['total_copies']; ?></td>
                            <td>
                                <?php if ($row['available'] > 0): ?>
                                    <span class="badge-available"><?php echo $row['available']; ?> Available</span>
                                <?php else: ?>
                                    <span class="badge-overdue">Out of Stock</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="edit_book.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="tooltip" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="books.php?delete=<?php echo $row['id']; ?>"
                                   class="btn btn-sm btn-outline-danger"
                                   data-confirm="Delete '<?php echo htmlspecialchars(addslashes($row['title'])); ?>'? This cannot be undone."
                                   data-bs-toggle="tooltip" title="Delete">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <p class="text-muted small mt-2">Total: <?php echo $totalBookCount; ?> book(s) found.</p>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
</body>
</html>
