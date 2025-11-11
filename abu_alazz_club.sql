-- إنشاء قاعدة البيانات
CREATE DATABASE IF NOT EXISTS abu_alazz_club 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE abu_alazz_club;

-- 1. جداول اللغة أولاً
CREATE TABLE languages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(2) NOT NULL UNIQUE COMMENT 'رمز اللغة (ar, fr, en)',
    name VARCHAR(50) NOT NULL COMMENT 'اسم اللغة',
    native_name VARCHAR(50) NOT NULL COMMENT 'اسم اللغة باللغة الأصلية',
    direction ENUM('rtl', 'ltr') DEFAULT 'ltr' COMMENT 'اتجاه النص',
    is_default BOOLEAN DEFAULT FALSE COMMENT 'اللغة الافتراضية',
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO languages (code, name, native_name, direction, is_default, status) VALUES
('ar', 'Arabic', 'العربية', 'rtl', TRUE, 'active'),
('fr', 'French', 'Français', 'ltr', FALSE, 'active'),
('en', 'English', 'English', 'ltr', FALSE, 'active');

CREATE TABLE translations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    language_code VARCHAR(2) NOT NULL COMMENT 'رمز اللغة',
    translation_key VARCHAR(100) NOT NULL COMMENT 'مفتاح الترجمة',
    translation_value TEXT NOT NULL COMMENT 'قيمة الترجمة',
    category VARCHAR(50) DEFAULT 'general' COMMENT 'فئة الترجمة',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (language_code) REFERENCES languages(code) ON DELETE CASCADE,
    UNIQUE KEY unique_translation (language_code, translation_key)
);

CREATE INDEX idx_translation_key ON translations(translation_key);
CREATE INDEX idx_translation_category ON translations(category);

-- 2. جداول المستخدمين والصلاحيات
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    age INT,
    gender ENUM('male', 'female') DEFAULT 'male',
    education_level ENUM('middle_school', 'high_school', 'bachelor', 'master', 'phd'),
    role ENUM('admin', 'instructor', 'student') DEFAULT 'student',
    status ENUM('pending', 'active', 'suspended', 'inactive') DEFAULT 'pending',
    profile_image VARCHAR(255) DEFAULT 'default-avatar.png',
    email_verified BOOLEAN DEFAULT FALSE,
    email_verified_at DATETIME NULL,
    verification_token VARCHAR(100),
    reset_token VARCHAR(100),
    reset_token_expires DATETIME,
    remember_token VARCHAR(64) NULL,
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE user_activities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    activity_type ENUM('login', 'logout', 'password_change', 'profile_update', 'course_enrollment', 'project_submission') NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE user_permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    permission VARCHAR(50) NOT NULL COMMENT 'مثل: manage_users, manage_courses, etc.',
    granted BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_permission (user_id, permission)
);

-- 3. جداول tokens للتحقق والتذكر
CREATE TABLE user_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token VARCHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_token (token),
    INDEX idx_user_id (user_id)
);

CREATE TABLE email_verifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token VARCHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_token (token)
);

CREATE TABLE password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) NOT NULL,
    token VARCHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_token (token),
    INDEX idx_email (email)
);

-- 4. جداول الدورات التعليمية
CREATE TABLE courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    short_description TEXT,
    category ENUM('programming', 'electronics', 'microcontrollers', 'ai', 'iot', 'robotics', 'web_development', 'mobile_apps', 'data_science', 'cyber_security') NOT NULL,
    level ENUM('beginner', 'intermediate', 'advanced') DEFAULT 'beginner',
    duration INT NOT NULL COMMENT 'المدة بالأشهر',
    price DECIMAL(10,2) DEFAULT 0.00,
    instructor_id INT NOT NULL,
    max_students INT DEFAULT 20,
    start_date DATE,
    end_date DATE,
    remote_option BOOLEAN DEFAULT TRUE,
    image VARCHAR(255),
    requirements TEXT,
    learning_outcomes TEXT,
    status ENUM('draft', 'published', 'archived') DEFAULT 'draft',
    featured BOOLEAN DEFAULT FALSE,
    views INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (instructor_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE course_content (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    week_number INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    content_type ENUM('lecture', 'practice', 'assignment', 'project', 'exam') DEFAULT 'lecture',
    materials TEXT COMMENT 'المواد التعليمية (روابط أو أسماء ملفات)',
    duration_minutes INT,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

CREATE TABLE course_registrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    course_id INT NOT NULL,
    registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'approved', 'rejected', 'completed', 'dropped') DEFAULT 'pending',
    progress_percentage INT DEFAULT 0,
    final_grade DECIMAL(5,2),
    certificate_issued BOOLEAN DEFAULT FALSE,
    certificate_id VARCHAR(100),
    completed_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    UNIQUE KEY unique_course_registration (user_id, course_id)
);

