<?php
require_once 'config.php';

// التحقق من الحد الأقصى للطلبات
checkRateLimit();

// تحديد طريقة الطلب
$method = $_SERVER['REQUEST_METHOD'];

if ($method !== 'GET') {
    jsonResponse(['error' => 'الطريقة غير مدعومة'], 405);
}

getStatistics();

// الحصول على الإحصائيات
function getStatistics() {
    global $db;
    
    $stats = [];
    
    // إحصائيات المستخدمين
    $users_query = "SELECT 
        COUNT(*) as total_users,
        COUNT(CASE WHEN status = 'active' THEN 1 END) as active_users,
        COUNT(CASE WHEN role = 'student' THEN 1 END) as students,
        COUNT(CASE WHEN role = 'instructor' THEN 1 END) as instructors,
        COUNT(CASE WHEN role = 'admin' THEN 1 END) as admins
        FROM users";
    
    $users_stmt = $db->prepare($users_query);
    $users_stmt->execute();
    $stats['users'] = $users_stmt->fetch(PDO::FETCH_ASSOC);
    
    // إحصائيات الدورات
    $courses_query = "SELECT 
        COUNT(*) as total_courses,
        COUNT(CASE WHEN status = 'published' THEN 1 END) as published_courses,
        COUNT(CASE WHEN featured = 1 THEN 1 END) as featured_courses,
        AVG(price) as avg_price,
        SUM(views) as total_views
        FROM courses";
    
    $courses_stmt = $db->prepare($courses_query);
    $courses_stmt->execute();
    $stats['courses'] = $courses_stmt->fetch(PDO::FETCH_ASSOC);
    
    // إحصائيات المشاريع
    $projects_query = "SELECT 
        COUNT(*) as total_projects,
        COUNT(CASE WHEN status = 'published' THEN 1 END) as published_projects,
        COUNT(CASE WHEN featured = 1 THEN 1 END) as featured_projects,
        SUM(views) as total_views,
        SUM(likes) as total_likes
        FROM projects";
    
    $projects_stmt = $db->prepare($projects_query);
    $projects_stmt->execute();
    $stats['projects'] = $projects_stmt->fetch(PDO::FETCH_ASSOC);
    
    // إحصائيات الفعاليات
    $events_query = "SELECT 
        COUNT(*) as total_events,
        COUNT(CASE WHEN status = 'published' THEN 1 END) as published_events,
        COUNT(CASE WHEN event_date >= CURDATE() THEN 1 END) as upcoming_events,
        COUNT(CASE WHEN event_date < CURDATE() THEN 1 END) as past_events,
        SUM(views) as total_views
        FROM events";
    
    $events_stmt = $db->prepare($events_query);
    $events_stmt->execute();
    $stats['events'] = $events_stmt->fetch(PDO::FETCH_ASSOC);
    
    // إحصائيات الأخبار
    $news_query = "SELECT 
        COUNT(*) as total_news,
        COUNT(CASE WHEN status = 'published' THEN 1 END) as published_news,
        COUNT(CASE WHEN is_urgent = 1 THEN 1 END) as urgent_news,
        COUNT(CASE WHEN is_featured = 1 THEN 1 END) as featured_news,
        SUM(views) as total_views,
        SUM(likes) as total_likes
        FROM news";
    
    $news_stmt = $db->prepare($news_query);
    $news_stmt->execute();
    $stats['news'] = $news_stmt->fetch(PDO::FETCH_ASSOC);
    
    // إحصائيات التسجيلات
    $registrations_query = "SELECT 
        (SELECT COUNT(*) FROM course_registrations) as course_registrations,
        (SELECT COUNT(*) FROM event_registrations) as event_registrations,
        (SELECT COUNT(*) FROM course_registrations WHERE status = 'completed') as completed_courses,
        (SELECT COUNT(*) FROM certificates) as total_certificates
        FROM DUAL";
    
    $registrations_stmt = $db->prepare($registrations_query);
    $registrations_stmt->execute();
    $stats['registrations'] = $registrations_stmt->fetch(PDO::FETCH_ASSOC);
    
    // إحصائيات النشاط الأخير
    $recent_activity_query = "SELECT 
        (SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) as new_users_week,
        (SELECT COUNT(*) FROM courses WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) as new_courses_week,
        (SELECT COUNT(*) FROM news WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) as new_news_week,
        (SELECT COUNT(*) FROM user_activities WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)) as activities_today
        FROM DUAL";
    
    $recent_activity_stmt = $db->prepare($recent_activity_query);
    $recent_activity_stmt->execute();
    $stats['recent_activity'] = $recent_activity_stmt->fetch(PDO::FETCH_ASSOC);
    
    jsonResponse([
        'success' => true,
        'data' => $stats,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
?>