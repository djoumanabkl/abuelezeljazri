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
                
                // إعادة تحميل الصفحة
                echo '<script>setTimeout(function() { window.location.reload(); }, 2000);</script>';
            } else {
                $error = "حدث خطأ أثناء إضافة التعليق";
            }
        }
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
                <li class="breadcrumb-item"><a href="news.php">الأخبار</a></li>
                <li class="breadcrumb-item active"><?php echo htmlspecialchars($news['title']); ?></li>
            </ol>
        </nav>

        <div class="row">
            <!-- المحتوى الرئيسي -->
            <div class="col-lg-8">
                <!-- العنوان والمعلومات -->
                <div class="card mb-4">
                    <div class="card-body">
                        <?php if ($news['is_urgent']): ?>
                            <span class="badge bg-danger mb-3">عاجل</span>
                        <?php endif; ?>
                        
                        <h1 class="card-title h2"><?php echo htmlspecialchars($news['title']); ?></h1>
                        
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
                                     class="img-fluid rounded" 
                                     alt="<?php echo htmlspecialchars($news['title']); ?>"
                                     style="max-height: 400px; width: auto;">
                                <?php if ($news['image_caption']): ?>
                                    <p class="text-muted mt-2"><?php echo htmlspecialchars($news['image_caption']); ?></p>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <!-- محتوى الخبر -->
                        <div class="news-content">
                            <?php echo nl2br(htmlspecialchars($news['content'])); ?>
                        </div>

                        <!-- الكلمات الدلالية -->
                        <?php if (count($tags) > 0): ?>
                            <div class="mt-4 pt-4 border-top">
                                <strong>الكلمات الدلالية:</strong>
                                <div class="d-flex flex-wrap gap-2 mt-2">
                                    <?php foreach ($tags as $tag): ?>
                                        <a href="news.php?search=<?php echo urlencode($tag['tag']); ?>" class="badge bg-secondary text-decoration-none">
                                            <?php echo htmlspecialchars($tag['tag']); ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- إجراءات الخبر -->
                        <div class="mt-4 pt-4 border-top">
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="btn-group" role="group">
                                    <?php if (isLoggedIn()): ?>
                                        <button type="button" class="btn btn-outline-primary like-btn" data-news-id="<?php echo $news['id']; ?>">
                                            <i class="fas fa-heart me-1"></i>
                                            <span class="like-count"><?php echo $news['likes_count'] ?? 0; ?></span>
                                        </button>
                                    <?php endif; ?>
                                    <button type="button" class="btn btn-outline-secondary" onclick="window.print()">
                                        <i class="fas fa-print me-1"></i>طباعة
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary" onclick="shareNews()">
                                        <i class="fas fa-share-alt me-1"></i>مشاركة
                                    </button>
                                </div>
                                <div class="text-muted">
                                    <small>آخر تحديث: <?php echo formatDate($news['updated_at']); ?></small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- التعليقات -->
                <div class="card">
                    <div class="card-header bg-light">
                        <h5 class="mb-0">التعليقات (<?php echo count($comments); ?>)</h5>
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
                                                <h6 class="mb-1"><?php echo htmlspecialchars($comment['commenter_name']); ?></h6>
                                                <p class="mb-2"><?php echo nl2br(htmlspecialchars($comment['comment'])); ?></p>
                                                <small class="text-muted">
                                                    <i class="fas fa-clock me-1"></i>
                                                    <?php echo formatDate($comment['created_at']); ?>
                                                </small>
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
                            <div class="mt-4">
                                <h6>أضف تعليقاً:</h6>
                                <form method="POST" action="">
                                    <input type="hidden" name="add_comment" value="1">
                                    <div class="mb-3">
                                        <textarea class="form-control" name="comment" rows="4" 
                                                  placeholder="اكتب تعليقك هنا..." required></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-primary">إضافة التعليق</button>
                                </form>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info text-center">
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
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h6 class="mb-0">معلومات الكاتب</h6>
                    </div>
                    <div class="card-body text-center">
                        <img src="assets/uploads/profiles/<?php echo $news['author_image'] ?? 'default-avatar.png'; ?>" 
                             class="rounded-circle mb-3" 
                             style="width: 100px; height: 100px; object-fit: cover;" 
                             alt="صورة <?php echo htmlspecialchars($news['author_name']); ?>">
                        <h5><?php echo htmlspecialchars($news['author_name']); ?></h5>
                        <p class="text-muted">كاتب الخبر</p>
                    </div>
                </div>

                <!-- إحصائيات الخبر -->
                <div class="card mb-4">
                    <div class="card-header bg-info text-white">
                        <h6 class="mb-0">إحصائيات الخبر</h6>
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
                <div class="card">
                    <div class="card-header bg-warning text-dark">
                        <h6 class="mb-0">أخبار مشابهة</h6>
                    </div>
                    <div class="card-body">
                        <?php
                        $similar_query = "SELECT n.id, n.title, n.created_at, n.image_url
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
                                    <small class="text-muted">
                                        <?php echo date('Y-m-d', strtotime($similar['created_at'])); ?>
                                    </small>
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
        <div class="card">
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
    if (navigator.share) {
        navigator.share({
            title: '<?php echo addslashes($news['title']); ?>',
            text: '<?php echo addslashes(truncateText($news['content'], 100)); ?>',
            url: window.location.href
        })
        .then(() => console.log('تمت المشاركة بنجاح'))
        .catch((error) => console.log('خطأ في المشاركة:', error));
    } else {
        // نسخ الرابط إذا لم يكن المشاركة مدعومة
        navigator.clipboard.writeText(window.location.href);
        alert('تم نسخ رابط الخبر إلى الحافظة');
    }
}

// تفعيل زر الإعجاب
document.addEventListener('DOMContentLoaded', function() {
    const likeBtn = document.querySelector('.like-btn');
    
    if (likeBtn) {
        likeBtn.addEventListener('click', function() {
            const newsId = this.dataset.newsId;
            const likeCount = this.querySelector('.like-count');
            
            // تبديل حالة الإعجاب
            this.classList.toggle('liked');
            
            // تحديث العدد
            let currentCount = parseInt(likeCount.textContent);
            if (this.classList.contains('liked')) {
                likeCount.textContent = currentCount + 1;
                this.classList.remove('btn-outline-primary');
                this.classList.add('btn-primary');
            } else {
                likeCount.textContent = currentCount - 1;
                this.classList.remove('btn-primary');
                this.classList.add('btn-outline-primary');
            }
            
            // إرسال طلب AJAX
            toggleLike(newsId);
        });
    }
});

function toggleLike(newsId) {
    fetch('ajax/toggle-like.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            news_id: newsId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (!data.success) {
            console.error('خطأ في تحديث الإعجاب:', data.message);
        }
    })
    .catch(error => {
        console.error('خطأ في الإتصال:', error);
    });
}
</script>

<style>
.news-content {
    line-height: 1.8;
    font-size: 1.1rem;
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

.like-btn.liked {
    background-color: #dc3545;
    border-color: #dc3545;
    color: white;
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
    }
}
</style>

<?php
require_once 'includes/footer.php';
?>