<?php

namespace Compiler;

/**
 * Type クラス
 * 
 * C言語における変数の「型（Type）」を表すデータ構造です。
 * 
 * 【ポインタの型の構造】
 * - 整数型: INT (基本型)
 * - ポインタ型: PTR (何かの型へのポインタ)
 *   ポインタ型は「何へのポインタか」を表す基底型 ($base) を持ちます。
 *   例:
 *     - int の型: INT (base: null)
 *     - int へのポインタ (int *): PTR (base: INT)
 *     - int へのポインタへのポインタ (int **): PTR (base: PTR(INT))
 */
class Type {
    /**
     * @param TypeKind $kind 型の種類 (INT または PTR)
     * @param Type|null $base ポインタ型の場合に指し示す先の型 (PTR のときのみ使用)
     */
    public function __construct(
        public TypeKind $kind,
        public ?Type $base = null
    ) {}

    /**
     * 基本の INT 型インスタンスを生成して返します。
     *
     * @return self
     */
    public static function int(): self {
        return new self(TypeKind::INT);
    }

    /**
     * 指定された型へのポインタ型インスタンスを生成して返します。
     *
     * @param Type $base ポインタが指す先の型
     * @return self
     */
    public static function pointerTo(Type $base): self {
        return new self(TypeKind::PTR, $base);
    }

    /**
     * 型がポインタ型 (PTR) かどうかを判定します。
     *
     * @return bool
     */
    public function isPointer(): bool {
        return $this->kind === TypeKind::PTR;
    }

    /**
     * この型が指し示す先の型のサイズ（バイト数）を返します。
     * 現在の言語サブセットでは、すべての値（int および ポインタ）は 8 バイト（64bit）です。
     *
     * @return int
     */
    public function baseSize(): int {
        if ($this->base === null) {
            return 8; // デフォルトは 8 バイト
        }
        return 8; // 将来 short/char などが追加されるまでは 8 バイト
    }
}
