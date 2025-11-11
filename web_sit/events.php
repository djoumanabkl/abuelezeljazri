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
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 9;
$offset = ($page - 1) * $limit;

// بناء الاستعلام الأساسي
$query = "SELECT e.*, 
                 (SELECT COUNT(*) FROM event_registrations WHERE event_id = e.id AND status = 'confirmed') as confirmed_registrations
          FROM events e 
          WHERE e.status = 'published'";

$count_query = "SELECT COUNT(*) as total FROM events e WHERE e.status = 'published'";

$params = [];
$count_params = [];

if (!empty($type)) {
    $query .= " AND e.event_type = ?";
    $count_query .= " AND e.event_type = ?";
    $params[] = $type;
    $count_params[] = $type;
}

if ($status === 'upcoming') {
    $query .= " AND e.event_date >= CURDATE()";
    $count_query .= " AND e.event_date >= CURDATE()";
} elseif ($status === 'past') {
    $query .= " AND e.event_date < CURDATE()";
    $count_query .= " AND e.event_date < CURDATE()";
}

// إضافة الترتيب والحدود
$query .= " ORDER BY e.event_date ASC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;

// جلب الفعاليات
$stmt = $db->prepare($query);
$stmt->execute($params);
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

// جلب العدد الإجمالي
$count_stmt = $db->prepare($count_query);
$count_stmt->execute($count_params);
$total_result = $count_stmt->fetch(PDO::FETCH_ASSOC);
$total_events = $total_result ? $total_result['total'] : 0;
$total_pages = ceil($total_events / $limit);

// أنواع الفعاليات
$event_types = [
    'local' => 'محلي',
    'state' => 'ولائي', 
    'national' => 'وطني',
    'international' => 'دولي'
];

// جلب الفعاليات القادمة القريبة (للإشعار)
$upcoming_query = "SELECT * FROM events 
                   WHERE status = 'published' AND event_date >= CURDATE() 
                   ORDER BY event_date ASC 
                   LIMIT 3";
$upcoming_stmt = $db->prepare($upcoming_query);
$upcoming_stmt->execute();
$upcoming_events = $upcoming_stmt->fetchAll(PDO::FETCH_ASSOC);

// جلب الإحصائيات
$upcoming_count_query = "SELECT COUNT(*) as count FROM events WHERE status = 'published' AND event_date >= CURDATE()";
$upcoming_count_stmt = $db->prepare($upcoming_count_query);
$upcoming_count_stmt->execute();
$upcoming_count = $upcoming_count_stmt->fetch(PDO::FETCH_ASSOC);

$featured_query = "SELECT COUNT(*) as count FROM events WHERE status = 'published' AND featured = 1";
$featured_stmt = $db->prepare($featured_query);
$featured_stmt->execute();
$featured_count = $featured_stmt->fetch(PDO::FETCH_ASSOC);

$views_query = "SELECT SUM(views) as total_views FROM events WHERE status = 'published'";
$views_stmt = $db->prepare($views_query);
$views_stmt->execute();
$views_result = $views_stmt->fetch(PDO::FETCH_ASSOC);
?>

