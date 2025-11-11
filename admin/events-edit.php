<?php

$pageTitle = "إضافة/تعديل فعالية";
require_once 'header.php';

// تهيئة المتغيرات
$event = [
    'id' => '',
    'title' => '',
    'description' => '',
    'event_date' => '',
    'event_time' => '',
    'location' => '',
    'event_type' => '',
    'status' => 'draft',
    'featured' => 0,
    'image_url' => '',
    'max_attendees' => 0
];

// التحقق من وجود معرف للفعالية للتعديل
if (isset($_GET['id'])) {
    $event_id = (int)$_GET['id'];
    $stmt = $db->prepare("SELECT * FROM events WHERE id = ?");
    $stmt->execute([$event_id]);
    $event = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$event) {
        $_SESSION['error'] = "الفعالية غير موجودة";
        header('Location: events.php');
        exit();
    }
}

// معالجة النموذج عند الإرسال
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $event = [
        'id' => $_POST['id'] ?? '',
        'title' => $_POST['title'] ?? '',
        'description' => $_POST['description'] ?? '',
        'event_date' => $_POST['event_date'] ?? '',
        'event_time' => $_POST['event_time'] ?? '',
        'location' => $_POST['location'] ?? '',
        'event_type' => $_POST['event_type'] ?? '',
        'status' => $_POST['status'] ?? 'draft',
        'featured' => isset($_POST['featured']) ? 1 : 0,
        'max_attendees' => (int)($_POST['max_attendees'] ?? 0),
    ];

    // التحقق من الحقول
    $errors = [];
    if (empty($event['title'])) $errors[] = "عنوان الفعالية مطلوب";
    if (empty($event['event_date'])) $errors[] = "تاريخ الفعالية مطلوب";
    if (empty($event['location'])) $errors[] = "مكان الفعالية مطلوب";
    
    // معالجة الصورة
    if (!empty($_FILES['image']['name'])) {
        $upload_dir = "../assets/uploads/events/";
        $file_ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (!in_array($file_ext, $allowed_types)) {
            $errors[] = "نوع الملف غير مسموح به. الأنواع المسموحة: " . implode(', ', $allowed_types);
        } else {
            $new_filename = uniqid() . "." . $file_ext;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $new_filename)) {
                // حذف الصورة القديمة إذا وجدت
                if (!empty($event['image_url']) && file_exists($upload_dir . $event['image_url'])) {
                    unlink($upload_dir . $event['image_url']);
                }
                $event['image_url'] = $new_filename;
            } else {
                $errors[] = "حدث خطأ أثناء رفع الصورة";
            }
        }
    }

    if (empty($errors)) {
        try {
            if (empty($event['id'])) {
                // إضافة فعالية جديدة
                $sql = "INSERT INTO events (title, description, event_date, event_time, location, 
                        event_type, status, featured, image_url, max_attendees, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                $stmt = $db->prepare($sql);
                $stmt->execute([
                    $event['title'], $event['description'], $event['event_date'],
                    $event['event_time'], $event['location'], $event['event_type'],
                    $event['status'], $event['featured'], $event['image_url'],
                    $event['max_attendees']
                ]);
            } else {
                // تحديث فعالية موجودة
                $sql = "UPDATE events SET 
                        title = ?, description = ?, event_date = ?, event_time = ?,
                        location = ?, event_type = ?, status = ?, featured = ?,
                        max_attendees = ?" .
                        (!empty($event['image_url']) ? ", image_url = ?" : "") .
                        " WHERE id = ?";
                
                $params = [
                    $event['title'], $event['description'], $event['event_date'],
                    $event['event_time'], $event['location'], $event['event_type'],
                    $event['status'], $event['featured'], $event['max_attendees']
                ];
                
                if (!empty($event['image_url'])) {
                    $params[] = $event['image_url'];
                }
                $params[] = $event['id'];
                
                $stmt = $db->prepare($sql);
                $stmt->execute($params);
            }

            $_SESSION['success'] = "تم حفظ الفعالية بنجاح";
            header('Location: events.php');
            exit();
        } catch (PDOException $e) {
            $errors[] = "حدث خطأ أثناء حفظ البيانات: " . $e->getMessage();
        }
    }
}

// أنواع الفعاليات
$event_types = [
    'local' => 'محلي',
    'state' => 'ولائي',
    'national' => 'وطني',
    'international' => 'دولي'
];
?>

<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0">
            <i class="fas fa-calendar-plus me-2"></i>
            <?php echo empty($event['id']) ? 'إضافة فعالية جديدة' : 'تعديل فعالية'; ?>
        </h6>
    </div>
    <div class="card-body">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo $error; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?php echo $event['id']; ?>">
            
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">عنوان الفعالية <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control" required
                           value="<?php echo htmlspecialchars($event['title']); ?>">
                </div>
                
                <div class="col-md-3">
                    <label class="form-label">التاريخ <span class="text-danger">*</span></label>
                    <input type="date" name="event_date" class="form-control" required
                           value="<?php echo $event['event_date']; ?>">
                </div>
                
                <div class="col-md-3">
                    <label class="form-label">الوقت</label>
                    <input type="time" name="event_time" class="form-control"
                           value="<?php echo $event['event_time']; ?>">
                </div>
                
                <div class="col-md-6">
                    <label class="form-label">المكان <span class="text-danger">*</span></label>
                    <input type="text" name="location" class="form-control" required
                           value="<?php echo htmlspecialchars($event['location']); ?>">
                </div>
                
                <div class="col-md-3">
                    <label class="form-label">نوع الفعالية</label>
                    <select name="event_type" class="form-select">
                        <?php foreach($event_types as $key => $value): ?>
                            <option value="<?php echo $key; ?>" 
                                <?php echo $event['event_type'] == $key ? 'selected' : ''; ?>>
                                <?php echo $value; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label class="form-label">الحالة</label>
                    <select name="status" class="form-select">
                        <option value="draft" <?php echo $event['status'] == 'draft' ? 'selected' : ''; ?>>مسودة</option>
                        <option value="published" <?php echo $event['status'] == 'published' ? 'selected' : ''; ?>>منشور</option>
                        <option value="cancelled" <?php echo $event['status'] == 'cancelled' ? 'selected' : ''; ?>>ملغى</option>
                    </select>
                </div>
                
                <div class="col-12">
                    <label class="form-label">الوصف</label>
                    <textarea name="description" class="form-control" rows="4"><?php echo htmlspecialchars($event['description']); ?></textarea>
                </div>
                
                <div class="col-md-6">
                    <label class="form-label">صورة الفعالية</label>
                    <input type="file" name="image" class="form-control" accept="image/*">
                    <?php if (!empty($event['image_url'])): ?>
                        <div class="mt-2">
                            <img src="../assets/uploads/events/<?php echo $event['image_url']; ?>" 
                                 alt="صورة الفعالية" class="img-thumbnail" style="height: 100px;">
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="col-md-3">
                    <label class="form-label">الحد الأقصى للمشاركين</label>
                    <input type="number" name="max_attendees" class="form-control" min="0"
                           value="<?php echo $event['max_attendees']; ?>">
                </div>
                
                <div class="col-md-3">
                    <div class="form-check mt-4">
                        <input type="checkbox" name="featured" class="form-check-input" id="featured"
                               <?php echo $event['featured'] ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="featured">فعالية مميزة</label>
                    </div>
                </div>
                
                <div class="col-12">
                    <hr>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>حفظ
                        </button>
                        <a href="events.php" class="btn btn-light">إلغاء</a>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require_once 'footer.php'; ?>
