<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $meisaiData
 * @var array         $meisaiFormData
 * @var string        $masterShoninRouteSetting M_企業修正.食材承認ルート使用有無
 * @var array         $selectOtherRouteSettingFlg
 * @version Rev 18.10.18 No.18_041  食材マスタ関連機能改修 新規作成 by 松尾み
 */
?>

<?php if (count($meisaiData) > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="detailArea_loadMeisai">
        <?php if ($masterShoninRouteSetting !== "1"): ?>
            <div id="comments">※１つの承認ルートに対し、最大２段階まで設定することが出来ます。（１段階のみの設定も可能です。）</div>
        <?php endif; ?>
        <div id="detailHeaderContainer">
            <table id="detailHeader" class="detail-table">
                <thead>
                <tr>
                    <td class="col-shonintanto-code">食材承認担当コード</td>
                    <td class="col-shonintanto-name">食材承認担当名</td>
                    <td class="col-shonintanto-setting">食材承認ルート設定</td>
                </tr>
            </table>
        </div>
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="col-shonintanto-code">食材承認担当コード</td>
                <td class="col-shonintanto-name">食材承認担当名</td>
                <td class="col-shonintanto-setting">食材承認ルート設定</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($meisaiData as $key => $row): ?>
                <tr>
                    <td class="shonintanto-code">
                        <span><?= h($row['食材承認担当CD']) ?></span>
                        <?= $this->AspitFood->hidden('shonintantoCode' . $key, ['val' => $row['食材承認担当CD']]); ?>
                    </td>
                    <td class="shonintanto-name">
                        <span><?= h($row['食材承認担当名']) ?></span>
                        <?= $this->AspitFood->hidden('shonintantoName' . $key, ['val' => $row['食材承認担当名']]); ?>
                    </td>
                    <td class="shonin-route-setting">
                        <?php if ($masterShoninRouteSetting === "1"): ?>
                            <?= $this->AspitFood->radio('routeSetting' . $key, [9 => '未設定', 1 => '設定'], ['class' => 'deleteFlag', 'val' => $row['食材承認ルート設定']]); ?>
                        <?php else: ?>
                            <?= $this->AspitFood->radio('routeSetting' . $key, [9 => '未設定', 1 => '1段階', 2 => '2段階'], ['class' => 'deleteFlag', 'val' => $row['食材承認ルート設定']]); ?>
                        <?php endif; ?>
                        <?= $this->AspitFood->hidden('defaultRouteSetting', ['val' => $row['食材承認ルート設定']]); ?>
                        <?= $this->AspitFood->hidden('initialRouteSetting' . $key, ['val' => $row['食材承認ルート設定']]); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= $this->AspitFood->hidden('hiddenOtherRouteSettingFlag1', ['val' => $selectOtherRouteSettingFlg['表示外一段階設定フラグ']]); ?>
    <?= $this->AspitFood->hidden('hiddenOtherRouteSettingFlag2', ['val' => $selectOtherRouteSettingFlg['表示外二段階設定フラグ']]); ?>
    <?= $this->AspitFood->hidden('hiddenMasterShoninRouteSetting', ['val' => $masterShoninRouteSetting]); ?>
    <?= $this->AspitFood->hidden('hiddenShiiresakiRouteSettingFlag', ['val' => $meisaiData[0]['仕入先ルート設定有無']]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

