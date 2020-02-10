<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Dao\Food\Kintai\KintaiMasterDao;
use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmfl30Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「警告設定」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmfl30/ と対応。
 *
 * @category Controller
 * @version  Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 * @version  Rev 20.1.24  No.19_017  警告機能追加(s-939、s-1006) by 川浪
 */
class Tmfl30Controller extends BaseAspitMasterController
{
    /** 画面Revision。 */
    const REVISION = '20.1.24';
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
        //業務基盤コントローラーの初期処理を呼ぶ
        parent::initialize();
        //画面Revisionの設定
        $this->revision = self::REVISION;
        if ($this->isPopupRequest()) {
            //「popup=1」が指定された場合、ポップアップ画面として扱う
            $this->setIsPopup();
        }
    }

    /**
     * ComponentのbeforeFilter()の後、Componentのstartup()の前に呼ばれる処理。
     *
     * アクションが存在しない場合でも呼ばれる。
     *
     * @param Event $event イベントオブジェクト
     * @return Response|null
     * @throws AspitException DBエラー発生時
     */
    public function beforeFilter(Event $event)
    {
        //・DB接続（勤怠DB接続）
        $this->connectDatabase(ConnectionNo::KINTAI);

        return parent::beforeFilter($event);
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl30/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('「警告設定」画面初期表示');
        $this->logger->debug('Tmfl30Controller->index：検索画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(13065, 0);

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $resultCode = 0;
        $resultMessage = "";
        try {
            // 勤怠基本を取得
            $kintaiDao = new KintaiMasterDao($this);
            $kintaiMasterList = $kintaiDao->selectTmpKintaiMaster((string)$this->getWorkComCode(), [(string)$this->getWorkBrcCode()]);
            $kintaiMasterData = $kintaiMasterList[(string)$this->getWorkBrcCode()];
            if ($kintaiMasterData) {
                $useWarningFlg = $kintaiMasterData->getByColName("警告使用ﾌﾗｸﾞ");
                if ($useWarningFlg === "1") {
                    // 警告の各設定を取得
                    $dao = new Tmfl30Dao($this);
                    $warningData = $dao->selectWarningData((string)$this->getWorkComCode());
                    $mailDataList = $dao->selectWarningMailDataList((string)$this->getWorkComCode(), $this->fcMode, $this->getBaseDate());
                    $svrMailDataList = $dao->selectSvrMailDataList((string)$this->getWorkComCode());
                    $warningCategory = $dao->selectWarningCategoryData((string)$this->getWorkComCode());
                    $warningDetails = $dao->selectWarningDetailsData((string)$this->getWorkComCode());
                    $titleRowSpan = 4;
                    foreach ($warningCategory as $value) {
                        if ($value["警告フラグ"] === "0") {
                            $titleRowSpan++;
                        }
                    }
                } else {
                    $resultMessage = "警告機能を使用する場合は、勤怠基本マスタで警告機能を使用するに設定してください。";
                }
            } else {
                $resultMessage = "警告機能を使用する場合は、勤怠基本マスタで警告機能を使用するに設定してください。";
            }
        } catch (AspitException $e) {
            // error
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $e->getMessage();
            $this->logger->error('Tmfl30Controller->index：' . strval($e));
        }

        $minYear = date_create("now")->modify("-5 year")->format("Y");
        $maxYear = date_create("now")->modify("+5 year")->format("Y");

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_VIEW02', 'tmfl30', 'loadView02');
        $this->addJsUrlParameter('URL_LOAD_VIEW03', 'tmfl30', 'loadView03');
        $this->addJsUrlParameter('URL_UPDATE', 'tmfl30', 'update');
        $this->addJsStringParameter('MIN_YEAR', $minYear);
        $this->addJsStringParameter('MAX_YEAR', $maxYear);
        $this->addJsStringParameter('FC_MODE', $this->getFCMode());
        $this->addJsBoolParameter('IS_POPUP', $this->isPopupRequest());

        //・画面固有View変数の初期化
        $this->set(compact('useWarningFlg', 'warningData', 'mailDataList', 'svrMailDataList', 'warningCategory', 'warningDetails', 'titleRowSpan', 'resultCode', 'resultMessage'));
    }

    /**
     * 明細更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl30/update で呼ばれる。
     */
    public function update()
    {
        $this->logger->operation('更新処理');
        $this->logger->debug('Tmfl30Controller->update：更新処理：' . var_export($this->request->getData(), TRUE));

        // 変数初期化処理
        // 非活性になりえる項目の初期値を設定しておく
        $data = $this->request->getData() + [
                "warningLimit_passport"             => "0"
                , "warningLimit_visa"               => "0"
                , "warningLimit_stay"               => "0"
                , "personalCostWarning_trafficCost" => "0"
                , "personalCostWarning_count"       => "0"
                , "hidSendMailDataCount"            => "0"
                , "hidSendSvrMailDataCount"         => "0"
                , "warningMailDay1"                 => "0"
                , "warningMailDay2"                 => "0"
                , "warningMailDay3"                 => "0"
                , "warningMailDay4"                 => "0"
            ];
        $dao = new Tmfl30Dao($this);

        try {
            $rowCount = $this->transaction(function () use ($dao, $data) {
                return $dao->registerWarningSetting($data, $this->getLogonUserId(), date_create('now')->format('Y/m/d H:i:s'));
            }, $dao->getConnectionNo());
            if ($rowCount > 0) {
                //更新成功
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $resultCode = CODE_UNEXPECTED_ERROR;
                $resultMessage = $this->getMessage(CODE_UNEXPECTED_ERROR);
            }

        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tmfl30Controller->update：dao->：registerWarningSetting' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');

        //結果返却
        $this->set(compact('data', 'resultCode', 'resultMessage'));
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


