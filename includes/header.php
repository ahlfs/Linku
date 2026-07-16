<?php
require_once __DIR__ . '/../db.php';
$user = auth_user();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title ?? 'Linku') ?></title>
    <link rel="icon" type="image/x-icon" href="favicon.ico">
    
    <!-- SEO Meta Tags -->
    <meta name="description" content="Simpan referensi kuliah, dokumentasi coding, artikel riset, video pembelajaran, dan inspirasi desain dalam workspace yang terorganisir.">
    <meta name="keywords" content="bookmark manager, link manager, smart bookmark, workspace, visual links, linku">
    <meta name="author" content="Linku">

    <!-- Fonts: Bunny Fonts / Google Fonts (Instrument Sans & Plus Jakarta Sans) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS Play CDN -->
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

    <!-- SweetAlert2 CDN -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <!-- Lucide Icons CDN -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        .font-sans { font-family: 'Plus Jakarta Sans', sans-serif; }
        .font-outfit { font-family: 'Outfit', sans-serif; }
    </style>

    <script>
        // Define global responsive Toast instance
        window.SwalToast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer)
                toast.addEventListener('mouseleave', Swal.resumeTimer)
            }
        });

        // Define global Confirm configuration
        window.SwalConfirm = Swal.mixin({
            customClass: {
                popup: 'swal2-popup',
                title: 'swal2-title',
                htmlContainer: 'swal2-html-container',
                actions: 'swal2-actions',
                confirmButton: 'swal2-confirm',
                cancelButton: 'swal2-cancel'
            }
        });

        // Global form submission interceptor for data-confirm attributes
        document.addEventListener('submit', function(e) {
            const form = e.target;
            const confirmMsg = form.getAttribute('data-confirm');
            const deleteMsg = form.getAttribute('data-confirm-delete');

            if (confirmMsg || deleteMsg) {
                e.preventDefault();
                
                const isDelete = !!deleteMsg;
                const messageText = confirmMsg || deleteMsg;
                
                window.SwalConfirm.fire({
                    title: isDelete ? 'Konfirmasi Hapus' : 'Konfirmasi Aksi',
                    text: messageText,
                    icon: isDelete ? 'warning' : 'question',
                    showCancelButton: true,
                    confirmButtonText: isDelete ? 'Ya, Hapus!' : 'Ya, Lanjutkan',
                    cancelButtonText: 'Batalkan',
                    confirmButtonColor: isDelete ? '#EA4335' : '#1A73E8',
                    cancelButtonColor: '#E2E8F0',
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.removeAttribute('data-confirm');
                        form.removeAttribute('data-confirm-delete');
                        form.submit();
                    }
                });
            }
        });
    </script>
</head>
<body class="bg-white text-heading antialiased font-sans overflow-x-hidden">
<div class="flex min-h-screen bg-soft-bg">
