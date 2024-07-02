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
                    <div class="updateMode" data-update-mode="0" data-has-new-setting="<?= $settingList['hasNewSetting'] ? '1' : '0' ?>">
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
                    <?php if ($requestData['tenpoCode']): ?>
                        <td class="criteria-cell-label">店舗</td>
                        <?php /* TODO 仕入先や大分類、食材が選択された場合に表示する値をどう持ってくるか？ */ ?>
                        <td colspan="2"><?= h($requestData['name']) ?></td>
                    <?php else: ?>
                        <td class="criteria-cell-label">FCｵｰﾅｰ</td>
                        <?php /* TODO 仕入先や大分類、食材が選択された場合に表示する値をどう持ってくるか？ */ ?>
                        <td colspan="2"><?= h($requestData['name']) ?></td>
                    <?php endif; ?>
                </tr>
                <?php /* TODO 条件長い・・ */ ?>
                <?php if (($requestData['priceSettingTani'] === '2' || $requestData['priceSettingTani'] === '4') && ($requestData['taniCode'] === '3' || $requestData['taniCode'] === '4' || $requestData['taniCode'] === '5')): ?>
                    <tr>
                        <td class="criteria-cell-label">仕入先</td>
                        <?php /* TODO 大分類、食材が選択された場合に表示する値をどう持ってくるか？ */ ?>
                        <td colspan="2"><?= h($requestData['name']) ?></td>
                    </tr>
                <?php endif; ?>
                <?php if ($requestData['taniCode'] === '4' || $requestData['taniCode'] === '5'): ?>
                    <tr>
                        <td class="criteria-cell-label"><?= $requestData['taniCode'] === '4' ? '大分類' : '食材' ?></td>
                        <td colspan="2"><?= h($requestData['name']) ?></td>
                    </tr>
                <?php endif; ?>
                </tbody>

                <tbody class="tableItem1 <?= !$settingList['hasOldSetting'] ? '' : 'display-none' ?>">

                <tr>
                    <td class="criteria-cell-label"></td>
                    <td colspan="2" class="criteria-cell-label">現設定</td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">設定区分</td>
                    <td colspan="2">
                        <?= $this->AspitFood->select('settingKubun_now', ['0' => 'UP率(%)', '1' => 'UP額', '2' => '金額'], ['class' => 'width-full settingKubunSelect', 'val' => $settingList['旧_設定区分セレクト']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">価格設定</td>
                    <td class="priceSettingArea_now" colspan="2">
                        <?= $this->AspitFood->text('priceSetting_now', 10, ['id' => 'priceSetting_now', 'class' => 'numeric-10', 'val' => $settingList['旧_価格設定'] === '.0000' ? '' : number_format_trim_zero($settingList['旧_価格設定'], 3)]); ?>
                        <span id="priceSetting_now_suffix"></span>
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
                    <td class="reserveDate_now_input display-none">
                        <?= $this->AspitFood->nengappi('reserveDate_now', 2023, 2026, $settingList['新_開始日'], ['unlimitedYear' => true]); ?>
                    </td>
                    <td class="reserveDate_now_label">
                        <?= $settingList['新_開始日'] ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">設定区分</td>
                    <td class="settingKubun_now_old_input display-none">
                        <?= $this->AspitFood->select('settingKubun_now_old', ['0' => 'UP率(%)', '1' => 'UP額', '2' => '金額'], ['class' => 'width-full settingKubunSelect', 'val' => $settingList['旧_設定区分セレクト']]); ?>
                    </td>
                    <td class="settingKubun_now_old_label">
                        <?= $settingList['旧_設定区分'] ?>
                    </td>
                    <td class="settingKubun_now_new_input display-none">
                        <?= $this->AspitFood->select('settingKubun_now_new', ['0' => 'UP率(%)', '1' => 'UP額', '2' => '金額'], ['class' => 'width-full settingKubunSelect', 'val' => $settingList['新_設定区分セレクト']]); ?>
                    </td>
                    <td class="settingKubun_now_new_label">
                        <?= $settingList['新_設定区分'] ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">価格設定</td>
                    <td class="priceSetting_now_old_input display-none">
                        <?= $this->AspitFood->text('priceSetting_now_old', 10, ['id' => 'priceSetting_now_old', 'class' => 'numeric-10', 'val' => number_format_trim_zero($settingList['旧_価格設定'], 3)]); ?>
                        <span id="priceSetting_now_old_suffix"></span>
                    </td>
                    <td class="priceSetting_now_old_label">
                        <?= number_format_trim_zero($settingList['旧_価格設定'], 3) ?>
                    </td>
                    <td class="priceSetting_now_new_input display-none">
                        <?= $this->AspitFood->text('priceSetting_now_new', 10, ['id' => 'priceSetting_now_new', 'class' => 'numeric-10', 'val' => number_format_trim_zero($settingList['新_価格設定'], 3)]); ?>
                        <span id="priceSetting_now_new_suffix"></span>
                    </td>
                    <td class="priceSetting_now_new_label">
                        <?= number_format_trim_zero($settingList['新_価格設定'], 3) ?>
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
                        <?= $settingList['新_設定区分'] ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->select('settingKubun_new_new', ['0' => 'UP率(%)', '1' => 'UP額', '2' => '金額'], ['class' => 'width-full settingKubunSelect', 'val' => 0]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">価格設定</td>
                    <td>
                        <?= number_format_trim_zero($settingList['新_価格設定'], 3) ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->text('priceSetting_new_new', 10, ['id' => 'priceSetting_new_new', 'class' => 'numeric-10', 'val' => '']); ?>
                        <span id="priceSetting_new_new_suffix"></span>
                    </td>
                </tr>
                </tbody>

            </table>
            <div class="flexbox-flex-end">
                <?php if ($settingList['hasOldSetting']): ?>
                    <div class="text-button command-important command-button" id="actionDelete_loadLayerInsert"
                         data-shiiresaki-code="<?= h($requestData['shiiresakiCode']) ?>"
                         data-fc-owner-code="<?= h($requestData['fcOwnerCode']) ?>"
                         data-tenpo-code="<?= h($requestData['tenpoCode']) ?>"
                         data-daibunrui-code="<?= h($requestData['daibunruiCode']) ?>"
                         data-shokuzai-code="<?= h($requestData['shokuzaiCode']) ?>"
                    >
                        削除
                    </div>
                <?php endif; ?>
                <div class="text-button command-important command-button" id="actionInsert_loadLayerInsert"
                     data-has-old-setting="<?= h($settingList['hasOldSetting']) ?>"
                     data-has-new-setting="<?= h($settingList['hasNewSetting']) ?>"
                     data-shiiresaki-code="<?= h($requestData['shiiresakiCode']) ?>"
                     data-fc-owner-code="<?= h($requestData['fcOwnerCode']) ?>"
                     data-tenpo-code="<?= h($requestData['tenpoCode']) ?>"
                     data-daibunrui-code="<?= h($requestData['daibunruiCode']) ?>"
                     data-shokuzai-code="<?= h($requestData['shokuzaiCode']) ?>"
                >
                    更新
                </div>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerInsert" value="<?= h($resultCode) ?>"/>
