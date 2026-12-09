<?php
$pageTitle = 'Жазылу';
$activePage = 'booking';

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

$userId = (int)$_SESSION['user_id'];
$error = '';

// Белсенді қызметтер
$serviceRows = $pdo->query("
    SELECT id, service_name, base_price
    FROM services
    WHERE is_active = 1
    ORDER BY service_name ASC
")->fetchAll();

// Пайдаланушының бұрын тіркелген көліктері (15-апта: көлік қайталанбауы үшін)
$vehiclesStmt = $pdo->prepare("
    SELECT id, make, model, plate_number
    FROM vehicles
    WHERE user_id = ?
    ORDER BY created_at DESC
");
$vehiclesStmt->execute([$userId]);
$myVehicles = $vehiclesStmt->fetchAll();

// Қызметтер бетінен келген қызмет атауы
$selectedService = getString('service');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!csrfIsValid()) {
        http_response_code(403);
        exit('Қауіпсіздік тексерісінен өту мүмкін болмады. Бетті жаңартып көріңіз.');
    }

    $vehicleChoice = postString('vehicle_id');   // 'new' немесе көлік ID
    $make  = postString('car_make');
    $model = postString('car_model');
    $plate = mb_strtoupper(postString('plate_number'));
    $date  = postString('date');
    $time  = postString('time');
    $notes = postString('notes');

    $serviceId = filter_var($_POST['service_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $useExistingVehicle = $vehicleChoice !== '' && $vehicleChoice !== 'new';

    if (!$serviceId || $date === '' || $time === '') {
        $error = 'Барлық міндетті өрісті толтырыңыз.';

    } elseif (!$useExistingVehicle && ($make === '' || $model === '')) {
        $error = 'Көлік маркасы мен моделін енгізіңіз.';

    } elseif (mb_strlen($make) > 80 || mb_strlen($model) > 80) {
        $error = 'Көлік маркасы мен моделі 80 таңбадан аспауы керек.';

    } elseif ($plate !== '' && !preg_match('/^[0-9A-ZА-ЯӘҒҚҢӨҰҮҺІ\s\-]{4,20}$/u', $plate)) {
        $error = 'Мемлекеттік нөмірді дұрыс енгізіңіз (мысалы: 123ABC02).';

    } elseif (mb_strlen($notes) > 1000) {
        $error = 'Қосымша түсініктеме 1000 таңбадан аспауы керек.';

    } elseif (($slotError = validateSlot($date, $time)) !== '') {
        $error = $slotError;

    } else {
        // Қызметтің бар және белсенді екенін тексеру
        $serviceCheck = $pdo->prepare('SELECT id FROM services WHERE id = ? AND is_active = 1');
        $serviceCheck->execute([$serviceId]);

        // Таңдалған көліктің осы пайдаланушыға тиесілі екенін тексеру
        $vehicleId = 0;
        if ($useExistingVehicle) {
            $vehicleCheck = $pdo->prepare('SELECT id FROM vehicles WHERE id = ? AND user_id = ?');
            $vehicleCheck->execute([(int)$vehicleChoice, $userId]);
            $vehicleId = (int)$vehicleCheck->fetchColumn();
        }

        if (!$serviceCheck->fetch()) {
            $error = 'Таңдалған қызмет табылмады немесе қазір қолжетімсіз.';

        } elseif ($useExistingVehicle && !$vehicleId) {
            $error = 'Таңдалған көлік табылмады.';

        } elseif (slotIsTaken($pdo, $date, $time)) {
            $error = 'Бұл күні ' . $time . ' уақыты бос емес. Басқа уақытты таңдаңыз.';

        } else {
            try {
                $pdo->beginTransaction();

                if (!$vehicleId) {
                    // Дәл осындай көлік бұрын енгізілген болса, жаңасын қоспаймыз
                    $sameVehicle = $pdo->prepare("
                        SELECT id FROM vehicles
                        WHERE user_id = ? AND LOWER(make) = LOWER(?) AND LOWER(model) = LOWER(?)
                          AND COALESCE(plate_number, '') = ?
                        LIMIT 1
                    ");
                    $sameVehicle->execute([$userId, $make, $model, $plate]);
                    $vehicleId = (int)$sameVehicle->fetchColumn();
                }

                if (!$vehicleId) {
                    $vehicleStmt = $pdo->prepare("
                        INSERT INTO vehicles (user_id, make, model, plate_number)
                        VALUES (?, ?, ?, ?)
                    ");
                    $vehicleStmt->execute([$userId, $make, $model, $plate !== '' ? $plate : null]);
                    $vehicleId = (int)$pdo->lastInsertId();
                }

                $appointmentStmt = $pdo->prepare("
                    INSERT INTO appointments
                        (user_id, vehicle_id, service_id, appointment_date, appointment_time, notes)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $appointmentStmt->execute([
                    $userId, $vehicleId, $serviceId, $date, $time, $notes !== '' ? $notes : null
                ]);
                $appointmentId = (int)$pdo->lastInsertId();

                $pdo->commit();

                // Post/Redirect/Get: бетті жаңартқанда өтінім қайта жіберілмейді
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $_SESSION['flash_success'] = 'Өтінім сәтті сақталды! Жазылу нөмірі: ' . $appointmentId;
                header('Location: appointments.php');
                exit;

            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log($e->getMessage());
                $error = 'Өтінімді сақтау кезінде қате пайда болды. Қайталап көріңіз.';
            }
        }
    }
}

$postedServiceId = filter_var($_POST['service_id'] ?? null, FILTER_VALIDATE_INT);
$postedVehicle = postString('vehicle_id') ?: ($myVehicles ? (string)$myVehicles[0]['id'] : 'new');

require_once __DIR__ . '/includes/header.php';
?>

<main class="page-main">

<section class="page-hero compact-hero">
    <div class="eyebrow">AUTOCARE / ОНЛАЙН ЖАЗЫЛУ</div>
    <h1>Қызметке <span>жазылыңыз.</span></h1>
    <p>Көлігіңізді таңдап, қызмет пен ыңғайлы уақытты белгілеңіз.</p>
</section>

<section class="booking-layout">

    <form class="form-panel" method="POST" action="booking.php" id="bookingForm">

        <?= csrfField() ?>

        <div class="form-heading">
            <div>
                <span class="step-label">01 / МӘЛІМЕТТЕР</span>
                <h2>Жазылу формасы</h2>
            </div>
            <span class="form-badge">● Онлайн өтінім</span>
        </div>

        <?php if ($error): ?>
            <div class="notice notice-error"><?= h($error) ?></div>
        <?php endif; ?>

        <div class="form-grid">

            <?php if ($myVehicles): ?>
            <label class="wide-field">
                Көлік
                <select name="vehicle_id" id="vehicleSelect">
                    <?php foreach ($myVehicles as $v): ?>
                        <option value="<?= (int)$v['id'] ?>" <?= $postedVehicle === (string)$v['id'] ? 'selected' : '' ?>>
                            <?= h($v['make'] . ' ' . $v['model'] . ($v['plate_number'] ? ' · ' . $v['plate_number'] : '')) ?>
                        </option>
                    <?php endforeach; ?>
                    <option value="new" <?= $postedVehicle === 'new' ? 'selected' : '' ?>>+ Жаңа көлік қосу</option>
                </select>
            </label>
            <?php else: ?>
                <input type="hidden" name="vehicle_id" value="new">
            <?php endif; ?>

            <div class="form-grid wide-field new-vehicle-fields" id="newVehicleFields">
                <label>
                    Көлік маркасы
                    <input name="car_make" type="text" placeholder="Toyota, Hyundai..." maxlength="80"
                           value="<?= h($_POST['car_make'] ?? '') ?>">
                </label>

                <label>
                    Көлік моделі
                    <input name="car_model" type="text" placeholder="Camry, Elantra..." maxlength="80"
                           value="<?= h($_POST['car_model'] ?? '') ?>">
                </label>

                <label class="wide-field">
                    Мемлекеттік нөмірі <span class="optional">(міндетті емес)</span>
                    <input name="plate_number" type="text" placeholder="123ABC02" maxlength="20"
                           value="<?= h($_POST['plate_number'] ?? '') ?>">
                </label>
            </div>

            <label class="wide-field">
                Қажетті қызмет
                <select name="service_id" required>
                    <option value="">Қызметті таңдаңыз</option>
                    <?php foreach ($serviceRows as $row): ?>
                        <option value="<?= (int)$row['id'] ?>"
                            <?= ($postedServiceId
                                    ? (int)$postedServiceId === (int)$row['id']
                                    : $selectedService === $row['service_name']) ? 'selected' : '' ?>>
                            <?= h($row['service_name']) ?> — <?= number_format((float)$row['base_price'], 0, ',', ' ') ?> ₸ бастап
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>
                Күні
                <input name="date" id="bookingDate" type="date" min="<?= date('Y-m-d') ?>"
                       max="<?= date('Y-m-d', strtotime('+60 days')) ?>" required
                       value="<?= h($_POST['date'] ?? '') ?>">
            </label>

            <label>
                Уақыты
                <select name="time" id="bookingTime" required>
                    <option value="">Уақытты таңдаңыз</option>
                    <?php foreach (allTimeSlots() as $t): ?>
                        <option value="<?= h($t) ?>" <?= (($_POST['time'] ?? '') === $t) ? 'selected' : '' ?>><?= h($t) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <p class="field-hint wide-field" id="dateHint">Жексенбі — демалыс. Сенбі күні 10:00–16:00.</p>

            <label class="wide-field">
                Қосымша түсініктеме <span class="optional">(міндетті емес)</span>
                <textarea name="notes" rows="3" maxlength="1000"
                          placeholder="Көліктегі мәселені қысқаша сипаттаңыз..."><?= h($_POST['notes'] ?? '') ?></textarea>
            </label>

        </div>

        <label class="check-row">
            <input type="checkbox" required>
            <span>Енгізілген мәліметтердің дұрыстығын растаймын.</span>
        </label>

        <button class="button button-primary full-button" type="submit">
            Өтінімді жіберу <span>→</span>
        </button>

    </form>

    <aside class="booking-aside">

        <div class="aside-dark">
            <span class="aside-icon">◷</span>
            <span class="step-label">БІЗДІҢ ЖҰМЫС УАҚЫТЫ</span>
            <h3>Көлігіңізге<br>уақыт табамыз.</h3>
            <p>Қызмет көрсету уақытын алдын ала таңдап, кезекте күтуді азайтыңыз.</p>

            <div class="hours-row"><span>Дүйсенбі – Жұма</span><strong>09:00 – 18:00</strong></div>
            <div class="hours-row"><span>Сенбі</span><strong>10:00 – 16:00</strong></div>
            <div class="hours-row"><span>Жексенбі</span><strong>Демалыс</strong></div>
        </div>

        <div class="aside-contact">
            <span class="contact-symbol">✆</span>
            <div>
                <small>СҰРАҚТАРЫҢЫЗ БАР МА?</small>
                <strong>+7 (700) 123-45-67</strong>
                <p>Оқу жобасының демо нөмірі</p>
            </div>
        </div>

    </aside>

</section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
