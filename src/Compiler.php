<?php

namespace Compiler;

/**
 * Compiler クラス
 * 
 * C言語サブセットのソースコードを受け取り、対応する x86-64 アセンブリコード（Intel構文）を生成するメインクラスです。
 * ステップ4では、Tokenizer（トークナイザ）を導入し、トークン間の空白文字（スペース、タブ、改行等）を自由に許可するようになりました。
 */
class Compiler {

    /**
     * エラーメッセージを標準エラー出力(STDERR)に出力してプログラムを異常終了させるヘルパー関数
     *
     * @param string $message エラーメッセージ文字列
     * @return never
     */
    public static function error(string $message): never {
        // fwrite() を使い、標準エラー出力 (STDERR) にメッセージを出力します
        fwrite(STDERR, "エラー: {$message}\n");
        // exit(1) で処理を失敗終了(ステータスコード1)とします
        exit(1);
    }

    /**
     * ソースコード文字列を受け取り、コンパイル（アセンブリコードの生成）を行います。
     *
     * @param string $input 入力文字列 (例: " 5 + 20 - 4 ")
     * @return string 生成された Intel 構文の x86-64 アセンブリコード
     */
    public function compile(string $input): string {
        // 1. トークナイザを使用して、入力文字列をトークンの連結リストに変換します
        $tokenizer = new Tokenizer();
        $token = $tokenizer->tokenize($input);

        // アセンブリコードを行ごとに配列として組み立てます
        $asm = [];

        // Intel構文のアセンブラ指示子と main 関数の宣言を出力します
        $asm[] = ".intel_syntax noprefix";
        $asm[] = ".globl main";
        $asm[] = "main:";

        // 2. 最初の数値を読み取り、RAX レジスタにセットします
        // 例: " 5 + 20 - 4 " の最初の "5" を読み取り、"mov rax, 5" を生成します
        $firstNum = $this->expectNumber($token);
        $asm[] = "  mov rax, {$firstNum}";

        // 3. 続く '+ 数値' または '- 数値' を順番に消費してアセンブリを出力します
        while (!$this->atEof($token)) {
            if ($this->consume($token, '+')) {
                $num = $this->expectNumber($token);
                // add 命令で RAX レジスタに値を加算します
                $asm[] = "  add rax, {$num}";
            } elseif ($this->consume($token, '-')) {
                $num = $this->expectNumber($token);
                // sub 命令で RAX レジスタから値を減算します
                $asm[] = "  sub rax, {$num}";
            } else {
                // '+' または '-' 以外の予期しないトークンが現れた場合はエラーとします
                self::error("予期しないトークンです: '{$token->val}'");
            }
        }

        // 4. 関数から復帰（リターン）します
        $asm[] = "  ret";

        // 5. GNUスタックが実行不可であることを指示するセクション（リンカ警告を防止）
        $asm[] = '.section .note.GNU-stack,"",@progbits';

        // 配列の要素を改行コード ("\n") で連結して1つの文字列にします
        return implode("\n", $asm) . "\n";
    }

    /**
     * 現在のトークンが指定された記号 ($op) である場合、トークンを1つ進めて true を返します。
     * そうでない場合はトークンを進めずに false を返します。
     *
     * @param Token &$token 現在のトークン参照
     * @param string $op 期待する記号文字列 (例: "+", "-")
     * @return bool 記号と一致した場合は true、一致しない場合は false
     */
    private function consume(Token &$token, string $op): bool {
        if ($token->kind !== TokenKind::RESERVED || $token->val !== $op) {
            return false;
        }
        $token = $token->next;
        return true;
    }

    /**
     * 現在のトークンが数値である場合、トークンを1つ進めてその数値 (int) を返します。
     * 数値でない場合はエラーを出力してプログラムを終了します。
     *
     * @param Token &$token 現在のトークン参照
     * @return int 取得した数値
     */
    private function expectNumber(Token &$token): int {
        if ($token->kind !== TokenKind::NUM) {
            $val = $token->val !== '' ? $token->val : 'EOF';
            self::error("数値を指定してください: '{$val}'");
        }
        $val = $token->intVal;
        $token = $token->next;
        return $val;
    }

    /**
     * トークンが入力の終端 (EOF) に達しているかを判定します。
     *
     * @param Token $token 現在のトークン
     * @return bool EOF の場合は true、それ以外は false
     */
    private function atEof(Token $token): bool {
        return $token->kind === TokenKind::EOF;
    }
}
