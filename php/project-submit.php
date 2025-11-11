<?php
$pageTitle = "تفاصيل المشروع";
require_once 'includes/config.php';
require_once 'includes/header.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';

$database = new Database();
$db = $database->getConnection();

// التحقق من وجود معرف المشروع
if (!isset($_GET['id'])) {
    redirect('projects.php');
}

$project_id = $_GET['id'];
$success = '';
$error = '';

// جلب بيانات المشروع
$query = "SELECT p.*, u.full_name as creator_name, u.profile_image as creator_image, u.email as creator_email,
                 (SELECT COUNT(*) FROM project_likes WHERE project_id = p.id) as likes_count,
                 (SELECT COUNT(*) FROM project_comments WHERE project_id = p.id AND status = 'approved') as comments_count
          FROM projects p 
          JOIN users u ON p.created_by = u.id 
          WHERE p.id = ? AND p.status = 'published'";
$stmt = $db->prepare($query);
$stmt->execute([$project_id]);
$project = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$project) {
    $error = "المشروع غير موجود";
    $pageTitle = "مشروع غير موجود";
} else {
    $pageTitle = $project['title'];
    
    // زيادة عدد المشاهدات
    $update_query = "UPDATE projects SET views = views + 1 WHERE id = ?";
    $update_stmt = $db->prepare($update_query);
    $update_stmt->execute([$project_id]);
}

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

// جلب التعليقات
$query = "SELECT pc.*, u.full_name as commenter_name, u.profile_image as commenter_image
          FROM project_comments pc 
          JOIN users u ON pc.user_id = u.id 
          WHERE pc.project_id = ? AND pc.status = 'approved' 
          ORDER BY pc.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute([$project_id]);
