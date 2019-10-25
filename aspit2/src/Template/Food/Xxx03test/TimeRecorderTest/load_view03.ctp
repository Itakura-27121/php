<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「部署移動」レイヤ用のCTPファイル
 *
 * ※デザイン会社納入のソースコードを適用しているため、class名などの命名基準などが他の画面と異なる。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var array         $bushoList
 * @var array         $dakokuKubunList
 * @var array         $request
 *
 * @version Rev 18.3.5   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 * @version Rev 19.1.11  No.17_088 勤怠大改修PJ_2次（s-682） デザイン変更対応 by 益田
 *
 */
?>

<?php /* 部署移動レイヤ */ ?>
<div id="view03LayerContainer" class="c-popup">
    <div class="c-popup_content">
        <div class="c-popup_close g-close">
            <p class="g-close_item">
                <button type="button" id="actionCloseLayer"
                        class="g-close_box layer-closer-1">
								<span class="g-close_cells">
									<span class="g-close_cell">
										<span class="g-close_name">閉じる</span>
									</span>
								</span>
                </button>
            </p>
        </div><!--close-->

        <p class="c-popup_title"><?= h($layerTitle) ?></p>

        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->Form->create(NULL, ['id' => 'bushoSelectForm', 'type' => 'post']); ?>
        <div id="view03Meisai" class="c-popup-select">
            <div class="c-popup-select_frame">
                <div class="c-popup-select_content">
                    <div id="bushoTable" class="c-select">
                        <?php if (count($bushoList) > 0) : ?>
                            <ul class="c-select_items">
                                <?php for ($i = 0; $i < count($bushoList); $i++) : ?>
                                    <li class="c-select_item c-button c-button--size_4">
                                        <button type="button"
                                                class="c-button_box time-recorder-button busho-select-button <?php if ($bushoList[$i]['code'] === $request['hidChangeBushoCode']) { ?>busho-select-button-selected<?php } ?>"
                                                data-busho="<?= h($bushoList[$i]['code']) ?>"
                                                data-dakoku="<?= h($dakokuKubunList['busho']) ?>">
												<span class="c-button_cells">
													<span class="c-button_cell">
														<span class="c-button_name"><?= h($bushoList[$i]['name']) ?></span>
													</span>
												</span>
                                        </button>
                                    </li>

                                <?php endfor; ?>
                            </ul>
                        <?php endif; ?>
                    </div><!--select-->
                </div><!--content-->
            </div><!--frame-->
        </div><!--select-->

        <div id="bushoChangeActionButtonArea" class="c-popup-form_block">
            <div class="c-popup-form-button">
                <ul class="c-popup-form-button_items">
                    <li class="c-popup-form-button_item">
                        <button type="button" id="actionBushoCommit" disabled
                                class="request-action-button text-button c-popup-button c-popup-button--type_submit">
											<span class="c-popup-button_cell">
												<span class="c-popup-button_name">部署移動を<br>確定する</span>
											</span>
                        </button>
                    </li>
                    <li class="c-popup-form-button_item">
                        <button type="button" id="actionBushoContinue" disabled
                                class="request-action-button text-button c-popup-button">
											<span class="c-popup-button_cell">
												<span class="c-popup-button_name">続けて<br>他の打刻を行う</span>
											</span>
                        </button>
                    </li>
                </ul>
            </div><!--button-->
        </div><!--block-->

        <input type="hidden" id="hidSelectMoveBusho" name="hidSelectMoveBusho" value="">
        <?= $this->Form->end(); ?>
    </div><!--content-->
</div><!--popup-->


