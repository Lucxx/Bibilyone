<?php
session_start();
require_once 'config/db.php';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$book_id = (int) $_GET['id'];
$user_id = $_SESSION['user_id'] ?? null;
$message = '';
$error = '';

$isFavorite = false;
if ($user_id) {
    // On vérifie l'état actuel
    $stmtFav = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND book_id = ?");
    $stmtFav->execute([$user_id, $book_id]);
    $isFavorite = (bool)$stmtFav->fetch();

    // Si on clique sur le bouton Wishlist
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_wishlist'])) {
        if ($isFavorite) {
            $stmtDel = $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND book_id = ?");
            $stmtDel->execute([$user_id, $book_id]);
        } else {
            $stmtIns = $pdo->prepare("INSERT INTO favorites (user_id, book_id) VALUES (?, ?)");
            $stmtIns->execute([$user_id, $book_id]);
        }
        header("Location: book_details.php?id=" . $book_id);
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user_id) {
    if (isset($_POST['reserve'])) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT stock FROM books WHERE id = ? FOR UPDATE");
            $stmt->execute([$book_id]);
            $currentStock = $stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT id FROM reservations WHERE user_id = ? AND book_id = ? AND status IN ('pending', 'validated')");
            $stmt->execute([$user_id, $book_id]);
            $alreadyReserved = $stmt->fetch();

            if ($alreadyReserved) {
                $error = "Vous avez déjà une réservation active pour ce livre.";
            } elseif ($currentStock > 0) {
                $stmt = $pdo->prepare("INSERT INTO reservations (user_id, book_id, status) VALUES (?, ?, 'pending')");
                $stmt->execute([$user_id, $book_id]);

                $message = "Votre demande de réservation a été enregistrée. En attente de validation.";

                $pdo->commit();
            } else {
                $error = "Désolé, ce livre n'est plus en stock.";
                $pdo->rollBack();
            }

            if ($pdo->inTransaction()) {
                $pdo->commit();
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = "Erreur lors de la réservation : " . $e->getMessage();
        }
    }

    if (isset($_POST['toggle_favorite']) && $user_id) {
        $stmt = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND book_id = ?");
        $stmt->execute([$user_id, $book_id]);
        if ($stmt->fetch()) {
            $stmt = $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND book_id = ?");
            $stmt->execute([$user_id, $book_id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO favorites (user_id, book_id) VALUES (?, ?)");
            $stmt->execute([$user_id, $book_id]);
        }
    }
}

if (isset($_POST['rating']) || isset($_POST['comment'])) {
    $rating = isset($_POST['rating']) ? (int) $_POST['rating'] : null;
    $comment = trim($_POST['comment'] ?? '');

    try {
        $pdo->beginTransaction();

        if ($rating >= 1 && $rating <= 5) {
            $stmt = $pdo->prepare("INSERT INTO ratings (user_id, book_id, rating) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE rating = ?");
            $stmt->execute([$user_id, $book_id, $rating, $rating]);
        }
        if (!empty($comment)) {
            $stmt = $pdo->prepare("INSERT INTO comments (user_id, book_id, comment) VALUES (?, ?, ?)");
            $stmt->execute([$user_id, $book_id, $comment]);
        }

        $pdo->commit();
        $message = "Votre avis a été enregistré avec succès.";
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = "Erreur lors de l'enregistrement : " . $e->getMessage();
    }
}

try {
    $stmt = $pdo->prepare("SELECT * FROM books WHERE id = ?");
    $stmt->execute([$book_id]);
    $book = $stmt->fetch();

    if (!$book) {
        header('Location: index.php');
        exit;
    }

    $stmt = $pdo->prepare("SELECT AVG(rating) as average, COUNT(*) as count FROM ratings WHERE book_id = ?");
    $stmt->execute([$book_id]);
    $ratingInfo = $stmt->fetch();
    $averageRating = $ratingInfo['average'] ? round($ratingInfo['average'], 1) : 0;
    $ratingCount = $ratingInfo['count'];

    $stmt = $pdo->prepare("
        SELECT c.*, u.username 
        FROM comments c 
        JOIN users u ON c.user_id = u.id 
        WHERE c.book_id = ? 
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$book_id]);
    $comments = $stmt->fetchAll();

    $userRating = 0;
    if ($user_id) {
        $stmt = $pdo->prepare("SELECT rating FROM ratings WHERE user_id = ? AND book_id = ?");
        $stmt->execute([$user_id, $book_id]);
        $result = $stmt->fetch();
        if ($result) {
            $userRating = $result['rating'];
        }
    }
} catch (PDOException $e) {
    $error = "Erreur de base de données.";
}

