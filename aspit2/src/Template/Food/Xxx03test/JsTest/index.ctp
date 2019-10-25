<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 * @var string        $mainTitle
 * @var string        $subTitle
 * @var string        $categoryId
 * @var string        $fcmode
 * @var string        $tenpoKubun
 * @var string        $baseDate
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（右側）の終了 ▲▲▲*/ ?>

<?php $this->start('titleContents'); /*▼▼▼ タイトルコンテンツの開始 ▼▼▼*/ ?>
<!--タイトルコンテンツ-->
<div class="flexbox-space-between">
    <div>
        <div class="title-main">JS共通部品テスト</div>
    </div>
    <div class="flexbox-flex-end">
    </div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>


<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="resultContainer">
    <h2>数値入力レイヤ（aspit.bindInputNumber()）のテスト</h2>
    <!--suppress HtmlDeprecatedAttribute テスト用画面なので -->
    <table border="1">
        <thead>
        <tr>
            <td>種類</td>
            <!--suppress HtmlDeprecatedAttribute テスト用画面なので -->
            <td width="390px">数値入力ラベル</td>
            <!--suppress HtmlDeprecatedAttribute テスト用画面なので -->
            <td width="390px">結果INPUT(本来hiddenだが可視化)</td>
        </tr>
        </thead>
        <tbody>
        <tr>
            <td>上限設定（整数部40桁、小数部9桁、マイナス可）</td>
            <td>
                <div id="inputNumeric1" class="number-text" style="width: 380px"></div>
            </td>
            <td><input type="text" class="width-full" title="" id="inputNumeric1Value" value=""></td>
        </tr>
        <tr>
            <td>金額など（整数部9桁、小数不可、マイナス可）</td>
            <td>
                <div id="inputNumeric2" class="number-text" style="width: 80px"></div>
            </td>
            <td><input type="text" class="width-full" title="" id="inputNumeric2Value" value=""></td>
        </tr>
        <tr>
            <td>数量など（整数部6桁、小数部3桁、マイナス不可）</td>
            <td>
                <div id="inputNumeric3" class="number-text" style="width: 80px"></div>
            </td>
            <td><input type="text" class="width-full" title="" id="inputNumeric3Value" value=""></td>
        </tr>
        <tr>
            <td>個数など（整数部6桁、小数不可、マイナス不可）</td>
            <td>
                <div id="inputNumeric4" class="number-text" style="width: 48px"></div>
            </td>
            <td><input type="text" class="width-full" title="" id="inputNumeric4Value" value=""></td>
        </tr>
        </tbody>
    </table>


    <h2>数値入力レイヤ（aspit.openInputNumberLayer()）のテスト</h2>
    <!--suppress HtmlDeprecatedAttribute テスト用画面なので -->
    <table border="1">
        <thead>
        <tr>
            <td>種類</td>
            <!--suppress HtmlDeprecatedAttribute テスト用画面なので -->
            <td width="390px">数値入力ラベル</td>
            <!--suppress HtmlDeprecatedAttribute テスト用画面なので -->
            <td width="390px">結果INPUT(本来hiddenだが可視化)</td>
        </tr>
        </thead>
        <tbody>
        <tr>
            <td>上限設定（整数部40桁、小数部9桁、マイナス可）</td>
            <td>
                <div id="inputNumeric21" class="number-text number-label" style="width: 380px"></div>
            </td>
            <td><input type="text" class="width-full number-field" title="" id="inputNumeric21Value" value=""></td>
        </tr>
        <tr>
            <td>金額など（整数部9桁、小数不可、マイナス可）</td>
            <td>
                <div id="inputNumeric22" class="number-text number-label" style="width: 80px"></div>
            </td>
            <td><input type="text" class="width-full number-field" title="" id="inputNumeric22Value" value=""></td>
        </tr>
        <tr>
            <td>数量など（整数部6桁、小数部3桁、マイナス不可）</td>
            <td>
                <div id="inputNumeric23" class="number-text number-label" style="width: 80px"></div>
            </td>
            <td><input type="text" class="width-full number-field" title="" id="inputNumeric23Value" value=""></td>
        </tr>
        <tr>
            <td>個数など（整数部6桁、小数不可、マイナス不可）</td>
            <td>
                <div id="inputNumeric24" class="number-text number-label" style="width: 48px"></div>
            </td>
            <td><input type="text" class="width-full number-field" title="" id="inputNumeric24Value" value=""></td>
        </tr>
        </tbody>
    </table>

    <h2>変換系ユーティリティの中でも入力値チェック処理でよく使われるもののテスト</h2>
    <!--suppress HtmlDeprecatedAttribute テスト用画面なので -->
    <table border="1">
        <thead>
        <tr>
            <td>JS関数</td>
            <td>入出力</td>
            <td>テスト実行</td>
        </tr>
        </thead>
        <tbody>
        <tr>
            <td><label for="input_modifyZenkakuToHankaku">modifyZenkakuToHankaku</label></td>
            <td><textarea id="input_modifyZenkakuToHankaku" cols="30" rows="5">旧は"０１２３４５６７８９．－："だけが対象、新は、ａｂｃｄｅＡＢＣＤＥ！？＜＞”’‘￥　〜も対象、ひらがなカタカナは対象外</textarea>
            </td>
            <td><input type="button" id="exec_modifyZenkakuToHankaku" value="exec_modifyZenkakuToHankaku"></td>
        </tr>
        <tr>
            <td><label for="input_modifyTrim">modifyTrim</label></td>
            <td><textarea id="input_modifyTrim" cols="30" rows="3">　 と り む 　 </textarea></td>
            <td><input type="button" id="exec_modifyTrim" value="exec_modifyTrim"></td>
        </tr>
        <tr>
            <td><label for="input_modifyQuote">modifyQuote</label></td>
            <td><textarea id="input_modifyQuote" cols="30" rows="3">だぶるくぉーと"しんぐるくぉーと'</textarea></td>
            <td><input type="button" id="exec_modifyQuote" value="exec_modifyQuote"></td>
        </tr>
        <tr>
            <td><label for="input_modifyComma">modifyComma</label></td>
            <td><textarea id="input_modifyComma" cols="30" rows="3">かんま,全角は対象外，</textarea></td>
            <td><input type="button" id="exec_modifyComma" value="exec_modifyComma"></td>
        </tr>
        <tr>
            <td><label for="input_modifyBracket">modifyBracket</label></td>
            <td><textarea id="input_modifyBracket" cols="30" rows="3">{中括弧}[角括弧は対象外]</textarea></td>
            <td><input type="button" id="exec_modifyBracket" value="exec_modifyBracket"></td>
        </tr>
        <tr>
            <td><label for="input_modifyFileSpecial">modifyFileSpecial</label></td>
            <td><textarea id="input_modifyFileSpecial" cols="30" rows="3">ファイルに使えない文字「\/:*?"<>|」</textarea></td>
            <td><input type="button" id="exec_modifyFileSpecial" value="exec_modifyFileSpecial"></td>
        </tr>
        <tr>
            <td><label for="input_modifySurrogatePair">modifySurrogatePair</label></td>
            <td><textarea id="input_modifySurrogatePair" cols="30" rows="3">絵文字とか「🔄🔍」</textarea></td>
            <td><input type="button" id="exec_modifySurrogatePair" value="exec_modifySurrogatePair"></td>
        </tr>
        </tbody>
    </table>
    <h2>判断系ユーティリティの中でも入力値チェック処理でよく使われるもののテスト</h2>
    <!--suppress HtmlDeprecatedAttribute テスト用画面なので -->
    <table border="1">
        <thead>
        <tr>
            <td>JS関数</td>
            <td>入力</td>
            <td>テスト実行</td>
            <td>出力結果</td>
        </tr>
        </thead>
        <tbody>
        <tr>
            <td><label for="input_validateNotEmpty">validateNotEmpty</label></td>
            <td><textarea id="input_validateNotEmpty" cols="30" rows="3"> 'trim'と"removeQuote"と　'removeSurrogatePair'　「🔄🔍」 　</textarea>
            </td>
            <td><input type="button" id="exec_validateNotEmpty" value="exec_validateNotEmpty"></td>
            <td><label><textarea id="output_validateNotEmpty" cols="30" rows="3"></textarea></label></td>
        </tr>
        <tr>
            <td><label for="input_validateCode0">validateNumericCode0</label></td>
            <td>
                <input type="text" class="width-full" id="input_validateCode0" value="1234567890">
                <label for="maxLength_validateCode0">最大長</label>
                <input type="text" id="maxLength_validateCode0" class="numeric-2" value="20">
            </td>
            <td><input type="button" id="exec_validateCode0" value="exec_validateCode0"></td>
            <td><label><input type="text" id="output_validateCode0"></label></td>
        </tr>
        <tr>
            <td><label for="input_validateCode1">validateNumericCode1</label></td>
            <td>
                <input type="text" class="width-full" id="input_validateCode1" value="1234567890">
                <label for="maxLength_validateCode1">最大長</label>
                <input type="text" id="maxLength_validateCode1" class="numeric-2" value="20">
            </td>
            <td><input type="button" id="exec_validateCode1" value="exec_validateCode1"></td>
            <td><label><input type="text" id="output_validateCode1"></label></td>
        </tr>
        <tr>
            <td><label for="input_validateShokuzaiCode">validateStringCode</label></td>
            <td>
                <input type="text" class="width-full" id="input_validateShokuzaiCode"
                       value="1234567890abcABC.-+_@<>/#$%&()=*">
                <label for="maxLength_validateShokuzaiCode">最大長</label>
                <input type="text" id="maxLength_validateShokuzaiCode" class="numeric-2" value="32">
            </td>
            <td><input type="button" id="exec_validateShokuzaiCode" value="exec_validateShokuzaiCode"></td>
            <td><label><input type="text" id="output_validateShokuzaiCode"></label></td>
        </tr>
        <tr>
            <td><label for="input_validateFileName">validateFileName</label></td>
            <td>
                <input type="text" class="width-full" id="input_validateFileName" value="NotPrn">
                <label for="maxLength_validateFileName">最大長</label>
                <input type="text" id="maxLength_validateFileName" class="numeric-2" value="20">
            </td>
            <td><input type="button" id="exec_validateFileName" value="exec_validateFileName"></td>
            <td><label><input type="text" id="output_validateFileName"></label></td>
        </tr>
        <tr>
            <td><label for="input_validateMailAddress">validateMailAddress</label></td>
            <td>
                <input type="text" class="width-full" id="input_validateMailAddress" value="hoge@example.com">
                <label for="maxLength_validateMailAddress">最大長</label>
                <input type="text" id="maxLength_validateMailAddress" class="numeric-2" value="20">
            </td>
            <td><input type="button" id="exec_validateMailAddress" value="exec_validateMailAddress"></td>
            <td><label><input type="text" id="output_validateMailAddress"></label></td>
        </tr>
        <tr>
            <td><label for="input_validateHankaku">validateHankaku</label></td>
            <td>
                <textarea id="input_validateHankaku" cols="30" rows="3">1234567890abcABC+-*/ｱｲｳｴｵ</textarea>
                <label for="maxLength_validateHankaku">最大長</label>
                <input type="text" id="maxLength_validateHankaku" class="numeric-2" value="25">
            </td>
            <td><input type="button" id="exec_validateHankaku" value="exec_validateHankaku"></td>
            <td><label><textarea id="output_validateHankaku" cols="30" rows="3"></textarea></label></td>
        </tr>
        <tr>
            <td><label for="input_validateMaxLength">validateMaxLength</label></td>
            <td>
                <textarea id="input_validateMaxLength" cols="30" rows="3">あいうえおかきくけこ</textarea>
                <label for="maxLength_validateMaxLength">最大長</label>
                <input type="text" id="maxLength_validateMaxLength" class="numeric-2" value="20">
            </td>
            <td><input type="button" id="exec_validateMaxLength" value="exec_validateMaxLength"></td>
            <td><label><textarea id="output_validateMaxLength" cols="30" rows="3"></textarea></label></td>
        </tr>
        <tr>
            <td><label for="input_validateCompareString">validateCompareString</label></td>
            <td>
                <input type="text" class="width-full" id="input1_validateCompareString" value="abc" title="入力１">
                <input type="text" class="width-full" id="input2_validateCompareString" value="xyz" title="入力２">
            </td>
            <td><input type="button" id="exec_validateCompareString" value="exec_validateCompareString"></td>
            <td><label><input type="text" id="output_validateCompareString"></label></td>
        </tr>
        <tr>
            <td><label for="input_validateNumeric">validateNumeric</label></td>
            <td>
                <input type="text" class="width-full" id="input_validateNumeric" value="123.456">
                <label for="intDigit_validateNumeric">intDigit</label>
                <input type="text" id="intDigit_validateNumeric" class="numeric-2" value="7">
                <label for="decDigit_validateNumeric">decDigit</label>
                <input type="text" id="decDigit_validateNumeric" class="numeric-2" value="3">
                <label for="minValue_validateNumeric">minValue</label>
                <input type="text" id="minValue_validateNumeric" class="numeric-10" value="0">
                <label for="maxValue_validateNumeric">maxValue</label>
                <input type="text" id="maxValue_validateNumeric" class="numeric-10" value="1000000">
            </td>
            <td><input type="button" id="exec_validateNumeric" value="exec_validateNumeric"></td>
            <td><label><input type="text" id="output_validateNumeric"></label></td>
        </tr>
        <tr>
            <td><label for="input_validateCompareNumeric">validateCompareNumeric</label></td>
            <td>
                <input type="text" class="width-full" id="input1_validateCompareNumeric" value="123" title="入力１">
                <input type="text" class="width-full" id="input2_validateCompareNumeric" value="456" title="入力２">
            </td>
            <td><input type="button" id="exec_validateCompareNumeric" value="exec_validateCompareNumeric"></td>
            <td><label><input type="text" id="output_validateCompareNumeric"></label></td>
        </tr>
        <tr>
            <td><label for="input_validateDateByPrefix">validateDateByPrefix</label></td>
            <td>
                <?= $this->AspitFood->nengappi('input_validateDateByPrefix', 2015, 2019, date_create()->format('Y/m/d')) ?>
                <br>
                <label for="rejectEmpty_validateDateByPrefix">rejectEmpty</label>
                <input id="rejectEmpty_validateDateByPrefix" type="checkbox" value="1">
                <label for="rejectFuture_validateDateByPrefix">rejectFuture</label>
                <input id="rejectFuture_validateDateByPrefix" type="checkbox" value="1" checked>
                <br>
                <label for="minYear_validateDateByPrefix">minYear</label>
                <input type="text" id="minYear_validateDateByPrefix" class="numeric-4" value="2016">
                <label for="maxYear_validateDateByPrefix">maxYear</label>
                <input type="text" id="maxYear_validateDateByPrefix" class="numeric-4" value="2018">
            </td>
            <td><input type="button" id="exec_validateDateByPrefix" value="exec_validateDateByPrefix"></td>
            <td><label><input type="text" id="output_validateDateByPrefix"></label></td>
        </tr>
        <tr>
            <td><label for="input_validateCompareDateByPrefix">validateCompareDateByPrefix</label></td>
            <td>
                <?= $this->AspitFood->nengappi('input1_validateCompareDateByPrefix', 2015, 2019, date_create()->format('Y/m/d')) ?>
                <br>
                <?= $this->AspitFood->nengappi('input2_validateCompareDateByPrefix', 2015, 2019, date_create()->format('Y/m/d')) ?>
            </td>
            <td><input type="button" id="exec_validateCompareDateByPrefix" value="exec_validateCompareDateByPrefix">
            </td>
            <td><label><input type="text" id="output_validateCompareDateByPrefix"></label></td>
        </tr>
        <tr>
            <td><label for="input_validateTime">validateTime</label></td>
            <td>
                <input type="text" class="numeric-5" id="input_validateTime" value="9:29">
                <?= $this->AspitFood->numberselect('roundUnit_validateTime', [1, 5, 6, 10, 15, 30, 60], ['id' => 'roundUnit_validateTime', 'val' => '1']) ?>
                <?= $this->AspitFood->select('roundType_validateTime', ['0' => '切上げ', '1' => '切捨て'], ['id' => 'roundType_validateTime', 'val' => '0']) ?>
            </td>
            <td><input type="button" id="exec_validateTime" value="exec_validateTime"></td>
            <td><label><input type="text" id="output_validateTime"></label></td>
        </tr>
        <tr>
            <td><label for="input_validateCompareTime">validateCompareTime</label></td>
            <td>
                <label><input type="text" class="numeric-5" id="input1_validateCompareTime" value="09:00"></label>
                <label><input type="text" class="numeric-5" id="input2_validateCompareTime" value="23:59"></label>
                <label for="switchTime_validateCompareTime">switchTime</label>
                <input type="text" id="switchTime_validateCompareTime" class="numeric-5" value="04:00">
            </td>
            <td><input type="button" id="exec_validateCompareTime" value="exec_validateCompareTime"></td>
            <td><label><input type="text" id="output_validateCompareTime"></label></td>
        </tr>
        </tbody>
    </table>
    <h2>変換系ユーティリティのテスト</h2>
    <!--suppress HtmlDeprecatedAttribute テスト用画面なので -->
    <table border="1">
        <thead>
        <tr>
            <td>JS関数</td>
            <td>入力</td>
            <td>テスト実行</td>
            <td>出力結果</td>
        </tr>
        </thead>
        <tbody>
        <tr>
            <td>
                <label for="input_lfToBr">lfToBr</label>
            </td>
            <td>
                <textarea id="input_lfToBr" cols="30" rows="5"><?= getAspitMessage(CODE_DB_ERROR) ?></textarea>
            </td>
            <td>
                <input type="button" id="exec_lfToBr" value="exec_lfToBr">
            </td>
            <td>
                <label><textarea id="output_lfToBr" cols="30" rows="5"></textarea></label>
            </td>
        </tr>
        <tr>
            <td><label for="input_zenkakuToHankaku">zenkakuToHankaku</label></td>
            <td><textarea id="input_zenkakuToHankaku" cols="30" rows="5">旧は"０１２３４５６７８９．－："だけが対象、新は、ａｂｃｄｅＡＢＣＤＥ！？＜＞”’‘￥　〜も対象、ひらがなカタカナは対象外</textarea>
            </td>
            <td><input type="button" id="exec_zenkakuToHankaku" value="exec_zenkakuToHankaku"></td>
            <td><label><textarea id="output_zenkakuToHankaku" cols="30" rows="5"></textarea></label></td>
        </tr>
        <tr>
            <td><label for="input_trim">trim</label></td>
            <td><textarea id="input_trim" cols="30" rows="2">　 と り む 　 </textarea></td>
            <td><input type="button" id="exec_trim" value="exec_trim"></td>
            <td><label><textarea id="output_trim" cols="30" rows="2"></textarea></label></td>
        </tr>
        <tr>
            <td><label for="input_removeQuote">removeQuote</label></td>
            <td><textarea id="input_removeQuote" cols="30" rows="2">だぶるくぉーと"しんぐるくぉーと'</textarea></td>
            <td><input type="button" id="exec_removeQuote" value="exec_removeQuote"></td>
            <td><label><textarea id="output_removeQuote" cols="30" rows="2"></textarea></label></td>
        </tr>
        <tr>
            <td><label for="input_removeComma">removeComma</label></td>
            <td><textarea id="input_removeComma" cols="30" rows="2">かんま,全角は対象外，</textarea></td>
            <td><input type="button" id="exec_removeComma" value="exec_removeComma"></td>
            <td><label><textarea id="output_removeComma" cols="30" rows="2"></textarea></label></td>
        </tr>
        <tr>
            <td><label for="input_removeBracket">removeBracket</label></td>
            <td><textarea id="input_removeBracket" cols="30" rows="2">{中括弧}[角括弧は対象外]</textarea></td>
            <td><input type="button" id="exec_removeBracket" value="exec_removeBracket"></td>
            <td><label><textarea id="output_removeBracket" cols="30" rows="2"></textarea></label></td>
        </tr>
        <tr>
            <td><label for="input_removeFileSpecial">removeFileSpecial</label></td>
            <td><textarea id="input_removeFileSpecial" cols="30" rows="2">ファイルに使えない文字「\/:*?"<>|」</textarea></td>
            <td><input type="button" id="exec_removeFileSpecial" value="exec_removeFileSpecial"></td>
            <td>
                <label><textarea id="output_removeFileSpecial" cols="30" rows="2"></textarea></label>
            </td>
        </tr>
        <tr>
            <td><label for="input_removeSurrogatePair">removeSurrogatePair</label></td>
            <td><textarea id="input_removeSurrogatePair" cols="30" rows="2">絵文字とか「🔄🔍」</textarea></td>
            <td><input type="button" id="exec_removeSurrogatePair" value="exec_removeSurrogatePair"></td>
            <td>
                <label><textarea id="output_removeSurrogatePair" cols="30" rows="2"></textarea></label>
            </td>
        </tr>
        <tr>
            <td><label for="input_convertByRule">convertByRule</label></td>
            <td><textarea id="input_convertByRule" cols="30" rows="3"> 'trim'と"removeQuote"と　'removeSurrogatePair'　「🔄🔍」 　</textarea>
            </td>
            <td><input type="button" id="exec_convertByRule" value="exec_convertByRule"></td>
            <td>
                <label><textarea id="output_convertByRule" cols="30" rows="3"></textarea></label>
            </td>
        </tr>
        </tbody>
    </table>


    <h2>判断系ユーティリティのテスト</h2>
    <!--suppress HtmlDeprecatedAttribute テスト用画面なので -->
    <table border="1">
        <thead>
        <tr>
            <td>JS関数</td>
            <td>入力</td>
            <td>テスト実行</td>
            <td>出力結果</td>
        </tr>
        </thead>
        <tbody>
        <tr>
            <td><label for="input_notEmpty">notEmpty</label></td>
            <td><textarea id="input_notEmpty" cols="30" rows="3">abc123あいうえおカキクケコ</textarea></td>
            <td><input type="button" id="exec_notEmpty" value="exec_notEmpty"></td>
            <td><label><textarea id="output_notEmpty" cols="30" rows="3"></textarea></label></td>
        </tr>
        <tr>
            <td><label for="input_isValidCode">isValidNumericCode</label></td>
            <td><textarea id="input_isValidCode" cols="30" rows="3">1234567890</textarea></td>
            <td><input type="button" id="exec_isValidCode" value="exec_isValidCode"></td>
            <td><label><textarea id="output_isValidCode" cols="30" rows="3"></textarea></label></td>
        </tr>
        <tr>
            <td><label for="input_isValidShokuzaiCode">isValidStringCode</label></td>
            <td><textarea id="input_isValidShokuzaiCode" cols="30"
                          rows="3">1234567890abcABC.-+_@<>/#$%&amp;()=*</textarea>
            </td>
            <td><input type="button" id="exec_isValidShokuzaiCode" value="exec_isValidShokuzaiCode"></td>
            <td><label><textarea id="output_isValidShokuzaiCode" cols="30" rows="3"></textarea></label></td>
        </tr>
        <tr>
            <td><label for="input_isValidFileName">isValidFileName</label></td>
            <td><textarea id="input_isValidFileName" cols="30" rows="3">NotPrn</textarea></td>
            <td><input type="button" id="exec_isValidFileName" value="exec_isValidFileName"></td>
            <td><label><textarea id="output_isValidFileName" cols="30" rows="3"></textarea></label></td>
        </tr>
        <tr>
            <td><label for="input_isValidMailAddress">isValidMailAddress</label></td>
            <td><textarea id="input_isValidMailAddress" cols="30" rows="3">hoge@example.com</textarea></td>
            <td><input type="button" id="exec_isValidMailAddress" value="exec_isValidMailAddress"></td>
            <td><label><textarea id="output_isValidMailAddress" cols="30" rows="3"></textarea></label></td>
        </tr>
        <tr>
            <td><label for="input_isValidHankaku">isValidHankaku</label></td>
            <td><textarea id="input_isValidHankaku" cols="30" rows="3">1234567890abcABC+-*/ｱｲｳｴｵ</textarea></td>
            <td><input type="button" id="exec_isValidHankaku" value="exec_isValidHankaku"></td>
            <td><label><textarea id="output_isValidHankaku" cols="30" rows="3"></textarea></label></td>
        </tr>
        <tr>
            <td><label for="input_isValidMaxLength">isValidMaxLength</label></td>
            <td>
                <textarea id="input_isValidMaxLength" cols="30" rows="3">あいうえおかきくけこ</textarea>
                <input type="text" id="maxLength_isValidMaxLength" title="最大長" class="numeric-2" value="20">
            </td>
            <td><input type="button" id="exec_isValidMaxLength" value="exec_isValidMaxLength"></td>
            <td><label><textarea id="output_isValidMaxLength" cols="30" rows="3"></textarea></label></td>
        </tr>
        <tr>
            <td><label for="input_isValidNumeric">isValidNumeric</label></td>
            <td><textarea id="input_isValidNumeric" cols="30" rows="3">123.456</textarea></td>
            <td><input type="button" id="exec_isValidNumeric" value="exec_isValidNumeric"></td>
            <td><label><textarea id="output_isValidNumeric" cols="30" rows="3"></textarea></label></td>
        </tr>
        <tr>
            <td><label for="input_isValidDate">isValidDate</label></td>
            <td>
                <input type="text" id="year_isValidDate" title="年" class="numeric-4"
                       value="<?= date_create()->format('Y') ?>">年
                <input type="text" id="month_isValidDate" title="月" class="numeric-2"
                       value="<?= date_create()->format('m') ?>">月
                <input type="text" id="day_isValidDate" title="日" class="numeric-2"
                       value="<?= date_create()->format('d') ?>">日
            </td>
            <td><input type="button" id="exec_isValidDate" value="exec_isValidDate"></td>
            <td><label><textarea id="output_isValidDate" cols="30" rows="3"></textarea></label></td>
        </tr>
        <tr>
            <td><label for="input_isValidTime">isValidTime</label></td>
            <td><textarea id="input_isValidTime" cols="30" rows="3">23:59</textarea></td>
            <td><input type="button" id="exec_isValidTime" value="exec_isValidTime"></td>
            <td><label><textarea id="output_isValidTime" cols="30" rows="3"></textarea></label></td>
        </tr>
        <tr>
            <td><label for="input_isSelected">isSelected</label></td>
            <td>
                <select id="input_isSelected" multiple>
                    <option value="0">選択無し</option>
                    <option value="111" selected>111</option>
                    <option value="222">222</option>
                    <option value="333">333</option>
                </select>
            </td>
            <td><input type="button" id="exec_isSelected" value="exec_isSelected"></td>
            <td><label><textarea id="output_isSelected" cols="30" rows="3"></textarea></label></td>
        </tr>
        </tbody>
    </table>


    <h2>文字列関連ユーティリティのテスト</h2>
    <!--suppress HtmlDeprecatedAttribute テスト用画面なので -->
    <table border="1">
        <thead>
        <tr>
            <td>JS関数</td>
            <td>入力</td>
            <td>テスト実行</td>
            <td>出力結果</td>
        </tr>
        </thead>
        <tbody>
        <tr>
            <td><label for="input_getStringCount">getStringCount</label></td>
            <td>
                <input type="text" id="value_getStringCount" title="value" class="" maxlength="13" value="abcあいうdefえお">
            </td>
            <td><input type="button" id="exec_getStringCount" value="exec_getStringCount"></td>
            <td><label><textarea id="output_getStringCount" cols="30" rows="3"></textarea></label></td>
        </tr>
        <tr>
            <td><label for="input_getSubstrByStringCount">getSubstrByStringCount</label></td>
            <td>
                <input type="text" id="value_getSubstrByStringCount" title="value" class="" maxlength="13"
                       value="abcあいうdefえお">
                <input type="text" id="start_getSubstrByStringCount" title="indexStart" class="numeric-2" maxlength="2"
                       value="2">
                <input type="text" id="length_getSubstrByStringCount" title="indexEnd" class="numeric-2" maxlength="2"
                       value="8">
            </td>
            <td><input type="button" id="exec_getSubstrByStringCount" value="exec_getSubstrByStringCount"></td>
            <td><label><textarea id="output_getSubstrByStringCount" cols="30" rows="3"></textarea></label></td>
        </tr>
        </tbody>
    </table>

    <h2>日付関連ユーティリティのテスト</h2>
    <!--suppress HtmlDeprecatedAttribute テスト用画面なので -->
    <table border="1">
        <thead>
        <tr>
            <td>JS関数</td>
            <td>入力</td>
            <td>テスト実行</td>
            <td>出力結果</td>
        </tr>
        </thead>
        <tbody>
        <tr>
            <td><label for="input_getGetsudo">getGetsudo</label></td>
            <td>
                date<?= $this->AspitFood->nengappi('date_getGetsudo', 2015, 2019, date_create()->format('Y/m/d')) ?>
                <br>
                shimeDay<?= $this->AspitFood->text('shimeDay_getGetsudo', 2, ['title' => 'shimeDay', 'class' => 'numeric-2', 'value' => '99']) ?>
                getsudoFlag<?= $this->AspitFood->radio('getsudoFlag_getGetsudo', [0 => '開始月', 1 => '終了月'], ['value' => 0]) ?>
            </td>
            <td>
                <input type="button" id="exec_getGetsudo" value="exec_getGetsudo">
            </td>
            <td><label><textarea id="output_getGetsudo" cols="30" rows="3"></textarea></label></td>
        </tr>
        <tr>
            <td><label for="input_getGetsudoDate">getGetsudoDate</label></td>
            <td>
                getsudo<?= $this->AspitFood->nengetsu('getsudo_getGetsudoDate', 2015, 2019, date_create()->format('Y/m')) ?>
                <br>
                shimeDay<?= $this->AspitFood->text('shimeDay_getGetsudoDate', 2, ['title' => 'shimeDay', 'class' => 'numeric-2', 'value' => '99']) ?>
                getsudoFlag<?= $this->AspitFood->radio('getsudoFlag_getGetsudoDate', [0 => '開始月', 1 => '終了月'], ['value' => 0]) ?>
            </td>
            <td>
                <input type="button" id="exec_getGetsudoDate" value="exec_getGetsudoDate">
            </td>
            <td><label><textarea id="output_getGetsudoDate" cols="30" rows="3"></textarea></label></td>
        </tr>
        <tr>
            <td><label for="input_getGetsudoDateByDate">getGetsudoDateByDate</label></td>
            <td>
                date<?= $this->AspitFood->nengappi('date_getGetsudoDateByDate', 2015, 2019, date_create()->format('Y/m/d')) ?>
                <br>
                shimeDay<?= $this->AspitFood->text('shimeDay_getGetsudoDateByDate', 2, ['title' => 'shimeDay', 'class' => 'numeric-2', 'value' => '99']) ?>
            </td>
            <td>
                未実装
                <!--<input type="button" id="exec_getGetsudoDateByDate" value="exec_getGetsudoDateByDate">-->
            </td>
            <td><label><textarea id="output_getGetsudoDateByDate" cols="30" rows="3"></textarea></label></td>
        </tr>
        </tbody>
    </table>

    <h2>数値関連ユーティリティのテスト</h2>
    <!--suppress HtmlDeprecatedAttribute テスト用画面なので -->
    <table border="1">
        <thead>
        <tr>
            <td>JS関数</td>
            <td>入力</td>
            <td>テスト実行</td>
            <td>出力結果</td>
        </tr>
        </thead>
        <tbody>
        <tr>
            <td><label for="input_calculateHasuByDigit">calculateHasuByDigit</label></td>
            <td>
                <input type="text" id="value_calculateHasuByDigit" title="value" class="numeric-13" maxlength="13"
                       value="12345.6789">
                <input type="text" id="digit_calculateHasuByDigit" title="digit" class="numeric-2" maxlength="2"
                       value="3">
                <?= $this->AspitFood->select('method_calculateHasuByDigit', ['0' => '切捨て', '1' => '四捨五入', '2' => '切上げ'], ['id' => 'method_calculateHasuByDigit', 'val' => '1']) ?>
            </td>
            <td><input type="button" id="exec_calculateHasuByDigit" value="exec_calculateHasuByDigit"></td>
            <td><label><textarea id="output_calculateHasuByDigit" cols="30" rows="3"></textarea></label></td>
        </tr>
        <tr>
            <td><label for="input_numberFormat">numberFormat</label></td>
            <td>
                <input type="text" id="value_numberFormat" title="value" class="numeric-13" maxlength="13"
                       value="123456.78">
                <input type="text" id="digit_numberFormat" title="digit" class="numeric-1" maxlength="1" value="3">
            </td>
            <td><input type="button" id="exec_numberFormat" value="exec_numberFormat"></td>
            <td><label><textarea id="output_numberFormat" cols="30" rows="3"></textarea></label></td>
        </tr>
        <tr>
            <td><label for="input_numberFormatTrimZero">numberFormatTrimZero</label></td>
            <td>
                <input type="text" id="value_numberFormatTrimZero" title="value" class="numeric-13" maxlength="13"
                       value="123456.78">
                <input type="text" id="digit_numberFormatTrimZero" title="digit" class="numeric-1" maxlength="1"
                       value="3">
            </td>
            <td><input type="button" id="exec_numberFormatTrimZero" value="exec_numberFormatTrimZero"></td>
            <td><label><textarea id="output_numberFormatTrimZero" cols="30" rows="3"></textarea></label></td>
        </tr>
        </tbody>
    </table>
</div>
