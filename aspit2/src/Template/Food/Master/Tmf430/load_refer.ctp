<?php
//インポート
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
 * @var string             $baseDate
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
 * @var ShokuzaiRuleMaster $registerRule
 * @var mixed[]            $tradeSetting
 * @var mixed[]            $kigyoShiiresaki
 * @var string             $kikakuTrustFlag
 * @var string             $addDeliveryDisplayFlag
 * @var mixed[]            $shoninRouteData
 * @var mixed[]            $errorDeliveryPatternList
 * @var mixed[]            $multiGyoshaKigyoShokuzaiData
 * @var mixed[]            $rejectedReasonTemplateList
 * @var string             $firstShoninAuthority
 * @var string             $finalShoninAuthority
 * @var bool               $deliveryBumonTabVisibleFlag
 * @var bool               $isSVR
 *
 * @version  Rev 18.9.12  No.18_041  食材マスタ関連機能改修 新規作成 by 松尾
 * @version  Rev 20.4.24  No.110  食材マスタの配送パターンの変更処理の改修（s-1027） by 松尾
 * @version  Rev 23.4.24  V2A9-98 食の安心情報サービスリニューアル（ｓ-1162） by 村山
 * @version  Rev 25.9.16  V2A9-1040 SVRの食材マスタ編集権限付与対応（s-1324） by 藤原
 */
?>
<?php if ($resultCode !== CODE_SUCCESSFUL || $resultMessage !== ''): ?>
    <?= $this->AspitFood->hidden('resultCode', ['value' => $resultCode]) ?>
    <?= $this->AspitFood->hidden('resultMessage', ['value' => $resultMessage]) ?>
