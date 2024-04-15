#セレクトボックス・検索レイヤ共通部品の個別パラメータ

## 「業態」セレクト

### ・vValueKey用の識別用キー
    'pkey' : 企業CDの０埋め8桁+業態CDの0埋め4桁
    'code' : 業態CD
    
### ・vTextKey用の識別用キー
    'name' : 業態名称
    

### ・企業ユーザ

    [
    'fixOnly'        => 'true時、サーバ問い合わせせずに固定項目のみ表示',
    'fcmode'         => 'FCMode',
    'tenpoKubun'     => '抽出店舗区分',
    'baseDate'       => '閉店基点日(yyyy/MM/dd)',
    'kigyoCode'      => '企業CD',
    'codeFrom'       => '業態CD(From)',
    'codeTo'         => '業態CD(To)',
    'name'           => '業態名称',
    'hasMenuBumon'   => '0:絞り込み無し 1:[M_メニュー部門]に存在する業態のみ抽出'
    'hasMenuGroup'   => '0:絞り込み無し 1:[M_メニューグループ]に存在する業態のみ抽出'
    ]

Rev 18.4.24現在、以下の条件は未サポートです。

    ・発注分類必須フラグ（※ASPではtmfe00(オーダーブック作成支援)でのみ有効）

###・仕入先ユーザ

サポート無し。


## 実装

SelectboxGyotaiDao を参照