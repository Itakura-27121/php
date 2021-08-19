<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 * @var string        $mainTitle
 * @var string        $subTitle
 * @var string        $module
 * @var bool          $isPopup
 * @var string        $fcmode
 * @var string        $tenpoKubun
 * @var string        $baseDate
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var mixed[]       $searchFormData
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 * @version  Rev 21.8.12  No.230 シフト管理表示用社員CD使用可能対応（s-1101） by 倉元
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
    <!--コマンドリスト（左側）-->
    <li id="commandBaseSetting" class="text-button command-button display-none">基本設定</li>
    <li id="commandTimeRangeSetting" class="text-button command-button display-none">単価<br>時間帯<br>設定</li>
    <li id="commandWorkKubunSetting" class="text-button command-button display-none">勤務<br>区分<br>設定</li>
    <li id="commandKintaiInputControl" class="text-button command-button display-none">勤怠<br>入力<br>制御</li>
    <li id="commandTimeRecorderInputControl" class="text-button command-button display-none">タイム<br>レコーダー<br>設定</li>
    <li id="commandKintaiShiftTimeRangeSetting" class="text-button command-button display-none">勤怠<br>シフト<br>時間帯</li>
    <li id="commandOuenSettingByTenpo" class="text-button command-button display-none">店舗別<br>応援設定</li>
    <li id="commandFixedTimeFixedDayCount" class="text-button command-button display-none">所定時間<br>所定日数</li>
    <li id="commandGainfulPattern" class="text-button command-button display-none">有休付与<br>パターン<br>設定</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
    <!--コマンドリスト（右側）-->
    <li id="commandUpdate" class="text-button command-button command-important display-none">更新</li>
<?php if ($isPopup): ?>
    <li id="commandWindowClose" class="text-button command-button">閉じる</li>
<?php elseif ($urlOfBackToMenu): ?>
    <li id="commandBackToMenu" class="text-button command-button">メニュー<br>に戻る</li>
<?php else: ?>
    <li id="commandBackToTop" class="text-button command-button">ＴＯＰ<br>に戻る</li>
<?php endif; ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（右側）の終了 ▲▲▲*/ ?>

<?php $this->start('titleContents'); /*▼▼▼ タイトルコンテンツの開始 ▼▼▼*/ ?>
    <!--タイトルコンテンツ-->
    <div class="flexbox-space-between">
        <div>
            <div class="title-main"><?= h($mainTitle); ?></div>
            <div class="title-sub"><?= lfToBr(h($subTitle)); ?></div>
        </div>
    </div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ 抽出条件コンテンツの開始 ▼▼▼*/ ?>
    <!--抽出条件コンテンツ-->
<?= $this->AspitFood->formCreate(NULL, ['id' => 'searchForm', 'type' => 'post']); ?>
<?= $this->AspitFood->formEnd(); ?>

<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>

<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<?php
/* TODO: 項目説明レイヤが必要な場合だけ実装してください。不要ならば削除してください。
 * 項目説明レイヤはエレメントを下記のように「$this->element('名称')」で取り込むか、直接HTMLを書きます。
 * 画面固有の場合は直接HTMLを書いてください。
 * 複数のプログラムで共通の場合はエレメントを使用します。
 * エレメント取り込みの場合は省略することもできます。
 * 省略した場合は、最初の押下時にAjaxで読み込みます。
 */
?>
<?= $this->element('description_protoCode') ?>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
    <div id="messageContainer" class="display-none">
        <div class="flexbox-center">
            <span id="messageText" class="notice-message"></span>
        </div>
    </div>

    <div id="isanPersonalCost" class="display-none">
        <div class="flexbox-center">
            <span class="font_red" style="text-align: center">
                <br><br>
人件費項目(交通費区分含む)、単価項目が変更されています。<br><br>

変更前に人件費に関わるメニューにて更新処理を行っている場合など、<br>
計算結果が異なってくる場合がありますので、<br>
必要に応じて「違算人件費チェック／再計算」で再計算処理を行ってください。<br>
            </span>
        </div>
        <div class="flexbox-center">
            <div id="toIsanPersonalCostButton" class="clear-layer-criteria-button text-button">
                違算人件費チェック/再計算へ
            </div>
        </div>
    </div>
    <div id="resultContainer">
    </div>
    <div class="layer-description" id="description_shiftUseKubun">
        <div class="flexbox-space-between">
            <div class="title-main">「シフト使用区分」の説明</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <div class="description-text">
            ■しない<br>
            表示用社員CD：利用可<br>
            単価時間帯設定新規登録：利用可<br><br>

            ■する(表示用社員CDを使用しない)<br>
            表示用社員CD：利用不可<br>
            単価時間帯設定新規登録：基本設定のみ<br><br>

            ■する(表示用社員CDを使用する)<br>
            表示用社員CD：利用可<br>
            単価時間帯設定新規登録：基本設定のみ<br>
        </div>
    </div>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'movePageForm', 'type' => 'post']); ?>
<?= $this->AspitFood->formEnd(); ?>
