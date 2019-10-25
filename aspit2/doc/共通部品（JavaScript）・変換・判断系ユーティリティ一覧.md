#変換系ユーティリティ一覧


#### aspit.lfToBr(value)

    /**
     * 文字列「\n」を文字列「<br>」に変換する。
     *
     * @param {string} value : 変換元文字列。
     * @returns {string} 変換後文字列。
     */
    Aspit.prototype.lfToBr = function (value) {

#### aspit.zenkakuToHankaku(value)

    /**
     * 全角文字（の一部）を半角文字に変換する。
     *
     * 変換対象は英数字と一部の記号（U+FF01～U+FF5E）。
     * カタカナは対象外。
     * 旧は"０１２３４５６７８９．－："だけが対象だった。
     *
     * @param {string} value : 変換元文字列。
     * @returns {string} 変換後文字列。
     */
    Aspit.prototype.zenkakuToHankaku = function (value) {

#### aspit.trim(value)

    /**
     * 先頭および末尾の連続する「半角空白・タブ文字・全角空白」を除去する。
     *
     * @param {string} value : 変換元文字列。
     * @returns {string} 変換後文字列。
     */
    Aspit.prototype.trim = function (value) {
    
#### aspit.removeQuote(value)

    /**
     * シングルクォート「'」、ダブルクォート「"」を除去する。
     *
     * @param {string} value : 変換元文字列。
     * @returns {string} 変換後文字列。
     */
    Aspit.prototype.removeQuote = function (value) {
    
#### aspit.removeComma(value)

    /**
     * カンマ「,」を除去する。
     *
     * @param {string} value : 変換元文字列。
     * @returns {string} 変換後文字列。
     */
    Aspit.prototype.removeComma = function (value) {
    
#### aspit.removeBracket(value)

    /**
     * 中括弧「{」、「}」を除去する。
     *
     * @param {string} value : 変換元文字列。
     * @returns {string} 変換後文字列。
     */
    Aspit.prototype.removeBracket = function (value) {
    
#### aspit.removeFileSpecial(value)

    /**
     * ファイル名に使用不可の文字「\/:*?"<>|」を除去する。
     *
     * @param {string} value : 変換元文字列。
     * @returns {string} 変換後文字列。
     */
    Aspit.prototype.removeFileSpecial = function (value) {
    
#### aspit.removeSurrogatePair(value)

    /**
     * サロゲートペア文字を除去する。
     *
     * @param {string} value : 変換元文字列。
     * @returns {string} 変換後文字列。
     */
    Aspit.prototype.removeSurrogatePair = function (value) {

#### aspit.convertByRule(value[, rule])

    /**
     * ruleに基づいた変換処理。
     *
     * @param {string} value  : 変換元文字列。
     * @param {object} [rule] : 変換ルールの指定。デフォルトは aspit.defaultConvertRule に依存する。
     * @returns {string} 変換後のvalue。
     */
    Aspit.prototype.convertByRule = function (value, rule) {



#判断系ユーティリティ一覧

#### aspit.notEmpty(value[, rule])

    /**
     * 入力有無判定。
     *
     * aspit.notEmpty(value[, rule])
     *
     * @param {string} value  : 判定対象文字列。
     * @param {object} [rule] : 変換ルールの指定。デフォルトは aspit.defaultConvertRule に依存する。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.notEmpty = function (value, rule) {

#### aspit.isValidNumericCode(value)

    /**
     * コード判定（整数・数字以外不可）。
     *
     * @param {string} value : 判定対象文字列。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.isValidNumericCode = function (value) {

#### aspit.isValidStringCode(value)

    /**
     * 食材コード判定（英数字と一部の記号）。
     *
     * @param {string} value : 判定対象文字列。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.isValidStringCode = function (value) {

#### aspit.isValidFileName(value)

    /**
     * ファイル名文字列判定。
     * 
     * @param {string} value : 判定対象文字列。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.isValidFileName = function (value) {

#### aspit.isValidMailAddress(value)

    /**
     * メールアドレス文字列判定。
     *
     * @param {string} value : 判定対象文字列。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.isValidMailAddress = function (value) {

#### aspit.isValidHankaku(value)

    /**
     * 半角文字列判定。
     *
     * @param {string} value : 判定対象文字列。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.isValidHankaku = function (value) {

#### aspit.isValidMaxLength(value, maxLength)

    /**
     * 文字列の最大長チェック。
     *
     * @param {string} value     : 判定対象文字列。
     * @param {number} maxLength : 最大長（※全角文字を2文字で数える）。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.isValidMaxLength = function (value, maxLength) {

#### aspit.isValidNumeric(value)

    /**
     * 数値判定。
     *
     * @param {string} value : 判定対象文字列。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.isValidNumeric = function (value) {

#### aspit.isValidDate(year, month, day)

    /**
     * 日付判定。
     *
     * @param {string}  year        : 判定対象文字列・年。
     * @param {string}  month       : 判定対象文字列・月。
     * @param {string}  day         : 判定対象文字列・日。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.isValidDate = function (year, month, day) {

#### aspit.isValidTime(value)

    /**
     * 時刻判定。
     *
     * @param {string}  value     : 判定対象文字列。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.isValidTime = function (value) {

#### aspit.isSelected($target[, ngList])

    /**
     * 指定されたセレクトボックスが選択済みであるかどうか調べる。
     *
     * @param {object} $target  : 判定対象のセレクトボックス要素。
     * @param {array}  [ngList] : 未選択扱いとする値の配列。省略時は["0"]。
     * @returns {boolean} 選択済みの場合true
     */
    Aspit.prototype.isSelected = function ($target, ngList) {

#### aspit.isSurrogatePairCharacter(vCharCode1, vCharCode2)

    /**
     * 指定された文字コードの組みがサロゲートペア文字であるか否か調べる。
     *
     * @param {number} vCharCode1 文字コード1
     * @param {number} vCharCode2 文字コード2
     * @returns {boolean} サロゲートペア文字の場合true
     */
    Aspit.prototype.isSurrogatePairCharacter = function (vCharCode1, vCharCode2) {

#### aspit.isFunction()

    /**
     * 引数に指定されたオブジェクトが関数かどうか調べる。
     *
     * @param vObj 判断対象のオブジェクト
     * @returns {boolean} vObjが関数の場合true
     */
    Aspit.prototype.isFunction = function (vObj) {

#### aspit.isPc()

    /**
     * デバイス判定（aspit.eqDeviceType(DEVICE_PC)の省略形）。
     *
     * @returns {boolean} PCの場合true
     */
    Aspit.prototype.isPc = function () {

#### aspit.isSmartphone()

    /**
     * デバイス判定（aspit.eqDeviceType(DEVICE_SMARTPHONE)の省略形）。
     *
     * @returns {boolean} スマートフォンの場合true
     */
    Aspit.prototype.isSmartphone = function () {

#### aspit.isTablet()

    /**
     * デバイス判定（aspit.eqDeviceType(DEVICE_TABLET)の省略形）。
     *
     * @returns {boolean} タブレットの場合true
     */
    Aspit.prototype.isTablet = function () {

#### aspit.eqDeviceType(vDeviceType)

    /**
     * デバイス判定。
     *
     * @param vDeviceType デバイス種別定数
     * @returns {boolean} デバイスが指定に合致する場合true
     */
    Aspit.prototype.eqDeviceType = function (vDeviceType) {

#### aspit.existScrollVertical()

    /**
     * 縦スクロールの存在判定処理。
     *
     * @returns {boolean} 縦スクロールが存在する場合true
     */
    Aspit.prototype.existScrollVertical = function () {

#### aspit.existScrollHorizontal()

    /**
     * 横スクロールの存在判定処理。
     *
     * @returns {boolean} 横スクロールが存在する場合true
     */
    Aspit.prototype.existScrollHorizontal = function () {
