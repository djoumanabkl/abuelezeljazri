<?php
// ...existing code...
$pageTitle = "إضافة/تعديل مشروع";
require_once 'header.php';

// فئات المشاريع (مطابقة projects.php)
$project_categories = [
    'ai' => 'الذكاء الاصطناعي',
    'robotics' => 'الروبوتيك',
    'iot' => 'إنترنت الأشياء',
    'programming' => 'البرمجة',
    'electronics' => 'الإلكترونيات',
    'web_development' => 'تطوير الويب',
    'mobile_apps' => 'تطبيقات الموبايل',
    'data_science' => 'علم البيانات'
];

// تهيئة المتغيرات الافتراضية
$project = [
    'id' => '',
    'title' => '',
    'description' => '',
    'image_url' => '',
    'category' => '',
    'status' => 'draft',
    'featured' => 0,
    'views' => 0,
    'likes' => 0,
    'created_by' => ''
];

// جلب بيانات المشروع إذا كان هناك id للتعديل
if (isset($_GET['id'])) {
    $project_id = (int)$_GET['id'];
    $stmt = $db->prepare("SELECT * FROM projects WHERE id = ?");
    $stmt->execute([$project_id]);
    $f = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($f) {
        $project = array_merge($project, $f);
    } else {
        $_SESSION['error'] = "المشروع غير موجود";
        header('Location: projects.php');
        exit();
    }
}

// معرّف المستخدم الحالي (إن وجد) لاستخدامه كـ created_by عند الإنشاء
$current_user_id = $_SESSION['user_id'] ?? null;

// معالجة النموذج عند الإرسال
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $project = [
        'id' => $_POST['id'] ?? '',
        'title' => trim($_POST['title'] ?? ''),
        'description' => $_POST['description'] ?? '',
        'category' => $_POST['category'] ?? '',
        'status' => $_POST['status'] ?? 'draft',
        'featured' => isset($_POST['featured']) ? 1 : 0,
        'image_url' => $project['image_url'] ?? '',
        'views' => isset($_POST['views']) ? (int)$_POST['views'] : ($project['views'] ?? 0),
        'likes' => isset($_POST['likes']) ? (int)$_POST['likes'] : ($project['likes'] ?? 0),
        'created_by' => $project['created_by'] ?? $current_user_id
    ];

    // تحقق الحقول المطلوبة
    if (empty($project['title'])) $errors[] = "عنوان المشروع مطلوب";
    if (!empty($project['category']) && !array_key_exists($project['category'], $project_categories)) {
        $errors[] = "تصنيف المشروع غير صالح";
    }

    // معالجة رفع الصورة إن تم إرسالها
    if (!empty($_FILES['image']['name'])) {
        $upload_dir = "../assets/uploads/projects/";
        if (!is_dir($upload_dir)) {
            @mkdir($upload_dir, 0755, true);
        }

        $file_ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (!in_array($file_ext, $allowed_types)) {
            $errors[] = "نوع الملف غير مسموح به. الأنواع المسموحة: " . implode(', ', $allowed_types);
        } else {
            $new_filename = uniqid('proj_') . '.' . $file_ext;
            $target = $upload_dir . $new_filename;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
                // حذف الصورة القديمة إذا كانت موجودة
                if (!empty($project['image_url']) && file_exists($upload_dir . $project['image_url'])) {
                    @unlink($upload_dir . $project['image_url']);
                }
                $project['image_url'] = $new_filename;
            } else {
                $errors[] = "حدث خطأ أثناء رفع الصورة";
            }
        }
    }

    if (empty($errors)) {
        try {
            if (empty($project['id'])) {
                // إضافة مشروع جديد
                $sql = "INSERT INTO projects (title, description, image_url, category, status, featured, created_by, created_at, views, likes)
                        VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?)";
                $stmt = $db->prepare($sql);
                $stmt->execute([
                    $project['title'],
                    $project['description'],
                    $project['image_url'],
                    $project['category'],
                    $project['status'],
                    $project['featured'],
                    $current_user_id,
                    $project['views'],
                    $project['likes']
                ]);
                $_SESSION['success'] = "تم إضافة المشروع بنجاح";
            } else {
                // تحديث مشروع موجود
                $sql = "UPDATE projects SET
                            title = ?, description = ?, category = ?, status = ?, featured = ?, views = ?, likes = ?" .
                        (!empty($project['image_url']) ? ", image_url = ?" : "") .
                        " WHERE id = ?";
                $params = [
                    $project['title'],
                    $project['description'],
                    $project['category'],
                    $project['status'],
                    $project['featured'],
                    $project['views'],
                    $project['likes']
                ];
                if (!empty($project['image_url'])) {
                    $params[] = $project['image_url'];
                }
                $params[] = $project['id'];

                $stmt = $db->prepare($sql);
                $stmt->execute($params);
                $_SESSION['success'] = "تم تحديث المشروع بنجاح";
            }

            header('Location: projects.php');
            exit();
        } catch (PDOException $e) {
            $errors[] = "حدث خطأ أثناء حفظ البيانات: " . $e->getMessage();
        }
    }
}
?>

