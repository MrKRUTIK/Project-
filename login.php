<?php
session_start();
include 'db.php';

// Reset admin password
$adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
$stmt = $pdo->prepare("UPDATE users SET password = :password WHERE username = 'admin'");
$stmt->execute(['password' => $adminPassword]);


// Create admin user with correct password hash if not exists
$stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE username = 'admin'");
$adminExists = $stmt->fetch()['count'];

if ($adminExists == 0) {
    // Create admin user with properly hashed password
    $adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (username, password, email, phone, game_id, role) VALUES ('admin', :password, 'admin@bgmitournament.com', '1234567890', 'ADMIN001', 'admin')");
    $stmt->execute(['password' => $adminPassword]);
    
    // Create test user as well
    $userPassword = password_hash('user123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (username, password, email, phone, game_id, role) VALUES ('testuser', :password, 'user@example.com', '9876543211', 'Player123', 'user')");
    $stmt->execute(['password' => $userPassword]);
}

if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'admin') {
        header("Location: dashboard.php");
    } else {
        header("Location: index.php");
    }
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username");
    $stmt->execute(['username' => $username]);
    $user = $stmt->fetch();

    if ($user) {
        // Debug output - remove in production
        // echo "Stored hash: " . $user['password'] . "<br>";
        // echo "Input password: " . $password . "<br>";
        // echo "Verification result: " . (password_verify($password, $user['password']) ? "true" : "false");
        
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            
            if ($user['role'] == 'admin') {
                header("Location: dashboard.php");
            } else {
                header("Location: index.php");
            }
            exit();
        } else {
            $error = "Invalid username or password!";
        }
    } else {
        $error = "Invalid username or password!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - BGMI Tournament</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #0a0a1a;
            color: #ffffff;
        }
        
        .hero-bg {
            position: relative;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            min-height: 100vh;
            overflow: hidden;
        }
        
        .bgmi-card {
            background: rgba(26, 26, 46, 0.9);
            border: 1px solid #4e54c8;
            border-radius: 15px;
            backdrop-filter: blur(10px);
        }
        
        .gradient-text {
            background: linear-gradient(45deg, #4e54c8, #8f94fb);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .btn-primary {
            background: linear-gradient(45deg, #4e54c8, #8f94fb);
            border: none;
            padding: 12px 30px;
            border-radius: 25px;
            color: white;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(78, 84, 200, 0.4);
        }
    </style>
</head>
<body>
    <section class="hero-bg pt-32 pb-20 flex items-center justify-center">
        <div class="bgmi-card p-8 w-full max-w-md">
            <h1 class="text-3xl font-bold text-center mb-6 gradient-text">LOGIN</h1>
            
            <?php if (isset($_SESSION['success'])): ?>
                <div class="bg-green-500 text-white p-3 rounded mb-4">
                    <?php 
                    echo $_SESSION['success']; 
                    unset($_SESSION['success']);
                    ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($error)): ?>
                <div class="bg-red-500 text-white p-3 rounded mb-4">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            
            <form method="POST" action="">
                <div class="mb-4">
                    <label class="block text-gray-300 mb-2">Username</label>
                    <input type="text" name="username" class="w-full p-3 bg-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-600" required>
                </div>
                
                <div class="mb-6">
                    <label class="block text-gray-300 mb-2">Password</label>
                    <input type="password" name="password" class="w-full p-3 bg-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-600" required>
                </div>
                
                <button type="submit" class="btn-primary w-full">Login</button>
            </form>
            
            <p class="text-center text-gray-400 mt-6">
                Don't have an account? <a href="register.php" class="text-purple-400 hover:underline">Register here</a>
            </p>
            
            
        </div>
    </section>
</body>
</html>