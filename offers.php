<?php
require_once 'includes/header.php';

// Quick migration for V9
try {
    $pdo->exec("ALTER TABLE offers ADD COLUMN status ENUM('sent', 'negotiating', 'accepted', 'rejected') DEFAULT 'sent'");
    $pdo->exec("ALTER TABLE offers ADD COLUMN internal_notes TEXT DEFAULT NULL");
} catch(PDOException $e) { }

// Handle Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_offer_id'])) {
    $id = (int)$_POST['delete_offer_id'];
    $pdo->prepare("DELETE FROM offers WHERE id = ?")->execute([$id]);
    redirect('offers.php');
}

// Handle Status Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status_id'])) {
    $id = (int)$_POST['update_status_id'];
    $status = $_POST['status'];
    $pdo->prepare("UPDATE offers SET status = ? WHERE id = ?")->execute([$status, $id]);
    redirect('offers.php');
}

// Handle Notes Update (DEPRECATED for V10, but keeping for compatibility if needed)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_notes_id'])) {
    $id = (int)$_POST['update_notes_id'];
    $notes = trim($_POST['internal_notes']);
    $pdo->prepare("UPDATE offers SET internal_notes = ? WHERE id = ?")->execute([$notes, $id]);
    redirect('offers.php');
}

// Fetch offers with note counts
$stmt = $pdo->prepare("
    SELECT o.*, c.name as client_name, c.phone as client_phone, c.email as client_email, u.name as agent_name,
    (SELECT COUNT(*) FROM system_notes n WHERE n.entity_type = 'offer' AND n.entity_id = o.id AND (n.is_private = 0 OR n.user_id = ?)) as notes_count
    FROM offers o 
    JOIN clients c ON o.client_id = c.id 
    LEFT JOIN users u ON o.created_by_user_id = u.id 
    ORDER BY o.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$offers = $stmt->fetchAll();

$statusLabels = [
    'sent' => ['text' => 'Trimisă', 'bg' => 'bg-blue-100', 'color' => 'text-blue-800'],
    'negotiating' => ['text' => 'În Negociere', 'bg' => 'bg-amber-100', 'color' => 'text-amber-800'],
    'accepted' => ['text' => 'Acceptată', 'bg' => 'bg-emerald-100', 'color' => 'text-emerald-800'],
    'rejected' => ['text' => 'Respinsă', 'bg' => 'bg-red-100', 'color' => 'text-red-800'],
];

?>

<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold text-gray-900">Pipeline Oferte</h1>
    <a href="offer_create.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium transition-colors shadow-sm inline-flex items-center gap-2">
        <i class="fa-solid fa-plus"></i> Generează Ofertă Nouă
    </a>
</div>

<!-- List -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse min-w-max">
            <thead>
                <tr class="bg-gray-50 border-b border-gray-100 text-sm text-gray-500 font-medium">
                    <th class="py-4 px-4">Titlu / Client</th>
                    <th class="py-4 px-4">Status Ofertă</th>
                    <th class="py-4 px-4">Analytics (Views)</th>
                    <th class="py-4 px-4">Notițe Interne</th>
                    <th class="py-4 px-4">Share</th>
                    <th class="py-4 px-4 text-right">Acțiuni</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 text-sm">
                <?php if (empty($offers)): ?>
                <tr>
                    <td colspan="6" class="py-8 px-6 text-center text-gray-500">
                        Nu a fost generată nicio ofertă încă.
                    </td>
                </tr>
                <?php else: ?>
                    <?php foreach($offers as $offer): ?>
                    <?php 
                        $publicLink = (isset($_SERVER['HTTPS']) ? "https" : "http") . "://$_SERVER[HTTP_HOST]/public_offer.php?token=" . $offer['unique_token'];
                        $lang = $offer['language'] ?? 'ro';
                        
                        if ($lang === 'en') {
                            $waMsg = "Hello {$offer['client_name']}. Here is the personalized offer for the property we discussed: $publicLink";
                            $emSub = "Property Offer - Residencia";
                        } elseif ($lang === 'he') {
                            $waMsg = "שלום {$offer['client_name']}. כאן ההצעה המותאמת אישית עבור הנכס עליו דיברנו: $publicLink";
                            $emSub = "הצעה לנכס - Residencia";
                        } else {
                            $waMsg = "Salut {$offer['client_name']}! Aici este oferta personalizată pentru terenul discutat: $publicLink";
                            $emSub = "Ofertă Teren - Residencia";
                        }
                        
                        $whatsappText = urlencode($waMsg);
                        $whatsappLink = "https://wa.me/" . preg_replace('/[^0-9]/', '', $offer['client_phone'] ?? '') . "?text=$whatsappText";
                        $emailLink = "mailto:" . ($offer['client_email'] ?? '') . "?subject=" . urlencode($emSub) . "&body=$whatsappText";
                    ?>
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="py-4 px-4">
                            <div class="font-bold text-gray-900"><?= htmlspecialchars($offer['title'] ?: 'Ofertă') ?></div>
                            <div class="text-gray-600 text-xs mt-1">
                                <i class="fa-regular fa-user"></i> <?= htmlspecialchars($offer['client_name']) ?>
                            </div>
                            <?php if ($offer['valid_until']): ?>
                                <?php $isExpired = strtotime($offer['valid_until']) < strtotime('today'); ?>
                                <div class="text-xs <?= $isExpired ? 'text-red-500' : 'text-amber-500' ?> mt-1">
                                    <i class="fa-solid fa-hourglass-half"></i> Exp: <?= date('d.m', strtotime($offer['valid_until'])) ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="py-4 px-4">
                            <form method="POST" class="flex items-center gap-2">
                                <input type="hidden" name="update_status_id" value="<?= $offer['id'] ?>">
                                <?php $lbl = $statusLabels[$offer['status'] ?? 'sent']; ?>
                                <select name="status" onchange="this.form.submit()" class="text-xs font-bold rounded-full border-0 focus:ring-0 cursor-pointer <?= $lbl['bg'] ?> <?= $lbl['color'] ?> py-1 pl-3 pr-8">
                                    <?php foreach($statusLabels as $val => $label): ?>
                                        <option value="<?= $val ?>" <?= ($offer['status'] == $val) ? 'selected' : '' ?>><?= $label['text'] ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </form>
                        </td>
                        <td class="py-4 px-4">
                            <div class="flex flex-col gap-1">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-700 w-fit">
                                    <i class="fa-regular fa-eye"></i> <?= $offer['view_count'] ?> viz.
                                </span>
                                <?php if ($offer['last_viewed_at']): ?>
                                    <span class="text-xs text-gray-500"><i class="fa-regular fa-clock"></i> <?= date('d.m H:i', strtotime($offer['last_viewed_at'])) ?></span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="py-4 px-4">
                            <a href="offer_notes.php?id=<?= $offer['id'] ?>" class="inline-flex items-center gap-2 bg-slate-50 hover:bg-slate-100 border border-slate-200 px-3 py-1.5 rounded-lg text-xs font-bold transition-all group">
                                <i class="fa-regular fa-comments text-indigo-500 group-hover:scale-110 transition-transform"></i>
                                <span class="text-slate-700">Notițe</span>
                                <?php if($offer['notes_count'] > 0): ?>
                                    <span class="bg-indigo-600 text-white px-1.5 py-0.5 rounded-full text-[10px]"><?= $offer['notes_count'] ?></span>
                                <?php endif; ?>
                            </a>
                        </td>
                        <td class="py-4 px-4">
                            <div class="flex items-center gap-2">
                                <a href="<?= $whatsappLink ?>" target="_blank" class="bg-green-100 text-green-700 hover:bg-green-200 px-2 py-1 rounded shadow-sm transition-colors text-xs font-bold inline-flex items-center gap-1" title="Trimite pe WhatsApp">
                                    <i class="fa-brands fa-whatsapp"></i> WA
                                </a>
                                <a href="<?= $emailLink ?>" target="_blank" class="bg-blue-100 text-blue-700 hover:bg-blue-200 px-2 py-1 rounded shadow-sm transition-colors text-xs font-bold inline-flex items-center gap-1" title="Trimite Email">
                                    <i class="fa-regular fa-envelope"></i> Mail
                                </a>
                            </div>
                        </td>
                        <td class="py-4 px-4 text-right">
                            <div class="flex items-center justify-end gap-3">
                                <a href="<?= $publicLink ?>" target="_blank" class="text-gray-400 hover:text-blue-600 transition-colors" title="Deschide Oferta">
                                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                </a>
                                <button onclick="copyToClipboard('<?= $publicLink ?>')" class="text-gray-400 hover:text-indigo-600 transition-colors" title="Copiază Link">
                                    <i class="fa-regular fa-copy"></i>
                                </button>
                                
                                <form method="POST" class="inline" onsubmit="return confirm('Ești sigur că vrei să ștergi această ofertă?');">
                                    <input type="hidden" name="delete_offer_id" value="<?= $offer['id'] ?>">
                                    <button type="submit" class="text-gray-400 hover:text-red-600 transition-colors" title="Șterge">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(function() {
        alert('Link copiat în clipboard!');
    }, function(err) {
        console.error('Nu s-a putut copia: ', err);
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>
