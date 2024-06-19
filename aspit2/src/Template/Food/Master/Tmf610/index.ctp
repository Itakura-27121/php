<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\NameMethod;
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
 * @var bool          $paidHolidayFlg
 * @version  Rev 18.4.9   No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 * @version  Rev 18.11.29 No.17_088 勤怠大改修PJ_2次 アップロード、ダウンロード機能追加 by 岩武
 * @version  Rev 21.9.29  No.243 勤怠シフトアプリ by 川上
 * @version  Rev 24.6.10  V2A9-955 人事労務管理システムとの従業員マスタ連携（s-1254） by 伊藤
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandInsert" class="text-button command-button display-none">新規登録</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<?php if (!$isTenpo): ?>
    <?php if ($paidHolidayFlg): ?>
        <li id="commandTemplateLoadHistoryLayer" class="text-button command-button">有休情報<br>アップロード<br>テンプレート</li>
        <li id="commandLoadHistoryLayer" class="text-button command-button">有休情報<br>アップロード<br>履歴</li>
    <?php endif; ?>

    <li id="commandUpload" class="text-button command-button">アップ<br>ロード</li>
    <li id="commandDownload" class="text-button command-button">ダウン<br>ロード</li>
    <li id="commandShowLayerDlUlHistory" class="text-button command-button">ダウンロード/<br>アップロード<br>履歴</li>
<?php endif; ?>
<li id="commandApprove" class="text-button command-button command-important display-none">承認</li>
<?php if (!$isTenpo): ?>
    <li id="commandDelete" class="text-button command-button command-important display-none">削除</li>
<?php endif; ?>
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
            <?php if ($fcmode === FcMode::FC_SEE): ?>
                <tr>
                    <td class="criteria-cell-label">
                        <label>企業名(R)</label>
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->select('kigyo', [], ['class' => 'width-full', 'multiple' => false]) ?>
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
                        <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full', 'multiple' => false, 'size' => '6']) ?>
                    </td>
                </tr>
            <?php endif; ?>
            <tr>
                <td class="criteria-cell-label" rowspan="2">
                    <label>部署名</label>
                </td>
                <td rowspan="2">
                    <?= $this->AspitFood->select('busho', [], ['class' => 'width-full', 'multiple' => true, 'size' => '8']) ?>
                </td>
                <td class="criteria-cell-label">
                    <label>管理区分条件</label>
                </td>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->radio('kanriKubunConditions', ['0' => 'OR', '1' => 'AND']); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>管理区分</label>
                </td>
                <td>
                    <div id="kanriKubunConditionsOr" class="display-none kanri-kubun">
                        <?= $this->AspitFood->select('kanriKubun', [], ['class' => 'width-full', 'multiple' => true, 'size' => '6']) ?>
                    </div>
                    <div id="kanriKubunConditionsAnd" class="display-none kanri-kubun">
                        <?= $this->AspitFood->select('kanriKubun1', [], ['class' => 'width-full kanri-kubun-and']) ?>
                        <?= $this->AspitFood->select('kanriKubun2', [], ['class' => 'width-full kanri-kubun-and']) ?>
                        <?= $this->AspitFood->select('kanriKubun3', [], ['class' => 'width-full kanri-kubun-and']) ?>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>従業員コード</label>
                </td>
                <td colspan="3">
                    <div class="flexbox-flex-start">
                        <div>
                            <?= $this->AspitFood->text('employeeCodeFrom', 8, ['class' => 'numeric-8']); ?>
                            ～
                            <?= $this->AspitFood->text('employeeCodeTo', 8, ['class' => 'numeric-8']); ?>
                        </div>
                        <div>
                            <?= $this->AspitFood->radio('employeeCodeMethod', CodeMethod::getLimitedList()); ?>
                        </div>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label class="description">
                        氏名
                        <input type="hidden" class="id" value="description_employeeName">
                        <?php /* ↑は押下時に表示する項目説明レイヤのIDを指定します */ ?>
                    </label>
                </td>
                <td class="cell-criteria-field" colspan="3">
                    <?= $this->AspitFood->text('employeeName', 20, ['class' => 'employee-name']) ?>
                    <?= $this->AspitFood->radio('employeeNameMethod', NameMethod::getList()); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label class="description">
                        年齢
                        <input type="hidden" class="id" value="description_age">
                        <?php /* ↑は押下時に表示する項目説明レイヤのIDを指定します */ ?>
                    </label>
                </td>
                <td class="cell-criteria-field" colspan="3">
                    <?= $this->AspitFood->nengappi('ageBaseDate', $searchFormData['minYear'], $searchFormData['maxYear'], '', ['prependBlank' => true, 'unlimitedYear' => true]); ?>
                    時点で
                    <?= $this->AspitFood->text('age', 3, ['class' => 'numeric-3']); ?>
                    歳
                    <?= $this->AspitFood->radio('ageConditions', ['1' => '未満', '2' => '以上', '3' => 'のみ']); ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>勤怠実績</label>
                </td>
                <td class="cell-criteria-field" colspan="3">
                    過去
                    <?= $this->AspitFood->text('kintaiDataMonth', 2, ['class' => 'numeric-2']); ?>
                    ヶ月で勤怠実績がない従業員
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>退職者</label>
                </td>
                <td class="cell-criteria-field" colspan=<?= h($searchFormData['colSpan']) ?>>
                    <?= $this->AspitFood->radio('retireeDisplay', ['0' => '含める', '1' => '含めない']); ?>
                </td>
                <?php if ($searchFormData['承認フラグ']): ?>
                    <td class="criteria-cell-label">
                        <label>承認結果</label>
                    </td>
                    <td class="cell-criteria-field">
                        <?= $this->AspitFood->radio('approvalResult', ['1' => '未承認のみ', '2' => '承認のみ', '3' => '全員']); ?>
                    </td>
                <?php endif; ?>
            </tr>
            <tr>
                <td class="criteria-cell-label" rowspan="2">
                    <label>外国人</label>
                </td>
                <td class="cell-criteria-field" colspan="3">
                    外国人の必要書類の有効期限設定による表示
                    <?= $this->AspitFood->radio('foreignerDisplay', ['1' => '登録ありのみ', '2' => '登録なしのみ', '3' => '全員']); ?>
                </td>
            </tr>
            <tr>
                <td class="cell-criteria-field" colspan="3">
                    就労における必要書類の有効期限が
                    <?= $this->AspitFood->nengappi('expirationDate', $searchFormData['minYear'], $searchFormData['maxYear'], '', ['prependBlank' => true, 'unlimitedYear' => true]); ?>
                    時点で切れている従業員を表示する
                </td>
            </tr>
            <?php if ((h($searchFormData['勤怠シフトアプリ使用フラグ']) === '1') and (h($searchFormData['fcMode']) <> FcMode::FC_SEE)): ?>
                <tr>
                    <td class="criteria-cell-label" nowrap>
                        <label>アプリパスワード</label>
                    </td>
                    <td class="cell-criteria-field" colspan="3">
                        <?= $this->AspitFood->radio('appPassword', ['0' => '未設定のみ', '1' => '設定済のみ', '2' => '全員']); ?>
                    </td>
                </tr>
            <?php endif; ?>
        </table>
    </div>
    <div class="criteria-group-header">
        表示条件
    </div>
    <div class="criteria-group-content">
        <table id="criteriaTable" class="criteria-table">
            <tr>
                <td class="criteria-cell-label">
                    <label>表示件数</label>
                </td>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->numberselect('pageLimit', PageLimit::getValueList(), ['val' => h($searchFormData['pageLimit'])]); ?>
                    件
                </td>
                <td class="criteria-cell-label">
                    <label>表示順</label>
                </td>
                <td class="cell-criteria-field">
                    <?= $this->AspitFood->radio('displayOrder', ['1' => '店舗コード', '2' => '従業員コード', '3' => '入社日（降順）']); ?>
                    <?= $this->AspitFood->hidden('hidDisplayOrder', ['val' => h($searchFormData['displayOrderDefault'])]); ?>
                </td>
            </tr>
        </table>
    </div>
