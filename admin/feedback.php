<?php
require_once '../config/config.php';
require_once '../classes/Database.php';
require_once '../classes/User.php';
require_once '../classes/Feedback.php';

$user = new User();

// Check if user is admin
if (!$user->isLoggedIn() || !$user->isAdmin()) {
    header('Location: ../login.php');
    exit;
}

$feedbackObj = new Feedback();
$message = '';
$messageType = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = $_POST['id'] ?? 0;
    
    if ($action === 'update_status') {
        $status = $_POST['status'] ?? '';
        $result = $feedbackObj->updateStatus($id, $status);
        $message = $result['message'];
        $messageType = $result['success'] ? 'success' : 'error';
    } elseif ($action === 'delete') {
        $result = $feedbackObj->deleteFeedback($id);
        $message = $result['message'];
        $messageType = $result['success'] ? 'success' : 'error';
    }
}

// Get filter params
$statusFilter = isset($_GET['status']) && $_GET['status'] !== '' ? $_GET['status'] : null;
$typeFilter = isset($_GET['type']) && $_GET['type'] !== '' ? $_GET['type'] : null;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Get data
$feedbackList = $feedbackObj->getAllFeedback($limit, $offset, $statusFilter, $typeFilter);
$totalFeedback = $feedbackObj->getFeedbackCount($statusFilter, $typeFilter);
$totalPages = ceil($totalFeedback / $limit);

$pageTitle = 'Manage Feedback';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Feedback - <?php echo SITE_NAME; ?></title>
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
    <link rel="stylesheet" href="../assets/css/style.css?v=2.0">
    <script src="../assets/js/toast.js"></script>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container mt-page" style="min-height: 80vh;">
        <h1 class="page-title">Manage Feedback & Requests</h1>
        
        <!-- Navigation Tabs -->
        <!-- Navigation Tabs -->
        <div style="display: flex; gap: var(--spacing-sm); margin: var(--spacing-lg) 0; border-bottom: 2px solid var(--glass-border); padding-bottom: 0; overflow-x: auto;">
            <a href="index.php" class="btn btn-secondary" style="border-radius: var(--radius-md) var(--radius-md) 0 0;">
                🎬 Movies
            </a>
            <a href="translated_movies.php" class="btn btn-secondary" style="border-radius: var(--radius-md) var(--radius-md) 0 0;">
                🎬 Translated Movies
            </a>
            <a href="manage_series.php" class="btn btn-secondary" style="border-radius: var(--radius-md) var(--radius-md) 0 0;">
                📺 TV Series
            </a>
            <a href="translated_series.php" class="btn btn-secondary" style="border-radius: var(--radius-md) var(--radius-md) 0 0;">
                📺 Translated Series
            </a>
            <a href="feedback.php" class="btn btn-primary" style="border-radius: var(--radius-md) var(--radius-md) 0 0; border-bottom: 3px solid var(--primary-red);">
                🗣️ Feedback
            </a>
        </div>
        
        <!-- Filters -->
        <div class="card" style="margin-bottom: var(--spacing-lg);">
            <form method="GET" action="" style="display: flex; gap: var(--spacing-md); align-items: flex-end;">
                <div class="form-group" style="margin: 0;">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-control" style="min-width: 150px;">
                        <option value="">All Statuses</option>
                        <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="reviewed" <?php echo $statusFilter === 'reviewed' ? 'selected' : ''; ?>>Reviewed</option>
                        <option value="implemented" <?php echo $statusFilter === 'implemented' ? 'selected' : ''; ?>>Implemented</option>
                        <option value="rejected" <?php echo $statusFilter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                    </select>
                </div>
                
                <div class="form-group" style="margin: 0;">
                    <label class="form-label">Type</label>
                    <select name="type" class="form-control" style="min-width: 150px;">
                        <option value="">All Types</option>
                        <option value="request" <?php echo $typeFilter === 'request' ? 'selected' : ''; ?>>Request</option>
                        <option value="bug" <?php echo $typeFilter === 'bug' ? 'selected' : ''; ?>>Bug</option>
                        <option value="improvement" <?php echo $typeFilter === 'improvement' ? 'selected' : ''; ?>>Improvement</option>
                        <option value="other" <?php echo $typeFilter === 'other' ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="feedback.php" class="btn btn-secondary">Reset</a>
            </form>
        </div>
        
        <!-- List -->
        <div class="card">
            <?php if (empty($feedbackList)): ?>
                <p class="text-secondary text-center" style="padding: var(--spacing-xl);">No feedback found matching your criteria.</p>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>User</th>
                                <th>Type</th>
                                <th>Subject/Message</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($feedbackList as $item): ?>
                                <tr>
                                    <td style="white-space: nowrap;"><?php echo date('Y-m-d', strtotime($item['created_at'])); ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($item['username'] ?? 'Unknown'); ?>
                                        <div style="font-size: 0.8rem; color: var(--text-secondary);"><?php echo htmlspecialchars($item['email'] ?? ''); ?></div>
                                    </td>
                                    <td>
                                        <span class="badge" style="background: var(--glass-bg);">
                                            <?php echo ucfirst($item['type']); ?>
                                        </span>
                                    </td>
                                    <td style="max-width: 400px;">
                                        <strong><?php echo htmlspecialchars($item['subject']); ?></strong>
                                        <p style="font-size: 0.9rem; color: var(--text-muted); margin-top: 0.25rem;">
                                            <?php echo nl2br(htmlspecialchars($item['message'])); ?>
                                        </p>
                                    </td>
                                    <td>
                                        <?php
                                        $statusClass = '';
                                        switch($item['status']) {
                                            case 'pending': $statusColor = '#facc15'; break;
                                            case 'reviewed': $statusColor = '#3b82f6'; break;
                                            case 'implemented': $statusColor = '#4ade80'; break;
                                            case 'rejected': $statusColor = '#ef4444'; break;
                                            default: $statusColor = '#9ca3af';
                                        }
                                        ?>
                                        <span class="badge" style="background: <?php echo $statusColor; ?>; color: #000;">
                                            <?php echo ucfirst($item['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <form method="POST" style="display: flex; gap: 0.5rem; align-items: center;">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                                            <select name="status" class="form-control" style="padding: 0.25rem; font-size: 0.8rem; width: auto;" onchange="this.form.submit()">
                                                <option value="pending" <?php echo $item['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="reviewed" <?php echo $item['status'] === 'reviewed' ? 'selected' : ''; ?>>Reviewed</option>
                                                <option value="implemented" <?php echo $item['status'] === 'implemented' ? 'selected' : ''; ?>>Implemented</option>
                                                <option value="rejected" <?php echo $item['status'] === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                            </select>
                                        </form>
                                        <form method="POST" style="margin-top: 0.5rem;" onsubmit="return confirm('Delete this feedback?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger" style="width: 100%;">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    
    <script>
    <?php if ($message): ?>
    toast.<?php echo $messageType; ?>('<?php echo addslashes($message); ?>');
    <?php endif; ?>
    </script>
</body>
</html>
