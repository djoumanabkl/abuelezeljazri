<?php
$pageTitle = "إنشاء حساب";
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

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = sanitizeInput($_POST['full_name']);
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $phone = sanitizeInput($_POST['phone']);
    $address = sanitizeInput($_POST['address']);
    $age = sanitizeInput($_POST['age']);
    $gender = sanitizeInput($_POST['gender']);
    $education_level = sanitizeInput($_POST['education_level']);
    
    // التحقق من كلمات المرور
    if (strlen($password) < 6) {
        $error = "كلمة المرور يجب أن تكون 6 أحرف على الأقل";
    } elseif ($password !== $confirm_password) {
        $error = "كلمات المرور غير متطابقة";
    } else {
        // التحقق من وجود البريد الإلكتروني
        $check_query = "SELECT id FROM users WHERE email = ?";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->execute([$email]);
        
        if ($check_stmt->fetch()) {
            $error = "البريد الإلكتروني مسجل مسبقاً";
        } else {
            // إنشاء الحساب - استخدام نفس التشفير الموجود في قاعدة البيانات
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $query = "INSERT INTO users (full_name, email, password, phone, address, age, gender, education_level, status, email_verified) 
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', 1)";
            
            $stmt = $db->prepare($query);
            $result = $stmt->execute([
                $full_name, 
                $email, 
                $hashed_password, 
                $phone, 
                $address,
                $age,
                $gender,
                $education_level
            ]);
            
            if ($result) {
                $user_id = $db->lastInsertId();
                
                // تسجيل النشاط
                $activity_query = "INSERT INTO user_activities (user_id, activity_type, description, ip_address, user_agent) 
                                  VALUES (?, 'profile_update', 'تم إنشاء الحساب جديد', ?, ?)";
                $activity_stmt = $db->prepare($activity_query);
                $activity_stmt->execute([
                    $user_id,
                    $_SERVER['REMOTE_ADDR'],
                    $_SERVER['HTTP_USER_AGENT']
                ]);
                
                // تسجيل الدخول تلقائياً بعد التسجيل
                $_SESSION['user_id'] = $user_id;
                $_SESSION['full_name'] = $full_name;
                $_SESSION['email'] = $email;
                $_SESSION['role'] = 'student';
                
                $success = "تم إنشاء حسابك بنجاح! يتم توجيهك إلى الصفحة الرئيسية...";
                
                // استخدام JavaScript لإعادة التوجيه بدلاً من header
                echo '<script>setTimeout(function() { window.location.href = "index.php"; }, 3000);</script>';
                
            } else {
                $error = "حدث خطأ أثناء إنشاء الحساب. يرجى المحاولة مرة أخرى.";
            }
        }
    }
}
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card">
                <div class="card-body">
                    <h3 class="card-title text-center mb-4">إنشاء حساب جديد</h3>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle me-2"></i>
                            <?php echo $success; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <?php echo $error; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="full_name" class="form-label">الاسم الكامل <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="full_name" name="full_name" 
                                       value="<?php echo $_POST['full_name'] ?? ''; ?>" required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">البريد الإلكتروني <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo $_POST['email'] ?? ''; ?>" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label">كلمة المرور <span class="text-danger">*</span></label>
                                <input type="password" class="form-control" id="password" name="password" required minlength="6">
                                <div class="form-text">كلمة المرور يجب أن تكون 6 أحرف على الأقل</div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="confirm_password" class="form-label">تأكيد كلمة المرور <span class="text-danger">*</span></label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="6">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">رقم الهاتف</label>
                                <input type="text" class="form-control" id="phone" name="phone" 
                                       value="<?php echo $_POST['phone'] ?? ''; ?>">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="age" class="form-label">العمر</label>
                                <input type="number" class="form-control" id="age" name="age" min="10" max="100"
                                       value="<?php echo $_POST['age'] ?? ''; ?>">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="gender" class="form-label">الجنس</label>
                                <select class="form-select" id="gender" name="gender">
                                    <option value="male" <?php echo ($_POST['gender'] ?? '') == 'male' ? 'selected' : ''; ?>>ذكر</option>
                                    <option value="female" <?php echo ($_POST['gender'] ?? '') == 'female' ? 'selected' : ''; ?>>أنثى</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="education_level" class="form-label">المستوى التعليمي</label>
                                <select class="form-select" id="education_level" name="education_level">
                                    <option value="">اختر المستوى التعليمي</option>
                                    <option value="middle_school" <?php echo ($_POST['education_level'] ?? '') == 'middle_school' ? 'selected' : ''; ?>>الإعدادية</option>
                                    <option value="high_school" <?php echo ($_POST['education_level'] ?? '') == 'high_school' ? 'selected' : ''; ?>>الثانوية</option>
                                    <option value="bachelor" <?php echo ($_POST['education_level'] ?? '') == 'bachelor' ? 'selected' : ''; ?>>البكالوريوس</option>
                                    <option value="master" <?php echo ($_POST['education_level'] ?? '') == 'master' ? 'selected' : ''; ?>>الماجستير</option>
                                    <option value="phd" <?php echo ($_POST['education_level'] ?? '') == 'phd' ? 'selected' : ''; ?>>الدكتوراه</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="address" class="form-label">العنوان</label>
                            <textarea class="form-control" id="address" name="address" rows="3"><?php echo $_POST['address'] ?? ''; ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="terms" name="terms" required>
                                <label class="form-check-label" for="terms">
                                    أوافق على <a href="#" class="text-decoration-none">شروط الاستخدام</a> و <a href="#" class="text-decoration-none">سياسة الخصوصية</a>
                                </label>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100 btn-lg">إنشاء الحساب</button>
                    </form>
                    
                    <div class="text-center mt-3">
                        <p class="mb-0">لديك حساب بالفعل؟ <a href="login.php">تسجيل الدخول</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>