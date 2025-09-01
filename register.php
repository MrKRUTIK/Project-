
<?php
session_start();
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $game_id = $_POST['game_id'];

    try {
        $stmt = $pdo->prepare("INSERT INTO users (username, password, email, phone, game_id, role) VALUES (:username, :password, :email, :phone, :game_id, 'user')");
        $stmt->execute([
            'username' => $username,
            'password' => $password,
            'email' => $email,
            'phone' => $phone,
            'game_id' => $game_id
        ]);
        
        $_SESSION['success'] = "Registration successful! Please login.";
        header("Location: login.php");
        exit();
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            $error = "Username already exists!";
        } else {
            $error = "Registration failed: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - BGMI Tournament</title>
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
            <h1 class="text-3xl font-bold text-center mb-6 gradient-text">CREATE ACCOUNT</h1>
            
            <?php if (isset($error)): ?>
                <div class="bg-red-500 text-white p-3 rounded mb-4">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="mb-4">
                    <label class="block text-gray-300 mb-2">Username</label>
                    <input type="text" name="username" class="w-full p-3 bg-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-600" required>
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-300 mb-2">Password</label>
                    <input type="password" name="password" class="w-full p-3 bg-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-600" required>
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-300 mb-2">Email</label>
                    <input type="email" name="email" class="w-full p-3 bg-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-600" required>
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-300 mb-2">Phone Number</label>
                    <input type="tel" name="phone" class="w-full p-3 bg-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-600" required>
                </div>
                
                <div class="mb-6">
                    <label class="block text-gray-300 mb-2">BGMI Game ID</label>
                    <input type="text" name="game_id" class="w-full p-3 bg-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-600" required>
                </div>
                
                <button type="submit" class="btn-primary w-full">Register</button>
            </form>
            
            <p class="text-center text-gray-400 mt-6">
                Already have an account? <a href="login.php" class="text-purple-400 hover:underline">Login here</a>
            </p>
        </div>
    </section>
</body>
</html>