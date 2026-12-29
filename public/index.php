<?php
declare(strict_types=1);

// Servidor embutido do PHP: deixa os arquivos estáticos passarem.
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)) && parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) !== '/index.php') {
    return false;
}

foreach (['apoio', 'Banco', 'ValidadorSchema', 'Receita', 'Qualidade', 'Comparacao'] as $arquivo) {
    require __DIR__ . "/../src/$arquivo.php";
}

const EXEMPLOS = [
    'aluminio' => ['receita_aluminio_sonda_atomica.json', 'Alumínio, dados reais de sonda atômica'],
    'latao'    => ['receita_latao_CuZn.json', 'Latão, medições publicadas'],
    'prata'    => ['receita_AgAu.json', 'Prata e ouro, simulado'],
];
const TAMANHO_MAXIMO = 1_000_000;   // bytes de uma receita

$config = require __DIR__ . '/../config.php';
date_default_timezone_set($config['fuso']);
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);
header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

$banco = new Banco($config);
$tela = is_string($_GET['p'] ?? null) ? $_GET['p'] : 'lista';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$post = $_SERVER['REQUEST_METHOD'] === 'POST';

if ($post && (!is_string($_POST['csrf'] ?? null) || !hash_equals(tokenCsrf(), $_POST['csrf']))) {
    http_response_code(403);
    mostrar('sessao', ['titulo' => 'Sessão expirada']);
}

$abrirReceita = function (int $id) use ($banco): array {
    $linha = $banco->receita($id) ?? naoEncontrado();
    return [$linha, json_decode($linha['conteudo'], false, 64, JSON_THROW_ON_ERROR)];
};
$guardar = function (string $json, ?int $versaoDe) use ($banco): array {
    $a = Receita::analisar($json);
    if ($a['erros']) {
        return $a['erros'];
    }
    $nome = $a['dado']->identificacao->nome;
    if (!is_string($nome) || trim($nome) === '' || mb_strlen($nome) > 200) {
        return [['caminho' => 'identificacao.nome', 'mensagem' => 'precisa ser um texto de 1 a 200 caracteres']];
    }
    $novo = $banco->salvarReceita(trim($nome), $json, $versaoDe);
    avisar($versaoDe ? 'Nova versão salva. A anterior continua guardada.' : 'Receita cadastrada.');
    irPara("p=receita&id=$novo");
};

