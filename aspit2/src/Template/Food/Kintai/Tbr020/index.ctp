<?php
//インポート
use App\Common\Enum\Food\FcMode;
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
 * @var string        $minYear
 * @var string        $maxYear
 * @var mixed[]       $searchFormData
 * @var string        $tenpoPkey
 * @var string        $bushoPkey
 * @var string        $kanriKubun
 * @version  18.5.9   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 * @version  19.1.8   No.17_089 勤怠大改修PJ_3次 打刻差異(抽出条件)追加 by 岩武
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandPreview" class="text-button command-button">プレビュー</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<?php if ($searchFormData['returnToTbr040']): //TODO:条件を変える ?>
    <li id="commandBack" class="text-button command-button">戻る</li>
<?php endif; ?>
<li id="commandOutputLog" class="text-button command-button">出力履歴</li>
<div class="description cell-background-color">
    <div id="commandCellBackgroundColor" class="text-button command-button">背景色説明</div>
    <input type="hidden" class="id" value="description_cellBackgroundColor">
</div>
<li id="commandPdfConfig" class="text-button command-button">帳票設定</li>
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
    <input type="hidden" name="isTenpo" id="isTenpo" value="<?= h($isTenpo) ?>"/>
    <input type="hidden" name="fcmode" id="fcmode" value="<?= h($fcmode) ?>"/>
    <input type="hidden" name="isPopup" id="isPopup" value="<?= h($isPopup) ?>"/>
    <input type="hidden" name="hidDefaultTargetDate" id="hidDefaultTargetDate"
           value="<?= h($searchFormData['targetDate']) ?>"/>
    <input type="hidden" name="hidDefaultTargetYm" id="hidDefaultTargetYm"
           value="<?= h($searchFormData['targetYm']) ?>"/>
    <input type="hidden" name="hidDefaultGetsudoFrom" id="hidDefaultGetsudoFrom"
           value="<?= h($searchFormData['getsudoFrom']) ?>"/>
    <?php if (!is_array($searchFormData['tenpoPkey'])): ?>
        <input type="hidden" name="hidTenpoPkey" id="hidTenpoPkey"
               value="<?= h($searchFormData['tenpoPkey']) ?>"/>
    <?php endif; ?>
    <input type="hidden" name="hidSelectedKigyoName" id="hidSelectedKigyoName" value=""/>
    <input type="hidden" name="hidSelectedTenpoName" id="hidSelectedTenpoName" value=""/>
    <input type="hidden" name="hidSelectedBushoName" id="hidSelectedBushoName" value=""/>
    <input type="hidden" name="hidSelectedKanriKubunName" id="hidSelectedKanriKubunName" value=""/>
    <input type="hidden" name="hidSelectedEmployeeName" id="hidSelectedEmployeeName" value=""/>
    <input type="hidden" name="shoriId" id="shoriId" value="">
    <input type="hidden" name="batchId" id="batchId" value="">
    <input type="hidden" name="view03Close" id="view03Close" value="0">
    <input type="hidden" name="view03First" id="view03First" value="1">
    <input type="hidden" name="retryCount" id="retryCount" value="0">
    <input type="hidden" name="hidCreateDateTime" id="hidCreateDateTime" value=""/>
    <input type="hidden" name="pageNumber" id="pageNumber" value="1"/>
    <input type="hidden" name="outputReport" id="outputReport" value="">
