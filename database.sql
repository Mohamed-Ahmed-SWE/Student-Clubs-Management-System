-- Student Clubs Management System: database tables and sample data.
-- Import this file in phpMyAdmin, or run: mysql -u root < database.sql
--
-- To make the first admin, register on the site, then run (with your own email):
-- UPDATE register SET role = 'admin' WHERE email = 'you@example.com';

CREATE DATABASE IF NOT EXISTS test CHARACTER SET utf8mb4;
USE test;

CREATE TABLE register (
    id INT AUTO_INCREMENT PRIMARY KEY,
    firstName VARCHAR(255) NOT NULL,
    lastName VARCHAR(255) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'user'
);

CREATE TABLE clubs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    category VARCHAR(255) NOT NULL,
    contact_email VARCHAR(255) NOT NULL
);

CREATE TABLE events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    club_id INT NOT NULL,
    category VARCHAR(255) NOT NULL,
    max_capacity INT NOT NULL,
    event_date DATE NOT NULL,
    event_start_time TIME NOT NULL,
    event_end_time TIME NOT NULL,
    FOREIGN KEY (club_id) REFERENCES clubs(id) ON DELETE CASCADE
);

CREATE TABLE club_memberships (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    club_id INT NOT NULL,
    member_role VARCHAR(50) NOT NULL DEFAULT 'Member',
    UNIQUE KEY one_membership (user_id, club_id),
    FOREIGN KEY (user_id) REFERENCES register(id) ON DELETE CASCADE,
    FOREIGN KEY (club_id) REFERENCES clubs(id) ON DELETE CASCADE
);

CREATE TABLE event_registrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    event_id INT NOT NULL,
    UNIQUE KEY one_registration (user_id, event_id),
    FOREIGN KEY (user_id) REFERENCES register(id) ON DELETE CASCADE,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
);

CREATE TABLE login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    account CHAR(64) NOT NULL,
    attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX recent_attempts (account, attempted_at)
);

INSERT INTO clubs (name, description, category, contact_email) VALUES
('Coding Club', 'Weekly programming sessions.', 'Technology', 'coding@example.com'),
('Photography Club', 'Photo walks and editing.', 'Arts', 'photo@example.com');

INSERT INTO events (name, description, club_id, category, max_capacity, event_date, event_start_time, event_end_time) VALUES
('Web Workshop', 'Build a web page.', 1, 'Workshop', 20, DATE_ADD(CURDATE(), INTERVAL 30 DAY), '10:00', '12:00'),
('Photo Walk', 'City photos.', 2, 'Trip', 10, DATE_SUB(CURDATE(), INTERVAL 30 DAY), '09:00', '11:00');

-- Sample students, so the member and participant pages are not empty. '!' is not a valid password, so nobody can log in as them.
INSERT INTO register (firstName, lastName, email, password) VALUES
('Lina', 'Samir', 'lina@example.com', '!'),
('Karim', 'Nabil', 'karim@example.com', '!'),
('Nour', 'Tarek', 'nour@example.com', '!');

INSERT INTO club_memberships (user_id, club_id, member_role) VALUES
(1, 1, 'President'), (2, 1, 'Member'), (2, 2, 'President'), (3, 2, 'Member');

INSERT INTO event_registrations (user_id, event_id) VALUES (1, 1), (2, 1), (3, 2);
