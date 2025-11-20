/*以下、グローバル変数定義 */
/*global URL_SHOKUZAI_REGISTER_CONFIRM_LOAD_LAYER: false */
/*global URL_SHOKUZAI_REGISTER_CONFIRM_LOAD_MEISAI: false */
/*global kigyoShokuzaiExistsCheck_searchForm: false */
/*global kigyoShokuzaiExistsCheck_meisaiForm: false */
/*global FC_MODE: false */

/**
 * 登録状況確認レイヤ用JavaScript関数ファイル
 *
 * このファイルの修正時は webroot/js/Food/aspit_Revision.php を更新すること！！
 *
 * ※このJSファイルではaspitグローバルオブジェクトに直接以下の関数を追加する。
 * ・aspit.showKigyoShokuzaiExistsCheckLayer(vLayerLevel)
 *
 * @version 別ファイル参照
 */

/**
 * 登録状況確認レイヤの表示処理。
 *
 * aspit.showKigyoShokuzaiExistsCheckLayer(vLayerLevel)
 *
 * @param {number}  vLayerLevel           レイヤ階層値。１～３。
 * @param {boolean} vSettingCapital       頭文字設定の有無
 * @param {string}  vKigyoShokuzaiCodeId  企業食材CD入力テキストボックスのID
 * @param {string}  vKigyoShokuzaiNameId  企業食材名称入力テキストボックスのID
 * @param {string}  vDaibunruiCodeId      大分類セレクトボックスのID
 * @param {string}  vChubunruiCodeId      中分類セレクトボックスのID
 */
