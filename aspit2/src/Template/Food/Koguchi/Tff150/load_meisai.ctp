<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var PagingItem    $pagingData
 * @var array         $meisaiFormData
 * @var array         $resultMeisaiData
 * @version Rev 19.1.17  No.18_057  Be BLOOM様開発案件 新規作成 by 松尾み
 * @version Rev 19.1.30  No.18_057  Be BLOOM様開発案件 by 川村
 */
?>

<?php if ($resultCode === CODE_SUCCESSFUL || $resultCode === CODE_NO_RECORD) : ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="headerArea_loadMeisai" class="<?= h($resultMeisaiData['header-area-period']); ?>">
        <table id="headerTable_loadMeisai" class="detail-table">
            <?php if ($meisaiFormData['periodMethod'] === '0') : ?>
                <tr>
                    <td class="table-cell-center">年度</td>
                    <td class="table-cell-center"><?= $meisaiFormData['nendoSelect'] . '年度'; ?></td>
                </tr>
                <tr>
                    <td class="table-cell-center">本部通達目標額</td>
                    <td class="table-cell-right"><?= h($resultMeisaiData['profitGoal_header']); ?></td>
                    <td class="table-cell-center">入力目標額</td>
                    <td class="table-cell-right"><?= h($resultMeisaiData['inputGoal_header']); ?></td>
                    <td class="table-cell-center">通達目標との差額</td>
                    <td class="table-cell-right"><?= h($resultMeisaiData['diffGoal_header']); ?></td>
                </tr>
                <tr>
                    <td class="table-cell-center">地区</td>
                    <td colspan="3">
                        <?php if (!$meisaiFormData['isTenpo']): ?>
                            <?= $this->AspitFood->select('chikuSelect',
                                $meisaiFormData['chikuSelect'], ['class' => 'width-full']); ?>
                        <?php else: ?>
                            <label><?= h($resultMeisaiData['chikuNm_header']); ?></label>
                        <?php endif ?>
                    </td>
                </tr>
            <?php else: ?>
                <tr>
                    <td class="table-cell-center">月度</td>
                    <td class="table-cell-center"><?= $meisaiFormData['nengetsuSelect_Y'] . '年' . (int)$meisaiFormData['nengetsuSelect_M'] . '月度'; ?></td>
                </tr>
                <?php if ($meisaiFormData['kubunMethod'] === '0'): ?>
                    <tr>
                        <td class="table-cell-center">前年度利益実績</td>
                        <td class="table-cell-right"><?= h($resultMeisaiData['profitLastY_header']); ?></td>
                        <td class="table-cell-center">年度目標額</td>
                        <td class="table-cell-right"><?= h($resultMeisaiData['profitThisY_header']); ?></td>
                    </tr>
                <?php endif ?>
            <?php endif ?>
        </table>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL) : ?>
        <div id="paginationArea_loadMeisai" class="flexbox-space-between">
            <?php $prefix = 'loadMeisai_'; ?>
            <?php if (!$meisaiFormData['isTenpo'] && $meisaiFormData['periodMethod'] === '0' && $meisaiFormData['kubunMethod'] === '1') : ?>
                <?php // 本部・SVRログオンかつ、対象期間「年度」かつ、表示対象「店舗」の場合?>
                <?php // 店舗ごとの改ページとしたいのでベタ書き -- $this->AspitPaginator->createMini()を参考 ?>
                <div class="flexbox-flex-start">
                    <?= $this->AspitPaginator->first($pagingData, $prefix); ?>
                    <?= $this->AspitPaginator->prev($pagingData, $prefix); ?>
                    <div class="pagination-page pagination-tenpo-select">
                        <?= $this->AspitFood->select($prefix . 'page', $meisaiFormData['tenpoSelect'],
                            ['class' => 'width-full', 'name' => 'page', 'val' => $meisaiFormData['selectTenpoCode']]); ?>
                    </div>
                    <?= $this->AspitPaginator->next($pagingData, $prefix); ?>
                    <?= $this->AspitPaginator->last($pagingData, $prefix); ?>
                </div>
                <input type="hidden" name="limit" value="<?= h($pagingData->limit); ?>">
            <?php elseif ($meisaiFormData['periodMethod'] === '1'): ?>
                <?php // 対象期間「月度」の場合 ?>
                <?= $this->AspitPaginator->create($pagingData, $prefix, ''); ?>
            <?php else: ?>
                <?php // 領域確保のためのダミー ?>
                <div class="pagination-page"></div>
            <?php endif ?>
        </div>
        <div id="detailArea_loadMeisai">
            <table id="detailTable_loadMeisai" class="detail-table <?= h($resultMeisaiData['detail-table-period']) ?>">
                <thead>
                <tr>
                    <?php if ($meisaiFormData['periodMethod'] === '0') : ?>
                        <td class="td-getsudo">月度</td>
                    <?php else: ?>
                        <?php if ($meisaiFormData['kubunMethod'] === '0') : ?>
                            <td class="td-kubun-code">地区コード</td>
                            <td class="td-chiku-name">地区名</td>
                        <?php else: ?>
                            <td class="td-kubun-code">店舗コード</td>
                            <td class="td-tenpo-name">店舗名</td>
                        <?php endif ?>
                    <?php endif ?>
                    <td>前年度売上実績</td>
                    <td>前年度経費実績</td>
                    <td>前年度利益実績</td>
                    <td class="td-type-ratio">前年度利益率(%)</td>
                    <?php if ($meisaiFormData['kubunMethod'] === '0') : ?>
                        <td class="td-tenpo-last-year">前年店舗数</td>
                    <?php endif; ?>
                    <td>今年度売上予算</td>
                    <td>今年度経費予算</td>
                    <td>今年度利益目標</td>
                    <td class="td-type-ratio">今年度利益率(%)</td>
                    <td class="td-shonin-states">承認状況</td>
                </tr>
                </thead>
                <tbody>
                <?php $meisaiData = $resultMeisaiData['meisaiData']; ?>
                <?php foreach ($meisaiData as $key => $row): ?>
                    <tr>
                        <?php if ($meisaiFormData['periodMethod'] === '0') : ?>
                            <td class="table-cell-center">
                            <span class="link-text link-tff160"
                                  data-key="<?= h($key); ?>"><?= h($row['getsudo']); ?></span></td>
                        <?php else: ?>
                            <?php if ($meisaiFormData['kubunMethod'] === '0') : ?>
                                <td class="table-cell-right">
                                <span class="link-text link-tff160"
                                      data-key="<?= h($key); ?>"><?= h($row['chikuCd']); ?></span></td>
                                <td class="table-cell-left">
                                <span class="link-text link-tff160"
                                      data-key="<?= h($key); ?>"><?= h($row['chikuNm']); ?></span></td>
                            <?php else: ?>
                                <td class="table-cell-right">
                                <span class="link-text link-tff160"
                                      data-key="<?= h($key); ?>"><?= h($row['tenpoCd']); ?></span></td>
                                <td class="table-cell-left">
                                <span class="link-text link-tff160"
                                      data-key="<?= h($key); ?>"><?= h($row['tenpoNm']); ?></span></td>
                            <?php endif ?>
                        <?php endif ?>
                        <td class="table-cell-right"><?= h($row['uriage_lastY']); ?></td>
                        <td class="table-cell-right"><?= h($row['keihi_lastY']); ?></td>
                        <td class="table-cell-right"><?= h($row['profit_lastY']); ?></td>
                        <td class="table-cell-right"><?= h($row['profitRate_lastY']); ?></td>
                        <?php if ($meisaiFormData['kubunMethod'] === '0') : ?>
                            <td class="table-cell-right"><?= h($row['openTenpo_lastY']); ?></td>
                        <?php endif; ?>
                        <td class="table-cell-right"><?= h($row['uriage_thisY']); ?></td>
                        <td class="table-cell-right"><?= h($row['keihi_thisY']); ?></td>
                        <td class="table-cell-right"><?= h($row['profit_thisY']); ?></td>
                        <td class="table-cell-right"><?= h($row['profitRate_thisY']); ?></td>
                        <td class="table-cell-center">
                        <span class="<?= h($row['shonin-states']); ?>"><?= h($row['shoninStates']); ?><span>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div class="display-none">
                <?php /*▼▼▼ 経費売上予算入力画面起動用の隠しパラメータ ▼▼▼*/ ?>
                <?php foreach ($meisaiData as $key => $row): ?>
                    <div id="link-parameter-<?= h($key); ?>">
                        <?= $this->AspitFood->hidden('', ['class' => 'createDateTime', 'val' => h($row['createDateTime'])]); ?>
                        <?= $this->AspitFood->hidden('', ['class' => 'aspitId', 'val' => h($row['aspitId'])]); ?>
                        <?= $this->AspitFood->hidden('', ['class' => 'kigyoCode', 'value' => $row['kigyoCd']]); ?>
                        <?= $this->AspitFood->hidden('', ['class' => 'chikuCode', 'value' => $row['chikuCd']]); ?>
                        <?= $this->AspitFood->hidden('', ['class' => 'tenpoCode', 'value' => $row['tenpoCd']]); ?>
                        <?= $this->AspitFood->hidden('', ['class' => 'nengetsu', 'value' => $row['nengetsu']]); ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if ($meisaiFormData['kubunMethod'] === '0') : ?>
                <div id="description_profit" class="<?= h($resultMeisaiData['description-budget-period']); ?>">
                    <label>予算金額は承認済の店舗の集計値になります。</label>
                </div>
            <?php endif ?>
        </div>
        <?= $this->AspitFood->hidden('detailCount', ['val' => count($meisaiData)]); ?>
    <?php else: ?>
        <div id="messageContainer_loadMeisai">
            <div class="flexbox-center">
                <span id="messageText_loadMeisai" class="notice-message"></span>
            </div>
        </div>
    <?php endif; ?>
    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <?= $this->AspitFood->hidden('isTenpo', ['val' => h($meisaiFormData['isTenpo'])]); ?>
    <?= $this->AspitFood->hidden('fcMode', ['val' => h($meisaiFormData['fcMode'])]); ?>
    <?= $this->AspitFood->hidden('baseDate', ['val' => h($meisaiFormData['baseDate'])]); ?>
    <?= $this->AspitFood->hidden('kubunMethod', ['val' => h($meisaiFormData['kubunMethod'])]); ?>
    <?= $this->AspitFood->hidden('periodMethod', ['val' => h($meisaiFormData['periodMethod'])]); ?>
    <?= $this->AspitFood->hidden('nendoSelect', ['val' => h($meisaiFormData['nendoSelect'])]); ?>
    <?= $this->AspitFood->hidden('nengetsuSelect', ['val' => h($meisaiFormData['nengetsuSelect'])]); ?>
    <?= $this->AspitFood->hidden('nengetsuSelect_Y', ['val' => h($meisaiFormData['nengetsuSelect_Y'])]); ?>
    <?= $this->AspitFood->hidden('nengetsuSelect_M', ['val' => h($meisaiFormData['nengetsuSelect_M'])]); ?>
    <?= $this->AspitFood->hidden('chikuNameList', ['val' => h(implode(',', $meisaiFormData['chikuNameList']))]); ?>
    <?= $this->AspitFood->hidden('chikuCodeList', ['val' => h(implode(',', $meisaiFormData['chikuCodeList']))]); ?>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>
    <input type="hidden" name="createDateTime" value="<?= h($meisaiFormData['createDateTime']); ?>"/>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

