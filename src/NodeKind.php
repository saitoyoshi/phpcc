<?php

namespace Compiler;

/**
 * NodeKind 列挙型 (Backed Enum)
 * 
 * 抽象構文木（AST: Abstract Syntax Tree）のノードの種類（分類）を定義します。
 */
enum NodeKind: string {
    case ADD = 'ADD'; // + (加算)
    case SUB = 'SUB'; // - (減算)
    case MUL = 'MUL'; // * (乗算)
    case DIV = 'DIV'; // / (除算)
    case NUM = 'NUM'; // 整数値
}
