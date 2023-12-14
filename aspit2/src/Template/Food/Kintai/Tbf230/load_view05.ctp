<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「GPS許可範囲設定」画面用のCTPファイル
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
 * @version Rev 23.12.12 【保守対応】V2A9-976 タイムレコーダーのGPS許可範囲設定が登録できない。(help-10531) by 廣瀬
 *
 */
?>

<?php /* 許可範囲設定レイヤ */ ?>
<div id="view05LayerContainer" class="c-popup c-popup--size_short">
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

        <p class="c-popup_title">GPS許可範囲設定</p>

        <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
        <div id="view05MessageContainer" class="display-none">
            <div class="flexbox-center">
                <span id="view05MessageText" class="notice-message"></span>
            </div>
        </div>

        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->Form->create(NULL, ['id' => 'formChangeGps', 'type' => 'post']); ?>

        <div id="view05Meisai" class="c-popup-form">
            <div class="c-popup-form_block">
                <table class="criteria-table" id="changePasswordTable">
                    <tr>
                        <th>緯度</th>
                        <td>
                            <span id="labelGpsMasterLatitude"><?= h($request['labelGpsMasterLatitude']) ?></span>
                            現在：<span class="now-label"
                                     id="labelGpsNowLatitude"><?= h($request['labelGpsLatitude']) ?></span>
                        </td>
                    </tr>
                    <tr>
                        <th>経度</th>
                        <td>
                            <span id="labelGpsMasterLongitude"><?= h($request['labelGpsMasterLongitude']) ?></span>
                            現在：<span class="now-label"
                                     id="labelGpsNowLongitude"><?= h($request['labelGpsLongitude']) ?></span>
                        </td>
                    </tr>
                    <tr>
                        <th>許可範囲</th>
                        <td>
                            半径<?= $this->AspitFood->text('inputAllowAreaRange', 4, ['id' => 'inputAllowAreaRange', 'class' => 'numeric-4', 'val' => $request['inputGpsMasterRange']]); ?>
                            m
                            現在：誤差<span class="now-label" id="labelGpsDiff"><?= h($request['hidGpsDiff']) ?></span>m
                        </td>
                    </tr>
                    <tr>
                        <th id="buttonGpsPassword" class="td-button">パスワード</th>
                        <td>
                            <input type="password" name="inputGpsPassword" id="inputGpsPassword"
                                   class="alphabet numeric-8"
                                   maxlength="8" value="">
                        </td>
                    </tr>
                </table>
            </div>
            <div class="c-popup-form_block">
                <div class="c-popup-form-button">
                    <ul class="c-popup-form-button_items">
                        <li class="c-popup-form-button_item">
                            <button type="button" id="actionUpdateGps"
                                    class="request-action-button text-button c-popup-button c-popup-button--type_submit">
											<span class="c-popup-button_cell">
												<span class="c-popup-button_name">登　録</span>
											</span>
                            </button>
                        </li>
                        <li class="c-popup-form-button_item">
                            <button type="button" id="actionDeleteGps"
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

        <input type="hidden" id="hidView05KigyoCode" name="hidView05KigyoCode"
               value="<?= h($request['hidKigyoCode']) ?>">
        <input type="hidden" id="hidView05TenpoCode" name="hidView05TenpoCode"
               value="<?= h($request['hidTenpoCode']) ?>">
        <input type="hidden" id="hidView05GpsLatitude" name="hidView05GpsLatitude"
               value="<?= h($request['hidGpsLatitude']) ?>">
        <input type="hidden" id="hidView05GpsLongitude" name="hidView05GpsLongitude"
               value="<?= h($request['hidGpsLongitude']) ?>">
        <input type="hidden" id="hidView05ActionMode" name="hidView05ActionMode" value="">
        <?= $this->Form->end(); ?>

    </div><!--content-->
</div><!--popup-->
