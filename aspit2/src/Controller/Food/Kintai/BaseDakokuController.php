<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai;

//インポート
use App\Common\Dao\Food\Kintai\BaseDakokuDao;
use App\Common\Enum\Food\Kintai\DakokuKubun;
use App\Common\Enum\Food\Kintai\DakokuResultCode;
use App\Common\Enum\Food\Kintai\KintaiCommonResultCode;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnimplementedException;
use App\Common\Item\Food\Kintai\KintaiMaster;
use App\Common\Item\Food\Kintai\PersonalCostCriteria;
use App\Common\Item\Food\Kintai\ShainSetting;
use App\Common\Logger\AspitActionLogForTimeRecorder;
use App\Controller\Food\BaseAspitKintaiController;
use App\Controller\Food\Kintai\Dao\Tbf230Dao;

/**
 * タイムレコーダー機能の共通基底コントローラー。
 *
 * ２つのタイムレコーダー
 * ・TBF230_Webタイムレコーダー
 * ・ABV060_ローカルタイムレコーダー
 * のPHP側共通処理をまとめて実装する。
 *
 * 案件「V2A9-1094 勤怠打刻の反映処理改修の件（s-1357）」で導入したクラス。
 *
 * @category Controller
 * @version  Rev 25.3.5   V2A9-1094 勤怠打刻の反映処理改修の件（s-1357） by 吉村
 */
abstract class BaseDakokuController extends BaseAspitKintaiController
{
    //region クラス定数・クラス変数
    /** @const string 制限ログオンキー */
    private const RESTRICTED_LOGON_KEY = 'timeRecorderId';

    /** @var AspitActionLogForTimeRecorder タイムレコーダー用のアクションログLogger */
    private $actionLogger;
    //endregion

    //region TODO: 後で削除するメモ

    /**
     * 多分、「Tbf230Controller->updateDakokuData()」ではこんな感じでexecuteDakokuLogic()を呼ぶ。
     * 既存実装は200行くらいあるが、共通処理呼び出しにすることで短くなる予定
     */
    protected function tbf230Controller_updateDakokuData()
    {
        $this->logger->operation('打刻処理');
        $this->logger->debug('Tbf230Controller->updateDakokuData：打刻処理：' . var_export($this->request->getData(), TRUE));

        //Dao
        $dao = new Tbf230Dao($this);
        $dao->setRestrictedLogonKey(self::RESTRICTED_LOGON_KEY);
        $request = $this->request->getData() + ["isLocal" => false, "identificationId" => '', "retryCount" => 0];
        $request["targetDate"] = $request["hidYesterdayFlg"] ? $request["hidYesterday"] : $request["hidToday"];

        //◆◆◆ 打刻の共通処理呼び出し ◆◆◆
        $resultData = $this->executeDakokuLogic($request, $dao);

        //戻り値の変換
        $errorType = "0"; //TODO:$resultData['resultCode']から変換、もしくは$resultCodeへ実装変更
        $message = $resultData['resultMessage'];
        $errorInfo = compact('errorType', 'message');
        $isUpdateKintai = $resultData['exeKicked'] ? '1' : '0';
        $shoriId = $resultData['shoriId'];
        $batchId = $resultData['batchId'];
        $commandErrorExists = false; //TODO:$resultData['resultCode']から変換、もしくは$resultCodeへ実装変更

        //Tbf230.jsのfunction setServerTime(jsonData)用のデータ取得
        $now = date_create()->format('Y/m/d H:i:s');
        try {
            $kintaiMasterData = $dao->selectKintaiMasterData($request["hidKigyoCode"], $request["hidTenpoCode"]);
            $kintaiMasterData['本日日付'] = $dao->getRoundDay('', '', $kintaiMasterData);
            $kintaiMasterData['前日日付'] = date_create($kintaiMasterData['本日日付'])->modify('-1 days')->format('Y/m/d');
            $kintaiMasterData['翌日日付'] = date_create($kintaiMasterData['本日日付'])->modify('+1 days')->format('Y/m/d');
        } catch (AspitException $e) {
            $kintaiMasterData = [];
        }

        //結果返却 ※TODO: リトライの見直しが必要なため、一部変更を予定
        $this->set(compact('request', 'errorInfo', 'isUpdateKintai', 'shoriId', 'batchId', 'now', 'kintaiMasterData', 'commandErrorExists'));
    }

    //endregion

