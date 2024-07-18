<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「端数設定画面」の端数設定登録レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $settingList
 * @var array         $requestData
 * @version  Rev 24.5.24  V2A9-984 店舗価格マスタの機能追加（s-1291） 新規作成 by 川上
 */
?>

<div id="layerContainer_loadLayerInsert">
    <div class="flexbox-space-between">
        <div class="title-main">端数登録</div>
        <div>
            <div id="actionCloseLayer_loadLayerInsert" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="criteria-none-tab-area">
        <div id="actionResetCriteria_loadLayerInsert" class="reset-criteria-button text-button">
            <?= $this->AspitFood->resetIcon(); ?>入力リセット
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerInsert" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerInsert" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerInsert', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerInsert">
            <table id="criteriaTable_loadLayerInsert" class="criteria-table">
                <tbody>
                <tr>
                    <td class="criteria-cell-label">
                        <?php if ($requestData['hasuSettingTani'] === '1'): /* 端数設定単位:企業　*/ ?>
                            企業名
                        <?php else: /* 端数設定単位:FC */ ?>
                            FCｵｰﾅｰ名
                        <?php endif; ?>
                    </td>
                    <td>
                        <?= h($requestData['name']) ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">端数桁数</td>
                    <td>
                        <?= $this->AspitFood->radio('hasuDigit', ['1' => '1円', '2' => '小数第１位', '3' => '小数第２位'], ['val' => ($settingList['端数桁数'] ?: '1')]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">端数処理区分</td>
                    <td>
                        <?= $this->AspitFood->radio('hasuShoriKubun', ['1' => '切捨て', '2' => '四捨五入', '3' => '切上げ'], ['val' => ($settingList['端数処理区分'] ?: '1')]); ?>
                    </td>
                </tr>
                </tbody>
            </table>
            <div class="flexbox-flex-end">
                <?php if ($settingList['端数桁数'] || $settingList['端数処理区分']): ?>
                    <div class="text-button command-important command-button" id="actionDelete_loadLayerInsert"
                         data-fc-owner-code="<?= h($requestData['fcOwnerCode']) ?>"
                    >削除
                    </div>
                <?php endif; ?>
                <div class="text-button command-important command-button"
                     id="actionInsert_loadLayerInsert"
                     data-fc-owner-code="<?= h($requestData['fcOwnerCode']) ?>"
                >更新
                </div>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerInsert" value="<?= h($resultCode) ?>"/>
