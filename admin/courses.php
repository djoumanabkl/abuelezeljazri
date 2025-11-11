<?php
$pageTitle = "إدارة الدورات";
require_once 'header.php';

// معالجة الحذف
if (isset($_GET['delete'])) {
    $course_id = (int)$_GET['delete'];
    
    $delete_query = "DELETE FROM courses WHERE id = ?";
    $delete_stmt = $db->prepare($delete_query);
    
    if ($delete_stmt->execute([$course_id])) {
        $_SESSION['success'] = "تم حذف الدورة بنجاح";
    } else {
        $_SESSION['error'] = "حدث خطأ أثناء حذف الدورة";
    }
    
    header('Location: courses.php');
    exit();
}

// البحث والتصفية
$search = isset($_GET['search']) ? $_GET['search'] : '';
$category = isset($_GET['category']) ? $_GET['category'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';

// بناء الاستعلام
$query = "SELECT c.*, u.full_name as instructor_name 
          FROM courses c 
          JOIN users u ON c.instructor_id = u.id 
          WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (c.title LIKE ? OR c.description LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
}

if (!empty($category)) {
    $query .= " AND c.category = ?";
    $params[] = $category;
}

if (!empty($status)) {
    $query .= " AND c.status = ?";
    $params[] = $status;
}

$query .= " ORDER BY c.created_at DESC";

// الترقيم
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

$count_query = str_replace('SELECT c.*, u.full_name as instructor_name', 'SELECT COUNT(*) as total', $query);
$count_stmt = $db->prepare($count_query);
$count_stmt->execute($params);
$total_courses = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_courses / $limit);

$query .= " LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;

$stmt = $db->prepare($query);
$stmt->execute($params);
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// فئات الدورات
$course_categories = [
    'programming' => 'البرمجة',
    'electronics' => 'الإلكترونيات',
    'microcontrollers' => 'المتحكمات',
    'ai' => 'الذكاء الاصطناعي',
    'iot' => 'إنترنت الأشياء',
    'robotics' => 'الروبوتيك',
    'web_development' => 'تطوير الويب',
    'mobile_apps' => 'تطبيقات الموبايل',
    'data_science' => 'علم البيانات',
    'cyber_security' => 'الأمن السيبراني'
];
?>

<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h6 class="mb-0">
            <i class="fas fa-book me-2"></i>إدارة الدورات
        </h6>
        <a href="course-edit.php" class="btn btn-primary btn-sm">
            <i class="fas fa-plus me-1"></i>إضافة  دورة
        </a>
    </div>
    <div class="card-body">
        <!-- أدوات البحث والتصفية -->
        <div class="row mb-4">
            <div class="col-md-8">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <input type="text" class="form-control table-search" name="search" 
                               placeholder="بحث بالعنوان أو الوصف..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-3">
                        <select name="category" class="form-select">
                            <option value="">جميع التصنيفات</option>
                            <?php foreach($course_categories as $key => $value): ?>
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
                            <option value="archived" <?php echo $status == 'archived' ? 'selected' : ''; ?>>مؤرشف</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-outline-primary w-100">بحث</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- جدول الدورات -->
        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>الدورة</th>
                        <th>المدرب</th>
                        <th>التصنيف</th>
                        <th>المستوى</th>
                        <th>المدة</th>
                        <th>السعر</th>
                        <th>الحالة</th>
                        <th>تاريخ الإضافة</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($courses) > 0): ?>
                        <?php foreach($courses as $index => $course): ?>
                            <tr>
                                <td><?php echo $index + 1 + $offset; ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <?php if ($course['image']): ?>
                                            <img src="../assets/uploads/courses/<?php echo $course['image']; ?>" 
                                                 class="rounded me-2" 
                                                 style="width: 50px; height: 50px; object-fit: cover;" 
                                                 alt="صورة <?php echo htmlspecialchars($course['title']); ?>">
                                        <?php else: ?>
                                            <div class="bg-light rounded me-2 d-flex align-items-center justify-content-center" 
                                                 style="width: 50px; height: 50px;">
                                                <i class="fas fa-book text-muted"></i>
                                            </div>
                                        <?php endif; ?>
                                        <div>
                                            <div class="fw-bold"><?php echo htmlspecialchars($course['title']); ?></div>
                                            <small class="text-muted">
                                                <?php echo $course['featured'] ? '<i class="fas fa-star text-warning"></i> ' : ''; ?>
                                                <?php echo truncateText($course['description'], 50); ?>
                                            </small>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($course['instructor_name']); ?></td>
                                <td>
                                    <span class="badge bg-secondary"><?php echo $course_categories[$course['category']] ?? $course['category']; ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $course['level'] == 'beginner' ? 'success' : 
                                             ($course['level'] == 'intermediate' ? 'warning' : 'danger'); 
                                    ?>">
                                        <?php echo $course['level']; ?>
                                    </span>
                                </td>
                                <td><?php echo $course['duration']; ?> أشهر</td>
                                <td>
                                    <span class="fw-bold text-primary"><?php echo number_format($course['price'], 2); ?> د.ج</span>
                                </td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $course['status'] == 'published' ? 'success' : 
                                             ($course['status'] == 'draft' ? 'warning' : 'secondary'); 
                                    ?>">
                                        <?php echo $course['status']; ?>
                                    </span>
                                </td>
                                <td><?php echo date('Y-m-d', strtotime($course['created_at'])); ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <a href="course-edit.php?id=<?php echo $course['id']; ?>" class="btn btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="../course-details.php?id=<?php echo $course['id']; ?>" target="_blank" class="btn btn-outline-info">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="?delete=<?php echo $course['id']; ?>" 
                                           class="btn btn-outline-danger btn-delete">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" class="text-center py-4">
                                <i class="fas fa-book fa-2x text-muted mb-3"></i>
                                <p class="text-muted">لا توجد دورات</p>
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