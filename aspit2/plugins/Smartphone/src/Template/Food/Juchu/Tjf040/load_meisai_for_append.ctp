<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「未出荷一覧」の明細画面追加処理用のCTPファイル（スマートフォン用）。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version Rev 19.3.25  No.18_015 軽減税率対応(s-57) ロジック実装　by 川村
 */

$diff = ($pagingData->page - 1) * $pagingData->limit;
?>
<?php if ($pagingData->total > 0): ?>
    <?php foreach ($pagingData->data as $idx => $row): ?>
        <?php
        $key = $diff + $idx;
        //load_meisai.ctpと共通でinclude
        include 'load_meisai_included.ctp';
        ?>
    <?php endforeach; ?>
<?php endif; ?>
<input type="hidden" class="resultCode" value="<?= h($resultCode); ?>">
<input type="hidden" class="page" value="<?= h($pagingData->page); ?>">
