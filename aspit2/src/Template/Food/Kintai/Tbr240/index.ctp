<?php
//インポート
use App\Common\Enum\Food\FcMode;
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
 * @var bool          $isPopup
 * @var string        $fcmode
 * @var string        $tenpoKubun
 * @var string        $baseDate
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var mixed[]       $searchFormData
 * @version  Rev 18.11.21 No.17_088 勤怠大改修PJ_2次 新規作成 by 益田
 * @version Rev 20.1.20  No.73 iOS12,iOS13,iPadOS,Android9対応のための改修（s-1031） by 川村
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<?php if ($searchFormData['searchFromTimeRecorder'] === "0"): ?>
    <?php if ($isPopup): ?>
        <li id="commandWindowClose" class="text-button command-button">閉じる</li>
    <?php elseif ($urlOfBackToMenu): ?>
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
    <div class="criteria-group-header">
        抽出条件
    </div>
    <div class="criteria-group-content">
        <table id="criteriaTable" class="criteria-table">
            <tr id="criteriaTablePageLimit">
                <td class="criteria-cell-label">
                    <label>表示件数</label>
                </td>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->numberselect('limit', PageLimit::getValueList(), ['val' => h($searchFormData['limit'])]); ?>
                    件
                </td>
            </tr>

            <?php if ($searchFormData['searchFromTimeRecorder'] !== "1"): ?>
                <?php if ($fcmode === FcMode::FC_SEE): ?>
                    <tr>
                        <td class="criteria-cell-label">
                            <label for="kigyoCode">企業名（R）</label>
                        </td>
                        <td>
                            <select name="kigyoCode" id="kigyoCode" class="width-full"></select>
                        </td>
                    </tr>
                <?php elseif ($fcmode === FcMode::FC_SER): ?>
                    <tr>
                        <td class="criteria-cell-label">
                            <label for="kigyoCode">企業名（E）</label>
                        </td>
                        <td>
                            <select name="kigyoCode" id="kigyoCode" class="width-full"></select>
                        </td>
                    </tr>
                <?php elseif ($fcmode === FcMode::SVR): ?>
                    <tr>
                        <td class="criteria-cell-label">
                            <label for="kigyoCode">企業名</label>
                        </td>
                        <td>
                            <select name="kigyoCode" id="kigyoCode" class="width-full"></select>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php if (!$isTenpo): ?>
                    <tr>
                        <td class="criteria-cell-label-search" id="idTenpoSearch">
                            <label>店舗名<?= $this->AspitFood->loupeIcon(); ?></label>
                            <?php $this->addSearchLayerList('tenpo'); ?>
                        </td>
                        <td>
                            <?= $this->AspitFood->select('tenpoPkey', [], ['name' => 'tenpoPkey', 'class' => 'width-full', 'multiple' => true, 'size' => '6']) ?>
                        </td>
                    </tr>
                <?php endif; ?>
            <?php endif; ?>
            <tr>
                <td class="criteria-cell-label">
                    <label>従業員区分</label>
                </td>
                <td>
                    <?= $this->AspitFood->radio('employeeKubun', ['0' => '社員', '1' => 'PA', '2' => '全員'], ['val' => '2']) ?>
                </td>
            </tr>
            <tr>
                <?php if ($searchFormData['searchFromTimeRecorder'] !== "1"): ?>
                    <?php // ﾒﾆｭｰ起動の場合は従業員検索可 ?>
                    <td class="criteria-cell-label-search" id="idEmployeeSearch">
                        <label>従業員<?= $this->AspitFood->loupeIcon(); ?></label>
                        <?php $this->addSearchLayerList('employee'); ?>
                    </td>
                <?php else: ?>
                    <?php // タイムレコーダーから起動の場合は従業員検索不可 ?>
                    <td class="criteria-cell-label">
                        <label>従業員</label>
                    </td>
                <?php endif; ?>
                <td class="cell-criteria-field">
                        <span id="employeeInfoArea">
                            <?= $this->AspitFood->text('employeeCode', 8, ['class' => 'numeric-8', 'val' => h($searchFormData['employeeCode'])]); ?>
                            <label id="displayEmployeeName"><?= h($searchFormData['displayEmployeeName']); ?></label>
                        </span>
                </td>
            </tr>

        </table>
    </div>
    <div class="criteria-group-header">
        表示条件
    </div>
    <div class="criteria-group-content">
        <table id="criteriaTable" class="criteria-table">
            <tr>
                <td class="criteria-cell-label">
                    <label>部署名</label>
                </td>
                <td>
                    <?= $this->AspitFood->radio('bushoDisplayKubun', ['1' => '表示', '0' => '非表示'], ['val' => '1']) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>表示順</label>
                </td>
                <td>
                    <?php if ($isTenpo) : ?>
                        <?= $this->AspitFood->radio('orderKubun', ['2' => '勤務状況、従業員コード順', '3' => '従業員コード順'], ['val' => '2']) ?>
                    <?php else : ?>
                        <?= $this->AspitFood->radio('orderKubun', ['1' => '店舗コード、勤務状況、従業員コード順', '2' => '勤務状況、従業員コード順', '3' => '従業員コード順'], ['val' => '1']) ?>
                    <?php endif; ?>
                </td>
            </tr>
        </table>
    </div>
</div>

<!--シフト表示用条件-->
<input type="hidden" id="onLoadViewShift" name="onLoadViewShift" value="<?= h($searchFormData['onLoadViewShift']) ?>">
<input type="hidden" name="fcmode" value="<?= h($fcmode) ?>">

<!--呼び出し元条件-->
<input type="hidden" id="searchFromTimeRecorder" name="searchFromTimeRecorder"
       value="<?= h($searchFormData['searchFromTimeRecorder']) ?>">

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
