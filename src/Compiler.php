<?php

namespace Compiler;

/**
 * Compiler クラス
 * 
 * C言語サブセットのソースコードを受け取り、対応する x86-64 アセンブリコード（Intel構文）を生成するメインクラスです。
 * ステップ5では、エラーが発生した位置をソースコード上に `^` マークで指し示す詳細なエラーメッセージ表示に対応しました。
 */
class Compiler {

    /**
     * 処理中のソースコード全体を保持するプロパティ（エラー位置表示用）
     */
    private string $input = '';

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
     * 【出力例】
     * エラー: 数値を指定してください
     *  5 + + 20
     *     ^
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
     * @param string $input 入力文字列 (例: " 5 + 20 - 4 ")
     * @return string 生成された Intel 構文の x86-64 アセンブリコード
     */
    public function compile(string $input): string {
        $this->input = $input;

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
        $firstNum = $this->expectNumber($token);
        $asm[] = "  mov rax, {$firstNum}";

        // 3. 続く '+ 数値' または '- 数値' を順番に消費してアセンブリを出力します
        while (!$this->atEof($token)) {
            if ($this->consume($token, '+')) {
                $num = $this->expectNumber($token);
                $asm[] = "  add rax, {$num}";
            } elseif ($this->consume($token, '-')) {
                $num = $this->expectNumber($token);
                $asm[] = "  sub rax, {$num}";
            } else {
                self::errorAt($this->input, $token->pos, "予期しないトークンです");
            }
        }

        // 4. 関数から復帰（リターン）します
        $asm[] = "  ret";

        // 5. GNUスタックが実行不可であることを指示するセクション（リンカ警告を防止）
        $asm[] = '.section .note.GNU-stack,"",@progbits';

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
     * 数値でない場合はエラー位置を示して終了します。
     *
     * @param Token &$token 現在のトークン参照
     * @return int 取得した数値
     */
    private function expectNumber(Token &$token): int {
        if ($token->kind !== TokenKind::NUM) {
            self::errorAt($this->input, $token->pos, "数値を指定してください");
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
