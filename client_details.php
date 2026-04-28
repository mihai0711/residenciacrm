<?php
require_once 'includes/header.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) {
    redirect('clients.php');
}

// Handle Add Interaction
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_interaction') {
    $type = $_POST['type'] ?? 'note';
    $notes = trim($_POST['notes'] ?? '');
    
    if ($notes) {
        $stmt = $pdo->prepare("INSERT INTO client_interactions (client_id, user_id, type, notes) VALUES (?, ?, ?, ?)");
        $stmt->execute([$id, $_SESSION['user_id'], $type, $notes]);
        redirect("client_details.php?id=$id");
    }
}

// Fetch Client Details
$stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
$stmt->execute([$id]);
$client = $stmt->fetch();

if (!$client) {
    die("Client invalid.");
}

// Fetch Interactions
$stmt = $pdo->prepare("
    SELECT ci.*, u.name as agent_name 
    FROM client_interactions ci 
    JOIN users u ON ci.user_id = u.id 
    WHERE ci.client_id = ? 
    ORDER BY ci.created_at DESC
");
$stmt->execute([$id]);
$interactions = $stmt->fetchAll();

// Fetch Offers for this client
$stmt = $pdo->prepare("SELECT * FROM offers WHERE client_id = ? ORDER BY created_at DESC");
$stmt->execute([$id]);
$offers = $stmt->fetchAll();

$typeIcons = [
    'call' => ['icon' => 'fa-phone', 'color' => 'bg-green-100 text-green-600', 'label' => 'Apel Telefonic'],
    'email' => ['icon' => 'fa-envelope', 'color' => 'bg-blue-100 text-blue-600', 'label' => 'Email Trimis'],
    'meeting' => ['icon' => 'fa-handshake', 'color' => 'bg-purple-100 text-purple-600', 'label' => 'Întâlnire / Vizionare'],
    'note' => ['icon' => 'fa-sticky-note', 'color' => 'bg-amber-100 text-amber-600', 'label' => 'Notiță Internă']
];

?>

<div class="mb-6 flex justify-between items-center">
    <h1 class="text-2xl font-bold text-gray-900">Detalii Client: <?= htmlspecialchars($client['name']) ?></h1>
    <a href="clients.php" class="text-blue-600 hover:text-blue-800 font-medium">
        <i class="fa-solid fa-arrow-left"></i> Înapoi la CRM
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    
    <!-- Left Column: Info & Form -->
    <div class="lg:col-span-1 space-y-6">
        
        <!-- Info Card -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
            <h2 class="text-lg font-semibold text-gray-800 mb-4 pb-2 border-b">Informații Contact</h2>
            <div class="space-y-3 text-sm">
                <div class="flex items-start gap-3">
                    <i class="fa-solid fa-user text-gray-400 mt-0.5"></i>
                    <div>
                        <p class="font-medium text-gray-900"><?= htmlspecialchars($client['name']) ?></p>
                    </div>
                </div>
                <?php if($client['phone']): ?>
                <div class="flex items-start gap-3">
                    <i class="fa-solid fa-phone text-gray-400 mt-0.5"></i>
                    <div>
                        <a href="tel:<?= htmlspecialchars($client['phone']) ?>" class="text-blue-600 hover:underline"><?= htmlspecialchars($client['phone']) ?></a>
                    </div>
                </div>
                <?php endif; ?>
                <?php if($client['email']): ?>
                <div class="flex items-start gap-3">
                    <i class="fa-solid fa-envelope text-gray-400 mt-0.5"></i>
                    <div>
                        <a href="mailto:<?= htmlspecialchars($client['email']) ?>" class="text-blue-600 hover:underline"><?= htmlspecialchars($client['email']) ?></a>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if($client['notes']): ?>
                <div class="mt-4 pt-4 border-t border-gray-100">
                    <p class="text-xs text-gray-500 font-semibold uppercase tracking-wider mb-1">Notițe Generale</p>
                    <p class="text-gray-700 whitespace-pre-line"><?= htmlspecialchars($client['notes']) ?></p>
                </div>
                <?php endif; ?>
            </div>
            <div class="mt-6">
                <a href="offer_create.php" class="w-full inline-flex justify-center items-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg font-medium transition-colors">
                    <i class="fa-solid fa-plus"></i> Generează Ofertă Nouă
                </a>
            </div>
        </div>

        <!-- Add Interaction Form -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
            <h2 class="text-lg font-semibold text-gray-800 mb-4 pb-2 border-b">Adaugă Interacțiune</h2>
            <form method="POST">
                <input type="hidden" name="action" value="add_interaction">
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Tip Interacțiune</label>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="cursor-pointer">
                            <input type="radio" name="type" value="call" class="peer sr-only">
                            <div class="text-center px-3 py-2 border border-gray-200 rounded-lg peer-checked:bg-green-50 peer-checked:border-green-500 peer-checked:text-green-700 hover:bg-gray-50 text-sm transition-colors">
                                <i class="fa-solid fa-phone mb-1 block"></i> Apel
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="type" value="meeting" class="peer sr-only">
                            <div class="text-center px-3 py-2 border border-gray-200 rounded-lg peer-checked:bg-purple-50 peer-checked:border-purple-500 peer-checked:text-purple-700 hover:bg-gray-50 text-sm transition-colors">
                                <i class="fa-solid fa-handshake mb-1 block"></i> Întâlnire
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="type" value="email" class="peer sr-only">
                            <div class="text-center px-3 py-2 border border-gray-200 rounded-lg peer-checked:bg-blue-50 peer-checked:border-blue-500 peer-checked:text-blue-700 hover:bg-gray-50 text-sm transition-colors">
                                <i class="fa-solid fa-envelope mb-1 block"></i> Email
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="type" value="note" class="peer sr-only" checked>
                            <div class="text-center px-3 py-2 border border-gray-200 rounded-lg peer-checked:bg-amber-50 peer-checked:border-amber-500 peer-checked:text-amber-700 hover:bg-gray-50 text-sm transition-colors">
                                <i class="fa-solid fa-sticky-note mb-1 block"></i> Notiță
                            </div>
                        </label>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Detalii</label>
                    <textarea name="notes" required rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500" placeholder="A adăugat..."></textarea>
                </div>
                
                <button type="submit" class="w-full bg-slate-800 hover:bg-slate-900 text-white font-medium py-2 px-4 rounded-lg transition-colors">
                    Salvează în Istoric
                </button>
            </form>
        </div>
        
    </div>

    <!-- Right Column: Timeline & Offers -->
    <div class="lg:col-span-2 space-y-6">
        
        <!-- Timeline -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
            <h2 class="text-lg font-semibold text-gray-800 mb-6 pb-2 border-b">Istoric Interacțiuni</h2>
            
            <?php if (empty($interactions)): ?>
                <div class="text-center py-8 text-gray-500 bg-gray-50 rounded-lg border border-dashed border-gray-200">
                    <i class="fa-solid fa-timeline text-3xl mb-3 text-gray-300"></i>
                    <p>Nu există nicio interacțiune înregistrată pentru acest client.</p>
                </div>
            <?php else: ?>
                <div class="relative pl-8 space-y-8 before:absolute before:inset-y-0 before:left-3.5 before:w-0.5 before:bg-gray-200">
                    <?php foreach($interactions as $interaction): ?>
                        <?php $meta = $typeIcons[$interaction['type']]; ?>
                        <div class="relative">
                            <!-- Timeline dot -->
                            <div class="absolute -left-8 w-8 h-8 rounded-full flex items-center justify-center border-4 border-white shadow-sm <?= $meta['color'] ?> z-10">
                                <i class="fa-solid <?= $meta['icon'] ?> text-xs"></i>
                            </div>
                            
                            <!-- Content -->
                            <div class="bg-gray-50 p-4 rounded-xl border border-gray-100 hover:border-gray-300 transition-colors">
                                <div class="flex justify-between items-start mb-2">
                                    <div>
                                        <span class="font-semibold text-gray-900"><?= $meta['label'] ?></span>
                                        <span class="text-xs text-gray-500 ml-2">• adăugat de <?= htmlspecialchars($interaction['agent_name']) ?></span>
                                    </div>
                                    <span class="text-xs font-medium text-gray-500 bg-white px-2 py-1 rounded border border-gray-200">
                                        <?= date('d M Y, H:i', strtotime($interaction['created_at'])) ?>
                                    </span>
                                </div>
                                <p class="text-gray-700 text-sm whitespace-pre-line"><?= htmlspecialchars($interaction['notes']) ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Offers History -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
            <h2 class="text-lg font-semibold text-gray-800 mb-4 pb-2 border-b">Oferte Generate</h2>
            
            <?php if (empty($offers)): ?>
                <p class="text-sm text-gray-500">Nu i-a fost generată nicio ofertă încă.</p>
            <?php else: ?>
                <div class="divide-y divide-gray-100">
                    <?php foreach($offers as $offer): ?>
                        <?php $publicLink = (isset($_SERVER['HTTPS']) ? "https" : "http") . "://$_SERVER[HTTP_HOST]/public_offer.php?token=" . $offer['unique_token']; ?>
                        <div class="py-3 flex items-center justify-between hover:bg-gray-50 transition-colors px-2 -mx-2 rounded">
                            <div>
                                <p class="font-medium text-gray-900"><?= htmlspecialchars($offer['title'] ?: 'Ofertă fără titlu') ?></p>
                                <p class="text-xs text-gray-500">Generată la: <?= date('d.m.Y', strtotime($offer['created_at'])) ?> • Vizualizări: <?= $offer['view_count'] ?></p>
                            </div>
                            <div class="flex gap-2">
                                <a href="<?= $publicLink ?>" target="_blank" class="text-xs bg-white border border-gray-300 hover:border-blue-500 hover:text-blue-600 px-3 py-1.5 rounded transition-colors">
                                    Vezi Oferta
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
