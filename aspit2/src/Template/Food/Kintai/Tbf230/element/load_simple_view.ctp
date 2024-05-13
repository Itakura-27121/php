<?php
// 各種インポート、変数はindex.ctpで保持する
// このElementはindex.ctpからの呼び出しのみを想定

/**
 * 「簡易モード」レイヤ用のCTPファイル
 * elementとして読み込む想定
 *
 * ※デザイン会社納入のソースコードを適用しているため、class名などの命名基準などが他の画面と異なる。
 *
 * ・Viewクラス
 * ・コントローラーで設定したView変数
 * @var string $elementPath
 * @var array  $dakokuKubunList
 * @var array  $timeRecorderData
 * @var array  $kintaiMasterData
 *
 * @version Rev 18.3.5   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 * @version Rev 19.1.11  No.17_088 勤怠大改修PJ_2次（s-682） デザイン変更対応 by 益田
 * @version Rev 24.4.24  V2A9-431 カウント機能のタイムレコーダー表示について by 鈴木隆士
 */
?>

<?php /*簡易モード打刻エリア*/ ?>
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
                <li id="simpleTab" class="g-nav-page_item time-recorder-tab-item g-nav-page_item--state_active">
                    <button type="button" class="g-nav-page_box">
                        <span class="g-nav-page_cell">
                            <span class="g-nav-page_name">基　本</span>
                        </span>
                    </button>
                </li>

                <?php /*カウント使用数判定*/ ?>
                <?php if ($kintaiMasterData["カウント使用数"] !== "0" and ($timeRecorderData['ｶｳﾝﾄ1表示区分'] === '1' or $timeRecorderData['ｶｳﾝﾄ2表示区分'] === '1' or $timeRecorderData['ｶｳﾝﾄ3表示区分'] === '1')) { ?>
                    <li id="countTab" class="g-nav-page_item time-recorder-tab-item">
                        <button type="button" class="g-nav-page_box">
                            <span class="g-nav-page_cell">
                                <span class="g-nav-page_name">カウント</span>
                            </span>
                        </button>
                    </li>
                <?php } ?>

                <?php /* 応援使用判定（表示制御） */ ?>
                <?php if ($timeRecorderData["入店ﾎﾞﾀﾝ表示区分"] !== "0" or $timeRecorderData["退店ﾎﾞﾀﾝ表示区分"] !== "0") { ?>
                    <li id="tenpoTab" class="g-nav-page_item time-recorder-tab-item">
                        <button type="button" class="g-nav-page_box">
                        <span class="g-nav-page_cell">
                            <span class="g-nav-page_name">店舗移動</span>
                        </span>
                        </button>
                    </li>
                <?php } ?>
            </ul>
        </div><!--page-->
    </div><!--inner-->
</div><!--nav-->

