<?php
// admin/edit_book.php — Edit existing book
require_once '../includes/auth.php';
require_once '../config/db.php';
requireAdmin();

$pageTitle = 'Edit Book';
$cssPath   = '../css/style.css';
$jsPath    = '../js/script.js';
$rootPath  = '../';
$adminPath = '';

$msg = $err = '';
$id  = (int)($_GET['id'] ?? 0);
if (isset($_GET['msg']) && $_GET['msg'] === 'updated') $msg = 'Book updated successfully!';

if (!$id) { header('Location: books.php'); exit; }

// ── Load existing book ──
$book = $conn->query("SELECT * FROM books WHERE id=$id")->fetch_assoc();
if (!$book) { header('Location: books.php?err=Book+not+found'); exit; }

// ── Handle update ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title     = trim($_POST['title']     ?? '');
    $author    = trim($_POST['author']    ?? '');
    $isbn      = trim($_POST['isbn']      ?? '');
    $category  = trim($_POST['category']  ?? '');
    $publisher = trim($_POST['publisher'] ?? '');
    $year      = trim($_POST['year']      ?? '');
    $copies    = (int)($_POST['copies']   ?? 1);
    $desc      = trim($_POST['description'] ?? '');

    $issuedCount = (int)$conn->query("SELECT COUNT(*) AS c FROM issued_books WHERE book_id=$id AND status='issued'")->fetch_assoc()['c'];

    if (empty($title) || empty($author)) {
        $err = 'Title and Author are required.';
    } elseif ($copies < $issuedCount) {
        $err = "Cannot set copies to $copies — $issuedCount copies are currently issued.";
    } else {
        // Available = total - issued
        $available = $copies - $issuedCount;
        $stmt = $conn->prepare("UPDATE books SET title=?,author=?,isbn=?,category=?,publisher=?,year=?,total_copies=?,available=?,description=? WHERE id=?");
        $stmt->bind_param('ssssssiisi', $title, $author, $isbn, $category, $publisher, $year, $copies, $available, $desc, $id);
        if ($stmt->execute()) {
            $stmt->close();
            header('Location: edit_book.php?id=' . $id . '&msg=updated');
            exit;
        } else {
            $err = 'Update failed: ' . $conn->error;
        }
        $stmt->close();
    }
}

$categories = ['Computer Science','Database','Networking','Operating Systems','Software Engineering','Web Development','Mathematics','Physics','AI/ML','General'];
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
            <h1><i class="bi bi-pencil me-2"></i>Edit Book</h1>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="books.php">Books</a></li>
                <li class="breadcrumb-item active">Edit</li>
            </ol></nav>
        </div>
    </div>

    <div class="container-fluid px-4 pb-5">
        <?php if ($msg): ?><div class="alert alert-success auto-dismiss"><i class="bi bi-check-circle me-2"></i><?php echo $msg; ?></div><?php endif; ?>
        <?php if ($err): ?><div class="alert alert-danger auto-dismiss"><i class="bi bi-exclamation-circle me-2"></i><?php echo $err; ?></div><?php endif; ?>

        <div class="lms-form-card" style="max-width:800px;">
            <form method="POST" action="edit_book.php?id=<?php echo $id; ?>">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label">Book Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control"
                               value="<?php echo htmlspecialchars($book['title']); ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Year</label>
                        <input type="number" name="year" class="form-control"
                               value="<?php echo htmlspecialchars($book['year'] ?? ''); ?>"
                               min="1800" max="<?php echo date('Y'); ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Author <span class="text-danger">*</span></label>
                        <input type="text" name="author" class="form-control"
                               value="<?php echo htmlspecialchars($book['author']); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Publisher</label>
                        <input type="text" name="publisher" class="form-control"
                               value="<?php echo htmlspecialchars($book['publisher'] ?? ''); ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">ISBN</label>
                        <input type="text" name="isbn" class="form-control"
                               value="<?php echo htmlspecialchars($book['isbn'] ?? ''); ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Category</label>
                        <select name="category" class="form-select">
                            <option value="">-- Select --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat; ?>" <?php echo ($book['category'] === $cat) ? 'selected' : ''; ?>><?php echo $cat; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Total Copies</label>
                        <input type="number" name="copies" class="form-control" min="1"
                               value="<?php echo $book['total_copies']; ?>" required>
                        <div class="form-text">Available: <?php echo $book['available']; ?></div>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3" maxlength="500"><?php echo htmlspecialchars($book['description'] ?? ''); ?></textarea>
                    </div>
                    <div class="col-12 d-flex gap-2">
                        <button type="submit" class="btn btn-gold px-4"><i class="bi bi-save me-2"></i>Update Book</button>
                        <a href="books.php" class="btn btn-outline-secondary px-4">Cancel</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
</body>
</html>
