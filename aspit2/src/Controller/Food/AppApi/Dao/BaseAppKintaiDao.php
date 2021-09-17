<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\AppApi\Dao;

use App\Common\Dao\BaseAspitDao;
use App\Common\Dao\Food\Kintai\KintaiMasterDao;
use App\Common\Enum\ConnectionNo;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Item\AspitAppAccessData;
use App\Common\Item\AspitItem;
use App\Common\Item\Food\Kintai\KintaiMaster;

/**
 * モバイルアプリ用APIの勤怠系機能向けDAO基底クラス。
 *
 * WorkInfoControllerから呼ばれる想定
 *
 * @category DataAccessObject
 * @version  Rev 21.7.29  V2A9-243 勤怠シフトアプリの開発 新規作成 by 吉村
 */
abstract class BaseAppKintaiDao extends BaseAspitDao
{
    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info, ConnectionNo::KINTAI);
    }

    /**
     * 勤怠マスタの取得処理。
     *
     * @param AspitAppAccessData $accessData アクセスデータ
     * @return KintaiMaster 勤怠マスタのレコードデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKintaiMaster(AspitAppAccessData $accessData): KintaiMaster
    {
        $kigyoCode = $accessData->kigyoCode();
        $tenpoCode = $accessData->tenpoCode();
        $dao = new KintaiMasterDao($this->info);
        $array = $dao->selectTmpKintaiMaster($kigyoCode, [$tenpoCode]);
        return $array[$tenpoCode];
    }

}
