<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $meisaiFormData
 * @var array         $keihiMeisai
 * @var array         $headerKeihiResult
 * @var array         $uriageResults
 * @var array         $uriageBudget
 * @var string        $beforeNengetsuLabel
 * @var string        $sumKamokuCode
 * @var string        $sumKamokuName
 * @var string        $notShoninTenpoExistFlag
 * @var string        $svrTenpoFlag
 * @var string        $deleteKamokuKeihiBudget
 * @version Rev 19.1.10  No.18_057  Be BLOOM様開発案件 新規作成 by 松尾み
 * @version Rev 19.1.10  No.18_057  Be BLOOM様開発案件 レイアウト改修 by 吉村
 * @version Rev 19.1.10  No.18_057  Be BLOOM様開発案件 複写、レイヤ周りの処理実装 by 川村
 * @version Rev 20.1.6   No.19_016  BeBloom カンファレ２次 by 松尾
 */
?>


<?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
<div id="detailArea_loadMeisai">
    <div id="detailFixedArea">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="col-sum">合計</td>
                <td class="col-before-month-results">
                    <div class="flexbox-center">
                        <label><?= h($beforeNengetsuLabel) ?></label>
                        <div><?= $this->AspitFood->calendarIcon('nengetsu', true, true, '年月度指定レイヤを表示します') ?></div>
                    </div>
                </td>
                <td class="col-ratio">比率(%)</td>
                <td class="col-last-year-results">前年度実績</td>
                <td class="col-ratio">比率(%)</td>
                <td class="col-this-month-input">当月入力</td>
                <td class="col-ratio">比率(%)</td>
            </tr>
            </thead>
            <tbody>
            <tr id="lineUriage">
                <td class="sum">
                    <label>売上(税抜)</label>
                </td>
                <td class="before-month-results">
                    <label id="beforeResults_header"><?= h(number_format($uriageResults['過去売上実績'])) ?></label>
                    <?= $this->AspitFood->hidden('hiddenUriageResults', ['val' => $uriageResults['過去売上実績'] ? $uriageResults['過去売上実績'] : 0]); ?>
                </td>
                <td class="ratio">
                </td>
                <td class="last-year-results">
                    <label><?= h(number_format($uriageResults['前年売上実績'])) ?></label>
                    <?= $this->AspitFood->hidden('hiddenLastYearUriageResults', ['val' => $uriageResults['前年売上実績'] ? $uriageResults['前年売上実績'] : 0]); ?>
                </td>
                <td class="ratio">
                </td>
                <td class="this-month-input">
                    <div class="inputBudget">
                        <?= $this->AspitFood->text('uriageBudget', 12, ['class' => 'numeric-12 text-box', 'val' => h(number_format($uriageBudget['売上予算金額'])) === "0" ? "" : h(number_format($uriageBudget['売上予算金額']))]); ?>
                        <?= $this->AspitFood->hidden('hiddenUriageBudget', ['val' => $uriageBudget['売上予算金額']]); ?>
                    </div>
                </td>
                <td class="ratio">
                </td>
            </tr>
            <tr id="lineUriageCustomer">
                <td class="sum">
                    <label>客数</label>
                </td>
                <td class="before-month-results">
                    <label id="beforeCustomer_header"><?= h(number_format($uriageResults['過去売上客数'])) ?></label>
                </td>
                <td class="ratio">
                </td>
                <td class="last-year-results">
                    <label><?= h(number_format($uriageResults['前年売上客数'])) ?></label>
                </td>
                <td class="ratio">
                </td>
                <td class="this-month-input">
                    <div class="inputBudget">
                        <?= $this->AspitFood->text('uriageCustomer', 12, ['class' => 'numeric-12 text-box', 'val' => h(number_format($uriageBudget['客数'])) === "0" ? "" : h(number_format($uriageBudget['客数']))]); ?>
                        <?= $this->AspitFood->hidden('hiddenUriageCustomer', ['val' => $uriageBudget['客数']]); ?>
                    </div>
                </td>
                <td class="ratio">
                </td>
            </tr>
            <tr id="lineCost">
                <td class="sum">
                    <label>支出費</label>
                </td>
                <td class="before-month-results">
                    <label id="idSumBeforeResultLabel"><?= h(number_format($headerKeihiResult['過去経費実績金額'])) ?></label>
                    <?= $this->AspitFood->hidden('hiddenSumAllBeforeMonthKeihiResult', ['val' => $headerKeihiResult['過去経費実績金額']]); ?>
                </td>
                <td id="sumAllBeforeMonthKeihiResultRatio" class="ratio">
                    <label></label>
                </td>
                <td class="last-year-results">
                    <label><?= h(number_format($headerKeihiResult['前年経費実績金額'])) ?></label>
                    <?= $this->AspitFood->hidden('hiddenSumAllLastYearKeihiResult', ['val' => $headerKeihiResult['前年経費実績金額']]); ?>
                </td>
                <td id="sumAllLastYearKeihiResultRatio" class="ratio">
                    <label></label>
                </td>
                <td class="this-month-input" id="sumAllKeihiBudget">
                    <label><?= h(number_format(0)) ?></label>
                    <?= $this->AspitFood->hidden('hiddenSumAllKeihiBudget', ['val' => 0]); ?>
                </td>
                <td id="thisMonthSumRatio" class="ratio">
                    <label></label>
                </td>
            </tr>
            <tr id="lineProfit">
                <td class="sum">
                    <label>経常利益</label>
                </td>
                <td class="before-month-results">
                    <label></label>
                </td>
                <td id="beforeMonthProfitRatio" class="ratio">
                    <label></label>
                </td>
                <td class="last-year-results">
                    <label></label>
                </td>
                <td id="lastYearProfitRatio" class="ratio">
                    <label></label>
                </td>
                <td class="this-month-input">
                    <label></label>
                    <?= $this->AspitFood->hidden('hiddenProfit'); ?>
                </td>
                <td id="BudgetProfitRatio" class="ratio">
                    <label></label>
                </td>
            </tr>
            </tbody>
        </table>
    </div>
    <div id="detailHiddenHeaderArea">
        <table class="detail-table">
            <thead>
            <tr>
                <td class="col-kamoku-name">科目名</td>
                <td class="col-before-month-results">
                    <label><?= h($beforeNengetsuLabel) ?></label>
                </td>
                <td class="col-ratio">比率(%)</td>
                <td class="col-last-year-results">前年度実績</td>
                <td class="col-ratio">比率(%)</td>
                <td class="col-this-month-input">当月入力</td>
                <td class="col-ratio">比率(%)</td>
            </tr>
            </thead>
        </table>
    </div>
    <div id="detailScrollArea">
        <table id="detailTable_loadMeisai_scroll" class="detail-table">
            <thead>
            <tr>
                <td class="col-kamoku-name" colspan="2">科目名</td>
                <td class="col-before-month-results">
                    <label><?= h($beforeNengetsuLabel) ?></label>
                </td>
                <td class="col-ratio">比率(%)</td>
                <td class="col-last-year-results">前年度実績</td>
                <td class="col-ratio">比率(%)</td>
                <td class="col-this-month-input">当月入力</td>
                <td class="col-ratio">比率(%)</td>
            </tr>
            </thead>
            <tbody>
            <?php $sumKamokuCode = '' ?>
            <?php foreach ($keihiMeisai as $key => $row): ?>
                <?php if ($key !== 0 && (!$row['集計科目CD'] || $sumKamokuCode !== $row['集計科目CD'])): ?>
                    <tr>
                        <td class="kamoku-bunrui">
                            <label></label>
                        </td>
                        <td class="cell-sum kamoku-sum">
                            <label><?= h($sumKamokuName) ?>科目計</label>
                        </td>
                        <td class="cell-sum before-month-results" id="sumKamokuBeforeMonthKeihiResults<?= h($key) ?>">
                            <label id="sumKamokuBeforeMonthKeihiResultsLabel<?= h($key) ?>"></label>
                        </td>
                        <td class="cell-sum ratio" id="sumKamokuBeforeMonthKeihiResultsRatio<?= h($key) ?>">
                            <label></label>
                        </td>
                        <td class="cell-sum last-year-results" id="sumKamokuLastYearKeihiResults<?= h($key) ?>">
                            <label id="sumKamokuLastYearKeihiResultsLabel<?= h($key) ?>"></label>
                        </td>
                        <td class="cell-sum ratio" id="sumKamokuLastYearKeihiResultsRatio<?= h($key) ?>">
                            <label></label>
                        </td>
                        <td class="cell-sum this-month-input" id="sumKamokuKeihiBudget<?= h($key) ?>">
                            <label id="sumKamokuKeihiBudgetLabel<?= h($key) ?>"></label>
                        </td>
                        <td class="cell-sum ratio" id="sumKamokuKeihiBudgetRatio<?= h($key) ?>">
                            <label></label>
                        </td>
                    </tr>
                <?php endif; ?>
                <tr>
                    <td class="kamoku-bunrui">
                        <?php if (!$row['集計科目CD']): ?>
                            <label><?= h($row['科目名称']) ?></label>
                            <?php $sumKamokuName = $row['科目名称'] ?>
                        <?php elseif ($sumKamokuCode != $row['集計科目CD']): ?>
                            <label><?= h($row['集計科目名称']) ?></label>
                            <?php $sumKamokuName = $row['集計科目名称'] ?>
                            <?php $sumKamokuCode = $row['集計科目CD'] ?>
                        <?php endif; ?>
                    </td>
                    <td class="kamoku">
                        <label><?= h($row['科目名称']) ?></label>
                        <?= $this->AspitFood->hidden('kamokuCode' . $key, ['val' => $row['科目CD']]); ?>
                    </td>
                    <td class="before-month-results" id="beforeMonthKeihiResults<?= h($key) ?>">
                        <label><?= h(number_format($row['過去経費実績金額'])) ?></label>
                        <?= $this->AspitFood->hidden('hiddenBeforeMonthKeihiResults' . $key, ['val' => $row['過去経費実績金額']]); ?>
                    </td>
                    <td class="ratio before-month-ratio" id="beforeMonthKeihiResultsRatio<?= h($key) ?>">
                        <label></label>
                    </td>
                    <td class="last-year-results" id="lastYearKeihiResults<?= h($key) ?>">
                        <label><?= h(number_format($row['前年経費実績金額'])) ?></label>
                        <?= $this->AspitFood->hidden('hiddenLastYearKeihiResults' . $key, ['val' => $row['前年経費実績金額']]); ?>
                    </td>
                    <td class="ratio last-year-ratio" id="lastYearKeihiResultsRatio<?= h($key) ?>">
                        <label></label>
                    </td>
                    <td class="this-month-input" id="KeihiBudget<?= h($key) ?>">
                        <div class="inputBudget">
                            <?php if ($row['入力履歴区分'] === '0' || $row['入力履歴区分'] === '2'): ?>
                                <?= $this->AspitFood->text('inputKeihiBudget' . $key, 12, ['class' => 'numeric-12 text-box', 'val' => h(number_format($row['当月入力'])) === '0' ? "" : h(number_format($row['当月入力']))]); ?>
                            <?php else: ?>
                                <label id="inputKeihiBudget<?= h($key) ?>"><?= h(number_format($row['当月入力'])) ?></label>
                            <?php endif; ?>
                            <?= $this->AspitFood->hidden('hiddenKeihiBudget' . $key, ['val' => $row['当月入力']]); ?>
                        </div>
                    </td>
                    <td class="ratio">
                        <div class="inputRatio">
                            <?php if ($row['入力履歴区分'] === '1' || $row['入力履歴区分'] === '2'): ?>
                                <?= $this->AspitFood->text('thisMonthKeihiBudgetRatio' . $key, 6, ['class' => 'numeric-6 text-box', 'val' => h(number_format($row['当月比率'], 2)) === '0.00' ? "" : h(number_format($row['当月比率'], 2))]); ?>
                            <?php else: ?>
                                <label id="thisMonthKeihiBudgetRatio<?= h($key) ?>"><?= number_format($row['当月比率'], 2) ?></label>
                            <?php endif; ?>
                            <?= $this->AspitFood->hidden('hiddenThisMonthKeihiBudgetRatio' . $key, ['val' => number_format($row['当月比率'], 2)]); ?>
                        </div>
                    </td>
                    <?= $this->AspitFood->hidden('hiddenInputKubun' . $key, ['val' => $row['入力履歴区分']]); ?>
                    <?php if ($meisaiFormData['selectTenpoCode'] !== '0'): ?>
                        <?= $this->AspitFood->hidden('hiddenBudgetKubun' . $key, ['val' => $row['予算区分']]); ?>
                        <?= $this->AspitFood->hidden('hiddenKeihiKubun' . $key, ['val' => $row['経費区分']]); ?>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            <?php $key += 1 ?>
            <tr>
                <td class="kamoku-bunrui">
                    <label></label>
                </td>
                <td class="cell-sum kamoku-sum">
                    <label><?= h($sumKamokuName) ?>科目計</label>
                </td>
                <td class="cell-sum before-month-results" id="sumKamokuBeforeMonthKeihiResults<?= h($key) ?>">
                    <label id="sumKamokuBeforeMonthKeihiResultsLabel<?= h($key) ?>"></label>
                </td>
                <td class="cell-sum ratio" id="sumKamokuBeforeMonthKeihiResultsRatio<?= h($key) ?>">
                    <label></label>
                </td>
                <td class="cell-sum last-year-results" id="sumKamokuLastYearKeihiResults<?= h($key) ?>">
                    <label id="sumKamokuLastYearKeihiResultsLabel<?= h($key) ?>"></label>
                </td>
                <td class="cell-sum ratio" id="sumKamokuLastYearKeihiResultsRatio<?= h($key) ?>">
                    <label></label>
                </td>
                <td class="cell-sum this-month-input" id="sumKamokuKeihiBudget<?= h($key) ?>">
                    <label id="sumKamokuKeihiBudgetLabel<?= h($key) ?>"></label>
                </td>
                <td class="cell-sum ratio" id="sumKamokuKeihiBudgetRatio<?= h($key) ?>">
                    <label></label>
                </td>
            </tr>
            </tbody>
        </table>
    </div>
