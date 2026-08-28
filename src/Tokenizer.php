<?php

namespace Compiler;

/**
 * Tokenizer クラス
 * 
 * 入力された C言語サブセットのソースコード文字列を解析し、
 * トークン（Token）の単方向連結リストに分割（トークナイズ / 字句解析）するクラスです。
 * 
 * トークン間の空白文字（スペース、タブ、改行など）は自動的にスキップされます。
 */
class Tokenizer {

    /**
     * ソースコード文字列を受け取り、トークンの連結リストを生成して先頭トークンを返します。
     *
     * @param string $input 入力文字列 (例: " 5 + 20 - 4 ")
     * @return Token 生成されたトークン連結リストの先頭トークン
     */
    public function tokenize(string $input): Token {
        $p = 0;
        $len = strlen($input);

        // ダミーの先頭ノード（ダミーヘッド）を作成します。
        // これにより、連結リストの末尾追加処理を簡潔に書くことができます。
        $head = new Token(TokenKind::EOF, '');
        $cur = $head;

        while ($p < $len) {
            $char = $input[$p];

            // 1. 空白文字（スペース、タブ、改行など）をスキップします
            if (ctype_space($char)) {
                $p++;
                continue;
            }

            // 2. '+' または '-' 記号の処理
            if ($char === '+' || $char === '-') {
                $token = new Token(TokenKind::RESERVED, $char);
                $cur->next = $token;
                $cur = $token;
                $p++;
                continue;
            }

            // 3. 数値（連続する数字）の処理
            if (ctype_digit($char)) {
                $start = $p;
                while ($p < $len && ctype_digit($input[$p])) {
                    $p++;
                }
                $numStr = substr($input, $start, $p - $start);
                $token = new Token(TokenKind::NUM, $numStr, (int)$numStr);
                $cur->next = $token;
                $cur = $token;
                continue;
            }

            // 4. 解析できない未知の文字が現れた場合はエラーを出力します
            Compiler::error("トークナイズできません: '{$char}'");
        }

        // 入力の終端を表す EOF トークンを連結リストの末尾に追加します
        $cur->next = new Token(TokenKind::EOF, '');

        // ダミーヘッドの次のノードが、実際の最初のトークンになります
        return $head->next;
    }
}
