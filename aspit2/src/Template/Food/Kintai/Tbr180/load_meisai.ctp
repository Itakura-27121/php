<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\Controller\Food\Kintai\Dao\Tbr180Dao;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $meisaiFormData
 * @var array         $meisaiDataList
 * @var array         $meisaiTenpoList
 * @var array         $meisaiShainList
 * @var string        $pageNumber
 * @var string        $totalPageNumber
 * @var string        $selectedTenpoPkey
 * @var string        $selectedEmployeeCode
 * @version  18.8.16  No.17_088 勤怠大改修PJ_2次 新規作成 by 岩武
 */
?>

<?php if ($meisaiDataList): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="detailArea_loadMeisai">
        <div id="searchInfo"
             class="<?= ($meisaiFormData['isTenpo'] === '1') ? 'searchInfo-tenpo' : 'searchInfo-honbu'; ?> base-color-border">
            <table class="meisaiHeaderTable">
                <?php if ($meisaiFormData['isTenpo'] !== '1'): ?>
                    <tr>
                        <td>対象期間</td>
                        <td>：</td>
                        <td><?= h($meisaiFormData['headerTargetDate']) ?></td>
                    </tr>
                <?php endif; ?>
                <?php if ($meisaiFormData['fcMode'] === FcMode::FC_SEE || $meisaiFormData['fcMode'] === FcMode::FC_SER): ?>
                    <tr>
                        <?php if ($meisaiFormData['fcMode'] === FcMode::FC_SEE): ?>
                            <td>企業(R)</td>
                        <?php else: ?>
                            <td>企業(E)</td>
                        <?php endif; ?>
                        <td>：</td>
                        <td colspan="3"><?= h($meisaiFormData['selectedKigyoName']) ?></td>
                        <?= $this->AspitFood->hidden('hidHeaderKigyoName', ['val' => h($meisaiFormData['selectedKigyoName'])]); ?>
                    </tr>
                <?php endif; ?>
                <tr>
                    <?php if ($meisaiFormData['isTenpo'] !== '1'): ?>
                        <td>店舗名</td>
                        <td>：</td>
                        <td><?= $this->AspitFood->select('meisaiTenpoList', $meisaiTenpoList, ['class' => 'width-full', 'val' => '']); ?></td>
                    <?php else: ?>
                        <td>対象期間</td>
                        <td>：</td>
                        <td><?= h($meisaiFormData['headerTargetDate']) ?></td>
                    <?php endif; ?>
                    <?php if ($meisaiFormData['headerDisplayTargetData'] !== ''): ?>
                        <td>表示対象データ</td>
                        <td>：</td>
                        <td><?= h($meisaiFormData['headerDisplayTargetData']) ?></td>
                    <?php endif; ?>
                </tr>
                <tr>
                    <td>部署名</td>
                    <td>：</td>
                    <td>
                        <?= h($meisaiFormData['headerBushoName']) ?>
                        <?= $this->AspitFood->hidden('meisaiBushoCode', ['val' => h($meisaiFormData['headerBushoCode'])]); ?>
                    </td>
                    <td>管理区分</td>
                    <td>：</td>
                    <td><?= h($meisaiFormData['headerKanriKubun']) ?></td>
                </tr>
                <tr>
                    <td>従業員区分</td>
                    <td>：</td>
                    <td><?= h($meisaiFormData['headerEmployeeKubun']) ?></td>
                    <td>従業員</td>
                    <td>：</td>
                    <td><?= $this->AspitFood->select('meisaiShainList', $meisaiShainList, ['class' => 'width-full', 'val' => '']); ?></td>
                </tr>
            </table>
        </div>
        <div class="flexbox-space-between">
            <div>
                <div class="flexbox-space-between">
                    <?php if ($pageNumber > 1): ?>
                        <div id="pagePrev" class="pagination-button text-button"><span
                                    class="pagination-symbol-prev"></span></div>
                    <?php endif; ?>
                    <?php if ($pageNumber < $totalPageNumber): ?>
                        <div id="pageNext" class="pagination-button text-button"><span
                                    class="pagination-symbol-next"></span></div>
                    <?php endif; ?>
                    <?php if ($meisaiFormData['searchType'] === Tbr180Dao::SEARCH_TYPE_RESULT): ?>
                        <?php if ($totalPageNumber > 1): ?>
                            <div id="outputAll" class="text-button command-button output-button">全データ出力</div>
                            <div id="outputSelected" class="text-button command-button output-button">選択データ出力</div>
                        <?php endif; ?>
                        <?php if ($totalPageNumber === 1): ?>
                            <div id="outputCurrent" class="text-button command-button output-button">データ出力</div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
            <div></div>
        </div>
        <?php if ($meisaiFormData['searchType'] === Tbr180Dao::SEARCH_TYPE_RESULT): ?>
            <table id="detailTable_loadMeisai" class="detail-table">
                <thead>
                <tr>
                    <td rowspan="2">日付</td>
                    <td rowspan="2">曜日</td>
                    <td rowspan="2">勤務区分</td>
                    <td rowspan="2">出勤</td>
                    <td rowspan="2">退勤</td>
                    <td colspan="2">休憩1</td>
                    <td colspan="2">休憩2</td>
                    <td colspan="2">休憩3</td>
                </tr>
                <tr>
                    <td>開始</td>
                    <td>終了</td>
                    <td>開始</td>
                    <td>終了</td>
                    <td>開始</td>
                    <td>終了</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($meisaiDataList as $key => $row): ?>
                    <tr>
                        <td class="date <?= h($row['表示用曜日クラス名']) ?>">
                            <span><?= h(substr($row['年月日'], -5)) ?></span></td>
                        <td class="date <?= h($row['表示用曜日クラス名']) ?>">
                            <span><?= h($row['曜日']) ?></span></td>
                        <td class="work-info"><span><?= h($row['出勤区分名']) ?></span></td>
                        <td class="work-info"><span><?= h($row['打刻出勤時間']) ?></span></td>
                        <td class="work-info"><span><?= h($row['打刻退勤時間']) ?></span></td>
                        <td class="work-info"><span><?= h($row['打刻休憩1開始時間']) ?></span></td>
                        <td class="work-info"><span><?= h($row['打刻休憩1終了時間']) ?></span></td>
                        <td class="work-info"><span><?= h($row['打刻休憩2開始時間']) ?></span></td>
                        <td class="work-info"><span><?= h($row['打刻休憩2終了時間']) ?></span></td>
                        <td class="work-info"><span><?= h($row['打刻休憩3開始時間']) ?></span></td>
                        <td class="work-info"><span><?= h($row['打刻休憩3終了時間']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <table id="detailTable_loadMeisai" class="detail-table">
                <thead>
                <tr>
                    <td>入力店舗</td>
                    <td>打刻日時</td>
                    <td>打刻区分</td>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($meisaiDataList as $key => $row): ?>
                    <tr>
                        <td class="input-tenpo">
                            <span><?= '(' . h($row['入力店舗CD']) . ')' . h($row['入力店舗名称']) ?></span>
                        </td>
                        <td class="dakoku-date"><span><?= h($row['打刻日時']) ?></span></td>
                        <td class="work-info"><span><?= h($row['打刻区分名称']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <?= $this->AspitFood->hidden('hidCreateDateTime_meisai', ['val' => h($meisaiFormData['createDateTime'])]); ?>
    <?= $this->AspitFood->hidden('hidSearchType', ['val' => h($meisaiFormData['searchType'])]); ?>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($meisaiDataList)]); ?>
    <?= $this->AspitFood->hidden('hidSelectedTenpoPkey', ['val' => h($selectedTenpoPkey)]); ?>
    <?= $this->AspitFood->hidden('hidSelectedEmployeeCode', ['val' => h($selectedEmployeeCode)]); ?>
    <?= $this->AspitFood->hidden('headerTenpoName', ['val' => h($meisaiFormData['headerTenpoName'])]); ?>
    <?= $this->AspitFood->hidden('headerBushoName', ['val' => h($meisaiFormData['headerBushoName'])]); ?>
    <?= $this->AspitFood->hidden('headerEmployeeName', ['val' => h($meisaiFormData['headerEmployeeName'])]); ?>
    <?php if ($this->isEdge()): ?>
        <?= $this->AspitFood->hidden('hidIsEdge', ['val' => 'true']); ?>
    <?php else: ?>
        <?= $this->AspitFood->hidden('hidIsEdge', ['val' => 'false']); ?>
    <?php endif; ?>
    <input type="hidden" name="pageNumber" id="pageNumber" value="<?= h($pageNumber) ?>"/>
    <?= $this->AspitFood->formEnd(); ?>
    <?= $this->Form->create(NULL, ['id' => 'downloadFileForm', 'type' => 'post', 'url' => $this->Url->build(['action' => 'downloadFile', '_base' => false])]); ?>
    <input type="hidden" name="fileName" id="fileName">
    <input type="hidden" name="isFileServer" id="isFileServer">
    <?= $this->Form->end(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

