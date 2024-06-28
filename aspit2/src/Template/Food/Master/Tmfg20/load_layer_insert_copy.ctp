<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\View\AspitFoodView;

/**
 * 「店舗価格マスタ」の複写登録レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $settingList
 * @version  Rev 24.5.24  V2A9-984 店舗価格マスタの機能追加（s-1291） 新規作成 by 川上
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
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
            <?php /*TODO 複写元 ▼▼▼*/ ?>
            <table id="criteriaTable_loadLayerInsertCopy_from" class="criteria-table">
                <tbody>
                <tr>
                    <td colspan="3" class="criteria-cell-label">■複写元</td>
                </tr>
                <tr>
                    <td colspan="2" class="criteria-cell-label">店舗名</td>
                    <td>てんぽめい</td>
                </tr>
                <tr>
                    <td colspan="2" class="criteria-cell-label">現行仕入先登録件数</td>
                    <td>0（登録件数）</td>
                </tr>
                <tr>
                    <td rowspan="2" class="criteria-cell-label"></td>
                    <td class="criteria-cell-label">　＋　大分類</td>
                    <td>0（登録件数）</td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">　＋　食材</td>
                    <td>0（登録件数）</td>
                </tr>
                <tr>
                    <td colspan="2" class="criteria-cell-label">現行大分類登録件数</td>
                    <td>0（登録件数）</td>
                </tr>
                <tr>
                    <td colspan="2" class="criteria-cell-label">現行食材登録件数</td>
                    <td>0（登録件数）</td>
                </tr>
                </tbody>
            </table>
            <?php /*TODO 検索条件 ▼▼▼*/ ?>
            <table id="criteriaTable_loadLayerInsertCopy_search" class="criteria-table">
                <tbody>
                <tr>
                    <td colspan="2" class="criteria-cell-label">
                        検索条件
                        <div class="toggle-criteria-button text-button">検索</div>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">表示件数</td>
                    <td >セレクトボックス</td>
<!--                    <div id="paginationArea_loadLayerCopy" class="flexbox-flex-start">-->
<!--                        <div class="flexbox-space-between width-full">-->
<!--                            --><?php //= $this->AspitPaginator->create($pagingData, 'loadLayerCopy_'); ?>
<!--                        </div>-->
<!--                    </div>-->
                </tr>
                <tr>
                    <td class="criteria-cell-label">複写設定単位</td>
                    <td><?= $this->AspitFood->radio('copySettingTani', [1 => 'FC', 2 => '店舗'], ['val' => 1]); ?></td>
                </tr>
                <tr>
                    <td class="criteria-cell-label-search" id="idFcOwnerCopy">
                        <label for="fcOwnerCopy">FCｵｰﾅｰ名</label>
                    </td>
                    <td>
                        <select name="fcOwnerCopy" id="fcOwnerCopy" class="width-full">
                            <option>選択なし</option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">店舗名</td>
                    <td>セレクトボックス　選択無しあり、複写元なし</td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">価格設定</td>
                    <td><?= $this->AspitFood->radio('priceSettingExists_copy', ExistsFilter::getList(), ['val' => ExistsFilter::ALL]); ?></td>
                </tr>
                </tbody>
            </table>
            <div class="criteria-none-tab-area">
                <div id="actionResetCriteria" class="reset-criteria-button text-button">
                    <?= $this->AspitFood->resetIcon(); ?>入力リセット
                </div>
            </div>
            <?php /*TODO 複写先 ▼▼▼*/ ?>
            <table id="criteriaTable_loadLayerInsertCopy_to" class="criteria-table">
                <tbody>
                <tr>
                    <td colspan="7" class="criteria-cell-label">■複写先
                        <div class="toggle-checkbox-button text-button">全選択</div>
                        <div class="toggle-checkbox-button text-button">全選択解除</div>
                    </td>
                </tr>
                <tr>
                    <td rowspan="2" class="criteria-cell-label">店舗名</td>
                    <td colspan="3" class="criteria-cell-label">現行仕入先登録件数</td>
                    <td rowspan="2" class="criteria-cell-label">現行大分類登録件数</td>
                    <td rowspan="2" class="criteria-cell-label">現行食材登録件数</td>
                    <td rowspan="2" class="criteria-cell-label">選択</td>
                </tr>
                <tr>
                    <td class="criteria-cell-label"></td>
                    <td class="criteria-cell-label">＋ 大分類</td>
                    <td class="criteria-cell-label">＋ 食材</td>
                </tr>
                <tr>
                    <td>てんぽめい</td>
                    <td>0（件数）</td>
                    <td>0（件数）</td>
                    <td>0（件数）</td>
                    <td>0（件数）</td>
                    <td>0（件数）</td>
                    <td>
                        <?= $this->AspitFood->checkbox('copyFlag_', ['class' => 'copy', 'checked' => false]); ?>
                    </td>
                </tr>
                </tbody>
            </table>
            <div class="flexbox-flex-end">
                <div class="text-button command-important command-button" id="actionInsert_loadLayerInsertCopy">
                    登録
                </div>
            </div>
        </div>
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerInsertCopy" value="<?= h($resultCode) ?>"/>
