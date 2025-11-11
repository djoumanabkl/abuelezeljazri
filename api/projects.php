<?php
require_once 'config.php';

// التحقق من الحد الأقصى للطلبات
checkRateLimit();

// تحديد طريقة الطلب
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        getProjects();
        break;
    case 'POST':
        createProject();
        break;
    default:
        jsonResponse(['error' => 'الطريقة غير مدعومة'], 405);
}

// الحصول على المشاريع
function getProjects() {
    global $db;
    
    // معاملات البحث والتصفية
    $category = isset($_GET['category']) ? $_GET['category'] : '';
    $user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : '';
    $featured = isset($_GET['featured']) ? (bool)$_GET['featured'] : '';
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $offset = ($page - 1) * $limit;
    
    // بناء الاستعلام
    $query = "SELECT p.*, u.full_name as creator_name 
              FROM projects p 
              JOIN users u ON p.created_by = u.id 
              WHERE p.status = 'published'";
    
    $params = [];
    
    if (!empty($category)) {
        $query .= " AND p.category = ?";
        $params[] = $category;
    }
    
    if (!empty($user_id)) {
        $query .= " AND p.created_by = ?";
        $params[] = $user_id;
    }
    
    if ($featured) {
        $query .= " AND p.featured = 1";
    }
    
    // الحصول على العدد الإجمالي
    $count_query = str_replace('SELECT p.*, u.full_name as creator_name', 'SELECT COUNT(*) as total', $query);
    $count_stmt = $db->prepare($count_query);
    $count_stmt->execute($params);
    $total = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // إضافة الترقيم
    $query .= " ORDER BY p.created_at DESC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    
    // تنفيذ الاستعلام
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // تنسيق الاستجابة
    $response = [
        'success' => true,
        'data' => [
            'projects' => $projects,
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

// إنشاء مشروع جديد
function createProject() {
    global $db;
    
    // الحصول على البيانات من body الطلب
    $input = json_decode(file_get_contents('php://input'), true);
    
    // التحقق من البيانات المطلوبة
    $required_fields = ['title', 'description', 'category', 'created_by'];
    foreach ($required_fields as $field) {
        if (!isset($input[$field]) || empty($input[$field])) {
            jsonResponse(['error' => 'حقل ' . $field . ' مطلوب'], 400);
        }
    }
    
    // إدخال البيانات في قاعدة البيانات
    $query = "INSERT INTO projects (title, description, category, created_by, 
              image_url, video_url, github_url, live_demo_url, technologies, status, featured) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $db->prepare($query);
    
    $success = $stmt->execute([
        $input['title'],
        $input['description'],
        $input['category'],
        $input['created_by'],
        $input['image_url'] ?? '',
        $input['video_url'] ?? '',
        $input['github_url'] ?? '',
        $input['live_demo_url'] ?? '',
        $input['technologies'] ?? '',
        $input['status'] ?? 'draft',
        $input['featured'] ?? 0
    ]);
    
    if ($success) {
        $project_id = $db->lastInsertId();
        
        // جلب البيانات المدخلة
        $query = "SELECT p.*, u.full_name as creator_name 
                  FROM projects p 
                  JOIN users u ON p.created_by = u.id 
                  WHERE p.id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$project_id]);
        $project = $stmt->fetch(PDO::FETCH_ASSOC);
        
        jsonResponse([
            'success' => true,
            'message' => 'تم إنشاء المشروع بنجاح',
            'data' => $project
        ], 201);
    } else {
        jsonResponse(['error' => 'فشل في إنشاء المشروع'], 500);
    }
}
?>