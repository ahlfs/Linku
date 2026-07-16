<?php
require_once __DIR__ . '/db.php';

if (!auth_check()) {
    header('Location: login.php');
    exit;
}

$id = (int)($_GET['id'] ?? 0);
$workspace = db()->get('workspaces', '*', ['user_id' => auth_id(), 'deleted_at' => null]);
if (!$workspace) {
    header('Location: dashboard.php');
    exit;
}

// Fetch link
$link = db()->get('links', '*', ['id' => $id, 'user_id' => auth_id(), 'deleted_at' => null]);
if (!$link) {
    $_SESSION['error'] = 'Link tidak ditemukan atau Anda tidak memiliki akses.';
    header('Location: dashboard.php');
    exit;
}

// Increment open count and update last opened timestamp
db()->update('links', [
    'open_count[+]' => 1,
    'last_opened_at' => date('Y-m-d H:i:s')
], ['id' => $id]);

// Update local $link variable so it shows the updated values on this page load
$link['open_count'] += 1;
$link['last_opened_at'] = date('Y-m-d H:i:s');

// Fetch folder if any
$folder = null;
if ($link['folder_id']) {
    $folder = db()->get('folders', '*', ['id' => $link['folder_id'], 'deleted_at' => null]);
}

$title = ($link['title'] ?: 'Untitled') . ' - Detail Link';
$activePage = 'dashboard';



// Fetch link tags
$sqlTags = "SELECT t.* FROM tags t 
            JOIN link_tag lt ON lt.tag_id = t.id 
            WHERE lt.link_id = :link_id AND t.deleted_at IS NULL";
$stmtTags = db()->pdo->prepare($sqlTags);
$stmtTags->execute(['link_id' => $link['id']]);
$tags = $stmtTags->fetchAll(PDO::FETCH_ASSOC);

// Fetch all tags for this user for autocomplete/datalist
$userTags = db()->select('tags', 'name', ['user_id' => auth_id(), 'deleted_at' => null]);

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<!-- Breadcrumb -->
<div class="mb-4 text-xs font-semibold text-body flex items-center gap-1.5 select-none">
    <a href="dashboard.php" class="hover:text-google-blue transition-colors">Workspace Utama</a>
    <?php if ($folder): ?>
        <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-body/40"></i>
        <a href="folder.php?id=<?= $folder['id'] ?>" class="hover:text-google-blue transition-colors"><?= htmlspecialchars($folder['name']) ?></a>
    <?php endif; ?>
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-body/40"></i>
    <span class="text-heading font-medium truncate max-w-[200px]"><?= htmlspecialchars($link['title'] ?: 'Untitled') ?></span>
</div>

