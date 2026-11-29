<?php
/**
 * api/book_bike.php — the customer booking endpoint (public).
 *
 * Loaded through php/bootstrap.php so the confirmation message lands in the
 * SAME session that index.php reads. Otherwise the redirect would look
 * like nothing happened.
 *
 * Protection 3: the booking form carries the session's CSRF token, so a form
 * on another site cannot create a rental in somebody else's browser.
 */

require_once __DIR__ . '/../php/bootstrap.php';

/* Renting belongs to the client dashboard: a visitor who posts the booking
   form straight to this endpoint is sent to the log-in page instead. */
if (!is_logged_in()) {
    header('Location: ../login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($pdo);

    // Collect and sanitize inputs
    $bike_id = filter_input(INPUT_POST, 'bike_id', FILTER_VALIDATE_INT);
    $customer_name = trim(filter_input(INPUT_POST, 'customer_name', FILTER_SANITIZE_SPECIAL_CHARS));
    $customer_email = trim(filter_input(INPUT_POST, 'customer_email', FILTER_VALIDATE_EMAIL));
    $customer_phone = trim(filter_input(INPUT_POST, 'customer_phone', FILTER_SANITIZE_SPECIAL_CHARS));
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';

    // Simple validation
    if (!$bike_id || empty($customer_name) || !$customer_email || empty($customer_phone) || empty($start_date) || empty($end_date)) {
        $_SESSION['error'] = "All booking fields are required and must be valid.";
        header("Location: ../index.php");
        exit();
    }

    // Check date logic
    $today = date('Y-m-d');
    if ($start_date < $today) {
        $_SESSION['error'] = "Rental start date cannot be in the past.";
        header("Location: ../index.php");
        exit();
    }

    if ($end_date < $start_date) {
        $_SESSION['error'] = "End date cannot be earlier than start date.";
        header("Location: ../index.php");
        exit();
    }

    try {
        // Start database transaction
        $pdo->beginTransaction();

        // 1. Check bike availability and get price
        $stmt = $pdo->prepare("SELECT price_per_day, status FROM bikes WHERE id = :id FOR UPDATE");
        $stmt->execute([':id' => $bike_id]);
        $bike = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$bike) {
            throw new Exception("Bike not found in inventory.");
        }

        if ($bike['status'] !== 'Available') {
            throw new Exception("This bike is no longer available for rent.");
        }

        // 2. Calculate price
        $start_ts = strtotime($start_date);
        $end_ts = strtotime($end_date);
        $diff_days = round(($end_ts - $start_ts) / (60 * 60 * 24)) + 1;
        
        if ($diff_days < 1) {
            $diff_days = 1;
        }

        $price_per_day = floatval($bike['price_per_day']);
        $total_price = $diff_days * $price_per_day;

        // 3. Insert rental record
        $insertStmt = $pdo->prepare("INSERT INTO rentals (bike_id, customer_name, customer_email, customer_phone, start_date, end_date, total_price, status) 
                                     VALUES (:bike_id, :customer_name, :customer_email, :customer_phone, :start_date, :end_date, :total_price, 'Pending')");
        
        $insertStmt->execute([
            ':bike_id' => $bike_id,
            ':customer_name' => $customer_name,
            ':customer_email' => $customer_email,
            ':customer_phone' => $customer_phone,
            ':start_date' => $start_date,
            ':end_date' => $end_date,
            ':total_price' => $total_price
        ]);

        // 4. Update bike status to Rented
        $updateStmt = $pdo->prepare("UPDATE bikes SET status = 'Rented' WHERE id = :id");
        $updateStmt->execute([':id' => $bike_id]);

        // Commit transaction
        $pdo->commit();

        $_SESSION['success'] = "Rental booked successfully! Total price: ₱" . number_format($total_price, 2) . " for " . $diff_days . " day(s). Check details in Admin panel.";
    } catch (PDOException $e) {
        // Protection 10: a database error is written to the private log and
        // the visitor only ever sees a plain sentence.
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[BOOK_BIKE] ' . $e->getMessage());
        $_SESSION['error'] = "Booking failed. Please try again.";
    } catch (Exception $e) {
        // Business rules (bike not found, no longer available) are written
        // by us, so they are safe to show.
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['error'] = "Booking failed: " . $e->getMessage();
    }

    header("Location: ../index.php#catalogue");
    exit();
} else {
    header("Location: ../index.php");
    exit();
}
?>