Aspit.prototype.showKigyoShokuzaiExistsCheckLayer = function (vLayerLevel, vSettingCapital, vKigyoShokuzaiCodeId, vKigyoShokuzaiNameId, vDaibunruiCodeId, vChubunruiCodeId) {
    //引継値でテキストボックスの各IDが渡されていなければ、反映は不要
    var $vKigyoShokuzaiCode = $(vKigyoShokuzaiCodeId);
    var $vKigyoShokuzaiName = $(vKigyoShokuzaiNameId);
    var $vDaibunruiCode = $(vDaibunruiCodeId);
    var $vChubunruiCode = $(vChubunruiCodeId);
    var xEnableObject = $vKigyoShokuzaiCode.length > 0 && $vKigyoShokuzaiName.length > 0 && $vDaibunruiCode.length > 0 && $vChubunruiCode.length > 0;
    //--------------------------------------------------------------------------------
    // ■ ローカル関数定義
    //--------------------------------------------------------------------------------
    /**
     * 検索前入力チェック処理
     */
    var xFunctionValidateInput = function () {
        var searchMethod = $(kigyoShokuzaiExistsCheck_searchForm).find("input[name=kigyoShokuzaiExistsCheck_searchMethod]:checked").val();
        const $layerKigyoSelect = $("#kigyoShokuzaiExistsCheck_searchForm").find("select[name=layerKigyo]");
        if ($layerKigyoSelect.is(":visible")) {
            if ($layerKigyoSelect.val() == null) {
                alert(getAspitMessage(CODE_VALIDATE_SELECTION_REQUIRED, "企業名"));
                $layerKigyoSelect.focus();
                return false;
            }
        }
        if (searchMethod !== "3") {
            var shokuzaiCodeMethod = $(kigyoShokuzaiExistsCheck_searchForm).find("input[name=kigyoShokuzaiExistsCheck_shokuzaiCodeMethod]").filter(":checked").val();
            var $shokuzaiCodeFrom = $("#kigyoShokuzaiExistsCheck_shokuzaiCodeFrom");
            var $shokuzaiCodeTo = $("#kigyoShokuzaiExistsCheck_shokuzaiCodeTo");
            var $shokuzaiCodeMulti = $("#kigyoShokuzaiExistsCheck_shokuzaiCodeMulti");
            var xFunctionValidate = function ($vTarget, vName, vDigit) {
                if ($(kigyoShokuzaiExistsCheck_searchForm).find("input[name=kigyoShokuzaiExistsCheck_shokuzaiCodeType]:checked").val() === "0") {
                    //食材コードを数値として扱う
                    return aspit.validateNumericCode1($vTarget, vName, vDigit);
                } else {
                    //食材コードを文字列として扱う
                    return aspit.validateStringCode($vTarget, vName, vDigit);
                }
            };
            var xFunctionIsValid = function (vValue, vName) {
                if ($(kigyoShokuzaiExistsCheck_searchForm).find("input[name=kigyoShokuzaiExistsCheck_shokuzaiCodeType]:checked").val() === "0") {
                    //食材コードを数値として扱う
                    if (!aspit.isValidNumericCode(vValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_NOT_A_NUMBER, vName));
                        return false;
                    }
                } else {
                    //食材コードを文字列として扱う
                    if (!aspit.isValidStringCode(vValue)) {
                        alert(getAspitMessage(CODE_VALIDATE_ILLEGAL_CHARACTER, vName));
                        return false;
                    }
                }
                return true;
            };
            var xFunctionValidateCompare = function ($vTarget1, $vTarget2, vName) {
                if ($(kigyoShokuzaiExistsCheck_searchForm).find("input[name=kigyoShokuzaiExistsCheck_shokuzaiCodeType]:checked").val() === "0") {
                    //食材コードを数値として扱う
                    return aspit.validateCompareNumeric($vTarget1, $vTarget2, vName);
                } else {
                    //食材コードを文字列として扱う
                    return aspit.validateCompareString($vTarget1, $vTarget2, vName);
                }
            };
            //入力チェック処理
            switch (shokuzaiCodeMethod) {
                case "1":
                case "3":
                case "4":
                    //値指定、前方一致、範囲指定
                    if (!xFunctionValidate($shokuzaiCodeFrom, "企業食材コード(From)", 13)) {
                        return false;
                    }
                    if (shokuzaiCodeMethod === "4") {
                        //範囲指定の場合のみ、Toのチェック
                        if (!xFunctionValidate($shokuzaiCodeTo, "企業食材コード(To)", 13)) {
                            return false;
                        }
                        if (!xFunctionValidateCompare($shokuzaiCodeFrom, $shokuzaiCodeTo, "企業食材コード")) {
                            return false;
                        }
                    }
                    if (searchMethod === "2") {
                        //空きコード検索の場合、FromToともに入力必須
                        if ($shokuzaiCodeFrom.val() === "") {
                            alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "企業食材コード(From)"));
                            aspit.setFocus($shokuzaiCodeFrom);
                            return false;
                        }
                        if ($shokuzaiCodeTo.val() === "") {
                            alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "企業食材コード(To)"));
                            aspit.setFocus($shokuzaiCodeTo);
                            return false;
                        }
                        //From-Toが一定件数以内であること
                        var xSubFromTo = ($shokuzaiCodeTo.val() - 0) - ($shokuzaiCodeFrom.val() - 0);
                        if ($("#kigyoShokuzaiExistsCheck_registeredVisibleFlag").prop("checked")) {
                            //登録済みコードも含める場合、1,000件以内
                            if (xSubFromTo > 1000) {
                                alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "企業食材コード", "1,000件"));
                                aspit.setFocus($shokuzaiCodeFrom);
                                return false;
                            }
                        } else {
                            //空きコードのみの場合、10,000件以内
                            if (xSubFromTo > 10000) {
                                alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, "企業食材コード", "10,000件"));
                                aspit.setFocus($shokuzaiCodeFrom);
                                return false;
                            }
                        }
                    }
                    if (searchMethod === "1") {
                        //最終コード検索の場合、FromまたはToのどちらか入力必須
                        if ($shokuzaiCodeFrom.val() === "" && $shokuzaiCodeTo.val() === "") {
                            alert(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, "企業食材コード(From)、企業食材コード(To)\nどちらか"));
                            aspit.setFocus($shokuzaiCodeFrom);
                            return false;
                        }
                    }
                    break;
                case "2":
                    //複数指定の場合は、まず半角変換、空白削除・配列に分解・空要素除去。
                    var shokuzaiCodeList = aspit.zenkakuToHankaku($shokuzaiCodeMulti.val());
                    var xArray = shokuzaiCodeList.replace(/[ 　]/g, "").split(/\r\n|\r|\n/);
                    xArray = _.filter(xArray, function (str) {
                        return (str !== "");
                    });
                    //次に配列要素を順番に入力値検証
                    var name = "企業食材コード";
                    for (var xIdx = 0; xIdx < xArray.length; xIdx++) {
                        var xTempValue = xArray[xIdx].trim();
                        xTempValue = aspit.convertByRule(xTempValue);
                        if (xTempValue !== "") {
                            xArray[xIdx] = xTempValue;
                            if (!xFunctionIsValid(xTempValue, name)) {
                                aspit.setFocus($shokuzaiCodeMulti);
                                return false;
                            }
                            if (!aspit.isValidMaxLength(xTempValue, 13)) {
                                alert(getAspitMessage(CODE_VALIDATE_OUT_OF_MAX_LENGTH, name, "半角13文字"));
                                aspit.setFocus($shokuzaiCodeMulti);
                                return false;
                            }
                        } else {
                            xArray.splice(xIdx, 1);
                        }
                    }
                    if (xArray.length > 500) {
                        alert("500件まで指定可能です");
                        aspit.setFocus($shokuzaiCodeMulti);
                        return false;
                    }
                    $("#loadLayer_shokuzaiCodeMulti").val(xArray.join(","));
                    $shokuzaiCodeMulti.val(xArray.join("\n"));
                    break;
            }
        } else {
            //企業食材名称検索
            var $shokuzaiName = $("#kigyoShokuzaiExistsCheck_shokuzaiName");
            var $kikakuName = $("#kigyoShokuzaiExistsCheck_kikaku");
            //不正文字の除去
            $shokuzaiName.val(aspit.convertByRule($shokuzaiName.val(), ["removeQuote"]));
            $kikakuName.val(aspit.convertByRule($kikakuName.val(), ["removeQuote"]));
            if (!aspit.validateMaxLength($shokuzaiName, "企業食材名称", 80)) {
                return false;
            }
            if (!aspit.validateMaxLength($kikakuName, "規格", 40)) {
                return false;
            }
        }
        //チェックOK
        return true;
    };
    /**
     * 登録状況確認レイヤの表示処理。
     *
     * @param {object} vData
     */
    var xFunctionLoadMeisai = function (vData) {
            //処理待ち画像表示
            aspit.openLoadingWait();
            //Ajax呼び出し
            aspit.load({
                    selector: "#kigyoShokuzaiExistsCheck_resultContainer"
                    , name: "kigyoShokuzaiExistsCheckSearchExecute"
                    , url: URL_SHOKUZAI_REGISTER_CONFIRM_LOAD_MEISAI
                    , data: vData
                    , success: function () {
                        var messageContainer = $("#kigyoShokuzaiExistsCheck_messageContainer");
                        var messageText = $("#kigyoShokuzaiExistsCheck_messageText");
                        var $bunruiNotExists = $("#kigyoShokuzaiExistsCheck_bunruiNotExists");
                        var $shokuzaiNotExists = $("#kigyoShokuzaiExistsCheck_shokuzaiNotExists");
                        switch ($("#kigyoShokuzaiExistsCheck_resultCode").val() - 0) {
                            case CODE_SUCCESSFUL:
                                //検索条件部を閉じる
                                xFunctionToggleSearchArea(false);
                                //明細下部のラベル表示制御
                                $bunruiNotExists.addClass("display-none");
                                $shokuzaiNotExists.addClass("display-none");
                                if (xEnableObject) {
                                    switch ($("#loadMeisai_searchMethod").val()) {
                                        case "0":
                                        case "3":
                                            //企業食材コード検索 or 企業食材名称検索
                                            if ($("#kigyoShokuzaiExistsCheck_existsRelatedKigyo").val() === "1" && !vSettingCapital) {
                                                $bunruiNotExists.removeClass("display-none");
                                            }
                                            break;
                                        case "2":
                                            //空きコード検索
                                            $shokuzaiNotExists.removeClass("display-none");
                                    }
                                }
                                //反映ボタン押下時処理
                                $(".apply-code").off("click").on("click", function () {
                                    if (confirm("食材情報を反映しますか？")) {
                                        //各値を反映してレイヤを閉じる
                                        var xId = $(this).prop("id").replace("kigyoShokuzaiExistsCheck_applyCode_", "");
                                        var $noUseKigyoShokuzaiCode = $("#kigyoShokuzaiExistsCheck_NoUseKigyoShokuzaiCode_" + xId);
                                        var $noUseKigyoShokuzaiName = $("#kigyoShokuzaiExistsCheck_NoUseKigyoShokuzaiName_" + xId);
                                        var $noUseDaibunruiCode = $("#kigyoShokuzaiExistsCheck_NoUseDaibunruiCode_" + xId);
                                        var $noUseChubunruiCode = $("#kigyoShokuzaiExistsCheck_NoUseChubunruiCode_" + xId);
                                        if ($noUseKigyoShokuzaiCode.val() !== "") {
                                            $vKigyoShokuzaiCode.val($noUseKigyoShokuzaiCode.val()).trigger("change").trigger("blur");
                                        }
                                        if ($noUseKigyoShokuzaiName.val() !== "") {
                                            $vKigyoShokuzaiName.val($noUseKigyoShokuzaiName.val()).trigger("change").trigger("blur");
                                        }
                                        if ($noUseDaibunruiCode.val() !== "0") {
                                            $vDaibunruiCode.val($noUseDaibunruiCode.val()).trigger("change");
                                        }
                                        if ($noUseChubunruiCode.val() !== "0") {
                                            $vChubunruiCode.val($noUseChubunruiCode.val()).trigger("change");
                                        }
                                        aspit.closeLayer(vLayerLevel);
                                    }
                                });
                                //ページネーションイベント処理
                                var $meisaiContainer = $("#kigyoShokuzaiExistsCheck_resultContainer");
                                var xSelector = "#kigyoShokuzaiExistsCheck_paginationArea .pagination-button";
                                messageContainer.addClass("display-none");
                                $meisaiContainer.off("click", xSelector).on("click", xSelector, function () {
                                    var xName = "";
                                    switch (this.id) {
                                        case "kigyoShokuzaiExistsCheck_first":
                                            xName = "first";
                                            break;
                                        case "kigyoShokuzaiExistsCheck_prev":
                                            xName = "prev";
                                            break;
                                        case "kigyoShokuzaiExistsCheck_next":
                                            xName = "next";
                                            break;
                                        case "kigyoShokuzaiExistsCheck_last":
                                            xName = "last";
                                    }
                                    xFunctionLoadMeisai(aspit.getFormData(kigyoShokuzaiExistsCheck_meisaiForm, null, xName));
                                });
                                xSelector = "#kigyoShokuzaiExistsCheck_paginationArea select";
                                $meisaiContainer.off("change", xSelector).on("change", xSelector, function () {
                                    var xName = "";
                                    switch (this.id) {
                                        case "kigyoShokuzaiExistsCheck_page":
                                            xName = "page";
                                            break;
                                        case "kigyoShokuzaiExistsCheck_limit":
                                            xName = "limit";
                                    }
                                    xFunctionLoadMeisai(aspit.getFormData(kigyoShokuzaiExistsCheck_meisaiForm, null, xName));
                                });
                                break;
                            case CODE_NO_RECORD:
                                //DBエラー
                                messageText.html(aspit.lfToBr(getAspitMessage(CODE_NO_RECORD)));
                                messageContainer.removeClass("display-none");
                                break;
                            default:
                                //検索条件部を閉じる
                                xFunctionToggleSearchArea(false);
                                //DBエラー
                                messageText.html(aspit.lfToBr(getAspitMessage(CODE_DB_ERROR)));
                                messageContainer.removeClass("display-none");
                        }
                    }
                    , complete:

                        function () {
                            //処理待ち画像非表示化
                            aspit.closeLoadingWait();
                        }
                }
            );
        }
    ;
    /**
     * 検索部の表示切替処理
     *
     * @param vFlag   true:検索部表示、false:検索部非表示（省略時は表示切替）
     */
    var xFunctionToggleSearchArea = function (vFlag) {
        var $searchToggleOn = $("#kigyoShokuzaiExistsCheck_searchAreaToggleButton_on");
        var $searchToggleOff = $("#kigyoShokuzaiExistsCheck_searchAreaToggleButton_off");
        var $criteriaInputArea = $("#kigyoShokuzaiExistsCheck_criteriaInputArea");
        switch (vFlag) {
            case true:
                //表示
                $searchToggleOn.show();
                $searchToggleOff.hide();
                $criteriaInputArea.show();
                break;
            case false:
                //非表示
                $searchToggleOn.hide();
                $searchToggleOff.show();
                $criteriaInputArea.hide();
                break;
            default:
                //表示切替
                if ($criteriaInputArea.is(":hidden")) {
                    xFunctionToggleSearchArea(true);
                } else {
                    xFunctionToggleSearchArea(false);
                }
        }
    };
