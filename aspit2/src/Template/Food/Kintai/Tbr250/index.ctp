<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\View\AspitFoodView;

/**
 * 「警告者一覧」の検索条件画面のCTPファイル。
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
 * @var array         $settingList
 * @version Rev 19.12.4  No.19_017 警告機能追加(s-939、s-1006) 新規作成 by 廣瀬
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandPreview" class="text-button command-button">プレビュー</li>

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandRecalculate" class="text-button command-button display-none">警告<br>再計算</li>
<li id="commandLoadHistoryLayer" class="text-button command-button display-none">出力履歴</li>
<li id="commandConfigurePdf" class="text-button command-button display-none">帳票設定</li>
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
    <div class="criteria-group-header">
        抽出条件
    </div>
    <div class="criteria-group-content">
        <table id="criteriaTable" class="criteria-table">
            <tr>
                <td class="criteria-cell-label">
                    <label>検索条件</label>
                </td>
                <td class="cell-criteria-field" colspan="3">
                    <div class="flexbox-flex-start">
                        <div id="searchCriteria" class="flexbox-flex-start">
                            <?= $this->AspitFood->radio('searchCriteria', ['1' => '対象日付指定', '2' => '対象月度指定', '3' => '範囲指定'], ['val' => '1']); ?>
                        </div>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>表示区分</label>
                </td>
                <td class="cell-criteria-field" colspan="3">
                    <div class="flexbox-flex-start">
                        <div id="displayKbn">
                            <?= $this->AspitFood->radio('displayKbn', ['1' => 'シフト', '2' => '勤怠', '3' => 'エラー'], ['val' => '2']); ?>
                        </div>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>対象期間</label>
                </td>
                <td class="cell-criteria-field" colspan="3">
                    <div id="targetDate" class="">
                        <?= $this->AspitFood->nengappi('targetDate', 2018, 2020, '2019/12/05', ['prependBlank' => false, 'withoutWeek' => false]); ?>
                    </div>
                    <div id="targetMonth" class="display-none">
                        <?= $this->AspitFood->nengetsu('targetMonth', 2018, 2020, '2019/12', ['getsudo' => true]); ?>
                    </div>
                    <div id="target" class="display-none">
                        <?= $this->AspitFood->nengappi('targetDateFrom', 2018, 2020, '2019/12/05', ['prependBlank' => false, 'withoutWeek' => false]); ?>
                        ～
                        <?= $this->AspitFood->nengappi('targetDateTo', 2018, 2020, '2019/12/05', ['prependBlank' => false, 'withoutWeek' => false]); ?>
                    </div>
                </td>
            </tr>
            <?php if ($fcmode === FcMode::FC_SEE || $fcmode === FcMode::FC_SER): ?>
                <tr>
                    <td class="criteria-cell-label">
                        <?php if ($fcmode === FcMode::FC_SEE): ?>
                            <label>企業名(R)</label>
                        <?php else: ?>
                            <label>企業名(E)</label>
                        <?php endif; ?>
                    </td>
                    <td class="cell-criteria-field" colspan="3">
                        <?= $this->AspitFood->select('kigyo', [], ['class' => 'width-full', 'multiple' => false]) ?>
                    </td>
                </tr>
            <?php endif; ?>
            <?php if (!$isTenpo): ?>
                <tr>
                    <td id="tenpoSearch" class="criteria-cell-label-search">
                        <label>店舗名<?= $this->AspitFood->loupeIcon(); ?></label>
                        <?php $this->addSearchLayerList('tenpo'); ?>
                    </td>
                    <td class="cell-criteria-field" colspan="3">
                        <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full', 'multiple' => false]) ?>
                    </td>
                </tr>
            <?php endif; ?>
            <tr>
                <td class="criteria-cell-label"><label>従業員区分</label></td>
                <td class="cell-criteria-field">
                    <?php if ($isTenpo): ?>
                        <?= $this->AspitFood->radio('shainKubun', ['0' => '社員', '1' => 'ＰＡ', '2' => '全員'], ['val' => '1', 'disabled']); ?>
                    <?php else: ?>
                        <?= $this->AspitFood->radio('shainKubun', ['0' => '社員', '1' => 'ＰＡ', '2' => '全員'], ['val' => '2']); ?>
                    <?php endif; ?>
                </td>
                <td class="criteria-cell-label-search" id="idShainSearch" style="width: 150px;">
                    <label>従業員<?= $this->AspitFood->loupeIcon(); ?></label>
                    <?php $this->addSearchLayerList('employee'); ?>
                </td>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->text('employeeCode', 8, ['class' => 'numeric-8']) ?>
                    <span id="employeeName"></span>
                </td>
            </tr>
        </table>
    </div>
    <div class="criteria-group-header">
        表示条件
    </div>
    <div class="criteria-group-content">
        <table id="outputCriteriaTable" class="criteria-table">
            <tr>
                <td class="criteria-cell-label cell-header-output-criteria">
                    <label>表示順</label>
                </td>
                <td class="cell-criteria-field" colspan="2">
                    <div class="flexbox-flex-start">
                        <div id="displayOrder" class="flexbox-flex-start">
                            <?= $this->AspitFood->radio('displayOrder', ['1' => '従業員順', '2' => '対象期間順'], ['val' => '1']); ?>
                        </div>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label cell-header-output-criteria">
                    <label>超過時間表示</label>
                </td>
                <td class="cell-criteria-field" colspan="2">
                    <div class="flexbox-flex-start">
                        <div id="overTimeMethod" class="flexbox-flex-start">
                            <?= $this->AspitFood->radio('overTimeMethod', ['1' => '60進法表示', '2' => '10進法表示'], ['val' => '1']); ?>
                        </div>
                    </div>
                </td>
            </tr>
            <tr>
                <?php //TODO:設定済みの警告が表示できる分だけrowspanを設定する ?>
                <td class="criteria-cell-label cell-header-output-criteria" rowspan="9">
                    <label>警告表示条件</label>
                </td>
                <td class="cell-criteria-field" colspan="2">
                    <div id="buttonSelectUnselected" class="text-button select-criteria-button button-left">「未選択」選択
                    </div>
                    <div id="buttonSelectAll" class="text-button select-criteria-button button-left">「全て」選択</div>
                    <div id="buttonDisplayAll" class="text-button display-criteria-button button-right">条件を全て表示</div>
                    <div id="buttonDisplayNoneAll" class="text-button display-criteria-button button-right">条件を全て非表示
                    </div>
                </td>
            </tr>

            <?php for ($index = 1; $index <= 3; $index++): //TODO:設定済みの警告が表示できる分だけ繰り返す ?>
                <tr>
                    <td class="criteria-cell-label cell-header-warning-list">
                        条件
                    </td>
                    <td class="criteria-cell-label cell-header-warning-list">
                        条件
                        <div id="toggleButtonList" class="text-button button-right">リスト開閉ボタン</div>
                    </td>
                </tr>
                <tr>
                    <td class="cell-criteria-field cell-warning-list">
                        <?= $this->AspitFood->select('warningList', ['a', 'b', 'c', 'd'], ['class' => 'width-full', 'multiple' => true, 'size' => 3]) ?>
                    </td>
                    <td class="cell-criteria-field cell-warning-list">
                        <?= $this->AspitFood->select('warningList', ['a', 'b', 'c', 'd'], ['class' => 'width-full', 'multiple' => true, 'size' => 3]) ?>
                    </td>
                </tr>
            <?php endfor; ?>
            <tr>
                <td class="criteria-cell-label call-header-warning-list" colspan="2">
                    1か月の時間外労働時間（残業時間）の警告（全て選択）
                    <div id="toggleButtonList" class="text-button button-right">リスト開閉ボタン</div>
                </td>
            </tr>
            <tr>
                <td class="cell-criteria-field cell-warning-list" colspan="2">
                    <?= $this->AspitFood->select('warningList', ['a', 'b', 'c', 'd'], ['class' => 'width-full', 'multiple' => true, 'size' => 3]) ?>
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

<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTbr020Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Tbr020', '_base' => false])]); ?>
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTbr040Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Tbr040', '_base' => false])]); ?>
<?= $this->AspitFood->formEnd(); ?>


