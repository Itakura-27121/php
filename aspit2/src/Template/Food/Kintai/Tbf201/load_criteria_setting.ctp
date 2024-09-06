<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\NameMethod;
use App\Controller\Food\Kintai\Tbf200Controller as TBF200;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $searchFormData
 * @var array         $criteria
 * @var int           $monthCount
 * @version  18.11.1  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 * @version  19.10.17 No.19_030 勤怠データダウンロードレスポンス対応の件(s-1000) by 吉村み
 * @version  Rev 24.4.24  V2A9-1023 有休管理新機能の追加（2次）（s-1106） by 鷺山
 * @version  Rev 24.4.24  V2A9-1023 有休管理新機能の追加（2次）（s-1106） by 吉村
 */
?>
<div id="detailArea_loadCriteriaSetting">
    <div class="flexbox-space-between">
        <div>
            <div id="backToStep4" class="reset-criteria-button text-button action-text-button backToStep4">
                戻る
            </div>
        </div>
        <div>
        </div>
    </div>
    <div id="actionResetCriteria" class="reset-criteria-button text-button">
        <?= $this->AspitFood->resetIcon(); ?>入力リセット
    </div>
    <div class="criteria-group-header">
        ダウンロードデータ抽出条件
    </div>
    <div class="criteria-group-content">
        <table id="criteriaTable" class="criteria-table criteria-setting-table">
            <?php if ($criteria['fcmode'] === FcMode::FC_SEE || $criteria['fcmode'] === FcMode::FC_SER): ?>
                <tr>
                    <td class="criteria-cell-label">
                        <?php if ($criteria['fcmode'] === FcMode::FC_SEE): ?>
                            <label>企業名(R)</label>
                        <?php else: ?>
                            <label>企業名(E)</label>
                        <?php endif; ?>
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->select('kigyo', [], ['class' => 'width-full']); ?>
                        <?= $this->AspitFood->hidden('hidKigyo', ['val' => h($criteria['kigyo'])]); ?>

                    </td>
                </tr>
            <?php endif; ?>
            <?php if (!$criteria['isTenpo']): ?>
                <tr class="hide-for-kubun-4">
                    <td class="criteria-cell-label-search" id="idTenpoSearch">
                        店舗名<?= $this->AspitFood->loupeIcon(); ?>
                    </td>
                    <td colspan="3">
                        <?= $this->AspitFood->select('tenpo', [], ['class' => 'width-full', 'size' => '4', 'multiple' => 'true']); ?>
                        <?= $this->AspitFood->hidden('hidTenpo', ['val' => h($criteria['tenpo'])]); ?>
                    </td>
                </tr>
            <?php endif; ?>
            <tr class="hide-for-kubun-4">
                <td class="criteria-cell-label">
                    <label>表示対象データ</label>
                </td>
                <td colspan="3">
                    <?php if ($searchFormData['notSelectDisplayTenpoKubun']): ?>
                        現在の所属店舗
                        <?= $this->AspitFood->hidden('displayTenpoKubun', ['val' => '1']); ?>
                    <?php else: ?>
                        <?= $this->AspitFood->radio('displayTenpoKubun', ['1' => '現在の所属店舗', '2' => '入力店舗'], ['val' => h($criteria['displayTenpoKubun'])]) ?>
                    <?php endif; ?>
                </td>
            </tr>
            <tr class="hide-for-kubun-4">
                <td class="criteria-cell-label">
                    <br><label>部署名</label>
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->select('busho', [], ['class' => 'width-full', 'size' => '4', 'multiple' => 'true', 'disabled' => ($searchFormData['hidKintaiPattern'] === TBF200::KINTAI_PTN_KINTAI_OUEN_SUM)]); ?>
                    <?= $this->AspitFood->hidden('hidBusho', ['val' => h($criteria['busho'])]); ?>
                </td>
            </tr>
            <tr class="hide-for-kubun-4">
                <td class="criteria-cell-label">
                    <label>従業員区分</label>
                </td>
                <td>
                    <label for="employeeKubun_Shain">
                        <?= $this->AspitFood->checkbox('employeeKubun_Shain', ['id' => 'employeeKubun_Shain', 'checked' => h($criteria['employeeKubun_Shain'])]) ?>
                        社員
                    </label>
                    <label for="employeeKubun_Part">
                        <?= $this->AspitFood->checkbox('employeeKubun_Part', ['id' => 'employeeKubun_Part', 'checked' => h($criteria['employeeKubun_Part'])]) ?>
                        パート
                    </label>
                    <label for="employeeKubun_Arbeit">
                        <?= $this->AspitFood->checkbox('employeeKubun_Arbeit', ['id' => 'employeeKubun_Arbeit', 'checked' => h($criteria['employeeKubun_Arbeit'])]) ?>
                        アルバイト
                    </label>
                </td>
                <td class="criteria-cell-label">
                    <label>退職者</label>
                </td>
                <td>
                    <?= $this->AspitFood->radio('retireeDisplay', ['1' => '表示', '0' => '非表示'], ['val' => h($criteria['retireeDisplay'])]) ?>
                </td>
            </tr>
            <tr class="hide-for-kubun-4">
                <td class="criteria-cell-label" rowspan="3">
                    <label>管理区分</label>
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->select('kanriKubun1', [], ['class' => 'width-full']); ?>
                    <?= $this->AspitFood->hidden('hidKanriKubun1', ['val' => h($criteria['kanriKubun1'])]); ?>
                </td>
            </tr>
            <tr class="hide-for-kubun-4">
                <td colspan="3">
                    <?= $this->AspitFood->select('kanriKubun2', [], ['class' => 'width-full']); ?>
                    <?= $this->AspitFood->hidden('hidKanriKubun2', ['val' => h($criteria['kanriKubun2'])]); ?>
                </td>
            </tr>
            <tr class="hide-for-kubun-4">
                <td colspan="3">
                    <?= $this->AspitFood->select('kanriKubun3', [], ['class' => 'width-full']); ?>
                    <?= $this->AspitFood->hidden('hidKanriKubun3', ['val' => h($criteria['kanriKubun3'])]); ?>
                </td>
            </tr>
            <tr class="hide-for-kubun-4">
                <td class="criteria-cell-label">
                    <label>従業員コード</label>
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->text('employeeCode_From', 8, ['class' => 'numeric-8', 'val' => h($criteria['employeeCode_From'])]); ?>
                    <span>～</span>
                    <?= $this->AspitFood->text('employeeCode_To', 8, ['class' => 'numeric-8', 'val' => h($criteria['employeeCode_To'])]); ?>
                    <?= $this->AspitFood->radio('employeeCode_Method', CodeMethod::getLimitedList(), ['val' => h($criteria['employeeCode_Method'])]) ?>
                </td>
            </tr>
            <tr class="show-for-kubun-4">
                <td class="criteria-cell-label-search" id="employeeSearchContainer">
                    従業員<?= $this->AspitFood->loupeIcon(); ?>
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->text('employeeCode', 8, ['class' => 'numeric-8', 'val' => h($criteria['employeeCode_From'])]); ?>
                    <label id="displayEmployeeName"></label>
                </td>
            </tr>
            <tr class="hide-for-kubun-4">
                <td class="criteria-cell-label">
                    <label>氏名</label>
                </td>
                <td colspan="3">
                    <?= $this->AspitFood->text('employeeName', 20, ['val' => $criteria['employeeName']]); ?>
                    <?= $this->AspitFood->radio('employeeName_Method', NameMethod::getList(), ['val' => h($criteria['employeeName_Method'])]) ?>
                </td>
            </tr>
            <?php if ($searchFormData['hidKubun'] === TBF200::DL_PATTERN_KINTAI): ?>
                <?php
                switch ($searchFormData['hidKintaiPattern']) {
                    case TBF200::KINTAI_PTN_KINTAI:
                    case TBF200::KINTAI_PTN_KINTAI_GAP:
                    case TBF200::KINTAI_PTN_KINTAI_OUEN_SUM:
                        $showOutputNoWork = true;
                        break;
                    default:
                        //勤怠実績なしを非表示
                        $showOutputNoWork = false;
                        break;
                }
                ?>
                <?php if ($showOutputNoWork): ?>
                    <tr id="tr_outputNoWork">
                        <td class="criteria-cell-label">
                            <label>勤怠実績なし</label>
                        </td>
                        <td colspan="3">
                            <?= $this->AspitFood->radio('outputNoWork', ['0' => '出力しない', '1' => '出力する'], ['val' => h($criteria['outputNoWork'])]) ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php if ($searchFormData['hidKintaiPattern'] === TBF200::KINTAI_PTN_KINTAI || $searchFormData['hidKintaiPattern'] === TBF200::KINTAI_PTN_KINTAI_GAP): ?>
                    <tr class="tr_downloadTarget">
                        <td class="criteria-cell-label">
                            <label>ダウンロード対象</label>
                        </td>
                        <td colspan="3">
                            <?= $this->AspitFood->radio('dlTarget', ['0' => '全て', '1' => '絞り込む'], ['val' => h($criteria['dlTarget'])]) ?>
                            (
                            <label for="dlTarget_Error">
                                <?= $this->AspitFood->checkbox('dlTarget_Error', ['id' => 'dlTarget_Error', 'checked' => h($criteria['dlTarget_Error'])]) ?>
                                エラー
                            </label>
                            <label for="dlTarget_Modify">
                                <?= $this->AspitFood->checkbox('dlTarget_Modify', ['id' => 'dlTarget_Modify', 'checked' => h($criteria['dlTarget_Modify'])]) ?>
                                修正あり
                            </label>
                            <label for="dlTarget_NotExistDakoku">
                                <?= $this->AspitFood->checkbox('dlTarget_NotExistDakoku', ['id' => 'dlTarget_NotExistDakoku', 'checked' => h($criteria['dlTarget_NotExistDakoku'])]) ?>
                                打刻なし
                            </label>
                            )
                        </td>
                    </tr>
                <?php endif; ?>
            <?php endif; ?>
            <?php if ($searchFormData['hidKubun'] === TBF200::DL_PATTERN_PAID_HOLIDAY_MNG) : ?>
                <tr>
                    <td class="criteria-cell-label">
                        有休取得状況
                    </td>
                    <td colspan="3" class="cell-criteria-field">
                        <label for="filterUnused">
                            <?= $this->AspitFood->checkbox('filterUnused', ['id' => 'filterUnused', 'checked' => ($criteria['filterUnused'] === '1')]); ?>
                            次回付与日まで残り<?= h(mb_convert_kana($monthCount, 'N')); ?>か月以内かつ有休取得日数が５日に満たない従業員のみを表示する
                        </label>
                    </td>
                </tr>
            <?php endif; ?>
        </table>
    </div>
</div>
<?= $this->AspitFood->hidden('hidCreateDateTime', ['val' => h($searchFormData['hidCreateDateTime'])]); ?>
<?= $this->AspitFood->hidden('hidPatternCode', ['val' => h($searchFormData['hidPatternCode'])]); ?>
<?= $this->AspitFood->hidden('hidKubun', ['val' => h($searchFormData['hidKubun'])]); ?>
<?= $this->AspitFood->hidden('hidKintaiPattern', ['val' => h($searchFormData['hidKintaiPattern'])]); ?>
<?= $this->AspitFood->hidden('hidTargetViewName', ['val' => h($searchFormData['hidTargetViewName'])]); ?>
<?= $this->AspitFood->hidden('moveMotoStep', ['val' => '5']); ?>
<?= $this->AspitFood->hidden('fcmode', ['val' => h($searchFormData['fcmode'])]); ?>
<?= $this->AspitFood->hidden('resultCode_loadCriteriaSetting', ['val' => h($resultCode)]); ?>
<?= $this->AspitFood->hidden('hidAddCount', ['val' => '0']); ?>
<?= $this->AspitFood->hidden('hidRemoveCount', ['val' => '0']); ?>
