<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「APIユーザマスタ」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var bool          $isDisplayDeleteRelease
 * @var PagingItem    $pagingData
 * @var String        $clientId
 * @version  Rev 25.5.27  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） 新規作成 by 高柳
 */
?>
<?php
function truncateText(string $text): string
{
    return mb_strlen($text) <= 10 ? $text : mb_substr($text, 0, 10) . '...';
}

?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadMeisai" class="flexbox-flex-start">
        <div class="flexbox-space-between width-full">
            <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_', $isDisplayDeleteRelease ? 'ページ内' : ''); ?>
        </div>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="kigyoCode">企業コード</td>
                <td class="kigyoName">企業名称</td>
                <td class="FCMode">企業種別</td>
                <td class="userId">ユーザID</td>
                <td class="LastAPICall">APIコール最終日時</td>
                <td class="status">利用停止区分</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td class="kigyoCode">
                        <span class="link-text" data-user-id="<?= $row['APIユーザID'] ?>"><?= h($row['企業CD']) ?></span>
                    </td>
                    <td class="kigyoName">
                        <span class="link-text" data-user-id="<?= $row['APIユーザID'] ?>"><?= h($row['企業略称']) ?></span>
                    </td>
                    <td class="FCMode">
                        <span>
                            <?php
                            switch ($row['FcMode']) {
                                case "1":
                                    $fcMode = "FCジー";
                                    break;
                                case "2":
                                    $fcMode = "FCザー";
                                    break;
                                default:
                                    $fcMode = "通常";
                            }
                            ?>
                            <?= h($fcMode) ?>
                        </span>
                    </td>
                    <td class="userId">
                        <span class="link-text" data-user-id="<?= $row['APIユーザID'] ?>"><?= truncateText($row['APIユーザID']) ?></span>
                    </td>
                    <td class="LastAPICall">
                        <span><?= $row['APIコール最終日時'] ?></span>
                    </td>
                    <td class="status">
                        <span><?= h($row['利用停止フラグ'] == 0 ? "" : "利用停止中") ?></span>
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

