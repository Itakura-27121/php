#セレクトボックス・検索レイヤ共通部品の個別パラメータ

## 営業所セレクト

### ・vValueKey用の識別用キー

    'pkey' : 企業CDの０埋め8桁+科目CDの0埋め4桁
    'code' : 科目CD

### ・vTextKey用の識別用キー

    'name' : 科目名称

### ・企業ユーザ

    [
    'fixOnly'           => 'true時、サーバ問い合わせせずに固定項目のみ表示',
    'fcmode'            => 'FCMode',
    'tenpoKubun'        => '抽出店舗区分',
    'baseDate'          => '閉店基点日(yyyy/MM/dd)',
    'kigyoCode'         => '企業CD（※FCジー/FCザーでない場合は指定不要）',
    'codeFrom'          => '科目CD(From)',
    'codeTo'            => '科目CD(To)',
    'name'              => '科目名称',
    'summaryKubun'      => '集計区分'　    0:集計科目以外、1:集計科目、9:全て
    'costKubun'         => '経費区分'      0:仕入、1:経費科目、2:原価科目、9:全て （※カンマ区切りで複数指定可）
    'displayGyomuKubun' => '表示業務区分'  0:全てで使用、1:発注・仕入・在庫管理のみで使用、9:全て（※カンマ区切りで複数指定可）
    'checkTrueFcKubun'  => '0 or 1（真FC区分を条件に含めるかどうか。0:条件に含めない、1:条件に含める）',
    ]

### ・仕入先ユーザ

    [
    'fixOnly'           => 'true時、サーバ問い合わせせずに固定項目のみ表示',
    'kigyoTenpo'        => '企業店舗選択',
    'tenpoKubun'        => '抽出店舗区分',
    'baseDate'          => '閉店基点日(yyyy/MM/dd)',
    'maintenanceOnly’   => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
    'eigyoshoCode'      => '指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定、9999:全ての営業所）',
    'kigyoCode'         => '企業CD',
    'codeFrom'          => '科目CD(From)',
    'codeTo'            => '科目CD(To)',
    'name'              => '科目名称',
    'summaryKubun'      => '集計区分'　    0:集計科目以外、1:集計科目、9:全て
    'costKubun'         => '経費区分'      0:仕入、1:経費科目、2:原価科目、9:全て （※カンマ区切りで複数指定可）
    'displayGyomuKubun' => '表示業務区分'  0:全てで使用、1:発注・仕入・在庫管理のみで使用、9:全て（※カンマ区切りで複数指定可）
    'isChoai'           => '0 or 1（帳合先用モジュールからの呼出の場合1）',
    ]

