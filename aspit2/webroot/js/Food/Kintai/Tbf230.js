/*以下、グローバル変数定義 */
/*global URL_LOAD_VIEW02: false */
/*global URL_LOAD_VIEW03: false */
/*global URL_LOAD_VIEW04: false */
/*global URL_LOAD_VIEW05: false */
/*global URL_LOAD_VIEW06_LAYER: false */
/*global URL_LOAD_VIEW07_LAYER: false */
/*global URL_LOAD_VIEW08_LAYER: false */
/*global URL_LOAD_VIEW09_LAYER: false */
/*global URL_UPDATE_DAKOKU_DATA: false */
/*global URL_GET_EMPLOYEE_JSON_LIST: false */
/*global URL_GET_TIME_RECORDER_DISPLAY_JSON_DATA: false */
/*global URL_GET_BEFORE_GET_TIME_RECORDER_DISPLAY_INFO: false */
/*global URL_OPEN_WORKING_LIST: false */
/*global URL_GET_BEFORE_LOAD_VIEW04: false */
/*global URL_UPDATE_DAKOKU_CHECK: false */
/*global URL_UPDATE_PASSWORD: false */
/*global URL_UPDATE_GPS: false */
/*global URL_INSERT_LOGON_HISTORY: false */
/*global URL_GET_TIME_RECORDER_MESSAGE_JSON_DATA: false */
/*global URL_GET_VALIDATE_JOMON_PASSWORD: false */
/*global URL_UPDATE_JOMON_PASSWORD: false */
/*global URL_GET_SEARCH_EMPLOYEE: false */
/*global URL_GET_TIMESTAMP: false */
/*global URL_GET_COUNT_DETAIL: false */
/*global URL_GET_PERSON_IMAGE: false */
/*global URL_DELETE_PERSON: false */
/*global URL_CREATE_PERSON: false */
/*global URL_IDENTIFY: false */
/*global restrictedLogoffForm: false */

/*global IS_ERROR_PAGE: false */
/*global CHANGE_PASSWORD_EMPLOYEE: false */
/*global ACTION_UPDATE: false */
/*global ACTION_DELETE: false */
/*global DAKOKU_KUBUN_IN: false */
/*global DAKOKU_KUBUN_OUT: false */
/*global DAKOKU_KUBUN_STORE_IN: false */
/*global DAKOKU_KUBUN_STORE_OUT: false */
/*global DAKOKU_KUBUN_REST_START: false */
/*global DAKOKU_KUBUN_REST_END: false */
/*global DAKOKU_KUBUN_REST_MINUTE: false */
/*global DAKOKU_KUBUN_COUNT1: false */
/*global DAKOKU_KUBUN_COUNT2: false */
/*global DAKOKU_KUBUN_COUNT3: false */
/*global DAKOKU_KUBUN_BUSHO: false */
/*global USE_MODE_BASIC: false */
/*global USE_MODE_SIMPLE_B: false */
/*global PERSONAL_AUTH_METHOD_FLG: false */
/*global USE_PASSWORD: false */
/*global FACE: false */
/*global ALWAYS_FACE: false */
/*global EMPLOYEE_DISPLAY_CODE: false */
/*global BUSHO_CHANGE_FORCE: false */
/*global BUSHO_CHANGE_OPTIONAL: false */
/*global CHANGE_PASSWORD_GPS: false */
/*global COOKIE_VALUE: false */
/*global MESSAGE_SHOW_SPAN: false */
/*global MESSAGE_HIDE_SPAN: false */
/*global RETRY_MAX_COUNT: false */


/**
 * 帳票出力用要素定義
 *
 * @typedef {Object} downloadFileForm
 * @property {Object} fileName
 * @property {Object} isFileServer
 */

/**
 * 「タイムレコーダー」画面用JavaScriptファイル
 * TODO：help-8720にて、顔認証(常時)のとき前日打刻の考慮が行われない不具合が発覚した。
 * TODO：根本原因は、顔認証後にasAfterSelectedEmployee()ではなくasGetTimeRecorderData()を直接呼び出してしまっていたことだった。
 * TODO：その解消として、asGetTimeRecorderData()を認証後の後処理として直接呼び出すことを禁止したい。
 * TODO：そのため、asAfterSelectedEmployee()とasGetTimeRecorderData()を一つの関数にまとめる予定。
 * TODO：認証まわりの動作検証を実施する案件の改修があったとき、この対応も進めること。（対応方針については仮なので、より良い方法があれば検討すること）
 *
 * @version Rev 2018.3.5  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 * @version Rev 19.1.11   No.17_088 勤怠大改修PJ_2次（s-682） デザイン変更対応 by 益田
 * @version Rev 19.3.11   No.17_089 勤怠大改修PJ_3次（s-682） タイムレコーダーメッセージ追加 by 益田
 * @version Rev 19.9.26 【保守対応】前日判断フラグがクリアされない不具合修正(help-4585) by tamura
 * @version Rev 19.11.12 No.17_089 勤怠大改修PJ_3次（s-682） 打刻時に締済、確認済の場合、エラーメッセージ表示する修正 by 力久
 * @version Rev 22.6.30  V2A9-196 (株)トリプルアイズ顔認証システム連携機能追加 by 吉村
 * @version Rev 22.12.06 【保守対応】V2A9-468 日付切替のポップアップが表示されない不具合(help-8720) by 松尾
 * @version Rev 23.10.24 V2A9-450 レスポンス向上対応 第2フェーズ by 阿部
 * @version Rev 23.12.12 【保守対応】V2A9-976 タイムレコーダーのGPS許可範囲設定が登録できない。(help-10531) by 廣瀬
 * @version Rev 23.12.28 V2A9-855 タイムレコーダーの複数打刻制御の件（s-1262） by 吉田
 * @version Rev 24.4.24  V2A9-431 カウント機能のタイムレコーダー表示について by 鈴木隆士
 * @version Rev 24.7.29  【保守対応】V2A9-1030 タイムレコーダー打刻処理の改修の件（s-1321）・help-11995 【少し急ぎ】退勤打刻反映チェック by 吉村
 * @version Rev 24.8.21  V2A9-1030 タイムレコーダー打刻処理の改修の件（s-1321） by 白水
 * @version Rev 24.8.26  V2A9-1021 バッチ起動連携時のリトライ処理追加（s-1317） by 松本
 * @version Rev 25.3.5   V2A9-1094 勤怠打刻の反映処理改修の件（s-1357） by 吉村
 */

//編集フラグ
var isModified_insertForm;

// 経過時間カウンタ
var passedHourCounter = 0;

//地球の半径[単位:ｍ]
var earthRadius = 6378.137 * Math.pow(10, 3);

//度からラジアンに変換する値  式:ラジアン = 角度 * radian
var radian = 2 * Math.PI / 360;

// ソフトウェアキーボード呼び出し元
var KEYBOARD_RAISE_EMPLOYEE_CODE = "1";

// 前回検索社員CD
var beforeSearchEmployeeInputText = "";

// 部署存在チェック
var isExistsBusho = false; // 打刻により変化する
var isConstExistsBusho = false; // 打刻により変化せず、従業員選択時のみ変化

// その他ボタン制御判断
var isOtherCommandContainerButtonPush = false;

// 確定メッセージ点滅判断
var isCommitMessageBlink = false;

// タイムレコーダーメッセージ操作用変数
var isRunningMessageTimer = false;
var timeRecorderMessageIndexCount = 0;
var timeRecorderMessageList = [];

// 顔認証有効期限タイムスタンプ
var faceLimitTimeStamp = 0;

// 作業店舗外カウント打刻数確認フラグ
let confirmCountDetail = true;

