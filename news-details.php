<?php
require_once 'includes/config.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';

$database = new Database();
$db = $database->getConnection();

// التحقق من وجود معرف الخبر
if (!isset($_GET['id'])) {
    redirect('news.php');
}

$news_id = $_GET['id'];
$success = '';
$error = '';

// جلب بيانات الخبر
$query = "SELECT n.*, u.full_name as author_name, u.profile_image as author_image,
                 (SELECT COUNT(*) FROM news_likes WHERE news_id = n.id) as likes_count,
                 (SELECT COUNT(*) FROM news_comments WHERE news_id = n.id AND status = 'approved') as comments_count
          FROM news n 
          JOIN users u ON n.author_id = u.id 
          WHERE n.id = ? AND n.status = 'published'";
$stmt = $db->prepare($query);
$stmt->execute([$news_id]);
$news = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$news) {
    $error = "الخبر غير موجود";
    $pageTitle = "خبر غير موجود";
} else {
    $pageTitle = $news['title'];
    
    // زيادة عدد المشاهدات
    $update_query = "UPDATE news SET views = views + 1 WHERE id = ?";
    $update_stmt = $db->prepare($update_query);
    $update_stmt->execute([$news_id]);
}

require_once 'includes/header.php';

// فئات الأخبار
$categories = [
    'general' => 'عام',
    'courses' => 'الدورات',
    'events' => 'الفعاليات',
    'projects' => 'المشاريع',
    'announcements' => 'إعلانات',
    'achievements' => 'الإنجازات'
];

// جلب التعليقات
$comments_query = "SELECT nc.*, u.full_name as commenter_name, u.profile_image as commenter_image
                   FROM news_comments nc 
                   JOIN users u ON nc.user_id = u.id 
                   WHERE nc.news_id = ? AND nc.status = 'approved' 
                   ORDER BY nc.created_at DESC";
$comments_stmt = $db->prepare($comments_query);
$comments_stmt->execute([$news_id]);
$comments = $comments_stmt->fetchAll(PDO::FETCH_ASSOC);

// جلب الكلمات الدلالية
$tags_query = "SELECT tag FROM news_tags WHERE news_id = ?";
$tags_stmt = $db->prepare($tags_query);
$tags_stmt->execute([$news_id]);
$tags = $tags_stmt->fetchAll(PDO::FETCH_ASSOC);

// التحقق من إعجاب المستخدم الحالي
$user_liked = false;
if (isset($_SESSION['user_id'])) {
    $like_query = "SELECT * FROM news_likes WHERE news_id = ? AND user_id = ?";
    $like_stmt = $db->prepare($like_query);
    $like_stmt->execute([$news_id, $_SESSION['user_id']]);
    $user_liked = $like_stmt->fetch(PDO::FETCH_ASSOC) !== false;
}

// معالجة إضافة تعليق
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_comment'])) {
    if (!isset($_SESSION['user_id'])) {
        $error = "يجب تسجيل الدخول لإضافة تعليق";
    } else {
        $comment = sanitizeInput($_POST['comment']);
        
        if (empty($comment)) {
            $error = "نص التعليق مطلوب";
        } else {
            $query = "INSERT INTO news_comments (news_id, user_id, comment) VALUES (?, ?, ?)";
            $stmt = $db->prepare($query);
            
            if ($stmt->execute([$news_id, $_SESSION['user_id'], $comment])) {
                $success = "تم إضافة التعليق بنجاح! سيظهر بعد المراجعة.";
                
                // إرسال إشعار للمدير
                $notification_query = "INSERT INTO notifications (user_id, title, message, type) 
                                      VALUES (1, 'تعليق جديد', 'تم إضافة تعليق جديد على الخبر: {$news['title']}', 'comment')";
                $db->exec($notification_query);
                
                // إعادة تحميل الصفحة
                echo '<script>setTimeout(function() { window.location.reload(); }, 2000);</script>';
            } else {
                $error = "حدث خطأ أثناء إضافة التعليق";
            }
        }
    }
}

