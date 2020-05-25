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
 * @var array         $settingList
 * @version  Rev 20.5.21  No.72 FC請求の適格請求書対応（s-1017） 新規作成 by 川村
 */
?>

<div id="layerContainer_loadLayerChoiceShiiresaki">
    <div class="flexbox-flex-end">
        <div class="layer-closer-2 command-important text-button">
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
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerChoiceShiiresaki', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerChoiceShiiresaki">
            <div id="buttonArea_loadLayerChoiceShiiresaki" class="flexbox-flex-start">
                <div id="loadLayerChoiceShiiresaki_toggleOn" class="toggle-checkbox-button text-button">全件選択</div>
                <div id="loadLayerChoiceShiiresaki_toggleOff" class="toggle-checkbox-button text-button">全件選択解除</div>
            </div>
            <table id="criteriaTable_loadLayerChoiceShiiresaki" class="criteria-table">
                <tbody>
                <tr>
                    <td colspan="3" class="criteria-cell-label"> FCｼﾞｰ企業</td>
                </tr>
                <tr>
                    <td colspan="3"></td>
                </tr>
                <tr>
                    <td class="criteria-cell-label"></td>
                    <td class="criteria-cell-label">仕入先CD</td>
                    <td class="criteria-cell-label">仕入先名</td>
                </tr>
                <?php //TODO:仮値仮値仮値仮値仮値仮値仮値
                $dummy = [
                    [
                        '仕入先CD' => '1',
                        '仕入先名'  => '仕入先１'
                    ],
                    [
                        '仕入先CD' => '2',
                        '仕入先名'  => '仕入先２'
                    ],
                ];
                $checkedDummy = ['2'];
                ?>
                <?php foreach ($dummy as $key => $row): ?>
                    <tr>
                        <td><?= $this->AspitFood->checkbox('checkShiiresaki_' . $key, ['checked' => in_array($row['仕入先CD'], $checkedDummy)]); ?></td>
                        <td><?= h($row['仕入先CD']); ?></td>
                        <td><?= h($row['仕入先名']); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerChoiceShiiresaki" value="<?= h($resultCode) ?>"/>
