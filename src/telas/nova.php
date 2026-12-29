<?php
$v = fn(string $c, string $padrao = ''): string => e(is_string($f[$c] ?? null) ? $f[$c] : $padrao);
$origens = function (string $nome, ?string $atual): void { ?>
<select name="<?= e($nome) ?>"><?php foreach (Receita::ORIGENS as $k => $t): ?><option value="<?= e($k) ?>"<?= $k === $atual ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach ?></select>
<?php };
$linhas = is_array($f['el'] ?? null) ? array_values(array_filter($f['el'], 'is_array')) : [[], []];
$cel = fn(array $l, string $c): string => e(is_string($l[$c] ?? null) ? $l[$c] : '');
?>
<h1>Nova receita</h1>
<p>Se um valor foi medido ou estimado, a incerteza é obrigatória. A densidade é calculada a partir da composição e da rede.</p>
<form method="post" action="?p=nova" class="ficha">
<?= campoCsrf() ?>
<fieldset>
  <legend>Identificação</legend>
  <label class="largo">Nome <input name="nome" maxlength="200" required value="<?= $v('nome') ?>" placeholder="Ex.: Latão da chave A"></label>
  <label class="largo">Forma e tamanho do objeto <input name="geometria" value="<?= $v('geometria') ?>" placeholder="Ex.: chave de 55 mm, 2 mm de espessura"></label>
  <label class="marcar"><input type="checkbox" name="simulado" <?= isset($f['simulado']) ? 'checked' : '' ?>> Os dados são simulados</label>
</fieldset>
<fieldset>
  <legend>Composição</legend>
  <p class="ajuda">Porcentagem de átomos, não de massa. A soma precisa dar 100. Preencha a tolerância para que o elemento vire um critério de teste.</p>
  <div class="rolar"><table class="editar" id="elementos">
    <thead><tr><th>Símbolo</th><th>Átomos (%)</th><th>Incerteza (±)</th><th>Origem</th><th>Tolerância (±)</th><th><span class="oculto">Remover</span></th></tr></thead>
    <tbody><?php foreach ($linhas as $n => $l): ?>
      <tr>
        <td><input name="el[<?= $n ?>][simbolo]" size="3" maxlength="2" aria-label="Símbolo" value="<?= $cel($l, 'simbolo') ?>"></td>
        <td><input name="el[<?= $n ?>][fracao]" size="7" inputmode="decimal" aria-label="Porcentagem de átomos" value="<?= $cel($l, 'fracao') ?>"></td>
        <td><input name="el[<?= $n ?>][incerteza]" size="6" inputmode="decimal" aria-label="Incerteza" value="<?= $cel($l, 'incerteza') ?>"></td>
        <td><?php $origens("el[$n][origem]", is_string($l['origem'] ?? null) ? $l['origem'] : 'medido') ?></td>
        <td><input name="el[<?= $n ?>][tolerancia]" size="6" inputmode="decimal" aria-label="Tolerância" value="<?= $cel($l, 'tolerancia') ?>"></td>
        <td><button type="button" class="texto" data-remover aria-label="Remover elemento">✕</button></td>
      </tr>
    <?php endforeach ?></tbody>
  </table></div>
  <p><button type="button" class="secundario" id="adicionar">Adicionar elemento</button> <output id="soma" class="detalhe"></output></p>
</fieldset>
<fieldset>
  <legend>Estrutura</legend>
  <label>Rede <select name="rede"><?php foreach (array_keys(Receita::REDES) as $rede): ?><option<?= $rede === ($f['rede'] ?? '') ? ' selected' : '' ?>><?= e($rede) ?></option><?php endforeach ?></select></label>
  <label>Parâmetro de rede (nm) <input name="a" inputmode="decimal" required value="<?= $v('a') ?>" placeholder="Ex.: 0,4082"></label>
  <label>Incerteza (±) <input name="a_inc" inputmode="decimal" value="<?= $v('a_inc') ?>"></label>
  <label>Origem <?php $origens('a_origem', is_string($f['a_origem'] ?? null) ? $f['a_origem'] : 'literatura') ?></label>
  <label>Tolerância da densidade (± g/cm³) <input name="dens_tol" inputmode="decimal" value="<?= $v('dens_tol') ?>"></label>
</fieldset>
<fieldset>
  <legend>Tendência entre vizinhos (opcional)</legend>
  <p class="ajuda">Negativo quando espécies diferentes preferem ser vizinhas; positivo quando iguais se agrupam; zero quando a mistura é ao acaso.</p>
  <label>Valor de α₁ <input name="alfa" inputmode="decimal" value="<?= $v('alfa') ?>"></label>
  <label>Incerteza (±) <input name="alfa_inc" inputmode="decimal" value="<?= $v('alfa_inc') ?>"></label>
  <label>Origem <?php $origens('alfa_origem', is_string($f['alfa_origem'] ?? null) ? $f['alfa_origem'] : 'estimado') ?></label>
  <label>Tolerância (±) <input name="alfa_tol" inputmode="decimal" value="<?= $v('alfa_tol') ?>"></label>
</fieldset>
<fieldset>
  <legend>Medição e fabricação</legend>
  <label class="largo">Técnica de medição <input name="tecnica" value="<?= $v('tecnica') ?>" placeholder="Ex.: fluorescência de raios X"></label>
  <label class="largo">O que se supõe sobre a amostra <input name="hipotese" value="<?= $v('hipotese') ?>" placeholder="O objeto inteiro é igual à amostra medida"></label>
  <label class="largo">Rota de fabricação <input name="rota" value="<?= $v('rota') ?>" placeholder="Deixe vazio se ainda não foi definida"></label>
</fieldset>
<fieldset>
  <legend>Qualidade da medição</legend>
  <p class="ajuda">Só para técnicas que localizam átomos, como a sonda atômica. Para balança, raios X ou análise química, deixe "Não se aplica".</p>
  <?php foreach (['lat' => 'Erro lateral', 'prof' => 'Erro em profundidade'] as $c => $nome): $atual = is_string($f["{$c}_tipo"] ?? null) ? $f["{$c}_tipo"] : 'nao_se_aplica'; ?>
  <div class="largo trio">
    <label><?= e($nome) ?> <select name="<?= $c ?>_tipo" data-erro="<?= $c ?>"><?php foreach (Qualidade::TIPOS as $k => $t): ?><option value="<?= e($k) ?>"<?= $k === $atual ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach ?></select></label>
    <label>Valor (pm) <input name="<?= $c ?>_valor" inputmode="decimal" value="<?= $v("{$c}_valor") ?>"></label>
    <label>Máximo da faixa (pm) <input name="<?= $c ?>_max" inputmode="decimal" value="<?= $v("{$c}_max") ?>"></label>
  </div>
  <?php endforeach ?>
  <label>Erro em profundidade (% do espaçamento) <input name="prof_rel" inputmode="decimal" value="<?= $v('prof_rel') ?>"></label>
  <label>Átomos detectados (%) <input name="deteccao" inputmode="decimal" value="<?= $v('deteccao') ?>"></label>
  <label>Amostra com rede visível (%) <input name="visivel" inputmode="decimal" value="<?= $v('visivel') ?>"></label>
  <label>Deriva de escala (%) <input name="deriva" inputmode="decimal" value="<?= $v('deriva') ?>"></label>
</fieldset>
<button class="botao">Salvar receita</button>
</form>
