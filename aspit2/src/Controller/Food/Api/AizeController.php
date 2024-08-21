<?php

namespace App\Controller\Food\Api;

use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\AizeDao;
use App\Controller\Food\BaseAspitKintaiController;
use Cake\Core\Configure;
use Cake\Event\Event;
use CURLFile;
use ReflectionClass;
use ReflectionException;

/**
 * 顔認証で使用するAIZE連携用APIコントローラー。
 *
 * タイムレコーダー（Web・ローカル）から呼ばれる想定
 * URL:/ASPIT_BASE/food/api/aize/ と対応
 *
 * @category Controller
 * @version  Rev 22.6.7   V2A9-196 (株)トリプルアイズ顔認証システム連携機能追加 by 吉村
 * @version  Rev 24.7.31  V2A9-1030 タイムレコーダー打刻処理の改修の件（s-1321） by 白水
 */
class AizeController extends BaseAspitKintaiController
{
    //region 定数
    /** 画面Revision。 */
    private const REVISION = '22.6.7';
    /** @var string 制限ログオンキー */
    private const RESTRICTED_LOGON_KEY = 'timeRecorderId';
    /** @var string AIZE API用のベースURL */
    private const URL_BASE_AIZE_API = 'https://api.aize.jp/face-v1.0';
    //endregion

