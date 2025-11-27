<?php
session_start();
include 'config.php';

// --- SECURITY CHECK ---
if (!isset($_SESSION['username']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// --- FETCH TRASH ITEMS ---
$trash_items = [];
$sql = "SELECT * FROM trash_bin ORDER BY deleted_at DESC";
$result = mysqli_query($conn, $sql);
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $trash_items[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recycle Bin | Admin</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;600;700&family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <link rel="stylesheet" href="admin_new_style.css">
</head>
<body>

    <aside class="sidebar">
        <div class="sidebar-header">
            <a href="index.php" class="sidebar-logo">
                <span class="logo-main">ManCave</span>
                <span class="logo-sub">ADMIN</span>
            </a>
        </div>
        <nav class="sidebar-nav">
            <ul>
                <li><a href="admin.php"><i class="fas fa-th-large"></i> Dashboard</a></li>
                <li><a href="reservations.php"><i class="fas fa-clipboard-list"></i> Requests</a></li>
                <li><a href="content.php"><i class="fas fa-images"></i> Collection</a></li>
                <li><a href="users.php"><i class="fas fa-users"></i> Collectors</a></li>
                <li class="active"><a href="trash.php"><i class="fas fa-trash-alt"></i> Recycle Bin</a></li>
            </ul>
        </nav>
        <div class="sidebar-footer">
            <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </aside>

    <main class="main-content">
        <header class="top-bar">
            <div class="page-title">
                <h1>Recycle Bin</h1>
                <p>Restore deleted artworks or reservations, or permanently remove them.</p>
            </div>
            <div class="user-info">
                <span>Admin</span>
                <div class="avatar"><i class="fas fa-user"></i></div>
            </div>
        </header>

        <div class="cards-container">
            <div class="card full-width-table-card">
                
                <div class="table-controls">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="trashSearch" placeholder="Search deleted items...">
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="styled-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Item Name / Details</th>
                                <th>Source</th>
                                <th>Deleted Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="trashTableBody">
                            <?php if (empty($trash_items)): ?>
                                <tr><td colspan="5" class="text-center">Trash bin is empty.</td></tr>
                            <?php else: ?>
                                <?php foreach ($trash_items as $item): 
                                    // Parse item name (Name|JSON_Data)
                                    $parts = explode('|', $item['item_name'], 2);
                                    $displayName = $parts[0];
                                    
                                    // Determine badge color based on source
                                    $badgeClass = ($item['source'] === 'artworks') ? 'status-reserved' : 'status-pending';
                                ?>
                                <tr>
                                    <td>#<?= $item['id'] ?></td>
                                    <td><strong><?= htmlspecialchars($displayName) ?></strong></td>
                                    <td>
                                        <span class="status-badge <?= $badgeClass ?>">
                                            <?= ucfirst($item['source']) ?>
                                        </span>
                                    </td>
                                    <td><?= date('M d, Y h:i A', strtotime($item['deleted_at'])) ?></td>
                                    <td>
                                        <div class="actions">
                                            <button class="btn-icon edit" onclick="restoreItem(<?= $item['id'] ?>)" title="Restore Item">
                                                <i class="fas fa-undo"></i>
                                            </button>
                                            <button class="btn-icon delete" onclick="deletePermanently(<?= $item['id'] ?>)" title="Delete Permanently">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <script>
        // === RESTORE ITEM ===
        async function restoreItem(id) {
            if(!confirm('Are you sure you want to restore this item?')) return;
            
            const formData = new FormData();
            formData.append('id', id);
            formData.append('action', 'restore');
            
            try {
                const res = await fetch('restore_item.php', { method: 'POST', body: formData });
                const data = await res.json();
                
                if(data.status === 'success') {
                    alert('Item Restored Successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            } catch (err) {
                console.error(err);
                alert('An error occurred while restoring.');
            }
        }

        // === PERMANENT DELETE ===
        async function deletePermanently(id) {
            if(!confirm('Warning: This action cannot be undone. Delete permanently?')) return;
            
            const formData = new FormData();
            formData.append('id', id);
            formData.append('action', 'permanent_delete');
            
            try {
                const res = await fetch('restore_item.php', { method: 'POST', body: formData });
                const data = await res.json();
                
                if(data.status === 'success') {
                    // Remove row from table without reload for smoother UX
                    location.reload(); 
                } else {
                    alert('Error: ' + data.message);
                }
            } catch (err) {
                console.error(err);
                alert('An error occurred while deleting.');
            }
        }

        // === SEARCH LOGIC ===
        document.getElementById('trashSearch').addEventListener('keyup', function() {
            const val = this.value.toLowerCase();
            document.querySelectorAll('#trashTableBody tr').forEach(row => {
                const text = row.innerText.toLowerCase();
                row.style.display = text.includes(val) ? '' : 'none';
            });
        });
    </script>
</body>
</html>