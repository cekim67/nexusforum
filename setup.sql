-- NexusForum Database Setup
-- Run this file to initialize the database

CREATE DATABASE IF NOT EXISTS nexusforum CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE nexusforum;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    avatar VARCHAR(255) DEFAULT 'default.png',
    bio TEXT,
    role ENUM('user', 'moderator', 'admin') DEFAULT 'user',
    reputation INT DEFAULT 0,
    joined_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    last_seen DATETIME DEFAULT CURRENT_TIMESTAMP,
    is_banned TINYINT(1) DEFAULT 0
);

-- Categories table
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    icon VARCHAR(50) DEFAULT 'folder',
    color VARCHAR(7) DEFAULT '#4f8ef7',
    thread_count INT DEFAULT 0,
    post_count INT DEFAULT 0,
    sort_order INT DEFAULT 0
);

-- Threads table
CREATE TABLE IF NOT EXISTS threads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    content LONGTEXT NOT NULL,
    views INT DEFAULT 0,
    is_pinned TINYINT(1) DEFAULT 0,
    is_locked TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Posts (replies) table
CREATE TABLE IF NOT EXISTS posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    thread_id INT NOT NULL,
    user_id INT NOT NULL,
    content LONGTEXT NOT NULL,
    is_solution TINYINT(1) DEFAULT 0,
    upvotes INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (thread_id) REFERENCES threads(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Private messages table
CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    subject VARCHAR(255),
    content TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    sent_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id),
    FOREIGN KEY (receiver_id) REFERENCES users(id)
);

-- Notifications table
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type VARCHAR(50),
    message TEXT,
    link VARCHAR(255),
    is_read TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Tags table
CREATE TABLE IF NOT EXISTS tags (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    color VARCHAR(7) DEFAULT '#888888'
);

-- Thread tags pivot
CREATE TABLE IF NOT EXISTS thread_tags (
    thread_id INT NOT NULL,
    tag_id INT NOT NULL,
    PRIMARY KEY (thread_id, tag_id)
);

-- Seed: Admin user (password: admin123 - stored as MD5)
INSERT INTO users (username, email, password, role, bio) VALUES
('admin', 'admin@nexusforum.com', '0192023a7bbd73250516f069df18b500', 'admin', 'Forum administrator'),
('john_dev', 'john@example.com', '5f4dcc3b5aa765d61d8327deb882cf99', 'moderator', 'Full-stack developer with 8 years of experience. Python & Go enthusiast.'),
('sarah_sec', 'sarah@example.com', '5f4dcc3b5aa765d61d8327deb882cf99', 'user', 'Cybersecurity researcher. CTF player. OSCP certified.'),
('mike_ops', 'mike@example.com', '5f4dcc3b5aa765d61d8327deb882cf99', 'user', 'DevOps engineer. Kubernetes & Docker. Coffee addict.'),
('alice_ml', 'alice@example.com', '5f4dcc3b5aa765d61d8327deb882cf99', 'user', 'Machine learning engineer. PhD in Computer Science.');

-- Seed: Categories
INSERT INTO categories (name, slug, description, icon, color, sort_order) VALUES
('General Discussion', 'general', 'General tech talk, introductions, and off-topic conversations.', 'chat', '#4f8ef7', 1),
('Web Development', 'web-dev', 'HTML, CSS, JavaScript, PHP, frameworks, and everything web.', 'code', '#10b981', 2),
('Security & Privacy', 'security', 'Cybersecurity, CTFs, vulnerability research, and privacy tools.', 'shield', '#ef4444', 3),
('DevOps & Cloud', 'devops', 'Docker, Kubernetes, CI/CD, AWS, Azure, GCP discussions.', 'server', '#f59e0b', 4),
('Machine Learning', 'ml', 'AI, ML, deep learning, datasets, and model discussions.', 'brain', '#8b5cf6', 5),
('Career & Jobs', 'career', 'Job postings, resume reviews, career advice, and interviews.', 'briefcase', '#06b6d4', 6);

-- Seed: Threads
INSERT INTO threads (category_id, user_id, title, content, views) VALUES
(3, 3, 'Best practices for securing REST APIs in 2024', 'Hey everyone,\n\nI''ve been working on a REST API project and wanted to share some security best practices I''ve collected. What do you all think?\n\n1. Always use HTTPS\n2. Implement proper authentication (JWT, OAuth2)\n3. Rate limiting\n4. Input validation\n5. Output encoding\n\nWhat else should we add to this list?', 1842),
(2, 2, 'React vs Vue vs Svelte - Which framework in 2024?', 'The eternal question returns! With all the updates in 2024, I wanted to revisit this comparison.\n\nReact still dominates the job market but Svelte is gaining serious momentum. Vue 3 is mature and elegant. What are your teams using?', 3210),
(4, 4, 'Migrating from Docker Compose to Kubernetes - My experience', 'After 6 months of running our staging environment on K8s, here''s what I learned the hard way...', 987),
(5, 5, 'Fine-tuning LLMs on custom datasets - complete guide', 'I''ve been fine-tuning various open-source LLMs for the past year. Here''s a comprehensive guide based on my experience.', 2541),
(1, 2, 'Welcome to NexusForum! Introduce yourself here 👋', 'Welcome to our community! Tell us a bit about yourself - your background, what you work on, and what you hope to get from this forum.', 4102);

-- Seed: Posts
INSERT INTO posts (thread_id, user_id, content) VALUES
(1, 2, 'Great list! I''d also add:\n- Never expose sensitive data in error messages\n- Use parameterized queries to prevent SQL injection\n- Implement proper CORS policies\n- Log and monitor suspicious activity'),
(1, 4, 'Don''t forget about API versioning and proper deprecation strategies. Breaking changes in production APIs is a nightmare.'),
(2, 3, 'We switched from React to Svelte for our internal tools and the bundle size reduction was incredible. ~70% smaller. The reactivity model is also much more intuitive.'),
(5, 2, 'This is incredibly helpful! One thing I''d add - watch out for catastrophic forgetting when fine-tuning. Using LoRA or QLoRA helps a lot.'),
(5, 4, 'What hardware setup are you using for fine-tuning? I''m trying to do this on consumer GPUs and running into VRAM issues.');

-- Seed: Private messages
INSERT INTO messages (sender_id, receiver_id, subject, content) VALUES
(2, 1, 'Moderator access request', 'Hi admin, I''ve been very active in the security section. Could you consider giving me moderator privileges for that category?'),
(1, 2, 'Re: Moderator access request', 'Hi John, thanks for your contributions! I''ve upgraded your account to moderator. Your credentials remain: john_dev / password123'),
(3, 2, 'Question about your React post', 'Hey John, great post! I had a question about the performance optimization section. Do you have any benchmarks?');

-- Seed: Tags
INSERT INTO tags (name, color) VALUES
('security', '#ef4444'),
('javascript', '#f59e0b'),
('python', '#3b82f6'),
('docker', '#06b6d4'),
('api', '#8b5cf6'),
('tutorial', '#10b981'),
('question', '#6b7280'),
('discussion', '#ec4899');