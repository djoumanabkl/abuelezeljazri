<?php
$pageTitle = "إدارة الشهادات";
require_once 'header.php';

// البحث والتصفية
$search = isset($_GET['search']) ? $_GET['search'] : '';
$course_id = isset($_GET['course_id']) ? $_GET['course_id'] : '';

// بناء الاستعلام
$query = "SELECT c.*, u.full_name as user_name, cr.title as course_title 
          FROM certificates c 
          JOIN users u ON c.user_id = u.id 
          JOIN courses cr ON c.course_id = cr.id 
          WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (u.full_name LIKE ? OR c.certificate_id LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
}

if (!empty($course_id)) {
    $query .= " AND c.course_id = ?";
    $params[] = $course_id;
}

$query .= " ORDER BY c.issue_date DESC";

// الترقيم
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

$count_query = str_replace('SELECT c.*, u.full_name as user_name, cr.title as course_title', 'SELECT COUNT(*) as total', $query);
$count_stmt = $db->prepare($count_query);
$count_stmt->execute($params);
$total_certificates = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_certificates / $limit);

$query .= " LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;

$stmt = $db->prepare($query);
$stmt->execute($params);
$certificates = $stmt->fetchAll(PDO::FETCH_ASSOC);

// جلب الدورات للفلترة
$courses_query = "SELECT id, title FROM courses WHERE status = 'published'";
$courses_stmt = $db->prepare($courses_query);
$courses_stmt->execute();
$courses = $courses_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h6 class="mb-0">
            <i class="fas fa-certificate me-2"></i>إدارة الشهادات
        </h6>
        <span class="badge bg-primary">إجمالي الشهادات: <?php echo $total_certificates; ?></span>
    </div>
    <div class="card-body">
        <!-- أدوات البحث والتصفية -->
        <div class="row mb-4">
            <div class="col-md-8">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <input type="text" class="form-control table-search" name="search" 
                               placeholder="بحث بالاسم أو رقم الشهادة..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-4">
                        <select name="course_id" class="form-select">
                            <option value="">جميع الدورات</option>
                            <?php foreach($courses as $course): ?>
                                <option value="<?php echo $course['id']; ?>" <?php echo $course_id == $course['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($course['title']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-outline-primary w-100">بحث</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- جدول الشهادات -->
        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>رقم الشهادة</th>
                        <th>المستلم</th>
                        <th>الدورة</th>
                        <th>تاريخ الإصدار</th>
                        <th>تاريخ الانتهاء</th>
                        <th>رمز التحقق</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($certificates) > 0): ?>
                        <?php foreach($certificates as $index => $certificate): ?>
                            <tr>
                                <td><?php echo $index + 1 + $offset; ?></td>
                                <td>
                                    <code><?php echo htmlspecialchars($certificate['certificate_id']); ?></code>
                                </td>
                                <td><?php echo htmlspecialchars($certificate['user_name']); ?></td>
                                <td><?php echo htmlspecialchars($certificate['course_title']); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($certificate['issue_date'])); ?></td>
                                <td>
                                    <?php if ($certificate['expiry_date']): ?>
                                        <?php echo date('Y-m-d', strtotime($certificate['expiry_date'])); ?>
                                        <?php if (strtotime($certificate['expiry_date']) < time()): ?>
                                            <span class="badge bg-danger">منتهية</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted">لا ينتهي</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <code class="small"><?php echo substr($certificate['verification_code'] ?? '', 0, 8) . '...'; ?></code>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <a href="../certificate.php?id=<?php echo $certificate['id']; ?>" target="_blank" class="btn btn-outline-primary">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="../certificate.php?id=<?php echo $certificate['id']; ?>&download=1" class="btn btn-outline-success">
                                            <i class="fas fa-download"></i>
                                        </a>
                                        <a href="?delete=<?php echo $certificate['id']; ?>" 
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
                                <i class="fas fa-certificate fa-2x text-muted mb-3"></i>
                                <p class="text-muted">لا توجد شهادات</p>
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