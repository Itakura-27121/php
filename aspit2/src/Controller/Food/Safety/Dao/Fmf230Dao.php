<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\NameMethod;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Controller\Food\Api\Dao\SelectboxShiiresakiDao;


/**
 * 「取引先連絡先マスタ」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 23.8.13  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 中間
 */
class Fmf230Dao extends BaseAspitFoodDao
{
    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info);
    }

    //region 明細取得処理

    /**
     * [M_取引先連絡先]レコード取得処理（ページネーションあり）。
     * @param PagingItem $pagingData  ページネーション用
     * @param array      $requestData リクエストデータ
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai(PagingItem $pagingData, array $requestData): PagingItem
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [M_取引先連絡先] WITH(NOLOCK)
 WHERE [利用者区分] = :userType
 AND [企業CD] = :kigyoCode
 AND [取引先CD] = :torihikisakiCode
 AND [担当者名] Like :tantoshaName
SQL;
        //連絡先コード検索の条件式
        //値指定
        $codeMethodValue = ($requestData['contactCodeFrom'] !== "") && (($requestData['contactCodeMethod'] === CodeMethod::VALUE));
        //複数指定
        $codeMethodMultiple = ($requestData['contactCodeMethod'] === CodeMethod::MULTIPLE) && ($requestData['contactCodeList'] !== "");
        //前方一致
        $codeMethodForwardMatch = ($requestData['contactCodeMethod'] === CodeMethod::FORWARD_MATCH) && ($requestData['contactCodeFrom'] !== "");
        //範囲指定
        $codeMethodRange = ($requestData['contactCodeMethod'] === CodeMethod::RANGE);

        // $torihikisakiCodeが0の場合に条件を削除
        if ($requestData['torihikisakiCode'] === "0") $sql = str_replace('AND [取引先CD] = :torihikisakiCode', '', $sql);

        // 連絡先CDの条件を追加
        $contactCodeList = [];
        $contactCodeParameter = "";
        if ($codeMethodValue) {
            $sql .= " AND [連絡先CD] = :contactCodeFrom";
        } elseif ($codeMethodMultiple) {
            $contactCodeList = explode("\r\n", $requestData['contactCodeList']);
            $contactCodeParameter = implode(',', array_map(function ($index) {
                return ":contactCode$index";
            }, range(1, count($contactCodeList))));
            $sql .= " AND [連絡先CD] IN (" . $contactCodeParameter . ")";
        } elseif ($codeMethodForwardMatch) {
            $sql .= " AND [連絡先CD] Like :contactCodeFrom";
        } elseif ($codeMethodRange) {
            if ($this->notEmpty($requestData['contactCodeFrom'])) {
                //範囲指定かつ連絡先コードFROM入力時
                $sql .= ' AND [連絡先CD] >= :contactCodeFrom';
            }
            if ($this->notEmpty($requestData['contactCodeTo'])) {
                //範囲指定かつ連絡先コードTO入力時
                $sql .= ' AND [連絡先CD] <= :contactCodeTo';
            }
        }

        // 担当者名の条件を変更
        if ($requestData['tantoshaName'] === "") $sql = str_replace('AND [担当者名] Like :tantoshaName', '', $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('userType', $aspitSession->workUserType());
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        if ($requestData['torihikisakiCode'] !== "0") $stmt->bindIntValue('torihikisakiCode', $requestData['torihikisakiCode']);

        if ($codeMethodValue) {
            $stmt->bindStrValue('contactCodeFrom', $requestData['contactCodeFrom']);
        } elseif ($codeMethodMultiple) {
            foreach ($contactCodeList as $index => $contactCode) {
                $stmt->bindStrValue(":contactCode" . ($index + 1), $contactCode);
            }
        } elseif ($codeMethodForwardMatch) {
            $contactCode = $requestData['contactCodeFrom'] . "%";
            $stmt->bindStrValue('contactCodeFrom', $contactCode);
        } elseif ($codeMethodRange) {
            if ($this->notEmpty($requestData['contactCodeFrom'])) {
                //範囲指定かつ連絡先コードFROM入力時
                $stmt->bindStrValue('contactCodeFrom', $requestData['contactCodeFrom']);
            }
            if ($this->notEmpty($requestData['contactCodeTo'])) {
                //範囲指定かつ連絡先コードTO入力時
                $stmt->bindStrValue('contactCodeTo', $requestData['contactCodeTo']);
            }
        }

        if ($requestData['tantoshaName'] !== "") {
            switch ($requestData['tantoshaMethod']) {
                case NameMethod::FUZZY_SEARCH:
                    $stmt->bindStrValue(':tantoshaName', $this->formatToFuzzySearch($requestData['tantoshaName']));
                    break;
                case NameMethod::FORWARD_MATCH:
                    $stmt->bindStrValue(':tantoshaName', $this->formatToForwardMatch($requestData['tantoshaName']));
                    break;
                case NameMethod::BACKWARD_MATCH:
                    $stmt->bindStrValue(':tantoshaName', $this->formatToBackwardMatch($requestData['tantoshaName']));
                    break;
                default:
                    $stmt->bindStrValue(':tantoshaName', $requestData['tantoshaName']);
            }
        }

        try {
            //集約結果取得
            $pagingData->total = $stmt->selectCaluculateFirst();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
        if ($pagingData->total === 0) {
            return $pagingData;
        }

        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
WITH NumberedRows AS (
    SELECT
        [取引先CD]
        , [連絡先CD]
        , [担当者名]
        , [担当者メールアドレス]
        , [M_企業仕入先].[仕入先略称] AS [取引先名称]
        , ROW_NUMBER() OVER (ORDER BY [取引先CD], [連絡先CD]) AS [行番号]
    FROM
        [M_取引先連絡先] WITH (NOLOCK)
        INNER JOIN [M_企業仕入先] WITH (NOLOCK)
            ON [M_取引先連絡先].[企業CD] = [M_企業仕入先].[企業CD]
            AND [M_取引先連絡先].[取引先CD] = [M_企業仕入先].[仕入先CD]
    WHERE
        [M_取引先連絡先].[利用者区分] = :userType
        AND [M_取引先連絡先].[企業CD] = :kigyoCode
        AND [取引先CD] = :torihikisakiCode
        AND [連絡先CD] = :contactCodeFrom
        AND [担当者名] LIKE :tantoshaName
)
SELECT *
FROM NumberedRows
WHERE [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
SQL;
        // 仕入先ログオン時、ﾒｰｶｰ名取得に変更
        if ($aspitSession->workUserType() === UserType::SHIIRE) {
            $sql = str_replace('[M_企業仕入先].[仕入先略称] AS [取引先名称]', '[M_ﾒｰｶｰ].[ﾒｰｶｰ略称] AS [取引先名称]', $sql);
            $sql = str_replace('INNER JOIN [M_企業仕入先] WITH (NOLOCK)', 'INNER JOIN [M_ﾒｰｶｰ] WITH (NOLOCK)', $sql);
            $sql = str_replace('ON [M_取引先連絡先].[企業CD] = [M_企業仕入先].[企業CD]', 'ON [M_取引先連絡先].[取引先CD] = [M_ﾒｰｶｰ].[ASPITﾒｰｶｰCD]', $sql);
            $sql = str_replace('AND [M_取引先連絡先].[取引先CD] = [M_企業仕入先].[仕入先CD]', '', $sql);
        }

        // $torihikisakiCodeが0の場合に条件を削除
        if ($requestData['torihikisakiCode'] === "0") $sql = str_replace('AND [取引先CD] = :torihikisakiCode', '', $sql);

        // 連絡先CDの条件を変更
        if ($codeMethodValue) {
            // 変更なし
        } elseif ($codeMethodMultiple) {
            $sql = str_replace('AND [連絡先CD] = :contactCodeFrom', "AND [連絡先CD] IN (" . $contactCodeParameter . ")", $sql);
        } elseif ($codeMethodForwardMatch) {
            $sql = str_replace('AND [連絡先CD] = :contactCodeFrom', "AND [連絡先CD] Like :contactCodeFrom", $sql);
        } elseif ($codeMethodRange) {
            $parts = '';
            if ($this->notEmpty($requestData['contactCodeFrom'])) {
                //範囲指定かつ連絡先コードFROM入力時
                $parts .= ' AND [連絡先CD] >= :contactCodeFrom';
            }
            if ($this->notEmpty($requestData['contactCodeTo'])) {
                //範囲指定かつ連絡先コードTO入力時
                $parts .= ' AND [連絡先CD] <= :contactCodeTo';
            }
            $sql = str_replace('AND [連絡先CD] = :contactCodeFrom', $parts, $sql);
        } else {
            $sql = str_replace('AND [連絡先CD] = :contactCodeFrom', '', $sql);
        }

        // 担当者名の条件を変更
        if ($requestData['tantoshaName'] === "") $sql = str_replace('AND [担当者名] LIKE :tantoshaName', '', $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('userType', $aspitSession->workUserType());
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        if ($requestData['torihikisakiCode'] !== "0") $stmt->bindIntValue('torihikisakiCode', $requestData['torihikisakiCode']);

        if ($codeMethodValue) {
            $stmt->bindStrValue('contactCodeFrom', $requestData['contactCodeFrom']);
        } elseif ($codeMethodMultiple) {
            foreach ($contactCodeList as $index => $contactCode) {
                $stmt->bindStrValue(":contactCode" . ($index + 1), $contactCode);
            }
        } elseif ($codeMethodForwardMatch) {
            $contactCode = $requestData['contactCodeFrom'] . "%";
            $stmt->bindStrValue('contactCodeFrom', $contactCode);
        } elseif ($codeMethodRange) {
            if ($this->notEmpty($requestData['contactCodeFrom'])) {
                //範囲指定かつ連絡先コードFROM入力時
                $stmt->bindStrValue('contactCodeFrom', $requestData['contactCodeFrom']);
            }
            if ($this->notEmpty($requestData['contactCodeTo'])) {
                //範囲指定かつ連絡先コードTO入力時
                $stmt->bindStrValue('contactCodeTo', $requestData['contactCodeTo']);
            }
        }

        if ($requestData['tantoshaName'] !== "") {
            switch ($requestData['tantoshaMethod']) {
                case NameMethod::FUZZY_SEARCH:
                    $stmt->bindStrValue(':tantoshaName', $this->formatToFuzzySearch($requestData['tantoshaName']));
                    break;
                case NameMethod::FORWARD_MATCH:
                    $stmt->bindStrValue(':tantoshaName', $this->formatToForwardMatch($requestData['tantoshaName']));
                    break;
                case NameMethod::BACKWARD_MATCH:
                    $stmt->bindStrValue(':tantoshaName', $this->formatToBackwardMatch($requestData['tantoshaName']));
                    break;
                default:
                    $stmt->bindStrValue(':tantoshaName', $requestData['tantoshaName']);
            }
        }

        //複数項目取得
        $data = $stmt->selectArrayData();

        $pagingData->data = $data;

        return $pagingData;
    }
    //endregion

    //region 食の安心機能使用区分の取得処理

    /**
     * 食の安心機能使用区分の取得処理。
     *
     * @return string 食の安心機能使用区分 1: 使用する 0: 使用しない
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     */
    public
    function selectFDBKubun(): string
    {
        //SQL構築
        switch ($this->getAspitSession()->workUserType()) {
            case UserType::SHIIRE:
                $sql = <<<SHIIRE
SELECT [M_仕入先].[FDB使用区分]
 FROM [M_仕入先] WITH(NOLOCK)
 WHERE [M_仕入先].[仕入先CD] = :workComCode
SHIIRE;
                break;
            case UserType::HONBU:
                $sql = <<<HONBU
SELECT [M_企業修正].[食の安心情報ｻｰﾋﾞｽ使用区分]
FROM [M_企業修正] WITH(NOLOCK)
WHERE [M_企業修正].[企業CD] = :workComCode
HONBU;
                break;
            default:
                //サポート無し
                throw new AspitUnexpectedException();
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());

        try {
            //単一項目取得
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * 取引先リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistTorihikisaki(array $criteria): bool
    {
        if ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            $dao = new SelectboxShiiresakiDao($this->info);
            return $dao->selectExistList($criteria);
        } else {
            return $this->selectExistMakerList();
        }
    }

    /**
     * ﾒｰｶｰ仕入先存在チェック処理。
     *
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistMakerList(): bool
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 *
 FROM [M_ﾒｰｶｰ仕入先] WITH(NOLOCK)
 WHERE [関連仕入先CD] = :shiiresakiCode
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        return $stmt->selectExistData();
    }

    //endregion
}
