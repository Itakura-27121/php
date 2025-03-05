<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai;

//インポート
use App\Common\Dao\Food\Kintai\BaseDakokuDao;
use App\Controller\Food\BaseAspitKintaiController;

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
    //region サブクラスから呼び出されるメソッド
    /**
     * 打刻の共通処理。
     *
     * 「Tbf230Controller->updateDakokuData()」と「TimeRecorderApiController->_updateDakokuData()」から呼び出される想定。
     *
     * ○リクエストデータについて
     * [
     * 'キー' => 説明
     * ]
     *
     * ○呼び出し元への返却情報について
     * [
     * 'キー' => 説明
     * ]
     *
     * @param array         $requestData リクエストデータ
     * @param BaseDakokuDao $dao         タイムレコーダー機能の打刻処理のDao
     * @return array 呼び出し元への返却情報
     */
    protected function executeDakokuLogic(array $requestData, BaseDakokuDao $dao): array
    {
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
        //TODO: 実装する
        $resultData = $requestData;
        return [true, $resultData];
    }

    /**
     * 打刻登録トランザクション処理。
     *
     * 以下のテーブルへの登録を行う
     * ・[XXXXXXXXX]
     *
     * @param array         $requestData リクエストデータ
     * @param BaseDakokuDao $dao         タイムレコーダー機能の打刻処理のDao
     * @return array [bool $result（処理成否）, array $resultData（処理失敗時、呼び出し元への返却情報）]
     */
    private function executeTransInsertDakoku(array $requestData, BaseDakokuDao $dao): array
    {
        //TODO: 実装する
        $resultData = $requestData;
        return [true, $resultData];
    }


    /**
     * 打刻付加情報登録トランザクション処理。
     *
     * 以下のテーブルへの登録を行う
     * ・[XXXXXXXXX]
     *
     * @param array         $requestData リクエストデータ
     * @param BaseDakokuDao $dao         タイムレコーダー機能の打刻処理のDao
     * @return array [bool $result（処理成否）, array $resultData（処理失敗時、呼び出し元への返却情報）]
     */
    private function executeTransInsertDakokuAppend(array $requestData, BaseDakokuDao $dao): array
    {
        //TODO: 実装する
        $resultData = $requestData;
        return [true, $resultData];
    }


    /**
     * 不正なデータかどうか判定する処理。
     *
     * 以下の不正データを検出する。
     * ・XXXXXXXXXX
     *
     * @param array         $requestData リクエストデータ
     * @param BaseDakokuDao $dao         タイムレコーダー機能の打刻処理のDao
     * @return array [bool $result（処理成否）, array $resultData（処理失敗時、呼び出し元への返却情報）]
     */
    private function validateDakokuData(array $requestData, BaseDakokuDao $dao): array
    {
        //TODO: 実装する
        $response = $requestData;
        return [true, $response];
    }


    /**
     * 実績登録トランザクション処理。
     *
     * 以下のテーブルへの登録を行う
     * ・[XXXXXXXXX]
     *
     * @param array         $requestData リクエストデータ
     * @param BaseDakokuDao $dao         タイムレコーダー機能の打刻処理のDao
     * @return array [bool $result（処理成否）, array $resultData（処理失敗時、呼び出し元への返却情報）]
     */
    private function executeTransInsertKintai(array $requestData, BaseDakokuDao $dao): array
    {
        //TODO: 実装する
        $resultData = $requestData;
        return [true, $resultData];
    }


    /**
     * 人件費計算呼び出し前処理。
     *
     * 以下のテーブルへの登録を行う
     * ・[XXXXXXXXX]
     *
     * @param array         $requestData リクエストデータ
     * @param BaseDakokuDao $dao         タイムレコーダー機能の打刻処理のDao
     * @return array [bool $result（処理成否）, array $resultData（処理失敗時、呼び出し元への返却情報）]
     */
    private function preCallKickExeKintai2Batch(array $requestData, BaseDakokuDao $dao): array
    {
        //TODO: 実装する
        $resultData = $requestData;
        return [true, true, $resultData];
    }


    /**
     * 人件費計算呼び出し処理。
     *
     * 勤怠共通バッチ「Kintai2Batch.exe」を呼び出す
     *
     * @param array         $requestData リクエストデータ
     * @param BaseDakokuDao $dao         タイムレコーダー機能の打刻処理のDao
     * @return array [bool $result（処理成否）, array $resultData（処理失敗時、呼び出し元への返却情報）]
     */
    private function executeKickExeKintai2Batch(array $requestData, BaseDakokuDao $dao): array
    {
        //TODO: 実装する
        //TODO: $result = $this->kickExeKintai2Batch($dao, $criteria);
        //TODO: を呼び出す感じ
        return $requestData;
    }
    //endregion
}
