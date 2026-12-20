<?php

namespace Compiler;

/**
 * Parser クラス
 * 
 * トークナイズされたトークン連結リストを受け取り、再帰降下構文解析（Recursive Descent Parsing）によって
 * 抽象構文木（AST: Abstract Syntax Tree）を構築する構文解析器（パーサ）です。
 * 
 * 【文法規則 (EBNF)】
 * program    = stmt*
 * stmt       = "return" expr ";"
 *            | "if" "(" expr ")" stmt ("else" stmt)?
 *            | "for" "(" expr? ";" expr? ";" expr? ")" stmt
 *            | "while" "(" expr ")" stmt
 *            | "{" stmt* "}"
 *            | ";"
 *            | expr ";"
 * expr       = assign
 * assign     = equality ("=" assign)?
 * equality   = relational ("==" relational | "!=" relational)*
 * relational = add ("<" add | "<=" add | ">" add | ">=" add)*
 * add        = mul ("+" mul | "-" mul)*
 * mul        = unary ("*" unary | "/" unary)*
 * unary      = ("+" | "-")? unary
 *            | "*" unary
 *            | "&" unary
 *            | primary
 * primary    = num | ident | "(" expr ")"
 */
class Parser {

    private string $input = '';
    private Token $token;

    /** @var array<string, LVar> 登録されたローカル変数のマップ ($name => LVar) */
    private array $locals = [];

    /**
     * トークン連結リストを構文解析し、ASTノードの配列を返します。
     * (program = stmt*)
     *
     * @param string $input ソースコード全体の文字列 (エラー表示用)
     * @param Token $token トークン連結リストの先頭ノード
     * @return array<Node> 構築された AST ノードの配列
     */
    public function parse(string $input, Token $token): array {
        $this->input = $input;
        $this->token = $token;
        $this->locals = [];

        $code = [];
        // EOFに達するまで複数の文 (stmt) を順に解析します
        while ($this->token->kind !== TokenKind::EOF) {
            $code[] = $this->stmt();
        }

        return $code;
    }

    /**
     * 解析中に登録されたローカル変数のリストを返します。
     *
     * @return array<string, LVar>
     */
    public function getLocals(): array {
        return $this->locals;
    }

    /**
     * 名前からローカル変数を検索します。存在しない場合は null を返します。
     *
     * @param string $name 変数名
     * @return LVar|null
     */
    private function findLVar(string $name): ?LVar {
        return $this->locals[$name] ?? null;
    }

    /**
     * 新しいローカル変数を登録、または既存のローカル変数を取得します。
     * オフセットは既存の変数の個数に基づいて自動的に計算されます (8, 16, 24...)。
     *
     * @param string $name 変数名
     * @return LVar
     */
    private function registerLVar(string $name): LVar {
        $lvar = $this->findLVar($name);
        if ($lvar !== null) {
            return $lvar;
        }

        // 新しいローカル変数のオフセットを計算 (8, 16, 24...)
        $offset = (count($this->locals) + 1) * 8;
        $lvar = new LVar($name, $offset);
        $this->locals[$name] = $lvar;
        return $lvar;
    }

