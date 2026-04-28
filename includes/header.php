<?php
// includes/header.php
require_once 'config/database.php';
requireLogin();

$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Residencia CRM</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Alpine.js for lightweight interactions -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-gray-50 text-gray-800 flex min-h-screen" x-data="{ sidebarOpen: false }">

    <!-- Mobile sidebar backdrop -->
    <div x-show="sidebarOpen" x-transition.opacity class="fixed inset-0 z-20 bg-gray-900 bg-opacity-50 lg:hidden" @click="sidebarOpen = false" x-cloak></div>

    <!-- Sidebar -->
    <div :class="{'translate-x-0 shadow-2xl': sidebarOpen, '-translate-x-full': !sidebarOpen}" class="fixed inset-y-0 left-0 z-30 w-64 bg-gradient-to-b from-slate-900 to-slate-950 text-white transition-transform duration-300 transform lg:translate-x-0 lg:static lg:inset-0 flex flex-col border-r border-slate-800 shrink-0">
        <div class="flex items-center justify-center h-20 border-b border-slate-800">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-blue-600 rounded-lg flex items-center justify-center shadow-lg">
                    <i class="fa-solid fa-building text-xl"></i>
                </div>
                <span class="text-xl font-bold tracking-tight">Residencia</span>
            </div>
        </div>

        <nav class="flex-1 px-4 py-6 space-y-1 overflow-y-auto">
            <a href="index.php" class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 <?= $currentPage === 'index.php' ? 'bg-blue-600 text-white shadow-lg shadow-blue-900/20' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white' ?>">
                <i class="fa-solid fa-chart-pie w-5 text-lg"></i> 
                <span class="font-medium">Dashboard</span>
            </a>
            <a href="lands.php" class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 <?= in_array($currentPage, ['lands.php', 'land_edit.php']) ? 'bg-blue-600 text-white shadow-lg shadow-blue-900/20' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white' ?>">
                <i class="fa-solid fa-map-location-dot w-5 text-lg"></i>
                <span class="font-medium">Terenuri</span>
            </a>
            <a href="clients.php" class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 <?= in_array($currentPage, ['clients.php', 'client_edit.php']) ? 'bg-blue-600 text-white shadow-lg shadow-blue-900/20' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white' ?>">
                <i class="fa-solid fa-users w-5 text-lg"></i>
                <span class="font-medium">Clienți</span>
            </a>
            <a href="offers.php" class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 <?= in_array($currentPage, ['offers.php', 'offer_create.php', 'offer_notes.php']) ? 'bg-blue-600 text-white shadow-lg shadow-blue-900/20' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white' ?>">
                <i class="fa-solid fa-file-contract w-5 text-lg"></i>
                <span class="font-medium">Oferte Trimise</span>
            </a>
            
            <a href="profile.php" class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 <?= $currentPage === 'profile.php' ? 'bg-blue-600 text-white shadow-lg shadow-blue-900/20' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white' ?>">
                <i class="fa-solid fa-user-gear w-5 text-lg"></i>
                <span class="font-medium">Profilul Meu</span>
            </a>
            
            <?php if ($_SESSION['user_role'] === 'admin'): ?>
            <div class="pt-6 mt-6 border-t border-slate-800">
                <p class="px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Administrare</p>
                <a href="users.php" class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 <?= $currentPage === 'users.php' ? 'bg-blue-600 text-white shadow-lg shadow-blue-900/20' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white' ?>">
                    <i class="fa-solid fa-user-shield w-5 text-lg"></i> 
                    <span class="font-medium">Utilizatori</span>
                </a>
                <a href="settings.php" class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 <?= $currentPage === 'settings.php' ? 'bg-blue-600 text-white shadow-lg shadow-blue-900/20' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white' ?>">
                    <i class="fa-solid fa-gear w-5 text-lg"></i> 
                    <span class="font-medium">Setări Platformă</span>
                </a>
                <a href="updater.php" class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 <?= $currentPage === 'updater.php' ? 'bg-blue-600 text-white shadow-lg shadow-blue-900/20' : 'text-slate-400 hover:bg-slate-800/50 hover:text-white' ?>">
                    <i class="fa-solid fa-cloud-arrow-down w-5 text-lg"></i> 
                    <span class="font-medium">Update Sistem</span>
                </a>
            </div>
            <?php endif; ?>
        </nav>
    </div>

    <!-- Main Content wrapper -->
    <div class="flex-1 flex flex-col min-h-screen transition-all duration-300 relative">
        <!-- Top header -->
        <header class="flex items-center justify-between px-6 py-4 bg-white border-b border-gray-200">
            <div class="flex items-center">
                <button @click="sidebarOpen = true" class="text-gray-500 focus:outline-none lg:hidden mr-4">
                    <i class="fa-solid fa-bars text-xl"></i>
                </button>
                <h2 class="text-xl font-semibold text-gray-800 hidden sm:block">
                    <?php 
                        $titles = [
                            'index.php' => 'Dashboard',
                            'lands.php' => 'Management Terenuri',
                            'land_edit.php' => 'Detalii Teren',
                            'clients.php' => 'Clienți',
                            'offers.php' => 'Oferte Trimise',
                            'offer_create.php' => 'Generator Oferte',
                            'offer_notes.php' => 'Notițe Ofertă',
                            'profile.php' => 'Profilul Meu',
                            'updater.php' => 'Actualizare Sistem'
                        ];
                        echo $titles[$currentPage] ?? 'Residencia CRM';
                    ?>
                </h2>
            </div>
            
            <div class="flex items-center gap-4">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center font-bold">
                        <?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?>
                    </div>
                    <span class="text-sm font-medium text-gray-700 hidden md:block"><?= htmlspecialchars($_SESSION['user_name']) ?></span>
                </div>
                <a href="logout.php" class="text-gray-500 hover:text-red-600 transition-colors" title="Deconectare">
                    <i class="fa-solid fa-right-from-bracket"></i>
                </a>
            </div>
        </header>

        <!-- Main content area -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
