<?php

namespace Compiler;

/**
 * Token クラス
 * 
 * ソースコードをトークナイズ（字句解析）した結果生成される、
 * 最小限の構文単位（トークン）を表すデータ構造です。
 * 位置情報 ($pos) を保持することで、詳細なエラー表示（^ で位置を指示する機能）を実現します。
 */
class Token {
    /**
     * @param TokenKind $kind トークンの種類 (TokenKind::RESERVED, TokenKind::NUM, TokenKind::EOF)
     * @param string $val トークンの元の文字列 (例: "+", "42")
     * @param int $pos 入力ソースコード内での文字位置 (0始まり)
     * @param int|null $intVal 数値トークンの場合の数値データ (例: 42)
     * @param Token|null $next 次のトークンへの参照 (連結リスト)
     */
    public function __construct(
        public TokenKind $kind,
        public string $val,
        public int $pos = 0,
        public ?int $intVal = null,
        public ?Token $next = null
    ) {}
}
