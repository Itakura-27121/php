<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\AspitStatement;
use App\Common\Dao\Food\Kintai\KintaiMasterDao;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\NameMethod;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\Food\Kintai\FixedTimePerMonthInitializeValue;
use App\Common\Item\Food\Master\ShainMaster;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Master\Tmf611Controller;

/**
 * 「従業員マスタ」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.4.18  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 * @version  Rev 19.5.22  No.17_089 勤怠大改修PJ_3次（s-682） アップロード時の登録不可対応 by 力久
 * @version  Rev 20.5.12  No.112 テストデータ作成自動化 by 松尾
 * @version  Rev 20.6.30  No.167 【保守】勤怠一覧表で人件費が表示されない（月給）(help-5716) by 松尾
 * @version  Rev 21.9.29  No.243 勤怠シフトアプリ by 川上
 * @version  Rev 23.8.9   V2A9-276 有休管理新機能の追加（s-1106）
 * @version  Rev 23.9.10  【保守対応】V2A9-888 勤怠シフトアプリのパスワード初期化・変更時の処理追加対応（help-9243、help-9739） by 松尾
 * @version  Rev 23.10.26  V2A9-371 勤怠管理 変形労働設定の追加改修（s-1165） by 吉田
 * @version  Rev 24.3.26  V2A9-276 有休管理新機能の追加（s-1106） by 松本
 * @version  Rev 24.7.1   V2A9-1023 有休管理新機能の追加（2次）（s-1106） by 松本
 */
