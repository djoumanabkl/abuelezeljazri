<?php
$pageTitle = "الملف الشخصي";
require_once 'includes/config.php';

// التحقق من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    redirect('login.php');
}

require_once 'includes/header.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';

$database = new Database();
$db = $database->getConnection();

$success = '';
$error = '';
$user = [];

// جلب بيانات المستخدم
$query = "SELECT * FROM users WHERE id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    $error = "المستخدم غير موجود";
}

// معالجة تحديث البيانات الشخصية
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $full_name = sanitizeInput($_POST['full_name']);
    $phone = sanitizeInput($_POST['phone']);
    $address = sanitizeInput($_POST['address']);
    $age = sanitizeInput($_POST['age']);
    $gender = sanitizeInput($_POST['gender']);
    $education_level = sanitizeInput($_POST['education_level']);
    
    $query = "UPDATE users SET full_name = ?, phone = ?, address = ?, age = ?, gender = ?, education_level = ?, updated_at = NOW() WHERE id = ?";
    $stmt = $db->prepare($query);
    
    if ($stmt->execute([$full_name, $phone, $address, $age, $gender, $education_level, $_SESSION['user_id']])) {
        $_SESSION['full_name'] = $full_name;
        $success = "تم تحديث البيانات الشخصية بنجاح";
        
        // تسجيل النشاط
        $activity_query = "INSERT INTO user_activities (user_id, activity_type, description, ip_address, user_agent) 
                          VALUES (?, 'profile_update', 'تم تحديث البيانات الشخصية', ?, ?)";
        $activity_stmt = $db->prepare($activity_query);
        $activity_stmt->execute([
            $_SESSION['user_id'],
            $_SERVER['REMOTE_ADDR'],
            $_SERVER['HTTP_USER_AGENT']
        ]);
        
        // إعادة تحميل بيانات المستخدم
        $query = "SELECT * FROM users WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
        $error = "حدث خطأ أثناء تحديث البيانات";
    }
}

// معالجة تغيير كلمة المرور
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // التحقق من كلمة المرور الحالية
    if (!password_verify($current_password, $user['password'])) {
        $error = "كلمة المرور الحالية غير صحيحة";
    } elseif (strlen($new_password) < 6) {
        $error = "كلمة المرور الجديدة يجب أن تكون 6 أحرف على الأقل";
    } elseif ($new_password !== $confirm_password) {
        $error = "كلمات المرور الجديدة غير متطابقة";
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $query = "UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?";
        $stmt = $db->prepare($query);
        
        if ($stmt->execute([$hashed_password, $_SESSION['user_id']])) {
            $success = "تم تغيير كلمة المرور بنجاح";
            
            // تسجيل النشاط
            $activity_query = "INSERT INTO user_activities (user_id, activity_type, description, ip_address, user_agent) 
                              VALUES (?, 'password_change', 'تم تغيير كلمة المرور', ?, ?)";
            $activity_stmt = $db->prepare($activity_query);
            $activity_stmt->execute([
                $_SESSION['user_id'],
                $_SERVER['REMOTE_ADDR'],
                $_SERVER['HTTP_USER_AGENT']
            ]);
        } else {
            $error = "حدث خطأ أثناء تغيير كلمة المرور";
        }
    }
}