    //region サブクラスから呼び出されるメソッド
    /**
     * 打刻の共通処理。
     *
     * 「Tbf230Controller->updateDakokuData()」と「TimeRecorderApiController->_updateDakokuData()」から呼び出される想定。
     *
     * ○リクエストデータについて ※TODO: 説明の不足を後で補う ＆リトライの見直しが必要なため、一部変更を予定
     * [
     * 'hidKigyoCode'                => 企業CD
     * 'hidTenpoCode'                => 店舗CD
     * 'hidEmployeeCode'             => 社員CD
     * 'hidToday'                    => 当日
     * 'hidYesterday'                => 前日
     * 'targetDate  '                => 対象日付
     * 'hidDakokuKubun'              => 打刻区分
     * 'hidDakokuTime'               => 打刻時刻
     * 'hidRoundTime'                => ？？？
     * 'hidBushoCode'                => 部署CD
     * 'hidChangeBushoCode'          => 変更部署CD
     * 'hidYesterdayFlg'             => 前日フラグ（1:前日、0:当日）
     * 'hidSwitchTime'               => ？？？
     * 'hidSwitchKubun'              => ？？？
     * 'hidUserId'                   => ユーザID
     * 'isLocal'                     => ローカルタイムレコーダーの場合true
     * 'hidRestMinuteSumMinutes'     => ？？？
     * 'hidCount1'                   => カウント1
     * 'hidCount2'                   => カウント2
     * 'hidCount3'                   => カウント3
     * 'identificationId'            => ？？？
     * 'hidSelectedEmployeeDateTime' => 従業員選択時のシステム日時
     * 'retryCount'                  => リトライ回数
     * ]
     *
     * ○呼び出し元への返却情報について ※TODO: リトライの見直しが必要なため、検討の最中
     * [
     * 'resultCode'    => 打刻結果コード
     * 'resultMessage' => 打刻結果メッセージ
     * 'exeKicked'       => 人件費計算処理呼び出し有無
     * 'shoriId'       => [L_勤怠共通管理F].[処理ID]
     * 'batchId'       => [Z_バッチ起動サービス管理].[処理ID]
     * ]
     *
     * @param array         $requestData リクエストデータ
     * @param BaseDakokuDao $dao         タイムレコーダー機能の打刻処理のDao
     * @return array 呼び出し元への返却情報
     */
    protected function executeDakokuLogic(array $requestData, BaseDakokuDao $dao): array
    {
        //・ロガー取得
        $this->actionLogger = $this->logger->getActionLogObjectForTimeRecorder($requestData["hidKigyoCode"], $requestData["hidTenpoCode"], $requestData["isLocal"]);

        //・不正な要求かどうか判定
        list($result, $resultData) = $this->validateDakokuRequest($requestData, $dao);
        if (!$result) {
            return $resultData;
        }

        //・打刻登録トランザクション
        list($result, $resultData) = $this->executeTransInsertDakoku($requestData, $dao);
        if (!$result) {
            return $resultData;
        }

        //・後続処理のために社員情報と勤怠基本マスタ情報取得
        list($result, $resultData, $employeeInfo, $kintaiMaster) = $this->selectMasterInfoList($requestData, $dao);
        if (!$result) {
            return $resultData;
        }

        //・打刻付加情報登録トランザクション
        list($result, $resultData) = $this->executeTransInsertDakokuAppend($requestData, $dao, $kintaiMaster);
        if (!$result) {
            return $resultData;
        }

        //・不正なデータかどうか判定
        list($result, $resultData) = $this->validateDakokuData($requestData, $dao, $employeeInfo, $kintaiMaster);
        if (!$result) {
            return $resultData;
        }

        //・実績登録トランザクション
        list($result, $callExe, $resultData) = $this->executeTransInsertKintai($requestData, $dao, $employeeInfo);
        if (!$result) {
            return $resultData;
        }

        if ($callExe) {
            //・人件費計算呼び出し前処理
            list($result, $resultData) = $this->preCallKickExeKintai2Batch($requestData, $dao, $employeeInfo);
            if (!$result) {
                return $resultData;
            }

            //・人件費計算呼び出し処理
            $resultData = $this->executeKickExeKintai2Batch($requestData, $dao);
        }

        //結果応答
        return $resultData;
    }
    //endregion

    //region 内部用のprivateメソッド