class Tmf611Dao extends Tmf610Dao
{
    /** 月所定時間初期値  */
    protected $fixedTimeByMonthInitializeValue = [];

    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info);
    }

    /**
     * 勤怠基本マスタ取得（研修者情報）
     *
     * @param string $kigyoCode     企業CD
     * @param string $tenpoCode     店舗CD
     * @param string $employeeKubun 従業員区分
     * @return array
     * @throws AspitNoRecordException データ無し時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKintaiBaseMasterData(string $kigyoCode, string $tenpoCode, string $employeeKubun): array
    {
        //事前の[TMP_店舗別勤怠基本]作成
        $dao = new KintaiMasterDao($this->info);
        $dao->selectTmpKintaiMaster($kigyoCode, ['0', $tenpoCode]);

        $sql = ' SELECT TOP 1';
        if ($employeeKubun === ShainMaster::SHAIN_KUBUN_SHAIN) {
            $sql .= ' TMP_店舗別勤怠基本.締日'
                . '   , TMP_店舗別勤怠基本.月度ﾌﾗｸﾞ';
        } else {
            $sql .= ' TMP_店舗別勤怠基本.締日PA AS 締日'
                . '   , TMP_店舗別勤怠基本.月度ﾌﾗｸﾞPA AS 月度ﾌﾗｸﾞ';
        }
        $sql .= ' , TMP_店舗別勤怠基本.研修完了時処理区分';
        $sql .= ' , TMP_店舗別勤怠基本.社員研修期間区分';
        $sql .= ' , TMP_店舗別勤怠基本.社員研修在籍期間月日区分';
        $sql .= ' , TMP_店舗別勤怠基本.社員研修期間';
        $sql .= ' , TMP_店舗別勤怠基本.ﾊﾟｰﾄ研修期間区分';
        $sql .= ' , TMP_店舗別勤怠基本.ﾊﾟｰﾄ研修在籍期間月日区分';
        $sql .= ' , TMP_店舗別勤怠基本.ﾊﾟｰﾄ研修期間';
        $sql .= ' , TMP_店舗別勤怠基本.ｱﾙﾊﾞｲﾄ研修期間区分';
        $sql .= ' , TMP_店舗別勤怠基本.ｱﾙﾊﾞｲﾄ研修在籍期間月日区分';
        $sql .= ' , TMP_店舗別勤怠基本.ｱﾙﾊﾞｲﾄ研修期間';
        $sql .= ' , TMP_店舗別勤怠基本.手当1名称';
        $sql .= ' , TMP_店舗別勤怠基本.手当2名称';
        $sql .= ' , TMP_店舗別勤怠基本.手当3名称';
        $sql .= ' , TMP_店舗別勤怠基本.手当4名称';
        $sql .= ' , TMP_店舗別勤怠基本.手当5名称';
        $sql .= ' , TMP_店舗別勤怠基本.控除1名称';
        $sql .= ' , TMP_店舗別勤怠基本.控除2名称';
        $sql .= ' , TMP_店舗別勤怠基本.控除3名称';
        $sql .= ' , TMP_店舗別勤怠基本.控除4名称';
        $sql .= ' , TMP_店舗別勤怠基本.控除5名称';
        $sql .= ' , TMP_店舗別勤怠基本.個人情報入力区分';
        $sql .= ' , TMP_店舗別勤怠基本.時間外区分';
        $sql .= ' , TMP_店舗別勤怠基本.人件費累計開始日';
        $sql .= ' , TMP_店舗別勤怠基本.有休管理設定ﾌﾗｸﾞ';
        $sql .= ' FROM TMP_店舗別勤怠基本 WITH(NOLOCK)';
        $sql .= ' WHERE';
        $sql .= '   TMP_店舗別勤怠基本.企業CD = :kigyoCode';
        $sql .= '   AND TMP_店舗別勤怠基本.店舗CD IN (:tenpoCode, 0)';
        $sql .= ' ORDER BY';
        $sql .= '   TMP_店舗別勤怠基本.店舗CD DESC';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        return $stmt->selectFirstRow();
    }

    /**
     * 企業変形詳細ﾊﾟﾀｰﾝデータ取得処理
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKigyoChangePatternData(string $kigyoCode, string $tenpoCode): array
    {
        $sql = <<<SQL
SELECT
  M_企業変形詳細ﾊﾟﾀｰﾝ.企業CD
  , 変形詳細ﾊﾟﾀｰﾝCD
  , 変形詳細ﾊﾟﾀｰﾝ名称
  , シフト_社員労働時間_日
  , シフト_社員労働時間_週
  , シフト_社員労働時間_週_月年換算
  , シフト_PA労働時間_日
  , シフト_PA労働時間_週
  , シフト_PA労働時間_週_月年換算
  , シフト_年間労働日数_警告
  , シフト_連続勤務日数_警告
  , 勤怠_社員労働時間_日
  , 勤怠_社員労働時間_週
  , 勤怠_社員労働時間_週_月年換算
  , 勤怠_PA労働時間_日
  , 勤怠_PA労働時間_週
  , 勤怠_PA労働時間_週_月年換算
  , 勤怠_年間労働日数_警告
  , 勤怠_連続勤務日数_警告
  , 労基限度_社員労働時間_日
  , 労基限度_社員労働時間_週
  , 労基限度_社員労働時間_週_月年換算
  , 労基限度_PA労働時間_日
  , 労基限度_PA労働時間_週
  , 労基限度_PA労働時間_週_月年換算
  , 労基限度_年間労働日数_警告
  , 労基限度_連続勤務日数_警告
  , シフト_留学生労働時間_日
  , シフト_留学生労働時間_週
  , 勤怠_留学生労働時間_日
  , 勤怠_留学生労働時間_週
  , 労基限度_留学生労働時間_日
  , 労基限度_留学生労働時間_週
  , 勤怠_残業時間_1週間
  , 勤怠_残業時間_2週間
  , 勤怠_残業時間_4週間
  , 勤怠_残業時間_1ヶ月
  , 勤怠_残業時間_2ヶ月
  , 勤怠_残業時間_3ヶ月
  , 勤怠_残業時間_1年間
  , シフト_残業時間_1週間
  , シフト_残業時間_2週間
  , シフト_残業時間_4週間
  , シフト_残業時間_1ヶ月
  , シフト_残業時間_2ヶ月
  , シフト_残業時間_3ヶ月
  , シフト_残業時間_1年間
  , M_企業変形詳細ﾊﾟﾀｰﾝ.ﾕｰｻﾞID
  , M_企業変形詳細ﾊﾟﾀｰﾝ.更新日付
FROM M_店舗 WITH(NOLOCK)
  LEFT JOIN M_企業修正 AS FC判定用企業修正 WITH(NOLOCK)
    ON M_店舗.FCｵｰﾅｰ企業CD = FC判定用企業修正.企業CD
    AND FC判定用企業修正.ＦＣ店舗設定 = 1
  INNER JOIN M_企業変形詳細ﾊﾟﾀｰﾝ WITH(NOLOCK)
    ON IsNull(FC判定用企業修正.企業CD, M_店舗.企業CD) = M_企業変形詳細ﾊﾟﾀｰﾝ.企業CD
WHERE
  M_店舗.企業CD = :kigyoCode
  AND M_店舗.店舗CD = :tenpoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        return $stmt->selectArrayData();
    }

    /**
     * [M_勤怠基本].[交通費支払元]を取得する
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return string 交通費支払元
     * @throws AspitNoRecordException データ無し時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectTrafficCostPaymentMoto(string $kigyoCode, string $tenpoCode): string
    {
        $sql = <<<SQL
SELECT
  CASE WHEN FC判定用企業修正.ＦＣ店舗設定 = 1
  THEN (SELECT TMP_店舗別勤怠基本.交通費支払元 FROM TMP_店舗別勤怠基本 WITH(NOLOCK) WHERE TMP_店舗別勤怠基本.企業CD = M_店舗.FCｵｰﾅｰ企業CD AND TMP_店舗別勤怠基本.店舗CD = :tenpoCode_1)
  ELSE (SELECT TMP_店舗別勤怠基本.交通費支払元 FROM TMP_店舗別勤怠基本 WITH(NOLOCK) WHERE TMP_店舗別勤怠基本.企業CD = :kigyoCode_1  AND TMP_店舗別勤怠基本.店舗CD = :tenpoCode_2)
  END AS 交通費支払元
FROM M_店舗 WITH(NOLOCK)
  LEFT JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)
    ON M_店舗.企業CD = TMP_店舗別勤怠基本.企業CD
    AND M_店舗.店舗CD = TMP_店舗別勤怠基本.店舗CD
  LEFT JOIN M_企業修正 AS FC判定用企業修正 WITH(NOLOCK)
    ON M_店舗.FCｵｰﾅｰ企業CD = FC判定用企業修正.企業CD
    AND FC判定用企業修正.ＦＣ店舗設定 = 1
WHERE
  M_店舗.企業CD = :kigyoCode_2
  AND M_店舗.店舗CD = :tenpoCode_3
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        $stmt->bindIntValue('tenpoCode_1', $tenpoCode);
        $stmt->bindIntValue('tenpoCode_2', $tenpoCode);
        $stmt->bindIntValue('tenpoCode_3', $tenpoCode);
        return $stmt->selectFirstData();
    }

    /**
     * 店舗マスタデータ取得処理
     *
     * @param array $criteria        検索条件
     *                               ['argument_kigyoCode'        => '引継企業CD',
     *                               'argument_shainCode'         => '引継社員CD',
     *                               'chiku'                      => '地区CD',
     *                               'gyotai'                     => '業態CD',
     *                               'tenpoCodeFrom'              => '店舗CDFrom',
     *                               'tenpoCodeTo'                => '店舗CDTo',
     *                               'tenpoName_ouenSakiSettings' => '店舗名']
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectTenpoDataList(array $criteria): array
    {
        $sql = ' SELECT';
        $sql .= ' M_店舗.店舗CD';
        $sql .= ' , M_店舗.店舗名称 AS 店舗名';
        $sql .= ' , M_店舗.FCｵｰﾅｰ企業CD';
        if ($criteria['argument_shainCode'] !== '') {
            $sql .= ' , ISNULL(従業員別応援先店舗.交通費支払元, 0) AS 交通費支払元';
        } else {
            $sql .= ' , ISNULL(TMP_店舗別勤怠基本.交通費支払元, 0) AS 交通費支払元';
        }
        $sql .= ' FROM M_店舗 AS M_店舗 WITH(NOLOCK)';
        $sql .= '  LEFT JOIN M_店舗詳細 AS M_店舗詳細 WITH(NOLOCK) ';
        $sql .= '    ON M_店舗.企業CD = M_店舗詳細.企業CD';
        $sql .= '    AND M_店舗.店舗CD = M_店舗詳細.店舗CD ';
        $sql .= '  LEFT JOIN M_企業修正 AS M_企業修正 WITH(NOLOCK)';
        $sql .= '    ON M_店舗.企業CD = M_企業修正.企業CD ';
        $sql .= '  LEFT JOIN M_企業修正 AS FC判定用企業修正 WITH(NOLOCK)';
        $sql .= '    ON M_店舗.FCｵｰﾅｰ企業CD = FC判定用企業修正.企業CD ';
        $sql .= '  LEFT JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)';
        $sql .= '    ON TMP_店舗別勤怠基本.企業CD = M_店舗.企業CD';
        //所属店舗指定
        if ($criteria['newTenpoStartDate'] !== NULL && $criteria['newTenpoStartDate'] !== '') {
            //新店舗開始日の考慮あり
            $sql .= '    AND TMP_店舗別勤怠基本.店舗CD = CASE WHEN :newTenpoStartDate > :targetDate THEN :tenpoCode ELSE :newTenpoCode END';
        } else {
            //新店舗開始日の考慮なし
            $sql .= '    AND TMP_店舗別勤怠基本.店舗CD = :tenpoCode';
        }
        if ($criteria['argument_shainCode'] !== '') {
            $sql .= ' LEFT JOIN (';
            $sql .= $this->getSelectedOuenTenpoSubQuery("prefix", "1");
            $sql .= ' ) AS 従業員別応援先店舗';
            $sql .= ' ON M_店舗.企業CD = 従業員別応援先店舗.企業CD';
            $sql .= ' AND M_店舗.店舗CD = 従業員別応援先店舗.応援先店舗CD';
        }
        $sql .= ' WHERE';
        $sql .= '  M_店舗.企業CD = :kigyoCode_1';
        if ($criteria['fcMode'] === FcMode::FC_SEE) {
            $sql .= ' AND FCｵｰﾅｰ企業CD = :kigyoCode_2';
        }
        $sql .= ' AND (CASE WHEN M_店舗詳細.ASPITﾃﾞｰﾀ終了日付 <> \'9999/99/99\'';
        $sql .= ' THEN CONVERT(VARCHAR, DATEADD(MONTH, M_企業修正.終了店舗表示期間, M_店舗詳細.ASPITﾃﾞｰﾀ終了日付), 111)';
        $sql .= ' ELSE \'9999/99/99\' END) >= :baseDate';

        //地区絞込
        $kigyoCodeChikuCode = ' RIGHT(\'00000000\' + CONVERT(VARCHAR,M_店舗.企業CD),8) + RIGHT(\'0000\' + CONVERT(VARCHAR,M_店舗.地区CD),4)';
        if (count($criteria['chiku']) === 1) {
            if ($criteria['chiku'][0] !== '0') {
                $sql .= ' AND ' . $kigyoCodeChikuCode . ' IN (:chiku)';
            }
        } else {
            $parameterList_chiku = [];
            for ($idx = 0; $idx < count($criteria['chiku']); $idx++) {
                $parameterList_chiku[] = ':chiku_' . $idx;
            }
            $sql .= ' AND ' . $kigyoCodeChikuCode . ' IN (' . implode(',', $parameterList_chiku) . ')';
        }
        //業態絞込
        $kigyoCodeGyotaiCode = ' RIGHT(\'00000000\' + CONVERT(VARCHAR,M_店舗.企業CD),8) + RIGHT(\'0000\' + CONVERT(VARCHAR,M_店舗.業態CD),4)';
        if (count($criteria['gyotai']) === 1) {
            if ($criteria['gyotai'][0] !== '0') {
                $sql .= ' AND ' . $kigyoCodeGyotaiCode . ' IN (:gyotai)';
            }
        } else {
            $parameterList_gyotai = [];
            for ($idx = 0; $idx < count($criteria['gyotai']); $idx++) {
                $parameterList_gyotai[] = ':gyotai_' . $idx;
            }
            $sql .= ' AND ' . $kigyoCodeGyotaiCode . ' IN (' . implode(',', $parameterList_gyotai) . ')';
        }
        //店舗コード絞込
        if ($criteria['tenpoCodeFrom'] !== '') {
            if ($criteria['tenpoCodeMethod'] === CodeMethod::VALUE) {
                //店舗コード：値指定
                $sql .= ' AND M_店舗.店舗CD = :tenpoCodeFrom';
            } else {
                //店舗コード：範囲指定from
                $sql .= ' AND M_店舗.店舗CD >= :tenpoCodeFrom';
            }
        }
        if ($criteria['tenpoCodeMethod'] !== CodeMethod::VALUE && $criteria['tenpoCodeTo'] !== '') {
            //店舗コード：範囲指定to
            $sql .= ' AND M_店舗.店舗CD <= :tenpoCodeTo';
        }
        //店舗名絞込
        if ($criteria['tenpoName_ouenSakiSettings'] !== '') {
            if ($criteria['tenpoNameMethod'] === NameMethod::EXACT_MATCH) {
                //店舗名：完全一致
                $sql .= " AND M_店舗.店舗名称 = :tenpoName";
            } else {
                $sql .= " AND M_店舗.店舗名称 LIKE :tenpoName";
            }
        }
        $sql .= ' ORDER BY'
            . '   M_店舗.企業CD'
            . '   , M_店舗.店舗CD';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $criteria['argument_kigyoCode']);
        if ($criteria['fcMode'] === FcMode::FC_SEE) {
            $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        }
        $stmt->bindStrValue('baseDate', $criteria['baseDate']);
        //地区絞込
        if (count($criteria['chiku']) === 1) {
            if ($criteria['chiku'][0] !== '0') {
                $stmt->bindIntValue('chiku', $criteria['chiku'][0]);
            }
        } else {
            for ($idx = 0; $idx < count($criteria['chiku']); $idx++) {
                $parameter = ':chiku_' . $idx;
                $stmt->bindIntValue($parameter, $criteria['chiku'][$idx]);
            }
        }
        //業態絞込
        if (count($criteria['gyotai']) === 1) {
            if ($criteria['gyotai'][0] !== '0') {
                $stmt->bindIntValue('gyotai', $criteria['gyotai'][0]);
            }
        } else {
            for ($idx = 0; $idx < count($criteria['gyotai']); $idx++) {
                $parameter = ':gyotai_' . $idx;
                $stmt->bindIntValue($parameter, $criteria['gyotai'][$idx]);
            }
        }
        //店舗コード絞込
        if ($criteria['tenpoCodeFrom'] !== '') {
            //店舗コード：値指定
            $stmt->bindIntValue('tenpoCodeFrom', $criteria['tenpoCodeFrom']);
        }
        if ($criteria['tenpoCodeMethod'] !== CodeMethod::VALUE && $criteria['tenpoCodeTo'] !== '') {
            //店舗コード：範囲指定
            $stmt->bindIntValue('tenpoCodeTo', $criteria['tenpoCodeTo']);
        }
        //所属店舗指定
        if ($criteria['newTenpoStartDate'] !== NULL && $criteria['newTenpoStartDate'] !== '') {
            //新店舗開始日の考慮あり
            $stmt->bindStrValue('newTenpoStartDate', $criteria['newTenpoStartDate']);
            $stmt->bindStrValue('targetDate', $criteria['now']);
            $stmt->bindIntValue('tenpoCode', substr($criteria['tenpo'], -4));
            $stmt->bindIntValue('newTenpoCode', substr($criteria['newTenpo'], -4));
        } else {
            //新店舗開始日の考慮なし
            $stmt->bindIntValue('tenpoCode', substr($criteria['tenpo'], -4));
        }
        //店舗名絞込
        if ($criteria['tenpoName_ouenSakiSettings'] !== '') {
            switch ($criteria['tenpoNameMethod']) {
                case NameMethod::FUZZY_SEARCH:
                    //店舗名：部分一致
                    $stmt->bindStrValue('tenpoName', '%' . $criteria['tenpoName_ouenSakiSettings'] . '%');
                    break;
                case NameMethod::EXACT_MATCH:
                    //店舗名：完全一致
                    $stmt->bindStrValue('tenpoName', $criteria['tenpoName_ouenSakiSettings']);
                    break;
                case NameMethod::FORWARD_MATCH:
                    //店舗名：前方一致
                    $stmt->bindStrValue('tenpoName', $criteria['tenpoName_ouenSakiSettings'] . '%');
                    break;
                case NameMethod::BACKWARD_MATCH:
                    //店舗名：後方一致
                    $stmt->bindStrValue('tenpoName', '%' . $criteria['tenpoName_ouenSakiSettings']);
                    break;
            }
        }
        if ($criteria['argument_shainCode'] !== '') {
            $this->bindSelectedOuenTenpoSubQueryValue($stmt, "prefix", $criteria['argument_kigyoCode'], $criteria['now'], $criteria['argument_shainCode'], "1");
        }

        return $stmt->selectArrayData();
    }

    /**
     * [B_勤怠実績締F]を取得する
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return array
     * @throws AspitNoRecordException データ無し時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKintaiShimeResult(string $kigyoCode, string $tenpoCode): array
    {
        $sql = <<<SQL
SELECT
  B_勤怠実績締F.締年月度
  , B_勤怠実績締F.締年月度PA
  , ISNULL(LEFT(dbo.fn_GetGetsudoHanni2(NULLIF(B_勤怠実績締F.締年月度, ''), 締日, 月度ﾌﾗｸﾞ), 10), '')   AS 締年月度開始日
  , ISNULL(LEFT(dbo.fn_GetGetsudoHanni2(NULLIF(B_勤怠実績締F.締年月度PA, ''), 締日PA, 月度ﾌﾗｸﾞPA), 10), '') AS 締年月度開始日PA
FROM B_勤怠実績締F WITH (NOLOCK)
INNER JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)
ON TMP_店舗別勤怠基本.企業CD  = B_勤怠実績締F.企業CD
AND TMP_店舗別勤怠基本.店舗CD = :tenpoCode_1
WHERE B_勤怠実績締F.企業CD = :kigyoCode
AND   B_勤怠実績締F.店舗CD IN (0, :tenpoCode_2)
ORDER BY B_勤怠実績締F.店舗CD DESC
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode_1', $tenpoCode);
        $stmt->bindIntValue('tenpoCode_2', $tenpoCode);
        return $stmt->selectFirstRow();
    }

    /**
     * [M_企業].[年度ﾌﾗｸﾞ]を取得する
     *
     * @param string $kigyoCode 企業CD
     * @return string [M_企業].[年度ﾌﾗｸﾞ]
     * @throws AspitNoRecordException データ無し時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKigyoNendoFlag(string $kigyoCode): string
    {
        $sql = <<<SQL
SELECT
  年度ﾌﾗｸﾞ
FROM M_企業 WITH(NOLOCK)
WHERE
  企業CD = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        return $stmt->selectFirstData();
    }

    /**
     * [M_企業].[企業CD]を取得する
     *
     * @return string
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException
     */
    public function selectKigyoCode(): string
    {
        $sql = <<<SQL
SELECT TOP 1
  M_企業.企業CD
FROM M_企業 WITH(NOLOCK)
  INNER JOIN (
    SELECT
      企業CD
      , FCｵｰﾅｰ企業CD
    FROM M_店舗 WITH(NOLOCK)
    WHERE
      FCｵｰﾅｰ企業CD = :kigyoCode
  ) FC_店舗
    ON M_企業.企業CD = FC_店舗.企業CD
  LEFT JOIN M_企業修正 FC企業設定 WITH(NOLOCK)
    ON FC企業設定.企業CD = FC_店舗.FCｵｰﾅｰ企業CD
  INNER JOIN M_勤怠基本 WITH(NOLOCK)
    ON M_勤怠基本.企業CD = CASE
      WHEN FC企業設定.ＦＣ店舗設定 = 1
      THEN FC_店舗.FCｵｰﾅｰ企業CD
      ELSE FC_店舗.企業CD
      END
GROUP BY
  M_企業.企業CD
  , M_企業.企業略称
ORDER BY
  M_企業.企業CD
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        return $stmt->selectFirstData();
    }

    /**
     * [M_企業].[企業略称]を取得する
     *
     * @param string $kigyoCode 企業CD
     * @return string
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException
     */
    public function selectKigyoName(string $kigyoCode): string
    {
        $sql = <<<SQL
SELECT
  M_企業.企業略称
FROM M_企業 WITH(NOLOCK)
WHERE
  M_企業.企業CD = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        return $stmt->selectFirstData();
    }

    /**
     * 閉店店舗の存在チェックを行う
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @param string $baseDate  閉店基点日
     * @return bool レコード有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistCloseTenpo(string $kigyoCode, string $tenpoCode, string $baseDate): bool
    {
        $sql = <<<SQL
SELECT
  M_店舗.企業CD
FROM M_店舗 WITH (NOLOCK)
  LEFT JOIN M_店舗詳細 WITH (NOLOCK)
    ON M_店舗.企業CD = M_店舗詳細.企業CD
    AND M_店舗.店舗CD = M_店舗詳細.店舗CD
  LEFT JOIN M_企業修正 WITH (NOLOCK)
    ON M_店舗.企業CD = M_企業修正.企業CD
WHERE
  M_店舗.企業CD = :kigyoCode
  AND M_店舗.店舗CD = :tenpoCode
  AND (
    CASE
      WHEN M_店舗詳細.ASPITﾃﾞｰﾀ終了日付 <> '9999/99/99'
      THEN CONVERT(
        VARCHAR
        , DATEADD(MONTH, M_企業修正.終了店舗表示期間, M_店舗詳細.ASPITﾃﾞｰﾀ終了日付)
        , 111
      )
      ELSE '9999/99/99'
      END >= :baseDate
  )
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindStrValue('baseDate', $baseDate);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [M_店舗].[店舗名称]を取得する
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return string
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException
     */
    public function selectTenpoName(string $kigyoCode, string $tenpoCode): string
    {
        $sql = <<<SQL
SELECT
  M_店舗.店舗名称
FROM M_店舗 WITH (NOLOCK)
WHERE
  M_店舗.企業CD = :kigyoCode
  AND M_店舗.店舗CD = :tenpoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        return $stmt->selectFirstData();
    }

    /**
     * 社員データ取得
     *
     * @param string $kigyoCode 企業CD
     * @param string $shainCode 社員CD
     * @return array
     * @throws AspitNoRecordException データ無し時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShainData(string $kigyoCode, string $shainCode): array
    {
        $sql = <<<SQL
SELECT
M_社員.企業CD, 社員CD, 社員区分, ID番号, 氏名, ｶﾅ氏名, 性別
, 既婚情報, 控除, 応援区分, ｼﾌﾄ用ﾗﾝｸ, 出退勤管理区分
, CASE WHEN 生年月日 = '9999/99/99' THEN '' ELSE 生年月日 END AS 生年月日
, 郵便番号, 住所1, 住所2, 電話番号, 携帯電話番号, ﾒｰﾙｱﾄﾞﾚｽ
, 入社年月日
, CASE WHEN 退社年月日 = '9999/99/99' THEN '' ELSE 退社年月日 END AS 退社年月日
, CASE WHEN 新店舗開始日 = '9999/99/99' THEN '' ELSE 新店舗開始日 END AS 新店舗開始日
, 店舗CD, 部署CD, 新店舗CD, 新部署CD
, 給与区分
, CASE WHEN 新単価開始日 = '9999/99/99' THEN '' ELSE 新単価開始日 END AS 新単価開始日
, 日給, 基本単価, 単価1, 単価2, 単価3, 単価4, 単価UP適用区分
, 新日給, 新基本単価, 新単価1, 新単価2, 新単価3, 新単価4, 新単価UP適用区分
, 交通費区分, 交通費
, 出勤区分0, 出勤時間開始0, 出勤時間終了0
, 出勤区分1, 出勤時間開始1, 出勤時間終了1
, 出勤区分2, 出勤時間開始2, 出勤時間終了2
, 出勤区分3, 出勤時間開始3, 出勤時間終了3
, 出勤区分4, 出勤時間開始4, 出勤時間終了4
, 出勤区分5, 出勤時間開始5, 出勤時間終了5
, 出勤区分6, 出勤時間開始6, 出勤時間終了6
, 出勤区分7, 出勤時間開始7, 出勤時間終了7
, 基本開始時間0, 基本終了時間0, 基本勤務時間0
, 基本開始時間1, 基本終了時間1, 基本勤務時間1
, 基本開始時間2, 基本終了時間2, 基本勤務時間2
, 基本開始時間3, 基本終了時間3, 基本勤務時間3
, 基本開始時間4, 基本終了時間4, 基本勤務時間4
, 基本開始時間5, 基本終了時間5, 基本勤務時間5
, 基本開始時間6, 基本終了時間6, 基本勤務時間6
, 基本開始時間7, 基本終了時間7, 基本勤務時間7
, 休憩開始時間0, 休憩終了時間0
, 休憩開始時間1, 休憩終了時間1
, 休憩開始時間2, 休憩終了時間2
, 休憩開始時間3, 休憩終了時間3
, 休憩開始時間4, 休憩終了時間4
, 休憩開始時間5, 休憩終了時間5
, 休憩開始時間6, 休憩終了時間6
, 休憩開始時間7, 休憩終了時間7
, M_社員.本部承認区分
, 管理区分
, 月給
, 新月給
, 備考
, 管理区分2
, 管理区分3
, 評価
, 交通費上限
, CASE WHEN ISNULL(ﾀｲﾑﾚｺｰﾀﾞｰﾊﾟｽﾜｰﾄﾞ,'') = '' THEN '未設定' ELSE ﾀｲﾑﾚｺｰﾀﾞｰﾊﾟｽﾜｰﾄﾞ END AS ﾀｲﾑﾚｺｰﾀﾞｰﾊﾟｽﾜｰﾄﾞ
, 研修者区分
, CASE WHEN 研修完了日 = '9999/99/99' THEN '' ELSE ISNULL(研修完了日,'') END AS 研修完了日
, 研修期間設定区分
, 研修期間区分
, 研修在籍期間月日区分
, ISNULL(研修期間,0) AS 研修期間
, 出勤ｼﾌﾄﾊﾟﾀｰﾝCD0
, 出勤ｼﾌﾄﾊﾟﾀｰﾝCD1
, 出勤ｼﾌﾄﾊﾟﾀｰﾝCD2
, 出勤ｼﾌﾄﾊﾟﾀｰﾝCD3
, 出勤ｼﾌﾄﾊﾟﾀｰﾝCD4
, 出勤ｼﾌﾄﾊﾟﾀｰﾝCD5
, 出勤ｼﾌﾄﾊﾟﾀｰﾝCD6
, 出勤ｼﾌﾄﾊﾟﾀｰﾝCD7
, 休憩開始時間0_2, 休憩終了時間0_2
, 休憩開始時間0_3, 休憩終了時間0_3
, 休憩開始時間1_2, 休憩終了時間1_2
, 休憩開始時間1_3, 休憩終了時間1_3
, 休憩開始時間2_2, 休憩終了時間2_2
, 休憩開始時間2_3, 休憩終了時間2_3
, 休憩開始時間3_2, 休憩終了時間3_2
, 休憩開始時間3_3, 休憩終了時間3_3
, 休憩開始時間4_2, 休憩終了時間4_2
, 休憩開始時間4_3, 休憩終了時間4_3
, 休憩開始時間5_2, 休憩終了時間5_2
, 休憩開始時間5_3, 休憩終了時間5_3
, 休憩開始時間6_2, 休憩終了時間6_2
, 休憩開始時間6_3, 休憩終了時間6_3
, 休憩開始時間7_2, 休憩終了時間7_2
, 休憩開始時間7_3, 休憩終了時間7_3
, 労働時間警告管理設定CD, 人件費警告金額_万円
, CASE WHEN パスポート有効期間開始 = '0000/00/00' THEN '' ELSE パスポート有効期間開始 END AS パスポート有効期間開始
, CASE WHEN パスポート有効期間終了 = '9999/99/99' THEN '' ELSE パスポート有効期間終了 END AS パスポート有効期間終了
, CASE WHEN ビザ有効期間開始 = '0000/00/00' THEN '' ELSE ビザ有効期間開始 END AS ビザ有効期間開始
, CASE WHEN ビザ有効期間終了 = '9999/99/99' THEN '' ELSE ビザ有効期間終了 END AS ビザ有効期間終了
, CASE WHEN 在留有効期間開始 = '0000/00/00' THEN '' ELSE 在留有効期間開始 END AS 在留有効期間開始
, CASE WHEN 在留有効期間終了 = '9999/99/99' THEN '' ELSE 在留有効期間終了 END AS 在留有効期間終了
, CASE WHEN 新交通費開始日 = '9999/99/99' THEN '' ELSE 新交通費開始日 END AS 新交通費開始日
, 新交通費
, 表示用社員CD
, 手当1金額, 手当2金額, 手当3金額, 手当4金額, 手当5金額
, 控除1金額, 控除2金額, 控除3金額, 控除4金額, 控除5金額
, 通勤距離
, 定額残業金額, 定額残業時間
, 交通費適用区分
, 研修単価区分
, 研修時給
, 研修日給
, 変形労働ﾊﾟﾀｰﾝCD
, 所定時間
, 変動単価対象外金額
, 有休ﾊﾟﾀｰﾝCD
, 勤怠申請使用フラグ
, 勤怠シフトアプリ使用フラグ
FROM M_社員 WITH(NOLOCK)
LEFT JOIN M_勤怠基本 WITH(NOLOCK)
ON M_社員.企業CD = M_勤怠基本.企業CD
WHERE M_社員.企業CD = :kigyoCode
  AND 社員CD = :shainCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode', $shainCode);
        return $stmt->selectFirstRow();
    }

    /**
     * 勤怠申請使用フラグ,勤怠シフトアプリ使用フラグ取得
     *
     * @param string $kigyoCode 企業CD
     * @return array 勤怠申請使用フラグ,勤怠シフトアプリ使用フラグ
     * @throws AspitNoRecordException データ無し時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKintaiShinseiAndKintaiAppUseFlag(string $kigyoCode): array
    {
        $sql = <<<SQL
SELECT
  勤怠申請使用フラグ, 勤怠シフトアプリ使用フラグ
FROM
  M_勤怠基本 WITH(NOLOCK)
WHERE
  企業CD = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        return $stmt->selectFirstRow();
    }

    /**
     * [M_勤怠申請承認設定].[店舗承認フラグ]を取得
     * @param string $kigyoCode 企業CD
     * @param string $shainCode 社員CD
     * @return string $string 店舗承認フラグ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKintaiShinseiApproval(string $kigyoCode, string $shainCode): string
    {
        $sql = <<<SQL
SELECT
  店舗承認フラグ
FROM
  M_勤怠申請承認設定 WITH (NOLOCK)
WHERE
  企業CD = :kigyoCode
  AND 社員CD = :shainCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode', $shainCode);

        $KintaiShinseiApprovalList = $stmt->selectArrayData();

        if (!$KintaiShinseiApprovalList) {
            return '0';
        }
        foreach ($KintaiShinseiApprovalList as $KintaiShinseiApproval) {
            return $KintaiShinseiApproval['店舗承認フラグ'];
        }
        return '0';
    }

    /**
     * [M_APPパスワード]の存在チェックを行う
     *
     * @param string $kigyoCode 企業CD
     * @param string $shainCode 社員CD
     * @return bool レコード有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistAppPassword(string $kigyoCode, string $shainCode): bool
    {


        $sql = <<<SQL
SELECT
  *
FROM
  M_APPパスワード WITH (NOLOCK)
WHERE
  企業CD = :kigyoCode
  AND 社員CD = :shainCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode', $shainCode);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 応援店舗データ取得
     *
     * @param string $kigyoCode 企業CD
     * @param string $shainCode 社員CD
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectOuenTenpoDataList(string $kigyoCode, string $shainCode): array
    {
        $sql = <<<SQL
SELECT
  M_従業員別応援先店舗.企業CD
  , M_従業員別応援先店舗.社員CD
  , M_従業員別応援先店舗.応援先店舗CD
  , ISNULL(M_従業員別応援先店舗.応援交通費, 0) AS 応援交通費
  , M_従業員別応援先店舗.交通費支払元
  , M_従業員別応援先店舗.単価UP設定
  , M_従業員別応援先店舗.単価UP設定区分
FROM M_従業員別応援先店舗 WITH (NOLOCK)
WHERE
  M_従業員別応援先店舗.企業CD = :kigyoCode
  AND M_従業員別応援先店舗.社員CD = :shainCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode', $shainCode);
        return $stmt->selectArrayData();
    }

    /**
     * 最終番号データ取得
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @param string $fcMode    FCﾓｰﾄﾞ
     * @param string $baseDate  閉店基点日
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFinalEmployeeCodeDataList(string $kigyoCode, string $tenpoCode, string $fcMode, string $baseDate): array
    {
        $sql = ' SELECT';
        $sql .= '  M_企業.企業CD';
        $sql .= '  , M_企業.企業略称';
        $sql .= '  , (';
        $sql .= '     SELECT';
        $sql .= '       MAX(表示用社員CD)';
        $sql .= '     FROM M_社員 AS M_社員 WITH(NOLOCK)';
        $sql .= '     WHERE';
        $sql .= '       M_社員.社員区分 = 0';
        $sql .= '       AND M_社員.企業CD = M_企業.企業CD';
        $sql .= '       AND EXISTS (';
        $sql .= '         SELECT';
        $sql .= "           'X' ";
        $sql .= '          FROM M_店舗 AS M_店舗 WITH(NOLOCK)';
        $sql .= '            LEFT JOIN M_店舗詳細 AS M_店舗詳細 WITH(NOLOCK)';
        $sql .= '              ON M_店舗.企業CD = M_店舗詳細.企業CD';
        $sql .= '              AND M_店舗.店舗CD = M_店舗詳細.店舗CD ';
        $sql .= '            LEFT JOIN M_企業修正 AS M_企業修正 WITH(NOLOCK)';
        $sql .= '              ON M_店舗.企業CD = M_企業修正.企業CD';
        if ($fcMode === FcMode::FC_SEE) {
            $sql .= ' WHERE M_店舗.FCｵｰﾅｰ企業CD = :kigyoCode_1';
        } else {
            $sql .= ' WHERE M_店舗.企業CD = :kigyoCode_1';
        }
        $sql .= ' AND M_社員.企業CD = M_店舗.企業CD';
        $sql .= ' AND (M_社員.店舗CD = M_店舗.店舗CD OR M_社員.新店舗CD = M_店舗.店舗CD)';
        $sql .= ' AND (';
        $sql .= '   CASE';
        $sql .= '     WHEN M_店舗詳細.ASPITﾃﾞｰﾀ終了日付 <> \'9999/99/99\'';
        $sql .= '     THEN CONVERT(';
        $sql .= '       VARCHAR';
        $sql .= '       , DATEADD(MONTH, M_企業修正.終了店舗表示期間, M_店舗詳細.ASPITﾃﾞｰﾀ終了日付)';
        $sql .= '       , 111';
        $sql .= '   )';
        $sql .= '     ELSE \'9999/99/99\'';
        $sql .= '     END >= :baseDate_1';
        $sql .= ' )';
        $sql .= '       )';
        $sql .= '  ) AS 企業社員最終番号';
        $sql .= '  , (';
        $sql .= '    SELECT';
        $sql .= '      MAX(表示用社員CD) ';
        $sql .= '    FROM M_社員 AS M_社員 WITH(NOLOCK)';
        $sql .= '    WHERE';
        $sql .= '      M_社員.社員区分 <> 0';
        $sql .= '      AND M_社員.企業CD = M_企業.企業CD';
        $sql .= '      AND EXISTS (';
        $sql .= '          SELECT';
        $sql .= "          'X' ";
        $sql .= '        FROM M_店舗 AS M_店舗 WITH(NOLOCK)';
        $sql .= '          LEFT JOIN M_店舗詳細 AS M_店舗詳細 WITH(NOLOCK)';
        $sql .= '            ON M_店舗.企業CD = M_店舗詳細.企業CD';
        $sql .= '            AND M_店舗.店舗CD = M_店舗詳細.店舗CD';
        $sql .= '          LEFT JOIN M_企業修正 AS M_企業修正 WITH(NOLOCK)';
        $sql .= '            ON M_店舗.企業CD = M_企業修正.企業CD';
        if ($fcMode === FcMode::FC_SEE) {
            $sql .= ' WHERE M_店舗.FCｵｰﾅｰ企業CD = :kigyoCode_2';
        } else {
            $sql .= ' WHERE M_店舗.企業CD = :kigyoCode_2';
        }
        $sql .= ' AND M_社員.企業CD = M_店舗.企業CD';
        $sql .= ' AND (M_社員.店舗CD = M_店舗.店舗CD OR M_社員.新店舗CD = M_店舗.店舗CD)';
        $sql .= ' AND (';
        $sql .= '   CASE';
        $sql .= '     WHEN M_店舗詳細.ASPITﾃﾞｰﾀ終了日付 <> \'9999/99/99\'';
        $sql .= '     THEN CONVERT(';
        $sql .= '       VARCHAR';
        $sql .= '       , DATEADD(MONTH, M_企業修正.終了店舗表示期間, M_店舗詳細.ASPITﾃﾞｰﾀ終了日付)';
        $sql .= '       , 111';
        $sql .= '   )';
        $sql .= '     ELSE \'9999/99/99\'';
        $sql .= '     END >= :baseDate_2';
        $sql .= ' )';
        $sql .= '      )';
        $sql .= '  ) AS 企業PA最終番号';
        $sql .= '  , M_店舗.店舗CD';
        $sql .= '  , M_店舗.店舗名称';
        $sql .= '  , (';
        $sql .= '    SELECT';
        $sql .= '      MAX(表示用社員CD)';
        $sql .= '    FROM M_社員 AS M_社員 WITH(NOLOCK)';
        $sql .= '    WHERE';
        $sql .= '      M_社員.社員区分 = 0';
        $sql .= '      AND M_社員.企業CD = M_企業.企業CD';
        $sql .= '      AND (M_社員.店舗CD = M_店舗.店舗CD OR M_社員.新店舗CD = M_店舗.店舗CD)';
        $sql .= '  ) AS 店舗社員最終番号';
        $sql .= '  , (';
        $sql .= '    SELECT';
        $sql .= '      MAX(表示用社員CD) ';
        $sql .= '    FROM M_社員 AS M_社員 WITH(NOLOCK)';
        $sql .= '    WHERE';
        $sql .= '      M_社員.社員区分 <> 0';
        $sql .= '      AND M_社員.企業CD = M_企業.企業CD';
        $sql .= '      AND (M_社員.店舗CD = M_店舗.店舗CD OR M_社員.新店舗CD = M_店舗.店舗CD)';
        $sql .= '  ) AS 店舗PA最終番号 ';
        $sql .= ' FROM M_店舗 AS M_店舗 WITH(NOLOCK)';
        $sql .= '  LEFT JOIN M_企業 AS M_企業 WITH(NOLOCK)';
        $sql .= '    ON M_店舗.企業CD = M_企業.企業CD';
        $sql .= '  LEFT JOIN M_店舗詳細 AS M_店舗詳細 WITH(NOLOCK)';
        $sql .= '    ON M_店舗.企業CD = M_店舗詳細.企業CD';
        $sql .= '    AND M_店舗.店舗CD = M_店舗詳細.店舗CD';
        $sql .= '  LEFT JOIN M_企業修正 AS M_企業修正 WITH(NOLOCK)';
        $sql .= '    ON M_店舗.企業CD = M_企業修正.企業CD';
        if ($fcMode === FcMode::FC_SEE) {
            $sql .= ' WHERE M_店舗.FCｵｰﾅｰ企業CD = :kigyoCode_3';
        } else {
            $sql .= ' WHERE M_店舗.企業CD = :kigyoCode_3';
        }
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            $sql .= ' AND M_店舗.店舗CD = :tenpoCode';
        }
        $sql .= ' AND (';
        $sql .= '   CASE';
        $sql .= '     WHEN M_店舗詳細.ASPITﾃﾞｰﾀ終了日付 <> \'9999/99/99\'';
        $sql .= '     THEN CONVERT(';
        $sql .= '       VARCHAR';
        $sql .= '       , DATEADD(MONTH, M_企業修正.終了店舗表示期間, M_店舗詳細.ASPITﾃﾞｰﾀ終了日付)';
        $sql .= '       , 111';
        $sql .= '   )';
        $sql .= '     ELSE \'9999/99/99\'';
        $sql .= '     END >= :baseDate_3';
        $sql .= ' )';
        $sql .= ' GROUP BY';
        $sql .= '   M_企業.企業CD';
        $sql .= '   , M_企業.企業略称';
        $sql .= '   , M_店舗.店舗CD';
        $sql .= '   , M_店舗.店舗名称 ';
        $sql .= ' ORDER BY';
        $sql .= '   M_企業.企業CD';
        $sql .= '   , M_店舗.店舗CD';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_3', $kigyoCode);
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            $stmt->bindIntValue('tenpoCode', $tenpoCode);
        }
        $stmt->bindStrValue('baseDate_1', $baseDate);
        $stmt->bindStrValue('baseDate_2', $baseDate);
        $stmt->bindStrValue('baseDate_3', $baseDate);
        return $stmt->selectArrayData();
    }

    /**
     * 異動チェック
     *
     * @param string $kigyoCode    企業CD
     * @param string $oldTenpoCode 旧店舗CD
     * @param string $newTenpoCode 新店舗CD
     * @return array
     * @throws AspitNoRecordException データ無し時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectTenpoOwner(string $kigyoCode, string $oldTenpoCode, string $newTenpoCode): array
    {
        $sql = <<<SQL
SELECT
  旧店舗.店舗CD AS 旧店舗CD
  , 旧店舗.FCｵｰﾅｰ企業CD AS 旧店舗FCｵｰﾅｰ企業CD
  , ISNULL(旧店舗企業修正.ＦＣ店舗設定, 0) AS 旧店舗ＦＣ店舗設定
  , 新店舗.店舗CD AS 新店舗CD
  , 新店舗.FCｵｰﾅｰ企業CD AS 新店舗FCｵｰﾅｰ企業CD
  , ISNULL(新店舗企業修正.ＦＣ店舗設定, 0) AS 新店舗ＦＣ店舗設定
FROM M_店舗 AS 旧店舗 WITH (NOLOCK)
  LEFT JOIN M_企業修正 AS 旧店舗企業修正 WITH (NOLOCK)
    ON 旧店舗企業修正.企業CD = 旧店舗.FCｵｰﾅｰ企業CD
  LEFT JOIN M_店舗 AS 新店舗 WITH (NOLOCK)
    ON 新店舗.企業CD = 旧店舗.企業CD
  LEFT JOIN M_企業修正 AS 新店舗企業修正 WITH (NOLOCK)
    ON 新店舗企業修正.企業CD = 新店舗.FCｵｰﾅｰ企業CD
WHERE
  旧店舗.企業CD = :kigyoCode
  AND 旧店舗.店舗CD = :oldTenpoCode
  AND 新店舗.店舗CD = :newTenpoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('oldTenpoCode', $oldTenpoCode);
        $stmt->bindIntValue('newTenpoCode', $newTenpoCode);
        return $stmt->selectFirstRow();
    }

    /**
     * 部署管理単位取得
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return string [M_勤怠基本].[部署管理単位]
     * @throws AspitNoRecordException データ無し時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectBushoKanriUnit(string $kigyoCode, string $tenpoCode): string
    {
        $sql = <<<SQL
SELECT
  部署管理単位
FROM TMP_店舗別勤怠基本 WITH (NOLOCK)
WHERE
  企業CD = :kigyoCode
  AND 店舗CD = :tenpoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        return $stmt->selectFirstData();
    }

    /**
     * [M_店舗部署設定]の存在チェックを行う
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @param string $bushoCode 部署CD
     * @return bool レコード有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistTenpoBushoSettings(string $kigyoCode, string $tenpoCode, string $bushoCode): bool
    {
        $sql = <<<SQL
SELECT
  企業CD
FROM M_店舗部署設定 WITH (NOLOCK)
WHERE
  企業CD = :kigyoCode
  AND 店舗CD = :tenpoCode
  AND 部署CD = :bushoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('bushoCode', $bushoCode);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [B_勤怠実績締F].[締年月度(PA)]を取得する
     *
     * @param string $kigyoCode     企業CD
     * @param string $tenpoCode     店舗CD
     * @param string $employeeKubun 従業員区分
     * @return string [B_勤怠実績締F].[締年月度(PA)]
     * @throws AspitNoRecordException データ無し時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShimeNenGetsudo(string $kigyoCode, string $tenpoCode, string $employeeKubun): string
    {
        $sql = 'SELECT';
        $sql .= ' ISNULL(';
        if ($employeeKubun === ShainMaster::SHAIN_KUBUN_SHAIN) {
            //従業員区分：社員
            $sql .= " MAX(CASE WHEN B_勤怠実績締F.締年月度 IS NULL OR B_勤怠実績締F.締年月度 = '' THEN '0' ELSE B_勤怠実績締F.締年月度 END)";
        } else {
            //従業員区分：パート・アルバイト
            $sql .= " MAX(CASE WHEN B_勤怠実績締F.締年月度PA IS NULL OR B_勤怠実績締F.締年月度PA = '' THEN '0' ELSE B_勤怠実績締F.締年月度PA END)";
        }
        $sql .= ' , \'0\'';
        $sql .= ' ) AS 締年月度';

        $sql .= " FROM B_勤怠実績締F WITH (NOLOCK)";
        $sql .= " WHERE B_勤怠実績締F.企業CD = :kigyoCode";
        $sql .= " AND B_勤怠実績締F.店舗CD in (0, :tenpoCode)";

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        return $stmt->selectFirstData();
    }

    /**
     * [B_勤怠実績締集計F]の存在チェックを行う
     *
     * @param string $kigyoCode 企業CD
     * @param string $shainCode 社員CD
     * @param string $getsudo   月度
     * @return bool レコード有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistKintaiShimeTotal(string $kigyoCode, string $shainCode, string $getsudo): bool
    {
        $sql = <<<SQL
SELECT TOP 1
  企業CD
FROM B_勤怠実績締集計F WITH (NOLOCK)
WHERE
  年月 >= :getsudo
  AND 企業CD = :kigyoCode
  AND 社員CD = :shainCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('getsudo', $getsudo);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode', $shainCode);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 勤怠締めチェック（B_勤怠実績締集計F）
     *
     * @param string $kigyoCode 企業CD
     * @param string $shainCode 社員CD
     * @param string $getsudo   月度
     * @return bool レコード有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistKintaiShimeTotal_check(string $kigyoCode, string $shainCode, string $getsudo): bool
    {
        $sql = <<<SQL
SELECT
  企業CD
FROM B_勤怠実績締集計F WITH (NOLOCK)
WHERE
  年月 = :getsudo
  AND 企業CD = :kigyoCode
  AND 社員CD = :shainCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('getsudo', $getsudo);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode', $shainCode);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 再計算対象チェック（B_勤怠実績再計算対象）
     *
     * @param string $kigyoCode      企業CD
     * @param string $shainCode      社員CD
     * @param string $getsudo        対象月度
     * @param string $inputMotoKubun 入力元区分
     * @return string [B_勤怠実績締F].[締年月度(PA)]
     * @throws AspitNoRecordException データ無し時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectRecalculationKubun(string $kigyoCode, string $shainCode, string $getsudo, string $inputMotoKubun): string
    {
        $sql = <<<SQL
SELECT
  ISNULL(SUM(再計算対象区分), 0) AS 再計算対象区分
FROM B_勤怠実績再計算対象 WITH(NOLOCK)
WHERE
  企業CD = :kigyoCode
  AND 社員CD = :shainCode
  AND 対象月度 = :getsudo
  AND 入力元区分 = :inputMotoKubun
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode', $shainCode);
        $stmt->bindStrValue('getsudo', $getsudo);
        $stmt->bindIntValue('inputMotoKubun', $inputMotoKubun);
        return $stmt->selectFirstData();
    }

    /**
     * 勤怠基本ｶｳﾝﾄ単価設定の変更チェック
     *
     * @param string $kigyoCode        企業CD
     * @param string $tenpoCode_before 店舗CD_変更前
     * @param string $tenpoCode_after  店舗CD_変更後
     * @return bool レコード有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistCountTanka(string $kigyoCode, string $tenpoCode_before, string $tenpoCode_after): bool
    {
        $sql = <<<SQL
SELECT
  企業CD
FROM
  (
    SELECT
      TOP 1 *
    FROM TMP_店舗別勤怠基本 WITH (NOLOCK)
    WHERE
      企業CD = :kigyoCode_1
      AND 店舗CD = :tenpoCode_after
    ORDER BY
      店舗CD DESC
  ) TMP_店舗別勤怠基本_変更後
WHERE
  EXISTS (
    SELECT
      *
    FROM
      (
        SELECT
          TOP 1 *
        FROM TMP_店舗別勤怠基本 WITH (NOLOCK)
        WHERE
          企業CD = :kigyoCode_2
          AND 店舗CD = :tenpoCode_before
        ORDER BY
          店舗CD DESC
      ) TMP_店舗別勤怠基本_変更前
    WHERE
      TMP_店舗別勤怠基本_変更後.ｶｳﾝﾄ1単価 = TMP_店舗別勤怠基本_変更前.ｶｳﾝﾄ1単価
      AND TMP_店舗別勤怠基本_変更後.ｶｳﾝﾄ2単価 = TMP_店舗別勤怠基本_変更前.ｶｳﾝﾄ2単価
      AND TMP_店舗別勤怠基本_変更後.ｶｳﾝﾄ3単価 = TMP_店舗別勤怠基本_変更前.ｶｳﾝﾄ3単価
      AND TMP_店舗別勤怠基本_変更後.ｶｳﾝﾄ1計上区分 = TMP_店舗別勤怠基本_変更前.ｶｳﾝﾄ1計上区分
      AND TMP_店舗別勤怠基本_変更後.ｶｳﾝﾄ2計上区分 = TMP_店舗別勤怠基本_変更前.ｶｳﾝﾄ2計上区分
      AND TMP_店舗別勤怠基本_変更後.ｶｳﾝﾄ3計上区分 = TMP_店舗別勤怠基本_変更前.ｶｳﾝﾄ3計上区分
  )
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        $stmt->bindIntValue('tenpoCode_after', $tenpoCode_after);
        $stmt->bindIntValue('tenpoCode_before', $tenpoCode_before);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 単価時間設定の変更チェック
     *
     * @param string $kigyoCode        企業CD
     * @param string $tenpoCode_before 店舗CD_変更前
     * @param string $tenpoCode_after  店舗CD_変更後
     * @param string $nengappiFrom     年月日From
     * @param string $nengappiTo       年月日To
     * @return bool レコード有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistTankaTime(string $kigyoCode, string $tenpoCode_before, string $tenpoCode_after, string $nengappiFrom, string $nengappiTo): bool
    {
        $sql = <<<SQL
SELECT TOP 1
  *
FROM TMP_日別店舗別単価時間設定 AS TMP_日別店舗別単価時間設定_変更後 WITH (NOLOCK)
WHERE
  企業CD = :kigyoCode_1
  AND 店舗CD = :tenpoCode_after
  AND 年月日 BETWEEN :nengappiFrom AND :nengappiTo
  AND EXISTS (
    SELECT
      *
    FROM TMP_日別店舗別単価時間設定 AS TMP_日別店舗別単価時間設定_変更前 WITH (NOLOCK)
    WHERE
      企業CD = :kigyoCode_2
      AND 店舗CD = :tenpoCode_before
      AND TMP_日別店舗別単価時間設定_変更後.年月日 = TMP_日別店舗別単価時間設定_変更前.年月日
      AND TMP_日別店舗別単価時間設定_変更後.適用区分名称 <> TMP_日別店舗別単価時間設定_変更前.適用区分名称
      AND TMP_日別店舗別単価時間設定_変更後.適用区分略称 <> TMP_日別店舗別単価時間設定_変更前.適用区分略称
      AND TMP_日別店舗別単価時間設定_変更後.設定単位情報 <> TMP_日別店舗別単価時間設定_変更前.設定単位情報
      AND TMP_日別店舗別単価時間設定_変更後.基本単価UP乗算係数 <> TMP_日別店舗別単価時間設定_変更前.基本単価UP乗算係数
      AND TMP_日別店舗別単価時間設定_変更後.基本単価UP加算係数 <> TMP_日別店舗別単価時間設定_変更前.基本単価UP加算係数
      AND TMP_日別店舗別単価時間設定_変更後.特別単価UP適用 <> TMP_日別店舗別単価時間設定_変更前.特別単価UP適用
      AND TMP_日別店舗別単価時間設定_変更後.時間帯1_開始時間 <> TMP_日別店舗別単価時間設定_変更前.時間帯1_開始時間
      AND TMP_日別店舗別単価時間設定_変更後.時間帯1_単価UP乗算係数 <> TMP_日別店舗別単価時間設定_変更前.時間帯1_単価UP乗算係数
      AND TMP_日別店舗別単価時間設定_変更後.時間帯1_単価UP加算係数 <> TMP_日別店舗別単価時間設定_変更前.時間帯1_単価UP加算係数
      AND TMP_日別店舗別単価時間設定_変更後.時間帯1_深夜区分 <> TMP_日別店舗別単価時間設定_変更前.時間帯1_深夜区分
      AND TMP_日別店舗別単価時間設定_変更後.時間帯2_開始時間 <> TMP_日別店舗別単価時間設定_変更前.時間帯2_開始時間
      AND TMP_日別店舗別単価時間設定_変更後.時間帯2_単価UP乗算係数 <> TMP_日別店舗別単価時間設定_変更前.時間帯2_単価UP乗算係数
      AND TMP_日別店舗別単価時間設定_変更後.時間帯2_単価UP加算係数 <> TMP_日別店舗別単価時間設定_変更前.時間帯2_単価UP加算係数
      AND TMP_日別店舗別単価時間設定_変更後.時間帯2_深夜区分 <> TMP_日別店舗別単価時間設定_変更前.時間帯2_深夜区分
      AND TMP_日別店舗別単価時間設定_変更後.時間帯3_開始時間 <> TMP_日別店舗別単価時間設定_変更前.時間帯3_開始時間
      AND TMP_日別店舗別単価時間設定_変更後.時間帯3_単価UP乗算係数 <> TMP_日別店舗別単価時間設定_変更前.時間帯3_単価UP乗算係数
      AND TMP_日別店舗別単価時間設定_変更後.時間帯3_単価UP加算係数 <> TMP_日別店舗別単価時間設定_変更前.時間帯3_単価UP加算係数
      AND TMP_日別店舗別単価時間設定_変更後.時間帯3_深夜区分 <> TMP_日別店舗別単価時間設定_変更前.時間帯3_深夜区分
      AND TMP_日別店舗別単価時間設定_変更後.時間帯4_開始時間 <> TMP_日別店舗別単価時間設定_変更前.時間帯4_開始時間
      AND TMP_日別店舗別単価時間設定_変更後.時間帯4_単価UP乗算係数 <> TMP_日別店舗別単価時間設定_変更前.時間帯4_単価UP乗算係数
      AND TMP_日別店舗別単価時間設定_変更後.時間帯4_単価UP加算係数 <> TMP_日別店舗別単価時間設定_変更前.時間帯4_単価UP加算係数
      AND TMP_日別店舗別単価時間設定_変更後.時間帯4_深夜区分 <> TMP_日別店舗別単価時間設定_変更前.時間帯4_深夜区分
      AND TMP_日別店舗別単価時間設定_変更後.残業UP乗算係数 <> TMP_日別店舗別単価時間設定_変更前.残業UP乗算係数
      AND TMP_日別店舗別単価時間設定_変更後.残業UP加算係数 <> TMP_日別店舗別単価時間設定_変更前.残業UP加算係数
  )
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        $stmt->bindIntValue('tenpoCode_after', $tenpoCode_after);
        $stmt->bindIntValue('tenpoCode_before', $tenpoCode_before);
        $stmt->bindStrValue('nengappiFrom', $nengappiFrom);
        $stmt->bindStrValue('nengappiTo', $nengappiTo);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 勤怠基本交通費設定の変更チェック
     *
     * @param string $kigyoCode        企業CD
     * @param string $tenpoCode_before 店舗CD_変更前
     * @param string $tenpoCode_after  店舗CD_変更後
     * @return bool レコード有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistTrafficCost(string $kigyoCode, string $tenpoCode_before, string $tenpoCode_after): bool
    {
        $sql = <<<SQL
SELECT
  企業CD
FROM
  (
    SELECT
      TOP 1 *
    FROM TMP_店舗別勤怠基本 WITH (NOLOCK)
    WHERE
      企業CD = :kigyoCode_1
      AND 店舗CD = :tenpoCode_after
    ORDER BY
      店舗CD DESC
  ) TMP_店舗別勤怠基本_変更後
WHERE
  EXISTS (
    SELECT
      *
    FROM
      (
        SELECT
          TOP 1 *
        FROM TMP_店舗別勤怠基本 WITH (NOLOCK)
        WHERE
          企業CD = :kigyoCode_2
          AND 店舗CD = :tenpoCode_before
        ORDER BY
          店舗CD DESC
      ) TMP_店舗別勤怠基本_変更前
    WHERE
      TMP_店舗別勤怠基本_変更後.交通費上限 = TMP_店舗別勤怠基本_変更前.交通費上限
  )
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        $stmt->bindIntValue('tenpoCode_after', $tenpoCode_after);
        $stmt->bindIntValue('tenpoCode_before', $tenpoCode_before);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [B_応援実績F]の存在チェックを行う
     *
     * @param string $kigyoCode    企業CD
     * @param string $shainCode    社員CD
     * @param string $nengappiFrom 年月日From
     * @param string $nengappiTo   年月日To
     * @return bool レコード有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistOuenData(string $kigyoCode, string $shainCode, string $nengappiFrom, string $nengappiTo): bool
    {
        $sql = <<<SQL
SELECT TOP 1
  企業CD
FROM B_応援実績F WITH (NOLOCK)
WHERE
  企業CD = :kigyoCode
  AND 社員CD = :shainCode
  AND 年月日 BETWEEN :nengappiFrom AND :nengappiTo
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode', $shainCode);
        $stmt->bindStrValue('nengappiFrom', $nengappiFrom);
        $stmt->bindStrValue('nengappiTo', $nengappiTo);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [B_勤怠実績F]の存在チェックを行う
     *
     * @param string $kigyoCode          企業CD
     * @param string $shainCode          社員CD
     * @param array  $data               月度データ
     * @param string $recalculationKubun 再計算対象区分(1:人件費、10:交通費、100:所属)
     * @return bool レコード有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistKintaiData(string $kigyoCode, string $shainCode, array $data, string $recalculationKubun): bool
    {
        $sql = <<<SQL
SELECT TOP 1
       B_勤怠実績F.企業CD
  FROM B_勤怠実績F WITH (NOLOCK)
 INNER JOIN VM_勤怠基本勤務区分設定2018 WITH(NOLOCK)
    ON VM_勤怠基本勤務区分設定2018.企業CD = B_勤怠実績F.企業CD
   AND VM_勤怠基本勤務区分設定2018.店舗CD = B_勤怠実績F.店舗CD
   AND VM_勤怠基本勤務区分設定2018.区分   = B_勤怠実績F.勤務区分
WHERE
  B_勤怠実績F.企業CD = :kigyoCode
  AND B_勤怠実績F.社員CD         = :shainCode
  AND B_勤怠実績F.年月日   BETWEEN :nengappiFrom AND :nengappiTo
SQL;
        switch ($recalculationKubun) {
            case Tmf611Controller::RECALCULATION_KUBUN_PERSONAL_COST:
            case Tmf611Controller::RECALCULATION_KUBUN_BELONGING:
                //再計算対象：人件費、所属の場合
                $sql .= ' AND (B_勤怠実績F.実労働時間 > 0 ';
                $sql .= '      OR VM_勤怠基本勤務区分設定2018.分類 IN (5, 6, 9) '; //5,6:有休、9:欠勤
                $sql .= ' 　　 ) ';
                break;
            default:
                //再計算対象：交通費の場合
                $sql .= ' AND B_勤怠実績F.実労働時間 > 0 ';
                break;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode', $shainCode);
        $stmt->bindStrValue('nengappiFrom', $data['月度開始日']);
        $stmt->bindStrValue('nengappiTo', $data['月度終了日']);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [B_勤怠実績F].MAX(年月日)の取得処理。
     *
     * @param string $kigyoCode 企業CD
     * @param string $shainCode 社員CD
     * @return string [B_勤怠実績F].MAX(年月日)
     * @throws AspitNoRecordException データ無し時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKintaiResultMaxDate(string $kigyoCode, string $shainCode): string
    {
        $sql = <<<SQL
SELECT
  MAX(年月日) AS 年月日
FROM B_勤怠実績F WITH(NOLOCK)
WHERE
  企業CD = :kigyoCode
  AND 社員CD = :shainCode
  AND 勤務区分 <> 2
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode', $shainCode);
        return $stmt->selectFirstData();
    }

    /**
     * [B_勤怠実績再計算対象]の登録処理。
     *
     * @param string $kigyoCode          企業CD
     * @param string $shainCode          社員CD
     * @param string $getsudo            対象月度
     * @param string $inputMotoKubun     入力元区分
     * @param string $recalculationKubun 再計算対象区分(1:人件費、10:交通費、100:所属)
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertKintaiRecalculation(string $kigyoCode, string $shainCode, string $getsudo, string $inputMotoKubun, string $recalculationKubun): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO B_勤怠実績再計算対象 (
企業CD
, 社員CD
, 対象月度
, 入力元区分
, 再計算対象区分
) VALUES (
:kigyoCode
, :shainCode
, :getsudo
, :inputMotoKubun
, :recalculationKubun
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode', $shainCode);
        $stmt->bindStrValue('getsudo', $getsudo);
        $stmt->bindIntValue('inputMotoKubun', $inputMotoKubun);
        $stmt->bindIntValue('recalculationKubun', $recalculationKubun);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [M_企業別_社員情報].[MAX社員CD]を取得する
     *
     * @param string $kigyoCode 企業CD
     * @return string [M_企業別_社員情報].[MAX社員CD]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKintaiMasterMaxShainCode(string $kigyoCode): string
    {
        $sql = <<<SQL
SELECT
  MAX社員CD AS 社員CD
FROM M_企業別_社員情報 WITH (NOLOCK)
WHERE
  企業CD = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '0';
        }
    }

    /**
     * [M_社員].MAX(社員CD)を取得する
     *
     * @param string $kigyoCode 企業CD
     * @return string [M_社員].MAX(社員CD)
     * @throws AspitNoRecordException データ無し時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShainMasterMaxShainCode(string $kigyoCode): string
    {
        $sql = <<<SQL
SELECT
  MAX(社員CD) + 1 AS 社員CD
FROM M_社員 WITH (NOLOCK)
WHERE
  企業CD = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        return $stmt->selectFirstData();
    }

    /**
     * [M_企業別_社員情報]存在チェック
     *
     * @param string $kigyoCode 企業CD
     * @return bool
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistMaxShainCode(string $kigyoCode): bool
    {
        $sql = <<<SQL
SELECT
  企業CD
FROM M_企業別_社員情報 WITH (NOLOCK)
WHERE 企業CD = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        return $stmt->selectExistData();
    }

    /**
     * [M_企業別_社員情報].[MAX社員CD]の更新処理。
     *
     * @param string $kigyoCode 企業CD
     * @param string $shainCode 社員CD
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateMaxShainCode(string $kigyoCode, string $shainCode): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE M_企業別_社員情報 SET
MAX社員CD = :shainCode
,ﾕｰｻﾞID = :userId
,更新日付 = :updateDatetime
WHERE 企業CD = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode', $shainCode);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', date_create_immutable()->format(DateTimeUtility::DATE_TIME));
        //UPDATE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [M_企業別_社員情報].[MAX社員CD]の更新処理。
     *
     * @param string $kigyoCode 企業CD
     * @param string $shainCode 社員CD
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertMaxShainCode(string $kigyoCode, string $shainCode): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_企業別_社員情報(
企業CD
,MAX社員CD
,ﾕｰｻﾞID
,更新日付
)
VALUES(
:kigyoCode
, :shainCode
, :userId
, :updateDatetime
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode', $shainCode);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', date_create_immutable()->format(DateTimeUtility::DATE_TIME));
        //UPDATE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [M_社員].[表示用社員CD]の存在チェックを行う
     *
     * @param string $kigyoCode 企業CD
     * @param string $shainCode 社員CD
     * @return bool レコード有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistDisplayShainCode(string $kigyoCode, string $shainCode): bool
    {
        $sql = <<<SQL
SELECT
  企業CD
FROM M_社員 WITH (NOLOCK)
WHERE
  企業CD = :kigyoCode
  AND 表示用社員CD = :shainCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode', $shainCode);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [M_社員]の存在チェックを行う
     *
     * @param string $kigyoCode 企業CD
     * @param string $shainCode 社員CD
     * @return bool レコード有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistShainMaster(string $kigyoCode, string $shainCode): bool
    {
        $sql = <<<SQL
SELECT
  企業CD
FROM M_社員 WITH (NOLOCK)
WHERE
  企業CD = :kigyoCode
  AND 社員CD = :shainCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode', $shainCode);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [M_社員]の登録処理。
     *
     * @param array  $data           登録データ
     * @param string $createDateTime システム日付
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertShainMaster(array $data, string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_社員 (
企業CD
, 社員CD
, 社員区分
, ID番号
, 氏名
, ｶﾅ氏名
, 性別
, 既婚情報
, 控除
, 応援区分
, ｼﾌﾄ用ﾗﾝｸ
, 出退勤管理区分
, 生年月日
, 郵便番号
, 住所1
, 住所2
, 電話番号
, 携帯電話番号
, ﾒｰﾙｱﾄﾞﾚｽ
, 入社年月日
, 退社年月日
, 新店舗開始日
, 店舗CD
, 部署CD
, 新店舗CD
, 新部署CD
, 給与区分
, 新単価開始日
, 日給
, 基本単価
, 単価1
, 単価2
, 単価3
, 単価4
, 単価UP適用区分
, 新日給
, 新基本単価
, 新単価1
, 新単価2
, 新単価3
, 新単価4
, 新単価UP適用区分
, 交通費区分
, 交通費
, 出勤区分0
, 出勤時間開始0
, 出勤時間終了0
, 出勤区分1
, 出勤時間開始1
, 出勤時間終了1
, 出勤区分2
, 出勤時間開始2
, 出勤時間終了2
, 出勤区分3
, 出勤時間開始3
, 出勤時間終了3
, 出勤区分4
, 出勤時間開始4
, 出勤時間終了4
, 出勤区分5
, 出勤時間開始5
, 出勤時間終了5
, 出勤区分6
, 出勤時間開始6
, 出勤時間終了6
, 出勤区分7
, 出勤時間開始7
, 出勤時間終了7
, 基本開始時間0
, 基本終了時間0
, 基本勤務時間0
, 基本開始時間1
, 基本終了時間1
, 基本勤務時間1
, 基本開始時間2
, 基本終了時間2
, 基本勤務時間2
, 基本開始時間3
, 基本終了時間3
, 基本勤務時間3
, 基本開始時間4
, 基本終了時間4
, 基本勤務時間4
, 基本開始時間5
, 基本終了時間5
, 基本勤務時間5
, 基本開始時間6
, 基本終了時間6
, 基本勤務時間6
, 基本開始時間7
, 基本終了時間7
, 基本勤務時間7
, 休憩開始時間0
, 休憩終了時間0
, 休憩開始時間1
, 休憩終了時間1
, 休憩開始時間2
, 休憩終了時間2
, 休憩開始時間3
, 休憩終了時間3
, 休憩開始時間4
, 休憩終了時間4
, 休憩開始時間5
, 休憩終了時間5
, 休憩開始時間6
, 休憩終了時間6
, 休憩開始時間7
, 休憩終了時間7
, 本部承認区分
, 管理区分
, 月給
, 新月給
, 備考
, 管理区分2
, 管理区分3
, 評価
, 交通費上限
, ﾀｲﾑﾚｺｰﾀﾞｰﾊﾟｽﾜｰﾄﾞ
, 研修者区分
, 研修完了日
, 研修期間設定区分
, 研修期間区分
, 研修在籍期間月日区分
, 研修期間
, 出勤ｼﾌﾄﾊﾟﾀｰﾝCD0
, 出勤ｼﾌﾄﾊﾟﾀｰﾝCD1
, 出勤ｼﾌﾄﾊﾟﾀｰﾝCD2
, 出勤ｼﾌﾄﾊﾟﾀｰﾝCD3
, 出勤ｼﾌﾄﾊﾟﾀｰﾝCD4
, 出勤ｼﾌﾄﾊﾟﾀｰﾝCD5
, 出勤ｼﾌﾄﾊﾟﾀｰﾝCD6
, 出勤ｼﾌﾄﾊﾟﾀｰﾝCD7
, 休憩開始時間0_2
, 休憩終了時間0_2
, 休憩開始時間0_3
, 休憩終了時間0_3
, 休憩開始時間1_2
, 休憩終了時間1_2
, 休憩開始時間1_3
, 休憩終了時間1_3
, 休憩開始時間2_2
, 休憩終了時間2_2
, 休憩開始時間2_3
, 休憩終了時間2_3
, 休憩開始時間3_2
, 休憩終了時間3_2
, 休憩開始時間3_3
, 休憩終了時間3_3
, 休憩開始時間4_2
, 休憩終了時間4_2
, 休憩開始時間4_3
, 休憩終了時間4_3
, 休憩開始時間5_2
, 休憩終了時間5_2
, 休憩開始時間5_3
, 休憩終了時間5_3
, 休憩開始時間6_2
, 休憩終了時間6_2
, 休憩開始時間6_3
, 休憩終了時間6_3
, 休憩開始時間7_2
, 休憩終了時間7_2
, 休憩開始時間7_3
, 休憩終了時間7_3
, 労働時間警告管理設定CD
, 人件費警告金額_万円
, パスポート有効期間開始
, パスポート有効期間終了
, ビザ有効期間開始
, ビザ有効期間終了
, 在留有効期間開始
, 在留有効期間終了
, 新交通費開始日
, 新交通費
, 表示用社員CD
, 適用開始日付
, 適用終了日付
, 変動単価対象外金額
, 定額残業金額
, 定額残業時間
, 手当1金額
, 手当2金額
, 手当3金額
, 手当4金額
, 手当5金額
, 控除1金額
, 控除2金額
, 控除3金額
, 控除4金額
, 控除5金額
, 交通費適用区分
, 通勤距離
, 研修単価区分
, 研修時給
, 研修日給
, 研修完了予定日
, 変形労働ﾊﾟﾀｰﾝCD
, 所定時間
, 有休ﾊﾟﾀｰﾝCD
, 適用ｺﾒﾝﾄ
, ﾕｰｻﾞID
, 更新日付
) VALUES (
:kigyoCode
, :shainCode
, :employeeKubun
, :IDNumber
, :employeeName
, :employeeKanaName
, :gender
, :marriedInfo
, :koujo
, :ouenPropriety
, :shiftRank
, :workStartKanriKubun
, :birthday
, :postalCode
, :address1
, :address2
, :phoneNumber
, :cellphoneNumber
, :emailAddress
, :hireDate
, :retireeDate
, :newTenpoStartDate
, :tenpo
, :busho
, :newTenpo
, :newBusho
, :salaryKubun
, :newTankaStartDate
, :salaryOfDay
, :baseTanka
, :tanka1
, :tanka2
, :tanka3
, :tanka4
, :tankaUpKubun
, :newSalaryOfDay
, :newBaseTanka
, :newTanka1
, :newTanka2
, :newTanka3
, :newTanka4
, :newTankaUpKubun
, :trafficCostSupplyKubun
, :trafficCost
, :workStartKubun_0
, :workStartTime_0
, :workEndTime_0
, :workStartKubun_1
, :workStartTime_1
, :workEndTime_1
, :workStartKubun_2
, :workStartTime_2
, :workEndTime_2
, :workStartKubun_3
, :workStartTime_3
, :workEndTime_3
, :workStartKubun_4
, :workStartTime_4
, :workEndTime_4
, :workStartKubun_5
, :workStartTime_5
, :workEndTime_5
, :workStartKubun_6
, :workStartTime_6
, :workEndTime_6
, :workStartKubun_7
, :workStartTime_7
, :workEndTime_7
, :baseStartTime_0
, :baseEndTime_0
, :overtime_0
, :baseStartTime_1
, :baseEndTime_1
, :overtime_1
, :baseStartTime_2
, :baseEndTime_2
, :overtime_2
, :baseStartTime_3
, :baseEndTime_3
, :overtime_3
, :baseStartTime_4
, :baseEndTime_4
, :overtime_4
, :baseStartTime_5
, :baseEndTime_5
, :overtime_5
, :baseStartTime_6
, :baseEndTime_6
, :overtime_6
, :baseStartTime_7
, :baseEndTime_7
, :overtime_7
, :rest1StartTime_0
, :rest1EndTime_0
, :rest1StartTime_1
, :rest1EndTime_1
, :rest1StartTime_2
, :rest1EndTime_2
, :rest1StartTime_3
, :rest1EndTime_3
, :rest1StartTime_4
, :rest1EndTime_4
, :rest1StartTime_5
, :rest1EndTime_5
, :rest1StartTime_6
, :rest1EndTime_6
, :rest1StartTime_7
, :rest1EndTime_7
, :approveKubun
, :kanriKubun1
, :salaryOfMonth
, :newSalaryOfMonth
, :remarks
, :kanriKubun2
, :kanriKubun3
, :evaluation
, :maxTrafficCost
, :timeRecorderPW
, :traineeKubun
, :trainingCompletionDate
, :trainingPeriodSettings
, :trainingPeriodKubun
, :enrollmentKubun
, :trainingPeriod
, :hidShiftPattern_0
, :hidShiftPattern_1
, :hidShiftPattern_2
, :hidShiftPattern_3
, :hidShiftPattern_4
, :hidShiftPattern_5
, :hidShiftPattern_6
, :hidShiftPattern_7
, :rest2StartTime_0
, :rest2EndTime_0
, :rest3StartTime_0
, :rest3EndTime_0
, :rest2StartTime_1
, :rest2EndTime_1
, :rest3StartTime_1
, :rest3EndTime_1
, :rest2StartTime_2
, :rest2EndTime_2
, :rest3StartTime_2
, :rest3EndTime_2
, :rest2StartTime_3
, :rest2EndTime_3
, :rest3StartTime_3
, :rest3EndTime_3
, :rest2StartTime_4
, :rest2EndTime_4
, :rest3StartTime_4
, :rest3EndTime_4
, :rest2StartTime_5
, :rest2EndTime_5
, :rest3StartTime_5
, :rest3EndTime_5
, :rest2StartTime_6
, :rest2EndTime_6
, :rest3StartTime_6
, :rest3EndTime_6
, :rest2StartTime_7
, :rest2EndTime_7
, :rest3StartTime_7
, :rest3EndTime_7
, :workWarningKanriSettings
, :warningPersonalCost
, :passportDateFrom
, :passportDateTo
, :visaDateFrom
, :visaDateTo
, :stayDateFrom
, :stayDateTo
, :newTrafficCostStartDate
, :newTrafficCost
, :displayShainCode
, :applyStartDate
, :applyEndDate
, :changeTankaExcludedMoney
, :fixedOvertimeWorkMoney
, :fixedOvertimeWork
, :teate1
, :teate2
, :teate3
, :teate4
, :teate5
, :koujo1
, :koujo2
, :koujo3
, :koujo4
, :koujo5
, :trafficCostKubun
, :myCarDistance
, :trainingTankaKubun
, :trainingSalaryOfHour
, :trainingSalaryOfDay
, :trainingCompletionYoteiDate
, :changeWorkPattern
, :fixedTimeSettings
, :gainfulPatternCode
, :applyComment
, :userId
, :createDateTime
)
SQL;

        //ステートメントを作成するための準備（※登録の場合、全ての項目のステートメントを作成する必要があるため）
        $data['inputPersonalInfo'] = '1';
        $data['trainingBaseInfoExist'] = '1';

        //ステートメントを作成する
        $stmt = $this->createShainDataStatement($sql, $data, $createDateTime);
        //企業CD
        $stmt->bindIntValue('kigyoCode', $data['kigyo']);
        //社員CD
        $stmt->bindIntValue('shainCode', $data['masterMaxShainCode']);
        //ID番号
        $stmt->bindIntValue('IDNumber', '0');
        //ﾀｲﾑﾚｺｰﾀﾞｰﾊﾟｽﾜｰﾄﾞ
        $stmt->bindStrValue('timeRecorderPW', '');
        //本部承認区分
        $stmt->bindIntValue('approveKubun', $data['approveKubun']);
        //適用開始日付
        $stmt->bindStrValue('applyStartDate', '0000/00/00');
        //適用終了日付
        $stmt->bindStrValue('applyEndDate', '9999/99/99');
        //研修完了予定日
        $stmt->bindStrValue('trainingCompletionYoteiDate', '9999/99/99');
        //有休ﾊﾟﾀｰﾝCD
        $stmt->bindIntValue('gainfulPatternCode', '0');
        //適用ｺﾒﾝﾄ
        $stmt->bindStrValue('applyComment', '');

        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [M_勤怠申請承認設定]の登録・更新処理。
     *
     * @param array  $data           登録・更新データ
     * @param string $createDateTime システム日付
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function margeKintaiShinseiApproval(array $data, string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
MERGE INTO M_勤怠申請承認設定 USING(
SELECT
  :sourceKigyoCode AS 企業CD
, :sourceShainCode AS 社員CD
)AS TMP
ON(
    M_勤怠申請承認設定.企業CD = TMP.企業CD
AND M_勤怠申請承認設定.社員CD = TMP.社員CD
)
WHEN MATCHED THEN
UPDATE SET
店舗承認フラグ = :updateTenpoApprovalFlag
, ﾕｰｻﾞID = :updateUserId
, 更新日付 = :updateCreateDateTime
WHEN NOT MATCHED THEN
INSERT(
  企業CD
, 社員CD
, 店舗承認フラグ
, ﾕｰｻﾞID
, 更新日付
)
VALUES(
  :kigyoCode
, :shainCode
, :insertTenpoApprovalFlag
, :insertUserId
, :insertCreateDateTime
);
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //企業CD,社員CD
        if ($data['shoriMode'] === 'insert') {
            //登録
            $stmt->bindIntValue('sourceKigyoCode', $data['kigyo']);
            $stmt->bindIntValue('kigyoCode', $data['kigyo']);
            $stmt->bindIntValue('sourceShainCode', $data['masterMaxShainCode']);
            $stmt->bindIntValue('shainCode', $data['masterMaxShainCode']);
        } else {
            //更新
            $stmt->bindIntValue('sourceKigyoCode', $data['argument_kigyoCode']);
            $stmt->bindIntValue('kigyoCode', $data['argument_kigyoCode']);
            $stmt->bindIntValue('sourceShainCode', $data['argument_shainCode']);
            $stmt->bindIntValue('shainCode', $data['argument_shainCode']);
        }
        //店舗承認フラグ
        $stmt->bindIntValue('updateTenpoApprovalFlag', $data['kintaiShinseiApproval']);
        $stmt->bindIntValue('insertTenpoApprovalFlag', $data['kintaiShinseiApproval']);
        //ﾕｰｻﾞID
        $stmt->bindStrValue('updateUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('insertUserId', $this->getAspitSession()->logonUserId());
        //更新日付
        $stmt->bindStrValue('updateCreateDateTime', $createDateTime);
        $stmt->bindStrValue('insertCreateDateTime', $createDateTime);

        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }


    /**
     * [M_社員]の更新処理。
     *
     * @param array  $data           更新データ
     * @param string $createDateTime システム日付
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function updateShainMaster(array $data, string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE M_社員 SET
社員区分 = :employeeKubun
, 氏名 = :employeeName
, ｶﾅ氏名 = :employeeKanaName
, 控除 = :koujo
, 応援区分 = :ouenPropriety
, ｼﾌﾄ用ﾗﾝｸ = :shiftRank
, 出退勤管理区分 = :workStartKanriKubun
, ﾒｰﾙｱﾄﾞﾚｽ = :emailAddress
, 入社年月日 = :hireDate
, 退社年月日 = :retireeDate
, 新店舗開始日 = :newTenpoStartDate
, 店舗CD = :tenpo
, 部署CD = :busho
, 新店舗CD = :newTenpo
, 新部署CD = :newBusho
, 給与区分 = :salaryKubun
, 新単価開始日 = :newTankaStartDate
, 日給 = :salaryOfDay
, 基本単価 = :baseTanka
, 単価1 = :tanka1
, 単価2 = :tanka2
, 単価3 = :tanka3
, 単価4 = :tanka4
, 単価UP適用区分 = :tankaUpKubun
, 新日給 = :newSalaryOfDay
, 新基本単価 = :newBaseTanka
, 新単価1 = :newTanka1
, 新単価2 = :newTanka2
, 新単価3 = :newTanka3
, 新単価4 = :newTanka4
, 新単価UP適用区分 = :newTankaUpKubun
, 交通費区分 = :trafficCostSupplyKubun
, 交通費 = :trafficCost
, 出勤区分0 = :workStartKubun_0
, 出勤時間開始0 = :workStartTime_0
, 出勤時間終了0 = :workEndTime_0
, 出勤区分1 = :workStartKubun_1
, 出勤時間開始1 = :workStartTime_1
, 出勤時間終了1 = :workEndTime_1
, 出勤区分2 = :workStartKubun_2
, 出勤時間開始2 = :workStartTime_2
, 出勤時間終了2 = :workEndTime_2
, 出勤区分3 = :workStartKubun_3
, 出勤時間開始3 = :workStartTime_3
, 出勤時間終了3 = :workEndTime_3
, 出勤区分4 = :workStartKubun_4
, 出勤時間開始4 = :workStartTime_4
, 出勤時間終了4 = :workEndTime_4
, 出勤区分5 = :workStartKubun_5
, 出勤時間開始5 = :workStartTime_5
, 出勤時間終了5 = :workEndTime_5
, 出勤区分6 = :workStartKubun_6
, 出勤時間開始6 = :workStartTime_6
, 出勤時間終了6 = :workEndTime_6
, 出勤区分7 = :workStartKubun_7
, 出勤時間開始7 = :workStartTime_7
, 出勤時間終了7 = :workEndTime_7
, 基本開始時間0 = :baseStartTime_0
, 基本終了時間0 = :baseEndTime_0
, 基本勤務時間0 = :overtime_0
, 基本開始時間1 = :baseStartTime_1
, 基本終了時間1 = :baseEndTime_1
, 基本勤務時間1 = :overtime_1
, 基本開始時間2 = :baseStartTime_2
, 基本終了時間2 = :baseEndTime_2
, 基本勤務時間2 = :overtime_2
, 基本開始時間3 = :baseStartTime_3
, 基本終了時間3 = :baseEndTime_3
, 基本勤務時間3 = :overtime_3
, 基本開始時間4 = :baseStartTime_4
, 基本終了時間4 = :baseEndTime_4
, 基本勤務時間4 = :overtime_4
, 基本開始時間5 = :baseStartTime_5
, 基本終了時間5 = :baseEndTime_5
, 基本勤務時間5 = :overtime_5
, 基本開始時間6 = :baseStartTime_6
, 基本終了時間6 = :baseEndTime_6
, 基本勤務時間6 = :overtime_6
, 基本開始時間7 = :baseStartTime_7
, 基本終了時間7 = :baseEndTime_7
, 基本勤務時間7 = :overtime_7
, 休憩開始時間0 = :rest1StartTime_0
, 休憩終了時間0 = :rest1EndTime_0
, 休憩開始時間1 = :rest1StartTime_1
, 休憩終了時間1 = :rest1EndTime_1
, 休憩開始時間2 = :rest1StartTime_2
, 休憩終了時間2 = :rest1EndTime_2
, 休憩開始時間3 = :rest1StartTime_3
, 休憩終了時間3 = :rest1EndTime_3
, 休憩開始時間4 = :rest1StartTime_4
, 休憩終了時間4 = :rest1EndTime_4
, 休憩開始時間5 = :rest1StartTime_5
, 休憩終了時間5 = :rest1EndTime_5
, 休憩開始時間6 = :rest1StartTime_6
, 休憩終了時間6 = :rest1EndTime_6
, 休憩開始時間7 = :rest1StartTime_7
, 休憩終了時間7 = :rest1EndTime_7
, 管理区分 = :kanriKubun1
, 月給 = :salaryOfMonth
, 新月給 = :newSalaryOfMonth
, 備考 = :remarks
, 管理区分2 = :kanriKubun2
, 管理区分3 = :kanriKubun3
, 評価 = :evaluation
, 交通費上限 = :maxTrafficCost
, 出勤ｼﾌﾄﾊﾟﾀｰﾝCD0 = :hidShiftPattern_0
, 出勤ｼﾌﾄﾊﾟﾀｰﾝCD1 = :hidShiftPattern_1
, 出勤ｼﾌﾄﾊﾟﾀｰﾝCD2 = :hidShiftPattern_2
, 出勤ｼﾌﾄﾊﾟﾀｰﾝCD3 = :hidShiftPattern_3
, 出勤ｼﾌﾄﾊﾟﾀｰﾝCD4 = :hidShiftPattern_4
, 出勤ｼﾌﾄﾊﾟﾀｰﾝCD5 = :hidShiftPattern_5
, 出勤ｼﾌﾄﾊﾟﾀｰﾝCD6 = :hidShiftPattern_6
, 出勤ｼﾌﾄﾊﾟﾀｰﾝCD7 = :hidShiftPattern_7
, 休憩開始時間0_2 = :rest2StartTime_0
, 休憩終了時間0_2 = :rest2EndTime_0
, 休憩開始時間0_3 = :rest3StartTime_0
, 休憩終了時間0_3 = :rest3EndTime_0
, 休憩開始時間1_2 = :rest2StartTime_1
, 休憩終了時間1_2 = :rest2EndTime_1
, 休憩開始時間1_3 = :rest3StartTime_1
, 休憩終了時間1_3 = :rest3EndTime_1
, 休憩開始時間2_2 = :rest2StartTime_2
, 休憩終了時間2_2 = :rest2EndTime_2
, 休憩開始時間2_3 = :rest3StartTime_2
, 休憩終了時間2_3 = :rest3EndTime_2
, 休憩開始時間3_2 = :rest2StartTime_3
, 休憩終了時間3_2 = :rest2EndTime_3
, 休憩開始時間3_3 = :rest3StartTime_3
, 休憩終了時間3_3 = :rest3EndTime_3
, 休憩開始時間4_2 = :rest2StartTime_4
, 休憩終了時間4_2 = :rest2EndTime_4
, 休憩開始時間4_3 = :rest3StartTime_4
, 休憩終了時間4_3 = :rest3EndTime_4
, 休憩開始時間5_2 = :rest2StartTime_5
, 休憩終了時間5_2 = :rest2EndTime_5
, 休憩開始時間5_3 = :rest3StartTime_5
, 休憩終了時間5_3 = :rest3EndTime_5
, 休憩開始時間6_2 = :rest2StartTime_6
, 休憩終了時間6_2 = :rest2EndTime_6
, 休憩開始時間6_3 = :rest3StartTime_6
, 休憩終了時間6_3 = :rest3EndTime_6
, 休憩開始時間7_2 = :rest2StartTime_7
, 休憩終了時間7_2 = :rest2EndTime_7
, 休憩開始時間7_3 = :rest3StartTime_7
, 休憩終了時間7_3 = :rest3EndTime_7
, 労働時間警告管理設定CD = :workWarningKanriSettings
, 人件費警告金額_万円 = :warningPersonalCost
, パスポート有効期間開始 = :passportDateFrom
, パスポート有効期間終了 = :passportDateTo
, ビザ有効期間開始 = :visaDateFrom
, ビザ有効期間終了 = :visaDateTo
, 在留有効期間開始 = :stayDateFrom
, 在留有効期間終了 = :stayDateTo
, 新交通費開始日 = :newTrafficCostStartDate
, 新交通費 = :newTrafficCost
, 変動単価対象外金額 = :changeTankaExcludedMoney
, 定額残業金額 = :fixedOvertimeWorkMoney
, 定額残業時間 = :fixedOvertimeWork
, 手当1金額 = :teate1
, 手当2金額 = :teate2
, 手当3金額 = :teate3
, 手当4金額 = :teate4
, 手当5金額 = :teate5
, 控除1金額 = :koujo1
, 控除2金額 = :koujo2
, 控除3金額 = :koujo3
, 控除4金額 = :koujo4
, 控除5金額 = :koujo5
, 交通費適用区分 = :trafficCostKubun
, 通勤距離 = :myCarDistance
, 研修単価区分 = :trainingTankaKubun
, 研修時給 = :trainingSalaryOfHour
, 研修日給 = :trainingSalaryOfDay
, 所定時間 = :fixedTimeSettings
, 変形労働ﾊﾟﾀｰﾝCD = :changeWorkPattern
, ﾕｰｻﾞID = :userId
, 更新日付 = :createDateTime
SQL;
        if ($data['timeRecorderPW'] === '1') {
            //削除チェック有の場合
            $sql .= " , ﾀｲﾑﾚｺｰﾀﾞｰﾊﾟｽﾜｰﾄﾞ = ''";
        }
        if ($data['inputPersonalInfo'] === '1') {
            //個人情報入力可能な場合
            $sql .= ' , 性別 = :gender';
            $sql .= ' , 既婚情報 = :marriedInfo';
            $sql .= ' , 生年月日 = :birthday';
            $sql .= ' , 郵便番号 = :postalCode';
            $sql .= ' , 住所1 = :address1';
            $sql .= ' , 住所2 = :address2';
            $sql .= ' , 電話番号 = :phoneNumber';
            $sql .= ' , 携帯電話番号 = :cellphoneNumber';
        }
        if ($data['trainingBaseInfoExist'] === '1') {
            //研修者情報が存在する場合
            //研修者区分
            $sql .= ' , 研修者区分 = :traineeKubun';
            //研修完了日
            $sql .= ' , 研修完了日 = :trainingCompletionDate';
            //研修者区分：研修者である
            //研修期間設定区分
            $sql .= ' , 研修期間設定区分 = :trainingPeriodSettings';
            //研修期間区分
            $sql .= ' , 研修期間区分 = :trainingPeriodKubun';
            //研修在籍期間月日区分
            $sql .= ' , 研修在籍期間月日区分 = :enrollmentKubun';
            //研修期間
            $sql .= ' , 研修期間 = :trainingPeriod';
        }
        //表示用社員CD
        if ($data['employeeCode'] !== NULL && $data['employeeCode'] !== '') {
            $sql .= ' , 表示用社員CD = :displayShainCode';
        }
        $sql .= ' WHERE M_社員.企業CD = :kigyoCode';
        $sql .= ' AND M_社員.社員CD = :shainCode';

        //ステートメントを作成する
        $stmt = $this->createShainDataStatement($sql, $data, $createDateTime);
        //企業CD
        $stmt->bindIntValue('kigyoCode', $data['argument_kigyoCode']);
        //社員CD
        $stmt->bindIntValue('shainCode', $data['argument_shainCode']);

        //UPDATE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [M_APPパスワード]の削除処理。
     *
     * @param array $data 更新データ
     * @return int
     * @throws AspitException DBエラー発生時
     * @noinspection PhpUnusedParameterInspection
     */
    public function deleteAppPasswordMaster(array $data): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM M_APPパスワード
