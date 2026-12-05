SET NAMES utf8mb4;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) NOT NULL UNIQUE,
    username VARCHAR(50) NOT NULL UNIQUE,
    display_name VARCHAR(50) DEFAULT NULL,
    password_hash VARCHAR(255) NOT NULL,
    avatar VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE games (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    genre VARCHAR(50),
    description TEXT,
    release_year INT,
    image VARCHAR(255) DEFAULT NULL
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE ratings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    game_id INT NOT NULL,
    score INT NOT NULL CHECK (score BETWEEN 1 AND 10),
    is_favorite BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_game (user_id, game_id)
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE sessions (
    id VARCHAR(128) NOT NULL PRIMARY KEY,
    data TEXT NOT NULL,
    last_accessed TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX (last_accessed)
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE user_files (
    id INT AUTO_INCREMENT PRIMARY KEY, 
    user_id INT, 
    filename VARCHAR(255));

INSERT INTO users (email, username, display_name, password_hash, avatar) VALUES
    ('gamer@example.com', 'gamer_pro3000', 'Gamer Pro', '$2y$12$V/R3Xcq8EfiDcM0SAUZ7/uCNd93/31JvkQhMYFmxfXVhEsq6q80nm', NULL),
    ('casual@example.com', 'casual_player', 'Casual', '$2y$12$V/R3Xcq8EfiDcM0SAUZ7/uCNd93/31JvkQhMYFmxfXVhEsq6q80nm', NULL);

INSERT INTO games (title, genre, description, release_year, image) VALUES
    ('The Witcher 3', 'RPG', 'Шевелись Плотва', 2015, 'witcher3.jpg'),
    ('Cyberpunk 2077', 'RPG', 'Баги пофикшены ура', 2020, 'cyberpunk2077.jpg'),
    ('Hades', 'Roguelike', 'Бей бей убивай', 2020, 'hades.jpg'),
    ('Stardew Valley', 'Life Simulator', 'Точно не симулятор свиданий', 2016, 'stardewvalley.jpg'),
    ('The Binding of Isaac', 'Roguelike', 'Бегает по подвалу и плачет', 2011, 'isaac.jpg'),
	('Dark Souls', 'Souls-like', 'Умри. Возродись. Умри снова.', 2011, 'darksouls.jpg'),
	('Skyrim', 'RPG', 'Ты проснулся!', 2011, 'skyrim.jpg'),
	('Hollow Knight', 'Metroidvania', 'А мне честно нравится', 2017, 'hollowknight.jpg'),
	('Celeste', 'Platformer', 'Заствили проходить на геймдизе', 2018, 'celeste.jpg'),
	('Slay the Spire', 'Card Game', 'Крутая игрушка', 2017, 'slaythespire.jpg'),
	('Civilization VI', 'Strategy', 'Ох господи', 2016, 'civ6.jpg'),
	('Minecraft', 'Sandbox', 'Хихихи кубики', 2011, 'minecraft.jpg'),
	('Portal 2', 'Puzzle', 'Торт — положь', 2011, 'portal2.jpg'),
	('Undertale', 'RPG', 'База', 2015, 'undertale.jpg'),
	('Dead Cells', 'Roguelike', 'Не играла не шарю', 2018, 'deadcells.jpg');
	
INSERT INTO ratings (user_id, game_id, score, is_favorite) VALUES
    (1, 1, 10, TRUE),
    (1, 2, 6, FALSE),
    (1, 3, 9, TRUE),
    (2, 1, 8, TRUE),
    (2, 4, 10, TRUE);

