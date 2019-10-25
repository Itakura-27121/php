#セレクトボックス・検索レイヤ共通部品の個別パラメータ

## 「地区」セレクト

### ・vValueKey用の識別用キー
    'pkey' : 企業CDの０埋め8桁+地区CDの0埋め4桁
    'code' : 地区CD
    
### ・vTextKey用の識別用キー
    'name' : 地区名称
    

### ・企業ユーザ

    [
    'fixOnly'    => 'true時、サーバ問い合わせせずに固定項目のみ表示',
    'fcmode'     => 'FCMode',
    'tenpoKubun' => '抽出店舗区分',
    'baseDate'   => '閉店基点日(yyyy/MM/dd)',
    'kigyoCode'  => '企業CD',
    'codeFrom'   => '地区CD(From)',
    'codeTo'     => '地区CD(To)',
    'name'       => '地区名称',
    ]



###・仕入先ユーザ

サポート無し。


## 実装

SelectboxChikuDao を参照
