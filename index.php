<?php
session_start();
include 'config.php';
// Ensure reset_mailer.php is correctly linked
require_once __DIR__ . '/reset_mailer.php'; 

// --- 1. LOGIN LOGIC ---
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
            $_SESSION['error_message'] = "Account not activated. Check your email for OTP.";
            $_SESSION['otp_email'] = $row['email'];
            header("Location: verify_otp.php");
            exit();
        }
        if (password_verify($password, $row['password'])) {
            $_SESSION['username'] = $row['username'];
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['role'] = $row['role'];
            header("Location: " . ($row['role'] == 'admin' ? 'admin.php' : 'index.php'));
            exit();
        } else {
            $_SESSION['error_message'] = "Invalid password!";
        }
    } else {
        $_SESSION['error_message'] = "User not found!";
    }
    if(isset($_SESSION['error_message'])) {
        header("Location: index.php?login=1");
        exit();
    }
} 

// --- 2. SIGNUP LOGIC (Handles Modal Submission) ---
if (isset($_POST['sign'])) {
    $name = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
  
    if (empty($name) || empty($email) || empty($password)) {
        $_SESSION['error_message'] = "All fields are required!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error_message'] = "Valid email is required!";
    } elseif (strlen($password) < 8) {
        $_SESSION['error_message'] = "Password must be at least 8 characters!";
    } elseif ($password !== $confirm_password) {
        $_SESSION['error_message'] = "Passwords do not match!";
    } else {
        $check_sql = "SELECT id FROM users WHERE email = ?";
        $stmt = $conn->prepare($check_sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
  
        if ($stmt->num_rows > 0) {
            $_SESSION['error_message'] = "Email already registered!";
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $otp = random_int(100000, 999999);
            $otp_expiry = date("Y-m-d H:i:s", time() + 60 * 10); 
  
            $sql = "INSERT INTO users (username, email, password, account_activation_hash, reset_token_expires_at) VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            if ($stmt) {
                $stmt->bind_param("sssss", $name, $email, $password_hash, $otp, $otp_expiry);
                if ($stmt->execute()) {
                    // Send OTP Email
                    $mail->setFrom("noreply@example.com", "ManCave Gallery");
                    $mail->addAddress($email);
                    $mail->Subject = "Account Activation OTP";
                    $mail->isHTML(true);
                    $mail->Body = "<h3>Welcome to ManCave!</h3><p>Your activation code is: <b>$otp</b></p>";
                    
                    try {
                        $mail->send();
                        $_SESSION['otp_email'] = $email;
                        $_SESSION['success_message'] = "Registration successful! Check email for OTP.";
                        header("Location: verify_otp.php"); 
                        exit;
                    } catch (Exception $e) {
                        $_SESSION['error_message'] = "Mailer Error: " . $mail->ErrorInfo;
                    }
                } else {
                    $_SESSION['error_message'] = "Database Error.";
                }
            }
        }
    }
    if(isset($_SESSION['error_message'])) {
        header("Location: index.php?signup=1");
        exit();
    }
}

