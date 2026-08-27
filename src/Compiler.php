<?php

namespace Compiler;

/**
 * Compiler クラス
 * 
 * C言語サブセットのソースコードを受け取り、対応する x86-64 アセンブリコード（Intel構文）を生成するメインクラスです。
 * ステップ2では、入力された単一の数値（例: "42"）をそのままプログラムの終了コードとして返すアセンブリを出力します。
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
     * @param string $input 入力文字列 (例: "42")
     * @return string 生成された Intel 構文の x86-64 アセンブリコード
     */
    public function compile(string $input): string {
        // 前後の不要な空白を取り除きます (例: "  42 \n" -> "42")
        $trimmedInput = trim($input);

        // 入力が数値（整数の文字列）であるかどうかを判定します
        if (!is_numeric($trimmedInput)) {
            self::error("数値を指定してください: '{$input}'");
        }

        // 文字列を整数型 (int) に変換します
        $val = (int)$trimmedInput;

        // アセンブリコードを行ごとに配列として組み立てます
        $asm = [];

        // 1. Intel構文を使用するためのアセンブラ指示子を出力します
        // defaultのAT&T構文 (例: mov $42, %rax) ではなく、Intel構文 (例: mov rax, 42) を指定します
        $asm[] = ".intel_syntax noprefix";

        // 2. main 関数を外部（リンカやCランタイム）から参照できるようにグローバルシンボルとして宣言します
        $asm[] = ".globl main";

        // 3. main 関数のラベル（プログラムの実行開始地点）を定義します
        $asm[] = "main:";

        // 4. 指定された数値 ($val) を RAX レジスタにセットします
        // C言語の関数返り値は、x86-64 呼び出し規約において RAX レジスタに格納して返します
        $asm[] = "  mov rax, {$val}";

        // 5. 関数から復帰（リターン）します
        // main 関数から ret すると、RAX レジスタの値がプログラムの終了ステータスコード ($?) になります
        $asm[] = "  ret";

        // 6. GNUスタックが実行不可であることを指示するセクション（リンカ警告を防止）
        $asm[] = '.section .note.GNU-stack,"",@progbits';

        // 配列の要素を改行コード ("\n") で連結して1つの文字列にします
        return implode("\n", $asm) . "\n";
    }
}
