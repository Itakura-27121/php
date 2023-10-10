<?php
//インポート
use App\Common\Enum\UserType;
use App\Controller\Food\Safety\Item\Fmf020Define;
use App\Controller\Food\Safety\Item\Fmf020FdbData;
use App\View\AspitFoodView;

/**
 * 「商品情報登録」の確認／完了／承認画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var Fmf020FdbData $fdbShohin
 * @var Fmf020FdbData $fdbItf
 * @var Fmf020FdbData $fdbUchiwake
 * @var Fmf020FdbData $fdbImage
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 */
?>
<div id="criteriaHeaderArea_loadData">
    <?php if ($requestData['viewType'] === Fmf020Define::VIEW_TYPE_RECONFIRM): ?>
        <div class="flexbox-center">
            <span class="notice-message">
                以下の内容で登録します。<br>
                入力内容をご確認ください。<br>
                入力に誤りが無ければ「登録」ボタンを押してください。<br>
                修正を行う場合は、「入力内容の修正」ボタンを押してください。
            </span>
        </div>
    <?php elseif ($requestData['viewType'] === Fmf020Define::VIEW_TYPE_CONFIRM): ?>
        <div class="flexbox-center">
            <span class="notice-message">修正を行う場合は、以下の「入力内容の修正」ボタンを押してください。</span>
        </div>
        <div class="flexbox-center">
            <div id="actionLoadDataUpdate" class="request-action-button text-button">
                内容を修正する
            </div>
        </div>
    <?php elseif ($requestData['viewType'] === Fmf020Define::VIEW_TYPE_SHONIN): ?>
        <div class="flexbox-center">
            <span class="notice-message">
                各タブの内容を確認してください。<br>
                すべて確認が完了したら、「承認」ボタンを押してください。<br>
                承認不可の場合は「却下」ボタンを押してください。
            </span>
        </div>
    <?php elseif ($requestData['viewType'] === Fmf020Define::VIEW_TYPE_COMPLETE): ?>
        <div class="flexbox-center">
            <span class="notice-message">登録が完了しました。</span>
        </div>
        <div class="flexbox-center">
            <div id="actionLoadDataUpdate" class="normal-button text-button base-color-button">登録内容の確認</div>
            <?php if ($this->getAspitSession()->workUserType() === UserType::HONBU || $this->getAspitSession()->workUserType() === UserType::TENPO): ?>
                <div id="actionOpenWindowTmf210" class="normal-button text-button base-color-button">商品情報の関連付けを行う</div>
            <?php endif; ?>
            <?php if ($this->getAspitSession()->workUserType() === UserType::SHIIRE): ?>
                <div id="actionOpenWindowTmf430" class="normal-button text-button base-color-button">商品情報の関連付けを行う</div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php /* ▼▼▼ 固定項目 ▼▼▼ */ ?>
