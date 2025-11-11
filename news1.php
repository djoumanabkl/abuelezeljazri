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

// بناء الاستعلام
$query = "SELECT n.*, u.full_name as author_name 
          FROM news n 
          JOIN users u ON n.author_id = u.id 
          WHERE n.status = 'published'";

$params = [];

if (!empty($category)) {
    $query .= " AND n.category = ?";
    $params[] = $category;
}

if (!empty($search)) {
    $query .= " AND (n.title LIKE ? OR n.content LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
}

$query .= " ORDER BY n.created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$news = $stmt->fetchAll(PDO::FETCH_ASSOC);

// فئات الأخبار
$categories = [
    'general' => 'عام',
    'courses' => 'الدورات',
    'events' => 'الفعاليات',
    'projects' => 'المشاريع',
    'announcements' => 'إعلانات',
    'achievements' => 'الإنجازات'
];
?>

<div class="container py-5">
    <div class="row">
        <div class="col-12">
            <h1 class="section-title">أخبار النادي</h1>
            <p class="text-center text-muted mb-5">تابع آخر المستجدات والإعلانات من نادي أبو العز</p>
        </div>
    </div>

    <!-- فلترة الأخبار -->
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
                            <label for="search" class="form-label">البحث في الأخبار</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   placeholder="ابحث في العناوين والمحتوى..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">بحث</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- إحصائيات -->
    <div class="row mb-4">
        <div class="col-md-3 col-6">
            <div class="card text-center bg-primary text-white">
                <div class="card-body py-3">
                    <h4 class="mb-0"><?php echo count($news); ?></h4>
                    <small class="opacity-75">إجمالي الأخبار</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card text-center bg-success text-white">
                <div class="card-body py-3">
                    <h4 class="mb-0">
                        <?php
                        $urgent_query = "SELECT COUNT(*) as count FROM news WHERE status = 'published' AND is_urgent = 1";
                        $urgent_stmt = $db->prepare($urgent_query);
                        $urgent_stmt->execute();
                        echo $urgent_stmt->fetch(PDO::FETCH_ASSOC)['count'];
                        ?>
                    </h4>
                    <small class="opacity-75">عاجل</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card text-center bg-warning text-white">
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
            <div class="card text-center bg-info text-white">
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
                    <div class="card h-100 news-card">
                        <?php if ($item['image_url']): ?>
                            <img src="assets/uploads/news/<?php echo $item['image_url']; ?>" 
                                 class="card-img-top" 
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
                                <?php if ($item['is_urgent']): ?>
                                    <span class="badge bg-danger">عاجل</span>
                                <?php endif; ?>
                                <?php if ($item['is_featured']): ?>
                                    <span class="badge bg-warning">مميز</span>
                                <?php endif; ?>
                            </div>
                            
                            <h5 class="card-title"><?php echo htmlspecialchars($item['title']); ?></h5>
                            
                            <p class="card-text text-muted">
                                <?php 
                                $content = $item['excerpt'] ?: $item['content'];
                                echo truncateText($content, 100);
                                ?>
                            </p>
                            
                            <div class="news-meta">
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted">
                                        <i class="fas fa-user me-1"></i>
                                        <?php echo htmlspecialchars($item['author_name']); ?>
                                    </small>
                                    <small class="text-muted">
                                        <i class="fas fa-calendar me-1"></i>
                                        <?php echo date('Y-m-d', strtotime($item['created_at'])); ?>
                                    </small>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mt-2">
                                    <div>
                                        <small class="text-muted me-3">
                                            <i class="fas fa-eye me-1"></i>
                                            <?php echo $item['views'] ?? 0; ?>
                                        </small>
                                    </div>
                                    <a href="news-details.php?id=<?php echo $item['id']; ?>" class="btn btn-primary btn-sm">
                                        اقرأ المزيد
                                    </a>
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
                        <i class="fas fa-newspaper fa-4x text-muted mb-3"></i>
                        <h4 class="text-muted">لا توجد أخبار</h4>
                        <p class="text-muted mb-4">
                            <?php echo (!empty($category) || !empty($search)) ? 
                                'لم يتم العثور على أخبار تطابق معايير البحث.' : 
                                'لا توجد أخبار منشورة حالياً.'; 
                            ?>
                        </p>
                        <?php if (isAdmin()): ?>
                            <a href="admin/news.php" class="btn btn-primary">إضافة خبر جديد</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.news-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    border: none;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.news-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 20px rgba(0,0,0,0.15);
}

.news-meta {
    border-top: 1px solid #e9ecef;
    padding-top: 1rem;
    margin-top: 1rem;
}
</style>

<?php
require_once 'includes/footer.php';
?>