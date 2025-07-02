<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai;

//インポート
use App\Common\Dao\Food\Kintai\BaseDakokuDao;
use App\Common\Enum\ConnectionNo;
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
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitKintaiController;
use DateTime;
use Exception;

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
 * @version  Rev 25.7.2   V2A9-1094 勤怠打刻の反映処理改修の件（s-1357） エラーメッセージ変更 by 松本
 */
abstract class BaseDakokuController extends BaseAspitKintaiController
{
    //region クラス定数・クラス変数
    /** @const string 制限ログオンキー */
    private const RESTRICTED_LOGON_KEY = 'timeRecorderId';

    /** @var AspitActionLogForTimeRecorder タイムレコーダー用のアクションログLogger */
    private $actionLogger;
    //endregion

    //region サブクラスから呼び出されるメソッド
    /**
     * 打刻の共通処理。
     *
     * 「Tbf230Controller->updateDakokuData()」と「TimeRecorderApiController->_updateDakokuData()」から呼び出される想定。
     *
     * ○リクエストデータについて
     * [
     * 'hidKigyoCode'                => 企業CD
     * 'hidTenpoCode'                => 店舗CD
     * 'hidEmployeeCode'             => 社員CD
     * 'targetDate'                  => 対象日付
     * 'hidDakokuKubun'              => 打刻区分
     * 'hidDakokuTime'               => 打刻日時（yyyy/MM/dd HH:mm）
     * 'hidRoundTime'                => まるめ時間（HH:mm）
     * 'hidChangeBushoCode'          => 変更部署CD
     * 'hidSwitchTime'               => 日付切り替え時間
     * 'hidSwitchKubun'              => 休憩時間まるめ区分
     * 'hidUserId'                   => ユーザID
     * 'isLocal'                     => ローカルタイムレコーダーの場合true
     * 'hidRestMinuteSumMinutes'     => 休憩支援時間（n分）
     * 'hidCount1'                   => カウント1
     * 'hidCount2'                   => カウント2
     * 'hidCount3'                   => カウント3
     * 'identificationId'            => [L_認証時顔画像].[identification_id]
     * 'hidSelectedEmployeeDateTime' => 従業員選択時のシステム日時
     * 'step'                        => ステップ（初回は0、リトライ時は返却情報から引き継ぎ）
     * 'retryCount'                  => リトライ回数（初回は0。ログ出力用）
     * 'remainingRetry'              => リトライ残有無（※ステップ進捗無し、リトライ残無しでエラーになると、リトライオーバー）
     * ]
     *
     * ○呼び出し元への返却情報について
     * [
     * 'resultCode'    => 打刻結果コード
     * 'resultMessage' => 打刻結果メッセージ
     * 'exeKicked'     => 人件費計算処理呼び出し有無
     * 'shoriId'       => [L_勤怠共通管理F].[処理ID]
     * 'batchId'       => [Z_バッチ起動サービス管理].[処理ID]
     * 'step'          => 返却ステップ（step＜999の場合リトライ可、step＝999の場合リトライ不可）
     * ]
     *
     * @param array         $requestData リクエストデータ
     * @param BaseDakokuDao $dao         タイムレコーダー機能の打刻処理のDao
     * @return array 呼び出し元への返却情報
     */
    protected function executeDakokuLogic(array $requestData, BaseDakokuDao $dao): array
    {
        $requestData = $requestData + ['hidKigyoCode' => '', 'hidTenpoCode' => '', 'hidEmployeeCode' => '', 'targetDate' => '', 'hidDakokuKubun' => '', 'hidDakokuTime' => '', 'hidRoundTime' => '', 'hidBushoCode' => '', 'hidChangeBushoCode' => '', 'hidSwitchTime' => '', 'hidSwitchKubun' => '', 'hidUserId' => '', 'hidRestMinuteSumMinutes' => '', 'hidCount1' => '', 'hidCount2' => '', 'hidCount3' => '', 'identificationId' => '', 'hidSelectedEmployeeDateTime' => '', 'step' => 0, 'retryCount' => 0, 'remainingRetry' => 0];

        //・ロガー取得
        $this->actionLogger = $this->logger->getActionLogObjectForTimeRecorder($requestData["hidKigyoCode"], $requestData["hidTenpoCode"], $requestData["isLocal"]);

        if ($requestData['retryCount'] > 0) {
            //実際のリトライの制御は呼び出し側（JS/ローカルタイムレコーダー）側で行う
            $this->logger->info("打刻処理リトライ実行{$requestData['retryCount']}回目：Step＝{$requestData['step']}");
        }

        //Step1・不正な要求かどうか判定（※Step2の前提）
        if ($requestData['step'] <= 2) {
            list($result, $resultData) = $this->validateDakokuRequest($requestData);
            if (!$result) {
                return $resultData;
            }
        }
        $requestData['targetDate'] = date_create_immutable($requestData['targetDate'])->format('Y/m/d');
        $requestData['dakokuDateTime'] = date_create_immutable($requestData['hidDakokuTime']);

        //Step1.5・リクエストデータの変更前部署CDは信頼ならないので、直前処理済み打刻の部署CDをここで取得して上書きする
        $requestData['hidBushoCode'] = $dao->selectBeforeBushoCodeFromBTimeRecorder($requestData);
        //Step1.6・データの書き換え
        switch ($requestData['hidDakokuKubun']) {
            case DakokuKubun::STORE_OUT:
                //退店打刻の場合、部署移動を無効とする
                $requestData['hidChangeBushoCode'] = $requestData["hidBushoCode"];
            case DakokuKubun::COUNT1:
            case DakokuKubun::COUNT2:
            case DakokuKubun::COUNT3:
                //カウント打刻に部署移動が含まれる場合、打刻区分を部署移動にし、まるめ時間を上書きする
                if ($requestData['hidChangeBushoCode'] !== $requestData['hidBushoCode']) {
                    $requestData['hidDakokuKubun'] = DakokuKubun::BUSHO;
                    $requestData['hidRoundTime'] = $dao->selectGetBushoRoundTime($requestData);
                }
                break;
        }

        //Step2・打刻登録トランザクション
        if ($requestData["step"] <= 2) {
            list($result, $resultData) = $this->executeTransInsertDakoku($requestData, $dao);
            if (!$result) {
                return $resultData;
            }
        }

        //Step3・後続処理のために社員情報と勤怠基本マスタ情報取得（※リトライ時も呼ぶ）
        list($result, $resultData, $employeeInfo, $kintaiMaster) = $this->selectMasterInfoList($requestData, $dao);
        if (!$result) {
            return $resultData;
        }

        //Step4・打刻付加情報登録トランザクション
        if ($requestData['step'] <= 4) {
            list($result, $resultData) = $this->executeTransInsertDakokuAppend($requestData, $dao, $kintaiMaster);
            if (!$result) {
                return $resultData;
            }
        }

        //Step5・不正なデータかどうか判定（※Step6の前提）
        if ($requestData['step'] <= 6) {
            list($result, $resultData) = $this->validateDakokuData($requestData, $dao, $employeeInfo, $kintaiMaster);
            if (!$result) {
                return $resultData;
            }
        }

        //Step6・実績登録トランザクション
        if ($requestData['step'] <= 6) {
            list($result, $callExe, $resultData) = $this->executeTransInsertKintai($requestData, $dao, $employeeInfo);
            if (!$result) {
                return $resultData;
            }
            if (!$callExe) {
                //正常終了
                return $resultData;
            }
        }

        //Step7・人件費計算呼び出し前処理
        if ($requestData['step'] <= 7) {
            list($result, $resultData) = $this->preCallKickExeKintai2Batch($requestData, $dao, $employeeInfo);
            if (!$result) {
                return $resultData;
            }
        }

        //Step8・人件費計算呼び出し処理 =＞ 結果応答
        return $this->executeKickExeKintai2Batch($requestData, $dao);
    }
    //endregion

    //region 内部用のprivateメソッド

    /**
     * Step1・不正な要求かどうか判定する処理。
     *
     * 以下の不正要求を検出する。
     * ・二重打刻
     * ・不正パラメータ
     * データ内容の不整合については、後続処理のvalidateDakokuData()で対応する
     *
     * @param array $requestData リクエストデータ
     * @return array [bool $result（処理成否）, array $resultData（処理失敗時、呼び出し元への返却情報）]
     */
    private function validateDakokuRequest(array $requestData): array
    {
        $this->logger->debug('validateDakokuRequest：Step1・不正な要求かどうか判定する処理');
        $errorResultData = [
            'exeKicked' => false,
            'shoriId'   => '',
            'batchId'   => '',
            'step'      => 999,
        ];
        try {
            //・不正パラメータ判定
            $errorResultData['resultCode'] = DakokuResultCode::INVALID_PARAMETER;
            $errorResultData['resultMessage'] = 'データ不正のため打刻情報の登録に失敗しました。';
            if ($requestData["hidKigyoCode"] === '' || $requestData["hidKigyoCode"] === '0') {
                $this->logger->error("validateDakokuRequest:企業CDが設定されていません。");
                return [false, $errorResultData];
            }
            if ($requestData["hidTenpoCode"] === '' || $requestData["hidTenpoCode"] === '0') {
                $this->logger->error("validateDakokuRequest:店舗CDが設定されていません。");
                return [false, $errorResultData];
            }
            if ($requestData["hidEmployeeCode"] === '' || $requestData["hidEmployeeCode"] === '0') {
                $this->logger->error("validateDakokuRequest:社員CDが設定されていません。");
                return [false, $errorResultData];
            }
            if ($requestData["targetDate"] === '') {
                $this->logger->error("validateDakokuRequest:打刻日付が設定されていません。");
                return [false, $errorResultData];
            }
            //例）「2025/03/14」のような年月日フォーマットかどうか確認
            if (!$this->validateDateTimeFormat($requestData["targetDate"], 'Y/m/d')) {
                $this->logger->error("validateDakokuRequest:打刻日付の設定が不正です。");
                return [false, $errorResultData];
            }
            if ($requestData["hidDakokuTime"] === '') {
                $this->logger->error("validateDakokuRequest:打刻時刻が設定されていません。");
                return [false, $errorResultData];
            }
            //例）「2025/03/14 13:08:08」のような年月日時分秒フォーマットかどうか確認
            if (!$this->validateDateTimeFormat($requestData["hidDakokuTime"], 'Y/m/d H:i:s')) {
                $this->logger->error("validateDakokuRequest:打刻時刻の設定が不正です。");
                return [false, $errorResultData];
            }
            if ($requestData["hidDakokuKubun"] === '') {
                $this->logger->error("validateDakokuRequest:打刻区分が設定されていません。");
                return [false, $errorResultData];
            }
            switch ($requestData["hidDakokuKubun"]) {
                case DakokuKubun::IN: //出勤
                case DakokuKubun::OUT: //退勤
                case DakokuKubun::STORE_IN: //入店
                case DakokuKubun::STORE_OUT: //退店
                case DakokuKubun::REST_START: //休憩開始
                case DakokuKubun::REST_END: //休憩終了
                case DakokuKubun::REST_MINUTE: //休憩(分数指定)
                case DakokuKubun::COUNT1: //カウント1
                case DakokuKubun::COUNT2: //カウント2
                case DakokuKubun::COUNT3: //カウント3
                case DakokuKubun::BUSHO: //部署移動
                    //ＯＫ
                    break;
                default:
                    //ＮＧ
                    $this->logger->error("validateDakokuRequest:打刻区分が不正です。：{$requestData["hidDakokuKubun"]}");
                    return [false, $errorResultData];
            }

            //OK
            return [true, []];
        } catch (Exception $e) {
            $message = 'validateDakokuRequest:不正な要求かどうか判定に失敗しました。';
            if ($requestData["remainingRetry"] || $requestData['step'] < 1) {
                $message .= 'リトライを実施します。';
                $responseStep = 1;
            } else {
                //リトライオーバー（メール通知なし）
                $message .= 'リトライオーバーです。';
                $responseStep = 999;
            }
            $this->logger->error($message . "\r\n" . $e);
            $errorResultData['resultCode'] = DakokuResultCode::DB_ERROR_STEP_1;
            $errorResultData['resultMessage'] = '打刻登録に失敗しました。操作をやり直してください。';
            $errorResultData['step'] = $responseStep;
            return [false, $errorResultData];
        }
    }