    /**
     * 不正な要求かどうか判定する処理。
     *
     * 以下の不正要求を検出する。
     * ・二重打刻
     * ・不正パラメータ
     * データ内容の不整合については、後続処理のvalidateDakokuData()で対応する
     *
     * @param array         $requestData リクエストデータ
     * @param BaseDakokuDao $dao         タイムレコーダー機能の打刻処理のDao
     * @return array [bool $result（処理成否）, array $resultData（処理失敗時、呼び出し元への返却情報）]
     */
    private function validateDakokuRequest(array $requestData, BaseDakokuDao $dao): array
    {
        $errorResultData = [
            'exeKicked' => false,
            'shoriId'   => '',
            'batchId'   => '',
        ];
        try {
            //・二重打刻判定 TODO: 既存では、以下の条件判断だが・・・？要検討
            $errorResultData['resultCode'] = DakokuResultCode::DOUBLE_STAMPING;
            $errorResultData['resultMessage'] = '二重打刻を検出しました。';
            $kigyoCode = $requestData["hidKigyoCode"];
            $employeeCode = $requestData["hidEmployeeCode"];
            $selectedEmployeeDateTime = $requestData["hidSelectedEmployeeDateTime"];
            if ($selectedEmployeeDateTime === "" || is_null($selectedEmployeeDateTime)) {
                //OK
            } else {
                if ($dao->selectExistsLTimeRecorderForValidate($kigyoCode, $employeeCode, $selectedEmployeeDateTime)) {
                    //OK
                    $dao->updateLTimeRecorderForValidate($kigyoCode, $employeeCode, $selectedEmployeeDateTime);
                } else {
                    if ($requestData['retryCount'] > 0) {
                        //OK
                    } else {
                        return [false, $errorResultData];
                    }
                }
            }

            //・不正パラメータ判定
            $errorResultData['resultCode'] = DakokuResultCode::INVALID_PARAMETER;
            $errorResultData['resultMessage'] = 'データ不正のため打刻情報の登録に失敗しました。';
            if ($requestData["hidKigyoCode"] === "") {
                $this->logger->error("企業CDが設定されていません。");
                return [false, $errorResultData];
            }
            if ($requestData["hidTenpoCode"] === "") {
                $this->logger->error("店舗CDが設定されていません。");
                return [false, $errorResultData];
            }
            if ($requestData["hidEmployeeCode"] === "") {
                $this->logger->error("社員CDが設定されていません。");
                return [false, $errorResultData];
            }
            if ($requestData["hidToday"] === "") {
                $this->logger->error("打刻日付が設定されていません。");
                return [false, $errorResultData];
            }
            if ($requestData["hidDakokuTime"] === "") {
                $this->logger->error("打刻時刻が設定されていません。");
                return [false, $errorResultData];
            }
            if ($requestData["hidDakokuKubun"] === "") {
                $this->logger->error("打刻区分が設定されていません。");
                return [false, $errorResultData];
            }

            //OK
            return [true, ['resultCode' => DakokuResultCode::SUCCESS, 'resultMessage' => '', 'exeKicked' => false, 'shoriId' => '', 'batchId' => '']];
        } catch (AspitDatabaseException $e) {
            $this->logger->error("不正な要求かどうか判定に失敗しました。", $e);
            //TODO: このケースは自動リトライ実施＆メール通知無し。実現方法をもうちょっと考える予定。
            $errorResultData['resultCode'] = DakokuResultCode::DB_ERROR_STEP_1;
            $errorResultData['resultMessage'] = '打刻登録に失敗しました。操作をやり直してください。';
            return [false, $errorResultData];
        }
    }

    /**
     * 打刻登録トランザクション処理。
     *
     * 以下のテーブルへの登録を行う
     * ・[B_ﾀｲﾑﾚｺｰﾀﾞｰF2018]
     *
     * @param array         $requestData リクエストデータ
     * @param BaseDakokuDao $dao         タイムレコーダー機能の打刻処理のDao
     * @return array [bool $result（処理成否）, array $resultData（処理失敗時、呼び出し元への返却情報）]
     */
    private function executeTransInsertDakoku(array $requestData, BaseDakokuDao $dao): array
    {
        try {
            return $this->transaction(function () use ($requestData, $dao) {
                $this->actionLog("社員CD[" . $requestData["hidEmployeeCode"] . "] 打刻処理開始");

                // [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018].[打刻日時]が同時刻のレコード削除
                $this->actionLog("B_ﾀｲﾑﾚｺｰﾀﾞｰF2018の削除開始");
                $dao->deleteBTimeRecorder_For_executeTransInsertDakoku($requestData["hidKigyoCode"], $requestData["hidEmployeeCode"], $requestData["targetDate"], $requestData["hidDakokuTime"]);

                // [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018]登録
                $this->actionLog("B_ﾀｲﾑﾚｺｰﾀﾞｰF2018の登録開始");
                $dao->insertBTimeRecorder_For_executeTransInsertDakoku($requestData);
                //OK
                return [true, []];
            });
        } catch (AspitException $e) {
            $this->logger->error("打刻登録トランザクションに失敗しました。", $e);
            //TODO: このケースは自動リトライ実施＆メール通知無し。実現方法をもうちょっと考える予定。
            $errorResultData = [
                'resultCode'    => DakokuResultCode::DB_ERROR_STEP_1,
                'resultMessage' => '打刻登録に失敗しました。操作をやり直してください。',
                'exeKicked'     => false,
                'shoriId'       => '',
                'batchId'       => '',
            ];
            return [false, $errorResultData];
        }
    }

    /**
     * 後続処理のために社員情報と勤怠基本マスタ情報を取得する処理。
     *
     * DBエラー時は、後続のexecuteTransInsertDakokuAppend()と同様に扱う。
     *
     * @param array         $requestData リクエストデータ
     * @param BaseDakokuDao $dao         タイムレコーダー機能の打刻処理のDao
     * @return array [bool $result（処理成否）, array $resultData（処理失敗時、呼び出し元への返却情報）, ShainSetting $employeeInfo, KintaiMaster $kintaiMaster]
     */
    private function selectMasterInfoList(array $requestData, BaseDakokuDao $dao): array
    {
        try {
            // 社員情報取得
            $employeeInfo = $dao->selectEmployeeInfo($requestData["hidKigyoCode"], $requestData["hidEmployeeCode"]);

            // 勤怠情報取得
            $tenpoKintaiMasterList = $dao->selectTenpoKintaiMasterList($requestData["hidKigyoCode"], [$requestData["hidTenpoCode"], $employeeInfo->getTenpoCode()]);
            // 基準日セット
            $employeeInfo->changeBaseDate($requestData["targetDate"], $dao->selectHolidayFlag($requestData["targetDate"]), $tenpoKintaiMasterList);
            $kintaiMaster = $tenpoKintaiMasterList[$employeeInfo->getTenpoCode()];

            //OK
            return [true, [], $employeeInfo, $kintaiMaster];
        } catch (AspitException $e) {
            $this->logger->error("マスタ情報取得処理に失敗しました。", $e);
            //TODO: このケースは自動リトライ実施＆メール通知無し。実現方法をもうちょっと考える予定。
            $errorResultData = [
                'resultCode'    => DakokuResultCode::DB_ERROR_STEP_2,
                'resultMessage' => '打刻後の実績登録処理に失敗しました。操作をやり直してください。',
                'exeKicked'     => false,
                'shoriId'       => '',
                'batchId'       => '',
            ];
            return [false, $errorResultData, null, null];
        }
    }

