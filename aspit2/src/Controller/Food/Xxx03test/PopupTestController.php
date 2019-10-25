<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx03test;

//インポート
use App\Common\Exception\AspitException;

/**
 * ポップアップのテスト用コントローラー（呼び出し元）。
 *
 * URL:/ASPIT_BASE/food/xxx03test/popupTest/ と対応
 *
 * @category Controller
 */
class PopupTestController extends BaseAspitTestController
{
    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/xxx03test/popupTest/index で呼ばれる
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('ポップアップのテスト用画面（呼び出し元）初期表示');
        $this->logger->debug('PopupTestController->index：画面表示');

        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(0, 0);
        $this->browserTitle = 'ポップアップテスト（呼び出し元）';
        $this->mainTitle = 'ポップアップテスト（呼び出し元）';
    }
}
