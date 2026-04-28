<?php
require_once 'config/database.php';

$token = $_GET['token'] ?? '';
if (!$token) {
    die("Link invalid.");
}

// Fetch Offer
try {
    $pdo->exec("ALTER TABLE users ADD COLUMN phone VARCHAR(50) DEFAULT NULL");
    $pdo->exec("ALTER TABLE users ADD COLUMN email VARCHAR(100) DEFAULT NULL");
    $pdo->exec("ALTER TABLE offers ADD COLUMN status ENUM('sent', 'negotiating', 'accepted', 'rejected') DEFAULT 'sent'");
    $pdo->exec("ALTER TABLE offers ADD COLUMN internal_notes TEXT DEFAULT NULL");
} catch(PDOException $e) { }

$stmt = $pdo->prepare("
    SELECT o.*, c.name as client_name, c.phone as client_phone, c.email as client_email, 
           u.name as agent_name, u.phone as agent_phone, u.email as agent_email
    FROM offers o 
    JOIN clients c ON o.client_id = c.id 
    LEFT JOIN users u ON o.created_by_user_id = u.id 
    WHERE o.unique_token = ?
");
$stmt->execute([$token]);
$offer = $stmt->fetch();

if (!$offer) {
    die("Oferta nu există sau a expirat.");
}

$lang = $offer['language'] ?? 'ro';

// Fetch global settings
$stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
$settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
$company_logo = $settings['company_logo'] ?? '';

// Translation Dictionary
$dict = [
    'ro' => [
        'page_title' => 'Ofertă Personalizată',
        'print_btn' => 'Printează / PDF',
        'contact_btn' => 'Contactează Reprezentantul',
        'hello' => 'Bună ziua,',
        'default_msg' => 'V-am pregătit detaliile despre proprietățile discutate. Vă rugăm să analizați informațiile de mai jos.',
        'lands_title' => 'Terenuri Propuse',
        'parcels_title' => 'Parcele Selectate',
        'remaining_pkg' => 'Pachet: Tot Terenul Rămas',
        'area' => 'mp',
        'price' => 'Preț',
        'price_breakdown' => 'Desfășurător Preț Pachet',
        'total_lots' => 'Total Loturi Disponibile',
        'roads' => 'Infrastructură / Drumuri',
        'utilities' => 'Cost Utilități Rămase',
        'utilities_share' => 'Cotă Utilități',
        'permit' => 'Autorizație Construire',
        'total_pkg' => 'Total Pachet',
        'map_btn' => 'Vezi pe hartă',
        'map_plan' => 'Planșă Teren',
        'no_gallery' => 'Nu există imagini în galerie.',
        'from_land' => 'Din:',
        'parcel' => 'Parcela',
        'area_lot' => 'Suprafață Lot',
        'price_land' => 'Preț Teren',
        'total_pkg_lot' => 'Total Pachet Lot',
        'on_request' => 'La cerere',
        'status' => 'Status',
        'available' => 'Disponibilă',
        'reserved' => 'Rezervată/Vândută',
        'docs_title' => 'Documentație',
        'download' => 'Descarcă documentul',
        'questions' => 'Aveți întrebări?',
        'questions_sub' => 'Suntem la dispoziția dumneavoastră pentru orice clarificare.',
        'your_agent' => 'Reprezentantul Dvs.',
        'rights' => 'Toate drepturile rezervate.',
        'generated_with' => 'Generat cu',
        'tab_offer' => 'Ofertă',
        'tab_map' => 'Harta / Planșe',
        'tab_docs' => 'Documente',
        'download_pdf_btn' => 'Descarcă Oferta (PDF)',
        'generating_pdf' => 'Se generează PDF...',
    ],
    'en' => [
        'page_title' => 'Custom Offer',
        'print_btn' => 'Print / PDF',
        'contact_btn' => 'Contact Representative',
        'hello' => 'Hello,',
        'default_msg' => 'We have prepared the details about the properties discussed. Please review the information below.',
        'lands_title' => 'Proposed Lands',
        'parcels_title' => 'Selected Parcels',
        'remaining_pkg' => 'Package: Remaining Land',
        'area' => 'sqm',
        'price' => 'Price',
        'price_breakdown' => 'Package Price Breakdown',
        'total_lots' => 'Total Available Lots',
        'roads' => 'Infrastructure / Roads',
        'utilities' => 'Remaining Utilities Cost',
        'utilities_share' => 'Utilities Share',
        'permit' => 'Building Permit',
        'total_pkg' => 'Total Package',
        'map_btn' => 'View on map',
        'map_plan' => 'Land Plan',
        'no_gallery' => 'No images in gallery.',
        'from_land' => 'From:',
        'parcel' => 'Parcel',
        'area_lot' => 'Lot Area',
        'price_land' => 'Land Price',
        'total_pkg_lot' => 'Total Lot Package',
        'on_request' => 'On request',
        'status' => 'Status',
        'available' => 'Available',
        'reserved' => 'Reserved/Sold',
        'docs_title' => 'Documentation',
        'download' => 'Download document',
        'questions' => 'Any questions?',
        'questions_sub' => 'We are at your disposal for any clarification.',
        'your_agent' => 'Your Representative',
        'rights' => 'All rights reserved.',
        'generated_with' => 'Generated with',
        'tab_offer' => 'Offer',
        'tab_map' => 'Map / Plans',
        'tab_docs' => 'Documents',
        'download_pdf_btn' => 'Download Offer (PDF)',
        'generating_pdf' => 'Generating PDF...',
    ],
    'he' => [
        'page_title' => 'הצעה מותאמת אישית',
        'print_btn' => 'הדפס / PDF',
        'contact_btn' => 'צור קשר עם הסוכן',
        'hello' => 'שלום,',
        'default_msg' => 'הכנו את הפרטים לגבי הנכסים שנדונו. אנא עיין במידע למטה.',
        'lands_title' => 'קרקעות מוצעות',
        'parcels_title' => 'חלקות נבחרות',
        'remaining_pkg' => 'חבילה: כל הקרקע הנותרת',
        'area' => 'מ"ר',
        'price' => 'מחיר',
        'price_breakdown' => 'פירוט מחיר החבילה',
        'total_lots' => 'סך הכל מגרשים זמינים',
        'roads' => 'תשתיות / כבישים',
        'utilities' => 'עלות תשתיות נותרות',
        'utilities_share' => 'חלק בתשתיות',
        'permit' => 'היתר בנייה',
        'total_pkg' => 'סה"כ חבילה',
        'map_btn' => 'צפה במפה',
        'map_plan' => 'תוכנית קרקע',
        'no_gallery' => 'אין תמונות בגלריה.',
        'from_land' => 'מתוך:',
        'parcel' => 'חלקה',
        'area_lot' => 'שטח החלקה',
        'price_land' => 'מחיר קרקע',
        'total_pkg_lot' => 'סה"כ חבילת חלקה',
        'on_request' => 'לפי בקשה',
        'status' => 'סטטוס',
        'available' => 'פנוי',
        'reserved' => 'שמור/נמכר',
        'docs_title' => 'מסמכים',
        'download' => 'הורד מסמך',
        'questions' => 'יש שאלות?',
        'questions_sub' => 'אנו עומדים לרשותך לכל הבהרה.',
        'your_agent' => 'הסוכן שלך',
        'rights' => 'כל הזכויות שמורות.',
        'generated_with' => 'נוצר עם',
        'tab_offer' => 'הצעה',
        'tab_map' => 'מפה / תוכניות',
        'tab_docs' => 'מסמכים',
        'download_pdf_btn' => 'הורד הצעה (PDF)',
        'generating_pdf' => 'יוצר PDF...',
    ]
];

function t($key) {
    global $dict, $lang;
    return $dict[$lang][$key] ?? $dict['ro'][$key] ?? $key;
}

// Increment view count and update last_viewed_at
$pdo->prepare("UPDATE offers SET view_count = view_count + 1, last_viewed_at = CURRENT_TIMESTAMP WHERE id = ?")->execute([$offer['id']]);

// Check Expiration
$is_expired = false;
if ($offer['valid_until']) {
    $is_expired = strtotime($offer['valid_until']) < strtotime('today');
}

// Fetch items
$stmt = $pdo->prepare("SELECT item_type, item_id FROM offer_items WHERE offer_id = ?");
$stmt->execute([$offer['id']]);
$items = $stmt->fetchAll();

$land_ids = [];
$parcel_ids = [];
foreach ($items as $item) {
    if ($item['item_type'] === 'land') $land_ids[] = $item['item_id'];
    if ($item['item_type'] === 'parcel') $parcel_ids[] = $item['item_id'];
}

$lands = [];
if (!empty($land_ids)) {
    $in = str_repeat('?,', count($land_ids) - 1) . '?';
    $stmt = $pdo->prepare("SELECT l.*, oi.custom_price, oi.price_breakdown, oi.item_type FROM lands l JOIN offer_items oi ON l.id = oi.item_id WHERE l.id IN ($in) AND oi.offer_id = ? AND oi.item_type IN ('land', 'remaining_land')");
    $params = $land_ids;
    $params[] = $offer['id'];
    $stmt->execute($params);
    $lands = $stmt->fetchAll();
}

$parcels = [];
if (!empty($parcel_ids)) {
    $in = str_repeat('?,', count($parcel_ids) - 1) . '?';
    $stmt = $pdo->prepare("SELECT p.*, l.title as land_title, l.map_background_path, oi.custom_price, oi.price_breakdown FROM parcels p JOIN lands l ON p.land_id = l.id JOIN offer_items oi ON p.id = oi.item_id WHERE p.id IN ($in) AND oi.offer_id = ? AND oi.item_type = 'parcel'");
    $params = $parcel_ids;
    $params[] = $offer['id'];
    $stmt->execute($params);
    $parcels = $stmt->fetchAll();
}

// Fetch documents
$stmt = $pdo->prepare("
    SELECT m.* 
    FROM offer_documents od 
    JOIN media m ON od.media_id = m.id 
    WHERE od.offer_id = ?
");
$stmt->execute([$offer['id']]);
$documents = $stmt->fetchAll();

// Fetch galleries for lands
$galleries = [];
if (!empty($land_ids)) {
    $in = str_repeat('?,', count($land_ids) - 1) . '?';
    $stmt = $pdo->prepare("SELECT * FROM media WHERE is_document = 0 AND reference_type = 'land' AND reference_id IN ($in)");
    $stmt->execute($land_ids);
    $imgs = $stmt->fetchAll();
    foreach ($imgs as $img) {
        $galleries[$img['reference_id']][] = $img;
    }
}
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $lang === 'he' ? 'rtl' : 'ltr' ?>" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($offer['title'] ?: t('page_title')) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf-lib/1.17.1/pdf-lib.min.js"></script>
    
    <!-- Google Translate Script (Hidden UI) -->
    <?php if ($lang !== 'ro'): ?>
    <script type="text/javascript">
        function setCookie(key, value, expiry) {
            var expires = new Date();
            expires.setTime(expires.getTime() + (expiry * 24 * 60 * 60 * 1000));
            document.cookie = key + '=' + value + ';expires=' + expires.toUTCString() + ';path=/';
        }
        // Force Google Translate cookie to translate from RO to selected language
        setCookie('googtrans', '/ro/<?= $lang ?>', 1);
        
        function googleTranslateElementInit() {
            new google.translate.TranslateElement({
                pageLanguage: 'ro', 
                includedLanguages: 'en,he',
                autoDisplay: false
            }, 'google_translate_element');
        }
    </script>
    <script type="text/javascript" src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>
    <?php endif; ?>

    <style>
        body { font-family: 'Outfit', sans-serif; }
        /* Hide Google Translate Tooltips and top bar */
        .goog-te-banner-frame.skiptranslate, .goog-te-gadget-icon, #google_translate_element { display: none !important; }
        body { top: 0px !important; }
        .goog-tooltip { display: none !important; }
        .goog-tooltip:hover { display: none !important; }
        .goog-text-highlight { background-color: transparent !important; border: none !important; box-shadow: none !important; }
        
        .glassmorphism {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        .gradient-text {
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        @media print {
            body { background: white !important; color: black !important; }
            #header, footer, .no-print { display: none !important; }
            .shadow-xl, .shadow-lg, .shadow-2xl { box-shadow: none !important; border: 1px solid #ddd !important; }
            .bg-slate-900 { background: white !important; color: black !important; }
            .bg-slate-900 h2, .bg-slate-900 p { color: black !important; }
            .glassmorphism { background: none !important; border: none !important; }
            .gradient-text { background: none !important; color: black !important; -webkit-text-fill-color: black !important; }
            section { page-break-inside: avoid; margin-bottom: 20px !important; }
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased selection:bg-indigo-200 selection:text-indigo-900">
    <div id="google_translate_element"></div>

    <!-- Header -->
    <header class="fixed top-0 w-full z-50 glassmorphism transition-all duration-300" id="header">
        <div class="max-w-7xl mx-auto px-6 py-4 flex justify-between items-center">
            <div class="flex items-center gap-3">
                <?php if (!empty($company_logo) && file_exists($company_logo)): ?>
                    <img src="<?= htmlspecialchars($company_logo) ?>" alt="Logo" class="h-10 w-auto rounded object-contain">
                <?php else: ?>
                    <div class="w-10 h-10 bg-gradient-to-br from-indigo-600 to-blue-500 rounded-xl flex items-center justify-center shadow-lg shadow-indigo-200">
                        <i class="fa-solid fa-building text-white text-xl"></i>
                    </div>
                <?php endif; ?>
                <span class="text-xl font-bold tracking-tight text-slate-900">Residencia</span>
            </div>
            <div class="flex items-center gap-4">
                <button onclick="generateMergedPDF()" id="pdfBtn" class="hidden md:inline-flex items-center justify-center px-4 py-2 text-sm font-semibold text-white bg-indigo-600 border border-transparent rounded-full hover:bg-indigo-700 transition-colors shadow-sm">
                    <i class="fa-solid fa-file-pdf mr-2 <?= $lang === 'he' ? 'ml-2' : '' ?>"></i> <span id="pdfBtnText"><?= t('download_pdf_btn') ?></span>
                </button>
                <a href="#contact" class="hidden md:inline-flex items-center justify-center px-6 py-2.5 text-sm font-semibold text-white transition-all duration-200 bg-slate-900 border border-transparent rounded-full hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-slate-900">
                    <?= t('contact_btn') ?>
                </a>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="relative pt-32 pb-20 lg:pt-48 lg:pb-32 overflow-hidden">
        <div class="absolute inset-0 z-0">
            <div class="absolute inset-0 bg-gradient-to-b from-indigo-50/50 to-slate-50"></div>
            <!-- Decorative blobs -->
            <div class="absolute top-0 right-0 -mr-20 -mt-20 w-96 h-96 rounded-full bg-blue-100/50 blur-3xl"></div>
            <div class="absolute bottom-0 left-0 -ml-20 -mb-20 w-80 h-80 rounded-full bg-indigo-100/50 blur-3xl"></div>
        </div>
        
        <div class="relative z-10 max-w-7xl mx-auto px-6 text-center">
            <span class="inline-block py-1 px-3 rounded-full bg-indigo-50 border border-indigo-100 text-indigo-600 text-sm font-semibold tracking-wide mb-6">
                <?= t('page_title') ?>
            </span>
            <h1 class="text-4xl md:text-5xl lg:text-6xl font-extrabold tracking-tight text-slate-900 mb-6">
                <?= t('hello') ?> <span class="bg-gradient-to-r from-indigo-600 to-blue-500 gradient-text translate-no" translate="no"><?= htmlspecialchars($offer['client_name']) ?></span>!
            </h1>
            
            <?php if ($is_expired): ?>
                <div class="mt-8 mb-8 mx-auto max-w-2xl bg-red-50 border border-red-200 text-red-700 p-6 rounded-2xl shadow-lg shadow-red-100">
                    <div class="flex items-center justify-center gap-3 mb-2">
                        <i class="fa-solid fa-clock text-2xl"></i>
                        <h2 class="text-xl font-bold">Această ofertă a expirat</h2>
                    </div>
                    <p class="text-red-600 font-medium">Prețurile și disponibilitatea s-ar putea să se fi modificat de la data trimiterii ofertei. Te rugăm să ne contactezi pentru o actualizare a disponibilității.</p>
                </div>
            <?php else: ?>
                <?php if (!empty(trim($offer['message']))): ?>
            <!-- Welcome Message -->
            <div class="mb-12 bg-white/80 backdrop-blur border border-indigo-50 p-8 rounded-3xl shadow-sm relative overflow-hidden group">
                <div class="absolute top-0 left-0 w-2 h-full bg-gradient-to-b from-indigo-500 to-blue-500"></div>
                <div class="flex items-start gap-4">
                    <i class="fa-solid fa-quote-left text-3xl text-indigo-200 group-hover:text-indigo-300 transition-colors <?= $lang === 'he' ? 'ml-2' : '' ?>"></i>
                    <div class="text-slate-700 leading-relaxed font-medium">
                        <?= nl2br(htmlspecialchars($offer['message'])) ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
                <?php if ($offer['valid_until']): ?>
                    <div class="mb-4 text-amber-700 font-bold bg-amber-50 inline-block px-4 py-2 rounded-full border border-amber-200">
                        <i class="fa-solid fa-hourglass-half"></i> Ofertă valabilă până la: <?= date('d.m.Y', strtotime($offer['valid_until'])) ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>

    <!-- Content Sections -->
    <main class="max-w-7xl mx-auto px-6 py-12" x-data="{ tab: 'offer' }">
        
        <!-- Tabs Navigation -->
        <div class="flex flex-wrap border-b border-slate-200 mb-12">
            <button @click="tab = 'offer'" :class="tab === 'offer' ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300'" class="whitespace-nowrap py-4 px-6 border-b-2 font-medium text-lg transition-colors">
                <i class="fa-solid fa-hand-holding-dollar <?= $lang === 'he' ? 'ml-2' : 'mr-2' ?>"></i> <?= t('tab_offer') ?>
            </button>
            <?php if (!empty($lands)): ?>
            <button @click="tab = 'map'" :class="tab === 'map' ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300'" class="whitespace-nowrap py-4 px-6 border-b-2 font-medium text-lg transition-colors">
                <i class="fa-solid fa-map-location-dot <?= $lang === 'he' ? 'ml-2' : 'mr-2' ?>"></i> <?= t('tab_map') ?>
            </button>
            <?php endif; ?>
            <?php if (!empty($documents)): ?>
            <button @click="tab = 'docs'" :class="tab === 'docs' ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300'" class="whitespace-nowrap py-4 px-6 border-b-2 font-medium text-lg transition-colors">
                <i class="fa-solid fa-folder-open <?= $lang === 'he' ? 'ml-2' : 'mr-2' ?>"></i> <?= t('tab_docs') ?> (<?= count($documents) ?>)
            </button>
            <?php endif; ?>
        </div>

        <div id="pdf-content-wrapper">
            
        <!-- TAB: OFFER -->
        <div x-show="tab === 'offer'" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4" x-transition:enter-end="opacity-100 translate-y-0" class="space-y-16">
            
            <?php if (!empty($lands)): ?>
            <section>
            <h2 class="text-3xl font-bold text-slate-900 mb-10 flex items-center gap-3">
                <i class="fa-solid fa-map text-indigo-500 <?= $lang === 'he' ? 'ml-3' : '' ?>"></i> <?= t('lands_title') ?>
            </h2>
            <div class="grid grid-cols-1 gap-12">
                <?php foreach($lands as $land): ?>
                    <div class="bg-white rounded-3xl p-8 shadow-xl shadow-slate-200/40 border border-slate-100 transition-all hover:shadow-2xl hover:shadow-slate-200/50">
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12">
                            <div>
                                <h3 class="text-2xl font-bold text-slate-900 mb-4 flex items-center justify-between">
                                    <?= htmlspecialchars($land['title']) ?> <?= $land['item_type'] === 'remaining_land' ? '<span class="text-sm bg-purple-100 text-purple-700 px-3 py-1 rounded-full font-bold">'.t('remaining_pkg').'</span>' : '' ?>
                                </h3>
                                
                                <div class="flex flex-wrap gap-2 mb-6">
                                    <?php if (!empty($land['total_area_sqm']) && $land['total_area_sqm'] > 0): ?>
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 text-sm font-semibold border border-indigo-100">
                                        <i class="fa-solid fa-expand"></i> <?= number_format($land['total_area_sqm'], 0, ',', '.') ?> mp
                                    </span>
                                    <?php endif; ?>
                                    
                                    <?php if (!$is_expired): ?>
                                        <?php 
                                            $landPrice = $land['custom_price'] ?? $land['price_total']; 
                                            $bd = json_decode($land['price_breakdown'] ?? '{}', true);
                                        ?>
                                        
                                        <?php if ($land['item_type'] === 'remaining_land' && $bd): ?>
                                            <div class="w-full bg-slate-50 p-4 rounded-xl border border-slate-200 mt-2">
                                                <p class="text-sm font-bold text-slate-800 mb-3 border-b border-slate-200 pb-2"><?= t('price_breakdown') ?></p>
                                                <div class="space-y-2 text-sm">
                                                    <div class="flex justify-between"><span class="text-slate-600"><?= t('total_lots') ?>:</span> <span class="font-medium translate-no" translate="no"><?= number_format($bd['base_price'] ?? 0, 2, ',', '.') ?> EUR</span></div>
                                                    <?php if (($bd['roads_price'] ?? 0) > 0): ?>
                                                        <div class="flex justify-between"><span class="text-slate-600"><?= t('roads') ?>:</span> <span class="font-medium translate-no" translate="no">+<?= number_format($bd['roads_price'], 2, ',', '.') ?> EUR</span></div>
                                                    <?php endif; ?>
                                                    <?php if (($bd['utilities_price'] ?? 0) > 0): ?>
                                                        <div class="flex justify-between"><span class="text-slate-600"><?= t('utilities') ?>:</span> <span class="font-medium translate-no" translate="no">+<?= number_format($bd['utilities_price'], 2, ',', '.') ?> EUR</span></div>
                                                    <?php endif; ?>
                                                    <div class="flex justify-between pt-2 mt-2 border-t border-slate-200">
                                                        <span class="font-bold text-slate-900"><?= t('total_pkg') ?>:</span> 
                                                        <span class="font-bold text-emerald-600 text-lg translate-no" translate="no"><?= number_format(($land['custom_price'] ?? (($bd['base_price']??0) + ($bd['roads_price']??0) + ($bd['utilities_price']??0))), 2, ',', '.') ?> EUR</span>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php elseif ($landPrice): ?>
                                            <span class="inline-flex items-center px-3 py-1 rounded-lg bg-emerald-50 text-emerald-700 font-bold border border-emerald-100 translate-no" translate="no">
                                                <?= t('price') ?>: <?= number_format($landPrice, 2, ',', '.') ?> EUR
                                            </span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <?php if ($land['location_url']): ?>
                                        <a href="<?= htmlspecialchars($land['location_url']) ?>" target="_blank" class="inline-flex items-center text-blue-600 hover:text-blue-800 font-medium transition-colors">
                                            <i class="fa-solid fa-location-dot <?= $lang === 'he' ? 'ml-1.5' : 'mr-1.5' ?>"></i> <?= t('map_btn') ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                                <p class="text-slate-600 leading-relaxed mb-8">
                                    <?= nl2br(htmlspecialchars($land['description'])) ?>
                                </p>
                                
                                <div class="mt-8">
                                    <h4 class="font-bold text-slate-800 mb-4"><?= t('map_plan') ?></h4>
                                    <div class="rounded-2xl overflow-hidden border border-slate-200">
                                        <img src="<?= htmlspecialchars($land['map_background_path']) ?>" class="w-full h-auto" alt="<?= t('map_plan') ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Gallery -->
                            <?php if (!empty($galleries[$land['id']])): ?>
                                <div class="grid grid-cols-2 gap-4 h-fit">
                                    <?php foreach(array_slice($galleries[$land['id']], 0, 4) as $idx => $img): ?>
                                        <div class="aspect-square rounded-2xl overflow-hidden <?= $idx === 0 ? 'col-span-2 aspect-[2/1]' : '' ?>">
                                            <img src="<?= htmlspecialchars($img['file_path']) ?>" class="w-full h-full object-cover hover:scale-105 transition-transform duration-500" alt="Galerie">
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="bg-slate-50 rounded-3xl flex items-center justify-center min-h-[300px] border-2 border-dashed border-slate-200">
                                    <p class="text-slate-400 font-medium"><?= t('no_gallery') ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- Parcels -->
        <?php if (!empty($parcels)): ?>
        <section>
            <h2 class="text-3xl font-bold text-slate-900 mb-10 flex items-center gap-3">
                <i class="fa-solid fa-layer-group text-blue-500 <?= $lang === 'he' ? 'ml-3' : '' ?>"></i> <?= t('parcels_title') ?>
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach($parcels as $parcel): ?>
                    <div class="bg-white rounded-2xl p-6 shadow-lg shadow-slate-200/50 border border-slate-100 hover:-translate-y-1 transition-transform duration-300">
                        <div class="text-xs font-bold uppercase tracking-wider text-indigo-500 mb-2"><?= t('from_land') ?> <?= htmlspecialchars($parcel['land_title']) ?></div>
                        <h3 class="text-xl font-bold text-slate-900 mb-4"><?= t('parcel') ?> <?= htmlspecialchars($parcel['name']) ?></h3>
                        
                        <div class="space-y-3 mb-6">
                            <div class="flex justify-between items-center py-2 border-b border-slate-100">
                                <span class="text-slate-500"><?= t('area_lot') ?></span>
                                <span class="font-bold text-slate-900 translate-no" translate="no"><?= $parcel['area_sqm'] ?> <?= t('area') ?></span>
                            </div>
                            
                            <?php if (!$is_expired): ?>
                                <?php 
                                    $bd = json_decode($parcel['price_breakdown'] ?? '{}', true); 
                                    $calculatedTotal = ($bd['base_price'] ?? $parcel['price_total']) + ($bd['utilities_share'] ?? 0) + ($bd['permit_price'] ?? 0);
                                ?>
                                
                                <?php if ($bd): ?>
                                    <div class="py-2 border-b border-slate-100 space-y-1">
                                        <div class="flex justify-between items-center text-sm">
                                            <span class="text-slate-500"><?= t('price_land') ?></span>
                                            <span class="font-medium text-slate-700 translate-no" translate="no"><?= number_format($bd['base_price'] ?? 0, 2, ',', '.') ?> EUR</span>
                                        </div>
                                        <?php if (($bd['utilities_share'] ?? 0) > 0): ?>
                                            <div class="flex justify-between items-center text-sm">
                                                <span class="text-slate-500"><?= t('utilities_share') ?></span>
                                                <span class="font-medium text-slate-700 translate-no" translate="no">+<?= number_format($bd['utilities_share'], 2, ',', '.') ?> EUR</span>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (($bd['permit_price'] ?? 0) > 0): ?>
                                            <div class="flex justify-between items-center text-sm">
                                                <span class="text-slate-500"><?= t('permit') ?></span>
                                                <span class="font-medium text-slate-700 translate-no" translate="no">+<?= number_format($bd['permit_price'], 2, ',', '.') ?> EUR</span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>

                                <div class="flex justify-between items-center py-2 border-b border-slate-100">
                                    <span class="text-slate-800 font-bold"><?= t('total_pkg_lot') ?></span>
                                    <?php $displayPrice = $parcel['custom_price'] ?? $calculatedTotal; ?>
                                    <span class="font-bold text-emerald-600 text-lg translate-no" translate="no"><?= $displayPrice ? number_format($displayPrice, 2, ',', '.') . ' EUR' : t('on_request') ?></span>
                                </div>
                            <?php endif; ?>
                            <div class="flex justify-between items-center py-2">
                                <span class="text-slate-500"><?= t('status') ?></span>
                                <?php if($parcel['status'] == 'available'): ?>
                                    <span class="inline-flex items-center px-2 py-1 rounded-md text-xs font-bold bg-emerald-100 text-emerald-700"><?= t('available') ?></span>
                                <?php else: ?>
                                    <span class="inline-flex items-center px-2 py-1 rounded-md text-xs font-bold bg-amber-100 text-amber-700"><?= t('reserved') ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        </div> <!-- End Tab Offer -->

        <!-- TAB: MAP -->
        <div id="pdf-map-section" x-show="tab === 'map'" style="display: none;" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4" x-transition:enter-end="opacity-100 translate-y-0">
            <!-- This div forces a page break in PDF if Map is included -->
            <div class="html2pdf__page-break"></div>
            
            <h2 class="text-3xl font-bold text-slate-900 mb-10 flex items-center gap-3 mt-8">
                <i class="fa-solid fa-map text-indigo-500 <?= $lang === 'he' ? 'ml-3' : '' ?>"></i> <?= t('tab_map') ?>
            </h2>
            <div class="space-y-12">
                <?php foreach($lands as $land): ?>
                    <?php if ($land['is_parcelled'] && $land['map_background_path']): ?>
                        <?php 
                            // Fetch all parcels for this land to render SVG
                            $stmtMap = $pdo->prepare("SELECT * FROM parcels WHERE land_id = ? AND polygon_points IS NOT NULL");
                            $stmtMap->execute([$land['id']]);
                            $landParcels = $stmtMap->fetchAll();
                        ?>
                        <div class="bg-white rounded-3xl p-6 shadow-xl shadow-slate-200/40 border border-slate-100">
                            <h3 class="text-xl font-bold text-slate-800 mb-6"><?= htmlspecialchars($land['title']) ?></h3>
                            <div class="rounded-2xl overflow-hidden border border-slate-200 relative map-svg-container" id="map-container-<?= $land['id'] ?>">
                                <img src="<?= htmlspecialchars($land['map_background_path']) ?>" class="w-full h-auto block map-bg" id="map-img-<?= $land['id'] ?>" alt="<?= t('map_plan') ?>">
                                <svg id="map-svg-<?= $land['id'] ?>" class="absolute top-0 left-0 w-full h-full pointer-events-none">
                                    <defs>
                                        <marker id="arrowhead" markerWidth="10" markerHeight="7" refX="9" refY="3.5" orient="auto">
                                            <polygon points="0 0, 10 3.5, 0 7" fill="#dc2626" />
                                        </marker>
                                        <marker id="tick" markerWidth="2" markerHeight="10" refX="1" refY="5" orient="auto">
                                            <rect x="0" y="0" width="2" height="10" fill="#0f172a" />
                                        </marker>
                                    </defs>
                                    <?php foreach($landParcels as $p): ?>
                                        <?php 
                                            $points = json_decode($p['polygon_points'], true);
                                            if (!$points || count($points) < 3) continue;
                                            
                                            $status = $p['status'];
                                            $fill = 'rgba(16, 185, 129, 0.4)'; // available = emerald
                                            $stroke = 'rgb(16, 185, 129)';
                                            if ($status === 'reserved') { $fill = 'rgba(245, 158, 11, 0.4)'; $stroke = 'rgb(245, 158, 11)'; }
                                            if ($status === 'sold') { $fill = 'rgba(239, 68, 68, 0.4)'; $stroke = 'rgb(239, 68, 68)'; }
                                            
                                            $pointsStr = implode(' ', array_map(function($pt) { return $pt['x'].','.$pt['y']; }, $points));
                                            
                                            // calc center for label
                                            $minX = min(array_column($points, 'x'));
                                            $maxX = max(array_column($points, 'x'));
                                            $minY = min(array_column($points, 'y'));
                                            $maxY = max(array_column($points, 'y'));
                                            $cx = $minX + ($maxX - $minX)/2;
                                            $cy = $minY + ($maxY - $minY)/2;
                                        ?>
                                        <!-- Polygon -->
                                        <polygon points="<?= $pointsStr ?>" fill="<?= $fill ?>" stroke="<?= $stroke ?>" stroke-width="2" vector-effect="non-scaling-stroke"></polygon>
                                        <!-- Label Background -->
                                        <rect x="<?= $cx - 15 ?>" y="<?= $cy - 10 ?>" width="30" height="20" fill="rgba(255,255,255,0.8)" rx="4"></rect>
                                        <!-- Label Text -->
                                        <text x="<?= $cx ?>" y="<?= $cy ?>" text-anchor="middle" dominant-baseline="middle" fill="black" font-weight="bold" font-size="14px"><?= htmlspecialchars($p['name']) ?></text>
                                    <?php endforeach; ?>
                                    
                                    <!-- Render Annotations -->
                                    <?php 
                                        $annotations = json_decode($land['annotations'], true);
                                        if (is_array($annotations)): 
                                            foreach($annotations as $anno): 
                                                if ($anno['type'] === 'arrow'):
                                    ?>
                                                    <line x1="<?= $anno['x1'] ?>" y1="<?= $anno['y1'] ?>" x2="<?= $anno['x2'] ?>" y2="<?= $anno['y2'] ?>" stroke="#dc2626" stroke-width="4" marker-end="url(#arrowhead)"></line>
                                                <?php elseif ($anno['type'] === 'dimension'): ?>
                                                    <g>
                                                        <line x1="<?= $anno['x1'] ?>" y1="<?= $anno['y1'] ?>" x2="<?= $anno['x2'] ?>" y2="<?= $anno['y2'] ?>" stroke="#0f172a" stroke-width="2" stroke-dasharray="4,4" marker-start="url(#tick)" marker-end="url(#tick)"></line>
                                                        <?php 
                                                            $cx = $anno['x1'] + ($anno['x2'] - $anno['x1'])/2;
                                                            $cy = $anno['y1'] + ($anno['y2'] - $anno['y1'])/2;
                                                            $estW = strlen($anno['text']) * 7.2 + 10;
                                                        ?>
                                                        <rect x="<?= $cx - $estW/2 ?>" y="<?= $cy - 12 ?>" width="<?= $estW ?>" height="24" fill="#0f172a" rx="4"></rect>
                                                        <text x="<?= $cx ?>" y="<?= $cy ?>" text-anchor="middle" dominant-baseline="middle" fill="white" font-weight="bold" font-size="12px"><?= htmlspecialchars($anno['text']) ?></text>
                                                    </g>
                                                <?php elseif ($anno['type'] === 'text'): ?>
                                                    <g>
                                                        <?php $estW = strlen($anno['text']) * 10.8 + 10; ?>
                                                        <rect x="<?= $anno['x'] - $estW/2 ?>" y="<?= $anno['y'] - 18 ?>" width="<?= $estW ?>" height="36" fill="transparent" rx="4"></rect>
                                                        <text x="<?= $anno['x'] ?>" y="<?= $anno['y'] ?>" text-anchor="middle" dominant-baseline="middle" fill="#dc2626" font-weight="bold" font-size="18px"><?= htmlspecialchars($anno['text']) ?></text>
                                                    </g>
                                                <?php elseif ($anno['type'] === 'rect'): ?>
                                                    <rect x="<?= $anno['x'] ?>" y="<?= $anno['y'] ?>" width="<?= $anno['w'] ?>" height="<?= $anno['h'] ?>" fill="rgba(59, 130, 246, 0.1)" stroke="#3b82f6" stroke-width="3" stroke-dasharray="10,5"></rect>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    
                                </svg>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div> <!-- End Tab Map -->

        </div> <!-- End PDF Wrapper -->

        <!-- TAB: DOCS -->
        <div x-show="tab === 'docs'" style="display: none;" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4" x-transition:enter-end="opacity-100 translate-y-0">
            <?php if (!empty($documents)): ?>
            <section>
            <div class="bg-slate-900 rounded-3xl p-8 md:p-12 text-white relative overflow-hidden shadow-2xl shadow-indigo-900/20">
                <div class="absolute top-0 right-0 w-64 h-64 bg-indigo-500 rounded-full blur-3xl opacity-20 transform translate-x-1/2 -translate-y-1/2"></div>
                
                <h2 class="text-3xl font-bold mb-8 flex items-center gap-3 relative z-10">
                    <i class="fa-solid fa-folder-open text-indigo-400 <?= $lang === 'he' ? 'ml-3' : '' ?>"></i> <?= t('docs_title') ?>
                </h2>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 relative z-10">
                    <?php foreach($documents as $doc): ?>
                        <a href="<?= htmlspecialchars($doc['file_path']) ?>" target="_blank" class="flex items-start gap-5 bg-slate-800/50 hover:bg-slate-800 border border-slate-700 p-6 rounded-2xl transition-all hover:scale-[1.02] hover:shadow-xl group">
                            <div class="w-14 h-14 shrink-0 rounded-xl bg-indigo-500/20 text-indigo-400 flex items-center justify-center group-hover:bg-indigo-500 group-hover:text-white transition-colors">
                                <i class="fa-solid fa-file-pdf text-2xl"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-3 mb-1">
                                    <h3 class="text-lg font-bold text-slate-100 truncate group-hover:text-white transition-colors">
                                        <?= htmlspecialchars($doc['title'] ?: $doc['file_name']) ?>
                                    </h3>
                                    <?php if($doc['category']): ?>
                                        <span class="px-2.5 py-0.5 rounded-full bg-indigo-500/20 text-indigo-300 text-xs font-semibold whitespace-nowrap">
                                            <?= htmlspecialchars($doc['category']) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <?php if($doc['description']): ?>
                                    <p class="text-sm text-slate-400 mb-2 line-clamp-2"><?= nl2br(htmlspecialchars($doc['description'])) ?></p>
                                <?php endif; ?>
                                <div class="flex items-center gap-2 text-xs font-medium text-slate-500 mt-2">
                                    <i class="fa-solid fa-download group-hover:text-indigo-400 transition-colors"></i>
                                    <span class="group-hover:text-indigo-300 transition-colors"><?= t('download') ?> (<?= htmlspecialchars($doc['file_name']) ?>)</span>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>

        </div> <!-- End Tab Docs -->

    </main>

    <!-- Footer / Contact -->
    <footer id="contact" class="bg-white border-t border-slate-200 mt-20">
        <div class="max-w-7xl mx-auto px-6 py-12 lg:py-16">
            <div class="flex flex-col md:flex-row items-center justify-between gap-8">
                <div>
                    <h3 class="text-2xl font-bold text-slate-900 mb-2"><?= t('questions') ?></h3>
                    <p class="text-slate-600"><?= t('questions_sub') ?></p>
                </div>
                
                <div class="flex items-center gap-6 bg-slate-50 p-6 rounded-2xl border border-slate-100">
                    <div class="w-16 h-16 rounded-full bg-gradient-to-tr from-indigo-600 to-blue-500 flex items-center justify-center text-white text-2xl font-bold shadow-lg shadow-indigo-200 translate-no" translate="no">
                        <?= strtoupper(substr($offer['agent_name'] ?? 'R', 0, 1)) ?>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-indigo-600 tracking-wide uppercase mb-1"><?= t('your_agent') ?></p>
                        <p class="text-xl font-bold text-slate-900 translate-no mb-2" translate="no"><?= htmlspecialchars($offer['agent_name'] ?? 'Echipa Residencia') ?></p>
                        
                        <?php if(!empty($offer['agent_phone']) || !empty($offer['agent_email'])): ?>
                            <div class="flex items-center gap-3 mt-3">
                                <?php if(!empty($offer['agent_phone'])): ?>
                                    <a href="tel:<?= preg_replace('/[^0-9\+]/', '', $offer['agent_phone']) ?>" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg text-sm font-bold transition-colors shadow-sm inline-flex items-center gap-2">
                                        <i class="fa-solid fa-phone"></i> Sună
                                    </a>
                                    <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $offer['agent_phone']) ?>" target="_blank" class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg text-sm font-bold transition-colors shadow-sm inline-flex items-center gap-2">
                                        <i class="fa-brands fa-whatsapp text-lg"></i>
                                    </a>
                                <?php endif; ?>
                                <?php if(!empty($offer['agent_email'])): ?>
                                    <a href="mailto:<?= htmlspecialchars($offer['agent_email']) ?>" class="bg-white hover:bg-gray-50 text-slate-700 border border-slate-200 px-4 py-2 rounded-lg text-sm font-bold transition-colors shadow-sm inline-flex items-center gap-2">
                                        <i class="fa-regular fa-envelope text-lg"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="mt-12 pt-8 border-t border-slate-100 flex flex-col md:flex-row justify-between items-center gap-4 text-sm text-slate-500">
                <p>&copy; <?= date('Y') ?> Residencia CRM. <?= t('rights') ?></p>
                <div class="flex items-center gap-2">
                    <?= t('generated_with') ?> <i class="fa-solid fa-heart text-red-500 <?= $lang === 'he' ? 'mx-1' : '' ?>"></i> pentru <span class="translate-no" translate="no"><?= htmlspecialchars($offer['client_name']) ?></span>
                </div>
            </div>
        </div>
    </footer>

    <script>
        // Adjust SVGs viewbox for responsiveness
        window.addEventListener('load', () => {
            const mapContainers = document.querySelectorAll('.map-svg-container');
            mapContainers.forEach(container => {
                const img = container.querySelector('.map-bg');
                const svg = container.querySelector('svg');
                if(img && svg && img.naturalWidth) {
                    svg.setAttribute('viewBox', `0 0 ${img.naturalWidth} ${img.naturalHeight}`);
                }
            });
        });

        // Simple header scroll effect
        window.addEventListener('scroll', () => {
            const header = document.getElementById('header');
            if (window.scrollY > 20) {
                header.classList.add('shadow-md');
            } else {
                header.classList.remove('shadow-md');
            }
        });

        // Advanced Client-Side PDF Generation and Merging
        async function generateMergedPDF() {
            const btnText = document.getElementById('pdfBtnText');
            const originalText = btnText.innerText;
            btnText.innerText = "<?= t('generating_pdf') ?>";
            document.getElementById('pdfBtn').disabled = true;

            try {
                // 1. Generate Main Offer HTML to PDF Buffer
                const element = document.getElementById('pdf-content-wrapper');
                // Temporarily force display block on all tabs inside wrapper to capture them
                const originalTabOffer = document.querySelector('[x-show="tab === \'offer\'"]').style.display;
                const originalTabMap = document.querySelector('[x-show="tab === \'map\'"]') ? document.querySelector('[x-show="tab === \'map\'"]').style.display : null;
                
                document.querySelector('[x-show="tab === \'offer\'"]').style.display = 'block';
                if(document.querySelector('[x-show="tab === \'map\'"]')) document.querySelector('[x-show="tab === \'map\'"]').style.display = 'block';

                const opt = {
                    margin:       10,
                    filename:     'Oferta.pdf',
                    image:        { type: 'jpeg', quality: 0.98 },
                    html2canvas:  { scale: 2, useCORS: true, logging: false },
                    jsPDF:        { unit: 'mm', format: 'a4', orientation: 'portrait' }
                };

                // Get ArrayBuffer from html2pdf
                const pdfBlob = await html2pdf().set(opt).from(element).output('blob');
                const pdfArrayBuffer = await pdfBlob.arrayBuffer();

                // Restore display
                document.querySelector('[x-show="tab === \'offer\'"]').style.display = originalTabOffer;
                if(document.querySelector('[x-show="tab === \'map\'"]')) document.querySelector('[x-show="tab === \'map\'"]').style.display = originalTabMap;

                // 2. Start PDF Merging using pdf-lib
                const { PDFDocument } = PDFLib;
                const mergedPdf = await PDFDocument.create();

                // Load the generated HTML PDF
                const htmlDoc = await PDFDocument.load(pdfArrayBuffer);
                const htmlPages = await mergedPdf.copyPages(htmlDoc, htmlDoc.getPageIndices());
                htmlPages.forEach(page => mergedPdf.addPage(page));

                // 3. Fetch and Append Attached Documents
                const attachedDocs = [];
                <?php foreach($documents as $doc): ?>
                <?php if(strtolower(pathinfo($doc['file_path'], PATHINFO_EXTENSION)) === 'pdf'): ?>
                    attachedDocs.push("<?= $doc['file_path'] ?>");
                <?php endif; ?>
                <?php endforeach; ?>

                for (const docUrl of attachedDocs) {
                    try {
                        const existingPdfBytes = await fetch(docUrl).then(res => res.arrayBuffer());
                        const externalDoc = await PDFDocument.load(existingPdfBytes, { ignoreEncryption: true });
                        const copiedPages = await mergedPdf.copyPages(externalDoc, externalDoc.getPageIndices());
                        copiedPages.forEach(page => mergedPdf.addPage(page));
                    } catch(e) {
                        console.error('Eroare la lipirea fisierului: ' + docUrl, e);
                    }
                }

                // 4. Download final merged PDF
                const mergedPdfFile = await mergedPdf.save();
                const blob = new Blob([mergedPdfFile], { type: 'application/pdf' });
                const link = document.createElement('a');
                link.href = URL.createObjectURL(blob);
                link.download = 'Oferta_Completa_Residencia.pdf';
                link.click();

            } catch(e) {
                console.error("Eroare generare PDF:", e);
                alert("A apărut o eroare la generarea PDF-ului.");
            } finally {
                btnText.innerText = originalText;
                document.getElementById('pdfBtn').disabled = false;
            }
        }
    </script>
</body>
</html>
