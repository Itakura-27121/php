<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「商品情報条件設定」のULパターン明細のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $meisaiData
 * @version  Rev 23.9.26  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 */
?>

<?php if (count($meisaiData) > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="detailArea_loadMeisaiUlPattern">
        <table id="detailTable_loadMeisaiUlPattern" class="detail-table">
            <thead>
            <tr>
                <td class="patternName">パターン名</td>
                <td class="control">操作</td>
                <td class="shohin">商品情報</td>
                <td class="itf">ITF情報</td>
                <td class="breakdown">内訳情報</td>
                <td class="attached">画像添付ファイル情報</td>
                <td class="shokuzai">食材情報</td>
            </tr>
            </thead>
            <tbody>
            <tr>
                <td colspan="7" class="column-header">ASPIT標準パターン</td>
            </tr>
            <tr>
                <td class="patternName">
                    <span>商品情報UL標準パターン</span>
                </td>
                <td class="control center">
                    <div class="text-button normal-button modify">編集</div>
                    <div class="text-button normal-button duplicate">複写</div>
                    <div class="text-button normal-button delete">削除</div>
                </td>
                <td class="shohin">
                    <span>data1.csv</span>
                </td>
                <td class="itf">
                    <span>data2.csv</span>
                </td>
                <td class="breakdown">
                    <span>data3.csv</span>
                </td>
                <td class="attached">
                    <span>data4.csv</span>
                </td>
                <td class="shokuzai">
                    <span>data5.csv</span>
                </td>
            </tr>
            <?php foreach ($meisaiData as $key => $row): ?>
                <tr>
                    <td colspan="7" class="column-header">自社登録パターン</td>
                </tr>
                <tr>
                    <td class="patternName">
                        <span><?= h($row['パターン名']) ?></span>
                    </td>
                    <td class="control center">
                        <div class="text-button normal-button modify">編集</div>
                        <div class="text-button normal-button duplicate">複写</div>
                        <div class="text-button normal-button delete">削除</div>
                    </td>
                    <td class="shohin">
                        <span><?= h($row['商品情報']) ?></span>
                    </td>
                    <td class="itf">
                        <span><?= h($row['ITF情報']) ?></span>
                    </td>
                    <td class="breakdown">
                        <span><?= h($row['内訳情報']) ?></span>
                    </td>
                    <td class="attached">
                        <span><?= h($row['画像添付ファイル情報']) ?></span>
                    </td>
                    <td class="shokuzai">
                        <span><?= h($row['食材情報']) ?></span>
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
<input type="hidden" id="resultCode_loadMeisaiUlPattern" value="<?= h($resultCode) ?>"/>

