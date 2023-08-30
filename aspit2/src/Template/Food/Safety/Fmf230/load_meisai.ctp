<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「サンプル画面(明細あり)」のサンプル明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @var array         $settingList
 * @version  Rev 23.8.13  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 中間
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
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
                <?php if ($settingList['isKigyo']): ?>
                    <td class="torihikisakiCode">仕入先コード</td>
                    <td class="torihikisakiName">仕入先名</td>
                <?php else: ?>
                    <td class="torihikisakiCode">メーカーコード</td>
                    <td class="torihikisakiName">メーカー名</td>
                <?php endif; ?>
                <td class="contactCode">連絡先コード</td>
                <td class="tantoshaName">担当者名</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td class="code">
                        <span class="link-text name-link" id="codeLink<?= h($key) ?>"><?= h($row['取引先CD']) ?></span>
                        <?= $this->AspitFood->hidden('torihikisakiCode_' . $key, ['val' => $row['取引先CD']]); ?>
                    </td>
                    <td class="name">
                        <span class="link-text name-link" id="nameLink<?= h($key) ?>"><?= h($row['取引先名称']) ?></span>
                        <?= $this->AspitFood->hidden('torihikisakiName_' . $key, ['val' => $row['取引先名称']]); ?>
                    </td>
                    <td class="contactCode">
                        <span class="link-text name-link" id="contactCodeLink<?= h($key) ?>"><?= h($row['連絡先CD']) ?></span>
                        <?= $this->AspitFood->hidden('contactCode_' . $key, ['val' => $row['連絡先CD']]); ?>
                    </td>
                    <td class="responsible ">
                        <span><?= h($row['担当者名']) ?></span>
                        <?= $this->AspitFood->hidden('tantoshaName_' . $key, ['val' => $row['担当者名']]); ?>
                    </td>
                    <input type="hidden" name="key" value="<?= h($key) ?>"/>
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
        $prefixList = ['torihikisakiCode_', 'torihikisakiName_', 'contactCode_', 'tantoshaName_'];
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

