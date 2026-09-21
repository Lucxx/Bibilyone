<?php
require_once 'config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$userRole = $stmt->fetchColumn();

if (!in_array($userRole, ['librarian', 'admin'])) {
    header('Location: index.php');
    exit();
}

$error = '';
$success = '';
$book = null;

if (isset($_GET['id'])) {
    $bookId = intval($_GET['id']);
    $stmt = $pdo->prepare("SELECT * FROM books WHERE id = ?");
    $stmt->execute([$bookId]);
    $book = $stmt->fetch();

    if (!$book) {
        header('Location: dashboard.php');
        exit();
    }
} elseif ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bookId = intval($_POST['book_id']);
    $title = trim($_POST['title']);
    $author = trim($_POST['author']);
    $genre = trim($_POST['genre']);
    $year = intval($_POST['year']);
    $description = trim($_POST['description']);
    $cover_url = null;

    if (empty($title) || empty($author)) {
        $error = "Le titre et l'auteur sont obligatoires.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT cover_url FROM books WHERE id = ?");
            $stmt->execute([$bookId]);
            $currentBook = $stmt->fetch();
            $cover_url = $currentBook['cover_url'] ?? null;

            if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['cover_image'];
                $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
                $maxSize = 5 * 1024 * 1024;

                if (!in_array($file['type'], $allowedTypes)) {
                    throw new Exception("Type de fichier non autorisé. Utilisez JPG, PNG ou WebP.");
                }

                if ($file['size'] > $maxSize) {
                    throw new Exception("L'image est trop volumineuse (max 5MB).");
                }

                $uploadDir = 'assets/covers/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = 'cover_' . uniqid() . '.' . $extension;
                $destination = $uploadDir . $filename;

                if (move_uploaded_file($file['tmp_name'], $destination)) {
                    if ($cover_url && file_exists($cover_url) && strpos($cover_url, 'assets/covers/') === 0) {
                        unlink($cover_url);
                    }
                    $cover_url = $destination;
                } else {
                    throw new Exception("Erreur lors de l'upload de l'image.");
                }
            }

            $stmt = $pdo->prepare("UPDATE books SET title = ?, author = ?, genre = ?, published_year = ?, description = ?, cover_url = ? WHERE id = ?");
            $stmt->execute([$title, $author, $genre, $year, $description, $cover_url, $bookId]);
            $success = "Le livre a été modifié avec succès !";

            $stmt = $pdo->prepare("SELECT * FROM books WHERE id = ?");
            $stmt->execute([$bookId]);
            $book = $stmt->fetch();
        } catch (Exception $e) {
            $error = "Erreur lors de la modification : " . $e->getMessage();
        }
    }
}

require_once 'includes/header.php';
?>

<div
    class="max-w-2xl mx-auto mt-10 p-8 bg-white dark:bg-slate-800 rounded-2xl shadow-xl border border-slate-100 dark:border-slate-700 mb-10">
    <div class="flex items-center gap-4 mb-8">
        <div class="p-3 bg-blue-100 dark:bg-blue-900/30 rounded-xl text-blue-600 dark:text-blue-400">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z">
                </path>
            </svg>
        </div>
        <h2 class="text-3xl font-bold text-slate-900 dark:text-white">Modifier le livre</h2>
    </div>

    <?php if ($error): ?>
        <div
            class="mb-6 p-4 bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-400 rounded-xl border border-red-100 dark:border-red-800 flex items-center gap-3">
            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd"
                    d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"
                    clip-rule="evenodd"></path>
            </svg>
            <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div
            class="mb-6 p-4 bg-green-50 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-xl border border-green-100 dark:border-green-800 flex items-center gap-3">
            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd"
                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                    clip-rule="evenodd"></path>
            </svg>
            <?php echo $success; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="edit_book.php?id=<?php echo htmlspecialchars($book['id']); ?>"
        enctype="multipart/form-data" class="space-y-6">
        <input type="hidden" name="book_id" value="<?php echo htmlspecialchars($book['id']); ?>">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Titre du livre
                    *</label>
                <input type="text" name="title" required value="<?php echo htmlspecialchars($book['title']); ?>"
                    class="w-full px-4 py-3 border border-slate-200 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-xl focus:ring-2 focus:ring-indigo-500 transition-all outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Auteur *</label>
                <input type="text" name="author" required value="<?php echo htmlspecialchars($book['author']); ?>"
                    class="w-full px-4 py-3 border border-slate-200 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-xl focus:ring-2 focus:ring-indigo-500 transition-all outline-none">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Genre</label>
                <input type="text" name="genre" value="<?php echo htmlspecialchars($book['genre'] ?? ''); ?>"
                    class="w-full px-4 py-3 border border-slate-200 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-xl focus:ring-2 focus:ring-indigo-500 transition-all outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Année de
                    publication</label>
                <input type="number" name="year" value="<?php echo htmlspecialchars($book['published_year'] ?? ''); ?>"
                    class="w-full px-4 py-3 border border-slate-200 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-xl focus:ring-2 focus:ring-indigo-500 transition-all outline-none">
            </div>
        </div>

        <div>
            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Image de
                couverture</label>
            <?php if (!empty($book['cover_url'])): ?>
                <div class="mb-4">
                    <img src="<?php echo htmlspecialchars($book['cover_url']); ?>" alt="Couverture actuelle"
                        class="h-32 w-auto rounded-lg shadow-md object-cover">
                    <p class="text-xs text-slate-500 mt-1">Image actuelle</p>
                </div>
            <?php endif; ?>
            <input type="file" name="cover_image" accept="image/*"
                class="w-full px-4 py-3 border border-slate-200 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-xl focus:ring-2 focus:ring-indigo-500 transition-all outline-none file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
        </div>

        <div>
            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Description</label>
            <textarea name="description" rows="5"
                class="w-full px-4 py-3 border border-slate-200 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-xl focus:ring-2 focus:ring-indigo-500 transition-all outline-none resize-none"><?php echo htmlspecialchars($book['description'] ?? ''); ?></textarea>
        </div>

        <div class="flex gap-4">
            <a href="dashboard"
                class="w-full md:w-auto px-6 py-4 bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 font-bold rounded-xl hover:bg-slate-200 dark:hover:bg-slate-600 transition-all text-center">
                Annuler
            </a>
            <button type="submit"
                class="w-full md:w-auto flex-1 bg-indigo-600 text-white font-bold py-4 rounded-xl hover:bg-indigo-700 transition-all shadow-lg active:scale-[0.99]">
                Enregistrer les modifications
            </button>
        </div>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>