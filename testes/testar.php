<?php
declare(strict_types=1);
// Uso: php testes/testar.php

foreach (['apoio', 'ValidadorSchema', 'Receita', 'Qualidade', 'Comparacao'] as $a) {
    require __DIR__ . "/../src/$a.php";
}
date_default_timezone_set('America/Sao_Paulo');
$falhas = 0;
$total = 0;
function confere(string $nome, bool $ok): void
{
    global $falhas, $total;
    $total++;
    if (!$ok) {
        $falhas++;
        echo "FALHOU: $nome\n";
    }
}
$json = file_get_contents(__DIR__ . '/../exemplos/receita_AgAu.json');
$mudar = function (callable $f) use ($json): array {
    $r = json_decode($json);
    $f($r);
    return Receita::analisar(json_encode($r));
};

// Formato
confere('exemplo é válido', Receita::analisar($json)['erros'] === []);
confere('JSON quebrado', Receita::analisar('{')['erros'] !== []);
confere('lista no lugar de objeto', Receita::analisar('[]')['erros'] !== []);
confere('medido sem incerteza', $mudar(function ($r) { unset($r->composicao->elementos[0]->fracao->incerteza_95); })['erros'] !== []);
confere('medido com incerteza nula', $mudar(function ($r) { $r->composicao->elementos[0]->fracao->incerteza_95 = null; })['erros'] !== []);
confere('sem origem', $mudar(function ($r) { unset($r->estrutura->parametro_a->origem); })['erros'] !== []);
confere('origem inventada', $mudar(function ($r) { $r->estrutura->parametro_a->origem = 'chute'; })['erros'] !== []);
confere('nome que não é texto', $mudar(function ($r) { $r->identificacao->nome = ['x']; })['erros'] !== []);

// Qualidade da medição
foreach (glob(__DIR__ . '/../exemplos/*.json') as $arq) {
    confere('exemplo válido: ' . basename($arq), Receita::analisar(file_get_contents($arq))['erros'] === []);
}
$sit = fn(array $q): array => array_column(Qualidade::avaliar(json_decode(json_encode($q))), 'situacao');
$al = json_decode(file_get_contents(__DIR__ . '/../exemplos/receita_aluminio_sonda_atomica.json'))->medicao->qualidade;
confere('alumínio real', array_column(Qualidade::avaliar($al), 'situacao') === ['indefinido', 'parcial', 'parcial', 'nao']);
confere('camada errada de 0,256', abs(Qualidade::camadaErrada(0.256) - 0.0508) < 0.0003);
$boa = ['erro_lateral' => ['tipo' => 'medido', 'valor_pm' => 50], 'erro_profundidade' => ['tipo' => 'medido', 'valor_pm' => 10], 'erro_profundidade_relativo' => 0.05, 'eficiencia_deteccao' => 0.999, 'fracao_rede_visivel' => 1, 'deriva_escala' => 0];
confere('medição ideal sustenta tudo', $sit($boa) === ['sim', 'sim', 'sim', 'sim']);
confere('detecção baixa impede cópia', $sit(['eficiencia_deteccao' => 0.81] + $boa)[0] === 'nao');
confere('erro acima do limite impede cópia', $sit(['erro_lateral' => ['tipo' => 'acima_de', 'valor_pm' => 127]] + $boa)[0] === 'nao');
confere('faixa que cruza o limite', $sit(['erro_lateral' => ['tipo' => 'faixa', 'valor_pm' => 60, 'maximo_pm' => 90]] + $boa)[0] === 'indefinido');
confere('técnica que não localiza átomos', $sit(['erro_lateral' => ['tipo' => 'nao_se_aplica'], 'erro_profundidade' => ['tipo' => 'nao_se_aplica']]) === ['nao']);
confere('0.2 exige qualidade', $mudar(function ($r) { unset($r->medicao->qualidade); })['erros'] !== []);
confere('0.1 sem qualidade continua valendo', $mudar(function ($r) { $r->versao = '0.1'; unset($r->medicao->qualidade); })['erros'] === []);
confere('faixa sem máximo', $mudar(function ($r) { $r->medicao->qualidade->erro_lateral->tipo = 'faixa'; })['erros'] !== []);
confere('faixa invertida', $mudar(function ($r) { $r->medicao->qualidade->erro_lateral = (object) ['tipo' => 'faixa', 'valor_pm' => 90, 'maximo_pm' => 60]; })['erros'] !== []);
confere('detecção acima de 100%', $mudar(function ($r) { $r->medicao->qualidade->eficiencia_deteccao = 1.2; })['erros'] !== []);

