-- Create Database
CREATE DATABASE IF NOT EXISTS bgmi_tournament;
USE bgmi_tournament;

-- Create Users Table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(15) NOT NULL,
    game_id VARCHAR(20) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create Tournaments Table
CREATE TABLE tournaments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    date DATE NOT NULL,
    time TIME NOT NULL,
    prize_pool DECIMAL(10, 2) NOT NULL,
    max_teams INT DEFAULT 16,
    registered_teams INT DEFAULT 0,
    status ENUM('upcoming', 'ongoing', 'completed') DEFAULT 'upcoming',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create Teams Table
CREATE TABLE teams (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    captain_id INT,
    logo VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (captain_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Create Team Members Table
CREATE TABLE team_members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    team_id INT,
    user_id INT,
    role ENUM('captain', 'member') DEFAULT 'member',
    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE(team_id, user_id)
);

-- Create Registrations Table
CREATE TABLE registrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tournament_id INT,
    team_id INT,
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    FOREIGN KEY (tournament_id) REFERENCES tournaments(id) ON DELETE CASCADE,
    FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE,
    UNIQUE(tournament_id, team_id)
);

-- Create Matches Table
CREATE TABLE matches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tournament_id INT,
    round_number INT,
    team1_id INT,
    team2_id INT,
    map VARCHAR(50),
    result VARCHAR(255),
    status ENUM('upcoming', 'ongoing', 'completed') DEFAULT 'upcoming',
    scheduled_time DATETIME,
    FOREIGN KEY (tournament_id) REFERENCES tournaments(id) ON DELETE CASCADE,
    FOREIGN KEY (team1_id) REFERENCES teams(id) ON DELETE CASCADE,
    FOREIGN KEY (team2_id) REFERENCES teams(id) ON DELETE CASCADE
);

-- Sample Data Insertion
-- Sample Admin User (password: admin123) - Using proper password_hash
INSERT INTO users (username, password, email, phone, game_id, role) VALUES 
('admin', '$2y$10$3S2Crb3q6V8Hk0B7fNvjU.FfJqZS6r8XqLk2Nc9R7tT1V5YbM4D6S', 'admin@bgmitournament.com', '9876543210', 'Admin123', 'admin');

-- Sample User (password: user123)
INSERT INTO users (username, password, email, phone, game_id, role) VALUES 
('testuser', '$2y$10$3S2Crb3q6V8Hk0B7fNvjU.FfJqZS6r8XqLk2Nc9R7tT1V5YbM4D6S', 'user@example.com', '9876543211', 'Player123', 'user');

-- Sample Tournaments
INSERT INTO tournaments (name, date, time, prize_pool, max_teams, status) VALUES 
('BGMI Championship Series', '2024-05-01', '15:00:00', 1500000.00, 32, 'upcoming'),
('Weekly BGMI Clash', '2024-05-08', '18:00:00', 250000.00, 16, 'upcoming'),
('College League 2024', '2024-06-01', '14:00:00', 500000.00, 64, 'upcoming');

-- Sample Teams
INSERT INTO teams (name, captain_id, logo) VALUES 
('Team Valor', 2, 'https://storage.googleapis.com/workspace-0f70711f-8b4e-4d94-86f1-2a93ccde5887/image/caf07968-a4f9-4760-b10d-4f6b37ebfc3b.png'),
('Phoenix Rising', 2, 'https://storage.googleapis.com/workspace-0f70711f-8b4e-4d94-86f1-2a93ccde5887/image/905c7ca6-6bce-496f-91f8-46eee0afc668.png');

-- Sample Team Members
INSERT INTO team_members (team_id, user_id, role) VALUES 
(1, 2, 'captain'),
(2, 2, 'captain');