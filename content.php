<?php
session_start();
include 'config.php';

// --- SECURITY CHECK ---
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// --- FETCH DATA ---
$artworks = [];
$sql_art = "SELECT * FROM artworks ORDER BY id DESC";
$res_art = mysqli_query($conn, $sql_art);
if ($res_art) {
    while ($row = mysqli_fetch_assoc($res_art)) {
        $artworks[] = $row;
    }
}

$announcement = null;
$res_ann = mysqli_query($conn, "SELECT * FROM announcements ORDER BY created_at DESC LIMIT 1");
if ($res_ann) $announcement = mysqli_fetch_assoc($res_ann);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Collection | ManCave Admin</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;600;700&family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&family=Pacifico&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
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
                <li class="active"><a href="content.php"><i class="fas fa-images"></i> Collection</a></li>
                <li><a href="users.php"><i class="fas fa-users"></i> Collectors</a></li>
                <li><a href="trash.php"><i class="fas fa-trash-alt"></i> Recycle Bin</a></li>
            </ul>
        </nav>
        <div class="sidebar-footer">
            <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </aside>

    <main class="main-content">
        <header class="top-bar">
            <div class="page-title">
                <h1>Collection Management</h1>
                <p>Curate your gallery inventory and announcements.</p>
            </div>
            <div class="user-info">
                <span>Admin</span>
                <div class="avatar"><i class="fas fa-user"></i></div>
            </div>
        </header>

        <div class="content-wrapper">
            
            <div class="tabs">
                <button class="tab-btn active" onclick="openTab(event, 'inventory')">Artwork Inventory</button>
                <button class="tab-btn" onclick="openTab(event, 'announcements')">Announcements</button>
            </div>

            <div id="inventory" class="tab-pane active">
                <div class="grid-layout">
                    <div class="card form-card">
                        <h3><i class="fas fa-plus-circle"></i> Add New Piece</h3>
                        <form id="artworkForm" enctype="multipart/form-data">
                            <input type="hidden" id="art-id" name="id">
                            
                            <div class="form-group">
                                <label>Artwork Title</label>
                                <input type="text" id="art-title" name="title" required placeholder="e.g., Starry Night">
                            </div>
                            
                            <div class="form-group">
                                <label>Artist Name</label>
                                <input type="text" id="art-artist" name="artist" required placeholder="e.g., Vincent van Gogh">
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label>Price (PHP)</label>
                                    <input type="number" id="art-price" name="price" step="0.01" required placeholder="0.00">
                                </div>
                                <div class="form-group">
                                    <label>Status</label>
                                    <select id="art-status" name="status">
                                        <option value="Available">Available</option>
                                        <option value="Reserved">Reserved</option>
                                        <option value="Sold">Sold</option>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Description</label>
                                <textarea id="art-desc" name="description" rows="3" placeholder="Details about the medium, size, etc."></textarea>
                            </div>

                            <div class="form-group">
                                <label>Artwork Image</label>
                                <div class="file-input-wrapper">
                                    <input type="file" id="art-img" name="image" accept="image/*">
                                    <span><i class="fas fa-cloud-upload-alt"></i> Choose File</span>
                                </div>
                            </div>

                            <button type="submit" class="btn-primary full-width">
                                <span id="art-btn-text">Add to Collection</span>
                            </button>
                            <button type="button" id="cancelEdit" class="btn-text full-width" style="display:none;">Cancel Edit</button>
                        </form>
                    </div>

                    <div class="card list-card">
                        <h3>Current Inventory</h3>
                        <div class="table-responsive">
                            <table class="styled-table">
                                <thead>
                                    <tr>
                                        <th width="60">Image</th>
                                        <th>Details</th>
                                        <th>Status</th>
                                        <th width="80">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($artworks)): ?>
                                        <tr><td colspan="4" class="text-center">No artworks found.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($artworks as $art): 
                                            $img = !empty($art['image_path']) ? 'uploads/'.$art['image_path'] : 'kanto.png';
                                            $statusClass = strtolower($art['status']);
                                        ?>
                                        <tr data-id="<?= $art['id'] ?>">
                                            <td>
                                                <div class="img-thumb">
                                                    <img src="<?= htmlspecialchars($img) ?>" alt="Art">
                                                </div>
                                            </td>
                                            <td>
                                                <div class="art-info">
                                                    <strong><?= htmlspecialchars($art['title']) ?></strong>
                                                    <span class="artist"><?= htmlspecialchars($art['artist']) ?></span>
                                                    <span class="price">₱<?= number_format($art['price'], 2) ?></span>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge <?= $statusClass ?>"><?= $art['status'] ?></span>
                                            </td>
                                            <td>
                                                <div class="actions">
                                                    <button class="btn-icon edit" onclick='editArtwork(<?= json_encode($art) ?>)'><i class="fas fa-pen"></i></button>
                                                    <button class="btn-icon delete" onclick="deleteArtwork(<?= $art['id'] ?>)"><i class="fas fa-trash"></i></button>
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
            </div>

            <div id="announcements" class="tab-pane">
                <div class="card center-card">
                    <h3>Homepage Announcement</h3>
                    <p class="subtitle">Update the banner message displayed on the homepage.</p>
                    <form id="announcementForm">
                        <div class="form-group">
                            <label>Title</label>
                            <input type="text" name="title" value="<?= htmlspecialchars($announcement['title'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Content</label>
                            <textarea name="content" rows="5" required><?= htmlspecialchars($announcement['content'] ?? '') ?></textarea>
                        </div>
                        <button type="submit" class="btn-primary">Publish Announcement</button>
                    </form>
                </div>
            </div>

        </div>
    </main>

    <script>
        // Tab Switching
        function openTab(evt, tabName) {
            document.querySelectorAll('.tab-pane').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            document.getElementById(tabName).classList.add('active');
            evt.currentTarget.classList.add('active');
        }

        // Artwork CRUD
        const artForm = document.getElementById('artworkForm');
        const cancelBtn = document.getElementById('cancelEdit');
        const btnText = document.getElementById('art-btn-text');

        artForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(artForm);
            const action = document.getElementById('art-id').value ? 'update' : 'add';
            
            try {
                const res = await fetch(`artworks.php?action=${action}`, { method: 'POST', body: formData });
                const data = await res.json();
                if(data.success) {
                    alert('Saved successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            } catch (err) { console.error(err); alert('Request failed.'); }
        });

        function editArtwork(art) {
            document.getElementById('art-id').value = art.id;
            document.getElementById('art-title').value = art.title;
            document.getElementById('art-artist').value = art.artist;
            document.getElementById('art-price').value = art.price;
            document.getElementById('art-status').value = art.status;
            document.getElementById('art-desc').value = art.description || '';
            
            btnText.textContent = "Update Artwork";
            cancelBtn.style.display = 'block';
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        cancelBtn.addEventListener('click', () => {
            artForm.reset();
            document.getElementById('art-id').value = '';
            btnText.textContent = "Add to Collection";
            cancelBtn.style.display = 'none';
        });

        async function deleteArtwork(id) {
            if(!confirm('Move this artwork to trash?')) return;
            const formData = new FormData();
            formData.append('id', id);
            
            try {
                const res = await fetch(`artworks.php?action=delete`, { method: 'POST', body: formData });
                const data = await res.json();
                if(data.success) location.reload();
                else alert('Error deleting item.');
            } catch(err) { alert('Request failed.'); }
        }

        // Announcement
        document.getElementById('announcementForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            await fetch('manage_announcements.php', { method: 'POST', body: formData });
            alert('Announcement Updated!');
        });
    </script>
</body>
</html>