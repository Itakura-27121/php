<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\PageLimit;
use App\View\AspitFoodView;

/**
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
 * @var string        $minYear
 * @var string        $maxYear
 * @var mixed[]       $searchFormData
 * @var mixed[]       $mHacchuControl
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<?php if ($isPopup): ?>
    <li id="commandWindowClose" class="text-button command-button">閉じる</li>
<?php else: ?>
    <li id="commandBackToTop" class="text-button command-button">ＴＯＰ</li>
    <?php if ($urlOfBackToMenu): ?>
        <li id="commandBackToMenu" class="text-button command-button">メニュー<br>に戻る</li>
    <?php endif; ?>
<?php endif; ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandToggleCriteria" class="text-button command-button">条件表示</li>
<li id="commandToggleUpdate" class="text-button command-button command-important">更新</li>

<?php $this->end(); /*▲▲▲ コマンドリスト（右側）の終了 ▲▲▲*/ ?>

<?php $this->start('titleContents'); /*▼▼▼ タイトルコンテンツの開始 ▼▼▼*/ ?>
<!--タイトルコンテンツ-->
<div class="flexbox-space-between">
    <div>
        <div class="title-main"><?= h($mainTitle); ?></div>
        <div class="title-sub"><?= lfToBr(h($subTitle)); ?></div>
    </div>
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
<?= $this->Form->create(NULL, ['id' => 'searchForm', 'type' => 'post']); ?>
<div class="criteria-none-tab-area">
    <div id="actionResetCriteria" class="reset-criteria-button text-button">
        <?= $this->AspitFood->resetIcon(); ?>入力リセット
    </div>
</div>
<div class="criteria-none-tab">
    <div class="criteria-group-header flexbox-space-between">
        <div class="flexbox-flex-start">抽出条件</div>
        <div class="flexbox-flex-end"></div>
        <div>
            <div id="actionToggleCriteria" class="toggle-criteria-button text-button">
                <span id="actionToggleCriteriaText">抽出条件を閉じる</span>
                <span id="actionToggleCriteriaSymbol" class="toggle-symbol">▲</span>
            </div>
        </div>
    </div>
</div>

