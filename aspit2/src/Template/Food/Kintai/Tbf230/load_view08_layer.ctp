<?php
//インポート
use App\View\AspitFoodView;

/**
 * 顔撮影レイヤ用のCTPファイル
 *
 * ※デザイン会社納入のソースコードをベースにしているため、class名などの命名基準などが他の画面と異なる。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var string        $kigyoCode
 * @var string        $shainCode
 * @var string        $displayShainCode
 * @var string        $patternId
 * @var string        $isUpdate
 *
 * @version Rev 22.6.30  V2A9-196 (株)トリプルアイズ顔認証システム連携機能追加 by 吉村
 */
?>

<?php /* 顔撮影レイヤ */ ?>
<div id="view08LayerContainer" class="c-popup c-popup--size_short">
    <div id="view08LayerContent" class="c-popup_content">
        <div class="c-popup_close g-close">
            <p class="g-close_item">
                <button type="button" id="actionCloseLayer" class="layer-closer-2 g-close_box">
                    <span class="g-close_cells">
                        <span class="g-close_cell">
                            <span class="g-close_name">閉じる</span>
                        </span>
                    </span>
                </button>
            </p>
        </div><!--close-->
        <div class="picture-container">
            <div class="face-image-container">
                <video id="view08Camera"></video>
                <canvas id="view08Picture" width="320" height="240" class="display-none"></canvas>
            </div>
            <div class="flexbox-space-between">
                <button type="button" id="actionShoot" class="request-action-button text-button">
                    <span class="c-popup-button_cell">
                        <span class="c-popup-button_name">撮影する</span>
                    </span>
                </button>
                <button type="button" id="actionRetry" class="request-action-button text-button display-none">
                    <span class="c-popup-button_cell">
                        <span class="c-popup-button_name">撮り直す</span>
                    </span>
                </button>
                <button type="button" id="actionRegister" class="request-action-button text-button display-none"
                        data-kigyo-code="<?= $kigyoCode ?>"
                        data-shain-code="<?= $shainCode ?>"
                        data-display-shain-code="<?= $displayShainCode ?>"
                        data-pattern-id="<?= $patternId ?>"
                        data-is-update="<?= $isUpdate ?>">
                    <span class="c-popup-button_cell">
                        <span class="c-popup-button_name">登録する</span>
                    </span>
                </button>
            </div>
        </div>
    </div><!--content-->
</div><!--popup-->