</div>
<?= $this->AspitFood->hidden('fcmode', ['val' => h($searchFormData['fcMode'])]); ?>
<?= $this->AspitFood->hidden('workUserType', ['val' => $this->getAspitSession()->workUserType()]); ?>
<?= $this->AspitFood->hidden('retryCount', ['val' => '0']); ?>
<?= $this->AspitFood->hidden('isTenpo', ['val' => $isTenpo]); ?>
<?= $this->AspitFood->hidden('shoninFlg', ['val' => $searchFormData['承認フラグ']]); ?>
<?= $this->AspitFood->hidden('kintaiShiftFlg', ['val' => $searchFormData['勤怠シフトアプリ使用フラグ']]); ?>
<?= $this->AspitFood->formEnd(); ?>

<?= $this->AspitFood->formCreate(null, ['id' => 'tmf611Form', 'target' => 'TMF611', 'url' => '/food/master/tmf611']); ?>
<?= $this->AspitFood->hidden('kigyoCode', ['val' => '']); ?>
<?= $this->AspitFood->hidden('shainCode', ['val' => '']); ?>
<?= $this->AspitFood->hidden('fcmode', ['val' => h($searchFormData['fcMode'])]); ?>
<?= $this->AspitFood->formEnd(); ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'pageMoveToTmf670Form', 'type' => 'post', 'url' => '/food/master/tmf670' . ($isPopup ? '?popup=1' : '')]); ?>
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'pageMoveToTmf671Form', 'type' => 'post', 'url' => '/food/master/tmf670?fcmode=1' . ($isPopup ? '&popup=1' : '')]); ?>
<?= $this->AspitFood->hidden('fcmode', ['val' => '1']); ?>
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'downloadFileForm', 'type' => 'post', 'url' => $this->Url->build(['action' => 'downloadFileYukyu', '_base' => false])]); ?>
<?= $this->AspitFood->hidden('sourceType', ['val' => '']); ?>
<?= $this->AspitFood->hidden('shoriId', ['val' => '']); ?>
<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'downloadFileFormDlUlHistory', 'type' => 'post', 'url' => $this->Url->build(['action' => 'downloadFileFormDlUlHistory', '_base' => false])]); ?>
<?= $this->AspitFood->hidden('sourceType', ['val' => '']); ?>
<?= $this->AspitFood->hidden('shoriId', ['val' => '']); ?>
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
<div class="layer-description" id="description_employeeName">
    <div class="flexbox-space-between">
        <div class="title-main">「氏名」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        カナ氏名も検索対象とします
    </div>
</div>
<div class="layer-description" id="description_age">
    <div class="flexbox-space-between">
        <div class="title-main">「年齢」の説明</div>
        <div>
            <div class="layer-closer-description layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="description-text">
        生年月日の登録がない従業員は検索対象に含みません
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
