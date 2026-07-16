<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/scraper.php';

// Enforce Authentication for all API endpoints
if (!auth_check()) {
    header('Content-Type: application/json');
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

$action = $_GET['action'] ?? '';
$workspace = db()->get('workspaces', '*', ['user_id' => auth_id(), 'deleted_at' => null]);

if (!$workspace) {
    // Auto-create workspace if somehow missing
    db()->insert('workspaces', [
        'user_id' => auth_id(),
        'name' => 'Personal Workspace',
        'slug' => 'personal-workspace-' . auth_id(),
    ]);
    $workspace = db()->get('workspaces', '*', ['user_id' => auth_id(), 'deleted_at' => null]);
}

switch ($action) {
    case 'visit_link':
        $id = (int)($_GET['id'] ?? 0);
        $link = db()->get('links', '*', ['id' => $id, 'user_id' => auth_id(), 'deleted_at' => null]);
        if ($link) {
            db()->update('links', [
                'visit_count[+]' => 1
            ], ['id' => $id]);
            header('Location: ' . $link['url']);
        } else {
            $_SESSION['error'] = 'Link tidak ditemukan.';
            header('Location: dashboard.php');
        }
        exit;

    case 'create_folder':
        $name = trim($_POST['name'] ?? '');
        $color = trim($_POST['color'] ?? 'blue');
        $icon = 'folder';
        $parentId = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;

        if ($name !== '') {
            db()->insert('folders', [
                'workspace_id' => $workspace['id'],
                'parent_id' => $parentId,
                'name' => $name,
                'color' => $color,
                'icon' => $icon,
                'created_at' => now(),
                'updated_at' => now()
            ]);
            $_SESSION['success'] = 'Folder berhasil dibuat.';
        } else {
            $_SESSION['error'] = 'Nama folder wajib diisi.';
        }
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'dashboard.php'));
        break;

    case 'create_link':
        $url = trim($_POST['url'] ?? '');
        $folderId = !empty($_POST['folder_id']) ? (int)$_POST['folder_id'] : null;

        if ($url !== '') {
            if (!str_starts_with($url, 'http://') && !str_starts_with($url, 'https://')) {
                $url = 'https://' . $url;
            }

            // Scrape metadata
            $metadata = scrape_link_metadata($url);

            db()->insert('links', [
                'workspace_id' => $workspace['id'],
                'user_id' => auth_id(),
                'folder_id' => $folderId,
                'url' => $url,
                'title' => $metadata['title'],
                'domain' => $metadata['domain'],
                'favicon' => $metadata['favicon'],
                'is_favorite' => 0,
                'is_archived' => 0,
                'visit_count' => 0,
                'open_count' => 0,
                'created_at' => now(),
                'updated_at' => now()
            ]);
            $_SESSION['success'] = 'Link berhasil ditambahkan.';
        } else {
            $_SESSION['error'] = 'URL link wajib diisi.';
        }
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'dashboard.php'));
        break;

    case 'update_folder':
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $color = trim($_POST['color'] ?? 'blue');
        $icon = 'folder';

        // Verify ownership
        $folder = db()->get('folders', '*', ['id' => $id, 'workspace_id' => $workspace['id']]);
        if ($folder) {
            db()->update('folders', [
                'name' => $name,
                'color' => $color,
                'icon' => $icon,
                'updated_at' => now()
            ], ['id' => $id]);
            $_SESSION['success'] = 'Folder berhasil diperbarui.';
        }
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'dashboard.php'));
        break;

    case 'delete_folder':
        $id = (int)($_POST['id'] ?? 0);
        $folder = db()->get('folders', '*', ['id' => $id, 'workspace_id' => $workspace['id']]);
        if ($folder) {
            db()->update('folders', ['deleted_at' => now()], ['id' => $id]);
            $_SESSION['success'] = 'Folder dipindahkan ke sampah.';
        }
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'dashboard.php'));
        break;

    case 'delete_link':
        $id = (int)($_POST['id'] ?? 0);
        $link = db()->get('links', '*', ['id' => $id, 'workspace_id' => $workspace['id']]);
        if ($link) {
            db()->update('links', ['deleted_at' => now()], ['id' => $id]);
            $_SESSION['success'] = 'Link dipindahkan ke sampah.';
        }
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'dashboard.php'));
        break;

    case 'archive_link':
        $id = (int)($_POST['id'] ?? 0);
        $link = db()->get('links', '*', ['id' => $id, 'workspace_id' => $workspace['id']]);
        if ($link) {
            db()->update('links', ['is_archived' => 1], ['id' => $id]);
            $_SESSION['success'] = 'Link berhasil diarsipkan.';
        }
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'dashboard.php'));
        break;

    case 'unarchive_link':
        $id = (int)($_POST['id'] ?? 0);
        $link = db()->get('links', '*', ['id' => $id, 'workspace_id' => $workspace['id']]);
        if ($link) {
            db()->update('links', ['is_archived' => 0], ['id' => $id]);
            $_SESSION['success'] = 'Link berhasil dipulihkan dari arsip.';
        }
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'dashboard.php'));
        break;

    case 'restore_folder':
        $id = (int)($_POST['id'] ?? 0);
        $folder = db()->get('folders', '*', ['id' => $id, 'workspace_id' => $workspace['id']]);
        if ($folder) {
            db()->update('folders', ['deleted_at' => null], ['id' => $id]);
            $_SESSION['success'] = 'Folder berhasil dipulihkan.';
        }
        header('Location: trash.php');
        break;

    case 'restore_link':
        $id = (int)($_POST['id'] ?? 0);
        $link = db()->get('links', '*', ['id' => $id, 'workspace_id' => $workspace['id']]);
        if ($link) {
            db()->update('links', ['deleted_at' => null], ['id' => $id]);
            $_SESSION['success'] = 'Link berhasil dipulihkan.';
        }
        header('Location: trash.php');
        break;

    case 'force_delete_folder':
        $id = (int)($_POST['id'] ?? 0);
        $folder = db()->get('folders', '*', ['id' => $id, 'workspace_id' => $workspace['id']]);
        if ($folder) {
            db()->delete('folders', ['id' => $id]);
            $_SESSION['success'] = 'Folder berhasil dihapus permanen.';
        }
        header('Location: trash.php');
        break;

    case 'force_delete_link':
        $id = (int)($_POST['id'] ?? 0);
        $link = db()->get('links', '*', ['id' => $id, 'workspace_id' => $workspace['id']]);
        if ($link) {
            db()->delete('links', ['id' => $id]);
            db()->delete('link_tag', ['link_id' => $id]); // Clean up pivot relations
            $_SESSION['success'] = 'Link berhasil dihapus permanen.';
        }
        header('Location: trash.php');
        break;

    // AJAX ENDPOINTS (Return JSON)
    case 'toggle_favorite':
        header('Content-Type: application/json');
        $id = (int)($_POST['id'] ?? 0);
        $link = db()->get('links', '*', ['id' => $id, 'workspace_id' => $workspace['id']]);
        if ($link) {
            $newFavorite = $link['is_favorite'] ? 0 : 1;
            db()->update('links', ['is_favorite' => $newFavorite], ['id' => $id]);
            echo json_encode([
                'success' => true,
                'is_favorite' => $newFavorite,
                'message' => $newFavorite ? 'Link ditambahkan ke favorit.' : 'Link dihapus dari favorit.'
            ]);
        } else {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Link tidak ditemukan.']);
        }
        exit;

    case 'move_link':
        header('Content-Type: application/json');
        $linkId = (int)($_POST['link_id'] ?? 0);
        $folderId = $_POST['folder_id'] === 'null' || $_POST['folder_id'] === '' 
            ? null 
            : (int)$_POST['folder_id'];

        $link = db()->get('links', '*', ['id' => $linkId, 'workspace_id' => $workspace['id']]);
        if ($link) {
            if ($folderId !== null) {
                $folder = db()->get('folders', '*', ['id' => $folderId, 'workspace_id' => $workspace['id']]);
                if (!$folder) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => 'Folder tujuan tidak valid.']);
                    exit;
                }
            }
            db()->update('links', ['folder_id' => $folderId], ['id' => $linkId]);
            echo json_encode(['success' => true, 'message' => 'Link berhasil dipindahkan.']);
        } else {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Link tidak ditemukan.']);
        }
        exit;

    case 'save_notes':
        header('Content-Type: application/json');
        $id = (int)($_POST['id'] ?? 0);
        $notes = $_POST['notes'] ?? '';
        $link = db()->get('links', '*', ['id' => $id, 'user_id' => auth_id()]);
        if ($link) {
            db()->update('links', ['personal_notes' => $notes], ['id' => $id]);
            echo json_encode(['success' => true]);
        } else {
            http_response_code(400);
            echo json_encode(['success' => false]);
        }
        exit;

    case 'tags_attach':
        header('Content-Type: application/json');
        $linkId = (int)($_POST['link_id'] ?? 0);
        $tagName = trim($_POST['tag_name'] ?? '');

        $link = db()->get('links', '*', ['id' => $linkId, 'user_id' => auth_id()]);
        if ($link && $tagName !== '') {
            // Find or create tag
            $tag = db()->get('tags', '*', ['user_id' => auth_id(), 'name' => $tagName, 'deleted_at' => null]);
            if (!$tag) {
                db()->insert('tags', [
                    'user_id' => auth_id(),
                    'name' => $tagName,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
                $tagId = db()->id();
            } else {
                $tagId = $tag['id'];
            }

            // Pivot insert
            $exists = db()->has('link_tag', ['link_id' => $linkId, 'tag_id' => $tagId]);
            if (!$exists) {
                db()->insert('link_tag', [
                    'link_id' => $linkId,
                    'tag_id' => $tagId
                ]);
            }

            echo json_encode([
                'success' => true,
                'message' => 'Tag berhasil ditambahkan.',
                'tag' => ['id' => $tagId, 'name' => $tagName]
            ]);
        } else {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Link/tag tidak valid.']);
        }
        exit;

    case 'tags_detach':
        header('Content-Type: application/json');
        $linkId = (int)($_POST['link_id'] ?? 0);
        $tagId = (int)($_POST['tag_id'] ?? 0);

        $link = db()->get('links', '*', ['id' => $linkId, 'user_id' => auth_id()]);
        if ($link) {
            db()->delete('link_tag', ['link_id' => $linkId, 'tag_id' => $tagId]);
            echo json_encode(['success' => true, 'message' => 'Tag berhasil dihapus.']);
        } else {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Link tidak ditemukan.']);
        }
        exit;

    case 'toggle_view_mode':
        header('Content-Type: application/json');
        $mode = $_POST['mode'] ?? 'grid';
        if (in_array($mode, ['grid', 'list'])) {
            $dbMode = $mode === 'list' ? 'table' : $mode;
            db()->update('users', ['view_mode' => $dbMode], ['id' => auth_id()]);
            echo json_encode(['success' => true]);
        } else {
            http_response_code(400);
            echo json_encode(['success' => false]);
        }
        exit;

    default:
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Action not found.']);
        exit;
}
