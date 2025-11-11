<?php
$pageTitle = "المشاريع";
require_once 'includes/config.php';
require_once 'includes/header.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';

$database = new Database();
$db = $database->getConnection();

// فلترة المشاريع
$category = isset($_GET['category']) ? $_GET['category'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// بناء الاستعلام مع الفلترة
$query = "SELECT p.*, u.full_name as creator_name, 
                 (SELECT COUNT(*) FROM project_likes WHERE project_id = p.id) as likes_count,
                 (SELECT COUNT(*) FROM project_comments WHERE project_id = p.id AND status = 'approved') as comments_count
          FROM projects p 
          JOIN users u ON p.created_by = u.id 
          WHERE p.status = 'published'";

$params = [];

if (!empty($category)) {
    $query .= " AND p.category = ?";
    $params[] = $category;
}

if (!empty($search)) {
    $query .= " AND (p.title LIKE ? OR p.description LIKE ? OR p.technologies LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

$query .= " ORDER BY p.created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
?>

<div class="container py-5">
    <div class="row">
        <div class="col-12">
            <h1 class="section-title">مشاريع الأعضاء</h1>
            <p class="text-center text-muted mb-5">استكشف الإبداعات والمشاريع المتميزة لأعضاء النادي</p>
        </div>
    </div>

    <!-- فلترة المشاريع -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <label for="category" class="form-label">التصنيف</label>
                            <select name="category" id="category" class="form-select">
                                <option value="">جميع التصنيفات</option>
                                <?php foreach($categories as $key => $value): ?>
                                    <option value="<?php echo $key; ?>" <?php echo $category == $key ? 'selected' : ''; ?>>
                                        <?php echo $value; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="search" class="form-label">البحث</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   placeholder="ابحث في المشاريع..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">بحث</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- إحصائيات المشاريع -->
    <div class="row mb-4">
        <div class="col-md-3 col-6">
            <div class="card text-center bg-primary text-white">
                <div class="card-body py-3">
                    <h4 class="mb-0"><?php echo count($projects); ?></h4>
                    <small class="opacity-75">إجمالي المشاريع</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card text-center bg-success text-white">
                <div class="card-body py-3">
                    <h4 class="mb-0">
                        <?php
                        $featured_query = "SELECT COUNT(*) as count FROM projects WHERE status = 'published' AND featured = 1";
                        $featured_stmt = $db->prepare($featured_query);
                        $featured_stmt->execute();
                        echo $featured_stmt->fetch(PDO::FETCH_ASSOC)['count'];
                        ?>
                    </h4>
                    <small class="opacity-75">مشاريع متميزة</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card text-center bg-warning text-white">
                <div class="card-body py-3">
                    <h4 class="mb-0">
                        <?php
                        $likes_query = "SELECT SUM(likes) as total_likes FROM projects WHERE status = 'published'";
                        $likes_stmt = $db->prepare($likes_query);
                        $likes_stmt->execute();
                        echo $likes_stmt->fetch(PDO::FETCH_ASSOC)['total_likes'] ?? 0;
                        ?>
                    </h4>
                    <small class="opacity-75">إعجاب</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card text-center bg-info text-white">
                <div class="card-body py-3">
                    <h4 class="mb-0">
                        <?php
                        $views_query = "SELECT SUM(views) as total_views FROM projects WHERE status = 'published'";
                        $views_stmt = $db->prepare($views_query);
                        $views_stmt->execute();
                        echo $views_stmt->fetch(PDO::FETCH_ASSOC)['total_views'] ?? 0;
                        ?>
                    </h4>
                    <small class="opacity-75">مشاهدة</small>
                </div>
            </div>
        </div>
    </div>

    <!-- قائمة المشاريع -->
    <div class="row">
        <?php if (count($projects) > 0): ?>
            <?php foreach($projects as $project): ?>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="card h-100 project-card">
                        <!-- صورة المشروع -->
                        <div class="project-image-container">
                            <img src="assets/uploads/projects/<?php echo $project['image_url'] ?? 'default-project.jpg'; ?>" 
                                 class="card-img-top" 
                                 alt="<?php echo htmlspecialchars($project['title']); ?>"
                                 style="height: 200px; object-fit: cover;">
                            <?php if ($project['featured']): ?>
                                <span class="featured-badge">مميز</span>
                            <?php endif; ?>
                            <div class="project-overlay">
                                <div class="project-actions">
                                    <a href="project-details.php?id=<?php echo $project['id']; ?>" class="btn btn-primary btn-sm">
                                        <i class="fas fa-eye me-1"></i>عرض
                                    </a>
                                    <?php if (isLoggedIn()): ?>
                                        <button class="btn btn-outline-light btn-sm like-btn" data-project-id="<?php echo $project['id']; ?>">
                                            <i class="fas fa-heart me-1"></i>
                                            <span class="like-count"><?php echo $project['likes_count']; ?></span>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="card-body">
                            <!-- فئة المشروع -->
                            <div class="mb-2">
                                <span class="badge bg-secondary"><?php echo $categories[$project['category']] ?? $project['category']; ?></span>
                            </div>

                            <!-- عنوان المشروع -->
                            <h5 class="card-title"><?php echo htmlspecialchars($project['title']); ?></h5>

                            <!-- وصف المشروع -->
                            <p class="card-text text-muted small">
                                <?php echo truncateText($project['description'], 100); ?>
                            </p>

                            <!-- التقنيات المستخدمة -->
                            <?php if (!empty($project['technologies'])): ?>
                                <div class="mb-3">
                                    <small class="text-muted">التقنيات:</small>
                                    <div class="mt-1">
                                        <?php
                                        $techs = explode(',', $project['technologies']);
                                        foreach (array_slice($techs, 0, 3) as $tech):
                                        ?>
                                            <span class="badge bg-light text-dark border me-1 mb-1"><?php echo trim($tech); ?></span>
                                        <?php endforeach; ?>
                                        <?php if (count($techs) > 3): ?>
                                            <span class="badge bg-light text-dark border">+<?php echo count($techs) - 3; ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- روابط المشروع -->
                            <div class="project-links mb-3">
                                <?php if (!empty($project['github_url'])): ?>
                                    <a href="<?php echo $project['github_url']; ?>" target="_blank" class="text-dark me-3" title="GitHub">
                                        <i class="fab fa-github fa-lg"></i>
                                    </a>
                                <?php endif; ?>
                                <?php if (!empty($project['live_demo_url'])): ?>
                                    <a href="<?php echo $project['live_demo_url']; ?>" target="_blank" class="text-primary me-3" title="عرض مباشر">
                                        <i class="fas fa-external-link-alt fa-lg"></i>
                                    </a>
                                <?php endif; ?>
                                <?php if (!empty($project['video_url'])): ?>
                                    <a href="<?php echo $project['video_url']; ?>" target="_blank" class="text-danger" title="فيديو">
                                        <i class="fab fa-youtube fa-lg"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="card-footer bg-transparent">
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center">
                                    <img src="assets/uploads/profiles/<?php 
                                        $creator_query = "SELECT profile_image FROM users WHERE id = ?";
                                        $creator_stmt = $db->prepare($creator_query);
                                        $creator_stmt->execute([$project['created_by']]);
                                        $creator_image = $creator_stmt->fetch(PDO::FETCH_ASSOC);
                                        echo $creator_image['profile_image'] ?? 'default-avatar.png';
                                    ?>" 
                                         class="rounded-circle me-2" 
                                         style="width: 30px; height: 30px; object-fit: cover;" 
                                         alt="صورة <?php echo htmlspecialchars($project['creator_name']); ?>">
                                    <small class="text-muted"><?php echo htmlspecialchars($project['creator_name']); ?></small>
                                </div>
                                <div class="text-muted small">
                                    <i class="fas fa-calendar me-1"></i>
                                    <?php echo date('Y-m-d', strtotime($project['created_at'])); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="fas fa-project-diagram fa-4x text-muted mb-3"></i>
                        <h4 class="text-muted">لا توجد مشاريع</h4>
                        <p class="text-muted mb-4">
                            <?php echo (!empty($category) || !empty($search)) ? 
                                'لم يتم العثور على مشاريع تطابق معايير البحث.' : 
                                'لا توجد مشاريع منشورة حالياً.'; 
                            ?>
                        </p>
                        <?php if (isLoggedIn()): ?>
                            <a href="project-submit.php" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>أضف مشروعك الأول
                            </a>
                        <?php else: ?>
                            <a href="login.php" class="btn btn-primary">سجل الدخول لإضافة مشروع</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- زر إضافة مشروع جديد -->
    <?php if (isLoggedIn()): ?>
        <div class="row mt-4">
            <div class="col-12 text-center">
                <a href="project-submit.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-plus me-2"></i>إضافة مشروع جديد
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
.project-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    border: none;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.project-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 20px rgba(0,0,0,0.15);
}

.project-image-container {
    position: relative;
    overflow: hidden;
}

.project-image-container img {
    transition: transform 0.3s ease;
}

.project-card:hover .project-image-container img {
    transform: scale(1.05);
}

.project-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.7);
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.project-card:hover .project-overlay {
    opacity: 1;
}

