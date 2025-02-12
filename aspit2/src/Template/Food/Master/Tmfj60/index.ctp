<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「パターン設定」のパターン設定画面（初期表示）のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 * @var string        $mainTitle
 * @var string        $subTitle
 * @var string        $module
 * @var string        $fcmode
 * @var string        $tenpoKubun
 * @var string        $baseDate
 * @var bool          $isChoai
 * @var bool          $isPopup
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var array         $settingList
 * @version  Rev 25.2.5   V2A9-1011 売上報告メールの機能追加（s-1302） 新規作成 by 川上
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandGotoTmfj60" class="text-button command-button display-none">パターン<br>設定</li>
<li id="commandGotoTmfj61" class="text-button command-button display-none">変換表<br>設定</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandUpdatePattern" class="text-button command-button command-important display-none">更新</li>

<?php if ($isPopup): ?>
    <li id="commandWindowClose" class="text-button command-button">閉じる</li>
<?php else: ?>
    <?php if ($urlOfBackToMenu): ?>
        <li id="commandBackToMenu" class="text-button command-button">メニュー<br>に戻る</li>
    <?php else: ?>
        <li id="commandBackToTop" class="text-button command-button">ＴＯＰ<br>に戻る</li>
    <?php endif; ?>
<?php endif; ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（右側）の終了 ▲▲▲*/ ?>

<?php $this->start('titleContents'); /*▼▼▼ タイトルコンテンツの開始 ▼▼▼*/ ?>
<!--タイトルコンテンツ-->
<div class="flexbox-space-between">
    <div>
        <div id="titleMainPatternConfig" class="title-main"><?= h($mainTitle); ?></div>
        <div class="title-sub"><?= lfToBr(h($subTitle)); ?></div>
    </div>
</div>
<div id="stepCount" class="title-remaining-step display-none"></div>
<div>
    <div id="step1" class="setting-step setting-step-current">ステップ１：パターン選択</div>
    <div class="setting-step-arrow"></div>
    <div id="step2" class="setting-step">ステップ２：項目選択</div>
    <div class="setting-step-arrow"></div>
    <div id="step3" class="setting-step">ステップ３：詳細設定</div>
    <div class="setting-step-arrow"></div>
    <div id="step4" class="setting-step">ステップ４：抽出条件設定</div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<!--メインコンテンツ-->
<div id="messageThinContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'dataForm', 'type' => 'post']); ?>

<?php /*TODO: ↓ここから勤怠データダウンロードからコピペ */ ?>
<div id="resultContainer" class="criteria-group-content result-container">
    <?php
    //TODO:要らなそう　$groupKey = '-99999';
    $kubunCode = '0';
    ?>
    <table id="criteriaTable" class="detail-table pattern-select-table">
        <thead>
        <tr>
            <td>パターン名</td>
            <td class="criteria-cell-label">
                <span class="description">
                    出力単位
                    <input type="hidden" class="id" value="description_outputUnit">
                </span>
            </td>
            <td>操作</td>
            <td>説明</td>
        </tr>
        </thead>
        <tbody>
        <?php //TODO:foreach ($dlPattern as $key => $row): ?>
        <?php //if ($row['企業CD'] === '0'): ?>
        <td colspan="4" class="group-header">
            <?= $this->AspitFood->toggleIconOn(['class' => 'image-icon toggleIconOn display-none']); ?>
            <?= $this->AspitFood->toggleIconOff(['class' => 'image-icon toggleIconOff']); ?>
            <span>基本パターン</span>
        </td>
        <?php //endif; ?>
        <?php
        //$trClasses = ($row['企業CD'] === '0') ? 'display-none' : '';
        $trClasses = 'patternGroup display-none';
        //$editClasses = ($row['編集可否フラグ']) ? '' : 'display-none';
        $editClasses = '';
        ?>
        <tr class="<?= $trClasses ?>">
            <td>
                <span>パターン名称ららら</span>
            </td>
            <td>
                店舗単位
            </td>
            <td>
                <div class="action">
                    <div id="patternEdit" class="reset-criteria-button text-button action-text-button patternEdit <?= $editClasses ?>">
                        編集
                    </div>
                    <div id="patternCopy" class="reset-criteria-button text-button action-text-button patternCopy">
                        複写
                    </div>
                    <div id="patternDelete" class="reset-criteria-button text-button action-text-button patternDelete <?= $editClasses ?>">
                        削除
                    </div>
                </div>
                <?= $this->AspitFood->hidden('hidPatternCode_', ['val' => 00]); ?>
            </td>
            <td>
                <span>説明ららら</span>
            </td>

        </tr>
        <?php //TODO:endforeach; ?>
        </tbody>
    </table>

</div>
<?php /*TODO: ↑ここまで勤怠データダウンロードからコピペ */ ?>

<?= $this->AspitFood->hidden('shoriMode', ['val' => '1']); ?>
<?= $this->AspitFood->formEnd(); ?>
<?php /*▲▲▲ メインコンテンツの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 動作確認のためのダミーボタン用領域の開始 ▼▼▼*/ ?>
<?php /* ▼▼▼ TODO: 動作確認のためのダミーボタン用領域・後で消してください */ ?>
<div id="dummyButtonArea">
    アクションメソッド呼び出し用領域
    <input type="button" id="dummy_loadSelectingItem" value="loadSelectingItem">
    <input type="button" id="dummy_loadDetailSetting" value="loadDetailSetting">
    <input type="button" id="dummy_loadCriteriaSetting" value="loadCriteriaSetting">
    <input type="button" id="dummy_loadLayerMailSamples" value="loadLayerMailSamples">
    <input type="button" id="dummy_loadLayerFormulaSetting" value="loadLayerFormulaSetting">
    <input type="button" id="dummy_gotoTmfj60" value="gotoTmfj60">
    <input type="button" id="dummy_gotoTmfj61" value="gotoTmfj61">

</div>
<?php /*▲▲▲ 動作確認のためのダミーボタン用領域の終了 ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<div class="layer-description" id="description_outputUnit">
    <div class="flexbox-space-between">
        <div class="title-main">「出力単位」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        ■店舗単位<br>売上データを店舗単位で出力します<br>
        <br>
        ■企業単位<br>全店舗分の売上データを集計して出力します
    </div>
</div>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降は枠外に出力されるＨＴＭＬ・<form>の出力など ▼▼▼*/ ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTmfj60Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Tmfj60', '_base' => false])]); ?>
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTmfj61Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Tmfj61', '_base' => false])]); ?>
<?= $this->AspitFood->formEnd(); ?>


