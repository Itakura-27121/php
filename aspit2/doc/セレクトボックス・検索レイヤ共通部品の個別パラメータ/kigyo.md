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
    'fcOwner'                    => '0 or 1（M_店舗.FCｵｰﾅｰ企業CD に一致する企業の取得・※本部でのみ有効・このオプションの指定時、絞込用店舗単価適用区分以外のオプションが無効）',
    'tankaKubunFilter'           => '絞込用店舗単価適用区分（0:店舗単価適用しない店舗のみ、1:店舗単価適用する店舗のみ、9:全て(※規定値) ※fcOwnerオプション指定時のみ有効）',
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
    'useSafety'                  =>'0:絞り込み無し 1:「[M_企業修正].[食の安心情報ｻｰﾋﾞｽ使用区分] = 1(使用する)」の企業のみ抽出',
    'isChoai'                    =>'0 or 1（帳合先用モジュールからの呼出の場合1）',
    'excludeUnavailable'         =>'0 or 1（参照不可店舗を省く場合1）',
    'requireTohoRebateModule'    =>'0 or 1（得意先特別条件モジュールからの呼出の場合1）',
    ]

### ・管理者ユーザ

    [
    'codeFrom'                   =>'企業CD(From)',
    'codeTo'                     =>'企業CD(To)',
    'name'                       =>'企業名称',
    'uriageModuleFilter'         =>'0 or 1 (売上モジュール利用企業で絞り込みの場合1)',
    ]

### ・メーカーユーザ

サポート対象外です。

