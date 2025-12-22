<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/User.php';

$user = new User();
?>
<?php
$current_page = basename($_SERVER['PHP_SELF']);
$is_admin_page = strpos($_SERVER['PHP_SELF'], '/admin/') !== false;
?>
<nav class="navbar" id="navbar">
    <div class="container">
        <a href="<?php echo SITE_URL; ?>" class="navbar-brand">
            <img src="<?php echo SITE_URL; ?>/assets/img/logo.png" alt="<?php echo SITE_NAME; ?>" style="height: 40px;">
        </a>
        
        <!-- Desktop Nav -->
        <ul class="navbar-nav desktop-nav">
            <li><a href="<?php echo SITE_URL; ?>" class="nav-link <?php echo ($current_page == 'index.php' || $current_page == '') ? 'active' : ''; ?>">Home</a></li>
            <li class="dropdown">
                <a href="<?php echo SITE_URL; ?>/translated.php?category=movies" class="nav-link <?php echo ($current_page == 'translated.php' && ($_GET['category'] ?? 'movies') == 'movies') || $current_page == 'browse.php' ? 'active' : ''; ?>">Movies ▾</a>
                <div class="dropdown-menu">
                    <a href="<?php echo SITE_URL; ?>/translated.php?category=movies" class="dropdown-item">Translated</a>
                    <a href="<?php echo SITE_URL; ?>/browse.php" class="dropdown-item">All Movies</a>
                </div>
            </li>
            <li class="dropdown">
                <a href="<?php echo SITE_URL; ?>/translated.php?category=series" class="nav-link <?php echo ($current_page == 'series.php' || $current_page == 'series_detail.php' || ($current_page == 'translated.php' && ($_GET['category'] ?? '') == 'series')) ? 'active' : ''; ?>">Series ▾</a>
                <div class="dropdown-menu">
                    <a href="<?php echo SITE_URL; ?>/translated.php?category=series" class="dropdown-item">Translated</a>
                    <a href="<?php echo SITE_URL; ?>/series.php" class="dropdown-item">All Series</a>
                </div>
            </li>
            <li><a href="<?php echo SITE_URL; ?>/notifications.php" class="nav-link <?php echo $current_page == 'notifications.php' ? 'active' : ''; ?>">🔔 New</a></li>
            
            <?php if ($user->isLoggedIn()): ?>
                <li><a href="<?php echo SITE_URL; ?>/my_list.php" class="nav-link <?php echo $current_page == 'my_list.php' ? 'active' : ''; ?>">My List</a></li>
                <li><a href="<?php echo SITE_URL; ?>/feedback.php" class="nav-link <?php echo $current_page == 'feedback.php' ? 'active' : ''; ?>">Feedback</a></li>

                <?php if ($user->isAdmin()): ?>
                    <li><a href="<?php echo SITE_URL; ?>/admin/" class="nav-link <?php echo $is_admin_page ? 'active' : ''; ?>">Admin</a></li>
                <?php endif; ?>
            <?php endif; ?>
        </ul>
        
        <!-- Desktop Right Side -->
        <div style="display: flex; align-items: center; gap: 1rem;" class="desktop-right">
            <div class="nav-search">
                <input type="text" 
                       placeholder="Search movies..." 
                       id="searchInput"
                       autocomplete="off">
                <div id="searchResults" class="search-results"></div>
            </div>
            
            <?php 
            // Check subscription status
            $hasSubscription = false;
            $trialCount = 0;
            if ($user->isLoggedIn()) {
                require_once __DIR__ . '/../classes/Subscription.php';
                $subscriptionClass = new Subscription();
                $hasSubscription = $subscriptionClass->isSubscriptionActive($user->getCurrentUserId());
                
                if (!$hasSubscription) {
                    $trialCount = $user->getTrialWatchesRemaining();
                }
            }
            ?>
            
            <?php if ($user->isLoggedIn()): ?>
                <a href="<?php echo SITE_URL; ?>/subscription.php" class="btn <?php echo $hasSubscription ? 'btn-secondary' : 'btn-primary'; ?> btn-sm">
                    <?php 
                    if ($hasSubscription) {
                        echo 'Manage Plan';
                    } elseif ($trialCount > 0) {
                        echo 'Free Trial (' . $trialCount . ')';
                    } else {
                        echo 'Subscribe';
                    }
                    ?>
                </a>
            
                <div class="user-menu dropdown">
                    <div class="user-avatar" onclick="window.location.href='<?php echo SITE_URL; ?>/profile.php'" 
                         style="<?php echo isset($_SESSION['profile_avatar']) && file_exists($_SESSION['profile_avatar']) ?>">
                        <?php 
                        if (isset($_SESSION['profile_name'])) {
                            echo strtoupper(substr($_SESSION['profile_name'], 0, 1));
                        } else {
                            echo strtoupper(substr($user->getUsername(), 0, 1)); 
                        }
                        ?>
                    </div>
                    <div class="dropdown-menu" style="right: 0; left: auto; transform: none;">
                        <?php if (isset($_SESSION['profile_name'])): ?>
                            <div class="dropdown-header" style="padding: 0.5rem 1rem; border-bottom: 1px solid rgba(255,255,255,0.1); color: #aaa; font-size: 0.8rem;">
                                <?php echo htmlspecialchars($_SESSION['profile_name']); ?>
                            </div>
                        <?php endif; ?>
                        
                        <a href="<?php echo SITE_URL; ?>/select_profile.php?switch=1" class="dropdown-item">Switch Profile</a>
                        <a href="<?php echo SITE_URL; ?>/profile.php" class="dropdown-item">My List</a>
                        <a href="<?php echo SITE_URL; ?>/subscription.php" class="dropdown-item">Subscription</a>
                        <a href="<?php echo SITE_URL; ?>/logout.php" class="dropdown-item">Logout</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="<?php echo SITE_URL; ?>/login.php" class="btn btn-outline btn-sm">Sign In</a>
            <?php endif; ?>
        </div>

        <!-- Mobile Toggle -->
        <button class="mobile-toggle" id="mobileToggle">
            ☰
        </button>
    </div>
