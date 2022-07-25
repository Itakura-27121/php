<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「顔登録（パスワード入力・パスワード変更）」レイヤ用のCTPファイル
 *
 * ※デザイン会社納入のソースコードをベースにしているため、class名などの命名基準などが他の画面と異なる。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var bool          $isInput
 * @var int           $resultCode
 * @var string        $resultMessage
 *
 * @version Rev 22.6.30  V2A9-196 (株)トリプルアイズ顔認証システム連携機能追加 by 吉村
 */
?>

<?php /* 顔登録（パスワード入力・パスワード変更）レイヤ */ ?>
<div id="view06LayerContainer" class="c-popup c-popup--size_short">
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

        <p class="c-popup_title" id="view06LayerTitle"><?= $isInput ? '顔登録' : 'パスワード変更' ?></p>

        <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
        <div id="view06MessageContainer" class="display-none">
            <div class="flexbox-center">
                <span id="view06MessageText" class="notice-message"></span>
            </div>
        </div>

        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->Form->create(NULL, ['id' => 'formView06', 'type' => 'post']); ?>

        <div id="view06Input" class="<?= $isInput ? 'c-popup-form' : 'display-none' ?>">
            <div class="c-popup-form_block flexbox-space-between">
                <div class="flexbox-space-between">
                    <div id="view06LabelPassword">パスワード</div>
                    <input type="password" name="password" id="view06Password" maxlength="8" value=""
                           class="c-popup-form_input">
                </div>
            </div>
            <div class="c-popup-form_block">
                <div class="c-popup-form-button">
                    <ul class="c-popup-form-button_items">
                        <li class="c-popup-form-button_item" id="actionModifyPasswordContainer">
                            <button type="button" id="actionModifyPassword" class="request-action-button text-button">
                                <span class="c-popup-button_cell">
                                    <span class="c-popup-button_name">パスワード変更</span>
                                </span>
                            </button>
                        </li>
                        <li class="c-popup-form-button_item">
                            <button type="button" id="actionSendPassword"
                                    class="request-action-button text-button c-popup-button c-popup-button--type_submit">
                                <span class="c-popup-button_cell">
                                    <span class="c-popup-button_name">確　定</span>
                                </span>
                            </button>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        <div id="view06Change" class="<?= $isInput ? 'display-none' : 'c-popup-form' ?>">
            <div class="c-popup-form_block">
                <input type="password" name="newPassword" id="view06NewPassword" maxlength="8" value=""
                       placeholder="新しいパスワード" class="c-popup-form_input">
            </div>
            <div class="c-popup-form_block">
                <input type="password" name="newPasswordConfirm" id="view06NewPasswordConfirm" maxlength="8"
                       value="" placeholder="パスワードの確認" class="c-popup-form_input">
                <p class="c-popup-form_caption">半角英数字記号8字以内</p>
            </div>
            <div class="c-popup-form_block">
                <div class="c-popup-form-button">
                    <button type="button" id="actionUpdatePassword"
                            class="request-action-button text-button c-popup-button c-popup-button--type_submit u-inner">
                        <span class="c-popup-button_cell">
                            <span class="c-popup-button_name">登　録</span>
                        </span>
                    </button>
                </div>
            </div>
        </div>

        <?= $this->Form->end(); ?>

    </div><!--content-->
</div><!--popup-->

<input type="hidden" id="view06Layer_resultCode" value="<?= h($resultCode) ?>"/>
<input type="hidden" id="view06Layer_resultMessage" value="<?= h($resultMessage) ?>"/>
