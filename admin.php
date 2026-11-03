<?php
session_start();
require_once 'config/db.php';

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
    $db_error = $e->getMessage();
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
    <title>Admin Dashboard | Velocity Rides</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="admin-body">

    <div class="admin-layout">
        
        <!-- Sidebar Navigation -->
        <aside class="admin-sidebar">
            <a href="index.php" class="logo">
                <div class="logo-icon">V</div>
                Velocity<span>Rides</span>
            </a>
            
            <ul class="admin-menu">
                <li class="admin-menu-item" data-tab="dashboard" id="menu-dashboard">
                    <a href="#dashboard">
                        <span>📊</span> Dashboard Overview
                    </a>
                </li>
                <li class="admin-menu-item" data-tab="bikes" id="menu-bikes">
                    <a href="#bikes">
                        <span>🚲</span> Manage Fleet
                    </a>
                </li>
                <li class="admin-menu-item" data-tab="rentals" id="menu-rentals">
                    <a href="#rentals">
                        <span>📅</span> Manage Bookings
                    </a>
                </li>
                <li style="margin-top: auto; padding-top: 2rem;">
                    <a href="index.php" class="btn btn-outline" style="width: 100%; color: white; border-color: rgba(255,255,255,0.2); margin-bottom: 0.5rem;">
                        <span>🏠</span> Customer Site
                    </a>
                    <a href="logout.php" class="btn btn-outline" style="width: 100%; color: #ef4444; border-color: rgba(239,68,68,0.3);">
                        <span>🚪</span> Log Out
                    </a>
                </li>
            </ul>
        </aside>

        <!-- Main Workspace -->
        <main class="admin-main">
            
            <!-- Dashboard Top Nav -->
            <div class="admin-header">
                <div class="admin-title">
                    <h1>Admin Control Panel</h1>
                    <p>Manage fleet details, track reservations, and view statistics.</p>
                </div>
            </div>

            <!-- Session Flash Alerts -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success" id="admin-success-alert">
                    <span>✨ <?php echo $_SESSION['success']; unset($_SESSION['success']); ?></span>
                    <button class="alert-close">&times;</button>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger" id="admin-error-alert">
                    <span>⚠️ <?php echo $_SESSION['error']; unset($_SESSION['error']); ?></span>
                    <button class="alert-close">&times;</button>
                </div>
            <?php endif; ?>

            <?php if (isset($db_error)): ?>
                <div class="alert alert-danger">
                    <span>⚠️ Database Error: <?php echo $db_error; ?>. Verify that MySQL is running in XAMPP.</span>
                </div>
            <?php endif; ?>

            <!-- TAB 1: OVERVIEW DASHBOARD -->
            <div id="tab-dashboard" class="admin-tab-content active">
                
                <!-- Metrics Grid -->
                <div class="metrics-grid">
                    <div class="metric-card">
                        <div class="metric-info">
                            <h3>Total Fleet</h3>
                            <div class="metric-val"><?php echo $totalBikes; ?></div>
                        </div>
                        <div class="metric-icon icon-blue">🚲</div>
                    </div>
                    <div class="metric-card">
                        <div class="metric-info">
                            <h3>Active Rentals</h3>
                            <div class="metric-val"><?php echo $activeRentals; ?></div>
                        </div>
                        <div class="metric-icon icon-orange">⚡</div>
                    </div>
                    <div class="metric-card">
                        <div class="metric-info">
                            <h3>Pending Requests</h3>
                            <div class="metric-val"><?php echo $pendingBookings; ?></div>
                        </div>
                        <div class="metric-icon icon-purple">🕒</div>
                    </div>
                    <div class="metric-card">
                        <div class="metric-info">
                            <h3>Total Revenue</h3>
                            <div class="metric-val">₱<?php echo number_format($totalEarnings, 2); ?></div>
                        </div>
                        <div class="metric-icon icon-green">💵</div>
                    </div>
                </div>

                <!-- Recent Activities Table -->
                <div class="card-table-wrapper">
                    <div class="table-title">
                        <span>Recent Reservations</span>
                        <a href="#rentals" onclick="document.getElementById('menu-rentals').click();" class="btn btn-secondary" style="font-size: 0.8rem; padding: 0.4rem 0.8rem;">View All Bookings</a>
                    </div>
                    <div class="table-responsive">
                        <table>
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
                                    <tr>
                                        <td colspan="6" style="text-align: center; color: var(--text-muted);">No rental activity recorded.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php 
                                    $recentCount = 0;
                                    foreach ($rentals as $rental): 
                                        if ($recentCount++ >= 5) break; // Display only top 5 recent
                                    ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($rental['customer_name']); ?></strong>
                                            </td>
                                            <td><?php echo htmlspecialchars($rental['bike_name']); ?></td>
                                            <td><?php echo date('M d, Y', strtotime($rental['start_date'])); ?></td>
                                            <td><?php echo date('M d, Y', strtotime($rental['end_date'])); ?></td>
                                            <td>₱<?php echo number_format($rental['total_price'], 2); ?></td>
                                            <td>
                                                <span class="badge status-<?php echo strtolower($rental['status']); ?>">
                                                    <?php echo htmlspecialchars($rental['status']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- TAB 2: MANAGE BIKES -->
            <div id="tab-bikes" class="admin-tab-content">
                <div class="card-table-wrapper">
                    <div class="table-title">
                        <span>Bikes Catalogue Inventory</span>
                        <button class="btn btn-primary" id="btn-add-bike-trigger">➕ Add Bike</button>
                    </div>
                    <div class="table-responsive">
                        <table>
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
                                    <tr>
                                        <td colspan="7" style="text-align: center; color: var(--text-muted);">No bikes in fleet inventory. Click "Add Bike" to insert.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($bikes as $bike): ?>
                                        <tr>
                                            <td><?php echo $bike['id']; ?></td>
                                            <td>
                                                <img src="<?php echo htmlspecialchars($bike['image_url']); ?>" alt="Bike" style="width: 60px; height: 40px; object-fit: cover; border-radius: var(--radius-sm);">
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($bike['name']); ?></strong>
                                                <div style="font-size: 0.8rem; color: var(--text-muted); max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                                    <?php echo htmlspecialchars($bike['description']); ?>
                                                </div>
                                            </td>
                                            <td><?php echo htmlspecialchars($bike['category']); ?></td>
                                            <td>₱<?php echo number_format($bike['price_per_day'], 2); ?></td>
                                            <td>
                                                <span class="badge status-<?php echo strtolower($bike['status']); ?>">
                                                    <?php echo htmlspecialchars($bike['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="actions-cell">
                                                    <button class="btn-icon btn-icon-edit btn-edit-bike" 
                                                            data-id="<?php echo $bike['id']; ?>"
                                                            data-name="<?php echo htmlspecialchars($bike['name']); ?>"
                                                            data-category="<?php echo htmlspecialchars($bike['category']); ?>"
                                                            data-price="<?php echo $bike['price_per_day']; ?>"
                                                            data-status="<?php echo $bike['status']; ?>"
                                                            data-desc="<?php echo htmlspecialchars($bike['description']); ?>"
                                                            title="Edit Details"
                                                            id="bike-edit-<?php echo $bike['id']; ?>">
                                                        ✏️
                                                    </button>
                                                    <a href="api/manage_bike.php?action=delete&id=<?php echo $bike['id']; ?>" 
                                                       class="btn-icon btn-icon-delete" 
                                                       onclick="return confirmDelete('Are you sure you want to delete this bike and its complete rental history?');"
                                                       title="Delete Bike"
                                                       id="bike-delete-<?php echo $bike['id']; ?>">
                                                        🗑️
                                                    </a>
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

            <!-- TAB 3: MANAGE RENTALS -->
            <div id="tab-rentals" class="admin-tab-content">
                <div class="card-table-wrapper">
                    <div class="table-title">
                        <span>Customer Rental Bookings</span>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Bike Model</th>
                                    <th>Customer Information</th>
                                    <th>Dates</th>
                                    <th>Price</th>
                                    <th>Status</th>
                                    <th>Update Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($rentals)): ?>
                                    <tr>
                                        <td colspan="8" style="text-align: center; color: var(--text-muted);">No rental bookings recorded yet.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($rentals as $rental): ?>
                                        <tr>
                                            <td>#<?php echo $rental['id']; ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($rental['bike_name']); ?></strong>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($rental['customer_name']); ?></strong>
                                                <div style="font-size: 0.8rem; color: var(--text-muted);">
                                                    📞 <?php echo htmlspecialchars($rental['customer_phone']); ?><br>
                                                    ✉️ <?php echo htmlspecialchars($rental['customer_email']); ?>
                                                </div>
                                            </td>
                                            <td>
                                                <span style="font-size: 0.85rem;">
                                                    From: <?php echo date('M d, Y', strtotime($rental['start_date'])); ?><br>
                                                    To: <?php echo date('M d, Y', strtotime($rental['end_date'])); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <strong>₱<?php echo number_format($rental['total_price'], 2); ?></strong>
                                            </td>
                                            <td>
                                                <span class="badge status-<?php echo strtolower($rental['status']); ?>">
                                                    <?php echo htmlspecialchars($rental['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="actions-cell">
                                                    <?php if ($rental['status'] === 'Pending'): ?>
                                                        <a href="api/manage_rental.php?action=status&status=Active&id=<?php echo $rental['id']; ?>" 
                                                           class="btn btn-secondary" 
                                                           style="font-size: 0.75rem; padding: 0.25rem 0.5rem;"
                                                           title="Approve / Handover Bike"
                                                           id="rental-approve-<?php echo $rental['id']; ?>">
                                                            Activate
                                                        </a>
                                                        <a href="api/manage_rental.php?action=status&status=Cancelled&id=<?php echo $rental['id']; ?>" 
                                                           class="btn btn-outline" 
                                                           style="font-size: 0.75rem; padding: 0.25rem 0.5rem; color: var(--danger); border-color: rgba(239, 68, 68, 0.2);"
                                                           title="Cancel Booking"
                                                           id="rental-cancel-<?php echo $rental['id']; ?>">
                                                            Cancel
                                                        </a>
                                                    <?php elseif ($rental['status'] === 'Active'): ?>
                                                        <a href="api/manage_rental.php?action=status&status=Completed&id=<?php echo $rental['id']; ?>" 
                                                           class="btn btn-secondary" 
                                                           style="font-size: 0.75rem; padding: 0.25rem 0.5rem; background-color: var(--success-light); color: var(--success);"
                                                           title="Complete / Return Bike"
                                                           id="rental-complete-<?php echo $rental['id']; ?>">
                                                            Complete Return
                                                        </a>
                                                    <?php else: ?>
                                                        <span style="font-size: 0.8rem; color: var(--text-muted);">No actions</span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <a href="api/manage_rental.php?action=delete&id=<?php echo $rental['id']; ?>" 
                                                   class="btn-icon btn-icon-delete" 
                                                   onclick="return confirmDelete('Are you sure you want to delete this reservation record? If the booking is active, this will release the bike back to Available status.');"
                                                   title="Delete / Archive Record"
                                                   id="rental-delete-<?php echo $rental['id']; ?>">
                                                    🗑️
                                                </a>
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

    <!-- Add/Edit Bike Modal -->
    <div class="modal" id="bike-modal">
        <div class="modal-backdrop"></div>
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="bike-modal-action">Add New Bike</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <form action="api/manage_bike.php?action=create" method="POST">
                    <input type="hidden" name="id" id="bike-id">
                    
                    <div class="form-group">
                        <label for="bike-name">Bike Model Name</label>
                        <input type="text" name="name" id="bike-name" class="form-control" placeholder="e.g. Trail Blazer X1" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="bike-category">Category</label>
                            <select name="category" id="bike-category" class="form-control" required>
                                <option value="Mountain">Mountain</option>
                                <option value="Road">Road</option>
                                <option value="Electric">Electric</option>
                                <option value="Hybrid">Hybrid</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="bike-price">Price / Day (₱)</label>
                            <input type="number" step="0.01" name="price_per_day" id="bike-price" class="form-control" placeholder="25.00" required>
                        </div>
                    </div>

                    <!-- Status Group (Only visible when editing a bike) -->
                    <div class="form-group" id="bike-status-group" style="display: none;">
                        <label for="bike-status">Status</label>
                        <select name="status" id="bike-status" class="form-control">
                            <option value="Available">Available</option>
                            <option value="Rented">Rented</option>
                            <option value="Maintenance">Maintenance</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="bike-description">Description & Features</label>
                        <textarea name="description" id="bike-description" class="form-control" placeholder="Describe the bike features, gear options, size..." required></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1rem;" id="bike-form-submit">Save Bike Details</button>
                </form>
            </div>
        </div>
    </div>

    <script src="js/app.js"></script>
</body>
</html>