<!-- ================================================== -->
<!-- HEADER CARD -->
<!-- ================================================== -->
<div class="bg-white border border-border rounded-2xl p-6 mb-6 shadow-sm">
    <div class="flex items-start gap-4">
        <!-- Favicon -->
        <div class="w-12 h-12 rounded-xl bg-soft-bg flex items-center justify-center shrink-0 border border-border/40">
            <?php if (!empty($link['favicon'])): ?>
                <img src="<?= htmlspecialchars($link['favicon']) ?>" class="w-7 h-7 rounded" alt="Favicon" loading="lazy">
            <?php else: ?>
                <i data-lucide="globe" class="w-6 h-6 text-body/30"></i>
            <?php endif; ?>
        </div>

        <!-- Title & Domain -->
        <div class="flex-1 min-w-0">
            <h1 class="text-lg font-bold text-heading leading-snug mb-1 font-outfit"><?= htmlspecialchars($link['title'] ?: 'Untitled') ?></h1>
            <p class="text-xs text-body truncate"><?= htmlspecialchars($link['domain']) ?></p>
        </div>

        <!-- Actions -->
        <div class="flex items-center gap-1.5 shrink-0 relative">
            <button onclick="toggleLinkFavorite(<?= $link['id'] ?>, this)" class="p-2 rounded-xl hover:bg-soft-bg transition-colors cursor-pointer" title="Favorite">
                <i data-lucide="star" class="w-5 h-5 <?= $link['is_favorite'] ? 'text-google-yellow fill-google-yellow' : 'text-body/40' ?>"></i>
            </button>
            <a href="api.php?action=visit_link&id=<?= $link['id'] ?>" target="_blank" rel="noopener noreferrer"
               class="h-[36px] px-4 rounded-xl bg-google-blue text-white text-xs font-semibold flex items-center gap-2 hover:bg-google-blue/90 transition-colors">
                <i data-lucide="external-link" class="w-4 h-4"></i>
                <span class="hidden sm:inline">Buka Website</span>
            </a>
            
            <!-- Three dot context menu -->
            <div class="relative" id="action-menu-container">
                <button onclick="toggleActionMenu(event)" class="p-2 rounded-xl hover:bg-soft-bg transition-colors cursor-pointer">
                    <i data-lucide="more-vertical" class="w-5 h-5 text-body"></i>
                </button>
                <div id="action-menu" class="absolute right-0 mt-1 w-48 bg-white border border-border rounded-xl shadow-lg py-1 z-20 hidden">
                    <button onclick="copyToClipboard(<?= json_encode($link['url']) ?>)" class="w-full px-4 py-2.5 text-xs text-heading hover:bg-soft-bg flex items-center gap-3 cursor-pointer text-left">
                        <i data-lucide="copy" class="w-4 h-4 text-body"></i> Salin URL
                    </button>
                    <button onclick="copyMarkdown(<?= json_encode($link['title']) ?>, <?= json_encode($link['url']) ?>)" class="w-full px-4 py-2.5 text-xs text-heading hover:bg-soft-bg flex items-center gap-3 cursor-pointer text-left">
                        <i data-lucide="file-text" class="w-4 h-4 text-body"></i> Salin Markdown
                    </button>
                    <?php if ($link['is_archived']): ?>
                        <form action="api.php?action=unarchive_link" method="POST" class="m-0">
                            <input type="hidden" name="id" value="<?= $link['id'] ?>">
                            <button type="submit" class="w-full px-4 py-2.5 text-xs text-heading hover:bg-soft-bg flex items-center gap-3 cursor-pointer text-left">
                                <i data-lucide="archive-restore" class="w-4 h-4 text-body"></i> Buka Arsip
                            </button>
                        </form>
                    <?php else: ?>
                        <form action="api.php?action=archive_link" method="POST" class="m-0">
                            <input type="hidden" name="id" value="<?= $link['id'] ?>">
                            <button type="submit" class="w-full px-4 py-2.5 text-xs text-heading hover:bg-soft-bg flex items-center gap-3 cursor-pointer text-left">
                                <i data-lucide="archive" class="w-4 h-4 text-body"></i> Arsipkan
                            </button>
                        </form>
                    <?php endif; ?>
                    <div class="h-px bg-border my-1"></div>
                    <button onclick="openEditLinkModal()" class="w-full px-4 py-2.5 text-xs text-heading hover:bg-soft-bg flex items-center gap-3 cursor-pointer text-left">
                        <i data-lucide="edit" class="w-4 h-4 text-body"></i> Edit Tautan
                    </button>
                    <form action="api.php?action=delete_link" method="POST" class="m-0" data-confirm-delete="Hapus tautan ini?">
                        <input type="hidden" name="id" value="<?= $link['id'] ?>">
                        <button type="submit" class="w-full px-4 py-2.5 text-xs text-google-red hover:bg-google-red/5 flex items-center gap-3 cursor-pointer text-left font-semibold">
                            <i data-lucide="trash-2" class="w-4 h-4"></i> Hapus
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ================================================== -->
<!-- TWO COLUMN DETAILS LAYOUT -->
<!-- ================================================== -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    <!-- LEFT COLUMN (2/3) -->
    <div class="lg:col-span-2 space-y-6">



        <!-- Personal Notes -->
        <section class="bg-white border border-border rounded-2xl overflow-hidden shadow-sm">
            <div class="flex items-center justify-between px-6 py-4 border-b border-border">
                <h2 class="text-xs font-bold text-heading uppercase tracking-wider flex items-center gap-2">
                    <i data-lucide="file-text" class="w-4 h-4 text-body"></i>
                    Catatan Pribadi
                </h2>
                <span id="notes-status" class="text-[10px] text-body/50">Tersimpan otomatis</span>
            </div>
            <div class="p-6">
                <textarea
                    oninput="triggerAutoSave(this.value)"
                    rows="6"
                    class="w-full bg-soft-bg border border-transparent rounded-xl p-4 text-xs text-heading placeholder:text-body/40 focus:bg-white focus:border-border outline-none transition-all duration-200 resize-y min-h-[120px]"
                    placeholder="Tulis catatan penting Anda terkait link ini di sini..."
                ><?= htmlspecialchars($link['personal_notes'] ?? '') ?></textarea>
            </div>
        </section>
    </div>

    <!-- RIGHT COLUMN (1/3) -->
    <div class="space-y-6">

        <!-- Website Info -->
        <section class="bg-white border border-border rounded-2xl overflow-hidden shadow-sm">
            <div class="px-6 py-4 border-b border-border">
                <h2 class="text-xs font-bold text-heading uppercase tracking-wider">Informasi Website</h2>
            </div>
            <div class="p-6 space-y-4">
                <div>
                    <p class="text-[10px] font-bold text-body uppercase tracking-wider mb-1">URL / Tautan</p>
                    <a href="<?= htmlspecialchars($link['url']) ?>" target="_blank" rel="noopener noreferrer"
                       class="text-xs text-google-blue hover:underline break-all leading-relaxed font-semibold">
                        <?= htmlspecialchars($link['url']) ?>
                    </a>
                </div>

                <div>
                    <p class="text-[10px] font-bold text-body uppercase tracking-wider mb-1">Domain</p>
                    <p class="text-xs text-heading font-semibold"><?= htmlspecialchars($link['domain']) ?></p>
                </div>

                <?php if (!empty($link['description'])): ?>
                <div>
                    <p class="text-[10px] font-bold text-body uppercase tracking-wider mb-1">Deskripsi</p>
                    <p class="text-xs text-heading leading-relaxed"><?= htmlspecialchars($link['description']) ?></p>
                </div>
                <?php endif; ?>

                <div class="h-px bg-border/50"></div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-[10px] font-bold text-body uppercase tracking-wider mb-1">Dikunjungi</p>
                        <p class="text-xs text-heading font-bold"><?= $link['visit_count'] ?>x</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-bold text-body uppercase tracking-wider mb-1">Dibuka</p>
                        <p class="text-xs text-heading font-bold"><?= $link['open_count'] ?>x</p>
                    </div>
                </div>

                <div class="h-px bg-border/50"></div>

                <div>
                    <p class="text-[10px] font-bold text-body uppercase tracking-wider mb-1">Ditambahkan</p>
                    <p class="text-xs text-heading font-medium"><?= date('d M Y, H:i', strtotime($link['created_at'])) ?></p>
                </div>
                <?php if ($link['last_opened_at'] && $link['last_opened_at'] !== '0000-00-00 00:00:00'): ?>
                <div>
                    <p class="text-[10px] font-bold text-body uppercase tracking-wider mb-1">Terakhir Dibuka</p>
                    <p class="text-xs text-heading font-medium"><?= date('d M Y, H:i', strtotime($link['last_opened_at'])) ?></p>
                </div>
                <?php endif; ?>
            </div>
        </section>


        <!-- Tags Manager -->
        <section class="bg-white border border-border rounded-2xl overflow-hidden shadow-sm">
            <div class="flex items-center justify-between px-6 py-4 border-b border-border">
                <h2 class="text-xs font-bold text-heading uppercase tracking-wider flex items-center gap-2">
                    <i data-lucide="tag" class="w-4 h-4 text-body"></i>
                    Label / Tag
                </h2>
                <button onclick="openAddTagPrompt()" class="text-xs text-google-blue font-bold hover:underline flex items-center gap-1 cursor-pointer">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i> Tambah
                </button>
            </div>
            <div class="p-6">
                <?php if (!empty($tags)): ?>
                    <div class="flex flex-wrap gap-1.5" id="tag-container">
                        <?php foreach ($tags as $tag): ?>
                            <span class="px-2.5 py-1 bg-soft-bg text-heading text-[10px] font-bold rounded-full border border-border flex items-center gap-1.5 group select-none">
                                <?= htmlspecialchars($tag['name']) ?>
                                <button onclick="detachTag(<?= $tag['id'] ?>, this)" class="w-3.5 h-3.5 rounded-full hover:bg-google-red/10 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity cursor-pointer">
                                    <i data-lucide="x" class="w-2.5 h-2.5 text-body/60 hover:text-google-red"></i>
                                </button>
                            </span>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-xs text-body/50 text-center py-2" id="no-tags-msg">Belum ada label/tag.</p>
                    <div class="flex flex-wrap gap-1.5 hidden" id="tag-container"></div>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>