</div>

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
                <td colspan="3">
                    <?php if (array_key_exists('searchCondition', $searchFormData)): ?>
                        <?= $this->AspitFood->radio('searchCondition', ['0' => '日付指定', '1' => '従業員別(月度)', '2' => '従業員別(範囲指定)', '3' => '警告者'], ['val' => $searchFormData['searchCondition']]) ?>
                    <?php else: ?>
                        <?= $this->AspitFood->radio('searchCondition', ['0' => '日付指定', '1' => '従業員別(月度)', '2' => '従業員別(範囲指定)', '3' => '警告者'], ['val' => '0']) ?>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>対象期間</label>
                </td>
                <td colspan="3">
                <span id="targetDateFromArea">
                    <?= $this->AspitFood->nengappi('targetDateFrom', $minYear, $maxYear, h($searchFormData['targetDate']), ['prependBlank' => false, 'unlimitedYear' => false, 'withoutWeek' => false, 'disabled' => false]); ?>
                </span>
                    <span id="targetDateMiddleArea">
                    ～
                </span>
                    <span id="targetDateToArea">
                    <?= $this->AspitFood->nengappi('targetDateTo', $minYear, $maxYear, h($searchFormData['targetDate']), ['prependBlank' => false, 'unlimitedYear' => false, 'withoutWeek' => false, 'disabled' => false]); ?>
                </span>
                    <span id="targetYmArea">
                    <?= $this->AspitFood->nengetsu('targetYm', $minYear, $maxYear, h($searchFormData['targetYm']), ['getsudo' => true]); ?>
                </span>
                </td>
            </tr>
            <?php if ($fcmode === FcMode::FC_SEE || $fcmode === FcMode::FC_SER): ?>
                <tr>
                    <td class="criteria-cell-label">
                        <?php if ($fcmode === FcMode::FC_SEE): ?>
                            <label for="kigyoCode">企業名(R)</label>
                        <?php else: ?>
                            <label for="kigyoCode">企業名(E)</label>
                        <?php endif; ?>
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->select('kigyoCode', [], ['class' => 'width-full', 'val' => '0']); ?>
                    </td>
                </tr>
            <?php endif; ?>
            <?php if (!$isTenpo): ?>
                <tr>
                    <td class="criteria-cell-label-search" id="tenpoSearch">
                        <label>店舗名<?= $this->AspitFood->loupeIcon(); ?></label>
                        <?php $this->addSearchLayerList('tenpo'); ?>
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->select('tenpoPkey', [], ['class' => 'width-full', 'val' => '0', 'size' => '5', 'multiple' => 'true']); ?>
                    </td>
                </tr>
            <?php endif; ?>
            <tr>
                <td class="criteria-cell-label" rowspan="2">
                    <br><label for="bushoPkey">部署名</label>
                </td>
                <td rowspan="2">
                    <?= $this->AspitFood->select('bushoPkey', [], ['class' => 'width-full', 'val' => '0', 'size' => '8', 'multiple' => 'true']); ?>
                </td>
                <td class="criteria-cell-label">
                    <label>管理区分条件</label>
                </td>
                <td>
                    <?php if (array_key_exists('kanriKubunCondition', $searchFormData)): ?>
                        <?= $this->AspitFood->radio('kanriKubunCondition', ['0' => 'OR', '1' => 'AND'], ['val' => $searchFormData['kanriKubunCondition']]) ?>
                    <?php else: ?>
                        <?= $this->AspitFood->radio('kanriKubunCondition', ['0' => 'OR', '1' => 'AND'], ['val' => '0']) ?>
                    <?php endif; ?>
                </td>
            </tr>
            <tr class="kanriKubunArea">
                <td class="criteria-cell-label">
                    <label>管理区分</label>
                </td>
                <td>
                    <?= $this->AspitFood->select('kanriKubun', [], ['class' => 'width-full', 'val' => '0', 'size' => '6', 'multiple' => 'true']); ?>
                    <div id="individualKanriKubun">
                        <?= $this->AspitFood->select('kanriKubun1', [], ['class' => 'width-full', 'val' => '0']); ?>
                        <div class="kanriKubun-space"></div>
                        <?= $this->AspitFood->select('kanriKubun2', [], ['class' => 'width-full', 'val' => '0']); ?>
                        <div class="kanriKubun-space"></div>
                        <?= $this->AspitFood->select('kanriKubun3', [], ['class' => 'width-full', 'val' => '0']); ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>従業員区分</label>
                </td>
                <td>
                    <?php if (array_key_exists('employeeKubun', $searchFormData)): ?>
                        <?= $this->AspitFood->radio('employeeKubun', ['0' => '社員', '1' => 'PA', '2' => '全員'], ['val' => $searchFormData['employeeKubun']]) ?>
                    <?php else: ?>
                        <?= $this->AspitFood->radio('employeeKubun', ['0' => '社員', '1' => 'PA', '2' => '全員'], ['val' => '2']) ?>
                    <?php endif; ?>
                </td>
                <td class="criteria-cell-label">
                    <label id="outputUnitLabel">出力単位</label>
                    <label id="displayAffiliationLabel">表示所属</label>
                </td>
                <td>
                <span id="outputUnitArea">
                    <label for="bushoUnit">
                    <?php if (array_key_exists('bushoUnit', $searchFormData)): ?>
                        <?= $this->AspitFood->checkbox('bushoUnit', ['id' => 'bushoUnit', 'checked' => $searchFormData['bushoUnit']]) ?>
                    <?php else: ?>
                        <?= $this->AspitFood->checkbox('bushoUnit', ['id' => 'bushoUnit', 'checked' => '0']) ?>
                    <?php endif; ?>
                        部署
                    </label>
                    <label for="kanriKubunUnit">
                    <?php if (array_key_exists('kanriKubunUnit', $searchFormData)): ?>
                        <?= $this->AspitFood->checkbox('kanriKubunUnit', ['id' => 'kanriKubunUnit', 'checked' => $searchFormData['kanriKubunUnit']]) ?>
                    <?php else: ?>
                        <?= $this->AspitFood->checkbox('kanriKubunUnit', ['id' => 'kanriKubunUnit', 'checked' => '0']) ?>
                    <?php endif; ?>
                        管理区分
                    </label>
                </span>
                    <span id="displayAffiliationArea">
                    <?php if (array_key_exists('displayAffiliation', $searchFormData)): ?>
                        <?= $this->AspitFood->radio('displayAffiliation', ['0' => '現所属', '1' => '入力実績'], ['val' => $searchFormData['displayAffiliation']]) ?>
                    <?php else: ?>
                        <?= $this->AspitFood->radio('displayAffiliation', ['0' => '現所属', '1' => '入力実績'], ['val' => '1']) ?>
                    <?php endif; ?>
                </span>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label-search" id="employeeSearch">
                    <label>従業員<?= $this->AspitFood->loupeIcon(); ?></label>
                    <?php $this->addSearchLayerList('employee'); ?>
                </td>
                <td colspan="3">
                    <?php if (array_key_exists('employeeCode', $searchFormData)): ?>
                        <?= $this->AspitFood->text('employeeCode', 8, ['class' => 'numeric-8', 'val' => $searchFormData['employeeCode']]); ?>
                    <?php else: ?>
                        <?= $this->AspitFood->text('employeeCode', 8, ['class' => 'numeric-8']); ?>
                    <?php endif; ?>
                    <label id="employeeName"></label>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>絞込条件</label>
                </td>
                <td colspan="3">
                    <?php if (array_key_exists('dakokuDifference', $searchFormData)): ?>
                        <?= $this->AspitFood->radio('dakokuDifference', ['0' => '打刻差異/自動生成/打刻なしのみ', '1' => '全て'], ['val' => $searchFormData['dakokuDifference']]) ?>
                    <?php else: ?>
                        <?= $this->AspitFood->radio('dakokuDifference', ['0' => '打刻差異/自動生成/打刻なしのみ', '1' => '全て'], ['val' => '1']) ?>
                    <?php endif; ?>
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
                    <label class="description">
                        打刻差異表示
                        <input type="hidden" class="id" value="description_dakokuDifferenceDisplay">
                    </label>
                </td>
                <td colspan="3">
                    <?php if (array_key_exists('dakokuDifferenceDisplay', $searchFormData)): ?>
                        <?= $this->AspitFood->radio('dakokuDifferenceDisplay', ['0' => 'しない', '1' => 'する'], ['val' => $searchFormData['dakokuDifferenceDisplay']]) ?>
                    <?php else: ?>
                        <?= $this->AspitFood->radio('dakokuDifferenceDisplay', ['0' => 'しない', '1' => 'する'], ['val' => '0']) ?>
                    <?php endif; ?>
                    （
                    <label for="includeAutoCreation">
                        <?php if (array_key_exists('includeAutoCreation', $searchFormData)): ?>
                            <?= $this->AspitFood->checkbox('includeAutoCreation', ['id' => 'includeAutoCreation', 'checked' => $searchFormData['includeAutoCreation']]) ?>
                        <?php else: ?>
                            <?php if (array_key_exists('dakokuDifferenceDisplay', $searchFormData)): ?>
                                <?= $this->AspitFood->checkbox('includeAutoCreation', ['id' => 'includeAutoCreation', 'checked' => '0']) ?>
                            <?php else: ?>
                                <?= $this->AspitFood->checkbox('includeAutoCreation', ['id' => 'includeAutoCreation', 'checked' => '1']) ?>
                            <?php endif; ?>
                        <?php endif; ?>
                        自動生成データ/打刻なしデータを含む
                    </label>
                    ）
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label class="description">
                        打刻実績表示
                        <input type="hidden" class="id" value="description_meisaiDakokuDisplay">
                    </label>
                </td>
                <td>
                    <?php if (array_key_exists('meisaiDakokuDisplay', $searchFormData)): ?>
                        <?= $this->AspitFood->radio('meisaiDakokuDisplay', ['0' => 'しない', '1' => 'する'], ['val' => $searchFormData['meisaiDakokuDisplay']]) ?>
                    <?php else: ?>
                        <?= $this->AspitFood->radio('meisaiDakokuDisplay', ['0' => 'しない', '1' => 'する'], ['val' => '0']) ?>
                    <?php endif; ?>
                </td>
                <td class="criteria-cell-label">
                    <label class="description">
                        打刻時刻年月日表示
                        <input type="hidden" class="id" value="description_dakokuDateDisplay">
                    </label>
                </td>
                <td>
                    <?php if (array_key_exists('dakokuDateDisplay', $searchFormData)): ?>
                        <?= $this->AspitFood->radio('dakokuDateDisplay', ['0' => 'しない', '1' => 'する'], ['val' => $searchFormData['dakokuDateDisplay']]) ?>
                    <?php else: ?>
                        <?= $this->AspitFood->radio('dakokuDateDisplay', ['0' => 'しない', '1' => 'する'], ['val' => '0']) ?>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label class="description">
                        実績「0」表示
                        <input type="hidden" class="id" value="description_zeroDisplay">
                    </label>
                </td>
                <td colspan="3">
                    <?php if (array_key_exists('zeroDisplay', $searchFormData)): ?>
                        <?= $this->AspitFood->radio('zeroDisplay', ['0' => 'しない', '1' => 'する'], ['val' => $searchFormData['zeroDisplay']]) ?>
                    <?php else: ?>
                        <?= $this->AspitFood->radio('zeroDisplay', ['0' => 'しない', '1' => 'する'], ['val' => '1']) ?>
                    <?php endif; ?>
                </td>
            </tr>
        </table>
    </div>
