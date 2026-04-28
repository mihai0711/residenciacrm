<?php
require_once 'includes/header.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$land = null;
$parcels = [];
$error = '';
$success = '';

// Handle POST for basic land details
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_land') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $location_url = trim($_POST['location_url'] ?? '');
    $total_area_sqm = (float)($_POST['total_area_sqm'] ?? 0);
    $price_sqm = $_POST['price_sqm'] !== '' ? (float)$_POST['price_sqm'] : null;
    $price_total = $_POST['price_total'] !== '' ? (float)$_POST['price_total'] : null;
    $utilities_price = (float)($_POST['utilities_price'] ?? 0);
    $utilities_installed = isset($_POST['utilities_installed']) ? 1 : 0;
    $roads_price = (float)($_POST['roads_price'] ?? 0);
    $is_parcelled = isset($_POST['is_parcelled']) ? 1 : 0;
    $status = $_POST['status'] ?? 'available';

    if ($title) {
        if ($id) {
            $stmt = $pdo->prepare("UPDATE lands SET title = ?, description = ?, location_url = ?, total_area_sqm = ?, price_sqm = ?, price_total = ?, utilities_price = ?, utilities_installed = ?, roads_price = ?, is_parcelled = ?, status = ? WHERE id = ?");
            $stmt->execute([$title, $description, $location_url, $total_area_sqm, $price_sqm, $price_total, $utilities_price, $utilities_installed, $roads_price, $is_parcelled, $status, $id]);
            $success = "Terenul a fost actualizat.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO lands (title, description, location_url, total_area_sqm, price_sqm, price_total, utilities_price, utilities_installed, roads_price, is_parcelled, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$title, $description, $location_url, $total_area_sqm, $price_sqm, $price_total, $utilities_price, $utilities_installed, $roads_price, $is_parcelled, $status]);
            $id = $pdo->lastInsertId();
            redirect("land_edit.php?id=$id&success=created");
        }
    } else {
        $error = "Titlul este obligatoriu.";
    }
}

if (isset($_GET['success']) && $_GET['success'] === 'created') {
    $success = "Terenul a fost creat cu succes. Acum poți adăuga parcele, fișiere și harta.";
}

// Fetch land if editing
if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM lands WHERE id = ?");
    $stmt->execute([$id]);
    $land = $stmt->fetch();
    if (!$land) {
        die("Terenul nu a fost găsit.");
    }

    // Fetch parcels
    $stmt = $pdo->prepare("SELECT * FROM parcels WHERE land_id = ? ORDER BY name ASC");
    $stmt->execute([$id]);
    $parcels = $stmt->fetchAll();
}

?>

<div class="mb-6 flex justify-between items-center">
    <h1 class="text-2xl font-bold text-gray-900"><?= $id ? 'Editare Teren: ' . htmlspecialchars($land['title']) : 'Adaugă Teren Nou' ?></h1>
    <a href="lands.php" class="text-blue-600 hover:text-blue-800 font-medium">
        <i class="fa-solid fa-arrow-left"></i> Înapoi la listă
    </a>
</div>

