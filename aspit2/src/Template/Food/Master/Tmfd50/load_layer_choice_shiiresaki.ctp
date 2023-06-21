<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「FC管理マスタ」の課金対象仕入先選択レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var string        $fcSeeKigyoName
 * @var array         $shiiresakiList
 * @var array         $currentSelected
 *
 * @version  Rev 23.6.16  No.72 FC請求の適格請求書対応（s-1017） 新規作成 by 鷺山
 */
?>

<div id="layerContainer_loadLayerChoiceShiiresaki">
    <div class="flexbox-flex-end">
        <div id="actionSelect_loadLayerChoiceShiiresaki"
             class="text-button command-important command-button">
            設定
        </div>
        <div class="layer-closer-2 layer-close-button text-button">
            閉じる
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerChoiceShiiresaki" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerChoiceShiiresaki" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerChoiceShiiresaki', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerChoiceShiiresaki">
            <div id="buttonArea_loadLayerChoiceShiiresaki" class="flexbox-flex-start">
                <div id="loadLayerChoiceShiiresaki_toggleOn" class="toggle-checkbox-button text-button">全件選択</div>
                <div id="loadLayerChoiceShiiresaki_toggleOff" class="toggle-checkbox-button text-button">全件選択解除</div>
            </div>
            <table id="criteriaTable_loadLayerChoiceShiiresaki" class="criteria-table">
                <tbody>
                <tr>
                    <td colspan="3" class="criteria-cell-label table-cell-center">FCｼﾞｰ企業</td>
                </tr>
                <tr>
                    <td colspan="3" class="table-cell-center"><?= h($fcSeeKigyoName); ?></td>
                </tr>
                <tr>
                    <td class="criteria-cell-label"></td>
                    <td class="criteria-cell-label table-cell-center">仕入先CD</td>
                    <td class="criteria-cell-label table-cell-center">仕入先名</td>
                </tr>
                <?php foreach ($shiiresakiList as $key => $row): ?>
                    <tr>
                        <td><?= $this->AspitFood->checkbox('checkShiiresaki_' . $key, [
                                'class'                => 'check',
                                'data-shiiresaki-code' => $row['仕入先CD'],
                                'checked'              => in_array($row['仕入先CD'], $currentSelected),
                            ]); ?></td>
                        <td class="table-cell-right"><?= h($row['仕入先CD']); ?></td>
                        <td class="table-cell-left"><?= h($row['仕入先名称']); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerChoiceShiiresaki" value="<?= h($resultCode) ?>"/>
