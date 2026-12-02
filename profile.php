
<?php
$pageTitle = 'Менің профилім';
$activePage = 'profile';

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

$userId = (int) $_SESSION['user_id'];
$error = '';
$success = '';

// CSRF қорғанысы
if (empty($_SESSION['profile_csrf'])) {
    $_SESSION['profile_csrf'] = bin2hex(random_bytes(32));
}

// XSS қорғанысы
function profileEscape($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Пайдаланушы мәліметтерін алу
$stmt = $pdo->prepare(
    "SELECT id, full_name, email, phone, created_at
     FROM users
     WHERE id = ?"
);

$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    $_SESSION = [];
    session_destroy();
    header('Location: login.php');
    exit;
}

// Профильді өзгерту
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    $name = isset($_POST['full_name'])
        && is_string($_POST['full_name'])
        ? trim($_POST['full_name']) : '';

    $phone = isset($_POST['phone'])
        && is_string($_POST['phone'])
        ? trim($_POST['phone']) : '';

    $phoneDigits = preg_replace('/\D/', '', $phone);

    // Қауіпсіздік пен валидация
    if (!is_string($token) ||
        !hash_equals($_SESSION['profile_csrf'], $token)) {

        $error = 'Қауіпсіздік қатесі. Бетті жаңартыңыз.';

    } elseif (mb_strlen($name) < 3 ||
              mb_strlen($name) > 120) {

        $error = 'Аты-жөні 3-120 таңбадан тұруы керек.';

    } elseif (!preg_match("/^[\p{L}\s.'’\-]+$/u", $name)) {

        $error = 'Аты-жөніңізді дұрыс енгізіңіз.';

    } elseif (!preg_match('/^\+?[0-9\s()\-]+$/', $phone)
              || strlen($phoneDigits) < 10
              || strlen($phoneDigits) > 15
              || strlen($phone) > 25) {

        $error = 'Телефон нөмірін дұрыс енгізіңіз.';

    } else {

        // SQL инъекциясынан қорғану
        $update = $pdo->prepare(
            "UPDATE users
             SET full_name = ?, phone = ?
             WHERE id = ?"
        );

        $update->execute([
            $name,
            $phone,
            $userId
        ]);

        $_SESSION['user_name'] = $name;

        $_SESSION['profile_success'] =
            'Жеке мәліметтер сәтті сақталды!';

        $_SESSION['profile_csrf'] =
            bin2hex(random_bytes(32));

        header('Location: profile.php');
        exit;
    }
}

// Сәтті сақталғаны туралы хабарлама
if (isset($_SESSION['profile_success'])) {
    $success = $_SESSION['profile_success'];
    unset($_SESSION['profile_success']);
}

// Жазылулар саны
$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM appointments
     WHERE user_id = ?"
);

$stmt->execute([$userId]);
$totalAppointments = (int) $stmt->fetchColumn();

// Көліктер саны
$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM vehicles
     WHERE user_id = ?"
);

$stmt->execute([$userId]);
$totalVehicles = (int) $stmt->fetchColumn();

// Аяқталған қызметтер саны
$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM appointments
     WHERE user_id = ? AND status = 'completed'"
);

$stmt->execute([$userId]);
$totalCompleted = (int) $stmt->fetchColumn();

require_once __DIR__ . '/includes/header.php';
?>

<main class="profile-main">

    <div class="profile-heading">
        <span class="step-label">
            AUTOCARE / ЖЕКЕ КАБИНЕТ
        </span>

        <h1>Менің <span>профилім</span></h1>

        <p>
            Жеке мәліметтеріңізді және автосервиске
            жазылуларыңызды басқарыңыз.
        </p>
    </div>

    <div class="profile-stats-grid">

        <div class="profile-stat-card">
            <span>Барлық жазылулар</span>
            <strong><?= $totalAppointments ?></strong>
            <small>Менің өтінімдерім</small>
        </div>

        <div class="profile-stat-card">
            <span>Менің көліктерім</span>
            <strong><?= $totalVehicles ?></strong>
            <small>Тіркелген көліктер</small>
        </div>

        <div class="profile-stat-card">
            <span>Аяқталған қызметтер</span>
            <strong><?= $totalCompleted ?></strong>
            <small>Орындалған жұмыстар</small>
        </div>

    </div>

    <div class="profile-grid">

        <section class="profile-user-card">

            <div class="profile-avatar">
                <?= profileEscape(
                    mb_strtoupper(
                        mb_substr($user['full_name'], 0, 1)
                    )
                ) ?>
            </div>

            <h2>
                <?= profileEscape($user['full_name']) ?>
            </h2>

            <p class="profile-email">
                <?= profileEscape($user['email']) ?>
            </p>

            <span class="profile-status">
                ● Белсенді пайдаланушы
            </span>

            <div class="profile-info-row">
                <span>Аккаунт түрі</span>
                <strong>Клиент</strong>
            </div>

            <div class="profile-info-row">
                <span>Тіркелген күні</span>
                <strong>
                    <?= date(
                        'd.m.Y',
                        strtotime($user['created_at'])
                    ) ?>
                </strong>
            </div>

            <a href="appointments.php"
               class="button button-primary full-button">
                Менің жазылуларым →
            </a>

            <a href="logout.php"
               class="profile-logout">
                Жүйеден шығу
            </a>

        </section>

        <section class="profile-edit-card">

            <span class="step-label">
                АККАУНТ БАПТАУЛАРЫ
            </span>

            <h2>Жеке мәліметтер</h2>

            <p>
                Аты-жөніңізді және байланыс
                нөміріңізді өзгерте аласыз.
            </p>

            <?php if ($error): ?>

                <div class="profile-error">
                    <?= profileEscape($error) ?>
                </div>

            <?php endif; ?>

            <?php if ($success): ?>

                <div class="profile-success">
                    <?= profileEscape($success) ?>
                </div>

            <?php endif; ?>

            <form method="POST" class="auth-form">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= profileEscape(
                           $_SESSION['profile_csrf']
                       ) ?>">

                <label>
                    Аты-жөні

                    <input type="text"
                           name="full_name"
                           minlength="3"
                           maxlength="120"
                           required
                           value="<?= profileEscape(
                               $user['full_name']
                           ) ?>">
                </label>

                <label>
                    Электрондық пошта

                    <input type="email"
                           readonly
                           value="<?= profileEscape(
                               $user['email']
                           ) ?>">
                </label>

                <label>
                    Телефон нөмірі

                    <input type="tel"
                           name="phone"
                           maxlength="25"
                           required
                           value="<?= profileEscape(
                               $user['phone']
                           ) ?>">
                </label>

                <button type="submit"
                        class="button button-primary full-button">
                    Өзгерістерді сақтау →
                </button>

            </form>

            <div class="profile-security">
                <strong>Қауіпсіздік</strong>
                <p>
                    Жеке мәліметтеріңіз қорғалған.
                    Өзгерістер тек сіздің аккаунтыңызға
                    енгізіледі.
                </p>
            </div>

        </section>

    </div>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