<div id="criteriaFixedArea_loadData">
    <?php /* ★商品情報の領域・ココカラ */ ?>
    <table id="criteriaFixedTable_shohin" class="criteria-table display-none">
        <tr class="category-group-header">
            <td class="criteria-cell-label table-cell-center" colspan="2">
                <?= h($fdbShohin->getFixedHeaderTitle()) ?>
            </td>
        </tr>
        <?php foreach ($fdbShohin->getFixedColumnList() as $item): ?>
            <tr class="category-group-column">
                <td class="criteria-cell-label <?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'] > '' ? 'description' : '') ?>">
                    <?= h($item['項目名']); ?>
                    <input type="hidden" class="id" value="description_category">
                    <input type="hidden" class="title" value="<?= h($item['項目名']) ?>">
                    <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                    <?php //表示項目絞り込み用のhidden ?>
                    <?= Fmf020Define::getHiddenAsFilterColumns($item, true); ?>
                </td>
                <td>
                    <?php // TODO M_ or WM_ から取得 ?>
                    <span><?= lfToBr(h($fdbShohin->getDataLabel($item))) ?></span>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
    <?php /* ★商品情報の領域・ココマデ */ ?>

    <?php /* ★ITF情報の領域・ココカラ */ ?>
    <table id="criteriaFixedTable_itf" class="criteria-table display-none">
        <tr class="category-group-header">
            <td class="criteria-cell-label table-cell-center" colspan="2">
                <?= h($fdbItf->getFixedHeaderTitle()) ?>
            </td>
        </tr>
        <?php foreach ($fdbItf->getFixedColumnList() as $item): ?>
            <tr class="category-group-column">
                <td class="criteria-cell-label <?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'] > '' ? 'description' : '') ?>">
                    <?= h($item['項目名']); ?>
                    <input type="hidden" class="id" value="description_category">
                    <input type="hidden" class="title" value="<?= h($item['項目名']) ?>">
                    <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                    <?php //表示項目絞り込み用のhidden ?>
                    <?= Fmf020Define::getHiddenAsFilterColumns($item, true); ?>
                </td>
                <td>
                    <?php // TODO M_ or WM_ から取得 ?>
                    <span><?= lfToBr(h($fdbItf->getDataLabel($item))) ?></span>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
    <?php /* ★ITF情報の領域・ココマデ */ ?>

    <?php /* ★内訳情報の領域・ココカラ */ ?>
    <table id="criteriaFixedTable_uchiwake" class="criteria-table display-none">
        <tr class="category-group-header">
            <td class="criteria-cell-label table-cell-center" colspan="2">
                <?= h($fdbUchiwake->getFixedHeaderTitle()) ?>
            </td>
        </tr>
        <?php foreach ($fdbUchiwake->getFixedColumnList() as $item): ?>
            <tr class="category-group-column">
                <td class="criteria-cell-label <?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'] > '' ? 'description' : '') ?>">
                    <?= h($item['項目名']); ?>
                    <input type="hidden" class="id" value="description_category">
                    <input type="hidden" class="title" value="<?= h($item['項目名']) ?>">
                    <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                    <?php //表示項目絞り込み用のhidden ?>
                    <?= Fmf020Define::getHiddenAsFilterColumns($item, true); ?>
                </td>
                <td>
                    <?php // TODO 内訳商品のメーカープライベートコード　はカンマ区切り？ ?>
                    <?php // TODO M_ or WM_ から取得 ?>
                    <span><?= lfToBr(h($fdbUchiwake->getDataLabel($item))) ?></span>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
    <?php /* ★内訳情報の領域・ココマデ */ ?>

    <?php /* ★画像・添付ファイル情報の領域・ココカラ */ ?>
    <table id="criteriaFixedTable_image" class="criteria-table display-none">
        <tr class="category-group-header">
            <td class="criteria-cell-label table-cell-center" colspan="2">
                <?= h($fdbImage->getFixedHeaderTitle()) ?>
            </td>
        </tr>
        <?php foreach ($fdbImage->getFixedColumnList() as $item): ?>
            <tr class="category-group-column">
                <td class="criteria-cell-label <?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'] > '' ? 'description' : '') ?>">
                    <?= h($item['項目名']); ?>
                    <input type="hidden" class="id" value="description_category">
                    <input type="hidden" class="title" value="<?= h($item['項目名']) ?>">
                    <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                    <?php //表示項目絞り込み用のhidden ?>
                    <?= Fmf020Define::getHiddenAsFilterColumns($item, true); ?>
                </td>
                <td>
                    <?php // TODO M_ or WM_ から取得 ?>
                    <span><?= lfToBr(h($fdbImage->getDataLabel($item))) ?></span>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
    <?php /* ★画像・添付ファイル情報の領域・ココマデ */ ?>

    <table id="criteriaFixedTable" class="criteria-table">
        <?php //TODO: 承認機能を利用する場合のみ表示する。 ?>
        <tr>
            <td class="criteria-cell-label table-cell-center" colspan="2">
                承認情報
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                承認ルート
            </td>
            <td>
                <span><?= h($requestData['shoninRoute']) ?></span>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label table-cell-center" colspan="2">
                表示項目の絞り込み
            </td>
        </tr>
        <tr>
            <td colspan="2">
                <div class="flexbox-flex-start">
                    <div id="actionCheckAllFilter" class="toggle-checkbox-button text-button normal-color-button">全選択</div>
                    <div id="actionUncheckAllFilter" class="toggle-checkbox-button text-button normal-color-button">全選択解除</div>
                    <div id="actionFilterColumns" class="toggle-checkbox-button text-button base-color-button">選択した内容で表示項目を絞り込む</div>
                </div>
                <div id="filterColumnsContent">
                    <div class="flexbox-flex-start">
                        <label>
                            <?= $this->AspitFood->checkbox('checkFilter_gyomuBase',
                                ['value' => Fmf020Define::FILTER_GYOMU_BASE, 'checked' => $requestData['checkFilter_gyomuBase']]); ?>
                            業務用商品（基本）
                        </label>
                        <label>
                            <?= $this->AspitFood->checkbox('checkFilter_gyomuQuality',
                                ['value' => Fmf020Define::FILTER_GYOMU_QUALITY, 'checked' => $requestData['checkFilter_gyomuQuality']]); ?>
                            業務用商品（品質）
                        </label>
                        <label>
                            <?= $this->AspitFood->checkbox('checkFilter_homeBase',
                                ['value' => Fmf020Define::FILTER_HOME_BASE, 'checked' => $requestData['checkFilter_homeBase']]); ?>
                            家庭用商品（基本）
                        </label>
                        <label>
                            <?= $this->AspitFood->checkbox('checkFilter_homeQuality',
                                ['value' => Fmf020Define::FILTER_HOME_QUALITY, 'checked' => $requestData['checkFilter_homeQuality']]); ?>
                            家庭用商品（品質）
                        </label>
                    </div>
                    <div class="flexbox-flex-start">
                        <label>
                            <?= $this->AspitFood->checkbox('checkFilter_liquorBase',
                                ['value' => Fmf020Define::FILTER_LIQUOR_BASE, 'checked' => $requestData['checkFilter_liquorBase']]); ?>
                            酒類（基本）
                        </label>
                        <label>
                            <?= $this->AspitFood->checkbox('checkFilter_required',
                                ['value' => Fmf020Define::FILTER_REQUIRED, 'checked' => $requestData['checkFilter_required']]); ?>
                            必須項目
                        </label>
                        <label>
                            <?= $this->AspitFood->checkbox('checkFilter_none',
                                ['value' => Fmf020Define::FILTER_NONE, 'checked' => $requestData['checkFilter_none']]); ?>
                            カテゴリーなし
                        </label>
                        <label>
                            <?= $this->AspitFood->checkbox('checkFilter_pits',
                                ['value' => Fmf020Define::FILTER_PITS, 'checked' => $requestData['checkFilter_pits']]); ?>
                            PITS標準項目
                        </label>
                    </div>
                </div>
            </td>
        </tr>
    </table>