</div>
<?php if ($fcmode === FcMode::SVR): ?>
    <?= $this->AspitFood->hidden('kigyoCode', ['val' => h($searchFormData['kigyoCodeForSvr'])]); ?>
<?php endif; ?>
<?= $this->AspitFood->hidden('device', ['val' => ($this->isTablet()) ? 'tablet' : '']); ?>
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
<div class="line-space"></div>
<div class="flexbox-space-between">
    <div class="flexbox-flex-start"></div>
    <div class="flexbox-center">
        <div class="base-color-text font-bold">
            週間などで労働時間を集計して出力する設定の場合は<br>出力タイミングによって人件費が変動することがあります。
        </div>
    </div>
    <div class="flexbox-flex-end"></div>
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
                <div class="record-cell-dakoku-time color-box"></div>
            </td>
            <td>検索条件で打刻実績表示「する」を選択した場合、<br>実打刻を表示します</td>
        </tr>
        </tbody>
    </table>
</div>

<div class="layer-description" id="description_dakokuDifferenceDisplay">
    <div class="flexbox-space-between">
        <div class="title-main">「打刻差異表示」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        「する」を選択した場合、
        <br>
        「プレビュー」で帳票を表示した際に
        <br>
        打刻差異データに黒い星印（★）が表示されます。
        <div class="description-space"></div>
        「自動生成データ/打刻なしデータ含む」にチェックを入れた場合、
        <br>
        「プレビュー」で帳票を表示した際に
        <br>
        自動生成データ／打刻なしデータに白い星印（☆）が表示されます。
        <div class="description-space"></div>
        ※打刻差異とは、タイムレコーダで打刻した実績と
        <br>
        　 勤怠データが異なる場合を指します。
    </div>
