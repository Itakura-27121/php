<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「原価分析設定マスタ」の原価分析設定明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $meisaiData
 * @var array         $requestData
 * @version Rev 19.7.5   No.19_010 営業日報売上と、メニューグループの差異解消(s-891) 新規作成 by 廣瀬
 */
?>

<?php if ($meisaiData): ?>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="code">分析グループコード</td>
                <td class="name">分析グループ名称</td>
                <td class="menu">設定済メニューグループ数</td>
                <td class="food">設定済食材大分類数</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($meisaiData as $key => $row): ?>
                <tr>
                    <td class="code">
                        <span class="link-text" data-code="<?= h($row['分析グループCD']) ?>">
                            <?= h($row['分析グループCD']) ?>
                        </span>
                    </td>
                    <td class="name">
                        <span class="link-text" data-code="<?= h($row['分析グループCD']) ?>">
                            <?= h($row['分析グループ名称']) ?>
                        </span>
                    </td>
                    <td class="menu">
                        <span><?= h($row['メニューグループ数']) ?></span>
                    </td>
                    <td class="food">
                        <span><?= h($row['大分類数']) ?></span>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

