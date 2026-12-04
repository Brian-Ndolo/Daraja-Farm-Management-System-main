<?php
session_start();

// Database connection
$conn = new mysqli("localhost", "root", "", "fms");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$error = '';

// Handle login form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login_submit'])) {
    $username = trim($_POST['username1']);
    $password = $_POST['password2'];

    if (empty($username) || empty($password)) {
        $error = "Please provide both username and password.";
    } else {
        $stmt = $conn->prepare("SELECT username, password FROM admintb WHERE username = ? LIMIT 1");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $row = $result->fetch_assoc()) {
            $stmt->close();
            // Check password with backward compatibility for plaintext passwords
            if (password_verify($password, $row['password']) || $password === $row['password']) {
                // Set session variables
                $_SESSION['username'] = $username;
                $_SESSION['is_admin'] = 1;
                header("Location: admin-panel1.php");
                exit();
            } else {
                $error = "Invalid username or password.";
            }
        } else {
            if ($stmt) {
                $stmt->close();
            }
            $error = "Invalid username or password.";
        }
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - ADMT Farm Management</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/css/bootstrap.min.css">
    <style>
        body {
            font-family: 'Nunito', sans-serif;
            background: linear-gradient(135deg, #2c8c3c 0%, #1b5e20 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-container {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            padding: 40px;
            max-width: 400px;
            width: 100%;
        }
        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .login-header h2 {
            color: #2c8c3c;
            font-weight: 700;
            margin-bottom: 10px;
        }
        .form-group label {
            font-weight: 600;
            color: #333;
        }
        .form-control {
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 12px;
            font-size: 14px;
        }
        .form-control:focus {
            border-color: #2c8c3c;
            box-shadow: 0 0 0 0.25rem rgba(44, 140, 60, 0.25);
        }
        .btn-login {
            background: #2c8c3c;
            border: none;
            color: #fff;
            padding: 12px;
            border-radius: 5px;
            font-weight: 600;
            width: 100%;
            font-size: 16px;
            cursor: pointer;
            transition: background 0.3s;
        }
        .btn-login:hover {
            background: #1b5e20;
        }
        .back-to-index {
            text-align: center;
            margin-top: 20px;
        }
        .back-to-index a {
            color: #2c8c3c;
            text-decoration: none;
            font-weight: 500;
        }
        .back-to-index a:hover {
            text-decoration: underline;
        }
        .error-message {
            background: #ffebee;
            border: 1px solid #ef9a9a;
            color: #c62828;
            padding: 10px 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h2>Admin Login</h2>
            <p>Please enter your credentials to access the admin panel</p>
        </div>

        <?php if ($error): ?>
            <div class="error-message">
                <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"], ENT_QUOTES, 'UTF-8'); ?>">
            <div class="form-group">
                <label for="username1">Username</label>
                <input type="text" class="form-control" id="username1" name="username1" placeholder="Enter your username" required>
            </div>

            <div class="form-group">
                <label for="password2">Password</label>
                <input type="password" class="form-control" id="password2" name="password2" placeholder="Enter your password" required>
            </div>

            <button type="submit" name="login_submit" class="btn-login">Login</button>
        </form>

        <div class="back-to-index">
            <a href="index.php">← Back to Home</a>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
</body>
</html>