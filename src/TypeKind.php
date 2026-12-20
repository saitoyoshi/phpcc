<?php

namespace Compiler;

/**
 * TypeKind 列挙型 (Backed Enum)
 * 
 * コンパイラが扱う型の種類を定義します。
 */
enum TypeKind: string {
    case INT = 'INT'; // 整数型 (int)
    case PTR = 'PTR'; // ポインタ型 (*)
}
