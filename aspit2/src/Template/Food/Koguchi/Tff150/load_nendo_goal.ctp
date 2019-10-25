<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $headerData
 * @var array         $meisaiFormData
 * @var array         $resultMeisaiList
 * @version Rev 19.1.30  No.18_057  Be BLOOM様開発案件 新規作成 by 川村
 */

?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
<div id="headerArea_loadNendoGoal">
    <table id="headerTopTable_loadNendoGoal" class="detail-table">
        <tr>
            <td class="table-cell-center">年度</td>
            <td>
                <div id="commandLastYear"
                     class="text-button command-year-button"><?= h((int)$meisaiFormData['thisYear'] - 1 . '年度'); ?>
                </div>
                <?= $this->AspitFood->hidden('lastYear', ['val' => (int)$meisaiFormData['thisYear'] - 1]); ?>
            </td>
            <td>
                <div id="commandThisYear"
                     class="text-button command-year-button"><?= h($meisaiFormData['thisYear'] . '年度'); ?>
                </div>
                <?= $this->AspitFood->hidden('thisYear', ['val' => $meisaiFormData['thisYear']]); ?>
            </td>
            <td>
                <div id="commandNextYear"
                     class="text-button command-year-button"><?= h((int)$meisaiFormData['thisYear'] + 1 . '年度'); ?>
                </div>
                <?= $this->AspitFood->hidden('nextYear', ['val' => (int)$meisaiFormData['thisYear'] + 1]); ?>
            </td>
            <?= $this->AspitFood->hidden('buttonId', ['val' => $meisaiFormData['buttonId']]); ?>
            <?= $this->AspitFood->hidden('selectNendo', ['val' => $meisaiFormData['selectNendo']]); ?>
        </tr>
    </table>
    <table id="headerUnderTable_loadNendoGoal" class="detail-table">
        <tr>
            <td class="table-cell-center">前年度利益実績</td>
            <td class="table-cell-right"><?= h($resultMeisaiList['profitLastY_header']); ?></td>
            <td class="table-cell-center">年度目標額</td>
            <td class="table-cell-right">
                <label id="sumProfitGoal"><?= h($resultMeisaiList['profitGoal_header']); ?></label>
            </td>
        </tr>
    </table>
</div>
<div id="detailArea_loadNendoGoal">
    <table id="detailTable_loadNendoGoal" class="detail-table">
        <thead>
        <tr>
            <td class="td-kubun-code">地区コード</td>
            <td class="td-chiku-name">地区名</td>
            <td>前年度売上実績</td>
            <td>前年度経費実績</td>
            <td>前年度利益実績</td>
            <td class="td-profit-goal">年度利益目標</td>
        </tr>
        </thead>
        <tbody>
        <?php $meisaiData = $resultMeisaiList['meisaiData']; ?>
        <?php foreach ($meisaiData as $key => $row): ?>
            <tr>
                <td class="table-cell-right">
                    <?= h($row['chikuCd']); ?>
                    <?= $this->AspitFood->hidden('kigyoCd_' . $key, ['val' => h($row['kigyoCd'])]); ?>
                    <?= $this->AspitFood->hidden('chikuCd_' . $key, ['val' => h($row['chikuCd'])]); ?>
                </td>
                <td class="table-cell-left"><?= h($row['chikuNm']); ?></td>
                <td class="table-cell-right"><?= h($row['uriage_lastY']); ?></td>
                <td class="table-cell-right"><?= h($row['keihi_lastY']); ?></td>
                <td class="table-cell-right"><?= h($row['profit_lastY']); ?></td>
                <td class="table-cell-right">
                    <?= $this->AspitFood->text('profitGoal_' . $key, 12, ['val' => $row['profitGoal'], 'class' => 'text-nendo-goal numeric-12']); ?>
                    <?= $this->AspitFood->hidden('hidProfitGoal_' . $key, ['val' => $row['hidProfitGoal']]); ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
<?= $this->AspitFood->hidden('fcMode', ['val' => h($meisaiFormData['fcMode'])]); ?>
<?= $this->AspitFood->hidden('baseDate', ['val' => h($meisaiFormData['baseDate'])]); ?>
<?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>
<?= $this->AspitFood->hidden('detailCount', ['val' => h(count($meisaiData))]); ?>
<input type="hidden" name="createDateTime" value="<?= h($meisaiFormData['createDateTime']); ?>"/>
<?= $this->AspitFood->formEnd(); ?>
<input type="hidden" id="resultCode_loadNendoGoal" value="<?= h($resultCode); ?>"/>