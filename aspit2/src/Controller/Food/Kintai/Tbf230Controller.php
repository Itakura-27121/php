<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai;

//インポート
use App\Common\Dao\Food\Kintai\KintaiDao;
use App\Common\Dao\Food\Kintai\KintaiMasterDao;
use App\Common\Dao\Food\Kintai\TimeRecorderDao;
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\Food\Kintai\DakokuKubun;
use App\Common\Enum\Food\Kintai\DakokuResultCode;
use App\Common\Enum\Food\Kintai\KintaiCommonResultCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\Food\AspitNoDakokuException;
use App\Common\Item\Food\Kintai\KintaiCommonResult;
use App\Common\Item\Food\Kintai\PersonalCostCriteria;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxBushoDao;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\Kintai\Dao\JomonApiDao;
use App\Controller\Food\Kintai\Dao\Tbf230Dao;
use Cake\Core\Configure;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「タイムレコーダー」画面の業務画面コントローラー。
 *
 * Rev 25.3.5で、親クラスをBaseDakokuControllerに変更。
 *
 * URL:/ASPIT_BASE/food/kintai/tbf230/ と対応。
 *
 * @category Controller
 * @version  Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 * @version  Rev 19.1.11  No.17_088 勤怠大改修PJ_2次（s-682） デザイン変更対応 by 益田
 * @version  Rev 19.3.11  No.17_089 勤怠大改修PJ_3次（s-682） タイムレコーダーメッセージ追加 by 益田
 * @version  Rev 19.9.26 【保守対応】前日判断フラグがクリアされない不具合修正(help-4585) by tamura
 * @version  Rev 19.11.12 No.17_089 勤怠大改修PJ_3次（s-682） 打刻時に締済、確認済の場合、エラーメッセージ表示する修正 by 力久
 * @version  Rev 20.1.20  No.73 iOS12,iOS13,iPadOS,Android9対応のための改修（s-1031） by 川村
 * @version  Rev 21.7.27  【保守対応】 No.263 打刻がされない（help-6879） by 鈴木
 * @version  Rev 22.6.30  V2A9-196 (株)トリプルアイズ顔認証システム連携機能追加 by 吉村
 * @version  Rev 22.12.06 【保守対応】V2A9-468 日付切替のポップアップが表示されない不具合(help-8720) by 松尾
 * @version  Rev 23.01.16 V2A9-450 レスポンス向上対応 第2フェーズ by 田坂
 * @version  Rev 23.10.24 V2A9-450 レスポンス向上対応 第2フェーズ by 阿部
 * @version  Rev 23.12.12 【保守対応】V2A9-976 タイムレコーダーのGPS許可範囲設定が登録できない。(help-10531) by 廣瀬
 * @version  Rev 23.12.26 【保守対応】V2A9-997 部署移動の打刻実績の不正データ検知対応(help10715) by 廣瀬
 * @version  Rev 23.12.28 V2A9-855 タイムレコーダーの複数打刻制御の件（s-1262） by 吉田
 * @version  Rev 24.3.11 V2A9-855 タイムレコーダーの複数打刻制御の件（s-1262） 古いプログラムの状態で打刻すると二重打刻チェックで弾かれる現象に対応 by 吉田
 * @version  Rev 24.4.24  V2A9-431 カウント機能のタイムレコーダー表示について by 鈴木隆士
 * @version  Rev 24.7.29  【保守対応】V2A9-1030 タイムレコーダー打刻処理の改修の件（s-1321）・help-11995 【少し急ぎ】退勤打刻反映チェック by 吉村
 * @version  Rev 24.7.29  V2A9-855 タイムレコーダーの複数打刻制御の件（s-1262） 打刻中断時にログ出力するよう修正 by 横尾
 * @version  Rev 24.8.8   V2A9-1102 勤怠共通tmpテーブル作成時リトライ処理見直し by 松本
 * @version  Rev 24.8.21  V2A9-1030 タイムレコーダー打刻処理の改修の件（s-1321） by 白水
 * @version  Rev 24.8.26  V2A9-1021 バッチ起動連携時のリトライ処理追加（s-1317） by 松本
 * @version  Rev 25.3.5   V2A9-1094 勤怠打刻の反映処理改修の件（s-1357） by 吉村
 */
