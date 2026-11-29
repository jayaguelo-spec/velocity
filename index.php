<?php
/**
 * index.php — the public home page, and the customer page after a log-in.
 *
 * Loaded through php/bootstrap.php so this page shares ONE session with
 * login.php (the same cookie name, the same security headers). That is what
 * lets the header show "Log-out" to a signed-in customer instead of looking
 * logged out.
 */

/* The home page is PUBLIC: if an old session has timed out, php/bootstrap.php
   logs it out and lets this page render as a visitor instead of bouncing the
   visitor to the log-in form. */
define('PUBLIC_PAGE', true);

require_once __DIR__ . '/php/bootstrap.php';

// Fetch all available/rented/maintenance bikes
try {
    $stmt = $pdo->query("SELECT * FROM bikes ORDER BY status ASC, name ASC");
    $bikes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Counted for the stats bar on the public home page.
    $totalBikes = count($bikes);
} catch (PDOException $e) {
    $bikes = [];
    $totalBikes = 0;
    // Protection 10: the visitor never sees the real database error.
    error_log('[HOME] ' . $e->getMessage());
    $db_error = true;
}


// Local hover GIF only — must be a real file (not empty 1x1 placeholders)
function getBikeHoverGif($bike) {
    $localGif = preg_replace('/\.(jpg|jpeg|png|webp)$/i', '.gif', $bike['image_url']);
    if (file_exists($localGif) && filesize($localGif) > 10240) {
        return $localGif;
    }
    return null;
}

/* ============================ "Where Will You Ride?" ============================
   The bike depends on the place it was built for, so every card below is a PLACE
   (trail, highway, city, hills) and the bike that opens with it is looked up from the
   `bikes` table by category. Rename, reprice or rent out a bike in the admin panel and
   this section follows automatically — nothing is typed twice.
   ================================================================ */
$terrainSpots = [
    'Mountain' => [
        'slug'    => 'trail',
        'place'   => 'Mountain Trail',
        'kicker'  => 'Off-road &amp; mountains',
        'desc'    => 'Roots, rocks and river crossings &mdash; the bike that lives here eats rough singletrack for breakfast and asks for more.',
        'surface' => 'Dirt, gravel, roots',
        'suits'   => 'Trailheads, downhill runs, forest tracks',
        'photo'   => 'images/mountain_bike.jpg',
        // hard-coded icon markup (no visitor input ever reaches it)
        'icon'    => '<path d="M2.4 19.6 9.3 6.4l3.5 6.9 2.2-3.6 6.6 9.9z" fill="currentColor"/>',
    ],
    'Road' => [
        'slug'    => 'highway',
        'place'   => 'Highway',
        'kicker'  => 'Tarmac &amp; distance',
        'desc'    => 'Long ribbons of asphalt and headwinds. Built to be quick, this bike turns a Sunday ride into a proper workout.',
        'surface' => 'Smooth asphalt',
        'suits'   => 'Coastal roads, long flat rides, pace work',
        'photo'   => 'images/road_bike.jpg',
        'icon'    => '<path d="M7.2 21 9.4 3h5.2L16.8 21h-3l-.7-6h-3.2l-.7 6z" fill="currentColor"/>',
    ],
    'Hybrid' => [
        'slug'    => 'city',
        'place'   => 'City Streets',
        'kicker'  => 'City &amp; daily errands',
        'desc'    => 'Gentle gears, an upright seat and sure feet in traffic &mdash; the easy way to move around town every single day.',
        'surface' => 'Paved roads, light gravel',
        'suits'   => 'Commuting, campus loops, weekend cruising',
        'photo'   => 'images/hybrid_bike.jpg',
        'icon'    => '<path d="M3 11.2 8 8l5 3.2V21H3zM13.4 10.2 18 7.4l3 1.9V21h-7.6z" fill="currentColor"/>',
    ],
    'Electric' => [
        'slug'    => 'hills',
        'place'   => 'Hills &amp; Long Hauls',
        'kicker'  => 'Hills &amp; long distance',
        'desc'    => 'Steep climbs and long distances without the sweat &mdash; the motor carries you up and the battery brings you home.',
        'surface' => 'Any paved route',
        'suits'   => 'Steep climbs, long range, less effort',
        'photo'   => 'images/electric_bike.jpg',
        'icon'    => '<path d="M13.4 2 4.6 13.4h5.7L9 22l9.4-11.7h-5.8z" fill="currentColor"/>',
    ],
];

