<?php
//インポート
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Safety\Item\Fmf020Define;
use App\Controller\Food\Safety\Item\Fmf020FdbData;
use App\View\AspitFoodView;

/**
 * 「商品情報登録」の入力画面のCTPファイル。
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
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 * @version  Rev 24.6.21  V2A9-1075 食の安心　商品情報登録【ケース（外装）】の反映に関して（help-11831） by 川村
 * @version  Rev 24.10.23 V2A9-1133 食の安心　商品情報登録時の自動変換処理について by 川村
 * @version  Rev 25.2.27 V2A9-1156 食の安心情報サービス機能拡張の件 (s-1371) by 伊藤
 */

/**
 * [M_FDBﾏｽﾀ項目名管理].[必須項目]を元に必須アイコンを返却する
 *
 * @param array $column [M_FDBﾏｽﾀ項目名管理]
 * @return string input要素(HTML)
 */
$getRequiredIcon = function (array $column): string {
    if ($column['必須項目'] === '1') {
        return $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']);
    }
    return '';
};

/**
 * [M_FDBﾏｽﾀ項目名管理].[必須項目]を元に必須アイコンを返却する（グループヘッダー用）
 *
 * @param array $column [M_FDBﾏｽﾀ項目名管理]
 * @return string input要素(HTML)
 */
$getRequiredIconHeader = function (array $column): string {
    if ($column['必須項目'] === '1') {
        return $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon-header']);
    }
    return '';
};

/**
 * [M_FDBﾏｽﾀ項目名管理].[要素]を元にinput要素を返却する
 *
 * @param Fmf020FdbData $fdbData  FDB情報アイテムクラス
 * @param array         $column   [M_FDBﾏｽﾀ項目名管理]
 * @param string        $idPrefix IDプレフィックス
 * @return string input要素(HTML)
 */
$getInput = function (Fmf020FdbData $fdbData, array $column, string $idPrefix = ''): string {

    //・キー
    $key = $column['numberKey'];

    //・要素ID：input要素 or hidden要素
    if ($idPrefix) {
        $inputName = $idPrefix . $key;
    } else {
        $inputName = 'fdbInput_' . $key;
    }

    //・自動変換処理用クラス
    switch ($column['ﾁｪｯｸ_指定文字']) {
        case 1: //プライベートコード
            $autoFormatClass = 'auto-format-private-code';
            break;
        case 3: //カナ
            $autoFormatClass = 'auto-format-kana';
            break;
        default:
            $autoFormatClass = '';
            break;
    }

    //・非活性の項目： span + hidden
    if ($fdbData->isDisabled($column)) {
        $html = $fdbData->getSpan($column, $idPrefix);
        $html .= $this->AspitFood->hidden($inputName, [
            'class' => $autoFormatClass,
            'value' => $fdbData->getData($key),
        ]);
        return $html;
    }

    switch ($column['要素']) {
        case '1': //・セレクトボックス
            return $this->AspitFood->select($inputName, $fdbData->getCodeList($column), [
                'value' => $fdbData->getDataAsSelect($column),
            ]);
        case '2': //・テキストエリア
            return $this->AspitFood->textarea($inputName, 2, [
                'class' => $autoFormatClass,
                'value' => $fdbData->getData($key),
            ]);
        case '0':
            if ($column['型区分'] === '2') {
                //・年月日
                return $this->AspitFood->nengappi($inputName, DateTimeUtility::MIN_YEAR, DateTimeUtility::MAX_YEAR, $fdbData->getDataAsDate($column), [
                    'unlimitedYear' => true,
                    'prependBlank'  => true,
                    'data-name'     => $column['表示用項目名'], //カレンダータイトルに使用
                ]);
            } elseif ($fdbData->isExistCodeList($column)) {
                //・テキスト（非活性） + セレクトボックス（活性）
                $html = $this->AspitFood->text("text_{$column['numberKey']}", $column['ﾁｪｯｸ用桁数'], [
                    'class'    => "numeric-{$column['ﾁｪｯｸ用桁数']}",
                    'value'    => $fdbData->getData($key),
                    'disabled' => true,
                ]);
                return $html . $this->AspitFood->select($inputName, $fdbData->getCodeList($column), [
                        'value' => $fdbData->getDataAsSelect($column),
                    ]);
            } else {
                //・テキスト
                return $this->AspitFood->text($inputName, $column['ﾁｪｯｸ用桁数'], [
                    'class'       => "numeric-{$column['ﾁｪｯｸ用桁数']}" . ' ' . $autoFormatClass,
                    'value'       => $fdbData->getData($key),
                    'placeholder' => $column['ﾌﾟﾚｰｽﾎﾙﾀﾞ'],
                ]);
            }
        default:
            return '';
    }
};

