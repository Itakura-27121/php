<?php
//インポート
use App\View\AspitFoodView;

/**
 * 顔登録レイヤ用のCTPファイル
 *
 * ※デザイン会社納入のソースコードをベースにしているため、class名などの命名基準などが他の画面と異なる。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 *
 * @version Rev 22.6.30  V2A9-196 (株)トリプルアイズ顔認証システム連携機能追加 by 吉村
 */
?>

<?php /* 顔登録（パスワード入力・パスワード変更）レイヤ */ ?>
<div id="view07LayerContainer" class="c-popup">
    <div class="c-popup_content">
        <div class="c-popup_close g-close">
            <p class="g-close_item">
                <button type="button" id="actionCloseLayer" class="layer-closer-1 g-close_box">
                    <span class="g-close_cells">
                        <span class="g-close_cell">
                            <span class="g-close_name">閉じる</span>
                        </span>
                    </span>
                </button>
            </p>
        </div><!--close-->
        <div style="position: absolute">
            <div class="c-member-search_label">
                <input type="text" id="view07EmployeeCode" name="employeeCode" value="" placeholder="従業員コード" class="c-member-search_input" style="width: 300px; height: 35px">
                <button type="button" id="view07EmployeeSearchButton" class="c-member-search_submit text-button">検索</button>
            </div>
        </div><!--search-->


    </div><!--content-->
</div><!--popup-->



