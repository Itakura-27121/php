<?php

namespace App\Controller\Food\Api;

use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitKintaiController;
use Cake\Event\Event;

/**
 * 顔認証で使用するAIZE連携用APIコントローラー。
 *
 * タイムレコーダー（Web・ローカル）から呼ばれる想定
 * URL:/ASPIT_BASE/food/api/aize/ と対応
 *
 * @category Controller
 * @version  Rev 22.6.7' V2A9-196 (株)トリプルアイズ顔認証システム連携機能追加 by 吉村
 */
class AizeController extends BaseAspitKintaiController
{
    //region 定数
    /** 画面Revision。 */
    private const REVISION = '22.6.7';
    /** @var string 制限ログオンキー */
    private const RESTRICTED_LOGON_KEY = 'timeRecorderId';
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
            //ローカルタイムレコーダーからのアクセスの場合、通常のログオンチェックOFF制限ログオンチェックON
            $this->AspitAuth->disableLogonValidator();
            $this->setRestrictedLogonKey(self::RESTRICTED_LOGON_KEY);
        }
        //TODO: 動作確認の簡易化の為・後で削除
        $this->AspitAuth->disableLogonValidator();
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
     * 撮影した顔画像での顔認証を試みる。
     *
     * 認証結果を返却。
     *
     * URL:/ASPIT_BASE/food/api/aize/identify で呼ばれる。
     */
    public function identify()
    {
        $this->request->allowMethod(['post']);
        $this->logger->operation('認証');
        $this->logger->debug('AizeController->identify：認証：' . self::dataTo1Line($this->request->getData()));


        $result = true;
        $resultMessage = 'TEST';
        $shainCode = 99999999;
        $identificationId = '';

        //結果返却
        $this->setResponseAsJson(compact('result', 'resultMessage', 'shainCode', 'identificationId'));
    }

    /**
     * マスタ顔画像の新規登録を要求する。
     *
     * 処理結果を返却。
     *
     * URL:/ASPIT_BASE/food/api/aize/create-person で呼ばれる。
     */
    public function createPerson()
    {
        $this->request->allowMethod(['post']);
        $this->logger->operation('マスタ顔画像登録');
        $this->logger->debug('AizeController->createPerson：マスタ顔画像登録：' . self::dataTo1Line($this->request->getData()));


        $result = true;
        $resultMessage = 'TEST';

        //結果返却
        $this->setResponseAsJson(compact('result', 'resultMessage'));
    }

    /**
     * 登録されたマスタ顔画像の削除を要求する。
     *
     * 処理結果を返却。
     *
     * URL:/ASPIT_BASE/food/api/aize/delete-person で呼ばれる。
     */
    public function deletePerson()
    {
        $this->request->allowMethod(['delete', 'post']);
        $this->logger->operation('マスタ顔画像削除');
        $this->logger->debug('AizeController->deletePerson：マスタ顔画像削除：' . self::dataTo1Line($this->request->getData()));


        $result = true;
        $resultMessage = 'TEST';

        //結果返却
        $this->setResponseAsJson(compact('result', 'resultMessage'));
    }

    /**
     * 登録されたマスタ顔画像を取得する。
     *
     * アスピットファイルサーバ上のファイルを指すURLを返却。
     *
     * URL:/ASPIT_BASE/food/api/aize/get-person-image で呼ばれる。
     */
    public function getPersonImage()
    {
        $this->request->allowMethod(['get']);
        $this->logger->operation('マスタ顔画像取得');
        $this->logger->debug('AizeController->getPersonImage：マスタ顔画像取得：' . self::dataTo1Line($this->request->getQuery()));


        $result = true;
        $resultMessage = 'TEST';
        $url = 'http://cos1151/AspFileBackup_Kaihatsu/TEMP/logo_aspit.png';

        //結果返却
        $this->setResponseAsJson(compact('result', 'resultMessage', 'url'));
    }

    /**
     * 登録された打刻時顔画像を取得する。
     *
     * 処理結果を返却。
     *
     * URL:/ASPIT_BASE/food/api/aize/get-identify-image で呼ばれる。
     */
    public function getIdentifyImage()
    {
        $this->request->allowMethod(['get']);
        $this->logger->operation('打刻時顔画像取得');
        $this->logger->debug('AizeController->getIdentifyImage：打刻時顔画像取得：' . self::dataTo1Line($this->request->getQuery()));


        $result = true;
        $resultMessage = 'TEST';
        $url = 'http://cos1151/AspFileBackup_Kaihatsu/TEMP/logo_aspit.png';

        //結果返却
        $this->setResponseAsJson(compact('result', 'resultMessage', 'url'));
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
     * 結果返却用メソッド。
     *
     * @param mixed $responseData 返却するデータ
     * @return void
     */
    private function setResponseAsJson($responseData)
    {
        $this->response = $this->getResponse()->withType('application/json')->withStringBody(json_encode($responseData));
    }

    //region 継承に伴い実装が必要な３メソッド（個のコントローラーでは使用無し）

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
