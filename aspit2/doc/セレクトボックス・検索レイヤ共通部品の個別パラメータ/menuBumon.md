#セレクトボックス・検索レイヤ共通部品の個別パラメータ

## メニュー部門セレクト

### ・vValueKey用の識別用キー
    'code' : ﾒﾆｭｰ部門CD
    'codeName' : ﾒﾆｭｰ部門の0埋め4桁+ﾒﾆｭｰ部門名称

### ・vTextKey用の識別用キー
    'name' : ﾒﾆｭｰ部門名称

### ・企業ユーザ

    ◯ 通常使用時
    [
    'fcmode'           => 'FCMode',
    'tenpoKubun'       => '抽出店舗区分',
    'baseDate'         => '閉店基点日(yyyy/MM/dd)',
    'kigyoCode'        => '企業CD',
    'gyotaiCode'       => '業態CD',
    'tenpoCode'        => '店舗CD',
    'bumonCode'        => '部門CD',
    'gyotaiTenpoKubun' => '業態店舗区分',
    'menuGroupCode'    => 'メニューグループCD',
    'isSafety'         => '0:通常使用',
    ]

    ◯ 食の安心使用時
    [
    'tenpoCode'    => '店舗CD',
    'isSafety'     => '1 :食の安心機能(FMR060)で使用',
    'tenpoMenuFlg' => '1 :店舗絞込を行う 0: 行わない ※isSafetyが1の場合のみ有効'
    ]

### ・仕入先ユーザ

サポート対象外です。

### ・管理者ユーザ

サポート対象外です。

### ・メーカーユーザ

サポート対象外です。