//----- 共通定義の上書き
/**
 * 画面個別の画面ロード時処理。１回だけ読み込まれる。
 *
 * ボタン以外の画面個別処理紐づけなどの実装用。
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} 後続の表示初期処理を呼び出さずに中断する場合はfalseを返却
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function afOnloadOnce() { // jshint ignore:line
    if (IS_ERROR_PAGE === "1") {
        $("body").css("background-color", "#f2f2f2");

        // 閉じるボタン追加
        $(document).on("click", "#commandClose", function () {
            window.open("about:blank", "_self").close();
        });

        return false;
    }

    // レイアウト調整
    $("#commandAnchor").hide();
    $("#requestContainer").hide();

    // 画面サイズ調整
    var minHeight = 600;
    if ($(window).height() - 0 < minHeight) {
        var ratio = (($(window).height() - 0) / minHeight) * 100;
        $("body").css("zoom", ratio + "%");
    }

    // 初期処理
    asInitialize(false);

    /*--------------------
     * テキストボタン・画像ボタンのアクション呼び出し
     */
    $(document).on("click", ".text-button, .image-button, .time-recorder-tab-item, .time-recorder-command-button", function () {
        $(".text-button, .image-button, .time-recorder-tab-item, .time-recorder-command-button").prop("disabled", true);
        // jQuery変数定義
        var $formTimeRecorder = $("#formTimeRecorder");
        var $otherCommandContainer = $("#otherCommandContainer");
        var $otherCommandContainerBottom = $("#otherCommandContainerBottom");
        var $hidView04ActionMode = $("#hidView04ActionMode");
        var $formChangePassword = $("#formChangePassword");
        var $hidView05ActionMode = $("#hidView05ActionMode");
        var $formChangeGps = $("#formChangeGps");

        switch (this.id) {
            case "commandFaceRegister":
                //顔登録コマンド
                as_loadView06Layer(aspit.getFormData());
                break;
            case "commandKintaiList":
                //勤怠一覧コマンド
                var $formTbf231 = $("#formTbf231");
                $formTbf231.prop("action", URL_OPEN_WORKING_LIST);
                $formTbf231.submit();

                break;
            case "commandRequest":
                //TODO 申請コマンド
                alert("申請コマンド");
                break;
            case "commandHelp":
                //TODO ヘルプコマンド
                alert("ヘルプコマンド");
                /*
                downloadFileForm.fileName.value = "Dummy.pdf";
                downloadFileForm.isFileServer.value = 1;
                downloadFileForm.submit();
                */
                break;
            case "commandOther":
                //その他コマンド
                $otherCommandContainer.toggle();
                $otherCommandContainerBottom.removeClass("display-none");
                isOtherCommandContainerButtonPush = true;
                break;
            case "commandGps":
                // GPSコマンド
                $otherCommandContainer.toggle();
                $otherCommandContainerBottom.addClass("display-none");
                asOpenView05Layer(aspit.getFormData($formTimeRecorder, null, null));
                break;
            case "commandReload":
                // 再表示コマンド
                location.reload();
                break;
            case "commandLogoff":
                //制限ログオフ（コマンド部）
                if (confirm("タイムレコーダーを終了してよろしいですか？") === true) {
                    if (confirm("タイムレコーダーを終了します。\n" + "次回ご利用はASPITログオン画面よりログオン処理を行うか、\n" + "現在起動中のメニューより当画面を選択してください。") === true) {
                        asLogoff();
                    }
                }
                break;
            case "commandClose":
                // 終了コマンド
                if (confirm("ログイン情報を保持し、タイムレコーダーを終了します。\n" + "次回は当画面のURL直接起動にてご利用いただけます。") === true) {
                    window.open("about:blank", "_self").close();
                }
                break;
            case "resetButton":
                //入力リセット
                if ($("#hidEmployeeCode").val() !== "") {
                    asResetInput();
                }
                break;
            case "bushoTab":
            case "basicTab":
            case "simpleTab":
            case "countTab":
            case "tenpoTab":
                //タブの切替
                asOnClickTab($(this));
                break;
            case "employeeSelectButton":
                //従業員一覧レイヤ表示
                asOpenView02Layer(aspit.getFormData($formTimeRecorder, null, null));
                break;
            case "changePasswordButton":
                //パスワード変更レイヤ表示
                if ($("#inputEmployeeCode").val() === "") {
                    alert("従業員が存在しません");
                    break;
                }

                $("#hidChangePasswordKubun").val(CHANGE_PASSWORD_EMPLOYEE);
                var formData = aspit.getFormData($formTimeRecorder, null, null);
                var layerLevel = 1;
                afCheckView04LayerDisplay(formData)
                    .then(function () {
                        asOpenView04Layer(formData, layerLevel);
                    })
                    .fail(function (message) {
                        alert(message);
                        aspit.closeLoadingWait();
                    });
                break;
            case "actionChangePassword":
                //パスワード変更
                $hidView04ActionMode.val(ACTION_UPDATE);

                asUpdatePassword(aspit.getFormData($formChangePassword, null, null));
                break;
            case "actionDeletePassword":
                //パスワード削除
                $hidView04ActionMode.val(ACTION_DELETE);
                asUpdatePassword(aspit.getFormData($formChangePassword, null, null));
                break;
            case "actionUpdateGps":
                //GPS情報更新
                $hidView05ActionMode.val(ACTION_UPDATE);

                asUpdateGps(aspit.getFormData($formChangeGps, null, null));
                break;
            case "actionDeleteGps":
                //GPS情報削除
                $hidView05ActionMode.val(ACTION_DELETE);
                asUpdateGps(aspit.getFormData($formChangeGps, null, null));
                break;
            case "squeezedEmployeeInputButton":
                // 従業員一覧-絞り込み（テキスト入力）
                squeezedEmployeeSearch();
                break;
            case "actionSendPassword":
                //顔登録（パスワード入力）レイヤ・確定
                asSendPassword();
                break;
            case "actionModifyPassword":
                //顔登録（パスワード入力）レイヤ・パスワード変更
                asModifyPassword();
                break;
            case "actionUpdatePassword":
                //顔登録（パスワード変更）レイヤ・登録
                as_updateJomonPassword();
                break;
            case "view07SearchEmployeeButton":
                //顔登録レイヤ・従業員検索
                if (!aspit.validateNotEmpty($("#view07EmployeeCode"), "従業員コード")) {
                    break;
                }
                as_SearchEmployeeView07(aspit.getFormData(formView07));
                break;
            case "actionShoot1":
            case "actionShoot2":
                //顔登録レイヤ・新規撮影/再撮影ボタン
                as_loadView08Layer($(this).data());
                break;
            case "actionShoot":
                //顔撮影レイヤ・撮影するボタン
                asShootView08();
                break;
            case "actionRetry":
                //顔撮影レイヤ・撮り直すボタン
                asRetryView08();
                break;
            case "actionRegister":
                //顔撮影レイヤ・登録するボタン
                asUpdateView08($(this).data());
                break;
            case "actionAuthenticate":
                //顔認証レイヤ・認証する
                var xData = $(this).data();
                asIdentifyView09(xData.kigyoCode, xData.shainCode);
                break;
        }
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $(".text-button, .image-button, .time-recorder-tab-item, .time-recorder-command-button").prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * 打刻ボタンイベント割り当て
     */
    $(document).on("click", ".dakoku-button", function () {
        const $countButtons = $(".dakoku-button-count");
        $countButtons.prop("disabled", true);
        onClickDakokuButton(this);
        window.setTimeout(function () {
            //100ミリ秒後にdisabledを解除
            $countButtons.prop("disabled", false);
        }, 100);
    });

    /*--------------------
     * 確定ボタンイベント割り当て
     */
    $(document).on("click", ".dakoku-button-commit", function () {
        if ($(this).prop("disabled")) {
            return;
        }
        // 確定ボタン待機メッセージ制御
        $("#commitWaitMessage").hide();

        // 打刻確定処理
        asExecuteDakoku();
    });

    /*--------------------
     * 社員一覧-社員選択イベント割り当て
     */
    $(document).on("click", ".employee-table-button", function () {
        var employeeCode = $(this).data("code");
        var $formTimeRecorder = $("#formTimeRecorder");

        $formTimeRecorder.find("#hidEmployeeCode").val(employeeCode);

        // 従業員のタイムレコーダー情報読み込み
        asAfterSelectedEmployee(aspit.getFormData($formTimeRecorder, null, null));

        // 一覧レイヤを閉じる
        aspit.closeLayer(1);
    });

    /*--------------------
     * 社員一覧-社員区分選択イベント割り当て
     */
    $(document).on("click", ".employee-kubun-button", function () {
        $(".employee-kubun-button").removeClass("c-member-group_item--state_active");
        $(this).addClass("c-member-group_item--state_active");

        var employeeKubun = $(this).data("kubun");
        $("#hidEmployeeKubun").val(employeeKubun);
        var employeeFormData = aspit.getFormData($("#employeeForm"), null, null);

        asGetEmployeeJsonList(aspit.getFormData($("#formTimeRecorder"), employeeFormData, null));
    });

    /*--------------------
     * 社員一覧-カナ選択イベント割り当て
     */
    $(document).on("click", ".kana-button", function () {
        $(".kana-button").removeClass("c-member-order_item--state_active");
        $(this).addClass("c-member-order_item--state_active");

        var kana = $(this).data("kana");
        $("#hidEmployeeKana").val(kana);
        var employeeFormData = aspit.getFormData($("#employeeForm"), null, null);

        asGetEmployeeJsonList(aspit.getFormData($("#formTimeRecorder"), employeeFormData, null));
    });

    /*--------------------
     * 社員一覧-表示順ボタンイベント割り当て
     */
    $(document).on("click", ".order-button", function () {
        $(".order-button").removeClass("c-member-sort_item--state_active");
        $(this).addClass("c-member-sort_item--state_active");

        var order = $(this).data("order");
        $("#hidEmployeeOrder").val(order);
        var employeeFormData = aspit.getFormData($("#employeeForm"), null, null);

        asGetEmployeeJsonList(aspit.getFormData($("#formTimeRecorder"), employeeFormData, null));
    });

    /*--------------------
     * 部署一覧-部署移動確定ボタン
     */
    $(document).on("click", ".busho-select-button", function () {
        var bushoCode = $(this).data("busho");
        $("#hidChangeBushoCode").val(bushoCode);

        // 選択済み部署設定
        $(".busho-select-button").removeClass("selectedButtonColor");
        $(this).addClass("selectedButtonColor");

        // 打刻情報のセット
        asOverwriteDakokuInfo($(this));

        // 簡易B（確定ボタンなし）＆部署移動（任意）の場合以外は一覧レイヤを閉じる
        var $hidUseMode = $("#hidUseMode");
        if (!($hidUseMode.val() === USE_MODE_SIMPLE_B && $("#hidBushoChangeKubun").val() === BUSHO_CHANGE_OPTIONAL)) {
            aspit.closeLayer(1);
        } else {
            $("#actionBushoCommit").prop("disabled", false);
            $("#actionBushoContinue").prop("disabled", false);
        }
    });

    /*--------------------
     * 部署一覧-部署確定ボタンイベント割り当て
     */
    $(document).on("click", "#actionBushoCommit", function () {
        // 確定処理
        if (!afValidateBeforeCommit()) {
            return;
        }
        asExecuteDakoku();

        // レイヤを閉じる
        aspit.closeLayer(1);
    });

    /*--------------------
     * 部署一覧-打刻継続ボタンイベント割り当て「
     */
    $(document).on("click", "#actionBushoContinue", function () {
        // レイヤを閉じる
        $("#hidBushoLayerContinueFlag").val("1");
        aspit.closeLayer(1);
    });

    /*--------------------
     * 部署一覧-閉じるイベント割り当て
     * レイヤを閉じる処理は共通処理で実装済み
     */
    $(document).on("click", "#actionCloseLayer", function () {
        if ($("#hidUseMode").val() === USE_MODE_SIMPLE_B) {
            // 打刻情報ラベルのリセット
            var dakokuKubun = $("#hidDakokuKubun").val();
            if (dakokuKubun === DAKOKU_KUBUN_IN) {
                $("#timeInLabel").text("");
            } else if (dakokuKubun === DAKOKU_KUBUN_STORE_IN) {
                $("#timeStoreInLabel").text("");
            } else if (dakokuKubun === DAKOKU_KUBUN_REST_END) {
                $("#timeRestEndLabel").text("");
            } else if (dakokuKubun === DAKOKU_KUBUN_REST_MINUTE) {
                $("#timeRestStartLabel").text("");
                $("#timeRestEndLabel").text("");
                $("#restMinuteLabel1").text("");
                $("#restMinuteLabel2").text("");
            }

            // 打刻情報のリセット
            asResetHiddenDakokuInfo();
        }
    });

    /*--------------------
     * 従業員コード入力Enterキーイベント割り当て
     */
    $(document).on("keypress", "#inputEmployeeCode", function (e) {
        if (e.charCode === 13) {
            e.preventDefault();

            // 空白除去
            var $inputEmployeeCode = $("#inputEmployeeCode");
            $inputEmployeeCode.val(aspit.trim($inputEmployeeCode.val()));

            if (!afValidInputEmployeeCode($inputEmployeeCode)) {
                return false;
            }
            if (PERSONAL_AUTH_METHOD_FLG === USE_PASSWORD) {
                $("#inputEmployeePassword").focus();
                $("#softwareKeyboard").addClass("display-none");
                $("#softwareKeyboardBottom").addClass("display-none");
            } else {
                $("#softwareKeyboard").addClass("display-none");
                $("#softwareKeyboardBottom").addClass("display-none");
                // 従業員検索
                asAfterSelectedEmployee(aspit.getFormData($("#formTimeRecorder"), null, null));
            }
        }
    });

    /*--------------------
     * 従業員パスワード入力Enterキーイベント割り当て
     */
    $(document).on("keypress", "#inputEmployeePassword", function (e) {
        if (e.charCode === 13) {
            e.preventDefault();
            if (!afValidInputEmployeeCode($("#inputEmployeeCode"))) {
                return false;
            }
            if ($("#inputEmployeePassword").val().length > 0) {
                if (!afValidInputEmployeePassword()) {
                    return false;
                }
            }

            $("#softwareKeyboard").addClass("display-none");
            $("#softwareKeyboardBottom").addClass("display-none");
            // 従業員検索
            asAfterSelectedEmployee(aspit.getFormData($("#formTimeRecorder"), null, null));
        }
    });

    /*--------------------
     * 社員コードフォーカスイベント割り当て
     */
    $(document).on("focus", "#inputEmployeeCode", function () {
        var $softwareKeyboard = $("#softwareKeyboard");
        var $softwareKeyboardBottom = $("#softwareKeyboardBottom");
        var $mainAreaContainer = $("#mainAreaContainer");
        var xWidth = $mainAreaContainer.width() + "px";
        var xHeight = $mainAreaContainer.height() + "px";

        // ソフトウェアキーボード本体
        $softwareKeyboard.css("top", "275px");
        $softwareKeyboard.css("width", xWidth);
        $softwareKeyboard.removeClass("display-none");

        // ソフトウェアキーボード背景
        $softwareKeyboardBottom.removeClass("display-none");
        $softwareKeyboardBottom.css("width", xWidth);
        $softwareKeyboardBottom.css("height", xHeight);
        $("#inputKeyboardType").val(KEYBOARD_RAISE_EMPLOYEE_CODE);
        if (!aspit.isPc()) {
            $(this).blur();
        }
    });

    /*--------------------
     * ソフトウェアキーボード範囲外押下時
     */
    $("#mainAreaContainer").on("click", "#softwareKeyboardBottom", function () {
        $("#softwareKeyboard").addClass("display-none");
        $("#softwareKeyboardBottom").addClass("display-none");
    });

    /*--------------------
     * 従業員一覧-Enterキーイベント割り当て
     */
    $(document).on("keypress", "#squeezedEmployeeInputText", function (e) {
        if (e.charCode === 13) {
            e.preventDefault();

            squeezedEmployeeSearch();
        }
    });

    /*--------------------
     * ソフトウェアキーボード数値ボタンクリックイベント
     */
    $(document).on("click", ".keyboard-button", function () {
        asExecKeyboardEvent($(this));
    });

    /*--------------------
     * GPSパスワード変更ボタンイベント割り当て
     */
    $(document).on("click", "#buttonGpsPassword", function () {
        $("#hidChangePasswordKubun").val(CHANGE_PASSWORD_GPS);
        var formData = aspit.getFormData($("#formTimeRecorder"), $("#inputGpsPassword").toArray(), null);
        var layerLevel = 2;
        afCheckView04LayerDisplay(formData)
            .then(function () {
                asOpenView04Layer(formData, layerLevel);
            })
            .fail(function (message) {
                alert(message);
                aspit.closeLoadingWait();
            });
    });

    /*--------------------
     * カウント詳細ボタンイベント割り当て
     */
    $(document).on("click", "#dakokuButtonCountDetail", function () {
        $("#dakokuButtonCountDetail").prop("disabled", true);

        // カウント詳細をアラートで表示
        asAlertCountDetail(aspit.getFormData($("#formTimeRecorder"))).always(() => {
            $("#dakokuButtonCountDetail").prop("disabled", false);
        });
    });

    /*--------------------
     * その他コマンド範囲外押下時
     */
    $(document).on("click", "#mainAreaContainer", function () {
        if (!isOtherCommandContainerButtonPush) {
            var $otherCommandContainer = $("#otherCommandContainer");
            if ($otherCommandContainer.is(":visible")) {
                $otherCommandContainer.toggle();
                $("#otherCommandContainerBottom").addClass("display-none");
            }
        }
        isOtherCommandContainerButtonPush = false;
    });

    // タイムレコーダーメッセージ読み込み
    asGetTimeRecorderMessageList(aspit.getFormData($("#formTimeRecorder"), null, null));

    if (PERSONAL_AUTH_METHOD_FLG === ALWAYS_FACE) {
        /*--------------------
         * 顔認証(常時)用・認証するボタンイベント割り当て
         */
        $(document).on("click", "#faceAuthenticateButton", function () {
            if ($(this).prop("disabled")) {
                return;
            }
            $(".text-button, .image-button, .time-recorder-tab-item, .time-recorder-command-button #faceAuthenticateButton").prop("disabled", true);
            asIdentifyAlways();
            window.setTimeout(function () {
                //100ミリ秒後にdisabledを解除
                $(".text-button, .image-button, .time-recorder-tab-item, .time-recorder-command-button #faceAuthenticateButton").prop("disabled", false);
            }, 100);
        });
        //Webカメラの初期化
        if (!as_initializeAuthenticationCamera()) {
            alert("カメラが使用できません");
        }
    }


    return true;

}

/**
 * 打刻ボタン押下時処理
 *
 * @param {object} obj 押下ボタン
 */
function onClickDakokuButton(obj) {
    const $obj = $(obj);
    let dakokuKubun = $obj.data("dakoku");
    if (dakokuKubun === undefined || dakokuKubun === "") {
        return;
    }
    dakokuKubun = dakokuKubun.toString();

    // 部署移動の場合
    if (dakokuKubun === DAKOKU_KUBUN_BUSHO) {
        //部署選択レイヤ表示
        asOpenView03Layer(aspit.getFormData($("#formTimeRecorder"), null, null));
        return;
    }

    // カウント打刻の場合、作業店舗外カウント打刻数確認表示を行う
    if (dakokuKubun === DAKOKU_KUBUN_COUNT1 ||
        dakokuKubun === DAKOKU_KUBUN_COUNT2 ||
        dakokuKubun === DAKOKU_KUBUN_COUNT3) {

        // 確認表示（confirm）でOKボタンを押された場合、2回目以降表示しないための処理
        if (confirmCountDetail) {
            //処理待ち画像表示
            aspit.openLoadingWait();
            asConfirmCountDetail(
                aspit.getFormData($("#formTimeRecorder"))
            ).done(vPressedOk => {
                if (vPressedOk) {
                    // 作業店舗カウント打刻数非表示フラグを折り、カウント処理を続行
                    confirmCountDetail = false;
                    // 打刻情報のセット
                    asOverwriteDakokuInfo($obj);
                }
            });
        } else {
            // 打刻情報のセット
            asOverwriteDakokuInfo($obj);
        }
    } else {
        // 打刻情報のセット
        asOverwriteDakokuInfo($obj);
    }
}

/**
 * 表示初期処理。
 *
 * 処理の最後に「aspit.closeLoadingWait()」を呼び出す必要がある。
 * ★共通定義の画面上書き★
 *
 * @param vResetFlg リセット時のみtrue
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function asInitialize(vResetFlg) {
    if (!vResetFlg) {
        //コマンドボタンの表示制御
        $("#commandPreviewPdf, #commandPreviewFileServerPdf, #commandDownloadPdf, #commandDownloadFileServerPdf, #commandInsertNewData, #commandDownloadFile, #commandConfigurePdf").removeClass("display-none");
    }

    // ローカルサーバー日付差分を取得
    setDiffLocalServerTime();

    // 初期化処理
    setClock();

    // 従業員選択方式
    if (PERSONAL_AUTH_METHOD_FLG === ALWAYS_FACE) {
        $(".employee-select-button, .employee-code-input, #employeeSelectButton").addClass("display-none");
    } else {
        if ($("#hidEmployeeDisplayKubun").val() === EMPLOYEE_DISPLAY_CODE) {
            $(".employee-select-button").addClass("display-none");
            $(".employee-code-input").removeClass("display-none");
            if (PERSONAL_AUTH_METHOD_FLG === USE_PASSWORD) {
                $("#employeePasswordInputForm").removeClass("display-none");
            }
        } else {
            $("#employeeSelectButton").show();
        }
    }

    // GPS読み込み
    asLoadGps();

    // ローディング非表示
    aspit.closeLoadingWait();
}

/**
 * ページ移動前確認処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @returns {boolean} ページ移動する場合true、false時は中断
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function afConfirmForPageClosing() { // jshint ignore:line
    return true;
}

/**
 * レイヤを非表示にする前に呼び出される処理。
 *
 * ★共通定義の画面上書きのため、「jshint ignore:line」★
 *
 * @param vLayerLevel レイヤ階層値。１～３。
 * @returns {boolean} レイヤを非表示にする場合true、false時は中断
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function afConfirmCloseLayer(vLayerLevel) { // jshint ignore:line

    // 部署選択レイヤで部署ボタン以外を押下してレイヤを閉じる場合は打刻情報をリセットする
    // 部署選択レイヤが表示されているとき
    var $hidBushoFlag = $("#hidBushoLayerContinueFlag");
    if ($("#view03LayerContainer").is(":visible")) {
        // 部署移動が強制の場合
        var $hidDakokuKubun = $("#hidDakokuKubun");
        //部署移動が必須
        //または、簡易Bかつ 打刻が「出勤・入店時・休憩終了・休憩支援」の場合
        if ($("#hidBushoChangeKubun").val() === "2" ||
            ($("#hidUseMode").val() === USE_MODE_SIMPLE_B &&
                ($hidDakokuKubun.val() !== DAKOKU_KUBUN_BUSHO))) {
            // 部署選択のボタン以外を押下して閉じた場合
            // noinspection JSDeprecatedSymbols 「event」は非推奨だが書き換えはリスクがあるため警告抑止
            if ((event.target.className.indexOf("c-button_name") < 0 &&
                    event.target.className.indexOf("c-button_cell") < 0 &&
                    event.target.className.indexOf("c-button_box") < 0) &&
                $hidBushoFlag.val() === "0") {
                asResetInput();
            }
        }
    }
    $hidBushoFlag.val("0");

// 従業員一覧を閉じるときの初期化処理
    if ($("#view02LayerContainer").is(":visible")) {
        // 従業員一覧の前回検索コードの初期化
        beforeSearchEmployeeInputText = "";
    }

    if (isModified_insertForm) {
        if (!confirm(getAspitMessage(CODE_CONFIRM_DISCARD_INPUT))) {
            return false;
        }
    }
    return true;
}


//----- 以下、画面固有関数
/**
 * タイムレコーダー
 * タブ切替処理
 *
 * @param {object} $obj 押下されたタブのオブジェクト
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function asOnClickTab($obj) {
    var $buttonTableArea = $(".button-table");
    // 選択中のタブの表現
    $(".time-recorder-tab-item").removeClass("g-nav-page_item--state_active");
    $obj.addClass("g-nav-page_item--state_active");

    // 押下ボタンエリアの表示切替
    $buttonTableArea.addClass("display-none");
    switch ($obj.attr("id")) {
        case "bushoTab":
            $("#bushoButtonTable").removeClass("display-none");
            break;
        case "basicTab":
            $("#basicButtonTable").removeClass("display-none");
            break;
        case "simpleTab":
            $("#simpleButtonTable").removeClass("display-none");
            break;
        case "countTab":
            $("#countButtonTable").removeClass("display-none");
            break;
        case "tenpoTab":
            $("#tenpoButtonTable").removeClass("display-none");
            break;
    }
}

//----- 従業員選択処理関数

/**
 * 従業員決定後のタイムレコーダー情報読み込み
 *
 * @param vData
 */
function asAfterSelectedEmployee(vData) {

    //処理待ち画像表示
    aspit.openLoadingWait();

    // 入力チェック
    if (!afValidAfterSelectedEmployee()) {
        alert("従業員選択時にエラーが発生しました。");
        aspit.closeLoadingWait();
        return;
    }

    // 前日打刻・パスワード判定
    afCheckTimeRecorderDisplay(vData)
        .then(function () {
            if (PERSONAL_AUTH_METHOD_FLG === FACE) {
                //顔認証の場合、認証画面の表示
                as_loadView09Layer();
            } else {
                // 従業員のタイムレコーダー情報の取得
                var retouchData = aspit.getFormData($("#formTimeRecorder"), null, null);
                asGetTimeRecorderData(retouchData);
            }
        })
        .fail(function (message) {
            alert(message);
            // 画面情報リセット
            asResetEmployeeInfo(false);
            asResetButtonInfo();
            asResetHiddenDakokuInfo();
            aspit.closeLoadingWait();
        })
        .always(function () {
            $("#inputEmployeeCode").blur();
            var $softwareKeyboard = $("#softwareKeyboard");
            var $softwareKeyboardBottom = $("#softwareKeyboardBottom");
            $softwareKeyboard.addClass("display-none");
            $softwareKeyboardBottom.addClass("display-none");

            // タイムレコーダーメッセージ読み込み
            asGetTimeRecorderMessageList(aspit.getFormData($("#formTimeRecorder"), null, null));
        });
}

/**
 * 従業員決定後の入力チェック
 *
 * @returns {boolean}
 */
function afValidAfterSelectedEmployee() {
    var ret = true;

    // 社員CD
    var employeeCode = $("#hidEmployeeCode").val();
    if ($("#hidEmployeeDisplayKubun").val() === EMPLOYEE_DISPLAY_CODE && PERSONAL_AUTH_METHOD_FLG !== ALWAYS_FACE) {
        employeeCode = $("#inputEmployeeCode").val();
    }
    if (!aspit.isValidNumeric(employeeCode)) {
        ret = false;
    }
    if (!aspit.isValidMaxLength(employeeCode, 9)) {
        ret = false;
    }
    if (employeeCode - 0 === 0) {
        ret = false;
    }
    return ret;
}

/**
 * 従業員一覧-従業員絞り込み処理（テキスト入力）
 */
function squeezedEmployeeSearch() {
    var $squeezedEmployeeInputText = $("#squeezedEmployeeInputText");
    // 空白除去
    $squeezedEmployeeInputText.val(aspit.trim($squeezedEmployeeInputText.val()));

    if (beforeSearchEmployeeInputText === "" || beforeSearchEmployeeInputText !== $squeezedEmployeeInputText.val()) {
        // 前回と異なるテキストを入力した場合は検索
        var squeezedEmployeeInputText = $squeezedEmployeeInputText;
        beforeSearchEmployeeInputText = squeezedEmployeeInputText.val();
        if (!afValidInputEmployeeInputText(squeezedEmployeeInputText)) {
            return false;
        }
        var employeeFormData = aspit.getFormData($("#employeeForm"), null, null);
        asGetEmployeeJsonList(aspit.getFormData($("#formTimeRecorder"), employeeFormData, null));
    } else {
        // 前回と同じテキストを入力した場合、かつ、結果が一件の場合
        var $employeeTableButton = $(".employee-table-button");
        var count = 0;
        $employeeTableButton.each(function () {
            count++;
        });
        if (count === 1) {
            beforeSearchEmployeeInputText = "";
            $employeeTableButton.trigger("click");
        }
    }
}

/**
 * 絞り込み条件入力チェック
 */
function afValidInputEmployeeInputText($inputText) {
    if (!aspit.notEmpty($inputText.val())) {
        alert("絞り込み条件を入力してください");
        $inputText.focus();
        return false;
    }
    return true;
}

/**
 * 社員CD入力チェック
 */
function afValidInputEmployeeCode($inputCode) {
    if ($inputCode.val() === "0") {
        alert("検索データはありませんでした");
        $inputCode.focus();
        return false;
    }
    if (!aspit.notEmpty($inputCode.val())) {
        alert("従業員コードを入力してください");
        $inputCode.focus();
        return false;
    }
    if (!aspit.isValidNumericCode($inputCode.val())) {
        alert("正しい数値を入力してください");
        $inputCode.focus();
        return false;
    }
    if (!aspit.isValidMaxLength($inputCode.val(), 8)) {
        alert("従業員コードは半角8桁以内で入力してください");
        $inputCode.focus();
        return false;
    }
    return true;
}

/**
 * 社員ﾊﾟｽﾜｰﾄﾞ入力チェック
 */
function afValidInputEmployeePassword() {
    var $inputPassword = $("#inputEmployeePassword");
    if (!aspit.validateStringCode($inputPassword, "ﾊﾟｽﾜｰﾄﾞ", 8)) {
        $inputPassword.focus();
        return false;
    }
    return true;
}

/**
 * 従業員情報取得前処理呼び出し
 * memo:ASP FROM（checkZenjitu.asp asJavaScript_ZenjituCheck()）
 *
 * @param vData
 * @returns {*}
 */
function afCheckTimeRecorderDisplay(vData) {
    var dfd = new $.Deferred();

    aspit.ajaxJSON({
        name: "afCheckTimeRecorderDisplay"
        , url: URL_GET_BEFORE_GET_TIME_RECORDER_DISPLAY_INFO
        , data: vData
        , success: function (jsonData) {
            // エラー
            if (jsonData["errorInfo"]["isError"] === "1") {
                dfd.reject(jsonData["errorInfo"]["message"]);
                return;
            }

            // 従業員の存在
            if (jsonData["alertMessage"]["employee"] !== "") {
                dfd.reject(jsonData["alertMessage"]["employee"]);
                return;
            }

            // パスワード
            if (jsonData["alertMessage"]["password"] !== "") {
                dfd.reject(jsonData["alertMessage"]["password"]);
                return;
            }

            // 従業員選択日時
            $("#hidSelectedEmployeeDateTime").val(jsonData["selectedEmployeeDateTime"]);

            // 前日退勤打刻
            var $yesterday = $("#hidYesterday");
            var $today = $("#hidToday");
            var $tomorrow = $("#hidTomorrow");
            var $baseToday = $("#hidBaseToday");
            $yesterday.val(jsonData["kintaiMasterData"]["前日日付"]);
            $today.val(jsonData["kintaiMasterData"]["本日日付"]);
            $tomorrow.val(jsonData["kintaiMasterData"]["翌日日付"]);
            $baseToday.val(jsonData["kintaiMasterData"]["本日日付"]);
            if (jsonData["alertMessage"]["yesterday"] !== "") {
                if (confirm(jsonData["alertMessage"]["yesterday"]) === true) {
                    //日付を前日/日付ﾌﾗｸﾞを前日
                    //$("#hidToday").val(jsonData["kintaiMasterData"]["前日日付"]); TODO:要らない気がする※「hidToday」の使用次第では要るかも
                    $("#hidYesterdayFlg").val("1");
                } else {
                    //日付を本日/日付ﾌﾗｸﾞを本日
                    //$("#hidToday").val($("#hidBaseToday").val()); TODO:要らない気がする※「hidToday」の使用次第では要るかも
                    $("#hidYesterdayFlg").val("0");
                }
            } else {
                //アラートメッセージなし時(前日、当日勤怠実績無など)は、日付を本日/日付ﾌﾗｸﾞを本日
                $("#hidYesterdayFlg").val("0");
            }
            dfd.resolve();

        }
        , error: function () {
            //Ajaxエラー
            dfd.reject(getAspitMessage(CODE_DB_ERROR));
        }
    });

    return dfd.promise();
}

/**
 * 従業員のタイムレコーダー情報の取得
 * memo: ASP FROM asSearchJugyouin
 *
 * @param vData
 */
function asGetTimeRecorderData(vData) {

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asGetTimeRecorderDisplayJsonData"
        , url: URL_GET_TIME_RECORDER_DISPLAY_JSON_DATA
        , data: vData
        , success: function (jsonData) {
            // エラー
            if (jsonData["errorInfo"]["errorType"] === "1") {
                // エラー時にはアラート
                alert(jsonData["errorInfo"]["message"]);
                return;
            } else if (jsonData["errorInfo"]["errorType"] === "2") {
                // その他エラーは画面操作不可
                $("#unknownMessageLayer").removeClass("display-none");
                $(".critical-message").html(aspit.lfToBr(jsonData["errorInfo"]["message"]));
                return;
            } else if (jsonData["errorInfo"]["errorType"] === "3") {
                // 原因不明の表示用社員CDが空または不正な値で渡ってくるエラー回避用
                return;
            }

            // タイムレコーダー情報の反映
            rewriteTimeRecorderData(jsonData);

            // カウント詳細ボタン表示処理
            asToggleCountDetailButton(jsonData["existsCount"]);

            //サーバー時間再セット
            setServerTime(jsonData);
        }
        , error: function () {
            //Ajaxエラー
            alert(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            // 作業店舗外カウント打刻数確認フラグを立てる
            confirmCountDetail = true;

            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 従業員選択時の画面書き換え
 *
 * @param jsonData
 */
function rewriteTimeRecorderData(jsonData) {
    // 表示項目
    $("#employeeNameLabel").html(jsonData["displayData"]["employeeName"]);
    $("#timeInLabel").html(jsonData["displayData"]["timeIn"]);
    $("#timeOutLabel").html(jsonData["displayData"]["timeOut"]);
    $("#timeRestStartLabel").html(jsonData["displayData"]["timeRestStart"]);
    $("#timeRestEndLabel").html(jsonData["displayData"]["timeRestEnd"]);
    $("#timeStoreInLabel").html(jsonData["displayData"]["timeStoreIn"]);
    $("#timeStoreOutLabel").html(jsonData["displayData"]["timeStoreOut"]);
    $("#count1NumLabel").html(jsonData["displayData"]["count1"]);
    $("#count2NumLabel").html(jsonData["displayData"]["count2"]);
    $("#count3NumLabel").html(jsonData["displayData"]["count3"]);
    $("#bushoMoveNameLabel").html(jsonData["displayData"]["bushoName"]);
    $("#bushoMoveTimeLabel").html(jsonData["displayData"]["bushoTime"]);

    // 隠し項目
    $("#hidEmployeeCode").val(jsonData["displayData"]["employeeCode"]);
    $("#hidTimeIn").val(jsonData["displayData"]["timeIn"]);
    $("#hidTimeOut").val(jsonData["displayData"]["timeOut"]);
    $("#hidTimeRest1Start").val(jsonData["displayData"]["timeRest1Start"]);
    $("#hidTimeRest1End").val(jsonData["displayData"]["timeRest1End"]);
    $("#hidTimeRest2Start").val(jsonData["displayData"]["timeRest2Start"]);
    $("#hidTimeRest2End").val(jsonData["displayData"]["timeRest2End"]);
    $("#hidTimeRest3Start").val(jsonData["displayData"]["timeRest3Start"]);
    $("#hidTimeRest3End").val(jsonData["displayData"]["timeRest3End"]);
    $("#hidTimeRestDisplayStart").val(jsonData["displayData"]["timeRestStart"]);
    $("#hidTimeRestDisplayEnd").val(jsonData["displayData"]["timeRestEnd"]);
    $("#hidTimeStoreIn").val(jsonData["displayData"]["timeStoreIn"]);
    $("#hidCheckTimeStoreIn").val(jsonData["displayData"]["timeStoreInCheck"]);
    $("#hidTimeStoreOut").val(jsonData["displayData"]["timeStoreOut"]);
    $("#hidAlreadyCount1").val(jsonData["displayData"]["count1"]);
    $("#hidAlreadyCount2").val(jsonData["displayData"]["count2"]);
    $("#hidAlreadyCount3").val(jsonData["displayData"]["count3"]);
    $("#hidRoundTimeIn").val(jsonData["displayData"]["roundIn"]);
    $("#hidRoundTimeOut").val(jsonData["displayData"]["roundOut"]);
    $("#hidRoundTimeRest").val(jsonData["displayData"]["roundRest"]);
    $("#hidRoundTimeStoreIn").val(jsonData["displayData"]["roundStoreIn"]);
    $("#hidRoundTimeStoreOut").val(jsonData["displayData"]["roundStoreOut"]);
    $("#hidBushoName").val(jsonData["displayData"]["bushoName"]);
    $("#hidBushoCode").val(jsonData["displayData"]["bushoCode"]);
    var $notCriticalErrorMessage = $("#notCriticalErrorMessage");
    $notCriticalErrorMessage.html("");
    $notCriticalErrorMessage.hide();

    // 打刻情報隠し項目
    asResetHiddenDakokuInfo();

    // ボタン制御
    var $dakokuButtonIn = $("#dakokuButtonIn");
    var $dakokuButtonOut = $("#dakokuButtonOut");
    var $dakokuButtonStoreIn = $("#dakokuButtonStoreIn");
    var $dakokuButtonStoreOut = $("#dakokuButtonStoreOut");
    var $dakokuButtonRestStart = $("#dakokuButtonRestStart");
    var $dakokuButtonRestEnd = $("#dakokuButtonRestEnd");
    var $dakokuButtonRestMinute1 = $("#dakokuButtonRestMinute1");
    var $dakokuButtonRestMinute2 = $("#dakokuButtonRestMinute2");
    var $dakokuButtonBusho = $("#dakokuButtonBusho");
    $(".dakoku-button").prop("disabled", false);
    $dakokuButtonIn.prop("disabled", jsonData["displayData"]["buttonIn"] !== "");
    $dakokuButtonOut.prop("disabled", jsonData["displayData"]["buttonOut"] !== "");
    $dakokuButtonStoreIn.prop("disabled", jsonData["displayData"]["buttonStoreIn"] !== "");
    $dakokuButtonStoreOut.prop("disabled", jsonData["displayData"]["buttonStoreOut"] !== "");
    $dakokuButtonRestStart.prop("disabled", jsonData["displayData"]["buttonRestStart"] !== "");
    $dakokuButtonRestEnd.prop("disabled", jsonData["displayData"]["buttonRestEnd"] !== "");
    if (jsonData["displayData"]["buttonRestStart"] !== "" && jsonData["displayData"]["buttonRestEnd"] !== "") {
        $dakokuButtonRestMinute1.prop("disabled", jsonData["displayData"]["buttonRestMinute"] !== "");
        $dakokuButtonRestMinute2.prop("disabled", jsonData["displayData"]["buttonRestMinute"] !== "");
    }
    $dakokuButtonBusho.prop("disabled", jsonData["displayData"]["buttonBusho"] !== "");
    $(".dakoku-button-commit").prop("disabled", true);
    $("#commitWaitMessage").hide();

    // 打刻状況に応じてボタン色の情報を追加
    $(".not-recommend").removeClass("not-recommend");
    $dakokuButtonIn.addClass(jsonData["displayData"]["buttonInColor"]);
    $dakokuButtonOut.addClass(jsonData["displayData"]["buttonOutColor"]);
    $dakokuButtonStoreIn.addClass(jsonData["displayData"]["buttonStoreInColor"]);
    $dakokuButtonStoreOut.addClass(jsonData["displayData"]["buttonStoreOutColor"]);
    $dakokuButtonRestStart.addClass(jsonData["displayData"]["buttonRestStartColor"]);
    $dakokuButtonRestEnd.addClass(jsonData["displayData"]["buttonRestEndColor"]);
    if (jsonData["displayData"]["buttonRestStart"] !== "" && jsonData["displayData"]["buttonRestEnd"] !== "") {
        $dakokuButtonRestMinute1.addClass(jsonData["displayData"]["buttonRestMinuteColor"]);
        $dakokuButtonRestMinute2.addClass(jsonData["displayData"]["buttonRestMinuteColor"]);
    }

    // ボタン制御隠し項目
    $("#hidTimeInButtonDisplay").val(jsonData["displayData"]["buttonIn"]);
    $("#hidTimeOutButtonDisplay").val(jsonData["displayData"]["buttonOut"]);
    $("#hidTimeStoreInButtonDisplay").val(jsonData["displayData"]["buttonStoreIn"]);
    $("#hidTimeStoreOutButtonDisplay").val(jsonData["displayData"]["buttonStoreOut"]);
    $("#hidTimeRestStartButtonDisplay").val(jsonData["displayData"]["buttonRestStart"]);
    $("#hidTimeRestEndButtonDisplay").val(jsonData["displayData"]["buttonRestEnd"]);
    if (jsonData["displayData"]["buttonRestStart"] !== "" && jsonData["displayData"]["buttonRestEnd"] !== "") {
        $("#hidTimeRestMinute1ButtonDisplay").val(jsonData["displayData"]["buttonRestMinute"]);
        $("#hidTimeRestMinute2ButtonDisplay").val(jsonData["displayData"]["buttonRestMinute"]);
    }

    // ボタン色情報隠し項目
    $("#hidTimeInButtonDisplayColor").val(jsonData["displayData"]["buttonInColor"]);
    $("#hidTimeOutButtonDisplayColor").val(jsonData["displayData"]["buttonOutColor"]);
    $("#hidTimeStoreInButtonDisplayColor").val(jsonData["displayData"]["buttonStoreInColor"]);
    $("#hidTimeStoreOutButtonDisplayColor").val(jsonData["displayData"]["buttonStoreOutColor"]);
    $("#hidTimeRestStartButtonDisplayColor").val(jsonData["displayData"]["buttonRestStartColor"]);
    $("#hidTimeRestEndButtonDisplayColor").val(jsonData["displayData"]["buttonRestEndColor"]);
    if (jsonData["displayData"]["buttonRestStart"] !== "" && jsonData["displayData"]["buttonRestEnd"] !== "") {
        $("#hidTimeRestMinute1ButtonDisplayColor").val(jsonData["displayData"]["buttonRestMinuteColor"]);
        $("#hidTimeRestMinute2ButtonDisplayColor").val(jsonData["displayData"]["buttonRestMinuteColor"]);
    }

    // 部署移動情報の書き換え
    $("#hidBushoChangeKubun").val(jsonData["displayData"]["bushoUseMode"]);

    // 部署存在ﾌﾗｸﾞ
    isExistsBusho = (jsonData["existsBusho"] - 0 > 0);
    isConstExistsBusho = isExistsBusho;
}

/**
 * ソフトウェアキーボード入力イベント
 * @param $obj ボタンオブジェクト
 */
function asExecKeyboardEvent($obj) {
    var $softwareKeyboard = $("#softwareKeyboard");
    var $softwareKeyboardBottom = $("#softwareKeyboardBottom");
    var $inputKeyboardType = $("#inputKeyboardType");
    var type = $inputKeyboardType.val();

    if ($obj.hasClass("keyboard-close")) {
        // 閉じる
        $softwareKeyboard.addClass("display-none");
        $softwareKeyboardBottom.addClass("display-none");
        $inputKeyboardType.val("");
    } else if ($obj.hasClass("keyboard-search")) {
        // 検索
        if (type === KEYBOARD_RAISE_EMPLOYEE_CODE) {
            // 従業員検索
            if (!afValidInputEmployeeCode($("#inputEmployeeCode"))) {
                return false;
            }
            asAfterSelectedEmployee(aspit.getFormData($("#formTimeRecorder"), null, null));
        }
        $softwareKeyboard.addClass("display-none");
        $softwareKeyboardBottom.addClass("display-none");
        $inputKeyboardType.val("");
    } else {
        // 数値入力 or 削除
        if (type === "") {
            return false;
        }
        var $inputObj;

        // 入力先の指定
        if (type === KEYBOARD_RAISE_EMPLOYEE_CODE) {
            $inputObj = $("#inputEmployeeCode");
        }

        if ($obj.hasClass("keyboard-num")) {
            var text = $inputObj.val().toString();
            var val = $obj.data("num").toString();
            var addedText = text + "" + val;

            // 8文字以上入力不可
            if (addedText.length > 8) {
                return false;
            }

            // 数値入力
            $inputObj.val(addedText);
        } else if ($obj.hasClass("keyboard-clear")) {
            // 削除
            $inputObj.val("");
        }
    }
}

/**
 * カウント詳細ボタン表示切替処理<br>
 *
 * @param vToShow 表示する場合、true
 */
function asToggleCountDetailButton(vToShow) {
    let $commitButton = $("#dakokuCommitButton");
    let $countButton = $(".count-button");
    let $countDetailButton = $("#countDetailButton");

    if (vToShow) {
        // カウント詳細ボタンが非表示の場合、表示処理を行う
        if ($countDetailButton.is(":hidden")) {
            // 確定ボタンの高さを低くする
            $commitButton.removeClass("c-button--size_6");
            $commitButton.addClass("c-button--size_7");

            // カウントボタンの高さを低くする
            $countButton.removeClass("c-button--size_4");
            $countButton.addClass("c-button--size_8");

            $countDetailButton.show();
        }
    } else {
        // カウント詳細ボタンが表示されている場合、非表示処理を行う
        if ($countDetailButton.is(":visible")) {
            // 確定ボタンの高さをもとに戻す
            $commitButton.removeClass("c-button--size_7");
            $commitButton.addClass("c-button--size_6");

            // カウントボタンの高さをもとに戻す
            $countButton.removeClass("c-button--size_8");
            $countButton.addClass("c-button--size_4");

            $countDetailButton.hide();
        }
    }
}

/**
 * カウント情報をダイアログで表示<br>
 * 対象日に打刻を行った全てのカウントを店舗ごとに表示する<br>
 * カウント回数が "0回" の情報は表示しない<br>
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asAlertCountDetail(vData) {
    let dfd = $.Deferred();
    aspit.ajaxJSON({
        name: "asAlertCountDetail"
        , url: URL_GET_COUNT_DETAIL
        , data: vData
        , success: function (jsonData) {
            let xCountData = jsonData["countData"];
            // カウント情報が存在する場合に処理を行う
            if (xCountData.length > 0) {
                let xCountDetail = "";

                // カウントを行った店舗ごとに処理を行う
                xCountData.forEach(vCount => {
                    xCountDetail += `【${vCount["tenpoName"]}】\n`; // "【店舗名】"

                    // カウントが "0回" 以外のデータを抽出する
                    for (let xIndex = 1; xIndex <= 3; ++xIndex) {
                        if (vCount[`count_${xIndex}`] > 0) {
                            xCountDetail += `　『${vCount[`nameOfCount_${xIndex}`]}』　${vCount[`count_${xIndex}`]}回\n`; // "　『カウント名』　?回"
                        }
                    }
                });
                alert(xCountDetail);
                dfd.resolve();
            }
        }
        , error: () => dfd.reject()
    });
    return dfd.promise();
}

/**
 * カウント情報を確認ダイアログで表示<br>
 * 対象日に打刻を行った作業店舗以外のカウントを店舗ごとに表示する<br>
 * カウント回数が "0回" の情報は表示しない<br>
 *
 * 確認ダイアログで「はい」選択時、呼び出し元にtrueを返し、後続処理の続行を促す<br>
 * 確認ダイアログで「いいえ」選択時、呼び出し元にfalseを返し、処理中断を促す<br>
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function asConfirmCountDetail(vData) {
    let xCountData = [];
    let dfd = $.Deferred();
    aspit.ajaxJSON({
        name: "asConfirmCountDetail"
        , url: URL_GET_COUNT_DETAIL
        , data: vData
        , async: false
        , success: jsonData => {
            xCountData = jsonData["countData"];

            // カウント情報が存在する場合に処理を行う
            if (xCountData.length > 0) {
                let xCountDetail = "以下の店舗で既にカウント打刻がされています。\nこのままカウント打刻を行ってよろしいですか？\n";

                // カウントを行った店舗ごとに処理を行う
                xCountData.forEach(vCount => {
                    xCountDetail += `【${vCount["tenpoName"]}】\n`; // "【店舗名】"

                    // カウントが "0回" 以外のデータを抽出する
                    for (let xIndex = 1; xIndex <= 3; ++xIndex) {
                        if (vCount[`count_${xIndex}`] > 0) {
                            xCountDetail += `　『${vCount[`nameOfCount_${xIndex}`]}』　${vCount[`count_${xIndex}`]}回\n`; // "　『カウント名』　?回"
                        }
                    }
                });
                if (confirm(xCountDetail)) {
                    dfd.resolve(true);
                } else {
                    dfd.resolve(false);
                }
            } else {
                dfd.resolve(true);
            }
        }
        , complete: () => aspit.closeLoadingWait()
    });
    return dfd.promise();
}

//----- 打刻処理関数

/**
 * 打刻情報のセット
 *
 * @param $obj 押下ボタンオブジェクト
 */
function asOverwriteDakokuInfo($obj) {
    //モード
    var mode = $("#hidUseMode").val();
    //部署移動
    var bushoChangeKubun = $("#hidBushoChangeKubun").val();
    // 押された区分
    var dakokuKubun = $obj.data("dakoku").toString();
    // 押された数
    var count = 0;
    // 打刻時刻更新ﾌﾗｸﾞ
    var updateDakokuTime = true;
    // 更新対象の打刻区分
    var $hidDakokuKubun = $("#hidDakokuKubun");
    // 部署移動とセットの打刻か判定ﾌﾗｸﾞ
    var withBushoChangeFlg = false;

    // 既に更新対象打刻ありかつ直近打刻が部署移動＝部署移動とセットの打刻
    if ($hidDakokuKubun.val() !== "" &&
        $hidDakokuKubun.val() !== dakokuKubun &&
        dakokuKubun === DAKOKU_KUBUN_BUSHO
    ) {
        withBushoChangeFlg = true;
        // 打刻区分は変えない
        dakokuKubun = $hidDakokuKubun.val();
    }

    var $hidDakokuTime = $("#hidDakokuTime");
    var $hidNowDakokuKubun = $("#hidNowDakokuKubun");
    // 部署移動とセットの場合の部署選択時はチェックしない
    if (withBushoChangeFlg === false) {
        //変更チェック処理
        switch (dakokuKubun) {
            case DAKOKU_KUBUN_COUNT1:
            case DAKOKU_KUBUN_COUNT2:
            case DAKOKU_KUBUN_COUNT3:
                // カウント
                if ($hidDakokuTime.val() !== "") {
                    updateDakokuTime = false;
                }
                break;
            case DAKOKU_KUBUN_BUSHO:
                // 部署変更時は何もしない
                break;
            case DAKOKU_KUBUN_REST_START:
                //休憩開始・休憩終了・休憩支援
                if ($hidNowDakokuKubun.val() === DAKOKU_KUBUN_REST_START ||
                    $hidNowDakokuKubun.val() === DAKOKU_KUBUN_REST_MINUTE
                ) {
                    if (!confirm("時間を上書きしますが、よろしいですか？")) {
                        return false;
                    }
                }
                break;
            case DAKOKU_KUBUN_REST_END:
                if ($hidNowDakokuKubun.val() === DAKOKU_KUBUN_REST_END ||
                    $hidNowDakokuKubun.val() === DAKOKU_KUBUN_REST_MINUTE
                ) {
                    if (!confirm("時間を上書きしますが、よろしいですか？")) {
                        return false;
                    }
                }
                break;
            case DAKOKU_KUBUN_REST_MINUTE:
                //休憩開始・休憩終了・休憩支援
                if ($hidNowDakokuKubun.val() === DAKOKU_KUBUN_REST_START ||
                    $hidNowDakokuKubun.val() === DAKOKU_KUBUN_REST_END
                ) {
                    if (!confirm("時間を上書きしますが、よろしいですか？")) {
                        return false;
                    }
                }
                break;
            default:
                // 出勤・退勤・出店・退店
                if ($hidNowDakokuKubun.val() === dakokuKubun) {
                    if (!confirm("時間を上書きしますが、よろしいですか？")) {
                        return false;
                    }
                }
        }

        // 表示時刻/部署のリセット
        resetDakokuDisplay(dakokuKubun);
    }

    //現在打刻している区分をセット
    $hidNowDakokuKubun.val(dakokuKubun);

    // 打刻時間の取得
    var nowDateTime = new Date($("#hidServerNowTime").val());
    var second = nowDateTime.getSeconds();
    if ($("#hidSecRoundKubun").val() === "2" && second > 0) {
        // 　秒まるめ適用の場合は一分繰り上げ
        nowDateTime = new Date(nowDateTime.getTime() + 60000);
    }
    var year = nowDateTime.getFullYear();
    var month = nowDateTime.getMonth() + 1;
    var date = nowDateTime.getDate();
    var hour = nowDateTime.getHours();
    var minute = nowDateTime.getMinutes();
    var time = afRightPad("0" + hour, 2) + ":" + afRightPad("0" + minute, 2);
    var dakokuTime = year + "/" + afRightPad("0" + month, 2) + "/" + afRightPad("0" + date, 2) + " " +
        afRightPad("0" + hour, 2) + ":" + afRightPad("0" + minute, 2) + ":" + afRightPad("0" + second, 2);
    // 時間まるめ処理
    var roundTime = afRoundTime(time, dakokuKubun);

    // 表示用項目セット
    var addMinutes = 0;
    var minuteEndTime = "";
    var $hidChangeBushoCode = $("#hidChangeBushoCode");
    var selectedBushoCode = $hidChangeBushoCode.val();
    var $bushoMoveNameLabel = $("#bushoMoveNameLabel");
    var $bushoMoveTimeLabel = $("#bushoMoveTimeLabel");
    switch (dakokuKubun) {
        case DAKOKU_KUBUN_COUNT1:
        case DAKOKU_KUBUN_COUNT2:
        case DAKOKU_KUBUN_COUNT3:
            dakokuCount($obj, dakokuKubun);
            break;
        case DAKOKU_KUBUN_BUSHO:
            $bushoMoveNameLabel.text($obj.text());
            $bushoMoveTimeLabel.text(time);
            selectedBushoCode = $hidChangeBushoCode.val();
            isExistsBusho = true;
            break;
        case DAKOKU_KUBUN_REST_MINUTE:
            if (!withBushoChangeFlg) {
                count = ($obj.find(".dakoku-result-label").text() - 0) + 1;
                $obj.find(".dakoku-result-label").text(count);
                var restMin1 = $("#dakokuButtonRestMinute1CountLabel").text() - 0;
                var restMin2 = $("#dakokuButtonRestMinute2CountLabel").text() - 0;
                var restMinCount1 = $("#restMinuteLabel1").text() - 0;
                var restMinCount2 = $("#restMinuteLabel2").text() - 0;
                addMinutes = restMin1 * restMinCount1 + restMin2 * restMinCount2;
                minuteEndTime = afTimeAdd("n", addMinutes, dakokuTime);
                // noinspection JSDeprecatedSymbols 「substr」は非推奨だが書き換えはリスクがあるため警告抑止
                $("#timeRestStartLabel").text(dakokuTime.substr(11, 5));
                // noinspection JSDeprecatedSymbols 「substr」は非推奨だが書き換えはリスクがあるため警告抑止
                $("#timeRestEndLabel").text(minuteEndTime.substr(11, 5));
            }
            break;
        default:
            //○出勤・退勤・出店・退店・休憩開始・休憩終了・休憩支援○
            $obj.find(".dakoku-result-label").text(time);
    }

    // 部署移動とセットの場合
    if (withBushoChangeFlg === true) {
        // 部署変更
        $bushoMoveNameLabel.text($obj.text());
        $bushoMoveTimeLabel.text(time);
        selectedBushoCode = $hidChangeBushoCode.val();
        isExistsBusho = true;
    }

    //打刻日時・打刻区分・まるめ時刻のセット
    if (updateDakokuTime === true) {
        $hidDakokuKubun.val(dakokuKubun);
        $hidDakokuTime.val(dakokuTime);
        if (!withBushoChangeFlg) {
            $("#hidRoundTime").val(roundTime);
            $("#hidRestMinuteSumMinutes").val(addMinutes);
        }
        $hidChangeBushoCode.val(selectedBushoCode);
    }

    // ｶｳﾝﾄ打刻か否かで分岐
    if (dakokuKubun !== DAKOKU_KUBUN_COUNT1 &&
        dakokuKubun !== DAKOKU_KUBUN_COUNT2 &&
        dakokuKubun !== DAKOKU_KUBUN_COUNT3
    ) {
        // 部署移動/簡易モードの設定により分岐
        if (bushoChangeKubun === BUSHO_CHANGE_FORCE &&
            withBushoChangeFlg === false &&
            (dakokuKubun === DAKOKU_KUBUN_IN ||
                dakokuKubun === DAKOKU_KUBUN_STORE_IN ||
                dakokuKubun === DAKOKU_KUBUN_REST_END ||
                dakokuKubun === DAKOKU_KUBUN_REST_MINUTE)
        ) {
            //部署移動ありかつ特定打刻の場合、部署選択レイヤ表示
            asOpenView03Layer(aspit.getFormData($("#formTimeRecorder"), null, null));
        } else if (isExistsBusho === false) {
            //存在しない部署に所属している場合
            asOpenView03Layer(aspit.getFormData($("#formTimeRecorder"), null, null));
        } else {
            // 確定ボタンが基本タブ、部署レイヤにない場合、確定処理まで実行
            var dakokuButtonCommitNotExistFlag;
            if (mode === USE_MODE_BASIC) {
                //基本の場合、確定があるので、割愛
                dakokuButtonCommitNotExistFlag = false;
            } else {
                dakokuButtonCommitNotExistFlag = $("#simpleButtonTable .dakoku-button-commit").css("display") === undefined;
            }
            var bushoChangeActionButtonArea = $("#bushoChangeActionButtonArea");
            if (dakokuButtonCommitNotExistFlag &&
                (!$("#view03LayerContainer").is(":visible") || bushoChangeActionButtonArea.css("display") === "none")) {
                if (!afValidateBeforeCommit()) {
                    return;
                }
                asExecuteDakoku();
            }
        }
        if (mode === USE_MODE_SIMPLE_B) {
            if (!(bushoChangeKubun === BUSHO_CHANGE_OPTIONAL && dakokuKubun === DAKOKU_KUBUN_BUSHO)) {
                return;
            }
        }
    } else {
        if ((bushoChangeKubun === BUSHO_CHANGE_FORCE || bushoChangeKubun === BUSHO_CHANGE_OPTIONAL) &&
            isExistsBusho === false) {
            //部署移動あり、かつ、存在しない部署に所属している場合
            asOpenView03Layer(aspit.getFormData($("#formTimeRecorder"), null, null));
        }
    }

    // 確定ボタンの使用制御
    var $dakokuButtonCommit = $(".dakoku-button-commit");
    if ($dakokuButtonCommit.prop("disabled")) {
        $dakokuButtonCommit.prop("disabled", false);
        $("#commitWaitMessage").show();

        // 点滅処理
        if (!isCommitMessageBlink) {
            isCommitMessageBlink = true;
            asBlinkCommitMessage();
        }

    }
}

/**
 * カウント打刻処理
 *
 * @param $obj 押下ボタンオブジェクト
 * @param dakokuKubun 打刻区分
 */
function dakokuCount($obj, dakokuKubun) {
    if (dakokuKubun === DAKOKU_KUBUN_BUSHO) {
        return false;
    }

    // 表示用項目セット
    let $hidAlreadyCount;
    let $hidCount;

    switch (dakokuKubun) {
        case DAKOKU_KUBUN_COUNT1:
            $hidAlreadyCount = $("#hidAlreadyCount1");
            $hidCount = $("#hidCount1");
            break;
        case DAKOKU_KUBUN_COUNT2:
            $hidAlreadyCount = $("#hidAlreadyCount2");
            $hidCount = $("#hidCount2");
            break;
        case DAKOKU_KUBUN_COUNT3:
            $hidAlreadyCount = $("#hidAlreadyCount3");
            $hidCount = $("#hidCount3");
            break;
    }

    // 押された数
    let count = $hidCount.val() - 0 + 1;
    // 押された数（既存と合算した数）
    let countSum = count + ($hidAlreadyCount.val() - 0);
    if (countSum > 99) {
        alert("カウントの最大値は99です");
        return;
    }
    $obj.find(".dakoku-result-label").text(($obj.find(".dakoku-result-label").text() - 0) + 1);
    $hidCount.val(count);
}

/**
 * 表示時刻/部署のリセット
 *
 * @param dakokuKubun 打刻区分
 */
function resetDakokuDisplay(dakokuKubun) {
    //値のリセット
    if (dakokuKubun !== DAKOKU_KUBUN_COUNT1 &&
        dakokuKubun !== DAKOKU_KUBUN_COUNT2 &&
        dakokuKubun !== DAKOKU_KUBUN_COUNT3
    ) {
        $("#timeInLabel").text($("#hidTimeIn").val());
        $("#timeOutLabel").text($("#hidTimeOut").val());
        $("#timeStoreInLabel").text($("#hidTimeStoreIn").val());
        $("#timeStoreOutLabel").text($("#hidTimeStoreOut").val());

        var $hidTimeRest1Start = $("#hidTimeRest1Start");
        var $hidTimeRest1End = $("#hidTimeRest1End");
        var $hidTimeRest2Start = $("#hidTimeRest2Start");
        var $hidTimeRest2End = $("#hidTimeRest2End");
        var $hidTimeRest3Start = $("#hidTimeRest3Start");
        var $hidTimeRest3End = $("#hidTimeRest3End");
        if ($hidTimeRest3Start.val() !== "" || $hidTimeRest3End.val() !== "") {
            $("#timeRestStartLabel").text($hidTimeRest3Start.val());
            $("#timeRestEndLabel").text($hidTimeRest3End.val());
        } else if ($hidTimeRest2Start.val() !== "" || $hidTimeRest2End.val() !== "") {
            $("#timeRestStartLabel").text($hidTimeRest2Start.val());
            $("#timeRestEndLabel").text($hidTimeRest2End.val());
        } else {
            $("#timeRestStartLabel").text($hidTimeRest1Start.val());
            $("#timeRestEndLabel").text($hidTimeRest1End.val());
        }

        if (dakokuKubun !== DAKOKU_KUBUN_REST_MINUTE) {
            $("#restMinuteLabel1").text("");
            $("#restMinuteLabel2").text("");
        }
    }
}

/**
 * 打刻処理
 *
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function asExecuteDakoku() {
    // 入力チェック
    if (!afValidateBeforeCommit()) {
        return;
    }

    // GPSチェック
    if (!afValidGpsArea()) {
        return false;
    }

    switch (PERSONAL_AUTH_METHOD_FLG) {
        case FACE:
        case ALWAYS_FACE:
            aspit.ajaxJSON({
                name: "asExecuteDakoku"
                , url: URL_GET_TIMESTAMP
                , data: aspit.getFormData()
                , success: function (jsonData) { // 正常系処理
                    if (jsonData.timeStamp <= faceLimitTimeStamp) {
                        //更新実行
                        asUpdateDakokuData(aspit.getFormData($("#formTimeRecorder"), null, null), 0);
                    } else {
                        alert("認証から120秒以上が経過しました。再度認証し直してください。");
                        // 従業員情報・ボタン情報・打刻情報リセット
                        asResetEmployeeInfo(false);
                        asResetButtonInfo();
                        asResetHiddenDakokuInfo();
                    }
                }
            });
            break;
        default:
            //更新実行
            asUpdateDakokuData(aspit.getFormData($("#formTimeRecorder"), null, null), 0);
            break;
    }
    // カウント詳細ボタンを非表示する
    asToggleCountDetailButton(false);
}

/**
 * 打刻情報更新実行処理
 *
 * @param {array} vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param {number} vRetryCount リトライ回数
 * @param {number} vStep リトライ回数
 */
function asUpdateDakokuData(vData, vRetryCount, vStep) {
    let xIsRetryable = false;
    let xData = [...vData];
    if (vStep) {
        xData.push({"name": "step", "value": vStep});
    } else {
        xData.push({"name": "step", "value": 0});
    }
    xData.push({"name": "retryCount", "value": vRetryCount});
    xData.push({"name": "remainingRetry", "value": (vRetryCount < RETRY_MAX_COUNT ? 1 : 0)});

    //処理待ち画像表示
    aspit.openLoadingWait();

    // ボタン非活性化（確定ボタン押下時点でボタンは押下不可）
    $(".dakoku-button-commit").prop("disabled", true);
    $(".dakoku-button").prop("disabled", true);

    //点滅解除
    isCommitMessageBlink = false;

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateDakokuData"
        , url: URL_UPDATE_DAKOKU_DATA
        , data: xData
        , success: function (jsonData) { // 正常系処理
            //TODO: ココカラ改修版・↓の判断は後日無くす
            if (jsonData.hasOwnProperty("resultData")) {
                //改修版ロジックを使う
                const message = jsonData["resultData"]["resultMessage"];
                switch (jsonData["resultData"]["resultCode"]) {
                    case 0:
                        //打刻成功
                        if (jsonData["resultData"]["exeKicked"]) {
                            //人件費計算処理呼び出し後
                            asLoadCommonFunctionKintaiBatch(jsonData);
                            // 部署存在ﾌﾗｸﾞのリセット
                            isExistsBusho = false;
                        } else {
                            //人件費計算処理呼び出し無し（退勤無し）

                            //画面リセット
                            asLoadCommonFunctionKintaiBatch_Success();

                            //サーバー時間再セット
                            setServerTime(jsonData);

                            //処理待ち画像非表示化
                            aspit.closeLoadingWait();
                        }
                        break;
                    case 1:
                    case 2:
                    case 3:
                    case 4:
                        //致命的エラー：画面操作不可にする
                        $("#unknownMessageLayer").removeClass("display-none");
                        $(".critical-message").html(aspit.lfToBr(message));
                        //処理待ち画像非表示化
                        aspit.closeLoadingWait();
                        break;
                    default:
                        if (jsonData["resultData"]["step"] - 0 < 999 && vRetryCount < RETRY_MAX_COUNT) {
                            //エラー・リトライ可
                            xIsRetryable = true;
                            let xRetryCount = vRetryCount + 1;
                            if (vStep < jsonData["resultData"]["step"]) {
                                //進捗あり→リトライカウントをリセット
                                xRetryCount = 1;
                            }
                            asUpdateDakokuData(vData, xRetryCount, jsonData["resultData"]["step"]);
                        } else {
                            //エラー・リトライ不可

                            //TODO: 複数回打刻検出パターンの処置を要検討

                            //画面リセット
                            asLoadCommonFunctionKintaiBatch_Success();
                            if (message) {
                                const $notCriticalErrorMessage = $("#notCriticalErrorMessage");
                                $notCriticalErrorMessage.html(aspit.lfToBr(message));
                                $notCriticalErrorMessage.show();
                            }
                            //処理待ち画像非表示化
                            aspit.closeLoadingWait();
                        }
                        break;
                }
                return;
            }
            //TODO: ココマデ改修版・▼▼▼改修前▼▼▼
            if (jsonData["commandErrorExists"] && vRetryCount < RETRY_MAX_COUNT) {
                //リトライ
                xIsRetryable = true;
                asUpdateDakokuData(vData, vRetryCount + 1);
            } else {
                if (jsonData["errorInfo"]["errorType"] === "1") {
                    //エラーメッセージが出るが、操作可能

                    //画面リセット
                    asLoadCommonFunctionKintaiBatch_Success();
                    var $notCriticalErrorMessage = $("#notCriticalErrorMessage");
                    if (jsonData["errorInfo"]["message"]) {
                        $notCriticalErrorMessage.html(aspit.lfToBr(jsonData["errorInfo"]["message"]));
                        $notCriticalErrorMessage.show();
                    }

                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                } else if (jsonData["errorInfo"]["errorType"] === "2") {
                    //エラーメッセージが出て、操作不可能

                    // その他エラーは画面操作不可
                    $("#unknownMessageLayer").removeClass("display-none");
                    $(".critical-message").html(aspit.lfToBr(jsonData["errorInfo"]["message"]));
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();

                } else if (jsonData["errorInfo"]["errorType"] === "3") {
                    //複数回打刻の場合、画面変化なし

                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                } else if (jsonData["errorInfo"]["errorType"] === "9") {
                    //エラーメッセージは出ず、操作可能、画面は初期化

                    //画面リセット
                    asLoadCommonFunctionKintaiBatch_Success();

                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                } else if (jsonData["isUpdateKintai"] === "1") {
                    //エラーなしかつ勤怠共通バッチを起動(退勤あり)

                    // 人件費の更新がある場合
                    asLoadCommonFunctionKintaiBatch(jsonData);

                    // 部署存在ﾌﾗｸﾞのリセット
                    isExistsBusho = false;

                } else {
                    //エラーなしかつ勤怠共通バッチを起動なし(退勤なし)

                    //画面リセット
                    asLoadCommonFunctionKintaiBatch_Success();

                    //サーバー時間再セット
                    setServerTime(jsonData);

                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                }
            }
        }
        , error: function () { // Ajaxエラー時処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
        , complete: function () {
            if (!xIsRetryable) {
                // 処理後は画面情報はリセットする
                // 従業員情報リセット
                asResetEmployeeInfo(true);

                // ボタン情報リセット
                asResetButtonInfo();

                // 打刻情報リセット
                asResetHiddenDakokuInfo();

                // タイムレコーダーメッセージ読み込み
                asGetTimeRecorderMessageList(aspit.getFormData($("#formTimeRecorder"), null, null));
            }
        }
    });
}

/**
 * 勤怠共通バッチとの非同期通信。
 *
 * @param vJsonData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function asLoadCommonFunctionKintaiBatch(vJsonData) {

    var xMergeData = [
        {"name": "shoriId", "value": vJsonData.shoriId}
        , {"name": "batchId", "value": vJsonData.batchId}
    ];

    window.setTimeout(function () {
        //2000ミリ秒後にチェック処理実行
        var xData = aspit.getFormData(null, xMergeData, null);
        var xParameterMap = {
            name: "asLoadCommonFunctionKintaiBatch"
            , url: URL_UPDATE_DAKOKU_CHECK
            , interval: 2000
            , data: xData
            , success: asLoadCommonFunctionKintaiBatch_Success
            , error: asLoadCommonFunctionKintaiBatch_Failed
        };
        //Batch終了確認関数
        Aspit.prototype.waitProcessing(xParameterMap, 5000);
    }, 2000);
}

/**
 * asLoadCommonFunctionKintaiBatchの成功時処理。
 *
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function asLoadCommonFunctionKintaiBatch_Success() {
    // 従業員情報リセット
    asResetEmployeeInfo(true);

    // ボタン情報リセット
    asResetButtonInfo();

    // 打刻情報リセット
    asResetHiddenDakokuInfo();

    // 基本タブを表示
    if ($("#hidUseMode").val() === USE_MODE_BASIC) {
        asOnClickTab($("#basicTab"));
    } else {
        asOnClickTab($("#simpleTab"));
    }
    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * asLoadCommonFunctionKintaiBatchの失敗時処理。
 *
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function asLoadCommonFunctionKintaiBatch_Failed() {
    //メッセージ表示
    alert(getAspitMessage(CODE_DB_ERROR));

    // 退勤打刻失敗時はボタン非活性とする
    if ($("#hidDakokuKubun").val() === DAKOKU_KUBUN_OUT) {
        $("#dakokuButtonOut").prop("disabled", true);
    }

    //処理待ち画像非表示化
    aspit.closeLoadingWait();
}

/**
 * 打刻確定前チェック処理
 *
 * @returns {boolean}
 */
function afValidateBeforeCommit() {
    var ret = true;
    var $hidDakokuKubun = $("#hidDakokuKubun");

    // 入退店時刻チェック
    if ($("#hidTimeStoreIn").val() !== "") {
        if ($hidDakokuKubun.val() === DAKOKU_KUBUN_OUT) {
            var storeInTime = $("#hidCheckTimeStoreIn").val();
            var storeOutTime = $("#hidDakokuTime").val();
            // noinspection JSDeprecatedSymbols 「substr」は非推奨だが書き換えはリスクがあるため警告抑止
            storeOutTime = storeOutTime.substr(0, 10);
            storeOutTime = storeOutTime + " " + $("#hidRoundTime").val();
            if (storeInTime > storeOutTime) {
                //入店時間 > 退店時間の場合
                alert("時刻のまるめにより、開始終了時刻が逆転しています。");
                return false;
            }
        }

    }

    // 企業CD
    var kigyoCode = $("#hidKigyoCode").val();
    if (!aspit.isValidNumeric(kigyoCode)) {
        ret = false;
    }
    if (!aspit.isValidMaxLength(kigyoCode, 8)) {
        ret = false;
    }
    if (kigyoCode - 0 === 0) {
        ret = false;
    }

    // 店舗CD
    var tenpoCode = $("#hidTenpoCode").val();
    if (!aspit.isValidNumeric(tenpoCode)) {
        ret = false;
    }
    if (!aspit.isValidMaxLength(tenpoCode, 4)) {
        ret = false;
    }
    if (tenpoCode - 0 === 0) {
        ret = false;
    }

    // 本日日付
    var today = $("#hidToday").val();
    if (today === "") {
        ret = false;
    }
    var tmpDayArray = today.split("/");
    if (!aspit.isValidDate(tmpDayArray[0], tmpDayArray[1], tmpDayArray[2])) {
        ret = false;
    }

    // 社員CD
    var employeeCode = $("#hidEmployeeCode").val();
    if (!aspit.isValidNumeric(employeeCode)) {
        ret = false;
    }
    if (!aspit.isValidMaxLength(employeeCode, 9)) {
        ret = false;
    }
    if (employeeCode - 0 === 0) {
        ret = false;
    }

    // 打刻区分
    var dakokuKubun = $hidDakokuKubun.val();
    if (!aspit.isValidNumeric(dakokuKubun)) {
        ret = false;
    }
    if (!aspit.isValidMaxLength(dakokuKubun, 2)) {
        ret = false;
    }

    if (ret === false) {
        alert("従業員情報または打刻情報が不正です。\nもう一度従業員検索からやり直してください。");
        return false;
    }

    return true;
}

//----- 入力リセット処理関数

/**
 * 入力リセットボタン処理
 *
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function asResetInput() {
    // ボタン制御
    var $dakokuButtonIn = $("#dakokuButtonIn");
    var $dakokuButtonOut = $("#dakokuButtonOut");
    var $dakokuButtonStoreIn = $("#dakokuButtonStoreIn");
    var $dakokuButtonStoreOut = $("#dakokuButtonStoreOut");
    var $dakokuButtonRestStart = $("#dakokuButtonRestStart");
    var $dakokuButtonRestEnd = $("#dakokuButtonRestEnd");
    var $dakokuButtonRestMinute1 = $("#dakokuButtonRestMinute1");
    var $dakokuButtonRestMinute2 = $("#dakokuButtonRestMinute2");

    $dakokuButtonIn.prop("disabled", $("#hidTimeInButtonDisplay").val() !== "");
    $dakokuButtonOut.prop("disabled", $("#hidTimeOutButtonDisplay").val() !== "");
    $dakokuButtonStoreIn.prop("disabled", $("#hidTimeStoreInButtonDisplay").val() !== "");
    $dakokuButtonStoreOut.prop("disabled", $("#hidTimeStoreOutButtonDisplay").val() !== "");
    $dakokuButtonRestStart.prop("disabled", $("#hidTimeRestStartButtonDisplay").val() !== "");
    $dakokuButtonRestEnd.prop("disabled", $("#hidTimeRestEndButtonDisplay").val() !== "");
    $dakokuButtonRestMinute1.prop("disabled", $("#hidTimeRestMinute1ButtonDisplay").val() !== "");
    $dakokuButtonRestMinute2.prop("disabled", $("#hidTimeRestMinute2ButtonDisplay").val() !== "");
    $(".dakoku-button-commit").prop("disabled", true);
    $("#commitWaitMessage").hide();

    // 打刻状況に応じてボタン色の情報を追加
    $(".not-recommend").removeClass("not-recommend");
    $dakokuButtonIn.addClass($("#hidTimeInButtonDisplayColor").val());
    $dakokuButtonOut.addClass($("#hidTimeOutButtonDisplayColor").val());
    $dakokuButtonStoreIn.addClass($("#hidTimeStoreInButtonDisplayColor").val());
    $dakokuButtonStoreOut.addClass($("#hidTimeStoreOutButtonDisplayColor").val());
    $dakokuButtonRestStart.addClass($("#hidTimeRestStartButtonDisplayColor").val());
    $dakokuButtonRestStart.addClass($("#hidTimeRestEndButtonDisplayColor").val());
    $dakokuButtonRestMinute1.addClass($("#hidTimeRestMinute1ButtonDisplayColor").val());
    $dakokuButtonRestMinute2.addClass($("#hidTimeRestMinute2ButtonDisplayColor").val());

    // ボタンラベル
    $("#timeInLabel").html($("#hidTimeIn").val());
    $("#timeOutLabel").html($("#hidTimeOut").val());
    $("#timeRestStartLabel").html($("#hidTimeRestDisplayStart").val());
    $("#timeRestEndLabel").html($("#hidTimeRestDisplayEnd").val());
    $("#restMinuteLabel1").html("");
    $("#restMinuteLabel2").html("");
    $("#timeStoreInLabel").html($("#hidTimeStoreIn").val());
    $("#timeStoreOutLabel").html($("#hidTimeStoreOut").val());
    $("#count1NumLabel").html($("#hidAlreadyCount1").val());
    $("#count2NumLabel").html($("#hidAlreadyCount2").val());
    $("#count3NumLabel").html($("#hidAlreadyCount3").val());

    $("#bushoMoveNameLabel").text($("#hidBushoName").val());
    $("#bushoMoveTimeLabel").text("");

    // 隠し項目
    asResetHiddenDakokuInfo();

    // 部署存在ﾌﾗｸﾞのリセット（従業員選択時の値でリセット）
    isExistsBusho = isConstExistsBusho;
}

/**
 * 従業員情報をリセットする
 *
 * @param vClearInput 従業員CD、ﾊﾟｽﾜｰﾄﾞの入力をクリアするか否か
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function asResetEmployeeInfo(vClearInput) {
    // 従業員基本情報
    $("#employeeNameLabel").html("");
    if (vClearInput) {
        $("#inputEmployeeCode").val("");
        $("#inputEmployeePassword").val("");
    }
    $("#hidEmployeeCode").val("");
    $("#bushoMoveNameLabel").html("");
    $("#bushoMoveTimeLabel").html("");

    // 隠し項目（日時情報）
    //$("#hidToday").val($("#hidBaseToday").val()); TODO:要らない気がする
    $("#hidYesterdayFlg").val("0");

    // 隠し項目（打刻時刻情報）
    $("#hidTimeIn").val("");
    $("#hidTimeOut").val("");
    $("#hidTimeStoreIn").val("");
    $("#hidTimeStoreOut").val("");
    $("#hidCheckTimeStoreIn").val("");
    $("#hidTimeRest1Start").val("");
    $("#hidTimeRest1End").val("");
    $("#hidTimeRest2Start").val("");
    $("#hidTimeRest2End").val("");
    $("#hidTimeRest3Start").val("");
    $("#hidTimeRest3End").val("");
    $("#hidTimeRestDisplayStart").val("");
    $("#hidTimeRestDisplayEnd").val("");
    $("#hidAlreadyCount1").val("");
    $("#hidAlreadyCount2").val("");
    $("#hidAlreadyCount3").val("");
    $("#hidBushoName").val("");
    $("#hidBushoCode").val("");

    // 部署存在ﾌﾗｸﾞのリセット
    isExistsBusho = false;
}

/**
 * ボタン情報をリセットする
 *
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function asResetButtonInfo() {
    //隠し項目
    $("#hidTimeInButtonDisplay").val("");
    $("#hidTimeOutButtonDisplay").val("");
    $("#hidTimeStoreInButtonDisplay").val("");
    $("#hidTimeStoreOutButtonDisplay").val("");
    $("#hidTimeRestStartButtonDisplay").val("");
    $("#hidTimeRestEndButtonDisplay").val("");
    $("#hidTimeRestMinute1ButtonDisplay").val("");
    $("#hidTimeRestMinute2ButtonDisplay").val("");

    // 打刻ボタン色情報
    $(".not-recommend").removeClass("not-recommend");

    //非活性化
    $(".dakoku-button").prop("disabled", true);

    // 確定ボタンラベル処理
    $("#commitWaitMessage").hide();
    isCommitMessageBlink = false;

    //ラベル削除
    $(".dakoku-result-label").html("");
}

/**
 * 隠し項目の打刻情報をリセットする
 *
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function asResetHiddenDakokuInfo() {
    $("#hidNowDakokuKubun").val("");
    $("#hidDakokuTime").val("");
    $("#hidDakokuKubun").val("");
    $("#hidRoundTime").val("");
    $("#hidCount1").val("0");
    $("#hidCount2").val("0");
    $("#hidCount3").val("0");
    $("#hidRestMinuteSumMinutes").val("0");
    $("#hidChangeBushoCode").val($("#hidBushoCode").val());
}


//----- 従業員一覧レイヤ

/**
 * 従業員一覧レイヤ
 * レイヤ表示
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function asOpenView02Layer(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();

    //明細Div・コマンドボタン・レイヤラッパーをクリア
    $("#resultContainer").empty().hide();
    $("#commandUpdate").addClass("display-none");
    $("#layerLevel1Container").empty();

    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "asOpenView02Layer"
        , url: URL_LOAD_VIEW02
        , data: vData
        , success: function (responseText, textStatus, jqXHR) {
            if (jqXHR.responseText.indexOf("__ASPIT_NO_EMPLOYEE_MASTER_ERROR__") > 0) {
                // その他エラーは画面操作不可
                $("#unknownMessageLayer").removeClass("display-none");
                $(".critical-message").html("マスタが変更されましたので、画面再表示を行ってください。");
            } else {
                aspit.openLayer(xLayerLevel, 40, 30);
                asInitialize_View02();
            }
        }
        , error: function () {
            // Ajaxエラー
            alert(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 従業員一覧レイヤ
 * 初期化処理
 *
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function asInitialize_View02() {
    // レイヤサイズ調整
    var $layerLevel1Background = $("#layerLevel1Background");
    var $layerLevel1Container = $("#layerLevel1Container");
    var $view02LayerContainer = $("#view02LayerContainer");
    $view02LayerContainer.height(450);
    $view02LayerContainer.width($(window).width() * 0.9);

    // 背景色調整
    $layerLevel1Container.css("background-color", "#DDDDDD");
    $view02LayerContainer.css("background-color", "#DDDDDD");

    // 位置調整
    $layerLevel1Container.css("padding-left", 0);
    $layerLevel1Container.css("padding-right", 0);
    $layerLevel1Background.width($("body").width());
}

/**
 * 従業員一覧レイヤ
 * 従業員リスト再取得
 *
 * @param vData
 */
function asGetEmployeeJsonList(vData) {
    //処理待ち画像表示
    aspit.openLoadingWait();

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asGetEmployeeListJson"
        , url: URL_GET_EMPLOYEE_JSON_LIST
        , data: vData
        , success: function (jsonData) {
            if (jsonData["errorInfo"]["errorType"] === "1") {
                // エラー時にはアラート
                alert(jsonData["errorInfo"]["message"]);
                return;
            } else if (jsonData["errorInfo"]["errorType"] === "2") {
                // その他エラーは画面操作不可
                $("#unknownMessageLayer").removeClass("display-none");
                $(".critical-message").html(aspit.lfToBr(jsonData["errorInfo"]["message"]));
                return;
            }

            // 従業員情報書き換え
            rewriteEmployeeList(jsonData);
        }
        , error: function () {
            // Ajaxエラー
            alert(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 従業員一覧レイヤ
 * 従業員リスト再描画
 *
 * @param jsonData 従業員一覧Jsonデータ
 */
function rewriteEmployeeList(jsonData) {
    var $employeeTable = $("#employeeTable");
    var employeeList = jsonData["employeeList"];

    $employeeTable.empty();
    if (employeeList.length > 0) {
        for (var idx = 0; idx < employeeList.length; idx++) {
            var shainCode = employeeList[idx]["employeeCode"];
            var employeeCode = employeeList[idx]["displayEmployeeCode"];
            var employeeName = employeeList[idx]["name"];
            var $spanCode = $("<span class='c-member-list_number'></span>");
            var $spanName = $("<span class='c-member-list_name'></span>");
            $spanCode.text(employeeCode);
            $spanName.text(employeeName);
            var $spanCell = $("<span class='c-member-list_cell'></span>");
            $spanCell.append($spanCode);
            $spanCell.append($spanName);
            var $spanCells = $("<span class='c-member-list_cells'></span>");
            $spanCells.append($spanCell);
            var $button = $("<button type='button' class='c-member-list_box employee-table-button'></button>");
            $button.attr("data-name", employeeName);
            $button.attr("data-code", shainCode);
            $button.append($spanCells);
            var $li = $("<li class='c-member-list_item'></li>");
            $li.append($button);
            $employeeTable.append($li);
        }
    }

}


//----- 部署選択レイヤ

/**
 * 部署選択レイヤ
 * レイヤ表示
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function asOpenView03Layer(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();

    //明細Div・コマンドボタン・レイヤラッパーをクリア
    $("#resultContainer").empty().hide();
    $("#commandUpdate").addClass("display-none");
    $("#layerLevel1Container").empty();

    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "asOpenView03Layer"
        , url: URL_LOAD_VIEW03
        , data: vData
        , success: function () {
            aspit.openLayer(xLayerLevel);
            asInitialize_View03();
        }
        , error: function () {
            // Ajaxエラー
            alert(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 部署選択レイヤ
 * 初期化処理
 *
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function asInitialize_View03() {
    var $layerLevel1Background = $("#layerLevel1Background");
    var $layerLevel1Container = $("#layerLevel1Container");
    var $view03LayerContainer = $("#view03LayerContainer");

    // 背景色調整
    $layerLevel1Container.css("background-color", "#DDDDDD");
    $view03LayerContainer.css("background-color", "#DDDDDD");

    // 表示位置調整
    $layerLevel1Container.css("top", "20%");
    $layerLevel1Container.css("left", "50%");
    $layerLevel1Background.width($("body").width());

    // 簡易B（確定ボタンなし）＆部署移動（任意）の場合以外は選択ボタン非表示
    var $hidUseMode = $("#hidUseMode");
    if (!($hidUseMode.val() === USE_MODE_SIMPLE_B && $("#hidBushoChangeKubun").val() === BUSHO_CHANGE_OPTIONAL)) {
        $("#bushoChangeActionButtonArea").hide();
    } else {
        var hidBushoFlag = $("#hidBushoLayerContinueFlag");
        hidBushoFlag.val("0");
    }

}


//----- パスワード変更レイヤ

/**
 * パスワード変更レイヤ
 * レイヤ表示前チェック
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function afCheckView04LayerDisplay(vData) {
    var dfd = new $.Deferred();

    aspit.openLoadingWait();
    //明細Div・コマンドボタン・レイヤラッパーをクリア
    $("#resultContainer").empty().hide();
    $("#commandUpdate").addClass("display-none");

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "afCheckView04LayerDisplay"
        , url: URL_GET_BEFORE_LOAD_VIEW04
        , data: vData
        , success: function (jsonData) {
            if (jsonData["errorInfo"]["isError"] === "1") {
                dfd.reject(jsonData["errorInfo"]["message"]);
                return;
            }
            dfd.resolve();

        }
        , error: function () {
            //Ajaxエラー
            dfd.reject(getAspitMessage(CODE_DB_ERROR));
        }
    });

    return dfd.promise();
}

/**
 * パスワード変更レイヤ
 * レイヤ表示
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @param vLayerLevel レイヤ層
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function asOpenView04Layer(vData, vLayerLevel) {
    // GPSチェック
    if (!afValidGpsArea()) {
        return false;
    }

    //処理待ち画像表示
    aspit.openLoadingWait();

    //明細Div・コマンドボタン・レイヤラッパーをクリア
    $("#resultContainer").empty().hide();
    $("#commandUpdate").addClass("display-none");
    $("#layerLevel" + vLayerLevel + "Container").empty();

    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel" + vLayerLevel + "Container"
        , name: "asOpenView04Layer"
        , url: URL_LOAD_VIEW04
        , data: vData
        , success: function () {
            aspit.openLayer(vLayerLevel);

            // レイアウト調整
            asInitialize_View04(vLayerLevel);
        }
        , error: function () {
            //Ajaxエラー
            alert(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * パスワード変更レイヤ
 * 初期化処理
 * @param vLayerLevel レイヤ層
 v *
 */
function asInitialize_View04(vLayerLevel) {
    var $layerLevelBackground = $("#layerLevel" + vLayerLevel + "Background");
    var $layerLevelContainer = $("#layerLevel" + vLayerLevel + "Container");
    var $view04LayerContainer = $("#view04LayerContainer");

    // レイヤレベル保持
    $("hidView04LayerLevel").val(vLayerLevel);

    // 閉じるボタン制御
    $("#actionCloseLayer").removeClass("layer-closer-1").addClass("layer-closer-" + vLayerLevel);

    // 背景色調整
    $layerLevelContainer.css("background-color", "#DDDDDD");
    $view04LayerContainer.css("background-color", "#DDDDDD");

    // 表示位置調整
    $layerLevelContainer.css("top", "20%");
    $layerLevelContainer.css("left", "50%");
    $layerLevelBackground.width($("body").width());
}

/**
 * パスワード変更レイヤ
 * パスワード変更処理
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function asUpdatePassword(vData) {
    // 入力チェック
    if ($("#hidView04ActionMode").val() === ACTION_UPDATE) {
        if (!afValidInputPassword()) {
            return false;
        }
    }
    // GPSチェック
    if (!afValidGpsArea()) {
        return false;
    }

    //処理待ち画像表示
    aspit.openLoadingWait();

    //レイヤ明細Divを非表示
    $("#view04Meisai").hide();

    //メッセージをクリア
    asHideView04Message();
    $(".view04-message").hide();
    $(".view04-button").hide();

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdatePassword"
        , url: URL_UPDATE_PASSWORD
        , data: vData
        , success: function (jsonData) {
            if (jsonData["errorInfo"]["errorType"] === "1") {
                // エラー時にはアラート
                asShowView04Message(jsonData["errorInfo"]["message"]);
                $("#view04Meisai").show();
                $(".view04-button").show();
                return;
            } else if (jsonData["errorInfo"]["errorType"] === "2") {
                // その他エラーは画面操作不可
                $("#unknownMessageLayer").removeClass("display-none");
                $(".critical-message").html(aspit.lfToBr(jsonData["errorInfo"]["message"]));
                return;
            }
            // 更新完了メッセージのみ表示
            asShowView04Message(jsonData["resultMessage"]);
        }
        , error: function () {
            //Ajaxエラー
            asShowView04Message(getAspitMessage(CODE_DB_ERROR));
            $("#view04Meisai").show();
            $(".view04-button").show();
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * パスワード変更レイヤ
 * パスワード変更入力チェック
 *
 * @returns {boolean}
 */
function afValidInputPassword() {
    var $password = $("#inputChangePassword");
    var $validPassword = $("#inputChangePasswordValid");

    // 必須チェック
    if ($password.val().length === 0) {
        alert("新しいパスワードを入力してください");
        $password.focus();
        return false;
    }
    if ($validPassword.val().length === 0) {
        alert("確認のため、新しいパスワードを再度入力してください");
        $validPassword.focus();
        return false;
    }
    // 文字数チェック
    if (!aspit.isValidMaxLength($password.val(), 8)) {
        alert("パスワードは8文字以内で入力してください");
        $password.focus();
        return false;
    }
    // 不正文字チェック
    if (!asCheckStringPassWord($password.val())) {
        return false;
    }
    // 確認との一致チェック
    if ($password.val() !== $validPassword.val()) {
        alert("パスワードが一致しません。再度入力してください");
        $password.val("");
        $validPassword.val("");
        $password.focus();
        return false;
    }

    return true;
}

/**
 * パスワードの文字妥当性チェック
 * @param password
 * @returns {boolean}
 */
function asCheckStringPassWord(password) {
    // noinspection SpellCheckingInspection
    var lowerString = "qwertyuiopasdfghjklzxcvbnm";
    // noinspection SpellCheckingInspection
    var upperString = "QWERTYUIOPASDFGHJKLZXCVBNM";
    var numberString = "1234567890";
    var signString = "-^;.!#$=+_";

    var checkString = lowerString + upperString + numberString + signString;
    var valueString;

    for (var idx = 0; idx < password.length; idx++) {
        valueString = password.charAt(idx);
        if (checkString.indexOf(valueString) === -1) {
            alert("パスワードには、半角英数字　および\n半角記号　" + signString + "　以外使用できません。");
            return false;
        }
    }
    return true;
}

/**
 * パスワード変更レイヤのメッセージ表示
 * @param vMessage 指定メッセージ
 *
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function asShowView04Message(vMessage) {
    $("#view04MessageText").html(aspit.lfToBr(vMessage));
    $("#view04MessageContainer").removeClass("display-none");
}

/**
 * パスワード変更レイヤのメッセージ非表示
 *
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function asHideView04Message() {
    $("#view04MessageText").empty();
    $("#view04MessageContainer").addClass("display-none");
}


//----- GPS設定レイヤ

/**
 * 画面読込時のGPS初期処理
 */
function asLoadGps() {
    if (aspit.isPc()) {
        $("#hidUseGps").val("0");
        return;
    }

    if (navigator.geolocation === undefined) {
        $("#hidUseGps").val("0");
        // デバイス判定(PC以外)
        if (!aspit.isPc()) {
            alert("現在地の取得ができませんでした");
        }
        return;
    }
    navigator.geolocation.watchPosition(asGpsUpdate);
}

/**
 * GPS　隠し項目位置情報の更新
 */
function asGpsUpdate(position) {
    // 仕様ﾌﾗｸﾞ
    $("#hidUseGps").val("1");
    // 緯度
    $("#hidGpsLatitude").val(position.coords.latitude);
    // 経度
    $("#hidGpsLongitude").val(position.coords.longitude);
    // 誤差
    $("#hidGpsDiff").val(position.coords.accuracy);

}

/**
 * GPS設定レイヤ
 * レイヤ表示
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function asOpenView05Layer(vData) {
    // GPSチェック
    if (!afValidGpsArea()) {
        return false;
    }

    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();

    //明細Div・コマンドボタン・レイヤラッパーをクリア
    $("#resultContainer").empty().hide();
    $("#commandUpdate").addClass("display-none");
    $("#layerLevel1Container").empty();

    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "asOpenView05Layer"
        , url: URL_LOAD_VIEW05
        , data: vData
        , success: function () {
            aspit.openLayer(xLayerLevel);

            // 表示位置調整
            $("#layerLevel1Container").css("top", "22%");
            $("#layerLevel1Background").width($("body").width());
        }
        , error: function () {
            //Ajaxエラー
            alert(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * GPSチェック
 */
function afValidGpsArea() {
    var $hidGpsMasterRange = $("#hidGpsMasterRange");
    // GPSマスタの値が設定されてない場合は処理スルー
    if ($hidGpsMasterRange.val() === "") {
        return true;
    }

    // GPSの設定がされてない場合
    if ($("#hidUseGps").val() !== "1") {
        //GPSマスタの値が設定されている場合は、メッセージ表示
        if ($hidGpsMasterRange.val() !== "") {
            alert("現在地の取得ができませんでした。");
            return false;
        } else {
            return true;
        }
    }

    // 現在地とマスタの位置の距離を取得
    var gpsLatitude = $("#hidGpsLatitude").val();
    var gpsLongitude = $("#hidGpsLongitude").val();
    var masterLatitude = $("#hidGpsMasterLatitude").val();
    var masterLongitude = $("#hidGpsMasterLongitude").val();

    //2点間の距離
    var gpsSpan = afGetGpsSpan(gpsLatitude, gpsLongitude, masterLatitude, masterLongitude);
    //誤差
    var gpsDiff = $("#hidGpsDiff").val();
    //許可範囲
    var masterRange = $hidGpsMasterRange.val();

    if (gpsDiff > gpsSpan) {
        // 誤差 > 2点間の距離 の場合、比較しない
        return true;
    } else {
        if ((gpsSpan - gpsDiff) <= masterRange) {
            // (2点間の距離 - 誤差)[マスタ地点から一番近い距離となる] <= 許可範囲 の場合、更新可
            return true;
        } else {
            alert("現在地は使用許可された範囲外です。");
            return false;
        }
    }
}

/**
 * GPS設定更新処理
 *
 * @param vData
 */
function asUpdateGps(vData) {

    if ($("#hidView05ActionMode").val() === ACTION_UPDATE) {
        // 入力チェック（登録・更新時のみ）
        var $inputAllowAreaRange = $("#inputAllowAreaRange");
        if ($inputAllowAreaRange.val() === "") {
            alert("許可範囲を入力してください。");
            $inputAllowAreaRange.focus();
            return false;
        }
        if (!aspit.isValidNumericCode($inputAllowAreaRange.val())) {
            alert("許可範囲は4桁以内の数値のみ入力可能です。");
            $inputAllowAreaRange.focus();
            return false;
        }
        if (!aspit.isValidMaxLength($inputAllowAreaRange.val(), 4)) {
            alert("許可範囲は4桁以内の数値のみ入力可能です。");
            $inputAllowAreaRange.focus();
            return false;
        }

        if ($("#hidView05GpsLatitude").val() === "" || $("#hidView05GpsLongitude").val() === "") {
            alert("現在地の取得ができませんでした。");
            return false;
        }
    }

    //処理待ち画像表示
    aspit.openLoadingWait();

    //レイヤ明細Divを非表示
    $("#view05Meisai").hide();

    //メッセージをクリア
    asHideView05Message();

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asUpdateGps"
        , url: URL_UPDATE_GPS
        , data: vData
        , success: function (jsonData) {
            if (jsonData["errorInfo"]["errorType"] === "1") {
                // エラー時にはアラート
                asShowView05Message(jsonData["errorInfo"]["message"]);
                $("#view05Meisai").show();
                return;
            } else if (jsonData["errorInfo"]["errorType"] === "2") {
                // その他エラーは画面操作不可
                $("#unknownMessageLayer").removeClass("display-none");
                $(".critical-message").html(aspit.lfToBr(jsonData["errorInfo"]["message"]));
                return;
            }

            // 更新完了メッセージのみ表示
            asShowView05Message(jsonData["resultMessage"]);
        }
        , error: function () {
            //Ajaxエラー
            asShowView05Message(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * GPS設定レイヤのメッセージ表示
 * @param vMessage 指定メッセージ
 *
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function asShowView05Message(vMessage) {
    $("#view05MessageText").html(aspit.lfToBr(vMessage));
    $("#view05MessageContainer").removeClass("display-none");
}

/**
 * GPS設定レイヤのメッセージ非表示
 *
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function asHideView05Message() {
    $("#view05MessageText").empty();
    $("#view05MessageContainer").addClass("display-none");
}

/**
 * GPS設定レイヤ
 * 2点間の位置から距離を取得※単位は[ｍ]
 *
 * @param latitude1 緯度1
 * @param longitude1 経度1
 * @param latitude2 緯度2
 * @param longitude2 経度2
 * @returns {number}
 */
function afGetGpsSpan(latitude1, longitude1, latitude2, longitude2) {
    //経度の差
    var span = Math.abs(longitude1 - longitude2);

    return Math.acos(
        Math.sin(latitude1 * radian) *
        Math.sin(latitude2 * radian) +
        Math.cos(latitude1 * radian) *
        Math.cos(latitude2 * radian) *
        Math.cos(span * radian)
    ) * earthRadius;
}

//----- ログオフ処理
function asLogoff() {
    var xMergeData = [
        {"name": "cookieValue", "value": COOKIE_VALUE}
    ];
    var xData = aspit.getFormData(null, xMergeData, null);

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asBeforeLogoff"
        , url: URL_INSERT_LOGON_HISTORY
        , data: xData
        , success: function (jsonData) {
            if (jsonData["errorInfo"]["errorType"] === "2") {
                // その他エラーは画面操作不可
                $("#unknownMessageLayer").removeClass("display-none");
                $(".critical-message").html(aspit.lfToBr(jsonData["errorInfo"]["message"]));
                return;
            }

            // 制限ログオンのログオフ処理
            restrictedLogoffForm.submit();
        }
        , error: function () {

        }
    });
}


//----- 日付時刻処理
/**
 * サーバー時間を再取得
 *
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function setServerTime(jsonData) {
    $("#hidServerNowTime").val(jsonData["now"]);
    $("#hidToday").val(jsonData["kintaiMasterData"]["本日日付"]);
    $("#hidYesterday").val(jsonData["kintaiMasterData"]["前日日付"]);
    $("#hidTomorrow").val(jsonData["kintaiMasterData"]["翌日日付"]);
    $("#hidBaseToday").val(jsonData["kintaiMasterData"]["本日日付"]);

    setDiffLocalServerTime();
}

/**
 * ローカル日付とサーバー日付の差分を取得[秒数で取得]
 *
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
function setDiffLocalServerTime() {
    var localTime = new Date();
    var localSec = localTime.getTime();
    var serverTime = new Date($("#hidServerNowTime").val());
    var serverSec = serverTime.getTime();
    var diff = (serverSec - localSec) / 1000;
    $("#hidDiffLocalServerTime").val(diff);
}

/**
 * 時刻表示処理
 * setTimeout()で1秒ごとにカウントアップ
 *
 * @version Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
var setClock = function () {
    //使用する時間(サーバー時間)
    var $hidServerNowTime = $("#hidServerNowTime");
    //ローカルPC時間取得
    var localNow = new Date();
    var localYear = localNow.getFullYear();
    var localMonth = localNow.getMonth() + 1;
    localMonth = afRightPad("0" + localMonth, 2);
    var localDate = localNow.getDate();
    localDate = afRightPad("0" + localDate, 2);
    var localHour = localNow.getHours();
    localHour = afRightPad("0" + localHour, 2);
    var localMinute = localNow.getMinutes();
    localMinute = afRightPad("0" + localMinute, 2);
    var localSecond = localNow.getSeconds();
    localSecond = afRightPad("0" + localSecond, 2);
    localNow = localYear + "/" + localMonth + "/" + localDate + " " + localHour + ":" + localMinute + ":" + localSecond;
    //サーバー時間とローカルPC時間の差の分、サーバー時間を進める
    $hidServerNowTime.val(afTimeAdd("s", $("#hidDiffLocalServerTime").val(), localNow));

    var dayNameList = ["（日）", "（月）", "（火）", "（水）", "（木）", "（金）", "（土）"];
    var retToday = new Date($hidServerNowTime.val());
    var retYear = retToday.getFullYear();
    var retMonth = retToday.getMonth() + 1;
    retMonth = afRightPad("0" + retMonth, 2);
    var retDate = retToday.getDate();
    retDate = afRightPad("0" + retDate, 2);
    var retDay = retToday.getDay();
    var retHour = retToday.getHours();
    retHour = afRightPad("0" + retHour, 2);
    var retMinute = retToday.getMinutes();
    retMinute = afRightPad("0" + retMinute, 2);
    var retSecond = retToday.getSeconds();
    retSecond = afRightPad("0" + retSecond, 2);

    //年月日・時間のセット
    $("#clockYear").text(retYear);
    $("#clockMonth").text(retMonth);
    $("#clockDate").text(retDate);
    $("#clockDay").text(dayNameList[retDay]);
    $("#clockHour").text(retHour);
    $("#clockMinute").text(retMinute);
    $("#clockSecond").text(retSecond);

    setTimeout(setClock, 1000);

    //XX:00:00 になったとき
    if (retMinute === "59" && retSecond === "59") {
        //経過時間をカウント(再表示直後にカウントされるのでこのタイミングで行う)
        passedHourCounter = passedHourCounter + 1;
    }
};


//region 「顔登録（パスワード入力・パスワード変更）」レイヤ関連メソッド
/**
 * 顔登録（パスワード入力・パスワード変更）レイヤ表示処理。
 *
 * @param vData 送信データ配列（name,valueを持ったオブジェクトの配列）
 */
function as_loadView06Layer(vData) {
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //レイヤラッパーをクリア
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadView06Layer"
        , url: URL_LOAD_VIEW06_LAYER
        , data: vData
        , success: function () {
            //レイヤを初期化して表示
            if (+$("#view06Layer_resultCode").val() !== CODE_SUCCESSFUL) {
                alert($("#view06Layer_resultMessage").val());
                return;
            }
            aspit.openLayer(xLayerLevel, 100);
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 確定ボタン押下時処理
 */
function asSendPassword() {
    asValidateJomonPassword(as_loadView07Layer);
}

/**
 * パスワード変更ボタン押下時処理
 */
function asModifyPassword() {
    asValidateJomonPassword(function () {
        //パスワード変更画面表示
        $("#view06LayerTitle").text("パスワード変更");
        $("#view06Input").addClass("display-none").removeClass("c-popup-form");
        $("#view06Change").addClass("c-popup-form").removeClass("display-none");
    });
}


/**
 * パスワード検証処理
 *
 * @param {callback} vFuncSuccessFul 成功時処理
 */
function asValidateJomonPassword(vFuncSuccessFul) {
    var $password = $("#view06Password");
    if (!aspit.validateNotEmpty($password, "パスワード")) {
        return;
    }
    var xData = aspit.getFormData(formView06);
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asSendPassword"
        , url: URL_GET_VALIDATE_JOMON_PASSWORD
        , data: xData
        , success: function (json) { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                //OK
                vFuncSuccessFul();
            } else {
                //NG
                alert("パスワードが正しくありません。");
                $password.val("");
                aspit.setFocus($password);
            }
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 登録ボタン押下時処理
 */
function as_updateJomonPassword() {
    var $newPassword = $("#view06NewPassword");
    if (!aspit.validateNotEmpty($newPassword, "新しいパスワード")) {
        return;
    }
    if (!validateCharacter($newPassword.val())) {
        alert("パスワードには、英数字および -^;.!#$=+_ しか使用できません。");
        aspit.setFocus($newPassword);
        return;
    }
    if ($newPassword.val() !== $("#view06NewPasswordConfirm").val()) {
        alert("パスワードが一致しません。再度入力してください。");
        aspit.setFocus($newPassword);
        return;
    }
    var xData = aspit.getFormData(formView06);
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asSendPassword"
        , url: URL_UPDATE_JOMON_PASSWORD
        , data: xData
        , success: function (json) { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                //OK
                as_loadView07Layer();
            } else {
                //NG
                alert(json.resultMessage);
            }
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * パスワード文字列のテスト
 *
 * @param {string} value テストする文字列
 * @returns {boolean}
 */
function validateCharacter(value) {
//    if (/[^A-Za-z\d\-^;.!#$=+_]+/.test(value)) {
    if (/[^qwertyuiopasdfghjklzxcvbnmQWERTYUIOPASDFGHJKLZXCVBNM1234567890\-^;.!#$=+_]+/.test(value)) {
        //「英数字と -^;.!#$=+_ 」以外の文字列が含まれていたらＮＧ
        return false;
    }
    //OK
    return true;
}

//endregion

//region 顔登録レイヤ関連メソッド
/**
 * 顔登録レイヤ表示処理。
 */
function as_loadView07Layer() {
    var xData = aspit.getFormData();
    var xLayerLevel = 1;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //レイヤラッパーをクリア
    $("#layerLevel1Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel1Container"
        , name: "as_loadView07Layer"
        , url: URL_LOAD_VIEW07_LAYER
        , data: xData
        , success: function () {
            //レイヤを初期化して表示
            aspit.openLayer(xLayerLevel, 100);
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 従業員検索処理。
 *
 * @param {object} vData 表示用社員CDを含むデータ
 */
function as_SearchEmployeeView07(vData) {
    $("#view07Picture1Container, #view07Picture2Container, #view07Picture1, #view07Picture2").addClass("display-none");
    $("#actionShoot1Text, #actionShoot2Text").text("新規撮影");
    $("#view07EmployeeName").text("");

    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_SearchEmployeeView07"
        , url: URL_GET_SEARCH_EMPLOYEE
        , data: vData
        , success: function (json) { // 正常系処理
            if (json.resultCode === CODE_SUCCESSFUL) {
                //OK
                $("#view07EmployeeName").text(json.shainName);
                for (var patternId = 1; patternId <= json.maxNumberOfPattern; patternId++) {
                    as_getPersonImage(json.kigyoCode, json.shainCode, json.displayShainCode, patternId);
                }
            } else {
                //NG
                alert(json.resultMessage);
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }
        , error: function () {
            //NG
            alert(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * マスタ顔画像の取得
 *
 * @param {number} kigyoCode 企業CD
 * @param {number} shainCode 社員CD
 * @param {number} displayShainCode 表示用社員CD
 * @param {number} patternId パターンID
 */
function as_getPersonImage(kigyoCode, shainCode, displayShainCode, patternId) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_getPersonImage"
        , url: URL_GET_PERSON_IMAGE + "?kigyoCode=" + kigyoCode + "&shainCode=" + shainCode + "&patternId=" + patternId
        , type: "GET"
        , success: function (json) { // 正常系処理
            $("#actionShoot" + patternId).data("kigyoCode", kigyoCode).data("shainCode", shainCode).data("displayShainCode", displayShainCode).data("patternId", patternId).data("isUpdate", json.result);
            if (json.result) {
                //OK
                $("#view07Picture" + patternId).attr("src", json.fileUrl).removeClass("display-none");
                $("#actionShoot" + patternId + "Text").text("再撮影");
            } else {
                //NG
                $("#view07Picture" + patternId).addClass("display-none");
                $("#actionShoot" + patternId + "Text").text("新規撮影");
            }
            $("#view07Picture" + patternId + "Container").removeClass("display-none");
        }
        , complete: function () { // 共通後処理
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

//endregion

//region 顔撮影レイヤ関連メソッド
/**
 * 顔撮影レイヤ表示処理。
 *
 * @param {object} data データ
 */
function as_loadView08Layer(data) {
    var xMergeData = [
        {"name": "kigyoCode", "value": data.kigyoCode},
        {"name": "shainCode", "value": data.shainCode},
        {"name": "displayShainCode", "value": data.displayShainCode},
        {"name": "patternId", "value": data.patternId},
        {"name": "isUpdate", "value": data.isUpdate}
    ];
    var xData = aspit.getFormData(null, xMergeData);
    var xLayerLevel = 2;
    //処理待ち画像表示
    aspit.openLoadingWait();
    //レイヤラッパーをクリア
    $("#layerLevel2Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel2Container"
        , name: "as_loadView08Layer"
        , url: URL_LOAD_VIEW08_LAYER
        , data: xData
        , success: function () {
            //レイヤを初期化して表示
            try {
                var video = document.querySelector("#view08Camera");
                var constraints = {
                    audio: false,
                    video: {
                        width: 320,
                        height: 240,
                        facingMode: "user"
                    }
                };
                if (typeof navigator.mediaDevices === "undefined") {
                    aspit.log("navigator.mediaDevicesが未定義のためカメラが使用できません", "as_loadView08Layer");
                    alert("カメラが使用できません");
                    return;
                }
                navigator.mediaDevices.getUserMedia(constraints)
                    .then(function (stream) {
                        video.srcObject = stream;
                        video.onloadedmetadata = function () {
                            video.play();
                        };
                        aspit.openLayer(xLayerLevel, 100);
                    })
                    .catch(function (err) {
                        aspit.log(err.name + " : " + err.message, "as_loadView08Layer");
                        alert("カメラが使用できません");
                    });
            } catch (e) {
                alert("カメラが使用できません");
            }
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 撮影するボタン押下時処理
 */
function asShootView08() {
    var video = document.querySelector("#view08Camera");
    var canvas = document.querySelector("#view08Picture");
    canvas.width = video.clientWidth;
    canvas.height = video.clientHeight;
    var ctx = canvas.getContext("2d");
    video.pause();
    window.setTimeout(function () {
        video.play();
    }, 500);
    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
    video.classList.add("display-none");
    canvas.classList.remove("display-none");
    $("#actionShoot, #view08Camera").addClass("display-none");
    $("#actionRetry, #actionRegister, #view08Picture").removeClass("display-none");
}

/**
 * 撮り直すボタン押下時処理
 */
function asRetryView08() {
    $("#actionShoot, #view08Camera").removeClass("display-none");
    $("#actionRetry, #actionRegister, #view08Picture").addClass("display-none");
}

/**
 * 登録するボタン押下時処理
 *
 * @param {object} data データ
 */
function asUpdateView08(data) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    if (data.isUpdate) {
        asDeletePerson(data.kigyoCode, data.shainCode, data.displayShainCode, data.patternId);
    } else {
        asCreatePerson(data.kigyoCode, data.shainCode, data.displayShainCode);
    }
}

/**
 * マスタ顔画像の削除
 *
 * @param {number} kigyoCode 企業CD
 * @param {number} shainCode 社員CD
 * @param {number} displayShainCode 表示用社員CD
 * @param {number} patternId パターンID
 */
function asDeletePerson(kigyoCode, shainCode, displayShainCode, patternId) {
    var xMergeData = [
        {"name": "kigyoCode", "value": kigyoCode},
        {"name": "shainCode", "value": shainCode},
        {"name": "patternId", "value": patternId}
    ];
    var xData = aspit.getFormData(null, xMergeData);
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asDeletePerson"
        , url: URL_DELETE_PERSON
        , data: xData
        , success: function (json) { // 正常系処理
            if (json.result) {
                //OK
                asCreatePerson(kigyoCode, shainCode, displayShainCode);
            } else {
                //NG
                switch (json.errorCode) {
                    case 2:
                        alert("サーバ処理エラーが発生しました。時間をおいて再度実行してください。");
                        break;
                    default:
                        alert("サーバ処理エラーが発生しました。問題が解決しない場合は、お手数ですがアスピットまでお問い合わせください。");
                        break;
                }
                //レイヤを閉じて親画面再検索
                aspit.closeLayer(2);
                as_SearchEmployeeView07(aspit.getFormData(null, [{
                    "name": "displayShainCode",
                    "value": displayShainCode
                }]));
            }
        }
        , error: function () { // 共通後処理
            //レイヤを閉じて親画面再検索
            aspit.closeLayer(2);
            as_SearchEmployeeView07(aspit.getFormData(null, [{"name": "displayShainCode", "value": displayShainCode}]));
        }
    });
}

/**
 * マスタ顔画像の新規登録
 *
 * @param {number} kigyoCode        企業CD
 * @param {number} shainCode        社員CD
 * @param {number} displayShainCode 表示用社員CD
 */
function asCreatePerson(kigyoCode, shainCode, displayShainCode) {
    //Ajax呼び出し(※マルチパートで送信のため、aspit共通関数でなくJS標準関数)
    var canvas = document.querySelector("#view08Picture");
    canvas.toBlob(function (blob) {
        var formData = new FormData();
        formData.append("kigyoCode", kigyoCode);
        formData.append("shainCode", shainCode);
        formData.append("face", blob);
        var options = {
            method: "POST",
            body: formData,
            headers: {"Content-Type": "multipart/form-data"}
        };
        delete options.headers["Content-Type"];
        fetch(URL_CREATE_PERSON, options)
            .then(function (response) {
                return response.json();
            })
            .then(function (data) {
                aspit.log(data, "asCreatePerson");
                if (data.result) {
                    //OK
                } else {
                    switch (data.errorCode) {
                        case 2:
                            alert("サーバ処理エラーが発生しました。時間をおいて再度実行してください。");
                            break;
                        default:
                            alert("サーバ処理エラーが発生しました。問題が解決しない場合は、お手数ですがアスピットまでお問い合わせください。");
                            break;
                    }
                }
            })
            .catch(function (error) {
                aspit.log(error, "asCreatePerson");
            })
            .finally(function () {
                //レイヤを閉じて親画面再検索
                aspit.closeLayer(2);
                as_SearchEmployeeView07(aspit.getFormData(null, [{
                    "name": "displayShainCode",
                    "value": displayShainCode
                }]));
            });
    });
}

//endregion

//region 顔認証レイヤ関連メソッド
/**
 * 顔認証レイヤ表示処理。
 */
function as_loadView09Layer() {
    var xData = aspit.getFormData($("#formTimeRecorder"));
    //処理待ち画像表示
    aspit.openLoadingWait();
    //レイヤラッパーをクリア
    $("#layerLevel2Container").empty();
    //Ajax呼び出し
    aspit.load({
        selector: "#layerLevel2Container"
        , name: "as_loadView09Layer"
        , url: URL_LOAD_VIEW09_LAYER
        , data: xData
        , success: function () {
            //レイヤを初期化して表示
            if (+$("#view09Layer_resultCode").val() !== CODE_SUCCESSFUL) {
                alert($("#view09Layer_resultMessage").val());
                return;
            }
            try {
                if (typeof navigator.mediaDevices === "undefined") {
                    aspit.log("navigator.mediaDevicesが未定義のためカメラが使用できません", "as_loadView09Layer");
                    alert("カメラが使用できません");
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                    return;
                }
                as_loadView09Layer_successValidate(1);
            } catch (e) {
                alert("カメラが使用できません");
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            }
        }
        , error: function () {
            //NG
            alert(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 顔認証レイヤ表示処理（成功時処理）。
 *
 * @param {number} patternId パターンID
 */
function as_loadView09Layer_successValidate(patternId) {
    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "as_loadView09Layer_successValidate"
        , url: $("#view09Layer_getPersonImageUrl").val() + patternId
        , type: "GET"
        , success: function (json) { // 正常系処理
            if (!json.result) {
                if (patternId === 1) {
                    as_loadView09Layer_successValidate(2);
                } else {
                    aspit.log("マスタ顔画像が存在しません。顔登録ボタンより登録してください。", "as_loadView09Layer_successValidate");
                    alert("マスタ顔画像が存在しません。顔登録ボタンより登録してください。");
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                }
                return;
            }
            if (typeof navigator.mediaDevices === "undefined") {
                aspit.log("navigator.mediaDevicesが未定義のためカメラが使用できません", "as_loadView09Layer_successValidate");
                alert("カメラが使用できません");
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
                return;
            }
            var video = document.querySelector("#view09Camera");
            var constraints = {
                audio: false,
                video: {
                    width: 320,
                    height: 240,
                    facingMode: "user"
                }
            };
            navigator.mediaDevices.getUserMedia(constraints)
                .then(function (stream) {
                    video.srcObject = stream;
                    video.onloadedmetadata = function () {
                        video.play();
                    };
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                    aspit.openLayer(2, 100);
                })
                .catch(function (err) {
                    aspit.log(err.name + " : " + err.message, "as_loadView09Layer");
                    alert("カメラが使用できません");
                    //処理待ち画像非表示化
                    aspit.closeLoadingWait();
                });
        }
        , error: function () {
            //NG
            alert(getAspitMessage(CODE_DB_ERROR));
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * 撮影した顔画像での顔認証
 *
 * @param {number} kigyoCode 企業CD
 * @param {number} shainCode 社員CD
 */
function asIdentifyView09(kigyoCode, shainCode) {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し(※マルチパートで送信のため、aspit共通関数でなくJS標準関数)
    var video = document.querySelector("#view09Camera");
    var canvas = document.querySelector("#view09Picture");
    canvas.width = video.clientWidth;
    canvas.height = video.clientHeight;
    var ctx = canvas.getContext("2d");
    video.pause();
    window.setTimeout(function () {
        video.play();
    }, 500);
    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
    canvas.toBlob(function (blob) {
        var formData = new FormData();
        formData.append("kigyoCode", kigyoCode);
        formData.append("shainCode", shainCode);
        formData.append("face", blob);
        var options = {
            method: "POST",
            body: formData,
            headers: {"Content-Type": "multipart/form-data"}
        };
        delete options.headers["Content-Type"];
        fetch(URL_IDENTIFY, options)
            .then(function (response) {
                return response.json();
            })
            .then(function (data) {
                aspit.log(data, "asIdentifyView09");
                if (data.result) {
                    //OK=> 従業員のタイムレコーダー情報の取得
                    asGetTimeRecorderData(aspit.getFormData($("#formTimeRecorder")));
                    $("#hidIdentificationId").val(data.identificationId);
                    faceLimitTimeStamp = data.faceLimitTimeStamp;
                } else {
                    switch (data.errorCode) {
                        case 1:
                            alert("認証に失敗しました。マスタ顔画像と同じ明るさ、距離感で再度認証してください。");
                            break;
                        case 2:
                            alert("サーバ処理エラーが発生しました。時間をおいて再度実行してください。");
                            break;
                        default:
                            alert("サーバ処理エラーが発生しました。問題が解決しない場合は、お手数ですがアスピットまでお問い合わせください。");
                            break;
                    }
                }
            })
            .catch(function (error) {
                aspit.log(error, "asIdentifyView09");
            })
            .finally(function () {
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
                //レイヤを閉じる
                aspit.closeLayer(2);
            });
    });
}

//endregion

//region 顔認証(常時)関連メソッド

/**
 * 顔認証(常時)用の認証映像初期化
 */
function as_initializeAuthenticationCamera() {
    var $faceAuthenticateButton = $("#faceAuthenticateButton");
    if (!$faceAuthenticateButton.prop("disabled")) {
        return;
    }
    try {
        var video = document.querySelector("#indexCamera");
        var constraints = {
            audio: false,
            video: {
                width: 320,
                height: 240,
                facingMode: "user"
            }
        };
        if (typeof navigator.mediaDevices === "undefined") {
            aspit.log("navigator.mediaDevicesが未定義のためカメラが使用できません", "as_initializeAuthenticationCamera");
            return false;
        }
        navigator.mediaDevices.getUserMedia(constraints)
            .then(function (stream) {
                video.srcObject = stream;
                video.onloadedmetadata = function () {
                    video.play();
                };
            })
            .catch(function (err) {
                aspit.log(err.name + " : " + err.message, "as_initializeAuthenticationCamera");
                alert("カメラが使用できません");
            });
        $faceAuthenticateButton.prop("disabled", false);
        return true;
    } catch (e) {
        aspit.log(e, "as_initializeAuthenticationCamera");
        window.setTimeout(as_initializeAuthenticationCamera, 5000);
        return false;
    }
}

/**
 * 顔認証(常時)用の認証処理
 */
function asIdentifyAlways() {
    //処理待ち画像表示
    aspit.openLoadingWait();
    //Ajax呼び出し(※マルチパートで送信のため、aspit共通関数でなくJS標準関数)
    var video = document.querySelector("#indexCamera");
    var canvas = document.querySelector("#indexPicture");
    canvas.width = video.clientWidth;
    canvas.height = video.clientHeight;
    var ctx = canvas.getContext("2d");
    video.pause();
    window.setTimeout(function () {
        video.play();
    }, 500);
    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
    canvas.toBlob(function (blob) {
        var formData = new FormData();
        formData.append("kigyoCode", $("#hidKigyoCode").val());
        formData.append("shainCode", 0);
        formData.append("tenpoCode", $("#hidTenpoCode").val());
        formData.append("today", $("#hidToday").val());
        formData.append("face", blob);
        var options = {
            method: "POST",
            body: formData,
            headers: {"Content-Type": "multipart/form-data"}
        };
        delete options.headers["Content-Type"];
        fetch(URL_IDENTIFY, options)
            .then(function (response) {
                return response.json();
            })
            .then(function (data) {
                aspit.log(data, "asIdentifyAlways");
                if (data.result) {
                    //OK=> 従業員のタイムレコーダー情報の取得
                    $("#hidEmployeeCode").val(data.shainCode);
                    $("#hidIdentificationId").val(data.identificationId);
                    asAfterSelectedEmployee(aspit.getFormData($("#formTimeRecorder")));
                    faceLimitTimeStamp = data.faceLimitTimeStamp;
                } else {
                    switch (data.errorCode) {
                        case 1:
                            alert("認証に失敗しました。マスタ顔画像と同じ明るさ、距離感で再度認証してください。");
                            break;
                        case 2:
                            alert("サーバ処理エラーが発生しました。時間をおいて再度実行してください。");
                            break;
                        default:
                            alert("サーバ処理エラーが発生しました。問題が解決しない場合は、お手数ですがアスピットまでお問い合わせください。");
                            break;
                    }
                }
            })
            .catch(function (error) {
                aspit.log(error, "asIdentifyAlways");
            })
            .finally(function () {
                //処理待ち画像非表示化
                aspit.closeLoadingWait();
            });
    });

}

//endregion

//----- 汎用処理

/**
 * 指定文字の右からX文字切り出し
 *
 * @param obj 対象文字列
 * @param len 切り出し文字数
 * @returns {string}
 */
function afRightPad(obj, len) {
    var objectLength = obj.length;

    return (obj.substring(objectLength - len, objectLength));
}

/**
 * 日時操作
 * \common_t\js_common.js より移植
 *
 * @param format
 * @param num
 * @param targetDate
 * @returns {string}
 */
function afTimeAdd(format, num, targetDate) {
    var baseDate = new Date(targetDate);
    var baseSec = baseDate.getTime();
    var addSec = 0;
    switch (format) {
        case "h":
            addSec = Number(num) * 60 * 60 * 1000;
            break;
        case "n":
            addSec = Number(num) * 60 * 1000;
            break;
        case "s":
            addSec = Number(num) * 1000;
            break;
    }
    baseDate.setTime(baseSec + addSec);

    var retYear = baseDate.getFullYear();
    var retMonth = baseDate.getMonth() + 1;
    var retDate = baseDate.getDate();
    var retHour = baseDate.getHours();
    var retMinute = baseDate.getMinutes();
    var retSecond = baseDate.getSeconds();

    return retYear + "/" +
        afRightPad("0" + retMonth, 2) + "/" +
        afRightPad("0" + retDate, 2) + " " +
        afRightPad("0" + retHour, 2) + ":" +
        afRightPad("0" + retMinute, 2) + ":" +
        afRightPad("0" + retSecond, 2);
}

/**
 * まるめ処理
 *
 * @param time
 * @param kubun
 * @returns string
 */
function afRoundTime(time, kubun) {
    var ret = time;
    var $hidRoundTimeIn = $("#hidRoundTimeIn");
    var $hidRoundTimeOut = $("#hidRoundTimeOut");
    var $hidRoundTimeRest = $("#hidRoundTimeRest");
    var $hidRoundTimeStoreIn = $("#hidRoundTimeStoreIn");
    var $hidRoundTimeStoreOut = $("#hidRoundTimeStoreOut");
    switch (kubun) {
        case DAKOKU_KUBUN_IN:
            // 出勤
            ret = afGetRoundTime(time, $hidRoundTimeIn.val() - 0, 0);
            break;
        case DAKOKU_KUBUN_STORE_IN:
            // 入店
            ret = afGetRoundTime(time, $hidRoundTimeStoreIn.val() - 0, 0);
            break;
        case DAKOKU_KUBUN_OUT:
            // 退勤
            ret = afGetRoundTime(time, $hidRoundTimeOut.val() - 0, 1);
            break;
        case DAKOKU_KUBUN_STORE_OUT:
            // 退店
            ret = afGetRoundTime(time, $hidRoundTimeStoreOut.val() - 0, 1);
            break;
        case DAKOKU_KUBUN_REST_START:
        case DAKOKU_KUBUN_REST_MINUTE:
            // 休憩1開始・休憩2開始・休憩3開始・XX休憩
            ret = afGetRoundTime(time, $hidRoundTimeRest.val() - 0, 1);
            break;
        case DAKOKU_KUBUN_REST_END:
            // 休憩1終了・休憩2終了・休憩3終了
            ret = afGetRoundTime(time, $hidRoundTimeRest.val() - 0, 0);
            break;
        case DAKOKU_KUBUN_BUSHO:
            // 部署移動（出勤まるめを適用する）
            ret = afGetRoundTime(time, $hidRoundTimeIn.val() - 0, 0);
            break;
    }
    return ret;
}

/**
 * 時間まるめ処理
 * 処理はAspit.prototype.validateTimeを参照
 * ※まるめ時間のみ抜き出す
 *
 * @param time 対象時分
 * @param roundTime まるめ分（0、1の場合丸め無し）
 * @param roundFlg まるめ種別（0:切上げ、1:切捨て）
 * @returns {string}
 */
function afGetRoundTime(time, roundTime, roundFlg) {
    if (time === "") {
        return "";
    }
    if (!aspit.isValidTime(time)) {
        return "";
    }
    if (roundTime - 0 <= 1) {
        return time;
    }
    var hourMin = aspit.getTimeData(time);

    if (roundFlg === 1) {
        hourMin["minute"] = (roundTime * Math.floor(hourMin["minute"] / roundTime));
    } else {
        hourMin["minute"] = roundTime * Math.ceil(hourMin["minute"] / roundTime);
        if (hourMin["minute"] === 60) {
            hourMin["hour"] = hourMin["hour"] + 1;
            hourMin["minute"] = 0;
            if (hourMin["hour"] === 24) {
                hourMin["hour"] = 0;
            }
        }

    }
    hourMin["hour"] = "0" + String(hourMin["hour"]);
    hourMin["minute"] = "0" + String(hourMin["minute"]);
    // noinspection JSDeprecatedSymbols 「substr」は非推奨だが書き換えはリスクがあるため警告抑止
    return hourMin["hour"].substr(hourMin["hour"].length - 2, 2) + ":" + hourMin["minute"].substr(hourMin["minute"].length - 2, 2);
}

/**
 * 確定待ちメッセージ点滅処理
 */
function asBlinkCommitMessage() {
    var $commitWaitMessage = $("#commitWaitMessage");
    if ($commitWaitMessage.css("opacity") === "0") {
        $commitWaitMessage.css("opacity", "1");
    } else {
        $commitWaitMessage.css("opacity", "0");
    }

    if (isCommitMessageBlink) {
        //点滅させる
        setTimeout(function () {
            asBlinkCommitMessage();
        }, 400);
    } else {
        //点滅解除
        $commitWaitMessage.css("opacity", "1");
    }
}

/**
 * タイムレコーダーメッセージ取得
 *
 * @param vData
 */
function asGetTimeRecorderMessageList(vData) {

    //Ajax呼び出し
    aspit.ajaxJSON({
        name: "asGetTimeRecorderMessageList"
        , url: URL_GET_TIME_RECORDER_MESSAGE_JSON_DATA
        , data: vData
        , success: function (jsonData) {
            // エラー
            if (jsonData["errorInfo"]["errorType"] === "1") {
                // エラー時にはアラート
                alert(jsonData["errorInfo"]["message"]);
                return;
            } else if (jsonData["errorInfo"]["errorType"] === "2") {
                // その他エラーは画面操作不可
                $("#unknownMessageLayer").removeClass("display-none");
                $(".critical-message").html(aspit.lfToBr(jsonData["errorInfo"]["message"]));
                return;
            }

            // タイムレコーダーメッセージの表示
            timeRecorderMessageIndexCount = 0;
            timeRecorderMessageList = jsonData.list;

            // タイマー非稼働時のみこの関数から表示処理を実施
            if (!isRunningMessageTimer) {
                asShowTimeRecorderMessage();
            }
        }
        , error: function () {
            //Ajaxエラー
            alert(getAspitMessage(CODE_DB_ERROR));
        }
        , complete: function () {
            //処理待ち画像非表示化
            aspit.closeLoadingWait();
        }
    });
}

/**
 * タイムレコーダーメッセージ表示処理
 */
function asShowTimeRecorderMessage() {
    var $timeRecorderMessage = $("#timeRecorderMessage");
    var showClassName = "messageShowSlider";
    var setSec;

    // メッセージがない場合は実行しない
    if (timeRecorderMessageList.length <= 0) {
        isRunningMessageTimer = false;

        // 表示中のものを非表示へ
        $timeRecorderMessage.removeClass(showClassName);

        return false;
    }


    // 件数以上のカウンタになったらリセット
    if (timeRecorderMessageList.length <= timeRecorderMessageIndexCount) {
        timeRecorderMessageIndexCount = 0;
    }

    if (!$timeRecorderMessage.hasClass(showClassName)) {
        // 表示処理
        $timeRecorderMessage.addClass(showClassName);
        $timeRecorderMessage.text(timeRecorderMessageList[timeRecorderMessageIndexCount]["message"]);
        timeRecorderMessageIndexCount++;
        setSec = MESSAGE_SHOW_SPAN;
    } else {
        // 非表示処理
        $timeRecorderMessage.removeClass(showClassName);
        setSec = MESSAGE_HIDE_SPAN;
    }

    // タイマーにて永続的に実行
    setTimeout(function () {
        // タイマー実行中のフラグをセット
        isRunningMessageTimer = true;
        // 再呼び出し
        asShowTimeRecorderMessage();
    }, setSec);
}
