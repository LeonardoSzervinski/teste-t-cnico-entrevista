<?php

declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';

use App\RiscoParcelamento;
use App\StatusParcela;

// Testes rápidos das regras, sem PHPUnit.
$hoje = new DateTimeImmutable('2026-12-11');
$p = fn (string $venc, ?string $guia = null, ?string $pago = null) => ['vencimento' => $venc, 'guia_enviada_em' => $guia, 'pago_em' => $pago];

$casos = [
    'paga' => [StatusParcela::de($p('2026-12-05', '2026-11-28', '2026-12-04'), $hoje), StatusParcela::Paga],
    'venceu sem pagar' => [StatusParcela::de($p('2026-12-05', '2026-11-28'), $hoje), StatusParcela::Vencida],
    'guia enviada, no prazo' => [StatusParcela::de($p('2026-12-20', '2026-12-10'), $hoje), StatusParcela::Aguardando],
    'guia atrasada (vence em 4 dias)' => [StatusParcela::de($p('2026-12-15'), $hoje), StatusParcela::GuiaPendente],
    'ainda longe' => [StatusParcela::de($p('2027-01-20'), $hoje), StatusParcela::Futura],
    '0 atrasos' => [RiscoParcelamento::de(0, 3), RiscoParcelamento::EmDia],
    '1 atraso com limite 3' => [RiscoParcelamento::de(1, 3), RiscoParcelamento::Atencao],
    '2 atrasos com limite 3' => [RiscoParcelamento::de(2, 3), RiscoParcelamento::Risco],
    '3 atrasos com limite 3' => [RiscoParcelamento::de(3, 3), RiscoParcelamento::Perdido],
    '0 atrasos com limite 1' => [RiscoParcelamento::de(0, 1), RiscoParcelamento::EmDia],
];

$falhas = 0;
foreach ($casos as $nome => [$obtido, $esperado]) {
    $ok = $obtido === $esperado;
    $falhas += $ok ? 0 : 1;
    echo ($ok ? 'ok      ' : 'FALHOU  ') . $nome . ($ok ? '' : " (veio {$obtido->name}, esperado {$esperado->name})") . PHP_EOL;
}

exit($falhas === 0 ? 0 : 1);
