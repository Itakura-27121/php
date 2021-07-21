<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\UserType;
use App\Common\Item\PagingItem;
use App\Controller\Food\Kintai\Dao\Tbf320Dao;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var PagingItem    $pagingData
 * @var array         $meisaiFormData
 * @var int           $meisaiCheckCount
 * @version  Rev 21.7.20 No.222 勤怠データ再計算における人件費処理の改修（s-1096） by 倉元
 */
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="searchInfo" class="base-color-border">
        <table>
            <tr>
                <td class="item-name">対象期間</td>
                <td class="item-colon">：</td>
                <td nowrap><span><?= h($meisaiFormData['対象期間']) ?></span></td>
            </tr>
            <tr>
                <td>企業名<?= (h($meisaiFormData['fcMode']) === FcMode::FC_SEE) ? '（Ｒ）' : '（Ｅ）' ?></td>
                <td class="item-colon">：</td>
                <td nowrap><span><?= h($meisaiFormData['hidKigyoName']) ?></span></td>
            </tr>
            <tr>
                <td class="item-name">店舗名</td>
                <td class="item-colon">：</td>
                <td class="item" nowrap><span><?= h($meisaiFormData['hidTenpoName']) ?></span></td>
                <td class="item-name">部署名</td>
                <td class="item-colon">：</td>
                <td class="item" nowrap><span><?= h($meisaiFormData['hidBushoName']) ?></span></td>
            </tr>
            <tr>
                <td class="item-name">従業員区分</td>
                <td class="item-colon">：</td>
                <td class="item" nowrap><span><?= h($meisaiFormData['従業員区分']) ?></span></td>
                <td class="item-name">従業員</td>
                <td class="item-colon">：</td>
                <td class="item" nowrap><?= (h($meisaiFormData['employeeCode']) === '') ? '指定なし' : '(' . h($pagingData->data[0]['表示用社員CD']) . ') ' . h($pagingData->data[0]['氏名']) ?></td>
            </tr>
            <tr>
                <td class="item-name">表示順</td>
                <td class="item-colon">：</td>
                <td class="item"><span><?= h($meisaiFormData['表示順']) ?></span></td>
                <td colspan="3">
                    <div id="redisplay" class="reset-criteria-button text-button">
                        <?= $this->AspitFood->resetIcon(); ?>再表示
                    </div>
                </td>
            </tr>
        </table>
    </div>
    <div id="paginationArea" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_', 'ページ内'); ?>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td rowspan="2" nowrap>選択</td>
                <td rowspan="2" nowrap>従業員コード</td>
                <td rowspan="2" nowrap>氏名</td>
                <td rowspan="2" nowrap>従業員区分</td>
                <td colspan="2" nowrap>マスタ変更状況</td>
                <td colspan="3" nowrap>違算状況</td>
                <td rowspan="2" nowrap>再計算最終実施日時</td>
            </tr>
            <tr>
                <td nowrap>勤怠基本</td>
                <td nowrap>従業員</td>
                <td nowrap>所属変更</td>
                <td nowrap>人件費</td>
                <td nowrap>交通費</td>
            </tr>
            </thead>
            <tbody>
            <?php $beforeTenpoCode = 'beforeTenpoCode'; ?>
            <?php $beforeBushoCode = 'beforeBushoCode'; ?>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <?php if ($meisaiFormData['displayOrder'] === Tbf320Dao::DISPLAY_ORDER_TENPO_BUSHO_SHAIN): ?>
                    <?php if ($beforeTenpoCode !== h($row['店舗CD']) || $beforeBushoCode !== h($row['部署CD'])): ?>
                        <?php $beforeTenpoCode = h($row['店舗CD']); ?>
                        <?php $beforeBushoCode = h($row['部署CD']); ?>
                        <tr>
                            <td colspan="10" class="group-header-tenpo">
                                <span><?=  h((($this->getAspitSession()->workUserType() !== UserType::TENPO) ? $row['店舗名称'] . ' ' : '')) . h($row['部署名称']) ?></span>
                            </td>
                        </tr>
                    <?php endif; ?>
                <?php endif; ?>
                <tr>
                    <td class="check" nowrap>
                        <?= $this->Form->checkbox('selectFlag_' . $key, ['class' => 'selectFlag', 'val' => h($row['選択フラグ'])]); ?>
                        <?= $this->AspitFood->hidden('displayOrder_' . $key, ['val' => h($row['表示順'])]); ?>
                    </td>
                    <td class="shain-code" nowrap>
                        <span><?= h($row['表示用社員CD']) ?></span>
                        <?= $this->AspitFood->hidden('shainCode_' . $key, ['val' => h($row['社員CD'])]); ?>
                    </td>
                    <td class="shain-name" nowrap>
                        <span><?= h($row['氏名']) ?></span>
                    </td>
                    <td class="shain-kubun" nowrap>
                        <span><?= h($row['社員区分']) ?></span>
                    </td>
                    <td class="kintai-master" nowrap>
                        <div class="open-kintai-master-log link-text">
                            <?= h($row['マスタ変更有無フラグ_勤怠基本']) ?>
                            <?php /* 勤怠基本マスタ変更履歴レイヤ用 */ ?>
                            <?= $this->AspitFood->hidden('kigyoCode', ['val' => h($row['企業CD']), 'class' => 'kintai-master-log-info']); ?>
                            <?= $this->AspitFood->hidden('ownerKigyoCode', ['val' => h($row['FCｵｰﾅｰ企業CD']), 'class' => 'kintai-master-log-info']); ?>
                            <?= $this->AspitFood->hidden('tenpoCode', ['val' => h($row['店舗CD']), 'class' => 'kintai-master-log-info']); ?>
                            <?= $this->AspitFood->hidden('shainCode', ['val' => h($row['社員CD']), 'class' => 'kintai-master-log-info']); ?>
                            <?= $this->AspitFood->hidden('displayShainCode', ['val' => h($row['表示用社員CD']), 'class' => 'kintai-master-log-info']); ?>
                            <?= $this->AspitFood->hidden('shainName', ['val' => h($row['氏名']), 'class' => 'kintai-master-log-info']); ?>
                            <?= $this->AspitFood->hidden('targetGetsudo', ['val' => h($meisaiFormData['targetGetsudo']), 'class' => 'kintai-master-log-info']); ?>
                            <?= $this->AspitFood->hidden('getsudoDateFrom', ['val' => h($meisaiFormData['getsudoDate']['from']), 'class' => 'kintai-master-log-info']); ?>
                            <?= $this->AspitFood->hidden('getsudoDateTo', ['val' => h($meisaiFormData['getsudoDate']['to']), 'class' => 'kintai-master-log-info']); ?>
                            <?= $this->AspitFood->hidden('fcMode', ['val' => h($meisaiFormData['fcMode']), 'class' => 'kintai-master-log-info']); ?>
                            <?= $this->AspitFood->hidden('fcTenpoSetting', ['val' => h($meisaiFormData['fcTenpoSetting']), 'class' => 'kintai-master-log-info']); ?>
                        </div>
                    </td>
                    <td class="shain-master" nowrap>
                        <div class="open-shain-master-log link-text">
                            <?= h($row['マスタ変更有無フラグ_従業員']) ?>
                            <?php /* 従業員マスタ変更履歴レイヤ用 */ ?>
                            <?= $this->AspitFood->hidden('kigyoCode', ['val' => h($row['企業CD']), 'class' => 'shain-master-log-info']); ?>
                            <?= $this->AspitFood->hidden('ownerKigyoCode', ['val' => h($row['FCｵｰﾅｰ企業CD']), 'class' => 'shain-master-log-info']); ?>
                            <?= $this->AspitFood->hidden('tenpoCode', ['val' => h($row['店舗CD']), 'class' => 'shain-master-log-info']); ?>
                            <?= $this->AspitFood->hidden('shainCode', ['val' => h($row['社員CD']), 'class' => 'shain-master-log-info']); ?>
                            <?= $this->AspitFood->hidden('displayShainCode', ['val' => h($row['表示用社員CD']), 'class' => 'shain-master-log-info']); ?>
                            <?= $this->AspitFood->hidden('shainName', ['val' => h($row['氏名']), 'class' => 'shain-master-log-info']); ?>
                            <?= $this->AspitFood->hidden('targetGetsudo', ['val' => h($meisaiFormData['targetGetsudo']), 'class' => 'shain-master-log-info']); ?>
                            <?= $this->AspitFood->hidden('getsudoDateFrom', ['val' => h($meisaiFormData['getsudoDate']['from']), 'class' => 'shain-master-log-info']); ?>
                            <?= $this->AspitFood->hidden('getsudoDateTo', ['val' => h($meisaiFormData['getsudoDate']['to']), 'class' => 'shain-master-log-info']); ?>
                            <?= $this->AspitFood->hidden('fcMode', ['val' => h($meisaiFormData['fcMode']), 'class' => 'shain-master-log-info']); ?>
                            <?= $this->AspitFood->hidden('fcTenpoSetting', ['val' => h($meisaiFormData['fcTenpoSetting']), 'class' => 'shain-master-log-info']); ?>
                        </div>
                    </td>
                    <td class="tenpo-change" nowrap>
                        <div class="open-isan-belonging-log link-text">
                            <?= h($row['違算有無フラグ_所属']) ?>
                            <?php /* 所属変更詳細レイヤ用 */ ?>
                            <?= $this->AspitFood->hidden('kigyoCode', ['val' => h($row['企業CD']), 'class' => 'isan-belonging-log-info']); ?>
                            <?= $this->AspitFood->hidden('ownerKigyoCode', ['val' => h($row['FCｵｰﾅｰ企業CD']), 'class' => 'isan-belonging-log-info']); ?>
                            <?= $this->AspitFood->hidden('tenpoCode', ['val' => h($row['店舗CD']), 'class' => 'isan-belonging-log-info']); ?>
                            <?= $this->AspitFood->hidden('shainCode', ['val' => h($row['社員CD']), 'class' => 'isan-belonging-log-info']); ?>
                            <?= $this->AspitFood->hidden('displayShainCode', ['val' => h($row['表示用社員CD']), 'class' => 'isan-belonging-log-info']); ?>
                            <?= $this->AspitFood->hidden('shainName', ['val' => h($row['氏名']), 'class' => 'isan-belonging-log-info']); ?>
                            <?= $this->AspitFood->hidden('shainKubun', ['val' => h($row['社員区分']), 'class' => 'isan-belonging-log-info']); ?>
                            <?= $this->AspitFood->hidden('targetGetsudo', ['val' => h($meisaiFormData['targetGetsudo']), 'class' => 'isan-belonging-log-info']); ?>
                            <?= $this->AspitFood->hidden('getsudoDateFrom', ['val' => h($meisaiFormData['getsudoDate']['from']), 'class' => 'isan-belonging-log-info']); ?>
                            <?= $this->AspitFood->hidden('getsudoDateTo', ['val' => h($meisaiFormData['getsudoDate']['to']), 'class' => 'isan-belonging-log-info']); ?>
                            <?= $this->AspitFood->hidden('displayOrder', ['val' => h($row['表示順']), 'class' => 'isan-belonging-log-info']); ?>
                            <?= $this->AspitFood->hidden('isanKubun', ['val' => Tbf320Dao::ISAN_KUBUN_BELONGING, 'class' => 'isan-belonging-log-info']); ?>
                        </div>
                    </td>
                    <td class="personal-cost" nowrap>
                        <div class="open-isan-personal-cost-log link-text">
                            <?= h($row['違算有無フラグ_人件費']) ?>
                            <?php /* 人件費違算詳細レイヤ用 */ ?>
                            <?= $this->AspitFood->hidden('kigyoCode', ['val' => h($row['企業CD']), 'class' => 'isan-personal-cost-log-info']); ?>
                            <?= $this->AspitFood->hidden('ownerKigyoCode', ['val' => h($row['FCｵｰﾅｰ企業CD']), 'class' => 'isan-personal-cost-log-info']); ?>
                            <?= $this->AspitFood->hidden('tenpoCode', ['val' => h($row['店舗CD']), 'class' => 'isan-personal-cost-log-info']); ?>
                            <?= $this->AspitFood->hidden('shainCode', ['val' => h($row['社員CD']), 'class' => 'isan-personal-cost-log-info']); ?>
                            <?= $this->AspitFood->hidden('displayShainCode', ['val' => h($row['表示用社員CD']), 'class' => 'isan-personal-cost-log-info']); ?>
                            <?= $this->AspitFood->hidden('shainName', ['val' => h($row['氏名']), 'class' => 'isan-personal-cost-log-info']); ?>
                            <?= $this->AspitFood->hidden('shainKubun', ['val' => h($row['社員区分']), 'class' => 'isan-personal-cost-log-info']); ?>
                            <?= $this->AspitFood->hidden('targetGetsudo', ['val' => h($meisaiFormData['targetGetsudo']), 'class' => 'isan-personal-cost-log-info']); ?>
                            <?= $this->AspitFood->hidden('getsudoDateFrom', ['val' => h($meisaiFormData['getsudoDate']['from']), 'class' => 'isan-personal-cost-log-info']); ?>
                            <?= $this->AspitFood->hidden('getsudoDateTo', ['val' => h($meisaiFormData['getsudoDate']['to']), 'class' => 'isan-personal-cost-log-info']); ?>
                            <?= $this->AspitFood->hidden('displayOrder', ['val' => h($row['表示順']), 'class' => 'isan-personal-cost-log-info']); ?>
                            <?= $this->AspitFood->hidden('isanKubun', ['val' => Tbf320Dao::ISAN_KUBUN_PERSONAL_COST, 'class' => 'isan-personal-cost-log-info']); ?>
                            <?= $this->AspitFood->hidden('createDateTime', ['val' => h($meisaiFormData['createDateTime']), 'class' => 'isan-personal-cost-log-info']); ?>
                        </div>
                    </td>
                    <td class="traffic-cost" nowrap>
                        <div class="open-isan-traffic-cost-log link-text">
                            <?= h($row['違算有無フラグ_交通費']) ?>
                            <?php /* 交通費違算詳細レイヤ用 */ ?>
                            <?= $this->AspitFood->hidden('kigyoCode', ['val' => h($row['企業CD']), 'class' => 'isan-traffic-cost-log-info']); ?>
                            <?= $this->AspitFood->hidden('ownerKigyoCode', ['val' => h($row['FCｵｰﾅｰ企業CD']), 'class' => 'isan-traffic-cost-log-info']); ?>
                            <?= $this->AspitFood->hidden('tenpoCode', ['val' => h($row['店舗CD']), 'class' => 'isan-traffic-cost-log-info']); ?>
                            <?= $this->AspitFood->hidden('shainCode', ['val' => h($row['社員CD']), 'class' => 'isan-traffic-cost-log-info']); ?>
                            <?= $this->AspitFood->hidden('displayShainCode', ['val' => h($row['表示用社員CD']), 'class' => 'isan-traffic-cost-log-info']); ?>
                            <?= $this->AspitFood->hidden('shainName', ['val' => h($row['氏名']), 'class' => 'isan-traffic-cost-log-info']); ?>
                            <?= $this->AspitFood->hidden('shainKubun', ['val' => h($row['社員区分']), 'class' => 'isan-traffic-cost-log-info']); ?>
                            <?= $this->AspitFood->hidden('targetGetsudo', ['val' => h($meisaiFormData['targetGetsudo']), 'class' => 'isan-traffic-cost-log-info']); ?>
                            <?= $this->AspitFood->hidden('getsudoDateFrom', ['val' => h($meisaiFormData['getsudoDate']['from']), 'class' => 'isan-traffic-cost-log-info']); ?>
                            <?= $this->AspitFood->hidden('getsudoDateTo', ['val' => h($meisaiFormData['getsudoDate']['to']), 'class' => 'isan-traffic-cost-log-info']); ?>
                            <?= $this->AspitFood->hidden('displayOrder', ['val' => h($row['表示順']), 'class' => 'isan-traffic-cost-log-info']); ?>
                            <?= $this->AspitFood->hidden('isanKubun', ['val' => Tbf320Dao::ISAN_KUBUN_TRAFFIC_COST, 'class' => 'isan-traffic-cost-log-info']); ?>
                            <?= $this->AspitFood->hidden('createDateTime', ['val' => h($meisaiFormData['createDateTime']), 'class' => 'isan-traffic-cost-log-info']); ?>
                        </div>
                    </td>
                    <td class="recalculate-last-date" nowrap>
                        <span><?= h($row['再計算最終実行日時']) ?></span>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div class="notice">
            ※上記は、月度開始日以降にマスタ変更され、再計算処理が必要と判断された従業員の一覧となります。<br>　 (変更されたマスタ内容によっては、結果的に再計算処理が不要（金額に差異無し）の場合もあります）
        </div>
    </div>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <?= $this->AspitFood->hidden('fcMode', ['val' => h($meisaiFormData['fcMode'])]); ?>
    <?= $this->AspitFood->hidden('shimeDay', ['val' => h($meisaiFormData['shimeDay'])]); ?>
    <?= $this->AspitFood->hidden('shimeDayPA', ['val' => h($meisaiFormData['shimeDayPA'])]); ?>
    <?= $this->AspitFood->hidden('getsudoFlag', ['val' => h($meisaiFormData['getsudoFlag'])]); ?>
    <?= $this->AspitFood->hidden('getsudoFlagPA', ['val' => h($meisaiFormData['getsudoFlagPA'])]); ?>
    <?= $this->AspitFood->hidden('getsudo', ['val' => h($meisaiFormData['getsudo'])]); ?>
    <?= $this->AspitFood->hidden('getsudoPA', ['val' => h($meisaiFormData['getsudoPA'])]); ?>
    <?= $this->AspitFood->hidden('shainKubun', ['val' => h($meisaiFormData['shainKubun'])]); ?>
    <?= $this->AspitFood->hidden('targetGetsudo', ['val' => h($meisaiFormData['targetGetsudo'])]); ?>
    <?= $this->AspitFood->hidden('displayOrder', ['val' => h($meisaiFormData['displayOrder'])]); ?>
    <?= $this->AspitFood->hidden('employeeCode', ['val' => h($meisaiFormData['employeeCode'])]); ?>
    <?= $this->AspitFood->hidden('hidKigyoName', ['val' => h($meisaiFormData['hidKigyoName'])]); ?>
    <?= $this->AspitFood->hidden('hidTenpoName', ['val' => h($meisaiFormData['hidTenpoName'])]); ?>
    <?= $this->AspitFood->hidden('hidBushoName', ['val' => h($meisaiFormData['hidBushoName'])]); ?>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>
    <?= $this->AspitFood->hidden('createDateTime', ['val' => h($meisaiFormData['createDateTime'])]); ?>
    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->hidden('meisaiCheckCount', ['val' => h($meisaiCheckCount)]); ?>
    <?= $this->AspitFood->hidden('recalculateMode', ['val' => '']); ?>
    <?= $this->AspitFood->hidden('timeRoundingFlag', ['val' => $pagingData->data[0]['時間まるめ再計算ﾌﾗｸﾞ']]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<?= $this->AspitFood->hidden('resultCode_loadMeisai', ['val' => h($resultCode)]); ?>
<?= $this->AspitFood->hidden('errorMessage', ['val' => h($meisaiFormData['errorMessage'])]); ?>
