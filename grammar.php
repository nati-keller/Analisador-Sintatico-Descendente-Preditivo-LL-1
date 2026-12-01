<?php

// Lê o texto da gramática e monta as produções, terminais e não-terminais
function read_grammar(string $text): array
{
    $productions = [];
    $errors = [];
    $start = null;

    foreach (preg_split('/\R/', $text) as $index => $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }

        $lineNumber = $index + 1;
        $parts = explode('->', $line, 2);
        $left = trim($parts[0]);

        if (count($parts) !== 2 || $left === '' || str_contains($left, ' ')) {
            $errors[] = "Linha $lineNumber: formato inválido. Use 'A -> símbolos | símbolos'.";
            continue;
        }

        if ($start === null) {
            $start = $left;
        }

        foreach (explode('|', $parts[1]) as $alternative) {
            $symbols = preg_split('/\s+/', trim($alternative), -1, PREG_SPLIT_NO_EMPTY);
            if (count($symbols) === 0) {
                $errors[] = "Linha $lineNumber: alternativa vazia em '$left'. Use & para representar o vazio.";
                continue;
            }
            $productions[$left][] = $symbols;
        }
    }

    if ($start === null) {
        $errors[] = 'A gramática está vazia.';
    }

    $terminals = [];
    foreach ($productions as $alternatives) {
        foreach ($alternatives as $symbols) {
            foreach ($symbols as $symbol) {
                $isTerminal = !isset($productions[$symbol]) && $symbol !== '&' && !looks_like_non_terminal($symbol);
                if ($isTerminal && !in_array($symbol, $terminals)) {
                    $terminals[] = $symbol;
                }
            }
        }
    }

    return [
        'productions' => $productions,
        'nonTerminals' => array_keys($productions),
        'terminals' => $terminals,
        'start' => $start,
        'errors' => $errors,
    ];
}

// Símbolo que começa com letra maiúscula é tratado como não-terminal
function looks_like_non_terminal(string $symbol): bool
{
    return preg_match('/^[A-Z]/', $symbol) === 1;
}

// Verificações semânticas: não-terminal sem produção e recursão à esquerda direta
function check_grammar(array $grammar): array
{
    $errors = [];
    $productions = $grammar['productions'];

    foreach ($productions as $left => $alternatives) {
        foreach ($alternatives as $symbols) {
            $production = format_production($left, $symbols);

            foreach ($symbols as $symbol) {
                if (!isset($productions[$symbol]) && looks_like_non_terminal($symbol)) {
                    $errors[] = "O não-terminal '$symbol' é usado em '$production', mas não possui nenhuma produção.";
                }
            }

            if ($symbols[0] === $left) {
                $errors[] = "Recursão à esquerda direta em '$production'.";
            }
        }
    }

    return array_values(array_unique($errors));
}

// Transforma uma produção em texto, ex.: "E -> T E'"
function format_production(string $left, array $symbols): string
{
    return $left . ' -> ' . implode(' ', $symbols);
}

// Transforma um conjunto em texto, ex.: "{ +, & }"
function format_set(array $set): string
{
    return '{ ' . implode(', ', $set) . ' }';
}

// Adiciona um valor ao conjunto e diz se ele era novo
function add_to_set(array &$set, string $value): bool
{
    if (in_array($value, $set, true)) {
        return false;
    }
    $set[] = $value;
    return true;
}
