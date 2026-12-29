<?php
declare(strict_types=1);

/**
 * Validador de JSON Schema com as palavras-chave que o formato da receita usa.
 * Uma palavra-chave desconhecida gera exceção, para nunca ser ignorada em silêncio.
 * Os dados devem vir de json_decode SEM o modo associativo.
 */
final class ValidadorSchema
{
    private const ANOTACOES = ['$schema', '$defs', '$id', 'title', 'description', 'then'];

    public function __construct(private stdClass $raiz)
    {
    }

    /** @return list<array{caminho:string, mensagem:string}> */
    public function validar(mixed $dado): array
    {
        return $this->checar($dado, $this->raiz, '');
    }

    private function checar(mixed $d, stdClass $s, string $em): array
    {
        $erros = [];
        $erro = function (string $m, ?string $onde = null) use (&$erros, $em) {
            $erros[] = ['caminho' => $onde ?? $em, 'mensagem' => $m];
        };
        $numero = is_int($d) || is_float($d);

        foreach (get_object_vars($s) as $chave => $r) {
            switch ($chave) {
                case '$ref':
                    array_push($erros, ...$this->checar($d, $this->resolver($r), $em));
                    break;
                case 'type':
                    $tipos = (array) $r;
                    if (!array_filter($tipos, fn($t) => $this->ehTipo($d, $t))) {
                        $erro('precisa ser ' . implode(' ou ', array_map([$this, 'nomeTipo'], $tipos)));
                    }
                    break;
                case 'const':
                    if ($d !== $r) {
                        $erro('precisa ser "' . $r . '"');
                    }
                    break;
                case 'enum':
                    if (!in_array($d, $r, true)) {
                        $erro('precisa ser um destes: ' . implode(', ', $r));
                    }
                    break;
                case 'required':
                    if ($d instanceof stdClass) {
                        foreach ($r as $campo) {
                            if (!property_exists($d, $campo)) {
                                $erro('campo obrigatório ausente', self::juntar($em, $campo));
                            }
                        }
                    }
                    break;
                case 'properties':
                    if ($d instanceof stdClass) {
                        foreach (get_object_vars($r) as $campo => $sub) {
                            if (property_exists($d, (string) $campo)) {
                                array_push($erros, ...$this->checar($d->{$campo}, $sub, self::juntar($em, (string) $campo)));
                            }
                        }
                    }
                    break;
                case 'additionalProperties':
                    if ($r !== false) {
                        throw new LogicException('additionalProperties só é aceito como false');
                    }
                    if ($d instanceof stdClass) {
                        foreach (array_keys(get_object_vars($d)) as $campo) {
                            if (!isset($s->properties->{$campo})) {
                                $erro('campo não previsto no formato', self::juntar($em, (string) $campo));
                            }
                        }
                    }
                    break;
                case 'items':
                    if (is_array($d)) {
                        foreach ($d as $i => $item) {
                            array_push($erros, ...$this->checar($item, $r, $em . '[' . ($i + 1) . ']'));
                        }
                    }
                    break;
                case 'minItems':
                    if (is_array($d) && count($d) < $r) {
                        $erro("precisa ter pelo menos $r item(ns)");
                    }
                    break;
                case 'maxItems':
                    if (is_array($d) && count($d) > $r) {
                        $erro("pode ter no máximo $r item(ns)");
                    }
                    break;
                case 'minimum':
                    if ($numero && $d < $r) {
                        $erro("não pode ser menor que $r");
                    }
                    break;
                case 'maximum':
                    if ($numero && $d > $r) {
                        $erro("não pode ser maior que $r");
                    }
                    break;
                case 'exclusiveMinimum':
                    if ($numero && $d <= $r) {
                        $erro("precisa ser maior que $r");
                    }
                    break;
                case 'pattern':
                    if (is_string($d) && !preg_match('~' . str_replace('~', '\~', $r) . '~u', $d)) {
                        $erro('tem um formato inválido');
                    }
                    break;
                case 'anyOf':
                    if (!array_filter($r, fn($sub) => $this->checar($d, $sub, $em) === [])) {
                        $erro('não corresponde a nenhuma das formas aceitas');
                    }
                    break;
                case 'allOf':
                    foreach ($r as $sub) {
                        array_push($erros, ...$this->checar($d, $sub, $em));
                    }
                    break;
                case 'if':
                    if (isset($s->then) && $this->checar($d, $r, $em) === []) {
                        array_push($erros, ...$this->checar($d, $s->then, $em));
                    }
                    break;
                default:
                    if (!in_array($chave, self::ANOTACOES, true)) {
                        throw new LogicException("Palavra-chave de schema não suportada: $chave");
                    }
            }
        }
        return array_values(array_unique($erros, SORT_REGULAR));
    }

    private static function juntar(string $em, string $campo): string
    {
        return $em === '' ? $campo : "$em.$campo";
    }

    private function resolver(string $ref): stdClass
    {
        $no = $this->raiz;
        foreach (explode('/', substr($ref, 2)) as $parte) {
            $no = $no->{$parte} ?? throw new LogicException("Referência não encontrada: $ref");
        }
        return $no;
    }

    private function ehTipo(mixed $d, string $t): bool
    {
        return match ($t) {
            'object'  => $d instanceof stdClass,
            'array'   => is_array($d),
            'string'  => is_string($d),
            'number'  => is_int($d) || is_float($d),
            'boolean' => is_bool($d),
            'null'    => $d === null,
            default   => throw new LogicException("Tipo não suportado: $t"),
        };
    }

    private function nomeTipo(string $t): string
    {
        return ['object' => 'um objeto', 'array' => 'uma lista', 'string' => 'um texto',
                'number' => 'um número', 'boolean' => 'verdadeiro ou falso', 'null' => 'vazio (null)'][$t] ?? $t;
    }
}
