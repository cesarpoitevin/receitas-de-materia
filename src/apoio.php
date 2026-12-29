<?php
declare(strict_types=1);

function e(mixed $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Aceita vírgula ou ponto decimal. Devolve null se houver dúvida, como em "1.234,5". */
function lerNumero(string $texto): ?float
{
    $texto = str_replace('−', '-', trim($texto));
    if (!preg_match('/^[+-]?\d+([.,]\d+)?([eE][+-]?\d{1,3})?$/', $texto)) {
        return null;
    }
    $v = (float) str_replace(',', '.', $texto);
    return is_finite($v) ? $v : null;
}

/** Número com vírgula decimal, sem ruído de ponto flutuante. */
function numero(int|float|null $v): string
{
    if ($v === null) {
        return '–';
    }
    if ($v != 0 && (abs($v) >= 1e7 || abs($v) < 1e-5)) {
        $exp = (int) floor(log10(abs($v)));
        $sobre = strtr((string) $exp, ['-' => '⁻', '0' => '⁰', '1' => '¹', '2' => '²', '3' => '³', '4' => '⁴', '5' => '⁵', '6' => '⁶', '7' => '⁷', '8' => '⁸', '9' => '⁹']);
        return numero(round($v / 10 ** $exp, 3)) . ' × 10' . $sobre;
    }
    return strtr(rtrim(rtrim(number_format($v, 6, '.', ''), '0'), '.'), ['.' => ',', '-' => '−']);
}

/** Texto para um campo de formulário: mantém o hífen comum. */
function campoNumero(int|float|null $v): string
{
    return $v === null ? '' : str_replace('.', ',', rtrim(rtrim(number_format($v, 8, '.', ''), '0'), '.'));
}

function rotulo(string $propriedade): string
{
    if (preg_match('/^fracao_([A-Z][a-z]?)$/', $propriedade, $m)) {
        return "Fração de {$m[1]}";
    }
    return [
        'densidade_g_cm3' => 'Densidade (g/cm³)',
        'alfa_primeiros_vizinhos' => 'Tendência entre vizinhos (α₁)',
        'parametro_a_nm' => 'Parâmetro de rede (nm)',
    ][$propriedade] ?? $propriedade;
}

function incerteza(mixed $i): string
{
    return match (true) {
        is_array($i)  => 'de ' . numero($i[0]) . ' a ' . numero($i[1]),
        $i === null   => 'não informada',
        default       => '± ' . numero($i),
    };
}

function unidade(string $u): string
{
    return $u === '1' ? '' : str_replace('cm3', 'cm³', $u);
}

function dataHora(string $d): string
{
    return date('d/m/Y H:i', strtotime($d));
}

function tokenCsrf(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function campoCsrf(): string
{
    return '<input type="hidden" name="csrf" value="' . e(tokenCsrf()) . '">';
}

function avisar(string $mensagem): void
{
    $_SESSION['aviso'] = $mensagem;
}

function irPara(string $destino): never
{
    header('Location: ?' . $destino, true, 303);
    exit;
}

function mostrar(string $tela, array $dados = []): never
{
    extract($dados, EXTR_SKIP);
    ob_start();
    require __DIR__ . "/telas/$tela.php";
    $conteudo = ob_get_clean();
    $aviso = $_SESSION['aviso'] ?? null;
    unset($_SESSION['aviso']);
    require __DIR__ . '/telas/base.php';
    exit;
}

function naoEncontrado(): never
{
    http_response_code(404);
    mostrar('nao_encontrado', ['titulo' => 'Não encontrado']);
}

/** Régua de um critério: faixa de tolerância, alvo e valor medido com a sua margem. */
function regua(array $i): string
{
    if ($i['valor'] === null) {
        return '';
    }
    $inc = $i['incerteza'] ?? 0;
    $menor = min($i['alvo'] - $i['tolerancia'], $i['valor'] - $inc);
    $maior = max($i['alvo'] + $i['tolerancia'], $i['valor'] + $inc);
    $sobra = ($maior - $menor) * 0.08;
    $x = fn(float $v): string => sprintf('%.2f', 6 + 288 * ($v - $menor + $sobra) / ($maior - $menor + 2 * $sobra));
    $de = $x($i['alvo'] - $i['tolerancia']);
    $ate = $x($i['alvo'] + $i['tolerancia']);
    $texto = 'Alvo ' . numero($i['alvo']) . ', tolerância ' . numero($i['tolerancia']) . ', medido ' . numero($i['valor']);
    return '<svg class="regua" viewBox="0 0 300 34" role="img" aria-label="' . e($texto) . '">'
        . '<line x1="6" y1="17" x2="294" y2="17" class="eixo"/>'
        . "<rect x=\"$de\" y=\"7\" width=\"" . sprintf('%.2f', (float) $ate - (float) $de) . '" height="20" class="faixa"/>'
        . '<line x1="' . $x($i['alvo']) . '" y1="4" x2="' . $x($i['alvo']) . '" y2="30" class="alvo"/>'
        . '<line x1="' . $x($i['valor'] - $inc) . '" y1="17" x2="' . $x($i['valor'] + $inc) . '" y2="17" class="margem ' . e($i['resultado']) . '"/>'
        . '<circle cx="' . $x($i['valor']) . '" cy="17" r="5.5" class="ponto ' . e($i['resultado']) . '"/></svg>';
}
