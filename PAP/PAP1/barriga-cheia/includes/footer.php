      </div> <!-- Fecha .main-content -->
    </div> <!-- Fecha .dashboard-container -->

    <!-- JavaScript -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="assets/js/scripts.js"></script>
    
    <script>
      // Toggle sidebar on mobile
      $('#sidebar-toggle').on('click', function() {
        $('.sidebar').toggleClass('active');
      });
      
      // Fechar sidebar ao clicar em um link (mobile)
      $('.sidebar-menu .nav-link').on('click', function() {
        if ($(window).width() < 992) {
          $('.sidebar').removeClass('active');
        }
      });
    </script>
  </body>
</html>