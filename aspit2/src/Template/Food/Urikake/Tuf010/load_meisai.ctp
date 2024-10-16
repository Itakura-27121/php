<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「売掛照合」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $meisaiFormData
 * @var bool          $isDisplayDeleteRelease
 * @var bool          $isDisplayConfirm
 * @var PagingItem    $pagingData
 * @version  Rev 24.10.10 V2A9-1056 売掛照合と買掛照合のPHP化対応（s-1333） 新規作成 by 森口・高柳
 */
$deleteExpectedFood = $meisaiFormData['deleteExpectedFood'];
$toggleCheckboxTitlePrefix = ($deleteExpectedFood === ExistsFilter::EXISTS || $isDisplayConfirm) ? 'ページ内' : '';
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<?php if ($pagingData->total > 0): ?>
    <div class="color-sample-container flexbox-space-between">
        <div class="denpyo-cell-mishukka"></div>
        <span class="separator">：</span>
        <span class="denpyo-cell-detail">未出荷</span>
        <div class="denpyo-cell-mikenpin"></div>
        <span class="separator">：</span>
        <span class="denpyo-cell-detail">未検品</span>
        <span class="column">赤字</span>
        <span class="separator">：</span>
        <span class="detail">売掛月度違い</span>
    </div>

    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadMeisai" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_', $isDisplayDeleteRelease ? 'ページ内' : ''); ?>
    </div>
    <?php /* TODO ▼▼▼ダミーべた書き中▼▼▼*/ ?>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="uriage-date">売上日</td>
                <td class="shukka-date">出荷日</td>
                <td class="kigyo-name">企業名</td>
                <td class="tenpo-code">店舗CD</td>
                <td class="tenpo-name">店舗名</td>
                <td class="denpyo-number">伝票番号</td>
                <td class="shukka-taxExcluded">出荷税抜金額</td>
                <td class="shukka-taxOnly">出荷消費税</td>
                <td class="kaikake-taxExcluded">買掛税抜金額</td>
                <td class="kaikake-taxOnly">買掛消費税</td>
                <td class="difference-taxExcluded">差異税抜金額</td>
                <td class="difference-taxOnly">差異消費税</td>
                <td class="difference-total">差異金額累計</td>
                <td class="jisha-denpyo-number">自社伝票番号</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td class="uriage-date">
                        <span><?= h($row['売上日']) ?></span>
                    </td>
                    <td class="shukka-date">
                        <span><?= h($row['出荷日']) ?></span>
                    </td>
                    <td class="kigyo-name">
                        <span><?= h($row['企業略称']) ?></span>
                    </td>
                    <td class="tenpo-code">
                        <span><?= h($row['店舗CD']) ?></span>
                    </td>
                    <td class="tenpo-name">
                        <span><?= h($row['店舗名称']) ?></span>
                    </td>
                    <td class="denpyo-number">
                        <span class="link-text" data-key="<?= $key ?>"><?= h($row['企業伝票番号']) ?></span>
                        <input type="hidden" name="key" value="<?= h($key) ?>"/>
                    </td>
                    <td class="shukka-taxExcluded">
                        <span>88888888</span>
                    </td>
                    <td class="shukka-taxOnly">
                        <span>88888888</span>
                    </td>
                    <td class="kaikake-taxExcluded">
                        <span>88888888</span>
                    </td>
                    <td class="kaikake-taxOnly">
                        <span>88888888</span>
                    </td>
                    <td class="difference-taxExcluded">
                        <span>88888888</span>
                    </td>
                    <td class="difference-taxOnly">
                        <span>88888888</span>
                    </td>
                    <td class="difference-total">
                        <span>88888888</span>
                    </td>
                    <td class="jisha-denpyo-number">
                        <span>88888888</span>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php /* TODO ▲▲▲ダミーべた書き中▲▲▲*/ ?>
    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <?php
    /**
     * meisaiFormに含まれる名称かどうか判定
     *
     * @param string $name 名称
     * @return bool meisaiFormに含まれる名称の場合true
     */
    $includeFormName = function (string $name) {
        $nameList = ['page', 'limit', 'aspitDummy', 'key', 'detailCount'];
        if (in_array($name, $nameList)) {
            return true;
        }
        $prefixList = ['code_', 'name_', 'kubun_', 'amount_', 'rate_', 'fileName_', 'deleteFlag_'];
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
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

    <div id="paginationArea_loadMeisai_footer" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisaiUnder_', $toggleCheckboxTitlePrefix); ?>
    </div>

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

