<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var mixed[]       $tenpoDataList
 * @var int           $resultCode
 * @var mixed[]       $meisaiFormData
 * @var bool          $isAllTenpoOuen
 * @version Rev 18.4.9   No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 */
?>

<?php if ($tenpoDataList): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="detailArea">
        <table id="detailTable" class="detail-table">
            <thead>
            <tr>
                <td>店舗名</td>
                <td>
                    <label class="description">
                        応援可否
                        <input type="hidden" class="id" value="description_ouenFlag">
                    </label>
                </td>
                <td>
                    <label class="description">
                        応援交通費
                        <input type="hidden" class="id" value="description_ouenTrafficCost">
                    </label>
                </td>
                <td>
                    <label class="description">
                        単価UP設定
                        <input type="hidden" class="id" value="description_tankaUpSetting">
                    </label>
                </td>
            </tr>
            </thead>
            <tbody>
            <tr>
                <td class="all-tenpo-ouen">
                    勤怠基本マスタの設定に準ずる
                </td>
                <td class="all-tenpo-ouen">
                    <?= $this->Form->checkbox("allTenpoOuen", ["value" => "1", "checked" => $isAllTenpoOuen, 'id' => 'allTenpoOuen']); ?>
                </td>
                <td class="all-tenpo-ouen">
                </td>
                <td class="all-tenpo-ouen">
                </td>
            </tr>
            <?php foreach ($tenpoDataList as $key => $row): ?>
                <tr>
                    <td>
                        　　<?= h($row['店舗名']); ?>
                        <?= $this->AspitFood->hidden('ouenSakiTenpoCode_' . $key, ['val' => h($row['店舗CD'])]); ?>
                    </td>
                    <td>
                        <?= $this->Form->checkbox('ouenFlag_' . $key, ["value" => "1", "checked" => $row['応援可否'], 'class' => 'ouen-flag']); ?>
                    </td>
                    <td class="ouen-traffic-cost">
                        <?= $this->AspitFood->text('ouenTrafficCost_' . $key, 5, ['class' => 'numeric-5', 'val' => h($row['応援交通費'])]); ?>
                        円 交通費負担：
                        <?= $this->AspitFood->radio('trafficCostPaymentMoto_' . $key, ['0' => '応援元', '1' => '応援先'], ['class' => 'traffic-cost-payment-moto', 'val' => h($row['交通費支払元'])]); ?>
                    </td>
                    <td class="tanka-up-settings">
                        <?= $this->AspitFood->text('tankaUpSettings_' . $key, 6, ['class' => 'numeric-6', 'val' => h($row['単価UP設定'])]) ?>
                        <?= $this->AspitFood->select('tankaUpSettingsKubun_' . $key, ['0' => '円UP', '1' => '％UP'], ['val' => h($row['単価UP設定区分'])]) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <table style="width: 1200px">
            <tr>
                <td class="table-cell-right">
                    <div id="selectAllCancel" class="reset-criteria-button text-button">
                        全選択解除
                    </div>
                </td>
            </tr>
        </table>
    </div>
    <?= $this->AspitFood->hidden('detailCount', ['val' => count($tenpoDataList)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode" value="<?= h($resultCode) ?>"/>
