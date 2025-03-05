<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food\Kintai;

//インポート
use App\Common\Item\AspitItem;

/**
 * タイムレコーダー機能の打刻処理の共通基底Dao。
 *
 * BaseDakokuControllerからのみ使用される想定。
 * ２つのタイムレコーダー
 * ・TBF230_Webタイムレコーダー
 * ・ABV060_ローカルタイムレコーダー
 * の打刻処理で共通なDBアクセス処理をまとめて実装する。
 *
 * 案件「V2A9-1094 勤怠打刻の反映処理改修の件（s-1357）」で導入したクラスで、
 * Tbf230Dao及び、TimeRecorderDaoから処理を移植。
 *
 * @category Controller
 * @version  Rev 25.3.5   V2A9-1094 勤怠打刻の反映処理改修の件（s-1357） by 吉村
 */
class BaseDakokuDao extends KintaiDao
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
