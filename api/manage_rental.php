<?php
session_start();
require_once '../config/db.php';

$action = $_GET['action'] ?? '';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    $_SESSION['error'] = "Invalid rental reservation ID.";
    header("Location: ../admin.php#rentals");
    exit();
}

try {
    // 1. UPDATE STATUS ACTION
    if ($action === 'status') {
        $status = $_GET['status'] ?? '';
        
        $validStatuses = ['Pending', 'Active', 'Completed', 'Cancelled'];
        if (!in_array($status, $validStatuses)) {
            throw new Exception("Invalid rental status value.");
        }

        $pdo->beginTransaction();

        // Get bike_id from this rental
        $stmt = $pdo->prepare("SELECT bike_id, status FROM rentals WHERE id = :id FOR UPDATE");
        $stmt->execute([':id' => $id]);
        $rental = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$rental) {
            throw new Exception("Rental record not found.");
        }

        $bike_id = $rental['bike_id'];

        // Update rental status
        $updateRental = $pdo->prepare("UPDATE rentals SET status = :status WHERE id = :id");
        $updateRental->execute([':status' => $status, ':id' => $id]);

        // Manage corresponding bike status
        if ($status === 'Completed' || $status === 'Cancelled') {
            // Return/Release bike to 'Available'
            $updateBike = $pdo->prepare("UPDATE bikes SET status = 'Available' WHERE id = :bike_id");
            $updateBike->execute([':bike_id' => $bike_id]);
        } elseif ($status === 'Active') {
            // Set bike to 'Rented' if active
            $updateBike = $pdo->prepare("UPDATE bikes SET status = 'Rented' WHERE id = :bike_id");
            $updateBike->execute([':bike_id' => $bike_id]);
        }

        $pdo->commit();
        $_SESSION['success'] = "Rental booking status updated to '$status' successfully.";
    }

    // 2. DELETE RENTAL ACTION
    elseif ($action === 'delete') {
        $pdo->beginTransaction();

        // Get rental details before deleting
        $stmt = $pdo->prepare("SELECT bike_id, status FROM rentals WHERE id = :id FOR UPDATE");
        $stmt->execute([':id' => $id]);
        $rental = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($rental) {
            $bike_id = $rental['bike_id'];
            $rental_status = $rental['status'];

            // Delete rental record
            $deleteStmt = $pdo->prepare("DELETE FROM rentals WHERE id = :id");
            $deleteStmt->execute([':id' => $id]);

            // Revert bike back to Available if booking was active/pending
            if ($rental_status === 'Pending' || $rental_status === 'Active') {
                $updateBike = $pdo->prepare("UPDATE bikes SET status = 'Available' WHERE id = :bike_id");
                $updateBike->execute([':bike_id' => $bike_id]);
            }
        }

        $pdo->commit();
        $_SESSION['success'] = "Rental record deleted/archived successfully.";
    }

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['error'] = "Action failed: " . $e->getMessage();
}

header("Location: ../admin.php#rentals");
exit();
?>
