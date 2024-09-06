<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\NameMethod;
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
 * @var array         $searchFormData
 * @var string        $minYear
 * @var string        $maxYear
 * @var array         $dlPatternEmp
 * @var array         $dlPatternKin
 * @var array         $dlPatternPaidHolidayMng
 * @var array         $dlPatternPaidHolidayHst
 * @var array         $dlPatternEmpKv
 * @var array         $dlPatternKinKv
 * @var array         $dlPatternPaidHolidayMngKv
 * @var array         $dlPatternPaidHolidayHstKv
 * @var array         $dlPatternEmpKvHid
 * @var array         $dlPatternKinKvHid
 * @var array         $dlPatternPaidHolidayMngKvHid
 * @var array         $dlPatternPaidHolidayHstKvHid
 * @var int           $sysNendo
 * @var int           $monthCount
 * @version  18.11.1  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 * @version  19.4.2   No.17_089 勤怠大改修PJ_3次（s-682） 適用区分設定(tbf203)追加 by 力久
 * @version  Rev 20.11.16 No.108 勤怠データダウンロードのパターン項目追加（s-1035） by 松尾
 * @version  Rev 24.4.24  V2A9-1023 有休管理新機能の追加（2次）（s-1106） by 鷺山
 * @version  Rev 24.4.24  V2A9-1023 有休管理新機能の追加（2次）（s-1106） by 吉村
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandSearchCondition" class="text-button command-button">条件設定</li>
<li id="commandPattern" class="text-button command-button">パターン<br>設定</li>
<li id="commandConvert" class="text-button command-button">変換表<br>設定</li>
<?php if ($fcmode !== FcMode::FC_SEE && $fcmode !== FcMode::FC_SER): ?>
    <li id="commandApplyKubun" class="text-button command-button">適用区分<br>設定</li>
<?php endif ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandDownload" class="text-button command-button">ダウン<br>ロード</li>
<li id="commandDownloadHistory" class="text-button command-button">ダウン<br>ロード<br>実行履歴</li>
<li id="commandFixedTermOutputHistory" class="text-button command-button">定期出力<br>実行履歴</li>
<li id="commandLayoutDocument" class="text-button command-button display-none">レイアウト<br>資料</li>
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
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ 抽出条件コンテンツの開始 ▼▼▼*/ ?>
<!--抽出条件コンテンツ-->
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'searchForm', 'type' => 'post']); ?>
<div class="criteria-none-tab-area">
    <div id="actionResetCriteria" class="reset-criteria-button text-button">
        <?= $this->AspitFood->resetIcon(); ?>入力リセット
    </div>
