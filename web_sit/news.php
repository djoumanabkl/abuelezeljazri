<?php
$pageTitle = "الأخبار";
require_once 'includes/config.php';
require_once 'includes/header.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';

$database = new Database();
$db = $database->getConnection();

// معالجة البحث والتصفية
$category = isset($_GET['category']) ? $_GET['category'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 9;
$offset = ($page - 1) * $limit;

// بناء الاستعلام
$query = "SELECT n.*, u.full_name as author_name, 
                 (SELECT COUNT(*) FROM news_likes WHERE news_id = n.id) as likes_count,
                 (SELECT COUNT(*) FROM news_comments WHERE news_id = n.id AND status = 'approved') as comments_count
          FROM news n 
          JOIN users u ON n.author_id = u.id 
          WHERE n.status = 'published'";

$count_query = "SELECT COUNT(*) as total FROM news n WHERE n.status = 'published'";

$params = [];
$count_params = [];

if (!empty($category)) {
    $query .= " AND n.category = ?";
    $count_query .= " AND n.category = ?";
    $params[] = $category;
    $count_params[] = $category;
}

if (!empty($search)) {
    $query .= " AND (n.title LIKE ? OR n.content LIKE ? OR n.tags LIKE ?)";
    $count_query .= " AND (n.title LIKE ? OR n.content LIKE ? OR n.tags LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $count_params[] = $search_term;
    $count_params[] = $search_term;
    $count_params[] = $search_term;
}

$query .= " ORDER BY n.is_urgent DESC, n.created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;

// جلب الأخبار
$stmt = $db->prepare($query);
$stmt->execute($params);
$news = $stmt->fetchAll(PDO::FETCH_ASSOC);

// جلب العدد الإجمالي
$count_stmt = $db->prepare($count_query);
$count_stmt->execute($count_params);
$total_news = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_news / $limit);

// فئات الأخبار
$categories = [
    'general' => 'عام',
    'courses' => 'الدورات',
    'events' => 'الفعاليات',
    'projects' => 'المشاريع',
    'announcements' => 'إعلانات',
    'achievements' => 'الإنجازات'
];

// جلب الأخبار العاجلة
$urgent_query = "SELECT n.*, u.full_name as author_name 
                 FROM news n 
                 JOIN users u ON n.author_id = u.id 
                 WHERE n.status = 'published' AND n.is_urgent = 1 
                 ORDER BY n.created_at DESC 
                 LIMIT 3";
