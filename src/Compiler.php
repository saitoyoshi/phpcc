<?php

namespace Compiler;

/**
 * Compiler クラス
 * 
 * C言語サブセットのソースコードを受け取り、対応する x86-64 アセンブリコード（Intel構文）を生成するメインクラスです。
 * ステップ12では、"return" 文（関数の即時脱出および評価値の返却）に対応しました。
 */
class Compiler {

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
     * ソースコード文字列を受け取り、コンパイル（アセンブリコードの生成）を行います。
     *
     * @param string $input 入力文字列 (例: "a = 3; b = 5 * 6; a + b;")
     * @return string 生成された Intel 構文の x86-64 アセンブリコード
     */
    public function compile(string $input): string {
        // 1. 字句解析 (Tokenizer) : 文字列をトークン連結リストに分割します
        $tokenizer = new Tokenizer();
        $token = $tokenizer->tokenize($input);

        // 2. 構文解析 (Parser) : トークン連結リストから AST (抽象構文木) の配列を構築します
        $parser = new Parser();
        $code = $parser->parse($input, $token);

        // 3. コード生成 (CodeGen) : AST 配列から x86-64 アセンブリコードを生成します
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
            $this->genCode($node, $asm);
            // 式の評価結果がスタックのトップに残っているため、ポップしてスタックを清掃します。
            // 最後の文の評価結果が RAX レジスタに残るため、それがプログラムの戻り値となります。
            $asm[] = "  pop rax";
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
     * ローカル変数のメモリ番地 (アドレス) を計算してスタックに push します。
     * ノードが変数 (LVAR) でない場合は構文エラーとなります。
     *
     * @param Node $node 対象のASTノード
     * @param array &$asm 生成されるアセンブリコード行の配列
     */
    private function genLval(Node $node, array &$asm): void {
        if ($node->kind !== NodeKind::LVAR) {
            self::error("代入の左辺値が変数ではありません");
        }

        // ベースポインタ (rbp) から変数のオフセットを引いてアドレスを計算し、スタックに push します
        $asm[] = "  mov rax, rbp";
        $asm[] = "  sub rax, {$node->offset}";
        $asm[] = "  push rax";
    }

    /**
     * AST (抽象構文木) ノードから x86-64 アセンブリコードを再帰的に生成します（スタックマシン方式）
     *
     * @param Node $node 対象のASTノード
     * @param array &$asm 生成されるアセンブリコード行の配列
     */
    private function genCode(Node $node, array &$asm): void {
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

        // 代入ノード (=) の場合は、左辺のアドレスに右辺の評価結果をストアします
        if ($node->kind === NodeKind::ASSIGN) {
            $this->genLval($node->lhs, $asm);
            $this->genCode($node->rhs, $asm);

            $asm[] = "  pop rdi"; // 右辺の評価結果
            $asm[] = "  pop rax"; // 左辺のアドレス
            $asm[] = "  mov [rax], rdi"; // メモリに値を書き込み
            $asm[] = "  push rdi"; // 代入式自体の評価値として右辺の値を push します
            return;
        }

        // return 文ノードの場合は、式の計算結果を RAX にセットして関数から脱出 (ret) します
        if ($node->kind === NodeKind::RETURN) {
            $this->genCode($node->lhs, $asm);
            $asm[] = "  pop rax";
            $asm[] = "  mov rsp, rbp";
            $asm[] = "  pop rbp";
            $asm[] = "  ret";
            return;
        }

        // 二項演算ノードの場合、まず左右の子ノードのコードを再帰的に生成します
        // （計算結果がそれぞれスタックに push されます）
        $this->genCode($node->lhs, $asm);
        $this->genCode($node->rhs, $asm);

        // スタックから右辺と左辺の計算結果をレジスタに取り出します
        $asm[] = "  pop rdi"; // 右辺の計算結果
        $asm[] = "  pop rax"; // 左辺の計算結果

        // ノードの種類に応じた x86-64 命令を出力します
        switch ($node->kind) {
            case NodeKind::ADD:
                $asm[] = "  add rax, rdi";
                break;
            case NodeKind::SUB:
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
        }

        // 計算結果 (RAX) をスタックに push して戻します
        $asm[] = "  push rax";
    }
}
