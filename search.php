<?php
require_once __DIR__ . '/db.php';

if (!auth_check()) {
    header('Location: login.php');
    exit;
}

$title = 'Pencarian - Linku';
$activePage = 'search';

$workspace = db()->get('workspaces', '*', ['user_id' => auth_id(), 'deleted_at' => null]);
if (!$workspace) {
    header('Location: dashboard.php');
    exit;
}

$query = trim($_GET['q'] ?? '');
$folders = [];
$links = [];

if ($query !== '') {
    // Search folders
    $foundFolders = db()->select('folders', '*', [
        'workspace_id' => $workspace['id'],
        'name[~]' => $query,
        'deleted_at' => null
    ]);
    $folders = $foundFolders;

    // Search links and tags (distinct query)
    $sql = "SELECT DISTINCT l.* FROM links l 
            LEFT JOIN link_tag lt ON lt.link_id = l.id
            LEFT JOIN tags t ON t.id = lt.tag_id
            WHERE l.workspace_id = :workspace_id AND l.user_id = :user_id AND l.deleted_at IS NULL
            AND (l.title LIKE :query OR l.url LIKE :query OR l.description LIKE :query OR t.name LIKE :query)";
    
    $stmt = db()->pdo->prepare($sql);
    $stmt->execute([
        'workspace_id' => $workspace['id'],
        'user_id' => auth_id(),
        'query' => '%' . $query . '%'
    ]);
    $links = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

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

<!-- Action Bar -->
<div class="mb-6">
    <h2 class="text-xl font-extrabold text-heading font-outfit">Pencarian</h2>
    <p class="text-xs text-body">Temukan folder, tautan, deskripsi, atau tag Anda</p>
</div>

<!-- Search Input (for desktop & mobile) -->
<div class="bg-white border border-border p-4 rounded-2xl shadow-sm mb-8">
    <form action="search.php" method="GET" class="m-0 flex gap-3">
        <div class="relative flex-1">
            <i data-lucide="search" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-body/50 pointer-events-none"></i>
            <input type="text" name="q" value="<?= htmlspecialchars($query) ?>" placeholder="Masukkan kata kunci pencarian..." required
                   class="w-full h-11 pl-10 pr-4 bg-soft-bg border border-transparent rounded-xl text-sm text-body placeholder-body/50 focus:bg-white focus:border-border transition-all duration-200 outline-none">
        </div>
        <button type="submit" class="px-6 h-11 bg-google-blue hover:bg-google-blue/90 text-white font-bold rounded-xl text-sm transition-colors">
            Cari
        </button>
    </form>
</div>

<?php if ($query !== ''): ?>
    <div class="mb-4">
        <p class="text-xs text-body font-semibold">Menampilkan hasil untuk: <span class="text-google-blue">"<?= htmlspecialchars($query) ?>"</span></p>
    </div>

    <!-- ============================================================ -->
    <!-- FOLDERS SEARCH RESULTS -->
    <!-- ============================================================ -->
    <?php if (!empty($folders)): ?>
    <div class="mb-8">
        <h3 class="text-xs font-bold text-body uppercase tracking-wider mb-4">Folder Ditemukan</h3>
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
            <?php foreach ($folders as $f): 
                $color = $f['color'] ?? 'blue';
                $icon = $f['icon'] ?? 'folder';
                $tabColors = [
                    'blue' => 'bg-google-blue',
                    'green' => 'bg-google-green',
                    'yellow' => 'bg-google-yellow',
                    'red' => 'bg-google-red',
                    'orange' => 'bg-orange-500',
                    'purple' => 'bg-purple-500',
                    'pink' => 'bg-pink-500',
                    'gray' => 'bg-gray-400',
                ];
                $tabColorClass = $tabColors[$color] ?? 'bg-google-blue';
                $colorClass = $folderColorMap[$color] ?? 'bg-google-blue/10 text-google-blue';
            ?>
                <div class="relative group flex flex-col w-full">
                    <!-- Overlay Link -->
                    <a href="folder.php?id=<?= $f['id'] ?>" class="absolute inset-0 z-20"></a>
                    
                    <!-- Real Folder Tab shape -->
                    <div class="w-14 h-3.5 <?= $tabColorClass ?> rounded-t-lg relative -mb-px z-10 transition-transform group-hover:-translate-y-[1px] ml-2 shrink-0 pointer-events-none"></div>
                    
                    <!-- Real Folder Body shape -->
                    <div class="bg-white border border-border group-hover:border-google-blue group-hover:shadow-md rounded-r-2xl rounded-bl-2xl rounded-tl-none p-4 flex flex-col justify-between h-[100px] transition-all relative shrink-0">
                        <div class="flex justify-between items-start relative z-30">
                            <div class="w-9 h-9 rounded-xl <?= $colorClass ?> flex items-center justify-center pointer-events-none">
                                <i data-lucide="<?= htmlspecialchars($icon) ?>" class="w-5 h-5"></i>
                            </div>
                        </div>
                        <div class="relative z-10 pointer-events-none">
                            <h4 class="text-xs font-bold text-heading truncate font-outfit mt-2"><?= htmlspecialchars($f['name']) ?></h4>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ============================================================ -->
    <!-- LINKS SEARCH RESULTS -->
    <!-- ============================================================ -->
    <div class="mb-6">
        <h3 class="text-xs font-bold text-body uppercase tracking-wider mb-4">Tautan Ditemukan</h3>
        
        <?php if (empty($links)): ?>
            <div class="bg-white border border-border rounded-2xl p-12 text-center flex flex-col items-center justify-center max-w-md mx-auto">
                <div class="w-16 h-16 rounded-full bg-google-red/10 text-google-red flex items-center justify-center mb-4">
                    <i data-lucide="alert-circle" class="w-8 h-8"></i>
                </div>
                <h4 class="text-sm font-bold text-heading font-outfit">Tidak ada hasil</h4>
                <p class="text-xs text-body mt-1">Kami tidak menemukan folder, link, deskripsi, atau tag yang cocok.</p>
            </div>
        <?php else: ?>
            <div class="bg-white border border-border rounded-2xl overflow-hidden shadow-sm">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-soft-bg text-body border-b border-border font-bold">
                            <th class="p-3">Judul Tautan</th>
                            <th class="p-3 hidden md:table-cell">Domain</th>
                            <th class="p-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/50">
                        <?php foreach ($links as $link): ?>
                            <tr class="hover:bg-soft-bg/40">
                                <td class="p-3 flex items-center gap-3">
                                    <img src="<?= htmlspecialchars($link['favicon']) ?>" class="w-4 h-4 shrink-0 rounded-sm">
                                    <div class="min-w-0">
                                        <a href="link.php?id=<?= $link['id'] ?>" class="font-bold text-heading hover:text-google-blue transition-colors line-clamp-1"><?= htmlspecialchars($link['title']) ?></a>
                                        <span class="text-[10px] text-body md:hidden truncate block mt-0.5"><?= htmlspecialchars($link['domain']) ?></span>
                                    </div>
                                </td>
                                <td class="p-3 hidden md:table-cell text-body font-semibold"><?= htmlspecialchars($link['domain']) ?></td>
                                <td class="p-3 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="link.php?id=<?= $link['id'] ?>" class="p-1.5 hover:bg-soft-bg rounded-lg text-body" title="Detail">
                                            <i data-lucide="eye" class="w-4 h-4"></i>
                                        </a>
                                        <button onclick="toggleLinkFavorite(<?= $link['id'] ?>, this)" class="p-1.5 hover:bg-soft-bg rounded-lg cursor-pointer">
                                            <i data-lucide="star" class="w-4 h-4 <?= $link['is_favorite'] ? 'text-google-yellow fill-google-yellow' : 'text-body/50' ?>"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
