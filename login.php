<?php
// ============================================
// login.php - Login Backend (PHP + MySQL)
// Handles both Customer and Manager login
// ============================================
session_start();

$conn = new mysqli("localhost", "root", "", "hotel_db");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = $_POST['email']    ?? '';
    $password = $_POST['password'] ?? '';
    $role     = $_POST['role']     ?? 'customer'; // customer or manager

    // Fetch user from DB
    $stmt = $conn->prepare("SELECT user_id, name, email, password, role FROM users WHERE email = ? AND role = ?");
    $stmt->bind_param("ss", $email, $role);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        // Verify password
        if (password_verify($password, $user['password'])) {
            // ✅ Login successful - set session
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['name']    = $user['name'];
            $_SESSION['email']   = $user['email'];
            $_SESSION['role']    = $user['role'];

            // Redirect based on role
            if ($user['role'] === 'manager') {
                header("Location: admin.php");
            } else {
                header("Location: booking.html");
            }
            exit;
        } else {
            $error = "Invalid password. Please try again.";
        }
    } else {
        $error = "No account found with this email and role.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <title>Login - Grand Horizon Hotel</title>
    <link rel="stylesheet" href="style.css"/>
</head>
<body class="login-page">
<div class="login-wrapper">
    <div class="login-left">
        <div class="login-brand">
            <h1>🏨 Grand Horizon</h1>
            <p>Your luxury escape awaits</p>
        </div>
    </div>
    <div class="login-right">
        <div class="login-box">
            <h2>Welcome Back</h2>
            <p class="login-sub">Login to your account</p>

            <?php if (!empty($error)): ?>
            <div class="error-msg"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <div class="tab-group">
                    <button type="button" class="tab-btn active" onclick="setRole('customer', this)">Customer</button>
                    <button type="button" class="tab-btn" onclick="setRole('manager', this)">Manager</button>
                </div>
                <input type="hidden" name="role" id="role-input" value="customer"/>

                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" placeholder="Enter your email" required/>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="Enter your password" required/>
                </div>
                <button type="submit" class="btn-primary full-width">Login</button>
            </form>
        </div>
    </div>
</div>
<script>
function setRole(role, btn) {
    document.getElementById('role-input').value = role;
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
}
</script>
</body>
</html>
