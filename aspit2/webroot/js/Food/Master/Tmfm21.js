/*以下、グローバル変数定義 */
/*global dataForm: false */
/*global URL_UPDATE_RECORDS: false */


/**
 * 「原価分析グループ登録」画面用JavaScriptファイル
 *
 * @version Rev 19.7.5   No.19_010 営業日報売上と、メニューグループの差異解消(s-891) 新規作成 by 廣瀬
 */

/**
 * データフォームの要素定義
 *
 * @typedef {Object} dataForm
 * @property {Object} menuGroupCodeFrom
 * @property {Object} menuGroupCodeTo
 * @property {Object} menuGroupCodeMethod
 * @property {Object} menuGroupName
 * @property {Object} menuGroupCodeRelationMethod
 * @property {Object} daibunruiCodeTo
 * @property {Object} daibunruiCodeFrom
 * @property {Object} daibunruiCodeMethod
 * @property {Object} daibunruiName
 * @property {Object} daibunruiCodeRelationMethod
 */

//DateObj
//編集フラグ
var isModified_dataForm;

//region 共通定義の上書き関数

/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 */
function afOnloadOnce() { // jshint ignore:line
    if (!$("#criteriaTable").length) {
        return false;
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "commandInsertRecords":
                //登録（コマンドリスト）
                asOnClick_insertRecords();
                break;

            case "commandUpdateRecords":
                //更新（コマンドリスト）
                asOnClick_updateRecords();
                break;

            case "commandDeleteRecords":
                //削除（コマンドリスト）
                asOnClick_deleteRecords();
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * データフォームイベント割り当て
     */
    //データフォーム：編集フラグの有効可
    $(document).on("change", "#groupName, #dataForm input[name='menuGroupSetting'], #dataForm input[name='daibunruiSetting']", function () {
        isModified_dataForm = true;
    });

    //コード指定方法変更時処理（メニューグループ）
    $(document).on("change", "#dataForm input[name=menuGroupCodeMethod]", asChangeMenuGroupCodeMethod);
    //コード指定方法変更時処理（大分類）
    $(document).on("change", "#dataForm input[name=daibunruiCodeMethod]", asChangeDaibunruiCodeMethod);
    //クリアボタン押下時処理（メニューグループ）
    $("#actionClear_menuGroup").on("click", function () {
        if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
            $("#search_menuGroup_content").find(":text").val("");
            $("input[name=menuGroupCodeMethod]").val([aspit.loadCookie("menuGroupCodeMethod", 4)]);
            $("input[name=menuGroupCodeRelationMethod][value='9']").prop("checked", "checked");
            asChangeMenuGroupCodeMethod();
        }
    });
    //クリアボタン押下時処理（大分類）
    $("#actionClear_daibunrui").on("click", function () {
        if (confirm(getAspitMessage(CODE_CONFIRM_RESET))) {
            $("#search_daibunrui_content").find(":text").val("");
            $("input[name=daibunruiCodeMethod]").val([aspit.loadCookie("daibunruiCodeMethod", 4)]);
            $("input[name=daibunruiCodeRelationMethod][value='9']").prop("checked", "checked");
            asChangeDaibunruiCodeMethod();
        }
    });
    //検索ボタン押下時処理（メニューグループ）
    $("#actionSearch_menuGroup").on("click", function () {

        //メニューグループCDを半角に変換
        aspit.modifyZenkakuToHankaku($(dataForm.menuGroupCodeFrom));
        aspit.modifyZenkakuToHankaku($(dataForm.menuGroupCodeTo));

        if (afValidate_menuGroup()) {
            var $tr = $("#detailTable_menuGroup > tbody > tr");

            $tr.addClass("display-none");
            $tr.removeClass("display-odd");
            $tr.removeClass("display-even");

            var $displayList = $tr.filter(afMenuGroupFilter);

            $displayList.removeClass("display-none");

            for (var index = 0; index < $displayList.length; index++) {
                if (index % 2) {
                    $displayList[index].className = "display-even";
                } else {
                    $displayList[index].className = "display-odd";
                }
            }

            $(".display-odd > td").css({
                "background-color": "white"
            });
            $(".display-even > td").css({
                "background-color": "#f5f9fc"
            });
        }
    });
    //検索ボタン押下時処理（大分類）
    $("#actionSearch_daibunrui").on("click", function () {

        //大分類CDを半角に変換
        aspit.modifyZenkakuToHankaku($(dataForm.daibunruiCodeFrom));
        aspit.modifyZenkakuToHankaku($(dataForm.daibunruiCodeTo));

        if (afValidate_daibunrui()) {
            var $tr = $("#detailTable_daibunrui > tbody > tr");

            $tr.addClass("display-none");
            $tr.removeClass("display-odd");
            $tr.removeClass("display-even");

            var $displayList = $tr.filter(afDaibunruiFilter);

            $displayList.removeClass("display-none");

            for (var index = 0; index < $displayList.length; index++) {
                if (index % 2) {
                    $displayList[index].className = "display-even";
                } else {
                    $displayList[index].className = "display-odd";
                }
            }

            $(".display-odd > td").css({
                "background-color": "white"
            });
            $(".display-even > td").css({
                "background-color": "#f5f9fc"
            });
        }
    });
    //検索ヘッダ部押下処理（メニューグループ）
    $("#search_menuGroup_header").on("click", function () {
        asToggleMenuGroupBlock();
    });
    //検索ヘッダ部押下処理（大分類）
    $("#search_daibunrui_header").on("click", function () {
        asToggleDaibunruiBlock();
    });

    return true;
}

