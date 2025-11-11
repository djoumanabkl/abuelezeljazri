<?php
$pageTitle = "الرئيسية";
require_once 'includes/config.php';
require_once 'includes/header.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';

$database = new Database();
$db = $database->getConnection();

// جلب آخر الأخبار
$news_query = "SELECT n.*, u.full_name as author_name 
               FROM news n 
               JOIN users u ON n.author_id = u.id 
               WHERE n.status = 'published' 
               ORDER BY n.created_at DESC 
               LIMIT 3";
$news_stmt = $db->prepare($news_query);
$news_stmt->execute();
$latest_news = $news_stmt->fetchAll(PDO::FETCH_ASSOC);

// جلب الفعاليات القادمة
$events_query = "SELECT * FROM events 
                 WHERE status = 'published' AND event_date >= CURDATE() 
                 ORDER BY event_date ASC 
                 LIMIT 3";
$events_stmt = $db->prepare($events_query);
$events_stmt->execute();
$upcoming_events = $events_stmt->fetchAll(PDO::FETCH_ASSOC);

// جلب الدورات المميزة
$courses_query = "SELECT c.*, u.full_name as instructor_name 
                  FROM courses c 
                  JOIN users u ON c.instructor_id = u.id 
                  WHERE c.status = 'published' AND c.featured = 1 
                  ORDER BY c.created_at DESC 
                  LIMIT 3";
$courses_stmt = $db->prepare($courses_query);
$courses_stmt->execute();
$featured_courses = $courses_stmt->fetchAll(PDO::FETCH_ASSOC);

// جلب المشاريع المميزة
$projects_query = "SELECT p.*, u.full_name as creator_name 
                   FROM projects p 
                   JOIN users u ON p.created_by = u.id 
                   WHERE p.status = 'published' AND p.featured = 1 
                   ORDER BY p.created_at DESC 
                   LIMIT 3";
$projects_stmt = $db->prepare($projects_query);
$projects_stmt->execute();
$featured_projects = $projects_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<main>
    <!-- قسم الهيرو -->
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1 class="display-4 fw-bold mb-4">نادي أبو العز الجزري للإعلام الآلي والالكترونيك</h1>
                    <p class="lead mb-4">نحو مجتمع رقمي مبدع ومبتكر. انضم إلى رحلتنا في عالم التكنولوجيا والابتكار.</p>
                    <div class="d-flex flex-wrap gap-3">
                        <a href="register.php" class="btn btn-light btn-lg">انضم إلينا الآن</a>
                        <a href="about.php" class="btn btn-outline-light btn-lg">تعرف علينا</a>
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
                        <div class="stat-label">عضو نشط</div>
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

    <!-- آخر الأخبار -->
    <section class="py-5">
        <div class="container">
            <h2 class="section-title">آخر الأخبار</h2>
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
                                            <span class="badge bg-danger">عاجل</span>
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
                                        <i class="fas fa-eye me-1"></i>قراءة المزيد
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            لا توجد أخبار منشورة حالياً.
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="text-center mt-4">
                <a href="news.php" class="btn btn-outline-primary btn-lg">عرض جميع الأخبار</a>
            </div>
        </div>
    </section>

    <!-- الفعاليات القادمة -->
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="section-title">الفعاليات القادمة</h2>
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
                                            <?php echo $event['registration_required'] ? 'تسجيل مطلوب' : 'مفتوح للجميع'; ?>
                                        </span>
                                        <a href="event-details.php?id=<?php echo $event['id']; ?>" class="btn btn-sm btn-primary">
                                            التفاصيل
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
                            لا توجد فعاليات قادمة حالياً.
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="text-center mt-4">
                <a href="events.php" class="btn btn-outline-primary btn-lg">عرض جميع الفعاليات</a>
            </div>
        </div>
    </section>

    <!-- الدورات المميزة -->
    <section class="py-5">
        <div class="container">
            <h2 class="section-title">دوراتنا التدريبية</h2>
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
                                                    <?php echo $course['duration']; ?> أشهر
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
                                                    <?php echo $course['remote_option'] ? 'عن بعد' : 'حضوري'; ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="card-footer bg-white">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="h5 text-primary mb-0"><?php echo number_format($course['price'], 2); ?> د.ج</span>
                                        <a href="course-details.php?id=<?php echo $course['id']; ?>" class="btn btn-primary btn-sm">
                                            التفاصيل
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
                            لا توجد دورات متاحة حالياً.
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="text-center mt-4">
                <a href="courses.php" class="btn btn-outline-primary btn-lg">عرض جميع الدورات</a>
            </div>
        </div>
    </section>

    <!-- المشاريع المميزة -->
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="section-title">مشاريع أعضائنا</h2>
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
                                        <small class="text-muted me-3">
                                            <i class="fas fa-calendar me-1"></i>
                                            <?php echo formatDate($project['created_at']); ?>
                                        </small>
                                    </div>
                                </div>
                                
                                <div class="card-footer bg-white">
                                    <a href="project-details.php?id=<?php echo $project['id']; ?>" class="btn btn-primary w-100">
                                        <i class="fas fa-eye me-1"></i>عرض المشروع
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            لا توجد مشاريع معروضة حالياً.
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="text-center mt-4">
                <a href="projects.php" class="btn btn-outline-primary btn-lg">عرض جميع المشاريع</a>
            </div>
        </div>
    </section>
</main>

<script>
// تفعيل العدادات
document.addEventListener('DOMContentLoaded', function() {
    animateCounter('students-count', 0, <?php echo $site_stats['total_users']; ?>, 2000);
    animateCounter('courses-count', 0, <?php echo $site_stats['total_courses']; ?>, 2000);
    animateCounter('projects-count', 0, <?php echo $site_stats['total_projects']; ?>, 2000);
    animateCounter('events-count', 0, <?php echo $site_stats['upcoming_events']; ?>, 2000);
});
</script>

<?php
require_once 'includes/footer.php';
?>