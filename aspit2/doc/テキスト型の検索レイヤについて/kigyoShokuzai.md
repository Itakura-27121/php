#テキスト型の検索レイヤについて

## 「企業食材」検索レイヤ

★仕入先ユーザログオン版はサポート無し。

### ・企業ユーザ

    [
    'fcmode'                   => 'FCMode',
    'kigyoCode'                => '企業CD',
    'tenpoCode'                => '店舗CD',
    'shiiresakiCode'           => '仕入先CD(カンマ区切り複数指定可)',
    'useDate'                  => '取扱基準日(yyyy/MM/dd)',
    'excludeHanseihinDisabled' => '発注不可半製品を除外する場合1',
    'excludeDaibunruiDeleted'  => '[M_大分類]が削除された食材を除外する場合1',
    'includePlanToDelete'      => '[削除予定日付]が設定された食材を含める場合1',
    'callback'                 => '追加ボタン押下時に呼び出される関数',
    'repeatAdding'             => '追加ボタンを繰り返し押下可能にする場合1'
    'cookiePrefix'             => '表示件数などをCookie保存する場合のCookieキーのプレフィックス'
    'addedShokuzaiCodeList'    => '追加済み企業食材CDのカンマ区切り文字列'
    ]
    企業CDは特定必須。通常の本部・店舗ユーザならば省略してよい。
    店舗CDは 'callback' 指定アリの場合は特定必須。店舗ユーザならば省略してよい。
    FCジー・FCザーの場合、企業未選択時はレイヤを表示すべきでない。
    [削除予定日付]<'9999/99/99'の食材は通常表示しない

###・仕入先ユーザ

サポート無し。

#### 'callback'について

'callback' 指定なしの場合は、「choiceモード」で動作します。

    ・明細部はリンクになる
    ・リンク押下時に aspit.addTextSearchLayer() の第４引数＆第５引数に渡したセレクタへ値が設定される

'callback' 指定ありの場合は、「addモード」で動作します。

    ・明細部に「追加ボタン」が表示される。
    ・「追加ボタン」押下時に、'callback'に指定された関数が呼び出される。
    ・引数は食材情報のオブジェクト（JSON）
    ・aspit.addTextSearchLayer() の第４引数＆第５引数に渡した値は使用されない
    （※指定の省略は出来ない。ダミー項目で良いので指定すること）

#### 'cookiePrefix'について

Cookie保存対象は以下の４つ

    ・表示件数
    ・食材指定方法
    ・取扱食材
    ・オーダーブック登録状況

'cookiePrefix'未指定の場合はCookie保存なし
