<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx03test;

//インポート
use App\Controller\Food\Kintai\Tbf230Controller;
use App\Common\Dao\Food\Kintai\KintaiMasterDao;
use App\Common\Dao\Food\Kintai\TimeRecorderDao;
use App\Common\Exception\AspitException;
use App\Controller\Food\Kintai\Dao\Tbf230Dao;


/**
 * 「タイムレコーダー」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/kintai/tbf230/ と対応。
 *
 * @category Controller
 * @version  Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 * @version  Rev 19.1.11 No.17_088 勤怠大改修PJ_2次（s-682） デザイン変更対応 by 益田
 * @version  Rev 19.3.11 No.17_089 勤怠大改修PJ_3次（s-682） タイムレコーダーメッセージ追加 by 益田
 * @version  Rev 19.9.26 【保守対応】前日判断フラグがクリアされない不具合修正(help-4585) by tamura
 */
class TimeRecorderTestController extends Tbf230Controller
{

    /** @var string タイムレコーダーでのみ使うエレメントのディレクトリパス（Element基点） */
    private $elementPath = ".." . DS . "Food" . DS . "Kintai" . DS . "Tbf230" . DS . "element" . DS;

    /**
     * 初期表示処理。
     *
     * tbf230のindexをオーバーライド
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('タイムレコーダー画面初期表示');
        $this->logger->debug('Tbf230Controller->index：タイムレコーダー初期表示');
        if ($this->isEdge()) {
            $this->logger->debug('Edgeでのアクセスの模様');
        }
        // アクセスログ
        $this->logger->access('タイムレコーダー');

        //業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(2006, 0);

        //Dao
        $dao = new Tbf230Dao($this);
        $kintaiMasterDao = new KintaiMasterDao($this);
        $kintaiMasterDao->setRestrictedLogonKey($this->_restrictedLogonKey);

        try {
            // セッションから変数取得
            $kigyoCode = $this->getAspitSession()->workComCode();
            $tenpoCode = $this->getAspitSession()->workBrcCode();
            $userId = $this->getAspitSession()->logonUserId();

            // [M_勤怠基本]の存在チェック
            if (!$dao->selectExistKintaiMaster($kigyoCode)) {
                $resultMessage = $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, "勤怠基本");
                $this->addJsStringParameter('IS_ERROR_PAGE', "1");
                $this->set(compact('resultMessage'));
                $this->render('error');
                return;
            }

            // 企業の店舗リスト取得
            $tenpoCodeList = $dao->selectTenpoCodeList($kigyoCode, $this->getBaseDate());

            // 勤怠基本データ生成処理（応援、店舗移動を加味して企業内のすべての店舗を対象とする）
            $kintaiMasterDataList = $kintaiMasterDao->selectTmpKintaiMaster($kigyoCode, $tenpoCodeList);

            // 打刻可能な従業員の存在チェック
            $employeeList = $dao->selectEmployeeList($kigyoCode, $tenpoCode, date_create("now")->format("Y/m/d"));
            if (count($employeeList) <= 0) {
                $resultMessage = $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, "従業員");
                $this->addJsStringParameter('IS_ERROR_PAGE', "1");
                $this->set(compact('resultMessage'));
                $this->render('error');
                return;
            }

            // 打刻区分の取得
            $dakokuKubunList = $dao->getDakokuKubun();

            //GPS
            $isPc = $this->isPc();
            $gps = $dao->selectGpsMasterData($kigyoCode, $tenpoCode, $isPc);

            //B_WEBタイムレコーダーログイン情報から保持情報取得
            $beforeCookieId = $this->Cookie->read('CookieTimeRecorderId');
            $timeRecorderLoginInfo = $dao->selectTimeRecorderLoginInfo((string)$beforeCookieId);
            $nowCookieId = $timeRecorderLoginInfo["cookie_id"];
            if ($timeRecorderLoginInfo["exist_data"]) {
                // 過去の情報を履歴へ移動
                $dao->insertTimeRecorderLoginHistory($beforeCookieId, false);
            }

            // 時間超過判定用時間取得
            $shiftValidateTime = $dao->selectShiftValidateTime($kigyoCode, $tenpoCode);

            // 二重ログオン判定
            $duplicateMessage = "";
            if ($dao->selectAnotherLoginRecordExists($nowCookieId, $shiftValidateTime)) {
                $duplicateMessage = "二重ログオンしています";
            }

            // [B_WEBﾀｲﾑﾚｺｰﾀﾞｰﾛｸﾞｲﾝ情報]登録
            $this->transaction(function () use ($dao, $beforeCookieId, $nowCookieId, $gps) {
                return $dao->insertTimeRecorderLoginInfo($nowCookieId, $gps);
            }, $dao->getConnectionNo());

            // クッキー保存
            $this->Cookie->write('CookieTimeRecorderId', $nowCookieId);


            // 表示用データ取得
            $headerData = $dao->selectHeaderData($kigyoCode, $tenpoCode);
            $timeRecorderData = $dao->selectTimeRecorderData($kigyoCode, $tenpoCode);
            $kintaiMasterData = $dao->selectKintaiMasterData($kigyoCode, $tenpoCode);

            // Element分岐：Layout Type 従来or簡易
            $elementPath = $this->elementPath;
            if ($timeRecorderData["利用ﾓｰﾄﾞ区分"] === "1") {
                // 従来モード
                $bottomElementFile = $elementPath . "load_basic_view";
            } else {
                // 簡易モード
                $bottomElementFile = $elementPath . "load_simple_view";
            }
            $now = date_create("now")->format("Y/m/d H:i:s");

        } catch (AspitException $e) {
            $this->logger->error('Tbf230Controller：' . strval($e));
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $this->addJsStringParameter('IS_ERROR_PAGE', "1");
            $this->set(compact('resultMessage'));
            $this->render('error');
            return;
        }

        //画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_VIEW02', 'TimeRecorderTest', 'loadView02');
        $this->addJsUrlParameter('URL_LOAD_VIEW03', 'TimeRecorderTest', 'loadView03');
        $this->addJsUrlParameter('URL_LOAD_VIEW04', 'TimeRecorderTest', 'loadView04');
        $this->addJsUrlParameter('URL_LOAD_VIEW05', 'TimeRecorderTest', 'loadView05');
        $this->addJsUrlParameter('URL_GET_EMPLOYEE_JSON_LIST', 'TimeRecorderTest', 'getEmployeeJsonList');
        $this->addJsUrlParameter('URL_GET_TIME_RECORDER_DISPLAY_JSON_DATA', 'TimeRecorderTest', 'getTimeRecorderDisplayJsonData');
        $this->addJsUrlParameter('URL_GET_BEFORE_GET_TIME_RECORDER_DISPLAY_INFO', 'TimeRecorderTest', 'getBeforeGetTimeRecorderDisplayInfo');
        $this->addJsUrlParameter('URL_UPDATE_DAKOKU_DATA', 'TimeRecorderTest', 'updateDakokuData');
        $this->addJsUrlParameter('URL_UPDATE_DAKOKU_CHECK', 'TimeRecorderTest', 'updateDakokuCheck');
        $this->addJsUrlParameter('URL_OPEN_WORKING_LIST', 'tbr240', 'index');
        $this->addJsUrlParameter('URL_GET_BEFORE_LOAD_VIEW04', 'TimeRecorderTest', 'getBeforeLoadView04');
        $this->addJsUrlParameter('URL_UPDATE_PASSWORD', 'TimeRecorderTest', 'updatePassword');
        $this->addJsUrlParameter('URL_UPDATE_GPS', 'TimeRecorderTest', 'updateGps');
        $this->addJsUrlParameter('URL_INSERT_LOGON_HISTORY', 'TimeRecorderTest', 'insertTimeRecorderLogonHistory');
        $this->addJsUrlParameter('URL_GET_TIME_RECORDER_MESSAGE_JSON_DATA', 'TimeRecorderTest', 'getTimeRecorderMessageJsonData');

        $this->addJsStringParameter('COOKIE_VALUE', $nowCookieId);
        $this->addJsStringParameter('DAKOKU_KUBUN_IN', $dakokuKubunList["in"]);
        $this->addJsStringParameter('DAKOKU_KUBUN_OUT', $dakokuKubunList["out"]);
        $this->addJsStringParameter('DAKOKU_KUBUN_STORE_IN', $dakokuKubunList["storeIn"]);
        $this->addJsStringParameter('DAKOKU_KUBUN_STORE_OUT', $dakokuKubunList["storeOut"]);
        $this->addJsStringParameter('DAKOKU_KUBUN_REST_START', $dakokuKubunList["restStart"]);
        $this->addJsStringParameter('DAKOKU_KUBUN_REST_END', $dakokuKubunList["restEnd"]);
        $this->addJsStringParameter('DAKOKU_KUBUN_REST_MINUTE', $dakokuKubunList["restMinute"]);
        $this->addJsStringParameter('DAKOKU_KUBUN_COUNT1', $dakokuKubunList["count1"]);
        $this->addJsStringParameter('DAKOKU_KUBUN_COUNT2', $dakokuKubunList["count2"]);
        $this->addJsStringParameter('DAKOKU_KUBUN_COUNT3', $dakokuKubunList["count3"]);
        $this->addJsStringParameter('DAKOKU_KUBUN_BUSHO', $dakokuKubunList["busho"]);
        $this->addJsStringParameter('USE_MODE_BASIC', self::USE_MODE_BASIC);
        $this->addJsStringParameter('USE_MODE_SIMPLE_A', self::USE_MODE_SIMPLE_A);
        $this->addJsStringParameter('USE_MODE_SIMPLE_B', self::USE_MODE_SIMPLE_B);
        $this->addJsStringParameter('BUSHO_CHANGE_NOT_ENABLED', self::BUSHO_CHANGE_NOT_ENABLED);
        $this->addJsStringParameter('BUSHO_CHANGE_FORCE', self::BUSHO_CHANGE_FORCE);
        $this->addJsStringParameter('BUSHO_CHANGE_OPTIONAL', self::BUSHO_CHANGE_OPTIONAL);
        $this->addJsStringParameter('EMPLOYEE_DISPLAY_LIST', self::EMPLOYEE_DISPLAY_LIST);
        $this->addJsStringParameter('EMPLOYEE_DISPLAY_CODE', self::EMPLOYEE_DISPLAY_CODE);
        $this->addJsStringParameter('USE_PASSWORD', self::USE_PASSWORD);
        $this->addJsStringParameter('NOT_USE_PASSWORD', self::NOT_USE_PASSWORD);
        $this->addJsStringParameter('CHANGE_PASSWORD_GPS', TimeRecorderDao::CHANGE_PASSWORD_GPS);
        $this->addJsStringParameter('CHANGE_PASSWORD_EMPLOYEE', TimeRecorderDao::CHANGE_PASSWORD_EMPLOYEE);
        $this->addJsStringParameter('ACTION_UPDATE', self::ACTION_UPDATE);
        $this->addJsStringParameter('ACTION_DELETE', self::ACTION_DELETE);
        $this->addJsStringParameter('ACTION', $this->request->getParam('action'));
        $this->addJsStringParameter('IS_ERROR_PAGE', "0");
        $this->addJsNumberParameter('MESSAGE_SHOW_SPAN', self::MESSAGE_SHOW_SPAN);
        $this->addJsNumberParameter('MESSAGE_HIDE_SPAN', self::MESSAGE_HIDE_SPAN);

        // アクセスログ
        $this->logger->accessSuccess('タイムレコーダー');

        //画面固有View変数の初期化
        $this->set(compact(
            'headerData'
            , 'kintaiMasterData'
            , 'kintaiMasterDataList'
            , 'timeRecorderData'
            , 'timeRecorderMessageList'
            , 'duplicateMessage'
            , 'bottomElementFile'
            , 'elementPath'
            , 'now'
            , 'dakokuKubunList'
            , 'userId'
            , 'gps'
            , 'isPc'
        ));

    }

}
