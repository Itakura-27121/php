#セレクトボックス・検索レイヤ共通部品の個別パラメータ

## 仕入先セレクト

### ・vValueKey用の識別用キー
    'pkey' : 仕入先CD
    'code' : 仕入先CD
### ・vTextKey用の識別用キー
    'name' : 仕入先略称

### ・企業ユーザ（本部・店舗・SVR）

    [
    'fixOnly'                    => 'true時、サーバ問い合わせせずに固定項目のみ表示',
    'fcmode'                     => 'FCMode',
    'tenpoKubun'                 => '抽出店舗区分',
    'baseDate'                   => '閉店基点日(yyyy/MM/dd)',
    'flagRefineOnlyKigyo'        => '絞り込み条件企業限定フラグ(0:店舗でも絞り込む 1:企業のみで絞り込む)',
    'hasAuthorityInsertShokuzai' => '0:絞り込み無し 1:企業が食材登録権限を有している仕入先のみに絞り込む',
    'hasAuthorityInsertDenpyo'   => '0:絞り込み無し 1:店舗が伝票登録権限を有している仕入先のみに絞り込む',
    'excludeKenpinTrust'         => '0:絞り込み無し 1:「自動検品区分＝1:委任」の仕入先を除外する（※flagRefineOnlyKigyo＝1の場合無効）',
    'showNotTraded'              => '未取引表示フラグ（0:未取引の場合表示しない、1:未取引でも表示する）',
    'kigyoCode'                  => '企業CD',
    'tenpoCode'                  => '店舗CD',
    'codeFrom'                   => '仕入先CD(From)',
    'codeTo'                     => '仕入先CD(To)',
    'name'                       => '仕入先名称',
    'checkTrueFcKubun'           => '0 or 1（真FC区分を条件に含めるかどうか。0:条件に含めない、1:条件に含める）',
    ]

店舗ユーザの場合は 'tenpoCode' の指定を省略するか、０指定を推奨。
業務画面側からログオン店舗CDを渡すのは非推奨。

Rev 19.7.4現在、以下の条件は未サポートです。

    ・取引設定参照区分

###・仕入先ユーザ（メーカー）

サポート対象外です。

### ・仕入先ユーザ

    [
    'fixOnly'                    => 'true時、サーバ問い合わせせずに固定項目のみ表示',
    'tenpoKubun'                 => '抽出店舗区分',
    'baseDate'                   => '閉店基点日(yyyy/MM/dd)',
    'flagRefineOnlyKigyo'        => '絞り込み条件企業限定フラグ(0:店舗でも絞り込む 1:企業のみで絞り込む)',
    'hasAuthorityInsertShokuzai' => '0:絞り込み無し 1:企業が食材登録権限を有している仕入先のみに絞り込む',
    'hasAuthorityInsertDenpyo'   => '0:絞り込み無し 1:店舗が伝票登録権限を有している仕入先のみに絞り込む',
    'excludeKenpinTrust'         => '0:絞り込み無し 1:「自動検品区分＝1:委任」の仕入先を除外する（※flagRefineOnlyKigyo＝1の場合無効）',
    'showNotTraded'              => '未取引表示フラグ（0:未取引の場合表示しない、1:未取引でも表示する）',
    'kigyoCode'                  => '企業CD',
    'tenpoCode'                  => '店舗CD',
    'codeFrom'                   => '仕入先CD(From)',
    'codeTo'                     => '仕入先CD(To)',
    'name'                       => '仕入先名称',
    'isChoai'                    => '0 or 1（帳合先用モジュールからの呼出の場合1）',
    'isSelectboxChoai'           => '0 or 1（帳合先セレクトボックスを生成する場合1）',
    ]

仕入先ユーザの場合は以下の場合を想定
・帳合仕入先ユーザが、自社が帳合に入る受注仕入先を取得する（isChoaiに1を指定）
・メーカー仕入先ユーザが、選択した企業店舗との取引で帳合に入る仕入先を取得する（isSelectboxChoaiに1を指定）

###・管理者ユーザ

サポート対象外です。

###・メーカーユーザ

サポート対象外です。

