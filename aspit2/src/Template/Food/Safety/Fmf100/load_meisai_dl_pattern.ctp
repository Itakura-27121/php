<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「商品情報条件設定」のDLパターン明細のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 23.9.26  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 */
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="detailArea_loadMeisaiDlPattern">
        <table id="detailTable_loadMeisaiDlPattern" class="detail-table">
            <thead>
            <tr>
                <td class="patternName">パターン名</td>
                <td class="control">操作</td>
                <td class="fileType">ファイル<br>形式</td>
                <td class="outputType">出力<br>形式</td>
                <td class="itemName">項目名<br>出力</td>
                <td class="shohin">商品情報</td>
                <td class="itp">ITF情報</td>
                <td class="breakdown">内訳情報</td>
                <td class="attached">画像添付ファイル情報</td>
                <td class="imageOutputPattern">画像ファイル名<br>出力パターン</td>
                <td class="shokuzai">食材情報</td>
            </tr>
            </thead>
            <tbody>
            <?php //foreach ($pagingData->data as $key => $row): ?>
            <tr>
                <td class="patternName">
                    <span><?= h($row['#']) ?></span>
                </td>
                <td class="control center">
                    <div class="text-button normal-button select">編集</div>
                    <div class="text-button normal-button select">複写</div>
                    <div class="text-button normal-button select">削除</div>
                </td>
                <td class="fileType">
                    <span><?= h($row['#']) ?></span>
                </td>
                <td class="outputType">
                    <span><?= h($row['#']) ?></span>
                </td>
                <td class="itemName">
                    <span><?= h($row['#']) ?></span>
                </td>
                <td class="shohin">
                    <span><?= h($row['#']) ?></span>
                </td>
                <td class="itf">
                    <span><?= h($row['#']) ?></span>
                </td>
                <td class="breakdown">
                    <span><?= h($row['#']) ?></span>
                </td>
                <td class="attached">
                    <span><?= h($row['#']) ?></span>
                </td>
                <td class="imageOutputPattern">
                    <span><?= h($row['#']) ?></span>
                </td>
                <td class="shokuzai">
                    <span><?= h($row['#']) ?></span>
                </td>
            </tr>
            <tr>
                <td class="patternName">
                    <span><?= h($row['#']) ?></span>
                </td>
                <td class="control center">
                    <div class="text-button normal-button select">編集</div>
                    <div class="text-button normal-button select">複写</div>
                    <div class="text-button normal-button select">削除</div>
                </td>
                <td class="fileType">
                    <span><?= h($row['#']) ?></span>
                </td>
                <td class="outputType">
                    <span><?= h($row['#']) ?></span>
                </td>
                <td class="itemName">
                    <span><?= h($row['#']) ?></span>
                </td>
                <td class="shohin">
                    <span><?= h($row['#']) ?></span>
                </td>
                <td class="itp">
                    <span><?= h($row['#']) ?></span>
                </td>
                <td class="breakdown">
                    <span><?= h($row['#']) ?></span>
                </td>
                <td class="attached">
                    <span><?= h($row['#']) ?></span>
                </td>
                <td class="imageOutputPattern">
                    <span><?= h($row['#']) ?></span>
                </td>
                <td class="shokuzai">
                    <span><?= h($row['#']) ?></span>
                </td>
            </tr>
            <?php //endforeach; ?>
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
<input type="hidden" id="resultCode_loadMeisaiDlPattern" value="<?= h($resultCode) ?>"/>

