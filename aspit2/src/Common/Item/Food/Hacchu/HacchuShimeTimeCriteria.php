<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Item\Food\Hacchu;

//インポート


/**
 * 発注締時間の抽出条件クラス。
 *
 * HacchuDaoのselectDeliveryPatternList()用。
 *
 * @category Item
 * @version  Rev 18.1.23  No.17_086 発注支援機能改修(s-822) 新規作成 by 吉村
 */
class HacchuShimeTimeCriteria
{
    /** @var string 配送種類（仕入先配送 or 配送部門配送）。 */
    private $deliveryType;
    /** @var string 店舗CD。 */
    private $tenpoCode;
    /** @var string 配送パターンCD。 */
    private $deliveryPatternCode;
    /** @var string 発注日（yyyy/MM/dd）。 */
    private $hacchuDate;
    /** @var string 仕入先CD。 */
    private $shiiresakiCode;
    /** @var string 営業所CD。 */
    private $eigyoshoCode;
    /** @var string 配送部門CD。 */
    private $deliveryBumonCode;

    /**
     * コンストラクタ。
     */
    public function __construct()
    {
    }

    /**
     * @return string 配送種類（仕入先配送 or 配送部門配送）
     */
    public function getDeliveryType(): string
    {
        return $this->deliveryType;
    }

    /**
     * @param string $deliveryType 配送種類（仕入先配送 or 配送部門配送）
     */
    public function setDeliveryType(string $deliveryType): void
    {
        $this->deliveryType = $deliveryType;
    }

    /**
     * @return string 店舗CD
     */
    public function getTenpoCode(): string
    {
        return $this->tenpoCode;
    }

    /**
     * @param string $tenpoCode 店舗CD
     */
    public function setTenpoCode(string $tenpoCode): void
    {
        $this->tenpoCode = $tenpoCode;
    }

    /**
     * @return string 配送パターンCD
     */
    public function getDeliveryPatternCode(): string
    {
        return $this->deliveryPatternCode;
    }

    /**
     * @param string $deliveryPatternCode 配送パターンCD
     */
    public function setDeliveryPatternCode(string $deliveryPatternCode): void
    {
        $this->deliveryPatternCode = $deliveryPatternCode;
    }

    /**
     * @return string 発注日（yyyy/MM/dd）
     */
    public function getHacchuDate(): string
    {
        return $this->hacchuDate;
    }

    /**
     * @param string $hacchuDate 発注日（yyyy/MM/dd）
     */
    public function setHacchuDate(string $hacchuDate): void
    {
        $this->hacchuDate = $hacchuDate;
    }

    /**
     * @return string 仕入先CD
     */
    public function getShiiresakiCode(): string
    {
        return $this->shiiresakiCode;
    }

    /**
     * @param string $shiiresakiCode 仕入先CD
     */
    public function setShiiresakiCode(string $shiiresakiCode): void
    {
        $this->shiiresakiCode = $shiiresakiCode;
    }

    /**
     * @return string 営業所CD
     */
    public function getEigyoshoCode(): string
    {
        return $this->eigyoshoCode;
    }

    /**
     * @param string $eigyoshoCode 営業所CD
     */
    public function setEigyoshoCode(string $eigyoshoCode): void
    {
        $this->eigyoshoCode = $eigyoshoCode;
    }

    /**
     * @return string 配送部門CD
     */
    public function getDeliveryBumonCode(): string
    {
        return $this->deliveryBumonCode;
    }

    /**
     * @param string $deliveryBumonCode 配送部門CD
     */
    public function setDeliveryBumonCode(string $deliveryBumonCode): void
    {
        $this->deliveryBumonCode = $deliveryBumonCode;
    }

}