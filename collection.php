<?php
session_start();
include 'config.php';

// --- LOGIN LOGIC (For Modal) ---
if (isset($_POST['login'])) {     
    $identifier = $_POST['identifier'];     
    $password = $_POST['password'];      
    $sql = "SELECT * FROM users WHERE username=? OR email=? LIMIT 1";     
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $identifier, $identifier);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);     
    if ($result && mysqli_num_rows($result) === 1) {
        $row = mysqli_fetch_assoc($result);
        if (!empty($row['account_activation_hash'])) {
            $_SESSION['error_message'] = "Account not activated. Check email.";
            header("Location: verify_otp.php");
            exit();
        }
        if (password_verify($password, $row['password'])) {
            $_SESSION['username'] = $row['username'];
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['role'] = $row['role'];
            header("Location: collection.php");
            exit();
        } else {
            $_SESSION['error_message'] = "Invalid password!";
        }
    } else {
        $_SESSION['error_message'] = "User not found!";
    }
    if(isset($_SESSION['error_message'])) header("Location: collection.php?login=1");
    exit();
} 

// --- PAGINATION & DATA FETCHING ---
$loggedIn = isset($_SESSION['username']);
$limit = 9; // Artworks per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Count total artworks
$count_sql = "SELECT COUNT(*) FROM artworks";
$total_result = mysqli_query($conn, $count_sql);
$total_rows = mysqli_fetch_array($total_result)[0];
$total_pages = ceil($total_rows / $limit);

