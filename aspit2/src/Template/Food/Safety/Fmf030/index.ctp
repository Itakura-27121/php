<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\PageLimit;
use App\Common\Utility\DateTimeUtility;
use App\View\AspitFoodView;

/**
 * 「商品関連付けマスタ」の検索条件画面のCTPファイル。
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
 * @version  Rev 23.9.26  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 中間
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。
//TODO: 「proto」と言ったサンプルの残骸が残らないようにしてください。
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandLoadLayerShohinInfoSelect" class="text-button command-button display-none">レイヤ<br>表示</li>
<li id="commandKickExeFmp080" class="text-button command-button display-none">EXE起動</li>
<li id="commandOpenWindowTmf210" class="text-button command-button display-none">ポップ<br>アップ</li>

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandUpdateRecords" class="text-button command-button command-important display-none">更新</li>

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
                <span>食材区分</span>
            <td>
                <?= $this->AspitFood->radio('shokuzaiKbn', ["ASPIT取引食材", "自社管理食材"], ['val' => "0", "1"]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label-search" id="idKigyoSearch">
                <label for="kigyoCode">企業名称</label><?= $this->AspitFood->loupeIcon(); ?>
                <?php $this->addSearchLayerList('kigyo'); ?>
            </td>
            <td>
                <select name="kigyoCode" id="kigyoCode" class="width-full">
                    <option>選択なし</option>
                </select>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span>仕入先食材コード</span>
            </td>
            <td>
                <?php /* ↓配下の<div>を上手く並べるために"flexbox-flex-start"の<div>を追加しています */ ?>
                <div class="flexbox-flex-start">
                    <div id="shiiresakiShokuzaiCodeRangeArea">
                        <?= $this->AspitFood->text('shiiresakiShokuzaiCodeFrom', 8, ['class' => 'alphabet numeric-8']); ?>
                        ～
                        <?= $this->AspitFood->text('shiiresakiShokuzaiCodeTo', 8, ['class' => 'alphabet numeric-8']); ?>
                    </div>
                    <div id="shiiresakiShokuzaiCodeListArea" class="display-none">
                        <?= $this->AspitFood->textarea('shiiresakiShokuzaiCodeList', 5, ['class' => 'alphabet numeric-8']); ?>
                    </div>
                    <div id="shiiresakiShokuzaiCodeMethodArea">
                        <?= $this->AspitFood->radio('shiiresakiShokuzaiCodeMethod', CodeMethod::getList(), ['val' => CodeMethod::VALUE]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <?php if ($settingList['名称検索可否']): ?>
            <tr>
                <td class="criteria-cell-label">
                    <span>仕入先食材名称</span>
                <td>
                    <?= $this->AspitFood->text('shiiresakiShokuzaiName', 30); ?>
                    <?= $this->AspitFood->radio('shiiresakiShokuzaiNameMethod', ["全て含む", "いずれかを含む"], ['val' => "0", "1"]); ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label">
                <span>仕入先食材更新</span>
            </td>
            <td colspan="3">
                <?= $this->AspitFood->nengappi('updateDate', 2000, 2999,
                    '2001/08/08', ['prependBlank' => true, 'unlimitedYear' => true]); ?>
                以降
                <input type="button" id="updateDate" value="指定無し">
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span>関連商品有無</span>
            <td>
                <?= $this->AspitFood->radio('shohinUmu', ["全て", "無", "有"], ['val' => "0", "1", "2"]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span>商品関連付け依頼</span>
            <td>
                <?= $this->AspitFood->radio('shohinRequest', ["全て", "無", "有"], ['val' => "0", "1", "2"]); ?>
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
    <input type="button" id="dummy_loadLayerShohinInfoSelect" value="loadLayerShohinInfoSelect">
    <input type="button" id="dummy_loadLayerShohinRequest" value="loadLayerShohinRequest">
    <input type="button" id="dummy_kickExeFmp080" value="kickExeFmp080">
    <input type="button" id="dummy_getShohinInfo" value="getShohinInfo">
    <input type="button" id="dummy_openWindowTmf210" value="openWindowTmf210">
    <input type="button" id="dummy_openWindowFmf020" value="openWindowFmf020">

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
<?= $this->AspitFood->formCreate(NULL, ['id' => 'openWindowTmf210Form', 'type' => 'post', 'target' => 'windowTmf210', 'url' => $this->Url->build(['controller' => 'Tmf210', '_base' => false])]); ?>
<input type="hidden" name="popup" value="1">
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'openWindowFmf020Form', 'type' => 'post', 'target' => 'windowFmf020', 'url' => $this->Url->build(['controller' => 'Fmf020', '_base' => false])]); ?>
<input type="hidden" name="popup" value="1">
<?= $this->AspitFood->formEnd(); ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'downloadFileCSVForm', 'type' => 'post', 'url' => $this->Url->build(['action' => 'downloadFileCSV', '_base' => false])]); ?>
<?= $this->AspitFood->hidden('sourceType', ['val' => '']); ?>
<?= $this->AspitFood->hidden('shoriId', ['val' => '']); ?>
<?= $this->AspitFood->formEnd(); ?>

