<?php
// 各種インポート、変数はindex.ctpで保持する
// このElementはload_basic_view.ctp,load_simple_view.ctpからの呼び出しのみを想定

/**
 * ・Viewクラス
 * ・コントローラーで設定したView変数
 * @var array $dakokuKubunList
 * @var array $timeRecorderData
 *
 * @version Rev 2018.3.5  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 * @version Rev 19.1.11   No.17_088 勤怠大改修PJ_2次（s-682） デザイン変更対応 by 益田
 */
?>

<?php /*部署移動ボタン部分*/ ?>
<?php /*部署移動使用判定*/ ?>
<?php if ($timeRecorderData["部署移動区分"] !== "1") { ?>
    <div class="g-change g-nav-change">
        <div class="g-change_block">
            <div class="g-change_cell g-change_cell--type_1">
                <p class="g-change-label">
                    <span id="bushoMoveNameLabel" class="g-change-label_name busho-move-label"></span>
                </p>
            </div>
            <div class="g-change_cell g-change_cell--type_2">
                <button type="button" id="dakokuButtonBusho" disabled
                        class="g-change-submit dakoku-button dakoku-button-busho"
                        data-dakoku="<?= h($dakokuKubunList['busho']) ?>"
                >
							<span class="g-change-submit_cell">
								<span class="g-change-submit_name">部署変更</span>
							</span>
                </button>
            </div>
        </div>
    </div><!--change-->
<?php } ?>