    /**
     * Step2・打刻登録トランザクション処理。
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
        $this->logger->debug('executeTransInsertDakoku：Step2・打刻登録トランザクション処理');
        try {
            //使う変数の取り出し
            $kigyoCode = $requestData['hidKigyoCode'];
            $employeeCode = $requestData['hidEmployeeCode'];
            $targetDate = $requestData["targetDate"];
            $dakokuKubun = $requestData['hidDakokuKubun'];
            $dakokuDateTime = $requestData['dakokuDateTime']->format('Y/m/d H:i:s');
            $this->actionLog("社員CD[$employeeCode] 打刻処理開始");

            // [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018]登録
            $this->actionLog("B_ﾀｲﾑﾚｺｰﾀﾞｰF2018の登録開始");
            //登録用データを整理する
            $list = [];

            // 部署移動あり、または部署移動打刻（※部署移動レコードを先に登録する）
            if ($requestData['hidChangeBushoCode'] !== $requestData['hidBushoCode'] || $dakokuKubun === DakokuKubun::BUSHO) {
                $list[] = ['dakokuKubun' => DakokuKubun::BUSHO, 'countNum' => '0'];
                //※既存のログを敢えてそのままの文言で出力
                $this->logger->info("TimeRecorderDao->insertB_TimeRecorder_F：help10715：(hidBushoCode, hidChangeBushoCode) [企業CD:$kigyoCode, 社員CD:$employeeCode] {$requestData['hidBushoCode']}, {$requestData['hidChangeBushoCode']}");
            }

            //打刻区分ごとの登録
            switch ($dakokuKubun) {
                case DakokuKubun::REST_MINUTE:
                    // 打刻区分が休憩支援の場合：休憩分数をカウントへ
                    $list[] = ['dakokuKubun' => $dakokuKubun, 'countNum' => $requestData['hidRestMinuteSumMinutes']];
                    break;
                case DakokuKubun::COUNT1:
                case DakokuKubun::COUNT2:
                case DakokuKubun::COUNT3:
                case DakokuKubun::BUSHO:
                    //打刻区分がカウント1～３、部署移動の場合、次処理へ
                    break;
                default:
                    //その他の場合：カウント、部署移動を含めた打刻の確定
                    $list[] = ['dakokuKubun' => $dakokuKubun, 'countNum' => '0'];
                    break;
            }

            // カウント１有り、またはカウント１打刻
            if ($requestData['hidCount1'] > 0 || $dakokuKubun === DakokuKubun::COUNT1) {
                $list[] = ['dakokuKubun' => DakokuKubun::COUNT1, 'countNum' => $requestData['hidCount1']];
            }
            // カウント２有り、またはカウント２打刻
            if ($requestData['hidCount2'] > 0 || $dakokuKubun === DakokuKubun::COUNT2) {
                $list[] = ['dakokuKubun' => DakokuKubun::COUNT2, 'countNum' => $requestData['hidCount2']];
            }
            // カウント３有り、またはカウント３打刻
            if ($requestData["hidCount3"] > 0 || $dakokuKubun === DakokuKubun::COUNT3) {
                $list[] = ['dakokuKubun' => DakokuKubun::COUNT3, 'countNum' => $requestData["hidCount3"]];
            }

            //★★★登録トランザクション
            $inserted = $this->transaction(function () use ($requestData, $dao, $list) {
                //[B_ﾀｲﾑﾚｺｰﾀﾞｰF2018]の登録処理及び、登録条件と合致する[B_ﾀｲﾑﾚｺｰﾀﾞｰF2018].[受信日時]のリスト取得
                return $dao->insertBTimeRecorder_For_executeTransInsertDakoku($requestData, $list);
            }, ConnectionNo::KINTAI);

            $listCount = count($list);
            if (count($inserted) > $listCount) {
                //連打の可能性アリ
                $receiveDateTime = date_create_immutable($inserted[$listCount - 1]);
                $beforeDateTime = date_create_immutable($inserted[$listCount]);
                $dateInterval = $beforeDateTime->diff($receiveDateTime, true);
                $this->logger->debug("executeTransInsertDakoku：連打打刻の疑惑。従業員【{$employeeCode}】企業【{$kigyoCode}】打刻日時【{$dakokuDateTime}】：{$dateInterval->format('%y/%m/%d %h:%i:%s.%F')}\r\nbeforeDateTime ：{$beforeDateTime->format('Y/m/d H:i:s.u')}\r\nreceiveDateTime：{$receiveDateTime->format('Y/m/d H:i:s.u')}");
                if ($dateInterval->y === 0 &&
                    $dateInterval->m === 0 &&
                    $dateInterval->d === 0 &&
                    $dateInterval->h === 0 &&
                    $dateInterval->i === 0 &&
                    $dateInterval->s === 0 &&
                    $dateInterval->f < 0.1) {
                    //差が100ms未満→連打を検出：[B_ﾀｲﾑﾚｺｰﾀﾞｰF2018]登録についてはこのまま行うが、後続処理を行わないように中断する。
                    //※意図しない連打と考えられるため応答を返さない＝resultMessageは空
                    $this->logger->error("executeTransInsertDakoku：多重打刻検出につき処理中断。従業員【{$employeeCode}】企業【{$kigyoCode}】打刻日時【{$dakokuDateTime}】");
                    $dao->updateBTimeRecorderStatusError($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime, $inserted[$listCount - 1]);
                    $errorResultData = [
                        'resultCode'    => DakokuResultCode::INVALID_DAKOKU_REPEATED,
                        'resultMessage' => '',
                        'exeKicked'     => false,
                        'shoriId'       => '',
                        'batchId'       => '',
                        'step'          => 999,
                    ];
                    return [false, $errorResultData];
                }
            }
            //OK
            return [true, []];
        } catch (AspitException $e) {
            if ($e->getCode() == CODE_SQL_DUPLICATE_KEY) {
                //キー重複が起きるのは『INSERT INTO [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018]』限定。意図しない連打ケースとして扱う。
                $this->logger->error("executeTransInsertDakoku：多重打刻検出につき処理中断。従業員【{$employeeCode}】企業【{$kigyoCode}】打刻日時【{$requestData['dakokuDateTime']}】");
                $errorResultData = [
                    'resultCode'    => DakokuResultCode::INVALID_DAKOKU_REPEATED,
                    'resultMessage' => '',
                    'exeKicked'     => false,
                    'shoriId'       => '',
                    'batchId'       => '',
                    'step'          => 999,
                ];
                return [false, $errorResultData];
            }
            $message = 'executeTransInsertDakoku:打刻登録トランザクションに失敗しました。';
            if ($requestData["remainingRetry"] || $requestData['step'] < 2) {
                $message .= 'リトライを実施します。';
                $responseStep = 2;
            } else {
                //リトライオーバー（メール通知なし）
                $message .= 'リトライオーバーです。';
                $responseStep = 999;
            }
            $this->logger->error($message, $e);
            $errorResultData = [
                'resultCode'    => DakokuResultCode::DB_ERROR_STEP_1,
                'resultMessage' => '打刻登録に失敗しました。操作をやり直してください。',
                'exeKicked'     => false,
                'shoriId'       => '',
                'batchId'       => '',
                'step'          => $responseStep,
            ];
            return [false, $errorResultData];
        }
    }

    /**
     * Step3・後続処理のために社員情報と勤怠基本マスタ情報を取得する処理。
     *
     * DBエラー時は、後続のexecuteTransInsertDakokuAppend()と同様に扱う。
     *
     * @param array         $requestData リクエストデータ
     * @param BaseDakokuDao $dao         タイムレコーダー機能の打刻処理のDao
     * @return array [bool $result（処理成否）, array $resultData（処理失敗時、呼び出し元への返却情報）, ShainSetting $employeeInfo, KintaiMaster $kintaiMaster]
     */
    private function selectMasterInfoList(array $requestData, BaseDakokuDao $dao): array
    {
        $this->logger->debug('selectMasterInfoList：Step3・後続処理のために社員情報と勤怠基本マスタ情報を取得する処理');
        try {
            // 社員情報取得
            $employeeInfo = $dao->selectEmployeeInfo($requestData["hidKigyoCode"], $requestData["hidEmployeeCode"]);
            $employeeInfo->baseDate = $requestData["targetDate"];

            // 勤怠情報取得
            $tenpoKintaiMasterList = $dao->selectTenpoKintaiMasterList($requestData["hidKigyoCode"], [$requestData["hidTenpoCode"], $employeeInfo->getTenpoCode()]);
            // 基準日セット
            $employeeInfo->changeBaseDate($requestData["targetDate"], $dao->selectHolidayFlag($requestData["targetDate"]), $tenpoKintaiMasterList);
            $kintaiMaster = $tenpoKintaiMasterList[$employeeInfo->getTenpoCode()];

            //OK
            return [true, [], $employeeInfo, $kintaiMaster];
        } catch (AspitException $e) {
            $message = 'selectMasterInfoList:マスタ情報取得処理に失敗しました。';
            if ($requestData["remainingRetry"] || $requestData['step'] < 3) {
                $message .= 'リトライを実施します。';
                $responseStep = 3;
            } else {
                //リトライオーバー（メール通知なし）
                $message .= 'リトライオーバーです。';
                $responseStep = 999;
            }
            $this->logger->error($message, $e);
            $errorResultData = [
                'resultCode'    => DakokuResultCode::DB_ERROR_STEP_2,
                'resultMessage' => '打刻後の実績登録処理に失敗しました。操作をやり直してください。',
                'exeKicked'     => false,
                'shoriId'       => '',
                'batchId'       => '',
                'step'          => $responseStep,
            ];
            return [false, $errorResultData, null, null];
        }
    }

