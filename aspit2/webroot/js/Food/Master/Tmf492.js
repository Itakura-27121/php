/*以下、グローバル変数定義 */
/*global toTmf490Form: false */
/*global toTmf491Form: false */
/*global toTmf492Form: false */
/*global openTmf210Form: false */
/*global updateForm: false */
/*global updateFormPerTenpo: false */
/*global isChoai: false */
/*global URL_UPDATE: false */
/*global VIEW_MODE: false */
/*global VIEW_MODE_PER_TENPO: false */


/**
 * 「DL出力項目設定画面」画面用JavaScriptファイル
 *
 * @version Rev 18.9.6   No.18_041  食材マスタ関連機能改修 新規作成 by 村井
 * @version Rev 18.9.6   No.18_041  食材マスタ関連機能改修 修正 by 吉村
 * @version Rev 23.5.25  V2A9-488トーホー様買掛システム（1次フェーズ）（s-1190） by 中間
 * @version  Rev 23.12.25  V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 中間
 */

//編集フラグ
let isModified_updateForm;
// ポップアップウィンドウ
let windowTmf210;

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
    if (!$("#defaultSetTable").length) {
        return false;
    }
    if (isChoai) {
        //帳合先専用ﾓｼﾞｭｰﾙの場合、店舗毎単価ダウンロード出力項目設定を表示
        $("#defaultSetTable").hide();
        $("#settingTable").hide();
        $("#defaultSetTablePerTenpo").show();
        $("#settingTablePerTenpo").show();
    }

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .criteria-tab-item-off", function () {
        $(".text-button, .image-button, .criteria-tab-item").prop("disabled", true);
        switch (this.id) {
            case "commandBackToIndex":
                //検索画面に戻る
                if (afConfirmForPageClosing()) {
                    if (isChoai) {
                        toTmf490Form.querySelector("input[name='isChoai']").value = "1";
                        toTmf490Form.action = "/aspit2/food/master/tmf490?isChoai=1";
                    }
                    toTmf490Form.submit();
                }
                break;
            case "commandInsertNewData":
                //新規登録
                openWindowTmf210();
                break;
            case "commandConfigureDisplayItem":
                //表示項目設定
                if (afConfirmForPageClosing()) {
                    toTmf491Form.submit();
                }
                break;
            case "commandConfigureDownloadOutputItem":
                //ダウンロード出力項目設定
                if (afConfirmForPageClosing()) {
                    if (isChoai) {
                        toTmf492Form.querySelector("input[name='isChoai']").value = "1";
                        toTmf492Form.action = "/aspit2/food/master/tmf492?isChoai=1";
                    }
                    toTmf492Form.submit();
                }
                break;
            case "commandUpdate":
                //更新
                asOnClick_update();
                break;
            case "startSetting":
                //表示項目設定開始
                asStartSetting();
                break;
            case "resetSetting":
                //標準表示項目に戻す
                asResetSetting();
                break;
            case "addAll":
            case "addAll_bottom":
                //全て追加
                asCheckAddMode(null, "addAll");
                break;
            case "removeAll":
            case "removeAll_bottom":
                //全て解除
                asRemoveAll();
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .criteria-tab-item").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * 明細部イベント割り当て
     */

    //編集フラグの有効可
    $(document).on("change", "#updateForm input, #updateForm select", function () {
        isModified_updateForm = true;
    });

    /*--------------------
     * 追加解除ボタン操作
    */
    $(document).on("click", ".add-button", function () {
        asCheckAddMode($(this), "add");
    });
    $(document).on("click", ".remove-button", function () {
        asCheckAddMode($(this), "remove");
    });

    //Tmf492の画面を閉じるときにTmf210の画面も閉じる
    $(window).on("unload", function () {
        if (windowTmf210) {
            windowTmf210.close();
        }
    });

    //ファイル区分変更イベント
    $(document).on("change", "input[name='fileKbn']", function () {
        let fileKbn;
        if (isChoai) {
            fileKbn = $("input[name='fileKbn']").val();
        } else {
            fileKbn = $("input[name='fileKbn']:checked").val();
        }
        if (fileKbn === "1") {
            $("#defaultSetTablePerTenpo").hide();
            $("#settingTablePerTenpo").hide();
            $("#defaultSetTable").show();
            $("#settingTable").show();
        } else if (fileKbn === "2") {
            $("#defaultSetTable").hide();
            $("#settingTable").hide();
            $("#defaultSetTablePerTenpo").show();
            $("#settingTablePerTenpo").show();
        }
        //全て解除ボタン表示
        asChangeRemoveAllButton("show");
        //表示項目設定開始
        asInitialize();
    });

    return true;
}

