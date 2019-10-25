<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Item;

use App\Common\Utility\AllReadableTrait;

/**
 * ページネーション用のアイテムクラス。
 *
 * @category Item
 * @property Integer $page
 * @property Integer $maxpage
 * @property Integer $total
 * @property Integer $limit
 * @property array $limitList
 * @property array $data
 *
 */
class PagingItem
{
    use AllReadableTrait;

    /** 現在ページ */
    private $page = 1;
    /** 最終ページ */
    private $maxpage = 1;
    /** データ件数 */
    private $total = 0;
    /** ページ毎件数 */
    private $limit = 10;
    /** 選択可能ページ毎件数 */
    private $limitList = [5, 10, 15, 20, 25, 50, 100];
    /** 現在ページのデータ */
    private $data = [];

    /**
     * アクセス不能プロパティへデータを書き込む際に起動されるマジックメソッド。
     *
     * @param string $name  プロパティの名称
     * @param mixed  $value 設定する値
     * @throws \TypeError $valueのデータ型が不正だった場合
     */
    public function __set(string $name, $value)
    {
        if ($name === 'limitList') {
            if (is_array($value)) {
                $this->limitList = $value;
                return;
            } else {
                throw new \TypeError();
            }
        } else if ($name === 'data') {
            if (is_array($value)) {
                $this->data = $value;
                return;
            } else {
                throw new \TypeError();
            }
        } else {
            if (property_exists($this, $name)) {
                if (is_int($value)) {
                    $this->$name = $value;
                    if ($name === 'limit' || $name === 'total') {
                        if ($this->total > 0 && $this->limit > 0) {
                            $this->maxpage = intdiv(($this->total + $this->limit - 1), $this->limit);
                        }
                    }
                    return;
                } else {
                    throw new \TypeError();
                }
            }
        }
        throw new \OutOfRangeException("Undefined property: $name");
    }

    /**
     * 行番号(開始)の取得。
     */
    public function rowNumberFrom(): int
    {
        return $this->limit * ($this->page - 1) + 1;
    }

    /**
     * 行番号(終了)の取得。
     */
    public function rowNumberTo(): int
    {
        return $this->limit * $this->page;
    }
}
