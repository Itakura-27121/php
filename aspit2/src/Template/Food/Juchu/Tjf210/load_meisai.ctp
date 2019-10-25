<?php
//インポート
use App\Common\Enum\Food\Master\DenpyoMeisaiInputTargetKubun;
use App\Common\Item\PagingItem;
use App\Controller\Food\Juchu\Item\Tjf210Define;
use App\View\AspitFoodView;

/**
 * 「食材別/店舗別出荷入力」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @var array         $meisaiHeaderData
 * @version Rev 19.4.12  No.18_044  食材別出荷入力の機能追加(s-858) 新規作成 by 吉村
 */

//テーブルの縦横固定用情報の取得
$cols = Tjf210Define::getFixedCols($requestData, $meisaiHeaderData);
$fixedHead = "rows: 1; cols: {$cols}; body-header-id:commandContainer; box-shadow:0 0 0 0;";

//摘要表示可否の取得
$showSummary = Tjf210Define::getShowSummary($pagingData);

//明細テーブル幅・単価修正領域の右マージンの取得（項目が可変の為）
$tableWidth = Tjf210Define::getMeisaiTableWidth($requestData, $meisaiHeaderData, $showSummary);
$modifyTankaAreaLeftMargin = Tjf210Define::getModifyTankaAreaLeftMargin($requestData, $meisaiHeaderData);
$meisaiRemarksInputAreaLeftMargin = Tjf210Define::getMeisaiRemarksInputAreaLeftMargin($requestData, $meisaiHeaderData);
$meisaiRemarksButtonAreaLeftMargin = Tjf210Define::getMeisaiRemarksButtonAreaLeftMargin($requestData, $meisaiHeaderData);

//カテゴライズグループのcolspan値の取得
$groupColspan = Tjf210Define::getGroupColspan($meisaiHeaderData, $showSummary);

//カテゴライズグループのキーリストの取得
$groupKeyList = Tjf210Define::getGroupKeyList($requestData);

?>

