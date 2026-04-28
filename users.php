<?php
require_once 'includes/header.php';
requireAdmin();

$success = '';
$error = '';

// Handle Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user_id'])) {
    $id = (int)$_POST['delete_user_id'];
    
    // Don't delete yourself
    if ($id === $_SESSION['user_id']) {
        $error = "Nu te poți șterge pe tine însuți.";
    } else {
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
        $success = "Utilizatorul a fost șters.";
    }
}

// Handle Add User
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_user') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $name = trim($_POST['name']);
    $role = $_POST['role'];
    
    if ($username && $password && $name) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        try {
            $stmt = $pdo->prepare("INSERT INTO users (username, password_hash, role, name) VALUES (?, ?, ?, ?)");
            $stmt->execute([$username, $hash, $role, $name]);
            $success = "Utilizator adăugat cu succes.";
        } catch (PDOException $e) {
            $error = "Eroare: Username-ul există deja.";
        }
    } else {
        $error = "Toate câmpurile sunt obligatorii.";
    }
}

// Fetch users
$users = $pdo->query("SELECT id, username, name, role, created_at FROM users ORDER BY created_at DESC")->fetchAll();
?>

<div class="mb-6 flex justify-between items-center">
    <h1 class="text-2xl font-bold text-gray-900">Gestionare Utilizatori</h1>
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

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    
    <!-- Add User Form -->
    <div class="lg:col-span-1">
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
            <h2 class="text-lg font-semibold text-gray-800 mb-4 pb-2 border-b">Adaugă Utilizator Nou</h2>
            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="add_user">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nume Complet</label>
                    <input type="text" name="name" required class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Username</label>
                    <input type="text" name="username" required class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Parolă</label>
                    <input type="password" name="password" required class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Rol</label>
                    <select name="role" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="agent">Reprezentant (Acces limitat)</option>
                        <option value="admin">Administrator (Acces total)</option>
                    </select>
                </div>
                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-lg transition-colors">
                    Creează Utilizator
                </button>
            </form>
        </div>
    </div>

    <!-- Users List -->
    <div class="lg:col-span-2">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-100 text-sm text-gray-500 font-medium">
                        <th class="py-4 px-6">Utilizator</th>
                        <th class="py-4 px-6">Rol</th>
                        <th class="py-4 px-6">Creat la</th>
                        <th class="py-4 px-6 text-right">Acțiuni</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm">
                    <?php foreach($users as $user): ?>
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="py-4 px-6">
                            <div class="font-bold text-gray-900"><?= htmlspecialchars($user['name']) ?></div>
                            <div class="text-xs text-gray-500">@<?= htmlspecialchars($user['username']) ?></div>
                        </td>
                        <td class="py-4 px-6">
                            <?php if ($user['role'] === 'admin'): ?>
                                <span class="px-2 py-1 bg-purple-100 text-purple-700 rounded-full text-xs font-bold">Admin</span>
                            <?php else: ?>
                                <span class="px-2 py-1 bg-blue-100 text-blue-700 rounded-full text-xs font-bold">Reprezentant</span>
                            <?php endif; ?>
                        </td>
                        <td class="py-4 px-6 text-gray-500">
                            <?= date('d.m.Y', strtotime($user['created_at'])) ?>
                        </td>
                        <td class="py-4 px-6 text-right">
                            <?php if ($user['id'] !== $_SESSION['user_id']): ?>
                            <form method="POST" class="inline" onsubmit="return confirm('Ștergi acest utilizator?');">
                                <input type="hidden" name="delete_user_id" value="<?= $user['id'] ?>">
                                <button type="submit" class="text-red-500 hover:text-red-700 transition-colors p-2">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?php require_once 'includes/footer.php'; ?>
