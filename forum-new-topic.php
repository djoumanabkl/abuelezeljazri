<?php
require_once 'includes/config.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';

$database = new Database();
$db = $database->getConnection();

// التحقق من وجود معرف الموضوع
if (!isset($_GET['id'])) {
    redirect('forum.php');
}

$topic_id = $_GET['id'];
$success = '';
$error = '';

// جلب بيانات الموضوع
$query = "SELECT ft.*, fc.name as category_name, u.full_name as author_name, u.profile_image as author_image, u.role as author_role
          FROM forum_topics ft 
          JOIN forum_categories fc ON ft.category_id = fc.id 
          JOIN users u ON ft.user_id = u.id 
          WHERE ft.id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$topic_id]);
$topic = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$topic) {
    $error = "الموضوع غير موجود";
    $pageTitle = "موضوع غير موجود";
} else {
    $pageTitle = $topic['title'];
    
    // زيادة عدد المشاهدات
    $update_query = "UPDATE forum_topics SET views = views + 1 WHERE id = ?";
    $update_stmt = $db->prepare($update_query);
    $update_stmt->execute([$topic_id]);
}

require_once 'includes/header.php';

// جلب الردود - التأكد من تضمين عمود role
$query = "SELECT fr.*, u.full_name as author_name, u.profile_image as author_image, u.role as author_role
          FROM forum_replies fr 
          JOIN users u ON fr.user_id = u.id 
          WHERE fr.topic_id = ? AND fr.status = 'published' 
          ORDER BY fr.created_at ASC";
$stmt = $db->prepare($query);
$stmt->execute([$topic_id]);
$replies = $stmt->fetchAll(PDO::FETCH_ASSOC);

// معالجة إضافة رد
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_reply'])) {
    if (!isset($_SESSION['user_id'])) {
        $error = "يجب تسجيل الدخول لإضافة رد";
    } else {
        $content = sanitizeInput($_POST['content']);
        
        if (empty($content)) {
            $error = "محتوى الرد مطلوب";
        } else {
            $query = "INSERT INTO forum_replies (topic_id, user_id, content) VALUES (?, ?, ?)";
            $stmt = $db->prepare($query);
            
            if ($stmt->execute([$topic_id, $_SESSION['user_id'], $content])) {
                // تحديث وقت آخر رد في الموضوع
                $update_query = "UPDATE forum_topics SET last_reply_at = NOW(), replies_count = replies_count + 1 WHERE id = ?";
                $update_stmt = $db->prepare($update_query);
                $update_stmt->execute([$topic_id]);
                
                $success = "تم إضافة الرد بنجاح!";
                
                // تسجيل النشاط
                $activity_query = "INSERT INTO user_activities (user_id, activity_type, description, ip_address, user_agent) 
                                  VALUES (?, 'forum_reply', 'تم إضافة رد في المنتدى', ?, ?)";
                $activity_stmt = $db->prepare($activity_query);
                $activity_stmt->execute([
                    $_SESSION['user_id'],
                    $_SERVER['REMOTE_ADDR'],
                    $_SERVER['HTTP_USER_AGENT']
                ]);
                
                // إعادة تحميل الصفحة
                echo '<script>setTimeout(function() { window.location.reload(); }, 1000);</script>';
            } else {
                $error = "حدث خطأ أثناء إضافة الرد";
            }
        }
    }
}
?>

