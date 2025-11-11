<?php
$pageTitle = isset($_GET['id']) ? "تعديل الدورة" : "إضافة دورة جديدة";
require_once 'header.php';

// التحقق من وجود معرف الدورة للتعديل
$course = null;
if (isset($_GET['id'])) {
    $course_id = (int)$_GET['id'];
    $query = "SELECT c.*, u.full_name as instructor_name 
              FROM courses c 
              JOIN users u ON c.instructor_id = u.id 
              WHERE c.id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$course_id]);
    $course = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$course) {
        $_SESSION['error'] = "الدورة غير موجودة";
        header('Location: courses.php');
        exit();
    }
}

// جلب المدربين
$instructors_query = "SELECT id, full_name FROM users WHERE role = 'instructor' AND status = 'active'";
$instructors_stmt = $db->prepare($instructors_query);
$instructors_stmt->execute();
$instructors = $instructors_stmt->fetchAll(PDO::FETCH_ASSOC);

// فئات الدورات
$course_categories = [
    'programming' => 'البرمجة',
    'electronics' => 'الإلكترونيات',
    'microcontrollers' => 'المتحكمات',
    'ai' => 'الذكاء الاصطناعي',
    'iot' => 'إنترنت الأشياء',
    'robotics' => 'الروبوتيك',
    'web_development' => 'تطوير الويب',
    'mobile_apps' => 'تطبيقات الموبايل',
    'data_science' => 'علم البيانات',
    'cyber_security' => 'الأمن السيبراني'
];

// معالجة النموذج
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = sanitizeInput($_POST['title']);
    $description = sanitizeInput($_POST['description']);
    $short_description = sanitizeInput($_POST['short_description']);
    $category = $_POST['category'];
    $level = $_POST['level'];
    $duration = (int)$_POST['duration'];
    $price = (float)$_POST['price'];
    $instructor_id = (int)$_POST['instructor_id'];
    $max_students = (int)$_POST['max_students'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $remote_option = isset($_POST['remote_option']) ? 1 : 0;
    $requirements = sanitizeInput($_POST['requirements']);
    $learning_outcomes = sanitizeInput($_POST['learning_outcomes']);
    $status = $_POST['status'];
    $featured = isset($_POST['featured']) ? 1 : 0;
    
    // معالجة رفع الصورة
    $image = $course['image'] ?? '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $upload_result = uploadImage($_FILES['image'], '../assets/uploads/courses');
        if ($upload_result['success']) {
            $image = $upload_result['filename'];
            // حذف الصورة القديمة إذا كانت موجودة
            if ($course && $course['image'] && file_exists('../assets/uploads/courses/' . $course['image'])) {
                unlink('../assets/uploads/courses/' . $course['image']);
            }
        } else {
            $_SESSION['error'] = $upload_result['message'];
        }
    }
    
    if (isset($_GET['id'])) {
        // تحديث الدورة
        $query = "UPDATE courses SET 
                  title = ?, description = ?, short_description = ?, category = ?, 
                  level = ?, duration = ?, price = ?, instructor_id = ?, 
                  max_students = ?, start_date = ?, end_date = ?, remote_option = ?,
                  requirements = ?, learning_outcomes = ?, status = ?, featured = ?, image = ?
                  WHERE id = ?";
        
        $stmt = $db->prepare($query);
        $success = $stmt->execute([
            $title, $description, $short_description, $category, $level, $duration,
            $price, $instructor_id, $max_students, $start_date, $end_date, $remote_option,
            $requirements, $learning_outcomes, $status, $featured, $image, $course_id
        ]);
        
        if ($success) {
            $_SESSION['success'] = "تم تحديث الدورة بنجاح";
        } else {
            $_SESSION['error'] = "حدث خطأ أثناء تحديث الدورة";
        }
    } else {
        // إضافة دورة جديدة
        $query = "INSERT INTO courses (title, description, short_description, category, level, 
                  duration, price, instructor_id, max_students, start_date, end_date, 
                  remote_option, requirements, learning_outcomes, status, featured, image) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $db->prepare($query);
        $success = $stmt->execute([
            $title, $description, $short_description, $category, $level, $duration,
            $price, $instructor_id, $max_students, $start_date, $end_date, $remote_option,
            $requirements, $learning_outcomes, $status, $featured, $image
        ]);
        
        if ($success) {
            $_SESSION['success'] = "تم إضافة الدورة بنجاح";
            header('Location: courses.php');
            exit();
        } else {
            $_SESSION['error'] = "حدث خطأ أثناء إضافة الدورة";
        }
    }
}
?>

