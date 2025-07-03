<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\PageLimit;
use App\View\AspitFoodView;

/**
 * 「FC管理マスタ」の検索条件画面のCTPファイル。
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
 * @version  Rev 23.6.16  No.72 FC請求の適格請求書対応（s-1017） 新規作成 by 鷺山
 * @version  Rev 25.6.30  V2A9-1188 FC請求書への印影登録（s-1403） by 高柳
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandUploadSealImpression" class="text-button command-button">印影<br>アップロード</li>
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
        <tr>
            <td class="criteria-cell-label">
                表示件数
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->numberselect('pageLimit', PageLimit::getValueList(), ['val' => h($searchFormData['pageLimit'])]); ?>
                件
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                FCｼﾞｰ企業ｺｰﾄﾞ
            </td>
            <td>
                <div id="fcSeeKigyoCodeArea">
                    <?php if ($this->isPc()): ?>
                        <?= $this->AspitFood->text('fcSeeKigyoCodeFrom', 8, ['class' => 'numeric-8']); ?>
                        ～
                        <?= $this->AspitFood->text('fcSeeKigyoCodeTo', 8, ['class' => 'numeric-8']); ?>
                    <?php else: ?>
                        <?php /* ソフトウェアキーボード */ ?>
                        <div class="software-keyboard-area flexbox-flex-start">
                            <div id="fcSeeKigyoCodeFrom_div" class="number-text"></div>
                            <?= $this->AspitFood->hidden('fcSeeKigyoCodeFrom', ['id' => 'fcSeeKigyoCodeFrom']); ?>
                            ～
                            <div id="fcSeeKigyoCodeTo_div" class="number-text"></div>
                            <?= $this->AspitFood->hidden('fcSeeKigyoCodeTo', ['id' => 'fcSeeKigyoCodeTo']); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                FCｼﾞｰ企業名称
            </td>
            <td class="cell-criteria-field">
                ＊
                <?= $this->AspitFood->text('fcSeeKigyoName', 50, ['id' => 'fcSeeKigyoName']); ?>
                ＊
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                設定
            </td>
            <td class="cell-criteria-field">
                <?php
                $settingOptions = [
                    ExistsFilter::ALL        => '全て',
                    ExistsFilter::EXISTS     => '設定有りのみ',
                    ExistsFilter::NOT_EXISTS => '設定無しのみ',
                ];
                ?>
                <?= $this->AspitFood->radio('setting', $settingOptions, ['val' => ExistsFilter::ALL]); ?>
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
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>
<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<div class="layer-description" id="description_seikyuMotoInfo">
    <div class="flexbox-space-between">
        <div class="title-main">項目説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        <div class="description-text1">
            請求書には、請求元情報として、所在地１・所在地２・企業名称を表示します。<br/>
            請求書に、上記以外を表示させたい場合に請求元情報１・請求元情報２・請求元情報３を<br/>
            入力してください。
        </div>
        <br/>
        <div class="description-text2">
            ※　請求元情報１・請求元情報２・請求元情報３のいづれかが入力されている場合、<br/>
            請求書には、請求元情報１・請求元情報２・請求元情報３が優先されて表示されます。
        </div>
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
