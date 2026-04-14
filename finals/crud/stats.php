<?php
// stats.php

if (!isset($pdo)) {
    $host = 'localhost';
    $dbname = 'car_rental_db';
    $user = 'root';
    $pass = '';
    
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$dbname", $user, $pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    } catch (PDOException $e) {
        die("Database connection failed in stats.php: " . $e->getMessage());
    }
}

// Fetch Total Cars
$stmtTotal = $pdo->query("SELECT COUNT(*) FROM vehicles");
$totalCars = $stmtTotal->fetchColumn();

// Fetch Available Cars
$stmtAvailable = $pdo->query("SELECT COUNT(*) FROM vehicles WHERE status = 'Available'");
$availableCars = $stmtAvailable->fetchColumn();

// Fetch Rented Cars
$stmtRented = $pdo->query("SELECT COUNT(*) FROM vehicles WHERE status = 'Rented'");
$rentedCars = $stmtRented->fetchColumn();

// Fetch Actual Revenue (Sums up the total_price of all active and completed bookings)
$stmtRevenue = $pdo->query("SELECT SUM(total_price) FROM bookings WHERE status IN ('Active', 'Completed')");
$revenue = $stmtRevenue->fetchColumn();

// If there are no bookings yet, the sum will be null, so we default it to 0
$revenue = $revenue ? $revenue : 0; 
?>