/**
 * 表示初期処理。
 *
 * 処理の最後に「aspit.closeLoadingWait()」を呼び出す必要がある。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 * ※この画面ではリセット時の処理なし
 */
function asInitialize() { // jshint ignore:line
    //設定画面の表示可否変更
    let fileKbn;
    if (isChoai) {
        fileKbn = $("input[name='fileKbn']").val();
    } else {
        fileKbn = $("input[name='fileKbn']:checked").val();
    }
    if (fileKbn !== "2") {
        asInitializeSetting(VIEW_MODE);
    } else {
        asInitializeSetting(VIEW_MODE_PER_TENPO);
    }
    $("#settingArea").removeClass("display-none");

    //コマンドボタンの表示制御
    $("#commandInsertNewData, #commandConfigureDisplayItem, #commandConfigureDownloadOutputItem, #commandUpdate").removeClass("display-none");
    //処理待ち画像非表示化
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
    if (isModified_updateForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT_EXIT, "DL出力項目設定"))) {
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

//region index用の関数

/**
 * 項目設定画面を隠す（初期化）
 *
 * @param mode edit:設定画面を表示する / それ以外：設定画面を隠す
 */
function asInitializeSetting(mode) {
    if (mode === "edit") {
        $(".edit-view").show();
        $(".show-view").hide();
        $("#isEdited").val(1);
        $("#isEditedPerTenpo").val(1);
    } else {
        $(".edit-view").hide();
        $(".show-view").show();
    }
}

/**
 * 標準表示項目に戻す
 */
function asResetSetting() {
    if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_CONFIGULATION))) {
        return;
    }
    let fileKbn;
    if (isChoai) {
        fileKbn = $("input[name='fileKbn']").val();
    } else {
        fileKbn = $("input[name='fileKbn']:checked").val();
    }

    if (fileKbn !== "2") {
        const $defaultSetTable = $("#defaultSetTable");
        const $settingTable = $("#settingTable");
        // 表示されていた表は削除する
        $defaultSetTable.find("tbody").remove();
        $settingTable.find("tbody").remove();
        // バックアップ用に画面に隠しておいた表をコピー
        $defaultSetTable.append($("#defaultSetTableBackup").find("tbody").clone());
        $settingTable.append($("#settingTableBackup").find("tbody").clone());

        // ヘッダ出力区分をデフォルトで上書き
        $("input[name=useHeader]").val([0]);


        //編集ありフラグを解除
        $("#isEdited").val(0);

        //「全て解除」ボタンが隠されていれば表示されるようにしておく
        asChangeRemoveAllButton("show");
        // 確認・編集標示を初期化
        asInitializeSetting();

        isModified_updateForm = true;
    } else {
        const $defaultSetTable_PerTenpo = $("#defaultSetTablePerTenpo");
        const $settingTable_PerTenpo = $("#settingTablePerTenpo");
        // 表示されていた表は削除する
        $defaultSetTable_PerTenpo.find("tbody").remove();
        $settingTable_PerTenpo.find("tbody").remove();
        // バックアップ用に画面に隠しておいた表をコピー
        $defaultSetTable_PerTenpo.append($("#defaultSetTablePerTenpoBackup").find("tbody").clone());
        $settingTable_PerTenpo.append($("#settingTablePerTenpoBackup").find("tbody").clone());

        // ヘッダ出力区分をデフォルトで上書き
        $("input[name=useHeader]").val([0]);


        //編集ありフラグを解除
        $("#isEditedPerTenpo").val(0);

        //「全て解除」ボタンが隠されていれば表示されるようにしておく
        asChangeRemoveAllButton("show");
        // 確認・編集標示を初期化
        asInitializeSetting();

        isModified_updateForm = true;

    }
}