<table id="criteriaTable" class="criteria-table">
    <tr id="criteriaRowHacchuDate">
        <td class="criteria-cell-label">
            発注日
        </td>
        <td>
            <?= $this->AspitFood->nengappi('hacchuDate', $minYear, $maxYear, h($searchFormData['hacchuDate'])); ?>
            <br/>
            <div>
                <span class="tanaoroshi-date-header">棚卸日：</span>
                <span class="tanaoroshi-date-main"></span>
                <span class="tanaoroshi-date-footer">(営業終了時点)</span>
                <?= $this->AspitFood->hidden("tanaoroshiDate") ?>
            </div>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            <label>表示件数</label>
        </td>
        <td class="cell-criteria-field">
            <?= $this->AspitFood->numberselect('pageLimit', PageLimit::getValueList(), ['val' => h($searchFormData['pageLimit'])]); ?>
            件
        </td>
    </tr>
    <?php if ($searchFormData['bumonExistFlg']): ?>
        <tr id="criteriaRowBumon">
            <td class="criteria-cell-label">
                <label for="bumonCode">部門名</label>
            </td>
            <td>
                <select name="bumonCode" id="bumonCode" class="criteria-selectbox"></select>
            </td>
        </tr>
    <?php else: ?>
        <?= $this->AspitFood->hidden('bumonCode', ["value" => "0"]) ?>
    <?php endif; ?>
    <tr id="criteriaRowHacchuBunrui">
        <td class="criteria-cell-label">
            <label for="hacchuBunrui">発注分類</label>
        </td>
        <td>
            <select name="hacchuBunrui" id="hacchuBunrui" class="criteria-selectbox"></select>
        </td>
    </tr>
    <tr id="criteriaRowShiiresaki">
        <td class="criteria-cell-label-search" id="idShiiresakiSearch">
            <label for="shiiresakiAndDeliveryBumon">仕入先<?= $this->AspitFood->loupeIcon(); ?></label>
            <?php $this->addSearchLayerList('shiiresakiAndDeliveryBumon'); ?>
        </td>
        <td>
            <select name="shiiresakiAndDeliveryBumon" id="shiiresakiAndDeliveryBumon"
                    class="criteria-selectbox"></select>
        </td>
    </tr>
    <tr id="criteriaRowDeliveryPattern">
        <td class="criteria-cell-label">
            <label for="deliveryPatternCode">配送パターン</label>
        </td>
        <td>
            <select name="deliveryPatternCode" id="deliveryPatternCode" class="criteria-selectbox">
            </select>
        </td>
    </tr>
    <tr id="criteriaRowShokuzaiDaibunrui">
        <td class="criteria-cell-label">
            <label for="daiBunruiCode">食材大分類</label>
        </td>
        <td>
            <select name="daiBunruiCode" id="daiBunruiCode" class="criteria-selectbox"></select>
        </td>
    </tr>
    <?php if ($mHacchuControl['食材中分類表示'] === "1"): ?>
        <tr id="criteriaRowShokuzaiChubunrui">
            <td class="criteria-cell-label">
                <label for="chuBunruiCode">食材中分類</label>
            </td>
            <td>
                <select name="chuBunruiCode" id="chuBunruiCode" class="criteria-selectbox"></select>
            </td>
        </tr>
    <?php endif; ?>
    <tr id="criteriaRowShokuzaiCode">
        <td class="criteria-cell-label">
            食材コード
        </td>
        <td>
            <div id="shokuzaiCodeRangeArea">
                <input type="text" name="shokuzaiCodeFrom" title="食材コード(開始)" maxlength="13"
                       class="alphabet"
                       value="<?= h($searchFormData['shokuzaiCodeFrom']) ?>"/>
                ～
                <input type="text" name="shokuzaiCodeTo" title="食材コード(終了)" maxlength="13"
                       class="alphabet"
                       value="<?= h($searchFormData['shokuzaiCodeTo']) ?>"/>
            </div>
            <div id="shokuzaiCodeListArea" class="display-none">
                    <textarea name="shokuzaiCodeList" id="shokuzaiCodeList" title="食材コード(複数)"
                              rows="5"><?= h($searchFormData['shokuzaiCodeList']) ?></textarea>
            </div>
            <div id="shokuzaiCodeMethodArea">
                <?= $this->AspitFood->radio('shokuzaiCodeMethod', CodeMethod::getList(), ['val' => h($searchFormData['shokuzaiCodeMethod'])]); ?>
            </div>
        </td>
    </tr>
    <tr id="criteriaRowShokuzaiName">
        <td class="criteria-cell-label">
            食材名称
        </td>
        <td class="cell-criteria-field">
            ＊ <?= $this->AspitFood->text('shokuzaiName', 50); ?> ＊
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            <label for="displayOrder">表示順</label>
        </td>
        <td>
            <?= $this->AspitFood->select("displayOrder", $searchFormData["sortOrderList"], ["class" => "criteria-selectbox", "default" => $searchFormData["sortOrderDefault"]]) ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            入力方法
        </td>
        <td>
            <div id="RowInputWayRangeArea">
                <?= $this->AspitFood->radio('inputWay', ["棚卸数、発注数をそれぞれ入力する", "棚卸数のみ入力する"], ['value' => h($searchFormData['inputWay'])]); ?>
            </div>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            棚卸未入力<br/>確認
        </td>
        <td>
            <label>
                <?= $this->AspitFood->checkbox('tanaoroshiNotInputCheck', ['checked' => ($searchFormData['tanaoroshiNotInputCheck'] == 1)]); ?>
                棚卸未入力食材が存在する場合、ページ遷移時に確認メッセージを表示する
            </label>
        </td>
    </tr>
</table>
<?= $this->AspitFood->hidden("tenpoCode", ["value" => $searchFormData['tenpoCode']]); ?>
<?= $this->Form->end(); ?>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>
<div class="tenpo-name">
    【店舗名】 ： <?= h($searchFormData["tenpoName"]) ?>
</div>
<div id="requestAdditionFlexContainer" class="flexbox-space-between">
    <div id="requestAdditionFlexLeft">
    </div>
    <div id="actionSearch" class="request-action-button text-button">
        検索
    </div>
    <div id="commandSearchExecute_Registered" class="request-action-button request-action-hacchu-button text-button">
        発注入力済検索
    </div>
    <div id="requestAdditionFlexRight">&nbsp;</div>
</div>
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<div class="layer-description" id="description_tanaoroshiAmount">
    <div class="flexbox-space-between">
        <div class="title-main">「棚卸数」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        表示されている棚卸日の "営業終了時点の在庫数" を入力します。<br/>
        <br/>
        ＜入力値エラー判断について＞<br/>
        入力後に項目の背景色が赤く表示された場合、入力値エラーと判断されています。<br/>
        入力内容に誤りがないか、ご確認ください。<br/>
        ・0以上の数値で入力されていること<br/>
        ・整数部：7桁以内、小数部：3桁以内であること<br/>
        ・棚卸入力値×入数×単価が8桁以内であること （棚卸金額が8桁以内であること）<br/>
        ・発注数がラベル表示の場合、<br/>
        <span class="row-indentation">必要数が7桁以内であること</span><br/>
        <span class="row-indentation">必要数×入数×単価が7桁以内であること （発注金額が7桁以内であること）</span>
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
