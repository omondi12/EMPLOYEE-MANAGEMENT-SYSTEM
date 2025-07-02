</div> <!-- End of main container -->
    
    <footer class="bg-success text-white text-center py-3 mt-5">
        <div class="container">
            <p class="mb-0">&copy; <?php echo date('Y'); ?> County Employee Management System. All rights reserved.</p>
        </div>
    </footer>
    
    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JavaScript -->
    <script src="/employee_management/assets/js/scripts.js"></script>

    <script>
$(document).ready(function() {
    // Initialize modals
    $('.view-details').on('click', function() {
        const targetModal = $(this).data('target');
        $(targetModal).modal('show');
    });
});
</script>
</body>
</html>