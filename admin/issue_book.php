<?php
// admin/issue_book.php — Issue a book to a user
require_once '../includes/auth.php';
require_once '../config/db.php';
requireAdmin();

$pageTitle = 'Issue Book';
$cssPath   = '../css/style.css';
$jsPath    = '../js/script.js';
$rootPath  = '../';
$adminPath = '';

$msg = $err = '';

// ── Handle issue form submission ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bookId   = (int)($_POST['book_id']   ?? 0);
    $userId   = (int)($_POST['user_id']   ?? 0);
    $issueDate= date('Y-m-d'); // Always use server date — never trust client
    $dueDate  = trim($_POST['due_date']   ?? '');
    $adminId  = $_SESSION['user_id'];

    if (!$bookId || !$userId || !$dueDate) {
        $err = 'Please fill in all required fields.';
    } elseif ($dueDate <= $issueDate) {
        $err = 'Due date must be after today's date.';
    } else {
        // Check book availability
        $book = $conn->query("SELECT * FROM books WHERE id=$bookId")->fetch_assoc();
        if (!$book) {
            $err = 'Book not found.';
        } elseif ($book['available'] < 1) {
            $err = 'No copies available for this book.';
        } else {
            // Check user doesn't already have this book
            $dup = $conn->query("SELECT id FROM issued_books WHERE book_id=$bookId AND user_id=$userId AND status='issued'");
            if ($dup->num_rows > 0) {
                $err = 'This user already has a copy of this book.';
            } else {
                // Issue the book
                $stmt = $conn->prepare("INSERT INTO issued_books (book_id, user_id, issued_by, issue_date, due_date, status) VALUES (?,?,?,?,?,'issued')");
                $stmt->bind_param('iiiss', $bookId, $userId, $adminId, $issueDate, $dueDate);
                if ($stmt->execute()) {
                    // Decrement available count
                    $conn->query("UPDATE books SET available = available - 1 WHERE id=$bookId");
                    $msg = 'Book issued successfully!';
                } else {
                    $err = 'Issue failed: ' . $conn->error;
                }
                $stmt->close();
            }
        }
    }
}

// ── Load available books and users for dropdowns ──
$availableBooks = $conn->query("SELECT id, title, author, available FROM books WHERE available > 0 ORDER BY title");
$users = $conn->query("SELECT id, name, email FROM users WHERE role='user' AND status='active' ORDER BY name");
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
        <a href="issue_book.php"   class="nav-link active"><i class="bi bi-arrow-right-circle"></i> Issue Book</a>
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
            <h1><i class="bi bi-arrow-right-circle me-2"></i>Issue Book</h1>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Issue Book</li>
            </ol></nav>
        </div>
    </div>

    <div class="container-fluid px-4 pb-5">
        <?php if ($msg): ?><div class="alert alert-success auto-dismiss"><i class="bi bi-check-circle me-2"></i><?php echo $msg; ?> <a href="issued_list.php">View issued list →</a></div><?php endif; ?>
        <?php if ($err): ?><div class="alert alert-danger auto-dismiss"><i class="bi bi-exclamation-circle me-2"></i><?php echo $err; ?></div><?php endif; ?>

        <div class="lms-form-card" style="max-width:700px;">
            <h5 class="mb-4"><i class="bi bi-arrow-right-circle text-gold me-2"></i>Issue a Book to a User</h5>
            <form method="POST" action="issue_book.php">
                <div class="row g-3">
                    <!-- Book selection -->
                    <div class="col-12">
                        <label class="form-label">Select Book <span class="text-danger">*</span></label>
                        <select name="book_id" class="form-select" required>
                            <option value="">-- Choose a book --</option>
                            <?php while ($b = $availableBooks->fetch_assoc()): ?>
                                <option value="<?php echo $b['id']; ?>" <?php echo (($_POST['book_id'] ?? '') == $b['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($b['title']); ?> — <?php echo htmlspecialchars($b['author']); ?>
                                    (<?php echo $b['available']; ?> available)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <!-- User selection -->
                    <div class="col-12">
                        <label class="form-label">Select User <span class="text-danger">*</span></label>
                        <select name="user_id" class="form-select" required>
                            <option value="">-- Choose a user --</option>
                            <?php while ($u = $users->fetch_assoc()): ?>
                                <option value="<?php echo $u['id']; ?>" <?php echo (($_POST['user_id'] ?? '') == $u['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($u['name']); ?> (<?php echo htmlspecialchars($u['email']); ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <!-- Issue Date -->
                    <div class="col-md-6">
                        <label class="form-label">Issue Date</label>
                        <input type="date" name="issue_date" class="form-control"
                               value="<?php echo date('Y-m-d'); ?>" readonly>
                    </div>
                    <!-- Due Date -->
                    <div class="col-md-6">
                        <label class="form-label">Due Date <span class="text-danger">*</span></label>
                        <input type="date" name="due_date" id="due_date" class="form-control"
                               value="<?php echo htmlspecialchars($_POST['due_date'] ?? ''); ?>" required>
                        <div class="form-text">Default: 14 days from today</div>
                    </div>
                    <div class="col-12 d-flex gap-2">
                        <button type="submit" class="btn btn-gold px-4"><i class="bi bi-arrow-right-circle me-2"></i>Issue Book</button>
                        <a href="issued_list.php" class="btn btn-outline-secondary px-4">View Issued</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
</body>
</html>