CREATE TABLE course_reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    user_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE course_progress (
    id INT AUTO_INCREMENT PRIMARY KEY,
    registration_id INT NOT NULL,
    content_id INT NOT NULL,
    completed BOOLEAN DEFAULT FALSE,
    completed_at DATETIME,
    score DECIMAL(5,2),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (registration_id) REFERENCES course_registrations(id) ON DELETE CASCADE,
    FOREIGN KEY (content_id) REFERENCES course_content(id) ON DELETE CASCADE,
    UNIQUE KEY unique_progress (registration_id, content_id)
);

-- 5. جداول المشاريع
CREATE TABLE projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    category ENUM('ai', 'robotics', 'iot', 'programming', 'electronics', 'web_development', 'mobile_apps', 'data_science') NOT NULL,
    created_by INT NOT NULL,
    image_url VARCHAR(255),
    video_url VARCHAR(255),
    github_url VARCHAR(255),
    live_demo_url VARCHAR(255),
    technologies TEXT COMMENT 'التقنيات المستخدمة (مفصولة بفواصل)',
    status ENUM('draft', 'published', 'archived') DEFAULT 'draft',
    featured BOOLEAN DEFAULT FALSE,
    views INT DEFAULT 0,
    likes INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE project_technologies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    technology VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    UNIQUE KEY unique_project_technology (project_id, technology)
);

CREATE TABLE project_likes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_project_like (project_id, user_id)
);

CREATE TABLE project_comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    user_id INT NOT NULL,
    comment TEXT NOT NULL,
    parent_id INT DEFAULT NULL COMMENT 'للردود على التعليقات',
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_id) REFERENCES project_comments(id) ON DELETE CASCADE
);

-- 6. جداول الفعاليات
CREATE TABLE events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    event_type ENUM('local', 'state', 'national', 'international') DEFAULT 'local',
    event_date DATE NOT NULL,
    event_time TIME,
    end_date DATE,
    end_time TIME,
    location VARCHAR(255) NOT NULL,
    address TEXT,
    organizer VARCHAR(100),
    image_url VARCHAR(255),
    max_attendees INT DEFAULT 0 COMMENT '0 يعني لا يوجد حد',
    registration_required BOOLEAN DEFAULT FALSE,
    registration_deadline DATETIME,
    status ENUM('draft', 'published', 'cancelled', 'completed') DEFAULT 'draft',
    featured BOOLEAN DEFAULT FALSE,
    views INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE event_registrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_id INT NOT NULL,
    user_id INT NOT NULL,
    registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'confirmed', 'attended', 'cancelled') DEFAULT 'pending',
    attendance_confirmed BOOLEAN DEFAULT FALSE,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_event_registration (event_id, user_id)
);

CREATE TABLE event_speakers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    title VARCHAR(100),
    organization VARCHAR(100),
    bio TEXT,
    image_url VARCHAR(255),
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
);

-- 7. جداول الأخبار
CREATE TABLE news (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    content LONGTEXT NOT NULL,
    excerpt TEXT,
    category ENUM('general', 'courses', 'events', 'projects', 'announcements', 'achievements') DEFAULT 'general',
    author_id INT NOT NULL,
    image_url VARCHAR(255),
    image_caption VARCHAR(255),
    tags TEXT COMMENT 'الكلمات المفتاحية (مفصولة بفواصل)',
    is_urgent BOOLEAN DEFAULT FALSE,
    is_featured BOOLEAN DEFAULT FALSE,
    status ENUM('draft', 'published', 'archived') DEFAULT 'draft',
    views INT DEFAULT 0,
    likes INT DEFAULT 0,
    published_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE news_tags (
    id INT AUTO_INCREMENT PRIMARY KEY,
    news_id INT NOT NULL,
    tag VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (news_id) REFERENCES news(id) ON DELETE CASCADE,
    UNIQUE KEY unique_news_tag (news_id, tag)
);

CREATE TABLE news_likes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    news_id INT NOT NULL,
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (news_id) REFERENCES news(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_news_like (news_id, user_id)
);

CREATE TABLE news_comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    news_id INT NOT NULL,
    user_id INT NOT NULL,
    comment TEXT NOT NULL,
    parent_id INT DEFAULT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (news_id) REFERENCES news(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_id) REFERENCES news_comments(id) ON DELETE CASCADE
);

