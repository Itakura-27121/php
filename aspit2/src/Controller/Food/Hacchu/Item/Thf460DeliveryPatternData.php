<?php
/**
 * Created by PhpStorm.
 * User: 8185
 * Date: 2018/02/21
 * Time: 16:25
 */

namespace App\Controller\Food\Hacchu\Item;

//インポート
use App\Common\Enum\Food\Hacchu\DeliveryType;
use App\Common\Item\Food\Hacchu\DeliveryPatternDataInterface;

/**
 * Thf460用の配送パターンデータのクラス。
 *
 * HacchuDaoのselectDeliveryPatternList()の戻り値用。
 *
 * @category Item
 * @version  Rev 18.1.23  No.17_086 発注支援機能改修(s-822) 新規作成 by 吉村
 */
class Thf460DeliveryPatternData implements DeliveryPatternDataInterface
{
    /** @var string 配送種類（仕入先配送 or 配送部門配送）。 */
    private $deliveryType;
    /** @var string 企業CD。 */
    private $kigyoCode;
    /** @var string 店舗CD。 */
    private $tenpoCode;
    /** @var string 部門CD。 */
    private $bumonCode;
    /** @var string 配送パターンCD。 */
    private $deliveryPatternCode;
    /** @var string 仕入先CD。 */
    private $shiiresakiCode;
    /** @var string 配送部門CD。 */
    private $deliveryBumonCode;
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
     * @param string[] $item selectPatternData_ByWorkOfShokuzai()内のSQL実行結果。
     */
    public function __construct(array $item)
    {
        $item += [
            '企業CD'         => '',
            '店舗CD'         => '',
            '部門CD'         => '',
            '配送パターンCD'     => '',
            '仕入先CD'        => '',
            '配送部門CD'       => '',
            '営業所CD'        => '',
            '地区CD'         => '',
            '配送ﾊﾟﾀｰﾝ営業所CD' => '',
            '配送ﾊﾟﾀｰﾝ地区CD'  => '',
            '配送ﾊﾟﾀｰﾝ店舗CD'  => '',
            '祝祭日休業設定'      => '',
        ];
        //企業CD
        $this->kigyoCode = $item['企業CD'];
        //店舗CD
        $this->tenpoCode = $item['店舗CD'];
        //部門CD
        $this->bumonCode = $item['部門CD'];
        //配送パターンCD
        $this->deliveryPatternCode = $item['配送パターンCD'];
        //仕入先CD
        $this->shiiresakiCode = $item['仕入先CD'];
        //配送部門CD
        $this->deliveryBumonCode = $item['配送部門CD'];
        //営業所CD
        $this->eigyoshoCode = $item['営業所CD'];
        //地区CD
        $this->chikuCode = $item['地区CD'];
        //配送ﾊﾟﾀｰﾝ営業所CD
        $this->deliveryPatternEigyoshoCode = $item['配送ﾊﾟﾀｰﾝ営業所CD'];
        //配送ﾊﾟﾀｰﾝ地区CD
        $this->deliveryPatternChikuCode = $item['配送ﾊﾟﾀｰﾝ地区CD'];
        //配送ﾊﾟﾀｰﾝ店舗CD
        $this->deliveryPatternTenpoCode = $item['配送ﾊﾟﾀｰﾝ店舗CD'];
        //祝祭日休業設定
        $this->holidaysClosed = $item['祝祭日休業設定'];
        if ($this->shiiresakiCode > 0) {
            $this->deliveryType = DeliveryType::SHIIRESAKI;
        } else {
            $this->deliveryType = DeliveryType::DELIVERY_BUMON;
        }
    }

    /**
     * @return string
     */
    public function getDeliveryType(): string
    {
        return $this->deliveryType;
    }

    /**
     * @param string $deliveryType
     */
    public function setDeliveryType(string $deliveryType): void
    {
        $this->deliveryType = $deliveryType;
    }

    /**
     * @return string
     */
    public function getKigyoCode(): string
    {
        return $this->kigyoCode;
    }

