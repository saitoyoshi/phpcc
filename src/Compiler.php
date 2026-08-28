<?php

namespace Compiler;

/**
 * Compiler クラス
 * 
 * C言語サブセットのソースコードを受け取り、対応する x86-64 アセンブリコード（Intel構文）を生成するメインクラスです。
 * ステップ3では、加算（+）および減算（-）演算子に対応します。（例: "5+20-4"）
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
     * @param string $input 入力文字列 (例: "5+20-4")
     * @return string 生成された Intel 構文の x86-64 アセンブリコード
     */
    public function compile(string $input): string {
        // 前後の不要な空白を取り除きます (例: "  5+20-4 \n" -> "5+20-4")
        $trimmedInput = trim($input);

        // 入力が空文字列の場合はエラーを出力します
        if ($trimmedInput === '') {
            self::error("入力が空です");
        }

        // 文字列の読み取り位置を保持するインデックス
        $p = 0;

        // アセンブリコードを行ごとに配列として組み立てます
        $asm = [];

        // 1. Intel構文を使用するためのアセンブラ指示子を出力します
        // defaultのAT&T構文 (例: mov $42, %rax) ではなく、Intel構文 (例: mov rax, 42) を指定します
        $asm[] = ".intel_syntax noprefix";

        // 2. main 関数を外部（リンカやCランタイム）から参照できるようにグローバルシンボルとして宣言します
        $asm[] = ".globl main";

        // 3. main 関数のラベル（プログラムの実行開始地点）を定義します
        $asm[] = "main:";

        // 4. 最初の数値を読み取り、RAX レジスタにセットします
        // 例: "5+20-4" の最初の "5" を読み取り、"mov rax, 5" を生成します
        $firstNum = $this->readNumber($trimmedInput, $p);
        $asm[] = "  mov rax, {$firstNum}";

        // 5. 続く '+ 数値' または '- 数値' を順番に処理します
        $len = strlen($trimmedInput);
        while ($p < $len) {
            $op = $trimmedInput[$p];

            if ($op === '+') {
                $p++; // '+' をスキップします
                $num = $this->readNumber($trimmedInput, $p);
                // add 命令で RAX レジスタに値を加算します
                $asm[] = "  add rax, {$num}";
            } elseif ($op === '-') {
                $p++; // '-' をスキップします
                $num = $this->readNumber($trimmedInput, $p);
                // sub 命令で RAX レジスタから値を減算します
                $asm[] = "  sub rax, {$num}";
            } else {
                // '+' または '-' 以外の文字が現れた場合はエラーとします
                self::error("予期しない文字です: '{$op}'");
            }
        }

        // 6. 関数から復帰（リターン）します
        // main 関数から ret すると、RAX レジスタの値がプログラムの終了ステータスコード ($?) になります
        $asm[] = "  ret";

        // 7. GNUスタックが実行不可であることを指示するセクション（リンカ警告を防止）
        $asm[] = '.section .note.GNU-stack,"",@progbits';

        // 配列の要素を改行コード ("\n") で連結して1つの文字列にします
        return implode("\n", $asm) . "\n";
    }

    /**
     * 文字列の現在位置から連続する数字を読み取り、整数値として返します。
     * 読み進めた分だけインデックス $p を進めます。
     *
     * @param string $input 入力文字列
     * @param int &$p 現在の読み取り位置（参照渡し）
     * @return int 取得した整数値
     */
    private function readNumber(string $input, int &$p): int {
        $start = $p;
        $len = strlen($input);

        // 数字 (0-9) が続く間、インデックスを進めます
        while ($p < $len && ctype_digit($input[$p])) {
            $p++;
        }

        // 1文字も数字を読み取れなかった場合はエラーを出力します
        if ($start === $p) {
            $char = $p < $len ? $input[$p] : 'EOF';
            self::error("数値を指定してください: '{$char}'");
        }

        // 切り出した数字文字列を int に変換して返します
        return (int)substr($input, $start, $p - $start);
    }
}

