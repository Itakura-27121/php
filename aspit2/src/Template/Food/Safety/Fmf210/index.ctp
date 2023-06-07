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
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                    <span class="description">
                        自社管理食材コード
                        <input type="hidden" class="id" value="description_protoCode">
                        <?php /* ↑は押下時に表示する項目説明レイヤのIDを指定します */ ?>
                    </span>
            </td>
            <td>
                <?php /* ↓配下の<div>を上手く並べるために"flexbox-flex-start"の<div>を追加しています */ ?>
                <div class="flexbox-flex-start">
                    <div id="protoCodeRangeArea">
                        <?= $this->AspitFood->text('protoCodeFrom', 8, ['class' => 'alphabet numeric-8']); ?>
                        ～
                        <?= $this->AspitFood->text('protoCodeTo', 8, ['class' => 'alphabet numeric-8']); ?>
                    </div>
                    <div id="protoCodeListArea" class="display-none">
                        <?= $this->AspitFood->textarea('protoCodeList', 5, ['class' => 'alphabet numeric-8']); ?>
                    </div>
                    <div id="protoCodeMethodArea">
                        <?= $this->AspitFood->radio('protoCodeMethod', CodeMethod::getList(), ['val' => CodeMethod::VALUE]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <?php if ($settingList['名称検索可否']): ?>
            <tr>
                <td class="criteria-cell-label">
                        <span class="description">
                            食材名称
                            <input type="hidden" class="id" value="description_protoName">
                            <?php /* ↑は押下時に表示する項目説明レイヤのIDを指定します */ ?>
                        </span>
                <td>
                    ＊ <?= $this->AspitFood->text('protoName', 30); ?> ＊
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label">
                <span>対象期間</span>
            </td>

            <?php $minYear = 2022;
            $maxYear = 2024;
            ?>

            <td colspan="2">
                <?= $this->AspitFood->nengappi('dateBaseDateFrom', $minYear, $maxYear,
                    '', ['prependBlank' => true, 'unlimitedYear' => $isAspit]); ?>
                ～
                <?= $this->AspitFood->nengappi('dateBaseDateTo', $minYear, $maxYear,
                    '', ['prependBlank' => true, 'unlimitedYear' => $isAspit]); ?>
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
                    ['val' => 0]); ?>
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
<div class="layer-description" id="description_protoName">
    <div class="flexbox-space-between">
        <div class="title-main">「名称(サンプル用)」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        LIKE検索用の名称を指定します
    </div>
</div>
<div class="layer-description" id="description_amount">
    <div class="flexbox-space-between">
        <div class="title-main">「数量」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        最小値と最大値はサンプル画面(明細なし)での設定値に従います。<br>
        <?= date_create()->format(DateTimeUtility::DATE_TIME); ?>時点では、
        最小値＝<?= h($settingList['数量最小値']); ?>、最大値＝<?= h($settingList['数量最大値']); ?>です。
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

<?php /* TODO: 画面遷移やファイルダウンロードのフォームはindex.ctpの最下部に記述してください */ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoFmf220Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Fmf220', '_base' => false])]); ?>
<?= $this->AspitFood->formEnd(); ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'downloadCsvForm', 'type' => 'post', 'url' => $this->Url->build(['action' => 'downloadCsv', '_base' => false])]); ?>
<?= $this->AspitFood->hidden('sourceType', ['val' => '']); ?>
<?= $this->AspitFood->hidden('shoriId', ['val' => '']); ?>
<?= $this->AspitFood->formEnd(); ?>

