<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx03test;

//インポート
use App\Common\Exception\AspitException;

/**
 * 食の安心オリジナル検索レイヤのテスト用コントローラー。
 *
 * URL:/ASPIT_BASE/food/xxx03test/safety-original-layer-test/ と対応
 *
 * @category Controller
 */
class SafetyOriginalLayerTestController extends BaseAspitTestController
{
    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/xxx03test/safety-original-layer-test/index で呼ばれる
     * http://cos1303/aspit2/js/Food/Xxx03test/SafetyOriginalLayerTest.js
     * http://cos1303/aspit2/css/Food/Xxx03test/SafetyOriginalLayerTest.css
     */
    public function index()
    {
        $this->logger->debug('食の安心オリジナル検索レイヤのテスト用画面初期表示');
        $this->logger->debug('SafetyOriginalLayerTestController->index：画面表示');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        try {
            parent::initializeForIndexPage(0, 0);
        } catch (AspitException $e) {
        }
        $this->browserTitle = '食の安心オリジナル検索レイヤのテスト';
        $this->mainTitle = '食の安心オリジナル検索レイヤのテスト';
        $this->addJsUrlParameter('URL_UPDATE', 'SafetyOriginalLayerTest', 'update');
    }

    /**
     * 更新処理ではなく送信テスト。
     *
     * URL:/ASPIT_BASE/food/xxx03test/safety-original-layer-test/index/update で呼ばれる。
     */
    public function update()
    {
        $this->logger->operation('更新処理ではなく送信テスト');
        $this->logger->debug('SafetyOriginalLayerTestController->update：更新処理ではなく送信テスト' . var_export($this->request->getData(), TRUE));
        $requestData = $this->request->getData();
        //・JSON形式で結果返却
        $this->set(compact('requestData'));
    }

    /**
     * 業務モジュールCSSの返却メソッド。
     *
     * @return string 業務モジュールCSS。
     * @see BaseAspitFoodController
     */
    protected function getModuleCss(): string
    {
        return 'Food/Safety.css';
    }
}
