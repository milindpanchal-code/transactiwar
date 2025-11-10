CREATE DATABASE IF NOT EXISTS transactiwar;
USE transactiwar;

CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    balance DECIMAL(10,2) DEFAULT 100.00,
    profile_image VARCHAR(255) DEFAULT 'default.jpg',
    bio TEXT DEFAULT NULL
);

CREATE TABLE transactions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    comment TEXT DEFAULT NULL,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT DEFAULT NULL,
    action VARCHAR(255) NOT NULL,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ip_address VARCHAR(50) NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Insert default users
INSERT INTO users (username, email, password, balance, profile_image, bio) VALUES
('Alice', 'alice@example.com', 'password_hash', 100.00, 'default.jpg', 'A creative thinker and problem solver.'),
('Bob', 'bob@example.com', 'password_hash', 100.00, 'default.jpg', 'Loves coding and exploring new technologies.'),
('Charlie', 'charlie@example.com', 'password_hash', 100.00, 'default.jpg', 'A passionate developer.'),
('David', 'david@example.com', 'password_hash', 100.00, 'default.jpg', 'Enjoys working on open-source projects.'),
('Eve', 'eve@example.com', 'password_hash', 100.00, 'default.jpg', 'Security enthusiast and ethical hacker.'),
('Frank', 'frank@example.com', 'password_hash', 100.00, 'default.jpg', 'A tech lover who enjoys problem-solving.'),
('Grace', 'grace@example.com', 'password_hash', 100.00, 'default.jpg', 'Web designer with a keen eye for aesthetics.'),
('Hank', 'hank@example.com', 'password_hash', 100.00, 'default.jpg', 'Machine learning and AI researcher.'),
('Ivy', 'ivy@example.com', 'password_hash', 100.00, 'default.jpg', 'Enjoys cybersecurity and ethical hacking.'),
('Jack', 'jack@example.com', 'password_hash', 100.00, 'default.jpg', 'Database expert and backend developer.'),
('Karen', 'karen@example.com', 'password_hash', 100.00, 'default.jpg', 'Loves working on UI/UX design.'),
('Leo', 'leo@example.com', 'password_hash', 100.00, 'default.jpg', 'Mobile app developer and software engineer.'),
('Mona', 'mona@example.com', 'password_hash', 100.00, 'default.jpg', 'Blockchain and fintech enthusiast.'),
('Nate', 'nate@example.com', 'password_hash', 100.00, 'default.jpg', 'Enjoys working with cloud computing technologies.'),
('Olivia', 'olivia@example.com', 'password_hash', 100.00, 'default.jpg', 'Data scientist and analytics expert.');

