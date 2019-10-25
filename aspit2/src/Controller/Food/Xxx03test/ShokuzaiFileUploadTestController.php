<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx03test;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;

/**
 * 食材ファイルアップロード部品のテスト用コントローラー。
 *
 * PHP版の暫定版。
 * URL:/ASPIT_BASE/food/xxx03test/shokuzaiFileUploadTest/ と対応
 *
 * @category Controller
 */
class ShokuzaiFileUploadTestController extends BaseAspitTestController
{
    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/xxx03test/shokuzaiFileUploadTest/index で呼ばれる
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('食材ファイルアップロード部品のテスト用画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(0, 0);
        $this->browserTitle = '食材ファイルアップロード部品のテスト';
        $this->mainTitle = '食材ファイルアップロード部品のテスト';

        $aspitSession = $this->getAspitSession();
        if ($aspitSession->workUserType() === UserType::SHIIRE) {
            $kigyoCode = '0';
            $shiiresakiCode = $aspitSession->workComCode();
        } else {
            $kigyoCode = $aspitSession->workComCode();
            $shiiresakiCode = '0';
        }
        $this->set(compact('kigyoCode', 'shiiresakiCode'));
    }
}
