<?php
require_once __DIR__ . '/db.php';

if (!auth_check()) {
    header('Location: login.php');
    exit;
}

$title = 'Arsip - Linku';
$activePage = 'archive';

$workspace = db()->get('workspaces', '*', ['user_id' => auth_id(), 'deleted_at' => null]);
if (!$workspace) {
    header('Location: dashboard.php');
    exit;
}

$sortBy = $_GET['sortBy'] ?? 'terbaru';
$viewMode = auth_user()['view_mode'] ?? 'grid';
if ($viewMode === 'table') $viewMode = 'list';

// Handle sorting configuration
$orderField = 'created_at';
$orderDir = 'DESC';
if ($sortBy === 'nama' || $sortBy === 'a-z') {
    $orderField = 'title';
    $orderDir = 'ASC';
} elseif ($sortBy === 'z-a') {
    $orderField = 'title';
    $orderDir = 'DESC';
} elseif ($sortBy === 'terlama') {
    $orderField = 'created_at';
    $orderDir = 'ASC';
} elseif ($sortBy === 'terakhir-dibuka') {
    $orderField = 'last_opened_at';
    $orderDir = 'DESC';
} elseif ($sortBy === 'paling-sering-dibuka') {
    $orderField = 'open_count';
    $orderDir = 'DESC';
} elseif ($sortBy === 'domain') {
    $orderField = 'domain';
    $orderDir = 'ASC';
}

// Fetch paginated links
$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
$perPage = 12;

$linkWhere = [
    'workspace_id' => $workspace['id'],
    'user_id' => auth_id(),
    'is_archived' => 1,
    'deleted_at' => null
];

$totalLinks = db()->count('links', $linkWhere);
$totalPages = ceil($totalLinks / $perPage);
if ($totalPages < 1) $totalPages = 1;

$links = db()->select('links', '*', array_merge($linkWhere, [
    'ORDER' => [$orderField => $orderDir],
    'LIMIT' => [($page - 1) * $perPage, $perPage]
]));

$sortOptions = [
    'terbaru' => 'Baru Ditambahkan',
    'terlama' => 'Terlama',
    'nama' => 'Nama (A-Z)',
    'paling-sering-dibuka' => 'Paling Sering',
    'domain' => 'Domain'
];

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
    <div>
        <h2 class="text-xl font-extrabold text-heading font-outfit">Arsip</h2>
        <p class="text-xs text-body">Tautan yang diarsipkan agar tidak tampil di Beranda utama</p>
    </div>
    
    <div class="flex items-center gap-2.5 w-full sm:w-auto">
        <div class="bg-white border border-border p-1 rounded-xl flex items-center shrink-0">
            <button onclick="changeViewMode('grid')" class="p-1.5 rounded-lg hover:bg-soft-bg transition-colors <?= $viewMode === 'grid' ? 'bg-google-blue/10 text-google-blue' : 'text-body' ?>">
                <i data-lucide="grid" class="w-4 h-4"></i>
            </button>
            <button onclick="changeViewMode('list')" class="p-1.5 rounded-lg hover:bg-soft-bg transition-colors <?= $viewMode === 'list' ? 'bg-google-blue/10 text-google-blue' : 'text-body' ?>">
                <i data-lucide="list" class="w-4 h-4"></i>
            </button>
        </div>
        
        <div class="relative flex-1 sm:flex-none">
            <select onchange="window.location.search = '?sortBy=' + this.value" class="w-full sm:w-auto h-[38px] px-3 bg-white border border-border rounded-xl text-xs font-semibold text-heading outline-none cursor-pointer">
                <?php foreach ($sortOptions as $key => $label): ?>
                    <option value="<?= $key ?>" <?= $sortBy === $key ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
</div>

