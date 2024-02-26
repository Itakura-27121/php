<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\Controller\Food\Kintai\Tbr390Controller;
use App\View\AspitFoodView;

/**
 * 「有休管理表」の検索条件画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 *  ・コントローラーで設定したView変数
 * @var int           $monthCount
 *  ・BaseAspitFoodControllerで設定したView変数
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
 *
 * @version  Rev 23.8.18  V2A9-276 有休管理新機能の追加（s-1106） 新規作成 by 吉村
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandPreview" class="text-button command-button display-none">プレビュー</li>

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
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
    <div class="criteria-group-header">抽出条件</div>
    <div class="criteria-group-content">
        <table id="criteriaTable" class="criteria-table">
            <tr>
                <td class="criteria-cell-label">
                    <span class="description">
                        対象年度
                        <input type="hidden" class="id" value="description_nendo">
                    </span>
                </td>
                <td colspan="3" class="cell-criteria-field">
                    <?php
                    $sysYear = (int)date_create()->format('Y');
                    $minNendo = $sysYear - 2;
                    $maxNendo = $sysYear + 1;
                    ?>
                    <?= $this->AspitFood->numberselect('nendo', range($minNendo, $maxNendo), ['val' => $sysYear]); ?>
                    年度
                </td>
            </tr>
            <?php if ($fcmode === FcMode::FC_SEE): ?>
                <tr>
                    <td class="criteria-cell-label">
                        企業名(R)
                    <td>
                    <td colspan="3" class="cell-criteria-field">
                        <?= $this->AspitFood->select('kigyo', [], ['class' => 'width-full']); ?>
                        <input type="hidden" id="kigyoName" name="kigyoName" value=""/>
                    </td>
                </tr>
            <?php endif; ?>
            <?php if (!$isTenpo): ?>
                <tr>
                    <td class="criteria-cell-label-search" id="tenpoSearchContainer">
                        店舗名<?= $this->AspitFood->loupeIcon(); ?>
                        <?php $this->addSearchLayerList('tenpo'); ?>
                    </td>
                    <td colspan="3" class="cell-criteria-field">
                        <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full', 'multiple' => true, 'size' => 3]); ?>
                        <?= $this->AspitFood->hidden('tenpoFirstSelected', ['val' => '', 'id' => 'tenpoFirstSelected']); ?>
                    </td>
                </tr>
            <?php endif; ?>
            <tr>
                <td class="criteria-cell-label">
                    部署名
                </td>
                <td colspan="3" class="cell-criteria-field">
                    <?= $this->AspitFood->select('busho', [], ['class' => 'width-full', 'multiple' => true, 'size' => 3]); ?>
                    <?= $this->AspitFood->hidden('bushoFirstSelected', ['val' => '', 'id' => 'bushoFirstSelected']); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    従業員区分
                </td>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->radio('employeeKubun', ['0' => '社員', '1' => 'PA', '9' => '全員'], ['val' => '9']) ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label-search" id="employeeSearchContainer">
                    従業員<?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('employee'); ?>
                </td>
                <td colspan="3" class="cell-criteria-field">
                    <span id="employeeInfoArea">
                        <?= $this->AspitFood->text('employeeCode', 8, ['class' => 'numeric-8', 'val' => '']); ?>
                        <label id="displayEmployeeName"></label>
                    </span>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    有休取得状況
                </td>
                <td colspan="3" class="cell-criteria-field">
                    <label for="filterUnused">
                        <?= $this->AspitFood->checkbox('filterUnused', ['id' => 'filterUnused', 'value' => $monthCount]); ?>
                        次回付与日まで残り<?= h(mb_convert_kana($monthCount, 'N')); ?>か月以内かつ有休取得日数が５日に満たない従業員を表示する
                    </label>
                </td>
            </tr>
        </table>
    </div>
    <div class="criteria-group-header">表示条件</div>
    <div class="criteria-group-content">
        <table id="displayConditionTable" class="criteria-table">
            <tr>
                <td class="criteria-cell-label">
                    表示順
                </td>
                <td class="cell-criteria-field">
                    <?php
                    $sortOrderList = [
                        Tbr390Controller::SORT_ORDER_EMPLOYEE       => '従業員コード',
                        Tbr390Controller::SORT_ORDER_BUSHO_EMPLOYEE => '部署コード／従業員コード',
                    ];
                    ?>
                    <?= $this->AspitFood->select('sortOrder', $sortOrderList, ['class' => 'width-full']) ?>
                </td>
                <td class="criteria-cell-label">
                    出力単位
                </td>
                <td class="cell-criteria-field">
                    <label for="outputBusho"><?= $this->AspitFood->checkbox('outputBusho', ['id' => 'outputBusho']); ?>部署</label>
                </td>
            </tr>
        </table>
    </div>
</div>
<input type="hidden" name="fcmode" value="<?= h($fcmode) ?>"/>
<input type="hidden" name="baseDate" value="<?= h($baseDate) ?>"/>
<input type="hidden" name="tenpoKubun" value="<?= h($tenpoKubun) ?>"/>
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
<div class="layer-description" id="description_nendo">
    <div class="flexbox-space-between">
        <div class="title-main">「対象年度」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        対象年度内に付与される有休情報が今期として表示されます。
    </div>
</div>
<div class="layer-description" id="description_aggregation_period">
    <div class="flexbox-space-between">
        <div class="title-main">「集計期間」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        初回付与は入社日～入社日＋半年前日までの期間を集計します。<br>
        ２回目以降は前期有休付与日～今期有休付与日前日までの期間を集計します。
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


