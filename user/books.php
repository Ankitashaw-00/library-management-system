<?php
// user/books.php — Browse, search, and request books
require_once '../includes/auth.php';
require_once '../config/db.php';
requireUser();

$pageTitle = 'Browse Books';
$cssPath   = '../css/style.css';
$jsPath    = '../js/script.js';
$rootPath  = '../';
$userPath  = '';

$uid = $_SESSION['user_id'];
$msg = $err = '';

// ── Handle book request ──
if (isset($_GET['request'])) {
    $bookId = (int)$_GET['request'];
    $book   = $conn->query("SELECT * FROM books WHERE id=$bookId")->fetch_assoc();

    if (!$book) {
        $err = 'Book not found.';
    } else {
        // Check if already issued
        $hasIssued = $conn->query("SELECT id FROM issued_books WHERE user_id=$uid AND book_id=$bookId AND status='issued'")->num_rows;
        // Check if already requested
        $hasPending = $conn->query("SELECT id FROM book_requests WHERE user_id=$uid AND book_id=$bookId AND status='pending'")->num_rows;

        if ($hasIssued > 0) {
            $err = 'You already have this book issued.';
        } elseif ($hasPending > 0) {
            $err = 'You already have a pending request for this book.';
        } else {
            $stmt = $conn->prepare("INSERT INTO book_requests (book_id, user_id) VALUES (?,?)");
            $stmt->bind_param('ii', $bookId, $uid);
            $stmt->execute(); $stmt->close();
            $msg = 'Request submitted! The admin will process it shortly.';
        }
    }
}

// ── Search & filter ──
$search   = trim($_GET['search']   ?? '');
$category = trim($_GET['category'] ?? '');

$where = '1=1';
if ($search)   $where .= " AND (title LIKE '%" . $conn->real_escape_string($search) . "%' OR author LIKE '%" . $conn->real_escape_string($search) . "%' OR isbn LIKE '%" . $conn->real_escape_string($search) . "%')";
if ($category) $where .= " AND category='" . $conn->real_escape_string($category) . "'";

$books = $conn->query("SELECT * FROM books WHERE $where ORDER BY title ASC");

// ── All categories for filter dropdown ──
$cats = $conn->query("SELECT DISTINCT category FROM books WHERE category IS NOT NULL ORDER BY category");

// ── User's current pending requests ──
$myRequests = [];
$res = $conn->query("SELECT book_id FROM book_requests WHERE user_id=$uid AND status='pending'");
while ($r = $res->fetch_assoc()) $myRequests[] = $r['book_id'];

// ── User's currently issued book IDs ──
$myIssued = [];
$res2 = $conn->query("SELECT book_id FROM issued_books WHERE user_id=$uid AND status='issued'");
while ($r = $res2->fetch_assoc()) $myIssued[] = $r['book_id'];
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
        <h1><i class="bi bi-search me-2"></i>Browse Books</h1>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item active">Books</li>
        </ol></nav>
    </div>
</div>

<main>
<div class="container pb-5">
    <?php if ($msg): ?><div class="alert alert-success auto-dismiss"><i class="bi bi-check-circle me-2"></i><?php echo $msg; ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-danger auto-dismiss"><i class="bi bi-exclamation-circle me-2"></i><?php echo $err; ?></div><?php endif; ?>

    <!-- Search + Filter bar -->
    <form method="GET" class="row g-2 mb-4">
        <div class="col-md-6">
            <div class="input-group search-bar">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" name="search" class="form-control" placeholder="Search by title, author, or ISBN..."
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
        </div>
        <div class="col-md-3">
            <select name="category" class="form-select">
                <option value="">All Categories</option>
                <?php while ($c = $cats->fetch_assoc()): ?>
                    <option value="<?php echo htmlspecialchars($c['category']); ?>"
                            <?php echo ($category === $c['category']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($c['category']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-navy flex-fill"><i class="bi bi-funnel me-1"></i>Filter</button>
            <?php if ($search || $category): ?>
                <a href="books.php" class="btn btn-outline-secondary">Clear</a>
            <?php endif; ?>
        </div>
    </form>

    <!-- Results count -->
    <p class="text-muted small mb-3">
        Showing <strong><?php echo $books->num_rows; ?></strong> book(s)
        <?php if ($search): ?>matching "<strong><?php echo htmlspecialchars($search); ?></strong>"<?php endif; ?>
        <?php if ($category): ?>in <strong><?php echo htmlspecialchars($category); ?></strong><?php endif; ?>
    </p>

    <!-- Books Grid -->
    <?php if ($books->num_rows === 0): ?>
        <div class="text-center py-5 text-muted">
            <i class="bi bi-search" style="font-size:3rem;opacity:0.3;"></i>
            <p class="mt-3">No books found matching your search.</p>
            <a href="books.php" class="btn btn-gold btn-sm">View All Books</a>
        </div>
    <?php else: ?>
    <div class="row g-3">
        <?php while ($book = $books->fetch_assoc()): ?>
        <?php
            $isAvailable = $book['available'] > 0;
            $hasIt       = in_array($book['id'], $myIssued);
            $requested   = in_array($book['id'], $myRequests);
        ?>
        <div class="col-sm-6 col-lg-4 col-xl-3">
            <div class="book-card <?php echo $isAvailable ? 'available' : 'unavailable'; ?>">
                <div class="book-spine"></div>
                <div class="book-body">
                    <div class="book-title"><?php echo htmlspecialchars($book['title']); ?></div>
                    <div class="book-author"><i class="bi bi-person me-1"></i><?php echo htmlspecialchars($book['author']); ?></div>
                    <?php if ($book['category']): ?>
                        <span class="badge bg-light text-dark border book-badge"><?php echo htmlspecialchars($book['category']); ?></span>
                    <?php endif; ?>
                    <?php if ($book['year']): ?>
                        <span class="badge bg-light text-muted border book-badge ms-1"><?php echo $book['year']; ?></span>
                    <?php endif; ?>
                </div>
                <div class="book-footer d-flex justify-content-between align-items-center">
                    <!-- Availability -->
                    <?php if ($isAvailable): ?>
                        <span class="badge-available"><?php echo $book['available']; ?> available</span>
                    <?php else: ?>
                        <span class="badge-overdue">Unavailable</span>
                    <?php endif; ?>

                    <!-- Action Button -->
                    <?php if ($hasIt): ?>
                        <span class="badge-issued"><i class="bi bi-check me-1"></i>Issued</span>
                    <?php elseif ($requested): ?>
                        <span class="badge-pending"><i class="bi bi-hourglass me-1"></i>Requested</span>
                    <?php elseif ($isAvailable): ?>
                        <?php
                            $reqParams = ['request' => $book['id']];
                            if ($search)   $reqParams['search']   = $search;
                            if ($category) $reqParams['category'] = $category;
                            $reqUrl = 'books.php?' . http_build_query($reqParams);
                        ?>
                        <a href="<?php echo htmlspecialchars($reqUrl); ?>"
                           class="btn btn-gold btn-sm"
                           data-confirm="Request '<?php echo htmlspecialchars(addslashes($book['title'])); ?>'?">
                            <i class="bi bi-plus me-1"></i>Request
                        </a>
                    <?php else: ?>
                        <button class="btn btn-outline-secondary btn-sm" disabled>Unavailable</button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
    <?php endif; ?>
</div>
</main>

<?php include '../includes/footer.php'; ?>
</body>
</html>
