<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「食材別/店舗別出荷入力」の店舗部門選択レイヤ検索エラー画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var string        $resultMessage
 * @version Rev 19.4.12  No.18_044  食材別出荷入力の機能追加(s-858) 新規作成 by 吉村
 */
?>
<div class="layer-message-container">
    <div class="flexbox-center">
        <span class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
    </div>
</div>
