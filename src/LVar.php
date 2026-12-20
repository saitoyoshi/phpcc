<?php

namespace Compiler;

/**
 * LVar クラス
 * 
 * ローカル変数（Local Variable）の情報を保持するデータ構造です。
 * 変数名 ($name)、ベースポインタ (RBP) からの負のオフセット ($offset)、
 * および変数の型 ($type) を保持します。
 */
class LVar {
    /**
     * @param string $name 変数名 (例: "a", "foo", "bar_1")
     * @param int $offset ベースポインタからのオフセット (例: 8, 16, 24...)
     * @param Type|null $type 変数の型 (ステップ21で型推論により決定)
     */
    public function __construct(
        public string $name,
        public int $offset,
        public ?Type $type = null
    ) {}
}
