<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food;

use App\Common\Dao\Food\Kintai\KintaiDao;
use App\Common\Dao\Food\Kintai\TankaTimeConfigDao;
use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Food\Kintai\KintaiCommonResultCode;
use App\Common\Exception\AspitDatabaseArgumentException;
use App\Common\Exception\AspitException;
use App\Common\Item\Food\Kintai\KintaiCommonResult;
use App\Common\Item\Food\Kintai\PersonalCostCriteria;
use App\Common\Utility\AspitPath;
use Cake\Core\Configure;
use Cake\Event\Event;
use Cake\Http\Response;
use DateTimeInterface;


/**
 * 「勤怠」モジュール用の業務カテゴリ基盤コントローラー。
 *
 * 業務カテゴリ単位の固有処理を実装。
 *
 * @category Controller
 * @version  Rev 17.12.5  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 18.4.12  No.17_001 勤怠大改修PJ（s-682） beforeFilter()を追加して勤怠DBに接続するように修正 by 吉村
 * @version  Rev 18.5.16 No.17_001 勤怠大改修PJ（s-682） 勤怠テーブル更新用Dao呼び出し関数追加 by 力久
 * @version  Rev 24.8.8   V2A9-1102 勤怠共通tmpテーブル作成時リトライ処理見直し by 松本
 * @version  Rev 24.8.26  V2A9-1021 バッチ起動連携時のリトライ処理追加（s-1317） by 松本
 * @version  Rev 24.9.10  V2A9-934 勤怠入力 タイムアウトエラー時の整合性向上の改修（s-1283） by 松本
 */
abstract class BaseAspitKintaiController extends BaseAspitFoodController
{

    /**
     * 業務モジュールの返却メソッド。
     *
     * @return string 業務モジュール。
     * @see BaseAspitFoodController
     */
    protected function getModule(): string
    {
        return 'Kintai';
    }

