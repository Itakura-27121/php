<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai;

//インポート
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitKintaiController;
use App\Controller\Food\Kintai\Dao\Tbf202Dao;


/**
 * 「勤怠データダウンロード(変換表設定)」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/kintai/tbf202/ と対応。
 *
 * @category Controller
 * @version  Rev 18.8.27  No.17_088 勤怠大改修PJ_2次 新規作成 by 岩武
 * @version  Rev 18.11.1  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 */
class Tbf202Controller extends BaseAspitKintaiController
{
    /** 画面Revision。 */
    const REVISION = '18.11.1';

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
            //「popup=1」が指定された場合、ポップアップ画面として扱う
            $this->setIsPopup();
        }
    }
    
    /**
     * 保持しているプログラムIDの返却。
     * ※画面としては「勤怠データダウンロード」内の1画面となるためtbf200を返す形へオーバーライド
     *
     * @return string 「勤怠データダウンロード」のプログラムID
     * @see AspitItem
     */
    public function getProgramId(): string
    {
        return 'tbf200';
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf202/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->operation('変換表一覧画面初期表示');
        $this->logger->debug('「勤怠データ変換表設定」画面初期表示');
        $this->logger->debug('Tbf202Controller->index：一覧画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(2012, 0);

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $dao = new Tbf202Dao($this);
        try {
            //[M_勤怠データ_変換区分表]データ取得
            $this->logger->debug('Tbf202Controller->index：[M_勤怠データ_変換区分表]データ取得');
            $convertList = $dao->selectConvertKubunList();
            //メッセージを表示するための処理モードを取得
            $requestData = $this->request->getData()
                + [
                    'shoriMode' => '',
                ];
            $shoriMode = $requestData['shoriMode'];
        } catch (AspitException $e) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $e->getMessage());
            return;
        }

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_LAYER_PERIODIC_OUTPUT_HISTORY', 'tbf200', 'loadLayerPeriodicOutputHistory');//※定期出力実行履歴レイヤが全く同じなのでtbf200を呼ぶ
        $this->addJsUrlParameter('URL_LOAD_LAYER_CONVERT_DETAIL', 'tbf202', 'loadLayerConvertDetail');
        $this->addJsUrlParameter('URL_DELETE_CONVERT_KUBUN', 'tbf202', 'deleteConvertKubun');
        $this->addJsUrlParameter('URL_UPDATE_CONVERT_KUBUN', 'tbf202', 'updateConvertKubun');
        $this->addJsStringParameter('FC_MODE', $this->getFCMode());
        $this->addJsBoolParameter('IS_POPUP', $this->isPopupRequest());

        //・画面固有View変数の初期化
        $this->set(compact('convertList', 'shoriMode'));
    }

    /**
     * 勤怠データ変換表設定(明細)レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf202/loadLayerConvertDetail で呼ばれる。
     */
    public function loadLayerConvertDetail()
    {
        $this->logger->operation('変換表明細設定レイヤ表示処理');
        $this->logger->debug('Tbf202Controller->loadLayerConvertDetail：勤怠データ変換表設定(明細)レイヤ表示処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tbf202Dao($this);
        $meisaiFormData = $this->request->getData() + [
                'convertKubun'     => '',
                'convertKubunName' => '',
            ];
        try {
            //変換コードリスト取得
            $this->logger->debug('Tbf202Controller->loadLayerConvertDetail：変換コードリスト取得');
            $convertList = $dao->selectConvertList($meisaiFormData['convertKubun']);

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbf202Controller->loadLayerConvertDetail：データ取得失敗：' . strval($e));
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'meisaiFormData', 'convertList'));
    }

    /**
     * 削除処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf202/deleteConvertKubun で呼ばれる。
     */
    public function deleteConvertKubun()
    {
        $this->logger->operation('変換区分削除処理');
        $this->logger->debug('Tbf202Controller->deleteConvertKubun：削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tbf202Dao($this);
        $deleteData = $this->request->getData();
        try {
            //[M_勤怠データ_変換区分表]削除処理
            $this->logger->debug('Tbf202Controller->deleteConvertKubun：[M_勤怠データ_変換区分表]削除処理');
            $this->transaction(function () use ($dao, $deleteData) {
                $dao->deleteConvertData($deleteData);
            }, $dao->getConnectionNo());

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbf202Controller->deleteConvertKubun：データ削除失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf202/updateConvertKubun で呼ばれる。
     */
    public function updateConvertKubun()
    {
        $this->logger->operation('変換区分更新処理');
        $this->logger->debug('Tbf202Controller->updateConvertKubun：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tbf202Dao($this);
        $updateData = $this->request->getData();
        try {
            //[M_勤怠データ_変換区分表]更新処理
            $this->logger->debug('Tbf202Controller->updateConvertKubun：[M_勤怠データ_変換区分表]更新処理');
            $this->transaction(function () use ($dao, $updateData) {
                $dao->updateConvertData($updateData);
            }, $dao->getConnectionNo());

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbf202Controller->updateConvertKubun：更新失敗：' . strval($e));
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
