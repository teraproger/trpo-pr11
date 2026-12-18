<?php

declare(strict_types=1);

// Статическая проверка пунктов architecture_checklist.csv. Запуск: php tests/check_architecture.php
$root = dirname(__DIR__);

function phpFiles(string $dir): array
{
    $result = [];
    if (!is_dir($dir)) {
        return $result;
    }
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)) as $file) {
        if ($file->getExtension() === 'php') {
            $result[] = str_replace('\\', '/', $file->getPathname());
        }
    }

    return $result;
}

/** Код файла без комментариев (в phpdoc бывают «array<int, string>», это не HTML). */
function codeOf(string $file): string
{
    $code = '';
    foreach (token_get_all((string) file_get_contents($file)) as $token) {
        if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
            continue;
        }
        $code .= is_array($token) ? $token[1] : $token;
    }

    return $code;
}

/** Файлы, в которых регулярное выражение находит совпадение в коде (без комментариев). */
function filesMatching(array $files, string $regex): array
{
    return array_values(array_filter($files, fn (string $f) => preg_match($regex, codeOf($f)) === 1));
}

$src = phpFiles($root . '/src');
$views = phpFiles($root . '/views');
$controllers = phpFiles($root . '/src/Controller');
$classes = array_filter($src, fn ($f) => !in_array(basename($f), ['autoload.php', 'bootstrap.php', 'helpers.php'], true));
$layers = array_merge(
    phpFiles($root . '/src/Model'),
    phpFiles($root . '/src/Repository'),
    phpFiles($root . '/src/Service'),
    phpFiles($root . '/src/Validator')
);

$checks = [
    'Single entry point' => fn () => array_map('basename', phpFiles($root . '/public')) === ['index.php'],
    'Router without HTML' => fn () => !filesMatching([$root . '/src/Core/Router.php'], '/<\w+|\becho\b|\bprint\b/'),
    'Controllers choose views' => fn () => count(filesMatching($controllers, '/->render\(/')) === count($controllers),
    'Models without HTTP globals' => fn () => !filesMatching($layers, '/\$_(GET|POST|SESSION|SERVER|COOKIE|REQUEST)\b/'),
    'Views without data access' => fn () => !filesMatching($views, '/file_get_contents|json_decode|fopen|new \w*Repository|\$_(GET|POST|SESSION)/'),
    'Namespaces' => fn () => count(filesMatching($classes, '/^<\?php\s+declare\(strict_types=1\);\s+namespace App\\\\/')) === count($classes),
    'Autoload' => fn () => str_contains((string) file_get_contents($root . '/src/autoload.php'), 'spl_autoload_register')
        && !filesMatching(array_merge($src, $views), '/\b(require_once|include_once)\b/'),
    '404 handler' => fn () => str_contains((string) file_get_contents($root . '/src/Controller/ErrorController.php'), 'function notFound')
        && str_contains((string) file_get_contents($root . '/src/Core/Router.php'), 'notFound()'),
];

// Дополнительно: у классов нет неиспользуемых зависимостей в конструкторе.
$unused = [];
foreach ($classes as $file) {
    $code = (string) file_get_contents($file);
    if (preg_match_all('/private (?:readonly )?[\w\\\\?|]+ \$(\w+)/', $code, $m)) {
        foreach ($m[1] as $name) {
            if (substr_count($code, '$this->' . $name) === 0) {
                $unused[] = basename($file) . ': $' . $name;
            }
        }
    }
}
$checks['Constructors: only used dependencies'] = fn () => empty($unused);

$lines = file(__DIR__ . '/data/architecture_checklist.csv', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
$lines[0] = preg_replace('/^\xEF\xBB\xBF/', '', $lines[0]);
array_shift($lines);

$failed = 0;
foreach ($lines as $line) {
    [$item, $required] = str_getcsv($line, ';', '"', '');
    $ok = isset($checks[$item]) ? $checks[$item]() : false;
    echo ($ok ? 'OK   ' : 'FAIL ') . $item . (isset($checks[$item]) ? '' : ' (нет проверки)') . "\n";
    $failed += $ok ? 0 : 1;
}

$extra = 'Constructors: only used dependencies';
$ok = $checks[$extra]();
echo ($ok ? 'OK   ' : 'FAIL ') . $extra . ($unused ? ' — ' . implode(', ', $unused) : '') . "\n";
$failed += $ok ? 0 : 1;

exit($failed === 0 ? 0 : 1);
