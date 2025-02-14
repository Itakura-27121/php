<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「訂正伝票・削除履歴画面」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @var string        $shiiresakiNameKubun
 * @var bool          $isShiiresaki
 * @var string        $createDateTime
 * @version  Rev 24.11.22 V2A9-868 納品明細書の改正電子帳簿保存法対応（s-1257） 新規作成 by 山下
 */

$this->loadHelper('AspitFood');

if ($isShiiresaki) {
    $dateLabel = '売上日';
    $kingakuLabel = '出荷金額';
} else {
    $dateLabel = '精算仕入日';
    $kingakuLabel = '仕入金額';
}

?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="checkButtonArea_loadMeisai" class="flexbox-flex-start">
        <div id="all_toggleOn" class="toggle-checkbox-button text-button">全選択</div>
        <div id="all_toggleOff" class="toggle-checkbox-button text-button">全選択解除</div>
        <?= $this->AspitPaginator->toggle_checkbox_on('ページ内', 'loadMeisai_'); ?>
        <?= $this->AspitPaginator->toggle_checkbox_off('ページ内', 'loadMeisai_'); ?>
        <div id="loadMeisai_preview" class="pagination-button text-button">データ出力</div>
    </div>
    <div id="paginationArea_loadMeisai" class="flexbox-space-between width-full">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_'); ?>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="is-output">出力</td>
                <td class="denpyo-no">伝票番号</td>
                <td class="kubun">区分</td>
                <td class="target-date"><?= $dateLabel ?></td>
                <?php if ($isShiiresaki): ?>
                    <td class="kigyo-name">企業名</td>
                    <td class="fc-owner-name">FCｵｰﾅｰ企業名</td>
                    <td class="tenpo-name">店舗名</td>
                    <td class="bumon-name">部門名</td>
                <?php else: ?>
                    <td class="tenpo-name">店舗名</td>
                    <td class="bumon-name">部門名</td>
                    <td class="shiiresaki-name">仕入先名</td>
                <?php endif; ?>
                <td class="kingaku"><?= $kingakuLabel ?></td>
                <td class="revision-no">改訂番号</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td class="is-output">
                        <?= $this->AspitFood->checkbox('isOutput_' . $key, ['class' => 'is-output', 'checked' => $row['出力']]); ?>
                    </td>
                    <td class="denpyo-no">
                        <span class="link-text" data-denpyo-no="<?= h($row['伝票番号']); ?>" data-kigyo-code="<?= h($row['企業CD']) ?>">
                            <?= h($row['伝票番号']) ?>
                            <input type="hidden" name="hidDenpyoNo" id="hidDenpyoNo"
                                   value="<?= h($row['伝票番号']) ?>"/>
                        </span>
                    </td>
                    <td class="kubun">
                        <?= $row['区分'] == '1' ? '返品' : '' ?>
                    </td>
                    <td class="target-date">
                        <?= $isShiiresaki ? h($row['売上日']) : h($row['精算仕入日']) ?>
                    </td>
                    <?php if ($isShiiresaki): ?>
                        <td class="kigyo-name">
                            <?= h($row['企業名']) ?>
                        </td>
                        <td class="fc-owner-name">
                            <?= h($row['FCｵｰﾅｰ企業名']) ?>
                        </td>
                        <td class="tenpo-name">
                            <?= h($row['店舗名']) ?>
                        </td>
                        <td class="bumon-name">
                        <?= h($row['部門名']) ?>
                    <?php else: ?>
                        <td class="tenpo-name">
                            <?= h($row['店舗名']) ?>
                        </td>
                        <td class="bumon-name">
                            <?= h($row['部門名']) ?>
                        </td>
                        <td class="shiiresaki-name">
                            <?= h($row['仕入先名']) ?>
                        </td>
                    <?php endif; ?>
                    <td class="kingaku">
                        <?php if ($isShiiresaki): ?>
                            <?php if ($row['金額表示ﾌﾗｸﾞ']): ?>
                                <?= number_format_trim_zero($row['出荷金額'], 2, true) ?>
                            <?php endif; ?>
                        <?php else: ?>
                            <?= number_format_trim_zero($row['仕入金額'], 2, true) ?>
                        <?php endif; ?>
                    </td>
                    <td class="revision-no">
                        <?= h($row['改訂番号']) ?>
                    </td>
                </tr>
                <?= $this->AspitFood->hidden('rowNumber_' . $key, ['val' => $row['行番号']]); ?>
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
        $nameList = ['page', 'limit', 'aspitDummy', 'key', 'detailCount'];
        if (in_array($name, $nameList)) {
            return true;
        }
        $prefixList = ['isOutput_', 'rowNumber_'];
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
    <?php foreach ($requestData['tenpo'] as $value): ?>
        <input type="hidden" name="tenpo[]" value="<?= h($value) ?>"/>
    <?php endforeach; ?>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>
<input type="hidden" id="shiiresakiNameKubun" value="<?= $shiiresakiNameKubun ?>"/>
<input type="hidden" id="createDateTime" name="createDateTime" value="<?= h($createDateTime) ?>">
