<?php
$pageTitle = "إدارة الفعاليات";
require_once 'header.php';

// معالجة الحذف
if (isset($_GET['delete'])) {
    $event_id = (int)$_GET['delete'];
    
    $delete_query = "DELETE FROM events WHERE id = ?";
    $delete_stmt = $db->prepare($delete_query);
    
    if ($delete_stmt->execute([$event_id])) {
        $_SESSION['success'] = "تم حذف الفعالية بنجاح";
    } else {
        $_SESSION['error'] = "حدث خطأ أثناء حذف الفعالية";
    }
    
    header('Location: events.php');
    exit();
}

// البحث والتصفية
$search = isset($_GET['search']) ? $_GET['search'] : '';
$type = isset($_GET['type']) ? $_GET['type'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';

// بناء الاستعلام
$query = "SELECT e.*, 
                 (SELECT COUNT(*) FROM event_registrations WHERE event_id = e.id AND status = 'confirmed') as confirmed_registrations
          FROM events e 
          WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (e.title LIKE ? OR e.description LIKE ? OR e.location LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

if (!empty($type)) {
    $query .= " AND e.event_type = ?";
    $params[] = $type;
}

if (!empty($status)) {
    $query .= " AND e.status = ?";
    $params[] = $status;
}

$query .= " ORDER BY e.event_date ASC";

// الترقيم
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

$count_query = str_replace('SELECT e.*, (SELECT COUNT(*) FROM event_registrations WHERE event_id = e.id AND status = \'confirmed\') as confirmed_registrations', 'SELECT COUNT(*) as total', $query);
$count_stmt = $db->prepare($count_query);
$count_stmt->execute($params);
$total_events = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_events / $limit);

$query .= " LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;

$stmt = $db->prepare($query);
$stmt->execute($params);
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

// أنواع الفعاليات
$event_types = [
    'local' => 'محلي',
    'state' => 'ولائي',
    'national' => 'وطني',
    'international' => 'دولي'
];
?>

<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h6 class="mb-0">
            <i class="fas fa-calendar-alt me-2"></i>إدارة الفعاليات
        </h6>
        <a href="events-edit.php" class="btn btn-primary btn-sm">
            <i class="fas fa-plus me-1"></i>إضافة فعالية
        </a>
    </div>
    <div class="card-body">
        <!-- أدوات البحث والتصفية -->
        <div class="row mb-4">
            <div class="col-md-8">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <input type="text" class="form-control table-search" name="search" 
                               placeholder="بحث بالعنوان أو المكان..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-3">
                        <select name="type" class="form-select">
                            <option value="">جميع الأنواع</option>
                            <?php foreach($event_types as $key => $value): ?>
                                <option value="<?php echo $key; ?>" <?php echo $type == $key ? 'selected' : ''; ?>>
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
                            <option value="cancelled" <?php echo $status == 'cancelled' ? 'selected' : ''; ?>>ملغى</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-outline-primary w-100">بحث</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- جدول الفعاليات -->
        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>الفعالية</th>
                        <th>التاريخ</th>
                        <th>المكان</th>
                        <th>النوع</th>
                        <th>المسجلين</th>
                        <th>الحالة</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($events) > 0): ?>
                        <?php foreach($events as $index => $event): ?>
                            <tr>
                                <td><?php echo $index + 1 + $offset; ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <?php if ($event['image_url']): ?>
                                            <img src="../assets/uploads/events/<?php echo $event['image_url']; ?>" 
                                                 class="rounded me-2" 
                                                 style="width: 60px; height: 60px; object-fit: cover;" 
                                                 alt="صورة <?php echo htmlspecialchars($event['title']); ?>">
                                        <?php else: ?>
                                            <div class="bg-light rounded me-2 d-flex align-items-center justify-content-center" 
                                                 style="width: 60px; height: 60px;">
                                                <i class="fas fa-calendar-alt text-muted"></i>
                                            </div>
                                        <?php endif; ?>
                                        <div>
                                            <div class="fw-bold"><?php echo htmlspecialchars($event['title']); ?></div>
                                            <small class="text-muted">
                                                <?php echo $event['featured'] ? '<span class="badge bg-warning">مميز</span>' : ''; ?>
                                                <?php echo truncateText($event['description'], 60); ?>
                                            </small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div>
                                        <div><?php echo date('Y-m-d', strtotime($event['event_date'])); ?></div>
                                        <small class="text-muted">
                                            <?php echo $event['event_time'] ? date('h:i A', strtotime($event['event_time'])) : 'سيتم الإعلان'; ?>
                                        </small>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($event['location']); ?></td>
                                <td>
                                    <span class="badge bg-<?php 
                                        switch($event['event_type']) {
                                            case 'local': echo 'secondary'; break;
                                            case 'state': echo 'info'; break;
                                            case 'national': echo 'success'; break;
                                            case 'international': echo 'danger'; break;
                                            default: echo 'primary';
                                        }
                                    ?>">
                                        <?php echo $event_types[$event['event_type']] ?? $event['event_type']; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-info"><?php echo $event['confirmed_registrations']; ?> مسجل</span>
                                </td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $event['status'] == 'published' ? 'success' : 
                                             ($event['status'] == 'draft' ? 'warning' : 'danger'); 
                                    ?>">
                                        <?php echo $event['status']; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <a href="event-edit.php?id=<?php echo $event['id']; ?>" class="btn btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="../event-details.php?id=<?php echo $event['id']; ?>" target="_blank" class="btn btn-outline-info">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="?delete=<?php echo $event['id']; ?>" 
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
                                <i class="fas fa-calendar-alt fa-2x text-muted mb-3"></i>
                                <p class="text-muted">لا توجد فعاليات</p>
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