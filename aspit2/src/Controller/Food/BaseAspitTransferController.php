<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food;


/**
 * 「データ送受信」モジュール用の業務カテゴリ基盤コントローラー。
 *
 * 業務カテゴリ単位の固有処理を実装。
 *
 * @category Controller
 * @version  Rev 17.12.5  No.17_034 PHP共通処理 新規作成 by 吉村
 */
abstract class BaseAspitTransferController extends BaseAspitFoodController
{
    /**
     * 業務モジュールの返却メソッド。
     *
     * @return string 業務モジュール。
     * @see BaseAspitFoodController
     */
    protected function getModule(): string
    {
        return 'Transfer';
    }

    /**
     * 業務モジュールCSSの返却メソッド。
     *
     * @return string 業務モジュールCSS。
     * @see BaseAspitFoodController
     */
    protected function getModuleCss(): string
    {
        return 'Food/Transfer.css';
    }
}
