<?php

namespace Compiler;

/**
 * Node クラス
 * 
 * 抽象構文木（AST: Abstract Syntax Tree）のノードを表すデータ構造です。
 * 二項演算ノード (+, -, *, /) は左辺 ($lhs) と右辺 ($rhs) の子ノードを持ち、
 * 数値ノードは数値 ($val) を、ローカル変数ノードはベースポインタ相対オフセット ($offset) を保持します。
 * ブロック文ノード ({ ... }) はブロック内の文のリスト ($body) を保持します。
 * ステップ21より、各ノードの式の評価結果の型 ($type) を保持します。
 */
class Node {
    /**
     * @param NodeKind $kind ノードの種類
     * @param Node|null $lhs 左辺ノード (二項演算・代入・returnの場合)
     * @param Node|null $rhs 右辺ノード (二項演算・代入の場合)
     * @param int|null $val 数値データ (数値ノードの場合)
     * @param int|null $offset ベースポインタからのオフセット (ローカル変数ノードの場合)
     * @param array<Node> $body ブロック文内の文ノードのリスト (ブロック文ノードの場合)
     * @param Node|null $cond 条件式ノード (if文, for文の場合)
     * @param Node|null $then 真の場合に実行する文ノード (if文, for文の場合)
     * @param Node|null $els 偽の場合に実行する文ノード (if文の場合)
     * @param Node|null $init 初期化式ノード (for文の場合)
     * @param Node|null $inc 更新式/増分式ノード (for文の場合)
     * @param Token|null $tok 対応する代表トークン (エラーメッセージ位置指摘用)
     * @param Type|null $type 式ノードの型 (ステップ21で追加)
     * @param LVar|null $var ローカル変数ノードの場合の変数情報 (ステップ21で追加)
     */
    public function __construct(
        public NodeKind $kind,
        public ?Node $lhs = null,
        public ?Node $rhs = null,
        public ?int $val = null,
        public ?int $offset = null,
        public array $body = [],
        public ?Node $cond = null,
        public ?Node $then = null,
        public ?Node $els = null,
        public ?Node $init = null,
        public ?Node $inc = null,
        public ?Token $tok = null,
        public ?Type $type = null,
        public ?LVar $var = null
    ) {}
}
