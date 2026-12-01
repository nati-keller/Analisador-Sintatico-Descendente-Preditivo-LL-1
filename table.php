<?php

// Monta a tabela preditiva M e detecta conflitos
function build_table(array $grammar, array $first, array $follow): array
{
    $productions = $grammar['productions'];
    $columns = array_merge($grammar['terminals'], ['$']);
    $table = [];

    foreach ($grammar['nonTerminals'] as $nonTerminal) {
        $table[$nonTerminal] = array_fill_keys($columns, []);
    }

    foreach ($productions as $left => $alternatives) {
        foreach ($alternatives as $symbols) {
            $firstOfAlpha = first_of_sequence($symbols, $first, $productions);

            foreach ($firstOfAlpha as $terminal) {
                if ($terminal !== '&') {
                    $table[$left][$terminal][] = $symbols;
                }
            }

            if (in_array('&', $firstOfAlpha, true)) {
                foreach ($follow[$left] as $terminal) {
                    $table[$left][$terminal][] = $symbols;
                }
            }
        }
    }

    $conflicts = [];
    foreach ($table as $nonTerminal => $row) {
        foreach ($row as $terminal => $cell) {
            if (count($cell) > 1) {
                $conflicts[] = "M[$nonTerminal, $terminal] possui " . count($cell) . ' produções.';
            }
        }
    }

    return ['table' => $table, 'columns' => $columns, 'conflicts' => $conflicts];
}
