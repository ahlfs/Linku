<?php
require_once __DIR__ . '/db.php';

if (!auth_check()) {
    header('Location: login.php');
    exit;
}

$title = 'Sampah - Linku';
$activePage = 'trash';

$workspace = db()->get('workspaces', '*', ['user_id' => auth_id(), 'deleted_at' => null]);
if (!$workspace) {
    header('Location: dashboard.php');
    exit;
}

// Fetch soft-deleted folders
$folders = db()->select('folders', '*', [
    'workspace_id' => $workspace['id'],
    'deleted_at[!]' => null
]);

// Fetch soft-deleted links
$links = db()->select('links', '*', [
    'workspace_id' => $workspace['id'],
    'user_id' => auth_id(),
    'deleted_at[!]' => null
]);

$folderColorMap = [
    'blue' => 'bg-google-blue/10 text-google-blue',
    'green' => 'bg-google-green/10 text-google-green',
    'yellow' => 'bg-google-yellow/10 text-google-yellow',
    'red' => 'bg-google-red/10 text-google-red',
    'orange' => 'bg-orange-500/10 text-orange-500',
    'purple' => 'bg-purple-500/10 text-purple-500',
    'pink' => 'bg-pink-500/10 text-pink-500',
    'gray' => 'bg-gray-400/10 text-gray-400',
];

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<div class="mb-6">
    <h2 class="text-xl font-extrabold text-heading font-outfit">Tempat Sampah</h2>
    <p class="text-xs text-body">Folder atau tautan yang dihapus. Item di sini dapat dipulihkan atau dihapus permanen.</p>
</div>

<!-- ============================================================ -->
<!-- DELETED FOLDERS -->
<!-- ============================================================ -->
<?php if (!empty($folders)): ?>
<div class="mb-8">
    <h3 class="text-xs font-bold text-body uppercase tracking-wider mb-4">Folder Terhapus</h3>
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
        <?php foreach ($folders as $f): 
            $colorClass = $folderColorMap[$f['color']] ?? 'bg-google-blue/10 text-google-blue';
            $icon = $f['icon'] ?? 'folder';
        ?>
            <div class="bg-white border border-border rounded-2xl p-4 flex flex-col justify-between h-[116px] transition-all relative">
                <div class="flex justify-between items-start">
                    <div class="w-9 h-9 rounded-xl <?= $colorClass ?> flex items-center justify-center">
                        <i data-lucide="<?= htmlspecialchars($icon) ?>" class="w-5 h-5"></i>
                    </div>
                    
                    <!-- Context Menu trigger -->
                    <div class="relative" id="folder-menu-container-<?= $f['id'] ?>">
                        <button onclick="toggleFolderMenu(<?= $f['id'] ?>, event)" class="p-1 hover:bg-soft-bg rounded-lg text-body/75 cursor-pointer">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                        <div id="folder-menu-<?= $f['id'] ?>" class="absolute right-0 mt-1 w-36 bg-white border border-border rounded-xl shadow-lg py-1 z-20 hidden">
                            <form action="api.php?action=restore_folder" method="POST" class="m-0">
                                <input type="hidden" name="id" value="<?= $f['id'] ?>">
                                <button type="submit" class="w-full px-3 py-1.5 text-xs text-heading hover:bg-soft-bg text-left flex items-center gap-2">
                                    <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i> Pulihkan
                                </button>
                            </form>
                            <form action="api.php?action=force_delete_folder" method="POST" class="m-0" data-confirm-delete="Hapus folder '<?= htmlspecialchars($f['name']) ?>' secara permanen? Aksi ini TIDAK DAPAT dibatalkan.">
                                <input type="hidden" name="id" value="<?= $f['id'] ?>">
                                <button type="submit" class="w-full px-3 py-1.5 text-xs text-google-red hover:bg-google-red/5 text-left flex items-center gap-2">
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Hapus Permanen
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <div>
                    <h4 class="text-xs font-bold text-heading truncate font-outfit mt-2"><?= htmlspecialchars($f['name']) ?></h4>
                    <span class="text-[10px] text-body/70">Terhapus: <?= date('d M H:i', strtotime($f['deleted_at'])) ?></span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- ============================================================ -->
