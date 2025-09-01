<?php
session_start();
include 'db.php';

// Fix for automatically logged in user - clear any existing session if not properly logged in
if (!isset($_SESSION['user_id']) && (isset($_SESSION['username']) || isset($_SESSION['role']))) {
    session_unset();
    session_destroy();
    session_start();
}
?>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BGMI Tournament Management System</title>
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
            min-height: 100vh;
            overflow: hidden;
        }
        
        .hero-bg::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('https://images.unsplash.com/photo-1593305841991-05c297ba4575?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80') no-repeat center center;
            background-size: cover;
            filter: blur(5px);
            z-index: -1;
        }
        
        .hero-bg::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            opacity: 0.8;
            z-index: -1;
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
        
        .tournament-card {
            transition: all 0.3s ease;
            border-left: 4px solid #4e54c8;
        }
        
        .tournament-card:hover {
            transform: translateY(-5px);
            border-left: 4px solid #8f94fb;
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
        
        .countdown-box {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            padding: 1rem;
            text-align: center;
            min-width: 80px;
        }
        
        .mobile-menu {
            display: none;
            background: rgba(26, 26, 46, 0.95);
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 100;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }
        
        .mobile-menu.active {
            display: flex;
        }
        
        .mobile-nav-link {
            display: block;
            padding: 1.5rem;
            font-size: 1.5rem;
            text-align: center;
            width: 100%;
            transition: background 0.3s ease;
        }
        
        .mobile-nav-link:hover {
            background: rgba(78, 84, 200, 0.2);
        }
        
        .close-menu {
            position: absolute;
            top: 2rem;
            right: 2rem;
            font-size: 2rem;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <!-- Header Navigation -->
     <header class="fixed w-full bg-black bg-opacity-90 z-50 py-4">
        <nav class="container mx-auto flex justify-between items-center px-6">
            <div class="flex items-center">
                <a href="index.php" class="text-2xl font-bold gradient-text">BGMI TOURNAMENT</a>
            </div>
            
            <div class="hidden md:flex space-x-8">
                <a href="#home" class="nav-link text-white font-medium">Home</a>
                <a href="#tournaments" class="nav-link text-white font-medium">Tournaments</a>
                <a href="#teams" class="nav-link text-white font-medium">Teams</a>
                <a href="#matches" class="nav-link text-white font-medium">Matches</a>
                <a href="#contact" class="nav-link text-white font-medium">Contact</a>
            </div>
            
            <div class="flex items-center space-x-4">
                <button id="mobile-menu-button" class="md:hidden text-white text-2xl">
                    <i class="fas fa-bars"></i>
                </button>
                
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="<?php echo $_SESSION['role'] == 'admin' ? 'dashboard.php' : 'index.php'; ?>" class="text-white mr-4"><?php echo $_SESSION['username']; ?></a>
                    <a href="logout.php" class="bg-transparent border border-[#4e54c8] text-white px-4 py-2 rounded-lg hover:bg-[#4e54c8] transition-colors">
                        Logout
                    </a>
                <?php else: ?>
                    <a href="login.php" class="btn-primary hidden md:inline-block">Login</a>
                    <a href="register.php" class="bg-transparent border border-[#4e54c8] text-white px-4 py-2 rounded-lg hover:bg-[#4e54c8] transition-colors hidden md:inline-block">
                        Register
                    </a>
                <?php endif; ?>
            </div>
        </nav>
    </header>

    <!-- Mobile Menu -->
    <div id="mobile-menu" class="mobile-menu">
        <span class="close-menu" id="close-menu">
            <i class="fas fa-times"></i>
        </span>
        
        <a href="#home" class="mobile-nav-link" onclick="closeMobileMenu()">Home</a>
        <a href="#tournaments" class="mobile-nav-link" onclick="closeMobileMenu()">Tournaments</a>
        <a href="#teams" class="mobile-nav-link" onclick="closeMobileMenu()">Teams</a>
        <a href="#matches" class="mobile-nav-link" onclick="closeMobileMenu()">Matches</a>
        <a href="#contact" class="mobile-nav-link" onclick="closeMobileMenu()">Contact</a>
        
        <?php if (!isset($_SESSION['user_id'])): ?>
            <a href="login.php" class="mobile-nav-link" onclick="closeMobileMenu()">Login</a>
            <a href="register.php" class="mobile-nav-link" onclick="closeMobileMenu()">Register</a>
        <?php endif; ?>
    </div>

    <!-- Hero Section -->
    <section id="home" class="hero-bg pt-32 pb-20">
        <div class="container mx-auto px-6">
            <div class="flex flex-col md:flex-row items-center">
                <div class="md:w-1/2 mb-10 md:mb-0">
                    <h1 class="text-5xl font-bold mb-6">BGMI <span class="gradient-text">Tournament</span> Platform</h1>
                    <p class="text-xl text-gray-300 mb-8">Join the ultimate Battlegrounds Mobile India tournament experience. Compete with the best teams and win amazing prizes!</p>
                    <div class="flex space-x-4">
                        <a href="#tournaments" class="btn-primary px-8">View Tournaments</a>
                        <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] == 'user'): ?>
                            <a href="create_team.php" class="bg-transparent border border-[#8f94fb] text-white px-6 py-3 rounded-lg hover:bg-[#8f94fb] transition-colors">
                                Create Team
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="md:w-1/2">
                    <img src="https://storage.googleapis.com/workspace-0f70711f-8b4e-4d94-86f1-2a93ccde5887/image/5a3ff2a5-0d6c-4a8f-9c1e-7d32d6c6d1a7.png" alt="BGMI Tournament" class="rounded-lg shadow-2xl mx-auto">
                </div>
            </div>
        </div>
    </section>

    <!-- Tournaments Section -->
    <section id="tournaments" class="py-20 bg-gray-900">
        <div class="container mx-auto px-6">
            <h2 class="text-4xl font-bold text-center mb-16 gradient-text">Featured Tournaments</h2>
            
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php
                // Fetch tournaments from database
                $stmt = $pdo->query("SELECT * FROM tournaments ORDER BY date DESC LIMIT 6");
                $tournaments = $stmt->fetchAll();
                
                foreach ($tournaments as $tournament):
                    $statusClass = '';
                    if ($tournament['status'] == 'upcoming') $statusClass = 'bg-blue-900 text-blue-300';
                    else if ($tournament['status'] == 'ongoing') $statusClass = 'bg-green-900 text-green-300';
                    else if ($tournament['status'] == 'completed') $statusClass = 'bg-gray-800 text-gray-300';
                ?>
                <div class="bgmi-card p-6 tournament-card">
                    <div class="flex justify-between items-start mb-4">
                        <span class="px-3 py-1 rounded-full text-sm <?php echo $statusClass; ?>">
                            <?php echo ucfirst($tournament['status']); ?>
                        </span>
                        <span class="text-yellow-400 font-bold">₹<?php echo number_format($tournament['prize_pool'], 2); ?></span>
                    </div>
                    <h3 class="text-2xl font-bold mb-2"><?php echo $tournament['name']; ?></h3>
                    <p class="text-gray-400 mb-4"><?php echo date('F j, Y', strtotime($tournament['date'])); ?> • <?php echo date('g:i A', strtotime($tournament['time'])); ?></p>
                    <div class="flex justify-between items-center mb-6">
                        <span class="text-sm text-gray-400"><?php echo $tournament['registered_teams']; ?>/<?php echo $tournament['max_teams']; ?> Teams</span>
                    </div>
                    <a href="<?php echo isset($_SESSION['user_id']) ? 'register_team.php?tournament_id=' . $tournament['id'] : 'login.php'; ?>" class="btn-primary w-full block text-center">
                        <?php echo isset($_SESSION['user_id']) ? 'Register Now' : 'Login to Register'; ?>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- How It Works Section -->
    <section class="py-20">
        <div class="container mx-auto px-6">
            <h2 class="text-4xl font-bold text-center mb-16 gradient-text">How It Works</h2>
            
            <div class="grid md:grid-cols-3 gap-8">
                <div class="text-center">
                    <div class="bgmi-card p-6 mx-auto w-20 h-20 rounded-full flex items-center justify-center mb-4">
                        <i class="fas fa-user-plus text-3xl gradient-text"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-2">Create Account</h3>
                    <p class="text-gray-400">Register with your BGMI ID and personal details to get started.</p>
                </div>
                
                <div class="text-center">
                    <div class="bgmi-card p-6 mx-auto w-20 h-20 rounded-full flex items-center justify-center mb-4">
                        <i class="fas fa-users text-3xl gradient-text"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-2">Form a Team</h3>
                    <p class="text-gray-400">Create your own team or join an existing one as a player.</p>
                </div>
                
                <div class="text-center">
                    <div class="bgmi-card p-6 mx-auto w-20 h-20 rounded-full flex items-center justify-center mb-4">
                        <i class="fas fa-trophy text-3xl gradient-text"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-2">Join Tournament</h3>
                    <p class="text-gray-400">Register for tournaments and compete for amazing prizes.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Upcoming Matches Section -->
    <section id="matches" class="py-20 bg-gray-900">
        <div class="container mx-auto px-6">
            <h2 class="text-4xl font-bold text-center mb-16 gradient-text">Upcoming Matches</h2>
            
            <div class="bgmi-card p-6 mb-6">
                <div class="flex flex-wrap items-center justify-between">
                    
                    <div class="text-right">
                        <h3 class="text-2xl font-bold mb-1">BGMI Championship Series</h3>
                        <p class="text-gray-400">May 1, 2024 • 15:00 IST</p>
                    </div>
                </div>
            </div>
            
            <div class="grid gap-6">
                <div class="bgmi-card p-6">
                    <div class="flex flex-wrap items-center justify-between">
                        <div class="flex items-center mb-4 md:mb-0">
                            <img src="https://storage.googleapis.com/workspace-0f70711f-8b4e-4d94-86f1-2a93ccde5887/image/caf07968-a4f9-4760-b10d-4f6b37ebfc3b.png" alt="Team Valor" class="w-16 h-16 rounded-full border-2 border-[#4e54c8] mr-4">
                            <div>
                                <h3 class="text-xl font-bold">Team Valor</h3>
                                <p class="text-gray-400">Captain: testuser</p>
                            </div>
                        </div>
                        
                        <div class="text-center mx-4">
                            <div class="text-2xl font-bold gradient-text">VS</div>
                            <p class="text-gray-400">May 1, 2024 • 15:00</p>
                        </div>
                        
                        <div class="flex items-center">
                            <img src="https://storage.googleapis.com/workspace-0f70711f-8b4e-4d94-86f1-2a93ccde5887/image/905c7ca6-6bce-496f-91f8-46eee0afc668.png" alt="Phoenix Rising" class="w-16 h-16 rounded-full border-2 border-[#4e54c8] mr-4">
                            <div>
                                <h3 class="text-xl font-bold">Phoenix Rising</h3>
                                <p class="text-gray-400">Captain: testuser</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="bgmi-card p-6">
                    <div class="flex flex-wrap items-center justify-between">
                        <div class="flex items-center mb-4 md:mb-0">
                            <div class="w-16 h-16 rounded-full bg-gray-800 flex items-center justify-center border-2 border-[#4e54c8] mr-4">
                                <span class="text-xl font-bold">TBD</span>
                            </div>
                            <div>
                                <h3 class="text-xl font-bold">To Be Determined</h3>
                                <p class="text-gray-400">Qualifier Winner</p>
                            </div>
                        </div>
                        
                        <div class="text-center mx-4">
                            <div class="text-2xl font-bold gradient-text">VS</div>
                            <p class="text-gray-400">May 8, 2024 • 18:00</p>
                        </div>
                        
                        <div class="flex items-center">
                            <div class="w-16 h-16 rounded-full bg-gray-800 flex items-center justify-center border-2 border-[#4e54c8] mr-4">
                                <span class="text-xl font-bold">TBD</span>
                            </div>
                            <div>
                                <h3 class="text-xl font-bold">To Be Determined</h3>
                                <p class="text-gray-400">Qualifier Winner</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Teams Section -->