/**
 * 表示項目設定開始
 */
function asStartSetting() {
    asInitializeSetting("edit");

    let fileKbn;
    if (isChoai) {
        fileKbn = $("input[name='fileKbn']").val();
    } else {
        fileKbn = $("input[name='fileKbn']:checked").val();
    }
    if (fileKbn !== "2") {
        const $settingTable = $("#settingTable");
        const newKey = $settingTable.find("tr.edit-view:last input.rowNum").val();
        $("#maxKey").val(newKey);
    } else {
        const $settingTablePerTenpo = $("#settingTablePerTenpo");
        const newKeyPerTenpo = $settingTablePerTenpo.find("tr.edit-view:last input.rowNum").val();
        $("#maxKeyPerTenpo").val(newKeyPerTenpo);
    }
    isModified_updateForm = true;
}

/**
 * 「追加」ボタンの制御
 *
 * @param $Obv 行オブジェクト
 * @param mode show:追加ボタンを表示する / それ以外:追加ボタンを隠す
 */
function asChangeAddButton($Obv, mode) {
    if (mode === "show") {
        $Obv.find("div.add-button").show().next("label").hide();
    } else {
        $Obv.find("div.add-button").hide().next("label").show();
    }
}

/**
 * 「全て削除」ボタンの制御
 *
 * @param mode show:全て削除ボタンを表示する / それ以外:全て削除ボタンを隠す
 */
function asChangeRemoveAllButton(mode) {
    if (mode === "show") {
        $("#removeAll").show();
        $("#removeAll_bottom").show();
    } else {
        $("#removeAll").hide();
        $("#removeAll_bottom").hide();
    }
}

/**
 * メッセージ表示ブロックに指定メッセージを表示する。
 *
 * @param vMessage 指定メッセージ
 */
function asShowMainMessage(vMessage) {
    $("#messageText").html(aspit.lfToBr(vMessage));
    $("#messageContainer").removeClass("display-none");
}

/**
 * メッセージ表示ブロックを非表示にする。
 */
function asHideMainMessage() {
    $("#messageText").empty();
    $("#messageContainer").addClass("display-none");
}

/**
 * 新規登録ボタン押下時、仕入先食材マスタをポップアップ起動する処理。
 */
function openWindowTmf210() {
    if (windowTmf210 != null && !windowTmf210.closed) {
        windowTmf210.close();
    }
    windowTmf210 = aspit.openWindow(URL_BLANK, "windowTmf210", 1250, 550);
    openTmf210Form.submit();
}

//endregion

//region 表の項目操作用の関数
/**
 * 追加ボタン等が押された際に、設定モードになっているかを確認する
 *
 * @param $Obj ボタンオブジェクト
 * @param mode addAll:「全て追加」ボタン押下時 / add:「追加」ボタン押下時 / それ以外:「解除」ボタン押下時
 */
function asCheckAddMode($Obj, mode) {
    // チェック
    if (!$("#resetSetting").is(":visible")) {
        alert(getAspitMessage(CODE_FOOD_REQUIRED_BUTTON_FOR_EDIT, "「出力項目設定を行う」"));
        return;
    }

    if (mode === "addAll") {
        asAddAll();
        return;
    }
    const num = pickupNumber($Obj.parents("tr"));
    if (mode === "add") {
        asAddItem(num);
    } else {
        asRemoveItem(num);
    }
}

/**
 * 項目の追加
 *
 * @param num 行番号
 */