WHERE M_APPパスワード.企業CD = :kigyoCode
AND M_APPパスワード.社員CD = :shainCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //企業CD
        $stmt->bindIntValue('kigyoCode', $data['argument_kigyoCode']);
        //社員CD
        $stmt->bindIntValue('shainCode', $data['argument_shainCode']);

        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [Z_APPログオン情報]の削除処理。
     *
     * @param array $data 更新データ
     * @return int
     * @throws AspitException DBエラー発生時
     * @noinspection PhpUnusedParameterInspection
     */
    public function deleteZAppLogonInformation(array $data): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM Z_APPログオン情報
WHERE Z_APPログオン情報.企業CD = :kigyoCode
AND Z_APPログオン情報.社員CD = :shainCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //企業CD
        $stmt->bindIntValue('kigyoCode', $data['argument_kigyoCode']);
        //社員CD
        $stmt->bindIntValue('shainCode', $data['argument_shainCode']);

        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * 社員データのステートメントを作成する
     *
     * @param string $sql            SQL文
     * @param array  $data           (登録 or 更新)データ
     * @param string $createDateTime システム日付
     * @return AspitStatement
     * @throws AspitDatabaseException
     */
    private function createShainDataStatement(string $sql, array $data, string $createDateTime): AspitStatement
    {
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //社員区分
        $stmt->bindIntValue('employeeKubun', $data['employeeKubun']);
        //氏名
        $stmt->bindStrValue('employeeName', $data['employeeName']);
        //ｶﾅ氏名
        $stmt->bindStrValue('employeeKanaName', $data['employeeKanaName']);
        //控除
        $stmt->bindIntValue('koujo', $data['koujo']);
        //応援区分
        $stmt->bindIntValue('ouenPropriety', $data['ouenPropriety']);
        //ｼﾌﾄ用ﾗﾝｸ
        $stmt->bindIntValue('shiftRank', $data['shiftRank']);
        //出退勤管理区分
        $stmt->bindIntValue('workStartKanriKubun', $data['workStartKanriKubun']);
        //ﾒｰﾙｱﾄﾞﾚｽ
        $stmt->bindStrValue('emailAddress', $data['emailAddress']);
        //入社年月日
        $stmt->bindStrValue('hireDate', $data['hireDate']);
        //退社年月日
        $stmt->bindStrValue('retireeDate', $data['retireeDate']);
        //新店舗開始日
        $stmt->bindStrValue('newTenpoStartDate', $data['newTenpoStartDate']);
        //店舗CD
        $stmt->bindIntValue('tenpo', $data['tenpo']);
        //部署CD
        $stmt->bindIntValue('busho', $data['busho']);
        //新店舗CD
        $stmt->bindIntValue('newTenpo', $data['newTenpo']);
        //新部署CD
        $stmt->bindIntValue('newBusho', $data['newBusho']);
        //給与区分
        $stmt->bindIntValue('salaryKubun', $data['salaryKubun']);
        //新単価開始日
        $stmt->bindStrValue('newTankaStartDate', $data['newTankaStartDate']);
        //日給
        $stmt->bindIntValue('salaryOfDay', $data['salaryOfDay']);
        //基本単価
        $stmt->bindIntValue('baseTanka', $data['baseTanka']);
        for ($i = 1; $i <= 4; $i++) {
            //単価1～単価4
            $stmt->bindIntValue('tanka' . $i, $data['tanka' . $i]);
            //新単価1～新単価4
            $stmt->bindIntValue('newTanka' . $i, $data['newTanka' . $i]);
        }
        //単価UP適用区分
        $stmt->bindIntValue('tankaUpKubun', $data['tankaUpKubun']);
        //新日給
        $stmt->bindIntValue('newSalaryOfDay', $data['newSalaryOfDay']);
        //新基本単価
        $stmt->bindIntValue('newBaseTanka', $data['newBaseTanka']);
        //新単価UP適用区分
        $stmt->bindIntValue('newTankaUpKubun', $data['newTankaUpKubun']);
        //交通費区分
        $stmt->bindIntValue('trafficCostSupplyKubun', $data['trafficCostSupplyKubun']);
        for ($i = 0; $i <= 7; $i++) {
            //出勤区分0～7/出勤時間開始0～7/出勤時間終了0～7
            $stmt->bindIntValue('workStartKubun_' . $i, $data['workStartKubun_' . $i]);
            $stmt->bindStrValue('workStartTime_' . $i, $data['workStartTime_' . $i]);
            $stmt->bindStrValue('workEndTime_' . $i, $data['workEndTime_' . $i]);
            //基本開始時間0～7/基本終了時間0～7/基本勤務時間0～7
            $stmt->bindStrValue('baseStartTime_' . $i, $data['baseStartTime_' . $i]);
            $stmt->bindStrValue('baseEndTime_' . $i, $data['baseEndTime_' . $i]);
            $stmt->bindDecValue('overtime_' . $i, $data['overtime_' . $i]);
            //休憩開始時間0～7/休憩終了時間0～7
            $stmt->bindStrValue('rest1StartTime_' . $i, $data['rest1StartTime_' . $i]);
            $stmt->bindStrValue('rest1EndTime_' . $i, $data['rest1EndTime_' . $i]);
            //休憩開始時間0_2～7_2/休憩終了時間0_2～7_2
            $stmt->bindStrValue('rest2StartTime_' . $i, $data['rest2StartTime_' . $i]);
            $stmt->bindStrValue('rest2EndTime_' . $i, $data['rest2EndTime_' . $i]);
            //休憩開始時間0_3～7_3/休憩終了時間0_3～7_3
            $stmt->bindStrValue('rest3StartTime_' . $i, $data['rest3StartTime_' . $i]);
            $stmt->bindStrValue('rest3EndTime_' . $i, $data['rest3EndTime_' . $i]);
            //出勤ｼﾌﾄﾊﾟﾀｰﾝCD0～7
            $stmt->bindIntValue('hidShiftPattern_' . $i, $data['hidShiftPattern_' . $i]);
        }
        //管理区分
        $stmt->bindIntValue('kanriKubun1', $data['kanriKubun1']);
        //月給
        $stmt->bindIntValue('salaryOfMonth', $data['salaryOfMonth']);
        //新月給
        $stmt->bindIntValue('newSalaryOfMonth', $data['newSalaryOfMonth']);
        //備考
        $stmt->bindStrValue('remarks', $data['remarks']);
        //管理区分2
        $stmt->bindIntValue('kanriKubun2', $data['kanriKubun2']);
        //管理区分3
        $stmt->bindIntValue('kanriKubun3', $data['kanriKubun3']);
        //評価
        $stmt->bindStrValue('evaluation', $data['evaluation']);
        //交通費上限
        $stmt->bindIntValue('maxTrafficCost', $data['maxTrafficCost']);
        //労働時間警告管理設定CD
        $stmt->bindIntValue('workWarningKanriSettings', $data['workWarningKanriSettings']);
        //人件費警告金額_万円
        $stmt->bindIntValue('warningPersonalCost', $data['warningPersonalCost'] === '' ? '0' : $data['warningPersonalCost']);
        //パスポート有効期間開始
        $stmt->bindStrValue('passportDateFrom', $data['passportDateFrom']);
        //パスポート有効期間終了
        $stmt->bindStrValue('passportDateTo', $data['passportDateTo']);
        //ビザ有効期間開始
        $stmt->bindStrValue('visaDateFrom', $data['visaDateFrom']);
        //ビザ有効期間終了
        $stmt->bindStrValue('visaDateTo', $data['visaDateTo']);
        //在留有効期間開始
        $stmt->bindStrValue('stayDateFrom', $data['stayDateFrom']);
        //在留有効期間終了
        $stmt->bindStrValue('stayDateTo', $data['stayDateTo']);
        //新交通費開始日
        $stmt->bindStrValue('newTrafficCostStartDate', $data['newTrafficCostStartDate']);
        //新交通費
        $stmt->bindIntValue('newTrafficCost', $data['newTrafficCost']);
        for ($i = 1; $i <= 5; $i++) {
            //手当1金額～手当5金額
            $stmt->bindIntValue('teate' . $i, $data['teate' . $i]);
            //控除1金額～控除5金額
            $stmt->bindIntValue('koujo' . $i, $data['koujo' . $i]);
        }
        //交通費適用区分
        $stmt->bindIntValue('trafficCostKubun', $data['trafficCostKubun']);
        //研修単価区分
        $stmt->bindIntValue('trainingTankaKubun', $data['trainingTankaKubun']);
        //研修時給
        $stmt->bindIntValue('trainingSalaryOfHour', $data['trainingSalaryOfHour']);
        //研修日給
        $stmt->bindIntValue('trainingSalaryOfDay', $data['trainingSalaryOfDay']);
        //所定時間
        $stmt->bindDecValue('fixedTimeSettings', $data['fixedTimeSettings']);
        //変動単価対象外金額
        $stmt->bindIntValue('changeTankaExcludedMoney', $data['changeTankaExcludedMoney']);
        //定額残業金額
        $stmt->bindIntValue('fixedOvertimeWorkMoney', $data['fixedOvertimeWorkMoney']);
        //定額残業時間
        $stmt->bindDecValue('fixedOvertimeWork', $data['fixedOvertimeWork']);
        //通勤距離
        $stmt->bindDecValue('myCarDistance', $data['myCarDistance']);
        //交通費
        $stmt->bindIntValue('trafficCost', $data['trafficCost']);
        //ﾕｰｻﾞID
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        //更新日付
        $stmt->bindStrValue('createDateTime', $createDateTime);

        if ($data['inputPersonalInfo'] === '1') {
            //個人情報入力可能な場合
            //性別
            $stmt->bindIntValue('gender', $data['gender']);
            //既婚情報
            $stmt->bindIntValue('marriedInfo', $data['marriedInfo']);
            //生年月日
            $stmt->bindStrValue('birthday', $data['birthday']);
            //郵便番号
            $stmt->bindStrValue('postalCode', $data['postalCode']);
            //住所1
            $stmt->bindStrValue('address1', $data['address1']);
            //住所2
            $stmt->bindStrValue('address2', $data['address2']);
            //電話番号
            $stmt->bindStrValue('phoneNumber', $data['phoneNumber']);
            //携帯電話番号
            $stmt->bindStrValue('cellphoneNumber', $data['cellphoneNumber']);
        }
        if ($data['trainingBaseInfoExist'] === '1') {
            //研修者区分
            $stmt->bindIntValue('traineeKubun', $data['traineeKubun']);
            //研修完了日
            $stmt->bindStrValue('trainingCompletionDate', $data['trainingCompletionDate']);
            //研修者区分：研修者である
            //研修期間設定区分
            $stmt->bindIntValue('trainingPeriodSettings', $data['trainingPeriodSettings']);
            //研修期間区分
            $stmt->bindIntValue('trainingPeriodKubun', $data['trainingPeriodKubun']);
            //研修在籍期間月日区分
            $stmt->bindIntValue('enrollmentKubun', $data['enrollmentKubun']);
            //研修期間
            $stmt->bindIntValue('trainingPeriod', $data['trainingPeriod']);
        }
        //表示用社員CD
        if ($data['employeeCode'] !== NULL && $data['employeeCode'] !== '') {
            $stmt->bindIntValue('displayShainCode', $data['employeeCode']);
        }
        //変形労働ﾊﾟﾀｰﾝCD
        $stmt->bindIntValue('changeWorkPattern', $data['changeWorkPattern']);

        return $stmt;
    }

    /**
     * [M_勤怠基本].[ｼﾌﾄ使用区分]を取得する
     *
     * @return string ｼﾌﾄ使用区分
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException データ無し時
     */
    public function selectShiftUseKubun(): string
    {
        $sql = <<<SQL
SELECT
  M_勤怠基本.ｼﾌﾄ使用区分
FROM M_勤怠基本 WITH(NOLOCK)
WHERE M_勤怠基本.企業CD = :kigyoCode
SQL;

        //TODO: シフト実装まで

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        return $stmt->selectFirstData();
    }

    /**
     * [B_期間別有休残F]取得処理
     *
     * @param string $kigyoCode 企業CD
     * @param string $shainCode 社員CD
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException
     */
    public function selectPaidHolidayByPeriod(string $kigyoCode, string $shainCode): array
    {
        $sql = <<<SQL
SELECT TOP 1
  lTRIM(STR(有休.今期付与日数, 4, 1)) AS 今期付与日数
  , lTRIM(STR(有休.今期繰越日数, 4, 1)) AS 今期繰越日数
  , lTRIM(STR(CASE WHEN 有休.今回付与回数 < 1 THEN 0 ELSE 有休.現在有休残日数 - 有休.今期付与日数 END + ISNULL(消化集計.消化日, 0), 4, 1)) AS 失効日数
  , lTRIM(STR(有休.現在有休残日数, 4, 1)) AS 現在有休残日数
  , lTRIM(STR(有休.現在有休残日数 - (CASE WHEN 有休.今回付与回数 < 1 THEN 0 ELSE 有休.現在有休残日数 - 有休.今期付与日数 END + ISNULL(消化集計.消化日, 0)), 4, 1)) 前期からの繰越日数
  , 有休.今回付与回数
  , 有休.開始日
  , 有休.更新日付
FROM B_期間別有休残F AS 有休 WITH(NOLOCK)
LEFT JOIN (SELECT 企業CD, 社員CD, SUM(CASE WHEN 付与区分 IN (1, 3) THEN -1 * 消化日 ELSE 消化日 END) AS 消化日
              FROM B_日別有休消化F AS 消化 WITH(NOLOCK)
             WHERE 消化.企業CD = :kigyoCode1
               AND 消化.社員CD = :shainCode1
               AND 消化.年月日 >= :nengappi
             GROUP BY 企業CD, 社員CD
 ) AS 消化集計
   ON 消化集計.企業CD = 有休.企業CD
  AND 消化集計.社員CD = 有休.社員CD
WHERE 有休.企業CD = :kigyoCode2
  AND 有休.社員CD = :shainCode2
ORDER BY 開始日 DESC
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode2', $kigyoCode);
        $stmt->bindIntValue('shainCode1', $shainCode);
        $stmt->bindIntValue('shainCode2', $shainCode);
        $stmt->bindStrValue('nengappi', date_create_immutable()->format(DateTimeUtility::DATE));
        return $stmt->selectFirstRow();
    }

    /**
     * [M_有休管理ﾊﾟﾀｰﾝ設定]取得処理
     *
     * @param string $kigyoCode  企業CD
     * @param string $tenpoCode  店舗CD
     * @param string $shainKubun 社員区分
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPaidHolidayPatternList(string $kigyoCode, string $tenpoCode, string $shainKubun): array
    {
        $sql = <<<SQL
SELECT
  有給ﾊﾟﾀｰﾝCD
  , 有給ﾊﾟﾀｰﾝ名称
FROM M_店舗 WITH(NOLOCK)
  LEFT JOIN M_企業修正 WITH(NOLOCK)
    ON M_企業修正.企業CD = M_店舗.FCｵｰﾅｰ企業CD
    AND M_企業修正.ＦＣ店舗設定 = 1
  INNER JOIN M_有休管理ﾊﾟﾀｰﾝ設定 WITH(NOLOCK)
    ON M_有休管理ﾊﾟﾀｰﾝ設定.企業CD = ISNULL(M_企業修正.企業CD, M_店舗.企業CD)
WHERE
  M_店舗.企業CD = :kigyoCode
  AND M_店舗.店舗CD = :tenpoCode
  AND M_有休管理ﾊﾟﾀｰﾝ設定.企業設定区分 IN (1, :kigyoSettingKubun)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        if ($shainKubun === ShainMaster::SHAIN_KUBUN_SHAIN) {
            //企業設定区分：企業設定(社員)
            $kigyoSettingKubun = Tmf611Controller::KIGYO_SETTING_KUBUN_SHAIN;
        } else {
            //企業設定区分：企業設定(PA)
            $kigyoSettingKubun = Tmf611Controller::KIGYO_SETTING_KUBUN_PA;
        }
        $stmt->bindIntValue('kigyoSettingKubun', $kigyoSettingKubun);
        return $stmt->selectKeyValueData();
    }

    /**
     * 有休データ削除処理。
     *
     * @param array $deleteData
     * @return void
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deletePaidHolidayData(array $deleteData)
    {
        //[B_期間別有休残F]削除処理
        $this->logger->debug('Tmf611Dao->deletePaidHolidayByPeriod：[B_期間別有休残F]削除処理');
        $this->deletePaidHolidayByPeriod($deleteData['kigyoCode'], $deleteData['shainCode']);
        //[B_日別有休消化F]削除処理
        $this->logger->debug('Tmf611Dao->deleteUsePaidHolidayByDay：[B_日別有休消化F]削除処理');
        $this->deleteUsePaidHolidayByDay($deleteData['kigyoCode'], $deleteData['shainCode']);
        //[M_社員].[有休ﾊﾟﾀｰﾝCD]更新処理
        $deleteData['paidHolidayPattern'] = '0';
        $this->logger->debug('Tmf611Dao->updatePaidHolidayPatternCode：[M_社員].[有休ﾊﾟﾀｰﾝCD]更新処理');
        $this->updatePaidHolidayPatternCode($deleteData);
    }

    /**
     * [B_期間別有休残F]レコード削除処理。
     *
     * @param string $kigyoCode 企業CD
     * @param string $shainCode 社員CD
     * @return void
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deletePaidHolidayByPeriod(string $kigyoCode, string $shainCode): void
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[B_期間別有休残F]
WHERE [dbo].[B_期間別有休残F].[企業CD] = :kigyoCode
AND [dbo].[B_期間別有休残F].[社員CD] = :shainCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode', $shainCode);
        //DELETE実行
        $stmt->executeSql();
    }

    /**
     * [B_日別有休消化F]レコード削除処理。
     *
     * @param string $kigyoCode 企業CD
     * @param string $shainCode 社員CD
     * @return void
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteUsePaidHolidayByDay(string $kigyoCode, string $shainCode): void
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[B_日別有休消化F]
WHERE [dbo].[B_日別有休消化F].[企業CD] = :kigyoCode
AND [dbo].[B_日別有休消化F].[社員CD] = :shainCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode', $shainCode);
        //DELETE実行
        $stmt->executeSql();
    }

    /**
     * 有休データ更新処理。
     *
     * @param array $updateData
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException 登録済みの変換区分の場合はエラー
     */
    public function updatePaidHolidayData(array $updateData)
    {
        if ($updateData['paidHolidayKanriStartFlag']) {
            //「運用開始時」の場合
            if ($updateData['automaticAddFlag']) {
                //「自動付与する」の場合
                //[M_社員].[有休ﾊﾟﾀｰﾝCD]更新処理
                $this->logger->debug('Tmf611Dao->updatePaidHolidayPatternCode：[M_社員].[有休ﾊﾟﾀｰﾝCD]更新処理');
                $this->updatePaidHolidayPatternCode($updateData);
            }
            //[B_期間別有休残F]登録処理
            $this->logger->debug('Tmf611Dao->insertPaidHolidayByPeriod：[B_期間別有休残F]登録処理');
            $this->insertPaidHolidayByPeriod($updateData);
            $updateData['useDayCount'] = bcsub(bcadd($updateData['paidHolidayAddDayCount'], $updateData['paidHolidayTransferDayCount'], 1), $updateData['paidHolidayHaveDayCount'], 1);
            if ($updateData['useDayCount'] !== '0.0') {
                //消化日が0以外の場合
                $updateData['createDateTime'] = $updateData['paidHolidayStartDate'];
                $updateData['addKubun'] = Tmf611Controller::ADD_KUBUN_START_MODIFY;
                //[B_日別有休消化F]登録処理
                $this->logger->debug('Tmf611Dao->insertUsePaidHolidayByDay：[B_日別有休消化F]登録処理');
                $this->insertUsePaidHolidayByDay($updateData);
            }
        } else {
            try {
                //「運用開始後」の場合
                $this->logger->debug('Tmf611Dao->selectMaxPaidHolidayStartDateData：MAX開始日の取得処理');
                $maxPaidHolidayStartDateData = $this->selectMaxPaidHolidayStartDateData($updateData);
            } catch (AspitNoRecordException $e) {
                //他ユーザー削除チェック
                throw new AspitException($this->getMessage(CODE_UPDATED), CODE_UPDATED);
            }
            //他ユーザー更新チェック
            if ($updateData['hidUpdateDate'] < $maxPaidHolidayStartDateData['更新日付']) {
                throw new AspitException($this->getMessage(CODE_UPDATED), CODE_UPDATED);
            }
            switch ($updateData['paidHolidayKanriMode']) {
                case Tmf611Controller::PAID_HOLIDAY_KANRI_MODE_ADD:
                    //「有休の付与」の場合
                    $updateData['paidHolidayAddDate'] = $updateData['paidHolidayAddDate_Y'] . '/' . $updateData['paidHolidayAddDate_M'] . '/' . $updateData['paidHolidayAddDate_D'];
                    //入力付与年月日が最大値かチェック
                    if ($updateData['paidHolidayAddDate'] <= $maxPaidHolidayStartDateData['開始日']) {
                        throw new AspitException('開始日に' . date_create_immutable($maxPaidHolidayStartDateData['開始日'])->format(DateTimeUtility::DATE_JP) . 'より後の日付を入力してください。');
                    } else {
                        //[B_期間別有休残F].[終了日]更新処理
                        $this->logger->debug('Tmf611Dao->updatePaidHolidayEndDate：[B_期間別有休残F].[終了日]更新処理');
                        $this->updatePaidHolidayEndDate($updateData);
                        //「付与年月日」以降、既に入力済みの[B_日別有休消化F].[消化日]合計を取得
                        try {
                            $this->logger->debug('Tmf611Dao->selectUseDayCount：[B_日別有休消化F].[消化日]取得処理');
                            $updateData['useDayCount'] = $this->selectUseDayCount($updateData);
                        } catch (AspitNoRecordException $e) {
                            $updateData['useDayCount'] = '0';
                        }
                        //[B_期間別有休残F]登録処理
                        $this->logger->debug('Tmf611Dao->insertPaidHolidayByPeriod：[B_期間別有休残F]登録処理');
                        $this->insertPaidHolidayByPeriod($updateData);
                    }
                    break;
                case Tmf611Controller::PAID_HOLIDAY_KANRI_MODE_MODIFY:
                    //「残日数調整」の場合
                    $updateData['createDateTime'] = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                    $updateData['addKubun'] = Tmf611Controller::ADD_KUBUN_MODIFY;
                    $this->logger->debug('Tmf611Dao->selectUseDayCountByAddKubun：[B_日別有休消化F].[消化日]取得処理');
                    $lastUseDayCount = $this->selectUseDayCountByAddKubun($updateData);
                    //[B_日別有休消化F]削除
                    $this->logger->debug('Tmf611Dao->deleteUsePaidHolidayByDayByAddKubun：[B_日別有休消化F]削除処理');
                    $this->deleteUsePaidHolidayByDayByAddKubun($updateData);
                    $updateData['useDayCount'] = bcsub(bcadd($lastUseDayCount, $updateData['paidHolidayHaveDayCount'], 1), $updateData['paidHolidayHaveDayCountNow'], 1);
                    if ($updateData['useDayCount'] !== '0.0') {
                        //消化日が0以外の場合
                        //[B_日別有休消化F]登録処理
                        $this->logger->debug('Tmf611Dao->insertUsePaidHolidayByDay：[B_日別有休消化F]登録処理');
                        $this->insertUsePaidHolidayByDay($updateData);
                    }
                    //[B_期間別有休残F]更新処理
                    $this->logger->debug('Tmf611Dao->updatePaidHolidayByPeriod：[B_期間別有休残F]更新処理');
                    $this->updatePaidHolidayByPeriod($updateData);
                    break;
                default:
                    if ($updateData['automaticAddFlag']) {
                        //「自動付与する」の場合
                        //[M_社員].[有休ﾊﾟﾀｰﾝCD]更新処理
                        $this->logger->debug('Tmf611Dao->updatePaidHolidayPatternCode：[M_社員].[有休ﾊﾟﾀｰﾝCD]更新処理');
                        $this->updatePaidHolidayPatternCode($updateData);
                    }
                    break;
            }
        }
        if (!$updateData['automaticAddFlag']) {
            //「自動付与しない」の場合
            //[M_社員].[有休ﾊﾟﾀｰﾝCD]更新処理
            $updateData['paidHolidayPattern'] = '0';
            $this->logger->debug('Tmf611Dao->updatePaidHolidayPatternCode：[M_社員].[有休ﾊﾟﾀｰﾝCD]更新処理');
            $this->updatePaidHolidayPatternCode($updateData);
        }
    }

    /**
     * [M_社員].[有休ﾊﾟﾀｰﾝCD]更新処理。
     *
     * @param array $updateData
     * @return void
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updatePaidHolidayPatternCode(array $updateData): void
    {
        //SQL構築
        $sql = <<<SQL
UPDATE M_社員 SET
有休ﾊﾟﾀｰﾝCD = :paidHolidayPattern
, ﾕｰｻﾞID = :userId
, 更新日付 = :createDateTime
WHERE
  企業CD = :kigyoCode
  AND 社員CD = :shainCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('paidHolidayPattern', $updateData['paidHolidayPattern']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('createDateTime', date_create_immutable()->format(DateTimeUtility::DATE_TIME));
        $stmt->bindIntValue('kigyoCode', $updateData['kigyoCode']);
        $stmt->bindIntValue('shainCode', $updateData['shainCode']);
        //UPDATE実行
        $stmt->executeSql();
    }

    /**
     * MAX開始日の取得処理。
     *
     * @param array $updateData
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException
     */
    private function selectMaxPaidHolidayStartDateData(array $updateData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1 *
FROM B_期間別有休残F WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
AND 社員CD = :shainCode
ORDER BY 開始日 DESC
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $updateData['kigyoCode']);
        $stmt->bindIntValue('shainCode', $updateData['shainCode']);
        return $stmt->selectFirstRow();
    }

    /**
     * [B_期間別有休残F].[終了日]更新処理。
     *
     * @param array $updateData
     * @return void
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updatePaidHolidayEndDate(array $updateData): void
    {
        //SQL構築
        $sql = <<<SQL
UPDATE B_期間別有休残F SET
終了日 = :paidHolidayEndDate
, ﾕｰｻﾞID = :userId
, 更新日付 = :createDateTime
WHERE
  企業CD = :kigyoCode
  AND 社員CD = :shainCode
  AND 開始日 = :paidHolidayStartDate
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('paidHolidayEndDate', date_create_immutable($updateData['paidHolidayAddDate'])->modify('-1 day')->format(DateTimeUtility::DATE));
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('createDateTime', date_create_immutable()->format(DateTimeUtility::DATE_TIME));
        $stmt->bindIntValue('kigyoCode', $updateData['kigyoCode']);
        $stmt->bindIntValue('shainCode', $updateData['shainCode']);
        $stmt->bindStrValue('paidHolidayStartDate', $updateData['hidPaidHolidayStartDate']);
        //UPDATE実行
        $stmt->executeSql();
    }

    /**
     * [B_日別有休消化F].[消化日]取得処理。
     *
     * @param array $updateData
     * @return string intValueの値
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws AspitNoRecordException レコードなし時。null時。このSQLでは発生しません。
     */
    private function selectUseDayCount(array $updateData): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  ISNULL(SUM(CASE WHEN 付与区分 IN (1, 3) THEN -1 * 消化日 ELSE 消化日 END), 0) AS 消化日
