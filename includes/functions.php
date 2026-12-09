<?php
// AutoCare: барлық беттерге ортақ көмекші функциялар (15-апта: кодты тазалау).
// Бұрын әр бетте бөлек жазылған h(), CSRF және күн тексеру функциялары осында біріктірілді.

if (session_status() === PHP_SESSION_NONE) {
    // Сессия cookie-ін JavaScript оқи алмайды (XSS), басқа сайттан жіберілмейді (CSRF).
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Барлық беттер Алматы уақытымен жұмыс істейді (хостинг серверінің уақыты басқа болуы мүмкін).
date_default_timezone_set('Asia/Almaty');

// HTML-ге қауіпсіз шығару (XSS қорғанысы)
function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// POST мәнін жол ретінде алу (массив жіберілсе бос жол қайтарады)
function postString(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

// GET мәнін жол ретінде алу
function getString(string $key, string $default = ''): string
{
    $value = $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

// CSRF токенін алу (жоқ болса жасау)
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Формаға жасырын CSRF өрісін шығару
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(csrfToken()) . '">';
}

// POST сұранысындағы CSRF токенін тексеру
function csrfIsValid(): bool
{
    $posted = $_POST['csrf_token'] ?? '';
    return is_string($posted) && hash_equals(csrfToken(), $posted);
}

// Күннің нақты күнтізбелік дата екенін тексеру (Y-m-d)
function isValidDate($date): bool
{
    if (!is_string($date) || $date === '') {
        return false;
    }
    $dateObject = DateTime::createFromFormat('!Y-m-d', $date);
    return $dateObject !== false && $dateObject->format('Y-m-d') === $date;
}

// Жұмыс кестесі: аптаның күніне қарай қолжетімді уақыттар
// Дс–Жм 09:00–18:00, Сб 10:00–16:00, Жс демалыс, 13:00 түскі үзіліс.
function allTimeSlots(): array
{
    return ['09:00', '10:00', '11:00', '12:00', '14:00', '15:00', '16:00', '17:00'];
}

function timeSlotsForDate(string $date): array
{
    if (!isValidDate($date)) {
        return [];
    }
    $weekDay = (int)date('N', strtotime($date)); // 1 = дүйсенбі ... 7 = жексенбі

    if ($weekDay === 7) {
        return []; // жексенбі — демалыс
    }
    if ($weekDay === 6) {
        return ['10:00', '11:00', '12:00', '14:00', '15:00']; // сенбі
    }
    return allTimeSlots();
}

// Таңдалған күн мен уақытты толық тексеру. Қате болса мәтін, дұрыс болса бос жол қайтарады.
function validateSlot(string $date, string $time): string
{
    if (!isValidDate($date) || $date < date('Y-m-d')) {
        return 'Күнді дұрыс таңдаңыз. Өткен немесе жарамсыз күнге жазылуға болмайды.';
    }
    $slots = timeSlotsForDate($date);
    if (!$slots) {
        return 'Жексенбі — демалыс күні. Басқа күнді таңдаңыз.';
    }
    if (!in_array($time, $slots, true)) {
        return (int)date('N', strtotime($date)) === 6
            ? 'Сенбі күні 10:00–16:00 аралығында жұмыс істейміз. Басқа уақытты таңдаңыз.'
            : 'Уақытты ұсынылған тізімнен таңдаңыз.';
    }
    if ($date === date('Y-m-d') && $time <= date('H:i')) {
        return 'Бұл уақыт өтіп кетті. Келесі уақытты таңдаңыз.';
    }
    return '';
}

// Бұл уақытқа басқа белсенді жазылу бар ма? (бас тартылғандар есептелмейді)
function slotIsTaken(PDO $pdo, string $date, string $time, int $exceptId = 0): bool
{
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM appointments
        WHERE appointment_date = ?
          AND appointment_time = ?
          AND status <> 'cancelled'
          AND id <> ?
    ");
    $stmt->execute([$date, $time . ':00', $exceptId]);
    return (int)$stmt->fetchColumn() > 0;
}

// Жазылу мәртебесінің қазақша атауы
function statusLabel(string $status): string
{
    $labels = [
        'pending'     => 'Күтуде',
        'confirmed'   => 'Расталды',
        'in_progress' => 'Орындалуда',
        'completed'   => 'Аяқталды',
        'cancelled'   => 'Бас тартылды',
    ];
    return $labels[$status] ?? $status;
}

// Қызмет санатының қазақша атауы
function categoryLabel(string $category): string
{
    $labels = [
        'diagnostic'  => 'Диагностика',
        'maintenance' => 'Техникалық қызмет',
        'repair'      => 'Жөндеу',
    ];
    return $labels[$category] ?? $category;
}

// Клиент өзгерте/жоя алатын мәртебелер (жұмыс басталғаннан кейін өзгертуге болмайды)
function canClientChange(string $status): bool
{
    return in_array($status, ['pending', 'confirmed'], true);
}
