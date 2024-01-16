<?php
//インポート
use App\Controller\Food\Kintai\Tbf230Controller;
use App\View\AspitFoodView;

/**
 * 「タイムレコーダー」画面用のCTPファイル
 *
 * ※デザイン会社納入のソースコードを適用しているため、class名などの命名基準などが他の画面と異なる。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 * @var string        $mainTitle
 * @var string        $subTitle
 * @var string        $module
 * @var string        $fcmode
 * @var string        $tenpoKubun
 * @var string        $baseDate
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * @var bool          $isPc
 * コントローラーで設定したView変数
 * @var array         $headerData
 * @var array         $kintaiMasterData
 * @var array         $kintaiMasterDataList
 * @var array         $timeRecorderData
 * @var string        $duplicateMessage
 * @var string        $bottomElementFile
 * @var string        $elementPath
 * @var string        $now
 * @var array         $dakokuKubunList
 * @var string        $userId
 * @var array         $gps
 *
 * @version Rev 18.3.5   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 * @version Rev 19.1.11  No.17_088 勤怠大改修PJ_2次（s-682） デザイン変更対応 by 益田
 * @version Rev 19.3.11  No.17_089 勤怠大改修PJ_3次（s-682） タイムレコーダーメッセージ追加 by 益田
 * @version Rev 19.11.12 No.17_089 勤怠大改修PJ_3次（s-682） 打刻時に締済、確認済の場合、エラーメッセージ表示する修正 by 力久
 * @version Rev 22.6.30  V2A9-196 (株)トリプルアイズ顔認証システム連携機能追加 by 吉村
 * @version Rev 23.12.28 V2A9-855 タイムレコーダーの複数打刻制御の件（s-1262） by 吉田
 */
?>

