<?php
require_once 'config/db.php';
require_once 'includes/header.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$userRole = $stmt->fetchColumn();

if (!in_array($userRole, ['librarian', 'admin'])) {
    header('Location: index.php');
    exit;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];

        try {
            if ($action === 'validate_reservation') {
                $reservationId = (int) $_POST['reservation_id'];
                $bookId = (int) $_POST['book_id'];

                $pdo->beginTransaction();

                $stmt = $pdo->prepare("SELECT stock FROM books WHERE id = ? FOR UPDATE");
                $stmt->execute([$bookId]);
                $stock = $stmt->fetchColumn();

                if ($stock > 0) {
                    $stmt = $pdo->prepare("UPDATE reservations SET status = 'validated' WHERE id = ?");
                    $stmt->execute([$reservationId]);

                    $stmt = $pdo->prepare("UPDATE books SET stock = stock - 1 WHERE id = ?");
                    $stmt->execute([$bookId]);

                    $pdo->commit();
                    $message = "Réservation validée avec succès.";
                } else {
                    $pdo->rollBack();
                    $error = "Stock insuffisant pour valider cette réservation.";
                }

            } elseif ($action === 'cancel_reservation') {
                $reservationId = (int) $_POST['reservation_id'];
                $pdo->beginTransaction();
                $stmt = $pdo->prepare("SELECT status, book_id FROM reservations WHERE id = ?");
                $stmt->execute([$reservationId]);
                $res = $stmt->fetch();

                if ($res) {
                    $stmt = $pdo->prepare("UPDATE reservations SET status = 'cancelled' WHERE id = ?");
                    $stmt->execute([$reservationId]);

                    if ($res['status'] === 'validated') {
                        $stmt = $pdo->prepare("UPDATE books SET stock = stock + 1 WHERE id = ?");
                        $stmt->execute([$res['book_id']]);
                    }
                    $pdo->commit();
                    $message = "Réservation annulée.";
                } else {
                    $pdo->rollBack();
                }

            } elseif ($action === 'return_book') {
                $reservationId = (int) $_POST['reservation_id'];
                $pdo->beginTransaction();

                $stmt = $pdo->prepare("SELECT status, book_id FROM reservations WHERE id = ?");
                $stmt->execute([$reservationId]);
                $res = $stmt->fetch();

                if ($res && $res['status'] === 'validated') {
                    $stmt = $pdo->prepare("UPDATE reservations SET status = 'returned' WHERE id = ?");
                    $stmt->execute([$reservationId]);

                    $stmt = $pdo->prepare("UPDATE books SET stock = stock + 1 WHERE id = ?");
                    $stmt->execute([$res['book_id']]);

                    $pdo->commit();
                    $message = "Livre retourné avec succès.";
                } else {
                    $pdo->rollBack();
                    $error = "Action impossible.";
                }

            } elseif ($action === 'update_stock') {
                $bookId = (int) $_POST['book_id'];
                $newStock = (int) $_POST['stock'];
                if ($newStock >= 0) {
                    $stmt = $pdo->prepare("UPDATE books SET stock = ? WHERE id = ?");
                    $stmt->execute([$newStock, $bookId]);
                    $message = "Stock mis à jour.";
                }
            } elseif ($action === 'delete_user') {
                if ($userRole === 'admin') {
                    $userIdToDelete = (int) $_POST['user_id'];
                    if ($userIdToDelete !== $_SESSION['user_id']) {
                        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                        $stmt->execute([$userIdToDelete]);
                        $message = "Utilisateur supprimé avec succès.";
                    } else {
                        $error = "Vous ne pouvez pas supprimer votre propre compte.";
                    }
                } else {
                    $error = "Action non autorisée.";
                }
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = "Erreur : " . $e->getMessage();
        }
    }
}

