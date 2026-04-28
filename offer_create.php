<?php
require_once 'includes/header.php';

// Quick migration for V6 features
try {
    $pdo->exec("ALTER TABLE offers ADD COLUMN last_viewed_at TIMESTAMP NULL DEFAULT NULL");
    $pdo->exec("ALTER TABLE offers ADD COLUMN valid_until DATE DEFAULT NULL");
} catch(PDOException $e) {
    // Columns might already exist, ignore
}

// Fetch available clients
$clients = $pdo->query("SELECT * FROM clients ORDER BY name ASC")->fetchAll();

// Fetch available lands, parcels, and documents
$lands = $pdo->query("SELECT * FROM lands WHERE status != 'sold' ORDER BY title ASC")->fetchAll();
$parcels = $pdo->query("SELECT * FROM parcels WHERE status != 'sold'")->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_ASSOC); // Grouped by land_id
$documents = $pdo->query("SELECT * FROM media WHERE is_document = 1 AND reference_type = 'land'")->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_ASSOC); // Grouped by land_id (reference_id)

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $client_id = (int)($_POST['client_id'] ?? 0);
            $title = trim($_POST['title'] ?? '');
            $message = trim($_POST['message'] ?? '');
            $language = $_POST['language'] ?? 'ro';
            $selected_lands = $_POST['lands'] ?? [];
            $selected_parcels = $_POST['parcels'] ?? [];
            $selected_documents = $_POST['documents'] ?? [];

            if (!$client_id) {
                $error = "Trebuie să selectezi un client.";
            } elseif (empty($selected_lands) && empty($selected_parcels)) {
                $error = "Trebuie să selectezi cel puțin un teren sau o parcelă pentru ofertă.";
            } else {
                $token = generateToken();
                
                $pdo->beginTransaction();
                try {
                    $validityDays = isset($_POST['validity_days']) ? (int)$_POST['validity_days'] : 0;
                    $validUntil = null;
                    if ($validityDays > 0) {
                        $validUntil = date('Y-m-d', strtotime("+$validityDays days"));
                    }

                    $stmt = $pdo->prepare("INSERT INTO offers (client_id, created_by_user_id, unique_token, title, message, language, valid_until) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$client_id, $_SESSION['user_id'], $token, $title, $message, $language, $validUntil]);
            $offer_id = $pdo->lastInsertId();

            // Insert Lands or Remaining Land
            if (!empty($selected_lands)) {
                foreach ($selected_lands as $l_id) {
                    $mode = $_POST['land_mode'][$l_id] ?? 'parcels';
                    $c_price = $_POST['land_price'][$l_id] ?? null;
                    if ($c_price === '') $c_price = null;
                    
                    if ($mode === 'remaining') {
                        // Calculate breakdown for remaining land
                        $stmt = $pdo->prepare("SELECT SUM(price_total) as sum_parcels FROM parcels WHERE land_id = ? AND status = 'available'");
                        $stmt->execute([$l_id]);
                        $sum_p = $stmt->fetchColumn() ?: 0;
                        
                        $stmt = $pdo->prepare("SELECT * FROM lands WHERE id = ?");
                        $stmt->execute([$l_id]);
                        $l_info = $stmt->fetch();
                        
                        $utils_price = $l_info['utilities_installed'] ? $l_info['utilities_price'] : 0;
                        
                        $breakdown = json_encode([
                            'base_price' => $sum_p,
                            'roads_price' => $l_info['roads_price'],
                            'utilities_price' => $utils_price
                        ]);
                        
                        $stmt = $pdo->prepare("INSERT INTO offer_items (offer_id, item_type, item_id, custom_price, price_breakdown) VALUES (?, 'remaining_land', ?, ?, ?)");
                        $stmt->execute([$offer_id, $l_id, $c_price, $breakdown]);
                    } else {
                        // Normal land selection (unparcelled)
                        $stmt = $pdo->prepare("INSERT INTO offer_items (offer_id, item_type, item_id, custom_price) VALUES (?, 'land', ?, ?)");
                        $stmt->execute([$offer_id, $l_id, $c_price]);
                    }
                }
            }

            // Insert Parcels
            if (!empty($selected_parcels)) {
                $stmt = $pdo->prepare("INSERT INTO offer_items (offer_id, item_type, item_id, custom_price, price_breakdown) VALUES (?, 'parcel', ?, ?, ?)");
                foreach ($selected_parcels as $p_id) {
                    $c_price = $_POST['parcel_price'][$p_id] ?? null;
                    if ($c_price === '') $c_price = null;
                    
                    // Check if parent land mode is parcels (to avoid inserting parcels when selling entire land)
                    // Find parent land
                    $pStmt = $pdo->prepare("SELECT p.*, l.utilities_price, (SELECT COUNT(*) FROM parcels WHERE land_id = l.id) as total_parcels FROM parcels p JOIN lands l ON p.land_id = l.id WHERE p.id = ?");
                    $pStmt->execute([$p_id]);
                    $p_info = $pStmt->fetch();
                    
                    $l_id = $p_info['land_id'];
                    $mode = $_POST['land_mode'][$l_id] ?? 'parcels';
                    
                    if ($mode === 'parcels') {
                        $utils_share = $p_info['total_parcels'] > 0 ? ($p_info['utilities_price'] / $p_info['total_parcels']) : 0;
                        $breakdown = json_encode([
                            'base_price' => $p_info['price_total'],
                            'permit_price' => $p_info['permit_price'],
                            'utilities_share' => $utils_share
                        ]);
                        
                        $stmt->execute([$offer_id, $p_id, $c_price, $breakdown]);
                    }
                }
            }

            // Insert Documents
            if (!empty($selected_documents)) {
                $stmt = $pdo->prepare("INSERT INTO offer_documents (offer_id, media_id) VALUES (?, ?)");
                foreach ($selected_documents as $doc_id) {
                    $stmt->execute([$offer_id, $doc_id]);
                }
            }

            $pdo->commit();
            redirect("offers.php");
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Eroare la salvarea ofertei: " . $e->getMessage();
        }
    }
}
?>

