<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「店舗価格マスタ」の店舗価格登録レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $settingList
 * @version  Rev 24.5.24  V2A9-984 店舗価格マスタの機能追加（s-1291） 新規作成 by 川上
 */
?>

<div id="layerContainer_loadLayerInsert">
    <div class="flexbox-space-between">
        <div class="title-main">店舗価格登録</div>
        <div>
            <div id="actionCloseLayer_loadLayerInsert" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="criteria-none-tab-area">
        <div id="actionResetCriteria" class="reset-criteria-button text-button">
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


        <?= $this->AspitFood->formCreate(NULL, ['id' => 'updateMode']); ?>
        <?php /* TODO スタイル指定をCSSに移動 */ ?>
        <table class="criteria-table width-auto" style="margin-bottom: 20px">
            <tr>
                <td class="criteria-cell-label">更新モード</td>
                <td>
                    <?php /* TODO ラジオボタンの選択変更に対する`data-update-mode` 属性の設定はJavaScriptで制御 */ ?>
                    <div class="updateMode" data-update-mode="0" has-new-setting="<?= $settingList['hasNewSetting'] ? '1' : '0' ?>">
                        <?php if ($settingList['hasOldSetting']): ?>
                            <?= $this->AspitFood->radio('updateMode',
                                [0 => '新価格登録', 1 => 'データ修正'],
                                ['val' => 0, 'class' => 'update-mode-radio']
                            ); ?>
                        <?php else: ?>
                            新価格登録
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        </table>
        <?= $this->AspitFood->formEnd(); ?>

        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerInsert', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerInsert">
            <table id="criteriaTable_loadLayerInsert" class="criteria-table">
                <tbody class="header">
                <tr>
                    <td class="criteria-cell-label">店舗orFCｵｰﾅｰ</td>
                    <td colspan="2">てんぽめい</td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">仕入先</td>
                    <td colspan="2">しいれさきめい</td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">大分類or食材</td>
                    <td colspan="2">しょくざいめいしょう</td>
                </tr>
                </tbody>

                <tbody class="tableItem1 <?= !$settingList['hasOldSetting'] ? '' : 'display-none' ?>">

                <tr>
                    <td class="criteria-cell-label"></td>
                    <td colspan="2" class="criteria-cell-label">現設定</td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">設定区分</td>
                    <td colspan="2">
                        <?= $this->AspitFood->select('settingKubun_now', ['0' => 'UP率(%)', '1' => 'UP額', '2' => '金額'], ['class' => 'width-full settingKubunSelect', 'val' => 0]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">価格設定</td>
                    <td colspan="2">
                        <?= $this->AspitFood->text('priceSetting_now', 10, ['id' => 'priceSetting_now', 'class' => 'numeric-10', 'val' => '']); ?>
                        "％UP　（例）10％UP"/"円UP　（例）50円UP"/"円　（例）9999.99円"
                    </td>
                </tr>
                </tbody>

                <tbody class="tableItem2 <?= $settingList['hasOldSetting'] ? '' : 'display-none' ?>">
                <tr>
                    <td rowspan="2" class="criteria-cell-label"></td>
                    <td colspan="2" class="criteria-cell-label">現設定</td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">旧</td>
                    <td class="criteria-cell-label">新</td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">予約日</td>
                    <td></td>
                    <td>
                        <?= $this->AspitFood->nengappi('reserveDate_now', 2023, 2026, '2024/06/25', ['unlimitedYear' => true]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">設定区分</td>
                    <td>
                        <?= $this->AspitFood->select('settingKubun_now_old', ['0' => 'UP率(%)', '1' => 'UP額', '2' => '金額'], ['class' => 'width-full settingKubunSelect', 'val' => 0]); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->select('settingKubun_now_new', ['0' => 'UP率(%)', '1' => 'UP額', '2' => '金額'], ['class' => 'width-full settingKubunSelect', 'val' => 0]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">価格設定</td>
                    <td>
                        <?= $this->AspitFood->text('priceSetting_now_old', 10, ['id' => 'priceSetting_now_old', 'class' => 'numeric-10', 'val' => '']); ?>
                        "％UP　（例）10％UP"/"円UP　（例）50円UP"/"円　（例）9999.99円"
                    </td>
                    <td>
                        <?= $this->AspitFood->text('priceSetting_now_new', 10, ['id' => 'priceSetting_now_new', 'class' => 'numeric-10', 'val' => '']); ?>
                        "％UP　（例）10％UP"/"円UP　（例）50円UP"/"円　（例）9999.99円"
                    </td>
                </tr>
                </tbody>
                <tbody class="tableItem3 <?= $settingList['hasOldSetting'] ? '' : 'display-none' ?>">
                <tr>
                    <td rowspan="2" class="criteria-cell-label"></td>
                    <td colspan="2" class="criteria-cell-label">新設定</td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">旧</td>
                    <td class="criteria-cell-label">新</td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">予約日</td>
                    <td></td>
                    <td>
                        <?= $this->AspitFood->nengappi('reserveDate_new', 2023, 2026, '2024/01/01', ['unlimitedYear' => true]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">設定区分</td>
                    <td>
                        <?= $this->AspitFood->select('settingKubun_new_old', ['0' => 'UP率(%)', '1' => 'UP額', '2' => '金額'], ['class' => 'width-full settingKubunSelect', 'val' => 0]); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->select('settingKubun_new_new', ['0' => 'UP率(%)', '1' => 'UP額', '2' => '金額'], ['class' => 'width-full settingKubunSelect', 'val' => 0]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">価格設定</td>
                    <td>
                        <?= $this->AspitFood->text('priceSetting_new_old', 10, ['id' => 'priceSetting_new_old', 'class' => 'numeric-10', 'val' => '']); ?>
                        "％UP　（例）10％UP"/"円UP　（例）50円UP"/"円　（例）9999.99円"
                    </td>
                    <td>
                        <?= $this->AspitFood->text('priceSetting_new_new', 10, ['id' => 'priceSetting_new_new', 'class' => 'numeric-10', 'val' => '']); ?>
                        "％UP　（例）10％UP"/"円UP　（例）50円UP"/"円　（例）9999.99円"
                    </td>
                </tr>
                </tbody>

            </table>
            <div class="flexbox-flex-end">
                <div class="text-button command-important command-button" id="actionDelete_loadLayerInsert"
                     data-shiiresaki-code= "<?= h($requestData['shiiresakiCode']) ?>"
                     data-fc-owner-code= "<?= h($requestData['fcOwnerCode']) ?>"
                     data-tenpo-code= "<?= h($requestData['tenpoCode']) ?>"
                     data-daibunrui-code= "<?= h($requestData['daibunruiCode']) ?>"
                     data-shokuzai-code= "<?= h($requestData['shokuzaiCode']) ?>"
                >
                    削除
                </div>
                <div class="text-button command-important command-button" id="actionInsert_loadLayerInsert"
                     data-shiiresaki-code= "<?= h($requestData['shiiresakiCode']) ?>"
                     data-fc-owner-code= "<?= h($requestData['fcOwnerCode']) ?>"
                     data-tenpo-code= "<?= h($requestData['tenpoCode']) ?>"
                     data-daibunrui-code= "<?= h($requestData['daibunruiCode']) ?>"
                     data-shokuzai-code= "<?= h($requestData['shokuzaiCode']) ?>"
                >
                    登録
                </div>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerInsert" value="<?= h($resultCode) ?>"/>
