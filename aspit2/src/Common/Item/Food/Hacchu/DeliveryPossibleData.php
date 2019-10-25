<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Item\Food\Hacchu;

//インポート


/**
 * 配送可否情報のクラス。
 *
 * 臨時設定情報も含む。
 * HacchuDaoのselectDeliveryPossibleData()の戻り値用。
 *
 * @category Item
 * @version  Rev 18.1.23  No.17_086 発注支援機能改修(s-822) 新規作成 by 吉村
 */
class DeliveryPossibleData
{
    /** @var bool 配送可否情報。 */
    private $ok;
    /** @var SpecialSettingData|null 臨時設定情報。 */
    private $specialSettingData;
    /** @var DeliveryPatternData|null 配送パターンデータ。 */
    private $deliveryPatternData;
    /** @var string 発注想定日（yyyy/MM/dd）。 */
    private $hacchuSouteiDate;
    /** @var string 納品日（yyyy/MM/dd）。 */
    private $nouhinDate;

    /**
     * コンストラクタ。
     *
     * @param bool                     $ok                  配送可否情報。
     * @param SpecialSettingData|null  $specialSettingData  臨時設定情報。
     * @param DeliveryPatternData|null $deliveryPatternData 配送パターンデータ。
     * @param string                   $hacchuSouteiDate    発注想定日（yyyy/MM/dd）。
     * @param string                   $nouhinDate          納品日（yyyy/MM/dd）。
     */
    public function __construct(bool $ok, $specialSettingData = null, $deliveryPatternData = null, string $hacchuSouteiDate = '', string $nouhinDate = '')
    {
        $this->ok = $ok;
        $this->specialSettingData = $specialSettingData;
        $this->deliveryPatternData = $deliveryPatternData;
        $this->hacchuSouteiDate = $hacchuSouteiDate;
        $this->nouhinDate = $nouhinDate;
    }

    /**
     * @return bool 配送可否情報。
     */
    public function isOk(): bool
    {
        return $this->ok;
    }

    /**
     * @return SpecialSettingData|null 臨時設定情報。
     */
    public function getSpecialSettingData()
    {
        return $this->specialSettingData;
    }

    /**
     * @return DeliveryPatternData 配送パターンデータ。
     */
    public function getDeliveryPatternData()
    {
        return $this->deliveryPatternData;
    }

    /**
     * @return string 発注想定日（yyyy/MM/dd）。
     */
    public function getHacchuSouteiDate(): string
    {
        return $this->hacchuSouteiDate;
    }

    /**
     * @return string 納品日（yyyy/MM/dd）。
     */
    public function getNouhinDate(): string
    {
        return $this->nouhinDate;
    }
}