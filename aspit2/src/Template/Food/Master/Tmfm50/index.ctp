<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\NameMethod;
use App\Common\Enum\PageLimit;
use App\Common\Utility\DateTimeUtility;
use App\View\AspitFoodView;

/**
 * 「日報内訳・明細入力マスタ(POS非連動)」の初期表示画面のCTPファイル。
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
 * @version  Rev 22.9.20  V2A9-306 売上日報入力の機能追加 新規作成 by 川上
 */
?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandBackToMenu" class="text-button command-button">メニュー<br>に戻る</li>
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
        <tr>
            <td class="criteria-cell-label">
                表示件数
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->numberselect('pageLimit', PageLimit::getValueList(), ['val' => '10']); ?>
                件
            </td>
            <td class="criteria-cell-label">
                表示順
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->radio('displayOrder_index', ['1' => '業態コード', '2' => '地区コード', '3' => '店舗コード'], ['val' => '3']); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                店舗コード
            </td>
            <td colspan="3">
                <?php /* ↓配下の<div>を上手く並べるために"flexbox-flex-start"の<div>を追加しています */ ?>
                <div class="flexbox-flex-start">
                    <div id="tenpoCodeRangeArea">
                        <?= $this->AspitFood->text('tenpoCodeFrom', 4, ['class' => 'alphabet numeric-8']); ?>
                        ～
                        <?= $this->AspitFood->text('tenpoCodeTo', 4, ['class' => 'alphabet numeric-8']); ?>
                    </div>
                    <div id="tenpoCodeMethodArea">
                        <?= $this->AspitFood->radio('tenpoCodeMethod', CodeMethod::getLimitedList(), ['val' => CodeMethod::VALUE]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                店舗名
            </td>
            <td colspan="3">
                <?php /* ↓配下の<div>を上手く並べるために"flexbox-flex-start"の<div>を追加しています */ ?>
                <div class="flexbox-flex-start">
                    <div id="tenpoNameRangeArea">
                        <?= $this->AspitFood->text('tenpoName', 30, []); ?>
                    </div>
                    <div id="tenpoNameMethodArea">
                        <?= $this->AspitFood->radio('tenpoNameMethod', NameMethod::getList(), ['val' => NameMethod::FUZZY_SEARCH,]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                入力設定
            </td>
            <td colspan="3" class="cell-criteria-field">
                <?= $this->AspitFood->radio('inputSettings', ExistsFilter::getList109(), ['val' => ExistsFilter::ALL]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                営業日報出力設定
            </td>
            <td colspan="3" class="cell-criteria-field">
                <?= $this->AspitFood->radio('outputSettings', ExistsFilter::getList109(), ['val' => ExistsFilter::ALL]); ?>
            </td>
        </tr>
    </table>
</div>
<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>
<div id="requestAdditionFlexContainer">
    <div id="actionSearch" class="request-action-button text-button">
        検索
    </div>
</div>
<?php /* ▼▼▼ TODO: 動作確認のためのダミーボタン用領域・後で消してください */ ?>
<div id="dummyButtonArea">
    アクションメソッド呼び出し用領域
    <input type="button" id="dummy_getTenpoForCopy" value="getTenpoForCopy">

</div>
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>


<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<div id="resultContainer">
</div>