?>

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
</div>

<?php if ($latestRejectReason): ?>
    <div id="rejectReasonArea_loadData">
        <table id="rejectReasonTable_loadData" class="criteria-table">
            <tr>
                <td class="criteria-cell-label">最終承認却下理由</td>
                <td><?= h($latestRejectReason) ?></td>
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
                    <div><?= h($item['表示用項目名']); ?></div>
                    <?= $getRequiredIcon($item); ?>
                    <input type="hidden" class="id" value="">
                    <input type="hidden" class="title" value="<?= h($item['表示用項目名']) ?>">
                    <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                    <?php //表示項目絞り込み用のhidden ?>
                    <?= Fmf020Define::getHiddenAsFilterColumns($item, true); ?>
                </td>
                <td class="<?= h($fdbShohin->getClassForDiffData($item)) ?>">
                    <div class="input-fdb-column flexbox-flex-start">
                        <div><?= $getInput($fdbShohin, $item); ?></div>
                        <span><?= h($item['注釈']); ?></span>
                    </div>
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
    <table id="criteriaFixedTable_itf" class="criteria-table display-none">
        <tr class="category-group-header">
            <td class="criteria-cell-label table-cell-center" colspan="<?= h($fdbItf->getColspanOfCategory()) ?>">
                <?= h($fdbItf->getFixedHeaderTitle()) ?>
            </td>
        </tr>
        <?php foreach ($fdbItf->getFixedColumnList() as $item): ?>
            <tr class="category-group-column">
                <td class="criteria-cell-label <?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'] > '' ? 'description' : '') ?>">
                    <div><?= h($item['表示用項目名']); ?></div>
                    <?= $getRequiredIcon($item); ?>
                    <input type="hidden" class="id" value="">
                    <input type="hidden" class="title" value="<?= h($item['表示用項目名']) ?>">
                    <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                    <?php //表示項目絞り込み用のhidden ?>
                    <?= Fmf020Define::getHiddenAsFilterColumns($item, true); ?>
                </td>
                <td class="<?= h($fdbItf->getClassForDiffData($item)) ?>">
                    <div class="input-fdb-column flexbox-flex-start">
                        <div><?= $getInput($fdbItf, $item); ?></div>
                        <?php if ($item['項目連番'] === '1'): ?>
                            <?php
                            //・ITFコード
                            $displayNone = count($itfCodeList) > 0 ? '' : 'display-none';
                            ?>
                            <div class="action-add-itf input-additional-button text-button base-color-button">ITF追加</div>
                            <div class="code-list-content <?= h($displayNone) ?>">
                                <?= $this->AspitFood->select('itfCodeList', $itfCodeList, [
                                    'value' => $fdbItf->getData($item['numberKey']),
                                ]); ?>
                            </div>
                            <div class="code-list-content <?= h($displayNone) ?>">
                                <div class="action-delete-itf input-additional-button text-button base-color-button">ITF削除</div>
                            </div>
                            <?= $this->AspitFood->hidden("hidDeleteItfCode", ['value' => $fdbItf->getData($item['numberKey'])]) ?>
                        <?php endif; ?>
                        <span><?= h($item['注釈']); ?></span>
                    </div>
                </td>
                <?php if ($fdbItf->isExistMaster()): ?>
                    <td class="fdb-cell-master">
                        <div><?= $fdbItf->getSpan($item, '', true) ?></div>
                    </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
    </table>
    <?php /* ★ITF情報の領域・ココマデ */ ?>

    <?php /* ★内訳情報の領域・ココカラ */ ?>
    <table id="criteriaFixedTable_uchiwake" class="criteria-table display-none">
        <tr class="category-group-header">
            <td class="criteria-cell-label table-cell-center" colspan="<?= h($fdbUchiwake->getColspanOfCategory()) ?>">
                <?= h($fdbUchiwake->getFixedHeaderTitle()) ?>
            </td>
        </tr>
        <?php foreach ($fdbUchiwake->getFixedColumnList() as $item): ?>
            <tr class="category-group-column">
                <td class="criteria-cell-label <?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'] > '' ? 'description' : '') ?>">
                    <div><?= h($item['表示用項目名']); ?></div>
                    <?= $getRequiredIcon($item); ?>
                    <input type="hidden" class="id" value="">
                    <input type="hidden" class="title" value="<?= h($item['表示用項目名']) ?>">
                    <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                    <?php //表示項目絞り込み用のhidden ?>
                    <?= Fmf020Define::getHiddenAsFilterColumns($item, true); ?>
                </td>
                <td class="<?= h($fdbUchiwake->getClassForDiffData($item)) ?>">
                    <div class="input-fdb-column flexbox-flex-start">
                        <div><?= $getInput($fdbUchiwake, $item); ?></div>
                        <?php if ($item['項目連番'] === '5'): ?>
                            <?php
                            //・内訳商品のメーカープライベートコード
                            $displayNone = count($uchiwakeCodeList) > 0 ? '' : 'display-none';
                            ?>
                            <div id="actionAddUchiwake"
                                 class="input-additional-button text-button base-color-button">内訳追加
                            </div>
                            <div class="code-list-content <?= h($displayNone) ?>">
                                <?= $this->AspitFood->select('uchiwakeCodeList', $uchiwakeCodeList, [
                                    'value' => $fdbUchiwake->getData($item['numberKey']),
                                ]); ?>
                            </div>
                            <div class="code-list-content <?= h($displayNone) ?>">
                                <div id="actionDeleteUchiwake"
                                     class="input-additional-button text-button base-color-button">内訳削除
                                </div>
                            </div>
                            <?= $this->AspitFood->hidden("hidDeleteUchiwakeCode", ['value' => $fdbUchiwake->getData($item['numberKey'])]) ?>
                        <?php endif; ?>
                        <span><?= h($item['注釈']); ?></span>
                    </div>
                </td>
                <?php if ($fdbUchiwake->isExistMaster()): ?>
                    <td class="fdb-cell-master">
                        <div><?= $fdbUchiwake->getSpan($item, '', true) ?></div>
                    </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
    </table>
    <?php /* ★内訳情報の領域・ココマデ */ ?>

    <?php /* ★画像・添付ファイル情報の領域・ココカラ */ ?>
    <table id="criteriaFixedTable_image" class="criteria-table display-none">
        <tr class="category-group-header">
            <td class="criteria-cell-label table-cell-center" colspan="<?= h($fdbImage->getColspanOfCategory()) ?>">
                <?= h($fdbImage->getFixedHeaderTitle()) ?>
            </td>
        </tr>
        <?php foreach ($fdbImage->getFixedColumnList() as $item): ?>
            <tr class="category-group-column">
                <td class="criteria-cell-label <?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'] > '' ? 'description' : '') ?>">
                    <div><?= h($item['表示用項目名']); ?></div>
                    <?= $getRequiredIcon($item); ?>
                    <input type="hidden" class="id" value="">
                    <input type="hidden" class="title" value="<?= h($item['表示用項目名']) ?>">
                    <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                    <?php //表示項目絞り込み用のhidden ?>
                    <?= Fmf020Define::getHiddenAsFilterColumns($item, true); ?>
                </td>
                <td class="<?= h($fdbImage->getClassForDiffData($item)) ?>">
                    <div class="input-fdb-column flexbox-flex-start">
                        <div><?= $getInput($fdbImage, $item); ?></div>
                        <span><?= h($item['注釈']); ?></span>
                    </div>
                </td>
                <?php if ($fdbImage->isExistMaster()): ?>
                    <td class="fdb-cell-master">
                        <div><?= $fdbImage->getSpan($item, '', true) ?></div>
                    </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
    </table>
    <?php /* ★画像・添付ファイル情報の領域・ココマデ */ ?>

    <?php if (Fmf020Define::isShowShoninRoute($requestData['viewType'], $requestData['existShoninUseFlg'])): ?>
        <table id="shoninRouteTable" class="criteria-table">
            <tr>
                <td class="criteria-cell-label table-cell-center" colspan="2">承認情報</td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    承認ルート
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                </td>
                <td>
                    <div class="flexbox-flex-start">
                        <?php if (count($shoninRouteCodeList) > 1): ?>
                            <?= $this->AspitFood->select('shoninRouteCode', $shoninRouteCodeList, ['value' => $requestData['shoninRouteCode']]); ?>
                        <?php else: ?>
                            <?= h(array_values($shoninRouteCodeList)[0]) ?>
                            <?= $this->AspitFood->hidden('shoninRouteCode', ['value' => array_keys($shoninRouteCodeList)[0]]); ?>
                        <?php endif; ?>
                    </div>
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
    <?php /* ★PITS標準項目の領域・ココカラ */ ?>
    <div id="criteriaTabContent_pits" class="criteria-tab-content">
        <div class="criteria-tab-content-header flexbox-space-between">
            <div class="usage-guide-area">
                <label class="fdb-cell-pits"></label>
                <span>：&nbsp;&nbsp; PITS標準項目</span>
            </div>
            <div id="actionResetCriteria_pits" class="reset-criteria-button text-button">
                <?= $this->AspitFood->resetIcon(); ?>入力リセット
            </div>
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
                            <div><?= h($item['表示用項目名']); ?></div>
                            <?= $getRequiredIcon($item); ?>
                            <input type="hidden" class="id" value="">
                            <input type="hidden" class="title" value="<?= h($item['表示用項目名']) ?>">
                            <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                            <?php //表示項目絞り込み用のhidden ?>
                            <?= Fmf020Define::getHiddenAsFilterColumns($item); ?>
                        </td>
                        <td class="<?= h($fdbShohin->getClassForDiffData($item)) ?>">
                            <div class="input-fdb-column flexbox-flex-start">
                                <?php
                                //表入力レイヤに渡すパラメータを取得
                                $dataList = $fdbShohin->getDataAsTableLayer($item);
                                ?>
                                <?php if (count($dataList) > 0): ?>
                                    <div class="action-load-layer-table input-additional-button text-button base-color-button"
                                         data-title="<?= h($dataList['title']) ?>"
                                         data-key1="<?= h($dataList['key1']) ?>"
                                         data-key2="<?= h($dataList['key2']) ?>"
                                         data-key3="<?= h($dataList['key3']) ?>"
                                         data-name1="<?= h($dataList['name1']) ?>"
                                         data-name2="<?= h($dataList['name2']) ?>"
                                         data-name3="<?= h($dataList['name3']) ?>"
                                         data-is-sum="<?= h($dataList['isSum']) ?>">
                                        表入力
                                    </div>
                                <?php endif; ?>
                                <div><?= $getInput($fdbShohin, $item, $idPrefix); ?></div>
                                <?php if ($item['項目連番'] === '13'): ?>
                                    <?php /* ＪＩＣＦＳコード（標準分類） */ ?>
                                    <div class="jicfs-search-single image-button">
                                        <?= $this->AspitFood->loupeIcon(); ?>
                                    </div>
                                <?php endif; ?>
                                <span><?= h($item['注釈']); ?></span>
                            </div>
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
                <?php if ($item['項目連番'] === '1'): ?>
                    <?php
                    //・ITFコード
                    $displayNone = count($itfCodeList) > 0 ? '' : 'display-none';
                    ?>
                    <tr class="category-group-column category-group-<?= h($categoryKey) ?>">
                        <td class="criteria-cell-label-pits <?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'] > '' ? 'description' : '') ?>">
                            <div><?= h($item['表示用項目名']); ?></div>
                            <input type="hidden" class="id" value="">
                            <input type="hidden" class="title" value="<?= h($item['表示用項目名']) ?>">
                            <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                            <?php //表示項目絞り込み用のhidden ?>
                            <?= Fmf020Define::getHiddenAsFilterColumns($item, true); ?>
                        </td>
                        <td class="<?= h($fdbItf->getClassForDiffData($item)) ?>">
                            <div class="input-fdb-column flexbox-flex-start">
                                <div><?= $getInput($fdbItf, $item, $idPrefix); ?></div>
                                <div class="action-add-itf input-additional-button text-button base-color-button">ITF追加</div>
                                <div class="code-list-content <?= h($displayNone) ?>">
                                    <?= $this->AspitFood->select($idPrefix . 'itfCodeList', $itfCodeList, [
                                        'value' => $fdbItf->getData($item['numberKey']),
                                    ]); ?>
                                </div>
                                <div class="code-list-content <?= h($displayNone) ?>">
                                    <div class="action-delete-itf input-additional-button text-button base-color-button">ITF削除</div>
                                </div>
                                <span><?= h($item['注釈']); ?></span>
                            </div>
                        </td>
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
                            <div><?= h($item['表示用項目名']); ?></div>
                            <?= $getRequiredIcon($item); ?>
                            <input type="hidden" class="id" value="">
                            <input type="hidden" class="title" value="<?= h($item['表示用項目名']) ?>">
                            <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                            <?php //表示項目絞り込み用のhidden ?>
                            <?= Fmf020Define::getHiddenAsFilterColumns($item); ?>
                        </td>
                        <td class="<?= h($fdbItf->getClassForDiffData($item)) ?>">
                            <div class="input-fdb-column flexbox-flex-start">
                                <div><?= $getInput($fdbItf, $item, $idPrefix); ?></div>
                                <span><?= h($item['注釈']); ?></span>
                            </div>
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
            <?php /* ■ ITF情報のPITS標準項目・ココマデ */ ?>
            <?php /* ■ 画像情報のPITS標準項目・ココカラ */ ?>
            <?php foreach ($fdbImage->getCategoryList() as $category): ?>
                <?php
                $categoryKey = $idPrefix . $category['categoryKey'];
                // グループヘッダタイトル
                $groupContents = $category['ｶﾃｺﾞﾘｰ名称'] ?: '';
                $isExistImage = $fdbImage->isExistImage($category['ｶﾃｺﾞﾘｰCD']);
                ?>
                <?php foreach ($fdbImage->getTabColumnListByPits($category['ｶﾃｺﾞﾘｰCD']) as $item): ?>
                    <?php if ($groupContents > ''): ?>
                        <tr class="category-group-header category-group-<?= h($categoryKey) ?>">
                            <td class="criteria-cell-label table-cell-center" colspan="<?= h($colspan) ?>">
                                <?= h($groupContents) ?>
                                <div class="header-sticky-area flexbox-flex-start">
                                    <?= $getRequiredIconHeader($item); ?>
                                    <div id="actionEnableImage_<?= h($categoryKey) ?>"
                                         class="category-additional-button text-button <?= h($isExistImage ? 'display-none' : '') ?>"
                                         data-image-kubun="<?= h($category['ｶﾃｺﾞﾘｰCD']) ?>">
                                        登録
                                    </div>
                                    <div id="actionDisableImage_<?= h($categoryKey) ?>"
                                         class="category-additional-button text-button <?= h($isExistImage ? '' : 'display-none') ?>"
                                         data-image-kubun="<?= h($category['ｶﾃｺﾞﾘｰCD']) ?>">
                                        削除
                                    </div>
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
                            <div><?= h($item['表示用項目名']); ?></div>
                            <?= $getRequiredIcon($item); ?>
                            <input type="hidden" class="id" value="">
                            <input type="hidden" class="title" value="<?= h($item['表示用項目名']) ?>">
                            <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                            <?php //表示項目絞り込み用のhidden ?>
                            <?= Fmf020Define::getHiddenAsFilterColumns($item, true); ?>
                        </td>

                        <?php
                        //画像取得用
                        $imageInfo = $fdbImage->getDataAsImageInfo($item['numberKey']);
                        $baseUrl = $this->Url->image($this->Url->build(['controller' => 'fdb-image', 'action' => 'show-work', 'prefix' => 'food/safety', '_base' => false]));
                        ?>
                        <?php if (!empty($imageInfo)): ?>
                            <?php /* ファイルの表示 */ ?>
                            <td>
                                <div class="fdb-image-area flexbox-flex-start">
                                    <div class="fdb-image-content-<?= h($item['numberKey']) ?> <?= h($imageInfo['exist'] ? '' : 'display-none') ?>">
                                        <?= $this->AspitFood->fdbImageWork($imageInfo['createDateTime'], $imageInfo['gyoshaCode'], $imageInfo['makerCode'], $imageInfo['makerPrivateCode'], $imageInfo['commonShohinCode'], $imageInfo['imageKubun'], $imageInfo['fileCode'], [
                                            'class'            => 'fdb-image-' . $item['numberKey'],
                                            'data-base-url'    => $baseUrl,
                                            'data-image-kubun' => $imageInfo['imageKubun'],
                                            'data-file-code'   => $imageInfo['fileCode'],
                                        ]) ?>
                                        <span class="link-text download-fdb-file"
                                              data-create-date-time="<?= h($imageInfo['createDateTime']) ?>"
                                              data-image-kubun="<?= h($imageInfo['imageKubun']) ?>"
                                              data-file-code="<?= h($imageInfo['fileCode']) ?>"
                                              data-table-type="<?= h($imageInfo['tableType']) ?>">ダウンロード</span>
                                    </div>
                                    <div>
                                        <div class="action-load-layer-image input-additional-button text-button base-color-button"
                                             data-number-key="<?= h($item['numberKey']) ?>"
                                             data-image-kubun="<?= h($imageInfo['imageKubun']) ?>"
                                             data-file-code="<?= h($imageInfo['fileCode']) ?>">
                                            画像登録
                                        </div>
                                    </div>
                                </div>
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
            <div id="actionResetCriteria_shohin" class="reset-criteria-button text-button">
                <?= $this->AspitFood->resetIcon(); ?>入力リセット
            </div>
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
                            <div><?= h($item['表示用項目名']); ?></div>
                            <?= $getRequiredIcon($item); ?>
                            <input type="hidden" class="id" value="">
                            <input type="hidden" class="title" value="<?= h($item['表示用項目名']) ?>">
                            <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                            <?php //表示項目絞り込み用のhidden ?>
                            <?= Fmf020Define::getHiddenAsFilterColumns($item); ?>
                        </td>
                        <td class="<?= h($fdbShohin->getClassForDiffData($item)) ?>">
                            <div class="input-fdb-column flexbox-flex-start">
                                <?php
                                //表入力レイヤに渡すパラメータを取得
                                $dataList = $fdbShohin->getDataAsTableLayer($item);
                                ?>
                                <?php if (count($dataList) > 0): ?>
                                    <div class="action-load-layer-table input-additional-button text-button base-color-button"
                                         data-title="<?= h($dataList['title']) ?>"
                                         data-key1="<?= h($dataList['key1']) ?>"
                                         data-key2="<?= h($dataList['key2']) ?>"
                                         data-key3="<?= h($dataList['key3']) ?>"
                                         data-name1="<?= h($dataList['name1']) ?>"
                                         data-name2="<?= h($dataList['name2']) ?>"
                                         data-name3="<?= h($dataList['name3']) ?>"
                                         data-is-sum="<?= h($dataList['isSum']) ?>">
                                        表入力
                                    </div>
                                <?php endif; ?>
                                <div><?= $getInput($fdbShohin, $item); ?></div>
                                <?php if ($item['項目連番'] === '13'): ?>
                                    <?php /* ＪＩＣＦＳコード（標準分類） */ ?>
                                    <div class="jicfs-search-single image-button">
                                        <?= $this->AspitFood->loupeIcon(); ?>
                                    </div>
                                <?php endif; ?>
                                <span><?= h($item['注釈']); ?></span>
                            </div>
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
    <div id="criteriaTabContent_itf" class="criteria-tab-content display-none">
        <div class="criteria-tab-content-header flexbox-space-between">
            <div class="usage-guide-area">
                <label class="fdb-cell-pits"></label>
                <span>：&nbsp;&nbsp; PITS標準項目</span>
            </div>
            <div id="actionResetCriteria_itf" class="reset-criteria-button text-button">
                <?= $this->AspitFood->resetIcon(); ?>入力リセット
            </div>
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
                            <div><?= h($item['表示用項目名']); ?></div>
                            <?= $getRequiredIcon($item); ?>
                            <input type="hidden" class="id" value="">
                            <input type="hidden" class="title" value="<?= h($item['表示用項目名']) ?>">
                            <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                            <?php //表示項目絞り込み用のhidden ?>
                            <?= Fmf020Define::getHiddenAsFilterColumns($item); ?>
                        </td>
                        <td class="<?= h($fdbItf->getClassForDiffData($item)) ?>">
                            <div class="input-fdb-column flexbox-flex-start">
                                <div><?= $getInput($fdbItf, $item); ?></div>
                                <span><?= h($item['注釈']); ?></span>
                            </div>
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
    <?php /* ★ITF情報の領域・ココマデ */ ?>

    <?php /* ★内訳情報の領域・ココカラ */ ?>
    <div id="criteriaTabContent_uchiwake" class="criteria-tab-content display-none">
        <div class="criteria-tab-content-header">
            <div id="actionResetCriteria_uchiwake" class="reset-criteria-button text-button">
                <?= $this->AspitFood->resetIcon(); ?>入力リセット
            </div>
        </div>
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
                            <div><?= h($item['表示用項目名']); ?></div>
                            <?= $getRequiredIcon($item); ?>
                            <input type="hidden" class="id" value="">
                            <input type="hidden" class="title" value="<?= h($item['表示用項目名']) ?>">
                            <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                            <?php //表示項目絞り込み用のhidden ?>
                            <?= Fmf020Define::getHiddenAsFilterColumns($item); ?>
                        </td>
                        <td class="<?= h($fdbUchiwake->getClassForDiffData($item)) ?>">
                            <div class="input-fdb-column flexbox-flex-start">
                                <div><?= $getInput($fdbUchiwake, $item); ?></div>
                                <span><?= h($item['注釈']); ?></span>
                            </div>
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
    <?php /* ★内訳情報の領域・ココマデ */ ?>

    <?php /* ★画像・添付ファイル情報の領域・ココカラ */ ?>
    <div id="criteriaTabContent_image" class="criteria-tab-content display-none">
        <div class="criteria-tab-content-header">
            <div id="actionResetCriteria_image" class="reset-criteria-button text-button">
                <?= $this->AspitFood->resetIcon(); ?>入力リセット
            </div>
        </div>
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
                                <div class="header-sticky-area flexbox-flex-start">
                                    <?= $getRequiredIconHeader($item); ?>
                                    <div id="actionEnableImage_<?= h($categoryKey) ?>"
                                         class="category-additional-button text-button <?= h($isExistImage ? 'display-none' : '') ?>"
                                         data-image-kubun="<?= h($category['ｶﾃｺﾞﾘｰCD']) ?>">
                                        登録
                                    </div>
                                    <div id="actionDisableImage_<?= h($categoryKey) ?>"
                                         class="category-additional-button text-button <?= h($isExistImage ? '' : 'display-none') ?>"
                                         data-image-kubun="<?= h($category['ｶﾃｺﾞﾘｰCD']) ?>">
                                        削除
                                    </div>
                                    <div class="category-toggle-button image-button <?= h($isExistImage ? '' : 'display-none') ?>">
                                        <?= $this->AspitFood->toggleIcons("categoryToggleIcon_$categoryKey"); ?>
                                    </div>
                                </div>
                                <input type="hidden" class="category-unique-key" value="<?= h($categoryKey) ?>">
                                <?= $this->AspitFood->hidden("hidExistImage_$categoryKey", ['value' => $isExistImage ? '1' : '0']) ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <tr class="category-group-column category-group-<?= h($categoryKey) ?>">
                        <td class="criteria-cell-label <?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ'] > '' ? 'description' : '') ?>">
                            <div><?= h($item['表示用項目名']); ?></div>
                            <?= $getRequiredIcon($item); ?>
                            <input type="hidden" class="id" value="">
                            <input type="hidden" class="title" value="<?= h($item['表示用項目名']) ?>">
                            <input type="hidden" class="text" value="<?= h($item['注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ']) ?>">
                            <?php //表示項目絞り込み用のhidden ?>
                            <?= Fmf020Define::getHiddenAsFilterColumns($item, true); ?>
                        </td>

                        <?php
                        //画像取得用
                        $imageInfo = $fdbImage->getDataAsImageInfo($item['numberKey']);
                        $baseUrl = $this->Url->image($this->Url->build(['controller' => 'fdb-image', 'action' => 'show-work', 'prefix' => 'food/safety', '_base' => false]));
                        ?>
                        <?php if (!empty($imageInfo)): ?>
                            <?php /* ファイルの表示 */ ?>
                            <td>
                                <div class="fdb-image-area flexbox-flex-start">
                                    <div class="fdb-image-content-<?= h($item['numberKey']) ?> <?= h($imageInfo['exist'] ? '' : 'display-none') ?>">
                                        <?= $this->AspitFood->fdbImageWork($imageInfo['createDateTime'], $imageInfo['gyoshaCode'], $imageInfo['makerCode'], $imageInfo['makerPrivateCode'], $imageInfo['commonShohinCode'], $imageInfo['imageKubun'], $imageInfo['fileCode'], [
                                            'class'            => 'fdb-image-' . $item['numberKey'],
                                            'data-base-url'    => $baseUrl,
                                            'data-image-kubun' => $imageInfo['imageKubun'],
                                            'data-file-code'   => $imageInfo['fileCode'],
                                        ]) ?>
                                        <span class="link-text download-fdb-file"
                                              data-create-date-time="<?= h($imageInfo['createDateTime']) ?>"
                                              data-image-kubun="<?= h($imageInfo['imageKubun']) ?>"
                                              data-file-code="<?= h($imageInfo['fileCode']) ?>"
                                              data-table-type="<?= h($imageInfo['tableType']) ?>">ダウンロード</span>
                                    </div>
                                    <div>
                                        <div class="action-load-layer-image input-additional-button text-button base-color-button"
                                             data-number-key="<?= h($item['numberKey']) ?>"
                                             data-image-kubun="<?= h($imageInfo['imageKubun']) ?>"
                                             data-file-code="<?= h($imageInfo['fileCode']) ?>">
                                            画像登録
                                        </div>
                                    </div>
                                </div>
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
                            <td class="<?= h($fdbImage->getClassForDiffData($item)) ?>">
                                <div class="input-fdb-column flexbox-flex-start">
                                    <div><?= $getInput($fdbImage, $item); ?></div>
                                    <span><?= h($item['注釈']); ?></span>
                                </div>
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

<?php /* ▼▼▼ 入力項目の追加パラメータ ▼▼▼ */ ?>
<?php
$params = $fdbShohin->getFdbInputParams() + $fdbItf->getFdbInputParams() + $fdbUchiwake->getFdbInputParams() + $fdbImage->getFdbInputParams();
?>
<?php foreach ($params as $numberKey => $item): ?>
    <input type="hidden" id="fdbInputParam_<?= h($numberKey) ?>" class="fdb-input-optional-param" value="<?= h($numberKey) ?>"
           data-name="<?= h($item['name']) ?>"
           data-type="<?= h($item['type']) ?>"
           data-max-len="<?= h($item['maxLength']) ?>"
           data-default-val="<?= h($item['defaultValue']) ?>"/>
<?php endforeach; ?>
<?php /* ▲▲▲ 入力項目の追加パラメータ ▲▲▲ */ ?>

<input type="hidden" id="resultCode_loadData" value="<?= h($resultCode) ?>"/>
