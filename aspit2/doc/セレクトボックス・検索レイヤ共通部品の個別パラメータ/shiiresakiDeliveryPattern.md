#セレクトボックス・検索レイヤ共通部品の個別パラメータ

★「仕入先配送パターン」の注意事項：「基本配送」は[配送ﾊﾟﾀｰﾝCD]=0

よって、『全ての仕入先配送パターン』は[配送ﾊﾟﾀｰﾝCD]=''を前提に設計するとよい。

★当面、仕入先配送パターン検索レイヤは準備しない。

## 「仕入先配送パターン」セレクト

### ・vValueKey用の識別用キー
    'pkey' : 企業CDの０埋め8桁+仕入先CDの０埋め8桁+配送ﾊﾟﾀｰﾝCDの０埋め4桁
    'code' : 配送ﾊﾟﾀｰﾝCD
    
### ・vTextKey用の識別用キー
    'name' : 配送ﾊﾟﾀｰﾝ名称
    

### ・企業ユーザ

    [
    'fixOnly'              => 'true時、サーバ問い合わせせずに固定項目のみ表示',
    'fcmode'               => 'FCMode',
    'shiiresakiCode'       => '仕入先CD',
    'tenpoKubun'           => '抽出店舗区分',
    'baseDate'             => '閉店基点日(yyyy/MM/dd)',
    'codeFrom'             => '配送ﾊﾟﾀｰﾝCD(From)',
    'codeTo'               => '配送ﾊﾟﾀｰﾝCD(To)',
    'name'                 => '配送ﾊﾟﾀｰﾝ名称',
    'requireHacchuControl' => 0 or 1（[M_発注ｺﾝﾄﾛｰﾙ]必須フラグ）,
    'kigyoCode'            => '企業CD',
    ]

企業CD=0の場合は、すべて表示する代わりに「fixOnly＝true」とすることを推奨。

###・仕入先ユーザ

    [
    'fixOnly'              => 'true時、サーバ問い合わせせずに固定項目のみ表示',
    'kigyoTenpo'           => '企業店舗選択',
    'tenpoKubun'           => '抽出店舗区分',
    'baseDate'             => '閉店基点日(yyyy/MM/dd)',
    'maintenanceOnly'      => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
    'eigyoshoCode'         => '指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定。※「全ての営業所」という指定はない）',
    'codeFrom'             => '配送ﾊﾟﾀｰﾝCD(From)',
    'codeTo'               => '配送ﾊﾟﾀｰﾝCD(To)',
    'name'                 => '配送ﾊﾟﾀｰﾝ名称',
    'requireHacchuControl' => 0 or 1（[M_発注ｺﾝﾄﾛｰﾙ]必須フラグ）,
    'kigyoCode'            => '企業CD',
    ]
    仕入先ログオン時、仕入先CDを指定しても無視される（ログオン仕入先CDとなる）
