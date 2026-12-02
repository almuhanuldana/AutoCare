
<?php
$pageTitle = 'Менің профилім';
$activePage = 'profile';

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

$userId = (int) $_SESSION['user_id'];
$error = '';
$success = '';

if (empty($_SESSION['profile_csrf'])) {
    $_SESSION['profile_csrf'] = bin2hex(random_bytes(32));
}

// Пайдаланушының мәліметтерін алу
$stmt = $pdo->prepare(
    'SELECT id, full_name, email, phone, created_at
     FROM users WHERE id = ?'
);
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// Профильді жаңарту
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';
    $name = trim((string) ($_POST['full_name'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));

    if (!is_string($token) ||
        !hash_equals($_SESSION['profile_csrf'], $token)) {

        $error = 'Қауіпсіздік тексерісінен өтпеді.';

    } elseif (mb_strlen($name) < 3 ||
              mb_strlen($name) > 120) {

        $error = 'Аты-жөні 3-120 таңба болуы керек.';

    } elseif (!preg_match('/^\+?[0-9\s()\-]{10,18}$/', $phone)
              || strlen(preg_replace('/\D/', '', $phone)) < 10) {

        $error = 'Телефон нөмірін дұрыс енгізіңіз.';

    } else {

        $update = $pdo->prepare(
            'UPDATE users
             SET full_name = ?, phone = ?
             WHERE id = ?'
        );

        $update->execute([$name, $phone, $userId]);

        $_SESSION['user_name'] = $name;
        $_SESSION['profile_success'] = 'Мәліметтер сәтті сақталды!';
        $_SESSION['profile_csrf'] = bin2hex(random_bytes(32));

        header('Location: profile.php');
        exit;
    }
}

if (isset($_SESSION['profile_success'])) {
    $success = $_SESSION['profile_success'];
    unset($_SESSION['profile_success']);
}

// Жазылулар саны
$count = $pdo->prepare(
    'SELECT COUNT(*) FROM appointments WHERE user_id = ?'
);
$count->execute([$userId]);
$totalAppointments = $count->fetchColumn();

// Көліктер саны
$count = $pdo->prepare(
    'SELECT COUNT(*) FROM vehicles WHERE user_id = ?'
);
$count->execute([$userId]);
$totalVehicles = $count->fetchColumn();

require_once __DIR__ . '/includes/header.php';
?>

<main class="profile-main">

    <div class="profile-heading">
        <span class="step-label">ЖЕКЕ КАБИНЕТ</span>
        <h1>Менің профилім</h1>
        <p>Жеке мәліметтеріңізді басқарыңыз.</p>
    </div>

    <div class="profile-grid">

        <section class="profile-card">

            <div class="profile-avatar">
                <?= htmlspecialchars(
                    mb_substr($user['full_name'], 0, 1),
                    ENT_QUOTES, 'UTF-8'
                ) ?>
            </div>

            <h2>
                <?= htmlspecialchars(
                    $user['full_name'],
                    ENT_QUOTES, 'UTF-8'
                ) ?>
            </h2>

            <span class="profile-status">
                AutoCare пайдаланушысы
            </span>

            <div class="profile-stat">
                <span>Менің жазылуларым</span>
                <strong><?= (int) $totalAppointments ?></strong>
            </div>

            <div class="profile-stat">
                <span>Менің көліктерім</span>
                <strong><?= (int) $totalVehicles ?></strong>
            </div>

            <div class="profile-stat">
                <span>Тіркелген күні</span>
                <strong>
                    <?= date('d.m.Y', strtotime($user['created_at'])) ?>
                </strong>
            </div>

            <a href="appointments.php"
               class="button button-primary full-button">
                Менің жазылуларым →
            </a>

        </section>

        <section class="profile-card profile-edit">

            <h2>Жеке мәліметтер</h2>
            <p>Аты-жөніңіз бен телефон нөміріңізді өзгерте аласыз.</p>

            <?php if ($error): ?>
                <div class="profile-error">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="profile-success">
                    <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="auth-form">

                <input type="hidden" name="csrf_token"
                    value="<?= htmlspecialchars(
                        $_SESSION['profile_csrf'],
                        ENT_QUOTES, 'UTF-8'
                    ) ?>">

                <label>
                    Аты-жөні
                    <input type="text"
                           name="full_name"
                           required
                           minlength="3"
                           maxlength="120"
                           value="<?= htmlspecialchars(
                               $user['full_name'],
                               ENT_QUOTES, 'UTF-8'
                           ) ?>">
                </label>

                <label>
                    Email
                    <input type="email"
                           readonly
                           value="<?= htmlspecialchars(
                               $user['email'],
                               ENT_QUOTES, 'UTF-8'
                           ) ?>">
                </label>

                <label>
                    Телефон нөмірі
                    <input type="tel"
                           name="phone"
                           required
                           maxlength="19"
                           value="<?= htmlspecialchars(
                               $user['phone'],
                               ENT_QUOTES, 'UTF-8'
                           ) ?>">
                </label>

                <button type="submit"
                        class="button button-primary full-button">
                    Өзгерістерді сақтау →
                </button>

            </form>

        </section>

    </div>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
