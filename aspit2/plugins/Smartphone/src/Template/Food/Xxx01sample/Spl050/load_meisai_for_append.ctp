<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「サンプル画面(明細再表示)」のサンプル明細画面追加処理用のCTPファイル（スマートフォン用）。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version Rev YY.M.D   No.YY_nnn ＸＸＸＸＸ 新規作成 by ＸＸ
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。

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
<input type="hidden" class="resultCode" value="<?= h($resultCode) ?>">
<input type="hidden" class="page" value="<?= h($pagingData->page) ?>">
