<?php

require 'grammar.php';
require 'first.php';
require 'follow.php';
require 'table.php';
require 'parser.php';

// Valores iniciais do formulário
$defaultGrammar = "E  -> T E'\nE' -> + T E' | &\nT  -> F T'\nT' -> * F T' | &\nF  -> ( E ) | id";
$grammarText = $_POST['grammar'] ?? $defaultGrammar;
$sentence = $_POST['sentence'] ?? 'id + id * id';
$executed = $_SERVER['REQUEST_METHOD'] === 'POST';

// Executa todas as etapas do analisador
if ($executed) {
    $grammar = read_grammar($grammarText);
    $errors = array_merge($grammar['errors'], check_grammar($grammar));

    if (count($errors) === 0) {
        $first = compute_first($grammar);
        $follow = compute_follow($grammar, $first['result']);
        $table = build_table($grammar, $first['result'], $follow['result']);

        if (count($table['conflicts']) === 0) {
            $parse = parse_sentence($grammar, $table['table'], $sentence);
        }
    }
}

// Escapa texto para exibir no HTML
function h(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

// Mostra uma tabela de conjuntos (FIRST ou FOLLOW), destacando o que mudou
function show_sets(array $sets, string $label, array $previous = []): void
{
    echo '<table><tr><th>Não-terminal</th><th>' . h($label) . '</th></tr>';
    foreach ($sets as $nonTerminal => $set) {
        $changed = $previous !== [] && $set !== $previous[$nonTerminal];
        $class = $changed ? ' class="changed"' : '';
        echo '<tr><td>' . h($nonTerminal) . '</td><td' . $class . '>' . h(format_set($set)) . '</td></tr>';
    }
    echo '</table>';
}

// Mostra todas as iterações de um cálculo (FIRST ou FOLLOW)
function show_iterations(array $iterations, string $label): void
{
    $previous = [];
    foreach ($iterations as $number => $iteration) {
        $note = $iteration['changed'] ? 'houve mudanças' : 'nada mudou, fim do algoritmo';
        echo '<h3>Iteração ' . ($number + 1) . ' <small>(' . $note . ')</small></h3>';
        show_sets($iteration['sets'], $label, $previous);
        $previous = $iteration['sets'];
    }
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Analisador Sintático LL(1)</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<main>
    <h1>Analisador Sintático Descendente Preditivo LL(1)</h1>

    <form method="post">
        <label for="grammar">Gramática (uma produção por linha, alternativas com |, vazio = &amp;)</label>
        <textarea id="grammar" name="grammar" rows="8"><?= h($grammarText) ?></textarea>

        <label for="sentence">Sentença (tokens separados por espaço)</label>
        <input id="sentence" name="sentence" type="text" value="<?= h($sentence) ?>">

        <button type="submit">Executar</button>
    </form>

    <?php if ($executed): ?>

        <section>
            <h2>1. Gramática lida</h2>
            <p><strong>Símbolo inicial:</strong> <?= h($grammar['start'] ?? '-') ?></p>
            <p><strong>Não-terminais:</strong> <?= h(format_set($grammar['nonTerminals'])) ?></p>
            <p><strong>Terminais:</strong> <?= h(format_set($grammar['terminals'])) ?></p>
            <table>
                <tr><th>Produções</th></tr>
                <?php foreach ($grammar['productions'] as $left => $alternatives): ?>
                    <?php foreach ($alternatives as $symbols): ?>
                        <tr><td><?= h(format_production($left, $symbols)) ?></td></tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </table>
        </section>

        <section>
            <h2>2. Verificações semânticas</h2>
            <?php if (count($errors) > 0): ?>
                <div class="error">
                    <strong>A gramática possui erros. A análise foi interrompida.</strong>
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= h($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php else: ?>
                <div class="success">Nenhum erro encontrado.</div>
            <?php endif; ?>
        </section>

        <?php if (count($errors) === 0): ?>

            <section>
                <h2>3. FIRST</h2>
                <?php show_iterations($first['iterations'], 'FIRST'); ?>
                <h3>Resultado final</h3>
                <?php show_sets($first['result'], 'FIRST'); ?>
            </section>

            <section>
                <h2>4. FOLLOW</h2>
                <?php show_iterations($follow['iterations'], 'FOLLOW'); ?>
                <h3>Resultado final</h3>
                <?php show_sets($follow['result'], 'FOLLOW'); ?>
            </section>

            <section>
                <h2>5. Tabela preditiva M</h2>
                <table>
                    <tr>
                        <th>M</th>
                        <?php foreach ($table['columns'] as $column): ?>
                            <th><?= h($column) ?></th>
                        <?php endforeach; ?>
                    </tr>
                    <?php foreach ($table['table'] as $nonTerminal => $row): ?>
                        <tr>
                            <th><?= h($nonTerminal) ?></th>
                            <?php foreach ($row as $cell): ?>
                                <td class="<?= count($cell) > 1 ? 'conflict' : '' ?>">
                                    <?php foreach ($cell as $symbols): ?>
                                        <div><?= h(format_production($nonTerminal, $symbols)) ?></div>
                                    <?php endforeach; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </table>

                <?php if (count($table['conflicts']) > 0): ?>
                    <div class="error">
                        <strong>A gramática NÃO é LL(1): existem conflitos na tabela.</strong>
                        <ul>
                            <?php foreach ($table['conflicts'] as $conflict): ?>
                                <li><?= h($conflict) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php else: ?>
                    <div class="success">Nenhum conflito: a gramática é LL(1).</div>
                <?php endif; ?>
            </section>

            <?php if (isset($parse)): ?>
                <section>
                    <h2>6. Reconhecimento da sentença</h2>
                    <table>
                        <tr><th>Passo</th><th>Pilha (topo à direita)</th><th>Entrada</th><th>Ação</th></tr>
                        <?php foreach ($parse['steps'] as $number => $step): ?>
                            <tr class="<?= str_starts_with($step['action'], 'Erro') ? 'conflict' : '' ?>">
                                <td><?= $number + 1 ?></td>
                                <td class="mono"><?= h($step['stack']) ?></td>
                                <td class="mono"><?= h($step['input']) ?></td>
                                <td><?= h($step['action']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </table>

                    <?php if ($parse['accepted']): ?>
                        <div class="success"><strong>Sentença ACEITA.</strong> <?= h($parse['message']) ?></div>
                    <?php else: ?>
                        <div class="error"><strong>Sentença REJEITADA.</strong> <?= h($parse['message']) ?></div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

        <?php endif; ?>

    <?php endif; ?>
</main>
</body>
</html>
