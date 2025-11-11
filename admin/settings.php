<?php
$pageTitle = "إعدادات الموقع";
require_once 'header.php';

// جلب الإعدادات الحالية
$settings_query = "SELECT * FROM settings";
$settings_stmt = $db->prepare($settings_query);
$settings_stmt->execute();
$current_settings = $settings_stmt->fetchAll(PDO::FETCH_ASSOC);

// تحويل الإعدادات إلى مصفوفة
$settings = [];
foreach ($current_settings as $setting) {
    $settings[$setting['setting_key']] = $setting['setting_value'];
}

// معالجة النموذج
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    foreach ($_POST['settings'] as $key => $value) {
        $update_query = "UPDATE settings SET setting_value = ? WHERE setting_key = ?";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->execute([$value, $key]);
    }
    
    $_SESSION['success'] = "تم حفظ الإعدادات بنجاح";
    header('Location: settings.php');
    exit();
}
?>

<div class="row">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h6 class="mb-0">
                    <i class="fas fa-cog me-2"></i>إعدادات الموقع
                </h6>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <!-- الإعدادات العامة -->
                    <div class="card mb-4">
                        <div class="card-header bg-light">
                            <h6 class="mb-0">الإعدادات العامة</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="site_name" class="form-label">اسم الموقع</label>
                                    <input type="text" class="form-control" id="site_name" 
                                           name="settings[site_name]" value="<?php echo $settings['site_name'] ?? ''; ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="site_description" class="form-label">وصف الموقع</label>
                                    <input type="text" class="form-control" id="site_description" 
                                           name="settings[site_description]" value="<?php echo $settings['site_description'] ?? ''; ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="site_email" class="form-label">البريد الإلكتروني</label>
                                    <input type="email" class="form-control" id="site_email" 
                                           name="settings[site_email]" value="<?php echo $settings['site_email'] ?? ''; ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="site_phone" class="form-label">رقم الهاتف</label>
                                    <input type="text" class="form-control" id="site_phone" 
                                           name="settings[site_phone]" value="<?php echo $settings['site_phone'] ?? ''; ?>">
                                </div>
                                <div class="col-12 mb-3">
                                    <label for="site_address" class="form-label">العنوان</label>
                                    <textarea class="form-control" id="site_address" 
                                              name="settings[site_address]" rows="2"><?php echo $settings['site_address'] ?? ''; ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- إعدادات المستخدمين -->
                    <div class="card mb-4">
                        <div class="card-header bg-light">
                            <h6 class="mb-0">إعدادات المستخدمين</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="user_registration" 
                                               name="settings[user_registration]" value="1" 
                                               <?php echo ($settings['user_registration'] ?? 0) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="user_registration">
                                            تفعيل تسجيل المستخدمين
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="email_verification" 
                                               name="settings[email_verification]" value="1" 
                                               <?php echo ($settings['email_verification'] ?? 0) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="email_verification">
                                            التحقق من البريد الإلكتروني
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- إعدادات الدورات -->
                    <div class="card mb-4">
                        <div class="card-header bg-light">
                            <h6 class="mb-0">إعدادات الدورات</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="course_registration" 
                                               name="settings[course_registration]" value="1" 
                                               <?php echo ($settings['course_registration'] ?? 0) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="course_registration">
                                            تفعيل تسجيل الدورات
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- إعدادات التواصل -->
                    <div class="card mb-4">
                        <div class="card-header bg-light">
                            <h6 class="mb-0">إعدادات التواصل</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="contact_form" 
                                               name="settings[contact_form]" value="1" 
                                               <?php echo ($settings['contact_form'] ?? 0) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="contact_form">
                                            تفعيل نموذج الاتصال
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="news_comments" 
                                               name="settings[news_comments]" value="1" 
                                               <?php echo ($settings['news_comments'] ?? 0) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="news_comments">
                                            تفعيل تعليقات الأخبار
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- زر الحفظ -->
                    <div class="text-center">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-save me-2"></i>حفظ الإعدادات
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <!-- معلومات النظام -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">
                <h6 class="mb-0">
                    <i class="fas fa-info-circle me-2"></i>معلومات النظام
                </h6>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <strong>إصدار PHP:</strong> <?php echo phpversion(); ?>
                </div>
                <div class="mb-3">
                    <strong>إصدار MySQL:</strong> 
                    <?php echo $db->getAttribute(PDO::ATTR_SERVER_VERSION); ?>
                </div>
                <div class="mb-3">
                    <strong>المسار الجذر:</strong> 
                    <?php echo $_SERVER['DOCUMENT_ROOT']; ?>
                </div>
                <div class="mb-3">
                    <strong>الذاكرة المستخدمة:</strong> 
                    <?php echo round(memory_get_usage() / 1024 / 1024, 2); ?> MB
                </div>
                <div class="mb-3">
                    <strong>الوقت الحالي:</strong> 
                    <?php echo date('Y-m-d H:i:s'); ?>
                </div>
            </div>
        </div>

        <!-- إجراءات سريعة -->
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h6 class="mb-0">
                    <i class="fas fa-bolt me-2"></i>إجراءات سريعة
                </h6>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="../index.php" target="_blank" class="btn btn-outline-primary">
                        <i class="fas fa-external-link-alt me-2"></i>عرض الموقع
                    </a>
                    <a href="dashboard.php" class="btn btn-outline-success">
                        <i class="fas fa-tachometer-alt me-2"></i>لوحة التحكم
                    </a>
                    <button class="btn btn-outline-warning" onclick="clearCache()">
                        <i class="fas fa-broom me-2"></i>مسح الذاكرة المؤقتة
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function clearCache() {
    if (confirm('هل أنت متأكد من مسح الذاكرة المؤقتة؟')) {
        fetch('ajax/clear-cache.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('تم مسح الذاكرة المؤقتة بنجاح');
                    location.reload();
                } else {
                    alert('حدث خطأ أثناء مسح الذاكرة المؤقتة');
                }
            });
    }
}
</script>

<?php require_once 'footer.php'; ?>