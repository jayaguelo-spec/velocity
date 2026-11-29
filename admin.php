<?php
/**
 * admin.php — the administrative dashboard.
 *
 * Section 13.1: only an account with the admin role may open this page.
 *   - a visitor who has not logged in is sent to the log-in page
 *   - a logged-in normal user is refused, and the attempt is written to the
 *     activity log as ADMIN_ACCESS_DENIED (see require_admin()).
 */

require_once __DIR__ . '/php/bootstrap.php';

require_login();
require_admin($pdo);

$me = $_SESSION['user'] ?? [];

try {
    // 1. Fetch Metrics Data
    // Total Bikes
    $stmt = $pdo->query("SELECT COUNT(*) FROM bikes");
    $totalBikes = $stmt->fetchColumn();

    // Active Rentals
    $stmt = $pdo->query("SELECT COUNT(*) FROM rentals WHERE status = 'Active'");
    $activeRentals = $stmt->fetchColumn();

    // Pending Bookings
    $stmt = $pdo->query("SELECT COUNT(*) FROM rentals WHERE status = 'Pending'");
    $pendingBookings = $stmt->fetchColumn();

    // Total Earnings
    $stmt = $pdo->query("SELECT SUM(total_price) FROM rentals WHERE status IN ('Active', 'Completed')");
    $totalEarnings = $stmt->fetchColumn() ?: 0.00;

    // 2. Fetch all bikes
    $stmt = $pdo->query("SELECT * FROM bikes ORDER BY name ASC");
    $bikes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 3. Fetch all rentals with bike names
    $stmt = $pdo->query("SELECT r.*, b.name as bike_name FROM rentals r JOIN bikes b ON r.bike_id = b.id ORDER BY r.created_at DESC");
    $rentals = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // Protection 10: the visitor never sees the real database error.
    error_log('[ADMIN] ' . $e->getMessage());
    $db_error = true;
    $totalBikes = 0;
    $activeRentals = 0;
    $pendingBookings = 0;
    $totalEarnings = 0;
    $bikes = [];
    $rentals = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin Panel | Velocity Vibe</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/admin.css">
    <link rel="stylesheet" href="css/logout.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <?php echo idle_meta(); /* section 8.4 */ ?>
</head>
<body class="adm-body">

<!-- §3.1 — the approved system name sits ABOVE the header -->
<div class="site-name-bar"><?php echo e($CONFIG['app']['name']); ?></div>

<div class="adm-layout">

    <!-- ══════════════════════════════════════════
         SIDEBAR NAVIGATION
    ══════════════════════════════════════════ -->
    <aside class="adm-sidebar">
        <div class="adm-brand">
            <svg class="adm-brand-logo" viewBox="0 0 60 50" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M5 5 L20 42 L30 20 L40 42 L55 5" stroke="#fff" stroke-width="6" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
            </svg>
            <span class="adm-brand-name">Velocity<strong>Vibe</strong></span>
        </div>
        <p class="adm-brand-tag">Admin Control Panel</p>

        <nav class="adm-nav">
            <p class="adm-nav-section">Main</p>
            <a href="#dashboard" class="adm-nav-link is-active" id="menu-dashboard" data-tab="dashboard">
                <i class="fa-solid fa-gauge-high"></i>
                <span>Dashboard</span>
            </a>
            <a href="#bikes" class="adm-nav-link" id="menu-bikes" data-tab="bikes">
                <i class="fa-solid fa-bicycle"></i>
                <span>Manage Fleet</span>
            </a>
            <a href="#rentals" class="adm-nav-link" id="menu-rentals" data-tab="rentals">
                <i class="fa-solid fa-calendar-check"></i>
                <span>Manage Bookings</span>
            </a>

            <p class="adm-nav-section">Security</p>
            <a href="dashboard.php" class="adm-nav-link">
                <i class="fa-solid fa-shield-halved"></i>
                <span>Security Monitoring</span>
            </a>
        </nav>

        <div class="adm-sidebar-foot">
            <div class="adm-admin-info">
                <i class="fa-solid fa-user-shield adm-admin-icon"></i>
                <div>
                    <p class="adm-admin-name"><?php echo e((string) ($me['username'] ?? 'Admin')); ?></p>
                    <p class="adm-admin-role">Administrator</p>
                </div>
            </div>
            <div class="adm-foot-links">
                <a href="index.php" class="adm-foot-btn">
                    <i class="fa-solid fa-house"></i> Customer Site
                </a>
                <a href="logout.php" class="adm-foot-btn is-danger">
                    <i class="fa-solid fa-right-from-bracket"></i> Log Out
                </a>
            </div>
        </div>
    </aside>

    <!-- ══════════════════════════════════════════
         MAIN CONTENT AREA
    ══════════════════════════════════════════ -->
    <main class="adm-main">

        <!-- Flash alerts -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="adm-alert adm-alert-ok" id="admin-success-alert">
                <i class="fa-solid fa-circle-check"></i>
                <span><?php echo e($_SESSION['success']); unset($_SESSION['success']); ?></span>
                <button class="adm-alert-close" aria-label="Dismiss">&times;</button>
            </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
            <div class="adm-alert adm-alert-danger" id="admin-error-alert">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span><?php echo e($_SESSION['error']); unset($_SESSION['error']); ?></span>
                <button class="adm-alert-close" aria-label="Dismiss">&times;</button>
            </div>
        <?php endif; ?>
        <?php if (!empty($db_error)): ?>
            <div class="adm-alert adm-alert-danger">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span>Dashboard data could not be loaded. Please try again later.</span>
            </div>
        <?php endif; ?>

        <!-- ═══════════════════════════════════════
             TAB 1: OVERVIEW DASHBOARD
        ═══════════════════════════════════════ -->
        <div id="tab-dashboard" class="adm-tab active">

            <!-- Page heading -->
            <div class="adm-page-head">
                <div>
                    <h1 class="adm-page-title">
                        <i class="fa-solid fa-gauge-high"></i> Dashboard Overview
                    </h1>
                    <p class="adm-page-sub">Welcome back, <strong><?php echo e((string) ($me['username'] ?? 'Admin')); ?></strong> &middot; <?php echo e(date('l, j F Y')); ?></p>
                </div>
            </div>

            <!-- Metrics cards -->
            <div class="adm-metrics">
                <div class="adm-metric-card">
                    <div class="adm-metric-icon-wrap adm-ic-blue">
                        <i class="fa-solid fa-bicycle"></i>
                    </div>
                    <div class="adm-metric-body">
                        <span class="adm-metric-label">Total Fleet</span>
                        <span class="adm-metric-value"><?php echo $totalBikes; ?></span>
                    </div>
                </div>
                <div class="adm-metric-card">
                    <div class="adm-metric-icon-wrap adm-ic-orange">
                        <i class="fa-solid fa-bolt"></i>
                    </div>
                    <div class="adm-metric-body">
                        <span class="adm-metric-label">Active Rentals</span>
                        <span class="adm-metric-value"><?php echo $activeRentals; ?></span>
                    </div>
                </div>
                <div class="adm-metric-card">
                    <div class="adm-metric-icon-wrap adm-ic-purple">
                        <i class="fa-solid fa-clock"></i>
                    </div>
                    <div class="adm-metric-body">
                        <span class="adm-metric-label">Pending Requests</span>
                        <span class="adm-metric-value"><?php echo $pendingBookings; ?></span>
                    </div>
                </div>
                <div class="adm-metric-card">
                    <div class="adm-metric-icon-wrap adm-ic-green">
                        <i class="fa-solid fa-peso-sign"></i>
                    </div>
                    <div class="adm-metric-body">
                        <span class="adm-metric-label">Total Revenue</span>
                        <span class="adm-metric-value">₱<?php echo number_format($totalEarnings, 2); ?></span>
                    </div>
                </div>
            </div>

            <!-- Recent Reservations -->
            <div class="adm-panel">
                <div class="adm-panel-head">
                    <h2><i class="fa-solid fa-clock-rotate-left"></i> Recent Reservations</h2>
                    <a href="#rentals" class="adm-btn adm-btn-ghost adm-btn-sm" id="go-rentals-btn">View All Bookings</a>
                </div>
                <div class="adm-table-scroll">
                    <table class="adm-table">
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Bike Rented</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th>Total Cost</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($rentals)): ?>
                                <tr><td colspan="6" class="adm-empty">No rental activity recorded yet.</td></tr>
                            <?php else: ?>
                                <?php $count = 0; foreach ($rentals as $rental): if ($count++ >= 5) break; ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($rental['customer_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($rental['bike_name']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($rental['start_date'])); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($rental['end_date'])); ?></td>
                                    <td><strong>₱<?php echo number_format($rental['total_price'], 2); ?></strong></td>
                                    <td><span class="adm-badge status-<?php echo strtolower($rental['status']); ?>"><?php echo htmlspecialchars($rental['status']); ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ═══════════════════════════════════════
             TAB 2: MANAGE FLEET
        ═══════════════════════════════════════ -->
        <div id="tab-bikes" class="adm-tab">

            <div class="adm-page-head">
                <div>
                    <h1 class="adm-page-title"><i class="fa-solid fa-bicycle"></i> Manage Fleet</h1>
                    <p class="adm-page-sub">Add, edit or remove bikes from the catalogue.</p>
                </div>
                <button class="adm-btn adm-btn-primary" id="btn-add-bike-trigger">
                    <i class="fa-solid fa-plus"></i> Add Bike
                </button>
            </div>

            <div class="adm-panel">
                <div class="adm-panel-head">
                    <h2><i class="fa-solid fa-list"></i> Bikes Catalogue Inventory</h2>
                    <span class="adm-panel-count"><?php echo count($bikes); ?> bikes</span>
                </div>
                <div class="adm-table-scroll">
                    <table class="adm-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Image</th>
                                <th>Bike Model</th>
                                <th>Category</th>
                                <th>Price / Day</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($bikes)): ?>
                                <tr><td colspan="7" class="adm-empty">No bikes in fleet inventory. Click "Add Bike" to insert.</td></tr>
                            <?php else: ?>
                                <?php foreach ($bikes as $bike): ?>
                                <tr>
                                    <td class="adm-id-cell">#<?php echo $bike['id']; ?></td>
                                    <td>
                                        <img src="<?php echo htmlspecialchars($bike['image_url']); ?>" alt="Bike" class="adm-bike-thumb">
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($bike['name']); ?></strong>
                                        <div class="adm-cell-sub"><?php echo htmlspecialchars($bike['description']); ?></div>
                                    </td>
                                    <td>
                                        <span class="adm-cat-badge"><?php echo htmlspecialchars($bike['category']); ?></span>
                                    </td>
                                    <td><strong>₱<?php echo number_format($bike['price_per_day'], 2); ?></strong></td>
                                    <td><span class="adm-badge status-<?php echo strtolower($bike['status']); ?>"><?php echo htmlspecialchars($bike['status']); ?></span></td>
                                    <td>
                                        <div class="adm-actions">
                                            <button class="adm-icon-btn adm-btn-edit btn-edit-bike"
                                                    data-id="<?php echo $bike['id']; ?>"
                                                    data-name="<?php echo htmlspecialchars($bike['name']); ?>"
                                                    data-category="<?php echo htmlspecialchars($bike['category']); ?>"
                                                    data-price="<?php echo $bike['price_per_day']; ?>"
                                                    data-status="<?php echo $bike['status']; ?>"
                                                    data-desc="<?php echo htmlspecialchars($bike['description']); ?>"
                                                    title="Edit bike"
                                                    id="bike-edit-<?php echo $bike['id']; ?>">
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </button>
                                            <form action="api/manage_bike.php?action=delete" method="POST" class="adm-inline-form"
                                                  onsubmit="return confirmDelete('Are you sure you want to delete this bike and its complete rental history?', event);">
                                                <?php echo csrf_field(); /* protection 3 */ ?>
                                                <input type="hidden" name="id" value="<?php echo (int) $bike['id']; ?>">
                                                <button type="submit" class="adm-icon-btn adm-btn-delete"
                                                        title="Delete bike"
                                                        id="bike-delete-<?php echo $bike['id']; ?>">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </form>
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

        <!-- ═══════════════════════════════════════
             TAB 3: MANAGE RENTALS
        ═══════════════════════════════════════ -->
        <div id="tab-rentals" class="adm-tab">

            <div class="adm-page-head">
                <div>
                    <h1 class="adm-page-title"><i class="fa-solid fa-calendar-check"></i> Manage Bookings</h1>
                    <p class="adm-page-sub">View and update customer rental bookings.</p>
                </div>
            </div>

            <div class="adm-panel">
                <div class="adm-panel-head">
                    <h2><i class="fa-solid fa-list-check"></i> Customer Rental Bookings</h2>
                    <span class="adm-panel-count"><?php echo count($rentals); ?> total</span>
                </div>
                <div class="adm-table-scroll">
                    <table class="adm-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Bike Model</th>
                                <th>Customer Info</th>
                                <th>Dates</th>
                                <th>Price</th>
                                <th>Status</th>
                                <th>Update</th>
                                <th>Delete</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($rentals)): ?>
                                <tr><td colspan="8" class="adm-empty">No rental bookings recorded yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($rentals as $rental): ?>
                                <tr>
                                    <td class="adm-id-cell">#<?php echo $rental['id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($rental['bike_name']); ?></strong></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($rental['customer_name']); ?></strong>
                                        <div class="adm-cell-sub">
                                            <i class="fa-solid fa-phone"></i> <?php echo htmlspecialchars($rental['customer_phone']); ?><br>
                                            <i class="fa-solid fa-envelope"></i> <?php echo htmlspecialchars($rental['customer_email']); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="adm-cell-sub">
                                            From: <?php echo date('M d, Y', strtotime($rental['start_date'])); ?><br>
                                            To: <?php echo date('M d, Y', strtotime($rental['end_date'])); ?>
                                        </span>
                                    </td>
                                    <td><strong>₱<?php echo number_format($rental['total_price'], 2); ?></strong></td>
                                    <td><span class="adm-badge status-<?php echo strtolower($rental['status']); ?>"><?php echo htmlspecialchars($rental['status']); ?></span></td>
                                    <td>
                                        <div class="adm-actions">
                                            <?php if ($rental['status'] === 'Pending'): ?>
                                                <form action="api/manage_rental.php?action=status" method="POST" class="adm-inline-form">
                                                    <?php echo csrf_field(); /* protection 3 */ ?>
                                                    <input type="hidden" name="id" value="<?php echo (int) $rental['id']; ?>">
                                                    <input type="hidden" name="status" value="Active">
                                                    <button type="submit" class="adm-btn adm-btn-sm adm-btn-success"
                                                            id="rental-approve-<?php echo $rental['id']; ?>">
                                                        <i class="fa-solid fa-check"></i> Activate
                                                    </button>
                                                </form>
                                                <form action="api/manage_rental.php?action=status" method="POST" class="adm-inline-form">
                                                    <?php echo csrf_field(); /* protection 3 */ ?>
                                                    <input type="hidden" name="id" value="<?php echo (int) $rental['id']; ?>">
                                                    <input type="hidden" name="status" value="Cancelled">
                                                    <button type="submit" class="adm-btn adm-btn-sm adm-btn-danger"
                                                            id="rental-cancel-<?php echo $rental['id']; ?>">
                                                        <i class="fa-solid fa-xmark"></i> Cancel
                                                    </button>
                                                </form>
                                            <?php elseif ($rental['status'] === 'Active'): ?>
                                                <form action="api/manage_rental.php?action=status" method="POST" class="adm-inline-form">
                                                    <?php echo csrf_field(); /* protection 3 */ ?>
                                                    <input type="hidden" name="id" value="<?php echo (int) $rental['id']; ?>">
                                                    <input type="hidden" name="status" value="Completed">
                                                    <button type="submit" class="adm-btn adm-btn-sm adm-btn-primary"
                                                            id="rental-complete-<?php echo $rental['id']; ?>">
                                                        <i class="fa-solid fa-flag-checkered"></i> Complete
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="adm-cell-muted">—</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <form action="api/manage_rental.php?action=delete" method="POST" class="adm-inline-form"
                                              onsubmit="return confirmDelete('Are you sure you want to delete this reservation record? If the booking is active, this will release the bike back to Available status.', event);">
                                            <?php echo csrf_field(); /* protection 3 */ ?>
                                            <input type="hidden" name="id" value="<?php echo (int) $rental['id']; ?>">
                                            <button type="submit" class="adm-icon-btn adm-btn-delete"
                                                    id="rental-delete-<?php echo $rental['id']; ?>">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </form>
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
</div>

