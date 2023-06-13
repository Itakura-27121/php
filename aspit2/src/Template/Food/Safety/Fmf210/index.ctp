<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\PageLimit;
use App\Common\Utility\DateTimeUtility;
use App\View\AspitFoodView;

/**
 * 「仕入先自社管理食材一覧」の検索条件画面のCTPファイル。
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
 * @var array         $settingList
 * @var int           $pageLimit
 * @var string        $minYear
 * @var string        $maxYear
 * @version  Rev 23.6.6   V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。
//TODO: 「proto」と言ったサンプルの残骸が残らないようにしてください。
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandGotoFmf220" class="text-button command-button display-none">新規登録</li>

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandKickExeDownload" class="text-button command-button display-none">ダウン<br>ロード</li>
<li id="commandLoadUploadLayer" class="text-button command-button display-none">アップ<br>ロード</li>
<li id="commandLoadHistoryLayer" class="text-button command-button display-none">ダウンロード／<br>アップロード<br>履歴</li>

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
    <?php /* TODO: 囲みが必要な場合は、<div class="criteria-group-header">抽出条件</div>のようなヘッダと<div class="criteria-group-content">を追加してください */ ?>
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label">
                表示件数
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->numberselect('pageLimit', PageLimit::getValueList(), ['val' => h($pageLimit)]); ?>
                件
                <?php //TODO:初期値クッキー値受け取り?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                自社管理食材コード
            </td>
            <td>
                <?php /* ↓配下の<div>を上手く並べるために"flexbox-flex-start"の<div>を追加しています */ ?>
                <div class="flexbox-flex-start">
                    <div id="shokuzaiCodeRangeArea">
                        <?= $this->AspitFood->text('shokuzaiCodeFrom', 13, ['class' => 'alphabet']); ?>
                        ～
                        <?= $this->AspitFood->text('shokuzaiCodeTo', 13, ['class' => 'alphabet']); ?>
                    </div>
                    <div id="shokuzaiCodeListArea" class="display-none">
                        <?= $this->AspitFood->textarea('shokuzaiCodeList', 5, ['class' => 'alphabet']); ?>
                    </div>
                    <div id="shokuzaiCodeMethodArea">
                        <?= $this->AspitFood->radio('shokuzaiCodeMethod', CodeMethod::getList(),
                            ['val' => $searchFormData['shokuzaiCodeMethod']]); ?>
                    </div>
                    <?php //TODO:初期値クッキー値受け取り?>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span>食材名称</span>
            </td>
            <td colspan="2">
                <div id="shokuzaiNameArea">
                    <?= $this->AspitFood->text('shokuzaiName', 50); ?>
                    <?= $this->AspitFood->radio('shokuzaiNameCondition',
                        [1 => '全て含む', 2 => 'いずれかを含む'],
                        ['val' => $searchFormData['shokuzaiNameCondition']]); ?>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span>対象期間</span>
            </td>

            <td colspan="2">
                <?= $this->AspitFood->nengappi('dateBaseDateFrom', $minYear, $maxYear,
                    h($searchFormData['dateBaseDateFrom']), ['prependBlank' => true, 'unlimitedYear' => $isAspit]); ?>
                ～
                <?= $this->AspitFood->nengappi('dateBaseDateTo', $minYear, $maxYear,
                    h($searchFormData['dateBaseDateTo']), ['prependBlank' => true, 'unlimitedYear' => $isAspit]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span>取扱食材</span>
            </td>
            <td colspan="2">
                <?= $this->AspitFood->radio('usingShokuzai',
                    [0 => '全て', 1 => '取扱中', 2 => '取扱終了'],
                    ['val' => 1]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span>添付ファイル</span>
            </td>
            <td colspan="2">
                <?= $this->AspitFood->radio('attachFile',
                    [0 => '全て', 1 => 'ファイル有りのみ', 2 => 'ファイル無しのみ'],
                    ['val' => $searchFormData["attachFile"]]); ?>
                <?php //TODO:初期値クッキー値受け取り?>
            </td>
        </tr>

    </table>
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
    <input type="button" id="dummy_kickExeDownload" value="kickExeDownload">
    <input type="button" id="dummy_loadUploadLayer" value="loadUploadLayer">
    <input type="button" id="dummy_loadHistoryLayer" value="loadHistoryLayer">
    <input type="button" id="dummy_gotoFmf220" value="gotoFmf220">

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

<?php /* TODO: 画面遷移やファイルダウンロードのフォームはindex.ctpの最下部に記述してください */ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoFmf220Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Fmf220', '_base' => false])]); ?>
<?= $this->AspitFood->formEnd(); ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'downloadCsvForm', 'type' => 'post', 'url' => $this->Url->build(['action' => 'downloadCsv', '_base' => false])]); ?>
<?= $this->AspitFood->hidden('sourceType', ['val' => '']); ?>
<?= $this->AspitFood->hidden('shoriId', ['val' => '']); ?>
<?= $this->AspitFood->formEnd(); ?>