<!-- DELETED LINKS -->
<!-- ============================================================ -->
<div class="mb-6">
    <h3 class="text-xs font-bold text-body uppercase tracking-wider mb-4">Tautan Terhapus</h3>

    <?php if (empty($links) && empty($folders)): ?>
        <div class="bg-white border border-border rounded-2xl p-12 text-center flex flex-col items-center justify-center max-w-md mx-auto">
            <div class="w-16 h-16 rounded-full bg-google-green/10 text-google-green flex items-center justify-center mb-4">
                <i data-lucide="trash" class="w-8 h-8"></i>
            </div>
            <h4 class="text-sm font-bold text-heading font-outfit">Tempat sampah kosong</h4>
            <p class="text-xs text-body mt-1 font-medium">Bagus! Tidak ada folder atau tautan terhapus.</p>
        </div>
    <?php elseif (!empty($links)): ?>
        <div class="bg-white border border-border rounded-2xl overflow-hidden shadow-sm">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-soft-bg text-body border-b border-border font-bold">
                        <th class="p-3">Judul Tautan</th>
                        <th class="p-3 hidden md:table-cell">Domain</th>
                        <th class="p-3">Tanggal Dihapus</th>
                        <th class="p-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border/50">
                    <?php foreach ($links as $link): ?>
                        <tr class="hover:bg-soft-bg/40">
                            <td class="p-3 flex items-center gap-3">
                                <img src="<?= htmlspecialchars($link['favicon']) ?>" class="w-4 h-4 shrink-0 rounded-sm">
                                <div class="min-w-0">
                                    <span class="font-bold text-heading line-clamp-1"><?= htmlspecialchars($link['title']) ?></span>
                                    <span class="text-[10px] text-body md:hidden truncate block mt-0.5"><?= htmlspecialchars($link['domain']) ?></span>
                                </div>
                            </td>
                            <td class="p-3 hidden md:table-cell text-body font-semibold"><?= htmlspecialchars($link['domain']) ?></td>
                            <td class="p-3 text-body"><?= date('d M Y H:i', strtotime($link['deleted_at'])) ?></td>
                            <td class="p-3 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <!-- Restore Form -->
                                    <form action="api.php?action=restore_link" method="POST" class="m-0 inline-block">
                                        <input type="hidden" name="id" value="<?= $link['id'] ?>">
                                        <button type="submit" class="p-1.5 hover:bg-soft-bg rounded-lg text-body cursor-pointer" title="Pulihkan">
                                            <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                                        </button>
                                    </form>
                                    <!-- Force Delete Form -->
                                    <form action="api.php?action=force_delete_link" method="POST" class="m-0 inline-block" data-confirm-delete="Hapus tautan '<?= htmlspecialchars($link['title']) ?>' secara permanen? Aksi ini tidak dapat dibatalkan!">
                                        <input type="hidden" name="id" value="<?= $link['id'] ?>">
                                        <button type="submit" class="p-1.5 hover:bg-google-red/10 hover:text-google-red rounded-lg text-body cursor-pointer" title="Hapus Permanen">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script>
    let activeFolderMenu = null;
    function toggleFolderMenu(folderId, event) {
        event.stopPropagation();
        const menu = document.getElementById('folder-menu-' + folderId);
        if (activeFolderMenu && activeFolderMenu !== menu) {
            activeFolderMenu.classList.add('hidden');
        }
        menu.classList.toggle('hidden');
        activeFolderMenu = menu.classList.contains('hidden') ? null : menu;
    }
    document.addEventListener('click', function() {
        if (activeFolderMenu) {
            activeFolderMenu.classList.add('hidden');
            activeFolderMenu = null;
        }
    });
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
