#説明

以下は、jsライブラリ『FixedMidashi』を利用してヘッダ固定をする方法。


#前提

・固定したい行や列に`colspan`や`rowspan`によるセル結合が無いこと

#CTP

・index.ctpに以下の記述を加える。（ライブラリの追加）

    //ヘッダ固定のため、fixed_midashi.jsを利用
    $this->addExtJsLib(ExtJsLib::FIXED_MIDASHI);

・ヘッダ固定をしたいテーブルの記述があるctpファイルに以下の記述を加える。

    $fixedHead = "rows: {$fixedRows}; cols: {$fixedCols}; body-header-id:commandContainer; box-shadow:0 0 0 0;';
    
    ・$fixedRows: 縦スクロール固定ヘッダの行数
    ・$fixedCols: 横スクロール固定ヘッダの列数

※横スクロールの固定が不要な場合、`cols: {$fixedCols};`の記述は不要。

・ヘッダを固定したいテーブルの`<table>`タグに`_fixedhead`属性を以下のように追加する。

    <!--suppress HtmlUnknownAttribute : ヘッダ固定の為 -->
    <table id="detailTable_loadMeisai" class="detail-table" _fixedhead="<?= $fixedHead; ?>">
        .
        .
        .
    </table>

※`_fixedhead`は今回のライブラリで使用する、HTML非標準属性のため、`suppress HtmlUnknownAttribute`コメントを追加して警告を抑制する。

#CSS

・セル幅を指定しない場合、`white-space: nowrap;`で自動改行を禁止する。

    #detailTable_loadMeisai tr td {
        white-space: nowrap;
    }

※セル幅を指定したい場合は、指定したい列に対して`min-width`で指定すること（`width`は効かない）。

※自動改行を有効にしたい列がある場合は`white-space: normal;`を指定すること。また、`max-width`の指定も推奨。

#JavaScript

・以下のメソッドを実行することにより、固定ヘッダのHTMLが生成される。

    FixedMidashi.create();

※固定ヘッダの調整が必要になるたび呼び出す必要があるため、呼び出し漏れが無いようにすること。
  主に以下のタイミングで呼び出しが必要。

    ・検索実行などで明細が表示されるタイミング
    ・検索条件部の開閉で画面最上部から固定ヘッダまでの高さが変わるタイミング
    ・検索条件の変更で検索部の大きさが変わることにより、画面最上部から固定ヘッダまでの高さが変わるタイミング


#注意事項

前提の「固定したい行や列に`colspan`や`rowspan`によるセル結合が無いこと」に反する場合は、
jsライブラリ『FixedMidashi』は使用できないため、自前実装が必要になる。