<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0">
            <i class="fas fa-project-diagram me-2"></i>
            <?php echo empty($project['id']) ? 'إضافة مشروع جديد' : 'تعديل مشروع'; ?>
        </h6>
    </div>
    <div class="card-body">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $err): ?>
                        <li><?php echo htmlspecialchars($err); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?php echo htmlspecialchars($project['id']); ?>">

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">عنوان المشروع <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control" required
                           value="<?php echo htmlspecialchars($project['title']); ?>">
                </div>

                <div class="col-md-3">
                    <label class="form-label">التصنيف</label>
                    <select name="category" class="form-select">
                        <option value="">اختر تصنيف</option>
                        <?php foreach($project_categories as $key => $label): ?>
                            <option value="<?php echo $key; ?>" <?php echo $project['category'] == $key ? 'selected' : ''; ?>>
                                <?php echo $label; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label">الحالة</label>
                    <select name="status" class="form-select">
                        <option value="draft" <?php echo $project['status'] == 'draft' ? 'selected' : ''; ?>>مسودة</option>
                        <option value="published" <?php echo $project['status'] == 'published' ? 'selected' : ''; ?>>منشور</option>
                    </select>
                </div>

                <div class="col-12">
                    <label class="form-label">الوصف</label>
                    <textarea name="description" class="form-control" rows="6"><?php echo htmlspecialchars($project['description']); ?></textarea>
                </div>

                <div class="col-md-6">
                    <label class="form-label">صورة المشروع</label>
                    <input type="file" name="image" class="form-control" accept="image/*">
                    <?php if (!empty($project['image_url'])): ?>
                        <div class="mt-2">
                            <img src="../assets/uploads/projects/<?php echo htmlspecialchars($project['image_url']); ?>" 
                                 alt="صورة المشروع" class="img-thumbnail" style="height:100px;">
                        </div>
                    <?php endif; ?>
                </div>

                <div class="col-md-2">
                    <label class="form-label">المشاهدات</label>
                    <input type="number" name="views" class="form-control" min="0" value="<?php echo (int)$project['views']; ?>">
                </div>

                <div class="col-md-2">
                    <label class="form-label">الإعجابات</label>
                    <input type="number" name="likes" class="form-control" min="0" value="<?php echo (int)$project['likes']; ?>">
                </div>

                <div class="col-md-2 d-flex align-items-center">
                    <div class="form-check mt-2">
                        <input type="checkbox" name="featured" class="form-check-input" id="featured" <?php echo $project['featured'] ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="featured">مميز</label>
                    </div>
                </div>

                <div class="col-12">
                    <hr>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>حفظ
                        </button>
                        <a href="projects.php" class="btn btn-light">إلغاء</a>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require_once 'footer.php'; ?>
