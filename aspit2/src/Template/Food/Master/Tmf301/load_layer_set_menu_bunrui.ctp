<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「メニューマスタ詳細」のメニュー分類選択レイヤー明細のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $menuBunruiList
 * @version  Rev 24.1.31  V2A9-514 メニューマスタ内における「レシピ原価反映」の改修（s-1209） 新規作成 by 山下
 */
?>

<div id="layerContainer_loadLayerSetMenuBunrui" class="base-color-border">
    <div class="flexbox-space-between">
        <div class="title-main">メニュー分類選択レイヤー</div>
        <div>
            <div id="actionCloseLayer_loadLayerSetMenuBunrui" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerSetMenuBunrui" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerSetMenuBunrui" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerSetMenuBunrui', 'type' => 'post']); ?>
        <div id="buttonAreaContainer_loadLayerSetMenuBunrui" class="flexbox-space-between">
            <div id="buttonArea_loadLayerSetMenuBunrui" class="flexbox-flex-start">
                <div id="loadLayerSetMenuBunrui_toggleOn" class="toggle-checkbox-button text-button">全選択</div>
                <div id="loadLayerSetMenuBunrui_toggleOff" class="toggle-checkbox-button text-button">全選択解除</div>
            </div>
            <div id="actionReset_loadLayerSetMenuBunrui" class="reset-criteria-button text-button flexbox-flex-end">
                <?= $this->AspitFood->resetIcon(); ?>入力リセット
            </div>
        </div>
        <div id="detailArea_loadLayerSetMenuBunrui">
            <table id="criteriaTable_loadLayerSetMenuBunrui" class="criteria-table">
                <thead>
                <tr>
                    <td class="menu-bunrui-check">選択</td>
                    <td class="bunrui-code">分類コード</td>
                    <td class="bunrui-name">分類名称</td>
                </tr>
                </thead>
                <tbody>
                <?php
                $groupList = array_reduce($menuBunruiList, function (array $carry, array $row) {
                    if (!array_key_exists($row['menuBunrui'], $carry)) {
                        $carry[$row['menuBunrui']] = [];
                    }
                    $carry[$row['menuBunrui']][] = $row;
                    return $carry;
                }, []);
                ?>
                <?php foreach ($groupList as $groupRow): ?>
                    <tr class="menu-bunrui-area">
                        <td class="menu-bunrui" colspan="3"><?= h($groupRow[0]['menuBunrui']); ?></td>
                    </tr>
                    <?php foreach ($groupRow as $row): ?>
                        <tr>
                            <td class="menu-bunrui-check">
                                <?= $this->AspitFood->checkbox('menuBunruiCheck', ['class' => 'menu-bunrui-check', 'checked' => $row['menuBunruiCheck'], 'data-menu-bunrui' => $row['menuBunrui'], 'data-bunrui-code' => $row['bunruiCode']]); ?>
                            </td>
                            <td class="bunrui-code">
                                <?= h($row['bunruiCode']) ?>
                            </td>
                            <td class="bunrui-name">
                                <?= h($row['bunruiName']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div class="flexbox-flex-end">
                <div class="text-button command-important command-button" id="actionUpdate_loadLayerSetMenuBunrui">
                    更新
                </div>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerSetMenuBunrui" value="<?= h($resultCode) ?>"/>