/**
 * 表示初期処理。
 *
 * 処理の最後に「aspit.closeLoadingWait()」を呼び出す必要がある。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @param vResetFlg リセット時のみtrue
 */
function asInitialize(vResetFlg) { // jshint ignore:line
    if (vResetFlg) {
        //処理待ち画像表示
        aspit.openLoadingWait();
        //フォームコンポーネントの初期化
        dataForm.reset();
    }

    //Cookie値の適用
    $("input[name=menuGroupCodeMethod]").val([aspit.loadCookie("menuGroupCodeMethod", 4)]);
    $("input[name=daibunruiCodeMethod]").val([aspit.loadCookie("daibunruiCodeMethod", 4)]);

    //コード(To)の活性状態制御
    asChangeMenuGroupCodeMethod();
    asChangeDaibunruiCodeMethod();

    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandInsertRecords, #commandDeleteRecords, #commandUpdateRecords").removeClass("display-none");
    }

    //条件入力ブロック表示
    asToggleMenuGroupBlock(true);
    asToggleDaibunruiBlock(true);

    aspit.closeLoadingWait();

}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 */
function afConfirmForPageClosing() { // jshint ignore:line
    if (isModified_dataForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "原価分析グループ登録"))) {
            return false;
        }
    }
    return true;
}

/**
 * レイヤを非表示にする前に呼び出される処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @param vLayerLevel レイヤ階層値。１～３。
 * @returns {boolean} レイヤを非表示にする場合true、false時は中断
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line
    return true;
}

//endregion

//----- 以下、画面固有関数

//region index用の関数（ポップアップ画面）

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageThinContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageThinContainer").addClass("display-none");
}

/**
 * メニューグループ検索条件入力ブロックの表示切替処理。
 *
 * @param {*}      [vFlg]  true:表示する、false:非表示にする、それ以外(省略含む):切替
 */
function asToggleMenuGroupBlock(vFlg) {
    var $target = $("#search_menuGroup_content");
    var xSwitch;
    if (typeof vFlg === "boolean") {
        xSwitch = vFlg;
    } else {
        xSwitch = ($target.css("display") !== "block");
    }
    //検索部の表示を切り替え
    $target.toggle(xSwitch);
    //ボタン部分を切り替え
    if (xSwitch) {
        $("#menuGroup_search_on").show();
        $("#menuGroup_search_off").hide();
    } else if (!xSwitch) {
        $("#menuGroup_search_on").hide();
        $("#menuGroup_search_off").show();
    }
}

/**
 * 大分類検索条件入力ブロックの表示切替処理。
 *
 * @param {*}      [vFlg]  true:表示する、false:非表示にする、それ以外(省略含む):切替
 */
function asToggleDaibunruiBlock(vFlg) {
    var $target = $("#search_daibunrui_content");
    var xSwitch;
    if (typeof vFlg === "boolean") {
        xSwitch = vFlg;
    } else {
        xSwitch = ($target.css("display") !== "block");
    }
    //検索部の表示を切り替え
    $target.toggle(xSwitch);
    //ボタン部分を切り替え
    if (xSwitch) {
        $("#daibunrui_search_on").show();
        $("#daibunrui_search_off").hide();
    } else if (!xSwitch) {
        $("#daibunrui_search_on").hide();
        $("#daibunrui_search_off").show();
    }
}

//endregion

//region 条件入力フォームの処理

/**
 * メニューグループコード・指定方法の変更時処理。
 */
