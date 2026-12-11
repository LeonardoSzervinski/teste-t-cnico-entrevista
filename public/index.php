<?php

declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';

use App\Database;
use App\Painel;
use App\ParcelamentoRepository;
use App\RiscoParcelamento;
use App\StatusParcela;

$repo = new ParcelamentoRepository(Database::conectar());
$hoje = new DateTimeImmutable('today');

// Ações do operacional. POST + redirect para o F5 não repetir a ação.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ctype_digit($_POST['parcela'] ?? '')) {
    match ($_POST['acao'] ?? '') {
        'guia' => $repo->marcarGuiaEnviada((int) $_POST['parcela'], $hoje),
        'pago' => $repo->marcarPaga((int) $_POST['parcela'], $hoje),
        'desfazer' => $repo->desfazerEtapa((int) $_POST['parcela']),
        default => null,
    };
    header('Location: ?' . http_build_query($_GET));
    exit;
}

$ano = ctype_digit($_GET['ano'] ?? '') ? (int) $_GET['ano'] : (int) $hoje->format('Y');
$clienteId = ctype_digit($_GET['cliente'] ?? '') ? (int) $_GET['cliente'] : null;
$responsavel = ($_GET['responsavel'] ?? '') !== '' ? $_GET['responsavel'] : null;

$painel = (new Painel($repo, $hoje))->cronograma($ano, $clienteId, $responsavel);
$filtro = http_build_query(['ano' => $ano, 'cliente' => $clienteId, 'responsavel' => $responsavel]);

$botao = fn (int $parcelaId, string $acao, string $texto, string $classe = '') => sprintf(
    '<form method="post" action="?%s"><input type="hidden" name="parcela" value="%d"><button name="acao" value="%s" class="%s">%s</button></form>',
    e($filtro), $parcelaId, $acao, $classe, $texto
);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Cronograma de Parcelamentos</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header>Cronograma de Parcelamentos <a href="gestor.php">Painel da Gestora</a></header>
<main>

<div class="cards">
    <?php foreach (RiscoParcelamento::cases() as $risco): ?>
        <div class="card <?= $risco->value ?>"><b><?= $painel['totais'][$risco->value] ?></b><?= $risco->descricao() ?></div>
    <?php endforeach ?>
</div>

<form class="filtros" method="get">
    <label>Cliente
        <select name="cliente">
            <option value="">Todos</option>
            <?php foreach ($repo->clientes() as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $clienteId === $c['id'] ? 'selected' : '' ?>><?= e($c['codigo'] . ' ' . $c['nome']) ?></option>
            <?php endforeach ?>
        </select>
    </label>
    <label>Responsável
        <select name="responsavel">
            <option value="">Todos</option>
            <?php foreach ($repo->responsaveis() as $r): ?>
                <option <?= $responsavel === $r ? 'selected' : '' ?>><?= e($r) ?></option>
            <?php endforeach ?>
        </select>
    </label>
    <label>Ano
        <select name="ano">
            <?php for ($a = $ano - 1; $a <= $ano + 1; $a++): ?>
                <option <?= $a === $ano ? 'selected' : '' ?>><?= $a ?></option>
            <?php endfor ?>
        </select>
    </label>
    <button>Filtrar</button>
    <a href="?">Limpar</a>
</form>

<div class="lado">
<div>
    <table class="grade">
        <tr>
            <th>PARCELAMENTOS</th>
            <?php for ($m = 1; $m <= 12; $m++): ?><th><?= sprintf('%02d/%d', $m, $ano) ?></th><?php endfor ?>
            <th>Atrasos</th>
        </tr>
        <?php $clienteAtual = null; ?>
        <?php foreach ($painel['linhas'] as $l): ?>
            <?php if ($clienteAtual !== $l['cliente_id']): $clienteAtual = $l['cliente_id']; ?>
                <tr><td colspan="14" class="cliente"><?= e($l['codigo'] . ' ' . $l['cliente']) ?></td></tr>
            <?php endif ?>
            <tr class="<?= $l['risco']->value ?>">
                <td class="nome"><?= e($l['tipo']) ?><br><small><?= reais($l['valor_parcela_centavos']) ?>/mês · <?= e($l['responsavel']) ?></small></td>
                <?php for ($m = 1; $m <= 12; $m++): $p = $l['meses'][$m] ?? null; ?>
                    <?php if ($p === null): ?>
                        <td></td>
                    <?php else: ?>
                        <td class="cel <?= $p['status']->value ?>" title="<?= $p['status']->descricao() ?>">
                            <?= $p['numero'] ?>/<?= $l['total_parcelas'] ?>
                            <?php if ($p['guia_enviada_em'] === null && $p['status'] !== StatusParcela::Futura): ?>
                                <?= $botao($p['id'], 'guia', 'enviar guia') ?>
                            <?php elseif ($p['guia_enviada_em'] !== null && $p['pago_em'] === null): ?>
                                <?= $botao($p['id'], 'pago', 'pago') ?>
                            <?php endif ?>
                            <?php if ($p['guia_enviada_em'] !== null): ?>
                                <?= $botao($p['id'], 'desfazer', 'desfazer', 'desfazer') ?>
                            <?php endif ?>
                        </td>
                    <?php endif ?>
                <?php endfor ?>
                <td class="cel <?= $l['risco']->value ?>"><?= $l['vencidas'] ?>/<?= $l['limite_atrasos'] ?></td>
            </tr>
        <?php endforeach ?>
    </table>
    <p class="legenda">
        <?php foreach (StatusParcela::cases() as $s): ?>
            <span><i class="<?= $s->value ?>"></i><?= $s->descricao() ?></span>
        <?php endforeach ?>
    </p>
</div>

<div class="box">
    <h3>Pendências por responsável</h3>
    <?php foreach ($painel['pendencias'] as $nome => $pend): ?>
        <p><b><?= e($nome) ?></b><br><?= $pend['guias'] ?> guia(s) para enviar<br><?= $pend['pagamentos'] ?> pagamento(s) vencido(s)</p>
    <?php endforeach ?>
</div>
</div>

</main>
</body>
</html>
