<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\Controller\Food\Kintai\Dao\Tbr040Dao;
use App\Controller\Food\Kintai\Tbr040Controller;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $meisaiFormData
 * @var array         $kintaiTotalDataList
 * @var array         $searchData
 * @var array         $newPageKeyList
 * @var array         $meisaiDataList
 * @var array         $meisaiOuenDataList
 * @var array         $kintaiTotalDataTotal
 * @var array         $meisaiDataListTotal
 * @var array         $meisaiOuenDataListTotal
 * @var string        $newPageKey
 * @var string        $kintaiShiftAppUseFlag
 * @version  Rev 20.1.30  No.19_017 警告機能追加(s-939、s-1006)  警告者一覧への遷移と戻り処理追加 by 力久
 * @version  Rev 22.7.5   V2A9-285 勤怠集計表（従業員）における所属店舗表示の仕様変更 by 大隈
 * @version  Rev 24.12.4  V2A9-454 勤怠申請時の通知・表示機能追加（s-1205） by 堺
 */
?>

<?php if ($kintaiTotalDataList): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="detailArea_loadMeisai">
        <div id="headerArea" class="base-color-border">
            <table class="search-info">
                <tr>
                    <td>対象期間：</td>
                    <td><span><?= h($searchData['対象期間']) ?></span></td>
                </tr>
                <tr>
                    <?php if ($meisaiFormData['fcMode'] === FcMode::FC_SEE || $meisaiFormData['fcMode'] === FcMode::FC_SER): ?>
                        <?php if ($meisaiFormData['fcMode'] === FcMode::FC_SEE): ?>
                            <td>企業(R)：</td>
                        <?php else: ?>
                            <td>企業(E)：</td>
                        <?php endif; ?>
                        <?php if ($kintaiTotalDataList[0]['企業名称R'] === ''): ?>
                            <td>(自企業)</td>
                            <?= $this->AspitFood->hidden('hidKigyoName', ['val' => '(自企業)']); ?>
                        <?php else: ?>
                            <td><?= h(explode(':', $kintaiTotalDataList[0]['企業名称R'])[1]) ?></td>
                            <?= $this->AspitFood->hidden('hidKigyoName', ['val' => h($meisaiFormData['kigyoName'])]); ?>
                        <?php endif; ?>
                    <?php else: ?>
                        <td></td>
                        <td></td>
                    <?php endif; ?>
                    <td>表示対象：</td>
                    <td><span><?= h($searchData['表示対象データ']) ?></span></td>
                </tr>
                <tr>
                    <td class="item-name">店舗名：</td>
                    <td class="item">
                        <span><?= h($kintaiTotalDataList[0]['店舗CD']) . ' ' . h($kintaiTotalDataList[0]['店舗名称']) ?></span>
                    </td>
                    <td class="item-name">交通費：</td>
                    <td class="item"><span><?= h($searchData['交通費表示']) ?></span></td>
                    <?= $this->AspitFood->hidden('hidTenpoName', ['val' => h($kintaiTotalDataList[0]['店舗名称'])]); ?>
                </tr>
                <?php if ($meisaiFormData['sortList'] >= Tbr040Dao::SORT_TENPO_BUSHO_SHAIN_KUBUN): ?>
                    <tr>
                        <td>部署名：</td>
                        <td><?= h($kintaiTotalDataList[0]['部署CD']) . ' ' . h($kintaiTotalDataList[0]['部署名称']) ?></td>
                        <?= $this->AspitFood->hidden('hidBushoName', ['val' => h($kintaiTotalDataList[0]['部署名称'])]); ?>
                        <td>ｶｳﾝﾄ金額：</td>
                        <td><span><?= h($searchData['カウント金額']) ?></span></td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td></td>
                        <td></td>
                        <td>ｶｳﾝﾄ金額：</td>
                        <td><span><?= h($searchData['カウント金額']) ?></span></td>
                    </tr>
                <?php endif; ?>
                <?php if ($meisaiFormData['sortList'] >= Tbr040Dao::SORT_TENPO_BUSHO_KANRI_SHAIN_KUBUN): ?>
                    <tr>
                        <td>区分名：</td>
                        <td><?= h($kintaiTotalDataList[0]['管理区分']) . ' ' ?><?= (h($kintaiTotalDataList[0]['管理区分名称']) === '') ? '未設定' : h($kintaiTotalDataList[0]['管理区分名称']) ?></td>
                        <?= $this->AspitFood->hidden('hidKanriKubunName', ['val' => (h($kintaiTotalDataList[0]['管理区分名称']) === '') ? '未設定' : h($kintaiTotalDataList[0]['管理区分名称'])]); ?>
                        <?php if ($searchData['人件費累計金額'] !== '指定なし'): ?>
                            <td>人件費累計金額：</td>
                            <td><?= h($searchData['人件費累計金額']) ?></span></td>
                        <?php endif; ?>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td></td>
                        <td></td>
                        <?php if ($searchData['人件費累計金額'] !== '指定なし'): ?>
                            <td>人件費累計金額：</td>
                            <td><?= h($searchData['人件費累計金額']) ?></span></td>
                        <?php endif; ?>
                    </tr>
                <?php endif; ?>
                <tr>
                    <td>改頁：</td>
                    <td colspan="3">
                        <?= $this->AspitFood->select('newPageUnit', $newPageKeyList, ['class' => 'width-full', 'val' => $newPageKey]); ?>
                    </td>
                </tr>
            </table>
        </div>
        <div class="link-to-TBR020">
            <div id="linkToTBR020" class="reset-criteria-button text-button">
                勤怠一覧表
            </div>
        </div>
        <div class="flexbox-space-between">
            <div>
                <div class="flexbox-space-between">
                    <div>
                        <?php if (count($newPageKeyList) > 1): ?>
                            <div id="allDataOutput" class="reset-criteria-button text-button output-button">
                                全データ出力
                            </div>
                        <?php endif; ?>
                    </div>
                    <div>
                        <div id="selectDataOutput" class="reset-criteria-button text-button output-button">
                            選択データ出力
                        </div>
                    </div>
                    <div>
                        <?php if ($meisaiFormData['showPagePrev']): ?>
                            <div id="pagePrev" class="pagination-button text-button"><span
                                        class="pagination-symbol-prev"></span></div>
                        <?php endif; ?>
                    </div>
                    <div>
                        <?php if ($meisaiFormData['showPageNext']): ?>
                            <div id="pageNext" class="pagination-button text-button"><span
                                        class="pagination-symbol-next"></span></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div></div>
        </div>
        <div class="message-area">
            <br><span><?= h($kintaiTotalDataList[0]['ｶｳﾝﾄ交通費表示文言']) ?></span>
            <br><span>※深夜時間外は深夜時間、時間外の内数です <?= h($kintaiTotalDataList[0]['人件費累計期間文言']) ?></span>
            <br><span><?= h($kintaiTotalDataList[0]['応援人件費文言']) ?></span>
            <br><span><?= h($kintaiTotalDataList[0]['応援日数文言']) ?></span>
            <br><span>※*：警告設定がある従業員です</span>
        </div>
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td rowspan="2" nowrap style="height: 65px;">従業員<br>コード</td>
                <td rowspan="2" nowrap>氏名</td>
                <td rowspan="2" nowrap>所属<br>店舗名</td>
                <td rowspan="2" nowrap>区<br>分</td>
                <td rowspan="2" nowrap>実労働<br>時間</td>
                <td rowspan="2" nowrap>
                    <div id="showAllItem" class="reset-criteria-button text-button">
                        全項目表示
                    </div>
                </td>
                <?php for ($i = 1; $i <= (int)$kintaiTotalDataList[0]['単価時間帯使用数']; $i++): ?>
                    <td class="show-item tanka<?= h($i) ?>" colspan="2" nowrap>
                        <table class="noDisplayButton-table tanka-name">
                            <thead>
                            <tr>
                                <td nowrap>
                                    <?= h($kintaiTotalDataList[0]['単価時間帯' . $i . '名称']) ?>
                                </td>
                                <td class="noDisplayButton-area" nowrap>
                                    <div id="tanka<?= h($i) ?>" class="text-button noDisplayButton hide-item">
                                        ×
                                    </div>
                                </td>
                            </tr>
                            </thead>
                        </table>
                    </td>
                <?php endfor; ?>
                <td class="show-item earlyShift" rowspan="2" nowrap>
                    <table class="noDisplayButton-table">
                        <thead>
                        <tr>
                            <td class="noDisplayButton-area" nowrap>
                                <div id="earlyShift" class="text-button noDisplayButton hide-item">
                                    ×
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                早出
                            </td>
                        </tr>
                        </thead>
                    </table>
                </td>
                <td class="show-item overtime" rowspan="2" nowrap>
                    <table class="noDisplayButton-table">
                        <thead>
                        <tr>
                            <td class="noDisplayButton-area" nowrap>
                                <div id="overtime" class="text-button noDisplayButton hide-item">
                                    ×
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                時間外
                            </td>
                        </tr>
                        </thead>
                    </table>
                </td>
                <td class="show-item nightShift" rowspan="2" nowrap>
                    <table class="noDisplayButton-table">
                        <thead>
                        <tr>
                            <td class="noDisplayButton-area" nowrap>
                                <div id="nightShift" class="text-button noDisplayButton hide-item">
                                    ×
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                深夜
                            </td>
                        </tr>
                        </thead>
                    </table>
                </td>
                <td class="show-item nightShiftOvertime" rowspan="2" nowrap>
                    <table class="noDisplayButton-table">
                        <thead>
                        <tr>
                            <td class="noDisplayButton-area" nowrap>
                                <div id="nightShiftOvertime" class="text-button noDisplayButton hide-item">
                                    ×
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                深夜<br>時間外
                            </td>
                        </tr>
                        </thead>
                    </table>
                </td>
                <td class="show-item lateEarly" rowspan="2" nowrap>
                    <table class="noDisplayButton-table">
                        <thead>
                        <tr>
                            <td class="noDisplayButton-area" nowrap>
                                <div id="lateEarly" class="text-button noDisplayButton hide-item">
                                    ×
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                遅刻<br>早退
                            </td>
                        </tr>
                        </thead>
                    </table>
                </td>
                <td class="show-item dayCount" colspan="3" nowrap>
                    <table class="noDisplayButton-table">
                        <thead>
                        <tr>
                            <td>
                                日数
                            </td>
                            <td class="noDisplayButton-area" nowrap>
                                <div id="dayCount" class="text-button noDisplayButton hide-item">
                                    ×
                                </div>
                            </td>
                        </tr>
                        </thead>
                    </table>
                </td>
                <?php for ($i = 1; $i <= (int)$kintaiTotalDataList[0]['カウント使用数']; $i++): ?>
                    <td class="show-item count<?= h($i) ?>" colspan="2" nowrap>
                        <table class="noDisplayButton-table count-name">
                            <thead>
                            <tr>
                                <td nowrap>
                                    <?= h($kintaiTotalDataList[0]['ｶｳﾝﾄ' . $i . '名称']) ?>
                                </td>
                                <td class="noDisplayButton-area" nowrap>
                                    <div id="count<?= h($i) ?>" class="text-button noDisplayButton hide-item">
                                        ×
                                    </div>
                                </td>
                            </tr>
                            </thead>
                        </table>
                    </td>
                <?php endfor; ?>
                <?php if ((int)$kintaiTotalDataList[0]['カウント使用数'] > 0): ?>
                    <td class="show-item countKingakuTotal" rowspan="2" nowrap>
                        <table class="noDisplayButton-table">
                            <thead>
                            <tr>
                                <td class="noDisplayButton-area" nowrap>
                                    <div id="countKingakuTotal" class="text-button noDisplayButton hide-item">
                                        ×
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    ｶｳﾝﾄ<br>金額合計
                                </td>
                            </tr>
                            </thead>
                        </table>
                    </td>
                <?php endif; ?>
                <td class="show-item trafficCost" rowspan="2" nowrap>
                    <table class="noDisplayButton-table">
                        <thead>
                        <tr>
                            <td class="noDisplayButton-area" nowrap>
                                <div id="trafficCost" class="text-button noDisplayButton hide-item">
                                    ×
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                交通費
                            </td>
                        </tr>
                        </thead>
                    </table>
                </td>
                <td class="show-item personalCost" rowspan="2" nowrap>
                    <table class="noDisplayButton-table">
                        <thead>
                        <tr>
                            <td class="noDisplayButton-area" nowrap>
                                <div id="personalCost" class="text-button noDisplayButton hide-item">
                                    ×
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                人件費
                            </td>
                        </tr>
                        </thead>
                    </table>
                </td>
                <td class="show-item personalCostTotal" rowspan="2" nowrap>
                    <table class="noDisplayButton-table">
                        <thead>
                        <tr>
                            <td class="noDisplayButton-area" nowrap>
                                <div id="personalCostTotal" class="text-button noDisplayButton hide-item">
                                    ×
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                人件費<br>累計
                            </td>
                        </tr>
                        </thead>
                    </table>
                </td>
                <td class="show-item warning" rowspan="2" nowrap>
                    <table class="noDisplayButton-table">
                        <thead>
                        <tr>
                            <td class="noDisplayButton-area" nowrap>
                                <div id="warning" class="text-button noDisplayButton hide-item">
                                    ×
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                警告<br>設定
                            </td>
                        </tr>
                        </thead>
                    </table>
                </td>
                <?php if ($kintaiShiftAppUseFlag === Tbr040Controller::FLG_ON): ?>
                    <td class="show-item kintaiShinsei" rowspan="2" nowrap>
                        <table class="noDisplayButton-table">
                            <thead>
                            <tr>
                                <td class="noDisplayButton-area" nowrap>
                                    <div id="kintaiShinsei" class="text-button noDisplayButton hide-item">
                                        ×
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    勤怠<br>申請
                                </td>
                            </tr>
                            </thead>
                        </table>
                    </td>
                <?php endif; ?>
            </tr>
            <tr>
                <?php for ($i = 1; $i <= (int)$kintaiTotalDataList[0]['単価時間帯使用数']; $i++): ?>
                    <td class="show-item tanka<?= h($i) ?>" nowrap>時間</td>
                    <td class="show-item tanka<?= h($i) ?>" nowrap>単価</td>
                <?php endfor; ?>
                <td class="show-item dayCount" nowrap>出勤</td>
                <td class="show-item dayCount" nowrap>有休</td>
                <td class="show-item dayCount" nowrap>欠勤</td>
                <?php for ($i = 1; $i <= (int)$kintaiTotalDataList[0]['カウント使用数']; $i++): ?>
                    <td class="show-item count<?= h($i) ?>" nowrap>回数</td>
                    <td class="show-item count<?= h($i) ?>" nowrap>金額</td>
                <?php endfor; ?>
            </tr>
            </thead>
            <tbody>
            <?php if (count($meisaiDataList) > 0): ?>
                <?php $beforeShainCode = 'beforeShainCode'; ?>
                <?php $beforeShainKubun = 'beforeShainKubun'; ?>
                <?php foreach ($meisaiDataList as $key => $row): ?>
                    <tr>
                        <?php if ($beforeShainCode !== h($row['社員CD']) || $beforeShainKubun !== h($row['社員区分'])): ?>
                            <?php $beforeShainCode = h($row['社員CD']); ?>
                            <?php $beforeShainKubun = h($row['社員区分']); ?>
                            <td class="shain-code" rowspan=<?= h($row['rowSpan_社員']) ?>>
                                <span><?= h($row['表示用社員CD']) ?></span></td>
                            <td class="shain-name" nowrap rowspan=<?= h($row['rowSpan_社員']) ?>>
                                <div class="open-kintai-result-list link-text">
                                    <?= h($row['氏名']) ?>
                                    <?php /* 勤怠一覧表用 */ ?>
                                    <?= $this->AspitFood->hidden('kigyoCode', ['val' => h($row['企業CD']), 'class' => 'kintai-result-list-info']); ?>
                                    <?php if ($meisaiFormData['fcMode'] === FcMode::FC_SEE || $meisaiFormData['fcMode'] === FcMode::FC_SER): ?>
                                        <?= $this->AspitFood->hidden('kigyoName', ['val' => (h($row['企業名称R']) === '') ? '自企業' : h(explode(':', $row['企業名称R'])[1]), 'class' => 'kintai-result-list-info']); ?>
                                    <?php endif; ?>
                                    <?= $this->AspitFood->hidden('tenpoCode', ['val' => h($row['店舗CD']), 'class' => 'kintai-result-list-info']); ?>
                                    <?= $this->AspitFood->hidden('tenpoName', ['val' => h($row['店舗名称']), 'class' => 'kintai-result-list-info']); ?>
                                    <?= $this->AspitFood->hidden('shainCode', ['val' => h($row['社員CD']), 'class' => 'kintai-result-list-info']); ?>
                                    <?= $this->AspitFood->hidden('shainName', ['val' => h($row['氏名']), 'class' => 'kintai-result-list-info']); ?>
                                    <?= $this->AspitFood->hidden('displayShainCode', ['val' => h($row['表示用社員CD']), 'class' => 'kintai-result-list-info']); ?>
                                    <?= $this->AspitFood->hidden('dateMethod', ['val' => h($meisaiFormData['dateMethod']), 'class' => 'kintai-result-list-info']); ?>
                                    <?= $this->AspitFood->hidden('targetGetsudo', ['val' => h($meisaiFormData['targetGetsudo']), 'class' => 'kintai-result-list-info']); ?>
                                    <?= $this->AspitFood->hidden('targetDateFrom', ['val' => h($meisaiFormData['targetDateFrom']), 'class' => 'kintai-result-list-info']); ?>
                                    <?= $this->AspitFood->hidden('targetDateTo', ['val' => h($meisaiFormData['targetDateTo']), 'class' => 'kintai-result-list-info']); ?>
                                    <?= $this->AspitFood->hidden('fcMode', ['val' => h($meisaiFormData['fcMode']), 'class' => 'kintai-result-list-info']); ?>
                                </div>
                            </td>
                            <td class="show-item tenpoName tenpo-name" nowrap rowspan=<?= h($row['rowSpan_社員']) ?>>
                                <span><?= h($row['所属店舗名称']) ?></span>
                            </td>
                            <td class="shain-kubun" rowspan=<?= h($row['rowSpan_社員']) ?>>
                                <span><?= h($row['社員区分名']) ?></span></td>
                        <?php endif; ?>
                        <?php if (h($row['適用区分']) === Tbr040Controller::APPLY_KUBUN_BASE || h($row['適用区分']) === Tbr040Controller::APPLY_KUBUN_OUEN): ?>
                            <?php if (h($row['適用区分']) === Tbr040Controller::APPLY_KUBUN_BASE): ?>
                                <?php /*適用区分：基本*/ ?>
                                <?php $rowSpan = h($row['rowSpan_適用区分']); ?>
                            <?php else: ?>
                                <?php /*適用区分：応援*/ ?>
                                <?php $rowSpan = '1'; ?>
                            <?php endif; ?>
                            <td class="work-time" rowspan=<?= h($rowSpan) ?>>
                                <span><?= ($row['適用区分'] === Tbr040Controller::APPLY_KUBUN_OUEN) ? h($row['実労働時間応援']) : h($row['実労働時間']) ?></span>
                            </td>
                        <?php endif; ?>
                        <td class="apply-kubun"><span><?= h($row['適用区分名']) ?></span></td>
                        <?php for ($i = 1; $i <= (int)$kintaiTotalDataList[0]['単価時間帯使用数']; $i++): ?>
                            <td class="show-item tanka<?= h($i) ?> tanka">
                                <span><?= ($row['適用区分'] === Tbr040Controller::APPLY_KUBUN_OUEN) ? h($row['単価' . $i . '時間応援']) : h($row['単価' . $i . '時間']) ?></span>
                            </td>
                            <td class="show-item tanka<?= h($i) ?> tanka"><span><?= h($row['単価' . $i]) ?></span></td>
                        <?php endfor; ?>
                        <td class="show-item earlyShift shift"><span><?= h($row['早出時間']) ?></span></td>
                        <td class="show-item overtime shift"><span><?= h($row['残業時間']) ?></span></td>
                        <td class="show-item nightShift shift"><span><?= h($row['深夜時間']) ?></span></td>
                        <td class="show-item nightShiftOvertime shift"><span><?= h($row['深夜残業時間']) ?></span></td>
                        <td class="show-item lateEarly shift"><span><?= h($row['遅刻早退時間']) ?></span></td>
                        <td class="show-item dayCount day-count">
                            <span><?= ($row['適用区分'] === Tbr040Controller::APPLY_KUBUN_OUEN) ? h($row['出勤日数応援']) : h($row['出勤日数']) ?></span>
                        </td>
                        <td class="show-item dayCount day-count"><span><?= h($row['有休日数']) ?></span></td>
                        <td class="show-item dayCount day-count"><span><?= h($row['欠勤日数']) ?></span></td>
                        <?php if (h($row['適用区分']) === Tbr040Controller::APPLY_KUBUN_BASE || h($row['適用区分']) === Tbr040Controller::APPLY_KUBUN_OUEN): ?>
                            <?php for ($i = 1; $i <= (int)$kintaiTotalDataList[0]['カウント使用数']; $i++): ?>
                                <td class="show-item count<?= h($i) ?> count" rowspan=<?= h($rowSpan) ?>>
                                    <span><?= h($row['ｶｳﾝﾄ' . $i . '回数']) ?></span></td>
                                <td class="show-item count<?= h($i) ?> count" rowspan=<?= h($rowSpan) ?>>
                                    <span><?= h($row['ｶｳﾝﾄ' . $i . '金額']) ?></span></td>
                            <?php endfor; ?>
                            <?php if ((int)$kintaiTotalDataList[0]['カウント使用数'] > 0): ?>
                                <td class="show-item countKingakuTotal count-kingaku-total" rowspan=<?= h($rowSpan) ?>>
                                    <span><?= h($row['ｶｳﾝﾄ金額合計']) ?></span></td>
                            <?php endif; ?>
                            <td class="show-item trafficCost traffic-cost" rowspan=<?= h($rowSpan) ?>>
                                <span><?= h($row['交通費']) ?></span></td>
                            <td class="show-item personalCost personal-cost" rowspan=<?= h($rowSpan) ?>>
                                <span><?= ($row['適用区分'] === Tbr040Controller::APPLY_KUBUN_OUEN) ? h($row['人件費応援']) : h($row['人件費']) ?></span>
                            </td>
                            <td class="show-item personalCostTotal personal-cost-total" rowspan=<?= h($rowSpan) ?>>
                                <span><?= ($row['適用区分'] === Tbr040Controller::APPLY_KUBUN_OUEN) ? h($row['人件費累計応援']) : h($row['人件費累計']) ?></span>
                            </td>
                            <td class="show-item warning" rowspan=<?= h($rowSpan) ?>>
                                <span><?= ($row['警告設定区分'] === '1') ? '*' : '' ?></span></td>
                            <?php if ($kintaiShiftAppUseFlag === Tbr040Controller::FLG_ON): ?>
                                <td class="show-item kintaiShinsei" rowspan=<?= h($rowSpan) ?>><span><?= h($row['勤怠申請件数_表示集計用']) ?></span>
                                </td>
                            <?php endif; ?>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                <?php if ($meisaiFormData['ouen'] > '0'): ?>
                    <tr>
                        <td class="total total-label" colspan="4">小計</td>
                        <td class="total"><?= h($meisaiDataListTotal['実労働時間']) ?></td>
                        <td class="total"></td>
                        <?php for ($i = 1; $i <= (int)$kintaiTotalDataList[0]['単価時間帯使用数']; $i++): ?>
                            <td class="total show-item tanka<?= h($i) ?>"><?= h($meisaiDataListTotal['単価' . $i . '時間']) ?></td>
                            <td class="total show-item tanka<?= h($i) ?>"></td>
                        <?php endfor; ?>
                        <td class="total show-item earlyShift"><?= h($meisaiDataListTotal['早出時間']) ?></td>
                        <td class="total show-item overtime"><?= h($meisaiDataListTotal['残業時間']) ?></td>
                        <td class="total show-item nightShift"><?= h($meisaiDataListTotal['深夜時間']) ?></td>
                        <td class="total show-item nightShiftOvertime"><?= h($meisaiDataListTotal['深夜残業時間']) ?></td>
                        <td class="total show-item lateEarly"><?= h($meisaiDataListTotal['遅刻早退時間']) ?></td>
                        <td class="total show-item dayCount"><?= h($meisaiDataListTotal['出勤日数']) ?></td>
                        <td class="total show-item dayCount"><?= h($meisaiDataListTotal['有休日数']) ?></td>
                        <td class="total show-item dayCount"><?= h($meisaiDataListTotal['欠勤日数']) ?></td>
                        <?php for ($i = 1; $i <= (int)$kintaiTotalDataList[0]['カウント使用数']; $i++): ?>
                            <td class="total show-item count<?= h($i) ?>"><?= h($meisaiDataListTotal['ｶｳﾝﾄ' . $i . '回数_集計用']) ?></td>
                            <td class="total show-item count<?= h($i) ?>"><?= h($meisaiDataListTotal['ｶｳﾝﾄ' . $i . '金額_集計用']) ?></td>
                        <?php endfor; ?>
                        <?php if ((int)$kintaiTotalDataList[0]['カウント使用数'] > 0): ?>
                            <td class="total show-item countKingakuTotal"><?= h($meisaiDataListTotal['ｶｳﾝﾄ金額合計_集計用']) ?></td>
                        <?php endif; ?>
                        <td class="total show-item trafficCost"><?= h($meisaiDataListTotal['交通費_集計用']) ?></td>
                        <td class="total show-item personalCost"><?= h($meisaiDataListTotal['人件費']) ?></td>
                        <td class="total show-item personalCostTotal"><?= h($meisaiDataListTotal['人件費累計']) ?></td>
                        <td class="total show-item warning"></td>
                        <?php if ($kintaiShiftAppUseFlag === Tbr040Controller::FLG_ON): ?>
                            <td class="total show-item kintaiShinsei"><span><?= h($meisaiDataListTotal['勤怠申請件数']) ?></span></td>
                        <?php endif; ?>
                    </tr>
                <?php endif; ?>
            <?php endif; ?>
            <?php if ($meisaiFormData['ouen'] > '0' && count($meisaiOuenDataList) > 0): ?>
                <?php foreach ($meisaiOuenDataList as $key => $row): ?>
                    <tr>
                        <td class="record-cell-dakoku-time shain-code"><span><?= h($row['表示用社員CD']) ?></span></td>
                        <td class="record-cell-dakoku-time shain-name" nowrap>
                            <div class="open-kintai-result-list link-text">
                                <?= h($row['氏名']) ?>
                                <?php /* 勤怠一覧表用 */ ?>
                                <?= $this->AspitFood->hidden('kigyoCode', ['val' => h($row['企業CD']), 'class' => 'kintai-result-list-info']); ?>
                                <?= $this->AspitFood->hidden('kigyoName', ['val' => (h($row['企業名称R']) === '') ? '自企業' : h(explode(':', $row['企業名称R'])[1]), 'class' => 'kintai-result-list-info']); ?>
                                <?= $this->AspitFood->hidden('tenpoCode', ['val' => h($row['店舗CD']), 'class' => 'kintai-result-list-info']); ?>
                                <?= $this->AspitFood->hidden('tenpoName', ['val' => h($row['店舗名称']), 'class' => 'kintai-result-list-info']); ?>
                                <?= $this->AspitFood->hidden('shainCode', ['val' => h($row['社員CD']), 'class' => 'kintai-result-list-info']); ?>
                                <?= $this->AspitFood->hidden('shainName', ['val' => h($row['氏名']), 'class' => 'kintai-result-list-info']); ?>
                                <?= $this->AspitFood->hidden('displayShainCode', ['val' => h($row['表示用社員CD']), 'class' => 'kintai-result-list-info']); ?>
                                <?= $this->AspitFood->hidden('dateMethod', ['val' => h($meisaiFormData['dateMethod']), 'class' => 'kintai-result-list-info']); ?>
                                <?= $this->AspitFood->hidden('targetGetsudo', ['val' => h($meisaiFormData['targetGetsudo']), 'class' => 'kintai-result-list-info']); ?>
                                <?= $this->AspitFood->hidden('targetDateFrom', ['val' => h($meisaiFormData['targetDateFrom']), 'class' => 'kintai-result-list-info']); ?>
                                <?= $this->AspitFood->hidden('targetDateTo', ['val' => h($meisaiFormData['targetDateTo']), 'class' => 'kintai-result-list-info']); ?>
                                <?= $this->AspitFood->hidden('fcMode', ['val' => h($meisaiFormData['fcMode']), 'class' => 'kintai-result-list-info']); ?>
                                <?= $this->AspitFood->hidden('ouenMotoTenpoCode', ['val' => h($row['所属店舗ＣＤ']), 'class' => 'kintai-result-list-info']); ?>
                                <?= $this->AspitFood->hidden('applyKubun', ['val' => h($row['適用区分']), 'class' => 'kintai-result-list-info']); ?>
                                <?= $this->AspitFood->hidden('ouenKubun', ['val' => h($row['応援区分']), 'class' => 'kintai-result-list-info']); ?>
                            </div>
                        </td>
                        <td class="record-cell-dakoku-time show-item tenpoName tenpo-name" nowrap>
                            <span><?= h($row['所属店舗名称']) ?></span></td>
                        <td class="record-cell-dakoku-time shain-kubun"><span><?= h($row['社員区分名']) ?></span></td>
                        <td class="record-cell-dakoku-time work-time"><span><?= h($row['実労働時間応援']) ?></span></td>
                        <td class="record-cell-dakoku-time apply-kubun"><span><?= h($row['適用区分名']) ?></span></td>
                        <?php for ($i = 1; $i <= (int)$kintaiTotalDataList[0]['単価時間帯使用数']; $i++): ?>
                            <td class="record-cell-dakoku-time show-item tanka<?= h($i) ?> tanka">
                                <span><?= h($row['単価' . $i . '時間応援']) ?></span></td>
                            <td class="record-cell-dakoku-time show-item tanka<?= h($i) ?> tanka">
                                <span><?= h($row['単価' . $i]) ?></span></td>
                        <?php endfor; ?>
                        <td class="record-cell-dakoku-time show-item earlyShift shift">
                            <span><?= h($row['早出時間']) ?></span></td>
                        <td class="record-cell-dakoku-time show-item overtime shift"><span><?= h($row['残業時間']) ?></span>
                        </td>
                        <td class="record-cell-dakoku-time show-item nightShift shift">
                            <span><?= h($row['深夜時間']) ?></span></td>
                        <td class="record-cell-dakoku-time show-item nightShiftOvertime shift">
                            <span><?= h($row['深夜残業時間']) ?></span></td>
                        <td class="record-cell-dakoku-time show-item lateEarly shift">
                            <span><?= h($row['遅刻早退時間']) ?></span></td>
                        <td class="record-cell-dakoku-time show-item dayCount day-count">
                            <span><?= h($row['出勤日数応援']) ?></span></td>
                        <td class="record-cell-dakoku-time show-item dayCount day-count">
                            <span><?= h($row['有休日数']) ?></span></td>
                        <td class="record-cell-dakoku-time show-item dayCount day-count">
                            <span><?= h($row['欠勤日数']) ?></span></td>
                        <?php for ($i = 1; $i <= (int)$kintaiTotalDataList[0]['カウント使用数']; $i++): ?>
                            <td class="record-cell-dakoku-time show-item count<?= h($i) ?> count">
                                <span><?= h($row['ｶｳﾝﾄ' . $i . '回数']) ?></span></td>
                            <td class="record-cell-dakoku-time show-item count<?= h($i) ?> count">
                                <span><?= h($row['ｶｳﾝﾄ' . $i . '金額']) ?></span></td>
                        <?php endfor; ?>
                        <?php if ((int)$kintaiTotalDataList[0]['カウント使用数'] > 0): ?>
                            <td class="record-cell-dakoku-time show-item countKingakuTotal count-kingaku-total">
                                <span><?= h($row['ｶｳﾝﾄ金額合計']) ?></span></td>
                        <?php endif; ?>
                        <td class="record-cell-dakoku-time show-item trafficCost traffic-cost">
                            <span><?= h($row['交通費']) ?></span></td>
                        <td class="record-cell-dakoku-time show-item personalCost personal-cost">
                            <span><?= h($row['人件費応援']) ?></span></td>
                        <td class="record-cell-dakoku-time show-item personalCostTotal personal-cost-total">
                            <span><?= h($row['人件費累計応援']) ?></span></td>
                        <td class="record-cell-dakoku-time show-item warning">
                            <span><?= ($row['警告設定区分'] === '1') ? '*' : '' ?></span></td>
                        <?php if ($kintaiShiftAppUseFlag === Tbr040Controller::FLG_ON): ?>
                            <td class="record-cell-dakoku-time show-item kintaiShinsei"><span>0</span></td>
                        <?php endif; ?>

                    </tr>
                <?php endforeach; ?>
                <tr>
                    <td class="total total-label" colspan="4">小計</td>
                    <td class="total"><?= h($meisaiOuenDataListTotal['実労働時間応援']) ?></td>
                    <td class="total"></td>
                    <?php for ($i = 1; $i <= (int)$kintaiTotalDataList[0]['単価時間帯使用数']; $i++): ?>
                        <td class="total show-item tanka<?= h($i) ?>"><?= h($meisaiOuenDataListTotal['単価' . $i . '時間応援']) ?></td>
                        <td class="total show-item tanka<?= h($i) ?>"></td>
                    <?php endfor; ?>
                    <td class="total show-item earlyShift"><?= h($meisaiOuenDataListTotal['早出時間']) ?></td>
                    <td class="total show-item overtime"><?= h($meisaiOuenDataListTotal['残業時間']) ?></td>
                    <td class="total show-item nightShift"><?= h($meisaiOuenDataListTotal['深夜時間']) ?></td>
                    <td class="total show-item nightShiftOvertime"><?= h($meisaiOuenDataListTotal['深夜残業時間']) ?></td>
                    <td class="total show-item lateEarly"><?= h($meisaiOuenDataListTotal['遅刻早退時間']) ?></td>
                    <td class="total show-item dayCount"><?= h($meisaiOuenDataListTotal['出勤日数応援']) ?></td>
                    <td class="total show-item dayCount"><?= h($meisaiOuenDataListTotal['有休日数']) ?></td>
                    <td class="total show-item dayCount"><?= h($meisaiOuenDataListTotal['欠勤日数']) ?></td>
                    <?php for ($i = 1; $i <= (int)$kintaiTotalDataList[0]['カウント使用数']; $i++): ?>
                        <td class="total show-item count<?= h($i) ?>"><?= h($meisaiOuenDataListTotal['ｶｳﾝﾄ' . $i . '回数']) ?></td>
                        <td class="total show-item count<?= h($i) ?>"><?= h($meisaiOuenDataListTotal['ｶｳﾝﾄ' . $i . '金額']) ?></td>
                    <?php endfor; ?>
                    <?php if ((int)$kintaiTotalDataList[0]['カウント使用数'] > 0): ?>
                        <td class="total show-item countKingakuTotal"><?= h($meisaiOuenDataListTotal['ｶｳﾝﾄ金額合計']) ?></td>
                    <?php endif; ?>
                    <td class="total show-item trafficCost"><?= h($meisaiOuenDataListTotal['交通費']) ?></td>
                    <td class="total show-item personalCost"><?= h($meisaiOuenDataListTotal['人件費応援']) ?></td>
                    <td class="total show-item personalCostTotal"><?= h($meisaiOuenDataListTotal['人件費累計応援']) ?></td>
                    <td class="total show-item warning"></td>
                    <?php if ($kintaiShiftAppUseFlag === Tbr040Controller::FLG_ON): ?>
                        <td class="total show-item kintaiShinsei"><?= h($meisaiOuenDataListTotal['勤怠申請件数']) ?></td>
                    <?php endif; ?>
                </tr>
            <?php endif; ?>
            <tr>
                <td class="total total-label" colspan="4">合計</td>
                <td class="total"><?= h($kintaiTotalDataTotal['実労働時間']) ?></td>
                <td class="total"></td>
                <?php for ($i = 1; $i <= (int)$kintaiTotalDataList[0]['単価時間帯使用数']; $i++): ?>
                    <td class="total show-item tanka<?= h($i) ?>"><?= h($kintaiTotalDataTotal['単価' . $i . '時間']) ?></td>
                    <td class="total show-item tanka<?= h($i) ?>"></td>
                <?php endfor; ?>
                <td class="total show-item earlyShift"><?= h($kintaiTotalDataTotal['早出時間']) ?></td>
                <td class="total show-item overtime"><?= h($kintaiTotalDataTotal['残業時間']) ?></td>
                <td class="total show-item nightShift"><?= h($kintaiTotalDataTotal['深夜時間']) ?></td>
                <td class="total show-item nightShiftOvertime"><?= h($kintaiTotalDataTotal['深夜残業時間']) ?></td>
                <td class="total show-item lateEarly"><?= h($kintaiTotalDataTotal['遅刻早退時間']) ?></td>
                <td class="total show-item dayCount"><?= h($kintaiTotalDataTotal['出勤日数']) ?></td>
                <td class="total show-item dayCount"><?= h($kintaiTotalDataTotal['有休日数']) ?></td>
                <td class="total show-item dayCount"><?= h($kintaiTotalDataTotal['欠勤日数']) ?></td>
                <?php for ($i = 1; $i <= (int)$kintaiTotalDataList[0]['カウント使用数']; $i++): ?>
                    <td class="total show-item count<?= h($i) ?>"><?= h($kintaiTotalDataTotal['ｶｳﾝﾄ' . $i . '回数_集計用']) ?></td>
                    <td class="total show-item count<?= h($i) ?>"><?= h($kintaiTotalDataTotal['ｶｳﾝﾄ' . $i . '金額_集計用']) ?></td>
                <?php endfor; ?>
                <?php if ((int)$kintaiTotalDataList[0]['カウント使用数'] > 0): ?>
                    <td class="total show-item countKingakuTotal"><?= h($kintaiTotalDataTotal['ｶｳﾝﾄ金額合計_集計用']) ?></td>
                <?php endif; ?>
                <td class="total show-item trafficCost"><?= h($kintaiTotalDataTotal['交通費_集計用']) ?></td>
                <td class="total show-item personalCost"><?= h($kintaiTotalDataTotal['人件費']) ?></td>
                <td class="total show-item personalCostTotal"><?= h($kintaiTotalDataTotal['人件費累計']) ?></td>
                <td class="total show-item warning"></td>
                <?php if ($kintaiShiftAppUseFlag === Tbr040Controller::FLG_ON): ?>
                    <td class="total show-item kintaiShinsei"><?= h($kintaiTotalDataTotal['勤怠申請件数']) ?></td>
                <?php endif; ?>
            </tr>
            </tbody>
        </table>
    </div>
    <?= $this->AspitFood->hidden('createDateTime', ['val' => h($kintaiTotalDataList[0]['作成日時'])]); ?>
    <?= $this->AspitFood->hidden('aspitID', ['val' => h($kintaiTotalDataList[0]['AspitID'])]); ?>
    <?= $this->AspitFood->hidden('buttonType', ['val' => '']); ?>
    <?= $this->AspitFood->hidden('fcMode', ['val' => h($meisaiFormData['fcMode'])]); ?>
    <?= $this->AspitFood->hidden('hidShoriId', ['val' => h($meisaiFormData['hidShoriId'])]); ?>
    <?= $this->AspitFood->hidden('sortList', ['val' => h($meisaiFormData['sortList'])]); ?>
    <?= $this->AspitFood->formEnd(); ?>
    <?php /*勤怠一覧表への遷移の為のフォーム*/ ?>
    <?php
    //店舗ユーザー用に初期値設定
    $meisaiFormData += ['tenpo' => []];
    ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'pageMoveToTBR020Form', 'type' => 'post', 'url' => $meisaiFormData['pageMoveToTBR020Url']]); ?>
    <?= $this->AspitFood->hidden('moveFrom', ['val' => 'pageMoveTBR040']); ?>
    <?= $this->AspitFood->hidden('criteriaJson', ['val' => json_encode($meisaiFormData)]); ?>
    <?= $this->AspitFood->hidden('dateMethod', ['val' => $meisaiFormData['dateMethod']]); ?>
    <?= $this->AspitFood->hidden('targetGetsudo', ['val' => $meisaiFormData['targetGetsudo']]); ?>
    <?= $this->AspitFood->hidden('targetDateFrom', ['val' => $meisaiFormData['targetDateFrom']]); ?>
    <?= $this->AspitFood->hidden('targetDateTo', ['val' => $meisaiFormData['targetDateTo']]); ?>
    <?= $this->AspitFood->hidden('kigyo', ['val' => $meisaiFormData['kigyo']]); ?>
    <?= $this->AspitFood->hidden('tenpo', ['val' => implode(',', $meisaiFormData['tenpo'])]); ?>
    <?= $this->AspitFood->hidden('busho', ['val' => implode(',', $meisaiFormData['busho'])]); ?>
    <?= $this->AspitFood->hidden('kanriKubunConditions', ['val' => $meisaiFormData['kanriKubunConditions']]); ?>
    <?= $this->AspitFood->hidden('kanriKubun', ['val' => implode(',', $meisaiFormData['kanriKubun'])]); ?>
    <?= $this->AspitFood->hidden('kanriKubun1', ['val' => $meisaiFormData['kanriKubun1']]); ?>
    <?= $this->AspitFood->hidden('kanriKubun2', ['val' => $meisaiFormData['kanriKubun2']]); ?>
    <?= $this->AspitFood->hidden('kanriKubun3', ['val' => $meisaiFormData['kanriKubun3']]); ?>
    <?= $this->AspitFood->hidden('shainKubun', ['val' => $meisaiFormData['shainKubun']]); ?>
    <?= $this->AspitFood->hidden('fcmode', ['val' => $meisaiFormData['fcMode']]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<?= $this->AspitFood->hidden('resultCode_loadMeisai', ['val' => h($resultCode)]); ?>