    /**
     * stmt = "return" expr ";"
     *      | "if" "(" expr ")" stmt ("else" stmt)?
     *      | "for" "(" expr? ";" expr? ";" expr? ")" stmt
     *      | "while" "(" expr ")" stmt
     *      | "{" stmt* "}"
     *      | ";"
     *      | expr ";"
     * 文を解析します
     *
     * @return Node
     */
    private function stmt(): Node {
        // "return" 文の解析
        if ($tok = $this->consume('return')) {
            $node = new Node(NodeKind::RETURN, $this->expr(), tok: $tok);
            $this->expect(';');
            return $node;
        }

        // "if" 文の解析
        if ($tok = $this->consume('if')) {
            $this->expect('(');
            $cond = $this->expr();
            $this->expect(')');
            $then = $this->stmt();
            $els = null;
            if ($this->consume('else')) {
                $els = $this->stmt();
            }
            return new Node(
                kind: NodeKind::IF,
                cond: $cond,
                then: $then,
                els: $els,
                tok: $tok
            );
        }

        // "for" 文の解析
        if ($tok = $this->consume('for')) {
            $this->expect('(');

            $init = null;
            if (!$this->consume(';')) {
                $init = $this->expr();
                $this->expect(';');
            }

            $cond = null;
            if (!$this->consume(';')) {
                $cond = $this->expr();
                $this->expect(';');
            }

            $inc = null;
            if (!$this->consume(')')) {
                $inc = $this->expr();
                $this->expect(')');
            }

            $then = $this->stmt();

            return new Node(
                kind: NodeKind::FOR,
                cond: $cond,
                then: $then,
                init: $init,
                inc: $inc,
                tok: $tok
            );
        }

        // "while" 文の解析
        if ($tok = $this->consume('while')) {
            $this->expect('(');
            $cond = $this->expr();
            $this->expect(')');
            $then = $this->stmt();
            return new Node(
                kind: NodeKind::WHILE,
                cond: $cond,
                then: $then,
                tok: $tok
            );
        }

        // "{" stmt* "}" ブロック文（複文）の解析
        if ($tok = $this->consume('{')) {
            $body = [];
            while (!$this->consume('}')) {
                if ($this->token->kind === TokenKind::EOF) {
                    Compiler::errorAt($this->input, $this->token->pos, "'}' がありません");
                }
                $body[] = $this->stmt();
            }
            return new Node(kind: NodeKind::BLOCK, body: $body, tok: $tok);
        }

        // 空文 (";") の解析
        if ($tok = $this->consume(';')) {
            return new Node(NodeKind::NULL_STMT, tok: $tok);
        }

        // 式文 (expr ";") の解析
        $node = $this->expr();
        $this->expect(';');
        return $node;
    }

    /**
     * expr = assign
     * 式（最上位）を解析します
     *
     * @return Node
     */
    private function expr(): Node {
        return $this->assign();
    }

    /**
     * assign = equality ("=" assign)?
     * 代入式を解析します (右結合)
     *
     * @return Node
     */
    private function assign(): Node {
        $node = $this->equality();
        if ($tok = $this->consume('=')) {
            $node = new Node(NodeKind::ASSIGN, $node, $this->assign(), tok: $tok);
        }
        return $node;
    }

    /**
     * equality = relational ("==" relational | "!=" relational)*
     * 等式演算子 (==, !=) を解析します（優先度: 低）
     *
     * @return Node
     */
    private function equality(): Node {
        $node = $this->relational();

        while (true) {
            if ($tok = $this->consume('==')) {
                $node = new Node(NodeKind::EQ, $node, $this->relational(), tok: $tok);
            } elseif ($tok = $this->consume('!=')) {
                $node = new Node(NodeKind::NE, $node, $this->relational(), tok: $tok);
            } else {
                return $node;
            }
        }
    }

    /**
     * relational = add ("<" add | "<=" add | ">" add | ">=" add)*
     * 比較演算子 (<, <=, >, >=) を解析します（優先度: やや低）
     *
     * @return Node
     */
    private function relational(): Node {
        $node = $this->add();

        while (true) {
            if ($tok = $this->consume('<')) {
                $node = new Node(NodeKind::LT, $node, $this->add(), tok: $tok);
            } elseif ($tok = $this->consume('<=')) {
                $node = new Node(NodeKind::LE, $node, $this->add(), tok: $tok);
            } elseif ($tok = $this->consume('>')) {
                $node = new Node(NodeKind::LT, $this->add(), $node, tok: $tok);
            } elseif ($tok = $this->consume('>=')) {
                $node = new Node(NodeKind::LE, $this->add(), $node, tok: $tok);
            } else {
                return $node;
            }
        }
    }

    /**
     * add = mul ("+" mul | "-" mul)*
     * 加算・減算を解析します（優先度: 中）
     *
     * @return Node
     */
    private function add(): Node {
        $node = $this->mul();

        while (true) {
            if ($tok = $this->consume('+')) {
                $node = new Node(NodeKind::ADD, $node, $this->mul(), tok: $tok);
            } elseif ($tok = $this->consume('-')) {
                $node = new Node(NodeKind::SUB, $node, $this->mul(), tok: $tok);
            } else {
                return $node;
            }
        }
    }

