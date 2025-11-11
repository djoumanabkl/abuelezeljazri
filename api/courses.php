<?php
require_once 'config.php';

// التحقق من الحد الأقصى للطلبات
checkRateLimit();

// تحديد طريقة الطلب
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        getCourses();
        break;
    case 'POST':
        // verifyToken(); // تفعيل إذا كان مطلوباً
        createCourse();
        break;
    default:
        jsonResponse(['error' => 'الطريقة غير مدعومة'], 405);
}

// الحصول على الدورات
function getCourses() {
    global $db;
    
    // معاملات البحث والتصفية
    $category = isset($_GET['category']) ? $_GET['category'] : '';
    $level = isset($_GET['level']) ? $_GET['level'] : '';
    $instructor_id = isset($_GET['instructor_id']) ? (int)$_GET['instructor_id'] : '';
    $featured = isset($_GET['featured']) ? (bool)$_GET['featured'] : '';
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $offset = ($page - 1) * $limit;
    
    // بناء الاستعلام
    $query = "SELECT c.*, u.full_name as instructor_name 
              FROM courses c 
              JOIN users u ON c.instructor_id = u.id 
              WHERE c.status = 'published'";
    
    $params = [];
    
    if (!empty($category)) {
        $query .= " AND c.category = ?";
        $params[] = $category;
    }
    
    if (!empty($level)) {
        $query .= " AND c.level = ?";
        $params[] = $level;
    }
    
    if (!empty($instructor_id)) {
        $query .= " AND c.instructor_id = ?";
        $params[] = $instructor_id;
    }
    
    if ($featured) {
        $query .= " AND c.featured = 1";
    }
    
    // الحصول على العدد الإجمالي
    $count_query = str_replace('SELECT c.*, u.full_name as instructor_name', 'SELECT COUNT(*) as total', $query);
    $count_stmt = $db->prepare($count_query);
    $count_stmt->execute($params);
    $total = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // إضافة الترقيم
    $query .= " ORDER BY c.created_at DESC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    
    // تنفيذ الاستعلام
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // تنسيق الاستجابة
    $response = [
        'success' => true,
        'data' => [
            'courses' => $courses,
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

// إنشاء دورة جديدة (للمدربين أو المديرين)
function createCourse() {
    global $db;
    
    // الحصول على البيانات من body الطلب
    $input = json_decode(file_get_contents('php://input'), true);
    
    // التحقق من البيانات المطلوبة
    $required_fields = ['title', 'description', 'category', 'level', 'duration', 'price', 'instructor_id'];
    foreach ($required_fields as $field) {
        if (!isset($input[$field]) || empty($input[$field])) {
            jsonResponse(['error' => 'حقل ' . $field . ' مطلوب'], 400);
        }
    }
    
    // إدخال البيانات في قاعدة البيانات
    $query = "INSERT INTO courses (title, description, short_description, category, level, 
              duration, price, instructor_id, max_students, start_date, end_date, 
              remote_option, requirements, learning_outcomes, status, featured) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $db->prepare($query);
    
    $success = $stmt->execute([
        $input['title'],
        $input['description'],
        $input['short_description'] ?? '',
        $input['category'],
        $input['level'],
        $input['duration'],
        $input['price'],
        $input['instructor_id'],
        $input['max_students'] ?? 20,
        $input['start_date'] ?? null,
        $input['end_date'] ?? null,
        $input['remote_option'] ?? 1,
        $input['requirements'] ?? '',
        $input['learning_outcomes'] ?? '',
        $input['status'] ?? 'draft',
        $input['featured'] ?? 0
    ]);
    
    if ($success) {
        $course_id = $db->lastInsertId();
        
        // جلب البيانات المدخلة
        $query = "SELECT c.*, u.full_name as instructor_name 
                  FROM courses c 
                  JOIN users u ON c.instructor_id = u.id 
                  WHERE c.id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$course_id]);
        $course = $stmt->fetch(PDO::FETCH_ASSOC);
        
        jsonResponse([
            'success' => true,
            'message' => 'تم إنشاء الدورة بنجاح',
            'data' => $course
        ], 201);
    } else {
        jsonResponse(['error' => 'فشل في إنشاء الدورة'], 500);
    }
}
?>