switch ($tela) {
    case 'lista':
        mostrar('lista', ['titulo' => 'Receitas', 'receitas' => $banco->listarReceitas()]);

    case 'nova':
        $erros = [];
        if ($post) {
            $r = Receita::doFormulario($_POST);
            $erros = $r['erros'] ?: $guardar($r['json'], null);
            http_response_code(422);
        }
        mostrar('nova', ['titulo' => 'Nova receita', 'erros' => $erros, 'f' => $post ? $_POST : []]);

    case 'importar':
        $versaoDe = $id ?: null;
        $texto = '';
        $erros = [];
        if ($versaoDe) {
            [$linha] = $abrirReceita($versaoDe);
            $texto = $linha['conteudo'];
        }
        if ($post) {
            $texto = is_string($_POST['json'] ?? null) ? $_POST['json'] : '';
            $envio = $_FILES['arquivo'] ?? null;
            if (is_array($envio) && $envio['error'] === UPLOAD_ERR_OK && $envio['size'] <= TAMANHO_MAXIMO) {
                $texto = file_get_contents($envio['tmp_name']);
            } elseif (is_array($envio) && $envio['error'] !== UPLOAD_ERR_NO_FILE) {
                $erros[] = ['caminho' => 'arquivo', 'mensagem' => 'não foi possível receber o arquivo; o limite é 1 MB'];
            }
            if (strlen($texto) > TAMANHO_MAXIMO) {
                $erros[] = ['caminho' => 'arquivo', 'mensagem' => 'passa do limite de 1 MB'];
                $texto = '';
            }
            $erros = $erros ?: $guardar(preg_replace('/^\xEF\xBB\xBF/', '', $texto), $versaoDe);
            http_response_code(422);
        }
        mostrar('importar', ['titulo' => $versaoDe ? 'Nova versão' : 'Importar receita', 'erros' => $erros, 'texto' => $texto, 'versaoDe' => $versaoDe]);

    case 'exemplo':
        if ($post) {
            $qual = is_string($_POST['qual'] ?? null) ? $_POST['qual'] : '';
            $guardar(file_get_contents(__DIR__ . '/../exemplos/' . (EXEMPLOS[$qual] ?? naoEncontrado())[0]), null);
        }
        irPara('p=lista');

    case 'receita':
        [$linha, $r] = $abrirReceita($id);
        mostrar('receita', ['titulo' => $linha['nome'], 'linha' => $linha, 'r' => $r,
            'avisos' => Receita::analisar($linha['conteudo'])['avisos'], 'comparacoes' => $banco->comparacoes($id)]);

    case 'baixar':
        [$linha] = $abrirReceita($id);
        header('Content-Type: application/json; charset=utf-8');
        header("Content-Disposition: attachment; filename=\"receita_$id.json\"");
        echo $linha['conteudo'];
        exit;

    case 'apagar':
        if ($post) {
            $abrirReceita($id);
            if ($banco->apagarReceita($id)) {
                avisar('Receita apagada.');
                irPara('p=lista');
            }
            avisar('Esta receita tem comparações. Apague-as antes de apagar a receita.');
        }
        irPara("p=receita&id=$id");

    case 'comparar':
        [$linha, $r] = $abrirReceita($id);
        $erros = [];
        $f = [];
        if ($post) {
            $f = $_POST;
            $nome = is_string($f['nome'] ?? null) ? trim($f['nome']) : '';
            if ($nome === '' || mb_strlen($nome) > 200) {
                $erros[] = ['caminho' => 'Nome da cópia', 'mensagem' => 'precisa ter de 1 a 200 caracteres'];
            }
            $medidas = [];
            foreach ($r->criterios_de_aceitacao as $n => $c) {
                $lidos = [];
                foreach (['valor', 'incerteza'] as $campo) {
                    $t = is_string($f[$campo][$n] ?? null) ? trim($f[$campo][$n]) : '';
                    $lidos[$campo] = $t === '' ? null : lerNumero($t);
                    if ($t !== '' && ($lidos[$campo] === null || ($campo === 'incerteza' && $lidos[$campo] < 0))) {
                        $erros[] = ['caminho' => rotulo($c->propriedade), 'mensagem' => "\"$t\" não é um número válido para $campo"];
                    }
                }
                if ($lidos['valor'] === null && $lidos['incerteza'] !== null) {
                    $erros[] = ['caminho' => rotulo($c->propriedade), 'mensagem' => 'há incerteza, mas falta o valor'];
                }
                $medidas[$c->propriedade] = $lidos;
            }
            if (!$erros && !array_filter($medidas, fn($m) => $m['valor'] !== null)) {
                $erros[] = ['caminho' => 'Medidas', 'mensagem' => 'preencha pelo menos um valor da cópia'];
            }
            if (!$erros) {
                $res = Comparacao::comparar($r, $medidas);
                irPara('p=comparacao&id=' . $banco->salvarComparacao($id, $nome, $res['resultado'], $res['itens']));
            }
            http_response_code(422);
        } elseif ($de = filter_input(INPUT_GET, 'de', FILTER_VALIDATE_INT)) {
            [$outra, $o] = $abrirReceita($de);
            $valores = Receita::valores($o);
            $f['nome'] = $outra['nome'];
            foreach ($r->criterios_de_aceitacao as $n => $c) {
                $f['valor'][$n] = campoNumero($valores[$c->propriedade]['valor'] ?? null);
                $f['incerteza'][$n] = campoNumero($valores[$c->propriedade]['incerteza'] ?? null);
            }
        }
        $outras = array_filter($banco->listarReceitas(), fn($x) => (int) $x['id'] !== $id);
        mostrar('comparar', ['titulo' => 'Comparar uma cópia', 'linha' => $linha, 'r' => $r, 'f' => $f, 'erros' => $erros, 'outras' => $outras, 'de' => $de ?? null]);

    case 'comparacao':
        $c = $banco->comparacao($id) ?? naoEncontrado();
        [$linha] = $abrirReceita((int) $c['receita_id']);
        mostrar('comparacao', ['titulo' => $c['nome'], 'c' => $c, 'linha' => $linha, 'itens' => json_decode($c['itens'], true, 16, JSON_THROW_ON_ERROR)]);

    case 'apagar_comparacao':
        $c = $banco->comparacao($id) ?? naoEncontrado();
        if ($post) {
            $banco->apagarComparacao($id);
            avisar('Comparação apagada.');
        }
        irPara('p=receita&id=' . (int) $c['receita_id']);

    default:
        naoEncontrado();
}