    /**
     * 打刻付加情報登録トランザクション処理。
     *
     * 以下のテーブルへの登録を行う
     * ・[B_自動打刻管理F2018]
     * ・[L_認証時顔画像]
     *
     * @param array         $requestData  リクエストデータ
     * @param BaseDakokuDao $dao          タイムレコーダー機能の打刻処理のDao
     * @param KintaiMaster  $kintaiMaster [TMP_店舗別勤怠基本]のデータ
     * @return array [bool $result（処理成否）, array $resultData（処理失敗時、呼び出し元への返却情報）]
     */
    private function executeTransInsertDakokuAppend(array $requestData, BaseDakokuDao $dao, KintaiMaster $kintaiMaster): array
    {
        try {
            return $this->transaction(function () use ($requestData, $dao, $kintaiMaster) {
                //使う変数の取り出し
                $kigyoCode = $requestData["hidKigyoCode"];
                $employeeCode = $requestData["hidEmployeeCode"];
                $targetDate = $requestData["targetDate"];
                $dakokuKubun = $requestData["hidDakokuKubun"];
                $dakokuDateTime = $requestData["hidDakokuTime"];
                $count1 = $requestData["hidCount1"];
                $count2 = $requestData["hidCount2"];
                $count3 = $requestData["hidCount3"];
                $userId = $requestData["hidUserId"];
                $identificationId = $requestData["identificationId"];

                // [B_自動打刻管理F2018]登録
                $this->actionLog("B_自動打刻管理F2018の登録開始");
                if ($kintaiMaster->getByColName('退勤時間設定区分') <> '0') {
                    //『[TMP_店舗別勤怠基本].[退勤時間設定区分] <> 0』の場合に登録
                    $dao->insertBAutoDakokuManagement($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime, $userId);
                }

                if ($requestData['identificationId'] > '') {
                    //[L_認証時顔画像]を更新
                    $this->actionLog("L_認証時顔画像の更新開始");
                    $dao->updateLAuthenticatedFacialImage($kigyoCode, $employeeCode, $dakokuKubun, $dakokuDateTime, $identificationId, $count1, $count2, $count3);
                }
                //OK
                return [true, []];
            });
        } catch (AspitException $e) {
            $this->logger->error("打刻付加情報登録トランザクションに失敗しました。", $e);
            //TODO: このケースは自動リトライ実施＆メール通知無し。実現方法をもうちょっと考える予定。
            $errorResultData = [
                'resultCode'    => DakokuResultCode::DB_ERROR_STEP_2,
                'resultMessage' => '打刻後の実績登録処理に失敗しました。操作をやり直してください。',
                'exeKicked'     => false,
                'shoriId'       => '',
                'batchId'       => '',
            ];
            return [false, $errorResultData];
        }
    }


