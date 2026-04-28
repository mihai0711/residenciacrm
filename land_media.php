<?php
require_once 'includes/header.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) {
    redirect('lands.php');
}

// Quick migration for V8 (File Metadata)
try {
    $pdo->exec("ALTER TABLE media ADD COLUMN title VARCHAR(255) DEFAULT NULL");
    $pdo->exec("ALTER TABLE media ADD COLUMN description TEXT DEFAULT NULL");
    $pdo->exec("ALTER TABLE media ADD COLUMN category VARCHAR(100) DEFAULT NULL");
} catch(PDOException $e) { }

$stmt = $pdo->prepare("SELECT * FROM lands WHERE id = ?");
$stmt->execute([$id]);
$land = $stmt->fetch();

if (!$land) {
    die("Teren invalid.");
}

$error = '';
$success = '';

$categories = [
    'Extras CF',
    'Certificat de Urbanism',
    'Schiță / Planșă',
    'Poze Teren',
    'Contract',
    'Altele'
];

// Handle Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $file = $_FILES['file'];
    $is_document = isset($_POST['is_document']) ? 1 : 0;
    
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $description = trim($_POST['description'] ?? '');
    
    // Determine target directory based on type
    $baseDir = 'public/uploads/';
    $subDir = $is_document ? 'documents/' : 'lands/';
    $uploadDir = $baseDir . $subDir;
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed_img = ['jpg', 'jpeg', 'png', 'webp'];
        $allowed_doc = ['pdf', 'doc', 'docx', 'xls', 'xlsx'];
        
        $allowed = $is_document ? $allowed_doc : $allowed_img;
        
        if (in_array($ext, $allowed)) {
            $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $file['name']);
            $filepath = $uploadDir . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                $expires_at = !empty($_POST['expires_at']) ? $_POST['expires_at'] : null;
                $stmt = $pdo->prepare("INSERT INTO media (reference_type, reference_id, file_path, file_name, is_document, title, description, category, expires_at) VALUES ('land', ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$id, $filepath, $file['name'], $is_document, $title, $description, $category, $expires_at]);
                $success = "Fișierul a fost încărcat.";
            } else {
                $error = "Eroare la mutarea fișierului pe server.";
            }
        } else {
            $error = "Extensia fișierului nu este permisă.";
        }
    } else {
        $error = "Eroare la upload.";
    }
}

// Handle Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_media_id'])) {
    $media_id = (int)$_POST['delete_media_id'];
    $stmt = $pdo->prepare("SELECT file_path FROM media WHERE id = ? AND reference_type = 'land' AND reference_id = ?");
    $stmt->execute([$media_id, $id]);
    $media = $stmt->fetch();
    
    if ($media) {
        if (file_exists($media['file_path'])) {
            unlink($media['file_path']);
        }
        $pdo->prepare("DELETE FROM media WHERE id = ?")->execute([$media_id]);
        $success = "Fișierul a fost șters.";
    }
}

// Fetch media
$stmt = $pdo->prepare("SELECT * FROM media WHERE reference_type = 'land' AND reference_id = ? ORDER BY uploaded_at DESC");
$stmt->execute([$id]);
$allMedia = $stmt->fetchAll();

$images = array_filter($allMedia, fn($m) => !$m['is_document']);
$documents = array_filter($allMedia, fn($m) => $m['is_document']);

?>

<div class="mb-6 flex justify-between items-center">
    <h1 class="text-2xl font-bold text-gray-900">Media și Documente: <?= htmlspecialchars($land['title']) ?></h1>
    <a href="land_edit.php?id=<?= $id ?>" class="text-blue-600 hover:text-blue-800 font-medium">
        <i class="fa-solid fa-arrow-left"></i> Înapoi la Teren
    </a>
</div>