<div class="mb-6">
    <?php if (empty($links)): ?>
        <div class="bg-white border border-border rounded-2xl p-12 text-center flex flex-col items-center justify-center max-w-md mx-auto">
            <div class="w-16 h-16 rounded-full bg-google-blue/10 text-google-blue flex items-center justify-center mb-4">
                <i data-lucide="archive" class="w-8 h-8"></i>
            </div>
            <h4 class="text-sm font-bold text-heading font-outfit">Belum ada arsip</h4>
            <p class="text-xs text-body mt-1">Arsipkan link dari menu aksi untuk menyimpannya dengan rapi di sini.</p>
        </div>
    <?php else: ?>
        <?php if ($viewMode === 'grid'): ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
                <?php foreach ($links as $link): ?>
                    <div class="group bg-white border border-border hover:border-google-blue hover:shadow-sm rounded-2xl p-4 flex flex-col justify-between h-[142px] transition-all relative">
                        <!-- Top Info Bar: Favicon, Domain, Favorite Star -->
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <img src="<?= htmlspecialchars($link['favicon'] ?: 'https://www.google.com/s2/favicons?domain=example.com') ?>" alt="Favicon" class="w-3.5 h-3.5 shrink-0 rounded-sm">
                                <span class="text-[10px] font-semibold text-body truncate max-w-[150px]"><?= htmlspecialchars($link['domain']) ?></span>
                            </div>
                            <button onclick="toggleLinkFavorite(<?= $link['id'] ?>, this)" class="p-1 hover:bg-soft-bg rounded-lg cursor-pointer">
                                <i data-lucide="star" class="w-3.5 h-3.5 <?= $link['is_favorite'] ? 'text-google-yellow fill-google-yellow' : 'text-body/40' ?>"></i>
                            </button>
                        </div>

                        <!-- Card Body: Title -->
                        <div class="flex-1">
                            <a href="link.php?id=<?= $link['id'] ?>" class="block">
                                <h4 class="text-xs font-bold text-heading line-clamp-2 hover:text-google-blue transition-colors font-outfit leading-snug"><?= htmlspecialchars($link['title'] ?: 'Untitled') ?></h4>
                            </a>
                        </div>

                        <!-- Card Footer: Stats & Actions -->
                        <div class="flex justify-between items-center mt-2 pt-2 border-t border-border/40 shrink-0">
                            <div class="text-[10px] text-body/70">
                                <?= $link['open_count'] ?> visit • <?= $link['last_opened_at'] ? date('d M H:i', strtotime($link['last_opened_at'])) : '-' ?>
                            </div>
                                <div class="relative" id="link-menu-container-<?= $link['id'] ?>">
                                    <button onclick="toggleLinkMenu(<?= $link['id'] ?>, event)" class="p-1 hover:bg-soft-bg rounded-lg text-body/75 cursor-pointer">
                                        <i data-lucide="more-horizontal" class="w-4 h-4"></i>
                                    </button>
                                    <div id="link-menu-<?= $link['id'] ?>" class="absolute right-0 bottom-full mb-1 w-32 bg-white border border-border rounded-xl shadow-lg py-1 z-20 hidden">
                                        <a href="link.php?id=<?= $link['id'] ?>" class="w-full px-3 py-1.5 text-xs text-heading hover:bg-soft-bg flex items-center gap-2">
                                            <i data-lucide="eye" class="w-3.5 h-3.5"></i> Detail
                                        </a>
                                        <form action="api.php?action=unarchive_link" method="POST" class="m-0">
                                            <input type="hidden" name="id" value="<?= $link['id'] ?>">
                                            <button type="submit" class="w-full px-3 py-1.5 text-xs text-heading hover:bg-soft-bg flex items-center gap-2 text-left">
                                                <i data-lucide="archive-restore" class="w-3.5 h-3.5"></i> Buka Arsip
                                            </button>
                                        </form>
                                        <button onclick="openMoveLinkModal(<?= $link['id'] ?>, <?= $link['folder_id'] ?: 'null' ?>)" class="w-full px-3 py-1.5 text-xs text-heading hover:bg-soft-bg flex items-center gap-2 text-left">
                                            <i data-lucide="folder-output" class="w-3.5 h-3.5"></i> Pindahkan
                                        </button>
                                        <form action="api.php?action=delete_link" method="POST" class="m-0" data-confirm-delete="Hapus tautan '<?= htmlspecialchars($link['title']) ?>'?">
                                            <input type="hidden" name="id" value="<?= $link['id'] ?>">
                                            <button type="submit" class="w-full px-3 py-1.5 text-xs text-google-red hover:bg-google-red/5 flex items-center gap-2 text-left">
                                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Hapus
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="bg-white border border-border rounded-2xl overflow-hidden shadow-sm">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-soft-bg text-body border-b border-border font-bold">
                            <th class="p-3">Judul Tautan</th>
                            <th class="p-3 hidden md:table-cell">Domain</th>
                            <th class="p-3 hidden sm:table-cell">Terakhir Dibuka</th>
                            <th class="p-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/50">
                        <?php foreach ($links as $link): ?>
                            <tr class="hover:bg-soft-bg/40 group">
                                <td class="p-3 flex items-center gap-3">
                                    <img src="<?= htmlspecialchars($link['favicon']) ?>" class="w-4 h-4 shrink-0 rounded-sm">
                                    <div class="min-w-0">
                                        <a href="link.php?id=<?= $link['id'] ?>" class="font-bold text-heading hover:text-google-blue transition-colors line-clamp-1"><?= htmlspecialchars($link['title']) ?></a>
                                        <span class="text-[10px] text-body md:hidden truncate block mt-0.5"><?= htmlspecialchars($link['domain']) ?></span>
                                    </div>
                                </td>
                                <td class="p-3 hidden md:table-cell text-body font-semibold"><?= htmlspecialchars($link['domain']) ?></td>
                                <td class="p-3 hidden sm:table-cell text-body"><?= $link['last_opened_at'] ? date('d M Y H:i', strtotime($link['last_opened_at'])) : 'Belum pernah' ?></td>
                                <td class="p-3 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button onclick="toggleLinkFavorite(<?= $link['id'] ?>, this)" class="p-1.5 hover:bg-soft-bg rounded-lg cursor-pointer">
                                            <i data-lucide="star" class="w-4 h-4 <?= $link['is_favorite'] ? 'text-google-yellow fill-google-yellow' : 'text-body/50' ?>"></i>
                                        </button>
                                        <form action="api.php?action=unarchive_link" method="POST" class="m-0 inline-block" title="Buka Arsip">
                                            <input type="hidden" name="id" value="<?= $link['id'] ?>">
                                            <button type="submit" class="p-1.5 hover:bg-soft-bg rounded-lg text-body cursor-pointer">
                                                <i data-lucide="archive-restore" class="w-4 h-4"></i>
                                            </button>
                                        </form>
                                        <a href="link.php?id=<?= $link['id'] ?>" class="p-1.5 hover:bg-soft-bg rounded-lg text-body" title="Detail">
                                            <i data-lucide="eye" class="w-4 h-4"></i>
                                        </a>
                                        <form action="api.php?action=delete_link" method="POST" class="m-0 inline-block" data-confirm-delete="Hapus tautan '<?= htmlspecialchars($link['title']) ?>'?">
                                            <input type="hidden" name="id" value="<?= $link['id'] ?>">
                                            <button type="submit" class="p-1.5 hover:bg-google-red/10 hover:text-google-red rounded-lg text-body cursor-pointer">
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

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div class="flex items-center justify-center gap-1.5 mt-8">
                <?php if ($page > 1): ?>
                    <a href="?sortBy=<?= $sortBy ?>&page=<?= $page - 1 ?>" class="p-2 border border-border hover:bg-soft-bg rounded-xl text-body"><i data-lucide="chevron-left" class="w-4 h-4"></i></a>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <a href="?sortBy=<?= $sortBy ?>&page=<?= $i ?>" class="w-10 h-10 flex items-center justify-center border font-semibold text-xs rounded-xl <?= $page === $i ? 'bg-google-blue text-white border-google-blue' : 'border-border hover:bg-soft-bg text-body' ?>"><?= $i ?></a>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                    <a href="?sortBy=<?= $sortBy ?>&page=<?= $page + 1 ?>" class="p-2 border border-border hover:bg-soft-bg rounded-xl text-body"><i data-lucide="chevron-right" class="w-4 h-4"></i></a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Modal Pindahkan -->
