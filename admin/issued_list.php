<?php
// admin/issued_list.php — View all issued books
require_once '../includes/auth.php';
require_once '../config/db.php';
requireAdmin();

$pageTitle = 'Issued Books';
$cssPath   = '../css/style.css';
$jsPath    = '../js/script.js';
$rootPath  = '../';
$adminPath = '';

// ── Filter ──
$filter = $_GET['filter'] ?? 'all';
$where  = '';
if ($filter === 'issued')   $where = "WHERE ib.status='issued'";
if ($filter === 'returned') $where = "WHERE ib.status='returned'";
if ($filter === 'overdue')  $where = "WHERE ib.status='issued' AND ib.due_date < CURDATE()";

$issued = $conn->query("
    SELECT ib.*, b.title AS book_title, b.author AS book_author,
           u.name AS user_name, u.email AS user_email
    FROM issued_books ib
    JOIN books b ON ib.book_id = b.id
    JOIN users u ON ib.user_id = u.id
    $where
    ORDER BY ib.issue_date DESC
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
        <a href="issued_list.php"  class="nav-link active"><i class="bi bi-list-check"></i> Issued List</a>
        <a href="return_book.php"  class="nav-link"><i class="bi bi-arrow-left-circle"></i> Return Book</a>
        <a href="requests.php"     class="nav-link"><i class="bi bi-bell"></i> Requests</a>
        <div class="sidebar-section">Users</div>
        <a href="manage_users.php" class="nav-link"><i class="bi bi-people"></i> Manage Users</a>
    </nav>
</div>

<div class="with-sidebar">
    <div class="page-hero">
        <div class="container-fluid px-4">
            <h1><i class="bi bi-list-check me-2"></i>Issued Books</h1>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Issued List</li>
            </ol></nav>
        </div>
    </div>

    <div class="container-fluid px-4 pb-5">
        <!-- Filter tabs -->
        <div class="d-flex gap-2 mb-3 flex-wrap">
            <a href="issued_list.php?filter=all"     class="btn btn-sm <?php echo $filter==='all'     ? 'btn-navy' : 'btn-outline-secondary'; ?>">All</a>
            <a href="issued_list.php?filter=issued"  class="btn btn-sm <?php echo $filter==='issued'  ? 'btn-navy' : 'btn-outline-secondary'; ?>">Currently Issued</a>
            <a href="issued_list.php?filter=returned"class="btn btn-sm <?php echo $filter==='returned'? 'btn-navy' : 'btn-outline-secondary'; ?>">Returned</a>
            <a href="issued_list.php?filter=overdue" class="btn btn-sm <?php echo $filter==='overdue' ? 'btn-navy' : 'btn-outline-secondary'; ?>">Overdue</a>
            <div class="ms-auto">
                <input type="text" id="liveSearch" class="form-control form-control-sm" placeholder="Search..." style="width:200px;">
            </div>
        </div>

        <div class="lms-table">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Book</th>
                            <th>Issued To</th>
                            <th>Issue Date</th>
                            <th>Due Date</th>
                            <th>Return Date</th>
                            <th>Fine (₹)</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($issued->num_rows === 0): ?>
                        <tr><td colspan="9" class="text-center text-muted py-4">No records found.</td></tr>
                    <?php else: ?>
                        <?php $i = 1; while ($row = $issued->fetch_assoc()): ?>
                        <?php
                            $isOverdue = ($row['status'] === 'issued' && strtotime($row['due_date']) < time());
                            $displayStatus = $isOverdue ? 'overdue' : $row['status'];
                        ?>
                        <tr>
                            <td class="text-muted"><?php echo $i++; ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($row['book_title']); ?></strong><br>
                                <small class="text-muted"><?php echo htmlspecialchars($row['book_author']); ?></small>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($row['user_name']); ?><br>
                                <small class="text-muted"><?php echo htmlspecialchars($row['user_email']); ?></small>
                            </td>
                            <td><?php echo date('d M Y', strtotime($row['issue_date'])); ?></td>
                            <td class="<?php echo $isOverdue ? 'text-danger fw-bold' : ''; ?>">
                                <?php echo date('d M Y', strtotime($row['due_date'])); ?>
                            </td>
                            <td><?php echo $row['return_date'] ? date('d M Y', strtotime($row['return_date'])) : '—'; ?></td>
                            <td><?php echo $row['fine'] > 0 ? '₹' . number_format($row['fine'], 2) : '—'; ?></td>
                            <td><span class="badge-<?php echo $displayStatus; ?>"><?php echo ucfirst($displayStatus); ?></span></td>
                            <td>
                                <?php if ($row['status'] === 'issued'): ?>
                                    <a href="return_book.php?issue_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-success" data-bs-toggle="tooltip" title="Process Return">
                                        <i class="bi bi-arrow-left-circle"></i>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted small">Returned</span>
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