<?php if ($error): ?>
    <div class="bg-red-50 text-red-600 p-4 rounded-lg mb-6 border border-red-100"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
    <div class="bg-green-50 text-green-600 p-4 rounded-lg mb-6 border border-green-100"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
    
    <!-- Upload Form -->
    <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 mb-6 h-fit">
        <h2 class="text-lg font-semibold text-gray-800 mb-4 pb-2 border-b">Adaugă Fișier Nou</h2>
        
        <form method="POST" enctype="multipart/form-data" class="space-y-4">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Selectează fișierul *</label>
                    <input type="file" name="file" required class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 border border-gray-300 rounded-lg p-1">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Denumire (Opțional)</label>
                    <input type="text" name="title" placeholder="Ex: Planșă Cadastrală" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Categorie (Opțional)</label>
                    <select name="category" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">Fără categorie</option>
                        <?php foreach($categories as $cat): ?>
                            <option value="<?= $cat ?>"><?= $cat ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Detalii suplimentare (Opțional)</label>
                    <textarea name="description" rows="2" placeholder="Scurtă descriere care va apărea sub fișier..." class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500"></textarea>
                </div>
                
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Dată Expirare (Opțional, pt PUZ, CU, etc.)</label>
                    <input type="date" name="expires_at" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
            </div>

            <div class="flex items-center gap-2 p-3 bg-gray-50 rounded-lg border border-gray-200">
                <input type="checkbox" id="is_document" name="is_document" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                <label for="is_document" class="text-sm font-medium text-gray-700">Acesta este un document (ex: PDF, Word) - Nu este o poză pentru galerie</label>
            </div>
            
            <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-lg transition-colors">
                Încărcare Fișier
            </button>
        </form>
    </div>

    <!-- Lists -->
    <div class="space-y-8">
        
        <!-- Documente -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
            <h2 class="text-lg font-semibold text-gray-800 mb-4 pb-2 border-b flex items-center gap-2">
                <i class="fa-regular fa-file-pdf text-red-500"></i> Documente Aferente
            </h2>
            
            <?php if (empty($documents)): ?>
                <p class="text-gray-500 text-sm text-center py-4">Nu există documente încărcate.</p>
            <?php else: ?>
                <ul class="divide-y divide-gray-100">
                    <?php foreach($documents as $doc): ?>
                        <li class="py-4 flex items-start justify-between">
                            <div class="flex items-start gap-3 overflow-hidden">
                                <div class="bg-red-50 p-2 rounded-lg text-red-500 mt-1">
                                    <i class="fa-solid fa-file-pdf text-2xl"></i>
                                </div>
                                <div>
                                    <div class="flex items-center gap-2 mb-1">
                                        <a href="<?= htmlspecialchars($doc['file_path']) ?>" target="_blank" class="font-bold text-gray-900 hover:text-blue-600">
                                            <?= htmlspecialchars($doc['title'] ?: $doc['file_name']) ?>
                                        </a>
                                        <?php if($doc['category']): ?>
                                            <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-xs font-medium border border-indigo-100">
                                                <?= htmlspecialchars($doc['category']) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                        <?php if($doc['description']): ?>
                                        <p class="text-sm text-gray-600 mb-1"><?= nl2br(htmlspecialchars($doc['description'])) ?></p>
                                    <?php endif; ?>
                                    <div class="flex items-center gap-3">
                                        <span class="text-xs text-gray-400 font-mono"><?= htmlspecialchars($doc['file_name']) ?></span>
                                        <?php if($doc['expires_at']): ?>
                                            <?php 
                                                $daysLeft = (strtotime($doc['expires_at']) - strtotime('today')) / (60 * 60 * 24);
                                                $expClass = 'text-gray-500 bg-gray-50';
                                                $expIcon = 'fa-calendar';
                                                if ($daysLeft < 0) {
                                                    $expClass = 'text-red-700 bg-red-100 font-bold';
                                                    $expIcon = 'fa-triangle-exclamation';
                                                } elseif ($daysLeft <= 30) {
                                                    $expClass = 'text-amber-700 bg-amber-100 font-bold';
                                                    $expIcon = 'fa-clock';
                                                }
                                            ?>
                                            <span class="text-xs px-2 py-0.5 rounded <?= $expClass ?>">
                                                <i class="fa-solid <?= $expIcon ?>"></i> 
                                                <?= $daysLeft < 0 ? 'Expirat la:' : 'Expiră:' ?> <?= date('d.m.Y', strtotime($doc['expires_at'])) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <form method="POST" onsubmit="return confirm('Ștergi acest document?');" class="ml-4">
                                <input type="hidden" name="delete_media_id" value="<?= $doc['id'] ?>">
                                <button type="submit" class="text-red-400 hover:text-red-600 transition-colors bg-red-50 hover:bg-red-100 p-2 rounded-lg">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <!-- Galerie Foto -->
        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
            <h2 class="text-lg font-semibold text-gray-800 mb-4 pb-2 border-b flex items-center gap-2">
                <i class="fa-regular fa-images text-blue-500"></i> Galerie Foto
            </h2>
            
            <?php if (empty($images)): ?>
                <p class="text-gray-500 text-sm text-center py-4">Nu există imagini încărcate.</p>
            <?php else: ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <?php foreach($images as $img): ?>
                        <div class="relative group rounded-xl overflow-hidden border border-gray-200 shadow-sm bg-gray-50">
                            <img src="<?= htmlspecialchars($img['file_path']) ?>" alt="" class="w-full h-40 object-cover">
                            
                            <div class="p-3">
                                <?php if($img['category']): ?>
                                    <span class="inline-block px-2 py-0.5 mb-1 rounded bg-blue-100 text-blue-700 text-[10px] font-bold uppercase tracking-wide">
                                        <?= htmlspecialchars($img['category']) ?>
                                    </span>
                                <?php endif; ?>
                                <h3 class="font-bold text-gray-800 text-sm truncate"><?= htmlspecialchars($img['title'] ?: $img['file_name']) ?></h3>
                                <?php if($img['description']): ?>
                                    <p class="text-xs text-gray-500 mt-1 line-clamp-2"><?= htmlspecialchars($img['description']) ?></p>
                                <?php endif; ?>
                            </div>

                            <div class="absolute top-2 right-2 opacity-0 group-hover:opacity-100 transition-opacity">
                                <form method="POST" onsubmit="return confirm('Ștergi această imagine?');">
                                    <input type="hidden" name="delete_media_id" value="<?= $img['id'] ?>">
                                    <button type="submit" class="bg-red-600 text-white w-8 h-8 rounded-full flex items-center justify-center hover:bg-red-700 shadow-lg transition-transform transform hover:scale-110">
                                        <i class="fa-solid fa-trash-can text-sm"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
