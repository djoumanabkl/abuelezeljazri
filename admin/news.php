<?php
$pageTitle = "إدارة الأخبار";
require_once 'header.php';

// معالجة الحذف
if (isset($_GET['delete'])) {
    $news_id = (int)$_GET['delete'];
    
    $delete_query = "DELETE FROM news WHERE id = ?";
    $delete_stmt = $db->prepare($delete_query);
    
    if ($delete_stmt->execute([$news_id])) {
        $_SESSION['success'] = "تم حذف الخبر بنجاح";
    } else {
        $_SESSION['error'] = "حدث خطأ أثناء حذف الخبر";
    }
    
    header('Location: news.php');
    exit();
}

// البحث والتصفية
$search = isset($_GET['search']) ? $_GET['search'] : '';
$category = isset($_GET['category']) ? $_GET['category'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';

// بناء الاستعلام
$query = "SELECT n.*, u.full_name as author_name 
          FROM news n 
          JOIN users u ON n.author_id = u.id 
          WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (n.title LIKE ? OR n.content LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
}

if (!empty($category)) {
    $query .= " AND n.category = ?";
    $params[] = $category;
}

if (!empty($status)) {
    $query .= " AND n.status = ?";
    $params[] = $status;
}

$query .= " ORDER BY n.created_at DESC";

// الترقيم
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

$count_query = str_replace('SELECT n.*, u.full_name as author_name', 'SELECT COUNT(*) as total', $query);
$count_stmt = $db->prepare($count_query);
$count_stmt->execute($params);
$total_news = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_news / $limit);

$query .= " LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;

$stmt = $db->prepare($query);
$stmt->execute($params);
$news = $stmt->fetchAll(PDO::FETCH_ASSOC);

// فئات الأخبار
$news_categories = [
    'general' => 'عام',
    'courses' => 'الدورات',
    'events' => 'الفعاليات',
    'projects' => 'المشاريع',
    'announcements' => 'إعلانات',
    'achievements' => 'الإنجازات'
];
?>

<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h6 class="mb-0">
            <i class="fas fa-newspaper me-2"></i>إدارة الأخبار
        </h6>
        <a href="news-edit.php" class="btn btn-primary btn-sm">
            <i class="fas fa-plus me-1"></i>إضافة خبر
        </a>
    </div>
    <div class="card-body">
        <!-- أدوات البحث والتصفية -->
        <div class="row mb-4">
            <div class="col-md-8">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <input type="text" class="form-control table-search" name="search" 
                               placeholder="بحث بالعنوان أو المحتوى..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-3">
                        <select name="category" class="form-select">
                            <option value="">جميع التصنيفات</option>
                            <?php foreach($news_categories as $key => $value): ?>
                                <option value="<?php echo $key; ?>" <?php echo $category == $key ? 'selected' : ''; ?>>
                                    <?php echo $value; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select name="status" class="form-select">
                            <option value="">جميع الحالات</option>
                            <option value="published" <?php echo $status == 'published' ? 'selected' : ''; ?>>منشور</option>
                            <option value="draft" <?php echo $status == 'draft' ? 'selected' : ''; ?>>مسودة</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-outline-primary w-100">بحث</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- جدول الأخبار -->
        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>الخبر</th>
                        <th>الكاتب</th>
                        <th>التصنيف</th>
                        <th>المشاهدات</th>
                        <th>الحالة</th>
                        <th>تاريخ النشر</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($news) > 0): ?>
                        <?php foreach($news as $index => $item): ?>
                            <tr>
                                <td><?php echo $index + 1 + $offset; ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <?php if ($item['image_url']): ?>
                                            <img src="../assets/uploads/news/<?php echo $item['image_url']; ?>" 
                                                 class="rounded me-2" 
                                                 style="width: 60px; height: 60px; object-fit: cover;" 
                                                 alt="صورة <?php echo htmlspecialchars($item['title']); ?>">
                                        <?php else: ?>
                                            <div class="bg-light rounded me-2 d-flex align-items-center justify-content-center" 
                                                 style="width: 60px; height: 60px;">
                                                <i class="fas fa-newspaper text-muted"></i>
                                            </div>
                                        <?php endif; ?>
                                        <div>
                                            <div class="fw-bold"><?php echo htmlspecialchars($item['title']); ?></div>
                                            <small class="text-muted">
                                                <?php echo $item['is_urgent'] ? '<span class="badge bg-danger me-1">عاجل</span>' : ''; ?>
                                                <?php echo $item['is_featured'] ? '<span class="badge bg-warning">مميز</span>' : ''; ?>
                                                <?php echo truncateText($item['content'], 60); ?>
                                            </small>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($item['author_name']); ?></td>
                                <td>
                                    <span class="badge bg-secondary"><?php echo $news_categories[$item['category']] ?? $item['category']; ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-info"><?php echo $item['views'] ?? 0; ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo $item['status'] == 'published' ? 'success' : 'warning'; ?>">
                                        <?php echo $item['status']; ?>
                                    </span>
                                </td>
                                <td><?php echo date('Y-m-d', strtotime($item['created_at'])); ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <a href="news-edit.php?id=<?php echo $item['id']; ?>" class="btn btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="../news-details.php?id=<?php echo $item['id']; ?>" target="_blank" class="btn btn-outline-info">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="?delete=<?php echo $item['id']; ?>" 
                                           class="btn btn-outline-danger btn-delete">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-4">
                                <i class="fas fa-newspaper fa-2x text-muted mb-3"></i>
                                <p class="text-muted">لا توجد أخبار</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- الترقيم -->
        <?php if ($total_pages > 1): ?>
            <nav aria-label="ترقيم الصفحات" class="mt-4">
                <ul class="pagination justify-content-center">
                    <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?php 
                                $query_params = $_GET;
                                $query_params['page'] = $page - 1;
                                echo http_build_query($query_params); 
                            ?>">السابق</a>
                        </li>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?<?php 
                                $query_params = $_GET;
                                $query_params['page'] = $i;
                                echo http_build_query($query_params); 
                            ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>

                    <?php if ($page < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?php 
                                $query_params = $_GET;
                                $query_params['page'] = $page + 1;
                                echo http_build_query($query_params); 
                            ?>">التالي</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'footer.php'; ?>