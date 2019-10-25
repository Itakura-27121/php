#セレクトボックス・検索レイヤ共通部品の個別パラメータ

## 「中分類」セレクト

### ・vValueKey用の識別用キー
    'pkey' : 企業CDの０埋め8桁+大分類CDの0埋め4桁+中分類CDの0埋め4桁
    'code' : 中分類CD
    
### ・vTextKey用の識別用キー
    'name' : 中分類名称
    

### ・企業ユーザ

    [
    'fixOnly'       => 'true時、サーバ問い合わせせずに固定項目のみ表示',
    'fcmode'        => 'FCMode',
    'tenpoKubun'    => '抽出店舗区分',
    'baseDate'      => '閉店基点日(yyyy/MM/dd)',
    'codeFrom'      => '中分類CD(From)',
    'codeTo'        => '中分類CD(To)',
    'name'          => '中分類名称',
    'kigyoCode'     => '企業CD',
    'daibunruiCode' => '大分類CD',
    ]

大分類CD=0の場合は、すべて表示する代わりに「fixOnly＝true」とすることを推奨。

###・仕入先ユーザ

    [
    'fixOnly'         => 'true時、サーバ問い合わせせずに固定項目のみ表示',
    'kigyoTenpo'      => '企業店舗選択',
    'tenpoKubun'      => '抽出店舗区分',
    'baseDate'        => '閉店基点日(yyyy/MM/dd)',
    'maintenanceOnly' => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
    'eigyoshoCode'    => '指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定。※「全ての営業所」という指定はない）',
    'codeFrom'        => '中分類CD(From)',
    'codeTo'          => '中分類CD(To)',
    'name'            => '中分類名称',
    'kigyoCode'       => '企業CD',
    'daibunruiCode'   => '大分類CD',
    ]
