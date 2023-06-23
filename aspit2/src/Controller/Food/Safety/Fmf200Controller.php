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
 */
class Fmf200Controller extends BaseAspitSafetyController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '23.5.23';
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

            //・設定リストの取得
            $shohinInfoMaster = $dao->selectShohinInfoMaster();
            $shohinInfoMasterTabAllProductInformation = $dao->selectShohinInfoMasterTab("0");
            $shohinInfoMasterTabMakerRegistrationProductInformation = $dao->selectShohinInfoMasterTab("3");
            $shohinInfoMasterTabSupplierRegisteredProductInformation = $dao->selectShohinInfoMasterTab("2");
            $shohinInfoMasterTabCompanyRegisteredProductInformation = $dao->selectShohinInfoMasterTab("1");

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_UPDATE_RECORD', 'fmf200', 'updateRecord');

            //・画面固有View変数の初期化
            $this->set(compact('shohinInfoMaster', 'shohinInfoMasterTabAllProductInformation', 'shohinInfoMasterTabMakerRegistrationProductInformation', 'shohinInfoMasterTabSupplierRegisteredProductInformation', 'shohinInfoMasterTabCompanyRegisteredProductInformation'));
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
            'businessUseProductBasic'   => '0',
            'businessUseProductQuality' => '0',
            'householdProductBasic'     => '0',
            'householdProductQuality'   => '0',
            'liquorBasic'               => '0',
            'requiredItem'              => '0',
            'noCategory'                => '0',
            'PTSItem'                   => '0',
            'approvalFunctionUseFlag'   => '0',

            'emailNotificationAllProductInformation'                    => '0',
            'popupNotificationAllProductInformation'                    => '0',
            'addToRegistrationRequestAllProductInformation'             => '0',
            'unconfirmedProductNotificationPeriodAllProductInformation' => '0',
            'productChangeNotificationAllProductInformation'            => '0',
            'unregisteredProductNotificationAllProductInformation'      => '0',

            'emailNotificationMakerRegistrationProductInformation'                    => '0',
            'popupNotificationMakerRegistrationProductInformation'                    => '0',
            'addToRegistrationRequestMakerRegistrationProductInformation'             => '0',
            'unconfirmedProductNotificationPeriodMakerRegistrationProductInformation' => '0',
            'productChangeNotificationMakerRegistrationProductInformation'            => '0',
            'unregisteredProductNotificationMakerRegistrationProductInformation'      => '0',

            'emailNotificationSupplierRegisteredProductInformation'                    => '0',
            'popupNotificationSupplierRegisteredProductInformation'                    => '0',
            'addToRegistrationRequestSupplierRegisteredProductInformation'             => '0',
            'unconfirmedProductNotificationPeriodSupplierRegisteredProductInformation' => '0',
            'productChangeNotificationSupplierRegisteredProductInformation'            => '0',
            'unregisteredProductNotificationSupplierRegisteredProductInformation'      => '0',

            'emailNotificationCompanyRegisteredProductInformation'                    => '0',
            'popupNotificationCompanyRegisteredProductInformation'                    => '0',
            'addToRegistrationRequestCompanyRegisteredProductInformation'             => '0',
            'unconfirmedProductNotificationPeriodCompanyRegisteredProductInformation' => '0',
            'productChangeNotificationCompanyRegisteredProductInformation'            => '0',
            'unregisteredProductNotificationCompanyRegisteredProductInformation'      => '0',
        ];
        $dao = new Fmf200Dao($this);

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $dao->deleteFDBBasicProductInformation();
                $dao->deleteFDBProductInformationNotificationSettings();
                $dao->insertFDBBasicProductInformation($requestData, $updateDateTime);
                if ($this->getAspitSession()->workUserType() !== UserType::MAKER) {
                    $dao->insertFDBProductInformationNotificationSettings($requestData, $updateDateTime, 'AllProductInformation', '0');
                }
                if ($requestData['individualSettingMakerRegistrationProductInformation'] === EnableFilter::ENABLE) {
                    $dao->insertFDBProductInformationNotificationSettings($requestData, $updateDateTime, 'MakerRegistrationProductInformation', '3');
                }
                if ($requestData['individualSettingSupplierRegisteredProductInformation'] === EnableFilter::ENABLE) {
                    $dao->insertFDBProductInformationNotificationSettings($requestData, $updateDateTime, 'SupplierRegisteredProductInformation', '2');
                }
                if ($requestData['individualSettingCompanyRegisteredProductInformation'] === EnableFilter::ENABLE) {
                    $dao->insertFDBProductInformationNotificationSettings($requestData, $updateDateTime, 'CompanyRegisteredProductInformation', '1');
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
