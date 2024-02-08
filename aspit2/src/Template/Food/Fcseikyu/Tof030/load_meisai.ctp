<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「FC請求処理」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @var bool          $existsKigyoSeikyu
 * @var bool          $existsTenpoSeikyu
 * @version  Rev 23.6.26  V2A9-72 FC請求の適格請求書対応（s-1017） 新規作成 by 吉村
 * @version  Rev 24.1.26  V2A9-862 FC請求の適格請求書対応（２次）（s-1264）by 横尾
 */
?>

<?php if ($pagingData->total > 0): ?>
    <div class="guide-box-container flexbox-flex-start">
        <div>
            <div class="guide-box guide-box-never">&nbsp;</div>
            ：請求処理が未実行
        </div>
        <div>&nbsp;</div>
        <div>
            <div class="guide-box guide-box-confirmed">&nbsp;</div>
            ：確定済み
        </div>
    </div>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadMeisai" class="flexbox-space-between">
        <div class="flexbox-flex-start">
            <div id="loadMeisai_allToggleOn" class="toggle-checkbox-button text-button">全件選択</div>
            <div id="loadMeisai_allToggleOff" class="toggle-checkbox-button text-button">全件選択解除</div>
            <?= $this->AspitPaginator->toggle_checkbox_on('ページ内', 'loadMeisai_'); ?>
            <?= $this->AspitPaginator->toggle_checkbox_off('ページ内', 'loadMeisai_'); ?>
            <?= $this->AspitPaginator->first($pagingData, 'loadMeisai_'); ?>
            <?= $this->AspitPaginator->prev($pagingData, 'loadMeisai_'); ?>
            <div class="pagination-page">
                <?= $this->AspitPaginator->page($pagingData, 'loadMeisai_'); ?>
                <?= $this->AspitPaginator->total($pagingData, 'loadMeisai_'); ?>
            </div>
            <?= $this->AspitPaginator->next($pagingData, 'loadMeisai_'); ?>
            <?= $this->AspitPaginator->last($pagingData, 'loadMeisai_'); ?>
        </div>
        <div class="flexbox-flex-end">
            <div class="pagination-limit">
                <?= $this->AspitPaginator->limit($pagingData, 'loadMeisai_'); ?>
            </div>
        </div>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="published">発行</td>
                <td class="target-flag">処理</td>
                <td class="kigyo-code">企業コード</td>
                <td class="kigyo-name">企業名称</td>
                <?php if ($existsKigyoSeikyu): ?>
                    <td class="tenpo-count">店舗数</td>
                <?php endif; ?>
                <?php if ($existsTenpoSeikyu): ?>
                    <td class="tenpo-code">店舗コード</td>
                    <td class="tenpo-name">店舗名称</td>
                <?php endif; ?>
                <td class="seikyu-sho-kubun">請求書区分</td>
                <td class="seikyu-sho-number">請求書番号</td>
                <td class="seikyu-sho-kingaku">請求書予定額</td>
                <td class="className">買掛締</td>
                <td class="remarks">備考</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <?php
                $trClassList = [];
                $rowspan = 1;
                if ($row['分割']) {
                    $trClassList[] = 'row-split';
                    $rowspan = 2;
                }
                if ($row['請求書番号'] === '0') {
                    $trClassList[] = 'row-never';
                }
                if ($row['締区分']) {
                    $trClassList[] = 'row-confirmed';
                }
                $trClass = implode(' ', $trClassList);
                ?>
                <tr class="<?= $trClass ?>">
                    <td class="published" rowspan="<?= $rowspan ?>">
                        <?= $row['請求書発行'] ? '済' : '' ?>
                    </td>
                    <td class="target-flag" rowspan="<?= $rowspan ?>">
                        <?php if ($row['買掛締ﾌﾗｸﾞ'] && !$row['実行不可フラグ']): ?>
                            <?= $this->AspitFood->hidden('targetFlagExist_' . $row['行番号'], ['val' => '1']); ?>
                            <?= $this->AspitFood->checkbox('targetFlag_' . $row['行番号'], ['class' => 'target-flag', 'checked' => $row['処理対象ﾌﾗｸﾞ']]); ?>
                        <?php endif; ?>
                    </td>
                    <td class="kigyo-code" rowspan="<?= $rowspan ?>">
                        <?= h($row['請求先企業CD']); ?>
                    </td>
                    <td class="kigyo-name" rowspan="<?= $rowspan ?>">
                        <?= h($row['請求先企業名称']); ?>
                    </td>
                    <?php if ($existsKigyoSeikyu): ?>
                        <td class="tenpo-count" rowspan="<?= $rowspan ?>">
                            <?php if ($row['請求書出力単位'] === '0'): ?>
                                <?= h($row['店舗件数']); ?>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                    <?php if ($existsTenpoSeikyu): ?>
                        <td class="tenpo-code" rowspan="<?= $rowspan ?>">
                            <?php if ($row['請求書出力単位'] === '1'): ?>
                                <?= h($row['請求先店舗CD']); ?>
                            <?php endif; ?>
                        </td>
                        <td class="tenpo-name" rowspan="<?= $rowspan ?>">
                            <?php if ($row['請求書出力単位'] === '1'): ?>
                                <?= h($row['請求先店舗名称']); ?>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                    <td class="seikyu-sho-kubun">
                        <?= h($row['請求書区分名称']); ?>
                    </td>
                    <td class="seikyu-sho-number">
                        <?php if ($row['請求書番号'] > 0): ?>
                            <?php if ($row['締区分']): ?>
                                <?= h($row['請求書番号']); ?>
                            <?php else: ?>
                                <span class="link-text" data-row-number="<?= $row['行番号'] ?>"><?= h($row['請求書番号']); ?></span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <td class="seikyu-sho-kingaku">
                        <?php if ($row['請求書番号'] > 0): ?>
                            <?php if ($row['締区分']): ?>
                                <?= number_format($row['請求額']); ?>
                            <?php else: ?>
                                <span class="link-text" data-row-number="<?= $row['行番号'] ?>"><?= number_format($row['請求額']); ?></span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <td class="kaikake-shime" rowspan="<?= $rowspan ?>">
                        <?= $row['買掛締ﾌﾗｸﾞ'] ? '済' : '' ?>
                    </td>
                    <td class="remarks" rowspan="<?= $rowspan ?>">
                        <?php if ($row['仕入分消費税計算単位'] == 2 && $row['伝票単位計算'] == 0): ?>
                            FC管理マスタの設定内容と企業仕入先マスタの設定内容に差異があるため、<br>
                            仕入分消費税計算を伝票単位で行うことが出来ません。<br>
                            請求単位で消費税計算を行います。
                        <?php endif; ?>
                    </td>
                </tr>
                <?php if ($rowspan === 2): ?>
                    <?php
                    $row2 = $row['分割'];
                    ?>
                    <tr class="<?= $trClass ?>">
                        <td class="seikyu-sho-kubun">
                            <?= h($row2['請求書区分名称']); ?>
                        </td>
                        <td class="seikyu-sho-number">
                            <?php if ($row2['請求書番号'] > 0): ?>
                                <?php if ($row2['締区分']): ?>
                                    <?= h($row2['請求書番号']); ?>
                                <?php else: ?>
                                    <span class="link-text" data-row-number="<?= $row2['行番号'] ?>"><?= h($row2['請求書番号']); ?></span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td class="seikyu-sho-kingaku">
                            <?php if ($row2['請求書番号'] > 0): ?>
                                <?php if ($row2['締区分']): ?>
                                    <?= number_format($row2['請求額']); ?>
                                <?php else: ?>
                                    <span class="link-text" data-row-number="<?= $row2['行番号'] ?>"><?= number_format($row2['請求額']); ?></span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endif; ?>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <input type="hidden" name="createDateTime" value="<?= h($requestData['createDateTime']) ?>"/>
    <input type="hidden" name="nengetsu" value="<?= h($requestData['nengetsu']) ?>"/>
    <input type="hidden" name="rowNumberFrom" value="<?= h($pagingData->rowNumberFrom()) ?>"/>
    <input type="hidden" name="rowNumberTo" value="<?= h($pagingData->rowNumberTo()) ?>"/>
    <?php /* 他のパラメータは引き継ぐ必要なし */ ?>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
    <div id="paginationArea_loadMeisai_bottom" class="flexbox-space-between">
        <div class="flexbox-flex-start">
            <div id="loadMeisai_bottom_allToggleOn" class="toggle-checkbox-button text-button">全件選択</div>
            <div id="loadMeisai_bottom_allToggleOff" class="toggle-checkbox-button text-button">全件選択解除</div>
            <?= $this->AspitPaginator->toggle_checkbox_on('ページ内', 'loadMeisai_bottom_'); ?>
            <?= $this->AspitPaginator->toggle_checkbox_off('ページ内', 'loadMeisai_bottom_'); ?>
            <?= $this->AspitPaginator->first($pagingData, 'loadMeisai_bottom_'); ?>
            <?= $this->AspitPaginator->prev($pagingData, 'loadMeisai_bottom_'); ?>
            <div class="pagination-page">
                <?= $this->AspitPaginator->page($pagingData, 'loadMeisai_bottom_'); ?>
                <?= $this->AspitPaginator->total($pagingData, 'loadMeisai_bottom_'); ?>
            </div>
            <?= $this->AspitPaginator->next($pagingData, 'loadMeisai_bottom_'); ?>
            <?= $this->AspitPaginator->last($pagingData, 'loadMeisai_bottom_'); ?>
        </div>
        <div class="flexbox-flex-end">
            <div class="pagination-limit">
                <?= $this->AspitPaginator->limit($pagingData, 'loadMeisai_bottom_'); ?>
            </div>
        </div>
    </div>
    <div class="guide-box-container flexbox-flex-start">
        <div>
            <div class="guide-box guide-box-never">&nbsp;</div>
            ：請求処理が未実行
        </div>
        <div>&nbsp;</div>
        <div>
            <div class="guide-box guide-box-confirmed">&nbsp;</div>
            ：確定済み
        </div>
    </div>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>
