<?php
$activePage = $activePage ?? 'dashboard';
?>
<!-- MOBILE OVERLAY -->
<div id="sidebar-overlay" class="fixed inset-0 bg-black/30 z-40 lg:hidden hidden" onclick="toggleSidebar()"></div>

<!-- SIDEBAR -->
<aside id="sidebar" class="fixed lg:sticky top-0 left-0 z-50 w-[280px] h-screen bg-white border-r border-border flex flex-col transition-transform duration-300 ease-out -translate-x-full lg:translate-x-0 shrink-0">

    <!-- Logo -->
    <div class="h-16 flex items-center justify-between px-6 border-b border-border shrink-0">
        <a href="dashboard.php" class="flex items-center gap-2.5">
            <img src="assets/icons/linku-icon.png" alt="Logo" class="w-8 h-8 rounded-lg object-contain">
            <span class="text-lg font-extrabold text-heading tracking-tight font-outfit">Linku</span>
        </a>
        <button onclick="toggleSidebar()" class="lg:hidden p-1.5 rounded-lg hover:bg-soft-bg text-body">
            <i data-lucide="x" class="w-5 h-5"></i>
        </button>
    </div>

    <!-- Navigation -->
    <nav class="flex-1 overflow-y-auto py-4 px-3">
        <!-- Tambah Baru Dropdown -->
        <div class="mb-4 px-1 relative" id="new-item-dropdown">
            <button onclick="toggleNewItemDropdown()"
                    class="w-full h-[44px] bg-white border border-border rounded-xl px-4 flex items-center gap-3 hover:bg-soft-bg hover:shadow-sm transition-all duration-200 cursor-pointer group">
                <div class="w-7 h-7 rounded-lg bg-google-blue/10 flex items-center justify-center group-hover:bg-google-blue/20 transition-colors">
                    <i data-lucide="plus" class="w-4 h-4 text-google-blue"></i>
                </div>
                <span class="text-sm font-semibold text-heading">Tambah Baru</span>
            </button>
            
            <div id="new-item-menu" class="absolute left-1 right-1 mt-1 bg-white border border-border rounded-xl shadow-lg py-1 z-55 hidden">
                <button onclick="openCreateFolderModal()" class="w-full px-4 py-2.5 text-sm text-heading hover:bg-soft-bg flex items-center gap-3 transition-colors cursor-pointer text-left">
                    <i data-lucide="folder-plus" class="w-4 h-4 text-body"></i>
                    Folder Baru
                </button>
                <button onclick="openCreateLinkModal()" class="w-full px-4 py-2.5 text-sm text-heading hover:bg-soft-bg flex items-center gap-3 transition-colors cursor-pointer text-left">
                    <i data-lucide="link" class="w-4 h-4 text-body"></i>
                    Tambah Link
                </button>
            </div>
        </div>

        <!-- Nav Items -->
        <div class="space-y-0.5">
            <a href="dashboard.php"
               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors <?= $activePage === 'dashboard' ? 'bg-google-blue/10 text-google-blue' : 'text-body hover:bg-soft-bg' ?>">
                <i data-lucide="home" class="w-5 h-5"></i>
                Beranda
            </a>
            <a href="recent.php"
               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors <?= $activePage === 'recent' ? 'bg-google-blue/10 text-google-blue' : 'text-body hover:bg-soft-bg' ?>">
                <i data-lucide="clock" class="w-5 h-5"></i>
                Terbaru
            </a>
            <a href="favorites.php"
               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors <?= $activePage === 'favorites' ? 'bg-google-blue/10 text-google-blue' : 'text-body hover:bg-soft-bg' ?>">
                <i data-lucide="star" class="w-5 h-5"></i>
                Favorit
            </a>

            <div class="h-px bg-border my-3"></div>

            <a href="archive.php"
               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors <?= $activePage === 'archive' ? 'bg-google-blue/10 text-google-blue' : 'text-body hover:bg-soft-bg' ?>">
                <i data-lucide="archive" class="w-5 h-5"></i>
                Arsip
            </a>
            <a href="trash.php"
               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors <?= $activePage === 'trash' ? 'bg-google-blue/10 text-google-blue' : 'text-body hover:bg-soft-bg' ?>">
                <i data-lucide="trash-2" class="w-5 h-5"></i>
                Sampah
            </a>
        </div>
    </nav>

    <!-- User Info -->
    <div class="p-4 border-t border-border shrink-0">
        <div class="flex items-center gap-3 px-2">
            <div class="w-9 h-9 rounded-full bg-google-blue/10 flex items-center justify-center shrink-0 overflow-hidden">
                <?php if (!empty($user['avatar'])): ?>
                    <img src="<?= htmlspecialchars($user['avatar']) ?>" alt="<?= htmlspecialchars($user['name']) ?>" class="w-9 h-9 rounded-full object-cover">
                <?php else: ?>
                    <span class="text-sm font-bold text-google-blue"><?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?></span>
                <?php endif; ?>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold text-heading truncate"><?= htmlspecialchars($user['name'] ?? 'User') ?></p>
                <p class="text-xs text-body truncate"><?= htmlspecialchars($user['email'] ?? '') ?></p>
            </div>
            <form method="POST" action="logout.php" class="m-0">
                <button type="submit" class="p-1.5 rounded-lg hover:bg-soft-bg text-body hover:text-google-red transition-colors cursor-pointer" title="Logout" aria-label="Logout">
                    <i data-lucide="log-out" class="w-4 h-4"></i>
                </button>
            </form>
        </div>
    </div>
