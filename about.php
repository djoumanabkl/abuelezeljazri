<?php
$pageTitle = "عن النادي";
require_once 'includes/config.php';
require_once 'includes/header.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';

$database = new Database();
$db = $database->getConnection();
?>

<div class="container py-5">
    <div class="row">
        <div class="col-12">
            <h1 class="section-title">عن نادي أبو العز</h1>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-body">
                    <h3 class="card-title text-primary">رسالتنا</h3>
                    <p class="card-text">
                        نادي أبو العز هو مبادرة مجتمعية تهدف إلى نشر المعرفة التقنية وتطوير مهارات الشباب في مجال الإلكترونيات والبرمجة والذكاء الاصطناعي. نسعى لبناء جيل مبدع قادر على مواكبة التطور التكنولوجي.
                    </p>
                </div>
            </div>
        </div>
        
        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-body">
                    <h3 class="card-title text-primary">رؤيتنا</h3>
                    <p class="card-text">
                        أن نكون النادي الرائد في مجال التدريب التقني على مستوى المنطقة، وأن نساهم في إعداد كوادر تقنية متميزة قادرة على الإبداع والابتكار في المجالات التكنولوجية الحديثة.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h3 class="card-title text-primary mb-4">أهدافنا</h3>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-graduation-cap text-primary me-3 fa-2x"></i>
                                <div>
                                    <h5>التدريب المتخصص</h5>
                                    <p class="mb-0">تقديم دورات تدريبية متخصصة في المجالات التقنية</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-lightbulb text-warning me-3 fa-2x"></i>
                                <div>
                                    <h5>تشجيع الابتكار</h5>
                                    <p class="mb-0">دعم المشاريع الابتكارية وتطوير الأفكار الإبداعية</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-users text-success me-3 fa-2x"></i>
                                <div>
                                    <h5>بناء المجتمع</h5>
                                    <p class="mb-0">خلق مجتمع تقني تفاعلي يتبادل المعرفة والخبرات</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-5">
        <div class="col-12">
            <h2 class="section-title">المجالات التي نغطيها</h2>
        </div>
    </div>

    <div class="row">
        <div class="col-md-3 col-6 mb-4">
            <div class="text-center">
                <i class="fas fa-code fa-3x text-primary mb-3"></i>
                <h5>برمجة الويب</h5>
                <p class="text-muted">تطوير تطبيقات الويب باستخدام أحدث التقنيات</p>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-4">
            <div class="text-center">
                <i class="fas fa-microchip fa-3x text-success mb-3"></i>
                <h5>الإلكترونيات</h5>
                <p class="text-muted">تصميم الدوائر الإلكترونية والأنظمة المدمجة</p>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-4">
            <div class="text-center">
                <i class="fas fa-robot fa-3x text-warning mb-3"></i>
                <h5>الذكاء الاصطناعي</h5>
                <p class="text-muted">تعلم الآلة ومعالجة البيانات والروبوتات</p>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-4">
            <div class="text-center">
                <i class="fas fa-wifi fa-3x text-info mb-3"></i>
                <h5>إنترنت الأشياء</h5>
                <p class="text-muted">ربط الأجهزة الإلكترونية بالإنترنت</p>
            </div>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>