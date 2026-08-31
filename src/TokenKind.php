<?php

namespace Compiler;

/**
 * TokenKind 列挙型 (Backed Enum)
 * 
 * トークンの種類（分類）を定義する列挙型です。
 * PHP 8.1 以降の Enum 機能を使用し、型安全性と自己ドキュメント性を高めています。
 */
enum TokenKind: string {
    case RESERVED = 'RESERVED'; // 記号 (+ や - など)
    case IDENT    = 'IDENT';    // 識別子 (変数名 a〜z など)
    case NUM      = 'NUM';      // 整数値
    case EOF      = 'EOF';      // 入力の終端 (End of File)
}
