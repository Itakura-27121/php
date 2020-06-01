<?php
//インポート
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var mixed[]       $meisaiFormData
 * @var mixed[]       $meisaiDataList
 *
 * @version Rev 18.8.22  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 *           Rev 18.11.1  No.17_088 勤怠大改修PJ_2次（s-682） by 川村
 *           Rev 20.5.27  No.112  テストデータ作成自動化 by 力久
 */
?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
<?php if ($meisaiDataList): ?>
    <div id="detailArea">
        <table id="detailTable_trainingEndCount">
            <tr>
                <td class="criteria-cell-label training-end-count-label">研修完了処理対象人数</td>
                <td class="criteria-cell-label training-end-count">
                    <span><?= count($meisaiDataList) ?>人</span>
                </td>
            </tr>
        </table>
        <table id="detailTable" class="detail-table detail-table-confirm">
            <thead>
            <tr>
                <td>従業員<br>コード</td>
                <td>氏名</td>
                <td>従<br>区</td>
                <td>研修期間設定</td>
                <td>実績値</td>
                <td>研修完了日設定</td>
                <td>研修完了日<br>(満了日)</td>
            </tr>
            </thead>
            <tbody>
            <?php $beforeTenpoCode = 'beforeTenpoCode'; ?>
            <?php foreach ($meisaiDataList as $key => $row): ?>
                <?php if ($beforeTenpoCode !== h($row['店舗CD'])): ?>
                    <?php $beforeTenpoCode = h($row['店舗CD']); ?>
                    <tr>
                        <td colspan="7" class="group-header-tenpo">
                            <span><?= '(' . h($row['店舗CD']) . ')    ' . h($row['店舗名称']) ?></span>
                        </td>
                    </tr>
                <?php endif; ?>
                <tr>
                    <td class="shain-code">
                        <span><?= h($row['表示用社員CD']) ?></span>
                    </td>
                    <td class="shain-name">
                        <span><?= h($row['氏名']) ?></span>
                    </td>
                    <td class="shain-kubun">
                        <span><?= h($row['社員区分']) ?></span>
                    </td>
                    <td class="training-period-setting">
                        <span><?= h($row['研修期間']) ?></span>
                    </td>
                    <td class="result">
                        <span><?= h($row['研修完了日実績値']) ?></span>
                    </td>
                    <td class="training-end-date-setting">
                        <span><?= h($row['選択研修完了日']) ?></span>
                    </td>
                    <td class="training-end-date-confirm">
                        <span><?= h($row['研修完了日']) ?></span>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
<?= $this->AspitFood->hidden('now', ['val' => h($meisaiFormData['now'])]); ?>
<?= $this->AspitFood->hidden('fcmode', ['val' => h($meisaiFormData['fcmode'])]); ?>
<?= $this->AspitFood->hidden('employeeCode', ['val' => h($meisaiFormData['employeeCode'])]); ?>
<?= $this->AspitFood->hidden('shoriMode', ['val' => h($meisaiFormData['shoriMode'])]); ?>
<?= $this->AspitFood->hidden('trainingEndDateFrom', ['val' => h($meisaiFormData['trainingEndDateFrom'])]); ?>
<?= $this->AspitFood->hidden('trainingEndDateFrom_Y', ['val' => h($meisaiFormData['trainingEndDateFrom_Y'])]); ?>
<?= $this->AspitFood->hidden('trainingEndDateFrom_M', ['val' => h($meisaiFormData['trainingEndDateFrom_M'])]); ?>
<?= $this->AspitFood->hidden('trainingEndDateFrom_D', ['val' => h($meisaiFormData['trainingEndDateFrom_D'])]); ?>
<?= $this->AspitFood->hidden('trainingEndDateTo', ['val' => h($meisaiFormData['trainingEndDateTo'])]); ?>
<?= $this->AspitFood->hidden('trainingEndDateTo_Y', ['val' => h($meisaiFormData['trainingEndDateTo_Y'])]); ?>
<?= $this->AspitFood->hidden('trainingEndDateTo_M', ['val' => h($meisaiFormData['trainingEndDateTo_M'])]); ?>
<?= $this->AspitFood->hidden('trainingEndDateTo_D', ['val' => h($meisaiFormData['trainingEndDateTo_D'])]); ?>
<?= $this->AspitFood->hidden('kigyo', ['val' => h($meisaiFormData['kigyo'])]); ?>
<?= $this->AspitFood->hidden('tenpo', ['val' => h($meisaiFormData['tenpo'])]); ?>
<?= $this->AspitFood->hidden('kigyoName', ['val' => h($meisaiFormData['kigyoName'])]); ?>
<?= $this->AspitFood->hidden('tenpoName', ['val' => h($meisaiFormData['tenpoName'])]); ?>
<?= $this->AspitFood->hidden('employeeName', ['val' => h($meisaiFormData['employeeName'])]); ?>
<?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>
<?= $this->AspitFood->hidden('createDateTime', ['val' => h($meisaiFormData['createDateTime'])]); ?>
<?= $this->AspitFood->hidden('limit', ['val' => h($meisaiFormData['limit'])]); ?>
<?= $this->AspitFood->hidden('page', ['val' => h($meisaiFormData['page'])]); ?>

<?= $this->AspitFood->formEnd(); ?>
<?= $this->AspitFood->hidden('resultCode', ['val' => h($resultCode)]); ?>
