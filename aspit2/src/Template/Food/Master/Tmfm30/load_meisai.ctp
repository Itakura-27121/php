<?php
//インポート
use App\View\AspitFoodView;
use App\Common\Item\PagingItem;

/**
 * 「原価分析設定マスタ」の原価分析設定明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var mixed[]       $requestData
 * @var PagingItem    $pagingData
 * @var string[]      $currentSelected
 * @var string        $resultMessage
 * @version Rev 19.7.5   No.19_010 営業日報売上と、メニューグループの差異解消(s-891) 新規作成 by 廣瀬
 */
?>
<?php if ($pagingData->total > 0): ?>

    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td>仕入先コード</td>
                <td>仕入先名称</td>
                <td>削除期間（取扱終了日）</td>
                <td>削除期間（最終更新日）</td>
                <td>削除猶予期間</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $row): ?>
                <tr>
                    <td>
                        <?= h($row['仕入先CD']) ?>
                    </td>
                    <td>
                        <?= h($row['仕入先略称']) ?>
                    </td>
                    <td>
                        <?= h($row['削除予定猶予月数_取扱終了日']) ?>
                    </td>
                    <td>
                        <?= h($row['削除予定猶予月数_最終更新日']) ?>
                    </td>
                    <td>
                        <?= h($row['削除実行猶予月数']) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<input type="hidden" id="resultCode_loadMeisai" value="<?= lfToBr(h($resultMessage)) ?>"/>

