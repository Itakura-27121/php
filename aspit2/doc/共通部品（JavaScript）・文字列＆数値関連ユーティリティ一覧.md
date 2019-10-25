#文字列関連ユーティリティ一覧

文字列用は、どちらかと言うと内部向け部品が主。

#### aspit.getStringCount(value)

    /**
     * 文字列の長さを、半角は1、全角は2としてカウントする。
     *
     * @param {string} value : カウント対象文字列。
     * @returns {number} カウント結果。
     */
    Aspit.prototype.getStringCount = function (value) {
    
#### aspit.getNumericData(value)

    /**
     * 数値文字列の情報を取得する。
     *
     * @param {string} value 数値文字列。数値妥当性検証は行われない。
     * @returns {{intDigit: number, decDigit: number, value: string}} 数値文字列の情報。
     */
    Aspit.prototype.getNumericData = function (value) {

#### aspit.getTimeData(value)

    /**
     * 時刻文字列の情報を取得する。
     *
     * @param value 時刻文字列。時刻妥当性検証は行われない。
     * @returns {{hour: number, minute: number}} 時刻文字列の情報。
     */
    Aspit.prototype.getTimeData = function (value) {


#数値関連ユーティリティ一覧

#### aspit.calculateHasuByDigit(value, digit, method)

    /**
     * 端数計算処理を行う。
     *
     * VB.NetのCalculateHasuByDigitに引数を合わせて実装。
     * 端数桁数の使い方例：
     * aspit.calculateHasuByDigit(123.4567, 0, HASU_SHORI_METHOD_FLOOR) = 123
     * aspit.calculateHasuByDigit(123.4567, 3, HASU_SHORI_METHOD_FLOOR) = 123.456
     * aspit.calculateHasuByDigit(123.4567, -2, HASU_SHORI_METHOD_FLOOR) = 100
     *
     * @param {number} value  計算対象数値
     * @param {number} digit  端数桁数（0:1の位まで有効、1:小数第1位まで有効、2:小数第2位まで有効…、-1:10の位まで有効、-2:100の位まで有効…）
     * @param {number} method 端数処理方法（0(Floor):切捨て、1(Round):四捨五入、2(Ceiling): 切上げ）
     * @returns {number} 端数処理結果
     */
    Aspit.prototype.calculateHasuByDigit = function (value, digit, method) {
