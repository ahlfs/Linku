<?php
require_once __DIR__ . '/db.php';

// Redirect to dashboard if already logged in
if (auth_check()) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Linku - Kelola Semua Tautan Pentingmu Dalam Satu Tempat</title>
    <link rel="icon" type="image/x-icon" href="favicon.ico">
    <meta name="description" content="Simpan referensi kuliah, dokumentasi coding, artikel riset, video pembelajaran, dan inspirasi desain dalam workspace yang terorganisir.">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind Play CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'google-blue': '#1A73E8',
                        'google-green': '#34A853',
                        'google-yellow': '#FBBC05',
                        'google-red': '#EA4335',
                        'soft-bg': '#F8F9FA',
                        'border': '#DADCE0',
                        'body': '#5F6368',
                        'heading': '#202124'
                    },
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                        outfit: ['Outfit', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        .font-sans { font-family: 'Plus Jakarta Sans', sans-serif; }
        .font-outfit { font-family: 'Outfit', sans-serif; }
    </style>
</head>
<body class="bg-soft-bg text-heading font-sans min-h-screen flex flex-col justify-between antialiased">

    <!-- Top Navbar -->
    <header class="h-16 bg-white border-b border-border sticky top-0 z-30 flex items-center justify-between px-6 lg:px-12">
        <a href="index.php" class="flex items-center gap-2.5">
            <img src="assets/icons/linku-icon.png" alt="Logo" class="w-8 h-8 rounded-lg object-contain">
            <span class="text-lg font-extrabold text-heading tracking-tight font-outfit">Linku</span>
        </a>
        <div class="flex items-center gap-3">
            <a href="login.php" class="px-4 py-2 text-sm font-semibold text-heading hover:bg-soft-bg rounded-xl transition-all">Masuk</a>
            <a href="register.php" class="px-4 py-2 text-sm font-semibold text-white bg-google-blue hover:bg-google-blue/90 rounded-xl transition-all">Daftar Sekarang</a>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1 flex flex-col items-center justify-center text-center px-6 py-12 max-w-4xl mx-auto">
        <!-- Badge -->
        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-google-blue/10 text-google-blue text-xs font-bold mb-6">
            <i data-lucide="zap" class="w-3.5 h-3.5 fill-google-blue"></i>
            Bookmark Manager Cerdas & Premium
        </div>
        
        <!-- Hero Title -->
        <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold font-outfit text-heading tracking-tight leading-tight mb-6">
            Kelola Semua Tautan Pentingmu Dalam <span class="bg-gradient-to-r from-google-blue to-google-green bg-clip-text text-transparent">Satu Tempat</span>
        </h1>
        
        <!-- Description -->
        <p class="text-base sm:text-lg text-body mb-8 max-w-2xl">
            Simpan referensi kuliah, dokumentasi coding, artikel riset, video pembelajaran, dan inspirasi desain dalam workspace yang terorganisir, aman, dan didukung analisis AI.
        </p>

        <!-- CTA Buttons -->
        <div class="flex flex-col sm:flex-row gap-4 mb-16">
            <a href="register.php" class="px-8 py-3.5 text-base font-bold text-white bg-google-blue hover:bg-google-blue/95 rounded-xl transition-all shadow-md flex items-center justify-center gap-2">
                Mulai Gratis
                <i data-lucide="arrow-right" class="w-5 h-5"></i>
            </a>
            <a href="login.php" class="px-8 py-3.5 text-base font-bold text-heading bg-white border border-border hover:bg-soft-bg rounded-xl transition-all flex items-center justify-center gap-2">
                Sudah punya akun? Masuk
            </a>
        </div>

        <!-- Features Grid -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 w-full max-w-3xl">
            <!-- Feature 1 -->
            <div class="bg-white border border-border p-6 rounded-2xl text-left shadow-sm hover:shadow-md transition-shadow">
                <div class="w-10 h-10 rounded-xl bg-google-blue/10 flex items-center justify-center mb-4">
                    <i data-lucide="folder" class="w-5 h-5 text-google-blue"></i>
                </div>
                <h3 class="text-sm font-bold text-heading font-outfit mb-2">Workspace & Folder</h3>
                <p class="text-xs text-body">Atur tautan dalam workspace terstruktur dan folder berwarna kustom agar mudah ditemukan.</p>
            </div>
            
            <!-- Feature 2 -->
            <div class="bg-white border border-border p-6 rounded-2xl text-left shadow-sm hover:shadow-md transition-shadow">
                <div class="w-10 h-10 rounded-xl bg-google-green/10 flex items-center justify-center mb-4">
                    <i data-lucide="globe" class="w-5 h-5 text-google-green"></i>
                </div>
                <h3 class="text-sm font-bold text-heading font-outfit mb-2">Metadata Otomatis</h3>
                <p class="text-xs text-body">Mendapatkan judul halaman dan favicon website tujuan secara langsung ketika Anda menambahkan tautan baru.</p>
            </div>
            
            <!-- Feature 3 -->
            <div class="bg-white border border-border p-6 rounded-2xl text-left shadow-sm hover:shadow-md transition-shadow">
                <div class="w-10 h-10 rounded-xl bg-google-yellow/10 flex items-center justify-center mb-4">
                    <i data-lucide="tags" class="w-5 h-5 text-google-yellow"></i>
                </div>
                <h3 class="text-sm font-bold text-heading font-outfit mb-2">Pemberian Tag & Pencarian</h3>
                <p class="text-xs text-body">Tandai tautan dengan tag kustom, cari instan, serta fitur favorit dan pengarsipan terintegrasi.</p>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="h-16 border-t border-border bg-white flex items-center justify-between px-6 lg:px-12 text-xs text-body shrink-0">
        <div>&copy; <?= date('Y') ?> Linku. All rights reserved.</div>
        <div class="flex gap-4">
            <a href="#" class="hover:text-heading transition-colors">Privasi</a>
            <a href="#" class="hover:text-heading transition-colors">Ketentuan</a>
        </div>
    </footer>

    <!-- Init Lucide Icons -->
    <script>
        lucide.createIcons();
    </script>
</body>
</html>
