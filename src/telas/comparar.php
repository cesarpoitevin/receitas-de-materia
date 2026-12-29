<?php $n = (int) $linha['id']; $c1 = fn(string $c, int $i): string => e(is_string($f[$c][$i] ?? null) ? $f[$c][$i] : ''); ?>
<h1>Comparar uma cópia</h1>
<p>Receita: <a href="?p=receita&amp;id=<?= $n ?>"><?= e($linha['nome']) ?></a>. Informe o que foi medido na cópia. O que ficar vazio aparece como não medido.</p>

<?php if ($outras): ?>
<form method="get" class="linha">
  <input type="hidden" name="p" value="comparar"><input type="hidden" name="id" value="<?= $n ?>">
  <label>Usar os valores de outra receita <select name="de"><?php foreach ($outras as $o): ?><option value="<?= (int) $o['id'] ?>"<?= (int) $o['id'] === (int) $de ? ' selected' : '' ?>>nº <?= (int) $o['id'] ?>: <?= e($o['nome']) ?></option><?php endforeach ?></select></label>
  <button class="secundario">Preencher</button>
</form>
<?php endif ?>

<form method="post" action="?p=comparar&amp;id=<?= $n ?>" class="ficha">
<?= campoCsrf() ?>
<fieldset>
  <legend>Cópia</legend>
  <label class="largo">Nome da cópia <input name="nome" maxlength="200" required value="<?= e(is_string($f['nome'] ?? null) ? $f['nome'] : '') ?>" placeholder="Ex.: Lote 1, amostra B"></label>
  <div class="rolar"><table class="editar">
    <thead><tr><th>Critério</th><th class="num">Alvo</th><th class="num">Tolerância</th><th>Valor medido</th><th>Incerteza (±)</th></tr></thead>
    <tbody><?php foreach ($r->criterios_de_aceitacao as $i => $c): ?>
      <tr>
        <th scope="row"><?= e(rotulo($c->propriedade)) ?></th><td class="num"><?= e(numero($c->alvo)) ?></td><td class="num">± <?= e(numero($c->tolerancia)) ?></td>
        <td><input name="valor[<?= $i ?>]" size="9" inputmode="decimal" aria-label="Valor medido: <?= e(rotulo($c->propriedade)) ?>" value="<?= $c1('valor', $i) ?>"></td>
        <td><input name="incerteza[<?= $i ?>]" size="8" inputmode="decimal" aria-label="Incerteza: <?= e(rotulo($c->propriedade)) ?>" value="<?= $c1('incerteza', $i) ?>"></td>
      </tr>
    <?php endforeach ?></tbody>
  </table></div>
  <p class="ajuda">Frações vão de 0 a 1 (50% é 0,5).</p>
</fieldset>
<button class="botao">Comparar</button>
</form>
