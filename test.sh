#!/bin/bash

# 使用する PHP バイナリの検出
PHP_BIN="php"
if command -v php >/dev/null 2>&1; then
  PHP_BIN="php"
elif [ -f "./php" ]; then
  PHP_BIN="./php"
fi

# アサート関数（テスト検証用）
# 第1引数: 期待される終了コード (expected)
# 第2引数: コンパイラへの入力文字列 (input)
assert() {
  expected="$1"
  input="$2"

  # phpcc.php でアセンブリを生成し tmp.s に保存
  $PHP_BIN phpcc.php "$input" > tmp.s || exit 1

  # gcc で tmp.s をアセンブル・リンクして実行可能ファイル tmp を作成
  gcc -o tmp tmp.s || exit 1

  # 実行可能ファイル tmp を実行
  ./tmp

  # 実行後の終了コード ($?) を取得
  actual="$?"

  # 結果の検証
  if [ "$actual" = "$expected" ]; then
    echo "$input => $actual"
  else
    echo "$input => $expected expected, but got $actual"
    exit 1
  fi
}

# --- ステップ2 のテストケース ---
assert 0 "0;"
assert 42 "42;"

# --- ステップ3 のテストケース ---
assert 21 "5+20-4;"
assert 41 "12+34-5;"
assert 10 "5+5;"
assert 4 "10-6;"

# --- ステップ4 のテストケース ---
assert 21 " 5 + 20 - 4 ;"
assert 41 "  12 +   34 - 5   ;"

# --- ステップ6 のテストケース ---
assert 47 "5+6*7;"
assert 15 "5*(9-6);"
assert 4 "(3+5)/2;"

# --- ステップ7 のテストケース ---
assert 10 "-10+20;"
assert 10 "---10+20;"
assert 10 "- -10;"
assert 10 "- - +10;"
assert 20 "+20;"
assert 15 "-3*-5;"

# --- ステップ8 のテストケース ---
assert 0 "0==1;"
assert 1 "42==42;"
assert 1 "0!=1;"
assert 0 "42!=42;"

assert 1 "0<1;"
assert 0 "1<1;"
assert 0 "2<1;"
assert 1 "0<=1;"
assert 1 "1<=1;"
assert 0 "2<=1;"

assert 1 "1>0;"
assert 0 "1>1;"
assert 0 "1>2;"
assert 1 "1>=0;"
assert 1 "1>=1;"
assert 0 "1>=2;"

# --- ステップ9 のテストケース ---
assert 1 "1;"
assert 2 "1; 2;"
assert 3 "1+2; 3*4; 3;"
assert 12 "1+2; 3*4;"

# --- ステップ10 のテストケース ---
assert 3 "a=3; a;"
assert 8 "a=3; z=5; a+z;"
assert 6 "a=b=3; a+b;"
assert 5 "a=3; b=5*6-8; a=f=2; a+b-19;"

# --- ステップ11 のテストケース ---
assert 3 "foo=3; foo;"
assert 8 "foo1=3; bar2=5; foo1+bar2;"
assert 6 "foo=bar=3; foo+bar;"
assert 5 "foo=3; bar=5*6-8; foo=baz=2; foo+bar-19;"
assert 10 "return_val=10; return_val;"

# --- ステップ12 のテストケース ("return" 文) ---
assert 1 "return 1;"
assert 2 "return 2; 3;"
assert 3 "a=3; return a;"
assert 8 "a=3; b=5; return a+b;"
assert 3 "a=3; return a; a=4;"

# --- ステップ13 のテストケース ({ ... } ブロック文) ---
assert 3 "{ 1; 2; return 3; }"
assert 3 "{ 1; 2; 3; }"
assert 8 "{ a=3; b=5; return a+b; }"
assert 8 "{ a=3; b=5; a+b; }"
assert 5 "{ a=3; { b=2; a=a+b; } return a; }"
assert 5 "{ a=3; { b=2; a=a+b; } a; }"
assert 10 "{ 1; { 2; { 3; { return 10; } } } }"
assert 10 "{ 1; { 2; { 3; 10; } } }"
# --- ステップ14 のテストケース (空文 ;) ---
assert 3 "; ; 3;"
assert 3 "{ ; } 3;"
assert 5 "a=3; ; b=2; ; return a+b;"
assert 3 "a=3; ; ; a;"
assert 10 "; 10;"

# --- ステップ15 のテストケース (if 文) ---
assert 3 "if (0) return 2; return 3;"
assert 3 "if (1-1) return 2; return 3;"
assert 2 "if (1) return 2; return 3;"
assert 2 "if (2*3) return 2; return 3;"
assert 3 "if (0) return 2; else return 3;"
assert 2 "if (1) return 2; else return 3;"
assert 4 "if (0) { 1; 2; return 3; } else { return 4; }"
assert 3 "if (1) { 1; 2; return 3; } else { return 4; }"
assert 2 "a=1; if (a==1) a=2; else a=3; return a;"
assert 3 "a=2; if (a==1) a=2; else a=3; return a;"
assert 3 "if (1) if (0) return 2; else return 3; else return 4;"
assert 4 "if (0) if (0) return 2; else return 3; else return 4;"

# --- ステップ16 のテストケース (for 文) ---
assert 45 "a=0; for (i=0; i<10; i=i+1) a=a+i; return a;"
assert 45 "a=0; for (i=0; i<10; i=i+1) { a=a+i; } return a;"
assert 5 "a=0; for (; a<5; a=a+1) ; return a;"
assert 45 "a=0; i=0; for (; i<10; ) { a=a+i; i=i+1; } return a;"
assert 10 "for (a=0; a<10; a=a+1) ; return a;"
assert 5 "a=0; for (;;) { a=a+1; if (a==5) return a; }"

# --- ステップ17 のテストケース (while 文) ---
assert 10 "a=0; while (a<10) a=a+1; return a;"
assert 10 "a=0; while (a<10) { a=a+1; } return a;"
assert 45 "a=0; i=0; while (i<10) { a=a+i; i=i+1; } return a;"
assert 10 "a=10; while (a<10) a=a+1; return a;"

# --- ステップ20 のテストケース (単項 & と *) ---
assert 3 "x=3; return *&x;"
assert 3 "x=3; y=&x; return *y;"
assert 3 "x=3; y=&x; z=&y; return **z;"
assert 5 "x=3; y=&x; *y=5; return x;"
assert 5 "x=3; y=5; z=&x; *z=5; return x;"
assert 7 "x=3; y=5; p=&x; q=&y; *p=2; *q=5; return *p+*q;"

# --- ステップ21 のテストケース (ポインタ演算) ---
assert 3 "x=3; y=5; p=&y; return *(p+1);"
assert 3 "x=3; y=5; p=&y; return *(1+p);"
assert 5 "x=3; y=5; p=&x; return *(p-1);"
assert 7 "x=3; y=5; p=&y; *(p+1)=7; return x;"
assert 7 "x=3; y=5; p=&y; *(1+p)=7; return x;"
assert 1 "x=3; y=5; p=&y; q=&x; return q-p;"
assert 2 "x=3; y=5; z=7; p=&z; q=&x; return q-p;"

echo "OK"

