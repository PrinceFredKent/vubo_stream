<?php
/**
 * Flutterwave Payment Gateway Class
 * Handles payment processing via Flutterwave API
 */

class FlutterwaveGateway {
    private $publicKey;
    private $secretKey;
    private $encryptionKey;
    private $baseUrl;
    private $db;
    
    public function __construct() {
        $this->publicKey = FLUTTERWAVE_PUBLIC_KEY;
        $this->secretKey = FLUTTERWAVE_SECRET_KEY;
        $this->encryptionKey = FLUTTERWAVE_ENCRYPTION_KEY;
        
        // Use test URL for sandbox keys, live URL for production keys
        $this->baseUrl = (strpos($this->publicKey, 'TEST') !== false) 
            ? 'https://api.flutterwave.com/v3' 
            : 'https://api.flutterwave.com/v3';
        
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    /**
     * Initiate payment
     * @param int $userId User ID
     * @param int $planId Subscription plan ID
     * @param float $amount Amount to charge
     * @param string $email User email
     * @param string $name User name
     * @return array Payment initiation response
     */
    public function initiatePayment($userId, $planId, $amount, $email, $name) {
        try {
            // Generate unique transaction reference
            $txRef = 'VUBO-' . $userId . '-' . time() . '-' . rand(1000, 9999);
            
            // Create transaction record
            $stmt = $this->db->prepare("
                INSERT INTO payment_transactions 
                (user_id, subscription_id, amount, currency, payment_reference, flutterwave_tx_ref, payment_status)
                VALUES (?, ?, ?, ?, ?, ?, 'pending')
            ");
            $stmt->execute([
                $userId, 
                $planId, 
                $amount, 
                PAYMENT_CURRENCY, 
                $txRef,
                $txRef
            ]);
            
            // Prepare payment data
            $paymentData = [
                'tx_ref' => $txRef,
                'amount' => $amount,
                'currency' => PAYMENT_CURRENCY,
                'redirect_url' => PAYMENT_CALLBACK_URL,
                'payment_options' => 'mobilemoney,card,banktransfer',
                'customer' => [
                    'email' => $email,
                    'name' => $name
                ],
                'customizations' => [
                    'title' => 'Vubo Subscription',
                    'description' => 'Subscription payment',
                    'logo' => SITE_URL . '/assets/img/logo.png'
                ],
                'meta' => [
                    'user_id' => $userId,
                    'plan_id' => $planId
                ]
            ];
            
            // Initialize payment
            $response = $this->makeRequest('/payments', 'POST', $paymentData);
            
            if ($response && isset($response['status']) && $response['status'] === 'success') {
                return [
                    'success' => true,
                    'payment_link' => $response['data']['link'],
                    'tx_ref' => $txRef
                ];
            } else {
                return [
                    'success' => false,
                    'message' => $response['message'] ?? 'Failed to initialize payment'
                ];
            }
            
        } catch (Exception $e) {
            error_log("Flutterwave Payment Error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Payment initialization failed'
            ];
        }
    }
    
    /**
     * Verify payment
     * @param string $transactionId Flutterwave transaction ID
     * @return array Verification result
     */
    public function verifyPayment($transactionId) {
        try {
            $response = $this->makeRequest("/transactions/{$transactionId}/verify", 'GET');
            
            if ($response && isset($response['status']) && $response['status'] === 'success') {
                $data = $response['data'];
                
                // Check if payment was successful
                if ($data['status'] === 'successful' && $data['amount'] >= 0) {
                    // Update transaction record
                    $stmt = $this->db->prepare("
                        UPDATE payment_transactions 
                        SET payment_status = 'successful',
                            payment_method = ?,
                            gateway_response = ?,
                            updated_at = NOW()
                        WHERE flutterwave_tx_ref = ?
                    ");
                    $stmt->execute([
                        $data['payment_type'] ?? 'unknown',
                        json_encode($data),
                        $data['tx_ref']
                    ]);
                    
                    return [
                        'success' => true,
                        'amount' => $data['amount'],
                        'currency' => $data['currency'],
                        'tx_ref' => $data['tx_ref'],
                        'payment_type' => $data['payment_type'] ?? 'unknown',
                        'customer_email' => $data['customer']['email'] ?? ''
                    ];
                } else {
                    // Payment failed
                    $stmt = $this->db->prepare("
                        UPDATE payment_transactions 
                        SET payment_status = 'failed',
                            gateway_response = ?,
                            updated_at = NOW()
                        WHERE flutterwave_tx_ref = ?
                    ");
                    $stmt->execute([
                        json_encode($data),
                        $data['tx_ref']
                    ]);
                    
                    return [
                        'success' => false,
                        'message' => 'Payment was not successful'
                    ];
                }
            } else {
                return [
                    'success' => false,
                    'message' => $response['message'] ?? 'Payment verification failed'
                ];
            }
            
        } catch (Exception $e) {
            error_log("Flutterwave Verification Error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Payment verification failed'
            ];
        }
    }
    
    /**
     * Handle webhook
     * @param array $payload Webhook payload
     * @return bool Success status
     */
    public function handleWebhook($payload) {
        try {
            // Verify webhook signature
            $secretHash = $_SERVER['HTTP_VERIF_HASH'] ?? '';
            
            if ($secretHash !== $this->secretKey) {
                error_log("Invalid webhook signature");
                return false;
            }
            
            // Process webhook
            if ($payload['event'] === 'charge.completed' && $payload['data']['status'] === 'successful') {
                $data = $payload['data'];
                $txRef = $data['tx_ref'];
                
                // Update transaction
                $stmt = $this->db->prepare("
                    UPDATE payment_transactions 
                    SET payment_status = 'successful',
                        payment_method = ?,
                        gateway_response = ?,
                        updated_at = NOW()
                    WHERE flutterwave_tx_ref = ? AND payment_status = 'pending'
                ");
                $stmt->execute([
                    $data['payment_type'] ?? 'unknown',
                    json_encode($data),
                    $txRef
                ]);
                
                // Get transaction details
                $stmt = $this->db->prepare("
                    SELECT user_id, subscription_id 
                    FROM payment_transactions 
                    WHERE flutterwave_tx_ref = ?
                ");
                $stmt->execute([$txRef]);
                $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($transaction) {
                    // Activate subscription
                    require_once __DIR__ . '/Subscription.php';
                    $subscription = new Subscription();
                    $subscription->subscribeToPlan(
                        $transaction['user_id'],
                        $transaction['subscription_id'],
                        $data['payment_type'] ?? 'flutterwave',
                        $txRef
                    );
                }
                
                return true;
            }
            
            return false;
            
        } catch (Exception $e) {
            error_log("Webhook Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Make API request to Flutterwave
     * @param string $endpoint API endpoint
     * @param string $method HTTP method
     * @param array $data Request data
     * @return array|null Response data
     */
    private function makeRequest($endpoint, $method = 'GET', $data = null) {
        $url = $this->baseUrl . $endpoint;
        
        $headers = [
            'Authorization: Bearer ' . $this->secretKey,
            'Content-Type: application/json'
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode >= 200 && $httpCode < 300) {
            return json_decode($response, true);
        } else {
            error_log("Flutterwave API Error: HTTP $httpCode - $response");
            return json_decode($response, true);
        }
    }
    
    /**
     * Get transaction by reference
     * @param string $txRef Transaction reference
     * @return array|null Transaction data
     */
    public function getTransaction($txRef) {
        $stmt = $this->db->prepare("
            SELECT * FROM payment_transactions 
            WHERE flutterwave_tx_ref = ? OR payment_reference = ?
        ");
        $stmt->execute([$txRef, $txRef]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>
