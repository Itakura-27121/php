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
 * @var array         $showOtherFlgData
 * @version Rev 18.12.14 No.18_041  食材マスタ関連機能改修 新規作成 by 松尾み
 */
?>

<?php if (count($meisaiData) > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="detailArea_loadMeisai">
        <div id="detailHeaderContainer">
            <table id="detailHeader" class="detail-table">
                <thead>
                <tr>
                    <td class="col-shonin-route-relation">関連付け設定</td>
                    <td class="col-shonin-route-default-value">初期値</td>
                    <td class="col-shonin-route-code">食材承認ルートコード</td>
                    <td class="col-shonin-route-name">食材承認ルート名</td>
                </tr>
            </table>
        </div>
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="col-shonin-route-relation">関連付け設定</td>
                <td class="col-shonin-route-default-value">初期値</td>
                <td class="col-shonin-route-code">食材承認ルートコード</td>
                <td class="col-shonin-route-name">食材承認ルート名</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($meisaiData as $key => $row): ?>
                <tr>
                    <td class="shonin-route-relation">
                        <?= $this->AspitFood->checkbox('relationSetting', ['id' => 'relationSetting' . $row['食材承認ﾙｰﾄCD'], 'val' => $row['関連付け設定優先ﾌﾗｸﾞ']]); ?>
                        <?= $this->AspitFood->hidden('defaultRelationSetting' . $row['食材承認ﾙｰﾄCD'], ['val' => $row['関連付け設定優先ﾌﾗｸﾞ']]); ?>
                    </td>
                    <td class="shonin-route-default-value">
                        <?= $this->AspitFood->radio('initialValue', [$row['食材承認ﾙｰﾄCD'] => ""], ['val' => ($row['初期値区分'] === "1" ? $row['食材承認ﾙｰﾄCD'] : "")]); ?>
                        <?php if ($row['初期値区分'] === "1"): ?>
                            <?= $this->AspitFood->hidden('defaultInitialValue', ['val' => $row['食材承認ﾙｰﾄCD']]); ?>
                        <?php endif; ?>
                    </td>
                    <td class="shonin-route-code">
                        <span><?= h($row['食材承認ﾙｰﾄCD']) ?></span>
                        <?= $this->AspitFood->hidden('shoninRouteCode' . $key, ['val' => $row['食材承認ﾙｰﾄCD']]); ?>
                    </td>
                    <td class="shonin-route-name">
                        <span><?= h($row['食材承認ﾙｰﾄ名']) ?></span>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= $this->AspitFood->hidden('hiddenOtherRelationSettingFlag', ['val' => $showOtherFlgData['表示外関連付け設定ﾌﾗｸﾞ']]); ?>
    <?= $this->AspitFood->hidden('hiddenOtherInitialValueSettingFlag', ['val' => $showOtherFlgData['表示外初期値区分設定ﾌﾗｸﾞ']]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

