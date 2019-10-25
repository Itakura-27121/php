<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Item\Food\Hacchu;

//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\Hacchu\DeliveryType;


/**
 * 発注可能食材の抽出条件クラス。
 *
 * HacchuDaoのselectShokuzaiDataList()用。
 *
 * ※「isRegistered：発注入力済み検索かどうか」については、以下のプログラムでのみ明示的に有効にする見込み。
 * ・thf110（週間発注入力）      ：発注入力済み検索の場合
 * ・thf430（ソフメリ用発注入力）：発注入力済み検索かつ発注想定日指定の場合
 * ・thf460（売上予測発注）      ：発注入力済み検索の場合
 *
 * @category Item
 * @version  Rev 18.1.23  No.17_086 発注支援機能改修(s-822) 新規作成 by 吉村
 * @version  Rev 18.12.18 保守対応・「isRegistered：発注入力済み検索かどうか」の取り扱いを修正 by 吉村
 */
class ShokuzaiCriteria
{
    /** @const string 発注分類店舗業態区分：店舗発注分類。 */
    const HACCHU_BUNRUI_TENPO = '0';
    /** @const string 発注分類店舗業態区分：業態発注分類。 */
    const HACCHU_BUNRUI_GYOTAI = '1';

    /** @var string 店舗CD。 */
    private $tenpoCode;
    /** @var string 部門CD。 */
    private $bumonCode;
    /** @var string 基準日（yyyy/MM/dd）。発注想定日などが該当。 */
    private $baseDate;
    /** @var string 発注分類店舗業態区分。 */
    private $tenGyoKubunOfHacchuBunrui;
    /** @var string 発注分類CD。 */
    private $hacchuBunruiCode;
    /** @var string 大分類CD。 */
    private $daiBunruiCode;
    /** @var string 中分類CD。 */
    private $chuBunruiCode;
    /** @var string 仕入先CD。 */
    private $shiiresakiCode;
    /** @var string 配送部門CD。 */
    private $deliveryBumonCode;
    /** @var string 配送パターンCD。 */
    private $deliveryPatternCode;
    /** @var string 企業食材CD(From)。 */
    private $kigyoShokuzaiCodeFrom;
    /** @var string 企業食材CD(To)。 */
    private $kigyoShokuzaiCodeTo;
    /** @var array 企業食材CD(複数)。 */
    private $kigyoShokuzaiCodeList;
    /** @var string 企業食材CD(指定方法)。 */
    private $kigyoShokuzaiCodeMethod;
    /** @var string 企業食材名称(LIKE検索)。 */
    private $kigyoShokuzaiName;
    /** @var bool 発注入力済み検索かどうか（※この指定は食材抽出段階の絞り込み）。 */
    private $isRegistered;
    /** @var bool 追加配送パターンを参照しない場合はtrue。 */
    private $disableAddedDelivery;
    /** @var bool 全部門のときtrue。 */
    private $isAllBumon;

