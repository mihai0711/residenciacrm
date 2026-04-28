<?php
require_once 'includes/header.php';

// Handle Add / Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    if ($action === 'save' && $name) {
        $id = (int)($_POST['client_id'] ?? 0);
        if ($id) {
            $stmt = $pdo->prepare("UPDATE clients SET name = ?, phone = ?, email = ?, notes = ? WHERE id = ?");
            $stmt->execute([$name, $phone, $email, $notes, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO clients (name, phone, email, notes, added_by_user_id) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $phone, $email, $notes, $_SESSION['user_id']]);
        }
        redirect('clients.php');
    }
}

// Handle Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_client_id']) && $_SESSION['user_role'] === 'admin') {
    $id = (int)$_POST['delete_client_id'];
    $pdo->prepare("DELETE FROM clients WHERE id = ?")->execute([$id]);
    redirect('clients.php');
}

$search = $_GET['search'] ?? '';

// Fetch clients
$query = "SELECT * FROM clients";
$params = [];
if ($search) {
    $query .= " WHERE name LIKE ? OR phone LIKE ? OR email LIKE ?";
    $params = ["%$search%", "%$search%", "%$search%"];
}
$query .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$clients = $stmt->fetchAll();

?>

<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold text-gray-900">CRM Clienți</h1>
    <button onclick="openClientModal()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium transition-colors shadow-sm inline-flex items-center gap-2">
        <i class="fa-solid fa-user-plus"></i> Adaugă Client
    </button>
</div>

<!-- Search -->
<div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6 flex items-center justify-between">
    <form method="GET" action="clients.php" class="flex-1 max-w-md relative">
        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Caută după nume, telefon, email..." class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
    </form>
</div>

<!-- List -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-gray-50 border-b border-gray-100 text-sm text-gray-500 font-medium">
                    <th class="py-4 px-6">Nume Client</th>
                    <th class="py-4 px-6">Contact</th>
                    <th class="py-4 px-6">Notițe</th>
                    <th class="py-4 px-6 text-right">Acțiuni</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 text-sm">
                <?php if (empty($clients)): ?>
                <tr>
                    <td colspan="4" class="py-8 px-6 text-center text-gray-500">
                        Nu a fost găsit niciun client.
                    </td>
                </tr>
                <?php else: ?>
                    <?php foreach($clients as $client): ?>
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="py-4 px-6 font-medium text-gray-900">
                            <?= htmlspecialchars($client['name']) ?>
                        </td>
                        <td class="py-4 px-6">
                            <?php if ($client['phone']): ?>
                                <div class="text-gray-600 mb-1"><i class="fa-solid fa-phone w-4 text-gray-400"></i> <?= htmlspecialchars($client['phone']) ?></div>
                            <?php endif; ?>
                            <?php if ($client['email']): ?>
                                <div class="text-gray-600"><i class="fa-solid fa-envelope w-4 text-gray-400"></i> <?= htmlspecialchars($client['email']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="py-4 px-6 text-gray-600 max-w-xs truncate" title="<?= htmlspecialchars($client['notes']) ?>">
                            <?= htmlspecialchars($client['notes'] ?: '-') ?>
                        </td>
                        <td class="py-4 px-6 text-right">
                            <div class="flex items-center justify-end gap-3">
                                <a href="client_details.php?id=<?= $client['id'] ?>" class="text-indigo-600 hover:text-indigo-900 transition-colors" title="Detalii și Istoric">
                                    <i class="fa-solid fa-address-card text-lg"></i>
                                </a>
                                <button onclick='openClientModal(<?= json_encode($client) ?>)' class="text-blue-600 hover:text-blue-900 transition-colors" title="Editează">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <?php if ($_SESSION['user_role'] === 'admin'): ?>
                                <form method="POST" class="inline" onsubmit="return confirm('Ești sigur că vrei să ștergi acest client? Se vor șterge și ofertele sale.');">
                                    <input type="hidden" name="delete_client_id" value="<?= $client['id'] ?>">
                                    <button type="submit" class="text-red-600 hover:text-red-900 transition-colors" title="Șterge">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Client -->
<div id="clientModal" class="hidden fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-900 bg-opacity-75 transition-opacity backdrop-blur-sm" aria-hidden="true" onclick="closeClientModal()"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        <div class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            <form method="POST" action="clients.php" id="clientForm">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="client_id" id="modal_client_id" value="">
                
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <h3 class="text-lg leading-6 font-bold text-gray-900 mb-4" id="modal-title">Adaugă Client</h3>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Nume Complet *</label>
                            <input type="text" name="name" id="modal_name" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Telefon</label>
                                <input type="text" name="phone" id="modal_phone" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                                <input type="email" name="email" id="modal_email" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Notițe Interne</label>
                            <textarea name="notes" id="modal_notes" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"></textarea>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse border-t border-gray-100">
                    <button type="submit" class="w-full inline-flex justify-center rounded-lg border border-transparent shadow-sm px-4 py-2 bg-blue-600 text-base font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:ml-3 sm:w-auto sm:text-sm transition-colors">
                        Salvează
                    </button>
                    <button type="button" onclick="closeClientModal()" class="mt-3 w-full inline-flex justify-center rounded-lg border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm transition-colors">
                        Anulează
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openClientModal(client = null) {
    document.getElementById('clientModal').classList.remove('hidden');
    if (client) {
        document.getElementById('modal-title').textContent = 'Editează Client';
        document.getElementById('modal_client_id').value = client.id;
        document.getElementById('modal_name').value = client.name;
        document.getElementById('modal_phone').value = client.phone || '';
        document.getElementById('modal_email').value = client.email || '';
        document.getElementById('modal_notes').value = client.notes || '';
    } else {
        document.getElementById('modal-title').textContent = 'Adaugă Client Nou';
        document.getElementById('clientForm').reset();
        document.getElementById('modal_client_id').value = '';
    }
}

function closeClientModal() {
    document.getElementById('clientModal').classList.add('hidden');
}
</script>

<?php require_once 'includes/footer.php'; ?>
