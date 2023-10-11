<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「商品関連付けマスタ」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 23.9.26  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 中間
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadMeisai" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_', 'ページ内'); ?>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="shiiresakiShokuzaiCode">仕入先食材コード</td>
                <td class="shiiresakiShokuzaiName">仕入先食材名称</td>
                <td class="kigyoName">企業名称</td>
                <td class="select">選択</td>
                <td class="shohinInfo">現関連商品情報</td>
                <td class="relation">関連</td>
                <td class="request">依頼</td>
                <td class="delete">削除</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td class="shiiresakiShokuzaiCode">
                        <span><?= h($row['プロトタイプCD']) ?></span>
                        <input type="hidden" name="key" value="<?= h($key) ?>"/>
                        <?= $this->AspitFood->hidden('shiiresakiShokuzaiCode_' . $key, ['val' => $row['プロトタイプCD']]); ?>
                    </td>
                    <td class="shiiresakiShokuzaiName">
                        <span><?= h($row['プロトタイプ名称']) ?></span>
                        <?= $this->AspitFood->hidden('shiiresakiShokuzaiName_' . $key, ['val' => $row['プロトタイプ名称']]); ?>
                    </td>
                    <td class="kigyoName">
                        <span><?= h($row['プロトタイプファイル名']) ?></span>
                        <?= $this->AspitFood->hidden('kigyoName_' . $key, ['val' => $row['プロトタイプファイル名']]); ?>
                    </td>
                    <td class="select">
                        <?= $this->AspitFood->checkbox('selectFlag_' . $key, ['class' => 'select', 'checked' => $row['選択フラグ']]); ?>
                    </td>
                    <td class="shohinInfo">
                        <?php if ($row['プロトタイプ数量']): ?>
                            <input type="button" value="食材登録">
                        <?php else: ?>
                            <input type="button" value="関連付け">
                        <?php endif; ?>
                    </td>
                    <td class="relation">
                        <?php if ($row['プロトタイプ数量']): ?>
                            <span class="link-text name-link" id="codeLink<?= h($key) ?>">有</span>
                        <?php endif; ?>
                    </td>
                    <td class="request">
                        <?php if ($row['プロトタイプ数量']): ?>
                            有
                        <?php endif; ?>
                    </td>
                    <td class="delete">
                        <input type="button" value="削除">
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
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