<div class="container py-5">
    <div class="row">
        <div class="col-12">
            <h1 class="section-title">فعاليات النادي</h1>
            <p class="text-center text-muted mb-5">انضم إلى فعالياتنا وورش العمل لتطوير مهاراتك</p>
        </div>
    </div>

    <!-- الفعاليات القادمة القريبة -->
    <?php if (count($upcoming_events) > 0 && $status === 'upcoming'): ?>
    <div class="row mb-5">
        <div class="col-12">
            <div class="alert alert-success border-0 shadow-sm">
                <div class="d-flex align-items-center">
                    <i class="fas fa-calendar-check fa-2x me-3"></i>
                    <div class="flex-grow-1">
                        <h5 class="mb-2">فعاليات قادمة قريباً</h5>
                        <div class="row">
                            <?php foreach($upcoming_events as $upcoming): ?>
                                <div class="col-md-4 mb-2">
                                    <div class="d-flex align-items-center">
                                        <div class="bg-white text-success rounded p-2 me-3">
                                            <i class="fas fa-calendar-day"></i>
                                        </div>
                                        <div>
                                            <a href="event-details.php?id=<?php echo $upcoming['id']; ?>" class="text-success text-decoration-none fw-bold">
                                                <?php echo htmlspecialchars($upcoming['title']); ?>
                                            </a>
                                            <br>
                                            <small class="text-muted">
                                                <?php echo date('Y-m-d', strtotime($upcoming['event_date'])); ?>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- فلترة الفعاليات -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <label for="status" class="form-label">حالة الفعالية</label>
                            <select name="status" id="status" class="form-select">
                                <option value="upcoming" <?php echo $status == 'upcoming' ? 'selected' : ''; ?>>الفعاليات القادمة</option>
                                <option value="past" <?php echo $status == 'past' ? 'selected' : ''; ?>>الفعاليات الماضية</option>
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
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-filter me-1"></i>تصفية
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- إحصائيات -->
    <div class="row mb-4">
        <div class="col-md-3 col-6">
            <div class="card text-center bg-primary text-white border-0 shadow-sm">
                <div class="card-body py-3">
                    <h4 class="mb-0"><?php echo $total_events; ?></h4>
                    <small class="opacity-75">إجمالي الفعاليات</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card text-center bg-success text-white border-0 shadow-sm">
                <div class="card-body py-3">
                    <h4 class="mb-0">
                        <?php echo $upcoming_count ? $upcoming_count['count'] : 0; ?>
                    </h4>
                    <small class="opacity-75">قادمة</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card text-center bg-warning text-white border-0 shadow-sm">
                <div class="card-body py-3">
                    <h4 class="mb-0">
                        <?php echo $featured_count ? $featured_count['count'] : 0; ?>
                    </h4>
                    <small class="opacity-75">مميزة</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card text-center bg-info text-white border-0 shadow-sm">
                <div class="card-body py-3">
                    <h4 class="mb-0">
                        <?php echo $views_result ? ($views_result['total_views'] ?? 0) : 0; ?>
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
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="card h-100 event-card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-4">
                                    <div class="event-date-card text-center">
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
                                    
                                    <!-- حالة الفعالية -->
                                    <div class="mt-2 text-center">
                                        <?php
                                        $event_date = strtotime($event['event_date']);
                                        $today = strtotime(date('Y-m-d'));
                                        $days_diff = ($event_date - $today) / (60 * 60 * 24);
                                        
                                        if ($days_diff < 0) {
                                            echo '<span class="badge bg-secondary">منتهية</span>';
                                        } elseif ($days_diff <= 7) {
                                            echo '<span class="badge bg-danger">قريباً</span>';
                                        } elseif ($days_diff <= 30) {
                                            echo '<span class="badge bg-warning">قادمة</span>';
                                        } else {
                                            echo '<span class="badge bg-success">مستقبلية</span>';
                                        }
                                        ?>
                                    </div>
                                </div>
                                <div class="col-8">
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
                                        <?php echo truncateText($event['description'], 80); ?>
                                    </p>
                                    
                                    <div class="event-details">
                                        <div class="row">
                                            <div class="col-12 mb-2">
                                                <small class="text-muted">
                                                    <i class="fas fa-clock me-1"></i>
                                                    <?php echo $event['event_time'] ? date('h:i A', strtotime($event['event_time'])) : 'سيتم الإعلان'; ?>
                                                </small>
                                            </div>
                                            <div class="col-12 mb-2">
                                                <small class="text-muted">
                                                    <i class="fas fa-map-marker-alt me-1"></i>
                                                    <?php echo htmlspecialchars($event['location']); ?>
                                                </small>
                                            </div>
                                            <div class="col-12">
                                                <small class="text-muted">
                                                    <i class="fas fa-users me-1"></i>
                                                    <?php echo $event['confirmed_registrations']; ?> مسجل
                                                    <?php if ($event['max_attendees'] > 0): ?>
                                                        / <?php echo $event['max_attendees']; ?> 
                                                    <?php endif; ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card-footer bg-white">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <?php if ($event['registration_required']): ?>
                                        <span class="badge bg-success">
                                            <i class="fas fa-user-check me-1"></i>
                                            تسجيل مطلوب
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-info">
                                            <i class="fas fa-door-open me-1"></i>
                                            مفتوح للجميع
                                        </span>
                                    <?php endif; ?>
                                    
                                    <?php if ($event['featured']): ?>
                                        <span class="badge bg-warning ms-1">
                                            <i class="fas fa-star me-1"></i>
                                            مميزة
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <!-- زر التفاصيل -->
                                    <a href="event-details.php?id=<?php echo $event['id']; ?>" class="btn btn-primary btn-sm">
                                        <i class="fas fa-info-circle me-1"></i>التفاصيل
                                    </a>
                                    
                                    <!-- زر التسجيل (يظهر فقط للفعاليات القادمة التي تتطلب تسجيل) -->
                                    <?php 
                                    $event_date = strtotime($event['event_date']);
                                    $today = strtotime(date('Y-m-d'));
                                    $can_register = $event['registration_required'] && 
                                                    $event_date >= $today &&
                                                    (!$event['registration_deadline'] || strtotime($event['registration_deadline']) >= time()) &&
                                                    (!$event['max_attendees'] || $event['confirmed_registrations'] < $event['max_attendees']);
                                    
                                    if ($can_register): 
                                    ?>
                                        <a href="event-register.php?id=<?php echo $event['id']; ?>" class="btn btn-success btn-sm">
                                            <i class="fas fa-user-plus me-1"></i>تسجيل
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center py-5">
                        <i class="fas fa-calendar-times fa-4x text-muted mb-3"></i>
                        <h4 class="text-muted">لا توجد فعاليات</h4>
                        <p class="text-muted mb-4">
                            <?php echo (!empty($type) || $status !== 'upcoming') ? 
                                'لم يتم العثور على فعاليات تطابق معايير البحث.' : 
                                'لا توجد فعاليات قادمة حالياً.'; 
                            ?>
                        </p>
                        <div class="d-flex justify-content-center gap-3">
                            <?php if (isAdmin()): ?>
                                <a href="admin/events.php" class="btn btn-primary">
                                    <i class="fas fa-plus me-1"></i>إضافة فعالية جديدة
                                </a>
                            <?php endif; ?>
                            <a href="events.php" class="btn btn-outline-primary">عرض جميع الفعاليات</a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- الترقيم -->
    <?php if ($total_pages > 1): ?>
    <div class="row mt-4">
        <div class="col-12">
            <nav aria-label="ترقيم الصفحات">
                <ul class="pagination justify-content-center">
                    <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?php 
                                $query_params = $_GET;
                                $query_params['page'] = $page - 1;
                                echo http_build_query($query_params); 
                            ?>">
                                السابق
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?<?php 
                                $query_params = $_GET;
                                $query_params['page'] = $i;
                                echo http_build_query($query_params); 
                            ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                    <?php endfor; ?>

                    <?php if ($page < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?php 
                                $query_params = $_GET;
                                $query_params['page'] = $page + 1;
                                echo http_build_query($query_params); 
                            ?>">
                                التالي
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
.event-card {
    transition: all 0.3s ease;
}

.event-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.15);
}

