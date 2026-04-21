<?php
// ============================================
// admin.php - Manager Dashboard Backend
// ONLY managers can access this page
// ============================================
session_start();

// STEP 1: Check if logged in AND is manager
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header("Location: login.php");
    exit;
}

// STEP 2: Connect to DB
$conn = new mysqli("localhost", "root", "", "hotel_db");

// STEP 3: Handle POST actions (cancel/delete booking)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action    = $_POST['action']     ?? '';
    $bookingId = intval($_POST['booking_id'] ?? 0);

    if ($action === 'cancel') {
        $stmt = $conn->prepare("UPDATE bookings SET status='Cancelled' WHERE booking_id=?");
        $stmt->bind_param("i", $bookingId);
        $stmt->execute();
    }

    if ($action === 'delete') {
        $stmt = $conn->prepare("DELETE FROM bookings WHERE booking_id=?");
        $stmt->bind_param("i", $bookingId);
        $stmt->execute();
    }

    if ($action === 'update_room') {
        $roomId = intval($_POST['room_id'] ?? 0);
        $status = $_POST['status'] ?? 'Available';
        $stmt = $conn->prepare("UPDATE rooms SET status=? WHERE room_id=?");
        $stmt->bind_param("si", $status, $roomId);
        $stmt->execute();
    }
}

// STEP 4: Fetch all bookings
$bookings = $conn->query("
    SELECT b.booking_id, u.name, u.email, u.phone,
           r.room_type, r.room_number, b.check_in, b.check_out,
           b.total_amount, b.status, b.booked_on
    FROM bookings b
    JOIN customers c ON b.customer_id = c.customer_id
    JOIN users u     ON c.user_id = u.user_id
    JOIN rooms r     ON b.room_id = r.room_id
    ORDER BY b.booked_on DESC
");

// STEP 5: Fetch stats
$totalBookings = $conn->query("SELECT COUNT(*) AS cnt FROM bookings")->fetch_assoc()['cnt'];
$confirmed     = $conn->query("SELECT COUNT(*) AS cnt FROM bookings WHERE status='Confirmed'")->fetch_assoc()['cnt'];
$cancelled     = $conn->query("SELECT COUNT(*) AS cnt FROM bookings WHERE status='Cancelled'")->fetch_assoc()['cnt'];
$revenue       = $conn->query("SELECT SUM(total_amount) AS total FROM bookings WHERE status='Confirmed'")->fetch_assoc()['total'] ?? 0;

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <title>Manager Dashboard</title>
    <link rel="stylesheet" href="style.css"/>
</head>
<body class="admin-page">
<nav class="navbar dark-nav">
    <div class="logo">🏨 Grand Horizon — Manager Panel</div>
    <div class="nav-links">
        <span class="user-badge manager-badge">🔑 <?= htmlspecialchars($_SESSION['name']) ?></span>
        <a href="logout.php" class="btn-nav danger">Logout</a>
    </div>
</nav>

<div class="admin-wrapper">
    <aside class="sidebar">
        <ul>
            <li class="active">📊 Dashboard</li>
        </ul>
    </aside>

    <main class="admin-main">
        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📋</div>
                <div class="stat-info"><h3><?= $totalBookings ?></h3><p>Total Bookings</p></div>
            </div>
            <div class="stat-card green">
                <div class="stat-icon">✅</div>
                <div class="stat-info"><h3><?= $confirmed ?></h3><p>Confirmed</p></div>
            </div>
            <div class="stat-card red">
                <div class="stat-icon">❌</div>
                <div class="stat-info"><h3><?= $cancelled ?></h3><p>Cancelled</p></div>
            </div>
            <div class="stat-card gold">
                <div class="stat-icon">💰</div>
                <div class="stat-info"><h3>₹<?= number_format($revenue) ?></h3><p>Revenue</p></div>
            </div>
        </div>

        <!-- Bookings Table -->
        <h1 style="margin-top:32px;">All Bookings</h1>
        <div class="table-wrapper" style="margin-top:16px;">
            <table class="admin-table">
                <thead>
                    <tr><th>#</th><th>Customer</th><th>Email</th><th>Room</th><th>Check-in</th><th>Check-out</th><th>Amount</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php while ($row = $bookings->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['booking_id'] ?></td>
                    <td><?= htmlspecialchars($row['name']) ?></td>
                    <td><?= htmlspecialchars($row['email']) ?></td>
                    <td><?= $row['room_type'] ?> (<?= $row['room_number'] ?>)</td>
                    <td><?= $row['check_in'] ?></td>
                    <td><?= $row['check_out'] ?></td>
                    <td>₹<?= number_format($row['total_amount']) ?></td>
                    <td><span class="status-badge <?= $row['status']==='Confirmed' ? 'green' : 'red' ?>"><?= $row['status'] ?></span></td>
                    <td>
                        <?php if ($row['status'] === 'Confirmed'): ?>
                        <form method="POST" style="display:inline">
                            <input type="hidden" name="action" value="cancel"/>
                            <input type="hidden" name="booking_id" value="<?= $row['booking_id'] ?>"/>
                            <button type="submit" class="btn-table cancel">Cancel</button>
                        </form>
                        <?php endif; ?>
                        <form method="POST" style="display:inline" onsubmit="return confirm('Delete this booking?')">
                            <input type="hidden" name="action" value="delete"/>
                            <input type="hidden" name="booking_id" value="<?= $row['booking_id'] ?>"/>
                            <button type="submit" class="btn-table delete">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>
</body>
</html>
