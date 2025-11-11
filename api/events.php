<?php
require_once 'config.php';

// التحقق من الحد الأقصى للطلبات
checkRateLimit();

// تحديد طريقة الطلب
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        getEvents();
        break;
    case 'POST':
        createEvent();
        break;
    default:
        jsonResponse(['error' => 'الطريقة غير مدعومة'], 405);
}

// الحصول على الفعاليات
function getEvents() {
    global $db;
    
    // معاملات البحث والتصفية
    $type = isset($_GET['type']) ? $_GET['type'] : '';
    $status_filter = isset($_GET['status']) ? $_GET['status'] : 'upcoming';
    $location = isset($_GET['location']) ? $_GET['location'] : '';
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $offset = ($page - 1) * $limit;
    
    // بناء الاستعلام
    $query = "SELECT e.*, 
                     (SELECT COUNT(*) FROM event_registrations WHERE event_id = e.id AND status = 'confirmed') as confirmed_registrations
              FROM events e 
              WHERE e.status = 'published'";
    
    $params = [];
    
    if (!empty($type)) {
        $query .= " AND e.event_type = ?";
        $params[] = $type;
    }
    
    if (!empty($location)) {
        $query .= " AND e.location LIKE ?";
        $params[] = "%$location%";
    }
    
    // تصفية حسب الحالة
    if ($status_filter === 'upcoming') {
        $query .= " AND e.event_date >= CURDATE()";
    } elseif ($status_filter === 'past') {
        $query .= " AND e.event_date < CURDATE()";
    }
    
    // الحصول على العدد الإجمالي
    $count_query = str_replace('SELECT e.*, (SELECT COUNT(*) FROM event_registrations WHERE event_id = e.id AND status = \'confirmed\') as confirmed_registrations', 'SELECT COUNT(*) as total', $query);
    $count_stmt = $db->prepare($count_query);
    $count_stmt->execute($params);
    $total = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // إضافة الترقيم والترتيب
    $query .= " ORDER BY e.event_date ASC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    
    // تنفيذ الاستعلام
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // تنسيق الاستجابة
    $response = [
        'success' => true,
        'data' => [
            'events' => $events,
            'pagination' => [
                'current_page' => $page,
                'total_pages' => ceil($total / $limit),
                'total_items' => $total,
                'items_per_page' => $limit
            ]
        ]
    ];
    
    jsonResponse($response);
}

// إنشاء فعالية جديدة
function createEvent() {
    global $db;
    
    // الحصول على البيانات من body الطلب
    $input = json_decode(file_get_contents('php://input'), true);
    
    // التحقق من البيانات المطلوبة
    $required_fields = ['title', 'description', 'event_type', 'event_date', 'location'];
    foreach ($required_fields as $field) {
        if (!isset($input[$field]) || empty($input[$field])) {
            jsonResponse(['error' => 'حقل ' . $field . ' مطلوب'], 400);
        }
    }
    
    // إدخال البيانات في قاعدة البيانات
    $query = "INSERT INTO events (title, description, event_type, event_date, event_time, 
              end_date, end_time, location, address, organizer, image_url, 
              max_attendees, registration_required, registration_deadline, status, featured) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $db->prepare($query);
    
    $success = $stmt->execute([
        $input['title'],
        $input['description'],
        $input['event_type'],
        $input['event_date'],
        $input['event_time'] ?? null,
        $input['end_date'] ?? null,
        $input['end_time'] ?? null,
        $input['location'],
        $input['address'] ?? '',
        $input['organizer'] ?? '',
        $input['image_url'] ?? '',
        $input['max_attendees'] ?? 0,
        $input['registration_required'] ?? 0,
        $input['registration_deadline'] ?? null,
        $input['status'] ?? 'draft',
        $input['featured'] ?? 0
    ]);
    
    if ($success) {
        $event_id = $db->lastInsertId();
        
        // جلب البيانات المدخلة
        $query = "SELECT e.*, 
                         (SELECT COUNT(*) FROM event_registrations WHERE event_id = e.id AND status = 'confirmed') as confirmed_registrations
                  FROM events e 
                  WHERE e.id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$event_id]);
        $event = $stmt->fetch(PDO::FETCH_ASSOC);
        
        jsonResponse([
            'success' => true,
            'message' => 'تم إنشاء الفعالية بنجاح',
            'data' => $event
        ], 201);
    } else {
        jsonResponse(['error' => 'فشل في إنشاء الفعالية'], 500);
    }
}
?>