// Fetch Artworks for current page
$artworks = [];
$sql_art = "SELECT * FROM artworks ORDER BY status ASC, id DESC LIMIT $limit OFFSET $offset";
$res_art = mysqli_query($conn, $sql_art);
if ($res_art) {
    while ($row = mysqli_fetch_assoc($res_art)) {
        $artworks[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>The Collection | ManCave Gallery</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;600;700;800&family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&family=Pacifico&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <style>
        /* =========================================
           1. UI VARIABLES & RESET
           ========================================= */
        :root {
            --primary: #333333;       
            --secondary: #666666;     
            --accent-orange: #f36c21; /* Specific Orange from Image */
            
            --bg-light: #ffffff;      
            
            --font-main: 'Nunito Sans', sans-serif;       
            --font-head: 'Playfair Display', serif; 
            --font-script: 'Pacifico', cursive;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: var(--font-main);
            color: var(--secondary);
            background-color: var(--bg-light);
            line-height: 1.6;
            font-size: 0.95rem;
            overflow-x: hidden;
        }

        h1, h2, h3, h4, h5 {
            font-family: var(--font-head);
            color: var(--primary);
            margin-bottom: 1rem;
            line-height: 1.3;
        }

        a { text-decoration: none; color: inherit; transition: all 0.3s ease; }
        img { max-width: 100%; display: block; object-fit: cover; }
        ul { list-style: none; }

        /* =========================================
           2. UTILITIES
           ========================================= */
        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        .section-padding { padding: 20px 0 80px; }

        /* =========================================
           3. NAVBAR
           ========================================= */
        .navbar {
            position: fixed; top: 0; width: 100%;
            background: rgba(255, 255, 255, 0.98);
            padding: 15px 0;
            z-index: 1000; 
            transition: all 0.4s ease-in-out;
            border-bottom: 1px solid #eee;
        }

        .nav-container { display: flex; justify-content: space-between; align-items: center; }

        .logo {
            text-decoration: none; display: flex; flex-direction: row; gap: 8px;
            align-items: baseline; line-height: 1; white-space: nowrap;
        }
        .logo:hover { transform: scale(1.02); }
        .logo-top { font-family: var(--font-head); font-size: 1rem; font-weight: 700; color: var(--primary); letter-spacing: 1px; margin-bottom: 0; }
        .logo-main { font-family: var(--font-script); font-size: 1.8rem; font-weight: 400; transform: rotate(-2deg); margin: 0; padding: 0; }
        .logo-red { color: #ff4d4d; }
        .logo-text { color: var(--primary); }
        .logo-bottom { font-family: var(--font-main); font-size: 0.85rem; font-weight: 800; color: var(--primary); letter-spacing: 2px; text-transform: uppercase; margin: 0; }

        .nav-links { display: flex; gap: 30px; }
        .nav-links a { font-weight: 700; color: var(--primary); font-size: 1rem; position: relative; transition: color 0.3s; }
        .nav-links a:hover, .nav-links a.active { color: var(--accent-orange); }

        .btn-nav { background: var(--primary); color: #fff; padding: 10px 25px; border-radius: 50px; border: none; cursor: pointer; font-weight: 700; margin-left: 15px; font-size: 0.9rem; transition: 0.3s; }
        .btn-nav-outline { background: transparent; color: var(--primary); border: 2px solid var(--primary); padding: 8px 20px; border-radius: 50px; font-weight: 700; cursor: pointer; font-size: 0.9rem; transition: 0.3s; }

        .user-dropdown { position: relative; cursor: pointer; font-weight: 700; color: var(--primary); font-size: 1rem; }
        .dropdown-content { display: none; position: absolute; right: 0; top: 150%; background: #fff; box-shadow: 0 5px 15px rgba(0,0,0,0.1); border-radius: 8px; padding: 10px 0; min-width: 160px; z-index: 1001; }
        .user-dropdown:hover .dropdown-content { display: block; }
        .dropdown-content a { display: block; padding: 10px 20px; color: var(--primary); font-size: 0.9rem; text-decoration: none; }
        .mobile-menu-icon { display: none; font-size: 1.8rem; cursor: pointer; color: var(--primary); }

        /* =========================================
           4. HEADER (Aligned)
           ========================================= */
        .collection-header {
            padding-top: 140px; /* Space for fixed navbar */
            padding-bottom: 25px;
            margin-bottom: 40px;
            border-bottom: 1px solid #eaeaea; 
            background-color: transparent;
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .collection-header h1 {
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--primary);
            margin: 0;
            font-family: var(--font-head);
            letter-spacing: -0.5px;
        }

        .filter-actions {
            display: flex;
            align-items: center;
            gap: 30px;
        }

        .filter-link {
            text-decoration: none;
            color: var(--secondary);
            font-weight: 700;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: color 0.3s ease;
            cursor: pointer;
        }

        .filter-link i { font-size: 1rem; color: #bbb; transition: color 0.3s ease; }
        .filter-link:hover { color: var(--accent-orange); }
        .filter-link:hover i { color: var(--accent-orange); }

        .sort-dropdown {
            border: 1px solid #e0e0e0;
            padding: 8px 20px;
            border-radius: 50px;
            background: #fff;
            color: var(--primary);
            font-weight: 700;
            font-size: 0.85rem;
            text-transform: uppercase;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
        }

        .sort-dropdown:hover {
            border-color: var(--accent-orange);
            color: var(--accent-orange);
            box-shadow: 0 4px 12px rgba(243, 108, 33, 0.15);
            transform: translateY(-1px);
        }

        /* =========================================
           5. FLAT GRID LAYOUT
           ========================================= */
        .collection-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 40px 30px; 
            padding-bottom: 40px;
        }

        .art-card {
            background: transparent;
            border: none;
            box-shadow: none;
            transition: transform 0.3s ease;
        }

        .art-image-wrapper {
            position: relative;
            width: 100%;
            aspect-ratio: 4/5; 
            overflow: hidden;
            background: #f4f4f4;
            margin-bottom: 15px; 
            border-radius: 8px; /* Slight rounding on image */
        }

        .art-link-wrapper {
            position: relative;
            width: 100%;
            height: 100%;
            display: block;
            overflow: hidden;
        }

        .art-image-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .art-card:hover .art-image-wrapper img {
            transform: scale(1.05);
        }

        /* Explore Overlay */
        .explore-overlay {
            position: absolute; top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            opacity: 0; transition: opacity 0.4s ease;
            z-index: 3;
        }

        .art-card:hover .explore-overlay {
            opacity: 1;
        }

        .explore-icon {
            width: 60px; height: 60px;
            border: 2px solid rgba(255, 255, 255, 0.8);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            color: rgba(255, 255, 255, 0.9);
            font-size: 24px;
            animation: pulseRing 2s ease-in-out infinite;
            margin-bottom: 15px;
            position: relative;
            z-index: 5;
            overflow: hidden;
        }

        .explore-icon::before {
            content: '';
            position: absolute;
            width: 100%;
            height: 100%;
            border-radius: 50%;
            backdrop-filter: blur(8px);
            top: 0;
            left: 0;
            z-index: -1;
            pointer-events: none;
        }

        .explore-text {
            color: rgba(255, 255, 255, 0.9);
            font-size: 0.85rem; font-weight: 700;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            position: relative;
            z-index: 5;
        }

        @keyframes pulseRing {
            0%, 100% {
                transform: scale(1);
                box-shadow: 0 0 0 0 rgba(255, 255, 255, 0.7);
            }
            50% {
                box-shadow: 0 0 0 15px rgba(255, 255, 255, 0);
            }
        }

        /* Minimal Status Badge */
        .badge {
            position: absolute; top: 10px; left: 10px;
            padding: 5px 12px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            color: #fff;
            z-index: 2;
        }
        .available { background: #27ae60; }
        .reserved { background: #f39c12; }
        .sold { background: #c0392b; }

        /* Card Text Content */
        .art-content { padding: 0; text-align: left; }
        
        .art-title {
            font-size: 1.1rem;
            font-weight: 800;
            color: var(--accent-orange); 
            text-transform: uppercase;
            margin-bottom: 2px;
            line-height: 1.2;
            letter-spacing: 0.5px;
        }

        .art-meta-row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            margin-bottom: 8px;
        }

        .artist-name { font-size: 0.95rem; color: #555; font-style: italic; font-weight: 600; }
        .art-dims { font-size: 0.9rem; color: #999; }

        .art-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 5px;
            padding-top: 10px;
            border-top: 1px solid #f9f9f9;
        }

        .price {
            font-family: var(--font-main);
            font-weight: 600;
            color: #888; 
            font-size: 1.1rem;
        }

        /* Circular Action Buttons */
        .action-buttons { display: flex; gap: 10px; }

        .btn-circle {
            width: 38px; height: 38px;
            border-radius: 50%;
            border: 1px solid #ddd;
            background: transparent;
            color: var(--accent-orange);
            display: flex; align-items: center; justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.95rem;
        }

        .btn-circle:hover {
            border-color: var(--accent-orange);
            background: var(--accent-orange);
            color: #fff;
        }
        
        .btn-circle.disabled {
            border-color: #eee;
            color: #ccc;
            cursor: not-allowed;
        }
        .btn-circle.disabled:hover { background: transparent; color: #ccc; }

        /* =========================================
           6. PAGINATION
           ========================================= */
        .pagination { display: flex; justify-content: center; gap: 10px; margin-top: 60px; }
        .page-link {
            display: flex; align-items: center; justify-content: center;
            width: 40px; height: 40px;
            border: 1px solid #ddd; border-radius: 50%;
            color: #333; font-weight: 600; transition: 0.3s; background: #fff;
        }
        .page-link:hover, .page-link.active {
            background: #333; border-color: #333; color: #fff;
        }
        .page-link.disabled { opacity: 0.5; cursor: not-allowed; pointer-events: none; }

        /* =========================================
           7. FOOTER
           ========================================= */
        footer { background: #1a1a1a; color: #bbb; padding: 80px 0 30px; }
        .footer-grid { display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 50px; margin-bottom: 50px; }
        .footer-about h3 { color: #fff; margin-bottom: 20px; font-family: var(--font-head); font-size: 1.6rem; }
        .socials a { display: inline-flex; width: 40px; height: 40px; background: #333; color: #fff; align-items: center; justify-content: center; border-radius: 50%; margin-right: 10px; transition: 0.3s; }
        .socials a:hover { background: var(--accent-orange); }
        .footer-bottom { border-top: 1px solid #333; padding-top: 30px; text-align: center; font-size: 0.9rem; }

        /* =========================================
           8. MODALS
           ========================================= */
        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); backdrop-filter: blur(5px); display: flex; align-items: center; justify-content: center; opacity: 0; visibility: hidden; transition: 0.3s; z-index: 2000; }
        .modal-overlay.active { opacity: 1; visibility: visible; }
        .modal-card { background: #fff; padding: 40px; border-radius: 12px; width: 500px; max-width: 90%; position: relative; transform: translateY(20px); transition: 0.3s; }
        .modal-overlay.active .modal-card { transform: translateY(0); }
        .modal-close { position: absolute; top: 15px; right: 15px; background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #888; }
        .btn-full { width: 100%; background: var(--primary); color: #fff; padding: 14px; border-radius: 8px; border: none; font-weight: 700; cursor: pointer; margin-top: 10px; }
        .form-group input, .form-group textarea { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 6px; margin-bottom: 15px; }

        /* RESPONSIVE */
        @media (max-width: 768px) {
            .header-content { flex-direction: column; align-items: flex-start; }
            .filter-actions { width: 100%; justify-content: space-between; }
            .collection-grid { grid-template-columns: 1fr; gap: 30px; }
        }
    </style>
</head>
<body>

    <nav class="navbar">
        <div class="container nav-container">
            <a href="index.php" class="logo">
                <span class="logo-top">THE</span>
                <span class="logo-main">
                    <span class="logo-red">M</span><span class="logo-text">an</span><span class="logo-red">C</span><span class="logo-text">ave</span>
                </span>
                <span class="logo-bottom">GALLERY</span>
            </a>
            
            <ul class="nav-links">
                <li><a href="index.php#home">Home</a></li>
                <li><a href="collection.php" class="active">Collection</a></li>
                <li><a href="index.php#artists">Artists</a></li>
                <li><a href="index.php#services">Services</a></li>
                <li><a href="index.php#contact">Visit</a></li>
            </ul>
            
            <div class="nav-actions">
                <?php if ($loggedIn): ?>
                    <div class="user-dropdown">
                        <span class="user-greeting"><i class="far fa-user-circle"></i> <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                        <div class="dropdown-content">
                            <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                                <a href="admin.php"><i class="fas fa-cog"></i> Dashboard</a>
                            <?php endif; ?>
                            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                        </div>
                    </div>
                <?php else: ?>
                    <button id="openSignupBtn" class="btn-nav-outline">Sign Up</button>
                    <button id="openLoginBtn" class="btn-nav">Sign In</button>
                <?php endif; ?>
            </div>
            <div class="mobile-menu-icon" style="color: var(--primary);"><i class="fas fa-bars"></i></div>
        </div>
    </nav>

    <div class="container">
        <header class="collection-header">
            <div class="header-content">
                <h1>All Artworks</h1>
                <div class="filter-actions">
                    <a href="#" class="filter-link">
                        Followed Artists <i class="fas fa-user-friends"></i>
                    </a>
                    <a href="#" class="filter-link">
                        My Favorites <i class="fas fa-heart" style="color: var(--accent-orange);"></i>
                    </a>
                    <div class="sort-dropdown">
                        <span>Sort By</span> <i class="fas fa-chevron-down"></i>
                    </div>
                </div>
            </div>
        </header>
    </div>

    <section class="section-padding">
        <div class="container">
            
            <div class="collection-grid">
                <?php if (empty($artworks)): ?>
                    <div class="col-12 text-center" style="grid-column: 1/-1; padding: 50px;">
                        <h3>No artworks found.</h3>
                        <p>Please check back later for new additions.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($artworks as $art): 
                        $isAvailable = ($art['status'] === 'Available');
                        $statusClass = strtolower($art['status']);
                        $imgSrc = !empty($art['image_path']) ? 'uploads/'.$art['image_path'] : 'img-21.jpg';
                    ?>
                    
                    <div class="art-card" data-aos="fade-up">
                        <div class="art-image-wrapper">
                            <?php if(!$isAvailable): ?>
                                <span class="badge <?php echo $statusClass; ?>"><?php echo $art['status']; ?></span>
                            <?php endif; ?>
                            
                            <a href="artwork_details.php?id=<?php echo $art['id']; ?>" class="art-link-wrapper">
                                <img src="<?php echo htmlspecialchars($imgSrc); ?>" alt="<?php echo htmlspecialchars($art['title']); ?>">
                                <div class="explore-overlay">
                                    <div class="explore-icon">
                                        <i class="fas fa-eye"></i>
                                    </div>
                                    <p class="explore-text">CLICK TO VIEW</p>
                                </div>
                            </a>
                        </div>
                        
                        <div class="art-content">
                            <div class="art-title"><?php echo htmlspecialchars($art['title']); ?></div>
                            
                            <div class="art-meta-row">
                                <span class="artist-name"><?php echo htmlspecialchars($art['artist']); ?></span>
                                <span class="art-dims">16" x 12"</span> </div>
                            
                            <div class="art-footer">
                                <span class="price">Php <?php echo number_format($art['price']); ?></span>
                                
                                <div class="action-buttons">
                                    <button class="btn-circle" title="Add to Favorites">
                                        <i class="far fa-heart"></i>
                                    </button>
                                    
                                    <?php if($isAvailable): ?>
                                        <button class="btn-circle" onclick="openReserveModal(<?php echo $art['id']; ?>, '<?php echo addslashes($art['title']); ?>')" title="Reserve Artwork">
                                            <i class="fas fa-shopping-cart"></i>
                                        </button>
                                    <?php else: ?>
                                        <button class="btn-circle disabled" title="Unavailable">
                                            <i class="fas fa-ban"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page-1; ?>" class="page-link">&laquo;</a>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?page=<?php echo $i; ?>" class="page-link <?php echo ($i == $page) ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>

                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page+1; ?>" class="page-link">&raquo;</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>

        </div>
    </section>

    <footer>
        <div class="container">
            <div class="footer-grid">
                <div class="footer-about">
                    <h3>ManCave Gallery</h3>
                    <p>Where passion meets preservation.</p>
                    <div class="socials">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                    </div>
                </div>
                <div class="footer-links">
                    <h4>Explore</h4>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <li><a href="collection.php">Collection</a></li>
                        <li><a href="login.php">Admin</a></li>
                    </ul>
                </div>
                <div class="footer-contact">
                    <h4>Contact</h4>
                    <p><i class="fas fa-envelope"></i> info@mancave.gallery</p>
                    <p><i class="fas fa-phone"></i> +63 912 345 6789</p>
                </div>
            </div>
            <div class="footer-bottom">
                &copy; 2025 Man Cave Art Gallery. All Rights Reserved.
            </div>
        </div>
    </footer>

    <div class="modal-overlay" id="loginModal">
        <div class="modal-card small">
            <button class="modal-close">&times;</button>
            <h3>Member Login</h3>
            <p>Please log in to reserve artworks.</p>
            <?php if(isset($_SESSION['error_message']) && isset($_GET['login'])): ?>
                <div class="alert-error"><?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?></div>
            <?php endif; ?>
            <form action="collection.php" method="POST">
                <div class="form-group">
                    <input type="text" name="identifier" placeholder="Username or Email" required>
                </div>
                <div class="form-group">
                    <input type="password" name="password" placeholder="Password" required>
                </div>
                <button type="submit" name="login" class="btn-full">Log In</button>
                <div class="modal-footer-link">
                    Don't have an account? <a href="index.php?signup=1">Sign Up</a>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="reserveModal">
        <div class="modal-card">
            <button class="modal-close">&times;</button>
            <h3>Reserve Artwork</h3>
            <p>We will hold this piece for 48 hours.</p>
            <form action="submit_booking.php" method="POST">
                <input type="hidden" id="res_art_id" name="artwork_id">
                <div class="form-group">
                    <label>Selected Artwork</label>
                    <input type="text" id="res_art_title" name="artwork_title" readonly class="readonly">
                </div>
                <div class="form-group">
                    <label>Preferred Viewing Date</label>
                    <input type="date" name="preferred_date" required min="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="form-group">
                    <label>Notes</label>
                    <textarea name="remarks" rows="3" placeholder="Any specific requests?"></textarea>
                </div>
                <button type="submit" name="submit_reservation" class="btn-full">Confirm Reservation</button>
            </form>
        </div>
    </div>

    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        AOS.init({ duration: 800, offset: 50 });

        // Modal Logic
        const loginModal = document.getElementById('loginModal');
        const reserveModal = document.getElementById('reserveModal');
        const closeBtns = document.querySelectorAll('.modal-close');

        function closeModal() {
            document.querySelectorAll('.modal-overlay').forEach(el => el.classList.remove('active'));
        }

        closeBtns.forEach(btn => btn.addEventListener('click', closeModal));
        window.addEventListener('click', (e) => {
            if (e.target.classList.contains('modal-overlay')) closeModal();
        });

        document.getElementById('openLoginBtn')?.addEventListener('click', () => {
            closeModal(); loginModal.classList.add('active');
        });
        document.getElementById('openSignupBtn')?.addEventListener('click', () => {
            window.location.href = "index.php?signup=1";
        });

        window.openReserveModal = function(id, title) {
            <?php if(!$loggedIn): ?>
                loginModal.classList.add('active');
                return;
            <?php endif; ?>
            document.getElementById('res_art_id').value = id;
            document.getElementById('res_art_title').value = title;
            reserveModal.classList.add('active');
        }

        <?php if(isset($_GET['login'])): ?> loginModal.classList.add('active'); <?php endif; ?>

        // Navbar Scroll Logic
        window.addEventListener('scroll', () => {
            const navbar = document.querySelector('.navbar');
            if(window.scrollY > 50) navbar.style.boxShadow = "0 2px 10px rgba(0,0,0,0.1)";
            else navbar.style.boxShadow = "none";
        });
    </script>
</body>
</html>