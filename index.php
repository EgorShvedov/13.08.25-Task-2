<?php
declare(strict_types=1);

mb_internal_encoding('UTF-8');
mb_regex_encoding('UTF-8');

if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/html; charset=utf-8');
}

if (!extension_loaded('mbstring')) {
    $msg = "Ошибка: PHP-расширение mbstring не активно. Включи mbstring в настройках PHP.";
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $msg . PHP_EOL);
        exit(1);
    } else {
        echo "<strong style='color:#c00'>{$msg}</strong>";
        exit;
    }
}

function normalize_part(string $s): string {
    $s = trim(preg_replace('/\s+/u', ' ', $s ?? '') ?? '');

    $s = mb_strtolower($s, 'UTF-8');

    $s = preg_replace_callback('/(^|[\s-])(\p{L})/u', function ($m) {
        return $m[1] . mb_strtoupper($m[2], 'UTF-8');
    }, $s);

    return $s;
}

function initial(string $s): string {
    if ($s === '') return '';
    return mb_strtoupper(mb_substr($s, 0, 1, 'UTF-8'), 'UTF-8');
}

function build_formats(string $surname, string $name, string $patronymic): array {
    $surnameN     = normalize_part($surname);
    $nameN        = normalize_part($name);
    $patronymicN  = normalize_part($patronymic);

    $fullName = "{$surnameN} {$nameN} {$patronymicN}";

    $surnameAndInitials = $surnameN . ' ' . initial($nameN) . '.' . initial($patronymicN) . '.';

    $fio = initial($surnameN) . initial($nameN) . initial($patronymicN);

    return [$fullName, $surnameAndInitials, $fio];
}

if (PHP_SAPI === 'cli') {
    $stdin = fopen('php://stdin', 'r');

    echo "Фамилия: ";
    $surname = trim((string)fgets($stdin));

    echo "Имя: ";
    $name = trim((string)fgets($stdin));

    echo "Отчество: ";
    $patronymic = trim((string)fgets($stdin));

    [$fullName, $surnameAndInitials, $fio] = build_formats($surname, $name, $patronymic);

    echo "Полное имя: '{$fullName}'" . PHP_EOL;
    echo "Фамилия и инициалы: '{$surnameAndInitials}'" . PHP_EOL;
    echo "Аббревиатура: '{$fio}'" . PHP_EOL;

    exit(0);
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$errors = [];
$surname = $name = $patronymic = '';
$fullName = $surnameAndInitials = $fio = '';

if ($method === 'POST') {
    $surname = (string)($_POST['surname'] ?? '');
    $name = (string)($_POST['name'] ?? '');
    $patronymic = (string)($_POST['patronymic'] ?? '');

    if (trim($surname) === '') $errors[] = 'Введите фамилию.';
    if (trim($name) === '') $errors[] = 'Введите имя.';
    if (trim($patronymic) === '') $errors[] = 'Введите отчество.';

    if (!$errors) {
        [$fullName, $surnameAndInitials, $fio] = build_formats($surname, $name, $patronymic);
    }
}