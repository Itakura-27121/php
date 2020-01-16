<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「売上予算シミュレータ」の検索条件画面のCTPファイル。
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
 * @var bool          $isPopup
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var array         $searchFormData
 * @var array         $settingList
 * @var string        $minYear
 * @var string        $maxYear
 * @var string        $defaultYM
 * @version Rev 20.1.7   No.19_016 売上予算シミュレーションの開発 新規作成 by 松尾
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。
//TODO: 「proto」と言ったサンプルの残骸が残らないようにしてください。
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<?php if ($searchFormData['requestFromTff160'] !== '1'): ?>
    <li id="commandUpdateYosan" class="text-button command-button command-important display-none">予算確定</li>
    <li id="commandGotoTff150" class="text-button command-button display-none">経費売上<br>予算入力</li>
<?php else: ?>
    <li id="commandUpdateSimulatorData" class="text-button command-button command-important display-none">一時保存</li>
    <li id="commandUpdateYosan" class="text-button command-button command-important display-none">予算確定</li>
<?php endif; ?>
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
        <div class="title-main"><?= h($mainTitle); ?></div>
        <div class="title-sub"><?= lfToBr(h($subTitle)); ?></div>
    </div>
    <div class="flexbox-flex-end">
        <div>
            <div id="actionToggleCriteria" class="toggle-criteria-button text-button">
                <span id="actionToggleCriteriaText">検索条件を閉じる</span>
                <span id="actionToggleCriteriaSymbol" class="toggle-symbol">▲</span>
            </div>
        </div>
    </div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ 抽出条件コンテンツの開始 ▼▼▼*/ ?>
<!--抽出条件コンテンツ-->
<?= $this->AspitFood->formCreate(NULL, ['id' => 'searchForm', 'type' => 'post']); ?>

<div class="criteria-none-tab-area">
    <div id="actionResetCriteria" class="reset-criteria-button text-button">
        <?= $this->AspitFood->resetIcon(); ?>入力リセット
    </div>
