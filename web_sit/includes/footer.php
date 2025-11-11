    <!-- الفوتر -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 col-md-6 mb-4">
                    <h5>نادي أبو العز الجزري</h5>
                    <p>نحو مجتمع رقمي مبدع ومبتكر. نعمل على تطوير مهارات الشباب في مجال الإعلام الآلي والإلكترونيك.</p>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
                
                <div class="col-lg-2 col-md-6 mb-4">
                    <h5>روابط سريعة</h5>
                    <ul class="list-unstyled">
                        <li><a href="index.php" class="text-light">الرئيسية</a></li>
                        <li><a href="news.php" class="text-light">الأخبار</a></li>
                        <li><a href="events.php" class="text-light">الفعاليات</a></li>
                        <li><a href="courses.php" class="text-light">الدورات</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <h5>إحصائيات النادي</h5>
                    <div class="row">
                        <div class="col-6">
                            <div class="text-warning">
                                <i class="fas fa-users fa-2x mb-2"></i>
                                <div><?php echo $site_stats['total_users']; ?>+</div>
                                <small>عضو</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="text-info">
                                <i class="fas fa-graduation-cap fa-2x mb-2"></i>
                                <div><?php echo $site_stats['total_courses']; ?>+</div>
                                <small>دورة</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <h5>معلومات الاتصال</h5>
                    <p>
                        <i class="fas fa-map-marker-alt me-2"></i>
                        سكيكدة، الجزائر
                    </p>
                    <p>
                        <i class="fas fa-phone me-2"></i>
                        +213 123 456 789
                    </p>
                    <p>
                        <i class="fas fa-envelope me-2"></i>
                        info@abualazz-dz.com
                    </p>
                </div>
            </div>
            
            <hr class="my-4">
            
            <div class="text-center">
                <p>&copy; 2024 نادي أبو العز الجزري للإعلام الآلي والالكترونيك. جميع الحقوق محفوظة.</p>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    
    <script>
    // تحميل الصور عند الظهور
    document.addEventListener("DOMContentLoaded", function() {
        var lazyImages = [].slice.call(document.querySelectorAll("img.lazy"));
        
        if ("IntersectionObserver" in window) {
            let lazyImageObserver = new IntersectionObserver(function(entries, observer) {
                entries.forEach(function(entry) {
                    if (entry.isIntersecting) {
                        let lazyImage = entry.target;
                        lazyImage.src = lazyImage.dataset.src;
                        lazyImage.classList.remove("lazy");
                        lazyImage.classList.add("loaded");
                        lazyImageObserver.unobserve(lazyImage);
                    }
                });
            });

            lazyImages.forEach(function(lazyImage) {
                lazyImageObserver.observe(lazyImage);
            });
        }
    });

    // عداد الإحصائيات
    function animateCounter(elementId, start, end, duration) {
        let obj = document.getElementById(elementId);
        let startTimestamp = null;
        const step = (timestamp) => {
            if (!startTimestamp) startTimestamp = timestamp;
            const progress = Math.min((timestamp - startTimestamp) / duration, 1);
            obj.innerHTML = Math.floor(progress * (end - start) + start);
            if (progress < 1) {
                window.requestAnimationFrame(step);
            }
        };
        window.requestAnimationFrame(step);
    }

    // تهيئة العدادات عند التحميل
    document.addEventListener('DOMContentLoaded', function() {
        // سيتم تفعيل هذا في الصفحات التي تحتاجه
    });

    // وظيفة المشاركة
    function shareContent(title, text, url) {
        if (navigator.share) {
            navigator.share({
                title: title,
                text: text,
                url: url
            })
            .then(() => console.log('تمت المشاركة بنجاح'))
            .catch((error) => console.log('خطأ في المشاركة:', error));
        } else {
            // نسخ الرابط إذا لم تكن المشاركة مدعومة
            navigator.clipboard.writeText(url);
            alert('تم نسخ الرابط إلى الحافظة');
        }
    }
    </script>
</body>
</html>