function asAddItem(num) {
    let fileKbn;
    if (isChoai) {
        fileKbn = $("input[name='fileKbn']").val();
    } else {
        fileKbn = $("input[name='fileKbn']:checked").val();
    }
    if (fileKbn !== "2") {
        const $choiceRow = $("#defaultSetTable").find(".default-row-" + num);
        const colId = $choiceRow.find("input.colId").val();
        const columnName = $choiceRow.find("input.column-name").val();
        const formatDefault = $choiceRow.find("input.format-default").val();

        //左表：「追加」ボタンを「済」に
        asChangeAddButton($choiceRow, "hide");

        //最下行から情報を取得
        const $settingTable = $("#settingTable");
        const $trLast = $settingTable.find("tr").filter(":last");
        const rightRow = pickupNumber($trLast);
        let nextSeq = $trLast.find("input.seq").val() - 0 + 10;
        if (nextSeq > 9999) {
            nextSeq = 9999;
        }

        //追加行用のHTMLを、コピーして作成
        const $trEdit = $("#copyBaseTable").find("tr").filter(":last").clone();

        //連番を加算する
        const newKey = rightRow + 1;
        //・項目順->入力されている行番号を取得し、+10する
        const $inputSeq = $trEdit.find("input.seq");
        $inputSeq.attr("name", "seq_" + newKey).attr("id", "seq_" + newKey);
        $inputSeq.val(nextSeq);
        //・項目ID->項目IDを書き換える
        const $inputColId = $trEdit.find("input.colId");
        $inputColId.attr("name", "id_" + newKey).attr("id", "id_" + newKey);
        $inputColId.val(colId);
        //・連番->加算した番号に修正
        $trEdit.find("input.rowNum").val(newKey);
        //・表示項目名->書き換える
        const $tdColumnName = $trEdit.find("td").eq(1);
        $tdColumnName.text(columnName);
        //・出力フォーマット->デフォルト値を選択
        const $selectFormat = $trEdit.find("select.format");
        $selectFormat.attr("name", "format_" + newKey).attr("id", "format_" + newKey).val(formatDefault);
        //・解除ボタン
        $trEdit.find("div.remove-button").addClass("button-" + newKey);
        //・行<tr>
        $trEdit.addClass("edit-row-" + newKey);

        //右表：項目を追加
        $settingTable.append($trEdit);

        $("#maxKey").val(newKey);

    } else {
        const $choiceRowPerTenpo = $("#defaultSetTablePerTenpo").find(".default-row-" + num);
        const colIdPerTenpo = $choiceRowPerTenpo.find("input.colId").val();
        const columnNamePerTenpo = $choiceRowPerTenpo.find("input.column-name").val();
        const formatDefaultPerTenpo = $choiceRowPerTenpo.find("input.format-default").val();

        //左表：「追加」ボタンを「済」に
        asChangeAddButton($choiceRowPerTenpo, "hide");

        //最下行から情報を取得
        const $settingTablePerTenpo = $("#settingTablePerTenpo");
        const $trLastPerTenpo = $settingTablePerTenpo.find("tr").filter(":last");
        const rightRowPerTenpo = pickupNumber($trLastPerTenpo);
        let nextSeqPerTenpo = $trLastPerTenpo.find("input.seq").val() - 0 + 10;
        if (nextSeqPerTenpo > 9999) {
            nextSeqPerTenpo = 9999;
        }

        //追加行用のHTMLを、コピーして作成
        const $trEditPerTenpo = $("#copyBaseTable").find("tr").filter(":last").clone();

        //連番を加算する
        const newKeyPerTenpo = rightRowPerTenpo + 1;
        //・項目順->入力されている行番号を取得し、+10する
        const $inputSeqPerTenpo = $trEditPerTenpo.find("input.seq");
        $inputSeqPerTenpo.attr("name", "seq_" + newKeyPerTenpo).attr("id", "seq_" + newKeyPerTenpo);
        $inputSeqPerTenpo.val(nextSeqPerTenpo);
        //・項目ID->項目IDを書き換える
        const $inputColIdPerTenpo = $trEditPerTenpo.find("input.colId");
        $inputColIdPerTenpo.attr("name", "id_" + newKeyPerTenpo).attr("id", "id_" + newKeyPerTenpo);
        $inputColIdPerTenpo.val(colIdPerTenpo);
        //・連番->加算した番号に修正
        $trEditPerTenpo.find("input.rowNum").val(newKeyPerTenpo);
        //・表示項目名->書き換える
        const $tdColumnNamePerTenpo = $trEditPerTenpo.find("td").eq(1);
        $tdColumnNamePerTenpo.text(columnNamePerTenpo);
        //・出力フォーマット->デフォルト値を選択
        const $selectFormatPerTenpo = $trEditPerTenpo.find("select.format");
        $selectFormatPerTenpo.attr("name", "format_" + newKeyPerTenpo).attr("id", "format_" + newKeyPerTenpo).val(formatDefaultPerTenpo);
        //・解除ボタン
        $trEditPerTenpo.find("div.remove-button").addClass("button-" + newKeyPerTenpo);
        //・行<tr>
        $trEditPerTenpo.addClass("edit-row-" + newKeyPerTenpo);

        //右表：項目を追加
        $settingTablePerTenpo.append($trEditPerTenpo);

        $("#maxKeyPerTenpo").val(newKeyPerTenpo);

    }

    isModified_updateForm = true;

    asChangeRemoveAllButton("show");
}

