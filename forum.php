<?php
$pageTitle = "المنتدى";
require_once 'includes/config.php';
require_once 'includes/header.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';

$database = new Database();
$db = $database->getConnection();

// جلب فئات المنتدى
$query = "SELECT * FROM forum_categories WHERE is_public = 1 ORDER BY sort_order ASC";
$stmt = $db->prepare($query);
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// جلب أحدث المواضيع
$query = "SELECT ft.*, fc.name as category_name, u.full_name as author_name, 
                 (SELECT COUNT(*) FROM forum_replies WHERE topic_id = ft.id AND status = 'published') as replies_count
          FROM forum_topics ft 
          JOIN forum_categories fc ON ft.category_id = fc.id 
          JOIN users u ON ft.user_id = u.id 
          WHERE ft.status = 'open' 
          ORDER BY ft.last_reply_at DESC, ft.created_at DESC 
          LIMIT 10";
$stmt = $db->prepare($query);
$stmt->execute();
$recent_topics = $stmt->fetchAll(PDO::FETCH_ASSOC);

// جلب المواضيع المثبتة
$query = "SELECT ft.*, fc.name as category_name, u.full_name as author_name,
                 (SELECT COUNT(*) FROM forum_replies WHERE topic_id = ft.id AND status = 'published') as replies_count
          FROM forum_topics ft 
          JOIN forum_categories fc ON ft.category_id = fc.id 
          JOIN users u ON ft.user_id = u.id 
          WHERE ft.status = 'pinned' 
          ORDER BY ft.created_at DESC 
          LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute();
$pinned_topics = $stmt->fetchAll(PDO::FETCH_ASSOC);

// إحصائيات المنتدى
$stats_query = "SELECT 
    (SELECT COUNT(*) FROM forum_topics) as total_topics,
    (SELECT COUNT(*) FROM forum_replies WHERE status = 'published') as total_replies,
    (SELECT COUNT(*) FROM users WHERE status = 'active') as total_members,
    (SELECT full_name FROM users ORDER BY last_login DESC LIMIT 1) as newest_member";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->execute();
$forum_stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
?>

