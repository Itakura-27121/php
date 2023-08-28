<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「商品情報登録依頼」の食材一覧明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 23.8.10  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm_shokuzai', 'type' => 'post']); ?>

<div id="detailArea_tableContent" class="flexbox-space-between">
    <div id="divLoadMeisai_shokuzai">
        <div id="paginationArea_loadMeisai" class="flexbox-space-between">
            <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_', 'ページ内'); ?>
        </div>
        <table id="" class="detail-table">
            <thead>
                <tr>
                    <td class="shiiresakiCode_shokuzaiTable">
                        仕入先食材コード
                    </td>
                    <td class="shiiresakiShokuzaiName">
                        仕入先食材名称
                    </td>
                    <td class="emailSentStatus">メール送信</td>
                    <td class="operation_shokuzai">操作</td>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="shiiresakiCode_shokuzaiTable">1</td>
                    <td class="shiiresakiShokuzaiName">食材1</td>
                    <td class="emailSentStatus">済</td>
                    <td class="operation_shokuzai">
                        <div id="addEmailList" class="text-button input-button normal-color-button">追加</div>
                    </td>
                </tr>
                <tr>
                    <td class="shiiresakiCode_shokuzaiTable">2</td>
                    <td class="shiiresakiShokuzaiName">食材2</td>
                    <td class="emailSentStatus"></td>
                    <td class="operation_shokuzai">
                        <div id="addEmailList" class="text-button input-button normal-color-button">追加</div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

