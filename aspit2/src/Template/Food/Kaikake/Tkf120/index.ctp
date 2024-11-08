<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\PageLimit;
use App\Common\Utility\DateTimeUtility;
use App\View\AspitFoodView;

/**
 * 「買掛照合」の検索条件画面のCTPファイル。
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
 * @var array         $searchFormData
 * @var int           $pageLimit
 * @version  Rev 24.10.10 V2A9-1056 売掛照合と買掛照合のPHP化対応（s-1333） 新規作成 by 森口・高柳
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。
//TODO: 「proto」と言ったサンプルの残骸が残らないようにしてください。
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandLoadLayerDetail" class="text-button command-button display-none">レイヤ<br>表示</li>
<li id="commandGotoTsf050" class="text-button command-button display-none">画面遷移</li>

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
    <?php /* TODO: 各セレクトボックスの中身,金額表示区分の表示制御,企業もしくは仕入先変更時に精算仕入日の値を切り替える*/ ?>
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
        <?php if ($fcmode == FcMode::FC_SEE || $fcmode == FcMode::FC_SER): ?>
            <tr>
                <td class="criteria-cell-label-search" id="idKigyoSearch">
                    企業名<?= $fcmode == FcMode::FC_SEE ? '(R)' : '(E)'; ?>
                    <?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('kigyo'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('kigyo', [], ['class' => 'width-full']) ?>
                </td>
            </tr>
        <?php else: ?>
            <?= $this->AspitFood->hidden('kigyo', ['value' => $searchFormData['logonKigyoCode']]) ?>
        <?php endif ?>
        <tr>
            <td class="criteria-cell-label-search" id="idShiiresakiSearch">
                仕入先名<?= $this->AspitFood->loupeIcon(); ?>
                <?php $this->addSearchLayerList('shiiresaki'); ?>
            </td>
            <td>
                <?= $this->AspitFood->select('shiiresaki', [], ['class' => 'width-full']) ?>
            </td>
        </tr>
        <?php if (!$isTenpo): ?>
            <tr>
                <td class="criteria-cell-label-search" id="idTenpoSearch">
                    店舗名<?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('tenpo'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full']) ?>
                </td>
            </tr>
        <?php else: ?>
            <?= $this->AspitFood->hidden('tenpo', ['value' => $searchFormData['logonTenpoCode']]) ?>
        <?php endif ?>
        <tr>
            <td class="criteria-cell-label" rowspan="2">
                精算仕入日
            </td>
            <td class="cell-criteria-field">
                <div id="searchConditions">
                    <?= $this->AspitFood->radio('searchConditions', ['1' => '月度指定', '2' => '単日指定', '3' => '日付範囲指定'], ['val' => '3']); ?>
                </div>
            </td>
        </tr>
        <tr>
            <td class="cell-criteria-field">
                <div class="display-none" id="targetGetsudo">
                    <?= $this->AspitFood->nengetsu('targetGetsudo', $searchFormData['minYear'], $searchFormData['maxYear'], $searchFormData['targetGetsudo'], ['getsudo' => true]); ?>
                </div>
                <div id="targetDateFromTo">
                    <?= $this->AspitFood->nengappi('targetDateFrom', $searchFormData['minYear'], $searchFormData['maxYear'], $searchFormData['targetDateFrom']); ?>
                    ～
                    <span id="targetDateTo">
                        <?= $this->AspitFood->nengappi('targetDateTo', $searchFormData['minYear'], $searchFormData['maxYear'], $searchFormData['targetDateTo']); ?>
                    </span>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                表示条件
            </td>
            <td>
                <div id="flexbox-flex-start">
                    <label>
                        <?= $this->AspitFood->checkbox('difference_only', ['checked' => 'true']); ?>
                        差額有りのみ
                    </label>
                    <label>
                        <?= $this->AspitFood->checkbox('new_only'); ?>
                        新規伝票のみ
                    </label>
                    <label>
                        <?= $this->AspitFood->checkbox('kenpin_only'); ?>
                        検品済みのみ
                    </label>
                </div>
            </td>
        </tr>
        <?php if (($fcmode <> FcMode::FC_SEE) && (!$isTenpo) && $settingList['existUseTenpoTanka']): ?>
            <tr>
                <td class="criteria-cell-label">
                    金額表示区分
                </td>
                <td>
                    <?php
                    $kingakuDisplayKubunOptions = [
                        '0' => '本部金額',
                        '1' => '店舗金額',
                    ];
                    ?>
                    <?= $this->Form->radio('kingakuDisplayKubun', $kingakuDisplayKubunOptions, ['val' => h($searchFormData['kingakuDisplayKubun'])]); ?>
                </td>
            </tr>
        <?php endif ?>
    </table>
</div>
<?= $this->AspitFood->hidden('fcmode', ['value' => $fcmode]) ?>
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
    <input type="button" id="dummy_loadLayerDetail" value="loadLayerDetail">
    <input type="button" id="dummy_gotoTsf050" value="gotoTsf050">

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
<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTsf050Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Tsf050', '_base' => false])]); ?>
<?= $this->AspitFood->formEnd(); ?>


