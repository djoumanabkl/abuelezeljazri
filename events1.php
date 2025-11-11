<?php
$pageTitle = "الفعاليات";
require_once 'includes/config.php';
require_once 'includes/header.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';

$database = new Database();
$db = $database->getConnection();

// معالجة البحث والتصفية
$type = isset($_GET['type']) ? $_GET['type'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : 'upcoming';

// بناء الاستعلام
$query = "SELECT e.* 
          FROM events e 
          WHERE e.status = 'published'";

$params = [];

if (!empty($type)) {
    $query .= " AND e.event_type = ?";
    $params[] = $type;
}

if ($status === 'upcoming') {
    $query .= " AND e.event_date >= CURDATE()";
} elseif ($status === 'past') {
    $query .= " AND e.event_date < CURDATE()";
}

$query .= " ORDER BY e.event_date ASC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

// أنواع الفعاليات
$event_types = [
    'local' => 'محلي',
    'state' => 'ولائي', 
    'national' => 'وطني',
    'international' => 'دولي'
];
?>

<div class="container py-5">
    <div class="row">
        <div class="col-12">
            <h1 class="section-title">فعاليات النادي</h1>
            <p class="text-center text-muted mb-5">انضم إلى فعالياتنا وورش العمل لتطوير مهاراتك</p>
        </div>
    </div>

    <!-- فلترة الفعاليات -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <label for="status" class="form-label">حالة الفعالية</label>
                            <select name="status" id="status" class="form-select">
                                <option value="upcoming" <?php echo $status == 'upcoming' ? 'selected' : ''; ?>>القادمة</option>
                                <option value="past" <?php echo $status == 'past' ? 'selected' : ''; ?>>الماضية</option>
                                <option value="all" <?php echo $status == 'all' ? 'selected' : ''; ?>>جميع الفعاليات</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="type" class="form-label">نوع الفعالية</label>
                            <select name="type" id="type" class="form-select">
                                <option value="">جميع الأنواع</option>
                                <?php foreach($event_types as $key => $value): ?>
                                    <option value="<?php echo $key; ?>" <?php echo $type == $key ? 'selected' : ''; ?>>
                                        <?php echo $value; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">تصفية</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- إحصائيات -->
    <div class="row mb-4">
        <div class="col-md-3 col-6">
            <div class="card text-center bg-primary text-white">
                <div class="card-body py-3">
                    <h4 class="mb-0"><?php echo count($events); ?></h4>
                    <small class="opacity-75">إجمالي الفعاليات</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card text-center bg-success text-white">
                <div class="card-body py-3">
                    <h4 class="mb-0">
                        <?php
                        $upcoming_query = "SELECT COUNT(*) as count FROM events WHERE status = 'published' AND event_date >= CURDATE()";
                        $upcoming_stmt = $db->prepare($upcoming_query);
                        $upcoming_stmt->execute();
                        echo $upcoming_stmt->fetch(PDO::FETCH_ASSOC)['count'];
                        ?>
                    </h4>
                    <small class="opacity-75">قادمة</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card text-center bg-warning text-white">
                <div class="card-body py-3">
                    <h4 class="mb-0">
                        <?php
                        $featured_query = "SELECT COUNT(*) as count FROM events WHERE status = 'published' AND featured = 1";
                        $featured_stmt = $db->prepare($featured_query);
                        $featured_stmt->execute();
                        echo $featured_stmt->fetch(PDO::FETCH_ASSOC)['count'];
                        ?>
                    </h4>
                    <small class="opacity-75">مميزة</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card text-center bg-info text-white">
                <div class="card-body py-3">
                    <h4 class="mb-0">
                        <?php
                        $views_query = "SELECT SUM(views) as total_views FROM events WHERE status = 'published'";
                        $views_stmt = $db->prepare($views_query);
                        $views_stmt->execute();
                        echo $views_stmt->fetch(PDO::FETCH_ASSOC)['total_views'] ?? 0;
                        ?>
                    </h4>
                    <small class="opacity-75">مشاهدة</small>
                </div>
            </div>
        </div>
    </div>

    <!-- قائمة الفعاليات -->
    <div class="row">
        <?php if (count($events) > 0): ?>
            <?php foreach($events as $event): ?>
                <div class="col-lg-6 mb-4">
                    <div class="card h-100 event-card">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3 text-center">
                                    <div class="event-date-card bg-primary text-white rounded p-3">
                                        <div class="event-day h4 mb-0">
                                            <?php echo date('d', strtotime($event['event_date'])); ?>
                                        </div>
                                        <div class="event-month small">
                                            <?php
                                            $months = [
                                                'January' => 'يناير', 'February' => 'فبراير', 'March' => 'مارس',
                                                'April' => 'أبريل', 'May' => 'مايو', 'June' => 'يونيو',
                                                'July' => 'يوليو', 'August' => 'أغسطس', 'September' => 'سبتمبر',
                                                'October' => 'أكتوبر', 'November' => 'نوفمبر', 'December' => 'ديسمبر'
                                            ];
                                            $english_month = date('F', strtotime($event['event_date']));
                                            echo $months[$english_month] ?? $english_month;
                                            ?>
                                        </div>
                                        <div class="event-year small">
                                            <?php echo date('Y', strtotime($event['event_date'])); ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-9">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h5 class="card-title mb-1"><?php echo htmlspecialchars($event['title']); ?></h5>
                                        <span class="badge bg-<?php 
                                            switch($event['event_type']) {
                                                case 'local': echo 'secondary'; break;
                                                case 'state': echo 'info'; break;
                                                case 'national': echo 'success'; break;
                                                case 'international': echo 'danger'; break;
                                                default: echo 'primary';
                                            }
                                        ?>">
                                            <?php echo $event_types[$event['event_type']] ?? $event['event_type']; ?>
                                        </span>
                                    </div>
                                    
                                    <p class="card-text text-muted small mb-3">
                                        <?php echo truncateText($event['description'], 120); ?>
                                    </p>
                                    
                                    <div class="event-details">
                                        <div class="row">
                                            <div class="col-6">
                                                <small class="text-muted">
                                                    <i class="fas fa-clock me-1"></i>
                                                    <?php echo $event['event_time'] ? date('h:i A', strtotime($event['event_time'])) : 'سيتم الإعلان'; ?>
                                                </small>
                                            </div>
                                            <div class="col-6">
                                                <small class="text-muted">
                                                    <i class="fas fa-map-marker-alt me-1"></i>
                                                    <?php echo htmlspecialchars($event['location']); ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="d-flex justify-content-between align-items-center mt-3">
                                        <div>
                                            <?php if ($event['registration_required']): ?>
                                                <span class="badge bg-success">
                                                    <i class="fas fa-users me-1"></i>
                                                    تسجيل مطلوب
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <a href="event-details.php?id=<?php echo $event['id']; ?>" class="btn btn-primary btn-sm">
                                                التفاصيل
                                            </a>
                                            <?php if ($event['registration_required'] && $status === 'upcoming'): ?>
                                                <a href="event-register.php?id=<?php echo $event['id']; ?>" class="btn btn-success btn-sm">
                                                    تسجيل
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="fas fa-calendar-times fa-4x text-muted mb-3"></i>
                        <h4 class="text-muted">لا توجد فعاليات</h4>
                        <p class="text-muted mb-4">
                            <?php echo (!empty($type) || $status !== 'upcoming') ? 
                                'لم يتم العثور على فعاليات تطابق معايير البحث.' : 
                                'لا توجد فعاليات قادمة حالياً.'; 
                            ?>
                        </p>
                        <?php if (isAdmin()): ?>
                            <a href="admin/events.php" class="btn btn-primary">إضافة فعالية جديدة</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.event-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    border: none;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.event-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 20px rgba(0,0,0,0.15);
}

.event-date-card {
    min-width: 80px;
}

.event-day {
    font-weight: bold;
    line-height: 1;
}

.event-month, .event-year {
    line-height: 1.2;
}
</style>

<?php
require_once 'includes/footer.php';
?>