    //region 前処理メソッド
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
        if ($this->request->getCookie(self::RESTRICTED_LOGON_KEY)) {
            //・タイムレコーダーからのアクセスの場合、ログオンチェック無効・制限ログオンチェック有効（timeRecorderId）
            $this->AspitAuth->disableLogonValidator();
            $this->setRestrictedLogonKey(self::RESTRICTED_LOGON_KEY);
        }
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
        $this->disableAutoRender();
        //BaseAspitFoodControllerのbeforeFilter()を呼びたくないためnullをreturn
        return null;
    }
    //endregion


    //region ＡＰＩのアクションメソッド
    /**
     * 最大パターン登録数を取得する。
     *
     * リクエストクエリパラメータ
     * ・kigyoCode:企業CD
     *
     * URL:/ASPIT_BASE/food/api/aize/get-max-number-of-pattern で呼ばれる。
     */
    public function getMaxNumberOfPattern()
    {
        $this->request->allowMethod(['get']);
        $this->logger->operation('最大パターン登録数取得');
        $requestData = $this->request->getQuery();
        $this->logger->debug('AizeController->getMaxNumberOfPattern：最大パターン登録数取得：' . self::dataTo1Line($requestData));

        try {
            $responseData = $this->getMaxNumberOfPatternLogic($requestData);
        } catch (AspitException $e) {
            //異常終了
            $this->logger->error('AizeController->getMaxNumberOfPattern：', $e);
            $responseData = ['result' => false, 'resultMessage' => $e->getMessage(), 'maxNumberOfPattern' => ''];
        }

        //結果返却
        $this->setResponseAsJson($responseData);

    }

    /**
     * getMaxNumberOfPattern()の処理実装。
     *
     * @param array $requestData リクエストデータ
     * @return array レスポンスデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function getMaxNumberOfPatternLogic(array $requestData): array
    {
        //パラメータチェック
        if (!$this->notEmpty($requestData['kigyoCode']) ||
            !is_numeric($requestData['kigyoCode'])) {
            return ['result' => false, 'errorCode' => 2, 'resultMessage' => 'パラメータが不正です。', 'maxNumberOfPattern' => ''];
        }

        $dao = new AizeDao($this);

        //最大パターン登録数の取得
        try {
            $apiData = $dao->selectAizeApiData($requestData['kigyoCode']);
        } catch (AspitNoRecordException $e) {
            $this->logger->error('AizeController->getMaxNumberOfPatternLogic：', $e);
            return ['result' => false, 'errorCode' => 3, 'resultMessage' => '最大パターン登録数の取得に失敗しました。', 'maxNumberOfPattern' => ''];
        }

        //正常終了
        return [
            'result'             => true,
            'resultMessage'      => '',
            'maxNumberOfPattern' => $apiData['最大パターン登録数'],
        ];
    }


    /**
     * 撮影した顔画像での顔認証を試みる。
     *
     * リクエストボディパラメータ
     * ・kigyoCode:企業CD
     * ・shainCode:社員CD
     * ・tenpoCode:店舗CD
     * ・today:本日日付
     * ・face:顔画像
     *
     * 認証結果を返却。
     *
     * URL:/ASPIT_BASE/food/api/aize/identify で呼ばれる。
     */
    public function identify()
    {
        $this->request->allowMethod(['post']);
        $this->logger->operation('認証');
        $requestData = $this->request->getData() + ['kigyoCode' => '', 'shainCode' => '', 'tenpoCode' => '', 'today' => ''];
        $this->logger->debug('AizeController->identify：認証：' . self::dataTo1Line($requestData));

        try {
            $responseData = $this->identifyLogic($requestData);
        } catch (AspitException $e) {
            //異常終了
            $this->logger->error('AizeController->identify：', $e);
            $responseData = ['result' => false, 'errorCode' => 2, 'resultMessage' => $e->getMessage(), 'shainCode' => '', 'identificationId' => ''];
        }

        //結果返却
        $this->setResponseAsJson($responseData);
    }

    /**
     * identify()の処理実装。
     *
     * @param array $requestData リクエストデータ
     * @return array レスポンスデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function identifyLogic(array $requestData): array
    {
        //パラメータチェック
        if (!array_key_exists('face', $requestData) ||
            !array_key_exists('size', $requestData['face']) ||
            $requestData['face']['size'] === 0 ||
            !$this->notEmpty($requestData['kigyoCode']) ||
            !is_numeric($requestData['kigyoCode'])) {
            return ['result' => false, 'errorCode' => 2, 'resultMessage' => 'パラメータが不正です。', 'shainCode' => '', 'identificationId' => ''];
        }

        $dao = new AizeDao($this);

        //ApiKeyの取得
        try {
            $apiData = $dao->selectAizeApiData($requestData['kigyoCode']);
        } catch (AspitNoRecordException $e) {
            $this->logger->error('AizeController->identifyLogic：', $e);
            return ['result' => false, 'errorCode' => 3, 'resultMessage' => 'ApiKeyの取得に失敗しました。', 'shainCode' => '', 'identificationId' => ''];
        }

        //AIZE APIの呼び出し
        $confidence_threshold = Configure::read('Aspit.inner.aize.confidence_threshold', 0.6);
        $params = [
            'file' => new CURLFile($_FILES['face']['tmp_name'], 'image/jpeg', 'api_image.jpg'),
            'data' => '{"confidence_threshold":' . $confidence_threshold . '}',
        ];
        try {
            [$responseCode, $apiResult] = $this->callAizeApi('/identify', 'POST', $apiData['ApiKey'], $params);
        } catch (AspitException $e) {
            $this->logger->error('AizeController->identifyLogic：', $e);
            $dao->insertLIdentifyFaceImage($requestData['kigyoCode'], $requestData['shainCode'], '', false);
            return ['result' => false, 'errorCode' => 2, 'resultMessage' => $e->getMessage(), 'shainCode' => '', 'identificationId' => ''];
        }
        $apiResponse = json_decode($apiResult, true);
        if (array_key_exists('identification_id', $apiResponse)) {
            $identificationId = $apiResponse['identification_id'];
        } else {
            $identificationId = '';
        }
        if ($responseCode < 200 || $responseCode >= 400) {
            $dao->insertLIdentifyFaceImage($requestData['kigyoCode'], $requestData['shainCode'], $identificationId, false);
            /** @noinspection SpellCheckingInspection */
            if ($apiResponse['code'] === 'faile_no_detect_face') {
                $errorCode = 1;
            } else {
                $errorCode = 2;
            }
            $this->logger->error('AizeController->identifyLogic：' . $apiResponse['message']);
            return ['result' => false, 'errorCode' => $errorCode, 'resultMessage' => $apiResponse['message'], 'shainCode' => '', 'identificationId' => $identificationId];
        }
        if (array_key_exists('person_id', $apiResponse)) {
            $personId = $apiResponse['person_id'];
        } else {
            $this->logger->error('AizeController->identifyLogic：認証に失敗しました');
            $dao->insertLIdentifyFaceImage($requestData['kigyoCode'], $requestData['shainCode'], $identificationId, false);
            return ['result' => false, 'errorCode' => 1, 'resultMessage' => '認証に失敗しました。', 'shainCode' => '', 'identificationId' => $identificationId];
        }


        try {
            //マスタ顔画像マスタと比較
            $shainCode = $dao->selectShainCodeFromMasterFaceImages($requestData['kigyoCode'], $requestData['shainCode'], $personId);
            //顔認証・常時　WEB版の時　（現状は引数に店舗CDがある時のみ）
            if ($requestData['tenpoCode']) {
                // 従業員の指定店舗への出勤または応援可否判定
                if (!$dao->selectExistsEmployee($requestData['kigyoCode'], $requestData['tenpoCode'], $shainCode, $requestData['today'])) {
                    $this->logger->error('AizeController->identifyLogic：該当する従業員は存在しません');
                    $dao->insertLIdentifyFaceImage($requestData['kigyoCode'], $shainCode, $identificationId, false);
                    return ['result' => false, 'errorCode' => 1, 'resultMessage' => '認証に失敗しました。', 'shainCode' => '', 'identificationId' => $identificationId];
                }
            }
        } catch (AspitNoRecordException $e) {
            $this->logger->error('AizeController->identifyLogic：', $e);
            $dao->insertLIdentifyFaceImage($requestData['kigyoCode'], $requestData['shainCode'], $identificationId, false);
            return ['result' => false, 'errorCode' => 1, 'resultMessage' => '認証に失敗しました。', 'shainCode' => '', 'identificationId' => $identificationId];
        } catch (AspitDatabaseException $e) {
            $this->logger->error('AizeController->identifyLogic：', $e);
            $dao->insertLIdentifyFaceImage($requestData['kigyoCode'], $requestData['shainCode'], $identificationId, false);
            return ['result' => false, 'errorCode' => 2, 'resultMessage' => $e->getMessage(), 'shainCode' => '', 'identificationId' => ''];
        }

        $dao->insertLIdentifyFaceImage($requestData['kigyoCode'], $shainCode, $identificationId, true);

        //正常終了
        return [
            'result'             => true,
            'resultMessage'      => '',
            'shainCode'          => $shainCode,
            'identificationId'   => $identificationId,
            'faceLimitTimeStamp' => date_create('+120 second')->getTimestamp(),
        ];
    }

    /**
     * マスタ顔画像の新規登録を要求する。
     *
     * リクエストボディパラメータ
     * ・kigyoCode:企業CD
     * ・shainCode:社員CD
     * ・face:顔画像
     *
     * 処理結果を返却。
     *
     * URL:/ASPIT_BASE/food/api/aize/create-person で呼ばれる。
     */
    public function createPerson()
    {
        $this->request->allowMethod(['post']);
        $this->logger->operation('マスタ顔画像登録');
        $requestData = $this->request->getData() + ['kigyoCode' => '', 'shainCode' => ''];
        $this->logger->debug('AizeController->createPerson：マスタ顔画像登録：' . self::dataTo1Line($requestData));

        try {
            $responseData = $this->createPersonLogic($requestData);
        } catch (AspitException $e) {
            //異常終了
            $this->logger->error('AizeController->createPerson：', $e);
            $responseData = ['result' => false, 'errorCode' => 2, 'resultMessage' => $e->getMessage()];
        }

        //結果返却
        $this->setResponseAsJson($responseData);
    }

    /**
     * createPerson()の処理実装。
     *
     * @param array $requestData リクエストデータ
     * @return array レスポンスデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createPersonLogic(array $requestData): array
    {
        //パラメータチェック
        if (!array_key_exists('face', $requestData) ||
            !array_key_exists('size', $requestData['face']) ||
            $requestData['face']['size'] === 0 ||
            !$this->notEmpty($requestData['kigyoCode']) ||
            !is_numeric($requestData['kigyoCode']) ||
            !$this->notEmpty($requestData['shainCode']) ||
            !is_numeric($requestData['shainCode'])) {
            return ['result' => false, 'errorCode' => 2, 'resultMessage' => 'パラメータが不正です。'];
        }
        $dao = new AizeDao($this);

        //ApiKeyの取得
        try {
            $apiData = $dao->selectAizeApiData($requestData['kigyoCode']);
        } catch (AspitNoRecordException $e) {
            $this->logger->error('AizeController->createPersonLogic：', $e);
            return ['result' => false, 'errorCode' => 3, 'resultMessage' => 'ApiKeyの取得に失敗しました。'];
        }

        //パターンIDの取得
        $patternIdList = $dao->selectPatternIdList($requestData['kigyoCode'], $requestData['shainCode']);
        if (count($patternIdList) >= $apiData['最大パターン登録数']) {
            $this->logger->error('AizeController->createPersonLogic：既にパターン数上限まで登録済みのため、これ以上登録できません。');
            return ['result' => false, 'errorCode' => 3, 'resultMessage' => '既にパターン数上限まで登録済みのため、これ以上登録できません。'];
        }
        foreach (range(1, $apiData['最大パターン登録数']) as $patternId) {
            if (!in_array($patternId, $patternIdList)) {
                break;
            }
        }

        //AIZE APIの呼び出し
        $params = [
            'file' => new CURLFile($_FILES['face']['tmp_name'], 'image/jpeg', 'api_image.jpg'),
            'data' => sprintf('{"user_data":"%s", "image_preserve": true}', $requestData['shainCode']),
        ];
        $logId = $dao->insertLAizeApiCallLog(AizeDao::EXEC_KUBUN_INSERT, $requestData['kigyoCode'], $requestData['shainCode']);
        try {
            [$responseCode, $apiResult] = $this->callAizeApi('/persons', 'POST', $apiData['ApiKey'], $params);
        } catch (AspitException $e) {
            $this->logger->error('AizeController->createPersonLogic：', $e);
            $dao->updateLAizeApiCallLog($logId, AizeDao::EXEC_STATUS_FAILED, '', $this->getSimpleName($e), $e->getMessage());
            return ['result' => false, 'errorCode' => 2, 'resultMessage' => $e->getMessage()];
        }
        $apiResponse = json_decode($apiResult, true);
        if ($responseCode < 200 || $responseCode >= 400) {
            $this->logger->error('AizeController->createPersonLogic：' . $apiResponse['message']);
            $dao->updateLAizeApiCallLog($logId, AizeDao::EXEC_STATUS_FAILED, '', $apiResponse['code'], $apiResponse['message']);
            return ['result' => false, 'errorCode' => 2, 'resultMessage' => $apiResponse['message']];
        }
        if (!array_key_exists('person_id', $apiResponse)) {
            $this->logger->error('AizeController->createPersonLogic：' . $apiResponse['message']);
            $dao->updateLAizeApiCallLog($logId, AizeDao::EXEC_STATUS_FAILED, '', $apiResponse['code'], $apiResponse['message']);
            return ['result' => false, 'errorCode' => 2, 'resultMessage' => $apiResponse['message']];
        }
        $dao->updateLAizeApiCallLog($logId, AizeDao::EXEC_STATUS_SUCCESS, $apiResponse['person_id']);

        //マスタ顔画像マスタに登録
        $dao->insertMasterFaceImages($requestData['kigyoCode'], $requestData['shainCode'], $patternId, $apiResponse['person_id']);
        //[L_マスタ顔画像変更履歴]に登録
        $dao->insertLMasterFaceImageChangeHistory($requestData['kigyoCode'], $requestData['shainCode'], $patternId, AizeDao::EXEC_KUBUN_INSERT);

        //正常終了
        return ['result' => true, 'resultMessage' => ''];
    }

    /**
     * 登録されたマスタ顔画像の削除を要求する。
     *
     * リクエストボディパラメータ
     * ・kigyoCode:企業CD
     * ・shainCode:社員CD
     * ・patternId:パターンID
     *
     * 処理結果を返却。
     *
     * URL:/ASPIT_BASE/food/api/aize/delete-person で呼ばれる。
     */
    public function deletePerson()
    {
        $this->request->allowMethod(['delete', 'post']);
        $this->logger->operation('マスタ顔画像削除');
        $requestData = $this->request->getData();
        $this->logger->debug('AizeController->deletePerson：マスタ顔画像削除：' . self::dataTo1Line($requestData));

        try {
            $responseData = $this->deletePersonLogic($requestData);
        } catch (AspitException $e) {
            //異常終了
            $this->logger->error('AizeController->deletePerson：', $e);
            $responseData = ['result' => false, 'errorCode' => 2, 'resultMessage' => $e->getMessage()];
        }

        //結果返却
        $this->setResponseAsJson($responseData);
    }

    /**
     * deletePerson()の処理実装。
     *
     * @param array $requestData リクエストデータ
     * @return array レスポンスデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deletePersonLogic(array $requestData): array
    {
        //パラメータチェック
        if (!$this->notEmpty($requestData['kigyoCode']) ||
            !is_numeric($requestData['kigyoCode']) ||
            !$this->notEmpty($requestData['shainCode']) ||
            !is_numeric($requestData['shainCode']) ||
            !$this->notEmpty($requestData['patternId']) ||
            !is_numeric($requestData['patternId'])) {
            return ['result' => false, 'errorCode' => 2, 'resultMessage' => 'パラメータが不正です。'];
        }
        $dao = new AizeDao($this);

        //ApiKeyの取得
        try {
            $apiData = $dao->selectAizeApiData($requestData['kigyoCode']);
        } catch (AspitNoRecordException $e) {
            $this->logger->error('AizeController->deletePersonLogic：', $e);
            return ['result' => false, 'errorCode' => 3, 'resultMessage' => 'ApiKeyの取得に失敗しました。'];
        }

        //person_idの取得
        try {
            $personId = $dao->selectPersonId($requestData['kigyoCode'], $requestData['shainCode'], $requestData['patternId']);
        } catch (AspitNoRecordException $e) {
            $this->logger->error('AizeController->deletePersonLogic：', $e);
            return ['result' => false, 'errorCode' => 3, 'resultMessage' => '削除対象が存在しません。'];
        }

        //AIZE APIの呼び出し
        $logId = $dao->insertLAizeApiCallLog(AizeDao::EXEC_KUBUN_DELETE, $requestData['kigyoCode'], $requestData['shainCode']);
        try {
            [$responseCode, $apiResult] = $this->callAizeApi(sprintf('/persons/%s', $personId), 'DELETE', $apiData['ApiKey']);
        } catch (AspitException $e) {
            $this->logger->error('AizeController->deletePersonLogic：', $e);
            $dao->updateLAizeApiCallLog($logId, AizeDao::EXEC_STATUS_FAILED, $personId, $this->getSimpleName($e), $e->getMessage());
            return ['result' => false, 'errorCode' => 2, 'resultMessage' => $e->getMessage()];
        }
        if ($responseCode < 200 || $responseCode >= 400) {
            $apiResponse = json_decode($apiResult, true);
            $this->logger->error('AizeController->deletePersonLogic：' . $apiResponse['message']);
            $dao->updateLAizeApiCallLog($logId, AizeDao::EXEC_STATUS_FAILED, $personId, $apiResponse['code'], $apiResponse['message']);
            if ($apiResponse['code'] === 'not_found_person_id') {
                $errorCode = 3;
            } else {
                $errorCode = 2;
            }
            return ['result' => false, 'errorCode' => $errorCode, 'resultMessage' => $apiResponse['message']];
        }

        $dao->updateLAizeApiCallLog($logId, AizeDao::EXEC_STATUS_SUCCESS, $personId);

        //マスタ顔画像マスタのレコード削除
        $dao->deleteMasterFaceImages($requestData['kigyoCode'], $requestData['shainCode'], $requestData['patternId']);
        //[L_マスタ顔画像変更履歴]に登録
        $dao->insertLMasterFaceImageChangeHistory($requestData['kigyoCode'], $requestData['shainCode'], $requestData['patternId'], AizeDao::EXEC_KUBUN_DELETE);

        //正常終了
        return ['result' => true, 'resultMessage' => ''];
    }

    /**
     * 登録されたマスタ顔画像を取得する。
     *
     * リクエストクエリパラメータ
     * ・kigyoCode:企業CD
     * ・shainCode:社員CD
     * ・patternId:パターンID
     *
     * アスピットファイルサーバ上のファイルを指すURLを返却。
     *
     * URL:/ASPIT_BASE/food/api/aize/get-person-image で呼ばれる。
     */
    public function getPersonImage()
    {
        $this->request->allowMethod(['get']);
        $this->logger->operation('マスタ顔画像取得');
        $requestData = $this->request->getQuery();
        $this->logger->debug('AizeController->getPersonImage：マスタ顔画像取得：' . self::dataTo1Line($requestData));

        try {
            $responseData = $this->getPersonImageLogic($requestData);
        } catch (AspitException $e) {
            //異常終了
            $this->logger->error('AizeController->getPersonImage：', $e);
            $responseData = ['result' => false, 'errorCode' => 2, 'resultMessage' => $e->getMessage(), 'fileUrl' => ''];
        }

        //結果返却
        $this->setResponseAsJson($responseData);
    }

    /**
     * getPersonImage()の処理実装。
     *
     * @param array $requestData リクエストデータ
     * @return array レスポンスデータ
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException         API呼び出し失敗時
     */
    private function getPersonImageLogic(array $requestData): array
    {
        //パラメータチェック
        if (!$this->notEmpty($requestData['kigyoCode']) ||
            !is_numeric($requestData['kigyoCode']) ||
            !$this->notEmpty($requestData['shainCode']) ||
            !is_numeric($requestData['shainCode']) ||
            !$this->notEmpty($requestData['patternId']) ||
            !is_numeric($requestData['patternId'])) {
            return ['result' => false, 'errorCode' => 2, 'resultMessage' => 'パラメータが不正です。', 'fileUrl' => ''];
        }
        $dao = new AizeDao($this);

        //ApiKeyの取得
        try {
            $apiData = $dao->selectAizeApiData($requestData['kigyoCode']);
        } catch (AspitNoRecordException $e) {
            $this->logger->error('AizeController->getPersonImageLogic：', $e);
            return ['result' => false, 'errorCode' => 3, 'resultMessage' => 'ApiKeyの取得に失敗しました。', 'fileUrl' => ''];
        }

        //person_idの取得
        try {
            $personId = $dao->selectPersonId($requestData['kigyoCode'], $requestData['shainCode'], $requestData['patternId']);
        } catch (AspitNoRecordException $e) {
            $this->logger->error('AizeController->getPersonImageLogic：', $e);
            return ['result' => false, 'errorCode' => 3, 'resultMessage' => '取得対象が存在しません。', 'fileUrl' => ''];
        }

        //ファイル存在チェック
        $folderPath = AspitPath::getPathOfFileServerUpload() . DS . 'TBF380' . DS . $requestData['kigyoCode'] . DS . 'person';
        $fileName = $personId . '.jpeg';
        $filePath = $folderPath . DS . $fileName;
        if (!file_exists($filePath)) {
            //AIZE APIの呼び出し
            [$responseCode, $apiResult] = $this->callAizeApi(sprintf('/image/%s', $personId), 'GET', $apiData['ApiKey']);
            if ($responseCode < 200 || $responseCode >= 400) {
                $apiResponse = json_decode($apiResult, true);
                $this->logger->error('AizeController->getPersonImageLogic：' . $apiResponse['message']);
                return ['result' => false, 'errorCode' => 3, 'resultMessage' => $apiResponse['message'], 'fileUrl' => ''];
            }
            if (!file_exists($folderPath)) {
                mkdir($folderPath, 0777, true);
            }
            if (file_put_contents($filePath, $apiResult) === false) {
                $this->logger->error('AizeController->getPersonImageLogic：取得に失敗しました。');
                return ['result' => false, 'errorCode' => 3, 'resultMessage' => '取得に失敗しました。', 'fileUrl' => ''];
            }
        }
        $fileUrl = AspitPath::getBaseUrlOfFileServer() . 'TBF380/' . $requestData['kigyoCode'] . '/person/' . $fileName;

        //正常終了;
        return ['result' => true, 'resultMessage' => '', 'fileUrl' => $fileUrl];
    }

    /**
     * 登録された打刻時顔画像を取得する。
     *
     * リクエストクエリパラメータ
     * ・kigyoCode:企業CD
     * ・shainCode:社員CD
     * ・identificationDateTime:認証日時
     *
     * 処理結果を返却。
     *
     * URL:/ASPIT_BASE/food/api/aize/get-identify-image で呼ばれる。
     */
    public function getIdentifyImage()
    {
        $this->request->allowMethod(['get']);
        $this->logger->operation('打刻時顔画像取得');
        $requestData = $this->request->getQuery();
        $this->logger->debug('AizeController->getIdentifyImage：打刻時顔画像取得：' . self::dataTo1Line($requestData));

        try {
            $responseData = $this->getIdentifyImageLogic($requestData);
        } catch (AspitException $e) {
            //異常終了
            $this->logger->error('AizeController->getIdentifyImage：', $e);
            $responseData = ['result' => false, 'errorCode' => 2, 'resultMessage' => $e->getMessage(), 'fileUrl' => ''];
        }

        //結果返却
        $this->setResponseAsJson($responseData);
    }

    /**
     * getIdentifyImage()の処理実装。
     *
     * @param array $requestData リクエストデータ
     * @return array レスポンスデータ
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException         API呼び出し失敗時
     */
    private function getIdentifyImageLogic(array $requestData): array
    {
        //パラメータチェック
        if (!$this->notEmpty($requestData['kigyoCode']) ||
            !is_numeric($requestData['kigyoCode']) ||
            !$this->notEmpty($requestData['shainCode']) ||
            !is_numeric($requestData['shainCode']) ||
            !$this->notEmpty($requestData['identificationDateTime'])) {
            return ['result' => false, 'errorCode' => 2, 'resultMessage' => 'パラメータが不正です。', 'fileUrl' => ''];
        }
        $dao = new AizeDao($this);

        //ApiKeyの取得
        try {
            $apiData = $dao->selectAizeApiData($requestData['kigyoCode']);
        } catch (AspitNoRecordException $e) {
            $this->logger->error('AizeController->getIdentifyImageLogic：', $e);
            return ['result' => false, 'errorCode' => 3, 'resultMessage' => 'ApiKeyの取得に失敗しました。', 'fileUrl' => ''];
        }

        //identification_idの取得
        try {
            $identificationId = $dao->selectIdentificationId($requestData['kigyoCode'], $requestData['shainCode'], $requestData['identificationDateTime']);
        } catch (AspitNoRecordException $e) {
            $this->logger->error('AizeController->getIdentifyImageLogic：', $e);
            return ['result' => false, 'errorCode' => 3, 'resultMessage' => '取得対象が存在しません。', 'fileUrl' => ''];
        }
        if (!$this->notEmpty($identificationId)) {
            $this->logger->error('AizeController->getIdentifyImageLogic：取得対象が存在しません。');
            return ['result' => false, 'errorCode' => 3, 'resultMessage' => '取得対象が存在しません。', 'fileUrl' => ''];
        }

        //ファイル存在チェック
        $folderPath = AspitPath::getPathOfFileServerUpload() . DS . 'TBF380' . DS . $requestData['kigyoCode'] . DS . 'identification';
        $fileName = $identificationId . '.jpeg';
        $filePath = $folderPath . DS . $fileName;
        if (!file_exists($filePath)) {
            //AIZE APIの呼び出し
            [$responseCode, $apiResult] = $this->callAizeApi(sprintf('/image/identify/%s', $identificationId), 'GET', $apiData['ApiKey']);
            if ($responseCode < 200 || $responseCode >= 400) {
                $apiResponse = json_decode($apiResult, true);
                $this->logger->error('AizeController->getIdentifyImageLogic：' . $apiResponse['message']);
                return ['result' => false, 'errorCode' => 3, 'resultMessage' => $apiResponse['message'], 'fileUrl' => ''];
            }
            if (!file_exists($folderPath)) {
                mkdir($folderPath, 0777, true);
            }
            if (file_put_contents($filePath, $apiResult) === false) {
                $this->logger->error('AizeController->getIdentifyImageLogic：取得に失敗しました。');
                return ['result' => false, 'errorCode' => 3, 'resultMessage' => '取得に失敗しました。', 'fileUrl' => ''];
            }
        }
        $fileUrl = AspitPath::getBaseUrlOfFileServer() . 'TBF380/' . $requestData['kigyoCode'] . '/identification/' . $fileName;

        //正常終了;
        return ['result' => true, 'resultMessage' => '', 'fileUrl' => $fileUrl];
    }
    //endregion

    /**
     * データを１行の文字列にする。
     *
     * @param mixed $data データ
     * @return string １行の文字列。
     */
    private static function dataTo1Line($data): string
    {
        return str_replace(["\r\n", "\r", "\n"], '', var_export($data, TRUE));
    }

    /**
     * AIZE APIの呼び出し処理
     *
     * @param string $apiUrl    呼び出すAPIのURLのBASEより後の部分
     * @param string $apiMethod 呼び出すAPIのHTTPメソッド種別
     * @param string $apiKey    AIZE API用のApiKey
     * @param array  $params    POSTの場合のパラメータ
     * @return array [レスポンスコード, 実行結果文字列]
     * @throws AspitException API呼び出し失敗時
     */
    private function callAizeApi(string $apiUrl, string $apiMethod, string $apiKey, array $params = []): array
    {
        $curl = curl_init();
        try {
            $url = self::URL_BASE_AIZE_API . $apiUrl;
            $header = [sprintf('x-api-key: %s', $apiKey)];
            if ($params) {
                $header += ['Content-Type: multipart/form-data'];
            }
            $options = [
                CURLOPT_URL            => $url,
                CURLOPT_CUSTOMREQUEST  => $apiMethod,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER     => $header,
            ];
            if ($params) {
                $options += [CURLOPT_POSTFIELDS => $params];
            }
            curl_setopt_array($curl, $options);
            $apiResult = curl_exec($curl);

            if ($apiResult === false) {
                //API呼び出し失敗
                throw new AspitException(curl_error($curl));
            }
            $responseCode = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
            //$this->logger->debug('AizeController->callAizeApi：RESPONSE_CODE=' . $responseCode);
            return [$responseCode, $apiResult];
        } finally {
            curl_close($curl);
        }
    }

    /**
     * 結果返却用メソッド。
     *
     * @param mixed $responseData 返却するデータ
     * @return void
     */
    private function setResponseAsJson($responseData)
    {
        $this->response = $this->getResponse()->withType('application/json')->withStringBody(json_encode($responseData));
    }

    /**
     * 短いクラス名の取得
     *
     * @param mixed $obj 調べるオブジェクト
     * @return string クラス名
     */
    private function getSimpleName($obj): string
    {
        try {
            return (new ReflectionClass($obj))->getShortName();
        } catch (ReflectionException $e) {
            return get_class($obj);
        }
    }

    //region 継承に伴い実装が必要な３メソッド（このコントローラーでは使用無し）

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see \App\Controller\Food\BaseAspitFoodController
     */
    public function getFCMode(): string
    {
        return FcMode::NORMAL;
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
     * @see \App\Controller\Food\BaseAspitFoodController
     */
    public function getBaseDate(): string
    {
        return date_create_immutable()->format(DateTimeUtility::DATE);
    }
    //endregion
}
