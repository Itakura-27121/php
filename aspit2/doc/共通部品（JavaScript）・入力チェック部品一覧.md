#入力チェック部品一覧

第一引数が$targetの場合、いずれもjQueryオブジェクトを渡すこと。

## 変換系

#### aspit.modifyZenkakuToHankaku($target)

    /**
     * 指定されたテキスト要素の全角文字（の一部）を半角文字に変換する。
     *
     * @param {object} $target : 操作対象のテキスト要素。
     */
    Aspit.prototype.modifyZenkakuToHankaku = function ($target) {

#### aspit.modifyTrim($target)

    /**
     * 指定されたテキスト要素の先頭および末尾の連続する空白系文字を除去する。
     *
     * @param {object} $target : 操作対象のテキスト要素。
     */
    Aspit.prototype.modifyTrim = function ($target) {

#### aspit.modifyQuote($target)

    /**
     * 指定されたテキスト要素のシングルクォート「'」、ダブルクォート「"」を除去する。
     *
     * @param {object} $target : 操作対象のテキスト要素。
     */
    Aspit.prototype.modifyQuote = function ($target) {

#### aspit.modifyComma($target)

    /**
     * 指定されたテキスト要素のカンマ「,」を除去する。
     *
     * @param {object} $target : 操作対象のテキスト要素。
     */
    Aspit.prototype.modifyComma = function ($target) {

#### aspit.modifyBracket($target)

    /**
     * 指定されたテキスト要素の中括弧「{」、「}」を除去する。
     *
     * @param {object} $target : 操作対象のテキスト要素。
     */
    Aspit.prototype.modifyBracket = function ($target) {

#### aspit.modifyFileSpecial($target)

    /**
     * 指定されたテキスト要素のファイル名に使用不可の文字「\/:*?"<>|」を除去する。
     *
     * @param {object} $target : 操作対象のテキスト要素。
     */
    Aspit.prototype.modifyFileSpecial = function ($target) {

#### aspit.modifySurrogatePair($target)

    /**
     * 指定されたテキスト要素のサロゲートペア文字を除去する。
     *
     * @param {object} $target : 操作対象のテキスト要素。
     */
    Aspit.prototype.modifySurrogatePair = function ($target) {


## 文字列系

※： `rule` は変換指定用の配列。デフォルトは以下の通り。

    {"trim":true,
     "removeQuote":true,
     "removeComma":false,
     "removeBracket":false,
     "removeFileSpecial":false,
     "removeSurrogatePair":true
    }

#### aspit.validateNotEmpty($target, name[, rule])

    /**
     * 指定されたテキスト要素の入力有無判定を行う。
     *
     * @param {object} $target : 判定対象のテキスト要素。
     * @param {string} name    : 判定対象の名称。
     * @param {object} [rule]  : 変換ルールの指定。デフォルトは aspit.defaultConvertRule に依存する。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateNotEmpty = function ($target, name, rule) {

#### aspit.validateNumericCode0($target, name, maxLength)

    /**
     * 指定されたテキスト要素のコード判定（0以上の整数）を行う。
     *
     * @param {object} $target   : 判定対象のテキスト要素。
     * @param {string} name      : 判定対象の名称。
     * @param {number} maxLength : 最大長（※全角文字を2文字で数える）。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateNumericCode0 = function ($target, name, maxLength) {

#### aspit.validateNumericCode1($target, name, maxLength)

    /**
     * 指定されたテキスト要素のコード判定（1以上の整数）を行う。
     *
     * @param {object} $target   : 判定対象のテキスト要素。
     * @param {string} name      : 判定対象の名称。
     * @param {number} maxLength : 最大長（※全角文字を2文字で数える）。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateNumericCode1 = function ($target, name, maxLength) {

#### aspit.validateStringCode($target, name, maxLength)

    /**
     * 指定されたテキスト要素の食材コード判定（英数字と一部の記号）を行う。
     *
     * @param {object} $target   : 判定対象のテキスト要素。
     * @param {string} name      : 判定対象の名称。
     * @param {number} maxLength : 最大長（※全角文字を2文字で数える）。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateStringCode = function ($target, name, maxLength) {

#### aspit.validateFileName($target, name[, maxLength])

    /**
     * 指定されたテキスト要素のファイル名文字列判定を行う。
     *
     * @param {object}  $target   : 判定対象のテキスト要素。
     * @param {string}  name      : 判定対象の名称。
     * @param {number} maxLength : 最大長（※全角文字を2文字で数える）。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateFileName = function ($target, name, maxLength) {

#### aspit.validateMailAddress($target, name, maxLength)

    /**
     * 指定されたテキスト要素のメールアドレス文字列判定を行う。
     *
     * @param {object} $target   : 判定対象のテキスト要素。
     * @param {string} name      : 判定対象の名称。
     * @param {number} maxLength : 最大長（※全角文字を2文字で数える）。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateMailAddress = function ($target, name, maxLength) {

#### aspit.validateHankaku($target, name, maxLength[, rule])

    /**
     * 指定されたテキスト要素の半角文字列判定を行う。
     *
     * @param {object} $target   : 判定対象のテキスト要素。
     * @param {string} name      : 判定対象の名称。
     * @param {number} maxLength : 最大長。
     * @param {object} [rule]    : 変換ルールの指定。デフォルトは aspit.defaultConvertRule に依存する。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateHankaku = function ($target, name, maxLength, rule) {

#### aspit.validateMaxLength($target, name, maxLength[, rule])

    /**
     * 指定されたテキスト要素の最大長チェックを行う。
     *
     * @param {object} $target   : 判定対象のテキスト要素。
     * @param {string} name      : 判定対象の名称。
     * @param {number} maxLength : 最大長（※全角文字を2文字で数える）。
     * @param {object} [rule]    : 変換ルールの指定。デフォルトは aspit.defaultConvertRule に依存する。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateMaxLength = function ($target, name, maxLength, rule) {

#### aspit.validateCompareString($target1, $target2, name)

    /**
     * 指定されたテキスト要素の大小比較（辞書順）を行う。
     *
     * @param {object}  $target1 : 判定対象のテキスト要素１。
     * @param {object}  $target2 : 判定対象のテキスト要素２。
     * @param {string}  name     : 判定対象の名称。
     * @returns {boolean} 妥当な場合true。いずれかが未入力の場合もtrue。
     */
    Aspit.prototype.validateCompareString = function ($target1, $target2, name) {


## 数値文字列

#### aspit.validateNumeric($target, name, intDigit[, decDigit[, minValue[, maxValue]]])

    /**
     * 指定されたテキスト要素の数値判定+桁数判定を行う。
     *
     * @param {object} $target    : 判定対象のテキスト要素。
     * @param {string} name       : 判定対象の名称。
     * @param {number} intDigit   : 整数部桁数。
     * @param {number} [decDigit] : 小数部桁数。
     * @param {number} [minValue] : 最小値。
     * @param {number} [maxValue] : 最大長。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateNumeric = function ($target, name, intDigit, decDigit, minValue, maxValue) {

#### aspit.validateCompareNumeric($target1, $target2, name)

    /**
     * 指定されたテキスト要素の大小比較（数値順）を行う。
     *
     * @param {object}  $target1 : 判定対象のテキスト要素１。
     * @param {object}  $target2 : 判定対象のテキスト要素２。
     * @param {string}  name     : 判定対象の名称。
     * @returns {boolean} 妥当な場合true。いずれかが未入力の場合もtrue。
     */
    Aspit.prototype.validateCompareNumeric = function ($target1, $target2, name) {


## 日付文字列

※： `idPrefix` は年・月・日のidの共通プレフィックス。

#### aspit.validateDate($target_Y, $target_M, $target_D, name[, rejectEmpty[, rejectFuture[, minYear[, maxYear]]]])

    /**
     * 指定されたテキスト要素の日付判定を行う。
     *
     * @param {object}  $target_Y      : 判定対象のテキスト要素・年。
     * @param {object}  $target_M      : 判定対象のテキスト要素・月。
     * @param {object}  $target_D      : 判定対象のテキスト要素・日。
     * @param {string}  name           : 判定対象の名称。
     * @param {boolean} [rejectEmpty]  : 未入力ＮＧの場合true。
     * @param {boolean} [rejectFuture] : 未来日ＮＧの場合true。
     * @param {number} [minYear]      : 最小年（デフォルト1900）。
     * @param {number} [maxYear]      : 最大年（デフォルト2999）。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateDate = function ($target_Y, $target_M, $target_D, name, rejectEmpty, rejectFuture, minYear, maxYear) {

#### aspit.validateDateByPrefix(idPrefix, name[, rejectEmpty[, rejectFuture[, minYear[, maxYear]]]])

    /**
     * 指定されたテキスト要素（idプレフィックス指定）の日付判定を行う。
     *
     * @param {string}  idPrefix       : 年・月・日のidの共通プレフィックス。
     * @param {string}  name           : 判定対象の名称。
     * @param {boolean} [rejectEmpty]  : 未入力ＮＧの場合true。
     * @param {boolean} [rejectFuture] : 未来日ＮＧの場合true。
     * @param {number}  [minYear]      : 最小年（デフォルト1900）。
     * @param {number}  [maxYear]      : 最大年（デフォルト2999）。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateDateByPrefix = function (idPrefix, name, rejectEmpty, rejectFuture, minYear, maxYear) {

#### aspit.validateCompareDate($target1_Y, $target1_M, $target1_D, $target2_Y, $target2_M, $target2_D, name)

    /**
     * 指定されたテキスト要素の大小比較（日付順）を行う。
     *
     * @param {object}  $target1_Y : 判定対象のテキスト要素１・年。
     * @param {object}  $target1_M : 判定対象のテキスト要素１・月。
     * @param {object}  $target1_D : 判定対象のテキスト要素１・日。
     * @param {object}  $target2_Y : 判定対象のテキスト要素２・年。
     * @param {object}  $target2_M : 判定対象のテキスト要素２・月。
     * @param {object}  $target2_D : 判定対象のテキスト要素２・日。
     * @param {string}  name       : 判定対象の名称。
     * @returns {boolean} 妥当な場合true。いずれかが未入力の場合もtrue。
     */
    Aspit.prototype.validateCompareDate = function ($target1_Y, $target1_M, $target1_D, $target2_Y, $target2_M, $target2_D, name) {

#### aspit.validateCompareDateByPrefix(idPrefix1, idPrefix2, name)

    /**
     * 指定されたテキスト要素（idプレフィックス指定）の大小比較（日付順）を行う。
     *
     * @param {string}  idPrefix1 : 年・月・日のidの共通プレフィックス。
     * @param {string}  idPrefix2 : 年・月・日のidの共通プレフィックス。
     * @param {string}  name      : 判定対象の名称。
     * @returns {boolean} 妥当な場合true。いずれかが未入力の場合もtrue。
     */
    Aspit.prototype.validateCompareDateByPrefix = function (idPrefix1, idPrefix2, name) {


##時刻文字列

※： `roundUnit` は丸め単位（0、1の場合丸め無し）、`roundType` は丸め種別（0:切上げ、1:切捨て）。

#### aspit.validateTime($target, name[, roundUnit, roundType])

    /**
     * 指定されたテキスト要素の時刻判定+丸め処理を行う。
     *
     * @param {object}  $target   : 判定対象のテキスト要素。
     * @param {string}  name      : 判定対象の名称。
     * @param {number} roundUnit : 丸め単位（0、1の場合丸め無し）。
     * @param {number} roundType : 丸め種別（0:切上げ、1:切捨て）。
     * @returns {boolean} 妥当な場合true
     */
    Aspit.prototype.validateTime = function ($target, name, roundUnit, roundType) {

#### aspit.validateCompareTime($target1, $target2, name[, switchTime])

    /**
     * 指定されたテキスト要素の大小比較（時刻順）を行う。
     *
     * @param {object}  $target1     : 判定対象のテキスト要素１。
     * @param {object}  $target2     : 判定対象のテキスト要素２。
     * @param {string}  name         : 判定対象の名称。
     * @param {string}  [switchTime] : 日付切替時刻（HH:MM形式文字列）。
     * @returns {boolean} 妥当な場合true。いずれかが未入力の場合もtrue。
     */
    Aspit.prototype.validateCompareTime = function ($target1, $target2, name, switchTime) {
