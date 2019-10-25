<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $routeData
 * @var array         $meisaiFormData
 * @var string        $resultMessage
 * @version Rev 18.10.18 No.18_041  食材マスタ関連機能改修 新規作成 by 松尾み
 */
?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
<div id="detailArea_loadRouteLayer">
    <div>
        <div class="flexbox-flex-end">
            <div id="actionCloseLayer" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="view03MessageContainer">
        <div class="flexbox-center">
            <span id="view03MessageText" class="notice-message"><?= $resultMessage ?></span>
        </div>
    </div>
    <?php if (count($routeData) !== 0): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'insertForm', 'type' => 'post']); ?>
        <div id="load_route_layerMeisai">
            <div id="comment">
                「<?= h($meisaiFormData['name']) ?>」が食材承認ルートに設定されているルートは以下の通りです。
            </div>
            <table id="detailTable_load_route_layer_Meisai" class="detail-table">
                <thead>
                <tr>
                    <td class="">食材承認ルートコード</td>
                    <td class="">食材承認ルート名</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($routeData as $key => $row): ?>
                    <tr>
                        <td id="route_code">
                            <span><?= h($row['食材承認ﾙｰﾄCD']) ?></span>
                            <?= $this->AspitFood->hidden('shonintantorouteCode_' . $key, ['val' => $row['食材承認ﾙｰﾄCD']]); ?>
                        </td>
                        <td>
                            <span><?= h($row['食材承認ﾙｰﾄ名']) ?></span>
                            <?= $this->AspitFood->hidden('shonintantorouteName_' . $key, ['val' => $row['食材承認ﾙｰﾄ名']]); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
    <input type="hidden" id="resultCode_loadRouteLayer" value="<?= h($resultCode) ?>"/>