-- 8. جداول الاتصال والاشتراكات
CREATE TABLE contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    status ENUM('new', 'read', 'replied', 'archived') DEFAULT 'new',
    replied_at DATETIME,
    reply_message TEXT,
    replied_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (replied_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE subscribers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) NOT NULL UNIQUE,
    name VARCHAR(100),
    status ENUM('active', 'inactive', 'unsubscribed') DEFAULT 'active',
    subscribed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    unsubscribed_at DATETIME,
    language_code VARCHAR(2) DEFAULT 'ar',
    FOREIGN KEY (language_code) REFERENCES languages(code) ON DELETE SET NULL
);

CREATE TABLE newsletter_campaigns (
    id INT AUTO_INCREMENT PRIMARY KEY,
    subject VARCHAR(200) NOT NULL,
    content LONGTEXT NOT NULL,
    language_code VARCHAR(2) NOT NULL,
    sent_to INT DEFAULT 0 COMMENT 'عدد المرسل إليهم',
    opened INT DEFAULT 0 COMMENT 'عدد المفتوح',
    clicked INT DEFAULT 0 COMMENT 'عدد النقرات',
    status ENUM('draft', 'scheduled', 'sending', 'sent', 'cancelled') DEFAULT 'draft',
    scheduled_for DATETIME,
    sent_at DATETIME,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (language_code) REFERENCES languages(code) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
);

-- 9. جداول الإعدادات والتكوين
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT NOT NULL,
    setting_group VARCHAR(50) DEFAULT 'general',
    data_type ENUM('string', 'number', 'boolean', 'json', 'text') DEFAULT 'string',
    is_public BOOLEAN DEFAULT FALSE COMMENT 'إذا كان الإعداد ظاهراً للعموم',
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE site_statistics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    statistic_key VARCHAR(100) NOT NULL,
    statistic_value BIGINT DEFAULT 0,
    recorded_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_statistic (statistic_key, recorded_date)
);

-- 10. جداول الوسائط والملفات
CREATE TABLE media_files (
    id INT AUTO_INCREMENT PRIMARY KEY,
    original_name VARCHAR(255) NOT NULL,
    stored_name VARCHAR(255) NOT NULL UNIQUE,
    file_path VARCHAR(500) NOT NULL,
    file_size BIGINT NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    file_type ENUM('image', 'video', 'document', 'audio', 'other') NOT NULL,
    uploader_id INT NOT NULL,
    description TEXT,
    alt_text VARCHAR(255),
    is_public BOOLEAN DEFAULT TRUE,
    downloads INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (uploader_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE file_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    parent_id INT DEFAULT NULL,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES file_categories(id) ON DELETE SET NULL
);

CREATE TABLE media_file_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    file_id INT NOT NULL,
    category_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (file_id) REFERENCES media_files(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES file_categories(id) ON DELETE CASCADE,
    UNIQUE KEY unique_file_category (file_id, category_id)
);

-- 11. جداول النظام والسجلات
CREATE TABLE system_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    log_level ENUM('debug', 'info', 'warning', 'error', 'critical') DEFAULT 'info',
    message TEXT NOT NULL,
    context JSON COMMENT 'سياق السجل (بيانات إضافية)',
    ip_address VARCHAR(45),
    user_agent TEXT,
    user_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE api_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    endpoint VARCHAR(255) NOT NULL,
    method VARCHAR(10) NOT NULL,
    status_code INT,
    response_time FLOAT COMMENT 'وقت الاستجابة بالمللي ثانية',
    ip_address VARCHAR(45),
    user_id INT DEFAULT NULL,
    user_agent TEXT,
    request_headers JSON,
    response_headers JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    user_agent TEXT,
    success BOOLEAN DEFAULT FALSE,
    attempt_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_ip (ip_address)
);

-- 12. جداول الشهادات والإنجازات
CREATE TABLE certificates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    certificate_id VARCHAR(100) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    course_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    issue_date DATE NOT NULL,
    expiry_date DATE,
    download_url VARCHAR(255),
    verification_code VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

