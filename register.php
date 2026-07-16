<?php
require_once __DIR__ . '/db.php';

if (auth_check()) {
    header('Location: dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirmation = $_POST['password_confirmation'] ?? '';

    $_SESSION['old_input'] = $_POST;

    $errors = [];
    if (empty($name)) {
        $errors['name'] = 'Nama wajib diisi.';
    }
    if (empty($username)) {
        $errors['username'] = 'Username wajib diisi.';
    } elseif (strlen($username) < 3) {
        $errors['username'] = 'Username minimal 3 karakter.';
    } else {
        // Check uniqueness
        $exists = db()->has('users', ['username' => $username]);
        if ($exists) {
            $errors['username'] = 'Username sudah terdaftar.';
        }
    }

    if (empty($email)) {
        $errors['email'] = 'Email wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Format email tidak valid.';
    } else {
        $exists = db()->has('users', ['email' => $email]);
        if ($exists) {
            $errors['email'] = 'Email sudah terdaftar.';
        }
    }

    if (empty($password)) {
        $errors['password'] = 'Password wajib diisi.';
    } elseif (strlen($password) < 8) {
        $errors['password'] = 'Password minimal 8 karakter.';
    }

    if ($password !== $password_confirmation) {
        $errors['password_confirmation'] = 'Konfirmasi password tidak cocok.';
    }

    if (empty($errors)) {
        // Create User
        db()->insert('users', [
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'password' => password_hash($password, PASSWORD_BCRYPT),
            'role' => 'user',
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now()
        ]);
        
        $userId = db()->id();

        if ($userId) {
            // Auto-create personal workspace
            db()->insert('workspaces', [
                'user_id' => $userId,
                'name' => 'Personal Workspace',
                'slug' => 'personal-workspace-' . $userId,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            // Login
            $_SESSION['user_id'] = $userId;

            // Audit Log
            audit_log('Role Assignment', "Role 'user' assigned automatically to {$username} on registration.");
            audit_log('User Registered', "User {$username} registered successfully.");

            unset($_SESSION['old_input']);
            unset($_SESSION['errors']);
            $_SESSION['success'] = 'Akun berhasil dibuat. Mengarahkan ke dashboard...';
            header('Location: dashboard.php');
            exit;
        } else {
            $errors['name'] = 'Terjadi kesalahan sistem. Silakan coba lagi.';
        }
    }

    $_SESSION['errors'] = $errors;
    header('Location: register.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar - Linku</title>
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
        <div class="flex flex-col items-center mb-6">
            <a href="index.php" class="flex items-center gap-2 mb-4">
                <img src="assets/icons/linku-icon.png" alt="Logo" class="w-8 h-8 rounded-lg object-contain">
                <span class="text-xl font-extrabold text-heading tracking-tight font-outfit">Linku</span>
            </a>
            <h2 class="text-lg font-bold text-heading">Daftar Akun Baru</h2>
            <p class="text-xs text-body">Mulai kelola tautan Anda dalam satu workspace premium</p>
        </div>

        <form action="register.php" method="POST" class="space-y-4">
            <div>
                <label class="block text-xs font-semibold text-body mb-1">Nama Lengkap</label>
                <div class="relative">
                    <i data-lucide="user" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-body/50"></i>
                    <input type="text" name="name" value="<?= old('name') ?>" required placeholder="Masukkan nama lengkap..." 
                           class="w-full h-10 pl-10 pr-4 border border-border rounded-xl text-sm focus:outline-none focus:border-google-blue bg-white">
                </div>
                <?php if (errors('name')): ?>
                    <p class="text-google-red text-[11px] mt-1 font-semibold"><?= errors('name') ?></p>
                <?php endif; ?>
            </div>

            <div>
                <label class="block text-xs font-semibold text-body mb-1">Username</label>
                <div class="relative">
                    <i data-lucide="user-check" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-body/50"></i>
                    <input type="text" name="username" value="<?= old('username') ?>" required placeholder="Masukkan username unik..." 
                           class="w-full h-10 pl-10 pr-4 border border-border rounded-xl text-sm focus:outline-none focus:border-google-blue bg-white">
                </div>
                <?php if (errors('username')): ?>
                    <p class="text-google-red text-[11px] mt-1 font-semibold"><?= errors('username') ?></p>
                <?php endif; ?>
            </div>

            <div>
                <label class="block text-xs font-semibold text-body mb-1">Email</label>
                <div class="relative">
                    <i data-lucide="mail" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-body/50"></i>
                    <input type="email" name="email" value="<?= old('email') ?>" required placeholder="Masukkan email..." 
                           class="w-full h-10 pl-10 pr-4 border border-border rounded-xl text-sm focus:outline-none focus:border-google-blue bg-white">
                </div>
                <?php if (errors('email')): ?>
                    <p class="text-google-red text-[11px] mt-1 font-semibold"><?= errors('email') ?></p>
                <?php endif; ?>
            </div>

            <div>
                <label class="block text-xs font-semibold text-body mb-1">Password</label>
                <div class="relative">
                    <i data-lucide="lock" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-body/50"></i>
                    <input type="password" name="password" required placeholder="Minimal 8 karakter..." 
                           class="w-full h-10 pl-10 pr-4 border border-border rounded-xl text-sm focus:outline-none focus:border-google-blue bg-white">
                </div>
                <?php if (errors('password')): ?>
                    <p class="text-google-red text-[11px] mt-1 font-semibold"><?= errors('password') ?></p>
                <?php endif; ?>
            </div>

            <div>
                <label class="block text-xs font-semibold text-body mb-1">Konfirmasi Password</label>
                <div class="relative">
                    <i data-lucide="shield-check" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-body/50"></i>
                    <input type="password" name="password_confirmation" required placeholder="Ketik ulang password..." 
                           class="w-full h-10 pl-10 pr-4 border border-border rounded-xl text-sm focus:outline-none focus:border-google-blue bg-white">
                </div>
                <?php if (errors('password_confirmation')): ?>
                    <p class="text-google-red text-[11px] mt-1 font-semibold"><?= errors('password_confirmation') ?></p>
                <?php endif; ?>
            </div>

            <button type="submit" class="w-full h-11 bg-google-blue text-white rounded-xl font-bold hover:bg-google-blue/90 transition-all text-sm mt-6">
                Daftar
            </button>
        </form>

        <div class="text-center mt-6 text-xs text-body">
            Sudah punya akun? <a href="login.php" class="text-google-blue font-semibold hover:underline">Masuk</a>
        </div>
    </div>

    <!-- Clear session flash data -->
    <?php clear_flash(); ?>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>
