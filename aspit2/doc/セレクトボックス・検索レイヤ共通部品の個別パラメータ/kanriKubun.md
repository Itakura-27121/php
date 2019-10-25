#セレクトボックス・検索レイヤ共通部品の個別パラメータ


## 「管理区分」セレクト

★「管理区分」の注意事項：デフォルトでは[管理区分CD],[管理区分名称]単位でDISTINCT。

★当面、管理区分検索レイヤは準備しない。

### ・vValueKey用の識別用キー
    'pkey' : 企業CDの０埋め8桁+管理区分CDの0埋め2桁
    'code' : 管理区分CD
    
### ・vTextKey用の識別用キー
    'name' : 管理区分名称
    

### ・企業ユーザ

    [
    'fixOnly'       =>'true時、サーバ問い合わせせずに固定項目のみ表示',
    'fcmode'        => 'FCMode',
    'tenpoKubun'    => '抽出店舗区分',
    'baseDate'      => '閉店基点日(yyyy/MM/dd)',
    'codeFrom'      => '管理区分CD(From)',
    'codeTo'        => '管理区分CD(To)',
    'name'          => '管理区分名称',
    'kigyoCode'     => '企業CD',
    'pkey'          => '1(true):主キー単位でレコード取得、0(false):コード単位でレコード取得',
    ]

###・仕入先ユーザ

サポート無し。