// معالجة الإعجاب
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['toggle_like'])) {
    if (!isset($_SESSION['user_id'])) {
        $error = "يجب تسجيل الدخول للإعجاب بالخبر";
    } else {
        if ($user_liked) {
            // إزالة الإعجاب
            $delete_query = "DELETE FROM news_likes WHERE news_id = ? AND user_id = ?";
            $delete_stmt = $db->prepare($delete_query);
            $delete_stmt->execute([$news_id, $_SESSION['user_id']]);
            $user_liked = false;
            $news['likes_count']--;
        } else {
            // إضافة الإعجاب
            $insert_query = "INSERT INTO news_likes (news_id, user_id) VALUES (?, ?)";
            $insert_stmt = $db->prepare($insert_query);
            $insert_stmt->execute([$news_id, $_SESSION['user_id']]);
            $user_liked = true;
            $news['likes_count']++;
        }
        
        // تحديث العدد في الجدول الرئيسي
        $update_likes_query = "UPDATE news SET likes = ? WHERE id = ?";
        $update_likes_stmt = $db->prepare($update_likes_query);
        $update_likes_stmt->execute([$news['likes_count'], $news_id]);
    }
}
?>

<div class="container py-5">
    <?php if ($error && $error !== "الخبر غير موجود"): ?>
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

    <?php if ($news): ?>
        <!-- مسار التنقل -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">الرئيسية</a></li>
                <li class="breadcrumb-item"><a href="news.php">الأخبار</a></li>
                <li class="breadcrumb-item active"><?php echo htmlspecialchars($news['title']); ?></li>
            </ol>
        </nav>

        <div class="row">
            <!-- المحتوى الرئيسي -->
            <div class="col-lg-8">
                <!-- العنوان والمعلومات -->
                <div class="card mb-4 border-0 shadow-sm">
                    <div class="card-body">
                        <?php if ($news['is_urgent']): ?>
                            <span class="badge bg-danger mb-3">
                                <i class="fas fa-exclamation-triangle me-1"></i>عاجل
                            </span>
                        <?php endif; ?>
                        
                        <h1 class="card-title h2 mb-3"><?php echo htmlspecialchars($news['title']); ?></h1>
                        
                        <div class="news-meta mb-4">
                            <div class="d-flex flex-wrap align-items-center text-muted">
                                <div class="me-4 mb-2">
                                    <i class="fas fa-user me-1"></i>
                                    كتب بواسطة: <?php echo htmlspecialchars($news['author_name']); ?>
                                </div>
                                <div class="me-4 mb-2">
                                    <i class="fas fa-calendar me-1"></i>
                                    <?php echo formatDate($news['created_at']); ?>
                                </div>
                                <div class="me-4 mb-2">
                                    <i class="fas fa-folder me-1"></i>
                                    <?php echo $categories[$news['category']] ?? $news['category']; ?>
                                </div>
                                <div class="me-4 mb-2">
                                    <i class="fas fa-eye me-1"></i>
                                    <?php echo $news['views'] ?? 0; ?> مشاهدة
                                </div>
                            </div>
                        </div>

                        <!-- صورة الخبر -->
                        <?php if ($news['image_url']): ?>
                            <div class="text-center mb-4">
                                <img src="assets/uploads/news/<?php echo $news['image_url']; ?>" 
                                     class="img-fluid rounded shadow-sm" 
                                     alt="<?php echo htmlspecialchars($news['title']); ?>"
                                     style="max-height: 400px; width: auto;">
                                <?php if ($news['image_caption']): ?>
                                    <p class="text-muted mt-2">
                                        <i class="fas fa-camera me-1"></i>
                                        <?php echo htmlspecialchars($news['image_caption']); ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <!-- محتوى الخبر -->
                        <div class="news-content mb-4">
                            <?php echo nl2br(htmlspecialchars($news['content'])); ?>
                        </div>

                        <!-- الكلمات الدلالية -->
                        <?php if (count($tags) > 0): ?>
                            <div class="mt-4 pt-4 border-top">
                                <strong>الكلمات الدلالية:</strong>
                                <div class="d-flex flex-wrap gap-2 mt-2">
                                    <?php foreach ($tags as $tag): ?>
                                        <a href="news.php?search=<?php echo urlencode($tag['tag']); ?>" class="badge bg-secondary text-decoration-none">
                                            <i class="fas fa-tag me-1"></i>
                                            <?php echo htmlspecialchars($tag['tag']); ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- إجراءات الخبر -->
                        <div class="mt-4 pt-4 border-top">
                            <div class="d-flex justify-content-between align-items-center flex-wrap">
                                <div class="btn-group" role="group">
                                    <form method="POST" class="d-inline">
                                        <button type="submit" name="toggle_like" class="btn <?php echo $user_liked ? 'btn-danger' : 'btn-outline-danger'; ?>">
                                            <i class="fas fa-heart me-1"></i>
                                            <span class="like-count"><?php echo $news['likes_count'] ?? 0; ?></span>
                                        </button>
                                    </form>
                                    <button type="button" class="btn btn-outline-secondary" onclick="window.print()">
                                        <i class="fas fa-print me-1"></i>طباعة
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary" onclick="shareNews()">
                                        <i class="fas fa-share-alt me-1"></i>مشاركة
                                    </button>
                                </div>
                                <div class="text-muted mt-2 mt-md-0">
                                    <small>
                                        <i class="fas fa-clock me-1"></i>
                                        آخر تحديث: <?php echo formatDate($news['updated_at']); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- التعليقات -->
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-light">
                        <h5 class="mb-0">
                            <i class="fas fa-comments me-2"></i>
                            التعليقات (<?php echo count($comments); ?>)
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($comments) > 0): ?>
                            <div class="comments-list">
                                <?php foreach ($comments as $comment): ?>
                                    <div class="comment-item mb-4 pb-3 border-bottom">
                                        <div class="d-flex">
                                            <img src="assets/uploads/profiles/<?php echo $comment['commenter_image'] ?? 'default-avatar.png'; ?>" 
                                                 class="rounded-circle me-3" 
                                                 style="width: 50px; height: 50px; object-fit: cover;" 
                                                 alt="صورة <?php echo htmlspecialchars($comment['commenter_name']); ?>">
                                            <div class="flex-grow-1">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($comment['commenter_name']); ?></h6>
                                                    <small class="text-muted">
                                                        <?php echo timeAgo($comment['created_at']); ?>
                                                    </small>
                                                </div>
                                                <p class="mb-2 text-muted"><?php echo nl2br(htmlspecialchars($comment['comment'])); ?></p>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-comments fa-2x text-muted mb-3"></i>
                                <p class="text-muted">لا توجد تعليقات بعد. كن أول من يعلق!</p>
                            </div>
                        <?php endif; ?>

                        <!-- نموذج إضافة تعليق -->
                        <?php if (isLoggedIn()): ?>
                            <div class="mt-4 pt-3 border-top">
                                <h6>أضف تعليقاً:</h6>
                                <form method="POST" action="">
                                    <div class="mb-3">
                                        <textarea class="form-control" name="comment" rows="4" 
                                                  placeholder="اكتب تعليقك هنا..." required></textarea>
                                    </div>
                                    <button type="submit" name="add_comment" class="btn btn-primary">
                                        <i class="fas fa-paper-plane me-1"></i>إضافة التعليق
                                    </button>
                                </form>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info text-center mt-3">
                                <i class="fas fa-info-circle me-2"></i>
                                يجب <a href="login.php" class="alert-link">تسجيل الدخول</a> لإضافة تعليق
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- الشريط الجانبي -->
            <div class="col-lg-4">
                <!-- معلومات الكاتب -->
                <div class="card mb-4 border-0 shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h6 class="mb-0">
                            <i class="fas fa-user-edit me-2"></i>
                            معلومات الكاتب
                        </h6>
                    </div>
                    <div class="card-body text-center">
                        <img src="assets/uploads/profiles/<?php echo $news['author_image'] ?? 'default-avatar.png'; ?>" 
                             class="rounded-circle mb-3 border" 
                             style="width: 100px; height: 100px; object-fit: cover;" 
                             alt="صورة <?php echo htmlspecialchars($news['author_name']); ?>">
                        <h5><?php echo htmlspecialchars($news['author_name']); ?></h5>
                        <p class="text-muted">كاتب الخبر</p>
                    </div>
                </div>

                <!-- إحصائيات الخبر -->
                <div class="card mb-4 border-0 shadow-sm">
                    <div class="card-header bg-info text-white">
                        <h6 class="mb-0">
                            <i class="fas fa-chart-bar me-2"></i>
                            إحصائيات الخبر
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span>المشاهدات:</span>
                            <strong><?php echo $news['views'] ?? 0; ?></strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>الإعجابات:</span>
                            <strong><?php echo $news['likes_count'] ?? 0; ?></strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>التعليقات:</span>
                            <strong><?php echo $news['comments_count'] ?? 0; ?></strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>التصنيف:</span>
                            <strong><?php echo $categories[$news['category']] ?? $news['category']; ?></strong>
                        </div>
                    </div>
                </div>

                <!-- أخبار مشابهة -->
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-warning text-dark">
                        <h6 class="mb-0">
                            <i class="fas fa-newspaper me-2"></i>
                            أخبار مشابهة
                        </h6>
                    </div>
                    <div class="card-body">
                        <?php
                        $similar_query = "SELECT n.id, n.title, n.created_at, n.image_url, n.views
                                         FROM news n 
                                         WHERE n.category = ? AND n.id != ? AND n.status = 'published' 
                                         ORDER BY n.created_at DESC 
                                         LIMIT 5";
                        $similar_stmt = $db->prepare($similar_query);
                        $similar_stmt->execute([$news['category'], $news_id]);
                        $similar_news = $similar_stmt->fetchAll(PDO::FETCH_ASSOC);
                        ?>
                        
                        <?php if (count($similar_news) > 0): ?>
                            <?php foreach ($similar_news as $similar): ?>
                                <div class="mb-3 pb-2 border-bottom">
                                    <h6 class="small mb-1">
                                        <a href="news-details.php?id=<?php echo $similar['id']; ?>" class="text-decoration-none">
                                            <?php echo htmlspecialchars($similar['title']); ?>
                                        </a>
                                    </h6>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <small class="text-muted">
                                            <?php echo formatDate($similar['created_at']); ?>
                                        </small>
                                        <small class="text-muted">
                                            <i class="fas fa-eye me-1"></i>
                                            <?php echo $similar['views']; ?>
                                        </small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted text-center mb-0">لا توجد أخبار مشابهة</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

    <?php else: ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
                <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                <h4 class="text-muted">الخبر غير موجود</h4>
                <p class="text-muted">قد يكون الخبر قد تم حذفه أو لا يوجد.</p>
                <a href="news.php" class="btn btn-primary">العودة إلى الأخبار</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
