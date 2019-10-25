<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Utility;

/**
 * 全プロパティを対象に読み取り専用アクセサを自動実装するトレイト。
 *
 * @category Utility
 */
trait AllReadableTrait
{
    /**
     * アクセス不能プロパティからデータを読み込む際に起動されるマジックメソッド。
     *
     * @param string $name プロパティの名称
     * @return mixed プロパティの値
     */
    public function __get(string $name)
    {
        if (array_key_exists($name, get_object_vars($this))) {
            return $this->$name;
        }
        if (property_exists($this, $name)) {
            throw new \OutOfRangeException("Cannot access static property: $name");
        }
        throw new \OutOfRangeException("Undefined property: $name");
    }

    /**
     * isset() あるいは empty() をアクセス不能プロパティに対して実行したときに起動されるマジックメソッド。
     *
     * @param string $name プロパティの名称
     * @return bool
     */
    public function __isset(string $name): bool
    {
        return isset($this->$name);
    }
}
