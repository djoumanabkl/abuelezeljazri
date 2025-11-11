<?php
$pageTitle = "إدارة الطلاب";
require_once 'header.php';

// البحث والتصفية
$search = isset($_GET['search']) ? $_GET['search'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';

// بناء الاستعلام
$query = "SELECT * FROM users WHERE role = 'student'";
$params = [];

if (!empty($search)) {
    $query .= " AND (full_name LIKE ? OR email LIKE ? OR phone LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

if (!empty($status)) {
    $query .= " AND status = ?";
    $params[] = $status;
}

$query .= " ORDER BY created_at DESC";

// الترقيم
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

$count_query = str_replace('SELECT *', 'SELECT COUNT(*) as total', $query);
$count_stmt = $db->prepare($count_query);
$count_stmt->execute($params);
$total_students = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_students / $limit);

$query .= " LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;

$stmt = $db->prepare($query);
$stmt->execute($params);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h6 class="mb-0">
            <i class="fas fa-user-graduate me-2"></i>إدارة الطلاب
        </h6>
        <div>
            <span class="badge bg-primary">إجمالي الطلاب: <?php echo $total_students; ?></span>
        </div>
    </div>
    <div class="card-body">
        <!-- أدوات البحث -->
        <div class="row mb-4">
            <div class="col-md-6">
                <form method="GET" class="row g-3">
                    <div class="col-md-8">
                        <input type="text" class="form-control table-search" name="search" 
                               placeholder="بحث بالاسم، البريد أو الهاتف..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-4">
                        <select name="status" class="form-select">
                            <option value="">جميع الحالات</option>
                            <option value="active" <?php echo $status == 'active' ? 'selected' : ''; ?>>نشط</option>
                            <option value="pending" <?php echo $status == 'pending' ? 'selected' : ''; ?>>في الانتظار</option>
                            <option value="suspended" <?php echo $status == 'suspended' ? 'selected' : ''; ?>>موقوف</option>
                        </select>
                    </div>
                </form>
            </div>
        </div>

        <!-- جدول الطلاب -->
        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>الطالب</th>
                        <th>البريد الإلكتروني</th>
                        <th>الهاتف</th>
                        <th>المستوى التعليمي</th>
                        <th>الحالة</th>
                        <th>الدورات المسجلة</th>
                        <th>تاريخ التسجيل</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($students) > 0): ?>
                        <?php foreach($students as $index => $student): ?>
                            <?php
                            // جلب عدد الدورات المسجلة
                            $courses_query = "SELECT COUNT(*) as count FROM course_registrations WHERE user_id = ?";
                            $courses_stmt = $db->prepare($courses_query);
                            $courses_stmt->execute([$student['id']]);
                            $courses_count = $courses_stmt->fetch(PDO::FETCH_ASSOC)['count'];
                            ?>
                            <tr>
                                <td><?php echo $index + 1 + $offset; ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img src="../assets/uploads/profiles/<?php echo $student['profile_image'] ?? 'default-avatar.png'; ?>" 
                                             class="rounded-circle me-2" 
                                             style="width: 40px; height: 40px; object-fit: cover;" 
                                             alt="صورة <?php echo htmlspecialchars($student['full_name']); ?>">
                                        <div>
                                            <div class="fw-bold"><?php echo htmlspecialchars($student['full_name']); ?></div>
                                            <small class="text-muted">العمر: <?php echo $student['age'] ?: 'غير محدد'; ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($student['email']); ?></td>
                                <td><?php echo $student['phone'] ?: 'غير محدد'; ?></td>
                                <td>
                                    <?php
                                    $education_levels = [
                                        'middle_school' => 'الإعدادية',
                                        'high_school' => 'الثانوية',
                                        'bachelor' => 'البكالوريوس',
                                        'master' => 'الماجستير',
                                        'phd' => 'الدكتوراه'
                                    ];
                                    echo $education_levels[$student['education_level']] ?? 'غير محدد';
                                    ?>
                                </td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $student['status'] == 'active' ? 'success' : 
                                             ($student['status'] == 'pending' ? 'warning' : 'danger'); 
                                    ?>">
                                        <?php echo $student['status']; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-info"><?php echo $courses_count; ?> دورة</span>
                                </td>
                                <td><?php echo date('Y-m-d', strtotime($student['created_at'])); ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <a href="user-edit.php?id=<?php echo $student['id']; ?>" class="btn btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="?toggle_status=<?php echo $student['id']; ?>&current_status=<?php echo $student['status']; ?>" 
                                           class="btn btn-<?php echo $student['status'] == 'active' ? 'warning' : 'success'; ?>">
                                            <i class="fas fa-<?php echo $student['status'] == 'active' ? 'pause' : 'play'; ?>"></i>
                                        </a>
                                        <a href="../profile.php?id=<?php echo $student['id']; ?>" target="_blank" class="btn btn-outline-info">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center py-4">
                                <i class="fas fa-user-graduate fa-2x text-muted mb-3"></i>
                                <p class="text-muted">لا توجد طلاب مسجلين</p>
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