</div>
<div class="criteria-none-tab">
    <div class="criteria-group-content">
        <table id="criteriaTable" class="criteria-table">
            <tr>
                <td class="criteria-cell-label">
                    <label>対象データ</label>
                </td>
                <td colspan="3">
                    <?php
                    if ($fcmode === FcMode::FC_SER || $fcmode === FcMode::SVR) {
                        //FCザーまたはSVRの場合は有休関連を非表示
                        $dataKubunList = ['1' => '勤怠実績', '2' => '従業員情報', '3' => '従業員履歴'];
                    } else {
                        $dataKubunList = ['1' => '勤怠実績', '2' => '従業員情報', '3' => '従業員履歴', '4' => '有休管理表情報', '5' => '有休履歴一覧情報'];
                    }
                    ?>
                    <?= $this->AspitFood->radio('dataKubun', $dataKubunList, ['val' => '1']) ?>
                </td>
            </tr>
        </table>
    </div>
    <div class="criteria-group-header">
        ダウンロードファイル設定
    </div>
    <div class="criteria-group-content">
        <table id="criteriaTable" class="criteria-table">
            <tr>
                <td class="criteria-cell-label">
                    <label>ダウンロードパターン</label>
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->select('downloadPatternEmp', $dlPatternEmpKv, ['class' => 'width-full']); ?>
                    <?= $this->AspitFood->select('downloadPatternKin', $dlPatternKinKv, ['class' => 'width-full']); ?>
                    <?= $this->AspitFood->select('downloadPatternPaidHolidayMng', $dlPatternPaidHolidayMngKv, ['class' => 'width-full']); ?>
                    <?= $this->AspitFood->select('downloadPatternPaidHolidayHst', $dlPatternPaidHolidayHstKv, ['class' => 'width-full']); ?>
                    <?= $this->AspitFood->select('downloadPatternEmpHid', $dlPatternEmpKvHid, ['class' => 'width-full display-none']); ?>
                    <?= $this->AspitFood->select('downloadPatternKinHid', $dlPatternKinKvHid, ['class' => 'width-full display-none']); ?>
                    <?= $this->AspitFood->select('downloadPatternPaidHolidayMngHid', $dlPatternPaidHolidayMngKvHid, ['class' => 'width-full display-none']); ?>
                    <?= $this->AspitFood->select('downloadPatternPaidHolidayHstHid', $dlPatternPaidHolidayHstKvHid, ['class' => 'width-full display-none']); ?>
                    <?php foreach ($dlPatternKin as $key => $row): ?>
                        <?php $id = 'kintaiSummaryFlagKin_' . sprintf('%04d', $row['パターンCD']) . sprintf('%02d', $row['勤怠パターン']); ?>
                        <?= $this->AspitFood->hidden('kintaiSummaryFlagKin', ['id' => $id, 'value' => $row['勤怠集計フラグ']]); ?>
                    <?php endforeach; ?>
                    <?php foreach ($dlPatternEmp as $key => $row): ?>
                        <?php $id = 'kintaiSummaryFlagEmp_' . sprintf('%04d', $row['パターンCD']) . sprintf('%02d', $row['勤怠パターン']); ?>
                        <?= $this->AspitFood->hidden('kintaiSummaryFlagEmp', ['id' => $id, 'value' => $row['勤怠集計フラグ']]); ?>
                    <?php endforeach; ?>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>ダウンロードファイル名</label>
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->text('downloadFileName', 50); ?>
                    (<span id="downloadFileNameLabel"></span>)
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    <label>圧縮形式</label>
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->radio('archiveType', ['1' => 'CAB形式', '2' => 'ZIP形式', '3' => '非圧縮'], ['val' => '1']) ?>
                </td>
            </tr>
        </table>
    </div>
    <div class="criteria-group-header">
        ダウンロードデータ抽出条件
    </div>
    <div class="criteria-group-content">
        <table id="criteriaTable" class="criteria-table">
            <tr>
                <td class="criteria-cell-label">
                    <label>検索条件</label>
                </td>
                <td colspan="3">
                    <span id="targetRangeKubun_radioArea">
                        <?= $this->AspitFood->radio('targetRangeKubun', ['1' => '月度', '2' => '日付']) ?>
                    </span>
                    <span id="targetRangeKubun_labelDate">日付</span>
                    <span id="targetRangeKubun_labelNendo">年度</span>
                </td>
            </tr>
            <tr class="tr_notNendo">
                <td class="criteria-cell-label" rowspan="2">
                    <label>対象期間</label>
                </td>
                <td colspan="3">
                    <span id="targetDateRange_radioArea">
                        <?= $this->AspitFood->radio('targetDateRange', ['1' => '単日指定', '2' => '範囲指定'], ['val' => '2']) ?>
                    </span>
                    <span id="targetDateRange_labelRange">範囲指定</span>
                </td>
            </tr>
            <tr class="tr_notNendo">
                <td colspan="3">
                    <span id="targetDateFromArea">
                        <?= $this->AspitFood->nengappi('targetDateFrom', $minYear, $maxYear, h($searchFormData['targetDate']), ['unlimitedYear' => $isAspit]); ?>
                    </span>
                    <span id="targetYmFromArea">
                        <?= $this->AspitFood->nengetsu('targetYmFrom', $minYear, $maxYear, h($searchFormData['targetYm']), ['unlimitedYear' => $isAspit, 'getsudo' => false]); ?>
                    </span>
                    <span>～</span>
                    <span id="targetDateToArea">
                        <?= $this->AspitFood->nengappi('targetDateTo', $minYear, $maxYear, h($searchFormData['targetDate']), ['unlimitedYear' => $isAspit]); ?>
                    </span>
                    <span id="targetYmToArea">
                        <?= $this->AspitFood->nengetsu('targetYmTo', $minYear, $maxYear, h($searchFormData['targetYm']), ['unlimitedYear' => $isAspit, 'getsudo' => false]); ?>
                    </span>
                </td>
            </tr>

            <tr id="tr_Nendo">
                <td class="criteria-cell-label">
                    <label>対象期間</label>
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->numberselect('nendo', range($sysNendo - 2, $sysNendo + 1), ['val' => $sysNendo]); ?>
                    年度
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
                        <?= $this->AspitFood->select('kigyo', [], ['class' => 'width-full', 'val' => '0']); ?>
                    </td>
                </tr>
            <?php endif; ?>
            <?php if (!$isTenpo): ?>
                <tr class="hide-for-kubun-5">
                    <td class="criteria-cell-label-search" id="idTenpoSearch">
                        店舗名<?= $this->AspitFood->loupeIcon(); ?>
                        <?php $this->addSearchLayerList('tenpo'); ?>
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full', 'val' => '0', 'size' => '4', 'multiple' => 'true']); ?>
                    </td>
                </tr>
            <?php endif; ?>
            <tr class="hide-for-kubun-5">
                <td class="criteria-cell-label">
                    <label>表示対象データ</label>
                </td>
                <td colspan="3">
                    <span id="displayTenpoKubunArea">
                        <?= $this->AspitFood->radio('displayTenpoKubun', ['1' => '現在の所属店舗', '2' => '入力店舗'], ['val' => '2']) ?>
                    </span>
                    <span id="displayTenpoKubunText">現在の所属店舗</span>
                </td>
            </tr>
            <tr id="tr_busho">
                <td class="criteria-cell-label">
                    <br><label>部署名</label>
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->select('busho', [], ['class' => 'width-full', 'val' => '0', 'size' => '4', 'multiple' => 'true']); ?>
                </td>
            </tr>
            <tr class="hide-for-kubun-5">
                <td class="criteria-cell-label">
                    <label>従業員区分</label>
                </td>
                <td class="criteria-cell-item">
                    <label for="employeeKubun_Shain">
                        <?= $this->AspitFood->checkbox('employeeKubun_Shain', ['id' => 'employeeKubun_Shain', 'checked' => '1']) ?>
                        社員
                    </label>
                    <label for="employeeKubun_Part">
                        <?= $this->AspitFood->checkbox('employeeKubun_Part', ['id' => 'employeeKubun_Part', 'checked' => '1']) ?>
                        パート
                    </label>
                    <label for="employeeKubun_Arbeit">
                        <?= $this->AspitFood->checkbox('employeeKubun_Arbeit', ['id' => 'employeeKubun_Arbeit', 'checked' => '1']) ?>
                        アルバイト
                    </label>
                </td>
                <td class="criteria-cell-label">
                    <label>退職者</label>
                </td>
                <td class="criteria-cell-item">
                    <?= $this->AspitFood->radio('retireeDisplay', ['1' => '表示', '0' => '非表示'], ['val' => '1']) ?>
                </td>
            </tr>
            <tr class="hide-for-kubun-5">
                <td class="criteria-cell-label" rowspan="3">
                    <label>管理区分</label>
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->select('kanriKubun1', [], ['class' => 'width-full', 'val' => '0']); ?>
                </td>
            </tr>
            <tr class="hide-for-kubun-5">
                <td colspan="3">
                    <?= $this->AspitFood->select('kanriKubun2', [], ['class' => 'width-full', 'val' => '0']); ?>
                </td>
            </tr>
            <tr class="hide-for-kubun-5">
                <td colspan="3">
                    <?= $this->AspitFood->select('kanriKubun3', [], ['class' => 'width-full', 'val' => '0']); ?>
                </td>
            </tr>
            <tr class="hide-for-kubun-5">
                <td class="criteria-cell-label">
                    <label>従業員コード</label>
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->text('employeeCode_From', 8, ['class' => 'numeric-8']); ?>
                    <span>～</span>
                    <?= $this->AspitFood->text('employeeCode_To', 8, ['class' => 'numeric-8']); ?>
                    <span id="displayEmpCodeMethodArea">
                        <?= $this->AspitFood->radio('employeeCode_Method', CodeMethod::getLimitedList(), ['val' => '1']) ?>
                    </span>
                </td>
            </tr>
            <tr class="show-for-kubun-5">
                <td class="criteria-cell-label-search" id="employeeSearchContainer">
                    従業員<?= $this->AspitFood->loupeIcon(); ?>
                    <?php $this->addSearchLayerList('employee'); ?>
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->text('employeeCode', 8, ['class' => 'numeric-8']); ?>
                    <label id="displayEmployeeName"></label>
                </td>
            </tr>
            <tr class="hide-for-kubun-5">
                <td class="criteria-cell-label">
                    <label>氏名</label>
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->text('employeeName', 20); ?>
                    <?= $this->AspitFood->radio('employeeName_Method', NameMethod::getList(), ['val' => '1']) ?>
                </td>
            </tr>
            <tr id="tr_outputNoWork">
                <td class="criteria-cell-label">
                    <label>勤怠実績なし</label>
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->radio('outputNoWork', ['0' => '出力しない', '1' => '出力する'], ['val' => '0']) ?>
                </td>
            </tr>
            <tr class="tr_downloadTarget">
                <td class="criteria-cell-label">
                    <label>ダウンロード対象</label>
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->radio('dlTarget', ['0' => '全て', '1' => '絞り込む'], ['val' => '0']) ?>
                    (
                    <label for="dlTarget_Error">
                        <?= $this->AspitFood->checkbox('dlTarget_Error', ['id' => 'dlTarget_Error', 'checked' => '0']) ?>
                        エラー
                    </label>
                    <label for="dlTarget_Modify">
                        <?= $this->AspitFood->checkbox('dlTarget_Modify', ['id' => 'dlTarget_Modify', 'checked' => '0']) ?>
                        修正あり
                    </label>
                    <label for="dlTarget_NotExistDakoku">
                        <?= $this->AspitFood->checkbox('dlTarget_NotExistDakoku', ['id' => 'dlTarget_NotExistDakoku', 'checked' => '0']) ?>
                        打刻なし
                    </label>
                    )
                </td>
            </tr>
            <tr id="tr_filterUnused">
                <td class="criteria-cell-label">
                    有休取得状況
                </td>
                <td colspan="3" class="cell-criteria-field">
                    <label for="filterUnused">
                        <?= $this->AspitFood->checkbox('filterUnused', ['id' => 'filterUnused', 'checked' => false]); ?>
                        次回付与日まで残り<?= h(mb_convert_kana($monthCount, 'N')); ?>か月以内かつ有休取得日数が５日に満たない従業員のみを表示する
                    </label>
                </td>
            </tr>
        </table>
    </div>
