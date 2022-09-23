<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\ConnectionNo;
use App\Common\Item\AspitItem;

/**
 * 請求機能共通用のDAOクラス。
 *
 * 接続先が請求用DBを指定している。
 *
 * @category DataAccessObject
 * @version  Rev 22.8.17  V2A9-81 請求システム開発支援（s-1115） 新規作成 by 吉村
 */
abstract class BaseSeikyuDao extends BaseAspitFoodDao
{
    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info, ConnectionNo::SEIKYU);
    }

}
