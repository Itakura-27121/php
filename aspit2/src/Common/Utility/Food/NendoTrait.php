<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Utility\Food;

/**
 * 年度ユーティリティ関数のトレイト。
 *
 * @category Utility
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 24.3.22  V2A9-276 有休管理新機能の追加（s-1106） 新規作成 by 吉村
 */
trait NendoTrait
{
    /**
     * 年度(yyyy)の取得処理。
     *
     * @param string $date        入力日付。'today'でシステム日付。
     * @param string $shimeMonth  締月（決算月・1～12）。
     * @param string $shimeDay    締日（決算日・1～28:指定日、99:月末日）。
     * @param string $nendoFlag   年度フラグ（0:開始年 1:終了年）。
     * @param string $getsudoFlag 月度フラグ（0:開始月 1:終了月）。
     * @return string 年度(yyyy)。
     */
    public function getNendoByDate(string $date, string $shimeMonth, string $shimeDay, string $nendoFlag, string $getsudoFlag): string
    {
        $tmpDate = date_create($date);
        if ($shimeMonth === '12') {
            if ($shimeDay === '99') {
                return $tmpDate->format('Y');
            } else {
                //12月は年度フラグが無効で判定が特殊
                if ($getsudoFlag === '1') {
                    //指定年月の前月～当月
                    $shimeDate = date_create($tmpDate->format('Y') . '/12/' . $shimeDay);
                    if ($tmpDate <= $shimeDate) {
                        //締月以前
                        return $tmpDate->format('Y');
                    } else {
                        return $tmpDate->modify('+1 year')->format('Y');
                    }
                } else {
                    //指定年月の当月～翌月
                    $shimeDate = date_create($tmpDate->format('Y') . '/01/' . $shimeDay);
                    if ($tmpDate <= $shimeDate) {
                        //締月以前
                        return $tmpDate->modify('-1 year')->format('Y');
                    } else {
                        return $tmpDate->format('Y');
                    }
                }
            }
        } else {
            if ($shimeDay === '99') {
                $shimeDate = date_create($tmpDate->format('Y') . '/' . $shimeMonth . '/01')->modify('last day of');
            } else {
                $shimeDate = date_create($tmpDate->format('Y') . '/' . $shimeMonth . '/' . $shimeDay);
                if ($getsudoFlag === '1') {
                    //指定年月の前月～当月
                } else {
                    //指定年月の当月～翌月
                    $shimeDate = $shimeDate->modify('+1 month');
                }
            }
            if ($nendoFlag === '1') {
                if ($tmpDate <= $shimeDate) {
                    //締月以前
                    return $tmpDate->format('Y');
                } else {
                    return $tmpDate->modify('+1 year')->format('Y');
                }
            } else {
                if ($tmpDate <= $shimeDate) {
                    //締月以前
                    return $tmpDate->modify('-1 year')->format('Y');
                } else {
                    return $tmpDate->format('Y');
                }
            }
        }
    }

    /**
     * 年度(yyyy)の取得処理。
     *
     * @param string $getsudo    入力月度(yyyy/MM)。
     * @param string $shimeMonth 締月（決算月・1～12）。
     * @param string $nendoFlag  年度フラグ（0:開始年 1:終了年）。
     * @return string 年度(yyyy)。
     */
    public function getNendoByGetsudo(string $getsudo, string $shimeMonth, string $nendoFlag): string
    {
        $tmpDate = date_create($getsudo . '/01');
        if ($shimeMonth === '12') {
            return $tmpDate->format('Y');
        } else {
            if ($nendoFlag === '1') {
                if ((int)$tmpDate->format('m') <= (int)$shimeMonth) {
                    //締月以前
                    return $tmpDate->format('Y');
                } else {
                    return $tmpDate->modify('+1 year')->format('Y');
                }
            } else {
                if ((int)$tmpDate->format('m') <= (int)$shimeMonth) {
                    //締月以前
                    return $tmpDate->modify('-1 year')->format('Y');
                } else {
                    return $tmpDate->format('Y');
                }
            }
        }
    }

