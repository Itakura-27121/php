<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food\Kintai;


//App\Common
use App\Common\Item\AspitItem;

/**
 * 勤怠機能共通用のDAOクラス。
 *
 * 主にASPのfood\tb\common\vbs_kintai_data_update_kin.aspなどからI/Fを変更して移植。
 *
 * @category DataAccessObject
 * @version  Rev 18.2.13  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 力久
 */
class KintaiDao extends BaseKintaiDao
{
    /** 定数宣言  */

    /** 変数宣言  */

    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info);
    }

    /**
     * タイムレコーダーから呼び出す場合は、「return true;」でオーバーライドしてください.
     *
     * @return bool
     */
    protected function isTimeRecorder(): bool
    {
        return false;
    }


}