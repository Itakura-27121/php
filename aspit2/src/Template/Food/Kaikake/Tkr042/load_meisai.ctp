<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「支払通知書」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @var string        $existsPreviewTargetOutView
 * @version Rev 19.4.16  No.18_015 軽減税率対応(s-57) 新規作成 by 白水
 * @version Rev 24.7.16  V2A9-856 iOS17・Android13対応（s-1248） by 堺
 */
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div class="flexbox-flex-start">
        <div id="toggle-checkbox-button-area" class="flexbox-flex-start">
            <?= $this->AspitPaginator->toggle_checkbox_on('', 'loadMeisai_'); ?>
            <?= $this->AspitPaginator->toggle_checkbox_off('', 'loadMeisai_'); ?>
        </div>
        <div id="actionPreview" class="text-button action-button">
            プレビュー
        </div>
    </div>
    <div id="paginationArea_loadMeisai" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_'); ?>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td>ﾌﾟﾚﾋﾞｭｰ</td>
                <td>支払先名</td>
                <td>締状態</td>
                <td>処理日時</td>
                <td>出力方法</td>
            </tr>
            </thead>
            <tbody>
            <?php $maxKey = 0; ?>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td class="code">
                        <?= $this->AspitFood->checkbox('previewCheckBox_' . $key, ['class' => 'previewCheckBox check', 'checked' => $row['プレビュー']]); ?>
                        <?= $this->AspitFood->hidden('outputOrder_' . $key, ['val' => $row['出力順']]); ?>
                    </td>
                    <td class="name">
                        <span><?= h($row['支払先名']); ?></span>
                    </td>
                    <td class="kubun">
                        <span><?= h($row['締状態']); ?></span>
                    </td>
                    <td class="amount">
                        <span><?= h($row['処理日時']); ?></span>
                    </td>
                    <td class="rate" style="white-space: nowrap;">
                        <?php
                        $outputMethodOptions = [
                            '1' => '明細無し',
                            '2' => '店舗単位',
                            '0' => '伝票単位',
                        ];
                        ?>
                        <?= $this->AspitFood->radio('outputMethod_' . $key, $outputMethodOptions, ['val' => $row['出力方法']]); ?>
                    </td>
                </tr>
                <?php $maxKey = $key; ?>
            <?php endforeach; ?>
            <?= $this->AspitFood->hidden('maxKey', ['value' => $maxKey]) ?>
            </tbody>
        </table>
    </div>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <?php
    /**
     * hidden要素を作成する必要があるかどうかの判定
     *
     * @param string $name 名称
     * @return bool hidden要素を作成する必要があるときTrue
     */
    $needCreateHiddenElements = function (string $name) {
        //ページネーション部などの要素
        $nameList = ['page', 'limit', 'aspitDummy', 'maxKey', 'detailCount', 'shoriMode'];
        if (in_array($name, $nameList)) {
            return false;
        }
        //画面入力要素のためhidden値として持たない明細部の要素
        $prefixList = ['previewCheckBox_', 'outputOrder_', 'outputMethod_'];
        foreach ($prefixList as $prefix) {
            if (strpos($name, $prefix) === 0) {
                return false;
            }
        }
        return true;
    };
    ?>
    <?php foreach ($requestData as $name => $value): ?>
        <?php if ($needCreateHiddenElements($name)): ?>
            <?php if (is_array($value)): ?>
                <input type="hidden" name="<?= h($name) ?>" value="<?= h(implode(',', $value)) ?>"/>
            <?php else: ?>
                <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
            <?php endif; ?>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->hidden('shimeDayFirstSelected', ['val' => '', 'id' => 'shimeDayFirstSelected']); ?>
    <?= $this->AspitFood->hidden('shiiresakiFirstSelected', ['val' => '', 'id' => 'shiiresakiFirstSelected']); ?>
    <?= $this->AspitFood->formEnd(); ?>
    <div id="paginationArea_loadMeisaiUnder" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisaiUnder_'); ?>
    </div>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>
<input type="hidden" id="existsPreviewTargetOutView" value="<?= h($existsPreviewTargetOutView) ?>"/>

