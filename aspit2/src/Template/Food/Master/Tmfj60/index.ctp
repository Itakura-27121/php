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
 * @var bool          $isPopup
 * ・コントローラーで設定したView変数
 * @var array         $patternList
 * @var string        $shoriMode
 * @version  Rev 25.2.5   V2A9-1011 売上報告メールの機能追加（s-1302） 新規作成 by 川上
 * @version  Rev 25.4.25   V2A9-1011 売上報告メールの機能追加（s-1302） by 中間
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandGotoTmfj60" class="text-button command-button display-none">パターン<br>設定</li>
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

<?= $this->AspitFood->formCreate(NULL, ['id' => 'patternSelectForm', 'type' => 'post']); ?>

<div id="resultContainer" class="criteria-group-content result-container">
    <?php $groupFlag = '0'; ?>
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
        <?php foreach ($patternList as $key => $row): ?>
            <?php if ($row['企業CD'] === '0'): ?>
                <?php if ($groupFlag === '0'): ?>
                    <?php $groupFlag = '1'; ?>
                    <td colspan="4" class="group-header light-color">
                        <?= $this->AspitFood->toggleIconOn(['class' => 'image-icon toggleIconOn display-none']); ?>
                        <?= $this->AspitFood->toggleIconOff(['class' => 'image-icon toggleIconOff']); ?>
                        <span>基本パターン</span>
                    </td>
                <?php endif; ?>
            <?php endif; ?>
            <?php
            $trClasses = ($row['企業CD'] === '0') ? 'patternGroup display-none' : '';
            $editClasses = ($row['編集可否フラグ']) ? '' : 'display-none';
            ?>
            <tr class="<?= $trClasses ?>">
                <td>
                    <span><?= h($row['パターン名称']) ?></span>
                </td>
                <td>
                    <?php if ($row['出力単位区分'] === '1'): ?>
                        店舗単位
                    <?php else: ?>
                        企業単位
                    <?php endif; ?>
                </td>
                <td>
                    <div class="action">
                        <div id="edit_<?= $key ?>" class="reset-criteria-button text-button action-text-button patternEdit <?= $editClasses ?>"
                             data-idx="<?= $key ?>">
                            編集
                        </div>
                        <div id="copy_<?= $key ?>" class="reset-criteria-button text-button action-text-button patternCopy" data-idx="<?= $key ?>">
                            複写
                        </div>
                        <div id="delete_<?= $key ?>" class="reset-criteria-button text-button action-text-button patternDelete <?= $editClasses ?>"
                             data-idx="<?= $key ?>">
                            削除
                        </div>
                    </div>
                    <?= $this->AspitFood->hidden('hidPatternCode_' . $key, ['val' => h($row['パターンCD'])]); ?>
                    <?= $this->AspitFood->hidden('hidOutputUnitKubun_' . $key, ['val' => h($row['出力単位区分'])]); ?>
                </td>
                <td>
                    <span><?= h($row['説明']) ?></span>
                </td>

            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?= $this->AspitFood->hidden('meisaiCount', ['val' => count($patternList)]); ?>
    <?= $this->AspitFood->hidden('moveMotoStep', ['val' => '1']); ?>
</div>
<?= $this->AspitFood->hidden('shoriMode', ['val' => h($shoriMode)]); ?>
<?= $this->AspitFood->hidden('resetFlag', ['val' => '0']); ?>
<?= $this->AspitFood->formEnd(); ?>
<?php /*▲▲▲ メインコンテンツの終了 ▲▲▲*/ ?>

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
        出力単位によって出力可能項目・形式が異なります。<br>
        &emsp;<br>
        ■店舗単位<br>
        &emsp;売上データを店舗単位で7項目まで出力できます<br>
        &emsp;例）<br>
        &emsp;-------<br>
        &emsp;・店舗A<br>
        &emsp;総売上：999,999<br>
        &emsp;予算：999,999<br>
        &emsp;-------<br>
        &emsp;・店舗B<br>
        &emsp;総売上：999,999<br>
        &emsp;予算：999,999<br>
        &emsp;-------<br>
        &emsp;<br>
        ■企業単位<br>
        &emsp;全店舗分の売上データを集計して出力できます<br>
        &emsp;例）<br>
        &emsp;-------<br>
        &emsp;全店売上：999,999<br>
        &emsp;全店売上月累計：999,999<br>
        &emsp;全店売上前年対比：999,999
    </div>
</div>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降は枠外に出力されるＨＴＭＬ・<form>の出力など ▼▼▼*/ ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTmfj60Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Tmfj60', '_base' => false])]); ?>
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTmfj61Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Tmfj61', '_base' => false])]); ?>
<?= $this->AspitFood->formEnd(); ?>

<?php /*ステップ4：抽出条件設定で使用する検索レイヤのjs*/ ?>
<?php $this->addSearchLayerList('tenpo'); ?>

