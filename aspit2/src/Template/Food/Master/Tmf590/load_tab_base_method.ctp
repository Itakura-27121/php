<?php
//インポート
use App\Common\Enum\UserType;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $baseInformationDataList
 * @var bool          $isExistFcSetting
 * @var array         $meisaiFormData
 * @var string        $minYear
 * @var string        $maxYear
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 * @version  Rev 19.3.13  No.17_089 勤怠大改修PJ_3次（s-682） by 力久
 * @version  Rev 21.8.12  No.230 シフト管理表示用社員CD使用可能対応（s-1101） by 倉元
 * @version  Rev 21.9.29  No.243 勤怠シフトアプリ by 川上
 * @version  Rev 23.10.23 V2A9-512 時間外計算機能の機能向上（s-1216） by 松本
 * @version  Rev 24.1.26  V2A9-276 有休管理新機能の追加（s-1106） by 松本
 */
?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
<div class="width-1050px" id="content_full">
    <?php if ($baseInformationDataList['勤怠シフトアプリ使用フラグ'] == 0): ?>
    <div class="criteria-tab-area flexbox-space-between width-600px">
        <?php else: ?>
        <div class="criteria-tab-area flexbox-space-between width-750px">
            <?php endif; ?>
            <div id="loadTabBaseMethod" class="criteria-tab-item criteria-tab-item-on">基本情報</div>
            <div id="loadTabPersonalCostTrain" class="criteria-tab-item criteria-tab-item-off">人件費・研修</div>
            <div id="loadTabTimeRecorder" class="criteria-tab-item criteria-tab-item-off">タイムレコーダー</div>
            <div id="loadTabShift" class="criteria-tab-item criteria-tab-item-off">シフト</div>
            <?php if ($baseInformationDataList['勤怠シフトアプリ使用フラグ'] == 1): ?>
                <div id="loadTabApp" class="criteria-tab-item criteria-tab-item-off">アプリ</div>
            <?php endif; ?>

        </div>

        <?php /***********************************************************/ ?>
        <?php /*                       基本情報                          */ ?>
        <?php /***********************************************************/ ?>
        <div class="criteria-tab-content" id="criteriaTabContent_1">
            <table id="detailTable_loadTabBaseSetting" class="criteria-table">

                <?php /*▼▼▼ 勤怠締日 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label">
                        勤怠締日
                    </td>
                    <td class="criteria-cell-label center-text">
                        社員
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->select('shimeDayShain', $meisaiFormData['shimeDayList'], ['val' => $baseInformationDataList['締日']]); ?>
                        <?= $this->AspitFood->radio('getsudoFlag', ['0' => '開始月', '1' => '終了月'], ['val' => $baseInformationDataList['月度ﾌﾗｸﾞ']]); ?>
                    </td>
                    <td class="criteria-cell-label center-text">
                        ＰＡ
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->select('shimeDayPA', $meisaiFormData['shimeDayList'], ['val' => $baseInformationDataList['締日PA']]); ?>
                        <?= $this->AspitFood->radio('getsudoFlagPA', ['0' => '開始月', '1' => '終了月'], ['val' => $baseInformationDataList['月度ﾌﾗｸﾞPA']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ 人件費累計開始日 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label">
                        人件費累計開始日
                    </td>
                    <td class="criteria-cell-label center-text">
                        社員
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->numberselect('personalCostTotalStartDayShain', [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12], ['val' => $baseInformationDataList['人件費累計開始日']]); ?>
                        月度　
                        <span id="lblNendoStartDayShain"></span>
                    </td>
                    <td class="criteria-cell-label center-text">
                        ＰＡ
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->numberselect('personalCostTotalStartDayPA', [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12], ['val' => $baseInformationDataList['人件費累計開始日PA']]); ?>
                        月度　
                        <span id="lblNendoStartDayPA"></span>
                    </td>
                </tr>

                <?php /*▼▼▼ 日付切替時刻 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label" rowspan="2">
                        日付切替設定
                        <div id="tenpoSettingDateChangeSetting" class="reset-criteria-button text-button tenpoSettingSize">
                            店舗設定
                        </div>
                    </td>
                    <td class="criteria-cell-label center-text">
                        日付切替時刻
                    </td>
                    <td class="width-650px" colspan="6">
                        <?= $this->AspitFood->select('dateChangeTimeHour', $meisaiFormData['hourList'], ['val' => substr($baseInformationDataList['日付切替時刻'], 0, 2)]); ?>
                        ：
                        <?= $this->AspitFood->select('dateChangeTimeMinute', $meisaiFormData['minuteList'], ['val' => substr($baseInformationDataList['日付切替時刻'], -2)]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label center-text">
                        日付切替区分
                    </td>
                    <td colspan="6">
                        <div id="divDateChangeKubun">
                            <?= $this->AspitFood->radio('dateChangeKubun', ['0' => '日付切替時刻までを前日として扱う', '1' => '日付切替時刻までを当日として扱う'], ['val' => $baseInformationDataList['日付切替区分']]); ?>
                        </div>
                    </td>
                </tr>

                <?php /*▼▼▼ 部署管理単位 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label">
                        部署管理単位
                    </td>
                    <td colspan="7">
                        <?= $this->AspitFood->radio('bushoControlUnit', ['0' => '企業単位で管理', '1' => '店舗単位で管理'], ['val' => $baseInformationDataList['部署管理単位']]); ?>

                    </td>
                </tr>

                <?php /*▼▼▼ 従業員登録確認機能 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label">
                        従業員登録確認機能
                    </td>
                    <td colspan="7">
                        <?= $this->AspitFood->radio('employeeInsertCheckAction', ['0' => '使用しない', '1' => '使用する'], ['val' => $baseInformationDataList['従業員登録確認機能']]); ?>

                    </td>
                </tr>

                <?php /*▼▼▼ 入退社前後猶予期間 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label">
                        入退社前後猶予期間
                    </td>
                    <td class="criteria-cell-label center-text">
                        入社前
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->text('enterCompanyWaitTerm', 2, ['class' => 'numeric-4', 'value' => $baseInformationDataList['入社前猶予期間']]); ?>
                        日
                    </td>
                    <td class="criteria-cell-label center-text">
                        退社後
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->text('leaveCompanyWaitTerm', 2, ['class' => 'numeric-4', 'value' => $baseInformationDataList['退社後猶予期間']]); ?>
                        日
                    </td>
                </tr>

                <?php /*▼▼▼ 勤怠データ修正 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label" rowspan="2">
                        勤怠データ修正<br>(店舗起動時)
                        <br>
                        <div id="tenpoSettingKintaiDataRetouch" class="reset-criteria-button text-button tenpoSettingSize">
                            店舗設定
                        </div>
                    </td>
                    <td class="criteria-cell-label center-text">
                        WEB修正
                    </td>
                    <td colspan="7">
                        <?= $this->AspitFood->radio('kintaiDataRetouchWeb', ['0' => '修正可', '1' => 'PAのみ修正可', '2' => '修正不可'], ['val' => $baseInformationDataList['WEB修正区分']]); ?>
                    </td>

                </tr>
                <tr>
                    <td class="criteria-cell-label center-text">
                        社員表示
                    </td>
                    <td colspan="7">
                        <?= $this->AspitFood->radio('kintaiDataRetouchShainDisplay', ['0' => '表示', '1' => '非表示'], ['val' => $baseInformationDataList['勤怠修正区分']]); ?>

                    </td>
                </tr>

                <?php /*▼▼▼ 勤怠データ確認単位 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label" rowspan="2">
                        勤怠データ確認単位
                    </td>
                    <td class="criteria-cell-label center-text">
                        単位
                    </td>
                    <td colspan="7">
                        <?= $this->AspitFood->radio('kintaiDataCheckUnit_Unit', ['0' => '使用しない', '3' => '店舗単位', '1' => '店舗単位(従業員ごとの確認機能付き)', '2' => '社員/PA単位'], ['val' => $baseInformationDataList['勤怠確認区分']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label center-text">
                        エラー
                    </td>
                    <td colspan="7">
                        エラーデータがある場合、
                        <?= $this->AspitFood->radio('kintaiDataCheckUnit_Error', ['0' => '確認可', '1' => '確認不可'], ['val' => $baseInformationDataList['勤怠確認ｴﾗｰﾌﾗｸﾞ']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ 端数処理 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label">
                        端数処理
                    </td>
                    <td class="criteria-cell-label width-80px center-text">
                        出勤時間
                    </td>
                    <td class="width-80px">
                        <?= $this->AspitFood->select('hasuShoriWorkStart', $meisaiFormData['roundMinuteList'], ['val' => $baseInformationDataList['出勤時間まるめ分']]); ?>
                        分
                    </td>
                    <td class="criteria-cell-label width-80px center-text">
                        退勤時間
                    </td>
                    <td class="width-80px">
                        <?= $this->AspitFood->select('hasuShoriWorkEnd', $meisaiFormData['roundMinuteList'], ['val' => $baseInformationDataList['退勤時間まるめ分']]); ?>
                        分
                    </td>
                    <td class="criteria-cell-label width-80px center-text">
                        休憩時間
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->select('hasuShoriRestTime', $meisaiFormData['roundMinuteList'], ['val' => $baseInformationDataList['休憩時間まるめ分']]); ?>
                        分
                        <?= $this->AspitFood->radio('hasuShoriRestTimeKubun', ['0' => '前後', '1' => '前', '2' => '後'], ['val' => $baseInformationDataList['休憩時間まるめ区分']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ 応援時端数処理 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label">
                        応援時端数処理
                    </td>
                    <td colspan="7">
                        <?= $this->AspitFood->radio('ouenRoundKubun', ['1' => '出退勤にあわせる', '2' => '休憩にあわせる'], ['val' => $baseInformationDataList['応援時端数処理']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ 時間表示方法 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label">
                        時間表示方法
                    </td>
                    <td colspan="7">
                        <?= $this->AspitFood->radio('timeDisplayMethod', ['1' => '１０進法表示(99.99時間)', '2' => '６０進法表示(時間：分)'], ['val' => $baseInformationDataList['時間表示方法']]); ?>

                    </td>
                </tr>

                <?php /*▼▼▼ 年次有給休暇管理 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label">
                        年次有給休暇管理
                    </td>
                    <td colspan="7">
                        <?= $this->AspitFood->radio('gainfulControlSettingFlag', ['0' => '管理しない', '1' => '管理する(自動付与しない)', '2' => '管理する(自動付与する)'], ['val' => $baseInformationDataList['年次有給休暇管理']]); ?>
                        <br>有休取得不足従業員抽出月数：次回付与日まで残り
                        <?= $this->AspitFood->numberselect('monthsForEmployeeFilter', range(1, 6), ['val' => $baseInformationDataList['有休取得状況検索条件']]); ?>
                        カ月以内かつ有休取得日数が5日に満たない従業員を抽出
                    </td>
                </tr>

                <?php /*▼▼▼ 単価時間帯名称 ▼▼▼*/ ?>
                <?php /*▼▼▼ 単価時間帯使用数 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label" rowspan="5">
                        単価時間帯名称
                        <br>(全角５文字まで)
                        <br>
                        <div id="tankaTimeNameSetting" class="reset-criteria-button text-button tenpoSettingSize">
                            店舗設定
                        </div>
                    </td>
                    <td class="criteria-cell-label center-text">
                        使用個数
                    </td>
                    <td colspan="6">
                        <?= $this->AspitFood->numberselect('tankaTimeRangeUsingCount', [1, 2, 3, 4], ['val' => $baseInformationDataList['単価時間帯使用数']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ 単価時間帯名称 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label center-text">
                        時間帯１
                    </td>
                    <td colspan="6">
                        <?= $this->AspitFood->text('tankaTimeRangeName1', 10, ['class' => 'width-full width-150px', 'value' => $baseInformationDataList['単価時間帯1名称']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label center-text">
                        時間帯２
                    </td>
                    <td colspan="6">
                        <?= $this->AspitFood->text('tankaTimeRangeName2', 10, ['class' => 'width-full width-150px', 'value' => $baseInformationDataList['単価時間帯2名称']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label center-text">
                        時間帯３
                    </td>
                    <td colspan="6">
                        <?= $this->AspitFood->text('tankaTimeRangeName3', 10, ['class' => 'width-full width-150px', 'value' => $baseInformationDataList['単価時間帯3名称']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label center-text">
                        時間帯４
                    </td>
                    <td colspan="6">
                        <?= $this->AspitFood->text('tankaTimeRangeName4', 10, ['class' => 'width-full width-150px', 'value' => $baseInformationDataList['単価時間帯4名称']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ カウント設定 ▼▼▼*/ ?>
                <?php /*▼▼▼ カウント使用数 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label" rowspan="6">
                        カウント設定
                        <br>(全角５文字まで)
                        <br>
                        <div id="tenpoSettingCountSetting" class="reset-criteria-button text-button tenpoSettingSize">
                            店舗設定
                        </div>
                    </td>
                    <td class="criteria-cell-label center-text">
                        使用個数
                    </td>
                    <td colspan="6">
                        <?= $this->AspitFood->numberselect('countUsingCount', [1, 2, 3, 4, 5], ['val' => $baseInformationDataList['カウント使用数']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ カウント名称　カウント単価　カウント計上区分 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label center-text">
                        カウント１
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->text('countName1', 10, ['class' => 'width-full width-150px', 'value' => $baseInformationDataList['ｶｳﾝﾄ1名称']]); ?>
                    </td>
                    <td class="criteria-cell-label center-text">
                        単価計上１
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->text('countTanka1', 6, ['class' => 'numeric-7', 'value' => (int)$baseInformationDataList['ｶｳﾝﾄ1単価'] !== 0 ? (int)$baseInformationDataList['ｶｳﾝﾄ1単価'] : '']); ?>
                        <?= $this->AspitFood->radio('countCalculateMethod1', ['0' => '支払(＋)', '1' => '徴収(－)'], ['val' => $baseInformationDataList['ｶｳﾝﾄ1計上区分']]); ?>
                    </td>
                </tr>

                <tr>
                    <td class="criteria-cell-label center-text">
                        カウント２
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->text('countName2', 10, ['class' => 'width-full width-150px', 'value' => $baseInformationDataList['ｶｳﾝﾄ2名称']]); ?>
                    </td>
                    <td class="criteria-cell-label center-text">
                        単価計上２
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->text('countTanka2', 6, ['class' => 'numeric-7', 'value' => (int)$baseInformationDataList['ｶｳﾝﾄ2単価'] !== 0 ? (int)$baseInformationDataList['ｶｳﾝﾄ2単価'] : '']); ?>
                        <?= $this->AspitFood->radio('countCalculateMethod2', ['0' => '支払(＋)', '1' => '徴収(－)'], ['val' => $baseInformationDataList['ｶｳﾝﾄ2計上区分']]); ?>
                    </td>
                </tr>

                <tr>
                    <td class="criteria-cell-label center-text">
                        カウント３
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->text('countName3', 10, ['class' => 'width-full width-150px', 'value' => $baseInformationDataList['ｶｳﾝﾄ3名称']]); ?>
                    </td>
                    <td class="criteria-cell-label center-text">
                        単価計上３
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->text('countTanka3', 6, ['class' => 'numeric-7', 'value' => (int)$baseInformationDataList['ｶｳﾝﾄ3単価'] !== 0 ? (int)$baseInformationDataList['ｶｳﾝﾄ3単価'] : '']); ?>
                        <?= $this->AspitFood->radio('countCalculateMethod3', ['0' => '支払(＋)', '1' => '徴収(－)'], ['val' => $baseInformationDataList['ｶｳﾝﾄ3計上区分']]); ?>
                    </td>
                </tr>

                <tr>
                    <td class="criteria-cell-label center-text">
                        カウント４
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->text('countName4', 10, ['class' => 'width-full width-150px', 'value' => $baseInformationDataList['ｶｳﾝﾄ4名称']]); ?>
                    </td>
                    <td class="criteria-cell-label center-text">
                        単価計上４
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->text('countTanka4', 6, ['class' => 'numeric-7', 'value' => (int)$baseInformationDataList['ｶｳﾝﾄ4単価'] !== 0 ? (int)$baseInformationDataList['ｶｳﾝﾄ4単価'] : '']); ?>
                        <?= $this->AspitFood->radio('countCalculateMethod4', ['0' => '支払(＋)', '1' => '徴収(－)'], ['val' => $baseInformationDataList['ｶｳﾝﾄ4計上区分']]); ?>
                    </td>
                </tr>

                <tr>
                    <td class="criteria-cell-label center-text">
                        カウント５
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->text('countName5', 10, ['class' => 'width-full width-150px', 'value' => $baseInformationDataList['ｶｳﾝﾄ5名称']]); ?>
                    </td>
                    <td class="criteria-cell-label center-text">
                        単価計上５
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->text('countTanka5', 6, ['class' => 'numeric-7', 'value' => (int)$baseInformationDataList['ｶｳﾝﾄ5単価'] !== 0 ? (int)$baseInformationDataList['ｶｳﾝﾄ5単価'] : '']); ?>
                        <?= $this->AspitFood->radio('countCalculateMethod5', ['0' => '支払(＋)', '1' => '徴収(－)'], ['val' => $baseInformationDataList['ｶｳﾝﾄ5計上区分']]); ?>
                    </td>
                </tr>


                <?php /*▼▼▼ 警告機能 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label">
                        警告機能
                    </td>
                    <td colspan="7">
                        <?= $this->AspitFood->radio('warningSystem', ['0' => '使用しない', '1' => '使用する'], ['val' => $baseInformationDataList['警告使用ﾌﾗｸﾞ']]); ?>

                    </td>
                </tr>

                <?php /*▼▼▼ 勤怠データ再計算 ▼▼▼*/ ?>
                <?php if (true) { ?>
                    <?php /*TODO:elseの処理を残すと戻る*/ ?>
                    <?= $this->AspitFood->hidden('recalculateTimingKubun', ['value' => '1']) ?>
                    <?= $this->AspitFood->hidden('recalculateTimeHour', ['value' => '00']) ?>
                    <?= $this->AspitFood->hidden('recalculateTimeMinute', ['value' => '00']) ?>
                <?php } else { ?>
                    <?php /*TODO:未実装*/ ?>
                    <?php if ($this->getAspitSession()->logonUserType() === UserType::ASPIT) { ?>
                        <?php /*管理者のみ*/ ?>
                        <tr>
                            <td class="criteria-cell-label" rowspan="2">
                                勤怠データ再計算
                            </td>
                            <td class="criteria-cell-label">
                                タイミング
                            </td>
                            <td colspan="7">
                                <?= $this->AspitFood->radio('recalculateTimingKubun', ['1' => '日次', '2' => 'リアルタイム'], ['val' => $baseInformationDataList['再計算タイミング']]); ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">
                                時刻
                            </td>
                            <td colspan="7">
                                <?= $this->AspitFood->select('recalculateTimeHour', $meisaiFormData['hourList'], ['val' => substr($baseInformationDataList['再計算時刻'], 0, 2)]); ?>
                                ：
                                <?= $this->AspitFood->select('recalculateTimeMinute', $meisaiFormData['minuteList'], ['val' => substr($baseInformationDataList['再計算時刻'], -2)]); ?>
                            </td>
                        </tr>
                    <?php } ?>
                <?php } ?>

                <?php /*▼▼▼ 遅刻早退計算方法 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label" rowspan="3">
                        遅刻早退計算方法
                    </td>
                    <td class="criteria-cell-label center-text">
                        社員
                    </td>
                    <td colspan="7">
                        <?= $this->AspitFood->radio('lateEarlyCalculateMethodShain', ['0' => '遅刻早退を使用しない', '4' => '手動で入力', '1' => 'シフトから計算', '2' => '勤怠基本情報から計算', '3' => '日の所定労働時間から計算'], ['val' => $baseInformationDataList['遅刻早退計算区分']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label center-text">
                        パート
                    </td>
                    <td colspan="7">
                        <?= $this->AspitFood->radio('lateEarlyCalculateMethodPart', ['0' => '遅刻早退を使用しない', '4' => '手動で入力', '1' => 'シフトから計算', '2' => '勤怠基本情報から計算', '3' => '日の所定労働時間から計算'], ['val' => $baseInformationDataList['遅刻早退計算区分P']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label center-text">
                        アルバイト
                    </td>
                    <td colspan="7">
                        <?= $this->AspitFood->radio('lateEarlyCalculateMethodArbeit', ['0' => '遅刻早退を使用しない', '4' => '手動で入力', '1' => 'シフトから計算', '2' => '勤怠基本情報から計算', '3' => '日の所定労働時間から計算'], ['val' => $baseInformationDataList['遅刻早退計算区分A']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ 個人情報入力 ▼▼▼*/ ?>
                <?php if (true) { ?>
                    <?php /*TODO:elseの処理を残すと戻る*/ ?>
                    <?= $this->AspitFood->hidden('personalInformationInputKubun', ['value' => '1']) ?>
                <?php } else { ?>
                    <?php /*TODO:未実装*/ ?>
                    <tr>
                        <td class="criteria-cell-label">
                            個人情報入力
                        </td>
                        <td colspan="7">
                            <?= $this->AspitFood->radio('personalInformationInputKubun', ['1' => '入力制御なし', '2' => '本部のみ入力可能'], ['val' => $baseInformationDataList['個人情報入力区分']]); ?>

                        </td>
                    </tr>
                <?php } ?>

                <?php /*▼▼▼ 法定内残業 ▼▼▼*/ ?>
                <?php if (true) { ?>
                    <?= $this->AspitFood->hidden('legalOvertimeWorkKubun', ['value' => '2']) ?>
                <?php } else { ?>
                    <?php /*TODO:当面は画面表示しない*/ ?>
                    <tr>
                        <td class="criteria-cell-label">
                            法定内残業
                        </td>
                        <td colspan="7">
                            <?= $this->AspitFood->radio('legalOvertimeWorkKubun', ['1' => '残業時間としない', '2' => '残業時間とする'], ['val' => $baseInformationDataList['法定内残業区分']]); ?>

                        </td>
                    </tr>
                <?php } ?>

                <?php /*▼▼▼ ＦＣ店舗設定 ▼▼▼*/ ?>
                <?php if ($isExistFcSetting): ?>
                    <tr>
                        <td class="criteria-cell-label center-text" colspan="8">
                            ＦＣ店舗設定
                        </td>
                    </tr>

                    <tr>
                        <td class="criteria-cell-label">
                            勤怠基本設定
                        </td>
                        <td colspan="7">
                            <label>
                                <?= $this->AspitFood->checkbox('fcTenpoSetting', ['id' => 'fcTenpoSetting', 'checked' => $baseInformationDataList['ＦＣ店舗設定']]) ?>
                                管理対象店舗の設定をこの基本マスタに準拠する
                            </label>
                        </td>
                    </tr>
                <?php endif; ?>
            </table>
        </div>

        <?php /***********************************************************/ ?>
        <?php /*                     人件費・研修                        */ ?>
        <?php /***********************************************************/ ?>
        <div class="criteria-tab-content display-none" id="criteriaTabContent_2">
            <table id="detailTable_loadTabPersonalCostTrain" class="criteria-table">
                <?php /*▼▼▼ 人件費適用 ▼▼▼*/ ?>
                <tr>

                    <td class="criteria-cell-label width-50px" rowspan="31">
                        人件費
                    </td>
                    <td class="criteria-cell-label center-text">
                        人件費適用
                    </td>
                    <td colspan="4">
                        <?= $this->AspitFood->radio('personalCostApply', ['0' => '所属店舗情報', '1' => '応援先店舗情報'], ['val' => $baseInformationDataList['人件費適用区分']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ 人件費まるめ ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label center-text">
                        人件費まるめ
                    </td>
                    <td colspan="2">
                        <?= $this->AspitFood->radio('personalCostRound', ['0' => '日でまるめる', '1' => '月でまるめる'], ['val' => $baseInformationDataList['人件費まるめ区分']]); ?>
                    </td>
                    <td class="criteria-cell-label center-text">
                        人件費端数
                    </td>
                    <td>
                        <?= $this->AspitFood->radio('personalCostHasu', ['0' => '切り上げ', '2' => '四捨五入', '1' => '切り捨て'], ['val' => $baseInformationDataList['人件費端数']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ 単価計算 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label center-text" rowspan="2">
                        単価計算
                    </td>
                    <td class="criteria-cell-label center-text">
                        まるめ
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->radio('tankaRound', ['0' => '切り上げ', '2' => '四捨五入', '1' => '切り捨て', '3' => 'まるめなし'], ['val' => $baseInformationDataList['単価まるめ区分']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label center-text">
                        優先順位
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->select('tankaCalculatePriorityTimeRange', ['1' => '1', '2' => '2', '3' => '3'], ['val' => $baseInformationDataList['時間外休出深夜計算順']]); ?>
                        時間外、休日、深夜（時間帯）　　
                        <?= $this->AspitFood->select('tankaCalculatePriorityWeek', ['1' => '1', '2' => '2', '3' => '3'], ['val' => $baseInformationDataList['曜日計算順']]); ?>
                        曜日　　
                        <?= $this->AspitFood->select('tankaCalculatePriorityOuen', ['1' => '1', '2' => '2', '3' => '3'], ['val' => $baseInformationDataList['応援計算順']]); ?>
                        応援
                    </td>
                </tr>

                <?php /*▼▼▼ 人件費表示 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label center-text">
                        <div class="column-name-margin-bottom">人件費表示</div>
                        <div id="tenpoSettingPersonalCostDisplay"
                             class="reset-criteria-button text-button tenpoSettingSize">
                            店舗設定
                        </div>
                    </td>
                    <td colspan="4">
                        <label>
                            <?= $this->AspitFood->checkbox('personalCostDisplaySalaryOfHour', ['id' => 'personalCostDisplaySalaryOfHour', 'checked' => $baseInformationDataList['人件費表示時給者']]) ?>
                            時給者
                        </label>
                        <label>
                            <?= $this->AspitFood->checkbox('personalCostDisplaySalaryOfDay', ['id' => 'personalCostDisplaySalaryOfDay', 'checked' => $baseInformationDataList['人件費表示日給者']]) ?>
                            日給者
                        </label>
                        <label>
                            <?= $this->AspitFood->checkbox('personalCostDisplaySalaryOfMonth', ['id' => 'personalCostDisplaySalaryOfMonth', 'checked' => $baseInformationDataList['人件費表示月給者']]) ?>
                            月給者
                        </label>
                    </td>
                </tr>

                <?php /*▼▼▼ 月給計上 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label center-text">
                        月給計上
                    </td>
                    <td colspan="4">
                        <?= $this->AspitFood->radio('salaryOfMonthCalculateMethod', ['1' => '最終出勤日に一括計上', '0' => '対象月の日数で日割', '2' => '所定日数割で計上', '3' => '所定時間割で計上'], ['val' => $baseInformationDataList['月給計上']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ 月給単価算出 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label center-text">
                        月給単価算出
                    </td>
                    <td colspan="4">
                        <?= $this->AspitFood->radio('salaryOfMonthTankaCalculate', ['1' => '月の所定時間・所定日数', '2' => '年の所定時間・所定日数'], ['val' => $baseInformationDataList['月給変動単価算出区分']]); ?>
                        　　※月給者のみ対象
                    </td>
                </tr>

                <?php /*▼▼▼ 計算対象 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label center-text" rowspan="8">
                        計算対象
                    </td>
                    <td colspan="4">
                        <span class="font_red">以下の項目を計算する場合、基本単価または所定時間、所定日数を登録してください</span>
                    </td>
                </tr>

                <?php /*▼▼▼ 時間外区分 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label center-text">
                        時間外
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->radio('calculateTargetOvertimeWork', ['1' => '人件費に含めない', '2' => '残業時間から計算', '3' => '定額残業から計算'], ['val' => $baseInformationDataList['人件費計算対象時間外区分']]); ?>
                        <br>
                        　　※判断対象は月給者、日給者のみ(詳細は項目説明を参照)
                    </td>
                </tr>

                <?php /*▼▼▼ 週４０時間超過 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label center-text">
                        週４０時間超過
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->radio('overtimeWork40HourOver', ['0' => '残業時間としない', '1' => '残業時間とする'], ['val' => $baseInformationDataList['人件費計算対象週40時間超過ﾌﾗｸﾞ']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ 休出（加算あり） ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label center-text">
                        休出（加算あり）
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->radio('holidayShiftIn40Hour', ['1' => '週40時間計算に含める（変形含む）', '0' => '含めない'], ['val' => $baseInformationDataList['週40時間計算対象休出加算ありﾌﾗｸﾞ']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ 深夜時間 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label center-text">
                        深夜時間
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->radio('calculateTargetMidnightTime', ['0' => '人件費に含めない', '1' => '人件費に含める'], ['val' => $baseInformationDataList['人件費計算対象深夜時間ﾌﾗｸﾞ']]); ?>
                        　　※月給者・日給者のみ対象
                    </td>
                </tr>

                <?php /*▼▼▼ 休日出勤 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label center-text">
                        休日出勤
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->radio('calculateTargetHolidayShift', ['0' => '人件費に含めない', '1' => '人件費に含める'], ['val' => $baseInformationDataList['人件費計算対象休日出勤ﾌﾗｸﾞ']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ 欠勤 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label center-text">
                        欠勤
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->radio('calculateTargetAbsence', ['0' => '人件費に含めない', '1' => '人件費に含める'], ['val' => $baseInformationDataList['人件費計算対象欠勤適用ﾌﾗｸﾞ']]); ?>
                        　　※月給者のみ対象
                    </td>
                </tr>

                <?php /*▼▼▼ 休暇 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label center-text">
                        有休
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->radio('calculateTargetHoliday', ['0' => '人件費に含めない', '1' => '人件費に含める'], ['val' => $baseInformationDataList['人件費計算対象休暇適用ﾌﾗｸﾞ']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ 調整人件費 ▼▼▼*/ ?>
                <?php /*▼▼▼ 使用回数 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label center-text" rowspan="4">
                        調整人件費名称
                        <br>(全角５文字まで)
                    </td>
                    <td class="criteria-cell-label center-text">
                        使用個数
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->select('controlPersonalCostUsingCount', ['0' => '0', '1' => '1', '2' => '2', '3' => '3'], ['val' => $baseInformationDataList['調整人件費使用数']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ 名称１ ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label center-text">
                        名称１
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->text('controlPersonalCostName1', 10, ['class' => 'width-full width-150px', 'value' => $baseInformationDataList['調整人件費1名称']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ 名称２ ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label center-text">
                        名称２
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->text('controlPersonalCostName2', 10, ['class' => 'width-full width-150px', 'value' => $baseInformationDataList['調整人件費2名称']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ 名称３ ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label center-text">
                        名称３
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->text('controlPersonalCostName3', 10, ['class' => 'width-full width-150px', 'value' => $baseInformationDataList['調整人件費3名称']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ 手当・控除名称 ▼▼▼*/ ?>
                <?php /*▼▼▼ 手当・控除名称１ ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label width-100px center-text" rowspan="5">
                        手当・控除名称
                        <br>(全角５文字まで)
                    </td>
                    <td class="criteria-cell-label width-100px center-text">
                        手当１
                    </td>
                    <td>
                        <?= $this->AspitFood->text('teateName1', 10, ['class' => 'width-full width-150px', 'value' => $baseInformationDataList['手当1名称']]); ?>
                    </td>
                    <td class="criteria-cell-label width-100px center-text">
                        控除１
                    </td>
                    <td>
                        <?= $this->AspitFood->text('koujoName1', 10, ['class' => 'width-full width-150px', 'value' => $baseInformationDataList['控除1名称']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ 手当・控除名称２ ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label center-text">
                        手当２
                    </td>
                    <td>
                        <?= $this->AspitFood->text('teateName2', 10, ['class' => 'width-full width-150px', 'value' => $baseInformationDataList['手当2名称']]); ?>
                    </td>
                    <td class="criteria-cell-label center-text">
                        控除２
                    </td>
                    <td>
                        <?= $this->AspitFood->text('koujoName2', 10, ['class' => 'width-full width-150px', 'value' => $baseInformationDataList['控除2名称']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ 手当・控除名称３ ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label center-text">
                        手当３
                    </td>
                    <td>
                        <?= $this->AspitFood->text('teateName3', 10, ['class' => 'width-full width-150px', 'value' => $baseInformationDataList['手当3名称']]); ?>
                    </td>
                    <td class="criteria-cell-label center-text">
                        控除３
                    </td>
                    <td>
                        <?= $this->AspitFood->text('koujoName3', 10, ['class' => 'width-full width-150px', 'value' => $baseInformationDataList['控除3名称']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ 手当・控除名称４ ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label center-text">
                        手当４
                    </td>
                    <td>
                        <?= $this->AspitFood->text('teateName4', 10, ['class' => 'width-full width-150px', 'value' => $baseInformationDataList['手当4名称']]); ?>
                    </td>
                    <td class="criteria-cell-label center-text">
                        控除４
                    </td>
                    <td>
                        <?= $this->AspitFood->text('koujoName4', 10, ['class' => 'width-full width-150px', 'value' => $baseInformationDataList['控除4名称']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ 手当・控除名称５ ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label center-text">
                        手当５
                    </td>
                    <td>
                        <?= $this->AspitFood->text('teateName5', 10, ['class' => 'width-full width-150px', 'value' => $baseInformationDataList['手当5名称']]); ?>
                    </td>
                    <td class="criteria-cell-label center-text">
                        控除５
                    </td>
                    <td>
                        <?= $this->AspitFood->text('koujoName5', 10, ['class' => 'width-full width-150px', 'value' => $baseInformationDataList['控除5名称']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ 交通費 ▼▼▼*/ ?>
                <?php /*▼▼▼ 計上 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label center-text" rowspan="4">
                        交通費
                    </td>
                    <td class="criteria-cell-label center-text">
                        計上
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->radio('trafficCostCalculateMethod', ['1' => '最終出勤日に一括計上', '0' => '対象月の日数で日割', '2' => '所定日数割で計上'], ['val' => $baseInformationDataList['交通費計上']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ 企業上限設定 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label center-text">
                        <div class="column-name-margin-bottom">企業上限設定</div>
                        <div id="tenpoSettingTrafficCostLimit" class="reset-criteria-button text-button tenpoSettingSize">
                            店舗設定
                        </div>
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->text('trafficCostKigyoLimitSetting', 8, ['class' => 'numeric-8', 'value' => (int)$baseInformationDataList['交通費上限'] !== 0 ? (int)$baseInformationDataList['交通費上限'] : '']); ?>
                        円
                    </td>
                </tr>

                <?php /*▼▼▼ 応援交通費 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label center-text">
                        応援交通費
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->radio('trafficCostOuenAddKubun', ['1' => '応援時に自店交通費を加算する', '0' => '応援時に自店交通費を加算しない'], ['val' => $baseInformationDataList['交通費加算区分']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ 応援交通費負担 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label center-text">
                        応援交通費負担
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->radio('trafficCostOuenPayer', ['0' => '応援元', '1' => '応援先'], ['val' => $baseInformationDataList['交通費支払元']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ マイカー交通費 ▼▼▼*/ ?>
                <?php /*▼▼▼ 単価切替日 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label center-text" rowspan="3">
                        マイカー<br>交通費
                    </td>
                    <td class="criteria-cell-label center-text">
                        単価切替日
                    </td>
                    <td colspan="3">
                        <div class="target-date" id="tankaChangeDate">
                            <?= $this->AspitFood->nengappi('myCarTankaChangeDate', 1900, 2999, $baseInformationDataList['ﾏｲｶｰ交通費単価切替日'], ['prependBlank' => true, 'unlimitedYear' => true, 'class' => 'fixed-time-select']); ?>
                        </div>
                    </td>
                </tr>

                <?php /*▼▼▼ リッター単価 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label center-text">
                        リッター単価
                    </td>
                    <td>
                        <div class="target-date" id="tankaChangeDate">
                            <?= $this->AspitFood->text('myCarLitterTanka', 6, ['class' => 'numeric-7', 'value' => $baseInformationDataList['ﾘｯﾀｰ旧単価'] !== '.00' ? (double)$baseInformationDataList['ﾘｯﾀｰ旧単価'] : '']); ?>
                            円/Ｌ
                        </div>
                    </td>
                    <td class="criteria-cell-label center-text">
                        リッター新単価
                    </td>
                    <td>
                        <div class="target-date" id="tankaChangeDate">
                            <?= $this->AspitFood->text('myCarLitterNewTanka', 6, ['class' => 'numeric-7', 'value' => $baseInformationDataList['ﾘｯﾀｰ新単価'] !== '.00' ? (double)$baseInformationDataList['ﾘｯﾀｰ新単価'] : '']); ?>
                            円/Ｌ
                        </div>
                    </td>
                </tr>

                <?php /*▼▼▼ 走行距離 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label center-text">
                        燃費
                    </td>
                    <td colspan="3">
                        <div class="target-date" id="tankaChangeDate">
                            <?= $this->AspitFood->text('mileagePerLiter', 6, ['class' => 'numeric-7', 'value' => $baseInformationDataList['走行距離'] !== '.00' ? (double)$baseInformationDataList['走行距離'] : '']); ?>
                            Ｋｍ/Ｌ
                        </div>
                    </td>
                </tr>


                <?php /*▼▼▼ 研修 ▼▼▼*/ ?>
                <?php /*▼▼▼ 研修期間 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label" rowspan="4">
                        研修
                    </td>
                    <td class="criteria-cell-label center-text" rowspan="3">
                        研修期間
                    </td>
                    <td class="criteria-cell-label center-text">
                        社員
                    </td>
                    <td>
                        <?= $this->AspitFood->radio('trainTermKubunShain', ['0' => '在籍期間', '1' => '勤務日数', '2' => '勤務時間'], ['val' => $baseInformationDataList['社員研修期間区分']]); ?>
                    </td>
                    <td colspan="2">
                    <span id="spanTrainTermUnitShain">
                        <?= $this->AspitFood->radio('trainTermUnitShain', ['0' => '月', '1' => '日'], ['val' => $baseInformationDataList['社員研修在籍期間月日区分']]); ?>
                        　　
                    </span>

                        <span id="preTextTrainTermValueShain">入社日より</span>
                        <?= $this->AspitFood->text('trainTermValueShain', 3, ['class' => 'numeric-3', 'value' => number_format($baseInformationDataList['社員研修期間'], 0)]); ?>

                        <input type="hidden" id="trainTermValueShain_hidMonth"
                               value="<?= h($baseInformationDataList['社員研修期間区分'] === '0' && number_format($baseInformationDataList['社員研修期間'], 0) !== '0' ? number_format($baseInformationDataList['社員研修期間'], 0) : '') ?>"/>
                        <input type="hidden" id="trainTermValueShain_hidDay"
                               value="<?= h($baseInformationDataList['社員研修期間区分'] === '1' && number_format($baseInformationDataList['社員研修期間'], 0) !== '0' ? number_format($baseInformationDataList['社員研修期間'], 0) : '') ?>"/>
                        <input type="hidden" id="trainTermValueShain_hidTime"
                               value="<?= h($baseInformationDataList['社員研修期間区分'] === '2' && number_format($baseInformationDataList['社員研修期間'], 0) !== '0' ? number_format($baseInformationDataList['社員研修期間'], 0) : '') ?>"/>
                        <span id="textTrainTermValueShain"></span>
                    </td>
                </tr>

                <tr>
                    <td class="criteria-cell-label center-text">
                        パート
                    </td>
                    <td>
                        <?= $this->AspitFood->radio('trainTermKubunPart', ['0' => '在籍期間', '1' => '勤務日数', '2' => '勤務時間'], ['val' => $baseInformationDataList['パート研修期間区分']]); ?>
                    </td>
                    <td colspan="2">
                    <span id="spanTrainTermUnitPart">
                        <?= $this->AspitFood->radio('trainTermUnitPart', ['0' => '月', '1' => '日'], ['val' => $baseInformationDataList['パート研修在籍期間月日区分']]); ?>
                        　　
                    </span>
                        <span id="preTextTrainTermValuePart">入社日より</span>
                        <?= $this->AspitFood->text('trainTermValuePart', 3, ['class' => 'numeric-3', 'value' => number_format($baseInformationDataList['パート研修期間'], 0)]); ?>

                        <input type="hidden" id="trainTermValuePart_hidMonth"
                               value="<?= h($baseInformationDataList['パート研修期間区分'] === '0' && number_format($baseInformationDataList['パート研修期間'], 0) !== '0' ? number_format($baseInformationDataList['パート研修期間'], 0) : '') ?>"/>
                        <input type="hidden" id="trainTermValuePart_hidDay"
                               value="<?= h($baseInformationDataList['パート研修期間区分'] === '1' && number_format($baseInformationDataList['パート研修期間'], 0) !== '0' ? number_format($baseInformationDataList['パート研修期間'], 0) : '') ?>"/>
                        <input type="hidden" id="trainTermValuePart_hidTime"
                               value="<?= h($baseInformationDataList['パート研修期間区分'] === '2' && number_format($baseInformationDataList['パート研修期間'], 0) !== '0' ? number_format($baseInformationDataList['パート研修期間'], 0) : '') ?>"/>
                        <span id="textTrainTermValuePart"></span>
                    </td>
                </tr>

                <tr>
                    <td class="criteria-cell-label center-text">
                        アルバイト
                    </td>
                    <td>
                        <?= $this->AspitFood->radio('trainTermKubunArbeit', ['0' => '在籍期間', '1' => '勤務日数', '2' => '勤務時間'], ['val' => $baseInformationDataList['アルバイト研修期間区分']]); ?>
                    </td>
                    <td colspan="2">
                    <span id="spanTrainTermUnitArbeit">
                        <?= $this->AspitFood->radio('trainTermUnitArbeit', ['0' => '月', '1' => '日'], ['val' => $baseInformationDataList['アルバイト研修在籍期間月日区分']]); ?>
                        　　
                    </span>
                        <span id="preTextTrainTermValueArbeit">入社日より</span>
                        <?= $this->AspitFood->text('trainTermValueArbeit', 3, ['class' => 'numeric-3', 'value' => number_format($baseInformationDataList['アルバイト研修期間'], 0)]); ?>

                        <input type="hidden" id="trainTermValueArbeit_hidMonth"
                               value="<?= h($baseInformationDataList['アルバイト研修期間区分'] === '0' && number_format($baseInformationDataList['アルバイト研修期間'], 0) !== '0' ? number_format($baseInformationDataList['アルバイト研修期間'], 0) : '') ?>"/>
                        <input type="hidden" id="trainTermValueArbeit_hidDay"
                               value="<?= h($baseInformationDataList['アルバイト研修期間区分'] === '1' && number_format($baseInformationDataList['アルバイト研修期間'], 0) !== '0' ? number_format($baseInformationDataList['アルバイト研修期間'], 0) : '') ?>"/>
                        <input type="hidden" id="trainTermValueArbeit_hidTime"
                               value="<?= h($baseInformationDataList['アルバイト研修期間区分'] === '2' && number_format($baseInformationDataList['アルバイト研修期間'], 0) !== '0' ? number_format($baseInformationDataList['アルバイト研修期間'], 0) : '') ?>"/>
                        <span id="textTrainTermValueArbeit"></span>
                    </td>
                </tr>

                <?php /*▼▼▼ 終了通知 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label center-text">
                        終了通知
                    </td>
                    <td colspan="4">
                        <?= $this->AspitFood->radio('trainFinishMailKubun', ['0' => '通知しない', '1' => '通知する'], ['val' => $baseInformationDataList['研修終了通知ﾌﾗｸﾞ']]); ?>
                    </td>
                </tr>

            </table>
        </div>

        <?php /***********************************************************/ ?>
        <?php /*                   タイムレコーダー                      */ ?>
        <?php /***********************************************************/ ?>
        <div class="criteria-tab-content display-none" id="criteriaTabContent_3">
            <table id="detailTable_loadTabTimeRecorder" class="criteria-table">

                <?php /*▼▼▼ 秒の管理 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label">
                        秒の管理
                    </td>
                    <td colspan="2">
                        <?= $this->AspitFood->radio('controlSecond', ['1' => '秒切り捨て', '2' => '秒切り上げ'], ['val' => $baseInformationDataList['打刻まるめ区分']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ 複数店舗打刻時 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label" rowspan="2">
                        複数店舗打刻時
                    </td>
                    <td class="criteria-cell-label center-text">
                        社員
                    </td>
                    <td>
                        <?= $this->AspitFood->radio('tenpoDakokuByMultiShain', ['1' => '全休憩', '2' => '前店応援', '3' => '後店応援'], ['val' => $baseInformationDataList['勤怠応援区分']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label center-text">
                        ＰＡ
                    </td>
                    <td>
                        <?= $this->AspitFood->radio('tenpoDakokuByMultiPA', ['1' => '全休憩', '2' => '前店応援', '3' => '後店応援'], ['val' => $baseInformationDataList['勤怠応援区分PA']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ 休憩打刻支援 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label" rowspan="2">
                        休憩打刻支援設定
                        <div id="tenpoSettingRestDakokuSupport" class="reset-criteria-button text-button tenpoSettingSize">
                            店舗設定
                        </div>
                    </td>
                    <td class="criteria-cell-label center-text">
                        休憩打刻支援
                    </td>
                    <td colspan="2">
                        <?= $this->AspitFood->radio('restDakokuSupportKubun', ['1' => '使用する', '0' => '使用しない'], ['val' => $baseInformationDataList['休憩打刻支援区分']]); ?>
                        　　
                        設定１：
                        <?= $this->AspitFood->select('restDakokuSupportMinuteSetting1', $meisaiFormData['dakokuSupportList'], ['val' => $baseInformationDataList['休憩設定時間1']]); ?>
                        分　
                        設定２：
                        <?= $this->AspitFood->select('restDakokuSupportMinuteSetting2', $meisaiFormData['dakokuSupportList'], ['val' => $baseInformationDataList['休憩設定時間2']]); ?>
                        分
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label center-text">休憩表示制御</td>
                    <td colspan="2">
                        <?= $this->AspitFood->radio('restButtonDisplayKubun', ['1' => '休憩開始・終了のみ', '2' => '休憩支援のみ', '3' => '休憩開始終了・支援を併用'], ['val' => $baseInformationDataList['休憩ﾎﾞﾀﾝ表示区分']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ 出勤管理者退勤設定 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label">
                        出勤管理者退勤設定
                    </td>
                    <td colspan="2">
                        <?= $this->AspitFood->radio('workStartControllerWorkEndSetting', ['0' => '設定無し', '1' => '基本勤務時間', '2' => 'シフト時間'], ['val' => $baseInformationDataList['退勤時間設定区分']]); ?>
                    </td>
                </tr>

            </table>
        </div>

        <?php /***********************************************************/ ?>
        <?php /*                        シフト                           */ ?>
        <?php /***********************************************************/ ?>
        <div class="criteria-tab-content display-none" id="criteriaTabContent_4">
            <table id="detailTable_loadTabShift" class="criteria-table">

                <?php /*▼▼▼ 時間単位 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label">
                        時間単位
                    </td>
                    <td class="criteria-cell-label center-text">
                        出力時間
                    </td>
                    <td>
                        <?= $this->AspitFood->radio('timeUnitOutput', ['0' => '精算時間', '1' => 'オーダー時間'], ['val' => $baseInformationDataList['出力時間区分']]); ?>
                    </td>
                    <td class="criteria-cell-label center-text">
                        分析時間
                    </td>
                    <td>
                        <?= $this->AspitFood->radio('timeUnitAnalysis', ['0' => '時間単位', '1' => '時分単位'], ['val' => $baseInformationDataList['分析時間単位']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ シフト時間 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label">
                        シフト時間
                        <div id="tenpoSettingShiftTime" class="reset-criteria-button text-button tenpoSettingSize">
                            店舗設定
                        </div>
                    </td>
                    <td class="criteria-cell-label center-text">
                        開始時間
                    </td>
                    <td>
                        <?= $this->AspitFood->select('shiftTimeHourFrom', $meisaiFormData['hourList'], ['val' => substr($baseInformationDataList['シフト開始時間'], 0, 2)]); ?>
                        ：
                        <?= $this->AspitFood->select('shiftTimeMinuteFrom', ['00' => '00', '30' => '30'], ['val' => substr($baseInformationDataList['シフト開始時間'], -2)]); ?>
                    </td>
                    <td class="criteria-cell-label center-text">
                        終了時間
                    </td>
                    <td>
                        <?= $this->AspitFood->select('shiftTimeHourTo', $meisaiFormData['hourList'], ['val' => substr($baseInformationDataList['シフト終了時間'], 0, 2)]); ?>
                        ：
                        <?= $this->AspitFood->select('shiftTimeMinuteTo', ['00' => '00', '30' => '30'], ['val' => substr($baseInformationDataList['シフト終了時間'], -2)]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ 必要人数計算区分 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label">
                        必要人数計算区分
                    </td>
                    <td colspan="4">
                        <?= $this->AspitFood->radio('needPeopleCountCalculateKubun', ['0' => '標準生産性(人時売上高)', '1' => '勤怠実績', '2' => '確定人数', '3' => '全員配置'], ['val' => $baseInformationDataList['必要人数区分']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ シフト申請設定 ▼▼▼*/ ?>
                <?php /*▼▼▼ シフト申請 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label" rowspan="3">
                        シフト申請設定
                        <br>
                        <div id="tenpoSettingShiftApplySetting" class="reset-criteria-button text-button tenpoSettingSize">
                            店舗設定
                        </div>
                    </td>
                    <td class="criteria-cell-label center-text">
                        シフト申請
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->select('shiftApplyFrom', $meisaiFormData['shiftApplyStartList'], ['val' => $baseInformationDataList['申請開始区分']]); ?>
                        から
                        <?= $this->AspitFood->select('shiftApplyToNone', ['0' => '設定なし'], ['val' => $baseInformationDataList['申請期間区分'], 'class' => 'display-none']); ?>
                        <?= $this->AspitFood->select('shiftApplyToWeek', ['1' => '１週間', '2' => '２週間'], ['val' => $baseInformationDataList['申請期間区分'], 'class' => 'display-none']); ?>
                        <?= $this->AspitFood->select('shiftApplyToMonth', ['3' => '１ヶ月間'], ['val' => $baseInformationDataList['申請期間区分'], 'class' => 'display-none']); ?>
                        のシフト申請を行う
                    </td>
                </tr>

                <?php /*▼▼▼ 週初曜日 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label center-text">
                        週初曜日
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->radio('weekStartDay', ['0' => '日曜', '1' => '月曜', '2' => '火曜', '3' => '水曜', '4' => '木曜', '5' => '金曜', '6' => '土曜'], ['val' => $baseInformationDataList['週初曜日']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ 申請期限 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label center-text">
                        申請期限
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->select('shiftApplyLimit', $meisaiFormData['shiftApplyLimitList'], ['val' => $baseInformationDataList['ｼﾌﾄ申請締']]); ?>
                        <?= $this->AspitFood->radio('shiftApplyLimitKubun', ['0' => '日前', '1' => '週間前'], ['val' => $baseInformationDataList['ｼﾌﾄ申請締区分']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ シフトデータ勤怠反映 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label">
                        シフトデータ勤怠反映
                    </td>
                    <td colspan="4">
                        <?= $this->AspitFood->radio('shiftDataKintaiReflect', ['0' => '反映なし', '1' => '反映あり'], ['val' => $baseInformationDataList['ｼﾌﾄ反映ﾌﾗｸﾞ']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ 合計シフト人数表示 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label">
                        合計シフト人数表示
                    </td>
                    <td colspan="4">
                        <?= $this->AspitFood->radio('shiftPeopleCountTotalDisplay', ['0' => 'シフト組された人数を時間単位で合算した値', '1' => 'シフト組された人数'], ['val' => $baseInformationDataList['合計ｼﾌﾄ人数表示区分']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ コメント入力方法 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label">
                        コメント入力方法
                    </td>
                    <td colspan="4">
                        <?= $this->AspitFood->radio('commentInputMethod', ['0' => '単日コメント', '1' => '範囲コメント'], ['val' => $baseInformationDataList['ｺﾒﾝﾄ入力方法']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ メールパスワード ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label">
                        メールパスワード
                    </td>
                    <td colspan="4">
                        <?= $this->AspitFood->radio('mailPasswordUseKubun', ['0' => '使用しない', '1' => '使用する'], ['val' => $baseInformationDataList['ﾒｰﾙﾊﾟｽﾜｰﾄﾞ']]); ?>
                    </td>
                </tr>
                <?php /*TODO:シフト画面実装まで*/ ?>
                <?php if ($this->getAspitSession()->logonUserType() === UserType::ASPIT) { ?>
                    <tr>
                        <td class="criteria-cell-label center-text" colspan="8">
                            併用設定
                        </td>
                    </tr>
                    <tr>
                        <?php /*管理者ﾛｸﾞｲﾝの場合、シフト使用区分表示*/ ?>
                        <td class="criteria-cell-label">
                            <label for="searchCondition" class="description">
                                シフト使用区分
                                <input type="hidden" class="id" value="description_shiftUseKubun">
                            </label>
                        </td>
                        <td colspan="4">
                            勤怠2018とシフトを併用
                            <?= $this->AspitFood->radio('shiftUseKubun', ['0' => 'しない', '1' => 'する(表示用社員CD使用しない)', '2' => 'する(表示用社員CD使用する)'], ['val' => $baseInformationDataList['シフト使用区分']]); ?>
                        </td>
                    </tr>
                <?php } ?>

            </table>
        </div>

        <?php /***********************************************************/ ?>
        <?php /*                   アプリ                     */ ?>
        <?php /***********************************************************/ ?>
        <div class="criteria-tab-content display-none" id="criteriaTabContent_5">
            <table id="detailTable_loadTabShift" class="criteria-table">
                <?php /*▼▼▼ 概算給与表示 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label">
                        概算給与表示
                    </td>
                    <td colspan="4">
                        <?= $this->AspitFood->radio('gaisanKyuyoHyoji', ['1' => '表示する', '0' => '表示しない'], ['val' => $baseInformationDataList['概算給与表示フラグ']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ 勤怠申請 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label">
                        勤怠申請
                    </td>
                    <td colspan="4">
                        <?= $this->AspitFood->radio('kintaiShinsei', ['1' => '使用する', '0' => '使用しない'], ['val' => $baseInformationDataList['勤怠申請使用フラグ']]); ?>
                    </td>
                </tr>

                <?php /*▼▼▼ シフト・休暇申請 ▼▼▼*/ ?>
                <tr>
                    <td class="criteria-cell-label" rowspan="2">
                        シフト・休暇申請
                    </td>
                    <td class="criteria-cell-label center-text">
                        シフト申請
                    </td>
                    <td>
                        <?= $this->AspitFood->radio('shiftShinsei', ['1' => '使用する', '0' => '使用しない'], ['val' => $baseInformationDataList['シフト申請使用フラグ']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label center-text">
                        休暇申請
                    </td>
                    <td>
                        <?= $this->AspitFood->radio('kyukaShinsei', ['1' => '使用する', '0' => '使用しない'], ['val' => $baseInformationDataList['休暇申請使用フラグ']]); ?>
                    </td>
                </tr>


            </table>
        </div>
    </div>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <?= $this->AspitFood->hidden('notInsertFlag', ['val' => $baseInformationDataList['勤怠基本初期登録ﾌﾗｸﾞ']]); ?>
    <?= $this->AspitFood->hidden('hidPaidHolidayKubun', ['val' => $baseInformationDataList['年次有給休暇管理']]); //「有休付与パターン設定(tmf598)コマンドボタン」制御用       ?>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>
    <?= $this->AspitFood->formEnd(); ?>
    <?= $this->AspitFood->hidden('resultCode_loadTabBaseMethod', ['val' => $resultCode]); ?>

