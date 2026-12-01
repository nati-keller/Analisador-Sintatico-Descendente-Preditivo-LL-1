# Analisador Sintático Descendente Preditivo LL(1)

Trabalho da disciplina de Linguagens Formais e Compiladores (UNISC, Prof. Rafael Peiter). O sistema lê uma gramática livre de contexto, calcula os conjuntos
FIRST e FOLLOW, monta a tabela preditiva M e reconhece uma sentença usando uma pilha.

Feito em PHP puro + HTML, sem framework, sem banco de dados, sem bibliotecas externas e sem JavaScript.

## Como rodar

Requisito: PHP 8 ou superior.

Dentro da pasta do projeto:

```bash
php -S localhost:8000
```

Depois abra <http://localhost:8000> no navegador, edite a gramática e a sentença e clique em **Executar**.

## Arquivos

| Arquivo       | Função                                                                 |
|---------------|------------------------------------------------------------------------|
| `index.php`   | Formulário e exibição de todos os resultados                           |
| `grammar.php` | Lê o texto da gramática, monta os arrays e faz as verificações         |
| `first.php`   | Calcula o FIRST (ponto fixo), guardando cada iteração                  |
| `follow.php`  | Calcula o FOLLOW (ponto fixo), guardando cada iteração                 |
| `table.php`   | Monta a tabela preditiva M e detecta conflitos                         |
| `parser.php`  | Reconhece a sentença com a pilha, guardando cada passo                 |
| `style.css`   | Estilo da página                                                       |

## Formato da gramática

- Uma produção por linha: `A -> símbolos`.
- Alternativas separadas por `|`.
- Símbolos separados por espaço.
- `&` representa o vazio (ε).
- Não-terminal é todo símbolo que aparece do lado esquerdo de alguma produção; o resto é terminal.
- O lado esquerdo da primeira linha é o símbolo inicial.
- `$` é o marcador de fim de entrada (adicionado automaticamente na sentença).
- Um símbolo do lado direito que começa com letra **maiúscula** e não tem produção é considerado
  um não-terminal não definido (erro semântico).

Internamente a gramática vira um array:

```php
$productions = [
  "E"  => [["T", "E'"]],
  "E'" => [["+", "T", "E'"], ["&"]],
];
```

## Etapas mostradas na página

1. **Gramática lida**: símbolo inicial, não-terminais, terminais e produções.
2. **Verificações semânticas**: não-terminal sem produção e recursão à esquerda direta. Se houver erro, a análise para.
3. **FIRST**: uma tabela por iteração (as células que mudaram ficam em amarelo) e o resultado final.
4. **FOLLOW**: mesma ideia do FIRST.
5. **Tabela M**: para cada `A -> α`, coloca a produção em `M[A, a]` para cada `a` em `FIRST(α) - {&}`;
   se `&` está em `FIRST(α)`, coloca também em `M[A, b]` para cada `b` em `FOLLOW(A)`.
   Células com mais de uma produção são conflitos (vermelho) e a gramática não é LL(1).
6. **Reconhecimento**: tabela `Passo | Pilha | Entrada | Ação` e o resultado final (ACEITA ou REJEITADA).

## Exemplos de entrada

**Gramática de expressões (LL(1))**

```
E  -> T E'
E' -> + T E' | &
T  -> F T'
T' -> * F T' | &
F  -> ( E ) | id
```

- `id + id * id` → sentença aceita
- `id + * id` → sentença rejeitada

**Conflito na tabela (não é LL(1))**

```
S -> a b | a c
```

**Recursão à esquerda**

```
E -> E + T | T
T -> id
```

**Não-terminal não definido**

```
S -> A b
A -> a B
```
