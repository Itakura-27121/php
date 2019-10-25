<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx03test;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;

/**
 * ポップアップ呼び出しによるテスト用コントローラー。
 *
 * URL:/ASPIT_BASE/food/xxx03test/popupCallTest/ と対応
 *
 * @category Controller
 */
class PopupCallTestController extends BaseAspitTestController
{
    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/xxx03test/popupCallTest/index で呼ばれる
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        parent::initializeForIndexPage(0, 0);
        $this->browserTitle = 'ポップアップ呼び出しによるテスト用画面';
        $this->mainTitle = 'ポップアップ呼び出しによるテスト用画面';
    }
}
