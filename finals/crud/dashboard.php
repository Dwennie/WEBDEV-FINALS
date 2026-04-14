<?php
// dashboard.php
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

// Fetch all vehicles
$stmtVehicles = $pdo->query("SELECT * FROM vehicles ORDER BY id DESC");
$vehicles = $stmtVehicles->fetchAll(PDO::FETCH_ASSOC);

include 'stats.php';
include 'bookings.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100">

<div class="flex min-h-screen relative">

    <aside class="w-64 bg-slate-900 text-white p-6">
        <h1 class="text-2xl font-bold mb-8">🚗 Car Rental</h1>
        <nav class="space-y-3">
            <a href="#" class="block text-blue-400">Dashboard</a>
            <a href="#" class="block hover:text-blue-400">Vehicles</a>
            <a href="#" class="block hover:text-blue-400">Customers</a>
            <a href="#" class="block hover:text-blue-400">Bookings</a>
            <a href="#" class="block hover:text-blue-400">Payments</a>
            <a href="#" class="block hover:text-blue-400">Reports</a>
        </nav>
    </aside>

    <main class="flex-1 p-8">

        <?php if (isset($_SESSION['success_msg'])): ?>
            <div class="mb-4 p-4 bg-green-100 text-green-700 border border-green-400 rounded">
                <?php echo $_SESSION['success_msg']; unset($_SESSION['success_msg']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_msg'])): ?>
            <div class="mb-4 p-4 bg-red-100 text-red-700 border border-red-400 rounded">
                <?php echo $_SESSION['error_msg']; unset($_SESSION['error_msg']); ?>
            </div>
        <?php endif; ?>

        <div class="flex justify-between items-center mb-8">
            <div>
                <h2 class="text-3xl font-bold">Dashboard</h2>
                <p class="text-gray-500">Welcome Admin</p>
            </div>
            <button onclick="openModal('addVehicleModal')" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-semibold shadow transition">
                + Add Vehicle
            </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="bg-blue-500 text-white p-6 rounded-2xl shadow">
                <p>Total Cars</p>
                <h2 class="text-3xl font-bold"><?php echo $totalCars ?? count($vehicles); ?></h2>
            </div>
            <div class="bg-green-500 text-white p-6 rounded-2xl shadow">
                <p>Available</p>
                <h2 class="text-3xl font-bold"><?php echo $availableCars ?? count(array_filter($vehicles, fn($v) => $v['status'] == 'Available')); ?></h2>
            </div>
            <div class="bg-yellow-500 text-white p-6 rounded-2xl shadow">
                <p>Rented</p>
                <h2 class="text-3xl font-bold"><?php echo $rentedCars ?? count(array_filter($vehicles, fn($v) => $v['status'] == 'Rented')); ?></h2>
            </div>
            <div class="bg-red-500 text-white p-6 rounded-2xl shadow">
                <p>Total Revenue</p>
                <h2 class="text-3xl font-bold">₱<?php echo number_format($revenue ?? 0, 2); ?></h2>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow mt-8 p-6">
            <h3 class="text-xl font-bold mb-4">Vehicles Inventory</h3>
            <table class="w-full">
                <thead>
                    <tr class="bg-gray-100 text-left">
                        <th class="p-3">ID</th>
                        <th class="p-3">Vehicle</th>
                        <th class="p-3">Plate No.</th>
                        <th class="p-3">Daily Rate</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if(!empty($vehicles)): foreach($vehicles as $car): ?>
                    <tr class="border-b hover:bg-gray-50">
                        <td class="p-3 text-gray-500">#<?php echo $car['id']; ?></td>
                        <td class="p-3 font-semibold text-gray-800"><?php echo htmlspecialchars($car['name']); ?></td>
                        <td class="p-3"><?php echo htmlspecialchars($car['plate']); ?></td>
                        <td class="p-3 font-mono">₱<?php echo number_format($car['daily_rate'] ?? 0, 2); ?></td>
                        <td class="p-3">
                            <span class="px-2 py-1 rounded text-xs uppercase font-bold
                                <?php 
                                    if($car['status'] == 'Available') echo 'bg-green-100 text-green-700'; 
                                    elseif($car['status'] == 'Rented') echo 'bg-yellow-100 text-yellow-700';
                                    else echo 'bg-gray-200 text-gray-700';
                                ?>">
                                <?php echo $car['status']; ?>
                            </span>
                        </td>
                        <td class="p-3">
                            <button onclick="openEditModal('<?php echo $car['id']; ?>', '<?php echo addslashes($car['name']); ?>', '<?php echo $car['status']; ?>', '<?php echo $car['daily_rate'] ?? 0; ?>')" class="text-blue-600 hover:underline font-medium">
                                Manage
                            </button>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="6" class="p-3 text-center text-gray-500">No vehicles found in database.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="bg-white rounded-2xl shadow mt-8 p-6">
            <h3 class="text-xl font-bold mb-4">Recent Bookings</h3>
            <table class="w-full">
                <thead>
                    <tr class="bg-gray-100 text-left">
                        <th class="p-3">Booking ID</th>
                        <th class="p-3">Customer</th>
                        <th class="p-3">Vehicle</th>
                        <th class="p-3">Dates</th>
                        <th class="p-3">Total Price</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if(!empty($bookings)): foreach($bookings as $row): ?>
                    <tr class="border-b hover:bg-gray-50">
                        <td class="p-3 text-gray-500">#<?php echo $row['id']; ?></td>
                        <td class="p-3">
                            <div class="font-semibold text-gray-800"><?php echo htmlspecialchars($row['customer']); ?></div>
                            <div class="text-xs text-gray-500"><?php echo htmlspecialchars($row['mobile']); ?></div>
                        </td>
                        <td class="p-3"><?php echo htmlspecialchars($row['vehicle_name'] ?? ''); ?></td>
                        <td class="p-3 text-sm text-gray-600">
                            <?php echo date('M d', strtotime($row['start_date'])) . ' - ' . date('M d, Y', strtotime($row['return_date'])); ?>
                        </td>
                        <td class="p-3 font-mono font-bold text-gray-800">
                            ₱<?php echo number_format($row['total_price'] ?? 0, 2); ?>
                        </td>
                        <td class="p-3">
                            <span class="px-2 py-1 rounded text-xs uppercase font-bold 
                                <?php 
                                    if($row['status'] == 'Active') echo 'bg-blue-100 text-blue-700'; 
                                    elseif($row['status'] == 'Completed') echo 'bg-green-100 text-green-700';
                                    else echo 'bg-gray-100 text-gray-700'; 
                                ?>">
                                <?php echo $row['status']; ?>
                            </span>
                        </td>
                        <td class="p-3">
                            <?php if($row['status'] == 'Active'): ?>
                                <form action="process_vehicle.php" method="POST" class="m-0">
                                    <input type="hidden" name="action" value="complete_booking">
                                    <input type="hidden" name="booking_id" value="<?php echo $row['id']; ?>">
                                    <input type="hidden" name="vehicle_id" value="<?php echo $row['vehicle_id']; ?>">
                                    <button type="submit" onclick="return confirm('Mark this vehicle as returned today? The final price will be automatically recalculated based on today\'s date.');" class="bg-indigo-600 hover:bg-indigo-700 text-white px-3 py-1 rounded text-xs font-bold transition shadow">
                                        Return Now
                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="text-gray-400 text-sm">--</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="7" class="p-3 text-center text-gray-500">No recent bookings found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

    </main>
</div>

<div id="addVehicleModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50">
    <div class="bg-white rounded-2xl shadow-lg w-full max-w-md p-6">
        <h3 class="text-2xl font-bold mb-4">Add New Vehicle</h3>
        
        <form action="process_vehicle.php" method="POST">
            <input type="hidden" name="action" value="add">
            
            <div class="mb-4">
                <label class="block text-gray-700 mb-2">Vehicle Name / Model</label>
                <input type="text" name="vehicle_name" required class="w-full border border-gray-300 p-2 rounded focus:outline-none focus:border-blue-500" placeholder="e.g. Toyota Innova">
            </div>
            
            <div class="grid grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block text-gray-700 mb-2">Plate Number</label>
                    <input type="text" name="plate_number" required class="w-full border border-gray-300 p-2 rounded focus:outline-none focus:border-blue-500" placeholder="e.g. ABC-1234">
                </div>
                <div>
                    <label class="block text-gray-700 mb-2">Daily Rate (₱)</label>
                    <input type="number" step="0.01" name="daily_rate" required class="w-full border border-gray-300 p-2 rounded focus:outline-none focus:border-blue-500" placeholder="1500.00">
                </div>
            </div>

            <div class="flex justify-end space-x-3 mt-6">
                <button type="button" onclick="closeModal('addVehicleModal')" class="px-4 py-2 bg-gray-200 text-gray-800 rounded hover:bg-gray-300 transition">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">Save</button>
            </div>
        </form>
    </div>
</div>

<div id="editVehicleModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow-lg w-full max-w-md p-6 m-4">
        <h3 class="text-2xl font-bold mb-4" id="editModalTitle">Manage Vehicle</h3>
        
        <form action="process_vehicle.php" method="POST">
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="vehicle_id" id="editVehicleId">
            
            <div class="mb-4">
                <label class="block text-gray-700 mb-2">Vehicle</label>
                <input type="text" id="editVehicleName" readonly class="w-full border border-gray-200 bg-gray-50 p-2 rounded text-gray-600 font-medium">
            </div>

            <div class="grid grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block text-gray-700 mb-2">Update Status</label>
                    <select name="status" id="editVehicleStatus" onchange="toggleRentalFields()" class="w-full border border-gray-300 p-2 rounded focus:outline-none focus:border-blue-500">
                        <option value="Available">Available</option>
                        <option value="Rented">Rented</option>
                        <option value="Maintenance">Maintenance</option>
                    </select>
                </div>
                <div>
                    <label class="block text-gray-700 mb-2">Daily Rate (₱)</label>
                    <input type="number" step="0.01" id="editVehicleRate" name="daily_rate" onkeyup="calculatePrice()" onchange="calculatePrice()" required class="w-full border border-gray-300 p-2 rounded focus:outline-none focus:border-blue-500 font-mono">
                </div>
            </div>

            <div id="rentalFields" class="hidden space-y-4 pt-4 border-t border-gray-200">
                <h4 class="font-bold text-gray-800">Rental Details</h4>
                
                <div>
                    <label class="block text-gray-700 mb-2 text-sm">Customer Name</label>
                    <input type="text" id="rentCustomer" name="customer_name" class="w-full border border-gray-300 p-2 rounded focus:outline-none focus:border-blue-500">
                </div>
                
                <div>
                    <label class="block text-gray-700 mb-2 text-sm">Mobile Number</label>
                    <input type="text" id="rentMobile" name="mobile_number" class="w-full border border-gray-300 p-2 rounded focus:outline-none focus:border-blue-500">
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-gray-700 mb-2 text-sm">Start Date</label>
                        <input type="date" id="rentStart" name="start_date" onchange="calculatePrice()" class="w-full border border-gray-300 p-2 rounded focus:outline-none focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-gray-700 mb-2 text-sm">Return Date</label>
                        <input type="date" id="rentReturn" name="return_date" onchange="calculatePrice()" class="w-full border border-gray-300 p-2 rounded focus:outline-none focus:border-blue-500">
                    </div>
                </div>

                <div class="bg-gray-50 p-3 rounded border border-gray-200 flex justify-between items-center mt-2">
                    <span class="text-sm text-gray-600">Estimated Total:</span>
                    <span class="text-xl font-bold text-green-600" id="calculatedTotal">₱0.00</span>
                </div>
            </div>

            <div class="flex justify-end space-x-3 mt-6 pt-4 border-t border-gray-100">
                <button type="button" onclick="closeModal('editVehicleModal')" class="px-4 py-2 bg-gray-200 text-gray-800 rounded hover:bg-gray-300 transition">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700 transition font-semibold">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openModal(modalId) {
        document.getElementById(modalId).classList.remove('hidden');
    }

    function closeModal(modalId) {
        document.getElementById(modalId).classList.add('hidden');
    }

    function toggleRentalFields() {
        const status = document.getElementById('editVehicleStatus').value;
        const rentalFields = document.getElementById('rentalFields');
        
        if (status === 'Rented') {
            rentalFields.classList.remove('hidden');
            calculatePrice();
        } else {
            rentalFields.classList.add('hidden');
        }
    }

    function calculatePrice() {
        const start = document.getElementById('rentStart').value;
        const end = document.getElementById('rentReturn').value;
        const rate = parseFloat(document.getElementById('editVehicleRate').value) || 0;
        
        if (start && end) {
            const startDate = new Date(start);
            const endDate = new Date(end);
            
            const diffTime = endDate - startDate;
            let days = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
            
            if (days < 1) days = 1; 

            const total = days * rate;
            document.getElementById('calculatedTotal').innerText = '₱' + total.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
        } else {
            document.getElementById('calculatedTotal').innerText = '₱0.00';
        }
    }

    function openEditModal(id, name, currentStatus, rate) {
        document.getElementById('editVehicleId').value = id;
        document.getElementById('editVehicleName').value = name;
        document.getElementById('editVehicleStatus').value = currentStatus;
        
        document.getElementById('editVehicleRate').value = rate;
        
        document.getElementById('rentCustomer').value = '';
        document.getElementById('rentMobile').value = '';
        document.getElementById('rentStart').value = '';
        document.getElementById('rentReturn').value = '';
        document.getElementById('calculatedTotal').innerText = '₱0.00';

        if (currentStatus === 'Rented') {
            fetch('process_vehicle.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    'action': 'get_renter',
                    'vehicle_id': id
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.found) {
                    document.getElementById('rentCustomer').value = data.data.customer;
                    document.getElementById('rentMobile').value = data.data.mobile;
                    document.getElementById('rentStart').value = data.data.start_date;
                    document.getElementById('rentReturn').value = data.data.return_date;
                    calculatePrice();
                }
            })
            .catch(error => console.error('Error fetching renter data:', error));
        }

        toggleRentalFields();
        openModal('editVehicleModal');
    }
</script>

</body>
</html>