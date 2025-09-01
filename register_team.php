
<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$tournamentId = $_GET['tournament_id'] ?? 0;
$error = '';
$success = '';

// Fetch tournament details
$stmt = $pdo->prepare("SELECT * FROM tournaments WHERE id = :id");
$stmt->execute(['id' => $tournamentId]);
$tournament = $stmt->fetch();

if (!$tournament) {
    $error = "Tournament not found!";
}

// Fetch user's team
$stmt = $pdo->prepare("
    SELECT teams.* 
    FROM teams 
    JOIN team_members ON teams.id = team_members.team_id 
    WHERE team_members.user_id = :user_id AND team_members.role = 'captain'
");
$stmt->execute(['user_id' => $_SESSION['user_id']]);
$userTeam = $stmt->fetch();

if (!$userTeam) {
    $error = "You need to be a team captain to register for tournaments! <a href='create_team.php' class='text-purple-400'>Create a team</a>";
}

// Check if team is already registered
if ($userTeam) {
    $stmt = $pdo->prepare("SELECT * FROM registrations WHERE tournament_id = :tournament_id AND team_id = :team_id");
    $stmt->execute([
        'tournament_id' => $tournamentId,
        'team_id' => $userTeam['id']
    ]);
    $existingRegistration = $stmt->fetch();
    
    if ($existingRegistration) {
        $error = "Your team is already registered for this tournament!";
    }
}

// Process registration
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !$error) {
    // Register the team
    $stmt = $pdo->prepare("INSERT INTO registrations (tournament_id, team_id, status) VALUES (:tournament_id, :team_id, 'pending')");
    $stmt->execute([
        'tournament_id' => $tournamentId,
        'team_id' => $userTeam['id']
    ]);
    
    // Update registered teams count
    $stmt = $pdo->prepare("UPDATE tournaments SET registered_teams = registered_teams + 1 WHERE id = :id");
    $stmt->execute(['id' => $tournamentId]);
    
    $success = "Team registered successfully! Waiting for approval.";
    header("Location: team_details.php?id=" . $userTeam['id']);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Team - BGMI Tournament</title>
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
            max-width: 600px;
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
        
        .tournament-info {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .team-info {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
    </style>
</head>
<body>
    <section class="hero-bg">
        <div class="bgmi-card">
            <h1 class="text-3xl font-bold text-center mb-6 gradient-text">TOURNAMENT REGISTRATION</h1>
            
            <?php if ($error): ?>
                <div class="bg-red-500 text-white p-3 rounded mb-4">
                    <?php echo $error; ?>
                </div>
                
                <div class="text-center mt-6">
                    <a href="index.php" class="btn-primary">Back to Tournaments</a>
                </div>
            <?php else: ?>
            
            <?php if ($success): ?>
                <div class="bg-green-500 text-white p-3 rounded mb-4">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <div class="tournament-info">
                <h2 class="text-xl font-bold mb-2 gradient-text"><?php echo $tournament['name']; ?></h2>
                <p class="text-gray-300">Date: <?php echo date('F j, Y', strtotime($tournament['date'])); ?></p>
                <p class="text-gray-300">Time: <?php echo date('g:i A', strtotime($tournament['time'])); ?></p>
                <p class="text-gray-300">Prize Pool: ₹<?php echo number_format($tournament['prize_pool'], 2); ?></p>
                <p class="text-gray-300">Teams: <?php echo $tournament['registered_teams']; ?>/<?php echo $tournament['max_teams']; ?></p>
            </div>
            
            <div class="team-info">
                <h2 class="text-xl font-bold mb-2 gradient-text">Your Team: <?php echo $userTeam['name']; ?></h2>
                <p class="text-gray-300">You are registering as the team captain</p>
            </div>
            
            <form method="POST" action="">
                <div class="mb-6">
                    <p class="text-gray-300">By registering, you agree to the tournament rules and regulations.</p>
                </div>
                
                <div class="text-center">
                    <button type="submit" class="btn-primary px-8">Confirm Registration</button>
                    <a href="index.php" class="inline-block mt-4 text-gray-400 hover:text-white">Cancel</a>
                </div>
            </form>
            
            <?php endif; ?>
        </div>
    </section>
</body>
</html>
