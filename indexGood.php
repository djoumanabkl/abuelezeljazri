<?php
$pageTitle = "الرئيسية";

// تحميل ملف الإعدادات أولاً
require_once 'includes/config.php';
require_once 'includes/header.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';

// الاتصال بقاعدة البيانات
$database = new Database();
$db = $database->getConnection();

// جلب آخر الأخبار
$news_query = "SELECT * FROM news WHERE status = 'published' ORDER BY created_at DESC LIMIT 3";
$news_stmt = $db->prepare($news_query);
$news_stmt->execute();

// جلب آخر المشاريع
$projects_query = "SELECT * FROM projects WHERE status = 'published' ORDER BY created_at DESC LIMIT 3";
$projects_stmt = $db->prepare($projects_query);
$projects_stmt->execute();

// جلب إحصائيات النادي
$stats = array();
$stats_query = "SELECT COUNT(*) as count FROM users WHERE status = 'active'";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->execute();
$stats['students'] = $stats_stmt->fetch(PDO::FETCH_ASSOC)['count'];

$stats_query = "SELECT COUNT(*) as count FROM courses WHERE status = 'published'";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->execute();
$stats['courses'] = $stats_stmt->fetch(PDO::FETCH_ASSOC)['count'];

$stats_query = "SELECT COUNT(*) as count FROM projects WHERE status = 'published'";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->execute();
$stats['projects'] = $stats_stmt->fetch(PDO::FETCH_ASSOC)['count'];

$stats_query = "SELECT COUNT(*) as count FROM events WHERE status = 'published' AND event_date >= CURDATE()";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->execute();
$stats['events'] = $stats_stmt->fetch(PDO::FETCH_ASSOC)['count'];
?>

