<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「パスワード変更」レイヤ用のCTPファイル
 *
 * ※デザイン会社納入のソースコードを適用しているため、class名などの命名基準などが他の画面と異なる。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var array         $insertFormData
 * @var array         $request
 *
 * @version Rev 18.3.5   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 * @version Rev 19.1.11  No.17_088 勤怠大改修PJ_2次（s-682） デザイン変更対応 by 益田
 *
 */
?>

<?php /* パスワード変更レイヤ */ ?>
<div id="view04LayerContainer" class="c-popup c-popup--size_short">
    <div class="c-popup_content">
        <div class="c-popup_close g-close">
            <p class="g-close_item">
                <button type="button" id="actionCloseLayer"
                        class="layer-closer-1 g-close_box">
								<span class="g-close_cells">
									<span class="g-close_cell">
										<span class="g-close_name">閉じる</span>
									</span>
								</span>
                </button>
            </p>
        </div><!--close-->

        <p class="c-popup_title">パスワード変更</p>

        <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
        <div id="view04MessageContainer" class="display-none">
            <div class="flexbox-center">
                <span id="view04MessageText" class="notice-message"></span>
            </div>
        </div>

        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->Form->create(NULL, ['id' => 'formChangePassword', 'type' => 'post']); ?>

        <div id="view04Meisai" class="c-popup-form">
            <div class="c-popup-form_block">
                <input type="password" name="inputChangePassword" id="inputChangePassword" maxlength="8" value=""
                       placeholder="新しいパスワード" class="c-popup-form_input">
            </div>
            <div class="c-popup-form_block">
                <input type="password" name="inputChangePasswordValid" id="inputChangePasswordValid" maxlength="8"
                       value="" placeholder="パスワードの確認" class="c-popup-form_input">
                <p class="c-popup-form_caption">半角英数字記号8字以内</p>
            </div>
            <div class="c-popup-form_block">
                <div class="c-popup-form-button">
                    <ul class="c-popup-form-button_items">
                        <li class="c-popup-form-button_item">
                            <button type="button" id="actionChangePassword"
                                    class="request-action-button text-button c-popup-button c-popup-button--type_submit">
											<span class="c-popup-button_cell">
												<span class="c-popup-button_name">登　録</span>
											</span>
                            </button>
                        </li>
                        <li class="c-popup-form-button_item">
                            <button type="button" id="actionDeletePassword"
                                    class="request-action-button text-button c-popup-button">
											<span class="c-popup-button_cell">
												<span class="c-popup-button_name">現設定の削除</span>
											</span>
                            </button>
                        </li>
                    </ul>
                </div><!--button-->
            </div><!--block-->
        </div><!--form-->

        <input type="hidden" id="hidView04ChangePasswordKubun" name="hidView04ChangePasswordKubun"
               value="<?= h($request['hidChangePasswordKubun']) ?>">
        <input type="hidden" id="hidView04KigyoCode" name="hidView04KigyoCode"
               value="<?= h($request['hidKigyoCode']) ?>">
        <input type="hidden" id="hidView04TenpoCode" name="hidView04TenpoCode"
               value="<?= h($request['hidTenpoCode']) ?>">
        <input type="hidden" id="hidView04EmployeeCode" name="hidView04EmployeeCode"
               value="<?= h($request['inputEmployeeCode']) ?>">
        <input type="hidden" id="hidView04ActionMode" name="hidView04ActionMode" value="1">
        <input type="hidden" id="hidView04LayerLevel" name="hidView04LayerLevel" value="1">
        <?= $this->Form->end(); ?>

    </div><!--content-->
</div><!--popup-->



