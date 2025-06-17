<?php
//インポート
use App\Common\Enum\PageLimit;
use App\View\AspitFoodView;

/**
 * 「得意先特別条件承認・確認画面」の検索条件画面のCTPファイル。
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
 * @var bool          $isChoai
 * @var bool          $isPopup
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var array         $settingList
 * @var int           $pageLimit
 * @version  Rev 25.5.19  V2A9-415 得意先特別条件設定を利用したリベート管理機能開発（s-1179） 新規作成 by 山下
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。
//TODO: 「proto」と言ったサンプルの残骸が残らないようにしてください。
?>
<?php //TODO:controllerで定義する
$isShiiresaki = true;
$minYear = 2000;
$maxYear = 2050;
$defaultDate = '2025/05/30';
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandKickExePreview" class="text-button command-button display-none">プレビュー</li>

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandKickExeDownload" class="text-button command-button display-none">ダウン<br>ロード</li>
<li id="commandLoadHistoryLayer" class="text-button command-button display-none">出力履歴</li>
<li id="commandUpdateRecords" class="text-button command-button command-important display-none">更新</li>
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
    <?php /* TODO: 囲みが必要な場合は、<div class="criteria-group-header">抽出条件</div>のようなヘッダと<div class="criteria-group-content">を追加してください */ ?>
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label">
                表示件数
            </td>
            <td class="cell-criteria-field">
                <?= $this->AspitFood->numberselect('pageLimit', PageLimit::getValueList(), ['val' => h($pageLimit)]); ?>
                件
            </td>
            <td class="criteria-cell-label">
                表示順
            </td>
            <td class="cell-criteria-field">
                <?php //TODO:controllerに記載。後で消す
                $displayOrderVal = [
                    '0' => '回答希望日',
                    '1' => '開始日',
                    '2' => '依頼日',
                    '3' => '依頼番号',
                    '4' => $isShiiresaki ? '企業担当者' : '仕入先担当者',
                ]; ?>
                <?= $this->AspitFood->radio('displayOrder', $displayOrderVal, ['val' => '1']); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                依頼日
            </td>
            <td class="cell-criteria-field" colspan="3">
                <?= $this->AspitFood->radio('isShowRequestedDateMethod', [0 => '指定なし', 1 => '日付範囲指定'], ['val' => 0]); ?>
                <div id="requestedDateFromTo">
                    <?= $this->AspitFood->nengappi('requestedDateFrom', $minYear, $maxYear, $defaultDate, ['unlimitedYear' => $isAspit]); ?>
                    ～
                    <span id="requestedDateTo">
                        <?= $this->AspitFood->nengappi('requestedDateTo', $minYear, $maxYear, $defaultDate, ['unlimitedYear' => $isAspit]); ?>
                    </span>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                回答希望日
            </td>
            <td class="cell-criteria-field" colspan="3">
                <?= $this->AspitFood->radio('isShowResponseDateMethod', [0 => '指定なし', 1 => '日付範囲指定'], ['val' => 0]); ?>
                <div id="responseDateFromTo">
                    <?= $this->AspitFood->nengappi('responseDateFrom', $minYear, $maxYear, $defaultDate, ['unlimitedYear' => $isAspit]); ?>
                    ～
                    <span id="responseDateTo">
                        <?= $this->AspitFood->nengappi('responseDateTo', $minYear, $maxYear, $defaultDate, ['unlimitedYear' => $isAspit]); ?>
                    </span>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                開始日
            </td>
            <td class="cell-criteria-field" colspan="3">
                <?= $this->AspitFood->radio('isShowBeginDateMethod', [0 => '指定なし', 1 => '日付範囲指定'], ['val' => 0]); ?>
                <div id="beginDateFromTo">
                    <?= $this->AspitFood->nengappi('beginDateFrom', $minYear, $maxYear, $defaultDate, ['unlimitedYear' => $isAspit]); ?>
                    ～
                    <span id="beginDateTo">
                        <?= $this->AspitFood->nengappi('beginDateTo', $minYear, $maxYear, $defaultDate, ['unlimitedYear' => $isAspit]); ?>
                    </span>
                </div>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                終了日
            </td>
            <td class="cell-criteria-field" colspan="3">
                <?= $this->AspitFood->radio('isShowEndDateMethod', [0 => '指定なし', 1 => '日付範囲指定'], ['val' => 0]); ?>
                <div id="endDateFromTo">
                    <?= $this->AspitFood->nengappi('endDateFrom', $minYear, $maxYear, $defaultDate, ['unlimitedYear' => $isAspit]); ?>
                    ～
                    <span id="endDateTo">
                        <?= $this->AspitFood->nengappi('endDateTo', $minYear, $maxYear, $defaultDate, ['unlimitedYear' => $isAspit]); ?>
                    </span>
                </div>
            </td>
        </tr>
        <?php if ($isShiiresaki): ?>
            <tr>
                <td class="criteria-cell-label-search" id="idKigyoSearch">
                    企業名<?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('kigyo'); ?>
                </td>
                <td class="cell-criteria-field" colspan="3">
                    <?= $this->AspitFood->select('kigyo', [], ['class' => 'width-full']) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label-search" id="idTenpoSearch">
                    店舗名<?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('tenpo'); ?>
                </td>
                <td class="cell-criteria-field" colspan="3">
                    <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full', 'multiple' => true, 'size' => 5]); ?>
                </td>
            </tr>
        <?php else: ?>
            <tr>
                <td class="criteria-cell-label-search" id="idShiiresakiSearch">
                    仕入先名<?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('shiiresaki'); ?>
                </td>
                <td class="cell-criteria-field" colspan="3">
                    <?= $this->AspitFood->select('shiiresaki', [], ['class' => 'width-full']) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    仕入先担当者
                </td>
                <td class="cell-criteria-field" colspan="3">
                    <?= $this->AspitFood->text('shiiresakiRepresentative', 255); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label-search" id="idTenpoSearch">
                    店舗名<?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('tenpo'); ?>
                </td>
                <td class="cell-criteria-field" colspan="3">
                    <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full', 'multiple' => false]); ?>
                </td>
            </tr>
        <?php endif; ?>
        <tr>
            <td class="criteria-cell-label">
                <?= $isShiiresaki ? '企業担当者' : '担当者' ?>
            </td>
            <td class="cell-criteria-field" colspan="3">
                <?= $this->AspitFood->text('kigyoRepresentative', 255); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                得意先
            <td class="cell-criteria-field" colspan="3">
                コード <?= $this->AspitFood->text('regularClientCode', 8, ['class' => 'alphabet numeric-8']); ?>
                名称 <?= $this->AspitFood->text('regularClientName', 50); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                商品名
            <td class="cell-criteria-field" colspan="3">
                コード <?= $this->AspitFood->text('productCode', 8, ['class' => 'alphabet numeric-8']); ?>
                名称 <?= $this->AspitFood->text('productName', 50); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                申請No
            <td class="cell-criteria-field" colspan="3">
                <?= $this->AspitFood->text('applicationNo', 8, ['class' => 'alphabet numeric-8']); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                継続区分
            </td>
            <td id="categoryArea" class="cell-criteria-field" colspan="3">
                <label>
                    <?= $this->AspitFood->checkbox('continueCategory', ['class' => 'category-check', 'checked' => true]); ?>
                    自動継続
                </label>
                <label>
                    <?= $this->AspitFood->checkbox('spotCategory', ['class' => 'category-check', 'checked' => true]); ?>
                    スポット
                </label>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label" rowspan="2">
                状態
            </td>
            <td class="cell-criteria-field" colspan="3">
                <?= $this->AspitFood->radio('isCompletedMethod', [0 => '完了以外', 1 => '完了'], ['val' => 0]); ?>
            </td>
        </tr>
        <tr>
            <td id="statusArea" class="cell-criteria-field" colspan="3">
                <label>
                    <?= $this->AspitFood->checkbox('notChecked', ['class' => 'status-check', 'checked' => true]); ?>
                    未確認
                </label>
                <label>
                    <?= $this->AspitFood->checkbox('checking', ['class' => 'status-check', 'checked' => true]); ?>
                    確認中
                </label>
                <label>
                    <?= $this->AspitFood->checkbox('waitingApproval', ['class' => 'status-check']); ?>
                    承認待ち
                </label>
                <?php if (!$isShiiresaki): ?>
                    <label>
                        <?= $this->AspitFood->checkbox('noAssignee', ['class' => 'status-check']); ?>
                        担当者未設定
                    </label>
                <?php endif; ?>
            </td>
        </tr>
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
<?php /* ▼▼▼ TODO: 動作確認のためのダミーボタン用領域・後で消してください */ ?>
<div id="dummyButtonArea">
    アクションメソッド呼び出し用領域
    <input type="button" id="dummy_loadMeisai" value="loadMeisai">
    <input type="button" id="dummy_loadLayerDetails" value="loadLayerDetails">
    <input type="button" id="dummy_loadHistoryLayer" value="loadHistoryLayer">
    <input type="button" id="dummy_kickExePreview" value="kickExePreview">
    <input type="button" id="dummy_kickExeDownload" value="kickExeDownload">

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

<?php /* TODO: 画面遷移やファイルダウンロードのフォームはindex.ctpの最下部に記述してください */ ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'downloadFileForm', 'type' => 'post', 'url' => $this->Url->build(['action' => 'downloadFile', '_base' => false])]); ?>
<?= $this->AspitFood->hidden('sourceType', ['val' => '']); ?>
<?= $this->AspitFood->hidden('shoriId', ['val' => '']); ?>
<?= $this->AspitFood->formEnd(); ?>

