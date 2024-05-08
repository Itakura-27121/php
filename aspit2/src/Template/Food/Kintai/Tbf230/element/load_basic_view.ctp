<?php
// 各種インポート、変数はindex.ctpで保持する
// このElementはindex.ctpからの呼び出しのみを想定

/**
 * 「標準モード」画面用のCTPファイル
 * elementとして読み込む想定
 *
 * ※デザイン会社納入のソースコードを適用しているため、class名などの命名基準などが他の画面と異なる。
 *
 * ・Viewクラス
 * ・コントローラーで設定したView変数
 * @var string $elementPath
 * @var array  $timeRecorderData
 * @var array  $dakokuKubunList
 * @var array  $kintaiMasterData
 *
 * @version Rev 18.3.5   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 * @version Rev 19.1.11  No.17_088 勤怠大改修PJ_2次（s-682） デザイン変更対応 by 益田
 * @version Rev 24.4.24  V2A9-431 カウント機能のタイムレコーダー表示について by 鈴木隆士
 */
?>

<?php /*従来モード打刻エリア*/ ?>
<div class="g-nav">
    <div class="g-nav_inner u-inner">
        <div class="g-nav-reset">
            <p class="g-nav-reset_button">
                <button type="button" id="resetButton"
                        class="g-nav-reset_box button-reset image-button disabled-button">
                    <span class="g-nav-reset_name">リセット</span>
                </button>
            </p>
        </div><!--reset-->

        <?php /*部署移動ボタン*/ ?>
        <?php echo $this->element($elementPath . "busho_button_view"); ?>

        <div class="g-nav-page">
            <ul class="g-nav-page_items">
                <li id="basicTab" class="g-nav-page_item g-nav-page_item--state_active">
                    <button type="button" class="g-nav-page_box">
                        <span class="g-nav-page_cell">
                            <span class="g-nav-page_name">基　本</span>
                        </span>
                    </button>
                </li>
            </ul>
        </div><!--page-->
    </div><!--inner-->
</div><!--nav-->