function shareNews() {
    const title = '<?php echo addslashes($news['title']); ?>';
    const text = '<?php echo addslashes(truncateText($news['content'], 100)); ?>';
    const url = window.location.href;

    if (navigator.share) {
        navigator.share({
            title: title,
            text: text,
            url: url
        })
        .then(() => console.log('تمت المشاركة بنجاح'))
        .catch((error) => console.log('خطأ في المشاركة:', error));
    } else {
        // نسخ الرابط إذا لم يكن المشاركة مدعومة
        navigator.clipboard.writeText(url);
        alert('تم نسخ رابط الخبر إلى الحافظة');
    }
}

// تحديث عدد الإعجابات بدون إعادة تحميل الصفحة
document.addEventListener('DOMContentLoaded', function() {
    const likeForm = document.querySelector('form[method="POST"]');
    const likeButton = likeForm?.querySelector('button[name="toggle_like"]');
    const likeCount = likeButton?.querySelector('.like-count');
    
    if (likeForm) {
        likeForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(html => {
                // تحديث الجزء المعني فقط
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const newLikeButton = doc.querySelector('button[name="toggle_like"]');
                const newLikeCount = newLikeButton?.querySelector('.like-count');
                
                if (likeButton && newLikeButton && likeCount && newLikeCount) {
                    likeButton.className = newLikeButton.className;
                    likeCount.textContent = newLikeCount.textContent;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                location.reload();
            });
        });
    }
});
</script>

<style>
.news-content {
    line-height: 1.8;
    font-size: 1.1rem;
    color: #333;
}

.news-content p {
    margin-bottom: 1.5rem;
}

.news-meta {
    border-bottom: 1px solid #e9ecef;
    padding-bottom: 1rem;
}

.comment-item {
    border-bottom: 1px solid #e9ecef;
}

.comment-item:last-child {
    border-bottom: none;
}

@media (max-width: 768px) {
    .news-content {
        font-size: 1rem;
    }
    
    .btn-group {
        flex-direction: column;
        width: 100%;
    }
    
    .btn-group .btn {
        margin-bottom: 0.5rem;
        width: 100%;
    }
}
</style>

<?php
require_once 'includes/footer.php';
?>