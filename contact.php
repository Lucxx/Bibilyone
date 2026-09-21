<?php
require_once 'config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$message = '';
$error = '';
$success = '';

$user_id = null;
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $stmt = $pdo->prepare("SELECT username, email FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    if ($user) {
        $name = $user['username'];
        $email = $user['email'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedName = trim($_POST['name']);
    $submittedSubject = trim($_POST['subject']);
    $content = trim($_POST['message']);

    if (isset($_SESSION['user_id']) && isset($user)) {
        $name = $user['username'];
        $email = $user['email'];
    } else {
        $name = $submittedName;
        $email = trim($_POST['email']);
    }

    if (empty($name) || empty($email) || empty($submittedSubject) || empty($content)) {
        $error = "Tous les champs sont obligatoires.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format d'email invalide.";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO contact_messages (user_id, name, email, subject, message) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $name, $email, $submittedSubject, $content]);

            $success = "Votre message a été envoyé avec succès. Nous vous répondrons dans les plus brefs délais.";

            if (!isset($_SESSION['user_id'])) {
                $name = $email = '';
            }
            $subject = $content = '';

        } catch (PDOException $e) {
            $error = "Erreur lors de l'envoi du message : " . $e->getMessage();
        }
    }
}

require_once 'includes/header.php';
?>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="text-center mb-10">
        <h1 class="text-3xl font-bold text-slate-900 dark:text-white mb-4">Contactez-nous</h1>
        <p class="text-slate-600 dark:text-slate-300 max-w-2xl mx-auto">
            Une question ? Une suggestion ? N'hésitez pas à nous envoyer un message.
        </p>
    </div>

    <div
        class="bg-white dark:bg-slate-800 rounded-2xl shadow-xl border border-slate-100 dark:border-slate-700 overflow-hidden">
        <div class="md:flex">
            <div class="md:w-1/3 bg-indigo-600 dark:bg-indigo-900 p-8 text-white flex flex-col justify-between">
                <div>
                    <h3 class="text-xl font-bold mb-6">Informations</h3>
                    <div class="space-y-4">
                        <div class="flex items-start">
                            <svg class="h-6 w-6 mr-3 mt-1 opacity-80" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <p>123 Rue de la Bibliothèque,<br>75000 Paris, France</p>
                        </div>
                        <div class="flex items-center">
                            <svg class="h-6 w-6 mr-3 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                            <p>contact@bibilyone.fr</p>
                        </div>
                        <div class="flex items-center">
                            <svg class="h-6 w-6 mr-3 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                            </svg>
                            <p>+33 1 23 45 67 89</p>
                        </div>
                    </div>
                </div>
                <div class="mt-8 md:mt-0">
                    <p class="text-sm opacity-70">
                        Horaires d'ouverture :<br>
                        Lun - Ven : 9h - 18h<br>
                        Sam : 10h - 16h
                    </p>
                </div>
            </div>

            <div class="md:w-2/3 p-8">
                <?php if ($success): ?>
                    <div
                        class="mb-6 p-4 bg-green-50 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-xl border border-green-100 dark:border-green-800 flex items-center gap-3">
                        <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                clip-rule="evenodd"></path>
                        </svg>
                        <?php echo $success; ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div
                        class="mb-6 p-4 bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-400 rounded-xl border border-red-100 dark:border-red-800 flex items-center gap-3">
                        <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"
                                clip-rule="evenodd"></path>
                        </svg>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="contact.php" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="name"
                                class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Nom
                                complet</label>
                            <input type="text" id="name" name="name" required
                                value="<?php echo htmlspecialchars($name ?? ''); ?>" <?php echo isset($_SESSION['user_id']) ? 'readonly' : ''; ?> class="w-full px-4 py-3 border border-slate-200 dark:border-slate-600 dark:bg-slate-700
                            dark:text-white rounded-xl focus:ring-2 focus:ring-indigo-500 transition-all outline-none
                            <?php echo isset($_SESSION['user_id']) ? 'opacity-70 cursor-not-allowed' : ''; ?>">
                        </div>
                        <div>
                            <label for="email"
                                class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Email</label>
                            <input type="email" id="email" name="email" required
                                value="<?php echo htmlspecialchars($email ?? ''); ?>" <?php echo isset($_SESSION['user_id']) ? 'readonly' : ''; ?> class="w-full px-4 py-3 border border-slate-200 dark:border-slate-600 dark:bg-slate-700
                            dark:text-white rounded-xl focus:ring-2 focus:ring-indigo-500 transition-all outline-none
                            <?php echo isset($_SESSION['user_id']) ? 'opacity-70 cursor-not-allowed' : ''; ?>">
                        </div>
                    </div>

                    <div>
                        <label for="subject"
                            class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Sujet</label>
                        <input type="text" id="subject" name="subject" required
                            value="<?php echo htmlspecialchars($subject ?? ''); ?>"
                            class="w-full px-4 py-3 border border-slate-200 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-xl focus:ring-2 focus:ring-indigo-500 transition-all outline-none">
                    </div>

                    <div>
                        <label for="message"
                            class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Message</label>
                        <textarea id="message" name="message" rows="5" required
                            class="w-full px-4 py-3 border border-slate-200 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-xl focus:ring-2 focus:ring-indigo-500 transition-all outline-none resize-none"><?php echo htmlspecialchars($content ?? ''); ?></textarea>
                    </div>

                    <button type="submit"
                        class="w-full bg-indigo-600 text-white font-bold py-3 rounded-xl hover:bg-indigo-700 transition-all shadow-lg active:scale-[0.99] flex justify-center items-center">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path>
                        </svg>
                        Envoyer le message
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>