</div>

<div class="layer-description" id="description_meisaiDakokuDisplay">
    <div class="flexbox-space-between">
        <div class="title-main">「打刻実績表示」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        「する」を選択した場合、
        <br>
        勤怠データとあわせてタイムレコーダーで打刻した実打刻時間も表示されます。
    </div>
</div>

<div class="layer-description" id="description_dakokuDateDisplay">
    <div class="flexbox-space-between">
        <div class="title-main">「打刻時刻年月日表示」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        打刻実績表示をする場合、
        <br>
        「実打刻の日時」を表示するか、「実打刻の年月日日時」まで表示するかの選択です。
        <div class="description-space"></div>
        ■しない
        <br>
        　タイムレコーダーで打刻した日時を表示します
        <div class="description-space"></div>
        ■する
        <br>
        　タイムレコーダーで打刻した年月日日時を表示します
    </div>
</div>

<div class="layer-description" id="description_zeroDisplay">
    <div class="flexbox-space-between">
        <div class="title-main">「実績「0」表示」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        実績がない場合に空白を表示するか、「０」を表示するかの選択です。
        <div class="description-space"></div>
        ■しない
        <br>
        実績がない場合は空白で表示します
        <div class="description-space"></div>
        ■する
        <br>
        実績がない場合は「０」を表示します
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

