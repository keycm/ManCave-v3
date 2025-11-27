<?php
session_start();
include 'config.php';

// --- SECURITY CHECK ---
if (!isset($_SESSION['username']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// --- DASHBOARD STATS ---
$stats = [
    'total_art' => 0,
    'pending_req' => 0,
    'sold_art' => 0,
    'users' => 0
];

// 1. Total Artworks
$res = mysqli_query($conn, "SELECT COUNT(*) as total FROM artworks");
if ($res) $stats['total_art'] = mysqli_fetch_assoc($res)['total'];

// 2. Pending Reservations
$res = mysqli_query($conn, "SELECT COUNT(*) as total FROM bookings WHERE status = 'pending' AND deleted_at IS NULL");
if ($res) $stats['pending_req'] = mysqli_fetch_assoc($res)['total'];

// 3. Sold Artworks
$res = mysqli_query($conn, "SELECT COUNT(*) as total FROM artworks WHERE status = 'Sold'");
if ($res) $stats['sold_art'] = mysqli_fetch_assoc($res)['total'];

// 4. Total Users
$res = mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role != 'admin'");
if ($res) $stats['users'] = mysqli_fetch_assoc($res)['total'];

// --- RECENT REQUESTS ---
$recent_bookings = [];
$sql_recent = "SELECT b.*, a.title as art_title, u.username as collector_name
               FROM bookings b 
               LEFT JOIN artworks a ON b.artwork_id = a.id 
               LEFT JOIN users u ON b.user_id = u.id
               WHERE b.deleted_at IS NULL 
               ORDER BY b.created_at DESC LIMIT 5";
$result_recent = mysqli_query($conn, $sql_recent);
if ($result_recent) {
    while ($row = mysqli_fetch_assoc($result_recent)) {
        $recent_bookings[] = $row;
    }
}

// --- CHART DATA (Requests per Month) ---
$selectedYear = date('Y');
$months = [];
$bookingsData = array_fill(0, 12, 0);

for ($m = 1; $m <= 12; $m++) {
    $months[] = date("M", mktime(0, 0, 0, $m, 1));
}

$query_chart = "SELECT MONTH(created_at) AS month, COUNT(*) AS total 
                FROM bookings 
                WHERE deleted_at IS NULL 
                AND YEAR(created_at) = $selectedYear 
                GROUP BY MONTH(created_at)";
$result_chart = mysqli_query($conn, $query_chart);
if ($result_chart) {
    while ($row = mysqli_fetch_assoc($result_chart)) {
        $bookingsData[$row['month'] - 1] = (int) $row['total'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | ManCave Gallery</title>
    
    <link rel="stylesheet" href="admin_new_style.css"> 
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;600;700&family=Pacifico&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.3.0/dist/chart.umd.min.js"></script>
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
                <li class="active"><a href="admin.php"><i class="fas fa-th-large"></i> Dashboard</a></li>
                <li><a href="reservations.php"><i class="fas fa-clipboard-list"></i> Requests</a></li>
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
                <h1>Gallery Overview</h1>
                <p>Welcome back, Admin. Here is your daily summary.</p>
            </div>
            <div class="user-info">
                <span>Admin</span>
                <div class="avatar"><i class="fas fa-user"></i></div>
            </div>
        </header>

        <div class="cards-container">
            
            <div class="card-row">
                <div class="card welcome-card">
                    <div class="welcome-text">
                        <h2>Hello, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h2>
                        <p>You have <strong style="color:var(--accent);"><?php echo $stats['pending_req']; ?></strong> pending reservation requests to review.</p>
                    </div>
                </div>

                <div class="stats-container">
                    <div class="card stat-card">
                        <span class="stat-number"><?php echo $stats['total_art']; ?></span>
                        <p class="stat-label">Total Artworks</p>
                    </div>
                    <div class="card stat-card">
                        <span class="stat-number" style="color: var(--status-pending);"><?php echo $stats['pending_req']; ?></span>
                        <p class="stat-label">Pending Requests</p>
                    </div>
                </div>
                
                <div class="stats-container">
                    <div class="card stat-card">
                        <span class="stat-number" style="color: var(--status-sold);"><?php echo $stats['sold_art']; ?></span>
                        <p class="stat-label">Sold Pieces</p>
                    </div>
                     <div class="card stat-card">
                        <span class="stat-number"><?php echo $stats['users']; ?></span>
                        <p class="stat-label">Registered Collectors</p>
                    </div>
                </div>
            </div> 
            
            <div class="card-row">
                <div class="card recent-card">
                    <h3>Recent Reservation Requests</h3>
                    <div class="table-responsive">
                        <table class="styled-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Collector</th>
                                    <th>Artwork Interest</th>
                                    <th>Viewing Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recent_bookings)): ?>
                                    <tr><td colspan="5" style="text-align:center; padding:20px;">No recent requests found.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($recent_bookings as $row): ?>
                                    <tr>
                                        <td>#<?php echo $row['id']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($row['collector_name'] ?? 'Guest'); ?></strong></td>
                                        <td><?php echo htmlspecialchars($row['art_title'] ?? 'Unknown Artwork'); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($row['preferred_date'])); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo strtolower($row['status']); ?>">
                                                <?php echo ucfirst($row['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div style="margin-top:15px; text-align:right;">
                        <a href="reservations.php" class="btn-text">View All Requests &rarr;</a>
                    </div>
                </div>

                <div class="card chart-card">
                    <h3>Monthly Activity</h3> 
                    <div class="bar-chart-container">
                        <canvas id="monthlyBookingsChart"></canvas>
                    </div>
                </div>
            </div> 
        </div>

    </main>

    <script>
        // --- Chart.js Configuration ---
        const chartLabels = <?php echo json_encode($months); ?>;
        const chartBookingsData = <?php echo json_encode($bookingsData); ?>;

        document.addEventListener('DOMContentLoaded', () => {
            const ctx = document.getElementById('monthlyBookingsChart');
            if (ctx) {
                new Chart(ctx.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: chartLabels,
                        datasets: [{
                            label: 'Reservations',
                            data: chartBookingsData,
                            backgroundColor: '#cd853f', // Warm Bronze Accent
                            borderRadius: 4,
                            barThickness: 15
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: { color: '#f0f0f0' },
                                ticks: { font: { family: "'Nunito Sans', sans-serif" } }
                            },
                            x: {
                                grid: { display: false },
                                ticks: { font: { family: "'Nunito Sans', sans-serif" } }
                            }
                        }
                    }
                });
            }
        });
    </script>

</body>
</html>