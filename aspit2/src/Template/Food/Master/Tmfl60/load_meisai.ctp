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
 * @version Rev 18.10.18 No.18_041  食材マスタ関連機能改修 新規作成 by 松尾み
 */
?>

<?php if (count($meisaiData) > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="detailHeaderContainer">
        <table id="detailHeader" class="detail-table">
            <thead>
            <tr>
                <td class="col-shonin-route-code">食材承認ルートコード</td>
                <td class="col-shonin-route-name">食材承認ル－ト名</td>
                <td class="col-shonin-route-content">食材承認ルート設定内容</td>
                <td class="col-shonin-route-number">食材設定済み件数</td>
            </tr>
        </table>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="col-shonin-route-code">食材承認ルートコード</td>
                <td class="col-shonin-route-name">食材承認ル－ト名</td>
                <td class="col-shonin-route-content">食材承認ルート設定内容</td>
                <td class="col-shonin-route-number">食材設定済み件数</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($meisaiData as $key => $row): ?>
                <tr>
                    <td class="code">
                        <span class="link-text link-to-tmfl61 code-link" id="codeLink<?= h($key) ?>">
                            <?= h($row['食材承認ﾙｰﾄCD']) ?>
                        </span>
                        <?= $this->AspitFood->hidden('meisaiShoninRouteCode' . $key, ['val' => $row['食材承認ﾙｰﾄCD']]); ?>
                    </td>
                    <td class="name">
                        <span class="link-text link-to-tmfl61 name-link" id="nameLink<?= h($key) ?>">
                            <?= h($row['食材承認ﾙｰﾄ名']) ?>
                        </span>
                        <?= $this->AspitFood->hidden('meisaiShoninRouteName' . $key, ['val' => $row['食材承認ﾙｰﾄ名']]); ?>
                    </td>
                    <td class="content">
                        <div>
                            <?php if ($row['二段階担当名']): ?>1段階目&nbsp;：<?php endif; ?>
                            <?= h($row['一段階担当名']) ?>
                        </div>
                        <?php if ($row['二段階担当名']): ?>
                            <div>
                                2段階目&nbsp;：&nbsp;<?= h($row['二段階担当名']) ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td class="number">
                        <?php if ($row['食材設定済み件数']): ?>
                            <span><?= h($row['食材設定済み件数']) ?>件</span>
                            <?= $this->AspitFood->hidden('meisaiShoninRouteNumber' . $key, ['val' => $row['食材設定済み件数']]); ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

