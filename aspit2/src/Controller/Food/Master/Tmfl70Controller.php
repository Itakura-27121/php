<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\UnauthorizedAccessException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmfl70Dao;

/**
 * 「食材承認ルート設定マスタ」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmfl70/ と対応。
 * @category Controller
 * @version  Rev 18.12.14 No.18_041  食材マスタ関連機能改修 新規作成 by 松尾み
 */
class Tmfl70Controller extends BaseAspitMasterController
{
    /** 画面Revision。 */
    const REVISION = '18.12.14';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;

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
        if ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            //画面利用可否チェックは不要
            $this->AspitAuth->disableAuthorizeValidator();
        }
        //PCのみ
        $this->AspitAuth->disableTablet();
        $this->AspitAuth->disableSmartphone();
        //企業仕入先マスタからのポップアップのため以下を使用
        $this->setIsPopup();
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl70/index で呼ばれる。
     *
     */
    public function index()
    {
        $this->logger->operation('「食材承認ルート設定マスタ」画面初期表示');
        $this->logger->debug('Tmfl70Controller->index：検索画面');
        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            $searchFormData = $this->request->getData()
                + [
                    'hidShiiresakiCode' => ''
                ];
            parent::initializeForIndexPage(13060, 0);

            //・変数初期化処理
            $this->getBaseDate();
            if (!$searchFormData['hidShiiresakiCode']) {
                //引継ぎ値がない場合、「画面利用不可」エラー
                throw new UnauthorizedAccessException('');
            }
            //企業仕入先マスタ情報を取得
            $dao = new Tmfl70Dao($this);
            try {
                $shiiresakiName = $dao->selectShiiresakiMaster($searchFormData['hidShiiresakiCode']);
            } catch (AspitNoRecordException $e) {
                //企業仕入先マスタ存在無しエラー
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業仕入先'));
            }

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tmfl70', 'loadMeisai');
            $this->addJsUrlParameter('URL_UPDATE', 'tmfl70', 'update');


            //・画面固有View変数の初期化
            $this->set(compact('searchFormData', 'shiiresakiName'));
        } catch (AspitException $e) {
            $this->logger->error('{ProgramId}Controller->index：検索画面エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl70/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細表示処理');
        $this->logger->debug('Tmfl70Controller->loadMeisai：HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'shoninRouteCodeFrom'       => '',
                'shoninRouteCodeTo'         => '',
                'shoninRouteName'           => '',
                'shoninRouteRelationMethod' => '',
                'hidShiiresakiCode'         => '0',
            ];

        $dao = new Tmfl70Dao($this);

        try {
            $meisaiData = $dao->selectMeisaiData($meisaiFormData);
            if ($meisaiData) {
                $shoninRouteCodeList = array_column($meisaiData, '食材承認ﾙｰﾄCD');
                $showOtherFlgData = $dao->selectShowOtherFlg($meisaiFormData['hidShiiresakiCode'], $shoninRouteCodeList);
                $resultCode = CODE_SUCCESSFUL;
            } else {
                $resultCode = CODE_NO_RECORD;
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'meisaiData', 'meisaiFormData', 'showOtherFlgData'));
    }

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl70/update で呼ばれる。
     */
    public function update()
    {
        $this->logger->operation('更新処理');
        $this->logger->debug('Tmfl70Controller->update：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $inputFormData = $this->request->getData()
            + [
                'shiiresakiCode'      => '',
                'nowInitialRouteCode' => '',
            ];

        $meisaiShoninRouteCodeList = explode(',', $inputFormData['meisaiShoninRouteCodeList']);
        $insertRouteCodeList = explode(',', $inputFormData['insertRouteCodeList']);
        $insertInitialValueList = explode(',', $inputFormData['insertInitialValueList']);
        $dao = new Tmfl70Dao($this);
        $createDateTime = date_create('now')->format(DateTimeUtility::DATE_TIME);

        //・更新処理
        try {
            //マスタ削除フラグ取得
            $masterDeleteFlag = "";
            if (!$insertRouteCodeList[0] && $inputFormData['hiddenOtherRelationSettingFlag'] === "0") {
                if (!$dao->selectExistShiiresakiRoute($inputFormData['shiiresakiCode'], $meisaiShoninRouteCodeList)) {
                    $masterDeleteFlag = true;
                } else {
                    $masterDeleteFlag = false;
                }
            }
            $this->transaction(function () use ($dao, $inputFormData, $createDateTime, $meisaiShoninRouteCodeList, $insertRouteCodeList, $insertInitialValueList) {
                //[M_食材承認ルート_仕入先] の該当データを削除する
                $dao->deleteShiiresakiShoninRoute($inputFormData['shiiresakiCode'], $meisaiShoninRouteCodeList);
                if ($insertRouteCodeList[0]) {
                    //[M_食材承認ルート_仕入先] の該当データを登録する
                    $dao->shiiresakiShoninRouteInsert($inputFormData['shiiresakiCode'], $insertRouteCodeList, $insertInitialValueList, $createDateTime);
                }
                if ($inputFormData['nowInitialRouteCode']) {
                    //[M_食材承認ルート_仕入先] の該当データ以外の[初期値区分]をゼロ更新する
                    $dao->shiiresakiShoninRouteUpdate($inputFormData, $createDateTime);
                }
            }, $dao->getConnectionNo());

            if ($masterDeleteFlag) {
                //設定マスタ削除
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL)
                    . "登録されている全承認ルートが使用可能となりました。"
                    . "<br>（なお、初期値は企業マスタで設定された値になります。）";
            } else {
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            }
        } catch (AspitException $e) {
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_COMMAND_ERROR);
            $this->logger->error('Tmfl70Controller->update：更新失敗', $e);
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    //region 画面の仕様に合わせて実装が必要な３メソッド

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
            $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        }
        return $this->baseDate;
    }
    //endregion
}
