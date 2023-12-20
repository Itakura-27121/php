#テキスト型の検索レイヤについて

## 「仕入先食材」検索レイヤ

★企業ユーザログオン版は基本的にサポート無し。

### ・企業ユーザ

基本的に、企業ユーザはサポート無し。

ただし、「addモード」については、企業本部ユーザに限り利用可能。この場合、店舗CD、仕入先CDの指定が必須。


###・仕入先ユーザ

    [
    'tenpoKubun'              => '抽出店舗区分',
    'baseDate'                => '閉店基点日(yyyy/MM/dd)',
    'eigyoshoCode'            => '指定営業所CD（※通常は指定しないこと。'':デフォルト（ログオン情報依存)、0:営業所未設定。※「全ての営業所」という指定はない）',
    'kigyoCode'               => '企業CD',
    'tenpoCode'               => '店舗CD',
    'shiiresakiCode'          => '仕入先CD',
    'nouhinDate'              => '納品日',
    'deliveryPatternFixed'    => '配送パターン固定フラグ（※後述の説明を参照）',
    'deliveryPatternCode'     => '配送パターンCD（※後述の説明を参照）',
    'deliveryPatternName'     => '配送パターン名称（※後述の説明を参照）',
    'excludeDaibunruiDeleted' => '[M_大分類]が削除された食材を除外する場合1',
    'includePlanToDelete'     => '[削除予定日付]が設定された食材を含める場合1',
    'labelType'               => '返却ラベル形式 name：名称 codeName：(コード)名称 codeNameKikaku：(コード)名称【規格】',
    'callback'                => '追加ボタン押下時に呼び出される関数',
    'repeatAdding'            => '追加ボタンを繰り返し押下可能にする場合1'
    'cookiePrefix'            => '表示件数などをCookie保存する場合のCookieキーのプレフィックス'
    'addedShokuzaiIdList'     => '追加済み食材IDのカンマ区切り文字列'
    'isRebate'                => '0 or 1（リベート伝票の場合1）',
    'isChoai'                 => '0 or 1（帳合先用モジュールからの呼出の場合1）',
    'showChoaiSaki'           => '0 or 1（メーカー仕入先で取引の帳合先を表示する必要がある場合1）'
    ]
    指定営業所CDは食材検索用ではなく、検索部の「大分類」セレクト・「中分類」セレクト・「仕入先配送パターン」セレクト用
    企業CDは特定必須。0でない値を渡すようにすること。
    店舗CDは 'callback' 指定アリの場合は特定必須。0でない値を渡すようにすること。
    [削除予定日付]<'9999/99/99'の食材は通常表示しない

#### 'deliveryPatternFixed'について

'deliveryPatternFixed'＝0:通常時・配送パターンをセレクトボックス表示する

'deliveryPatternFixed'＝1:ラベル表示・deliveryPatternCode＞'' かつ deliveryPatternName＞'' でなければ無効


#### 'callback'について

'callback' 指定なしの場合は、「choiceモード」で動作します。

    ・明細部はリンクになる
    ・リンク押下時に aspit.addTextSearchLayer() の第４引数＆第５引数に渡したセレクタへ値が設定される

'callback' 指定ありの場合は、「addモード」で動作します。

    ・明細部に「追加ボタン」が表示される。
    ・「追加ボタン」押下時に、'callback'に指定された関数が呼び出される。
    ・引数は食材情報のオブジェクト（JSON）
    ・aspit.addTextSearchLayer() の第４引数＆第５引数に渡した値は使用されない
    （※指定の省略は出来ない。ダミー項目で良いので指定すること）

#### 'cookiePrefix'について

Cookie保存対象は以下の２つ

    ・表示件数
    ・食材指定方法
    ※企業食材検索レイヤは「取扱食材」「オーダーブック登録状況」もCookie保存するが、
      仕入先食材検索レイヤは既存のASP版TJF060に合わせて2つだけ保存する

'cookiePrefix'未指定の場合はCookie保存なし

#### 'searchShiiresakiShokuzai_choaisaki'について

メーカー仕入先の場合（'isChoai'で判定）
    検索部の帳合先セレクトボックスから引継
    0：帳合先による絞り込みを行わない
    -1：帳合先が設定されていない食材を抽出する
    上記以外：指定した帳合先CDで絞り込む

帳合仕入先の場合
    ログイン仕入先CDを帳合先CDとして絞り込むので'searchShiiresakiShokuzai_choaisaki'は使用しない
