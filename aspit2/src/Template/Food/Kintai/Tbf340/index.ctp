<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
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
 * @var mixed[]       $pageLimitList
 * @var string        $minYear
 * @var string        $maxYear
 * @var mixed[]       $targetTimeList
 * @var mixed[]       $salesList
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<?php if ($isPopup): ?>
    <li id="commandWindowClose" class="text-button command-button">閉じる</li>
<?php elseif ($urlOfBackToMenu): ?>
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

<div class="action-reset-criteria-area">
    <div id="actionResetCriteria" class="reset-criteria-button text-button">
        <?= $this->AspitFood->resetIcon(); ?>入力リセット
    </div>
</div>
<table id="criteriaTable" class="criteria-table">
    <tr>
        <td class="criteria-cell-label">
            <label>表示件数</label>
        </td>
        <td>
            <?= $this->AspitFood->numberselect('pageLimit', $pageLimitList, ['val' => h($searchFormData['pageLimit'])]); ?>
            件
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            <label>企業コード</label>
        </td>
        <td>
            <div class="flexbox-flex-start">
                <div id="kigyoCodeRangeArea">
                    <?= $this->AspitFood->text('kigyoCodeFrom', 8, ['class' => 'numeric-8']); ?>
                    ～
                    <?= $this->AspitFood->text('kigyoCodeTo', 8, ['class' => 'numeric-8']); ?>
                </div>
                <div id="kigyoCodeMethodArea">
                    <?= $this->AspitFood->radio('kigyoCodeMethod', CodeMethod::getLimitedList(), ['val' => CodeMethod::VALUE]); ?>
                </div>
            </div>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            <label>企業名称</label>
        </td>
        <td>
            ＊<?= $this->AspitFood->text('kigyoName', 100); ?>＊
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            <label>予約日時</label>
        </td>
        <td>
            <?= $this->AspitFood->nengappi('targetDate', $minYear, $maxYear, '', ['prependBlank' => true, 'unlimitedYear' => false, 'withoutWeek' => false, 'disabled' => false]); ?>
            <?= $this->AspitFood->numberselect('targetTime', $targetTimeList); ?>
            時
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            <label>データ移行状況</label>
        </td>
        <td>
            <input type="radio" id="migrationCondition_0" name="migrationCondition" value="0" checked>
            <label for="migrationCondition_0">全て</label>
            <br>
            <input type="radio" id="migrationCondition_1" name="migrationCondition" value="1">
            <label for="migrationCondition_1">移行未完了　※移行失敗も含む</label>
            (
            <label for="reserved">
                <?= $this->AspitFood->checkbox('reserved', ['id' => 'reserved', 'checked' => '1']) ?>予約済み
            </label>
            <label for="unreserved">
                <?= $this->AspitFood->checkbox('unreserved', ['id' => 'unreserved', 'checked' => '0']) ?>予約なし
            </label>
            )
            <br>
            <input type="radio" id="migrationCondition_2" name="migrationCondition" value="2">
            <label for="migrationCondition_2">移行完了</label>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            <label>表示順</label>
        </td>
        <td>
            <?= $this->AspitFood->radio('displayOrder', ['0' => '企業コード', '1' => '予約日時(降順)', '2' => '営業担当'], ['val' => '0']) ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            <label>営業担当</label>
        </td>
        <td>
            <?= $this->AspitFood->select('salesStaff', $salesList, ['class' => 'width-full', 'val' => '0']); ?>
        </td>
    </tr>
</table>
<div>
    <?= $this->AspitFood->hidden('minYear', ['val' => h($minYear)]); ?>
    <?= $this->AspitFood->hidden('maxYear', ['val' => h($maxYear)]); ?>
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

