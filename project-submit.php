<?php
$pageTitle = "إضافة مشروع جديد";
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

// فئات المشاريع
$categories = [
    'ai' => 'الذكاء الاصطناعي',
    'robotics' => 'الروبوتات',
    'iot' => 'إنترنت الأشياء',
    'programming' => 'البرمجة',
    'electronics' => 'الإلكترونيات',
    'web_development' => 'تطوير الويب',
    'mobile_apps' => 'تطبيقات الجوال',
    'data_science' => 'علم البيانات'
];

// معالجة إرسال المشروع
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = sanitizeInput($_POST['title']);
    $description = sanitizeInput($_POST['description']);
    $category = sanitizeInput($_POST['category']);
    $technologies = sanitizeInput($_POST['technologies']);
    $github_url = sanitizeInput($_POST['github_url']);
    $live_demo_url = sanitizeInput($_POST['live_demo_url']);
    $video_url = sanitizeInput($_POST['video_url']);
    
    // التحقق من الحقول المطلوبة
    if (empty($title) || empty($description) || empty($category)) {
        $error = "الحقول marked with * are required";
    } else {
        try {
            // معالجة رفع الصورة
            $image_url = '';
            if (isset($_FILES['project_image']) && $_FILES['project_image']['error'] === UPLOAD_ERR_OK) {
                $upload_result = uploadImage($_FILES['project_image'], 'projects');
                if ($upload_result['success']) {
                    $image_url = $upload_result['file_name'];
                } else {
                    $error = $upload_result['message'];
                }
            }
            
            if (!$error) {
                // إدخال المشروع في قاعدة البيانات
                $query = "INSERT INTO projects (title, description, category, technologies, github_url, live_demo_url, video_url, image_url, created_by, status) 
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'published')";
                
                $stmt = $db->prepare($query);
                $result = $stmt->execute([
                    $title,
                    $description,
                    $category,
                    $technologies,
                    $github_url,
                    $live_demo_url,
                    $video_url,
                    $image_url,
                    $_SESSION['user_id']
                ]);
                
                if ($result) {
                    $project_id = $db->lastInsertId();
                    $success = "تم إضافة المشروع بنجاح!";
                    
                    // تسجيل النشاط
                    $activity_query = "INSERT INTO user_activities (user_id, activity_type, description, ip_address, user_agent) 
                                      VALUES (?, 'project_submission', 'تم إضافة مشروع جديد', ?, ?)";
                    $activity_stmt = $db->prepare($activity_query);
                    $activity_stmt->execute([
                        $_SESSION['user_id'],
                        $_SERVER['REMOTE_ADDR'],
                        $_SERVER['HTTP_USER_AGENT']
                    ]);
                    
                    // إعادة التوجيه إلى صفحة المشروع بعد 3 ثوان
                    echo '<script>setTimeout(function() { window.location.href = "project-details.php?id=' . $project_id . '"; }, 3000);</script>';
                } else {
                    $error = "حدث خطأ أثناء إضافة المشروع";
                }
            }
        } catch (PDOException $e) {
            $error = "حدث خطأ في قاعدة البيانات: " . $e->getMessage();
        }
    }
}
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-plus me-2"></i>إضافة مشروع جديد
                    </h5>
                </div>
                <div class="card-body">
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
                            <br><small>سيتم توجيهك إلى صفحة المشروع خلال 3 ثوان...</small>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" enctype="multipart/form-data">
                        <!-- العنوان -->
                        <div class="mb-3">
                            <label for="title" class="form-label">عنوان المشروع <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="title" name="title" 
                                   value="<?php echo $_POST['title'] ?? ''; ?>" required
                                   placeholder="أدخل عنواناً واضحاً للمشروع">
                        </div>
                        
                        <!-- الوصف -->
                        <div class="mb-3">
                            <label for="description" class="form-label">وصف المشروع <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="description" name="description" rows="6" 
                                      placeholder="صف مشروعك بالتفصيل... ما الذي يفعله؟ ما هي المشكلة التي يحلها؟"
                                      required><?php echo $_POST['description'] ?? ''; ?></textarea>
                            <div class="form-text">اكتب وصفاً مفصلاً عن مشروعك وأهدافه ووظائفه.</div>
                        </div>
                        
                        <!-- الفئة -->
                        <div class="mb-3">
                            <label for="category" class="form-label">الفئة <span class="text-danger">*</span></label>
                            <select class="form-select" id="category" name="category" required>
                                <option value="">اختر فئة المشروع</option>
                                <?php foreach ($categories as $key => $value): ?>
                                    <option value="<?php echo $key; ?>" <?php echo ($_POST['category'] ?? '') == $key ? 'selected' : ''; ?>>
                                        <?php echo $value; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- التقنيات -->
                        <div class="mb-3">
                            <label for="technologies" class="form-label">التقنيات المستخدمة</label>
                            <input type="text" class="form-control" id="technologies" name="technologies"
                                   value="<?php echo $_POST['technologies'] ?? ''; ?>"
                                   placeholder="مثال: Python, JavaScript, Arduino, React">
                            <div class="form-text">افصل بين التقنيات بفواصل (،)</div>
                        </div>
                        
                        <!-- صورة المشروع -->
                        <div class="mb-3">
                            <label for="project_image" class="form-label">صورة المشروع</label>
                            <input type="file" class="form-control" id="project_image" name="project_image" 
                                   accept="image/*">
                            <div class="form-text">الصيغ المسموحة: JPG, PNG, GIF, WebP. الحد الأقصى: 5MB</div>
                        </div>
                        
                        <!-- معاينة الصورة -->
                        <div class="mb-3" id="image_preview_container" style="display: none;">
                            <label class="form-label">معاينة الصورة:</label>
                            <div class="border rounded p-3 text-center">
                                <img id="image_preview" src="#" alt="معاينة الصورة" style="max-height: 200px; display: none;">
                                <p class="text-muted mb-0" id="image_preview_text">سيظهر معاينة الصورة هنا</p>
                            </div>
                        </div>
                        
                        <!-- روابط المشروع -->
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="github_url" class="form-label">رابط GitHub (اختياري)</label>
                                <input type="url" class="form-control" id="github_url" name="github_url"
                                       value="<?php echo $_POST['github_url'] ?? ''; ?>"
                                       placeholder="https://github.com/username/project">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="live_demo_url" class="form-label">رابط العرض المباشر (اختياري)</label>
                                <input type="url" class="form-control" id="live_demo_url" name="live_demo_url"
                                       value="<?php echo $_POST['live_demo_url'] ?? ''; ?>"
                                       placeholder="https://your-project.com">
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="video_url" class="form-label">رابط فيديو المشروع (اختياري)</label>
                            <input type="url" class="form-control" id="video_url" name="video_url"
                                   value="<?php echo $_POST['video_url'] ?? ''; ?>"
                                   placeholder="https://youtube.com/watch?v=...">
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="projects.php" class="btn btn-secondary me-md-2">إلغاء</a>
                            <button type="submit" class="btn btn-primary">إضافة المشروع</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- نصائح لإضافة مشروع ناجح -->
            <div class="card mt-4">
                <div class="card-header bg-light">
                    <h6 class="mb-0">
                        <i class="fas fa-lightbulb me-2"></i>نصائح لإضافة مشروع ناجح
                    </h6>
                </div>
                <div class="card-body">
                    <ul class="mb-0">
                        <li class="mb-2">اختر عنواناً واضحاً يصف مشروعك بدقة</li>
                        <li class="mb-2">اكتب وصفاً مفصلاً يشرح فكرة المشروع وأهدافه</li>
                        <li class="mb-2">استخدم صوراً واضحة وجذابة للمشروع</li>
                        <li class="mb-2">اذكر جميع التقنيات والمكتبات المستخدمة</li>
                        <li class="mb-2">أضف روابط مفيدة مثل GitHub والعرض المباشر</li>
                        <li class="mb-0">اختر الفئة المناسبة لمشروعك</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// معاينة الصورة قبل الرفع