//--------------------------------------------------------------------------------
// ■ 処理開始
//--------------------------------------------------------------------------------
//処理待ち画像表示
    aspit.openLoadingWait();
    var layerContainerSelector = "#layerLevel" + vLayerLevel + "Container";
    $(layerContainerSelector).empty();
//引継値のセット
    const $kigyoCode = $("#kigyoCodeLabel");
    const $kigyoName = $("#kigyoNameLabel");
    var xMergeData = [
        {"name": "layerLevel", "value": vLayerLevel},
        {"name": "enableObject", "value": xEnableObject ? "1" : "0"},
        {"name": "fcmode", "value": FC_MODE},
        {"name": "kigyoCode", "value": $kigyoCode.length ? $kigyoCode.text() : "0"},
        {"name": "kigyoName", "value": $kigyoName.length ? $kigyoName.text() : ""},
    ];
//Ajax呼び出し
    aspit.load({
        selector: layerContainerSelector
        , name: "showKigyoShokuzaiExistsCheckLayer"
        , url: URL_SHOKUZAI_REGISTER_CONFIRM_LOAD_LAYER
        , data: aspit.getFormData(null, xMergeData, null)
        , success: function () {
            var $pageLimit = $("#kigyoShokuzaiExistsCheck_pageLimit");
            var $searchMethod = $(kigyoShokuzaiExistsCheck_searchForm).find("input[name=kigyoShokuzaiExistsCheck_searchMethod]");
            var $shokuzaiCodeMethod = $(kigyoShokuzaiExistsCheck_searchForm).find("input[name=kigyoShokuzaiExistsCheck_shokuzaiCodeMethod]");
            var $shokuzaiCodeType = $(kigyoShokuzaiExistsCheck_searchForm).find("input[name=kigyoShokuzaiExistsCheck_shokuzaiCodeType]");
            var $shokuzaiNameMethod = $(kigyoShokuzaiExistsCheck_searchForm).find("input[name=kigyoShokuzaiExistsCheck_shokuzaiNameMethod]");
            var $kikakuMethod = $(kigyoShokuzaiExistsCheck_searchForm).find("input[name=kigyoShokuzaiExistsCheck_kikakuMethod]");
            var $shokuzaiName = $("#kigyoShokuzaiExistsCheck_shokuzaiName");
            var $kikaku = $("#kigyoShokuzaiExistsCheck_kikaku");
            var $shokuzaiCodeFrom = $("#kigyoShokuzaiExistsCheck_shokuzaiCodeFrom");
            var $shokuzaiCodeTo = $("#kigyoShokuzaiExistsCheck_shokuzaiCodeTo");
            var $shokuzaiCodeMulti = $("#kigyoShokuzaiExistsCheck_shokuzaiCodeMulti");
            var $registeredVisibleFlag = $("#kigyoShokuzaiExistsCheck_registeredVisibleFlag");
            var $fromOnlyFlag = $("#kigyoShokuzaiExistsCheck_fromOnlyFlag");
            var $nextCodeNumber = $("#kigyoShokuzaiExistsCheck_nextCodeNumber");
            //クッキー値の反映
            var xFunctionLoadCookieAndInitialize = function () {
                $pageLimit.val(aspit.loadCookie("kigyoShokuzaiExistsCheck_pageLimit", 10));
                $searchMethod.val([aspit.loadCookie("kigyoShokuzaiExistsCheck_searchMethod", 0)]);
                $shokuzaiCodeMethod.val([aspit.loadCookie("kigyoShokuzaiExistsCheck_shokuzaiCodeMethod", 1)]);
                $shokuzaiCodeType.val([aspit.loadCookie("kigyoShokuzaiExistsCheck_shokuzaiCodeType", 0)]);
                $shokuzaiNameMethod.val([aspit.loadCookie("kigyoShokuzaiExistsCheck_shokuzaiNameMethod", 0)]);
                $kikakuMethod.val([aspit.loadCookie("kigyoShokuzaiExistsCheck_kikakuMethod", 0)]);
                $registeredVisibleFlag.prop("checked", aspit.loadCookie("kigyoShokuzaiExistsCheck_registeredVisibleFlag", "0") === "1");
                $fromOnlyFlag.prop("checked", aspit.loadCookie("kigyoShokuzaiExistsCheck_fromOnlyFlag", "0") === "1");
                //空きコード検索が非活性 かつ チェックされていた場合、企業食材コード検索にチェックする
                if (vSettingCapital && $searchMethod.filter(":checked").val() === "2") {
                    $searchMethod.filter("[value=0]").prop("checked", true);
                }
                //チェンジイベント発火で表示の初期化
                $searchMethod.filter(":checked").trigger("change");
                $shokuzaiCodeMethod.filter(":checked").trigger("change");
                $registeredVisibleFlag.filter("checked").trigger("change");
                $fromOnlyFlag.filter(":checked").trigger("change");
                dfd_kigyo();
            };
            //頭文字設定ありの場合、空きコード検索非活性
            if (vSettingCapital) {
                $searchMethod.filter("input[value=2]").prop("disabled", true);
                $("#kigyoShokuzaiExistsCheck_settingCapital").val("1");
            } else {
                $searchMethod.filter("input[value=2]").prop("disabled", false);
                $("#kigyoShokuzaiExistsCheck_settingCapital").val("0");
            }
            //検索条件開閉アイコンの表示
            xFunctionToggleSearchArea(true);
            //検索条件開閉ボタン押下時処理
            $(".search-area-toggle-button").on("click", function () {
                xFunctionToggleSearchArea();
            });

            //検索ボタン押下時処理
            $("#kigyoShokuzaiExistsCheck_actionSearch").on("click", function () {
                //入力チェック
                if (!xFunctionValidateInput()) {
                    return;
                }
                //hidden値に移し替え
                $("#loadLayer_pageLimit").val($pageLimit.val());
                $("#loadLayer_searchMethod").val($searchMethod.filter(":checked").val());
                $("#loadLayer_registeredVisibleFlag").val($registeredVisibleFlag.is(":checked") ? "1" : "0");
                $("#loadLayer_shokuzaiCodeFrom").val($shokuzaiCodeFrom.val());
                $("#loadLayer_shokuzaiCodeTo").val($shokuzaiCodeTo.val());
                $("#loadLayer_fromOnlyFlag").val($fromOnlyFlag.is(":checked") ? "1" : "0");
                $("#loadLayer_shokuzaiCodeMethod").val($shokuzaiCodeMethod.filter(":checked").val());
                $("#loadLayer_shokuzaiCodeType").val($shokuzaiCodeType.filter(":checked").val());
                $("#loadLayer_shokuzaiName").val($shokuzaiName.val());
                $("#loadLayer_shokuzaiNameMethod").val($shokuzaiNameMethod.filter(":checked").val());
                $("#loadLayer_kikaku").val($kikaku.val());
                $("#loadLayer_kikakuMethod").val($kikakuMethod.filter(":checked").val());
                //クッキー値の保存
                aspit.saveCookie("kigyoShokuzaiExistsCheck_pageLimit", $pageLimit.val());
                aspit.saveCookie("kigyoShokuzaiExistsCheck_searchMethod", $searchMethod.filter(":checked").val());
                aspit.saveCookie("kigyoShokuzaiExistsCheck_shokuzaiCodeMethod", $shokuzaiCodeMethod.filter(":checked").val());
                aspit.saveCookie("kigyoShokuzaiExistsCheck_shokuzaiCodeType", $shokuzaiCodeType.filter(":checked").val());
                //名称検索の場合、「すべて含む/いずれかを含む」ラジオボタンのクッキー保存
                aspit.saveCookie("kigyoShokuzaiExistsCheck_shokuzaiNameMethod", $shokuzaiNameMethod.filter(":checked").val());
                aspit.saveCookie("kigyoShokuzaiExistsCheck_kikakuMethod", $kikakuMethod.filter(":checked").val());
                //空きコード検索の場合、各チェックボックスのクッキー保存
                aspit.saveCookie("kigyoShokuzaiExistsCheck_registeredVisibleFlag", $registeredVisibleFlag.prop("checked") ? "1" : "0");
                aspit.saveCookie("kigyoShokuzaiExistsCheck_fromOnlyFlag", $fromOnlyFlag.prop("checked") ? "1" : "0");
                //検索実行
                xFunctionLoadMeisai(aspit.getFormData(kigyoShokuzaiExistsCheck_searchForm, null, null));
            });
            //クリアボタン押下時処理
            $("#kigyoShokuzaiExistsCheck_actionClear").on("click", function () {
                kigyoShokuzaiExistsCheck_searchForm.reset();
                xFunctionLoadCookieAndInitialize();
            });
            //次の10,000件ボタン押下時
            $nextCodeNumber.on("click", function () {
                if ($.isNumeric($shokuzaiCodeFrom.val())) {
                    $shokuzaiCodeFrom.val(($shokuzaiCodeFrom.val() - 0) + 10000).trigger("change");
                }
            });
            //検索部の各入力要素のチェンジイベント
            //食材コードFrom
            $shokuzaiCodeFrom.on("change", function () {
                if ($fromOnlyFlag.prop("checked")) {
                    if ($.isNumeric($(this).val())) {
                        $shokuzaiCodeTo.val(($(this).val() - 0) + 9999);
                    }
                }
            });
            //企業食材コード（To）を指定しないチェックボックス
            $fromOnlyFlag.on("change", function () {
                if ($(this).prop("checked")) {
                    $nextCodeNumber.removeClass("visibility-hidden");
                    if ($.isNumeric($shokuzaiCodeFrom.val())) {
                        $shokuzaiCodeTo.val(($shokuzaiCodeFrom.val() - 0) + 9999).prop("disabled", true);
                    } else {
                        $shokuzaiCodeTo.val("").prop("disabled", true);
                    }
                } else {
                    $nextCodeNumber.addClass("visibility-hidden");
                    $shokuzaiCodeTo.prop("disabled", false);
                }
            });
            //登録済み食材コードも表示するチェックボックス
            $registeredVisibleFlag.on("change", function () {
                if ($(this).prop("checked")) {
                    $shokuzaiCodeTo.prop("disabled", false);
                    $fromOnlyFlag.prop("checked", false).prop("disabled", true);
                    $nextCodeNumber.addClass("visibility-hidden");
                } else {
                    $fromOnlyFlag.prop("disabled", false);
                }
            });
            //コード指定方法ラジオボタン
            $shokuzaiCodeMethod.on("change", function () {
                switch ($(this).val()) {
                    case "2":
                        //複数指定
                        $shokuzaiCodeTo.prop("disabled", true);
                        $shokuzaiCodeFrom.hide();
                        $shokuzaiCodeMulti.show();
                        break;
                    case "4":
                        //範囲指定
                        if ($searchMethod.filter(":checked").val() !== "3") {
                            //企業食材名称検索以外の場合
                            $shokuzaiCodeTo.prop("disabled", false);
                        }
                        $shokuzaiCodeFrom.show();
                        $shokuzaiCodeMulti.hide();
                        break;
                    default:
                        //値指定、前方一致
                        $shokuzaiCodeTo.prop("disabled", true).val("");
                        $shokuzaiCodeFrom.show();
                        $shokuzaiCodeMulti.hide();
                }
            });
            //検索方法ラジオボタン
            $searchMethod.on("change", function () {
                var xDisabledRegisteredVisibleFlag = false;
                var xDisabledFrom = false;
                var xDisabledTo = false;
                var xDisabledShokuzaiCodeMethod = 0;    //0:活性、1:前方一致と範囲指定のみ活性、2:非活性
                var xDisabledShokuzaiCodeType = false;
                var xDisabledNameTextBox = false;
                var xDisabledFromOnlyFlag = false;
                switch ($(this).val()) {
                    case "0":
                        //企業食材コード検索
                        xDisabledRegisteredVisibleFlag = true;
                        xDisabledNameTextBox = true;
                        xDisabledFromOnlyFlag = true;
                        if ($shokuzaiCodeMethod.filter(":checked").val() === "3") {
                            //前方一致選択中、Toは非活性
                            xDisabledTo = true;
                        }
                        break;
                    case "1":
                        //最終コード検索
                        xDisabledRegisteredVisibleFlag = true;
                        xDisabledShokuzaiCodeMethod = 1;
                        xDisabledNameTextBox = true;
                        xDisabledFromOnlyFlag = true;
                        if ($shokuzaiCodeMethod.filter(":checked").val() === "3") {
                            //前方一致選択中、Toは非活性
                            xDisabledTo = true;
                        }
                        break;
                    case "2":
                        //空きコード検索
                        xDisabledShokuzaiCodeMethod = 2;
                        xDisabledShokuzaiCodeType = true;
                        xDisabledNameTextBox = true;
                        break;
                    case "3":
                        //企業食材名称検索
                        xDisabledRegisteredVisibleFlag = true;
                        xDisabledFrom = true;
                        xDisabledTo = true;
                        xDisabledShokuzaiCodeMethod = 2;
                        xDisabledShokuzaiCodeType = true;
                        xDisabledFromOnlyFlag = true;
                }
                //活性・非活性の変更
                if (xDisabledShokuzaiCodeType) {
                    $shokuzaiCodeType.filter("input[value=0]").prop("checked", true).trigger("change");
                }
                var $shokuzaiCodeMethod_range = $shokuzaiCodeMethod.filter("input[value=4]");
                if (xDisabledShokuzaiCodeMethod === 1) {
                    //前方一致と範囲指定のみ活性
                    $shokuzaiCodeMethod.filter("input[value=1]").prop("disabled", true);
                    $shokuzaiCodeMethod.filter("input[value=2]").prop("disabled", true);
                    $shokuzaiCodeMethod.filter("input[value=3]").prop("disabled", false);
                    $shokuzaiCodeMethod_range.prop("disabled", false);
                    //前方一致がチェックされていなければ範囲指定をチェックする
                    if ($shokuzaiCodeMethod.filter(":checked").val() !== "3") {
                        $shokuzaiCodeMethod_range.prop("checked", true).trigger("change");
                    }
                } else {
                    //すべて活性、または範囲指定を選択して非活性
                    if (xDisabledShokuzaiCodeMethod) {
                        $shokuzaiCodeMethod_range.prop("checked", true).trigger("change");
                    }
                    $shokuzaiCodeMethod.prop("disabled", xDisabledShokuzaiCodeMethod === 2);
                }
                //非活性にする場合は中身の値もリセット
                if (xDisabledRegisteredVisibleFlag) {
                    $registeredVisibleFlag.prop("checked", false).trigger("change");
                }
                if (xDisabledFromOnlyFlag) {
                    $fromOnlyFlag.prop("checked", false).trigger("change");
                }
                if (xDisabledNameTextBox) {
                    $shokuzaiName.val("");
                    $kikaku.val("");
                }
                $registeredVisibleFlag.prop("disabled", xDisabledRegisteredVisibleFlag);
                $shokuzaiCodeFrom.prop("disabled", xDisabledFrom);
                $shokuzaiCodeTo.prop("disabled", xDisabledTo);
                $shokuzaiCodeMulti.prop("disabled", xDisabledFrom);
                $shokuzaiCodeType.prop("disabled", xDisabledShokuzaiCodeType);
                $shokuzaiName.prop("disabled", xDisabledNameTextBox);
                $kikaku.prop("disabled", xDisabledNameTextBox);
                $shokuzaiNameMethod.prop("disabled", xDisabledNameTextBox);
                $kikakuMethod.prop("disabled", xDisabledNameTextBox);
                $fromOnlyFlag.prop("disabled", xDisabledFromOnlyFlag);
            });
            // セレクトボックスDeferredインタフェース作成
            const kigyoCriteriaFactory = function () {
                return {};
            };
            dfd_kigyo = aspit.createSelectboxDeferred("kigyo", "#layerKigyo", "code", "name", kigyoCriteriaFactory);
            //レイヤ表示
            xFunctionLoadCookieAndInitialize();
            aspit.openLayer(vLayerLevel);
        }
        , complete:
            function () {
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
    });
};