CREATE TABLE achievements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    type ENUM('course_completion', 'project_completion', 'participation', 'excellence') DEFAULT 'course_completion',
    achieved_at DATE NOT NULL,
    badge_url VARCHAR(255),
    points INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 13. جداول المنتدى والمناقشات
CREATE TABLE forum_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    slug VARCHAR(100) NOT NULL UNIQUE,
    parent_id INT DEFAULT NULL,
    sort_order INT DEFAULT 0,
    is_public BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES forum_categories(id) ON DELETE SET NULL
);

CREATE TABLE forum_topics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    content LONGTEXT NOT NULL,
    status ENUM('open', 'closed', 'pinned', 'archived') DEFAULT 'open',
    views INT DEFAULT 0,
    replies_count INT DEFAULT 0,
    last_reply_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES forum_categories(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE forum_replies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    topic_id INT NOT NULL,
    user_id INT NOT NULL,
    content LONGTEXT NOT NULL,
    parent_id INT DEFAULT NULL COMMENT 'للردود على الردود',
    status ENUM('published', 'hidden') DEFAULT 'published',
    is_answer BOOLEAN DEFAULT FALSE,
    likes INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (topic_id) REFERENCES forum_topics(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_id) REFERENCES forum_replies(id) ON DELETE CASCADE
);

CREATE TABLE forum_likes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reply_id INT NOT NULL,
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reply_id) REFERENCES forum_replies(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_forum_like (reply_id, user_id)
);

-- إدراج الإعدادات الأساسية
INSERT INTO settings (setting_key, setting_value, setting_group, data_type, is_public, description) VALUES
('site_name', 'نادي أبو العز الجزري للإعلام الآلي والالكترونيك', 'general', 'string', TRUE, 'اسم الموقع'),
('site_description', 'نحو مجتمع رقمي مبدع ومبتكر', 'general', 'string', TRUE, 'وصف الموقع'),
('site_email', 'info@abualazz-dz.com', 'general', 'string', TRUE, 'البريد الإلكتروني للموقع'),
('site_phone', '+213 123 456 789', 'general', 'string', TRUE, 'هاتف الموقع'),
('site_address', 'حي وادي الوحش عمارة مدرسة الفضيل الورتلاني بجانب المسجد، سكيكدة', 'general', 'string', TRUE, 'عنوان النادي'),
('default_language', 'ar', 'general', 'string', FALSE, 'الغة الافتراضية'),
('maintenance_mode', '0', 'general', 'boolean', FALSE, 'وضع الصيانة'),
('user_registration', '1', 'users', 'boolean', FALSE, 'تفعيل تسجيل المستخدمين'),
('email_verification', '1', 'users', 'boolean', FALSE, 'تفعيل التحقق من البريد الإلكتروني'),
('course_registration', '1', 'courses', 'boolean', FALSE, 'تفعيل تسجيل الدورات'),
('project_submission', '1', 'projects', 'boolean', FALSE, 'تفعيل إضافة المشاريع'),
('news_comments', '1', 'news', 'boolean', FALSE, 'تفعيل التعليقات على الأخبار'),
('contact_form', '1', 'contact', 'boolean', FALSE, 'تفعيل نموذج الاتصال'),
('forum_enabled', '1', 'forum', 'boolean', FALSE, 'تفعيل المنتدى');

-- إدراج بعض البيانات الأساسية
INSERT INTO users (full_name, email, password, phone, address, age, gender, education_level, role, status, email_verified, email_verified_at) VALUES
('مدير النظام', 'admin@abualazz-dz.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+213123456789', 'سكيكدة، الجزائر', 35, 'male', 'master', 'admin', 'active', TRUE, NOW()),
('مدرب الموقع', 'instructor@abualazz-dz.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+213987654321', 'سكيكدة، الجزائر', 30, 'male', 'bachelor', 'instructor', 'active', TRUE, NOW()),
('طالب تجريبي', 'student@abualazz-dz.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+213555123456', 'سكيكدة، الجزائر', 20, 'male', 'high_school', 'student', 'active', TRUE, NOW());