</div>
<div class="criteria-none-tab">
    <table id="criteriaTable" class="criteria-table">
        <?php if (!$isTenpo): ?>
            <tr>
                <td class="criteria-cell-label-search" id="idTenpoSearch">
                    店舗名<?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('tenpo'); ?>
                </td>
                <td class="cell-criteria-field" colspan="3">
                    <select name="tenpoPkey" id="tenpoPkey" class="width-full"></select>
                </td>
            </tr>
        <?php else: ?>
            <tr class="display-none">
                <td>
                    <?php
                    $aspitSession = $this->getAspitSession();
                    $tenpoPkey = str_pad($aspitSession->workComCode(), 8, '0', STR_PAD_LEFT);
                    $tenpoPkey .= str_pad($aspitSession->workBrcCode(), 4, '0', STR_PAD_LEFT);
                    ?>
                    <?= $this->AspitFood->hidden('tenpoPkey', ['id' => 'tenpoPkey', 'value' => $tenpoPkey]); ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label">
                予算算出月度
            </td>
            <td class="cell-criteria-field" colspan="3">
                <?= $this->AspitFood->nengetsu('yosanCalculateYM', $minYear, $maxYear, $defaultYM, ['getsudo' => true]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                実績参照期間
            </td>
            <td class="cell-criteria-field" colspan="3">
                <span>
                    <?= $this->AspitFood->numberselect('targetGetsudoFrom', range(1, 24), ['value' => 3]); ?>
                    ヶ月前から
                    <?= $this->AspitFood->numberselect('targetGetsudoRange', range(1, 24), ['value' => 3]); ?>
                    ヶ月分
                </span>
                <span id="spanTargetGetsudoRange">
                    <?php /* TODO：js制御で期間表示 */ ?>
                </span>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                出力するシミュレータ
            </td>
            <td class="cell-criteria-field" colspan="3">
                <?= $this->AspitFood->checkbox('outputMonthYosanDirectInput', ['id' => 'outputMonthYosanDirectInput', 'checked' => 'checked']); ?>
                <label for="outputMonthYosanDirectInput">月予算直接入力</label>
                <?= $this->AspitFood->checkbox('outputByDayOfWeek', ['id' => 'outputByDayOfWeek']); ?>
                <label for="outputByDayOfWeek">曜日別</label>
                <?= $this->AspitFood->checkbox('outputByWeekdayAndHoliday', ['id' => 'outputByWeekdayAndHoliday']); ?>
                <label for="outputByWeekdayAndHoliday">平日・週末</label>
                <?= $this->AspitFood->checkbox('outputByDate', ['id' => 'outputByDate']); ?>
                <label for="outputByDate">日別</label>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                人件費概算入力表
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->radio('viewPersonalCostTable', ['1' => '表示する', '0' => '表示しない'], ['value' => '1']); ?>
            </td>
            <td class="criteria-cell-label">
                人件費の概算集計種別
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->radio('personalCostInputType', ['1' => '曜日別', '2' => '平日・週末別'], ['value' => '1']); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                端数処理方法
            </td>
            <td class="cell-criteria-field" colspan="3">
                <span>
                    <?php /* TODO：区分値要確認 */ ?>
                    <?= $this->AspitFood->select('hasuShoriDigitKubun', ['1' => '10円', '2' => '100円', '3' => '1000円'], ['value' => '3']); ?>
                    未満
                </span>
                <span id="hasuShoriMethodRadioButtons">
                    <?php /* TODO：区分値要確認 */ ?>
                    <?= $this->AspitFood->radio('hasuShoriMethodKubun', ['1' => '切り捨て', '2' => '四捨五入', '0' => '切り上げ'], ['value' => '1']); ?>
                </span>
            </td>
        </tr>
    </table>
</div>
<?= $this->AspitFood->hidden('requestFromTff160', ['id' => 'requestFromTff160', 'value' => $searchFormData['requestFromTff160']]) ?>
<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>
<div id="requestAdditionFlexContainer" class="flexbox-space-between">
    <div id="requestAdditionFlexLeft"></div>
    <div id="actionSearch" class="request-action-button text-button">
        検索
    </div>
    <div id="requestAdditionFlexRight"></div>
</div>
<?php /* ▼▼▼ TODO: 動作確認のためのダミーボタン用領域・後で消してください */ ?>
<div id="dummyButtonArea">
    アクションメソッド呼び出し用領域
    <input type="button" id="dummy_loadMeisai" value="loadMeisai">
    <input type="button" id="dummy_gotoTff150" value="gotoTff150">
    <input type="button" id="dummy_openWindowTar200" value="openWindowTar200">
    <input type="button" id="dummy_openWindowTar210" value="openWindowTar210">
    <input type="button" id="dummy_openWindowTar150" value="openWindowTar150">

</div>
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<?php
/* TODO: 項目説明レイヤが必要な場合だけ実装してください。不要ならば削除してください。
 * 項目説明レイヤはエレメントを下記のように「$this->element('名称')」で取り込むか、直接HTMLを書きます。
 * 画面固有の場合は直接HTMLを書いてください。
 * 複数のプログラムで共通の場合はエレメントを使用します。
 * TODO: エレメント使用は共通部品扱いとなります。Slackなどを通じて共通部品チームに確認を取ってください。
 * エレメント取り込みの場合は省略することもできます。
 * 省略した場合は、最初の押下時にAjaxで読み込みます。
 */
?>
<?= $this->element('description_protoCode') ?>
<div class="layer-description" id="description_customerCountGrowRate_RotationRate">
    <div class="flexbox-space-between">
        <div class="title-main">「客数伸び率・回転率」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        客数・客数伸び率・回転率のうち1項目を入力した場合、残りの2項目が自動計算されます。<br>
        客数＝実績の客数×入力した客数伸び率 もしくは 席数×入力した回転率<br>
        客数伸び率＝入力した客数÷実績の客数<br>
        回転率＝入力した客数÷席数
    </div>
</div>
<div class="layer-description" id="description_customerTankaSubtract">
    <div class="flexbox-space-between">
        <div class="title-main">「客単価加減値」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        客単価・客単価加減値のうち1項目を入力した場合、残りの項目が自動計算されます。<br>
        客単価 = 実績の客単価 + 入力した客単価加減値<br>
        客単価加減値 = 入力した客単価 - 実績の客単価
    </div>
</div>
<div class="layer-description" id="description_yosanGrowRate">
    <div class="flexbox-space-between">
        <div class="title-main">「予算伸び率」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        予算金額・予算伸び率のうち1項目を入力した場合、残りの項目が自動計算されます。<br>
        予算金額 = 実績の売上金額 × 予算の伸び率<br>
        予算伸び率 = 予算の金額 ÷ 実績の売上金額
    </div>
</div>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<div id="resultContainer">
</div>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTff150Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Tff150', '_base' => false])]); ?>
<?php /* TODO：引継値 */ ?>
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'openWindowTar200Form', 'type' => 'post', 'target' => 'windowTar200', 'url' => $this->Url->build(['controller' => 'Tar200', '_base' => false])]); ?>
<input type="hidden" name="popup" value="1">
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'openWindowTar210Form', 'type' => 'post', 'target' => 'windowTar210', 'url' => $this->Url->build(['controller' => 'Tar210', '_base' => false])]); ?>
<input type="hidden" name="popup" value="1">
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'openWindowTar150Form', 'type' => 'post', 'target' => 'windowTar150', 'url' => $this->Url->build(['controller' => 'Tar150', '_base' => false])]); ?>
<input type="hidden" name="popup" value="1">
<?= $this->AspitFood->formEnd(); ?>