    /**
     * 年度開始月度、年度終了月度(yyyy/MM)の取得処理。
     *
     * @param string $nendo      入力年度(yyyy)。
     * @param string $shimeMonth 締月（決算月・1～12）。
     * @param string $nendoFlag  年度フラグ（0:開始年 1:終了年）。
     * @return array ['from': 年度開始月度(yyyy/MM), 'to': 年度終了月度(yyyy/MM)]。
     */
    public function getNendoGetsudoByNendo(string $nendo, string $shimeMonth, string $nendoFlag): array
    {
        $tmpDate = date_create($nendo . '/' . $shimeMonth . '/01');
        if ($shimeMonth === '12') {
            $getsudoTo = $tmpDate->format('Y/m');
        } else {
            if ($nendoFlag === '1') {
                $getsudoTo = $tmpDate->format('Y/m');
            } else {
                $getsudoTo = $tmpDate->modify('+1 year')->format('Y/m');
            }
        }
        $getsudoFrom = date_create($getsudoTo . '/01')->modify('-11 month')->format('Y/m');
        return [
            'from' => $getsudoFrom,
            'to'   => $getsudoTo,
        ];
    }

    /**
     * 年度開始日、年度終了日(yyyy/MM/dd)の取得処理。
     *
     * @param string $nendo       入力年度(yyyy)。
     * @param string $shimeMonth  締月（決算月・1～12）。
     * @param string $shimeDay    締日（決算日・1～28:指定日、99:月末日）。
     * @param string $nendoFlag   年度フラグ（0:開始年 1:終了年）。
     * @param string $getsudoFlag 月度フラグ（0:開始月 1:終了月）。
     * @return array ['from': 年度開始日(yyyy/MM/dd), 'to': 年度終了日(yyyy/MM/dd)]。
     */
    public function getNendoDateByNendo(string $nendo, string $shimeMonth, string $shimeDay, string $nendoFlag, string $getsudoFlag): array
    {
        if ($shimeMonth === '12' && $shimeDay === '99') {
            $dateTo = date_create($nendo . '/' . $shimeMonth . '/01')->modify('last day of')->format('Y/m/d');
            $dateFrom = date_create($dateTo)->modify('-1 year')->modify('+1 day')->format('Y/m/d');
        } else {
            if ($shimeDay === '99') {
                $tmpDate = date_create($nendo . '/' . $shimeMonth . '/01');
                if ($nendoFlag === '1') {
                    //指定年の前年～当年
                    $dateTo = $tmpDate->modify('last day of')->format('Y/m/d');
                } else {
                    //指定年の当年～翌年
                    $dateTo = $tmpDate->modify('+1 year')->modify('last day of')->format('Y/m/d');
                }
                $dateFrom = date_create($dateTo)->modify('first day of')->modify('-1 year')->modify('+1 month')->format('Y/m/d');
            } else {
                $tmpDate = date_create($nendo . '/' . $shimeMonth . '/' . $shimeDay);
                if ($nendoFlag === '1') {
                    //指定年の前年～当年
                } else {
                    //指定年の当年～翌年
                    if ($shimeMonth === '12') {
                        //12月は年度フラグが無効
                    } else {
                        $tmpDate = $tmpDate->modify('+1 year');
                    }
                }
                if ($getsudoFlag === '1') {
                    //指定年月の前月～当月
                } else {
                    //指定年月の当月～翌月
                    $tmpDate = $tmpDate->modify('+1 month');
                }
                $dateTo = $tmpDate->format('Y/m/d');
                $dateFrom = date_create($dateTo)->modify('-1 year')->modify('+1 day')->format('Y/m/d');
            }
        }
        return [
            'from' => $dateFrom,
            'to'   => $dateTo,
        ];
    }
}
