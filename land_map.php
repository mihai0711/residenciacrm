<?php
require_once 'includes/header.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) {
    redirect('lands.php');
}

// Quick migration for V7
try {
    $pdo->exec("ALTER TABLE lands ADD COLUMN annotations TEXT DEFAULT NULL");
} catch(PDOException $e) { }

$stmt = $pdo->prepare("SELECT * FROM lands WHERE id = ? AND is_parcelled = 1");
$stmt->execute([$id]);
$land = $stmt->fetch();

if (!$land) {
    die("Teren invalid sau nu este parcelat.");
}

$stmt = $pdo->prepare("SELECT * FROM parcels WHERE land_id = ? ORDER BY name ASC");
$stmt->execute([$id]);
$parcels = $stmt->fetchAll();

$error = '';
$success = '';

// Handle Image Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['map_image'])) {
    $uploadDir = 'public/uploads/lands/';
    $file = $_FILES['map_image'];
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            $filename = 'map_' . $id . '_' . time() . '.' . $ext;
            $filepath = $uploadDir . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                $stmt = $pdo->prepare("UPDATE lands SET map_background_path = ? WHERE id = ?");
                $stmt->execute([$filepath, $id]);
                $land['map_background_path'] = $filepath;
                $success = "Harta a fost încărcată.";
            } else {
                $error = "Eroare la mutarea fișierului.";
            }
        } else {
            $error = "Sunt permise doar imagini (JPG, PNG, WEBP).";
        }
    }
}

// Handle Map Save (AJAX request expected)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_map_data') {
    $polyData = json_decode($_POST['polygons_data'], true);
    $annoData = $_POST['annotations_data']; // Keep as JSON string
    
    $pdo->beginTransaction();
    try {
        if (is_array($polyData)) {
            foreach ($polyData as $parcel_id => $points) {
                $points_json = json_encode($points);
                $stmt = $pdo->prepare("UPDATE parcels SET polygon_points = ? WHERE id = ? AND land_id = ?");
                $stmt->execute([$points_json, $parcel_id, $id]);
            }
        }
        
        $stmt = $pdo->prepare("UPDATE lands SET annotations = ? WHERE id = ?");
        $stmt->execute([$annoData, $id]);
        
        $pdo->commit();
        echo "OK";
    } catch(Exception $e) {
        $pdo->rollBack();
        echo "ERR";
    }
    exit;
}

// Prepare data for JS
$parcelsData = [];
foreach ($parcels as $p) {
    $parcelsData[$p['id']] = [
        'name' => $p['name'],
        'status' => $p['status'],
        'points' => $p['polygon_points'] ? json_decode($p['polygon_points'], true) : []
    ];
}
$annotationsData = $land['annotations'] ? json_decode($land['annotations'], true) : [];

?>