</div>
<?php /* ▲▲▲ 固定項目 ▲▲▲ */ ?>

<?php /* ▼▼▼ タブ項目 ▼▼▼ */ ?>
<div id="tabArea_loadData" class="criteria-tab-area flexbox-flex-start">
    <div id="criteriaTab_shohin" class="criteria-tab-item criteria-tab-item-off" data-tab-type="shohin">
        <?= h($fdbShohin->getFixedHeaderTitle()) ?>
    </div>
    <div id="criteriaTab_itf" class="criteria-tab-item criteria-tab-item-off" data-tab-type="itf">
        <?= h($fdbItf->getFixedHeaderTitle()) ?>
    </div>
    <div id="criteriaTab_uchiwake" class="criteria-tab-item criteria-tab-item-off" data-tab-type="uchiwake">
        <?= h($fdbUchiwake->getFixedHeaderTitle()) ?>
    </div>
    <div id="criteriaTab_image" class="criteria-tab-item criteria-tab-item-off" data-tab-type="image">
        <?= h($fdbImage->getFixedHeaderTitle()) ?>
    </div>
    <div class="criteria-tab-after"></div>
</div>
<div id="criteriaTabArea_loadData">
    <?php /* ★商品情報の領域・ココカラ */ ?>
    <div id="criteriaTabContent_shohin" class="criteria-tab-content">
        <div class="criteria-tab-content-header">
            <?php if (count($fdbShohin->getCategoryList()) === 0): ?>
                <div class="flexbox-center">
                    <span>表示対象の項目が存在しません。</span>
                </div>
            <?php endif; ?>
        </div>
        <table id="criteriaTabTable_shohin" class="criteria-table">
            <?php foreach ($fdbShohin->getCategoryList() as $category): ?>
                <?php
                // グループヘッダタイトル
                $groupContents = $category['ｶﾃｺﾞﾘｰ名称'] ?: '';
                ?>
                <?php foreach ($fdbShohin->getTabColumnListByCategory($category['ｶﾃｺﾞﾘｰCD']) as $item): ?>
                    <?php if ($groupContents > ''): ?>
                        <tr class="category-group-header">
                            <td class="criteria-cell-label" colspan="2">
                                <div class="flexbox-space-between">
                                    <span><?= h($groupContents) ?></span>
                                    <div id="actionToggleCategory_<?= h($category['uniqueKey']) ?>" class="image-button"
                                         data-category="<?= h($category['uniqueKey']) ?>">
                                        <?= $this->AspitFood->toggleIcons("categoryToggleIcon_{$category['uniqueKey']}"); ?>
                                    </div>
                                </div>
                                <input type="hidden" class="category-unique-key" value="<?= h($category['uniqueKey']) ?>">
                            </td>
                        </tr>
                    <?php endif; ?>
                    <tr class="category-group-column category-group-<?= h($category['uniqueKey']) ?>">
                        <td class="criteria-cell-label <?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'] > '' ? 'description' : '') ?>">
                            <?= h($item['項目名']); ?>
                            <input type="hidden" class="id" value="description_category">
                            <input type="hidden" class="title" value="<?= h($item['項目名']) ?>">
                            <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                            <?php //表示項目絞り込み用のhidden ?>
                            <?= Fmf020Define::getHiddenAsFilterColumns($item); ?>
                        </td>
                        <td>
                            <?php if ($item['項目連番'] === '13'): //ＪＩＣＦＳコード（標準分類） ?>
                                <span><?= h($item['jicfsSingleCode']) ?></span>
                            <?php else: ?>
                                <?php // TODO M_ or WM_ から取得 ?>
                                <span><?= lfToBr(h($fdbShohin->getDataLabel($item))) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php
                    $groupContents = '';
                    ?>
                <?php endforeach; ?>
                <?php
                $groupContents = '';
                ?>
            <?php endforeach; ?>
        </table>
    </div>
    <?php /* ★商品情報の領域・ココマデ */ ?>

    <?php /* ★ITF情報の領域・ココカラ */ ?>
    <div id="criteriaTabContent_itf" class="criteria-tab-content display-none">
        <div class="criteria-tab-content-header">
            <?php if (count($fdbItf->getCategoryList()) === 0): ?>
                <div class="flexbox-center">
                    <span>表示対象の項目が存在しません。</span>
                </div>
            <?php endif; ?>
        </div>
        <table id="criteriaTabTable_itf" class="criteria-table">
            <?php foreach ($fdbItf->getCategoryList() as $category): ?>
                <?php
                // グループヘッダタイトル
                $groupContents = $category['ｶﾃｺﾞﾘｰ名称'] ?: '';
                ?>
                <?php foreach ($fdbItf->getTabColumnListByCategory($category['ｶﾃｺﾞﾘｰCD']) as $item): ?>
                    <?php if ($groupContents > ''): ?>
                        <tr class="category-group-header">
                            <td class="criteria-cell-label" colspan="2">
                                <div class="flexbox-space-between">
                                    <span><?= h($groupContents) ?></span>
                                    <div id="actionToggleCategory_<?= h($category['uniqueKey']) ?>" class="image-button"
                                         data-category="<?= h($category['uniqueKey']) ?>">
                                        <?= $this->AspitFood->toggleIcons("categoryToggleIcon_{$category['uniqueKey']}"); ?>
                                    </div>
                                </div>
                                <input type="hidden" class="category-unique-key" value="<?= h($category['uniqueKey']) ?>">
                            </td>
                        </tr>
                    <?php endif; ?>
                    <tr class="category-group-column category-group-<?= h($category['uniqueKey']) ?>">
                        <td class="criteria-cell-label <?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'] > '' ? 'description' : '') ?>">
                            <?= h($item['項目名']); ?>
                            <input type="hidden" class="id" value="description_category">
                            <input type="hidden" class="title" value="<?= h($item['項目名']) ?>">
                            <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                            <?php //表示項目絞り込み用のhidden ?>
                            <?= Fmf020Define::getHiddenAsFilterColumns($item); ?>
                        </td>
                        <td>
                            <?php // TODO M_ or WM_ から取得 ?>
                            <span><?= lfToBr(h($fdbItf->getDataLabel($item))) ?></span>
                        </td>
                    </tr>
                    <?php
                    $groupContents = '';
                    ?>
                <?php endforeach; ?>
                <?php
                $groupContents = '';
                ?>
            <?php endforeach; ?>
        </table>
    </div>
    <?php /* ★ITF情報の領域・ココマデ */ ?>

    <?php /* ★内訳情報の領域・ココカラ */ ?>
    <div id="criteriaTabContent_uchiwake" class="criteria-tab-content display-none">
        <div class="criteria-tab-content-header">
            <?php if (count($fdbUchiwake->getCategoryList()) === 0): ?>
                <div class="flexbox-center">
                    <span>表示対象の項目が存在しません。</span>
                </div>
            <?php endif; ?>
        </div>
        <table id="criteriaTabTable_uchiwake" class="criteria-table">
            <?php foreach ($fdbUchiwake->getCategoryList() as $category): ?>
                <?php
                // グループヘッダタイトル
                $groupContents = $category['ｶﾃｺﾞﾘｰ名称'] ?: '';
                ?>
                <?php foreach ($fdbUchiwake->getTabColumnListByCategory($category['ｶﾃｺﾞﾘｰCD']) as $item): ?>
                    <?php if ($groupContents > ''): ?>
                        <tr class="category-group-header">
                            <td class="criteria-cell-label" colspan="2">
                                <div class="flexbox-space-between">
                                    <span><?= h($groupContents) ?></span>
                                    <div id="actionToggleCategory_<?= h($category['uniqueKey']) ?>" class="image-button"
                                         data-category="<?= h($category['uniqueKey']) ?>">
                                        <?= $this->AspitFood->toggleIcons("categoryToggleIcon_{$category['uniqueKey']}"); ?>
                                    </div>
                                </div>
                                <input type="hidden" class="category-unique-key" value="<?= h($category['uniqueKey']) ?>">
                            </td>
                        </tr>
                    <?php endif; ?>
                    <tr class="category-group-column category-group-<?= h($category['uniqueKey']) ?>">
                        <td class="criteria-cell-label <?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'] > '' ? 'description' : '') ?>">
                            <?= h($item['項目名']); ?>
                            <input type="hidden" class="id" value="description_category">
                            <input type="hidden" class="title" value="<?= h($item['項目名']) ?>">
                            <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                            <?php //表示項目絞り込み用のhidden ?>
                            <?= Fmf020Define::getHiddenAsFilterColumns($item); ?>
                        </td>
                        <td>
                            <?php // TODO M_ or WM_ から取得 ?>
                            <span><?= lfToBr(h($fdbUchiwake->getDataLabel($item))) ?></span>
                        </td>
                    </tr>
                    <?php
                    $groupContents = '';
                    ?>
                <?php endforeach; ?>
                <?php
                $groupContents = '';
                ?>
            <?php endforeach; ?>
        </table>
    </div>
    <?php /* ★内訳情報の領域・ココマデ */ ?>

    <?php /* ★画像・添付ファイル情報の領域・ココカラ */ ?>
    <div id="criteriaTabContent_image" class="criteria-tab-content display-none">
        <div class="criteria-tab-content-header">
            <?php if (count($fdbImage->getCategoryList()) === 0): ?>
                <div class="flexbox-center">
                    <span>表示対象の項目が存在しません。</span>
                </div>
            <?php endif; ?>
        </div>
        <table id="criteriaTabTable_image" class="criteria-table">
            <?php foreach ($fdbImage->getCategoryList() as $category): ?>
                <?php
                // グループヘッダタイトル
                $groupContents = $category['ｶﾃｺﾞﾘｰ名称'] ?: '';
                $isExistImage = $fdbImage->isExistImage($category['ｶﾃｺﾞﾘｰCD']);
                ?>
                <?php foreach ($fdbImage->getTabColumnListByCategory($category['ｶﾃｺﾞﾘｰCD']) as $item): ?>
                    <?php if ($groupContents > ''): ?>
                        <tr class="category-group-header">
                            <td class="criteria-cell-label" colspan="2">
                                <div class="flexbox-space-between">
                                    <span><?= h($groupContents) ?></span>
                                    <div class="flexbox-flex-end">
                                        <div id="actionToggleCategory_<?= h($category['uniqueKey']) ?>"
                                             class="image-button <?= h($isExistImage ? '' : 'display-none') ?>"
                                             data-category="<?= h($category['uniqueKey']) ?>">
                                            <?= $this->AspitFood->toggleIcons("categoryToggleIcon_{$category['uniqueKey']}"); ?>
                                        </div>
                                    </div>
                                </div>
                                <input type="hidden" class="category-unique-key" value="<?= h($category['uniqueKey']) ?>">
                            </td>
                        </tr>
                        <tr class="category-group-<?= h($category['uniqueKey']) ?>">
                            <td class="criteria-cell-label">
                                画像ファイル
                            </td>
                            <td>
                                <?php //TODO : 画像は仮 ?>
                                <img src="../../img/Portal/common/透過ASPITロゴ.gif" alt="<?= h($groupContents) ?>">
                            </td>
                        </tr>
                    <?php endif; ?>
                    <tr class="category-group-column category-group-<?= h($category['uniqueKey']) ?>">
                        <td class="criteria-cell-label <?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'] > '' ? 'description' : '') ?>">
                            <?= h($item['項目名']); ?>
                            <input type="hidden" class="id" value="description_category">
                            <input type="hidden" class="title" value="<?= h($item['項目名']) ?>">
                            <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                            <?php //表示項目絞り込み用のhidden ?>
                            <?= Fmf020Define::getHiddenAsFilterColumns($item, true); ?>
                        </td>
                        <td>
                            <span><?= lfToBr(h($fdbImage->getDataLabel($item))) ?></span>
                        </td>
                    </tr>
                    <?php
                    $groupContents = '';
                    ?>
                <?php endforeach; ?>
                <?php
                $groupContents = '';
                ?>
            <?php endforeach; ?>
        </table>
    </div>
    <?php /* ★画像・添付ファイル情報の領域・ココマデ */ ?>