<?php else: ?>
    <?php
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
     * @param bool   $cautionFlag   重要な項目であればTrue（彩色する色が変わる）（規定値False）
     * @return string
     */
    $functionGetCellColorClass =
        function (string $inputData, string $settingData, bool $cellColorFlag, bool $cautionFlag = false): string {
            if ($cellColorFlag) {
                if (is_numeric($inputData) && is_numeric($settingData)) {
                    //数値評価できる値は数値変換してから比較する
                    $inputData = number_format_trim_zero($inputData, 4, false);
                    $settingData = number_format_trim_zero($settingData, 4, false);
                }
                $cellColorClass = $cautionFlag ? 'shokuzai-cell-caution' : 'shokuzai-cell-changed';
                return $inputData !== $settingData ? $cellColorClass : '';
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

    //元の設定値を表示するかどうか
    $cellColorFlag = false;
    if (ShoriMode::isShoninOrUpdateShokuzai($requestData['hidShoriMode'])) {
        //承認、更新（食材）であれば必要
        $cellColorFlag = true;
    } elseif ($requestData['hidShoriMode'] === ShoriMode::CONFIRM) {
        if (ShoriMode::isShoninOrUpdateShokuzai($requestData['hidOriginalShoriMode'])) {
            //確認画面の場合、元の画面が承認、更新（食材）であれば必要
            $cellColorFlag = true;
        }
    }

    //処理モードが一次承認であるか？
    $isFirstShonin = false;
    if (!($requestData['hidShoriMode'] === ShoriMode::SHONIN && $shoriPhase->isRefer())) {
        //承認モード かつ 参照フェーズ の場合は承認権限が無いので、それ以外の場合に一次承認かどうかの判断
        if ($requestData['hidShoriMode'] === ShoriMode::SHONIN && $masterSettingData['企業修正']['食材承認ルート設定使用段階'] === '2') {
            switch ($shokuzaiData['承認ステータス']) {
                case ShoninStatus::FIRST_APPROVED_INSERT:
                case ShoninStatus::FIRST_APPROVED_UPDATE:
                    break;
                default:
                    if ($this->getAspitSession()->logonUserType() !== UserType::ASPIT &&
                        ($finalShoninAuthority !== '1' || $masterSettingData['企業修正']['引上げ承認使用有無'] !== '1')) {
                        $isFirstShonin = true;
                    }
            }
        }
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
    <?= $this->AspitFood->hidden('firstShoninAuthority', ['value' => $firstShoninAuthority]) ?>
    <?= $this->AspitFood->hidden('finalShoninAuthority', ['value' => $finalShoninAuthority]) ?>
    <?= $this->AspitFood->hidden('isDeliveryPatternChangeControl', ['value' => '0']) ?>
    <?php foreach ($errorDeliveryPatternList as $key => $item): ?>
        <?= $this->AspitFood->hidden("errorTenpoCode_$key", ['name' => 'errorTenpoCode', 'value' => $item['tenpoCode']]) ?>
        <?= $this->AspitFood->hidden("errorNouhinDate_$key", ['name' => 'errorNouhinDate', 'value' => $item['nouhinDate']]) ?>
        <?= $this->AspitFood->hidden("errorDeliveryPatternCode_$key", ['name' => 'errorDeliveryPatternCode', 'value' => $item['deliveryPatternCode']]) ?>
        <?= $this->AspitFood->hidden("errorDeliveryPatternName_$key", ['name' => 'errorDeliveryPatternName', 'value' => $item['deliveryPatternName']]) ?>
    <?php endforeach; ?>
    <?= $this->AspitFood->hidden('isTmpGyoshaKigyoShokuzai', ['value' => $isTmpGyoshaKigyoShokuzai ? '1' : '0']) ?>
    <?php /* サーバ引継用のhidden値 */ ?>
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
    <?= $this->AspitFood->hidden('settingFlag2', ['value' => $shokuzaiData['業者企業食材']['settingFlag2']]) ?>
    <?= $this->AspitFood->hidden('settingFlag3', ['value' => $shokuzaiData['業者企業食材']['settingFlag3']]) ?>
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
    <?= $this->AspitFood->hidden('deleteDate', ['value' => $shokuzaiData['企業食材']['deleteDate']]) ?>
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
    <?= $this->AspitFood->hidden('deliveryKubun', ['value' => $shokuzaiData['企業食材']['deliveryKubun']]) ?>
    <?= $this->AspitFood->hidden('差し戻しID', ['value' => key_exists('差し戻しID', $requestData) ? $requestData['差し戻しID'] : '']) ?>
    <?= $this->AspitFood->hidden('差し戻し理由', ['value' => key_exists('差し戻し理由', $requestData) ? $requestData['差し戻し理由'] : '']) ?>
    <?= $this->AspitFood->hidden('updateDateTime', ['value' => key_exists('updateDateTime', $requestData) ? $requestData['updateDateTime'] : '']) ?>
    <?= $this->AspitFood->hidden('addNewPriceFlag', ['value' => $shokuzaiData['業者企業食材']['addNewPriceFlag']]) ?>
    <?= $this->AspitFood->hidden('hanseihinOnlyFlag', ['value' => $requestData['hanseihinOnlyFlag']]) ?>
    <?= $this->AspitFood->hidden('JANCode', ['value' => $shokuzaiData['業者企業食材']['JANCode']]) ?>
    <?= $this->AspitFood->hidden('shiiresakiJANCode', ['value' => $shokuzaiData['業者企業食材']['shiiresakiJANCode']]) ?>
    <?php if ($multiGyoshaKigyoShokuzaiData): ?>
        <?= $this->AspitFood->hidden('multi_shiiresakiCode', ['value' => $multiGyoshaKigyoShokuzaiData['shiiresakiCode']]) ?>
        <?= $this->AspitFood->hidden('multi_shiiresakiName', ['value' => $multiGyoshaKigyoShokuzaiData['shiiresakiName']]) ?>
        <?= $this->AspitFood->hidden('multi_gyoshaShokuzaiCode', ['value' => $multiGyoshaKigyoShokuzaiData['gyoshaShokuzaiCode']]) ?>
        <?= $this->AspitFood->hidden('multi_gyoshaShokuzaiName', ['value' => $multiGyoshaKigyoShokuzaiData['gyoshaShokuzaiName']]) ?>
        <?= $this->AspitFood->hidden('multi_kigyoShokuzaiName', ['value' => $multiGyoshaKigyoShokuzaiData['kigyoShokuzaiName']]) ?>
    <?php endif; ?>

    <div class="criteria-area">

        <?php if ($requestData['shoriPhase'] === ShoriPhase::REFER_PHASE): ?>
            <div id="actionEditDataArea" class="register-information display-none">
                <div id="actionEditData" class="text-button shokuzai-input-button">内容を修正する</div>
            </div>

            <?php if ($shokuzaiData['企業食材']['deleteFlag'] === '1'): ?>
                <div class="shokuzai-description-delete">
                    【注意】本食材は、
                    <?= h(date_create_immutable($shokuzaiData['企業食材']['deleteDate'])->format(DateTimeUtility::DATE_JP)) ?>
                    に削除する予定の食材です。<br>
                    削除予定を解除する場合は「削除予定解除確認」ボタン、すぐに削除する場合は「削除確認」ボタンを押してください。
                </div>
            <?php endif; ?>

            <div class="criteria-tab-area flexbox-flex-start">
                <div id="criteriaTab_base" class="criteria-tab-item criteria-tab-item-on">基本情報</div>
                <div id="criteriaTab_recipe" class="criteria-tab-item criteria-tab-item-off">レシピ情報</div>
                <?php if ($deliveryBumonTabVisibleFlag): ?>
                    <div id="criteriaTab_delivery" class="criteria-tab-item criteria-tab-item-off">配送部門情報</div>
                <?php endif; ?>
                <div class="criteria-tab-after"></div>
            </div>
        <?php endif; ?>

        <?php if ($requestData['executeButtonId'] === 'commandConfirmRemand' || $requestData['executeButtonId'] === 'commandConfirmReject'): ?>
            <?php /* 「差し戻し」または「却下」ボタン押下で遷移してきた場合のみ */ ?>
            <div id="reasonInputArea">
                <div>
                    ◆<?= h($requestData['executeButtonId'] === 'commandConfirmRemand' ? '差し戻し' : '却下') ?>理由（全角150字以内）
                </div>
                <?php if (count($rejectedReasonTemplateList) > 1): ?>
                    <div>
                        <?= $this->AspitFood->select('reasonSelect', $rejectedReasonTemplateList, ['class' => 'width-full']) ?>
                    </div>
                <?php endif; ?>
                <div>
                    <?= $this->AspitFood->textarea('reasonText', 2, ['class' => 'width-full']) ?>
                </div>
                <div id="reasonValidateAlert" class="validate-alert display-none">全角150文字以内で入力してください。</div>
            </div>
            <div id="reasonReferArea" class="display-none">
                <div class="flexbox-center font-bold">
                    ■<?= h($requestData['executeButtonId'] === 'commandConfirmRemand' ? '差し戻し' : '却下') ?>理由
                </div>
                <div class="flexbox-center">
                    <span id="reasonReferLabel"><?php /* js処理で理由文言をセットする */ ?></span>
                </div>
            </div>
        <?php endif; ?>

        <div id="completeMessageArea" class="display-none">
            <div class="flexbox-center">
                <span id="completeMessageText">対象食材の内容は以下の通りです。</span>
            </div>
        </div>

        <div <?= $requestData['shoriPhase'] === ShoriPhase::REFER_PHASE ? h('id=criteriaTabContent_base class=criteria-tab-content') : '' ?>>

            <?php if ($requestData['shoriPhase'] !== ShoriPhase::REFER_PHASE): ?>
                <div class="information-type-title">■基本情報</div>
            <?php endif; ?>

            <?php if ($cellColorFlag): ?>
                <?php if ($requestData['hidShoriMode'] === ShoriMode::SHONIN): ?>
                    <div class="shokuzai-cell-information">
                        <label class="cell_field shokuzai-cell-default"></label>
                        <span class="cell_span">：&nbsp;&nbsp; 承認が必要な項目の現在設定情報</span>
                        <label class="cell_field shokuzai-cell-changed"></label>
                        <span class="cell_span">：&nbsp;&nbsp; 前回と内容が異なる項目</span>
                        <label class="cell_field shokuzai-cell-caution"></label>
                        <span class="cell_span">：&nbsp;&nbsp; 前回と内容が異なる項目（注意項目）</span>
                    </div>
                <?php else: ?>
                    <div class="shokuzai-cell-information">
                        <label class="cell_field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>"></label>
                        <span class="cell_span">：&nbsp;&nbsp; 仕入先での設定情報</span>
                        <label class="cell_field shokuzai-cell-changed"></label>
                        <span class="cell_span">：&nbsp;&nbsp; 仕入先と内容が異なる項目</span>
                        <label class="cell_field shokuzai-cell-caution"></label>
                        <span class="cell_span">：&nbsp;&nbsp; 仕入先と内容が異なる項目（注意項目）</span>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <?= $this->AspitFood->hidden('fcMode', ['value' => $isSVR ? 3 : 0]) ?>

            <table id="baseTable" class="criteria-table">
                <colgroup id="baseTableColGroup">
                    <col>
                    <col>
                    <col>
                </colgroup>
                <tr>
                    <td class="criteria-cell-label table-cell-center" colspan="3">基本情報</td>
                </tr>
                <?php if ($isSVR): ?>
                    <tr>
                        <td class="criteria-cell-label">企業コード</td>
                        <td class="cell-criteria-field" colspan="2">
                            <?= h($shokuzaiData['企業食材']['kigyoCode']) ?>
                            <?= $this->AspitFood->hidden('kigyoCode', ['value' => $shokuzaiData['企業食材']['kigyoCode']]) ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">企業名称</td>
                        <td class="cell-criteria-field" colspan="2">
                            <?= h($shokuzaiData['企業食材']['kigyoName']) ?>
                            <?= $this->AspitFood->hidden('kigyoName', ['value' => $shokuzaiData['企業食材']['kigyoName']]) ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <tr>
                    <td class="criteria-cell-label">企業食材コード</td>
                    <td class="cell-criteria-field" colspan="2">
                        <?php if ($registerRule->isAutoNumber() || $requestData['hidShoriMode'] === ShoriMode::CHECK || $shoriPhase->isComplete() || ((ShoriMode::isShoninOrUpdate($requestData['hidShoriMode']) ||
                                    $requestData['hidShoriMode'] === ShoriMode::SHIIRESAKI_KIGYO_SHOKUZAI) && $dataMode->getCurrentDataMode() !== DataMode::INSERT_NOT_EXISTS)): ?>
                            <span id="kigyoShokuzaiCodeLabel"><?= h($shokuzaiData['企業食材']['kigyoShokuzaiCode']) ?></span>
                        <?php else: ?>
                            <span
                                id="kigyoShokuzaiCodeLabel"><?= h($registerRule->getShokuzaiCodePrefix() . $shokuzaiData['企業食材']['kigyoShokuzaiCode']) ?></span>
                        <?php endif; ?>
                        <?= $this->AspitFood->hidden('kigyoShokuzaiCode', ['value' => $shokuzaiData['企業食材']['kigyoShokuzaiCode']]) ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">企業食材名称</td>
                    <?php if ($requestData['hidShoriMode'] === ShoriMode::SHONIN && $dataMode->getCurrentDataMode() !== DataMode::INSERT_NOT_EXISTS): ?>
                        <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['企業食材']['kigyoShokuzaiName'], $shokuzaiData['業者企業食材']['kigyoShokuzaiName_Gyosha'], $cellColorFlag)) ?>">
                            <?= h($shokuzaiData['企業食材']['kigyoShokuzaiName']); ?>
                            <?= $this->AspitFood->hidden('kigyoShokuzaiName', ['value' => $shokuzaiData['企業食材']['kigyoShokuzaiName']]) ?>
                        </td>
                        <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                            <?= h($shokuzaiData['業者企業食材']['kigyoShokuzaiName_Gyosha']); ?>
                            <?= $this->AspitFood->hidden('kigyoShokuzaiName_Gyosha', ['value' => $shokuzaiData['業者企業食材']['kigyoShokuzaiName_Gyosha']]) ?>
                        </td>
                    <?php else: ?>
                        <td colspan="2" class="cell-criteria-field">
                            <?= h($shokuzaiData['企業食材']['kigyoShokuzaiName']); ?>
                            <?= $this->AspitFood->hidden('kigyoShokuzaiName', ['value' => $shokuzaiData['企業食材']['kigyoShokuzaiName']]) ?>
                        </td>
                    <?php endif; ?>
                </tr>
                <tr>
                    <td class="criteria-cell-label">企業食材ｶﾅ名称</td>
                    <?php if ($requestData['hidShoriMode'] === ShoriMode::SHONIN && $dataMode->getCurrentDataMode() !== DataMode::INSERT_NOT_EXISTS): ?>
                        <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['企業食材']['kigyoShokuzaiKana'], $shokuzaiData['業者企業食材']['kigyoShokuzaiKana_Gyosha'], $cellColorFlag)) ?>">
                            <?= h($shokuzaiData['企業食材']['kigyoShokuzaiKana']); ?>
                            <?= $this->AspitFood->hidden('kigyoShokuzaiKana', ['value' => $shokuzaiData['企業食材']['kigyoShokuzaiKana']]) ?>
                        </td>
                        <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                            <?= h($shokuzaiData['業者企業食材']['kigyoShokuzaiKana_Gyosha']); ?>
                            <?= $this->AspitFood->hidden('kigyoShokuzaiKana_Gyosha', ['value' => $shokuzaiData['業者企業食材']['kigyoShokuzaiKana_Gyosha']]) ?>
                        </td>
                    <?php else: ?>
                        <td colspan="2" class="cell-criteria-field">
                            <?= h($shokuzaiData['企業食材']['kigyoShokuzaiKana']); ?>
                            <?= $this->AspitFood->hidden('kigyoShokuzaiKana', ['value' => $shokuzaiData['企業食材']['kigyoShokuzaiKana']]) ?>
                        </td>
                    <?php endif; ?>
                </tr>
                <tr>
                    <td class="criteria-cell-label">半製品区分</td>
                    <td class="cell-criteria-field" colspan="2">
                        <?= h($kubunData['hanseihinKubun'][$shokuzaiData['企業食材']['hanseihinKubun']]); ?>
                        <?= $this->AspitFood->hidden('hanseihinKubun', ['value' => $shokuzaiData['企業食材']['hanseihinKubun']]) ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">大分類</td>
                    <?php if ($requestData['hidShoriMode'] === ShoriMode::SHONIN && $dataMode->getCurrentDataMode() !== DataMode::INSERT_NOT_EXISTS): ?>
                        <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['企業食材']['daibunruiCode'], $shokuzaiData['業者企業食材']['daibunruiCode_Gyosha'], $cellColorFlag)) ?>">
                            <?= h($shokuzaiData['企業食材']['daibunruiName']); ?>
                            <?= $this->AspitFood->hidden('daibunruiName', ['value' => $shokuzaiData['企業食材']['daibunruiName']]) ?>
                            <?= $this->AspitFood->hidden('daibunruiCode', ['value' => $shokuzaiData['企業食材']['daibunruiCode']]) ?>
                        </td>
                        <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                            <?= h($shokuzaiData['業者企業食材']['daibunruiName_Gyosha']); ?>
                            <?= $this->AspitFood->hidden('daibunruiName_Gyosha', ['value' => $shokuzaiData['業者企業食材']['daibunruiName_Gyosha']]) ?>
                            <?= $this->AspitFood->hidden('daibunruiCode_Gyosha', ['value' => $shokuzaiData['業者企業食材']['daibunruiCode_Gyosha']]) ?>
                        </td>
                    <?php else: ?>
                        <td class="cell-criteria-field" colspan="2">
                            <?= h($shokuzaiData['企業食材']['daibunruiName']); ?>
                            <?= $this->AspitFood->hidden('daibunruiName', ['value' => $shokuzaiData['企業食材']['daibunruiName']]) ?>
                            <?= $this->AspitFood->hidden('daibunruiCode', ['value' => $shokuzaiData['企業食材']['daibunruiCode']]) ?>
                        </td>
                    <?php endif; ?>
                </tr>
                <?php if ($chubunruiExistsFlag): ?>
                    <tr>
                        <td class="criteria-cell-label">中分類</td>
                        <?php if ($requestData['hidShoriMode'] === ShoriMode::SHONIN && $dataMode->getCurrentDataMode() !== DataMode::INSERT_NOT_EXISTS): ?>
                            <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['企業食材']['chubunruiCode'], $shokuzaiData['業者企業食材']['chubunruiCode_Gyosha'], $cellColorFlag)) ?>">
                                <?= h($shokuzaiData['企業食材']['chubunruiCode'] === '0' ? '選択無し' : $shokuzaiData['企業食材']['chubunruiName']); ?>
                                <?= $this->AspitFood->hidden('chubunruiName', ['value' => $shokuzaiData['企業食材']['chubunruiName']]) ?>
                                <?= $this->AspitFood->hidden('chubunruiCode', ['id' => 'hiddenChubunruiCode', 'value' => $shokuzaiData['企業食材']['chubunruiCode']]) ?>
                            </td>
                            <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                                <?= h($shokuzaiData['業者企業食材']['chubunruiName_Gyosha']); ?>
                                <?= $this->AspitFood->hidden('chubunruiName_Gyosha', ['value' => $shokuzaiData['業者企業食材']['chubunruiName_Gyosha']]) ?>
                                <?= $this->AspitFood->hidden('chubunruiCode_Gyosha', ['value' => $shokuzaiData['業者企業食材']['chubunruiCode_Gyosha']]) ?>
                            </td>
                        <?php else: ?>
                            <td class="cell-criteria-field" colspan="2">
                                <?= h($shokuzaiData['企業食材']['chubunruiCode'] === '0' ? '選択無し' : $shokuzaiData['企業食材']['chubunruiName']); ?>
                                <?= $this->AspitFood->hidden('chubunruiName', ['value' => $shokuzaiData['企業食材']['chubunruiName']]) ?>
                                <?= $this->AspitFood->hidden('chubunruiCode', ['value' => $shokuzaiData['企業食材']['chubunruiCode']]) ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endif; ?>
                <?php if ($shokuzaiData['企業食材']['hanseihinKubun'] !== '1'): ?>
                    <tr>
                        <td class="criteria-cell-label">取扱開始日</td>
                        <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['企業食材']['handlingDateStart'], $shokuzaiData['業者企業食材']['handlingDateStart_Gyosha'], $cellColorFlag)) ?>"
                            colspan="<?= h($cellColorFlag ? '1' : '2') ?>">
                            <?php if ($shokuzaiData['企業食材']['handlingDateStart'] !== ''): ?>
                                <?= h(date_create_immutable($shokuzaiData['企業食材']['handlingDateStart'])->format(DateTimeUtility::DATE_JP)); ?>
                            <?php endif; ?>
                            <?= $this->AspitFood->hidden('handlingDateStart', ['value' => $shokuzaiData['企業食材']['handlingDateStart']]) ?>
                        </td>
                        <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                            <?php if ($shokuzaiData['業者企業食材']['handlingDateStart_Gyosha'] !== ''): ?>
                                <?= h(date_create_immutable($shokuzaiData['業者企業食材']['handlingDateStart_Gyosha'])->format(DateTimeUtility::DATE_JP)); ?>
                            <?php endif; ?>
                            <?= $this->AspitFood->hidden('handlingDateStart_Gyosha', ['value' => $shokuzaiData['業者企業食材']['handlingDateStart_Gyosha']]) ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">取扱終了日</td>
                        <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['企業食材']['handlingDateEnd'], $shokuzaiData['業者企業食材']['handlingDateEnd_Gyosha'], $cellColorFlag)) ?>"
                            colspan="<?= h($cellColorFlag ? '1' : '2') ?>">
                            <?php if ($shokuzaiData['企業食材']['handlingDateEnd'] !== ''): ?>
                                <?= h(date_create_immutable($shokuzaiData['企業食材']['handlingDateEnd'])->format(DateTimeUtility::DATE_JP)); ?>
                            <?php endif; ?>
                            <?= $this->AspitFood->hidden('handlingDateEnd', ['value' => $shokuzaiData['企業食材']['handlingDateEnd']]) ?>
                        </td>
                        <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                            <?php if ($shokuzaiData['業者企業食材']['handlingDateEnd_Gyosha'] !== ''): ?>
                                <?= h(date_create_immutable($shokuzaiData['業者企業食材']['handlingDateEnd_Gyosha'])->format(DateTimeUtility::DATE_JP)); ?>
                            <?php endif; ?>
                            <?= $this->AspitFood->hidden('handlingDateEnd_Gyosha', ['value' => $shokuzaiData['業者企業食材']['handlingDateEnd_Gyosha']]) ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <tr>
                    <td class="criteria-cell-label">仕入区分</td>
                    <td class="cell-criteria-field" colspan="2">
                        <?= h($kubunData['shiireKubun'][$shokuzaiData['企業食材']['shiireKubun']]); ?>
                        <?= $this->AspitFood->hidden('shiireKubun', ['value' => $shokuzaiData['企業食材']['shiireKubun']]) ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">経費区分</td>
                    <td class="cell-criteria-field" colspan="2">
                        <?= h($kubunData['expensesKubun'][$shokuzaiData['企業食材']['expensesKubun']]); ?>
                        <?= $this->AspitFood->hidden('expensesKubun', ['value' => $shokuzaiData['企業食材']['expensesKubun']]) ?>
                    </td>
                </tr>
                <?php if ($shokuzaiData['企業食材']['hanseihinKubun'] !== '1' && $masterSettingData['企業修正']['食の安心情報ｻｰﾋﾞｽ使用区分'] === '1'): ?>
                    <tr>
                        <td class="criteria-cell-label">商品情報管理区分</td>
                        <td class="cell-criteria-field" colspan="2">
                            <?= h($kubunData['infoKanriKubun'][$shokuzaiData['企業食材']['infoKanriKubun']]); ?>
                            <?= $this->AspitFood->hidden('infoKanriKubun', ['val' => $shokuzaiData['企業食材']['infoKanriKubun']]); ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php if (count($tanabanData) > 1): ?>
                    <tr>
                        <td class="criteria-cell-label">棚番</td>
                        <td class="cell-criteria-field" colspan="2">
                            <?= h($shokuzaiData['企業食材']['tanabanCode'] === '0' ? '選択無し' : $tanabanData[$shokuzaiData['企業食材']['tanabanCode']]); ?>
                            <?= $this->AspitFood->hidden('tanabanCode', ['value' => $shokuzaiData['企業食材']['tanabanCode']]) ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <tr>
                    <td class="criteria-cell-label">PB/NB区分</td>
                    <td class="cell-criteria-field" colspan="2">
                        <?= h($kubunData['brandKubun'][$shokuzaiData['企業食材']['brandKubun']]) ?>
                        <?= $this->AspitFood->hidden('brandKubun', ['value' => $shokuzaiData['企業食材']['brandKubun']]) ?>
                    </td>
                </tr>
                <?php if (in_array($masterSettingData['発注基本']['食材特殊フォーマット使用フラグ'], ['1', '2'])): ?>
                    <tr>
                        <td class="criteria-cell-label">自社管理項目</td>
                        <td class="cell-criteria-field" colspan="2">
                            <?= h($shokuzaiData['企業食材']['jishaKanriItem']); ?>
                            <?= $this->AspitFood->hidden('jishaKanriItem', ['value' => $shokuzaiData['企業食材']['jishaKanriItem']]) ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php if ($masterSettingData['発注基本']['食材特殊フォーマット使用フラグ'] === '2'): ?>
                    <tr>
                        <td class="criteria-cell-label">ロス管理対象区分</td>
                        <td class="cell-criteria-field" colspan="2">
                            <?= h($kubunData['lossKanriTargetKubun'][$shokuzaiData['企業食材']['lossKanriTargetKubun']]) ?>
                            <?= $this->AspitFood->hidden('lossKanriTargetKubun', ['value' => $shokuzaiData['企業食材']['lossKanriTargetKubun']]) ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php if ($shokuzaiData['企業食材']['hanseihinKubun'] !== '1' && $masterSettingData['発注ｺﾝﾄﾛｰﾙ']['小分け入力利用区分'] === '1'): ?>
                    <tr>
                        <td class="criteria-cell-label">小分け対象区分</td>
                        <td class="cell-criteria-field" colspan="2">
                            <?= h($kubunData['kowakeTargetFlag'][$shokuzaiData['企業食材']['kowakeTargetFlag']]); ?>
                            <?= $this->AspitFood->hidden('kowakeTargetFlag', ['value' => $shokuzaiData['企業食材']['kowakeTargetFlag']]) ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </table>
            <?php if ($shokuzaiData['企業食材']['hanseihinKubun'] !== '1'): ?>
                <div class="div-blank"></div>
                <table class="criteria-table">
                    <tr>
                        <td class="criteria-cell-label">仕入先名称</td>
                        <td class="cell-criteria-field">
                            <?= h($shokuzaiData['企業食材']['shiiresakiName']); ?>
                            <?= $this->AspitFood->hidden('shiiresakiName', ['value' => $shokuzaiData['企業食材']['shiiresakiName']]) ?>
                            <?= $this->AspitFood->hidden('shiiresakiCode', ['value' => $shokuzaiData['企業食材']['shiiresakiCode']]) ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">仕入先食材コード</td>
                        <td class="cell-criteria-field">
                            <?= h($shokuzaiData['業者企業食材']['gyoshaShokuzaiCode']); ?>
                            <?= $this->AspitFood->hidden('gyoshaShokuzaiCode', ['value' => $shokuzaiData['業者企業食材']['gyoshaShokuzaiCode']]) ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">仕入先食材名称</td>
                        <td class="cell-criteria-field">
                            <?= h($shokuzaiData['業者企業食材']['gyoshaShokuzaiName']); ?>
                            <?= $this->AspitFood->hidden('gyoshaShokuzaiName', ['value' => $shokuzaiData['業者企業食材']['gyoshaShokuzaiName']]) ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">仕入先食材ｶﾅ名称</td>
                        <td class="cell-criteria-field">
                            <?= h($shokuzaiData['業者企業食材']['gyoshaShokuzaiKana']); ?>
                            <?= $this->AspitFood->hidden('gyoshaShokuzaiKana', ['value' => $shokuzaiData['業者企業食材']['gyoshaShokuzaiKana']]) ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">規格</td>
                        <td class="cell-criteria-field">
                            <?= h($shokuzaiData['企業食材']['kikakuName']); ?>
                            <?= $this->AspitFood->hidden('kikakuName', ['value' => $shokuzaiData['企業食材']['kikakuName']]) ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">規格ｶﾅ名称</td>
                        <td class="cell-criteria-field">
                            <?= h($shokuzaiData['企業食材']['kikakuKana']); ?>
                            <?= $this->AspitFood->hidden('kikakuKana', ['value' => $shokuzaiData['企業食材']['kikakuKana']]) ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">配送パターン</td>
                        <td class="cell-criteria-field">
                            <?= h($shokuzaiData['業者企業食材']['deliveryPatternName']); ?>
                            <?= $this->AspitFood->hidden('deliveryPatternName', ['value' => $shokuzaiData['業者企業食材']['deliveryPatternName']]) ?>
                            <?= $this->AspitFood->hidden('deliveryPatternCode', ['value' => $shokuzaiData['業者企業食材']['deliveryPatternCode']]) ?>
                        </td>
                    </tr>
                    <?php if ($shokuzaiData['追加配送ﾊﾟﾀｰﾝCDﾘｽﾄ']): ?>
                        <tr>
                            <td class="criteria-cell-label criteria-label-indent">追加配送パターン</td>
                            <td class="cell-criteria-field">
                                <?= h(join(',', $shokuzaiData['追加配送ﾊﾟﾀｰﾝ名称ﾘｽﾄ'])) ?>
                                <?= $this->AspitFood->hidden('addDeliveryPatternCodeList', ['value' => join(',', $shokuzaiData['追加配送ﾊﾟﾀｰﾝCDﾘｽﾄ'])]) ?>
                                <?= $this->AspitFood->hidden('addDeliveryPatternNameList', ['value' => join(',', $shokuzaiData['追加配送ﾊﾟﾀｰﾝ名称ﾘｽﾄ'])]) ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <tr>
                        <td class="criteria-cell-label">温度帯</td>
                        <td class="cell-criteria-field">
                            <?= h($kubunData['temperatureZone'][$shokuzaiData['業者企業食材']['temperatureZone']]) ?>
                            <?= $this->AspitFood->hidden('temperatureZone', ['value' => $shokuzaiData['業者企業食材']['temperatureZone']]) ?>
                        </td>
                    </tr>
                    <?php if ($masterSettingData['企業修正']['食材承認ルート設定使用段階'] !== '0'): ?>
                        <tr id="shoninRouteCodeRow"
                            class="<?= h($kigyoShiiresaki['shoninRouteUseKubun'] === '1' ? '' : 'display-none') ?>">
                            <td class="criteria-cell-label">食材承認ルート</td>
                            <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['企業食材']['shoninRouteCode'], $shokuzaiData['企業食材']['prevShoninRouteCode'],
                                $requestData['hidShoriMode'] === ShoriMode::SHONIN && $dataMode->getCurrentDataMode() !== DataMode::INSERT_NOT_EXISTS)) ?>">
                                <?php if ($shokuzaiData['企業食材']['shoninRouteCode'] !== '0'): ?>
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
                <?php if ($cellColorFlag): ?>
                    <?php if ($requestData['hidShoriMode'] === ShoriMode::SHONIN): ?>
                        <div class="shokuzai-cell-information">
                            <label class="cell_field shokuzai-cell-default"></label>
                            <span class="cell_span">：&nbsp;&nbsp; 承認が必要な項目の現在設定情報</span>
                            <label class="cell_field shokuzai-cell-changed"></label>
                            <span class="cell_span">：&nbsp;&nbsp; 前回と内容が異なる項目</span>
                            <label class="cell_field shokuzai-cell-caution"></label>
                            <span class="cell_span">：&nbsp;&nbsp; 前回と内容が異なる項目（注意項目）</span>
                        </div>
                    <?php else: ?>
                        <div class="shokuzai-cell-information">
                            <label class="cell_field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>"></label>
                            <span class="cell_span">：&nbsp;&nbsp;  仕入先での設定情報</span>
                            <label class="cell_field shokuzai-cell-changed"></label>
                            <span class="cell_span">：&nbsp;&nbsp; 仕入先と内容が異なる項目</span>
                            <label class="cell_field shokuzai-cell-caution"></label>
                            <span class="cell_span">：&nbsp;&nbsp; 仕入先と内容が異なる項目（注意項目）</span>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="div-blank"></div>
                <?php endif; ?>
            <?php else: ?>
                <div class="div-blank"></div>
            <?php endif; ?>

            <?php if ($shokuzaiData['企業食材']['hanseihinKubun'] !== '1'): ?>
                <?php
                $tankaTableColSpan = 3;
                $tankaTableColSpan += $shokuzaiData['業者企業食材']['settingFlag2'] === '1' ? 2 : 0;
                $tankaTableColSpan += $shokuzaiData['業者企業食材']['settingFlag3'] === '1' ? 2 : 0;
                ?>
                <table class="criteria-table criteria-table-unit-price">
                    <?php if ($tradeSetting['nPriceUseKubun'] === '1'): ?>
                        <tr>
                            <td class="criteria-cell-label">単価の重複設定</td>
                            <td class="criteria-cell-label table-cell-center"
                                colspan="<?= h($cellColorFlag ? '2' : '1') ?>">単価
                            </td>
                            <?php if ($shokuzaiData['業者企業食材']['settingFlag2'] === '1'): ?>
                                <td class="criteria-cell-label table-cell-center"
                                    colspan="<?= h($cellColorFlag ? '2' : '1') ?>">単価２
                                </td>
                            <?php endif; ?>
                            <?php if ($shokuzaiData['業者企業食材']['settingFlag3'] === '1'): ?>
                                <td class="criteria-cell-label table-cell-center"
                                    colspan="<?= h($cellColorFlag ? '2' : '1') ?>">単価３
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endif; ?>
                    <?php if ($shokuzaiData['業者企業食材']['newPriceBeginDate'] || $shokuzaiData['業者企業食材']['newPriceBeginDate_Gyosha']): ?>
                        <tr>
                            <td class="criteria-cell-label table-cell-center" colspan="<?= h($tankaTableColSpan) ?>">
                                新単価設定
                            </td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">新単価開始日</td>
                            <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['newPriceBeginDate'], $shokuzaiData['業者企業食材']['newPriceBeginDate_Gyosha'], $cellColorFlag)) ?>">
                                <?php if ($shokuzaiData['業者企業食材']['newPriceBeginDate'] !== ''): ?>
                                    <?php $priceBeginDate = date_create_immutable($shokuzaiData['業者企業食材']['newPriceBeginDate'])->format(DateTimeUtility::DATE_JP); ?>
                                    <?= h($priceBeginDate . 'より適用されます'); ?>
                                <?php endif; ?>
                                <?= $this->AspitFood->hidden('newPriceBeginDate', ['value' => $shokuzaiData['業者企業食材']['newPriceBeginDate']]) ?>
                            </td>
                            <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                                <?php if ($shokuzaiData['業者企業食材']['newPriceBeginDate_Gyosha'] !== ''): ?>
                                    <?php $priceBeginDate = date_create_immutable($shokuzaiData['業者企業食材']['newPriceBeginDate_Gyosha'])->format(DateTimeUtility::DATE_JP); ?>
                                    <?= h($priceBeginDate . 'より適用されます'); ?>
                                <?php endif; ?>
                                <?= $this->AspitFood->hidden('newPriceBeginDate_Gyosha', ['value' => $shokuzaiData['業者企業食材']['newPriceBeginDate_Gyosha']]) ?>
                            </td>
                            <?php if ($shokuzaiData['業者企業食材']['settingFlag2'] === '1'): ?>
                                <td class="cell-criteria-field"></td>
                                <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>"></td>
                            <?php endif; ?>
                            <?php if ($shokuzaiData['業者企業食材']['settingFlag3'] === '1'): ?>
                                <td class="cell-criteria-field"></td>
                                <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>"></td>
                            <?php endif; ?>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">本部新単価</td>
                            <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['newHonbuTanka'], $shokuzaiData['業者企業食材']['newHonbuTanka_Gyosha'], $cellColorFlag)) ?>">
                                <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newHonbuTanka'], 2, true)); ?>
                                <?= $this->AspitFood->hidden('newHonbuTanka', ['value' => $shokuzaiData['業者企業食材']['newHonbuTanka']]) ?>
                            </td>
                            <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                                <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newHonbuTanka_Gyosha'], 2, true)); ?>
                                <?= $this->AspitFood->hidden('newHonbuTanka_Gyosha', ['value' => $shokuzaiData['業者企業食材']['newHonbuTanka_Gyosha']]) ?>
                            </td>
                            <?php if ($shokuzaiData['業者企業食材']['settingFlag2'] === '1'): ?>
                                <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['newHonbuTanka2'], $shokuzaiData['業者企業食材']['newHonbuTanka_Gyosha2'], $cellColorFlag)) ?>">
                                    <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newHonbuTanka2'], 2, true)); ?>
                                    <?= $this->AspitFood->hidden('newHonbuTanka2', ['value' => $shokuzaiData['業者企業食材']['newHonbuTanka2']]) ?>
                                </td>
                                <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                                    <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newHonbuTanka_Gyosha2'], 2, true)); ?>
                                    <?= $this->AspitFood->hidden('newHonbuTanka_Gyosha2', ['value' => $shokuzaiData['業者企業食材']['newHonbuTanka_Gyosha2']]) ?>
                                </td>
                            <?php endif; ?>
                            <?php if ($shokuzaiData['業者企業食材']['settingFlag3'] === '1'): ?>
                                <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['newHonbuTanka3'], $shokuzaiData['業者企業食材']['newHonbuTanka_Gyosha3'], $cellColorFlag)) ?>">
                                    <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newHonbuTanka3'], 2, true)); ?>
                                    <?= $this->AspitFood->hidden('newHonbuTanka3', ['value' => $shokuzaiData['業者企業食材']['newHonbuTanka3']]) ?>
                                </td>
                                <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                                    <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newHonbuTanka_Gyosha3'], 2, true)); ?>
                                    <?= $this->AspitFood->hidden('newHonbuTanka_Gyosha3', ['value' => $shokuzaiData['業者企業食材']['newHonbuTanka_Gyosha3']]) ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">店舗新単価</td>
                            <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['newTenpoTanka'], $shokuzaiData['業者企業食材']['newTenpoTanka_Gyosha'], $cellColorFlag) .
                            $functionGetCellColorClass($shokuzaiData['業者企業食材']['newTenpoTankaKubun'], $shokuzaiData['業者企業食材']['newTenpoTankaKubun_Gyosha'], $cellColorFlag) ? 'shokuzai-cell-changed' : '') ?>">
                                <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newTenpoTanka'], 2, true)); ?>
                                （<?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newTenpoPrice'], 2, true)) ?>）<br>
                                （<?= h($kubunData['tankaKubun'][$shokuzaiData['業者企業食材']['newTenpoTankaKubun']]) ?>）
                                <?= $this->AspitFood->hidden('newTenpoTanka', ['value' => $shokuzaiData['業者企業食材']['newTenpoTanka']]) ?>
                                <?= $this->AspitFood->hidden('newTenpoTankaKubun', ['value' => $shokuzaiData['業者企業食材']['newTenpoTankaKubun']]) ?>
                            </td>
                            <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                                <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newTenpoTanka_Gyosha'], 2, true)); ?>
                                （<?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newTenpoPrice_Gyosha'], 2, true)) ?>
                                ）<br>
                                （<?= h($kubunData['tankaKubun'][$shokuzaiData['業者企業食材']['newTenpoTankaKubun_Gyosha']]) ?>
                                ）
                                <?= $this->AspitFood->hidden('newTenpoTanka_Gyosha', ['value' => $shokuzaiData['業者企業食材']['newTenpoTanka_Gyosha']]) ?>
                                <?= $this->AspitFood->hidden('newTenpoTankaKubun_Gyosha', ['value' => $shokuzaiData['業者企業食材']['newTenpoTankaKubun_Gyosha']]) ?>
                            </td>
                            <?php if ($shokuzaiData['業者企業食材']['settingFlag2'] === '1'): ?>
                                <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['newTenpoTanka2'], $shokuzaiData['業者企業食材']['newTenpoTanka_Gyosha2'], $cellColorFlag) .
                                $functionGetCellColorClass($shokuzaiData['業者企業食材']['newTenpoTankaKubun2'], $shokuzaiData['業者企業食材']['newTenpoTankaKubun_Gyosha2'], $cellColorFlag) ? 'shokuzai-cell-changed' : '') ?>">
                                    <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newTenpoTanka2'], 2, true)); ?>
                                    （<?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newTenpoPrice2'], 2, true)) ?>
                                    ）<br>
                                    （<?= h($kubunData['tankaKubun'][$shokuzaiData['業者企業食材']['newTenpoTankaKubun2']]) ?>）
                                    <?= $this->AspitFood->hidden('newTenpoTanka2', ['value' => $shokuzaiData['業者企業食材']['newTenpoTanka2']]) ?>
                                    <?= $this->AspitFood->hidden('newTenpoTankaKubun2', ['value' => $shokuzaiData['業者企業食材']['newTenpoTankaKubun2']]) ?>
                                </td>
                                <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                                    <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newTenpoTanka_Gyosha2'], 2, true)); ?>
                                    （<?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newTenpoPrice_Gyosha2'], 2, true)) ?>
                                    ）<br>
                                    （<?= h($kubunData['tankaKubun'][$shokuzaiData['業者企業食材']['newTenpoTankaKubun_Gyosha2']]) ?>
                                    ）
                                    <?= $this->AspitFood->hidden('newTenpoTanka_Gyosha2', ['value' => $shokuzaiData['業者企業食材']['newTenpoTanka_Gyosha2']]) ?>
                                    <?= $this->AspitFood->hidden('newTenpoTankaKubun_Gyosha2', ['value' => $shokuzaiData['業者企業食材']['newTenpoTankaKubun_Gyosha2']]) ?>
                                </td>
                            <?php endif; ?>
                            <?php if ($shokuzaiData['業者企業食材']['settingFlag3'] === '1'): ?>
                                <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['newTenpoTanka3'], $shokuzaiData['業者企業食材']['newTenpoTanka_Gyosha3'], $cellColorFlag) .
                                $functionGetCellColorClass($shokuzaiData['業者企業食材']['newTenpoTankaKubun3'], $shokuzaiData['業者企業食材']['newTenpoTankaKubun_Gyosha3'], $cellColorFlag) ? 'shokuzai-cell-changed' : '') ?>">
                                    <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newTenpoTanka3'], 2, true)); ?>
                                    （<?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newTenpoPrice3'], 2, true)) ?>
                                    ）<br>
                                    （<?= h($kubunData['tankaKubun'][$shokuzaiData['業者企業食材']['newTenpoTankaKubun3']]) ?>）
                                    <?= $this->AspitFood->hidden('newTenpoTanka3', ['value' => $shokuzaiData['業者企業食材']['newTenpoTanka3']]) ?>
                                    <?= $this->AspitFood->hidden('newTenpoTankaKubun3', ['value' => $shokuzaiData['業者企業食材']['newTenpoTankaKubun3']]) ?>
                                </td>
                                <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                                    <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newTenpoTanka_Gyosha3'], 2, true)); ?>
                                    （<?= h($functionNumberFormat($shokuzaiData['業者企業食材']['newTenpoPrice_Gyosha3'], 2, true)) ?>
                                    ）<br>
                                    （<?= h($kubunData['tankaKubun'][$shokuzaiData['業者企業食材']['newTenpoTankaKubun_Gyosha3']]) ?>
                                    ）
                                    <?= $this->AspitFood->hidden('newTenpoTanka_Gyosha3', ['value' => $shokuzaiData['業者企業食材']['newTenpoTanka_Gyosha3']]) ?>
                                    <?= $this->AspitFood->hidden('newTenpoTankaKubun_Gyosha3', ['value' => $shokuzaiData['業者企業食材']['newTenpoTankaKubun_Gyosha3']]) ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endif; ?>
                    <tr>
                        <td class="criteria-cell-label table-cell-center" colspan="<?= h($tankaTableColSpan) ?>">
                            単価設定
                        </td>
                    </tr>
                    <?php if ($shokuzaiData['業者企業食材']['newPriceBeginDate']): ?>
                        <tr>
                            <td class="criteria-cell-label">単価終了日</td>
                            <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['priceDateEnd'], $shokuzaiData['業者企業食材']['priceDateEnd_Gyosha'], $cellColorFlag)) ?>">
                                <?php if ($shokuzaiData['業者企業食材']['priceDateEnd'] !== ''): ?>
                                    <?php $priceDateEnd = date_create_immutable($shokuzaiData['業者企業食材']['priceDateEnd'])->format(DateTimeUtility::DATE_JP); ?>
                                    <?= h($priceDateEnd . 'まで適用されます'); ?>
                                <?php endif; ?>
                                <?= $this->AspitFood->hidden('priceDateEnd', ['value' => $shokuzaiData['業者企業食材']['priceDateEnd']]) ?>
                            </td>
                            <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                                <?php if ($shokuzaiData['業者企業食材']['priceDateEnd_Gyosha'] !== ''): ?>
                                    <?php $priceDateEnd = date_create_immutable($shokuzaiData['業者企業食材']['priceDateEnd_Gyosha'])->format(DateTimeUtility::DATE_JP); ?>
                                    <?= h($priceDateEnd . 'まで適用されます'); ?>
                                <?php endif; ?>
                                <?= $this->AspitFood->hidden('priceDateEnd_Gyosha', ['value' => $shokuzaiData['業者企業食材']['priceDateEnd_Gyosha']]) ?>
                            </td>
                            <?php if ($shokuzaiData['業者企業食材']['settingFlag2'] === '1'): ?>
                                <td class="cell-criteria-field"></td>
                                <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>"></td>
                            <?php endif; ?>
                            <?php if ($shokuzaiData['業者企業食材']['settingFlag3'] === '1'): ?>
                                <td class="cell-criteria-field"></td>
                                <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>"></td>
                            <?php endif; ?>
                        </tr>
                    <?php endif; ?>
                    <tr>
                        <td class="criteria-cell-label">本部単価</td>
                        <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['honbuTanka'], $shokuzaiData['業者企業食材']['honbuTanka_Gyosha'], $cellColorFlag)) ?>">
                            <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['honbuTanka'], 2, true)); ?>
                            <?= $this->AspitFood->hidden('honbuTanka', ['value' => $shokuzaiData['業者企業食材']['honbuTanka']]) ?>
                        </td>
                        <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                            <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['honbuTanka_Gyosha'], 2, true)); ?>
                            <?= $this->AspitFood->hidden('honbuTanka_Gyosha', ['value' => $shokuzaiData['業者企業食材']['honbuTanka_Gyosha']]) ?>
                        </td>
                        <?php if ($shokuzaiData['業者企業食材']['settingFlag2'] === '1'): ?>
                            <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['honbuTanka2'], $shokuzaiData['業者企業食材']['honbuTanka_Gyosha2'], $cellColorFlag)) ?>">
                                <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['honbuTanka2'], 2, true)); ?>
                                <?= $this->AspitFood->hidden('honbuTanka2', ['value' => $shokuzaiData['業者企業食材']['honbuTanka2']]) ?>
                            </td>
                            <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                                <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['honbuTanka_Gyosha2'], 2, true)); ?>
                                <?= $this->AspitFood->hidden('honbuTanka_Gyosha2', ['value' => $shokuzaiData['業者企業食材']['honbuTanka_Gyosha2']]) ?>
                            </td>
                        <?php endif; ?>
                        <?php if ($shokuzaiData['業者企業食材']['settingFlag3'] === '1'): ?>
                            <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['honbuTanka3'], $shokuzaiData['業者企業食材']['honbuTanka_Gyosha3'], $cellColorFlag)) ?>">
                                <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['honbuTanka3'], 2, true)); ?>
                                <?= $this->AspitFood->hidden('honbuTanka3', ['value' => $shokuzaiData['業者企業食材']['honbuTanka3']]) ?>
                            </td>
                            <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                                <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['honbuTanka_Gyosha3'], 2, true)); ?>
                                <?= $this->AspitFood->hidden('honbuTanka_Gyosha3', ['value' => $shokuzaiData['業者企業食材']['honbuTanka_Gyosha3']]) ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">店舗単価</td>
                        <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['tenpoTanka'], $shokuzaiData['業者企業食材']['tenpoTanka_Gyosha'], $cellColorFlag) .
                        $functionGetCellColorClass($shokuzaiData['業者企業食材']['tenpoTankaKubun'], $shokuzaiData['業者企業食材']['tenpoTankaKubun_Gyosha'], $cellColorFlag) ? 'shokuzai-cell-changed' : '') ?>">
                            <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['tenpoTanka'], 2, true)); ?>
                            （<?= h($functionNumberFormat($shokuzaiData['業者企業食材']['tenpoPrice'], 2, true)) ?>）<br>
                            （<?= h($kubunData['tankaKubun'][$shokuzaiData['業者企業食材']['tenpoTankaKubun']]) ?>）
                            <?= $this->AspitFood->hidden('tenpoTanka', ['value' => $shokuzaiData['業者企業食材']['tenpoTanka']]) ?>
                            <?= $this->AspitFood->hidden('tenpoTankaKubun', ['value' => $shokuzaiData['業者企業食材']['tenpoTankaKubun']]) ?>
                        </td>
                        <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                            <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['tenpoTanka_Gyosha'], 2, true)); ?>
                            （<?= h($functionNumberFormat($shokuzaiData['業者企業食材']['tenpoPrice_Gyosha'], 2, true)) ?>）<br>
                            （<?= h($kubunData['tankaKubun'][$shokuzaiData['業者企業食材']['tenpoTankaKubun_Gyosha']]) ?>）
                            <?= $this->AspitFood->hidden('tenpoTanka_Gyosha', ['value' => $shokuzaiData['業者企業食材']['tenpoTanka_Gyosha']]) ?>
                            <?= $this->AspitFood->hidden('tenpoTankaKubun_Gyosha', ['value' => $shokuzaiData['業者企業食材']['tenpoTankaKubun_Gyosha']]) ?>
                        </td>
                        <?php if ($shokuzaiData['業者企業食材']['settingFlag2'] === '1'): ?>
                            <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['tenpoTanka2'], $shokuzaiData['業者企業食材']['tenpoTanka_Gyosha2'], $cellColorFlag) .
                            $functionGetCellColorClass($shokuzaiData['業者企業食材']['tenpoTankaKubun2'], $shokuzaiData['業者企業食材']['tenpoTankaKubun_Gyosha2'], $cellColorFlag) ? 'shokuzai-cell-changed' : '') ?>">
                                <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['tenpoTanka2'], 2, true)); ?>
                                （<?= h($functionNumberFormat($shokuzaiData['業者企業食材']['tenpoPrice2'], 2, true)) ?>）<br>
                                （<?= h($kubunData['tankaKubun'][$shokuzaiData['業者企業食材']['tenpoTankaKubun2']]) ?>）
                                <?= $this->AspitFood->hidden('tenpoTanka2', ['value' => $shokuzaiData['業者企業食材']['tenpoTanka2']]) ?>
                                <?= $this->AspitFood->hidden('tenpoTankaKubun2', ['value' => $shokuzaiData['業者企業食材']['tenpoTankaKubun2']]) ?>
                            </td>
                            <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                                <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['tenpoTanka_Gyosha2'], 2, true)); ?>
                                （<?= h($functionNumberFormat($shokuzaiData['業者企業食材']['tenpoPrice_Gyosha2'], 2, true)) ?>
                                ）<br>
                                （<?= h($kubunData['tankaKubun'][$shokuzaiData['業者企業食材']['tenpoTankaKubun_Gyosha2']]) ?>）
                                <?= $this->AspitFood->hidden('tenpoTanka_Gyosha2', ['value' => $shokuzaiData['業者企業食材']['tenpoTanka_Gyosha2']]) ?>
                                <?= $this->AspitFood->hidden('tenpoTankaKubun_Gyosha2', ['value' => $shokuzaiData['業者企業食材']['tenpoTankaKubun_Gyosha2']]) ?>
                            </td>
                        <?php endif; ?>
                        <?php if ($shokuzaiData['業者企業食材']['settingFlag3'] === '1'): ?>
                            <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['tenpoTanka3'], $shokuzaiData['業者企業食材']['tenpoTanka_Gyosha3'], $cellColorFlag) .
                            $functionGetCellColorClass($shokuzaiData['業者企業食材']['tenpoTankaKubun3'], $shokuzaiData['業者企業食材']['tenpoTankaKubun_Gyosha3'], $cellColorFlag) ? 'shokuzai-cell-changed' : '') ?>">
                                <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['tenpoTanka3'], 2, true)); ?>
                                （<?= h($functionNumberFormat($shokuzaiData['業者企業食材']['tenpoPrice3'], 2, true)) ?>）<br>
                                （<?= h($kubunData['tankaKubun'][$shokuzaiData['業者企業食材']['tenpoTankaKubun3']]) ?>）
                                <?= $this->AspitFood->hidden('tenpoTanka3', ['value' => $shokuzaiData['業者企業食材']['tenpoTanka3']]) ?>
                                <?= $this->AspitFood->hidden('tenpoTankaKubun3', ['value' => $shokuzaiData['業者企業食材']['tenpoTankaKubun3']]) ?>
                            </td>
                            <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                                <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['tenpoTanka_Gyosha3'], 2, true)); ?>
                                （<?= h($functionNumberFormat($shokuzaiData['業者企業食材']['tenpoPrice_Gyosha3'], 2, true)) ?>
                                ）<br>
                                （<?= h($kubunData['tankaKubun'][$shokuzaiData['業者企業食材']['tenpoTankaKubun_Gyosha3']]) ?>）
                                <?= $this->AspitFood->hidden('tenpoTanka_Gyosha3', ['value' => $shokuzaiData['業者企業食材']['tenpoTanka_Gyosha3']]) ?>
                                <?= $this->AspitFood->hidden('tenpoTankaKubun_Gyosha3', ['value' => $shokuzaiData['業者企業食材']['tenpoTankaKubun_Gyosha3']]) ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                </table>
                <div class="div-blank"></div>
                <table class="criteria-table criteria-table-unit-price">
                    <tr>
                        <td class="criteria-cell-label table-cell-center" colspan="7">その他情報</td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">発注単位</td>
                        <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['hacchuUnit'], $shokuzaiData['業者企業食材']['hacchuUnit_Gyosha'], $cellColorFlag, true)) ?>">
                            <?= h($unitData[$shokuzaiData['業者企業食材']['hacchuUnit']]); ?>
                            <?= $this->AspitFood->hidden('hacchuUnit', ['value' => $shokuzaiData['業者企業食材']['hacchuUnit']]) ?>
                        </td>
                        <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                            <?= h($shokuzaiData['業者企業食材']['hacchuUnit_Gyosha'] !== '-1' ? $unitData[$shokuzaiData['業者企業食材']['hacchuUnit_Gyosha']] : ''); ?>
                            <?= $this->AspitFood->hidden('hacchuUnit_Gyosha', ['value' => $shokuzaiData['業者企業食材']['hacchuUnit_Gyosha']]) ?>
                        </td>
                        <?php if ($shokuzaiData['業者企業食材']['settingFlag2'] === '1'): ?>
                            <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['hacchuUnit2'], $shokuzaiData['業者企業食材']['hacchuUnit_Gyosha2'], $cellColorFlag, true)) ?>">
                                <?= h($unitData[$shokuzaiData['業者企業食材']['hacchuUnit2']]); ?>
                                <?= $this->AspitFood->hidden('hacchuUnit2', ['value' => $shokuzaiData['業者企業食材']['hacchuUnit2']]) ?>
                            </td>
                            <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                                <?= h($shokuzaiData['業者企業食材']['hacchuUnit_Gyosha2'] !== '-1' ? $unitData[$shokuzaiData['業者企業食材']['hacchuUnit_Gyosha2']] : ''); ?>
                                <?= $this->AspitFood->hidden('hacchuUnit_Gyosha2', ['value' => $shokuzaiData['業者企業食材']['hacchuUnit_Gyosha2']]) ?>
                            </td>
                        <?php endif; ?>
                        <?php if ($shokuzaiData['業者企業食材']['settingFlag3'] === '1'): ?>
                            <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['hacchuUnit3'], $shokuzaiData['業者企業食材']['hacchuUnit_Gyosha3'], $cellColorFlag, true)) ?>">
                                <?= h($unitData[$shokuzaiData['業者企業食材']['hacchuUnit3']]); ?>
                                <?= $this->AspitFood->hidden('hacchuUnit3', ['value' => $shokuzaiData['業者企業食材']['hacchuUnit3']]) ?>
                            </td>
                            <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                                <?= h($shokuzaiData['業者企業食材']['hacchuUnit_Gyosha3'] !== '-1' ? $unitData[$shokuzaiData['業者企業食材']['hacchuUnit_Gyosha3']] : ''); ?>
                                <?= $this->AspitFood->hidden('hacchuUnit_Gyosha3', ['value' => $shokuzaiData['業者企業食材']['hacchuUnit_Gyosha3']]) ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">発注入数</td>
                        <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['irisu'], $shokuzaiData['業者企業食材']['irisu_Gyosha'], $cellColorFlag, true)) ?>">
                            <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['irisu'], 3, true)); ?>
                            <?= $this->AspitFood->hidden('irisu', ['value' => $functionNumberFormat($shokuzaiData['業者企業食材']['irisu'], 3, false)]) ?>
                        </td>
                        <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                            <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['irisu_Gyosha'], 3, true)); ?>
                            <?= $this->AspitFood->hidden('irisu_Gyosha', ['value' => $functionNumberFormat($shokuzaiData['業者企業食材']['irisu_Gyosha'], 3, false)]) ?>
                        </td>
                        <?php if ($shokuzaiData['業者企業食材']['settingFlag2'] === '1'): ?>
                            <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['irisu2'], $shokuzaiData['業者企業食材']['irisu_Gyosha2'], $cellColorFlag, true)) ?>">
                                <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['irisu2'], 3, true)); ?>
                                <?= $this->AspitFood->hidden('irisu2', ['value' => $functionNumberFormat($shokuzaiData['業者企業食材']['irisu2'], 3, false)]) ?>
                            </td>
                            <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                                <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['irisu_Gyosha2'], 3, true)); ?>
                                <?= $this->AspitFood->hidden('irisu_Gyosha2', ['value' => $functionNumberFormat($shokuzaiData['業者企業食材']['irisu_Gyosha2'], 3, false)]) ?>
                            </td>
                        <?php endif; ?>
                        <?php if ($shokuzaiData['業者企業食材']['settingFlag3'] === '1'): ?>
                            <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['irisu3'], $shokuzaiData['業者企業食材']['irisu_Gyosha3'], $cellColorFlag, true)) ?>">
                                <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['irisu3'], 3, true)); ?>
                                <?= $this->AspitFood->hidden('irisu3', ['value' => $functionNumberFormat($shokuzaiData['業者企業食材']['irisu3'], 3, false)]) ?>
                            </td>
                            <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                                <?= h($functionNumberFormat($shokuzaiData['業者企業食材']['irisu_Gyosha3'], 3, true)); ?>
                                <?= $this->AspitFood->hidden('irisu_Gyosha3', ['value' => $functionNumberFormat($shokuzaiData['業者企業食材']['irisu_Gyosha3'], 3, false)]) ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">備考</td>
                        <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['memo'], $shokuzaiData['業者企業食材']['memo_Gyosha'], $cellColorFlag)) ?>">
                            <?= lfToBr(h($shokuzaiData['業者企業食材']['memo'])); ?>
                            <?= $this->AspitFood->hidden('memo', ['value' => $shokuzaiData['業者企業食材']['memo']]) ?>
                        </td>
                        <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                            <?= lfToBr(h($shokuzaiData['業者企業食材']['memo_Gyosha'])); ?>
                            <?= $this->AspitFood->hidden('memo_Gyosha', ['value' => $shokuzaiData['業者企業食材']['memo_Gyosha']]) ?>
                        </td>
                        <?php if ($shokuzaiData['業者企業食材']['settingFlag2'] === '1'): ?>
                            <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['memo2'], $shokuzaiData['業者企業食材']['memo_Gyosha2'], $cellColorFlag)) ?>">
                                <?= lfToBr(h($shokuzaiData['業者企業食材']['memo2'])); ?>
                                <?= $this->AspitFood->hidden('memo2', ['value' => $shokuzaiData['業者企業食材']['memo2']]) ?>
                            </td>
                            <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                                <?= lfToBr(h($shokuzaiData['業者企業食材']['memo_Gyosha2'])); ?>
                                <?= $this->AspitFood->hidden('memo_Gyosha2', ['value' => $shokuzaiData['業者企業食材']['memo_Gyosha2']]) ?>
                            </td>
                        <?php endif; ?>
                        <?php if ($shokuzaiData['業者企業食材']['settingFlag3'] === '1'): ?>
                            <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['memo3'], $shokuzaiData['業者企業食材']['memo_Gyosha3'], $cellColorFlag)) ?>">
                                <?= lfToBr(h($shokuzaiData['業者企業食材']['memo3'])); ?>
                                <?= $this->AspitFood->hidden('memo3', ['value' => $shokuzaiData['業者企業食材']['memo3']]) ?>
                            </td>
                            <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                                <?= lfToBr(h($shokuzaiData['業者企業食材']['memo_Gyosha3'])); ?>
                                <?= $this->AspitFood->hidden('memo_Gyosha3', ['value' => $shokuzaiData['業者企業食材']['memo_Gyosha3']]) ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">単価単位（在庫単位）</td>
                        <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['tankaUnit'], $shokuzaiData['業者企業食材']['tankaUnit_Gyosha'], $cellColorFlag)) ?>">
                            <?= h($unitData[$shokuzaiData['業者企業食材']['tankaUnit']]); ?>
                            <?= $this->AspitFood->hidden('tankaUnit', ['value' => $shokuzaiData['業者企業食材']['tankaUnit']]) ?>
                        </td>
                        <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                            <?= h($unitData[$shokuzaiData['業者企業食材']['tankaUnit_Gyosha']]); ?>
                            <?= $this->AspitFood->hidden('tankaUnit_Gyosha', ['value' => $shokuzaiData['業者企業食材']['tankaUnit_Gyosha']]) ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">小数発注</td>
                        <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['decimalHacchu'], $shokuzaiData['業者企業食材']['decimalHacchu_Gyosha'], $cellColorFlag)) ?>">
                            <?= h($kubunData['decimalHacchu'][$shokuzaiData['業者企業食材']['decimalHacchu']]); ?>
                            <?= $this->AspitFood->hidden('decimalHacchu', ['value' => $shokuzaiData['業者企業食材']['decimalHacchu']]) ?>
                        </td>
                        <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                            <?= h($kubunData['decimalHacchu'][$shokuzaiData['業者企業食材']['decimalHacchu_Gyosha']]); ?>
                            <?= $this->AspitFood->hidden('decimalHacchu_Gyosha', ['value' => $shokuzaiData['業者企業食材']['decimalHacchu_Gyosha']]) ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">消費税率区分</td>
                        <td class="cell-criteria-field" colspan="<?= h($cellColorFlag ? '2' : '1') ?>">
                            <?= h($kubunData['taxRateKubun'][$shokuzaiData['企業食材']['taxRateKubun'] === '-1' ? $tradeSetting['taxRateKubun'] : $shokuzaiData['企業食材']['taxRateKubun']]); ?>
                            <?= $this->AspitFood->hidden('taxRateKubun', ['value' => $shokuzaiData['企業食材']['taxRateKubun']]) ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">消費税区分</td>
                        <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['taxKubun'], $shokuzaiData['業者企業食材']['taxKubun_Gyosha'], $cellColorFlag)) ?>">
                            <?= h($kubunData['taxKubun'][$shokuzaiData['業者企業食材']['taxKubun']]) ?>
                            <?= $this->AspitFood->hidden('taxKubun', ['value' => $shokuzaiData['業者企業食材']['taxKubun']]) ?>
                        </td>
                        <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                            <?= h($kubunData['taxKubun'][$shokuzaiData['業者企業食材']['taxKubun_Gyosha']]) ?>
                            <?= $this->AspitFood->hidden('taxKubun_Gyosha', ['value' => $shokuzaiData['業者企業食材']['taxKubun_Gyosha']]) ?>
                        </td>
                    </tr>
                    <?php if ($shokuzaiData['企業食材']['newTaxKubunBeginDate']): ?>
                        <tr>
                            <td class="criteria-cell-label">新消費税区分開始日</td>
                            <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['企業食材']['newTaxKubunBeginDate'], $shokuzaiData['企業食材']['newTaxKubunBeginDate_Gyosha'], $cellColorFlag)) ?>">
                                <?php if ($shokuzaiData['企業食材']['newTaxKubunBeginDate'] !== ''): ?>
                                    <?= h(date_create_immutable($shokuzaiData['企業食材']['newTaxKubunBeginDate'])->format(DateTimeUtility::DATE_JP)); ?>
                                <?php endif; ?>
                                <?= $this->AspitFood->hidden('newTaxKubunBeginDate', ['value' => $shokuzaiData['企業食材']['newTaxKubunBeginDate']]) ?>
                            </td>
                            <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                                <?php if ($shokuzaiData['企業食材']['newTaxKubunBeginDate_Gyosha'] !== ''): ?>
                                    <?= h(date_create_immutable($shokuzaiData['企業食材']['newTaxKubunBeginDate_Gyosha'])->format(DateTimeUtility::DATE_JP)); ?>
                                <?php endif; ?>
                                <?= $this->AspitFood->hidden('newTaxKubunBeginDate_Gyosha', ['value' => $shokuzaiData['企業食材']['newTaxKubunBeginDate_Gyosha']]) ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">新消費税区分</td>
                            <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['企業食材']['newTaxKubun'], $shokuzaiData['企業食材']['newTaxKubun_Gyosha'], $cellColorFlag)) ?>">
                                <?= h($kubunData['taxKubun'][$shokuzaiData['企業食材']['newTaxKubun']]) ?>
                                <?= $this->AspitFood->hidden('newTaxKubun', ['value' => $shokuzaiData['企業食材']['newTaxKubun']]) ?>
                            </td>
                            <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                                <?= h($kubunData['taxKubun'][$shokuzaiData['企業食材']['newTaxKubun_Gyosha']]) ?>
                                <?= $this->AspitFood->hidden('newTaxKubun_Gyosha', ['value' => $shokuzaiData['企業食材']['newTaxKubun_Gyosha']]) ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <tr>
                        <td class="criteria-cell-label">発注区分</td>
                        <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['hacchuKubun'], $shokuzaiData['業者企業食材']['hacchuKubun_Gyosha'], $cellColorFlag)) ?>">
                            <?= h($kubunData['hacchuKubun'][$shokuzaiData['業者企業食材']['hacchuKubun']]); ?>
                            <?= $this->AspitFood->hidden('hacchuKubun', ['value' => $shokuzaiData['業者企業食材']['hacchuKubun']]) ?>
                        </td>
                        <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                            <?= h($kubunData['hacchuKubun'][$shokuzaiData['業者企業食材']['hacchuKubun_Gyosha']]); ?>
                            <?= $this->AspitFood->hidden('hacchuKubun_Gyosha', ['value' => $shokuzaiData['業者企業食材']['hacchuKubun_Gyosha']]) ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">物流区分</td>
                        <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['butsuryuKubun'], $shokuzaiData['業者企業食材']['butsuryuKubun_Gyosha'], $cellColorFlag)) ?>">
                            <?= h($kubunData['butsuryuKubun'][$shokuzaiData['業者企業食材']['butsuryuKubun']]) ?>
                            <?= $this->AspitFood->hidden('butsuryuKubun', ['value' => $shokuzaiData['業者企業食材']['butsuryuKubun']]) ?>
                        </td>
                        <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                            <?= h($kubunData['butsuryuKubun'][$shokuzaiData['業者企業食材']['butsuryuKubun_Gyosha']]) ?>
                            <?= $this->AspitFood->hidden('butsuryuKubun_Gyosha', ['value' => $shokuzaiData['業者企業食材']['butsuryuKubun_Gyosha']]) ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">諸口区分</td>
                        <td class="cell-criteria-field" colspan="<?= $cellColorFlag ? '2' : '1' ?>">
                            <?= h($kubunData['shokuchiKubun'][$shokuzaiData['業者企業食材']['shokuchiKubun']]); ?>
                            <?= $this->AspitFood->hidden('shokuchiKubun', ['value' => $shokuzaiData['業者企業食材']['shokuchiKubun']]) ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">相場品区分</td>
                        <td class="cell-criteria-field
                        <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['soubahinKubun'], $shokuzaiData['業者企業食材']['soubahinKubun_Gyosha'], $cellColorFlag && $shokuzaiData['業者企業食材']['shokuchiKubun'] !== ShokuchiKubun::SHOKUCHI)) ?>">
                            <?= h($kubunData['soubahinKubun'][$shokuzaiData['業者企業食材']['soubahinKubun']]) ?>
                            <?= $this->AspitFood->hidden('soubahinKubun', ['value' => $shokuzaiData['業者企業食材']['soubahinKubun']]) ?>
                        </td>
                        <?php if ($cellColorFlag): ?>
                            <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                                <?= h($kubunData['soubahinKubun'][$shokuzaiData['業者企業食材']['soubahinKubun_Gyosha']]) ?>
                                <?= $this->AspitFood->hidden('soubahinKubun_Gyosha', ['value' => $shokuzaiData['業者企業食材']['soubahinKubun_Gyosha']]) ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">JANコード</td>
                        <td class="cell-criteria-field <?= h($functionGetCellColorClass($shokuzaiData['業者企業食材']['JANCode'], $shokuzaiData['業者企業食材']['shiiresakiJANCode'], $cellColorFlag) .
                        $functionGetCellColorClass($shokuzaiData['業者企業食材']['JANCode'], $shokuzaiData['業者企業食材']['shiiresakiJANCode'], $cellColorFlag) ? 'shokuzai-cell-changed' : '') ?>">
                            <?= h($shokuzaiData['業者企業食材']['JANCode']) ?>
                        </td>
                        <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                            <?= h($shokuzaiData['業者企業食材']['shiiresakiJANCode']) ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">定貫／不定貫</td>
                        <td class="cell-criteria-field" colspan="<?= $cellColorFlag ? '2' : '1' ?>">
                            <?= h($kubunData['futeikanTargetKubun'][$shokuzaiData['企業食材']['futeikanTargetKubun']]); ?>
                            <?= $this->AspitFood->hidden('futeikanTargetKubun', ['value' => $shokuzaiData['企業食材']['futeikanTargetKubun']]) ?>
                        </td>
                    </tr>
                    <?php if ($masterSettingData['M_ｺﾝﾄﾛｰﾙ']['伝票明細入力対象使用ﾌﾗｸﾞ']): ?>
                        <tr>
                            <td class="criteria-cell-label">伝票明細入力対象</td>
                            <td class="cell-criteria-field" colspan="<?= $cellColorFlag ? '2' : '1' ?>">
                                <?= h($kubunData['denpyoMeisaiInputTargetKubun'][$shokuzaiData['企業食材']['denpyoMeisaiInputTargetKubun']]) ?>
                                <?= $this->AspitFood->hidden('denpyoMeisaiInputTargetKubun', ['value' => $shokuzaiData['企業食材']['denpyoMeisaiInputTargetKubun']]) ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <tr>
                        <td class="criteria-cell-label">添付ファイル</td>
                        <td class="cell-criteria-field <?= h($isTmpGyoshaKigyoShokuzai && $fileList !== $fileList_Gyosha ? 'shokuzai-cell-changed' : '') ?>"
                            colspan="<?= h($isTmpGyoshaKigyoShokuzai || !$cellColorFlag ? '1' : '2') ?>">
                            <?= lfToBr(h(join("\n", $fileList))) ?>
                            <?= $this->AspitFood->hidden('fileId1', ['value' => $shokuzaiData['企業食材']['fileId1']]) ?>
                            <?= $this->AspitFood->hidden('fileId2', ['value' => $shokuzaiData['企業食材']['fileId2']]) ?>
                            <?= $this->AspitFood->hidden('fileId3', ['value' => $shokuzaiData['企業食材']['fileId3']]) ?>
                        </td>
                        <?php if ($isTmpGyoshaKigyoShokuzai): ?>
                            <td class="cell-criteria-field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>">
                                <?= lfToBr(h(join("\n", $fileList_Gyosha))) ?>
                                <?= $this->AspitFood->hidden('fileId1_Gyosha', ['value' => $shokuzaiData['企業食材']['fileId1_Gyosha']]) ?>
                                <?= $this->AspitFood->hidden('fileId2_Gyosha', ['value' => $shokuzaiData['企業食材']['fileId2_Gyosha']]) ?>
                                <?= $this->AspitFood->hidden('fileId3_Gyosha', ['value' => $shokuzaiData['企業食材']['fileId3_Gyosha']]) ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                </table>
                <?php if ($cellColorFlag): ?>
                    <?php if ($requestData['hidShoriMode'] === ShoriMode::SHONIN): ?>
                        <div class="shokuzai-cell-information">
                            <label class="cell_field shokuzai-cell-default"></label>
                            <span class="cell_span">：&nbsp;&nbsp; 承認が必要な項目の現在設定情報</span>
                            <label class="cell_field shokuzai-cell-changed"></label>
                            <span class="cell_span">：&nbsp;&nbsp; 前回と内容が異なる項目</span>
                            <label class="cell_field shokuzai-cell-caution"></label>
                            <span class="cell_span">：&nbsp;&nbsp; 前回と内容が異なる項目（注意項目）</span>
                        </div>
                    <?php else: ?>
                        <div class="shokuzai-cell-information">
                            <label class="cell_field <?= h($cellColorFlag ? 'shokuzai-cell-default' : 'display-none') ?>"></label>
                            <span class="cell_span">：&nbsp;&nbsp;  仕入先での設定情報</span>
                            <label class="cell_field shokuzai-cell-changed"></label>
                            <span class="cell_span">：&nbsp;&nbsp; 仕入先と内容が異なる項目</span>
                            <label class="cell_field shokuzai-cell-caution"></label>
                            <span class="cell_span">：&nbsp;&nbsp; 仕入先と内容が異なる項目（注意項目）</span>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            <?php endif; ?>
            <?php if ($shokuzaiData['企業食材']['hanseihinKubun'] === '1'): ?>
                <div class="div-blank"></div>
                <table id="hanseihinTable" class="criteria-table hanseihin-only">
                    <tr>
                        <td class="criteria-cell-label">
                            <label>半製品単価</label>
                        </td>
                        <td class="cell-criteria-field" colspan="2">
                            <?= h($functionNumberFormat($shokuzaiData['企業食材']['tankaHanseihin'], 2, true)) ?>
                            <?= $this->AspitFood->hidden('tankaHanseihin', ['value' => $functionNumberFormat($shokuzaiData['企業食材']['tankaHanseihin'], 2, false)]) ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>新半製品単価開始日</label>
                        </td>
                        <td class="cell-criteria-field date-format" colspan="2">
                            <?php if ($shokuzaiData['企業食材']['newPriceBeginDateHanseihin'] !== ''): ?>
                                <?php $priceBeginDate = date_create_immutable($shokuzaiData['企業食材']['newPriceBeginDateHanseihin'])->format(DateTimeUtility::DATE_JP); ?>
                                <?= h($priceBeginDate . 'より適用されます') ?>
                            <?php endif; ?>
                            <?= $this->AspitFood->hidden('newPriceBeginDateHanseihin', ['value' => $shokuzaiData['企業食材']['newPriceBeginDateHanseihin']]) ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>新半製品単価</label>
                        </td>
                        <td class="cell-criteria-field" colspan="2">
                            <?= h($functionNumberFormat($shokuzaiData['企業食材']['newTankaHanseihin'], 2, true)); ?>
                            <?= $this->AspitFood->hidden('newTankaHanseihin', ['value' => $functionNumberFormat($shokuzaiData['企業食材']['newTankaHanseihin'], 2, false)]) ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>単価単位（在庫単位）</label>
                        </td>
                        <td class="cell-criteria-field" colspan="2">
                            <div><?= $unitData[$shokuzaiData['企業食材']['zaikoUnit']] ?></div>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>取扱開始日</label>
                        </td>
                        <td class="cell-criteria-field date-format" colspan="2">
                            <?php if ($shokuzaiData['企業食材']['handlingDateStartHanseihin'] !== ''): ?>
                                <?= h(date_create_immutable($shokuzaiData['企業食材']['handlingDateStartHanseihin'])->format(DateTimeUtility::DATE_JP)); ?>
                            <?php endif; ?>
                            <?= $this->AspitFood->hidden('handlingDateStartHanseihin', ['value' => $shokuzaiData['企業食材']['handlingDateStartHanseihin']]) ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>取扱終了日</label>
                        </td>
                        <td class="cell-criteria-field date-format" colspan="2">
                            <?php if ($shokuzaiData['企業食材']['handlingDateEndHanseihin'] !== ''): ?>
                                <?= h(date_create_immutable($shokuzaiData['企業食材']['handlingDateEndHanseihin'])->format(DateTimeUtility::DATE_JP)); ?>
                            <?php endif; ?>
                            <?= $this->AspitFood->hidden('handlingDateEndHanseihin', ['value' => $shokuzaiData['企業食材']['handlingDateEndHanseihin']]) ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>添付ファイル</label>
                        </td>
                        <td class="cell-criteria-field" colspan="2">
                            <?= h(join('、', $fileList)) ?>
                            <?= $this->AspitFood->hidden('fileId1', ['value' => $shokuzaiData['企業食材']['fileId1']]) ?>
                            <?= $this->AspitFood->hidden('fileId2', ['value' => $shokuzaiData['企業食材']['fileId2']]) ?>
                            <?= $this->AspitFood->hidden('fileId3', ['value' => $shokuzaiData['企業食材']['fileId3']]) ?>
                        </td>
                    </tr>
                </table>
            <?php endif; ?>
        </div>
        <div <?= $requestData['shoriPhase'] === ShoriPhase::REFER_PHASE ? 'id="criteriaTabContent_recipe" class="criteria-tab-content display-none' . ($this->isTablet() ? ' min-height-for-tablet' : '') . '"' : '' ?>>
            <?php if ($requestData['shoriPhase'] === ShoriPhase::REFER_PHASE): ?>
                <table id="summaryTable_recipe" class="criteria-table summary">
                    <?php if ($isSVR): ?>
                        <tr>
                            <td class="criteria-cell-label">
                                <label>企業コード</label>
                            </td>
                            <td class="cell-criteria-field" colspan="2">
                                <span id="kigyoCode_recipeView">
                                    <?= h($shokuzaiData['企業食材']['kigyoCode']) ?>
                                    <?= $this->AspitFood->hidden('kigyoCode', ['value' => $shokuzaiData['企業食材']['kigyoCode']]) ?>
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">
                                <label>企業名称</label>
                            </td>
                            <td class="cell-criteria-field" colspan="2">
                                <span id="kigyoName_recipeView">
                                    <?= h($shokuzaiData['企業食材']['kigyoName']) ?>
                                    <?= $this->AspitFood->hidden('kigyoName', ['value' => $shokuzaiData['企業食材']['kigyoName']]) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>企業食材コード</label>
                        </td>
                        <td class="cell-criteria-field" colspan="2">
                        <span id="shokuzaiCode_recipeView">
                            <?php if ($registerRule->isAutoNumber() || $requestData['hidShoriMode'] === ShoriMode::CHECK || ((ShoriMode::isShoninOrUpdate($requestData['hidShoriMode']) ||
                                        $requestData['hidShoriMode'] === ShoriMode::SHIIRESAKI_KIGYO_SHOKUZAI) && $dataMode->getCurrentDataMode() !== DataMode::INSERT_NOT_EXISTS)): ?>
                                <span id="kigyoShokuzaiCodeLabel"><?= h($shokuzaiData['企業食材']['kigyoShokuzaiCode']) ?></span>
                            <?php else: ?>
                                <span
                                    id="kigyoShokuzaiCodeLabel"><?= h($registerRule->getShokuzaiCodePrefix() . $shokuzaiData['企業食材']['kigyoShokuzaiCode']) ?></span>
                            <?php endif; ?>
                        </span>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>企業食材名称</label>
                        </td>
                        <td class="cell-criteria-field">
                        <span id="shokuzaiName_recipeView">
                            <?= h($shokuzaiData['企業食材']['kigyoShokuzaiName']) ?>
                        </span>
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
                        <span id="shokuzaiKana_recipeView">
                            <?= h($shokuzaiData['企業食材']['kigyoShokuzaiKana']) ?>
                        </span>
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
                        <span id="hanseihinKubun_recipeView">
                            <?= h($kubunData['hanseihinKubun'][$shokuzaiData['企業食材']['hanseihinKubun']]) ?>
                        </span>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>単価単位（在庫単位）</label>
                        </td>
                        <td class="cell-criteria-field" colspan="2">
                        <span id="tankaUnit_recipeView">
                            <?php if ($shokuzaiData['企業食材']['hanseihinKubun'] === '1'): ?>
                                <?= h($unitData[$shokuzaiData['企業食材']['zaikoUnit']]) ?>
                            <?php else: ?>
                                <?= h($unitData[$shokuzaiData['業者企業食材']['tankaUnit']]) ?>
                            <?php endif; ?>
                        </span>
                        </td>
                    </tr>
                </table>

                <?php if ($cellColorFlag): ?>
                    <?php if ($requestData['hidShoriMode'] === ShoriMode::SHONIN && $dataMode->getCurrentDataMode() !== DataMode::INSERT_NOT_EXISTS): ?>
                        <div class="shokuzai-cell-information">
                            <label class="cell_field shokuzai-cell-default"></label><span
                                class="cell_span">：&nbsp;&nbsp; 業者（仕入先）での設定情報</span>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

            <?php elseif (!$isShiiresakiKigyoShokuzai && !$isFirstShonin): ?>
                <div class="information-type-title">■レシピ情報</div>
            <?php endif; ?>

            <?php if (!$isShiiresakiKigyoShokuzai && !$isFirstShonin): ?>
                <table class="criteria-table">
                    <?php if ($requestData['shoriPhase'] === ShoriPhase::REFER_PHASE): ?>
                        <tr>
                            <td class="tanka-cell-blank"></td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label table-cell-center" colspan="4">
                                レシピ情報
                            </td>
                        </tr>
                    <?php endif; ?>
                    <tr>
                        <td class="criteria-cell-label">調理単位</td>
                        <td class="cell-criteria-field">
                            <?= h($unitData[$shokuzaiData['企業食材']['cookUnitCode']]); ?>
                            <?= $this->AspitFood->hidden('cookUnitCode', ['value' => $shokuzaiData['企業食材']['cookUnitCode']]) ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">調理倍率</td>
                        <td class="cell-criteria-field">
                            <?= h($functionNumberFormat($shokuzaiData['企業食材']['cookRate'], 3, true)); ?>
                            <?= $this->AspitFood->hidden('cookRate', ['value' => $shokuzaiData['企業食材']['cookRate']]) ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">廃棄率</td>
                        <td class="cell-criteria-field">
                            <?= h($functionNumberFormat($shokuzaiData['企業食材']['lossRate'], 1, false)); ?>
                            <?= $this->AspitFood->hidden('lossRate', ['value' => $shokuzaiData['企業食材']['lossRate']]) ?>
                        </td>
                    </tr>
                    <?php if ($masterSettingData['M_ｺﾝﾄﾛｰﾙ']['ﾚｼﾋﾟ複数調理単位使用ﾌﾗｸﾞ']): ?>
                        <tr>
                            <td class="criteria-cell-label">
                                <label>相場品初期単価</label>
                            </td>
                            <td class="cell-criteria-field">
                                <?php if ($shokuzaiData['企業食材']['soubahinInitialTanka'] !== ''): ?>
                                    <?= h($functionNumberFormat($shokuzaiData['企業食材']['soubahinInitialTanka'], 2, true)) ?>
                                <?php endif; ?>
                                <?= $this->AspitFood->hidden('soubahinInitialTanka', ['value' => $shokuzaiData['企業食材']['soubahinInitialTanka']]) ?>
                            </td>
                        </tr>
                        <?php if ($shokuzaiData['企業食材']['cookUnitUseKubun2']): ?>
                            <tr>
                                <td class="criteria-cell-label">調理単位2_調理単位</td>
                                <td class="cell-criteria-field">
                                    <?= h($unitData[$shokuzaiData['企業食材']['cookUnitCode2']]); ?>
                                    <?= $this->AspitFood->hidden('cookUnitCode2', ['value' => $shokuzaiData['企業食材']['cookUnitCode2']]) ?>
                                    <?= $this->AspitFood->hidden('cookUnitUseKubun2', ['value' => $shokuzaiData['企業食材']['cookUnitUseKubun2']]) ?>
                                </td>
                            </tr>
                            <tr>
                                <td class="criteria-cell-label">調理単位2_調理倍率</td>
                                <td class="cell-criteria-field">
                                    <?= h($functionNumberFormat($shokuzaiData['企業食材']['cookRate2'], 3, true)); ?>
                                    <?= $this->AspitFood->hidden('cookRate2', ['value' => $shokuzaiData['企業食材']['cookRate2']]) ?>
                                </td>
                            </tr>
                            <tr>
                                <td class="criteria-cell-label">調理単位2_廃棄率</td>
                                <td class="cell-criteria-field">
                                    <?= h($functionNumberFormat($shokuzaiData['企業食材']['lossRate2'], 1, false)); ?>
                                    <?= $this->AspitFood->hidden('lossRate2', ['value' => $shokuzaiData['企業食材']['lossRate2']]) ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                        <?php if ($shokuzaiData['企業食材']['cookUnitUseKubun3']): ?>
                            <tr>
                                <td class="criteria-cell-label">調理単位3_調理単位</td>
                                <td class="cell-criteria-field">
                                    <?= h($unitData[$shokuzaiData['企業食材']['cookUnitCode3']]); ?>
                                    <?= $this->AspitFood->hidden('cookUnitCode3', ['value' => $shokuzaiData['企業食材']['cookUnitCode3']]) ?>
                                    <?= $this->AspitFood->hidden('cookUnitUseKubun3', ['value' => $shokuzaiData['企業食材']['cookUnitUseKubun3']]) ?>
                                </td>
                            </tr>
                            <tr>
                                <td class="criteria-cell-label">調理単位3_調理倍率</td>
                                <td class="cell-criteria-field">
                                    <?= h($functionNumberFormat($shokuzaiData['企業食材']['cookRate3'], 3, true)); ?>
                                    <?= $this->AspitFood->hidden('cookRate3', ['value' => $shokuzaiData['企業食材']['cookRate3']]) ?>
                                </td>
                            </tr>
                            <tr>
                                <td class="criteria-cell-label">調理単位3_廃棄率</td>
                                <td class="cell-criteria-field">
                                    <?= h($functionNumberFormat($shokuzaiData['企業食材']['lossRate3'], 1, false)); ?>
                                    <?= $this->AspitFood->hidden('lossRate3', ['value' => $shokuzaiData['企業食材']['lossRate3']]) ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                    <?php endif; ?>
                </table>
            <?php endif; ?>
        </div>

        <div <?= $requestData['shoriPhase'] === ShoriPhase::REFER_PHASE ? 'id="criteriaTabContent_delivery" class="criteria-tab-content display-none' . ($this->isTablet() ? ' min-height-for-tablet' : '') . '"' : '' ?>>
            <?php if ($requestData['shoriPhase'] === ShoriPhase::REFER_PHASE): ?>
                <table id="summaryTable_delivery" class="criteria-table summary">
                    <?php if ($isSVR): ?>
                        <tr>
                            <td class="criteria-cell-label">
                                <label>企業コード</label>
                            </td>
                            <td class="cell-criteria-field" colspan="2">
                                <span id="kigyoCode_deliveryView">
                                    <?= h($shokuzaiData['企業食材']['kigyoCode']) ?>
                                    <?= $this->AspitFood->hidden('kigyoCode', ['value' => $shokuzaiData['企業食材']['kigyoCode']]) ?>
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">
                                <label>企業名称</label>
                            </td>
                            <td class="cell-criteria-field" colspan="2">
                                <span id="kigyoName_deliveryView">
                                    <?= h($shokuzaiData['企業食材']['kigyoName']) ?>
                                    <?= $this->AspitFood->hidden('kigyoName', ['value' => $shokuzaiData['企業食材']['kigyoName']]) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>企業食材コード</label>
                        </td>
                        <td class="cell-criteria-field" colspan="2">
                        <span id="shokuzaiCode_deliveryView">
                            <?php if ($registerRule->isAutoNumber() || $requestData['hidShoriMode'] === ShoriMode::CHECK || ((ShoriMode::isShoninOrUpdate($requestData['hidShoriMode']) ||
                                        $requestData['hidShoriMode'] === ShoriMode::SHIIRESAKI_KIGYO_SHOKUZAI) && $dataMode->getCurrentDataMode() !== DataMode::INSERT_NOT_EXISTS)): ?>
                                <span id="kigyoShokuzaiCodeLabel"><?= h($shokuzaiData['企業食材']['kigyoShokuzaiCode']) ?></span>
                            <?php else: ?>
                                <span
                                    id="kigyoShokuzaiCodeLabel"><?= h($registerRule->getShokuzaiCodePrefix() . $shokuzaiData['企業食材']['kigyoShokuzaiCode']) ?></span>
                            <?php endif; ?>
                        </span>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>企業食材名称</label>
                        </td>
                        <td class="cell-criteria-field">
                        <span id="shokuzaiName_deliveryView">
                            <?= h($shokuzaiData['企業食材']['kigyoShokuzaiName']) ?>
                        </span>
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
                        <span id="shokuzaiKana_deliveryView">
                            <?= h($shokuzaiData['企業食材']['kigyoShokuzaiKana']) ?>
                        </span>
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
                        <span id="hanseihinKubun_deliveryView">
                            <?= h($kubunData['hanseihinKubun'][$shokuzaiData['企業食材']['hanseihinKubun']]) ?>
                        </span>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">
                            <label>単価単位（在庫単位）</label>
                        </td>
                        <td class="cell-criteria-field" colspan="2">
                        <span id="tankaUnit_deliveryView">
                            <?php if ($shokuzaiData['企業食材']['hanseihinKubun'] === '1'): ?>
                                <?= h($unitData[$shokuzaiData['企業食材']['zaikoUnit']]) ?>
                            <?php else: ?>
                                <?= h($unitData[$shokuzaiData['業者企業食材']['tankaUnit']]) ?>
                            <?php endif; ?>
                        </span>
                        </td>
                    </tr>
                </table>

                <?php if ($cellColorFlag): ?>
                    <?php if ($requestData['hidShoriMode'] === ShoriMode::SHONIN && $dataMode->getCurrentDataMode() !== DataMode::INSERT_NOT_EXISTS): ?>
                        <div class="shokuzai-cell-information">
                            <label class="cell_field shokuzai-cell-default"></label><span
                                class="cell_span">：&nbsp;&nbsp; 承認が必要な項目の現在設定情報</span>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

            <?php elseif (!$isShiiresakiKigyoShokuzai && !$isFirstShonin && $deliveryBumonTabVisibleFlag): ?>
                <div class="information-type-title">■配送部門情報</div>
            <?php endif; ?>

            <?php if (!$isShiiresakiKigyoShokuzai && !$isFirstShonin): ?>
                <table class="criteria-table <?= $deliveryBumonTabVisibleFlag ? '' : 'display-none' ?>">
                    <?php if ($requestData['shoriPhase'] === ShoriPhase::REFER_PHASE): ?>
                        <tr>
                            <td class="tanka-cell-blank"></td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label table-cell-center" colspan="4">
                                配送部門情報
                            </td>
                        </tr>
                    <?php endif; ?>
                    <?php if ($shokuzaiData['企業食材']['deliveryBumonCode'] !== '0'): ?>
                        <tr>
                            <td class="criteria-cell-label">配送部門</td>
                            <td class="cell-criteria-field">
                                <?= h($shokuzaiData['企業食材']['deliveryBumonName']); ?>
                                <?= $this->AspitFood->hidden('deliveryBumonName', ['value' => $shokuzaiData['企業食材']['deliveryBumonName']]) ?>
                                <?= $this->AspitFood->hidden('deliveryBumonCode', ['value' => $shokuzaiData['企業食材']['deliveryBumonCode']]) ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">配送パターン</td>
                            <td class="cell-criteria-field">
                                <?= h($shokuzaiData['企業食材']['honbuDeliveryPatternName']); ?>
                                <?= $this->AspitFood->hidden('honbuDeliveryPatternName', ['value' => $shokuzaiData['企業食材']['honbuDeliveryPatternName']]) ?>
                                <?= $this->AspitFood->hidden('honbuDeliveryPatternCode', ['value' => $shokuzaiData['企業食材']['honbuDeliveryPatternCode']]) ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label criteria-label-indent">追加配送パターン</td>
                            <td class="cell-criteria-field">
                                <?= h(join(',', $shokuzaiData['本部追加配送ﾊﾟﾀｰﾝ名称ﾘｽﾄ'])); ?>
                                <?= $this->AspitFood->hidden('addHonbuDeliveryPatternCodeList', ['value' => join(',', $shokuzaiData['本部追加配送ﾊﾟﾀｰﾝCDﾘｽﾄ'])]) ?>
                                <?= $this->AspitFood->hidden('addHonbuDeliveryPatternNameList', ['value' => join(',', $shokuzaiData['本部追加配送ﾊﾟﾀｰﾝ名称ﾘｽﾄ'])]) ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">発注単位</td>
                            <td class="cell-criteria-field">
                                <?= h($unitData[$shokuzaiData['企業食材']['honbuHacchuUnit']]); ?>
                                <?= $this->AspitFood->hidden('honbuHacchuUnit', ['value' => $shokuzaiData['企業食材']['honbuHacchuUnit']]) ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">発注入数</td>
                            <td class="cell-criteria-field">
                                <?= h($functionNumberFormat($shokuzaiData['企業食材']['honbuIrisu'], 3, true)); ?>
                                <?= $this->AspitFood->hidden('honbuIrisu', ['value' => $functionNumberFormat($shokuzaiData['企業食材']['honbuIrisu'], 3, false)]) ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">在庫単位（単価単位）</td>
                            <td class="cell-criteria-field">
                                <?= h($unitData[$shokuzaiData['企業食材']['zaikoUnit']]); ?>
                                <?= $this->AspitFood->hidden('zaikoUnit', ['value' => $shokuzaiData['企業食材']['zaikoUnit']]) ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">振替単価</td>
                            <td class="cell-criteria-field">
                                <?= h($functionNumberFormat($shokuzaiData['企業食材']['changePrice'], 2, true)); ?>
                                （<?= h($kubunData['tankaKubun'][$shokuzaiData['企業食材']['changePriceKubun']]) ?>）
                                <?= $this->AspitFood->hidden('changePrice', ['value' => $shokuzaiData['企業食材']['changePrice']]) ?>
                                <?= $this->AspitFood->hidden('changePriceKubun', ['value' => $shokuzaiData['企業食材']['changePriceKubun']]) ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">新振替単価開始日</td>
                            <td class="cell-criteria-field">
                                <?php if ($shokuzaiData['企業食材']['newChangePriceBeginDate'] !== ''): ?>
                                    <?= h(date_create_immutable($shokuzaiData['企業食材']['newChangePriceBeginDate'])->format(DateTimeUtility::DATE_JP)); ?>
                                <?php endif; ?>
                                <?= $this->AspitFood->hidden('newChangePriceBeginDate', ['value' => $shokuzaiData['企業食材']['newChangePriceBeginDate']]) ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="criteria-cell-label">新振替単価</td>
                            <td class="cell-criteria-field">
                                <?= h($functionNumberFormat($shokuzaiData['企業食材']['newChangePrice'], 2, true)); ?>
                                （<?= h($kubunData['tankaKubun'][$shokuzaiData['企業食材']['newChangePriceKubun']]) ?>）
                                <?= $this->AspitFood->hidden('newChangePrice', ['value' => $shokuzaiData['企業食材']['newChangePrice']]) ?>
                                <?= $this->AspitFood->hidden('newChangePriceKubun', ['value' => $shokuzaiData['企業食材']['newChangePriceKubun']]) ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <td class="criteria-cell-label">配送部門</td>
                            <td class="cell-criteria-field">
                                設定なし
                                <?php /* 配送部門を選択しない場合、非活性項目は初期値とする */ ?>
                                <?= $this->AspitFood->hidden('deliveryBumonName', ['value' => '']) ?>
                                <?= $this->AspitFood->hidden('deliveryBumonCode', ['value' => '0']) ?>
                                <?= $this->AspitFood->hidden('honbuDeliveryPatternName', ['value' => '']) ?>
                                <?= $this->AspitFood->hidden('honbuDeliveryPatternCode', ['value' => '0']) ?>
                                <?= $this->AspitFood->hidden('addHonbuDeliveryPatternCodeList', ['value' => '']) ?>
                                <?= $this->AspitFood->hidden('addHonbuDeliveryPatternNameList', ['value' => '']) ?>
                                <?= $this->AspitFood->hidden('hiddenHonbuHacchuUnit', ['name' => 'honbuHacchuUnit', 'value' => '0']) ?>
                                <?= $this->AspitFood->hidden('honbuIrisu', ['value' => '1']) ?>
                                <?= $this->AspitFood->hidden('changePrice', ['value' => '0']) ?>
                                <?= $this->AspitFood->hidden('changePriceKubun', ['value' => '2']) ?>
                                <?= $this->AspitFood->hidden('newChangePriceBeginDate', ['value' => '']) ?>
                                <?= $this->AspitFood->hidden('newChangePrice', ['value' => '0']) ?>
                                <?php if ($shokuzaiData['企業食材']['hanseihinKubun'] === '1'): ?>
                                    <?= $this->AspitFood->hidden('hiddenZaikoUnit',
                                        ['name' => 'zaikoUnit', 'value' => $shokuzaiData['企業食材']['zaikoUnit']]) ?>
                                <?php else: ?>
                                    <?= $this->AspitFood->hidden('hiddenZaikoUnit', ['name' => 'zaikoUnit', 'value' => '0']) ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </table>
            <?php endif; ?>
        </div>
    </div>
    <?= $this->AspitFood->formEnd(); ?>

    <?= $this->AspitFood->formCreate(NULL, ['id' => 'confirmForm', 'type' => 'post', 'url' => ['action' => 'index']]); ?>
    <?= $this->AspitFood->hidden('hidShoriMode', ['id' => 'confirmFormShoriMode', 'value' => $shokuzaiData['企業食材']['hanseihinKubun'] === '1' ? ShoriMode::UPDATE_HANSEIHIN : ShoriMode::UPDATE_SHOKUZAI]) ?>
    <?= $this->AspitFood->hidden('hidKigyoCd', ['id' => 'confirmFormKigyoCode', 'value' => $this->getAspitSession()->workComCode()]) ?>
    <?= $this->AspitFood->hidden('hidKigyoShokuzaiCd', ['id' => 'confirmFormKigyoShokuzaiCode', 'value' => $shokuzaiData['企業食材']['kigyoShokuzaiCode']]) ?>
    <?php if ($shokuzaiData['企業食材']['hanseihinKubun'] !== '1'): ?>
        <?= $this->AspitFood->hidden('hidShiiresakiCd', ['id' => 'confirmFormShiiresakiCode', 'value' => $shokuzaiData['企業食材']['shiiresakiCode']]) ?>
        <?= $this->AspitFood->hidden('hidGyoshaShokuzaiCd', ['id' => 'confirmFormGyoshaShokuzaiCode', 'value' => $shokuzaiData['業者企業食材']['gyoshaShokuzaiCode']]) ?>
        <?= $this->AspitFood->hidden('hidShokuzaiId', ['id' => 'confirmFormShokuzaiId', 'value' => '']) ?>
        <?= $this->AspitFood->hidden('hidShokuzaiStatus', ['id' => 'confirmFormShokuzaiStatus', 'value' => '5']) ?>
    <?php endif; ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
