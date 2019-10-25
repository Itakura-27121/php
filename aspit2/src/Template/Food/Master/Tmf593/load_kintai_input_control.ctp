<?php
//インポート
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var PagingItem    $pagingData
 * @var array         $pagingAddData
 * @var array         $requestData
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'kintaiInput_meisaiForm', 'type' => 'post']); ?>

    <div id="loadKintaiInputControl_tenpoSearch"
         class="clear-layer-criteria-button text-button width-30px">
        店舗絞込
    </div>
    <br>

    <div id="paginationArea_loadKintaiInputControl" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'kintaiInput_meisai_'); ?>
    </div>
    <div id="detailArea_loadKintaiInputControl">
        <table id="detailTable_loadKintaiInputControl" class="detail-table">
            <thead>
            <tr>
                <td>店舗コード</td>
                <td>店舗名</td>
                <td>区分</td>
                <td>締日</td>
                <td>制御方法</td>
                <td>詳細設定</td>
                <td>修正可能日付【<?= h(date_create('now')->format(DateTimeUtility::DATE)) ?> 現在】</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <?php if ($row['店舗CD'] === '0') { ?>
                        <td rowspan="2" colspan="2">
                            <span class="link-text input_control"><?= h($row['設定名称']) ?></span>
                            <input type="hidden" class="record-value" value="<?= h($row['店舗CD']); ?>">
                        </td>
                    <?php } else { ?>
                        <td rowspan="2" class="table-cell-right">
                            <?= h($row['店舗CD']) ?>
                        </td>
                        <td rowspan="2">
                            <span class="link-text input_control"><?= h($row['設定名称']) ?></span>
                            <input type="hidden" class="record-value" value="<?= h($row['店舗CD']); ?>">
                        </td>
                    <?php } ?>
                    <td>
                        社員
                    </td>
                    <td>
                        <?= h($pagingAddData[$key]['締日_社員']) ?>
                    </td>
                    <td>
                        <?= h($row['区分名称_社員']) ?>
                    </td>
                    <td>
                        <?= h($row['詳細設定_社員']) ?>
                    </td>
                    <td>
                        <?= h($pagingAddData[$key]['修正可能日付_社員']) ?>
                    </td>
                </tr>
                <tr>
                    <td>
                        PA
                    </td>
                    <td>
                        <?= h($pagingAddData[$key]['締日_PA']) ?>
                    </td>
                    <td>
                        <?= h($row['区分名称_PA']) ?>
                    </td>
                    <td>
                        <?= h($row['詳細設定_PA']) ?>
                    </td>
                    <td>
                        <?= h($pagingAddData[$key]['修正可能日付_PA']) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <?= $this->AspitFood->hidden('value', ['val' => $requestData['value']]); ?>
    <?= $this->AspitFood->hidden('type', ['val' => $requestData['type']]); ?>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<?= $this->AspitFood->hidden('resultCode_loadKintaiInputControl', ['val' => $resultCode]); ?>

