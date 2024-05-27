<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「店舗価格マスタ」の複写登録明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 24.5.24  V2A9-984 店舗価格マスタの機能追加（s-1291） 新規作成 by 川上
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadInsertCopyMeisai" class="flexbox-flex-start">
        <div id="loadInsertCopyMeisai_preview" class="pagination-button text-button">データ出力</div>
        <div class="flexbox-space-between width-full">
            <?= $this->AspitPaginator->create($pagingData, 'loadInsertCopyMeisai_', 'ページ内'); ?>
        </div>
    </div>
    <div id="detailArea_loadInsertCopyMeisai">
        <table id="detailTable_loadInsertCopyMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="code">コード</td>
                <td class="name">名称</td>
                <td class="kubun">区分</td>
                <td class="amount description">数量<input type="hidden" class="id" value="description_amount"></td>
                <td class="rate">倍率</td>
                <td class="file">ファイル名</td>
                <td class="delete">削除</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td class="code">
                        <span><?= h($row['プロトタイプCD']) ?></span>
                        <input type="hidden" name="key" value="<?= h($key) ?>"/>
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
<input type="hidden" id="resultCode_loadInsertCopyMeisai" value="<?= h($resultCode) ?>"/>

