<?php
// admin/manage_users.php — View, activate/deactivate, delete users
require_once '../includes/auth.php';
require_once '../config/db.php';
requireAdmin();

$pageTitle = 'Manage Users';
$cssPath   = '../css/style.css';
$jsPath    = '../js/script.js';
$rootPath  = '../';
$adminPath = '';

$msg = $err = '';

// ── Toggle user status ──
if (isset($_GET['toggle'])) {
    $uid = (int)$_GET['toggle'];
    $stmt = $conn->prepare("SELECT status FROM users WHERE id=? AND role='user'");
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $u = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($u) {
        $newStatus = ($u['status'] === 'active') ? 'inactive' : 'active';
        $stmt2 = $conn->prepare("UPDATE users SET status=? WHERE id=?");
        $stmt2->bind_param('si', $newStatus, $uid);
        $stmt2->execute();
        $stmt2->close();
        $msg = "User status updated to $newStatus.";
    }
}

// ── Delete user ──
if (isset($_GET['delete'])) {
    $uid = (int)$_GET['delete'];
    $stmt = $conn->prepare("SELECT COUNT(*) AS c FROM issued_books WHERE user_id=? AND status='issued'");
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $issued = $stmt->get_result()->fetch_assoc()['c'];
    $stmt->close();
    if ($issued > 0) {
        $err = 'Cannot delete user — they have books currently issued.';
    } else {
        $stmt2 = $conn->prepare("DELETE FROM users WHERE id=? AND role='user'");
        $stmt2->bind_param('i', $uid);
        $stmt2->execute();
        $stmt2->close();
        $msg = 'User deleted successfully.';
    }
}

// ── Search ──
$search = trim($_GET['search'] ?? '');
$where  = "WHERE role='user'";
if ($search) {
    $s     = $conn->real_escape_string($search);
    $where = "WHERE role='user' AND (name LIKE '%$s%' OR email LIKE '%$s%' OR phone LIKE '%$s%')";
}

$users = $conn->query("SELECT u.*, 
    (SELECT COUNT(*) FROM issued_books WHERE user_id=u.id AND status='issued') AS active_issues,
    (SELECT COUNT(*) FROM issued_books WHERE user_id=u.id) AS total_issues
    FROM users u $where ORDER BY u.created_at DESC");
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
        <a href="requests.php"     class="nav-link"><i class="bi bi-bell"></i> Requests</a>
        <div class="sidebar-section">Users</div>
        <a href="manage_users.php" class="nav-link active"><i class="bi bi-people"></i> Manage Users</a>
    </nav>
</div>

<div class="with-sidebar">
    <div class="page-hero">
        <div class="container-fluid px-4">
            <h1><i class="bi bi-people me-2"></i>Manage Users</h1>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Users</li>
            </ol></nav>
        </div>
    </div>

    <div class="container-fluid px-4 pb-5">
        <?php if ($msg): ?><div class="alert alert-success auto-dismiss"><i class="bi bi-check-circle me-2"></i><?php echo $msg; ?></div><?php endif; ?>
        <?php if ($err): ?><div class="alert alert-danger auto-dismiss"><i class="bi bi-exclamation-circle me-2"></i><?php echo $err; ?></div><?php endif; ?>

        <!-- Search bar -->
        <div class="d-flex gap-2 mb-3 flex-wrap justify-content-between">
            <form method="GET" class="d-flex search-bar" style="min-width:280px;">
                <input type="text" name="search" class="form-control" placeholder="Search name, email, phone..."
                       value="<?php echo htmlspecialchars($search); ?>">
                <button class="btn btn-navy"><i class="bi bi-search"></i></button>
                <?php if ($search): ?><a href="manage_users.php" class="btn btn-outline-secondary ms-1">Clear</a><?php endif; ?>
            </form>
            <span class="text-muted align-self-center small">Total: <?php echo $users->num_rows; ?> user(s)</span>
        </div>

        <div class="lms-table">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Registered</th>
                            <th>Active Issues</th>
                            <th>Total Issues</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($users->num_rows === 0): ?>
                        <tr><td colspan="9" class="text-center text-muted py-4">No users found.</td></tr>
                    <?php else: ?>
                        <?php $i = 1; while ($u = $users->fetch_assoc()): ?>
                        <tr>
                            <td class="text-muted"><?php echo $i++; ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center"
                                         style="width:34px;height:34px;background:var(--cream-dark);color:var(--navy);font-weight:700;font-size:0.9rem;flex-shrink:0;">
                                        <?php echo strtoupper(substr($u['name'], 0, 1)); ?>
                                    </div>
                                    <strong><?php echo htmlspecialchars($u['name']); ?></strong>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($u['email']); ?></td>
                            <td><?php echo htmlspecialchars($u['phone'] ?? '—'); ?></td>
                            <td class="small text-muted"><?php echo date('d M Y', strtotime($u['created_at'])); ?></td>
                            <td>
                                <?php if ($u['active_issues'] > 0): ?>
                                    <span class="badge-issued"><?php echo $u['active_issues']; ?></span>
                                <?php else: ?>
                                    <span class="text-muted">0</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $u['total_issues']; ?></td>
                            <td>
                                <?php if ($u['status'] === 'active'): ?>
                                    <span class="badge-available">Active</span>
                                <?php else: ?>
                                    <span class="badge-overdue">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="manage_users.php?toggle=<?php echo $u['id']; ?>"
                                   class="btn btn-sm btn-outline-warning me-1"
                                   data-bs-toggle="tooltip"
                                   title="<?php echo $u['status'] === 'active' ? 'Deactivate' : 'Activate'; ?>">
                                    <i class="bi bi-<?php echo $u['status'] === 'active' ? 'person-dash' : 'person-check'; ?>"></i>
                                </a>
                                <a href="manage_users.php?delete=<?php echo $u['id']; ?>"
                                   class="btn btn-sm btn-outline-danger"
                                   data-confirm="Delete user '<?php echo htmlspecialchars(addslashes($u['name'])); ?>'? This cannot be undone."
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
    </div>
</div>

<?php include '../includes/footer.php'; ?>
</body>
</html>
