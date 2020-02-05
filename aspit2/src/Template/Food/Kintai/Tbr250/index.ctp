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
 * @var array         $outputWarningList
 * @version Rev 19.12.4  No.19_017 警告機能追加(s-939、s-1006) 新規作成 by 廣瀬
 */

//警告表示条件のrowspan用（3件ごとに2行 + 表示切替ボタンエリア1行）
$rowspanOfWarningCategoryList = (int)ceil(count($outputWarningList) / 2) * 3 + 1;

//警告表示条件表示用リスト作成
$isOdd = true;
$warningCategoryPairList = [];
foreach ($outputWarningList as $item) {
    if ($isOdd) {
        $warningCategoryPairList[] = [
            'left'  => $item,
            'right' => [],
        ];
    } else {
        $warningCategoryPairList[count($warningCategoryPairList) - 1]['right'] = $item;
    }
    $isOdd = !$isOdd;
}


/**
 * 表示用警告カテゴリリストの作成処理。
 *
 * @param array $outputWarningList 警告カテゴリリスト
 * @return array 加工した警告カテゴリリスト
 */
$list = function ($outputWarningList) {
    $array = array([], []);
    foreach ($outputWarningList as $item) {
        if (sizeof($array[0]) == sizeof($array[1])) {
            array_push($array[0], $item);
        } else {
            array_push($array[1], $item);
        }
    }
    array_push($array[1], []);
    return $array;
};

?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandPreview" class="text-button command-button display-none">プレビュー</li>

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<?php if ($searchFormData['backUrl']): ?>
    <li id="commandBack" class="text-button command-button">戻る</li>
<?php endif; ?>
<li id="commandDownload" class="text-button command-button display-none">ダウン<br>ロード</li>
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
        <div class="title-sub"><?= lfToBr(h($subTitle)); ?></div>
    </div>
    <div class="flexbox-flex-end">
        <div id="actionToggleCriteria" class="toggle-criteria-button text-button">
            <span id="actionToggleCriteriaText">検索条件を閉じる</span>
            <span id="actionToggleCriteriaSymbol" class="toggle-symbol">▲</span>
        </div>
    </div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ 抽出条件コンテンツの開始 ▼▼▼*/ ?>
<!--抽出条件コンテンツ-->
<?= $this->AspitFood->formCreate(NULL, ['id' => 'searchForm', 'type' => 'post']); ?>

