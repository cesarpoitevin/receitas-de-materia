<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo) ?> · Receitas de matéria</title>
<link rel="icon" href="icone.svg">
<link rel="stylesheet" href="estilo.css">
<script src="app.js" defer></script>
</head>
<body>
<header class="topo">
  <a class="marca" href="?p=lista"><img src="icone.svg" alt="" width="26" height="26">Receitas de matéria</a>
  <nav>
    <a href="?p=importar">Importar JSON</a>
    <a class="botao" href="?p=nova">Nova receita</a>
  </nav>
</header>
<main>
<?php if ($aviso): ?><p class="aviso" role="status"><?= e($aviso) ?></p><?php endif ?>
<?php if (!empty($erros)): ?>
<div class="erros" role="alert">
  <strong><?= count($erros) === 1 ? 'Corrija este ponto para continuar' : 'Corrija estes ' . count($erros) . ' pontos para continuar' ?></strong>
  <ul><?php foreach (array_slice($erros, 0, 30) as $x): ?><li><b><?= e($x['caminho'] ?: 'receita') ?>:</b> <?= e($x['mensagem']) ?></li><?php endforeach ?></ul>
</div>
<?php endif ?>
<?= $conteudo ?>
</main>
</body>
</html>
