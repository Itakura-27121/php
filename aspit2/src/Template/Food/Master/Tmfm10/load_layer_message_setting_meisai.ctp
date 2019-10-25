<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「タイムレコーダーメッセージマスタ」のタイムレコーダーメッセージ設定レイヤ（明細）のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var mixed[]       $tenpoDataList
 * @var int           $resultCode
 * @version Rev 19.3.11  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 吉村み
 */
?>
<?php if ($tenpoDataList): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerMessageSettingMeisai', 'type' => 'post']); ?>
    <div id="paginationArea" class="flexbox-flex-end">
        <?= $this->AspitPaginator->toggle_checkbox_on('', 'messageSetting_'); ?>
        <?= $this->AspitPaginator->toggle_checkbox_off('', 'messageSetting_'); ?>
    </div>
    <div id="detailArea">
        <table id="detailTable_messageSetting" class="detail-table">
            <thead>
                <tr>
                    <td>店舗名</td>
                    <td>選択</td>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tenpoDataList as $key => $row): ?>
                    <tr>
                        <td>
                            <?= h($row['店舗名称']); ?>
                            <?= $this->AspitFood->hidden('tenpoCode_' . $key, ['val' => h($row['店舗CD'])]); ?>
                        </td>
                        <td>
                            <?= $this->Form->checkbox('tenpoTargetFlag_' . $key, ["checked" => $row['店舗対象フラグ'], 'class' => 'tenpo-target-flag']); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= $this->AspitFood->hidden('tenpoCount', ['val' => count($tenpoDataList)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<?= $this->AspitFood->hidden('resultCode_loadLayerMessageSettingMeisai', ['val' => h($resultCode)]); ?>