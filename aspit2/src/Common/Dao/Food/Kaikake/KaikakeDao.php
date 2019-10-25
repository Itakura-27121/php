<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food\Kaikake;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitRecordLimitOverException;
use App\Common\Item\AspitItem;

/**
 * 買掛系機能共通用のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.3.28  No.18_015 軽減税率対応(s-57) 新規作成 by 鈴木
 */
class KaikakeDao extends BaseAspitFoodDao
{
    //region 定数
    
    //endregion

    //region 内部ロジック用のフィールド
    /** @var string 企業CD */
    private $kigyoCode;
    //endregion

    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info);
        $this->kigyoCode = $this->getAspitSession()->workComCode();
    }



}