<!--suppress HtmlUnknownTarget, SpellCheckingInspection -->
<div id="pagetop" class="g-wrapper">
    <div class="g-container">

        <div class="g-header">
            <div class="g-header-top">
                <div class="g-header-top_inner u-inner">
                    <div class="g-header-info">
                        <div class="g-header-info_cells">
                            <div id="tenpoInfo" class="g-header-info_cell">
                                <p id="kigyoName" class="g-header-info_text"><?= h($headerData["企業略称"]) ?></p>
                                <p id="tenpoName" class="g-header-info_text"><?= h($headerData["店舗名称"]) ?></p>
                            </div>
                        </div>
                    </div><!--info-->

                    <div class="g-header-nav">
                        <ul class="g-header-nav_items">
                            <?php if (in_array($timeRecorderData['個人認証方式ﾌﾗｸﾞ'], ['4', '5'], true)): ?>
                                <li id="commandFaceRegister" class="g-header-nav_item time-recorder-command-button">
                                <span class="g-header-nav_box">
                                    <span class="g-header-nav_icon">
                                        <img src="../../img/Food/TimeRecorder/button_nav_09.png" alt="">
                                    </span>
                                    <span class="g-header-nav_name">顔登録</span>
                                </span>
                                </li>
                            <?php endif; ?>
                            <li id="commandKintaiList" class="g-header-nav_item time-recorder-command-button">
                                <span class="g-header-nav_box">
                                    <span class="g-header-nav_icon">
                                        <img src="../../img/Food/TimeRecorder/button_nav_02.png" alt="">
                                    </span>
                                    <span class="g-header-nav_name">勤務一覧</span>
                                </span>
                            </li>
                            <!-- TODO 一旦非表示 -->
                            <!--
                            <li class="g-header-nav_item time-recorder-command-button">
                                <span class="g-header-nav_box">
                                    <p class="g-header-nav_icon">
                                        <img src="../../img/Food/TimeRecorder/button_nav_03.png" alt="">
                                    </p>
                                    <p class="g-header-nav_name">申請</p>
                                </span>
                            </li>
                            <li class="g-header-nav_item time-recorder-command-button">
                                <span class="g-header-nav_box">
                                    <p class="g-header-nav_icon">
                                        <img src="../../img/Food/TimeRecorder/button_nav_04.png" alt="">
                                    </p>
                                    <p class="g-header-nav_name">ヘルプ</p>
                                </span>
                            </li>
                            -->
                            <li id="commandOther" class="g-header-nav_item time-recorder-command-button">
                                <span class="g-header-nav_box">
                                    <span class="g-header-nav_icon">
                                        <img src="../../img/Food/TimeRecorder/button_nav_05.png" alt="">
                                    </span>
                                    <span class="g-header-nav_name">その他</span>
                                </span>
                            </li>
                        </ul>
                        <div id="otherCommandContainerBottom" class="display-none"></div>
                        <div id="otherCommandContainer" class="flexbox-flex-end command-sub-container display-none">
                            <ul class="balloon">
                                <li id="commandReload"
                                    class="g-header-nav_item time-recorder-command-button other-command-list">
                                        <span class="g-header-nav_box">
                                            <span class="g-header-nav_icon">
                                                <img src="../../img/Food/TimeRecorder/button_nav_06.png" alt="">
                                            </span>
                                            <span class="g-header-nav_name">画面再表示</span>
                                        </span>
                                </li>
                                <li id="commandLogoff"
                                    class="g-header-nav_item time-recorder-command-button other-command-list">
                                        <span class="g-header-nav_box">
                                            <span class="g-header-nav_icon">
                                                <img src="../../img/Food/TimeRecorder/button_nav_07.png" alt="">
                                            </span>
                                            <span class="g-header-nav_name">ログオフ</span>
                                        </span>
                                </li>
                                <?php if (!$isPc) { ?>
                                    <li id="commandGps"
                                        class="g-header-nav_item time-recorder-command-button other-command-list">
                                            <span class="g-header-nav_box">
                                                <span class="g-header-nav_icon">
                                                    <?php // TODO 画像の差し替え ?>
                                                    <img src="../../img/Food/TimeRecorder/button_nav_04.png"
                                                         alt="許可範囲設定">
                                                </span>
                                                <span class="g-header-nav_name">許可範囲設定</span>
                                            </span>
                                    </li>
                                <?php } ?>
                                <li id="commandClose"
                                    class="g-header-nav_item time-recorder-command-button other-command-list">
                                        <span class="g-header-nav_box">
                                            <span class="g-header-nav_icon">
                                                <img src="../../img/Food/TimeRecorder/button_nav_08.png" alt="">
                                            </span>
                                            <span class="g-header-nav_name">終了</span>
                                        </span>
                                </li>
                            </ul>
                        </div>
                    </div><!--nav-->
                </div><!--inner-->
            </div><!--top-->

            <div class="g-header-bottom">
                <div class="g-header-bottom_inner u-inner">
                    <p id="timeRecorderMessage" class="g-header-bottom_text"></p>
                </div><!--inner-->
            </div><!--bottom-->
        </div><!--header-->

        <?= $this->Form->create(NULL, ['id' => 'formTimeRecorder', 'type' => 'post', 'url' => $this->Url->build(['action'        =>
                                                                                                                     '', '_base' => false])]); ?>

        <div class="g-main<?= $timeRecorderData["個人認証方式ﾌﾗｸﾞ"] === Tbf230Controller::ALWAYS_FACE ? ' g-main-always' : '' ?>">
            <div class="g-main_inner u-inner">
                <div class="g-main-left">
                    <p id="employeeNameLabel" class="g-main_name"></p>
                </div><!--left-->

                <div class="g-main-center">
                    <div class="g-account employee-code-input display-none">
                        <div id="employeeCodeInputForm" class="g-account_form">
                            <div class="g-account_block">
                                <div id="employeeCodeInputForm">
                                    <input type="tel" id="inputEmployeeCode" name="inputEmployeeCode" maxlength="8"
                                           placeholder="従業員コード"
                                           class="g-account_code g-account_input">
                                </div>
                            </div>
                            <?php if ($timeRecorderData["個人認証方式ﾌﾗｸﾞ"] === Tbf230Controller::USE_PASSWORD): ?>
                                <div id="employeePasswordInputForm"
                                     class="employee-code-input display-none g-account_block2">
                                    <input type="password" id="inputEmployeePassword" name="inputEmployeePassword"
                                           maxlength="8" placeholder="パスワード"
                                           class="g-account_password g-account_input employee-pass-input">
                                    <button id="changePasswordButton" type="button"
                                            class="g-account-submit time-recorder-command-button">
                                        <span class="g-account-submit_cell">
                                            <span class="g-account-submit_name">変更</span>
                                        </span>
                                    </button>
                                </div>
                            <?php endif; ?>

                        </div>
                    </div><!--account-->
                    <?php if ($timeRecorderData["個人認証方式ﾌﾗｸﾞ"] === Tbf230Controller::ALWAYS_FACE): ?>
                        <div id="faceAuthenticationArea">
                            <div class="flexbox-space-between">
                                <div id="faceImageContainer" class="face-image-container">
                                    <video id="indexCamera"></video>
                                    <canvas id="indexPicture" width="320" height="240" class="display-none"></canvas>
                                </div>
                                <div>
                                    <p id="labelFaceAuthenticate">常時認証中</p>
                                    <button type="button" id="faceAuthenticateButton" disabled class="c-button_box c-button--size_3">
                                        <span class="c-button_cells">
                                            <span class="c-button_cell">
                                                <span class="c-button_name">認証<br>する</span>
                                            </span>
                                        </span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div id="employeeSelectButton" class="g-selection display-none">
                            <p class="g-selection_item">
                                <button type="button" id="employeeSelectButton" class="g-selection_box image-button">
                                <span class="g-selection_cell">
                                    <span id="employeeSelectButtonLabel" class="g-selection_name">打刻者選択</span>
                                </span>
                                </button>
                            </p>
                        </div><!--selection-->
                    <?php endif; ?>
                </div><!--center-->

                <div class="g-main-right<?= $timeRecorderData["個人認証方式ﾌﾗｸﾞ"] === Tbf230Controller::ALWAYS_FACE ? ' g-main-always' : '' ?>">
                    <div class="g-clock">
                        <?php if ($duplicateMessage !== "") { ?>
                            <p class="g-clock_check"><?= h($duplicateMessage) ?></p>
                        <?php } ?>
                        <p class="g-clock_date">
                            <span id="clockYear"></span>年<span id="clockMonth"></span>月<span
                                id="clockDate"></span>日<span
                                id="clockDay"></span></p>
                        <p class="g-clock-time"><span id="clockHour"></span>:<span id="clockMinute"></span>:<span
                                id="clockSecond" class="g-clock-time_small"></span></p>
                        <p id="commitWaitMessage" class="g-clock_error">確定ボタンを押してください</p>
                        <p id="notCriticalErrorMessage" class="g-clock_error"></p>
                    </div><!--clock-->
                </div><!--right-->
            </div><!--inner-->
        </div><!--main-->

        <?php echo $this->element($bottomElementFile); ?>

        <?php /*▼▼▼ 隠し項目 ▼▼▼*/ ?>
        <?php /*企業CD*/ ?>
        <input type="hidden" id="hidKigyoCode" name="hidKigyoCode" value="<?= h($headerData['企業CD']) ?>">
        <?php /*店舗CD*/ ?>
        <input type="hidden" id="hidTenpoCode" name="hidTenpoCode" value="<?= h($headerData['店舗CD']) ?>">
        <?php /*タイムレコーダー利用モード*/ ?>
        <input type="hidden" id="hidUseMode" name="hidUseMode" value="<?= h($timeRecorderData['利用ﾓｰﾄﾞ区分']) ?>">
        <?php /*部署移動区分*/ ?>
        <input type="hidden" id="hidBushoChangeKubun" name="hidBushoChangeKubun"
               value="<?= h($timeRecorderData['部署移動区分']) ?>">
        <?php /*従業員表示区分*/ ?>
        <input type="hidden" id="hidEmployeeDisplayKubun" name="hidEmployeeDisplayKubun"
               value="<?= h($timeRecorderData['従業員表示区分']) ?>">
        <?php /*パスワード区分*/ ?>
        <input type="hidden" id="hidUsePasswordFlg" name="hidUsePasswordFlg"
               value="<?= h($timeRecorderData['個人認証方式ﾌﾗｸﾞ']) ?>">
        <?php /*勤怠一覧出力区分*/ ?>
        <input type="hidden" id="hidWorkingReportKubun" name="hidWorkingReportKubun"
               value="<?= h($timeRecorderData['勤怠一覧出力区分']) ?>">
        <?php /*パスワード変更区分*/ ?>
        <input type="hidden" id="hidChangePasswordKubun" name="hidChangePasswordKubun" value="2">

        <?php /*社員CD*/ ?>
        <input type="hidden" id="hidEmployeeCode" name="hidEmployeeCode" value="">
        <?php /*ユーザーID*/ ?>
        <input type="hidden" id="hidUserId" name="hidUserId" value="<?= h($userId) ?>">

        <?php /*日付情報*/ ?>
        <?php /*サーバー日付*/ ?>
        <input type="hidden" id="hidServerNowTime" name="hidSeverNowTime" value="<?= h($now) ?>">
        <?php /*ローカル日付とサーバー日付の差分*/ ?>
        <input type="hidden" id="hidDiffLocalServerTime" name="hidDiffLocalServerTime" value="">
        <?php /*前日日付*/ ?>
        <input type="hidden" id="hidYesterday" name="hidYesterday" value="<?= h($kintaiMasterData['前日日付']) ?>">
        <?php /*当日日付*/ ?>
        <input type="hidden" id="hidToday" name="hidToday" value="<?= h($kintaiMasterData['本日日付']) ?>">
        <?php /*翌日日付*/ ?>
        <input type="hidden" id="hidTomorrow" name="hidTomorrow" value="<?= h($kintaiMasterData['翌日日付']) ?>">
        <?php /*前日判定ﾌﾗｸﾞ*/ ?>
        <input type="hidden" id="hidYesterdayFlg" name="hidYesterdayFlg" value="0">
        <?php /*保持用当日日付*/ ?>
        <input type="hidden" id="hidBaseToday" name="hidBaseToday" value="<?= h($kintaiMasterData['本日日付']) ?>">
        <?php /*従業員選択時日時*/ ?>
        <input type="hidden" id="hidSelectedEmployeeDateTime" name="hidSelectedEmployeeDateTime" value="">
        <?php /*日付切替時間*/ ?>
        <input type="hidden" id="hidSwitchTime" name="hidSwitchTime" value="<?= h($kintaiMasterData['日付切替時刻']) ?>">
        <?php /*日付切替区分*/ ?>
        <input type="hidden" id="hidSwitchKubun" name="hidSwitchKubun"
               value="<?= h($kintaiMasterData['日付切替区分']) ?>">
        <?php /*打刻まるめ区分*/ ?>
        <input type="hidden" id="hidSecRoundKubun" name="hidSecRoundKubun"
               value="<?= h($kintaiMasterData['打刻まるめ区分']) ?>">

        <?php /*打刻入力済み情報*/ ?>
        <?php /*出勤時刻*/ ?>
        <input type="hidden" id="hidTimeIn" name="hidTimeIn" value="">
        <?php /*退勤時刻*/ ?>
        <input type="hidden" id="hidTimeOut" name="hidTimeOut" value="">
        <?php /*入店時刻*/ ?>
        <input type="hidden" id="hidTimeStoreIn" name="hidTimeStoreIn" value="">
        <?php /*退店時刻*/ ?>
        <input type="hidden" id="hidTimeStoreOut" name="hidTimeStoreOut" value="">
        <?php /*休憩1開始*/ ?>
        <input type="hidden" id="hidTimeRest1Start" name="hidTimeRest1Start" value="">
        <?php /*休憩1終了*/ ?>
        <input type="hidden" id="hidTimeRest1End" name="hidTimeRest1End" value="">
        <?php /*休憩2開始*/ ?>
        <input type="hidden" id="hidTimeRest2Start" name="hidTimeRest2Start" value="">
        <?php /*休憩2終了*/ ?>
        <input type="hidden" id="hidTimeRest2End" name="hidTimeRest2End" value="">
        <?php /*休憩3開始*/ ?>
        <input type="hidden" id="hidTimeRest3Start" name="hidTimeRest3Start" value="">
        <?php /*休憩3終了*/ ?>
        <input type="hidden" id="hidTimeRest3End" name="hidTimeRest3End" value="">
        <?php /*表示休憩開始*/ ?>
        <input type="hidden" id="hidTimeRestDisplayStart" name="hidTimeRestDisplayStart" value="">
        <?php /*表示休憩終了*/ ?>
        <input type="hidden" id="hidTimeRestDisplayEnd" name="hidTimeRestDisplayEnd" value="">
        <?php /*カウント1数*/ ?>
        <input type="hidden" id="hidAlreadyCount1" name="hidAlreadyCount1" value="">
        <?php /*カウント2数*/ ?>
        <input type="hidden" id="hidAlreadyCount2" name="hidAlreadyCount2" value="">
        <?php /*カウント3数*/ ?>
        <input type="hidden" id="hidAlreadyCount3" name="hidAlreadyCount3" value="">
        <?php /*現在選択中の部署名称*/ ?>
        <input type="hidden" id="hidBushoName" name="hidBushoName" value="">
        <?php /*現在選択中の部署CD*/ ?>
        <input type="hidden" id="hidBushoCode" name="hidBushoCode" value="">

        <?php /*出勤時刻ボタン制御*/ ?>
        <input type="hidden" id="hidTimeInButtonDisplay" name="hidTimeInButtonDisplay" value="">
        <?php /*退勤時刻ボタン制御*/ ?>
        <input type="hidden" id="hidTimeOutButtonDisplay" name="hidTimeOutButtonDisplay" value="">
        <?php /*入店時刻ボタン制御*/ ?>
        <input type="hidden" id="hidTimeStoreInButtonDisplay" name="hidTimeStoreInButtonDisplay" value="">
        <?php /*退店時刻ボタン制御*/ ?>
        <input type="hidden" id="hidTimeStoreOutButtonDisplay" name="hidTimeStoreOutButtonDisplay" value="">
        <?php /*休憩開始ボタン制御*/ ?>
        <input type="hidden" id="hidTimeRestStartButtonDisplay" name="hidTimeRestStartButtonDisplay" value="">
        <?php /*休憩終了ボタン制御*/ ?>
        <input type="hidden" id="hidTimeRestEndButtonDisplay" name="hidTimeRestEndButtonDisplay" value="">
        <?php /*休憩支援ボタン制御*/ ?>
        <input type="hidden" id="hidTimeRestMinute1ButtonDisplay" name="hidTimeRestMinute1ButtonDisplay" value="">
        <input type="hidden" id="hidTimeRestMinute2ButtonDisplay" name="hidTimeRestMinute2ButtonDisplay" value="">

        <?php /*出勤時刻ボタン色情報制御*/ ?>
        <input type="hidden" id="hidTimeInButtonDisplayColor" name="hidTimeInButtonDisplayColor" value="">
        <?php /*退勤時刻ボタン色情報制御*/ ?>
        <input type="hidden" id="hidTimeOutButtonDisplayColor" name="hidTimeOutButtonDisplayColor" value="">
        <?php /*入店時刻ボタン色情報制御*/ ?>
        <input type="hidden" id="hidTimeStoreInButtonDisplayColor" name="hidTimeStoreInButtonDisplayColor" value="">
        <?php /*退店時刻ボタン色情報制御*/ ?>
        <input type="hidden" id="hidTimeStoreOutButtonDisplayColor" name="hidTimeStoreOutButtonDisplayColor" value="">
        <?php /*休憩開始ボタン色情報制御*/ ?>
        <input type="hidden" id="hidTimeRestStartButtonDisplayColor" name="hidTimeRestStartButtonDisplayColor" value="">
        <?php /*休憩終了ボタン色情報制御*/ ?>
        <input type="hidden" id="hidTimeRestEndButtonDisplayColor" name="hidTimeRestEndButtonDisplayColor" value="">
        <?php /*休憩支援ボタン色情報制御*/ ?>
        <input type="hidden" id="hidTimeRestMinute1ButtonDisplayColor" name="hidTimeRestMinute1ButtonDisplayColor"
               value="">
        <input type="hidden" id="hidTimeRestMinute2ButtonDisplayColor" name="hidTimeRestMinute2ButtonDisplayColor"
               value="">

        <?php /*現在打刻している区分*/ ?>
        <input type="hidden" id="hidNowDakokuKubun" name="hidNowDakokuKubun" value="">

        <?php /*打刻情報*/ ?>
        <?php /*出勤まるめ分*/ ?>
        <input type="hidden" id="hidRoundTimeIn" name="hidRoundTimeIn" value="">
        <?php /*退勤まるめ分*/ ?>
        <input type="hidden" id="hidRoundTimeOut" name="hidRoundTimeOut" value="">
        <?php /*休憩まるめ分*/ ?>
        <input type="hidden" id="hidRoundTimeRest" name="hidRoundTimeRest" value="">
        <?php /*入店まるめ分*/ ?>
        <input type="hidden" id="hidRoundTimeStoreIn" name="hidRoundTimeStoreIn" value="">
        <?php /*退店まるめ分*/ ?>
        <input type="hidden" id="hidRoundTimeStoreOut" name="hidRoundTimeStoreOut" value="">
        <?php /*打刻日時*/ ?>
        <input type="hidden" id="hidDakokuTime" name="hidDakokuTime" value="">
        <?php /*打刻区分*/ ?>
        <input type="hidden" id="hidDakokuKubun" name="hidDakokuKubun" value="">
        <?php /*まるめ時刻*/ ?>
        <input type="hidden" id="hidRoundTime" name="hidRoundTime" value="">
        <?php /*カウント1数*/ ?>
        <input type="hidden" id="hidCount1" name="hidCount1" value="0">
        <?php /*カウント2数*/ ?>
        <input type="hidden" id="hidCount2" name="hidCount2" value="0">
        <?php /*カウント3数*/ ?>
        <input type="hidden" id="hidCount3" name="hidCount3" value="0">
        <?php /*休憩支援分*/ ?>
        <input type="hidden" id="hidRestMinuteSumMinutes" name="hidRestMinuteSumMinutes" value="0">
        <?php /*選択部署*/ ?>
        <input type="hidden" id="hidChangeBushoCode" name="hidChangeBushoCode" value="">

        <?php /*入力チェック用*/ ?>
        <?php /*入店の打刻時間*/ ?>
        <input type="hidden" id="hidCheckTimeStoreIn" name="hidCheckTimeStoreIn" value="">
        <?= $this->AspitFood->hidden('hidBushoLayerContinueFlag', ['value' => '0']) ?>

        <?php /*GPS情報*/ ?>
        <?php /*GPSを使用しているかどうか*/ ?>
        <input type="hidden" id="hidUseGps" name="hidUseGps" value="">
        <?php /*現在の緯度*/ ?>
        <input type="hidden" id="hidGpsLatitude" name="hidGpsLatitude" value="">
        <?php /*現在の経度*/ ?>
        <input type="hidden" id="hidGpsLongitude" name="hidGpsLongitude" value="">
        <?php /*現在の誤差*/ ?>
        <input type="hidden" id="hidGpsDiff" name="hidGpsDiff" value="">
        <?php /*マスタの緯度*/ ?>
        <input type="hidden" id="hidGpsMasterLatitude" name="hidGpsMasterLatitude" value="<?= h($gps['緯度']) ?>">
        <?php /*マスタの経度*/ ?>
        <input type="hidden" id="hidGpsMasterLongitude" name="hidGpsMasterLongitude" value="<?= h($gps['経度']) ?>">
        <?php /*マスタの許可範囲(半径○m)*/ ?>
        <input type="hidden" id="hidGpsMasterRange" name="hidGpsMasterRange" value="<?= h($gps['使用許可範囲']) ?>">
        <?php if (in_array($timeRecorderData['個人認証方式ﾌﾗｸﾞ'], ['4', '5'], true)): ?>
            <input type="hidden" id="hidIdentificationId" name="identificationId" value="">
        <?php endif; ?>

        <?= $this->Form->end(); ?>
    </div><!--container-->
