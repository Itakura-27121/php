<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Utility\DateTimeUtility;
use App\View\AspitFoodView;

/**
 * 「仕入先食材」検索レイヤ の検索部
 *
 * ・Viewクラス
 * @var AspitFoodView $this 本当はAjaxViewだがAspitFoodHelperをloadしているので。
 * ・コントローラーで設定したView変数
 * @var array         $requestData
 * @var bool          $isTenpo
 *
 * @version Rev 19.4.4   No.18_015 軽減税率対応(s-57) 新規作成 by 吉村
 * @version Rev 23.12.18 V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 廣瀬
 */
$this->loadHelper('AspitFood');

$requestData += [
    'layerLevel'           => 3,
    'deliveryPatternFixed' => 0,
    'deliveryPatternCode'  => '',
    'deliveryPatternName'  => '',
];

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
if ($requestData['deliveryPatternFixed']) {
    if ($requestData['deliveryPatternCode'] > '' && $requestData['deliveryPatternName'] > '') {
        //OK
    } else {
        $requestData['deliveryPatternFixed'] = 0;
    }
}
?>
<div id="searchShiiresakiShokuzai_searchLayer" class="layer-search layer-search-shokuzai">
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
            <div id="searchShiiresakiShokuzai_actionToggleCriteria" class="toggle-criteria-button text-button">
                <span id="searchShiiresakiShokuzai_actionToggleCriteriaText">検索条件を閉じる</span>
                <span id="searchShiiresakiShokuzai_actionToggleCriteriaSymbol" class="toggle-symbol">▲</span>
            </div>
        </div>
    </div>
    <div id="searchShiiresakiShokuzai_messageContainer" class="display-none">
        <div class="flexbox-center">
            <span id="searchShiiresakiShokuzai_messageText" class="notice-message"></span>
        </div>
    </div>
    <?= $this->Form->create(NULL, ['id' => 'searchShiiresakiShokuzai_criteriaForm', 'type' => 'post', 'url' => $formUrl]); ?>
    <table id="searchShiiresakiShokuzai_criteriaTable" class="search-layer-criteria-table">
        <tr>
            <td class="criteria-cell-label">
                表示件数
            </td>
            <td colspan="3">
                <?php /*仕入先食材検索レイヤは50と100も追加*/ ?>
                <?= $this->AspitFood->numberselect('pageLimit', [5, 10, 15, 20, 25, 50, 100], ['id' => 'searchShiiresakiShokuzai_pageLimit', 'val' => 10]); ?>
                件
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                大分類
            </td>
            <td>
                <?= $this->AspitFood->select('searchShiiresakiShokuzai_daibunrui', [], ['class' => 'width-full']) ?>
            </td>
            <td class="criteria-cell-label">
                中分類
            </td>
            <td>
                <?= $this->AspitFood->select('searchShiiresakiShokuzai_chubunrui', [], ['class' => 'width-full']) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                食材コード
            </td>
            <td colspan="3">
                <div class="flexbox-flex-start">
                    <div id="searchShiiresakiShokuzai_codeRangeArea">
                        <?= $this->AspitFood->text('searchShiiresakiShokuzai_codeFrom', 13, ['class' => 'alphabet numeric-13']) ?>
                        ～
                        <?= $this->AspitFood->text('searchShiiresakiShokuzai_codeTo', 13, ['class' => 'alphabet numeric-13']) ?>
                    </div>
                    <div id="searchShiiresakiShokuzai_codeListArea" class="display-none">
                        <?= $this->AspitFood->textarea('searchShiiresakiShokuzai_codeList', 5, ['class' => 'alphabet numeric-13']); ?>
                    </div>
                    <div id="searchShiiresakiShokuzai_codeMethodContainer">
                        <?= $this->AspitFood->radio('searchShiiresakiShokuzai_codeMethod', CodeMethod::getList(), ['val' => CodeMethod::VALUE]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                食材名称
            </td>
            <td>
                <div class="row-column">
                    ＊ <?= $this->AspitFood->text('searchShiiresakiShokuzai_name', 50, ['class' => 'search-name']) ?>
                    ＊
                </div>
            </td>
            <td class="criteria-cell-label">
                規格
            </td>
            <td>
                <div class="row-column">
                    ＊ <?= $this->AspitFood->text('searchShiiresakiShokuzai_kikaku', 20, ['class' => 'search-name']) ?>
                    ＊
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                取扱食材
            </td>
            <td>
                <span id="searchShiiresakiShokuzai_useFilterContainer">
                    <?php
                    $useFilterList = [
                        EnableFilter::ALL     => '全て',
                        EnableFilter::ENABLE  => '取扱中',
                        EnableFilter::DISABLE => '取扱終了',
                    ];
                    ?>
                    <?= $this->AspitFood->radio('searchShiiresakiShokuzai_useFilter', $useFilterList, ['val' => EnableFilter::ENABLE]); ?>
                </span>
            </td>
            <td class="criteria-cell-label">
                配送パターン
            </td>
            <td>
                <?php if ($requestData['deliveryPatternFixed']): ?>
                    <?= h($requestData['deliveryPatternName']) ?>
                    <?= $this->AspitFood->hidden('searchShiiresakiShokuzai_shiiresakiDeliveryPattern', ['val' => $requestData['deliveryPatternCode']]) ?>
                <?php else: ?>
                    <?= $this->AspitFood->select('searchShiiresakiShokuzai_shiiresakiDeliveryPattern', [], ['class' => 'width-full']) ?>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                オーダーブック登録状況
            </td>
            <td colspan="3">
                <span id="searchShiiresakiShokuzai_useFilterContainer">
                    <?php
                    $orderBookFilterList = [
                        ExistsFilter::ALL    => '全て',
                        ExistsFilter::EXISTS => '登録済',
                    ];
                    ?>
                    <?= $this->AspitFood->radio('searchShiiresakiShokuzai_orderBookFilter', $orderBookFilterList, ['val' => ExistsFilter::ALL]); ?>
                </span>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                食材の絞込
            </td>
            <td colspan="3">
                <span id="searchShiiresakiShokuzai_shokuzaiFilterContainer">
                    <label>
                        <?= $this->AspitFood->checkbox('searchShiiresakiShokuzai_futeikan', []); ?>
                        不定貫
                    </label>
                    <label>
                        <?= $this->AspitFood->checkbox('searchShiiresakiShokuzai_denpyoMeisaiInputTargetRequired', []); ?>
                        伝票明細入力対象（必須）
                    </label>
                    <label>
                        <?= $this->AspitFood->checkbox('searchShiiresakiShokuzai_denpyoMeisaiInputTargetOptional', []); ?>
                        伝票明細入力対象（任意）
                    </label>
                </span>
            </td>
        </tr>
        <?php if ($requestData['showChoaiSaki']): ?>
            <tr>
                <td class="criteria-cell-label">
                    帳合先
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->select('searchShiiresakiShokuzai_choaiSaki', [], ['class' => 'width-full']) ?>
                </td>
            </tr>
        <?php endif; ?>
    </table>
    <?php foreach ($requestData as $name => $value): ?>
        <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
    <?php endforeach; ?>
    <?php /*currentSelectedはダミー*/ ?>
    <input type="hidden" name="currentSelected" value=""/>
    <div class="flexbox-space-between">
        <div id="searchShiiresakiShokuzai_actionClearCriteria" class="clear-layer-criteria-button text-button">
            クリア
        </div>
        <div id="searchShiiresakiShokuzai_actionSearch" class="request-layer-action-button text-button">
            検索
        </div>
    </div>
    <?= $this->Form->end(); ?>

    <?php /*▼▼▼ 明細ブロック ▼▼▼*/ ?>
    <div id="searchShiiresakiShokuzai_meisaiContainer">
    </div>
</div>
