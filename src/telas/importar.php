<h1><?= e($titulo) ?></h1>
<p><?= $versaoDe ? 'Altere o conteúdo e salve. A receita original não muda.' : 'Envie um arquivo JSON ou cole o conteúdo. A receita só é salva se passar em todas as regras do formato.' ?></p>
<form method="post" enctype="multipart/form-data" action="?p=importar<?= $versaoDe ? '&amp;id=' . (int) $versaoDe : '' ?>" class="ficha">
<?= campoCsrf() ?>
<fieldset>
  <legend>Receita em JSON</legend>
  <label class="largo">Arquivo <input type="file" name="arquivo" accept=".json,application/json"></label>
  <label class="largo"><?= $versaoDe ? 'Conteúdo' : 'Ou cole o conteúdo' ?> <textarea name="json" rows="22" spellcheck="false"><?= e($texto) ?></textarea></label>
</fieldset>
<button class="botao"><?= $versaoDe ? 'Salvar nova versão' : 'Validar e salvar' ?></button>
</form>
<?php if (!$versaoDe): ?>
<section><h2>Exemplos prontos</h2><form method="post" action="?p=exemplo" class="exemplos"><?= campoCsrf() ?><?php foreach (EXEMPLOS as $k => [, $nome]): ?><button class="secundario" name="qual" value="<?= e($k) ?>"><?= e($nome) ?></button><?php endforeach ?></form></section>
<?php endif ?>
