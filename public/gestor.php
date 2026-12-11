<?php

declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';

use App\Database;
use App\Painel;
use App\ParcelamentoRepository;

$hoje = new DateTimeImmutable('today');
$mes = preg_match('/^\d{4}-\d{2}$/', $_GET['mes'] ?? '') ? $_GET['mes'] : $hoje->format('Y-m');

$dados = (new Painel(new ParcelamentoRepository(Database::conectar()), $hoje))->entregasDoMes($mes);
$equipe = $dados['equipe'];
$pendentes = $dados['pendentes'];

$total = ['total' => 0, 'guias' => 0, 'pagas' => 0, 'risco' => 0];
foreach ($equipe as $x) {
    foreach ($total as $chave => $valor) {
        $total[$chave] = $valor + $x[$chave];
    }
}

$pct = fn (int $parte, int $todo): int => $todo === 0 ? 100 : (int) round($parte / $todo * 100);
$faixa = fn (int $p): string => $p >= 100 ? 'ok' : ($p >= 70 ? 'parcial' : 'baixo');
$cor = fn (int $p): string => $p >= 100 ? '#9ccc65' : ($p >= 70 ? '#f2c94c' : '#e0675c');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Painel da Gestora</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header>Painel da Gestora: entregas do mês <a href="index.php">Cronograma</a></header>
<main>

<form class="filtros" method="get">
    <label>Mês <input type="month" name="mes" value="<?= e($mes) ?>"></label>
    <button>Ver</button>
</form>

<div class="cards">
    <?php $g = $pct($total['guias'], $total['total']); $pg = $pct($total['pagas'], $total['total']); ?>
    <div class="card borda" style="border-color: <?= $cor($g) ?>"><b><?= $g ?>%</b>Guias enviadas (<?= $total['guias'] ?>/<?= $total['total'] ?>)</div>
    <div class="card borda" style="border-color: <?= $cor($pg) ?>"><b><?= $pg ?>%</b>Pagamentos confirmados (<?= $total['pagas'] ?>/<?= $total['total'] ?>)</div>
    <div class="card borda" style="border-color: #f2994a"><b><?= count($pendentes) ?></b>Entregas pendentes no mês</div>
    <div class="card borda" style="border-color: #e0675c"><b><?= $total['risco'] ?></b>Parcelamentos em risco de perda</div>
</div>

<h3>Desempenho por responsável</h3>
<table>
    <tr><th>Responsável</th><th>Parcelas no mês</th><th>Guias enviadas</th><th>Pagamentos confirmados</th><th>Em risco</th><th>Situação</th></tr>
    <?php foreach ($equipe as $nome => $x): $g = $pct($x['guias'], $x['total']); $pg = $pct($x['pagas'], $x['total']); ?>
        <tr>
            <td><b><?= e($nome) ?></b></td>
            <td><?= $x['total'] ?></td>
            <td><?= $x['guias'] ?>/<?= $x['total'] ?> <div class="barra"><i class="<?= $faixa($g) ?>" style="width: <?= $g ?>%"></i></div></td>
            <td><?= $x['pagas'] ?>/<?= $x['total'] ?> <div class="barra"><i class="<?= $faixa($pg) ?>" style="width: <?= $pg ?>%"></i></div></td>
            <td><?= $x['risco'] ?></td>
            <td><span class="tag <?= $faixa(min($g, $pg)) ?>"><?= min($g, $pg) >= 100 ? 'Tudo entregue' : 'Com pendência' ?></span></td>
        </tr>
    <?php endforeach ?>
</table>

<h3>O que falta entregar</h3>
<table>
    <tr><th>Responsável</th><th>Cliente</th><th>Parcelamento</th><th>Parcela</th><th>Vencimento</th><th>Falta</th></tr>
    <?php if ($pendentes === []): ?>
        <tr><td colspan="6">Tudo entregue neste mês.</td></tr>
    <?php endif ?>
    <?php foreach ($pendentes as $x): ?>
        <tr>
            <td><?= e($x['responsavel']) ?></td>
            <td><?= e($x['cliente']) ?></td>
            <td><?= e($x['tipo']) ?></td>
            <td><?= e($x['parcela']) ?></td>
            <td><?= date('d/m/Y', strtotime($x['vencimento'])) ?></td>
            <td><span class="tag <?= $x['vencida'] ? 'vencida' : 'pendente' ?>"><?= $x['falta'] ?><?= $x['vencida'] ? ' (vencida)' : '' ?></span></td>
        </tr>
    <?php endforeach ?>
</table>

</main>
</body>
</html>
