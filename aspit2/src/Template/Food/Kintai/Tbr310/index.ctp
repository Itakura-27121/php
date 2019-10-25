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
 *
 * @version Rev 18.8.22  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 *          Rev 18.11.1  No.17_088 勤怠大改修PJ_2次（s-682） by 川村
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
    <!--コマンドリスト（左側）-->
    <li id="commandPreview" class="text-button command-button">プレビュー</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
    <!--コマンドリスト（右側）-->
    <li id="commandConfirm" class="text-button command-button display-none">確認</li>
    <li id="commandBack" class="text-button command-button display-none">戻る</li>
    <li id="commandTrainingEnd" class="text-button command-button display-none">研修完了<br>処理実行</li>
    <li id="commandOutputLog" class="text-button command-button">出力履歴</li>
    <li class="description">
        <div id="commandCellBackgroundColor" class="text-button command-button">背景色説明</div>
        <input type="hidden" class="id" value="description_backgroundColor">
    </li>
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
        <table id="criteriaTable" class="criteria-table">
            <tr>
                <td class="criteria-cell-label">
                    <label>表示件数</label>
                </td>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->numberselect('pageLimit', PageLimit::getValueList(), ['val' => h($searchFormData['pageLimit'])]); ?>
                    件
                </td>
            </tr>
            <?php if ($searchFormData['fcmode'] === FcMode::FC_SEE): ?>
                <tr>
                    <td class="criteria-cell-label">
                        <label>企業名(R)</label>
                    </td>
                    <td>
                        <?= $this->AspitFood->select('kigyo', [], ['class' => 'width-full', 'multiple' => false]) ?>
                    </td>
                </tr>
            <?php endif; ?>
            <?php if (!$isTenpo): ?>
                <tr>
                    <td class="criteria-cell-label-search" id="idTenpoSearch">
                        <label>店舗名<?= $this->AspitFood->loupeIcon(); ?></label>
                        <?php $this->addSearchLayerList('tenpo'); ?>
                    </td>
                    <td class="cell-criteria-field">
                        <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full', 'multiple' => true, 'size' => '5']) ?>
                    </td>
                </tr>
            <?php endif; ?>
            <tr>
                <td class="criteria-cell-label-search" id="idShainSearch" style="width: 150px;">
                    <label>従業員<?= $this->AspitFood->loupeIcon(); ?></label>
                    <?php $this->addSearchLayerList('employee'); ?>
                </td>
                <td>
                    <?= $this->AspitFood->text('employeeCode', 8, ['class' => 'numeric-8']) ?>
                    <span id="employeeName"></span>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>研修完了日(満了日)</label>
                </td>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->nengappi('trainingEndDateFrom', $searchFormData['minYear'], $searchFormData['maxYear'], '', ['prependBlank' => true]); ?>
                    ～
                    <?= $this->AspitFood->nengappi('trainingEndDateTo', $searchFormData['minYear'], $searchFormData['maxYear'], '', ['prependBlank' => true]); ?>
                </td>
            </tr>
        </table>
    </div>
<?= $this->AspitFood->hidden('fcmode', ['val' => h($searchFormData['fcmode'])]); ?>
<?= $this->AspitFood->hidden('workUserType', ['val' => $this->getAspitSession()->workUserType()]); ?>
<?= $this->AspitFood->hidden('now', ['val' => h($searchFormData['now'])]); ?>
<?= $this->AspitFood->hidden('shoriMode', ['val' => '']); ?>
<?= $this->AspitFood->hidden('kigyoName', ['val' => h($searchFormData['kigyoName'])]); ?>
<?= $this->AspitFood->hidden('tenpoName', ['val' => h($searchFormData['tenpoName'])]); ?>
<?= $this->AspitFood->hidden('employeeName', ['val' => h($searchFormData['employeeName'])]); ?>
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
    <div class="layer-description" id="description_backgroundColor">
        <div class="flexbox-space-between">
            <div>
            </div>
            <div class="flexbox-flex-end">
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <table id="backgroundColorLayerTable">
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
                <td>勤怠エラー</td>
            </tr>
            <tr>
                <td>
                    <div class="record-cell-different-from-dakoku color-box"></div>
                </td>
                <td>研修満了</td>
            </tr>
            </tbody>
        </table>
    </div>
    <div class="layer-description" id="description_trainingEnd">
        <div class="flexbox-space-between">
            <div class="title-main">研修完了</div>
            <div>
                <div class="layer-closer-description layer-close-button text-button">
                    閉じる
                </div>
            </div>
        </div>
        <table id="trainingEndLayerTable" class="criteria-table">
            <thead>
            <tr>
                <td class="criteria-cell-label">
                    研修完了制御について
                </td>
            </tr>
            </thead>
            <tbody>
            <tr>
                <td class="cell-criteria-field">
                    以下の場合には研修完了のチェックボックスが表示されません。<br>
                    ・研修が完了(満了)していない場合<br>
                    ・研修期間内で勤怠のエラーが存在する場合
                </td>
            </tr>
            </tbody>
        </table>
    </div>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
    <table id="messageContainer" class="flexbox-center display-none">
        <tr>
            <td class="td-trainingEndListOutput flexbox-center">
                <span id="messageText" class="notice-message"></span>
            </td>
        </tr>
        <tr>
            <td class="td-trainingEndListOutput">
                <div id="trainingEndListOutput" class="reset-criteria-button text-button display-none">
                    研修完了処理対象者一覧を出力する
                </div>
            </td>
        </tr>
    </table>
    <div id="resultContainer">
    </div>
<?= $this->AspitFood->hidden('isEdge', ['val' => h($this->isEdge())]); ?>
<?= $this->AspitFood->hidden('shoriId', ['val' => '']); ?>
<?= $this->AspitFood->hidden('retryCount', ['val' => '0']); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'downloadForm', 'type' => 'post', 'url' => $this->Url->build(['action' => 'download', '_base' => false])]); ?>
<?= $this->AspitFood->hidden('fileName', ['val' => '']); ?>
<?= $this->AspitFood->hidden('isFileServer', ['val' => '']); ?>
<?= $this->AspitFood->formEnd(); ?>