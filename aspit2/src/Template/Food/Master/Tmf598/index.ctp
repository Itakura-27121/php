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
 * @var mixed[]       $kintaiMaster
 * @version  Rev 19.3.13  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 力久
 * @version  Rev 23.9.11  V2A9-276 有休管理新機能の追加（s-1106） by 松本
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
<?php if ($kintaiMaster['有休管理設定ﾌﾗｸﾞ'] === '2'): ?>
    <li id="commandGainfulPattern" class="text-button command-button display-none">有休付与<br>パターン<br>設定</li>
<?php endif; ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandInsert" class="text-button command-button command-important display-none">新規登録</li>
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
<?php //TODO 付与パターンの説明レイヤを追加 ?>
<div class="layer-description" id="description_firstAddDayKubun">
    <div class="flexbox-space-between">
        <div class="title-main">「初回付与日」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        ＜勤怠基本マスタ-基本情報タブ-年次有給休暇管理＞を「管理する(自動付与する)」に設定した場合、<br>
        有休付与パターン設定に基づいて有休が自動付与されます。<br>
        <br>
        初回付与日：入社日<br>
        (例)４月１５日入社の場合、４月１５日に付与します。<br>
        <br>
        初回付与日：入社日＋半年後<br>
        (例))４月１５日入社の場合、１０月１５日に付与します。<br>
        <br>
        初回付与日：基準日(※基準日が入社半年を超えている場合は入社半年に付与)<br>
        (例)基準日が４月１日、Ａさんは３月１５日入社、Ｂさんは４月１５日入社の場合<br>
        　　Ａさん：４月１日に付与します<br>
        　　Ｂさん：１０月１５日に付与します<br>
        <br>
        ２回目以降付与日：入社月度開始日<br>
        (例)４月１５日入社の場合、２回目以降は４月１日に付与します。<br>

    </div>
</div>
<div class="layer-description" id="description_addPattern">
    <div class="flexbox-space-between">
        <div class="title-main">「付与パターン」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        ■入力値での付与<br>
        　　固定で入力値の付与日数が付与されます<br>
        ■所定労働日数より自動選択<br>
        　　所定労働日数※により、付与日数が自動選択されます<br>
        　　※有休取得日は労働日数に含みます<br>
        　　初回付与：入社日～入社日 +　半年 を前年として定義します<br>
        　　２回目以降の付与：前期付与日～(今期付与日-1日)までを前年として定義します<br>
        ■出勤率を加味する<br>
        　　☑をいれた場合、企業の所定日数と出勤日数から出勤率を計算します<br>
        　　出勤率に満たない場合は、有休が付与されません<br>
    </div>
</div>
<?= $this->element('description_protoCode') ?>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<div id="resultContainer">
</div>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'movePageForm', 'type' => 'post']); ?>
<?= $this->AspitFood->formEnd(); ?>