    /**
     * 不正なデータかどうか判定する処理。
     *
     * 以下の不正データを検出する。
     * ・勤怠締済
     * ・勤怠確認済
     * ・非最新打刻エラー
     * ・不正な出勤打刻
     * ・不正な退勤打刻
     * ・まるめによる不正な退勤打刻データ
     * ・事前打刻のない入店打刻
     * ・出店打刻のない入店打刻
     * ・不正な入店打刻データ(1)
     * ・不正な入店打刻データ(2)
     * ・休憩回数上限による入店打刻不可
     * ・前回打刻と異なる店舗での休憩
     * ・休憩時間の重複
     * ・休憩回数上限による休憩打刻不可
     * ・対になる休憩開始打刻無し
     * ・カウント打刻の連打
     * ・前回打刻と異なる店舗での部署移動
     * ・出店打刻と同一店舗での部署移動
     * ・事前打刻のない部署移動打刻
     * ・不正な部署移動打刻データ
     *
     * ※既存では、TimeRecorderDao->executeTimeRecorderCommon()内に不正データチェックが存在したが、分離実装
     *
     * @param array         $requestData  リクエストデータ
     * @param BaseDakokuDao $dao          タイムレコーダー機能の打刻処理のDao
     * @param ShainSetting  $employeeInfo 社員情報
     * @param KintaiMaster  $kintaiMaster [TMP_店舗別勤怠基本]のデータ
     * @return array [bool $result（処理成否）, array $resultData（処理失敗時、呼び出し元への返却情報）]
     */
    private function validateDakokuData(array $requestData, BaseDakokuDao $dao, ShainSetting $employeeInfo, KintaiMaster $kintaiMaster): array
    {
        //使う変数の取り出し
        //TODO: DakokuDataクラスを使うのをやめて変数にするが、使わない変数は後で消す
        $kigyoCode = $requestData["hidKigyoCode"];
        $employeeCode = $requestData["hidEmployeeCode"];
        $targetDate = $requestData["targetDate"];//TODO: 既存は「nengappi」
        $dakokuKubun = $requestData["hidDakokuKubun"];
        $dakokuDateTime = $requestData["hidDakokuTime"];//TODO: 既存は「dakokuTime」
        $roundTime = $requestData["hidRoundTime"];//まるめ時間
        $count1 = $requestData["hidCount1"];
        $count2 = $requestData["hidCount2"];
        $count3 = $requestData["hidCount3"];
        $dakokuTenpoCode = $requestData["hidTenpoCode"];//打刻店舗CD
        $beforeBushoCode = $requestData["hidBushoCode"];//変更前の部署CD
        $changeBushoCode = $requestData["hidChangeBushoCode"];//変更前の部署CD
        $restMinuteSumMinutes = $requestData["hidRestMinuteSumMinutes"];//休憩支援時間
        $switchTime = $requestData["hidSwitchTime"];//日付切り替え時間
        $switchKubun = $requestData["hidSwitchKubun"];//日付切り替え区分
        $userId = $requestData["hidUserId"];
        $tenpoCode = $employeeInfo->getTenpoCode(); //所属店舗CD
        $bushoCode = $employeeInfo->getBushoCode(); //所属部署CD
        $dakokuTimeWithoutSec = date_create_immutable($dakokuDateTime)->format('Y/m/d H:i');
        $dakokuTimeOnlyTime = date_create_immutable($dakokuDateTime)->format('H:i');
        $errorResultData = [
            'exeKicked' => false,
            'shoriId'   => '',
            'batchId'   => '',
        ];
        try {
            //・勤怠締済？
            if (!$dao->selectValidateShimeFinished($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime, $employeeInfo, $kintaiMaster)) {
                $this->logger->error("validateDakokuData：勤怠締済エラー。従業員【{$employeeCode}】企業【{$kigyoCode}】打刻日時【{$dakokuDateTime}】");
                $dao->updateBTimeRecorderStatusError($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime);
                $errorResultData['resultCode'] = DakokuResultCode::INVALID_DAKOKU_SHIME_FINISHED;
                $errorResultData['resultMessage'] = '勤怠締済のため更新できません。';
                return [false, $errorResultData];
            }

            //・勤怠確認済？
            if (!$dao->selectValidateConfirmed($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime, $employeeInfo, $kintaiMaster)) {
                $this->logger->error("validateDakokuData：勤怠締済エラー。従業員【{$employeeCode}】企業【{$kigyoCode}】打刻日時【{$dakokuDateTime}】");
                $dao->updateBTimeRecorderStatusError($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime);
                $errorResultData['resultCode'] = DakokuResultCode::INVALID_DAKOKU_CONFIRMED;
                $errorResultData['resultMessage'] = '確認済みのため更新できません。';
                return [false, $errorResultData];
            }

            //・非最新打刻エラー？
            if (!$dao->selectValidateLatest($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime, $dakokuKubun, $roundTime, $switchTime)) {
                $this->logger->error("validateDakokuData：非最新打刻エラー。従業員【{$employeeCode}】企業【{$kigyoCode}】打刻日時【{$dakokuDateTime}】");
                $dao->updateBTimeRecorderStatusError($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime);
                $errorResultData['resultCode'] = DakokuResultCode::INVALID_DAKOKU_NOT_LATEST;
                $errorResultData['resultMessage'] = '非最新打刻のため更新できません。';
                return [false, $errorResultData];
            }

            switch ($dakokuKubun) {
                case DakokuKubun::IN:
                    //・不正な出勤打刻？

                    break;
                case DakokuKubun::OUT:
                    //・不正な退勤打刻？

                    //・まるめによる不正な退勤打刻データ？

                    break;
                case DakokuKubun::STORE_IN:
                    //・事前打刻のない入店打刻？

                    //・出店打刻のない入店打刻？

                    //・不正な入店打刻データ(1)？

                    //・不正な入店打刻データ(2)？

                    //・休憩回数上限による入店打刻不可？

                    break;
                case DakokuKubun::STORE_OUT:
                    //出店打刻固有の不正データ検証処理無し
                    break;
                case DakokuKubun::REST_START:
                case DakokuKubun::REST_END:
                case DakokuKubun::REST_MINUTE:
                    //・前回打刻と異なる店舗での休憩？

                    //・休憩時間の重複？

                    //・休憩回数上限による休憩打刻不可？

                    if ($dakokuKubun == DakokuKubun::REST_MINUTE) {
                        //・対になる休憩開始打刻無し？

                    }
                    break;
                case DakokuKubun::COUNT1:
                case DakokuKubun::COUNT2:
                case DakokuKubun::COUNT3:
                    //・カウント打刻の連打？

                    break;
                case DakokuKubun::BUSHO:
                    //・前回打刻と異なる店舗での部署移動？

                    //・出店打刻と同一店舗での部署移動？

                    //・事前打刻のない部署移動打刻？

                    //・不正な部署移動打刻データ？

                    break;
            }

            //OK
            return [true, []];
        } catch (AspitException $e) {
            $this->logger->error("不正なデータかどうか判定に失敗しました。", $e);
            //TODO: このケースは自動リトライ実施＆メール通知無し。実現方法をもうちょっと考える予定。
            $errorResultData['resultCode'] = DakokuResultCode::DB_ERROR_STEP_3;
            $errorResultData['resultMessage'] = '打刻後の実績登録処理に失敗しました。操作をやり直してください。';
            return [false, $errorResultData];
        }
    }


