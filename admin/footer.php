    </div> <!-- نهاية main-content -->

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    
    <script>
    // وظائف JavaScript للوحة التحكم
    document.addEventListener('DOMContentLoaded', function() {
        // تأكيد الحذف
        const deleteButtons = document.querySelectorAll('.btn-delete');
        deleteButtons.forEach(button => {
            button.addEventListener('click', function(e) {
                if (!confirm('هل أنت متأكد من أنك تريد الحذف؟ لا يمكن التراجع عن هذا الإجراء.')) {
                    e.preventDefault();
                }
            });
        });
        
        // تحديث الإحصائيات
        function updateStats() {
            // يمكن إضافة تحديث آلي للإحصائيات هنا
        }
        
        // البحث في الجداول
        const searchInputs = document.querySelectorAll('.table-search');
        searchInputs.forEach(input => {
            input.addEventListener('input', function() {
                const table = this.closest('.card').querySelector('table');
                const filter = this.value.toLowerCase();
                const rows = table.querySelectorAll('tbody tr');
                
                rows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(filter) ? '' : 'none';
                });
            });
        });
        
        // تبديل حالة العناصر
        const toggleButtons = document.querySelectorAll('.btn-toggle');
        toggleButtons.forEach(button => {
            button.addEventListener('click', function() {
                const id = this.dataset.id;
                const type = this.dataset.type;
                const currentState = this.dataset.state;
                
                // إرسال طلب AJAX لتغيير الحالة
                fetch('ajax/toggle-status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        id: id,
                        type: type,
                        state: currentState
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // تحديث الزر
                        this.dataset.state = data.new_state;
                        this.className = data.new_class;
                        this.innerHTML = data.new_icon;
                    }
                })
                .catch(error => console.error('Error:', error));
            });
        });
    });
    </script>
</body>
</html>