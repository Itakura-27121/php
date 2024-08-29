<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var string        $resultMessage
 * @version  Rev 24.8.29  V2A9-1114 【保守対応】メーカー名検索について（help-12261） by 川村
 */
?>
<div class="layer-message-container">
    <div class="flexbox-center">
        <span class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
    </div>
</div>
