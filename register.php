<?php
$pageTitle = 'Тіркелу';
$activePage = 'register';

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/config/database.php';

// Жүйеге кіріп қойған пайдаланушыны жеке кабинетке жіберу
if (isset($_SESSION['user_id'])) {
    header('Location: appointments.php');
    exit;
}

$error = '';
$name = $email = $phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = postString('name');
    $email = postString('email');
    $phone = postString('phone');
    $password = $_POST['password'] ?? '';
    $password = is_string($password) ? $password : '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';
    $phoneDigits = preg_replace('/\D/', '', $phone);

    if (!csrfIsValid()) {
        $error = 'Қауіпсіздік тексерісінен өту мүмкін болмады. Бетті жаңартып көріңіз.';
    } elseif ($name === '' || $email === '' || $phone === '' || $password === '') {
        $error = 'Барлық өрісті толтырыңыз.';
    } elseif (mb_strlen($name) < 3 || mb_strlen($name) > 120) {
        $error = 'Аты-жөні 3–120 таңбадан тұруы керек.';
    } elseif (!preg_match("/^[\p{L}\s.'’\-]+$/u", $name)) {
        $error = 'Аты-жөнінде тек әріптер болуы керек.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        $error = 'Email мекенжайын дұрыс енгізіңіз.';
    } elseif (!preg_match('/^\+?[0-9\s()\-]{10,25}$/', $phone)
              || strlen($phoneDigits) < 10 || strlen($phoneDigits) > 15) {
        $error = 'Телефон нөмірінің форматын тексеріңіз.';
    } elseif (strlen($password) < 8 || !preg_match('/\d/', $password) || !preg_match('/\p{L}/u', $password)) {
        $error = 'Құпиясөз кемінде 8 таңба, әріп пен сан болуы керек.';
    } elseif (!is_string($passwordConfirm) || $password !== $passwordConfirm) {
        $error = 'Құпиясөздер сәйкес келмейді.';
    } else {
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $check->execute([$email]);

        if ($check->fetch()) {
            $error = 'Бұл email бұрын тіркелген.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $insert = $pdo->prepare('INSERT INTO users (full_name, email, phone, password_hash) VALUES (?, ?, ?, ?)');
            $insert->execute([$name, $email, $phone, $hash]);

            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$pdo->lastInsertId();
            $_SESSION['user_name'] = $name;
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            header('Location: booking.php');
            exit;
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<main class="auth-main">
  <div class="auth-decoration"><span class="auth-orbit orbit-one"></span><span class="auth-orbit orbit-two"></span><div class="auth-mark">A</div><p>AutoCare қауымдастығына<br><strong>қосылыңыз.</strong></p><span class="auth-small">ҚАРАПАЙЫМ · ЫҢҒАЙЛЫ · СЕНІМДІ</span></div>
  <section class="auth-panel">
    <span class="step-label">ЖАҢА АККАУНТ</span><h1>Тіркелу <span>формасы</span></h1>
    <p class="auth-subtitle">Жеке кабинет ашу үшін мәліметтерді енгізіңіз.</p>
    <?php if ($error): ?><div class="notice notice-error"><?= h($error) ?></div><?php endif; ?>
    <form class="auth-form" method="POST" action="register.php">
      <?= csrfField() ?>
      <label>Аты-жөніңіз<input type="text" name="name" placeholder="Аты-жөніңіз" required minlength="3" maxlength="120" value="<?= h($name) ?>"></label>
      <label>Email мекенжайы<input type="email" name="email" placeholder="name@example.com" required maxlength="150" value="<?= h($email) ?>"></label>
      <label>Телефон нөмірі<input type="tel" name="phone" placeholder="+7 7XX XXX XX XX" required maxlength="25" pattern="[\+]?[0-9\s\-\(\)]{10,25}" value="<?= h($phone) ?>"></label>
      <label>Құпиясөз<input type="password" name="password" placeholder="Кемінде 8 таңба, әріп пен сан" required minlength="8"></label>
      <label>Құпиясөзді қайталаңыз<input type="password" name="password_confirm" placeholder="Құпиясөзді қайта енгізіңіз" required minlength="8"></label>
      <button class="button button-primary full-button" type="submit">Аккаунт ашу <span>→</span></button>
    </form>
    <p class="auth-switch">Аккаунтыңыз бар ма? <a href="login.php">Жүйеге кіру</a></p>
    <a class="back-link" href="index.php">← Басты бетке оралу</a>
  </section>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
