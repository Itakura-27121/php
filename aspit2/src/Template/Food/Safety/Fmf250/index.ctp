<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\NameMethod;
use App\Common\Enum\UserType;
use App\View\AspitFoodView;

/**
 * 「商品情報承認ルートマスタ」の検索条件画面のCTPファイル。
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
 * @version  Rev 23.6.28  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 * @version  Rev 24.5.20  V2A9-1037 Fullstar 、チャットBOT埋め込み対応の件(help-11479) by 阿部
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->

<li id="commandInsert" class="text-button command-button command-important">新規作成</li>
<?php if ($urlOfBackToMenu): ?>
    <li id="commandBackToMenu" class="text-button command-button">メニュー<br>に戻る</li>
<?php else: ?>
    <li id="commandBackToTop" class="text-button command-button">ＴＯＰ<br>に戻る</li>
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
            <td><?= $this->AspitFood->numberselect('pageLimit', [5, 10, 15, 20, 25, 50, 100], ['val' => 10]); ?>件</td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                承認ルートコード
            </td>
            <td>
                <div class="flexbox-flex-start">
                    <div id="shoninRouteCodeRangeArea">
                        <?= $this->AspitFood->text('shoninRouteCodeFrom', 4, ['class' => 'alphabet numeric-4']); ?>
                        ～
                        <?= $this->AspitFood->text('shoninRouteCodeTo', 4, ['class' => 'alphabet numeric-4']); ?>
                    </div>
                    <div id="shoninRouteCodeMethodArea">
                        <?= $this->AspitFood->radio('shoninRouteCodeMethod', CodeMethod::getLimitedList(), ['val' => CodeMethod::VALUE]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                承認ルート名
            </td>
            <td>
                <div class="flexbox-flex-start">
                    <?= $this->AspitFood->text('shoninRouteName', 30); ?>
                    <div id="shoninRouteNameMethodArea">
                        <?= $this->AspitFood->radio('shoninRouteNameMethod', NameMethod::getList(), ['val' => NameMethod::FUZZY_SEARCH]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label-search shonintantoUserSearch">
                <label>承認担当ユーザ情報<?= $this->AspitFood->loupeIcon(); ?></label>
            </td>
            <td>
                <div>
                    <?= $this->AspitFood->text('shonintantoUser', 8); ?>
                    <label id="displayShonintantoUser"></label>
                    <?php $this->addSearchLayerList('user'); ?>
                </div>
            </td>
        </tr>
        <?php /* 企業ログイン以外 */ ?>
        <?php if ($this->getAspitSession()->workUserType() !== UserType::HONBU): ?>
            <tr>
                <td class="criteria-cell-label">
                    承認依頼先設定
                </td>
                <td>
                    <div id="settingShoninOrderMethodArea">
                        <?= $this->AspitFood->radio('shoninOrderMethod', ExistsFilter::getList109(), ['val' => ExistsFilter::ALL]); ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label-search shoninOrderUserSearch">
                    <label>承認依頼先ユーザ情報<?= $this->AspitFood->loupeIcon(); ?></label>
                    <div id="loadSearchlayer"><span></span></div>
                </td>
                <td>
                    <div>
                        <?= $this->AspitFood->text('shoninOrderUser', 8); ?>
                        <label id="displayShoninOrderUser"></label>
                    </div>
                </td>
            </tr>
        <?php endif ?>
    </table>
</div>
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(null, ['id' => 'fmf251Form', 'target' => 'FMF251', 'url' => '/food/safety/fmf251']); ?>
<?= $this->AspitFood->hidden('initialShoninRouteCode', ['val' => '']); ?>
<?= $this->AspitFood->hidden('showMeisaiFlag', ['val' => '0']); ?>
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

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<div id="resultContainer">
</div>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'openWindowFmf251Form', 'type' => 'post', 'target' => 'windowFmf251', 'url' => $this->Url->build(['controller' => 'Fmf251', '_base' => false])]); ?>
<input type="hidden" name="popup" value="1">
<?= $this->AspitFood->formEnd(); ?>

<!-- 外部サービスの利用 -->
<script type="application/javascript" src="https://view.fullstar10.com/js/review.js"></script>