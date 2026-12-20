<?php

namespace Compiler;

/**
 * Compiler クラス
 * 
 * C言語サブセットのソースコードを受け取り、対応する x86-64 アセンブリコード（Intel構文）を生成するメインクラスです。
 * ステップ21では、ポインタの加算・減算（ポインタ演算）に対応しました。
 */
class Compiler {

    /** @var string コンパイル対象のソースコード文字列 */
    private string $input = '';

    /** @var int ユニークなジャンプラベル用の連番カウンタ */
    private int $labelSeq = 0;

    /**
     * エラーメッセージを標準エラー出力(STDERR)に出力してプログラムを異常終了させるヘルパー関数
     *
     * @param string $message エラーメッセージ文字列
     * @return never
     */
    public static function error(string $message): never {
        fwrite(STDERR, "エラー: {$message}\n");
        exit(1);
    }

    /**
     * ソースコード上の特定の文字位置 ($pos) を `^` マークで指し示すエラーメッセージを出力して終了する関数
     *
     * @param string $input ソースコード全体の文字列
     * @param int $pos エラーが発生した文字位置 (0始まり)
     * @param string $message エラーの説明メッセージ
     * @return never
     */
    public static function errorAt(string $input, int $pos, string $message): never {
        fwrite(STDERR, "エラー: {$message}\n");
        fwrite(STDERR, "{$input}\n");
        fwrite(STDERR, str_repeat(' ', $pos) . "^\n");
        exit(1);
    }

    /**
     * トークンの位置情報を用いてエラーメッセージを出力して終了するヘルパー関数
     *
     * @param string $input ソースコード全体の文字列
     * @param Token $tok エラーが発生したトークン
     * @param string $message エラーの説明メッセージ
     * @return never
     */
    public static function errorTok(string $input, Token $tok, string $message): never {
        self::errorAt($input, $tok->pos, $message);
    }

    /**
     * ノードに対応する代表トークンの位置でエラーを出力して終了します。
     * 代表トークンが存在しない場合は一般的なエラーメッセージを出力します。
     *
     * @param Node $node 対象のASTノード
     * @param string $message エラーの説明メッセージ
     * @return never
     */
    private function errorAtNode(Node $node, string $message): never {
        if ($node->tok !== null) {
            self::errorAt($this->input, $node->tok->pos, $message);
        }
        self::error($message);
    }

    /**
     * ソースコード文字列を受け取り、コンパイル（アセンブリコードの生成）を行います。
     *
     * @param string $input 入力文字列 (例: "a = 3; b = 5 * 6; a + b;")
     * @return string 生成された Intel 構文の x86-64 アセンブリコード
     */
    public function compile(string $input): string {
        $this->input = $input;
        $this->labelSeq = 0;

        // 1. 字句解析 (Tokenizer) : 文字列をトークン連結リストに分割します
        $tokenizer = new Tokenizer();
        $token = $tokenizer->tokenize($input);

        // 2. 構文解析 (Parser) : トークン連結リストから AST (抽象構文木) の配列を構築します
        $parser = new Parser();
        $code = $parser->parse($input, $token);

        // 3. 型検査・型推論 (TypeAnalyzer) : AST の各ノードに型情報を付与します (ステップ21)
        $typeAnalyzer = new TypeAnalyzer();
        $typeAnalyzer->analyze($code);

        // 4. コード生成 (CodeGen) : AST 配列から x86-64 アセンブリコードを生成します
        $asm = [];

        // Intel構文のアセンブラ指示子と main 関数の宣言を出力します
        $asm[] = ".intel_syntax noprefix";
        $asm[] = ".globl main";
        $asm[] = "main:";

        // プロローグ: スタックフレームを構築し、定義されたローカル変数用の領域を確保します
        // (x86-64 の 16バイトアライメント要件を満たすため、16の倍数に切上げます)
        $locals = $parser->getLocals();
        $stackSize = (int)(ceil((count($locals) * 8) / 16.0) * 16);

        $asm[] = "  push rbp";
        $asm[] = "  mov rbp, rsp";
        if ($stackSize > 0) {
            $asm[] = "  sub rsp, {$stackSize}";
        }

        // ASTの各文に対してスタックマシン命令群を生成します
        foreach ($code as $node) {
            $this->genStmt($node, $asm);
        }

        // エピローグ: スタックフレームを破棄して復帰します
        $asm[] = "  mov rsp, rbp";
        $asm[] = "  pop rbp";
        $asm[] = "  ret";

        // GNUスタックが実行不可であることを指示するセクション（リンカ警告を防止）
        $asm[] = '.section .note.GNU-stack,"",@progbits';

        // 配列の要素を改行コード ("\n") で連結して1つの文字列にします
        return implode("\n", $asm) . "\n";
    }