<?php if ($searchFormData['returnToTbr040']): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'returnToTbr040Form', 'type' => 'post', 'url' => $searchFormData['returnToTbr040Url']]); ?>
    <?= $this->AspitFood->hidden('isReturnToThis', ['val' => '1']); ?>
    <?= $this->AspitFood->hidden('criteriaJson', ['val' => $searchFormData['criteriaJson']]); ?>
    <?= $this->AspitFood->formEnd(); ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'returnToTbr041Form', 'type' => 'post', 'url' => $searchFormData['returnToTbr040Url']]); ?>
    <?= $this->AspitFood->hidden('isReturnToThis', ['val' => '1']); ?>
    <?= $this->AspitFood->hidden('criteriaJson', ['val' => $searchFormData['criteriaJson']]); ?>
    <?= $this->AspitFood->hidden('fcmode', ['val' => '1']); ?>
    <?= $this->AspitFood->formEnd(); ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'returnToTbr042Form', 'type' => 'post', 'url' => $searchFormData['returnToTbr040Url']]); ?>
    <?= $this->AspitFood->hidden('isReturnToThis', ['val' => '1']); ?>
    <?= $this->AspitFood->hidden('criteriaJson', ['val' => $searchFormData['criteriaJson']]); ?>
    <?= $this->AspitFood->hidden('fcmode', ['val' => '2']); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