</nav>

<!-- Mobile Menu Overlay -->
<div class="mobile-menu-overlay" id="mobileOverlay"></div>

<!-- Mobile Side Menu -->
<div class="mobile-menu" id="mobileMenu">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
        <img src="<?php echo SITE_URL; ?>/assets/img/logo.png" alt="<?php echo SITE_NAME; ?>" class="mobile-menu-logo">
        <button class="mobile-toggle" id="mobileClose">✕</button>
    </div>

    <!-- Mobile Search -->
    <div style="margin-bottom: 1.5rem;">
        <input type="text" id="mobileSearchInput" class="form-control" placeholder="Search..." onkeyup="handleMobileSearch(this)">
        <div id="mobileSearchResults" class="search-results" style="width: 100%; position: static; margin-top: 5px;"></div>
    </div>

    <a href="<?php echo SITE_URL; ?>" class="nav-link">Home</a>
    
    <!-- Movies Section -->
    <div style="margin-top: 0.5rem;">
        <a href="<?php echo SITE_URL; ?>/translated.php?category=movies" class="nav-link" style="font-weight: 600;">🎬 Movies</a>
        <a href="<?php echo SITE_URL; ?>/translated.php?category=movies" class="nav-link" style="padding-left: 2rem; font-size: 0.9rem;">Translated</a>
        <a href="<?php echo SITE_URL; ?>/browse.php" class="nav-link" style="padding-left: 2rem; font-size: 0.9rem;">International</a>
    </div>
    
    <!-- Series Section -->
    <div style="margin-top: 0.5rem;">
        <a href="<?php echo SITE_URL; ?>/translated.php?category=series" class="nav-link" style="font-weight: 600;">📺 Series</a>
        <a href="<?php echo SITE_URL; ?>/translated.php?category=series" class="nav-link" style="padding-left: 2rem; font-size: 0.9rem;">Translated</a>
        <a href="<?php echo SITE_URL; ?>/series.php" class="nav-link" style="padding-left: 2rem; font-size: 0.9rem;">International</a>
    </div>
    
    <a href="<?php echo SITE_URL; ?>/notifications.php" class="nav-link">Notifications</a>
    
    <?php if ($user->isLoggedIn()): ?>
        <a href="<?php echo SITE_URL; ?>/profile.php" class="nav-link">My List</a>
        <a href="<?php echo SITE_URL; ?>/subscription.php" class="nav-link">Subscription</a>
        <a href="<?php echo SITE_URL; ?>/profile.php" class="nav-link">Profile</a>
        <a href="<?php echo SITE_URL; ?>/feedback.php" class="nav-link">Feedback</a>
        <?php if ($user->isAdmin()): ?>
            <a href="<?php echo SITE_URL; ?>/admin/" class="nav-link">Admin Dashboard</a>
        <?php endif; ?>
        <a href="<?php echo SITE_URL; ?>/logout.php" class="nav-link" style="color: var(--primary-red);">Logout</a>
    <?php else: ?>
        <a href="<?php echo SITE_URL; ?>/login.php" class="nav-link">Sign In</a>
        <a href="<?php echo SITE_URL; ?>/signup.php" class="nav-link">Sign Up</a>
    <?php endif; ?>
</div>

<!-- Global Preloader -->
<div id="preloader">
    <div class="loader-content">
        <div class="loader-logo">
            <img src="<?php echo SITE_URL; ?>/assets/img/logo.png" alt="Loading..." style="height: 60px;">
        </div>
        <div class="loader-spinner"></div>
    </div>
</div>

<script>
    // Preloader Script
    window.addEventListener('load', function() {
        const preloader = document.getElementById('preloader');
        if (preloader) {
            setTimeout(() => {
                preloader.classList.add('fade-out');
                setTimeout(() => {
                    preloader.style.display = 'none';
                }, 500);
            }, 500); // Minimum 500ms display time
        }
    });

    // Navbar scroll effect
    window.addEventListener('scroll', function() {
        const navbar = document.getElementById('navbar');
        if (window.scrollY > 50) {
            navbar.classList.add('scrolled');
        } else {
            navbar.classList.remove('scrolled');
        }
    });
</script>

<!-- Search functionality -->
<script src="<?php echo ASSETS_URL; ?>/js/search.js"></script>