    /**
     * 左辺値（変数またはポインタ間接参照）のメモリ番地 (アドレス) を計算してスタックに push します。
     * ノードが左辺値でない場合は構文エラーとなります。
     *
     * @param Node $node 対象のASTノード
     * @param array &$asm 生成されるアセンブリコード行の配列
     */
    private function genLval(Node $node, array &$asm): void {
        // 間接参照 (*ptr) が代入の左辺値に来た場合 (例: *ptr = 3;)
        // ポインタ式 (ptr) を評価した値そのものが代入先のアドレスになります
        if ($node->kind === NodeKind::DEREF) {
            $this->genExpr($node->lhs, $asm);
            return;
        }

        // 変数の場合: ベースポインタ (rbp) から変数のオフセットを引いてアドレスを計算し、スタックに push します
        if ($node->kind === NodeKind::LVAR) {
            $asm[] = "  mov rax, rbp";
            $asm[] = "  sub rax, {$node->offset}";
            $asm[] = "  push rax";
            return;
        }

        $this->errorAtNode($node, "代入の左辺値が変数またはポインタ参照ではありません");
    }

    /**
     * 文（Statement）の AST ノードから x86-64 アセンブリコードを生成します。
     * 文を実行した後は、スタックが清掃され（不変条件: スタックポインタは文の前後で同じ）、
     * 最後に評価された式の値が RAX レジスタに残ります。
     *
     * @param Node $node 対象のASTノード
     * @param array &$asm 生成されるアセンブリコード行の配列
     */
    private function genStmt(Node $node, array &$asm): void {
        // 1. ブロック文 ({ ... }) の場合: 内部の各文を順番に生成します
        if ($node->kind === NodeKind::BLOCK) {
            foreach ($node->body as $stmt) {
                $this->genStmt($stmt, $asm);
            }
            return;
        }

        // 2. return 文の場合: 式の計算結果を RAX にセットして関数から脱出 (ret) します
        if ($node->kind === NodeKind::RETURN) {
            $this->genExpr($node->lhs, $asm);
            $asm[] = "  pop rax";
            $asm[] = "  mov rsp, rbp";
            $asm[] = "  pop rbp";
            $asm[] = "  ret";
            return;
        }

        // 3. if 文の場合: 条件式を評価し、ジャンプ命令により分岐します
        if ($node->kind === NodeKind::IF) {
            $seq = $this->labelSeq++;
            $this->genExpr($node->cond, $asm);
            $asm[] = "  pop rax";
            $asm[] = "  cmp rax, 0";
            if ($node->els !== null) {
                $asm[] = "  je .Lelse{$seq}";
                $this->genStmt($node->then, $asm);
                $asm[] = "  jmp .Lend{$seq}";
                $asm[] = ".Lelse{$seq}:";
                $this->genStmt($node->els, $asm);
                $asm[] = ".Lend{$seq}:";
            } else {
                $asm[] = "  je .Lend{$seq}";
                $this->genStmt($node->then, $asm);
                $asm[] = ".Lend{$seq}:";
            }
            return;
        }

        // 4. for 文の場合: ループ制御フローを生成します
        if ($node->kind === NodeKind::FOR) {
            $seq = $this->labelSeq++;
            if ($node->init !== null) {
                $this->genExpr($node->init, $asm);
                $asm[] = "  pop rax";
            }
            $asm[] = ".Lbegin{$seq}:";
            if ($node->cond !== null) {
                $this->genExpr($node->cond, $asm);
                $asm[] = "  pop rax";
                $asm[] = "  cmp rax, 0";
                $asm[] = "  je .Lend{$seq}";
            }
            $this->genStmt($node->then, $asm);
            if ($node->inc !== null) {
                $this->genExpr($node->inc, $asm);
                $asm[] = "  pop rax";
            }
            $asm[] = "  jmp .Lbegin{$seq}";
            $asm[] = ".Lend{$seq}:";
            return;
        }

        // 5. while 文の場合: ループ制御フローを生成します
        if ($node->kind === NodeKind::WHILE) {
            $seq = $this->labelSeq++;
            $asm[] = ".Lbegin{$seq}:";
            $this->genExpr($node->cond, $asm);
            $asm[] = "  pop rax";
            $asm[] = "  cmp rax, 0";
            $asm[] = "  je .Lend{$seq}";
            $this->genStmt($node->then, $asm);
            $asm[] = "  jmp .Lbegin{$seq}";
            $asm[] = ".Lend{$seq}:";
            return;
        }

        // 6. 空文 (;) の場合: 何も実行せず通過します
        if ($node->kind === NodeKind::NULL_STMT) {
            return;
        }

        // 7. 式文 (expr ;) の場合:
        // 式を評価して結果をスタックに積み、pop rax でスタックを清掃して RAX に残します
        $this->genExpr($node, $asm);
        $asm[] = "  pop rax";
    }

