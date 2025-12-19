<footer class="minimal-footer">
    <div class="container">
        <div class="footer-content">
            <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</p>
            <div class="footer-links">
                <a href="<?php echo SITE_URL; ?>/terms.php">Terms of Service</a>
                <a href="<?php echo SITE_URL; ?>/privacy.php">Privacy Policy</a>
                <a href="<?php echo SITE_URL; ?>/contact.php">Contact</a>
                <a href="<?php echo SITE_URL; ?>/feedback.php">Feedback & Requests</a>
            </div>
        </div>
    </div>
</footer>
<script src="<?php echo SITE_URL; ?>/assets/js/navbar.js?v=<?php echo time(); ?>"></script>
<script src="<?php echo SITE_URL; ?>/assets/js/notifications.js?v=<?php echo time(); ?>"></script>
<script>
function toggleMyList(e, id, type) {
    e.preventDefault();
    e.stopPropagation();
    
    const btn = e.currentTarget;
    const isAdded = btn.classList.contains('added');
    const action = isAdded ? 'remove' : 'add';
    
    // Optimistic UI update
    if (isAdded) {
        btn.classList.remove('added');
        btn.innerHTML = '+';
        btn.title = 'Add to My List';
    } else {
        btn.classList.add('added');
        btn.innerHTML = '✓';
        btn.title = 'Remove from My List';
    }
    
    const formData = new FormData();
    formData.append('action', action);
    formData.append('type', type);
    formData.append('id', id);
    
    fetch('<?php echo SITE_URL; ?>/api/my_list.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Success - toast only if needed, but optimistic UI is enough usually
             if(window.toast) toast.success(data.message);
        } else {
            // Revert on failure
             if(window.toast) toast.error(data.message);
            if (isAdded) {
                btn.classList.add('added');
                btn.innerHTML = '✓';
            } else {
                btn.classList.remove('added');
                btn.innerHTML = '+';
            }
        }
    })
    .catch(error => {
        console.error('Error:', error);
        if(window.toast) toast.error('An error occurred');
        // Revert
        if (isAdded) {
            btn.classList.add('added');
            btn.innerHTML = '✓';
        } else {
            btn.classList.remove('added');
            btn.innerHTML = '+';
        }
    });
}
</script>
</body>
</html>
