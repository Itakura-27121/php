<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「日報内訳・明細入力マスタ(POS非連動)」の明細表示処理のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 22.9.20  V2A9-306 売上日報入力の機能追加 新規作成 by 川上
 */
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadMeisai" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_'); ?>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="inputSettings">入力設定</td>
                <td class="outputSettings">営業日報<br>出力設定</td>
                <td class="tenpoCode">店舗コード</td>
                <td class="tenpoName">店舗名称</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td class="<?= $row['店舗CD'] == "0" ? "inputSettings_0" : "inputSettings" ?>">
                        <div id="loadLayerView03_<?= h($row['店舗CD']) ?>"
                             class="reset-criteria-button text-button loadLayerView03"
                             data-tenpo-code="<?= $row['店舗CD'] ?>">
                            <?= $row['入力設定'] == "1" ? "設定有" : "設定無" ?>
                        </div>
                    </td>
                    <td class="<?= $row['店舗CD'] == "0" ? "outputSettings_0" : "outputSettings" ?>">
                        <div id="loadLayerView05_<?= h($row['店舗CD']) ?>"
                             class="reset-criteria-button text-button loadLayerView05"
                             data-tenpo-code="<?= $row['店舗CD'] ?>">
                            <?= $row['出力設定'] == "1" ? "設定有" : "設定無" ?>
                        </div>
                    </td>
                    <?php if ($row['店舗CD'] == "0"): ?>
                        <td colspan="2" class="tenpoCode_0">
                            <span>企業基本設定</span>
                            <input type="hidden" name="key" value="<?= h($key) ?>"/>
                            <?= $this->AspitFood->hidden('code_' . $key, ['val' => $row['店舗CD']]); ?>
                        </td>
                    <?php else: ?>
                        <td class="tenpoCode">
                            <span><?= h($row['店舗CD']) ?></span>
                            <input type="hidden" name="key" value="<?= h($key) ?>"/>
                            <?= $this->AspitFood->hidden('code_' . $key, ['val' => $row['店舗CD']]); ?>
                        </td>
                        <td class="tenpoName">
                            <span><?= h($row['店舗名称']) ?></span>
                            <input type="hidden" name="key" value="<?= h($key) ?>"/>
                            <?= $this->AspitFood->hidden('code_' . $key, ['val' => $row['店舗CD']]); ?>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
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
        $nameList = ['page', 'limit', 'aspitDummy', 'key', 'detailCount', 'tenpoCodeList'];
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
    <input type="hidden" name="tenpoCodeList" value="<?= implode(',', $requestData['tenpoCodeList']) ?>"/>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

