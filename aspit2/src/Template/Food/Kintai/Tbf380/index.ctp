<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\PageLimit;
use App\View\AspitFoodView;

/**
 * 「マスタ／認証時画像照会」の検索条件画面のCTPファイル。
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
 * @version  Rev 22.6.14  No.196 (株)トリプルアイズ顔認証システム連携機能追加（s-1083） 新規作成 by 吉村
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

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
    <div class="criteria-group-content">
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
                    検索対象
                </td>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->radio('imageType', ['person' => 'マスタ顔画像', 'identify' => '認証時顔画像'], ['val' => 'person', 'class' => 'image-type']); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label-search" id="tenpoSearchContainer">
                    店舗名<?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('tenpo'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full', 'multiple' => false, 'size' => 5]) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label-search" id="employeeSearchContainer">
                    従業員<?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('employee'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->text('employeeCode', 8, ['class' => 'numeric-8']) ?>
                    <span id="employeeName"></span>
                </td>
            </tr>
            <tr class="only-identify">
                <td class="criteria-cell-label" rowspan="2">
                    対象期間
                </td>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->radio('targetDateRange', [CodeMethod::VALUE => '単日指定', CodeMethod::RANGE => '範囲指定'], ['val' => CodeMethod::VALUE, 'disabled' => true, 'class' => 'target-date-range']); ?>
                </td>
            </tr>
            <tr class="only-identify">
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->nengappi('targetDateFrom', $searchFormData['minYear'], $searchFormData['maxYear'], h($searchFormData['targetDateFrom']), ['disabled' => true]); ?>
                    <span id="targetDateToArea">
                        ～
                        <?= $this->AspitFood->nengappi('targetDateTo', $searchFormData['minYear'], $searchFormData['maxYear'], h($searchFormData['targetDateTo']), ['disabled' => true]); ?>
                    </span>
                </td>
            </tr>
            <tr class="only-identify">
                <td class="criteria-cell-label">
                    認証成否
                </td>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->radio('identifyResult', [EnableFilter::ENABLE => '成功', EnableFilter::DISABLE => '失敗', EnableFilter::ALL => '全て'], ['val' => EnableFilter::ENABLE, 'disabled' => true]); ?>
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
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<div id="resultContainer">
</div>



