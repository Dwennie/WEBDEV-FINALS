<?php
// process_vehicle.php
session_start();

$host = 'localhost';
$dbname = 'car_rental_db';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    $action = $_POST['action'];

    // --- ACTION: ADD NEW VEHICLE ---
    if ($action === 'add') {
        $name = htmlspecialchars(trim($_POST['vehicle_name']));
        $plate = htmlspecialchars(trim($_POST['plate_number']));
        $daily_rate = (float) $_POST['daily_rate'];
        $status = 'Available';

        try {
            $stmt = $pdo->prepare("INSERT INTO vehicles (name, plate, daily_rate, status) VALUES (:name, :plate, :rate, :status)");
            $stmt->execute([':name' => $name, ':plate' => $plate, ':rate' => $daily_rate, ':status' => $status]);
            $_SESSION['success_msg'] = "Vehicle added successfully!";
        } catch (PDOException $e) {
            $_SESSION['error_msg'] = "Error adding vehicle: " . $e->getMessage();
        }
        header("Location: dashboard.php");
        exit;
    }

    // --- ACTION: UPDATE VEHICLE STATUS, RATE, AND RENTALS ---
    elseif ($action === 'update_status') {
        $vehicle_id = (int) $_POST['vehicle_id'];
        $status = $_POST['status'];
        $daily_rate = (float) $_POST['daily_rate']; 

        try {
            $stmt = $pdo->prepare("UPDATE vehicles SET status = :status, daily_rate = :daily_rate WHERE id = :id");
            $stmt->execute([':status' => $status, ':daily_rate' => $daily_rate, ':id' => $vehicle_id]);

            if ($status === 'Rented') {
                $customer_name = htmlspecialchars(trim($_POST['customer_name']));
                $mobile_number = htmlspecialchars(trim($_POST['mobile_number']));
                $start_date = $_POST['start_date'];
                $return_date = $_POST['return_date'];
                $booking_status = 'Active';

                $start = new DateTime($start_date);
                $return = new DateTime($return_date);
                $days = $start->diff($return)->days;
                if ($days == 0) $days = 1; 

                $total_price = $days * $daily_rate;

                // NEW: Check if this car ALREADY has an active booking
                $stmtCheck = $pdo->prepare("SELECT id FROM bookings WHERE vehicle_id = :vid AND status = 'Active'");
                $stmtCheck->execute([':vid' => $vehicle_id]);
                $active_id = $stmtCheck->fetchColumn();

                if ($active_id) {
                    // UPDATE the existing booking (Dates changed, returned early, etc.)
                    $stmtUpdate = $pdo->prepare("
                        UPDATE bookings 
                        SET customer = :customer, mobile = :mobile, start_date = :start_date, return_date = :return_date, total_price = :total_price
                        WHERE id = :id
                    ");
                    $stmtUpdate->execute([':customer' => $customer_name, ':mobile' => $mobile_number, ':start_date' => $start_date, ':return_date' => $return_date, ':total_price' => $total_price, ':id' => $active_id]);
                } else {
                    // INSERT new booking
                    $stmtBooking = $pdo->prepare("
                        INSERT INTO bookings (vehicle_id, customer, mobile, start_date, return_date, total_price, status) 
                        VALUES (:vid, :customer, :mobile, :start_date, :return_date, :total_price, :booking_status)
                    ");
                    $stmtBooking->execute([':vid' => $vehicle_id, ':customer' => $customer_name, ':mobile' => $mobile_number, ':start_date' => $start_date, ':return_date' => $return_date, ':total_price' => $total_price, ':booking_status' => $booking_status]);
                }
            } 
            else {
                $stmtClose = $pdo->prepare("UPDATE bookings SET status = 'Completed' WHERE vehicle_id = :vid AND status = 'Active'");
                $stmtClose->execute([':vid' => $vehicle_id]);
            }
            $_SESSION['success_msg'] = "Vehicle updated successfully!";
        } catch (PDOException $e) {
            $_SESSION['error_msg'] = "Error updating vehicle: " . $e->getMessage();
        }
        header("Location: dashboard.php");
        exit;
    }

    // --- ACTION: MANUAL RETURN / COMPLETE BOOKING (NEW) ---
    elseif ($action === 'complete_booking') {
        $booking_id = (int) $_POST['booking_id'];
        $vehicle_id = (int) $_POST['vehicle_id'];

        try {
            // Get original start date and daily rate
            $stmtStart = $pdo->prepare("SELECT start_date FROM bookings WHERE id = :id");
            $stmtStart->execute([':id' => $booking_id]);
            $start_date = $stmtStart->fetchColumn();

            $stmtRate = $pdo->prepare("SELECT daily_rate FROM vehicles WHERE id = :vid");
            $stmtRate->execute([':vid' => $vehicle_id]);
            $daily_rate = $stmtRate->fetchColumn();

            // Calculate exact days based on TODAY
            $start = new DateTime($start_date);
            $today = new DateTime(date('Y-m-d'));
            $days = abs($start->diff($today)->days);
            if ($days == 0) $days = 1; // Minimum 1 day

            $total_price = $days * $daily_rate;
            $today_str = $today->format('Y-m-d');

            // Update booking to completed with new price and date
            $stmtComplete = $pdo->prepare("
                UPDATE bookings 
                SET return_date = :today, total_price = :price, status = 'Completed' 
                WHERE id = :id
            ");
            $stmtComplete->execute([':today' => $today_str, ':price' => $total_price, ':id' => $booking_id]);

            // Set vehicle back to available
            $stmtFree = $pdo->prepare("UPDATE vehicles SET status = 'Available' WHERE id = :vid");
            $stmtFree->execute([':vid' => $vehicle_id]);

            $_SESSION['success_msg'] = "Vehicle returned successfully! Final price recalculated for today.";
        } catch (PDOException $e) {
            $_SESSION['error_msg'] = "Error returning vehicle: " . $e->getMessage();
        }
        header("Location: dashboard.php");
        exit;
    }

    // --- ACTION: GET RENTER ---
    elseif ($action === 'get_renter') {
        $vehicle_id = (int) $_POST['vehicle_id'];
        try {
            $stmt = $pdo->prepare("SELECT customer, mobile, start_date, return_date FROM bookings WHERE vehicle_id = :vid AND status = 'Active' ORDER BY id DESC LIMIT 1");
            $stmt->execute([':vid' => $vehicle_id]);
            $renter = $stmt->fetch(PDO::FETCH_ASSOC);

            header('Content-Type: application/json');
            echo json_encode(['found' => (bool)$renter, 'data' => $renter]);
        } catch (PDOException $e) {
            header('Content-Type: application/json');
            echo json_encode(['found' => false, 'error' => $e->getMessage()]);
        }
        exit;
    }
} else {
    header("Location: dashboard.php");
    exit;
}
?>