</div>
<?php /* ▲▲▲ タブ項目 ▲▲▲ */ ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'inputForm', 'type' => 'post', 'name' => 'inputForm']); ?>
<?php /* ▼▼▼ 引継ぎパラメータ ▼▼▼ */ ?>
<?php
/**
 * inputFormに含まれる名称かどうか判定
 *
 * TODO: 除外したいnameを精査
 *
 * @param string $name 名称
 * @return bool inputFormに含まれる名称の場合true
 */
$includeFormName = function (string $name) {
    //対象は、他のload_data_XXX.ctpと同じにすること
    $nameList = ['aspitDummy', 'checkShiire', 'checkKigyo'];
    if (in_array($name, $nameList)) {
        return true;
    }
    $prefixList = ['fdbInput_'];
    foreach ($prefixList as $prefix) {
        if (strpos($name, $prefix) === 0) {
            return true;
        }
    }
    return false;
};
?>
<?php foreach ($requestData as $name => $value): ?>
    <?php if (!$includeFormName($name)): ?>
        <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
    <?php endif; ?>
<?php endforeach; ?>
<?php /* ▲▲▲ 引継ぎパラメータ ▲▲▲ */ ?>
<?= $this->AspitFood->formEnd(); ?>

<input type="hidden" id="resultCode_loadData" value="<?= h($resultCode) ?>"/>
