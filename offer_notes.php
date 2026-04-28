<?php
require_once 'includes/header.php';

$offer_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$offer_id) {
    redirect('offers.php');
}

// Fetch offer
$stmt = $pdo->prepare("
    SELECT o.*, c.name as client_name 
    FROM offers o 
    JOIN clients c ON o.client_id = c.id 
    WHERE o.id = ?
");
$stmt->execute([$offer_id]);
$offer = $stmt->fetch();

if (!$offer) {
    die("Ofertă invalidă.");
}

// Handle Add Note
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['content'])) {
    $content = trim($_POST['content']);
    $is_private = isset($_POST['is_private']) ? 1 : 0;
    
    if (!empty($content)) {
        $stmt = $pdo->prepare("INSERT INTO system_notes (entity_type, entity_id, user_id, content, is_private) VALUES ('offer', ?, ?, ?, ?)");
        $stmt->execute([$offer_id, $_SESSION['user_id'], $content, $is_private]);
    }
    redirect("offer_notes.php?id=$offer_id");
}

// Handle Delete Note
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_note_id'])) {
    $note_id = (int)$_POST['delete_note_id'];
    $pdo->prepare("DELETE FROM system_notes WHERE id = ? AND user_id = ?")->execute([$note_id, $_SESSION['user_id']]);
    redirect("offer_notes.php?id=$offer_id");
}

// Fetch Notes
$stmt = $pdo->prepare("
    SELECT n.*, u.name as user_name 
    FROM system_notes n 
    JOIN users u ON n.user_id = u.id 
    WHERE n.entity_type = 'offer' AND n.entity_id = ? 
    AND (n.is_private = 0 OR n.user_id = ?)
    ORDER BY n.created_at DESC
");
$stmt->execute([$offer_id, $_SESSION['user_id']]);
$notes = $stmt->fetchAll();

?>

<div class="mb-6 flex justify-between items-center">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Notițe Ofertă</h1>
        <p class="text-gray-500">Pentru: <span class="font-bold"><?= htmlspecialchars($offer['client_name']) ?></span> (<?= htmlspecialchars($offer['title'] ?: 'Ofertă') ?>)</p>
    </div>
    <a href="offers.php" class="text-blue-600 hover:text-blue-800 font-medium bg-white px-4 py-2 rounded border border-gray-200">
        <i class="fa-solid fa-arrow-left"></i> Înapoi la Oferte
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    
    <!-- Add Note Form -->
    <div class="lg:col-span-1 h-fit">
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
            <h2 class="text-lg font-semibold text-gray-800 mb-4 pb-2 border-b">Adaugă o notiță</h2>
            
            <form method="POST" class="space-y-4">
                <div>
                    <textarea name="content" required rows="4" placeholder="Scrie ceva despre discuția cu clientul..." class="w-full border-gray-300 rounded-lg shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                </div>
                
                <div class="flex items-center gap-2 p-3 bg-gray-50 rounded-lg border border-gray-200">
                    <input type="checkbox" id="is_private" name="is_private" class="w-4 h-4 text-indigo-600 rounded border-gray-300 focus:ring-indigo-500">
                    <label for="is_private" class="text-sm font-medium text-gray-700 flex items-center gap-2">
                        <i class="fa-solid fa-lock text-gray-400"></i> Notiță Privată (Doar pentru mine)
                    </label>
                </div>
                
                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2 px-4 rounded-lg transition-colors">
                    Postează Notița
                </button>
            </form>
        </div>
    </div>

    <!-- Notes List (Chat style) -->
    <div class="lg:col-span-2">
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 min-h-[400px]">
            <h2 class="text-lg font-semibold text-gray-800 mb-6 pb-2 border-b">Istoric Notițe</h2>
            
            <?php if (empty($notes)): ?>
                <div class="text-center py-12 text-gray-400">
                    <i class="fa-regular fa-comments text-4xl mb-3"></i>
                    <p>Nicio notiță adăugată pentru această ofertă.</p>
                </div>
            <?php else: ?>
                <div class="space-y-6">
                    <?php foreach($notes as $note): ?>
                        <?php 
                            $isMine = $note['user_id'] == $_SESSION['user_id'];
                            $alignClass = $isMine ? 'flex-row-reverse' : 'flex-row';
                            $bgClass = '';
                            if ($note['is_private']) {
                                $bgClass = 'bg-amber-50 border border-amber-200';
                            } else {
                                $bgClass = $isMine ? 'bg-indigo-50 border border-indigo-100' : 'bg-gray-50 border border-gray-200';
                            }
                        ?>
                        <div class="flex <?= $alignClass ?> items-start gap-4">
                            <!-- Avatar -->
                            <div class="w-10 h-10 shrink-0 rounded-full bg-gradient-to-tr from-blue-600 to-indigo-500 flex items-center justify-center text-white font-bold text-sm shadow">
                                <?= strtoupper(substr($note['user_name'], 0, 1)) ?>
                            </div>
                            
                            <!-- Bubble -->
                            <div class="max-w-[80%]">
                                <div class="flex items-baseline gap-2 <?= $isMine ? 'justify-end' : 'justify-start' ?> mb-1">
                                    <span class="text-sm font-bold text-gray-900"><?= $isMine ? 'Tu' : htmlspecialchars($note['user_name']) ?></span>
                                    <span class="text-xs text-gray-500"><?= date('d.m.Y H:i', strtotime($note['created_at'])) ?></span>
                                </div>
                                
                                <div class="p-4 rounded-2xl <?= $bgClass ?> text-gray-800 shadow-sm relative group">
                                    <?php if ($note['is_private']): ?>
                                        <div class="absolute -top-3 <?= $isMine ? '-left-3' : '-right-3' ?> w-6 h-6 bg-amber-500 rounded-full flex items-center justify-center text-white shadow" title="Privat">
                                            <i class="fa-solid fa-lock text-xs"></i>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <p class="whitespace-pre-wrap text-sm"><?= htmlspecialchars($note['content']) ?></p>
                                    
                                    <?php if ($isMine): ?>
                                        <form method="POST" class="absolute top-2 right-2 opacity-0 group-hover:opacity-100 transition-opacity" onsubmit="return confirm('Ștergi notița?')">
                                            <input type="hidden" name="delete_note_id" value="<?= $note['id'] ?>">
                                            <button type="submit" class="text-red-400 hover:text-red-600 bg-white/80 rounded px-1">
                                                <i class="fa-solid fa-trash-can text-xs"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