    /**
     * コンストラクタ。
     *
     * ※「isRegistered：発注入力済み検索かどうか」についてはfalse固定。
     *
     * @param array $requestData    リクエストデータ。
     *                              [
     *                              'tenpoCode'                  => 店舗CD,
     *                              'bumonCode'                  => 部門CD,
     *                              'baseDate'                   => 基準日（yyyy/MM/dd）。発注想定日などが該当,
     *                              'tenGyoKubunOfHacchuBunrui'  => 発注分類店舗業態区分,
     *                              'hacchuBunruiCode'           => 発注分類CD,
     *                              'hacchuBunrui'               => 「発注分類」セレクトボックスの値,
     *                              'daiBunruiCode'              => 大分類CD,
     *                              'chuBunruiCode'              => 中分類CD,
     *                              'shiiresakiCode'             => 仕入先CD,
     *                              'deliveryBumonCode'          => 配送部門CD,
     *                              'shiiresakiAndDeliveryBumon' => 「仕入先＋配送部門」セレクトボックスの値,
     *                              'deliveryPatternCode'        => 配送パターンCD,
     *                              'shokuzaiCodeFrom'           => 企業食材CD(From),
     *                              'shokuzaiCodeTo'             => 企業食材CD(To),
     *                              'shokuzaiCodeList'           => 企業食材CD(複数),
     *                              'shokuzaiCodeMethod'         => 企業食材CD(指定方法),
     *                              'shokuzaiName'               => 企業食材名称(LIKE検索),
     *                              'disableAddedDelivery'       => 1:追加配送パターンを参照しない、0:通常,
     *                              'isAllBumon'                 => 1:全部門、0:全部門でない
     *                              ]
     */
    public function __construct(array $requestData = [])
    {
        if ($requestData) {
            $requestData += [
                'tenpoCode'                  => '',
                'bumonCode'                  => '',
                'baseDate'                   => '',
                'tenGyoKubunOfHacchuBunrui'  => self::HACCHU_BUNRUI_TENPO,
                'hacchuBunruiCode'           => '',
                'hacchuBunrui'               => '',
                'daiBunruiCode'              => '',
                'chuBunruiCode'              => '',
                'shiiresakiCode'             => '',
                'deliveryBumonCode'          => '',
                'shiiresakiAndDeliveryBumon' => '',
                'deliveryPatternCode'        => '',
                'shokuzaiCodeFrom'           => '',
                'shokuzaiCodeTo'             => '',
                'shokuzaiCodeList'           => '',
                'shokuzaiCodeMethod'         => CodeMethod::VALUE,
                'shokuzaiName'               => '',
                'disableAddedDelivery'       => '',
                'isAllBumon'                 => '0',
            ];
            $this->tenpoCode = $requestData['tenpoCode'];
            $this->bumonCode = $requestData['bumonCode'];
            $this->baseDate = $requestData['baseDate'];
            if ($requestData['hacchuBunrui'] === '') {
                $this->tenGyoKubunOfHacchuBunrui = $requestData['tenGyoKubunOfHacchuBunrui'];
                $this->hacchuBunruiCode = $requestData['hacchuBunruiCode'];
            } else {
                if ($requestData['hacchuBunrui'] === '0') {
                    $this->tenGyoKubunOfHacchuBunrui = self::HACCHU_BUNRUI_TENPO;
                    $this->hacchuBunruiCode = '0';
                } else {
                    $this->tenGyoKubunOfHacchuBunrui = substr($requestData['hacchuBunrui'], 0, 1);
                    $hacchuBunruiCode = substr($requestData['hacchuBunrui'], 2);
                    if (is_numeric($hacchuBunruiCode)) {
                        $this->hacchuBunruiCode = strval((int)$hacchuBunruiCode);
                    } else {
                        $this->hacchuBunruiCode = '0';
                    }
                }
            }
            $this->daiBunruiCode = $requestData['daiBunruiCode'];
            $this->chuBunruiCode = $requestData['chuBunruiCode'];
            if ($requestData['shiiresakiAndDeliveryBumon'] === '') {
                $this->shiiresakiCode = $requestData['shiiresakiCode'];
                $this->deliveryBumonCode = $requestData['deliveryBumonCode'];
            } else {
                if ($requestData['shiiresakiAndDeliveryBumon'] === '0') {
                    $this->shiiresakiCode = '0';
                    $this->deliveryBumonCode = '0';
                } else {
                    $deliveryType = substr($requestData['shiiresakiAndDeliveryBumon'], 0, 1);
                    $tempCode = substr($requestData['shiiresakiAndDeliveryBumon'], 1);
                    if (is_numeric($tempCode)) {
                        switch ($deliveryType) {
                            case DeliveryType::SHIIRESAKI:
                                $this->shiiresakiCode = strval((int)$tempCode);
                                $this->deliveryBumonCode = '0';
                                break;
                            case DeliveryType::DELIVERY_BUMON:
                                $this->shiiresakiCode = '0';
                                $this->deliveryBumonCode = strval((int)$tempCode);
                                break;
                        }
                    } else {
                        $this->shiiresakiCode = '0';
                        $this->deliveryBumonCode = '0';
                    }
                }
            }
            $this->deliveryPatternCode = $requestData['deliveryPatternCode'];
            $this->kigyoShokuzaiCodeFrom = $requestData['shokuzaiCodeFrom'];
            $this->kigyoShokuzaiCodeTo = $requestData['shokuzaiCodeTo'];
            if ($requestData['shokuzaiCodeList'] !== '') {
                $temp = $requestData['shokuzaiCodeList'];
                $temp = str_replace("\r\n", "\n", $temp);
                $temp = str_replace("\r", "\n", $temp);
                $temp = str_replace("\n", ",", $temp);
                $temp = str_replace(",,", ",", $temp);
                $this->kigyoShokuzaiCodeList = explode(",", $temp);
            } else {
                $this->kigyoShokuzaiCodeList = [];
            }
            $this->kigyoShokuzaiCodeMethod = $requestData['shokuzaiCodeMethod'];
            $this->kigyoShokuzaiName = $requestData['shokuzaiName'];
            $this->isRegistered = false;
            $this->disableAddedDelivery = boolval($requestData['disableAddedDelivery']);
            $this->isAllBumon = boolval($requestData['isAllBumon']);
        }
    }

