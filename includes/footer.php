<?php
// includes/footer.php
?>
    </main>

    <!-- الفوتر -->
    <footer class="bg-dark text-light py-5 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 col-md-6 mb-4">
                    <h5 class="mb-3">نادي أبو العز</h5>
                    <p>نادي متخصص في الإلكترونيات والبرمجة والذكاء الاصطناعي، يهدف إلى تطوير مهارات الشباب في المجالات التقنية.</p>
                    <div class="social-links">
                        <a href="#" class="text-light me-3"><i class="fab fa-facebook fa-lg"></i></a>
                        <a href="#" class="text-light me-3"><i class="fab fa-twitter fa-lg"></i></a>
                        <a href="#" class="text-light me-3"><i class="fab fa-instagram fa-lg"></i></a>
                        <a href="#" class="text-light"><i class="fab fa-youtube fa-lg"></i></a>
                    </div>
                </div>
                
                <div class="col-lg-2 col-md-6 mb-4">
                    <h5 class="mb-3">روابط سريعة</h5>
                    <ul class="list-unstyled">
                        <li><a href="index.php" class="text-light text-decoration-none">الرئيسية</a></li>
                        <li><a href="about.php" class="text-light text-decoration-none">عن النادي</a></li>
                        <li><a href="courses.php" class="text-light text-decoration-none">الدورات</a></li>
                        <li><a href="projects.php" class="text-light text-decoration-none">المشاريع</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <h5 class="mb-3">الدورات</h5>
                    <ul class="list-unstyled">
                        <li><a href="courses.php?category=programming" class="text-light text-decoration-none">برمجة وتطوير الويب</a></li>
                        <li><a href="courses.php?category=electronics" class="text-light text-decoration-none">الإلكترونيات والمتحكمات</a></li>
                        <li><a href="courses.php?category=ai" class="text-light text-decoration-none">الذكاء الاصطناعي</a></li>
                        <li><a href="courses.php?category=iot" class="text-light text-decoration-none">إنترنت الأشياء</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <h5 class="mb-3">اتصل بنا</h5>
                    <ul class="list-unstyled">
                        <li><i class="fas fa-map-marker-alt me-2"></i> سكيكدة، الجزائر</li>
                        <li><i class="fas fa-phone me-2"></i> +213 123 456 789</li>
                        <li><i class="fas fa-envelope me-2"></i> info@abualazz-dz.com</li>
                    </ul>
                </div>
            </div>
            
            <hr class="bg-light">
            
            <div class="row">
                <div class="col-md-6 text-center text-md-start">
                    <p>&copy; <?php echo date('Y'); ?> نادي أبو العز. جميع الحقوق محفوظة.</p>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <p>تم التطوير بحب ❤️ لفريق أبو العز</p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap & jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JavaScript -->
    <script src="assets/js/main.js"></script>
    
    <script>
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

    // تحميل الصور بكسل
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
    </script>
</body>
</html>