</aside>

<div class="flex-1 min-w-0 flex flex-col min-h-screen">
    <!-- TOP NAVBAR -->
    <header class="h-16 bg-white border-b border-border sticky top-0 z-30 flex items-center gap-4 px-4 lg:px-8 shrink-0">
        <!-- Mobile Menu Button -->
        <button onclick="toggleSidebar()" class="lg:hidden p-2 rounded-xl hover:bg-soft-bg text-body cursor-pointer" aria-label="Open menu">
            <i data-lucide="menu" class="w-5 h-5"></i>
        </button>

        <!-- Mobile Logo -->
        <a href="dashboard.php" class="lg:hidden flex items-center gap-2">
            <img src="assets/icons/linku-icon.png" alt="Logo" class="w-7 h-7 rounded-lg object-contain">
            <span class="text-base font-extrabold text-heading font-outfit">Linku</span>
        </a>

        <!-- Search Bar -->
        <div class="flex-1 max-w-xl hidden sm:block">
            <form action="search.php" method="GET" class="m-0">
                <div class="relative">
                    <i data-lucide="search" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-body/50 pointer-events-none"></i>
                    <input type="text" name="q" value="<?= htmlspecialchars($_GET['q'] ?? '') ?>" placeholder="Cari folder, link, atau tag..." 
                           class="w-full h-[44px] pl-10 pr-4 bg-soft-bg border border-transparent rounded-xl text-sm text-body placeholder-body/50 focus:bg-white focus:border-border transition-all duration-200 outline-none">
                </div>
            </form>
        </div>

        <div class="flex-1 sm:hidden"></div>

        <!-- Right Actions -->
        <div class="flex items-center gap-1">
            <a href="search.php" class="sm:hidden p-2.5 rounded-xl hover:bg-soft-bg text-body transition-colors cursor-pointer" aria-label="Cari">
                <i data-lucide="search" class="w-5 h-5"></i>
            </a>
            <!-- Simple user badge -->
            <div class="flex items-center gap-2 px-3 py-1.5 rounded-full bg-soft-bg text-xs font-semibold text-heading select-none">
                <div class="w-2 h-2 rounded-full bg-google-green animate-pulse"></div>
                Online
            </div>
        </div>
    </header>

    <main class="flex-1 p-4 lg:p-8">