<div class="g-content">
    <div class="g-content_inner u-inner">
        <?php /*基本タブ内容*/ ?>
        <div id="simpleButtonTable" class="button-table c-basic">
            <div class="c-basic_grids simple-button-grids">
                <?php /* 出勤ボタン */ ?>
                <div class="c-basic_grid">
                    <ul class="c-basic_items">
                        <li class="c-basic_item c-button c-button--size_1">
                            <button type="button" id="dakokuButtonIn" disabled
                                    class="c-button_box dakoku-button dakoku-button-in"
                                    data-dakoku="<?= h($dakokuKubunList['in']) ?>">                                    <span
                                    class="c-button_cells">
                                        <span class="c-button_cell">
                                            <span class="c-button_name">出 勤</span>
                                            <span id="timeInLabel"
                                                  class="c-button_value dakoku-result-label"></span>
                                        </span>
                                    </span>
                            </button>
                        </li>
                    </ul>
                </div><!--grid-->

                <?php /* 休憩ボタン */ ?>
                <div class="c-basic_grid">
                    <ul class="c-basic_items">

                        <?php /* 休憩開始ボタン */ ?>
                        <li class="c-basic_item c-button c-button--size_3">
                            <button type="button" id="dakokuButtonRestStart" disabled
                                    class="c-button_box dakoku-button dakoku-button-rest"
                                    data-dakoku="<?= h($dakokuKubunList['restStart']) ?>">
                                    <span class="c-button_cells">
                                        <span class="c-button_cell">
                                            <span class="c-button_name">休憩開始</span>
                                            <span id="timeRestStartLabel"
                                                  class="dakoku-result-label c-button_value"></span>
                                        </span>
                                    </span>
                            </button>
                        </li>

                        <?php /* 休憩終了ボタン */ ?>
                        <li class="c-basic_item c-button c-button--size_3">
                            <button type="button" id="dakokuButtonRestEnd" disabled
                                    class="c-button_box dakoku-button dakoku-button-rest"
                                    data-dakoku="<?= h($dakokuKubunList['restEnd']) ?>">
                                    <span class="c-button_cells">
                                        <span class="c-button_cell">
                                            <span class="c-button_name">休憩終了</span>
                                            <span id="timeRestEndLabel"
                                                  class="dakoku-result-label c-button_value"></span>
                                        </span>
                                    </span>
                            </button>
                        </li>
                    </ul>
                </div><!--grid-->

                <?php /* 休憩支援ボタン */ ?>
                <div class="c-basic_grid">
                    <ul class="c-basic_items">

                        <?php /* 休憩支援1ボタン */ ?>
                        <li class="c-basic_item c-button c-button--size_3">
                            <button type="button" id="dakokuButtonRestMinute1" disabled
                                    class="c-button_box dakoku-button dakoku-button-rest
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

                        <?php /* 休憩支援2ボタン */ ?>
                        <li class="c-basic_item c-button c-button--size_3">
                            <button type="button" id="dakokuButtonRestMinute2" disabled
                                    class="c-button_box dakoku-button dakoku-button-rest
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

                <?php /* 退勤ボタン */ ?>
                <div class="c-basic_grid">
                    <ul class="c-basic_items">
                        <li class="c-basic_item c-button c-button--size_1">
                            <button type="button" id="dakokuButtonOut" disabled
                                    class="c-button_box dakoku-button dakoku-button-out"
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

                <?php /*簡易モード判定*/ ?>
                <?php if ($timeRecorderData["利用ﾓｰﾄﾞ区分"] === "2") { ?>
                    <div class="c-basic_grid button-commit-grid">
                        <ul class="c-basic_items">
                            <li class="c-basic_item c-button c-button--size_6 c-button--color_3">
                                <button type="button" disabled
                                        class="c-button_box dakoku-button simple-dakoku-button dakoku-button-commit">
                                    <span class="c-button_cells">
                                        <span class="c-button_cell">
                                            <span class="c-button_name">確 定</span>
                                        </span>
                                    </span>
                                </button>
                            </li>
                        </ul>
                    </div><!--grid-->
                    <div class="clear-both"></div>
                <?php } ?>
            </div><!--grids-->
        </div><!--basic-->

        <?php /*カウントタブ内容*/ ?>
        <div id="countButtonTable" class="button-table c-basic display-none">
            <div class="c-basic_grids simple-button-grids">

                <?php /* カウントボタン */ ?>
                <?php for ($i = 1; $i <= 3; $i++) { ?>
                    <div class="c-basic_grid
                                    <?php if ($timeRecorderData['ｶｳﾝﾄ' . $i . '表示区分'] !== '1' || $i > $kintaiMasterData['カウント使用数']) { ?>
                                    display-none
                                    <?php } ?>
                                ">
                        <ul class="c-basic_items">
                            <?php /* カウント使用数制御 */ ?>
                            <li class="c-basic_item c-button c-button--size_1">
                                <button type="button" disabled
                                        class="c-button_box dakoku-button dakoku-button-count"
                                        data-dakoku="<?= h($dakokuKubunList['count' . $i]) ?>">
                                <span class="c-button_cells">
                                        <span class="c-button_cell">
                                            <span class="c-button_name"><?= h(mb_substr($kintaiMasterData["ｶｳﾝﾄ{$i}名称"], 0, 5)) ?></span>
                                            <?php if (mb_strlen($kintaiMasterData["ｶｳﾝﾄ{$i}名称"]) > 5) { ?>
                                                <span
                                                    class="c-button_name"><?= h(mb_substr($kintaiMasterData["ｶｳﾝﾄ{$i}名称"], 5, mb_strlen($kintaiMasterData["ｶｳﾝﾄ{$i}名称"]))) ?></span>
                                            <?php } ?>
                                            <span id="count<?= h($i) ?>NumLabel"
                                                  class="c-button_value dakoku-result-label"></span>
                                        </span>
                                    </span>
                                </button>
                            </li>
                        </ul>
                    </div><!--grid-->
                <?php } ?>

                <div class="c-basic_grid button-commit-grid">
                    <ul class="c-basic_items">
                        <?php /*カウントタブの確定ボタンはモードにかかわらず表示*/ ?>
                        <li id="dakokuCommitButton" class="c-basic_item c-button c-button--size_6 c-button--color_3">
                            <button type="button" disabled
                                    class="c-button_box dakoku-button simple-dakoku-button dakoku-button-commit">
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
                <div class="clear-both"></div>
            </div><!--grids-->
        </div><!--basic-->

        <?php /*店舗移動タブ内容*/ ?>
        <div id="tenpoButtonTable" class="button-table c-basic display-none">
            <div class="c-basic_grids simple-button-grids">

                <?php /* 入店ボタン */ ?>
                <div class="c-basic_grid">
                    <ul class="c-basic_items">
                        <?php /* 応援使用判定（表示制御） */ ?>
                        <li class="c-basic_item c-button c-button--size_1">
                            <button type="button" id="dakokuButtonStoreIn" disabled
                                    class="c-button_box dakoku-button dakoku-button-store-in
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
                    </ul>
                </div><!--grid-->

                <div class="c-basic_grid">
                    <ul class="c-basic_items">
                        <?php /* 応援使用判定（表示制御） */ ?>
                        <li class="c-basic_item c-button c-button--size_1">
                            <button type="button" id="dakokuButtonStoreOut" disabled
                                    class="c-button_box dakoku-button dakoku-button-store-out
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

                <?php /*簡易モード判定*/ ?>
                <div class="c-basic_grid button-commit-grid">
                    <ul class="c-basic_items">
                        <?php if ($timeRecorderData["利用ﾓｰﾄﾞ区分"] === "2") { ?>
                            <li class="c-basic_item c-button c-button--size_6 c-button--color_3">
                                <button type="button" disabled
                                        class="c-button_box dakoku-button simple-dakoku-button dakoku-button-commit">
                                    <span class="c-button_cells">
                                        <span class="c-button_cell">
                                            <span class="c-button_name">確 定</span>
                                        </span>
                                    </span>
                                </button>
                            </li>
                        <?php } ?>
                    </ul>
                </div><!--grid-->
                <div class="clear-both"></div>
            </div><!--grids-->
        </div><!--basic-->

    </div><!--inner-->
</div><!--content-->