<main id="main-content">
    <!-- قسم الهيرو -->
    <header class="hero-section">
        <div id="heroCarousel" class="carousel slide" data-bs-ride="carousel">
            <div class="carousel-inner">
                <div class="carousel-item active">
                    <img src="assets/images/hero1.jpg" class="d-block w-100 lazy" alt="نادي أبو العز الجزري للإعلام الآلي والالكترونيك" loading="lazy">
                    <div class="carousel-caption">
                        <h1 class="animate-fadeIn">نادي أبو العز الجزري للإعلام الآلي والالكترونيك</h1>
                        <p class="animate-fadeIn">نحو مجتمع رقمي مبدع ومبتكر</p>
                        <a href="register.php" class="btn btn-primary btn-lg mt-3">انضم إلينا الآن</a>
                    </div>
                </div>
                <div class="carousel-item">
                    <img src="assets/images/hero2.jpg" class="d-block w-100 lazy" alt="دورات تدريبية متخصصة في النادي" loading="lazy">
                    <div class="carousel-caption">
                        <h1>دورات تدريبية متخصصة</h1>
                        <p>برمجة، إلكترونيات، ذكاء اصطناعي، روبوتيك</p>
                        <a href="courses.php" class="btn btn-primary btn-lg mt-3">استعرض الدورات</a>
                    </div>
                </div>
            </div>
            <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                <span class="visually-hidden">السابق</span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                <span class="visually-hidden">التالي</span>
            </button>
        </div>
    </header>

    <!-- إحصائيات النادي -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row">
                <div class="col-md-3 col-6">
                    <div class="stat-item">
                        <div class="stat-number" id="students-count">0</div>
                        <div class="stat-label">متدرب</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-item">
                        <div class="stat-number" id="courses-count">0</div>
                        <div class="stat-label">دورة تدريبية</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-item">
                        <div class="stat-number" id="projects-count">0</div>
                        <div class="stat-label">مشروع منجز</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-item">
                        <div class="stat-number" id="events-count">0</div>
                        <div class="stat-label">فعالية</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- قسم الدورات -->
    <section class="py-5">
        <div class="container">
            <h2 class="section-title">دوراتنا التدريبية</h2>
            <div class="row">
                <?php
                $courses_query = "SELECT * FROM courses WHERE status = 'published' ORDER BY created_at DESC LIMIT 3";
                $courses_stmt = $db->prepare($courses_query);
                $courses_stmt->execute();
                
                while ($course = $courses_stmt->fetch(PDO::FETCH_ASSOC)):
                    $level_text = [
                        'beginner' => 'مبتدئ',
                        'intermediate' => 'متوسط',
                        'advanced' => 'متقدم'
                    ];
                ?>
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <img src="assets/uploads/<?php echo $course['image']; ?>" class="card-img-top lazy" alt="<?php echo $course['title']; ?>" loading="lazy" style="height: 200px; object-fit: cover;">
                        <div class="card-body">
                            <span class="badge bg-primary mb-2"><?php echo $course['category']; ?></span>
                            <h3 class="card-title h5"><?php echo $course['title']; ?></h3>
                            <p class="card-text"><?php echo truncateText($course['description'], 100); ?></p>
                            <ul class="list-unstyled">
                                <li><i class="fas fa-clock me-2"></i> <?php echo $course['duration']; ?> أشهر</li>
                                <li><i class="fas fa-user-graduate me-2"></i> <?php echo $level_text[$course['level']]; ?></li>
                                <li><i class="fas fa-laptop-house me-2"></i> <?php echo $course['remote_option'] ? 'عن بعد' : 'حضوري'; ?></li>
                            </ul>
                        </div>
                        <div class="card-footer bg-white">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="h5 text-primary mb-0"><?php echo number_format($course['price'], 2); ?> د.ج</span>
                                <a href="course-details.php?id=<?php echo $course['id']; ?>" class="btn btn-outline-primary">التفاصيل</a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <div class="text-center mt-4">
                <a href="courses.php" class="btn btn-primary btn-lg">عرض جميع الدورات</a>
            </div>
        </div>
    </section>

    <!-- قسم المتحكمات الدقيقة -->
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="section-title">المتحكمات الدقيقة التي ندرسها</h2>
            <div class="row">
                <div class="col-md-3 col-6 mb-4">
                    <div class="microcontroller-card">
                        <i class="fas fa-microchip" aria-hidden="true"></i>
                        <h3 class="h5">الأردوينو</h3>
                        <p>منصة مفتوحة المصدر للبرمجة الإلكترونية</p>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-4">
                    <div class="microcontroller-card">
                        <i class="fas fa-server" aria-hidden="true"></i>
                        <h3 class="h5">الراسبيري باي</h3>
                        <p>كمبيوتر بحجم بطاقة الائتمان</p>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-4">
                    <div class="microcontroller-card">
                        <i class="fas fa-wifi" aria-hidden="true"></i>
                        <h3 class="h5">ESP32</h3>
                        <p>متحكم دقيق مع واي فاي وبلوتوث مدمج</p>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-4">
                    <div class="microcontroller-card">
                        <i class="fas fa-signal" aria-hidden="true"></i>
                        <h3 class="h5">ESP8266</h3>
                        <p>شريحة اقتصادية مع دعم الواي فاي</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- قسم المشاريع -->
    <section class="py-5">
        <div class="container">
            <h2 class="section-title">مشاريع أعضائنا</h2>
            <div class="row">
                <?php while ($project = $projects_stmt->fetch(PDO::FETCH_ASSOC)): ?>
                <div class="col-md-4 mb-4">
                    <div class="project-item">
                        <img src="assets/uploads/projects/<?php echo $project['image_url']; ?>" class="lazy" alt="<?php echo $project['title']; ?>" loading="lazy">
                        <div class="project-overlay">
                            <h3 class="h5"><?php echo $project['title']; ?></h3>
                            <p><?php echo truncateText($project['description'], 80); ?></p>
                            <span class="badge bg-primary"><?php echo $project['category']; ?></span>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <div class="text-center mt-4">
                <a href="projects.php" class="btn btn-primary btn-lg">عرض جميع المشاريع</a>
            </div>
        </div>
    </section>

    <!-- قسم الأخبار -->
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="section-title">آخر الأخبار</h2>
            <div class="row">
                <?php while ($news = $news_stmt->fetch(PDO::FETCH_ASSOC)): ?>
                <div class="col-md-4 mb-4">
                    <div class="card h-100 <?php echo $news['is_urgent'] ? 'urgent-news' : 'news-card'; ?>">
                        <?php if ($news['image_url']): ?>
                        <img src="assets/uploads/news/<?php echo $news['image_url']; ?>" class="card-img-top lazy" alt="<?php echo $news['title']; ?>" loading="lazy" style="height: 200px; object-fit: cover;">
                        <?php endif; ?>
                        <div class="card-body">
                            <?php if ($news['is_urgent']): ?>
                            <span class="badge bg-danger">عاجل</span>
                            <?php endif; ?>
                            <h3 class="card-title h5"><?php echo $news['title']; ?></h3>
                            <p class="card-text"><?php echo truncateText($news['content'], 120); ?></p>
                        </div>
                        <div class="card-footer bg-white">
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted"><?php echo formatDate($news['created_at']); ?></small>
                                <a href="news-details.php?id=<?php echo $news['id']; ?>" class="btn btn-sm btn-outline-primary">قراءة المزيد</a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <div class="text-center mt-4">
                <a href="news.php" class="btn btn-primary btn-lg">عرض جميع الأخبار</a>
            </div>
        </div>
    </section>
</main>

<script>
// عداد الإحصائيات
document.addEventListener('DOMContentLoaded', function() {
    animateCounter('students-count', 0, <?php echo $stats['students']; ?>, 2000);
    animateCounter('courses-count', 0, <?php echo $stats['courses']; ?>, 2000);
    animateCounter('projects-count', 0, <?php echo $stats['projects']; ?>, 2000);
    animateCounter('events-count', 0, <?php echo $stats['events']; ?>, 2000);
});
</script>

<?php
require_once 'includes/footer.php';
?>