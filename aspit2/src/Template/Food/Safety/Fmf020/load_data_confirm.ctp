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
 * @var string        $resultMessage
 * @var array         $requestData
 * @var Fmf020FdbData $fdbShohin
 * @var Fmf020FdbData $fdbItf
 * @var Fmf020FdbData $fdbUchiwake
 * @var Fmf020FdbData $fdbImage
 * @var array         $itfCodeList
 * @var array         $uchiwakeCodeList
 * @var array         $shoninRouteCodeList
 * @var string        $latestRejectReason
 * @var boolean       $shouldShowPbCompleteAlert
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 * @version  Rev 25.11.6  V2A9-1265 食の安心PBメーカーの機能強化（s-1442） by 中間
 * @version  Rev 25.11.19 V2A9-1265 食の安心PBメーカーの機能強化（s-1442） by 高柳
 */

?>

<?php if ($resultCode === CODE_SUCCESSFUL): ?>
    <?php if ($latestRejectReason): ?>
        <div id="rejectMessageContainer_loadData">
            <div class="flexbox-center">
                <span class="notice-message">却下された商品です。</span>
            </div>
        </div>
    <?php endif; ?>
    <div id="messageContainer_loadData">
        <div class="flexbox-center">
            <span class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
        </div>
        <?php if (isset($shouldShowPbCompleteAlert) && $shouldShowPbCompleteAlert): ?>
            <div class="flexbox-center">
            <span class="notice-message-pb-only">
                このまま作業を続ける場合は 「商品情報承認一覧」 に進み、承認作業へ進んでください。<br/>
                <span class="link-text" data-key="">商品情報承認一覧</span><br/>
                承認者様が異なる場合は別途ログオンいただき、 「商品情報承認一覧」 から承認いただいてください。
            </span>
            </div>
        <?php endif; ?>
    </div>
    <div id="criteriaHeaderArea_loadData">
        <?php if ($requestData['viewType'] === Fmf020Define::VIEW_TYPE_REFER && $requestData['mode'] === Fmf020Define::MODE_NORMAL): ?>
            <div class="flexbox-center">
                <div id="actionLoadDataUpdate" class="request-action-button text-button">
                    内容を修正する
                </div>
            </div>
        <?php elseif ($requestData['viewType'] === Fmf020Define::VIEW_TYPE_COMPLETE): ?>
            <div class="flexbox-center">
                <?php if ($requestData['command'] === 'temporary'): ?>
                    <div id="actionLoadDataTempList" class="normal-button text-button base-color-button">一時保存情報を確認</div>
                <?php elseif ($requestData['isUpdate']): ?>
                    <div id="actionLoadDataRefer" class="normal-button text-button base-color-button">登録内容の確認</div>
                    <?php if ($this->getAspitSession()->workUserType() === UserType::SHIIRE): ?>
                        <div id="actionOpenWindowTmf210" class="normal-button text-button base-color-button">商品情報の関連付けを行う</div>
                    <?php endif; ?>
                    <?php /* 企業食材マスタから遷移してきた場合、商品情報の関連付けを行うボタン非表示 */ ?>
                    <?php if ($this->getAspitSession()->workUserType() === UserType::HONBU && $requestData['shiiresakiShokuzaiCode'] === ''): ?>
                        <div id="actionOpenWindowTmf430" class="normal-button text-button base-color-button">商品情報の関連付けを行う</div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($latestRejectReason): ?>
        <div id="rejectReasonArea_loadData">
            <table id="rejectReasonTable_loadData" class="criteria-table">
                <tr>
                    <td class="criteria-cell-label">最終承認却下理由</td>
                    <td><?= lfToBr(h($latestRejectReason)) ?></td>
                </tr>
            </table>
        </div>
    <?php endif; ?>

    <?php if ($fdbShohin->isExistMaster()): ?>
        <div class="usage-guide-area">
            <label class="fdb-cell-different"></label>
            <span>：&nbsp;&nbsp; 承認待ちの変更内容</span>
            <label class="fdb-cell-master"></label>
            <span>：&nbsp;&nbsp; 現在の設定内容</span>
        </div>
    <?php endif; ?>

    <?= $this->AspitFood->formCreate(NULL, ['id' => 'inputForm', 'type' => 'post', 'name' => 'inputForm']); ?>
    <?php /* ▼▼▼ 固定項目 ▼▼▼ */ ?>
    <div id="criteriaFixedArea_loadData">
        <?php /* ★商品情報の領域・ココカラ */ ?>
        <table id="criteriaFixedTable_shohin" class="criteria-table display-none">
            <tr class="category-group-header">
                <td class="criteria-cell-label table-cell-center" colspan="<?= h($fdbShohin->getColspanOfCategory()) ?>">
                    <?= h($fdbShohin->getFixedHeaderTitle()) ?>
                </td>
            </tr>
            <?php foreach ($fdbShohin->getFixedColumnList() as $item): ?>
                <tr class="category-group-column">
                    <td class="criteria-cell-label <?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'] > '' ? 'description' : '') ?>">
                        <?= h($item['表示用項目名']); ?>
                        <input type="hidden" class="id" value="">
                        <input type="hidden" class="title" value="<?= h($item['表示用項目名']) ?>">
                        <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                        <?php //表示項目絞り込み用のhidden ?>
                        <?= Fmf020Define::getHiddenAsFilterColumns($item, true); ?>
                    </td>
                    <td class="<?= h($fdbShohin->getClassForDiffData($item)) ?> <?= h($fdbShohin->getClassForHideData($item)) ?>">
                        <div><?= $fdbShohin->getSpan($item) ?></div>
                    </td>
                    <?php if ($fdbShohin->isExistMaster()): ?>
                        <td class="fdb-cell-master">
                            <div><?= $fdbShohin->getSpan($item, '', true) ?></div>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
        </table>
        <?php /* ★商品情報の領域・ココマデ */ ?>

        <?php /* ★ITF情報の領域・ココカラ */ ?>
        <?php if ($fdbItf->isShowFdbData()): ?>
            <table id="criteriaFixedTable_itf" class="criteria-table display-none">
                <tr class="category-group-header">
                    <td class="criteria-cell-label table-cell-center" colspan="<?= h($fdbItf->getColspanOfCategory()) ?>">
                        <?= h($fdbItf->getFixedHeaderTitle()) ?>
                    </td>
                </tr>
                <?php foreach ($fdbItf->getFixedColumnList() as $item): ?>
                    <tr class="category-group-column">
                        <td class="criteria-cell-label <?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'] > '' ? 'description' : '') ?>">
                            <?= h($item['表示用項目名']); ?>
                            <input type="hidden" class="id" value="">
                            <input type="hidden" class="title" value="<?= h($item['表示用項目名']) ?>">
                            <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                            <?php //表示項目絞り込み用のhidden ?>
                            <?= Fmf020Define::getHiddenAsFilterColumns($item, true); ?>
                        </td>
                        <?php if ($item['項目連番'] === '1' && count($itfCodeList) > 1): ?>
                            <?php /* ITFコード：セレクト表示 */ ?>
                            <td>
                                <div><?= $this->AspitFood->select('itfCodeList', $itfCodeList) ?></div>
                            </td>
                        <?php else: ?>
                            <?php /* 通常：単一ラベル表示 */ ?>
                            <td class="<?= h($fdbItf->getClassForDiffData($item)) ?> <?= h($fdbItf->getClassForHideData($item)) ?>">
                                <div><?= $fdbItf->getSpan($item) ?></div>
                            </td>
                        <?php endif; ?>
                        <?php if ($fdbItf->isExistMaster()): ?>
                            <td class="fdb-cell-master">
                                <div><?= $fdbItf->getSpan($item, '', true) ?></div>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
        <?php /* ★ITF情報の領域・ココマデ */ ?>

        <?php /* ★内訳情報の領域・ココカラ */ ?>
        <?php if ($fdbUchiwake->isShowFdbData()): ?>
            <table id="criteriaFixedTable_uchiwake" class="criteria-table display-none">
                <tr class="category-group-header">
                    <td class="criteria-cell-label table-cell-center" colspan="<?= h($fdbUchiwake->getColspanOfCategory()) ?>">
                        <?= h($fdbUchiwake->getFixedHeaderTitle()) ?>
                    </td>
                </tr>
                <?php foreach ($fdbUchiwake->getFixedColumnList() as $item): ?>
                    <tr class="category-group-column">
                        <td class="criteria-cell-label <?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'] > '' ? 'description' : '') ?>">
                            <?= h($item['表示用項目名']); ?>
                            <input type="hidden" class="id" value="">
                            <input type="hidden" class="title" value="<?= h($item['表示用項目名']) ?>">
                            <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                            <?php //表示項目絞り込み用のhidden ?>
                            <?= Fmf020Define::getHiddenAsFilterColumns($item, true); ?>
                        </td>
                        <?php if ($item['項目連番'] === '5' && count($uchiwakeCodeList) > 1): ?>
                            <?php /* 内訳商品のメーカープライベートコード：セレクト表示 */ ?>
                            <td>
                                <div><?= $this->AspitFood->select('uchiwakeCodeList', $uchiwakeCodeList) ?></div>
                            </td>
                        <?php else: ?>
                            <?php /* 通常：単一ラベル表示 */ ?>
                            <td class="<?= h($fdbUchiwake->getClassForDiffData($item)) ?> <?= h($fdbUchiwake->getClassForHideData($item)) ?>">
                                <div><?= $fdbUchiwake->getSpan($item) ?></div>
                            </td>
                        <?php endif; ?>
                        <?php if ($fdbUchiwake->isExistMaster()): ?>
                            <td class="fdb-cell-master">
                                <div><?= $fdbUchiwake->getSpan($item, '', true) ?></div>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
        <?php /* ★内訳情報の領域・ココマデ */ ?>

        <?php /* ★画像・添付ファイル情報の領域・ココカラ */ ?>
        <?php if ($fdbImage->isShowFdbData()): ?>
            <table id="criteriaFixedTable_image" class="criteria-table display-none">
                <tr class="category-group-header">
                    <td class="criteria-cell-label table-cell-center" colspan="<?= h($fdbImage->getColspanOfCategory()) ?>">
                        <?= h($fdbImage->getFixedHeaderTitle()) ?>
                    </td>
                </tr>
                <?php foreach ($fdbImage->getFixedColumnList() as $item): ?>
                    <tr class="category-group-column">
                        <td class="criteria-cell-label <?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'] > '' ? 'description' : '') ?>">
                            <?= h($item['表示用項目名']); ?>
                            <input type="hidden" class="id" value="">
                            <input type="hidden" class="title" value="<?= h($item['表示用項目名']) ?>">
                            <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                            <?php //表示項目絞り込み用のhidden ?>
                            <?= Fmf020Define::getHiddenAsFilterColumns($item, true); ?>
                        </td>
                        <td class="<?= h($fdbImage->getClassForDiffData($item)) ?> <?= h($fdbImage->getClassForHideData($item)) ?>">
                            <?php /* 通常：単一ラベル表示 */ ?>
                            <div><?= $fdbImage->getSpan($item) ?></div>
                        </td>
                        <?php if ($fdbImage->isExistMaster()): ?>
                            <td class="fdb-cell-master">
                                <div><?= $fdbImage->getSpan($item, '', true) ?></div>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
        <?php /* ★画像・添付ファイル情報の領域・ココマデ */ ?>

        <?php if (Fmf020Define::isShowShoninRoute($requestData['viewType'], $requestData['existShoninUseFlg'])): ?>
            <table id="shoninRouteTable" class="criteria-table">
                <tr>
                    <td class="criteria-cell-label table-cell-center" colspan="2">承認情報</td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">承認ルート</td>
                    <td>
                        <?php if ($requestData['shoninRouteCode'] > ''): ?>
                            <?= h($shoninRouteCodeList[$requestData['shoninRouteCode']]) ?>
                            <?= $this->AspitFood->hidden('shoninRouteCode', ['value' => $requestData['shoninRouteCode']]) ?>
                        <?php elseif (count($shoninRouteCodeList) > 1): ?>
                            <?= $this->AspitFood->select('shoninRouteCode', $shoninRouteCodeList); ?>
                        <?php else: ?>
                            <?= h(array_values($shoninRouteCodeList)[0]) ?>
                            <?= $this->AspitFood->hidden('shoninRouteCode', ['value' => array_keys($shoninRouteCodeList)[0]]) ?>
                        <?php endif; ?>
                    </td>
                </tr>
            </table>
        <?php endif; ?>

        <table id="filterColumnsTable" class="criteria-table">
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
                                <?= $this->AspitFood->checkbox('checkFilter_pits',
                                    ['value' => Fmf020Define::FILTER_PITS, 'checked' => $requestData['checkFilter_pits']]); ?>
                                PITS標準項目
                            </label>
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
                        </div>
                        <div class="flexbox-flex-start">
                            <label>
                                <?= $this->AspitFood->checkbox('checkFilter_homeQuality',
                                    ['value' => Fmf020Define::FILTER_HOME_QUALITY, 'checked' => $requestData['checkFilter_homeQuality']]); ?>
                                家庭用商品（品質）
                            </label>
                            <label>
                                <?= $this->AspitFood->checkbox('checkFilter_liquorBase',
                                    ['value' => Fmf020Define::FILTER_LIQUOR_BASE, 'checked' => $requestData['checkFilter_liquorBase']]); ?>
                                酒類（基本）
                            </label>
                            <label>
                                <?= $this->AspitFood->checkbox('checkFilter_required',
                                    ['value' => Fmf020Define::FILTER_REQUIRED, 'checked' => $requestData['checkFilter_required']]); ?>
                                自社設定必須項目
                            </label>
                            <label>
                                <?= $this->AspitFood->checkbox('checkFilter_none',
                                    ['value' => Fmf020Define::FILTER_NONE, 'checked' => $requestData['checkFilter_none']]); ?>
                                カテゴリーなし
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
        <div id="criteriaTab_pits" class="criteria-tab-item criteria-tab-item-off" data-tab-type="pits">
            PITS標準項目
        </div>
        <div id="criteriaTab_shohin" class="criteria-tab-item criteria-tab-item-off" data-tab-type="shohin">
            <?= h($fdbShohin->getFixedHeaderTitle()) ?>
        </div>
        <?php if ($fdbItf->isShowFdbData()): ?>
            <div id="criteriaTab_itf" class="criteria-tab-item criteria-tab-item-off" data-tab-type="itf">
                <?= h($fdbItf->getFixedHeaderTitle()) ?>
            </div>
        <?php endif; ?>
        <?php if ($fdbUchiwake->isShowFdbData()): ?>
            <div id="criteriaTab_uchiwake" class="criteria-tab-item criteria-tab-item-off" data-tab-type="uchiwake">
                <?= h($fdbUchiwake->getFixedHeaderTitle()) ?>
            </div>
        <?php endif; ?>
        <?php if ($fdbImage->isShowFdbData()): ?>
            <div id="criteriaTab_image" class="criteria-tab-item criteria-tab-item-off" data-tab-type="image">
                <?= h($fdbImage->getFixedHeaderTitle()) ?>
            </div>
        <?php endif; ?>
        <div class="criteria-tab-after"></div>
    </div>
    <div id="criteriaTabArea_loadData">
        <?php /* ★PITS標準項目の領域・ココカラ */ ?>
        <div id="criteriaTabContent_pits" class="criteria-tab-content">
            <div class="criteria-tab-content-header flexbox-space-between">
                <div class="usage-guide-area">
                    <label class="fdb-cell-pits"></label>
                    <span>：&nbsp;&nbsp; PITS標準項目</span>
                </div>
                <div></div>
            </div>
            <table id="criteriaTabTable_pits" class="criteria-table">
                <?php /* ※ 実装は商品情報タブ（ITF、画像）と同様 + 各要素のIDに 'fdbPits_' を付与する。 */ ?>
                <?php
                $idPrefix = 'fdbPits_';
                //・商品情報を基準にする
                $colspan = $fdbShohin->getColspanOfCategory();
                $isExistMaster = $fdbShohin->isExistMaster();
                ?>
                <?php /* ■ 商品情報のPITS標準項目・ココカラ */ ?>
                <?php foreach ($fdbShohin->getCategoryList() as $category): ?>
                    <?php
                    $categoryKey = $idPrefix . $category['categoryKey'];
                    // グループヘッダタイトル
                    $groupContents = $category['ｶﾃｺﾞﾘｰ名称'] ?: '';
                    ?>
                    <?php foreach ($fdbShohin->getTabColumnListByPits($category['ｶﾃｺﾞﾘｰCD']) as $item): ?>
                        <?php if ($groupContents > ''): ?>
                            <tr class="category-group-header category-group-<?= h($categoryKey) ?>">
                                <td class="criteria-cell-label table-cell-center" colspan="<?= h($colspan) ?>">
                                    <?= h($groupContents) ?>
                                    <div class="header-sticky-area">
                                        <div class="category-toggle-button image-button">
                                            <?= $this->AspitFood->toggleIcons("categoryToggleIcon_$categoryKey"); ?>
                                        </div>
                                    </div>
                                    <input type="hidden" class="category-unique-key" value="<?= h($categoryKey) ?>">
                                </td>
                            </tr>
                        <?php endif; ?>
                        <tr class="category-group-column category-group-<?= h($categoryKey) ?>">
                            <td class="<?= h($item['PITS標準項目'] ? 'criteria-cell-label-pits' : 'criteria-cell-label') ?> <?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'] > '' ? 'description' : '') ?>">
                                <?= h($item['表示用項目名']); ?>
                                <input type="hidden" class="id" value="">
                                <input type="hidden" class="title" value="<?= h($item['表示用項目名']) ?>">
                                <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                                <?php //表示項目絞り込み用のhidden ?>
                                <?= Fmf020Define::getHiddenAsFilterColumns($item); ?>
                            </td>
                            <td class="<?= h($fdbShohin->getClassForDiffData($item)) ?> <?= h($fdbShohin->getClassForHideData($item)) ?>">
                                <?php /* 通常：単一ラベル表示 */ ?>
                                <div><?= $fdbShohin->getSpan($item, $idPrefix) ?></div>
                            </td>
                            <?php if ($isExistMaster): ?>
                                <td class="fdb-cell-master">
                                    <div><?= $fdbShohin->getSpan($item, $idPrefix, true) ?></div>
                                </td>
                            <?php endif; ?>
                        </tr>
                        <?php
                        $groupContents = '';
                        ?>
                    <?php endforeach; ?>
                    <?php
                    $groupContents = '';
                    ?>
                <?php endforeach; ?>
                <?php /* ■ 商品情報のPITS標準項目・ココマデ */ ?>
                <?php /* ■ ITF情報のPITS標準項目・ココカラ */ ?>
                <?php if ($fdbItf->isShowFdbData()): ?>
                    <?php
                    $categoryKey = $idPrefix . '1_0';
                    ?>
                    <tr class="category-group-header category-group-<?= h($categoryKey) ?>">
                        <td class="criteria-cell-label table-cell-center" colspan="<?= h($colspan) ?>">
                            <?= h($fdbItf->getFixedHeaderTitle()) ?>
                            <div class="header-sticky-area">
                                <div class="category-toggle-button image-button">
                                    <?= $this->AspitFood->toggleIcons("categoryToggleIcon_$categoryKey"); ?>
                                </div>
                            </div>
                            <input type="hidden" class="category-unique-key" value="<?= h($categoryKey) ?>">
                        </td>
                    </tr>
                    <?php foreach ($fdbItf->getFixedColumnList() as $item): ?>
                        <?php if ($item['項目連番'] === '1'): //ITFコード ?>
                            <tr class="category-group-column category-group-<?= h($categoryKey) ?>">
                                <td class="criteria-cell-label-pits <?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'] > '' ? 'description' : '') ?>">
                                    <?= h($item['表示用項目名']); ?>
                                    <input type="hidden" class="id" value="">
                                    <input type="hidden" class="title" value="<?= h($item['表示用項目名']) ?>">
                                    <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                                    <?php //表示項目絞り込み用のhidden ?>
                                    <?= Fmf020Define::getHiddenAsFilterColumns($item, true); ?>
                                </td>
                                <?php if (count($itfCodeList) > 1): ?>
                                    <?php /* ITFコード：セレクト表示 */ ?>
                                    <td>
                                        <div><?= $this->AspitFood->select($idPrefix . 'itfCodeList', $itfCodeList) ?></div>
                                    </td>
                                <?php else: ?>
                                    <?php /* ITFコード：単一ラベル表示 */ ?>
                                    <td class="<?= h($fdbItf->getClassForDiffData($item)) ?> <?= h($fdbItf->getClassForHideData($item)) ?>">
                                        <div><?= $fdbItf->getSpan($item, $idPrefix) ?></div>
                                    </td>
                                <?php endif; ?>
                                <?php if ($isExistMaster): ?>
                                    <td class="fdb-cell-master">
                                        <div><?= $fdbItf->getSpan($item, $idPrefix, true) ?></div>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <?php foreach ($fdbItf->getCategoryList() as $category): ?>
                        <?php
                        $categoryKey = $idPrefix . $category['categoryKey'];
                        // グループヘッダタイトル
                        $groupContents = $category['ｶﾃｺﾞﾘｰ名称'] ?: '';
                        ?>
                        <?php foreach ($fdbItf->getTabColumnListByPits($category['ｶﾃｺﾞﾘｰCD']) as $item): ?>
                            <?php if ($groupContents > ''): ?>
                                <tr class="category-group-header category-group-<?= h($categoryKey) ?>">
                                    <td class="criteria-cell-label table-cell-center" colspan="<?= h($colspan) ?>">
                                        <?= h($groupContents) ?>
                                        <div class="header-sticky-area">
                                            <div class="category-toggle-button image-button">
                                                <?= $this->AspitFood->toggleIcons("categoryToggleIcon_$categoryKey"); ?>
                                            </div>
                                        </div>
                                        <input type="hidden" class="category-unique-key" value="<?= h($categoryKey) ?>">
                                    </td>
                                </tr>
                            <?php endif; ?>
                            <tr class="category-group-column category-group-<?= h($categoryKey) ?>">
                                <td class="<?= h($item['PITS標準項目'] ? 'criteria-cell-label-pits' : 'criteria-cell-label') ?> <?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'] > '' ? 'description' : '') ?>">
                                    <?= h($item['表示用項目名']); ?>
                                    <input type="hidden" class="id" value="">
                                    <input type="hidden" class="title" value="<?= h($item['表示用項目名']) ?>">
                                    <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                                    <?php //表示項目絞り込み用のhidden ?>
                                    <?= Fmf020Define::getHiddenAsFilterColumns($item); ?>
                                </td>
                                <td class="<?= h($fdbItf->getClassForDiffData($item)) ?> <?= h($fdbItf->getClassForHideData($item)) ?>">
                                    <?php /* 通常：単一ラベル表示 */ ?>
                                    <div><?= $fdbItf->getSpan($item, $idPrefix) ?></div>
                                </td>
                                <?php if ($isExistMaster): ?>
                                    <td class="fdb-cell-master">
                                        <div><?= $fdbItf->getSpan($item, $idPrefix, true) ?></div>
                                    </td>
                                <?php endif; ?>
                            </tr>
                            <?php
                            $groupContents = '';
                            ?>
                        <?php endforeach; ?>
                        <?php
                        $groupContents = '';
                        ?>
                    <?php endforeach; ?>
                <?php endif; ?>
                <?php /* ■ ITF情報のPITS標準項目・ココマデ */ ?>
                <?php /* ■ 画像情報のPITS標準項目・ココカラ */ ?>
                <?php if ($fdbImage->isShowFdbData()): ?>
                    <?php foreach ($fdbImage->getCategoryList() as $category): ?>
                        <?php
                        $categoryKey = $idPrefix . $category['categoryKey'];
                        // グループヘッダタイトル
                        $groupContents = $category['ｶﾃｺﾞﾘｰ名称'] ?: '';
                        ?>
                        <?php foreach ($fdbImage->getTabColumnListByPits($category['ｶﾃｺﾞﾘｰCD']) as $item): ?>
                            <?php if ($groupContents > ''): ?>
                                <tr class="category-group-header category-group-<?= h($categoryKey) ?>">
                                    <td class="criteria-cell-label table-cell-center" colspan="<?= h($colspan) ?>">
                                        <?= h($groupContents) ?>
                                        <div class="header-sticky-area">
                                            <div class="category-toggle-button image-button">
                                                <?= $this->AspitFood->toggleIcons("categoryToggleIcon_$categoryKey"); ?>
                                            </div>
                                        </div>
                                        <input type="hidden" class="category-unique-key" value="<?= h($categoryKey) ?>">
                                    </td>
                                </tr>
                            <?php endif; ?>
                            <tr class="category-group-column category-group-<?= h($categoryKey) ?>">
                                <td class="criteria-cell-label <?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'] > '' ? 'description' : '') ?>">
                                    <?= h($item['表示用項目名']); ?>
                                    <input type="hidden" class="id" value="">
                                    <input type="hidden" class="title" value="<?= h($item['表示用項目名']) ?>">
                                    <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                                    <?php //表示項目絞り込み用のhidden ?>
                                    <?= Fmf020Define::getHiddenAsFilterColumns($item, true); ?>
                                </td>

                                <?php
                                //画像取得用
                                $imageInfo = $fdbImage->getDataAsImageInfo($item['numberKey']);
                                ?>
                                <?php if (!empty($imageInfo)): ?>
                                    <?php /* ファイルの表示 */ ?>
                                    <td>
                                        <?php if ($imageInfo['exist']): ?>
                                            <div class="fdb-image-area flexbox-flex-start">
                                                <?php if ($imageInfo['tableType'] === '3'): ?>
                                                    <?= $this->AspitFood->fdbImageWork($imageInfo['createDateTime'], $imageInfo['gyoshaCode'], $imageInfo['makerCode'], $imageInfo['makerPrivateCode'], $imageInfo['commonShohinCode'], $imageInfo['imageKubun'], $imageInfo['fileCode']) ?>
                                                <?php elseif ($imageInfo['tableType'] === '4'): ?>
                                                    <?= $this->AspitFood->fdbImageTemp($imageInfo['createDateTime'], $imageInfo['gyoshaCode'], $imageInfo['kigyoCode'], $imageInfo['makerCode'], $imageInfo['makerPrivateCode'], $imageInfo['commonShohinCode'], $imageInfo['imageKubun'], $imageInfo['fileCode']) ?>
                                                <?php elseif ($imageInfo['tableType'] === '5'): ?>
                                                    <?= $this->AspitFood->fdbImageUnapproved($imageInfo['approvedRequestId'], $imageInfo['gyoshaCode'], $imageInfo['makerCode'], $imageInfo['makerPrivateCode'], $imageInfo['commonShohinCode'], $imageInfo['imageKubun'], $imageInfo['fileCode']) ?>
                                                <?php elseif ($imageInfo['tableType'] === '2'): ?>
                                                    <?= $this->AspitFood->fdbImageKigyo($imageInfo['kigyoCode'], $imageInfo['makerCode'], $imageInfo['makerPrivateCode'], $imageInfo['commonShohinCode'], $imageInfo['imageKubun'], $imageInfo['fileCode']) ?>
                                                <?php else: ?>
                                                    <?= $this->AspitFood->fdbImage($imageInfo['gyoshaCode'], $imageInfo['makerCode'], $imageInfo['makerPrivateCode'], $imageInfo['commonShohinCode'], $imageInfo['imageKubun'], $imageInfo['fileCode']) ?>
                                                <?php endif; ?>
                                                <span class="link-text download-fdb-file"
                                                      data-create-date-time="<?= h($imageInfo['createDateTime']) ?>"
                                                      data-approved-request-id="<?= h($imageInfo['approvedRequestId']) ?>"
                                                      data-gyosha-code="<?= h($imageInfo['gyoshaCode']) ?>"
                                                      data-kigyo-code="<?= h($imageInfo['kigyoCode']) ?>"
                                                      data-maker-code="<?= h($imageInfo['makerCode']) ?>"
                                                      data-maker-private-code="<?= h($imageInfo['makerPrivateCode']) ?>"
                                                      data-common-shohin-code="<?= h($imageInfo['commonShohinCode']) ?>"
                                                      data-image-kubun="<?= h($imageInfo['imageKubun']) ?>"
                                                      data-file-code="<?= h($imageInfo['fileCode']) ?>"
                                                      data-table-type="<?= h($imageInfo['tableType']) ?>">ダウンロード</span>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <?php if ($isExistMaster): ?>
                                        <?php
                                        //画像取得用（マスタ）
                                        $imageInfo = $fdbImage->getDataAsImageInfo($item['numberKey'], true);
                                        ?>
                                        <td class="fdb-cell-master">
                                            <?php if ($imageInfo['exist']): ?>
                                                <div class="fdb-image-area flexbox-flex-start">
                                                    <?php if ($imageInfo['tableType'] === '2'): ?>
                                                        <?= $this->AspitFood->fdbImageKigyo($imageInfo['kigyoCode'], $imageInfo['makerCode'], $imageInfo['makerPrivateCode'], $imageInfo['commonShohinCode'], $imageInfo['imageKubun'], $imageInfo['fileCode']) ?>
                                                    <?php else: ?>
                                                        <?= $this->AspitFood->fdbImage($imageInfo['gyoshaCode'], $imageInfo['makerCode'], $imageInfo['makerPrivateCode'], $imageInfo['commonShohinCode'], $imageInfo['imageKubun'], $imageInfo['fileCode']) ?>
                                                    <?php endif; ?>
                                                    <span class="link-text download-fdb-file"
                                                          data-gyosha-code="<?= h($imageInfo['gyoshaCode']) ?>"
                                                          data-kigyo-code="<?= h($imageInfo['kigyoCode']) ?>"
                                                          data-maker-code="<?= h($imageInfo['makerCode']) ?>"
                                                          data-maker-private-code="<?= h($imageInfo['makerPrivateCode']) ?>"
                                                          data-common-shohin-code="<?= h($imageInfo['commonShohinCode']) ?>"
                                                          data-image-kubun="<?= h($imageInfo['imageKubun']) ?>"
                                                          data-file-code="<?= h($imageInfo['fileCode']) ?>"
                                                          data-table-type="<?= h($imageInfo['tableType']) ?>">ダウンロード</span>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <?php /* FDB画像情報の表示 */ ?>
                                    <td class="<?= h($fdbImage->getClassForDiffData($item)) ?> <?= h($fdbImage->getClassForHideData($item)) ?>">
                                        <?php /* 通常：単一ラベル表示 */ ?>
                                        <div><?= $fdbImage->getSpan($item, $idPrefix) ?></div>
                                    </td>
                                    <?php if ($isExistMaster): ?>
                                        <td class="fdb-cell-master">
                                            <div><?= $fdbImage->getSpan($item, $idPrefix, true) ?></div>
                                        </td>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </tr>
                            <?php
                            $groupContents = '';
                            ?>
                        <?php endforeach; ?>
                        <?php
                        $groupContents = '';
                        ?>
                    <?php endforeach; ?>
                <?php endif; ?>
                <?php /* ■ 画像情報のPITS標準項目・ココマデ */ ?>
            </table>
        </div>
        <?php /* ★PITS標準項目の領域・ココマデ */ ?>

        <?php /* ★商品情報の領域・ココカラ */ ?>
        <div id="criteriaTabContent_shohin" class="criteria-tab-content">
            <div class="criteria-tab-content-header flexbox-space-between">
                <div class="usage-guide-area">
                    <label class="fdb-cell-pits"></label>
                    <span>：&nbsp;&nbsp; PITS標準項目</span>
                </div>
                <div></div>
            </div>
            <table id="criteriaTabTable_shohin" class="criteria-table">
                <?php foreach ($fdbShohin->getCategoryList() as $category): ?>
                    <?php
                    $categoryKey = $category['categoryKey'];
                    // グループヘッダタイトル
                    $groupContents = $category['ｶﾃｺﾞﾘｰ名称'] ?: '';
                    ?>
                    <?php foreach ($fdbShohin->getTabColumnListByCategory($category['ｶﾃｺﾞﾘｰCD']) as $item): ?>
                        <?php if ($groupContents > ''): ?>
                            <tr class="category-group-header category-group-<?= h($categoryKey) ?>">
                                <td class="criteria-cell-label table-cell-center" colspan="<?= h($fdbShohin->getColspanOfCategory()) ?>">
                                    <?= h($groupContents) ?>
                                    <div class="header-sticky-area">
                                        <div class="category-toggle-button image-button">
                                            <?= $this->AspitFood->toggleIcons("categoryToggleIcon_$categoryKey"); ?>
                                        </div>
                                    </div>
                                    <input type="hidden" class="category-unique-key" value="<?= h($categoryKey) ?>">
                                </td>
                            </tr>
                        <?php endif; ?>
                        <tr class="category-group-column category-group-<?= h($categoryKey) ?>">
                            <td class="<?= h($item['PITS標準項目'] ? 'criteria-cell-label-pits' : 'criteria-cell-label') ?> <?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'] > '' ? 'description' : '') ?>">
                                <?= h($item['表示用項目名']); ?>
                                <input type="hidden" class="id" value="">
                                <input type="hidden" class="title" value="<?= h($item['表示用項目名']) ?>">
                                <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                                <?php //表示項目絞り込み用のhidden ?>
                                <?= Fmf020Define::getHiddenAsFilterColumns($item); ?>
                            </td>
                            <td class="<?= h($fdbShohin->getClassForDiffData($item)) ?> <?= h($fdbShohin->getClassForHideData($item)) ?>">
                                <?php /* 通常：単一ラベル表示 */ ?>
                                <div><?= $fdbShohin->getSpan($item) ?></div>
                            </td>
                            <?php if ($fdbShohin->isExistMaster()): ?>
                                <td class="fdb-cell-master">
                                    <div><?= $fdbShohin->getSpan($item, '', true) ?></div>
                                </td>
                            <?php endif; ?>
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
        <?php if ($fdbItf->isShowFdbData()): ?>
            <div id="criteriaTabContent_itf" class="criteria-tab-content display-none">
                <div class="criteria-tab-content-header flexbox-space-between">
                    <div class="usage-guide-area">
                        <label class="fdb-cell-pits"></label>
                        <span>：&nbsp;&nbsp; PITS標準項目</span>
                    </div>
                    <div></div>
                </div>
                <table id="criteriaTabTable_itf" class="criteria-table">
                    <?php foreach ($fdbItf->getCategoryList() as $category): ?>
                        <?php
                        $categoryKey = $category['categoryKey'];
                        // グループヘッダタイトル
                        $groupContents = $category['ｶﾃｺﾞﾘｰ名称'] ?: '';
                        ?>
                        <?php foreach ($fdbItf->getTabColumnListByCategory($category['ｶﾃｺﾞﾘｰCD']) as $item): ?>
                            <?php if ($groupContents > ''): ?>
                                <tr class="category-group-header category-group-<?= h($categoryKey) ?>">
                                    <td class="criteria-cell-label table-cell-center" colspan="<?= h($fdbItf->getColspanOfCategory()) ?>">
                                        <?= h($groupContents) ?>
                                        <div class="header-sticky-area">
                                            <div class="category-toggle-button image-button">
                                                <?= $this->AspitFood->toggleIcons("categoryToggleIcon_$categoryKey"); ?>
                                            </div>
                                        </div>
                                        <input type="hidden" class="category-unique-key" value="<?= h($categoryKey) ?>">
                                    </td>
                                </tr>
                            <?php endif; ?>
                            <tr class="category-group-column category-group-<?= h($categoryKey) ?>">
                                <td class="<?= h($item['PITS標準項目'] ? 'criteria-cell-label-pits' : 'criteria-cell-label') ?> <?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'] > '' ? 'description' : '') ?>">
                                    <?= h($item['表示用項目名']); ?>
                                    <input type="hidden" class="id" value="">
                                    <input type="hidden" class="title" value="<?= h($item['表示用項目名']) ?>">
                                    <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                                    <?php //表示項目絞り込み用のhidden ?>
                                    <?= Fmf020Define::getHiddenAsFilterColumns($item); ?>
                                </td>
                                <td class="<?= h($fdbItf->getClassForDiffData($item)) ?> <?= h($fdbItf->getClassForHideData($item)) ?>">
                                    <?php /* 通常：単一ラベル表示 */ ?>
                                    <div><?= $fdbItf->getSpan($item) ?></div>
                                </td>
                                <?php if ($fdbItf->isExistMaster()): ?>
                                    <td class="fdb-cell-master">
                                        <div><?= $fdbItf->getSpan($item, '', true) ?></div>
                                    </td>
                                <?php endif; ?>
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
        <?php endif; ?>
        <?php /* ★ITF情報の領域・ココマデ */ ?>

        <?php /* ★内訳情報の領域・ココカラ */ ?>
        <?php if ($fdbUchiwake->isShowFdbData()): ?>
            <div id="criteriaTabContent_uchiwake" class="criteria-tab-content display-none">
                <table id="criteriaTabTable_uchiwake" class="criteria-table">
                    <?php foreach ($fdbUchiwake->getCategoryList() as $category): ?>
                        <?php
                        $categoryKey = $category['categoryKey'];
                        // グループヘッダタイトル
                        $groupContents = $category['ｶﾃｺﾞﾘｰ名称'] ?: '';
                        ?>
                        <?php foreach ($fdbUchiwake->getTabColumnListByCategory($category['ｶﾃｺﾞﾘｰCD']) as $item): ?>
                            <?php if ($groupContents > ''): ?>
                                <tr class="category-group-header category-group-<?= h($categoryKey) ?>">
                                    <td class="criteria-cell-label table-cell-center" colspan="<?= h($fdbUchiwake->getColspanOfCategory()) ?>">
                                        <?= h($groupContents) ?>
                                        <div class="header-sticky-area">
                                            <div class="category-toggle-button image-button">
                                                <?= $this->AspitFood->toggleIcons("categoryToggleIcon_$categoryKey"); ?>
                                            </div>
                                        </div>
                                        <input type="hidden" class="category-unique-key" value="<?= h($categoryKey) ?>">
                                    </td>
                                </tr>
                            <?php endif; ?>
                            <tr class="category-group-column category-group-<?= h($categoryKey) ?>">
                                <td class="criteria-cell-label <?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'] > '' ? 'description' : '') ?>">
                                    <?= h($item['表示用項目名']); ?>
                                    <input type="hidden" class="id" value="">
                                    <input type="hidden" class="title" value="<?= h($item['表示用項目名']) ?>">
                                    <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                                    <?php //表示項目絞り込み用のhidden ?>
                                    <?= Fmf020Define::getHiddenAsFilterColumns($item); ?>
                                </td>
                                <td class="<?= h($fdbUchiwake->getClassForDiffData($item)) ?> <?= h($fdbUchiwake->getClassForHideData($item)) ?>">
                                    <?php /* 通常：単一ラベル表示 */ ?>
                                    <div><?= $fdbUchiwake->getSpan($item) ?></div>
                                </td>
                                <?php if ($fdbUchiwake->isExistMaster()): ?>
                                    <td class="fdb-cell-master">
                                        <div><?= $fdbUchiwake->getSpan($item, '', true) ?></div>
                                    </td>
                                <?php endif; ?>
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
        <?php endif; ?>
        <?php /* ★内訳情報の領域・ココマデ */ ?>

        <?php /* ★画像・添付ファイル情報の領域・ココカラ */ ?>
        <?php if ($fdbImage->isShowFdbData()): ?>
            <div id="criteriaTabContent_image" class="criteria-tab-content display-none">
                <table id="criteriaTabTable_image" class="criteria-table">
                    <?php foreach ($fdbImage->getCategoryList() as $category): ?>
                        <?php
                        $categoryKey = $category['categoryKey'];
                        // グループヘッダタイトル
                        $groupContents = $category['ｶﾃｺﾞﾘｰ名称'] ?: '';
                        $isExistImage = $fdbImage->isExistImage($category['ｶﾃｺﾞﾘｰCD']);
                        ?>
                        <?php foreach ($fdbImage->getTabColumnListByCategory($category['ｶﾃｺﾞﾘｰCD']) as $item): ?>
                            <?php if ($groupContents > ''): ?>
                                <tr class="category-group-header category-group-<?= h($categoryKey) ?>">
                                    <td class="criteria-cell-label table-cell-center" colspan="<?= h($fdbImage->getColspanOfCategory()) ?>">
                                        <?= h($groupContents) ?>
                                        <div class="header-sticky-area">
                                            <div class="category-toggle-button image-button <?= h($isExistImage ? '' : 'display-none') ?>">
                                                <?= $this->AspitFood->toggleIcons("categoryToggleIcon_$categoryKey"); ?>
                                            </div>
                                        </div>
                                        <input type="hidden" class="category-unique-key" value="<?= h($categoryKey) ?>">
                                    </td>
                                </tr>
                            <?php endif; ?>
                            <tr class="category-group-column category-group-<?= h($categoryKey) ?>">
                                <td class="criteria-cell-label <?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'] > '' ? 'description' : '') ?>">
                                    <?= h($item['表示用項目名']); ?>
                                    <input type="hidden" class="id" value="">
                                    <input type="hidden" class="title" value="<?= h($item['表示用項目名']) ?>">
                                    <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                                    <?php //表示項目絞り込み用のhidden ?>
                                    <?= Fmf020Define::getHiddenAsFilterColumns($item, true); ?>
                                </td>

                                <?php
                                //画像取得用
                                $imageInfo = $fdbImage->getDataAsImageInfo($item['numberKey']);
                                ?>
                                <?php if (!empty($imageInfo)): ?>
                                    <?php /* ファイルの表示 */ ?>
                                    <td>
                                        <?php if ($imageInfo['exist']): ?>
                                            <div class="fdb-image-area flexbox-flex-start">
                                                <?php if ($imageInfo['tableType'] === '3'): ?>
                                                    <?= $this->AspitFood->fdbImageWork($imageInfo['createDateTime'], $imageInfo['gyoshaCode'], $imageInfo['makerCode'], $imageInfo['makerPrivateCode'], $imageInfo['commonShohinCode'], $imageInfo['imageKubun'], $imageInfo['fileCode']) ?>
                                                <?php elseif ($imageInfo['tableType'] === '4'): ?>
                                                    <?= $this->AspitFood->fdbImageTemp($imageInfo['createDateTime'], $imageInfo['gyoshaCode'], $imageInfo['kigyoCode'], $imageInfo['makerCode'], $imageInfo['makerPrivateCode'], $imageInfo['commonShohinCode'], $imageInfo['imageKubun'], $imageInfo['fileCode']) ?>
                                                <?php elseif ($imageInfo['tableType'] === '5'): ?>
                                                    <?= $this->AspitFood->fdbImageUnapproved($imageInfo['approvedRequestId'], $imageInfo['gyoshaCode'], $imageInfo['makerCode'], $imageInfo['makerPrivateCode'], $imageInfo['commonShohinCode'], $imageInfo['imageKubun'], $imageInfo['fileCode']) ?>
                                                <?php elseif ($imageInfo['tableType'] === '2'): ?>
                                                    <?= $this->AspitFood->fdbImageKigyo($imageInfo['kigyoCode'], $imageInfo['makerCode'], $imageInfo['makerPrivateCode'], $imageInfo['commonShohinCode'], $imageInfo['imageKubun'], $imageInfo['fileCode']) ?>
                                                <?php else: ?>
                                                    <?= $this->AspitFood->fdbImage($imageInfo['gyoshaCode'], $imageInfo['makerCode'], $imageInfo['makerPrivateCode'], $imageInfo['commonShohinCode'], $imageInfo['imageKubun'], $imageInfo['fileCode']) ?>
                                                <?php endif; ?>
                                                <span class="link-text download-fdb-file"
                                                      data-create-date-time="<?= h($imageInfo['createDateTime']) ?>"
                                                      data-approved-request-id="<?= h($imageInfo['approvedRequestId']) ?>"
                                                      data-gyosha-code="<?= h($imageInfo['gyoshaCode']) ?>"
                                                      data-kigyo-code="<?= h($imageInfo['kigyoCode']) ?>"
                                                      data-maker-code="<?= h($imageInfo['makerCode']) ?>"
                                                      data-maker-private-code="<?= h($imageInfo['makerPrivateCode']) ?>"
                                                      data-common-shohin-code="<?= h($imageInfo['commonShohinCode']) ?>"
                                                      data-image-kubun="<?= h($imageInfo['imageKubun']) ?>"
                                                      data-file-code="<?= h($imageInfo['fileCode']) ?>"
                                                      data-table-type="<?= h($imageInfo['tableType']) ?>">ダウンロード</span>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <?php if ($fdbImage->isExistMaster()): ?>
                                        <?php
                                        //画像取得用（マスタ）
                                        $imageInfo = $fdbImage->getDataAsImageInfo($item['numberKey'], true);
                                        ?>
                                        <td class="fdb-cell-master">
                                            <?php if ($imageInfo['exist']): ?>
                                                <div class="fdb-image-area flexbox-flex-start">
                                                    <?php if ($imageInfo['tableType'] === '2'): ?>
                                                        <?= $this->AspitFood->fdbImageKigyo($imageInfo['kigyoCode'], $imageInfo['makerCode'], $imageInfo['makerPrivateCode'], $imageInfo['commonShohinCode'], $imageInfo['imageKubun'], $imageInfo['fileCode']) ?>
                                                    <?php else: ?>
                                                        <?= $this->AspitFood->fdbImage($imageInfo['gyoshaCode'], $imageInfo['makerCode'], $imageInfo['makerPrivateCode'], $imageInfo['commonShohinCode'], $imageInfo['imageKubun'], $imageInfo['fileCode']) ?>
                                                    <?php endif; ?>
                                                    <span class="link-text download-fdb-file"
                                                          data-gyosha-code="<?= h($imageInfo['gyoshaCode']) ?>"
                                                          data-kigyo-code="<?= h($imageInfo['kigyoCode']) ?>"
                                                          data-maker-code="<?= h($imageInfo['makerCode']) ?>"
                                                          data-maker-private-code="<?= h($imageInfo['makerPrivateCode']) ?>"
                                                          data-common-shohin-code="<?= h($imageInfo['commonShohinCode']) ?>"
                                                          data-image-kubun="<?= h($imageInfo['imageKubun']) ?>"
                                                          data-file-code="<?= h($imageInfo['fileCode']) ?>"
                                                          data-table-type="<?= h($imageInfo['tableType']) ?>">ダウンロード</span>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <?php /* FDB画像情報の表示 */ ?>
                                    <td class="<?= h($fdbImage->getClassForDiffData($item)) ?> <?= h($fdbImage->getClassForHideData($item)) ?>">
                                        <?php /* 通常：単一ラベル表示 */ ?>
                                        <div><?= $fdbImage->getSpan($item) ?></div>
                                    </td>
                                    <?php if ($fdbImage->isExistMaster()): ?>
                                        <td class="fdb-cell-master">
                                            <div><?= $fdbImage->getSpan($item, '', true) ?></div>
                                        </td>
                                    <?php endif; ?>
                                <?php endif; ?>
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
        <?php endif; ?>
        <?php /* ★画像・添付ファイル情報の領域・ココマデ */ ?>
    </div>
    <?php /* ▲▲▲ タブ項目 ▲▲▲ */ ?>

    <?php /* ▼▼▼ 引継ぎパラメータ ▼▼▼ */ ?>
    <?php foreach ($requestData as $name => $value): ?>
        <?php if (!Fmf020Define::includeFormNameAsRequestData($name)): ?>
            <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php /* ▲▲▲ 引継ぎパラメータ ▲▲▲ */ ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>

<input type="hidden" id="resultCode_loadData" value="<?= h($resultCode) ?>"/>
<?php if (isset($shouldShowPbCompleteAlert) && $shouldShowPbCompleteAlert): ?>
    <input type="hidden" id="shouldShowPbCompleteAlertFlg"/>
<?php endif; ?>
