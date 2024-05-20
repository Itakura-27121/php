<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Utility\datetimeUtility;
use App\Controller\Food\Kintai\Dao\Tbf050Dao;
use App\View\AspitFoodView;

/**
 * Viewクラス
 * @var AspitFoodView $this
 *
 * コントローラーで設定したView変数
 * @var array         $kintaiResult
 * @var int           $resultCode
 * @var array         $meisaiFormData
 * @var array         $workKubun
 * @var array         $workKubunWithoutHalfDay
 * @var array         $workKubunFc0
 * @var array         $workKubunFc1
 * @var array         $workKubunFcWithoutHalfDay0
 * @var array         $workKubunFcWithoutHalfDay1
 * @var array         $tankaNameForHeader
 * @var array         $tankaName
 * @var array         $countName
 * @var array         $employeeInfo ※従業員検索のみ使用
 * @var array         $kintaiSummary
 * @var string        $fcmode
 * @var string        $backColor
 * @var string        $tankaNumber
 * @var string        $countNumber
 * @var array         $meisaiTenpoList
 * @var array         $meisaiBushoList
 * @var array         $meisaiEmployeeList
 * @var string        $selectedTenpoCode
 * @var string        $selectedBushoCode
 * @var string        $selectedEmployeeCode
 * @var string        $pageNumber
 * @var string        $totalPageNumber
 * @var int           $rowSpan
 * @var int           $colSpan
 * @version  18.2.15  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 * @version  18.11.16 No.17_088 勤怠大改修PJ_2次 ページ機能追加 by 岩武
 * @version  19.1.11  No.17_089 勤怠大改修PJ_3次 明細背景色変更 by 岩武
 * @version  24.5.15  V2A9-1023 有休管理新機能の追加（2次）（s-1106） by 松本
 */
?>

