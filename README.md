# phpcc - PHPでつくるインクリメンタルC言語コンパイラ

`phpcc` は、PHPで記述されたインクリメンタル（段階的）なC言語サブセットコンパイラです。
C言語のソースコード（または数式・文）を入力として取り、x86-64アセンブリ言語（Intel構文）を出力します。

---

## コンセプトと設計方針

1. **PHPによるインクリメンタル開発**
   - 最小限の機能（単一の数値出力）から始めて、段階的に機能を追加・拡張していきます。
2. **圧倒的なコードの読みやすさと丁寧な解説コメント**
   - 初心者や基本的なPHP文法のみを理解している開発者でもコードの意味を追えるよう、詳細で親切な日本語コメントを記述しています。
3. **将来の拡張性を考慮した設計**
   - 単純な段階でも、将来的な構文解析（Lexer / Parser / AST / CodeGen）にスムーズに移行・拡張できるよう、名前空間やオブジェクト構造を整理しています。
4. **Intel構文のアセンブリ出力**
   - 生成されるx86-64アセンブリは `.intel_syntax noprefix` を使用したIntel構文形式です。

---

## 開発ロードマップ (Roadmap)

本プロジェクトは以下のステップに沿ってインクリメンタルに開発を進めます。

- [x] **1. READMEファイルにこのプロジェクトの概要をまとめる** (完了)
- [x] **2. 単なる数字を返すコンパイラを作成(例：42に対して42を返す)** (完了)
- [x] **3. + と - 演算子を追加** (完了)
- [x] **4. トークン間の空白文字を許可するトークナイザを追加** (完了)
- [x] **5. エラーメッセージを改善** (完了)
- [x] **6. *、/ および () を追加** (完了)
- [x] **7. 単項のプラスとマイナスを追加** (完了)
- [x] **8. ==、!=、<=、>= 演算子を追加** (完了)
- [x] **9. セミコロンで区切られた複数の文に対応** (完了)
- [x] **10. 1文字のローカル変数に対応** (完了)
- [x] **11. 複数文字のローカル変数に対応** (完了)
- [x] **12. "return" 文を追加** (完了)
- [x] **13. { ... } （ブロック文）を追加** (完了)
- [x] **14. 空文を追加** (完了)
- [x] **15. "if" 文を追加** (完了)
- [x] **16. "for" 文を追加** (完了)
- [x] **17. "while" 文を追加** (完了)
- [x] **18. LICENSE と README.md を追加** (スキップ)
- [x] **19. エラーメッセージ改善のため各 Node に代表ノードを追加** (完了)
- [x] **20. 単項の & と * を追加** (完了)
- [x] **21. ポインタ演算に対応** (完了)
- [ ] **22. キーワード "int" を追加し、変数定義を必須化**
- [ ] **23. 引数なしの関数呼び出しに対応**
- [ ] **24. 最大6個の引数を持つ関数呼び出しに対応**
- [ ] **25. 引数なしの関数定義に対応**
- [ ] **26. 最大6個の引数を持つ関数定義に対応**

---

## 使い方 (Usage)

### 1. アセンブリの生成

```bash
php phpcc.php "foo = 3; bar = 5; foo + bar;"
```

実行結果（標準出力）：
```assembly
.intel_syntax noprefix
.globl main
main:
  push rbp
  mov rbp, rsp
  sub rsp, 16
  mov rax, rbp
  sub rax, 8
  push rax
  push 3
  pop rdi
  pop rax
  mov [rax], rdi
  push rdi
  pop rax
  mov rax, rbp
  sub rax, 16
  push rax
  push 5
  pop rdi
  pop rax
  mov [rax], rdi
  push rdi
  pop rax
  mov rax, rbp
  sub rax, 8
  push rax
  pop rax
  mov rax, [rax]
  push rax
  mov rax, rbp
  sub rax, 16
  push rax
  pop rax
  mov rax, [rax]
  push rax
  pop rdi
  pop rax
  add rax, rdi
  push rax
  pop rax
  mov rsp, rbp
  pop rbp
  ret
.section .note.GNU-stack,"",@progbits
```

### 2. コンパイルと実行例

```bash
# アセンブリを tmp.s ファイルに出力
php phpcc.php "foo = 3; bar = 5; foo + bar;" > tmp.s

# gcc でアセンブル・リンク
gcc -static -o tmp tmp.s

# 実行
./tmp

# 終了コードの確認 (a + b の計算結果 8 が表示される)
echo $?
```

---

## テストの実行 (Testing)

自動テストスクリプトを実行して、すべてのテストケースがパスするか確認できます。

```bash
make test
# または
./test.sh
```