<section id="teams" class="py-20">
    <div class="container mx-auto px-6">
        <h2 class="text-4xl font-bold text-center mb-16 gradient-text">Top Teams</h2>
        
        <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
            <?php
            // Fetch teams from database
            $stmt = $pdo->query("
                SELECT teams.*, users.username as captain_name 
                FROM teams 
                JOIN users ON teams.captain_id = users.id 
                ORDER BY teams.created_at DESC 
                LIMIT 6
            ");
            $teams = $stmt->fetchAll();
            
            foreach ($teams as $team):
            ?>
            <div class="bgmi-card p-6 text-center">
                <?php
                $logoUrl = $team['logo'];
                if (empty($logoUrl)) {
                    $logoUrl = 'https://via.placeholder.com/150?text=' . urlencode($team['name']);
                } elseif (!filter_var($logoUrl, FILTER_VALIDATE_URL) && file_exists($logoUrl)) {
                    // If it's a local file, use it directly
                    $logoUrl = $logoUrl;
                } elseif (!filter_var($logoUrl, FILTER_VALIDATE_URL)) {
                    // If it's not a valid URL and file doesn't exist, use placeholder
                    $logoUrl = 'https://via.placeholder.com/150?text=' . urlencode($team['name']);
                }
                ?>
                <img src="<?php echo $logoUrl; ?>" 
                     alt="<?php echo htmlspecialchars($team['name']); ?>" class="w-24 h-24 rounded-full mx-auto mb-4 border-2 border-[#4e54c8]">
                <h3 class="text-2xl font-bold mb-2"><?php echo htmlspecialchars($team['name']); ?></h3>
                <p class="text-gray-400 mb-4">Captain: <?php echo htmlspecialchars($team['captain_name']); ?></p>
                <a href="team_details.php?id=<?php echo $team['id']; ?>" class="btn-primary">View Team</a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

    <!-- Contact Section -->
    <section id="contact" class="py-20 bg-gray-900">
        <div class="container mx-auto px-6">
            <h2 class="text-4xl font-bold text-center mb-16 gradient-text">Contact Us</h2>
            
            <div class="grid md:grid-cols-2 gap-12">
                <div>
                    <h3 class="text-2xl font-bold mb-6">Get In Touch</h3>
                    <p class="text-gray-400 mb-6">Have questions about tournaments, registrations, or need support? Reach out to our team.</p>
                    
                    <div class="space-y-4">
                        <div class="flex items-start">
                            <div class="bgmi-card p-3 rounded-full mr-4">
                                <i class="fas fa-envelope gradient-text"></i>
                            </div>
                            <div>
                                <h4 class="font-bold">Email</h4>
                                <p class="text-gray-400">support@bgmitournament.com</p>
                            </div>
                        </div>
                        
                        <div class="flex items-start">
                            <div class="bgmi-card p-3 rounded-full mr-4">
                                <i class="fas fa-phone gradient-text"></i>
                            </div>
                            <div>
                                <h4 class="font-bold">Phone</h4>
                                <p class="text-gray-400">+91 9876543210</p>
                            </div>
                        </div>
                        
                        <div class="flex items-start">
                            <div class="bgmi-card p-3 rounded-full mr-4">
                                <i class="fas fa-map-marker-alt gradient-text"></i>
                            </div>
                            <div>
                                <h4 class="font-bold">Address</h4>
                                <p class="text-gray-400">Mumbai, India</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div>
                    <h3 class="text-2xl font-bold mb-6">Send Message</h3>
                    <form>
                        <div class="mb-4">
                            <label class="block text-gray-300 mb-2">Your Name</label>
                            <input type="text" class="w-full p-3 bg-gray-800 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-600" required>
                        </div>
                        
                        <div class="mb-4">
                            <label class="block text-gray-300 mb-2">Your Email</label>
                            <input type="email" class="w-full p-3 bg-gray-800 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-600" required>
                        </div>
                        
                        <div class="mb-4">
                            <label class="block text-gray-300 mb-2">Message</label>
                            <textarea rows="5" class="w-full p-3 bg-gray-800 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-600" required></textarea>
                        </div>
                        
                        <button type="submit" class="btn-primary w-full">Send Message</button>
                        </form>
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
                        <li><a href="#home" class="text-gray-400 hover:text-white">Home</a></li>
                        <li><a href="#tournaments" class="text-gray-400 hover:text-white">Tournaments</a></li>
                        <li><a href="#teams" class="text-gray-400 hover:text-white">Teams</a></li>
                        <li><a href="#matches" class="text-gray-400 hover:text-white">Matches</a></li>
                    </ul>
                </div>
                
                <div>
                    <h4 class="text-lg font-bold mb-4">Support</h4>
                    <ul class="space-y-2">
                        <li><a href="#" class="text-gray-400 hover:text-white">Help Center</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white">FAQ</a></li>
                        <li><a href="#contact" class="text-gray-400 hover:text-white">Contact Us</a></li>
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
                <p class="text-gray-400">© Dev By KRUTIK MACHHI</p>
            </div>
        </div>
    </footer>

    <script>
        // Countdown timer for the next tournament
        function updateCountdown() {
            const tournamentDate = new Date('2024-05-01T15:00:00').getTime();
            const now = new Date().getTime();
            const distance = tournamentDate - now;
            
            const days = Math.floor(distance / (1000 * 60 * 60 * 24));
            const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((distance % (1000 * 60)) / 1000);
            
            document.getElementById("countdown-days").innerText = days.toString().padStart(2, '0');
            document.getElementById("countdown-hours").innerText = hours.toString().padStart(2, '0');
            document.getElementById("countdown-minutes").innerText = minutes.toString().padStart(2, '0');
            document.getElementById("countdown-seconds").innerText = seconds.toString().padStart(2, '0');
        }
        
        setInterval(updateCountdown, 1000);
        updateCountdown();
        
        // Smooth scrolling for navigation links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                
                const targetId = this.getAttribute('href');
                if (targetId === '#') return;
                
                const targetElement = document.querySelector(targetId);
                if (targetElement) {
                    window.scrollTo({
                        top: targetElement.offsetTop - 80,
                        behavior: 'smooth'
                    });
                }
            });
        });
        
        // Mobile menu functionality
        const mobileMenuButton = document.getElementById('mobile-menu-button');
        const mobileMenu = document.getElementById('mobile-menu');
        const closeMenuButton = document.getElementById('close-menu');
        
        function openMobileMenu() {
            mobileMenu.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
        
        function closeMobileMenu() {
            mobileMenu.classList.remove('active');
            document.body.style.overflow = 'auto';
        }
        
        mobileMenuButton.addEventListener('click', openMobileMenu);
        closeMenuButton.addEventListener('click', closeMobileMenu);
        
        // Close menu when clicking outside
        mobileMenu.addEventListener('click', (e) => {
            if (e.target === mobileMenu) {
                closeMobileMenu();
            }
        });
        
        // Close menu on escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeMobileMenu();
            }
        });
    </script>
</body>
</html>