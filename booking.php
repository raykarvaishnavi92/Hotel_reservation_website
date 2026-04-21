<?php
// ============================================
// booking.php - Backend for Hotel Booking
// Connects HTML form → PHP → MySQL
// ============================================

// STEP 1: Connect to Database
$conn = new mysqli("localhost", "root", "", "hotel_db");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// STEP 2: Get form data (sent from booking.html via POST)
$name     = $_POST['name']      ?? '';
$email    = $_POST['email']     ?? '';
$phone    = $_POST['phone']     ?? '';
$roomType = $_POST['room_type'] ?? '';
$checkIn  = $_POST['check_in']  ?? '';
$checkOut = $_POST['check_out'] ?? '';

// STEP 3: Validate input
if (empty($name) || empty($email) || empty($roomType) || empty($checkIn) || empty($checkOut)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required.']);
    exit;
}

// STEP 4: Find an available room of the requested type
$stmt = $conn->prepare("SELECT room_id, price FROM rooms WHERE room_type = ? AND status = 'Available' LIMIT 1");
$stmt->bind_param("s", $roomType);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Sorry! No rooms available for selected type.']);
    exit;
}

$room = $result->fetch_assoc();
$roomId = $room['room_id'];
$pricePerNight = $room['price'];

// STEP 5: Calculate total amount
$nights = (strtotime($checkOut) - strtotime($checkIn)) / (60 * 60 * 24);
if ($nights <= 0) {
    echo json_encode(['success' => false, 'message' => 'Check-out must be after check-in date.']);
    exit;
}
$totalAmount = $nights * $pricePerNight;

// STEP 6: Check if customer already exists, if not create one
$stmt2 = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
$stmt2->bind_param("s", $email);
$stmt2->execute();
$userResult = $stmt2->get_result();

if ($userResult->num_rows === 0) {
    // Insert new user
    $tempPassword = password_hash("temp123", PASSWORD_DEFAULT);
    $stmt3 = $conn->prepare("INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, 'customer')");
    $stmt3->bind_param("ssss", $name, $email, $phone, $tempPassword);
    $stmt3->execute();
    $userId = $conn->insert_id;

    // Insert into customers table
    $stmt4 = $conn->prepare("INSERT INTO customers (user_id) VALUES (?)");
    $stmt4->bind_param("i", $userId);
    $stmt4->execute();
    $customerId = $conn->insert_id;
} else {
    $user = $userResult->fetch_assoc();
    $userId = $user['user_id'];
    $stmt5 = $conn->prepare("SELECT customer_id FROM customers WHERE user_id = ?");
    $stmt5->bind_param("i", $userId);
    $stmt5->execute();
    $custResult = $stmt5->get_result()->fetch_assoc();
    $customerId = $custResult['customer_id'];
}

// STEP 7: Insert booking record
$stmt6 = $conn->prepare("INSERT INTO bookings (customer_id, room_id, check_in, check_out, total_amount, status) VALUES (?, ?, ?, ?, ?, 'Confirmed')");
$stmt6->bind_param("iissd", $customerId, $roomId, $checkIn, $checkOut, $totalAmount);
$stmt6->execute();
$bookingId = $conn->insert_id;

// STEP 8: Mark room as Booked
$stmt7 = $conn->prepare("UPDATE rooms SET status = 'Booked' WHERE room_id = ?");
$stmt7->bind_param("i", $roomId);
$stmt7->execute();

// STEP 9: Return success response
echo json_encode([
    'success'    => true,
    'message'    => "Booking confirmed! Booking ID: $bookingId",
    'booking_id' => $bookingId,
    'total'      => $totalAmount,
    'nights'     => $nights
]);

$conn->close();
?>
