<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Utility\Food;

/**
 * 月度ユーティリティ関数のトレイト。
 *
 * @category Utility
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 18.6.1   getGetsudo()のバグ修正 by 吉村
 */
trait GetsudoTrait
{
    /**
     * 月度(yyyy/MM)の取得処理。
     *
     * @param string $date        入力日付。'today'でシステム日付。
     * @param string $shimeDay    締日（1～28:指定日、99:月末日）。
     * @param string $getsudoFlag 月度フラグ（0:開始月 1:終了月）。
     * @return string 月度(yyyy/MM)。
     */
    public function getGetsudo(string $date, string $shimeDay, string $getsudoFlag): string
    {
        if ($shimeDay === '99') {
            return date_create($date)->format('Y/m');
        } else {
            if ($getsudoFlag === '1') {
                if ((int)date_create($date)->format('d') <= (int)$shimeDay) {
                    //締日以前
                    return date_create($date)->format('Y/m');
                } else {
                    return date_create($date)->modify('first day of +1 month')->format('Y/m');
                }
            } else {
                if ((int)date_create($date)->format('d') <= (int)$shimeDay) {
                    //締日以前
                    return date_create($date)->modify('first day of -1 month')->format('Y/m');
                } else {
                    return date_create($date)->format('Y/m');
                }
            }
        }
    }

    /**
     * 月度開始日、月度終了日(yyyy/MM/dd)の取得処理。
     *
     * @param string $getsudo     入力月度(yyyy/MM)。
     * @param string $shimeDay    締日（1～28:指定日、99:月末日）。
     * @param string $getsudoFlag 月度フラグ（0:開始月 1:終了月）。
     * @return array ['from': 月度開始日(yyyy/MM/dd), 'to': 月度終了日(yyyy/MM/dd)]。
     */
    public function getGetsudoDate(string $getsudo, string $shimeDay, string $getsudoFlag): array
    {
        if ($shimeDay === '99') {
            return [
                'from' => date_create($getsudo . '/01')->format('Y/m/d'),
                'to'   => date_create($getsudo . '/01')->modify('last day of')->format('Y/m/d'),
            ];
        } else {
            if ($getsudoFlag === '1') {
                //指定年月の前月～当月
                return [
                    'from' => date_create($getsudo . '/' . $shimeDay)->modify('-1 month')->modify('+1 day')->format('Y/m/d'),
                    'to'   => date_create($getsudo . '/' . $shimeDay)->format('Y/m/d'),
                ];
            } else {
                //指定年月の当月～翌月
                return [
                    'from' => date_create($getsudo . '/' . $shimeDay)->modify('+1 day')->format('Y/m/d'),
                    'to'   => date_create($getsudo . '/' . $shimeDay)->modify('+1 month')->format('Y/m/d'),
                ];
            }
        }
    }

    /**
     * 指定日付に対する、月度開始日、月度終了日(yyyy/MM/dd)の取得処理。
     *
     * @param string $date     入力日付。'today'でシステム日付。
     * @param string $shimeDay 締日（1～28:指定日、99:月末日）。
     * @return array ['from': 月度開始日(yyyy/MM/dd), 'to': 月度終了日(yyyy/MM/dd)]。
     */
    public function getGetsudoDateByDate(string $date, string $shimeDay): array
    {
        if ($shimeDay === '99') {
            return [
                'from' => date_create($date)->modify('first day of')->format('Y/m/d'),
                'to'   => date_create($date)->modify('last day of')->format('Y/m/d'),
            ];
        } else {
            $day = (int)date_create($date)->format('d');
            $tempDate = date_create(date_create($date)->format('Y/m/') . $shimeDay);
            if ($day <= (int)$shimeDay) {
                //締日以前→前月～当月
                $dateTo = $tempDate->format('Y/m/d');
            } else {
                //締日より後→当月～翌月
                $dateTo = $tempDate->modify('+1 month')->format('Y/m/d');
            }
            $dateFrom = date_create($dateTo)->modify('-1 month')->modify('+1 day')->format('Y/m/d');
            return [
                'from' => $dateFrom,
                'to'   => $dateTo,
            ];
        }
    }
}