require_once 'includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

    <nav class="flex mb-8 text-sm text-slate-500 dark:text-slate-400">
        <a href="/bibilyone" class="hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">Accueil</a>
        <span class="mx-2">/</span>
        <span
            class="text-slate-800 dark:text-slate-200 font-medium"><?php echo htmlspecialchars($book['title']); ?></span>
    </nav>

    <?php if ($message): ?>
        <div class="bg-green-50 dark:bg-green-900/30 border-l-4 border-green-500 p-4 mb-6 rounded-r-md">
            <p class="text-green-700 dark:text-green-400"><?php echo $message; ?></p>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="bg-red-50 dark:bg-red-900/30 border-l-4 border-red-500 p-4 mb-6 rounded-r-md">
            <p class="text-red-700 dark:text-red-400"><?php echo $error; ?></p>
        </div>
    <?php endif; ?>

    <div
        class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700 overflow-hidden">
        <div class="md:flex">
            <div class="md:w-1/3 lg:w-1/4 bg-slate-50 dark:bg-slate-700 p-8 flex items-center justify-center">
                <?php if (!empty($book['cover_url'])): ?>
                    <img src="<?php echo htmlspecialchars($book['cover_url']); ?>"
                        alt="<?php echo htmlspecialchars($book['title']); ?>"
                        class="w-48 h-auto shadow-lg rounded-md transform md:rotate-3 hover:rotate-0 transition-transform duration-500">
                <?php else: ?>
                    <div
                        class="w-48 h-64 bg-slate-200 dark:bg-slate-700 rounded-md flex items-center justify-center text-slate-400 dark:text-slate-500">
                        <span>Pas d'image</span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="p-8 md:w-2/3 lg:w-3/4">
                <div class="flex flex-col md:flex-row md:justify-between md:items-start gap-4 mb-6">
                    <div>
                        <h1 class="text-3xl font-bold text-slate-900 dark:text-white mb-2">
                            <?php echo htmlspecialchars($book['title']); ?>
                        </h1>
                        <p class="text-xl text-indigo-600 dark:text-indigo-400 font-medium">
                            <?php echo htmlspecialchars($book['author']); ?>
                        </p>
                    </div>

                    <div
                        class="flex items-center bg-slate-50 dark:bg-slate-700 px-4 py-2 rounded-lg border border-slate-100 dark:border-slate-700">
                        <div class="flex items-center text-yellow-400 mr-2">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <svg class="w-5 h-5 <?php echo $i <= round($averageRating) ? 'fill-current' : 'text-slate-300 dark:text-slate-600 fill-current'; ?>"
                                    viewBox="0 0 24 24">
                                    <path
                                        d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z" />
                                </svg>
                            <?php endfor; ?>
                        </div>
                        <div class="text-sm font-bold text-slate-700 dark:text-slate-300">
                            <?php echo $averageRating; ?> <span class="text-slate-400 dark:text-slate-500 font-normal">/
                                5</span>
                        </div>
                        <div
                            class="ml-2 text-xs text-slate-400 dark:text-slate-500 border-l border-slate-200 dark:border-slate-600 pl-2">
                            <?php echo $ratingCount; ?> avis
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8 text-sm">
                    <div
                        class="bg-slate-50 dark:bg-slate-700 p-3 rounded-lg border border-slate-100 dark:border-slate-700">
                        <span
                            class="block text-slate-400 dark:text-slate-500 text-xs uppercase font-bold tracking-wider mb-1">Genre</span>
                        <span
                            class="font-semibold text-slate-700 dark:text-slate-300"><?php echo htmlspecialchars($book['genre'] ?? 'Non spécifié'); ?></span>
                    </div>
                    <div
                        class="bg-slate-50 dark:bg-slate-700 p-3 rounded-lg border border-slate-100 dark:border-slate-700">
                        <span
                            class="block text-slate-400 dark:text-slate-500 text-xs uppercase font-bold tracking-wider mb-1">Année</span>
                        <span
                            class="font-semibold text-slate-700 dark:text-slate-300"><?php echo htmlspecialchars($book['published_year'] ?? 'Non spécifiée'); ?></span>
                    </div>
                </div>

                <div class="mb-6">
                    <div class="flex items-center justify-between bg-slate-50 dark:bg-slate-700 p-4 rounded-lg border border-slate-100 dark:border-slate-700">
                        <div>
                            <span class="block text-sm font-semibold text-slate-700 dark:text-slate-300">Disponibilité</span>
                            <?php if ($book['stock'] > 0): ?>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300">
                                    En stock (<?php echo $book['stock']; ?> exemplaires)
                                </span>
                            <?php else: ?>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 dark:bg-red-900/30 text-red-800 dark:text-red-300">
                                    Indisponible
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="flex items-center gap-3"> 
                            <?php if ($user_id): ?>
                                <?php
                                $stmt = $pdo->prepare("SELECT id FROM reservations WHERE user_id = ? AND book_id = ? AND status IN ('pending', 'validated')");
                                $stmt->execute([$user_id, $book_id]);
                                $existingReservation = $stmt->fetch();
                                ?>

                                <?php if ($existingReservation): ?>
                                    <button disabled class="bg-indigo-300 dark:bg-indigo-900/50 text-white px-4 py-2 rounded-lg text-sm font-medium cursor-not-allowed">
                                        Réservation en cours
                                    </button>
                                <?php elseif ($book['stock'] > 0): ?>
                                    <form method="POST" action="">
                                        <input type="hidden" name="reserve" value="1">
                                        <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-indigo-700 transition-colors shadow-sm">
                                            Réserver ce livre
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <button disabled class="bg-slate-300 dark:bg-slate-600 text-white px-4 py-2 rounded-lg text-sm font-medium cursor-not-allowed">
                                        Rupture de stock
                                    </button>
                                <?php endif; ?>

                                <form method="POST">
                                    <button type="submit" name="toggle_wishlist" 
                                        class="group p-2 rounded-xl transition-all duration-200 active:scale-125 focus:outline-none">
                                        <svg 
                                            class="w-8 h-8 transition-colors duration-300 <?php echo $isFavorite ? 'text-red-500 fill-current' : 'text-slate-400 fill-none group-hover:text-red-400'; ?>" 
                                            stroke="currentColor" 
                                            viewBox="0 0 24 24"
                                        >
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                                        </svg>
                                    </button>
                                </form>
                            <?php else: ?>
                                <a href="login.php" class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 text-sm font-medium">
                                    Connectez-vous pour réserver
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="mb-8">
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-3">Résumé</h3>
                    <p class="text-slate-600 dark:text-slate-300 leading-relaxed">
                        <?php echo nl2br(htmlspecialchars($book['description'])); ?>
                    </p>
                </div>

                <div class="border-t border-slate-100 dark:border-slate-700 pt-8 mt-8">
                    <h3 class="text-xl font-bold text-slate-900 dark:text-white mb-6">Avis des lecteurs</h3>

                    <?php if ($user_id): ?>
                        <div
                            class="bg-slate-50 dark:bg-slate-700 p-6 rounded-xl border border-slate-200 dark:border-slate-700 mb-8">
                            <h4 class="font-semibold text-slate-800 dark:text-slate-200 mb-4">Laisser un avis</h4>
                            <form action="" method="POST">
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Votre
                                        note</label>
                                    <div class="flex items-center space-x-2 rating-input">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <input type="radio" name="rating" id="rating-<?php echo $i; ?>"
                                                value="<?php echo $i; ?>" class="hidden peer" <?php echo $userRating == $i ? 'checked' : ''; ?>>
                                            <label for="rating-<?php echo $i; ?>"
                                                class="cursor-pointer text-slate-300 dark:text-slate-600 hover:text-yellow-400 transition-colors">
                                                <svg class="w-8 h-8 fill-current" viewBox="0 0 24 24">
                                                    <path
                                                        d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z" />
                                                </svg>
                                            </label>
                                        <?php endfor; ?>
                                    </div>
                                    <script>
                                        const ratingInputs = document.querySelectorAll('input[name="rating"]');
                                        const updateStars = (val) => {
                                            ratingInputs.forEach(input => {
                                                const label = document.querySelector(`label[for="${input.id}"]`);
                                                if (parseInt(input.value) <= parseInt(val)) {
                                                    label.classList.add('text-yellow-400');
                                                    label.classList.remove('text-slate-300', 'dark:text-slate-600');
                                                } else {
                                                    label.classList.remove('text-yellow-400');
                                                    label.classList.add('text-slate-300', 'dark:text-slate-600');
                                                }
                                            });
                                        }
                                        ratingInputs.forEach(input => {
                                            const label = document.querySelector(`label[for="${input.id}"]`);
                                            label.addEventListener('mouseenter', () => updateStars(input.value));
                                            label.addEventListener('mouseleave', () => {
                                                const checkedInput = document.querySelector('input[name="rating"]:checked');
                                                updateStars(checkedInput ? checkedInput.value : 0);   
                                            });
                                            input.addEventListener('change', (e) => updateStars(e.target.value));
                                        });
                                        updateStars(<?php echo $userRating; ?>);
                                    </script>
                                </div>

                                <div class="mb-4">
                                    <label for="comment"
                                        class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Votre
                                        commentaire</label>
                                    <textarea name="comment" id="comment" rows="3"
                                        class="w-full rounded-md border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-3 border"
                                        placeholder="Partagez votre avis sur ce livre..."></textarea>
                                </div>

                                <button type="submit"
                                    class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                    Publier mon avis
                                </button>
                            </form>
                        </div>
                    <?php else: ?>
                        <div
                            class="bg-indigo-50 dark:bg-indigo-900/20 p-4 rounded-lg border border-indigo-100 dark:border-indigo-800 mb-8 text-center">
                            <p class="text-indigo-800 dark:text-indigo-300">
                                <a href="login" class="font-bold hover:underline">Connectez-vous</a> pour donner votre
                                avis et noter ce livre.
                            </p>
                        </div>
                    <?php endif; ?>

                    <div class="space-y-6">
                        <?php if (empty($comments)): ?>
                            <p class="text-slate-500 dark:text-slate-400 italic">Aucun commentaire pour le moment. Soyez le
                                premier !</p>
                        <?php else: ?>
                            <?php foreach ($comments as $comment): ?>
                                <div class="border-b border-slate-100 dark:border-slate-700 pb-6 last:border-0">
                                    <div class="flex items-center justify-between mb-2">
                                        <div class="flex items-center">
                                            <div
                                                class="h-8 w-8 rounded-full bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center text-indigo-700 dark:text-indigo-300 font-bold text-xs mr-3">
                                                <?php echo strtoupper(substr($comment['username'], 0, 2)); ?>
                                            </div>
                                            <span
                                                class="font-semibold text-slate-900 dark:text-white"><?php echo htmlspecialchars($comment['username']); ?></span>
                                        </div>
                                        <span
                                            class="text-xs text-slate-400 dark:text-slate-500"><?php echo date('d/m/Y', strtotime($comment['created_at'])); ?></span>
                                    </div>
                                    <p class="text-slate-600 dark:text-slate-300 text-sm pl-11">
                                        <?php echo nl2br(htmlspecialchars($comment['comment'])); ?>
                                    </p>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>