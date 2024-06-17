#セレクトボックス・検索レイヤ共通部品の個別パラメータ

## 店舗セレクト

### ・vValueKey用の識別用キー

    'pkey' : 企業CDの０埋め8桁+店舗CDの0埋め4桁
    'code' : 店舗CD

### ・vTextKey用の識別用キー

    'name' : 店舗名称

### ・企業ユーザ

    [
    'fixOnly'          => 'true時、サーバ問い合わせせずに固定項目のみ表示',
    'fcmode'           =>'FCMode',
    'tenpoKubun'       =>'抽出店舗区分',
    'baseDate'         =>'閉店基点日(yyyy/MM/dd)',
    'codeFrom'         =>'店舗CD(From)',
    'codeTo'           =>'店舗CD(To)',
    'name'             =>'店舗名称',
    'kigyoCode'        =>'企業CD（※カンマ区切りで複数指定可）',
    'gyotaiCode'       =>'業態CD（※カンマ区切りで複数指定可）',
    'chikuCode'        =>'地区CD（※カンマ区切りで複数指定可）',
    'checkTrueFcKubun' => '0 or 1（真FC区分を条件に含めるかどうか。0:条件に含めない、1:条件に含める）',
    'fcSeikyuTenpo'    => '0 or 1（M_FC管理2023.請求書出力単位が店舗単位の店舗のみ表示する場合1）',
    'fcKigyoCode'      =>'FC企業CD（※カンマ区切りで複数指定可）',
    'hasMenuBumon'     => '0:絞り込み無し 1:[M_店舗メニュー部門]に存在する店舗のみ抽出',
    'tankaKubunFilter' => '絞込用店舗単価適用区分（0:店舗単価適用しない店舗のみ、1:店舗単価適用する店舗のみ、9:全て(※規定値)）',
    ]

Rev 19.6.3現在、以下の条件は未サポートです。

    ・分析グループ
    ・絞込用店舗単価適用区分
    ・発注分類必須フラグ
    ・企業データ絞込区分

### ・仕入先ユーザ

    [
    'fixOnly'            => 'true時、サーバ問い合わせせずに固定項目のみ表示',
    'kigyoTenpo'         =>'企業店舗選択',
    'tenpoKubun'         =>'抽出店舗区分',
    'baseDate'           =>'閉店基点日(yyyy/MM/dd)',
    'maintenanceOnly'    => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
    'eigyoshoCode'       =>'指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定、9999:全ての営業所）',
    'codeFrom'           =>'店舗CD(From)',
    'codeTo'             =>'店舗CD(To)',
    'name'               =>'店舗名称',
    'kigyoCode'          =>'企業CD（※カンマ区切りで複数指定可）',
    'gyotaiCode'         =>'業態CD',
    'chikuCode'          =>'地区CD',
    'isChoai'            =>'0 or 1（帳合先用モジュールからの呼出の場合1）',
    'excludeUnavailable' =>'0 or 1（参照不可店舗を省く場合1）',
    ]

### ・管理者ユーザ

サポート対象外です。

### ・メーカーユーザ

サポート対象外です。

