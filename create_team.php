
<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$error = '';
$success = '';

// Check if user already has a team
$stmt = $pdo->prepare("SELECT * FROM teams WHERE captain_id = :user_id");
$stmt->execute(['user_id' => $_SESSION['user_id']]);
$existingTeam = $stmt->fetch();

if ($existingTeam) {
    header("Location: team_details.php?id=" . $existingTeam['id']);
    exit();
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $teamName = $_POST['team_name'];
    $teamLogo = ''; // You can add file upload functionality later
    
    // Validate team name
    if (empty($teamName)) {
        $error = "Team name is required!";
    } else {
        // Check if team name already exists
        $stmt = $pdo->prepare("SELECT * FROM teams WHERE name = :name");
        $stmt->execute(['name' => $teamName]);
        $teamExists = $stmt->fetch();
        
        if ($teamExists) {
            $error = "Team name already exists!";
        } else {
            // Create the team
            $stmt = $pdo->prepare("INSERT INTO teams (name, captain_id, logo) VALUES (:name, :captain_id, :logo)");
            $stmt->execute([
                'name' => $teamName,
                'captain_id' => $_SESSION['user_id'],
                'logo' => $teamLogo
            ]);
            
            $teamId = $pdo->lastInsertId();
            
            // Add captain as team member
            $stmt = $pdo->prepare("INSERT INTO team_members (team_id, user_id, role) VALUES (:team_id, :user_id, 'captain')");
            $stmt->execute([
                'team_id' => $teamId,
                'user_id' => $_SESSION['user_id']
            ]);
            
            $success = "Team created successfully!";
            header("Location: team_details.php?id=" . $teamId);
            exit();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Team - BGMI Tournament</title>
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
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .bgmi-card {
            background: rgba(26, 26, 46, 0.9);
            border: 1px solid #4e54c8;
            border-radius: 15px;
            backdrop-filter: blur(10px);
            padding: 2rem;
            width: 100%;
            max-width: 500px;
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
            width: 100%;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(78, 84, 200, 0.4);
        }
        
        .form-input {
            width: 100%;
            padding: 12px 15px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid #4e54c8;
            border-radius: 8px;
            color: white;
            margin-bottom: 1rem;
        }
        
        .form-input:focus {
            outline: none;
            border-color: #8f94fb;
            box-shadow: 0 0 0 2px rgba(143, 148, 251, 0.3);
        }
    </style>
</head>
<body>
    <section class="hero-bg">
        <div class="bgmi-card">
            <h1 class="text-3xl font-bold text-center mb-6 gradient-text">CREATE YOUR TEAM</h1>
            
            <?php if ($error): ?>
                <div class="bg-red-500 text-white p-3 rounded mb-4">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="bg-green-500 text-white p-3 rounded mb-4">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="mb-4">
                    <label class="block text-gray-300 mb-2">Team Name</label>
                    <input type="text" name="team_name" class="form-input" placeholder="Enter your team name" required>
                </div>
                
                <div class="mb-6">
                    <label class="block text-gray-300 mb-2">Team Logo (Optional)</label>
                    <input type="file" class="form-input" disabled>
                    <p class="text-gray-400 text-sm mt-1">Logo upload feature coming soon</p>
                </div>
                
                <button type="submit" class="btn-primary">Create Team</button>
            </form>
            
            <p class="text-center text-gray-400 mt-6">
                <a href="index.php" class="text-purple-400 hover:underline">Back to Home</a>
            </p>
        </div>
    </section>
</body>
</html>