function asChangeMenuGroupCodeMethod() {
    var $codeRangeArea = $("#CodeRangeArea_menuGroup");
    switch ($(dataForm.menuGroupCodeMethod).filter(":checked").val()) {
        case "1":
            //値指定
            $(dataForm.menuGroupCodeFrom).prop("disabled", false);
            $(dataForm.menuGroupCodeTo).prop("disabled", true);
            $codeRangeArea.show();
            break;
        case "4":
            //範囲指定
            $(dataForm.menuGroupCodeFrom).prop("disabled", false);
            $(dataForm.menuGroupCodeTo).prop("disabled", false);
            $codeRangeArea.show();
            break;
    }
}

/**
 * 大分類コード・指定方法の変更時処理。
 */
function asChangeDaibunruiCodeMethod() {
    var $codeRangeArea = $("#CodeRangeArea_daibunrui");
    switch ($(dataForm.daibunruiCodeMethod).filter(":checked").val()) {
        case "1":
            //値指定
            $(dataForm.daibunruiCodeFrom).prop("disabled", false);
            $(dataForm.daibunruiCodeTo).prop("disabled", true);
            $codeRangeArea.show();
            break;
        case "4":
            //範囲指定
            $(dataForm.daibunruiCodeFrom).prop("disabled", false);
            $(dataForm.daibunruiCodeTo).prop("disabled", false);
            $codeRangeArea.show();
            break;
    }
}

//endregion

//region 検索処理で利用する関数

/**
 * 入力検索条件を検証する（メニューグループ）。
 *
 * @return {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_menuGroup() {
    var $codeFrom = $(dataForm.menuGroupCodeFrom);
    var $codeTo = $(dataForm.menuGroupCodeTo);
    //コードの数値チェック(最大4桁), 最小値チェック(0), 最大値チェック(9999), 大小比較チェック
    switch ($(dataForm.menuGroupCodeMethod).filter(":checked").val()) {
        case "1":
            //値指定
            if (!aspit.validateNumericCode1($codeFrom, "メニューグループコード", 4)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateNumericCode1($codeFrom, "メニューグループコード(開始)", 4)) {
                return false;
            }
            if (!aspit.validateNumericCode1($codeTo, "メニューグループコード(終了)", 4)) {
                return false;
            }
            if (!aspit.validateCompareNumeric($codeFrom, $codeTo, "メニューグループコード")) {
                return false;
            }
            break;
    }
    //名称の最大長チェック（最大全角15文字）
    if (!aspit.validateMaxLength($(dataForm.menuGroupName), "メニューグループ名称", 30)) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * 入力検索条件を検証する（大分類）。
 *
 * @return {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_daibunrui() {
    var $codeFrom = $(dataForm.daibunruiCodeFrom);
    var $codeTo = $(dataForm.daibunruiCodeTo);
    //コードの数値チェック(最大4桁), 最小値チェック(0), 最大値チェック(9999), 大小比較チェック
    switch ($(dataForm.daibunruiCodeMethod).filter(":checked").val()) {
        case "1":
            //値指定
            if (!aspit.validateNumericCode1($codeFrom, "大分類コード", 4)) {
                return false;
            }
            break;
        case "4":
            //範囲指定
            if (!aspit.validateNumericCode1($codeFrom, "大分類コード(開始)", 4)) {
                return false;
            }
            if (!aspit.validateNumericCode1($codeTo, "大分類コード(終了)", 4)) {
                return false;
            }
            if (!aspit.validateCompareNumeric($codeFrom, $codeTo, "大分類コード")) {
                return false;
            }
            break;
    }
    //名称の最大長チェック（最大全角15文字）
    if (!aspit.validateMaxLength($(dataForm.daibunruiName), "大分類名称", 30)) {
        return false;
    }
    //チェックOK
    return true;
}

/**
 * メニューグループ行フィルタ関数。
 *
 * @param {object} $trObj メニューグループ明細１行のjQueryオブジェクト
 * @return {boolean} 検索条件を満たす場合にtrue、そうでない場合false
 */
