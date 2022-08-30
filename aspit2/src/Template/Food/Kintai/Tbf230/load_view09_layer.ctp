<?php
//インポート
use App\View\AspitFoodView;
use Cake\Routing\Router;

/**
 * 顔認証レイヤ用のCTPファイル
 *
 * ※デザイン会社納入のソースコードをベースにしているため、class名などの命名基準などが他の画面と異なる。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var string        $kigyoCode
 * @var string        $shainCode
 * @var string        $shainName
 * @var int           $resultCode
 * @var string        $resultMessage
 *
 * @version Rev 22.6.30  V2A9-196 (株)トリプルアイズ顔認証システム連携機能追加 by 吉村
 */
?>

<?php /* 顔認証レイヤ */ ?>
<div id="view09LayerContainer" class="c-popup c-popup--size_short">
    <div id="view09LayerContent" class="c-popup_content">
        <span><?= h($shainName) ?></span>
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
                <video id="view09Camera"></video>
                <canvas id="view09Picture" width="320" height="240" class="display-none"></canvas>
            </div>
            <div class="flexbox-center">
                <button type="button" id="actionAuthenticate" class="request-action-button text-button"
                        data-kigyo-code="<?= $kigyoCode ?>"
                        data-shain-code="<?= $shainCode ?>">
                    <span class="c-popup-button_cell">
                        <span class="c-popup-button_name">認証する</span>
                    </span>
                </button>
            </div>
        </div>
    </div><!--content-->
</div><!--popup-->

<input type="hidden" id="view09Layer_resultCode" value="<?= h($resultCode) ?>"/>
<input type="hidden" id="view09Layer_resultMessage" value="<?= h($resultMessage) ?>"/>
<input type="hidden" id="view09Layer_getPersonImageUrl"
       value="<?= Router::url(['controller' => 'aize', 'action' => 'getPersonImage', 'prefix' => 'food/api'], true) . "?kigyoCode=" . $kigyoCode . "&shainCode=" . $shainCode . "&patternId=" ?>"/>
