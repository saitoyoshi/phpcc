<?php

namespace Compiler;

/**
 * TypeAnalyzer クラス
 * 
 * 構文解析（Parser）によって生成された抽象構文木（AST）を走査し、
 * すべての式ノードおよび変数ノードに対して型情報を付与（型推論・型付け）します。
 * 
 * 【ポインタ演算の型付けルール】
 * 1. 数値ノード (NUM): INT
 * 2. 単項 & (ADDR): 子ノードの型が T ならば、ポインタ型 PTR(T)
 * 3. 単項 * (DEREF): 子ノードの型が PTR(T) ならば、基底型 T（ポインタ以外ならエラーまたは INT）
 * 4. 代入 (ASSIGN): 左辺と右辺を評価し、左辺の変数型が未確定の場合は右辺の型を変数型として伝播
 * 5. 二項加算 (ADD):
 *    - PTR + INT => PTR
 *    - INT + PTR => PTR
 *    - INT + INT => INT
 * 6. 二項減算 (SUB):
 *    - PTR - INT => PTR
 *    - PTR - PTR => INT (要素数の差)
 *    - INT - INT => INT
 * 7. その他の二項演算 (*, /, ==, < 等): 常に INT
 */
class TypeAnalyzer {

    /**
     * AST 配列（文のリスト）を受け取り、すべての文・式に型を付与します。
     *
     * @param array<Node> $nodes
     */
    public function analyze(array $nodes): void {
        foreach ($nodes as $node) {
            $this->analyzeStmt($node);
        }
    }

    /**
     * 文ノードを走査します。
     *
     * @param Node $node
     */
    private function analyzeStmt(Node $node): void {
        switch ($node->kind) {
            case NodeKind::BLOCK:
                foreach ($node->body as $stmt) {
                    $this->analyzeStmt($stmt);
                }
                break;

            case NodeKind::RETURN:
                if ($node->lhs !== null) {
                    $this->analyzeExpr($node->lhs);
                    $node->type = $node->lhs->type;
                }
                break;

            case NodeKind::IF:
                if ($node->cond !== null) {
                    $this->analyzeExpr($node->cond);
                }
                if ($node->then !== null) {
                    $this->analyzeStmt($node->then);
                }
                if ($node->els !== null) {
                    $this->analyzeStmt($node->els);
                }
                break;

            case NodeKind::FOR:
                if ($node->init !== null) {
                    $this->analyzeExpr($node->init);
                }
                if ($node->cond !== null) {
                    $this->analyzeExpr($node->cond);
                }
                if ($node->inc !== null) {
                    $this->analyzeExpr($node->inc);
                }
                if ($node->then !== null) {
                    $this->analyzeStmt($node->then);
                }
                break;

            case NodeKind::WHILE:
                if ($node->cond !== null) {
                    $this->analyzeExpr($node->cond);
                }
                if ($node->then !== null) {
                    $this->analyzeStmt($node->then);
                }
                break;

            case NodeKind::NULL_STMT:
                break;

            default:
                // 式文 (expr ;)
                $this->analyzeExpr($node);
                break;
        }
    }

    /**
     * 式ノードを再帰的に走査し、ノードの $type を決定します。
     *
     * @param Node $node
     * @return Type
     */
    public function analyzeExpr(Node $node): Type {
        // 既に型が付与されている場合は再計算せず返す
        if ($node->type !== null) {
            return $node->type;
        }

        switch ($node->kind) {
            case NodeKind::NUM:
                // 数値リテラルは常に int 型
                $node->type = Type::int();
                return $node->type;

            case NodeKind::LVAR:
                // 変数参照ノード:
                // 変数 ($node->var) に既に型が記録されていればその型を採用
                // まだ決まっていなければ、デフォルトで int 型とみなす
                if ($node->var !== null && $node->var->type !== null) {
                    $node->type = $node->var->type;
                } else {
                    $node->type = Type::int();
                }
                return $node->type;

            case NodeKind::ADDR:
                // 単項 & (アドレス取得): オペランドの型のポインタ型 (PTR) になる
                $subType = $this->analyzeExpr($node->lhs);
                $node->type = Type::pointerTo($subType);
                return $node->type;

            case NodeKind::DEREF:
                // 単項 * (ポインタ間接参照):
                // オペランドが PTR(base) であればその基底型 (base) になる
                $subType = $this->analyzeExpr($node->lhs);
                if ($subType->isPointer() && $subType->base !== null) {
                    $node->type = $subType->base;
                } else {
                    $node->type = Type::int();
                }
                return $node->type;

            case NodeKind::ASSIGN:
                // 代入式: 右辺の型を左辺に伝播させる
                // まず右辺の式を評価して型を決定
                $rhsType = $this->analyzeExpr($node->rhs);

                // 左辺のノードを評価
                if ($node->lhs->kind === NodeKind::LVAR && $node->lhs->var !== null) {
                    // 左辺がローカル変数の場合、右辺の型を変数型として記録・更新
                    $node->lhs->var->type = $rhsType;
                    $node->lhs->type = $rhsType;
                } else {
                    $this->analyzeExpr($node->lhs);
                }

                $node->type = $rhsType;
                return $node->type;

            case NodeKind::ADD:
                // 加算:
                // 左辺と右辺の型を解析
                $lhsType = $this->analyzeExpr($node->lhs);
                $rhsType = $this->analyzeExpr($node->rhs);

                // PTR + INT => PTR
                if ($lhsType->isPointer()) {
                    $node->type = $lhsType;
                    return $node->type;
                }
                // INT + PTR => PTR
                if ($rhsType->isPointer()) {
                    $node->type = $rhsType;
                    return $node->type;
                }
                // INT + INT => INT
                $node->type = Type::int();
                return $node->type;

            case NodeKind::SUB:
                // 減算:
                $lhsType = $this->analyzeExpr($node->lhs);
                $rhsType = $this->analyzeExpr($node->rhs);

                // PTR - PTR => INT (ポインタ同士の差は要素数（整数）)
                if ($lhsType->isPointer() && $rhsType->isPointer()) {
                    $node->type = Type::int();
                    return $node->type;
                }
                // PTR - INT => PTR
                if ($lhsType->isPointer()) {
                    $node->type = $lhsType;
                    return $node->type;
                }
                // INT - INT => INT
                $node->type = Type::int();
                return $node->type;

            case NodeKind::MUL:
            case NodeKind::DIV:
            case NodeKind::EQ:
            case NodeKind::NE:
            case NodeKind::LT:
            case NodeKind::LE:
                // その他の二項演算は左右を走査し、結果型は常に INT
                $this->analyzeExpr($node->lhs);
                $this->analyzeExpr($node->rhs);
                $node->type = Type::int();
                return $node->type;

            default:
                $node->type = Type::int();
                return $node->type;
        }
    }
}
