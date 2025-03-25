<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety;

//インポート
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitSafetyController;
use App\Controller\Food\Safety\Dao\Fmf200Dao;

/**
 * 「商品情報基本マスタ」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/safety/fmf200/ と対応。
 *
 * @category Controller
 * @version  Rev 23.5.23  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 弓山
 * @version  Rev 24.5.20  V2A9-1037 Fullstar 、チャットBOT埋め込み対応の件(help-11479) by 阿部
 * @version  Rev 24.9.19  V2A9-1053 チャットボット、Fullstarの画面埋込共通化の改修（s-1332） by 白水
 * @version  Rev 25.3.12  V2A9-1156 食の安心情報サービス機能拡張の件（s-1371） by 戸田
 */
class Fmf200Controller extends BaseAspitSafetyController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '25.3.12';
    //endregion

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    /**
     * 共通で呼び出される初期処理。
     */
    public function initialize()
    {
        //Aspit業務基盤コントローラーの初期処理を呼ぶ
        parent::initialize();
        //画面Revisionの設定
        $this->revision = self::REVISION;
        if ($this->isPopupRequest()) {
            $this->setIsPopup();
        }
        $this->AspitAuth->disableSmartphone();
    }


    /**
     * 画面初期表示。
     *
     * URL:/ASPIT_BASE/food/safety/fmf200/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('商品情報基本マスタ画面初期表示');
        $this->logger->debug('Fmf200Controller->index：商品情報基本マスタ画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(22002, 0);

            //・変数初期化処理
            $dao = new Fmf200Dao($this);

            // 食の安心機能の使用区分チェック
            if ($dao->selectFDBKubun() !== '1') {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '食の安心機能を使用しない設定となっています。本画面は利用できません。');
            }

            //・設定リストの取得
            $shohinInfoMaster = $dao->selectShohinInfoMaster();
            $shohinInfoMasterTabAllShohinInfo = $dao->selectShohinInfoMasterTab("0");
            $shohinInfoMasterTabMakerRegistrationShohinInfo = $dao->selectShohinInfoMasterTab("3");
            if ($this->getAspitSession()->workUserType() !== UserType::SHIIRE) {
                $shohinInfoMasterTabSupplierRegisteredShohinInfo = $dao->selectShohinInfoMasterTab("2");
                $shohinInfoMasterTabCompanyRegisteredShohinInfo = $dao->selectShohinInfoMasterTab("1");
            } else {
                $shohinInfoMasterTabCompanyRegisteredShohinInfo = $dao->selectShohinInfoMasterTab("2");
            }


            // 未確認商品通知期間の設定単位
            $notificationPeriodList = [0 => '選択無し'];
            for ($i = 1; $i <= 12; $i++) {
                $notificationPeriodList += [$i => $i . 'か月'];
            }
            $notificationPeriodList += [
                24 => '24か月',
                36 => '36か月'
            ];

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_UPDATE_RECORD', 'fmf200', 'updateRecord');

            //・画面固有View変数の初期化
            $this->set(compact('shohinInfoMaster', 'shohinInfoMasterTabAllShohinInfo', 'shohinInfoMasterTabMakerRegistrationShohinInfo', 'shohinInfoMasterTabSupplierRegisteredShohinInfo', 'shohinInfoMasterTabCompanyRegisteredShohinInfo', 'notificationPeriodList'));
        } catch (AspitException $e) {
            $this->logger->error('Fmf200Controller->index：サンプル画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf200/updateRecord で呼ばれる。
     */
    public function updateRecord()
    {
        $this->logger->operation('更新処理');
        $this->logger->debug('Fmf200Controller->updateRecord：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'businessUseShohinBasic'   => '0',
            'businessUseShohinQuality' => '0',
            'householdShohinBasic'     => '0',
            'householdShohinQuality'   => '0',
            'liquorBasic'              => '0',
            'requiredItem'             => '0',
            'noCategory'               => '0',
            'PTISItem'                 => '0',
            'approvalFunctionUseFlag'  => '0',
            'notificationMailAddress'  => '',
            'lastTimeCheckDateTime'    => '',

            'emailNotificationAllShohinInfo'                   => '0',
            'addToRegistrationRequestAllShohinInfo'            => '0',
            'unconfirmedShohinNotificationPeriodAllShohinInfo' => '0',
            'shohinChangeNotificationAllShohinInfo'            => '0',
            'unregisteredShohinNotificationAllShohinInfo'      => '0',

            'emailNotificationMakerRegistrationShohinInfo'                   => '0',
            'addToRegistrationRequestMakerRegistrationShohinInfo'            => '0',
            'unconfirmedShohinNotificationPeriodMakerRegistrationShohinInfo' => '0',
            'shohinChangeNotificationMakerRegistrationShohinInfo'            => '0',
            'unregisteredShohinNotificationMakerRegistrationShohinInfo'      => '0',
            'lastConfirmationDate10_11AllShohinInfo'                         => '1',
            'lastConfirmationDate12MakerRegistrationShohinInfo'              => '1',
            'lastConfirmationDate24MakerRegistrationShohinInfo'              => '1',
            'displayLastConfirmationDate12MakerRegistrationShohinInfo'       => '1',

            'emailNotificationSupplierRegisteredShohinInfo'                   => '0',
            'addToRegistrationRequestSupplierRegisteredShohinInfo'            => '0',
            'unconfirmedShohinNotificationPeriodSupplierRegisteredShohinInfo' => '0',
            'shohinChangeNotificationSupplierRegisteredShohinInfo'            => '0',
            'unregisteredShohinNotificationSupplierRegisteredShohinInfo'      => '0',

            'emailNotificationCompanyRegisteredShohinInfo'                   => '0',
            'addToRegistrationRequestCompanyRegisteredShohinInfo'            => '0',
            'unconfirmedShohinNotificationPeriodCompanyRegisteredShohinInfo' => '0',
            'shohinChangeNotificationCompanyRegisteredShohinInfo'            => '0',
            'unregisteredShohinNotificationCompanyRegisteredShohinInfo'      => '0',
        ];
        $dao = new Fmf200Dao($this);

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $dao->deleteFDBBasicShohinInfo();
                $dao->deleteFDBShohinInfoNotificationSettings();
                $dao->insertFDBBasicShohinInfo($requestData, $updateDateTime);
                $dao->insertFDBShohinInfoNotificationSettings($requestData, $updateDateTime, 'AllShohinInfo', '0');
                if ($requestData['individualSettingMakerRegistrationShohinInfo'] === EnableFilter::ENABLE) {
                    $dao->insertFDBShohinInfoNotificationSettings($requestData, $updateDateTime, 'MakerRegistrationShohinInfo', '3');
                }
                if ($requestData['individualSettingSupplierRegisteredShohinInfo'] === EnableFilter::ENABLE) {
                    $dao->insertFDBShohinInfoNotificationSettings($requestData, $updateDateTime, 'SupplierRegisteredShohinInfo', '2');
                }
                if ($requestData['individualSettingCompanyRegisteredShohinInfo'] === EnableFilter::ENABLE) {
                    $dao->insertFDBShohinInfoNotificationSettings($requestData, $updateDateTime, 'CompanyRegisteredShohinInfo',
                        $this->getAspitSession()->workUserType() === UserType::SHIIRE ? '2' : '1');
                }
            }, $dao->getConnectionNo());

            $this->logger->debug('Fmf200Controller->updateRecord：更新処理成功');
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);

        } catch (AspitException $e) {
            $this->logger->error('Fmf200Controller->updateRecord：更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    //region 画面の仕様に合わせて実装が必要なメソッド

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see BaseAspitFoodController
     */
    public function getFCMode(): string
    {
        if ($this->fcMode === NULL) {
            $this->fcMode = $this->getFCModeByRequest();
        }
        return $this->fcMode;
    }

    /**
     * 抽出店舗区分の返却。
     *
     * @return string 抽出店舗区分。
     * @see BaseAspitFoodController
     */
    public function getTenpoKubun(): string
    {
        return TenpoKubun::ALL;
    }

    /**
     * 閉店基点日の返却。
     *
     * @return string 閉店基点日。
     * @see BaseAspitFoodController
     */
    public function getBaseDate(): string
    {
        if ($this->baseDate === NULL) {
            $this->baseDate = date_create_immutable()->format(DateTimeUtility::DATE);
        }
        return $this->baseDate;
    }

    //endregion
}
