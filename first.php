<?php

// Calcula o FIRST de uma sequência de símbolos (lado direito de uma produção)
function first_of_sequence(array $symbols, array $first, array $productions): array
{
    $result = [];

    foreach ($symbols as $symbol) {
        if ($symbol === '&') {
            continue;
        }

        if (!isset($productions[$symbol])) {
            add_to_set($result, $symbol);
            return $result;
        }

        foreach ($first[$symbol] as $value) {
            if ($value !== '&') {
                add_to_set($result, $value);
            }
        }

        if (!in_array('&', $first[$symbol], true)) {
            return $result;
        }
    }

    add_to_set($result, '&');
    return $result;
}

// Calcula o FIRST de cada não-terminal, guardando o estado de cada iteração
function compute_first(array $grammar): array
{
    $productions = $grammar['productions'];
    $first = array_fill_keys($grammar['nonTerminals'], []);
    $iterations = [];

    do {
        $changed = false;

        foreach ($productions as $left => $alternatives) {
            foreach ($alternatives as $symbols) {
                foreach (first_of_sequence($symbols, $first, $productions) as $value) {
                    if (add_to_set($first[$left], $value)) {
                        $changed = true;
                    }
                }
            }
        }

        $iterations[] = ['sets' => $first, 'changed' => $changed];
    } while ($changed);

    return ['iterations' => $iterations, 'result' => $first];
}