.event-date-card {
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    color: white;
    border-radius: 8px;
    padding: 10px;
}

.event-day {
    font-weight: bold;
    line-height: 1;
}

.event-month, .event-year {
    line-height: 1.2;
}

.pagination .page-item.active .page-link {
    background-color: var(--secondary-color);
    border-color: var(--secondary-color);
}

@media (max-width: 768px) {
    .event-date-card {
        padding: 8px;
    }
    
    .event-day {
        font-size: 1.2rem;
    }
    
    .btn-sm {
        font-size: 0.75rem;
        padding: 0.2rem 0.4rem;
    }
    
    .card-footer .d-flex {
        flex-direction: column;
        gap: 10px;
    }
    
    .card-footer .d-flex > div {
        width: 100%;
        text-align: center;
    }
}
</style>

<script>
// تحسين تجربة المستخدم
document.addEventListener('DOMContentLoaded', function() {
    // إضافة تأثيرات تفاعلية
    const eventCards = document.querySelectorAll('.event-card');
    
    eventCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
    
    // تحديث حالة الفلاتر
    const statusFilter = document.getElementById('status');
    const typeFilter = document.getElementById('type');
    
    if (statusFilter && typeFilter) {
        statusFilter.addEventListener('change', function() {
            this.form.submit();
        });
        
        typeFilter.addEventListener('change', function() {
            this.form.submit();
        });
    }
});
</script>

<?php
require_once 'includes/footer.php';
?>