.project-actions {
    display: flex;
    gap: 10px;
}

.featured-badge {
    position: absolute;
    top: 10px;
    left: 10px;
    background: linear-gradient(45deg, #ff6b6b, #ffa726);
    color: white;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: bold;
}

.project-links a {
    transition: transform 0.3s ease;
}

.project-links a:hover {
    transform: scale(1.2);
}

.like-btn {
    transition: all 0.3s ease;
}

.like-btn.liked {
    background-color: #dc3545;
    border-color: #dc3545;
}

.card-footer {
    border-top: 1px solid rgba(0,0,0,0.05);
}
</style>

<script>
// تفعيل زر الإعجاب
document.addEventListener('DOMContentLoaded', function() {
    const likeButtons = document.querySelectorAll('.like-btn');
    
    likeButtons.forEach(button => {
        button.addEventListener('click', function() {
            const projectId = this.dataset.projectId;
            const likeCount = this.querySelector('.like-count');
            
            // تبديل حالة الإعجاب
            this.classList.toggle('liked');
            
            // تحديث العدد
            let currentCount = parseInt(likeCount.textContent);
            if (this.classList.contains('liked')) {
                likeCount.textContent = currentCount + 1;
            } else {
                likeCount.textContent = currentCount - 1;
            }
            
            // إرسال طلب AJAX (يمكن تنفيذه لاحقاً)
            toggleLike(projectId);
        });
    });
});

function toggleLike(projectId) {
    // يمكن إضافة كود AJAX هنا لتحديث قاعدة البيانات
    console.log('Toggle like for project:', projectId);
}
</script>

<?php
require_once 'includes/footer.php';
?>