function afMenuGroupFilter($trObj) {
    //メニューグループコード
    var codeFrom = Number($(dataForm.menuGroupCodeFrom).val());
    var codeTo = Number($(dataForm.menuGroupCodeTo).val());
    switch ($(dataForm.menuGroupCodeMethod).filter(":checked").val()) {
        case "1":
            //値指定
            if (codeFrom) {
                if ($(this).data("code") !== codeFrom) {
                    return false;
                }
            }
            break;
        case "4":
            //範囲指定
            if (codeFrom) {
                if ($(this).data("code") < codeFrom) {
                    return false;
                }
            }
            if (codeTo) {
                if ($(this).data("code") > codeTo) {
                    return false;
                }
            }
            break;
    }

    //メニューグループ名称
    if ($(dataForm.menuGroupName).val()) {
        if (!$(this).data("name").match($(dataForm.menuGroupName).val())) {
            return false;
        }
    }

    //関連付け状況
    switch ($(dataForm.menuGroupCodeRelationMethod).filter(":checked").val()) {
        case "1":
            //設定済
            if (!$(this).data("setting")) {
                return false;
            }
            break;
        case"0":
            //未設定
            if ($(this).data("setting")) {
                return false;
            }
            break;
    }

    //入力フォームの条件を満たす
    return true;
}

/**
 * 大分類行フィルタ関数。
 *
 * @param {object} $trObj 大分類明細１行のjQueryオブジェクト
 * @return {boolean} 検索条件を満たす場合にtrue、そうでない場合false
 */
function afDaibunruiFilter($trObj) {
    //メニューグループコード
    var codeFrom = Number($(dataForm.daibunruiCodeFrom).val());
    var codeTo = Number($(dataForm.daibunruiCodeTo).val());
    switch ($(dataForm.daibunruiCodeMethod).filter(":checked").val()) {
        case "1":
            //値指定
            if (codeFrom) {
                if ($(this).data("code") !== codeFrom) {
                    return false;
                }
            }
            break;
        case "4":
            //範囲指定
            if (codeFrom) {
                if ($(this).data("code") < codeFrom) {
                    return false;
                }
            }
            if (codeTo) {
                if ($(this).data("code") > codeTo) {
                    return false;
                }
            }
            break;
    }

    //メニューグループ名称
    if ($(dataForm.daibunruiName).val()) {
        if (!$(this).data("name").match($(dataForm.daibunruiName).val())) {
            return false;
        }
    }

    //関連付け状況
    switch ($(dataForm.daibunruiCodeRelationMethod).filter(":checked").val()) {
        case "1":
            //設定済
            if (!$(this).data("setting")) {
                return false;
            }
            break;
        case"0":
            //未設定
            if ($(this).data("setting")) {
                return false;
            }
            break;
    }

    //入力フォームの条件を満たす
    return true;
}

//endregion

//region 登録・更新・削除ボタン押下時処理

/**
 * insertRecordsボタン押下時処理。
 */
function asOnClick_insertRecords() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_updateRecords()) {
        return;
    }

    var messageFlg = true;

    //関連付け設定のチェックの有無を検証する
    if (afValidate_noRelation()) {
        if (!confirm("メニューグループもしくは大分類に関連付け設定のチェックがありませんが、\n登録してよろしいですか？")) {
            return;
        }
        messageFlg = false;
    }

    //関連付け状況の重複を検証する
    if (afValidate_repeatRelation()) {
        if (!confirm("他の分析グループで使用しているデータがあります。\n上書きしてよろしいですか？")) {
            return;
        }
        messageFlg = false;
    }

    if (messageFlg) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_INSERT))) {
            return;
        }
    }

    //送信データ配列作成・Cookie値保存
    var xMergeData = afGetFormDataAndSaveCookie("insert");

    //更新処理
    as_updateRecords(aspit.getFormData(dataForm, xMergeData, null));

    //編集フラグ無効化
    isModified_dataForm = false;
}

/**
 * updateRecordsボタン押下時処理。
 */
function asOnClick_updateRecords() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    //入力検索条件を検証する
    if (!afValidate_updateRecords()) {
        return;
    }

    var messageFlg = true;

    //関連付け設定のチェックの有無を検証する
    if (afValidate_noRelation()) {
        if (!confirm("メニューグループもしくは大分類に関連付け設定のチェックがありませんが、\n更新してよろしいですか？")) {
            return;
        }
        messageFlg = false;
    }

    //関連付け状況の重複を検証する
    if (afValidate_repeatRelation()) {
        if (!confirm("他の分析グループで使用しているデータがあります。\n上書きしてよろしいですか？")) {
            return;
        }
        messageFlg = false;
    }

    if (messageFlg) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
            return;
        }
    }

    //送信データ配列作成・Cookie値保存
    var xMergeData = afGetFormDataAndSaveCookie("update");

    //更新処理
    as_updateRecords(aspit.getFormData(dataForm, xMergeData, null));

    //編集フラグ無効化
    isModified_dataForm = false;
}

/**
 * deleteRecordsボタン押下時処理。
 */