<?php if ($error): ?>
    <div class="bg-red-50 text-red-600 p-4 rounded-lg mb-6 border border-red-100"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
    <div class="bg-green-50 text-green-600 p-4 rounded-lg mb-6 border border-green-100"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    
    <!-- Detalii Principale -->
    <div class="lg:col-span-1">
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 mb-6">
            <h2 class="text-lg font-semibold text-gray-800 mb-4 border-b border-gray-100 pb-2">Informații Generale</h2>
            
            <form method="POST" action="land_edit.php<?= $id ? "?id=$id" : "" ?>">
                <input type="hidden" name="action" value="save_land">
                
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nume / Titlu Teren *</label>
                        <input type="text" name="title" value="<?= htmlspecialchars($land['title'] ?? '') ?>" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Descriere (internă/publică)</label>
                        <textarea name="description" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"><?= htmlspecialchars($land['description'] ?? '') ?></textarea>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Suprafață (mp)</label>
                            <input type="number" step="0.01" name="total_area_sqm" id="land_area" value="<?= $land['total_area_sqm'] ?? '' ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" oninput="calcLandPrice()">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                            <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                <option value="available" <?= ($land['status'] ?? '') === 'available' ? 'selected' : '' ?>>Disponibil</option>
                                <option value="reserved" <?= ($land['status'] ?? '') === 'reserved' ? 'selected' : '' ?>>Rezervat</option>
                                <option value="sold" <?= ($land['status'] ?? '') === 'sold' ? 'selected' : '' ?>>Vândut</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Preț / mp (EUR)</label>
                            <input type="number" step="0.01" name="price_sqm" id="land_price_sqm" value="<?= $land['price_sqm'] ?? '' ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" oninput="calcLandPrice()">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Preț Total (Teren Bază) (EUR)</label>
                            <input type="number" step="0.01" name="price_total" id="land_price_total" value="<?= $land['price_total'] ?? '' ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" oninput="calcLandPriceSqm()">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4 border-t border-gray-100 mt-4 pt-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Cost Total Utilități (EUR)</label>
                            <input type="number" step="0.01" name="utilities_price" value="<?= $land['utilities_price'] ?? '0' ?>" class="w-full px-4 py-2 border border-indigo-200 bg-indigo-50/50 rounded-lg focus:ring-2 focus:ring-indigo-500" placeholder="Ex: cost canalizare">
                            <label class="flex items-center gap-2 mt-2 cursor-pointer">
                                <input type="checkbox" name="utilities_installed" value="1" <?= ($land['utilities_installed'] ?? 0) ? 'checked' : '' ?> class="text-indigo-600 focus:ring-indigo-500">
                                <span class="text-sm font-medium text-gray-700">Sunt trase deja utilitățile?</span>
                            </label>
                            <p class="text-xs text-gray-500 mt-1">Dacă da, se vor adăuga la preț și când vinzi tot terenul la pachet.</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Cost Drumuri Acces (EUR)</label>
                            <input type="number" step="0.01" name="roads_price" value="<?= $land['roads_price'] ?? '0' ?>" class="w-full px-4 py-2 border border-indigo-200 bg-indigo-50/50 rounded-lg focus:ring-2 focus:ring-indigo-500">
                            <p class="text-xs text-gray-500 mt-1">Se aplică doar dacă vinzi tot terenul rămas ca pachet.</p>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Link Google Maps (Opțional)</label>
                        <input type="url" name="location_url" value="<?= htmlspecialchars($land['location_url'] ?? '') ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" placeholder="https://maps.google.com/...">
                    </div>

                    <div class="flex items-center gap-2 mt-4 p-3 bg-purple-50 rounded-lg border border-purple-100">
                        <input type="checkbox" id="is_parcelled" name="is_parcelled" <?= ($land['is_parcelled'] ?? 0) ? 'checked' : '' ?> class="w-4 h-4 text-purple-600 rounded border-purple-300 focus:ring-purple-500">
                        <label for="is_parcelled" class="text-sm font-medium text-purple-800">Acest teren este parcelat</label>
                    </div>

                    <button type="submit" class="w-full mt-4 bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-lg transition-colors">
                        Salvează Informațiile
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Secțiuni adiacente (Parcele, Map, Media) -->
    <div class="lg:col-span-2">
        <?php if (!$id): ?>
            <div class="bg-blue-50 p-6 rounded-xl border border-blue-100 text-blue-800 flex items-center gap-4">
                <i class="fa-solid fa-circle-info text-2xl"></i>
                <p>Salvează informațiile generale ale terenului pentru a putea adăuga parcele, desena harta interactivă și încărca documente.</p>
            </div>
        <?php else: ?>
            
            <!-- Management Parcele (doar dacă e parcelat) -->
            <?php if ($land['is_parcelled']): ?>
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 mb-6">
                <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50/50">
                    <h2 class="text-lg font-semibold text-gray-800">Management Parcele</h2>
                    <button onclick="document.getElementById('addParcelModal').classList.remove('hidden')" class="bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1.5 rounded-lg text-sm font-medium transition-colors">
                        <i class="fa-solid fa-plus mr-1"></i> Adaugă Parcelă
                    </button>
                </div>
                <div class="p-6">
                    <?php if (empty($parcels)): ?>
                        <p class="text-gray-500 text-center py-4">Nu există parcele definite pentru acest teren.</p>
                    <?php else: ?>
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                            <?php foreach($parcels as $parcel): ?>
                                <div class="border border-gray-200 rounded-lg p-4 hover:border-blue-300 transition-colors">
                                    <div class="flex justify-between items-start mb-2">
                                        <h3 class="font-bold text-gray-800">Parcela <?= htmlspecialchars($parcel['name']) ?></h3>
                                        <span class="inline-flex w-3 h-3 rounded-full <?= $parcel['status'] == 'available' ? 'bg-emerald-500' : ($parcel['status'] == 'reserved' ? 'bg-amber-500' : 'bg-red-500') ?>" title="<?= $parcel['status'] ?>"></span>
                                    </div>
                                    <p class="text-sm text-gray-600 mb-1"><i class="fa-solid fa-vector-square w-4"></i> <?= $parcel['area_sqm'] ?> mp</p>
                                    <p class="text-sm font-medium text-gray-900"><i class="fa-solid fa-tag w-4 text-gray-400"></i> <?= $parcel['price_total'] ? number_format($parcel['price_total'], 2, ',', '.') . ' EUR' : '-' ?> <?= $parcel['price_sqm'] ? '('.number_format($parcel['price_sqm'], 2, ',', '.').' EUR/mp)' : '' ?></p>
                                    <?php if ($parcel['permit_price'] > 0): ?>
                                        <p class="text-xs text-indigo-600 mt-1"><i class="fa-solid fa-file-contract w-4"></i> Autorizație: +<?= number_format($parcel['permit_price'], 0, ',', '.') ?> EUR</p>
                                    <?php endif; ?>
                                    
                                    <div class="mt-3 pt-3 border-t border-gray-100 flex justify-between">
                                        <button class="text-xs text-blue-600 hover:underline">Editează</button>
                                        <form method="POST" action="parcel_action.php" onsubmit="return confirm('Ștergi această parcelă?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="parcel_id" value="<?= $parcel['id'] ?>">
                                            <input type="hidden" name="land_id" value="<?= $id ?>">
                                            <button type="submit" class="text-xs text-red-600 hover:underline">Șterge</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Harta interactivă (Oportunitate de a merge la un editor specializat) -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 mb-6">
                <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50/50">
                    <h2 class="text-lg font-semibold text-gray-800">Harta Interactivă (Planșă Teren)</h2>
                    <a href="land_map.php?id=<?= $id ?>" class="bg-indigo-600 hover:bg-indigo-700 text-white px-3 py-1.5 rounded-lg text-sm font-medium transition-colors">
                        <i class="fa-solid fa-map mr-1"></i> <?= $land['map_background_path'] ? 'Editează Harta' : 'Configurează Harta' ?>
                    </a>
                </div>
                <div class="p-6 text-center">
                    <?php if ($land['map_background_path']): ?>
                        <div class="relative inline-block border border-gray-200 rounded-lg overflow-hidden max-h-64">
                            <img src="<?= htmlspecialchars($land['map_background_path']) ?>" class="object-cover opacity-80" alt="Map Background">
                            <div class="absolute inset-0 flex items-center justify-center bg-black/10 hover:bg-black/20 transition-colors">
                                <a href="land_map.php?id=<?= $id ?>" class="bg-white/90 text-indigo-700 font-bold py-2 px-4 rounded shadow-lg backdrop-blur-sm">
                                    Deschide Editorul
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="py-8 text-gray-500">
                            <i class="fa-regular fa-map text-4xl mb-3 text-gray-300"></i>
                            <p>Nu există nicio hartă interactivă setată.</p>
                            <p class="text-sm">Pentru terenuri parcelate, poți încărca un plan și desena parcelele peste el.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Management Documente/Media -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 mb-6">
                <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50">
                    <h2 class="text-lg font-semibold text-gray-800">Fișiere și Documente</h2>
                </div>
                <div class="p-6">
                    <p class="text-sm text-gray-500 mb-4">Aici poți încărca acte (PDF, Word) care pot fi atașate ofertelor (ex: PUG, CF general).</p>
                    <a href="land_media.php?id=<?= $id ?>" class="inline-flex items-center justify-center w-full py-3 border-2 border-dashed border-gray-300 rounded-lg text-gray-600 hover:border-blue-500 hover:text-blue-600 transition-colors font-medium">
                        <i class="fa-solid fa-cloud-arrow-up mr-2 text-xl"></i> Gestionează Fișierele Terenului
                    </a>
                </div>
            </div>

        <?php endif; ?>
    </div>