</div>
<?= $this->AspitFood->hidden('fcmode', ['val' => h($fcmode)]); ?>
<?= $this->AspitFood->hidden('workUserType', ['val' => $this->getAspitSession()->workUserType()]); ?>
<?= $this->AspitFood->hidden('hidRequireKigyoFlg', ['val' => h($searchFormData['requireKigyoFlg'])]); ?>
<?= $this->AspitFood->hidden('hidDownloadTarget', ['val' => '']); ?>
<?= $this->AspitFood->hidden('shoriId', ['val' => '']); ?>
<?= $this->AspitFood->hidden('batchId', ['val' => '']); ?>
<?= $this->AspitFood->hidden('downloadLayerClose', ['val' => '0']); ?>
<?= $this->AspitFood->hidden('downloadLayerFirst', ['val' => '1']); ?>
<?= $this->AspitFood->hidden('retryCount', ['val' => '0']); ?>
<?= $this->AspitFood->hidden('monthCount', ['val' => $monthCount]); ?>
<?= $this->AspitFood->formEnd(); ?>
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'downloadFileForm_DownloadHistory', 'type' => 'post', 'url' => $this->Url->build(['action' => 'downloadFile', '_base' => false])]); ?>
<?= $this->AspitFood->hidden('shoriId', ['val' => '']); ?>
<?= $this->AspitFood->hidden('layerName', ['val' => 'DownloadHistory']); ?>
<?= $this->AspitFood->formEnd(); ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="resultContainer">
</div>
