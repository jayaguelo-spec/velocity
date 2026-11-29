<?php
/**
 * api/manage_bike.php — fleet actions.
 *
 * Section 13.1: the same gate as admin.php, so these endpoints cannot be used
 * to change data without an admin session (typing the URL is refused too).
 *
 * Protection 3: every action is a POST that carries this session's CSRF token,
 * so another site cannot make the admin's browser create, edit or delete.
 */

require_once __DIR__ . '/../php/bootstrap.php';

require_login('../login.php');
require_admin($pdo);

$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($pdo);
    
    // CREATE BIKE ACTION
    if ($action === 'create') {
        $name = trim(filter_input(INPUT_POST, 'name', FILTER_SANITIZE_SPECIAL_CHARS));
        $category = $_POST['category'] ?? 'Mountain';
        $price_per_day = filter_input(INPUT_POST, 'price_per_day', FILTER_VALIDATE_FLOAT);
        $description = trim(filter_input(INPUT_POST, 'description', FILTER_SANITIZE_SPECIAL_CHARS));

        if (empty($name) || !$price_per_day || empty($description)) {
            $_SESSION['error'] = "All fields are required and price must be valid.";
            header("Location: ../admin.php#bikes");
            exit();
        }

        // Auto assign beautiful images based on category
        $image_url = 'images/mountain_bike.jpg';
        if ($category === 'Road') {
            $image_url = 'images/road_bike.jpg';
        } elseif ($category === 'Electric') {
            $image_url = 'images/electric_bike.jpg';
        } elseif ($category === 'Hybrid') {
            $image_url = 'images/hybrid_bike.jpg';
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO bikes (name, category, price_per_day, status, image_url, description) 
                                   VALUES (:name, :category, :price_per_day, 'Available', :image_url, :description)");
            $stmt->execute([
                ':name' => $name,
                ':category' => $category,
                ':price_per_day' => $price_per_day,
                ':image_url' => $image_url,
                ':description' => $description
            ]);
            $_SESSION['success'] = "New bike '$name' added to inventory successfully.";
        } catch (PDOException $e) {
            // Protection 10: the real reason goes to the private log only.
            error_log('[MANAGE_BIKE:create] ' . $e->getMessage());
            $_SESSION['error'] = "Failed to add the bike. Please try again.";
        }

        header("Location: ../admin.php#bikes");
        exit();
    }

    // UPDATE BIKE ACTION
    if ($action === 'update') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $name = trim(filter_input(INPUT_POST, 'name', FILTER_SANITIZE_SPECIAL_CHARS));
        $category = $_POST['category'] ?? 'Mountain';
        $price_per_day = filter_input(INPUT_POST, 'price_per_day', FILTER_VALIDATE_FLOAT);
        $status = $_POST['status'] ?? 'Available';
        $description = trim(filter_input(INPUT_POST, 'description', FILTER_SANITIZE_SPECIAL_CHARS));

        if (!$id || empty($name) || !$price_per_day || empty($description)) {
            $_SESSION['error'] = "Failed to update: all fields are required and must be valid.";
            header("Location: ../admin.php#bikes");
            exit();
        }

        // Map matching category image
        $image_url = 'images/mountain_bike.jpg';
        if ($category === 'Road') {
            $image_url = 'images/road_bike.jpg';
        } elseif ($category === 'Electric') {
            $image_url = 'images/electric_bike.jpg';
        } elseif ($category === 'Hybrid') {
            $image_url = 'images/hybrid_bike.jpg';
        }

        try {
            $stmt = $pdo->prepare("UPDATE bikes SET name = :name, category = :category, price_per_day = :price_per_day, 
                                   status = :status, image_url = :image_url, description = :description WHERE id = :id");
            $stmt->execute([
                ':name' => $name,
                ':category' => $category,
                ':price_per_day' => $price_per_day,
                ':status' => $status,
                ':image_url' => $image_url,
                ':description' => $description,
                ':id' => $id
            ]);
            $_SESSION['success'] = "Bike details updated successfully.";
        } catch (PDOException $e) {
            // Protection 10: the real reason goes to the private log only.
            error_log('[MANAGE_BIKE:update] ' . $e->getMessage());
            $_SESSION['error'] = "Failed to update the bike. Please try again.";
        }

        header("Location: ../admin.php#bikes");
        exit();
    }

    // DELETE BIKE ACTION
    if ($action === 'delete') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

        if (!$id) {
            $_SESSION['error'] = "Invalid bike ID for deletion.";
            header("Location: ../admin.php#bikes");
            exit();
        }

        try {
            // Query to check if bike was rented to revert details if needed, or simply delete it since DB handles cascade
            $stmt = $pdo->prepare("DELETE FROM bikes WHERE id = :id");
            $stmt->execute([':id' => $id]);

            $_SESSION['success'] = "Bike and its rental history deleted successfully.";
        } catch (PDOException $e) {
            // Protection 10: the real reason goes to the private log only.
            error_log('[MANAGE_BIKE:delete] ' . $e->getMessage());
            $_SESSION['error'] = "Failed to delete the bike. Please try again.";
        }

        header("Location: ../admin.php#bikes");
        exit();
    }
}

// If no match, send back
header("Location: ../admin.php");
exit();
?>
