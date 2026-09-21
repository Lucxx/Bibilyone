-- CREATE DATABASE IF NOT EXISTS bibilione;

-- USE bibilione;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(255) NOT NULL,
    description TEXT,
    cover_url VARCHAR(255),
    genre VARCHAR(100),
    published_year INT,
    user_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
);

-- Seed
INSERT INTO
    books (
        title,
        author,
        genre,
        published_year,
        description,
        cover_url
    )
VALUES (
        'Le Petit Prince',
        'Antoine de Saint-Exupéry',
        'Conte',
        1943,
        'Un pilote d''avion tombe en panne dans le désert du Sahara et rencontre un jeune garçon venu d''une autre planète.',
        'https://covers.openlibrary.org/b/id/14580348-L.jpg'
    ),
    (
        '1984',
        'George Orwell',
        'Science-fiction',
        1949,
        'Une histoire dystopique set dans un monde totalitaire surveillé par Big Brother.',
        'https://covers.openlibrary.org/b/id/14601444-L.jpg'
    ),
    (
        'L''Étranger',
        'Albert Camus',
        'Roman',
        1942,
        'L''histoire de Meursault, un homme indifférent au monde et à sa propre existence.',
        'https://covers.openlibrary.org/b/id/8268800-L.jpg'
    ),
    (
        'Harry Potter à l''école des sorciers',
        'J.K. Rowling',
        'Fantastique',
        1997,
        'Un jeune orphelin découvre qu''il est un sorcier et rejoint l''école de Poudlard.',
        'https://covers.openlibrary.org/b/id/10521270-L.jpg'
    ),
    (
        'Les Misérables',
        'Victor Hugo',
        'Roman historique',
        1862,
        'Une fresque sociale et historique suivant la vie de Jean Valjean.',
        'https://covers.openlibrary.org/b/id/7288607-L.jpg'
    );

CREATE TABLE IF NOT EXISTS ratings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    book_id INT NOT NULL,
    rating TINYINT NOT NULL CHECK (
        rating >= 1
        AND rating <= 5
    ),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books (id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_book_rating (user_id, book_id)
);

CREATE TABLE IF NOT EXISTS comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    book_id INT NOT NULL,
    comment TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books (id) ON DELETE CASCADE
);

-- Add role to users if it doesn't exist (using a procedure to handle idempotency in pure SQL is hard, so we just run the ALTER and ignore error if exists, or better, we just blindly add it for this artifact)
-- Since we can't easily check column existence in a simple script without stored procs, we will assume this is the first run of this update.
-- However, to make it re-runnable without erroring if column exists, we can't easily do "IF NOT EXISTS" for columns in MySQL 5.7/8.0 without complex syntax.
-- For this environment, I will just append the commands. If they fail because column exists, I'll handle it.

-- ALTER TABLE users ADD COLUMN role ENUM('member', 'librarian', 'admin') DEFAULT 'member';
-- ALTER TABLE books ADD COLUMN stock INT DEFAULT 1;

CREATE TABLE IF NOT EXISTS reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    book_id INT NOT NULL,
    status ENUM (
        'pending',
        'validated',
        'cancelled',
        'returned'
    ) DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books (id) ON DELETE CASCADE
);