-- إدراج فئات المنتدى
INSERT INTO forum_categories (name, description, slug, sort_order) VALUES
('البرمجة والتطوير', 'مناقشات حول لغات البرمجة وتطوير التطبيقات', 'programming', 1),
('الإلكترونيات والمتحكمات', 'مناقشات حول الدوائر الإلكترونية والمتحكمات الدقيقة', 'electronics', 2),
('الذكاء الاصطناعي', 'مناقشات حول الذكاء الاصطناعي وتعلم الآلة', 'artificial-intelligence', 3),
('مشاريع الأعضاء', 'عرض ومناقشة مشاريع أعضاء النادي', 'members-projects', 4),
('أسئلة عامة', 'أسئلة واستفسارات عامة', 'general-questions', 5);

-- إنشاء الفهارس الإضافية للأداء
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_status ON users(status);
CREATE INDEX idx_users_role ON users(role);
CREATE INDEX idx_courses_status ON courses(status);
CREATE INDEX idx_courses_category ON courses(category);
CREATE INDEX idx_projects_status ON projects(status);
CREATE INDEX idx_events_status ON events(status);
CREATE INDEX idx_news_status ON news(status);
CREATE INDEX idx_news_category ON news(category);
CREATE INDEX idx_contact_status ON contact_messages(status);
CREATE INDEX idx_certificates_user ON certificates(user_id);
CREATE INDEX idx_certificates_course ON certificates(course_id);
CREATE INDEX idx_forum_topics_category ON forum_topics(category_id);
CREATE INDEX idx_forum_replies_topic ON forum_replies(topic_id);

-- إنشاء الإجراءات المخزنة
DELIMITER //

CREATE PROCEDURE GetSiteStatistics()
BEGIN
    SELECT 
        (SELECT COUNT(*) FROM users WHERE status = 'active') as total_users,
        (SELECT COUNT(*) FROM courses WHERE status = 'published') as total_courses,
        (SELECT COUNT(*) FROM projects WHERE status = 'published') as total_projects,
        (SELECT COUNT(*) FROM events WHERE status = 'published' AND event_date >= CURDATE()) as upcoming_events,
        (SELECT COUNT(*) FROM news WHERE status = 'published') as total_news,
        (SELECT COUNT(*) FROM forum_topics) as total_topics;
END//

CREATE PROCEDURE GetUserActivity(IN user_id INT)
BEGIN
    SELECT 
        activity_type,
        description,
        created_at
    FROM user_activities 
    WHERE user_id = user_id 
    ORDER BY created_at DESC 
    LIMIT 10;
END//

CREATE PROCEDURE UpdateCourseProgress(IN registration_id INT)
BEGIN
    DECLARE total_content INT;
    DECLARE completed_content INT;
    DECLARE progress_percentage INT;
    
    -- حساب إجمالي محتوى الدورة
    SELECT COUNT(*) INTO total_content 
    FROM course_content 
    WHERE course_id = (SELECT course_id FROM course_registrations WHERE id = registration_id);
    
    -- حساب المحتوى المكتمل
    SELECT COUNT(*) INTO completed_content 
    FROM course_progress 
    WHERE registration_id = registration_id AND completed = TRUE;
    
    -- حساب النسبة المئوية
    IF total_content > 0 THEN
        SET progress_percentage = ROUND((completed_content / total_content) * 100);
    ELSE
        SET progress_percentage = 0;
    END IF;
    
    -- تحديث التقدم
    UPDATE course_registrations 
    SET progress_percentage = progress_percentage 
    WHERE id = registration_id;
END//

CREATE PROCEDURE GenerateCertificate(IN user_id INT, IN course_id INT)
BEGIN
    DECLARE certificate_code VARCHAR(100);
    DECLARE certificate_title VARCHAR(200);
    DECLARE course_title VARCHAR(200);
    
    -- الحصول على عنوان الدورة
    SELECT title INTO course_title FROM courses WHERE id = course_id;
    
    -- إنشاء رمز الشهادة
    SET certificate_code = CONCAT('CERT-', UUID_SHORT());
    SET certificate_title = CONCAT('شهادة إتمام دورة ', course_title);
    
    -- إدخال الشهادة
    INSERT INTO certificates (certificate_id, user_id, course_id, title, issue_date, verification_code)
    VALUES (certificate_code, user_id, course_id, certificate_title, CURDATE(), MD5(RAND()));
    
    -- تحديث حالة التسجيل
    UPDATE course_registrations 
    SET certificate_issued = TRUE, certificate_id = certificate_code, completed_at = NOW(), status = 'completed'
    WHERE user_id = user_id AND course_id = course_id;
