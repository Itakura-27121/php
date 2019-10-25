<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\UserType;
use App\Common\Item\Food\Master\ShainMaster;
use App\Common\Item\PagingItem;
use App\Controller\Food\Kintai\Tbr310Controller;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var PagingItem    $pagingData
 * @var int           $resultCode
 * @var mixed[]       $meisaiFormData
 * @var string        $tenpoCode
 *
 * @version Rev 18.8.22  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 *          Rev 18.11.1  No.17_088 勤怠大改修PJ_2次（s-682） by 川村
 */
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="detailArea">
        <div class="flexbox-flex-start">
            <div id="searchInfo" class="base-color-border">
                <table>
                    <?php if ($meisaiFormData['fcmode'] === FcMode::FC_SEE): ?>
                        <tr class="search-info">
                            <td class="item-name">企業名(R)：</td>
                            <td class="item-kigyo" colspan="3"><?= h($meisaiFormData['kigyoName']) ?></td>
                        </tr>
                    <?php endif; ?>
                    <tr class="search-info">
                        <?php if ($this->getAspitSession()->workUserType() !== UserType::TENPO): ?>
                            <td class="item-name">店舗名：</td>
                            <td class="item-tenpo"><?= h($meisaiFormData['tenpoName']) ?></td>
                        <?php endif; ?>
                        <?php if ($meisaiFormData['employeeCode'] !== '0' && $this->getAspitSession()->workUserType() === UserType::TENPO): ?>
                            <td class="item-name">従業員：</td>
                            <td class="item"><?= '(' . h($meisaiFormData['employeeCode']) . ') ' . h($meisaiFormData['employeeName']) ?></td>
                            <td colspan="3"></td>
                        <?php elseif ($meisaiFormData['employeeCode'] !== '0'): ?>
                            <td class="item-name">従業員：</td>
                            <td class="item"><?= '(' . h($meisaiFormData['employeeCode']) . ') ' . h($meisaiFormData['employeeName']) ?></td>
                        <?php elseif ($this->getAspitSession()->workUserType() !== UserType::TENPO): ?>
                            <td colspan="2"></td>
                        <?php endif; ?>
                    </tr>
                    <?php if (!($meisaiFormData['trainingEndDateFrom'] === '' && $meisaiFormData['trainingEndDateTo'] === '')): ?>
                        <tr class="search-info">
                            <td class="item-name">研修完了日(満了日)：</td>
                            <?php if ($meisaiFormData['trainingEndDateFrom']): ?>
                                <?php $trainingEndDateRange = $meisaiFormData['trainingEndDateFrom_Y'] . '年' . $meisaiFormData['trainingEndDateFrom_M'] . '月' . $meisaiFormData['trainingEndDateFrom_D'] . '日 ～' ?>
                            <?php else : ?>
                                <?php $trainingEndDateRange = '～' ?>
                            <?php endif; ?>
                            <?php if ($meisaiFormData['trainingEndDateTo']): ?>
                                <?php $trainingEndDateRange .= ' ' . $meisaiFormData['trainingEndDateTo_Y'] . '年' . $meisaiFormData['trainingEndDateTo_M'] . '月' . $meisaiFormData['trainingEndDateTo_D'] . '日' ?>
                            <?php endif; ?>
                            <td class="item"><?= h($trainingEndDateRange) ?></td>
                            <td colspan="2"></td>
                        </tr>
                    <?php endif; ?>
                </table>
                <div class="search-info-kintai-list">
                    ※勤怠一覧表を表示する月度
                    <?= $this->AspitFood->nengetsu('targetGetsudo', $meisaiFormData['minYear'], $meisaiFormData['maxYear'], $meisaiFormData['targetGetsudo'], ['getsudo' => true]); ?>
                    (氏名のリンク押下で、勤怠一覧表が表示されます)
                </div>
            </div>
            <label id="attentionMassage">※研修期間内で勤怠のエラーデータが存在する場合、<br>対象研修者の研修完了処理は実行できません。</label>
        </div>
        <div id="existKintaiDataError" class="exist-kintai-data-error display-none">勤怠データは存在しません。</div>
        <div id="paginationArea_header" class="flexbox-space-between">
            <?= $this->AspitPaginator->create($pagingData, 'meisai_', 'ページ内'); ?>
        </div>
        <table id="detailTable" class="detail-table">
            <thead>
            <tr>
                <td class="td-column-name" rowspan="2">
                    <label id="id_description_trainingEnd" class="description">
                        研修<br>完了
                        <?= $this->AspitFood->hidden('', ['class' => 'id', 'val' => 'description_trainingEnd']); ?>
                        <?php /* ↑は押下時に表示する項目説明レイヤのIDを指定します */ ?>
                    </label>
                </td>
                <td class="td-column-name" rowspan="2">従業員<br>コード</td>
                <td class="td-column-name" rowspan="2">氏名</td>
                <td class="td-column-name" rowspan="2">従<br>区</td>
                <td class="td-column-name" rowspan="2">入社日</td>
                <td class="td-column-name" rowspan="2">研修完了日設定</td>
                <td class="td-column-name" rowspan="2">研修期間設定</td>
                <td class="td-column-name" colspan="2">研修完了満了日時点</td>
                <td class="td-column-name" colspan="2">研修完了満了日の<br>前回出勤日時点</td>
                <td class="td-column-name" rowspan="2">出力時点<br>実績値</td>
                <td class="td-column-name" rowspan="2">勤怠<br>ｴﾗｰ</td>
            </tr>
            <tr>
                <td class="td-column-name">研修完了日<br>(満了日)</td>
                <td class="td-column-name">実績値</td>
                <td class="td-column-name">前回出勤日</td>
                <td class="td-column-name">実績値</td>
            </tr>
            </thead>
            <tbody>
            <?php $beforeTenpoCode = 'beforeTenpoCode'; ?>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <?php if ($this->getAspitSession()->workUserType() !== UserType::TENPO): ?>
                    <?php if ($beforeTenpoCode !== h($row['店舗CD'])): ?>
                        <?php $beforeTenpoCode = h($row['店舗CD']); ?>
                        <tr>
                            <td colspan="13" class="group-header-tenpo">
                                <span><?= '(' . h($row['店舗CD']) . ')    ' . h($row['店舗名称']) ?></span>
                            </td>
                        </tr>
                    <?php endif; ?>
                <?php endif; ?>
                <tr>
                    <td class="training-end <?= h($row['表示用明細行クラス名']) ?>">
                        <?php if (h($row['研修完了ﾌﾗｸﾞ']) !== Tbr310Controller::TRAINING_END_FLAG_CHECK_IMPOSSIBLE): ?>
                            <?= $this->Form->checkbox('trainingEndFlag_' . $key, ['class' => 'trainingEndFlag', 'val' => h($row['研修完了ﾌﾗｸﾞ'])]); ?>
                        <?php else: ?>
                            <?= $this->AspitFood->hidden('trainingEndFlag_' . $key, ['val' => Tbr310Controller::TRAINING_END_FLAG_CHECK_IMPOSSIBLE]); ?>
                        <?php endif; ?>
                    </td>
                    <td class="shain-code <?= h($row['表示用明細行クラス名']) ?>">
                        <span><?= h($row['表示用社員CD']) ?></span>
                        <?= $this->AspitFood->hidden('shainCode_' . $key, ['val' => h($row['表示用社員CD'])]); ?>
                    </td>
                    <td class="shain-name <?= h($row['表示用明細行クラス名']) ?>">
                        <span class="link-text link-name"><?= h($row['氏名']) ?></span>
                        <input type="hidden" value="<?= h($row['企業CD']) ?>">
                        <input type="hidden" value="<?= h($row['店舗CD']) ?>">
                        <input type="hidden" value="<?= h($row['表示用社員CD']) ?>">
                    </td>
                    <td class="shain-kubun <?= h($row['表示用明細行クラス名']) ?>">
                        <span><?= h($row['社員区分']) ?></span>
                    </td>
                    <td class="enter-date <?= h($row['表示用明細行クラス名']) ?>">
                        <span><?= h($row['入社日']) ?></span>
                    </td>
                    <td class="training-end-date-setting <?= h($row['表示用明細行クラス名']) ?>">
                        <?php if (h($row['勤怠ｴﾗｰ']) === '有'): ?>
                            <?= $this->AspitFood->hidden('selectTrainingEndDate_' . $key, ['val' => h($row['選択研修完了日'])]); ?>
                        <?php elseif (h($row['研修期間区分']) === ShainMaster::TRAINING_TERM_KUBUN_ENTRY_TERM || h($row['研修期間区分']) === ShainMaster::TRAINING_TERM_KUBUN_WORK_DAY): ?>
                            <span><?= h($row['選択研修完了日']) ?></span>
                            <?= $this->AspitFood->hidden('selectTrainingEndDate_' . $key, ['val' => h($row['選択研修完了日'])]); ?>
                        <?php elseif (h($row['研修期間区分']) === ShainMaster::TRAINING_TERM_KUBUN_WORK_TIME && h($row['選択研修完了日']) !== ''): ?>
                            <?= $this->AspitFood->select('selectTrainingEndDate_' . $key, $row['研修完了日設定リスト'], ['class' => 'width-full', 'val' => h($row['選択研修完了日'])]); ?>
                        <?php else: ?>
                            <?= $this->AspitFood->hidden('selectTrainingEndDate_' . $key, ['val' => h($row['選択研修完了日'])]); ?>
                        <?php endif; ?>
                    </td>
                    <td class="training-period-setting <?= h($row['表示用明細行クラス名']) . ' ' . h($row['研修期間設定クラス名']) ?>">
                        <span><?= h($row['研修期間']) ?></span>
                    </td>
                    <td class="training-end-date <?= h($row['表示用明細行クラス名']) ?>">
                        <span><?= h($row['研修完了日']) ?></span>
                    </td>
                    <td class="result <?= h($row['表示用明細行クラス名']) ?>">
                        <span><?= h($row['研修完了日実績値']) ?></span>
                    </td>
                    <td class="prev-work-date <?= h($row['表示用明細行クラス名']) ?>">
                        <span><?= h($row['前回出勤日']) ?></span>
                    </td>
                    <td class="result <?= h($row['表示用明細行クラス名']) ?>">
                        <span><?= h($row['前回出勤日実績値']) ?></span>
                    </td>
                    <td class="output-result <?= h($row['表示用明細行クラス名']) ?>">
                        <span><?= h($row['出力時点実績値']) ?></span>
                    </td>
                    <td class="kintai-error <?= h($row['表示用明細行クラス名']) ?>">
                        <span><?= h($row['勤怠ｴﾗｰ']) ?></span>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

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
    <?= $this->AspitFood->hidden('tenpo', ['val' => h($tenpoCode)]); ?>
    <?= $this->AspitFood->hidden('kigyoName', ['val' => h($meisaiFormData['kigyoName'])]); ?>
    <?= $this->AspitFood->hidden('tenpoName', ['val' => h($meisaiFormData['tenpoName'])]); ?>
    <?= $this->AspitFood->hidden('employeeName', ['val' => h($meisaiFormData['employeeName'])]); ?>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>
    <?= $this->AspitFood->hidden('createDateTime', ['val' => h($meisaiFormData['createDateTime'])]); ?>
    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
    <div id="paginationArea_footer" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'meisaiUnder_', 'ページ内'); ?>
    </div>
<?php endif; ?>
<?= $this->AspitFood->hidden('resultCode', ['val' => h($resultCode)]); ?>
