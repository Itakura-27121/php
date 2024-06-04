<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Item\Food\Kintai\KintaiMaster;
use App\View\AspitFoodView;

/**
 * Viewクラス
 * @var AspitFoodView $this
 * BaseAspitFoodControllerで設定したView変数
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
 * コントローラーで設定したView変数
 * @var string        $minYear
 * @var string        $maxYear
 * @var mixed[]       $searchFormData
 * @var string        $defaultDate
 * @var string        $defaultGetsudo
 * @var string        $defaultDatePrev
 * @var string        $isTenpoCheck
 * @var string        $bushoKanriUnit
 * @var string        $KintaiShinseiAndKintaiAppUseFlag
 * @version  Rev 18.2.15  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 * @version  Rev 18.11.16 No.17_088 勤怠大改修PJ_2次 ページ機能追加 by 岩武
 * @version  Rev 19.1.11  No.17_089 勤怠大改修PJ_3次 明細背景色変更 by 岩武
 * @version  Rev 21.9.29  No.243 勤怠シフトアプリ by 川上
 * @version  Rev 24.5.15  V2A9-1023 有休管理新機能の追加（2次）（s-1106） by 松本
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandCheckTenpo" class="text-button command-button display-none">店舗確認</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<?php if (($KintaiShinseiAndKintaiAppUseFlag['勤怠申請使用フラグ'] === '1') && ($KintaiShinseiAndKintaiAppUseFlag['勤怠シフトアプリ使用フラグ'] === '1')): ?>
    <li id="commandGotoTbf370" class="text-button command-button">勤怠承認<br>一覧</li>
<?php endif; ?>
<?php if ($searchFormData['returnToTbr020'] || $searchFormData['returnToTbf080']): ?>
    <li id="commandBack" class="text-button command-button">戻る</li>
<?php endif; ?>
<li id="commandUpdate" class="text-button command-button display-none">更新</li>
<li id="commandForceUpdate" class="text-button command-button command-important display-none">強制更新</li>
<div class="description cell-background-color">
    <div id="commandCellBackgroundColor" class="text-button command-button">背景色説明</div>
    <input type="hidden" class="id" value="description_cellBackgroundColor">
</div>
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
<div>
    <input type="hidden" name="defaultDate" id="defaultDate" value="<?= h($defaultDate) ?>"/>
    <input type="hidden" name="defaultGetsudo" id="defaultGetsudo" value="<?= h($defaultGetsudo) ?>"/>
    <input type="hidden" name="defaultDatePrev" id="defaultDatePrev" value="<?= h($defaultDatePrev) ?>"/>
    <input type="hidden" name="isTenpo" id="isTenpo" value="<?= h($isTenpo) ?>"/>
    <input type="hidden" name="fcmode" id="fcmode" value="<?= h($fcmode) ?>"/>
    <input type="hidden" name="isTenpoCheck" id="isTenpoCheck" value="<?= h($isTenpoCheck) ?>"/>
    <input type="hidden" name="hidSearchCondition" id="hidSearchCondition" value=""/>
    <input type="hidden" name="hidKintaiData" id="hidKintaiData" value=""/>
    <input type="hidden" name="hidOuenData" id="hidOuenData" value=""/>
    <input type="hidden" name="hidTargetDateFrom_Y" id="hidTargetDateFrom_Y" value=""/>
    <input type="hidden" name="hidTargetDateFrom_M" id="hidTargetDateFrom_M" value=""/>
    <input type="hidden" name="hidTargetDateFrom_D" id="hidTargetDateFrom_D" value=""/>
    <input type="hidden" name="hidTargetDateTo_Y" id="hidTargetDateTo_Y" value=""/>
    <input type="hidden" name="hidTargetDateTo_M" id="hidTargetDateTo_M" value=""/>
    <input type="hidden" name="hidTargetDateTo_D" id="hidTargetDateTo_D" value=""/>
    <input type="hidden" name="hidTargetYm_Y" id="hidTargetYm_Y" value=""/>
    <input type="hidden" name="hidTargetYm_M" id="hidTargetYm_M" value=""/>
    <input type="hidden" name="hidKigyoCode" id="hidKigyoCode" value=""/>
    <input type="hidden" name="hidTenpoPkey" id="hidTenpoPkey" value=""/>
    <input type="hidden" name="hidBushoPkey" id="hidBushoPkey" value=""/>
    <input type="hidden" name="hidEmployeeCode" id="hidEmployeeCode" value=""/>
    <input type="hidden" name="pageNumber" id="pageNumber" value="1"/>
    <input type="hidden" name="hidHeaderTenpoCode" id="hidHeaderTenpoCode" value="0"/>
    <input type="hidden" name="hidHeaderBushoCode" id="hidHeaderBushoCode" value="0"/>
    <input type="hidden" name="hidHeaderEmployeeCode" id="hidHeaderEmployeeCode" value="0"/>
</div>
<div class="action-reset-criteria-area">
    <div id="actionResetCriteria" class="reset-criteria-button text-button">
        <?= $this->AspitFood->resetIcon(); ?>入力リセット
    </div>
</div>
<table id="criteriaTable" class="criteria-table">
    <tr>
        <td class="criteria-cell-label">
            <label for="searchCondition" class="description">
                検索条件
                <input type="hidden" class="id" value="description_searchCondition">
            </label>
        </td>
        <td>
            <?= $this->AspitFood->radio('searchCondition', ['1' => '日付指定', '2' => '従業員指定', '3' => '期間指定'], ['val' => '1']) ?>
            （
            <label for="overNight">
                <?= $this->AspitFood->checkbox('overNight', ['id' => 'overNight', 'checked' => '1']) ?>
                日付跨ぎ
            </label>
            <label for="errorData">
                <?= $this->AspitFood->checkbox('errorData', ['id' => 'errorData', 'checked' => '1']) ?>
                エラーデータ
            </label>
            <label for="updateData">
                <?= $this->AspitFood->checkbox('updateData', ['id' => 'updateData', 'checked' => '1']) ?>
                修正データ
            </label>
            （
            <label for="dakokuDifference">
                <?= $this->AspitFood->checkbox('dakokuDifference', ['id' => 'dakokuDifference', 'checked' => '1']) ?>
                打刻差異
            </label>
            <label for="dakokuNothing">
                <?= $this->AspitFood->checkbox('dakokuNothing', ['id' => 'dakokuNothing', 'checked' => '1']) ?>
                打刻無
            </label>
            ）
            <?php if ($bushoKanriUnit === KintaiMaster::BUSHO_KANRI_UNIT_TENPO): ?>
                <label for="unknownErrorData">
                    <?= $this->AspitFood->checkbox('unknownErrorData', ['id' => 'unknownErrorData', 'checked' => '1']) ?>
                    応援先部署不明エラーデータ
                </label>
            <?php endif; ?>
            ）
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            <label for="kintaiData">勤怠データ</label>
        </td>
        <td>
                <span id="kintaiDataArea">
                    <?= $this->AspitFood->radio('kintaiData', ['1' => '有', '2' => '無', '3' => '全て'], ['val' => '1']) ?>
                </span>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            <label for="ouenData">応援データ</label>
        </td>
        <td>
                <span id="ouenDataArea">
                    <?= $this->AspitFood->radio('ouenData', ['1' => '有', '2' => '無', '3' => '全て'], ['val' => '3']) ?>
                </span>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            <span class="description">
                対象期間
                <input type="hidden" class="id" value="description_targetDate">
            </span>
        </td>
        <td class="cell-criteria-field">
                <span id="targetDateFromArea">
                    <?= $this->AspitFood->nengappi('targetDateFrom', $minYear, $maxYear, h($searchFormData['targetDateFrom']), ['prependBlank' => false, 'unlimitedYear' => false, 'withoutWeek' => false, 'disabled' => false]); ?>
                </span>
            <span id="targetDateMiddleArea">
                    ～
                </span>
            <span id="targetDateToArea">
                    <?= $this->AspitFood->nengappi('targetDateTo', $minYear, $maxYear, h($searchFormData['targetDateTo']), ['prependBlank' => false, 'unlimitedYear' => false, 'withoutWeek' => false, 'disabled' => false]); ?>
                </span>
            <span id="targetYmArea">
                    <?= $this->AspitFood->nengetsu('targetYm', $minYear, $maxYear, h($searchFormData['targetYm']), ['getsudo' => true]); ?>
                </span>
        </td>
    </tr>
    <?php if ($fcmode === FcMode::FC_SEE): ?>
        <tr>
            <td class="criteria-cell-label">
                <label for="kigyoCode">企業名（R）</label>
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
                <select name="tenpoPkey" id="tenpoPkey" class="width-full"></select>
            </td>
        </tr>
    <?php endif; ?>
    <tr>
        <td class="criteria-cell-label">
            <label for="bushoPkey">部署名</label>
        </td>
        <td>
            <select name="bushoPkey" id="bushoPkey" class="width-full">
                <option value="0">全ての部署</option>
            </select>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            <label>従業員区分</label>
        </td>
        <td>
            <?= $this->AspitFood->radio('employeeKubun', ['0' => '社員', '1' => 'PA', '2' => '全員'], ['val' => '2']) ?>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label-search">
            <div id="idEmployeeSearch">
                <label>従業員<?= $this->AspitFood->loupeIcon(); ?></label>
                <?php $this->addSearchLayerList('employee'); ?>
            </div>
            <div id="idEmployee" class="display-none">
                <label>従業員</label>
            </div>
        </td>
        <td class="cell-criteria-field">
                <span id="employeeInfoArea">
                    <?= $this->AspitFood->text('employeeCode', 8, ['class' => 'numeric-8', 'val' => h($searchFormData['employeeCode'])]); ?>
                    <label id="displayEmployeeName"><?= h($searchFormData['displayEmployeeName']); ?></label>
                </span>
        </td>
    </tr>
    <tr>
        <td class="criteria-cell-label">
            <label>打刻実績表示</label>
        </td>
        <td>
            <?= $this->AspitFood->radio('meisaiDakokuDisplay', ['0' => 'しない', '1' => 'する'], ['val' => '0']) ?>
        </td>
    </tr>
</table>
<?= $this->AspitFood->hidden('device', ['val' => ($this->isTablet()) ? 'tablet' : '']); ?>
<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了  ▲▲▲*/ ?>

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
<div class="layer-description" id="description_cellBackgroundColor">
    <div class="flexbox-space-between">
        <div>
        </div>
        <div class="flexbox-flex-end">
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <table id="descriptionLayer">
        <thead>
        <tr>
            <td class="criteria-cell-label">背景色</td>
            <td class="criteria-cell-label">説明</td>
        </tr>
        </thead>
        <tbody>
        <tr>
            <td>
                <div class="record-cell-error-data color-box"></div>
            </td>
            <td>エラー（出勤、退勤の時刻がないなど）のデータ</td>
        </tr>
        <tr>
            <td>
                <div class="record-cell-different-from-dakoku color-box"></div>
            </td>
            <td>打刻差異（打刻時刻と修正後時刻が異なる）のデータ</td>
        </tr>
        <tr>
            <td>
                <div class="record-cell-ouen-data color-box"></div>
            </td>
            <td>応援者のデータ</td>
        </tr>
        <tr>
            <td>
                <div class="record-cell-error-ouen color-box"></div>
            </td>
            <td>応援先部署不明エラーデータ<br>※部署管理単位が店舗単位の場合にのみ表示</td>
        </tr>
        <tr>
            <td>
                <div class="record-cell-dakoku-time color-box"></div>
            </td>
            <td>打刻表示</td>
        </tr>
        <tr>
            <td>
                <div class="record-cell-dakoku-nothing-input color-box"></div>
            </td>
            <td>打刻なし入力</td>
        </tr>
        </tbody>
    </table>