<div class="container py-5">
    <div class="row">
        <div class="col-12">
            <h1 class="section-title">منتدى النادي</h1>
            <p class="text-center text-muted mb-5">مكان لتبادل المعرفة والخبرات بين أعضاء النادي</p>
        </div>
    </div>

    <!-- إحصائيات سريعة -->
    <div class="row mb-4">
        <div class="col-md-3 col-6">
            <div class="card text-center bg-primary text-white">
                <div class="card-body">
                    <h3 class="mb-0"><?php echo $forum_stats['total_topics']; ?></h3>
                    <p class="mb-0">موضوع</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card text-center bg-success text-white">
                <div class="card-body">
                    <h3 class="mb-0"><?php echo $forum_stats['total_replies']; ?></h3>
                    <p class="mb-0">رد</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card text-center bg-warning text-white">
                <div class="card-body">
                    <h3 class="mb-0"><?php echo $forum_stats['total_members']; ?></h3>
                    <p class="mb-0">عضو</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card text-center bg-info text-white">
                <div class="card-body">
                    <h3 class="mb-0"><?php echo $forum_stats['newest_member']; ?></h3>
                    <p class="mb-0">أحدث عضو</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- المحتوى الرئيسي -->
        <div class="col-lg-8">
            <?php if (isLoggedIn()): ?>
                <div class="card mb-4">
                    <div class="card-body text-center">
                        <a href="forum-new-topic.php" class="btn btn-primary btn-lg">
                            <i class="fas fa-plus me-2"></i>إنشاء موضوع جديد
                        </a>
                    </div>
                </div>
            <?php endif; ?>

            <!-- المواضيع المثبتة -->
            <?php if (count($pinned_topics) > 0): ?>
                <div class="card mb-4">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0">
                            <i class="fas fa-thumbtack me-2"></i>المواضيع المثبتة
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            <?php foreach ($pinned_topics as $topic): ?>
                                <div class="list-group-item">
                                    <div class="row align-items-center">
                                        <div class="col-md-1 text-center">
                                            <i class="fas fa-thumbtack text-warning fa-lg"></i>
                                        </div>
                                        <div class="col-md-7">
                                            <h6 class="mb-1">
                                                <a href="forum-topic.php?id=<?php echo $topic['id']; ?>" class="text-decoration-none">
                                                    <?php echo $topic['title']; ?>
                                                </a>
                                            </h6>
                                            <small class="text-muted">
                                                كتب بواسطة <?php echo $topic['author_name']; ?>
                                                في <?php echo date('Y-m-d', strtotime($topic['created_at'])); ?>
                                            </small>
                                        </div>
                                        <div class="col-md-2 text-center">
                                            <span class="badge bg-primary"><?php echo $topic['replies_count']; ?> ردود</span>
                                        </div>
                                        <div class="col-md-2 text-center">
                                            <span class="badge bg-secondary"><?php echo $topic['category_name']; ?></span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- أحدث المواضيع -->
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-clock me-2"></i>أحدث المواضيع
                    </h5>
                </div>
                <div class="card-body p-0">
                    <?php if (count($recent_topics) > 0): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($recent_topics as $topic): ?>
                                <div class="list-group-item">
                                    <div class="row align-items-center">
                                        <div class="col-md-1 text-center">
                                            <?php if ($topic['replies_count'] > 10): ?>
                                                <i class="fas fa-fire text-danger fa-lg"></i>
                                            <?php else: ?>
                                                <i class="fas fa-comment text-primary fa-lg"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-md-7">
                                            <h6 class="mb-1">
                                                <a href="forum-topic.php?id=<?php echo $topic['id']; ?>" class="text-decoration-none">
                                                    <?php echo $topic['title']; ?>
                                                </a>
                                            </h6>
                                            <small class="text-muted">
                                                كتب بواسطة <?php echo $topic['author_name']; ?>
                                                في <?php echo date('Y-m-d', strtotime($topic['created_at'])); ?>
                                            </small>
                                        </div>
                                        <div class="col-md-2 text-center">
                                            <span class="badge bg-primary"><?php echo $topic['replies_count']; ?> ردود</span>
                                        </div>
                                        <div class="col-md-2 text-center">
                                            <span class="badge bg-secondary"><?php echo $topic['category_name']; ?></span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-comments fa-3x text-muted mb-3"></i>
                            <p class="text-muted">لا توجد مواضيع بعد. كن أول من يبدأ نقاش!</p>
                            <?php if (isLoggedIn()): ?>
                                <a href="forum-new-topic.php" class="btn btn-primary">إنشاء أول موضوع</a>
                            <?php else: ?>
                                <a href="login.php" class="btn btn-primary">سجل الدخول لإنشاء موضوع</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- الشريط الجانبي -->
        <div class="col-lg-4">
            <!-- فئات المنتدى -->
            <div class="card mb-4">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-folder me-2"></i>فئات المنتدى
                    </h5>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        <?php foreach ($categories as $category): ?>
                            <a href="forum-category.php?id=<?php echo $category['id']; ?>" 
                               class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                <?php echo $category['name']; ?>
                                <span class="badge bg-primary rounded-pill">
                                    <?php
                                    $count_query = "SELECT COUNT(*) as count FROM forum_topics WHERE category_id = ?";
                                    $count_stmt = $db->prepare($count_query);
                                    $count_stmt->execute([$category['id']]);
                                    $topic_count = $count_stmt->fetch(PDO::FETCH_ASSOC)['count'];
                                    echo $topic_count;
                                    ?>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- الأعضاء النشطين -->
            <div class="card mb-4">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-users me-2"></i>الأعضاء النشطين
                    </h5>
                </div>
                <div class="card-body">
                    <?php
                    $active_users_query = "SELECT u.full_name, u.role, u.last_login 
                                          FROM users u 
                                          WHERE u.status = 'active' 
                                          ORDER BY u.last_login DESC 
                                          LIMIT 10";
                    $active_users_stmt = $db->prepare($active_users_query);
                    $active_users_stmt->execute();
                    $active_users = $active_users_stmt->fetchAll(PDO::FETCH_ASSOC);
                    ?>
                    
                    <div class="list-group list-group-flush">
                        <?php foreach ($active_users as $user): ?>
                            <div class="list-group-item px-0">
                                <div class="d-flex align-items-center">
                                    <div class="flex-shrink-0">
                                        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center" 
                                             style="width: 35px; height: 35px; font-size: 0.8rem;">
                                            <?php echo substr($user['full_name'], 0, 2); ?>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h6 class="mb-0"><?php echo $user['full_name']; ?></h6>
                                        <small class="text-muted">
                                            <?php 
                                            switch($user['role']) {
                                                case 'admin': echo 'مدير'; break;
                                                case 'instructor': echo 'مدرب'; break;
                                                default: echo 'عضو';
                                            }
                                            ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- إرشادات المنتدى -->
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-info-circle me-2"></i>إرشادات المنتدى
                    </h5>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            احترم آراء الآخرين
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            استخدم لغة مهنية ومناسبة
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            ابحث قبل إنشاء موضوع جديد
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            قدم المساعدة للآخرين
                        </li>
                        <li class="mb-0">
                            <i class="fas fa-check text-success me-2"></i>
                            استخدم العناوين الواضحة
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>