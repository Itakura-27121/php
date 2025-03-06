<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai;

//インポート
use App\Common\Dao\Food\Kintai\BaseDakokuDao;
use App\Common\Enum\Food\Kintai\DakokuResultCode;
use App\Common\Enum\Food\Kintai\KintaiCommonResultCode;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\Food\Kintai\PersonalCostCriteria;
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
    /** @var AspitActionLogForTimeRecorder */
    private $actionLogger;

    //region TODO: 後で削除するメモ

    private $_restrictedLogonKey = 'timeRecorderId';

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
        $dao->setRestrictedLogonKey($this->_restrictedLogonKey);
        $request = $this->request->getData() + ["isLocal" => false, "identificationId" => '', "retryCount" => 0];
        $request["targetDate"] = $request["hidYesterdayFlg"] ? $request["hidYesterday"] : $request["hidToday"];

        //◆◆◆ 打刻の共通処理呼び出し ◆◆◆
        $resultData = $this->executeDakokuLogic($request, $dao);

        //戻り値の変換
        $errorType = "0"; //TODO:$resultData['resultCode']から変換、もしくは$resultCodeへ実装変更
        $message = $resultData['resultMessage'];
        $errorInfo = compact('errorType', 'message');
        $isUpdateKintai = $resultData['callExe'] ? '1' : '0';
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
     * 'callExe'       => 人件費計算処理呼び出し有無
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

        //・打刻付加情報登録トランザクション
        list($result, $resultData) = $this->executeTransInsertDakokuAppend($requestData, $dao);
        if (!$result) {
            return $resultData;
        }

        //・不正なデータかどうか判定
        list($result, $resultData) = $this->validateDakokuData($requestData, $dao);
        if (!$result) {
            return $resultData;
        }

        //・実績登録トランザクション
        list($result, $callExe, $resultData) = $this->executeTransInsertKintai($requestData, $dao);
        if (!$result) {
            return $resultData;
        }

        if ($callExe) {
            //・人件費計算呼び出し前処理
            list($result, $resultData) = $this->preCallKickExeKintai2Batch($requestData, $dao);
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
            'callExe' => false,
            'shoriId' => '',
            'batchId' => '',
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
            return [true, ['resultCode' => DakokuResultCode::SUCCESS, 'resultMessage' => '', 'callExe' => false, 'shoriId' => '', 'batchId' => '']];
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
            $errorResultData['resultCode'] = DakokuResultCode::DB_ERROR_STEP_1;
            $errorResultData['resultMessage'] = '打刻登録に失敗しました。操作をやり直してください。';
            return [false, $errorResultData];
        }
    }


    /**
     * 打刻付加情報登録トランザクション処理。
     *
     * 以下のテーブルへの登録を行う
     * ・[B_自動打刻管理F2018]
     * ・[L_認証時顔画像]
     *
     * @param array         $requestData リクエストデータ
     * @param BaseDakokuDao $dao         タイムレコーダー機能の打刻処理のDao
     * @return array [bool $result（処理成否）, array $resultData（処理失敗時、呼び出し元への返却情報）]
     */
    private function executeTransInsertDakokuAppend(array $requestData, BaseDakokuDao $dao): array
    {
        try {
            return $this->transaction(function () use ($requestData, $dao) {
                // [B_自動打刻管理F2018]登録
                $this->actionLog("B_自動打刻管理F2018の登録開始");
                $dao->insertBAutoDakokuManagement($requestData);

                if ($requestData['identificationId'] > '') {
                    //[L_認証時顔画像]を更新
                    $this->actionLog("L_認証時顔画像の更新開始");
                    $dao->updateLAuthenticatedFacialImage($requestData);

                }
                //OK
                return [true, []];
            });
        } catch (AspitException $e) {
            $this->logger->error("打刻付加情報登録トランザクションに失敗しました。", $e);
            //TODO: このケースは自動リトライ実施＆メール通知無し。実現方法をもうちょっと考える予定。
            $errorResultData['resultCode'] = DakokuResultCode::DB_ERROR_STEP_2;
            $errorResultData['resultMessage'] = '打刻後の実績登録処理に失敗しました。操作をやり直してください。';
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
     * @param array         $requestData リクエストデータ
     * @param BaseDakokuDao $dao         タイムレコーダー機能の打刻処理のDao
     * @return array [bool $result（処理成否）, array $resultData（処理失敗時、呼び出し元への返却情報）]
     */
    private function validateDakokuData(array $requestData, BaseDakokuDao $dao): array
    {
        try {
            //TODO: 実装する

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
     * @param array         $requestData リクエストデータ
     * @param BaseDakokuDao $dao         タイムレコーダー機能の打刻処理のDao
     * @return array [bool $result（処理成否）, bool $callExe（人件費計算呼び出し要否）, array $resultData（処理失敗または$callExe=false時、呼び出し元への返却情報）]
     */
    private function executeTransInsertKintai(array $requestData, BaseDakokuDao $dao): array
    {
        try {
            //TODO: 実装する
            $callExe = 1 > 0;

            //OK
            return [true, $callExe, ['resultCode' => DakokuResultCode::SUCCESS, 'resultMessage' => '', 'callExe' => $callExe, 'shoriId' => '', 'batchId' => '']];
        } catch (AspitException $e) {
            $this->logger->error("実績登録トランザクションに失敗しました。", $e);
            //TODO: このケースは自動リトライ実施＆メール通知無し。実現方法をもうちょっと考える予定。
            $errorResultData['resultCode'] = DakokuResultCode::DB_ERROR_STEP_4;
            $errorResultData['resultMessage'] = '打刻後の実績登録処理に失敗しました。操作をやり直してください。';
            return [false, $errorResultData];
        }
    }


    /**
     * 人件費計算呼び出し前処理。
     *
     * 以下の登録/更新処理を行う
     * ・[TMP_日別店舗別単価時間設定]への登録
     * ・[WB_勤怠実績ﾃﾞｰﾀ更新F]への登録
     * ・[L_勤怠共通管理F]への登録
     *
     * @param array         $requestData リクエストデータ
     * @param BaseDakokuDao $dao         タイムレコーダー機能の打刻処理のDao
     * @return array [bool $result（処理成否）, array $resultData（処理失敗時、呼び出し元への返却情報）]
     */
    private function preCallKickExeKintai2Batch(array $requestData, BaseDakokuDao $dao): array
    {
        try {
            //TODO: 実装する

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
                'callExe'       => false,
                'shoriId'       => '',
                'batchId'       => '',
            ];
            return [false, $errorResultData];
        }
    }


    /**
     * 人件費計算呼び出し処理。
     *
     * 勤怠共通バッチ「Kintai2Batch.exe」を呼び出す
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
                'callExe'       => true,
                'shoriId'       => $result['shoriId'],
                'batchId'       => $result['batchId'],
            ];
        } else {
            $this->logger->error('人件費計算呼び出し処理に失敗しました。' . $result['resultMessage']);
            //TODO: このケースは自動リトライ実施＆メール通知あり。実現方法をもうちょっと考える予定。
            return [
                'resultCode'    => DakokuResultCode::KICK_EXE_ERROR,
                'resultMessage' => '実績登録後の人件費計算でエラーが発生しました。後ほど勤怠入力画面で強制更新を行ってください。',
                'callExe'       => true,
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
