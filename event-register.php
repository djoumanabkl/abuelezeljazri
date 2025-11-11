<?php
$pageTitle = "التسجيل في الفعالية";
require_once 'includes/config.php';

// التحقق من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    redirect('login.php');
}

require_once 'includes/header.php';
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
} else {
    // التحقق من إمكانية التسجيل
    $can_register = $event['registration_required'] && 
                    strtotime($event['event_date']) >= strtotime(date('Y-m-d')) &&
                    (!$event['registration_deadline'] || strtotime($event['registration_deadline']) >= strtotime(date('Y-m-d H:i:s'))) &&
                    (!$event['max_attendees'] || ($event['confirmed_registrations'] < $event['max_attendees']));

    if (!$can_register) {
        $error = "لا يمكن التسجيل في هذه الفعالية حالياً";
    }

    // التحقق من عدم التسجيل مسبقاً
    $registration_query = "SELECT * FROM event_registrations WHERE event_id = ? AND user_id = ?";
    $registration_stmt = $db->prepare($registration_query);
    $registration_stmt->execute([$event_id, $_SESSION['user_id']]);
    $existing_registration = $registration_stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing_registration) {
        $error = "أنت مسجل بالفعل في هذه الفعالية";
    }
}

// معالجة التسجيل
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register'])) {
    if (!$error) {
        $notes = sanitizeInput($_POST['notes'] ?? '');

        $query = "INSERT INTO event_registrations (event_id, user_id, notes) VALUES (?, ?, ?)";
        $stmt = $db->prepare($query);
        
        if ($stmt->execute([$event_id, $_SESSION['user_id'], $notes])) {
            $success = "تم التسجيل في الفعالية بنجاح!";
            
            // تسجيل النشاط
            $activity_query = "INSERT INTO user_activities (user_id, activity_type, description, ip_address, user_agent) 
                              VALUES (?, 'event_registration', 'تم التسجيل في فعالية: {$event['title']}', ?, ?)";
            $activity_stmt = $db->prepare($activity_query);
            $activity_stmt->execute([
                $_SESSION['user_id'],
                $_SERVER['REMOTE_ADDR'],
                $_SERVER['HTTP_USER_AGENT']
            ]);
            
            // إرسال إشعار للمدير
            $notification_query = "INSERT INTO notifications (user_id, title, message, type) 
                                  VALUES (1, 'تسجيل جديد', 'تم تسجيل مستخدم جديد في الفعالية: {$event['title']}', 'registration')";
            $db->exec($notification_query);
            
            // إعادة التوجيه بعد 3 ثوان
            echo '<script>setTimeout(function() { window.location.href = "event-details.php?id=' . $event_id . '"; }, 3000);</script>';
        } else {
            $error = "حدث خطأ أثناء التسجيل";
        }
    }
}
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-user-plus me-2"></i>التسجيل في الفعالية
                    </h5>
                </div>
                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <?php echo $error; ?>
                        </div>
                        <div class="text-center">
                            <a href="events.php" class="btn btn-primary">العودة إلى الفعاليات</a>
                            <a href="event-details.php?id=<?php echo $event_id; ?>" class="btn btn-secondary">تفاصيل الفعالية</a>
                        </div>
                    <?php elseif ($success): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle me-2"></i>
                            <?php echo $success; ?>
                            <br><small>سيتم توجيهك إلى صفحة الفعالية خلال 3 ثوان...</small>
                        </div>
                    <?php elseif ($event): ?>
                        <!-- معلومات الفعالية -->
                        <div class="card mb-4 border-0 bg-light">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($event['title']); ?></h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <p class="mb-1"><strong>التاريخ:</strong> <?php echo date('Y-m-d', strtotime($event['event_date'])); ?></p>
                                        <p class="mb-1"><strong>الوقت:</strong> <?php echo $event['event_time'] ? date('h:i A', strtotime($event['event_time'])) : 'سيتم الإعلان'; ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <p class="mb-1"><strong>المكان:</strong> <?php echo htmlspecialchars($event['location']); ?></p>
                                        <p class="mb-0"><strong>المسجلين:</strong> <?php echo $event['confirmed_registrations']; ?>/<?php echo $event['max_attendees'] > 0 ? $event['max_attendees'] : '∞'; ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- معلومات المستخدم -->
                        <div class="card mb-4 border-0 bg-light">
                            <div class="card-header bg-light">
                                <h6 class="mb-0">معلومات المسجل</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <p><strong>الاسم:</strong> <?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
                                        <p><strong>البريد الإلكتروني:</strong> <?php echo htmlspecialchars($_SESSION['email']); ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <p><strong>رقم الهاتف:</strong> 
                                            <?php
                                            $user_query = "SELECT phone FROM users WHERE id = ?";
                                            $user_stmt = $db->prepare($user_query);
                                            $user_stmt->execute([$_SESSION['user_id']]);
                                            $user_phone = $user_stmt->fetch(PDO::FETCH_ASSOC);
                                            echo $user_phone['phone'] ?: 'غير محدد';
                                            ?>
                                        </p>
                                        <p><strong>تاريخ التسجيل:</strong> <?php echo date('Y-m-d H:i'); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- نموذج التسجيل -->
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="notes" class="form-label">ملاحظات إضافية (اختياري)</label>
                                <textarea class="form-control" id="notes" name="notes" rows="4" 
                                          placeholder="أضف أي ملاحظات أو متطلبات خاصة..."></textarea>
                            </div>

                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>ملاحظة:</strong> 
                                <?php if ($event['registration_deadline']): ?>
                                    آخر موعد للتسجيل: <?php echo date('Y-m-d H:i', strtotime($event['registration_deadline'])); ?>
                                <?php else: ?>
                                    لا يوجد موعد نهائي للتسجيل
                                <?php endif; ?>
                            </div>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="event-details.php?id=<?php echo $event_id; ?>" class="btn btn-secondary me-md-2">إلغاء</a>
                                <button type="submit" name="register" class="btn btn-success">
                                    <i class="fas fa-check me-1"></i>تأكيد التسجيل
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>