<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\PageLimit;
use App\View\AspitFoodView;

/**
 * 「勤怠承認」の検索条件画面のCTPファイル。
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
 * @version  Rev 21.10.4  No.243 勤怠シフトアプリの開発 新規作成 by 吉村
 * @version  Rev 24.2.20  V2A9-496 応援データを考慮した勤怠承認機能の改修（s-1227） by 横尾
 */
$minYear = date_create_immutable()->modify('-1 year')->format('Y');
$maxYear = date_create_immutable()->modify('+1 year')->format('Y');
?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼ */ ?>
<!--コマンドリスト（右側）-->
<li id="commandGotoTbf050" class="text-button command-button">勤怠入力</li>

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
        <?php if ($isTenpo): ?>
            <tr>
                <td class="criteria-cell-label">
                    抽出対象
                </td>
                <td class="cell-criteria-field">
                    <?php
                    $targetFilterList = [
                        ExistsFilter::NOT_EXISTS => '自店舗所属の従業員のみ',
                        ExistsFilter::EXISTS     => '自店舗所属でない従業員のみ',
                        ExistsFilter::ALL        => '全て',
                    ];
                    ?>
                    <?= $this->AspitFood->radio('targetFilter', $targetFilterList, ['val' => ExistsFilter::ALL]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <span class="description">
                        承認担当
                        <input type="hidden" class="id" value="description_approvalFilter">
                    </span>
                </td>
                <td class="cell-criteria-field">
                    <label for="approvalFilter">
                        <?= $this->AspitFood->checkbox('approvalFilter', ['id' => 'approvalFilter', 'checked' => '0']); ?>
                        ログインユーザーが担当する従業員の勤怠データのみを表示する
                    </label>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label">
                ステータス
            </td>
            <td class="cell-criteria-field">
                <label>
                    <?= $this->AspitFood->checkbox('status_unapproved', ['checked' => true]); ?>
                    未承認
                </label>
                <label>
                    <?= $this->AspitFood->checkbox('status_approved', ['checked' => false]); ?>
                    承認済
                </label>
                <label>
                    <?= $this->AspitFood->checkbox('status_rejected', ['checked' => false]); ?>
                    却下
                </label>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                検索条件
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->radio('targetRangeKubun', ['1' => '月度', '2' => '日付'], ['val' => '1']) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label" rowspan="2">
                対象期間
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->radio('targetDateRange', ['1' => '単日指定', '2' => '範囲指定'], ['val' => '1']) ?>
            </td>
        </tr>
        <tr>
            <td colspan="3">
                <span id="targetDateFromArea">
                    <?= $this->AspitFood->nengappi('targetDateFrom', $minYear, $maxYear, h($searchFormData['targetDate']), ['unlimitedYear' => true]); ?>
                </span>
                <span id="targetYmFromArea">
                    <?= $this->AspitFood->nengetsu('targetYmFrom', $minYear, $maxYear, h($searchFormData['targetYm']), ['unlimitedYear' => true, 'getsudo' => true]); ?>
                </span>
                <span>～</span>
                <span id="targetDateToArea">
                    <?= $this->AspitFood->nengappi('targetDateTo', $minYear, $maxYear, h($searchFormData['targetDate']), ['unlimitedYear' => true]); ?>
                </span>
                <span id="targetYmToArea">
                    <?= $this->AspitFood->nengetsu('targetYmTo', $minYear, $maxYear, h($searchFormData['targetYm']), ['unlimitedYear' => true, 'getsudo' => true]); ?>
                </span>
            </td>
        </tr>
        <?php if (!$isTenpo): ?>
            <tr>
                <td class="criteria-cell-label-search" id="idTenpoSearch">
                    店舗名<?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('tenpo'); ?>
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full', 'val' => '0', 'size' => '4', 'multiple' => 'true']); ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label">
                部署名
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->select('busho', [], ['class' => 'width-full', 'val' => '0', 'size' => '4', 'multiple' => 'true']); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                従業員区分
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->radio('employeeKubun', ['0' => '社員', '1' => 'PA', '2' => '全員'], ['val' => '2']) ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label-search" id="idEmployeeSearch">
                従業員<?= $this->AspitFood->loupeIcon(); ?>
                <?php $this->addSearchLayerList('employee'); ?>
            </td>
            <td class="cell-criteria-field">
                <span id="employeeInfoArea">
                    <?= $this->AspitFood->text('employeeCode', 8, ['class' => 'numeric-8', 'val' => '']); ?>
                    <label id="displayEmployeeName"></label>
                </span>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                表示順
            </td>
            <td class="cell-criteria-field">
                <?php
                if ($isTenpo) {
                    $sortOrderList = [
                        '0' => '申請日時',
                        '1' => '従業員コード、申請日時',
                        '3' => '承認・却下日時（降順）、申請日時',
                        '4' => '承認・却下日時（降順）、従業員コード、申請日時',
                    ];
                } else {
                    $sortOrderList = [
                        '0' => '申請日時',
                        '1' => '従業員コード、申請日時',
                        '2' => '店舗コード、従業員コード、申請日時',
                        '3' => '承認・却下日時（降順）、申請日時',
                        '4' => '承認・却下日時（降順）、従業員コード、申請日時',
                        '5' => '承認・却下日時（降順）、店舗コード、従業員コード、申請日時',
                    ];
                }
                ?>
                <?= $this->AspitFood->select('sortOrder', $sortOrderList, ['val' => '0']); ?>
            </td>
        </tr>
    </table>
</div>
<input type="hidden" name="fcmode" value="<?= h($fcmode) ?>"/>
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
<div class="layer-description" id="description_approvalFilter">
    <div class="flexbox-space-between">
        <div class="title-main">「承認担当」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        ログオン店舗に所属している従業員の勤怠申請データを対象に、抽出条件を指定します。<br/>
        チェックを入れた場合、 従業員マスタで店舗ユーザによる承認が許可されているデータのみを絞り込み表示します。<br/>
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

<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTbf050Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Tbf050', '_base' => false])]); ?>
<?= $this->AspitFood->formEnd(); ?>