<style>
    /* CAD Toolbar styles */
    .cad-tool { transition: all 0.2s; }
    .cad-tool.active { background-color: #4f46e5; color: white; border-color: #4f46e5; }
    #map-svg { user-select: none; }
</style>

<div class="mb-6 flex justify-between items-center">
    <h1 class="text-2xl font-bold text-gray-900">CAD / Harta Interactivă: <?= htmlspecialchars($land['title']) ?></h1>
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

<div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
    <!-- Sidebar -->
    <div class="lg:col-span-1 space-y-6">
        
        <!-- Toolbox -->
        <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100">
            <h3 class="font-bold text-gray-800 mb-3 pb-2 border-b">Unelte Desen</h3>
            <div class="grid grid-cols-2 gap-2">
                <button type="button" class="cad-tool active flex flex-col items-center justify-center p-2 rounded border border-gray-200 hover:bg-gray-50" data-tool="parcel">
                    <i class="fa-solid fa-draw-polygon mb-1"></i> <span class="text-xs">Parcelă</span>
                </button>
                <button type="button" class="cad-tool flex flex-col items-center justify-center p-2 rounded border border-gray-200 hover:bg-gray-50" data-tool="dimension">
                    <i class="fa-solid fa-ruler-horizontal mb-1"></i> <span class="text-xs">Cotă/Distanță</span>
                </button>
                <button type="button" class="cad-tool flex flex-col items-center justify-center p-2 rounded border border-gray-200 hover:bg-gray-50" data-tool="arrow">
                    <i class="fa-solid fa-arrow-right-long mb-1"></i> <span class="text-xs">Săgeată</span>
                </button>
                <button type="button" class="cad-tool flex flex-col items-center justify-center p-2 rounded border border-gray-200 hover:bg-gray-50" data-tool="text">
                    <i class="fa-solid fa-font mb-1"></i> <span class="text-xs">Text liber</span>
                </button>
                <button type="button" class="cad-tool flex flex-col items-center justify-center p-2 rounded border border-gray-200 hover:bg-gray-50" data-tool="rect">
                    <i class="fa-regular fa-square mb-1"></i> <span class="text-xs">Chenar</span>
                </button>
                <button type="button" class="cad-tool flex flex-col items-center justify-center p-2 rounded border border-red-200 text-red-600 hover:bg-red-50" data-tool="eraser">
                    <i class="fa-solid fa-eraser mb-1"></i> <span class="text-xs text-center">Șterge<br>Adnotare</span>
                </button>
            </div>
        </div>

        <!-- Parcels List (Only relevant for 'parcel' tool) -->
        <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100" id="parcels-panel">
            <h3 class="font-bold text-gray-800 mb-3 pb-2 border-b">Selectează Parcela</h3>
            <div class="space-y-2 max-h-[400px] overflow-y-auto pr-2" id="parcel-list">
                <?php foreach ($parcels as $parcel): ?>
                    <button type="button" class="w-full text-left px-3 py-2 rounded-lg border border-gray-200 hover:bg-blue-50 hover:border-blue-300 transition-colors parcel-select-btn" data-id="<?= $parcel['id'] ?>">
                        <div class="flex justify-between items-center">
                            <span class="font-medium text-gray-800 text-sm">Parcela <?= htmlspecialchars($parcel['name']) ?></span>
                            <div class="flex items-center gap-2">
                                <i class="fa-solid fa-draw-polygon text-gray-300 parcel-has-polygon-icon <?= $parcel['polygon_points'] ? 'text-indigo-500' : '' ?>" id="icon-<?= $parcel['id'] ?>"></i>
                            </div>
                        </div>
                    </button>
                <?php endforeach; ?>
            </div>
            <hr class="my-4">
            <button id="close-polygon-btn" class="w-full hidden text-sm bg-indigo-100 text-indigo-700 py-2 rounded hover:bg-indigo-200 mb-2 font-bold">Închide Poligon (Parcelă)</button>
            <button id="clear-polygon-btn" class="w-full hidden text-sm bg-red-100 text-red-700 py-2 rounded hover:bg-red-200 font-bold">Șterge Forma Parcelei</button>
        </div>

        <button id="save-map-btn" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-3 px-4 rounded-xl shadow-md transition-colors text-lg">
            <i class="fa-solid fa-floppy-disk mr-2"></i> Salvează Harta
        </button>
    </div>

    <!-- Map Editor -->
    <div class="lg:col-span-3">
        <?php if (!$land['map_background_path']): ?>
            <div class="bg-white p-8 rounded-xl shadow-sm border border-gray-100 text-center">
                <h3 class="text-lg font-bold text-gray-800 mb-4">Încarcă Planșa Terenului</h3>
                <form method="POST" enctype="multipart/form-data" class="max-w-md mx-auto">
                    <div class="border-2 border-dashed border-gray-300 rounded-lg p-6 mb-4">
                        <input type="file" name="map_image" accept="image/*" required class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                    </div>
                    <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-blue-700">Încarcă Imaginea</button>
                </form>
            </div>
        <?php else: ?>
            <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 flex flex-col h-full">
                <div class="flex justify-between items-center mb-4">
                    <div class="flex items-center gap-3">
                        <span id="current-action" class="text-sm font-medium px-4 py-1.5 bg-blue-100 text-blue-800 rounded-full flex items-center gap-2">
                            <i class="fa-solid fa-info-circle"></i> Alege o parcelă pentru a desena
                        </span>
                    </div>
                    <form method="POST" enctype="multipart/form-data" class="flex items-center gap-2">
                        <input type="file" name="map_image" accept="image/*" class="text-xs w-48" required>
                        <button type="submit" class="text-xs bg-gray-200 px-3 py-1.5 font-bold rounded hover:bg-gray-300">Schimbă Fundal</button>
                    </form>
                </div>

                <div class="overflow-auto border-2 border-gray-300 rounded-lg relative flex-1 cursor-crosshair bg-gray-50" id="map-container" style="min-height: 600px; max-height: 800px;">
                    <!-- Image -->
                    <img src="<?= htmlspecialchars($land['map_background_path']) ?>" id="map-image" class="block max-w-none origin-top-left">
                    
                    <!-- SVG Overlay -->
                    <svg id="map-svg" class="absolute top-0 left-0 w-full h-full pointer-events-auto" style="min-width: 100%; min-height: 100%;">
                        <defs>
                            <marker id="arrowhead" markerWidth="10" markerHeight="7" refX="9" refY="3.5" orient="auto">
                                <polygon points="0 0, 10 3.5, 0 7" fill="#dc2626" />
                            </marker>
                            <marker id="tick" markerWidth="2" markerHeight="10" refX="1" refY="5" orient="auto">
                                <rect x="0" y="0" width="2" height="10" fill="#0f172a" />
                            </marker>
                        </defs>
                        <!-- Graphics will be rendered here -->
                    </svg>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
const parcelsData = <?= json_encode($parcelsData) ?>;
let annotations = <?= json_encode($annotationsData) ?>; // Array of objects
if(!Array.isArray(annotations)) annotations = [];

let selectedParcelId = null;
let currentPoints = [];
let allPolygons = {}; // Map parcel_id to array of points

// Initialize allPolygons from DB data
for (let id in parcelsData) {
    if (parcelsData[id].points && parcelsData[id].points.length > 0) {
        allPolygons[id] = parcelsData[id].points;
    }
}

let currentTool = 'parcel';
let isDrawing = false;
let startPoint = null;

const colors = {
    'available': 'rgba(16, 185, 129, 0.4)',
    'reserved': 'rgba(245, 158, 11, 0.4)',
    'sold': 'rgba(239, 68, 68, 0.4)'
};
const strokeColors = {
    'available': 'rgb(16, 185, 129)',
    'reserved': 'rgb(245, 158, 11)',
    'sold': 'rgb(239, 68, 68)'
};

document.addEventListener('DOMContentLoaded', () => {
    const mapImage = document.getElementById('map-image');
    const mapSvg = document.getElementById('map-svg');
    if (!mapImage) return;

    // Toolbar logic
    const tools = document.querySelectorAll('.cad-tool');
    tools.forEach(t => {
        t.addEventListener('click', () => {
            tools.forEach(btn => btn.classList.remove('active'));
            t.classList.add('active');
            currentTool = t.dataset.tool;
            
            // UI adjustments based on tool
            const panels = document.getElementById('parcels-panel');
            const actionText = document.getElementById('current-action');
            if(currentTool === 'parcel') {
                panels.style.opacity = '1';
                panels.style.pointerEvents = 'auto';
                actionText.innerHTML = `<i class="fa-solid fa-draw-polygon"></i> ${selectedParcelId ? 'Desenezi parcela' : 'Selectează o parcelă'}`;
                mapSvg.style.cursor = 'crosshair';
            } else {
                panels.style.opacity = '0.5';
                panels.style.pointerEvents = 'none';
                selectedParcelId = null; // deselect parcel to hide its temporary points
                document.querySelectorAll('.parcel-select-btn').forEach(b => b.classList.remove('ring-2', 'ring-blue-500', 'bg-blue-50'));
                
                if(currentTool === 'dimension') { actionText.innerHTML = `<i class="fa-solid fa-ruler-horizontal"></i> Trage linie pt. a pune cotă`; mapSvg.style.cursor = 'crosshair'; }
                if(currentTool === 'arrow') { actionText.innerHTML = `<i class="fa-solid fa-arrow-right-long"></i> Trage linie pt. a desena săgeată`; mapSvg.style.cursor = 'crosshair'; }
                if(currentTool === 'text') { actionText.innerHTML = `<i class="fa-solid fa-font"></i> Click pe hartă pt. text`; mapSvg.style.cursor = 'text'; }
                if(currentTool === 'rect') { actionText.innerHTML = `<i class="fa-regular fa-square"></i> Trage pt. a desena chenar`; mapSvg.style.cursor = 'crosshair'; }
                if(currentTool === 'eraser') { actionText.innerHTML = `<i class="fa-solid fa-eraser"></i> Click pe adnotare pt. a șterge`; mapSvg.style.cursor = 'default'; }
            }
            updateActionButtons();
            renderAll();
        });
    });

    // Parcel selection
    document.querySelectorAll('.parcel-select-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            if(currentTool !== 'parcel') return;
            document.querySelectorAll('.parcel-select-btn').forEach(b => b.classList.remove('ring-2', 'ring-blue-500', 'bg-blue-50'));
            btn.classList.add('ring-2', 'ring-blue-500', 'bg-blue-50');
            
            selectedParcelId = btn.dataset.id;
            const pName = parcelsData[selectedParcelId].name;
            document.getElementById('current-action').innerHTML = `<i class="fa-solid fa-draw-polygon"></i> Desenezi: Parcela ${pName}`;
            
            currentPoints = allPolygons[selectedParcelId] ? [...allPolygons[selectedParcelId]] : [];
            updateActionButtons();
            renderAll();
        });
    });

    mapImage.onload = () => {
        mapSvg.setAttribute('width', mapImage.naturalWidth);
        mapSvg.setAttribute('height', mapImage.naturalHeight);
        renderAll();
    };
    if (mapImage.complete) mapImage.onload();

    // Map Interaction
    mapSvg.addEventListener('mousedown', (e) => {
        if(currentTool === 'eraser') return; // Eraser handles click on specific elements
        
        const pt = getTrueCoords(e);
        
        if (currentTool === 'parcel') {
            if (!selectedParcelId) { alert('Te rog să selectezi o parcelă!'); return; }
            currentPoints.push(pt);
            allPolygons[selectedParcelId] = currentPoints;
            updateActionButtons();
            renderAll();
        } 
        else if (currentTool === 'text') {
            const txt = prompt('Introduceți textul:');
            if (txt) {
                annotations.push({ type: 'text', x: pt.x, y: pt.y, text: txt, color: '#dc2626' });
                renderAll();
            }
        }
        else {
            // arrow, dimension, rect
            isDrawing = true;
            startPoint = pt;
        }
    });

    mapSvg.addEventListener('mousemove', (e) => {
        if (!isDrawing) return;
        const pt = getTrueCoords(e);
        renderAll(); // redraw base
        
        // draw temporary shape
        if (currentTool === 'arrow') {
            const line = document.createElementNS("http://www.w3.org/2000/svg", "line");
            line.setAttribute('x1', startPoint.x); line.setAttribute('y1', startPoint.y);
            line.setAttribute('x2', pt.x); line.setAttribute('y2', pt.y);
            line.setAttribute('stroke', '#dc2626'); line.setAttribute('stroke-width', '4');
            line.setAttribute('marker-end', 'url(#arrowhead)');
            mapSvg.appendChild(line);
        } else if (currentTool === 'dimension') {
            const line = document.createElementNS("http://www.w3.org/2000/svg", "line");
            line.setAttribute('x1', startPoint.x); line.setAttribute('y1', startPoint.y);
            line.setAttribute('x2', pt.x); line.setAttribute('y2', pt.y);
            line.setAttribute('stroke', '#0f172a'); line.setAttribute('stroke-width', '2');
            line.setAttribute('stroke-dasharray', '4,4');
            line.setAttribute('marker-start', 'url(#tick)');
            line.setAttribute('marker-end', 'url(#tick)');
            mapSvg.appendChild(line);
        } else if (currentTool === 'rect') {
            const rect = document.createElementNS("http://www.w3.org/2000/svg", "rect");
            rect.setAttribute('x', Math.min(startPoint.x, pt.x));
            rect.setAttribute('y', Math.min(startPoint.y, pt.y));
            rect.setAttribute('width', Math.abs(pt.x - startPoint.x));
            rect.setAttribute('height', Math.abs(pt.y - startPoint.y));
            rect.setAttribute('fill', 'none');
            rect.setAttribute('stroke', '#3b82f6');
            rect.setAttribute('stroke-width', '3');
            rect.setAttribute('stroke-dasharray', '10,5');
            mapSvg.appendChild(rect);
        }
    });

    mapSvg.addEventListener('mouseup', (e) => {
        if (!isDrawing) return;
        isDrawing = false;
        const pt = getTrueCoords(e);
        
        // Don't save if dragged too little
        const dist = Math.hypot(pt.x - startPoint.x, pt.y - startPoint.y);
        if (dist < 10) { renderAll(); return; }

        if (currentTool === 'arrow') {
            annotations.push({ type: 'arrow', x1: startPoint.x, y1: startPoint.y, x2: pt.x, y2: pt.y });
        } else if (currentTool === 'dimension') {
            const txt = prompt('Introduceți valoarea cotei (ex: 25m):');
            if (txt) {
                annotations.push({ type: 'dimension', x1: startPoint.x, y1: startPoint.y, x2: pt.x, y2: pt.y, text: txt });
            }
        } else if (currentTool === 'rect') {
            annotations.push({ type: 'rect', x: Math.min(startPoint.x, pt.x), y: Math.min(startPoint.y, pt.y), w: Math.abs(pt.x - startPoint.x), h: Math.abs(pt.y - startPoint.y) });
        }
        renderAll();
    });

    function getTrueCoords(e) {
        const rect = mapImage.getBoundingClientRect();
        const scaleX = mapImage.naturalWidth / rect.width;
        const scaleY = mapImage.naturalHeight / rect.height;
        return {
            x: (e.clientX - rect.left) * scaleX,
            y: (e.clientY - rect.top) * scaleY
        };
    }

    // Parcel Buttons logic
    document.getElementById('close-polygon-btn').addEventListener('click', () => {
        if (currentPoints.length < 3) return alert('Minim 3 puncte.');
        selectedParcelId = null; currentPoints = [];
        document.querySelectorAll('.parcel-select-btn').forEach(b => b.classList.remove('ring-2', 'ring-blue-500', 'bg-blue-50'));
        updateActionButtons(); renderAll();
    });

    document.getElementById('clear-polygon-btn').addEventListener('click', () => {
        if (!selectedParcelId) return;
        currentPoints = []; delete allPolygons[selectedParcelId];
        updateActionButtons(); renderAll();
    });

    // SAVE
    document.getElementById('save-map-btn').addEventListener('click', () => {
        const formData = new URLSearchParams();
        formData.append('action', 'save_map_data');
        formData.append('polygons_data', JSON.stringify(allPolygons));
        formData.append('annotations_data', JSON.stringify(annotations));

        const btn = document.getElementById('save-map-btn');
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-2"></i> Se salvează...';

        fetch('land_map.php?id=<?= $id ?>', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: formData })
        .then(r => r.text()).then(res => {
            btn.innerHTML = '<i class="fa-solid fa-floppy-disk mr-2"></i> Salvează Harta';
            if (res === 'OK') {
                alert('Harta și adnotările au fost salvate cu succes!');
                // Update parcel icons
                for (let pid in parcelsData) {
                    const icon = document.getElementById('icon-' + pid);
                    if (icon) {
                        if (allPolygons[pid] && allPolygons[pid].length > 2) icon.classList.add('text-indigo-500');
                        else icon.classList.remove('text-indigo-500');
                    }
                }
            } else { alert('Eroare la salvare.'); }
        });
    });

    function updateActionButtons() {
        document.getElementById('close-polygon-btn').style.display = (currentTool==='parcel' && currentPoints.length >= 3) ? 'block' : 'none';
        document.getElementById('clear-polygon-btn').style.display = (currentTool==='parcel' && currentPoints.length > 0) ? 'block' : 'none';
    }

    // MAIN RENDER
    function renderAll() {
        // Keep defs
        const defs = mapSvg.querySelector('defs').outerHTML;
        mapSvg.innerHTML = defs;
        
        // 1. Draw Polygons
        for (let pid in allPolygons) {
            const points = allPolygons[pid];
            if (!points || points.length === 0) continue;
            const isSelected = (pid == selectedParcelId && currentTool === 'parcel');
            const status = parcelsData[pid] ? parcelsData[pid].status : 'available';
            
            if (points.length > 1) {
                const poly = document.createElementNS("http://www.w3.org/2000/svg", "polygon");
                poly.setAttribute('points', points.map(p => `${p.x},${p.y}`).join(' '));
                
                if (isSelected) {
                    poly.setAttribute('fill', 'rgba(79, 70, 229, 0.4)');
                    poly.setAttribute('stroke', 'rgb(79, 70, 229)');
                    poly.setAttribute('stroke-width', '4');
                    poly.setAttribute('stroke-dasharray', '5,5');
                } else {
                    poly.setAttribute('fill', colors[status]);
                    poly.setAttribute('stroke', strokeColors[status]);
                    poly.setAttribute('stroke-width', '2');
                }
                mapSvg.appendChild(poly);
            }

            // Draw edit points
            if (isSelected) {
                points.forEach(p => {
                    const circle = document.createElementNS("http://www.w3.org/2000/svg", "circle");
                    circle.setAttribute('cx', p.x); circle.setAttribute('cy', p.y); circle.setAttribute('r', '5');
                    circle.setAttribute('fill', 'white'); circle.setAttribute('stroke', 'blue'); circle.setAttribute('stroke-width', '2');
                    mapSvg.appendChild(circle);
                });
            }
            
            // Draw parcel label
            if (points.length > 0 && !isSelected && parcelsData[pid]) {
                const cx = (Math.min(...points.map(p => p.x)) + Math.max(...points.map(p => p.x)))/2;
                const cy = (Math.min(...points.map(p => p.y)) + Math.max(...points.map(p => p.y)))/2;
                const g = createLabel(cx, cy, parcelsData[pid].name, 'rgba(255,255,255,0.8)', 'black');
                mapSvg.appendChild(g);
            }
        }

        // 2. Draw Annotations
        annotations.forEach((anno, index) => {
            let el = null;
            if (anno.type === 'arrow') {
                el = document.createElementNS("http://www.w3.org/2000/svg", "line");
                el.setAttribute('x1', anno.x1); el.setAttribute('y1', anno.y1);
                el.setAttribute('x2', anno.x2); el.setAttribute('y2', anno.y2);
                el.setAttribute('stroke', '#dc2626'); el.setAttribute('stroke-width', '4');
                el.setAttribute('marker-end', 'url(#arrowhead)');
            } 
            else if (anno.type === 'dimension') {
                const g = document.createElementNS("http://www.w3.org/2000/svg", "g");
                const line = document.createElementNS("http://www.w3.org/2000/svg", "line");
                line.setAttribute('x1', anno.x1); line.setAttribute('y1', anno.y1);
                line.setAttribute('x2', anno.x2); line.setAttribute('y2', anno.y2);
                line.setAttribute('stroke', '#0f172a'); line.setAttribute('stroke-width', '2');
                line.setAttribute('stroke-dasharray', '4,4');
                line.setAttribute('marker-start', 'url(#tick)');
                line.setAttribute('marker-end', 'url(#tick)');
                g.appendChild(line);
                
                // Dim Text in middle
                const cx = anno.x1 + (anno.x2 - anno.x1)/2;
                const cy = anno.y1 + (anno.y2 - anno.y1)/2;
                g.appendChild(createLabel(cx, cy, anno.text, '#0f172a', 'white', 12));
                el = g;
            }
            else if (anno.type === 'text') {
                el = createLabel(anno.x, anno.y, anno.text, 'transparent', '#dc2626', 18, true);
            }
            else if (anno.type === 'rect') {
                el = document.createElementNS("http://www.w3.org/2000/svg", "rect");
                el.setAttribute('x', anno.x); el.setAttribute('y', anno.y);
                el.setAttribute('width', anno.w); el.setAttribute('height', anno.h);
                el.setAttribute('fill', 'rgba(59, 130, 246, 0.1)');
                el.setAttribute('stroke', '#3b82f6');
                el.setAttribute('stroke-width', '3');
                el.setAttribute('stroke-dasharray', '10,5');
            }

            if(el) {
                // Eraser handler
                el.style.pointerEvents = 'auto'; // allow click
                el.addEventListener('click', (ev) => {
                    if(currentTool === 'eraser') {
                        ev.stopPropagation();
                        if(confirm('Ștergi această adnotare?')) {
                            annotations.splice(index, 1);
                            renderAll();
                        }
                    }
                });
                
                if (currentTool === 'eraser') {
                    el.style.cursor = 'pointer';
                    el.setAttribute('class', 'hover:opacity-50 transition-opacity');
                }

                mapSvg.appendChild(el);
            }
        });
    }

    function createLabel(cx, cy, textStr, bgFill, textFill, fontSize = 14, isBold = true) {
        const g = document.createElementNS("http://www.w3.org/2000/svg", "g");
        
        const text = document.createElementNS("http://www.w3.org/2000/svg", "text");
        text.setAttribute('x', cx);
        text.setAttribute('y', cy);
        text.setAttribute('text-anchor', 'middle');
        text.setAttribute('dominant-baseline', 'middle');
        text.setAttribute('fill', textFill);
        if(isBold) text.setAttribute('font-weight', 'bold');
        text.setAttribute('font-size', fontSize + 'px');
        text.textContent = textStr;
        
        // Estimate background width
        const estW = textStr.length * (fontSize * 0.6) + 10;
        
        const bg = document.createElementNS("http://www.w3.org/2000/svg", "rect");
        bg.setAttribute('x', cx - estW/2);
        bg.setAttribute('y', cy - fontSize);
        bg.setAttribute('width', estW);
        bg.setAttribute('height', fontSize * 2);
        bg.setAttribute('fill', bgFill);
        bg.setAttribute('rx', 4);
        
        g.appendChild(bg);
        g.appendChild(text);
        return g;
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>
