<?php
$pageTitle = "إدارة المستخدمين";
require_once 'header.php';

// معالجة الحذف
if (isset($_GET['delete'])) {
    $user_id = (int)$_GET['delete'];
    
    // منع حذف المدير الرئيسي
    if ($user_id != 1) {
        $delete_query = "DELETE FROM users WHERE id = ?";
        $delete_stmt = $db->prepare($delete_query);
        
        if ($delete_stmt->execute([$user_id])) {
            $_SESSION['success'] = "تم حذف المستخدم بنجاح";
        } else {
            $_SESSION['error'] = "حدث خطأ أثناء حذف المستخدم";
        }
    } else {
        $_SESSION['error'] = "لا يمكن حذف المدير الرئيسي";
    }
    
    header('Location: users.php');
    exit();
}

// معالجة تغيير الحالة
if (isset($_GET['toggle_status'])) {
    $user_id = (int)$_GET['toggle_status'];
    $current_status = $_GET['current_status'];
    
    $new_status = $current_status == 'active' ? 'suspended' : 'active';
    
    $update_query = "UPDATE users SET status = ? WHERE id = ?";
    $update_stmt = $db->prepare($update_query);
    
    if ($update_stmt->execute([$new_status, $user_id])) {
        $_SESSION['success'] = "تم تغيير حالة المستخدم بنجاح";
    } else {
        $_SESSION['error'] = "حدث خطأ أثناء تغيير الحالة";
    }
    
    header('Location: users.php');
    exit();
}

// البحث والتصفية
$search = isset($_GET['search']) ? $_GET['search'] : '';
$role = isset($_GET['role']) ? $_GET['role'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';

// بناء الاستعلام
$query = "SELECT * FROM users WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (full_name LIKE ? OR email LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
}

if (!empty($role)) {
    $query .= " AND role = ?";
    $params[] = $role;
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
$total_users = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_users / $limit);

$query .= " LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;

$stmt = $db->prepare($query);
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h6 class="mb-0">
            <i class="fas fa-users me-2"></i>إدارة المستخدمين
        </h6>
        <a href="user-edit.php" class="btn btn-primary btn-sm">
            <i class="fas fa-plus me-1"></i>إضافة مستخدم
        </a>
    </div>
    <div class="card-body">
        <!-- أدوات البحث والتصفية -->
        <div class="row mb-4">
            <div class="col-md-8">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <input type="text" class="form-control table-search" name="search" 
                               placeholder="بحث بالاسم أو البريد..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-3">
                        <select name="role" class="form-select">
                            <option value="">جميع الأدوار</option>
                            <option value="admin" <?php echo $role == 'admin' ? 'selected' : ''; ?>>مدير</option>
                            <option value="instructor" <?php echo $role == 'instructor' ? 'selected' : ''; ?>>مدرب</option>
                            <option value="student" <?php echo $role == 'student' ? 'selected' : ''; ?>>طالب</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select name="status" class="form-select">
                            <option value="">جميع الحالات</option>
                            <option value="active" <?php echo $status == 'active' ? 'selected' : ''; ?>>نشط</option>
                            <option value="pending" <?php echo $status == 'pending' ? 'selected' : ''; ?>>في الانتظار</option>
                            <option value="suspended" <?php echo $status == 'suspended' ? 'selected' : ''; ?>>موقوف</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-outline-primary w-100">بحث</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- جدول المستخدمين -->
        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>الاسم</th>
                        <th>البريد الإلكتروني</th>
                        <th>الهاتف</th>
                        <th>الدور</th>
                        <th>الحالة</th>
                        <th>تاريخ التسجيل</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($users) > 0): ?>
                        <?php foreach($users as $index => $user): ?>
                            <tr>
                                <td><?php echo $index + 1 + $offset; ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img src="../assets/uploads/profiles/<?php echo $user['profile_image'] ?? 'default-avatar.png'; ?>" 
                                             class="rounded-circle me-2" 
                                             style="width: 40px; height: 40px; object-fit: cover;" 
                                             alt="صورة <?php echo htmlspecialchars($user['full_name']); ?>">
                                        <?php echo htmlspecialchars($user['full_name']); ?>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><?php echo $user['phone'] ?: 'غير محدد'; ?></td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $user['role'] == 'admin' ? 'danger' : 
                                             ($user['role'] == 'instructor' ? 'warning' : 'success'); 
                                    ?>">
                                        <?php echo $user['role']; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $user['status'] == 'active' ? 'success' : 
                                             ($user['status'] == 'pending' ? 'warning' : 'danger'); 
                                    ?>">
                                        <?php echo $user['status']; ?>
                                    </span>
                                </td>
                                <td><?php echo date('Y-m-d', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <a href="user-edit.php?id=<?php echo $user['id']; ?>" class="btn btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="?toggle_status=<?php echo $user['id']; ?>&current_status=<?php echo $user['status']; ?>" 
                                           class="btn btn-<?php echo $user['status'] == 'active' ? 'warning' : 'success'; ?>">
                                            <i class="fas fa-<?php echo $user['status'] == 'active' ? 'pause' : 'play'; ?>"></i>
                                        </a>
                                        <?php if ($user['id'] != 1): ?>
                                            <a href="?delete=<?php echo $user['id']; ?>" 
                                               class="btn btn-outline-danger btn-delete">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-4">
                                <i class="fas fa-users fa-2x text-muted mb-3"></i>
                                <p class="text-muted">لا توجد مستخدمين</p>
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