document.getElementById('project_image').addEventListener('change', function(e) {
    const file = e.target.files[0];
    const previewContainer = document.getElementById('image_preview_container');
    const previewImage = document.getElementById('image_preview');
    const previewText = document.getElementById('image_preview_text');
    
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            previewImage.src = e.target.result;
            previewImage.style.display = 'block';
            previewText.style.display = 'none';
            previewContainer.style.display = 'block';
        }
        reader.readAsDataURL(file);
    } else {
        previewImage.style.display = 'none';
        previewText.style.display = 'block';
        previewContainer.style.display = 'none';
    }
});

// عدادات الأحرف
document.addEventListener('DOMContentLoaded', function() {
    const titleInput = document.getElementById('title');
    const descriptionTextarea = document.getElementById('description');
    
    // إضافة عداد للأحرف للعنوان
    const titleCounter = document.createElement('div');
    titleCounter.className = 'form-text text-end';
    titleCounter.innerHTML = 'الأحرف: <span id="titleCount">0</span>';
    titleInput.parentNode.appendChild(titleCounter);
    
    // إضافة عداد للأحرف للوصف
    const descriptionCounter = document.createElement('div');
    descriptionCounter.className = 'form-text text-end';
    descriptionCounter.innerHTML = 'الأحرف: <span id="descriptionCount">0</span>';
    descriptionTextarea.parentNode.appendChild(descriptionCounter);
    
    // تحديث العدادات
    function updateCounters() {
        document.getElementById('titleCount').textContent = titleInput.value.length;
        document.getElementById('descriptionCount').textContent = descriptionTextarea.value.length;
    }
    
    titleInput.addEventListener('input', updateCounters);
    descriptionTextarea.addEventListener('input', updateCounters);
    updateCounters();
});
</script>

<?php
require_once 'includes/footer.php';
?>