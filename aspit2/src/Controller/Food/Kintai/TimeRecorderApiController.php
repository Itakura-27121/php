<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai;

//インポート
use App\Common\Dao\Food\Kintai\KintaiMasterDao;
use App\Common\Dao\Food\Kintai\TimeRecorderDao;
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Food\Kintai\DakokuKubun;
use App\Common\Enum\Food\Kintai\KintaiCommonResultCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\Food\AspitNoDakokuException;
use App\Common\Item\Food\Kintai\PersonalCostCriteria;
use App\Common\Utility\DateTimeUtility;
use App\Common\Utility\StringUtility;
use App\Controller\Food\Kintai\Dao\Tbf230Dao;
use App\Controller\Food\Kintai\Dao\TimeRecorderApiDao;
use Cake\Core\Configure;
use Cake\Event\Event;

/**
 * ローカルﾀｲﾑﾚｺｰﾀﾞｰ用API（打刻処理）コントローラー。
 *
 * Rev 25.3.5で、親クラスをBaseDakokuControllerに変更。
 *
 * URL:/ASPIT_BASE/food/Kintai/timeRecorderApi/ と対応
 *
 * @category Controller
 * @version  Rev 18.7.23 No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 益田
 * @version  Rev 19.3.11 No.17_089 勤怠大改修PJ_3次（s-682） タイムレコーダーメッセージ追加 by 益田
 * @version  Rev 19.11.7 【保守対応】新部署CD対応およびXML読み込みエラー対応 by 吉村み
 * @version  Rev 20.5.28 【保守対応】【新勤怠】タイムレコーダー(静脈使用)にて打刻履歴が反映されていない(help-4696) by 松尾
 * @version  Rev 21.1.27  【保守対応】No.225 タイムレコーダーが起動しない by 松尾
 * @version  Rev 21.3.26  No.200 静脈打刻のセキュリティ強化（s-1079） No.225の対応内容に不足があったため追加対応 by 松尾
 * @version  Rev 22.6.30  V2A9-196 (株)トリプルアイズ顔認証システム連携機能追加 by 吉村
 * @version  Rev 22.10.5  【保守対応】V2A9-440 7/12に打刻したのに7/11に実績が出来ている件（help-8262） by 松尾
 * @version  Rev 24.1.16 V2A9-855 タイムレコーダーの複数打刻制御の件（s-1262） by 吉田
 * @version  Rev 24.3.10 V2A9-855 タイムレコーダーの複数打刻制御の件（s-1262） pacageid200番台対応 5641、2250304企業は更新時L_タイムレコーダー打刻管理に参照更新しない by tamura
 * @version  Rev 24.3.11 V2A9-855 タイムレコーダーの複数打刻制御の件（s-1262） 古いプログラムの状態で打刻すると二重打刻チェックで弾かれる現象に対応(acageid200番台対応 5641、2250304企業についての処理を吸収) by 吉田
 * @version  Rev 24.5.8   V2A9-431 カウント機能のタイムレコーダー表示について by 鈴木隆士
 * @version  Rev 24.7.29  【保守対応】V2A9-1030 タイムレコーダー打刻処理の改修の件（s-1321）・help-11995 【少し急ぎ】退勤打刻反映チェック by 吉村
 * @version  Rev 24.7.29  V2A9-855 タイムレコーダーの複数打刻制御の件（s-1262） 打刻中断時にログ出力するよう修正 by 横尾
 * @version  Rev 24.8.8   V2A9-1102 勤怠共通tmpテーブル作成時リトライ処理見直し by 松本
 * @version  Rev 24.8.26  V2A9-1021 バッチ起動連携時のリトライ処理追加（s-1317） by 松本
 * @version  Rev 25.3.5   V2A9-1094 勤怠打刻の反映処理改修の件（s-1357） by 吉村
 */
class TimeRecorderApiController extends BaseDakokuController
{
    /** 画面Revision。 */
    const REVISION = '25.3.5.0317'; //TODO: 製造完了時に25.3.5にする予定

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = "";

    /** @var string 制限ログオンキー */
    protected $_restrictedLogonKey = 'timeRecorderId';

    /**
     * 共通で呼び出される初期処理
     */
    public function initialize()
    {
        //Aspit業務基盤コントローラーの初期処理を呼ぶ
        parent::initialize();
        //画面Revisionの設定
        $this->revision = self::REVISION;
        //画面利用可否チェック無効
        $this->AspitAuth->disableAuthorizeValidator();
        $this->AspitAuth->disableLogonValidator();
        $this->setRestrictedLogonKey($this->_restrictedLogonKey);
    }

    /**
     * ComponentのbeforeFilter()の後、Componentのstartup()の前に呼ばれる処理。
     *
     * アクションが存在しない場合でも呼ばれる。
     *
     * @param Event $event イベントオブジェクト
     * @return null
     * @throws AspitException DBエラー発生時
     */
    public function beforeFilter(Event $event)
    {
        //・DB接続（勤怠DB接続）
        $this->connectDatabase(ConnectionNo::STANDARD);
        $this->connectDatabase(ConnectionNo::KINTAI);

        return null;
    }

    /**
     * XML出力
     *
     * @param array  $data         出力用データ配列
     * @param string $keyName      出力データキー
     * @param string $resultCode   結果コード
     * @param string $resultDetail 結果文言
     */
    private function _responseXml(array $data, string $keyName, string $resultCode, string $resultDetail = "")
    {
        //XMLで返却する
        $this->viewBuilder()->setClassName('Xml');
        $this->set([
            'Code'       => $resultCode,
            'Detail'     => $resultDetail,
            $keyName     => $data,
            'ServerTime' => date_create()->format("Y/m/d H:i:s"),
            '_serialize' => ['Code', 'Detail', $keyName, 'ServerTime'],
            '_rootNode'  => 'Result'
        ]);
    }