class Tbf230Controller extends BaseDakokuController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '25.3.5.0317'; //TODO: 製造完了時に25.3.5にする予定
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** タイムレコーダー利用モード */
    const USE_MODE_BASIC    = "1";
    const USE_MODE_SIMPLE_A = "2";
    const USE_MODE_SIMPLE_B = "3";
    /** 部署利用モード */
    const BUSHO_CHANGE_NOT_ENABLED = "1";
    const BUSHO_CHANGE_FORCE       = "2"; // 強制
    const BUSHO_CHANGE_OPTIONAL    = "3"; // 任意
    /** 従業員選択方法 */
    const EMPLOYEE_DISPLAY_CODE = "0";
    const EMPLOYEE_DISPLAY_LIST = "1";
    /** 個人認証方式ﾌﾗｸﾞ */
    const NOT_USE_PASSWORD = "0"; //なし
    const USE_PASSWORD     = "1"; //パスワード
    const JOMON            = "2"; //非対応:静紋
    const ALWAYS_JOMON     = "3"; //非対応:静紋（常時）
    const FACE             = "4"; //顔認証
    const ALWAYS_FACE      = "5"; //顔認証（常時）
    /** パスワード/GPS変更処理区分 */
    const ACTION_UPDATE = "1";
    const ACTION_DELETE = "2";
    /** タイムレコーダーメッセージ表示制御ミリ秒 */
    const MESSAGE_SHOW_SPAN = 5000; // 表示ミリ秒
    const MESSAGE_HIDE_SPAN = 500; // 非表示ミリ秒
    //endregion

    /** @var string 制限ログオンキー */
    protected $_restrictedLogonKey = 'timeRecorderId';

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    /** @var string タイムレコーダーでのみ使うエレメントのディレクトリパス（Element基点） */
    private $elementPath = ".." . DS . "Food" . DS . "Kintai" . DS . "Tbf230" . DS . "element" . DS;

    /**
     * 共通で呼び出される初期処理。
     */
    public function initialize()
    {

        //Aspit業務基盤コントローラーの初期処理を呼ぶ
        parent::initialize();
        //画面Revisionの設定
        $this->revision = self::REVISION;
        //・ログオンチェック無効・制限ログオンチェック有効（timeRecorderId）
        $this->AspitAuth->disableLogonValidator();
        $this->setRestrictedLogonKey($this->_restrictedLogonKey);
        // ポップアップ画面表示
        $this->setIsPopup();
        // アクション名をJSへ
        $this->addJsStringParameter('ACTION', $this->request->getParam('action'));
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf230/index で呼ばれる。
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

        //変数初期化処理
        $retryMaxCount = Configure::read('Aspit.inner.retry.kickExeKintai2Batch.maxCount');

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
            $employeeList = $dao->selectEmployeeList($kigyoCode, $tenpoCode, date_create()->format("Y/m/d"));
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
            $beforeCookieId = $this->Cookie->read('CookieTimeRecorderId') ?? '';
            $timeRecorderLoginInfo = $dao->selectTimeRecorderLoginInfo($beforeCookieId);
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
            //年月日まるめ処理を行う (まるめによる年月日繰り越し対応)
            $kintaiMasterData["本日日付"] = $dao->getRoundDay("", "", $kintaiMasterData);
            $kintaiMasterData["前日日付"] = date("Y/m/d", strtotime($kintaiMasterData["本日日付"] . " -1 days"));
            $kintaiMasterData["翌日日付"] = date("Y/m/d", strtotime($kintaiMasterData["本日日付"] . " 1 days"));

            // Element分岐：Layout Type 従来or簡易
            $elementPath = $this->elementPath;
            if ($timeRecorderData["利用ﾓｰﾄﾞ区分"] === "1") {
                // 従来モード
                $bottomElementFile = $elementPath . "load_basic_view";
            } else {
                // 簡易モード
                $bottomElementFile = $elementPath . "load_simple_view";
            }
            $now = date_create()->format("Y/m/d H:i:s");

        } catch (AspitException $e) {
            $this->logger->error('Tbf230Controller：' . $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $this->addJsStringParameter('IS_ERROR_PAGE', "1");
            $this->set(compact('resultMessage'));
            $this->render('error');
            return;
        }

        //画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_VIEW02', 'tbf230', 'loadView02');
        $this->addJsUrlParameter('URL_LOAD_VIEW03', 'tbf230', 'loadView03');
        $this->addJsUrlParameter('URL_LOAD_VIEW04', 'tbf230', 'loadView04');
        $this->addJsUrlParameter('URL_LOAD_VIEW05', 'tbf230', 'loadView05');
        $this->addJsUrlParameter('URL_LOAD_VIEW06_LAYER', 'tbf230', 'loadView06Layer');
        $this->addJsUrlParameter('URL_LOAD_VIEW07_LAYER', 'tbf230', 'loadView07Layer');
        $this->addJsUrlParameter('URL_LOAD_VIEW08_LAYER', 'tbf230', 'loadView08Layer');
        $this->addJsUrlParameter('URL_LOAD_VIEW09_LAYER', 'tbf230', 'loadView09Layer');
        $this->addJsUrlParameter('URL_GET_EMPLOYEE_JSON_LIST', 'tbf230', 'getEmployeeJsonList');
        $this->addJsUrlParameter('URL_GET_TIME_RECORDER_DISPLAY_JSON_DATA', 'tbf230', 'getTimeRecorderDisplayJsonData');
        $this->addJsUrlParameter('URL_GET_BEFORE_GET_TIME_RECORDER_DISPLAY_INFO', 'tbf230', 'getBeforeGetTimeRecorderDisplayInfo');
        $this->addJsUrlParameter('URL_UPDATE_DAKOKU_DATA', 'tbf230', 'updateDakokuData');
        $this->addJsUrlParameter('URL_UPDATE_DAKOKU_CHECK', 'tbf230', 'updateDakokuCheck');
        $this->addJsUrlParameter('URL_OPEN_WORKING_LIST', 'tbr240', 'index');
        $this->addJsUrlParameter('URL_GET_BEFORE_LOAD_VIEW04', 'tbf230', 'getBeforeLoadView04');
        $this->addJsUrlParameter('URL_UPDATE_PASSWORD', 'tbf230', 'updatePassword');
        $this->addJsUrlParameter('URL_UPDATE_GPS', 'tbf230', 'updateGps');
        $this->addJsUrlParameter('URL_INSERT_LOGON_HISTORY', 'tbf230', 'insertTimeRecorderLogonHistory');
        $this->addJsUrlParameter('URL_GET_TIME_RECORDER_MESSAGE_JSON_DATA', 'tbf230', 'getTimeRecorderMessageJsonData');
        $this->addJsUrlParameter('URL_GET_VALIDATE_JOMON_PASSWORD', 'tbf230', 'getValidateJomonPassword');
        $this->addJsUrlParameter('URL_UPDATE_JOMON_PASSWORD', 'tbf230', 'updateJomonPassword');
        $this->addJsUrlParameter('URL_GET_SEARCH_EMPLOYEE', 'tbf230', 'getSearchEmployee');
        $this->addJsUrlParameter('URL_GET_TIMESTAMP', 'tbf230', 'getTimestamp');
        $this->addJsUrlParameter('URL_GET_COUNT_DETAIL', 'tbf230', 'getCountDetail');
        $this->addJsUrlParameter('URL_GET_PERSON_IMAGE', 'aize', 'getPersonImage', 'food/api');
        $this->addJsUrlParameter('URL_DELETE_PERSON', 'aize', 'deletePerson', 'food/api');
        $this->addJsUrlParameter('URL_CREATE_PERSON', 'aize', 'createPerson', 'food/api');
        $this->addJsUrlParameter('URL_IDENTIFY', 'aize', 'identify', 'food/api');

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
        $this->addJsStringParameter('PERSONAL_AUTH_METHOD_FLG', $timeRecorderData['個人認証方式ﾌﾗｸﾞ']);
        $this->addJsStringParameter('USE_PASSWORD', self::USE_PASSWORD);
        $this->addJsStringParameter('NOT_USE_PASSWORD', self::NOT_USE_PASSWORD);
        $this->addJsStringParameter('FACE', self::FACE);
        $this->addJsStringParameter('ALWAYS_FACE', self::ALWAYS_FACE);
        $this->addJsStringParameter('CHANGE_PASSWORD_GPS', TimeRecorderDao::CHANGE_PASSWORD_GPS);
        $this->addJsStringParameter('CHANGE_PASSWORD_EMPLOYEE', TimeRecorderDao::CHANGE_PASSWORD_EMPLOYEE);
        $this->addJsStringParameter('ACTION_UPDATE', self::ACTION_UPDATE);
        $this->addJsStringParameter('ACTION_DELETE', self::ACTION_DELETE);
        $this->addJsStringParameter('ACTION', $this->request->getParam('action'));
        $this->addJsStringParameter('IS_ERROR_PAGE', "0");
        $this->addJsNumberParameter('MESSAGE_SHOW_SPAN', self::MESSAGE_SHOW_SPAN);
        $this->addJsNumberParameter('MESSAGE_HIDE_SPAN', self::MESSAGE_HIDE_SPAN);
        $this->addJsNumberParameter('RETRY_MAX_COUNT', in_array($retryMaxCount, range(0, 10), true) ? $retryMaxCount : 3);


        // アクセスログ
        $this->logger->accessSuccess('タイムレコーダー');

        //画面固有View変数の初期化
        $this->set(compact(
            'headerData'
            , 'kintaiMasterData'
            , 'kintaiMasterDataList'
            , 'timeRecorderData'
            , 'duplicateMessage'
            , 'bottomElementFile'
            , 'elementPath'
            , 'now'
            , 'dakokuKubunList'
            , 'userId'
            , 'gps'
        ));

    }

    /**
     * 打刻処理
     *
     * ローカルタイムレコーダー用のTimeRecorderApiControllerにもほぼ同様の処理があるため
     * 修正を加える場合はTimeRecorderApiControllerも確認すること
     */
    public function updateDakokuData()
    {
        //TODO: 後日統合する
        if (Configure::read('Aspit.dakoku.new.logic')) {
            $this->updateDakokuData_newLogic();
            return;
        }
        $this->logger->operation('打刻処理');
        $this->logger->debug('Tbf230Controller->updateDakokuData：打刻処理：' . var_export($this->request->getData(), TRUE));

        //Dao
        $dao = new Tbf230Dao($this);
        $dao->setRestrictedLogonKey($this->_restrictedLogonKey);
        $request = $this->request->getData() + ["isLocal" => false, "identificationId" => '', "retryCount" => 0];

        // 打刻処理
        $errorInfo = ["errorType" => "0", "message" => ""];
        $resultMessage = "";
        $isUpdateKintai = "0";
        $shoriId = "";
        $resultCode = "0";
        $batchId = "";
        $commandErrorExists = false;
        $isMultipleDakoku = false;

        $kintaiMasterData = [];
        try {
            $isBefore = false;
            //[L_タイムレコーダー打刻管理]の[処理済みフラグ]取得処理
            if ($request["hidSelectedEmployeeDateTime"] === "" || is_null($request["hidSelectedEmployeeDateTime"])) {
                $isBefore = true;
            } else {
                try {
                    if ($dao->selectProcessedFlg($request["hidKigyoCode"], $request["hidEmployeeCode"], $request["hidSelectedEmployeeDateTime"])) {
                        //[L_タイムレコーダー打刻管理]の更新処理
                        $dao->updateEmployeeTimeRecorder($request["hidKigyoCode"], $request["hidEmployeeCode"], $request["hidSelectedEmployeeDateTime"]);
                        $isBefore = true;
                    }
                } catch (AspitDatabaseException $e) {
                    throw new AspitNoDakokuException($e);
                }
            }
            if ($isBefore) {
                //サーバー時間取得
                $now = date_create()->format("Y/m/d H:i:s");
                $kintaiMasterData = $dao->selectKintaiMasterData($request["hidKigyoCode"], $request["hidTenpoCode"]);
                //年月日まるめ処理を行う (まるめによる年月日繰り越し対応)
                $kintaiMasterData["本日日付"] = $dao->getRoundDay("", "", $kintaiMasterData);
                $kintaiMasterData["前日日付"] = date("Y/m/d", strtotime($kintaiMasterData["本日日付"] . " -1 days"));
                $kintaiMasterData["翌日日付"] = date("Y/m/d", strtotime($kintaiMasterData["本日日付"] . " 1 days"));

                // データチェック
                if (!$dao->validateDakokuData($request)) {
                    // error
                    $tmpResultCode = KintaiCommonResultCode::ERROR_OTHERS;
                } else {
                    // 打刻日付判定
                    if ($request["hidYesterdayFlg"] === "1") {
                        $request["targetDate"] = $request["hidYesterday"];
                    } else {
                        $request["targetDate"] = $request["hidToday"];
                    }

                    // 打刻ファイル登録
                    try {
                        $tmpResultCode = $this->transaction(function () use ($dao, $request) {
                            return $dao->executeDakoku($request);
                        }, $dao->getConnectionNo());
                    } catch (AspitException $e) {
                        throw new AspitNoDakokuException($e);
                    }
                }

                // ﾀｲﾑﾚｺｰﾀﾞｰ共通処理
                if ($tmpResultCode === KintaiCommonResultCode::FINISH) {
                    $resultCode = $this->transaction(function () use ($dao, $request) {
                        return $dao->executeTimeRecorderCommon($request);
                    }, $dao->getConnectionNo());
                } else {
                    $resultCode = $tmpResultCode;
                }

                // 人件費計算判断
                if ($resultCode === KintaiCommonResultCode::FINISH) {
                    $canCalcPersonalCost = false;
                    // 退勤打刻・退勤後のカウント打刻の場合のみ
                    if ($request["hidDakokuKubun"] === DakokuKubun::OUT) {
                        $canCalcPersonalCost = true;
                    } else if ($request["hidDakokuKubun"] === DakokuKubun::COUNT1 ||
                        $request["hidDakokuKubun"] === DakokuKubun::COUNT2 ||
                        $request["hidDakokuKubun"] === DakokuKubun::COUNT3) {
                        if ($dao->isOutFinished()) {
                            $canCalcPersonalCost = true;
                        }
                    }
                    if ($canCalcPersonalCost) {
                        // 単価時間設定の作成
                        $this->recreateTmpTankaTimeConfig($request["hidKigyoCode"]
                            , [$request["hidTenpoCode"]]
                            , date_create($request["targetDate"])
                            , date_create($request["targetDate"])
                            , $this->_restrictedLogonKey
                        ); //TODO:$request["hidToday"]ではなく、$request["targetDate"]では？ 一応変換済み

                        // ワーク作成
                        $dao->calcPersonalCostFromTimeRecorder();

                        // 人件費計算処理呼び出し有り
                        $isUpdateKintai = "1";
                    }
                }
            } else {
                if ($request['retryCount'] > 0) {
                    //リトライ時は、初回で実績やワークの作成までは正常に済んでいるはずなので、人件費計算処理呼び出しのみ行う
                    $isUpdateKintai = "1";
                    //打刻日付判定
                    $request["targetDate"] = $request["hidYesterdayFlg"] ? $request["hidYesterday"] : $request["hidToday"];
                } else {
                    //打刻確定処理を中断
                    $resultCode = KintaiCommonResultCode::ERROR_OTHERS;
                    $isMultipleDakoku = true;
                    $this->logger->error('Tbf230Controller->updateDakokuData：$dao->executeDakoku中断：企業CD=' . $request["hidKigyoCode"] . " and 社員CD=" . $request["hidEmployeeCode"] .
                        " and 年月日='" . $request["hidToday"] . "' and 入力店舗CD=" . $request["hidTenpoCode"] . " and 打刻区分=" . $request["hidDakokuKubun"]);
                }
            }

            if ($isUpdateKintai) {
                //人件費計算処理呼び出し
                $criteria = new PersonalCostCriteria([
                    'createDateTime' => $request["hidDakokuTime"],
                    'kigyoCode'      => $request["hidKigyoCode"],
                    'shainCode'      => $request["hidEmployeeCode"],
                    'nengappi'       => $request["targetDate"],
                    'dakokuKubun'    => $request["hidDakokuKubun"],
                    'dakokuTime'     => $request["hidDakokuTime"],
                    'roundTime'      => $request["hidRoundTime"],
                    'exeStartKubun'  => "2",
                ]); //TODO:$request["hidToday"]ではなく、$request["targetDate"]では？ 一応変換済み
                if ($request['retryCount'] > 0) {
                    //実際のリトライの制御はJS側で行う
                    $this->logger->debug("バッチ起動リトライ{$request['retryCount']}回目");
                }
                $result = $this->kickExeKintai2Batch($dao, $criteria);
                $shoriId = $result['shoriId'];
                $resultCode = $result['resultCode'];
                $batchId = $result['batchId'];
            }

        } catch (AspitNoDakokuException $e) {
            $resultCode = CODE_UPDATE_FAILED;
            $resultMessage = $this->getMessage($resultCode);
            $this->logger->error('Tbf230Controller->updateDakokuData：$dao->executeDakoku失敗：' . $e);
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $this->logger->error('Tbf230Controller->updateDakokuData：$dao->executeTimeRecorderCommon失敗：' . $e);
        }

        switch ($resultCode) {
            case KintaiCommonResultCode::FINISH:
                // 正常終了
                break;
            case KintaiCommonResultCode::ERROR_SHIME_FINISH:
                // 締済み
                $errorInfo["errorType"] = "1";
                $errorInfo["message"] = "勤怠締済のため更新できません。";
                break;
            case KintaiCommonResultCode::ERROR_CHECK_FINISH:
                // 確認済み
                $errorInfo["errorType"] = "1";
                $errorInfo["message"] = "確認済みのため更新できません。";
                break;
            case KintaiCommonResultCode::ERROR_NO_RECORD_TERM_GAINFUL_COUNT:
                // B_期間別有休残Fレコードなし
                $errorInfo["errorType"] = "9";
                $errorInfo["message"] = "期間別有休残が未設定のため更新できません。";
                break;
            case KintaiCommonResultCode::ERROR_CAN_NOT_MERGE:
            case KintaiCommonResultCode::ERROR_NO_DATA_KINTAI:
                // マージ不可・データなし
                $errorInfo["errorType"] = "9";
                $errorInfo["message"] = "データが存在しないか、データの操作に失敗しました。";
                break;
            case CODE_UPDATE_FAILED:
                //[B_ﾀｲﾑﾚｺｰﾀﾞｰF2018]への登録失敗の場合、エラーメッセージを表示・操作可能とする
                $errorInfo["errorType"] = "1";
                $errorInfo["message"] = "打刻に失敗しました。";
                break;
            case CODE_SQL_TIMEOUT:
                $errorInfo["errorType"] = "9";
                $errorInfo["message"] = $resultMessage;
                break;
            case CODE_COMMAND_ERROR:
                // 勤怠共通バッチ起動失敗
                $commandErrorExists = true;
                break;
            default:
                // その他エラー
                if ($isMultipleDakoku) {
                    $errorInfo["errorType"] = "3";
                    $errorInfo["message"] = "複数打刻です。";
                } else {
                    $errorInfo["errorType"] = "2";
                    $errorInfo["message"] = $resultMessage;
                }
        }

        //返却形式をJSON指定
        /** @noinspection PhpDeprecationInspection 動作検証が厳しいため、ひとまず非推奨の警告を抑止 */
        $this->response->type('json');

        //結果返却
        $this->set(compact('request', 'errorInfo', 'isUpdateKintai', 'shoriId', 'batchId', 'now', 'kintaiMasterData', 'commandErrorExists'));
    }

    /**
     * TODO: 後日「updateDakokuData()」と統合する
     */
    private function updateDakokuData_newLogic()
    {
        $this->logger->operation('打刻処理');
        $this->logger->debug('Tbf230Controller->updateDakokuData：打刻処理：' . var_export($this->request->getData(), TRUE));

        //Dao
        $dao = new Tbf230Dao($this);
        $dao->setRestrictedLogonKey($this->_restrictedLogonKey);
        $request = $this->request->getData() + ["isLocal" => false, "identificationId" => '', "retryCount" => 0];
        $request["targetDate"] = $request["hidYesterdayFlg"] ? $request["hidYesterday"] : $request["hidToday"];

        //◆◆◆ 打刻の共通処理呼び出し ◆◆◆
        $resultData = $this->executeDakokuLogic($request, $dao);

        //応答用パラメータの取得
        $shoriId = $resultData['shoriId'];
        $batchId = $resultData['batchId'];
        $currentDate = date_create_immutable();
        $now = $currentDate->format('Y/m/d H:i:s');
        $kintaiMasterData = [];
        if ($resultData['resultCode'] === DakokuResultCode::SUCCESS) {
            $kintaiMasterData['本日日付'] = $currentDate->format('Y/m/d');
            try {
                $kintaiMasterData = $dao->selectKintaiMasterData($request["hidKigyoCode"], $request["hidTenpoCode"]);
                $kintaiMasterData['本日日付'] = $dao->getRoundDay('', '', $kintaiMasterData);
            } catch (AspitException $e) {
            }
            $kintaiMasterData['前日日付'] = date_create($kintaiMasterData['本日日付'])->modify('-1 days')->format('Y/m/d');
            $kintaiMasterData['翌日日付'] = date_create($kintaiMasterData['本日日付'])->modify('+1 days')->format('Y/m/d');
        }

        //結果返却
        $this->set(compact('resultData', 'shoriId', 'batchId', 'now', 'kintaiMasterData'));
        //※補足：Rev 25.3.5にてリトライ実装修正と無駄排除に伴い、request、errorInfo、isUpdateKintai、commandErrorExistsを削除
    }

    /**
     * 明細更新処理。
     *   勤怠共通バッチの終了確認および残処理を行う。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf230/updateDakokuCheck で呼ばれる。
     */
    public function updateDakokuCheck()
    {
        $this->logger->debug('Tbf230Controller->updateDakokuCheck：更新実行処理：' . var_export($this->request->getData(), TRUE));

        //変数初期化処理
        $kintaiDao = new KintaiDao($this);

        $shoriId = $this->request->getData('shoriId');
        $batchId = $this->request->getData('batchId');

        //バッチ処理終了確認
        $result = $this->waitBatchFinish($kintaiDao, $shoriId, $batchId);

        //処理終了か判断
        if (!$result['finishFlag']) {
            //処理終了していない場合

            //返却形式をJSON指定
            /** @noinspection PhpDeprecationInspection 動作検証が厳しいため、ひとまず非推奨の警告を抑止 */
            $this->response->type('json');
            $this->set([
                'resultCode'    => $result['resultCode'],
                'resultMessage' => ''
            ]);
            return;
        }

        /* @var KintaiCommonResult $kintaiResult */
        $kintaiResult = $result['kintaiResult'];
        $kintaiResultCode = $kintaiResult->getResultCode();
        $errorType = 0;
        $message = "";

        switch ($kintaiResultCode) {
            case KintaiCommonResultCode::FINISH:
                //処理正常終了
                break;
            case KintaiCommonResultCode::ERROR_SHIME_FINISH:
                //勤怠締済
                $message = "勤怠締済のデータは更新できません。";
                $errorType = 1;
                break;
            case KintaiCommonResultCode::ERROR_OUEN_TIME_DUPLICATE:
                //応援データ重複
                $message = "応援データが重複しています。";
                $errorType = 1;
                break;
            case KintaiCommonResultCode::ERROR_CHECK_FINISH:
                //勤怠確認済み
                $message = "勤怠確認済みの為、更新できません。";
                $errorType = 1;
                break;
            case KintaiCommonResultCode::ERROR_CAN_NOT_MERGE:
            case KintaiCommonResultCode::ERROR_NO_DATA_KINTAI:
                //打刻マージエラー
                $message = "データが存在しないか、データの操作に失敗しました。";
                $errorType = 1;
                break;
            case KintaiCommonResultCode::ERROR_DATABASE:
                //DBエラー
                $message = $this->getMessage(CODE_SQL_TIMEOUT);
                $errorType = 2;
                break;
            default:
                $message = $this->getMessage(CODE_SQL_TIMEOUT);
                $errorType = 2;
        }
        $resultCode = $result['resultCode'];
        $resultMessage = $message;

        //返却形式をJSON指定
        /** @noinspection PhpDeprecationInspection 動作検証が厳しいため、ひとまず非推奨の警告を抑止 */
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'errorType'));
    }


    /**
     * 従業員一覧レイヤ表示処理
     *
     * URL:/ASPIT_BASE/food/kintai/tbf230/loadView02 で呼ばれる。
     */
    public function loadView02()
    {
        $this->logger->operation('従業員一覧レイヤ表示');
        $this->logger->debug('Tbf230Controller->loadView02：従業員一覧レイヤ表示処理');

        //Dao
        $dao = new Tbf230Dao($this);
        $request = $this->request->getData();
        $employeeList = [];
        $resultCode = "0";
        $resultMessage = "";

        try {
            //TODO:従業員を選択する前なので、$request["hidToday"]でよさそう
            //TODO:※修正前では、$request["hidToday"]にはタイムレコーダーを開いた日付が入るが
            //TODO:※修正後では、$request["hidToday"]には従業員選択時の日付が入る
            //TODO:※日付切替時刻を過ぎた後、誰かを選択したらあとは動作が修正前と変わるが、たぶん修正後で問題なさそう？
            // 従業員一覧取得
            $employeeList = $dao->selectEmployeeList($request["hidKigyoCode"], $request["hidTenpoCode"], $request["hidToday"]);
        } catch (AspitDatabaseException $e) {
            // error
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $this->logger->error('Tbf230Controller->loadView02：dao->selectEmployeeList：' . $e);
        }

        // 従業員一覧件数が0件の場合にエラー画面表示
        if (count($employeeList) <= 0) {
            $resultCode = CODE_MASTER_IS_NOT_REGISTERED;
            $resultMessage = "__ASPIT_NO_EMPLOYEE_MASTER_ERROR__";
            $this->logger->error('Tbf230Controller->loadView02：dao->selectEmployeeList：' . $resultMessage);
        }

        //View変数の初期化
        $this->set(compact('employeeList', 'request', 'resultCode', 'resultMessage'));
    }

    /**
     * 従業員一覧再表示用のJSONデータ取得
     *
     */
    public function getEmployeeJsonList()
    {
        $this->logger->operation('従業員一覧情報再取得');
        $this->logger->debug('Tbf230Controller->getEmployeeJsonList：従業員一覧情報再取得処理');

        //Dao
        $dao = new Tbf230Dao($this);
        $request = $this->request->getData();

        $employeeList = [];
        $errorInfo = ["isError" => "0", "message" => ""];
        try { //TODO:$request["hidToday"]ではなく、新しく本日日付を取ったほうがいいかも？
            // 従業員一覧取得
            $employeeList = $dao->selectEmployeeList($request["hidKigyoCode"], $request["hidTenpoCode"], $request["hidToday"], $request);
        } catch (AspitDatabaseException $e) {
            // error
            $errorInfo["errorType"] = $e->isSystemRetryPossible() ? "1" : "2";
            $errorInfo["message"] = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR);
            $this->logger->error('Tbf230Controller->getEmployeeJsonList：dao->selectEmployeeList：' . $e);
        }

        //返却形式をJSON指定
        /** @noinspection PhpDeprecationInspection 動作検証が厳しいため、ひとまず非推奨の警告を抑止 */
        $this->response->type('json');

        //結果返却
        $this->set(compact('employeeList', 'request', 'errorInfo'));
    }

    /**
     * 従業員選択時前処理情報取得
     * パスワード判定・前日の退勤打刻の判定結果をJSONで返却
     */
    public function getBeforeGetTimeRecorderDisplayInfo()
    {
        $this->logger->operation('従業員選択時前処理情報取得');
        $this->logger->debug('Tbf230Controller->getBeforeGetTimeRecorderDisplayInfo：従業員選択時前処理情報取得処理');

        //Dao
        $dao = new Tbf230Dao($this);
        $request = $this->request->getData();
        $alertMessage = ["yesterday" => "", "employee" => "", "password" => ""];
        $password = $request["inputEmployeePassword"];
        $errorInfo = ["isError" => "0", "message" => ""];
        $selectedEmployeeDateTime = "";
        $kintaiMasterData = [];
        try {
            //マスタ・日付の取得
            $kintaiMasterData = $dao->selectKintaiMasterData($request["hidKigyoCode"], $request["hidTenpoCode"]);
            //年月日まるめ処理を行う (まるめによる年月日繰り越し対応)
            $kintaiMasterData["本日日付"] = $dao->getRoundDay("", "", $kintaiMasterData);
            $kintaiMasterData["前日日付"] = date("Y/m/d", strtotime($kintaiMasterData["本日日付"] . " -1 days"));
            $kintaiMasterData["翌日日付"] = date("Y/m/d", strtotime($kintaiMasterData["本日日付"] . " 1 days"));

            // 社員CD取得
            if ($request["hidEmployeeDisplayKubun"] === self::EMPLOYEE_DISPLAY_CODE && $request["hidUsePasswordFlg"] !== self::ALWAYS_FACE) {
                $realEmployeeCode = $dao->selectRealEmployeeCode($request["hidKigyoCode"], $request["inputEmployeeCode"]);
            } else {
                $realEmployeeCode = $request["hidEmployeeCode"];
            }

            // 従業員存在チェック
            $existEmployee = $dao->isExistEmployee(
                $request["hidKigyoCode"]
                , $request["hidTenpoCode"]
                , $realEmployeeCode
                , $kintaiMasterData["本日日付"]
            );
            if ($existEmployee !== true) {
                $alertMessage["employee"] .= "該当する従業員は存在しません";
                $this->logger->error('Tbf230Controller->getBeforeGetTimeRecorderDisplayInfo：' . $alertMessage["employee"]);
            }

            // パスワード判定
            if ($request["hidEmployeeDisplayKubun"] === self::EMPLOYEE_DISPLAY_CODE && $request["hidUsePasswordFlg"] === self::USE_PASSWORD) {
                $isValidPassword = $dao->isValidEmployeePassword(
                    $request["hidKigyoCode"]
                    , $realEmployeeCode
                    , $password
                );
                if ($isValidPassword !== true) {
                    $alertMessage["password"] .= "パスワードが正しくありません";
                    $this->logger->error('Tbf230Controller->getBeforeGetTimeRecorderDisplayInfo：' . $alertMessage["password"]);
                }
            }

            // 前日の退勤打刻判定
            $needAlertYesterdayOutDakoku = $dao->selectNeedAlertYesterdayOutDakoku(
                $request["hidKigyoCode"]
                , $realEmployeeCode
                , $kintaiMasterData["前日日付"]
            );
            if ($needAlertYesterdayOutDakoku === true) {
                $alertMessage["yesterday"] .= $kintaiMasterData["前日日付"] . "の退勤が打刻されていません。\n";
                $alertMessage["yesterday"] .= $kintaiMasterData["前日日付"] . "の打刻の場合はOKを\n";
                $alertMessage["yesterday"] .= $kintaiMasterData["本日日付"] . "の打刻の場合はキャンセルを押下してください。";
            }

            //選択した従業員情報の登録
            $dao->insertEmployeeTimeRecorder($request["hidKigyoCode"], $realEmployeeCode, $request['hidSeverNowTime']);
            //従業員選択時のシステム日時を保持
            $selectedEmployeeDateTime = $request['hidSeverNowTime'];

        } catch (AspitNoRecordException $e) {
            $errorInfo["isError"] = "1";
            $errorInfo["message"] = $this->getMessage(CODE_NO_RECORD);

        } catch (AspitDatabaseException $e) {
            // error
            $errorInfo["isError"] = "1";
            $errorInfo["message"] = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR);
            $this->logger->error('Tbf230Controller->getBeforeGetTimeRecorderDisplayInfo：' . $e);
        }

        //返却形式をJSON指定
        /** @noinspection PhpDeprecationInspection 動作検証が厳しいため、ひとまず非推奨の警告を抑止 */
        $this->response->type('json');

        //結果返却
        $this->set(compact('request', 'kintaiMasterData', 'alertMessage', 'errorInfo', 'selectedEmployeeDateTime'));
    }

    /**
     * 従業員選択時のタイムレコーダー表示用JSONデータ取得
     */
    public function getTimeRecorderDisplayJsonData()
    {
        $this->logger->operation('従業員選択時情報取得');
        $this->logger->debug('Tbf230Controller->getEmployeeJsonData：従業員選択時情報再取得');

        //Dao
        $dao = new Tbf230Dao($this);
        $request = $this->request->getData();
        $errorInfo = ["errorType" => "0", "message" => ""];

        //サーバー時間取得
        $now = date_create()->format("Y/m/d H:i:s");

        // タイムレコーダー情報取得
        $kintaiMasterData = [];
        $displayData = [];
        $existsBusho = '';
        $existsCount = false;
        try {
            if ($request["hidEmployeeDisplayKubun"] === self::EMPLOYEE_DISPLAY_CODE && $request["hidUsePasswordFlg"] !== self::ALWAYS_FACE) {
                if (!$this->notEmpty($request["inputEmployeeCode"]) || !is_numeric($request["inputEmployeeCode"])) {
                    //原因不明の表示用社員CDが空または不正な値で渡ってくるエラー回避用
                    $errorInfo["errorType"] = "3";
                    //結果返却
                    $this->set(compact('errorInfo'));
                    return;
                }
                $realEmployeeCode = $dao->selectRealEmployeeCode($request["hidKigyoCode"], $request["inputEmployeeCode"]);
            } else {
                $realEmployeeCode = $request["hidEmployeeCode"];
            }

            $kintaiMasterData = $dao->selectKintaiMasterData($request["hidKigyoCode"], $request["hidTenpoCode"]);
            //年月日まるめ処理を行う (まるめによる年月日繰り越し対応)
            $kintaiMasterData["本日日付"] = $dao->getRoundDay("", "", $kintaiMasterData);
            $kintaiMasterData["前日日付"] = date("Y/m/d", strtotime($kintaiMasterData["本日日付"] . " -1 days"));
            $kintaiMasterData["翌日日付"] = date("Y/m/d", strtotime($kintaiMasterData["本日日付"] . " 1 days"));

            // 打刻日付判定
            if ($request["hidYesterdayFlg"] === "1") {
                $request["targetDate"] = $request["hidYesterday"];
            } else {
                $request["targetDate"] = $request["hidToday"];
            }

            $displayData = $dao->selectTimeRecorderDisplayData($request["hidKigyoCode"]
                , $request["hidTenpoCode"]
                , $realEmployeeCode
                , $request["targetDate"]
            ); //TODO:従業員を選択したあとの処理なので、Confirm(hidYesterdayFlg)の結果を元に「targetDate」を変更

            // 現在の部署が店舗に存在するかの確認
            $existsBusho = $dao->selectExistsBushoInTenpo($request["hidKigyoCode"]
                , $request["hidTenpoCode"]
                , $displayData["bushoCode"]
            );

            // カウント実績の存在を確認
            $existsCount = $dao->selectExistsCountDetail($realEmployeeCode, $request["targetDate"]);

            $this->logger->info('Tbf230Controller->getTimeRecorderDisplayJsonData：help10715：($existsBusho, hidBushoCode, hidChangeBushoCode, bushoCode) '
                . '[企業CD:' . $request["hidKigyoCode"] . ', 社員CD:' . $request["hidEmployeeCode"] . '] '
                . $existsBusho . ', '
                . $request['hidBushoCode'] . ', '
                . $request['hidChangeBushoCode'] . ', '
                . $displayData["bushoCode"]);

        } catch (AspitNoRecordException $e) {
            $errorInfo["errorType"] = "1";
            $errorInfo["message"] = $this->getMessage(CODE_NO_RECORD);
        } catch (AspitException $e) {
            // error
            $errorInfo["errorType"] = $e->isSystemRetryPossible() ? "1" : "2";
            $errorInfo["message"] = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR);
            $this->logger->error('Tbf230Controller->getTimeRecorderDisplayJsonData：dao->selectTimeRecorderDisplayData：' . $e);
            $this->logger->error('Tbf230Controller->getTimeRecorderDisplayJsonData：$request：' . print_r($request, true));
        }

        //返却形式をJSON指定
        /** @noinspection PhpDeprecationInspection 動作検証が厳しいため、ひとまず非推奨の警告を抑止 */
        $this->response->type('json');

        //結果返却
        $this->set(compact('displayData', 'request', 'errorInfo', 'existsBusho', 'now', 'kintaiMasterData', 'existsCount'));
    }

    /**
     * 部署選択レイヤ表示処理
     *
     * URL:/ASPIT_BASE/food/kintai/tbf230/loadView03 で呼ばれる。
     */
    public function loadView03()
    {
        $this->logger->operation('部署選択レイヤ表示');
        $this->logger->debug('Tbf230Controller->loadView03：部署選択レイヤ表示処理');

        //Dao
        $dao = new Tbf230Dao($this);
        $bushoMasterDao = new SelectboxBushoDao($this);
        $request = $this->request->getData();

        $resultCode = "0";
        $resultMessage = "";

        // レイヤタイトルの文言設定
        $layerTitle = "移動先の部署を選択してください";
        if ($request["hidBushoChangeKubun"] === self::BUSHO_CHANGE_FORCE) {
            $layerTitle = "勤務する部署を選択してください";
        }

        $bushoList = [];
        try {
            // 打刻区分の取得
            $dakokuKubunList = $dao->getDakokuKubun();

            // 部署一覧の取得
            $bushoList = $bushoMasterDao->selectList([
                "fcmode"     => $this->getFCMode(),
                'tenpoKubun' => TenpoKubun::ALL,
                'baseDate'   => $this->getBaseDate(),
                'kigyoCode'  => $request["hidKigyoCode"],
                'tenpoCode'  => $request["hidTenpoCode"],
            ]);
        } catch (AspitException $e) {
            // error
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $this->logger->error('Tbf230Controller->loadView03：dao->selectBushoList：' . $e);
        }

        //View変数の初期化
        $this->set(compact('bushoList', 'dakokuKubunList', 'resultCode', 'resultMessage', 'request', 'layerTitle'));
    }

    /**
     * パスワード変更レイヤ表示前チェック結果取得
     */
    public function getBeforeLoadView04()
    {
        $this->logger->operation('パスワード変更レイヤ表示前チェック結果取得');
        $this->logger->debug('Tbf230Controller->getBeforeLoadView04：パスワード変更レイヤ表示前チェック結果取得処理');

        //Dao
        $dao = new Tbf230Dao($this);
        $request = $this->request->getData();

        $errorInfo = ["isError" => "0", "message" => ""];
        $changePasswordKubun = $request["hidChangePasswordKubun"];
        $kigyoCode = $request["hidKigyoCode"];
        $tenpoCode = $request["hidTenpoCode"];
        $employeeCode = $request["inputEmployeeCode"];

        // 打刻日付判定
        if ($request["hidYesterdayFlg"] === "1") {
            $today = $request["hidYesterday"];
        } else {
            $today = $request["hidToday"];
        } //TODO:従業員を選択したあとの処理なので、Confirm(hidYesterdayFlg)の結果を元に「$today」を変更

        // 変更前パスワードチェック
        try {
            if ($changePasswordKubun === TimeRecorderDao::CHANGE_PASSWORD_EMPLOYEE) {
                $password = $request["inputEmployeePassword"];
                $realEmployeeCode = $dao->selectRealEmployeeCode($kigyoCode, $employeeCode);

                // 従業員パスワード変更
                $isExistEmployee = $dao->isExistEmployee($kigyoCode, $tenpoCode, $realEmployeeCode, $today);
                if (!$isExistEmployee) {
                    $errorInfo["isError"] = "1";
                    $errorInfo["message"] = $this->getMessage(CODE_NO_RECORD);
                    $this->logger->error('Tbf230Controller->getBeforeLoadView04：' . $errorInfo["message"]);
                }

                $isValidPassword = $dao->isValidEmployeePassword($kigyoCode, $realEmployeeCode, $password);
                if (!$isValidPassword) {
                    $errorInfo["isError"] = "1";
                    $errorInfo["message"] = "従業員のパスワードが違います";
                    $this->logger->error('Tbf230Controller->getBeforeLoadView04：' . $errorInfo["message"]);
                }

            } else {
                // GPSパスワード変更
                $password = $request["inputGpsPassword"];
                $isValidPassword = $dao->isValidGpsPassword($kigyoCode, $tenpoCode, $password);
                if (!$isValidPassword) {
                    $errorInfo["isError"] = "1";
                    $errorInfo["message"] = "GPSのパスワードが違います";
                    $this->logger->error('Tbf230Controller->getBeforeLoadView04：' . $errorInfo["message"]);
                }
            }
        } catch (AspitException $e) {
            // error
            $errorInfo["isError"] = "1";
            $errorInfo["message"] = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR);
            $this->logger->error('Tbf230Controller->getBeforeLoadView04：' . $e);
        }

        //View変数の初期化
        $this->set(compact('errorInfo'));

    }

    /**
     * パスワード変更レイヤ表示
     */
    public function loadView04()
    {
        $this->logger->operation('パスワード変更レイヤ表示');
        $this->logger->debug('Tbf230Controller->loadView04：パスワード変更レイヤ表示処理');

        //View変数の初期化
        $request = $this->request->getData();
        $this->set(compact('request'));
    }

    /**
     * パスワード変更処理
     */
    public function updatePassword()
    {
        $this->logger->operation('パスワード変更');
        $this->logger->debug('Tbf230Controller->updatePassword：パスワード変更処理');

        //Dao
        $dao = new Tbf230Dao($this);
        $request = $this->request->getData();

        $errorInfo = ["errorType" => "0", "message" => ""];
        $resultMessage = "";

        try {
            // パスワード変更処理
            if ($request["hidView04ChangePasswordKubun"] === TimeRecorderDao::CHANGE_PASSWORD_EMPLOYEE) {
                $realEmployeeCode = $dao->selectRealEmployeeCode($request["hidView04KigyoCode"], $request["hidView04EmployeeCode"]);
            } else {
                $realEmployeeCode = "";
            }
            $this->transaction(function () use ($dao, $request, $realEmployeeCode) {
                return $dao->updatePassword($request, $realEmployeeCode);
            }, $dao->getConnectionNo());

            $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);

        } catch (AspitNoRecordException $e) {
            $errorInfo["errorType"] = "1";
            $errorInfo["message"] = $this->getMessage(CODE_NO_RECORD);
            $this->logger->error('Tbf230Controller->updatePassword：' . $e);
        } catch (AspitException $e) {
            // error
            $errorInfo["errorType"] = $e->isSystemRetryPossible() ? "1" : "2";
            $errorInfo["message"] = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR);
            $this->logger->error('Tbf230Controller->updatePassword：' . $e);
        }

        //View変数の初期化
        $this->set(compact('request', 'resultMessage', 'errorInfo'));
    }

    /**
     * GPS許可範囲設定レイヤ表示
     */
    public function loadView05()
    {
        $this->logger->operation('GPS許可範囲設定レイヤ表示');
        $this->logger->debug('Tbf230Controller->loadView05：GPS許可範囲設定レイヤ表示処理');

        //View変数の初期化
        $request = $this->request->getData();
        $dao = new Tbf230Dao($this);

        //マスタ取得
        $gps = $dao->selectGpsMasterData($request['hidKigyoCode'], $request['hidTenpoCode'], false);
        if ($gps['緯度'] === 0) {
            $gps['緯度'] = '';
        }
        if ($gps['経度'] === 0) {
            $gps['経度'] = '';
        }

        // GPSの値の調整
        $request = $request
            + ["labelGpsMasterLatitude"     => $dao->convertGpsString($gps['緯度'])
                , "labelGpsMasterLongitude" => $dao->convertGpsString($gps['経度'])
                , "labelGpsLatitude"        => $dao->convertGpsString($request['hidGpsLatitude'])
                , "labelGpsLongitude"       => $dao->convertGpsString($request['hidGpsLongitude'])
                , "inputGpsMasterRange"     => $gps['使用許可範囲']
            ];

        $this->set(compact('request'));
    }

    /**
     * GPS変更処理
     */
    public function updateGps()
    {
        $this->logger->operation('GPS変更');
        $this->logger->debug('Tbf230Controller->updatePGps：GPS変更処理');

        //Dao
        $dao = new Tbf230Dao($this);
        $request = $this->request->getData();

        $errorInfo = ["errorType" => "0", "message" => ""];
        $kigyoCode = $request["hidView05KigyoCode"];
        $tenpoCode = $request["hidView05TenpoCode"];
        $latitude = $request["hidView05GpsLatitude"];
        $longitude = $request["hidView05GpsLongitude"];
        $range = $request["inputAllowAreaRange"];
        $password = $request["inputGpsPassword"];
        $action = $request["hidView05ActionMode"];
        $resultMessage = "";

        try {
            $isValidPassword = $dao->isValidGpsPassword($kigyoCode, $tenpoCode, $password);
            if (!$isValidPassword) {
                $errorInfo["errorType"] = "1";
                $errorInfo["message"] = "パスワードが違います";
                $this->logger->error('Tbf230Controller->updateGps：' . $errorInfo["message"]);
            } else {
                if ($action === self::ACTION_UPDATE) {
                    // 入力内容で更新
                    $dao->saveGpsMasterData(
                        $kigyoCode
                        , $tenpoCode
                        , $latitude
                        , $longitude
                        , $range
                        , $password
                    );
                } else {
                    // 削除
                    $dao->deleteGpsMasterData($kigyoCode, $tenpoCode);
                }

                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            }
        } catch (AspitDatabaseException $e) {
            // error
            $errorInfo["errorType"] = $e->isSystemRetryPossible() ? "1" : "2";
            $errorInfo["message"] = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR);
            $this->logger->error('Tbf230Controller->updateGps：' . $e);
        }

        //View変数の初期化
        $this->set(compact('request', 'resultMessage', 'errorInfo'));
    }

    /**
     * B_WEBﾀｲﾑﾚｺｰﾀﾞｰﾛｸﾞｲﾝ情報2018を履歴へ移す
     * ログオフ前処理
     */
    public function insertTimeRecorderLogonHistory()
    {
        $this->logger->operation('ログオフ前処理');
        $this->logger->debug('Tbf230Controller->insertTimeRecorderLogonHistory：ログオフ前処理');

        //Dao
        $dao = new Tbf230Dao($this);
        $errorInfo = ["errorType" => "0", "message" => ""];

        try {
            $cookieId = $this->Cookie->read('CookieTimeRecorderId');

            $dao->insertTimeRecorderLoginHistory($cookieId, true);

        } catch (AspitDatabaseException $e) {
            // error
            $errorInfo["errorType"] = $e->isSystemRetryPossible() ? "1" : "2";
            $errorInfo["message"] = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR);
            $this->logger->error('Tbf230Controller->updateGps：' . $e);
        }

        //View変数の初期化
        $this->set(compact('errorInfo'));
    }

    /**
     * タイムレコーダーメッセージJSONデータ取得
     */
    public function getTimeRecorderMessageJsonData()
    {
        $this->logger->operation('タイムレコーダーメッセージJSONデータ取得');
        $this->logger->debug('Tbf230Controller->getTimeRecorderMessageJsonData：タイムレコーダーメッセージJSONデータ取得');

        //Dao
        $dao = new Tbf230Dao($this);
        $request = $this->request->getData();
        $errorInfo = ["errorType" => "0", "message" => ""];

        // タイムレコーダー情報取得
        $list = [];
        try {
            $list = $dao->selectTimeRecorderMessageList($request["hidKigyoCode"], $request["hidTenpoCode"]);
        } catch (AspitException $e) {
            // error
            $errorInfo["errorType"] = $e->isSystemRetryPossible() ? "1" : "2";
            $errorInfo["message"] = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR);
            $this->logger->error('Tbf230Controller->getTimeRecorderMessageJsonData：dao->selectTimeRecorderMessageList：' . $e);
        }

        //返却形式をJSON指定
        /** @noinspection PhpDeprecationInspection 動作検証が厳しいため、ひとまず非推奨の警告を抑止 */
        $this->response->type('json');

        //結果返却
        $this->set(compact('list', 'request', 'errorInfo'));
    }

    /**
     * カウント情報JSONデータ取得
     *  URL:/ASPIT_BASE/food/kintai/tbf230/getCountDetail で呼ばれる。
     */
    public function getCountDetail()
    {
        $this->logger->operation('カウント情報取得');
        $this->logger->debug('Tbf230Controller->getCountDetail：カウント情報取得');

        //DAO
        $dao = new Tbf230Dao($this);
        $request = $this->request->getData();
        $countData = [];
        try {
            // カウント情報取得
            $countData = $dao->selectCountDetail($request["hidEmployeeCode"],
                $request["hidYesterdayFlg"] === "1" ? $request["hidYesterday"] : $request["hidToday"]);

        } catch (AspitDatabaseException $e) {
            // error
            $this->logger->error('Tbf230Controller->getCountDetail：dao->selectCountDetail：' . $e);
        }

        //結果返却
        $this->set(compact('countData'));
    }


    //region 顔登録関連

    /**
     * 「顔登録（パスワード入力・パスワード変更）」レイヤ表示
     *
     * URL:/ASPIT_BASE/food/kintai/tbf230/load-view06-layer で呼ばれる。
     */
    public function loadView06Layer()
    {
        $this->logger->operation('顔登録（パスワード入力・パスワード変更）レイヤ表示');
        $this->logger->debug('Tbf230Controller->loadView06Layer：顔登録（パスワード入力・パスワード変更）レイヤ表示処理');

        $dao = new JomonApiDao($this);
        $aspitSession = $this->getAspitSession();

        try {
            $isInput = $dao->selectMJomonPassword($aspitSession->workComCode(), $aspitSession->workBrcCode()) > '';
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tbf230Controller->loadView06Layer', $e);
            $isInput = false;
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //View変数の初期化
        $this->set(compact('isInput', 'resultCode', 'resultMessage'));
    }

    /**
     * 「顔登録（パスワード入力）」レイヤの静紋パスワード検証処理
     *
     * URL:/ASPIT_BASE/food/kintai/tbf230/get-validate-jomon-password で呼ばれる。
     */
    public function getValidateJomonPassword()
    {
        $this->logger->operation('静紋パスワード検証');
        $this->logger->debug('Tbf230Controller->getValidateJomonPassword：静紋パスワード検証処理' . var_export($this->request->getData(), TRUE));

        $dao = new JomonApiDao($this);
        $aspitSession = $this->getAspitSession();

        try {
            $password = $this->request->getData('password');
            if ($dao->selectMJomonPassword($aspitSession->workComCode(), $aspitSession->workBrcCode()) === $password) {
                $resultCode = CODE_SUCCESSFUL;
            } else {
                $resultCode = CODE_DB_ERROR;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tbf230Controller->getValidateJomonPassword', $e);
            $resultCode = CODE_DB_ERROR;
        }

        //View変数の初期化
        $this->set(compact('resultCode'));
    }

    /**
     * 「顔登録（パスワード変更）」レイヤの静紋パスワード更新処理
     *
     * URL:/ASPIT_BASE/food/kintai/tbf230/update-jomon-password で呼ばれる。
     */
    public function updateJomonPassword()
    {
        $this->logger->operation('静紋パスワード更新');
        $this->logger->debug('Tbf230Controller->updateJomonPassword：静紋パスワード更新処理' . var_export($this->request->getData(), TRUE));

        $dao = new JomonApiDao($this);
        $aspitSession = $this->getAspitSession();

        try {
            $password = $this->request->getData('newPassword');
            $this->transaction(function () use ($dao, $aspitSession, $password) {
                $kigyoCode = $aspitSession->workComCode();
                $tenpoCode = $aspitSession->workBrcCode();
                $request = ['KigyoCode' => $kigyoCode, 'JomonCode' => $password, 'UserId' => $aspitSession->logonUserId()];
                $updateDate = date_create()->format(DateTimeUtility::DATE_TIME);
                $dao->deleteMJomonPassword($kigyoCode, $tenpoCode);
                $dao->insertMJomonPassword($request, $tenpoCode, $updateDate);
            });
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
        } catch (AspitException $e) {
            $this->logger->error('Tbf230Controller->updateJomonPassword', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //View変数の初期化
        $this->set(compact('resultCode', 'resultMessage'));
    }


    /**
     * 顔登録レイヤ表示
     *
     * URL:/ASPIT_BASE/food/kintai/tbf230/load-view07-layer で呼ばれる。
     */
    public function loadView07Layer()
    {
        $this->logger->operation('顔登録レイヤ表示');
        $this->logger->debug('Tbf230Controller->loadView07Layer：顔登録レイヤ表示処理');
    }

    /**
     * 従業員検索
     *
     * URL:/ASPIT_BASE/food/kintai/tbf230/get-search-employee で呼ばれる。
     */
    public function getSearchEmployee()
    {
        $this->logger->operation('従業員検索');
        $this->logger->debug('Tbf230Controller->getSearchEmployee：従業員検索処理' . var_export($this->request->getData(), TRUE));

        $dao = new Tbf230Dao($this);
        $aspitSession = $this->getAspitSession();

        try {
            //まず従業員検索
            $kigyoCode = $aspitSession->workComCode();
            $employee = $dao->selectEmployee($kigyoCode, '', $this->request->getData('displayShainCode'));
            $maxNumberOfPattern = $dao->selectMaxNumberOfPattern($kigyoCode);
            $result = [
                'resultCode'         => CODE_SUCCESSFUL,
                'kigyoCode'          => $employee['企業CD'],
                'shainCode'          => $employee['社員CD'],
                'shainName'          => $employee['氏名'],
                'displayShainCode'   => $employee['表示用社員CD'],
                'maxNumberOfPattern' => $maxNumberOfPattern,
            ];
        } catch (AspitNoRecordException $e) {
            $result = ['resultCode' => CODE_NO_RECORD, 'resultMessage' => $e->getMessage()];
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tbf230Controller->getSearchEmployee', $e);
            $result = ['resultCode' => CODE_DB_ERROR, 'resultMessage' => $e->getMessage()];
        }

        //View変数の初期化
        $this->set($result);
    }


    /**
     * 顔撮影レイヤ表示
     *
     * URL:/ASPIT_BASE/food/kintai/tbf230/load-view08-layer で呼ばれる。
     */
    public function loadView08Layer()
    {
        $this->logger->operation('顔撮影レイヤ表示');
        $requestData = $this->request->getData();
        $this->logger->debug('Tbf230Controller->loadView08Layer：顔撮影レイヤ表示処理' . var_export($requestData, TRUE));
        //View変数の初期化
        $this->set($requestData);
    }


    /**
     * 顔認証レイヤ表示
     *
     * URL:/ASPIT_BASE/food/kintai/tbf230/load-view09-layer で呼ばれる。
     */
    public function loadView09Layer()
    {
        $this->logger->operation('顔撮影レイヤ表示');
        $requestData = $this->request->getData() + ['hidEmployeeCode' => '', 'inputEmployeeCode' => ''];
        $this->logger->debug('Tbf230Controller->loadView09Layer：顔撮影レイヤ表示処理：' . $requestData["hidEmployeeCode"] . '：' . $requestData["inputEmployeeCode"]);

        $dao = new Tbf230Dao($this);
        $kigyoCode = $this->getWorkComCode();
        $shainCode = 0;
        $shainName = '';

        // 社員CD取得
        try {
            $employee = $dao->selectEmployee($kigyoCode, $requestData["hidEmployeeCode"], $requestData["inputEmployeeCode"]);
            $shainCode = $employee["社員CD"];
            $shainName = $employee["氏名"];
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }
        //View変数の初期化
        $this->set(compact('kigyoCode', 'shainCode', 'shainName', 'resultCode', 'resultMessage'));
    }

    /**
     * タイムスタンプ取得
     *
     * URL:/ASPIT_BASE/food/kintai/tbf230/get-timestamp で呼ばれる。
     */
    public function getTimestamp()
    {
        $this->logger->operation('タイムスタンプ取得');
        $this->logger->debug('Tbf230Controller->getTimestamp：タイムスタンプ取得');
        $timeStamp = date_create()->getTimestamp();
        //View変数の初期化
        $this->set(compact('timeStamp'));
    }
    //endregion

    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event): ?Response
    {
        //BaseAspitFoodController.phpの処理を呼ぶ
        return parent::beforeRender($event);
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
     * @throws AspitException DBエラー発生時
     * @see BaseAspitFoodController
     */
    public function getBaseDate(): string
    {
        if ($this->baseDate === NULL) {
            //・決算日・月度フラグから起点日取得
            $dao = new MKigyoDao($this);
            $this->baseDate = $dao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());
        }
        return $this->baseDate;
    }
    //endregion
}
