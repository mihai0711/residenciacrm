<?php
require_once 'includes/header.php';

// Fetch quick stats
$stats = [
    'lands' => $pdo->query("SELECT COUNT(*) FROM lands")->fetchColumn(),
    'parcels' => $pdo->query("SELECT COUNT(*) FROM parcels")->fetchColumn(),
    'clients' => $pdo->query("SELECT COUNT(*) FROM clients")->fetchColumn(),
    'offers' => $pdo->query("SELECT COUNT(*) FROM offers")->fetchColumn(),
];

// Fetch recent offers
$recentOffers = $pdo->query("
    SELECT o.*, c.name as client_name, u.name as agent_name 
    FROM offers o 
    JOIN clients c ON o.client_id = c.id 
    LEFT JOIN users u ON o.created_by_user_id = u.id 
    ORDER BY o.created_at DESC LIMIT 5
")->fetchAll();

// Fetch recently added lands
$recentLands = $pdo->query("
    SELECT * FROM lands ORDER BY created_at DESC LIMIT 5
")->fetchAll();

// Fetch parcel status stats for Chart
$parcelStats = $pdo->query("
    SELECT status, COUNT(*) as count 
    FROM parcels 
    GROUP BY status
")->fetchAll(PDO::FETCH_KEY_PAIR);

$chartData = [
    'available' => $parcelStats['available'] ?? 0,
    'reserved' => $parcelStats['reserved'] ?? 0,
    'sold' => $parcelStats['sold'] ?? 0
];

// Fetch Expiring Documents
$expiringDocs = $pdo->query("
    SELECT m.*, l.title as land_title 
    FROM media m 
    JOIN lands l ON m.reference_type = 'land' AND m.reference_id = l.id
    WHERE m.expires_at IS NOT NULL 
    AND m.expires_at <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
    ORDER BY m.expires_at ASC
")->fetchAll();

?>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="mb-8">
    <h1 class="text-2xl font-bold text-gray-900">Bun venit, <?= htmlspecialchars($_SESSION['user_name']) ?>!</h1>
    <p class="text-gray-500">Iată un rezumat al activității din platformă.</p>
</div>

<!-- Stats grid -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex items-center">
        <div class="w-12 h-12 bg-blue-100 text-blue-600 rounded-lg flex items-center justify-center text-xl mr-4">
            <i class="fa-solid fa-map-location-dot"></i>
        </div>
        <div>
            <p class="text-sm font-medium text-gray-500">Terenuri</p>
            <p class="text-2xl font-bold text-gray-900"><?= $stats['lands'] ?></p>
        </div>
    </div>
    
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex items-center">
        <div class="w-12 h-12 bg-emerald-100 text-emerald-600 rounded-lg flex items-center justify-center text-xl mr-4">
            <i class="fa-solid fa-layer-group"></i>
        </div>
        <div>
            <p class="text-sm font-medium text-gray-500">Parcele</p>
            <p class="text-2xl font-bold text-gray-900"><?= $stats['parcels'] ?></p>
        </div>
    </div>
    
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex items-center">
        <div class="w-12 h-12 bg-purple-100 text-purple-600 rounded-lg flex items-center justify-center text-xl mr-4">
            <i class="fa-solid fa-users"></i>
        </div>
        <div>
            <p class="text-sm font-medium text-gray-500">Clienți</p>
            <p class="text-2xl font-bold text-gray-900"><?= $stats['clients'] ?></p>
        </div>
    </div>
    
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex items-center">
        <div class="w-12 h-12 bg-amber-100 text-amber-600 rounded-lg flex items-center justify-center text-xl mr-4">
            <i class="fa-solid fa-file-contract"></i>
        </div>
        <div>
            <p class="text-sm font-medium text-gray-500">Oferte Generate</p>
            <p class="text-2xl font-bold text-gray-900"><?= $stats['offers'] ?></p>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
    <!-- Recent Offers -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50/50">
            <h3 class="font-semibold text-gray-800">Ultimele Oferte</h3>
            <a href="offers.php" class="text-sm text-blue-600 hover:text-blue-800 font-medium">Vezi toate</a>
        </div>
        <div class="divide-y divide-gray-100">
            <?php if (empty($recentOffers)): ?>
                <div class="p-6 text-center text-gray-500">Nu există oferte generate încă.</div>
            <?php else: ?>
                <?php foreach($recentOffers as $offer): ?>
                    <div class="p-4 flex items-center justify-between hover:bg-gray-50 transition-colors">
                        <div>
                            <p class="font-medium text-gray-800"><?= htmlspecialchars($offer['client_name']) ?></p>
                            <p class="text-xs text-gray-500">
                                <i class="fa-regular fa-clock mr-1"></i> <?= date('d.m.Y H:i', strtotime($offer['created_at'])) ?> 
                                • Generată de <?= htmlspecialchars($offer['agent_name'] ?? 'Sistem') ?>
                            </p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-50 text-blue-700">
                                <i class="fa-regular fa-eye"></i> <?= $offer['view_count'] ?> vizualizări
                            </span>
                            <a href="public_offer.php?token=<?= $offer['unique_token'] ?>" target="_blank" class="text-gray-400 hover:text-blue-600" title="Vezi oferta">
                                <i class="fa-solid fa-arrow-up-right-from-square"></i>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent Lands -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50/50">
            <h3 class="font-semibold text-gray-800">Terenuri Adăugate Recent</h3>
            <a href="lands.php" class="text-sm text-blue-600 hover:text-blue-800 font-medium">Vezi toate</a>
        </div>
        <div class="divide-y divide-gray-100">
            <?php if (empty($recentLands)): ?>
                <div class="p-6 text-center text-gray-500">Nu există terenuri adăugate încă.</div>
            <?php else: ?>
                <?php foreach($recentLands as $land): ?>
                    <div class="p-4 flex items-center justify-between hover:bg-gray-50 transition-colors">
                        <div>
                            <p class="font-medium text-gray-800"><?= htmlspecialchars($land['title']) ?></p>
                            <div class="flex items-center gap-2 mt-1">
                                <span class="text-xs text-gray-500"><?= number_format($land['total_area_sqm'], 0, ',', '.') ?> mp</span>
                                <?php if ($land['is_parcelled']): ?>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-purple-50 text-purple-700">Parcelat</span>
                                <?php else: ?>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-700">Unitar</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <a href="land_edit.php?id=<?= $land['id'] ?>" class="text-gray-400 hover:text-blue-600" title="Editează">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </a>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Expiring Documents Row -->
<?php if (!empty($expiringDocs)): ?>
<div class="mt-8 bg-white rounded-xl shadow-sm border border-red-100 overflow-hidden relative">
    <div class="absolute top-0 left-0 w-1 h-full bg-red-500"></div>
    <div class="px-6 py-4 border-b border-gray-100 flex items-center gap-2 bg-red-50/30">
        <i class="fa-solid fa-triangle-exclamation text-red-500"></i>
        <h3 class="font-bold text-red-800">Atenție: Documente Expirate sau care expiră curând</h3>
    </div>
    <div class="p-6">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <?php foreach($expiringDocs as $doc): ?>
                <?php 
                    $daysLeft = (strtotime($doc['expires_at']) - strtotime('today')) / (60 * 60 * 24);
                    $isExpired = $daysLeft < 0;
                    $bgClass = $isExpired ? 'bg-red-50 border-red-200' : 'bg-amber-50 border-amber-200';
                    $textClass = $isExpired ? 'text-red-700' : 'text-amber-700';
                ?>
                <div class="<?= $bgClass ?> border rounded-xl p-4 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center gap-2 mb-2">
                            <i class="fa-solid <?= $isExpired ? 'fa-circle-xmark text-red-500' : 'fa-clock text-amber-500' ?>"></i>
                            <span class="text-sm font-bold <?= $textClass ?>">
                                <?= $isExpired ? 'Expirat de ' . abs($daysLeft) . ' zile' : 'Expiră în ' . $daysLeft . ' zile' ?>
                            </span>
                        </div>
                        <h4 class="font-bold text-gray-900 truncate" title="<?= htmlspecialchars($doc['title'] ?: $doc['file_name']) ?>">
                            <?= htmlspecialchars($doc['title'] ?: $doc['file_name']) ?>
                        </h4>
                        <p class="text-xs text-gray-600 mt-1"><i class="fa-solid fa-map-location-dot"></i> <?= htmlspecialchars($doc['land_title']) ?></p>
                    </div>
                    <div class="mt-4 pt-3 border-t border-black/5 flex justify-between items-center">
                        <span class="text-xs font-mono text-gray-500"><?= date('d.m.Y', strtotime($doc['expires_at'])) ?></span>
                        <a href="land_media.php?id=<?= $doc['reference_id'] ?>" class="text-xs font-semibold text-blue-600 hover:text-blue-800">Actualizează</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Analytics Row -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mt-8">
    <div class="lg:col-span-1 bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden p-6">
        <h3 class="font-semibold text-gray-800 mb-6 border-b border-gray-100 pb-2">Status Parcele</h3>
        <div class="relative h-64">
            <canvas id="parcelsChart"></canvas>
        </div>
    </div>
    <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden p-6">
        <h3 class="font-semibold text-gray-800 mb-6 border-b border-gray-100 pb-2">Acțiuni Recente (CRM)</h3>
        <?php
            $recentInteractions = $pdo->query("
                SELECT ci.*, c.name as client_name, u.name as agent_name 
                FROM client_interactions ci 
                JOIN clients c ON ci.client_id = c.id
                JOIN users u ON ci.user_id = u.id
                ORDER BY ci.created_at DESC LIMIT 5
            ")->fetchAll();
        ?>
        <?php if(empty($recentInteractions)): ?>
            <p class="text-gray-500 text-center py-8">Nu există interacțiuni recente înregistrate.</p>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach($recentInteractions as $int): ?>
                    <div class="flex gap-4 items-start p-3 bg-gray-50 rounded-lg border border-gray-100">
                        <?php 
                            $icons = ['call'=>'fa-phone text-green-500', 'email'=>'fa-envelope text-blue-500', 'meeting'=>'fa-handshake text-purple-500', 'note'=>'fa-sticky-note text-amber-500'];
                            $iconClass = $icons[$int['type']] ?? 'fa-circle-info text-gray-400';
                        ?>
                        <div class="mt-1"><i class="fa-solid <?= $iconClass ?>"></i></div>
                        <div class="flex-1">
                            <p class="text-sm font-semibold text-gray-900"><?= htmlspecialchars($int['client_name']) ?> <span class="font-normal text-gray-500 text-xs ml-2"><?= date('d.m.Y H:i', strtotime($int['created_at'])) ?></span></p>
                            <p class="text-sm text-gray-600 truncate"><?= htmlspecialchars($int['notes']) ?></p>
                            <p class="text-xs text-gray-400 mt-1">de <?= htmlspecialchars($int['agent_name']) ?></p>
                        </div>
                        <a href="client_details.php?id=<?= $int['client_id'] ?>" class="text-blue-500 hover:text-blue-700 text-sm"><i class="fa-solid fa-arrow-right"></i></a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('parcelsChart').getContext('2d');
    const data = <?= json_encode($chartData) ?>;
    
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Disponibile', 'Rezervate', 'Vândute'],
            datasets: [{
                data: [data.available, data.reserved, data.sold],
                backgroundColor: [
                    'rgba(16, 185, 129, 0.8)', // emerald
                    'rgba(245, 158, 11, 0.8)',  // amber
                    'rgba(239, 68, 68, 0.8)'   // red
                ],
                borderWidth: 0,
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '70%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        usePointStyle: true,
                        padding: 20
                    }
                }
            }
        }
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>
