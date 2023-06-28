<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「FC請求処理」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 23.6.26  V2A9-72 FC請求の適格請求書対応（s-1017） 新規作成 by 吉村
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<?php if ($pagingData->total > 0): ?>
    <div class="guide-box-container flexbox-flex-start">
        <div>
            <div class="guide-box guide-box-never">&nbsp;</div>
            ：請求処理が未実行
        </div>
        <div>&nbsp;</div>
        <div>
            <div class="guide-box guide-box-confirmed">&nbsp;</div>
            ：確定済み
        </div>
    </div>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadMeisai" class="flexbox-space-between">
        <div class="flexbox-flex-start">
            <div id="loadMeisai_allToggleOn" class="toggle-checkbox-button text-button">全件選択</div>
            <div id="loadMeisai_allToggleOff" class="toggle-checkbox-button text-button">全件選択解除</div>
            <?= $this->AspitPaginator->toggle_checkbox_on('ページ内', 'loadMeisai_'); ?>
            <?= $this->AspitPaginator->toggle_checkbox_off('ページ内', 'loadMeisai_'); ?>
            <?= $this->AspitPaginator->first($pagingData, 'loadMeisai_'); ?>
            <?= $this->AspitPaginator->prev($pagingData, 'loadMeisai_'); ?>
            <div class="pagination-page">
                <?= $this->AspitPaginator->page($pagingData, 'loadMeisai_'); ?>
                <?= $this->AspitPaginator->total($pagingData, 'loadMeisai_'); ?>
            </div>
            <?= $this->AspitPaginator->next($pagingData, 'loadMeisai_'); ?>
            <?= $this->AspitPaginator->last($pagingData, 'loadMeisai_'); ?>
        </div>
        <div class="flexbox-flex-end">
            <div class="pagination-limit">
                <?= $this->AspitPaginator->limit($pagingData, 'loadMeisai_'); ?>
            </div>
        </div>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="published">発行</td>
                <td class="target-flag">処理</td>
                <td class="kigyo-code">企業コード</td>
                <td class="kigyo-name">企業名称</td>
                <td class="tenpo-count">店舗数</td>
                <td class="seikyu-sho-kubun">請求書区分</td>
                <td class="seikyu-sho-number">請求書番号</td>
                <td class="seikyu-sho-kingaku">請求書予定額</td>
                <td class="className">買掛締</td>
                <td class="remarks">備考</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <?php
                //TODO: 一括かどうか
                $isBulk = ($key == 3 || $key == 5 || $key == 7);
                if ($isBulk) {
                    //一括
                    $trClass = 'row-bulk';
                    $rowspan = 1;
                } else {
                    //仕入分とその他で分割
                    $trClass = 'row-split';
                    $rowspan = 2;
                }
                //TODO: 請求処理が未実行かどうか
                $isNever = ($key < 2);
                if ($isNever) {
                    $trClass .= ' row-never';
                }
                //TODO: 確定済みかどうか
                $isConfirmed = ($key > 5);
                if ($isConfirmed) {
                    $trClass .= ' row-confirmed';
                }
                ?>
                <tr class="<?= $trClass ?>">
                    <td class="published" rowspan="<?= $rowspan ?>">
                        済
                        <input type="hidden" name="key" value="<?= h($key) ?>"/>
                    </td>
                    <td class="target-flag" rowspan="<?= $rowspan ?>">
                        <?php //TODO ?= $this->AspitFood->checkbox('targetFlag_' . $key, ['class' => 'target-flag', 'checked' => $row['処理対象フラグ']]); ?>
                        <?= $this->AspitFood->checkbox('targetFlag_' . $key, ['class' => 'target-flag', 'checked' => false]); ?>
                    </td>
                    <td class="kigyo-code" rowspan="<?= $rowspan ?>">
                        12345678
                    </td>
                    <td class="kigyo-name" rowspan="<?= $rowspan ?>">
                        企業名称
                    </td>
                    <td class="tenpo-count" rowspan="<?= $rowspan ?>">
                        9999
                    </td>
                    <td class="seikyu-sho-kubun">
                        仕入分
                    </td>
                    <td class="seikyu-sho-number">
                        <span class="link-text">999999999</span>
                    </td>
                    <td class="seikyu-sho-kingaku">
                        <span class="link-text">99,999,999</span>
                    </td>
                    <td class="kaikake-shime" rowspan="<?= $rowspan ?>">
                        済
                    </td>
                    <td class="remarks" rowspan="<?= $rowspan ?>">
                        仕入分消費税計算を伝票単位で行うことが出来ません。請求書単位で計算します。
                    </td>
                </tr>
                <?php if ($rowspan === 2): ?>
                    <tr class="<?= $trClass ?>">
                        <td class="seikyu-sho-kubun">
                            その他
                        </td>
                        <td class="seikyu-sho-number">
                            <span class="link-text">999999999</span>
                        </td>
                        <td class="seikyu-sho-kingaku">
                            <span class="link-text">99,999,999</span>
                        </td>
                    </tr>
                <?php endif; ?>
                <tr class="display-none">
                    <td class="code">
                        <span><?= h($row['プロトタイプCD']) ?></span>
                        <?= $this->AspitFood->hidden('code_' . $key, ['val' => $row['プロトタイプCD']]); ?>
                    </td>
                    <td class="name">
                        <?= $this->AspitFood->text('name_' . $key, 30, ['class' => 'width-full', 'val' => $row['プロトタイプ名称']]); ?>
                    </td>
                    <td class="kubun">
                        <?= $this->AspitFood->radio('kubun_' . $key, ExistsFilter::getList(), ['val' => $row['プロトタイプ区分']]); ?>
                    </td>
                    <td class="amount">
                        <?= $this->AspitFood->text('amount_' . $key, 8, ['class' => 'numeric-8', 'val' => $row['プロトタイプ数量']]); ?>
                    </td>
                    <td class="rate">
                        <?= $this->AspitFood->text('rate_' . $key, 8, ['class' => 'numeric-8', 'val' => $row['プロトタイプ倍率']]); ?>
                    </td>
                    <td class="file">
                        <?= $this->AspitFood->text('fileName_' . $key, 100, ['class' => 'width-full', 'val' => $row['プロトタイプファイル名']]); ?>
                    </td>
                    <td class="delete">
                        <?= $this->AspitFood->checkbox('deleteFlag_' . $key, ['class' => 'delete', 'checked' => $row['削除フラグ']]); ?>
                    </td>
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
        $nameList = ['page', 'limit', 'aspitDummy', 'key', 'detailCount'];
        if (in_array($name, $nameList)) {
            return true;
        }
        $prefixList = ['code_', 'name_', 'kubun_', 'amount_', 'rate_', 'fileName_', 'deleteFlag_', 'targetFlag_'];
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
    <div id="paginationArea_loadMeisai_bottom" class="flexbox-space-between">
        <div class="flexbox-flex-start">
            <div id="loadMeisai_bottom_allToggleOn" class="toggle-checkbox-button text-button">全件選択</div>
            <div id="loadMeisai_bottom_allToggleOff" class="toggle-checkbox-button text-button">全件選択解除</div>
            <?= $this->AspitPaginator->toggle_checkbox_on('ページ内', 'loadMeisai_bottom_'); ?>
            <?= $this->AspitPaginator->toggle_checkbox_off('ページ内', 'loadMeisai_bottom_'); ?>
            <?= $this->AspitPaginator->first($pagingData, 'loadMeisai_bottom_'); ?>
            <?= $this->AspitPaginator->prev($pagingData, 'loadMeisai_bottom_'); ?>
            <div class="pagination-page">
                <?= $this->AspitPaginator->page($pagingData, 'loadMeisai_bottom_'); ?>
                <?= $this->AspitPaginator->total($pagingData, 'loadMeisai_bottom_'); ?>
            </div>
            <?= $this->AspitPaginator->next($pagingData, 'loadMeisai_bottom_'); ?>
            <?= $this->AspitPaginator->last($pagingData, 'loadMeisai_bottom_'); ?>
        </div>
        <div class="flexbox-flex-end">
            <div class="pagination-limit">
                <?= $this->AspitPaginator->limit($pagingData, 'loadMeisai_bottom_'); ?>
            </div>
        </div>
    </div>
    <div class="guide-box-container flexbox-flex-start">
        <div>
            <div class="guide-box guide-box-never">&nbsp;</div>
            ：請求処理が未実行
        </div>
        <div>&nbsp;</div>
        <div>
            <div class="guide-box guide-box-confirmed">&nbsp;</div>
            ：確定済み
        </div>
    </div>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

