<?php

namespace Compiler;

/**
 * Node クラス
 * 
 * 抽象構文木（AST: Abstract Syntax Tree）のノードを表すデータ構造です。
 * 二項演算ノード (+, -, *, /) は左辺 ($lhs) と右辺 ($rhs) の子ノードを持ち、
 * 数値ノードは数値 ($val) を保持します。
 */
class Node {
    /**
     * @param NodeKind $kind ノードの種類 (NodeKind::ADD, SUB, MUL, DIV, NUM)
     * @param Node|null $lhs 左辺ノード (二項演算の場合)
     * @param Node|null $rhs 右辺ノード (二項演算の場合)
     * @param int|null $val 数値データ (数値ノードの場合)
     */
    public function __construct(
        public NodeKind $kind,
        public ?Node $lhs = null,
        public ?Node $rhs = null,
        public ?int $val = null
    ) {}
}
