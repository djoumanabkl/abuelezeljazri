<?php
require_once 'includes/config.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';

$database = new Database();
$db = $database->getConnection();

// التحقق من وجود معرف الفعالية
if (!isset($_GET['id'])) {
    redirect('events.php');
}

$event_id = $_GET['id'];
$success = '';
$error = '';

// جلب بيانات الفعالية
$query = "SELECT e.*, 
                 (SELECT COUNT(*) FROM event_registrations WHERE event_id = e.id AND status = 'confirmed') as confirmed_registrations
          FROM events e 
          WHERE e.id = ? AND e.status = 'published'";
$stmt = $db->prepare($query);
$stmt->execute([$event_id]);
$event = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$event) {
    $error = "الفعالية غير موجودة";
    $pageTitle = "فعالية غير موجودة";
} else {
    $pageTitle = $event['title'];
    
    // زيادة عدد المشاهدات
    $update_query = "UPDATE events SET views = views + 1 WHERE id = ?";
    $update_stmt = $db->prepare($update_query);
    $update_stmt->execute([$event_id]);
}

require_once 'includes/header.php';

// أنواع الفعاليات
$event_types = [
    'local' => 'محلي',
    'state' => 'ولائي',
    'national' => 'وطني',
    'international' => 'دولي'
];

// جلب المتحدثين
$speakers_query = "SELECT * FROM event_speakers WHERE event_id = ? ORDER BY sort_order ASC";
$speakers_stmt = $db->prepare($speakers_query);
$speakers_stmt->execute([$event_id]);
$speakers = $speakers_stmt->fetchAll(PDO::FETCH_ASSOC);

// التحقق من تسجيل المستخدم الحالي
$is_registered = false;
$user_registration = null;
if (isset($_SESSION['user_id'])) {
    $registration_query = "SELECT * FROM event_registrations WHERE event_id = ? AND user_id = ?";
    $registration_stmt = $db->prepare($registration_query);
    $registration_stmt->execute([$event_id, $_SESSION['user_id']]);
    $user_registration = $registration_stmt->fetch(PDO::FETCH_ASSOC);
    $is_registered = $user_registration !== false;
}

// التحقق من إمكانية التسجيل
$can_register = $event && $event['registration_required'] && 
                strtotime($event['event_date']) >= strtotime(date('Y-m-d')) &&
                (!$event['registration_deadline'] || strtotime($event['registration_deadline']) >= strtotime(date('Y-m-d H:i:s'))) &&
                (!$event['max_attendees'] || ($event['confirmed_registrations'] < $event['max_attendees']));

// معالجة إلغاء التسجيل
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['cancel_registration'])) {
    if ($is_registered) {
        $cancel_query = "DELETE FROM event_registrations WHERE event_id = ? AND user_id = ?";
        $cancel_stmt = $db->prepare($cancel_query);
        
        if ($cancel_stmt->execute([$event_id, $_SESSION['user_id']])) {
            $success = "تم إلغاء التسجيل في الفعالية بنجاح";
            $is_registered = false;
            $user_registration = null;
            
            // تحديث عدد المسجلين
            $event['confirmed_registrations'] = max(0, $event['confirmed_registrations'] - 1);
        } else {
            $error = "حدث خطأ أثناء إلغاء التسجيل";
        }
    }
}
?>

