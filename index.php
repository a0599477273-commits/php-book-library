<?php
// 1. PHP logic must appear before any HTML output
session_start();

// --- Part 1: Data Structure & Initialization ---
$genres = ["Fiction", "Non-Fiction", "Science", "History", "Biography", "Technology"];

if (!isset($_SESSION['books'])) {
    $_SESSION['books'] = [
        ['id' => 1, 'title' => 'The Great Gatsby', 'author' => 'F. Scott Fitzgerald', 'genre' => 'Fiction', 'year' => 1925, 'pages' => 180],
        ['id' => 2, 'title' => 'Sapiens', 'author' => 'Yuval Harari', 'genre' => 'History', 'year' => 2011, 'pages' => 443],
        ['id' => 3, 'title' => 'Clean Code', 'author' => 'Robert Martin', 'genre' => 'Technology', 'year' => 2008, 'pages' => 464]
    ];
}

$books = &$_SESSION['books'];
$errors = [];
$submittedData = [];
$edit_id = isset($_GET['edit_id']) ? (int)$_GET['edit_id'] : null;

// --- Part 5: Handle Delete Action ---
if ($_SERVER['REQUEST_METHOD'] === "POST" && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id_to_remove = (int)$_POST['book_id'];
    $_SESSION['books'] = array_filter($_SESSION['books'], function($b) use ($id_to_remove) {
        return $b['id'] !== $id_to_remove;
    });
    $_SESSION['books'] = array_values($_SESSION['books']); 
    $_SESSION['msg'] = "Book removed successfully.";
    header("Location: index.php");
    exit;
}

// --- Part 2: Form Handling & Validation ---
if ($_SERVER['REQUEST_METHOD'] === "POST" && !isset($_POST['action'])) {
    
    // Sanitize first as requested
    $submittedData['title'] = htmlspecialchars(trim($_POST['book_name'] ?? ''));
    $submittedData['author'] = htmlspecialchars(trim($_POST['writer_name'] ?? ''));
    $submittedData['genre'] = htmlspecialchars(trim($_POST['category'] ?? ''));
    $submittedData['year'] = htmlspecialchars(trim($_POST['pub_year'] ?? ''));
    $submittedData['pages'] = htmlspecialchars(trim($_POST['page_count'] ?? ''));

    // Validation rules
    if (strlen($submittedData['title']) < 3 || strlen($submittedData['title']) > 120) {
        $errors['title'] = "Title must be between 3 and 120 characters.";
    }

    $author_parts = explode(' ', $submittedData['author']);
    if (count($author_parts) < 2) {
        $errors['author'] = "Author name must contain at least two words.";
    }

    if (!in_array($submittedData['genre'], $genres)) {
        $errors['genre'] = "Please select a valid genre.";
    }

    // Strict year validation
    if (!ctype_digit($submittedData['year']) || strlen($submittedData['year']) != 4 || (int)$submittedData['year'] < 1000 || (int)$submittedData['year'] > (int)date("Y")) {
        $errors['year'] = "Invalid year.";
    }

    // Strict pages validation
    if (!ctype_digit($submittedData['pages']) || (int)$submittedData['pages'] <= 0) {
        $errors['pages'] = "Pages must be a positive integer.";
    }

    if (empty($errors)) {
        if ($edit_id) {
            foreach ($books as &$b) {
                if ($b['id'] === $edit_id) {
                    $b = array_merge($b, [
                        'title' => $submittedData['title'],
                        'author' => $submittedData['author'],
                        'genre' => $submittedData['genre'],
                        'year' => (int)$submittedData['year'],
                        'pages' => (int)$submittedData['pages']
                    ]);
                    break;
                }
            }
            $_SESSION['msg'] = "Book updated successfully.";
        } else {
            $max_id = 0;
            foreach ($books as $b) {
                if ($b['id'] > $max_id) $max_id = $b['id'];
            }
            
            $books[] = [
                'id' => $max_id + 1,
                'title' => $submittedData['title'],
                'author' => $submittedData['author'],
                'genre' => $submittedData['genre'],
                'year' => (int)$submittedData['year'],
                'pages' => (int)$submittedData['pages']
            ];
            $_SESSION['msg'] = "New book added.";
        }
        header("Location: index.php");
        exit;
    }
}