</div>

<!-- Add Parcel Modal -->
<div id="addParcelModal" class="hidden fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true" onclick="document.getElementById('addParcelModal').classList.add('hidden')"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            <form method="POST" action="parcel_action.php">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="land_id" value="<?= $id ?>">
                
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4" id="modal-title">Adaugă Parcelă Nouă</h3>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Nume / Număr Parcelă</label>
                            <input type="text" name="name" required class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-emerald-500 focus:border-emerald-500">
                        </div>
                        <div class="grid grid-cols-1 mb-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Suprafață (mp)</label>
                                <input type="number" step="0.01" name="area_sqm" id="parcel_area" required class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-md" oninput="calcParcelPrice()">
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Preț/mp (EUR)</label>
                                <input type="number" step="0.01" name="price_sqm" id="parcel_price_sqm" class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-md" oninput="calcParcelPrice()">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Preț Total Bază (EUR)</label>
                                <input type="number" step="0.01" name="price_total" id="parcel_price_total" class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-md" oninput="calcParcelPriceSqm()">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Preț Autorizație Construire (EUR)</label>
                            <input type="number" step="0.01" name="permit_price" class="mt-1 w-full px-3 py-2 border border-indigo-200 bg-indigo-50/50 rounded-md" placeholder="0 = Fără autorizație">
                            <p class="text-xs text-gray-500 mt-1">Acest top-up se va adăuga peste prețul bazei când ofertezi.</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Status</label>
                            <select name="status" class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-md">
                                <option value="available">Disponibilă</option>
                                <option value="reserved">Rezervată</option>
                                <option value="sold">Vândută</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                    <button type="submit" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-emerald-600 text-base font-medium text-white hover:bg-emerald-700 focus:outline-none sm:ml-3 sm:w-auto sm:text-sm">
                        Adaugă
                    </button>
                    <button type="button" onclick="document.getElementById('addParcelModal').classList.add('hidden')" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                        Anulează
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function calcLandPrice() {
    let area = parseFloat(document.getElementById('land_area').value) || 0;
    let sqm = parseFloat(document.getElementById('land_price_sqm').value) || 0;
    if (area > 0 && sqm > 0) {
        document.getElementById('land_price_total').value = (area * sqm).toFixed(2);
    }
}
function calcLandPriceSqm() {
    let area = parseFloat(document.getElementById('land_area').value) || 0;
    let total = parseFloat(document.getElementById('land_price_total').value) || 0;
    if (area > 0 && total > 0) {
        document.getElementById('land_price_sqm').value = (total / area).toFixed(2);
    }
}
function calcParcelPrice() {
    let area = parseFloat(document.getElementById('parcel_area').value) || 0;
    let sqm = parseFloat(document.getElementById('parcel_price_sqm').value) || 0;
    if (area > 0 && sqm > 0) {
        document.getElementById('parcel_price_total').value = (area * sqm).toFixed(2);
    }
}
function calcParcelPriceSqm() {
    let area = parseFloat(document.getElementById('parcel_area').value) || 0;
    let total = parseFloat(document.getElementById('parcel_price_total').value) || 0;
    if (area > 0 && total > 0) {
        document.getElementById('parcel_price_sqm').value = (total / area).toFixed(2);
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>
