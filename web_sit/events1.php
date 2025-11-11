<!-- في قسم بطاقة الفعالية داخل events.php -->
<div class="card-body">
    <div class="row">
        <div class="col-md-3 text-center">
            <div class="event-date-card bg-primary text-white rounded p-3">
                <div class="event-day h4 mb-0">
                    <?php echo date('d', strtotime($event['event_date'])); ?>
                </div>
                <div class="event-month small">
                    <?php
                    $months = [
                        'January' => 'يناير', 'February' => 'فبراير', 'March' => 'مارس',
                        'April' => 'أبريل', 'May' => 'مايو', 'June' => 'يونيو',
                        'July' => 'يوليو', 'August' => 'أغسطس', 'September' => 'سبتمبر',
                        'October' => 'أكتوبر', 'November' => 'نوفمبر', 'December' => 'ديسمبر'
                    ];
                    $english_month = date('F', strtotime($event['event_date']));
                    echo $months[$english_month] ?? $english_month;
                    ?>
                </div>
                <div class="event-year small">
                    <?php echo date('Y', strtotime($event['event_date'])); ?>
                </div>
            </div>
            
            <!-- حالة الفعالية -->
            <div class="mt-2">
                <?php
                $event_date = strtotime($event['event_date']);
                $today = strtotime(date('Y-m-d'));
                $days_diff = ($event_date - $today) / (60 * 60 * 24);
                
                if ($days_diff < 0) {
                    echo '<span class="badge bg-secondary">منتهية</span>';
                } elseif ($days_diff <= 7) {
                    echo '<span class="badge bg-danger">قريباً</span>';
                } elseif ($days_diff <= 30) {
                    echo '<span class="badge bg-warning">قادمة</span>';
                } else {
                    echo '<span class="badge bg-success">مستقبلية</span>';
                }
                ?>
            </div>
        </div>
        <div class="col-md-9">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <h5 class="card-title mb-1"><?php echo htmlspecialchars($event['title']); ?></h5>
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
            </div>
            
            <p class="card-text text-muted small mb-3">
                <?php echo truncateText($event['description'], 120); ?>
            </p>
            
            <div class="event-details">
                <div class="row">
                    <div class="col-6">
                        <small class="text-muted">
                            <i class="fas fa-clock me-1"></i>
                            <?php echo $event['event_time'] ? date('h:i A', strtotime($event['event_time'])) : 'سيتم الإعلان'; ?>
                        </small>
                    </div>
                    <div class="col-6">
                        <small class="text-muted">
                            <i class="fas fa-map-marker-alt me-1"></i>
                            <?php echo htmlspecialchars($event['location']); ?>
                        </small>
                    </div>
                </div>
                
                <!-- معلومات إضافية -->
                <div class="row mt-2">
                    <div class="col-6">
                        <small class="text-muted">
                            <i class="fas fa-users me-1"></i>
                            <?php 
                            $registrations_query = "SELECT COUNT(*) as count FROM event_registrations WHERE event_id = ? AND status = 'confirmed'";
                            $registrations_stmt = $db->prepare($registrations_query);
                            $registrations_stmt->execute([$event['id']]);
                            $registered_count = $registrations_stmt->fetch(PDO::FETCH_ASSOC)['count'];
                            echo $registered_count . ' مسجل';
                            ?>
                        </small>
                    </div>
                    <div class="col-6">
                        <small class="text-muted">
                            <i class="fas fa-eye me-1"></i>
                            <?php echo $event['views'] ?? 0; ?> مشاهدة
                        </small>
                    </div>
                </div>
            </div>
            
            <div class="d-flex justify-content-between align-items-center mt-3">
                <div>
                    <?php if ($event['registration_required']): ?>
                        <span class="badge bg-success">
                            <i class="fas fa-users me-1"></i>
                            تسجيل مطلوب
                        </span>
                    <?php endif; ?>
                    
                    <?php if ($event['featured']): ?>
                        <span class="badge bg-warning ms-1">
                            <i class="fas fa-star me-1"></i>
                            مميزة
                        </span>
                    <?php endif; ?>
                </div>
                <div>
                    <!-- زر التفاصيل -->
                    <a href="event-details.php?id=<?php echo $event['id']; ?>" class="btn btn-primary btn-sm">
                        <i class="fas fa-info-circle me-1"></i>التفاصيل
                    </a>
                    
                    <!-- زر التسجيل (يظهر فقط للفعاليات القادمة التي تتطلب تسجيل) -->
                    <?php 
                    $can_register = $event['registration_required'] && 
                                    $event_date >= $today &&
                                    (!$event['registration_deadline'] || strtotime($event['registration_deadline']) >= time()) &&
                                    (!$event['max_attendees'] || $registered_count < $event['max_attendees']);
                    
                    if ($can_register): 
                    ?>
                        <a href="event-register.php?id=<?php echo $event['id']; ?>" class="btn btn-success btn-sm">
                            <i class="fas fa-user-plus me-1"></i>تسجيل
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>