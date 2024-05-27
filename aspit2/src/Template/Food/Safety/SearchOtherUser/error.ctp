<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var string        $resultMessage
 * @version  Rev 24.5.27  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */
?>
<div class="layer-message-container">
    <div class="flexbox-center">
        <span class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
    </div>
</div>
