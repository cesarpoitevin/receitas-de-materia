<?php
$linhaValor = function (string $nome, stdClass $v): void { ?>
  <tr>
    <th scope="row"><?= e($nome) ?><?php if (is_string($v->observacao ?? null)): ?><small><?= e($v->observacao) ?></small><?php endif ?></th>
    <td class="num"><?= e(numero($v->valor)) ?> <?= e(unidade($v->unidade)) ?></td>
    <td class="num"><?= e(incerteza($v->incerteza_95 ?? null)) ?></td>
    <td><span class="origem <?= e($v->origem) ?>"><?= e(Receita::ORIGENS[$v->origem]) ?></span></td>
  </tr>
<?php };
$n = (int) $linha['id'];
?>
<div class="cabeca">
  <div>
    <h1><?= e($linha['nome']) ?></h1>
    <p class="detalhe">Receita nº <?= $n ?><?php if ($linha['versao_de']): ?>, versão da <a href="?p=receita&amp;id=<?= (int) $linha['versao_de'] ?>">nº <?= (int) $linha['versao_de'] ?></a><?php endif ?>, cadastrada em <?= e(dataHora($linha['criado_em'])) ?></p>
  </div>
  <a class="botao" href="?p=comparar&amp;id=<?= $n ?>">Comparar uma cópia</a>
</div>

<?php if ($avisos): ?>
<section class="atencao"><h2>O que falta saber</h2><ul><?php foreach ($avisos as $a): ?><li><?= e($a) ?></li><?php endforeach ?></ul></section>
<?php endif ?>

<section>
  <h2>Valores da receita</h2>
  <div class="rolar"><table>
    <thead><tr><th>Propriedade</th><th class="num">Valor</th><th class="num">Incerteza (95%)</th><th>Origem</th></tr></thead>
    <tbody>
    <?php foreach ($r->composicao->elementos as $el) { $linhaValor('Fração de ' . $el->simbolo, $el->fracao); }
    $linhaValor('Parâmetro de rede', $r->estrutura->parametro_a);
    if (isset($r->estrutura->densidade)) { $linhaValor('Densidade', $r->estrutura->densidade); }
    if (isset($r->ordem_quimica->alfa_primeiros_vizinhos)) { $linhaValor('Tendência entre vizinhos (α₁)', $r->ordem_quimica->alfa_primeiros_vizinhos); }
    if (isset($r->ordem_quimica->acoplamento_J)) { $linhaValor('Acoplamento entre vizinhos (J)', $r->ordem_quimica->acoplamento_J); }
    if (isset($r->objeto->massa_prevista)) { $linhaValor('Massa prevista do objeto', $r->objeto->massa_prevista); }
    if (isset($r->objeto->atomos_previstos)) { $linhaValor('Átomos previstos no objeto', $r->objeto->atomos_previstos); } ?>
    </tbody>
  </table></div>
</section>

<section>
  <h2>O que a cópia precisa cumprir</h2>
  <div class="rolar"><table>
    <thead><tr><th>Critério</th><th class="num">Alvo</th><th class="num">Tolerância</th></tr></thead>
    <tbody><?php foreach ($r->criterios_de_aceitacao as $c): ?>
      <tr><th scope="row"><?= e(rotulo($c->propriedade)) ?></th><td class="num"><?= e(numero($c->alvo)) ?></td><td class="num">± <?= e(numero($c->tolerancia)) ?></td></tr>
    <?php endforeach ?></tbody>
  </table></div>
</section>

<section>
  <h2>Material e medição</h2>
  <dl>
    <dt>Rede</dt><dd><?= e($r->estrutura->rede) ?></dd>
    <dt>Técnica</dt><dd><?= e($r->medicao->tecnica) ?></dd>
    <dt>Fabricação</dt><dd><?= e($r->fabricacao->rota) ?> (<?= e(str_replace('_', ' ', $r->fabricacao->estado)) ?>)</dd>
    <?php if (isset($r->mapa_atomico)): ?><dt>Mapa atômico</dt><dd><?= e($r->mapa_atomico->arquivo) ?>, acerto médio esperado de <?= e(numero(round(100 * $r->mapa_atomico->probabilidade_media_de_acerto, 1))) ?>% por posição. O arquivo não fica guardado neste sistema.</dd><?php endif ?>
    <?php if ($r->medicao->hipoteses): ?><dt>Hipóteses</dt><dd><?= e(implode('; ', $r->medicao->hipoteses)) ?></dd><?php endif ?>
  </dl>
</section>

<?php if (isset($r->medicao->qualidade)): $q = $r->medicao->qualidade; ?>
<section>
  <h2>O que esta medição sustenta</h2>
  <div class="rolar"><table>
    <thead><tr><th>Uso</th><th>Situação</th><th>Motivo</th></tr></thead>
    <tbody><?php foreach (Qualidade::avaliar($q) as $u): ?>
      <tr><th scope="row"><?= e($u['uso']) ?></th><td><span class="selo q-<?= e($u['situacao']) ?>"><?= e(Qualidade::SITUACOES[$u['situacao']]) ?></span></td><td><?= e($u['motivo']) ?></td></tr>
    <?php endforeach ?></tbody>
  </table></div>
  <dl class="qualidade">
    <?php foreach (['Erro lateral' => $q->erro_lateral, 'Erro em profundidade' => $q->erro_profundidade] as $nome => $x): ?>
    <dt><?= e($nome) ?></dt><dd><?= e(Qualidade::texto($x)) ?><?php if (isset($x->observacao)): ?><small><?= e($x->observacao) ?></small><?php endif ?></dd>
    <?php endforeach ?>
    <?php if ($q->erro_lateral->tipo !== 'nao_se_aplica' || $q->erro_profundidade->tipo !== 'nao_se_aplica'): ?>
    <dt>Átomos detectados</dt><dd><?= e(Qualidade::porcento($q->eficiencia_deteccao ?? null)) ?></dd>
    <dt>Rede visível</dt><dd><?= e(Qualidade::porcento($q->fracao_rede_visivel ?? null)) ?></dd>
    <dt>Deriva de escala</dt><dd><?= e(Qualidade::porcento($q->deriva_escala ?? null)) ?></dd>
    <?php endif ?>
    <?php if (isset($q->observacao)): ?><dt>Observação</dt><dd><?= e($q->observacao) ?></dd><?php endif ?>
  </dl>
</section>
<?php endif ?>

<section>
  <h2>Cópias comparadas</h2>
  <?php if (!$comparacoes): ?><p>Nenhuma cópia foi comparada com esta receita.</p><?php else: ?>
  <ul class="copias"><?php foreach ($comparacoes as $c): ?>
    <li><span class="selo <?= e($c['resultado']) ?>"><?= e(Comparacao::RESULTADOS[$c['resultado']]) ?></span> <a href="?p=comparacao&amp;id=<?= (int) $c['id'] ?>"><?= e($c['nome']) ?></a> <span class="detalhe"><?= e(dataHora($c['criado_em'])) ?></span></li>
  <?php endforeach ?></ul><?php endif ?>
</section>

<div class="acoes">
  <a href="?p=baixar&amp;id=<?= $n ?>">Baixar JSON</a>
  <a href="?p=importar&amp;id=<?= $n ?>">Criar nova versão</a>
  <form method="post" action="?p=apagar&amp;id=<?= $n ?>" data-confirma="Apagar esta receita? Não dá para desfazer."><?= campoCsrf() ?><button class="texto perigo">Apagar receita</button></form>
</div>