END//

DELIMITER ;

-- إنشاء Triggers
DELIMITER //

CREATE TRIGGER after_user_insert
AFTER INSERT ON users
FOR EACH ROW
BEGIN
    INSERT INTO user_activities (user_id, activity_type, description)
    VALUES (NEW.id, 'profile_update', 'تم إنشاء الحساب جديد');
    
    -- تحديث إحصائيات الموقع
    INSERT INTO site_statistics (statistic_key, statistic_value, recorded_date)
    VALUES ('total_users', 1, CURDATE())
    ON DUPLICATE KEY UPDATE statistic_value = statistic_value + 1;
END//

CREATE TRIGGER after_course_publish
AFTER UPDATE ON courses
FOR EACH ROW
BEGIN
    IF NEW.status = 'published' AND OLD.status != 'published' THEN
        INSERT INTO site_statistics (statistic_key, statistic_value, recorded_date)
        VALUES ('total_courses', 1, CURDATE())
        ON DUPLICATE KEY UPDATE statistic_value = statistic_value + 1;
    END IF;
END//

CREATE TRIGGER after_news_publish
AFTER UPDATE ON news
FOR EACH ROW
BEGIN
    IF NEW.status = 'published' AND OLD.status != 'published' THEN
        INSERT INTO site_statistics (statistic_key, statistic_value, recorded_date)
        VALUES ('total_news', 1, CURDATE())
        ON DUPLICATE KEY UPDATE statistic_value = statistic_value + 1;
    END IF;
END//

CREATE TRIGGER after_forum_reply_insert
AFTER INSERT ON forum_replies
FOR EACH ROW
BEGIN
    -- تحديث عدد الردود في الموضوع
    UPDATE forum_topics 
    SET replies_count = replies_count + 1, last_reply_at = NOW()
    WHERE id = NEW.topic_id;
END//

CREATE TRIGGER after_forum_reply_delete
AFTER DELETE ON forum_replies
FOR EACH ROW
BEGIN
    -- تحديث عدد الردود في الموضوع
    UPDATE forum_topics 
    SET replies_count = replies_count - 1
    WHERE id = OLD.topic_id;
END//

DELIMITER ;

-- إنشاء Views
CREATE VIEW vw_active_users AS
SELECT id, full_name, email, role, created_at
FROM users 
WHERE status = 'active';

CREATE VIEW vw_published_courses AS
SELECT c.*, u.full_name as instructor_name
FROM courses c
JOIN users u ON c.instructor_id = u.id
WHERE c.status = 'published';

CREATE VIEW vw_course_stats AS
SELECT 
    c.id,
    c.title,
    COUNT(cr.id) as total_registrations,
    AVG(cr.progress_percentage) as avg_progress,
    AVG(r.rating) as avg_rating
FROM courses c
LEFT JOIN course_registrations cr ON c.id = cr.course_id
LEFT JOIN course_reviews r ON c.id = r.course_id AND r.status = 'approved'
WHERE c.status = 'published'
GROUP BY c.id, c.title;

CREATE VIEW vw_recent_news AS
SELECT 
    n.*,
    u.full_name as author_name
FROM news n
JOIN users u ON n.author_id = u.id
WHERE n.status = 'published'
ORDER BY n.published_at DESC
LIMIT 10;

CREATE VIEW vw_user_certificates AS
SELECT 
    c.*,
    u.full_name as user_name,
    cr.title as course_title
FROM certificates c
JOIN users u ON c.user_id = u.id
JOIN courses cr ON c.course_id = cr.id;

-- إضافة تعليقات للجداول
ALTER TABLE users COMMENT = 'جدول المستخدمين الأساسي';
ALTER TABLE courses COMMENT = 'جدول الدورات التدريبية';
ALTER TABLE projects COMMENT = 'جدول مشاريع الأعضاء';
ALTER TABLE events COMMENT = 'جدول الفعاليات والأنشطة';
ALTER TABLE news COMMENT = 'جدول الأخبار والإعلانات';
ALTER TABLE contact_messages COMMENT = 'جدول رسائل الاتصال';
ALTER TABLE certificates COMMENT = 'جدول الشهادات';
ALTER TABLE forum_topics COMMENT = 'جدول مواضيع المنتدى';

-- إنهاء البرنامج النصي
SELECT 'تم إنشاء قاعدة البيانات والجداول بنجاح!' as message;