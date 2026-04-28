<?php
require_once 'includes/header.php';

// Quick migration for V9 (Settings)
try {
    $pdo->exec("ALTER TABLE users ADD COLUMN phone VARCHAR(50) DEFAULT NULL");
    $pdo->exec("ALTER TABLE users ADD COLUMN email VARCHAR(100) DEFAULT NULL");
} catch(PDOException $e) { }

// Create table if not exists (fallback)
$pdo->exec("CREATE TABLE IF NOT EXISTS `settings` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `setting_key` VARCHAR(50) NOT NULL UNIQUE,
    `setting_value` TEXT
)");
$pdo->exec("INSERT IGNORE INTO `settings` (`setting_key`, `setting_value`) VALUES ('company_logo', '')");

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['jpg', 'jpeg', 'png', 'svg', 'webp'];
        $filename = $_FILES['logo']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed)) {
            $error = "Extensie nepermisă. Folosește JPG, PNG, SVG sau WEBP.";
        } else {
            $newFilename = 'logo_' . time() . '.' . $ext;
            $uploadPath = 'public/uploads/' . $newFilename;

            if (!is_dir('public/uploads')) {
                mkdir('public/uploads', 0777, true);
            }

            if (move_uploaded_file($_FILES['logo']['tmp_name'], $uploadPath)) {
                $stmt = $pdo->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = 'company_logo'");
                $stmt->execute([$uploadPath]);
                $success = "Logo-ul a fost încărcat cu succes!";
            } else {
                $error = "Eroare la încărcarea fișierului.";
            }
        }
    }
}

$stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'company_logo'");
$currentLogo = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT name, username, phone, email FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$userProfile = $stmt->fetch();
?>

<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-900">Setări Platformă</h1>
</div>

<?php if ($success): ?>
    <div class="bg-green-50 text-green-700 p-4 rounded-lg mb-6 border border-green-100 flex items-center gap-2">
        <i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($success) ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="bg-red-50 text-red-700 p-4 rounded-lg mb-6 border border-red-100 flex items-center gap-2">
        <i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<div class="max-w-2xl">
    <!-- Identitate Vizuala -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 h-fit">
        <h2 class="text-lg font-semibold text-gray-800 mb-4 pb-2 border-b flex items-center gap-2">
            <i class="fa-solid fa-palette text-indigo-500"></i> Identitate Vizuală (Logo)
        </h2>
        <p class="text-sm text-gray-500 mb-6">Acest logo va fi afișat pe pagina publică a ofertelor și pe fișierele PDF generate pentru clienți.</p>

        <form method="POST" enctype="multipart/form-data" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Încarcă un logo nou</label>
                <input type="file" name="logo" accept="image/*" required class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer">
            </div>
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-lg transition-colors w-full">
                Salvează Logo
            </button>
        </form>
        
        <div class="mt-6 border-t border-gray-100 pt-4">
            <p class="text-sm font-medium text-gray-700 mb-2">Logo Curent:</p>
            <div class="bg-slate-50 border border-slate-200 rounded-lg p-4 flex items-center justify-center min-h-[120px]">
                <?php if ($currentLogo && file_exists($currentLogo)): ?>
                    <img src="<?= htmlspecialchars($currentLogo) ?>" alt="Logo" class="max-w-full max-h-[100px] object-contain">
                <?php else: ?>
                    <span class="text-sm text-gray-400">Niciun logo setat.</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
