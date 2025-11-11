<?php
$pageTitle = "اتصل بنا";
require_once 'includes/config.php';
require_once 'includes/header.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';

$database = new Database();
$db = $database->getConnection();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitizeInput($_POST['name']);
    $email = sanitizeInput($_POST['email']);
    $subject = sanitizeInput($_POST['subject']);
    $message = sanitizeInput($_POST['message']);
    
    $query = "INSERT INTO contact_messages (name, email, subject, message, ip_address, user_agent) 
              VALUES (?, ?, ?, ?, ?, ?)";
    
    $stmt = $db->prepare($query);
    $result = $stmt->execute([
        $name, 
        $email, 
        $subject, 
        $message,
        $_SERVER['REMOTE_ADDR'],
        $_SERVER['HTTP_USER_AGENT']
    ]);
    
    if ($result) {
        $success = "تم إرسال رسالتك بنجاح! سنقوم بالرد عليك في أقرب وقت ممكن.";
    } else {
        $error = "حدث خطأ أثناء إرسال الرسالة. يرجى المحاولة مرة أخرى.";
    }
}
?>

<div class="container py-5">
    <div class="row">
        <div class="col-12">
            <h1 class="section-title">اتصل بنا</h1>
            <p class="text-center text-muted mb-5">نحن هنا للإجابة على استفساراتكم وأسئلتكم</p>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8 mb-4">
            <div class="card">
                <div class="card-body">
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="name" class="form-label">الاسم الكامل</label>
                                <input type="text" class="form-control" id="name" name="name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">البريد الإلكتروني</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="subject" class="form-label">الموضوع</label>
                            <input type="text" class="form-control" id="subject" name="subject" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="message" class="form-label">الرسالة</label>
                            <textarea class="form-control" id="message" name="message" rows="6" required></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-primary btn-lg">إرسال الرسالة</button>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">معلومات الاتصال</h5>
                    
                    <div class="mb-4">
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-map-marker-alt text-primary me-3"></i>
                            <div>
                                <strong>العنوان</strong>
                                <p class="mb-0">سكيكدة، الجزائر</p>
                            </div>
                        </div>
                        
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-phone text-primary me-3"></i>
                            <div>
                                <strong>الهاتف</strong>
                                <p class="mb-0">+213 123 456 789</p>
                            </div>
                        </div>
                        
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-envelope text-primary me-3"></i>
                            <div>
                                <strong>البريد الإلكتروني</strong>
                                <p class="mb-0">info@abualazz-dz.com</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <h6>ساعات العمل</h6>
                        <p class="mb-1">الأحد - الخميس: 8:00 ص - 4:00 م</p>
                        <p class="mb-0">الجمعة - السبت: مغلق</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>