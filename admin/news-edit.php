<?php
$pageTitle = isset($_GET['id']) ? "تعديل الخبر" : "إضافة خبر جديد";
require_once 'header.php';

// التحقق من وجود معرف الخبر للتعديل
$news = null;
if (isset($_GET['id'])) {
    $news_id = (int)$_GET['id'];
    $query = "SELECT n.*, u.full_name as author_name 
              FROM news n 
              JOIN users u ON n.author_id = u.id 
              WHERE n.id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$news_id]);
    $news = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$news) {
        $_SESSION['error'] = "الخبر غير موجود";
        header('Location: news.php');
        exit();
    }
}

// فئات الأخبار
$news_categories = [
    'general' => 'عام',
    'courses' => 'الدورات',
    'events' => 'الفعاليات',
    'projects' => 'المشاريع',
    'announcements' => 'إعلانات',
    'achievements' => 'الإنجازات'
];

// معالجة النموذج
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = sanitizeInput($_POST['title']);
    $content = sanitizeInput($_POST['content']);
    $excerpt = sanitizeInput($_POST['excerpt']);
    $category = $_POST['category'];
    $image_caption = sanitizeInput($_POST['image_caption']);
    $tags = sanitizeInput($_POST['tags']);
    $is_urgent = isset($_POST['is_urgent']) ? 1 : 0;
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $status = $_POST['status'];
    $published_at = $_POST['published_at'] ?: date('Y-m-d H:i:s');
    
    // معالجة رفع الصورة
    $image_url = $news['image_url'] ?? '';
    if (isset($_FILES['image_url']) && $_FILES['image_url']['error'] == 0) {
        $upload_result = uploadImage($_FILES['image_url'], '../assets/uploads/news');
        if ($upload_result['success']) {
            $image_url = $upload_result['filename'];
            // حذف الصورة القديمة إذا كانت موجودة
            if ($news && $news['image_url'] && file_exists('../assets/uploads/news/' . $news['image_url'])) {
                unlink('../assets/uploads/news/' . $news['image_url']);
            }
        } else {
            $_SESSION['error'] = $upload_result['message'];
        }
    }
    
    if (isset($_GET['id'])) {
        // تحديث الخبر
        $query = "UPDATE news SET 
                  title = ?, content = ?, excerpt = ?, category = ?, image_url = ?,
                  image_caption = ?, tags = ?, is_urgent = ?, is_featured = ?, 
                  status = ?, published_at = ?
                  WHERE id = ?";
        
        $stmt = $db->prepare($query);
        $success = $stmt->execute([
            $title, $content, $excerpt, $category, $image_url, $image_caption,
            $tags, $is_urgent, $is_featured, $status, $published_at, $news_id
        ]);
        
        if ($success) {
            $_SESSION['success'] = "تم تحديث الخبر بنجاح";
        } else {
            $_SESSION['error'] = "حدث خطأ أثناء تحديث الخبر";
        }
    } else {
        // إضافة خبر جديد
        $query = "INSERT INTO news (title, content, excerpt, category, author_id, image_url, 
                  image_caption, tags, is_urgent, is_featured, status, published_at) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $db->prepare($query);
        $success = $stmt->execute([
            $title, $content, $excerpt, $category, $_SESSION['user_id'], $image_url,
            $image_caption, $tags, $is_urgent, $is_featured, $status, $published_at
        ]);
        
        if ($success) {
            $_SESSION['success'] = "تم إضافة الخبر بنجاح";
            header('Location: news.php');
            exit();
        } else {
            $_SESSION['error'] = "حدث خطأ أثناء إضافة الخبر";
        }
    }
}
?>

<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0">
            <i class="fas fa-newspaper me-2"></i>
            <?php echo isset($_GET['id']) ? "تعديل الخبر" : "إضافة خبر جديد"; ?>
        </h6>
    </div>
    <div class="card-body">
        <form method="POST" action="" enctype="multipart/form-data">
            <div class="row">
                <div class="col-md-8">
                    <!-- المحتوى -->
                    <div class="card mb-4">
                        <div class="card-header bg-light">
                            <h6 class="mb-0">محتوى الخبر</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="title" class="form-label">عنوان الخبر <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="title" name="title" 
                                       value="<?php echo $news['title'] ?? ''; ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="excerpt" class="form-label">ملخص الخبر</label>
                                <textarea class="form-control" id="excerpt" name="excerpt" 
                                          rows="3"><?php echo $news['excerpt'] ?? ''; ?></textarea>
                                <small class="text-muted">وصف مختصر للخبر سيظهر في صفحة الأخبار الرئيسية</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="content" class="form-label">محتوى الخبر <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="content" name="content" 
                                          rows="12" required><?php echo $news['content'] ?? ''; ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <!-- الإعدادات -->
                    <div class="card mb-4">
                        <div class="card-header bg-light">
                            <h6 class="mb-0">إعدادات الخبر</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="category" class="form-label">التصنيف <span class="text-danger">*</span></label>
                                <select class="form-select" id="category" name="category" required>
                                    <option value="">اختر التصنيف</option>
                                    <?php foreach($news_categories as $key => $value): ?>
                                        <option value="<?php echo $key; ?>" 
                                            <?php echo ($news['category'] ?? '') == $key ? 'selected' : ''; ?>>
                                            <?php echo $value; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="status" class="form-label">الحالة</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="draft" <?php echo ($news['status'] ?? '') == 'draft' ? 'selected' : ''; ?>>مسودة</option>
                                    <option value="published" <?php echo ($news['status'] ?? '') == 'published' ? 'selected' : ''; ?>>منشور</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="published_at" class="form-label">تاريخ النشر</label>
                                <input type="datetime-local" class="form-control" id="published_at" name="published_at" 
                                       value="<?php echo $news['published_at'] ?? date('Y-m-d\TH:i'); ?>">
                            </div>
                            
                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="is_urgent" name="is_urgent" 
                                           <?php echo ($news['is_urgent'] ?? 0) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_urgent">
                                        خبر عاجل
                                    </label>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="is_featured" name="is_featured" 
                                           <?php echo ($news['is_featured'] ?? 0) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_featured">
                                        خبر مميز
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- الصورة والكلمات الدلالية -->
                    <div class="card mb-4">
                        <div class="card-header bg-light">
                            <h6 class="mb-0">الصورة والكلمات الدلالية</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="image_url" class="form-label">صورة الخبر</label>
                                <input type="file" class="form-control" id="image_url" name="image_url" accept="image/*">
                                <?php if ($news && $news['image_url']): ?>
                                    <div class="mt-2">
                                        <img src="../assets/uploads/news/<?php echo $news['image_url']; ?>" 
                                             class="img-thumbnail" style="max-height: 100px;">
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="mb-3">
                                <label for="image_caption" class="form-label">وصف الصورة</label>
                                <input type="text" class="form-control" id="image_caption" name="image_caption" 
                                       value="<?php echo $news['image_caption'] ?? ''; ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label for="tags" class="form-label">الكلمات الدلالية</label>
                                <input type="text" class="form-control" id="tags" name="tags" 
                                       value="<?php echo $news['tags'] ?? ''; ?>">
                                <small class="text-muted">افصل بين الكلمات بفواصل</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- أزرار الحفظ -->
            <div class="text-center">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fas fa-save me-2"></i>
                    <?php echo isset($_GET['id']) ? 'تحديث الخبر' : 'نشر الخبر'; ?>
                </button>
                <a href="news.php" class="btn btn-secondary btn-lg">إلغاء</a>
            </div>
        </form>
    </div>
</div>

<?php require_once 'footer.php'; ?>