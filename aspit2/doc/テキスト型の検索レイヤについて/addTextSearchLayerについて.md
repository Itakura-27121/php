#addTextSearchLayerについて

## 関数宣言

    /**
     * テキスト型の検索レイヤ表示登録処理。
     *
     * aspit.addTextSearchLayer(vType, vTriggerSelector, vLayerLevel, vTextSelector, vLabelSelector, vCriteriaFactory)
     *
     * @param {string} vType              検索レイヤの種類（"employee", など）
     * @param {string} vTriggerSelector   押下時にレイヤを表示する箇所を示すセレクタ
     * @param {number} vLayerLevel        レイヤ階層値。１～３。
     * @param {string} vTextSelector      テキストのセレクタ
     * @param {string} vLabelSelector     ラベルのセレクタ
     * @param {function} vCriteriaFactory 'key:value'形式条件データの生成関数（"fcmode"、"baseDate"、"tenpoKubun"は未定義時設定されるので、最小は空要素返却）
     */
    

### ・vType
    検索レイヤの種類。
    当面は、
    'employee' : 従業員検索レイヤ
    だけ。
    食材検索もいずれ追加される見込み。
    
### ・vTriggerSelector
    押下時にレイヤを表示する箇所を示すセレクタ。
    
### ・vLayerLevel
    レイヤ階層値。１～３。
    レイヤ上にさらにレイヤが表示される場合、１～２でなければ破綻する。
    
### ・vTextSelector
    テキストのセレクタ。
    <input type=text>を想定しているが、<input type=hidden>でも良い。
    
### ・vLabelSelector
    ラベルのセレクタ。
    <span>を想定。
    jQueryの.text(str)を使用するため、<input>や<select>のようなフォーム要素は不可。

## その他

通常の検索レイヤとは異なり、「vValueKey」、「vTextKey」はない。

同じような制御がどうしてもやりたい場合、vCriteriaFactoryを利用して無理やり制御すること。

