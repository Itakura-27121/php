<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「パターン設定」のメール本文サンプルレイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $settingList
 * @version  Rev 25.2.5   V2A9-1011 売上報告メールの機能追加（s-1302） 新規作成 by 川上
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<div id="layerContainer_loadLayerMailSamples">
    <div class="flexbox-space-between">
        <div class="title-main">メール本文送信サンプル</div>
        <div>
            <div id="actionCloseLayer_loadLayerMailSamples" class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerMailSamples" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerMailSamples" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ 本体ブロック ▼▼▼*/ ?>
        <div id="detailArea_loadLayerMailSamples">
            <div class="mail-samples-notes">
                <div class="cell_field"></div>
                <div>:固定出力分につき、編集不可</div>
            </div>
            <div class="mail-samples-fix">
                9999年99月99日 99:99時点の最新の売上情報です。
            </div>
            <div class="mail-samples-fix">
                <?php /*店舗単位出力の場合の固定部*/ ?>
                <div>■月度総累計</div>
                <div> 純売(税抜)：9,999,999</div>
                <div> 客数：9,999,999</div>
                <div>~省略~</div>
                <div>割引金額：2,000</div>
                <div>値引金額：3,000</div>
                <div>-------------------------------------------------</div>
                <div>●【店舗CD】：【店舗名称】</div>
                <div>月度累計</div>
                <div> 純売(税抜)：9,999,999</div>
                <div> 客数：9,999,999</div>
                <div> 客単価：9,999,999</div>
                <div> 予算比：9,999,999</div>
                <div> 月度期間の予算比</div>
            </div>
            <div id="pattern-setting-area">
                <div>パターン設定内容出力部</div>
                <div>□全店売上---</div>
                <div>【計算式】（税抜）</div>
                <div>【総売上】（税込）</div>
            </div>
            <div class="mail-samples-fix">
                <?php /*店舗単位出力の場合の固定部*/ ?>
                ====================================
            </div>
            <div id="ranking-area">
                <div>ランキング出力部</div>
                <div>【ランキング出力(単日売上金額順)】</div>
                <div>【ランキング出力(累計売上金額順)】</div>
            </div>
            <div class="mail-samples-fix">
                ====================================<br>
                ※99:99時点の内容となります。通信環境やデータ取込有無によりデータが<br>反映されていない場合があります。
            </div>
            <div class="mail-samples-fix">
                ご利用ありがとうございました<br>
                *************************************<br>
                ** お問い合わせにつきましては、<br>
                ** 株式会社アスピット<br>
                ** aspit.ml@f-aspit.com　までお問い合わせ下さい<br>
                *************************************
            </div>

        </div>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerMailSamples" value="<?= h($resultCode) ?>"/>
