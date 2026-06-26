<?php
require_once __DIR__ . '/../../php_backend/config/database.php';
require_once __DIR__ . '/../../php_backend/includes/auth.php';

start_secure_session();

if (isset($_GET['logout'])) {
    session_destroy();
	header('Location: /strawberrysense/frontend/pages/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    $conn = get_db_connection();

    $stmt = $conn->prepare("SELECT user_id, full_name, password_hash FROM users WHERE email = ?");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $conn->close();

    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['farm_id'] = 1; // demo system: single active farm
        header('Location: /strawberrysense/frontend/pages/dashboard.php');
		exit;
    } else {
        $error = 'Invalid email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - Smart StrawberrySense</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/strawberrysense/frontend/css/style.css" rel="stylesheet">
</head>
<body>
<div class="container">
    <div class="card login-card p-4">
        <div class="text-center mb-4">
            <div style="font-size:2.5rem;">🍓</div>
            <h4 class="fw-bold" style="color:var(--strawberry-red)">Smart StrawberrySense</h4>
            <p class="text-muted small">AI-Based Decision Support for Irrigation &amp; Fertigation</p>
        </div>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" required value="admin@strawberrysense.local">
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required value="admin123">
            </div>
            <button type="submit" class="btn btn-primary w-100">Log In</button>
        </form>
        <p class="text-center text-muted small mt-3">Demo credentials are pre-filled for thesis presentation.</p>
    </div>
</div>
</body>
</html>
