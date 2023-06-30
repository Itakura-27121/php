#セレクトボックス・検索レイヤ共通部品の個別パラメータ

## 「企業」セレクトボックス・検索レイヤ

### ・vValueKey用の識別用キー

    'pkey' : 企業CD
    'code' : 企業CD

### ・vTextKey用の識別用キー

    'name' : 企業略称

### ・企業ユーザ（本部・店舗・SVR）

    [
    'fixOnly'                    =>'true時、サーバ問い合わせせずに固定項目のみ表示',
    'fcmode'                     =>'FCMode',
    'tenpoKubun'                 =>'抽出店舗区分',
    'baseDate'                   =>'閉店基点日(yyyy/MM/dd)',
    'codeFrom'                   =>'企業CD(From)',
    'codeTo'                     =>'企業CD(To)',
    'name'                       =>'企業名称',
    'checkTrueFcKubun'           => '0 or 1（真FC区分を条件に含めるかどうか。0:条件に含めない、1:条件に含める）',
    'excludeSelf'                => '0 or 1（自分自身を除外するかどうか。0:除外しない、1:除外する）',
    ]

Rev 19.2.1現在、以下の条件は未サポートです。

    ・データ絞込区分

### ・仕入先ユーザ

    [
    'fixOnly'                    =>'true時、サーバ問い合わせせずに固定項目のみ表示',
    'kigyoTenpo'                 =>'企業店舗選択',
    'tenpoKubun'                 =>'抽出店舗区分',
    'baseDate'                   =>'閉店基点日(yyyy/MM/dd)',
    'codeFrom'                   =>'企業CD(From)',
    'codeTo'                     =>'企業CD(To)',
    'name'                       =>'企業名称',
    'maintenanceOnly'            => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
    'hasAuthorityInsertShokuzai' =>'0:絞り込み無し 1:仕入先が食材登録権限を有している企業のみに絞り込む',
    'eigyoshoCode'               =>'指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定、9999:全ての営業所）',
    'excludeSoftMerit'           =>'0:絞り込み無し 1:「[M_発注ｺﾝﾄﾛｰﾙ].[ｿﾌﾒﾘ使用ﾌﾗｸﾞ] = 0」の企業のみにする（※ソフメリ企業の除外）',
    ]

### ・管理者ユーザ

サポート対象外です。

### ・メーカーユーザ

サポート対象外です。

