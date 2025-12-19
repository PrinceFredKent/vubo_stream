<?php
/**
 * Subscription Management Class
 * Handles subscription plans, user subscriptions, and subscription-related operations
 */

class Subscription {
    private $db;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    /**
     * Get all available subscription plans
     * @return array List of subscription plans
     */
    public function getAllPlans() {
        $stmt = $this->db->prepare("
            SELECT * FROM subscriptions 
            WHERE is_active = 1 
            ORDER BY price ASC
        ");
        $stmt->execute();
        $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Decode JSON features
        foreach ($plans as &$plan) {
            $plan['features'] = json_decode($plan['features'], true);
        }
        
        return $plans;
    }
    
    /**
     * Get subscription plan by ID
     * @param int $id Plan ID
     * @return array|null Plan details or null if not found
     */
    public function getPlanById($id) {
        $stmt = $this->db->prepare("
            SELECT * FROM subscriptions 
            WHERE id = ? AND is_active = 1
        ");
        $stmt->execute([$id]);
        $plan = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($plan) {
            $plan['features'] = json_decode($plan['features'], true);
        }
        
        return $plan;
    }
    
    /**
     * Get user's current subscription
     * @param int $userId User ID
     * @return array|null Subscription details or null if no active subscription
     */
    public function getUserSubscription($userId) {
        $stmt = $this->db->prepare("
            SELECT us.*, s.name, s.price, s.features, s.video_quality, s.max_devices, s.downloads_allowed
            FROM user_subscriptions us
            JOIN subscriptions s ON us.subscription_id = s.id
            WHERE us.user_id = ? AND us.status = 'active' AND us.end_date > NOW()
            ORDER BY us.end_date DESC
            LIMIT 1
        ");
        $stmt->execute([$userId]);
        $subscription = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($subscription) {
            $subscription['features'] = json_decode($subscription['features'], true);
        }
        
        return $subscription;
    }
    
    /**
     * Subscribe user to a plan
     * @param int $userId User ID
     * @param int $planId Subscription plan ID
     * @param string $paymentMethod Payment method used
     * @param string $paymentReference Payment reference/transaction ID
     * @return array Result with success status and message
     */
    public function subscribeToPlan($userId, $planId, $paymentMethod = 'pending', $paymentReference = null) {
        try {
            // Get plan details
            $plan = $this->getPlanById($planId);
            if (!$plan) {
                return ['success' => false, 'message' => 'Invalid subscription plan'];
            }
            
            // Calculate end date
            $endDate = date('Y-m-d H:i:s', strtotime('+' . $plan['duration_days'] . ' days'));
            
            // Cancel any existing active subscriptions
            $this->cancelSubscription($userId);
            
            // Create new subscription
            $stmt = $this->db->prepare("
                INSERT INTO user_subscriptions 
                (user_id, subscription_id, end_date, payment_method, payment_reference, status)
                VALUES (?, ?, ?, ?, ?, 'active')
            ");
            $stmt->execute([$userId, $planId, $endDate, $paymentMethod, $paymentReference]);
            
            // Update user table for quick lookup
            $updateUser = $this->db->prepare("
                UPDATE users 
                SET subscription_id = ?, subscription_expires = ?
                WHERE id = ?
            ");
            $updateUser->execute([$planId, $endDate, $userId]);
            
            return [
                'success' => true, 
                'message' => 'Subscription activated successfully',
                'end_date' => $endDate
            ];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    /**
     * Cancel user's subscription
     * @param int $userId User ID
     * @return array Result with success status and message
     */
    public function cancelSubscription($userId) {
        try {
            // Update user_subscriptions to cancelled
            $stmt = $this->db->prepare("
                UPDATE user_subscriptions 
                SET status = 'cancelled', auto_renew = 0
                WHERE user_id = ? AND status = 'active'
            ");
            $stmt->execute([$userId]);
            
            // Update user table
            $updateUser = $this->db->prepare("
                UPDATE users 
                SET subscription_id = NULL, subscription_expires = NULL
                WHERE id = ?
            ");
            $updateUser->execute([$userId]);
            
            return ['success' => true, 'message' => 'Subscription cancelled successfully'];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    /**
     * Check if user has an active subscription
     * @param int $userId User ID
     * @return bool True if user has active subscription
     */
    public function isSubscriptionActive($userId) {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as count
            FROM user_subscriptions
            WHERE user_id = ? AND status = 'active' AND end_date > NOW()
        ");
        $stmt->execute([$userId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $result['count'] > 0;
    }
    
    /**
     * Get subscription features for a user
     * @param int $userId User ID
     * @return array Subscription features
     */
    public function getSubscriptionFeatures($userId) {
        $subscription = $this->getUserSubscription($userId);
        
        if (!$subscription) {
            return [
                'has_subscription' => false,
                'video_quality' => 'SD',
                'max_devices' => 1,
                'downloads_allowed' => false,
                'features' => []
            ];
        }
        
        return [
            'has_subscription' => true,
            'plan_name' => $subscription['name'],
            'video_quality' => $subscription['video_quality'],
            'max_devices' => $subscription['max_devices'],
            'downloads_allowed' => (bool)$subscription['downloads_allowed'],
            'features' => $subscription['features'],
            'expires' => $subscription['end_date']
        ];
    }
    
    /**
     * Get user's subscription history
     * @param int $userId User ID
     * @return array List of past subscriptions
     */
    public function getSubscriptionHistory($userId) {
        $stmt = $this->db->prepare("
            SELECT us.*, s.name, s.price
            FROM user_subscriptions us
            JOIN subscriptions s ON us.subscription_id = s.id
            WHERE us.user_id = ?
            ORDER BY us.created_at DESC
        ");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Update expired subscriptions (should be run via cron job)
     * @return int Number of subscriptions updated
     */
    public function updateExpiredSubscriptions() {
        try {
            // Update expired subscriptions
            $stmt = $this->db->prepare("
                UPDATE user_subscriptions 
                SET status = 'expired'
                WHERE status = 'active' AND end_date < NOW()
            ");
            $stmt->execute();
            $count = $stmt->rowCount();
            
            // Update users table
            $updateUsers = $this->db->prepare("
                UPDATE users 
                SET subscription_id = NULL, subscription_expires = NULL
                WHERE subscription_expires < NOW()
            ");
            $updateUsers->execute();
            
            return $count;
            
        } catch (PDOException $e) {
            return 0;
        }
    }
}
