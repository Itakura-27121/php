<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「販売チャネル別利益管理」の明細画面追加処理用のCTPファイル（スマートフォン用）。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @var array         $pageList
 * @version  Rev 22.8.26  No.293 販売チャネル別利益管理機能の作成について（s-1135） 新規作成 by 白水
 */

$diff = ($pagingData->page - 1) * $pagingData->limit;
?>
<?php if ($pagingData->total > 0): ?>
    <?php foreach ($pageList as $idx => $tenpoData): ?>
        <?php
        $key = $diff + $idx;
        //load_meisai.ctpと共通でinclude
        include 'load_meisai_included.ctp';
        ?>
    <?php endforeach; ?>
<?php endif; ?>
<input type="hidden" class="resultCode" value="<?= h($resultCode) ?>">
<input type="hidden" class="page" value="<?= h($pagingData->page) ?>">
