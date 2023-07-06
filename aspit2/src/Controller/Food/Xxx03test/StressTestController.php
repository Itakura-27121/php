<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx03test;

use App\Common\Exception\AspitDatabaseException;
use App\Controller\Food\Xxx03test\Dao\TestDao;

/**
 * コントローラー側での実験用コントローラー。
 *
 * PHP版の暫定版。
 * URL:/ASPIT_BASE/food/xxx03test/stress-test/ と対応
 *
 * @category Controller
 */
class StressTestController extends BaseAspitXxx03testController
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
        //画面Revisionの設定
        $this->revision = self::REVISION;
        //画面利用可否チェック無効
        $this->AspitAuth->disableAuthorizeValidator();
        //ログオン不要
        $this->AspitAuth->disableLogonValidator();
    }

    /**
     * 初期表示処理。
     *
     */
    public function index()
    {
        $this->logger->operation('負荷テスト画面初期表示');
        $this->logger->debug('StressTestController->index：負荷テスト画面初期表示');

        $stringList = [];
        $holidayList = [];

        $loop = $this->request->getQuery('loop', 0);
        if ($loop > 0) {
            for ($idx = 0; $idx < $loop; $idx++) {
                $stringList[] = sprintf('負荷テスト-%d', $idx + 1);
            }
        }
        $db = $this->request->getQuery('db', '');
        if ($db === 'true') {
            $dao = new TestDao($this);
            try {
                $holidayList = $dao->selectHolidayList('2010/04/01', '2017/03/31');
            } catch (AspitDatabaseException $e) {
                $this->logger->error('StressTestController->index：DB操作処理エラー', $e);
            }
        }
        $this->viewBuilder()->setLayout('aspit_blank');
        $this->set(compact('stringList', 'holidayList'));
    }

    //↓以下の各画面で個別に実装が必要なメソッド

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see BaseAspitFoodController
     */
    public function getFCMode(): string
    {
        return '';
    }

    /**
     * 抽出店舗区分の返却。
     *
     * @return string 抽出店舗区分。
     * @see BaseAspitFoodController
     */
    public function getTenpoKubun(): string
    {
        return '';
    }

    /**
     * 閉店基点日の返却。
     *
     * @return string 閉店基点日。
     * @see BaseAspitFoodController
     */
    public function getBaseDate(): string
    {
        return '';
    }
}
