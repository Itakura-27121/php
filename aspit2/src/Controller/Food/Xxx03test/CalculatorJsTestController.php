<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx03test;

//インポート
use App\Common\Dao\Food\MControlDao;
use App\Common\Exception\AspitException;

/**
 * Calculator.jsのテスト用コントローラー。
 *
 * URL:/ASPIT_BASE/food/xxx03test/CalculatorJsTest/ と対応
 *
 * @category Controller
 */
class CalculatorJsTestController extends BaseAspitTestController
{
    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/xxx03test/CalculatorJsTest/index で呼ばれる
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('CalculatorJsTestController->index：画面表示');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(99999, 0);
        $this->browserTitle = 'Calculator.jsのテスト用';

        //軽減税率、標準税率の取得
        $dao = new MControlDao($this);
        $data = $dao->selectData();
        //※実際には日付による新旧判断が必要だが、ここでは簡単のため新税率で固定
        $this->set('reducedTaxRate', $data['新軽減税率']);
        $this->set('standardTaxRate', $data['新消費税率']);
    }
}