    /**
     * @param string $kigyoCode
     */
    public function setKigyoCode(string $kigyoCode): void
    {
        $this->kigyoCode = $kigyoCode;
    }

    /**
     * @return string
     */
    public function getTenpoCode(): string
    {
        return $this->tenpoCode;
    }

    /**
     * @param string $tenpoCode
     */
    public function setTenpoCode(string $tenpoCode): void
    {
        $this->tenpoCode = $tenpoCode;
    }

    /**
     * @return string
     */
    public function getBumonCode(): string
    {
        return $this->bumonCode;
    }

    /**
     * @param string $bumonCode
     */
    public function setBumonCode(string $bumonCode): void
    {
        $this->bumonCode = $bumonCode;
    }

    /**
     * @return string
     */
    public function getDeliveryPatternCode(): string
    {
        return $this->deliveryPatternCode;
    }

    /**
     * @param string $deliveryPatternCode
     */
    public function setDeliveryPatternCode(string $deliveryPatternCode): void
    {
        $this->deliveryPatternCode = $deliveryPatternCode;
    }

    /**
     * @return string
     */
    public function getShiiresakiCode(): string
    {
        return $this->shiiresakiCode;
    }

    /**
     * @param string $shiiresakiCode
     */
    public function setShiiresakiCode(string $shiiresakiCode): void
    {
        $this->shiiresakiCode = $shiiresakiCode;
    }

    /**
     * @return string
     */
    public function getDeliveryBumonCode(): string
    {
        return $this->deliveryBumonCode;
    }

    /**
     * @param string $deliveryBumonCode
     */
    public function setDeliveryBumonCode(string $deliveryBumonCode): void
    {
        $this->deliveryBumonCode = $deliveryBumonCode;
    }

    /**
     * @return string
     */
    public function getEigyoshoCode(): string
    {
        return $this->eigyoshoCode;
    }

    /**
     * @param string $eigyoshoCode
     */
    public function setEigyoshoCode(string $eigyoshoCode): void
    {
        $this->eigyoshoCode = $eigyoshoCode;
    }

    /**
     * @return string
     */
    public function getChikuCode(): string
    {
        return $this->chikuCode;
    }

    /**
     * @param string $chikuCode
     */
    public function setChikuCode(string $chikuCode): void
    {
        $this->chikuCode = $chikuCode;
    }

    /**
     * @return string
     */
    public function getDeliveryPatternEigyoshoCode(): string
    {
        return $this->deliveryPatternEigyoshoCode;
    }

    /**
     * @param string $deliveryPatternEigyoshoCode
     */
    public function setDeliveryPatternEigyoshoCode(string $deliveryPatternEigyoshoCode): void
    {
        $this->deliveryPatternEigyoshoCode = $deliveryPatternEigyoshoCode;
    }

    /**
     * @return string
     */
    public function getDeliveryPatternChikuCode(): string
    {
        return $this->deliveryPatternChikuCode;
    }

    /**
     * @param string $deliveryPatternChikuCode
     */
    public function setDeliveryPatternChikuCode(string $deliveryPatternChikuCode): void
    {
        $this->deliveryPatternChikuCode = $deliveryPatternChikuCode;
    }

    /**
     * @return string
     */
    public function getDeliveryPatternTenpoCode(): string
    {
        return $this->deliveryPatternTenpoCode;
    }

    /**
     * @param string $deliveryPatternTenpoCode
     */
    public function setDeliveryPatternTenpoCode(string $deliveryPatternTenpoCode): void
    {
        $this->deliveryPatternTenpoCode = $deliveryPatternTenpoCode;
    }

    /**
     * @return string
     */
    public function getHolidaysClosed(): string
    {
        return $this->holidaysClosed;
    }

    /**
     * @param string $holidaysClosed
     */
    public function setHolidaysClosed(string $holidaysClosed): void
    {
        $this->holidaysClosed = $holidaysClosed;
    }


}