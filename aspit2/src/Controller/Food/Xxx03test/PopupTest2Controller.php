<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx03test;

//インポート
use App\Common\Exception\AspitException;

/**
 * ポップアップのテスト用コントローラー（呼び出し先）。
 *
 * URL:/ASPIT_BASE/food/xxx03test/popup2Test/ と対応
 *
 * @category Controller
 */
class PopupTest2Controller extends BaseAspitTestController
{
    /**
     * 共通で呼び出される初期処理。
     */
    public function initialize()
    {
        //Aspit業務基盤コントローラーの初期処理を呼ぶ
        parent::initialize();
        //ポップアップ画面として扱う
        $this->setIsPopup();
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/xxx03test/popup2Test/index で呼ばれる
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('ポップアップのテスト用画面（呼び出し先）初期表示');
        $this->logger->debug('PopupTest2Controller->index：画面表示');

        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(0, 0);
        $this->browserTitle = 'ポップアップテスト（呼び出し先）';
        $this->mainTitle = 'ポップアップテスト（呼び出し先）';
    }
}
