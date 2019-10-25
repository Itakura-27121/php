<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx03test;

//インポート
use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Utility\DateTimeUtility;
use Cake\Event\Event;


/**
 * 制限ログオンのテスト用コントローラー。
 *
 * PHP版の暫定版。
 * URL:/ASPIT_BASE/food/xxx03test/RestrictedLogon/ と対応
 *
 * @category Controller
 */
class RestrictedLogonController extends BaseAspitXxx03testController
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
        //・ログオンチェック無効・制限ログオンチェック有効（timeRecorderId）
        $this->AspitAuth->disableLogonValidator();
        $this->setRestrictedLogonKey('timeRecorderId');
        //画面Revisionの設定
        $this->revision = self::REVISION;
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/xxx03test/RestrictedLogon/index で呼ばれる
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('制限ログオンのテスト画面初期表示');
        $this->logger->debug('RestrictedLogonController->index：画面表示');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(0, 0);
        $this->browserTitle = '制限ログオンのテスト';
        $this->mainTitle = '制限ログオンのテスト';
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
     * @see BaseAspitFoodController
     */
    public function getFCMode(): string
    {
        return FcMode::NORMAL;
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
     * @see BaseAspitFoodController
     */
    public function getBaseDate(): string
    {
        return date_create('today')->format(DateTimeUtility::DATE);
    }
}
