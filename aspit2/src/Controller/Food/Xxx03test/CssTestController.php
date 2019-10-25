<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx03test;

//インポート
use App\Common\Exception\AspitException;

/**
 * ＣＳＳの調整用コントローラー。
 *
 * PHP版の暫定版。
 * URL:/ASPIT_BASE/food/CssTestController/ と対応
 *
 * @category Controller
 */
class CssTestController extends BaseAspitTestController
{
    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/CssTestController/index で呼ばれる
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('ＣＳＳの調整用画面初期表示');
        $this->logger->debug('CssTestController->index：画面表示');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(0, 0);
        $this->browserTitle = 'ＣＳＳの調整用';
        $this->mainTitle = 'ＣＳＳの調整用';
    }
}