    /**
     * 業務モジュールCSSの返却メソッド。
     *
     * @return string 業務モジュールCSS。
     * @see BaseAspitFoodController
     */
    protected function getModuleCss(): string
    {
        return 'Food/Kintai.css';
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
     * 勤怠共通 更新処理。
     *
     * TODO:移植後に削除
     *
     * @param KintaiDao            $dao
     * @param PersonalCostCriteria $criteria 検索条件
     * @return array   [shoriId]     :[L_勤怠共通管理F]のキー項目[処理ID]
     *                                       [batchId]     :[Z_バッチ起動サービス管理]のキー項目[処理ID]
     */
    public function updateKintaiTableBatch(KintaiDao $dao, PersonalCostCriteria $criteria): array
    {

        try {
            //[L_勤怠共通管理F]登録処理 + 処理ID取得
            $resultStatus['shoriId'] = $dao->insertLKintaiCommonControl($criteria);

            //バッチ起動 「Kintai2Batch.exe [処理ID]」
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'Kintai2Batch' . DS . 'Kintai2Batch.exe ' . $resultStatus['shoriId'];
            $batchStatus = $this->requestBatchCommand($command);

            $resultStatus['batchId'] = $batchStatus['batchId'];
        } catch (AspitException $e) {
            return [];
        }

        return $resultStatus;
    }

    /**
     * 勤怠共通バッチを起動
     *
     * @param KintaiDao            $dao
     * @param PersonalCostCriteria $criteria 検索条件
     * @return array バッチ実行結果
     *                                       [
     *                                       'shoriId' => [L_勤怠共通管理F].[処理ID],
     *                                       'resultCode' => 結果コード,
     *                                       'resultMessage' => 結果メッセージ,
     *                                       'batchId' => バッチ処理ID,
     *                                       ]
     */
    public function kickExeKintai2Batch(KintaiDao $dao, PersonalCostCriteria $criteria): array
    {
        try {
            //[L_勤怠共通管理F]登録処理 + 処理ID取得
            $shoriId = $dao->insertLKintaiCommonControl($criteria);
            //バッチ起動 「Kintai2Batch.exe [処理ID]」
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'Kintai2Batch' . DS . 'Kintai2Batch.exe ' . $shoriId;
            $resultStatus = $this->requestBatchCommand($command);
            $resultStatus['shoriId'] = $shoriId;
        } catch (AspitException $e) {
            $resultStatus = [
                'shoriId'       => '',
                'resultCode'    => CODE_COMMAND_ERROR,
                'resultMessage' => $this->getMessage(CODE_COMMAND_ERROR),
                'batchId'       => '',
            ];
        }
        return $resultStatus;
    }

    /**
     * 確認と結果取得を同時
     *
     * @param KintaiDao $dao
     * @param string    $shoriId
     * @param string    $batchId
     * @return array   [resultCode]     :バッチの起動状況(BatchServiceStatus)
     *                  [resultMessage]  :バッチのエラー情報
     *                  [processingRate] :バッチの進捗率
     *                  [finishFlag]     :バッチ終了フラグ True:終了 False:処理中
     *                  [kintaiResult]   :勤怠共通処理結果(KintaiCommonResultCode)
     *                  [errorShainCode] :エラー社員CD(社員単位のエラー時に使用)
     */
    public function waitBatchFinish(KintaiDao $dao, string $shoriId, string $batchId): array
    {
        //バッチが終了したか確認
        try {
            $result = $this->selectBatchStatus($batchId);
            $result['finishFlag'] = false;

            if ($result['resultCode'] === CODE_COMMAND_ERROR) {
                //エラー発生時
                $result['kintaiResult'] = new KintaiCommonResult(KintaiCommonResultCode::ERROR_OTHERS);
                $result['finishFlag'] = true;
                return $result;
            } elseif ($result['resultCode'] === CODE_SUCCESSFUL) {
                //正常終了時、処理結果を起動元に返す

                $shoriStatus = $dao->selectLKintaiCommonControl($shoriId);

                $result['kintaiResult'] = new KintaiCommonResult($shoriStatus['処理結果']);
                $result['errorShainCode'] = $shoriStatus['エラー社員CD'];
                $result['finishFlag'] = true;
                return $result;
            }
        } catch (AspitException $e) {
            $result['kintaiResult'] = new KintaiCommonResult(KintaiCommonResultCode::ERROR_OTHERS, $e);
            return $result;
        }

        return $result;
    }

    /**
     * [TMP_日別店舗別単価時間設定]の再作成。
     *
     * @param string            $kigyoCode          企業CD
     * @param array             $tenpoCodeList      店舗CDのリスト
     * @param DateTimeInterface $dateFrom           年月日（開始）
     * @param DateTimeInterface $dateTo             年月日（終了）
     * @param string            $restrictedLogonKey 制限ログオンキー
     * @throws AspitException DBエラー発生時、または年月日（開始）＞年月日（終了）の場合
     */
    protected function recreateTmpTankaTimeConfig(string $kigyoCode, array $tenpoCodeList, DateTimeInterface $dateFrom, DateTimeInterface $dateTo, string $restrictedLogonKey = '')
    {
        if ($dateFrom > $dateTo) {
            throw new AspitDatabaseArgumentException($dateFrom . '-' . $dateTo);
        }
        $dao = new TankaTimeConfigDao($this);
        if ($restrictedLogonKey) {
            $dao->setRestrictedLogonKey($restrictedLogonKey);
        }
        if (!$dao->selectExistsAllTmpTankaTimeConfig($kigyoCode, $tenpoCodeList, $dateFrom, $dateTo)) {
            $retrySetting = Configure::read('Aspit.inner.retry.TankaTimeConfigDao');
            $retryMaxCount = in_array($retrySetting['maxCount'], range(0, 10), true) ? $retrySetting['maxCount'] : 3;
            $retryWaitSeconds = in_array($retrySetting['waitSeconds'], range(0, 60), true) ? $retrySetting['waitSeconds'] : 1;
            $retryCount = 0;
            while (true) {
                try {
                    $this->transaction(function () use ($dao, $kigyoCode, $tenpoCodeList, $dateFrom, $dateTo) {
                        $dao->createTmpTankaTimeConfig($kigyoCode, $tenpoCodeList, $dateFrom, $dateTo);
                    }, $dao->getConnectionNo());
                    break;
                } catch (AspitException $e) {
                    if ($e->isSystemRetryPossible() && $retryCount < $retryMaxCount) {
                        $retryCount++;
                        sleep($retryWaitSeconds);
                        $this->logger->debug("TankaTimeConfigDao->createTmpTankaTimeConfig()のリトライ{$retryCount}回目");
                    } else {
                        $this->logger->debug('TMP_日別店舗別単価時間設定の作成に失敗しました。');
                        throw $e;
                    }
                }
            }
        }
    }

}
