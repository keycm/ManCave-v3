<?php
session_start();
include 'config.php';

// Check if ID is provided
if (!isset($_GET['id'])) {
    header("Location: collection.php");
    exit();
}

$id = intval($_GET['id']);
$loggedIn = isset($_SESSION['username']);

// 1. Fetch Current Artwork Details
$sql = "SELECT * FROM artworks WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$artwork = $result->fetch_assoc();

if (!$artwork) {
    echo "Artwork not found.";
    exit();
}

// 2. Fetch "Other Works" Logic
$other_works = [];
$section_title = "";

// First, try to find works by the SAME ARTIST
$sql_artist = "SELECT * FROM artworks WHERE artist = ? AND id != ? LIMIT 4";
$stmt_artist = $conn->prepare($sql_artist);
$stmt_artist->bind_param("si", $artwork['artist'], $id);
$stmt_artist->execute();
$res_artist = $stmt_artist->get_result();

while($row = $res_artist->fetch_assoc()) {
    $other_works[] = $row;
}

// If artist has no other works, show RANDOM works
if (empty($other_works)) {
    $section_title = "You Might Also Like";
    $sql_random = "SELECT * FROM artworks WHERE id != ? ORDER BY RAND() LIMIT 4";
    $stmt_random = $conn->prepare($sql_random);
    $stmt_random->bind_param("i", $id);
    $stmt_random->execute();
    $res_random = $stmt_random->get_result();
    
    while($row = $res_random->fetch_assoc()) {
        $other_works[] = $row;
    }
} else {
    $section_title = "Other Works By " . htmlspecialchars($artwork['artist']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($artwork['title']); ?> | ManCave Gallery</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;600;700;800&family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary: #333;
            --secondary: #666;
            --accent-orange: #f36c21;
            --bg-light: #f9f9f9;
            --white: #ffffff;
            --font-main: 'Nunito Sans', sans-serif;
            --font-head: 'Playfair Display', serif;
        }

        body {
            font-family: var(--font-main);
            color: var(--secondary);
            background-color: var(--white);
            margin: 0;
            padding: 0;
        }

        /* Navbar & Utilities */
        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        a { text-decoration: none; color: inherit; transition: 0.3s; }
        
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 700;
            color: var(--primary);
            margin: 30px 0;
            font-size: 0.95rem;
        }
        .back-link:hover { color: var(--accent-orange); }

        /* === PRODUCT LAYOUT === */
        .product-wrapper {
            display: grid;
            grid-template-columns: 1.2fr 1fr;
            gap: 50px;
            margin-bottom: 80px;
            align-items: start;
        }

        /* === IMAGE & ZOOM STYLES === */
        .gallery-container {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .main-image-frame {
            background-color: #f8f8f8;
            border-radius: 12px;
            overflow: hidden;
            position: relative;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            cursor: crosshair; /* Indicates zoom availability */
            width: 100%;
            /* Aspect ratio placeholder to prevent layout shift */
            min-height: 400px; 
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .main-image-frame img {
            width: 100%;
            height: auto;
            display: block;
            object-fit: cover;
            transition: transform 0.1s ease-out; /* Smooth zoom movement */
            transform-origin: center center;
        }
        
        /* Hover to Zoom Effect */
        .main-image-frame:hover img {
            transform: scale(2.5); /* Magnification level */
        }

        /* Thumbnails Strip */
        .thumbnail-strip {
            display: flex;
            gap: 10px;
            overflow-x: auto;
            padding-bottom: 5px;
        }

        .thumb-item {
            width: 70px;
            height: 70px;
            border-radius: 8px;
            overflow: hidden;
            cursor: pointer;
            border: 2px solid transparent;
            opacity: 0.7;
            transition: all 0.2s;
            flex-shrink: 0;
        }

        .thumb-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .thumb-item:hover { opacity: 1; }
        
        /* Active State (Orange Border) */
        .thumb-item.active {
            border-color: var(--accent-orange);
            opacity: 1;
            box-shadow: 0 0 0 2px rgba(243, 108, 33, 0.2);
        }

        /* === DETAILS SIDE === */
        .product-details { padding-top: 10px; }
        
        .status-badge {
            display: inline-block;
            padding: 6px 14px;
            background-color: #27ae60; /* Green for Available */
            color: white;
            border-radius: 50px;
            font-weight: 700;
            font-size: 0.75rem;
            text-transform: uppercase;
            margin-bottom: 20px;
        }
        .status-badge.reserved { background-color: #f39c12; }
        .status-badge.sold { background-color: #c0392b; }

        .artwork-title-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
            margin-bottom: 10px;
        }

        h1 {
            font-family: var(--font-head);
            font-size: 2.5rem;
            color: var(--primary);
            margin: 0;
            line-height: 1.1;
        }

        .btn-heart-outline {
            width: 45px; height: 45px;
            border-radius: 50%;
            border: 2px solid #eee;
            background: #fff;
            color: #ccc;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.2rem;
            cursor: pointer;
            transition: all 0.3s;
            flex-shrink: 0;
        }
        .btn-heart-outline:hover { border-color: var(--accent-orange); color: var(--accent-orange); }
        .btn-heart-outline.active { background: var(--accent-orange); border-color: var(--accent-orange); color: #fff; }

        .artist-label { font-size: 1.1rem; font-style: italic; margin-bottom: 20px; display: block; }
        
        .specs-list {
            margin-bottom: 30px;
            color: #888;
            font-size: 0.95rem;
        }

        .price-tag {
            font-size: 2rem;
            font-weight: 800;
            color: var(--accent-orange);
            margin-bottom: 30px;
            font-family: var(--font-main);
        }

        .section-label { font-weight: 800; color: var(--primary); text-transform: uppercase; font-size: 0.85rem; letter-spacing: 1px; margin-bottom: 10px; display: block; }
        .description-text { line-height: 1.7; margin-bottom: 40px; color: #555; }

        .btn-reserve-lg {
            width: 100%;
            padding: 18px;
            background-color: var(--accent-orange);
            color: white;
            border: none;
            border-radius: 50px;
            font-size: 1.1rem;
            font-weight: 800;
            cursor: pointer;
            transition: 0.3s;
            display: flex; justify-content: center; align-items: center; gap: 10px;
            box-shadow: 0 10px 25px rgba(243, 108, 33, 0.25);
        }
        .btn-reserve-lg:hover { background-color: #d95e1a; transform: translateY(-2px); }
        .btn-disabled { background-color: #ddd; cursor: not-allowed; color: #999; box-shadow: none; }

        /* === OTHER WORKS SECTION === */
        .other-works-section {
            border-top: 1px solid #eee;
            padding: 60px 0 100px;
        }
        
        .other-works-header {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 40px;
        }
        
        .other-works-title {
            font-family: var(--font-head);
            font-size: 1.8rem;
            color: var(--accent-orange);
            font-weight: 700;
            text-transform: uppercase;
            margin: 0;
        }

        .other-works-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 30px;
        }

        .mini-card {
            background: #fff;
            border: 1px solid #eee;
            border-radius: 8px;
            overflow: hidden;
            transition: 0.3s;
            display: block;
        }
        .mini-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.08); }
        
        .mini-img-wrapper { height: 200px; overflow: hidden; background: #f9f9f9; }
        .mini-img-wrapper img { width: 100%; height: 100%; object-fit: cover; }
        .mini-details { padding: 15px; }
        .mini-title { font-weight: 800; color: var(--accent-orange); margin-bottom: 5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-size: 1rem; }
        .mini-artist { font-size: 0.9rem; font-style: italic; color: #333; margin-bottom: 5px; font-weight: 600; }
        .mini-price { font-weight: 700; font-size: 0.95rem; color: #666; }

        /* Responsive */
        @media (max-width: 900px) {
            .product-wrapper { grid-template-columns: 1fr; }
            .other-works-grid { grid-template-columns: repeat(2, 1fr); }
        }
        
        /* Modal Styles */
        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); backdrop-filter: blur(5px); display: flex; align-items: center; justify-content: center; opacity: 0; visibility: hidden; transition: 0.3s; z-index: 2000; }
        .modal-overlay.active { opacity: 1; visibility: visible; }
        .modal-card { background: #fff; padding: 40px; border-radius: 12px; width: 500px; max-width: 90%; position: relative; transform: translateY(20px); transition: 0.3s; }
        .modal-overlay.active .modal-card { transform: translateY(0); }
        .modal-close { position: absolute; top: 15px; right: 15px; background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #888; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 700; }
        .form-group input, .form-group textarea { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 6px; }
        .btn-full { width: 100%; background: var(--primary); color: #fff; padding: 14px; border-radius: 8px; border: none; font-weight: 700; cursor: pointer; }
    </style>
</head>
<body>

    <div class="container">
        <a href="collection.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Collection
        </a>

        <div class="product-wrapper">
            
            <div class="gallery-container">
                <?php 
                    $imgSrc = !empty($artwork['image_path']) ? 'uploads/'.$artwork['image_path'] : 'img-21.jpg'; 
                ?>
                
                <div class="main-image-frame" id="zoomFrame">
                    <img src="<?php echo htmlspecialchars($imgSrc); ?>" alt="<?php echo htmlspecialchars($artwork['title']); ?>" id="mainImage">
                </div>

                <div class="thumbnail-strip">
                    <div class="thumb-item active" onclick="switchImage('<?php echo $imgSrc; ?>', this)">
                        <img src="<?php echo htmlspecialchars($imgSrc); ?>">
                    </div>
                    <div class="thumb-item" onclick="switchImage('<?php echo $imgSrc; ?>', this)">
                        <img src="<?php echo htmlspecialchars($imgSrc); ?>" style="filter: hue-rotate(45deg);"> </div>
                    <div class="thumb-item" onclick="switchImage('<?php echo $imgSrc; ?>', this)">
                        <img src="<?php echo htmlspecialchars($imgSrc); ?>" style="filter: hue-rotate(90deg);">
                    </div>
                    <div class="thumb-item" onclick="switchImage('<?php echo $imgSrc; ?>', this)">
                        <img src="<?php echo htmlspecialchars($imgSrc); ?>" style="filter: grayscale(100%);">
                    </div>
                </div>
            </div>

            <div class="product-details">
                <?php 
                    $statusClass = strtolower($artwork['status']); 
                    $isAvailable = ($artwork['status'] === 'Available');
                ?>
                <span class="status-badge <?php echo $statusClass; ?>"><?php echo $artwork['status']; ?></span>

                <div class="artwork-title-row">
                    <h1><?php echo htmlspecialchars($artwork['title']); ?></h1>
                    <button class="btn-heart-outline" id="favBtn" onclick="toggleHeart(this)">
                        <i class="far fa-heart"></i>
                    </button>
                </div>

                <span class="artist-label">Created by <?php echo htmlspecialchars($artwork['artist']); ?></span>
                <div class="specs-list">Oil on Canvas, 2023. 24" x 36"</div>
                <div class="price-tag">Php <?php echo number_format($artwork['price']); ?></div>

                <span class="section-label">About the Artwork</span>
                <p class="description-text">
                    <?php echo !empty($artwork['description']) ? nl2br(htmlspecialchars($artwork['description'])) : 'No description available for this piece.'; ?>
                </p>

                <?php if($isAvailable): ?>
                    <button class="btn-reserve-lg" onclick="openReserveModal(<?php echo $artwork['id']; ?>, '<?php echo addslashes($artwork['title']); ?>')">
                        RESERVE NOW <i class="fas fa-calendar-check"></i>
                    </button>
                <?php else: ?>
                    <button class="btn-reserve-lg btn-disabled">CURRENTLY UNAVAILABLE</button>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if(!empty($other_works)): ?>
    <div class="other-works-section">
        <div class="container">
            <div class="other-works-header">
                <h2 class="other-works-title"><?php echo $section_title; ?></h2>
            </div>
            <div class="other-works-grid">
                <?php foreach($other_works as $work): 
                     $wImg = !empty($work['image_path']) ? 'uploads/'.$work['image_path'] : 'img-21.jpg';
                ?>
                <a href="artwork_details.php?id=<?php echo $work['id']; ?>" class="mini-card">
                    <div class="mini-img-wrapper">
                        <img src="<?php echo $wImg; ?>" alt="Art">
                    </div>
                    <div class="mini-details">
                        <div class="mini-title"><?php echo htmlspecialchars($work['title']); ?></div>
                        <div class="mini-artist"><?php echo htmlspecialchars($work['artist']); ?></div>
                        <div class="mini-price">Php <?php echo number_format($work['price']); ?></div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="modal-overlay" id="reserveModal">
        <div class="modal-card">
            <button class="modal-close" onclick="closeModal()">&times;</button>
            <h3>Reserve Artwork</h3>
            <p>We will hold this piece for 48 hours.</p>
            <form action="submit_booking.php" method="POST">
                <input type="hidden" id="res_art_id" name="artwork_id">
                <div class="form-group">
                    <label>Selected Artwork</label>
                    <input type="text" id="res_art_title" name="artwork_title" readonly style="background:#f4f4f4; color:#777;">
                </div>
                <div class="form-group">
                    <label>Preferred Viewing Date</label>
                    <input type="date" name="preferred_date" required min="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="form-group">
                    <label>Notes</label>
                    <textarea name="remarks" rows="3" placeholder="Any specific requests?"></textarea>
                </div>
                <?php if($loggedIn): ?>
                    <button type="submit" name="submit_reservation" class="btn-full">Confirm Reservation</button>
                <?php else: ?>
                    <a href="index.php?login=1" class="btn-full" style="display:block; text-align:center; text-decoration:none;">Log In to Reserve</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <script>
        // 1. ZOOM LOGIC
        const zoomFrame = document.getElementById('zoomFrame');
        const mainImage = document.getElementById('mainImage');

        zoomFrame.addEventListener('mousemove', function(e) {
            // Get dimensions of the container
            const { left, top, width, height } = zoomFrame.getBoundingClientRect();
            
            // Calculate Mouse Position as Percentage (0% to 100%)
            const x = (e.clientX - left) / width * 100;
            const y = (e.clientY - top) / height * 100;

            // Set the Transform Origin to follow the mouse
            mainImage.style.transformOrigin = `${x}% ${y}%`;
        });

        // Reset on leave (Optional, but nice for UX)
        zoomFrame.addEventListener('mouseleave', function() {
            mainImage.style.transformOrigin = 'center center';
        });

        // 2. THUMBNAIL SWITCHER
        function switchImage(src, element) {
            // Update Main Image
            document.getElementById('mainImage').src = src;
            
            // Update Active Border
            document.querySelectorAll('.thumb-item').forEach(el => el.classList.remove('active'));
            element.classList.add('active');
        }

        // 3. MODAL & HEART LOGIC
        const reserveModal = document.getElementById('reserveModal');
        function closeModal() { reserveModal.classList.remove('active'); }
        window.openReserveModal = function(id, title) {
            document.getElementById('res_art_id').value = id;
            document.getElementById('res_art_title').value = title;
            reserveModal.classList.add('active');
        }
        function toggleHeart(btn) {
            btn.classList.toggle('active');
            const icon = btn.querySelector('i');
            if (btn.classList.contains('active')) {
                icon.classList.remove('far'); icon.classList.add('fas');
            } else {
                icon.classList.remove('fas'); icon.classList.add('far');
            }
        }
    </script>
</body>
</html>