    /**
     * 初期設定取得
     *
     * URL:/ASPIT_BASE/food/Kintai/timeRecorderApi/index で呼ばれる
     */
    public function index()
    {
        $this->logger->debug('TimeRecorderApiController->index：初期設定取得');

        $dao = new TimeRecorderApiDao($this);
        $request = $this->request->getData();
        $result = [];
        $resultCode = "0";

        // 自動ログオンの場合はAuthComponentでチェックされているので無条件OK
        if ($request["RequestCode"] !== "0") {
            // ユーザーログオン
            $result = $dao->getUserLogonAspitConfigResultXml();
        }

        //最大リトライ回数を設定
        $retryMaxCount = Configure::read('Aspit.inner.retry.kickExeKintai2Batch.maxCount');
        $result['RetryMaxCount'] = in_array($retryMaxCount, range(0, 10), true) ? $retryMaxCount : 3;

        //XMLで返却する
        $this->_responseXml($result, 'AspitConfig', $resultCode);
    }

    /**
     * M_企業取得
     *
     * URL:/ASPIT_BASE/food/Kintai/timeRecorderApi/getKigyoMaster で呼ばれる
     */
    public function getKigyoMaster()
    {
        $this->logger->debug('TimeRecorderApiController->getKigyoMaster：M_企業取得');

        $dao = new TimeRecorderApiDao($this);
        $request = $this->request->getData();
        $result = [];
        $resultCode = "0";
        $resultDetail = "";

        try {
            $result = $dao->getKigyoMasterXml($request["KigyoCode"]);
        } catch (AspitNoRecordException $e) {
            $resultDetail = $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, "企業");
            $resultCode = "99";
        } catch (AspitException $e) {
            $this->logger->error('TimeRecorderApiController->getKigyoMaster：エラー ：' . $e);
            $resultCode = "99";
            echo $e;
        } finally {
            //XMLで返却する
            $this->_responseXml($result, 'MKigyo', $resultCode, $resultDetail);
        }
    }

    /**
     * M_店舗取得
     *
     * URL:/ASPIT_BASE/food/Kintai/timeRecorderApi/getTenpoMaster で呼ばれる
     */
    public function getTenpoMaster()
    {
        $this->logger->debug('TimeRecorderApiController->getTenpoMaster：M_店舗取得');

        $dao = new TimeRecorderApiDao($this);
        $request = $this->request->getData();
        $result = [];
        $resultCode = "0";
        $resultDetail = "";

        try {
            $result = $dao->getTenpoMasterXml($request["KigyoCode"], $request["TenpoCode"]);
        } catch (AspitNoRecordException $e) {
            $resultDetail = $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, "店舗");
            $resultCode = "99";
        } catch (AspitException $e) {
            $this->logger->error('TimeRecorderApiController->getTenpoMaster：エラー ：' . $e);
            $resultCode = "99";
            echo $e;
        } finally {
            //XMLで返却する
            $this->_responseXml($result, 'MTenpo', $resultCode, $resultDetail);
        }
    }

    /**
     * M_部署取得
     *
     * URL:/ASPIT_BASE/food/Kintai/timeRecorderApi/getBushoMaster で呼ばれる
     */
    public function getBushoMaster()
    {
        $this->logger->debug('TimeRecorderApiController->getBushoMaster：M_部署取得');

        $dao = new TimeRecorderApiDao($this);
        $request = $this->request->getData();
        $result = [];
        $resultCode = "0";
        $resultDetail = "";

        try {
            $result = $dao->getBushoMasterXml($request["KigyoCode"], $request["TenpoCode"]);
        } catch (AspitNoRecordException $e) {
            $resultDetail = $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, "部署");
            $resultCode = "99";
        } catch (AspitException $e) {
            $this->logger->error('TimeRecorderApiController->getBushoMaster：エラー ：' . $e);
            $resultCode = "99";
            echo $e;
        } finally {
            //XMLで返却する
            $this->_responseXml($result, 'List', $resultCode, $resultDetail);
        }
    }

    /**
     * TMP_店舗別勤怠基本取得
     *
     * URL:/ASPIT_BASE/food/Kintai/timeRecorderApi/getTMPKintaiMasterByTenpo で呼ばれる
     */
    public function getTMPKintaiMasterByTenpo()
    {
        $this->logger->debug('TimeRecorderApiController->getTMPKintaiMasterByTenpo：TMP_店舗別勤怠基本取得');

        $request = $this->request->getData();
        $result = [];
        $resultCode = "0";
        $resultDetail = "";

        try {
            $kintaiMasterDao = new KintaiMasterDao($this);
            $timeRecorderDao = new TimeRecorderDao($this);
            // DaoでAspitIDを利用するため制限ログオンキーをセットする（ローカルﾀｲﾑﾚｺｰﾀﾞｰ限定）
            $kintaiMasterDao->setRestrictedLogonKey($this->_restrictedLogonKey);

            // 勤怠基本マスタ存在確認
            if ($kintaiMasterDao->selectExistKintaiMaster($request["KigyoCode"]) === false) {
                $resultDetail = $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, "勤怠基本");
                $resultCode = "99";
            } else {
                // 勤怠基本データ生成処理（応援、店舗移動を加味して企業内のすべての店舗を対象とする）
                $tenpoCodeList = $timeRecorderDao->selectTenpoCodeList($request["KigyoCode"], $this->getBaseDate());
                $kintaiMasterDao->selectTmpKintaiMaster($request["KigyoCode"], $tenpoCodeList);
                $data = $timeRecorderDao->selectKintaiMasterData($request["KigyoCode"], $request["TenpoCode"]);

                $result = [
                    'KigyoCode'              => $request["KigyoCode"],
                    'TenpoCode'              => $request["TenpoCode"],
                    'SwitchTime'             => $data["日付切替時刻"],
                    'SwitchKubun'            => $data["日付切替区分"],
                    'RestDakokuKubun'        => $data["休憩打刻区分"],
                    'RestButtonDisplayKubun' => $data["休憩ﾎﾞﾀﾝ表示区分"],
                    'RestConfigTime1'        => $data["休憩設定時間1"],
                    'RestConfigTime2'        => $data["休憩設定時間2"],
                    'CountName1'             => StringUtility::makeStringForXml($data["ｶｳﾝﾄ1名称"]),
                    'CountName2'             => StringUtility::makeStringForXml($data["ｶｳﾝﾄ2名称"]),
                    'CountName3'             => StringUtility::makeStringForXml($data["ｶｳﾝﾄ3名称"]),
                    'CountUseNum'            => $data["カウント使用数"],
                    'DakokuRoundKubun'       => $data["打刻まるめ区分"],
                    'JomonMaxRecordCount'    => $data["静紋最大登録数"],
                ];
            }

        } catch (AspitNoRecordException $e) {
            $resultDetail = $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, "勤怠基本");
            $resultCode = "99";
        } catch (AspitException $e) {
            $this->logger->error('TimeRecorderApiController->getTMPKintaiMasterByTenpo：エラー ：' . $e);
            $resultCode = "99";
            echo $e;
        } finally {
            //XMLで返却する
            $this->_responseXml($result, 'TMPKintaiMasterByTenpo', $resultCode, $resultDetail);
        }

    }

    /**
     * M_ﾀｲﾑﾚｺｰﾀﾞｰ取得
     *
     * URL:/ASPIT_BASE/food/Kintai/timeRecorderApi/getMTimeRecorder で呼ばれる
     */
    public function getMTimeRecorder()
    {

        $this->logger->debug('TimeRecorderApiController->getMTimeRecorder：M_ﾀｲﾑﾚｺｰﾀﾞｰ取得');

        $Tbf230dao = new Tbf230Dao($this);
        $request = $this->request->getData();
        $result = [];
        $resultCode = "0";
        $resultDetail = "";

        try {
            $data = $Tbf230dao->selectTimeRecorderData($request["KigyoCode"], $request["TenpoCode"]);
            $result = [
                'KigyoCode'                  => $request["KigyoCode"],
                'TenpoCode'                  => $request["TenpoCode"],
                'EmployeeDisplayKubun'       => $data["従業員表示区分"],
                'PersonalAuthMethodFlg'      => $data["個人認証方式ﾌﾗｸﾞ"],
                'StoreInButtonName'          => StringUtility::makeStringForXml($data["入店ﾎﾞﾀﾝ名称"]),
                'StoreOutButtonName'         => StringUtility::makeStringForXml($data["退店ﾎﾞﾀﾝ名称"]),
                'StoreInButtonDisplayKubun'  => $data["入店ﾎﾞﾀﾝ表示区分"],
                'StoreOutButtonDisplayKubun' => $data["退店ﾎﾞﾀﾝ表示区分"],
                'Count1ButtonDisplayKubun'   => $data["ｶｳﾝﾄ1表示区分"],
                'Count2ButtonDisplayKubun'   => $data["ｶｳﾝﾄ2表示区分"],
                'Count3ButtonDisplayKubun'   => $data["ｶｳﾝﾄ3表示区分"],
                'UseMode'                    => $data["利用ﾓｰﾄﾞ区分"],
                'BushoMoveKubun'             => $data["部署移動区分"],
                'KintaiListOutputKubun'      => $data["勤怠一覧出力区分"],
            ];
        } catch (AspitNoRecordException $e) {
            $resultDetail = $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, "タイムレコーダー");
            $resultCode = "99";
        } catch (AspitException $e) {
            $this->logger->error('TimeRecorderApiController->getMTimeRecorder：エラー ：' . $e);
            $resultCode = "99";
            echo $e;
        } finally {
            //XMLで返却する
            $this->_responseXml($result, 'MTimeRecorder', $resultCode, $resultDetail);
        }
    }

    /**
     * タイムレコーダーメッセージマスタ取得
     *
     * URL:/ASPIT_BASE/food/Kintai/timeRecorderApi/getTimeRecorderMessageMaster で呼ばれる
     */
    public function getTimeRecorderMessageMaster()
    {
        $this->logger->debug('TimeRecorderApiController->getTimeRecorderMessageMaster：タイムレコーダーメッセージマスタ取得');

        $timeRecorderDao = new TimeRecorderDao($this);
        $dao = new TimeRecorderApiDao($this);
        $request = $this->request->getData();
        $result = [];
        $resultCode = "0";
        $resultDetail = "";

        try {
            $list = $timeRecorderDao->selectTimeRecorderMessageList($request["KigyoCode"], $request["TenpoCode"], true);
            $result = $dao->getTimeRecorderMessageMasterXml($list);
        } catch (AspitException $e) {
            $this->logger->error('TimeRecorderApiController->getTimeRecorderMessageMaster：エラー ：' . $e);
            $resultCode = "99";
            echo $e;
        } finally {
            //XMLで返却する
            $this->_responseXml($result, 'List', $resultCode, $resultDetail);
        }
    }

    /**
     * M_社員取得
     *
     * URL:/ASPIT_BASE/food/Kintai/timeRecorderApi/getEmployeeList で呼ばれる
     */
    public function getEmployeeList()
    {
        $this->logger->debug('TimeRecorderApiController->getEmployeeList：M_社員リスト取得');

        $dao = new TimeRecorderApiDao($this);
        $request = $this->request->getData();
        $result = [];
        $resultCode = "0";
        $resultDetail = "";

        try {
            $result = $dao->getEmployeeListXml($request["KigyoCode"], $request["TenpoCode"], $request["LastUpdateTime"]);
        } catch (AspitNoRecordException $e) {
            $resultDetail = $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, "従業員");
            $resultCode = "99";
        } catch (AspitException $e) {
            $this->logger->error('TimeRecorderApiController->getEmployeeList：エラー ：' . $e);
            $resultCode = "99";
            echo $e;
        } finally {
            //XMLで返却する
            $this->_responseXml($result, 'List', $resultCode, $resultDetail);
        }
    }

    /**
     * M_静紋取得
     *
     * URL:/ASPIT_BASE/food/Kintai/timeRecorderApi/getJomonMaster で呼ばれる
     */
    public function getJomonMaster()
    {
        $this->logger->debug('TimeRecorderApiController->getJomonMaster：M_静紋取得');

        $dao = new TimeRecorderApiDao($this);
        $request = $this->request->getData();
        $result = [];
        $resultCode = "0";
        try {
            $result = $dao->getJomonMasterXml($request["KigyoCode"], $request["TenpoCode"]);
        } catch (AspitException $e) {
            $this->logger->error('TimeRecorderApiController->getJomonMaster：エラー ：' . $e);
            $resultCode = "99";
            echo $e;
        } finally {
            //XMLで返却する
            $this->_responseXml($result, 'List', $resultCode);
        }
    }

    /**
     * B_ﾀｲﾑﾚｺｰﾀﾞｰ2018操作結果取得
     *
     * URL:/ASPIT_BASE/food/Kintai/timeRecorderApi/getBTimeRecorder2018ResultXml で呼ばれる
     */
    public function getBTimeRecorder2018ResultXml()
    {
        //TODO: 後日統合する
        if (Configure::read('Aspit.dakoku.new.logic')) {
            $this->getBTimeRecorder2018ResultXml_newLogic();
            return;
        }
        $this->logger->debug('TimeRecorderApiController->getBTimeRecorder2018ResultXml：B_ﾀｲﾑﾚｺｰﾀﾞｰ2018操作結果取得');

        $request = $this->request->getData() + ['RetryCount' => 0];
        $result = [];
        $resultCode = "0";

        try {
            // B_ﾀｲﾑﾚｺｰﾀﾞｰF2018(登録処理)
            if ($request["DakokuKubun"] === "99" || $request["KigyoCode"] === "0" || $request["TenpoCode"] === "0") {
                // エラーログ出力
                $this->logger->error('【打刻時刻】' . $request["DakokuDateTime"] . '【企業】' . $request["KigyoCode"] . '【店舗】' . $request["TenpoCode"] . '【内容】ローカルタイムレコーダーエラー：' . $request["ErrorMessage"]);
                $result = [
                    'UserID'       => $request["UserId"],
                    'ErrorMessage' => "",
                ];
            } else {
                // 打刻処理
                $dakokuResult = $this->_updateDakokuData($request);
                $result = [
                    'UserID'             => $request["UserId"],
                    'ErrorMessage'       => $dakokuResult['resultMessage'],
                    'CommandErrorExists' => $dakokuResult['commandErrorExists']
                ];
            }

        } catch (AspitException $e) {
            $this->logger->error('TimeRecorderApiController->getBTimeRecorder2018ResultXml：エラー ：' . $e);
            $resultCode = "99";
            echo $e;
        } finally {
            //XMLで返却する
            $this->_responseXml($result, 'BTimeRecorder2018', $resultCode);
        }

    }

    /**
     * TODO: 後日「getBTimeRecorder2018ResultXml()」と統合する
     * TODO: 統合の際、不要となる「_updateDakokuData()」「_getConvertDakokuRequestData()」を削除する
     */
    private function getBTimeRecorder2018ResultXml_newLogic()
    {
        $this->logger->operation('打刻処理');
        $this->logger->debug('TimeRecorderApiController->getBTimeRecorder2018ResultXml：打刻処理：' . var_export($this->request->getData(), TRUE));

        //Dao
        $dao = new Tbf230Dao($this);

        $request = $this->request->getData() + ['RetryCount' => 0, 'Step' => 0, 'RemainingRetry' => 0];

        try {
            // 打刻情報を共通処理用へコンバート
            $employeeCode = $dao->selectRealEmployeeCode($request["KigyoCode"], $request["DisplayEmployeeCode"]);
            $dakokuRequest = [
                'hidKigyoCode'                => $request['KigyoCode'],                 // 企業CD
                'hidTenpoCode'                => $request['InputTenpoCode'],            // 店舗CD
                'hidEmployeeCode'             => $employeeCode,                         // 社員CD
                'targetDate'                  => $request['Nengappi'],                  // 対象日付
                'hidDakokuKubun'              => $request['DakokuKubun'],               // 打刻区分
                'hidDakokuTime'               => $request['DakokuTime'],                // 打刻日時（yyyy/MM/dd HH:mm）
                'hidRoundTime'                => $request['RoundTime'],                 // まるめ時間（HH:mm）
                'hidBushoCode'                => $request['InputBushoCode'],            // 部署CD
                'hidChangeBushoCode'          => $request['ChangeBushoCode'],           // 変更部署CD
                'hidSwitchTime'               => $request['SwitchTime'],                // 日付切り替え時間
                'hidSwitchKubun'              => $request['SwitchKubun'],               // 休憩時間まるめ区分
                'hidUserId'                   => $request['UserId'],                    // ユーザID
                'isLocal'                     => true,                                  // ローカルタイムレコーダーの場合true
                'hidRestMinuteSumMinutes'     => $request['RestMinuteSumMinutes'],      // 休憩支援時間（n分）
                'hidCount1'                   => $request['Count1'],                    // カウント1
                'hidCount2'                   => $request['Count2'],                    // カウント2
                'hidCount3'                   => $request['Count3'],                    // カウント3
                'identificationId'            => $request['IdentificationId'],          // [L_認証時顔画像].[identification_id]
                'hidSelectedEmployeeDateTime' => $request['SelectedEmployeeDateTime'],  // 従業員選択時のシステム日時
                'step'                        => $request['Step'],                      // ステップ（初回は0、リトライ時は返却情報から引き継ぎ）
                'retryCount'                  => $request['RetryCount'],                // リトライ回数（初回は0。ログ出力用）
                'remainingRetry'              => $request['RemainingRetry'],            // リトライ残有無（※ステップ進捗無し、リトライ残無しでエラーになると、リトライオーバー）
            ];

            //◆◆◆ 打刻の共通処理呼び出し ◆◆◆
            $resultData = $this->executeDakokuLogic($dakokuRequest, $dao);
            $resultCode = $resultData['resultCode']; //打刻結果コード
            $resultDetail = [
                'UserID'       => $request["UserId"],
                'ErrorMessage' => $resultData['resultMessage'], //打刻結果メッセージ
                'ExeKicked'    => $resultData['exeKicked'], //人件費計算処理呼び出し有無
                'Step'         => $resultData['step'], //返却ステップ（step＜999の場合リトライ可、step＝999の場合リトライ不可）
            ];
        } catch (AspitException $e) {
            $this->logger->error('TimeRecorderApiController->getBTimeRecorder2018ResultXml：エラー ：', $e);
            $resultCode = '99';
            $resultDetail = [
                'UserID'       => $request["UserId"],
                'ErrorMessage' => $e->getMessage(),
                'ExeKicked'    => false,
                'Step'         => 999,
            ];
        } finally {
            //XMLで返却する
            $this->_responseXml($resultDetail, 'BTimeRecorder2018', $resultCode);
        }
    }

    /**
     * 選択従業員の勤怠情報取得
     *
     * URL:/ASPIT_BASE/food/Kintai/timeRecorderApi/getSelectEmployee で呼ばれる
     */
    public function getSelectEmployee()
    {
        $this->logger->debug('TimeRecorderApiController->getSelectEmployee：選択従業員の勤怠情報取得');

        $timeRecorderDao = new TimeRecorderDao($this);
        $tbf230Dao = new Tbf230Dao($this);
        $request = $this->request->getData();
        $result = [];
        $resultCode = "0";

        try {
            $employeeCode = $timeRecorderDao->selectRealEmployeeCode($request["KigyoCode"], $request["DisplayEmployeeCode"]);
            $beforeInfo = $this->_getBeforeInfoOfSelectEmployeeData($request, $employeeCode, $request["Today"], $request["Yesterday"]);
            $data = [];
            $currentDateTime = date_create()->format('Y/m/d H:i:s');
            //選択した従業員情報の登録
            $tbf230Dao->insertEmployeeTimeRecorder($request["KigyoCode"], $employeeCode, $currentDateTime);
            try {
                if ($beforeInfo["needAlertYesterdayOutDakoku"] !== "1") {
                    $data = $timeRecorderDao->selectTimeRecorderDisplayData($request["KigyoCode"], $request["TenpoCode"], $employeeCode, $request["Today"]);
                }
            } catch (AspitNoRecordException $e) {
                $this->logger->debug('TimeRecorderApiController->getSelectEmployee：表示用データなし');
            }

            $result = $this->_getSelectedEmployeeXml($beforeInfo, $data, $currentDateTime);
        } catch (AspitException $e) {
            $this->logger->error('TimeRecorderApiController->getSelectEmployee：エラー ：' . $e);
            $resultCode = "99";
            echo $e;
        } finally {
            //XMLで返却する
            $this->_responseXml($result, 'SelectEmployee', $resultCode);
        }
    }

    /**
     * 選択従業員の勤怠情報XML取得
     *
     * @param array $beforeInfo 取得前確認情報
     * @param array $data       取得情報
     * @return array
     */
    private function _getSelectedEmployeeXml(array $beforeInfo, array $data, string $currentDateTime): array
    {
        $result = [
            'EmployeeCode'            => "0",
            'EmployeeName'            => "0",
            'InTimeRoundMinute'       => "0",
            'OutTimeRoundMinute'      => "0",
            'RestTimeRoundMinute'     => "0",
            'StoreInTimeRoundMinute'  => "0",
            'StoreOutTimeRoundMinute' => "0",
            'InTime'                  => "",
            'OutTime'                 => "",
            'StoreInTime'             => "",
            'StoreOutTime'            => "",
            'Rest1StartTime'          => "",
            'Rest1EndTime'            => "",
            'Rest2StartTime'          => "",
            'Rest2EndTime'            => "",
            'Rest3StartTime'          => "",
            'Rest3EndTime'            => "",
            'Count1'                  => "0",
            'Count2'                  => "0",
            'Count3'                  => "0",
            'BushoCode'               => "0",
            'BushoName'               => "",
            'BushoTime'               => "",
            'ButtonIn'                => "",
            'ButtonOut'               => "",
            'ButtonStoreIn'           => "",
            'ButtonStoreOut'          => "",
            'ButtonRestStart'         => "",
            'ButtonRestEnd'           => "",
            'ButtonRestMinute'        => "",
            'ButtonBusho'             => "",
            'ButtonInColor'           => "",
            'ButtonOutColor'          => "",
            'ButtonStoreInColor'      => "",
            'ButtonStoreOutColor'     => "",
            'ButtonRestStartColor'    => "",
            'ButtonRestEndColor'      => "",
            'ButtonRestMinuteColor'   => "",
            'BeforeDateFlag'          => $beforeInfo["needAlertYesterdayOutDakoku"],
            'EmployeeExistFlag'       => $beforeInfo["existEmployee"],
            'StoreInCheckTime'        => "00:00",
            'BushoUseMode'            => "0",
            'SelectEmployeeDateTime'  => $currentDateTime,
            'ExistsCountDetail'       => "0",
            'CountDetail'             => [],

        ];

        if (count($data) > 0) {
            $xIndex = 0;
            $result = [
                'EmployeeCode'            => $data["employeeCode"],
                'EmployeeName'            => StringUtility::makeStringForXml($data["employeeName"]),
                'InTimeRoundMinute'       => $data["roundIn"],
                'OutTimeRoundMinute'      => $data["roundOut"],
                'RestTimeRoundMinute'     => $data["roundRest"],
                'StoreInTimeRoundMinute'  => $data["roundStoreIn"],
                'StoreOutTimeRoundMinute' => $data["roundStoreOut"],
                'InTime'                  => $data["timeIn"],
                'OutTime'                 => $data["timeOut"],
                'StoreInTime'             => $data["timeStoreIn"],
                'StoreOutTime'            => $data["timeStoreOut"],
                'Rest1StartTime'          => $data["timeRest1Start"],
                'Rest1EndTime'            => $data["timeRest1End"],
                'Rest2StartTime'          => $data["timeRest2Start"],
                'Rest2EndTime'            => $data["timeRest2End"],
                'Rest3StartTime'          => $data["timeRest3Start"],
                'Rest3EndTime'            => $data["timeRest3End"],
                'Count1'                  => $data["count1"] === "" ? 0 : $data["count1"],
                'Count2'                  => $data["count2"] === "" ? 0 : $data["count2"],
                'Count3'                  => $data["count3"] === "" ? 0 : $data["count3"],
                'BushoCode'               => $data["bushoCode"],
                'BushoName'               => StringUtility::makeStringForXml($data["bushoName"]),
                'BushoTime'               => $data["bushoTime"],
                'ButtonIn'                => $data["buttonIn"],
                'ButtonOut'               => $data["buttonOut"],
                'ButtonStoreIn'           => $data["buttonStoreIn"],
                'ButtonStoreOut'          => $data["buttonStoreOut"],
                'ButtonRestStart'         => $data["buttonRestStart"],
                'ButtonRestEnd'           => $data["buttonRestEnd"],
                'ButtonRestMinute'        => $data["buttonRestMinute"],
                'ButtonBusho'             => $data["buttonBusho"],
                'ButtonInColor'           => $data["buttonInColor"],
                'ButtonOutColor'          => $data["buttonOutColor"],
                'ButtonStoreInColor'      => $data["buttonStoreInColor"],
                'ButtonStoreOutColor'     => $data["buttonStoreOutColor"],
                'ButtonRestStartColor'    => $data["buttonRestStartColor"],
                'ButtonRestEndColor'      => $data["buttonRestEndColor"],
                'ButtonRestMinuteColor'   => $data["buttonRestMinuteColor"],
                'BeforeDateFlag'          => $beforeInfo["needAlertYesterdayOutDakoku"],
                'EmployeeExistFlag'       => $beforeInfo["existEmployee"],
                'StoreInCheckTime'        => $data["timeStoreInCheck"],
                'BushoUseMode'            => $data["bushoUseMode"],
                'SelectEmployeeDateTime'  => $currentDateTime,
                'ExistsCountDetail'       => $data["existsCountDetail"],
                'CountDetails'            => array_reduce($data["countDetail"], function ($keyAddedArray, $data) use (&$xIndex) {
                    $xIndex++;
                    return $keyAddedArray + ["CountDetail_{$xIndex}" => $data];
                }, []),
            ];
        }

        return $result;
    }

    /**
     * 従業員選択後の表示前データXML取得
     *
     * @param array  $request
     * @param string $realEmployeeCode
     * @param string $today
     * @param string $yesterday
     * @return array
     * @throws AspitDatabaseException
     */
    private function _getBeforeInfoOfSelectEmployeeData(array $request, string $realEmployeeCode, string $today, string $yesterday): array
    {
        $timeRecorderDao = new TimeRecorderDao($this);
        $dao = new TimeRecorderApiDao($this);
        $ret = [];

        // 従業員存在チェック
        $ret["existEmployee"] = $timeRecorderDao->isExistEmployee(
            $request["KigyoCode"],
            $request["TenpoCode"],
            $realEmployeeCode,
            $today
        ) ? "1" : "0";

        // 前日の退勤打刻判定
        if ($request["BeforeDateFlag"] === "0") {
            $ret["needAlertYesterdayOutDakoku"] = $dao->selectNeedAlertYesterdayOutDakoku(
                $request["KigyoCode"],
                $realEmployeeCode,
                $yesterday
            ) ? "1" : "0";
        } else {
            $ret["needAlertYesterdayOutDakoku"] = $request["BeforeDateFlag"];
        }

        return $ret;
    }

    /**
     * パスワード変更結果取得
     *
     * URL:/ASPIT_BASE/food/Kintai/timeRecorderApi/getChangePassword で呼ばれる
     */
    public function getChangePassword()
    {
        $this->logger->debug('TimeRecorderApiController->getChangePassword：パスワード変更結果取得');

        $timeRecorderDao = new TimeRecorderDao($this);
        $request = $this->request->getData();
        $result = [];
        $resultCode = "0";

        try {
            $convertData = [
                "hidView04ChangePasswordKubun" => TimeRecorderDao::CHANGE_PASSWORD_EMPLOYEE
                , "hidView04KigyoCode"         => $request["KigyoCode"]
                , "inputChangePassword"        => $request["Password"]
            ];

            if ($timeRecorderDao->updatePassword($convertData, $request["EmployeeCode"])) {
                // データ取得
                $result = ['ResultFlag' => "1"];
            }
        } catch (AspitException $e) {
            $this->logger->error('TimeRecorderApiController->getChangePassword：エラー ：' . $e);
            $resultCode = "99";
            echo $e;
        } finally {
            //XMLで返却する
            $this->_responseXml($result, 'SaveMShainPassWord', $resultCode);
        }
    }

    /**
     * 打刻処理
     *
     * WEBタイムレコーダー用のTbf230Controllerにもほぼ同様の処理があるため
     * 修正を加える場合はTbf230Controllerも確認すること
     *
     * @param array $request
     * @return array [
     *                'resultMessage' => エラーメッセージ
     *                'commandErrorExists' => 勤怠共通バッチ起動失敗時：true, それ以外：false
     *                ]
     * @throws AspitDatabaseException
     * @throws AspitException
     */
    private function _updateDakokuData(array $request): array
    {
        $this->logger->operation('打刻処理');
        $this->logger->debug('TimeRecorderApiController->updateDakokuData：打刻処理：' . var_export($this->request->getData(), TRUE));

        //Dao
        $tbf230Dao = new Tbf230Dao($this);

        // 打刻情報を共通処理用へコンバート
        $requestData = $this->_getConvertDakokuRequestData($request);

        // 打刻処理
        $isMultipleDakoku = false;
        $isUpdateKintai = "0";
        $resultCode = "0";
        $resultMessage = "";
        $commandErrorExists = false;
        try {
            $isBefore = false;
            //[L_タイムレコーダー打刻管理]の[処理済みフラグ]取得処理
            if ($requestData["hidSelectedEmployeeDateTime"] === "" || is_null($requestData["hidSelectedEmployeeDateTime"])) {
                if ($request['RetryCount'] == 0) {
                    //ローカルプログラム側が「サーバ未接続時に従業員選択＆打刻したデータ」を送ってきた場合を考慮して、非リトライ時を明確に回避する
                    $isBefore = true;
                }
            } else {
                try {
                    if ($tbf230Dao->selectProcessedFlg($requestData["hidKigyoCode"], $requestData["hidEmployeeCode"], $requestData["hidSelectedEmployeeDateTime"])) {
                        //[L_タイムレコーダー打刻管理]の更新処理
                        $tbf230Dao->updateEmployeeTimeRecorder($requestData["hidKigyoCode"], $requestData["hidEmployeeCode"], $requestData["hidSelectedEmployeeDateTime"]);
                        $isBefore = true;
                    }
                } catch (AspitDatabaseException $e) {
                    throw new AspitNoDakokuException($e);
                }
            }
            if ($isBefore) {
                // データチェック
                if (!$tbf230Dao->validateDakokuData($requestData)) {
                    // error
                    $tmpResultCode = KintaiCommonResultCode::ERROR_OTHERS;
                } else {
                    // 打刻日付判定
                    if ($requestData["hidYesterdayFlg"] === "1") {
                        $requestData["targetDate"] = $requestData["hidYesterday"];
                    } else {
                        $requestData["targetDate"] = $requestData["hidToday"];
                    }

                    // ▼▼▼▼▼【Rev 22.10.5 保守調査用】▼▼▼▼▼
                    //【help-8262】打刻年月日と打刻日付が異なる場合、ログ出力
                    $help8262 = $requestData["hidDakokuKubun"] === DakokuKubun::IN &&
                        $requestData["targetDate"] !== date_create_immutable($requestData["hidDakokuTime"])->format(DateTimeUtility::DATE);
                    //【help-8473】該当企業店舗でのみ、打刻日時とサーバ日時が30分以上ずれている場合にログ出力
                    $help8473 = $requestData["hidKigyoCode"] === '11481112' && $requestData["hidTenpoCode"] === '14';
                    if ($help8473) {
                        $diff = date_create_immutable($requestData["hidDakokuTime"])->diff(date_create());
                        $help8473 = ($diff->days * 24 * 60 + $diff->h * 60 + $diff->i) > 30;
                    }
                    if ($help8262 || $help8473) {
                        $strHelp = $help8473 ? '（help-8473）' : '（help-8262）';
                        $this->logger->info("【調査用ログ】{$strHelp}" . var_export($request, TRUE));
                    }
                    // ▲▲▲▲▲【Rev 22.10.5 保守調査用】▲▲▲▲▲

                    // 打刻ファイル登録
                    try {
                        $tmpResultCode = $this->transaction(function () use ($tbf230Dao, $requestData) {
                            return $tbf230Dao->executeDakoku($requestData);
                        }, $tbf230Dao->getConnectionNo());
                    } catch (AspitException $e) {
                        throw new AspitNoDakokuException($e);
                    }
                }

                // ﾀｲﾑﾚｺｰﾀﾞｰ共通処理
                if ($tmpResultCode === KintaiCommonResultCode::FINISH) {
                    $resultCode = $this->transaction(function () use ($tbf230Dao, $requestData) {
                        return $tbf230Dao->executeTimeRecorderCommon($requestData);
                    }, $tbf230Dao->getConnectionNo());
                } else {
                    $resultCode = $tmpResultCode;
                }

                // 人件費計算判断
                if ($resultCode === KintaiCommonResultCode::FINISH) {
                    $canCalcPersonalCost = false;
                    // 退勤打刻・退勤後のカウント打刻の場合のみ
                    if ($requestData["hidDakokuKubun"] === DakokuKubun::OUT) {
                        $canCalcPersonalCost = true;
                    } else if ($requestData["hidDakokuKubun"] === DakokuKubun::COUNT1 ||
                        $requestData["hidDakokuKubun"] === DakokuKubun::COUNT2 ||
                        $requestData["hidDakokuKubun"] === DakokuKubun::COUNT3) {
                        if ($tbf230Dao->isOutFinished()) {
                            $canCalcPersonalCost = true;
                        }
                    }
                    if ($canCalcPersonalCost) {
                        // 単価時間設定の作成
                        $this->recreateTmpTankaTimeConfig($requestData["hidKigyoCode"]
                            , [$requestData["hidTenpoCode"]]
                            , date_create($requestData["hidToday"])
                            , date_create($requestData["hidToday"])
                            , $this->_restrictedLogonKey
                        );

                        // ワーク作成
                        // DaoでAspitIDを利用するため制限ログオンキーをセットする（ローカルﾀｲﾑﾚｺｰﾀﾞｰ限定）
                        $tbf230Dao->setRestrictedLogonKey($this->_restrictedLogonKey);
                        $tbf230Dao->calcPersonalCostFromTimeRecorder();

                        // 人件費計算処理呼び出し有り
                        $isUpdateKintai = "1";
                    }
                }
            } else {
                if ($request['RetryCount'] > 0) {
                    //リトライ時は、初回で実績やワークの作成までは正常に済んでいるはずなので、人件費計算処理呼び出しのみ行う
                    $isUpdateKintai = "1";
                    // DaoでAspitIDを利用するため制限ログオンキーをセットする（ローカルﾀｲﾑﾚｺｰﾀﾞｰ限定）
                    $tbf230Dao->setRestrictedLogonKey($this->_restrictedLogonKey);
                } else {
                    //打刻確定処理を中断
                    $resultCode = KintaiCommonResultCode::ERROR_OTHERS;
                    $isMultipleDakoku = true;
                    $this->logger->error('TimeRecorderApiController->updateDakokuData：$tbf230dao->executeDakoku中断：企業CD=' . $requestData["hidKigyoCode"] . " and 社員CD=" . $requestData["hidEmployeeCode"] .
                        " and 年月日='" . $requestData["targetDate"] . "' and 入力店舗CD=" . $requestData["hidTenpoCode"] . " and 打刻区分=" . $requestData["hidDakokuKubun"]);
                }
            }

            if ($isUpdateKintai) {
                // 人件費計算処理呼び出し
                $criteria = new PersonalCostCriteria([
                    'createDateTime'    => $requestData["hidDakokuTime"],
                    'kigyoCode'         => $requestData["hidKigyoCode"],
                    'shainCode'         => $requestData["hidEmployeeCode"],
                    'nengappi'          => $requestData["hidToday"],
                    'dakokuKubun'       => $requestData["hidDakokuKubun"],
                    'dakokuTime'        => $requestData["hidDakokuTime"],
                    'roundTime'         => $requestData["hidRoundTime"],
                    'identification_id' => $request["IdentificationId"],
                    'exeStartKubun'     => "2",
                ]);
                if ($request['RetryCount'] > 0) {
                    //実際のリトライの制御はローカルタイムレコーダー側で行う
                    $this->logger->debug("バッチ起動リトライ{$request['RetryCount']}回目");
                }
                // ローカルでは勤怠共通の計算処理を起動した時点でOKとする
                $resultCode = $this->kickExeKintai2Batch($tbf230Dao, $criteria)['resultCode'];
            }

        } catch (AspitNoDakokuException $e) {
            $resultCode = CODE_UPDATE_FAILED;
            $resultMessage = $this->getMessage($resultCode);
            $this->logger->error('TimeRecorderApiController->updateDakokuData：$tbf230dao->executeDakoku失敗：' . $e);
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $this->logger->error('TimeRecorderApiController->updateDakokuData：$tbf230Dao->executeTimeRecorderCommon失敗：' . $e);
        }

        switch ($resultCode) {
            case KintaiCommonResultCode::FINISH:
                // 正常終了
                break;
            case KintaiCommonResultCode::ERROR_SHIME_FINISH:
                // 締済み
                $resultMessage = "勤怠締済のため更新できません。";
                break;
            case KintaiCommonResultCode::ERROR_CHECK_FINISH:
                // 確認済み
                $resultMessage = "確認済みのため更新できません。";
                break;
            case KintaiCommonResultCode::ERROR_NO_RECORD_TERM_GAINFUL_COUNT:
                // B_期間別有休残Fレコードなし
                $resultMessage = "期間別有休残が未設定のため更新できません。";
                break;
            case CODE_UPDATE_FAILED:
                //[B_ﾀｲﾑﾚｺｰﾀﾞｰF2018]への登録失敗の場合、エラーメッセージを表示する
                $resultMessage = "打刻に失敗しました。";
                break;
            case KintaiCommonResultCode::ERROR_CAN_NOT_MERGE:
            case KintaiCommonResultCode::ERROR_NO_DATA_KINTAI:
            case CODE_SQL_TIMEOUT:
                // マージ不可・データなし
                break;
            case CODE_COMMAND_ERROR:
                // 勤怠共通バッチ起動失敗
                $commandErrorExists = true;
                break;
            default:
                // その他エラー
        }

        return compact('resultMessage', 'commandErrorExists');
    }

    /**
     * 打刻情報を共通処理用データ配列へ変換する
     *
     * @param array $request
     * @return array
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     */
    private function _getConvertDakokuRequestData(array $request): array
    {
        $dao = new TimeRecorderDao($this);
        return [
            "hidKigyoCode"                  => $request["KigyoCode"]
            , "hidTenpoCode"                => $request["InputTenpoCode"]
            , "hidEmployeeCode"             => $dao->selectRealEmployeeCode($request["KigyoCode"], $request["DisplayEmployeeCode"])
            , "hidToday"                    => $request["Nengappi"]
            , "hidYesterday"                => $request["Nengappi"]
            , "targetDate"                  => $request["Nengappi"]
            , "hidDakokuKubun"              => $request["DakokuKubun"]
            , "hidDakokuTime"               => $request["DakokuTime"]
            , "hidRoundTime"                => $request["RoundTime"]
            , "hidBushoCode"                => $request["InputBushoCode"]
            , "hidChangeBushoCode"          => $request["ChangeBushoCode"]
            , "hidYesterdayFlg"             => "0"
            , "hidSwitchTime"               => $request["SwitchTime"]
            , "hidSwitchKubun"              => $request["SwitchKubun"]
            , "hidUserId"                   => $request["UserId"]
            , "isLocal"                     => true
            , "hidRestMinuteSumMinutes"     => $request["RestMinuteSumMinutes"]
            , "hidCount1"                   => $request["Count1"]
            , "hidCount2"                   => $request["Count2"]
            , "hidCount3"                   => $request["Count3"]
            , "identificationId"            => $request["IdentificationId"]
            , "hidSelectedEmployeeDateTime" => $request["SelectedEmployeeDateTime"]
        ];
    }

    //↓以下の各画面で個別に実装が必要なメソッド

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see \App\Controller\Food\BaseAspitFoodController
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
     * @see \App\Controller\Food\BaseAspitFoodController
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
     * @see \App\Controller\Food\BaseAspitFoodController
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
}
