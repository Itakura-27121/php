<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Item\Food;

//インポート


/**
 * L_プレビュー検索条件Fのアイテムクラス
 *
 * @category Item
 * @version  Rev 18.2.6 新規作成 by 鈴木
 */
class PreviewCriteria
{
    /** @var string 処理ID */
    private $shoriId;
    /** @var string 表示順 */
    private $orderNo;
    /** @var string 検索条件名 */
    private $criteriaName;
    /** @var string 検索条件値 */
    private $criteriaValue;
    /** @var string 作成日時 */
    private $createDateTime;

    /**
     * 配列を元に値設定。
     *
     * @param array $array
     * @return PreviewCriteria
     */
    public function setValueFromArray(array $array)
    {
        $this->shoriId = $array['処理ID'];
        $this->orderNo = $array['表示順'];
        $this->criteriaName = $array['検索条件名'];
        $this->criteriaValue = $array['検索条件値'];
        $this->createDateTime = $array['作成日時'];
        return $this;
    }

    /**
     * @return string 処理ID
     */
    public function getShoriId(): string
    {
        return $this->shoriId;
    }

    /**
     * @param string $shoriId 処理ID
     */
    public function setShoriId(string $shoriId): void
    {
        $this->shoriId = $shoriId;
    }

    /**
     * @return string 表示順
     */
    public function getOrderNo(): string
    {
        return $this->orderNo;
    }

    /**
     * @return string 検索条件名
     */
    public function getCriteriaName(): string
    {
        return $this->criteriaName;
    }

    /**
     * @return string 検索条件値
     */
    public function getCriteriaValue(): string
    {
        return $this->criteriaValue;
    }

    /**
     * @return string 作成日時
     */
    public function getCreateDateTime(): string
    {
        return $this->createDateTime;
    }

    /**
     * @param string $orderNo 表示順
     */
    public function setOrderNo(string $orderNo): void
    {
        $this->orderNo = $orderNo;
    }

    /**
     * @param string $criteriaName 検索条件名
     */
    public function setCriteriaName(string $criteriaName): void
    {
        $this->criteriaName = $criteriaName;
    }

    /**
     * @param string $criteriaValue 検索条件値
     */
    public function setCriteriaValue(string $criteriaValue): void
    {
        $this->criteriaValue = $criteriaValue;
    }

    /**
     * @param string $createDateTime 作成日時
     */
    public function setCreateDateTime(string $createDateTime): void
    {
        $this->createDateTime = $createDateTime;
    }

}