<div class="container py-5">
    <?php if ($error && $error !== "الموضوع غير موجود"): ?>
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

    <?php if ($topic): ?>
        <!-- مسار التنقل -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="forum.php">المنتدى</a></li>
                <li class="breadcrumb-item"><a href="forum-category.php?id=<?php echo $topic['category_id']; ?>"><?php echo $topic['category_name']; ?></a></li>
                <li class="breadcrumb-item active"><?php echo $topic['title']; ?></li>
            </ol>
        </nav>

        <!-- الموضوع الأصلي -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><?php echo $topic['title']; ?></h5>
                <div>
                    <span class="badge bg-light text-dark me-2"><?php echo $topic['views'] ?? 0; ?> مشاهدة</span>
                    <span class="badge bg-light text-dark"><?php echo $topic['replies_count'] ?? 0; ?> رد</span>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-2 text-center">
                        <img src="assets/uploads/profiles/<?php echo $topic['author_image'] ?? 'default-avatar.png'; ?>" 
                             class="rounded-circle mb-2" 
                             style="width: 80px; height: 80px; object-fit: cover;" 
                             alt="صورة <?php echo $topic['author_name']; ?>">
                        <h6 class="mb-1"><?php echo $topic['author_name']; ?></h6>
                        <small class="text-muted">
                            <?php 
                            // استخدام isset للتحقق من وجود المفتاح
                            $role = isset($topic['author_role']) ? $topic['author_role'] : 'student';
                            switch($role) {
                                case 'admin': echo 'مدير'; break;
                                case 'instructor': echo 'مدرب'; break;
                                default: echo 'عضو';
                            }
                            ?>
                        </small>
                    </div>
                    <div class="col-md-10">
                        <div class="topic-content">
                            <?php echo nl2br(htmlspecialchars($topic['content'])); ?>
                        </div>
                        <div class="mt-3 pt-3 border-top">
                            <small class="text-muted">
                                <i class="fas fa-clock me-1"></i>
                                نشر في <?php echo formatDate($topic['created_at']); ?>
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- الردود -->
        <?php if (count($replies) > 0): ?>
            <h5 class="mb-3">الردود (<?php echo count($replies); ?>)</h5>
            <?php foreach ($replies as $reply): ?>
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-2 text-center">
                                <img src="assets/uploads/profiles/<?php echo $reply['author_image'] ?? 'default-avatar.png'; ?>" 
                                     class="rounded-circle mb-2" 
                                     style="width: 60px; height: 60px; object-fit: cover;" 
                                     alt="صورة <?php echo $reply['author_name']; ?>">
                                <h6 class="mb-1 small"><?php echo $reply['author_name']; ?></h6>
                                <small class="text-muted">
                                    <?php 
                                    // استخدام isset للتحقق من وجود المفتاح
                                    $role = isset($reply['author_role']) ? $reply['author_role'] : 'student';
                                    switch($role) {
                                        case 'admin': echo 'مدير'; break;
                                        case 'instructor': echo 'مدرب'; break;
                                        default: echo 'عضو';
                                    }
                                    ?>
                                </small>
                            </div>
                            <div class="col-md-10">
                                <div class="reply-content">
                                    <?php echo nl2br(htmlspecialchars($reply['content'])); ?>
                                </div>
                                <div class="mt-3 pt-3 border-top">
                                    <small class="text-muted">
                                        <i class="fas fa-clock me-1"></i>
                                        رد في <?php echo formatDate($reply['created_at']); ?>
                                    </small>
                                    
                                    <?php if (isset($reply['is_answer']) && $reply['is_answer']): ?>
                                        <span class="badge bg-success ms-2">
                                            <i class="fas fa-check me-1"></i>إجابة مقبولة
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="card mb-4">
                <div class="card-body text-center py-5">
                    <i class="fas fa-comments fa-3x text-muted mb-3"></i>
                    <p class="text-muted">لا توجد ردود بعد. كن أول من يرد على هذا الموضوع!</p>
                </div>
            </div>
        <?php endif; ?>

        <!-- نموذج إضافة رد -->
        <?php if (isLoggedIn()): ?>
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-reply me-2"></i>إضافة رد
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <input type="hidden" name="add_reply" value="1">
                        
                        <div class="mb-3">
                            <label for="content" class="form-label">ردك</label>
                            <textarea class="form-control" id="content" name="content" rows="6" 
                                      placeholder="اكتب ردك هنا..." required></textarea>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-success btn-lg">إضافة الرد</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-body text-center py-4">
                    <i class="fas fa-sign-in-alt fa-2x text-muted mb-3"></i>
                    <p class="text-muted">يجب تسجيل الدخول للمشاركة في النقاش</p>
                    <a href="login.php" class="btn btn-primary">تسجيل الدخول</a>
                </div>
            </div>
        <?php endif; ?>

    <?php else: ?>
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                <h4 class="text-muted">الموضوع غير موجود</h4>
                <p class="text-muted">قد يكون الموضوع قد تم حذفه أو لا يوجد.</p>
                <a href="forum.php" class="btn btn-primary">العودة إلى المنتدى</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
.topic-content, .reply-content {
    line-height: 1.8;
    font-size: 1.05rem;
}

.topic-content pre, .reply-content pre {
    background: #f8f9fa;
    padding: 1rem;
    border-radius: 0.5rem;
    border: 1px solid #e9ecef;
    overflow-x: auto;
}

.topic-content code, .reply-content code {
    background: #f8f9fa;
    padding: 0.2rem 0.4rem;
    border-radius: 0.3rem;
    font-size: 0.9em;
}
</style>

<?php
require_once 'includes/footer.php';
?>