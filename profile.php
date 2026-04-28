<?php
require_once 'includes/header.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    
    $stmt = $pdo->prepare("UPDATE users SET phone = ?, email = ? WHERE id = ?");
    $stmt->execute([$phone, $email, $_SESSION['user_id']]);
    $success = "Datele de contact au fost actualizate.";
}

$stmt = $pdo->prepare("SELECT name, username, phone, email, role FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$userProfile = $stmt->fetch();
?>

<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-900">Profilul Meu</h1>
    <p class="text-gray-500 text-sm">Gestionează datele tale de contact care apar pe oferte.</p>
</div>

<?php if ($success): ?>
    <div class="bg-green-50 text-green-700 p-4 rounded-lg mb-6 border border-green-100 flex items-center gap-2">
        <i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($success) ?>
    </div>
<?php endif; ?>

<div class="max-w-2xl">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <form method="POST" class="space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nume Complet (Read-only)</label>
                    <input type="text" value="<?= htmlspecialchars($userProfile['name']) ?>" disabled class="w-full bg-gray-50 border-gray-300 rounded-lg shadow-sm text-gray-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Rol</label>
                    <span class="inline-block px-3 py-2 bg-slate-100 rounded-lg text-sm font-bold text-slate-700">
                        <?= $userProfile['role'] === 'admin' ? 'Administrator' : 'Reprezentant Vânzări' ?>
                    </span>
                </div>
            </div>

            <div class="pt-4 border-t border-gray-100">
                <h3 class="text-sm font-bold text-gray-900 uppercase tracking-wider mb-4">Date Contact Public (pe oferte)</h3>
                
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Telefon / WhatsApp</label>
                        <div class="relative">
                            <i class="fa-solid fa-phone absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                            <input type="text" name="phone" value="<?= htmlspecialchars($userProfile['phone'] ?? '') ?>" placeholder="+40 7xx xxx xxx" class="w-full pl-10 border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>
                        <p class="text-[10px] text-gray-500 mt-1">Acest număr va fi folosit pentru butoanele de "Sună" și "WhatsApp" din ofertele tale.</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Email Profesional</label>
                        <div class="relative">
                            <i class="fa-regular fa-envelope absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                            <input type="email" name="email" value="<?= htmlspecialchars($userProfile['email'] ?? '') ?>" placeholder="nume@proiect.ro" class="w-full pl-10 border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-6">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-6 rounded-xl transition-all shadow-lg shadow-blue-200">
                    Salvează Modificările
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
