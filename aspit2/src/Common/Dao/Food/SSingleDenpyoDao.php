<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food;

//インポート
use App\Common\Item\AspitItem;

/**
 * 伝票別税種別合計情報のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 25.2.17   V2A9-868 納品明細書の改正電子帳簿保存法対応（s-1257） 新規作成 by 山下
 */
class SSingleDenpyoDao extends BaseAspitFoodDao
{
    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info);
    }
}