<div class="g-content">
    <div class="g-content_inner u-inner">
        <div id="basicButtonTable" class="c-basic button-table">
            <div class="c-basic_grids">
                <div class="c-basic_grid">
                    <ul class="c-basic_items">
                        <li class="c-basic_item c-button c-button--size_2">
                            <button type="button" id="dakokuButtonIn" disabled
                                    class="c-button_box dakoku-button basic-dakoku-button dakoku-button-in"
                                    data-dakoku="<?= h($dakokuKubunList['in']) ?>">
                                    <span class="c-button_cells">
                                        <span class="c-button_cell">
                                            <span class="c-button_name">出 勤</span>
                                            <span id="timeInLabel"
                                                  class="c-button_value dakoku-result-label"></span>
                                        </span>
                                    </span>
                            </button>
                        </li>
                        <li class="c-basic_item c-button c-button--size_2">
                            <button type="button" id="dakokuButtonOut" disabled
                                    class="c-button_box dakoku-button basic-dakoku-button dakoku-button-out"
                                    data-dakoku="<?= h($dakokuKubunList['out']) ?>">
                                    <span class="c-button_cells">
                                        <span class="c-button_cell">
                                            <span class="c-button_name">退 勤</span>
                                            <span id="timeOutLabel"
                                                  class="c-button_value dakoku-result-label"></span>
                                        </span>
                                    </span>
                            </button>
                        </li>
                    </ul>
                </div><!--grid-->
                <div class="c-basic_grid">
                    <ul class="c-basic_items">
                        <li class="c-basic_item c-button c-button--size_3">
                            <button type="button" id="dakokuButtonRestStart" disabled
                                    class="c-button_box dakoku-button basic-dakoku-button dakoku-button-rest"
                                    data-dakoku="<?= h($dakokuKubunList['restStart']) ?>">
                                    <span class="c-button_cells">
                                        <span class="c-button_cell">
                                            <span class="c-button_name">休憩開始</span>
                                            <span id="timeRestStartLabel"
                                                  class="c-button_value dakoku-result-label"></span>
                                        </span>
                                    </span>
                            </button>
                        </li>
                        <li class="c-basic_item c-button c-button--size_3">
                            <button type="button" id="dakokuButtonRestEnd" disabled
                                    class="c-button_box dakoku-button basic-dakoku-button dakoku-button-rest"
                                    data-dakoku="<?= h($dakokuKubunList['restEnd']) ?>">
                                    <span class="c-button_cells">
                                        <span class="c-button_cell">
                                            <span class="c-button_name">休憩終了</span>
                                            <span id="timeRestEndLabel"
                                                  class="c-button_value dakoku-result-label"></span>
                                        </span>
                                    </span>
                            </button>
                        </li>
                    </ul>
                </div><!--grid-->
                <div class="c-basic_grid">
                    <ul class="c-basic_items">
                        <?php /* 休憩支援表示制御 */ ?>
                        <li class="c-basic_item c-button c-button--size_3">
                            <button type="button" id="dakokuButtonRestMinute1" disabled
                                    class="c-button_box dakoku-button basic-dakoku-button dakoku-button-rest
                                    <?php if ($kintaiMasterData['休憩打刻区分'] === '0' || $kintaiMasterData['休憩ﾎﾞﾀﾝ表示区分'] === '1' || $kintaiMasterData['休憩設定時間1'] === '0') { ?>
                                        display-none
                                    <?php } ?>
                                    "
                                    data-dakoku="<?= h($dakokuKubunList['restMinute']) ?>">
                                    <span class="c-button_cells">
                                        <span class="c-button_cell">
                                            <span class="c-button_name"><span
                                                    id="dakokuButtonRestMinute1CountLabel"><?= h($kintaiMasterData["休憩設定時間1"]) ?></span>分休憩</span>
                                            <span id="restMinuteLabel1"
                                                  class="c-button_value dakoku-result-label"></span>
                                        </span>
                                    </span>
                            </button>
                        </li>

                        <?php /* 休憩支援表示制御 */ ?>
                        <li class="c-basic_item c-button c-button--size_3">
                            <button type="button" id="dakokuButtonRestMinute2" disabled
                                    class="c-button_box dakoku-button basic-dakoku-button dakoku-button-rest
                                    <?php if ($kintaiMasterData['休憩打刻区分'] === '0' || $kintaiMasterData['休憩ﾎﾞﾀﾝ表示区分'] === '1' || $kintaiMasterData['休憩設定時間2'] === '0') { ?>
                                        display-none
                                    <?php } ?>
                                    "
                                    data-dakoku="<?= h($dakokuKubunList['restMinute']) ?>">
                                    <span class="c-button_cells">
                                        <span class="c-button_cell">
                                            <span class="c-button_name"><span
                                                    id="dakokuButtonRestMinute2CountLabel"><?= h($kintaiMasterData["休憩設定時間2"]) ?></span>分休憩</span>
                                            <span id="restMinuteLabel2"
                                                  class="c-button_value dakoku-result-label"></span>
                                        </span>
                                    </span>
                            </button>
                        </li>
                    </ul>
                </div><!--grid-->
                <div class="c-basic_grid">
                    <ul class="c-basic_items">
                        <?php /* 応援表示制御 */ ?>
                        <li class="c-basic_item c-button c-button--size_3">
                            <button type="button" id="dakokuButtonStoreIn" disabled
                                    class="c-button_box dakoku-button basic-dakoku-button dakoku-button-store-in
                                    <?php if ($timeRecorderData['入店ﾎﾞﾀﾝ表示区分'] === '0') { ?>
                                        display-none
                                    <?php } ?>
                                    "
                                    data-dakoku="<?= h($dakokuKubunList['storeIn']) ?>">
                                    <span class="c-button_cells">
                                        <span class="c-button_cell">
                                            <span class="c-button_name"><?= h($timeRecorderData['入店ﾎﾞﾀﾝ名称']) ?></span>
                                            <span id="timeStoreInLabel"
                                                  class="c-button_value dakoku-result-label"></span>
                                        </span>
                                    </span>
                            </button>
                        </li>

                        <?php /* 応援表示制御 */ ?>
                        <li class="c-basic_item c-button c-button--size_3">
                            <button type="button" id="dakokuButtonStoreOut" disabled
                                    class="c-button_box dakoku-button basic-dakoku-button dakoku-button-store-out
                                    <?php if ($timeRecorderData['退店ﾎﾞﾀﾝ表示区分'] === '0') { ?>
                                        display-none
                                    <?php } ?>
                                    "
                                    data-dakoku="<?= h($dakokuKubunList['storeOut']) ?>">
                                    <span class="c-button_cells">
                                        <span class="c-button_cell">
                                            <span class="c-button_name"><?= h($timeRecorderData['退店ﾎﾞﾀﾝ名称']) ?></span>
                                            <span id="timeStoreOutLabel"
                                                  class="c-button_value dakoku-result-label"></span>
                                        </span>
                                    </span>
                            </button>
                        </li>
                    </ul>
                </div><!--grid-->
                <div class="c-basic_grid">
                    <ul class="c-basic_items">
                        <?php /* カウント使用数制御（表示制御） */ ?>
                        <?php for ($i = 1; $i <= 3; $i++) { ?>

                            <li class="c-basic_item c-button c-button--size_4">
                                <button type="button" disabled
                                        class="c-button_box dakoku-button basic-dakoku-button-count dakoku-button-count
                                            <?php if ($timeRecorderData['ｶｳﾝﾄ' . $i . '表示区分'] !== '1' || $i > $kintaiMasterData['カウント使用数']) { ?>
                                            display-none
                                            <?php } ?>
                                        "
                                        data-dakoku="<?= h($dakokuKubunList['count' . $i]) ?>">
                                    <span class="c-button_cells">
                                        <span class="c-button_cell">
                                            <span class="c-button_name">
                                                <?= h(mb_substr($kintaiMasterData["ｶｳﾝﾄ{$i}名称"], 0, 5)) ?>
                                                <br>
                                                <?php if (mb_strlen($kintaiMasterData["ｶｳﾝﾄ{$i}名称"]) > 5) { ?>
                                                    <?= h(mb_substr($kintaiMasterData["ｶｳﾝﾄ{$i}名称"], 5, mb_strlen($kintaiMasterData["ｶｳﾝﾄ{$i}名称"]))) ?>
                                                <?php } ?>
                                                <p id="count<?= h($i) ?>NumLabel" class="dakoku-result-label"></p>
                                            </span>
                                        </span>
                                    </span>
                                </button>
                            </li>
                        <?php } ?>

                    </ul>
                </div><!--grid-->
                <div class="c-basic_grid">
                    <ul class="c-basic_items">
                        <?php /* 確定ボタン */ ?>
                        <li id="dakokuCommitButton" class="c-basic_item c-button c-button--size_6 c-button--color_3">
                            <button type="button" disabled
                                    class="c-button_box dakoku-button basic-dakoku-button-commit dakoku-button-commit disabled-button">
                                    <span class="c-button_cells">
                                        <span class="c-button_cell">
                                            <span class="c-button_name">確 定</span>
                                        </span>
                                    </span>
                            </button>
                        </li>

                        <?php /* カウント詳細ボタン */ ?>
                        <li id="countDetailButton" class="c-basic_item c-button c-button--size_8 c-button--color_4">
                            <button type="button"
                                    id="dakokuButtonCountDetail"
                                    class="c-button_box dakoku-button basic-dakoku-button dakoku-button-count-detail">
                                    <span class="c-button_cells">
                                        <span class="c-button_cell">
                                            <span class="c-button_name">カウント詳細</span>
                                        </span>
                                    </span>
                            </button>
                        </li>
                    </ul>
                </div><!--grid-->
            </div><!--grids-->
        </div><!--basic-->
    </div><!--inner-->
</div><!--content-->
