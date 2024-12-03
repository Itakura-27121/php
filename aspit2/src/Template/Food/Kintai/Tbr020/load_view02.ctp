<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Utility\datetimeUtility;
use App\Controller\Food\Kintai\Dao\Tbr020Dao;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var mixed[]       $meisaiFormData
 * @var mixed[]       $tenpoList
 * @var mixed[]       $bushoList
 * @var mixed[]       $employeeList
 * @var mixed[]       $meisaiData
 * @var mixed[]       $ouenInData
 * @var mixed[]       $ouenOutData
 * @var string        $pageNumber
 * @var string        $totalPageNumber
 * @var string        $selectedTenpoPkey
 * @var string        $selectedBushoPkey
 * @var string        $selectedEmployeeCode
 * @var string        $tankaNumber
 * @var string        $countNumber
 * @var mixed[]       $tankaName
 * @var mixed[]       $countName
 * @var mixed[]       $tankaNameOuenIn
 * @var mixed[]       $tankaNameOuenOut
 * @var string        $searchCondition
 * @var string        $targetDate
 * @var string        $meisaiDakokuDisplay
 * @var string        $fcmode
 * @var string        $kintaiShiftAppUseFlag
 * @version  18.5.9   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 * @version  19.1.8   No.17_089 勤怠大改修PJ_3次 打刻差異(抽出条件)追加 by 岩武
 * @version  Rev 20.1.30  No.19_017 警告機能追加(s-939、s-1006)  警告者一覧への遷移と戻り処理追加 by 力久
 * @version  Rev 24.11.22 V2A9-454 勤怠申請時の通知・表示機能追加（s-1205） by 堺
 */
?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
<div>
    <input type="hidden" name="hidSelectedTenpoPkey" id="hidSelectedTenpoPkey"
           value="<?= h($selectedTenpoPkey) ?>"/>
    <input type="hidden" name="hidSelectedBushoPkey" id="hidSelectedBushoPkey"
           value="<?= h($selectedBushoPkey) ?>"/>
    <input type="hidden" name="hidSelectedEmployeeCode" id="hidSelectedEmployeeCode"
           value="<?= h($selectedEmployeeCode) ?>"/>
    <input type="hidden" name="headerKigyoCode" id="headerKigyoCode"
           value="<?= h($meisaiFormData['headerKigyoCode']) ?>"/>
    <input type="hidden" name="headerTenpoCode" id="headerTenpoCode"
           value="<?= h($meisaiFormData['headerTenpoCode']) ?>"/>
    <input type="hidden" name="headerBushoCode" id="headerBushoCode"
           value="<?= h($meisaiFormData['headerBushoCode']) ?>"/>
    <input type="hidden" name="headerKanriKbnCode" id="headerKanriKbnCode"
           value="<?= h($meisaiFormData['headerKanriKbnCode']) ?>"/>
    <input type="hidden" name="headerKigyoName" id="headerKigyoName"
           value="<?= h($meisaiFormData['headerKigyoName']) ?>"/>
    <input type="hidden" name="headerTenpoName" id="headerTenpoName"
           value="<?= h($meisaiFormData['headerTenpoName']) ?>"/>
    <input type="hidden" name="headerBushoName" id="headerBushoName"
           value="<?= h($meisaiFormData['headerBushoName']) ?>"/>
    <input type="hidden" name="headerEmployeeName" id="headerEmployeeName"
           value="<?= h($meisaiFormData['headerEmployeeName']) ?>"/>
    <input type="hidden" name="searchEmployeeKubun" id="searchEmployeeKubun"
           value="<?= h($meisaiFormData['employeeKubun']) ?>"/>
    <input type="hidden" name="searchTargetDateFrom" id="searchTargetDateFrom"
           value="<?= h($meisaiFormData['targetDateFrom']) ?>"/>
    <input type="hidden" name="searchTargetDateTo" id="searchTargetDateTo"
           value="<?= h($meisaiFormData['targetDateTo']) ?>"/>
    <input type="hidden" name="searchTargetYm" id="searchTargetYm"
           value="<?= h($meisaiFormData['targetYm']) ?>"/>
    <?php if ($this->isEdge()): ?>
        <input type="hidden" id="hidIsEdge" value="true">
    <?php else: ?>
        <input type="hidden" id="hidIsEdge" value="false">
    <?php endif; ?>
    <input type="hidden" name="hidSearchCondition" id="hidSearchCondition"
           value="<?= h($searchCondition) ?>"/>
    <input type="hidden" name="hidTargetDate" id="hidTargetDate"
           value="<?= h($targetDate) ?>"/>
    <input type="hidden" name="hidMeisaiDakokuDisplay" id="hidMeisaiDakokuDisplay"
           value="<?= h($meisaiDakokuDisplay) ?>"/>
    <input type="hidden" name="hidCreateDateTime" id="hidCreateDateTime"
           value="<?= h($meisaiFormData['hidCreateDateTime']) ?>"/>
    <input type="hidden" name="pageNumber" id="pageNumber" value="<?= h($pageNumber) ?>"/>
</div>
<div id="headerArea" class="base-color-border">
    <table class="meisaiHeaderTable">
        <tr>
            <td>対象期間：</td>
            <td><?= h($meisaiFormData['headerTargetDate']) ?></td>
            <?php if ($meisaiFormData['isTenpo'] !== '1'): ?>
                <?php if ($meisaiFormData['fcmode'] === FcMode::FC_SEE): ?>
                    <td>企業名(R)：</td>
                <?php elseif ($meisaiFormData['fcmode'] === FcMode::FC_SER): ?>
                    <td>企業名(E)：</td>
                <?php endif; ?>
                <?php if ($meisaiFormData['fcmode'] === FcMode::FC_SEE || $meisaiFormData['fcmode'] === FcMode::FC_SER): ?>
                    <td><?= h($meisaiFormData['headerKigyoName']) ?></td>
                <?php endif; ?>
            <?php endif; ?>
        </tr>
        <tr>
            <?php if ($meisaiFormData['isTenpo'] !== '1'): ?>
                <td>店舗名：</td>
                <?php if (count($tenpoList) > 1): ?>
                    <td>
                        <?= $this->AspitFood->select('headerTenpoPkey', $tenpoList, ['class' => 'width-full', 'val' => '0']); ?>
                    </td>
                <?php else: ?>
                    <td><?= h($meisaiFormData['headerTenpoName']) ?></td>
                    <input type="hidden" name="hidTenpoPkey" id="hidTenpoPkey"
                           value="<?= h($meisaiFormData['headerTenpoPkey']) ?>"/>
                <?php endif; ?>
            <?php endif; ?>
            <?php if ($meisaiFormData['searchCondition'] === Tbr020Dao::SEARCH_DATE): ?>
                <td>出力単位：</td>
                <td><?= h($meisaiFormData['headerOutputUnit']) ?></td>
            <?php else: ?>
                <td>表示所属：</td>
                <td><?= h($meisaiFormData['headerDisplayAffiliation']) ?></td>
            <?php endif; ?>
        </tr>
        <tr>
            <td>部署名：</td>
            <?php if ($meisaiFormData['searchCondition'] === Tbr020Dao::SEARCH_DATE && count($bushoList) > 2): ?>
                <td>
                    <?= $this->AspitFood->select('headerBushoPkey', $bushoList, ['class' => 'width-full', 'val' => '0']); ?>
                </td>
            <?php else: ?>
                <td><?= h($meisaiFormData['headerBushoName']) ?></td>
            <?php endif; ?>
            <td>管理区分：</td>
            <td>
                <span title="<?= h($meisaiFormData['headerKanriKbnList']) ?>"><?= h($meisaiFormData['headerKanriKbnName']) ?></span>
            </td>
        </tr>
        <tr>
            <td>従業員区分：</td>
            <td><?= h($meisaiFormData['headerEmployeeKubun']) ?></td>
            <td>従業員：</td>
            <?php if ($meisaiFormData['searchCondition'] === Tbr020Dao::SEARCH_DATE || !$employeeList): ?>
                <td>
                    <?= h($meisaiFormData['headerEmployeeName']) ?>
                    <input type="hidden" name="hidEmployeeCode" id="hidEmployeeCode"
                           value="<?= h($meisaiFormData['headerEmployeeCode']) ?>"/>
                </td>
            <?php else: ?>
                <td>
                    <?= $this->AspitFood->select('headerEmployeeCode', $employeeList, ['class' => 'width-full', 'val' => '0']); ?>
                </td>
            <?php endif; ?>
        </tr>
    </table>
