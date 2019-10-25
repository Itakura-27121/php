<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Item\Food\Hacchu;


/**
 * 配送パターンデータのインターフェース。
 *
 * HacchuDaoのselectSpecialSettingData()の引数用。
 *
 * @category Item
 * @version  Rev 18.1.23  No.17_086 発注支援機能改修(s-822) 新規作成 by 吉村
 */
interface DeliveryPatternDataInterface
{
    /**
     * @return string 配送種類（仕入先配送 or 配送部門配送）。
     */
    public function getDeliveryType(): string;

    /**
     * @return string 店舗CD。
     */
    public function getTenpoCode(): string;

    /**
     * @return string 配送パターンCD。
     */
    public function getDeliveryPatternCode(): string;

    /**
     * @return string 仕入先CD。
     */
    public function getShiiresakiCode(): string;

    /**
     * @return string 配送部門CD。
     */
    public function getDeliveryBumonCode(): string;

    /**
     * @return string 営業所CD。
     */
    public function getEigyoshoCode(): string;

    /**
     * @return string 地区CD。
     */
    public function getChikuCode(): string;

    /**
     * @return string 配送ﾊﾟﾀｰﾝ営業所CD。
     */
    public function getDeliveryPatternEigyoshoCode(): string;

    /**
     * @return string 配送ﾊﾟﾀｰﾝ地区CD。
     */
    public function getDeliveryPatternChikuCode(): string;

    /**
     * @return string 配送ﾊﾟﾀｰﾝ店舗CD。
     */
    public function getDeliveryPatternTenpoCode(): string;

    /**
     * @return string 祝祭日休業設定。
     */
    public function getHolidaysClosed(): string;

}