</div>
<div id="messageLabel" class="display-none"><label>科目がマスタから削除されたなどにより、支出費と経費明細の合計に差異が発生しています。</label></div>

<?= $this->AspitFood->hidden('nengetsu', ['val' => $meisaiFormData['nengetsu']]); ?>
<?= $this->AspitFood->hidden('kigyoCode', ['val' => $meisaiFormData['kigyoCode']]); ?>
<?= $this->AspitFood->hidden('chikuCode', ['val' => $meisaiFormData['chikuCode']]); ?>
<?= $this->AspitFood->hidden('notShoninTenpoExistFlag', ['val' => $notShoninTenpoExistFlag]); ?>
<?= $this->AspitFood->hidden('detailCount', ['val' => count($keihiMeisai)]); ?>
<?= $this->AspitFood->hidden('selectTenpoCode', ['val' => $meisaiFormData['selectTenpoCode']]); ?>
<?= $this->AspitFood->hidden('svrTenpoFlag', ['val' => $svrTenpoFlag]); ?>
<?= $this->AspitFood->hidden('deleteKamokuKeihiBudget', ['val' => $deleteKamokuKeihiBudget]); ?>
<?php if ($meisaiFormData['selectTenpoCode'] !== '0'): ?>
    <?= $this->AspitFood->hidden('usedSimulator', ['val' => $keihiMeisai[0]['シミュレータ使用実績']]); ?>
<?php else: ?>
    <?= $this->AspitFood->hidden('usedSimulator', ['val' => '0']); ?>
<?php endif; ?>
<?= $this->AspitFood->formEnd(); ?>

<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