    /**
     * @return string 店舗CD
     */
    public function getTenpoCode(): string
    {
        return $this->tenpoCode;
    }

    /**
     * @param string $tenpoCode 店舗CD
     */
    public function setTenpoCode(string $tenpoCode): void
    {
        $this->tenpoCode = $tenpoCode;
    }

    /**
     * @return string 部門CD
     */
    public function getBumonCode(): string
    {
        return $this->bumonCode;
    }

    /**
     * @param string $bumonCode 部門CD
     */
    public function setBumonCode(string $bumonCode): void
    {
        $this->bumonCode = $bumonCode;
    }

    /**
     * @return string 基準日（yyyy/MM/dd）
     */
    public function getBaseDate(): string
    {
        return $this->baseDate;
    }

    /**
     * @param string $baseDate 基準日（yyyy/MM/dd）
     */
    public function setBaseDate(string $baseDate): void
    {
        $this->baseDate = $baseDate;
    }

    /**
     * @return string
     */
    public function getTenGyoKubunOfHacchuBunrui(): string
    {
        return $this->tenGyoKubunOfHacchuBunrui;
    }

    /**
     * @param string $tenGyoKubunOfHacchuBunrui 発注分類店舗業態区分
     */
    public function setTenGyoKubunOfHacchuBunrui(string $tenGyoKubunOfHacchuBunrui): void
    {
        $this->tenGyoKubunOfHacchuBunrui = $tenGyoKubunOfHacchuBunrui;
    }

    /**
     * @return string 発注分類店舗業態区分
     */
    public function getHacchuBunruiCode(): string
    {
        return $this->hacchuBunruiCode;
    }

    /**
     * @param string $hacchuBunruiCode 発注分類CD
     */
    public function setHacchuBunruiCode(string $hacchuBunruiCode): void
    {
        $this->hacchuBunruiCode = $hacchuBunruiCode;
    }

    /**
     * @return string 大分類CD
     */
    public function getDaiBunruiCode(): string
    {
        return $this->daiBunruiCode;
    }

    /**
     * @param string $daiBunruiCode 大分類CD
     */
    public function setDaiBunruiCode(string $daiBunruiCode): void
    {
        $this->daiBunruiCode = $daiBunruiCode;
    }

    /**
     * @return string 中分類CD
     */
    public function getChuBunruiCode(): string
    {
        return $this->chuBunruiCode;
    }

    /**
     * @param string $chuBunruiCode 中分類CD
     */
    public function setChuBunruiCode(string $chuBunruiCode): void
    {
        $this->chuBunruiCode = $chuBunruiCode;
    }

    /**
     * @return string 仕入先CD
     */
    public function getShiiresakiCode(): string
    {
        return $this->shiiresakiCode;
    }

    /**
     * @param string $shiiresakiCode 仕入先CD
     */
    public function setShiiresakiCode(string $shiiresakiCode): void
    {
        $this->shiiresakiCode = $shiiresakiCode;
    }

    /**
     * @return string 配送部門CD
     */
    public function getDeliveryBumonCode(): string
    {
        return $this->deliveryBumonCode;
    }

    /**
     * @param string $deliveryBumonCode 配送部門CD
     */
    public function setDeliveryBumonCode(string $deliveryBumonCode): void
    {
        $this->deliveryBumonCode = $deliveryBumonCode;
    }

    /**
     * @return string 配送パターンCD
     */
    public function getDeliveryPatternCode(): string
    {
        return $this->deliveryPatternCode;
    }

    /**
     * @param string $deliveryPatternCode 配送パターンCD
     */
    public function setDeliveryPatternCode(string $deliveryPatternCode): void
    {
        $this->deliveryPatternCode = $deliveryPatternCode;
    }