<?php if ($resultCode === CODE_SUCCESSFUL): ?>
    <div id="loadMeisaiHeaderArea_1">
        <div id="criteriaText">
            企業：（<?= h($meisaiHeaderData['企業']); ?>）　日付指定：（<?= h($meisaiHeaderData['日付指定']); ?>）
        </div>
    </div>
    <?php if ($meisaiHeaderData['明細追加可否']): ?>
        <div id="loadMeisaiHeaderArea_2">
            <div id="actionAddMeisai"
                 class="text-button action-button base-color"
                 data-kigyo-code="<?= $requestData['kigyo']; ?>"
                 data-tenpo-code="<?= $requestData['tenpo']; ?>"
                 data-tenpo-name="<?= $meisaiHeaderData['店舗名称']; ?>"
                 data-bumon-code="<?= $requestData['bumon']; ?>"
                 data-bumon-name="<?= $meisaiHeaderData['部門名称']; ?>"
                 data-shokuzai-code="<?= $requestData['shiiresakiShokuzai']; ?>">
                明細追加
            </div>
        </div>
    <?php endif; ?>
    <div id="loadMeisaiHeaderArea_3" class="flexbox-flex-start">
        <div id="colorSampleArea_top" class="meisai-description flexbox-flex-start">
            <div>
                <div class="color-sample shukka-yet"></div>
                <span class="color-description">：未出荷</span>
            </div>
            <div>
                <div class="color-sample shukka-done"></div>
                <span class="color-description">：出荷確定済</span>
            </div>
            <div>
                <div class="color-sample new-added"></div>
                <span class="color-description">：新規追加食材</span>
            </div>
        </div>
        <div id="totalAmountArea">
            <?php if ($requestData['shiiresakiShokuzai'] > ''): ?>
                <?php
                $juchuTotalAmountText = Tjf210Define::format_JuchuAmount($meisaiHeaderData['受注数合計']);
                $shukkaTotalAmountText = Tjf210Define::format_ShukkaAmount($meisaiHeaderData['出荷数合計']);
                $shukkaTotalAmount_Page = array_reduce($pagingData->data, function ($carry, $row) {
                    if (Tjf210Define::isEditable($row)) {
                        if ($row['伝票区分'] === '1') {
                            $carry -= floatval($row['出荷数量']);
                        } else {
                            $carry += floatval($row['出荷数量']);
                        }
                    }
                    return $carry;
                }, 0);
                $shukkaTotalAmount_OutOfPage = Tjf210Define::toData_ShukkaAmount(floatval($meisaiHeaderData['出荷数合計']) - $shukkaTotalAmount_Page);
                ?>
                <span>
                    受注数合計：<span id="juchuTotalAmount"><?= $juchuTotalAmountText ?></span>
                    <?= $meisaiHeaderData['受注単位'] ?>
                </span>
                <span>
                    出荷数合計：<span id="shukkaTotalAmount"><?= $shukkaTotalAmountText; ?></span>
                    <?= $meisaiHeaderData['出荷単位'] ?>
                </span>
                <input type="hidden" id="shukkaTotalAmount_OutOfPage" value="<?= $shukkaTotalAmount_OutOfPage ?>"/>
            <?php endif; ?>
        </div>
        <div id="meisaiRemarksInputArea" style="margin-left: <?= $meisaiRemarksInputAreaLeftMargin; ?>">
            <span>明細備考</span>
            <?= $this->AspitFood->text('meisaiRemarksText', 20, []) ?>
        </div>
    </div>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="loadMeisaiHeaderArea_4" class="flexbox-flex-start">
        <div id="paginationArea_loadMeisai_top" class="flexbox-space-between">
            <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_', 'ページ内', true); ?>
        </div>
        <div id="modifyTankaArea" class="flexbox-flex-start" style="margin-left: <?= $modifyTankaAreaLeftMargin; ?>">
            <label>
                <?= $this->AspitFood->checkbox('toggleModifyTanka', ['id' => 'toggleModifyTanka', 'checked' => $requestData['toggleModifyTanka']]) ?>
                単価を修正する
            </label>
            <div>
                <div id="actionUpdateTanka_page" class="text-button action-button base-color">
                    マスタ単価反映（ページ内）
                </div>
            </div>
            <div>
                <div id="actionUpdateTanka_all" class="text-button action-button base-color">
                    マスタ単価反映（全ページ）
                </div>
            </div>
        </div>
        <div id="meisaiRemarksButtonArea" class="flexbox-flex-start"
             style="margin-left: <?= $meisaiRemarksButtonAreaLeftMargin; ?>">
            <div>
                <div id="actionModifyRemarks_page" class="text-button action-button">
                    ページ内一括反映
                </div>
            </div>
            <div>
                <div id="actionModifyRemarks_all" class="text-button action-button">
                    全ページ一括反映
                </div>
            </div>
        </div>
    </div>

    <div id="detailArea_loadMeisai">
        <!--suppress HtmlUnknownAttribute : ヘッダ固定の為 -->
        <table id="detailTable_loadMeisai" class="detail-table" style="width: <?= $tableWidth; ?>"
               _fixedhead="<?= $fixedHead; ?>">
            <thead>
            <tr>
                <td class="checkbox">出荷確定</td>
                <?php if ($requestData['criteriaKubun'] === Tjf210Define::CRITERIA_KUBUN_SHOKUZAI || $requestData['criteriaKubun'] === Tjf210Define::CRITERIA_KUBUN_TENPO_PER_SHOKUZAI): ?>
                    <td class="code">店舗コード</td>
                    <td class="tenpo-name">店舗名称(部門名)</td>
                    <td class="date">納品日</td>
                <?php elseif ($requestData['criteriaKubun'] === Tjf210Define::CRITERIA_KUBUN_SHOKUZAI_PER_TENPO): ?>
                    <?php if ($meisaiHeaderData['部門有無']): ?>
                        <td class="bumon-name">部門名</td>
                    <?php endif; ?>
                    <td class="date">納品日</td>
                    <td class="shokuzai-code">食材コード</td>
                    <td class="shokuzai-name">食材名称</td>
                <?php endif; ?>
                <td class="denpyo-no">伝票番号</td>
                <td class="kubun">区分</td>
                <td class="amount">受注数</td>
                <td class="unit">受注<br>単位</td>
                <td class="amount-input">出荷数量</td>
                <td class="unit">出荷<br>単位</td>
                <td class="tanka-input">単価</td>
                <td class="tanka">マスタ単価</td>
                <td class="kingaku">金額</td>
                <?php if ($meisaiHeaderData['店舗単価表示有無']): ?>
                    <td class="tanka-input">店舗単価</td>
                    <td class="tanka">マスタ<br>店舗単価</td>
                    <td class="kingaku">店舗金額</td>
                <?php endif; ?>
                <td class="irisu">入数</td>
                <td class="diff">マスタとの<br>単価差異</td>
                <td class="text">明細備考</td>
                <?php if ($showSummary): ?>
                    <td class="text">摘要名称</td>
                    <td class="text">摘要文言</td>
                <?php endif; ?>
                <td class="button"><!--ボタン--></td>
            </tr>
            </thead>
            <tbody>
            <?php if ($requestData['criteriaKubun'] === Tjf210Define::CRITERIA_KUBUN_SHOKUZAI && $pagingData->total === 0): ?>
                <?php /* 「食材を指定して出荷入力をする」かつ件数０の場合は特例でグループヘッダのみ表示する */ ?>
                <tr class="table-row-group table-row-group1 add-row-group">
                    <td class="group-type">食材：</td>
                    <td class="group-code"><?= h($meisaiHeaderData['業者食材CD']) ?></td>
                    <td class="group-name"><?= h($meisaiHeaderData['業者食材名称']) ?></td>
                    <td></td>
                    <td colspan="<?= $groupColspan ?>"></td>
                </tr>
            <?php endif; ?>
            <?php
            $motoRowIndex = -1;
            ?>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <?php
                if ($row['伝票区分'] === '0') {
                    $motoRowIndex = ($row['返品追加有無'] ? $key : -1);
                }
                ?>
                <?php foreach ($groupKeyList as $groupKey): ?>
                    <?php if ($row[$groupKey . '_first']): ?>
                        <tr class="table-row-group table-row-<?= $groupKey ?>">
                            <?php if ($requestData['criteriaKubun'] === Tjf210Define::CRITERIA_KUBUN_SHOKUZAI || $requestData['criteriaKubun'] === Tjf210Define::CRITERIA_KUBUN_TENPO_PER_SHOKUZAI): ?>
                                <td class="group-type"><?= h($row[$groupKey . '_type']) ?></td>
                                <td class="group-code"><?= h($row[$groupKey . '_code']) ?></td>
                                <td class="group-name"><?= h($row[$groupKey . '_name']) ?></td>
                                <td></td>
                            <?php elseif ($requestData['criteriaKubun'] === Tjf210Define::CRITERIA_KUBUN_SHOKUZAI_PER_TENPO): ?>
                                <?php if ($meisaiHeaderData['部門有無']): ?>
                                    <td class="group-type"><?= h($row[$groupKey . '_type']) ?></td>
                                    <td class="group-name">
                                        <?= h($row[$groupKey . '_code']) ?>
                                        　
                                        <?= h($row[$groupKey . '_name']) ?>
                                    </td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                <?php else: ?>
                                    <td></td>
                                    <td class="group-type"><?= h($row[$groupKey . '_type']) ?></td>
                                    <td class="group-code"><?= h($row[$groupKey . '_code']) ?></td>
                                    <td class="group-name"><?= h($row[$groupKey . '_name']) ?></td>
                                <?php endif; ?>
                            <?php endif; ?>
                            <td colspan="<?= $groupColspan ?>"></td>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
                <tr class="<?= Tjf210Define::getMeisaiRowClass($row) ?>">
                    <td class="checkbox">
                        <input type="hidden" name="key" value="<?= h($key) ?>"/>
                        <!--出荷確定-->
                        <?php if ($row['新規区分']): ?>
                            <?php /* 新規の場合のチェックボックスは表示のみのダミー */ ?>
                            <input type="checkbox" checked="checked" disabled="disabled">
                            <?= $this->AspitFood->hidden('shukkaFixKubun_' . $key, ['val' => 1]); ?>
                        <?php else: ?>
                            <?php if (Tjf210Define::showQuestionIcon($row)): ?>
                                <?php /* 「？」アイコン表示 */ ?>
                                <div class="image-button description-question-icon"><?= $this->AspitFood->questionIcon(['gray' => true]); ?></div>
                            <?php elseif (Tjf210Define::showShukkaFixCheckbox($row)): ?>
                                <?php /* チェックボックス表示 */ ?>
                                <?= $this->AspitFood->checkbox('shukkaFixKubun_' . $key,
                                    ['class'   => 'check',
                                     'checked' => ($row['出荷確定区分'] === '1'),
                                    ]); ?>
                            <?php else: ?>
                                <?= $this->AspitFood->hidden('shukkaFixKubun_' . $key, ['val' => $row['出荷確定区分']]); ?>
                            <?php endif; ?>
                        <?php endif; ?>
                        <?= $this->AspitFood->hidden('workRowNumber_' . $key, ['val' => $row['ワーク行番号']]); ?>
                        <?= $this->AspitFood->hidden('henpin_' . $key, ['val' => $row['伝票区分']]); ?>
                        <?= $this->AspitFood->hidden('deleteFlag_' . $key, ['val' => '']); ?>
                    </td>
                    <?php if ($requestData['criteriaKubun'] === Tjf210Define::CRITERIA_KUBUN_SHOKUZAI || $requestData['criteriaKubun'] === Tjf210Define::CRITERIA_KUBUN_TENPO_PER_SHOKUZAI): ?>
                        <td class="code">
                            <!--店舗コード-->
                            <span><?= h($row['店舗CD']) ?></span>
                        </td>
                        <td class="tenpo-name">
                            <!--店舗名称(部門名)-->
                            <span><?= h($row['店舗部門名称']) ?></span>
                        </td>
                        <td class="date">
                            <!--納品日-->
                            <span><?= date_create($row['納品日'])->format('m/d') ?></span>
                        </td>
                    <?php elseif ($requestData['criteriaKubun'] === Tjf210Define::CRITERIA_KUBUN_SHOKUZAI_PER_TENPO): ?>
                        <?php if ($meisaiHeaderData['部門有無']): ?>
                            <td class="bumon-name">
                                <!--部門名-->
                                <span><?= h($row['部門名称']) ?></span>
                            </td>
                        <?php endif; ?>
                        <td class="date">
                            <!--納品日-->
                            <span><?= date_create($row['納品日'])->format('m/d') ?></span>
                        </td>
                        <td class="shokuzai-code">
                            <!--食材コード-->
                            <span><?= h($row['業者食材CD']) ?></span>
                        </td>
                        <td class="shokuzai-name">
                            <!--食材名称-->
                            <span><?= h($row['業者食材名称']) ?></span>
                        </td>
                    <?php endif; ?>
                    <td class="denpyo-no">
                        <!--伝票番号-->
                        <span><?= h($row['新規区分'] ? '' : $row['企業伝票番号']) ?></span>
                    </td>
                    <td class="kubun">
                        <!--区分-->
                        <span><?= h($row['区分']) ?></span>
                    </td>
                    <td class="amount">
                        <!--受注数-->
                        <span><?= Tjf210Define::format_JuchuAmount($row['発注数量']) ?></span>
                    </td>
                    <td class="unit">
                        <!--受注単位-->
                        <span><?= h($row['発注単位名称']) ?></span>
                    </td>
                    <td class="amount-input">
                        <!--出荷数量-->
                        <?php if (Tjf210Define::isEditable($row)): ?>
                            <?= $this->AspitFood->text('shukkaAmount_' . $key, 11,
                                ['class'          => 'numeric-11 shukka-amount',
                                 'val'            => Tjf210Define::toData_ShukkaAmount($row['出荷数量']),
                                 'data-henpin'    => $row['伝票区分'],
                                 'data-row-index' => $key,
                                ]); ?>
                        <?php else: ?>
                            <span><?= Tjf210Define::format_ShukkaAmount($row['出荷数量']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="unit">
                        <!--出荷単位-->
                        <span><?= h($row['単価単位名称']) ?></span>
                    </td>
                    <td class="tanka-input">
                        <!--単価-->
                        <?php if (Tjf210Define::isEditable($row)): ?>
                            <?php
                            if (Tjf210Define::showTankaLabel($row)) {
                                if ($requestData['toggleModifyTanka']) {
                                    $tankaClasses = 'numeric-10 honbu-tanka';
                                } else {
                                    $tankaClasses = 'numeric-10 honbu-tanka display-none';
                                }
                            } else {
                                $tankaClasses = 'numeric-10 honbu-tanka';
                            }
                            ?>
                            <?= $this->AspitFood->text('tanka_' . $key, 10,
                                ['class'                              => $tankaClasses,
                                 'val'                                => Tjf210Define::toData_Tanka($row['仕入単価']),
                                 'data-default'                       => Tjf210Define::toData_Tanka($row['元仕入単価']),
                                 'data-master'                        => Tjf210Define::toData_Tanka($row['本部マスタ単価']),
                                 'data-soubahin'                      => ($row['相場品区分'] > 0),
                                 'data-honbu-baika-old-kigyo'         => Tjf210Define::toData_Tanka($row['企業本部旧売価']),
                                 'data-honbu-baika-new-kigyo'         => Tjf210Define::toData_Tanka($row['企業本部新売価']),
                                 'data-honbu-baika-old-gyosha'        => Tjf210Define::toData_Tanka($row['業者本部旧売価']),
                                 'data-honbu-baika-new-gyosha'        => Tjf210Define::toData_Tanka($row['業者本部新売価']),
                                 'data-honbu-baika-old-kigyo-before'  => Tjf210Define::toData_Tanka($row['企業前回本部旧売価']),
                                 'data-honbu-baika-new-kigyo-before'  => Tjf210Define::toData_Tanka($row['企業前回本部新売価']),
                                 'data-honbu-baika-old-gyosha-before' => Tjf210Define::toData_Tanka($row['業者前回本部旧売価']),
                                 'data-honbu-baika-new-gyosha-before' => Tjf210Define::toData_Tanka($row['業者前回本部新売価']),
                                 'data-row-index'                     => $key,
                                ]); ?>
                        <?php endif; ?>
                        <?php if (Tjf210Define::showTankaLabel($row)): ?>
                            <?php
                            if ($requestData['toggleModifyTanka']) {
                                $labelClasses = 'display-none';
                            } else {
                                $labelClasses = '';
                            }
                            ?>
                            <span id="labelTanka_<?= h($key) ?>" class="<?= $labelClasses ?>">
                                <?= Tjf210Define::format_Tanka($row['仕入単価']) ?>
                            </span>
                        <?php endif; ?>
                    </td>
                    <td class="tanka">
                        <!--マスタ単価-->
                        <span><?= Tjf210Define::format_Tanka($row['本部マスタ単価']) ?></span>
                    </td>
                    <td class="kingaku">
                        <!--金額-->
                        <span id="kingaku_<?= $key ?>"><?= Tjf210Define::format_Kingaku($row['仕入金額']) ?></span>
                    </td>
                    <?php if ($meisaiHeaderData['店舗単価表示有無']): ?>
                        <td class="tanka-input">
                            <?php if ($row['店舗単価表示可否']): ?>
                                <!--店舗単価-->
                                <?php if (Tjf210Define::isEditable($row)): ?>
                                    <?php
                                    if (Tjf210Define::showTankaLabel($row)) {
                                        if ($requestData['toggleModifyTanka']) {
                                            $tankaClasses = 'numeric-10 tenpo-tanka';
                                        } else {
                                            $tankaClasses = 'numeric-10 tenpo-tanka display-none';
                                        }
                                    } else {
                                        $tankaClasses = 'numeric-10 tenpo-tanka';
                                    }
                                    ?>
                                    <?= $this->AspitFood->text('tenpoTanka_' . $key, 10,
                                        ['class'                                => $tankaClasses,
                                         'val'                                  => Tjf210Define::toData_Tanka($row['店舗仕入単価']),
                                         'data-default'                         => Tjf210Define::toData_Tanka($row['元店舗仕入単価']),
                                         'data-master'                          => Tjf210Define::toData_Tanka($row['店舗マスタ単価']),
                                         'data-soubahin'                        => ($row['相場品区分'] > 0),
                                         'data-tenpo-tanka-kubun-old-kigyo'     => $row['企業店舗旧単価適用区分'],
                                         'data-tenpo-tanka-kubun-new-kigyo'     => $row['企業店舗新単価適用区分'],
                                         'data-tenpo-tanka-kubun-old-gyosha'    => $row['業者店舗旧単価適用区分'],
                                         'data-tenpo-tanka-kubun-new-gyosha'    => $row['業者店舗新単価適用区分'],
                                         'data-tenpo-baika-old-kigyo'           => Tjf210Define::toData_Tanka($row['企業店舗旧売価']),
                                         'data-tenpo-baika-new-kigyo'           => Tjf210Define::toData_Tanka($row['企業店舗新売価']),
                                         'data-tenpo-baika-old-gyosha'          => Tjf210Define::toData_Tanka($row['業者店舗旧売価']),
                                         'data-tenpo-baika-new-gyosha'          => Tjf210Define::toData_Tanka($row['業者店舗新売価']),
                                         'data-tenpo-baika-old-kigyo-before'    => Tjf210Define::toData_Tanka($row['企業前回店舗旧売価']),
                                         'data-tenpo-baika-new-kigyo-before'    => Tjf210Define::toData_Tanka($row['企業前回店舗新売価']),
                                         'data-tenpo-baika-old-gyosha-before'   => Tjf210Define::toData_Tanka($row['業者前回店舗旧売価']),
                                         'data-tenpo-baika-new-gyosha-before'   => Tjf210Define::toData_Tanka($row['業者前回店舗新売価']),
                                         'data-use-vm-tanka'                    => $row['VM単価の使用判断'],
                                         'data-up-rate'                         => $row['UP率'],
                                         'data-up-kingaku'                      => $row['UP額'],
                                         'data-hasu-method'                     => $row['端数処理方法'],
                                         'data-hasu-digit'                      => $row['端数桁数'],
                                         'data-tenpo-baika-for-calculate'       => $row['店舗売価_本部単価連動用'],
                                         'data-tenpo-tanka-kubun-for-calculate' => $row['店舗単価適用区分_本部単価連動用'],
                                         'data-row-index'                       => $key,
                                        ]); ?>
                                <?php endif; ?>
                                <?php if (Tjf210Define::showTankaLabel($row)): ?>
                                    <?php
                                    if ($requestData['toggleModifyTanka']) {
                                        $labelClasses = 'display-none';
                                    } else {
                                        $labelClasses = '';
                                    }
                                    ?>
                                    <span id="labelTenpoTanka_<?= h($key) ?>" class="<?= $labelClasses ?>">
                                        <?= Tjf210Define::format_Tanka($row['店舗仕入単価']) ?>
                                    </span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td class="tanka">
                            <?php if ($row['店舗単価表示可否']): ?>
                                <!--マスタ店舗単価-->
                                <span><?= Tjf210Define::format_Tanka($row['店舗マスタ単価']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="kingaku">
                            <?php if ($row['店舗単価表示可否']): ?>
                                <!--店舗金額-->
                                <span id="tenpoKingaku_<?= $key ?>"><?= Tjf210Define::format_Kingaku($row['店舗仕入金額']) ?></span>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                    <td class="irisu">
                        <!--入数-->
                        <span><?= Tjf210Define::format_Irisu($row['発注入数']) ?></span>
                    </td>
                    <td class="diff">
                        <!--マスタとの単価差異-->
                        <span id="diff_<?= $key ?>"><?= h($row['マスタ単価差異']) ?></span>
                    </td>
                    <td class="text<?= ($row['伝票明細入力対象区分'] === DenpyoMeisaiInputTargetKubun::REQUIRED && $row['明細備考'] === '' ? ' table-cell-error' : '') ?>">
                        <!--明細備考-->
                        <?php if (Tjf210Define::isEditableRemarks($row)): ?>
                            <?= $this->AspitFood->text('remarks_' . $key, 20,
                                ['class'          => 'width-full remarks',
                                 'val'            => $row['明細備考'],
                                 'data-required'  => ($row['伝票明細入力対象区分'] === DenpyoMeisaiInputTargetKubun::REQUIRED ? 1 : 0),
                                 'data-row-index' => $key,
                                ]); ?>
                        <?php else: ?>
                            <span><?= h($row['明細備考']) ?></span>
                        <?php endif; ?>
                    </td>
                    <?php if ($showSummary): ?>
                        <td class="text">
                            <!--摘要名称-->
                            <span><?= h($row['摘要名称']) ?></span>
                        </td>
                        <td class="text">
                            <!--摘要文言-->
                            <span><?= h($row['摘要文言']) ?></span>
                        </td>
                    <?php endif; ?>
                    <td class="button">
                        <!--ボタン-->
                        <?php if ($row['新規区分']): ?>
                            <div class="text-button action-button action-delete-row"
                                 data-row-index="<?= h($key) ?>"
                                 data-moto-row-index="<?= h($motoRowIndex) ?>">
                                行削除
                            </div>
                        <?php elseif (Tjf210Define::enableHenpin($row)): ?>
                            <div class="text-button action-button action-add-henpin<?= ($row['返品追加有無'] ? ' display-none' : '') ?>"
                                 id="actionAddHenpin_<?= h($key) ?>"
                                 data-henpin="1"
                                 data-row-index="<?= h($key) ?>"
                                 data-work-row-number="<?= h($row['ワーク行番号']) ?>"
                                 data-tenpo-code="<?= h($row['店舗CD']) ?>"
                                 data-tenpo-bumon-name="<?= h($row['店舗部門名称']) ?>"
                                 data-bumon-name="<?= h($row['部門名称']) ?>"
                                 data-shokuzai-code="<?= h($row['業者食材CD']) ?>"
                                 data-shokuzai-name="<?= h($row['業者食材名称']) ?>"
                                 data-nouhin-date="<?= date_create($row['納品日'])->format('m/d') ?>"
                                 data-hacchu-unit-name="<?= h($row['発注単位名称']) ?>"
                                 data-tanka-unit-name="<?= h($row['単価単位名称']) ?>"
                                 data-soubahin-kubun="<?= h($row['相場品区分']) ?>"
                                 data-irisu="<?= Tjf210Define::toData_Irisu($row['発注入数']) ?>"
                                 data-denpyo-meisai-input-target-kubun="<?= h($row['伝票明細入力対象区分']) ?>"
                                 data-honbu-tanka="<?= Tjf210Define::toData_Tanka($row['本部マスタ単価']) ?>"
                                 data-tenpo-tanka="<?= Tjf210Define::toData_Tanka($row['店舗マスタ単価']) ?>"
                                 data-enabled-tenpo-tanka="<?= $row['店舗単価表示可否']; ?>"
                                 data-honbu-baika-old-kigyo="<?= Tjf210Define::toData_Tanka($row['企業本部旧売価']); ?>"
                                 data-honbu-baika-new-kigyo="<?= Tjf210Define::toData_Tanka($row['企業本部新売価']); ?>"
                                 data-honbu-baika-old-gyosha="<?= Tjf210Define::toData_Tanka($row['業者本部旧売価']); ?>"
                                 data-honbu-baika-new-gyosha="<?= Tjf210Define::toData_Tanka($row['業者本部新売価']); ?>"
                                 data-honbu-baika-old-kigyo-before="<?= Tjf210Define::toData_Tanka($row['企業前回本部旧売価']); ?>"
                                 data-honbu-baika-new-kigyo-before="<?= Tjf210Define::toData_Tanka($row['企業前回本部新売価']); ?>"
                                 data-honbu-baika-old-gyosha-before="<?= Tjf210Define::toData_Tanka($row['業者前回本部旧売価']); ?>"
                                 data-honbu-baika-new-gyosha-before="<?= Tjf210Define::toData_Tanka($row['業者前回本部新売価']); ?>"
                                 data-tenpo-tanka-kubun-old-kigyo="<?= $row['企業店舗旧単価適用区分']; ?>"
                                 data-tenpo-tanka-kubun-new-kigyo="<?= $row['企業店舗新単価適用区分']; ?>"
                                 data-tenpo-tanka-kubun-old-gyosha="<?= $row['業者店舗旧単価適用区分']; ?>"
                                 data-tenpo-tanka-kubun-new-gyosha="<?= $row['業者店舗新単価適用区分']; ?>"
                                 data-tenpo-baika-old-kigyo="<?= Tjf210Define::toData_Tanka($row['企業店舗旧売価']); ?>"
                                 data-tenpo-baika-new-kigyo="<?= Tjf210Define::toData_Tanka($row['企業店舗新売価']); ?>"
                                 data-tenpo-baika-old-gyosha="<?= Tjf210Define::toData_Tanka($row['業者店舗旧売価']); ?>"
                                 data-tenpo-baika-new-gyosha="<?= Tjf210Define::toData_Tanka($row['業者店舗新売価']); ?>"
                                 data-tenpo-baika-old-kigyo-before="<?= Tjf210Define::toData_Tanka($row['企業前回店舗旧売価']); ?>"
                                 data-tenpo-baika-new-kigyo-before="<?= Tjf210Define::toData_Tanka($row['企業前回店舗新売価']); ?>"
                                 data-tenpo-baika-old-gyosha-before="<?= Tjf210Define::toData_Tanka($row['業者前回店舗旧売価']); ?>"
                                 data-tenpo-baika-new-gyosha-before="<?= Tjf210Define::toData_Tanka($row['業者前回店舗新売価']); ?>"
                                 data-use-vm-tanka="<?= $row['VM単価の使用判断']; ?>"
                                 data-up-rate="<?= $row['UP率']; ?>"
                                 data-up-kingaku="<?= $row['UP額']; ?>"
                                 data-hasu-method="<?= $row['端数処理方法']; ?>"
                                 data-hasu-digit="<?= $row['端数桁数']; ?>"
                                 data-tenpo-baika-for-calculate="<?= Tjf210Define::toData_Tanka($row['店舗売価_本部単価連動用']); ?>"
                                 data-tenpo-tanka-kubun-for-calculate="<?= $row['店舗単価適用区分_本部単価連動用']; ?>">
                                返品
                            </div>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <?php
    /**
     * meisaiFormに含まれる名称かどうか判定
     *
     * @param string $name 名称
     * @return bool meisaiFormに含まれる名称の場合true
     */
    $includeFormName = function (string $name) {
        $nameList = ['page', 'limit', 'aspitDummy', 'key', 'detailCount', 'toggleModifyTanka', 'addCount', 'addBefore'];
        if (in_array($name, $nameList)) {
            return true;
        }
        $prefixList = ['shukkaFixKubun_', 'henpin_', 'workRowNumber_', 'deleteFlag_', 'shukkaAmount_', 'tanka_', 'tenpoTanka_', 'remarks_', 'tenpoCode_add_', 'bumonCode_add_', 'shokuzaiCode_add_'];
        foreach ($prefixList as $prefix) {
            if (strpos($name, $prefix) === 0) {
                return true;
            }
        }
        return false;
    };
    ?>
    <?php foreach ($requestData as $name => $value): ?>
        <?php if (!$includeFormName($name)): ?>
            <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>
    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->hidden('addCount', ['val' => $requestData['addCount']]); ?>
    <input type="hidden" name="addBefore" value="<?= h($requestData['addCount']) ?>"/>
    <?= $this->AspitFood->formEnd(); ?>

    <div id="loadMeisaiFooterArea_1">
        <div id="paginationArea_loadMeisai_bottom" class="flexbox-space-between">
            <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_bottom_', 'ページ内'); ?>
        </div>
    </div>
    <div id="loadMeisaiFooterArea_2">
        <div id="colorSampleArea_bottom" class="meisai-description flexbox-flex-start">
            <div>
                <div class="color-sample shukka-yet"></div>
                <span class="color-description">：未出荷</span>
            </div>
            <div>
                <div class="color-sample shukka-done"></div>
                <span class="color-description">：出荷確定済</span>
            </div>
            <div>
                <div class="color-sample new-added"></div>
                <span class="color-description">：新規追加食材</span>
            </div>
        </div>
    </div>
<?php endif; ?>
<input type="hidden" id="existsBumon" value="<?= ($meisaiHeaderData['部門有無'] ? 1 : 0) ?>"/>
<input type="hidden" id="showTenpoTanka" value="<?= ($meisaiHeaderData['店舗単価表示有無'] ? 1 : 0) ?>"/>
<input type="hidden" id="showSummary" value="<?= ($showSummary ? 1 : 0) ?>"/>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

