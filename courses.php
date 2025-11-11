<?php
$pageTitle = "الدورات التدريبية";
require_once 'includes/config.php';
require_once 'includes/header.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';

$database = new Database();
$db = $database->getConnection();

// فلترة الدورات
$category = isset($_GET['category']) ? $_GET['category'] : '';
$level = isset($_GET['level']) ? $_GET['level'] : '';

$query = "SELECT c.*, u.full_name as instructor_name 
          FROM courses c 
          JOIN users u ON c.instructor_id = u.id 
          WHERE c.status = 'published'";

$params = [];

if (!empty($category)) {
    $query .= " AND c.category = ?";
    $params[] = $category;
}

if (!empty($level)) {
    $query .= " AND c.level = ?";
    $params[] = $level;
}

$query .= " ORDER BY c.created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$courses = $stmt->fetchAll();

// فئات الدورات
$categories = [
    'programming' => 'برمجة',
    'electronics' => 'إلكترونيات',
    'microcontrollers' => 'متحكمات',
    'ai' => 'ذكاء اصطناعي',
    'iot' => 'إنترنت الأشياء',
    'robotics' => 'روبوتات',
    'web_development' => 'تطوير الويب',
    'mobile_apps' => 'تطبيقات الجوال',
    'data_science' => 'علم البيانات',
    'cyber_security' => 'الأمن السيبراني'
];

// مستويات الدورات
$levels = [
    'beginner' => 'مبتدئ',
    'intermediate' => 'متوسط',
    'advanced' => 'متقدم'
];
?>

<div class="container py-5">
    <div class="row">
        <div class="col-12">
            <h1 class="section-title">الدورات التدريبية</h1>
            <p class="text-center text-muted mb-5">اختر الدورة التي تناسب اهتماماتك وتطوير مهاراتك</p>
        </div>
    </div>

    <!-- فلترة الدورات -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <label for="category" class="form-label">التصنيف</label>
                            <select name="category" id="category" class="form-select">
                                <option value="">جميع التصنيفات</option>
                                <?php foreach($categories as $key => $value): ?>
                                    <option value="<?php echo $key; ?>" <?php echo $category == $key ? 'selected' : ''; ?>>
                                        <?php echo $value; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="level" class="form-label">المستوى</label>
                            <select name="level" id="level" class="form-select">
                                <option value="">جميع المستويات</option>
                                <?php foreach($levels as $key => $value): ?>
                                    <option value="<?php echo $key; ?>" <?php echo $level == $key ? 'selected' : ''; ?>>
                                        <?php echo $value; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary me-2">تصفية</button>
                            <a href="courses.php" class="btn btn-outline-secondary">إعادة تعيين</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- قائمة الدورات -->
    <div class="row">
        <?php if (count($courses) > 0): ?>
            <?php foreach($courses as $course): ?>
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card h-100 course-card">
                    <img src="assets/uploads/<?php echo $course['image']; ?>" class="card-img-top lazy" alt="<?php echo $course['title']; ?>" loading="lazy" style="height: 200px; object-fit: cover;">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="badge bg-primary"><?php echo $categories[$course['category']] ?? $course['category']; ?></span>
                            <span class="badge bg-secondary"><?php echo $levels[$course['level']] ?? $course['level']; ?></span>
                        </div>
                        <h3 class="card-title h5"><?php echo $course['title']; ?></h3>
                        <p class="card-text"><?php echo truncateText($course['description'], 100); ?></p>
                        
                        <div class="course-meta mb-3">
                            <div class="d-flex justify-content-between text-muted small">
                                <span><i class="fas fa-clock me-1"></i> <?php echo $course['duration']; ?> أشهر</span>
                                <span><i class="fas fa-users me-1"></i> <?php echo $course['max_students']; ?> مقعد</span>
                            </div>
                            <div class="d-flex justify-content-between text-muted small mt-1">
                                <span><i class="fas fa-user-tie me-1"></i> <?php echo $course['instructor_name']; ?></span>
                                <span><i class="fas fa-laptop-house me-1"></i> <?php echo $course['remote_option'] ? 'عن بعد' : 'حضوري'; ?></span>
                            </div>
                        </div>
                        
                        <?php if ($course['start_date']): ?>
                        <div class="alert alert-info small mb-3">
                            <i class="fas fa-calendar me-1"></i> 
                            يبدأ في: <?php echo date('Y-m-d', strtotime($course['start_date'])); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer bg-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="h5 text-primary mb-0"><?php echo number_format($course['price'], 2); ?> د.ج</span>
                            <div>
                                <a href="course-details.php?id=<?php echo $course['id']; ?>" class="btn btn-primary btn-sm">التفاصيل</a>
                                <?php if (isLoggedIn()): ?>
                                    <a href="course-enroll.php?id=<?php echo $course['id']; ?>" class="btn btn-outline-success btn-sm">التسجيل</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="alert alert-info text-center">
                    <i class="fas fa-info-circle me-2"></i>
                    لا توجد دورات متاحة حالياً.
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>