    /**
     * 式（Expression）の AST ノードから x86-64 アセンブリコードを再帰的に生成します（スタックマシン方式）。
     * 式の計算結果はスタックのトップに push されます。
     *
     * @param Node $node 対象のASTノード
     * @param array &$asm 生成されるアセンブリコード行の配列
     */
    private function genExpr(Node $node, array &$asm): void {
        // 数値ノードの場合は、その数値をスタックに push して終了します
        if ($node->kind === NodeKind::NUM) {
            $asm[] = "  push {$node->val}";
            return;
        }

        // ローカル変数参照ノードの場合は、変数のアドレスから値をロードしてスタックに push します
        if ($node->kind === NodeKind::LVAR) {
            $this->genLval($node, $asm);
            $asm[] = "  pop rax";
            $asm[] = "  mov rax, [rax]";
            $asm[] = "  push rax";
            return;
        }

        // 単項 & (アドレス取得) の場合は、オペランドの左辺値（メモリアドレス）をスタックに push します
        if ($node->kind === NodeKind::ADDR) {
            $this->genLval($node->lhs, $asm);
            return;
        }

        // 単項 * (ポインタ間接参照) の場合は、オペランドを評価して得たアドレスから値をロードしてスタックに push します
        if ($node->kind === NodeKind::DEREF) {
            $this->genExpr($node->lhs, $asm);
            $asm[] = "  pop rax";
            $asm[] = "  mov rax, [rax]";
            $asm[] = "  push rax";
            return;
        }

        // 代入ノード (=) の場合は、左辺のアドレスに右辺の評価結果をストアします
        if ($node->kind === NodeKind::ASSIGN) {
            $this->genLval($node->lhs, $asm);
            $this->genExpr($node->rhs, $asm);

            $asm[] = "  pop rdi"; // 右辺の評価結果
            $asm[] = "  pop rax"; // 左辺のアドレス
            $asm[] = "  mov [rax], rdi"; // メモリに値を書き込み
            $asm[] = "  push rdi"; // 代入式自体の評価値として右辺の値を push します
            return;
        }

        // 二項演算ノードの場合、まず左右の子ノードのコードを再帰的に生成します
        // （計算結果がそれぞれスタックに push されます）
        $this->genExpr($node->lhs, $asm);
        $this->genExpr($node->rhs, $asm);

        // スタックから右辺と左辺の計算結果をレジスタに取り出します
        $asm[] = "  pop rdi"; // 右辺の計算結果
        $asm[] = "  pop rax"; // 左辺の計算結果

        // ノードの種類に応じた x86-64 命令を出力します
        switch ($node->kind) {
            case NodeKind::ADD:
                // ポインタ加算のスケーリング処理:
                // ptr + num: num (RDI) を baseSize 倍する
                if ($node->lhs->type !== null && $node->lhs->type->isPointer()) {
                    $scale = $node->lhs->type->baseSize();
                    $asm[] = "  imul rdi, {$scale}";
                } elseif ($node->rhs->type !== null && $node->rhs->type->isPointer()) {
                    // num + ptr: num (RAX) を baseSize 倍する
                    $scale = $node->rhs->type->baseSize();
                    $asm[] = "  imul rax, {$scale}";
                }
                $asm[] = "  add rax, rdi";
                break;

            case NodeKind::SUB:
                // ポインタ減算のスケーリング処理:
                // ptr1 - ptr2: (ptr1 - ptr2) の結果を baseSize で除算（要素数を算出）
                if ($node->lhs->type !== null && $node->lhs->type->isPointer() &&
                    $node->rhs->type !== null && $node->rhs->type->isPointer()) {
                    $scale = $node->lhs->type->baseSize();
                    $asm[] = "  sub rax, rdi";
                    $asm[] = "  cqo";
                    $asm[] = "  mov rdi, {$scale}";
                    $asm[] = "  idiv rdi";
                    break;
                }
                // ptr - num: num (RDI) を baseSize 倍する
                if ($node->lhs->type !== null && $node->lhs->type->isPointer()) {
                    $scale = $node->lhs->type->baseSize();
                    $asm[] = "  imul rdi, {$scale}";
                }
                $asm[] = "  sub rax, rdi";
                break;

            case NodeKind::MUL:
                $asm[] = "  imul rax, rdi";
                break;

            case NodeKind::DIV:
                // RAX を RDX:RAX にサイン拡張 (cqo) し、idiv で除算を行います
                // idiv rdi は (RDX:RAX / RDI) を計算し、商を RAX に、余りを RDX に格納します
                $asm[] = "  cqo";
                $asm[] = "  idiv rdi";
                break;

            case NodeKind::EQ:
                $asm[] = "  cmp rax, rdi";
                $asm[] = "  sete al";
                $asm[] = "  movzb rax, al";
                break;

            case NodeKind::NE:
                $asm[] = "  cmp rax, rdi";
                $asm[] = "  setne al";
                $asm[] = "  movzb rax, al";
                break;

            case NodeKind::LT:
                $asm[] = "  cmp rax, rdi";
                $asm[] = "  setl al";
                $asm[] = "  movzb rax, al";
                break;

            case NodeKind::LE:
                $asm[] = "  cmp rax, rdi";
                $asm[] = "  setle al";
                $asm[] = "  movzb rax, al";
                break;

            default:
                $this->errorAtNode($node, "未対応の式ノードです: {$node->kind->value}");
        }

        // 計算結果 (RAX) をスタックに push して戻します
        $asm[] = "  push rax";
    }
}