    /**
     * Step4・打刻付加情報登録トランザクション処理。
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
        $this->logger->debug('executeTransInsertDakokuAppend：Step4・打刻付加情報登録トランザクション処理');
        try {
            return $this->transaction(function () use ($requestData, $dao, $kintaiMaster) {
                //使う変数の取り出し
                $kigyoCode = $requestData["hidKigyoCode"];
                $employeeCode = $requestData["hidEmployeeCode"];
                $targetDate = $requestData["targetDate"];
                $dakokuKubun = $requestData["hidDakokuKubun"];
                $dakokuDateTime = $requestData['dakokuDateTime']->format('Y/m/d H:i:s');
                $count1 = $requestData["hidCount1"];
                $count2 = $requestData["hidCount2"];
                $count3 = $requestData["hidCount3"];
                $userId = $requestData["hidUserId"];
                $identificationId = $requestData["identificationId"];

                // [B_自動打刻管理F2018]登録
                if ($kintaiMaster->getByColName('退勤時間設定区分') <> '0') {
                    //『[TMP_店舗別勤怠基本].[退勤時間設定区分] <> 0』の場合に登録
                    if ($dao->insertBAutoDakokuManagement($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime, $userId) > 0) {
                        $this->actionLog("B_自動打刻管理F2018の登録実施");
                    }
                }

                if ($requestData['identificationId'] > '') {
                    //[L_認証時顔画像]を更新
                    if ($dao->updateLAuthenticatedFacialImage($kigyoCode, $employeeCode, $dakokuKubun, $dakokuDateTime, $identificationId, $count1, $count2, $count3) > 0) {
                        $this->actionLog("L_認証時顔画像の更新実施");
                    }
                }
                //OK
                return [true, []];
            }, ConnectionNo::KINTAI);
        } catch (AspitException $e) {
            $message = 'executeTransInsertDakokuAppend:打刻付加情報登録トランザクションに失敗しました。';
            if ($requestData["remainingRetry"] || $requestData['step'] < 4) {
                $message .= 'リトライを実施します。';
                $responseStep = 4;
            } else {
                //リトライオーバー（メール通知なし）
                $message .= 'リトライオーバーです。';
                $responseStep = 999;
            }
            $this->logger->error($message, $e);
            $errorResultData = [
                'resultCode'    => DakokuResultCode::DB_ERROR_STEP_2,
                'resultMessage' => '打刻後の実績登録処理に失敗しました。操作をやり直してください。',
                'exeKicked'     => false,
                'shoriId'       => '',
                'batchId'       => '',
                'step'          => $responseStep,
            ];
            return [false, $errorResultData];
        }
    }


    /**
     * Step5・不正なデータかどうか判定する処理。
     *
     * 以下の不正データを検出する。
     * ・勤怠締済
     * ・勤怠確認済
     * ・不正な出勤打刻
     * ・不正な退勤打刻
     * ・事前打刻のない入店打刻
     * ・退店打刻のない入店打刻
     * ・不正な入店打刻データ(1)
     * ・不正な入店打刻データ(2)
     * ・休憩時間の重複による入店打刻不可
     * ・休憩回数上限による入店打刻不可
     * ・前回打刻と異なる店舗での休憩
     * ・休憩回数上限による休憩打刻不可
     * ・対になる休憩開始打刻無し
     * ・休憩時間の重複
     * ・前回打刻と異なる店舗での部署移動
     * ・事前打刻のない部署移動打刻
     * ・退店打刻と同一店舗での部署移動
     * ・不正な部署移動打刻データ
     * ・非最新打刻エラー
     * （※「まるめによる不正な退勤打刻データ」は勤怠実績の登録まではさせるので、このメソッドではチェックしない）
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
        $this->logger->debug('validateDakokuData：Step5・不正なデータかどうか判定する処理');
        //使う変数の取り出し
        $kigyoCode = $requestData["hidKigyoCode"];
        $employeeCode = $requestData["hidEmployeeCode"];
        $targetDate = $requestData["targetDate"];
        $dakokuKubun = $requestData["hidDakokuKubun"];
        $dakokuDateTime = $requestData['dakokuDateTime']->format('Y/m/d H:i:s');
        $roundTime = $requestData["hidRoundTime"];
        $dakokuTenpoCode = $requestData["hidTenpoCode"];
        $dakokuBushoCode = $requestData["hidChangeBushoCode"];
        $switchTime = $requestData["hidSwitchTime"];
        $errorResultData = [
            'exeKicked' => false,
            'shoriId'   => '',
            'batchId'   => '',
            'step'      => 999,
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
            if (!$dao->selectValidateConfirmed($kigyoCode, $targetDate, $employeeInfo, $kintaiMaster)) {
                $this->logger->error("validateDakokuData：勤怠確認済エラー。従業員【{$employeeCode}】企業【{$kigyoCode}】打刻日時【{$dakokuDateTime}】");
                $dao->updateBTimeRecorderStatusError($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime);
                $errorResultData['resultCode'] = DakokuResultCode::INVALID_DAKOKU_CONFIRMED;
                $errorResultData['resultMessage'] = '確認済みのため更新できません。';
                return [false, $errorResultData];
            }

            switch ($dakokuKubun) {
                case DakokuKubun::IN:
                    //・不正な出勤打刻？
                    $bKintaiData = $dao->selectBKintai($kigyoCode, $employeeCode, $targetDate);
                    if ($bKintaiData) {
                        if ($bKintaiData['打刻出勤時間'] > '' ||
                            $bKintaiData['打刻退勤時間'] > '' ||
                            $bKintaiData['出勤時間'] > '' ||
                            $bKintaiData['退勤時間'] > '' ||
                            $bKintaiData['打刻休憩1開始時間'] > '' ||
                            $bKintaiData['打刻休憩1終了時間'] > '' ||
                            $bKintaiData['打刻休憩2開始時間'] > '' ||
                            $bKintaiData['打刻休憩2終了時間'] > '' ||
                            $bKintaiData['打刻休憩3開始時間'] > '' ||
                            $bKintaiData['打刻休憩3終了時間'] > '' ||
                            $bKintaiData['休憩1開始時間'] > '' ||
                            $bKintaiData['休憩1終了時間'] > '' ||
                            $bKintaiData['休憩2開始時間'] > '' ||
                            $bKintaiData['休憩2終了時間'] > '' ||
                            $bKintaiData['休憩3開始時間'] > '' ||
                            $bKintaiData['休憩3終了時間'] > '') {
                            $this->logger->error("validateDakokuData：不正な出勤打刻エラー。従業員【{$employeeCode}】企業【{$kigyoCode}】打刻日時【{$dakokuDateTime}】");
                            $dao->updateBTimeRecorderStatusError($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime);
                            $errorResultData['resultCode'] = DakokuResultCode::INVALID_START_WORK_DAKOKU;
                            $errorResultData['resultMessage'] = '出退勤または休憩登録済みのため、出勤打刻できません。';
                            return [false, $errorResultData];
                        }
                    }
                    break;
                case DakokuKubun::OUT:
                    //・不正な退勤打刻？
                    $bKintaiData = $dao->selectBKintai($kigyoCode, $employeeCode, $targetDate);
                    if ($bKintaiData) {
                        if ($bKintaiData['打刻退勤時間'] > '' ||
                            $bKintaiData['退勤時間'] > '') {
                            $this->logger->error("validateDakokuData：退勤入力済みのため退勤打刻不可。従業員【{$employeeCode}】企業【{$kigyoCode}】打刻日時【{$dakokuDateTime}】");
                            $dao->updateBTimeRecorderStatusError($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime);
                            $errorResultData['resultCode'] = DakokuResultCode::INVALID_FINISH_WORK_DAKOKU;
                            $errorResultData['resultMessage'] = '退勤入力済みのため退勤打刻できません。';
                            return [false, $errorResultData];
                        }
                    }

                    break;
                case DakokuKubun::STORE_IN:
                    //[B_ﾀｲﾑﾚｺｰﾀﾞｰF2018]より、ペア退店打刻（候補）の打刻データ取得
                    $bTimeRecorderPairStoreOut = $dao->selectBTimeRecorderPairStoreOut($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime);
                    //・事前打刻のない入店打刻？
                    if (!$bTimeRecorderPairStoreOut) {
                        //事前打刻なしの場合：エラー
                        $this->logger->error("validateDakokuData：事前の打刻がないため、入店打刻不可。従業員【{$employeeCode}】企業【{$kigyoCode}】打刻日時【{$dakokuDateTime}】");
                        $dao->updateBTimeRecorderStatusError($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime);
                        $errorResultData['resultCode'] = DakokuResultCode::INVALID_STORE_IN_DAKOKU_WITHOUT_BEFOREHAND;
                        $errorResultData['resultMessage'] = "退店打刻が無いため、入店打刻が反映されていません。\n勤怠入力画面を確認してください。";
                        return [false, $errorResultData];
                    }

                    //・退店打刻のない入店打刻？
                    if ($bTimeRecorderPairStoreOut['打刻区分'] !== DakokuKubun::STORE_OUT) {
                        $this->logger->error("validateDakokuData：ペア退店打刻がないため入店打刻不可。従業員【{$employeeCode}】企業【{$kigyoCode}】打刻日時【{$dakokuDateTime}】");
                        $dao->updateBTimeRecorderStatusError($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime);
                        $errorResultData['resultCode'] = DakokuResultCode::INVALID_STORE_IN_DAKOKU_WITHOUT_STORE_OUT;
                        $errorResultData['resultMessage'] = "退店打刻が無いため、入店打刻が反映されていません。\n勤怠入力画面を確認してください。";
                        return [false, $errorResultData];
                    }

                    //・不正な入店打刻データ(1) ※退店店舗と同一店舗？
                    if ($bTimeRecorderPairStoreOut['入力店舗CD'] === $dakokuTenpoCode) {
                        $this->logger->error("validateDakokuData：ペア退店打刻と入力店舗が同じため入店打刻不可。従業員【{$employeeCode}】企業【{$kigyoCode}】打刻日時【{$dakokuDateTime}】");
                        $dao->updateBTimeRecorderStatusError($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime);
                        $errorResultData['resultCode'] = DakokuResultCode::INVALID_STORE_IN_DAKOKU_SAME_STORE;
                        $errorResultData['resultMessage'] = "退店打刻と同じ店舗には入店打刻できません。\n勤怠入力画面を確認してください。";
                        return [false, $errorResultData];
                    }

                    //・不正な入店打刻データ(2) ※退店打刻が未処理以外？
                    if ($bTimeRecorderPairStoreOut['処理ステータス'] != '0') {
                        $this->logger->error("validateDakokuData：ペア退店打刻の処理ステータスが未処理以外のため入店打刻不可。従業員【{$employeeCode}】企業【{$kigyoCode}】打刻日時【{$dakokuDateTime}】");
                        $dao->updateBTimeRecorderStatusError($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime);
                        $errorResultData['resultCode'] = DakokuResultCode::INVALID_STORE_IN_DAKOKU_BAD_STORE_OUT;
                        $errorResultData['resultMessage'] = "退店打刻に不備があるため、入店打刻が反映されていません。\n勤怠入力画面を確認してください。";
                        return [false, $errorResultData];
                    }

                    switch ($employeeInfo->getKintaiOuenKubun()) {
                        case '2':
                        case '3':
                            //対象外
                            break;
                        default:
                            //その他(最新応援ﾃﾞｰﾀ優先、勤怠休憩含)の場合、休憩登録するので、その検証
                            $restTimeFrom = $bTimeRecorderPairStoreOut['まるめ時刻'];
                            $restTimeTo = $roundTime;
                            //勤怠データ取得
                            $bKintaiData = $dao->selectBKintai($kigyoCode, $employeeCode, $targetDate);
                            if ($bKintaiData) {
                                //・休憩時間の重複による入店打刻不可？
                                if (!$this->validateRestTimeOverlap($restTimeFrom, $restTimeTo, $bKintaiData)) {
                                    $this->logger->error("validateDakokuData：休憩時間の重複による入店打刻不可。従業員【{$employeeCode}】企業【{$kigyoCode}】打刻日時【{$dakokuDateTime}】");
                                    $dao->updateBTimeRecorderStatusError($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime);
                                    $errorResultData['resultCode'] = DakokuResultCode::INVALID_STORE_IN_DAKOKU_TIME_OVERLAP;
                                    $errorResultData['resultMessage'] = "店舗間の移動時間が休憩時間と重複するため、入店打刻が反映されていません。\n勤怠入力画面を確認してください。";
                                    return [false, $errorResultData];
                                }

                                //・休憩回数上限による入店打刻不可？
                                if ($this->getRestFromEnableIndex($bKintaiData) === 0) {
                                    $this->logger->error("validateDakokuData：休憩回数上限による入店打刻不可。従業員【{$employeeCode}】企業【{$kigyoCode}】打刻日時【{$dakokuDateTime}】");
                                    $dao->updateBTimeRecorderStatusError($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime);
                                    $errorResultData['resultCode'] = DakokuResultCode::INVALID_STORE_IN_DAKOKU_REST_COUNT_LIMIT_OVER;
                                    $errorResultData['resultMessage'] = "休憩が３回分登録済みのため、入店打刻できません。\n勤怠入力画面を確認してください。";
                                    return [false, $errorResultData];
                                }
                            }
                            break;
                    }
                    break;
                case DakokuKubun::STORE_OUT:
                    //退店打刻固有の不正データ検証処理は無い
                    //2025/03/21メモ
                    // 操作上は、A店退店→A店退店→A店退店→A店退店→…とむやみに同じ店舗での退店を繰り返したり、
                    // A店退店→B店退店→C店退店→D店退店→…と入店しないであっちこっち退店する挿画が可能
                    // おかしな操作ではあるが、既存動作なので許容する
                    break;
                case DakokuKubun::REST_START:
                case DakokuKubun::REST_END:
                case DakokuKubun::REST_MINUTE:
                    //[B_ﾀｲﾑﾚｺｰﾀﾞｰF2018]より、直前処理済打刻データ取得
                    $bTimeRecorderLastDataFinished = $dao->selectBTimeRecorderLastFinished($kigyoCode, $employeeCode, $targetDate);
                    //・前回打刻と異なる店舗での休憩？
                    if ($bTimeRecorderLastDataFinished && $bTimeRecorderLastDataFinished['入力店舗CD'] <> $dakokuTenpoCode) {
                        $this->logger->error("validateDakokuData：直近処理済打刻と入力店舗が異なっているため休憩打刻不可。従業員【{$employeeCode}】企業【{$kigyoCode}】打刻日時【{$dakokuDateTime}】");
                        $dao->updateBTimeRecorderStatusError($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime);
                        $errorResultData['resultCode'] = DakokuResultCode::INVALID_REST_DAKOKU_DIFFERENT_STORE;
                        $errorResultData['resultMessage'] = "入店打刻が無いため、休憩打刻が反映されていません。\n勤怠入力画面を確認してください。";
                        return [false, $errorResultData];
                    }

                    //勤怠データ取得
                    $bKintaiData = $dao->selectBKintai($kigyoCode, $employeeCode, $targetDate);

                    if ($bKintaiData) {
                        switch ($dakokuKubun) {
                            case DakokuKubun::REST_START:
                                $restTimeFrom = $roundTime;
                                $restTimeTo = '';
                                $targetIdx = $this->getRestFromEnableIndex($bKintaiData);
                                break;
                            case DakokuKubun::REST_END:
                                $restTimeFrom = '';
                                $restTimeTo = $roundTime;
                                $targetIdx = $this->getRestToEnableIndex($bKintaiData);
                                break;
                            case DakokuKubun::REST_MINUTE:
                                $minutes = $requestData["hidRestMinuteSumMinutes"];
                                switch ($employeeInfo->getRestRoundKubun()) {
                                    case '1': //前
                                    case '2': //後
                                        $restTimeFrom = $requestData['dakokuDateTime']->format('H:i');
                                        $restTimeTo = $requestData['dakokuDateTime']->modify("+$minutes minute")->format('H:i');
                                        list($restTimeFrom, $restTimeTo) = $dao->calculateRestTimeFromTo($restTimeFrom, $restTimeTo, $employeeInfo->getRestRoundMin(), $employeeInfo->getRestRoundKubun());
                                        break;
                                    default: //0:前後
                                        $restTimeFrom = $roundTime;
                                        $restTimeTo = date_create_immutable("$targetDate $roundTime:00")->modify("+$minutes minute")->format('H:i');
                                        break;
                                }
                                $targetIdx = $this->getRestFromEnableIndex($bKintaiData);
                                break;
                            default:
                                throw new AspitUnimplementedException();
                        }

                        //・休憩回数上限による休憩打刻不可？
                        if ($targetIdx === 0) {
                            $this->logger->error("validateDakokuData：休憩回数上限による休憩データ登録不可。従業員【{$employeeCode}】企業【{$kigyoCode}】打刻日時【{$dakokuDateTime}】");
                            $dao->updateBTimeRecorderStatusError($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime);
                            $errorResultData['resultCode'] = DakokuResultCode::INVALID_REST_DAKOKU_REST_COUNT_LIMIT_OVER;
                            $errorResultData['resultMessage'] = "休憩が３回分登録済みのため、休憩打刻できません。\n勤怠入力画面を確認してください。";
                            return [false, $errorResultData];
                        }

                        $tmpTimeFrom = '';
                        if ($dakokuKubun === DakokuKubun::REST_END) {
                            //休憩終了打刻の場合
                            switch ($employeeInfo->getRestRoundKubun()) {
                                case '1': //前
                                case '2': //後
                                    //・対になる休憩開始打刻無し？
                                    if ($bKintaiData["打刻休憩{$targetIdx}開始時間"] === "") {
                                        $this->logger->error("validateDakokuData：対になる休憩開始打刻が存在しないため休憩終了データ登録不可。従業員【{$employeeCode}】企業【{$kigyoCode}】打刻日時【{$dakokuDateTime}】");
                                        $dao->updateBTimeRecorderStatusError($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime);
                                        $errorResultData['resultCode'] = DakokuResultCode::INVALID_REST_DAKOKU_WITHOUT_REST_START;
                                        $errorResultData['resultMessage'] = "休憩開始打刻が無いため、終了打刻が反映されていません。\n勤怠入力画面を確認してください。";
                                        return [false, $errorResultData];
                                    }

                                    //休憩終了打刻の場合、休憩開始～休憩終了の時刻を算出しなおす
                                    $targetIdx = $this->getRestToEnableIndex($bKintaiData);
                                    list($tmpTimeFrom, $restTimeTo) = $dao->calculateRestTimeFromTo(substr($bKintaiData["打刻休憩{$targetIdx}開始時間"], 11, 5), $requestData['dakokuDateTime']->format('H:i'), $employeeInfo->getRestRoundMin(), $employeeInfo->getRestRoundKubun());
                                    break;
                                default: //0:前後
                                    $tmpTimeFrom = $bKintaiData["休憩{$targetIdx}開始時間"];
                                    break;
                            }
                        }

                        //・休憩時間の重複？
                        if (!$this->validateRestTimeOverlap($restTimeFrom, $restTimeTo, $bKintaiData) ||
                            ($dakokuKubun === DakokuKubun::REST_END && !$this->validateRestTimeInclude($tmpTimeFrom, $restTimeTo, $bKintaiData))) {
                            $this->logger->error("validateDakokuData：休憩時間重複のため休憩データ登録不可。従業員【{$employeeCode}】企業【{$kigyoCode}】打刻日時【{$dakokuDateTime}】");
                            $dao->updateBTimeRecorderStatusError($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime);
                            $errorResultData['resultCode'] = DakokuResultCode::INVALID_REST_DAKOKU_TIME_OVERLAP;
                            $errorResultData['resultMessage'] = "登録済みの休憩時間と重複するため、休憩打刻が反映されていません。\n勤怠入力画面を確認してください。";
                            return [false, $errorResultData];
                        }
                    }
                    break;
                case DakokuKubun::COUNT1:
                case DakokuKubun::COUNT2:
                case DakokuKubun::COUNT3:
                    //カウント打刻固有の不正データ検証処理は無い
                    break;
                case DakokuKubun::BUSHO:
                    //ややこしいので本質をまとめる
                    //・事前打刻（直近非エラー打刻）が無いのははＮＧ
                    //・退店打刻の後は、他店舗への部署移動のみＯＫ
                    //・退店打刻以外の場合、同店舗・他部署の部署移動のみOK（※直近処理済打刻と異なる店舗での部署移動がNG ＆ 直近の打刻と同店舗・同部署がNG）

                    //[B_ﾀｲﾑﾚｺｰﾀﾞｰF2018]より、直前処理済打刻データ取得
                    $bTimeRecorderLastDataFinished = $dao->selectBTimeRecorderLastFinished($kigyoCode, $employeeCode, $targetDate);
                    //・直近処理済打刻と異なる店舗での部署移動？
                    if ($bTimeRecorderLastDataFinished) {
                        if ($bTimeRecorderLastDataFinished['入力店舗CD'] <> $dakokuTenpoCode) {
                            $this->logger->error("validateDakokuData：直近処理済打刻と入力店舗が異なっているため部署移動不可。従業員【{$employeeCode}】企業【{$kigyoCode}】打刻日時【{$dakokuDateTime}】");
                            $dao->updateBTimeRecorderStatusError($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime);
                            $errorResultData['resultCode'] = DakokuResultCode::INVALID_BUSHO_DAKOKU_DIFFERENT_STORE;
                            $errorResultData['resultMessage'] = "入店打刻が無いため、部署移動打刻が反映されていません。\n勤怠入力画面を確認してください。";
                            return [false, $errorResultData];
                        }
                    }

                    //[B_ﾀｲﾑﾚｺｰﾀﾞｰF2018]より、直前打刻データ取得
                    $bTimeRecorderLastNotError = $dao->selectBTimeRecorderLastNotError($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime);

                    //・事前打刻のない部署移動打刻？
                    if (!$bTimeRecorderLastNotError) {
                        //事前打刻なしの場合：エラー
                        $this->logger->error("validateDakokuData：事前の打刻がないため、部署移動打刻不可。従業員【{$employeeCode}】企業【{$kigyoCode}】打刻日時【{$dakokuDateTime}】");
                        $dao->updateBTimeRecorderStatusError($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime);
                        $errorResultData['resultCode'] = DakokuResultCode::INVALID_BUSHO_DAKOKU_WITHOUT_BEFOREHAND;
                        $errorResultData['resultMessage'] = "出勤打刻が無いため、部署移動打刻できません。\n勤怠入力画面を確認してください。";
                        return [false, $errorResultData];
                    }

                    if ($bTimeRecorderLastNotError['入力店舗CD'] === $dakokuTenpoCode) {
                        //・退店打刻(※処理ステータス＝未処理)と同一店舗での部署移動？
                        if ($bTimeRecorderLastNotError['打刻区分'] === DakokuKubun::STORE_OUT) {
                            $this->logger->error("validateDakokuData：退店後に店舗が異なっていないため部署移動登録不可。従業員【{$employeeCode}】企業【{$kigyoCode}】打刻日時【{$dakokuDateTime}】");
                            $dao->updateBTimeRecorderStatusError($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime);
                            $errorResultData['resultCode'] = DakokuResultCode::INVALID_BUSHO_DAKOKU_SAME_STORE;
                            $errorResultData['resultMessage'] = "退店打刻と同じ店舗には部署移動打刻できません。\n勤怠入力画面を確認してください。";
                            return [false, $errorResultData];
                        }

                        //・不正な部署移動打刻データ？
                        if ($bTimeRecorderLastNotError['入力部署CD'] === $dakokuBushoCode) {
                            $this->logger->error("validateDakokuData：直近の打刻と同じ部署が選択されているため、部署移動打刻不可。従業員【{$employeeCode}】企業【{$kigyoCode}】打刻日時【{$dakokuDateTime}】");
                            $dao->updateBTimeRecorderStatusError($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime);
                            $errorResultData['resultCode'] = DakokuResultCode::INVALID_BUSHO_DAKOKU_SAME_BUSHO;
                            $errorResultData['resultMessage'] = "同じ部署には部署移動打刻できません。\n勤怠入力画面を確認してください。";
                            return [false, $errorResultData];
                        }
                    }
                    break;
            }

            //・非最新打刻エラー？
            $latestDakokuDateTime = $dao->selectLatestDakokuDateTime($kigyoCode, $employeeCode, $targetDate);
            if ($dakokuDateTime < $latestDakokuDateTime) {
                $this->logger->error("validateDakokuData：処理済み最新[打刻日時]より古い打刻日時のためエラー。従業員【{$employeeCode}】企業【{$kigyoCode}】打刻日時【{$dakokuDateTime}】");
                $dao->updateBTimeRecorderStatusError($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime);
                $errorResultData['resultCode'] = DakokuResultCode::INVALID_DAKOKU_NOT_LATEST;
                $errorResultData['resultMessage'] = '処理済の最新打刻日時より古いため更新できません。';
                return [false, $errorResultData];
            }
            if ($roundTime > '') {
                switch ($dakokuKubun) {
                    case DakokuKubun::COUNT1:
                    case DakokuKubun::COUNT2:
                    case DakokuKubun::COUNT3:
                    case DakokuKubun::BUSHO:
                        break;
                    default:
                        //勤怠・応援関連時刻リスト取得
                        $timeList = $dao->selectKintaiOuenTimeList($kigyoCode, $employeeCode, $targetDate, $switchTime);
                        if ($timeList && $timeList['出勤時間'] > '') {
                            // 出勤時間との大小比較 (まるめ<出勤時間も日跨ぎ打刻と判断)
                            // ※補足：既存ロジック移植にあたり、無意味な分岐は削除済
                            if ($targetDate < substr($dakokuDateTime, 0, 10)) {
                                // 日跨ぎ打刻の場合
                                if ($switchTime < $timeList["出勤時間"]) {
                                    // 出勤時間が日付切替時間以降の場合（前日分として打刻している場合）
                                    if ($timeList["出勤時間"] < $roundTime) {
                                        // 出勤時間 < 打刻まるめ時間 の場合 ⇒ 最新打刻ではない扱い
                                        $this->logger->error("validateDakokuData：労働時間が24時間を超える想定。非最新打刻エラー。従業員【{$employeeCode}】企業【{$kigyoCode}】打刻日時【{$dakokuDateTime}】");
                                        $dao->updateBTimeRecorderStatusError($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime);
                                        $errorResultData['resultCode'] = DakokuResultCode::INVALID_DAKOKU_NOT_LATEST;
                                        $errorResultData['resultMessage'] = "出勤から24時間以上経過しているため打刻できません。\n勤怠入力画面を確認してください。";
                                        return [false, $errorResultData];
                                    }
                                }
                            }
                            foreach ($timeList as $key => $value) {
                                if ($key === "出勤時間") {
                                    continue;
                                }
                                // 出勤時間を日付切替時間として他の日付との大小比較
                                // 出勤・入店なしカウント打刻時に入店時間に'99:99'が入る場合はスキップ
                                if ($value !== "" && $value !== "0" && $value !== "99:99") {
                                    if (DateTimeUtility::compareTime($value, $roundTime, $timeList["出勤時間"]) > 0) {
                                        $this->logger->error("validateDakokuData：{$key}＞まるめ時間。非最新打刻エラー。従業員【{$employeeCode}】企業【{$kigyoCode}】打刻日時【{$dakokuDateTime}】");
                                        $dao->updateBTimeRecorderStatusError($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime);
                                        //返却メッセージに含めるため休憩時間項目名からは休憩Indexを除去する
                                        $keyRenamed = $key;
                                        if (in_array($key, ['休憩1開始時間', '休憩2開始時間', '休憩3開始時間'])) {
                                            $keyRenamed = '休憩開始時間';
                                        } else if (in_array($key, ['休憩1終了時間', '休憩2終了時間', '休憩3終了時間'])) {
                                            $keyRenamed = '休憩終了時間';
                                        }
                                        $errorResultData['resultCode'] = DakokuResultCode::INVALID_DAKOKU_NOT_LATEST;
                                        $errorResultData['resultMessage'] = "登録済みの{$keyRenamed}より前であるため打刻できません。\n勤怠入力画面を確認してください。";
                                        return [false, $errorResultData];
                                    }
                                }

                            }
                        }
                        break;
                }
            }

            //OK
            return [true, []];
        } catch (AspitException $e) {
            $message = 'validateDakokuData:不正なデータかどうか判定に失敗しました。';
            if ($requestData["remainingRetry"] || $requestData['step'] < 5) {
                $message .= 'リトライを実施します。';
                $responseStep = 5;
            } else {
                //リトライオーバー（メール通知なし）
                $message .= 'リトライオーバーです。';
                $responseStep = 999;
            }
            $this->logger->error($message, $e);
            $errorResultData['resultCode'] = DakokuResultCode::DB_ERROR_STEP_3;
            $errorResultData['resultMessage'] = '打刻後の実績登録処理に失敗しました。操作をやり直してください。';
            $errorResultData['step'] = $responseStep;
            return [false, $errorResultData];
        }
    }

    //region 判定用サブルーチン

    /**
     * 文字列が指定フォーマットの日時であるかを検索
     *
     * @param string $str    日付想定文字列
     * @param string $format 日時フォーマット
     * @return bool 文字列が指定されたフォーマットで有効な日時の場合はtrue、それ以外はfalse
     */
    function validateDateTimeFormat(string $str, string $format): bool
    {
        try {
            $d = DateTime::createFromFormat($format, $str);
            return $d && $d->format($format) == $str;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * 休憩時間の重複有無判定処理
     *
     * 旧：TimeRecorderDao->isRestTime(string $time, $kintaiData)を移植して改変
     *
     * @param string $restTimeF   休憩開始時間
     * @param string $restTimeT   休憩終了時間
     * @param array  $bKintaiData 勤怠データ
     * @return bool true:ＯＫ、false:ＮＧ（休憩時間の重複あり）
     */
    private function validateRestTimeOverlap(string $restTimeF, string $restTimeT, array $bKintaiData): bool
    {
        $list = [];
        if ($restTimeF > '') {
            foreach (range(1, 3) as $i) {
                if ($bKintaiData["休憩{$i}開始時間"] > '' && $bKintaiData["休憩{$i}開始時間"] === $restTimeF) {
                    //休憩開始時間が登録済の時刻と同じ
                    return false;
                }
            }
            $list[] = $restTimeF;
        }
        if ($restTimeT > '') {
            foreach (range(1, 3) as $i) {
                if ($bKintaiData["休憩{$i}終了時間"] > '' && $bKintaiData["休憩{$i}終了時間"] === $restTimeT) {
                    //休憩終了時間が登録済の時刻と同じ
                    return false;
                }
            }
            $list[] = $restTimeT;
        }
        //範囲チェック
        foreach ($list as $restTime) {
            foreach (range(1, 3) as $i) {
                if ($bKintaiData["休憩{$i}開始時間"] > '' && $bKintaiData["休憩{$i}終了時間"] > '') {
                    // 休憩開始時間、終了時間が共に入力ある場合のみチェック
                    if ($bKintaiData["休憩{$i}開始時間"] <= $bKintaiData["休憩{$i}終了時間"]) {
                        // 休憩開始≦休憩終了の場合：休憩開始≦検証時刻≦休憩終了ならばＮＧ
                        if ($bKintaiData["休憩{$i}開始時間"] <= $restTime && $restTime <= $bKintaiData["休憩{$i}終了時間"]) {
                            return false;
                        }
                    } else {
                        // 休憩終了＜休憩開始（日またぎ）の場合：休憩開始≦検証時刻、または、検証時刻≦休憩終了ならばＮＧ
                        if ($bKintaiData["休憩{$i}開始時間"] <= $restTime || $restTime <= $bKintaiData["休憩{$i}終了時間"]) {
                            return false;
                        }
                    }
                }
            }
        }
        //包含チェック
        return $this->validateRestTimeInclude($restTimeF, $restTimeT, $bKintaiData);
    }

    /**
     * 休憩時間の重複有無判定処理のうち包含チェック
     *
     * 既存実装では見落とされていたパターン
     *
     * @param string $restTimeF   休憩開始時間
     * @param string $restTimeT   休憩終了時間
     * @param array  $bKintaiData 勤怠データ
     * @return bool true:ＯＫ、false:ＮＧ（休憩時間の重複あり）
     */
    private function validateRestTimeInclude(string $restTimeF, string $restTimeT, array $bKintaiData): bool
    {
        if ($restTimeF > '' && $restTimeT > '') {
            foreach (range(1, 3) as $i) {
                if ($restTimeT < $restTimeF) {
                    //日またぎ：既存休憩時間＜$restTimeT または $restTimeF＜既存休憩時間
                    if ($bKintaiData["休憩{$i}開始時間"] > '') {
                        if ($bKintaiData["休憩{$i}開始時間"] < $restTimeT || $restTimeF < $bKintaiData["休憩{$i}開始時間"]) {
                            return false;
                        }
                    }
                    if ($bKintaiData["休憩{$i}終了時間"] > '') {
                        if ($bKintaiData["休憩{$i}終了時間"] < $restTimeT || $restTimeF < $bKintaiData["休憩{$i}終了時間"]) {
                            return false;
                        }
                    }
                } else {
                    //$restTimeF ＜ 既存休憩時間 ＜ $restTimeTだとＮＧ
                    if ($bKintaiData["休憩{$i}開始時間"] > '') {
                        if ($restTimeF < $bKintaiData["休憩{$i}開始時間"] && $bKintaiData["休憩{$i}開始時間"] < $restTimeT) {
                            return false;
                        }
                    }
                    if ($bKintaiData["休憩{$i}終了時間"] > '') {
                        if ($restTimeF < $bKintaiData["休憩{$i}終了時間"] && $bKintaiData["休憩{$i}終了時間"] < $restTimeT) {
                            return false;
                        }
                    }
                }
            }
        }
        return true;
    }

    /**
     * 休憩開始登録対象の休憩Indexを取得
     *
     * ※TimeRecorderDao->getRestStartEnableIndex()をそのまま移植
     *
     * @param array $kintaiData 勤怠データ
     * @return int 0:登録不可、1～3:登録可能休憩Index
     */
    private function getRestFromEnableIndex(array $kintaiData): int
    {
        for ($i = 1; $i <= 3; $i++) {
            // 休憩時間の項目がすべて未入力の場合 ⇒ 登録可能な休憩Indexとみなす
            if (($kintaiData["打刻休憩{$i}開始時間"] === "" || $kintaiData["打刻休憩{$i}開始時間"] === "0") &&
                ($kintaiData["打刻休憩{$i}終了時間"] === "" || $kintaiData["打刻休憩{$i}終了時間"] === "0") &&
                ($kintaiData["休憩{$i}開始時間"] === "" || $kintaiData["休憩{$i}開始時間"] === "0") &&
                ($kintaiData["休憩{$i}終了時間"] === "" || $kintaiData["休憩{$i}終了時間"] === "0")) {
                return $i;
            }
        }
        return 0;
    }

    /**
     * 休憩終了登録対象の休憩Indexを取得
     *
     * ※TimeRecorderDao->getRestEndEnableIndex()をそのまま移植
     *
     * @param array $kintaiData 勤怠データ
     * @return int 0:登録不可、1～3:登録可能休憩Index
     */
    private function getRestToEnableIndex(array $kintaiData): int
    {
        // 対になる休憩開始Indexを後方から探す
        for ($i = 3; $i >= 1; $i--) {
            // 休憩開始が入力済み AND 休憩終了が未入力)の場合 ⇒ 対になる休憩開始とみなす
            if ($kintaiData["打刻休憩{$i}終了時間"] === "" &&
                $kintaiData["休憩{$i}開始時間"] !== "" && $kintaiData["休憩{$i}終了時間"] === "") {
                return $i;
            }
        }
        // 対になる休憩開始Indexが存在しない場合 ⇒ 休憩終了のみを登録可能な休憩Indexを前方から探す
        for ($i = 1; $i <= 3; $i++) {
            // 休憩時間の項目がすべて未入力の場合 ⇒ 登録可能な休憩Indexとみなす
            if ($kintaiData["打刻休憩{$i}開始時間"] === "" && $kintaiData["打刻休憩{$i}終了時間"] === "" &&
                $kintaiData["休憩{$i}開始時間"] === "" && $kintaiData["休憩{$i}終了時間"] === "") {
                return $i;
            }
        }
        return 0;
    }
    //endregion

    /**
     * Step6・実績登録トランザクション処理。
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
        $this->logger->debug('executeTransInsertKintai：Step6・実績登録トランザクション処理');
        //■使う変数の取り出し
        $kigyoCode = $requestData["hidKigyoCode"];
        $employeeCode = $requestData["hidEmployeeCode"];
        $targetDate = $requestData["targetDate"];
        $dakokuKubun = $requestData["hidDakokuKubun"];
        $dakokuDateTime = $requestData['dakokuDateTime']->format('Y/m/d H:i:s');
        if ($dakokuKubun === DakokuKubun::STORE_OUT && $requestData["hidCount1"] == 0 && $requestData["hidCount2"] == 0 && $requestData["hidCount3"] == 0) {
            //退店打刻でカウントがないケースは何もしない。正常終了で中断（入店打刻とペアで処理を行う）
            return [true, false, ['resultCode' => DakokuResultCode::SUCCESS, 'resultMessage' => '', 'exeKicked' => false, 'shoriId' => '', 'batchId' => '', 'step' => 999]];
        }

        try {
            return $this->transaction(function () use ($requestData, $dao, $employeeInfo) {
                //■使う変数の取り出し
                $kigyoCode = $requestData['hidKigyoCode'];
                $employeeCode = $requestData['hidEmployeeCode'];
                $targetDate = $requestData['targetDate'];
                $dakokuKubun = $requestData['hidDakokuKubun'];
                $dakokuDateTime = $requestData['dakokuDateTime']->format('Y/m/d H:i:s');
                $roundTime = $requestData['hidRoundTime'];
                $dakokuTenpoCode = $requestData['hidTenpoCode'];
                $dakokuBushoCode = $requestData['hidChangeBushoCode'];
                $tenpoCode = $employeeInfo->getTenpoCode(); //所属店舗CD
                $bushoCode = $employeeInfo->getBushoCode(); //所属部署CD
                $dakokuTimeWithoutSec = $requestData['dakokuDateTime']->format('Y/m/d H:i');

                // [B_勤怠実績F]データ取得
                $bKintaiData = $dao->selectBKintai($kigyoCode, $employeeCode, $targetDate);

                //休憩の場合、開始～終了の時間を取得
                $restTimeList = ['restTimeFrom' => '', 'restDateTimeFrom' => '', 'restTimeTo' => '', 'restDateTimeTo' => ''];
                $bTimeRecorderPairStoreOut = [];
                switch ($dakokuKubun) {
                    case DakokuKubun::REST_START:
                        $restTimeList['restTimeFrom'] = $roundTime;
                        $restTimeList['restDateTimeFrom'] = $dakokuTimeWithoutSec;
                        break;
                    case DakokuKubun::REST_END:
                        $restTimeList['restTimeTo'] = $roundTime;
                        $restTimeList['restDateTimeTo'] = $dakokuTimeWithoutSec;
                        if ($bKintaiData) {
                            switch ($employeeInfo->getRestRoundKubun()) {
                                case '1': //前
                                case '2': //後
                                    //休憩開始～休憩終了を改めて求める
                                    $targetIdx = $this->getRestToEnableIndex($bKintaiData);
                                    $restTimeList['restDateTimeFrom'] = $bKintaiData["打刻休憩{$targetIdx}開始時間"];
                                    list($restTimeFrom, $restTimeTo) = $dao->calculateRestTimeFromTo(substr($restTimeList['restDateTimeFrom'], 11, 5), substr($restTimeList['restDateTimeTo'], 11, 5), $employeeInfo->getRestRoundMin(), $employeeInfo->getRestRoundKubun());
                                    $restTimeList['restTimeFrom'] = $restTimeFrom;
                                    $restTimeList['restTimeTo'] = $restTimeTo;
                                    break;
                                default: //0:前後
                                    //そのままで良い
                                    break;
                            }
                        }
                        break;
                    case DakokuKubun::REST_MINUTE:
                        $minutes = $requestData["hidRestMinuteSumMinutes"];
                        $restTimeList['restDateTimeFrom'] = $dakokuTimeWithoutSec;
                        $tempRestDateTimeTo = $requestData['dakokuDateTime']->modify("+$minutes minute");
                        $restTimeList['restDateTimeTo'] = $tempRestDateTimeTo->format('Y/m/d H:i');
                        switch ($employeeInfo->getRestRoundKubun()) {
                            case '1': //前
                            case '2': //後
                                list($restTimeFrom, $restTimeTo) = $dao->calculateRestTimeFromTo($requestData['dakokuDateTime']->format('H:i'), $tempRestDateTimeTo->format('H:i'), $employeeInfo->getRestRoundMin(), $employeeInfo->getRestRoundKubun());
                                $restTimeList['restTimeFrom'] = $restTimeFrom;
                                $restTimeList['restTimeTo'] = $restTimeTo;
                                break;
                            default: //0:前後
                                $restTimeList['restTimeFrom'] = $roundTime;
                                $restTimeList['restTimeTo'] = date_create_immutable("$targetDate $roundTime:00")->modify("+$minutes minute")->format('H:i');
                                break;
                        }
                        break;
                    case DakokuKubun::STORE_IN:
                        //[B_ﾀｲﾑﾚｺｰﾀﾞｰF2018]より、ペア退店打刻の打刻データ取得
                        $bTimeRecorderPairStoreOut = $dao->selectBTimeRecorderPairStoreOut($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime);
                        // 入店打刻の場合、勤怠実績応援区分に依存で休憩登録
                        switch ($employeeInfo->getKintaiOuenKubun()) {
                            case '2': //勤怠実績応援区分(PA)＝2(前店応援:前応援込)
                            case '3': //勤怠実績応援区分(PA)＝3(後店応援:後応援込)
                                //休憩なし
                                break;
                            default: //勤怠実績応援区分(PA)＝1(全休憩:勤怠休憩含) or 0(最新応援ﾃﾞｰﾀ優先)
                                //休憩あり
                                $restTimeList['restTimeFrom'] = $bTimeRecorderPairStoreOut["まるめ時刻"];
                                $restTimeList['restDateTimeFrom'] = substr($bTimeRecorderPairStoreOut["打刻日時"], 0, 16);
                                $restTimeList['restTimeTo'] = $roundTime;
                                $restTimeList['restDateTimeTo'] = $dakokuTimeWithoutSec;
                                break;
                        }
                }

                $this->actionLog("B_勤怠実績F/B_応援実績Fの登録・更新開始");
                //◆◆◆ [B_勤怠実績F] ◆◆◆

                // [B_勤怠実績F]の登録/更新
                if ($bKintaiData) {
                    if ($dakokuKubun == DakokuKubun::REST_END) {
                        // 休憩終了時間のみの登録の場合
                        $targetIdx = $this->getRestToEnableIndex($bKintaiData);
                    } else if ($restTimeList['restTimeFrom'] > '') {
                        // 休憩開始時間の登録が必要な場合 （※休憩開始・休憩(分数指定) 及び、入店かつ全休憩）
                        $targetIdx = $this->getRestFromEnableIndex($bKintaiData);
                    } else {
                        $targetIdx = 0;
                    }
                    $dao->updateBKintaiDataF($requestData, $employeeInfo, $bKintaiData, $restTimeList, $targetIdx);
                } else {
                    $dao->insertBKintaiDataF($requestData, $employeeInfo, $restTimeList);
                }
                if ($dakokuKubun === DakokuKubun::OUT) {
                    //退勤打刻時、条件を満たせば自動休憩を登録
                    if ($bKintaiData && $bKintaiData['出勤時間']) {
                        // 自動休憩時間を[B_勤怠実績F]に登録
                        $bKintaiData['退勤時間'] = $roundTime;
                        $dao->updateBKintaiDataF_ForAutoRest($requestData, $employeeInfo, $bKintaiData);
                    }
                }

                //◆◆◆ [B_応援実績F] ◆◆◆

                switch ($dakokuKubun) {
                    case DakokuKubun::IN:
                        //・出勤打刻
                        if ($tenpoCode !== $dakokuTenpoCode || $bushoCode !== $dakokuBushoCode) {
                            // 所属店舗・所属部署以外での打刻の場合 ⇒ [B_応援実績F]への応援開始データ登録
                            $dao->insertBOuenDataF_OuenStart($requestData, $dakokuTimeWithoutSec, $roundTime);
                        }
                        break;
                    case DakokuKubun::OUT:
                        //・退勤打刻
                        if ($tenpoCode !== $dakokuTenpoCode || $bushoCode !== $dakokuBushoCode) {
                            // 所属店舗・所属部署以外での打刻の場合 ⇒ [B_応援実績F]への応援終了データ登録
                            $dao->insertBOuenDataF_OuenFinish($requestData, $dakokuTenpoCode, $dakokuBushoCode, $dakokuTimeWithoutSec, $roundTime);
                        }
                        break;
                    case DakokuKubun::STORE_IN:
                        //・入店打刻
                        if ($tenpoCode !== $bTimeRecorderPairStoreOut['入力店舗CD'] ||
                            $bushoCode !== $bTimeRecorderPairStoreOut['入力部署CD']) {
                            //入退店打刻データを元に、前回[B_応援実績F]の応援終了時間を更新
                            $dao->updateBOuenDataF_ForStoreOutFinish($requestData, $employeeInfo, $bTimeRecorderPairStoreOut);
                        }
                        if ($tenpoCode !== $dakokuTenpoCode ||
                            $bushoCode !== $dakokuBushoCode) {
                            //入退店打刻データを元に、[B_応援実績F]の応援開始時間を登録
                            $dao->insertBOuenDataF_ForStoreInStart($requestData, $employeeInfo, $bTimeRecorderPairStoreOut);
                        }
                        // 入店打刻終了
                        break;
                    case DakokuKubun::BUSHO:
                        //・部署移動
                        //[B_ﾀｲﾑﾚｺｰﾀﾞｰF2018]より、直前処理済打刻データ取得
                        $bTimeRecorderLastDataFinished = $dao->selectBTimeRecorderLastFinished($kigyoCode, $employeeCode, $targetDate);
                        if ($bTimeRecorderLastDataFinished &&
                            ($dakokuTenpoCode === $bTimeRecorderLastDataFinished['入力店舗CD']) &&
                            ($tenpoCode !== $bTimeRecorderLastDataFinished['入力店舗CD'] || $bushoCode !== $bTimeRecorderLastDataFinished['入力部署CD'])) {
                            //直前処理済み打刻データの店舗が打刻店舗と同一で、所属と異なる場合、終了するように[B_応援実績F]を更新
                            // ※退店後の部署移動というケースでは、この場合は直前処理済み打刻データの店舗が打刻店舗と異なり、応援終了させない
                            $dao->updateBOuenDataF_LastFinish($requestData, $bTimeRecorderLastDataFinished["入力店舗CD"], $bTimeRecorderLastDataFinished["入力部署CD"], $dakokuTimeWithoutSec, $roundTime);
                        }
                        if ($tenpoCode !== $dakokuTenpoCode || $bushoCode !== $dakokuBushoCode) {
                            //[B_応援実績F]に部署移動データを登録
                            $dao->insertBOuenDataF_ForBusho($requestData);
                        }
                        // 部署移動終了
                        break;
                    case DakokuKubun::STORE_OUT:   //・退店打刻
                    case DakokuKubun::REST_START:  //・休憩開始
                    case DakokuKubun::REST_END:    //・休憩終了
                    case DakokuKubun::REST_MINUTE: //・休憩（５分休憩などの分数指定）
                    case DakokuKubun::COUNT1:      //・カウント1
                    case DakokuKubun::COUNT2:      //・カウント2
                    case DakokuKubun::COUNT3:      //・カウント3
                        $changeBusho = false;
                        if ($requestData['hidChangeBushoCode'] !== $requestData['hidBushoCode']) {
                            //部署移動アリの判断の場合
                            //[B_ﾀｲﾑﾚｺｰﾀﾞｰF2018]より、直前処理済打刻データ取得
                            $bTimeRecorderLastDataFinished = $dao->selectBTimeRecorderLastFinished($kigyoCode, $employeeCode, $targetDate);
                            if ($bTimeRecorderLastDataFinished &&
                                ($dakokuTenpoCode === $bTimeRecorderLastDataFinished['入力店舗CD'])) {
                                //直前処理済み打刻データの店舗が打刻店舗と同一
                                $changeBusho = true;
                                if ($tenpoCode !== $bTimeRecorderLastDataFinished['入力店舗CD'] || $bushoCode !== $bTimeRecorderLastDataFinished['入力部署CD']) {
                                    //直前処理済み打刻データが所属と異なる。この場合、終了するように[B_応援実績F]を更新
                                    // ※退店～入店のケースで以外では、店舗間移動で応援の開始終了をやらない
                                    $dao->updateBOuenDataF_LastFinish($requestData, $bTimeRecorderLastDataFinished["入力店舗CD"], $bTimeRecorderLastDataFinished["入力部署CD"], $dakokuTimeWithoutSec, $roundTime);

                                }
                            }
                            //※メモ：カウント＋部署移動の場合は、打刻区分自体が部署移動になるのでこの分岐には来ない
                        }
                        if ($tenpoCode !== $dakokuTenpoCode || $bushoCode !== $dakokuBushoCode) {
                            //所属と異なる店舗・部署の打刻の場合は、[B_応援実績F]にカウントデータを登録／更新
                            $dao->insertBOuenDataF_ForCount($requestData, $changeBusho);
                        }
                        // カウント1～3終了
                        break;
                    default:
                        //不正な打刻区分
                        throw new AspitUnimplementedException();
                }

                //■ひとまず正常終了の結果作成
                $resultData = ['resultCode' => DakokuResultCode::SUCCESS, 'resultMessage' => '', 'exeKicked' => false, 'shoriId' => '', 'batchId' => '', 'step' => 999];

                if ($dakokuKubun === DakokuKubun::OUT) {
                    //・まるめによる不正な退勤打刻データ？（※警告のみ行い、実績登録は行う。人件費計算しない）
                    if ($bKintaiData['打刻出勤時間'] > '') {
                        if (substr($bKintaiData['打刻出勤時間'], 0, 10) === substr($dakokuDateTime, 0, 10)) {
                            if ($bKintaiData['出勤時間'] >= $roundTime) {
                                // まるめにより『出勤時間 >=退勤時間』 となる場合：エラー
                                $this->logger->error("executeTransInsertKintai：まるめによる出勤、退勤時間不正エラー。勤怠実績登録済だが、人件費計算実行しない。従業員【{$employeeCode}】企業【{$kigyoCode}】打刻日時【{$dakokuDateTime}】");
                                $dao->updateBTimeRecorderStatusError($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime);
                                $resultData['resultCode'] = DakokuResultCode::INVALID_FINISH_WORK_DAKOKU_ROUNDING;
                                $resultData['resultMessage'] = "退勤時刻が出勤より前になっています。\n勤怠入力画面を確認してください。";
                            }
                        }
                    }
                }
                //■打刻データの処理ステータスを更新
                switch ($dakokuKubun) {
                    case DakokuKubun::STORE_IN:
                        // 入店打刻の場合 ⇒ ペアとなる退店打刻も一緒に処理フラグ更新を行う
                        if ($resultData['resultCode'] == DakokuResultCode::SUCCESS) {
                            $dao->updateBTimeRecorderStatusAllFinished($kigyoCode, $employeeCode, $targetDate);
                        } else {
                            $dao->updateBTimeRecorderStatusAllError($kigyoCode, $employeeCode, $targetDate);
                        }
                        break;
                    case DakokuKubun::STORE_OUT:
                        // 退店打刻の場合 ⇒ 退店打刻以外は処理済みに、退店打刻の分は処理フラグを未処理のままにする(次回打刻が入店以外の場合強制的にエラー打刻となる)
                        $dao->updateBTimeRecorderStatusStoreOutFinished($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime);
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
                            $dao->updateBTimeRecorderStatusAllError($kigyoCode, $employeeCode, $targetDate);
                        }
                        break;
                }

                if ($resultData['resultCode'] == DakokuResultCode::SUCCESS) {
                    //■人件費計算呼び出し要否の判定
                    $callExe = false;
                    switch ($dakokuKubun) {
                        case DakokuKubun::OUT:
                            //退勤打刻の場合、人件費計算呼び出し要
                            $callExe = true;
                            break;
                        case DakokuKubun::COUNT1:
                        case DakokuKubun::COUNT2:
                        case DakokuKubun::COUNT3:
                            try {
                                if ($dao->selectIsAlreadyFinishWork($kigyoCode, $employeeCode, $targetDate)) {
                                    //退勤後に行われたカウント打刻の場合、人件費計算呼び出し要
                                    $callExe = true;
                                }
                            } catch (AspitDatabaseException $e) {
                            }
                            break;
                    }
                    return [true, $callExe, $resultData];
                } else {
                    return [false, false, $resultData];
                }
            }, ConnectionNo::KINTAI);
        } catch (AspitException $e) {
            $message = 'executeTransInsertKintai:実績登録トランザクションに失敗しました。';
            if ($requestData["remainingRetry"] || $requestData['step'] < 6) {
                $message .= 'リトライを実施します。';
                $responseStep = 6;
            } else {
                //リトライオーバー（メール通知なし）
                $message .= 'リトライオーバーです。';
                $responseStep = 999;
            }
            $this->logger->error($message, $e);
            if ($responseStep === 999) {
                //■リトライオーバーになったら、打刻データの処理ステータスを更新
                try {
                    switch ($dakokuKubun) {
                        case DakokuKubun::STORE_OUT:
                            // 退店打刻の場合 ⇒ 処理フラグを未処理のままにする(次回打刻が入店以外の場合強制的にエラー打刻となる)
                            break;
                        default:
                            //上記以外の打刻の場合、処理結果に応じて更新
                            $dao->updateBTimeRecorderStatusError($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime);
                            break;
                    }
                } catch (AspitDatabaseException $e) {
                    $this->logger->error('executeTransInsertKintai:実績登録トランザクション後の[B_ﾀｲﾑﾚｺｰﾀﾞｰF2018].[処理ステータス]更新に失敗しました。', $e);
                }
            }
            $errorResultData = [
                'resultCode'    => DakokuResultCode::DB_ERROR_STEP_4,
                'resultMessage' => "打刻後の実績登録処理に失敗しました。\n操作をやり直してください。",
                'exeKicked'     => false,
                'shoriId'       => '',
                'batchId'       => '',
                'step'          => $responseStep,
            ];
            return [false, false, $errorResultData];
        }
    }

    /**
     * Step7・人件費計算呼び出し前処理。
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
        $this->logger->debug('preCallKickExeKintai2Batch：Step7・人件費計算呼び出し前処理');
        try {
            return $this->transaction(function () use ($requestData, $dao, $employeeInfo) {
                //使う変数の取り出し
                $kigyoCode = $requestData["hidKigyoCode"];
                $employeeCode = $requestData["hidEmployeeCode"];
                $targetDate = $requestData["targetDate"];
                $dakokuTenpoCode = $requestData["hidTenpoCode"];
                $dakokuDateTime = $requestData['dakokuDateTime']->format('Y/m/d H:i:s');
                $tenpoCode = $employeeInfo->getTenpoCode();
                $bushoCode = $employeeInfo->getBushoCode();

                //[TMP_日別店舗別単価時間設定]への登録
                $dao->insertTankaTimeConfig($kigyoCode, $dakokuTenpoCode, $targetDate, self::RESTRICTED_LOGON_KEY);

                //[WB_勤怠実績ﾃﾞｰﾀ更新F]への登録
                $dao->setRestrictedLogonKey(self::RESTRICTED_LOGON_KEY);
                $dao->insertWorkKintaiDataUpdate_for_preCallKickExeKintai2Batch($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime, $tenpoCode, $bushoCode);

                //OK
                return [true, []];
            }, ConnectionNo::KINTAI);
        } catch (AspitException $e) {
            $message = 'preCallKickExeKintai2Batch:人件費計算呼び出し前処理に失敗しました。';
            if ($requestData["remainingRetry"] || $requestData['step'] < 7) {
                $message .= 'リトライを実施します。';
                $responseStep = 7;
            } else {
                //リトライオーバー（メール通知あり）
                $message .= 'リトライオーバーです。';
                $responseStep = 999;
            }
            $this->logger->error($message, $e);
            if ($responseStep === 999) {
                //■リトライオーバーになったら、メール通知するため、[L_メールF]へ登録
                $aspitSession = $this->getAspitSession();
                $dao->insertLMailF([
                    '【タイムレコーダー人件費計算呼び出し前処理エラー】',
                    '実績登録後の人件費計算呼び出し前処理でエラーが発生しました。',
                    '後ほど勤怠入力画面で強制更新を行ってください。',
                    '',
                    "作業企業CD：{$aspitSession->workComCode()}",
                    "作業企業名：{$aspitSession->workComName()}",
                    "作業店舗CD：{$aspitSession->workBrcCode()}",
                    "作業店舗名：{$aspitSession->workBrcName()}",
                    '',
                    "対象社員CD：{$requestData["hidEmployeeCode"]}",
                    "打刻日時：{$requestData['dakokuDateTime']->format('Y/m/d H:i')}",
                    '打刻種類：' . DakokuKubun::getText($requestData["hidDakokuKubun"]),
                ]);
            }
            $errorResultData = [
                'resultCode'    => DakokuResultCode::DB_ERROR_STEP_5,
                'resultMessage' => '実績登録後の人件費計算でエラーが発生しました。後ほど勤怠入力画面で強制更新を行ってください。',
                'exeKicked'     => false,
                'shoriId'       => '',
                'batchId'       => '',
                'step'          => $responseStep,
            ];
            return [false, $errorResultData];
        }
    }


    /**
     * Step8・人件費計算呼び出し処理。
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
        $this->logger->debug('executeKickExeKintai2Batch：Step8・人件費計算呼び出し処理');
        //人件費計算処理呼び出し
        $this->actionLog("人件費計算処理呼び出し");
        $criteria = new PersonalCostCriteria([
            'createDateTime' => $requestData['dakokuDateTime']->format('Y/m/d H:i:s'),
            'kigyoCode'      => $requestData["hidKigyoCode"],
            'shainCode'      => $requestData["hidEmployeeCode"],
            'nengappi'       => $requestData["targetDate"],
            'dakokuKubun'    => $requestData["hidDakokuKubun"],
            'dakokuTime'     => $requestData['dakokuDateTime']->format('Y/m/d H:i:s'),
            'roundTime'      => $requestData["hidRoundTime"],
            'exeStartKubun'  => "2",
        ]);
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
                'step'          => 999,
            ];
        } else {
            $message = 'executeKickExeKintai2Batch:人件費計算呼び出し処理に失敗しました。';
            if ($requestData["remainingRetry"] || $requestData['step'] < 8) {
                $message .= 'リトライを実施します。';
                $responseStep = 8;
            } else {
                //リトライオーバー（メール通知あり）
                $message .= 'リトライオーバーです。';
                $responseStep = 999;
            }
            $this->logger->error($message . $result['resultMessage']);
            if ($responseStep === 999) {
                //■リトライオーバーになったら、メール通知するため、[L_メールF]へ登録
                $aspitSession = $this->getAspitSession();
                $dao->insertLMailF([
                    '【タイムレコーダー人件費計算エラー】',
                    '実績登録後の人件費計算でエラーが発生しました。',
                    '後ほど勤怠入力画面で強制更新を行ってください。',
                    '',
                    "作業企業CD：{$aspitSession->workComCode()}",
                    "作業企業名：{$aspitSession->workComName()}",
                    "作業店舗CD：{$aspitSession->workBrcCode()}",
                    "作業店舗名：{$aspitSession->workBrcName()}",
                    '',
                    "対象社員CD：{$requestData['hidEmployeeCode']}",
                    "打刻日時：{$requestData['dakokuDateTime']->format('Y/m/d H:i')}",
                    '打刻種類：' . DakokuKubun::getText($requestData['hidDakokuKubun']),
                ]);
            }
            return [
                'resultCode'    => DakokuResultCode::KICK_EXE_ERROR,
                'resultMessage' => '実績登録後の人件費計算でエラーが発生しました。後ほど勤怠入力画面で強制更新を行ってください。',
                'exeKicked'     => false,
                'shoriId'       => '',
                'batchId'       => '',
                'step'          => $responseStep,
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
