<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Item\Food\Hacchu;

//インポート
use App\Common\Enum\Food\Hacchu\DeliveryType;


/**
 * 配送パターンデータのクラス。
 *
 * HacchuDaoのselectDeliveryPatternList()の戻り値用。
 *
 * @category Item
 * @version  Rev 18.1.23  No.17_086 発注支援機能改修(s-822) 新規作成 by 吉村
 */
class DeliveryPatternData implements DeliveryPatternDataInterface
{
    /** @var string 配送種類（仕入先配送 or 配送部門配送）。 */
    private $deliveryType;
    /** @var string 店舗CD。 */
    private $tenpoCode;
    /** @var string 配送パターンCD。 */
    private $deliveryPatternCode;
    /** @var string 優先順位。 */
    private $priority;
    /** @var string 仕入先CD。 */
    private $shiiresakiCode;
    /** @var string 配送部門CD。 */
    private $deliveryBumonCode;
    /** @var string 仕入先名。 */
    private $shiiresakiName;
    /** @var string 配送部門名。 */
    private $deliveryBumonName;
    /** @var string 営業所CD。 */
    private $eigyoshoCode;
    /** @var string 地区CD。 */
    private $chikuCode;
    /** @var string 配送ﾊﾟﾀｰﾝ営業所CD。 */
    private $deliveryPatternEigyoshoCode;
    /** @var string 配送ﾊﾟﾀｰﾝ地区CD。 */
    private $deliveryPatternChikuCode;
    /** @var string 配送ﾊﾟﾀｰﾝ店舗CD。 */
    private $deliveryPatternTenpoCode;
    /** @var string 祝祭日休業設定。 */
    private $holidaysClosed;

    /**
     * コンストラクタ。
     *
     * @param string   $deliveryType 配送種類（仕入先配送 or 配送部門配送）
     * @param string[] $item         HacchuDaoの内部関数で取得したkey=>value配列。
     *                               仕入先配送の場合、['店舗CD','配送ﾊﾟﾀｰﾝCD','優先順位','仕入先CD','仕入先名','店舗営業所CD']
     *                               配送部門配送の場合、['店舗CD','配送ﾊﾟﾀｰﾝCD','配送部門CD','配送部門名','店舗地区CD']
     */
    public function __construct(string $deliveryType = '', array $item = [])
    {
        $this->deliveryType = $deliveryType;
        $item += [
            '店舗CD'      => '',
            '配送ﾊﾟﾀｰﾝCD' => '',
            '優先順位'      => '99999',
            '仕入先CD'     => '',
            '配送部門CD'    => '',
            '仕入先名'      => '',
            '配送部門名'     => '',
            '営業所CD'     => '',
            '地区CD'      => '',
        ];
        switch ($deliveryType) {
            case DeliveryType::SHIIRESAKI:
                $item += [
                    '配送ﾊﾟﾀｰﾝ営業所CD' => '0',
                    '配送ﾊﾟﾀｰﾝ地区CD'  => '',
                    '配送ﾊﾟﾀｰﾝ店舗CD'  => '0',
                    '祝祭日休業設定'      => '0',
                ];
                break;
            case DeliveryType::DELIVERY_BUMON:
                $item += [
                    '配送ﾊﾟﾀｰﾝ営業所CD' => '',
                    '配送ﾊﾟﾀｰﾝ地区CD'  => '0',
                    '配送ﾊﾟﾀｰﾝ店舗CD'  => '0',
                    '祝祭日休業設定'      => '0',
                ];
                break;
            default:
                $item += [
                    '配送ﾊﾟﾀｰﾝ営業所CD' => '',
                    '配送ﾊﾟﾀｰﾝ地区CD'  => '',
                    '配送ﾊﾟﾀｰﾝ店舗CD'  => '',
                    '祝祭日休業設定'      => '',
                ];
                break;
        }
        $this->tenpoCode = $item['店舗CD'];
        $this->deliveryPatternCode = $item['配送ﾊﾟﾀｰﾝCD'];
        $this->priority = $item['優先順位'];
        $this->shiiresakiCode = $item['仕入先CD'];
        $this->deliveryBumonCode = $item['配送部門CD'];
        $this->shiiresakiName = $item['仕入先名'];
        $this->deliveryBumonName = $item['配送部門名'];
        $this->eigyoshoCode = $item['営業所CD'];
        $this->chikuCode = $item['地区CD'];
        $this->deliveryPatternEigyoshoCode = $item['配送ﾊﾟﾀｰﾝ営業所CD'];
        $this->deliveryPatternChikuCode = $item['配送ﾊﾟﾀｰﾝ地区CD'];
        $this->deliveryPatternTenpoCode = $item['配送ﾊﾟﾀｰﾝ店舗CD'];
        $this->holidaysClosed = $item['祝祭日休業設定'];
    }

    /**
     * @return string 配送種類（仕入先配送 or 配送部門配送）。
     */
    public function getDeliveryType(): string
    {
        return $this->deliveryType;
    }

    /**
     * @param string $deliveryType 配送種類（仕入先配送 or 配送部門配送）。
     */
    public function setDeliveryType(string $deliveryType): void
    {
        $this->deliveryType = $deliveryType;
    }

