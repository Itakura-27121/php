<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx02mock;

use App\Common\Enum\Device;
use App\Common\Item\AspitSession;
use App\Controller\Food\BaseAspitFoodController;

/**
 * 「モック画面」用の業務カテゴリ基盤コントローラー。
 *
 * 業務カテゴリ単位の固有処理を実装。
 *
 * @category Controller
 * @version  Rev 17.11.22  No.17_034 PHP共通処理 新規作成 by 吉村
 */
abstract class BaseAspitXxx02mockController extends BaseAspitFoodController
{

    /**
     * 共通で呼び出される初期処理。
     */
    public function initialize()
    {
        //Aspit業務基盤コントローラーの初期処理を呼ぶ
        parent::initialize();
        //・ログオンチェック無効・画面利用可否チェック無効
        $this->AspitAuth->disableLogonValidator();
        $this->AspitAuth->disableAuthorizeValidator();

        $aspitSession = new AspitSession($this->request->session());
        /** @noinspection PhpDeprecationInspection リリース外プログラムなのでdeviceNumber()参照可 */
        if (!$aspitSession->deviceNumber()) {
            $aspitSession->setDeviceNumber(strval(Device::PC));
        }
    }

    /**
     * 業務モジュールの返却メソッド。
     *
     * @return string 業務モジュール。
     * @see BaseAspitFoodController
     */
    protected function getModule(): string
    {
        return 'Xxx02mock';
    }

    /**
     * 業務モジュールCSSの返却メソッド。
     *
     * @return string 業務モジュールCSS。
     * @see BaseAspitFoodController
     */
    protected function getModuleCss(): string
    {
        return 'Food/Master.css';
    }
}