/**
 * 全て追加
 */
function asAddAll() {
    let fileKbn;
    if (isChoai) {
        fileKbn = $("input[name='fileKbn']").val();
    } else {
        fileKbn = $("input[name='fileKbn']:checked").val();
    }
    if (fileKbn !== "2") {
        $("#defaultSetTable").find("tr").each(function () {
            const $row = $(this);
            if (!$row.prop("className").match(/default-row-/)) {
                // 項目行でない行は飛ばす
                return true;
            }
            if (!$row.find(".add-button").is(":visible")) {
                // すでに追加済の行は飛ばす
                return true;
            }
            //右表：項目を追加
            const num = pickupNumber($row);
            asAddItem(num);
        });
    } else {
        $("#defaultSetTablePerTenpo").find("tr").each(function () {
            const $row = $(this);
            if (!$row.prop("className").match(/default-row-/)) {
                // 項目行でない行は飛ばす
                return true;
            }
            if (!$row.find(".add-button").is(":visible")) {
                // すでに追加済の行は飛ばす
                return true;
            }
            //右表：項目を追加
            const num = pickupNumber($row);
            asAddItem(num);
        });
    }

    asChangeRemoveAllButton("show");
}

/**
 * 項目の解除
 *
 * @param num 行番号
 */
function asRemoveItem(num) {
    let fileKbn;
    if (isChoai) {
        fileKbn = $("input[name='fileKbn']").val();
    } else {
        fileKbn = $("input[name='fileKbn']:checked").val();
    }
    if (fileKbn !== "2") {
        const $settingTable = $("#settingTable");
        const $removeTr = $settingTable.find(".edit-row-" + num);

        //左表：「済」→「追加」に戻す
        const colId = $removeTr.find("input.colId").val();
        const $leftRow = $("#defaultSetTable").find("input.colId[value=" + colId + "]").parent().parent();
        asChangeAddButton($leftRow, "show");

        //右表から削除
        $settingTable.find(".edit-row-" + num + ", .show-row-" + num).remove();
    } else {
        const $settingTablePerTenpo = $("#settingTablePerTenpo");
        const $removeTrPerTenpo = $settingTablePerTenpo.find(".edit-row-" + num);

        //左表：「済」→「追加」に戻す
        const colIdPerTenpo = $removeTrPerTenpo.find("input.colId").val();
        const $leftRowPerTenpo = $("#defaultSetTablePerTenpo").find("input.colId[value=" + colIdPerTenpo + "]").parent().parent();
        asChangeAddButton($leftRowPerTenpo, "show");

        //右表から削除
        $settingTablePerTenpo.find(".edit-row-" + num + ", .show-row-" + num).remove();
    }

    isModified_updateForm = true;
}

/**
 * 全て解除（※必須項目は除く）
 */
