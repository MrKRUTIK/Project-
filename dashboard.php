<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Fetch tournaments
$stmt = $pdo->query("SELECT * FROM tournaments ORDER BY date DESC");
$tournaments = $stmt->fetchAll();

// Fetch stats
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
$totalUsers = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM teams");
$totalTeams = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM tournaments");
$totalTournaments = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT SUM(prize_pool) as total FROM tournaments");
$totalPrize = $stmt->fetch()['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - BGMI Tournament</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8fafc;
            color: #334155;
            margin: 0;
            padding: 0;
        }
        
        .sidebar {
            background: #1a1a2e;
            color: white;
            width: 250px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            overflow-y: auto;
        }
        
        .sidebar a {
            transition: all 0.3s;
            display: block;
            padding: 12px 20px;
            text-decoration: none;
            color: white;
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
        
        .stats-card:hover {
            transform: translateY(-5px);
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
        
        .main-content {
            margin-left: 250px;
            padding: 20px;
            width: calc(100% - 250px);
            box-sizing: border-box;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="flex">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="p-5">
                <h1 class="text-2xl font-bold gradient-text">BGMI TOURNAMENT</h1>
                <p class="text-gray-400 text-sm">Admin Panel</p>
            </div>
            
            <nav class="mt-10">
                <a href="dashboard.php" class="block py-3 px-5 bg-[#4e54c8]">
                    <i class="fas fa-home mr-3"></i> Dashboard
                </a>
                <a href="add_tournament.php" class="block py-3 px-5">
                    <i class="fas fa-plus-circle mr-3"></i> Add Tournament
                </a>
                <a href="manage_teams.php" class="block py-3 px-5">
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
        <div class="main-content">
            <div class="flex justify-between items-center mb-8">
                <h1 class="text-3xl font-bold">Admin Dashboard</h1>
                <div class="text-gray-600">
                    Welcome, <?php echo $_SESSION['username']; ?>
                </div>
            </div>
            
            <!-- Stats Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <div class="stats-card p-6">
                    <div class="text-3xl font-bold gradient-text"><?php echo $totalUsers; ?></div>
                    <div class="text-gray-500">Total Users</div>
                </div>
                
                <div class="stats-card p-6">
                    <div class="text-3xl font-bold gradient-text"><?php echo $totalTeams; ?></div>
                    <div class="text-gray-500">Total Teams</div>
                </div>
                
                <div class="stats-card p-6">
                    <div class="text-3xl font-bold gradient-text"><?php echo $totalTournaments; ?></div>
                    <div class="text-gray-500">Tournaments</div>
                </div>
                
                <div class="stats-card p-6">
                    <div class="text-3xl font-bold gradient-text">₹<?php echo number_format($totalPrize, 2); ?></div>
                    <div class="text-gray-500">Total Prize Money</div>
                </div>
            </div>
            
            <!-- Tournaments Table -->
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <div class="p-6 border-b border-gray-200 flex justify-between items-center">
                    <h2 class="text-xl font-bold">Tournaments</h2>
                    <a href="add_tournament.php" class="btn-primary">
                        <i class="fas fa-plus mr-2"></i> Add Tournament
                    </a>
                </div>
                
                <div class="overflow-x-auto">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Prize Pool</th>
                                <th>Teams</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tournaments as $tournament): ?>
                            <tr>
                                <td><?php echo $tournament['id']; ?></td>
                                <td class="font-bold"><?php echo $tournament['name']; ?></td>
                                <td><?php echo date('M j, Y', strtotime($tournament['date'])); ?></td>
                                <td><?php echo date('g:i A', strtotime($tournament['time'])); ?></td>
                                <td>₹<?php echo number_format($tournament['prize_pool'], 2); ?></td>
                                <td><?php echo $tournament['registered_teams'] . '/' . $tournament['max_teams']; ?></td>
                                <td>
                                    <span class="px-2 py-1 rounded-full text-xs 
                                        <?php echo $tournament['status'] == 'upcoming' ? 'bg-blue-100 text-blue-800' : 
                                              ($tournament['status'] == 'ongoing' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'); ?>">
                                        <?php echo ucfirst($tournament['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="edit_tournament.php?id=<?php echo $tournament['id']; ?>" class="text-blue-600 hover:text-blue-800 mr-3">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="delete_tournament.php?id=<?php echo $tournament['id']; ?>" class="text-red-600 hover:text-red-800" onclick="return confirm('Are you sure you want to delete this tournament?')">
                                        <i class="fas fa-trash"></i>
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