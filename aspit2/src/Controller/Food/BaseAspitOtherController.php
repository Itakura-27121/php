<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food;


/**
 * 「その他」モジュール用の業務カテゴリ基盤コントローラー。
 *
 * 業務カテゴリ単位の固有処理を実装。
 *
 * @category Controller
 * @version  Rev 23.10.2  V2A9-505 内部設定画面の作成（s-1230） by 吉村
 */
abstract class BaseAspitOtherController extends BaseAspitFoodController
{
    /**
     * 業務モジュールの返却メソッド。
     *
     * @return string 業務モジュール。
     * @see BaseAspitFoodController
     */
    protected function getModule(): string
    {
        return 'Other';
    }

    /**
     * 業務モジュールCSSの返却メソッド。
     *
     * @return string 業務モジュールCSS。
     * @see BaseAspitFoodController
     */
    protected function getModuleCss(): string
    {
        return 'Food/Other.css';
    }
}
