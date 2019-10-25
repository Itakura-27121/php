<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Utility;

//App\Common
use App\Common\Enum\Device;
use App\Common\Item\AspitSession;

/**
 * デバイス判定ユーティリティ関数のトレイト。
 *
 * @category Utility
 */
trait DeviceTrait
{
    /**
     * デバイス判定（eqDeviceType(Device::PC)の省略形）。
     *
     * @return bool PCの場合TRUE。
     */
    public function isPc(): bool
    {
        return $this->eqDeviceType(Device::PC);
    }

    /**
     * デバイス判定（eqDeviceType(Device::SMARTPHONE)の省略形）。
     *
     * @return bool スマートフォンの場合TRUE。
     */
    public function isSmartphone(): bool
    {
        return $this->eqDeviceType(Device::SMARTPHONE);
    }

    /**
     * デバイス判定（eqDeviceType(Device::TABLET)の省略形）。
     *
     * @return bool タブレットの場合TRUE。
     */
    public function isTablet(): bool
    {
        return $this->eqDeviceType(Device::TABLET);
    }

    /**
     * デバイス判定。
     *
     * @param int $deviceType  デバイス種別定数。
     * @return bool デバイスが指定に合致する場合TRUE。
     */
    public function eqDeviceType(int $deviceType): bool
    {
        /** @noinspection PhpDeprecationInspection 共通処理なのでdeviceNumber()参照可 */
        $deviceNumber = (int)$this->getAspitSession()->deviceNumber();
        $bitAnd = ($deviceType & $deviceNumber);
        return ($deviceType === $bitAnd);
    }

    /**
     * セッションオブジェクトの返却。
     *
     * @return AspitSession セッションオブジェクト。
     * @see \App\Common\Item\AspitItem
     */
    abstract public function getAspitSession(): AspitSession;
}