$comments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// معالجة إضافة تعليق
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_comment'])) {
    if (!isset($_SESSION['user_id'])) {
        $error = "يجب تسجيل الدخول لإضافة تعليق";
    } else {
        $comment = sanitizeInput($_POST['comment']);
        
        if (empty($comment)) {
            $error = "نص التعليق مطلوب";
        } else {
            $query = "INSERT INTO project_comments (project_id, user_id, comment) VALUES (?, ?, ?)";
            $stmt = $db->prepare($query);
            
            if ($stmt->execute([$project_id, $_SESSION['user_id'], $comment])) {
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
    <?php if ($error && $error !== "المشروع غير موجود"): ?>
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

    <?php if ($project): ?>
        <!-- مسار التنقل -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="projects.php">المشاريع</a></li>
                <li class="breadcrumb-item active"><?php echo htmlspecialchars($project['title']); ?></li>
            </ol>
        </nav>

        <div class="row">
            <!-- المحتوى الرئيسي -->
            <div class="col-lg-8">
                <!-- صورة المشروع -->
                <div class="card mb-4">
                    <img src="assets/uploads/projects/<?php echo $project['image_url'] ?? 'default-project.jpg'; ?>" 
                         class="card-img-top" 
                         alt="<?php echo htmlspecialchars($project['title']); ?>"
                         style="max-height: 400px; object-fit: cover;">
                </div>

                <!-- معلومات المشروع -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><?php echo htmlspecialchars($project['title']); ?></h5>
                    </div>
                    <div class="card-body">
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <strong>الفئة:</strong>
                                <span class="badge bg-secondary"><?php echo $categories[$project['category']] ?? $project['category']; ?></span>
                            </div>
                            <div class="col-md-6 text-md-end">
                                <div class="btn-group" role="group">
                                    <?php if (!empty($project['github_url'])): ?>
                                        <a href="<?php echo $project['github_url']; ?>" target="_blank" class="btn btn-dark">
                                            <i class="fab fa-github me-1"></i>GitHub
                                        </a>
                                    <?php endif; ?>
                                    <?php if (!empty($project['live_demo_url'])): ?>
                                        <a href="<?php echo $project['live_demo_url']; ?>" target="_blank" class="btn btn-success">
                                            <i class="fas fa-external-link-alt me-1"></i>عرض مباشر
                                        </a>
                                    <?php endif; ?>
                                    <?php if (!empty($project['video_url'])): ?>
                                        <a href="<?php echo $project['video_url']; ?>" target="_blank" class="btn btn-danger">
                                            <i class="fab fa-youtube me-1"></i>فيديو
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <h6>وصف المشروع:</h6>
                        <p class="card-text"><?php echo nl2br(htmlspecialchars($project['description'])); ?></p>

                        <?php if (!empty($project['technologies'])): ?>
                            <h6 class="mt-4">التقنيات المستخدمة:</h6>
                            <div class="d-flex flex-wrap gap-2">
                                <?php
                                $techs = explode(',', $project['technologies']);
                                foreach ($techs as $tech):
                                ?>
                                    <span class="badge bg-primary"><?php echo trim($tech); ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer bg-transparent">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="text-muted">
                                <i class="fas fa-eye me-1"></i> <?php echo $project['views'] ?? 0; ?> مشاهدة
                                <i class="fas fa-heart ms-3 me-1"></i> <?php echo $project['likes_count'] ?? 0; ?> إعجاب
                                <i class="fas fa-comment ms-3 me-1"></i> <?php echo $project['comments_count'] ?? 0; ?> تعليق
                            </div>
                            <small class="text-muted">
                                <i class="fas fa-calendar me-1"></i>
                                <?php echo formatDate($project['created_at']); ?>
                            </small>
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
                <!-- معلومات المنشئ -->
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h6 class="mb-0">معلومات المنشئ</h6>
                    </div>
                    <div class="card-body text-center">
                        <img src="assets/uploads/profiles/<?php echo $project['creator_image'] ?? 'default-avatar.png'; ?>" 
                             class="rounded-circle mb-3" 
                             style="width: 100px; height: 100px; object-fit: cover;" 
                             alt="صورة <?php echo htmlspecialchars($project['creator_name']); ?>">
                        <h5><?php echo htmlspecialchars($project['creator_name']); ?></h5>
                        <p class="text-muted">منشئ المشروع</p>
                        <a href="mailto:<?php echo $project['creator_email']; ?>" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-envelope me-1"></i>اتصل بالمنشئ
                        </a>
                    </div>
                </div>

                <!-- إحصائيات المشروع -->
                <div class="card mb-4">
                    <div class="card-header bg-info text-white">
                        <h6 class="mb-0">إحصائيات المشروع</h6>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span>المشاهدات:</span>
                            <strong><?php echo $project['views'] ?? 0; ?></strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>الإعجابات:</span>
                            <strong><?php echo $project['likes_count'] ?? 0; ?></strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>التعليقات:</span>
                            <strong><?php echo $project['comments_count'] ?? 0; ?></strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>تاريخ النشر:</span>
                            <strong><?php echo date('Y-m-d', strtotime($project['created_at'])); ?></strong>
                        </div>
                    </div>
                </div>

                <!-- مشاريع مشابهة -->
                <div class="card">
                    <div class="card-header bg-warning text-dark">
                        <h6 class="mb-0">مشاريع مشابهة</h6>
                    </div>
                    <div class="card-body">
                        <?php
                        $similar_query = "SELECT id, title, image_url, created_at 
                                         FROM projects 
                                         WHERE category = ? AND id != ? AND status = 'published' 
                                         ORDER BY created_at DESC 
                                         LIMIT 3";
                        $similar_stmt = $db->prepare($similar_query);
                        $similar_stmt->execute([$project['category'], $project_id]);
                        $similar_projects = $similar_stmt->fetchAll(PDO::FETCH_ASSOC);
                        ?>
                        
                        <?php if (count($similar_projects) > 0): ?>
                            <?php foreach ($similar_projects as $similar): ?>
                                <div class="d-flex align-items-center mb-3">
                                    <img src="assets/uploads/projects/<?php echo $similar['image_url'] ?? 'default-project.jpg'; ?>" 
                                         class="rounded me-3" 
                                         style="width: 60px; height: 60px; object-fit: cover;" 
                                         alt="<?php echo htmlspecialchars($similar['title']); ?>">
                                    <div>
                                        <h6 class="mb-1 small">
                                            <a href="project-details.php?id=<?php echo $similar['id']; ?>" class="text-decoration-none">
                                                <?php echo htmlspecialchars($similar['title']); ?>
                                            </a>
                                        </h6>
                                        <small class="text-muted">
                                            <?php echo date('Y-m-d', strtotime($similar['created_at'])); ?>
                                        </small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted text-center mb-0">لا توجد مشاريع مشابهة</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

    <?php else: ?>
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                <h4 class="text-muted">المشروع غير موجود</h4>
                <p class="text-muted">قد يكون المشروع قد تم حذفه أو لا يوجد.</p>
                <a href="projects.php" class="btn btn-primary">العودة إلى المشاريع</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
require_once 'includes/footer.php';
?>