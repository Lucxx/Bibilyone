<?php
require_once 'config/db.php';
require_once 'includes/header.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$email = $_SESSION['email'] ?? 'Email non disponible';

try {
    $stmt = $pdo->prepare("SELECT email, role, created_at FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    $email = $user['email'];
    $role = $user['role'];
    $joined_at = date('d/m/Y', strtotime($user['created_at']));

    $stmt = $pdo->prepare("SELECT * FROM books WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user_id]);
    $myBooks = $stmt->fetchAll();
    $stmt = $pdo->prepare("
        SELECT r.*, b.title as book_title, b.cover_url 
        FROM reservations r 
        JOIN books b ON r.book_id = b.id 
        WHERE r.user_id = ? 
        ORDER BY r.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $myReservations = $stmt->fetchAll();

    $stmt->execute([$user_id]);
    $myWishlist = $stmt->fetchAll();

    $stmt->execute([$user_id]);
    $readingHistory = $stmt->fetchAll();

    $stmt = $pdo->prepare("
        SELECT c.*, b.title as book_title, b.id as book_id 
        FROM comments c 
        JOIN books b ON c.book_id = b.id 
        WHERE c.user_id = ? 
        ORDER BY c.created_at DESC 
        LIMIT 5
    ");
    $stmt->execute([$user_id]);
    $myComments = $stmt->fetchAll();

    $stmt = $pdo->prepare("
        SELECT b.id, b.title, b.author, b.cover_url 
        FROM favorites f 
        JOIN books b ON f.book_id = b.id 
        WHERE f.user_id = ?
        ORDER BY f.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $myWishlist = $stmt->fetchAll();

    $stmt = $pdo->prepare("
        SELECT b.id, b.title, b.cover_url, r.updated_at 
        FROM reservations r 
        JOIN books b ON r.book_id = b.id 
        WHERE r.user_id = ? AND r.status = 'returned' 
        ORDER BY r.updated_at DESC
    ");
    $stmt->execute([$user_id]);
    $readingHistory = $stmt->fetchAll();

} catch (PDOException $e) {
    $error = "Erreur lors de la récupération des données : " . $e->getMessage();
}
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    
    <div class="md:grid md:grid-cols-3 md:gap-6">
        
        <div class="md:col-span-1">
            <div class="bg-white dark:bg-slate-800 shadow rounded-lg p-6 mb-6 sticky top-6 border border-slate-100 dark:border-slate-700">
                <div class="flex flex-col items-center">
                    <div class="h-24 w-24 rounded-full bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center text-indigo-600 dark:text-indigo-400 text-3xl font-bold mb-4">
                        <?php echo strtoupper(substr($username, 0, 2)); ?>
                    </div>
                    <h2 class="text-xl font-bold text-slate-900 dark:text-white"><?php echo htmlspecialchars($username); ?></h2>
                    <p class="text-slate-500 dark:text-slate-400 text-sm"><?php echo htmlspecialchars($email); ?></p>
                    <div class="mt-2">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-indigo-100 dark:bg-indigo-900/30 text-indigo-800 dark:text-indigo-300 capitalize">
                            <?php echo htmlspecialchars($role); ?>
                        </span>
                    </div>
                    <p class="text-slate-400 dark:text-slate-500 text-xs mt-2">Membre depuis le <?php echo $joined_at; ?></p>
                </div>
                
                <div class="mt-6 border-t border-slate-100 dark:border-slate-700 pt-6">
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-slate-600 dark:text-slate-300 font-medium">Réservations</span>
                        <span class="bg-indigo-100 dark:bg-indigo-900/30 text-indigo-800 dark:text-indigo-300 text-xs font-semibold px-2.5 py-0.5 rounded-full"><?php echo count($myReservations); ?></span>
                    </div>
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-slate-600 dark:text-slate-300 font-medium">Livres publiés</span>
                        <span class="bg-indigo-100 dark:bg-indigo-900/30 text-indigo-800 dark:text-indigo-300 text-xs font-semibold px-2.5 py-0.5 rounded-full"><?php echo count($myBooks); ?></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-slate-600 dark:text-slate-300 font-medium">Commentaires</span>
                        <span class="bg-indigo-100 dark:bg-indigo-900/30 text-indigo-800 dark:text-indigo-300 text-xs font-semibold px-2.5 py-0.5 rounded-full"><?php echo count($myComments); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="md:col-span-2 mt-6 md:mt-0">

            <div class="bg-white dark:bg-slate-800 shadow rounded-lg mb-8 overflow-hidden border border-slate-100 dark:border-slate-700">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700">
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">Ma Wishlist</h3>
                </div>
                
                <?php if (empty($myWishlist)): ?>
                    <div class="p-6 text-center text-slate-500 dark:text-slate-400 italic">
                        Votre liste de souhaits est vide.
                    </div>
                <?php else: ?>
                    <ul class="divide-y divide-slate-100 dark:divide-slate-700">
                        <?php foreach ($myWishlist as $fav): ?>
                            <li class="p-6 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center">
                                        <?php if (!empty($fav['cover_url'])): ?>
                                            <img src="<?php echo htmlspecialchars($fav['cover_url']); ?>" alt="" class="h-16 w-12 object-cover rounded shadow-sm mr-4">
                                        <?php else: ?>
                                            <div class="h-16 w-12 bg-slate-200 dark:bg-slate-700 rounded flex items-center justify-center text-xs text-slate-400 dark:text-slate-500 mr-4">N/A</div>
                                        <?php endif; ?>
                                        <div>
                                            <h4 class="text-md font-bold text-slate-900 dark:text-white">
                                                <a href="book_details?id=<?php echo $fav['id']; ?>" class="hover:text-indigo-600 dark:hover:text-indigo-400">
                                                    <?php echo htmlspecialchars($fav['title']); ?>
                                                </a>
                                            </h4>
                                            <p class="text-sm text-slate-500 dark:text-slate-400"><?php echo htmlspecialchars($fav['author']); ?></p>
                                        </div>
                                    </div>
                                    <a href="book_details?id=<?php echo $fav['id']; ?>" class="inline-flex items-center px-3 py-1.5 border border-slate-200 dark:border-slate-600 text-xs font-semibold rounded-lg text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition-all">
                                        Voir le livre
                                    </a>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <div class="bg-white dark:bg-slate-800 shadow rounded-lg mb-8 overflow-hidden border border-slate-100 dark:border-slate-700">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700">
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">Livres déjà lus</h3>
                </div>
                
                <?php if (empty($readingHistory)): ?>
                    <div class="p-6 text-center text-slate-500 dark:text-slate-400 italic">
                        Aucun livre terminé pour le moment.
                    </div>
                <?php else: ?>
                    <ul class="divide-y divide-slate-100 dark:divide-slate-700">
                        <?php foreach ($readingHistory as $h): ?>
                            <li class="p-6 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center">
                                        <?php if (!empty($h['cover_url'])): ?>
                                            <img src="<?php echo htmlspecialchars($h['cover_url']); ?>" alt="" class="h-16 w-12 object-cover rounded shadow-sm mr-4">
                                        <?php else: ?>
                                            <div class="h-16 w-12 bg-slate-200 dark:bg-slate-700 rounded flex items-center justify-center text-xs text-slate-400 dark:text-slate-500 mr-4">N/A</div>
                                        <?php endif; ?>
                                        <div>
                                            <h4 class="text-md font-bold text-slate-900 dark:text-white">
                                                <?php echo htmlspecialchars($h['book_title']); ?>
                                            </h4>
                                            <p class="text-sm text-slate-500 dark:text-slate-400 text-xs">
                                                Terminé le <?php 
                                                // On vérifie si updated_at existe et n'est pas vide
                                                if (!empty($h['updated_at'])) {
                                                    echo date('d/m/Y', strtotime($h['updated_at']));
                                                } else {
                                                    // Sinon on affiche la date de création par défaut
                                                    echo date('d/m/Y', strtotime($h['created_at']));
                                                }
                                            ?>
                                            </p>
                                        </div>
                                    </div>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-indigo-100 text-indigo-800 dark:bg-indigo-900/30 dark:text-indigo-300">
                                        Lu ✓
                                    </span>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
            
            <div class="bg-white dark:bg-slate-800 shadow rounded-lg mb-8 overflow-hidden border border-slate-100 dark:border-slate-700">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700">
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">Mes Réservations</h3>
                </div>
                
                <?php if (empty($myReservations)): ?>
                    <div class="p-6 text-center text-slate-500 dark:text-slate-400 italic">
                        Aucune réservation en cours.
                    </div>
                <?php else: ?>
                    <ul class="divide-y divide-slate-100 dark:divide-slate-700">
                        <?php foreach ($myReservations as $res): ?>
                            <li class="p-6 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center">
                                        <?php if (!empty($res['cover_url'])): ?>
                                            <img src="<?php echo htmlspecialchars($res['cover_url']); ?>" alt="" class="h-16 w-12 object-cover rounded shadow-sm mr-4">
                                        <?php else: ?>
                                            <div class="h-16 w-12 bg-slate-200 dark:bg-slate-700 rounded flex items-center justify-center text-xs text-slate-400 dark:text-slate-500 mr-4">N/A</div>
                                        <?php endif; ?>
                                        <div>
                                            <h4 class="text-md font-bold text-slate-900 dark:text-white">
                                                <a href="book_details?id=<?php echo $res['book_id']; ?>" class="hover:text-indigo-600 dark:hover:text-indigo-400">
                                                    <?php echo htmlspecialchars($res['book_title']); ?>
                                                </a>
                                            </h4>
                                            <p class="text-sm text-slate-500 dark:text-slate-400">Demandée le <?php echo date('d/m/Y', strtotime($res['created_at'])); ?></p>
                                        </div>
                                    </div>
                                    <div>
                                        <?php 
                                        $statusClass = 'bg-slate-100 text-slate-800 dark:bg-slate-700 dark:text-slate-300';
                                        $statusLabel = 'En attente';
                                        
                                        switch($res['status']) {
                                            case 'pending':
                                                $statusClass = 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300';
                                                $statusLabel = 'En attente';
                                                break;
                                            case 'validated':
                                                $statusClass = 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300';
                                                $statusLabel = 'Validée';
                                                break;
                                            case 'cancelled':
                                                $statusClass = 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300';
                                                $statusLabel = 'Annulée';
                                                break;
                                            case 'returned':
                                                $statusClass = 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/30 dark:text-indigo-300';
                                                $statusLabel = 'Terminée';
                                                break;
                                        }
                                        ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $statusClass; ?>">
                                            <?php echo $statusLabel; ?>
                                        </span>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <div class="bg-white dark:bg-slate-800 shadow rounded-lg mb-8 overflow-hidden border border-slate-100 dark:border-slate-700">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700 flex justify-between items-center">
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">Mes Livres Publiés</h3>
                    <a href="publish" class="text-sm text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 font-medium">Nouveau livre +</a>
                </div>
                
                <?php if (empty($myBooks)): ?>
                    <div class="p-6 text-center text-slate-500 dark:text-slate-400 italic">
                        Vous n'avez pas encore publié de livre.
                    </div>
                <?php else: ?>
                    <ul class="divide-y divide-slate-100 dark:divide-slate-700">
                        <?php foreach ($myBooks as $book): ?>
                            <li class="p-6 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                                <div class="flex items-center">
                                    <?php if (!empty($book['cover_url'])): ?>
                                        <img src="<?php echo htmlspecialchars($book['cover_url']); ?>" alt="" class="h-16 w-12 object-cover rounded shadow-sm mr-4">
                                    <?php else: ?>
                                        <div class="h-16 w-12 bg-slate-200 dark:bg-slate-700 rounded flex items-center justify-center text-xs text-slate-400 dark:text-slate-500 mr-4">N/A</div>
                                    <?php endif; ?>
                                    
                                    <div class="flex-grow">
                                        <h4 class="text-md font-bold text-slate-900 dark:text-white">
                                            <a href="book_details?id=<?php echo $book['id']; ?>" class="hover:text-indigo-600 dark:hover:text-indigo-400">
                                                <?php echo htmlspecialchars($book['title']); ?>
                                            </a>
                                        </h4>
                                        <p class="text-sm text-slate-500 dark:text-slate-400"><?php echo htmlspecialchars($book['author']); ?> • <?php echo htmlspecialchars($book['published_year']); ?></p>
                                    </div>
                                    
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
            <div class="bg-white dark:bg-slate-800 shadow rounded-lg overflow-hidden border border-slate-100 dark:border-slate-700">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700">
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">Mes Derniers Avis</h3>
                </div>
                
                <?php if (empty($myComments)): ?>
                    <div class="p-6 text-center text-slate-500 dark:text-slate-400 italic">
                        Aucun commentaire récent.
                    </div>
                <?php else: ?>
                    <ul class="divide-y divide-slate-100 dark:divide-slate-700">
                        <?php foreach ($myComments as $comment): ?>
                            <li class="p-6 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                                <p class="text-sm text-slate-500 dark:text-slate-400 mb-1">
                                    Sur <a href="book_details?id=<?php echo $comment['book_id']; ?>" class="font-medium text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300"><?php echo htmlspecialchars($comment['book_title']); ?></a>
                                    <span class="mx-1">•</span> <?php echo date('d/m/Y', strtotime($comment['created_at'])); ?>
                                </p>
                                <p class="text-slate-800 dark:text-slate-200 text-sm italic border-l-2 border-indigo-200 dark:border-indigo-800 pl-3">
                                    "<?php echo htmlspecialchars($comment['comment']); ?>"
                                </p>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
