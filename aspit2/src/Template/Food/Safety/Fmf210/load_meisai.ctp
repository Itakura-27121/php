<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「仕入先自社管理食材一覧」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 23.6.6   V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadMeisai" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_', ''); ?>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="shokuzai-code">自社管理食材コード</td>
                <td class="shokuzai-name">食材名称</td>
                <td class="shokuzai-kana-name">食材ｶﾅ名称</td>
                <td class="kikaku">規格</td>
                <td class="kikaku-kana">規格ｶﾅ名称</td>
                <td class="start-date">取扱開始日</td>
                <td class="end-date">取扱終了日</td>
                <td class="update-date">更新日付</td>
                <td class="shohin-info-kanri-kubun">商品情報管理区分</td>
                <td class="temperature">温度帯</td>
                <td class="JANCode">JANコード</td>
                <td class="file-1">ファイル名称1</td>
                <td class="file-2">ファイル名称2</td>
                <td class="file-3">ファイル名称3</td>
            </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="shokuzai-code"></td>
                    <td class="shokuzai-name"></td>
                    <td class="shokuzai-kana-name"></td>
                    <td class="kikaku"></td>
                    <td class="kikaku-kana"></td>
                    <td class="start-date"></td>
                    <td class="end-date"></td>
                    <td class="update-date"></td>
                    <td class="shohin-info-kanri-kubun"></td>
                    <td class="temperature"></td>
                    <td class="JANCode"></td>
                    <td class="file-1"></td>
                    <td class="file-2"></td>
                    <td class="file-3"></td>
                </tr>
            </tbody>
        </table>
    </div>
    <div id="paginationArea_loadMeisai" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_', ''); ?>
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