<div class="mb-6 flex justify-between items-center">
    <h1 class="text-2xl font-bold text-gray-900">Generator Oferte</h1>
    <a href="offers.php" class="text-blue-600 hover:text-blue-800 font-medium">
        <i class="fa-solid fa-arrow-left"></i> Înapoi la oferte
    </a>
</div>

<?php if ($error): ?>
    <div class="bg-red-50 text-red-600 p-4 rounded-lg mb-6 border border-red-100"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="POST" action="offer_create.php" class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    
    <!-- Left Column (General info) -->
    <div class="lg:col-span-1 space-y-6">
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
            <h2 class="text-lg font-semibold text-gray-800 mb-4 pb-2 border-b">1. Detalii Ofertă</h2>
            
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Selectează Clientul *</label>
                    <select name="client_id" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Alege un client --</option>
                        <?php foreach($clients as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?> (<?= htmlspecialchars($c['phone'] ?? $c['email']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <p class="text-xs text-gray-500 mt-1"><a href="clients.php" class="text-blue-600 hover:underline">Adaugă un client nou</a></p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Titlu Ofertă (Intern & Public)</label>
                    <input type="text" name="title" placeholder="Ex: Ofertă Loturi Ghimbav Est" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Mesaj Personalizat</label>
                    <textarea name="message" rows="4" placeholder="Mesaj ce va fi afișat pe pagina ofertei..." class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Limba Ofertei</label>
                    <select name="language" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="ro">Română (Implicit)</option>
                        <option value="en">English (Engleză)</option>
                        <option value="he">עברית (Ebraică)</option>
                    </select>
                    <p class="text-xs text-gray-500 mt-1"><i class="fa-solid fa-language text-blue-500"></i> Sistemul va traduce automat interfața și conținutul pentru client.</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Valabilitate Ofertă (Opțional)</label>
                    <select name="validity_days" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="0">Fără expirare</option>
                        <option value="7">7 Zile (Urgență ridicată)</option>
                        <option value="14">14 Zile (Standard)</option>
                        <option value="30">30 Zile (Relaxat)</option>
                    </select>
                    <p class="text-xs text-gray-500 mt-1">Dacă expiră, clientul nu va mai vedea prețurile și disponibilitatea pe link.</p>
                </div>
            </div>
            
            <button type="submit" class="w-full mt-6 bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-4 rounded-lg transition-colors shadow-sm">
                Salvează și Generează Link
            </button>
        </div>
    </div>

    <!-- Right Column (Selection) -->
    <div class="lg:col-span-2">
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
            <h2 class="text-lg font-semibold text-gray-800 mb-4 pb-2 border-b">2. Selectează Proprietățile și Documentele</h2>
            <p class="text-sm text-gray-500 mb-6">Bifează terenurile, parcelele și documentele pe care vrei ca acest client să le poată accesa. Dacă nu selectezi anumite documente, ele nu vor fi vizibile pe link-ul ofertei.</p>

            <div class="space-y-6 max-h-[600px] overflow-y-auto pr-2">
                <?php foreach($lands as $land): ?>
                    <div class="border border-gray-200 rounded-lg p-4 bg-gray-50/50" x-data="{ checked: false, mode: 'parcels' }">
                        <!-- Land Header -->
                        <div class="flex items-center gap-3 justify-between">
                            <div class="flex items-center gap-3">
                                <input type="checkbox" name="lands[]" value="<?= $land['id'] ?>" id="land_<?= $land['id'] ?>" class="mt-1 w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500" x-model="checked">
                                <label for="land_<?= $land['id'] ?>" class="font-bold text-gray-900 cursor-pointer">
                                    <?= htmlspecialchars($land['title']) ?> 
                                    <span class="text-sm font-normal text-gray-500">(<?= number_format($land['total_area_sqm'], 0, ',', '.') ?> mp)</span>
                                </label>
                            </div>
                            <div x-show="checked" x-transition class="flex items-center gap-2">
                                <span class="text-xs text-gray-500">Preț Ofertat:</span>
                                <input type="number" step="0.01" name="land_price[<?= $land['id'] ?>]" value="" placeholder="Lăsați gol pt. standard" class="w-32 px-2 py-1 text-sm border border-gray-300 rounded focus:ring-blue-500 focus:border-blue-500">
                                <span class="text-sm text-gray-600">EUR</span>
                            </div>
                        </div>

                        <!-- Parcels & Mode Selection (if any) -->
                        <?php if ($land['is_parcelled'] && isset($parcels[$land['id']])): ?>
                            
                            <div x-show="checked" x-transition class="mt-3 ml-7 bg-white p-3 border border-gray-200 rounded-lg shadow-sm">
                                <p class="text-sm font-semibold text-gray-800 mb-2">Cum dorești să ofertezi acest teren?</p>
                                <div class="flex gap-4 mb-4">
                                    <label class="flex items-center gap-2 cursor-pointer">
                                        <input type="radio" name="land_mode[<?= $land['id'] ?>]" value="parcels" x-model="mode" class="text-blue-600 focus:ring-blue-500">
                                        <span class="text-sm text-gray-700">Loturi Individuale</span>
                                    </label>
                                    <label class="flex items-center gap-2 cursor-pointer">
                                        <input type="radio" name="land_mode[<?= $land['id'] ?>]" value="remaining" x-model="mode" class="text-blue-600 focus:ring-blue-500">
                                        <span class="text-sm text-gray-700">Tot Terenul Rămas (inclusiv drumuri)</span>
                                    </label>
                                </div>
                                
                                <!-- Parcels List (Only show if mode is 'parcels') -->
                                <div x-show="mode === 'parcels'">
                                    <p class="text-xs text-gray-500 mb-2">Bifează parcelele pe care dorești să le incluzi în ofertă:</p>
                                    <div class="grid grid-cols-1 gap-2">
                                        <?php foreach($parcels[$land['id']] as $parcel): ?>
                                            <div class="flex flex-wrap items-center justify-between gap-2 p-2 border border-gray-200 rounded hover:border-indigo-300 transition-colors" x-data="{ pChecked: false }">
                                                <label class="flex items-center gap-2 cursor-pointer flex-1">
                                                    <input type="checkbox" name="parcels[]" value="<?= $parcel['id'] ?>" class="text-indigo-600 rounded focus:ring-indigo-500" x-model="pChecked">
                                                    <span class="text-sm text-gray-800 font-medium">Parcela <?= htmlspecialchars($parcel['name']) ?></span>
                                                    <span class="text-xs text-gray-500 ml-2"><?= $parcel['area_sqm'] ?> mp</span>
                                                </label>
                                                <div x-show="pChecked" x-transition class="flex items-center gap-2 ml-auto">
                                                    <span class="text-xs text-gray-500">Preț Custom:</span>
                                                    <input type="number" step="0.01" name="parcel_price[<?= $parcel['id'] ?>]" value="" placeholder="Preț..." class="w-24 px-2 py-1 text-xs border border-gray-300 rounded focus:ring-indigo-500 focus:border-indigo-500">
                                                    <span class="text-xs text-gray-600">EUR</span>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                            
                        <?php endif; ?>

                        <!-- Documents (if any) -->
                        <?php if (isset($documents[$land['id']])): ?>
                            <div class="mt-3 ml-7 pl-4 border-l-2 border-red-100">
                                <p class="text-sm font-semibold text-gray-600 mb-2">Alege Documentele permise la descărcare:</p>
                                <div class="space-y-2">
                                    <?php foreach($documents[$land['id']] as $doc): ?>
                                        <label class="flex items-center gap-2 cursor-pointer">
                                            <input type="checkbox" name="documents[]" value="<?= $doc['id'] ?>" class="text-red-600 rounded focus:ring-red-500">
                                            <i class="fa-regular fa-file-pdf text-red-400"></i>
                                            <span class="text-sm text-gray-700"><?= htmlspecialchars($doc['file_name']) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

        </div>
    </div>
</form>

<?php require_once 'includes/footer.php'; ?>