// One representative bike per category — $bikes is already ordered Available first.
$terrainBike = [];
foreach ($bikes as $bike) {
    $bikeCategory = (string) ($bike['category'] ?? '');
    if ($bikeCategory === '' || isset($terrainBike[$bikeCategory])) {
        continue;
    }
    $terrainBike[$bikeCategory] = $bike;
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
    <link rel="stylesheet" href="css/home.css">
    <link rel="stylesheet" href="css/logout.css">
    <?php echo idle_meta(); /* section 8.4 */ ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Pacifico&display=swap" rel="stylesheet">
</head>
<body class="home-page">

    <!-- §3.1 — the approved system name sits ABOVE the header -->
    <div class="site-name-bar"><?php echo e($CONFIG['app']['name']); ?></div>

    <!-- ======== HEADER ======== -->
    <!-- On the client dashboard the header floats transparently over the dark
         stage (like the reference video); visitors keep the white pill bar. -->
    <header class="site-header<?php echo is_logged_in() ? ' header-overlay' : ''; ?>">
        <div class="container">
            <div class="header-bar">

                <!-- Brand -->
                <a href="index.php" class="brand" id="main-logo">
                    <svg class="brand-mark" viewBox="0 0 44 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <defs>
                            <linearGradient id="brandGrad" x1="6" y1="3" x2="40" y2="37" gradientUnits="userSpaceOnUse">
                                <stop stop-color="#1d6bf3"/>
                                <stop offset="1" stop-color="#4cc0f5"/>
                            </linearGradient>
                        </defs>
                        <path d="M6 6 18.5 33 40 5" stroke="url(#brandGrad)" stroke-width="8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span class="brand-text">Velocity <em>Vibe</em>
                        <svg class="brand-bike-icon" viewBox="0 0 26 20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="4.5" cy="15.5" r="3.5"/>
                            <circle cx="21.5" cy="15.5" r="3.5"/>
                            <path d="M4.5 15.5 8.5 7h7l4 8.5"/>
                            <path d="M8 7h6"/>
                        </svg>
                    </span>
                </a>

                <!-- Main Navigation -->
                <nav class="main-nav">
                    <a href="#home" class="nav-pill is-active">
                        <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7A1 1 0 003 11h1v7a1 1 0 001 1h4v-5h2v5h4a1 1 0 001-1v-7h1a1 1 0 00.707-1.707l-7-7z"/></svg>
                        Home
                    </a>
                    <a href="#catalogue" class="nav-pill">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="5.5" cy="17.5" r="3.5"/><circle cx="18.5" cy="17.5" r="3.5"/><path d="M5.5 17.5 10 8h5l3.5 9.5"/><path d="M9.2 8h5.3"/></svg>
                        Fleet
                    </a>
                    <?php if (is_logged_in()): ?>
                    <!-- The signed-in view has no hero, so the intro clip lives here. -->
                    <a href="#watch-video" class="nav-pill" id="watch-video-btn"
                       role="button" aria-haspopup="dialog" aria-controls="intro-modal">
                        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                        Watch Video
                    </a>
                    <?php endif; ?>
                </nav>

                <div class="header-actions">
                    <span class="nav-divider" aria-hidden="true"></span>
                    <?php if (is_logged_in()): ?>
                        <a href="logout.php" class="pill-login" id="nav-logout">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                            Log-out
                        </a>
                    <?php else: ?>
                        <!-- §3.2 — a visitor sees Register and Log-in, never Log-out -->
                        <a href="register.php" class="pill-login pill-ghost" id="nav-register">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
                            Register
                        </a>
                        <a href="login.php" class="pill-login" id="nav-login">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
                            Log-in
                        </a>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </header>

    <main id="home">

        <!-- Flash messages (kept when the hero was removed) -->
        <?php if (isset($_SESSION['success']) || isset($_SESSION['error']) || !empty($db_error)): ?>
        <div class="container home-alerts">
            <!-- Flash messages -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success" id="success-alert">
                    <span>&#10024; <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></span>
                    <button class="alert-close">&times;</button>
                </div>
            <?php endif; ?>
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger" id="error-alert">
                    <span>&#9888;&#65039; <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></span>
                    <button class="alert-close">&times;</button>
                </div>
            <?php endif; ?>
            <?php if (!empty($db_error)): ?>
                <div class="alert alert-danger">
                    <span>&#9888;&#65039; The fleet could not be loaded right now. Please try again later.</span>
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if (is_logged_in()): ?>
        <!-- ======== CLIENT DASHBOARD VIEW ========
             The terrain showcase belongs to the signed-in customer, not to the
             public home page (which is for visitors only). -->
        <section class="fleet-categories terrain-showcase" id="ride-terrain" aria-label="Where will you ride">
            <!-- Full-bleed stage: outside the container so it spans the whole
                 viewport, exactly like the reference video. -->
                <div class="xc-stage" id="terrain-row" role="group" aria-label="Ride terrains">
                    <?php $spotIndex = 0; ?>
                    <?php foreach ($terrainSpots as $spotCategory => $spot): ?>
                        <?php
                        $spotBike  = $terrainBike[$spotCategory] ?? null;
                        $spotPhoto = $spotBike['image_url'] ?? $spot['photo'];
                        $isOpen    = $spotIndex === 0;
                        ?>
                        <img class="xc-bg xc-photo-<?php echo e($spot['slug']); ?><?php echo $isOpen ? ' is-active' : ''; ?>"
                             src="<?php echo e($spotPhoto); ?>"
                             alt="<?php echo $isOpen ? e($spot['place']) . ' riding terrain' : ''; ?>"
                             loading="<?php echo $isOpen ? 'eager' : 'lazy'; ?>"
                             decoding="async">
                        <?php $spotIndex++; ?>
                    <?php endforeach; ?>

                    <span class="xc-stage-shade" aria-hidden="true"></span>

                    <!-- Card row: every place EXCEPT the active one. The chosen
                         card "opens" — it leaves the row and becomes the stage
                         background — while the bike shown always comes from the
                         `bikes` table, so the fleet and this section never
                         drift apart. -->
                    <div class="xc-fan">
                        <?php $spotIndex = 0; ?>
                        <?php foreach ($terrainSpots as $spotCategory => $spot): ?>
                            <?php $fanBike = $terrainBike[$spotCategory] ?? null; ?>
                            <button type="button"
                                    class="xc-card<?php echo $spotIndex === 0 ? ' is-active' : ''; ?>"
                                    aria-pressed="<?php echo $spotIndex === 0 ? 'true' : 'false'; ?>"
                                    aria-label="Show <?php echo e($spot['place']); ?>">
                                <img src="<?php echo e($fanBike['image_url'] ?? $spot['photo']); ?>"
                                     alt="" loading="lazy" decoding="async" width="300" height="400">
                                <span class="xc-card-label">
                                    <span class="xc-card-tagline"><?php echo e($spotCategory); ?> &middot; <?php echo e($spot['surface']); ?></span>
                                    <span class="xc-card-name"><?php echo $spot['place']; ?></span>
                                </span>
                            </button>
                            <?php $spotIndex++; ?>
                        <?php endforeach; ?>
                    </div>

                    <!-- Copy block per place; only the open one is visible -->
                    <?php $spotIndex = 0; ?>
                    <?php foreach ($terrainSpots as $spotCategory => $spot): ?>
                        <?php $spotBike = $terrainBike[$spotCategory] ?? null; ?>
                        <div class="xc-copy<?php echo $spotIndex === 0 ? ' is-active' : ''; ?>"
                             aria-hidden="<?php echo $spotIndex === 0 ? 'false' : 'true'; ?>">
                            <p class="xc-kicker"><?php echo $spot['kicker']; ?></p>
                            <h3 class="xc-title"><?php echo $spot['place']; ?></h3>
                            <p class="xc-desc"><?php echo $spot['desc']; ?></p>
                            <dl class="xc-facts">
                                <div>
                                    <dt>Surface</dt>
                                    <dd><?php echo e($spot['surface']); ?></dd>
                                </div>
                                <div>
                                    <dt>Best for</dt>
                                    <dd><?php echo e($spot['suits']); ?></dd>
                                </div>
                            </dl>

                            <?php if ($spotBike): ?>
                                <div class="xc-bike">
                                    <span class="xc-bike-label">Bike for this place</span>
                                    <p class="xc-bike-name"><?php echo e($spotBike['name']); ?></p>
                                    <p class="xc-bike-price">
                                        <strong>&#8369;<?php echo number_format((float) $spotBike['price_per_day'], 2); ?></strong> / day
                                        <span class="xc-bike-status status-<?php echo strtolower((string) $spotBike['status']); ?>">
                                            <?php echo e($spotBike['status']); ?>
                                        </span>
                                    </p>
                                </div>
                            <?php else: ?>
                                <div class="xc-bike">
                                    <span class="xc-bike-label">Bike for this place</span>
                                    <p class="xc-bike-name">Coming soon</p>
                                </div>
                            <?php endif; ?>

                            <a class="xc-cta" href="#catalogue"
                               onclick="filterCategory('<?php echo e($spotCategory); ?>')">
                                See <?php echo e($spotCategory); ?> bikes
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"
                                     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M9 6l6 6-6 6"/>
                                </svg>
                            </a>
                        </div>
                        <?php $spotIndex++; ?>
                    <?php endforeach; ?>

                    <!-- Nav arrows + progress line + counter, like the reference -->
                    <div class="xc-controls">
                        <button type="button" class="xc-arrow" id="terrain-prev" aria-label="Previous place">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"
                                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
                        </button>
                        <div class="xc-progress" id="terrain-progress" aria-hidden="true">
                            <?php for ($i = 0; $i < count($terrainSpots); $i++): ?>
                                <span class="xc-bar<?php echo $i === 0 ? ' is-active' : ''; ?>"></span>
                            <?php endfor; ?>
                        </div>
                        <span class="xc-counter" id="terrain-counter" aria-hidden="true">1 / <?php echo count($terrainSpots); ?></span>
                        <button type="button" class="xc-arrow" id="terrain-next" aria-label="Next place">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"
                                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                        </button>
                    </div>
                </div>
        </section>
        <?php else: ?>

        <!-- ======== HERO SECTION (visitors only) ======== -->
        <section class="hero">
            <div class="hero-photo" aria-hidden="true"
                 data-hero-photo="images/cyclists_bg.jpg"
                 data-photo-title="Velocity Rides &mdash; cyclists at sunset">
                <img src="images/cyclists_bg.jpg" alt="">
            </div>
            <!-- Blue diagonal stripe accent (bottom-right, matches mockup) -->
            <div class="hero-stripe" aria-hidden="true"></div>

            <div class="container hero-inner">
                <!-- Hero copy -->
                <div class="hero-copy">
                    <div class="hero-badge">
                        <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M11.983 1.907a.75.75 0 00-1.292-.657l-8.5 9.5A.75.75 0 002.75 12h6.572l-1.305 6.093a.75.75 0 001.292.657l8.5-9.5A.75.75 0 0017.25 8h-6.572l1.305-6.093z"/></svg>
                        Rent &bull; Ride &bull; Explore
                    </div>

                    <h1>
                        Rent the Perfect<br>
                        <span class="h1-blue">Ride,</span> Conquer Any<br>
                        <span class="accent-script">Journey</span>
                    </h1>

                    <p>Experience the freedom of cycling! Choose from our top-quality bikes and explore more, anytime, anywhere.</p>

                    <div class="hero-cta-row">
                        <a href="#catalogue" class="btn-hero" id="browse-fleet-btn">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="5.5" cy="17.5" r="3.5"/><circle cx="18.5" cy="17.5" r="3.5"/>
                                <path d="M5.5 17.5 10 8h5l3.5 9.5"/><path d="M9.2 8h5.3"/>
                            </svg>
                            Browse Fleet
                            <svg class="chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                        </a>
                        <a href="#watch-video" class="btn-watch" id="watch-video-btn"
                           role="button" aria-haspopup="dialog" aria-controls="intro-modal">
                            <span class="btn-watch-icon">
                                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                            </span>
                            Watch Video
                        </a>
                    </div>
                </div>
            </div>

        </section><!-- /hero -->

        <!-- == STATS BAR - white card below hero == -->
        <div class="stats-bar-wrapper">
            <div class="container">
                <div class="stats-bar">
                    <div class="stat-item">
                        <span class="stat-icon-wrap">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="5.5" cy="17.5" r="3.5"/><circle cx="18.5" cy="17.5" r="3.5"/>
                                <path d="M5.5 17.5 10 8h5l3.5 9.5"/><path d="M9.2 8h5.3"/>
                            </svg>
                        </span>
                        <div class="stat-text">
                            <div class="stat-num"><?php echo $totalBikes; ?>+</div>
                            <div class="stat-label">Premium Bike Types</div>
                        </div>
                    </div>
                    <div class="stat-divider" aria-hidden="true"></div>
                    <div class="stat-item">
                        <span class="stat-icon-wrap">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 2.75 20 6v5.6c0 4.9-3.4 8.4-8 9.65-4.6-1.25-8-4.75-8-9.65V6z"/>
                                <path d="M8.6 11.9l2.5 2.5 4.4-4.9"/>
                            </svg>
                        </span>
                        <div class="stat-text">
                            <div class="stat-num">100%</div>
                            <div class="stat-label">Safe &amp; Reliable</div>
                        </div>
                    </div>
                    <div class="stat-divider" aria-hidden="true"></div>
                    <div class="stat-item">
                        <span class="stat-icon-wrap stat-icon-star">
                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M12 3.4l2.72 5.51 6.08.88-4.4 4.29 1.04 6.05L12 17.28l-5.44 2.85 1.04-6.05-4.4-4.29 6.08-.88z"/>
                            </svg>
                        </span>
                        <div class="stat-text">
                            <div class="stat-num">98%</div>
                            <div class="stat-label">Customer Satisfaction</div>
                        </div>
                    </div>
                    <div class="stat-divider" aria-hidden="true"></div>
                    <div class="stat-item">
                        <span class="stat-icon-wrap stat-icon-pin">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/>
                                <circle cx="12" cy="10" r="3"/>
                            </svg>
                        </span>
                        <div class="stat-text">
                            <div class="stat-num">24/7</div>
                            <div class="stat-label">Rental Support</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ======== FLEET CATEGORIES (visitors only) ======== -->
        <section class="fleet-categories" id="fleet-preview">
            <div class="container">
                <div class="section-label-row">
                    <span class="section-line" aria-hidden="true"></span>
                    <h2 class="section-heading">Explore Our Fleet</h2>
                    <span class="section-line" aria-hidden="true"></span>
                </div>
                <p class="section-sub">Find the perfect ride for your adventure.</p>

                <div class="category-grid">
                    <a href="#catalogue" class="category-card" onclick="filterCategory('Mountain')">
                        <img src="images/mountain_bike.jpg" alt="Mountain Bikes">
                        <div class="category-overlay"></div>
                        <div class="category-info">
                            <span class="category-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 17l4-8 4 4 4-6 4 10"/></svg>
                            </span>
                            <div>
                                <div class="category-name">Mountain Bikes</div>
                                <div class="category-tagline">Go off-road</div>
                            </div>
                        </div>
                        <span class="category-arrow" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg>
                        </span>
                    </a>

                    <a href="#catalogue" class="category-card" onclick="filterCategory('Road')">
                        <img src="images/road_bike.jpg" alt="Road Bikes">
                        <div class="category-overlay"></div>
                        <div class="category-info">
                            <span class="category-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 17h14M5 17V7h2l2.5 5h3L15 7h2v10"/></svg>
                            </span>
                            <div>
                                <div class="category-name">Road Bikes</div>
                                <div class="category-tagline">Ride faster</div>
                            </div>
                        </div>
                        <span class="category-arrow" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg>
                        </span>
                    </a>

                    <a href="#catalogue" class="category-card" onclick="filterCategory('Hybrid')">
                        <img src="images/hybrid_bike.jpg" alt="City Bikes">
                        <div class="category-overlay"></div>
                        <div class="category-info">
                            <span class="category-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
                            </span>
                            <div>
                                <div class="category-name">City Bikes</div>
                                <div class="category-tagline">Ride in style</div>
                            </div>
                        </div>
                        <span class="category-arrow" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg>
                        </span>
                    </a>

                    <a href="#catalogue" class="category-card" onclick="filterCategory('Electric')">
                        <img src="images/electric_bike.jpg" alt="E-Bikes">
                        <div class="category-overlay"></div>
                        <div class="category-info">
                            <span class="category-icon">
                                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M11.983 1.907a.75.75 0 00-1.292-.657l-8.5 9.5A.75.75 0 002.75 12h6.572l-1.305 6.093a.75.75 0 001.292.657l8.5-9.5A.75.75 0 0017.25 8h-6.572l1.305-6.093z"/></svg>
                            </span>
                            <div>
                                <div class="category-name">E-Bikes</div>
                                <div class="category-tagline">Ride smarter</div>
                            </div>
                        </div>
                        <span class="category-arrow" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg>
                        </span>
                    </a>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- ======== FULL CATALOGUE ======== -->
        <section class="catalogue-section" id="catalogue">
            <div class="container">
                <div class="section-header">
                    <div class="section-title">
                        <h2>All Available Bikes</h2>
                        <p>Filter by category or search by bike model to find your match</p>
                    </div>
                </div>

                <!-- Controls -->
                <div class="controls-wrapper">
                    <div class="search-box">
                        <input type="text" id="bike-search" placeholder="Search by name, features..." aria-label="Search bikes">
                    </div>
                    <div class="filter-buttons">
                        <button class="filter-btn active" data-filter="all"      id="btn-filter-all">All Bikes</button>
                        <button class="filter-btn" data-filter="Mountain"        id="btn-filter-mountain">Mountain</button>
                        <button class="filter-btn" data-filter="Road"            id="btn-filter-road">Road</button>
                        <button class="filter-btn" data-filter="Electric"        id="btn-filter-electric">Electric</button>
                        <button class="filter-btn" data-filter="Hybrid"          id="btn-filter-hybrid">Hybrid</button>
                    </div>
                </div>

                <!-- Bike Grid -->
                <div class="bike-grid" id="bike-display-grid">
                    <?php if (empty($bikes)): ?>
                        <div class="no-bikes-msg">
                            <h3>No bikes found. Please check back later or add new bikes in the Admin Panel.</h3>
                        </div>
                    <?php else: ?>
                        <?php foreach ($bikes as $bike): ?>
                            <?php $hoverGif = getBikeHoverGif($bike); ?>
                            <div class="bike-card<?php echo $hoverGif ? ' has-hover-gif' : ''; ?>" data-category="<?php echo htmlspecialchars($bike['category']); ?>">
                                <div class="bike-image-wrapper">
                                    <!-- Clicking the photo opens it bigger, for a closer look -->
                                    <button type="button" class="bike-photo-open"
                                            data-photo="<?php echo htmlspecialchars($bike['image_url']); ?>"
                                            data-photo-title="<?php echo htmlspecialchars($bike['name']); ?>"
                                            aria-label="View a bigger photo of <?php echo htmlspecialchars($bike['name']); ?>"></button>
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
                                            <span>&#8369;<?php echo number_format($bike['price_per_day'], 2); ?></span> / day
                                        </div>
                                        <?php if ($bike['status'] == 'Available'): ?>
                                            <?php if (is_logged_in()): ?>
                                                <!-- Renting is a client-dashboard action only. -->
                                                <button class="btn btn-primary btn-rent-trigger"
                                                        data-id="<?php echo $bike['id']; ?>"
                                                        data-name="<?php echo htmlspecialchars($bike['name']); ?>"
                                                        data-price="<?php echo $bike['price_per_day']; ?>"
                                                        data-status="<?php echo $bike['status']; ?>"
                                                        id="rent-btn-<?php echo $bike['id']; ?>">
                                                    Rent Now
                                                </button>
                                            <?php else: ?>
                                                <!-- A visitor may browse the fleet, but not rent it. -->
                                                <a class="btn btn-primary" href="login.php"
                                                   id="rent-login-<?php echo $bike['id']; ?>">
                                                    Log in to rent
                                                </a>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <button class="btn btn-outline" disabled>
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

    <!-- ======== BOOKING MODAL ======== -->
    <div class="modal" id="rent-modal">
        <div class="modal-backdrop"></div>
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Book Rental: <span id="booking-bike-name" class="text-accent">Bike Name</span></h3>
                <button class="modal-close" aria-label="Close modal">&times;</button>
            </div>
            <div class="modal-body">
                <form action="api/book_bike.php" method="POST" id="booking-form">
                    <?php echo csrf_field(); /* protection 3 */ ?>
                    <input type="hidden" name="bike_id" id="booking-bike-id">
                    <input type="hidden" id="booking-bike-price">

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

                    <div class="estimate-panel">
                        <div class="estimate-row"><span>Rate / Day:</span><span id="calc-price-day">&#8369;0.00</span></div>
                        <div class="estimate-row"><span>Rental Duration:</span><span id="calc-total-days">0 Days</span></div>
                        <div class="estimate-row"><span>Total Estimated Cost:</span><span id="calc-total-price" class="text-accent">&#8369;0.00</span></div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block" id="submit-booking">Confirm Booking &amp; Rent</button>
                </form>
            </div>
        </div>
    </div>

    <!-- ======== FOOTER ======== -->
    <footer>
        <div class="container">
            <div class="footer-grid">
                <div class="footer-brand">
                    <a href="index.php" class="logo footer-logo">
                        <div class="logo-icon footer-logo-icon">V</div>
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
                <p>&copy; <?php echo date('Y'); ?> <?php echo e(app_config()['app']['owner'] ?? 'Student Name'); ?>. All rights reserved.</p>
                <p><?php echo e($CONFIG['app']['name']); ?></p>
            </div>
        </div>
    </footer>

    <!-- ======== SHORT INTRO CLIP ("Watch Video") ======== -->
    <div class="modal" id="intro-modal">
        <div class="modal-backdrop"></div>
        <div class="modal-content modal-video">
            <div class="modal-header">
                <h3 class="modal-title">Velocity Rides &mdash; short intro</h3>
                <button type="button" class="modal-close" aria-label="Close video">&times;</button>
            </div>
            <div class="modal-body">
                <?php if (is_file(__DIR__ . '/images/video/intro.mp4')): ?>
                    <!-- A real clip wins when one is supplied: images/video/intro.mp4 -->
                    <video class="intro-video" id="intro-video" controls playsinline preload="metadata"
                           poster="images/cyclists_bg.jpg">
                        <source src="images/video/intro.mp4" type="video/mp4">
                        Your browser cannot play this video.
                    </video>
                <?php else: ?>
                    <div class="intro-player">
                        <canvas class="intro-canvas" id="intro-canvas" width="960" height="540"
                                role="img" aria-label="Short intro: cyclists and the Velocity Rides fleet"></canvas>
                        <div class="intro-bar">
                            <button type="button" class="intro-btn" id="intro-toggle">Pause</button>
                            <div class="intro-track"><span class="intro-fill" id="intro-fill"></span></div>
                            <span class="intro-time" id="intro-time">0:00 / 0:12</span>
                        </div>
                    </div>
                    <p class="intro-note">Short intro clip &mdash; 12 seconds, loops while it plays.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ======== BIKE PHOTO (click a fleet photo to see it bigger) ======== -->
    <div class="modal" id="photo-modal">
        <div class="modal-backdrop"></div>
        <div class="modal-content modal-photo">
            <div class="modal-header">
                <h3 class="modal-title" id="photo-modal-title">Bike photo</h3>
                <button type="button" class="modal-close" aria-label="Close photo">&times;</button>
            </div>
            <div class="modal-body">
                <img class="photo-full" id="photo-full" alt="">
            </div>
        </div>
    </div>

    <script src="js/app.js"></script>
    <script src="js/terrain.js"></script>
    <script src="js/idle.js"></script>
    <script src="js/logout.js"></script>
</body>
</html>
