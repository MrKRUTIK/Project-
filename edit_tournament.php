<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch tournament details
$stmt = $pdo->prepare("SELECT * FROM tournaments WHERE id = :id");
$stmt->execute(['id' => $id]);
$tournament = $stmt->fetch();

if (!$tournament) {
    $_SESSION['error'] = "Tournament not found!";
    header("Location: dashboard.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $date = $_POST['date'];
    $time = $_POST['time'];
    $prize_pool = trim($_POST['prize_pool']);
    $max_teams = isset($_POST['max_teams']) ? (int)$_POST['max_teams'] : 16;
    $status = isset($_POST['status']) ? $_POST['status'] : 'upcoming';

    // Validate inputs
    if (empty($name) || empty($date) || empty($time) || empty($prize_pool)) {
        $_SESSION['error'] = "All fields are required!";
        header("Location: edit_tournament.php?id=" . $id);
        exit();
    }

    if (!is_numeric($prize_pool) || $prize_pool <= 0) {
        $_SESSION['error'] = "Prize pool must be a valid number!";
        header("Location: edit_tournament.php?id=" . $id);
        exit();
    }

    try {
        $stmt = $pdo->prepare("UPDATE tournaments SET name = :name, date = :date, time = :time, prize_pool = :prize_pool, max_teams = :max_teams, status = :status WHERE id = :id");
        $stmt->execute([
            'name' => $name, 
            'date' => $date, 
            'time' => $time, 
            'prize_pool' => $prize_pool,
            'max_teams' => $max_teams,
            'status' => $status,
            'id' => $id
        ]);

        $_SESSION['success'] = "Tournament updated successfully!";
        header("Location: dashboard.php");
        exit();
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error updating tournament: " . $e->getMessage();
        header("Location: edit_tournament.php?id=" . $id);
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Tournament - BGMI Tournament</title>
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
            position: fixed;
        }
        
        .sidebar a {
            transition: all 0.3s;
        }
        
        .sidebar a:hover {
            background: #4e54c8;
        }
        
        .bgmi-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            padding: 2rem;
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
        
        .form-input {
            width: 100%;
            padding: 12px 15px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            color: #334155;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-input:focus {
            outline: none;
            border-color: #4e54c8;
            box-shadow: 0 0 0 2px rgba(78, 84, 200, 0.3);
        }
        
        .main-content {
            margin-left: 250px;
            padding: 20px;
            width: calc(100% - 250px);
            box-sizing: border-box;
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
                <a href="dashboard.php" class="block py-3 px-5">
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
                <h1 class="text-3xl font-bold">Edit Tournament</h1>
                <div class="text-gray-600">
                    Welcome, <?php echo $_SESSION['username']; ?>
                </div>
            </div>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                    <?php 
                    echo $_SESSION['error']; 
                    unset($_SESSION['error']);
                    ?>
                </div>
            <?php endif; ?>
            
            <div class="bgmi-card">
                <form method="POST" action="">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-gray-700 mb-2">Tournament Name</label>
                            <input type="text" name="name" class="form-input" value="<?php echo htmlspecialchars($tournament['name']); ?>" required>
                        </div>
                        
                        <div>
                            <label class="block text-gray-700 mb-2">Date</label>
                            <input type="date" name="date" class="form-input" value="<?php echo $tournament['date']; ?>" required>
                        </div>
                        
                        <div>
                            <label class="block text-gray-700 mb-2">Time</label>
                            <input type="time" name="time" class="form-input" value="<?php echo $tournament['time']; ?>" required>
                        </div>
                        
                        <div>
                            <label class="block text-gray-700 mb-2">Prize Pool (₹)</label>
                            <input type="number" name="prize_pool" class="form-input" value="<?php echo $tournament['prize_pool']; ?>" min="0" step="0.01" required>
                        </div>
                        
                        <div>
                            <label class="block text-gray-700 mb-2">Max Teams</label>
                            <input type="number" name="max_teams" class="form-input" value="<?php echo $tournament['max_teams']; ?>" min="2">
                        </div>
                        
                        <div>
                            <label class="block text-gray-700 mb-2">Status</label>
                            <select name="status" class="form-input">
                                <option value="upcoming" <?php echo $tournament['status'] == 'upcoming' ? 'selected' : ''; ?>>Upcoming</option>
                                <option value="ongoing" <?php echo $tournament['status'] == 'ongoing' ? 'selected' : ''; ?>>Ongoing</option>
                                <option value="completed" <?php echo $tournament['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mt-8">
                        <button type="submit" class="btn-primary">Update Tournament</button>
                        <a href="dashboard.php" class="ml-4 bg-gray-500 text-white px-6 py-3 rounded-lg hover:bg-gray-600 transition-colors">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>