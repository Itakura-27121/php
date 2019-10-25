<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Utility\DateTimeUtility;
use App\View\AspitFoodView;

/**
 * 「企業食材」検索レイヤ の検索部
 *
 * ・Viewクラス
 * @var AspitFoodView $this 本当はAjaxViewだがAspitFoodHelperをloadしているので。
 * ・コントローラーで設定したView変数
 * @var array         $requestData
 * @var bool          $isTenpo
 *
 * @version Rev 19.4.4   No.18_015 軽減税率対応(s-57) 新規作成 by 吉村
 */
$this->loadHelper('AspitFood');

$layerCloserClass = 'layer-closer-' . $requestData['layerLevel'];
$formUrl = $this->Url->build(['controller' => 'searchlayer', 'action' => 'loadLayerMeisai', 'prefix' => 'food/api', '_base' => false]);
$today = date_create_immutable('today');
$minYear = $today->modify('-2 year')->format('Y');
$maxYear = $today->modify('+1 year')->format('Y');
$defaultBaseDate = $today->format(DateTimeUtility::DATE);
$mainTitle = '食材検索';
if (array_key_exists('callback', $requestData)) {
    if ($requestData['callback']) {
        $mainTitle = '食材選択';
    }
}
?>
<div id="searchKigyoShokuzai_searchLayer" class="layer-search layer-search-shokuzai">
    <div class="flexbox-flex-end">
        <div>
            <div class="<?= h($layerCloserClass) ?> layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="layer-title-container flexbox-space-between">
        <div class="title-main"><?= h($mainTitle); ?></div>
        <div class="flexbox-flex-end">
            <div id="searchKigyoShokuzai_actionToggleCriteria" class="toggle-criteria-button text-button">
                <span id="searchKigyoShokuzai_actionToggleCriteriaText">検索条件を閉じる</span>
                <span id="searchKigyoShokuzai_actionToggleCriteriaSymbol" class="toggle-symbol">▲</span>
            </div>
        </div>
    </div>
    <div id="searchKigyoShokuzai_messageContainer" class="display-none">
        <div class="flexbox-center">
            <span id="searchKigyoShokuzai_messageText" class="notice-message"></span>
        </div>
    </div>
    <?= $this->Form->create(NULL, ['id' => 'searchKigyoShokuzai_criteriaForm', 'type' => 'post', 'url' => $formUrl]); ?>
    <table id="searchKigyoShokuzai_criteriaTable" class="search-layer-criteria-table">
        <tr>
            <td class="criteria-cell-label">
                <label>表示件数</label>
            </td>
            <td colspan="3">
                <?= $this->AspitFood->numberselect('pageLimit', [5, 10, 15, 20, 25], ['id' => 'searchKigyoShokuzai_pageLimit', 'val' => 10]); ?>
                件
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>大分類</label>
            </td>
            <td>
                <?= $this->AspitFood->select('searchKigyoShokuzai_daibunrui', [], ['class' => 'width-full']) ?>
            </td>
            <td class="criteria-cell-label">
                <label>中分類</label>
            </td>
            <td>
                <?= $this->AspitFood->select('searchKigyoShokuzai_chubunrui', [], ['class' => 'width-full']) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>食材コード</label>
            </td>
            <td colspan="3">
                <div class="flexbox-flex-start">
                    <div id="searchKigyoShokuzai_codeRangeArea">
                        <?= $this->AspitFood->text('searchKigyoShokuzai_codeFrom', 13, ['class' => 'alphabet numeric-13']) ?>
                        ～
                        <?= $this->AspitFood->text('searchKigyoShokuzai_codeTo', 13, ['class' => 'alphabet numeric-13']) ?>
                    </div>
                    <div id="searchKigyoShokuzai_codeListArea" class="display-none">
                        <?= $this->AspitFood->textarea('searchKigyoShokuzai_codeList', 5, ['class' => 'alphabet numeric-13']); ?>
                    </div>
                    <div id="searchKigyoShokuzai_codeMethodContainer">
                        <?= $this->AspitFood->radio('searchKigyoShokuzai_codeMethod', CodeMethod::getList(), ['val' => CodeMethod::VALUE]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>食材名称</label>
            </td>
            <td>
                <div class="row-column">
                    ＊ <?= $this->AspitFood->text('searchKigyoShokuzai_name', 50, ['class' => 'search-name']) ?>
                    ＊
                </div>
            </td>
            <td class="criteria-cell-label">
                <label>規格</label>
            </td>
            <td>
                <div class="row-column">
                    ＊ <?= $this->AspitFood->text('searchKigyoShokuzai_kikaku', 20, ['class' => 'search-name']) ?>
                    ＊
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                取扱食材
            </td>
            <td>
                <span id="searchKigyoShokuzai_useFilterContainer">
                    <?php
                    $useFilterList = [
                        EnableFilter::ALL     => '全て',
                        EnableFilter::ENABLE  => '取扱中',
                        EnableFilter::DISABLE => '取扱終了',
                    ];
                    ?>
                    <?= $this->AspitFood->radio('searchKigyoShokuzai_useFilter', $useFilterList, ['val' => EnableFilter::ENABLE]); ?>
                </span>
            </td>
            <td class="criteria-cell-label">
                オーダーブック登録状況
            </td>
            <td>
                <span id="searchKigyoShokuzai_useFilterContainer">
                    <?php
                    $orderBookFilterList = [
                        ExistsFilter::ALL    => '全て',
                        ExistsFilter::EXISTS => '登録済',
                    ];
                    ?>
                    <?= $this->AspitFood->radio('searchKigyoShokuzai_orderBookFilter', $orderBookFilterList, ['val' => ExistsFilter::ALL]); ?>
                </span>
            </td>
        </tr>
    </table>
    <?php foreach ($requestData as $name => $value): ?>
        <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
    <?php endforeach; ?>
    <?php /*currentSelectedはダミー*/ ?>
    <input type="hidden" name="currentSelected" value=""/>
    <div class="flexbox-space-between">
        <div id="searchKigyoShokuzai_actionClearCriteria" class="clear-layer-criteria-button text-button">
            クリア
        </div>
        <div id="searchKigyoShokuzai_actionSearch" class="request-layer-action-button text-button">
            検索
        </div>
    </div>
    <?= $this->Form->end(); ?>

    <?php /*▼▼▼ 明細ブロック ▼▼▼*/ ?>
    <div id="searchKigyoShokuzai_meisaiContainer"></div>
</div>
