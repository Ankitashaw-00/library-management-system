<?php
// admin/add_book.php — Add a new book
require_once '../includes/auth.php';
require_once '../config/db.php';
requireAdmin();

$pageTitle = 'Add Book';
$cssPath   = '../css/style.css';
$jsPath    = '../js/script.js';
$rootPath  = '../';
$adminPath = '';

$msg = $err = '';
if (isset($_GET['msg']) && $_GET['msg'] === 'added') {
    $msg = 'Book "' . htmlspecialchars($_GET['title'] ?? '') . '" added successfully!';
}

// ── Handle form submit ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title    = trim($_POST['title']     ?? '');
    $author   = trim($_POST['author']    ?? '');
    $isbn     = trim($_POST['isbn']      ?? '');
    $category = trim($_POST['category']  ?? '');
    $publisher= trim($_POST['publisher'] ?? '');
    $year     = trim($_POST['year']      ?? '');
    $copies   = (int)($_POST['copies']   ?? 1);
    $desc     = trim($_POST['description'] ?? '');

    if (empty($title) || empty($author)) {
        $err = 'Title and Author are required fields.';
    } elseif ($copies < 1) {
        $err = 'Number of copies must be at least 1.';
    } else {
        $stmt = $conn->prepare("INSERT INTO books (title, author, isbn, category, publisher, year, total_copies, available, description) VALUES (?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param('ssssssiis', $title, $author, $isbn, $category, $publisher, $year, $copies, $copies, $desc);
        if ($stmt->execute()) {
            $newId = $stmt->insert_id;
            $stmt->close();
            header('Location: add_book.php?msg=added&title=' . urlencode($title));
            exit;
        } else {
            $err = 'Database error: ' . $conn->error;
            $stmt->close();
        }
    }
}

// Categories for dropdown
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
        <a href="books.php"     class="nav-link"><i class="bi bi-journals"></i> All Books</a>
        <a href="add_book.php"  class="nav-link active"><i class="bi bi-plus-circle"></i> Add Book</a>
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
            <h1><i class="bi bi-plus-circle me-2"></i>Add New Book</h1>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="books.php">Books</a></li>
                <li class="breadcrumb-item active">Add Book</li>
            </ol></nav>
        </div>
    </div>

    <div class="container-fluid px-4 pb-5">
        <?php if ($msg): ?><div class="alert alert-success auto-dismiss"><i class="bi bi-check-circle me-2"></i><?php echo $msg; ?> <a href="books.php">View all books →</a></div><?php endif; ?>
        <?php if ($err): ?><div class="alert alert-danger auto-dismiss"><i class="bi bi-exclamation-circle me-2"></i><?php echo $err; ?></div><?php endif; ?>

        <div class="lms-form-card" style="max-width:800px;">
            <form method="POST" action="add_book.php">
                <div class="row g-3">
                    <!-- Title -->
                    <div class="col-md-8">
                        <label class="form-label">Book Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" placeholder="e.g. The C Programming Language"
                               value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" required>
                    </div>
                    <!-- Year -->
                    <div class="col-md-4">
                        <label class="form-label">Publication Year</label>
                        <input type="number" name="year" class="form-control" placeholder="e.g. 2020"
                               min="1800" max="<?php echo date('Y'); ?>"
                               value="<?php echo htmlspecialchars($_POST['year'] ?? ''); ?>">
                    </div>
                    <!-- Author -->
                    <div class="col-md-6">
                        <label class="form-label">Author Name <span class="text-danger">*</span></label>
                        <input type="text" name="author" class="form-control" placeholder="e.g. Brian W. Kernighan"
                               value="<?php echo htmlspecialchars($_POST['author'] ?? ''); ?>" required>
                    </div>
                    <!-- Publisher -->
                    <div class="col-md-6">
                        <label class="form-label">Publisher</label>
                        <input type="text" name="publisher" class="form-control" placeholder="e.g. Prentice Hall"
                               value="<?php echo htmlspecialchars($_POST['publisher'] ?? ''); ?>">
                    </div>
                    <!-- ISBN -->
                    <div class="col-md-4">
                        <label class="form-label">ISBN</label>
                        <input type="text" name="isbn" class="form-control" placeholder="978-XXXXXXXXXX"
                               value="<?php echo htmlspecialchars($_POST['isbn'] ?? ''); ?>">
                    </div>
                    <!-- Category -->
                    <div class="col-md-4">
                        <label class="form-label">Category</label>
                        <select name="category" class="form-select">
                            <option value="">-- Select Category --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat; ?>" <?php echo (($_POST['category'] ?? '') === $cat) ? 'selected' : ''; ?>>
                                    <?php echo $cat; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <!-- Copies -->
                    <div class="col-md-4">
                        <label class="form-label">Number of Copies <span class="text-danger">*</span></label>
                        <input type="number" name="copies" class="form-control" placeholder="1"
                               min="1" value="<?php echo htmlspecialchars($_POST['copies'] ?? '1'); ?>" required>
                    </div>
                    <!-- Description -->
                    <div class="col-12">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3" maxlength="500"
                                  placeholder="Brief description about the book..."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                    </div>
                    <!-- Buttons -->
                    <div class="col-12 d-flex gap-2">
                        <button type="submit" class="btn btn-gold px-4">
                            <i class="bi bi-save me-2"></i>Save Book
                        </button>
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