    /**
     * 実績登録トランザクション処理。
     *
     * 以下の登録/更新処理を行う
     * ・[B_勤怠実績F]への登録または更新処理
     * ・[B_応援実績F]への登録または更新処理
     * ・[B_ﾀｲﾑﾚｺｰﾀﾞｰF2018]を「処理ステータス＝9:処理済」にする
     *
     * @param array         $requestData  リクエストデータ
     * @param BaseDakokuDao $dao          タイムレコーダー機能の打刻処理のDao
     * @param ShainSetting  $employeeInfo 社員情報
     * @return array [bool $result（処理成否）, bool $callExe（人件費計算呼び出し要否）, array $resultData（処理失敗または$callExe=false時、呼び出し元への返却情報）]
     */
    private function executeTransInsertKintai(array $requestData, BaseDakokuDao $dao, ShainSetting $employeeInfo): array
    {
        //使う変数の取り出し
        //TODO: DakokuDataクラスを使うのをやめて変数にするが、使わない変数は後で消す
        $kigyoCode = $requestData["hidKigyoCode"];
        $employeeCode = $requestData["hidEmployeeCode"];
        $targetDate = $requestData["targetDate"];//TODO: 既存は「nengappi」
        $dakokuKubun = $requestData["hidDakokuKubun"];
        $dakokuDateTime = $requestData["hidDakokuTime"];//TODO: 既存は「dakokuTime」
        $roundTime = $requestData["hidRoundTime"];//まるめ時間
        $count1 = $requestData["hidCount1"];
        $count2 = $requestData["hidCount2"];
        $count3 = $requestData["hidCount3"];
        $dakokuTenpoCode = $requestData["hidTenpoCode"];//打刻店舗CD
        $beforeBushoCode = $requestData["hidBushoCode"];//変更前の部署CD
        $changeBushoCode = $requestData["hidChangeBushoCode"];//変更前の部署CD
        $restMinuteSumMinutes = $requestData["hidRestMinuteSumMinutes"];//休憩支援時間
        $switchTime = $requestData["hidSwitchTime"];//日付切り替え時間
        $switchKubun = $requestData["hidSwitchKubun"];//日付切り替え区分
        $userId = $requestData["hidUserId"];
        $tenpoCode = $employeeInfo->getTenpoCode(); //所属店舗CD
        $bushoCode = $employeeInfo->getBushoCode(); //所属部署CD
        $dakokuTimeWithoutSec = date_create_immutable($dakokuDateTime)->format('Y/m/d H:i');
        $dakokuTimeOnlyTime = date_create_immutable($dakokuDateTime)->format('H:i');
        try {
            //打刻区分に応じた実績登録トランザクション処理
            switch ($dakokuKubun) {
                case DakokuKubun::IN:
                    //・出勤打刻
                    //TODO: 実績登録トランザクション処理の実装
                    $resultData = ['resultCode' => DakokuResultCode::SUCCESS, 'resultMessage' => '', 'exeKicked' => false, 'shoriId' => '', 'batchId' => ''];
                    break;
                case DakokuKubun::OUT:
                    //・退勤打刻
                    //TODO: 実績登録トランザクション処理の実装
                    $resultData = ['resultCode' => DakokuResultCode::SUCCESS, 'resultMessage' => '', 'exeKicked' => false, 'shoriId' => '', 'batchId' => ''];
                    break;
                case DakokuKubun::STORE_IN:
                    //・入店打刻
                    //TODO: 実績登録トランザクション処理の実装
                    $resultData = ['resultCode' => DakokuResultCode::SUCCESS, 'resultMessage' => '', 'exeKicked' => false, 'shoriId' => '', 'batchId' => ''];
                    break;
                case DakokuKubun::STORE_OUT:
                    //・出店打刻
                    if ($count1 > 0 || $count2 > 0 || $count3 > 0) {
                        //退店時かつカウント打刻と同時の場合、カウント処理のみ行う
                        //TODO: 実績登録トランザクション処理の実装
                        $resultData = ['resultCode' => DakokuResultCode::SUCCESS, 'resultMessage' => '', 'exeKicked' => false, 'shoriId' => '', 'batchId' => ''];
                    } else {
                        //何もしない（入店打刻とペアで処理を行う）
                        $resultData = ['resultCode' => DakokuResultCode::SUCCESS, 'resultMessage' => '', 'exeKicked' => false, 'shoriId' => '', 'batchId' => ''];
                    }
                    break;
                case DakokuKubun::REST_START:
                    //・休憩開始
                    //TODO: 実績登録トランザクション処理の実装
                    $resultData = ['resultCode' => DakokuResultCode::SUCCESS, 'resultMessage' => '', 'exeKicked' => false, 'shoriId' => '', 'batchId' => ''];
                    break;
                case DakokuKubun::REST_END:
                    //・休憩終了
                    //TODO: 実績登録トランザクション処理の実装
                    $resultData = ['resultCode' => DakokuResultCode::SUCCESS, 'resultMessage' => '', 'exeKicked' => false, 'shoriId' => '', 'batchId' => ''];
                    break;
                case DakokuKubun::REST_MINUTE:
                    //・休憩（５分休憩などの分数指定）
                    //TODO: 実績登録トランザクション処理の実装
                    $resultData = ['resultCode' => DakokuResultCode::SUCCESS, 'resultMessage' => '', 'exeKicked' => false, 'shoriId' => '', 'batchId' => ''];
                    break;
                case DakokuKubun::COUNT1:
                case DakokuKubun::COUNT2:
                case DakokuKubun::COUNT3:
                    //・カウント1～3
                    //TODO: 実績登録トランザクション処理の実装
                    $resultData = ['resultCode' => DakokuResultCode::SUCCESS, 'resultMessage' => '', 'exeKicked' => false, 'shoriId' => '', 'batchId' => ''];
                    break;
                case DakokuKubun::BUSHO:
                    //・部署移動
                    //TODO: 実績登録トランザクション処理の実装
                    $resultData = ['resultCode' => DakokuResultCode::SUCCESS, 'resultMessage' => '', 'exeKicked' => false, 'shoriId' => '', 'batchId' => ''];
                    break;
                default:
                    //不正な打刻区分
                    throw new AspitUnimplementedException();
            }

            //TODO: 打刻データの処理ステータスを更新
            switch ($dakokuKubun) {
                case DakokuKubun::STORE_IN:
                    // 入店打刻の場合 ⇒ ペアとなる出店打刻も一緒に処理フラグ更新を行う
                    if ($resultData['resultCode'] == DakokuResultCode::SUCCESS) {
                        $dao->updateBTimeRecorderStatusAllFinished($kigyoCode, $employeeCode, $targetDate);
                    } else {
                        $dao->updateBTimeRecorderStatusAllError($kigyoCode, $employeeCode, $targetDate);
                    }
                    break;
                case DakokuKubun::STORE_OUT:
                    // 出店打刻の場合 ⇒ 処理フラグを未処理のままにする(次回打刻が入店以外の場合強制的にエラー打刻となる)
                    break;
                default:
                    //上記以外の打刻の場合、処理結果に応じて更新
                    if ($resultData['resultCode'] == DakokuResultCode::SUCCESS) {
                        $dao->updateBTimeRecorderStatusFinished($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime);
                    } else {
                        $dao->updateBTimeRecorderStatusError($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime);
                    }
                    if ($dakokuKubun == DakokuKubun::OUT) {
                        //退勤打刻の場合 ⇒ 未処理の打刻データを残さないようにする(※エラーとする)
                        $dao->updateBTimeRecorderStatusAllError($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime);
                    }
                    break;
            }

            if ($resultData['resultCode'] != DakokuResultCode::SUCCESS) {
                //処理中断
                return [false, false, $resultData];
            }

            //人件費計算呼び出し要否の判定
            $callExe = false;
            switch ($dakokuKubun) {
                case DakokuKubun::OUT:
                    //退勤打刻の場合、人件費計算呼び出し要
                    $callExe = true;
                    break;
                case DakokuKubun::COUNT1:
                case DakokuKubun::COUNT2:
                case DakokuKubun::COUNT3:
                    if ($dao->selectIsAlreadyFinishWork($kigyoCode, $employeeCode, $targetDate)) {
                        //退勤後に行われたカウント打刻の場合、人件費計算呼び出し要
                        $callExe = true;
                    }
                    break;
            }

            //OK
            return [true, $callExe, $resultData];
        } catch (AspitException $e) {
            $this->logger->error("実績登録トランザクションに失敗しました。", $e);
            //TODO: このケースは自動リトライ実施＆メール通知無し。実現方法をもうちょっと考える予定。
            $errorResultData = [
                'resultCode'    => DakokuResultCode::DB_ERROR_STEP_4,
                'resultMessage' => '打刻後の実績登録処理に失敗しました。操作をやり直してください。',
                'exeKicked'     => false,
                'shoriId'       => '',
                'batchId'       => '',
            ];
            return [false, false, $errorResultData];
        }
    }

