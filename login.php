<?php
$pageTitle = 'Жүйеге кіру';
$activePage = 'login';

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/config/database.php';

// Жүйеге кіріп қойған пайдаланушыны жеке кабинетке жіберу
if (isset($_SESSION['user_id'])) {
    header('Location: appointments.php');
    exit;
}

// Құпиясөзді таңдап табудан қорғау: 5 сәтсіз әрекеттен кейін 5 минут күту
const MAX_LOGIN_ATTEMPTS = 5;
const LOCK_SECONDS = 300;

$error = '';
$email = '';

$lockedUntil = $_SESSION['login_locked_until'] ?? 0;
if ($lockedUntil > time()) {
    $minutes = (int)ceil(($lockedUntil - time()) / 60);
    $error = "Тым көп сәтсіз әрекет жасалды. {$minutes} минуттан кейін қайталап көріңіз.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === '') {
    $email = postString('email');
    $password = $_POST['password'] ?? '';

    if (!csrfIsValid()) {
        $error = 'Қауіпсіздік тексерісінен өту мүмкін болмады. Бетті жаңартып көріңіз.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || !is_string($password) || $password === '') {
        $error = 'Email мен құпиясөзді дұрыс енгізіңіз.';
    } else {
        $stmt = $pdo->prepare('SELECT id, full_name, password_hash FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            unset($_SESSION['login_attempts'], $_SESSION['login_locked_until']);
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            header('Location: appointments.php');
            exit;
        }

        $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
        if ($_SESSION['login_attempts'] >= MAX_LOGIN_ATTEMPTS) {
            $_SESSION['login_locked_until'] = time() + LOCK_SECONDS;
            $_SESSION['login_attempts'] = 0;
            $error = 'Тым көп сәтсіз әрекет жасалды. 5 минуттан кейін қайталап көріңіз.';
        } else {
            $error = 'Email немесе құпиясөз қате.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<main class="auth-main">
  <div class="auth-decoration"><span class="auth-orbit orbit-one"></span><span class="auth-orbit orbit-two"></span><div class="auth-mark">A</div><p>Көлігіңізге күтім жасау<br><strong>осы жерден басталады.</strong></p><span class="auth-small">AUTOCARE · SMART SERVICE</span></div>
  <section class="auth-panel">
    <span class="step-label">ҚАЙТА ҚОШ КЕЛДІҢІЗ</span><h1>Аккаунтқа <span>кіру</span></h1>
    <p class="auth-subtitle">Жазылуларыңызды басқару үшін жүйеге кіріңіз.</p>
    <?php if ($error): ?><div class="notice notice-error"><?= h($error) ?></div><?php endif; ?>
    <form class="auth-form" method="POST" action="login.php">
      <?= csrfField() ?>
      <label>Email мекенжайы<input type="email" name="email" placeholder="name@example.com" required maxlength="150" value="<?= h($email) ?>"></label>
      <label>Құпиясөз<input type="password" name="password" placeholder="Құпиясөзіңіз" required></label>
      <button class="button button-primary full-button" type="submit">Кіру <span>→</span></button>
    </form>
    <p class="auth-switch">Аккаунтыңыз жоқ па? <a href="register.php">Тіркелу</a></p>
    <a class="back-link" href="index.php">← Басты бетке оралу</a>
  </section>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