    /**
     * mul = unary ("*" unary | "/" unary)*
     * 乗算・除算を解析します（優先度: 中）
     *
     * @return Node
     */
    private function mul(): Node {
        $node = $this->unary();

        while (true) {
            if ($tok = $this->consume('*')) {
                $node = new Node(NodeKind::MUL, $node, $this->unary(), tok: $tok);
            } elseif ($tok = $this->consume('/')) {
                $node = new Node(NodeKind::DIV, $node, $this->unary(), tok: $tok);
            } else {
                return $node;
            }
        }
    }

    /**
     * unary = ("+" | "-")? unary
     *       | "*" unary
     *       | "&" unary
     *       | primary
     * 単項演算子 (+, -, *, &) を解析します（優先度: 高）
     *
     * @return Node
     */
    private function unary(): Node {
        if ($this->consume('+')) {
            return $this->unary();
        }
        if ($tok = $this->consume('-')) {
            return new Node(
                NodeKind::SUB,
                new Node(NodeKind::NUM, null, null, 0, tok: $tok),
                $this->unary(),
                tok: $tok
            );
        }
        if ($tok = $this->consume('&')) {
            return new Node(NodeKind::ADDR, $this->unary(), tok: $tok);
        }
        if ($tok = $this->consume('*')) {
            return new Node(NodeKind::DEREF, $this->unary(), tok: $tok);
        }
        return $this->primary();
    }

    /**
     * primary = num | ident | "(" expr ")"
     * 数値、識別子（変数）、またはカッコで囲まれた式を解析します
     *
     * @return Node
     */
    private function primary(): Node {
        // カッコ "(" expr ")" の解析
        if ($this->consume('(')) {
            $node = $this->expr();
            $this->expect(')');
            return $node;
        }

        // ローカル変数（識別子）の解析
        if ($this->token->kind === TokenKind::IDENT) {
            $tok = $this->token;
            $varName = $tok->val;
            $lvar = $this->registerLVar($varName);
            $this->token = $this->token->next;
            return new Node(NodeKind::LVAR, null, null, null, $lvar->offset, tok: $tok, var: $lvar);
        }

        // 数値ノードの解析
        $tok = $this->token;
        return new Node(NodeKind::NUM, null, null, $this->expectNumber(), tok: $tok);
    }

    /**
     * 現在のトークンが指定された記号 ($op) である場合、そのトークンを返してトークンを1つ進めます。
     * そうでない場合はトークンを進めずに null を返します。
     *
     * @param string $op 期待する記号文字列 (例: "+", "*", "(")
     * @return Token|null 記号と一致した場合はそのトークン、一致しない場合は null
     */
    private function consume(string $op): ?Token {
        if ($this->token->kind !== TokenKind::RESERVED || $this->token->val !== $op) {
            return null;
        }
        $tok = $this->token;
        $this->token = $this->token->next;
        return $tok;
    }

    /**
     * 現在のトークンが指定された記号 ($op) であることを要求し、トークンを1つ進めます。
     * 異なる場合はエラーを出力してプログラムを終了します。
     *
     * @param string $op 期待する記号文字列
     * @return Token 一致したトークン
     */
    private function expect(string $op): Token {
        if ($this->token->kind !== TokenKind::RESERVED || $this->token->val !== $op) {
            Compiler::errorAt($this->input, $this->token->pos, "'{$op}' がありません");
        }
        $tok = $this->token;
        $this->token = $this->token->next;
        return $tok;
    }


    /**
     * 現在のトークンが数値であることを要求し、その数値 (int) を返してトークンを1つ進めます。
     * 数値でない場合はエラーを出力してプログラムを終了します。
     *
     * @return int 取得した数値
     */
    private function expectNumber(): int {
        if ($this->token->kind !== TokenKind::NUM) {
            Compiler::errorAt($this->input, $this->token->pos, "数値を指定してください");
        }
        $val = $this->token->intVal;
        $this->token = $this->token->next;
        return $val;
    }
}
