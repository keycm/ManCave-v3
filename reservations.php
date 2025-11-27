<?php
session_start();
include 'config.php';

// --- SECURITY CHECK ---
if (!isset($_SESSION['username']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// --- FETCH RESERVATIONS ---
// Joins bookings with users and artworks to get full details
$reservations = [];
$sql = "SELECT b.*, u.email, a.title as art_title, a.image_path as art_image, a.price 
        FROM bookings b
        LEFT JOIN users u ON b.user_id = u.id
        LEFT JOIN artworks a ON b.artwork_id = a.id
        WHERE b.deleted_at IS NULL
        ORDER BY b.created_at DESC";

$result = mysqli_query($conn, $sql);
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $reservations[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Requests | ManCave Admin</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;600;700&family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <link rel="stylesheet" href="admin_new_style.css">
    
    <style>
        /* Specific styles for this page */
        .art-thumb-small {
            width: 60px; height: 60px; 
            border-radius: 6px; 
            object-fit: cover;
            border: 1px solid #ddd;
        }
        .collector-info strong { display: block; color: var(--primary); font-size: 0.95rem; }
        .collector-info small { color: var(--secondary); font-size: 0.85rem; }
        .art-info-cell { display: flex; align-items: center; gap: 15px; }
        .art-text h5 { margin: 0; font-size: 1rem; font-weight: 700; }
        .art-text span { font-size: 0.85rem; color: var(--accent); font-weight: 600; }
    </style>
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
                <li class="active"><a href="reservations.php"><i class="fas fa-clipboard-list"></i> Requests</a></li>
                <li><a href="content.php"><i class="fas fa-images"></i> Collection</a></li>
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
                <h1>Reservation Requests</h1>
                <p>Manage pending artwork reservations and viewing appointments.</p>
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
                        <input type="text" id="requestSearch" placeholder="Search collector, artwork...">
                    </div>
                    <div class="filter-group">
                        <button class="filter-btn active" onclick="filterTable('all')">All</button>
                        <button class="filter-btn" onclick="filterTable('pending')">Pending</button>
                        <button class="filter-btn" onclick="filterTable('approved')">Approved</button>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="styled-table">
                        <thead>
                            <tr>
                                <th>Artwork Details</th>
                                <th>Collector</th>
                                <th>Viewing Date</th>
                                <th>Message</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="reservationsTableBody">
                            <?php if (empty($reservations)): ?>
                                <tr><td colspan="6" class="text-center">No reservation requests found.</td></tr>
                            <?php else: ?>
                                <?php foreach ($reservations as $res): 
                                    $img = !empty($res['art_image']) ? 'uploads/'.$res['art_image'] : 'https://via.placeholder.com/60';
                                    $statusClass = strtolower($res['status']);
                                ?>
                                <tr data-status="<?= $statusClass ?>">
                                    <td>
                                        <div class="art-info-cell">
                                            <img src="<?= htmlspecialchars($img) ?>" alt="Art" class="art-thumb-small">
                                            <div class="art-text">
                                                <h5><?= htmlspecialchars($res['art_title'] ?? 'Unknown Artwork') ?></h5>
                                                <span>₱<?= number_format($res['price'] ?? 0, 2) ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    
                                    <td>
                                        <div class="collector-info">
                                            <strong><?= htmlspecialchars($res['full_name']) ?></strong>
                                            <small><?= htmlspecialchars($res['email']) ?></small>
                                        </div>
                                    </td>

                                    <td>
                                        <?= date('M d, Y', strtotime($res['preferred_date'])) ?>
                                    </td>

                                    <td>
                                        <span title="<?= htmlspecialchars($res['special_requests']) ?>">
                                            <?= htmlspecialchars(substr($res['special_requests'], 0, 30)) . (strlen($res['special_requests']) > 30 ? '...' : '') ?>
                                        </span>
                                    </td>

                                    <td>
                                        <span class="badge <?= $statusClass ?>">
                                            <?= ucfirst($res['status']) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <div class="actions">
                                            <?php if ($res['status'] === 'pending'): ?>
                                                <button class="btn-icon edit" onclick="processBooking(<?= $res['id'] ?>, 'approved')" title="Approve & Reserve Art">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                                <button class="btn-icon delete" onclick="processBooking(<?= $res['id'] ?>, 'rejected')" title="Reject">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            <?php elseif ($res['status'] === 'approved'): ?>
                                                <button class="btn-icon delete" onclick="processBooking(<?= $res['id'] ?>, 'delete')" title="Move to Trash">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            <?php else: ?>
                                                <button class="btn-icon delete" onclick="processBooking(<?= $res['id'] ?>, 'delete')" title="Move to Trash">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            <?php endif; ?>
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
        // === FILTERING ===
        function filterTable(status) {
            const rows = document.querySelectorAll('#reservationsTableBody tr');
            document.querySelectorAll('.filter-btn').forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');

            rows.forEach(row => {
                if (status === 'all' || row.dataset.status === status) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        // === SEARCH ===
        document.getElementById('requestSearch').addEventListener('keyup', function() {
            const val = this.value.toLowerCase();
            document.querySelectorAll('#reservationsTableBody tr').forEach(row => {
                const text = row.innerText.toLowerCase();
                row.style.display = text.includes(val) ? '' : 'none';
            });
        });

        // === ACTION HANDLING ===
        async function processBooking(id, action) {
            let confirmMsg = action === 'approved' 
                ? 'Approve this request? This will mark the artwork as RESERVED.' 
                : (action === 'delete' ? 'Move this record to trash?' : 'Reject this request?');

            if(!confirm(confirmMsg)) return;

            const formData = new FormData();
            formData.append('id', id);
            formData.append('action', action);

            try {
                // Ensure you have update_booking.php (I provided this logic in a previous step)
                // If using the previous PHP-redirect version, this fetch might need tweaking.
                // Assuming standard form post behavior or AJAX:
                
                const response = await fetch('update_booking.php', {
                    method: 'POST',
                    body: formData
                });
                
                // Since update_booking.php uses alerts/redirects in standard PHP, 
                // we reload to see changes.
                window.location.reload();

            } catch (error) {
                console.error(error);
                alert('An error occurred.');
            }
        }
    </script>
</body>
</html>