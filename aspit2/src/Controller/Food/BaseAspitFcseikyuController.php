<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food;


/**
 * 「FC請求」モジュール用の業務カテゴリ基盤コントローラー。
 *
 * 業務カテゴリ単位の固有処理を実装。
 *
 * @category Controller
 * @version  Rev 23.4.25  V2A9-72 FC請求の適格請求書対応 by 吉村
 */
abstract class BaseAspitFcseikyuController extends BaseAspitFoodController
{
    /**
     * 業務モジュールの返却メソッド。
     *
     * @return string 業務モジュール。
     * @see BaseAspitFoodController
     */
    protected function getModule(): string
    {
        return 'Fcseikyu';
    }

    /**
     * 業務モジュールCSSの返却メソッド。
     *
     * @return string 業務モジュールCSS。
     * @see BaseAspitFoodController
     */
    protected function getModuleCss(): string
    {
        return 'Food/Fcseikyu.css';
    }
}
