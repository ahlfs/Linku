    </main>
</div>
</div> <!-- End flex min-h-screen -->

<!-- ============================================================ -->
<!-- MODAL: FOLDER BARU -->
<!-- ============================================================ -->
<div id="create-folder-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-sm hidden">
    <div class="bg-white rounded-2xl w-full max-w-md p-6 shadow-2xl border border-border mx-4 transform transition-all duration-300 scale-95 opacity-0" id="create-folder-content">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-base font-bold text-heading font-outfit">Folder Baru</h3>
            <button onclick="closeCreateFolderModal()" class="p-1.5 rounded-lg hover:bg-soft-bg text-body">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
        <form action="api.php?action=create_folder" method="POST" class="m-0">
            <input type="hidden" name="parent_id" id="folder-parent-id" value="">
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-body mb-1">Nama Folder</label>
                    <input type="text" name="name" required placeholder="Tulis nama folder..." class="w-full px-3 py-2 border border-border rounded-xl text-sm focus:outline-none focus:border-google-blue">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-body mb-1">Warna</label>
                    <select name="color" class="w-full px-3 py-2 border border-border rounded-xl text-sm focus:outline-none focus:border-google-blue">
                        <option value="blue">Biru (Default)</option>
                        <option value="green">Hijau</option>
                        <option value="yellow">Kuning</option>
                        <option value="red">Merah</option>
                        <option value="orange">Jingga</option>
                        <option value="purple">Ungu</option>
                        <option value="pink">Merah Muda</option>
                        <option value="gray">Abu-abu</option>
                    </select>
                </div>
            </div>
            <div class="flex justify-end gap-2.5 mt-6">
                <button type="button" onclick="closeCreateFolderModal()" class="px-4 py-2 text-sm font-semibold text-body bg-soft-bg border border-border rounded-xl hover:bg-border/30 transition-colors">Batal</button>
                <button type="submit" class="px-4 py-2 text-sm font-semibold text-white bg-google-blue rounded-xl hover:bg-google-blue/90 transition-colors">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- ============================================================ -->
<!-- MODAL: TAMBAH LINK -->
<!-- ============================================================ -->
<div id="create-link-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-sm hidden">
    <div class="bg-white rounded-2xl w-full max-w-md p-6 shadow-2xl border border-border mx-4 transform transition-all duration-300 scale-95 opacity-0" id="create-link-content">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-base font-bold text-heading font-outfit">Tambah Link</h3>
            <button onclick="closeCreateLinkModal()" class="p-1.5 rounded-lg hover:bg-soft-bg text-body">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
        <form action="api.php?action=create_link" method="POST" class="m-0">
            <input type="hidden" name="folder_id" id="link-folder-id" value="">
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-body mb-1">URL / Link Web</label>
                    <input type="text" name="url" required placeholder="https://example.com" class="w-full px-3 py-2 border border-border rounded-xl text-sm focus:outline-none focus:border-google-blue">
                    <p class="text-xs text-body/70 mt-1">Kami akan mengunduh pratinjau judul, deskripsi, dan gambar halaman web ini secara otomatis.</p>
                </div>
            </div>
            <div class="flex justify-end gap-2.5 mt-6">
                <button type="button" onclick="closeCreateLinkModal()" class="px-4 py-2 text-sm font-semibold text-body bg-soft-bg border border-border rounded-xl hover:bg-border/30 transition-colors">Batal</button>
                <button type="submit" class="px-4 py-2 text-sm font-semibold text-white bg-google-blue rounded-xl hover:bg-google-blue/90 transition-colors">Tambah</button>
            </div>
        </form>
    </div>
</div>

<!-- ============================================================ -->
<!-- JS LOGIC -->
<!-- ============================================================ -->
<script>
    // Initialize Lucide icons
    lucide.createIcons();

    // Sidebar toggler
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebar-overlay');
        sidebar.classList.toggle('-translate-x-full');
        overlay.classList.toggle('hidden');
    }

    // New item dropdown toggler
    function toggleNewItemDropdown() {
        const menu = document.getElementById('new-item-menu');
        menu.classList.toggle('hidden');
    }

    // Close new item dropdown when clicking outside
    document.addEventListener('click', function(e) {
        const dropdown = document.getElementById('new-item-dropdown');
        const menu = document.getElementById('new-item-menu');
        if (dropdown && !dropdown.contains(e.target)) {
            menu.classList.add('hidden');
        }
    });

    // Create Folder Modal
    function openCreateFolderModal(parentId = null) {
        document.getElementById('folder-parent-id').value = parentId || '';
        const modal = document.getElementById('create-folder-modal');
        const content = document.getElementById('create-folder-content');
        modal.classList.remove('hidden');
        setTimeout(() => {
            content.classList.remove('scale-95', 'opacity-0');
            content.classList.add('scale-100', 'opacity-100');
        }, 10);
    }

    function closeCreateFolderModal() {
        const modal = document.getElementById('create-folder-modal');
        const content = document.getElementById('create-folder-content');
        content.classList.remove('scale-100', 'opacity-100');
        content.classList.add('scale-95', 'opacity-0');
        setTimeout(() => {
            modal.classList.add('hidden');
        }, 300);
    }

    // Create Link Modal
    function openCreateLinkModal(folderId = null) {
        document.getElementById('link-folder-id').value = folderId || '';
        const modal = document.getElementById('create-link-modal');
        const content = document.getElementById('create-link-content');
        modal.classList.remove('hidden');
        setTimeout(() => {
            content.classList.remove('scale-95', 'opacity-0');
            content.classList.add('scale-100', 'opacity-100');
        }, 10);
    }

    function closeCreateLinkModal() {
        const modal = document.getElementById('create-link-modal');
        const content = document.getElementById('create-link-content');
        content.classList.remove('scale-100', 'opacity-100');
        content.classList.add('scale-95', 'opacity-0');
        setTimeout(() => {
            modal.classList.add('hidden');
        }, 300);
    }

    // AJAX: Toggle Favorite Status
    function toggleLinkFavorite(linkId, buttonEl) {
        const formData = new FormData();
        formData.append('id', linkId);

        fetch('api.php?action=toggle_favorite', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                // Update favorite button visually
                const starIcon = buttonEl.querySelector('svg, i');
                if (starIcon) {
                    if (data.is_favorite) {
                        starIcon.classList.remove('text-body/50', 'text-body/40');
                        starIcon.classList.add('text-google-yellow', 'fill-google-yellow');
                    } else {
                        starIcon.classList.remove('text-google-yellow', 'fill-google-yellow');
                        starIcon.classList.add('text-body/50', 'text-body/40');
                    }
                }
                
                window.SwalToast.fire({
                    icon: 'success',
                    title: data.message
                });
            } else {
                window.SwalToast.fire({
                    icon: 'error',
                    title: data.message || 'Gagal mengubah status favorit.'
                });
            }
        })
        .catch(err => {
            console.error(err);
            window.SwalToast.fire({
                icon: 'error',
                title: 'Koneksi gagal.'
            });
        });
    }

    // Flash session alert handling
    <?php
    $successMsg = flash_success();
    $errorMsg = flash_error();
    ?>
    <?php if ($successMsg): ?>
        window.SwalToast.fire({
            icon: 'success',
            title: <?= json_encode($successMsg) ?>
        });
    <?php endif; ?>
    <?php if ($errorMsg): ?>
        window.SwalToast.fire({
            icon: 'error',
            title: <?= json_encode($errorMsg) ?>
        });
    <?php endif; ?>
</script>
</body>
</html>