    /**
     * @return string 店舗CD。
     */
    public function getTenpoCode(): string
    {
        return $this->tenpoCode;
    }

    /**
     * @param string $tenpoCode 店舗CD。
     */
    public function setTenpoCode(string $tenpoCode): void
    {
        $this->tenpoCode = $tenpoCode;
    }

    /**
     * @return string 配送パターンCD。
     */
    public function getDeliveryPatternCode(): string
    {
        return $this->deliveryPatternCode;
    }

    /**
     * @param string $deliveryPatternCode 配送パターンCD。
     */
    public function setDeliveryPatternCode(string $deliveryPatternCode): void
    {
        $this->deliveryPatternCode = $deliveryPatternCode;
    }

    /**
     * @return string 優先順位。
     */
    public function getPriority(): string
    {
        return $this->priority;
    }

    /**
     * @param string $priority 優先順位。
     */
    public function setPriority(string $priority): void
    {
        $this->priority = $priority;
    }

    /**
     * @return string 仕入先CD。
     */
    public function getShiiresakiCode(): string
    {
        return $this->shiiresakiCode;
    }

    /**
     * @param string $shiiresakiCode 仕入先CD。
     */
    public function setShiiresakiCode(string $shiiresakiCode): void
    {
        $this->shiiresakiCode = $shiiresakiCode;
    }

    /**
     * @return string 配送部門CD。
     */
    public function getDeliveryBumonCode(): string
    {
        return $this->deliveryBumonCode;
    }

    /**
     * @param string $deliveryBumonCode 配送部門CD。
     */
    public function setDeliveryBumonCode(string $deliveryBumonCode): void
    {
        $this->deliveryBumonCode = $deliveryBumonCode;
    }

    /**
     * @return string 仕入先名。
     */
    public function getShiiresakiName(): string
    {
        return $this->shiiresakiName;
    }

    /**
     * @param string $shiiresakiName 仕入先名。
     */
    public function setShiiresakiName(string $shiiresakiName): void
    {
        $this->shiiresakiName = $shiiresakiName;
    }

    /**
     * @return string 配送部門名。
     */
    public function getDeliveryBumonName(): string
    {
        return $this->deliveryBumonName;
    }

    /**
     * @param string $deliveryBumonName 配送部門名。
     */
    public function setDeliveryBumonName(string $deliveryBumonName): void
    {
        $this->deliveryBumonName = $deliveryBumonName;
    }

    /**
     * @return string 営業所CD。
     */
    public function getEigyoshoCode(): string
    {
        return $this->eigyoshoCode;
    }

    /**
     * @param string $eigyoshoCode 営業所CD。
     */
    public function setEigyoshoCode(string $eigyoshoCode): void
    {
        $this->eigyoshoCode = $eigyoshoCode;
    }

    /**
     * @return string 地区CD。
     */
    public function getChikuCode(): string
    {
        return $this->chikuCode;
    }

    /**
     * @param string $chikuCode 地区CD。
     */
    public function setChikuCode(string $chikuCode): void
    {
        $this->chikuCode = $chikuCode;
    }

    /**
     * @return string 配送ﾊﾟﾀｰﾝ営業所CD。
     */
    public function getDeliveryPatternEigyoshoCode(): string
    {
        return $this->deliveryPatternEigyoshoCode;
    }

    /**
     * @param string $deliveryPatternEigyoshoCode 配送ﾊﾟﾀｰﾝ営業所CD。
     */
    public function setDeliveryPatternEigyoshoCode(string $deliveryPatternEigyoshoCode): void
    {
        $this->deliveryPatternEigyoshoCode = $deliveryPatternEigyoshoCode;
    }

    /**
     * @return string 配送ﾊﾟﾀｰﾝ地区CD。
     */
    public function getDeliveryPatternChikuCode(): string
    {
        return $this->deliveryPatternChikuCode;
    }

    /**
     * @param string $deliveryPatternChikuCode 配送ﾊﾟﾀｰﾝ地区CD。
     */
    public function setDeliveryPatternChikuCode(string $deliveryPatternChikuCode): void
    {
        $this->deliveryPatternChikuCode = $deliveryPatternChikuCode;
    }

    /**
     * @return string 配送ﾊﾟﾀｰﾝ店舗CD。
     */
    public function getDeliveryPatternTenpoCode(): string
    {
        return $this->deliveryPatternTenpoCode;
    }

    /**
     * @param string $deliveryPatternTenpoCode 配送ﾊﾟﾀｰﾝ店舗CD。
     */
    public function setDeliveryPatternTenpoCode(string $deliveryPatternTenpoCode): void
    {
        $this->deliveryPatternTenpoCode = $deliveryPatternTenpoCode;
    }

    /**
     * @return string 祝祭日休業設定。
     */
    public function getHolidaysClosed(): string
    {
        return $this->holidaysClosed;
    }

    /**
     * @param string $holidaysClosed 祝祭日休業設定。
     */
    public function setHolidaysClosed(string $holidaysClosed): void
    {
        $this->holidaysClosed = $holidaysClosed;
    }

}