function asRemoveAll() {
    if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_CONFIGULATION))) {
        return;
    }
    let fileKbn;
    if (isChoai) {
        fileKbn = $("input[name='fileKbn']").val();
    } else {
        fileKbn = $("input[name='fileKbn']:checked").val();
    }
    if (fileKbn !== "2") {
        //左表：「済」→「追加」に戻す
        $("#defaultSetTable").find("tr").each(function () {
            const $row = $(this);
            if (!$row.prop("className").match(/default-row-/)) {
                // 項目行でない行は飛ばす
                return true;
            }
            if ($row.find(".cell-required").text() !== "") {
                // 必須項目は飛ばす
                return true;
            }
            if ($row.find(".add-button").is(":visible")) {
                // すでに追加ボタンが表示されている行は飛ばす
                return true;
            }
            asChangeAddButton($row, "show");
        });

        //右表：全て削除（※必須項目は除く）
        $("#settingTable").find(".show-view, .edit-view").filter(":has(.remove-button:visible)").remove();

    } else {
        //左表：「済」→「追加」に戻す
        $("#defaultSetTablePerTenpo").find("tr").each(function () {
            const $row = $(this);
            if (!$row.prop("className").match(/default-row-/)) {
                // 項目行でない行は飛ばす
                return true;
            }
            if ($row.find(".cell-required").text() !== "") {
                // 必須項目は飛ばす
                return true;
            }
            if ($row.find(".add-button").is(":visible")) {
                // すでに追加ボタンが表示されている行は飛ばす
                return true;
            }
            asChangeAddButton($row, "show");
        });

        //右表：全て削除（※必須項目は除く）
        $("#settingTablePerTenpo").find(".show-view, .edit-view").filter(":has(.remove-button:visible)").remove();

    }

    isModified_updateForm = true;

    asChangeRemoveAllButton("hide");
}

/**
 * 指定行から数値を取り出して返す
 *
 * @param $Obj
 * @return int
 */
function pickupNumber($Obj) {
    return parseInt($Obj.find("input.rowNum").val(), 10);
}

//endregion

//region update用の関数

/**
 * updateボタン押下時処理。
 */
function asOnClick_update() {
    asHideMainMessage();
    //一番上にスクロールさせる
    aspit.scrollTop();

    if (!afValidate_update()) {
        return;
    }
    if (!confirm(getAspitMessage(CODE_CONFIRM_UPDATE))) {
        return;
    }
    isModified_updateForm = false;

    //更新実行
    let fileKbn;
    if (isChoai) {
        fileKbn = $("input[name='fileKbn']").val();
    } else {
        fileKbn = $("input[name='fileKbn']:checked").val();
    }
    if (fileKbn !== "2") {
        as_update(aspit.getFormData(updateForm, null, null));
    } else {
        as_update(aspit.getFormData(updateFormPerTenpo, null, null));
    }
}

/**
 * 入力内容を検証する
 *
 * @return boolean
 */
function afValidate_update() {
    let $settingTable;
    let fileKbn;
    if (isChoai) {
        fileKbn = $("input[name='fileKbn']").val();
    } else {
        fileKbn = $("input[name='fileKbn']:checked").val();
    }
    if (fileKbn !== "2") {
        $settingTable = $("#settingTable");
    } else {
        $settingTable = $("#settingTablePerTenpo");
    }
    //未選択チェック
    const $seqList = $settingTable.find("input.seq");
    if ($seqList.length < 1) {
        alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "表示項目は1項目以上", 1));
        return false;
    }

    //項目順：必須チェック・数値チェック(4桁・0以上）
    for (let xIdx = 0; xIdx < $seqList.length; xIdx++) {
        const $seq = $seqList.eq(xIdx);
        if (!aspit.validateNotEmpty($seq, "項目順")) {
            return false;
        }
        if (!aspit.validateNumeric($seq, "項目順", 4, 0, 1)) {
            return false;
        }
    }
    return true;
}

/**
 * 更新実行処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_update(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //コマンドボタンを非表示
    $("#commandUpdate").addClass("display-none");
    //メッセージを非表示
    asHideMainMessage();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_update"
        , url: URL_UPDATE
        , data: vData
        , success: function (json) { // 正常系処理
            /**
             * @typedef {Object} json
             * @property {string} resultMessage
             */
            asShowMainMessage(json.resultMessage);
        }
        , error: function () { // Ajaxエラー時処理
            //Ajaxエラー
            asShowMainMessage(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
            $("#criteriaArea").hide();
        }
    });
}

//endregion