FROM B_日別有休消化F WITH(NOLOCK)
WHERE
  企業CD = :kigyoCode
  AND 社員CD = :shainCode
  AND 年月日 >= :nengappi
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $updateData['kigyoCode']);
        $stmt->bindIntValue('shainCode', $updateData['shainCode']);
        $stmt->bindStrValue('nengappi', $updateData['paidHolidayAddDate']);
        //単一項目取得
        return $stmt->selectFirstData();
    }

    /**
     * [B_期間別有休残F]登録処理。
     *
     * @param array $updateData
     * @return void
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertPaidHolidayByPeriod(array $updateData): void
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
INSERT INTO B_期間別有休残F (
企業CD
, 社員CD
, 開始日
, 終了日
, 今期付与日数
, 今期繰越日数
, 失効日数
, 現在有休残日数
, 今回付与回数
, ﾕｰｻﾞID
, 更新日付
) VALUES (
:kigyoCode
, :shainCode
, :paidHolidayStartDate
, '9999/99/99'
, :paidHolidayAddDayCount
, :paidHolidayTransferDayCount
, :loseDayCount
, :haveDayCount
, :paidHolidayAddCount
, :userId
, :createDateTime
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($updateData['paidHolidayKanriStartFlag']) {
            //「運用開始時」の場合
            //開始年月日
            $paidHolidayStartDate = $updateData['paidHolidayStartDate'];
            $loseDayCount = '0';
            if ($updateData['paidHolidayAddCount'] === '0' && $updateData['automaticAddFlag'] && $updateData['paidHolidayStartDate'] > date_create_immutable()->format(DateTimeUtility::DATE)) {
                //「付与前」かつ開始日が未来日(かつ「自動付与する」)の場合
                $paidHolidayAddCount = '-1';
            } else {
                $paidHolidayAddCount = $updateData['paidHolidayAddCount'];
            }
            if ($updateData['automaticAddFlag'] && $updateData['paidHolidayAddCount'] === '0') {
                //「自動付与する」かつ有休付与回数が「付与前」の場合
                $paidHolidayAddDayCount = '0';
                $paidHolidayTransferDayCount = '0';
                $haveDayCount = '0';
            } else {
                $paidHolidayAddDayCount = $updateData['paidHolidayAddDayCount'];
                $paidHolidayTransferDayCount = $updateData['paidHolidayTransferDayCount'];
                //有休残日数
                $haveDayCount = $updateData['paidHolidayHaveDayCount'];
            }
        } else {
            //「有休の付与」の場合
            //付与年月日
            $paidHolidayStartDate = $updateData['paidHolidayAddDate'];
            //付与前残日数 - 前期付与日数(※マイナスの場合、0)
            $loseDayCount = bcadd(bcsub($updateData['paidHolidayHaveDayCountBeforeAdd'], $updateData['paidHolidayAddDayCountPrev'], 1), $updateData['useDayCount'], 1);
            if ((float)$loseDayCount < 0) {
                $loseDayCount = '0';
            }
            //前回の有休付与回数 + 1
            $paidHolidayAddCount = bcadd($updateData['paidHolidayAddCountPrev'], '1', 1);
            $paidHolidayAddDayCount = $updateData['paidHolidayAddDayCount'];
            //前期からの繰越日数 + 「付与年月日」以降既に入力済みの[B_日別有休消化F].[消化日]合計
            $paidHolidayTransferDayCount = bcadd($updateData['paidHolidayTransferDayCount'], $updateData['useDayCount'], 1);
            //今期付与日数 + 前期からの繰越日数
            $haveDayCount = bcadd($updateData['paidHolidayAddDayCount'], $updateData['paidHolidayTransferDayCount'], 1);
        }
        $stmt->bindIntValue('kigyoCode', $updateData['kigyoCode']);
        $stmt->bindIntValue('shainCode', $updateData['shainCode']);
        $stmt->bindStrValue('paidHolidayStartDate', $paidHolidayStartDate);
        $stmt->bindDecValue('paidHolidayAddDayCount', $paidHolidayAddDayCount);
        $stmt->bindDecValue('paidHolidayTransferDayCount', $paidHolidayTransferDayCount);
        $stmt->bindDecValue('loseDayCount', $loseDayCount);
        $stmt->bindDecValue('haveDayCount', $haveDayCount);
        $stmt->bindIntValue('paidHolidayAddCount', $paidHolidayAddCount);
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindStrValue('createDateTime', date_create_immutable()->format(DateTimeUtility::DATE_TIME));
        //INSERT実行
        $stmt->executeSql();
    }

    /**
     * [B_日別有休消化F].[消化日]取得処理
     *
     * @param array $updateData
     * @return string レコードない場合'0.0'
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectUseDayCountByAddKubun(array $updateData): string
    {
        $sql = <<<SQL
SELECT 消化日
FROM B_日別有休消化F WITH(NOLOCK)
WHERE
  企業CD = :kigyoCode
  AND 社員CD = :shainCode
  AND 年月日 = :nengappi
  AND 付与区分 = :addKubun
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $updateData['kigyoCode']);
        $stmt->bindIntValue('shainCode', $updateData['shainCode']);
        $stmt->bindStrValue('nengappi', date_create_immutable($updateData['createDateTime'])->format(DateTimeUtility::DATE));
        $stmt->bindIntValue('addKubun', $updateData['addKubun']);
        //単一項目取得
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '0.0';
        }
    }

    /**
     * [B_日別有休消化F]レコード削除処理
     *
     * @param array $updateData
     * @return void
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteUsePaidHolidayByDayByAddKubun(array $updateData): void
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[B_日別有休消化F]
WHERE [dbo].[B_日別有休消化F].[企業CD] = :kigyoCode
AND [dbo].[B_日別有休消化F].[社員CD] = :shainCode
AND [dbo].[B_日別有休消化F].[年月日] = :nengappi
AND [dbo].[B_日別有休消化F].[付与区分] = :addKubun
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $updateData['kigyoCode']);
        $stmt->bindIntValue('shainCode', $updateData['shainCode']);
        $stmt->bindStrValue('nengappi', date_create_immutable($updateData['createDateTime'])->format(DateTimeUtility::DATE));
        $stmt->bindIntValue('addKubun', $updateData['addKubun']);
        //DELETE実行
        $stmt->executeSql();
    }

    /**
     * [B_日別有休消化F]登録処理。
     *
     * @param array $updateData
     * @return void
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertUsePaidHolidayByDay(array $updateData): void
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO B_日別有休消化F (
企業CD
, 社員CD
, 年月日
, 付与区分
, 消化日
, ﾕｰｻﾞID
, 更新日付
) VALUES (
:kigyoCode
, :shainCode
, :nengappi
, :addKubun
, :useDayCount
, :userId
, :createDateTime
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $updateData['kigyoCode']);
        $stmt->bindIntValue('shainCode', $updateData['shainCode']);
        $stmt->bindStrValue('nengappi', date_create_immutable($updateData['createDateTime'])->format(DateTimeUtility::DATE));
        $stmt->bindIntValue('addKubun', $updateData['addKubun']);
        //有休残日数 - 現在有休残日数
        $stmt->bindDecValue('useDayCount', $updateData['useDayCount']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('createDateTime', date_create_immutable()->format(DateTimeUtility::DATE_TIME));
        //INSERT実行
        $stmt->executeSql();
    }

    /**
     * [B_期間別有休残F]更新処理。
     *
     * @param array $updateData
     * @return void
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updatePaidHolidayByPeriod(array $updateData): void
    {
        //SQL構築
        $sql = <<<SQL
UPDATE B_期間別有休残F SET
現在有休残日数 = :paidHolidayHaveDayCount
, ﾕｰｻﾞID = :userId
, 更新日付 = :createDateTime
WHERE
  企業CD = :kigyoCode
  AND 社員CD = :shainCode
  AND 開始日 = :paidHolidayStartDate
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('paidHolidayHaveDayCount', $updateData['paidHolidayHaveDayCount']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('createDateTime', date_create_immutable()->format(DateTimeUtility::DATE_TIME));
        $stmt->bindIntValue('kigyoCode', $updateData['kigyoCode']);
        $stmt->bindIntValue('shainCode', $updateData['shainCode']);
        $stmt->bindStrValue('paidHolidayStartDate', $updateData['hidPaidHolidayStartDate']);

        //UPDATE実行
        $stmt->executeSql();
    }

    /**
     * 指定従業員の指定年度の開始日、終了日を取得する
     *
     * ※所定時間用のロジックを参考
     * ※Tmf611Dao->getFixedTimeFixedDayCountAdditionShain()
     *
     * @param string $kigyoCode 企業CD
     * @param string $shainCode 社員CD
     * @param string $nendo     年度
     * @return string[] 開始日、終了日
     * @throws AspitNoRecordException 従業員データ無し時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectNendoDateRange(string $kigyoCode, string $shainCode, string $nendo): array
    {
        //社員情報取得
        $shainData = $this->selectShainData($kigyoCode, $shainCode);
        //勤怠基本マスタ取得
        $kintaiBaseMasterData = $this->selectKintaiBaseMasterData($shainData['企業CD'], $shainData['店舗CD'], $shainData['社員区分']);
        //[M_企業].[年度ﾌﾗｸﾞ]を取得
        $nendoFlag = $this->selectKigyoNendoFlag($shainData['企業CD']);
        //年度開始月度、年度終了月度の取得
        $nendoGetsudo = $this->getNendoGetsudoByNendoForKintai($nendo, $kintaiBaseMasterData['人件費累計開始日'], $nendoFlag);
        //年度開始月度の開始日、年度終了月度の終了日取得
        $dateF = $this->getGetsudoDate($nendoGetsudo['from'], $kintaiBaseMasterData['締日'], $kintaiBaseMasterData['月度ﾌﾗｸﾞ'])['from'];
        $dateT = $this->getGetsudoDate($nendoGetsudo['to'], $kintaiBaseMasterData['締日'], $kintaiBaseMasterData['月度ﾌﾗｸﾞ'])['to'];
        return [$dateF, $dateT];
    }

    /**
     * 有休履歴（[B_期間別有休残F]）取得処理。
     *
     * @param string $kigyoCode 企業CD
     * @param string $shainCode 社員CD
     * @param string $dateF     年月日(開始)
     * @param string $dateT     年月日(終了)
     * @return array [項目名 => 値]形式の２次元配列。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectPaidHolidayHistoryByPeriod(string $kigyoCode, string $shainCode, string $dateF, string $dateT): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 2
  開始日
  , 終了日
  , lTRIM(STR(今期付与日数, 4, 1)) AS 今期付与日数
  , lTRIM(STR(失効日数, 4, 1)) AS 失効
  , lTRIM(STR(今期繰越日数, 4, 1)) AS 今期繰越日数
  , 更新日付
  , CASE WHEN 開始日 = (
      SELECT MIN(開始日)
      FROM B_期間別有休残F WITH(NOLOCK)
      WHERE 企業CD = :kigyoCode_1
      AND 社員CD = :shainCode_1
    ) THEN '開始' ELSE '付与' END AS ステータス
FROM B_期間別有休残F WITH(NOLOCK)
WHERE
  企業CD = :kigyoCode_2
  AND 社員CD = :shainCode_2
ORDER BY
  開始日 DESC
SQL;
        if ($this->notEmpty($dateF)) {
            //有給管理表での呼び出し時は指定年度とその前年の２年分取得
            $search = 'SELECT TOP 2';
            $replace = 'SELECT';
            $sql = str_replace($search, $replace, $sql);
            $search = 'AND 社員CD = :shainCode_2';
            $replace = 'AND 社員CD = :shainCode_2 AND 開始日 BETWEEN :dateF AND :dateT';
            $sql = str_replace($search, $replace, $sql);
        } else {
            //従業員マスタでの呼び出し時は２期分出力
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        $stmt->bindIntValue('shainCode_1', $shainCode);
        $stmt->bindIntValue('shainCode_2', $shainCode);
        if ($this->notEmpty($dateF)) {
            $stmt->bindStrValue('dateF', date_create($dateF)->modify('-1 year')->format(DateTimeUtility::DATE));
            $stmt->bindStrValue('dateT', $dateT);
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 有休履歴（[B_日別有休消化F]）取得処理。
     *
     * @param string $kigyoCode 企業CD
     * @param string $shainCode 社員CD
     * @param string $dateF     年月日(開始)
     * @param string $dateT     年月日(終了)
     * @return array [項目名 => 値]形式の２次元配列。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectPaidHolidayHistoryByDay(string $kigyoCode, string $shainCode, string $dateF, string $dateT): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  CASE WHEN 付与区分 = 1 THEN '調整' ELSE '' END AS ステータス
  , CASE WHEN 付与区分 = 1 OR 付与区分 = 3 THEN lTRIM(STR(-1 * 消化日, 4, 1)) ELSE lTRIM(STR(消化日, 4, 1)) END AS 消化
  , 年月日
  , 付与区分
  , 更新日付
FROM B_日別有休消化F WITH(NOLOCK)
WHERE
  企業CD = :kigyoCode
  AND 社員CD = :shainCode
  AND 年月日 BETWEEN :dateF AND :dateT
  AND 消化日 <> 0
ORDER BY
  年月日
  , 付与区分
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode', $shainCode);
        $stmt->bindStrValue('dateF', $dateF);
        $stmt->bindStrValue('dateT', $dateT);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * MAX([M_勤怠基本].[有休管理設定ﾌﾗｸﾞ])を取得する
     *
     * @param string $kigyoCode
     * @return string MAX(有休管理設定ﾌﾗｸﾞ)
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException データ無し時
     */
    public function selectMaxPaidHolidayKanriFlag(string $kigyoCode): string
    {
        $sql = <<<SQL
SELECT
  MAX(ISNULL(有休管理設定ﾌﾗｸﾞ, 0)) AS 有休管理設定ﾌﾗｸﾞ
FROM M_店舗 WITH(NOLOCK)
  LEFT JOIN M_企業修正 WITH(NOLOCK)
    ON M_企業修正.企業CD = M_店舗.FCｵｰﾅｰ企業CD
    AND M_企業修正.ＦＣ店舗設定 = 1
  LEFT JOIN M_勤怠基本 WITH(NOLOCK)
    ON M_勤怠基本.企業CD = ISNULL(M_企業修正.企業CD, M_店舗.企業CD)
WHERE
  M_店舗.企業CD = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        return $stmt->selectFirstData();
    }

    /**
     * 所定時間　所定日数取得関数
     *
     * @param string $kigyoCode                  企業CD
     * @param string $shainCode                  社員CD
     * @param string $targetNenGetsudo           取得対象 (対象年度 or 対象月度)※$targetNendoFlagで決定
     * @param string $newTenpoStartYMD           新店舗開始日(社員マスタ系)
     * @param string $personalCostTotalStartDate 人件費累計開始日(勤怠基本マスタ系)
     * @param string $nendoFlag                  年度ﾌﾗｸﾞ(企業マスタ)
     * @param string $shimeDay                   締日(勤怠基本マスタ系)
     * @param string $getsudoFlag                月度ﾌﾗｸﾞ(勤怠基本マスタ系)
     * @param bool   $targetNendoFlag            取得対象が年度か月度か(True: 年度 False: 月度)
     * @return array 年月、月度、日数、従業員設定取得ﾌﾗｸﾞ、月所定時間、月所定日数
     * @throws AspitDatabaseException
     */
    public function getFixedTimeFixedDayCountAdditionShain(string $kigyoCode, string $shainCode, string $targetNenGetsudo, string $newTenpoStartYMD,
                                                           string $personalCostTotalStartDate, string $nendoFlag, string $shimeDay, string $getsudoFlag, bool $targetNendoFlag): array
    {
        //新店舗開始日の月度を取得;
        if ($newTenpoStartYMD !== '9999/99/99' && $newTenpoStartYMD !== '') {
            $newTenpoStartNenGetsudo = $this->getGetsudo($newTenpoStartYMD, $shimeDay, $getsudoFlag);
        } else {
            $newTenpoStartNenGetsudo = '9999/99';
        }

        //初期値取得
        $this->selectFixedTimeByMonthInitializeValue();

        //従業員設定取得ﾌﾗｸﾞ初期化('1'の場合、[M_従業員別月別所定時間所定日数設定]から値を取得)
        $shainSettingFlag = '1';
        //返り値用変数初期化
        $returnList = [];
        //取得対象が年度か月度か
        if ($targetNendoFlag) { //年度の場合
            //対象年度取得
            $targetNendo = $targetNenGetsudo;
            //年度の開始月度を取得
            $nendoStartGetsudo = $this->getNendoGetsudoByNendoForKintai($targetNendo, $personalCostTotalStartDate, $nendoFlag)['from'];
            $idxGetsudo = intval(substr($nendoStartGetsudo, -2));
            $targetYear = substr($nendoStartGetsudo, 0, 4);
            //旧店舗使用ﾌﾗｸﾞ初期化
            $oldTenpoFlag = '1';
            //初期化
            $oldIdx = 0;
            $newIdx = 0;
            $oldTenpoGetsudoList = [];
            $newTenpoGetsudoList = [];
            for ($idx = 0; $idx < 12; $idx++) { //12回ループ

                //対象年月取得
                $tempYearMonth = $targetYear . '/' . str_pad(strval($idxGetsudo), 2, '0', STR_PAD_LEFT);
                //対象年月度取得
                $tempNenGetsudo = $targetNendo . '/' . str_pad(strval($idxGetsudo), 2, '0', STR_PAD_LEFT);
                $tempTermRange = $this->getGetsudoDate($tempYearMonth, $shimeDay, $getsudoFlag);

                if ($tempYearMonth > $newTenpoStartNenGetsudo) {
                    //年月が新店舗開始日より大きい場合、新店舗設定(同じ場合は旧店舗設定)
                    $oldTenpoFlag = '0';
                }

                $returnList[$idx]['年月'] = $tempNenGetsudo;
                $returnList[$idx]['月度'] = $idxGetsudo . '月度';
                $returnList[$idx]['旧店舗ﾌﾗｸﾞ'] = $oldTenpoFlag;
                $returnList[$idx]['開始年月日'] = $tempTermRange['from'];
                $returnList[$idx]['終了年月日'] = $tempTermRange['to'];
                $returnList[$idx]['日数'] = strval(date_diff(date_create($tempTermRange['to']), date_create($tempTermRange['from']))->days + 1);
                $returnList[$idx]['旧店舗ﾌﾗｸﾞ'] = $oldTenpoFlag;
                $returnList[$idx]['従業員設定取得ﾌﾗｸﾞ'] = '0';
                $returnList[$idx]['月所定時間'] = '';
                $returnList[$idx]['月所定日数'] = '';

                if ($oldTenpoFlag === '1') {
                    //旧店舗対象月度
                    $oldTenpoGetsudoList[$oldIdx] = $tempNenGetsudo;
                    $oldIdx++;
                } else {
                    //新店舗対象月度
                    $newTenpoGetsudoList[$newIdx] = $tempNenGetsudo;
                    $newIdx++;
                }

                //次の月度へ(12月度の次は1月度)
                $idxGetsudo = $idxGetsudo % 12 + 1;

                //次の月度が1月度の場合、次の年度へ
                if ($idxGetsudo === 1) {
                    $targetYear = bcadd($targetYear, '1', 0);
                }
            }

            $list = $this->selectFixedTimeFixedDayCountByShain($kigyoCode, $shainCode, array_merge($oldTenpoGetsudoList, $newTenpoGetsudoList));

            for ($idx = 0; $idx < 12; $idx++) { //12回ループ
                if (isset($list[$returnList[$idx]['年月']]['月所定時間'])) {
                    $returnList[$idx]['月所定時間'] = $list[$returnList[$idx]['年月']]['月所定時間'];
                    $returnList[$idx]['月所定日数'] = $list[$returnList[$idx]['年月']]['月所定日数'];
                    $returnList[$idx]['従業員設定取得ﾌﾗｸﾞ'] = $shainSettingFlag;
                } else {
                    $returnList[$idx]['月所定時間'] = $this->fixedTimeByMonthInitializeValue[$returnList[$idx]['日数'] . '日']->getFixedTime();
                    $returnList[$idx]['月所定日数'] = $this->fixedTimeByMonthInitializeValue[$returnList[$idx]['日数'] . '日']->getFixedDayCount();
                    $returnList[$idx]['従業員設定取得ﾌﾗｸﾞ'] = '0';
                }
            }

        } else {
            //対象年月度取得
            $tenpoGetsudoList[0] = $targetNenGetsudo;
            $tempTermRange = $this->getGetsudoDate($targetNenGetsudo, $shimeDay, $getsudoFlag);
            //対象月度が旧店舗時かチェック
            if ($tenpoGetsudoList[0] <= $newTenpoStartNenGetsudo) {
                $oldTenpoFlag = '1';
            } else {
                $oldTenpoFlag = '0';
            }

            $returnList[0]['年月'] = $targetNenGetsudo;
            $returnList[0]['月度'] = intval(substr($targetNenGetsudo, -2)) . '月度';
            $returnList[0]['旧店舗ﾌﾗｸﾞ'] = $oldTenpoFlag;
            $returnList[0]['開始年月日'] = $tempTermRange['from'];
            $returnList[0]['終了年月日'] = $tempTermRange['to'];
            $returnList[0]['日数'] = strval(date_diff(date_create($tempTermRange['to']), date_create($tempTermRange['from']))->days + 1);
            $returnList[0]['従業員設定取得ﾌﾗｸﾞ'] = '0';
            $returnList[0]['月所定時間'] = '';
            $returnList[0]['月所定日数'] = '';

            //従業員別設定取得
            $list = $this->selectFixedTimeFixedDayCountByShain($kigyoCode, $shainCode, $tenpoGetsudoList);

            if (isset($list[$returnList[0]['年月']]['月所定時間'])) {
                $returnList[0]['月所定時間'] = $list[$returnList[0]['年月']]['月所定時間'];
                $returnList[0]['月所定日数'] = $list[$returnList[0]['年月']]['月所定日数'];
                $returnList[0]['従業員設定取得ﾌﾗｸﾞ'] = $shainSettingFlag;
            } else {
                $returnList[0]['月所定時間'] = $this->fixedTimeByMonthInitializeValue[$returnList[0]['日数'] . '日']->getFixedTime();
                $returnList[0]['月所定日数'] = $this->fixedTimeByMonthInitializeValue[$returnList[0]['日数'] . '日']->getFixedDayCount();
                $returnList[0]['従業員設定取得ﾌﾗｸﾞ'] = '0';
            }

        }

        return $returnList;
    }

    /**
     * 月別所定時間所定日数初期値を取得。
     *
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFixedTimeByMonthInitializeValue()
    {
        //月別所定時間所定日数初期値
        $sql = <<<SQL
SELECT [日数]
  , '' AS [月所定時間]
  , '' AS [月所定日数]
  , '' AS [月所定時間限度]
  , '' AS [月所定日数限度]
FROM [MNT_月別所定時間所定日数初期値] WITH(NOLOCK)
ORDER BY [日数]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $tempArrayList = $stmt->selectArrayData();
        $returnValue = [];
        foreach ($tempArrayList as $tempArrayKey) {
            $returnValue[$tempArrayKey['日数'] . '日'] = new FixedTimePerMonthInitializeValue($tempArrayKey);
        }

        $this->fixedTimeByMonthInitializeValue = $returnValue;

    }

    /**
     * [M_変形労働ﾊﾟﾀｰﾝ]の取得処理。
     *
     * @param string $kigyoCode 企業CD
     * @return array [id => varcharValue] とした形式の配列
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectChangeWorkPatternList(string $kigyoCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  変形労働ﾊﾟﾀｰﾝCD
  , 変形労働ﾊﾟﾀｰﾝ名称
FROM M_変形労働ﾊﾟﾀｰﾝ WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
ORDER BY
  変形労働ﾊﾟﾀｰﾝCD
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        //key-value取得
        return $stmt->selectKeyValueData();
    }

    /**
     * 社員の所定時間設定取得処理
     *
     * 月度_0（2か月前）～月度_5（3か月後）
     *
     * @param string $kigyoCode   企業CD
     * @param string $shainCode   社員CD
     * @param array  $getsudoList 月度リスト
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException
     */
    public function selectShainFixedTimeSetting(string $kigyoCode, string $shainCode, array $getsudoList): array
    {
        $sql = <<<SQL
SELECT
    ISNULL(lTRIM(STR(月度_0.月所定時間, 6, 2)), '') 所定時間_月度_0
  , ISNULL(lTRIM(STR(月度_0.月所定日数)), '') 所定日数_月度_0
  , ISNULL(lTRIM(STR(月度_1.月所定時間, 6, 2)), '') 所定時間_月度_1
  , ISNULL(lTRIM(STR(月度_1.月所定日数)), '') 所定日数_月度_1
  , ISNULL(lTRIM(STR(月度_2.月所定時間, 6, 2)), '') 所定時間_月度_2
  , ISNULL(lTRIM(STR(月度_2.月所定日数)), '') 所定日数_月度_2
  , ISNULL(lTRIM(STR(月度_3.月所定時間, 6, 2)), '') 所定時間_月度_3
  , ISNULL(lTRIM(STR(月度_3.月所定日数)), '') 所定日数_月度_3
  , ISNULL(lTRIM(STR(月度_4.月所定時間, 6, 2)), '') 所定時間_月度_4
  , ISNULL(lTRIM(STR(月度_4.月所定日数)), '') 所定日数_月度_4
  , ISNULL(lTRIM(STR(月度_5.月所定時間, 6, 2)), '') 所定時間_月度_5
  , ISNULL(lTRIM(STR(月度_5.月所定日数)), '') 所定日数_月度_5
FROM M_社員 WITH(NOLOCK)
  LEFT JOIN M_従業員別月別所定時間所定日数設定 月度_0 WITH(NOLOCK)
    ON 月度_0.企業CD = M_社員.企業CD
    AND 月度_0.社員CD = M_社員.社員CD
    AND 月度_0.年月 = :getsudo_0
  LEFT JOIN M_従業員別月別所定時間所定日数設定 月度_1 WITH(NOLOCK)
    ON 月度_1.企業CD = M_社員.企業CD
    AND 月度_1.社員CD = M_社員.社員CD
    AND 月度_1.年月 = :getsudo_1
  LEFT JOIN M_従業員別月別所定時間所定日数設定 月度_2 WITH(NOLOCK)
    ON 月度_2.企業CD = M_社員.企業CD
    AND 月度_2.社員CD = M_社員.社員CD
    AND 月度_2.年月 = :getsudo_2
  LEFT JOIN M_従業員別月別所定時間所定日数設定 月度_3 WITH(NOLOCK)
    ON 月度_3.企業CD = M_社員.企業CD
    AND 月度_3.社員CD = M_社員.社員CD
    AND 月度_3.年月 = :getsudo_3
  LEFT JOIN M_従業員別月別所定時間所定日数設定 月度_4 WITH(NOLOCK)
    ON 月度_4.企業CD = M_社員.企業CD
    AND 月度_4.社員CD = M_社員.社員CD
    AND 月度_4.年月 = :getsudo_4
  LEFT JOIN M_従業員別月別所定時間所定日数設定 月度_5 WITH(NOLOCK)
    ON 月度_5.企業CD = M_社員.企業CD
    AND 月度_5.社員CD = M_社員.社員CD
    AND 月度_5.年月 = :getsudo_5
WHERE
  M_社員.企業CD = :kigyoCode
  AND M_社員.社員CD = :shainCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode', $shainCode);
        for ($idx = 0; $idx <= 5; $idx++) {
            $stmt->bindStrValue("getsudo_$idx", $getsudoList[$idx]);
        }
        return $stmt->selectFirstRow();
    }
}
