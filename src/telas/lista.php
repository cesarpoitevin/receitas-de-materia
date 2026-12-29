<h1>Receitas</h1>
<?php if (!$receitas): ?>
<section class="vazio">
  <p>Nenhuma receita cadastrada. Crie a primeira pelo formulário, importe um arquivo JSON ou comece por um exemplo:</p>
  <form method="post" action="?p=exemplo" class="exemplos"><?= campoCsrf() ?><?php foreach (EXEMPLOS as $k => [, $nome]): ?><button class="secundario" name="qual" value="<?= e($k) ?>"><?= e($nome) ?></button><?php endforeach ?></form>
</section>
<?php else: ?>
<ul class="lista">
<?php foreach ($receitas as $x): $r = json_decode($x['conteudo']); ?>
  <li>
    <a href="?p=receita&amp;id=<?= (int) $x['id'] ?>"><?= e($x['nome']) ?></a>
    <span class="barra" aria-hidden="true"><svg viewBox="0 0 100 8" preserveAspectRatio="none"><?php $de = 0; foreach ($r->composicao->elementos as $n => $el): $l = 100 * $el->fracao->valor; ?><rect class="cor<?= $n % 6 ?>" x="<?= sprintf('%.2f', $de) ?>" width="<?= sprintf('%.2f', $l) ?>" height="8"/><?php $de += $l; endforeach ?></svg></span>
    <span class="detalhe"><?= e(implode(', ', array_map(fn($el) => $el->simbolo . ' ' . numero(round(100 * $el->fracao->valor, 2)) . '%', $r->composicao->elementos))) ?></span>
    <span class="detalhe">nº <?= (int) $x['id'] ?><?= $x['versao_de'] ? ', versão da nº ' . (int) $x['versao_de'] : '' ?>, <?= e(dataHora($x['criado_em'])) ?>, <?= (int) $x['comparacoes'] === 1 ? '1 comparação' : (int) $x['comparacoes'] . ' comparações' ?></span>
  </li>
<?php endforeach ?>
</ul>
<?php endif ?>
