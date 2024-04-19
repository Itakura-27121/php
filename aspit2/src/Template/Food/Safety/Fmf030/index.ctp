<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\PageLimit;
use App\Common\Enum\UserType;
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
 * @var array         $requestData
 * ・コントローラーで設定したView変数
 * @var array         $settingList
 * @var int           $pageLimit
 * @var string        $minYear
 * @var string        $maxYear
 * @version  Rev 23.9.26  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 中間
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<?php if ($this->getAspitSession()->workUserType() === UserType::SHIIRE): ?>
    <li id="commandInsertShohinInfoRequest" class="text-button command-button display-none">商品情報<br>登録依頼</li>
    <li id="commandInsertRequestCsv" class="text-button command-button display-none">登録依頼CSV</li>
<?php endif; ?>

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<?php if ($this->getAspitSession()->workUserType() === UserType::SHIIRE): ?>
    <li id="commandUpdateRelationRequest" class="text-button command-button command-important display-none">関連付<br>依頼確認</li>
<?php endif; ?>
<li id="commandUpdateAutoRelation" class="text-button command-button command-important display-none">自動<br>関連付け</li>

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
    <table id="criteriaTable" class="criteria-table"
           data-role="<?= $this->getAspitSession()->workUserType() === UserType::SHIIRE ? 'shiire' : 'kigyo' ?>">
        <tr>
            <td class="criteria-cell-label">
                表示件数
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->numberselect('pageLimit', PageLimit::getValueList(), ['val' => h($pageLimit)]); ?>
                件
            </td>
        </tr>
        <?php if ($this->getAspitSession()->workUserType() === UserType::SHIIRE): ?>
            <?php if ($settingList['ExistInHouseShokuzai']): ?>
                <tr>
                    <td class="criteria-cell-label">
                        <span>食材区分</span>
                    <td>
                        <?= $this->AspitFood->radio('shokuzaiKbn', ["ASPIT食材マスタ", "自社管理食材"], ['val' => "0", "1"]); ?>
                    </td>
                </tr>
            <?php endif; ?>
            <tr>
                <td class="criteria-cell-label-search" id="idKigyoSearch">
                    <label for="kigyoCode">企業名称</label><?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('kigyo'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('kigyoCode', [], ['class' => 'width-full', 'multiple' => true, 'size' => '5']); ?>
                </td>
            </tr>
        <?php else: ?>
            <tr>
                <td class="criteria-cell-label-search" id="idShiiresakiSearch">
                    <label for="shiiresakiCode">仕入先名称</label><?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('shiiresaki'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('shiiresakiCode', [], ['class' => 'width-full', 'multiple' => true, 'size' => '5']); ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label">
                <span><?= $this->getAspitSession()->workUserType() === UserType::SHIIRE ? '仕入先' : '企業' ?>食材コード</span>
            </td>
            <td>
                <?php /* ↓配下の<div>を上手く並べるために"flexbox-flex-start"の<div>を追加しています */ ?>
                <div class="flexbox-flex-start">
                    <div id="shokuzaiCodeRangeArea">
                        <?= $this->AspitFood->text('shokuzaiCodeFrom', 13, ['class' => 'alphabet numeric-13']); ?>
                        ～
                        <?= $this->AspitFood->text('shokuzaiCodeTo', 13, ['class' => 'alphabet numeric-13']); ?>
                    </div>
                    <div id="shokuzaiCodeListArea" class="display-none">
                        <?= $this->AspitFood->textarea('shokuzaiCodeList', 5, ['class' => 'alphabet numeric-13']); ?>
                    </div>
                    <div id="shokuzaiCodeMethodArea">
                        <?= $this->AspitFood->radio('shokuzaiCodeMethod', CodeMethod::getList(), ['val' => CodeMethod::VALUE]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span><?= $this->getAspitSession()->workUserType() === UserType::SHIIRE ? '仕入先' : '企業' ?>食材名称</span>
            <td>
                <?= $this->AspitFood->text('shokuzaiName', 50); ?>
                <?= $this->AspitFood->radio('shokuzaiNameCondition', ["全て含む", "いずれかを含む"], ['val' => "1", "2"]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label shokuzai-update">
                <span><?= $this->getAspitSession()->workUserType() === UserType::SHIIRE ? '仕入先' : '' ?>食材更新</span>
            </td>
            <td colspan="3">
                <?= $this->AspitFood->nengappi('updateDate', $minYear, $maxYear,
                    '', ['prependBlank' => true, 'unlimitedYear' => $isAspit]); ?>
                以降
                <div id="noDate" class="text-button input-button normal-color-button">指定無し</div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <span>関連商品有無</span>
            <td>
                <?= $this->AspitFood->radio('shohinUmu', ["全て", "無", "有"], ['val' => "0", "1", "2"]); ?>
            </td>
        </tr>
        <?php if ($this->getAspitSession()->workUserType() === UserType::SHIIRE): ?>
            <tr>
                <td class="criteria-cell-label">
                    <span>商品関連付け依頼</span>
                <td>
                    <?= $this->AspitFood->radio('shohinRequest', ["全て", "無", "有"], ['val' => "0", "1", "2"]); ?>
                </td>
            </tr>
        <?php endif; ?>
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
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<div id="resultContainer">
</div>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'openWindowTmf210Form', 'type' => 'post', 'target' => 'windowTmf210', 'url' => $this->Url->build(['controller' => 'Tmf210', 'prefix' => 'food/master', '_base' => false])]); ?>
<input type="hidden" name="defaultShokuzaiCode" value="">
<input type="hidden" name="defaultShokuzaiName" value="">
<input type="hidden" name="selectedKigyoCode" value="">
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'returnTmf210Form', 'type' => 'post', 'target' => 'windowTmf210', 'url' => $this->Url->build(['controller' => 'Tmf210', 'action' => 'update', 'prefix' => 'food/master', '_base' => false])]); ?>
<input type="hidden" name="shohinInfo_makerCode" value="">
<input type="hidden" name="shohinInfo_makerPrivateCode" value="">
<input type="hidden" name="shohinInfo_commonShohinCode" value="">
<input type="hidden" name="shohinInfo_ITFCode" value="">
<input type="hidden" name="shohinInfo_FDBFLG" value="">
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'openWindowFmf020Form', 'type' => 'post', 'target' => 'windowFmf020', 'url' => $this->Url->build(['controller' => 'Fmf020', '_base' => false])]); ?>
<input type="hidden" name="mode" value="">
<input type="hidden" name="makerCode" value="">
<input type="hidden" name="makerPrivateCode" value="">
<input type="hidden" name="commonShohinCode" value="">
<input type="hidden" name="itfCode" value="">
<input type="hidden" name="hideQualityFlg" value="">
<input type="hidden" name="hidePriceFlg" value="">
<input type="hidden" name="gyoshaCode" value="">
<input type="hidden" name="kigyoCode" value="">
<input type="hidden" name="popup" value="1">
<?= $this->AspitFood->formEnd(); ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'selectMeisaiForm', 'type' => 'post', 'target' => 'selectMeisaiForm', 'url' => $this->Url->build(['controller' => 'Fmf030', '_base' => false])]); ?>
<input type="hidden" name="deleteFlag" value="">
<input type="hidden" name="shokuzaiCode" value="">
<input type="hidden" name="kigyoCode" value="">
<input type="hidden" name="fdbFlg" value="">
<?= $this->AspitFood->formEnd(); ?>
<input type="hidden" id="fromTransName" value="<?= h($settingList['fromTransName']); ?>"/>
