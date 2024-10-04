<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var PagingItem    $pagingData
 * @var int           $resultCode
 * @var mixed[]       $meisaiFormData
 * @var array         $shiftDisplaySetting
 * @var array         $shiftDisplayClassList
 * @var string        $outputReportKubun
 * @var array         $shiftList
 * @var string        $errorMessage
 * @var string        $fcmode
 * @version  Rev 18.11.21 No.17_088 勤怠大改修PJ_2次 新規作成 by 益田
 * @version  Rev 20.1.20  No.73 iOS12,iOS13,iPadOS,Android9対応のための改修（s-1031） by 川村
 * @version  Rev 24.10.4 V2A9-450 【保守対応】勤務中従業員照会にて同じ従業員が2行表示される原因が知りたい(help-12402) by 高柳
 */
?>

<?php if ($pagingData->total > 0): ?>
    <div id="workingListContainer">
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>

        <?php /*ボタンエリア（ﾀｲﾑﾚｺｰﾀﾞｰ起動時のみ）*/ ?>
        <?php if ($meisaiFormData["searchFromTimeRecorder"] === "1"): ?>
            <?php
            if ($meisaiFormData["onLoadViewShift"] === '0') {
                $strTitle = 'シフト表';
            } else {
                $strTitle = '勤務一覧';
            }
            if ($meisaiFormData["onLoadViewShift"] === '0' || $shiftDisplaySetting["canChangeTimeAfter"] === false) {
                $isDisplay_changeTimeAfterButton = false;
            } else {
                $isDisplay_changeTimeAfterButton = true;
            }
            if ($meisaiFormData["onLoadViewShift"] === '0' || $shiftDisplaySetting["canChangeTimeBefore"] === false) {
                $isDisplay_changeTimeBeforeButton = false;
            } else {
                $isDisplay_changeTimeBeforeButton = true;
            }
            ?>
            <div id="buttonAreaContainer">
                <div class="text-button" id="displaySwitchButton">
                    <p id="displaySwitchButtonLabel" class="arrow triangle-in-ring">
                        <?= h($strTitle); ?>
                    </p>
                </div>
                <div class="text-button <?= ($isDisplay_changeTimeAfterButton ? '' : 'display-none') ?>"
                     id="addOneButton">
                    <p id="addOneButtonLabel" class="arrow triangle-in-ring">1時間進む</p>
                </div>
                <div class="text-button <?= ($isDisplay_changeTimeBeforeButton ? '' : 'display-none') ?>"
                     id="minusOneButton">
                    <p id="minusOneButtonLabel" class="arrow triangle-in-ring">1時間戻る</p>
                </div>
            </div>
            <div class="clear-both"></div>
        <?php endif; ?>

        <div class="information-message">
            ※（）カッコ内の数字は実際の打刻時刻です
            <div class="information-time">
                <?= h(date_create($meisaiFormData["createDateTime"])->format("H:i")); ?>現在
            </div>
            <div class="clear-both"></div>
        </div>

        <?php /*ページャーエリア（ﾒﾆｭｰ起動時のみ）*/ ?>
        <?php if ($meisaiFormData["searchFromTimeRecorder"] !== "1"): ?>
            <div id="paginationArea" class="flexbox-space-between">
                <?= $this->AspitPaginator->create($pagingData, 'meisai_', ''); ?>
            </div>
        <?php endif; ?>

        <div class="working-list-contents <?= ($meisaiFormData["onLoadViewShift"] !== '1' ? '' : 'display-none') ?>"
             id="workingListTable">

            <table id="detailTable" class="detail-table">
                <thead>
                <tr>
                    <td class="row-code-label">コード</td>
                    <td class="row-employee-label">氏名</td>
                    <td class="row-kubun-label">区分</td>
                    <td class="row-status-label">状況</td>
                    <td class="row-tenpo-label">店舗</td>
                    <?php if ($meisaiFormData["bushoDisplayKubun"] === '1') { ?>
                        <td class="row-busho-label">部署</td>
                    <?php } ?>
                    <td class="row-in-time-label">出勤</td>
                    <td class="row-out-time-label">退勤</td>
                    <?php if ($outputReportKubun === '2') { ?>
                        <td class="row-pdf-label">勤怠一覧</td>
                    <?php } ?>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($pagingData->data as $row): ?>
                    <?php // 一覧表出力用の店舗CD設定 ?>
                    <?php
                    $kigyoTenpoCode = str_pad($row['所属企業CD'], 8, "0", STR_PAD_LEFT) . $row['所属店舗CD'];
                    $trClass = '';
                    if ($row["エラー"] === '1') {
                        $trClass = 'working-list-error-row';
                    } elseif ($row["表示順"] === '3' || $row["表示順"] === '4') {
                        $trClass = 'working-list-out-row';
                    }
                    ?>
                    <tr class=" <?= h($trClass); ?>">
                        <td><?= h($row["表示用社員CD"]) ?></td>
                        <td>
                            <?= h($row["氏名"]) ?>
                            <?php if ($row["応援区分"] === '1') { ?>
                                (<span class="ouen-text">応援</span>)
                            <?php } ?>
                        </td>
                        <td><?= h($row["社員区分"]) ?></td>
                        <td><?= h($row["ステータス"]) ?></td>
                        <td class="table-cell-left"><?= h($row["店舗名称"]) ?></td>
                        <?php if ($meisaiFormData["bushoDisplayKubun"] === '1') { ?>
                            <td><?= h($row["部署名称"]) ?></td>
                        <?php } ?>
                        <td>
                            <?php // TODO 申請時刻 ?>
                            <?= h($row["入店時間"]) ?>
                            <br>
                            <?php if ($row["打刻入店時間"] !== '') { ?>
                                (<?= h($row["打刻入店時間"]) ?>)
                            <?php } ?>
                        </td>
                        <td>
                            <?php // TODO 申請時刻 ?>
                            <?= h($row["退店時間"]) ?>
                            <br>
                            <?php if ($row["打刻退店時間"] !== '') { ?>
                                (<?= h($row["打刻退店時間"]) ?>)
                            <?php } ?>
                        </td>
                        <?php if ($outputReportKubun === '2') { ?>
                            <td>
                                <div class="working-list-button request-action-button text-button"
                                     data-employee="<?= h($row['表示用社員CD']) ?>"
                                     data-kigyo="<?= h($row['所属企業CD']) ?>" data-tenpo="<?= h($row['所属店舗CD']) ?>"
                                     data-month="<?= h($row['前月度']) ?>">先月
                                </div>
                                <div class="working-list-button request-action-button text-button"
                                     data-employee="<?= h($row['表示用社員CD']) ?>"
                                     data-kigyo="<?= h($row['所属企業CD']) ?>" data-tenpo="<?= h($row['所属店舗CD']) ?>"
                                     data-month="<?= h($row['今月度']) ?>">今月
                                </div>
                            </td>
                        <?php } ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($meisaiFormData["searchFromTimeRecorder"] === "1"): ?>
            <div class="working-list-contents <?= ($meisaiFormData["onLoadViewShift"] === '0' ? 'display-none' : '') ?>"
                 id="workingListGraph">
                <table id="" class="detail-table">
                    <thead>
                    <tr>
                        <td class="row-code-label">コード</td>
                        <td class="row-employee-label">氏名</td>
                        <td class="row-kubun-label">区分</td>
                        <td class="row-status-label">状況</td>
                        <?php if ($meisaiFormData["bushoDisplayKubun"] === '1') { ?>
                            <td class="row-busho-label">部署</td>
                        <?php } ?>
                        <?php foreach ($shiftDisplaySetting["timeLine"] as $key => $time) { ?>
                            <td colspan="4" class="table-grid" id="graphTimeHead_<?= h($key) ?>">
                                <?= h(str_pad((string)$time, 2, "0", STR_PAD_LEFT)) ?>
                            </td>
                        <?php } ?>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($pagingData->data as $key => $row): ?>
                        <?php
                        $trClass = '';
                        if ($row["エラー"] === '1') {
                            $trClass = 'working-list-error-row';
                        } elseif ($row["表示順"] === '3' || $row["表示順"] === '4') {
                            $trClass = 'working-list-out-row';
                        }
                        ?>
                        <tr class="<?= h($trClass); ?>">
                            <td rowspan="2"><?= h($row["表示用社員CD"]) ?></td>
                            <td rowspan="2">
                                <?= h($row["氏名"]) ?>
                                <?php if ($row["応援区分"] === '1') { ?>
                                    (<span class="ouen-text">応援</span>)
                                <?php } ?>
                            </td>
                            <td rowspan="2"><?= h($row["社員区分"]) ?></td>
                            <td rowspan="2"><?= h($row["ステータス"]) ?></td>
                            <?php if ($meisaiFormData["bushoDisplayKubun"] === '1') { ?>
                                <td rowspan="2"><?= h($row["部署名称"]) ?></td>
                            <?php } ?>

                            <?php foreach ($shiftDisplaySetting["timeLine"] as $timeLineKey => $time) { ?>
                                <?php $shiftDisplayClassData = $shiftDisplayClassList[$key][$timeLineKey]; ?>
                                <td
                                        class="time-graph <?= h($shiftDisplayClassData["1"]["planClassName"]) ?>"
                                        id="<?= h($shiftDisplayClassData["1"]["planIdName"]) ?>"
                                >
                                </td>
                                <td
                                        class="time-graph <?= h($shiftDisplayClassData["2"]["planClassName"]) ?>"
                                        id="<?= h($shiftDisplayClassData["2"]["planIdName"]) ?>"
                                >
                                </td>
                                <td
                                        class="time-graph <?= h($shiftDisplayClassData["3"]["planClassName"]) ?>"
                                        id="<?= h($shiftDisplayClassData["3"]["planIdName"]) ?>"
                                >
                                </td>
                                <td
                                        class="time-graph <?= h($shiftDisplayClassData["4"]["planClassName"]) ?>"
                                        id="<?= h($shiftDisplayClassData["4"]["planIdName"]) ?>"
                                >
                                </td>
                            <?php } ?>
                        </tr>
                        <tr class="<?= ($row["エラー"] === '1' ? 'working-list-error-row' : '') ?>">
                            <?php foreach ($shiftDisplaySetting["timeLine"] as $timeLineKey => $time) { ?>
                                <?php $shiftDisplayClassData = $shiftDisplayClassList[$key][$timeLineKey]; ?>
                                <td
                                        class="time-graph <?= h($shiftDisplayClassData["1"]["realClassName"]) ?>"
                                        id="<?= h($shiftDisplayClassData["1"]["realIdName"]) ?>"
                                >
                                </td>
                                <td
                                        class="time-graph <?= h($shiftDisplayClassData["2"]["realClassName"]) ?>"
                                        id="<?= h($shiftDisplayClassData["2"]["realIdName"]) ?>"
                                >
                                </td>
                                <td
                                        class="time-graph <?= h($shiftDisplayClassData["3"]["realClassName"]) ?>"
                                        id="<?= h($shiftDisplayClassData["3"]["realIdName"]) ?>"
                                >
                                </td>
                                <td
                                        class="time-graph <?= h($shiftDisplayClassData["4"]["realClassName"]) ?>"
                                        id="<?= h($shiftDisplayClassData["4"]["realIdName"]) ?>"
                                >
                                </td>
                            <?php } ?>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <p>表示内容</p>
                <p> 上段：シフト設定時間 下段：実績時間</p>
            </div>
        <?php endif; ?>

        <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
        <input type="hidden" name="isCreatedWork" value="1"/>
        <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>
        <input type="hidden" name="createDateTime" value="<?= h($meisaiFormData['createDateTime']) ?>"/>

        <?php /*進む押下カウント*/ ?>
        <input type="hidden" id="nextCount" name="nextCount" value="<?= h($meisaiFormData['nextCount']) ?>">
        <?php /*戻る押下カウント*/ ?>
        <input type="hidden" id="prevCount" name="prevCount" value="<?= h($meisaiFormData['prevCount']) ?>">

        <input type="hidden" id="addHour" name="addHour" value="<?= h($meisaiFormData['addHour']) ?>">
        <input type="hidden" id="graphFirstHour" name="graphFirstHour"
               value="<?= h($meisaiFormData['graphFirstHour']) ?>">

        <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
        <?= $this->AspitFood->formEnd(); ?>


        <?php /*ページャーエリア（ﾒﾆｭｰ起動時のみ）*/ ?>
        <?php if ($meisaiFormData["searchFromTimeRecorder"] !== "1"): ?>
            <div id="underPaginationArea" class="flexbox-space-between">
                <?= $this->AspitPaginator->create($pagingData, 'meisaiUnder_', ''); ?>
            </div>
        <?php endif; ?>

        <p>背景色</p>
        <p><span class="error-text">赤</span>：エラー <span class="other-text">グレー</span>：退勤済み</p>
    </div>


    <?php /*帳票出力用のフォーム*/ ?>
    <?= $this->Form->create(NULL, ['id' => 'formWorkReport', 'type' => 'post', 'url' => $this->Url->build(['action' => '', '_base' => false])]); ?>
    <input type="hidden" name="executeKubun" value="5">
    <input type="hidden" name="searchCondition" value="1">
    <input type="hidden" name="todayMonthDateFrom" value="<?= h($meisaiFormData['todayMonthStartDate']) ?>">
    <input type="hidden" name="todayMonthDateTo" value="<?= h($meisaiFormData['todayMonthEndDate']) ?>">
    <input type="hidden" name="beforeMonthDateFrom" value="<?= h($meisaiFormData['beforeMonthStartDate']) ?>">
    <input type="hidden" name="beforeMonthDateTo" value="<?= h($meisaiFormData['beforeMonthEndDate']) ?>">
    <input type="hidden" name="targetDateFrom" value="">
    <input type="hidden" name="targetDateFrom_Y" value="">
    <input type="hidden" name="targetDateFrom_M" value="">
    <input type="hidden" name="targetDateFrom_D" value="">
    <input type="hidden" name="targetDateTo" value="">
    <input type="hidden" name="targetDateTo_Y" value="">
    <input type="hidden" name="targetDateTo_M" value="">
    <input type="hidden" name="targetDateTo_D" value="">
    <input type="hidden" name="targetYm_Y" value="">
    <input type="hidden" name="targetYm_M" value="">
    <input type="hidden" name="targetYm" value="">
    <input type="hidden" name="employeeKubun" value="2">
    <input type="hidden" name="displayAffiliation" value="1">
    <input type="hidden" name="dakokuDifferenceDisplay" value="0">
    <input type="hidden" name="meisaiDakokuDisplay" value="0">
    <input type="hidden" name="dakokuDateDisplay" value="0">
    <input type="hidden" name="zeroDisplay" value="1">
    <input type="hidden" name="kanriKubunCondition" value="0">
    <input type="hidden" name="kanriKubun1" value="0">
    <input type="hidden" name="kanriKubun2" value="0">
    <input type="hidden" name="kanriKubun3" value="0">
    <input type="hidden" name="fcmode" value="<?= h($fcmode) ?>">
    <input type="hidden" name="tenpoPkey[]" id="hidSendTenpoCode" value="0">
    <input type="hidden" name="bushoPkey[]" value="0">
    <input type="hidden" name="kanriKubun[]" value="0">
    <input type="hidden" name="programId" value="tbr020">
    <input type="hidden" name="hidSelectedKigyoName" value="全ての企業">
    <input type="hidden" name="hidSelectedTenpoName" value="全ての店舗">
    <input type="hidden" name="hidSelectedBushoName" value="全ての部署">
    <input type="hidden" name="hidSelectedKanriKubunName" value="全ての管理区分">
    <input type="hidden" name="kigyoCode" id="hidSendKigyoCode" value="0">
    <input type="hidden" name="employeeCode" id="hidSendEmployeeCode" value="">
    <input type="hidden" id="hidMonth" name="hidMonth" value="0">
    <input type="hidden" name="restrictedLogonRequest" value="1">
    <?= $this->Form->end(); ?>
<?php else: ?>
    <div id="messageContainer">
        <div class="flexbox-center">
            <span id="messageText" class="notice-message"><?= lfToBr(h($errorMessage)) ?></span>
        </div>
    </div>
<?php endif; ?>
<input type="hidden" id="resultCode" value="<?= h($resultCode) ?>"/>