```// filepath: c:\xampp\htdocs\abu_alazz_club\admin\project-edit.php
// ...existing code...
<?php
$pageTitle = "إضافة/تعديل مشروع";
require_once 'header.php';

// فئات المشاريع (مطابقة projects.php)
$project_categories = [
    'ai' => 'الذكاء الاصطناعي',
    'robotics' => 'الروبوتيك',
    'iot' => 'إنترنت الأشياء',
    'programming' => 'البرمجة',
    'electronics' => 'الإلكترونيات',
    'web_development' => 'تطوير الويب',
    'mobile_apps' => 'تطبيقات الموبايل',
    'data_science' => 'علم البيانات'
];

// تهيئة المتغيرات الافتراضية
$project = [
    'id' => '',
    'title' => '',
    'description' => '',
    'image_url' => '',
    'category' => '',
    'status' => 'draft',
    'featured' => 0,
    'views' => 0,
    'likes' => 0,
    'created_by' => ''
];

// جلب بيانات المشروع إذا كان هناك id للتعديل
if (isset($_GET['id'])) {
    $project_id = (int)$_GET['id'];
    $stmt = $db->prepare("SELECT * FROM projects WHERE id = ?");
    $stmt->execute([$project_id]);
    $f = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($f) {
        $project = array_merge($project, $f);
    } else {
        $_SESSION['error'] = "المشروع غير موجود";
        header('Location: projects.php');
        exit();
    }
}

// معرّف المستخدم الحالي (إن وجد) لاستخدامه كـ created_by عند الإنشاء
$current_user_id = $_SESSION['user_id'] ?? null;

// معالجة النموذج عند الإرسال
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $project = [
        'id' => $_POST['id'] ?? '',
        'title' => trim($_POST['title'] ?? ''),
        'description' => $_POST['description'] ?? '',
        'category' => $_POST['category'] ?? '',
        'status' => $_POST['status'] ?? 'draft',
        'featured' => isset($_POST['featured']) ? 1 : 0,
        'image_url' => $project['image_url'] ?? '',
        'views' => isset($_POST['views']) ? (int)$_POST['views'] : ($project['views'] ?? 0),
        'likes' => isset($_POST['likes']) ? (int)$_POST['likes'] : ($project['likes'] ?? 0),
        'created_by' => $project['created_by'] ?? $current_user_id
    ];

    // تحقق الحقول المطلوبة
    if (empty($project['title'])) $errors[] = "عنوان المشروع مطلوب";
    if (!empty($project['category']) && !array_key_exists($project['category'], $project_categories)) {
        $errors[] = "تصنيف المشروع غير صالح";
    }

    // معالجة رفع الصورة إن تم إرسالها
    if (!empty($_FILES['image']['name'])) {
        $upload_dir = "../assets/uploads/projects/";
        if (!is_dir($upload_dir)) {
            @mkdir($upload_dir, 0755, true);
        }

        $file_ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (!in_array($file_ext, $allowed_types)) {
            $errors[] = "نوع الملف غير مسموح به. الأنواع المسموحة: " . implode(', ', $allowed_types);
        } else {
            $new_filename = uniqid('proj_') . '.' . $file_ext;
            $target = $upload_dir . $new_filename;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
                // حذف الصورة القديمة إذا كانت موجودة
                if (!empty($project['image_url']) && file_exists($upload_dir . $project['image_url'])) {
                    @unlink($upload_dir . $project['image_url']);
                }
                $project['image_url'] = $new_filename;
            } else {
                $errors[] = "حدث خطأ أثناء رفع الصورة";
            }
        }
    }

    if (empty($errors)) {
        try {
            if (empty($project['id'])) {
                // إضافة مشروع جديد
                $sql = "INSERT INTO projects (title, description, image_url, category, status, featured, created_by, created_at, views, likes)
                        VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?)";
                $stmt = $db->prepare($sql);
                $stmt->execute([
                    $project['title'],
                    $project['description'],
                    $project['image_url'],
                    $project['category'],
                    $project['status'],
                    $project['featured'],
                    $current_user_id,
                    $project['views'],
                    $project['likes']
                ]);
                $_SESSION['success'] = "تم إضافة المشروع بنجاح";
            } else {
                // تحديث مشروع موجود
                $sql = "UPDATE projects SET
                            title = ?, description = ?, category = ?, status = ?, featured = ?, views = ?, likes = ?" .
                        (!empty($project['image_url']) ? ", image_url = ?" : "") .
                        " WHERE id = ?";
                $params = [
                    $project['title'],
                    $project['description'],
                    $project['category'],
                    $project['status'],
                    $project['featured'],
                    $project['views'],
                    $project['likes']
                ];
                if (!empty($project['image_url'])) {
                    $params[] = $project['image_url'];
                }
                $params[] = $project['id'];

                $stmt = $db->prepare($sql);
                $stmt->execute($params);
                $_SESSION['success'] = "تم تحديث المشروع بنجاح";
            }

            header('Location: projects.php');
            exit();
        } catch (PDOException $e) {
            $errors[] = "حدث خطأ أثناء حفظ البيانات: " . $e->getMessage();
        }
    }
}
?>

<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0">
            <i class="fas fa-project-diagram me-2"></i>
            <?php echo empty($project['id']) ? 'إضافة مشروع جديد' : 'تعديل مشروع'; ?>
        </h6>
    </div>
    <div class="card-body">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $err): ?>
                        <li><?php echo htmlspecialchars($err); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?php echo htmlspecialchars($project['id']); ?>">

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">عنوان المشروع <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control" required
                           value="<?php echo htmlspecialchars($project['title']); ?>">
                </div>

                <div class="col-md-3">
                    <label class="form-label">التصنيف</label>
                    <select name="category" class="form-select">
                        <option value="">اختر تصنيف</option>
                        <?php foreach($project_categories as $key => $label): ?>
                            <option value="<?php echo $key; ?>" <?php echo $project['category'] == $key ? 'selected' : ''; ?>>
                                <?php echo $label; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label">الحالة</label>
                    <select name="status" class="form-select">
                        <option value="draft" <?php echo $project['status'] == 'draft' ? 'selected' : ''; ?>>مسودة</option>
                        <option value="published" <?php echo $project['status'] == 'published' ? 'selected' : ''; ?>>منشور</option>
                    </select>
                </div>

                <div class="col-12">
                    <label class="form-label">الوصف</label>
                    <textarea name="description" class="form-control" rows="6"><?php echo htmlspecialchars($project['description']); ?></textarea>
                </div>

                <div class="col-md-6">
                    <label class="form-label">صورة المشروع</label>
                    <input type="file" name="image" class="form-control" accept="image/*">
                    <?php if (!empty($project['image_url'])): ?>
                        <div class="mt-2">
                            <img src="../assets/uploads/projects/<?php echo htmlspecialchars($project['image_url']); ?>" 
                                 alt="صورة المشروع" class="img-thumbnail" style="height:100px;">
                        </div>
                    <?php endif; ?>
                </div>

                <div class="col-md-2">
                    <label class="form-label">المشاهدات</label>
                    <input type="number" name="views" class="form-control" min="0" value="<?php echo (int)$project['views']; ?>">
                </div>

                <div class="col-md-2">
                    <label class="form-label">الإعجابات</label>
                    <input type="number" name="likes" class="form-control" min="0" value="<?php echo (int)$project['likes']; ?>">
                </div>

                <div class="col-md-2 d-flex align-items-center">
                    <div class="form-check mt-2">
                        <input type="checkbox" name="featured" class="form-check-input" id="featured" <?php echo $project['featured'] ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="featured">مميز</label>
                    </div>
                </div>

                <div class="col-12">
                    <hr>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>حفظ
                        </button>
                        <a href="projects.php" class="btn btn-light">إلغاء</a>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require_once 'footer.php'; ?>