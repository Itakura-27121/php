#セレクトボックス・検索レイヤ共通部品の個別パラメータ

## 食材承認担当セレクト

★食材承認担当検索レイヤは準備しない。

### ・vValueKey用の識別用キー
    'pkey' : 企業CDの０埋め8桁+食材承認担当CDの0埋め4桁
    'code' : 食材承認担当CD
    
### ・vTextKey用の識別用キー
    'name' : 食材承認担当名
    

### ・企業ユーザ

    [
    'fixOnly'         => 'true時、サーバ問い合わせせずに固定項目のみ表示',
    'fcmode'          => 'FCMode',
    'tenpoKubun'      => '抽出店舗区分',
    'baseDate'        => '閉店基点日(yyyy/MM/dd)',
    'kigyoCode'       => '企業CD',
    'codeFrom'        => '食材承認担当CD(From)',
    'codeTo'          => '食材承認担当CD(To)',
    'name'            => '食材承認担当名',
    ]

###・仕入先ユーザ

Rev 18.12.25現在、未サポートです。


## 実装

SelectboxShonintantoDao を参照
