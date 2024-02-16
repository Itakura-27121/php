<?php
//インポート
use App\Common\Enum\Food\Master\TankaKubun;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Master\Item\Tmf212Define;
use App\View\AspitFoodView;

/**
 * 「店舗毎単価設定（仕入先食材マスタ）」の明細画面（確認用）のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var bool          $isUpdateMode
 * @var bool          $isInputPhase
 * @var PagingItem    $pagingData
 * @version  Rev 23.6.20  V2A9-488 トーホー様買掛システム（1次フェーズ） 新規作成 by 川村
 * @version  Rev 24.2.6   V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 川村
 */

// 更新モードかつメーカー仕入先モジュールの場合、「帳合先名」を表示
$isShowChoai = $isUpdateMode && !$requestData['isChoai'];

// 更新の場合、colspan='2'
$colspan = $isUpdateMode ? 2 : 1;
$groupColspan = ($isUpdateMode ? 12 : 8) - ($isShowChoai ? 0 : 1);
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="headerArea_loadMeisai" class="flexbox-flex-start">
        <div id="paginationArea_loadMeisai" class="flexbox-space-between">
            <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_'); ?>
        </div>
        <div id="cellInformationArea_loadMeisai">
            <label class="shokuzai-cell-delete"></label>
            <span>：&nbsp;&nbsp;単価設定が存在しない店舗</span>
            <?php if ($isUpdateMode): ?>
                <label class="shokuzai-cell-default"></label>
                <span>：&nbsp;&nbsp;登録先企業での設定情報</span>
                <label class="shokuzai-cell-changed"></label>
                <span>：&nbsp;&nbsp;企業と設定内容が異なる項目</span>
            <?php endif; ?>
        </div>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai">
            <thead>
            <tr>
                <td class="td-setting" rowspan="2">設定</td>
                <td class="td-tenpo-code" rowspan="2">店舗コード</td>
                <td class="td-tenpo-name" rowspan="2">店舗名</td>
                <?php if ($isShowChoai): ?>
                    <td class="td-choai-name" rowspan="2">帳合先名</td>
                <?php endif; ?>
                <td class="td-date" colspan="<?= h($colspan) ?>">適用開始日</td>
                <td class="td-tanka" colspan="<?= h($colspan) ?>">本部単価</td>
                <td class="td-date" colspan="<?= h($colspan) ?>" rowspan="2">新単価開始日</td>
                <td class="td-tanka" colspan="<?= h($colspan) ?>">本部新単価</td>
            </tr>
            <tr>
                <td class="td-date" colspan="<?= h($colspan) ?>">適用終了日</td>
                <td class="td-tanka" colspan="<?= h($colspan) ?>">店舗単価</td>
                <td class="td-tanka" colspan="<?= h($colspan) ?>">店舗新単価</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $groupList): ?>
                <?php
                // グループヘッダタイトル
                $groupContents = $groupList['text'] ?: '';
                ?>
                <?php foreach ($groupList['list'] as $key => $row): ?>
                    <?php
                    $rowPrefix = $row['行番号'];
                    $isEnabledRow = Tmf212Define::isEnabledRow($row['設定区分']);
                    $isEditableRow = Tmf212Define::isEditableRow($row['設定区分']);
                    //企業情報が未設定の場合、企業情報を空欄にしたり業者情報との差異判定をする
                    $isExistsKigyo = $isUpdateMode && $row['企業適用開始日'] !== '';
                    //新単価開始日が未設定の場合、新単価を空欄にする
                    $isEnabledGNewTanka = $row['業者新単価開始日'] !== '' && $row['業者新単価開始日'] !== '9999/99/99';
                    $isEnabledKNewTanka = $row['企業新単価開始日'] !== '' && $row['企業新単価開始日'] !== '9999/99/99';
                    ?>
                    <?php if ($groupContents > ''): ?>
                        <tr class="row-group">
                            <td colspan="<?= h($groupColspan) ?>"><?= h($groupContents) ?></td>
                        </tr>
                    <?php endif; ?>
                    <?php /* load_meisai と構成を合わせる */ ?>
                    <tr class="row-disabled shokuzai-cell-delete <?= h($isEnabledRow ? 'display-none' : '') ?>">
                        <td class="td-setting" rowspan="2">
                            <?php if ($isEditableRow): ?>
                                無
                            <?php endif; ?>
                        </td>
                        <td class="td-tenpo-code" rowspan="2">
                            <span><?= h($row['店舗CD']) ?></span>
                        </td>
                        <td class="td-tenpo-name" rowspan="2">
                            <span><?= h($row['店舗名']) ?></span>
                        </td>
                        <?php if ($isShowChoai): ?>
                            <td class="td-choai-name" rowspan="2">
                                <span><?= h($row['帳合先名']) ?></span>
                            </td>
                        <?php endif; ?>
                        <td class="td-date-confirm"></td>
                        <?php if ($isUpdateMode): ?>
                            <td class="td-date-confirm shokuzai-cell-default"></td>
                        <?php endif; ?>
                        <td class="td-tanka-confirm"></td>
                        <?php if ($isUpdateMode): ?>
                            <td class="td-tanka-confirm shokuzai-cell-default"></td>
                        <?php endif; ?>
                        <td class="td-date-confirm" rowspan="2"></td>
                        <?php if ($isUpdateMode): ?>
                            <td class="td-date-confirm shokuzai-cell-default" rowspan="2"></td>
                        <?php endif; ?>
                        <td class="td-tanka-confirm"></td>
                        <?php if ($isUpdateMode): ?>
                            <td class="td-tanka-confirm shokuzai-cell-default"></td>
                        <?php endif; ?>
                    </tr>
                    <tr class="row-disabled shokuzai-cell-delete <?= h($isEnabledRow ? 'display-none' : '') ?>">
                        <td class="td-date-confirm"></td>
                        <?php if ($isUpdateMode): ?>
                            <td class="td-date-confirm shokuzai-cell-default"></td>
                        <?php endif; ?>
                        <td class="td-tanka-confirm"></td>
                        <?php if ($isUpdateMode): ?>
                            <td class="td-tanka-confirm shokuzai-cell-default"></td>
                        <?php endif; ?>
                        <td class="td-tanka-confirm"></td>
                        <?php if ($isUpdateMode): ?>
                            <td class="td-tanka-confirm shokuzai-cell-default"></td>
                        <?php endif; ?>
                    </tr>
                    <tr class="row-enabled <?= h($isEnabledRow ? '' : 'display-none') ?>">
                        <td class="td-setting" rowspan="2">
                            <?php if ($isEditableRow): ?>
                                有
                            <?php endif; ?>
                            <input type="hidden" class="row-prefix" value="<?= h($rowPrefix) ?>"/>
                        </td>
                        <td class="td-tenpo-code" rowspan="2">
                            <span><?= h($row['店舗CD']) ?></span>
                        </td>
                        <td class="td-tenpo-name" rowspan="2">
                            <span><?= h($row['店舗名']) ?></span>
                        </td>
                        <?php if ($isShowChoai): ?>
                            <td class="td-choai-name" rowspan="2">
                                <span><?= h($row['帳合先名']) ?></span>
                            </td>
                        <?php endif; ?>
                        <td class="td-date-confirm <?= h(Tmf212Define::getClassShokuzaiCellChanged($row['業者適用開始日'] !== $row['企業適用開始日'], $isExistsKigyo)) ?>">
                            <span><?= h(Tmf212Define::getFormatDate($row['業者適用開始日'], DateTimeUtility::DATE_JP)) ?></span>
                        </td>
                        <?php if ($isUpdateMode): ?>
                            <td class="td-date-confirm shokuzai-cell-default">
                                <?php if ($isExistsKigyo): ?>
                                    <span><?= h(Tmf212Define::getFormatDate($row['企業適用開始日'], DateTimeUtility::DATE_JP)) ?></span>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                        <td class="td-tanka-confirm <?= h(Tmf212Define::getClassShokuzaiCellChanged($row['業者本部旧売価'] !== $row['企業本部旧売価'], $isExistsKigyo)) ?>">
                            <span><?= h(Tmf212Define::getFormatTanka($row['業者本部旧売価'], true)) ?></span>
                            <input type="hidden" id="honbuTanka_<?= h($rowPrefix) ?>" value="<?= h($row['業者本部旧売価']) ?>"/>
                        </td>
                        <?php if ($isUpdateMode): ?>
                            <td class="td-tanka-confirm shokuzai-cell-default">
                                <?php if ($isExistsKigyo): ?>
                                    <span><?= h(Tmf212Define::getFormatTanka($row['企業本部旧売価'], true)) ?></span>
                                    <input type="hidden" id="kigyoHonbuTanka_<?= h($rowPrefix) ?>" value="<?= h($row['企業本部旧売価']) ?>"/>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                        <td class="td-date-confirm <?= h(Tmf212Define::getClassShokuzaiCellChanged($row['業者新単価開始日'] !== $row['企業新単価開始日'], $isExistsKigyo)) ?>"
                            rowspan="2">
                            <span><?= h(Tmf212Define::getFormatDate($row['業者新単価開始日'], DateTimeUtility::DATE_JP)) ?></span>
                        </td>
                        <?php if ($isUpdateMode): ?>
                            <td class="td-date-confirm shokuzai-cell-default" rowspan="2">
                                <?php if ($isExistsKigyo): ?>
                                    <span><?= h(Tmf212Define::getFormatDate($row['企業新単価開始日'], DateTimeUtility::DATE_JP)) ?></span>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                        <td class="td-tanka-confirm <?= h(Tmf212Define::getClassShokuzaiCellChanged($row['業者本部新売価'] !== $row['企業本部新売価'], $isExistsKigyo)) ?>">
                            <?php if ($isEnabledGNewTanka): ?>
                                <span><?= h(Tmf212Define::getFormatTanka($row['業者本部新売価'], true)) ?></span>
                                <input type="hidden" id="newHonbuTanka_<?= h($rowPrefix) ?>" value="<?= h($row['業者本部新売価']) ?>"/>
                            <?php endif; ?>
                        </td>
                        <?php if ($isUpdateMode): ?>
                            <td class="td-tanka-confirm shokuzai-cell-default">
                                <?php if ($isExistsKigyo && $isEnabledKNewTanka): ?>
                                    <span><?= h(Tmf212Define::getFormatTanka($row['企業本部新売価'], true)) ?></span>
                                    <input type="hidden" id="kigyoNewHonbuTanka_<?= h($rowPrefix) ?>" value="<?= h($row['企業本部新売価']) ?>"/>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                    <tr class="row-enabled <?= h($isEnabledRow ? '' : 'display-none') ?>">
                        <td class="td-date-confirm <?= h(Tmf212Define::getClassShokuzaiCellChanged($row['業者適用終了日'] !== $row['企業適用終了日'], $isExistsKigyo)) ?>">
                            <span><?= h(Tmf212Define::getFormatDate($row['業者適用終了日'], DateTimeUtility::DATE_JP)) ?></span>
                        </td>
                        <?php if ($isUpdateMode): ?>
                            <td class="td-date-confirm shokuzai-cell-default">
                                <?php if ($isExistsKigyo): ?>
                                    <span><?= h(Tmf212Define::getFormatDate($row['企業適用終了日'], DateTimeUtility::DATE_JP)) ?></span>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                        <td class="td-tanka-confirm <?= h(Tmf212Define::getClassShokuzaiCellChanged([$row['業者店舗旧売価'] !== $row['企業店舗旧売価'], $row['業者店舗旧単価適用区分'] !== $row['企業店舗旧単価適用区分']], $isExistsKigyo)) ?>">
                            <div>
                                <span><?= h(Tmf212Define::getFormatTanka($row['業者店舗旧売価'], true)) ?></span>
                                <input type="hidden" id="tenpoTanka_<?= h($rowPrefix) ?>" value="<?= h($row['業者店舗旧売価']) ?>"/>
                                <span id="calcTenpoTanka_<?= h($rowPrefix) ?>"></span>
                            </div>
                            <span>（<?= h(TankaKubun::getList()[$row['業者店舗旧単価適用区分']]) ?>）</span>
                            <input type="hidden" id="tenpoTankaKubun_<?= h($rowPrefix) ?>" value="<?= h($row['業者店舗旧単価適用区分']) ?>"/>
                        </td>
                        <?php if ($isUpdateMode): ?>
                            <td class="td-tanka-confirm shokuzai-cell-default">
                                <?php if ($isExistsKigyo): ?>
                                    <div>
                                        <span><?= h(Tmf212Define::getFormatTanka($row['企業店舗旧売価'], true)) ?></span>
                                        <input type="hidden" id="kigyoTenpoTanka_<?= h($rowPrefix) ?>" value="<?= h($row['企業店舗旧売価']) ?>"/>
                                        <span id="calcKigyoTenpoTanka_<?= h($rowPrefix) ?>"></span>
                                    </div>
                                    <span>（<?= h(TankaKubun::getList()[$row['企業店舗旧単価適用区分']]) ?>）</span>
                                    <input type="hidden" id="kigyoTenpoTankaKubun_<?= h($rowPrefix) ?>"
                                           value="<?= h($row['企業店舗旧単価適用区分']) ?>"/>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                        <td class="td-tanka-confirm <?= h(Tmf212Define::getClassShokuzaiCellChanged([$row['業者店舗新売価'] !== $row['企業店舗新売価'], $row['業者店舗新単価適用区分'] !== $row['企業店舗新単価適用区分']], $isExistsKigyo)) ?>">
                            <?php if ($isEnabledGNewTanka): ?>
                                <div>
                                    <span><?= h(Tmf212Define::getFormatTanka($row['業者店舗新売価'], true)) ?></span>
                                    <input type="hidden" id="newTenpoTanka_<?= h($rowPrefix) ?>" value="<?= h($row['業者店舗新売価']) ?>"/>
                                    <span id="calcNewTenpoTanka_<?= h($rowPrefix) ?>"></span>
                                </div>
                                <span>（<?= h(TankaKubun::getList()[$row['業者店舗新単価適用区分']]) ?>）</span>
                                <input type="hidden" id="newTenpoTankaKubun_<?= h($rowPrefix) ?>" value="<?= h($row['業者店舗新単価適用区分']) ?>"/>
                            <?php endif; ?>
                        </td>
                        <?php if ($isUpdateMode): ?>
                            <td class="td-tanka-confirm shokuzai-cell-default">
                                <?php if ($isExistsKigyo && $isEnabledKNewTanka): ?>
                                    <div>
                                        <span><?= h(Tmf212Define::getFormatTanka($row['企業店舗新売価'], true)) ?></span>
                                        <input type="hidden" id="kigyoNewTenpoTanka_<?= h($rowPrefix) ?>" value="<?= h($row['企業店舗新売価']) ?>"/>
                                        <span id="calcKigyoNewTenpoTanka_<?= h($rowPrefix) ?>"></span>
                                    </div>
                                    <span>（<?= h(TankaKubun::getList()[$row['企業店舗新単価適用区分']]) ?>）</span>
                                    <input type="hidden" id="kigyoNewTenpoTankaKubun_<?= h($rowPrefix) ?>"
                                           value="<?= h($row['企業店舗新単価適用区分']) ?>"/>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                    <?php
                    $groupContents = '';
                    ?>
                <?php endforeach; ?>
                <?php
                $groupContents = '';
                ?>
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
        $nameList = ['page', 'limit', 'aspitDummy'];
        if (in_array($name, $nameList)) {
            return true;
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

    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

