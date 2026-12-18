-- =====================================================================
--  BioCraft : Online Bio-data Creation, Customization and Management
--  Import this file in phpMyAdmin (Import tab). It creates the database
--  "biodata_db", all tables and one demo account.
-- =====================================================================
CREATE DATABASE IF NOT EXISTS biodata_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE biodata_db;

-- 1. Registered users ---------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(100) NOT NULL,
    email         VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,            -- password_hash() output
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_login    DATETIME NULL,
    prev_login    DATETIME NULL                     -- shown as "Last login"
) ENGINE=InnoDB;

-- 2. Bio-data (one user can keep many) ----------------------------------
CREATE TABLE IF NOT EXISTS biodata (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id          INT UNSIGNED NOT NULL,
    title            VARCHAR(100) NOT NULL,
    full_name        VARCHAR(100) NOT NULL,
    headline         VARCHAR(100) NOT NULL DEFAULT '',
    dob              DATE NOT NULL,
    gender           ENUM('Male','Female','Other') NOT NULL,
    phone            VARCHAR(20) NOT NULL,
    email            VARCHAR(150) NOT NULL,
    address          TEXT NOT NULL,
    nationality      VARCHAR(50) NOT NULL DEFAULT '',
    languages        VARCHAR(150) NOT NULL DEFAULT '',
    website          VARCHAR(200) NOT NULL DEFAULT '',
    career_objective TEXT NOT NULL,
    skills           TEXT NOT NULL,
    achievements     TEXT NULL,
    hobbies          VARCHAR(300) NOT NULL DEFAULT '',
    extra_info       TEXT NULL,
    photo_path       VARCHAR(255) NULL,             -- e.g. uploads/ab12.jpg
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_biodata_user (user_id),
    CONSTRAINT fk_biodata_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3. Educational qualifications -----------------------------------------
CREATE TABLE IF NOT EXISTS education (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    biodata_id  INT UNSIGNED NOT NULL,
    degree      VARCHAR(150) NOT NULL,
    institution VARCHAR(200) NOT NULL,
    year_passed VARCHAR(15) NOT NULL,
    score_type  ENUM('CGPA','Percentage') NOT NULL DEFAULT 'CGPA',
    score       DECIMAL(5,2) NULL,
    sort_order  SMALLINT NOT NULL DEFAULT 0,
    CONSTRAINT fk_education_biodata FOREIGN KEY (biodata_id) REFERENCES biodata(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. Projects ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS projects (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    biodata_id   INT UNSIGNED NOT NULL,
    title        VARCHAR(150) NOT NULL,
    technologies VARCHAR(200) NOT NULL DEFAULT '',
    description  TEXT NULL,
    project_link VARCHAR(200) NOT NULL DEFAULT '',
    sort_order   SMALLINT NOT NULL DEFAULT 0,
    CONSTRAINT fk_projects_biodata FOREIGN KEY (biodata_id) REFERENCES biodata(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. Customization preferences (one row per bio-data) -------------------
CREATE TABLE IF NOT EXISTS customization (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    biodata_id    INT UNSIGNED NOT NULL UNIQUE,
    template      VARCHAR(20) NOT NULL DEFAULT 'classic',
    font_family   VARCHAR(30) NOT NULL DEFAULT 'helvetica',
    font_size     TINYINT NOT NULL DEFAULT 11,
    font_color    CHAR(7) NOT NULL DEFAULT '#1f2937',
    bg_color      CHAR(7) NOT NULL DEFAULT '#ffffff',
    accent_color  CHAR(7) NOT NULL DEFAULT '#4f46e5',
    heading_style VARCHAR(20) NOT NULL DEFAULT 'underline',
    text_align    VARCHAR(10) NOT NULL DEFAULT 'left',
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_custom_biodata FOREIGN KEY (biodata_id) REFERENCES biodata(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Demo account  ->  email: demo@biocraft.test   password: Demo@1234
-- ---------------------------------------------------------------------
INSERT INTO users (id, full_name, email, password_hash, created_at)
SELECT 1, 'Demo Student', 'demo@biocraft.test', '$2y$10$pSYXL/JRfgZvgxMsakMrzuGsGtjtMwbqJ7/9b95LkbR9vG5k1rAri', NOW()
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'demo@biocraft.test');

INSERT INTO biodata (id, user_id, title, full_name, headline, dob, gender, phone, email, address, nationality, languages, website, career_objective, skills, achievements, hobbies, extra_info)
SELECT 1, 1, 'Software Developer Bio-data', 'Aarav Sharma', 'B.E. Computer Science Student', '2004-08-15', 'Male', '9876543210', 'aarav.sharma@example.com',
 '12, Lake View Road, Whitefield\nBengaluru, Karnataka - 560066', 'Indian', 'English, Hindi, Kannada', 'https://github.com/aarav-demo',
 'Motivated computer science student seeking a software development internship where I can apply my knowledge of web technologies and databases to build reliable, user-friendly applications.',
 'PHP, MySQL, JavaScript, jQuery, HTML5, CSS3, Python, Git, Problem Solving',
 'Secured 2nd place in the college hackathon 2025\nCompleted Web Development certification course\nCollege coding club core member',
 'Chess, Photography, Cycling, Blogging', 'Available for internships from January 2027.'
WHERE NOT EXISTS (SELECT 1 FROM biodata WHERE id = 1);

INSERT INTO education (biodata_id, degree, institution, year_passed, score_type, score, sort_order)
SELECT 1, 'B.E. in Computer Science & Engineering', 'East Point College of Engineering & Technology', '2023-2027', 'CGPA', 8.60, 0
WHERE EXISTS (SELECT 1 FROM biodata WHERE id = 1) AND NOT EXISTS (SELECT 1 FROM education WHERE biodata_id = 1);
INSERT INTO education (biodata_id, degree, institution, year_passed, score_type, score, sort_order)
SELECT 1, 'Pre-University (PCMC)', 'Vidya Mandir PU College', '2023', 'Percentage', 91.50, 1
WHERE EXISTS (SELECT 1 FROM biodata WHERE id = 1) AND (SELECT COUNT(*) FROM education WHERE biodata_id = 1) = 1;
INSERT INTO education (biodata_id, degree, institution, year_passed, score_type, score, sort_order)
SELECT 1, 'SSLC (Class X)', 'National Public School', '2021', 'Percentage', 95.20, 2
WHERE EXISTS (SELECT 1 FROM biodata WHERE id = 1) AND (SELECT COUNT(*) FROM education WHERE biodata_id = 1) = 2;

INSERT INTO projects (biodata_id, title, technologies, description, project_link, sort_order)
SELECT 1, 'Online Bio-data Builder', 'PHP, MySQL, jQuery, Dompdf', 'Web application to create, customize and download bio-data as PDF with live preview and secure per-user access.', '', 0
WHERE EXISTS (SELECT 1 FROM biodata WHERE id = 1) AND NOT EXISTS (SELECT 1 FROM projects WHERE biodata_id = 1);
INSERT INTO projects (biodata_id, title, technologies, description, project_link, sort_order)
SELECT 1, 'College Cutoff Chatbot', 'Python, NLP, SQL', 'AI chatbot that recommends colleges from previous-year cutoff data.', '', 1
WHERE EXISTS (SELECT 1 FROM biodata WHERE id = 1) AND (SELECT COUNT(*) FROM projects WHERE biodata_id = 1) = 1;

INSERT INTO customization (biodata_id) SELECT 1 WHERE EXISTS (SELECT 1 FROM biodata WHERE id = 1)
 AND NOT EXISTS (SELECT 1 FROM customization WHERE biodata_id = 1);
