<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「未検品一覧」の明細画面のCTPファイル（スマートフォン用）。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $denpyoTotalData
 * @var PagingItem    $pagingData
 * @var array         $settingList
 * @version Rev 19.4.5   No.18_015 軽減税率対応(s-57) 新規作成(ロジック未実装) by 白水
 * @version Rev 19.4.5   No.18_015 軽減税率対応(s-57) ロジック追加 by 村井
 */

?>

<?php if ($pagingData->total > 0): ?>
    <div id="smartphoneOutputCommandArea" class="flexbox-flex-start">
        <?php if ($settingList['データ出力ボタン表示可否']): ?>
            <div id="commandKickExeDownload_meisaiArea" class="text-button command-button command-important">データ出力</div>
        <?php endif; ?>
    </div>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="detailArea_totalKingaku">
        <table id="denpyoTotalKingakuTable" class="criteria-table">
            <?php if ($requestData['display_taxExcluded'] === '1'): ?>
                <tr>
                    <td class="criteria-cell-label">伝票合計金額(税抜)</td>
                    <td class="cell-criteria-field table-cell-right">
                        <?= h(number_format($denpyoTotalData['伝票合計金額_税抜'])) ?>
                    </td>
                </tr>
            <?php endif; ?>
            <?php if ($requestData['display_uchizeiIncluded'] === '1'): ?>
                <tr>
                    <td class="criteria-cell-label">伝票合計金額(内税込)</td>
                    <td class="cell-criteria-field table-cell-right">
                        <?= h(number_format($denpyoTotalData['伝票合計金額_内税込'])) ?>
                    </td>
                </tr>
            <?php endif; ?>
            <?php if ($requestData['display_taxIncluded'] === '1'): ?>
                <tr>
                    <td class="criteria-cell-label">伝票合計金額(税込)</td>
                    <td class="cell-criteria-field table-cell-right">
                        <?= h(number_format($denpyoTotalData['伝票合計金額_税込'])) ?>
                    </td>
                </tr>
            <?php endif; ?>
        </table>
    </div>

    <div class="color-sample-container">
        <table>
            <tr>
                <td><label class="meisai-cell-notUpdate"></label></td>
                <td><span> 買掛締済、在庫締済、伝票制御等により現在更新処理ができない伝票です</span></td>
            </tr>
            <tr>
                <td><label class="meisai-cell-notShipped"></label></td>
                <td><span> 受注側で未出荷（出荷確定処理がされていない）の伝票です</span></td>
            </tr>
        </table>
    </div>

    <div id="paginationArea_loadMeisai" class="flexbox-flex-start">
        <?= $this->AspitPaginator->toggle_checkbox_on('', 'loadMeisai_'); ?>
        <?= $this->AspitPaginator->toggle_checkbox_off('', 'loadMeisai_'); ?>
    </div>
    <div id="detailArea_loadMeisai">
        <?php foreach ($pagingData->data as $key => $row): ?>
            <?php
            //load_meisai_for_append.ctpと共通でinclude
            include 'load_meisai_included.ctp';
            ?>
        <?php endforeach; ?>
        <div id="loadingWait_loadMeisai" class="width-full flexbox-center display-none">
            <?= $this->AspitFood->loadingWaitIcon(); ?>
        </div>
        <div id="endBlock_loadMeisai" class="display-none">該当する明細情報を全て表示しました。</div>
    </div>
    <div id="dummyBottom_loadMeisai"></div>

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
        $prefixList = ['rowNumber_', 'checkFlag_', 'checkFlagDefault_'];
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

    <?= $this->AspitFood->formCreate(NULL, ['id' => 'scrollForm', 'type' => 'post']); ?>
    <input type="hidden" name="createDateTime" value="<?= $requestData['createDateTime'] ?>"/>
    <input type="hidden" name="limit" value="<?= $pagingData->limit ?>"/>
    <input type="hidden" name="page" value="<?= $pagingData->page ?>"/>
    <input type="hidden" name="summaryKubun" value="<?= $settingList['摘要区分']; ?>"/>
    <input type="hidden" name="remarksKubun" value="<?= $settingList['備考区分']; ?>"/>
    <input type="hidden" name="softMeritUseFlag" value="<?= $settingList['ソフメリ使用フラグ'] ? '1' : '0'; ?>"/>
    <input type="hidden" name="display_taxExcluded" value="<?= $requestData['display_taxExcluded']; ?>"/>
    <input type="hidden" name="display_uchizeiIncluded" value="<?= $requestData['display_uchizeiIncluded']; ?>"/>
    <input type="hidden" name="display_taxIncluded" value="<?= $requestData['display_taxIncluded']; ?>"/>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<?= $this->AspitFood->hidden('resultTotal', ['val' => $pagingData->total]); ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>