</div><!--wrapper-->

<?php /*▼▼▼ ソフトウェアキーボード ▼▼▼*/ ?>
<div id="softwareKeyboardBottom" class="display-none"></div>
<div id="softwareKeyboard" class="g-content g-content--bg_dark display-none">
    <div class="g-content_inner u-inner">
        <div class="g-close">
            <p class="g-close_item">
                <button type="button" class="g-close_box keyboard-button keyboard-close">
                    <span class="g-close_cells">
                        <span class="g-close_cell">
                            <span class="g-close_name">閉じる</span>
                        </span>
                    </span>
                </button>
            </p>
        </div><!--close-->

        <div class="c-count">
            <div class="c-count-clear">
                <P class="c-count-button">
                    <button type="button"
                            class="c-count-button_box keyboard-button keyboard-button keyboard-clear">
                        <span class="c-count-button_cells">
                            <span class="c-count-button_cell">
                                <span class="c-count-button_name">全て<br>クリア</span>
                            </span>
                        </span>
                    </button>
                </P>
            </div><!--clear-->

            <div class="c-count-number">
                <div class="c-count-number_content">
                    <ol class="c-count-number_items">
                        <li class="c-count-number_item c-count-button">
                            <button type="button"
                                    class="c-count-button_box keyboard-button keyboard-num"
                                    data-num="1">
                                <span class="c-count-button_cells">
                                    <span class="c-count-button_cell">
                                        <img src="../../img/Food/TimeRecorder/number_1.png" alt="1">
                                    </span>
                                </span>
                            </button>
                        </li>
                        <li class="c-count-number_item c-count-button">
                            <button type="button"
                                    class="c-count-button_box keyboard-button keyboard-num"
                                    data-num="2">
                                <span class="c-count-button_cells">
                                    <span class="c-count-button_cell">
                                        <img src="../../img/Food/TimeRecorder/number_2.png" alt="2">
                                    </span>
                                </span>
                            </button>
                        </li>
                        <li class="c-count-number_item c-count-button">
                            <button type="button"
                                    class="c-count-button_box keyboard-button keyboard-num"
                                    data-num="3">
                                <span class="c-count-button_cells">
                                    <span class="c-count-button_cell">
                                        <img src="../../img/Food/TimeRecorder/number_3.png" alt="3">
                                    </span>
                                </span>
                            </button>
                        </li>
                        <li class="c-count-number_item c-count-button">
                            <button type="button"
                                    class="c-count-button_box keyboard-button keyboard-num"
                                    data-num="4">
                                <span class="c-count-button_cells">
                                    <span class="c-count-button_cell">
                                        <img src="../../img/Food/TimeRecorder/number_4.png" alt="4">
                                    </span>
                                </span>
                            </button>
                        </li>
                        <li class="c-count-number_item c-count-button">
                            <button type="button"
                                    class="c-count-button_box keyboard-button keyboard-num"
                                    data-num="5">
                                <span class="c-count-button_cells">
                                    <span class="c-count-button_cell">
                                        <img src="../../img/Food/TimeRecorder/number_5.png" alt="5">
                                    </span>
                                </span>
                            </button>
                        </li>
                        <li class="c-count-number_item c-count-button">
                            <button type="button"
                                    class="c-count-button_box keyboard-button keyboard-num"
                                    data-num="6">
                                <span class="c-count-button_cells">
                                    <span class="c-count-button_cell">
                                        <img src="../../img/Food/TimeRecorder/number_6.png" alt="6">
                                    </span>
                                </span>
                            </button>
                        </li>
                        <li class="c-count-number_item c-count-button">
                            <button type="button"
                                    class="c-count-button_box keyboard-button keyboard-num"
                                    data-num="7">
                                <span class="c-count-button_cells">
                                    <span class="c-count-button_cell">
                                        <img src="../../img/Food/TimeRecorder/number_7.png" alt="7">
                                    </span>
                                </span>
                            </button>
                        </li>
                        <li class="c-count-number_item c-count-button">
                            <button type="button"
                                    class="c-count-button_box keyboard-button keyboard-num"
                                    data-num="8">
                                <span class="c-count-button_cells">
                                    <span class="c-count-button_cell">
                                        <img src="../../img/Food/TimeRecorder/number_8.png" alt="8">
                                    </span>
                                </span>
                            </button>
                        </li>
                        <li class="c-count-number_item c-count-button">
                            <button type="button"
                                    class="c-count-button_box keyboard-button keyboard-num"
                                    data-num="9">
                                <span class="c-count-button_cells">
                                    <span class="c-count-button_cell">
                                        <img src="../../img/Food/TimeRecorder/number_9.png" alt="9">
                                    </span>
                                </span>
                            </button>
                        </li>
                        <li class="c-count-number_item c-count-button">
                            <button type="button"
                                    class="c-count-button_box keyboard-button keyboard-num"
                                    data-num="0">
                                <span class="c-count-button_cells">
                                    <span class="c-count-button_cell">
                                        <img src="../../img/Food/TimeRecorder/number_0.png" alt="0">
                                    </span>
                                </span>
                            </button>
                        </li>
                    </ol>
                </div>
            </div><!--number-->

            <div class="c-count-submit">
                <p class="c-count-submit_button c-button c-button--size_5 c-button--color_3">
                    <button type="button" class="c-button_box keyboard-button keyboard-search">
                        <span class="c-button_cells">
                            <span class="c-button_cell">
                                <span class="c-button_name">検 索</span>
                            </span>
                        </span>
                    </button>
                </p>
            </div><!--submit-->
        </div><!--count-->
        <?php /*ソフトウェアキーボード入力対象*/ ?>
        <input type="hidden" id="inputKeyboardType" name="inputKeyboardType" value="">
    </div><!--inner-->