<?php if ($kintaiResult): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="outerContainer">
        <?php if ($meisaiFormData['searchCondition'] === Tbf050Dao::SEARCH_NENGAPPI || $meisaiFormData['searchCondition'] === Tbf050Dao::SEARCH_EMPLOYEE): ?>
            <div id="meisaiHeaderArea" class="base-color-border">
                <table class="meisaiHeaderTable">
                    <?php if ($meisaiFormData['fcmode'] === FcMode::FC_SEE): ?>
                        <tr>
                            <td>企業名(R)：</td>
                            <td>
                                <?= h($meisaiFormData['selectedKigyoName']) ?>
                                <?= $this->AspitFood->hidden('selectedKigyoName', ['val' => h($meisaiFormData['selectedKigyoName'])]); ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <?php if (!$meisaiFormData['isTenpo']): ?>
                        <tr>
                            <td>店舗名：</td>
                            <td>
                                <?php if ($meisaiTenpoList): ?>
                                    <?= $this->AspitFood->select('headerTenpoCode', $meisaiTenpoList, ['class' => 'width-full', 'val' => '0']); ?>
                                <?php else: ?>
                                    <?= h($meisaiFormData['selectedTenpoName']) ?>
                                    <?= $this->AspitFood->hidden('selectedTenpoName', ['val' => h($meisaiFormData['selectedTenpoName'])]); ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <?php if ($meisaiFormData['searchCondition'] === Tbf050Dao::SEARCH_NENGAPPI): ?>
                        <tr>
                            <td>部署名：</td>
                            <td>
                                <?php if ($meisaiBushoList): ?>
                                    <?= $this->AspitFood->select('headerBushoCode', $meisaiBushoList, ['class' => 'width-full', 'val' => '0']); ?>
                                <?php else: ?>
                                    <?= h($meisaiFormData['selectedBushoName']) ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <?php if ($meisaiFormData['searchCondition'] === Tbf050Dao::SEARCH_EMPLOYEE): ?>
                        <tr>
                            <td>従業員：</td>
                            <td>
                                <?php if ($meisaiEmployeeList): ?>
                                    <?= $this->AspitFood->select('headerEmployeeCode', $meisaiEmployeeList, ['class' => 'width-full', 'val' => '0']); ?>
                                <?php else: ?>
                                    <?= h($meisaiFormData['selectedEmployeeName']) ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div>
            <?php if ($meisaiFormData['searchCondition'] === Tbf050Dao::SEARCH_NENGAPPI || $meisaiFormData['searchCondition'] === Tbf050Dao::SEARCH_EMPLOYEE): ?>
                <div class="flexbox-flex-start">
                    <?php if ($pageNumber > 1): ?>
                        <div id="pagePrev" class="pagination-button text-button">
                            <span class="pagination-symbol-prev"></span>
                        </div>
                    <?php endif; ?>
                    <?php if ($pageNumber < $totalPageNumber): ?>
                        <div id="pageNext" class="pagination-button text-button">
                            <span class="pagination-symbol-next"></span>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <div id="dateArea">
                <table id="dateEmployeeTable" class="date-employee-table">
                    <tr>
                        <?php if ($meisaiFormData['searchCondition'] === Tbf050Dao::SEARCH_NENGAPPI): ?>
                            <td class="date-employee-item-name base-color">年月日</td>
                            <td class="date-item-value">
                                <span><?= h($meisaiFormData['targetDateFrom'] . '（' . DateTimeUtility::getWeekdayAbbr(date_create($meisaiFormData['targetDateFrom'])) . '）') ?></span>
                            </td>
                        <?php elseif ($meisaiFormData['searchCondition'] === Tbf050Dao::SEARCH_EMPLOYEE): ?>
                            <td class="date-employee-item-name base-color">従業員</td>
                            <td class="employee-item-value-col1">
                                <span><?= h($employeeInfo['社員名']) ?></span>
                            </td>
                            <td class="employee-item-value-col2">
                                <span><?= h($employeeInfo['社員区分名']) ?></span>
                            </td>
                            <td class="employee-item-value-col3">
                                <span><?= h($kintaiResult[0]['店舗名称']) ?></span>
                            </td>
                        <?php endif; ?>
                        <td id="actionToggleHeader" class="toggle-criteria-button text-button">
                            <span id="actionToggleHeaderText">ヘッダを閉じる</span>
                            <span id="actionToggleHeaderSymbol" class="toggle-symbol">▲</span>
                        </td>
                        <?php if ($kintaiSummary['ｼﾌﾄ反映ﾎﾞﾀﾝ表示'] === "1" && $kintaiSummary['更新ﾎﾞﾀﾝ表示'] === "1"): ?>
                            <td>
                                <span id="commandReflectShift" class="text-button command-button">シフト反映</span>
                            </td>
                            <td>
                                <span id="commandOverwriteShift" class="text-button command-button">シフト上書反映</span>
                            </td>
                        <?php endif; ?>
                    </tr>
                </table>
            </div>
            <div id="headerArea">
                <table id="headerTable" class="header-table">
                    <tr>
                        <td rowspan="2" class="header-item-name base-color">
                        <span id="commandRecalculation"
                              class="text-button command-button"><?= $this->AspitFood->resetIcon(); ?>再計算</span>
                        </td>
                        <?php if ($meisaiFormData['searchCondition'] === Tbf050Dao::SEARCH_NENGAPPI): ?>
                            <td class="header-item-name base-color">出勤人数</td>
                        <?php elseif ($meisaiFormData['searchCondition'] === Tbf050Dao::SEARCH_EMPLOYEE): ?>
                            <td class="header-item-name base-color">出勤日数</td>
                        <?php endif; ?>
                        <td class="header-item-value">
                            <span id="headerWorkCount"><?= h(number_format($kintaiSummary['出勤合計'], 0)) ?></span>
                        </td>
                        <td class="header-item-name base-color">エラー件数</td>
                        <td class="header-item-value">
                            <span id="headerErrorCount"><?= h(number_format($kintaiSummary['ｴﾗｰ合計'], 0)) ?></span>
                        </td>
                        <?php if ($meisaiFormData['searchCondition'] === Tbf050Dao::SEARCH_NENGAPPI): ?>
                            <td class="header-item-name base-color">応援入人数</td>
                        <?php elseif ($meisaiFormData['searchCondition'] === Tbf050Dao::SEARCH_EMPLOYEE): ?>
                            <td class="header-item-name base-color">応援入日数</td>
                        <?php endif; ?>
                        <td class="header-item-value">
                            <?php if ($kintaiSummary['応援入人数'] === "-"): ?>
                                <span id="headerOuenIn"><?= h($kintaiSummary['応援入人数']) ?></span>
                            <?php else: ?>
                                <span id="headerOuenIn"><?= h(number_format($kintaiSummary['応援入人数'], 0)) ?></span>
                            <?php endif; ?>
                        </td>
                        <?php if ($meisaiFormData['searchCondition'] === Tbf050Dao::SEARCH_NENGAPPI): ?>
                            <td class="header-item-name base-color">応援出人数</td>
                        <?php elseif ($meisaiFormData['searchCondition'] === Tbf050Dao::SEARCH_EMPLOYEE): ?>
                            <td class="header-item-name base-color">応援出日数</td>
                        <?php endif; ?>
                        <td class="header-item-value">
                            <?php if ($kintaiSummary['応援出人数'] === "-"): ?>
                                <span id="headerOuenOut"><?= h($kintaiSummary['応援出人数']) ?></span>
                            <?php else: ?>
                                <span id="headerOuenOut"><?= h(number_format($kintaiSummary['応援出人数'], 0)) ?></span>
                            <?php endif; ?>
                        </td>
                        <?php for ($i = 1; $i <= $countNumber; $i++): ?>
                            <td class="header-item-name base-color">
                                <span><?= h($countName['ｶｳﾝﾄ' . $i . '名称']) ?></span>
                            </td>
                            <td class="header-item-value">
                                <span id="headerCount<?= $i ?>"><?= h(number_format($kintaiSummary['ｶｳﾝﾄ' . $i . '合計'], 0)) ?></span>
                            </td>
                        <?php endfor; ?>
                    </tr>
                    <tr>
                        <?php for ($i = 1; $i <= $tankaNumber; $i++): ?>
                            <td class="header-item-name base-color">
                                <span><?= h($tankaNameForHeader['単価時間帯' . $i . '名称']) ?></span>
                            </td>
                            <td class="header-item-value">
                                <?php
                                if ($kintaiSummary['ﾍｯﾀﾞｰTBL_時間表示方法'] === "1") {
                                    $tankaTimeTotal = number_format($kintaiSummary['単価' . $i . '時間合計'], 2);
                                } else {
                                    $tankaTimeTotal = DateTimeUtility::convertHourValueToHHMM($kintaiSummary['単価' . $i . '時間合計']);
                                }
                                ?>
                                <span id="headerTanka<?= $i ?>"><?= h($tankaTimeTotal) ?></span>
                            </td>
                        <?php endfor; ?>
                        <td class="header-item-name base-color">実働時間</td>
                        <td class="header-item-value">
                            <?php if ($kintaiSummary['ﾍｯﾀﾞｰTBL_時間表示方法'] === "1"): ?>
                                <span id="headerWorkTime"><?= h(number_format($kintaiSummary['実労働時間合計'], 2)) ?></span>
                            <?php else: ?>
                                <span id="headerWorkTime"><?= h(DateTimeUtility::convertHourValueToHHMM($kintaiSummary['実労働時間合計'])) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>
            </div>
        <?php endif; ?>
        <div id="detailArea">
            <?php if ($meisaiFormData['meisaiDakokuDisplay'] === '1'): ?>
                <?php $rowSpan = 2 ?>
            <?php else: ?>
                <?php $rowSpan = 1 ?>
            <?php endif; ?>
            <?php if ($meisaiFormData['searchCondition'] === Tbf050Dao::SEARCH_NENGAPPI): ?>
                <?php $colSpan = 5 ?>
            <?php elseif ($meisaiFormData['searchCondition'] === Tbf050Dao::SEARCH_EMPLOYEE): ?>
                <?php $colSpan = 4 ?>
            <?php else: ?>
                <?php $colSpan = 7 ?>
            <?php endif; ?>
            <?php if ($kintaiSummary['確認ﾁｪｯｸ表示'] !== '0'): ?>
                <?php $colSpan += 1 ?>
            <?php endif; ?>
            <table id="detailTableTBF050_meisai" class="detail-table">
                <thead id="meisaiHead">
                <tr>
                    <td rowspan="2">詳<br>細</td>
                    <?php if ($kintaiSummary['確認ﾁｪｯｸ表示'] !== "0"): ?>
                        <td class="meisai-head-col1" rowspan="2">確<br>認</td>
                    <?php endif; ?>
                    <?php if ($meisaiFormData['searchCondition'] === Tbf050Dao::SEARCH_NENGAPPI): ?>
                        <td class="meisai-head-col2" rowspan="2">従業員<br>コード</td>
                        <td class="meisai-head-col3" rowspan="2">氏名</td>
                        <td class="meisai-head-col4" rowspan="2">従<br>区</td>
                    <?php elseif ($meisaiFormData['searchCondition'] === Tbf050Dao::SEARCH_EMPLOYEE): ?>
                        <td class="meisai-head-col16" rowspan="2">日<br>付</td>
                        <td class="meisai-head-col17" rowspan="2">曜<br>日</td>
                    <?php else: ?>
                        <td class="meisai-head-col18" rowspan="2">年月日</td>
                        <td class="meisai-head-col17" rowspan="2">曜<br>日</td>
                        <td class="meisai-head-col2" rowspan="2">従業員<br>コード</td>
                        <td class="meisai-head-col3" rowspan="2">氏名</td>
                        <td class="meisai-head-col4" rowspan="2">従<br>区</td>
                    <?php endif; ?>
                    <td class="meisai-head-col5" rowspan="2">勤務区分</td>
                    <td class="meisai-head-col6" rowspan="2">出勤</td>
                    <td class="meisai-head-col7" rowspan="2">退勤</td>
                    <td class="meisai-head-col8" colspan="2">休憩１</td>
                    <td class="meisai-head-col9" colspan="2">休憩２</td>
                    <td class="meisai-head-col10" colspan="2">休憩３</td>
                    <?php if ($tankaNumber >= 1): ?>
                        <td class="meisai-head-col11" colspan="<?= $tankaNumber ?>">単価時間</td>
                    <?php endif; ?>
                    <td class="meisai-head-col12" rowspan="2">実労働<br>時間</td>
                    <?php for ($i = 1; $i <= $countNumber; $i++): ?>
                        <td class="meisai-head-col13-<?= $i ?>" rowspan="2">
                            <span><?= h($countName['ｶｳﾝﾄ' . $i . '名称']) ?></span>
                            <?= $this->AspitFood->hidden('countName' . $i, ['val' => h($countName['ｶｳﾝﾄ' . $i . '名称'])]); ?>
                        </td>
                    <?php endfor; ?>
                    <td class="meisai-head-col14" rowspan="2">応援</td>
                    <td class="meisai-head-col15" rowspan="2">詳細</td>
                </tr>
                <tr>
                    <td class="meisai-head-col8-1">開始</td>
                    <td class="meisai-head-col8-2">終了</td>
                    <td class="meisai-head-col9-1">開始</td>
                    <td class="meisai-head-col9-2">終了</td>
                    <td class="meisai-head-col10-1">開始</td>
                    <td class="meisai-head-col10-2">終了</td>
                    <?php for ($i = 1; $i <= $tankaNumber; $i++): ?>
                        <td class="meisai-head-col11-<?= $i ?>">
                            <span><?= h($tankaName['単価時間帯' . $i . '名称']) ?></span>
                        </td>
                    <?php endfor; ?>
                </tr>
                </thead>
                <tbody id="meisaiBody">
                <?php foreach ($kintaiResult as $key => $row): ?>
                    <input type="hidden" name="hidTan1_<?= $key ?>" id="hidTan1_<?= $key ?>"
                           value="<?= h($row['単価1時間']) ?>"/>
                    <input type="hidden" name="hidTan2_<?= $key ?>" id="hidTan2_<?= $key ?>"
                           value="<?= h($row['単価2時間']) ?>"/>
                    <input type="hidden" name="hidTan3_<?= $key ?>" id="hidTan3_<?= $key ?>"
                           value="<?= h($row['単価3時間']) ?>"/>
                    <input type="hidden" name="hidTan4_<?= $key ?>" id="hidTan4_<?= $key ?>"
                           value="<?= h($row['単価4時間']) ?>"/>
                    <input type="hidden" name="hidWorkTime_<?= $key ?>" id="hidWorkTime_<?= $key ?>"
                           value="<?= h($row['実労働時間']) ?>"/>
                    <?php if ($row['応援先部署不明区分'] === "1"): ?>
                        <?php $backColor = "record-cell-error-ouen" ?>
                    <?php elseif ($row['応援者'] === "1"): ?>
                        <?php $backColor = "record-cell-ouen-data" ?>
                    <?php else: ?>
                        <?php $backColor = "" ?>
                    <?php endif; ?>
                    <tr id="tr_<?= $key ?>" class="meisai-data">
                        <input type="hidden" name="hidConfirmFlag_<?= $key ?>" id="hidConfirmFlag_<?= $key ?>"
                               value="<?= h($row['確認ﾌﾗｸﾞ']) ?>"/>
                        <input type="hidden" name="hidKigyoCode_<?= $key ?>" id="hidKigyoCode_<?= $key ?>"
                               value="<?= h($row['企業CD']) ?>"/>
                        <input type="hidden" name="hidEmployeeCode_<?= $key ?>" id="hidEmployeeCode_<?= $key ?>"
                               value="<?= h($row['社員CD']) ?>"/>
                        <input type="hidden" name="hidNengappi_<?= $key ?>" id="hidNengappi_<?= $key ?>"
                               value="<?= h($row['年月日']) ?>"/>
                        <input type="hidden" name="hidInputControl_<?= $key ?>" id="hidInputControl_<?= $key ?>"
                               value="<?= h($row['入力制御']) ?>"/>
                        <td class="<?= $backColor ?>" rowspan="<?= $rowSpan ?>">
                            <div id="actionToggleMeisai_<?= $key ?>"
                                 class="actionToggleMeisai text-button reset-criteria-button toggle-symbol">▼
                            </div>
                        </td>
                        <?php if ($kintaiSummary['確認ﾁｪｯｸ表示'] !== "0"): ?>
                            <td class="meisai-data-col1 <?= $backColor ?>" rowspan="<?= $rowSpan ?>">
                                <?php if (h($row['勤怠ﾁｪｯｸ区分']) === "1" && h($row['勤怠確認区分']) !== "3"): ?>
                                    <?php if ($row['入力制御'] === "0"): ?>
                                        <?= $this->AspitFood->checkbox('confirmFlag_' . $key, ['id' => 'confirmFlag_' . $key, 'class' => 'confirmFlag', 'checked' => $row['確認ﾌﾗｸﾞ']]); ?>
                                    <?php else: ?>
                                        <?= $this->AspitFood->checkbox('confirmFlag_' . $key, ['id' => 'confirmFlag_' . $key, 'class' => 'confirmFlag', 'checked' => $row['確認ﾌﾗｸﾞ'], 'disabled' => true]); ?>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                        <?php if ($meisaiFormData['searchCondition'] === Tbf050Dao::SEARCH_NENGAPPI): ?>
                            <td class="meisai-data-col2 employeeCode <?= $backColor ?>" rowspan="<?= $rowSpan ?>">
                                <span><?= h($row['表示用社員CD']) ?></span>
                            </td>
                            <td class="meisai-data-col3 employeeName <?= $backColor ?>" rowspan="<?= $rowSpan ?>">
                            <span class="link-text link-employeeName" id="<?= $key ?>"><?= h($row['氏名']) ?>
                                <input type="hidden" name="hidEmployeeCode" id="hidEmployeeCode"
                                       value="<?= h($row['社員CD']) ?>"/>
                                <input type="hidden" name="hidDisplayEmployeeCode" id="hidDisplayEmployeeCode"
                                       value="<?= h($row['表示用社員CD']) ?>"/>
                            </span>
                            </td>
                            <td class="meisai-data-col4 employeeKubun <?= $backColor ?>" rowspan="<?= $rowSpan ?>">
                                <span><?= h($row['社員区分名']) ?></span>
                            </td>
                        <?php elseif ($meisaiFormData['searchCondition'] === Tbf050Dao::SEARCH_EMPLOYEE): ?>
                            <td class="meisai-data-col16 nengappi <?= $backColor ?>" rowspan="<?= $rowSpan ?>">
                            <span class="link-text link-targetDate"><?= h($row['日付']) ?>
                                <input type="hidden" name="hidTargetDate" id="hidTargetDate"
                                       value="<?= h($row['年月日']) ?>"/>
                                <input type="hidden" name="hidTenpoCode" id="hidTenpoCode"
                                       value="<?= h($row['店舗CD']) ?>"/>
                            </span>
                            </td>
                            <td class="meisai-data-col17 weekday <?= $backColor ?>" rowspan="<?= $rowSpan ?>">
                                <?php if ($row['曜日CD'] === "1"): ?>
                                    <span class="targetDate-display-sunday"><?= h($row['曜日名']) ?></span>
                                <?php elseif ($row['曜日CD'] === "7"): ?>
                                    <span class="targetDate-display-saturday"><?= h($row['曜日名']) ?></span>
                                <?php else: ?>
                                    <span><?= h($row['曜日名']) ?></span>
                                <?php endif; ?>
                            </td>
                        <?php else: ?>
                            <td class="meisai-data-col18 nengappi <?= $backColor ?>" rowspan="<?= $rowSpan ?>">
                                <span><?= h($row['年月日']) ?></span>
                            </td>
                            <td class="meisai-data-col17 weekday <?= $backColor ?>" rowspan="<?= $rowSpan ?>">
                                <?php if ($row['曜日CD'] === "1"): ?>
                                    <span class="targetDate-display-sunday"><?= h($row['曜日名']) ?></span>
                                <?php elseif ($row['曜日CD'] === "7"): ?>
                                    <span class="targetDate-display-saturday"><?= h($row['曜日名']) ?></span>
                                <?php else: ?>
                                    <span><?= h($row['曜日名']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="meisai-data-col2 employeeCode <?= $backColor ?>" rowspan="<?= $rowSpan ?>">
                                <span><?= h($row['表示用社員CD']) ?></span>
                            </td>
                            <td class="meisai-data-col3 employeeName <?= $backColor ?>" rowspan="<?= $rowSpan ?>">
                                <span><?= h($row['氏名']) ?></span>
                            </td>
                            <td class="meisai-data-col4 employeeKubun <?= $backColor ?>" rowspan="<?= $rowSpan ?>">
                                <span><?= h($row['社員区分名']) ?></span>
                            </td>
                        <?php endif; ?>
                        <?php if ($row['入力制御'] === "0"): ?>
                            <td class="meisai-data-col5 workKubun <?= $backColor ?>" id="<?= $key ?>"
                                rowspan="<?= $rowSpan ?>">
                                <?php if ($row['ＦＣ店舗設定'] === "0"): ?>
                                    <?php if ($row['社員区分'] === "0"): ?>
                                        <?= $this->AspitFood->select('workKubun_' . $key, $workKubun[$row['年月日'] <= $meisaiFormData['today']], ['class' => 'width-full selWorkKubun', 'val' => sprintf('%02d', $row['勤務区分']) . $row['勤務種別'] . sprintf('%02d', $row['勤務分類'])]); ?>
                                    <?php else: ?>
                                        <?php if ($row['半休表示'] === "1"): ?>
                                            <?= $this->AspitFood->select('workKubun_' . $key, $workKubun[$row['年月日'] <= $meisaiFormData['today']], ['class' => 'width-full selWorkKubun', 'val' => sprintf('%02d', $row['勤務区分']) . $row['勤務種別'] . sprintf('%02d', $row['勤務分類'])]); ?>
                                        <?php else: ?>
                                            <?= $this->AspitFood->select('workKubun_' . $key, $workKubunWithoutHalfDay[$row['年月日'] <= $meisaiFormData['today']], ['class' => 'width-full selWorkKubun', 'val' => sprintf('%02d', $row['勤務区分']) . $row['勤務種別'] . sprintf('%02d', $row['勤務分類'])]); ?>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <label for="workKubun_<?= $key ?>"></label>
                                    <select name="workKubun_<?= $key ?>" id="workKubun_<?= $key ?>"
                                            class="width-full selWorkKubun">
                                        <?php if ($row['有休管理設定ﾌﾗｸﾞ'] === "0"): ?>
                                            <?php if ($row['社員区分'] === "0"): ?>
                                                <?php $tempWorkKubun = $workKubunFc0[$row['年月日'] <= $meisaiFormData['today']] ?>
                                            <?php else: ?>
                                                <?php if ($row['半日所定時間PAﾌﾗｸﾞ_店舗'] === Tbf050Dao::HALF_DAY_WORK_PA_ON): ?>
                                                    <?php $tempWorkKubun = $workKubunFc0[$row['年月日'] <= $meisaiFormData['today']] ?>
                                                <?php elseif ($row['半日所定時間PAﾌﾗｸﾞ_店舗'] === Tbf050Dao::HALF_DAY_WORK_PA_OFF): ?>
                                                    <?php $tempWorkKubun = $workKubunFcWithoutHalfDay0[$row['年月日'] <= $meisaiFormData['today']] ?>
                                                <?php else: ?>
                                                    <?php if ($row['半日所定時間PAﾌﾗｸﾞ_FC企業'] === Tbf050Dao::HALF_DAY_WORK_PA_ON): ?>
                                                        <?php $tempWorkKubun = $workKubunFc0[$row['年月日'] <= $meisaiFormData['today']] ?>
                                                    <?php else: ?>
                                                        <?php $tempWorkKubun = $workKubunFcWithoutHalfDay0[$row['年月日'] <= $meisaiFormData['today']] ?>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <?php if ($row['社員区分'] === "0"): ?>
                                                <?php $tempWorkKubun = $workKubunFc1[$row['年月日'] <= $meisaiFormData['today']] ?>
                                            <?php else: ?>
                                                <?php if ($row['半日所定時間PAﾌﾗｸﾞ_店舗'] === Tbf050Dao::HALF_DAY_WORK_PA_ON): ?>
                                                    <?php $tempWorkKubun = $workKubunFc1[$row['年月日'] <= $meisaiFormData['today']] ?>
                                                <?php elseif ($row['半日所定時間PAﾌﾗｸﾞ_店舗'] === Tbf050Dao::HALF_DAY_WORK_PA_OFF): ?>
                                                    <?php $tempWorkKubun = $workKubunFcWithoutHalfDay1[$row['年月日'] <= $meisaiFormData['today']] ?>
                                                <?php else: ?>
                                                    <?php if ($row['半日所定時間PAﾌﾗｸﾞ_FC企業'] === Tbf050Dao::HALF_DAY_WORK_PA_ON): ?>
                                                        <?php $tempWorkKubun = $workKubunFc1[$row['年月日'] <= $meisaiFormData['today']] ?>
                                                    <?php else: ?>
                                                        <?php $tempWorkKubun = $workKubunFcWithoutHalfDay1[$row['年月日'] <= $meisaiFormData['today']] ?>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                        <?php foreach ($tempWorkKubun as $key1 => $row1): ?>
                                            <?php if ($row1['FCｵｰﾅｰ企業CD'] === $row['FCｵｰﾅｰ企業CD']): ?>
                                                <?php if ($row1['区分'] === sprintf('%02d', $row['勤務区分']) . $row['勤務種別'] . sprintf('%02d', $row['勤務分類'])): ?>
                                                    <option value="<?= $row1['区分'] ?>"
                                                            selected><?= $row1['区分名称'] ?></option>
                                                <?php else: ?>
                                                    <option value="<?= $row1['区分'] ?>"><?= $row1['区分名称'] ?></option>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </select>
                                <?php endif; ?>
                                <input type="hidden" name="hidDefaultWorkKubun_<?= $key ?>"
                                       id="hidDefaultWorkKubun_<?= $key ?>"
                                       value="<?= h(sprintf('%02d', $row['勤務区分']) . $row['勤務種別'] . sprintf('%02d', $row['勤務分類'])) ?>"/>
                            </td>
                            <td class="meisai-data-col6 workStartTime <?= $backColor ?>" id="<?= $key ?>">
                                <?= $this->AspitFood->text('workStartTime_' . $key, 5, ['class' => 'alphabet', 'val' => $row['出勤時間']]); ?>
                            </td>
                            <td class="meisai-data-col7 workEndTime <?= $backColor ?>" id="<?= $key ?>">
                                <?= $this->AspitFood->text('workEndTime_' . $key, 5, ['class' => 'alphabet', 'val' => $row['退勤時間']]); ?>
                            </td>
                            <td class="meisai-data-col8-1 rest1StartTime <?= $backColor ?>" id="<?= $key ?>">
                                <?= $this->AspitFood->text('rest1StartTime_' . $key, 5, ['class' => 'alphabet', 'val' => $row['休憩1開始時間']]); ?>
                            </td>
                            <td class="meisai-data-col8-2 rest1EndTime <?= $backColor ?>" id="<?= $key ?>">
                                <?= $this->AspitFood->text('rest1EndTime_' . $key, 5, ['class' => 'alphabet', 'val' => $row['休憩1終了時間']]); ?>
                            </td>
                            <td class="meisai-data-col9-1 rest2StartTime <?= $backColor ?>" id="<?= $key ?>">
                                <?= $this->AspitFood->text('rest2StartTime_' . $key, 5, ['class' => 'alphabet', 'val' => $row['休憩2開始時間']]); ?>
                            </td>
                            <td class="meisai-data-col9-2 rest2EndTime <?= $backColor ?>" id="<?= $key ?>">
                                <?= $this->AspitFood->text('rest2EndTime_' . $key, 5, ['class' => 'alphabet', 'val' => $row['休憩2終了時間']]); ?>
                            </td>
                            <td class="meisai-data-col10-1 rest3StartTime <?= $backColor ?>" id="<?= $key ?>">
                                <?= $this->AspitFood->text('rest3StartTime_' . $key, 5, ['class' => 'alphabet', 'val' => $row['休憩3開始時間']]); ?>
                            </td>
                            <td class="meisai-data-col10-2 rest3EndTime <?= $backColor ?>" id="<?= $key ?>">
                                <?= $this->AspitFood->text('rest3EndTime_' . $key, 5, ['class' => 'alphabet', 'val' => $row['休憩3終了時間']]); ?>
                            </td>
                        <?php else: ?>
                            <td class="meisai-data-col5 workKubun <?= $backColor ?>" id="<?= $key ?>"
                                rowspan="<?= $rowSpan ?>">
                                <?php if ($row['ＦＣ店舗設定'] === "0"): ?>
                                    <?php if ($row['社員区分'] === "0"): ?>
                                        <?= $this->AspitFood->select('workKubun_' . $key, $workKubun[$row['年月日'] <= $meisaiFormData['today']], ['class' => 'width-full selWorkKubun', 'val' => sprintf('%02d', $row['勤務区分']) . $row['勤務種別'] . sprintf('%02d', $row['勤務分類']), 'disabled' => true]); ?>
                                    <?php else: ?>
                                        <?php if ($row['半休表示'] === "1"): ?>
                                            <?= $this->AspitFood->select('workKubun_' . $key, $workKubun[$row['年月日'] <= $meisaiFormData['today']], ['class' => 'width-full selWorkKubun', 'val' => sprintf('%02d', $row['勤務区分']) . $row['勤務種別'] . sprintf('%02d', $row['勤務分類']), 'disabled' => true]); ?>
                                        <?php else: ?>
                                            <?= $this->AspitFood->select('workKubun_' . $key, $workKubunWithoutHalfDay[$row['年月日'] <= $meisaiFormData['today']], ['class' => 'width-full selWorkKubun', 'val' => sprintf('%02d', $row['勤務区分']) . $row['勤務種別'] . sprintf('%02d', $row['勤務分類']), 'disabled' => true]); ?>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <select name="workKubun_<?= $key ?>" id="workKubun_<?= $key ?>"
                                            class="width-full selWorkKubun" disabled>
                                        <?php if ($row['有休管理設定ﾌﾗｸﾞ'] === "0"): ?>
                                            <?php if ($row['社員区分'] === "0"): ?>
                                                <?php $tempWorkKubun = $workKubunFc0[$row['年月日'] <= $meisaiFormData['today']] ?>
                                            <?php else: ?>
                                                <?php if ($row['半日所定時間PAﾌﾗｸﾞ_店舗'] === Tbf050Dao::HALF_DAY_WORK_PA_ON): ?>
                                                    <?php $tempWorkKubun = $workKubunFc0[$row['年月日'] <= $meisaiFormData['today']] ?>
                                                <?php elseif ($row['半日所定時間PAﾌﾗｸﾞ_店舗'] === Tbf050Dao::HALF_DAY_WORK_PA_OFF): ?>
                                                    <?php $tempWorkKubun = $workKubunFcWithoutHalfDay0[$row['年月日'] <= $meisaiFormData['today']] ?>
                                                <?php else: ?>
                                                    <?php if ($row['半日所定時間PAﾌﾗｸﾞ_FC企業'] === Tbf050Dao::HALF_DAY_WORK_PA_ON): ?>
                                                        <?php $tempWorkKubun = $workKubunFc0[$row['年月日'] <= $meisaiFormData['today']] ?>
                                                    <?php else: ?>
                                                        <?php $tempWorkKubun = $workKubunFcWithoutHalfDay0[$row['年月日'] <= $meisaiFormData['today']] ?>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <?php if ($row['社員区分'] === "0"): ?>
                                                <?php $tempWorkKubun = $workKubunFc1[$row['年月日'] <= $meisaiFormData['today']] ?>
                                            <?php else: ?>
                                                <?php if ($row['半日所定時間PAﾌﾗｸﾞ_店舗'] === Tbf050Dao::HALF_DAY_WORK_PA_ON): ?>
                                                    <?php $tempWorkKubun = $workKubunFc1[$row['年月日'] <= $meisaiFormData['today']] ?>
                                                <?php elseif ($row['半日所定時間PAﾌﾗｸﾞ_店舗'] === Tbf050Dao::HALF_DAY_WORK_PA_OFF): ?>
                                                    <?php $tempWorkKubun = $workKubunFcWithoutHalfDay1[$row['年月日'] <= $meisaiFormData['today']] ?>
                                                <?php else: ?>
                                                    <?php if ($row['半日所定時間PAﾌﾗｸﾞ_FC企業'] === Tbf050Dao::HALF_DAY_WORK_PA_ON): ?>
                                                        <?php $tempWorkKubun = $workKubunFc1[$row['年月日'] <= $meisaiFormData['today']] ?>
                                                    <?php else: ?>
                                                        <?php $tempWorkKubun = $workKubunFcWithoutHalfDay1[$row['年月日'] <= $meisaiFormData['today']] ?>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                        <?php foreach ($tempWorkKubun as $key1 => $row1): ?>
                                            <?php if ($row1['FCｵｰﾅｰ企業CD'] === $row['FCｵｰﾅｰ企業CD']): ?>
                                                <?php if ($row1['区分'] === sprintf('%02d', $row['勤務区分']) . $row['勤務種別'] . sprintf('%02d', $row['勤務分類'])): ?>
                                                    <option value="<?= $row1['区分'] ?>"
                                                            selected><?= $row1['区分名称'] ?></option>
                                                <?php else: ?>
                                                    <option value="<?= $row1['区分'] ?>"><?= $row1['区分名称'] ?></option>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </select>
                                <?php endif; ?>
                                <input type="hidden" name="hidDefaultWorkKubun_<?= $key ?>"
                                       id="hidDefaultWorkKubun_<?= $key ?>"
                                       value="<?= h(sprintf('%02d', $row['勤務区分']) . $row['勤務種別'] . sprintf('%02d', $row['勤務分類'])) ?>"/>
                            </td>
                            <td class="meisai-data-col6 workStartTime <?= $backColor ?>" id="<?= $key ?>">
                                <span><?= h($row['出勤時間']) ?></span>
                                <input type="hidden" name="workStartTime_<?= $key ?>" id="workStartTime_<?= $key ?>"
                                       value="<?= h($row['出勤時間']) ?>"/>
                            </td>
                            <td class="meisai-data-col7 workEndTime <?= $backColor ?>" id="<?= $key ?>">
                                <span><?= h($row['退勤時間']) ?></span>
                                <input type="hidden" name="workEndTime_<?= $key ?>" id="workEndTime_<?= $key ?>"
                                       value="<?= h($row['退勤時間']) ?>"/>
                            </td>
                            <td class="meisai-data-col8-1 rest1StartTime <?= $backColor ?>" id="<?= $key ?>">
                                <span><?= h($row['休憩1開始時間']) ?></span>
                                <input type="hidden" name="rest1StartTime_<?= $key ?>" id="rest1StartTime_<?= $key ?>"
                                       value="<?= h($row['休憩1開始時間']) ?>"/>
                            </td>
                            <td class="meisai-data-col8-2 rest1EndTime <?= $backColor ?>" id="<?= $key ?>">
                                <span><?= h($row['休憩1終了時間']) ?></span>
                                <input type="hidden" name="rest1EndTime_<?= $key ?>" id="rest1EndTime_<?= $key ?>"
                                       value="<?= h($row['休憩1終了時間']) ?>"/>
                            </td>
                            <td class="meisai-data-col9-1 rest2StartTime <?= $backColor ?>" id="<?= $key ?>">
                                <span><?= h($row['休憩2開始時間']) ?></span>
                                <input type="hidden" name="rest2StartTime_<?= $key ?>" id="rest2StartTime_<?= $key ?>"
                                       value="<?= h($row['休憩2開始時間']) ?>"/>
                            </td>
                            <td class="meisai-data-col9-2 rest2EndTime <?= $backColor ?>" id="<?= $key ?>">
                                <span><?= h($row['休憩2終了時間']) ?></span>
                                <input type="hidden" name="rest2EndTime_<?= $key ?>" id="rest2EndTime_<?= $key ?>"
                                       value="<?= h($row['休憩2終了時間']) ?>"/>
                            </td>
                            <td class="meisai-data-col10-1 rest3StartTime <?= $backColor ?>" id="<?= $key ?>">
                                <span><?= h($row['休憩3開始時間']) ?></span>
                                <input type="hidden" name="rest3StartTime_<?= $key ?>" id="rest3StartTime_<?= $key ?>"
                                       value="<?= h($row['休憩3開始時間']) ?>"/>
                            </td>
                            <td class="meisai-data-col10-2 rest3EndTime <?= $backColor ?>" id="<?= $key ?>">
                                <span><?= h($row['休憩3終了時間']) ?></span>
                                <input type="hidden" name="rest3EndTime_<?= $key ?>" id="rest3EndTime_<?= $key ?>"
                                       value="<?= h($row['休憩3終了時間']) ?>"/>
                            </td>
                        <?php endif; ?>
                        <?php for ($i = 1; $i <= $tankaNumber; $i++): ?>
                            <td class="meisai-data-col11-<?= $i ?> <?= $backColor ?>" rowspan="<?= $rowSpan ?>">
                                <?php if ($row['単価' . $i . '時間'] > 0): ?>
                                    <?php if ($row['時間表示方法'] === "1"): ?>
                                        <span id="tanka<?= $i ?>_<?= $key ?>"><?= h(number_format($row['単価' . $i . '時間'], 2)) ?></span>
                                    <?php else: ?>
                                        <span
                                            id="tanka<?= $i ?>_<?= $key ?>"><?= h(DateTimeUtility::convertHourValueToHHMM($row['単価' . $i . '時間'])) ?></span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span id="tanka<?= $i ?>_<?= $key ?>"></span>
                                <?php endif; ?>
                            </td>
                        <?php endfor; ?>
                        <td class="meisai-data-col12 <?= $backColor ?>" rowspan="<?= $rowSpan ?>">
                            <?php if ($row['実労働時間'] > 0): ?>
                                <?php if ($row['時間表示方法'] === "1"): ?>
                                    <span id="workTime_<?= $key ?>"><?= h(number_format($row['実労働時間'], 2)) ?></span>
                                <?php else: ?>
                                    <span id="workTime_<?= $key ?>"><?= h(DateTimeUtility::convertHourValueToHHMM($row['実労働時間'])) ?></span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span id="workTime_<?= $key ?>"></span>
                            <?php endif; ?>
                        </td>
                        <?php if ($row['入力制御'] === "0"): ?>
                            <?php for ($i = 1; $i <= $countNumber; $i++): ?>
                                <td class="meisai-data-col13-<?= $i ?> count<?= $i ?> <?= $backColor ?>"
                                    rowspan="<?= $rowSpan ?>">
                                    <?php if ($row['ｶｳﾝﾄ' . $i] === "0"): ?>
                                        <?= $this->AspitFood->text('count' . $i . '_' . $key, 2, ['class' => 'numeric-2 input-count', 'val' => '']); ?>
                                    <?php else: ?>
                                        <?= $this->AspitFood->text('count' . $i . '_' . $key, 2, ['class' => 'numeric-2 input-count', 'val' => $row['ｶｳﾝﾄ' . $i]]); ?>
                                    <?php endif; ?>
                                </td>
                            <?php endfor; ?>
                        <?php else: ?>
                            <?php for ($i = 1; $i <= $countNumber; $i++): ?>
                                <td class="meisai-data-col13-<?= $i ?> count<?= $i ?> <?= $backColor ?>"
                                    rowspan="<?= $rowSpan ?>">
                                    <?php if ($row['ｶｳﾝﾄ' . $i] === "0"): ?>
                                        <span></span>
                                    <?php else: ?>
                                        <span><?= h($row['ｶｳﾝﾄ' . $i]) ?></span>
                                    <?php endif; ?>
                                    <input type="hidden" name="count<?= $i ?>_<?= $key ?>"
                                           id="count<?= $i ?>_<?= $key ?>"
                                           value="<?= h($row['ｶｳﾝﾄ' . $i]) ?>"/>
                                </td>
                            <?php endfor; ?>
                        <?php endif; ?>
                        <td class="meisai-data-col14 <?= $backColor ?>" rowspan="<?= $rowSpan ?>">
                            <?php if ($row['応援時間合計'] !== ""): ?>
                                <?php if ($row['時間表示方法'] === "1"): ?>
                                    <span id="ouenTime_<?= $key ?>"><?= h(number_format($row['応援時間合計'], 2)) ?></span>
                                <?php else: ?>
                                    <span id="ouenTime_<?= $key ?>"><?= h(DateTimeUtility::convertHourValueToHHMM($row['応援時間合計'])) ?></span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span id="ouenTime_<?= $key ?>"></span>
                            <?php endif; ?>
                        </td>
                        <td class="meisai-data-col15 <?= $backColor ?>" rowspan="<?= $rowSpan ?>">
                        <span id="<?= $key ?>" class="link-text link-kintai-detail">確認
                            <input type="hidden" name="hidEmployeeCodeForDetail" id="hidEmployeeCodeForDetail"
                                   value="<?= h($row['社員CD']) ?>"/>
                            <input type="hidden" name="hidTenpoCodeForDetail" id="hidTenpoCodeForDetail"
                                   value="<?= h($row['店舗CD']) ?>"/>
                            <input type="hidden" name="hidTargetDateForDetail" id="hidTargetDateForDetail"
                                   value="<?= h($row['年月日']) ?>"/>
                            <input type="hidden" name="hidInputControlForDetail" id="hidInputControlForDetail"
                                   value="<?= h($row['入力制御']) ?>"/>
                        </span>
                        </td>
                    </tr>
                    <?php if ($meisaiFormData['meisaiDakokuDisplay'] === '1'): ?>
                        <tr id="tr_<?= $key ?>">
                            <td class="meisai-data-col6 record-cell-dakoku-time">
                                <span><?= h($row['打刻出勤時間']) ?></span>
                            </td>
                            <td class="meisai-data-col7 record-cell-dakoku-time">
                                <span><?= h($row['打刻退勤時間']) ?></span>
                            </td>
                            <td class="meisai-data-col8-1 record-cell-dakoku-time">
                                <span><?= h($row['打刻休憩1開始時間']) ?></span>
                            </td>
                            <td class="meisai-data-col8-2 record-cell-dakoku-time">
                                <span><?= h($row['打刻休憩1終了時間']) ?></span>
                            </td>
                            <td class="meisai-data-col9-1 record-cell-dakoku-time">
                                <span><?= h($row['打刻休憩2開始時間']) ?></span>
                            </td>
                            <td class="meisai-data-col9-2 record-cell-dakoku-time">
                                <span><?= h($row['打刻休憩2終了時間']) ?></span>
                            </td>
                            <td class="meisai-data-col10-1 record-cell-dakoku-time">
                                <span><?= h($row['打刻休憩3開始時間']) ?></span>
                            </td>
                            <td class="meisai-data-col10-2 record-cell-dakoku-time">
                                <span><?= h($row['打刻休憩3終了時間']) ?></span>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <tr id="toggleMeisaiRow1_<?= $key ?>" class="display-none">
                        <td rowspan="2" colspan="<?= $colSpan ?>" class="toggleMeisaiBelong">
                            所属店舗名：<?= h($row['店舗名称']) ?><br>所属部署名：<?= h($row['部署名称']) ?>
                        </td>
                        <td rowspan="2" class="toggleMeisaiItemName">出勤</td>
                        <td rowspan="2" class="toggleMeisaiItemName">退勤</td>
                        <td colspan="2" class="toggleMeisaiItemName">休憩１</td>
                        <td colspan="2" class="toggleMeisaiItemName">休憩２</td>
                        <td colspan="2" class="toggleMeisaiItemName">休憩３</td>
                        <?php if ($tankaNumber >= 1): ?>
                            <td colspan="<?= $tankaNumber ?>" class="toggleMeisaiItemName">単価時間</td>
                        <?php endif; ?>
                        <td rowspan="2" class="toggleMeisaiItemName">実労働<br>時間</td>
                        <?php for ($i = 1; $i <= $countNumber; $i++): ?>
                            <td rowspan="2" class="toggleMeisaiItemName">
                                <span><?= h($countName['ｶｳﾝﾄ' . $i . '名称']) ?></span>
                            </td>
                        <?php endfor; ?>
                        <td rowspan="2" class="toggleMeisaiItemName">応援</td>
                        <td rowspan="2" class="toggleMeisaiItemName">詳細</td>
                    </tr>
                    <tr id="toggleMeisaiRow2_<?= $key ?>" class="display-none">
                        <td class="toggleMeisaiItemName">開始</td>
                        <td class="toggleMeisaiItemName">終了</td>
                        <td class="toggleMeisaiItemName">開始</td>
                        <td class="toggleMeisaiItemName">終了</td>
                        <td class="toggleMeisaiItemName">開始</td>
                        <td class="toggleMeisaiItemName">終了</td>
                        <?php for ($i = 1; $i <= $tankaNumber; $i++): ?>
                            <td class="toggleMeisaiItemName">
                                <span><?= h($tankaName['単価時間帯' . $i . '名称']) ?></span>
                            </td>
                        <?php endfor; ?>
                    </tr>
                    <?php /* ↓は背景色交互のための調整用の行 */ ?>
                    <?php if ($meisaiFormData['meisaiDakokuDisplay'] === '0'): ?>
                        <tr></tr>
                    <?php endif; ?>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="under-space"></div>
    </div>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <input type="hidden" name="hidSearchCondition" id="hidSearchCondition"
           value="<?= h($meisaiFormData['searchCondition']) ?>"/>
    <input type="hidden" name="hidTenpoPkey" id="hidTenpoPkey" value="<?= h($meisaiFormData['tenpoPkey']) ?>"/>
    <input type="hidden" name="hidBushoPkey" id="hidBushoPkey" value="<?= h($meisaiFormData['bushoPkey']) ?>"/>
    <input type="hidden" name="hidTargetDateFrom_Y" id="hidTargetDateFrom_Y"
           value="<?= h($meisaiFormData['targetDateFrom_Y']) ?>"/>
    <input type="hidden" name="hidTargetDateFrom_M" id="hidTargetDateFrom_M"
           value="<?= h($meisaiFormData['targetDateFrom_M']) ?>"/>
    <input type="hidden" name="hidTargetYm_Y" id="hidTargetYm_Y" value="<?= h($meisaiFormData['targetYm_Y']) ?>"/>
    <input type="hidden" name="hidTargetYm_M" id="hidTargetYm_M" value="<?= h($meisaiFormData['targetYm_M']) ?>"/>
    <input type="hidden" name="hidKigyoCode" id="hidKigyoCode" value="<?= h($meisaiFormData['kigyoCode']) ?>"/>
    <input type="hidden" name="hidCreateDateTime" id="hidCreateDateTime"
           value="<?= h($meisaiFormData['createDateTime']) ?>"/>
    <input type="hidden" name="hidToday" id="hidToday" value="<?= h($meisaiFormData['today']) ?>"/>
    <input type="hidden" name="hidSelectedEmployeeCode" id="hidSelectedEmployeeCode" value=""/>
    <input type="hidden" name="hidSelectedTargetDate" id="hidSelectedTargetDate" value=""/>
    <input type="hidden" name="hidSelectedInputControl" id="hidSelectedInputControl" value=""/>
    <input type="hidden" name="hidSelectedIndex" id="hidSelectedIndex" value=""/>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>
    <input type="hidden" name="hidMeisaiCount" id="hidMeisaiCount" value="<?= h(count($kintaiResult)) ?>"/>
    <input type="hidden" name="weekdayFlg" id="weekdayFlg" value="<?= h($meisaiFormData['weekdayFlg']) ?>"/>
    <input type="hidden" name="fcmode" id="fcmode" value="<?= h($fcmode) ?>"/>
    <input type="hidden" name="updateKbn" id="updateKbn" value=""/>
    <input type="hidden" name="shiftKbn" id="shiftKbn" value=""/>
    <input type="hidden" name="countNumber" id="countNumber" value="<?= h($countNumber) ?>"/>
    <input type="hidden" name="pageNumber" id="pageNumber" value="<?= h($pageNumber) ?>"/>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" name="resultCode" id="resultCode" value="<?= h($resultCode) ?>"/>
<input type="hidden" name="hidOuenTimeWork" id="hidOuenTimeWork" value=""/>
<input type="hidden" name="hidUpdateButtonDisplay" id="hidUpdateButtonDisplay"
       value="<?= h($kintaiSummary['更新ﾎﾞﾀﾝ表示']) ?>"/>
<input type="hidden" name="hidHeaderTimeDisplayMethod" id="hidHeaderTimeDisplayMethod"
       value="<?= h($kintaiSummary['ﾍｯﾀﾞｰTBL_時間表示方法']) ?>"/>
<input type="hidden" name="hidTan1Total" id="hidTan1Total"
       value="<?= h($kintaiSummary['単価1時間合計']) ?>"/>
<input type="hidden" name="hidTan2Total" id="hidTan2Total"
       value="<?= h($kintaiSummary['単価2時間合計']) ?>"/>
<input type="hidden" name="hidTan3Total" id="hidTan3Total"
       value="<?= h($kintaiSummary['単価3時間合計']) ?>"/>
<input type="hidden" name="hidTan4Total" id="hidTan4Total"
       value="<?= h($kintaiSummary['単価4時間合計']) ?>"/>
<input type="hidden" name="hidWorkCount" id="hidWorkCount"
       value="<?= h($kintaiSummary['出勤合計']) ?>"/>
<input type="hidden" name="hidErrorCount" id="hidErrorCount"
       value="<?= h($kintaiSummary['ｴﾗｰ合計']) ?>"/>
<input type="hidden" name="selectedTenpoCode" id="selectedTenpoCode"
       value="<?= h($selectedTenpoCode) ?>"/>
<input type="hidden" name="selectedBushoCode" id="selectedBushoCode"
       value="<?= h($selectedBushoCode) ?>"/>
<input type="hidden" name="selectedEmployeeCode" id="selectedEmployeeCode"
       value="<?= h($selectedEmployeeCode) ?>"/>
<input type="hidden" name="hidLine" id="hidLine" value=""/>

<?php foreach ($kintaiResult as $key => $row): ?>
    <input type="hidden" name="hidOuenDisplayKubun_<?= $key ?>" id="hidOuenDisplayKubun_<?= $key ?>"
           value="<?= h($row['応援表示区分']) ?>"/>
    <input type="hidden" name="hidDateChangeTime_<?= $key ?>" id="hidDateChangeTime_<?= $key ?>"
           value="<?= h($row['日付切替時刻']) ?>"/>
    <input type="hidden" name="hidPaidHolidayCount_<?= $key ?>" id="hidPaidHolidayCount_<?= $key ?>"
           value="<?= h($row['有休残日数']) ?>"/>
    <input type="hidden" name="hidDefaultPaidHolidayCount_<?= $key ?>"
           id="hidDefaultPaidHolidayCount_<?= $key ?>"
           value="<?= h($row['有休残日数']) ?>"/>
    <input type="hidden" name="hidShiftFlag_<?= $key ?>" id="hidShiftFlag_<?= $key ?>"
           value="<?= h($row['ｼﾌﾄ反映ﾌﾗｸﾞ']) ?>"/>
    <input type="hidden" name="hidShiftSettle_<?= $key ?>" id="hidShiftSettle_<?= $key ?>"
           value="<?= h($row['ｼﾌﾄ反映済']) ?>"/>
    <input type="hidden" name="hidTrainingKubun_<?= $key ?>" id="hidTrainingKubun_<?= $key ?>"
           value="<?= h($row['研修者区分']) ?>"/>
    <input type="hidden" name="hidTrainingCompletionDate_<?= $key ?>"
           id="hidTrainingCompletionDate_<?= $key ?>"
           value="<?= h($row['研修完了日']) ?>"/>
    <input type="hidden" name="hidTrainingScheduledDate_<?= $key ?>"
           id="hidTrainingScheduledDate_<?= $key ?>"
           value="<?= h($row['研修完了予定日']) ?>"/>
    <input type="hidden" name="hidTankaTime1StartTime_<?= $key ?>"
           id="hidTankaTime1StartTime_<?= $key ?>"
           value="<?= h($row['時間帯1_開始時間']) ?>"/>
    <input type="hidden" name="hidTankaTime2StartTime_<?= $key ?>"
           id="hidTankaTime2StartTime_<?= $key ?>"
           value="<?= h($row['時間帯2_開始時間']) ?>"/>
    <input type="hidden" name="hidTankaTime3StartTime_<?= $key ?>"
           id="hidTankaTime3StartTime_<?= $key ?>"
           value="<?= h($row['時間帯3_開始時間']) ?>"/>
    <input type="hidden" name="hidTankaTime4StartTime_<?= $key ?>"
           id="hidTankaTime4StartTime_<?= $key ?>"
           value="<?= h($row['時間帯4_開始時間']) ?>"/>
    <input type="hidden" name="hidRest1_<?= $key ?>" id="hidRest1_<?= $key ?>"
           value="<?= h($row['休憩1時間']) ?>"/>
    <input type="hidden" name="hidRest2_<?= $key ?>" id="hidRest2_<?= $key ?>"
           value="<?= h($row['休憩2時間']) ?>"/>
    <input type="hidden" name="hidRest3_<?= $key ?>" id="hidRest3_<?= $key ?>"
           value="<?= h($row['休憩3時間']) ?>"/>
    <input type="hidden" name="hidTanFull1_<?= $key ?>" id="hidTanFull1_<?= $key ?>"
           value="<?= h($row['単価1時間']) ?>"/>
    <input type="hidden" name="hidTanFull2_<?= $key ?>" id="hidTanFull2_<?= $key ?>"
           value="<?= h($row['単価2時間']) ?>"/>
    <input type="hidden" name="hidTanFull3_<?= $key ?>" id="hidTanFull3_<?= $key ?>"
           value="<?= h($row['単価3時間']) ?>"/>
    <input type="hidden" name="hidTanFull4_<?= $key ?>" id="hidTanFull4_<?= $key ?>"
           value="<?= h($row['単価4時間']) ?>"/>
    <input type="hidden" name="hidRestFull1_<?= $key ?>" id="hidRestFull1_<?= $key ?>"
           value="<?= h($row['休憩1時間']) ?>"/>
    <input type="hidden" name="hidRestFull2_<?= $key ?>" id="hidRestFull2_<?= $key ?>"
           value="<?= h($row['休憩2時間']) ?>"/>
    <input type="hidden" name="hidRestFull3_<?= $key ?>" id="hidRestFull3_<?= $key ?>"
           value="<?= h($row['休憩3時間']) ?>"/>
    <input type="hidden" name="hidTimeDisplayMethod_<?= $key ?>" id="hidTimeDisplayMethod_<?= $key ?>"
           value="<?= h($row['時間表示方法']) ?>"/>
    <input type="hidden" name="hidWorkFlg_<?= $key ?>" id="hidWorkFlg_<?= $key ?>"
           value="<?= h($row['出勤ﾌﾗｸﾞ']) ?>"/>
    <input type="hidden" name="hidErrorFlg_<?= $key ?>" id="hidErrorFlg_<?= $key ?>"
           value="<?= h($row['ｴﾗｰﾌﾗｸﾞ']) ?>"/>
    <input type="hidden" name="hidDefaultErrorFlg_<?= $key ?>" id="hidDefaultErrorFlg_<?= $key ?>"
           value="<?= h($row['ｴﾗｰﾌﾗｸﾞ']) ?>"/>
    <input type="hidden" name="hidDakokuDifference_<?= $key ?>" id="hidDakokuDifference_<?= $key ?>"
           value="<?= h($row['打刻差異']) ?>"/>
    <input type="hidden" name="hidOuenError_<?= $key ?>" id="hidOuenError_<?= $key ?>"
           value="<?= h($row['応援先部署不明区分']) ?>"/>
    <input type="hidden" name="hidOuenPerson_<?= $key ?>" id="hidOuenPerson_<?= $key ?>"
           value="<?= h($row['応援者']) ?>"/>
    <input type="hidden" name="hidWorkStartTimeUnit_<?= $key ?>" id="hidWorkStartTimeUnit_<?= $key ?>"
           value="<?= h($row['出勤時間まるめ']) ?>"/>
    <input type="hidden" name="hidWorkEndTimeUnit_<?= $key ?>" id="hidWorkEndTimeUnit_<?= $key ?>"
           value="<?= h($row['退勤時間まるめ']) ?>"/>
    <input type="hidden" name="hidRestTimeUnit_<?= $key ?>" id="hidRestTimeUnit_<?= $key ?>"
           value="<?= h($row['休憩時間まるめ']) ?>"/>
    <input type="hidden" name="hidPaidHolidayConfig_<?= $key ?>" id="hidPaidHolidayConfig_<?= $key ?>"
           value="<?= h($row['有休管理設定ﾌﾗｸﾞ']) ?>"/>
    <input type="hidden" name="hidPaidHolidayManagement_<?= $key ?>" id="hidPaidHolidayManagement_<?= $key ?>"
           value="<?= h($row['有休残管理有']) ?>"/>
    <input type="hidden" name="hidShimeDate_<?= $key ?>" id="hidShimeDate_<?= $key ?>"
           value="<?= h($row['締日']) ?>"/>
    <input type="hidden" name="hidGetsudoFlg_<?= $key ?>" id="hidGetsudoFlg_<?= $key ?>"
           value="<?= h($row['月度ﾌﾗｸﾞ']) ?>"/>
    <input type="hidden" name="hidOuenStartTime_<?= $key ?>" id="hidOuenStartTime_<?= $key ?>"
           value="<?= h($row['応援開始時間']) ?>"/>
    <input type="hidden" name="hidOuenEndTime_<?= $key ?>" id="hidOuenEndTime_<?= $key ?>"
           value="<?= h($row['応援終了時間']) ?>"/>
    <input type="hidden" name="hidDakokuWorkStartTime_<?= $key ?>" id="hidDakokuWorkStartTime_<?= $key ?>"
           value="<?= h($row['打刻出勤時間']) ?>"/>
    <input type="hidden" name="hidDakokuWorkEndTime_<?= $key ?>" id="hidDakokuWorkEndTime_<?= $key ?>"
           value="<?= h($row['打刻退勤時間']) ?>"/>
    <input type="hidden" name="hidDakokuRest1StartTime_<?= $key ?>" id="hidDakokuRest1StartTime_<?= $key ?>"
           value="<?= h($row['打刻休憩1開始時間']) ?>"/>
    <input type="hidden" name="hidDakokuRest1EndTime_<?= $key ?>" id="hidDakokuRest1EndTime_<?= $key ?>"
           value="<?= h($row['打刻休憩1終了時間']) ?>"/>
    <input type="hidden" name="hidDakokuRest2StartTime_<?= $key ?>" id="hidDakokuRest2StartTime_<?= $key ?>"
           value="<?= h($row['打刻休憩2開始時間']) ?>"/>
    <input type="hidden" name="hidDakokuRest2EndTime_<?= $key ?>" id="hidDakokuRest2EndTime_<?= $key ?>"
           value="<?= h($row['打刻休憩2終了時間']) ?>"/>
    <input type="hidden" name="hidDakokuRest3StartTime_<?= $key ?>" id="hidDakokuRest3StartTime_<?= $key ?>"
           value="<?= h($row['打刻休憩3開始時間']) ?>"/>
    <input type="hidden" name="hidDakokuRest3EndTime_<?= $key ?>" id="hidDakokuRest3EndTime_<?= $key ?>"
           value="<?= h($row['打刻休憩3終了時間']) ?>"/>
    <input type="hidden" name="hidWorkStartTimeDakokuDifference_<?= $key ?>"
           id="hidWorkStartTimeDakokuDifference_<?= $key ?>"
           value="<?= h($row['出勤時間打刻差異']) ?>"/>
    <input type="hidden" name="hidWorkEndTimeDakokuDifference_<?= $key ?>"
           id="hidWorkEndTimeDakokuDifference_<?= $key ?>"
           value="<?= h($row['退勤時間打刻差異']) ?>"/>
    <input type="hidden" name="hidRest1StartTimeDakokuDifference_<?= $key ?>"
           id="hidRest1StartTimeDakokuDifference_<?= $key ?>"
           value="<?= h($row['休憩1開始時間打刻差異']) ?>"/>
    <input type="hidden" name="hidRest1EndTimeDakokuDifference_<?= $key ?>"
           id="hidRest1EndTimeDakokuDifference_<?= $key ?>"
           value="<?= h($row['休憩1終了時間打刻差異']) ?>"/>
    <input type="hidden" name="hidRest2StartTimeDakokuDifference_<?= $key ?>"
           id="hidRest2StartTimeDakokuDifference_<?= $key ?>"
           value="<?= h($row['休憩2開始時間打刻差異']) ?>"/>
    <input type="hidden" name="hidRest2EndTimeDakokuDifference_<?= $key ?>"
           id="hidRest2EndTimeDakokuDifference_<?= $key ?>"
           value="<?= h($row['休憩2終了時間打刻差異']) ?>"/>
    <input type="hidden" name="hidRest3StartTimeDakokuDifference_<?= $key ?>"
           id="hidRest3StartTimeDakokuDifference_<?= $key ?>"
           value="<?= h($row['休憩3開始時間打刻差異']) ?>"/>
    <input type="hidden" name="hidRest3EndTimeDakokuDifference_<?= $key ?>"
           id="hidRest3EndTimeDakokuDifference_<?= $key ?>"
           value="<?= h($row['休憩3終了時間打刻差異']) ?>"/>
    <input type="hidden" name="hidOuenDataFlg_<?= $key ?>"
           id="hidOuenDataFlg_<?= $key ?>"
           value="<?= h($row['応援ﾃﾞｰﾀﾌﾗｸﾞ']) ?>"/>
<?php endforeach; ?>
