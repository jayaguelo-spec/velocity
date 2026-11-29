<?php
session_start();
require_once 'config/db.php';

// Fetch all available/rented/maintenance bikes
try {
    $stmt = $pdo->query("SELECT * FROM bikes ORDER BY status ASC, name ASC");
    $bikes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate basic statistics for display
    $totalBikes = count($bikes);
    $availableBikes = 0;
    foreach ($bikes as $b) {
        if ($b['status'] == 'Available') {
            $availableBikes++;
        }
    }
} catch (PDOException $e) {
    $bikes = [];
    $totalBikes = 0;
    $availableBikes = 0;
    $db_error = $e->getMessage();
}

// Local hover GIF only — must be a real file (not empty 1x1 placeholders)
function getBikeHoverGif($bike) {
    $localGif = preg_replace('/\.(jpg|jpeg|png|webp)$/i', '.gif', $bike['image_url']);
    if (file_exists($localGif) && filesize($localGif) > 10240) {
        return $localGif;
    }
    return null;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Velocity Rides | Premium Bike Rental System</title>
    <meta name="description" content="Rent premium mountain, road, electric, and hybrid bikes. Quick bookings, flexible rates, and instant rides.">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <!-- Header Navigation -->
    <header>
        <div class="container nav-wrapper">
            <a href="index.php" class="logo" id="main-logo">
                <div class="logo-icon">V</div>
                Velocity<span>Rides</span>
            </a>
            <nav>
                <ul>
                    <li><a href="#home" class="active">Home</a></li>
                    <li><a href="#catalogue">Bikes</a></li>
                    <li><a href="admin.php" class="btn btn-secondary">Admin Dashboard</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <main>
        
        <!-- Hero Section -->
        <section class="hero" id="home">
            <div class="container">
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success" id="success-alert">
                        <span>✨ <?php echo $_SESSION['success']; unset($_SESSION['success']); ?></span>
                        <button class="alert-close">&times;</button>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger" id="error-alert">
                        <span>⚠️ <?php echo $_SESSION['error']; unset($_SESSION['error']); ?></span>
                        <button class="alert-close">&times;</button>
                    </div>
                <?php endif; ?>

                <?php if (isset($db_error)): ?>
                    <div class="alert alert-danger">
                        <span>⚠️ Database Error: <?php echo $db_error; ?>. Make sure MySQL is running in XAMPP.</span>
                    </div>
                <?php endif; ?>

                <h1>Rent the Perfect Ride,<br>Conquer Any <span>Journey</span></h1>
                <p>Experience the ultimate freedom of cycling. Choose from our handpicked fleet of top-tier mountain, road, hybrid, and electric bikes. Hourly and daily bookings available.</p>
                <a href="#catalogue" class="btn btn-primary">Browse Fleet</a>
                
                <!-- Stats Indicators -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-num"><?php echo $totalBikes; ?></div>
                        <div class="stat-label">Total Fleet Size</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-num"><?php echo $availableBikes; ?></div>
                        <div class="stat-label">Bikes Available Now</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-num">98%</div>
                        <div class="stat-label">Customer Rating</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Catalogue Section -->
        <section class="catalogue-section" id="catalogue">
            <div class="container">
                <div class="section-header">
                    <div class="section-title">
                        <h2>Explore Our Fleet</h2>
                        <p>Filter by category or search by bike model to find your match</p>
                    </div>
                </div>

                <!-- Controls Wrapper -->
                <div class="controls-wrapper">
                    <div class="search-box">
                        <input type="text" id="bike-search" placeholder="Search by name, features..." aria-label="Search bikes">
                    </div>
                    <div class="filter-buttons">
                        <button class="filter-btn active" data-filter="all" id="btn-filter-all">All Bikes</button>
                        <button class="filter-btn" data-filter="Mountain" id="btn-filter-mountain">Mountain</button>
                        <button class="filter-btn" data-filter="Road" id="btn-filter-road">Road</button>
                        <button class="filter-btn" data-filter="Electric" id="btn-filter-electric">Electric</button>
                        <button class="filter-btn" data-filter="Hybrid" id="btn-filter-hybrid">Hybrid</button>
                    </div>
                </div>

                <!-- Bike Cards Grid -->
                <div class="bike-grid" id="bike-display-grid">
                    <?php if (empty($bikes)): ?>
                        <div class="no-bikes-msg" style="grid-column: 1/-1; text-align: center; padding: 3rem; color: var(--text-muted);">
                            <h3>No bikes found. Please check back later or add new bikes in the Admin Panel.</h3>
                        </div>
                    <?php else: ?>
                        <?php foreach ($bikes as $bike): ?>
                            <?php $hoverGif = getBikeHoverGif($bike); ?>
                            <div class="bike-card<?php echo $hoverGif ? ' has-hover-gif' : ''; ?>" data-category="<?php echo htmlspecialchars($bike['category']); ?>">
                                <div class="bike-image-wrapper">
                                    <img src="<?php echo htmlspecialchars($bike['image_url']); ?>" alt="<?php echo htmlspecialchars($bike['name']); ?>" class="bike-image static-img">
                                    <?php if ($hoverGif): ?>
                                    <img src="<?php echo htmlspecialchars($hoverGif); ?>" alt="" class="bike-image hover-gif" aria-hidden="true">
                                    <?php endif; ?>
                                    
                                    <span class="bike-tag"><?php echo htmlspecialchars($bike['category']); ?></span>
                                    <span class="bike-status-badge status-<?php echo strtolower($bike['status']); ?>">
                                        <?php echo htmlspecialchars($bike['status']); ?>
                                    </span>
                                </div>
                                <div class="bike-info">
                                    <h3 class="bike-title"><?php echo htmlspecialchars($bike['name']); ?></h3>
                                    <p class="bike-desc"><?php echo htmlspecialchars($bike['description']); ?></p>
                                    <div class="bike-footer">
                                        <div class="bike-price">
                                            <span>₱<?php echo number_format($bike['price_per_day'], 2); ?></span> / day
                                        </div>
                                        <?php if ($bike['status'] == 'Available'): ?>
                                            <button class="btn btn-primary btn-rent-trigger" 
                                                    data-id="<?php echo $bike['id']; ?>" 
                                                    data-name="<?php echo htmlspecialchars($bike['name']); ?>" 
                                                    data-price="<?php echo $bike['price_per_day']; ?>"
                                                    data-status="<?php echo $bike['status']; ?>"
                                                    id="rent-btn-<?php echo $bike['id']; ?>">
                                                Rent Now
                                            </button>
                                        <?php else: ?>
                                            <button class="btn btn-outline" disabled style="cursor: not-allowed;">
                                                Unavailable
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>

    </main>

    <!-- Rental Booking Modal -->
    <div class="modal" id="rent-modal">
        <div class="modal-backdrop"></div>
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Book Rental: <span id="booking-bike-name" style="color: var(--primary);">Bike Name</span></h3>
                <button class="modal-close" aria-label="Close modal">&times;</button>
            </div>
            <div class="modal-body">
                <form action="api/book_bike.php" method="POST" id="booking-form">
                    <input type="hidden" name="bike_id" id="booking-bike-id">
                    <input type="hidden" id="booking-bike-price">

                    <!-- Customer details -->
                    <div class="form-group">
                        <label for="customer_name">Full Name</label>
                        <input type="text" name="customer_name" id="customer_name" class="form-control" placeholder="Enter your full name" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="customer_email">Email Address</label>
                            <input type="email" name="customer_email" id="customer_email" class="form-control" placeholder="name@example.com" required>
                        </div>
                        <div class="form-group">
                            <label for="customer_phone">Phone Number</label>
                            <input type="tel" name="customer_phone" id="customer_phone" class="form-control" placeholder="e.g. 09171234567" required>
                        </div>
                    </div>

                    <!-- Rental dates -->
                    <div class="form-row">
                        <div class="form-group">
                            <label for="start-date">Start Date</label>
                            <input type="date" name="start_date" id="start-date" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="end-date">End Date</label>
                            <input type="date" name="end_date" id="end-date" class="form-control" required>
                        </div>
                    </div>

                    <!-- Live Calculation Panel -->
                    <div class="estimate-panel">
                        <div class="estimate-row">
                            <span>Rate / Day:</span>
                            <span id="calc-price-day">₱0.00</span>
                        </div>
                        <div class="estimate-row">
                            <span>Rental Duration:</span>
                            <span id="calc-total-days">0 Days</span>
                        </div>
                        <div class="estimate-row">
                            <span>Total Estimated Cost:</span>
                            <span id="calc-total-price" style="color: var(--primary);">₱0.00</span>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1rem;" id="submit-booking">Confirm Booking & Rent</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-grid">
                <div class="footer-brand">
                    <a href="index.php" class="logo" style="color: white;">
                        <div class="logo-icon" style="background: linear-gradient(135deg, var(--accent), var(--primary));">V</div>
                        Velocity<span>Rides</span>
                    </a>
                    <p>Offering high-quality, fully serviced bike rentals for urban commuting and wild offroad trails alike.</p>
                </div>
                <div class="footer-links">
                    <h4>Fleet Categories</h4>
                    <ul>
                        <li><a href="#catalogue">Mountain Bikes</a></li>
                        <li><a href="#catalogue">Road Bikes</a></li>
                        <li><a href="#catalogue">Electric Bikes</a></li>
                        <li><a href="#catalogue">Hybrid Bikes</a></li>
                    </ul>
                </div>
                <div class="footer-links">
                    <h4>Management</h4>
                    <ul>
                        <li><a href="admin.php">Admin Login / Portal</a></li>
                        <li><a href="admin.php#bikes">Manage Inventory</a></li>
                        <li><a href="admin.php#rentals">View Reservations</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> Velocity Rides. Final Project – Basic Web System (PHP CRUD).</p>
                <p>Designed with ❤️ for Jay's Bike Rental Project</p>
            </div>
        </div>
    </footer>

    <script src="js/app.js"></script>
</body>
</html>
