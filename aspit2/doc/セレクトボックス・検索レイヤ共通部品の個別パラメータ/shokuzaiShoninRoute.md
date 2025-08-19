#セレクトボックス・検索レイヤ共通部品の個別パラメータ

## 食材承認ルートセレクト

★食材承認ルート検索レイヤは準備しない。

★Rev 18.12.20で、企業CDが一意でないSVRユーザもサポート
★仕入先ユーザで企業CDが一意にならない場合は引数エラーとなる。

★FCジー・FCザーはサポート無し（SVRと同様だが動作確認未実施のため）

### ・vValueKey用の識別用キー

    'pkey' : 企業CDの０埋め8桁+食材承認ﾙｰﾄCDの0埋め4桁
    'code' : 食材承認ﾙｰﾄCD

### ・vTextKey用の識別用キー

    'name' : 食材承認ﾙｰﾄ名

### ・企業ユーザ

    [
    'fixOnly'         => 'true時、サーバ問い合わせせずに固定項目のみ表示',
    'fcmode'          => 'FCMode',
    'tenpoKubun'      => '抽出店舗区分',
    'baseDate'        => '閉店基点日(yyyy/MM/dd)',
    'kigyoCode'       => '企業CD',
    'shiiresakiCode'  => '仕入先CD',
    'codeFrom'        => '食材承認ﾙｰﾄCD(From)',
    'codeTo'          => '食材承認ﾙｰﾄCD(To)',
    'name'            => '食材承認ﾙｰﾄ名',
    'masterDefault'   => 'code' or 'pkey'（マスタの[初期値区分]を元に初期選択する） or ''（マスタの[初期値区分]を参照しない）,
    ]

### ・仕入先ユーザ

    [
    'fixOnly'         => 'true時、サーバ問い合わせせずに固定項目のみ表示',
    'kigyoTenpo'      => '企業店舗選択',
    'tenpoKubun'      => '抽出店舗区分',
    'baseDate'        => '閉店基点日(yyyy/MM/dd)',
    'maintenanceOnly’ => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
    'kigyoCode'       => '企業CD',
    'codeFrom'        => '食材承認ﾙｰﾄCD(From)',
    'codeTo'          => '食材承認ﾙｰﾄCD(To)',
    'name'            => '食材承認ﾙｰﾄ名',
    'masterDefault'   => 'code' or 'pkey'（マスタの[初期値区分]を元に初期選択する） or ''（マスタの[初期値区分]を参照しない）,
    ]

★企業CDが一意にならない場合は'fixOnly'=trueとすること。

## 実装

SelectboxShokuzaiShoninRouteDao を参照
