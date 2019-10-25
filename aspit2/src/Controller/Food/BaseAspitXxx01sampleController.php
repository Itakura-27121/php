<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food;

use App\Common\Enum\Device;
use App\Common\Item\AspitSession;

/**
 * 「サンプル画面画面」用の業務カテゴリ基盤コントローラー。
 *
 * 業務カテゴリ単位の固有処理を実装。
 *
 * @category Controller
 * @version  Rev 17.11.22  No.17_034 PHP共通処理 新規作成 by 吉村
 */
abstract class BaseAspitXxx01sampleController extends BaseAspitFoodController
{

    /**
     * 共通で呼び出される初期処理。
     */
    public function initialize()
    {
        //Aspit業務基盤コントローラーの初期処理を呼ぶ
        parent::initialize();
        //・画面利用可否チェック無効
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
        return 'Xxx01sample';
    }

    /**
     * 業務モジュールCSSの返却メソッド。
     *
     * @return string 業務モジュールCSS。
     * @see BaseAspitFoodController
     */
    protected function getModuleCss(): string
    {
        $type = 'Master';
        switch ($type) {
            case 'Hacchu':
                return 'Food/Hacchu.css';
            case 'Juchu':
                return 'Food/Juchu.css';
            case 'Kintai':
                return 'Food/Kintai.css';
            case 'Koguchi':
                return 'Food/Koguchi.css';
            case 'Master':
                return 'Food/Master.css';
            case 'Safety':
                return 'Food/Safety.css';
            case 'Seikyu':
                return 'Food/Seikyu.css';
            case 'Seisankanri':
                return 'Food/Seisankanri.css';
            case 'Transfer':
                return 'Food/Transfer.css';
            case 'Uriage':
                return 'Food/Uriage.css';
            case 'Zaiko':
                return 'Food/Zaiko.css';
            default:
                return 'Food/Master.css';
        }
    }
}