// Pre-fill form if in Edit Mode
if ($edit_id && empty($submittedData)) {
    foreach ($books as $b) {
        if ($b['id'] === $edit_id) {
            $submittedData = [
                'title' => $b['title'],
                'author' => $b['author'],
                'genre' => $b['genre'],
                'year' => $b['year'],
                'pages' => $b['pages']
            ];
            break;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Personal Library</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light py-5">

<div class="container">
    <h2 class="mb-4 text-center">My Book Collection</h2>

    <?php if (isset($_SESSION['msg'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?= $_SESSION['msg']; unset($_SESSION['msg']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-md-4">
            <div class="card shadow-sm border-0 p-4">
                <h5 class="mb-3"><?= $edit_id ? 'Edit Book' : 'Add New Book' ?></h5>
                
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger p-2 small">
                        Please correct the errors highlighted below.
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Book Title</label>
                        <input type="text" name="book_name" class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>" value="<?= $submittedData['title'] ?? '' ?>">
                        <div class="invalid-feedback"><?= $errors['title'] ?? '' ?></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Author</label>
                        <input type="text" name="writer_name" class="form-control <?= isset($errors['author']) ? 'is-invalid' : '' ?>" value="<?= $submittedData['author'] ?? '' ?>">
                        <div class="invalid-feedback"><?= $errors['author'] ?? '' ?></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Genre</label>
                        <select name="category" class="form-select <?= isset($errors['genre']) ? 'is-invalid' : '' ?>">
                            <option value="">Choose...</option>
                            <?php foreach ($genres as $g): ?>
                                <option value="<?= $g ?>" <?= (isset($submittedData['genre']) && $submittedData['genre'] == $g) ? 'selected' : '' ?>><?= $g ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback"><?= $errors['genre'] ?? '' ?></div>
                    </div>

                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label">Year</label>
                            <input type="number" name="pub_year" class="form-control <?= isset($errors['year']) ? 'is-invalid' : '' ?>" value="<?= $submittedData['year'] ?? '' ?>">
                            <div class="invalid-feedback"><?= $errors['year'] ?? '' ?></div>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">Pages</label>
                            <input type="number" name="page_count" class="form-control <?= isset($errors['pages']) ? 'is-invalid' : '' ?>" value="<?= $submittedData['pages'] ?? '' ?>">
                            <div class="invalid-feedback"><?= $errors['pages'] ?? '' ?></div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100"><?= $edit_id ? 'Update' : 'Save' ?></button>
                    <?php if ($edit_id): ?>
                        <a href="index.php" class="btn btn-link btn-sm d-block text-center mt-2">Cancel</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card shadow-sm border-0 overflow-hidden">
                <table class="table table-striped table-hover table-bordered mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>Title</th>
                            <th>Author</th>
                            <th>Genre</th>
                            <th>Year</th>
                            <th>Pages</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($books as $b): ?>
                            <tr>
                                <td><?= $b['id'] ?></td>
                                <td><?= $b['title'] ?></td>
                                <td><?= $b['author'] ?></td>
                                <td><span class="badge bg-secondary"><?= $b['genre'] ?></span></td>
                                <td><?= $b['year'] ?></td>
                                <td><?= $b['pages'] ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="?edit_id=<?= $b['id'] ?>" class="btn btn-outline-primary">Edit</a>
                                        <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#del<?= $b['id'] ?>">Delete</button>
                                    </div>

                                    <div class="modal fade" id="del<?= $b['id'] ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header"><h5>Delete Confirmation</h5></div>
                                                <div class="modal-body">Delete "<?= $b['title'] ?>"?</div>
                                                <div class="modal-footer">
                                                    <form method="POST">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="book_id" value="<?= $b['id'] ?>">
                                                        <button type="submit" class="btn btn-danger">Confirm</button>
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">No</button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