</div>

<div class="layer-description" id="description_searchCondition">
    <div class="flexbox-space-between">
        <div class="title-main">「検索条件」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        ■日付指定
        <br>
        　指定した日付の勤怠データを検索します
        <div class="description-space"></div>
        ■従業員指定
        <br>
        　指定した従業員の勤怠データを検索します
        <div class="description-space"></div>
        ■期間指定
        <br>
        　期間を指定して、チェックを入れたデータを検索します
        <br>
        　・日付跨ぎ…日付を跨いだ勤怠データ
        <br>
        　・エラーデータ…修正が必要な勤怠データ
        <br>
        　・修正データ
        <br>
        　　打刻差異…タイムレコーダーの打刻実績があり、修正された勤怠データ
        <br>
        　　打刻なし…タイムレコーダーの打刻実績がなく、入力された勤怠データ
    </div>
</div>
<div class="layer-description" id="description_targetDate">
    <div class="flexbox-space-between">
        <div class="title-main">「対象期間」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        休暇情報は３か月先まで入力が可能です。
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

<?php if ($isPopup): ?>
    <?php if ($fcmode === FcMode::FC_SEE): ?>
        <?php $urlAdd = '&popup=1'; ?>
    <?php else: ?>
        <?php $urlAdd = '?popup=1'; ?>
    <?php endif; ?>
