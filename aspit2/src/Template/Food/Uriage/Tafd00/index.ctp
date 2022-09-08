<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\PageLimit;
use App\Common\Utility\DateTimeUtility;
use App\View\AspitFoodView;

/**
 * 「販売チャネル別利益管理」の検索条件画面のCTPファイル。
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
 * @version  Rev 22.8.26  No.293 販売チャネル別利益管理機能の作成について（s-1135） 新規作成 by 白水
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。
//TODO: 「proto」と言ったサンプルの残骸が残らないようにしてください。
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandKickExePreview" class="text-button command-button display-none">プレビュー</li>
<?php if (!$isTenpo): ?>
<li id="commandGotoTafd01" class="text-button command-button display-none">販売チャネル<br>設定</li>
<li id="commandGotoTafd02" class="text-button command-button display-none">科目<br>設定</li>
<?php endif; ?>

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<?php if (!$isTenpo): ?>
<li id="commandLoadHistoryLayer" class="text-button command-button display-none">出力履歴</li>
<li id="commandConfigurePdf" class="text-button command-button display-none">帳票設定</li>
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
    <div class="criteria-group-content">
        <table id="criteriaTable" class="criteria-table">
            <tr>
                <td class="criteria-cell-label" rowspan="2">
                    <label>対象期間</label>
                </td>
                <td>
                    <?= $this->AspitFood->radio('dateMethod', [0 => '年度指定', 1 => '月度指定', 2 => '範囲指定'], ['value' => 1, 'id' => 'idGetsudoOrRange']) ?>
                </td>
            </tr>
            <tr>
                <td>
                    <div id="targetNendo" class="display-none">
                        <?= $this->AspitFood->numberselect('targetYear', range($searchFormData['minYear'], $searchFormData['maxYear']), ['id' => 'idTargetYear', 'val' => $searchFormData['nowYear']]); ?>
                        <label for="shimeY_input">年度</label>
                    </div>
                    <div id="targetGetsudo">
                        <?= $this->AspitFood->nengetsu('targetMonthFrom', $searchFormData['minYear'], $searchFormData['maxYear'], $searchFormData['nowGetsudo'], ['getsudo' => 'true']); ?>
                        ～
                        <?= $this->AspitFood->nengetsu('targetMonthTo', $searchFormData['minYear'], $searchFormData['maxYear'], $searchFormData['nowGetsudo'], ['getsudo' => 'true']); ?>
                        <input type="hidden" name="targetMonthFrom_D" id="targetMonthFrom_D" value="01">
                        <input type="hidden" name="targetMonthTo_D" id="targetMonthTo_D" value="01">
                    </div>
                    <div id="targetRangeDate" class="display-none">
                        <?= $this->AspitFood->nengappi('targetDateFrom', $searchFormData['minYear'], $searchFormData['maxYear'], h($searchFormData['targetDateFrom'])); ?>
                        ～
                        <?= $this->AspitFood->nengappi('targetDateTo', $searchFormData['minYear'], $searchFormData['maxYear'], h($searchFormData['targetDateTo'])); ?>
                    </div>
                    <input type="hidden" name="stringTargetDate" id="idStringTargetDate" value="">
                </td>
            </tr>
            <?php if (!$isTenpo): ?>
            <tr>
                <td class="criteria-cell-label-search" id="idTenpoSearch">
                    店舗名<?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('tenpo'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full', 'multiple' => true, 'size' => '5']); ?>
                    <?= $this->AspitFood->hidden('tenpoSelected', ['val' => '', 'id' => 'tenpoSelected']); ?>
                </td>
            </tr>
            <?php endif; ?>
            <tr>
                <td class="criteria-cell-label">
                    出力対象
                </td>
                <td>
                    <?= $this->AspitFood->radio('reportType',
                        ['0' => '店舗明細', '1' => '総合計', '2' => '店舗明細＋総合計'], ['val' => '2']); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label description">
                    固定費日割
                    <input type="hidden" class="id" value="description_koteihihiwariOutputContents">
                </td>
                <td>
                    <?= $this->AspitFood->radio('hiwariType',
                        ['1' => 'する', '0' => 'しない'], ['val' => '1']); ?>
                </td>
            </tr>
        </table>
    </div>
</div>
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
    <input type="button" id="dummy_kickExePreview" value="kickExePreview">
    <input type="button" id="dummy_loadHistoryLayer" value="loadHistoryLayer">
    <input type="button" id="dummy_gotoTafd01" value="gotoTafd01">
    <input type="button" id="dummy_gotoTafd02" value="gotoTafd02">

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
<div class="layer-description" id="description_koteihihiwariOutputContents">
    <div class="flexbox-space-between">
        <div class="title-main">「固定費日割」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        <div>対象期間が範囲指定の場合に、固定費（家賃、減価償却費、諸経費）を１ヶ月分から該当日数で日割するかを設定します</div>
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

<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTafd01Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Tafd01', '_base' => false])]); ?>
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTafd02Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Tafd02', '_base' => false])]); ?>
<?= $this->AspitFood->formEnd(); ?>


