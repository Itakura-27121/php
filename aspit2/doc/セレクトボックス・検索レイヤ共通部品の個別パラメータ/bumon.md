#セレクトボックス・検索レイヤ共通部品の個別パラメータ

## 「部門」セレクト

★「部門」の注意事項：デフォルトでは[部門CD],[部門名称]単位でDISTINCT。

### ・vValueKey用の識別用キー

    'pkey' : 企業CDの０埋め8桁+店舗CDの0埋め4桁+部門CDの0埋め4桁
    'code' : 部門CD
    'name' : 部門名称
    'codeName' : 部門CDの0埋め4桁+部門名称

### ・vTextKey用の識別用キー

    'name' : 部門名称

### ・企業ユーザ

    [
    'fixOnly'          =>'true時、サーバ問い合わせせずに固定項目のみ表示',
    'fcmode'           => 'FCMode',
    'tenpoKubun'       => '抽出店舗区分',
    'baseDate'         => '閉店基点日(yyyy/MM/dd)',
    'codeFrom'         => '部門CD(From)',
    'codeTo'           => '部門CD(To)',
    'name'             => '部門名称',
    'kigyoCode'        => '企業CD',
    'tenpoCode'        => '店舗CD',
    'bumonBaseDate'    => '部門基点日',
    'pkey'             => '1(true):主キー単位でレコード取得、0(false):コード単位でレコード取得',
    'nameOnly'         => '1(true):名称単位でレコード取得（※pkeyより優先）、0(false):pkey指定に従う',
    'checkTrueFcKubun' => '0 or 1（真FC区分を条件に含めるかどうか。0:条件に含めない、1:条件に含める）',
    ]

店舗CD=0の場合は、すべて表示する代わりに「fixOnly＝true」とするのも手。

店舗ユーザの場合は 'tenpoCode' の指定を省略するか、０指定を推奨。
業務画面側からログオン店舗CDを渡すのは非推奨。

### ・仕入先ユーザ

    [
    'fixOnly'         => 'true時、サーバ問い合わせせずに固定項目のみ表示',
    'kigyoTenpo'      => '企業店舗選択',
    'tenpoKubun'      => '抽出店舗区分',
    'baseDate'        => '閉店基点日(yyyy/MM/dd)',
    'maintenanceOnly' =>  0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
    'eigyoshoCode'    => '指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定、9999:全ての営業所）',
    'codeFrom'        => '部門CD(From)',
    'codeTo'          => '部門CD(To)',
    'name'            => '部門名称',
    'kigyoCode'       => '企業CD',
    'tenpoCode'       => '店舗CD',
    'bumonBaseDate'   => '部門基点日',
    'pkey'            => '1(true):主キー単位でレコード取得、0(false):コード単位でレコード取得',
    'nameOnly'        => '1(true):名称単位でレコード取得（※pkeyより優先）、0(false):pkey指定に従う',
    'isChoai'         => '0 or 1（帳合先用モジュールからの呼出の場合1）',
    ]
