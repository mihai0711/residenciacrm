<?php
require_once 'includes/header.php';

// Handle delete
if (isset($_POST['delete_land_id']) && $_SESSION['user_role'] === 'admin') {
    $id = (int)$_POST['delete_land_id'];
    $pdo->prepare("DELETE FROM lands WHERE id = ?")->execute([$id]);
    redirect('lands.php');
}

$search = $_GET['search'] ?? '';

// Fetch lands
$query = "
    SELECT l.*, 
           (SELECT COUNT(*) FROM parcels p WHERE p.land_id = l.id) as parcels_count
    FROM lands l 
";
$params = [];
if ($search) {
    $query .= " WHERE l.title LIKE ? ";
    $params[] = "%$search%";
}
$query .= " ORDER BY l.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$lands = $stmt->fetchAll();

?>

<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold text-gray-900">Management Terenuri</h1>
    <a href="land_edit.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium transition-colors shadow-sm inline-flex items-center gap-2">
        <i class="fa-solid fa-plus"></i> Adaugă Teren
    </a>
</div>

<!-- Search and filters -->
<div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6 flex items-center justify-between">
    <form method="GET" action="lands.php" class="flex-1 max-w-md relative">
        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Caută după nume..." class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
    </form>
</div>

<!-- List -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-gray-50 border-b border-gray-100 text-sm text-gray-500 font-medium">
                    <th class="py-4 px-6">Nume Teren</th>
                    <th class="py-4 px-6">Tip</th>
                    <th class="py-4 px-6">Suprafață</th>
                    <th class="py-4 px-6">Status</th>
                    <th class="py-4 px-6 text-right">Acțiuni</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 text-sm">
                <?php if (empty($lands)): ?>
                <tr>
                    <td colspan="5" class="py-8 px-6 text-center text-gray-500">
                        Nu a fost găsit niciun teren.
                    </td>
                </tr>
                <?php else: ?>
                    <?php foreach($lands as $land): ?>
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="py-4 px-6 font-medium text-gray-900">
                            <?= htmlspecialchars($land['title']) ?>
                        </td>
                        <td class="py-4 px-6">
                            <?php if ($land['is_parcelled']): ?>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                                    Parcelat (<?= $land['parcels_count'] ?> parcele)
                                </span>
                            <?php else: ?>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                    Unitar
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="py-4 px-6 text-gray-600">
                            <?= number_format($land['total_area_sqm'], 0, ',', '.') ?> mp
                        </td>
                        <td class="py-4 px-6">
                            <?php
                                $statusClasses = [
                                    'available' => 'bg-emerald-100 text-emerald-800',
                                    'reserved' => 'bg-amber-100 text-amber-800',
                                    'sold' => 'bg-red-100 text-red-800'
                                ];
                                $statusLabels = [
                                    'available' => 'Disponibil',
                                    'reserved' => 'Rezervat',
                                    'sold' => 'Vândut'
                                ];
                                $class = $statusClasses[$land['status']] ?? 'bg-gray-100';
                                $label = $statusLabels[$land['status']] ?? $land['status'];
                            ?>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?= $class ?>">
                                <?= $label ?>
                            </span>
                        </td>
                        <td class="py-4 px-6 text-right">
                            <div class="flex items-center justify-end gap-3">
                                <a href="land_edit.php?id=<?= $land['id'] ?>" class="text-blue-600 hover:text-blue-900 transition-colors" title="Editează/Detalii">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </a>
                                <?php if ($_SESSION['user_role'] === 'admin'): ?>
                                <form method="POST" class="inline" onsubmit="return confirm('Ești sigur că vrei să ștergi acest teren? Se vor șterge și parcelele aferente.');">
                                    <input type="hidden" name="delete_land_id" value="<?= $land['id'] ?>">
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

<?php require_once 'includes/footer.php'; ?>
