<?php

declare(strict_types=1);

date_default_timezone_set('America/Sao_Paulo');

spl_autoload_register(function (string $classe): void {
    $arquivo = __DIR__ . '/src/' . str_replace('App\\', '', $classe) . '.php';
    if (is_file($arquivo)) {
        require $arquivo;
    }
});

function e(string|int|null $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

function reais(int $centavos): string
{
    return 'R$ ' . number_format($centavos / 100, 2, ',', '.');
}