    /**
     * 人件費計算呼び出し前処理。
     *
     * 以下の登録/更新処理を行う
     * ・[TMP_日別店舗別単価時間設定]への登録
     * ・[WB_勤怠実績ﾃﾞｰﾀ更新F]への登録
     *
     * @param array         $requestData リクエストデータ
     * @param BaseDakokuDao $dao         タイムレコーダー機能の打刻処理のDao
     * @return array [bool $result（処理成否）, array $resultData（処理失敗時、呼び出し元への返却情報）]
     */
    private function preCallKickExeKintai2Batch(array $requestData, BaseDakokuDao $dao, ShainSetting $employeeInfo): array
    {
        //使う変数の取り出し
        $kigyoCode = $requestData["hidKigyoCode"];
        $employeeCode = $requestData["hidEmployeeCode"];
        $targetDate = $requestData["targetDate"];
        $dakokuTenpoCode = $requestData["hidTenpoCode"];//打刻店舗CD
        $dakokuDateTime = $requestData["hidDakokuTime"];
        $tenpoCode = $employeeInfo->getTenpoCode(); //所属店舗CD
        $bushoCode = $employeeInfo->getBushoCode(); //所属部署CD
        try {
            //[TMP_日別店舗別単価時間設定]への登録
            $dao->insertTankaTimeConfig($kigyoCode, $dakokuTenpoCode, $targetDate, self::RESTRICTED_LOGON_KEY);

            //[WB_勤怠実績ﾃﾞｰﾀ更新F]への登録
            $dao->insertWorkKintaiDataUpdate_for_preCallKickExeKintai2Batch($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime, $tenpoCode, $bushoCode);

            //OK
            return [true, []];
        } catch (AspitException $e) {
            $this->logger->error("人件費計算呼び出し前処理に失敗しました。", $e);
            //TODO: このケースは自動リトライ実施＆メール通知あり。実現方法をもうちょっと考える予定。
            $errorResultData['resultCode'] = DakokuResultCode::DB_ERROR_STEP_5;
            $errorResultData['resultMessage'] = '実績登録後の人件費計算でエラーが発生しました。後ほど勤怠入力画面で強制更新を行ってください。';
            $errorResultData = [
                'resultCode'    => DakokuResultCode::DB_ERROR_STEP_5,
                'resultMessage' => '実績登録後の人件費計算でエラーが発生しました。後ほど勤怠入力画面で強制更新を行ってください。',
                'exeKicked'     => false,
                'shoriId'       => '',
                'batchId'       => '',
            ];
            return [false, $errorResultData];
        }
    }