</div><!--content-->

<?php /*▼▼▼ エラーメッセージ表示領域 ▼▼▼*/ ?>
<div id="unknownMessageLayer" class="display-none">
    <div class="critical-message"></div>
</div>

<?= $this->Form->create(NULL, ['id' => 'downloadFileForm', 'type' => 'post', 'url' => $this->Url->build(['action' => 'downloadFile', '_base' => false])]); ?>
<?= $this->AspitFood->hidden('fileName'); ?>
<?= $this->AspitFood->hidden('isFileServer'); ?>
<?= $this->Form->end(); ?>


<?php /*▼▼▼ 勤務中一覧表示用フォーム ▼▼▼*/ ?>
<?= $this->Form->create(NULL, ['id' => 'formTbf231', 'type' => 'post', 'target' => 'workingListWindow']); ?>
<?php /*ﾀｲﾑﾚｺｰﾀﾞｰから開くﾌﾗｸﾞ*/ ?>
<input type="hidden" name="hidSearchFromView" value="1">
<?php /*勤怠一覧出力区分*/ ?>
<input type="hidden" name="hidWorkingReportKubun"
       value="<?= h($timeRecorderData['勤怠一覧出力区分']) ?>">
<?= $this->Form->end(); ?>

<?php /*▼▼▼ 制限ログオフフォーム ▼▼▼*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'restrictedLogoffForm', 'url' => '/api/auth/restrictedLogoff', 'type' => 'post']); ?>
<?= $this->AspitFood->hidden('restrictedLogonKey', ['val' => 'timeRecorderId']); ?>
<?= $this->AspitFood->formEnd(); ?>
