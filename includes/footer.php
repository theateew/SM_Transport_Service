<!-- Footer -->
    <footer class="mt-5 py-4" style="background: white; border-top: 3px solid #667eea;">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5><i class="bi bi-bus-front-fill text-primary"></i> Bus Ticketing System</h5>
                    <p class="text-muted">Sistem pemesanan tiket bus online yang mudah, cepat, dan terpercaya.</p>
                </div>
                <div class="col-md-3">
                    <h6>Menu</h6>
                    <ul class="list-unstyled">
                        <li><a href="#" class="text-decoration-none text-muted">Tentang Kami</a></li>
                        <li><a href="#" class="text-decoration-none text-muted">Bantuan</a></li>
                        <li><a href="#" class="text-decoration-none text-muted">Syarat & Ketentuan</a></li>
                    </ul>
                </div>
                <div class="col-md-3">
                    <h6>Hubungi Kami</h6>
                    <p class="text-muted mb-1">
                        <i class="bi bi-envelope"></i> info@busticket.com
                    </p>
                    <p class="text-muted">
                        <i class="bi bi-telephone"></i> (021) 123-4567
                    </p>
                </div>
            </div>
            <hr>
            <div class="text-center text-muted">
                <small>&copy; 2024 Bus Ticketing System. All rights reserved.</small>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery (Optional) -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    
    <!-- Custom JS -->
    <script>
        // Auto dismiss alerts after 5 seconds
        setTimeout(function() {
            let alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
            alerts.forEach(function(alert) {
                let bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
        
        // Confirm delete
        document.querySelectorAll('[data-confirm]').forEach(function(element) {
            element.addEventListener('click', function(e) {
                if (!confirm(this.getAttribute('data-confirm'))) {
                    e.preventDefault();
                }
            });
        });
        
        // Format currency inputs
        document.querySelectorAll('input[type="number"][data-currency]').forEach(function(input) {
            input.addEventListener('blur', function() {
                let value = parseFloat(this.value);
                if (!isNaN(value)) {
                    this.value = value.toFixed(0);
                }
            });
        });
    </script>
</body>
</html>