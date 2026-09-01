<?php

namespace Compiler;

/**
 * LVar クラス
 * 
 * ローカル変数（Local Variable）の情報を保持するデータ構造です。
 * 変数名 ($name) と、ベースポインタ (RBP) からの負のオフセット ($offset) を保持します。
 */
class LVar {
    /**
     * @param string $name 変数名 (例: "a", "foo", "bar_1")
     * @param int $offset ベースポインタからのオフセット (例: 8, 16, 24...)
     */
    public function __construct(
        public string $name,
        public int $offset
    ) {}
}
