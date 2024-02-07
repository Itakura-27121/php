<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\Master\TankaKubun;
use App\Common\Enum\Food\NameMethod;
use App\Common\Enum\PageLimit;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Master\Item\Tmf212Define;
use App\View\AspitFoodView;

/**
 * 「店舗毎単価設定（仕入先食材マスタ）」の検索条件画面のCTPファイル。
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
 * @var array         $requestData
 * @var bool          $isUpdateMode
 * @var bool          $isInputPhase
 * @var int           $pageLimit
 * @var array         $shokuzaiInfo
 * @version  Rev 23.6.20  V2A9-488 トーホー様買掛システム（1次フェーズ） 新規作成 by 川村
 * @version  Rev 24.2.6   V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 川村
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<?php if ($isInputPhase): ?>
    <li id="commandUpdateRecords" class="text-button command-button command-important display-none">更新</li>
<?php endif; ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandWindowClose" class="text-button command-button">閉じる</li>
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
            <td>
                <?= $this->AspitFood->numberselect('pageLimit', PageLimit::getValueList(),
                    ['val' => h($pageLimit)]); ?>
                件
            </td>
            <td class="criteria-cell-label">
                表示順
            </td>
            <td>
                <?= $this->AspitFood->radio('displayOrder', ['1' => '業態コード', '2' => '地区コード', '3' => '店舗コード'],
                    ['val' => '1']); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">店舗コード</td>
            <td colspan="3">
                <div class="flexbox-flex-start">
                    <div>
                        <?= $this->AspitFood->text('tenpoCodeFrom', 4,
                            ['class' => 'numeric-4']); ?>
                        ～
                        <?= $this->AspitFood->text('tenpoCodeTo', 4,
                            ['class' => 'numeric-4']); ?>
                    </div>
                    <div>
                        <?= $this->AspitFood->radio('tenpoCodeMethod', CodeMethod::getLimitedList(),
                            ['val' => CodeMethod::VALUE]); ?>
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                店舗名
            </td>
            <td colspan="3">
                <div class="flexbox-flex-start">
                    <?= $this->AspitFood->text('tenpoName', 50); ?>
                    <?= $this->AspitFood->radio('tenpoNameMethod', NameMethod::getList(),
                        ['val' => NameMethod::FUZZY_SEARCH]); ?>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                設定
            </td>
            <td colspan="3">
                <div class="flexbox-flex-start">
                    <?= $this->AspitFood->radio('settingExistsFilter', ExistsFilter::getList109(),
                        ['val' => ExistsFilter::ALL]); ?>
                </div>
            </td>
        </tr>
    </table>
</div>
<?php /* Tmf210からの引継ぎ項目 */ ?>
<?php foreach ($requestData as $name => $value): ?>
    <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
<?php endforeach; ?>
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
<?php /* 登録対象食材情報表示部 */ ?>
<div id="shokuzaiInformationContainer">
    <table class="detail-table">
        <thead>
        <tr>
            <td>仕入先食材コード</td>
            <td>仕入先食材名称</td>
            <td>登録先企業名称</td>
        </tr>
        </thead>
        <tbody>
        <tr>
            <td><?= h($shokuzaiInfo['仕入先食材コード']) ?></td>
            <td><?= h($shokuzaiInfo['仕入先食材名称']) ?></td>
            <td><?= h($shokuzaiInfo['登録先企業名称']) ?></td>
        </tr>
        </tbody>
    </table>
</div>

<?php /* メッセージ部 */ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>

<?php /* 反映情報入力部 */ ?>
<?php if ($isInputPhase): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'reflectInformationInputForm', 'type' => 'post']); ?>
    <div id="reflectInformationInputContainer">
        <div id="reflectInformationInputTitleArea">
            <p>反映情報入力</p>
            <p>※単価は整数７桁、小数２桁以内を入力可能</p>
        </div>
        <table id="reflectInformationInputTable" class="detail-table width-auto">
            <thead>
            <tr>
                <td class="td-date">適用開始日
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                </td>
                <td class="td-tanka">本部単価
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                </td>
                <td class="td-date" rowspan="2">新単価開始日</td>
                <td class="td-tanka">本部新単価</td>
            </tr>
            <tr>
                <td class="td-date">適用終了日</td>
                <td class="td-tanka">店舗単価
                    <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                </td>
                <td class="td-tanka">店舗新単価</td>
            </tr>
            </thead>
            <tbody>
            <tr>
                <td class="td-date">
                    <?= $this->AspitFood->nengappi('applyStartDate', $requestData['minYear'], $requestData['maxYear'],
                        Tmf212Define::getFormatDate($requestData['applyStartDate'], DateTimeUtility::DATE),
                        ['unlimitedYear' => true]); ?>
                </td>
                <td class="td-tanka">
                    <?= $this->AspitFood->text('honbuTanka', 10,
                        ['class' => 'numeric-9', 'placeholder' => '120', 'value' => '']); ?>
                </td>
                <td class="td-date" rowspan="2">
                    <?= $this->AspitFood->nengappi('newTankaStartDate', $requestData['minYear'], $requestData['maxYear'], '',
                        ['unlimitedYear' => true, 'prependBlank' => true]); ?>
                </td>
                <td class="td-tanka">
                    <?= $this->AspitFood->text('newHonbuTanka', 10,
                        ['class' => 'numeric-9', 'placeholder' => '120', 'value' => '']); ?>
                </td>
            </tr>
            <tr>
                <td class="td-date">
                    <?= $this->AspitFood->nengappi('applyEndDate', $requestData['minYear'], $requestData['maxYear'],
                        Tmf212Define::getFormatDate($requestData['applyEndDate'], DateTimeUtility::DATE),
                        ['unlimitedYear' => true, 'prependBlank' => true]); ?>
                </td>
                <td class="td-tanka">
                    <?= $this->AspitFood->text('tenpoTanka', 10,
                        ['class' => 'numeric-9', 'placeholder' => '120', 'value' => '']); ?>
                    <span id="calcTenpoTanka"></span>
                    <?= $this->AspitFood->select('tenpoTankaKubun', TankaKubun::getList(),
                        ['class' => 'tenpo-tanka-kubun', 'value' => TankaKubun::FIX_VALUE]) ?>
                </td>
                <td class="td-tanka">
                    <?= $this->AspitFood->text('newTenpoTanka', 10,
                        ['class' => 'numeric-9', 'placeholder' => '120', 'value' => '']); ?>
                    <span id="calcNewTenpoTanka"></span>
                    <?= $this->AspitFood->select('newTenpoTankaKubun', TankaKubun::getList(),
                        ['class' => 'tenpo-tanka-kubun', 'value' => TankaKubun::FIX_VALUE]) ?>
                </td>
            </tr>
            </tbody>
        </table>
    </div>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="resultContainer">
</div>
