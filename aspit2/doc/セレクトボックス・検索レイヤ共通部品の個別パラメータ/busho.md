#セレクトボックス・検索レイヤ共通部品の個別パラメータ

## 「部署」セレクト

★「部署」の注意事項：[M_勤怠基本].[部署管理単位] の影響を受ける。
★当面、部署検索レイヤは準備しない。

### ・vValueKey用の識別用キー
    'pkey' : 企業CDの０埋め8桁+部署CDの0埋め4桁
    'code' : 部署CD
    
### ・vTextKey用の識別用キー
    'name' : 部署名称
    

### ・企業ユーザ

    [
    'fixOnly'    => 'true時、サーバ問い合わせせずに固定項目のみ表示',
    'fcmode'     => 'FCMode',
    'tenpoKubun' => '抽出店舗区分',
    'baseDate'   => '閉店基点日(yyyy/MM/dd)',
    'kigyoCode'  => '企業CD',
    'tenpoCode'  => '店舗CD（※単一指定・tenpoPKeyより優先）',
    'tenpoPKey'  => '企業CD8桁+店舗CD4桁（※カンマ区切りで複数指定可）',
    'codeFrom'   => '部署CD(From)',
    'codeTo'     => '部署CD(To)',
    'name'       => '部署名称',
    ]



###・仕入先ユーザ

サポート無し。
