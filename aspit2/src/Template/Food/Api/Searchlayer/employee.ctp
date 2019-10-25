<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\NameMethod;
use App\Common\Utility\DateTimeUtility;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this 本当はAjaxViewだがAspitFoodHelperをloadしているので。
 * ・コントローラーで設定したView変数
 * @var mixed[]       $requestData
 * @var bool          $isTenpo
 */
$this->loadHelper('AspitFood');

$layerCloserClass = 'layer-closer-' . $requestData['layerLevel'];
$formUrl = $this->Url->build(['controller' => 'searchlayer', 'action' => 'loadLayerMeisai', 'prefix' => 'food/api', '_base' => false]);
$today = date_create_immutable('today');
$minYear = $today->modify('-2 year')->format('Y');
$maxYear = $today->modify('+1 year')->format('Y');
$defaultBaseDate = $today->format(DateTimeUtility::DATE);
?>
<div class="layer-search">
    <div class="flexbox-flex-end">
        <div>
            <div class="<?= h($layerCloserClass) ?> layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="layer-title-container flexbox-flex-start">
        <div class="title-main">従業員検索</div>
    </div>
    <div id="searchEmployee_messageContainer" class="display-none">
        <div class="flexbox-center">
            <span id="searchEmployee_messageText" class="notice-message"></span>
        </div>
    </div>
    <?= $this->Form->create(NULL, ['id' => 'searchEmployee_criteriaForm', 'type' => 'post', 'url' => $formUrl]); ?>
    <table id="searchEmployee_criteriaTable" class="search-layer-criteria-table">
        <tr>
            <td class="criteria-cell-label">
                <label>表示件数</label>
            </td>
            <td>
                <?= $this->AspitFood->numberselect('pageLimit', [5, 10, 15, 20, 25], ['id' => 'searchEmployee_pageLimit', 'val' => 10]); ?>
                件
            </td>
        </tr>
        <?php if (!$isTenpo): ?>
            <tr>
                <td class="criteria-cell-label">
                    <label>店舗名</label>
                </td>
                <td>
                    <?= $this->AspitFood->select('searchEmployee_tenpo', [], ['class' => 'width-full']) ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label">
                <label>部署名</label>
            </td>
            <td>
                <?= $this->AspitFood->select('searchEmployee_busho', [], ['class' => 'width-full']) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>従業員コード</label>
            </td>
            <td>
                <?= $this->AspitFood->text('searchEmployee_codeFrom', 8, ['class' => 'numeric-8']) ?>
                ～
                <?= $this->AspitFood->text('searchEmployee_codeTo', 8, ['class' => 'numeric-8']) ?>
                <span id="searchEmployee_codeMethodContainer">
                    <?= $this->AspitFood->radio('searchEmployee_codeMethod', CodeMethod::getLimitedList(), ['val' => CodeMethod::VALUE]); ?>
                </span>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>氏名</label>
            </td>
            <td>
                <div class="row-column">
                    ＊ <?= $this->AspitFood->text('searchEmployee_name', 50, ['class' => 'search-layer-criteria-name']) ?>
                    ＊
                </div>
                <div class="row-column" id="searchEmployee_nameMethodContainer">
                    <?= $this->AspitFood->radio('searchEmployee_nameMethod', NameMethod::getList(), ['val' => NameMethod::FUZZY_SEARCH]); ?>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>基準日</label>
            </td>
            <td>
                <span id="searchEmployee_baseDateContainer">
                    <?= $this->AspitFood->nengappi('searchEmployee_baseDate', $minYear, $maxYear, $defaultBaseDate) ?>
                </span>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>表示対象</label>
            </td>
            <td>
                <span id="searchEmployee_filterTypeContainer">
                    <?= $this->AspitFood->radio('searchEmployee_filterType', ['0' => '所属のみ', '1' => '応援のみ', '9' => '全員'], ['val' => '0']); ?>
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
        <div id="searchEmployee_actionClearCriteria" class="clear-layer-criteria-button text-button">
            クリア
        </div>
        <div id="searchEmployee_actionSearch" class="request-layer-action-button text-button">
            検索
        </div>
    </div>
    <?= $this->Form->end(); ?>

    <?php /*▼▼▼ 明細ブロック ▼▼▼*/ ?>
    <div id="searchEmployee_meisaiContainer">
    </div>
</div>
