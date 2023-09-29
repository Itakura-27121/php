<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx03test;

//インポート
use App\Common\Exception\AspitException;

/**
 * 有休履歴一覧レイヤの共通化テスト用コントローラー。
 *
 * URL:/ASPIT_BASE/food/xxx03test/paid-holiday-history-test/ と対応
 *
 * @category Controller
 */
class PaidHolidayHistoryTestController extends BaseAspitTestController
{
    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/xxx03test/paid-holiday-history-test/index で呼ばれる
     * http://cos1303/aspit2/js/Food/Xxx03test/PaidHolidayHistoryTest.js
     * http://cos1303/aspit2/css/Food/Xxx03test/PaidHolidayHistoryTest.css
     */
    public function index()
    {
        $this->logger->debug('有休履歴一覧レイヤの共通化テスト用画面初期表示');
        $this->logger->debug('PaidHolidayHistoryTestController->index：画面表示');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        try {
            parent::initializeForIndexPage(0, 0);
        } catch (AspitException $e) {
        }
        $this->browserTitle = '有休履歴一覧レイヤの共通化テスト';
        $this->mainTitle = '有休履歴一覧レイヤの共通化テスト';
        $this->addJsUrlParameter('URL_LOAD_LAYER_PAID_HOLIDAY_HISTORY', '../Master/Tmf611', 'loadLayerPaidHolidayHistory');
    }
}
