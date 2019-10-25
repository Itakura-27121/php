#テキスト型の検索レイヤについて

## 「従業員」検索レイヤ

★仕入先ログオン版はサポート無し。

### ・vLayerLevel
    レイヤの上にカレンダーの表示があり得るため、１～２。

### ・企業ユーザ

    [
    'fcmode'     => 'FCMode',
    'tenpoKubun' => '抽出店舗区分',
    'baseDate'   => '閉店基点日(yyyy/MM/dd)',
    'kigyoCode'  => '企業CD',
    'tenpoType'  => 'tenpo' or 'fcOwnerTenpo',
    ]
    原則、kigyoCodeは0でない値を渡すようにすること。
    FCジー・FCザーの場合、企業未選択時はレイヤを表示しないほうが良い。

    必要がない限りtenpoTypeは省略すること。（'tenpo'と扱われる）
    (tbf320)違算人件費チェック／再計算 画面の場合、'fcOwnerTenpo'を渡すことがある。

###・仕入先ユーザ

サポート無し。