function asOnClick_deleteRecords() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!confirm(getAspitMessage(CODE_CONFIRM_DELETE))) {
        return;
    }

    //送信データ配列作成・Cookie値保存
    var xMergeData = afGetFormDataAndSaveCookie("delete");

    //更新処理
    as_updateRecords(aspit.getFormData(dataForm, xMergeData, null));

    //編集フラグ無効化
    isModified_dataForm = false;
}

/**
 * 入力条件を検証する。(更新処理前)
 *
 * @returns {boolean} true:チェックOK、false:チェックNG
 */
function afValidate_updateRecords() {
    //分析グループ名称必須チェック
    var $inputGroupName = $(dataForm.groupName);
    if (!aspit.validateNotEmpty($inputGroupName, "分析グループ名称")) {
        return false;
    }

    //分析グループ名称最大長チェック（最大20Byte）
    if (!aspit.validateMaxLength($inputGroupName, "分析グループ名称", 20)) {
        return false;
    }

    //チェックOK
    return true;
}

/**
 * 関連付け設定の有無を検証する
 *
 * @returns {boolean} true:メニューグループもしくは大分類に関連付け設定のチェックがない、false:メニューグループ・大分類の両方にチェックがある
 */
function afValidate_noRelation() {
    var $checkBox = $("[name='menuGroupSetting']");
    var noRelationFlg = true;
    var index;

    for (index = 0; index < $checkBox.length; index++) {
        if ($checkBox[index].checked) {
            noRelationFlg = false;
            break;
        }
    }
    if (noRelationFlg) {
        return true;
    }

    $checkBox = $("[name='daibunruiSetting']");
    noRelationFlg = true;

    for (index = 0; index < $checkBox.length; index++) {
        if ($checkBox[index].checked) {
            noRelationFlg = false;
            break;
        }
    }
    return noRelationFlg;
}

/**
 * 関連付け状況の重複を検証する
 *
 * @returns {boolean} true:重複あり、false:重複なし
 */
function afValidate_repeatRelation() {
    var $otherGroup = $(".menuGroup-other");
    var $checkBox = $("[name='menuGroupSetting']");

    for (var index = 0; index < $otherGroup.length; index++) {
        if ($checkBox[index].checked && $otherGroup[index].innerText !== "") {
            return true;
        }
    }

    $otherGroup = $(".daibunrui-other");
    $checkBox = $("[name='daibunruiSetting']");

    for (index = 0; index < $otherGroup.length; index++) {
        if ($checkBox[index].checked && $otherGroup[index].innerText !== "") {
            return true;
        }
    }

    return false;
}

/**
 * 送信データ配列の作成およびCookie値保存を行う
 *
 * @param {string} action 処理種別
 * @returns {object} 送信データ配列（name, valueを持ったオブジェクトの配列）
 */
function afGetFormDataAndSaveCookie(action) {
    //関連付け済みのメニューグループコードをカンマ区切りの文字列にまとめる
    var menuGroupSettingList = $("[name='menuGroupSetting']").filter(":checked").map(function () {
        return $(this).val();
    }).get().join(",");

    //関連付け済みの大分類コードをカンマ区切りの文字列にまとめる
    var daibunruiSettingList = $("[name='daibunruiSetting']").filter(":checked").map(function () {
        return $(this).val();
    }).get().join(",");

    //送信データ配列作成
    var xMergeData = [
        {"name": "menuGroupSettingList", "value": menuGroupSettingList}
        , {"name": "daibunruiSettingList", "value": daibunruiSettingList}
        , {"name": "action", "value": action}
    ];

    //Cookie値保存
    aspit.saveCookie("menuGroupCodeMethod", $(dataForm.menuGroupCodeMethod).filter(":checked").val());
    aspit.saveCookie("daibunruiCodeMethod", $(dataForm.daibunruiCodeMethod).filter(":checked").val());

    return xMergeData;
}

/**
 * データ更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_updateRecords(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandInsertRecords, #commandDeleteRecords, #commandUpdateRecords").addClass("display-none");
    //条件入力、明細部分を非表示
    $("#dataForm").addClass("display-none");
    //データエリアをクリア
    $("#dataArea").empty();
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_updateRecords"
        , url: URL_UPDATE_RECORDS
        , data: vData
        , success: function (json) {
            asShowMainMessage(json.resultMessage);
            //TMFM20の検索実行
            var tmfm20Window = window.opener;
            var showMeisaiFlag = tmfm20Window.$("#showMeisaiFlag").val();
            if (showMeisaiFlag) {
                tmfm20Window.$("#actionSearch").trigger("click");
            }
        }
        , error: function () {
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            aspit.closeLoadingWait();
        }
    });

//endregion

}
