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
        <?php if ($requestData['baseDate'] < $settingList['新_開始日']): ?>
            <div id="insertLayer_note">
                ※登録済みの新店舗単価 適用開始日が未来の日付で、まだ適用されていないため、新たな単価の設定はできません。
            </div>
        <?php endif; ?>
        <table class="criteria-table width-auto updateModeTable">
            <tr>
                <td class="criteria-cell-label">更新モード</td>
                <td>
                    <div class="updateMode">
                        <?php if ($settingList['hasOldSetting']): ?>
                            <?php if ($requestData['baseDate'] < $settingList['新_開始日']): ?>
                                データ修正
                            <?php else: ?>
                                <?= $this->AspitFood->radio('updateMode',
                                    [0 => '新価格登録', 1 => 'データ修正'],
                                    ['val' => 0, 'class' => 'update-mode-radio']
                                ); ?>
                            <?php endif; ?>
                        <?php else: ?>
                            新価格登録
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        </table>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerInsert']); ?>
        <?php
        $defaultUpdateMode = "0";
        if ($requestData['baseDate'] < $settingList['新_開始日'] && $settingList['hasOldSetting']) {
            $defaultUpdateMode = "1";
        }
        ?>
        <input type="hidden" id="defaultUpdateMode" name="defaultUpdateMode" value="<?= $defaultUpdateMode ?>">

        <div id="detailArea_loadLayerInsert">
            <table id="criteriaTable_loadLayerInsert" class="criteria-table">
                <tbody class="header">
                <tr>
                    <?php if ($requestData['tenpoCode']): ?>
                        <td class="criteria-cell-label">店舗</td>
                        <td colspan="2"><?= h($requestData['fcTenpoName']) ?></td>
                    <?php else: ?>
                        <td class="criteria-cell-label">FCｵｰﾅｰ</td>
                        <td colspan="2"><?= h($requestData['fcTenpoName']) ?></td>
                    <?php endif; ?>
                </tr>
                <?php if (($requestData['priceSettingTani'] === '2' || $requestData['priceSettingTani'] === '4') && ($requestData['taniCode'] === '3' || $requestData['taniCode'] === '4' || $requestData['taniCode'] === '5')): ?>
                    <tr>
                        <td class="criteria-cell-label">仕入先</td>
                        <td colspan="2"><?= h($requestData['shiiresakiName']) ?></td>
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
                    <td colspan="2" class="criteria-cell-label data-header">店舗価格情報</td>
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
                    <td colspan="2" class="criteria-cell-label data-header">現設定</td>
                </tr>
                <tr>
                    <td class="criteria-cell-label data-header-meisai">店舗価格情報</td>
                    <td class="criteria-cell-label data-header-meisai">新店舗価格情報</td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">予約日</td>
                    <td></td>
                    <td class="reserveDate_now_input <?= $requestData['baseDate'] < $settingList['新_開始日'] ? '' : 'display-none' ?>">
                        <?= $this->AspitFood->nengappi('reserveDate_now', $settingList['minYear'], $settingList['maxYear'], $settingList['新_開始日'], ['unlimitedYear' => true]); ?>
                    </td>
                    <td class="reserveDate_now_label <?= $requestData['baseDate'] < $settingList['新_開始日'] ? 'display-none' : '' ?>">
                        <?= $settingList['新_開始日'] ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">設定区分</td>
                    <td class="settingKubun_now_old_input <?= $requestData['baseDate'] < $settingList['新_開始日'] ? '' : 'display-none' ?>">
                        <?= $this->AspitFood->select('settingKubun_now_old', ['0' => 'UP率(%)', '1' => 'UP額', '2' => '金額'], ['class' => 'width-full settingKubunSelect', 'val' => $settingList['旧_設定区分セレクト']]); ?>
                    </td>
                    <td class="settingKubun_now_old_label <?= $requestData['baseDate'] < $settingList['新_開始日'] ? 'display-none' : '' ?>">
                        <?= $settingList['旧_設定区分'] ?>
                    </td>
                    <td class="settingKubun_now_new_input <?= $requestData['baseDate'] < $settingList['新_開始日'] ? '' : 'display-none' ?>">
                        <?= $this->AspitFood->select('settingKubun_now_new', ['0' => 'UP率(%)', '1' => 'UP額', '2' => '金額'], ['class' => 'width-full settingKubunSelect', 'val' => $settingList['新_設定区分セレクト']]); ?>
                    </td>
                    <td class="settingKubun_now_new_label <?= $requestData['baseDate'] < $settingList['新_開始日'] ? 'display-none' : '' ?>">
                        <?= $settingList['新_設定区分'] ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">価格設定</td>
                    <td class="priceSetting_now_old_input <?= $requestData['baseDate'] < $settingList['新_開始日'] ? '' : 'display-none' ?>">
                        <?= $this->AspitFood->text('priceSetting_now_old', 10, ['id' => 'priceSetting_now_old', 'class' => 'numeric-10', 'val' => number_format_trim_zero($settingList['旧_価格設定'], 3)]); ?>
                        <span id="priceSetting_now_old_suffix"></span>
                    </td>
                    <td class="priceSetting_now_old_label <?= $requestData['baseDate'] < $settingList['新_開始日'] ? 'display-none' : '' ?>">
                        <?= number_format_trim_zero($settingList['旧_価格設定'], 3) ?>
                    </td>
                    <td class="priceSetting_now_new_input <?= $requestData['baseDate'] < $settingList['新_開始日'] ? '' : 'display-none' ?>">
                        <?= $this->AspitFood->text('priceSetting_now_new', 10, ['id' => 'priceSetting_now_new', 'class' => 'numeric-10', 'val' => number_format_trim_zero($settingList['新_価格設定'], 3)]); ?>
                        <span id="priceSetting_now_new_suffix"></span>
                    </td>
                    <td class="priceSetting_now_new_label <?= $requestData['baseDate'] < $settingList['新_開始日'] ? 'display-none' : '' ?>">
                        <?= number_format_trim_zero($settingList['新_価格設定'], 3) ?>
                    </td>
                </tr>
                </tbody>
                <tbody
                    class="tableItem3 <?= $settingList['hasOldSetting'] && ($requestData['baseDate'] >= $settingList['新_開始日']) ? '' : 'display-none' ?>">
                <tr>
                    <td rowspan="2" class="criteria-cell-label"></td>
                    <td colspan="2" class="criteria-cell-label data-header">新設定</td>
                </tr>
                <tr>
                    <td class="criteria-cell-label data-header-meisai">店舗価格情報</td>
                    <td class="criteria-cell-label data-header-meisai">新店舗価格情報</td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">予約日</td>
                    <td></td>
                    <td>
                        <?= $this->AspitFood->nengappi('reserveDate_new', $settingList['minYear'], $settingList['maxYear'], $settingList['nengappi'], ['unlimitedYear' => true]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">設定区分</td>
                    <td>
                        <?php if ($settingList['hasNewSetting']): ?>
                            <?= $settingList['新_設定区分'] ?>
                        <?php else: ?>
                            <?= $settingList['旧_設定区分'] ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->select('settingKubun_new_new', ['0' => 'UP率(%)', '1' => 'UP額', '2' => '金額'], ['class' => 'width-full settingKubunSelect', 'val' => 0]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">価格設定</td>
                    <td>
                        <?php if ($settingList['hasNewSetting']): ?>
                            <?= number_format_trim_zero($settingList['新_価格設定'], 3) ?>
                        <?php else: ?>
                            <?= number_format_trim_zero($settingList['旧_価格設定'], 3) ?>
                        <?php endif; ?>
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
                     data-base-date="<?= $requestData['baseDate'] ?>"
                     data-update-mode="<?= $defaultUpdateMode ?>"
                     data-has-old-setting="<?= h($settingList['hasOldSetting']) ?>"
                     data-has-new-setting="<?= h($settingList['hasNewSetting']) ?>"
                     data-shiiresaki-code="<?= h($requestData['shiiresakiCode']) ?>"
                     data-fc-owner-code="<?= h($requestData['fcOwnerCode']) ?>"
                     data-tenpo-code="<?= h($requestData['tenpoCode']) ?>"
                     data-daibunrui-code="<?= h($requestData['daibunruiCode']) ?>"
                     data-shokuzai-code="<?= h($requestData['shokuzaiCode']) ?>"
                     data-tani-code="<?= h($requestData['taniCode']) ?>"
                     data-handing-start="<?= h($requestData['handingStart']) ?>"
                >
                    更新
                </div>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerInsert" value="<?= h($resultCode) ?>"/>
