<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\WebApi\Sales;

//インポート
use App\Controller\WebApi\BaseWebApiController;

/**
 * WebAPI（売上系）の基盤コントローラー。
 *
 * @category Controller
 * @version  Rev 25.4.25  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） by 吉村
 */
abstract class BaseSalesController extends BaseWebApiController
{
    //region 実装が必要なメソッド
    /**
     * 必要な『利用機能』を返却するメソッド。
     *
     * @return string 'sales'（売上管理）
     */
    public function getScope(): string
    {
        return 'sales';
    }
    //endregion
}
