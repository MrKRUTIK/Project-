
<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Fetch all teams with captain information
$stmt = $pdo->query("
    SELECT teams.*, users.username as captain_name 
    FROM teams 
    JOIN users ON teams.captain_id = users.id
    ORDER BY teams.created_at DESC
");
$teams = $stmt->fetchAll();

// Fetch team member counts
$teamMembers = [];
foreach ($teams as $team) {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM team_members WHERE team_id = :team_id");
    $stmt->execute(['team_id' => $team['id']]);
    $result = $stmt->fetch();
    $teamMembers[$team['id']] = $result['count'];
}

// Delete team functionality
if (isset($_GET['delete_id'])) {
    $teamId = $_GET['delete_id'];
    
    $stmt = $pdo->prepare("DELETE FROM teams WHERE id = :id");
    $stmt->execute(['id' => $teamId]);
    
    $_SESSION['success'] = "Team deleted successfully!";
    header("Location: manage_teams.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Teams - BGMI Tournament</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8fafc;
            color: #334155;
        }
        
        .sidebar {
            background: #1a1a2e;
            color: white;
            width: 250px;
            min-height: 100vh;
        }
        
        .sidebar a {
            transition: all 0.3s;
        }
        
        .sidebar a:hover {
            background: #4e54c8;
        }
        
        .stats-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s;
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
            padding: 10px 20px;
            border-radius: 25px;
            color: white;
            font-weight: bold;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(78, 84, 200, 0.4);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }
        
        th {
            background: #f1f5f9;
            font-weight: bold;
        }
        
        tr:hover {
            background: #f8fafc;
        }
        
        .team-logo {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #4e54c8;
        }
    </style>
</head>
<body>
    <div class="flex">
        <!-- Sidebar -->
        <div class="sidebar fixed h-full">
            <div class="p-5">
                <h1 class="text-2xl font-bold gradient-text">BGMI TOURNAMENT</h1>
                <p class="text-gray-400 text-sm">Admin Panel</p>
            </div>
            
            <nav class="mt-10">
                <a href="dashboard.php" class="block py-3 px-5">
                    <i class="fas fa-home mr-3"></i> Dashboard
                </a>
                <a href="add_tournament.php" class="block py-3 px-5">
                    <i class="fas fa-plus-circle mr-3"></i> Add Tournament
                </a>
                <a href="manage_teams.php" class="block py-3 px-5 bg-[#4e54c8]">
                    <i class="fas fa-users mr-3"></i> Manage Teams
                </a>
                <a href="manage_users.php" class="block py-3 px-5">
                    <i class="fas fa-user-friends mr-3"></i> Manage Users
                </a>
                <a href="index.php" class="block py-3 px-5">
                    <i class="fas fa-globe mr-3"></i> View Website
                </a>
                <a href="logout.php" class="block py-3 px-5">
                    <i class="fas fa-sign-out-alt mr-3"></i> Logout
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="ml-250 flex-1 p-8">
            <div class="flex justify-between items-center mb-8">
                <h1 class="text-3xl font-bold">Manage Teams</h1>
                <div class="text-gray-600">
                    Welcome, <?php echo $_SESSION['username']; ?>
                </div>
            </div>
            
            <?php if (isset($_SESSION['success'])): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>
            
            <!-- Teams Table -->
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <div class="p-6 border-b border-gray-200 flex justify-between items-center">
                    <h2 class="text-xl font-bold">All Teams (<?php echo count($teams); ?>)</h2>
                </div>
                
                <div class="overflow-x-auto">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Logo</th>
                                <th>Team Name</th>
                                <th>Captain</th>
                                <th>Members</th>
                                <th>Created At</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($teams as $team): ?>
                            <tr>
                                <td><?php echo $team['id']; ?></td>
                                <td>
                                    <img src="<?php echo $team['logo'] ?: 'https://via.placeholder.com/50'; ?>" 
                                         alt="<?php echo $team['name']; ?>" class="team-logo">
                                </td>
                                <td class="font-bold"><?php echo $team['name']; ?></td>
                                <td><?php echo $team['captain_name']; ?></td>
                                <td><?php echo $teamMembers[$team['id']]; ?> players</td>
                                <td><?php echo date('M j, Y', strtotime($team['created_at'])); ?></td>
                                <td>
                                    <a href="team_details.php?id=<?php echo $team['id']; ?>" class="text-blue-600 hover:text-blue-800 mr-3">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                    <a href="manage_teams.php?delete_id=<?php echo $team['id']; ?>" 
                                       class="text-red-600 hover:text-red-800" 
                                       onclick="return confirm('Are you sure you want to delete this team?')">
                                        <i class="fas fa-trash"></i> Delete
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
