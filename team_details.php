<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get team ID from URL
$team_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch team details
$stmt = $pdo->prepare("
    SELECT teams.*, users.username as captain_name 
    FROM teams 
    JOIN users ON teams.captain_id = users.id 
    WHERE teams.id = :team_id
");
$stmt->execute(['team_id' => $team_id]);
$team = $stmt->fetch();

if (!$team) {
    header("Location: teams.php");
    exit();
}

// Check if current user is the team captain
$is_captain = ($team['captain_id'] == $_SESSION['user_id']);

// Fetch team members
$stmt = $pdo->prepare("
    SELECT users.id, users.username, users.game_id, team_members.role 
    FROM team_members 
    JOIN users ON team_members.user_id = users.id 
    WHERE team_members.team_id = :team_id
");
$stmt->execute(['team_id' => $team_id]);
$members = $stmt->fetchAll();

// Fetch team tournaments
$stmt = $pdo->prepare("
    SELECT t.*, r.status as registration_status, r.id as registration_id
    FROM tournaments t
    JOIN registrations r ON t.id = r.tournament_id
    WHERE r.team_id = :team_id
    ORDER BY t.date DESC
");
$stmt->execute(['team_id' => $team_id]);
$tournaments = $stmt->fetchAll();

// Process form submissions
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_team'])) {
        $team_name = trim($_POST['team_name']);
        
        // Validate team name
        if (empty($team_name)) {
            $error = "Team name is required!";
        } else if (strlen($team_name) < 3) {
            $error = "Team name must be at least 3 characters long!";
        } else {
            // Check if team name already exists (excluding current team)
            $stmt = $pdo->prepare("SELECT * FROM teams WHERE name = :name AND id != :id");
            $stmt->execute(['name' => $team_name, 'id' => $team_id]);
            $teamExists = $stmt->fetch();
            
            if ($teamExists) {
                $error = "Team name already exists!";
            } else {
                // Update team name
                $stmt = $pdo->prepare("UPDATE teams SET name = :name WHERE id = :id");
                $stmt->execute(['name' => $team_name, 'id' => $team_id]);
                
                $success = "Team updated successfully!";
                $team['name'] = $team_name; // Update local variable
            }
        }
    }
    
    // Handle file upload for team logo
    if (isset($_FILES['team_logo']) && $_FILES['team_logo']['error'] == 0) {
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        $file_name = $_FILES['team_logo']['name'];
        $file_size = $_FILES['team_logo']['size'];
        $file_tmp = $_FILES['team_logo']['tmp_name'];
        $file_type = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        if (!in_array($file_type, $allowed_types)) {
            $error = "Only JPG, JPEG, PNG & GIF files are allowed.";
        } elseif ($file_size > $max_size) {
            $error = "File size must be less than 2MB.";
        } else {
            // Create uploads directory if it doesn't exist
            if (!file_exists('uploads/team_logos')) {
                mkdir('uploads/team_logos', 0777, true);
            }
            
            // Generate unique filename
            $new_filename = 'team_' . $team_id . '_' . time() . '.' . $file_type;
            $upload_path = 'uploads/team_logos/' . $new_filename;
            
            if (move_uploaded_file($file_tmp, $upload_path)) {
                // Delete old logo if exists
                if (!empty($team['logo']) && file_exists($team['logo']) && 
                    !filter_var($team['logo'], FILTER_VALIDATE_URL)) {
                    unlink($team['logo']);
                }
                
                // Update team logo in database
                $stmt = $pdo->prepare("UPDATE teams SET logo = :logo WHERE id = :id");
                $stmt->execute(['logo' => $upload_path, 'id' => $team_id]);
                
                $team['logo'] = $upload_path; // Update local variable
                $success = $success ? $success . " Logo updated successfully!" : "Team logo updated successfully!";
            } else {
                $error = "Sorry, there was an error uploading your file.";
            }
        }
    }
    
    // Handle adding team member
    if (isset($_POST['add_member']) && !empty($_POST['username'])) {
        $username = trim($_POST['username']);
        
        // Check if user exists
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username");
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch();
        
        if (!$user) {
            $error = "User with username '$username' not found!";
        } else {
            // Check if user is already in the team
            $stmt = $pdo->prepare("SELECT * FROM team_members WHERE team_id = :team_id AND user_id = :user_id");
            $stmt->execute(['team_id' => $team_id, 'user_id' => $user['id']]);
            $existingMember = $stmt->fetch();
            
            if ($existingMember) {
                $error = "User is already a member of this team!";
            } else {
                // Add user to team
                $stmt = $pdo->prepare("INSERT INTO team_members (team_id, user_id, role) VALUES (:team_id, :user_id, 'member')");
                $stmt->execute(['team_id' => $team_id, 'user_id' => $user['id']]);
                
                $success = $success ? $success . " Member added successfully!" : "Member added successfully!";
                
                // Refresh members list
                $stmt = $pdo->prepare("
                    SELECT users.id, users.username, users.game_id, team_members.role 
                    FROM team_members 
                    JOIN users ON team_members.user_id = users.id 
                    WHERE team_members.team_id = :team_id
                ");
                $stmt->execute(['team_id' => $team_id]);
                $members = $stmt->fetchAll();
            }
        }
    }
    
    // Handle removing team member
    if (isset($_POST['remove_member']) && !empty($_POST['user_id'])) {
        $user_id = (int)$_POST['user_id'];
        
        // Don't allow removing captain
        if ($user_id == $team['captain_id']) {
            $error = "Cannot remove team captain!";
        } else {
            $stmt = $pdo->prepare("DELETE FROM team_members WHERE team_id = :team_id AND user_id = :user_id");
            $stmt->execute(['team_id' => $team_id, 'user_id' => $user_id]);
            
            $success = $success ? $success . " Member removed successfully!" : "Member removed successfully!";
            
            // Refresh members list
            $stmt = $pdo->prepare("
                SELECT users.id, users.username, users.game_id, team_members.role 
                FROM team_members 
                JOIN users ON team_members.user_id = users.id 
                WHERE team_members.team_id = :team_id
            ");
            $stmt->execute(['team_id' => $team_id]);
            $members = $stmt->fetchAll();
        }
    }
    
    // Handle unregistering from tournament
    if (isset($_POST['unregister_tournament']) && !empty($_POST['tournament_id'])) {
        $tournament_id = (int)$_POST['tournament_id'];
        
        try {
            // Start transaction
            $pdo->beginTransaction();
            
            // Delete the registration
            $stmt = $pdo->prepare("DELETE FROM registrations WHERE tournament_id = :tournament_id AND team_id = :team_id");
            $stmt->execute(['tournament_id' => $tournament_id, 'team_id' => $team_id]);
            
            // Update tournament registered teams count
            $stmt = $pdo->prepare("UPDATE tournaments SET registered_teams = registered_teams - 1 WHERE id = :id");
            $stmt->execute(['id' => $tournament_id]);
            
            // Commit transaction
            $pdo->commit();
            
            $success = $success ? $success . " Successfully unregistered from tournament!" : "Successfully unregistered from tournament!";
            
            // Refresh tournaments list
            $stmt = $pdo->prepare("
                SELECT t.*, r.status as registration_status, r.id as registration_id
                FROM tournaments t
                JOIN registrations r ON t.id = r.tournament_id
                WHERE r.team_id = :team_id
                ORDER BY t.date DESC
            ");
            $stmt->execute(['team_id' => $team_id]);
            $tournaments = $stmt->fetchAll();
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Error unregistering from tournament: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BGMI Tournament - Team Details</title>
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
        
        .nav-link {
            position: relative;
            padding: 0.5rem 1rem;
            transition: color 0.3s ease;
        }
        
        .nav-link::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 0;
            height: 2px;
            background: linear-gradient(45deg, #4e54c8, #8f94fb);
            transition: width 0.3s ease;
        }
        
        .nav-link:hover::after {
            width: 100%;
        }
        
        .team-logo {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            border: 3px solid #4e54c8;
            object-fit: cover;
            margin: 0 auto;
        }
        
        .player-card {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            padding: 1.5rem;
            transition: all 0.3s ease;
        }
        
        .player-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(78, 84, 200, 0.2);
        }
        
        .player-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            border: 2px solid #4e54c8;
            object-fit: cover;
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
        
        .file-upload {
            position: relative;
            display: inline-block;
            width: 100%;
        }
        
        .file-upload-input {
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }
        
        .file-upload-label {
            display: block;
            padding: 12px 15px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px dashed #4e54c8;
            border-radius: 8px;
            color: #8f94fb;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .file-upload-label:hover {
            background: rgba(143, 148, 251, 0.2);
        }
        
        .tournament-card {
            position: relative;
            transition: all 0.3s ease;
        }
        
        .btn-unregister {
            background: linear-gradient(45deg, #ff4757, #ff6b81);
            border: none;
            padding: 6px 12px;
            border-radius: 20px;
            color: white;
            font-size: 12px;
            transition: all 0.3s ease;
        }
        
        .btn-unregister:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 107, 129, 0.4);
        }
    </style>
</head>
<body>
    <!-- Header Navigation (Fixed) -->
    <header class="fixed w-full bg-black bg-opacity-90 z-50 py-4">
        <nav class="container mx-auto flex justify-between items-center px-6">
            <div class="flex items-center">
                <a href="index.php" class="text-2xl font-bold gradient-text">BGMI TOURNAMENT</a>
            </div>
            
            <div class="hidden md:flex space-x-8">
                <a href="index.php" class="nav-link text-white font-medium">Home</a>
                <a href="tournaments.php" class="nav-link text-white font-medium">Tournaments</a>
                <a href="teams.php" class="nav-link text-white font-medium">Teams</a>
                <a href="matches.php" class="nav-link text-white font-medium">Matches</a>
                <a href="contact.php" class="nav-link text-white font-medium">Contact</a>
            </div>
            
            <div class="flex items-center space-x-4">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="<?php echo $_SESSION['role'] == 'admin' ? 'dashboard.php' : 'index.php'; ?>" class="text-white mr-4"><?php echo $_SESSION['username']; ?></a>
                    <a href="logout.php" class="bg-transparent border border-[#4e54c8] text-white px-4 py-2 rounded-lg hover:bg-[#4e54c8] transition-colors">
                        Logout
                    </a>
                <?php else: ?>
                    <a href="login.php" class="btn-primary">Login</a>
                    <a href="register.php" class="bg-transparent border border-[#4e54c8] text-white px-4 py-2 rounded-lg hover:bg-[#4e54c8] transition-colors">
                        Register
                    </a>
                <?php endif; ?>
            </div>
        </nav>
    </header>

    <!-- Team Details Section -->
    <section class="hero-bg pt-32 pb-20">
        <div class="container mx-auto px-6">
            <!-- Success/Error Messages -->
            <?php if (!empty($success)): ?>
                <div class="bg-green-500 text-white p-3 rounded mb-6">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($error)): ?>
                <div class="bg-red-500 text-white p-3 rounded mb-6">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <!-- Team Header -->
            <div class="bgmi-card text-center mb-8">
                <div class="flex flex-col items-center">
                    <div class="relative">
                        <img src="<?php echo !empty($team['logo']) ? $team['logo'] : 'https://via.placeholder.com/150?text=Team+Logo'; ?>" 
                             alt="<?php echo $team['name']; ?>" class="team-logo mb-6" id="team-logo-preview">
                        <?php if ($is_captain): ?>
                        <button class="absolute bottom-2 right-2 bg-[#4e54c8] rounded-full p-2" onclick="document.getElementById('team-logo-input').click()">
                            <i class="fas fa-camera text-white"></i>
                        </button>
                        <?php endif; ?>
                    </div>
                    <h1 class="text-4xl font-bold mb-2"><?php echo htmlspecialchars($team['name']); ?></h1>
                    <p class="text-gray-400 mb-4">Captain: <?php echo htmlspecialchars($team['captain_name']); ?></p>
                    <div class="flex space-x-4">
                        <span class="px-3 py-1 bg-green-900 bg-opacity-50 text-green-400 rounded-full">Active</span>
                        <span class="px-3 py-1 bg-blue-900 bg-opacity-50 text-blue-400 rounded-full"><?php echo count($members); ?> Members</span>
                    </div>
                </div>
                
                <!-- Edit Team Form (only for captain) -->
                <?php if ($is_captain): ?>
                <div class="mt-8 text-left">
                    <h2 class="text-2xl font-bold mb-4 gradient-text">Team Settings</h2>
                    <form method="POST" action="" enctype="multipart/form-data" id="team-update-form">
                        <input type="hidden" name="update_team" value="1">
                        <div class="mb-4">
                            <label class="block text-gray-300 mb-2">Team Name</label>
                            <input type="text" name="team_name" class="form-input" value="<?php echo htmlspecialchars($team['name']); ?>" required>
                        </div>
                        
                        <div class="mb-6">
                            <label class="block text-gray-300 mb-2">Team Logo</label>
                            <div class="file-upload">
                                <input type="file" id="team-logo-input" name="team_logo" class="file-upload-input" accept="image/*">
                                <label for="team-logo-input" class="file-upload-label">
                                    <i class="fas fa-cloud-upload-alt mr-2"></i> Click to upload team logo
                                </label>
                            </div>
                            <p class="text-gray-400 text-sm mt-1">Upload team logo (jpg, png, etc.) - Max 2MB</p>
                        </div>
                        
                        <div class="flex space-x-4">
                            <button type="submit" class="btn-primary">
                                <i class="fas fa-save mr-2"></i> Update Team
                            </button>
                        </div>
                    </form>
                </div>
                <?php endif; ?>
            </div>

            <div class="grid md:grid-cols-3 gap-8">
                <!-- Left Column - Team Info -->
                <div class="md:col-span-1">
                    <div class="bgmi-card mb-6">
                        <h2 class="text-2xl font-bold mb-4 gradient-text">Team Information</h2>
                        <div class="space-y-4">
                            <div>
                                <p class="text-gray-400">Captain</p>
                                <p class="font-bold"><?php echo htmlspecialchars($team['captain_name']); ?></p>
                            </div>
                            <div>
                                <p class="text-gray-400">Created On</p>
                                <p class="font-bold"><?php echo date('F j, Y', strtotime($team['created_at'])); ?></p>
                            </div>
                            <div>
                                <p class="text-gray-400">Total Members</p>
                                <p class="font-bold"><?php echo count($members); ?> Players</p>
                            </div>
                            <div>
                                <p class="text-gray-400">Tournaments Played</p>
                                <p class="font-bold"><?php echo count($tournaments); ?></p>
                            </div>
                            <div>
                                <p class="text-gray-400">Team Status</p>
                                <p class="font-bold text-green-400">Active</p>
                            </div>
                        </div>
                    </div>

                    <!-- Add Member Form (only for captain) -->
                    <?php if ($is_captain): ?>
                    <div class="bgmi-card">
                        <h2 class="text-2xl font-bold mb-4 gradient-text">Add Team Member</h2>
                        <form method="POST" action="">
                            <input type="hidden" name="add_member" value="1">
                            <div class="mb-4">
                                <label class="block text-gray-300 mb-2">Username</label>
                                <input type="text" name="username" class="form-input" placeholder="Enter username" required>
                            </div>
                            
                            <button type="submit" class="btn-primary w-full">
                                <i class="fas fa-user-plus mr-2"></i> Add Member
                            </button>
                        </form>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Middle Column - Players -->
                <div class="md:col-span-1">
                    <div class="bgmi-card">
                        <h2 class="text-2xl font-bold mb-6 gradient-text">Team Members</h2>
                        <div class="space-y-6">
                            <?php foreach ($members as $member): ?>
                            <div class="player-card">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center">
                                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($member['username']); ?>&background=4e54c8&color=fff" 
                                             alt="<?php echo htmlspecialchars($member['username']); ?>" class="player-avatar mr-4">
                                        <div>
                                            <h3 class="text-xl font-bold"><?php echo htmlspecialchars($member['username']); ?></h3>
                                            <p class="text-gray-400">
                                                <?php echo $member['role'] == 'captain' ? 'Captain' : 'Member'; ?>
                                                <?php if ($member['id'] == $_SESSION['user_id']): ?>
                                                <span class="text-blue-400">(You)</span>
                                                <?php endif; ?>
                                            </p>
                                            <p class="text-sm text-gray-400">BGMI ID: <?php echo htmlspecialchars($member['game_id']); ?></p>
                                        </div>
                                    </div>
                                    <?php if ($is_captain && $member['role'] != 'captain'): ?>
                                    <form method="POST" action="">
                                        <input type="hidden" name="remove_member" value="1">
                                        <input type="hidden" name="user_id" value="<?php echo $member['id']; ?>">
                                        <button type="submit" class="text-red-500 hover:text-red-700" onclick="return confirm('Are you sure you want to remove this member?')">
                                            <i class="fas fa-times-circle"></i>
                                        </button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Right Column - Tournaments & Matches -->
                <div class="md:col-span-1">
                    <div class="bgmi-card mb-6">
                        <h2 class="text-2xl font-bold mb-6 gradient-text">Team Tournaments</h2>
                        <div class="space-y-4">
                            <?php if (count($tournaments) > 0): ?>
                                <?php foreach ($tournaments as $tournament): 
                                    $statusClass = '';
                                    if ($tournament['registration_status'] == 'approved') $statusClass = 'bg-green-900 bg-opacity-50 text-green-300';
                                    else if ($tournament['registration_status'] == 'pending') $statusClass = 'bg-yellow-900 bg-opacity-50 text-yellow-300';
                                    else if ($tournament['registration_status'] == 'rejected') $statusClass = 'bg-red-900 bg-opacity-50 text-red-300';
                                ?>
                                <div class="bg-gray-800 bg-opacity-50 p-4 rounded border-l-4 border-blue-500 tournament-card">
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <h3 class="font-bold"><?php echo htmlspecialchars($tournament['name']); ?></h3>
                                            <p class="text-gray-400 text-sm"><?php echo date('F j, Y', strtotime($tournament['date'])); ?> • <?php echo date('g:i A', strtotime($tournament['time'])); ?></p>
                                        </div>
                                        <span class="px-2 py-1 <?php echo $statusClass; ?> rounded-full text-xs"><?php echo ucfirst($tournament['registration_status']); ?></span>
                                    </div>
                                    <div class="mt-2">
                                        <p class="text-sm">Prize Pool: <span class="text-green-400">₹<?php echo number_format($tournament['prize_pool'], 2); ?></span></p>
                                        <p class="text-sm">Teams: <span class="text-blue-400"><?php echo $tournament['registered_teams']; ?>/<?php echo $tournament['max_teams']; ?></span></p>
                                    </div>
                                    <?php if ($is_captain): ?>
                                    <div class="mt-3 text-right">
                                        <form method="POST" action="" onsubmit="return confirm('Are you sure you want to unregister from this tournament?')">
                                            <input type="hidden" name="unregister_tournament" value="1">
                                            <input type="hidden" name="tournament_id" value="<?php echo $tournament['id']; ?>">
                                            <button type="submit" class="btn-unregister">
                                                <i class="fas fa-times mr-1"></i> Unregister
                                            </button>
                                        </form>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-gray-400 text-center">No tournament registrations yet.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-black py-12">
        <div class="container mx-auto px-6">
            <div class="grid md:grid-cols-4 gap-8">
                <div>
                    <h3 class="text-xl font-bold gradient-text mb-4">BGMI TOURNAMENT</h3>
                    <p class="text-gray-400">The ultimate platform for BGMI tournaments and competitive gaming.</p>
                </div>
                
                <div>
                    <h4 class="text-lg font-bold mb-4">Quick Links</h4>
                    <ul class="space-y-2">
                        <li><a href="index.php" class="text-gray-400 hover:text-white">Home</a></li>
                        <li><a href="tournaments.php" class="text-gray-400 hover:text-white">Tournaments</a></li>
                        <li><a href="teams.php" class="text-gray-400 hover:text-white">Teams</a></li>
                        <li><a href="matches.php" class="text-gray-400 hover:text-white">Matches</a></li>
                    </ul>
                </div>
                
                <div>
                    <h4 class="text-lg font-bold mb-4">Support</h4>
                    <ul class="space-y-2">
                        <li><a href="#" class="text-gray-400 hover:text-white">Help Center</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white">FAQ</a></li>
                        <li><a href="contact.php" class="text-gray-400 hover:text-white">Contact Us</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white">Terms of Service</a></li>
                    </ul>
                </div>
                
                <div>
                    <h4 class="text-lg font-bold mb-4">Connect With Us</h4>
                    <div class="flex space-x-4">
                        <a href="#" class="text-gray-400 hover:text-white text-2xl"><i class="fab fa-discord"></i></a>
                        <a href="#" class="text-gray-400 hover:text-white text-2xl"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="text-gray-400 hover:text-white text-2xl"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="text-gray-400 hover:text-white text-2xl"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
            </div>
            
            <div class="border-t border-gray-800 mt-8 pt-8 text-center">
                <p class="text-gray-400"> KRUTIK MACHHI</p>
            </div>
        </div>
    </footer>

    <script>
        // Team logo preview
        document.getElementById('team-logo-input')?.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    document.getElementById('team-logo-preview').src = event.target.result;
                }
                reader.readAsDataURL(file);
            }
        });
        
        // Simple JavaScript for interactive elements
        document.addEventListener('DOMContentLoaded', function() {
            // Add hover effects to player cards
            const playerCards = document.querySelectorAll('.player-card');
            playerCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                });
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
        });
    </script>
</body>
</html>