<!-- §3.1 — copyright footer, on every page -->
<footer class="site-footer-bar">
    &copy; <?php echo date('Y'); ?> <?php echo e(app_config()['app']['owner'] ?? 'Student Name'); ?>. All rights reserved.
</footer>

<!-- ══════════════════════════════════════════
     ADD / EDIT BIKE MODAL
══════════════════════════════════════════ -->
<div class="adm-modal" id="bike-modal">
    <div class="adm-modal-backdrop"></div>
    <div class="adm-modal-content">
        <div class="adm-modal-header">
            <h3 class="adm-modal-title" id="bike-modal-action">Add New Bike</h3>
            <button class="adm-modal-close" aria-label="Close modal">&times;</button>
        </div>
        <div class="adm-modal-body">
            <form action="api/manage_bike.php?action=create" method="POST">
                <?php echo csrf_field(); /* protection 3 */ ?>
                <input type="hidden" name="id" id="bike-id">

                <div class="adm-form-group">
                    <label for="bike-name">Bike Model Name</label>
                    <input type="text" name="name" id="bike-name" class="adm-input" placeholder="e.g. Trail Blazer X1" required>
                </div>

                <div class="adm-form-row">
                    <div class="adm-form-group">
                        <label for="bike-category">Category</label>
                        <select name="category" id="bike-category" class="adm-input" required>
                            <option value="Mountain">Mountain</option>
                            <option value="Road">Road</option>
                            <option value="Electric">Electric</option>
                            <option value="Hybrid">Hybrid</option>
                        </select>
                    </div>
                    <div class="adm-form-group">
                        <label for="bike-price">Price / Day (₱)</label>
                        <input type="number" step="0.01" name="price_per_day" id="bike-price" class="adm-input" placeholder="25.00" required>
                    </div>
                </div>

                <div class="adm-form-group is-hidden" id="bike-status-group">
                    <label for="bike-status">Status</label>
                    <select name="status" id="bike-status" class="adm-input">
                        <option value="Available">Available</option>
                        <option value="Rented">Rented</option>
                        <option value="Maintenance">Maintenance</option>
                    </select>
                </div>

                <div class="adm-form-group">
                    <label for="bike-description">Description &amp; Features</label>
                    <textarea name="description" id="bike-description" class="adm-input adm-textarea"
                              placeholder="Describe the bike features, gear options, size..."></textarea>
                </div>

                <button type="submit" class="adm-btn adm-btn-primary adm-btn-block" id="bike-form-submit">
                    <i class="fa-solid fa-floppy-disk"></i> Save Bike Details
                </button>
            </form>
        </div>
    </div>
</div>

<script src="js/app.js"></script>
<script src="js/idle.js"></script>
<script src="js/admin_tabs.js"></script>
<script src="js/logout.js"></script>
</body>
</html>
