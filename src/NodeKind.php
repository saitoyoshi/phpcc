<?php

namespace Compiler;

/**
 * NodeKind 列挙型 (Backed Enum)
 * 
 * 抽象構文木（AST: Abstract Syntax Tree）のノードの種類（分類）を定義します。
 */
enum NodeKind: string {
    case ADD    = 'ADD';    // + (加算)
    case SUB    = 'SUB';    // - (減算)
    case MUL    = 'MUL';    // * (乗算)
    case DIV    = 'DIV';    // / (除算)
    case EQ     = 'EQ';     // == (等価)
    case NE     = 'NE';     // != (不等価)
    case LT     = 'LT';     // < (小なり)
    case LE     = 'LE';     // <= (小なりイコール)
    case ASSIGN = 'ASSIGN'; // = (代入)
    case LVAR   = 'LVAR';   // ローカル変数
    case NUM    = 'NUM';    // 整数値
    case RETURN    = 'RETURN';    // return 文
    case BLOCK     = 'BLOCK';     // { ... } ブロック文 (複文)
    case NULL_STMT = 'NULL_STMT'; // 空文 (;)
    case IF        = 'IF';        // if 文
    case FOR       = 'FOR';       // for 文
    case WHILE     = 'WHILE';     // while 文
    case ADDR      = 'ADDR';      // 単項 & (アドレス取得)
    case DEREF     = 'DEREF';     // 単項 * (ポインタ間接参照)
}
