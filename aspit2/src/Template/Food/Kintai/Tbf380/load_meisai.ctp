<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「マスタ／認証時画像照会」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 22.6.14  No.196 (株)トリプルアイズ顔認証システム連携機能追加（s-1083） 新規作成 by 吉村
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
                <?php if ($requestData['imageType'] === 'identify'): ?>
                    <td class="datetime">認証日時</td>
                <?php endif; ?>
                <td class="code">コード</td>
                <td class="name">氏名</td>
                <td class="kubun">区分</td>
                <td class="name">店舗名</td>
                <?php if ($requestData['imageType'] === 'identify'): ?>
                    <td class="kubun">認証成否</td>
                <?php endif; ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <?php if ($requestData['imageType'] === 'identify'): ?>
                        <td class="datetime">
                            <span class="link-text" data-row-index="<?= h($row['行番号']) ?>">
                                <?= h(substr($row['認証日時'], 0, 19)) ?>
                            </span>
                        </td>
                    <?php endif; ?>
                    <td class="code">
                        <span><?= h($row['表示用社員CD']) ?></span>
                    </td>
                    <td class="name">
                        <?php if ($requestData['imageType'] === 'identify'): ?>
                            <?= h($row['氏名']) ?>
                        <?php else: ?>
                            <span class="link-text" data-row-index="<?= h($row['行番号']) ?>"><?= h($row['氏名']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="kubun">
                        <span><?= h($row['社員区分名']) ?></span>
                    </td>
                    <td class="name">
                        <span><?= h($row['店舗名称']) ?></span>
                    </td>
                    <?php if ($requestData['imageType'] === 'identify'): ?>
                        <td class="kubun">
                            <span><?= h($row['認証成否']) ?></span>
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
        $nameList = ['page', 'limit', 'aspitDummy', 'key', 'detailCount'];
        if (in_array($name, $nameList)) {
            return true;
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
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_bottom_'); ?>
    </div>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