// معالجة رفع صورة الملف الشخصي
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['profile_image'])) {
    if ($_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
        $upload_result = uploadImage($_FILES['profile_image'], 'profiles');
        
        if ($upload_result['success']) {
            // حذف الصورة القديمة إذا لم تكن الصورة الافتراضية
            if ($user['profile_image'] && $user['profile_image'] !== 'default-avatar.png') {
                $old_image_path = UPLOAD_PATH . 'profiles/' . $user['profile_image'];
                if (file_exists($old_image_path)) {
                    unlink($old_image_path);
                }
            }
            
            $query = "UPDATE users SET profile_image = ?, updated_at = NOW() WHERE id = ?";
            $stmt = $db->prepare($query);
            
            if ($stmt->execute([$upload_result['file_name'], $_SESSION['user_id']])) {
                $success = "تم تحديث صورة الملف الشخصي بنجاح";
                
                // تسجيل النشاط
                $activity_query = "INSERT INTO user_activities (user_id, activity_type, description, ip_address, user_agent) 
                                  VALUES (?, 'profile_update', 'تم تحديث صورة الملف الشخصي', ?, ?)";
                $activity_stmt = $db->prepare($activity_query);
                $activity_stmt->execute([
                    $_SESSION['user_id'],
                    $_SERVER['REMOTE_ADDR'],
                    $_SERVER['HTTP_USER_AGENT']
                ]);
                
                // إعادة تحميل بيانات المستخدم
                $query = "SELECT * FROM users WHERE id = ?";
                $stmt = $db->prepare($query);
                $stmt->execute([$_SESSION['user_id']]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
            } else {
                $error = "حدث خطأ أثناء تحديث صورة الملف الشخصي";
            }
        } else {
            $error = $upload_result['message'];
        }
    } else {
        $error = "حدث خطأ أثناء رفع الملف";
    }
}

// جلب إحصائيات المستخدم
$stats = [];

// عدد الدورات المسجل فيها
$query = "SELECT COUNT(*) as count FROM course_registrations WHERE user_id = ? AND status = 'approved'";
$stmt = $db->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$stats['courses'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// عدد المشاريع
$query = "SELECT COUNT(*) as count FROM projects WHERE created_by = ? AND status = 'published'";
$stmt = $db->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$stats['projects'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// عدد الشهادات
$query = "SELECT COUNT(*) as count FROM certificates WHERE user_id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$stats['certificates'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// جلب آخر النشاطات
$query = "SELECT * FROM user_activities WHERE user_id = ? ORDER BY created_at DESC LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute([$_SESSION['user_id']]);
$activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

// مستويات التعليم
$education_levels = [
    'middle_school' => 'الإعدادية',
    'high_school' => 'الثانوية',
    'bachelor' => 'البكالوريوس',
    'master' => 'الماجستير',
    'phd' => 'الدكتوراه'
];
?>

<div class="container py-5">
    <div class="row">
        <div class="col-12">
            <h1 class="section-title">الملف الشخصي</h1>
        </div>
    </div>

    <?php if ($error): ?>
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

    <div class="row">
        <!-- العمود الجانبي -->
        <div class="col-lg-4 mb-4">
            <div class="card">
                <div class="card-body text-center">
                    <!-- صورة الملف الشخصي -->
                    <div class="position-relative d-inline-block">
                        <img src="assets/uploads/profiles/<?php echo $user['profile_image'] ?? 'default-avatar.png'; ?>" 
                             class="rounded-circle mb-3" 
                             alt="صورة الملف الشخصي" 
                             style="width: 150px; height: 150px; object-fit: cover;">
                        
                        <!-- زر تغيير الصورة -->
                        <button type="button" class="btn btn-primary btn-sm position-absolute bottom-0 end-0 rounded-circle" 
                                data-bs-toggle="modal" data-bs-target="#imageModal"
                                style="width: 40px; height: 40px;">
                            <i class="fas fa-camera"></i>
                        </button>
                    </div>
                    
                    <h4><?php echo $user['full_name']; ?></h4>
                    <p class="text-muted"><?php echo $user['email']; ?></p>
                    
                    <div class="badge bg-<?php 
                        switch($user['role']) {
                            case 'admin': echo 'danger'; break;
                            case 'instructor': echo 'warning'; break;
                            default: echo 'success';
                        }
                    ?> fs-6 mb-3">
                        <?php 
                        switch($user['role']) {
                            case 'admin': echo 'مدير النظام'; break;
                            case 'instructor': echo 'مدرب'; break;
                            default: echo 'طالب';
                        }
                        ?>
                    </div>
                    
                    <div class="mt-4">
                        <div class="row text-center">
                            <div class="col-4">
                                <div class="border rounded p-2">
                                    <h5 class="mb-0 text-primary"><?php echo $stats['courses']; ?></h5>
                                    <small>الدورات</small>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="border rounded p-2">
                                    <h5 class="mb-0 text-success"><?php echo $stats['projects']; ?></h5>
                                    <small>المشاريع</small>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="border rounded p-2">
                                    <h5 class="mb-0 text-warning"><?php echo $stats['certificates']; ?></h5>
                                    <small>الشهادات</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- معلومات الحساب -->
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="card-title mb-0"><i class="fas fa-info-circle me-2"></i>معلومات الحساب</h5>
                </div>
                <div class="card-body">
                    <div class="mb-2">
                        <strong>حالة الحساب:</strong>
                        <span class="badge bg-<?php echo $user['status'] == 'active' ? 'success' : 'warning'; ?>">
                            <?php 
                            switch($user['status']) {
                                case 'active': echo 'مفعل'; break;
                                case 'pending': echo 'قيد الانتظار'; break;
                                case 'suspended': echo 'موقوف'; break;
                                default: echo $user['status'];
                            }
                            ?>
                        </span>
                    </div>
                    <div class="mb-2">
                        <strong>البريد الإلكتروني:</strong>
                        <span class="text-<?php echo $user['email_verified'] ? 'success' : 'warning'; ?>">
                            <?php echo $user['email_verified'] ? 'مؤكد' : 'غير مؤكد'; ?>
                        </span>
                    </div>
                    <div class="mb-2">
                        <strong>تاريخ الإنشاء:</strong>
                        <span><?php echo formatDate($user['created_at']); ?></span>
                    </div>
                    <?php if ($user['last_login']): ?>
                    <div class="mb-0">
                        <strong>آخر دخول:</strong>
                        <span><?php echo formatDate($user['last_login']); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- آخر النشاطات -->
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="card-title mb-0"><i class="fas fa-history me-2"></i>آخر النشاطات</h5>
                </div>
                <div class="card-body">
                    <?php if (count($activities) > 0): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($activities as $activity): ?>
                                <div class="list-group-item px-0">
                                    <div class="d-flex w-100 justify-content-between">
                                        <small class="text-muted"><?php echo $activity['description']; ?></small>
                                        <small class="text-muted"><?php echo date('H:i', strtotime($activity['created_at'])); ?></small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted text-center mb-0">لا توجد نشاطات سابقة</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- المحتوى الرئيسي -->
        <div class="col-lg-8">
            <!-- البيانات الشخصية -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0"><i class="fas fa-user-edit me-2"></i>البيانات الشخصية</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <input type="hidden" name="update_profile" value="1">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="full_name" class="form-label">الاسم الكامل</label>
                                <input type="text" class="form-control" id="full_name" name="full_name" 
                                       value="<?php echo $user['full_name']; ?>" required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">البريد الإلكتروني</label>
                                <input type="email" class="form-control" id="email" value="<?php echo $user['email']; ?>" disabled>
                                <small class="text-muted">لا يمكن تغيير البريد الإلكتروني</small>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">رقم الهاتف</label>
                                <input type="text" class="form-control" id="phone" name="phone" 
                                       value="<?php echo $user['phone'] ?? ''; ?>">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="age" class="form-label">العمر</label>
                                <input type="number" class="form-control" id="age" name="age" 
                                       value="<?php echo $user['age'] ?? ''; ?>" min="10" max="100">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="gender" class="form-label">الجنس</label>
                                <select class="form-select" id="gender" name="gender">
                                    <option value="male" <?php echo ($user['gender'] ?? '') == 'male' ? 'selected' : ''; ?>>ذكر</option>
                                    <option value="female" <?php echo ($user['gender'] ?? '') == 'female' ? 'selected' : ''; ?>>أنثى</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="education_level" class="form-label">المستوى التعليمي</label>
                                <select class="form-select" id="education_level" name="education_level">
                                    <option value="">اختر المستوى التعليمي</option>
                                    <?php foreach($education_levels as $key => $value): ?>
                                        <option value="<?php echo $key; ?>" <?php echo ($user['education_level'] ?? '') == $key ? 'selected' : ''; ?>>
                                            <?php echo $value; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="address" class="form-label">العنوان</label>
                            <textarea class="form-control" id="address" name="address" rows="3"><?php echo $user['address'] ?? ''; ?></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">حفظ التغييرات</button>
                    </form>
                </div>
            </div>

            <!-- تغيير كلمة المرور -->
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="card-title mb-0"><i class="fas fa-lock me-2"></i>تغيير كلمة المرور</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <input type="hidden" name="change_password" value="1">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="current_password" class="form-label">كلمة المرور الحالية</label>
                                <input type="password" class="form-control" id="current_password" name="current_password" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="new_password" class="form-label">كلمة المرور الجديدة</label>
                                <input type="password" class="form-control" id="new_password" name="new_password" required minlength="6">
                                <div class="form-text">كلمة المرور يجب أن تكون 6 أحرف على الأقل</div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="confirm_password" class="form-label">تأكيد كلمة المرور الجديدة</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="6">
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-warning">تغيير كلمة المرور</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal لتغيير صورة الملف الشخصي -->
<div class="modal fade" id="imageModal" tabindex="-1" aria-labelledby="imageModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="imageModalLabel">تغيير صورة الملف الشخصي</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form method="POST" action="" enctype="multipart/form-data" id="imageForm">
                    <div class="mb-3">
                        <label for="profile_image" class="form-label">اختر صورة جديدة</label>
                        <input type="file" class="form-control" id="profile_image" name="profile_image" accept="image/*" required>
                        <div class="form-text">الصيغ المسموحة: JPG, PNG, GIF, WebP. الحد الأقصى: 5MB</div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                <button type="submit" form="imageForm" class="btn btn-primary">رفع الصورة</button>
            </div>
        </div>
    </div>
</div>

<script>
// معاينة الصورة قبل الرفع
document.getElementById('profile_image').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            // يمكن إضافة معاينة للصورة هنا إذا أردت
            console.log('تم اختيار صورة:', file.name);
        }
        reader.readAsDataURL(file);
    }
});
</script>

<?php
require_once 'includes/footer.php';
?>