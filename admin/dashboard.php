<?php
$pageTitle = "لوحة التحكم";
require_once 'header.php';

// جلب إحصائيات إضافية
$recent_users_query = "SELECT * FROM users ORDER BY created_at DESC LIMIT 5";
$recent_users_stmt = $db->prepare($recent_users_query);
$recent_users_stmt->execute();
$recent_users = $recent_users_stmt->fetchAll(PDO::FETCH_ASSOC);

$recent_news_query = "SELECT n.*, u.full_name as author_name 
                     FROM news n 
                     JOIN users u ON n.author_id = u.id 
                     ORDER BY n.created_at DESC LIMIT 5";
$recent_news_stmt = $db->prepare($recent_news_query);
$recent_news_stmt->execute();
$recent_news = $recent_news_stmt->fetchAll(PDO::FETCH_ASSOC);

$upcoming_events_query = "SELECT * FROM events 
                         WHERE event_date >= CURDATE() 
                         ORDER BY event_date ASC LIMIT 5";
$upcoming_events_stmt = $db->prepare($upcoming_events_query);
$upcoming_events_stmt->execute();
$upcoming_events = $upcoming_events_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="row">
    <!-- الإحصائيات السريعة -->
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stat-card border-start border-primary border-4">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col">
                        <div class="text-xs fw-bold text-primary text-uppercase mb-1">المستخدمين</div>
                        <div class="h5 mb-0 fw-bold text-gray-800"><?php echo $quick_stats['users']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-users fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stat-card border-start border-success border-4">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col">
                        <div class="text-xs fw-bold text-success text-uppercase mb-1">الدورات</div>
                        <div class="h5 mb-0 fw-bold text-gray-800"><?php echo $quick_stats['courses']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-book fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stat-card border-start border-warning border-4">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col">
                        <div class="text-xs fw-bold text-warning text-uppercase mb-1">الأخبار</div>
                        <div class="h5 mb-0 fw-bold text-gray-800"><?php echo $quick_stats['news']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-newspaper fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card stat-card border-start border-info border-4">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col">
                        <div class="text-xs fw-bold text-info text-uppercase mb-1">الفعاليات</div>
                        <div class="h5 mb-0 fw-bold text-gray-800"><?php echo $quick_stats['events']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-calendar-alt fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- المستخدمين الجدد -->
    <div class="col-lg-6 mb-4">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="fas fa-users me-2"></i>أحدث المستخدمين
                </h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th>الاسم</th>
                                <th>البريد الإلكتروني</th>
                                <th>الدور</th>
                                <th>التاريخ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($recent_users as $user): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $user['role'] == 'admin' ? 'danger' : 
                                             ($user['role'] == 'instructor' ? 'warning' : 'success'); 
                                    ?>">
                                        <?php echo $user['role']; ?>
                                    </span>
                                </td>
                                <td><?php echo date('Y-m-d', strtotime($user['created_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <a href="users.php" class="btn btn-primary btn-sm">عرض الكل</a>
            </div>
        </div>
    </div>

    <!-- الأخبار الحديثة -->
    <div class="col-lg-6 mb-4">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h6 class="m-0 font-weight-bold text-success">
                    <i class="fas fa-newspaper me-2"></i>أحدث الأخبار
                </h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th>العنوان</th>
                                <th>الكاتب</th>
                                <th>الحالة</th>
                                <th>التاريخ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($recent_news as $news): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($news['title']); ?></td>
                                <td><?php echo htmlspecialchars($news['author_name']); ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $news['status'] == 'published' ? 'success' : 'secondary'; ?>">
                                        <?php echo $news['status']; ?>
                                    </span>
                                </td>
                                <td><?php echo date('Y-m-d', strtotime($news['created_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <a href="news.php" class="btn btn-success btn-sm">عرض الكل</a>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- الفعاليات القادمة -->
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h6 class="m-0 font-weight-bold text-warning">
                    <i class="fas fa-calendar-alt me-2"></i>الفعاليات القادمة
                </h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th>العنوان</th>
                                <th>التاريخ</th>
                                <th>المكان</th>
                                <th>المسجلين</th>
                                <th>الحالة</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($upcoming_events as $event): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($event['title']); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($event['event_date'])); ?></td>
                                <td><?php echo htmlspecialchars($event['location']); ?></td>
                                <td><?php echo $event['confirmed_registrations'] ?? 0; ?></td>
                                <td>
                                    <span class="badge bg-<?php 
                                        $event_date = strtotime($event['event_date']);
                                        $today = strtotime(date('Y-m-d'));
                                        $days_diff = ($event_date - $today) / (60 * 60 * 24);
                                        
                                        if ($days_diff < 0) echo 'secondary';
                                        elseif ($days_diff <= 7) echo 'danger';
                                        elseif ($days_diff <= 30) echo 'warning';
                                        else echo 'success';
                                    ?>">
                                        <?php 
                                        if ($days_diff < 0) echo 'منتهية';
                                        elseif ($days_diff <= 7) echo 'قريباً';
                                        elseif ($days_diff <= 30) echo 'قادمة';
                                        else echo 'مستقبلية';
                                        ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <a href="events.php" class="btn btn-warning btn-sm">عرض الكل</a>
            </div>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>