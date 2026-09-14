<?php

namespace Compiler;

/**
 * Tokenizer クラス
 * 
 * 入力された C言語サブセットのソースコード文字列を解析し、
 * トークン（Token）の単方向連結リストに分割（トークナイズ / 字句解析）するクラスです。
 */
class Tokenizer {

    /**
     * ソースコード文字列を受け取り、トークンの連結リストを生成して先頭トークンを返します。
     *
     * @param string $input 入力文字列 (例: "(1 + 2) * 3")
     * @return Token 生成されたトークン連結リストの先頭トークン
     */
    public function tokenize(string $input): Token {
        $p = 0;
        $len = strlen($input);

        // ダミーの先頭ノード（ダミーヘッド）を作成します
        $head = new Token(TokenKind::EOF, '', 0);
        $cur = $head;

        while ($p < $len) {
            $char = $input[$p];

            // 1. 空白文字（スペース、タブ、改行など）をスキップします
            if (ctype_space($char)) {
                $p++;
                continue;
            }

            // 2. 2文字の記号 (==, !=, <=, >=) の処理
            $twoChars = substr($input, $p, 2);
            if (in_array($twoChars, ['==', '!=', '<=', '>='], true)) {
                $token = new Token(TokenKind::RESERVED, $twoChars, $p);
                $cur->next = $token;
                $cur = $token;
                $p += 2;
                continue;
            }

            // 3. 1文字の記号 (+, -, *, /, (, ), <, >, ;, =, {, }, &) の処理
            if (in_array($char, ['+', '-', '*', '/', '(', ')', '<', '>', ';', '=', '{', '}', '&'], true)) {
                $token = new Token(TokenKind::RESERVED, $char, $p);
                $cur->next = $token;
                $cur = $token;
                $p++;
                continue;
            }

            // 4. 識別子およびキーワード ("return", "if", "else", "for", "while" など) の処理
            // アルファベットまたはアンダースコアで始まり、アルファベット・数字・アンダースコアが続く文字列
            if (ctype_alpha($char) || $char === '_') {
                $start = $p;
                while ($p < $len && (ctype_alnum($input[$p]) || $input[$p] === '_')) {
                    $p++;
                }
                $str = substr($input, $start, $p - $start);
                
                // キーワードの場合は RESERVED トークンとして扱います
                if (in_array($str, ['return', 'if', 'else', 'for', 'while'], true)) {
                    $token = new Token(TokenKind::RESERVED, $str, $start);
                } else {
                    $token = new Token(TokenKind::IDENT, $str, $start);
                }
                $cur->next = $token;
                $cur = $token;
                continue;
            }

            // 5. 数値（連続する数字）の処理
            if (ctype_digit($char)) {
                $start = $p;
                while ($p < $len && ctype_digit($input[$p])) {
                    $p++;
                }
                $numStr = substr($input, $start, $p - $start);
                $token = new Token(TokenKind::NUM, $numStr, $start, (int)$numStr);
                $cur->next = $token;
                $cur = $token;
                continue;
            }

            // 6. 解析できない文字が現れた場合はエラーを出力します
            Compiler::errorAt($input, $p, "トークナイズできません");
        }

        // 入力の終端を表す EOF トークンを連結リストの末尾に追加します
        $cur->next = new Token(TokenKind::EOF, '', $p);

        // ダミーヘッドの次のノードが、実際の最初のトークンになります
        return $head->next;
    }
}
