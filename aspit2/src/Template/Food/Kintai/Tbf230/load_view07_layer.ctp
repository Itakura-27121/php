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
    <div id="view07LayerContent" class="c-popup_content">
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
        <div>
            <div style="position: absolute">
                <?= $this->Form->create(NULL, ['id' => 'formView07', 'type' => 'post']); ?>
                <div class="c-member-search_label">
                    <input type="text" id="view07EmployeeCode" name="displayShainCode" value="" placeholder="従業員コード" class="c-member-search_input" style="width: 300px; height: 35px">
                    <input type="text" name="dummy" class="display-none">
                    <button type="button" id="view07SearchEmployeeButton" class="c-member-search_submit text-button">検索</button>
                </div>
                <?= $this->Form->end(); ?>
            </div><!--search-->
            <span id="view07EmployeeName"></span>
        </div>
        <div class="flexbox-flex-start">
            <div id="view07Picture1Container" class="picture-container display-none">
                <div class="face-image-container">
                    <img src="" alt="写真1" id="view07Picture1" class="display-none">
                </div>
                <button type="button" id="actionShoot1" class="request-action-button text-button">
                <span class="c-popup-button_cell">
                    <span id="actionShoot1Text" class="c-popup-button_name">新規撮影</span>
                </span>
                </button>
            </div>
            <div id="view07Picture2Container" class="picture-container display-none">
                <div class="face-image-container">
                    <img src="" alt="写真2" id="view07Picture2" class="display-none">
                </div>
                <button type="button" id="actionShoot2" class="request-action-button text-button">
                <span class="c-popup-button_cell">
                    <span id="actionShoot2Text" class="c-popup-button_name">新規撮影</span>
                </span>
                </button>
            </div>
        </div>
    </div><!--content-->
</div><!--popup-->