$stmt = $pdo->query("
    SELECT r.*, u.username, b.title as book_title, b.stock 
    FROM reservations r 
    JOIN users u ON r.user_id = u.id 
    JOIN books b ON r.book_id = b.id 
    WHERE r.status = 'pending' 
    ORDER BY r.created_at ASC
");
$pendingReservations = $stmt->fetchAll();

$stmt = $pdo->query("
    SELECT r.*, u.username, b.title as book_title 
    FROM reservations r 
    JOIN users u ON r.user_id = u.id 
    JOIN books b ON r.book_id = b.id 
    WHERE r.status = 'validated' 
    ORDER BY r.created_at ASC
");
$activeLoans = $stmt->fetchAll();

$stmt = $pdo->query("SELECT id, title, stock FROM books ORDER BY title ASC");
$allBooks = $stmt->fetchAll();

$allUsers = [];
if ($userRole === 'admin') {
    $stmt = $pdo->query("SELECT * FROM users ORDER BY created_at DESC");
    $allUsers = $stmt->fetchAll();

    $stmt = $pdo->query("SELECT * FROM contact_messages ORDER BY created_at DESC");
    $contactMessages = $stmt->fetchAll();
}

?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="flex justify-between items-center mb-8">
        <h1 class="text-3xl font-bold text-slate-900 dark:text-white">Tableau de bord <span
                class="text-indigo-600 dark:text-indigo-400 capitalize"><?php echo htmlspecialchars($userRole); ?></span></h1>
        <div class="text-sm text-slate-500 dark:text-slate-400">
            Connecté en tant que <span class="font-semibold text-slate-900 dark:text-white capitalize">
                <?php echo htmlspecialchars($userRole); ?>
            </span>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="bg-green-50 dark:bg-green-900/30 border-l-4 border-green-500 p-4 mb-6 rounded-r-md text-green-700 dark:text-green-400">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="bg-red-50 dark:bg-red-900/30 border-l-4 border-red-500 p-4 mb-6 rounded-r-md text-red-700 dark:text-red-400">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">

        <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-100 dark:border-slate-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700 bg-yellow-50 dark:bg-yellow-900/20 flex justify-between items-center">
                <h2 class="text-lg font-bold text-yellow-800 dark:text-yellow-400">Réservations en attente</h2>
                <span class="bg-yellow-200 dark:bg-yellow-800 text-yellow-800 dark:text-yellow-100 text-xs font-bold px-2 py-1 rounded-full">
                    <?php echo count($pendingReservations); ?>
                </span>
            </div>

            <?php if (empty($pendingReservations)): ?>
                <div class="p-8 text-center text-slate-500 dark:text-slate-400 italic">Aucune réservation en attente.</div>
            <?php else: ?>
                <ul class="divide-y divide-slate-100 dark:divide-slate-700">
                    <?php foreach ($pendingReservations as $res): ?>
                        <li class="p-4 hover:bg-slate-50 dark:hover:bg-slate-700">
                            <div class="flex justify-between items-start mb-2">
                                <div>
                                    <span class="font-bold text-slate-900 dark:text-white block">
                                        <?php echo htmlspecialchars($res['book_title']); ?>
                                    </span>
                                    <span class="text-sm text-slate-500 dark:text-slate-400">Demandé par <span class="font-medium text-slate-700 dark:text-slate-300">
                                            <?php echo htmlspecialchars($res['username']); ?>
                                        </span></span>
                                    <div class="text-xs text-slate-400 dark:text-slate-500 mt-1">Le
                                        <?php echo date('d/m/Y à H:i', strtotime($res['created_at'])); ?>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Stock:
                                        <?php echo $res['stock']; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="flex justify-end space-x-2 mt-3">
                                <form method="POST" action="">
                                    <input type="hidden" name="action" value="cancel_reservation">
                                    <input type="hidden" name="reservation_id" value="<?php echo $res['id']; ?>">
                                    <button type="submit"
                                        class="px-3 py-1 bg-white dark:bg-slate-700 border border-red-200 dark:border-red-800 text-red-600 dark:text-red-400 text-xs font-medium rounded hover:bg-red-50 dark:hover:bg-red-900/30 transition-colors">Refuser</button>
                                </form>
                                <form method="POST" action="">
                                    <input type="hidden" name="action" value="validate_reservation">
                                    <input type="hidden" name="reservation_id" value="<?php echo $res['id']; ?>">
                                    <input type="hidden" name="book_id" value="<?php echo $res['book_id']; ?>">
                                    <button type="submit"
                                        class="px-3 py-1 bg-indigo-600 text-white text-xs font-medium rounded hover:bg-indigo-700 transition-colors shadow-sm">Valider</button>
                                </form>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-100 dark:border-slate-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700 bg-green-50 dark:bg-green-900/20 flex justify-between items-center">
                <h2 class="text-lg font-bold text-green-800 dark:text-green-400">Prêts en cours (Validés)</h2>
                <span class="bg-green-200 dark:bg-green-800 text-green-800 dark:text-green-100 text-xs font-bold px-2 py-1 rounded-full">
                    <?php echo count($activeLoans); ?>
                </span>
            </div>

            <?php if (empty($activeLoans)): ?>
                <div class="p-8 text-center text-slate-500 dark:text-slate-400 italic">Aucun prêt en cours.</div>
            <?php else: ?>
                <ul class="divide-y divide-slate-100 dark:divide-slate-700">
                    <?php foreach ($activeLoans as $loan): ?>
                        <li class="p-4 hover:bg-slate-50 dark:hover:bg-slate-700 flex justify-between items-center">
                            <div>
                                <span class="font-bold text-slate-900 dark:text-white block">
                                    <?php echo htmlspecialchars($loan['book_title']); ?>
                                </span>
                                <span class="text-sm text-slate-500 dark:text-slate-400">Emprunté par <span class="font-medium text-slate-700 dark:text-slate-300">
                                        <?php echo htmlspecialchars($loan['username']); ?>
                                    </span></span>
                                <div class="text-xs text-slate-400 dark:text-slate-500 mt-1">Validé le
                                    <?php echo date('d/m/Y', strtotime($loan['created_at'])); ?>
                                </div>
                            </div>
                            <form method="POST" action="">
                                <input type="hidden" name="action" value="return_book">
                                <input type="hidden" name="reservation_id" value="<?php echo $loan['id']; ?>">
                                <button type="submit"
                                    class="px-3 py-1 bg-white dark:bg-slate-700 border border-indigo-200 dark:border-indigo-800 text-indigo-600 dark:text-indigo-400 text-xs font-medium rounded hover:bg-indigo-50 dark:hover:bg-indigo-900/30 transition-colors">Retourner</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

    </div>

    <div class="mt-8 grid grid-cols-1 <?php echo ($userRole === 'admin') ? 'lg:grid-cols-2' : ''; ?> gap-8">

        <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-100 dark:border-slate-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700 bg-slate-50 dark:bg-slate-850 flex justify-between items-center">
                <h2 class="text-lg font-bold text-slate-800 dark:text-white">Gestion du stock</h2>
                <a href="publish"
                    class="bg-indigo-600 text-white text-xs font-bold px-3 py-2 rounded-lg hover:bg-indigo-700 transition-colors flex items-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Ajouter un livre
                </a>
            </div>
            <div class="p-6">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                        <thead>
                            <tr>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">
                                    Titre</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">
                                    Stock actuel</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">
                                    Action</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-slate-800 divide-y divide-slate-200 dark:divide-slate-700">
                            <?php foreach ($allBooks as $book): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-slate-900 dark:text-white">
                                        <?php echo htmlspecialchars($book['title']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500 dark:text-slate-400">
                                        <?php echo $book['stock']; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500 dark:text-slate-400">
                                        <div class="flex items-center space-x-3">
                                            <form method="POST" action="" class="flex items-center space-x-2">
                                                <input type="hidden" name="action" value="update_stock">
                                                <input type="hidden" name="book_id" value="<?php echo $book['id']; ?>">
                                                <input type="number" name="stock" value="<?php echo $book['stock']; ?>"
                                                    min="0"
                                                    class="w-16 px-2 py-1 border border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded text-sm focus:ring-indigo-500 focus:border-indigo-500">
                                                <button type="submit"
                                                    class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300 text-xs font-medium">Mettre
                                                    à
                                                    jour</button>
                                            </form>
                                            <span class="text-slate-300 dark:text-slate-600">|</span>
                                            <a href="edit_book.php?id=<?php echo $book['id']; ?>"
                                                class="text-blue-600 dark:text-blue-400 hover:text-blue-900 dark:hover:text-blue-300 text-xs font-medium flex items-center">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3 mr-1" fill="none"
                                                    viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                </svg>
                                                Modifier
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <?php if ($userRole === 'admin'): ?>
            <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-100 dark:border-slate-700 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700 bg-indigo-50 dark:bg-indigo-900/20 flex justify-between items-center">
                    <h2 class="text-lg font-bold text-indigo-900 dark:text-indigo-300">Gestion des utilisateurs</h2>
                    <span
                        class="bg-indigo-200 dark:bg-indigo-800 text-indigo-800 dark:text-indigo-100 text-xs font-bold px-2 py-1 rounded-full"><?php echo count($allUsers); ?></span>
                </div>
                <div class="p-6">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                            <thead>
                                <tr>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">
                                        Utilisateur</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">
                                        Rôle</th>
                                    <th
                                        class="px-6 py-3 text-right text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">
                                        Action</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white dark:bg-slate-800 divide-y divide-slate-200 dark:divide-slate-700">
                                <?php foreach ($allUsers as $user): ?>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center">
                                                <div
                                                    class="h-8 w-8 rounded-full bg-slate-100 dark:bg-slate-700 flex items-center justify-center text-slate-500 dark:text-slate-300 font-bold text-xs mr-3">
                                                    <?php echo strtoupper(substr($user['username'], 0, 2)); ?>
                                                </div>
                                                <div>
                                                    <div class="text-sm font-medium text-slate-900 dark:text-white">
                                                        <?php echo htmlspecialchars($user['username']); ?>
                                                    </div>
                                                    <div class="text-xs text-slate-400 dark:text-slate-500">
                                                        <?php echo htmlspecialchars($user['email']); ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        <?php
                                        if ($user['role'] === 'admin') {
                                            echo 'bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-300';
                                        } elseif ($user['role'] === 'librarian') {
                                            echo 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300';
                                        } else {
                                            echo 'bg-slate-100 text-slate-800 dark:bg-slate-700 dark:text-slate-300';
                                        }
                                        ?>">
                                                <?php echo htmlspecialchars($user['role']); ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            <?php if ($user['id'] !== $_SESSION['user_id']): ?>
                                                <form method="POST" action=""
                                                    onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?');">
                                                    <input type="hidden" name="action" value="delete_user">
                                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                    <button type="submit" class="text-red-600 dark:text-red-400 hover:text-red-900 dark:hover:text-red-300">Supprimer</button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-slate-400 dark:text-slate-500 italic">Vous</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($userRole === 'admin'): ?>
            <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-100 dark:border-slate-700 overflow-hidden lg:col-span-2">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700 bg-pink-50 dark:bg-pink-900/20 flex justify-between items-center">
                    <h2 class="text-lg font-bold text-pink-900 dark:text-pink-300">Messages de contact</h2>
                    <span class="bg-pink-200 dark:bg-pink-800 text-pink-800 dark:text-pink-100 text-xs font-bold px-2 py-1 rounded-full"><?php echo count($contactMessages); ?></span>
                </div>
                <div class="p-6">
                    <?php if (empty($contactMessages)): ?>
                        <div class="text-center text-slate-500 dark:text-slate-400 italic">Aucun message.</div>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700">
                                <thead>
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Date</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Auteur</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Sujet</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider">Message</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white dark:bg-slate-800 divide-y divide-slate-200 dark:divide-slate-700">
                                    <?php foreach ($contactMessages as $msg): ?>
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500 dark:text-slate-400">
                                                <?php echo date('d/m/Y H:i', strtotime($msg['created_at'])); ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-medium text-slate-900 dark:text-white"><?php echo htmlspecialchars($msg['name']); ?></div>
                                                <div class="text-xs text-slate-500 dark:text-slate-400"><?php echo htmlspecialchars($msg['email']); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-900 dark:text-white font-medium">
                                                <?php echo htmlspecialchars($msg['subject']); ?>
                                            </td>
                                            <td class="px-6 py-4 text-sm text-slate-500 dark:text-slate-400 max-w-xs truncate">
                                                <?php echo htmlspecialchars($msg['message']); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php require_once 'includes/footer.php'; ?>