<?php else: ?>
    <?php $urlAdd = ''; ?>
<?php endif; ?>

<?php if ($searchFormData['returnToTbr020']): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'returnToTbr020Form', 'type' => 'post', 'url' => '/food/kintai/tbr020' . $urlAdd]); ?>
    <?= $this->AspitFood->hidden('isReturnToThis', ['val' => '1']); ?>
    <?= $this->AspitFood->hidden('criteriaJson', ['val' => $searchFormData['criteriaJson']]); ?>
    <?= $this->AspitFood->formEnd(); ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'returnToTbr021Form', 'type' => 'post', 'url' => '/food/kintai/tbr020?fcmode=1' . $urlAdd]); ?>
    <?= $this->AspitFood->hidden('isReturnToThis', ['val' => '1']); ?>
    <?= $this->AspitFood->hidden('criteriaJson', ['val' => $searchFormData['criteriaJson']]); ?>
    <?= $this->AspitFood->hidden('fcmode', ['val' => '1']); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>

<?php if ($searchFormData['returnToTbf080']): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'returnToTbf080Form', 'type' => 'post', 'url' => '/food/kintai/tbf080' . $urlAdd]); ?>
    <?= $this->AspitFood->hidden('isReturnToThis', ['val' => '1']); ?>
    <?= $this->AspitFood->hidden('criteriaJson', ['val' => $searchFormData['criteriaJson']]); ?>
    <?= $this->AspitFood->formEnd(); ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'returnToTbf081Form', 'type' => 'post', 'url' => '/food/kintai/tbf080?fcmode=1' . $urlAdd]); ?>
    <?= $this->AspitFood->hidden('isReturnToThis', ['val' => '1']); ?>
    <?= $this->AspitFood->hidden('criteriaJson', ['val' => $searchFormData['criteriaJson']]); ?>
    <?= $this->AspitFood->hidden('fcmode', ['val' => '1']); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'gotoTbf370Form', 'type' => 'post', 'url' => $this->Url->build(['controller' => 'Tbf370', '_base' => false])]); ?>
<?= $this->AspitFood->formEnd(); ?>
