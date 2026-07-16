<?php
require_once __DIR__ . '/db.php';

if (auth_check()) {
    header('Location: dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    $_SESSION['old_input'] = $_POST;

    $errors = [];
    if (empty($login)) {
        $errors['login'] = 'Email atau username wajib diisi.';
    }
    if (empty($password)) {
        $errors['password'] = 'Password wajib diisi.';
    }

    if (empty($errors)) {
        // Find user by email or username
        $user = db()->get('users', '*', [
            'OR' => [
                'email' => $login,
                'username' => $login
            ]
        ]);

        if ($user && password_verify($password, $user['password'])) {
            if (!$user['is_active']) {
                $errors['login'] = 'Akun Anda dinonaktifkan. Silakan hubungi admin.';
            } else {
                auth_login($user);
                
                // Audit log
                audit_log('User Login', "User {$user['username']} logged in successfully via PHP Native.");

                unset($_SESSION['old_input']);
                unset($_SESSION['errors']);
                header('Location: dashboard.php');
                exit;
            }
        } else {
            $errors['login'] = 'Kredensial login tidak cocok dengan data kami.';
        }
    }

    $_SESSION['errors'] = $errors;
    header('Location: login.php');
    exit;
}

$errorMsg = flash_error();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - Linku</title>
    <link rel="icon" type="image/x-icon" href="favicon.ico">
    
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
<body class="bg-soft-bg text-heading font-sans min-h-screen flex flex-col justify-center items-center p-6 antialiased">

    <!-- Card -->
    <div class="bg-white border border-border rounded-2xl w-full max-w-md p-8 shadow-sm">
        <!-- Logo -->
        <div class="flex flex-col items-center mb-8">
            <a href="index.php" class="flex items-center gap-2 mb-4">
                <img src="assets/icons/linku-icon.png" alt="Logo" class="w-8 h-8 rounded-lg object-contain">
                <span class="text-xl font-extrabold text-heading tracking-tight font-outfit">Linku</span>
            </a>
            <h2 class="text-lg font-bold text-heading">Selamat datang kembali</h2>
            <p class="text-xs text-body">Masukkan kredensial Anda untuk masuk ke workspace</p>
        </div>

        <?php if ($errorMsg): ?>
            <div class="mb-4 p-3 bg-google-red/10 border border-google-red/20 rounded-xl text-xs text-google-red">
                <?= htmlspecialchars($errorMsg) ?>
            </div>
        <?php endif; ?>

        <?php if (errors('login')): ?>
            <div class="mb-4 p-3 bg-google-red/10 border border-google-red/20 rounded-xl text-xs text-google-red">
                <?= htmlspecialchars(errors('login')) ?>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST" class="space-y-4">
            <div>
                <label class="block text-xs font-semibold text-body mb-1">Email atau Username</label>
                <div class="relative">
                    <i data-lucide="mail" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-body/50"></i>
                    <input type="text" name="login" value="<?= old('login') ?>" required placeholder="user@example.com atau username" 
                           class="w-full h-11 pl-10 pr-4 border border-border rounded-xl text-sm focus:outline-none focus:border-google-blue bg-white">
                </div>
            </div>

            <div>
                <div class="flex justify-between items-center mb-1">
                    <label class="block text-xs font-semibold text-body">Password</label>
                    <a href="#" class="text-xs font-semibold text-google-blue hover:underline">Lupa Password?</a>
                </div>
                <div class="relative">
                    <i data-lucide="lock" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-body/50"></i>
                    <input type="password" name="password" required placeholder="Masukkan password..." 
                           class="w-full h-11 pl-10 pr-4 border border-border rounded-xl text-sm focus:outline-none focus:border-google-blue bg-white">
                </div>
            </div>

            <button type="submit" class="w-full h-11 bg-google-blue text-white rounded-xl font-bold hover:bg-google-blue/90 transition-all text-sm mt-6">
                Masuk
            </button>
        </form>

        <div class="text-center mt-6 text-xs text-body">
            Belum punya akun? <a href="register.php" class="text-google-blue font-semibold hover:underline">Daftar sekarang</a>
        </div>
    </div>

    <!-- Clear session flash data -->
    <?php clear_flash(); ?>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>