// Coerência
confere('frações não somam 1', $mudar(function ($r) { $r->composicao->elementos[0]->fracao->valor = 0.7; })['erros'] !== []);
confere('elemento repetido', $mudar(function ($r) { $r->composicao->elementos[1]->simbolo = 'Ag'; })['erros'] !== []);
confere('critério repetido', $mudar(function ($r) { $r->criterios_de_aceitacao[1]->propriedade = 'fracao_Ag'; })['erros'] !== []);
confere('valor fora do intervalo', $mudar(function ($r) { $r->ordem_quimica->alfa_primeiros_vizinhos->incerteza_95 = [0.1, 0.2]; })['erros'] !== []);
confere('densidade incoerente gera aviso', str_contains(implode($mudar(function ($r) { $r->estrutura->densidade->valor = 10; })['avisos']), 'densidade declarada'));
confere('densidade certa não gera aviso', !str_contains(implode(Receita::analisar($json)['avisos']), 'densidade declarada'));
confere('densidade do exemplo', abs(Receita::densidade(json_decode($json)) - 14.863) < 0.01);

// Comparação: alvo 10, tolerância 1
confere('dentro', Comparacao::item(10, 1, 10.5, 0.2) === 'passou');
confere('na borda', Comparacao::item(0.3, 0.1, 0.4, null) === 'passou');
confere('margem cruza o limite', Comparacao::item(10, 1, 10.9, 0.2) === 'inconclusivo');
confere('fora, mas margem alcança', Comparacao::item(10, 1, 11.1, 0.2) === 'inconclusivo');
confere('fora de vez', Comparacao::item(10, 1, 11.5, 0.2) === 'reprovou');
confere('margem maior que a faixa', Comparacao::item(10, 1, 10, 5) === 'inconclusivo');
confere('sem medida', Comparacao::item(10, 1, null, null) === 'nao_medido');
$m = fn($x, $a, $d) => ['fracao_Ag' => ['valor' => $x, 'incerteza' => 0.007], 'alfa_primeiros_vizinhos' => ['valor' => $a, 'incerteza' => 0.012], 'densidade_g_cm3' => ['valor' => $d, 'incerteza' => null]];
confere('cópia pela receita passa', Comparacao::comparar(json_decode($json), ['fracao_Ag' => ['valor' => 0.4984, 'incerteza' => null]] + $m(0, -0.1578, 14.898))['resultado'] === 'passou');
confere('cópia só com composição reprova', Comparacao::comparar(json_decode($json), $m(0.5015, 0.0034, 14.871))['resultado'] === 'reprovou');
confere('medida faltando é inconclusiva', Comparacao::comparar(json_decode($json), ['fracao_Ag' => ['valor' => 0.5024, 'incerteza' => null]])['resultado'] === 'inconclusivo');

// Números
foreach (['0,5' => 0.5, '0.5' => 0.5, '-0,163' => -0.163, '−1' => -1.0, '5,88e22' => 5.88e22, '1.234,5' => null, '' => null, 'abc' => null, '1e999' => null, '1,2,3' => null] as $t => $v) {
    confere("lerNumero('$t')", lerNumero((string) $t) === $v);
}
confere('numero grande', numero(5.88e22) === '5,88 × 10²²');
confere('numero negativo', numero(-0.163) === '−0,163');

// Formulário
$f = ['nome' => 'Latão', 'rede' => 'cúbica de face centrada', 'a' => '0,369', 'a_origem' => 'literatura', 'dens_tol' => '0,1', 'el' => [
    ['simbolo' => 'cu', 'fracao' => '70', 'incerteza' => '0,5', 'origem' => 'medido', 'tolerancia' => '1'],
    ['simbolo' => 'ZN', 'fracao' => '30', 'incerteza' => '0,5', 'origem' => 'medido', 'tolerancia' => ''],
    ['simbolo' => '', 'fracao' => '', 'origem' => 'medido']]];
$r = Receita::doFormulario($f);
confere('formulário gera receita válida', $r['erros'] === [] && Receita::analisar($r['json'])['erros'] === []);
$d = json_decode($r['json']);
confere('densidade do latão perto de 8,5', abs($d->estrutura->densidade->valor - 8.5) < 0.1);
confere('critérios do formulário', array_column($d->criterios_de_aceitacao, 'propriedade') === ['fracao_Cu', 'densidade_g_cm3']);
confere('sem tolerância não salva', Receita::doFormulario(['dens_tol' => '', 'el' => [['simbolo' => 'Cu', 'fracao' => '100', 'origem' => 'suposto']]] + $f)['erros'] !== []);
confere('entrada malformada não quebra', Receita::doFormulario(['el' => 'x', 'nome' => ['a']])['erros'] !== []);

echo $falhas ? "$falhas de $total testes falharam\n" : "$total testes passaram\n";
exit($falhas ? 1 : 0);
