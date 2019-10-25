<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx03test;

//インポート
use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Device;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Item\AspitSession;
use Cake\Event\Event;


/**
 * テスト画面用の基底コントローラー。
 *
 * @category Controller
 */
abstract class BaseAspitTestController extends BaseAspitXxx03testController
{
    /** 画面Revision。 */
    const REVISION = 'YY.M.D';

    /**
     * 共通で呼び出される初期処理
     */
    public function initialize()
    {
        //Aspit業務基盤コントローラーの初期処理を呼ぶ
        parent::initialize();
        //・ログオンチェック無効・画面利用可否チェック無効
        $this->AspitAuth->disableLogonValidator();
        $this->AspitAuth->disableAuthorizeValidator();
        $aspitSession = new AspitSession($this->request->session());
        /** @noinspection PhpDeprecationInspection リリース外プログラムなのでdeviceNumber()参照可 */
        if (!$aspitSession->deviceNumber()) {
            $aspitSession->setDeviceNumber(strval(Device::PC));
        }
        //画面Revisionの設定
        $this->revision = self::REVISION;
    }

    /**
     * ComponentのbeforeFilter()の後、Componentのstartup()の前に呼ばれる処理。
     *
     * アクションが存在しない場合でも呼ばれる。
     *
     * @param Event $event イベントオブジェクト
     * @throws AspitException DBエラー発生時
     */
    public function beforeFilter(Event $event)
    {
        //・DB接続（通常接続）
        $this->connectDatabase(ConnectionNo::STANDARD);
    }

    //↓以下の各画面で個別に実装が必要なメソッドを実装しておく。

    /**
     * 画面Revisionの返却メソッド。
     *
     * @return string 画面Revision。
     * @see \App\Controller\BaseAspitController
     */
    protected function getRevision(): string
    {
        return self::REVISION;
    }

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see \App\Controller\Food\BaseAspitFoodOldBackupController
     */
    public function getFCMode(): string
    {
        return FcMode::NORMAL;
    }

    /**
     * 抽出店舗区分の返却。
     *
     * @return string 抽出店舗区分。
     * @see \App\Controller\Food\BaseAspitFoodOldBackupController
     */
    public function getTenpoKubun(): string
    {
        return TenpoKubun::ALL;
    }

    /**
     * 閉店基点日の返却。
     *
     * @return string 閉店基点日。
     * @see \App\Controller\Food\BaseAspitFoodOldBackupController
     */
    public function getBaseDate(): string
    {
        return date_create('now')->format('Y/m/d');
    }
}
