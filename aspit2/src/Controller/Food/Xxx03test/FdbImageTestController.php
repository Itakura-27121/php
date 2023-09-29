<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx03test;

//インポート
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;

/**
 * FDB画像表示部品のテスト用コントローラー。
 *
 * URL:/ASPIT_BASE/food/xxx03test/fdb-image-test/ と対応
 *
 * @category Controller
 */
class FdbImageTestController extends BaseAspitXxx03testController
{
    /** 画面Revision。 */
    const REVISION = 'YY.M.D';

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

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
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/xxx03test/fdb-image-test/index で呼ばれる
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('FdbImageTestController->index：画面表示');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(99999, 0);
        $this->browserTitle = 'FDB画像表示部品テスト';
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