<div id="move-link-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-sm hidden">
    <div class="bg-white rounded-2xl w-full max-w-md p-6 shadow-2xl border border-border mx-4 transform transition-all duration-300 scale-95 opacity-0" id="move-link-content">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-base font-bold text-heading font-outfit">Pindahkan Tautan</h3>
            <button onclick="closeMoveLinkModal()" class="p-1.5 rounded-lg hover:bg-soft-bg text-body">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
        <div class="space-y-4">
            <div>
                <label class="block text-xs font-semibold text-body mb-1">Pilih Folder Tujuan</label>
                <select id="move-link-folder-select" class="w-full px-3 py-2 border border-border rounded-xl text-sm focus:outline-none focus:border-google-blue bg-white">
                    <option value="null">-- Tanpa Folder (Dashboard Utama) --</option>
                    <?php 
                    $allFolders = db()->select('folders', '*', ['workspace_id' => $workspace['id'], 'deleted_at' => null]);
                    foreach ($allFolders as $folderOption): 
                    ?>
                        <option value="<?= $folderOption['id'] ?>"><?= htmlspecialchars($folderOption['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="flex justify-end gap-2.5 mt-6">
            <button type="button" onclick="closeMoveLinkModal()" class="px-4 py-2 text-sm font-semibold text-body bg-soft-bg border border-border rounded-xl hover:bg-border/30 transition-colors">Batal</button>
            <button type="button" onclick="submitMoveLink()" class="px-4 py-2 text-sm font-semibold text-white bg-google-blue rounded-xl hover:bg-google-blue/90 transition-colors">Pindahkan</button>
        </div>
    </div>
</div>

<script>
    let activeLinkMenu = null;
    function toggleLinkMenu(linkId, event) {
        event.stopPropagation();
        const menu = document.getElementById('link-menu-' + linkId);
        if (activeLinkMenu && activeLinkMenu !== menu) {
            activeLinkMenu.classList.add('hidden');
        }
        menu.classList.toggle('hidden');
        activeLinkMenu = menu.classList.contains('hidden') ? null : menu;
    }
    document.addEventListener('click', function() {
        if (activeLinkMenu) {
            activeLinkMenu.classList.add('hidden');
            activeLinkMenu = null;
        }
    });

    let linkIdToMove = null;
    function openMoveLinkModal(linkId, currentFolderId) {
        linkIdToMove = linkId;
        const select = document.getElementById('move-link-folder-select');
        select.value = currentFolderId === null ? 'null' : currentFolderId;

        const modal = document.getElementById('move-link-modal');
        const content = document.getElementById('move-link-content');
        modal.classList.remove('hidden');
        setTimeout(() => {
            content.classList.remove('scale-95', 'opacity-0');
            content.classList.add('scale-100', 'opacity-100');
        }, 10);
    }

    function closeMoveLinkModal() {
        const modal = document.getElementById('move-link-modal');
        const content = document.getElementById('move-link-content');
        content.classList.remove('scale-100', 'opacity-100');
        content.classList.add('scale-95', 'opacity-0');
        setTimeout(() => {
            modal.classList.add('hidden');
        }, 300);
    }

    function submitMoveLink() {
        if (!linkIdToMove) return;
        const folderVal = document.getElementById('move-link-folder-select').value;
        const formData = new FormData();
        formData.append('link_id', linkIdToMove);
        formData.append('folder_id', folderVal);

        fetch('api.php?action=move_link', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                closeMoveLinkModal();
                window.SwalToast.fire({
                    icon: 'success',
                    title: data.message
                });
                setTimeout(() => window.location.reload(), 1000);
            } else {
                window.SwalToast.fire({
                    icon: 'error',
                    title: data.message || 'Gagal memindahkan link.'
                });
            }
        });
    }

    function changeViewMode(mode) {
        const formData = new FormData();
        formData.append('mode', mode);
        fetch('api.php?action=toggle_view_mode', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                window.location.reload();
            }
        });
    }
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