<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0">
            <i class="fas fa-book me-2"></i>
            <?php echo isset($_GET['id']) ? "تعديل الدورة" : "إضافة دورة جديدة"; ?>
        </h6>
    </div>
    <div class="card-body">
        <form method="POST" action="" enctype="multipart/form-data">
            <div class="row">
                <div class="col-md-8">
                    <!-- المعلومات الأساسية -->
                    <div class="card mb-4">
                        <div class="card-header bg-light">
                            <h6 class="mb-0">المعلومات الأساسية</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="title" class="form-label">عنوان الدورة <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="title" name="title" 
                                       value="<?php echo $course['title'] ?? ''; ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="short_description" class="form-label">الوصف المختصر</label>
                                <textarea class="form-control" id="short_description" name="short_description" 
                                          rows="3"><?php echo $course['short_description'] ?? ''; ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label for="description" class="form-label">الوصف الكامل <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="description" name="description" 
                                          rows="6" required><?php echo $course['description'] ?? ''; ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- متطلبات ومخرجات التعلم -->
                    <div class="card mb-4">
                        <div class="card-header bg-light">
                            <h6 class="mb-0">متطلبات ومخرجات التعلم</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="requirements" class="form-label">المتطلبات الأساسية</label>
                                <textarea class="form-control" id="requirements" name="requirements" 
                                          rows="4"><?php echo $course['requirements'] ?? ''; ?></textarea>
                                <small class="text-muted">اذكر المتطلبات الأساسية للانضمام للدورة</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="learning_outcomes" class="form-label">مخرجات التعلم</label>
                                <textarea class="form-control" id="learning_outcomes" name="learning_outcomes" 
                                          rows="4"><?php echo $course['learning_outcomes'] ?? ''; ?></textarea>
                                <small class="text-muted">ما الذي سيتعلمه الطالب في نهاية الدورة؟</small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <!-- الإعدادات -->
                    <div class="card mb-4">
                        <div class="card-header bg-light">
                            <h6 class="mb-0">إعدادات الدورة</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="category" class="form-label">التصنيف <span class="text-danger">*</span></label>
                                <select class="form-select" id="category" name="category" required>
                                    <option value="">اختر التصنيف</option>
                                    <?php foreach($course_categories as $key => $value): ?>
                                        <option value="<?php echo $key; ?>" 
                                            <?php echo ($course['category'] ?? '') == $key ? 'selected' : ''; ?>>
                                            <?php echo $value; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="level" class="form-label">المستوى <span class="text-danger">*</span></label>
                                <select class="form-select" id="level" name="level" required>
                                    <option value="beginner" <?php echo ($course['level'] ?? '') == 'beginner' ? 'selected' : ''; ?>>مبتدئ</option>
                                    <option value="intermediate" <?php echo ($course['level'] ?? '') == 'intermediate' ? 'selected' : ''; ?>>متوسط</option>
                                    <option value="advanced" <?php echo ($course['level'] ?? '') == 'advanced' ? 'selected' : ''; ?>>متقدم</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="instructor_id" class="form-label">المدرب <span class="text-danger">*</span></label>
                                <select class="form-select" id="instructor_id" name="instructor_id" required>
                                    <option value="">اختر المدرب</option>
                                    <?php foreach($instructors as $instructor): ?>
                                        <option value="<?php echo $instructor['id']; ?>" 
                                            <?php echo ($course['instructor_id'] ?? '') == $instructor['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($instructor['full_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="duration" class="form-label">المدة (أشهر) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="duration" name="duration" 
                                       value="<?php echo $course['duration'] ?? 1; ?>" min="1" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="price" class="form-label">السعر (د.ج) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="price" name="price" 
                                       value="<?php echo $course['price'] ?? 0; ?>" step="0.01" min="0" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="max_students" class="form-label">العدد الأقصى للطلاب</label>
                                <input type="number" class="form-control" id="max_students" name="max_students" 
                                       value="<?php echo $course['max_students'] ?? 20; ?>" min="1">
                                <small class="text-muted">اتركه 0 لعدم تحديد حد أقصى</small>
                            </div>
                        </div>
                    </div>

                    <!-- الصورة والحالة -->
                    <div class="card mb-4">
                        <div class="card-header bg-light">
                            <h6 class="mb-0">الصورة والحالة</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="image" class="form-label">صورة الدورة</label>
                                <input type="file" class="form-control" id="image" name="image" accept="image/*">
                                <?php if ($course && $course['image']): ?>
                                    <div class="mt-2">
                                        <img src="../assets/uploads/courses/<?php echo $course['image']; ?>" 
                                             class="img-thumbnail" style="max-height: 100px;">
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="mb-3">
                                <label for="status" class="form-label">الحالة</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="draft" <?php echo ($course['status'] ?? '') == 'draft' ? 'selected' : ''; ?>>مسودة</option>
                                    <option value="published" <?php echo ($course['status'] ?? '') == 'published' ? 'selected' : ''; ?>>منشور</option>
                                    <option value="archived" <?php echo ($course['status'] ?? '') == 'archived' ? 'selected' : ''; ?>>مؤرشف</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="featured" name="featured" 
                                           <?php echo ($course['featured'] ?? 0) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="featured">
                                        دورة مميزة
                                    </label>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="remote_option" name="remote_option" 
                                           <?php echo ($course['remote_option'] ?? 1) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="remote_option">
                                        متاح عن بعد
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- التواريخ -->
                    <div class="card mb-4">
                        <div class="card-header bg-light">
                            <h6 class="mb-0">التواريخ</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="start_date" class="form-label">تاريخ البدء</label>
                                <input type="date" class="form-control" id="start_date" name="start_date" 
                                       value="<?php echo $course['start_date'] ?? ''; ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label for="end_date" class="form-label">تاريخ الانتهاء</label>
                                <input type="date" class="form-control" id="end_date" name="end_date" 
                                       value="<?php echo $course['end_date'] ?? ''; ?>">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- أزرار الحفظ -->
            <div class="text-center">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fas fa-save me-2"></i>
                    <?php echo isset($_GET['id']) ? 'تحديث الدورة' : 'إضافة الدورة'; ?>
                </button>
                <a href="courses.php" class="btn btn-secondary btn-lg">إلغاء</a>
            </div>
        </form>
    </div>
</div>

<?php require_once 'footer.php'; ?>