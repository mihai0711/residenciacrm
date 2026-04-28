<?php
require_once 'includes/header.php';
requireAdmin(); // Only admin can update

$updateDir = __DIR__ . '/updates/';
if (!is_dir($updateDir)) {
    mkdir($updateDir, 0755, true);
}

// Find available updates (.zip files)
$updateFiles = glob($updateDir . '*.zip');
$log = [];
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_update'])) {
    $fileToApply = basename($_POST['apply_update']);
    $zipPath = $updateDir . $fileToApply;
    
    if (file_exists($zipPath)) {
        $zip = new ZipArchive;
        if ($zip->open($zipPath) === TRUE) {
            $log[] = "Dezarhivare $fileToApply...";
            
            // Temporary extraction directory
            $tempDir = $updateDir . 'temp_' . time() . '/';
            mkdir($tempDir);
            
            $zip->extractTo($tempDir);
            $zip->close();
            
            $log[] = "Fișiere extrase cu succes. Începe suprascrierea...";
            
            // Function to recursively copy files
            function copy_dir($src, $dst) {
                global $log;
                $dir = opendir($src);
                @mkdir($dst);
                while(false !== ( $file = readdir($dir)) ) {
                    if (( $file != '.' ) && ( $file != '..' )) {
                        if ( is_dir($src . '/' . $file) ) {
                            copy_dir($src . '/' . $file, $dst . '/' . $file);
                        } else {
                            // Don't overwrite the main config or the updates folder itself by accident
                            if ($file !== 'database.php' && strpos($src, '/updates/') === false) {
                                copy($src . '/' . $file, $dst . '/' . $file);
                                $log[] = "  Actualizat: " . $file;
                            }
                        }
                    }
                }
                closedir($dir);
            }
            
            // Copy files to root
            copy_dir($tempDir, __DIR__);
            
            // Check for database updates
            if (file_exists($tempDir . 'update.sql')) {
                $log[] = "S-a detectat update.sql. Se execută interogările...";
                $sql = file_get_contents($tempDir . 'update.sql');
                try {
                    global $pdo;
                    $pdo->exec($sql);
                    $log[] = "Actualizare bază de date cu succes.";
                } catch (PDOException $e) {
                    $log[] = "Eroare DB: " . $e->getMessage();
                }
            }
            
            // Cleanup temp dir
            function delete_dir($target) {
                if(is_dir($target)){
                    $files = glob( $target . '*', GLOB_MARK );
                    foreach( $files as $file ){
                        delete_dir( $file );      
                    }
                    rmdir( $target );
                } elseif(is_file($target)) {
                    unlink( $target );  
                }
            }
            delete_dir($tempDir);
            
            // Archive the applied update so it's not applied again by mistake
            rename($zipPath, $zipPath . '.applied');
            
            $success = "Update-ul a fost aplicat cu succes.";
            
            // Refresh list
            $updateFiles = glob($updateDir . '*.zip');
            
        } else {
            $error = "Nu s-a putut deschide arhiva ZIP.";
        }
    } else {
        $error = "Fișierul de update nu a fost găsit.";
    }
}
?>

<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-900">Sistem de Actualizare (OTA)</h1>
    <p class="text-gray-500">Pentru a face update, încarcă fișierul `.zip` primit de la dezvoltator în folderul <code>updates/</code> prin FTP, apoi apasă Aplică de aici.</p>
</div>

<?php if ($error): ?>
    <div class="bg-red-50 text-red-600 p-4 rounded-lg mb-6 border border-red-100"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
    <div class="bg-green-50 text-green-600 p-4 rounded-lg mb-6 border border-green-100">
        <?= htmlspecialchars($success) ?>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
    
    <!-- Lista Update-uri -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden h-fit">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50/50">
            <h2 class="text-lg font-semibold text-gray-800">Update-uri Disponibile</h2>
        </div>
        <div class="p-6">
            <?php if (empty($updateFiles)): ?>
                <div class="text-center py-8 text-gray-500">
                    <i class="fa-solid fa-check-circle text-4xl text-emerald-400 mb-3 block"></i>
                    Sistemul este la zi.<br>Nu au fost găsite arhive noi în folderul <code>updates/</code>.
                </div>
            <?php else: ?>
                <ul class="divide-y divide-gray-100">
                    <?php foreach($updateFiles as $file): ?>
                        <li class="py-4 flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <i class="fa-regular fa-file-zipper text-2xl text-blue-500"></i>
                                <div>
                                    <p class="font-medium text-gray-900"><?= basename($file) ?></p>
                                    <p class="text-xs text-gray-500"><?= date("d.m.Y H:i:s", filemtime($file)) ?> • <?= round(filesize($file) / 1024, 2) ?> KB</p>
                                </div>
                            </div>
                            <form method="POST" onsubmit="return confirm('Ești sigur că vrei să aplici acest update?');">
                                <input type="hidden" name="apply_update" value="<?= htmlspecialchars(basename($file)) ?>">
                                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors">
                                    Aplică Update
                                </button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <!-- Log Update-uri -->
    <div class="bg-slate-900 rounded-xl shadow-sm border border-slate-800 overflow-hidden h-[500px] flex flex-col">
        <div class="px-6 py-4 border-b border-slate-800 bg-slate-900">
            <h2 class="text-lg font-semibold text-white flex items-center gap-2">
                <i class="fa-solid fa-terminal text-green-400"></i> Jurnal Execuție
            </h2>
        </div>
        <div class="p-6 overflow-y-auto flex-1 font-mono text-sm text-green-400">
            <?php if (empty($log)): ?>
                <span class="text-slate-500">Așteptare comenzi...</span>
            <?php else: ?>
                <?php foreach($log as $line): ?>
                    <div class="mb-1">> <?= htmlspecialchars($line) ?></div>
                <?php endforeach; ?>
                <div class="mt-4 text-white">> Gata.</div>
            <?php endif; ?>
        </div>
    </div>
    
</div>

<?php require_once 'includes/footer.php'; ?>
