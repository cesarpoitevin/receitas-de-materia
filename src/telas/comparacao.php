<?php
$frase = [
    'passou' => 'A cópia cumpre todos os critérios da receita.',
    'reprovou' => 'A cópia está fora da tolerância em pelo menos um critério.',
    'inconclusivo' => 'Ainda não dá para aprovar nem reprovar: há critério sem medida ou com incerteza grande demais.',
][$c['resultado']];
$semIncerteza = array_filter($itens, fn($i) => $i['valor'] !== null && $i['incerteza'] === null);
?>
<div class="cabeca"><div>
  <h1><?= e($c['nome']) ?></h1>
  <p class="detalhe">Comparada com <a href="?p=receita&amp;id=<?= (int) $linha['id'] ?>"><?= e($linha['nome']) ?></a> em <?= e(dataHora($c['criado_em'])) ?></p>
</div></div>
<p class="veredito"><span class="selo <?= e($c['resultado']) ?>"><?= e(Comparacao::RESULTADOS[$c['resultado']]) ?></span> <?= e($frase) ?></p>
<ul class="criterios">
<?php foreach ($itens as $i): ?>
  <li>
    <div><strong><?= e(rotulo($i['propriedade'])) ?></strong> <span class="selo <?= e($i['resultado']) ?>"><?= e(Comparacao::RESULTADOS[$i['resultado']]) ?></span></div>
    <?= regua($i) ?>
    <p class="detalhe">Alvo <?= e(numero($i['alvo'])) ?> ± <?= e(numero($i['tolerancia'])) ?>. <?= $i['valor'] === null ? 'A cópia não tem medida.' : 'Medido ' . e(numero($i['valor'])) . ($i['incerteza'] === null ? ', sem incerteza informada.' : ' ± ' . e(numero($i['incerteza'])) . '.') ?></p>
  </li>
<?php endforeach ?>
</ul>
<p class="legenda detalhe">A faixa é a tolerância, o traço vertical é o alvo e o ponto é o valor medido com a sua margem.</p>
<?php if ($semIncerteza): ?><p class="atencao">Parte das medidas não tem incerteza. Nesses casos o resultado considera o valor como exato, o que torna o teste menos rigoroso.</p><?php endif ?>
<div class="acoes">
  <a href="?p=comparar&amp;id=<?= (int) $linha['id'] ?>">Comparar outra cópia</a>
  <form method="post" action="?p=apagar_comparacao&amp;id=<?= (int) $c['id'] ?>" data-confirma="Apagar esta comparação? Não dá para desfazer."><?= campoCsrf() ?><button class="texto perigo">Apagar comparação</button></form>
</div>
