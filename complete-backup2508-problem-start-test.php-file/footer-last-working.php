<footer class="footer"><span class="heading-font-family">Copyright @ 2017. All rights reserved WiseOwl Admin by Unifato</span>
    </footer>
    </div>
    <!--/ #wrapper -->
    <!-- Scripts -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.2.1/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.12.2/umd/popper.min.js"></script>
    <script src="assets/js/bootstrap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/metisMenu/2.7.0/metisMenu.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.perfect-scrollbar/0.7.0/js/perfect-scrollbar.jquery.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/countup.js/1.9.2/countUp.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/switchery/0.8.2/switchery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.18.1/moment.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.4.0/Chart.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-circle-progress/1.2.2/circle-progress.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-sparklines/2.1.2/jquery.sparkline.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-daterangepicker/2.1.25/daterangepicker.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/slick-carousel/1.6.0/slick.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/mithril/1.1.1/mithril.js"></script>
    <script src="assets/vendors/theme-widgets/widgets.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/magnific-popup.js/1.1.0/jquery.magnific-popup.min.js"></script>
	<script src="https://cdnjs.cloudflare.com/ajax/libs/datatables/1.10.15/js/jquery.dataTables.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-footable/3.1.4/footable.min.js"></script>
    <script src="node_modules/jquery-tabledit/jquery.tabledit.min.js"></script>
    <script src="assets/js/theme.js"></script>
    <script src="assets/js/custom.js"></script>
	<script src="material-design.js"></script>
	<script src="//cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/3.3.7/js/bootstrap.min.js"></script>
	<script>
$(document).ready(function() {
    
    function fetchNotifications() {
        $.ajax({
            url: 'api_get_notifications.php',
            type: 'GET',
            dataType: 'json',
            success: function(response) {
                const countBadge = $('#notification-count');
                const list = $('#notification-list');
                
                // Update the unread count badge
                if (response.unread_count > 0) {
                    countBadge.text(response.unread_count).show();
                } else {
                    countBadge.hide();
                }
                
                // Populate the dropdown list
                list.empty();
                if (response.notifications.length > 0) {
                    response.notifications.forEach(function(notification) {
                        // Add a 'font-weight-bold' class if the notification is unread
                        const isUnreadClass = notification.is_read == 0 ? 'font-weight-bold' : '';
                        const link = notification.link_url ? notification.link_url : '#';
                        list.append(`<a class="dropdown-item ${isUnreadClass}" href="${link}">${notification.message}</a>`);
                    });
                } else {
                    list.append('<span class="dropdown-item text-muted">No notifications yet.</span>');
                }
            }
        });
    }

    // When the user clicks the bell icon, mark notifications as read
    $('#notificationDropdown').on('click', function() {
        // Hide the badge immediately for a better user experience
        $('#notification-count').hide(); 

        // Tell the server to mark them as read
        $.ajax({
            url: 'api_get_notifications.php?mark_as_read=true',
            type: 'GET'
        });
    });

    // Fetch notifications when the page loads
    fetchNotifications();

    // Optional: You can also refresh notifications every minute
    // setInterval(fetchNotifications, 60000); 
});
// In footer.php, inside a script tag
$(document).ready(function() {
    // MONU: Add this line to initialize Bootstrap Tooltips across the site
    $('[data-toggle="tooltip"]').tooltip();
});
</script>

</body>

</html>