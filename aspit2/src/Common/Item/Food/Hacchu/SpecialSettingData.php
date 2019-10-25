<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Item\Food\Hacchu;

//インポート


/**
 * 臨時設定情報のクラス。
 *
 * HacchuDaoのselectSpecialSettingData()の戻り値用。
 *
 * @category Item
 * @version  Rev 18.1.23  No.17_086 発注支援機能改修(s-822) 新規作成 by 吉村
 */
class SpecialSettingData
{
    /** 基本設定 */
    const NORMAL = '0';
    /** 臨時設定 */
    const SPECIAL = '2';
    /** 臨時設定（休日） */
    const SPECIAL_HOLIDAY = '1';
    /** 臨時設定（変更） */
    const SPECIAL_CHANGED = '2';

    /** @var string 最終発注日（yyyy/MM/dd）。 */
    private $lastHacchuDate;
    /** @var string 発注締時間（HH:mm）。 */
    private $hacchuShimeTime;
    /** @var string 臨時設定区分（※配送カレンダで使用される。0:基本設定、1:臨時設定（休日）、2:臨時設定（変更））。 */
    private $specialDeliveryKubun;
    /** @var string 臨時締時間設定区分（※配送カレンダで使用される。0:基本設定、2:臨時設定）。 */
    private $specialShimeKubun;
    /** @var string 発注日切替時間（HH:mm） */
    private $switchTime = '';

    /**
     * コンストラクタ。
     *
     * @param string $lastHacchuDate       最終発注日（yyyy/MM/dd）。
     * @param string $hacchuShimeTime      発注締時間（HH:mm）
     * @param string $specialDeliveryKubun 臨時設定区分（0:基本設定、1:臨時設定（休日）、2:臨時設定（変更））。
     * @param string $specialShimeKubun    臨時締時間設定区分（0:基本設定、2:臨時設定）。
     * @param string $switchTime           発注日切替時間（HH:mm）
     */
    public function __construct(string $lastHacchuDate, string $hacchuShimeTime, string $specialDeliveryKubun, string $specialShimeKubun, string $switchTime)
    {
        $this->lastHacchuDate = $lastHacchuDate;
        $this->hacchuShimeTime = $hacchuShimeTime;
        $this->specialDeliveryKubun = $specialDeliveryKubun;
        $this->specialShimeKubun = $specialShimeKubun;
        $this->switchTime = $switchTime;
    }

    /**
     * @return string 最終発注日（yyyy/MM/dd）。
     */
    public function getLastHacchuDate(): string
    {
        return $this->lastHacchuDate;
    }

    /**
     * @return string 発注締時間（HH:mm）
     */
    public function getHacchuShimeTime(): string
    {
        return $this->hacchuShimeTime;
    }

    /**
     * @return string 最終発注締日時（yyyy/MM/dd HH:mm）（※発注日切替時間加味）。
     */
    public function getLastHacchuShimeDateTime(): string
    {
        if ($this->hacchuShimeTime) {
            if ($this->switchTime >= $this->hacchuShimeTime) {
                //発注日切替時間 ≧ 発注締時間の場合１日加算
                return date_create($this->lastHacchuDate)->modify('+1 day')->format('Y/m/d') . ' ' . $this->hacchuShimeTime;
            } else {
                //発注日切替時間 ＜ 発注締時間の場合そのまま
                return $this->lastHacchuDate . ' ' . $this->hacchuShimeTime;
            }
        } else {
            return '';
        }
    }

    /**
     * @return string 最終発注日＋締時間（yyyy/MM/dd HH:mm）（※ＡＳＰ互換・発注日切替時間は加味されていない）。
     */
    public function getLastHacchuDateAndShimeTime(): string
    {
        if ($this->hacchuShimeTime) {
            return $this->lastHacchuDate . ' ' . $this->hacchuShimeTime;
        } else {
            return '';
        }
    }

    /**
     * @return string 臨時設定区分（0:基本設定、1:臨時設定（休日）、2:臨時設定（変更））。
     */
    public function getSpecialDeliveryKubun(): string
    {
        return $this->specialDeliveryKubun;
    }

    /**
     * @return string 臨時締時間設定区分（0:基本設定、2:臨時設定）。
     */
    public function getSpecialShimeKubun(): string
    {
        return $this->specialShimeKubun;
    }
}