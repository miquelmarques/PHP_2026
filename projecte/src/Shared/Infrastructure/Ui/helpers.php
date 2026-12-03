<?php
// Helpers de presentació (només format, cap regla de negoci).
declare(strict_types=1);

function h(mixed $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/** 3725 segons => "1h02m05s"; 1505 => "25m05s" */
function format_temps(int $segons): string
{
    $h = intdiv($segons, 3600);
    $m = intdiv($segons % 3600, 60);
    $s = $segons % 60;
    return $h > 0 ? sprintf('%dh%02dm%02ds', $h, $m, $s) : sprintf('%dm%02ds', $m, $s);
}

/** 10.50 => "10.5"; 21.00 => "21" */
function format_km(mixed $km): string
{
    return rtrim(rtrim(number_format((float) $km, 2, '.', ''), '0'), '.');
}

function inicials(string $nom, string $cognoms): string
{
    return strtoupper(mb_substr($nom, 0, 1) . mb_substr($cognoms, 0, 1));
}

const MESOS = [
    1 => 'Gener', 2 => 'Febrer', 3 => 'Març', 4 => 'Abril', 5 => 'Maig', 6 => 'Juny',
    7 => 'Juliol', 8 => 'Agost', 9 => 'Setembre', 10 => 'Octubre', 11 => 'Novembre', 12 => 'Desembre',
];
