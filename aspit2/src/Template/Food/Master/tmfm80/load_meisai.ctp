<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「APIクライアントマスタ」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var bool          $isDisplayDeleteRelease
 * @var PagingItem    $pagingData
 * @version  Rev 2025.5.16 V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） 新規作成 by 高柳
 */

function truncateText(string $text): string
{
    return mb_strlen($text) <= 10 ? $text : mb_substr($text, 0, 10) . '...';
}

//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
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
                <td class="clientName">クライアント名称</td>
                <td class="clientId">クライアントID</td>
                <td class="LastAPICall">APIコール最終日時</td>
                <td class="status">利用停止区分</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td class="clientName">
                        <?php
                        /*
                         * TODO 明細をべた書きからDB取得値に変更
                        </php><span><?= h($row['プロトタイプ名称']);?></span>
                        */
                        ?>
                        <span class="link-text" data-row-number="<?php /*$row['行番号']*/ ?>">
                            <?= truncateText("最大文字数最大文字数最大文字数") ?>
                        </span>
                    </td>
                    <td class="clientId">
                        <span class="link-text" data-row-number="<?php /*$row['行番号']*/ ?>">
                            <?= truncateText("最大文字数最大文字数最大文字数") ?>
                        </span>
                    </td>
                    <td class="LastAPICall">
                        <span>2025/05/16 12:00:00</span>
                    </td>
                    <td class="status">
                        <span>利用停止中</span>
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

