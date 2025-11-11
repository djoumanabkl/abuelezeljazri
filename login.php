<?php
$pageTitle = "تسجيل الدخول";
require_once 'includes/config.php';

// إذا كان المستخدم مسجل الدخول بالفعل، إعادة توجيهه قبل أي إخراج
if (isset($_SESSION['user_id'])) {
    if (!headers_sent()) {
        header("Location: index.php");
        exit();
    } else {
        echo "<script>window.location.href='index.php';</script>";
        exit();
    }
}

require_once 'includes/header.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';

$database = new Database();
$db = $database->getConnection();

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    
    // البحث عن المستخدم
    $query = "SELECT * FROM users WHERE email = ? AND status = 'active'";
    $stmt = $db->prepare($query);
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        // التحقق من كلمة المرور
        if (password_verify($password, $user['password'])) {
            // تسجيل الدخول ناجح
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            
            // تحديث وقت آخر دخول
            $update_query = "UPDATE users SET last_login = NOW() WHERE id = ?";
            $update_stmt = $db->prepare($update_query);
            $update_stmt->execute([$user['id']]);
            
            // تسجيل النشاط
            $activity_query = "INSERT INTO user_activities (user_id, activity_type, description, ip_address, user_agent) 
                              VALUES (?, 'login', 'تم تسجيل الدخول بنجاح', ?, ?)";
            $activity_stmt = $db->prepare($activity_query);
            $activity_stmt->execute([
                $user['id'],
                $_SERVER['REMOTE_ADDR'],
                $_SERVER['HTTP_USER_AGENT']
            ]);
            
            // إعادة التوجيه حسب الصلاحية
            if ($user['role'] === 'admin') {
                redirect('admin/dashboard.php');
            } else {
                redirect('index.php');
            }
        } else {
            $error = "كلمة المرور غير صحيحة";
        }
    } else {
        $error = "البريد الإلكتروني غير مسجل أو الحساب غير مفعل";
    }
}
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-4">
            <div class="card">
                <div class="card-body">
                    <h3 class="card-title text-center mb-4">تسجيل الدخول</h3>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <?php echo $error; ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- بيانات اختبار للمستخدمين الموجودين في قاعدة البيانات -->
                    <div class="alert alert-info">
                        <h6 class="alert-heading">بيانات اختبار:</h6>
                        <small>
                            <strong>مدير:</strong> admin@abualazz-dz.com / 123456<br>
                            <strong>مدرب:</strong> instructor@abualazz-dz.com / 123456<br>
                            <strong>طالب:</strong> student@abualazz-dz.com / 123456
                        </small>
                    </div>
                    
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="email" class="form-label">البريد الإلكتروني</label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?php echo $_POST['email'] ?? ''; ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">كلمة المرور</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="remember" name="remember">
                            <label class="form-check-label" for="remember">تذكرني</label>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100 btn-lg">تسجيل الدخول</button>
                    </form>
                    
                    <div class="text-center mt-3">
                        <a href="forgot-password.php">نسيت كلمة المرور؟</a>
                    </div>
                    
                    <hr class="my-4">
                    
                    <div class="text-center">
                        <p class="mb-0">ليس لديك حساب؟ <a href="register.php">إنشاء حساب جديد</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>