<?php
$pageTitle = "الرئيسية";
require_once 'includes/config.php';
require_once 'includes/header.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';
require_once 'includes/language.php';

$database = new Database();
$db = $database->getConnection();

// معالجة تغيير اللغة
if (isset($_GET['lang'])) {
    $language->setLanguage($_GET['lang']);
    header('Location: index.php');
    exit();
}

// جلب البيانات من API
function fetchFromAPI($endpoint) {
    $url = SITE_URL . '/api/' . $endpoint;
    $context = stream_context_create([
        'http' => [
            'timeout' => 10,
            'header' => 'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
        ]
    ]);
    
    $response = @file_get_contents($url, false, $context);
    
    if ($response === FALSE) {
        // إذا فشل الاتصال بالAPI، نستخدم الاستعلام المباشر
        return fetchFromDatabase($endpoint);
    }
    
    $data = json_decode($response, true);
    return $data['data'] ?? [];
}

// الاستعلام المباشر من قاعدة البيانات (كبديل)
function fetchFromDatabase($type) {
    global $db;
    
    switch ($type) {
        case 'latest_news':
            $query = "SELECT n.*, u.full_name as author_name 
                     FROM news n 
                     JOIN users u ON n.author_id = u.id 
                     WHERE n.status = 'published' 
                     ORDER BY n.created_at DESC 
                     LIMIT 3";
            break;
            
        case 'upcoming_events':
            $query = "SELECT e.*, 
                             (SELECT COUNT(*) FROM event_registrations WHERE event_id = e.id AND status = 'confirmed') as confirmed_registrations
                      FROM events e 
                      WHERE e.status = 'published' AND e.event_date >= CURDATE() 
                      ORDER BY e.event_date ASC 
                      LIMIT 3";
            break;
            
        case 'featured_courses':
            $query = "SELECT c.*, u.full_name as instructor_name 
                      FROM courses c 
                      JOIN users u ON c.instructor_id = u.id 
                      WHERE c.status = 'published' AND c.featured = 1 
                      ORDER BY c.created_at DESC 
                      LIMIT 3";
            break;
            
        case 'featured_projects':
            $query = "SELECT p.*, u.full_name as creator_name 
                      FROM projects p 
                      JOIN users u ON p.created_by = u.id 
                      WHERE p.status = 'published' AND p.featured = 1 
                      ORDER BY p.created_at DESC 
                      LIMIT 3";
            break;
            
        default:
            return [];
    }
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// جلب البيانات
$latest_news = fetchFromAPI('news.php?limit=3');
$upcoming_events = fetchFromAPI('events.php?status=upcoming&limit=3');
$featured_courses = fetchFromAPI('courses.php?featured=true&limit=3');
$featured_projects = fetchFromAPI('projects.php?featured=true&limit=3');
$statistics = fetchFromAPI('statistics.php');

// إذا كانت البيانات من API فارغة، نستخدم قاعدة البيانات
if (empty($latest_news)) $latest_news = fetchFromDatabase('latest_news');
if (empty($upcoming_events)) $upcoming_events = fetchFromDatabase('upcoming_events');
if (empty($featured_courses)) $featured_courses = fetchFromDatabase('featured_courses');
if (empty($featured_projects)) $featured_projects = fetchFromDatabase('featured_projects');

// اللغات المتاحة
$available_languages = $language->getAvailableLanguages();
$current_lang = $language->getCurrentLanguage();

// نصوص متعددة اللغات
$texts = [
    'welcome' => $language->get('welcome_title', 'نادي أبو العز الجزري للإعلام الآلي والالكترونيك'),
    'tagline' => $language->get('welcome_tagline', 'نحو مجتمع رقمي مبدع ومبتكر'),
    'join_now' => $language->get('join_now', 'انضم إلينا الآن'),
    'learn_more' => $language->get('learn_more', 'تعرف علينا'),
    'latest_news' => $language->get('latest_news', 'آخر الأخبار'),
    'upcoming_events' => $language->get('upcoming_events', 'الفعاليات القادمة'),
    'featured_courses' => $language->get('featured_courses', 'دوراتنا التدريبية'),
    'featured_projects' => $language->get('featured_projects', 'مشاريع أعضائنا'),
    'view_all' => $language->get('view_all', 'عرض الكل'),
    'read_more' => $language->get('read_more', 'قراءة المزيد'),
    'event_details' => $language->get('event_details', 'تفاصيل الفعالية'),
    'course_details' => $language->get('course_details', 'تفاصيل الدورة'),
    'project_details' => $language->get('project_details', 'عرض المشروع'),
    'active_members' => $language->get('active_members', 'عضو نشط'),
    'training_courses' => $language->get('training_courses', 'دورة تدريبية'),
    'completed_projects' => $language->get('completed_projects', 'مشروع منجز'),
    'upcoming_events_count' => $language->get('upcoming_events', 'فعالية')
];
?>

<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>" dir="<?php echo $current_lang == 'ar' ? 'rtl' : 'ltr'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle . ' - ' . SITE_NAME; ?></title>
    <meta name="description" content="<?php echo SITE_DESCRIPTION; ?>">
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --accent-color: #e74c3c;
            --success-color: #27ae60;
            --warning-color: #f39c12;
            --light-bg: #f8f9fa;
        }
        
        body {
            font-family: 'Tajawal', sans-serif;
            background-color: #f5f5f5;
            line-height: 1.6;
        }
        
        /* شريط اللغة */
        .language-switcher {
            position: fixed;
            top: 20px;
            <?php echo $current_lang == 'ar' ? 'left' : 'right'; ?>: 20px;
            z-index: 1000;
        }
        
        .language-btn {
            background: rgba(255,255,255,0.9);
            border: none;
            border-radius: 25px;
            padding: 8px 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }
        
        .language-btn:hover {
            background: white;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            transform: translateY(-2px);
        }
        
        .language-dropdown {
            display: none;
            position: absolute;
            top: 100%;
            <?php echo $current_lang == 'ar' ? 'left' : 'right'; ?>: 0;
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
            min-width: 120px;
            margin-top: 10px;
        }
        
        .language-dropdown.show {
            display: block;
        }
        
        .language-option {
            padding: 10px 15px;
            border-bottom: 1px solid #f0f0f0;
            cursor: pointer;
            transition: background 0.3s ease;
        }
        
        .language-option:hover {
            background: #f8f9fa;
        }
        
        .language-option:last-child {
            border-bottom: none;
        }
        
        .language-flag {
            width: 20px;
            height: 15px;
            margin-<?php echo $current_lang == 'ar' ? 'left' : 'right'; ?>: 8px;
        }
        
        .navbar-brand {
            font-weight: 700;
            color: var(--primary-color) !important;
        }
        
        .hero-section {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 120px 0;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('assets/images/pattern.png');
            opacity: 0.1;
        }
        
        .section-title {
            color: var(--primary-color);
            font-weight: 700;
            margin-bottom: 2rem;
            text-align: center;
            position: relative;
        }
        
        .section-title::after {
            content: '';
            display: block;
            width: 80px;
            height: 3px;
            background: var(--secondary-color);
            margin: 10px auto;
        }
        
        .stat-item {
            text-align: center;
            padding: 20px;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }
        
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            margin-bottom: 20px;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        
        .news-card, .event-card, .course-card, .project-card {
            height: 100%;
        }
        
        .event-date-card {
            background: var(--primary-color);
            color: white;
            border-radius: 8px;
            padding: 15px;
            text-align: center;
        }
        
        .event-day {
            font-size: 2rem;
            font-weight: 700;
            line-height: 1;
        }
        
        .event-month {
            font-size: 0.9rem;
            margin-bottom: 5px;
        }
        
        .badge {
            font-size: 0.75em;
            font-weight: 500;
        }
        
        .btn-primary {
            background: var(--secondary-color);
            border: none;
            padding: 10px 25px;
            border-radius: 25px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            background: var(--primary-color);
            transform: translateY(-2px);
        }
        
        /* تحسينات للغة الإنجليزية والفرنسية */
        [dir="ltr"] .section-title::after {
            margin: 10px auto;
        }
        
        [dir="ltr"] .language-btn {
            padding: 8px 15px;
        }
        
        /* تحسينات للشاشات الصغيرة */
        @media (max-width: 768px) {
            .hero-section {
                padding: 80px 0;
            }
            
            .stat-number {
                font-size: 2rem;
            }
            
            .event-date-card {
                padding: 10px;
            }
            
            .event-day {
                font-size: 1.5rem;
            }
            
            .language-switcher {
                top: 10px;
                <?php echo $current_lang == 'ar' ? 'left' : 'right'; ?>: 10px;
            }
        }
        
        /* تحسينات التحميل */
        .lazy {
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .lazy.loaded {
            opacity: 1;
        }
    </style>
</head>
<body dir="<?php echo $current_lang == 'ar' ? 'rtl' : 'ltr'; ?>">
    <!-- شريط تبديل اللغة -->
    <div class="language-switcher">
        <button class="language-btn" onclick="toggleLanguageDropdown()">
            <img src="assets/images/flags/<?php echo $current_lang; ?>.png" 
                 alt="<?php echo $current_lang; ?>" 
                 class="language-flag">
            <span><?php echo strtoupper($current_lang); ?></span>
            <i class="fas fa-chevron-<?php echo $current_lang == 'ar' ? 'up' : 'down'; ?> ms-2"></i>
        </button>
        
        <div class="language-dropdown" id="languageDropdown">
            <?php foreach($available_languages as $lang): ?>
                <?php if ($lang['code'] != $current_lang): ?>
                    <div class="language-option" onclick="changeLanguage('<?php echo $lang['code']; ?>')">
                        <img src="assets/images/flags/<?php echo $lang['code']; ?>.png" 
                             alt="<?php echo $lang['name']; ?>" 
                             class="language-flag">
                        <span><?php echo $lang['native_name']; ?></span>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- شريط التنقل -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-microchip me-2"></i>
                <?php echo SITE_NAME; ?>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav <?php echo $current_lang == 'ar' ? 'me-auto' : 'ms-auto'; ?>">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php"><?php echo $language->get('home', 'الرئيسية'); ?></a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="news.php"><?php echo $language->get('news', 'الأخبار'); ?></a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="events.php"><?php echo $language->get('events', 'الفعاليات'); ?></a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="courses.php"><?php echo $language->get('courses', 'الدورات'); ?></a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="projects.php"><?php echo $language->get('projects', 'المشاريع'); ?></a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="about.php"><?php echo $language->get('about', 'من نحن'); ?></a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact.php"><?php echo $language->get('contact', 'اتصل بنا'); ?></a>
                    </li>
                </ul>
                
                <div class="navbar-nav <?php echo $current_lang == 'ar' ? 'ms-auto' : 'me-auto'; ?>">
                    <?php if (isLoggedIn()): ?>
                        <div class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user me-1"></i>
                                <?php echo $_SESSION['full_name']; ?>
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="profile.php"><?php echo $language->get('profile', 'الملف الشخصي'); ?></a></li>
                                <li><a class="dropdown-item" href="my-courses.php"><?php echo $language->get('my_courses', 'دوراتي'); ?></a></li>
                                <li><a class="dropdown-item" href="my-projects.php"><?php echo $language->get('my_projects', 'مشاريعي'); ?></a></li>
                                <li><hr class="dropdown-divider"></li>
                                <?php if (isAdmin()): ?>
                                    <li><a class="dropdown-item" href="admin/"><?php echo $language->get('admin_panel', 'لوحة التحكم'); ?></a></li>
                                <?php endif; ?>
                                <li><a class="dropdown-item" href="logout.php"><?php echo $language->get('logout', 'تسجيل الخروج'); ?></a></li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <a class="nav-link" href="login.php"><?php echo $language->get('login', 'تسجيل الدخول'); ?></a>
                        <a class="btn btn-primary" href="register.php"><?php echo $texts['join_now']; ?></a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <main>
        <!-- قسم الهيرو -->
        <section class="hero-section">
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-lg-6">
                        <h1 class="display-4 fw-bold mb-4"><?php echo $texts['welcome']; ?></h1>
                        <p class="lead mb-4"><?php echo $texts['tagline']; ?></p>
                        <div class="d-flex flex-wrap gap-3">
                            <a href="register.php" class="btn btn-light btn-lg"><?php echo $texts['join_now']; ?></a>
                            <a href="about.php" class="btn btn-outline-light btn-lg"><?php echo $texts['learn_more']; ?></a>
                        </div>
                    </div>
                    <div class="col-lg-6 text-center">
                        <img src="assets/images/hero-illustration.png" alt="نادي أبو العز" class="img-fluid" style="max-height: 400px;">
                    </div>
                </div>
            </div>
        </section>

        <!-- إحصائيات النادي -->
        <section class="py-5 bg-light">
            <div class="container">
                <div class="row">
                    <div class="col-md-3 col-6">
                        <div class="stat-item">
                            <div class="stat-number" id="students-count">0</div>
                            <div class="stat-label"><?php echo $texts['active_members']; ?></div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="stat-item">
                            <div class="stat-number" id="courses-count">0</div>
                            <div class="stat-label"><?php echo $texts['training_courses']; ?></div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="stat-item">
                            <div class="stat-number" id="projects-count">0</div>
                            <div class="stat-label"><?php echo $texts['completed_projects']; ?></div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="stat-item">
                            <div class="stat-number" id="events-count">0</div>
                            <div class="stat-label"><?php echo $texts['upcoming_events_count']; ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- آخر الأخبار -->
        <section class="py-5">
            <div class="container">
                <h2 class="section-title"><?php echo $texts['latest_news']; ?></h2>
                <div class="row">
                    <?php if (count($latest_news) > 0): ?>
                        <?php foreach($latest_news as $news): ?>
                            <div class="col-lg-4 col-md-6 mb-4">
                                <div class="card news-card">
                                    <?php if ($news['image_url']): ?>
                                        <img src="assets/uploads/news/<?php echo $news['image_url']; ?>" 
                                             class="card-img-top lazy" 
                                             alt="<?php echo htmlspecialchars($news['title']); ?>"
                                             style="height: 200px; object-fit: cover;">
                                    <?php else: ?>
                                        <div class="card-img-top bg-secondary d-flex align-items-center justify-content-center" 
                                             style="height: 200px;">
                                            <i class="fas fa-newspaper fa-3x text-white"></i>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <span class="badge bg-primary"><?php echo $news['category']; ?></span>
                                            <?php if ($news['is_urgent']): ?>
                                                <span class="badge bg-danger"><?php echo $language->get('urgent', 'عاجل'); ?></span>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <h5 class="card-title"><?php echo htmlspecialchars($news['title']); ?></h5>
                                        <p class="card-text text-muted"><?php echo truncateText($news['content'], 100); ?></p>
                                        
                                        <div class="d-flex justify-content-between align-items-center">
                                            <small class="text-muted">
                                                <i class="fas fa-user me-1"></i>
                                                <?php echo htmlspecialchars($news['author_name']); ?>
                                            </small>
                                            <small class="text-muted">
                                                <?php echo formatDate($news['created_at']); ?>
                                            </small>
                                        </div>
                                    </div>
                                    
                                    <div class="card-footer bg-white">
                                        <a href="news-details.php?id=<?php echo $news['id']; ?>" class="btn btn-primary w-100">
                                            <i class="fas fa-eye me-1"></i><?php echo $texts['read_more']; ?>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12 text-center">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                <?php echo $language->get('no_news', 'لا توجد أخبار منشورة حالياً.'); ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="text-center mt-4">
                    <a href="news.php" class="btn btn-outline-primary btn-lg"><?php echo $texts['view_all']; ?> <?php echo $language->get('news', 'الأخبار'); ?></a>
                </div>
            </div>
        </section>

        <!-- الفعاليات القادمة -->
        <section class="py-5 bg-light">
            <div class="container">
                <h2 class="section-title"><?php echo $texts['upcoming_events']; ?></h2>
                <div class="row">
                    <?php if (count($upcoming_events) > 0): ?>
                        <?php foreach($upcoming_events as $event): ?>
                            <div class="col-lg-4 col-md-6 mb-4">
                                <div class="card event-card">
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-4">
                                                <div class="event-date-card">
                                                    <div class="event-day"><?php echo date('d', strtotime($event['event_date'])); ?></div>
                                                    <div class="event-month"><?php echo date('M', strtotime($event['event_date'])); ?></div>
                                                </div>
                                            </div>
                                            <div class="col-8">
                                                <h5 class="card-title"><?php echo htmlspecialchars($event['title']); ?></h5>
                                                <p class="card-text text-muted small"><?php echo truncateText($event['description'], 60); ?></p>
                                                
                                                <div class="event-meta">
                                                    <small class="text-muted">
                                                        <i class="fas fa-map-marker-alt me-1"></i>
                                                        <?php echo htmlspecialchars($event['location']); ?>
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="card-footer bg-white">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="badge bg-<?php echo $event['registration_required'] ? 'success' : 'info'; ?>">
                                                <?php echo $event['registration_required'] ? $language->get('registration_required', 'تسجيل مطلوب') : $language->get('open_for_all', 'مفتوح للجميع'); ?>
                                            </span>
                                            <a href="event-details.php?id=<?php echo $event['id']; ?>" class="btn btn-sm btn-primary">
                                                <?php echo $texts['event_details']; ?>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12 text-center">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                <?php echo $language->get('no_events', 'لا توجد فعاليات قادمة حالياً.'); ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="text-center mt-4">
                    <a href="events.php" class="btn btn-outline-primary btn-lg"><?php echo $texts['view_all']; ?> <?php echo $language->get('events', 'الفعاليات'); ?></a>
                </div>
            </div>
        </section>

        <!-- الدورات المميزة -->
        <section class="py-5">
            <div class="container">
                <h2 class="section-title"><?php echo $texts['featured_courses']; ?></h2>
                <div class="row">
                    <?php if (count($featured_courses) > 0): ?>
                        <?php foreach($featured_courses as $course): ?>
                            <div class="col-lg-4 col-md-6 mb-4">
                                <div class="card course-card">
                                    <?php if ($course['image']): ?>
                                        <img src="assets/uploads/courses/<?php echo $course['image']; ?>" 
                                             class="card-img-top lazy" 
                                             alt="<?php echo htmlspecialchars($course['title']); ?>"
                                             style="height: 200px; object-fit: cover;">
                                    <?php else: ?>
                                        <div class="card-img-top bg-primary d-flex align-items-center justify-content-center" 
                                             style="height: 200px;">
                                            <i class="fas fa-graduation-cap fa-3x text-white"></i>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="card-body">
                                        <span class="badge bg-warning mb-2"><?php echo $course['category']; ?></span>
                                        <h5 class="card-title"><?php echo htmlspecialchars($course['title']); ?></h5>
                                        <p class="card-text text-muted"><?php echo truncateText($course['description'], 80); ?></p>
                                        
                                        <div class="course-info">
                                            <div class="row text-center">
                                                <div class="col-4">
                                                    <small class="text-muted">
                                                        <i class="fas fa-clock me-1"></i><br>
                                                        <?php echo $course['duration']; ?> <?php echo $language->get('months', 'أشهر'); ?>
                                                    </small>
                                                </div>
                                                <div class="col-4">
                                                    <small class="text-muted">
                                                        <i class="fas fa-user-graduate me-1"></i><br>
                                                        <?php echo $course['level']; ?>
                                                    </small>
                                                </div>
                                                <div class="col-4">
                                                    <small class="text-muted">
                                                        <i class="fas fa-laptop me-1"></i><br>
                                                        <?php echo $course['remote_option'] ? $language->get('online', 'عن بعد') : $language->get('in_person', 'حضوري'); ?>
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="card-footer bg-white">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="h5 text-primary mb-0"><?php echo number_format($course['price'], 2); ?> <?php echo $language->get('currency', 'د.ج'); ?></span>
                                            <a href="course-details.php?id=<?php echo $course['id']; ?>" class="btn btn-primary btn-sm">
                                                <?php echo $texts['course_details']; ?>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12 text-center">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                <?php echo $language->get('no_courses', 'لا توجد دورات متاحة حالياً.'); ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="text-center mt-4">
                    <a href="courses.php" class="btn btn-outline-primary btn-lg"><?php echo $texts['view_all']; ?> <?php echo $language->get('courses', 'الدورات'); ?></a>
                </div>
            </div>
        </section>

        <!-- المشاريع المميزة -->
        <section class="py-5 bg-light">
            <div class="container">
                <h2 class="section-title"><?php echo $texts['featured_projects']; ?></h2>
                <div class="row">
                    <?php if (count($featured_projects) > 0): ?>
                        <?php foreach($featured_projects as $project): ?>
                            <div class="col-lg-4 col-md-6 mb-4">
                                <div class="card project-card">
                                    <?php if ($project['image_url']): ?>
                                        <img src="assets/uploads/projects/<?php echo $project['image_url']; ?>" 
                                             class="card-img-top lazy" 
                                             alt="<?php echo htmlspecialchars($project['title']); ?>"
                                             style="height: 200px; object-fit: cover;">
                                    <?php else: ?>
                                        <div class="card-img-top bg-success d-flex align-items-center justify-content-center" 
                                             style="height: 200px;">
                                            <i class="fas fa-project-diagram fa-3x text-white"></i>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="card-body">
                                        <span class="badge bg-info mb-2"><?php echo $project['category']; ?></span>
                                        <h5 class="card-title"><?php echo htmlspecialchars($project['title']); ?></h5>
                                        <p class="card-text text-muted"><?php echo truncateText($project['description'], 80); ?></p>
                                        
                                        <div class="project-meta">
                                            <small class="text-muted">
                                                <i class="fas fa-user me-1"></i>
                                                <?php echo htmlspecialchars($project['creator_name']); ?>
                                            </small>
                                            <small class="text-muted <?php echo $current_lang == 'ar' ? 'me-3' : 'ms-3'; ?>">
                                                <i class="fas fa-calendar me-1"></i>
                                                <?php echo formatDate($project['created_at']); ?>
                                            </small>
                                        </div>
                                    </div>
                                    
                                    <div class="card-footer bg-white">
                                        <a href="project-details.php?id=<?php echo $project['id']; ?>" class="btn btn-primary w-100">
                                            <i class="fas fa-eye me-1"></i><?php echo $texts['project_details']; ?>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12 text-center">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                <?php echo $language->get('no_projects', 'لا توجد مشاريع معروضة حالياً.'); ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="text-center mt-4">
                    <a href="projects.php" class="btn btn-outline-primary btn-lg"><?php echo $texts['view_all']; ?> <?php echo $language->get('projects', 'المشاريع'); ?></a>
                </div>
            </div>
        </section>
    </main>

    <!-- الفوتر -->
    <footer class="footer bg-dark text-white py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 col-md-6 mb-4">
                    <h5><?php echo SITE_NAME; ?></h5>
                    <p><?php echo SITE_DESCRIPTION; ?></p>
                    <div class="social-links">
                        <a href="#" class="text-white me-3"><i class="fab fa-facebook fa-lg"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-twitter fa-lg"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-instagram fa-lg"></i></a>
                        <a href="#" class="text-white"><i class="fab fa-youtube fa-lg"></i></a>
                    </div>
                </div>
                
                <div class="col-lg-2 col-md-6 mb-4">
                    <h5><?php echo $language->get('quick_links', 'روابط سريعة'); ?></h5>
                    <ul class="list-unstyled">
                        <li><a href="index.php" class="text-light"><?php echo $language->get('home', 'الرئيسية'); ?></a></li>
                        <li><a href="news.php" class="text-light"><?php echo $language->get('news', 'الأخبار'); ?></a></li>
                        <li><a href="events.php" class="text-light"><?php echo $language->get('events', 'الفعاليات'); ?></a></li>
                        <li><a href="courses.php" class="text-light"><?php echo $language->get('courses', 'الدورات'); ?></a></li>
                    </ul>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <h5><?php echo $language->get('club_stats', 'إحصائيات النادي'); ?></h5>
                    <div class="row">
                        <div class="col-6">
                            <div class="text-warning">
                                <i class="fas fa-users fa-2x mb-2"></i>
                                <div id="footer-students-count">0+</div>
                                <small><?php echo $texts['active_members']; ?></small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="text-info">
                                <i class="fas fa-graduation-cap fa-2x mb-2"></i>
                                <div id="footer-courses-count">0+</div>
                                <small><?php echo $texts['training_courses']; ?></small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <h5><?php echo $language->get('contact_info', 'معلومات الاتصال'); ?></h5>
                    <p>
                        <i class="fas fa-map-marker-alt me-2"></i>
                        <?php echo $settings['site_address'] ?? 'سكيكدة، الجزائر'; ?>
                    </p>
                    <p>
                        <i class="fas fa-phone me-2"></i>
                        <?php echo $settings['site_phone'] ?? '+213 123 456 789'; ?>
                    </p>
                    <p>
                        <i class="fas fa-envelope me-2"></i>
                        <?php echo $settings['site_email'] ?? 'info@abualazz-dz.com'; ?>
                    </p>
                </div>
            </div>
            
            <hr class="my-4">
            
            <div class="text-center">
                <p>&copy; 2024 <?php echo SITE_NAME; ?>. <?php echo $language->get('all_rights_reserved', 'جميع الحقوق محفوظة.'); ?></p>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    
    <script>
    // تبديل اللغة
    function toggleLanguageDropdown() {
        const dropdown = document.getElementById('languageDropdown');
        dropdown.classList.toggle('show');
    }

    function changeLanguage(lang) {
        window.location.href = 'index.php?lang=' + lang;
    }

    // إغلاق قائمة اللغة عند النقر خارجها
    document.addEventListener('click', function(event) {
        const languageSwitcher = document.querySelector('.language-switcher');
        if (!languageSwitcher.contains(event.target)) {
            const dropdown = document.getElementById('languageDropdown');
            dropdown.classList.remove('show');
        }
    });

    // عداد الإحصائيات
    function animateCounter(elementId, start, end, duration) {
        let obj = document.getElementById(elementId);
        let startTimestamp = null;
        const step = (timestamp) => {
            if (!startTimestamp) startTimestamp = timestamp;
            const progress = Math.min((timestamp - startTimestamp) / duration, 1);
            obj.innerHTML = Math.floor(progress * (end - start) + start);
            if (progress < 1) {
                window.requestAnimationFrame(step);
            }
        };
        window.requestAnimationFrame(step);
    }

    // تحميل الإحصائيات من API
    function loadStatistics() {
        fetch('api/statistics.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const stats = data.data;
                    
                    // تحديث العدادات
                    animateCounter('students-count', 0, stats.users.active_users, 2000);
                    animateCounter('courses-count', 0, stats.courses.published_courses, 2000);
                    animateCounter('projects-count', 0, stats.projects.published_projects, 2000);
                    animateCounter('events-count', 0, stats.events.upcoming_events, 2000);
                    
                    // تحديث الفوتر
                    document.getElementById('footer-students-count').textContent = stats.users.active_users + '+';
                    document.getElementById('footer-courses-count').textContent = stats.courses.published_courses + '+';
                }
            })
            .catch(error => {
                console.error('Error loading statistics:', error);
                // استخدام أرقام افتراضية في حالة فشل التحميل
                animateCounter('students-count', 0, 150, 2000);
                animateCounter('courses-count', 0, 25, 2000);
                animateCounter('projects-count', 0, 50, 2000);
                animateCounter('events-count', 0, 8, 2000);
            });
    }

    // تحميل الصور عند الظهور
    document.addEventListener("DOMContentLoaded", function() {
        // تحميل الإحصائيات
        loadStatistics();
        
        // تحميل الصور البطيء
        var lazyImages = [].slice.call(document.querySelectorAll("img.lazy"));
        
        if ("IntersectionObserver" in window) {
            let lazyImageObserver = new IntersectionObserver(function(entries, observer) {
                entries.forEach(function(entry) {
                    if (entry.isIntersecting) {
                        let lazyImage = entry.target;
                        lazyImage.src = lazyImage.dataset.src || lazyImage.src;
                        lazyImage.classList.remove("lazy");
                        lazyImage.classList.add("loaded");
                        lazyImageObserver.unobserve(lazyImage);
                    }
                });
            });

            lazyImages.forEach(function(lazyImage) {
                lazyImageObserver.observe(lazyImage);
            });
        }
    });
    </script>
</body>
</html>