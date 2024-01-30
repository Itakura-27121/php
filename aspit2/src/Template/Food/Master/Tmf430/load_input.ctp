<?php
//インポート
use App\Common\Enum\Food\Master\HanseihinKubun;
use App\Common\Enum\Food\Master\ShokuchiKubun;
use App\Common\Enum\Food\Master\ShokuzaiMasterShoriMode as ShoriMode;
use App\Common\Enum\Food\Master\ShoninStatus;
use App\Common\Enum\UserType;
use App\Common\Item\Food\Master\ShokuzaiRuleMaster;
use App\Common\Item\Food\Master\ShoriPhase;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Master\Item\Tmf430DataMode as DataMode;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView      $this
 * ・コントローラーで設定したView変数
 * @var string             $resultCode
 * @var string             $resultMessage
 * @var string             $validateResultCode
 * @var mixed[]            $requestData
 * @var mixed[]            $shokuzaiData
 * @var ShoriPhase         $shoriPhase
 * @var DataMode           $dataMode
 * @var mixed[]            $unitData
 * @var mixed[]            $tanabanData
 * @var mixed[]            $masterSettingData
 * @var mixed[]            $kubunData
 * @var bool               $chubunruiExistsFlag
 * @var bool               $deliveryPatternExistsFlag
 * @var mixed[]            $deliveryBumonList
 * @var mixed[]            $honbuDeliveryPatternList
 * @var mixed[]            $shoninRouteData
 * @var ShokuzaiRuleMaster $registerRule
 * @var mixed[]            $tradeSetting
 * @var mixed[]            $kigyoShiiresaki
 * @var string             $kikakuTrustFlag
 * @var string             $addDeliveryDisplayFlag
 * @var string             $autoKigyoShokuzaiCode
 * @var string             $errorMessage
 * @var string             $firstShoninAuthority
 * @var string             $finalShoninAuthority
 * @var bool               $deliveryBumonTabVisibleFlag
 *
 * @version  Rev 18.9.12  No.18_041  食材マスタ関連機能改修 新規作成 by 松尾
 * @version  Rev 20.4.24  No.110  食材マスタの配送パターンの変更処理の改修（s-1027） by 松尾
 * @version  Rev 21.4.9   No.239 【保守対応】食材マスタで更新エラーとなる不具合（help-6614） by 松尾
 * @version  Rev 23.4.24  V2A9-98 食の安心情報サービスリニューアル（ｓ-1162） by 村山
 */

/**
 * 数値フォーマット用
 * @param mixed $data     フォーマット対象データ
 * @param int   $decimals 小数表示桁数
 * @param bool  $separate カンマ区切り有無
 * @return string
 */
$functionNumberFormat =
    function ($data, int $decimals, bool $separate): string {
        //数値評価できない場合はゼロで初期化
        $data = is_numeric($data) ? $data : '0';
        return number_format($data, $decimals, '.', $separate ? ',' : '');
    };

/**
 * 業者設定との差異に色を付けるかどうか
 * @param mixed  $inputData     入力値
 * @param string $settingData   業者設定値
 * @param bool   $cellColorFlag 色付けが必要かどうか
 * @return string
 */
$functionGetCellColorClass =
    function (string $inputData, string $settingData, bool $cellColorFlag): string {
        if ($cellColorFlag) {
            if (is_numeric($inputData) && is_numeric($settingData)) {
                //数値評価できる値は数値変換してから比較する
                $inputData = number_format_trim_zero($inputData, 4, false);
                $settingData = number_format_trim_zero($settingData, 4, false);
            }
            return $inputData !== $settingData ? 'shokuzai-cell-changed' : '';
        }
        return '';
    };

//添付ファイルを配列の形にしておく
$fileList = [];
if ($shokuzaiData['企業食材']['fileId1'] !== '0') {
    array_push($fileList, $shokuzaiData['企業食材']['fileName1']);
}
if ($shokuzaiData['企業食材']['fileId2'] !== '0') {
    array_push($fileList, $shokuzaiData['企業食材']['fileName2']);
}
if ($shokuzaiData['企業食材']['fileId3'] !== '0') {
    array_push($fileList, $shokuzaiData['企業食材']['fileName3']);
}
$fileList_Gyosha = [];
if ($shokuzaiData['企業食材']['fileId1_Gyosha'] !== '0') {
    array_push($fileList_Gyosha, $shokuzaiData['企業食材']['fileName1_Gyosha']);
}
if ($shokuzaiData['企業食材']['fileId2_Gyosha'] !== '0') {
    array_push($fileList_Gyosha, $shokuzaiData['企業食材']['fileName2_Gyosha']);
}
if ($shokuzaiData['企業食材']['fileId3_Gyosha'] !== '0') {
    array_push($fileList_Gyosha, $shokuzaiData['企業食材']['fileName3_Gyosha']);
}

//変更のあったセルの色を変更するかどうかのフラグ
$cellColorFlag = false;
if (ShoriMode::isShoninOrUpdate($requestData['hidShoriMode'])) {
    //承認、更新（食材・半製品）であれば背景色変更が必要
    $cellColorFlag = true;
} elseif ($requestData['hidShoriMode'] === ShoriMode::CONFIRM) {
    if (in_array($requestData['hidOriginalShoriMode'], [ShoriMode::SHONIN, ShoriMode::UPDATE_SHOKUZAI, ShoriMode::UPDATE_HANSEIHIN])) {
        //確認画面の場合、元の画面が承認、更新（食材・半製品）であれば背景色変更が必要
        $cellColorFlag = true;
    }
}

//承認ステータス
$shoninStatus = '';
$isFirstShonin = false;
if ($requestData['hidShoriMode'] === ShoriMode::SHONIN && $masterSettingData['企業修正']['食材承認ルート設定使用段階'] === '2') {
    switch ($shokuzaiData['承認ステータス']) {
        case ShoninStatus::UNAPPROVED_INSERT:
        case ShoninStatus::UNAPPROVED_UPDATE:
            $shoninStatus = '一次承認待ち';
            break;
        case ShoninStatus::FIRST_APPROVED_INSERT:
        case ShoninStatus::FIRST_APPROVED_UPDATE:
            $shoninStatus = '最終承認待ち';
            break;
        default:
            $shoninStatus = '差し戻し';
    }
    //処理モードが一次承認であるか？
    $isFirstShonin = ($shoninStatus === '一次承認待ち' || $shoninStatus === '差し戻し') &&
        $this->getAspitSession()->logonUserType() !== UserType::ASPIT &&
        ($finalShoninAuthority !== '1' || $masterSettingData['企業修正']['引上げ承認使用有無'] !== '1');
}
//入力側の値がTMP_M_業者企業食材_1次承認を見ているかどうか
$isTmpGyoshaKigyoShokuzai = false;
if ($requestData['hidShoriMode'] === ShoriMode::SHONIN) {
    switch ($shokuzaiData['承認ステータス']) {
        case ShoninStatus::FIRST_APPROVED_INSERT:
        case ShoninStatus::FIRST_APPROVED_UPDATE:
        case ShoninStatus::REMANDED_INSERT:
        case ShoninStatus::REMANDED_UPDATE:
            $isTmpGyoshaKigyoShokuzai = true;
    }
}


//処理モードが仕入先企業食材であるか？
$isShiiresakiKigyoShokuzai = $requestData['hidShoriMode'] === ShoriMode::SHIIRESAKI_KIGYO_SHOKUZAI;
?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'inputForm', 'type' => 'post']); ?>
<?php /* js処理用のhidden値 */ ?>
<?= $this->AspitFood->hidden('setChubunruiCodeByLayer', ['value' => '']) ?>
<?= $this->AspitFood->hidden('resultCode', ['value' => $resultCode]) ?>
<?= $this->AspitFood->hidden('resultMessage', ['value' => $resultMessage]) ?>
<?= $this->AspitFood->hidden('kigyoCode', ['value' => $this->getAspitSession()->workComCode()]) ?>
<?= $this->AspitFood->hidden('deleteFlag', ['value' => $shokuzaiData['企業食材']['deleteFlag']]) ?>
<?= $this->AspitFood->hidden('validateResultCode', ['value' => $validateResultCode]) ?>
<?= $this->AspitFood->hidden('registerRule', ['value' => $registerRule->getJsonEncoded()]) ?>
<?= $this->AspitFood->hidden('tradeSetting', ['value' => json_encode($tradeSetting)]) ?>
<?= $this->AspitFood->hidden('kigyoShiiresaki', ['value' => json_encode($kigyoShiiresaki)]) ?>
<?= $this->AspitFood->hidden('kikakuTrustFlag', ['value' => $kikakuTrustFlag]) ?>
<?= $this->AspitFood->hidden('addDeliveryDisplayFlag', ['value' => $addDeliveryDisplayFlag]) ?>
<?= $this->AspitFood->hidden('initialDaibunruiCode', ['value' => $shokuzaiData['企業食材']['daibunruiCode']]) ?>
<?= $this->AspitFood->hidden('initialChubunruiCode', ['value' => $shokuzaiData['企業食材']['chubunruiCode']]) ?>
<?= $this->AspitFood->hidden('initialShiiresakiCode', ['value' => $shokuzaiData['企業食材']['shiiresakiCode'] ? $shokuzaiData['企業食材']['shiiresakiCode'] : $requestData['hidShiiresakiCd']]) ?>
<?= $this->AspitFood->hidden('initialDeliveryPatternCode', ['value' => $shokuzaiData['業者企業食材']['deliveryPatternCode']]) ?>
<?= $this->AspitFood->hidden('initialShoninRouteCode', ['value' => $shokuzaiData['企業食材']['shoninRouteCode']]) ?>
<?= $this->AspitFood->hidden('initialDeliveryBumonCode', ['value' => $shokuzaiData['企業食材']['deliveryBumonCode']]) ?>
<?= $this->AspitFood->hidden('errorMessage', ['value' => $errorMessage]) ?>
<?= $this->AspitFood->hidden('firstShoninAuthority', ['value' => $firstShoninAuthority]) ?>
<?= $this->AspitFood->hidden('finalShoninAuthority', ['value' => $finalShoninAuthority]) ?>
<?= $this->AspitFood->hidden('isDeliveryPatternChangeControl', ['value' => '0']) ?>
<?php if ($requestData['hidShoriMode'] === ShoriMode::INSERT_WITH_FDB): ?>
    <?= $this->AspitFood->hidden('makerCode', ['value' => $requestData['makerCode']]) ?>
    <?= $this->AspitFood->hidden('makerPrivateCode', ['value' => $requestData['makerPrivateCode']]) ?>
    <?= $this->AspitFood->hidden('kyotuShohinCode', ['value' => $requestData['kyotuShohinCode']]) ?>
    <?= $this->AspitFood->hidden('defaultShokuzaiName', ['value' => $requestData['defaultShokuzaiName']]) ?>
    <?= $this->AspitFood->hidden('shohinNameLong', ['value' => $requestData['shohinNameLong']]) ?>
    <?= $this->AspitFood->hidden('shohinNameKana', ['value' => $requestData['shohinNameKana']]) ?>
    <?= $this->AspitFood->hidden('FDBFLG', ['value' => $requestData['FDBFLG']]) ?>
    <?= $this->AspitFood->hidden('TBLFLG', ['value' => $requestData['TBLFLG']]) ?>
<?php else: ?>
    <?= $this->AspitFood->hidden('makerCode', ['value' => $shokuzaiData['FDB関連']['makerCode']]) ?>
    <?= $this->AspitFood->hidden('makerPrivateCode', ['value' => $shokuzaiData['FDB関連']['makerPrivateCode']]) ?>
    <?= $this->AspitFood->hidden('commonShohinCode', ['value' => $shokuzaiData['FDB関連']['commonShohinCode']]) ?>
    <?= $this->AspitFood->hidden('ITFCode', ['value' => $shokuzaiData['FDB関連']['ITFCode']]) ?>
    <?= $this->AspitFood->hidden('FDBFLG', ['value' => $shokuzaiData['FDB関連']['FDBFLG']]) ?>
    <?= $this->AspitFood->hidden('TBLFLG', ['value' => $shokuzaiData['FDB関連']['TBLFLG']]) ?>
    <?= $this->AspitFood->hidden('qualityNonPublicFlag', ['value' => $shokuzaiData['FDB関連']['qualityNonPublicFlag']]) ?>
    <?= $this->AspitFood->hidden('priceNonPublicFlag', ['value' => $shokuzaiData['FDB関連']['priceNonPublicFlag']]) ?>