$urgent_stmt = $db->prepare($urgent_query);
$urgent_stmt->execute();
$urgent_news = $urgent_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container py-5">
    <div class="row">
        <div class="col-12">
            <h1 class="section-title">أخبار النادي</h1>
            <p class="text-center text-muted mb-5">تابع آخر المستجدات والإعلانات من نادي أبو العز</p>
        </div>
    </div>

    <!-- الأخبار العاجلة -->
    <?php if (count($urgent_news) > 0): ?>
    <div class="row mb-5">
        <div class="col-12">
            <div class="alert alert-danger border-0 shadow-sm">
                <div class="d-flex align-items-center">
                    <i class="fas fa-exclamation-triangle fa-2x me-3"></i>
                    <div>
                        <h5 class="mb-1">أخبار عاجلة</h5>
                        <div class="urgent-news-scroll">
                            <?php foreach($urgent_news as $urgent): ?>
                                <a href="news-details.php?id=<?php echo $urgent['id']; ?>" class="text-white text-decoration-none me-4">
                                    <i class="fas fa-bullhorn me-1"></i>
                                    <?php echo htmlspecialchars($urgent['title']); ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- فلترة الأخبار -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow-sm border-0">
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
                            <label for="search" class="form-label">البحث في الأخبار</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   placeholder="ابحث في العناوين والمحتوى والكلمات الدلالية..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search me-1"></i>بحث
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- إحصائيات -->
    <div class="row mb-4">
        <div class="col-md-3 col-6">
            <div class="card text-center bg-primary text-white border-0 shadow-sm">
                <div class="card-body py-3">
                    <h4 class="mb-0"><?php echo $total_news; ?></h4>
                    <small class="opacity-75">إجمالي الأخبار</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card text-center bg-success text-white border-0 shadow-sm">
                <div class="card-body py-3">
                    <h4 class="mb-0">
                        <?php
                        $urgent_count_query = "SELECT COUNT(*) as count FROM news WHERE status = 'published' AND is_urgent = 1";
                        $urgent_count_stmt = $db->prepare($urgent_count_query);
                        $urgent_count_stmt->execute();
                        echo $urgent_count_stmt->fetch(PDO::FETCH_ASSOC)['count'];
                        ?>
                    </h4>
                    <small class="opacity-75">عاجل</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card text-center bg-warning text-white border-0 shadow-sm">
                <div class="card-body py-3">
                    <h4 class="mb-0">
                        <?php
                        $featured_query = "SELECT COUNT(*) as count FROM news WHERE status = 'published' AND is_featured = 1";
                        $featured_stmt = $db->prepare($featured_query);
                        $featured_stmt->execute();
                        echo $featured_stmt->fetch(PDO::FETCH_ASSOC)['count'];
                        ?>
                    </h4>
                    <small class="opacity-75">مميز</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card text-center bg-info text-white border-0 shadow-sm">
                <div class="card-body py-3">
                    <h4 class="mb-0">
                        <?php
                        $views_query = "SELECT SUM(views) as total_views FROM news WHERE status = 'published'";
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

    <!-- قائمة الأخبار -->
    <div class="row">
        <?php if (count($news) > 0): ?>
            <?php foreach($news as $item): ?>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="card h-100 news-card border-0 shadow-sm">
                        <?php if ($item['image_url']): ?>
                            <img src="assets/uploads/news/<?php echo $item['image_url']; ?>" 
                                 class="card-img-top lazy" 
                                 alt="<?php echo htmlspecialchars($item['title']); ?>"
                                 style="height: 200px; object-fit: cover;">
                        <?php else: ?>
                            <div class="card-img-top bg-light d-flex align-items-center justify-content-center" 
                                 style="height: 200px;">
                                <i class="fas fa-newspaper fa-3x text-muted"></i>
                            </div>
                        <?php endif; ?>
                        
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="badge bg-secondary"><?php echo $categories[$item['category']] ?? $item['category']; ?></span>
                                <div>
                                    <?php if ($item['is_urgent']): ?>
                                        <span class="badge bg-danger me-1">عاجل</span>
                                    <?php endif; ?>
                                    <?php if ($item['is_featured']): ?>
                                        <span class="badge bg-warning">مميز</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <h5 class="card-title"><?php echo htmlspecialchars($item['title']); ?></h5>
                            
                            <p class="card-text text-muted">
                                <?php 
                                $content = $item['excerpt'] ?: $item['content'];
                                echo truncateText($content, 100);
                                ?>
                            </p>
                            
                            <div class="news-meta">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <small class="text-muted">
                                        <i class="fas fa-user me-1"></i>
                                        <?php echo htmlspecialchars($item['author_name']); ?>
                                    </small>
                                    <small class="text-muted">
                                        <i class="fas fa-calendar me-1"></i>
                                        <?php echo formatDate($item['created_at']); ?>
                                    </small>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <small class="text-muted me-3">
                                            <i class="fas fa-eye me-1"></i>
                                            <?php echo $item['views'] ?? 0; ?>
                                        </small>
                                        <small class="text-muted me-3">
                                            <i class="fas fa-heart me-1"></i>
                                            <?php echo $item['likes_count']; ?>
                                        </small>
                                        <small class="text-muted">
                                            <i class="fas fa-comments me-1"></i>
                                            <?php echo $item['comments_count']; ?>
                                        </small>
                                    </div>
                                    <a href="news-details.php?id=<?php echo $item['id']; ?>" class="btn btn-primary btn-sm">
                                        <i class="fas fa-eye me-1"></i>قراءة
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center py-5">
                        <i class="fas fa-newspaper fa-4x text-muted mb-3"></i>
                        <h4 class="text-muted">لا توجد أخبار</h4>
                        <p class="text-muted mb-4">
                            <?php echo (!empty($category) || !empty($search)) ? 
                                'لم يتم العثور على أخبار تطابق معايير البحث.' : 
                                'لا توجد أخبار منشورة حالياً.'; 
                            ?>
                        </p>
                        <?php if (isAdmin()): ?>
                            <a href="admin/news.php" class="btn btn-primary">
                                <i class="fas fa-plus me-1"></i>إضافة خبر جديد
                            </a>
                        <?php endif; ?>
                        <a href="news.php" class="btn btn-outline-primary">عرض جميع الأخبار</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- الترقيم -->
    <?php if ($total_pages > 1): ?>
    <div class="row mt-4">
        <div class="col-12">
            <nav aria-label="ترقيم الصفحات">
                <ul class="pagination justify-content-center">
                    <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                السابق
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                    <?php endfor; ?>

                    <?php if ($page < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                التالي
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
.urgent-news-scroll {
    overflow: hidden;
    position: relative;
}

.urgent-news-scroll a {
    display: inline-block;
    padding: 0 10px;
    animation: scrollText 20s linear infinite;
    white-space: nowrap;
}

@keyframes scrollText {
    0% { transform: translateX(100%); }
    100% { transform: translateX(-100%); }
}

.news-card {
    transition: all 0.3s ease;
}

.news-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.15);
}

.news-meta {
    border-top: 1px solid #e9ecef;
    padding-top: 1rem;
    margin-top: 1rem;
}

.pagination .page-item.active .page-link {
    background-color: var(--secondary-color);
    border-color: var(--secondary-color);
}
</style>

<?php
require_once 'includes/footer.php';
?>