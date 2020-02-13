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
 * @var mixed[]       $searchFormData
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandPreview" class="text-button command-button">プレビュー</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<?php if ($searchFormData['backUrl']): ?>
    <li id="commandBack" class="text-button command-button">戻る</li>
<?php endif; ?>
<li id="commandDownload" class="text-button command-button">ダウン<br>ロード</li>
<li id="commandOutputLog" class="text-button command-button">出力履歴</li>
<div class="description cell-background-color">
    <div id="commandCellBackgroundColor" class="text-button command-button">背景色説明</div>
    <input type="hidden" class="id" value="description_cellBackgroundColor">
</div>
<li id="commandConfigurePdf" class="text-button command-button">帳票設定</li>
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
                <td class="criteria-cell-label" nowrap>
                    <label>検索条件</label>
                </td>
                <td class="cell-criteria-field" colspan="3">
                    <?= $this->AspitFood->radio('dateMethod', ['0' => '月度指定', '1' => '日付範囲指定'], ['val' => $searchFormData['dateMethod']]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>対象期間</label>
                </td>
                <td class="cell-criteria-field" colspan="3">
                    <div class="display-none" id="targetGetsudo">
                        <?= $this->AspitFood->nengetsu('targetGetsudo', $searchFormData['minYear'], $searchFormData['maxYear'], $searchFormData['targetGetsudo'], ['getsudo' => true] + $searchFormData['targetPeriodAttributes']); ?>
                        <?= $this->AspitFood->hidden('targetGetsudo_D', ['val' => '1']); ?>
                    </div>
                    <div class="display-none" id="targetDate">
                        <?= $this->AspitFood->nengappi('targetDateFrom', $searchFormData['minYear'], $searchFormData['maxYear'], $searchFormData['targetDateFrom'], $searchFormData['targetPeriodAttributes']); ?>
                        から
                        <?= $this->AspitFood->select('dayList', $searchFormData['dayListDefault'], ['class' => 'numeric-2', 'val' => $searchFormData['dayList']]); ?>
                        日間
                        [<span id="lblTargetDateTo"></span>]
                        <?= $this->AspitFood->hidden('targetDateTo', ['val' => '']); ?>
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
                    <td colspan="3">
                        <?= $this->AspitFood->select('kigyo', [], ['class' => 'width-full', 'multiple' => false]) ?>
                        <?= $this->AspitFood->hidden('hidKigyo', ['val' => h($searchFormData['kigyo'])]); ?>
                    </td>
                </tr>
            <?php endif; ?>
            <?php if (!$isTenpo): ?>
                <tr>
                    <td class="criteria-cell-label-search" id="idTenpoSearch">
                        店舗名<?= $this->AspitFood->loupeIcon(); ?>
                        <?php $this->addSearchLayerList('tenpo'); ?>
                    </td>
                    <td class="cell-criteria-field" colspan="3">
                        <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full', 'multiple' => true, 'size' => '5']) ?>
                        <?= $this->AspitFood->hidden('hidTenpo', ['val' => h($searchFormData['hidTenpo'])]); ?>
                    </td>
                </tr>
            <?php endif; ?>
            <tr>
                <td class="criteria-cell-label" rowspan="2">
                    <label>部署名</label>
                </td>
                <td rowspan="2">
                    <?= $this->AspitFood->select('busho', [], ['class' => 'width-full', 'multiple' => true, 'size' => '8']) ?>
                    <?= $this->AspitFood->hidden('hidBusho', ['val' => h($searchFormData['hidBusho'])]); ?>
                </td>
                <td class="criteria-cell-label" nowrap>
                    <label>管理区分条件</label>
                </td>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->radio('kanriKubunConditions', ['0' => 'OR', '1' => 'AND'], ['val' => $searchFormData['kanriKubunConditions']]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>管理区分</label>
                </td>
                <td>
                    <div id="kanriKubunConditionsOr" class="display-none kanri-kubun">
                        <?= $this->AspitFood->select('kanriKubun', [], ['class' => 'width-full', 'multiple' => true, 'size' => '6']) ?>
                        <?= $this->AspitFood->hidden('hidKanriKubun', ['val' => h($searchFormData['hidKanriKubun'])]); ?>
                    </div>
                    <div id="kanriKubunConditionsAnd" class="display-none kanri-kubun">
                        <?= $this->AspitFood->select('kanriKubun1', [], ['class' => 'width-full kanri-kubun-and']) ?>
                        <?= $this->AspitFood->select('kanriKubun2', [], ['class' => 'width-full kanri-kubun-and']) ?>
                        <?= $this->AspitFood->select('kanriKubun3', [], ['class' => 'width-full kanri-kubun-and']) ?>
                        <?= $this->AspitFood->hidden('hidKanriKubun1', ['val' => h($searchFormData['kanriKubun1'])]); ?>
                        <?= $this->AspitFood->hidden('hidKanriKubun2', ['val' => h($searchFormData['kanriKubun2'])]); ?>
                        <?= $this->AspitFood->hidden('hidKanriKubun3', ['val' => h($searchFormData['kanriKubun3'])]); ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label"><label>従業員区分</label></td>
                <td class="cell-criteria-field" colspan="3">
                    <?= $this->AspitFood->radio('shainKubun', ['0' => '社員', '1' => 'ＰＡ', '2' => '全員'], ['val' => $searchFormData['shainKubun']]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label" rowspan="2">
                    <label>人件費警告</label>
                </td>
                <td class="cell-criteria-field" colspan="3">
                    <?= $this->AspitFood->radio('personalCostWarning', ['0' => '警告設定がある従業員のみ表示', '1' => '全員'], ['val' => $searchFormData['personalCostWarning']]); ?>
                </td>
            </tr>
            <tr>
                <td class="cell-criteria-field" colspan="3">
                    人件費累計金額が
                    <?= $this->AspitFood->text('personalCostKingakuFrom', 4, ['class' => 'numeric-4', 'val' => $searchFormData['personalCostKingakuFrom']]) ?>
                    ～
                    <?= $this->AspitFood->text('personalCostKingakuTo', 4, ['class' => 'numeric-4', 'val' => $searchFormData['personalCostKingakuTo']]) ?>
                    万円の従業員を表示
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
                <td class="criteria-cell-label" nowrap><label>表示対象データ</label></td>
                <td class="cell-criteria-field" colspan="3">
                    <?= $this->AspitFood->radio('displayTargetData', ['0' => '現在の所属の店舗で集約して表示', '1' => '入力実績の店舗で表示'], ['val' => $searchFormData['displayTargetData']]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label class="description">
                        応援
                        <input type="hidden" class="id" value="description_ouen">
                    </label>
                </td>
                <td class="cell-criteria-field" colspan="3">
                    <?= $this->AspitFood->radio('ouen', ['0' => '応援表示無し', '1' => '応援表示有(所属店舗のみの勤務日数を表示)', '2' => '応援表示有(応援を含む勤務日数を表示)'], ['val' => $searchFormData['ouen']]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>交通費</label>
                </td>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->radio('trafficCost', ['0' => '人件費に含む', '1' => '人件費に含まない'], ['val' => $searchFormData['trafficCost']]); ?>
                </td>
                <td class="criteria-cell-label" nowrap>
                    <label>カウント金額</label>
                </td>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->radio('countKingaku', ['0' => '人件費に含む', '1' => '人件費に含まない'], ['val' => $searchFormData['countKingaku']]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label"><label>ソート(改頁)順</label></td>
                <td class="cell-criteria-field" colspan="3">
                    <?= $this->AspitFood->select('sortList', $searchFormData['sortListDefault'], ['class' => 'width-full', 'val' => $searchFormData['sortList']]); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label class="description">
                        帳票出力フォーマット
                        <input type="hidden" class="id" value="description_pdfFormat">
                    </label>
                </td>
                <td class="cell-criteria-field" colspan="3" nowrap>
                    <?= $this->AspitFood->select('pdfFormatList', $searchFormData['pdfFormatListDefault'], ['class' => 'pdf-format-list', 'val' => $searchFormData['pdfFormatList']]); ?>
                    <?php if (!$isTenpo && $fcmode !== FcMode::SVR): ?>
                        <span id="pdfFormatPattern" class="link-text">帳票出力パターン設定</span>
                    <?php endif; ?>
                    <div style="height: 30px;">
                        <div id="itemList" style="margin-top: 5px">
                            <?= $this->AspitFood->select('itemList1', $searchFormData['itemList'], ['class' => 'item-list', 'val' => $searchFormData['itemList1']]); ?>
                            <?= $this->AspitFood->select('itemList2', $searchFormData['itemList'], ['class' => 'item-list', 'val' => $searchFormData['itemList2']]); ?>
                            <?= $this->AspitFood->select('itemList3', $searchFormData['itemList'], ['class' => 'item-list', 'val' => $searchFormData['itemList3']]); ?>
                        </div>
                    </div>
                </td>
            </tr>
        </table>
    </div>
</div>
<?= $this->AspitFood->hidden('fcMode', ['val' => h($searchFormData['fcMode'])]); ?>
<?= $this->AspitFood->hidden('workUserType', ['val' => $this->getAspitSession()->workUserType()]); ?>
<?= $this->AspitFood->hidden('kigyoName', ['val' => '全ての企業']); ?>
<?= $this->AspitFood->hidden('hidSortList', ['val' => implode('_', $searchFormData['sortListDefault'])]); ?>
<?= $this->AspitFood->hidden('commandType', ['val' => '']); ?>
<?= $this->AspitFood->hidden('shoriId', ['val' => '']); ?>
<?= $this->AspitFood->hidden('batchId', ['val' => '']); ?>
<?= $this->AspitFood->hidden('outputLogClose', ['val' => '0']); ?>
<?= $this->AspitFood->hidden('outputLogFirst', ['val' => '1']); ?>
<?= $this->AspitFood->hidden('retryCount', ['val' => '0']); ?>
<?= $this->AspitFood->hidden('newPageKey', ['val' => '']); ?>
<?= $this->AspitFood->hidden('createDateTime', ['val' => h($searchFormData['createDateTime'])]); ?>
<?= $this->AspitFood->hidden('hidGetsudo', ['val' => h($searchFormData['targetGetsudo'])]); ?>
<?= $this->AspitFood->hidden('hidShoriId', ['val' => h($searchFormData['hidShoriId'])]); ?>
<?= $this->AspitFood->hidden('pageMoveToTBR020Url', ['val' => $searchFormData['pageMoveToTBR020Url']]); ?>
<?php foreach ($searchFormData['patternDetailList'] as $key => $value): ?>
    <?= $this->AspitFood->hidden('hidPatternForSearch_' . h($key), ['val' => h(implode(',', $value))]); ?>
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
<div id="cautionMessageText" class="font-bold base-color-text flexbox-center">
    週間などで労働時間を集計して出力する設定の場合は<br>出力タイミングによって人件費が変動することがあります。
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
                <div class="record-cell-kintai-time-odd color-box"></div>
                <div class="record-cell-kintai-time-even color-box"></div>
            </td>
            <td>勤怠の計算結果を表示します</td>
        </tr>
        <tr>
            <td>
                <div class="record-cell-dakoku-time color-box"></div>
            </td>
            <td>応援の計算結果を表示します</td>
        </tr>
        </tbody>
    </table>
</div>

<div class="layer-description" id="description_ouen">
    <div class="flexbox-space-between">
        <div class="title-main">「応援」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        ■応援表示無し
        <br>
        　 応援データは表示しません
        <div class="description-space"></div>
        ■応援表示有(所属店舗のみの勤務日数を表示)
        <br>
        　 応援データを表示します
        <br>
        　 該当従業員が所属する店舗での出勤日数を表示します
        <div class="description-space"></div>
        ■応援表示有(応援を含む勤務日数を表示)
        <br>
        　 応援データを表示します
        <br>
        　 応援を含む出勤日数を表示します
    </div>
</div>

<div class="layer-description" id="description_pdfFormat">
    <div class="flexbox-space-between">
        <div class="title-main">「帳票出力パターン」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        帳票に出力する項目の設定が可能です。
        <div class="description-space"></div>
        ■帳票出力パターンを設定する場合
        <br>
        ①[帳票出力パターン設定]を押します
        <br>
        ②[パターン名]で「新規作成」を選択します
        <br>
        ③[パターン名]を入力します
        <br>
        ④出力する項目を選択します
        <br>
        ⑤「更新」を押します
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

<?= $this->AspitFood->formCreate(NULL, ['id' => 'backToPrePageForm', 'type' => 'post', 'url' => $searchFormData['backUrl']]); ?>
<?= $this->AspitFood->hidden('isReturnToThis', ['val' => '1']); ?>
<?= $this->AspitFood->hidden('criteriaJson', ['val' => $searchFormData['criteriaJson']]); ?>
<?= $this->AspitFood->hidden('fcmode', ['val' => $fcmode]); ?>
<?= $this->AspitFood->hidden('popup', ['val' => $isPopup ? '1' : '0']); ?>
<?= $this->AspitFood->formEnd(); ?>