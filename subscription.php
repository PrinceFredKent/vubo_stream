<?php
require_once 'config/config.php';
require_once 'classes/Database.php';
require_once 'classes/User.php';
require_once 'classes/Subscription.php';
$user = new User();
$subscriptionClass = new Subscription();
// Redirect if not logged in
if (!$user->isLoggedIn()) {
    header('Location: login.php');
    exit;
}
$userId = $user->getCurrentUserId();
// Get current subscription status
$currentSubscription = $subscriptionClass->getUserSubscription($userId);
$isActive = $subscriptionClass->isSubscriptionActive($userId);
// Get trial watches remaining
$trialRemaining = $user->getTrialWatchesRemaining();
// Define subscription plans
$plans = [
    [
        'id' => 'basic',
        'name' => 'Basic Plan',
        'price' => 10000,
        'currency' => 'UGX',
        'duration' => 30,
        'features' => [
            'Watch on 1 device',
            'HD quality',
            'Unlimited movies & series',
            'Cancel anytime'
        ]
    ],
    [
        'id' => 'standard',
        'name' => 'Standard Plan',
        'price' => 20000,
        'currency' => 'UGX',
        'duration' => 30,
        'features' => [
            'Watch on 2 devices',
            'Full HD quality',
            'Unlimited movies & series',
            'Download content',
            'Cancel anytime'
        ],
        'popular' => true
    ],
    [
        'id' => 'premium',
        'name' => 'Premium Plan',
        'price' => 30000,
        'currency' => 'UGX',
        'duration' => 30,
        'features' => [
            'Watch on 4 devices',
            '4K + HDR quality',
            'Unlimited movies & series',
            'Download content',
            'Priority support',
            'Cancel anytime'
        ]
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscription - <?php echo SITE_NAME; ?></title>
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo CSS_VERSION; ?>">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="subscription-page mt-page">
        <div class="container">
            <h1 class="page-title">Subscription Plans</h1>
            
            <!-- Current Status -->
            <div class="subscription-status" style="margin-bottom: 3rem;">
                <?php if ($isActive): ?>
                    <div class="card" style="background: rgba(46, 125, 50, 0.2); border-color: #4caf50;">
                        <h3 style="margin-bottom: 1rem;">✓ Active Subscription</h3>
                        <p style="color: var(--text-secondary); margin-bottom: 0.5rem;">
                            <strong>Plan:</strong> <?php echo htmlspecialchars($currentSubscription['plan_name'] ?? 'Standard'); ?>
                        </p>
                        <p style="color: var(--text-secondary); margin-bottom: 0.5rem;">
                            <strong>Expires:</strong> <?php echo date('F j, Y', strtotime($currentSubscription['end_date'])); ?>
                        </p>
                        <p style="color: var(--text-secondary);">
                            <strong>Status:</strong> <?php echo ucfirst($currentSubscription['status']); ?>
                        </p>
                        
                        <?php if ($currentSubscription['status'] === 'active'): ?>
                            <form method="POST" action="api/cancel_subscription.php" style="margin-top: 1rem;">
                                <button type="submit" class="btn btn-danger" onclick="return confirm('Are you sure you want to cancel your subscription?');">
                                    Cancel Subscription
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="card" style="background: rgba(229, 9, 20, 0.2); border-color: var(--primary-red);">
                        <h3 style="margin-bottom: 1rem;">⚠️ No Active Subscription</h3>
                        <?php if ($trialRemaining > 0): ?>
                            <p style="color: var(--text-secondary);">
                                You have <strong><?php echo $trialRemaining; ?></strong> free trial watch<?php echo $trialRemaining != 1 ? 'es' : ''; ?> remaining.
                            </p>
                        <?php else: ?>
                            <p style="color: var(--text-secondary);">
                                Your free trial has ended. Subscribe to continue watching unlimited content.
                            </p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Subscription Plans -->
            <h2 style="text-align: center; margin-bottom: 2rem;">Choose Your Plan</h2>
            
            <div class="plans-grid">
                <?php foreach ($plans as $plan): ?>
                    <div class="plan-card <?php echo isset($plan['popular']) ? 'popular' : ''; ?>">
                        <?php if (isset($plan['popular'])): ?>
                            <div class="popular-badge">Most Popular</div>
                        <?php endif; ?>
                        
                        <h3 class="plan-name"><?php echo $plan['name']; ?></h3>
                        
                        <div class="plan-price">
                            <span class="price-amount"><?php echo number_format($plan['price']); ?></span>
                            <span class="price-currency"><?php echo $plan['currency']; ?></span>
                            <span class="price-period">/month</span>
                        </div>
                        
                        <ul class="plan-features">
                            <?php foreach ($plan['features'] as $feature): ?>
                                <li>✓ <?php echo htmlspecialchars($feature); ?></li>
                            <?php endforeach; ?>
                        </ul>
                        
                        <form method="POST" action="api/subscribe.php">
                            <input type="hidden" name="plan_id" value="<?php echo $plan['id']; ?>">
                            <input type="hidden" name="amount" value="<?php echo $plan['price']; ?>">
                            <input type="hidden" name="plan_name" value="<?php echo $plan['name']; ?>">
                            <button type="submit" class="btn <?php echo isset($plan['popular']) ? 'btn-primary' : 'btn-secondary'; ?> btn-lg" style="width: 100%;">
                                Subscribe Now
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- FAQ Section -->
            <div class="subscription-faq" style="margin-top: 4rem;">
                <h2 style="text-align: center; margin-bottom: 2rem;">Frequently Asked Questions</h2>
                
                <div class="faq-grid">
                    <div class="faq-item">
                        <h4>Can I cancel anytime?</h4>
                        <p class="text-secondary">Yes, you can cancel your subscription at any time. You'll continue to have access until the end of your billing period.</p>
                    </div>
                    
                    <div class="faq-item">
                        <h4>What payment methods do you accept?</h4>
                        <p class="text-secondary">We accept Mobile Money, Visa, Mastercard, and other payment methods through Flutterwave.</p>
                    </div>
                    
                    <div class="faq-item">
                        <h4>Can I change my plan?</h4>
                        <p class="text-secondary">Yes, you can upgrade or downgrade your plan at any time. Changes take effect immediately.</p>
                    </div>
                    
                    <div class="faq-item">
                        <h4>Is there a free trial?</h4>
                        <p class="text-secondary">New users get 3 free video watches to try our service before subscribing.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="assets/js/navbar.js"></script>
    <?php include 'includes/footer.php'; ?>
    
    <style>
        .plans-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }
        
        .plan-card {
            background: var(--glass-bg);
            border: 2px solid var(--glass-border);
            border-radius: var(--radius-lg);
            padding: 2rem;
            position: relative;
            transition: var(--transition-normal);
        }
        
        .plan-card:hover {
            transform: translateY(-8px);
            border-color: var(--primary-red);
            box-shadow: var(--shadow-xl);
        }
        
        .plan-card.popular {
            border-color: var(--primary-red);
            box-shadow: 0 0 30px rgba(229, 9, 20, 0.3);
        }
        
        .popular-badge {
            position: absolute;
            top: -12px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--gradient-primary);
            color: white;
            padding: 0.5rem 1.5rem;
            border-radius: var(--radius-full);
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .plan-name {
            font-size: 1.5rem;
            margin-bottom: 1rem;
            text-align: center;
        }
        
        .plan-price {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .price-amount {
            font-size: 3rem;
            font-weight: 700;
            color: var(--primary-red);
        }
        
        .price-currency {
            font-size: 1.2rem;
            color: var(--text-secondary);
        }
        
        .price-period {
            display: block;
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        
        .plan-features {
            list-style: none;
            margin-bottom: 2rem;
        }
        
        .plan-features li {
            padding: 0.75rem 0;
            border-bottom: 1px solid var(--glass-border);
            color: var(--text-secondary);
        }
        
        .plan-features li:last-child {
            border-bottom: none;
        }
        
        .faq-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
        }
        
        .faq-item h4 {
            margin-bottom: 0.5rem;
            color: var(--text-primary);
        }
    </style>
</body>
</html>