<?= $this->AspitFood->hidden('createDateTime', ['val' => '']); ?>
<?= $this->AspitFood->hidden('hidSelectedKigyoName', ['val' => '']); ?>
<?= $this->AspitFood->hidden('hidSelectedTenpoName', ['val' => '']); ?>
<?= $this->AspitFood->hidden('hidSelectedWarning', ['val' => '']); ?>
<?= $this->AspitFood->hidden('hidExecuteKubun', ['val' => '']); ?>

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
                    検索条件
                </td>
                <td class="cell-criteria-field" colspan="3">
                    <?= $this->AspitFood->radio('searchCriteria', ['1' => '対象日付指定', '2' => '対象月度指定', '3' => '範囲指定'], ['val' => '1']); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    表示区分
                </td>
                <td class="cell-criteria-field" colspan="3">
                    <div id="displayKubun">
                        <?= $this->AspitFood->radio('displayKubun', ['1' => 'シフト', '2' => '勤怠', '3' => 'エラー'], ['val' => '1']); ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    対象期間
                </td>
                <td class="cell-criteria-field" colspan="3">
                    <div id="targetDate" class="">
                        <?= $this->AspitFood->nengappi('targetDate', $searchFormData['minYear'], $searchFormData['maxYear'], $searchFormData['targetDate'], ['prependBlank' => false, 'withoutWeek' => false, 'unlimitedYear' => $isAspit]); ?>
                    </div>
                    <div id="targetGetsudo" class="display-none">
                        <?= $this->AspitFood->nengetsu('targetGetsudo', $searchFormData['minYear'], $searchFormData['maxYear'], $searchFormData['targetGetsudo'], ['getsudo' => true, 'unlimitedYear' => $isAspit]); ?>
                        <?= $this->AspitFood->hidden('targetGetsudo_D', ['val' => '1']); ?>
                    </div>
                    <div id="targetDateFromTo" class="display-none">
                        <?= $this->AspitFood->nengappi('targetDateFrom', $searchFormData['minYear'], $searchFormData['maxYear'], $searchFormData['targetDateFrom'], ['prependBlank' => false, 'withoutWeek' => false, 'unlimitedYear' => $isAspit]); ?>
                        ～
                        <?= $this->AspitFood->nengappi('targetDateTo', $searchFormData['minYear'], $searchFormData['maxYear'], $searchFormData['targetDate'], ['prependBlank' => false, 'withoutWeek' => false, 'unlimitedYear' => $isAspit]); ?>
                    </div>
                </td>
            </tr>
            <?php if ($fcmode === FcMode::FC_SEE || $fcmode === FcMode::FC_SER): ?>
                <tr>
                    <td class="criteria-cell-label">
                        <?php if ($fcmode === FcMode::FC_SEE): ?>
                            企業名(R)
                        <?php else: ?>
                            企業名(E)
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
                        店舗名<?= $this->AspitFood->loupeIcon(); ?>
                        <?php $this->addSearchLayerList('tenpo'); ?>
                    </td>
                    <td class="cell-criteria-field" colspan="3">
                        <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full', 'multiple' => false]) ?>
                    </td>
                </tr>
            <?php endif; ?>
            <tr>
                <td class="criteria-cell-label">従業員区分</td>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->radio('employeeKubun', ['1' => '社員', '2' => 'PA', '3' => '全員'], ['val' => '3']); ?>
                </td>
                <td class="criteria-cell-label-search" id="employeeSearch" style="width: 150px;">
                    従業員<?= $this->AspitFood->loupeIcon(); ?>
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
                    表示順
                </td>
                <td class="cell-criteria-field" colspan="2">
                    <?= $this->AspitFood->radio('displayOrder', ['1' => '従業員順', '2' => '対象期間順'], ['val' => '1']); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label cell-header-output-criteria">
                    超過時間表示
                </td>
                <td class="cell-criteria-field" colspan="2">
                    <?= $this->AspitFood->radio('overtimeWriteMethod', ['2' => '６０進法表示', '1' => '１０進法表示'], ['val' => '2']); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label cell-header-output-criteria"
                    rowspan=<?= $rowspanOfWarningCategoryList ?>>
                    警告表示条件
                </td>
                <td class="cell-criteria-field" colspan="2">
                    <div id="buttonSelectUnselected" class="text-button select-criteria-button button-left">「未選択」選択
                    </div>
                    <div id="buttonSelectAll" class="text-button select-criteria-button button-left">「全て」選択</div>
                    <div id="buttonDisplayNoneAll" class="text-button display-criteria-button button-right">条件を全て非表示
                    </div>
                    <div id="buttonDisplayAll" class="text-button display-criteria-button button-right">条件を全て表示
                    </div>
                </td>
            </tr>

            <?php foreach ($warningCategoryPairList as $item): ?>
                <tr>
                    <td class="criteria-cell-label cell-header-warning-list">
                        <?= $item['left']['categoryName'] ?>
                    </td>
                    <td class="criteria-cell-label cell-header-warning-list">
                        <div class="flexbox-space-between" data-category-code="<?= $item['left']['categoryCode'] ?>">
                            <?php if ($item['right']): ?>
                                <?= $item['right']['categoryName'] ?>
                            <?php else: ?>
                                <div></div>
                            <?php endif; ?>
                            <?= $this->AspitFood->toggleTriangleIcons('toggleDisplayCategory' . $item['left']['categoryCode']) ?>
                        </div>
                    </td>
                </tr>
                <tr id="warningCategoryListRow<?= $item['left']['categoryCode'] ?>" class="warning-category-list-row">
                    <td class="cell-criteria-field cell-warning-list">
                        <?php
                        $warningList = ['0' => '全て', '-1' => '未選択'] + $item['left']['warningList'];
                        ?>
                        <?= $this->AspitFood->select('warningList' . $item['left']['categoryCode'], $warningList, ['class' => 'width-full selectWarningList', 'multiple' => true, 'size' => 3]) ?>
                        <?= $this->AspitFood->hidden('hidSelectedWarningCsv' . $item['left']['categoryCode'], ['class' => 'selectedWarningCsv', 'val' => '']); ?>
                    </td>
                    <td class="cell-criteria-field cell-warning-list">
                        <?php if ($item['right']): ?>
                            <?php
                            $warningList = ['0' => '全て', '-1' => '未選択'] + $item['right']['warningList'];
                            ?>
                            <?= $this->AspitFood->select('warningList' . $item['right']['categoryCode'], $warningList, ['class' => 'width-full selectWarningList', 'multiple' => true, 'size' => 3]) ?>
                            <?= $this->AspitFood->hidden('hidSelectedWarningCsv' . $item['right']['categoryCode'], ['class' => 'selectedWarningCsv', 'val' => '']); ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>
