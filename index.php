<?php
require_once 'config/db.php';

$search = trim($_GET['search'] ?? '');

try {
    if (!empty($search)) {
        $stmt = $pdo->prepare("SELECT * FROM books WHERE title LIKE ? OR author LIKE ? OR genre LIKE ? ORDER BY created_at DESC");
        $searchTerm = '%' . $search . '%';
        $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
    } else {
        $stmt = $pdo->query("SELECT * FROM books ORDER BY created_at DESC");
    }
    $books = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Erreur lors de la récupération des livres.";
}

require_once 'includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

    <div class="text-center mb-12">
        <h1 class="text-4xl font-extrabold text-slate-900 dark:text-white sm:text-5xl sm:tracking-tight lg:text-6xl">
            Bibliothèque <span class="text-indigo-600 dark:text-indigo-400">Numérique</span>
        </h1>
        <p class="mt-5 max-w-xl mx-auto text-xl text-slate-500 dark:text-slate-400">
            Découvrez notre collection de livres soigneusement sélectionnés pour vous.
        </p>
    </div>

    <?php if (isset($error)): ?>
        <div class="bg-red-50 dark:bg-red-900/30 border-l-4 border-red-500 p-4 mb-6" role="alert">
            <p class="font-bold text-red-700 dark:text-red-400">Erreur</p>
            <p class="text-red-600 dark:text-red-300"><?php echo $error; ?></p>
        </div>
    <?php endif; ?>

    <?php if (!empty($search)): ?>
        <div class="mb-6 flex items-center justify-between bg-white dark:bg-slate-800 p-4 rounded-xl border border-slate-100 dark:border-slate-700">
            <p class="text-slate-600 dark:text-slate-300 text-sm">
                Résultats pour <span class="font-bold text-slate-900 dark:text-white">"<?php echo htmlspecialchars($search); ?>"</span>
                — <?php echo count($books); ?> livre(s) trouvé(s)
            </p>
            <a href="index.php" class="text-sm text-indigo-600 dark:text-indigo-400 hover:underline font-medium">Effacer la recherche</a>
        </div>
    <?php endif; ?>

    <?php if (empty($books)): ?>
        <div
            class="text-center py-20 bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700">
            <?php if (!empty($search)): ?>
                <p class="text-slate-500 dark:text-slate-400 text-lg">Aucun livre trouvé pour "<?php echo htmlspecialchars($search); ?>".</p>
                <a href="index.php" class="mt-4 inline-block text-indigo-600 dark:text-indigo-400 hover:underline font-medium">Voir tous les livres</a>
            <?php else: ?>
                <p class="text-slate-500 dark:text-slate-400 text-lg">Aucun livre disponible pour le moment.</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-8">
            <?php foreach ($books as $book): ?>
                <div
                    class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700 hover:shadow-xl hover:-translate-y-1 transition-all duration-300 overflow-hidden flex flex-col h-full group">

                    <div class="relative h-64 overflow-hidden bg-slate-200 dark:bg-slate-700">
                        <?php if (!empty($book['cover_url'])): ?>
                            <img src="<?php echo htmlspecialchars($book['cover_url']); ?>"
                                alt="<?php echo htmlspecialchars($book['title']); ?>"
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                        <?php else: ?>
                            <div class="flex items-center justify-center h-full text-slate-400 dark:text-slate-500">
                                <span class="text-sm">Pas d'image</span>
                            </div>
                        <?php endif; ?>
                        <div class="absolute top-2 right-2">
                            <span
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-white/90 dark:bg-slate-900/90 text-indigo-800 dark:text-indigo-300 shadow-sm backdrop-blur-sm">
                                <?php echo htmlspecialchars($book['genre'] ?? 'Autre'); ?>
                            </span>
                        </div>
                    </div>

                    <div class="p-5 flex-grow flex flex-col">
                        <div class="flex justify-between items-baseline mb-2">
                            <h3 class="text-lg font-bold text-slate-900 dark:text-white leading-tight line-clamp-1"
                                title="<?php echo htmlspecialchars($book['title']); ?>">
                                <?php echo htmlspecialchars($book['title']); ?>
                            </h3>
                        </div>

                        <p class="text-sm text-indigo-600 dark:text-indigo-400 font-medium mb-3">
                            <?php echo htmlspecialchars($book['author']); ?>
                        </p>

                        <p class="text-slate-500 dark:text-slate-400 text-sm mb-4 line-clamp-3 flex-grow">
                            <?php echo htmlspecialchars($book['description']); ?>
                        </p>

                        <div
                            class="pt-4 border-t border-slate-100 dark:border-slate-700 flex justify-between items-center mt-auto">
                            <span class="text-xs text-slate-400 dark:text-slate-500">
                                Publié en <?php echo htmlspecialchars($book['published_year']); ?>
                            </span>
                            <a href="book_details?id=<?php echo $book['id']; ?>"
                                class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 text-sm font-semibold transition-colors">
                                Voir détails &rarr;
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>

<?php require_once 'includes/footer.php'; ?>