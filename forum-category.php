<?php
$pageTitle = "فئة المنتدى";
require_once 'includes/config.php';
require_once 'includes/header.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';

$database = new Database();
$db = $database->getConnection();

// التحقق من وجود معرف الفئة
if (!isset($_GET['id'])) {
    redirect('forum.php');
}

$category_id = $_GET['id'];

// جلب بيانات الفئة
$query = "SELECT * FROM forum_categories WHERE id = ? AND is_public = 1";
$stmt = $db->prepare($query);
$stmt->execute([$category_id]);
$category = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$category) {
    $error = "الفئة غير موجودة";
    $pageTitle = "فئة غير موجودة";
} else {
    $pageTitle = $category['name'];
}

// جلب مواضيع الفئة
$query = "SELECT ft.*, u.full_name as author_name, 
                 (SELECT COUNT(*) FROM forum_replies WHERE topic_id = ft.id AND status = 'published') as replies_count
          FROM forum_topics ft 
          JOIN users u ON ft.user_id = u.id 
          WHERE ft.category_id = ? 
          ORDER BY 
            CASE WHEN ft.status = 'pinned' THEN 0 ELSE 1 END,
            ft.last_reply_at DESC, 
            ft.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute([$category_id]);
$topics = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container py-5">
    <?php if ($category): ?>
        <!-- مسار التنقل -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="forum.php">المنتدى</a></li>
                <li class="breadcrumb-item active"><?php echo $category['name']; ?></li>
            </ol>
        </nav>

        <!-- عنوان الفئة -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h1 class="h3 mb-1"><?php echo $category['name']; ?></h1>
                        <?php if ($category['description']): ?>
                            <p class="text-muted mb-0"><?php echo $category['description']; ?></p>
                        <?php endif; ?>
                    </div>
                    <?php if (isLoggedIn()): ?>
                        <a href="forum-new-topic.php?category=<?php echo $category_id; ?>" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>موضوع جديد
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- قائمة المواضيع -->
        <div class="card">
            <div class="card-header bg-light">
                <div class="row">
                    <div class="col-md-6">
                        <strong>المواضيع</strong>
                    </div>
                    <div class="col-md-2 text-center">
                        <strong>الردود</strong>
                    </div>
                    <div class="col-md-2 text-center">
                        <strong>المشاهدات</strong>
                    </div>
                    <div class="col-md-2 text-center">
                        <strong>آخر مشاركة</strong>
                    </div>
                </div>
            </div>
            
            <?php if (count($topics) > 0): ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($topics as $topic): ?>
                        <div class="list-group-item">
                            <div class="row align-items-center">
                                <div class="col-md-6">
                                    <div class="d-flex align-items-center">
                                        <?php if ($topic['status'] == 'pinned'): ?>
                                            <i class="fas fa-thumbtack text-warning me-2" title="مثبت"></i>
                                        <?php elseif ($topic['status'] == 'closed'): ?>
                                            <i class="fas fa-lock text-danger me-2" title="مغلق"></i>
                                        <?php else: ?>
                                            <i class="fas fa-comment text-primary me-2"></i>
                                        <?php endif; ?>
                                        
                                        <div>
                                            <h6 class="mb-1">
                                                <a href="forum-topic.php?id=<?php echo $topic['id']; ?>" class="text-decoration-none">
                                                    <?php echo $topic['title']; ?>
                                                </a>
                                            </h6>
                                            <small class="text-muted">
                                                بواسطة <?php echo $topic['author_name']; ?>
                                                في <?php echo date('Y-m-d', strtotime($topic['created_at'])); ?>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-2 text-center">
                                    <span class="badge bg-primary"><?php echo $topic['replies_count']; ?></span>
                                </div>
                                <div class="col-md-2 text-center">
                                    <span class="badge bg-secondary"><?php echo $topic['views']; ?></span>
                                </div>
                                <div class="col-md-2 text-center">
                                    <small class="text-muted">
                                        <?php echo $topic['last_reply_at'] ? date('Y-m-d', strtotime($topic['last_reply_at'])) : 'لا يوجد'; ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="card-body text-center py-5">
                    <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">لا توجد مواضيع في هذه الفئة بعد</h5>
                    <p class="text-muted">كن أول من يبدأ نقاشاً في هذا القسم</p>
                    <?php if (isLoggedIn()): ?>
                        <a href="forum-new-topic.php?category=<?php echo $category_id; ?>" class="btn btn-primary">
                            ابدأ أول موضوع
                        </a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-primary">سجل الدخول لإنشاء موضوع</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

    <?php else: ?>
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                <h4 class="text-muted">الفئة غير موجودة</h4>
                <p class="text-muted">قد تكون الفئة قد تم حذفها أو لا يوجد صلاحية للوصول إليها.</p>
                <a href="forum.php" class="btn btn-primary">العودة إلى المنتدى</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
require_once 'includes/footer.php';
?>