<?= $this->AspitFood->hidden('fcmode', ['val' => $fcmode]); ?>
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
<?= $this->AspitFood->hidden('createDateTime', ['val' => '']); ?>
<?= $this->AspitFood->hidden('searchCriteria', ['val' => 0]); ?>
<?= $this->AspitFood->hidden('displayKubun', ['val' => 0]); ?>
<?= $this->AspitFood->hidden('targetTermFrom', ['val' => '']); ?>
<?= $this->AspitFood->hidden('targetTermTo', ['val' => '']); ?>
<?= $this->AspitFood->hidden('targetTermGetsudo', ['val' => '']); ?>
<?= $this->AspitFood->hidden('kigyoCode', ['val' => 0]); ?>
<?= $this->AspitFood->hidden('tenpoCode', ['val' => 0]); ?>
<?= $this->AspitFood->hidden('employeeKubun', ['val' => 0]); ?>
<?= $this->AspitFood->hidden('displayEmployeeCode', ['val' => 0]); ?>
<?= $this->AspitFood->hidden('displayOrder', ['val' => 0]); ?>
<?= $this->AspitFood->hidden('overtimeWorkDisplayDecimalSystem', ['val' => 0]); ?>
<?= $this->AspitFood->hidden('pageNumber', ['val' => 0]); ?>
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTbr040Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Tbr040', '_base' => false])]); ?>
<?= $this->AspitFood->hidden('createDateTime', ['val' => '']); ?>
<?= $this->AspitFood->hidden('searchCriteria', ['val' => 0]); ?>
<?= $this->AspitFood->hidden('displayKubun', ['val' => 0]); ?>
<?= $this->AspitFood->hidden('targetTermFrom', ['val' => '']); ?>
<?= $this->AspitFood->hidden('targetTermTo', ['val' => '']); ?>
<?= $this->AspitFood->hidden('targetTermGetsudo', ['val' => '']); ?>
<?= $this->AspitFood->hidden('kigyoCode', ['val' => 0]); ?>
<?= $this->AspitFood->hidden('tenpoCode', ['val' => 0]); ?>
<?= $this->AspitFood->hidden('employeeKubun', ['val' => 0]); ?>
<?= $this->AspitFood->hidden('displayEmployeeCode', ['val' => 0]); ?>
<?= $this->AspitFood->hidden('displayOrder', ['val' => 0]); ?>
<?= $this->AspitFood->hidden('overtimeWorkDisplayDecimalSystem', ['val' => 0]); ?>
<?= $this->AspitFood->hidden('pageNumber', ['val' => 0]); ?>
<?= $this->AspitFood->formEnd(); ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'backToPrePageForm', 'type' => 'post', 'url' => $searchFormData['backUrl']]); ?>
<?= $this->AspitFood->hidden('isReturnToThis', ['val' => '1']); ?>
<?= $this->AspitFood->hidden('criteriaJson', ['val' => $searchFormData['criteriaJson']]); ?>
<?= $this->AspitFood->hidden('fcmode', ['val' => $fcmode]); ?>
<?= $this->AspitFood->hidden('popup', ['val' => $isPopup ? '1' : '0']); ?>
<?= $this->AspitFood->formEnd(); ?>