    /**
     * 人件費計算呼び出し処理。
     *
     * ・[L_勤怠共通管理F]への登録を行う
     * ・勤怠共通バッチ「Kintai2Batch.exe」を呼び出す
     *
     * @param array         $requestData リクエストデータ
     * @param BaseDakokuDao $dao         タイムレコーダー機能の打刻処理のDao
     * @return array 呼び出し元への返却情報
     */
    private function executeKickExeKintai2Batch(array $requestData, BaseDakokuDao $dao): array
    {
        //TODO: 実装内容の再検討
        //人件費計算処理呼び出し
        $criteria = new PersonalCostCriteria([
            'createDateTime' => $requestData["hidDakokuTime"],
            'kigyoCode'      => $requestData["hidKigyoCode"],
            'shainCode'      => $requestData["hidEmployeeCode"],
            'nengappi'       => $requestData["targetDate"],
            'dakokuKubun'    => $requestData["hidDakokuKubun"],
            'dakokuTime'     => $requestData["hidDakokuTime"],
            'roundTime'      => $requestData["hidRoundTime"],
            'exeStartKubun'  => "2",
        ]);
        if ($requestData['retryCount'] > 0) {
            //実際のリトライの制御はJS側で行う
            $this->logger->debug("バッチ起動リトライ{$requestData['retryCount']}回目");
        }
        $result = $this->kickExeKintai2Batch($dao, $criteria);

        //処理成否判定
        if ($result['resultCode'] == KintaiCommonResultCode::FINISH) {
            //OK
            return [
                'resultCode'    => DakokuResultCode::SUCCESS,
                'resultMessage' => '',
                'exeKicked'     => true,
                'shoriId'       => $result['shoriId'],
                'batchId'       => $result['batchId'],
            ];
        } else {
            $this->logger->error('人件費計算呼び出し処理に失敗しました。' . $result['resultMessage']);
            //TODO: このケースは自動リトライ実施＆メール通知あり。実現方法をもうちょっと考える予定。
            return [
                'resultCode'    => DakokuResultCode::KICK_EXE_ERROR,
                'resultMessage' => '実績登録後の人件費計算でエラーが発生しました。後ほど勤怠入力画面で強制更新を行ってください。',
                'exeKicked'     => false,
                'shoriId'       => '',
                'batchId'       => '',
            ];
        }
    }

    /**
     * タイムレコーダー用アクションログへの出力処理。
     *
     * 既存互換動作となるように呼び出しておく。
     *
     * @param string $message ログ本文
     */
    private function actionLog(string $message)
    {
        $this->actionLogger->writeLog($message);
    }
    //endregion
}