// --- DATA FETCHING ---
$loggedIn = isset($_SESSION['username']);
$artworks = [];
$sql_art = "SELECT * FROM artworks ORDER BY status ASC, id DESC LIMIT 6";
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
    <title>The ManCave Art Gallery</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;600;700;800&family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&family=Pacifico&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link rel="stylesheet" href="style.css">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <style>
        /* === MODIFIED USER DROPDOWN (Click to Toggle) === */
        .user-dropdown.active .dropdown-content { 
            display: block; 
            animation: fadeIn 0.2s ease-out;
        }

        /* === NOTIFICATION STYLES === */
        .notification-wrapper { position: relative; margin-left: 20px; display: inline-block; }
        .notif-btn { background: none; border: none; color: var(--primary); font-size: 1.2rem; cursor: pointer; position: relative; transition: 0.3s; padding: 5px; }
        .navbar.scrolled .notif-btn { color: var(--primary); } 
        .notif-btn:hover { color: var(--accent); transform: scale(1.1); }
        .notif-badge { 
            position: absolute; top: -2px; right: -2px; 
            background: var(--brand-red); color: white; 
            font-size: 0.65rem; font-weight: bold; 
            padding: 2px 6px; border-radius: 50%; 
            min-width: 18px; text-align: center;
            border: 2px solid white;
        }
        .notif-dropdown {
            display: none; position: absolute; right: -10px; top: 160%; 
            width: 320px; background: white; border-radius: 12px; 
            box-shadow: 0 10px 40px rgba(0,0,0,0.15); border: 1px solid #eee; 
            z-index: 1100; overflow: hidden; transform-origin: top right;
            animation: fadeIn 0.2s ease-out;
        }
        @keyframes fadeIn { from { opacity: 0; transform: scale(0.95); } to { opacity: 1; transform: scale(1); } }
        .notif-dropdown.active { display: block; }
        .notif-header { 
            padding: 15px; border-bottom: 1px solid #f0f0f0; 
            display: flex; justify-content: space-between; align-items: center; 
            font-weight: 800; background: #fafafa; font-size: 0.95rem; color: var(--primary);
        }
        .small-btn { border: none; background: none; font-size: 0.8rem; cursor: pointer; font-weight: 700; color: var(--accent); text-transform: uppercase; letter-spacing: 0.5px; }
        .small-btn:hover { color: var(--accent-hover); }
        .notif-list { max-height: 350px; overflow-y: auto; list-style: none; margin: 0; padding: 0; }
        .notif-item { 
            padding: 15px; border-bottom: 1px solid #f9f9f9; 
            font-size: 0.9rem; transition: 0.2s; cursor: pointer; display: flex; flex-direction: column; gap: 5px;
        }
        .notif-item:hover { background: #fdfbf7; }
        .notif-item.unread { background: #fff8f0; border-left: 4px solid var(--accent); }
        .notif-msg { color: #444; line-height: 1.4; }
        .notif-time { font-size: 0.75rem; color: #999; font-weight: 600; }
        .no-notif { padding: 30px; text-align: center; color: #999; font-style: italic; }
        
        /* Nav alignment fix */
        .nav-actions { display: flex; align-items: center; }

        /* =========================================
           NEW CARD DESIGN FOR LATEST ARRIVALS
           ========================================= */
        :root {
            --accent-orange: #f36c21; 
        }

        .latest-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 40px 30px;
            padding-bottom: 40px;
        }

        .art-card-new {
            background: transparent;
            border: none;
            box-shadow: none;
            transition: transform 0.3s ease;
        }
        .art-card-new:hover { transform: translateY(-5px); }

        .art-img-wrapper-new {
            position: relative;
            width: 100%;
            aspect-ratio: 4/5; 
            overflow: hidden;
            background: #f4f4f4;
            margin-bottom: 15px;
            border-radius: 4px;
        }

        .art-link-wrapper {
            position: relative;
            width: 100%;
            height: 100%;
            display: block;
            overflow: hidden;
        }

        .art-img-wrapper-new img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .art-card-new:hover .art-img-wrapper-new img {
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

        .art-card-new:hover .explore-overlay {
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

        /* Minimal Badge */
        .badge-new {
            position: absolute; top: 10px; left: 10px;
            padding: 4px 10px; border-radius: 4px;
            font-size: 0.7rem; font-weight: 700;
            text-transform: uppercase; color: #fff; z-index: 2;
        }
        .available { background: rgba(39, 174, 96, 0.9); }
        .reserved { background: rgba(243, 156, 18, 0.9); }
        .sold { background: rgba(192, 57, 43, 0.9); }

        /* Card Content */
        .art-content-new { text-align: left; padding: 0; }
        .art-title-new {
            font-size: 1.1rem; font-weight: 800;
            color: var(--accent-orange);
            text-transform: uppercase;
            margin-bottom: 4px;
            line-height: 1.2;
        }

        .art-meta-new {
            display: flex; justify-content: space-between; align-items: baseline;
            margin-bottom: 8px; font-size: 0.9rem;
        }
        .artist-name-new { color: #333; font-style: italic; font-weight: 600; }
        .art-year-new { color: #999; }

        .art-footer-new {
            display: flex; justify-content: space-between; align-items: center;
            border-top: 1px solid #eee; padding-top: 10px;
        }
        .price-new {
            font-family: var(--font-main); font-weight: 600;
            color: #666; font-size: 1.1rem;
        }

        .action-btns-new { display: flex; gap: 8px; }
        .btn-circle {
            width: 32px; height: 32px; border-radius: 50%;
            border: 1px solid var(--accent-orange);
            background: transparent; color: var(--accent-orange);
            display: flex; align-items: center; justify-content: center;
            cursor: pointer; transition: all 0.3s ease; font-size: 0.85rem;
        }
        .btn-circle:hover { background: var(--accent-orange); color: #fff; }
        .btn-circle.disabled { border-color: #ccc; color: #ccc; cursor: not-allowed; }
        .btn-circle.disabled:hover { background: transparent; color: #ccc; }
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
                <li><a href="#home">Home</a></li>
                <li><a href="#gallery">Collection</a></li>
                <li><a href="#artists">Artists</a></li>
                <li><a href="#services">Services</a></li>
                <li><a href="#contact-form">Visit</a></li>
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

                    <div class="notification-wrapper">
                        <button class="notif-btn" id="notifBtn">
                            <i class="fas fa-bell"></i>
                            <span class="notif-badge" id="notifBadge" style="display:none;">0</span>
                        </button>
                        <div class="notif-dropdown" id="notifDropdown">
                            <div class="notif-header">
                                <span>Notifications</span>
                                <button id="markAllRead" class="small-btn">Mark all read</button>
                            </div>
                            <ul class="notif-list" id="notifList">
                                <li class="no-notif">Loading...</li>
                            </ul>
                        </div>
                    </div>

                <?php else: ?>
                    <button id="openSignupBtn" class="btn-nav-outline">Sign Up</button>
                    <button id="openLoginBtn" class="btn-nav">Sign In</button>
                <?php endif; ?>
            </div>
            <div class="mobile-menu-icon"><i class="fas fa-bars"></i></div>
        </div>
    </nav>

    <header id="home" class="hero">
        <div class="hero-slider">
            <div class="slide" style="background-image: url('Grand Opening - Man Cave Gallery/img-21.jpg');"></div>
            <div class="slide" style="background-image: url('Grand Opening - Man Cave Gallery/img-10.jpg');"></div>
            <div class="slide" style="background-image: url('Grand Opening - Man Cave Gallery/img-17.jpg');"></div>
            <div class="slide" style="background-image: url('Grand Opening - Man Cave Gallery/img-12.jpg');"></div>
        </div>
        
        <div class="hero-overlay"></div>
        
        <div class="container hero-content text-center" data-aos="fade-up">
            <p class="hero-subtitle">Welcome to the Sanctuary</p>
            <h1>Art That Tells Your Story</h1>
            <p class="hero-description">Explore a curated collection of contemporary masterpieces designed to inspire, provoke, and transform your space.</p>
            <div class="hero-btns">
                <a href="#gallery" class="btn-primary">Browse Collection</a>
                <a href="#about" class="btn-outline">Our Story</a>
            </div>
            <div class="scroll-indicator">
                <span class="line"></span>
                <span class="line"></span>
                <span class="line"></span>
            </div>
        </div>
    </header>

    <section id="about" class="section-padding bg-white">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-6" data-aos="fade-right">
                    <div class="image-stack">
                        <img src="Grand Opening - Man Cave Gallery/img-17.jpg" class="img-back" alt="Gallery Art">
                        <img src="Grand Opening - Man Cave Gallery/img-21.jpg" class="img-front" alt="Gallery Interior">
                    </div>
                </div>
                <div class="col-6 content-padding" data-aos="fade-left">
                    <h4 class="section-tag">About Us</h4>
                    <h2 class="section-title">A Space for Connection</h2>
                    <p class="section-text">
                        ManCave Gallery isn't just about hanging pictures on a wall. It's about the conversation that happens in front of them. 
                        We have been bridging the gap between visionary artists and passionate collectors.
                    </p>
                    <ul class="feature-list">
                        <li><i class="fas fa-check"></i> Curated by Experts</li>
                        <li><i class="fas fa-check"></i> Authenticity Guaranteed</li>
                        <li><i class="fas fa-check"></i> Exclusive Private Viewings</li>
                    </ul>
                    <a href="#contact" class="link-arrow">Learn More <i class="fas fa-arrow-right"></i></a>
                </div>
            </div>
        </div>
    </section>

    <section id="artists" class="section-padding bg-light">
        <div class="container">
            <div class="text-center mb-5">
                <h4 class="section-tag">The Creators</h4>
                <h2 class="section-title">Meet Our Artists</h2>
            </div>
            <div class="grid-3">
                <div class="artist-card" data-aos="fade-up" data-aos-delay="100">
                    <div class="artist-photo">
                        <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?q=80&w=400&auto=format&fit=crop" alt="Artist">
                    </div>
                    <h3>Elena Vance</h3>
                    <p>Abstract Expressionism</p>
                </div>
                <div class="artist-card" data-aos="fade-up" data-aos-delay="200">
                    <div class="artist-photo">
                        <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?q=80&w=400&auto=format&fit=crop" alt="Artist">
                    </div>
                    <h3>Marco Rossi</h3>
                    <p>Modern Sculpture</p>
                </div>
                <div class="artist-card" data-aos="fade-up" data-aos-delay="300">
                    <div class="artist-photo">
                        <img src="https://images.unsplash.com/photo-1580489944761-15a19d654956?q=80&w=400&auto=format&fit=crop" alt="Artist">
                    </div>
                    <h3>Sarah Jenkins</h3>
                    <p>Contemporary Realism</p>
                </div>
            </div>
        </div>
    </section>

    <section id="gallery" class="section-padding">
        <div class="container">
            <div class="flex-header">
                <div>
                    <h4 class="section-tag">Inventory</h4>
                    <h2 class="section-title">Latest Arrivals</h2>
                </div>
                <a href="collection.php" class="btn-outline-dark">View All Works</a>
            </div>

            <div class="latest-grid">
                <?php if (empty($artworks)): ?>
                    <div class="col-12 text-center">
                        <p>No artworks found.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($artworks as $art): 
                        $isAvailable = ($art['status'] === 'Available');
                        $statusClass = strtolower($art['status']);
                        $imgSrc = !empty($art['image_path']) ? 'uploads/'.$art['image_path'] : 'https://images.unsplash.com/photo-1578301978693-85fa9c0320b9?q=80&w=600&auto=format&fit=crop';
                    ?>
                    <div class="art-card-new" data-aos="fade-up">
                        <div class="art-img-wrapper-new">
                            <?php if(!$isAvailable): ?>
                                <span class="badge-new <?php echo $statusClass; ?>"><?php echo $art['status']; ?></span>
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
                        
                        <div class="art-content-new">
                            <div class="art-title-new"><?php echo htmlspecialchars($art['title']); ?></div>
                            <div class="art-meta-new">
                                <span class="artist-name-new"><?php echo htmlspecialchars($art['artist']); ?></span>
                                <span class="art-year-new">2025</span>
                            </div>
                            
                            <div class="art-footer-new">
                                <span class="price-new">Php <?php echo number_format($art['price']); ?></span>
                                <div class="action-btns-new">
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
        </div>
    </section>

    <section id="services" class="section-padding bg-dark text-white">
        <div class="container">
            <div class="text-center mb-5">
                <h4 class="section-tag text-accent">What We Offer</h4>
                <h2 class="section-title text-white">Gallery Services</h2>
            </div>
            <div class="grid-3">
                <div class="service-item" data-aos="zoom-in">
                    <i class="fas fa-gem"></i>
                    <h3>Art Appraisal</h3>
                    <p>Professional valuation services for insurance and sales.</p>
                </div>
                <div class="service-item" data-aos="zoom-in" data-aos-delay="100">
                    <i class="fas fa-crop-alt"></i>
                    <h3>Custom Framing</h3>
                    <p>Museum-quality framing to protect and enhance your art.</p>
                </div>
                <div class="service-item" data-aos="zoom-in" data-aos-delay="200">
                    <i class="fas fa-truck-loading"></i>
                    <h3>Installation</h3>
                    <p>White-glove delivery and professional hanging services.</p>
                </div>
            </div>
        </div>
    </section>

    <section id="events" class="section-padding bg-light">
        <div class="container">
            <div class="events-wrapper">
                <div class="events-content" data-aos="fade-right">
                    <h4 class="section-tag">Community</h4>
                    <h2 class="section-title">Upcoming Events</h2>
                    <p class="section-text">Join us for artist talks, exhibition openings, and workshops. Experience art in a social setting.</p>
                    
                    <div class="event-list">
                        <div class="event-card-row">
                            <div class="date-box">
                                <span class="day">15</span>
                                <span class="month">OCT</span>
                            </div>
                            <div class="event-info">
                                <h4>Modern Abstract Night</h4>
                                <p><i class="far fa-clock"></i> 6:00 PM - 9:00 PM</p>
                                <span class="location">Main Gallery Hall</span>
                            </div>
                        </div>

                        <div class="event-card-row">
                            <div class="date-box">
                                <span class="day">02</span>
                                <span class="month">NOV</span>
                            </div>
                            <div class="event-info">
                                <h4>Collector's Workshop</h4>
                                <p><i class="far fa-clock"></i> 2:00 PM - 4:00 PM</p>
                                <span class="location">Workshop Room B</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="events-image" data-aos="fade-left">
                    <img src="img-21.jpg" alt="Art Event Crowd">
                </div>
            </div>
        </div>
    </section>

    <section class="section-padding">
        <div class="container text-center">
            <h4 class="section-tag">Testimonials</h4>
            <h2 class="section-title mb-5">Client Stories</h2>
            <div class="testimonial-box">
                <div class="quote-icon"><i class="fas fa-quote-left"></i></div>
                <p class="testimonial-text">"The team at ManCave helped me find the perfect centerpiece for my office. Their knowledge and service are unmatched. Highly recommended!"</p>
                <div class="testimonial-author">
                    <img src="https://randomuser.me/api/portraits/men/46.jpg" alt="Client">
                    <div>
                        <h5>James Anderson</h5>
                        <span>Collector</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="contact-form" class="section-padding bg-light">
        <div class="container">
            <div class="text-center mb-5">
                <h4 class="section-tag">Get In Touch</h4>
                <h2 class="section-title">Send Us an Inquiry</h2>
            </div>
            
            <div class="row" style="align-items: stretch;">
                <div class="col-6">
                    <div style="background: var(--white); padding: 40px; border-radius: var(--radius); box-shadow: var(--shadow-soft); height: 100%;">
                        <form id="inquiryForm" action="inquire.php" method="POST">
                            <div class="form-group">
                                <label>Email Address</label>
                                <input type="email" name="email" required placeholder="name@example.com">
                            </div>
                            <div class="form-group">
                                <label>Mobile Number</label>
                                <input type="text" name="mobile" required placeholder="09..." maxlength="11">
                            </div>
                            <div class="form-group">
                                <label>Message</label>
                                <textarea name="message" rows="5" required placeholder="Tell us about your needs..."></textarea>
                            </div>
                            <button type="submit" class="btn-full" style="margin-top: 20px;">Send Message</button>
                        </form>
                    </div>
                </div>

                <div class="col-6">
                    <div style="height: 100%; min-height: 450px; width: 100%; border-radius: var(--radius); overflow: hidden; box-shadow: var(--shadow-soft);">
                        <iframe 
                            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d123284.2676442322!2d120.47827287966964!3d15.076329599302727!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3396f09b763681bd%3A0x486472755033992!2sPorac%2C%20Pampanga!5e0!3m2!1sen!2sph!4v1684426348232!5m2!1sen!2sph" 
                            width="100%" 
                            height="100%" 
                            style="border:0;" 
                            allowfullscreen="" 
                            loading="lazy" 
                            referrerpolicy="no-referrer-when-downgrade">
                        </iframe>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <footer>
        <div class="container">
            <div class="footer-grid">
                <div class="footer-about">
                    <a class="footer-logo">
                        <span class="logo-top">THE</span>
                        <span class="logo-main">
                        <span class="logo-red">M</span><span class="logo-text">an</span><span class="logo-red">C</span><span class="logo-text">ave</span>
                        </span>
                        <span class="logo-bottom">GALLERY</span>
                    </a>
                    <p>Where passion meets preservation. Located in Pampanga.</p>
                    <div class="socials">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                    </div>
                </div>
                <div class="footer-links">
                    <h4>Explore</h4>
                    <ul>
                        <li><a href="#gallery">Collection</a></li>
                        <li><a href="#artists">Artists</a></li>
                        <li><a href="#services">Services</a></li>
                        <li><a href="#contact-form">Visit</a></li>
                    </ul>
                </div>
                <div class="footer-contact">
                    <h4>Contact</h4>
                    <p><i class="fas fa-envelope"></i> info@mancave.gallery</p>
                    <p><i class="fas fa-phone"></i> +63 912 345 6789</p>
                    <p><i class="fas fa-map-marker-alt"></i> San Antonio, Guagua, Pampanga</p>
                </div>
            </div>
            <div class="footer-bottom">
                © 2025 Man Cave Art Gallery. All Rights Reserved.
            </div>
        </div>
    </footer>

    <div class="modal-overlay" id="loginModal">
        <div class="modal-card small">
            <button class="modal-close">×</button>
            <h3>Member Login</h3>
            <p>Please log in to reserve artworks.</p>
            <?php if(isset($_SESSION['error_message']) && isset($_GET['login'])): ?>
                <div class="alert-error"><?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?></div>
            <?php endif; ?>
            <form action="index.php" method="POST">
                <div class="form-group">
                    <input type="text" name="identifier" placeholder="Username or Email" required>
                </div>
                <div class="form-group">
                    <input type="password" name="password" placeholder="Password" required>
                </div>
                <button type="submit" name="login" class="btn-full">Log In</button>
                <div class="modal-footer-link">
                    Don't have an account? <a href="#" id="switchRegister">Sign Up</a>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="signupModal">
        <div class="modal-card small">
            <button class="modal-close">×</button>
            <h3>Create Account</h3>
            <p>Join our community of art lovers.</p>
            <?php if(isset($_SESSION['error_message']) && isset($_GET['signup'])): ?>
                <div class="alert-error"><?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?></div>
            <?php endif; ?>
            <form action="index.php" method="POST">
                <div class="form-group">
                    <input type="text" name="username" placeholder="Full Name" required>
                </div>
                <div class="form-group">
                    <input type="email" name="email" placeholder="Email Address" required>
                </div>
                <div class="form-group">
                    <input type="password" name="password" placeholder="Password (Min 8 chars)" required>
                </div>
                <div class="form-group">
                    <input type="password" name="confirm_password" placeholder="Confirm Password" required>
                </div>
                <button type="submit" name="sign" class="btn-full">Sign Up</button>
                <div class="modal-footer-link">
                    Already a member? <a href="#" id="switchLogin">Log In</a>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="reserveModal">
        <div class="modal-card">
            <button class="modal-close">×</button>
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

        // Modal Functions
        const loginModal = document.getElementById('loginModal');
        const signupModal = document.getElementById('signupModal');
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
            closeModal();
            loginModal.classList.add('active');
        });

        document.getElementById('openSignupBtn')?.addEventListener('click', () => {
            closeModal();
            signupModal.classList.add('active');
        });

        document.getElementById('switchRegister')?.addEventListener('click', (e) => {
            e.preventDefault();
            closeModal();
            signupModal.classList.add('active');
        });

        document.getElementById('switchLogin')?.addEventListener('click', (e) => {
            e.preventDefault();
            closeModal();
            loginModal.classList.add('active');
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

        <?php if(isset($_GET['login'])): ?>
            loginModal.classList.add('active');
        <?php endif; ?>
        <?php if(isset($_GET['signup'])): ?>
            signupModal.classList.add('active');
        <?php endif; ?>

        // Navbar Scroll
        window.addEventListener('scroll', () => {
            const navbar = document.querySelector('.navbar');
            if(window.scrollY > 50) navbar.classList.add('scrolled');
            else navbar.classList.remove('scrolled');
        });

        // ============================================
        //  USER DROPDOWN & NOTIFICATION LOGIC
        // ============================================
        document.addEventListener('DOMContentLoaded', () => {
            const notifBtn = document.getElementById('notifBtn');
            const notifDropdown = document.getElementById('notifDropdown');
            const notifBadge = document.getElementById('notifBadge');
            const notifList = document.getElementById('notifList');
            const markAllReadBtn = document.getElementById('markAllRead');
            const userDropdown = document.querySelector('.user-dropdown');
            const userGreeting = document.querySelector('.user-greeting');

            // --- USER DROPDOWN TOGGLE (Fixed) ---
            if (userDropdown && userGreeting) {
                userGreeting.addEventListener('click', (e) => {
                    e.stopPropagation(); // Prevent closing immediately
                    userDropdown.classList.toggle('active');
                    // Close notification if open
                    if (notifDropdown) notifDropdown.classList.remove('active');
                });

                // Prevent closing when clicking inside content
                const userContent = userDropdown.querySelector('.dropdown-content');
                if (userContent) {
                    userContent.addEventListener('click', (e) => e.stopPropagation());
                }
            }

            // --- NOTIFICATION BELL LOGIC ---
            if (notifBtn) {
                // 1. Toggle Dropdown
                notifBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    notifDropdown.classList.toggle('active');
                    // Close user dropdown if open
                    if (userDropdown) userDropdown.classList.remove('active');
                });

                // 2. Fetch Notifications
                function fetchNotifications() {
                    fetch('fetch_notifications.php')
                        .then(res => res.json())
                        .then(data => {
                            if (data.status === 'success') {
                                if (data.unread_count > 0) {
                                    notifBadge.innerText = data.unread_count;
                                    notifBadge.style.display = 'block';
                                } else {
                                    notifBadge.style.display = 'none';
                                }

                                notifList.innerHTML = '';
                                if (data.notifications.length === 0) {
                                    notifList.innerHTML = '<li class="no-notif">No new notifications</li>';
                                } else {
                                    data.notifications.forEach(notif => {
                                        const item = document.createElement('li');
                                        item.className = `notif-item ${notif.is_read == 0 ? 'unread' : ''}`;
                                        item.innerHTML = `
                                            <div class="notif-msg">${notif.message}</div>
                                            <div class="notif-time">${notif.created_at}</div>
                                        `;
                                        item.addEventListener('click', () => markAsRead(notif.id));
                                        notifList.appendChild(item);
                                    });
                                }
                            }
                        })
                        .catch(err => console.error('Error fetching notifications:', err));
                }

                function markAsRead(id) {
                    const formData = new FormData();
                    formData.append('id', id);
                    fetch('mark_as_read.php', { method: 'POST', body: formData })
                        .then(() => fetchNotifications()); 
                }

                if (markAllReadBtn) {
                    markAllReadBtn.addEventListener('click', () => {
                        fetch('mark_all_as_read.php', { method: 'POST' })
                            .then(() => fetchNotifications());
                    });
                }

                // Initial Load & Poll
                fetchNotifications();
                setInterval(fetchNotifications, 30000);
            }

            // --- INQUIRY FORM SUBMISSION (AJAX) ---
            const inquiryForm = document.getElementById('inquiryForm');
            if(inquiryForm) {
                inquiryForm.addEventListener('submit', (e) => {
                    e.preventDefault();
                    const formData = new FormData(inquiryForm);
                    fetch('inquire.php', { method: 'POST', body: formData })
                    .then(res => res.text())
                    .then(data => {
                        if(data.trim() === 'success') {
                            alert('Message sent successfully!');
                            inquiryForm.reset();
                        } else {
                            alert('Message sent!');
                            inquiryForm.reset();
                        }
                    })
                    .catch(err => {
                        console.error(err);
                        alert('An error occurred.');
                    });
                });
            }

            // --- GLOBAL CLICK HANDLER (Closes both) ---
            window.addEventListener('click', () => {
                if (notifDropdown) notifDropdown.classList.remove('active');
                if (userDropdown) userDropdown.classList.remove('active');
            });
            
            // Prevent dropdowns from closing when clicking inside them
            if (notifDropdown) notifDropdown.addEventListener('click', (e) => e.stopPropagation());
        });
    </script>
</body>
</html>