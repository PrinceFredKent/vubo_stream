<?php
/**
 * Feedback Class
 * Handles user feedback, requests, and bug reports
 */

class Feedback {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    /**
     * Submit feedback (called from feedback.php)
     */
    public function submitFeedback($userId, $type, $subject, $message) {
        $sql = "INSERT INTO feedback (user_id, type, subject, message, status, created_at) VALUES (?, ?, ?, ?, 'pending', NOW())";
        return $this->db->query($sql, [$userId, $type, $subject, $message]);
    }
    
    /**
     * Add new feedback
     */
    public function addFeedback($userId, $data) {
        $sql = "INSERT INTO feedback (user_id, type, subject, message, status) VALUES (?, ?, ?, ?, 'pending')";
        
        $params = [
            $userId,
            $data['type'],
            $data['subject'],
            $data['message']
        ];
        
        if ($this->db->query($sql, $params)) {
            return ['success' => true, 'message' => 'Feedback submitted successfully!'];
        }
        return ['success' => false, 'message' => 'Failed to submit feedback'];
    }
    
    /**
     * Get all feedback (for admin)
     */
    public function getAllFeedback($limit = 50, $offset = 0, $status = null, $type = null) {
        $params = [];
        $sql = "SELECT f.*, u.username, u.email 
                FROM feedback f 
                LEFT JOIN users u ON f.user_id = u.id 
                WHERE 1=1";
        
        if ($status) {
            $sql .= " AND f.status = ?";
            $params[] = $status;
        }
        
        if ($type) {
            $sql .= " AND f.type = ?";
            $params[] = $type;
        }
        
        $sql .= " ORDER BY f.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        $result = $this->db->fetchAll($sql, $params);
        return is_array($result) ? $result : [];
    }
    
    /**
     * Get total count for pagination
     */
    public function getFeedbackCount($status = null, $type = null) {
        $params = [];
        $sql = "SELECT COUNT(*) as count FROM feedback WHERE 1=1";
        
        if ($status) {
            $sql .= " AND status = ?";
            $params[] = $status;
        }
        
        if ($type) {
            $sql .= " AND type = ?";
            $params[] = $type;
        }
        
        return $this->db->single($sql, $params)['count'] ?? 0;
    }
    
    /**
     * Get feedback by user
     */
    public function getUserFeedback($userId, $limit = 20) {
        $sql = "SELECT * FROM feedback WHERE user_id = ? ORDER BY created_at DESC LIMIT ?";
        $result = $this->db->fetchAll($sql, [$userId, $limit]);
        return is_array($result) ? $result : [];
    }
    
    /**
     * Update feedback status
     */
    public function updateStatus($id, $status) {
        $validStatuses = ['pending', 'reviewed', 'implemented', 'rejected'];
        if (!in_array($status, $validStatuses)) {
            return ['success' => false, 'message' => 'Invalid status'];
        }
        
        $sql = "UPDATE feedback SET status = ? WHERE id = ?";
        if ($this->db->query($sql, [$status, $id])) {
            return ['success' => true, 'message' => 'Status updated successfully'];
        }
        return ['success' => false, 'message' => 'Failed to update status'];
    }
    
    /**
     * Delete feedback
     */
    public function deleteFeedback($id) {
        $sql = "DELETE FROM feedback WHERE id = ?";
        if ($this->db->query($sql, [$id])) {
            return ['success' => true, 'message' => 'Feedback deleted successfully'];
        }
        return ['success' => false, 'message' => 'Failed to delete feedback'];
    }
}