    /**
     * @return string 企業食材CD(From)
     */
    public function getKigyoShokuzaiCodeFrom(): string
    {
        return $this->kigyoShokuzaiCodeFrom;
    }

    /**
     * @param string $kigyoShokuzaiCodeFrom 企業食材CD(From)
     */
    public function setKigyoShokuzaiCodeFrom(string $kigyoShokuzaiCodeFrom): void
    {
        $this->kigyoShokuzaiCodeFrom = $kigyoShokuzaiCodeFrom;
    }

    /**
     * @return string 企業食材CD(To)
     */
    public function getKigyoShokuzaiCodeTo(): string
    {
        return $this->kigyoShokuzaiCodeTo;
    }

    /**
     * @param string $kigyoShokuzaiCodeTo 企業食材CD(To)
     */
    public function setKigyoShokuzaiCodeTo(string $kigyoShokuzaiCodeTo): void
    {
        $this->kigyoShokuzaiCodeTo = $kigyoShokuzaiCodeTo;
    }

    /**
     * @return array 企業食材CD(複数)
     */
    public function getKigyoShokuzaiCodeList(): array
    {
        return $this->kigyoShokuzaiCodeList;
    }

    /**
     * @param array $kigyoShokuzaiCodeList 企業食材CD(複数)
     */
    public function setKigyoShokuzaiCodeList(array $kigyoShokuzaiCodeList): void
    {
        $this->kigyoShokuzaiCodeList = $kigyoShokuzaiCodeList;
    }

    /**
     * @return string 企業食材CD(指定方法)
     */
    public function getKigyoShokuzaiCodeMethod(): string
    {
        return $this->kigyoShokuzaiCodeMethod;
    }

    /**
     * @param string $kigyoShokuzaiCodeMethod 企業食材CD(指定方法)
     */
    public function setKigyoShokuzaiCodeMethod(string $kigyoShokuzaiCodeMethod): void
    {
        $this->kigyoShokuzaiCodeMethod = $kigyoShokuzaiCodeMethod;
    }

    /**
     * @return string 企業食材名称(LIKE検索)
     */
    public function getKigyoShokuzaiName(): string
    {
        return $this->kigyoShokuzaiName;
    }

    /**
     * @param string $kigyoShokuzaiName 企業食材名称(LIKE検索)
     */
    public function setKigyoShokuzaiName(string $kigyoShokuzaiName): void
    {
        $this->kigyoShokuzaiName = $kigyoShokuzaiName;
    }

    /**
     * 以下の機能用の、「発注入力済み検索かどうか」を取得する。
     *
     * ・thf110（週間発注入力）      ：発注入力済み検索の場合
     * ・thf430（ソフメリ用発注入力）：発注入力済み検索かつ発注想定日指定の場合
     * ・thf460（売上予測発注）      ：発注入力済み検索の場合
     *
     * @return bool 発注入力済み検索かどうか。
     */
    public function isRegistered(): bool
    {
        return $this->isRegistered;
    }

    /**
     * 以下の機能用の、「発注入力済み検索かどうか」を設定する。
     *
     * ・thf110（週間発注入力）      ：発注入力済み検索の場合
     * ・thf430（ソフメリ用発注入力）：発注入力済み検索かつ発注想定日指定の場合
     * ・thf460（売上予測発注）      ：発注入力済み検索の場合
     *
     * @param bool $isRegistered 発注入力済み検索かどうか。
     */
    public function setIsRegistered(bool $isRegistered): void
    {
        $this->isRegistered = $isRegistered;
    }

    /**
     * @return bool 追加配送パターンを参照しない場合はtrue。
     */
    public function isDisableAddedDelivery(): bool
    {
        return $this->disableAddedDelivery;
    }

    /**
     * @param bool $disableAddedDelivery 追加配送パターンを参照しない場合はtrue。
     */
    public function setDisableAddedDelivery(bool $disableAddedDelivery): void
    {
        $this->disableAddedDelivery = $disableAddedDelivery;
    }

    /**
     * @return bool 全部門の場合はtrue。
     */
    public function isAllBumon(): bool
    {
        return $this->isAllBumon;
    }

    /**
     * @param bool $isAllBumon 全部門の場合はtrue。
     */
    public function setIsAllBumon(bool $isAllBumon): void
    {
        $this->isAllBumon = $isAllBumon;
    }

}