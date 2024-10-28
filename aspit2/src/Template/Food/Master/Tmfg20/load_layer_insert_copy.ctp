<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\PageLimit;
use App\View\AspitFoodView;

/**
 * 「店舗価格マスタ」の複写登録レイヤのCTPファイル。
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

<div id="layerContainer_loadLayerInsertCopy">
    <div class="flexbox-space-between">
        <div class="title-main">複写登録</div>
        <div>
            <div id="actionCloseLayer_loadLayerInsertCopy" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerInsertCopy" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerInsertCopy" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerInsertCopy', 'type' => 'post']); ?>
        <div id="detailArea_loadLayerInsertCopy">
            <?php /*複写元 ▼▼▼*/ ?>
            <table id="criteriaTable_loadLayerInsertCopy_from" class="criteria-table">
                <tbody>
                <tr>
                    <td colspan="3" class="criteria-cell-label">■複写元</td>
                </tr>
                <?php if ($requestData['priceSettingTani'] < '3'): ?>
                    <tr>
                        <td colspan="2" class="criteria-cell-label header-copy-from">FCｵｰﾅｰ名</td>
                        <td><?= h($settingList['FCｵｰﾅｰ企業名']) ?></td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td colspan="2" class="criteria-cell-label header-copy-from">店舗名</td>
                        <td><?= h($settingList['店舗名称']) ?></td>
                    </tr>
                <?php endif; ?>
                <tr>
                    <td colspan="2" class="criteria-cell-label">
                        <span class="description">
                            現行仕入先登録件数
                            <input type="hidden" class="id" value="description_shiiresakiCount">
                        </span>
                    </td>
                    <td><?= h($settingList['現行仕入先登録件数']) ?></td>
                </tr>
                <tr>
                    <td rowspan="2" class="criteria-cell-label"></td>
                    <td class="criteria-cell-label">
                        <span class="description">
                            　＋　大分類
                            <input type="hidden" class="id" value="description_shiiresaki_daibunruiCount">
                        </span>
                    </td>
                    <td><?= h($settingList['現行仕入先大分類登録件数']) ?></td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        <span class="description">
                            　＋　食材
                            <input type="hidden" class="id" value="description_shiiresaki_shokuzaiCount">
                        </span>
                    </td>
                    <td><?= h($settingList['現行仕入先食材登録件数']) ?></td>
                </tr>
                <tr>
                    <td colspan="2" class="criteria-cell-label">
                        <span class="description">
                            現行大分類登録件数
                            <input type="hidden" class="id" value="description_daibunruiCount">
                        </span>
                    </td>
                    <td><?= h($settingList['現行大分類登録件数']) ?></td>
                </tr>
                <tr>
                    <td colspan="2" class="criteria-cell-label">
                        <span class="description">
                            現行食材登録件数
                            <input type="hidden" class="id" value="description_shokuzaiCount">
                        </span>
                    </td>
                    <td><?= h($settingList['現行食材登録件数']) ?></td>
                </tr>
                </tbody>
            </table>
            <?php /*検索条件 ▼▼▼*/ ?>
            <div class="flexbox-flex-end">
                <div>
                    <div id="actionToggleCriteriaCopy" class="toggle-criteria-button text-button">
                        <span id="actionToggleCriteriaTextCopy">検索条件を閉じる</span>
                        <span id="actionToggleCriteriaSymbolCopy" class="toggle-symbol">▲</span>
                    </div>
                </div>
            </div>
            <div class="criteria-none-tab-area">
                <div id="actionResetCriteriaCopy" class="reset-criteria-button text-button">
                    <?= $this->AspitFood->resetIcon(); ?>入力リセット
                </div>
            </div>
            <table id="criteriaTable_loadLayerInsertCopy_search" class="criteria-table">
                <tbody>
                <tr>
                    <td colspan="3" class="criteria-cell-label">検索条件</td>
                </tr>
                </tbody>
                <tbody id="criteriaAreaCopy">
                <tr>
                    <td class=" criteria-cell-label">表示件数</td>
                    <td class="cell-criteria-field">
                        <?= $this->AspitFood->numberselect('pageLimitCopy', PageLimit::getValueList(), ['val' => 10]); ?>
                        件
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">複写設定単位</td>
                    <td><?= $this->AspitFood->radio('copySettingTani', [1 => 'FC', 2 => '店舗'], ['val' => 1]); ?></td>
                </tr>
                <tr id="fcOwnerSelectAreaCopy">
                    <td class="criteria-cell-label header-copy-search" id="idFcOwnerCopy">
                        <label for="fcOwnerCopy">FCｵｰﾅｰ名</label>
                    </td>
                    <td>
                        <select name="fcOwnerCopy[]" id="fcOwnerCopy" class="width-full" multiple="multiple">
                        </select>
                    </td>
                </tr>
                <tr id="tenpoSelectAreaCopy">
                    <td class="criteria-cell-label header-copy-search">店舗名</td>
                    <td>
                        <select name="tenpoCopy[]" id="tenpoCopy" class="width-full" multiple="multiple">
                        </select>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">価格設定</td>
                    <td><?= $this->AspitFood->radio('priceSettingExists_copy', ExistsFilter::getList(), ['val' => ExistsFilter::ALL]); ?></td>
                </tr>
                </tbody>
            </table>
            <div id="requestAdditionFlexContainerCopy" class="flexbox-space-between">
                <div id="requestAdditionFlexLeft"></div>
                <div id="actionSearchCopy" class="request-action-button text-button"
                     data-handing-end="<?= h($requestData['handingEnd']) ?>"
                     data-price-setting-tani="<?= h($requestData['priceSettingTani']) ?>"
                    <?php if ($requestData['priceSettingTani'] < '3'): ?>
                        data-copy-moto-code="<?= h($requestData['fcOwner'][0]) ?>"
                    <?php else: ?>
                        data-copy-moto-code="<?= h($requestData['tenpo'][0]) ?>"
                    <?php endif; ?>
                >
                    検索
                </div>
                <div id="requestAdditionFlexRight"></div>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerInsertCopy" value="<?= h($resultCode) ?>"/>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer_actionSearchCopy" class="display-none">
    <div class="flexbox-center">
        <span id="messageText_actionSearchCopy" class="notice-message"></span>
    </div>
</div>
<div id="resultContainerCopy">
</div>
