<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「買掛照合」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 24.10.10 V2A9-1056 売掛照合と買掛照合のPHP化対応（s-1333） 新規作成 by 森口・高柳
 */


/**
 * 背景色,文字色を変えるクラスの取得
 *
 * @param array $row
 * @return string
 */
function getTrClass(array $row): string
{
    $trClass = '';
    if (($row['買掛月度違いﾌﾗｸﾞ']) == 1) {
        $trClass = 'difference-kaikakeGetsudo';
    }
    if (is_null($row['売上日'])) {
        $trClass = $trClass . ' mi_shukka';
    } elseif (is_null($row['精算仕入日'])) {
        $trClass = $trClass . ' mi_kenpin';
    }
    return $trClass;
}

?>

<?php if ($pagingData->total > 0): ?>
    <div class="color-sample-container">
        <div class="sample-container">
            <span class="denpyo-cell-mi_shukka"></span>
            <span class="denpyo-cell-detail">：&nbsp;&nbsp; 未出荷</span>
        </div>
        <div class="sample-container">
            <span class="denpyo-cell-mi_kenpin"></span>
            <span class="denpyo-cell-detail">：&nbsp;&nbsp; 未検品</span>
        </div>
        <div class="sample-container">
            <span class="column">赤字</span>
            <span class="detail">：&nbsp;&nbsp; 買掛月度違い</span>
        </div>
    </div>

    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadMeisai" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_'); ?>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="seisan-shiire-date">精算仕入日</td>
                <td class="shiire-date">仕入日</td>
                <?php if ($requestData['fcmode'] <> FcMode::NORMAL): ?>
                    <td class="kigyo-name">企業名</td>
                <?php endif; ?>
                <td class="tenpo-code">店舗コード</td>
                <td class="tenpo-name">店舗名</td>
                <td class="shiiresaki-name">仕入先</td>
                <td class="denpyo-number">伝票番号</td>
                <td class="shukka-taxExcluded">出荷税抜金額</td>
                <td class="shukka-taxOnly">出荷消費税</td>
                <td class="kaikake-taxExcluded">買掛税抜金額</td>
                <td class="kaikake-taxOnly">買掛消費税</td>
                <td class="difference-taxExcluded">差異税抜金額</td>
                <td class="difference-taxOnly">差異消費税</td>
                <td class="difference-total">差異金額累計</td>
                <td class="jisha-denpyo-number">仕入先伝票番号</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr class="<?= getTrClass($row) ?>">
                    <td class="seisan-shiire-date table-cell-center">
                        <span><?= h($row['精算仕入日'] ?: $row['売上日']) ?></span>
                    </td>
                    <td class="shiire-date table-cell-center">
                        <span><?= h($row['仕入日']) ?></span>
                    </td>
                    <?php if ($requestData['fcmode'] <> FcMode::NORMAL): ?>
                        <td class="kigyo-name">
                            <span><?= h($row['企業略称']) ?></span>
                        </td>
                    <?php endif; ?>
                    <td class="tenpo-code table-cell-right">
                        <span><?= h($row['店舗CD']) ?></span>
                    </td>
                    <td class="tenpo-name">
                        <span><?= h($row['店舗名称']) ?></span>
                    </td>
                    <td class="shiiresaki-name">
                        <span><?= h($row['仕入先略称']) ?></span>
                    </td>
                    <td class="denpyo-number table-cell-right">
                        <span class="link-text" data-row-number="<?= $row['行番号'] ?>"><?= h($row['企業伝票番号']) ?></span>
                    </td>
                    <td class="shukka-taxExcluded table-cell-right">
                        <span>
                            <?= number_format($row['出荷税抜金額']) ?>
                        </span>
                    </td>
                    <td class="shukka-taxOnly table-cell-right">
                        <span>
                            <?= number_format($row['出荷消費税']) ?>
                        </span>
                    </td>
                    <td class="kaikake-taxExcluded table-cell-right">
                        <span>
                            <?= number_format($row['買掛税抜金額']) ?>
                        </span>
                    </td>
                    <td class="kaikake-taxOnly table-cell-right">
                        <span>
                            <?= number_format($row['買掛消費税']) ?>
                        </span>
                    </td>
                    <td class="difference-taxExcluded table-cell-right">
                        <span>
                            <?= number_format($row['差異税抜金額']) ?>
                        </span>
                    </td>
                    <td class="difference-taxOnly table-cell-right">
                        <span>
                            <?= number_format($row['差異消費税']) ?>
                        </span>
                    </td>
                    <td class="difference-total table-cell-right">
                        <span>
                            <?php if ($requestData['kingakuDisplayKubun'] == '0'): ?>
                                <?= number_format($row['差異累計金額_本部']) ?>
                            <?php else: ?>
                                <?= number_format($row['差異累計金額_店舗']) ?>
                            <?php endif; ?>
                        </span>
                    </td>
                    <td class="jisha-denpyo-number table-cell-right">
                        <span><?= h($row['仕入先企業伝票番号']) ?></span>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div class="color-sample-container">
            <div class="sample-container">
                <span class="denpyo-cell-mi_shukka"></span>
                <span class="denpyo-cell-detail">：&nbsp;&nbsp; 未出荷</span>
            </div>
            <div class="sample-container">
                <span class="denpyo-cell-mi_kenpin"></span>
                <span class="denpyo-cell-detail">：&nbsp;&nbsp; 未検品</span>
            </div>
            <div class="sample-container">
                <span class="column">赤字</span>
                <span class="detail">：&nbsp;&nbsp; 買掛月度違い</span>
            </div>
        </div>
    </div>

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

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