<div class="container py-5">
    <?php if ($error && $error !== "الفعالية غير موجودة"): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <?php echo $error; ?>
        </div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle me-2"></i>
            <?php echo $success; ?>
        </div>
    <?php endif; ?>

    <?php if ($event): ?>
        <!-- مسار التنقل -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">الرئيسية</a></li>
                <li class="breadcrumb-item"><a href="events.php">الفعاليات</a></li>
                <li class="breadcrumb-item active"><?php echo htmlspecialchars($event['title']); ?></li>
            </ol>
        </nav>

        <div class="row">
            <!-- المحتوى الرئيسي -->
            <div class="col-lg-8">
                <!-- صورة الفعالية -->
                <div class="card mb-4 border-0 shadow-sm">
                    <?php if ($event['image_url']): ?>
                        <img src="assets/uploads/events/<?php echo $event['image_url']; ?>" 
                             class="card-img-top" 
                             alt="<?php echo htmlspecialchars($event['title']); ?>"
                             style="max-height: 400px; object-fit: cover;">
                    <?php else: ?>
                        <div class="card-img-top bg-primary text-white d-flex align-items-center justify-content-center" 
                             style="height: 300px;">
                            <i class="fas fa-calendar-alt fa-5x"></i>
                        </div>
                    <?php endif; ?>
                    
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <h1 class="card-title h3"><?php echo htmlspecialchars($event['title']); ?></h1>
                            <span class="badge bg-<?php 
                                switch($event['event_type']) {
                                    case 'local': echo 'secondary'; break;
                                    case 'state': echo 'info'; break;
                                    case 'national': echo 'success'; break;
                                    case 'international': echo 'danger'; break;
                                    default: echo 'primary';
                                }
                            ?> fs-6">
                                <?php echo $event_types[$event['event_type']] ?? $event['event_type']; ?>
                            </span>
                        </div>
                        
                        <p class="card-text lead"><?php echo nl2br(htmlspecialchars($event['description'])); ?></p>
                    </div>
                </div>

                <!-- معلومات الفعالية -->
                <div class="card mb-4 border-0 shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-info-circle me-2"></i>
                            معلومات الفعالية
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-calendar text-primary me-3 fa-lg"></i>
                                    <div>
                                        <strong>التاريخ</strong>
                                        <p class="mb-0"><?php echo date('Y-m-d', strtotime($event['event_date'])); ?></p>
                                        <?php if ($event['end_date']): ?>
                                            <small class="text-muted">إلى <?php echo date('Y-m-d', strtotime($event['end_date'])); ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-clock text-primary me-3 fa-lg"></i>
                                    <div>
                                        <strong>الوقت</strong>
                                        <p class="mb-0"><?php echo $event['event_time'] ? date('h:i A', strtotime($event['event_time'])) : 'سيتم الإعلان'; ?></p>
                                        <?php if ($event['end_time']): ?>
                                            <small class="text-muted">إلى <?php echo date('h:i A', strtotime($event['end_time'])); ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-map-marker-alt text-primary me-3 fa-lg"></i>
                                    <div>
                                        <strong>المكان</strong>
                                        <p class="mb-0"><?php echo htmlspecialchars($event['location']); ?></p>
                                        <?php if ($event['address']): ?>
                                            <small class="text-muted"><?php echo htmlspecialchars($event['address']); ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-users text-primary me-3 fa-lg"></i>
                                    <div>
                                        <strong>المسجلين</strong>
                                        <p class="mb-0"><?php echo $event['confirmed_registrations']; ?> / <?php echo $event['max_attendees'] > 0 ? $event['max_attendees'] : 'لا يوجد حد'; ?></p>
                                        <small class="text-muted">مقاعد متاحة</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <?php if ($event['organizer']): ?>
                            <div class="mt-3 pt-3 border-top">
                                <strong>المنظم:</strong> <?php echo htmlspecialchars($event['organizer']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- المتحدثون -->
                <?php if (count($speakers) > 0): ?>
                    <div class="card mb-4 border-0 shadow-sm">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0">
                                <i class="fas fa-microphone me-2"></i>
                                المتحدثون
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <?php foreach ($speakers as $speaker): ?>
                                    <div class="col-md-6 mb-4">
                                        <div class="d-flex align-items-start">
                                            <?php if ($speaker['image_url']): ?>
                                                <img src="assets/uploads/events/speakers/<?php echo $speaker['image_url']; ?>" 
                                                     class="rounded-circle me-3" 
                                                     style="width: 80px; height: 80px; object-fit: cover;" 
                                                     alt="<?php echo htmlspecialchars($speaker['name']); ?>">
                                            <?php else: ?>
                                                <div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center me-3" 
                                                     style="width: 80px; height: 80px;">
                                                    <i class="fas fa-user fa-2x"></i>
                                                </div>
                                            <?php endif; ?>
                                            <div>
                                                <h6 class="mb-1"><?php echo htmlspecialchars($speaker['name']); ?></h6>
                                                <?php if ($speaker['title']): ?>
                                                    <p class="text-muted mb-1"><?php echo htmlspecialchars($speaker['title']); ?></p>
                                                <?php endif; ?>
                                                <?php if ($speaker['organization']): ?>
                                                    <p class="text-muted mb-2"><?php echo htmlspecialchars($speaker['organization']); ?></p>
                                                <?php endif; ?>
                                                <?php if ($speaker['bio']): ?>
                                                    <p class="small text-muted"><?php echo nl2br(htmlspecialchars($speaker['bio'])); ?></p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- الشريط الجانبي -->
            <div class="col-lg-4">
                <!-- حالة التسجيل -->
                <div class="card mb-4 border-0 shadow-sm">
                    <div class="card-header bg-info text-white">
                        <h6 class="mb-0">
                            <i class="fas fa-user-check me-2"></i>
                            حالة التسجيل
                        </h6>
                    </div>
                    <div class="card-body text-center">
                        <?php if ($is_registered): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i>
                                <strong>مسجل بالفعل</strong>
                                <p class="mb-2">حالة التسجيل: <span class="badge bg-success"><?php echo $user_registration['status']; ?></span></p>
                                <p class="mb-3 small text-muted">
                                    <i class="fas fa-calendar me-1"></i>
                                    تاريخ التسجيل: <?php echo date('Y-m-d', strtotime($user_registration['registration_date'])); ?>
                                </p>
                                
                                <form method="POST" action="" class="mt-2">
                                    <button type="submit" name="cancel_registration" class="btn btn-outline-danger btn-sm" 
                                            onclick="return confirm('هل أنت متأكد من إلغاء التسجيل؟')">
                                        <i class="fas fa-times me-1"></i>إلغاء التسجيل
                                    </button>
                                </form>
                            </div>
                        <?php elseif ($can_register): ?>
                            <div class="alert alert-warning">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>التسجيل مطلوب</strong>
                                <p class="mb-3">يجب التسجيل للمشاركة في هذه الفعالية</p>
                                <a href="event-register.php?id=<?php echo $event['id']; ?>" class="btn btn-success w-100">
                                    <i class="fas fa-user-plus me-2"></i>التسجيل في الفعالية
                                </a>
                            </div>
                        <?php elseif ($event['registration_required']): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-times-circle me-2"></i>
                                <strong>لا يمكن التسجيل</strong>
                                <p class="mb-0 small">
                                    <?php if (strtotime($event['event_date']) < strtotime(date('Y-m-d'))): ?>
                                        الفعالية قد انتهت
                                    <?php elseif ($event['registration_deadline'] && strtotime($event['registration_deadline']) < strtotime(date('Y-m-d H:i:s'))): ?>
                                        انتهى وقت التسجيل
                                    <?php elseif ($event['max_attendees'] && $event['confirmed_registrations'] >= $event['max_attendees']): ?>
                                        اكتمل العدد
                                    <?php else: ?>
                                        التسجيل غير متاح حالياً
                                    <?php endif; ?>
                                </p>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>التسجيل غير مطلوب</strong>
                                <p class="mb-0 small">يمكنك الحضور دون تسجيل مسبق</p>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($event['registration_deadline']): ?>
                            <div class="mt-3 pt-3 border-top">
                                <small class="text-muted">
                                    <i class="fas fa-hourglass-end me-1"></i>
                                    آخر موعد للتسجيل: 
                                    <?php echo date('Y-m-d H:i', strtotime($event['registration_deadline'])); ?>
                                </small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- إحصائيات الفعالية -->
                <div class="card mb-4 border-0 shadow-sm">
                    <div class="card-header bg-warning text-dark">
                        <h6 class="mb-0">
                            <i class="fas fa-chart-bar me-2"></i>
                            إحصائيات الفعالية
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span>المشاهدات:</span>
                            <strong><?php echo $event['views'] ?? 0; ?></strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>المسجلين:</span>
                            <strong><?php echo $event['confirmed_registrations']; ?></strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>السعة:</span>
                            <strong><?php echo $event['max_attendees'] > 0 ? $event['max_attendees'] : 'غير محددة'; ?></strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>النوع:</span>
                            <strong><?php echo $event_types[$event['event_type']] ?? $event['event_type']; ?></strong>
                        </div>
                    </div>
                </div>

                <!-- فعاليات مشابهة -->
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-secondary text-white">
                        <h6 class="mb-0">
                            <i class="fas fa-calendar-alt me-2"></i>
                            فعاليات مشابهة
                        </h6>
                    </div>
                    <div class="card-body">
                        <?php
                        $similar_query = "SELECT id, title, event_date, location 
                                         FROM events 
                                         WHERE event_type = ? AND id != ? AND status = 'published' AND event_date >= CURDATE() 
                                         ORDER BY event_date ASC 
                                         LIMIT 3";
                        $similar_stmt = $db->prepare($similar_query);
                        $similar_stmt->execute([$event['event_type'], $event_id]);
                        $similar_events = $similar_stmt->fetchAll(PDO::FETCH_ASSOC);
                        ?>
                        
                        <?php if (count($similar_events) > 0): ?>
                            <?php foreach ($similar_events as $similar): ?>
                                <div class="mb-3 pb-2 border-bottom">
                                    <h6 class="small mb-1">
                                        <a href="event-details.php?id=<?php echo $similar['id']; ?>" class="text-decoration-none">
                                            <?php echo htmlspecialchars($similar['title']); ?>
                                        </a>
                                    </h6>
                                    <small class="text-muted">
                                        <i class="fas fa-calendar me-1"></i>
                                        <?php echo date('Y-m-d', strtotime($similar['event_date'])); ?>
                                        <br>
                                        <i class="fas fa-map-marker-alt me-1"></i>
                                        <?php echo htmlspecialchars($similar['location']); ?>
                                    </small>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted text-center mb-0">لا توجد فعاليات مشابهة</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

    <?php else: ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
                <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                <h4 class="text-muted">الفعالية غير موجودة</h4>
                <p class="text-muted">قد تكون الفعالية قد تم حذفها أو لا يوجد صلاحية للوصول إليها.</p>
                <a href="events.php" class="btn btn-primary">العودة إلى الفعاليات</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
require_once 'includes/footer.php';
?>