<!-- ============================================================ -->
<!-- MODAL: EDIT LINK -->
<!-- ============================================================ -->
<div id="edit-link-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-sm hidden">
    <div class="bg-white rounded-2xl w-full max-w-md p-6 shadow-2xl border border-border mx-4 transform transition-all duration-300 scale-95 opacity-0" id="edit-link-content">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-base font-bold text-heading font-outfit">Edit Tautan</h3>
            <button onclick="closeEditLinkModal()" class="p-1.5 rounded-lg hover:bg-soft-bg text-body">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
        <form action="api.php?action=update_link" method="POST" class="m-0">
            <input type="hidden" name="id" value="<?= $link['id'] ?>">
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-body mb-1">Judul Tautan</label>
                    <input type="text" name="title" required value="<?= htmlspecialchars($link['title']) ?>" class="w-full px-3 py-2 border border-border rounded-xl text-sm focus:outline-none focus:border-google-blue">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-body mb-1">URL / Link Web</label>
                    <input type="text" name="url" required value="<?= htmlspecialchars($link['url']) ?>" class="w-full px-3 py-2 border border-border rounded-xl text-sm focus:outline-none focus:border-google-blue">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-body mb-1">Deskripsi</label>
                    <textarea name="description" rows="3" class="w-full px-3 py-2 border border-border rounded-xl text-sm focus:outline-none focus:border-google-blue resize-none"><?= htmlspecialchars($link['description'] ?? '') ?></textarea>
                </div>
            </div>
            <div class="flex justify-end gap-2.5 mt-6">
                <button type="button" onclick="closeEditLinkModal()" class="px-4 py-2 text-sm font-semibold text-body bg-soft-bg border border-border rounded-xl hover:bg-border/30 transition-colors">Batal</button>
                <button type="submit" class="px-4 py-2 text-sm font-semibold text-white bg-google-blue rounded-xl hover:bg-google-blue/90 transition-colors">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
    // Context Action Menu Toggler
    let actionMenuOpen = false;
    function toggleActionMenu(event) {
        event.stopPropagation();
        const menu = document.getElementById('action-menu');
        menu.classList.toggle('hidden');
        actionMenuOpen = !menu.classList.contains('hidden');
    }
    document.addEventListener('click', function() {
        if (actionMenuOpen) {
            document.getElementById('action-menu').classList.add('hidden');
            actionMenuOpen = false;
        }
    });

    // Copy handlers
    function copyToClipboard(url) {
        navigator.clipboard.writeText(url).then(() => {
            window.SwalToast.fire({ icon: 'success', title: 'URL berhasil disalin!' });
        });
    }

    function copyMarkdown(title, url) {
        const text = `[${title}](${url})`;
        navigator.clipboard.writeText(text).then(() => {
            window.SwalToast.fire({ icon: 'success', title: 'Format Markdown disalin!' });
        });
    }

    // Auto-save Notes Logic
    let notesTimer;
    function triggerAutoSave(notesText) {
        document.getElementById('notes-status').innerText = 'Mengetik...';
        clearTimeout(notesTimer);
        notesTimer = setTimeout(() => {
            document.getElementById('notes-status').innerText = 'Menyimpan...';
            
            const formData = new FormData();
            formData.append('id', <?= $link['id'] ?>);
            formData.append('notes', notesText);

            fetch('api.php?action=save_notes', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('notes-status').innerText = 'Tersimpan otomatis';
                } else {
                    document.getElementById('notes-status').innerText = 'Gagal menyimpan';
                }
            })
            .catch(() => {
                document.getElementById('notes-status').innerText = 'Koneksi terputus';
            });
        }, 1000);
    }


    // Edit Link Modal Handlers
    function openEditLinkModal() {
        const modal = document.getElementById('edit-link-modal');
        const content = document.getElementById('edit-link-content');
        modal.classList.remove('hidden');
        setTimeout(() => {
            content.classList.remove('scale-95', 'opacity-0');
            content.classList.add('scale-100', 'opacity-100');
        }, 10);
    }

    function closeEditLinkModal() {
        const modal = document.getElementById('edit-link-modal');
        const content = document.getElementById('edit-link-content');
        content.classList.remove('scale-100', 'opacity-100');
        content.classList.add('scale-95', 'opacity-0');
        setTimeout(() => {
            modal.classList.add('hidden');
        }, 300);
    }

    // Tag attach/detach logic
    function openAddTagPrompt() {
        const userTags = <?= json_encode($userTags) ?>;
        let listHtml = '';
        if (userTags.length > 0) {
            listHtml = '<datalist id="tag-datalist">';
            userTags.forEach(t => { listHtml += '<option value="' + t + '">'; });
            listHtml += '</datalist>';
        }

        Swal.fire({
            title: 'Tambah Label / Tag',
            html: '<input id="swal-tag-input" list="tag-datalist" class="swal2-input" placeholder="Tulis label..." style="width:80%;margin:0">' + listHtml,
            showCancelButton: true,
            confirmButtonText: 'Tambah',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#1A73E8',
            preConfirm: () => {
                const name = document.getElementById('swal-tag-input').value.trim();
                if (!name) { Swal.showValidationMessage('Nama label wajib diisi'); return false; }
                return name;
            }
        }).then((result) => {
            if (result.isConfirmed) {
                const formData = new FormData();
                formData.append('link_id', <?= $link['id'] ?>);
                formData.append('tag_name', result.value);

                fetch('api.php?action=tags_attach', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        window.SwalToast.fire({ icon: 'success', title: data.message });
                        
                        // Append tag visually
                        const container = document.getElementById('tag-container');
                        const noMsg = document.getElementById('no-tags-msg');
                        if (noMsg) noMsg.classList.add('hidden');
                        container.classList.remove('hidden');

                        const newSpan = document.createElement('span');
                        newSpan.className = "px-2.5 py-1 bg-soft-bg text-heading text-[10px] font-bold rounded-full border border-border flex items-center gap-1.5 group select-none";
                        newSpan.innerHTML = `${data.tag.name} <button onclick="detachTag(${data.tag.id}, this)" class="w-3.5 h-3.5 rounded-full hover:bg-google-red/10 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity cursor-pointer"><i data-lucide="x" class="w-2.5 h-2.5 text-body/60 hover:text-google-red"></i></button>`;
                        
                        container.appendChild(newSpan);
                        lucide.createIcons();
                    } else {
                        window.SwalToast.fire({ icon: 'error', title: data.message });
                    }
                });
            }
        });
    }

    function detachTag(tagId, buttonEl) {
        const formData = new FormData();
        formData.append('link_id', <?= $link['id'] ?>);
        formData.append('tag_id', tagId);

        fetch('api.php?action=tags_detach', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                window.SwalToast.fire({ icon: 'success', title: data.message });
                const span = buttonEl.closest('span');
                span.remove();
                
                // Show no tags if container is empty
                const container = document.getElementById('tag-container');
                if (container.children.length === 0) {
                    container.classList.add('hidden');
                    const noMsg = document.getElementById('no-tags-msg');
                    if (noMsg) noMsg.classList.remove('hidden');
                }
            } else {
                window.SwalToast.fire({ icon: 'error', title: data.message });
            }
        });
    }
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