<?php endif; ?>
<?= $this->AspitFood->hidden('showItemInfoDisplayFlag', ['value' => $shokuzaiData['FDB関連']['showItemInfoDisplayFlag']]) ?>
<?= $this->AspitFood->hidden('honbuTankaDefault', ['value' => $shokuzaiData['業者企業食材']['honbuTanka']]) ?>
<?= $this->AspitFood->hidden('tenpoTankaDefault', ['value' => $shokuzaiData['業者企業食材']['tenpoTanka']]) ?>
<?= $this->AspitFood->hidden('tenpoTankaKubunDefault', ['value' => $shokuzaiData['業者企業食材']['tenpoTankaKubun']]) ?>
<?= $this->AspitFood->hidden('newPriceBeginDateDefault', ['value' => $shokuzaiData['業者企業食材']['newPriceBeginDate']]) ?>
<?= $this->AspitFood->hidden('newHonbuTankaDefault', ['value' => $shokuzaiData['業者企業食材']['newHonbuTanka']]) ?>
<?= $this->AspitFood->hidden('newTenpoTankaDefault', ['value' => $shokuzaiData['業者企業食材']['newTenpoTanka']]) ?>
<?= $this->AspitFood->hidden('newTenpoTankaKubunDefault', ['value' => $shokuzaiData['業者企業食材']['newTenpoTankaKubun']]) ?>
<?= $this->AspitFood->hidden('honbuTanka2Default', ['value' => $shokuzaiData['業者企業食材']['honbuTanka2']]) ?>
<?= $this->AspitFood->hidden('tenpoTanka2Default', ['value' => $shokuzaiData['業者企業食材']['tenpoTanka2']]) ?>
<?= $this->AspitFood->hidden('tenpoTankaKubun2Default', ['value' => $shokuzaiData['業者企業食材']['tenpoTankaKubun2']]) ?>
<?= $this->AspitFood->hidden('newHonbuTanka2Default', ['value' => $shokuzaiData['業者企業食材']['newHonbuTanka2']]) ?>
<?= $this->AspitFood->hidden('newTenpoTanka2Default', ['value' => $shokuzaiData['業者企業食材']['newTenpoTanka2']]) ?>
<?= $this->AspitFood->hidden('newTenpoTankaKubun2Default', ['value' => $shokuzaiData['業者企業食材']['newTenpoTankaKubun2']]) ?>
<?= $this->AspitFood->hidden('honbuTanka3Default', ['value' => $shokuzaiData['業者企業食材']['honbuTanka3']]) ?>
<?= $this->AspitFood->hidden('tenpoTanka3Default', ['value' => $shokuzaiData['業者企業食材']['tenpoTanka3']]) ?>
<?= $this->AspitFood->hidden('tenpoTankaKubun3Default', ['value' => $shokuzaiData['業者企業食材']['tenpoTankaKubun3']]) ?>
<?= $this->AspitFood->hidden('newHonbuTanka3Default', ['value' => $shokuzaiData['業者企業食材']['newHonbuTanka3']]) ?>
<?= $this->AspitFood->hidden('newTenpoTanka3Default', ['value' => $shokuzaiData['業者企業食材']['newTenpoTanka3']]) ?>
<?= $this->AspitFood->hidden('newTenpoTankaKubun3Default', ['value' => $shokuzaiData['業者企業食材']['newTenpoTankaKubun3']]) ?>
<?= $this->AspitFood->hidden('isTmpGyoshaKigyoShokuzai', ['value' => $isTmpGyoshaKigyoShokuzai ? '1' : '0']) ?>
<?php /* サーバ引継用のhidden値 */ ?>
<?= $this->AspitFood->hidden('hidShoriMode', ['value' => $requestData['hidShoriMode']]) ?>
<?= $this->AspitFood->hidden('originalShoriMode', ['value' => $requestData['originalShoriMode']]) ?>
<?= $this->AspitFood->hidden('shoriPhase', ['value' => $shoriPhase->getShoriPhase()]) ?>
<?= $this->AspitFood->hidden('originalShoriPhase', ['value' => $requestData['originalShoriPhase']]) ?>
<?= $this->AspitFood->hidden('transitionPhaseKubun', ['value' => '0']) /*0：何もしない  1：次のフェーズへ  2：前のフェーズへ*/ ?>
<?= $this->AspitFood->hidden('executeButtonId', ['value' => $requestData['executeButtonId']]) ?>
<?= $this->AspitFood->hidden('hidKigyoCd', ['value' => $requestData['hidKigyoCd']]) ?>
<?= $this->AspitFood->hidden('hidKigyoShokuzaiCd', ['value' => $requestData['hidKigyoShokuzaiCd']]) ?>
<?= $this->AspitFood->hidden('hidShiiresakiCd', ['value' => $requestData['hidShiiresakiCd']]) ?>
<?= $this->AspitFood->hidden('hidGyoshaShokuzaiCd', ['value' => $requestData['hidGyoshaShokuzaiCd']]) ?>
<?= $this->AspitFood->hidden('hidShokuzaiId', ['value' => $requestData['hidShokuzaiId']]) ?>
<?= $this->AspitFood->hidden('hidShokuzaiStatus', ['value' => $requestData['hidShokuzaiStatus']]) ?>
<?= $this->AspitFood->hidden('hidDataMode', ['value' => $dataMode->getCurrentDataMode()]) ?>
<?= $this->AspitFood->hidden('originalDataMode', ['value' => $dataMode->getOriginalDataMode()]) ?>
<?= $this->AspitFood->hidden('selfSubmitFlag', ['value' => '1']) ?>
<?= $this->AspitFood->hidden('shoninStatus', ['value' => $shokuzaiData['承認ステータス']]) ?>
<?= $this->AspitFood->hidden('modifiedFlag', ['value' => $requestData['modifiedFlag']]) ?>
<?= $this->AspitFood->hidden('modifiedFlagGyosha', ['value' => $requestData['modifiedFlagGyosha']]) ?>
<?= $this->AspitFood->hidden('oldDeliveryPatternCode', ['value' => $shokuzaiData['業者企業食材']['oldDeliveryPatternCode']]) ?>
<?= $this->AspitFood->hidden('oldHonbuDeliveryPatternCode', ['value' => $shokuzaiData['企業食材']['oldHonbuDeliveryPatternCode']]) ?>
<?= $this->AspitFood->hidden('oldAddDeliveryPatternCodeList', ['value' => join(',', $shokuzaiData['old追加配送ﾊﾟﾀｰﾝCDﾘｽﾄ'])]) ?>
<?= $this->AspitFood->hidden('oldAddHonbuDeliveryPatternCodeList', ['value' => join(',', $shokuzaiData['old本部追加配送ﾊﾟﾀｰﾝCDﾘｽﾄ'])]) ?>
<?= $this->AspitFood->hidden('prevHonbuTanka', ['value' => $shokuzaiData['業者企業食材']['prevHonbuTanka']]) ?>
<?= $this->AspitFood->hidden('prevTenpoTanka', ['value' => $shokuzaiData['業者企業食材']['prevTenpoTanka']]) ?>
<?= $this->AspitFood->hidden('prevNewPriceBeginDate', ['value' => $shokuzaiData['業者企業食材']['prevNewPriceBeginDate']]) ?>
<?= $this->AspitFood->hidden('prevNewHonbuTanka', ['value' => $shokuzaiData['業者企業食材']['prevNewHonbuTanka']]) ?>
<?= $this->AspitFood->hidden('prevNewTenpoTanka', ['value' => $shokuzaiData['業者企業食材']['prevNewTenpoTanka']]) ?>
<?= $this->AspitFood->hidden('prevHonbuTanka2', ['value' => $shokuzaiData['業者企業食材']['prevHonbuTanka2']]) ?>
<?= $this->AspitFood->hidden('prevTenpoTanka2', ['value' => $shokuzaiData['業者企業食材']['prevTenpoTanka2']]) ?>
<?= $this->AspitFood->hidden('prevNewHonbuTanka2', ['value' => $shokuzaiData['業者企業食材']['prevNewHonbuTanka2']]) ?>
<?= $this->AspitFood->hidden('prevNewTenpoTanka2', ['value' => $shokuzaiData['業者企業食材']['prevNewTenpoTanka2']]) ?>
<?= $this->AspitFood->hidden('prevHonbuTanka3', ['value' => $shokuzaiData['業者企業食材']['prevHonbuTanka3']]) ?>
<?= $this->AspitFood->hidden('prevTenpoTanka3', ['value' => $shokuzaiData['業者企業食材']['prevTenpoTanka3']]) ?>
<?= $this->AspitFood->hidden('prevNewHonbuTanka3', ['value' => $shokuzaiData['業者企業食材']['prevNewHonbuTanka3']]) ?>
<?= $this->AspitFood->hidden('prevNewTenpoTanka3', ['value' => $shokuzaiData['業者企業食材']['prevNewTenpoTanka3']]) ?>
<?= $this->AspitFood->hidden('prevHonbuTanka_Gyosha', ['value' => $shokuzaiData['業者企業食材']['prevHonbuTanka']]) ?>
<?= $this->AspitFood->hidden('prevTenpoTanka_Gyosha', ['value' => $shokuzaiData['業者企業食材']['prevTenpoTanka']]) ?>
<?= $this->AspitFood->hidden('prevNewPriceBeginDate_Gyosha', ['value' => $shokuzaiData['業者企業食材']['prevNewPriceBeginDate']]) ?>
<?= $this->AspitFood->hidden('prevNewHonbuTanka_Gyosha', ['value' => $shokuzaiData['業者企業食材']['prevNewHonbuTanka']]) ?>
<?= $this->AspitFood->hidden('prevNewTenpoTanka_Gyosha', ['value' => $shokuzaiData['業者企業食材']['prevNewTenpoTanka']]) ?>
<?= $this->AspitFood->hidden('prevHonbuTanka2_Gyosha', ['value' => $shokuzaiData['業者企業食材']['prevHonbuTanka2']]) ?>
<?= $this->AspitFood->hidden('prevTenpoTanka2_Gyosha', ['value' => $shokuzaiData['業者企業食材']['prevTenpoTanka2']]) ?>
<?= $this->AspitFood->hidden('prevNewHonbuTanka2_Gyosha', ['value' => $shokuzaiData['業者企業食材']['prevNewHonbuTanka2']]) ?>
<?= $this->AspitFood->hidden('prevNewTenpoTanka2_Gyosha', ['value' => $shokuzaiData['業者企業食材']['prevNewTenpoTanka2']]) ?>
<?= $this->AspitFood->hidden('prevHonbuTanka3_Gyosha', ['value' => $shokuzaiData['業者企業食材']['prevHonbuTanka3']]) ?>
<?= $this->AspitFood->hidden('prevTenpoTanka3_Gyosha', ['value' => $shokuzaiData['業者企業食材']['prevTenpoTanka3']]) ?>
<?= $this->AspitFood->hidden('prevNewHonbuTanka3_Gyosha', ['value' => $shokuzaiData['業者企業食材']['prevNewHonbuTanka3']]) ?>
<?= $this->AspitFood->hidden('prevNewTenpoTanka3_Gyosha', ['value' => $shokuzaiData['業者企業食材']['prevNewTenpoTanka3']]) ?>
<?= $this->AspitFood->hidden('fileId1_Gyosha', ['value' => $shokuzaiData['企業食材']['fileId1_Gyosha']]) ?>
<?= $this->AspitFood->hidden('fileId2_Gyosha', ['value' => $shokuzaiData['企業食材']['fileId2_Gyosha']]) ?>
<?= $this->AspitFood->hidden('fileId3_Gyosha', ['value' => $shokuzaiData['企業食材']['fileId3_Gyosha']]) ?>
<?= $this->AspitFood->hidden('addNewPriceFlag', ['value' => $shokuzaiData['業者企業食材']['addNewPriceFlag']]) ?>
<?= $this->AspitFood->hidden('updateDateTime', ['value' => key_exists('updateDateTime', $requestData) ? $requestData['updateDateTime'] : '']) ?>
<?= $this->AspitFood->hidden('hanseihinOnlyFlag', ['value' => $requestData['hanseihinOnlyFlag']]) ?>

    <div class="criteria-area">

        <?php if ($shoninStatus !== ''): ?>
            <?php /* 承認モード かつ 二段階承認を使用する企業 である場合のみ表示 */ ?>
            <table id="shoninStatusTable" class="criteria-table">
                <tr>
                    <td class="criteria-cell-label">承認ステータス</td>
                    <td class="cell-criteria-field">
                        <?= h($shoninStatus) ?>
                    </td>
                    <?php if ($requestData['差し戻しID']): ?>
                        <?php /* 差し戻しユーザ情報がセットされていれば差し戻し情報の表示 */ ?>
                        <td class="criteria-cell-label"><?= h($shoninStatus === '差し戻し' ? '最終承認' : '前回') ?>差し戻しユーザ</td>
                        <td class="cell-criteria-field">
                            <?= h($requestData['差し戻しID']) ?>
                            <?= $this->AspitFood->hidden('差し戻しID', ['value' => $requestData['差し戻しID']]) ?>
                        </td>
                    <?php endif; ?>
                </tr>
                <?php if ($requestData['差し戻し理由']): ?>
                    <tr>
                        <td class="criteria-cell-label"><?= h($shoninStatus === '差し戻し' ? '最終承認' : '前回') ?>差し戻し理由</td>
                        <td class="cell-criteria-field" colspan="3">
                            <?= h($requestData['差し戻し理由']) ?>
                            <?= $this->AspitFood->hidden('差し戻し理由', ['value' => $requestData['差し戻し理由']]) ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </table>
        <?php endif; ?>

        <?php /* 仕入先企業食材のときはタブ無し */ ?>
        <?php if (!$isShiiresakiKigyoShokuzai && !$isFirstShonin): ?>
            <div id="tabButtonContainer" class="criteria-tab-area flexbox-flex-start">
                <div id="criteriaTab_base" class="criteria-tab-item criteria-tab-item-on">基本情報</div>
                <div id="criteriaTab_recipe" class="criteria-tab-item criteria-tab-item-off">レシピ情報</div>
                <?php if ($deliveryBumonTabVisibleFlag): ?>
                    <div id="criteriaTab_delivery" class="criteria-tab-item criteria-tab-item-off">配送部門情報</div>
                <?php endif; ?>
                <div class="criteria-tab-after"></div>
            </div>
        <?php endif; ?>

        <div id="criteriaTabContent_base" <?= h($isShiiresakiKigyoShokuzai || $isFirstShonin ? '' : 'class=criteria-tab-content') ?>>
            <?= $this->AspitFood->hidden('settingFlag2', ['value' => $shokuzaiData['業者企業食材']['settingFlag2']]) ?>
            <?= $this->AspitFood->hidden('settingFlag3', ['value' => $shokuzaiData['業者企業食材']['settingFlag3']]) ?>
            <?= $this->AspitFood->hidden('fileId1', ['value' => $shokuzaiData['企業食材']['fileId1']]) ?>
            <?= $this->AspitFood->hidden('fileId2', ['value' => $shokuzaiData['企業食材']['fileId2']]) ?>
            <?= $this->AspitFood->hidden('fileId3', ['value' => $shokuzaiData['企業食材']['fileId3']]) ?>
            <div id="actionResetCriteria_base" class="reset-criteria-button text-button">
                <?= $this->AspitFood->resetIcon(); ?>入力リセット
            </div>

            <?php if (!ShoriMode::isInsert($requestData['hidShoriMode']) && !$isShiiresakiKigyoShokuzai && $shokuzaiData['企業食材']['hanseihinKubun'] !== '1'): ?>
                <?php if ($requestData['hidShoriMode'] === ShoriMode::SHONIN): ?>
                    <div class="shokuzai-cell-information">
                        <label class="cell_field shokuzai-cell-default"></label><span
                                class="cell_span">：&nbsp;&nbsp; 承認が必要な項目の現在設定情報</span>
                        <label class="cell_field shokuzai-cell-changed"></label><span
                                class="cell_span">：&nbsp;&nbsp; 前回と内容が異なる項目</span>
                        <label class="cell_field shokuzai-cell-caution"></label><span
                                class="cell_span">：&nbsp;&nbsp; 前回と内容が異なる項目（注意項目）</span>
                    </div>
                <?php else: ?>
                    <div class="shokuzai-cell-information">
                        <label class="cell_field shokuzai-cell-default"></label><span
                                class="cell_span">：&nbsp;&nbsp; 仕入先での設定情報</span>
                        <label class="cell_field shokuzai-cell-changed"></label><span
                                class="cell_span">：&nbsp;&nbsp; 仕入先と内容が異なる項目</span>
                        <label class="cell_field shokuzai-cell-caution"></label><span
                                class="cell_span">：&nbsp;&nbsp; 仕入先と内容が異なる項目（注意項目）</span>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <table id="baseTable" class="criteria-table">
                <colgroup id="baseTableColGroup">
                    <col>
                    <col>
                    <col>
                </colgroup>
                <tr>
                    <td class="criteria-cell-label table-cell-center" colspan="3">
                        <label class="table-title">
                            <?= h($isShiiresakiKigyoShokuzai ? '企業食材情報' : '基本設定') ?>
                        </label>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        <label>企業食材コード</label>
                        <?php if ((ShoriMode::isInsert($requestData['hidShoriMode']) ||
                                ($requestData['hidShoriMode'] === ShoriMode::SHONIN && $dataMode->getCurrentDataMode() === DataMode::INSERT_NOT_EXISTS &&
                                    (!$isTmpGyoshaKigyoShokuzai || !$registerRule->isAutoNumberRange()))) && !$isShiiresakiKigyoShokuzai): ?>
                            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                        <?php endif; ?>
                    </td>
                    <td class="cell-criteria-field" colspan="2">
                        <?php if ((ShoriMode::isInsert($requestData['hidShoriMode']) ||
                                ($requestData['hidShoriMode'] === ShoriMode::SHONIN && $dataMode->getCurrentDataMode() === DataMode::INSERT_NOT_EXISTS &&
                                    (!$isTmpGyoshaKigyoShokuzai || !$registerRule->isAutoNumberRange()))) && !$isShiiresakiKigyoShokuzai): ?>
                            <span class="click-caution" data-label="企業食材コード"
                                  data-text="企業食材コードは重複登録できません。"><?= $this->AspitFood->cautionIcon() ?></span>
                            <span id="autoKigyoShokuzaiCode"
                                  class="display-none"><?= h($autoKigyoShokuzaiCode) ?></span>
                            <span class="kigyo-shokuzai-code-label">
                                <span id="prefixKigyoShokuzaiCode"><?php /* js制御により頭文字をセット */ ?></span>
                                <?= $this->AspitFood->text('kigyoShokuzaiCodeInput', 13,
                                    ['value' => $shokuzaiData['企業食材']['kigyoShokuzaiCode'], 'class' => 'alphabet numeric-13', 'data-validate' => 'stringCode']); ?>
                                <?= $this->AspitFood->hidden('kigyoShokuzaiCode', ['value' => $shokuzaiData['企業食材']['kigyoShokuzaiCode']]) ?>
                                <div id="actionKigyoShokuzaiExistsCheck" class="text-button shokuzai-input-button">登録状況確認
                                </div>
                                <span id="kigyoShokuzaiCodeValidation" class="form-input-validation">（半角13文字以内）</span>
                                <span class="form-input-information">貴社の食材管理番号を入力します。</span>
                            </span>
                        <?php else: ?>
                            <?= h($shokuzaiData['企業食材']['kigyoShokuzaiCode']); ?>
                            <?= $this->AspitFood->hidden('kigyoShokuzaiCode', ['value' => $shokuzaiData['企業食材']['kigyoShokuzaiCode']]) ?>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        <label>企業食材名称</label>
                        <?php if (!$isShiiresakiKigyoShokuzai): ?>
                            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                        <?php endif; ?>
                    </td>
                    <?php if ($requestData['hidShoriMode'] !== ShoriMode::SHONIN || $dataMode->getCurrentDataMode() === DataMode::INSERT_NOT_EXISTS): ?>
                        <td class="cell-criteria-field" colspan="2">
                            <?php if ($isShiiresakiKigyoShokuzai): ?>
                                <?= h($shokuzaiData['企業食材']['kigyoShokuzaiName']); ?>
                                <?= $this->AspitFood->hidden('kigyoShokuzaiName', ['value' => $shokuzaiData['企業食材']['kigyoShokuzaiName']]) ?>
                            <?php else: ?>
                                <?= $this->AspitFood->text('kigyoShokuzaiName', 50,
                                    ['value' => $shokuzaiData['企業食材']['kigyoShokuzaiName'], 'class' => 'text-30', 'data-validate' => 'string', 'placeholder' => 'カットキャベツ']); ?>
                                <span class="form-input-validation">（全角25文字以内）</span>
                                <span class="form-input-information">貴社側で管理する食材名称を入力します。</span>
                            <?php endif; ?>
                        </td>
                    <?php else: ?>
                        <td class="cell-criteria-field  <?= h($functionGetCellColorClass($shokuzaiData['企業食材']['kigyoShokuzaiName'], $shokuzaiData['業者企業食材']['kigyoShokuzaiName_Gyosha'], $cellColorFlag)) ?>">
                            <?= $this->AspitFood->text('kigyoShokuzaiName', 50,
                                ['value' => $shokuzaiData['企業食材']['kigyoShokuzaiName'], 'class' => 'text-30', 'data-validate' => 'string', 'placeholder' => 'カットキャベツ']); ?>
                            <span class="form-input-validation">（全角25文字以内）</span>
                        </td>
                        <td class="cell-criteria-field date-format shokuzai-cell-default">
                            <?= h($shokuzaiData['業者企業食材']['kigyoShokuzaiName_Gyosha']) ?>
                            <?= $this->AspitFood->hidden('kigyoShokuzaiName_Gyosha', ['value' => $shokuzaiData['業者企業食材']['kigyoShokuzaiName_Gyosha']]) ?>
                        </td>
                    <?php endif; ?>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        <label>企業食材ｶﾅ名称</label>
                        <?php if (!$isShiiresakiKigyoShokuzai): ?>
                            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                        <?php endif; ?>
                    </td>
                    <?php if ($requestData['hidShoriMode'] !== ShoriMode::SHONIN || $dataMode->getCurrentDataMode() === DataMode::INSERT_NOT_EXISTS): ?>
                        <td class="cell-criteria-field" colspan="2">
                            <?php if ($isShiiresakiKigyoShokuzai): ?>
                                <?= h($shokuzaiData['企業食材']['kigyoShokuzaiKana']); ?>
                                <?= $this->AspitFood->hidden('kigyoShokuzaiKana', ['value' => $shokuzaiData['企業食材']['kigyoShokuzaiKana']]) ?>
                            <?php else: ?>
                                <?= $this->AspitFood->text('kigyoShokuzaiKana', 30,
                                    ['value' => $shokuzaiData['企業食材']['kigyoShokuzaiKana'], 'class' => 'text-30', 'placeholder' => 'ｶｯﾄｷｬﾍﾞﾂ', 'data-validate' => 'hankaku']); ?>
                                <span class="form-input-validation">（半角ｶﾅ30文字以内）</span>
                                <span class="click-information" data-label="企業食材ｶﾅ名称"
                                      data-text="半角ｶﾅ文字は、文字入力後にキーボードの「F8」を押すと変換されます。"><?= $this->AspitFood->questionIcon() ?></span>
                            <?php endif; ?>
                        </td>
                    <?php else: ?>
                        <td class="cell-criteria-field  <?= h($functionGetCellColorClass($shokuzaiData['企業食材']['kigyoShokuzaiKana'], $shokuzaiData['業者企業食材']['kigyoShokuzaiKana_Gyosha'], $cellColorFlag)) ?>">
                            <?= $this->AspitFood->text('kigyoShokuzaiKana', 30,
                                ['value' => $shokuzaiData['企業食材']['kigyoShokuzaiKana'], 'class' => 'text-30', 'placeholder' => 'ｶｯﾄｷｬﾍﾞﾂ', 'data-validate' => 'hankaku']); ?>
                            <span class="click-information" data-label="企業食材ｶﾅ名称"
                                  data-text="半角ｶﾅ文字は、文字入力後にキーボードの「F8」を押すと変換されます。"><?= $this->AspitFood->questionIcon() ?></span>
                        </td>
                        <td class="cell-criteria-field date-format shokuzai-cell-default">
                            <?= h($shokuzaiData['業者企業食材']['kigyoShokuzaiKana_Gyosha']) ?>
                            <?= $this->AspitFood->hidden('kigyoShokuzaiKana_Gyosha', ['value' => $shokuzaiData['業者企業食材']['kigyoShokuzaiKana_Gyosha']]) ?>
                        </td>
                    <?php endif; ?>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        <label>半製品区分</label>
                    </td>
                    <td class="cell-criteria-field" colspan="2">
                        <?php if (ShoriMode::isInsert($requestData['hidShoriMode']) && $requestData['hanseihinOnlyFlag'] === '0'): ?>
                            <?= $this->AspitFood->select('hanseihinKubun', $kubunData['hanseihinKubun'],
                                ['value' => $shokuzaiData['企業食材']['hanseihinKubun'], 'class' => 'width-select-short']) ?>
                        <?php else: ?>
                            <?php $hanseihinKubun = $requestData['hanseihinOnlyFlag'] === '1' ? HanseihinKubun::HANSEIHIN : $shokuzaiData['企業食材']['hanseihinKubun'] ?>
                            <?= h($kubunData['hanseihinKubun'][$hanseihinKubun]) ?>
                            <?= $this->AspitFood->hidden('hanseihinKubun', ['value' => $hanseihinKubun]) ?>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label<?= h($isShiiresakiKigyoShokuzai ? '' : '-search') ?>"
                        id="daibunruiSearch">
                        <?php if (!$isShiiresakiKigyoShokuzai): ?>
                            <span>大分類<?= $this->AspitFood->loupeIcon(); ?></span>
                            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                        <?php else: ?>
                            大分類
                        <?php endif; ?>
                    </td>
                    <?php if ($requestData['hidShoriMode'] !== ShoriMode::SHONIN || $dataMode->getCurrentDataMode() === DataMode::INSERT_NOT_EXISTS): ?>
                        <td class="cell-criteria-field" colspan="2">
                            <?php if ($isShiiresakiKigyoShokuzai): ?>
                                <?= h($shokuzaiData['企業食材']['daibunruiName']) ?>
                                <?= $this->AspitFood->hidden('daibunruiCode', ['value' => $shokuzaiData['企業食材']['daibunruiCode']]) ?>
                            <?php else: ?>
                                <select name="daibunruiCode" id="daibunruiCode" class="width-select"></select>
                                <span class="form-input-information">登録する食材の分類を選択します。</span>
                                <span class="click-information" data-label="大分類"
                                      data-text="登録する食材がどの分類に属するのか選択してください。「必須」表示がある場合は、選択必須です。仕入の分類に反映されます。"><?= $this->AspitFood->questionIcon() ?></span>
                            <?php endif; ?>
                            <?= $this->AspitFood->hidden('daibunruiName', ['value' => $shokuzaiData['企業食材']['daibunruiName']]) ?>
                        </td>
                    <?php else: ?>
                        <td class="cell-criteria-field  <?= h($functionGetCellColorClass($shokuzaiData['企業食材']['daibunruiCode'], $shokuzaiData['業者企業食材']['daibunruiCode_Gyosha'], $cellColorFlag)) ?>">
                            <select name="daibunruiCode" id="daibunruiCode" class="width-select"></select>
                            <span class="click-information" data-label="大分類"
                                  data-text="登録する食材がどの分類に属するのか選択してください。「必須」表示がある場合は、選択必須です。仕入の分類に反映されます。"><?= $this->AspitFood->questionIcon() ?></span>
                            <?= $this->AspitFood->hidden('daibunruiName', ['value' => $shokuzaiData['企業食材']['daibunruiName']]) ?>
                        </td>
                        <td class="cell-criteria-field date-format shokuzai-cell-default">
                            <?= h($shokuzaiData['業者企業食材']['daibunruiName_Gyosha']) ?>
                            <?= $this->AspitFood->hidden('daibunruiName_Gyosha', ['value' => $shokuzaiData['業者企業食材']['daibunruiName_Gyosha']]) ?>
                            <?= $this->AspitFood->hidden('daibunruiCode_Gyosha', ['value' => $shokuzaiData['業者企業食材']['daibunruiCode_Gyosha']]) ?>
                        </td>
                    <?php endif; ?>
                </tr>
                <?php if ($chubunruiExistsFlag): ?>
                    <tr>
                        <td class="criteria-cell-label<?= h($isShiiresakiKigyoShokuzai ? '' : '-search') ?>"
                            id="chubunruiSearch">
                            <?php if (!$isShiiresakiKigyoShokuzai): ?>
                                <span>中分類<?= $this->AspitFood->loupeIcon(); ?></span>
                                <?= $this->AspitFood->requiredIcon(['id' => 'chubunruiRequired', 'white' => true, 'class' => 'required-icon ' . ($registerRule->isRequiredChubunrui() ? '' : 'display-none')]); ?>
                            <?php else: ?>
                                中分類
                            <?php endif; ?>
                            <?= $this->AspitFood->hidden('chubunruiName', ['value' => $shokuzaiData['企業食材']['chubunruiName']]) ?>
                        </td>
                        <?php if ($requestData['hidShoriMode'] !== ShoriMode::SHONIN || $dataMode->getCurrentDataMode() === DataMode::INSERT_NOT_EXISTS): ?>
                            <td class="cell-criteria-field" colspan="2">
                                <?php if ($isShiiresakiKigyoShokuzai): ?>
                                    <?= h($shokuzaiData['企業食材']['chubunruiCode'] === '0' ? '選択無し' : $shokuzaiData['企業食材']['chubunruiName']) ?>
                                    <?= $this->AspitFood->hidden('chubunruiCode', ['value' => $shokuzaiData['企業食材']['chubunruiCode']]) ?>
                                <?php else: ?>
                                    <select name="chubunruiCode" id="chubunruiCode" class="width-select"></select>
                                    <span class="form-input-information">登録する食材の分類を選択します。</span>
                                <?php endif; ?>
                            </td>
                        <?php else: ?>
                            <td class="cell-criteria-field  <?= h($functionGetCellColorClass($shokuzaiData['企業食材']['chubunruiCode'], $shokuzaiData['業者企業食材']['chubunruiCode_Gyosha'], $cellColorFlag)) ?>">
                                <select name="chubunruiCode" id="chubunruiCode" class="width-select"></select>
                            </td>
                            <td class="cell-criteria-field date-format shokuzai-cell-default">
                                <?= h($shokuzaiData['業者企業食材']['chubunruiName_Gyosha']) ?>
                                <?= $this->AspitFood->hidden('chubunruiName_Gyosha', ['value' => $shokuzaiData['業者企業食材']['chubunruiName_Gyosha']]) ?>
                                <?= $this->AspitFood->hidden('chubunruiCode_Gyosha', ['value' => $shokuzaiData['業者企業食材']['chubunruiCode_Gyosha']]) ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endif; ?>
                <?php if (!$isShiiresakiKigyoShokuzai): ?>
                    <tr class="shokuzai-only">
                        <td class="criteria-cell-label">
                            <label>取扱開始日</label>
                            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                        </td>
                        <?php if (ShoriMode::isInsert($requestData['hidShoriMode'])): ?>
                            <td class="cell-criteria-field date-format" colspan="2">
                                <?= $this->AspitFood->nengappi('handlingDateStart', '1900', $maxYear, h($shokuzaiData['企業食材']['handlingDateStart']), ['unlimitedYear' => true, 'data-validate' => 'date']); ?>
                                <span class="form-input-information">食材の取引開始日を入力します。</span>
                                <span class="click-information" data-label="取扱開始日"
                                      data-text="注文や伝票登録は取扱開始日以降可能です。"><?= $this->AspitFood->questionIcon() ?></span>
                            </td>
                        <?php else: ?>
                            <td class="cell-criteria-field date-format <?= h($functionGetCellColorClass($shokuzaiData['企業食材']['handlingDateStart'], $shokuzaiData['業者企業食材']['handlingDateStart_Gyosha'], $cellColorFlag)) ?>">
                                <?= $this->AspitFood->nengappi('handlingDateStart', $minYear, $maxYear, h($shokuzaiData['企業食材']['handlingDateStart']), ['unlimitedYear' => true, 'data-validate' => 'date']); ?>
                                <span class="click-information" data-label="取扱開始日"
                                      data-text="注文や伝票登録は取扱開始日以降可能です。"><?= $this->AspitFood->questionIcon() ?></span>
                                <div id="handlingDateStartCaution" class="caution-alert display-none">
                                    仕入先取扱開始日より前の日付が入力されています。ご注意ください。
                                </div>
                            </td>
                            <td class="cell-criteria-field date-format shokuzai-cell-default">
                                <?php if ($shokuzaiData['業者企業食材']['handlingDateStart_Gyosha'] !== ''): ?>
                                    <?= h(date_create_immutable($shokuzaiData['業者企業食材']['handlingDateStart_Gyosha'])->format(DateTimeUtility::DATE_JP)) ?>
                                <?php endif; ?>
                                <?= $this->AspitFood->hidden('handlingDateStart_Gyosha', ['value' => $shokuzaiData['業者企業食材']['handlingDateStart_Gyosha']]) ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                    <tr class="shokuzai-only">
                        <td class="criteria-cell-label">
                            <label>取扱終了日</label>
                        </td>
                        <?php if ($requestData['hidShokuzaiId'] === "0"): ?>
                            <td class="cell-criteria-field date-format" colspan="2">
                                <?= $this->AspitFood->nengappi('handlingDateEnd', $minYear, $maxYear, $shokuzaiData['企業食材']['handlingDateEnd'], ['prependBlank' => true, 'unlimitedYear' => true, 'data-validate' => 'date']); ?>
                                <span class="form-input-information">食材の取引終了日を入力します。</span>
                                <span class="click-information" data-label="取扱終了日"
                                      data-text="取引終了日以降は、発注画面や伝票登録画面に該当食材が表示されなくなります。"><?= $this->AspitFood->questionIcon() ?></span>
                            </td>
                        <?php else: ?>
                            <td class="cell-criteria-field date-format <?= h($functionGetCellColorClass($shokuzaiData['企業食材']['handlingDateEnd'], $shokuzaiData['業者企業食材']['handlingDateEnd_Gyosha'], $cellColorFlag)) ?>">
                                <?= $this->AspitFood->nengappi('handlingDateEnd', $minYear, $maxYear, h($shokuzaiData['企業食材']['handlingDateEnd']), ['prependBlank' => true, 'unlimitedYear' => true, 'data-validate' => 'date']); ?>
                                <span class="click-information" data-label="取扱終了日"
                                      data-text="取引終了日以降は、発注画面や伝票登録画面に該当食材が表示されなくなります。"><?= $this->AspitFood->questionIcon() ?></span>
                                <div id="handlingDateEndCaution" class="caution-alert display-none">
                                    仕入先取扱終了日より後の日付が入力されています。ご注意ください。
                                </div>
                            </td>
                            <td class="cell-criteria-field date-format shokuzai-cell-default">
                                <?php if ($shokuzaiData['業者企業食材']['handlingDateEnd_Gyosha'] !== ''): ?>
                                    <?= h(date_create_immutable($shokuzaiData['業者企業食材']['handlingDateEnd_Gyosha'])->format(DateTimeUtility::DATE_JP)) ?>
                                <?php endif; ?>
                                <?= $this->AspitFood->hidden('handlingDateEnd_Gyosha', ['value' => $shokuzaiData['業者企業食材']['handlingDateEnd_Gyosha']]) ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endif; ?>
                <tr>
                    <td class="criteria-cell-label">
                        <label>仕入区分</label>
                    </td>
                    <td class="cell-criteria-field" colspan="2">
                        <?php if ($isShiiresakiKigyoShokuzai || $isFirstShonin): ?>
                            <?= h($kubunData['shiireKubun'][$shokuzaiData['企業食材']['shiireKubun']]) ?>
                            <?= $this->AspitFood->hidden('shiireKubun', ['value' => $shokuzaiData['企業食材']['shiireKubun']]) ?>
                        <?php else: ?>
                            <?= $this->AspitFood->select('shiireKubun', $kubunData['shiireKubun'],
                                ['class' => 'width-select-short', 'value' => $shokuzaiData['企業食材']['shiireKubun']]) ?>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        <label>経費区分</label>
                    </td>
                    <td class="cell-criteria-field" colspan="2">
                        <?php if ($isShiiresakiKigyoShokuzai || $isFirstShonin): ?>
                            <?= h($kubunData['expensesKubun'][$shokuzaiData['企業食材']['expensesKubun']]) ?>
                            <?= $this->AspitFood->hidden('expensesKubun', ['value' => $shokuzaiData['企業食材']['expensesKubun']]) ?>
                        <?php else: ?>
                            <?= $this->AspitFood->select('expensesKubun', $kubunData['expensesKubun'],
                                ['class' => 'width-select-short', 'value' => $shokuzaiData['企業食材']['expensesKubun']]) ?>
                            <span class="form-input-information">食材の経費区分を選択します。</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php if ($masterSettingData['企業修正']['食の安心情報ｻｰﾋﾞｽ使用区分'] === '1'): ?>
                    <tr class="shokuzai-only">
                        <td class="criteria-cell-label">
                            <label>商品情報管理区分</label>
                        </td>
                        <td class="cell-criteria-field" colspan="2">
                            <?php if ($isShiiresakiKigyoShokuzai): ?>
                                <?= h($kubunData['infoKanriKubun'][$shokuzaiData['企業食材']['infoKanriKubun']]) ?>
                                <?= $this->AspitFood->hidden('infoKanriKubun', ['value' => $shokuzaiData['企業食材']['infoKanriKubun']]) ?>
                            <?php else: ?>
                                <span id="infoKanriInput">
                                    <?= $this->AspitFood->radio('infoKanriKubunInput', $kubunData['infoKanriKubun'],
                                        ['val' => $shokuzaiData['企業食材']['infoKanriKubun']]) ?>
                                </span>
                                <span id="infoKanriLabel"
                                      class="display-none"><?= h($kubunData['infoKanriKubun'][$shokuzaiData['企業食材']['infoKanriKubun']]) ?></span>
                                <?= $this->AspitFood->hidden('infoKanriKubun', ['value' => $shokuzaiData['企業食材']['infoKanriKubun']]) ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?= $this->AspitFood->hidden('infoKanriKubun', ['value' => $shokuzaiData['企業食材']['infoKanriKubun']]) ?>
                <?php endif; ?>
                <?php if (count($tanabanData) > 1): ?>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>棚番</label>
                        </td>
                        <td class="cell-criteria-field" colspan="2">
                            <?php if ($isShiiresakiKigyoShokuzai || $isFirstShonin): ?>
                                <?= h($shokuzaiData['企業食材']['tanabanCode'] === '0' ? '選択無し' : $tanabanData[$shokuzaiData['企業食材']['tanabanCode']]) ?>
                                <?= $this->AspitFood->hidden('tanabanCode', ['value' => $shokuzaiData['企業食材']['tanabanCode']]) ?>
                            <?php else: ?>
                                <?= $this->AspitFood->select('tanabanCode', $tanabanData,
                                    ['class' => 'width-select', 'value' => $shokuzaiData['企業食材']['tanabanCode']]) ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <tr>
                    <td class="criteria-cell-label">
                        <label>PB/NB区分</label>
                    </td>
                    <td class="cell-criteria-field" colspan="2">
                        <?php if ($isShiiresakiKigyoShokuzai || $isFirstShonin): ?>
                            <?= h($kubunData['brandKubun'][$shokuzaiData['企業食材']['brandKubun']]) ?>
                            <?= $this->AspitFood->hidden('brandKubun', ['value' => $shokuzaiData['企業食材']['brandKubun']]) ?>
                        <?php else: ?>
                            <?= $this->AspitFood->select('brandKubun', $kubunData['brandKubun'],
                                ['class' => 'width-select-short', 'value' => $shokuzaiData['企業食材']['brandKubun']]) ?>
                            <span class="form-input-information">PB（プライベートブランド）商品かNB（ナショナルブランド）商品か選択します。</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php if (in_array($masterSettingData['発注基本']['食材特殊フォーマット使用フラグ'], ['1', '2'])): ?>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>自社管理項目</label>
                        </td>
                        <td class="cell-criteria-field" colspan="2">
                            <?php if ($isShiiresakiKigyoShokuzai || $isFirstShonin): ?>
                                <?= h($shokuzaiData['企業食材']['jishaKanriItem']) ?>
                                <?= $this->AspitFood->hidden('jishaKanriItem', ['value' => $shokuzaiData['企業食材']['jishaKanriItem']]) ?>
                            <?php else: ?>
                                <?= $this->AspitFood->text('jishaKanriItem', 50,
                                    ['class' => 'text-30', 'value' => $shokuzaiData['企業食材']['jishaKanriItem']]); ?>
                                <span class="form-input-validation">（全角25文字または半角50文字以内）</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?= $this->AspitFood->hidden('jishaKanriItem', ['value' => $shokuzaiData['企業食材']['jishaKanriItem']]) ?>
                <?php endif; ?>
                <?php if ($masterSettingData['発注基本']['食材特殊フォーマット使用フラグ'] === '2'): ?>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>ロス管理対象区分</label>
                        </td>
                        <td class="cell-criteria-field" colspan="2">
                            <?php if ($isShiiresakiKigyoShokuzai || $isFirstShonin): ?>
                                <?= h($kubunData['lossKanriTargetKubun'][$shokuzaiData['企業食材']['lossKanriTargetKubun']]) ?>
                                <?= $this->AspitFood->hidden('lossKanriTargetKubun', ['value' => $shokuzaiData['企業食材']['lossKanriTargetKubun']]) ?>
                            <?php else: ?>
                                <?= $this->AspitFood->radio('lossKanriTargetKubun',
                                    $kubunData['lossKanriTargetKubun'],
                                    ['value' => $shokuzaiData['企業食材']['lossKanriTargetKubun']]) ?>
                                <span class="form-input-information">ロス管理対象かどうかの区分を設定します。</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?= $this->AspitFood->hidden('lossKanriTargetKubun', ['value' => $shokuzaiData['企業食材']['lossKanriTargetKubun']]) ?>
                <?php endif; ?>
                <?php if ($masterSettingData['発注ｺﾝﾄﾛｰﾙ']['小分け入力利用区分'] === '1'): ?>
                    <tr class="shokuzai-only">
                        <td class="criteria-cell-label">
                            <label>小分け対象区分</label>
                        </td>
                        <td class="cell-criteria-field" colspan="2">
                            <?php if ($isShiiresakiKigyoShokuzai || $isFirstShonin): ?>
                                <?= h($kubunData['kowakeTargetFlag'][$shokuzaiData['企業食材']['kowakeTargetFlag']]) ?>
                                <?= $this->AspitFood->hidden('kowakeTargetFlag', ['value' => $shokuzaiData['企業食材']['kowakeTargetFlag']]) ?>
                            <?php else: ?>
                                <?= $this->AspitFood->radio('kowakeTargetFlag', $kubunData['kowakeTargetFlag'],
                                    ['val' => $shokuzaiData['企業食材']['kowakeTargetFlag']]) ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?= $this->AspitFood->hidden('kowakeTargetFlag', ['value' => $shokuzaiData['企業食材']['kowakeTargetFlag']]) ?>
                <?php endif; ?>
            </table>
            <div class="div-blank"></div>
            <table class="criteria-table shokuzai-only">
                <?php if (ShoriMode::isInsert($requestData['hidShoriMode']) || $isShiiresakiKigyoShokuzai): ?>
                    <tr>
                        <td class="criteria-cell-label-search" id="shiiresakiSearch">
                            <span>仕入先名称<?= $this->AspitFood->loupeIcon(); ?></span>
                            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                        </td>
                        <td class="cell-criteria-field">
                            <select name="shiiresakiCode" id="shiiresakiCode" class="width-select"></select>
                            <?= $this->AspitFood->hidden('shiiresakiName', ['value' => $shokuzaiData['企業食材']['shiiresakiName']]) ?>
                            <span class="form-input-information">登録先の仕入企業を選択します。</span>
                        </td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td class="criteria-cell-label">
                            <label for="shiiresakiCode">仕入先名称</label>
                        </td>
                        <td class="cell-criteria-field">
                            <?= h($shokuzaiData['企業食材']['shiiresakiName']) ?>
                            <?= $this->AspitFood->hidden('shiiresakiName', ['value' => $shokuzaiData['企業食材']['shiiresakiName']]) ?>
                            <?= $this->AspitFood->hidden('shiiresakiCode', ['value' => $shokuzaiData['企業食材']['shiiresakiCode']]) ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php /* authority-input：更新権限有りの場合に表示、display-none authority-label：更新権限無しの場合に表示 */ ?>
                <tr>
                    <td class="criteria-cell-label">
                        <label>仕入先食材コード</label>
                        <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon authority-input']); ?>
                    </td>
                    <td class="cell-criteria-field">
                        <span class="authority-input">
                            <?= $this->AspitFood->text('gyoshaShokuzaiCodeInput', 13,
                                ['class' => 'alphabet numeric-13', 'data-validate' => 'stringCode', 'value' => $shokuzaiData['業者企業食材']['gyoshaShokuzaiCode'] === '0' ? '' : $shokuzaiData['業者企業食材']['gyoshaShokuzaiCode']]); ?>
                            <span class="form-input-validation">（半角13文字以内）</span>
                            <span class="form-input-information">仕入企業側の食材管理番号を入力します。</span>
                        </span>
                        <span class="display-none authority-label">
                            <?= h($shokuzaiData['業者企業食材']['gyoshaShokuzaiCode']) ?>
                            <?= $this->AspitFood->hidden('gyoshaShokuzaiCode', ['value' => $shokuzaiData['業者企業食材']['gyoshaShokuzaiCode']]) ?>
                        </span>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        <label>仕入先食材名称</label>
                        <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon authority-input']); ?>
                    </td>
                    <td class="cell-criteria-field">
                        <span class="authority-input">
                            <?= $this->AspitFood->text('gyoshaShokuzaiNameInput', 50,
                                ['class' => 'text-30', 'placeholder' => 'カットキャベツ', 'value' => $shokuzaiData['業者企業食材']['gyoshaShokuzaiName']]); ?>
                            <span class="form-input-validation">（全角25文字以内）</span>
                            <span class="form-input-information">仕入企業側で管理する食材名称を入力します。</span>
                        </span>
                        <span class="display-none authority-label">
                            <?= h($shokuzaiData['業者企業食材']['gyoshaShokuzaiName']) ?>
                            <?= $this->AspitFood->hidden('gyoshaShokuzaiName', ['value' => $shokuzaiData['業者企業食材']['gyoshaShokuzaiName']]) ?>
                        </span>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        <label>仕入先食材ｶﾅ名称</label>
                        <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon authority-input']); ?>
                    </td>
                    <td class="cell-criteria-field">
                        <span class="authority-input">
                            <?= $this->AspitFood->text('gyoshaShokuzaiKanaInput', 30,
                                ['class' => 'text-30', 'placeholder' => 'ｶｯﾄｷｬﾍﾞﾂ', 'data-validate' => 'hankaku', 'value' => $shokuzaiData['業者企業食材']['gyoshaShokuzaiKana']]); ?>
                            <span class="form-input-validation">（半角ｶﾅ30文字以内）</span>
                            <span class="click-information" data-label="仕入先食材ｶﾅ名称"
                                  data-text="半角ｶﾅ文字は、文字入力後にキーボードの「F8」を押すと変換されます。"><?= $this->AspitFood->questionIcon() ?></span>
                        </span>
                        <span class="display-none authority-label">
                            <?= h($shokuzaiData['業者企業食材']['gyoshaShokuzaiKana']) ?>
                            <?= $this->AspitFood->hidden('gyoshaShokuzaiKana', ['value' => $shokuzaiData['業者企業食材']['gyoshaShokuzaiKana']]) ?>
                        </span>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        <label>規格</label>
                    </td>
                    <td class="cell-criteria-field">
                        <span class="authority-input-kikaku">
                            <?= $this->AspitFood->text('kikakuNameInput', 20,
                                ['class' => 'text-20', 'placeholder' => '500g', 'value' => $shokuzaiData['企業食材']['kikakuName']]); ?>
                            <span class="form-input-validation">（全角10文字以内）</span>
                            <span class="form-input-information">商品の詳細情報を入力します。</span>
                        </span>
                        <span class="display-none authority-label-kikaku">
                            <?= h($shokuzaiData['企業食材']['kikakuName']) ?>
                            <?= $this->AspitFood->hidden('kikakuName', ['value' => $shokuzaiData['企業食材']['kikakuName']]) ?>
                        </span>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        <label>規格ｶﾅ名称</label>
                    </td>
                    <td class="cell-criteria-field">
                        <span class="authority-input-kikaku">
                            <?= $this->AspitFood->text('kikakuKanaInput', 20,
                                ['class' => 'text-20', 'placeholder' => '500g', 'data-validate' => 'hankaku', 'value' => $shokuzaiData['企業食材']['kikakuKana']]); ?>
                            <span class="form-input-validation">（半角ｶﾅ20文字以内）</span>
                            <span class="click-information" data-label="規格ｶﾅ名称"
                                  data-text="半角ｶﾅ文字は、文字入力後にキーボードの「F8」を押すと変換されます。"><?= $this->AspitFood->questionIcon() ?></span>
                        </span>
                        <span class="display-none authority-label-kikaku">
                            <?= h($shokuzaiData['企業食材']['kikakuKana']) ?>
                            <?= $this->AspitFood->hidden('kikakuKana', ['value' => $shokuzaiData['企業食材']['kikakuKana']]) ?>
                        </span>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        <label for="deliveryPatternCodeInput">配送パターン</label>
                    </td>
                    <td class="cell-criteria-field">
                        <span class="authority-input">
                            <select name="deliveryPatternCodeInput" id="deliveryPatternCodeInput"
                                    class="width-select"></select>
                            <span class="form-input-information">基本配送以外の配送パターンを設定する場合は選択します。</span>
                            <span class="click-information" data-label="配送パターン"
                                  data-text="配送パターンマスタで設定したパターンが表示されます。"><?= $this->AspitFood->questionIcon() ?></span>
                        </span>
                        <span class="display-none authority-label">
                            <?= h($shokuzaiData['業者企業食材']['deliveryPatternName']) ?>
                            <?= $this->AspitFood->hidden('deliveryPatternName', ['value' => $shokuzaiData['業者企業食材']['deliveryPatternName']]) ?>
                            <?= $this->AspitFood->hidden('deliveryPatternCode', ['value' => $shokuzaiData['業者企業食材']['deliveryPatternCode']]) ?>
                        </span>
                    </td>
                </tr>
                <tr id="addDeliveryPatternRow" class="display-none">
                    <td class="criteria-cell-label criteria-label-indent">
                        <label>追加配送パターン</label>
                    </td>
                    <td class="cell-criteria-field">
                        <div id="addDeliveryPatternCode">
                            <?= h(join(',', $shokuzaiData['追加配送ﾊﾟﾀｰﾝ名称ﾘｽﾄ'])) ?>
                        </div>
                        <span class="authority-input">
                                <span id="actionAddDeliveryPattern" class="text-button shokuzai-input-button">追加</span>
                                <span class="form-input-information">配送パターンを複数設定する場合は追加を押します。</span>
                            </span>
                        <?= $this->AspitFood->hidden('addDeliveryPatternCodeList', ['value' => join(',', $shokuzaiData['追加配送ﾊﾟﾀｰﾝCDﾘｽﾄ'])]) ?>
                        <?= $this->AspitFood->hidden('addDeliveryPatternNameList', ['value' => join(',', $shokuzaiData['追加配送ﾊﾟﾀｰﾝ名称ﾘｽﾄ'])]) ?>
                        <?= $this->AspitFood->hidden('hiddenAddDeliveryPatternName', ['value' => h(join(',', $shokuzaiData['追加配送ﾊﾟﾀｰﾝ名称ﾘｽﾄ']))]) ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        <label>温度帯</label>
                    </td>
                    <td class="cell-criteria-field">
                        <span class="authority-input">
                            <?= $this->AspitFood->select('temperatureZoneInput', $kubunData['temperatureZone'],
                                ['class' => 'width-select-short', 'value' => $shokuzaiData['業者企業食材'] ? $shokuzaiData['業者企業食材']['temperatureZone'] : '1']) ?>
                            <span class="form-input-information">食材によって温度帯が異なる場合は選択します。</span>
                        </span>
                        <span class="display-none authority-label">
                            <?= h($kubunData['temperatureZone'][$shokuzaiData['業者企業食材']['temperatureZone']]) ?>
                            <?= $this->AspitFood->hidden('temperatureZone', ['value' => $shokuzaiData['業者企業食材']['temperatureZone']]) ?>
                        </span>
                    </td>
                </tr>
                <?php if ($isShiiresakiKigyoShokuzai): ?>
                    <tr class="shokuzai-only">
                        <td class="criteria-cell-label">
                            <label>取扱開始日</label>
                        </td>
                        <td class="cell-criteria-field date-format" colspan="2">
                            <?= $this->AspitFood->nengappi('handlingDateStart', $minYear, $maxYear, h($shokuzaiData['企業食材']['handlingDateStart']), ['unlimitedYear' => true, 'data-validate' => 'date']); ?>
                            <span class="form-input-information">食材の取扱開始日を入力します。</span>
                            <span class="click-information" data-label="取扱開始日"
                                  data-text="取扱開始日以降でないと、伝票登録を行えません。"><?= $this->AspitFood->questionIcon() ?></span>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>取扱終了日</label>
                        </td>
                        <td class="cell-criteria-field date-format" colspan="2">
                            <?= $this->AspitFood->nengappi('handlingDateEnd', $minYear, $maxYear, h($shokuzaiData['企業食材']['handlingDateEnd']), ['prependBlank' => true, 'unlimitedYear' => true, 'data-validate' => 'date']); ?>
                            <span class="form-input-information">食材の取扱終了日を入力します。</span>
                            <span class="click-information" data-label="取扱終了日"
                                  data-text="食材の取引を終了する場合に終了日の入力をします。"><?= $this->AspitFood->questionIcon() ?></span>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php if ($masterSettingData['企業修正']['食材承認ルート設定使用段階'] !== '0'): ?>
                    <tr id="shoninRouteCodeRow"
                        class="<?= h($kigyoShiiresaki['shoninRouteUseKubun'] === '1' ? '' : 'display-none') ?>">
                        <td class="criteria-cell-label">
                            <label for="shoninRouteCodeInput">食材承認ルート</label>
                            <?php if ($requestData['hidShoriMode'] !== ShoriMode::SHONIN): ?>
                                <?php /* 承認時はラベル表示 */ ?>
                                <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                            <?php endif; ?>
                        </td>
                        <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['企業食材']['shoninRouteCode'], $shokuzaiData['企業食材']['prevShoninRouteCode'],
                            $requestData['hidShoriMode'] === ShoriMode::SHONIN && $dataMode->getCurrentDataMode() !== DataMode::INSERT_NOT_EXISTS)) ?>">
                            <?php if ($requestData['hidShoriMode'] !== ShoriMode::SHONIN): ?>
                                <select id="shoninRouteCodeInput" class="width-select"></select>
                                <span class="form-input-information">食材の承認ルートを設定します。</span>
                                <span class="click-information" data-label="食材承認ルート"
                                      data-text="初期値は貴社で設定した承認ルートとなります。"><?= $this->AspitFood->questionIcon() ?></span>
                            <?php else: ?>
                                <?= h($shoninRouteData[$shokuzaiData['企業食材']['shoninRouteCode']]) ?>
                            <?php endif; ?>
                            <?= $this->AspitFood->hidden('shoninRouteCode', ['value' => $shokuzaiData['企業食材']['shoninRouteCode']]) ?>
                            <?= $this->AspitFood->hidden('prevShoninRouteCode', ['value' => $shokuzaiData['企業食材']['prevShoninRouteCode']]) ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?= $this->AspitFood->hidden('shoninRouteCode', ['value' => $shokuzaiData['企業食材']['shoninRouteCode']]) ?>
                    <?= $this->AspitFood->hidden('prevShoninRouteCode', ['value' => $shokuzaiData['企業食材']['prevShoninRouteCode']]) ?>
                <?php endif; ?>
            </table>

            <?php
            //2価、3価の表示制御フラグ（N価使用区分の考慮はjs処理にて）
            $isEnableTanka2 = false;
            $isEnableTanka3 = false;
            if ($shokuzaiData['業者企業食材']) {
                if ($shokuzaiData['業者企業食材']['settingFlag2'] === '1') {
                    //単価２表示
                    $isEnableTanka2 = true;
                }
                if ($shokuzaiData['業者企業食材']['settingFlag3'] === '1') {
                    //単価２、３表示
                    $isEnableTanka3 = true;
                }
            }
            ?>

            <?php if (!ShoriMode::isInsert($requestData['hidShoriMode']) && !$isShiiresakiKigyoShokuzai && $shokuzaiData['企業食材']['hanseihinKubun'] !== '1'): ?>
                <?php if ($requestData['hidShoriMode'] === ShoriMode::SHONIN): ?>
                    <div class="shokuzai-cell-information">
                        <label class="cell_field shokuzai-cell-default"></label><span
                                class="cell_span">：&nbsp;&nbsp; 承認が必要な項目の現在設定情報</span>
                        <label class="cell_field shokuzai-cell-changed"></label><span
                                class="cell_span">：&nbsp;&nbsp; 前回と内容が異なる項目</span>
                        <label class="cell_field shokuzai-cell-caution"></label><span
                                class="cell_span">：&nbsp;&nbsp; 前回と内容が異なる項目（注意項目）</span>
                    </div>
                <?php else: ?>
                    <div class="shokuzai-cell-information">
                        <label class="cell_field shokuzai-cell-default"></label><span
                                class="cell_span">：&nbsp;&nbsp; 仕入先での設定情報</span>
                        <label class="cell_field shokuzai-cell-changed"></label><span
                                class="cell_span">：&nbsp;&nbsp; 仕入先と内容が異なる項目</span>
                        <label class="cell_field shokuzai-cell-caution"></label><span
                                class="cell_span">：&nbsp;&nbsp; 仕入先と内容が異なる項目（注意項目）</span>
                    </div>
                <?php endif; ?>
                <div class="authority-input-nPrice">
                    <div id="actionSettingNewPriceLayer"
                         class="text-button shokuzai-input-button <?= h($shokuzaiData['業者企業食材']['addNewPriceFlag'] === '0' ? '' : 'visibility-hidden') ?>">
                        新たな単価を設定する
                    </div>
                    <div id="currentTankaUpdate" class="text-button shokuzai-input-button">単価設定を上書き修正する</div>
                </div>
            <?php else: ?>
                <div class="div-blank"></div>
            <?php endif; ?>

            <table id="tankaTable" class="criteria-table criteria-table-unit-price shokuzai-only">
                <?php if (ShoriMode::isInsert($requestData['hidShoriMode']) || $isShiiresakiKigyoShokuzai): ?>
                    <tr>
                        <td class="criteria-cell-label table-cell-center " colspan="4">
                            <label>単価設定</label>
                        </td>
                    </tr>
                    <tr id="nPriceHeaderRow">
                        <td class="criteria-cell-label">
                            <label>単価の重複設定</label>
                        </td>
                        <td class="criteria-cell-label table-cell-center">
                            <div class="flexbox-space-between">
                                <div class="shokuzai-tanka-button text-button visibility-hidden">
                                    <?php /* flexboxによるレイアウト調整のためのダミー（表示されることはない） */ ?>
                                    単価削除
                                </div>
                                <div id="priceHeader1" class="price_header">単価</div>
                                <div id="actionAddTanka1"
                                     class="shokuzai-tanka-button text-button <?= h(!$isEnableTanka2 ? '' : 'visibility-hidden') ?>">
                                    単価追加
                                </div>
                            </div>
                        </td>
                        <td class="criteria-cell-label table-cell-center n-price-cell-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>">
                            <div class="flexbox-space-between n-price-item-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>">
                                <div id="actionDeleteTanka2"
                                     class="shokuzai-tanka-button text-button">
                                    単価削除
                                </div>
                                <div id="priceHeader2" class="price_header">単価２</div>
                                <div id="actionAddTanka2"
                                     class="shokuzai-tanka-button text-button <?= h(!$isEnableTanka3 ? '' : 'visibility-hidden') ?>">
                                    単価追加
                                </div>
                            </div>
                        </td>
                        <td class="criteria-cell-label table-cell-center n-price-cell-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>">
                            <div class="flexbox-space-between n-price-item-3 <?= h($isEnableTanka2 ? '' : 'display-none') ?>">
                                <div id="actionDeleteTanka3"
                                     class="shokuzai-tanka-button text-button flexbox-flex-start">
                                    単価削除
                                </div>
                                <div id="priceHeader_3" class="price_header">単価３</div>
                                <div class="shokuzai-tanka-button text-button visibility-hidden">
                                    <?php /* flexboxによるレイアウト調整のためのダミー（表示されることはない） */ ?>
                                    単価追加
                                </div>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>本部単価</label>
                            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                        </td>
                        <td class="cell-criteria-field price-row">
                            <?= $this->AspitFood->text('honbuTanka', 10, ['class' => 'numeric-9', 'placeholder' => '120', 'data-validate' => 'positiveNumeric']); ?>
                            <span class="form-input-validation">（整数7桁、小数2桁以内）</span>
                            <span class="click-information" data-label="本部単価"
                                  data-text="単価単位「1」あたりの価格を入力します。<br>（例1）単価単位が「個」の場合1個の価格<br>（例2）単価単位が「ケース」の場合、1ケースの価格"><?= $this->AspitFood->questionIcon() ?></span>
                        </td>
                        <td class="cell-criteria-field price-row-2 n-price-cell-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>">
                            <div class="n-price-item-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>">
                                <?= $this->AspitFood->text('honbuTanka2', 10, ['class' => 'numeric-9 validate-through', 'placeholder' => '120', 'data-validate' => 'positiveNumeric']); ?>
                                <span class="form-input-validation">（整数7桁、小数2桁以内）</span>
                            </div>
                        </td>
                        <td class="cell-criteria-field price-row-3 n-price-cell-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>">
                            <div class="n-price-item-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>">
                                <?= $this->AspitFood->text('honbuTanka3', 10, ['class' => 'numeric-9 validate-through', 'placeholder' => '120', 'data-validate' => 'positiveNumeric']); ?>
                                <span class="form-input-validation">（整数7桁、小数2桁以内）</span>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>店舗単価</label>
                            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                        </td>
                        <td class="cell-criteria-field">
                            <?= $this->AspitFood->text('tenpoTanka', 10, ['class' => 'numeric-9', 'placeholder' => '120', 'data-validate' => 'positiveNumeric']); ?>
                            （<span id="tenpoPrice"><?php /* js処理にて計算して自動設定 */ ?></span>）
                            <span class="click-information" data-label="店舗単価"
                                  data-text="特に指示がない場合は、本部単価と同じ単価を入力します。"><?= $this->AspitFood->questionIcon() ?></span>
                            <br>
                            <?= $this->AspitFood->select('tenpoTankaKubun', $kubunData['tankaKubun'], ['class' => 'width-select-short tanka-type validate-through', 'value' => $shokuzaiData['業者企業食材']['tenpoTankaKubun']]) ?>
                            <span class="form-input-validation tenpo-tanka-validation">（整数7桁、小数2桁以内）</span>
                        </td>
                        <td class="cell-criteria-field n-price-cell-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>">
                            <div class="n-price-item-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>">
                                <?= $this->AspitFood->text('tenpoTanka2', 10, ['class' => 'numeric-9 validate-through', 'placeholder' => '120', 'data-validate' => 'positiveNumeric']); ?>
                                （<span id="tenpoPrice2"><?php /* js処理にて計算して自動設定 */ ?></span>）
                                <br>
                                <?= $this->AspitFood->select('tenpoTankaKubun2', $kubunData['tankaKubun'], ['class' => 'width-select-short tanka-type validate-through', 'value' => $shokuzaiData['業者企業食材']['tenpoTankaKubun2']]) ?>
                                <span class="form-input-validation tenpo-tanka-validation">（整数7桁、小数2桁以内）</span>
                            </div>
                        </td>
                        <td class="cell-criteria-field n-price-cell-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>">
                            <div class="n-price-item-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>">
                                <?= $this->AspitFood->text('tenpoTanka3', 10, ['class' => 'numeric-9 validate-through', 'placeholder' => '120', 'data-validate' => 'positiveNumeric']); ?>
                                （<span id="tenpoPrice3"><?php /* js処理にて計算して自動設定 */ ?></span>）
                                <br>
                                <?= $this->AspitFood->select('tenpoTankaKubun3', $kubunData['tankaKubun'], ['class' => 'width-select-short tanka-type validate-through', 'value' => $shokuzaiData['業者企業食材']['tenpoTankaKubun3']]) ?>
                                <span class="form-input-validation tenpo-tanka-validation">（整数7桁、小数2桁以内）</span>
                            </div>
                        </td>
                    </tr>
                    <tr id="newPriceSettingRow">
                        <td class="criteria-cell-label">
                            <label>新単価設定</label>
                        </td>
                        <td class="cell-criteria-field date-format" colspan="4">
                            <div id="actionSettingNewPrice" class="text-button shokuzai-input-button">新たな単価を設定する</div>
                        </td>
                    </tr>
                    <tr id="newPriceBeginDateHeader" class="new-price-item display-none">
                        <td class="criteria-cell-label table-cell-center" colspan="4">
                            新単価設定
                        </td>
                    </tr>
                    <tr id="newPriceBeginDateRow" class="new-price-item display-none">
                        <td class="criteria-cell-label">
                            <label>新単価開始日</label>
                        </td>
                        <td class="cell-criteria-field date-format">
                            <?= $this->AspitFood->nengappi('newPriceBeginDate', $minYear, $maxYear,
                                $shokuzaiData['業者企業食材']['newPriceBeginDate'], ['unlimitedYear' => true, 'prependBlank' => true, 'data-validate' => 'date']); ?>
                        </td>
                        <td class="cell-criteria-field n-price-cell-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>"></td>
                        <td class="cell-criteria-field n-price-cell-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>"></td>
                    </tr>
                    <tr id="newHonbuTankaRow" class="new-price-item display-none">
                        <td class="criteria-cell-label">
                            <label>本部新単価</label>
                        </td>
                        <td class="cell-criteria-field">
                            <?= $this->AspitFood->text('newHonbuTanka', 10,
                                ['class' => 'numeric-9', 'placeholder' => '120', 'data-validate' => 'positiveNumeric']); ?>
                            <span class="form-input-validation">（整数7桁、小数2桁以内）</span>
                        </td>
                        <td class="cell-criteria-field n-price-cell-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>">
                            <div class="n-price-item-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>">
                                <?= $this->AspitFood->text('newHonbuTanka2', 10,
                                    ['class' => 'numeric-9 validate-through', 'placeholder' => '120', 'data-validate' => 'positiveNumeric']); ?>
                                <span class="form-input-validation">（整数7桁、小数2桁以内）</span>
                            </div>
                        </td>
                        <td class="cell-criteria-field n-price-cell-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>">
                            <div class="n-price-item-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>">
                                <?= $this->AspitFood->text('newHonbuTanka3', 10,
                                    ['class' => 'numeric-9 validate-through', 'placeholder' => '120', 'data-validate' => 'positiveNumeric']); ?>
                                <span class="form-input-validation">（整数7桁、小数2桁以内）</span>
                            </div>
                        </td>
                    </tr>
                    <tr id="newTenpoTankaRow" class="new-price-item display-none">
                        <td class="criteria-cell-label">
                            <label>店舗新単価</label>
                        </td>
                        <td class="cell-criteria-field">
                            <?= $this->AspitFood->text('newTenpoTanka', 10,
                                ['class' => 'numeric-9', 'placeholder' => '120', 'data-validate' => 'positiveNumeric']); ?>
                            （<span id="newTenpoPrice"><?php /* js処理にて計算して自動設定 */ ?></span>）
                            <br>
                            <?= $this->AspitFood->select('newTenpoTankaKubun', $kubunData['tankaKubun'], ['class' => 'width-select-short tanka-type validate-through', 'value' => $shokuzaiData['業者企業食材']['newTenpoTankaKubun']]) ?>
                            <span class="form-input-validation tenpo-tanka-validation">（整数7桁、小数2桁以内）</span>
                        </td>
                        <td class="cell-criteria-field n-price-cell-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>">
                            <div class="n-price-item-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>">
                                <?= $this->AspitFood->text('newTenpoTanka2', 10,
                                    ['class' => 'numeric-9 validate-through', 'placeholder' => '120', 'data-validate' => 'positiveNumeric']); ?>
                                （<span id="newTenpoPrice2"><?php /* js処理にて計算して自動設定 */ ?></span>）
                                <br>
                                <?= $this->AspitFood->select('newTenpoTankaKubun2', $kubunData['tankaKubun'], ['class' => 'width-select-short tanka-type validate-through', 'value' => $shokuzaiData['業者企業食材']['newTenpoTankaKubun2']]) ?>
                                <span class="form-input-validation tenpo-tanka-validation">（整数7桁、小数2桁以内）</span>
                            </div>
                        </td>
                        <td class="cell-criteria-field n-price-cell-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>">
                            <div class="n-price-item-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>">
                                <?= $this->AspitFood->text('newTenpoTanka3', 10,
                                    ['class' => 'numeric-9 validate-through', 'placeholder' => '120', 'data-validate' => 'positiveNumeric']); ?>
                                （<span id="newTenpoPrice3"><?php /* js処理にて計算して自動設定 */ ?></span>）
                                <br>
                                <?= $this->AspitFood->select('newTenpoTankaKubun3', $kubunData['tankaKubun'], ['class' => 'width-select-short tanka-type validate-through', 'value' => $shokuzaiData['業者企業食材']['newTenpoTankaKubun3']]) ?>
                                <span class="form-input-validation tenpo-tanka-validation">（整数7桁、小数2桁以内）</span>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="tanka-cell-blank"></td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label table-cell-center" colspan="4">
                            <label>その他情報</label>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label-search" id="hacchuUnitSearch">
                            <span>発注単位<?= $this->AspitFood->loupeIcon(); ?></span>
                            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                        </td>
                        <td class="cell-criteria-field">
                            <?= $this->AspitFood->select('hacchuUnit', $unitData, ['class' => 'width-select-middle']) ?>
                            <span class="click-information" data-label="発注単位"
                                  data-text="店舗が発注する際の単位です。"><?= $this->AspitFood->questionIcon() ?></span>
                        </td>
                        <td class="cell-criteria-field n-price-cell-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>">
                            <div class="n-price-item-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>">
                                <?= $this->AspitFood->select('hacchuUnit2', $unitData, ['class' => 'width-select-middle validate-through']) ?>
                                <span id="hacchuUnitSearch2"><?= $this->AspitFood->loupeIcon(); ?></span>
                            </div>
                        </td>
                        <td class="cell-criteria-field n-price-cell-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>">
                            <div class="n-price-item-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>">
                                <?= $this->AspitFood->select('hacchuUnit3', $unitData, ['class' => 'width-select-middle validate-through']) ?>
                                <span id="hacchuUnitSearch3"><?= $this->AspitFood->loupeIcon(); ?></span>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>発注入数</label>
                            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                        </td>
                        <td class="cell-criteria-field">
                        <span class="click-caution" data-label="発注入数"
                              data-text="発注単位と単価単位が同じ単位の場合は入数を1以外に設定しないでください。<br>(例)発注単位単価単位：ケース、入数：10の場合、注文画面で「1ケース」発注すると10ケースが届く注文になります。"><?= $this->AspitFood->cautionIcon() ?></span>
                            <?= $this->AspitFood->text('irisu', 10,
                                ['class' => 'numeric-9', 'data-validate' => 'positiveNumeric', 'value' => $shokuzaiData['業者企業食材']['irisu']]); ?>
                            <span class="form-input-validation">（整数6桁、小数3桁以内）</span>
                            <span class="click-information" data-label="発注入数"
                                  data-text="入数は「発注単位の中に単価単位が入っている数」です。<br>（例1）発注単位：ケース、単価単位：個、1ケース10個入の場合、入数10<br>（例2）発注単位：ケース、単価単位：ケース、1ケース10個入の場合、入数1"><?= $this->AspitFood->questionIcon() ?></span>
                        </td>
                        <td class="cell-criteria-field n-price-cell-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>">
                            <div class="n-price-item-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>">
                                <?= $this->AspitFood->text('irisu2', 10,
                                    ['class' => 'numeric-9', 'data-validate' => 'positiveNumeric', 'value' => $shokuzaiData['業者企業食材']['irisu2']]); ?>
                                <span class="form-input-validation">（整数6桁、小数3桁以内）</span>
                            </div>
                        </td>
                        <td class="cell-criteria-field n-price-cell-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>">
                            <div class="n-price-item-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>">
                                <?= $this->AspitFood->text('irisu3', 10,
                                    ['class' => 'numeric-9', 'data-validate' => 'positiveNumeric', 'value' => $shokuzaiData['業者企業食材']['irisu3']]); ?>
                                <span class="form-input-validation">（整数6桁、小数3桁以内）</span>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>備考</label>
                        </td>
                        <td class="cell-criteria-field">
                            <?= $this->AspitFood->textarea('memo', 5, ['class' => 'width-full', 'value' => $shokuzaiData['業者企業食材']['memo']]); ?>
                            <br>
                            <span class="form-input-validation">（全角50文字以内）</span>
                            <span class="click-information" data-label="備考"
                                  data-text="注意事項や商品の特徴など、自由に入力します。"><?= $this->AspitFood->questionIcon() ?></span>
                        </td>
                        <td class="cell-criteria-field n-price-cell-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>">
                            <div class="n-price-item-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>">
                                <?= $this->AspitFood->textarea('memo2', 5, ['class' => 'width-full', 'value' => $shokuzaiData['業者企業食材']['memo2']]); ?>
                                <br>
                                <span class="form-input-validation">（全角50文字以内）</span>
                            </div>
                        </td>
                        <td class="cell-criteria-field n-price-cell-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>">
                            <div class="n-price-item-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>">
                                <?= $this->AspitFood->textarea('memo3', 5, ['class' => 'width-full', 'value' => $shokuzaiData['業者企業食材']['memo3']]); ?>
                                <br>
                                <span class="form-input-validation">（全角50文字以内）</span>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <tr id="nPriceHeaderRow">
                        <td class="criteria-cell-label">単価の重複設定</td>
                        <td class="criteria-cell-label table-cell-center price-row" colspan="2">
                            <div class="flexbox-space-between">
                                <div class="shokuzai-tanka-button text-button visibility-hidden">
                                    <?php /* flexboxによるレイアウト調整のため必要 */ ?>
                                </div>
                                <div id="priceHeader1" class="price_header">単価</div>
                                <div id="actionAddTanka1"
                                     class="shokuzai-tanka-button text-button flexbox-flex-end <?= h(!$isEnableTanka2 ? '' : 'visibility-hidden') ?>">
                                    単価追加
                                </div>
                            </div>
                        </td>
                        <td class="criteria-cell-label table-cell-center n-price-cell-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>"
                            colspan="2">
                            <div class="flexbox-space-between n-price-item-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>">
                                <div id="actionDeleteTanka2"
                                     class="shokuzai-tanka-button text-button">
                                    単価削除
                                </div>
                                <div id="priceHeader2" class="price_header">単価２</div>
                                <div id="actionAddTanka2"
                                     class="shokuzai-tanka-button text-button <?= h(!$isEnableTanka3 ? '' : 'visibility-hidden') ?>">
                                    単価追加
                                </div>
                            </div>
                        </td>
                        <td class="criteria-cell-label table-cell-center n-price-cell-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>"
                            colspan="2">
                            <div class="flexbox-space-between n-price-item-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>">
                                <div id="actionDeleteTanka3"
                                     class="shokuzai-tanka-button text-button">
                                    単価削除
                                </div>
                                <div id="priceHeader_3" class="price_header">単価３</div>
                                <div class="shokuzai-tanka-button text-button visibility-hidden">
                                    <?php /* flexboxによるレイアウト調整のため必要 */ ?>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <tr class="new-price-item display-none">
                        <td class="criteria-cell-label table-cell-center" colspan="7">
                            新単価設定
                        </td>
                    </tr>
                    <tr class="new-price-item display-none">
                        <td class="criteria-cell-label">新単価開始日</td>
                        <td class="price-date-cell cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['newPriceBeginDate'], $shokuzaiData['業者企業食材']['newPriceBeginDate_Gyosha'], $cellColorFlag)) ?>">
                            <div id="newPriceBeginDateLabel" class="toggle-mode-label">
                                <?php if ($shokuzaiData['業者企業食材']['newPriceBeginDate'] !== ''): ?>
                                    <?php $priceBeginDate = date_create_immutable($shokuzaiData['業者企業食材']['newPriceBeginDate'])->format(DateTimeUtility::DATE_JP) ?>
                                    <?= h($priceBeginDate . 'より適用されます') ?>
                                <?php endif; ?>
                            </div>
                            <div class="toggle-mode-input display-none">
                                <?= $this->AspitFood->nengappi('newPriceBeginDate', $minYear, $maxYear, $shokuzaiData['業者企業食材']['newPriceBeginDate'], ['unlimitedYear' => true, 'prependBlank' => true, 'data-validate' => 'date']); ?>
                            </div>
                        </td>
                        <td class="cell-criteria-field shokuzai-cell-default">
                            <?php if ($shokuzaiData['業者企業食材']['newPriceBeginDate_Gyosha'] !== ''): ?>
                                <?php $priceBeginDate = date_create_immutable($shokuzaiData['業者企業食材']['newPriceBeginDate_Gyosha'])->format(DateTimeUtility::DATE_JP); ?>
                                <?= h($priceBeginDate . 'より適用されます') ?>
                            <?php endif; ?>
                            <?= $this->AspitFood->hidden('newPriceBeginDate_Gyosha', ['value' => $shokuzaiData['業者企業食材']['newPriceBeginDate_Gyosha']]) ?>
                        </td>
                        <td class="cell-criteria-field n-price-cell-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>"></td>
                        <td class="cell-criteria-field shokuzai-cell-default n-price-cell-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>"></td>
                        <td class="cell-criteria-field n-price-cell-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>"></td>
                        <td class="cell-criteria-field shokuzai-cell-default n-price-cell-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>"></td>
                    </tr>
                    <tr class="new-price-item display-none">
                        <td class="criteria-cell-label">本部新単価</td>
                        <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['newHonbuTanka'], $shokuzaiData['業者企業食材']['newHonbuTanka_Gyosha'], $cellColorFlag)) ?>">
                            <div id="newHonbuTankaLabel" class="toggle-mode-label">
                                <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newHonbuTanka'], 2, true)); ?>
                            </div>
                            <div class="toggle-mode-input display-none">
                                <?= $this->AspitFood->text('newHonbuTanka', 10,
                                    ['class' => 'numeric-9', 'placeholder' => '120', 'value' => $shokuzaiData['業者企業食材']['newHonbuTanka'], 'data-validate' => 'positiveNumeric']); ?>
                                <span class="form-input-validation">（整数7桁、小数2桁以内）</span>
                            </div>
                        </td>
                        <td class="cell-criteria-field shokuzai-cell-default">
                            <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newHonbuTanka_Gyosha'], 2, true)); ?>
                            <?= $this->AspitFood->hidden('newHonbuTanka_Gyosha', ['value' => $shokuzaiData['業者企業食材']['newHonbuTanka_Gyosha']]) ?>
                        </td>
                        <td class="cell-criteria-field n-price-cell-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?> <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['newHonbuTanka2'], $shokuzaiData['業者企業食材']['newHonbuTanka_Gyosha2'], $cellColorFlag)) ?>">
                            <div class="n-price-item-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>">
                                <div id="newHonbuTanka2Label" class="toggle-mode-label">
                                    <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newHonbuTanka2'], 2, true)); ?>
                                </div>
                                <div class="toggle-mode-input display-none">
                                    <?= $this->AspitFood->text('newHonbuTanka2', 10,
                                        ['class' => 'numeric-9 validate-through', 'placeholder' => '120', 'value' => $shokuzaiData['業者企業食材']['newHonbuTanka2'], 'data-validate' => 'positiveNumeric']); ?>
                                    <span class="form-input-validation">（整数7桁、小数2桁以内）</span>
                                </div>
                            </div>
                        </td>
                        <td class="cell-criteria-field shokuzai-cell-default n-price-cell-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>">
                            <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newHonbuTanka_Gyosha2'], 2, true)); ?>
                            <?= $this->AspitFood->hidden('newHonbuTanka_Gyosha2', ['value' => $shokuzaiData['業者企業食材']['newHonbuTanka_Gyosha2']]) ?>
                        </td>
                        <td class="cell-criteria-field n-price-cell-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?> <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['newHonbuTanka3'], $shokuzaiData['業者企業食材']['newHonbuTanka_Gyosha3'], $cellColorFlag)) ?>">
                            <div class="n-price-item-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>">
                                <div id="newHonbuTanka3Label" class="toggle-mode-label">
                                    <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newHonbuTanka3'], 2, true)); ?>
                                </div>
                                <div class="toggle-mode-input display-none">
                                    <?= $this->AspitFood->text('newHonbuTanka3', 10,
                                        ['class' => 'numeric-9 validate-through', 'placeholder' => '120', 'value' => $shokuzaiData['業者企業食材']['newHonbuTanka3'], 'data-validate' => 'positiveNumeric']); ?>
                                    <span class="form-input-validation">（整数7桁、小数2桁以内）</span>
                                </div>
                            </div>
                        </td>
                        <td class="cell-criteria-field shokuzai-cell-default n-price-cell-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>">
                            <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newHonbuTanka_Gyosha3'], 2, true)); ?>
                            <?= $this->AspitFood->hidden('newHonbuTanka_Gyosha3', ['value' => $shokuzaiData['業者企業食材']['newHonbuTanka_Gyosha3']]) ?>
                        </td>
                    </tr>
                    <tr class="new-price-item display-none">
                        <td class="criteria-cell-label">店舗新単価</td>
                        <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['newTenpoTanka'], $shokuzaiData['業者企業食材']['newTenpoTanka_Gyosha'], $cellColorFlag) .
                        $functionGetCellColorClass($shokuzaiData['業者企業食材']['newTenpoTankaKubun'], $shokuzaiData['業者企業食材']['newTenpoTankaKubun'], $cellColorFlag) !== '' ? 'shokuzai-cell-changed' : '') ?>">
                            <div id="newTenpoTankaLabel" class="toggle-mode-label">
                                <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newTenpoTanka'], 2, true)); ?>
                                （<?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newTenpoPrice'], 2, true)) ?>）<br>
                                （<?= h($kubunData['tankaKubun'][$shokuzaiData['業者企業食材']['newTenpoTankaKubun']]) ?>）
                            </div>
                            <div class="toggle-mode-input display-none">
                                <?= $this->AspitFood->text('newTenpoTanka', 10,
                                    ['class' => 'numeric-9', 'placeholder' => '120', 'value' => $shokuzaiData['業者企業食材']['newTenpoTanka'], 'data-validate' => 'positiveNumeric']); ?>
                                （<span id="newTenpoPrice"><?php /* js処理にて計算して自動設定 */ ?></span>）
                                <br>
                                <?= $this->AspitFood->select('newTenpoTankaKubun', $kubunData['tankaKubun'], ['class' => 'width-select-short tanka-type validate-through', 'value' => $shokuzaiData['業者企業食材']['newTenpoTankaKubun']]) ?>
                                <span class="form-input-validation tenpo-tanka-validation">（整数7桁、小数2桁以内）</span>
                            </div>
                        </td>
                        <td class="cell-criteria-field shokuzai-cell-default">
                            <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newTenpoTanka_Gyosha'], 2, true)); ?>
                            （<?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newTenpoPrice_Gyosha'], 2, true)) ?>
                            ）<br>
                            （<?= h($kubunData['tankaKubun'][$shokuzaiData['業者企業食材']['newTenpoTankaKubun_Gyosha']]) ?>
                            ）
                            <?= $this->AspitFood->hidden('newTenpoTanka_Gyosha', ['value' => $shokuzaiData['業者企業食材']['newTenpoTanka_Gyosha']]) ?>
                            <?= $this->AspitFood->hidden('newTenpoTankaKubun_Gyosha', ['value' => $shokuzaiData['業者企業食材']['newTenpoTankaKubun_Gyosha']]) ?>
                        </td>
                        <td class="cell-criteria-field n-price-cell-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?> <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['newTenpoTanka2'], $shokuzaiData['業者企業食材']['newTenpoTanka_Gyosha2'], $cellColorFlag) .
                        $functionGetCellColorClass($shokuzaiData['業者企業食材']['newTenpoTankaKubun2'], $shokuzaiData['業者企業食材']['newTenpoTankaKubun2'], $cellColorFlag) !== '' ? 'shokuzai-cell-changed' : '') ?>">
                            <div class="n-price-item-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>">
                                <div id="newTenpoTanka2Label" class="toggle-mode-label">
                                    <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newTenpoTanka2'], 2, true)); ?>
                                    （<?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newTenpoPrice2'], 2, true)) ?>
                                    ）<br>
                                    （<?= h($kubunData['tankaKubun'][$shokuzaiData['業者企業食材']['newTenpoTankaKubun2']]) ?>
                                    ）
                                </div>
                                <div class="toggle-mode-input display-none">
                                    <?= $this->AspitFood->text('newTenpoTanka2', 10,
                                        ['class' => 'numeric-9 validate-through', 'placeholder' => '120', 'value' => $shokuzaiData['業者企業食材']['newTenpoTanka2'], 'data-validate' => 'positiveNumeric']); ?>
                                    （<span id="newTenpoPrice2"><?php /* js処理にて計算して自動設定 */ ?></span>）
                                    <br>
                                    <?= $this->AspitFood->select('newTenpoTankaKubun2', $kubunData['tankaKubun'], ['class' => 'width-select-short tanka-type validate-through', 'value' => $shokuzaiData['業者企業食材']['newTenpoTankaKubun2']]) ?>
                                    <span class="form-input-validation tenpo-tanka-validation">（整数7桁、小数2桁以内）</span>
                                </div>
                            </div>
                        </td>
                        <td class="cell-criteria-field shokuzai-cell-default n-price-cell-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>">
                            <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newTenpoTanka_Gyosha2'], 2, true)); ?>
                            （<?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newTenpoPrice_Gyosha2'], 2, true)) ?>
                            ）<br>
                            （<?= h($kubunData['tankaKubun'][$shokuzaiData['業者企業食材']['newTenpoTankaKubun_Gyosha2']]) ?>
                            ）
                            <?= $this->AspitFood->hidden('newTenpoTanka_Gyosha2', ['value' => $shokuzaiData['業者企業食材']['newTenpoTanka_Gyosha2']]) ?>
                            <?= $this->AspitFood->hidden('newTenpoTankaKubun_Gyosha2', ['value' => $shokuzaiData['業者企業食材']['newTenpoTankaKubun_Gyosha2']]) ?>
                        </td>
                        <td class="cell-criteria-field n-price-cell-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?> <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['newTenpoTanka3'], $shokuzaiData['業者企業食材']['newTenpoTanka_Gyosha3'], $cellColorFlag) .
                        $functionGetCellColorClass($shokuzaiData['業者企業食材']['newTenpoTankaKubun3'], $shokuzaiData['業者企業食材']['newTenpoTankaKubun3'], $cellColorFlag) !== '' ? 'shokuzai-cell-changed' : '') ?>">
                            <div class="n-price-item-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>">
                                <div id="newTenpoTanka3Label" class="toggle-mode-label">
                                    <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newTenpoTanka3'], 2, true)); ?>
                                    （<?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newTenpoPrice3'], 2, true)) ?>
                                    ）<br>
                                    （<?= h($kubunData['tankaKubun'][$shokuzaiData['業者企業食材']['newTenpoTankaKubun3']]) ?>
                                    ）
                                </div>
                                <div class="toggle-mode-input display-none">
                                    <?= $this->AspitFood->text('newTenpoTanka3', 10,
                                        ['class' => 'numeric-9 validate-through', 'placeholder' => '120', 'value' => $shokuzaiData['業者企業食材']['newTenpoTanka3'], 'data-validate' => 'positiveNumeric']); ?>
                                    （<span id="newTenpoPrice3"><?php /* js処理にて計算して自動設定 */ ?></span>）
                                    <br>
                                    <?= $this->AspitFood->select('newTenpoTankaKubun3', $kubunData['tankaKubun'], ['class' => 'width-select-short tanka-type validate-through', 'value' => $shokuzaiData['業者企業食材']['newTenpoTankaKubun3']]) ?>
                                    <span class="form-input-validation tenpo-tanka-validation">（整数7桁、小数2桁以内）</span>
                                </div>
                            </div>
                        </td>
                        <td class="cell-criteria-field shokuzai-cell-default n-price-cell-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>">
                            <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newTenpoTanka_Gyosha3'], 2, true)); ?>
                            （<?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newTenpoPrice_Gyosha3'], 2, true)) ?>
                            ）<br>
                            （<?= h($kubunData['tankaKubun'][$shokuzaiData['業者企業食材']['newTenpoTankaKubun_Gyosha3']]) ?>
                            ）
                            <?= $this->AspitFood->hidden('newTenpoTanka_Gyosha3', ['value' => $shokuzaiData['業者企業食材']['newTenpoTanka_Gyosha3']]) ?>
                            <?= $this->AspitFood->hidden('newTenpoTankaKubun_Gyosha3', ['value' => $shokuzaiData['業者企業食材']['newTenpoTankaKubun_Gyosha3']]) ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label table-cell-center" colspan="7">
                            単価設定
                        </td>
                    </tr>
                    <tr id="currentPriceFinishDateRow" class="new-price-item display-none">
                        <td class="criteria-cell-label">単価終了日</td>
                        <td class="price-date-cell cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['priceDateEnd'], $shokuzaiData['業者企業食材']['priceDateEnd_Gyosha'], $cellColorFlag)) ?>">
                            <span id="currentPriceFinishDateLabel">
                                <?php if ($shokuzaiData['業者企業食材']['priceDateEnd'] !== ''): ?>
                                    <?php $priceDateEnd = date_create_immutable($shokuzaiData['業者企業食材']['priceDateEnd'])->format(DateTimeUtility::DATE_JP) ?>
                                    <?= h($priceDateEnd . 'まで適用されます'); ?>
                                <?php endif; ?>
                            </span>
                            <?= $this->AspitFood->hidden('priceDateEnd', ['value' => $shokuzaiData['業者企業食材']['priceDateEnd']]) ?>
                        </td>
                        <td class="cell-criteria-field shokuzai-cell-default">
                            <span id="currentPriceFinishDateLabel">
                                <?php if ($shokuzaiData['業者企業食材']['priceDateEnd_Gyosha'] !== ''): ?>
                                    <?php $priceDateEnd = date_create_immutable($shokuzaiData['業者企業食材']['priceDateEnd_Gyosha'])->format(DateTimeUtility::DATE_JP) ?>
                                    <?= h($priceDateEnd . 'まで適用されます'); ?>
                                <?php endif; ?>
                            </span>
                            <?= $this->AspitFood->hidden('priceDateEnd_Gyosha', ['value' => $shokuzaiData['業者企業食材']['priceDateEnd_Gyosha']]) ?>
                        </td>
                        <td class="cell-criteria-field n-price-cell-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>"></td>
                        <td class="cell-criteria-field shokuzai-cell-default n-price-cell-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>"></td>
                        <td class="cell-criteria-field n-price-cell-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>"></td>
                        <td class="cell-criteria-field shokuzai-cell-default n-price-cell-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>"></td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>本部単価</label>
                            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                        </td>
                        <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['honbuTanka'], $shokuzaiData['業者企業食材']['honbuTanka_Gyosha'], $cellColorFlag)) ?>">
                            <div id="honbuTankaLabel" class="toggle-mode-label">
                                <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['honbuTanka'], 2, true)); ?>
                            </div>
                            <div class="toggle-mode-input display-none">
                                <?= $this->AspitFood->text('honbuTanka', 10, ['class' => 'numeric-9', 'placeholder' => '120', 'value' => $shokuzaiData['業者企業食材']['honbuTanka'], 'data-validate' => 'positiveNumeric']); ?>
                                <span class="form-input-validation">（整数7桁、小数2桁以内）</span>
                                <span class="click-information" data-label="本部単価"
                                      data-text="単価単位「1」あたりの価格を入力します。<br>（例1）単価単位が「個」の場合1個の価格<br>（例2）単価単位が「ケース」の場合、1ケースの価格"><?= $this->AspitFood->questionIcon() ?></span>
                            </div>
                        </td>
                        <td class="cell-criteria-field shokuzai-cell-default">
                            <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['honbuTanka_Gyosha'], 2, true)); ?>
                            <?= $this->AspitFood->hidden('honbuTanka_Gyosha', ['value' => $shokuzaiData['業者企業食材']['honbuTanka_Gyosha']]) ?>
                        </td>
                        <td class="cell-criteria-field n-price-cell-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?> <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['honbuTanka2'], $shokuzaiData['業者企業食材']['honbuTanka_Gyosha2'], $cellColorFlag)) ?>">
                            <div class="n-price-item-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>">
                                <div id="honbuTanka2Label" class="toggle-mode-label">
                                    <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['honbuTanka2'], 2, true)); ?>
                                </div>
                                <div class="toggle-mode-input display-none">
                                    <?= $this->AspitFood->text('honbuTanka2', 10, ['class' => 'numeric-9 validate-through', 'placeholder' => '120', 'value' => $shokuzaiData['業者企業食材']['honbuTanka2'], 'data-validate' => 'positiveNumeric']); ?>
                                    <span class="form-input-validation">（整数7桁、小数2桁以内）</span>
                                </div>
                            </div>
                        </td>
                        <td class="cell-criteria-field shokuzai-cell-default n-price-cell-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>">
                            <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['honbuTanka_Gyosha2'], 2, true)); ?>
                            <?= $this->AspitFood->hidden('honbuTanka_Gyosha2', ['value' => $shokuzaiData['業者企業食材']['honbuTanka_Gyosha2']]) ?>
                        </td>
                        <td class="cell-criteria-field n-price-cell-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?> <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['honbuTanka3'], $shokuzaiData['業者企業食材']['honbuTanka_Gyosha3'], $cellColorFlag)) ?>">
                            <div class="n-price-item-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>">
                                <div id="honbuTanka3Label" class="toggle-mode-label">
                                    <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['honbuTanka3'], 2, true)); ?>
                                </div>
                                <div class="toggle-mode-input display-none">
                                    <?= $this->AspitFood->text('honbuTanka3', 10, ['class' => 'numeric-9 validate-through', 'placeholder' => '120', 'value' => $shokuzaiData['業者企業食材']['honbuTanka3'], 'data-validate' => 'positiveNumeric']); ?>
                                    <span class="form-input-validation">（整数7桁、小数2桁以内）</span>
                                </div>
                            </div>
                        </td>
                        <td class="cell-criteria-field shokuzai-cell-default n-price-cell-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>">
                            <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['honbuTanka_Gyosha3'], 2, true)); ?>
                            <?= $this->AspitFood->hidden('honbuTanka_Gyosha3', ['value' => $shokuzaiData['業者企業食材']['honbuTanka_Gyosha3']]) ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>店舗単価</label>
                            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                        </td>
                        <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['tenpoTanka'], $shokuzaiData['業者企業食材']['tenpoTanka_Gyosha'], $cellColorFlag) .
                        $functionGetCellColorClass($shokuzaiData['業者企業食材']['tenpoTankaKubun'], $shokuzaiData['業者企業食材']['tenpoTankaKubun_Gyosha'], $cellColorFlag) !== '' ? 'shokuzai-cell-changed' : '') ?>">
                            <div id="tenpoTankaLabel" class="toggle-mode-label">
                                <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['tenpoTanka'], 2, true)); ?>
                                （<?= h($functionNumberFormat($shokuzaiData['業者企業食材']['tenpoPrice'], 2, true)) ?>
                                ）<br>
                                （<?= h($kubunData['tankaKubun'][$shokuzaiData['業者企業食材']['tenpoTankaKubun']]) ?>）
                            </div>
                            <div class="toggle-mode-input display-none">
                                <?= $this->AspitFood->text('tenpoTanka', 10, ['class' => 'numeric-9', 'placeholder' => '120', 'value' => $shokuzaiData['業者企業食材']['tenpoTanka'], 'data-validate' => 'positiveNumeric']); ?>
                                （<span id="tenpoPrice"><?php /* js処理にて計算して自動設定 */ ?></span>）
                                <span class="click-information" data-label="店舗単価"
                                      data-text="特に指示がない場合は、本部単価と同じ単価を入力します。"><?= $this->AspitFood->questionIcon() ?></span>
                                <br>
                                <?= $this->AspitFood->select('tenpoTankaKubun', $kubunData['tankaKubun'], ['class' => 'width-select-short tanka-type validate-through', 'value' => $shokuzaiData['業者企業食材']['tenpoTankaKubun']]) ?>
                                <span class="form-input-validation tenpo-tanka-validation">（整数7桁、小数2桁以内）</span>
                            </div>
                        </td>
                        <td class="cell-criteria-field shokuzai-cell-default">
                            <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['tenpoTanka_Gyosha'], 2, true)); ?>
                            （<?= h($functionNumberFormat($shokuzaiData['業者企業食材']['tenpoPrice_Gyosha'], 2, true)) ?>）<br>
                            （<?= h($kubunData['tankaKubun'][$shokuzaiData['業者企業食材']['tenpoTankaKubun_Gyosha']]) ?>）
                            <?= $this->AspitFood->hidden('tenpoTanka_Gyosha', ['value' => $shokuzaiData['業者企業食材']['tenpoTanka_Gyosha']]) ?>
                            <?= $this->AspitFood->hidden('tenpoTankaKubun_Gyosha', ['value' => $shokuzaiData['業者企業食材']['tenpoTankaKubun_Gyosha']]) ?>
                        </td>
                        <td class="cell-criteria-field n-price-cell-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?> <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['tenpoTanka2'], $shokuzaiData['業者企業食材']['tenpoTanka_Gyosha2'], $cellColorFlag) .
                        $functionGetCellColorClass($shokuzaiData['業者企業食材']['tenpoTankaKubun2'], $shokuzaiData['業者企業食材']['tenpoTankaKubun_Gyosha2'], $cellColorFlag) !== '' ? 'shokuzai-cell-changed' : '') ?>">
                            <div class="n-price-item-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>">
                                <div id="tenpoTanka2Label" class="toggle-mode-label">
                                    <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['tenpoTanka2'], 2, true)); ?>
                                    （<?= h($functionNumberFormat($shokuzaiData['業者企業食材']['tenpoPrice2'], 2, true)) ?>
                                    ）<br>
                                    （<?= h($kubunData['tankaKubun'][$shokuzaiData['業者企業食材']['tenpoTankaKubun2']]) ?>
                                    ）
                                </div>
                                <div class="toggle-mode-input display-none">
                                    <?= $this->AspitFood->text('tenpoTanka2', 10, ['class' => 'numeric-9 validate-through', 'placeholder' => '120', 'value' => $shokuzaiData['業者企業食材']['tenpoTanka2'], 'data-validate' => 'positiveNumeric']); ?>
                                    （<span id="tenpoPrice2"><?php /* js処理にて計算して自動設定 */ ?></span>）
                                    <br>
                                    <?= $this->AspitFood->select('tenpoTankaKubun2', $kubunData['tankaKubun'], ['class' => 'width-select-short tanka-type validate-through', 'value' => $shokuzaiData['業者企業食材']['tenpoTankaKubun2']]) ?>
                                    <span class="form-input-validation tenpo-tanka-validation">（整数7桁、小数2桁以内）</span>
                                </div>
                            </div>
                        </td>
                        <td class="cell-criteria-field shokuzai-cell-default n-price-cell-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>">
                            <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['tenpoTanka_Gyosha2'], 2, true)); ?>
                            （<?= h($functionNumberFormat($shokuzaiData['業者企業食材']['tenpoPrice_Gyosha2'], 2, true)) ?>
                            ）<br>
                            （<?= h($kubunData['tankaKubun'][$shokuzaiData['業者企業食材']['tenpoTankaKubun_Gyosha2']]) ?>）
                            <?= $this->AspitFood->hidden('tenpoTanka_Gyosha2', ['value' => $shokuzaiData['業者企業食材']['tenpoTanka_Gyosha2']]) ?>
                            <?= $this->AspitFood->hidden('tenpoTankaKubun_Gyosha2', ['value' => $shokuzaiData['業者企業食材']['tenpoTankaKubun_Gyosha2']]) ?>
                        </td>
                        <td class="cell-criteria-field n-price-cell-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?> <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['tenpoTanka3'], $shokuzaiData['業者企業食材']['tenpoTanka_Gyosha3'], $cellColorFlag) .
                        $functionGetCellColorClass($shokuzaiData['業者企業食材']['tenpoTankaKubun3'], $shokuzaiData['業者企業食材']['tenpoTankaKubun_Gyosha3'], $cellColorFlag) !== '' ? 'shokuzai-cell-changed' : '') ?>">
                            <div class="n-price-item-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>">
                                <div id="tenpoTanka3Label" class="toggle-mode-label">
                                    <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['tenpoTanka3'], 2, true)); ?>
                                    （<?= h($functionNumberFormat($shokuzaiData['業者企業食材']['tenpoPrice3'], 2, true)) ?>
                                    ）<br>
                                    （<?= h($kubunData['tankaKubun'][$shokuzaiData['業者企業食材']['tenpoTankaKubun3']]) ?>
                                    ）
                                </div>
                                <div class="toggle-mode-input display-none">
                                    <?= $this->AspitFood->text('tenpoTanka3', 10, ['class' => 'numeric-9 validate-through', 'placeholder' => '120', 'value' => $shokuzaiData['業者企業食材']['tenpoTanka3'], 'data-validate' => 'positiveNumeric']); ?>
                                    （<span id="tenpoPrice3"><?php /* js処理にて計算して自動設定 */ ?></span>）
                                    <br>
                                    <?= $this->AspitFood->select('tenpoTankaKubun3', $kubunData['tankaKubun'], ['class' => 'width-select-short tanka-type validate-through', 'value' => $shokuzaiData['業者企業食材']['tenpoTankaKubun3']]) ?>
                                    <span class="form-input-validation tenpo-tanka-validation">（整数7桁、小数2桁以内）</span>
                                </div>
                            </div>
                        </td>
                        <td class="cell-criteria-field shokuzai-cell-default n-price-cell-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>">
                            <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['tenpoTanka_Gyosha3'], 2, true)); ?>
                            （<?= h($functionNumberFormat($shokuzaiData['業者企業食材']['tenpoPrice_Gyosha3'], 2, true)) ?>
                            ）<br>
                            （<?= h($kubunData['tankaKubun'][$shokuzaiData['業者企業食材']['tenpoTankaKubun_Gyosha3']]) ?>）
                            <?= $this->AspitFood->hidden('tenpoTanka_Gyosha3', ['value' => $shokuzaiData['業者企業食材']['tenpoTanka_Gyosha3']]) ?>
                            <?= $this->AspitFood->hidden('tenpoTankaKubun_Gyosha3', ['value' => $shokuzaiData['業者企業食材']['tenpoTankaKubun_Gyosha3']]) ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="tanka-cell-blank"></td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label table-cell-center" colspan="7">
                            <label>その他情報</label>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label-search" id="hacchuUnitSearch">
                            <span>発注単位<?= $this->AspitFood->loupeIcon(); ?></span>
                            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon authority-input-another']); ?>
                        </td>
                        <td class="cell-criteria-field <?= h($cellColorFlag && $shokuzaiData['業者企業食材']['hacchuUnit'] !== $shokuzaiData['業者企業食材']['hacchuUnit_Gyosha'] ? 'shokuzai-cell-caution' : '') ?>">
                            <span class="authority-input-another">
                            <?= $this->AspitFood->select('hacchuUnit', $unitData,
                                ['class' => 'width-select-middle', 'value' => $shokuzaiData['業者企業食材']['hacchuUnit']]) ?>
                            </span>
                            <span class="click-information authority-input-another" data-label="発注単位"
                                  data-text="店舗が発注する際の単位です。"><?= $this->AspitFood->questionIcon() ?></span>
                            <span class="authority-label-another">
                                <?= h($unitData[$shokuzaiData['業者企業食材']['hacchuUnit']]); ?>
                            </span>
                        </td>
                        <td class="cell-criteria-field shokuzai-cell-default">
                            <?= h($shokuzaiData['業者企業食材']['hacchuUnit_Gyosha'] !== '-1' ? $unitData[$shokuzaiData['業者企業食材']['hacchuUnit_Gyosha']] : ''); ?>
                            <?= $this->AspitFood->hidden('hacchuUnit_Gyosha', ['value' => $shokuzaiData['業者企業食材']['hacchuUnit_Gyosha']]) ?>
                        </td>
                        <td class="cell-criteria-field n-price-cell-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?> <?= h($cellColorFlag && $shokuzaiData['業者企業食材']['hacchuUnit2'] !== $shokuzaiData['業者企業食材']['hacchuUnit_Gyosha2'] ? 'shokuzai-cell-caution' : '') ?>">
                            <div class="n-price-item-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>">
                                <span class="authority-input-another">
                                <?= $this->AspitFood->select('hacchuUnit2', $unitData,
                                    ['class' => 'width-select-middle validate-through', 'value' => $shokuzaiData['業者企業食材']['hacchuUnit2']]) ?>
                                    <span id="hacchuUnitSearch2"><?= $this->AspitFood->loupeIcon(); ?></span>
                                </span>
                                <span class="authority-label-another">
                                    <?= h($unitData[$shokuzaiData['業者企業食材']['hacchuUnit2']]); ?>
                                </span>
                            </div>
                        </td>
                        <td class="cell-criteria-field shokuzai-cell-default n-price-cell-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>">
                            <?= h($shokuzaiData['業者企業食材']['hacchuUnit_Gyosha2'] !== '-1' ? $unitData[$shokuzaiData['業者企業食材']['hacchuUnit_Gyosha2']] : ''); ?>
                            <?= $this->AspitFood->hidden('hacchuUnit_Gyosha2', ['value' => $shokuzaiData['業者企業食材']['hacchuUnit_Gyosha2']]) ?>
                        </td>
                        <td class="cell-criteria-field n-price-cell-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?> <?= h($cellColorFlag && $shokuzaiData['業者企業食材']['hacchuUnit3'] !== $shokuzaiData['業者企業食材']['hacchuUnit_Gyosha3'] ? 'shokuzai-cell-caution' : '') ?>">
                            <div class="n-price-item-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>">
                                <span class="authority-input-another">
                                <?= $this->AspitFood->select('hacchuUnit3', $unitData,
                                    ['class' => 'width-select-middle validate-through', 'value' => $shokuzaiData['業者企業食材']['hacchuUnit3']]) ?>
                                    <span id="hacchuUnitSearch3"><?= $this->AspitFood->loupeIcon(); ?></span>
                                </span>
                                <span class="authority-label-another">
                                    <?= h($unitData[$shokuzaiData['業者企業食材']['hacchuUnit3']]); ?>
                                </span>
                            </div>
                        </td>
                        <td class="cell-criteria-field shokuzai-cell-default n-price-cell-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>">
                            <?= h($shokuzaiData['業者企業食材']['hacchuUnit_Gyosha3'] !== '-1' ? $unitData[$shokuzaiData['業者企業食材']['hacchuUnit_Gyosha3']] : ''); ?>
                            <?= $this->AspitFood->hidden('hacchuUnit_Gyosha3', ['value' => $shokuzaiData['業者企業食材']['hacchuUnit_Gyosha3']]) ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>発注入数</label>
                            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon authority-input-another']); ?>
                        </td>
                        <td class="cell-criteria-field <?= h($cellColorFlag && $shokuzaiData['業者企業食材']['irisu'] !== $shokuzaiData['業者企業食材']['irisu_Gyosha'] ? 'shokuzai-cell-caution' : '') ?>">
                            <span class="authority-input-another">
                                <span class="click-caution" data-label="発注入数"
                                      data-text="発注単位と単価単位が同じ単位の場合は入数を1以外に設定しないでください。<br>(例)発注単位単価単位：ケース、入数：10の場合、注文画面で「1ケース」発注すると10ケースが届く注文になります。"><?= $this->AspitFood->cautionIcon() ?></span>
                                <?= $this->AspitFood->text('irisu', 10,
                                    ['class' => 'numeric-9', 'data-validate' => 'positiveNumeric', 'value' => $shokuzaiData['業者企業食材']['irisu']]); ?>
                                <span class="form-input-validation">（整数6桁、小数3桁以内）</span>
                                <span class="click-information" data-label="発注入数"
                                      data-text="入数は「発注単位の中に単価単位が入っている数」です。<br>（例1）発注単位：ケース、単価単位：個、1ケース10個入の場合、入数10<br>（例2）発注単位：ケース、単価単位：ケース、1ケース10個入の場合、入数1"><?= $this->AspitFood->questionIcon() ?></span>
                            </span>
                            <span class="authority-label-another">
                                <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['irisu'], 3, true)); ?>
                            </span>
                        </td>
                        <td class="cell-criteria-field shokuzai-cell-default">
                            <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['irisu_Gyosha'], 3, true)); ?>
                            <?= $this->AspitFood->hidden('irisu_Gyosha', ['value' => $shokuzaiData['業者企業食材']['irisu_Gyosha']]) ?>
                        </td>
                        <td class="cell-criteria-field n-price-cell-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?> <?= h($cellColorFlag && $shokuzaiData['業者企業食材']['irisu2'] !== $shokuzaiData['業者企業食材']['irisu_Gyosha2'] ? 'shokuzai-cell-caution' : '') ?>">
                            <div class="n-price-item-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>">
                                <span class="authority-input-another">
                                    <?= $this->AspitFood->text('irisu2', 10,
                                        ['class' => 'numeric-9', 'data-validate' => 'positiveNumeric', 'value' => $shokuzaiData['業者企業食材']['irisu2']]); ?>
                                    <span class="form-input-validation">（整数6桁、小数3桁以内）</span>
                                </span>
                                <span class="authority-label-another">
                                    <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['irisu2'], 3, true)); ?>
                                </span>
                            </div>
                        </td>
                        <td class="cell-criteria-field shokuzai-cell-default n-price-cell-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>">
                            <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['irisu_Gyosha2'], 3, true)); ?>
                            <?= $this->AspitFood->hidden('irisu_Gyosha2', ['value' => $shokuzaiData['業者企業食材']['irisu_Gyosha2']]) ?>
                        </td>
                        <td class="cell-criteria-field n-price-cell-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?> <?= h($cellColorFlag && $shokuzaiData['業者企業食材']['irisu3'] !== $shokuzaiData['業者企業食材']['irisu_Gyosha3'] ? 'shokuzai-cell-caution' : '') ?>">
                            <div class="n-price-item-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>">
                                <span class="authority-input-another">
                                    <?= $this->AspitFood->text('irisu3', 10,
                                        ['class' => 'numeric-9', 'data-validate' => 'positiveNumeric', 'value' => $shokuzaiData['業者企業食材']['irisu3']]); ?>
                                    <span class="form-input-validation">（整数6桁、小数3桁以内）</span>
                                </span>
                                <span class="authority-label-another">
                                    <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['irisu3'], 3, true)); ?>
                                </span>
                            </div>
                        </td>
                        <td class="cell-criteria-field shokuzai-cell-default n-price-cell-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>">
                            <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['irisu_Gyosha3'], 3, true)); ?>
                            <?= $this->AspitFood->hidden('irisu_Gyosha3', ['value' => $shokuzaiData['業者企業食材']['irisu_Gyosha3']]) ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>備考</label>
                        </td>
                        <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['memo'], $shokuzaiData['業者企業食材']['memo_Gyosha'], $cellColorFlag)) ?>">
                            <span class="authority-input-another">
                                <?= $this->AspitFood->textarea('memo', 5,
                                    ['class' => 'width-full', 'value' => $shokuzaiData['業者企業食材']['memo']]); ?><br>
                                <span class="form-input-validation">（全角50文字以内）</span>
                                <span class="click-information" data-label="備考"
                                      data-text="注意事項や商品の特徴など、自由に入力します。"><?= $this->AspitFood->questionIcon() ?></span>
                            </span>
                            <span class="authority-label-another">
                                <?= lfToBr(h($shokuzaiData['業者企業食材']['memo'])); ?>
                            </span>
                        </td>
                        <td class="cell-criteria-field shokuzai-cell-default">
                            <?= lfToBr(h($shokuzaiData['業者企業食材']['memo_Gyosha'])); ?>
                            <?= $this->AspitFood->hidden('memo_Gyosha', ['value' => $shokuzaiData['業者企業食材']['memo_Gyosha']]) ?>
                        </td>
                        <td class="cell-criteria-field n-price-cell-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?> <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['memo2'], $shokuzaiData['業者企業食材']['memo_Gyosha2'], $cellColorFlag)) ?>">
                            <div class="n-price-item-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>">
                                <span class="authority-input-another">
                                    <?= $this->AspitFood->textarea('memo2', 5,
                                        ['class' => 'width-full', 'value' => $shokuzaiData['業者企業食材']['memo2']]); ?><br>
                                    <span class="form-input-validation">（全角50文字以内）</span>
                                </span>
                                <span class="authority-label-another">
                                    <?= lfToBr(h($shokuzaiData['業者企業食材']['memo2'])); ?>
                                </span>
                            </div>
                        </td>
                        <td class="cell-criteria-field shokuzai-cell-default n-price-cell-2 <?= h($isEnableTanka2 ? '' : 'display-none') ?>">
                            <?= h($shokuzaiData['業者企業食材']['memo_Gyosha2']); ?>
                            <?= $this->AspitFood->hidden('memo_Gyosha2', ['value' => $shokuzaiData['業者企業食材']['memo_Gyosha2']]) ?>
                        </td>
                        <td class="cell-criteria-field n-price-cell-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?> <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['memo3'], $shokuzaiData['業者企業食材']['memo_Gyosha3'], $cellColorFlag)) ?>">
                            <div class="n-price-item-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>">
                                <span class="authority-input-another">
                                    <?= $this->AspitFood->textarea('memo3', 5,
                                        ['class' => 'width-full', 'value' => $shokuzaiData['業者企業食材']['memo3']]); ?><br>
                                    <span class="form-input-validation">（全角50文字以内）</span>
                                </span>
                                <span class="authority-label-another">
                                    <?= lfToBr(h($shokuzaiData['業者企業食材']['memo3'])); ?>
                                </span>
                            </div>
                        </td>
                        <td class="cell-criteria-field shokuzai-cell-default n-price-cell-3 <?= h($isEnableTanka3 ? '' : 'display-none') ?>">
                            <?= h($shokuzaiData['業者企業食材']['memo_Gyosha3']); ?>
                            <?= $this->AspitFood->hidden('memo_Gyosha3', ['value' => $shokuzaiData['業者企業食材']['memo_Gyosha3']]) ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <tr>
                    <td class="criteria-cell-label-search" id="tankaUnitSearch">
                        <span>単価単位（在庫単位）<?= $this->AspitFood->loupeIcon(); ?></span>
                        <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon authority-input-another']); ?>
                    </td>
                    <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['tankaUnit'], $shokuzaiData['業者企業食材']['tankaUnit_Gyosha'], $cellColorFlag)) ?>">
                        <span class="authority-input-another">
                            <?= $this->AspitFood->select('tankaUnit', $unitData,
                                ['class' => 'width-select-middle validate-through', 'value' => $shokuzaiData['業者企業食材']['tankaUnit']]) ?>
                            <span class="click-information" data-label="単価単位（在庫単位）"
                                  data-text="本部単価・店舗単価に入力している納品価格の単位です。"><?= $this->AspitFood->questionIcon() ?></span>
                        </span>
                        <span class="authority-label-another display-none">
                            <?= h($unitData[$shokuzaiData['業者企業食材']['tankaUnit']]); ?>
                        </span>
                    </td>
                    <?php if ($cellColorFlag): ?>
                        <td class="cell-criteria-field shokuzai-cell-default">
                            <?= h($unitData[$shokuzaiData['業者企業食材']['tankaUnit_Gyosha']]); ?>
                            <?= $this->AspitFood->hidden('tankaUnit_Gyosha', ['value' => $shokuzaiData['業者企業食材']['tankaUnit_Gyosha']]) ?>
                        </td>
                    <?php endif; ?>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        <label>小数発注</label>
                    </td>
                    <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['decimalHacchu'], $shokuzaiData['業者企業食材']['decimalHacchu_Gyosha'], $cellColorFlag)) ?>">
                        <span class="authority-input-another">
                            <?= $this->AspitFood->radio('decimalHacchu', $kubunData['decimalHacchu'],
                                ['value' => $shokuzaiData['業者企業食材']['decimalHacchu']]) ?>
                            <span class="click-information" data-label="小数発注"
                                  data-text="「する」の場合、発注数として小数点第一位まで入力可能になります。"><?= $this->AspitFood->questionIcon() ?></span>
                        </span>
                        <span class="authority-label-another display-none">
                            <?= h($kubunData['decimalHacchu'][$shokuzaiData['業者企業食材']['decimalHacchu']]); ?>
                        </span>
                    </td>
                    <?php if ($cellColorFlag): ?>
                        <td class="cell-criteria-field shokuzai-cell-default">
                            <?= h($kubunData['decimalHacchu'][$shokuzaiData['業者企業食材']['decimalHacchu_Gyosha']]); ?>
                            <?= $this->AspitFood->hidden('decimalHacchu_Gyosha', ['value' => $shokuzaiData['業者企業食材']['decimalHacchu_Gyosha']]) ?>
                        </td>
                    <?php endif; ?>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        <label>消費税率区分</label>
                    </td>
                    <td class="cell-criteria-field" colspan="<?= h($cellColorFlag ? '2' : '1') ?>">
                        <span class="authority-input">
                            <?= $this->AspitFood->select('taxRateKubun', $kubunData['taxRateKubun'],
                                ['class' => 'width-select-short', 'value' => $shokuzaiData['企業食材']['taxRateKubun']]) ?>
                            <?= $this->AspitFood->hidden('needInitializeTaxRateKubun', ['value' => $shokuzaiData['企業食材']['taxRateKubun'] === '-1' ? '1' : '0']) ?>
                        </span>
                        <span class="authority-label display-none">
                            <?= h($kubunData['taxRateKubun'][$shokuzaiData['企業食材']['taxRateKubun']]) ?>
                        </span>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        <label>消費税区分</label>
                    </td>
                    <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['taxKubun'], $shokuzaiData['業者企業食材']['taxKubun_Gyosha'], $cellColorFlag)) ?>">
                        <span class="authority-input-another">
                            <?= $this->AspitFood->select('taxKubun', $kubunData['taxKubun'],
                                ['class' => 'width-select-short', 'value' => $shokuzaiData['業者企業食材']['taxKubun']]) ?>
                        </span>
                        <span class="authority-label-another display-none">
                            <?= h($kubunData['taxKubun'][$shokuzaiData['業者企業食材']['taxKubun']]) ?>
                        </span>
                    </td>
                    <?php if ($cellColorFlag): ?>
                        <td class="cell-criteria-field shokuzai-cell-default">
                            <?= h($kubunData['taxKubun'][$shokuzaiData['業者企業食材']['taxKubun_Gyosha']]) ?>
                            <?= $this->AspitFood->hidden('taxKubun_Gyosha', ['value' => $shokuzaiData['業者企業食材']['taxKubun_Gyosha']]) ?>
                        </td>
                    <?php endif; ?>
                </tr>
                <?php if ($masterSettingData['M_ｺﾝﾄﾛｰﾙ']['新消費税区分使用ﾌﾗｸﾞ']): ?>
                    <tr id="newTaxSettingRow">
                        <td class="criteria-cell-label">
                            <label>新消費税区分設定</label>
                        </td>
                        <td class="cell-criteria-field date-format"
                            colspan="<?= h(ShoriMode::isInsert($requestData['hidShoriMode']) || $isShiiresakiKigyoShokuzai ? '1' : '2') ?>">
                            <div class="authority-input-another">
                                <div id="actionSettingNewTax"
                                     class="text-button shokuzai-input-button">
                                    新たな消費税区分を設定する
                                </div>
                            </div>
                        </td>
                    </tr>
                    <tr id="newTaxKubunBeginDateRow" class="display-none">
                        <td class="criteria-cell-label">
                            <label>新消費税区分開始日</label>
                        </td>
                        <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['企業食材']['newTaxKubunBeginDate'], $shokuzaiData['企業食材']['newTaxKubunBeginDate_Gyosha'], $cellColorFlag)) ?>">
                            <span class="authority-input-another">
                                <?= $this->AspitFood->nengappi('newTaxKubunBeginDate', $minYear, $maxYear, $shokuzaiData['企業食材']['newTaxKubunBeginDate'], ['unlimitedYear' => true, 'prependBlank' => true, 'data-validate' => 'date']); ?>
                            </span>
                            <span class="authority-label-another display-none">
                                <?php if ($shokuzaiData['企業食材']['newTaxKubunBeginDate'] !== ''): ?>
                                    <?= h(date_create_immutable($shokuzaiData['企業食材']['newTaxKubunBeginDate'])->format(DateTimeUtility::DATE_JP)); ?>
                                <?php endif; ?>
                            </span>
                        </td>
                        <?php if ($cellColorFlag): ?>
                            <td class="cell-criteria-field shokuzai-cell-default">
                                <?php if ($shokuzaiData['企業食材']['newTaxKubunBeginDate_Gyosha'] !== ''): ?>
                                    <?= h(date_create_immutable($shokuzaiData['企業食材']['newTaxKubunBeginDate_Gyosha'])->format(DateTimeUtility::DATE_JP)); ?>
                                <?php endif; ?>
                                <?= $this->AspitFood->hidden('newTaxKubunBeginDate_Gyosha', ['value' => $shokuzaiData['企業食材']['newTaxKubunBeginDate_Gyosha']]) ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                    <tr id="newTaxKubunRow" class="display-none">
                        <td class="criteria-cell-label">
                            <label>新消費税区分</label>
                        </td>
                        <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['企業食材']['newTaxKubun'], $shokuzaiData['企業食材']['newTaxKubun_Gyosha'], $cellColorFlag)) ?>">
                            <span class="authority-input-another">
                                <?= $this->AspitFood->select('newTaxKubun', $kubunData['taxKubun'],
                                    ['class' => 'width-select-short', 'value' => $shokuzaiData['企業食材']['newTaxKubun']]) ?>
                            </span>
                            <span class="authority-label-another display-none">
                                <?= h($kubunData['taxKubun'][$shokuzaiData['企業食材']['newTaxKubun']]) ?>
                            </span>
                        </td>
                        <?php if ($cellColorFlag): ?>
                            <td class="cell-criteria-field shokuzai-cell-default">
                                <?= h($kubunData['taxKubun'][$shokuzaiData['企業食材']['newTaxKubun_Gyosha']]) ?>
                                <?= $this->AspitFood->hidden('newTaxKubun_Gyosha', ['value' => $shokuzaiData['企業食材']['newTaxKubun_Gyosha']]) ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endif; ?>
                <tr>
                    <td class="criteria-cell-label">
                        <label>発注区分</label>
                    </td>
                    <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['hacchuKubun'], $shokuzaiData['業者企業食材']['hacchuKubun_Gyosha'], $cellColorFlag)) ?>">
                        <span class="authority-input-another">
                            <?= $this->AspitFood->select('hacchuKubun', $kubunData['hacchuKubun'],
                                ['class' => 'width-select-short', 'value' => $shokuzaiData['業者企業食材']['hacchuKubun']]) ?>
                        </span>
                        <span class="authority-label-another display-none">
                            <?= h($kubunData['hacchuKubun'][$shokuzaiData['業者企業食材']['hacchuKubun']]); ?>
                        </span>
                    </td>
                    <?php if ($cellColorFlag): ?>
                        <td class="cell-criteria-field shokuzai-cell-default">
                            <?= h($kubunData['hacchuKubun'][$shokuzaiData['業者企業食材']['hacchuKubun_Gyosha']]); ?>
                            <?= $this->AspitFood->hidden('hacchuKubun_Gyosha', ['value' => $shokuzaiData['業者企業食材']['hacchuKubun_Gyosha']]) ?>
                        </td>
                    <?php endif; ?>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        <label>物流区分</label>
                    </td>
                    <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['butsuryuKubun'], $shokuzaiData['業者企業食材']['butsuryuKubun_Gyosha'], $cellColorFlag)) ?>">
                        <span class="authority-input-another">
                            <?= $this->AspitFood->select('butsuryuKubun', $kubunData['butsuryuKubun'],
                                ['class' => 'width-select-short', 'value' => $shokuzaiData['業者企業食材']['butsuryuKubun']]) ?>
                        </span>
                        <span class="authority-label-another display-none">
                            <?= h($kubunData['butsuryuKubun'][$shokuzaiData['業者企業食材']['butsuryuKubun']]) ?>
                        </span>
                    </td>
                    <?php if ($cellColorFlag): ?>
                        <td class="cell-criteria-field shokuzai-cell-default">
                            <?= h($kubunData['butsuryuKubun'][$shokuzaiData['業者企業食材']['butsuryuKubun_Gyosha']]) ?>
                            <?= $this->AspitFood->hidden('butsuryuKubun_Gyosha', ['value' => $shokuzaiData['業者企業食材']['butsuryuKubun_Gyosha']]) ?>
                        </td>
                    <?php endif; ?>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        <label>諸口区分</label>
                    </td>
                    <td class="cell-criteria-field" colspan="<?= h($cellColorFlag ? '2' : '1') ?>">
                        <?php if (ShoriMode::isInsert($requestData['hidShoriMode']) || $isShiiresakiKigyoShokuzai): ?>
                            <?= $this->AspitFood->select('shokuchiKubun', $kubunData['shokuchiKubun'],
                                ['class' => 'width-select-short', 'value' => $shokuzaiData['業者企業食材']['shokuchiKubun']]) ?>
                            <span class="click-information" data-label="諸口区分"
                                  data-text="スポットで使用する食材を起票する場合、あらかじめ諸口区分「諸口」として登録しておきます。"><?= $this->AspitFood->questionIcon() ?></span>
                        <?php else: ?>
                            <?= h($kubunData['shokuchiKubun'][$shokuzaiData['業者企業食材']['shokuchiKubun']]) ?>
                            <?= $this->AspitFood->hidden('shokuchiKubun', ['value' => $shokuzaiData['業者企業食材']['shokuchiKubun']]) ?>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        <label>相場品区分</label>
                    </td>
                    <td class="cell-criteria-field
                    <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['soubahinKubun'], $shokuzaiData['業者企業食材']['soubahinKubun_Gyosha'], $cellColorFlag && $shokuzaiData['業者企業食材']['shokuchiKubun'] !== ShokuchiKubun::SHOKUCHI)) ?>">
                        <span class="authority-input-another">
                            <span class="click-caution" data-label="相場品区分"
                                  data-text="「企業仕入先マスタ」の「相場品使用区分」の設定が「可」となっていない場合、仕入先は相場品の登録ができません。"><?= $this->AspitFood->cautionIcon() ?></span>
                            <?= $this->AspitFood->select('soubahinKubun', $kubunData['soubahinKubun'],
                                ['class' => 'width-select-short', 'value' => $shokuzaiData['業者企業食材']['soubahinKubun']]) ?>
                            <span class="click-information" data-label="相場品区分"
                                  data-text="単価の変動が頻繁にある食材は「相場品」として登録します。<br>（伝票起票時に単価の入力をします）<br>納品日毎に商品単価が変わる商品は「相場品」として登録します。"><?= $this->AspitFood->questionIcon() ?></span>
                        </span>
                        <span class="authority-label-another display-none">
                            <?= h($kubunData['soubahinKubun'][$shokuzaiData['業者企業食材']['soubahinKubun']]) ?>
                        </span>
                    </td>
                    <?php if ($cellColorFlag): ?>
                        <td class="cell-criteria-field shokuzai-cell-default">
                            <?= h($kubunData['soubahinKubun'][$shokuzaiData['業者企業食材']['soubahinKubun_Gyosha']]) ?>
                            <?= $this->AspitFood->hidden('soubahinKubun_Gyosha', ['value' => $shokuzaiData['業者企業食材']['soubahinKubun_Gyosha']]) ?>
                        </td>
                    <?php endif; ?>
                </tr>
                <?php if ($masterSettingData['企業修正']['食の安心情報ｻｰﾋﾞｽ使用区分'] === '1') : ?>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>JANコード</label>
                        </td>
                        <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['JANCode'], $shokuzaiData['業者企業食材']['shiiresakiJANCode'], $cellColorFlag)) ?>">
                            <?= $this->AspitFood->text('JANCode', 13, ['class' => 'text-JANCode'
                                , 'value' => $requestData['hidShoriMode'] === ShoriMode::SHONIN ? $shokuzaiData['業者企業食材']['shiiresakiJANCode'] : $shokuzaiData['業者企業食材']['JANCode']
                                , 'data-validate' => 'JANCode']); ?>
                            <span class="form-input-validation">（半角数字13文字以内）</span>
                        </td>
                        <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                            <?= h($shokuzaiData['業者企業食材']['JANCode']) ?>
                            <?= $this->AspitFood->hidden('shiiresakiJANCode', ['value' => $shokuzaiData['業者企業食材']['shiiresakiJANCode']]) ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <tr>
                    <td class="criteria-cell-label">
                        <label>定貫／不定貫</label>
                    </td>
                    <td class="cell-criteria-field" colspan="<?= $cellColorFlag ? '2' : '1' ?>">
                        <span class="authority-input">
                            <?= $this->AspitFood->radio('futeikanTargetKubunInput', $kubunData['futeikanTargetKubun'], ['value' => $shokuzaiData['企業食材']['futeikanTargetKubun']]) ?>
                        </span>
                        <span class="display-none authority-label">
                            <?= h($kubunData['futeikanTargetKubun'][$shokuzaiData['企業食材']['futeikanTargetKubun']]) ?>
                            <?= $this->AspitFood->hidden('futeikanTargetKubun', ['value' => $shokuzaiData['企業食材']['futeikanTargetKubun']]) ?>
                        </span>
                    </td>
                </tr>
                <?php if ($masterSettingData['M_ｺﾝﾄﾛｰﾙ']['伝票明細入力対象使用ﾌﾗｸﾞ']): ?>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>伝票明細入力対象</label>
                        </td>
                        <td class="cell-criteria-field" colspan="<?= $cellColorFlag ? '2' : '1' ?>">
                            <span class="authority-input">
                                <?= $this->AspitFood->radio('denpyoMeisaiInputTargetKubunInput', $kubunData['denpyoMeisaiInputTargetKubun'], ['value' => $shokuzaiData['企業食材']['denpyoMeisaiInputTargetKubun']]) ?>
                            </span>
                            <span class="display-none authority-label">
                                <?= h($kubunData['denpyoMeisaiInputTargetKubun'][$shokuzaiData['企業食材']['denpyoMeisaiInputTargetKubun']]) ?>
                                <?= $this->AspitFood->hidden('denpyoMeisaiInputTargetKubun', ['value' => $shokuzaiData['企業食材']['denpyoMeisaiInputTargetKubun']]) ?>
                            </span>
                        </td>
                    </tr>
                <?php endif; ?>
                <tr>
                    <td class="criteria-cell-label">
                        <label>添付ファイル</label>
                    </td>
                    <td class="cell-criteria-field <?= h($isTmpGyoshaKigyoShokuzai && $fileList !== $fileList_Gyosha ? 'shokuzai-cell-changed' : '') ?>"
                        colspan="<?= h($isTmpGyoshaKigyoShokuzai || !$cellColorFlag ? '1' : '2') ?>">
                        <div>
                            <div id="actionOpenLayerFileUpload"
                                 class="text-button shokuzai-input-button">ファイル添付
                            </div>
                            <span id="fileUploadInformation" class="click-information" data-label="添付ファイル"
                                  data-text="添付できるファイルのサイズは、1ファイルにつき3MByteまでとなります。"><?= $this->AspitFood->questionIcon() ?></span>
                        </div>
                        <div>
                            <div id="fileName1"><?= h($shokuzaiData['企業食材']['fileName1']) ?></div>
                            <div id="fileName2"><?= h($shokuzaiData['企業食材']['fileName2']) ?></div>
                            <div id="fileName3"><?= h($shokuzaiData['企業食材']['fileName3']) ?></div>
                            <?= $this->AspitFood->hidden('hiddenFileName1', ['value' => $shokuzaiData['企業食材']['fileName1']]) ?>
                            <?= $this->AspitFood->hidden('hiddenFileName2', ['value' => $shokuzaiData['企業食材']['fileName2']]) ?>
                            <?= $this->AspitFood->hidden('hiddenFileName3', ['value' => $shokuzaiData['企業食材']['fileName3']]) ?>
                        </div>
                    </td>
                    <?php if ($isTmpGyoshaKigyoShokuzai): ?>
                        <td id="fileNameLabel" class="cell-criteria-field shokuzai-cell-default">
                            <span><?= lfToBr(h(join("\n", $fileList_Gyosha))) ?></span>
                        </td>
                    <?php endif; ?>
                </tr>
            </table>

            <table id="hanseihinTable" class="criteria-table hanseihin-only">
                <tr>
                    <td class="criteria-cell-label">
                        <label>半製品単価</label>
                        <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                    </td>
                    <td class="cell-criteria-field" colspan="4">
                        <?= $this->AspitFood->text('tankaHanseihin', 10,
                            ['class' => 'numeric-9', 'placeholder' => '120', 'value' => $shokuzaiData['企業食材']['tankaHanseihin'], 'data-validate' => 'positiveNumeric']); ?>
                        <span class="form-input-validation">（整数7桁、小数2桁以内）</span>
                    </td>
                </tr>
                <tr id="newPriceSettingRowHanseihin">
                    <td class="criteria-cell-label">
                        <label>新単価設定</label>
                    </td>
                    <td class="cell-criteria-field date-format" colspan="4">
                        <div id="actionSettingNewPriceHanseihin" class="text-button shokuzai-input-button">
                            新たな単価を設定する
                        </div>
                    </td>
                </tr>
                <tr id="newPriceBeginDateRowHanseihin" class="new-price-item-hanseihin display-none">
                    <td class="criteria-cell-label">
                        <label>新半製品単価開始日</label>
                    </td>
                    <td class="cell-criteria-field date-format" colspan="4">
                        <?= $this->AspitFood->nengappi('newPriceBeginDateHanseihin', $minYear, $maxYear,
                            h($shokuzaiData['企業食材']['newPriceBeginDateHanseihin']), ['unlimitedYear' => true, 'prependBlank' => true, 'data-validate' => 'date']); ?>
                    </td>
                </tr>
                <tr id="newTankaRowHanseihin" class="new-price-item-hanseihin display-none">
                    <td class="criteria-cell-label">
                        <label>新半製品単価</label>
                    </td>
                    <td class="cell-criteria-field" colspan="4">
                        <?= $this->AspitFood->text('newTankaHanseihin', 10,
                            ['class' => 'numeric-9', 'placeholder' => '120', 'value' => $shokuzaiData['企業食材']['newTankaHanseihin'], 'data-validate' => 'positiveNumeric']); ?>
                        <span class="form-input-validation">（整数7桁、小数2桁以内）</span>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label display-none" id="tankaUnitHanseihinCellLabel">
                        <label>単価単位（在庫単位）</label>
                    </td>
                    <td class="criteria-cell-label-search" id="tankaUnitHanseihinSearch">
                        <span>単価単位（在庫単位）<?= $this->AspitFood->loupeIcon(); ?></span>
                        <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                    </td>
                    <td class="cell-criteria-field" colspan="4">
                        <?= $this->AspitFood->select('zaikoUnit', $unitData,
                            ['id' => 'tankaUnitHanseihin', 'value' => $shokuzaiData['企業食材']['zaikoUnit'], 'class' => 'width-select-middle' . ($shokuzaiData['企業食材']['deliveryBumonCode'] !== '0' ? '' : ' display-none')]) ?>
                        <div id="tankaUnitHanseihinLabel"
                             class="<?= $shokuzaiData['企業食材']['deliveryBumonCode'] !== '0' ? 'display-none' : '' ?>">
                            <?= $unitData[$shokuzaiData['企業食材']['zaikoUnit']] ?>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        <label>取扱開始日</label>
                    </td>
                    <td class="cell-criteria-field date-format" colspan="4">
                        <?= $this->AspitFood->nengappi('handlingDateStartHanseihin', $minYear, $maxYear,
                            h($shokuzaiData['企業食材']['handlingDateStartHanseihin']), ['prependBlank' => true, 'unlimitedYear' => true, 'data-validate' => 'date']); ?>
                        <span class="form-input-information">食材の取引開始日を入力します。</span>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        <label>取扱終了日</label>
                    </td>
                    <td class="cell-criteria-field date-format" colspan="4">
                        <?= $this->AspitFood->nengappi('handlingDateEndHanseihin', $minYear, $maxYear,
                            h($shokuzaiData['企業食材']['handlingDateEndHanseihin']), ['prependBlank' => true, 'unlimitedYear' => true, 'data-validate' => 'date']); ?>
                        <span class="form-input-information">食材の取引終了日を入力します。</span>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">
                        <label>添付ファイル</label>
                    </td>
                    <td class="cell-criteria-field" colspan="4">
                        <div id="actionOpenLayerFileUploadHanseihin" class="text-button shokuzai-input-button">
                            ファイル添付
                        </div>
                        <span class="click-information" data-label="添付ファイル"
                              data-text="添付できるファイルのサイズは、1ファイルにつき3MByteまでとなります。"><?= $this->AspitFood->questionIcon() ?></span>
                        <div>
                            <div id="fileName1Hanseihin"><?= h($shokuzaiData['企業食材']['fileName1']) ?></div>
                            <div id="fileName2Hanseihin"><?= h($shokuzaiData['企業食材']['fileName2']) ?></div>
                            <div id="fileName3Hanseihin"><?= h($shokuzaiData['企業食材']['fileName3']) ?></div>
                            <?= $this->AspitFood->hidden('hiddenFileName1Hanseihin', ['value' => $shokuzaiData['企業食材']['fileName1']]) ?>
                            <?= $this->AspitFood->hidden('hiddenFileName2Hanseihin', ['value' => $shokuzaiData['企業食材']['fileName2']]) ?>
                            <?= $this->AspitFood->hidden('hiddenFileName3Hanseihin', ['value' => $shokuzaiData['企業食材']['fileName3']]) ?>
                        </div>
                    </td>
                </tr>
            </table>

            <?php if (!ShoriMode::isInsert($requestData['hidShoriMode']) && !$isShiiresakiKigyoShokuzai && $shokuzaiData['企業食材']['hanseihinKubun'] !== '1'): ?>
                <?php if ($requestData['hidShoriMode'] === ShoriMode::SHONIN): ?>
                    <div class="shokuzai-cell-information">
                        <label class="cell_field shokuzai-cell-default"></label><span
                                class="cell_span">：&nbsp;&nbsp; 承認が必要な項目の現在設定情報</span>
                        <label class="cell_field shokuzai-cell-changed"></label><span
                                class="cell_span">：&nbsp;&nbsp; 前回と内容が異なる項目</span>
                        <label class="cell_field shokuzai-cell-caution"></label><span
                                class="cell_span">：&nbsp;&nbsp; 前回と内容が異なる項目（注意項目）</span>
                    </div>
                <?php else: ?>
                    <div class="shokuzai-cell-information">
                        <label class="cell_field shokuzai-cell-default"></label><span
                                class="cell_span">：&nbsp;&nbsp; 仕入先での設定情報</span>
                        <label class="cell_field shokuzai-cell-changed"></label><span
                                class="cell_span">：&nbsp;&nbsp; 仕入先と内容が異なる項目</span>
                        <label class="cell_field shokuzai-cell-caution"></label><span
                                class="cell_span">：&nbsp;&nbsp; 仕入先と内容が異なる項目（注意項目）</span>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            <div id="shokuzaiRegisterRuleArea" class="display-none">
                <table class="criteria-table">
                    <tr>
                        <td class="criteria-cell-label">◆食材名称の登録ルール</td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-field"><span id="shokuzaiNameRegisterRule"></span></td>
                    </tr>
                </table>
            </div>
        </div>
        <?php if (!$isShiiresakiKigyoShokuzai): ?>
            <div id="criteriaTabContent_recipe"
                 class="criteria-tab-content display-none <?= $this->isTablet() ? 'min-height-for-tablet' : '' ?>">
                <table id="summaryTable_recipe" class="criteria-table summary">
                    <tr>
                        <td class="criteria-cell-label">
                            <label>企業食材コード</label>
                        </td>
                        <td class="cell-criteria-field" colspan="2">
                            <span id="shokuzaiCode_recipeView"><?php /* 基本情報タブからjs処理で値を取得してセットする */ ?></span>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>企業食材名称</label>
                        </td>
                        <td class="cell-criteria-field">
                            <span id="shokuzaiName_recipeView"><?php /* 基本情報タブからjs処理で値を取得してセットする */ ?></span>
                        </td>
                        <?php if ($requestData['hidShoriMode'] === ShoriMode::SHONIN && $dataMode->getCurrentDataMode() !== DataMode::INSERT_NOT_EXISTS): ?>
                            <td class="cell-criteria-field shokuzai-cell-default">
                                <span><?= h($shokuzaiData['業者企業食材']['kigyoShokuzaiName_Gyosha']) ?></span>
                            </td>
                        <?php endif; ?>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>企業食材ｶﾅ名称</label>
                        </td>
                        <td class="cell-criteria-field">
                            <span id="shokuzaiKana_recipeView"><?php /* 基本情報タブからjs処理で値を取得してセットする */ ?></span>
                        </td>
                        <?php if ($requestData['hidShoriMode'] === ShoriMode::SHONIN && $dataMode->getCurrentDataMode() !== DataMode::INSERT_NOT_EXISTS): ?>
                            <td class="cell-criteria-field shokuzai-cell-default">
                                <span><?= h($shokuzaiData['業者企業食材']['kigyoShokuzaiKana_Gyosha']) ?></span>
                            </td>
                        <?php endif; ?>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>半製品区分</label>
                        </td>
                        <td class="cell-criteria-field" colspan="2">
                            <span id="hanseihinKubun_recipeView"><?php /* 基本情報タブからjs処理で値を取得してセットする */ ?></span>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>単価単位（在庫単位）</label>
                        </td>
                        <td class="cell-criteria-field" colspan="2">
                            <span id="tankaUnit_recipeView"><?php /* 基本情報タブからjs処理で値を取得してセットする */ ?></span>
                        </td>
                    </tr>
                </table>

                <div class="flexbox-space-between">
                    <?php if (!ShoriMode::isInsert($requestData['hidShoriMode']) && !$isShiiresakiKigyoShokuzai && $shokuzaiData['企業食材']['hanseihinKubun'] !== '1'): ?>
                        <?php if ($requestData['hidShoriMode'] === ShoriMode::SHONIN && $dataMode->getCurrentDataMode() !== DataMode::INSERT_NOT_EXISTS): ?>
                            <div class="shokuzai-cell-information">
                                <label class="cell_field shokuzai-cell-default"></label><span
                                        class="cell_span">：&nbsp;&nbsp; 承認が必要な項目の現在設定情報</span>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                    <div id="actionResetCriteria_recipe" class="reset-criteria-button text-button">
                        <?= $this->AspitFood->resetIcon(); ?>入力リセット
                    </div>
                </div>

                <table id="recipeTable" class="criteria-table">
                    <tr>
                        <td class="criteria-cell-label table-cell-center" colspan="4">
                            レシピ情報
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label-search" id="cookUnitCodeSearch">
                            <span>調理単位<?= $this->AspitFood->loupeIcon(); ?></span>
                            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                        </td>
                        <td class="cell-criteria-field" colspan="3">
                            <?= $this->AspitFood->select('cookUnitCode', $unitData,
                                ['class' => 'width-select-middle' . ($isFirstShonin ? ' validate-through' : ''),
                                 'value' => $shokuzaiData['企業食材']['cookUnitCode'] === '-1' && $requestData['hidShoriMode'] === ShoriMode::SHONIN && $dataMode->getCurrentDataMode() === DataMode::INSERT_NOT_EXISTS ? '0' : $shokuzaiData['企業食材']['cookUnitCode']]) ?>
                            <span class="form-input-information">レシピで使用する単位となります。</span>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>調理倍率</label>
                            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                        </td>
                        <td class="cell-criteria-field" colspan="3">
                            <?= $this->AspitFood->text('cookRate', 10,
                                ['class' => 'numeric-9', 'data-validate' => 'positiveNumeric', 'value' => $shokuzaiData['企業食材']['cookRate']]); ?>
                            <span class="form-input-validation">（整数6桁、小数3桁以内）</span>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>廃棄率</label>
                            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon']); ?>
                        </td>
                        <td class="cell-criteria-field" colspan="3">
                            <?= $this->AspitFood->text('lossRate', 10,
                                ['class' => 'numeric-9', 'data-validate' => 'positiveNumeric', 'value' => $shokuzaiData['企業食材']['lossRate']]); ?>
                            <span class="form-input-validation">（整数2桁、小数1桁以内）</span>
                        </td>
                    </tr>
                    <?php if ($masterSettingData['M_ｺﾝﾄﾛｰﾙ']['ﾚｼﾋﾟ複数調理単位使用ﾌﾗｸﾞ']): ?>
                        <?php
                        $enableCookUnit2 = $shokuzaiData['企業食材']['cookUnitUseKubun2'] === '1';
                        $enableCookUnit3 = $shokuzaiData['企業食材']['cookUnitUseKubun3'] === '1';
                        ?>
                        <tr>
                            <td class="criteria-cell-label">
                                <label>相場品初期単価</label>
                            </td>
                            <td class="cell-criteria-field" colspan="3">
                                <?= $this->AspitFood->text('soubahinInitialTanka', 10,
                                    ['class' => 'numeric-9', 'placeholder' => '120', 'value' => $shokuzaiData['企業食材']['soubahinInitialTanka'], 'data-validate' => 'positiveNumeric']); ?>
                                <span class="form-input-validation">（整数7桁、小数2桁以内）</span>
                            </td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">
                                <label>調理単位２の設定</label>
                            </td>
                            <td class="cell-criteria-field">
                                <label><?= $this->AspitFood->checkbox('cookUnitUseKubun2', ['id' => 'cookUnitUseKubun2', 'value' => '1', 'checked' => $shokuzaiData['企業食材']['cookUnitUseKubun2']]) ?>
                                    調理単位２を使用する</label>
                            </td>
                            <td class="criteria-cell-label criteria-cell-label-width">
                                <label>調理単位３の設定</label>
                            </td>
                            <td class="cell-criteria-field">
                                <label><?= $this->AspitFood->checkbox('cookUnitUseKubun3', ['id' => 'cookUnitUseKubun3', 'checked' => $shokuzaiData['企業食材']['cookUnitUseKubun3']]) ?>
                                    調理単位３を使用する</label>
                            </td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label-search cook-info-2"
                                id="cookUnitCode2Search">
                                <span>調理単位<?= $this->AspitFood->loupeIcon(); ?></span>
                                <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon ' . ($enableCookUnit2 ? '' : 'display-none')]); ?>
                            </td>
                            <td class="cell-criteria-field cook-info-2">
                                <?= $this->AspitFood->select('cookUnitCode2', $unitData,
                                    ['class' => 'width-select-middle',
                                     'value' => $shokuzaiData['企業食材']['cookUnitCode2'] === '-1' && $requestData['hidShoriMode'] === ShoriMode::SHONIN && $dataMode->getCurrentDataMode() === DataMode::INSERT_NOT_EXISTS ? '0' : $shokuzaiData['企業食材']['cookUnitCode2']]) ?>
                            </td>
                            <td class="criteria-cell-label-search criteria-cell-label-width cook-info-3"
                                id="cookUnitCode3Search">
                                <span>調理単位<?= $this->AspitFood->loupeIcon(); ?></span>
                                <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon ' . ($enableCookUnit3 ? '' : 'display-none')]); ?>
                            </td>
                            <td class="cell-criteria-field cook-info-3">
                                <?= $this->AspitFood->select('cookUnitCode3', $unitData,
                                    ['class' => 'width-select-middle',
                                     'value' => $shokuzaiData['企業食材']['cookUnitCode3'] === '-1' && $requestData['hidShoriMode'] === ShoriMode::SHONIN && $dataMode->getCurrentDataMode() === DataMode::INSERT_NOT_EXISTS ? '0' : $shokuzaiData['企業食材']['cookUnitCode3']]) ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label cook-info-2">
                                <label>調理倍率</label>
                                <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon ' . ($enableCookUnit2 ? '' : 'display-none')]); ?>
                            </td>
                            <td class="cell-criteria-field cook-info-2">
                                <?= $this->AspitFood->text('cookRate2', 10,
                                    ['class' => 'numeric-9', 'data-validate' => 'positiveNumeric', 'value' => $shokuzaiData['企業食材']['cookRate2']]); ?>
                                <span class="form-input-validation">（整数6桁、小数3桁以内）</span>
                            </td>
                            <td class="criteria-cell-label criteria-cell-label-width cook-info-3">
                                <label>調理倍率</label>
                                <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon ' . ($enableCookUnit3 ? '' : 'display-none')]); ?>
                            </td>
                            <td class="cell-criteria-field cook-info-3">
                                <?= $this->AspitFood->text('cookRate3', 10,
                                    ['class' => 'numeric-9', 'data-validate' => 'positiveNumeric', 'value' => $shokuzaiData['企業食材']['cookRate3']]); ?>
                                <span class="form-input-validation">（整数6桁、小数3桁以内）</span>
                            </td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label cook-info-2">
                                <label>廃棄率</label>
                                <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon ' . ($enableCookUnit2 ? '' : 'display-none')]); ?>
                            </td>
                            <td class="cell-criteria-field cook-info-2">
                                <?= $this->AspitFood->text('lossRate2', 10,
                                    ['class' => 'numeric-9', 'data-validate' => 'positiveNumeric', 'value' => $shokuzaiData['企業食材']['lossRate2']]); ?>
                                <span class="form-input-validation">（整数2桁、小数1桁以内）</span>
                            </td>
                            <td class="criteria-cell-label criteria-cell-label-width cook-info-3">
                                <label>廃棄率</label>
                                <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon ' . ($enableCookUnit3 ? '' : 'display-none')]); ?>
                            </td>
                            <td class="cell-criteria-field cook-info-3">
                                <?= $this->AspitFood->text('lossRate3', 10,
                                    ['class' => 'numeric-9', 'data-validate' => 'positiveNumeric', 'value' => $shokuzaiData['企業食材']['lossRate3']]); ?>
                                <span class="form-input-validation">（整数2桁、小数1桁以内）</span>
                            </td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div>

            <div id="criteriaTabContent_delivery"
                 class="criteria-tab-content display-none <?= $this->isTablet() ? 'min-height-for-tablet' : '' ?>">
                <table id="summaryTable_delivery" class="criteria-table summary">
                    <tr>
                        <td class="criteria-cell-label">
                            <label>企業食材コード</label>
                        </td>
                        <td class="cell-criteria-field" colspan="2">
                            <span id="shokuzaiCode_deliveryView"><?php /* 基本情報タブからjs処理で値を取得してセットする */ ?></span>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>企業食材名称</label>
                        </td>
                        <td class="cell-criteria-field">
                            <span id="shokuzaiName_deliveryView"><?php /* 基本情報タブからjs処理で値を取得してセットする */ ?></span>
                        </td>
                        <?php if ($requestData['hidShoriMode'] === ShoriMode::SHONIN && $dataMode->getCurrentDataMode() !== DataMode::INSERT_NOT_EXISTS): ?>
                            <td class="cell-criteria-field shokuzai-cell-default">
                                <span><?= h($shokuzaiData['業者企業食材']['kigyoShokuzaiName_Gyosha']) ?></span>
                            </td>
                        <?php endif; ?>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>企業食材ｶﾅ名称</label>
                        </td>
                        <td class="cell-criteria-field">
                            <span id="shokuzaiKana_deliveryView"><?php /* 基本情報タブからjs処理で値を取得してセットする */ ?></span>
                        </td>
                        <?php if ($requestData['hidShoriMode'] === ShoriMode::SHONIN && $dataMode->getCurrentDataMode() !== DataMode::INSERT_NOT_EXISTS): ?>
                            <td class="cell-criteria-field shokuzai-cell-default">
                                <span><?= h($shokuzaiData['業者企業食材']['kigyoShokuzaiKana_Gyosha']) ?></span>
                            </td>
                        <?php endif; ?>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>半製品区分</label>
                        </td>
                        <td class="cell-criteria-field" colspan="2">
                            <span id="hanseihinKubun_deliveryView"><?php /* 基本情報タブからjs処理で値を取得してセットする */ ?></span>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>単価単位（在庫単位）</label>
                        </td>
                        <td class="cell-criteria-field" colspan="2">
                            <span id="tankaUnit_deliveryView"><?php /* 基本情報タブからjs処理で値を取得してセットする */ ?></span>
                        </td>
                    </tr>
                </table>

                <div class="flexbox-space-between">
                    <?php if (!ShoriMode::isInsert($requestData['hidShoriMode']) && !$isShiiresakiKigyoShokuzai && $shokuzaiData['企業食材']['hanseihinKubun'] !== '1'): ?>
                        <?php if ($requestData['hidShoriMode'] === ShoriMode::SHONIN && $dataMode->getCurrentDataMode() !== DataMode::INSERT_NOT_EXISTS): ?>
                            <div class="shokuzai-cell-information">
                                <label class="cell_field shokuzai-cell-default"></label><span
                                        class="cell_span">：&nbsp;&nbsp; 承認が必要な項目の現在設定情報</span>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                    <div id="actionResetCriteria_delivery" class="reset-criteria-button text-button">
                        <?= $this->AspitFood->resetIcon(); ?>入力リセット
                    </div>
                </div>

                <table id="deliveryTable" class="criteria-table">
                    <tr>
                        <td class="criteria-cell-label table-cell-center" colspan="4">
                            配送部門情報
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">
                            <label for="deliveryBumonCode" class="table-title">
                                配送部門
                            </label>
                        </td>
                        <td class="cell-criteria-field" colspan="3">
                            <?= $this->AspitFood->select('deliveryBumonCode', $deliveryBumonList,
                                ['class' => 'width-select', 'value' => $shokuzaiData['企業食材']['deliveryBumonCode']]) ?>
                            <?= $this->AspitFood->hidden('deliveryBumonName', ['value' => $shokuzaiData['企業食材']['deliveryBumonName']]) ?>
                            <?= $this->AspitFood->hidden('deliveryKubun', ['value' => $shokuzaiData['企業食材']['deliveryKubun']]) ?>
                            <span class="form-input-information">配送部門を設定します。 </span>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">
                            <label for="honbuDeliveryPatternCode">配送パターン</label>
                        </td>
                        <td class="cell-criteria-field" colspan="3">
                            <?= $this->AspitFood->select('honbuDeliveryPatternCode', $honbuDeliveryPatternList,
                                ['class' => 'width-select', 'disabled' => 'disabled', 'value' => $shokuzaiData['企業食材']['honbuDeliveryPatternCode']]) ?>
                            <?= $this->AspitFood->hidden('honbuDeliveryPatternName', ['value' => '']) ?>
                        </td>
                    </tr>
                    <?php if (count($honbuDeliveryPatternList) > 1): ?>
                        <tr>
                            <td class="criteria-cell-label criteria-label-indent">
                                <label>追加配送パターン</label>
                            </td>
                            <td class="cell-criteria-field" colspan="3">
                                <div id="addHonbuDeliveryPatternCode">
                                    <?= h(join(',', $shokuzaiData['本部追加配送ﾊﾟﾀｰﾝ名称ﾘｽﾄ'])) ?>
                                </div>
                                <div id="actionAddHonbuDeliveryPattern"
                                     class="text-button shokuzai-input-button">追加
                                </div>
                                <?= $this->AspitFood->hidden('addHonbuDeliveryPatternCodeList', ['value' => join(',', $shokuzaiData['本部追加配送ﾊﾟﾀｰﾝCDﾘｽﾄ'])]) ?>
                                <?= $this->AspitFood->hidden('addHonbuDeliveryPatternNameList', ['value' => join(',', $shokuzaiData['本部追加配送ﾊﾟﾀｰﾝ名称ﾘｽﾄ'])]) ?>
                                <?= $this->AspitFood->hidden('hiddenAddHonbuDeliveryPatternName', ['value' => h(join(',', $shokuzaiData['本部追加配送ﾊﾟﾀｰﾝ名称ﾘｽﾄ']))]) ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <tr class="delivery-bumon-unit-row">
                        <td class="criteria-cell-label-search" id="honbuHacchuUnitSearch">
                            <span>発注単位<?= $this->AspitFood->loupeIcon(); ?></span>
                            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon display-none']); ?>
                        </td>
                        <td class="cell-criteria-field" colspan="3">
                            <?= $this->AspitFood->select('honbuHacchuUnit', $unitData,
                                ['class' => 'width-select-middle', 'disabled' => 'disabled', 'value' => $shokuzaiData['企業食材']['honbuHacchuUnit']]) ?>
                            <span class="form-input-information">発注数１あたりの単位です。</span>
                        </td>
                    </tr>

                    <tr>
                        <td class="criteria-cell-label">
                            <label>発注入数</label>
                            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon display-none']); ?>
                        </td>
                        <td class="cell-criteria-field" colspan="3">
                            <?= $this->AspitFood->text('honbuIrisu', 10,
                                ['class' => 'numeric-9', 'data-validate' => 'positiveNumeric', 'disabled' => 'disabled', 'value' => $shokuzaiData['企業食材']['honbuIrisu']]); ?>
                            <span class="form-input-validation">（整数6桁、小数3桁以内）</span>
                            <span class="form-input-information">発注単位あたりの入数です。</span>
                        </td>
                    </tr>
                    <tr class="delivery-bumon-unit-row">
                        <td class="criteria-cell-label-search" id="zaikoUnitSearch">
                            <span>在庫単位（単価単位）<?= $this->AspitFood->loupeIcon(); ?></span>
                            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon display-none']); ?>
                        </td>
                        <td class="cell-criteria-field" colspan="3">
                            <?= $this->AspitFood->select('zaikoUnit', $unitData,
                                ['class' => 'width-select-middle', 'disabled' => 'disabled', 'value' => $shokuzaiData['企業食材']['zaikoUnit']]); ?>
                            <span class="form-input-information">在庫で管理する単位です。</span>
                            <div id="zaikoUnitCaution" class="caution-alert display-none">※単価単位と在庫単位が異なります。ご注意ください。
                            </div>
                        </td>
                    </tr>
                    <tr class="shokuzai-only">
                        <td class="criteria-cell-label">
                            <label>本部単価</label>
                        </td>
                        <td class="cell-criteria-field cell-criteria-field-half">
                            <span id="honbuTanka_deliveryView"></span>
                        </td>
                        <td class="criteria-cell-label criteria-cell-label-width">
                            <label>店舗単価</label>
                        </td>
                        <td class="cell-criteria-field cell-criteria-field-half">
                            <span id="tenpoTanka_deliveryView"></span>
                        </td>
                    </tr>
                    <tr class="hanseihin-only">
                        <td class="criteria-cell-label">
                            <label>半製品単価</label>
                        </td>
                        <td class="cell-criteria-field cell-criteria-field-half" colspan="3">
                            <span id="tankaHanseihin_deliveryView"></span>
                        </td>
                    </tr>
                    <tr class="shokuzai-only">
                        <td class="criteria-cell-label">
                            <label>新単価開始日</label>
                        </td>
                        <td class="cell-criteria-field" colspan="3">
                            <span id="newPriceBeginDate_deliveryView"></span>
                        </td>
                    </tr>
                    <tr class="hanseihin-only">
                        <td class="criteria-cell-label">
                            <label>新半製品単価開始日</label>
                        </td>
                        <td class="cell-criteria-field" colspan="3">
                            <span id="newPriceBeginDateHanseihin_deliveryView"></span>
                        </td>
                    </tr>
                    <tr class="shokuzai-only">
                        <td class="criteria-cell-label">
                            <label>本部新単価</label>
                        </td>
                        <td class="cell-criteria-field cell-criteria-field-half">
                            <span id="newHonbuTanka_deliveryView"></span>
                        </td>
                        <td class="criteria-cell-label criteria-cell-label-width">
                            <label>店舗新単価</label>
                        </td>
                        <td class="cell-criteria-field cell-criteria-field-half">
                            <span id="newTenpoTanka_deliveryView"></span>
                        </td>
                    </tr>
                    <tr class="hanseihin-only">
                        <td class="criteria-cell-label">
                            <label>新半製品単価</label>
                        </td>
                        <td class="cell-criteria-field cell-criteria-field-half" colspan="3">
                            <span id="newTankaHanseihin_deliveryView"></span>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>振替単価</label>
                            <?= $this->AspitFood->requiredIcon(['white' => true, 'class' => 'required-icon display-none']); ?>
                        </td>
                        <td class="cell-criteria-field" colspan="3">
                            <?= $this->AspitFood->text('changePrice', 10,
                                ['value' => $shokuzaiData['企業食材']['changePrice'], 'class' => 'numeric-9', 'placeholder' => '120', 'data-validate' => 'positiveNumeric', 'disabled' => 'disabled']); ?>
                            <?= $this->AspitFood->select('changePriceKubun', $kubunData['tankaKubun'],
                                ['value' => $shokuzaiData['企業食材']['changePriceKubun'], 'class' => 'width-select-short tanka-type', 'disabled' => 'disabled']) ?>
                            <span class="form-input-validation tenpo-tanka-validation">（整数7桁、小数2桁以内）</span>
                        </td>
                    </tr>
                    <tr id="deliveryNewPriceSettingRow">
                        <td class="criteria-cell-label">
                            <label>新振替単価設定</label>
                        </td>
                        <td class="cell-criteria-field date-format" colspan="3">
                            <div id="actionSettingDeliveryNewPrice"
                                 class="text-button shokuzai-input-button">
                                新たな単価を設定する
                            </div>
                        </td>
                    </tr>
                    <tr id="deliveryNewPriceDateRow" class="display-none">
                        <td class="criteria-cell-label">
                            <label>新振替単価開始日</label>
                        </td>
                        <td class="cell-criteria-field date-format" colspan="3">
                            <?= $this->AspitFood->nengappi('newChangePriceBeginDate', $minYear, $maxYear,
                                h($shokuzaiData['企業食材']['newChangePriceBeginDate']), ['disabled' => true, 'unlimitedYear' => true, 'prependBlank' => true, 'data-validate' => 'date']); ?>
                        </td>
                    </tr>
                    <tr id="deliveryNewPriceValueRow" class="display-none">
                        <td class="criteria-cell-label">
                            <label>新振替単価</label>
                        </td>
                        <td class="cell-criteria-field" colspan="3">
                            <?= $this->AspitFood->text('newChangePrice', 10,
                                ['value' => $shokuzaiData['企業食材']['newChangePrice'], 'class' => 'numeric-9', 'placeholder' => '120', 'data-validate' => 'positiveNumeric', 'disabled' => 'disabled']); ?>
                            <?= $this->AspitFood->select('newChangePriceKubun', $kubunData['tankaKubun'],
                                ['value' => $shokuzaiData['企業食材']['newChangePriceKubun'], 'class' => 'width-select-short tanka-type', 'disabled' => 'disabled']) ?>
                            <span class="form-input-validation tenpo-tanka-validation">（整数7桁、小数2桁以内）</span>
                        </td>
                    </tr>
                </table>
            </div>
        <?php endif; ?>
    </div>

<?= $this->AspitFood->formEnd(); ?>