</div>
<div id="divLinkSpace">
    <div class="flexbox-flex-end">
        <?php if ($searchCondition === '3'): //検索条件が「警告者」の場合 ?>
            <div id="linkToTBR250" class="text-button command-button output-button">警告者一覧</div>
        <?php endif; ?>
        <?php if ($fcmode === FcMode::NORMAL || $fcmode === FcMode::FC_SEE): ?>
            <div id="linkToTBF050" class="text-button command-button output-button">勤怠入力</div>
        <?php endif; ?>
    </div>
</div>
<div class="flexbox-flex-start">
    <div id="outputAll" class="text-button command-button output-button">全データ出力</div>
    <div id="outputSelected" class="text-button command-button output-button">選択データ出力</div>
    <div id="outputCurrent" class="text-button command-button output-button">データ出力</div>
    <?php if ($pageNumber > 1): ?>
        <div id="pagePrev" class="pagination-button text-button"><span class="pagination-symbol-prev"></span></div>
    <?php endif; ?>
    <?php if ($pageNumber < $totalPageNumber): ?>
        <div id="pageNext" class="pagination-button text-button"><span class="pagination-symbol-next"></span></div>
    <?php endif; ?>
</div>
<div id="detailArea">
    <table id="detailTable" class="detail-table">
        <thead>
        <tr>
            <?php if ($meisaiFormData['searchCondition'] === Tbr020Dao::SEARCH_DATE): ?>
            <td class="messageRow" colspan="<?= bcAdd(bcAdd($tankaNumber, $countNumber), 19) ?>">
                <?php else: ?>
            <td class="messageRow" colspan="<?= bcAdd(bcAdd($tankaNumber, $countNumber), 18) ?>">
                <?php endif; ?>
                <?php if ($meisaiFormData['dakokuDifferenceDisplay'] === Tbr020Dao::FLG_OFF): ?>
                    <span id="meisaiNotice">人件費には「交通費・カウント金額」は含まれていません</span>
                <?php else: ?>
                    <?php if ($meisaiFormData['includeAutoCreation'] === Tbr020Dao::FLG_OFF): ?>
                        <span id="meisaiNotice">人件費には「交通費・カウント金額」は含まれていません<br>★：打刻との差異データ</span>
                    <?php else: ?>
                        <span id="meisaiNotice">人件費には「交通費・カウント金額」は含まれていません<br>★：打刻との差異データ　☆：自動生成or打刻なしデータ</span>
                    <?php endif; ?>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <?php if ($meisaiFormData['searchCondition'] === Tbr020Dao::SEARCH_DATE): ?>
                <td colspan="6">
                    <div class="flexbox-center">
                        <div id="displayAll" class="text-button command-button">
                            全項目表示
                        </div>
                    </div>
                </td>
            <?php else: ?>
                <td colspan="5">
                    <div class="flexbox-center">
                        <div id="displayAll" class="text-button command-button">
                            全項目表示
                        </div>
                    </div>
                </td>
            <?php endif; ?>
            <td colspan="2" class="colKintai-0">
                <table class="noDisplayButton-table">
                    <thead>
                    <tr>
                        <td>
                            休憩1
                        </td>
                        <td class="noDisplayButton-area">
                            <div id="0" class="text-button noDisplayKintai-button noDisplayButton">
                                ×
                            </div>
                        </td>
                    </tr>
                    </thead>
                </table>
            </td>
            <td colspan="2" class="colKintai-1">
                <table class="noDisplayButton-table">
                    <thead>
                    <tr>
                        <td>
                            休憩2
                        </td>
                        <td class="noDisplayButton-area">
                            <div>
                                <div id="1" class="text-button noDisplayKintai-button noDisplayButton">
                                    ×
                                </div>
                            </div>
                        </td>
                    </tr>
                    </thead>
                </table>
            </td>
            <td colspan="2" class="colKintai-2">
                <table class="noDisplayButton-table">
                    <thead>
                    <tr>
                        <td>
                            休憩3
                        </td>
                        <td class="noDisplayButton-area">
                            <div id="2" class="text-button noDisplayKintai-button noDisplayButton">
                                ×
                            </div>
                        </td>
                    </tr>
                    </thead>
                </table>
            </td>
            <td rowspan="2" class="meisai-head-col8 colKintai-3">
                <table class="noDisplayButton-table">
                    <thead>
                    <tr>
                        <td class="noDisplayButton-area">
                            <div id="3" class="text-button noDisplayKintai-button noDisplayButton">
                                ×
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            実労働<br>時間
                        </td>
                    </tr>
                    </thead>
                </table>
            </td>
            <?php for ($i = 1; $i <= $tankaNumber; $i++): ?>
                <td rowspan="2" class="meisai-head-col8 colKintai-4-<?= $i ?>">
                    <table class="noDisplayButton-table">
                        <thead>
                        <tr>
                            <td class="noDisplayButton-area">
                                <div id="4-<?= $i ?>" class="text-button noDisplayKintai-button noDisplayButton">
                                    ×
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <?php if (strlen($tankaName['単価時間帯' . $i . '名称']) > 6): ?>
                                    <span><?= h(substr($tankaName['単価時間帯' . $i . '名称'], 0, 6) . "\n" . substr($tankaName['単価時間帯' . $i . '名称'], 6)) ?></span>
                                <?php else: ?>
                                    <span><?= h($tankaName['単価時間帯' . $i . '名称']) ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        </thead>
                    </table>
                </td>
            <?php endfor; ?>
            <td rowspan="2" class="meisai-head-col8 colKintai-5">
                <table class="noDisplayButton-table">
                    <thead>
                    <tr>
                        <td class="noDisplayButton-area">
                            <div id="5" class="text-button noDisplayKintai-button noDisplayButton">
                                ×
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            早出<br>時間
                        </td>
                    </tr>
                    </thead>
                </table>
            </td>
            <td rowspan="2" class="meisai-head-col8 colKintai-6">
                <table class="noDisplayButton-table">
                    <thead>
                    <tr>
                        <td class="noDisplayButton-area">
                            <div id="6" class="text-button noDisplayKintai-button noDisplayButton">
                                ×
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            遅刻早<br>退時間
                        </td>
                    </tr>
                    </thead>
                </table>
            </td>
            <td rowspan="2" class="meisai-head-col8 colKintai-7">
                <table class="noDisplayButton-table">
                    <thead>
                    <tr>
                        <td class="noDisplayButton-area">
                            <div id="7" class="text-button noDisplayKintai-button noDisplayButton">
                                ×
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            残業<br>時間
                        </td>
                    </tr>
                    </thead>
                </table>
            </td>
            <td rowspan="2" class="meisai-head-col8 colKintai-8">
                <table class="noDisplayButton-table">
                    <thead>
                    <tr>
                        <td class="noDisplayButton-area">
                            <div id="8" class="text-button noDisplayKintai-button noDisplayButton">
                                ×
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            休憩<br>時間
                        </td>
                    </tr>
                    </thead>
                </table>
            </td>
            <?php if ($countNumber !== '0'): ?>
                <td colspan="<?= $countNumber ?>" class="colKintai-9">
                    <table class="noDisplayButton-table">
                        <thead>
                        <tr>
                            <td>
                                ｶｳﾝﾄ
                            </td>
                            <td class="noDisplayButton-area">
                                <div id="9" class="text-button noDisplayKintai-button noDisplayButton">
                                    ×
                                </div>
                            </td>
                        </tr>
                        </thead>
                    </table>
                </td>
            <?php endif; ?>
            <td rowspan="2" class="meisai-head-col10 colKintai-10">
                <table class="noDisplayButton-table">
                    <thead>
                    <tr>
                        <td class="noDisplayButton-area">
                            <div id="10" class="text-button noDisplayKintai-button noDisplayButton">
                                ×
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            人件費
                        </td>
                    </tr>
                    </thead>
                </table>
            </td>
            <td rowspan="2" class="meisai-head-col10 colKintai-11">
                <table class="noDisplayButton-table">
                    <thead>
                    <tr>
                        <td class="noDisplayButton-area">
                            <div id="11" class="text-button noDisplayKintai-button noDisplayButton">
                                ×
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            交通費
                        </td>
                    </tr>
                    </thead>
                </table>
            </td>
            <?php if ($kintaiShiftAppUseFlag === Tbr020Dao::FLG_ON): ?>
                <td rowspan="2" class="meisai-head-col10 colKintai-12">
                    <table class="noDisplayButton-table">
                        <thead>
                        <tr>
                            <td class="noDisplayButton-area">
                                <div id="12" class="text-button noDisplayKintai-button noDisplayButton">
                                    ×
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                勤怠<br>申請
                            </td>
                        </tr>
                        </thead>
                    </table>
                </td>
            <?php endif; ?>
        </tr>
        <tr>
            <?php if ($meisaiFormData['searchCondition'] === Tbr020Dao::SEARCH_DATE): ?>
                <td class="meisai-head-col1">従業員<br>コード</td>
                <td class="meisai-head-col2">氏名</td>
                <td class="meisai-head-col3">区<br>分</td>
            <?php else: ?>
                <td class="meisai-head-col4">日付</td>
                <td class="meisai-head-col5">曜日</td>
            <?php endif; ?>
            <td class="meisai-head-col6">勤務<br>区分</td>
            <td class="meisai-head-col7">出勤</td>
            <td class="meisai-head-col7">退勤</td>
            <td class="meisai-head-col7 colKintai-0">開始</td>
            <td class="meisai-head-col7 colKintai-0">終了</td>
            <td class="meisai-head-col7 colKintai-1">開始</td>
            <td class="meisai-head-col7 colKintai-1">終了</td>
            <td class="meisai-head-col7 colKintai-2">開始</td>
            <td class="meisai-head-col7 colKintai-2">終了</td>
            <?php for ($i = 1; $i <= $countNumber; $i++): ?>
                <td class="meisai-head-col9 colKintai-9">
                    <?php if (strlen($countName['ｶｳﾝﾄ' . $i . '名称']) > 6): ?>
                        <span><?= h(substr($countName['ｶｳﾝﾄ' . $i . '名称'], 0, 6) . "\n" . substr($countName['ｶｳﾝﾄ' . $i . '名称'], 6)) ?></span>
                    <?php else: ?>
                        <span><?= h($countName['ｶｳﾝﾄ' . $i . '名称']) ?></span>
                    <?php endif; ?>
                </td>
            <?php endfor; ?>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($meisaiData as $key => $row): ?>
            <tr>
                <?php if ($meisaiFormData['searchCondition'] === Tbr020Dao::SEARCH_DATE): ?>
                    <?php if ($meisaiFormData['meisaiDakokuDisplay'] === Tbr020Dao::FLG_ON): ?>
                        <td rowspan="2" class="meisai-data-col1">
                            <span><?= h($row['表示用社員CD']) ?></span>
                        </td>
                        <td rowspan="2" class="meisai-data-col2">
                            <span><?= h($row['氏名']) ?></span>
                        </td>
                        <td rowspan="2" class="meisai-data-col3">
                            <span><?= h($row['社員区分名']) ?></span>
                        </td>
                        <td rowspan="2" class="meisai-data-col6">
                            <span><?= h($row['出勤区分名']) ?></span>
                        </td>
                    <?php else: ?>
                        <td class="meisai-data-col1">
                            <span><?= h($row['表示用社員CD']) ?></span>
                        </td>
                        <td class="meisai-data-col2">
                            <span><?= h($row['氏名']) ?></span>
                        </td>
                        <td class="meisai-data-col3">
                            <span><?= h($row['社員区分名']) ?></span>
                        </td>
                        <td class="meisai-data-col6">
                            <span><?= h($row['出勤区分名']) ?></span>
                        </td>
                    <?php endif; ?>
                <?php else: ?>
                    <?php if ($meisaiFormData['meisaiDakokuDisplay'] === Tbr020Dao::FLG_ON): ?>
                        <td rowspan="2" class="meisai-data-col4">
                            <?php if ($row['曜日CD'] === "1"): ?>
                                <span class="targetDate-display-sunday"><?= h(date_create($row['年月日'])->format('m/d')) ?></span>
                            <?php elseif ($row['曜日CD'] === "7"): ?>
                                <span class="targetDate-display-saturday"><?= h(date_create($row['年月日'])->format('m/d')) ?></span>
                            <?php else: ?>
                                <span><?= h(date_create($row['年月日'])->format('m/d')) ?></span>
                            <?php endif; ?>
                        </td>
                        <td rowspan="2" class="meisai-data-col5">
                            <?php if ($row['曜日CD'] === "1"): ?>
                                <span class="targetDate-display-sunday"><?= h($row['曜日']) ?></span>
                            <?php elseif ($row['曜日CD'] === "7"): ?>
                                <span class="targetDate-display-saturday"><?= h($row['曜日']) ?></span>
                            <?php else: ?>
                                <span><?= h($row['曜日']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td rowspan="2" class="meisai-data-col6">
                            <span><?= h($row['出勤区分名']) ?></span>
                        </td>
                    <?php else: ?>
                        <td class="meisai-data-col4">
                            <?php if ($row['曜日CD'] === "1"): ?>
                                <span class="targetDate-display-sunday"><?= h(date_create($row['年月日'])->format('m/d')) ?></span>
                            <?php elseif ($row['曜日CD'] === "7"): ?>
                                <span class="targetDate-display-saturday"><?= h(date_create($row['年月日'])->format('m/d')) ?></span>
                            <?php else: ?>
                                <span><?= h(date_create($row['年月日'])->format('m/d')) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="meisai-data-col5">
                            <?php if ($row['曜日CD'] === "1"): ?>
                                <span class="targetDate-display-sunday"><?= h($row['曜日']) ?></span>
                            <?php elseif ($row['曜日CD'] === "7"): ?>
                                <span class="targetDate-display-saturday"><?= h($row['曜日']) ?></span>
                            <?php else: ?>
                                <span><?= h($row['曜日']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="meisai-data-col6">
                            <span><?= h($row['出勤区分名']) ?></span>
                        </td>
                    <?php endif; ?>
                <?php endif; ?>
                <td class="meisai-data-col7">
                    <span><?= h($row['出勤時間']) ?></span>
                </td>
                <td class="meisai-data-col7">
                    <span><?= h($row['退勤時間']) ?></span>
                </td>
                <td class="meisai-data-col7 colKintai-0">
                    <span><?= h($row['休憩1開始時間']) ?></span>
                </td>
                <td class="meisai-data-col7 colKintai-0">
                    <span><?= h($row['休憩1終了時間']) ?></span>
                </td>
                <td class="meisai-data-col7 colKintai-1">
                    <span><?= h($row['休憩2開始時間']) ?></span>
                </td>
                <td class="meisai-data-col7 colKintai-1">
                    <span><?= h($row['休憩2終了時間']) ?></span>
                </td>
                <td class="meisai-data-col7 colKintai-2">
                    <span><?= h($row['休憩3開始時間']) ?></span>
                </td>
                <td class="meisai-data-col7 colKintai-2">
                    <span><?= h($row['休憩3終了時間']) ?></span>
                </td>
                <?php if ($meisaiFormData['meisaiDakokuDisplay'] === Tbr020Dao::FLG_ON): ?>
                    <td rowspan="2" class="meisai-data-col8 colKintai-3">
                        <?php if ($row['時間表示方法'] === Tbr020Dao::TIME_DISPLAY_10): ?>
                            <?php if ($row['実労働時間'] === null): ?>
                                <span></span>
                            <?php else: ?>
                                <span><?= h(number_format($row['実労働時間'], 2)) ?></span>
                            <?php endif; ?>
                        <?php else: ?>
                            <?php if ($row['実労働時間'] === null): ?>
                                <span></span>
                            <?php else: ?>
                                <span><?= h(DateTimeUtility::convertHourValueToHHMM($row['実労働時間'])) ?></span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <?php for ($i = 1; $i <= $tankaNumber; $i++): ?>
                        <td rowspan="2" class="meisai-data-col8 colKintai-4-<?= $i ?>">
                            <?php if ($row['時間表示方法'] === Tbr020Dao::TIME_DISPLAY_10): ?>
                                <?php if ($row['単価' . $i . '時間'] === null): ?>
                                    <span></span>
                                <?php else: ?>
                                    <span><?= h(number_format($row['単価' . $i . '時間'], 2)) ?></span>
                                <?php endif; ?>
                            <?php else: ?>
                                <?php if ($row['単価' . $i . '時間'] === null): ?>
                                    <span></span>
                                <?php else: ?>
                                    <span><?= h(DateTimeUtility::convertHourValueToHHMM($row['単価' . $i . '時間'])) ?></span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    <?php endfor; ?>
                    <td rowspan="2" class="meisai-data-col8 colKintai-5">
                        <?php if ($row['時間表示方法'] === Tbr020Dao::TIME_DISPLAY_10): ?>
                            <?php if ($row['早出時間'] === null): ?>
                                <span></span>
                            <?php else: ?>
                                <span><?= h(number_format($row['早出時間'], 2)) ?></span>
                            <?php endif; ?>
                        <?php else: ?>
                            <?php if ($row['早出時間'] === null): ?>
                                <span></span>
                            <?php else: ?>
                                <span><?= h(DateTimeUtility::convertHourValueToHHMM($row['早出時間'])) ?></span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <td rowspan="2" class="meisai-data-col8 colKintai-6">
                        <?php if ($row['時間表示方法'] === Tbr020Dao::TIME_DISPLAY_10): ?>
                            <?php if ($row['遅刻早退時間'] === null): ?>
                                <span></span>
                            <?php else: ?>
                                <span><?= h(number_format($row['遅刻早退時間'], 2)) ?></span>
                            <?php endif; ?>
                        <?php else: ?>
                            <?php if ($row['遅刻早退時間'] === null): ?>
                                <span></span>
                            <?php else: ?>
                                <span><?= h(DateTimeUtility::convertHourValueToHHMM($row['遅刻早退時間'])) ?></span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <td rowspan="2" class="meisai-data-col8 colKintai-7">
                        <?php if ($row['時間表示方法'] === Tbr020Dao::TIME_DISPLAY_10): ?>
                            <?php if ($row['残業時間'] === null): ?>
                                <span></span>
                            <?php else: ?>
                                <span><?= h(number_format($row['残業時間'], 2)) ?></span>
                            <?php endif; ?>
                        <?php else: ?>
                            <?php if ($row['残業時間'] === null): ?>
                                <span></span>
                            <?php else: ?>
                                <span><?= h(DateTimeUtility::convertHourValueToHHMM($row['残業時間'])) ?></span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <td rowspan="2" class="meisai-data-col8 colKintai-8">
                        <?php if ($row['時間表示方法'] === Tbr020Dao::TIME_DISPLAY_10): ?>
                            <?php if ($row['休憩時間'] === null): ?>
                                <span></span>
                            <?php else: ?>
                                <span><?= h(number_format($row['休憩時間'], 2)) ?></span>
                            <?php endif; ?>
                        <?php else: ?>
                            <?php if ($row['休憩時間'] === null): ?>
                                <span></span>
                            <?php else: ?>
                                <span><?= h(DateTimeUtility::convertHourValueToHHMM($row['休憩時間'])) ?></span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <?php for ($i = 1; $i <= $countNumber; $i++): ?>
                        <td rowspan="2" class="meisai-data-col9 colKintai-9">
                            <?php if ($row['ｶｳﾝﾄ' . $i] === null): ?>
                                <span></span>
                            <?php else: ?>
                                <span><?= h(number_format($row['ｶｳﾝﾄ' . $i], 0)) ?></span>
                            <?php endif; ?>
                        </td>
                    <?php endfor; ?>
                    <td rowspan="2" class="meisai-data-col10 colKintai-10">
                        <?php if ($row['人件費表示ﾌﾗｸﾞ'] === Tbr020Dao::FLG_OFF || is_null($row['人件費'])): ?>
                            <span></span>
                        <?php else: ?>
                            <span><?= h(number_format($row['人件費'], 0)) ?></span>
                        <?php endif; ?>
                    </td>
                    <td rowspan="2" class="meisai-data-col10 colKintai-11">
                        <?php if ($row['交通費'] === null): ?>
                            <span></span>
                        <?php else: ?>
                            <span><?= h(number_format($row['交通費'], 0)) ?></span>
                        <?php endif; ?>
                    </td>
                    <?php if ($kintaiShiftAppUseFlag === Tbr020Dao::FLG_ON): ?>
                        <td rowspan="2" class="meisai-data-col10 colKintai-12">
                            <span><?= h($row['勤怠申請件数']) ?></span>
                        </td>
                    <?php endif; ?>
                    <td rowspan="2" id="meisai-dakokuDifference">
                        <span><?= h($row['打刻差異']) ?></span>
                    </td>
                <?php else: ?>
                    <td class="meisai-data-col8 colKintai-3">
                        <?php if ($meisaiFormData['zeroDisplay'] === Tbr020Dao::FLG_ON || $row['実労働時間'] !== null): ?>
                            <?php if ($row['時間表示方法'] === Tbr020Dao::TIME_DISPLAY_10): ?>
                                <span><?= h(number_format($row['実労働時間'], 2)) ?></span>
                            <?php else: ?>
                                <span><?= h(DateTimeUtility::convertHourValueToHHMM($row['実労働時間'])) ?></span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span></span>
                        <?php endif; ?>
                    </td>
                    <?php for ($i = 1; $i <= $tankaNumber; $i++): ?>
                        <td class="meisai-data-col8 colKintai-4-<?= $i ?>">
                            <?php if ($meisaiFormData['zeroDisplay'] === Tbr020Dao::FLG_ON || $row['単価' . $i . '時間'] !== null): ?>
                                <?php if ($row['時間表示方法'] === Tbr020Dao::TIME_DISPLAY_10): ?>
                                    <span><?= h(number_format($row['単価' . $i . '時間'], 2)) ?></span>
                                <?php else: ?>
                                    <span><?= h(DateTimeUtility::convertHourValueToHHMM($row['単価' . $i . '時間'])) ?></span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span></span>
                            <?php endif; ?>
                        </td>
                    <?php endfor; ?>
                    <td class="meisai-data-col8 colKintai-5">
                        <?php if ($meisaiFormData['zeroDisplay'] === Tbr020Dao::FLG_ON || $row['早出時間'] !== null): ?>
                            <?php if ($row['時間表示方法'] === Tbr020Dao::TIME_DISPLAY_10): ?>
                                <span><?= h(number_format($row['早出時間'], 2)) ?></span>
                            <?php else: ?>
                                <span><?= h(DateTimeUtility::convertHourValueToHHMM($row['早出時間'])) ?></span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span></span>
                        <?php endif; ?>
                    </td>
                    <td class="meisai-data-col8 colKintai-6">
                        <?php if ($meisaiFormData['zeroDisplay'] === Tbr020Dao::FLG_ON || $row['遅刻早退時間'] !== null): ?>
                            <?php if ($row['時間表示方法'] === Tbr020Dao::TIME_DISPLAY_10): ?>
                                <span><?= h(number_format($row['遅刻早退時間'], 2)) ?></span>
                            <?php else: ?>
                                <span><?= h(DateTimeUtility::convertHourValueToHHMM($row['遅刻早退時間'])) ?></span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span></span>
                        <?php endif; ?>
                    </td>
                    <td class="meisai-data-col8 colKintai-7">
                        <?php if ($meisaiFormData['zeroDisplay'] === Tbr020Dao::FLG_ON || $row['残業時間'] !== null): ?>
                            <?php if ($row['時間表示方法'] === Tbr020Dao::TIME_DISPLAY_10): ?>
                                <span><?= h(number_format($row['残業時間'], 2)) ?></span>
                            <?php else: ?>
                                <span><?= h(DateTimeUtility::convertHourValueToHHMM($row['残業時間'])) ?></span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span></span>
                        <?php endif; ?>
                    </td>
                    <td class="meisai-data-col8 colKintai-8">
                        <?php if ($meisaiFormData['zeroDisplay'] === Tbr020Dao::FLG_ON || $row['休憩時間'] !== null): ?>
                            <?php if ($row['時間表示方法'] === Tbr020Dao::TIME_DISPLAY_10): ?>
                                <span><?= h(number_format($row['休憩時間'], 2)) ?></span>
                            <?php else: ?>
                                <span><?= h(DateTimeUtility::convertHourValueToHHMM($row['休憩時間'])) ?></span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span></span>
                        <?php endif; ?>
                    </td>
                    <?php for ($i = 1; $i <= $countNumber; $i++): ?>
                        <td class="meisai-data-col9 colKintai-9">
                            <?php if ($meisaiFormData['zeroDisplay'] === Tbr020Dao::FLG_ON || $row['ｶｳﾝﾄ' . $i] !== null): ?>
                                <span><?= h(number_format($row['ｶｳﾝﾄ' . $i], 0)) ?></span>
                            <?php else: ?>
                                <span></span>
                            <?php endif; ?>
                        </td>
                    <?php endfor; ?>
                    <td class="meisai-data-col10 colKintai-10">
                        <?php if ($row['人件費表示ﾌﾗｸﾞ'] === Tbr020Dao::FLG_OFF || is_null($row['人件費'])): ?>
                            <span></span>
                        <?php else: ?>
                            <span><?= h(number_format($row['人件費'], 0)) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="meisai-data-col10 colKintai-11">
                        <?php if ($meisaiFormData['zeroDisplay'] === Tbr020Dao::FLG_ON || $row['交通費'] !== null): ?>
                            <span><?= h(number_format($row['交通費'], 0)) ?></span>
                        <?php else: ?>
                            <span></span>
                        <?php endif; ?>
                    </td>
                    <?php if ($kintaiShiftAppUseFlag === Tbr020Dao::FLG_ON): ?>
                        <td class="meisai-data-col10 colKintai-12">
                            <span><?= h(number_format($row['勤怠申請件数'], 0)) ?></span>
                        </td>
                    <?php endif; ?>
                    <td id="meisai-dakokuDifference">
                        <span><?= h($row['打刻差異']) ?></span>
                    </td>
                <?php endif; ?>
            </tr>
            <?php if ($meisaiFormData['meisaiDakokuDisplay'] === Tbr020Dao::FLG_ON): ?>
                <tr>
                    <td class="meisai-data-col7 record-cell-dakoku-time">
                        <span><?= h($row['打刻出勤時間']) ?></span>
                    </td>
                    <td class="meisai-data-col7 record-cell-dakoku-time">
                        <span><?= h($row['打刻退勤時間']) ?></span>
                    </td>
                    <td class="meisai-data-col7 colKintai-0 record-cell-dakoku-time">
                        <span><?= h($row['打刻休憩1開始時間']) ?></span>
                    </td>
                    <td class="meisai-data-col7 colKintai-0 record-cell-dakoku-time">
                        <span><?= h($row['打刻休憩1終了時間']) ?></span>
                    </td>
                    <td class="meisai-data-col7 colKintai-1 record-cell-dakoku-time">
                        <span><?= h($row['打刻休憩2開始時間']) ?></span>
                    </td>
                    <td class="meisai-data-col7 colKintai-1 record-cell-dakoku-time">
                        <span><?= h($row['打刻休憩2終了時間']) ?></span>
                    </td>
                    <td class="meisai-data-col7 colKintai-2 record-cell-dakoku-time">
                        <span><?= h($row['打刻休憩3開始時間']) ?></span>
                    </td>
                    <td class="meisai-data-col7 colKintai-2 record-cell-dakoku-time">
                        <span><?= h($row['打刻休憩3終了時間']) ?></span>
                    </td>
                </tr>
            <?php endif; ?>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php if ($meisaiFormData['searchCondition'] === Tbr020Dao::SEARCH_DATE && $ouenInData): ?>
        <table id="detailTable_ouen_in" class="detail-table">
            <thead>
            <tr>
                <td colspan="17">応援情報（入）</td>
            </tr>
            <tr>
                <td class="meisai-head-col1">従業員<br>コード</td>
                <td class="meisai-head-col2">氏名</td>
                <td class="meisai-head-col3">区<br>分</td>
                <td class="meisai-head-col6">勤務<br>区分</td>
                <td class="meisai-head-col7">出勤</td>
                <td class="meisai-head-col7">退勤</td>
                <td class="meisai-head-col11 colOuenIn-0">
                    <table class="noDisplayButton-table">
                        <thead>
                        <tr>
                            <td class="noDisplayButton-area">
                                <div id="0" class="text-button noDisplayOuenIn-button noDisplayButton">
                                    ×
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                応援元店舗
                            </td>
                        </tr>
                        </thead>
                    </table>
                </td>
                <td class="meisai-head-col7 colOuenIn-1">
                    <table class="noDisplayButton-table">
                        <thead>
                        <tr>
                            <td class="noDisplayButton-area">
                                <div id="1" class="text-button noDisplayOuenIn-button noDisplayButton">
                                    ×
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                応援<br>開始
                            </td>
                        </tr>
                        </thead>
                    </table>
                </td>
                <td class="meisai-head-col7 colOuenIn-2">
                    <table class="noDisplayButton-table">
                        <thead>
                        <tr>
                            <td class="noDisplayButton-area">
                                <div id="2" class="text-button noDisplayOuenIn-button noDisplayButton">
                                    ×
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                応援<br>終了
                            </td>
                        </tr>
                        </thead>
                    </table>
                </td>
                <td class="meisai-head-col8 colOuenIn-3">
                    <table class="noDisplayButton-table">
                        <thead>
                        <tr>
                            <td class="noDisplayButton-area">
                                <div id="3" class="text-button noDisplayOuenIn-button noDisplayButton">
                                    ×
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                応援<br>時間
                            </td>
                        </tr>
                        </thead>
                    </table>
                </td>
                <?php for ($i = 1; $i <= $tankaNumber; $i++): ?>
                    <td class="meisai-head-col8 colOuenIn-4-<?= $i ?>">
                        <table class="noDisplayButton-table">
                            <thead>
                            <tr>
                                <td class="noDisplayButton-area">
                                    <div id="4-<?= $i ?>" class="text-button noDisplayOuenIn-button noDisplayButton">
                                        ×
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <?php if (strlen($tankaNameOuenIn['単価時間帯' . $i . '名称']) > 6): ?>
                                        <span><?= h(substr($tankaNameOuenIn['単価時間帯' . $i . '名称'], 0, 6) . "\n" . substr($tankaNameOuenIn['単価時間帯' . $i . '名称'], 6)) ?></span>
                                    <?php else: ?>
                                        <span><?= h($tankaNameOuenIn['単価時間帯' . $i . '名称']) ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            </thead>
                        </table>
                    </td>
                <?php endfor; ?>
                <td class="meisai-head-col8 colOuenIn-5">
                    <table class="noDisplayButton-table">
                        <thead>
                        <tr>
                            <td class="noDisplayButton-area">
                                <div id="5" class="text-button noDisplayOuenIn-button noDisplayButton">
                                    ×
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                残業<br>時間
                            </td>
                        </tr>
                        </thead>
                    </table>
                </td>
                <td class="meisai-head-col10 colOuenIn-6">
                    <table class="noDisplayButton-table">
                        <thead>
                        <tr>
                            <td class="noDisplayButton-area">
                                <div id="6" class="text-button noDisplayOuenIn-button noDisplayButton">
                                    ×
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                応援<br>人件費
                            </td>
                        </tr>
                        </thead>
                    </table>
                </td>
                <td class="meisai-head-col10 colOuenIn-7">
                    <table class="noDisplayButton-table">
                        <thead>
                        <tr>
                            <td class="noDisplayButton-area">
                                <div id="7" class="text-button noDisplayOuenIn-button noDisplayButton">
                                    ×
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                応援<br>交通費
                            </td>
                        </tr>
                        </thead>
                    </table>
                </td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($ouenInData as $key => $row): ?>
                <tr>
                    <td class="meisai-data-col1">
                        <span><?= h($row['表示用社員CD']) ?></span>
                    </td>
                    <td class="meisai-data-col2">
                        <span><?= h($row['氏名']) ?></span>
                    </td>
                    <td class="meisai-data-col3">
                        <span><?= h($row['社員区分名']) ?></span>
                    </td>
                    <td class="meisai-data-col6">
                        <span><?= h($row['出勤区分名']) ?></span>
                    </td>
                    <td class="meisai-data-col7">
                        <span><?= h($row['出勤時間']) ?></span>
                    </td>
                    <td class="meisai-data-col7">
                        <span><?= h($row['退勤時間']) ?></span>
                    </td>
                    <td class="meisai-data-col11 colOuenIn-0">
                        <span><?= h($row['店舗CD2'] . $row['店舗名称2']) ?></span>
                    </td>
                    <td class="meisai-data-col7 colOuenIn-1">
                        <span><?= h($row['応援開始時間']) ?></span>
                    </td>
                    <td class="meisai-data-col7 colOuenIn-2">
                        <span><?= h($row['応援終了時間']) ?></span>
                    </td>
                    <td class="meisai-data-col8 colOuenIn-3">
                        <?php if ($meisaiFormData['zeroDisplay'] === Tbr020Dao::FLG_ON || $row['応援時間'] !== null): ?>
                            <?php if ($row['時間表示方法'] === Tbr020Dao::TIME_DISPLAY_10): ?>
                                <span><?= h(number_format($row['応援時間'], 2)) ?></span>
                            <?php else: ?>
                                <span><?= h(DateTimeUtility::convertHourValueToHHMM($row['応援時間'])) ?></span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span></span>
                        <?php endif; ?>
                    </td>
                    <?php for ($i = 1; $i <= $tankaNumber; $i++): ?>
                        <td class="meisai-data-col8 colOuenIn-4-<?= $i ?>">
                            <?php if ($meisaiFormData['zeroDisplay'] === Tbr020Dao::FLG_ON || $row['応援単価' . $i . '時間'] !== null): ?>
                                <?php if ($row['時間表示方法'] === Tbr020Dao::TIME_DISPLAY_10): ?>
                                    <span><?= h(number_format($row['応援単価' . $i . '時間'], 2)) ?></span>
                                <?php else: ?>
                                    <span><?= h(DateTimeUtility::convertHourValueToHHMM($row['応援単価' . $i . '時間'])) ?></span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span></span>
                            <?php endif; ?>
                        </td>
                    <?php endfor; ?>
                    <td class="meisai-data-col8 colOuenIn-5">
                        <?php if ($meisaiFormData['zeroDisplay'] === Tbr020Dao::FLG_ON || $row['応援残業時間'] !== null): ?>
                            <?php if ($row['時間表示方法'] === Tbr020Dao::TIME_DISPLAY_10): ?>
                                <span><?= h(number_format($row['応援残業時間'], 2)) ?></span>
                            <?php else: ?>
                                <span><?= h(DateTimeUtility::convertHourValueToHHMM($row['応援残業時間'])) ?></span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span></span>
                        <?php endif; ?>
                    </td>
                    <td class="meisai-data-col10 colOuenIn-6">
                        <?php if ($row['人件費表示ﾌﾗｸﾞ'] === Tbr020Dao::FLG_OFF || is_null($row['応援人件費'])): ?>
                            <span></span>
                        <?php else: ?>
                            <span><?= h(number_format($row['応援人件費'], 0)) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="meisai-data-col10 colOuenIn-7">
                        <?php if ($meisaiFormData['zeroDisplay'] === Tbr020Dao::FLG_ON || $row['応援交通費'] !== null): ?>
                            <span><?= h(number_format($row['応援交通費'], 0)) ?></span>
                        <?php else: ?>
                            <span></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    <?php if ($meisaiFormData['searchCondition'] === Tbr020Dao::SEARCH_DATE && $ouenOutData): ?>
        <table id="detailTable_ouen_out" class="detail-table">
            <thead>
            <tr>
                <td colspan="17">応援情報（出）</td>
            </tr>
            <tr>
                <td class="meisai-head-col1">従業員<br>コード</td>
                <td class="meisai-head-col2">氏名</td>
                <td class="meisai-head-col3">区<br>分</td>
                <td class="meisai-head-col6">勤務<br>区分</td>
                <td class="meisai-head-col7">出勤</td>
                <td class="meisai-head-col7">退勤</td>
                <td class="meisai-head-col11 colOuenOut-0">
                    <table class="noDisplayButton-table">
                        <thead>
                        <tr>
                            <td class="noDisplayButton-area">
                                <div id="0" class="text-button noDisplayOuenOut-button noDisplayButton">
                                    ×
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                応援先店舗
                            </td>
                        </tr>
                        </thead>
                    </table>
                </td>
                <td class="meisai-head-col7 colOuenOut-1">
                    <table class="noDisplayButton-table">
                        <thead>
                        <tr>
                            <td class="noDisplayButton-area">
                                <div id="1" class="text-button noDisplayOuenOut-button noDisplayButton">
                                    ×
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                応援<br>開始
                            </td>
                        </tr>
                        </thead>
                    </table>
                </td>
                <td class="meisai-head-col7 colOuenOut-2">
                    <table class="noDisplayButton-table">
                        <thead>
                        <tr>
                            <td class="noDisplayButton-area">
                                <div id="2" class="text-button noDisplayOuenOut-button noDisplayButton">
                                    ×
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                応援<br>終了
                            </td>
                        </tr>
                        </thead>
                    </table>
                </td>
                <td class="meisai-head-col8 colOuenOut-3">
                    <table class="noDisplayButton-table">
                        <thead>
                        <tr>
                            <td class="noDisplayButton-area">
                                <div id="3" class="text-button noDisplayOuenOut-button noDisplayButton">
                                    ×
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                応援<br>時間
                            </td>
                        </tr>
                        </thead>
                    </table>
                </td>
                <?php for ($i = 1; $i <= $tankaNumber; $i++): ?>
                    <td class="meisai-head-col8 colOuenOut-4-<?= $i ?>">
                        <table class="noDisplayButton-table">
                            <thead>
                            <tr>
                                <td class="noDisplayButton-area">
                                    <div id="4-<?= $i ?>" class="text-button noDisplayOuenOut-button noDisplayButton">
                                        ×
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <?php if (strlen($tankaNameOuenOut['単価時間帯' . $i . '名称']) > 6): ?>
                                        <span><?= h(substr($tankaNameOuenOut['単価時間帯' . $i . '名称'], 0, 6) . "\n" . substr($tankaNameOuenOut['単価時間帯' . $i . '名称'], 6)) ?></span>
                                    <?php else: ?>
                                        <span><?= h($tankaNameOuenOut['単価時間帯' . $i . '名称']) ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            </thead>
                        </table>
                    </td>
                <?php endfor; ?>
                <td class="meisai-head-col8 colOuenOut-5">
                    <table class="noDisplayButton-table">
                        <thead>
                        <tr>
                            <td class="noDisplayButton-area">
                                <div id="5" class="text-button noDisplayOuenOut-button noDisplayButton">
                                    ×
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                残業<br>時間
                            </td>
                        </tr>
                        </thead>
                    </table>
                </td>
                <td class="meisai-head-col10 colOuenOut-6">
                    <table class="noDisplayButton-table">
                        <thead>
                        <tr>
                            <td class="noDisplayButton-area">
                                <div id="6" class="text-button noDisplayOuenOut-button noDisplayButton">
                                    ×
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                応援<br>人件費
                            </td>
                        </tr>
                        </thead>
                    </table>
                </td>
                <td class="meisai-head-col10 colOuenOut-7">
                    <table class="noDisplayButton-table">
                        <thead>
                        <tr>
                            <td class="noDisplayButton-area">
                                <div id="7" class="text-button noDisplayOuenOut-button noDisplayButton">
                                    ×
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                応援<br>交通費
                            </td>
                        </tr>
                        </thead>
                    </table>
                </td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($ouenOutData as $key => $row): ?>
                <tr>
                    <td class="meisai-data-col1">
                        <span><?= h($row['表示用社員CD']) ?></span>
                    </td>
                    <td class="meisai-data-col2">
                        <span><?= h($row['氏名']) ?></span>
                    </td>
                    <td class="meisai-data-col3">
                        <span><?= h($row['社員区分名']) ?></span>
                    </td>
                    <td class="meisai-data-col6">
                        <span><?= h($row['出勤区分名']) ?></span>
                    </td>
                    <td class="meisai-data-col7">
                        <span><?= h($row['出勤時間']) ?></span>
                    </td>
                    <td class="meisai-data-col7">
                        <span><?= h($row['退勤時間']) ?></span>
                    </td>
                    <td class="meisai-data-col11 colOuenOut-0">
                        <span><?= h($row['店舗CD2'] . $row['店舗名称2']) ?></span>
                    </td>
                    <td class="meisai-data-col7 colOuenOut-1">
                        <span><?= h($row['応援開始時間']) ?></span>
                    </td>
                    <td class="meisai-data-col7 colOuenOut-2">
                        <span><?= h($row['応援終了時間']) ?></span>
                    </td>
                    <td class="meisai-data-col8 colOuenOut-3">
                        <?php if ($meisaiFormData['zeroDisplay'] === Tbr020Dao::FLG_ON || $row['応援時間'] !== null): ?>
                            <?php if ($row['時間表示方法'] === Tbr020Dao::TIME_DISPLAY_10): ?>
                                <span><?= h(number_format($row['応援時間'], 2)) ?></span>
                            <?php else: ?>
                                <span><?= h(DateTimeUtility::convertHourValueToHHMM($row['応援時間'])) ?></span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span></span>
                        <?php endif; ?>
                    </td>
                    <?php for ($i = 1; $i <= $tankaNumber; $i++): ?>
                        <td class="meisai-data-col8 colOuenOut-4-<?= $i ?>">
                            <?php if ($meisaiFormData['zeroDisplay'] === Tbr020Dao::FLG_ON || $row['応援単価' . $i . '時間'] !== null): ?>
                                <?php if ($row['時間表示方法'] === Tbr020Dao::TIME_DISPLAY_10): ?>
                                    <span><?= h(number_format($row['応援単価' . $i . '時間'], 2)) ?></span>
                                <?php else: ?>
                                    <span><?= h(DateTimeUtility::convertHourValueToHHMM($row['応援単価' . $i . '時間'])) ?></span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span></span>
                            <?php endif; ?>
                        </td>
                    <?php endfor; ?>
                    <td class="meisai-data-col8 colOuenOut-5">
                        <?php if ($meisaiFormData['zeroDisplay'] === Tbr020Dao::FLG_ON || $row['応援残業時間'] !== null): ?>
                            <?php if ($row['時間表示方法'] === Tbr020Dao::TIME_DISPLAY_10): ?>
                                <span><?= h(number_format($row['応援残業時間'], 2)) ?></span>
                            <?php else: ?>
                                <span><?= h(DateTimeUtility::convertHourValueToHHMM($row['応援残業時間'])) ?></span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span></span>
                        <?php endif; ?>
                    </td>
                    <td class="meisai-data-col10 colOuenOut-6">
                        <?php if ($row['人件費表示ﾌﾗｸﾞ'] === Tbr020Dao::FLG_OFF || is_null($row['応援人件費'])): ?>
                            <span></span>
                        <?php else: ?>
                            <span><?= h(number_format($row['応援人件費'], 0)) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="meisai-data-col10 colOuenOut-7">
                        <?php if ($meisaiFormData['zeroDisplay'] === Tbr020Dao::FLG_ON || $row['応援交通費'] !== null): ?>
                            <span><?= h(number_format($row['応援交通費'], 0)) ?></span>
                        <?php else: ?>
                            <span></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
<?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

<?= $this->AspitFood->formEnd(); ?>
<?= $this->Form->create(NULL, ['id' => 'downloadFileForm', 'type' => 'post', 'url' => $this->Url->build(['action' => 'downloadFile', '_base' => false])]); ?>
<input type="hidden" name="fileName" id="fileName">
<input type="hidden" name="isFileServer" id="isFileServer">
<?= $this->Form->end(); ?>

<?php if ($meisaiFormData['isPopup']): ?>
    <?php if ($meisaiFormData['fcmode'] === FcMode::FC_SEE): ?>
        <?php $urlAdd = '&popup=1'; ?>
    <?php else: ?>
        <?php $urlAdd = '?popup=1'; ?>
    <?php endif; ?>
<?php else: ?>
    <?php $urlAdd = ''; ?>
<?php endif; ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'pageMoveToTbf050Form', 'type' => 'post', 'url' => '/food/kintai/tbf050' . $urlAdd]); ?>
<?= $this->AspitFood->hidden('moveFrom', ['val' => 'pageMoveTBR020']); ?>
<?= $this->AspitFood->hidden('criteriaJson', ['val' => json_encode($meisaiFormData)]); ?>
<?= $this->AspitFood->hidden('hidSearchCondition', ['val' => '']); ?>
<?= $this->AspitFood->hidden('hidTargetDate', ['val' => '']); ?>
<?= $this->AspitFood->hidden('headerKigyoCode', ['val' => '']); ?>
<?= $this->AspitFood->hidden('headerTenpoPkey', ['val' => '']); ?>
<?= $this->AspitFood->hidden('headerBushoPkey', ['val' => '']); ?>
<?= $this->AspitFood->hidden('headerEmployeeCode', ['val' => '']); ?>
<?= $this->AspitFood->hidden('hidMeisaiDakokuDisplay', ['val' => '']); ?>
<?= $this->AspitFood->formEnd(); ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'pageMoveToTbf051Form', 'type' => 'post', 'url' => '/food/kintai/tbf050?fcmode=1' . $urlAdd]); ?>
<?= $this->AspitFood->hidden('moveFrom', ['val' => 'pageMoveTBR020']); ?>
<?= $this->AspitFood->hidden('criteriaJson', ['val' => json_encode($meisaiFormData)]); ?>
<?= $this->AspitFood->hidden('hidSearchCondition', ['val' => '']); ?>
<?= $this->AspitFood->hidden('hidTargetDate', ['val' => '']); ?>
<?= $this->AspitFood->hidden('headerKigyoCode', ['val' => '']); ?>
<?= $this->AspitFood->hidden('headerTenpoPkey', ['val' => '']); ?>
<?= $this->AspitFood->hidden('headerBushoPkey', ['val' => '']); ?>
<?= $this->AspitFood->hidden('headerEmployeeCode', ['val' => '']); ?>
<?= $this->AspitFood->hidden('hidMeisaiDakokuDisplay', ['val' => '']); ?>
<?= $this->AspitFood->hidden('fcmode', ['val' => '1']); ?>
<?= $this->AspitFood->formEnd(); ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'pageMoveToTbr250Form', 'type' => 'post', 'url' => '/food/kintai/tbr250']); ?>
<?= $this->AspitFood->hidden('moveFrom', ['val' => 'pageMoveTBR020']); ?>
<?= $this->AspitFood->hidden('criteriaJson', ['val' => json_encode($meisaiFormData)]); ?>
<?= $this->AspitFood->hidden('backUrl', ['val' => '/food/kintai/tbr020']); ?>
<?= $this->AspitFood->hidden('fcmode', ['val' => $fcmode]); ?>
<?= $this->AspitFood->hidden('popup', ['val' => $meisaiFormData['isPopup'] ? '1' : '0']); ?>

<?= $this->AspitFood->hidden('targetDateFrom', ['val' => '']); ?>
<?= $this->AspitFood->hidden('targetDateTo', ['val' => '']); ?>
<?= $this->AspitFood->hidden('kigyo', ['val' => '']); ?>
<?= $this->AspitFood->hidden('tenpo', ['val' => '']); ?>
<?= $this->AspitFood->hidden('employeeKubun', ['val' => '']); ?>
<?= $this->AspitFood->hidden('displayEmployeeCode', ['val' => '']); ?>
<?= $this->AspitFood->formEnd(); ?>

<input type="hidden" id="resultCode" value="<?= h($resultCode) ?>"/>
