<?php
require_once 'config/config.php';
require_once 'classes/Database.php';
require_once 'classes/User.php';
require_once 'classes/Feedback.php';

$user = new User();

if (!$user->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$feedbackClass = new Feedback();
$currentUserId = $user->getCurrentUserId();

$error = '';
$success = '';

$type = '';
$subject = '';
$message = '';
$isAnonymous = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = trim($_POST['type'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $isAnonymous = isset($_POST['anonymous']);

    if ($type === '' || $subject === '') {
        $error = 'Please select a feedback type and enter a subject.';
    } else {
        $userId = $isAnonymous ? null : $currentUserId;

        $result = $feedbackClass->submitFeedback(
            $userId,
            $type,
            $subject,
            $message
        );

        if ($result === true) {
            $success = 'Thanks! Your feedback has been submitted.';
            $type = $subject = $message = '';
            $isAnonymous = false;
        } else {
            $error = is_string($result) ? $result : 'Submission failed. Try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Feedback – <?php echo SITE_NAME; ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" href="assets/img/favicon.png">
<link rel="stylesheet" href="assets/css/style.css?v=<?php echo CSS_VERSION; ?>">
</head>
<body>

<?php include 'includes/header.php'; ?>

<div class="feedback-page mt-page">
<div class="container">

<div class="feedback-hero">
    <h1>Send Feedback</h1>
    <p>Your voice shapes the platform.</p>
</div>

<?php if ($error): ?>
<div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if ($success): ?>
<div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>

<div class="feedback-card">
<form method="POST" id="feedbackForm" novalidate>

<!-- TYPE -->
<div class="form-group">
<label class="form-label">Feedback type</label>

<input type="hidden" name="type" id="feedbackType"
       value="<?php echo htmlspecialchars($type); ?>">

<div class="feedback-tabs">
    <button type="button" data-type="bug">🐛 Bug</button>
    <button type="button" data-type="feature">💡 Feature</button>
    <button type="button" data-type="content">🎬 Content</button>
    <button type="button" data-type="general">💬 General</button>
    <button type="button" data-type="complaint">⚠️ Complaint</button>
</div>

<p class="feedback-hint error" id="typeError" style="display:none;">
    Please select a feedback type.
</p>
<p class="feedback-hint" id="feedbackHint">
    Select a category to continue.
</p>
</div>

<!-- SUBJECT -->
<div class="form-group">
<label class="form-label">Subject</label>

<input type="text"
       name="subject"
       id="subjectInput"
       class="form-control"
       maxlength="50"
       placeholder="Short summary"
       value="<?php echo htmlspecialchars($subject); ?>"
       required>

<div class="char-counter">
    <span id="charCount">0</span>/50
</div>
</div>

<!-- MESSAGE -->
<div class="form-group">
<label class="form-label">
    Details <span class="muted">(optional)</span>
</label>

<textarea name="message"
          class="form-control"
          rows="6"
          placeholder="Add context if you want."><?php
    echo htmlspecialchars($message);
?></textarea>
</div>

<!-- ANONYMOUS -->
<div class="form-group checkbox-group">
<label>
    <input type="checkbox" name="anonymous"
           <?php if ($isAnonymous) echo 'checked'; ?> style="color: var(--primary-red);">
    Submit anonymously
</label>
<p class="feedback-hint">
    Your account won’t be attached to this feedback.
</p>
</div>

<button type="submit" class="btn btn-primary btn-lg btn-block">
Submit Feedback
</button>

</form>
</div>

<div class="feedback-footer">
<p>
Prefer email?
<a href="mailto:support@vubo.com" style="color: var(--primary-red);">support@vubo.com</a>
</p>
</div>

</div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const tabs = document.querySelectorAll('.feedback-tabs button');
    const typeInput = document.getElementById('feedbackType');
    const hint = document.getElementById('feedbackHint');
    const typeError = document.getElementById('typeError');
    const form = document.getElementById('feedbackForm');

    const subjectInput = document.getElementById('subjectInput');
    const charCount = document.getElementById('charCount');

    const hints = {
        bug: 'Describe what went wrong.',
        feature: 'Explain what you’d like added.',
        content: 'Request a movie or series.',
        general: 'Share any thoughts.',
        complaint: 'Describe the issue clearly.'
    };

    function activate(type) {
        tabs.forEach(btn =>
            btn.classList.toggle('active', btn.dataset.type === type)
        );
        typeInput.value = type;
        typeError.style.display = 'none';
        hint.textContent = hints[type] || '';
    }

    tabs.forEach(btn => {
        btn.addEventListener('click', () => activate(btn.dataset.type));
    });

    if (typeInput.value) activate(typeInput.value);

    // Subject character counter
    function updateCounter() {
        charCount.textContent = subjectInput.value.length;
    }
    subjectInput.addEventListener('input', updateCounter);
    updateCounter();

    // Prevent submit without type
    form.addEventListener('submit', e => {
        if (!typeInput.value) {
            e.preventDefault();
            typeError.style.display = 'block';
            typeError.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });
});
</script>

<style>
.char-counter {
    font-size: 0.8rem;
    text-align: right;
    color: var(--text-secondary);
    margin-top: 4px;
}

.checkbox-group {
    margin-top: 1rem;
}

.checkbox-group label {
    cursor: pointer;
}

.feedback-hint.error {
    color: var(--primary-red);
}
/* ===== Layout ===== */
.feedback-hero {
    text-align: center;
    max-width: 600px;
    margin: 0 auto 2.5rem;
}

.feedback-card {
    max-width: 720px;
    margin: 0 auto;
    background: var(--card-bg);
    padding: 2rem;
    border-radius: var(--radius-lg);
}

.feedback-footer {
    text-align: center;
    margin-top: 3rem;
}

/* ===== Tabs ===== */
.feedback-tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 0.6rem;
    margin-top: 0.5rem;
}

.feedback-tabs button:hover {
    opacity: 0.8;
    cursor: pointer;
    transition: all 0.2s ease;
    transform: scale(1.02);
    box-shadow: 0 0 0 2px var(--primary-red);
}

.feedback-tabs button {
    background: #111;
    border: 1px solid #333;
    color: #aaa;
    padding: 0.55rem 1rem;
    border-radius: 999px;
    cursor: pointer;
    font-size: 0.85rem;
    transition: all 0.2s ease;
}

.feedback-tabs button.active {
    background: var(--primary-red);
    border-color: var(--primary-red);
    color: #fff;
}

.feedback-hint {
    margin-top: 0.6rem;
    font-size: 0.85rem;
    color: var(--text-secondary);
}

/* ===== Alerts ===== */
.alert {
    max-width: 720px;
    margin: 0 auto 1.5rem;
    padding: 1rem;
    border-radius: var(--radius-md);
}

.alert-error {
    background: rgba(229, 9, 20, 0.15);
    border: 1px solid var(--primary-red);
}

.alert-success {
    background: rgba(76, 175, 80, 0.15);
    border: 1px solid #4caf50;
}

/* ===== Form ===== */
.btn-block {
    width: 100%;
    margin-top: 1.2rem;
}
</style>

</body>
</html>
