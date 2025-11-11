<?php
$pageTitle = "إدارة المدربين";
require_once 'header.php';

// البحث والتصفية
$search = isset($_GET['search']) ? $_GET['search'] : '';

// بناء الاستعلام
$query = "SELECT * FROM users WHERE role = 'instructor'";
$params = [];

if (!empty($search)) {
    $query .= " AND (full_name LIKE ? OR email LIKE ? OR phone LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

$query .= " ORDER BY created_at DESC";

// الترقيم
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

$count_query = str_replace('SELECT *', 'SELECT COUNT(*) as total', $query);
$count_stmt = $db->prepare($count_query);
$count_stmt->execute($params);
$total_instructors = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_instructors / $limit);

$query .= " LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;

$stmt = $db->prepare($query);
$stmt->execute($params);
$instructors = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h6 class="mb-0">
            <i class="fas fa-chalkboard-teacher me-2"></i>إدارة المدربين
        </h6>
        <a href="user-edit.php?role=instructor" class="btn btn-primary btn-sm">
            <i class="fas fa-plus me-1"></i>إضافة مدرب
        </a>
    </div>
    <div class="card-body">
        <!-- أدوات البحث -->
        <div class="row mb-4">
            <div class="col-md-6">
                <form method="GET">
                    <div class="input-group">
                        <input type="text" class="form-control table-search" name="search" 
                               placeholder="بحث بالاسم، البريد أو الهاتف..." value="<?php echo htmlspecialchars($search); ?>">
                        <button class="btn btn-outline-primary" type="submit">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- جدول المدربين -->
        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>المدرب</th>
                        <th>البريد الإلكتروني</th>
                        <th>الهاتف</th>
                        <th>التخصص</th>
                        <th>الحالة</th>
                        <th>الدورات</th>
                        <th>تاريخ التسجيل</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($instructors) > 0): ?>
                        <?php foreach($instructors as $index => $instructor): ?>
                            <?php
                            // جلب عدد الدورات
                            $courses_query = "SELECT COUNT(*) as count FROM courses WHERE instructor_id = ?";
                            $courses_stmt = $db->prepare($courses_query);
                            $courses_stmt->execute([$instructor['id']]);
                            $courses_count = $courses_stmt->fetch(PDO::FETCH_ASSOC)['count'];
                            ?>
                            <tr>
                                <td><?php echo $index + 1 + $offset; ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img src="../assets/uploads/profiles/<?php echo $instructor['profile_image'] ?? 'default-avatar.png'; ?>" 
                                             class="rounded-circle me-2" 
                                             style="width: 40px; height: 40px; object-fit: cover;" 
                                             alt="صورة <?php echo htmlspecialchars($instructor['full_name']); ?>">
                                        <div>
                                            <div class="fw-bold"><?php echo htmlspecialchars($instructor['full_name']); ?></div>
                                            <small class="text-muted"><?php echo $instructor['education_level'] ?: ''; ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($instructor['email']); ?></td>
                                <td><?php echo $instructor['phone'] ?: 'غير محدد'; ?></td>
                                <td>
                                    <?php
                                    // جلب تخصصات المدرب من الدورات
                                    $specialties_query = "SELECT DISTINCT category FROM courses WHERE instructor_id = ? LIMIT 3";
                                    $specialties_stmt = $db->prepare($specialties_query);
                                    $specialties_stmt->execute([$instructor['id']]);
                                    $specialties = $specialties_stmt->fetchAll(PDO::FETCH_COLUMN);
                                    
                                    if (count($specialties) > 0) {
                                        foreach($specialties as $specialty) {
                                            echo '<span class="badge bg-secondary me-1">' . $specialty . '</span>';
                                        }
                                    } else {
                                        echo '<span class="text-muted">لا توجد تخصصات</span>';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $instructor['status'] == 'active' ? 'success' : 
                                             ($instructor['status'] == 'pending' ? 'warning' : 'danger'); 
                                    ?>">
                                        <?php echo $instructor['status']; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-primary"><?php echo $courses_count; ?> دورة</span>
                                </td>
                                <td><?php echo date('Y-m-d', strtotime($instructor['created_at'])); ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <a href="user-edit.php?id=<?php echo $instructor['id']; ?>" class="btn btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="?toggle_status=<?php echo $instructor['id']; ?>&current_status=<?php echo $instructor['status']; ?>" 
                                           class="btn btn-<?php echo $instructor['status'] == 'active' ? 'warning' : 'success'; ?>">
                                            <i class="fas fa-<?php echo $instructor['status'] == 'active' ? 'pause' : 'play'; ?>"></i>
                                        </a>
                                        <a href="../profile.php?id=<?php echo $instructor['id']; ?>" target="_blank" class="btn btn-outline-info">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center py-4">
                                <i class="fas fa-chalkboard-teacher fa-2x text-muted mb-3"></i>
                                <p class="text-muted">لا توجد مدربين مسجلين</p>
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