<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai\Dao;

//インポート
use App\Common\Dao\AspitStatement;
use App\Common\Dao\Food\Kintai\BaseKintaiDao;
use App\Common\Dao\Food\Kintai\KintaiMasterDao;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\AspitItem;
use App\Common\Item\Food\Kintai\KintaiMaster;
use App\Common\Item\PagingItem;
use App\Controller\Food\Api\Dao\SelectboxBushoDao;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;

/**
 * 「応援入力」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.2.5   No.17_001 勤怠大改修PJ（s-682） 新規作成 by 吉村み
 * @version  Rev 20.4.8   No.113 応援用部署セレクト修正（s-1050） メソッドの実装箇所移動 by 吉村
 * @version  Rev 20.4.10  No.113 店舗ログオン時応援先店舗に紐付く部署が表示されるようにする改修 店舗ログオンかつ入力店舗が応援先の場合、エラーになる不具合解消 by 力久
 * @version  Rev 20.5.12  No.112 テストデータ作成自動化 by 松尾
 */
class Tbf010Dao extends BaseKintaiDao
{
    //region 定数
    //検索条件：エラーデータのみ表示
    /** @var string エラーデータのみ表示：未選択 */
    const SHOW_ERROR_DATA_ONLY_UNCHECKED = '0';
    /** @var string エラーデータのみ表示：選択 */
    const SHOW_ERROR_DATA_ONLY_CHECKED = '1';

    //検索条件：応援先部署不明エラーデータ
    /** @var string 応援先部署不明エラーデータ：含む */
    const ERROR_DATA_INCLUDED = '1';
    /** @var string 応援先部署不明エラーデータ：含まない */
    const ERROR_DATA_NOT_INCLUDED = '2';

    //検索条件：対象期間
    /** @var string 対象期間：月度 */
    const TARGET_PERIOD_GETSUDO = '1';
    /** @var string 対象期間：日付 */
    const TARGET_PERIOD_DATE = '2';

    //検索条件：入力店舗
    /** @var string 入力店舗：応援元 */
    const INPUT_TENPO_OUEN_MOTO = '1';
    /** @var string 入力店舗：応援先 */
    const INPUT_TENPO_OUEN_SAKI = '2';

    //検索条件：従業員
    /** @var string 従業員：社員 */
    const SHAIN_KUBUN_SHAIN = '0';
    /** @var string 従業員：PA */
    const SHAIN_KUBUN_PA = '1';
    /** @var string 従業員：全員 */
    const SHAIN_KUBUN_ALL = '9';

    //検索条件：表示
    /** @var string 表示：日付順 */
    const DISPLAY_ORDER_DATE = '1';
    /** @var string 表示：従業員順 */
    const DISPLAY_ORDER_EMPLOYEE = '2';
    //endregion

    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info);
    }

    //region index()での利用メソッド
    /**
     * 企業リストの存在チェック。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistKigyoList(array $criteria)
    {
        $dao = new SelectboxKigyoDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * 店舗リストの存在チェック。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistTenpoList(array $criteria)
    {
        $dao = new SelectboxTenpoDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * 部署リストの存在チェック。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistBushoList(array $criteria)
    {
        $dao = new SelectboxBushoDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * ログオンユーザで表示対象の全ての店舗において、『部署管理単位が企業単位で管理か否か』の取得処理。
     *
     * この関数で求めたいのは店舗セレクトの変更時に部署セレクトを連動すべきか否か。
     * そのため、企業セレクトを持たないSVRの場合は例外的に常時false。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'fcmode'     => 'FCMode',
     *                        'tenpoKubun' => '抽出店舗区分',
     *                        'baseDate'   => '閉店基点日(yyyy/MM/dd)',
     *                        ]
     * @return bool （SVR以外で）全ての店舗で部署管理単位が企業単位で管理の場合にTrue
     * @throws AspitException DBエラー発生時
     */
    public function selectIsOnlyKigyoBusho(array $criteria): bool
    {
        //条件のデフォルト値をマージ
        $criteria += [
            'fcmode'     => FcMode::NORMAL,
            'tenpoKubun' => TenpoKubun::ALL,
            'baseDate'   => '',
        ];

        //利用可否確認
        switch ($this->getAspitSession()->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
            case UserType::SVR:
                //OK（Rev 18.3.28に実装）
                break;
            default:
                //他（管理者・仕入先・メーカー）はサポート無し
                throw new AspitUnexpectedException();
        }

        if ($criteria['fcmode'] === FcMode::SVR) {
            //SVRの場合は常時false
            return false;
        }

        //SQL構築
        $sql = <<<SQL
SELECT TOP 1 * FROM (SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, '' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗
 LEFT JOIN [TMP_店舗別勤怠基本] WITH (NOLOCK)
   ON [TMP_店舗別勤怠基本].[企業CD] = 抽出店舗.企業CD
  AND [TMP_店舗別勤怠基本].[店舗CD] = 抽出店舗.店舗CD
 WHERE [TMP_店舗別勤怠基本].[部署管理単位] = 1
SQL;
        $search = '(SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, \'\' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗';
        $replace = '(' . $this->getSelectedTenpoSubQuery($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix') . ') AS 抽出店舗';
        $sql = str_replace($search, $replace, $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');

        //存在チェック
        return !$stmt->selectExistData();
    }

    /**
     * [TMP_店舗別勤怠基本]のリスト取得。
     *
     * @param string $kigyoCode     企業CD
     * @param array  $tenpoCodeList 店舗CDのリスト
     * @return KintaiMaster[] [店舗CD => KintaiMaster]形式の[TMP_店舗別勤怠基本]のリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectTmpKintaiMaster(string $kigyoCode, array $tenpoCodeList)
    {
        $dao = new KintaiMasterDao($this->info);
        return $dao->selectTmpKintaiMaster($kigyoCode, $tenpoCodeList);
    }
    //endregion


    /**
     * [B_勤怠実績締F].[締年月度(PA)]を取得する
     *
     * @param string $kigyoCode  企業CD
     * @param string $tenpoCode  店舗CD
     * @param string $shainKubun 社員区分
     * @return string [B_勤怠実績締F].[締年月度(PA)]
     * @throws AspitNoRecordException データ無し時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShimeNenGetsudo(string $kigyoCode, string $tenpoCode, string $shainKubun): string
    {
        $sql = 'SELECT';
        if ($shainKubun === self::SHAIN_KUBUN_SHAIN) {
            $sql .= ' B_勤怠実績締F.締年月度 ';
        } else {
            $sql .= ' B_勤怠実績締F.締年月度PA AS 締年月度 ';
        }
        $sql .= <<<PARTS
FROM B_勤怠実績締F WITH(NOLOCK)
WHERE
  (
    (B_勤怠実績締F.企業CD = :kigyoCode_1 AND B_勤怠実績締F.店舗CD = :tenpoCode_1)
    OR (
      EXISTS (
        SELECT *
        FROM M_店舗 WITH(NOLOCK)
        LEFT JOIN M_企業修正 AS ＦＣ設定 WITH(NOLOCK)
          ON ＦＣ設定.企業CD = M_店舗.FCｵｰﾅｰ企業CD
        WHERE B_勤怠実績締F.企業CD = (CASE WHEN ＦＣ設定.ＦＣ店舗設定 = 1 THEN M_店舗.FCｵｰﾅｰ企業CD ELSE M_店舗.企業CD END)
        AND B_勤怠実績締F.店舗CD = 0
        AND M_店舗.企業CD = :kigyoCode_2
        AND M_店舗.店舗CD = :tenpoCode_2
      )
    )
  )
PARTS;
        if ($shainKubun === self::SHAIN_KUBUN_SHAIN) {
            $sql .= ' AND B_勤怠実績締F.締年月度 IS NOT NULL'
                . " AND B_勤怠実績締F.締年月度 <> ''"
                . ' ORDER BY B_勤怠実績締F.締年月度 DESC';
        } else {
            $sql .= ' AND B_勤怠実績締F.締年月度PA IS NOT NULL'
                . " AND B_勤怠実績締F.締年月度PA <> ''"
                . ' ORDER BY B_勤怠実績締F.締年月度PA DESC';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        $stmt->bindIntValue('tenpoCode_1', $tenpoCode);
        $stmt->bindIntValue('tenpoCode_2', $tenpoCode);
        return $stmt->selectFirstData();
    }

    /**
     * 勤怠修正区分を取得する
     *
     * @param string $kigyoCode ﾛｸﾞｵﾝ企業CD
     * @param string $tenpoCode ﾛｸﾞｵﾝ店舗CD
     * @return string 勤怠修正区分
     * @throws AspitNoRecordException データ無し時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKintaiModifyKubun(string $kigyoCode, string $tenpoCode): string
    {
        $sql = <<<SQL
SELECT
  勤怠修正区分
FROM
  TMP_店舗別勤怠基本 WITH(NOLOCK)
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
     * 対象日リストを取得する
     *
     * @param array $criteria        検索条件
     *                               ['kigyoCode'         =>'企業CD',
     *                               'targetNengetsu'     =>'対象年月',
     *                               'targetGetsudoPrev'  =>'対象年月(1ヶ月前)',
     *                               'targetGetsudoNext'  =>'対象年月(1ヶ月後)',
     *                               'inputTenpo'         =>'入力店舗',
     *                               'employee'           =>'従業員',
     *                               'fcMode'             =>'FCﾓｰﾄﾞ']
     * @return array 対象日リスト
     * @throws AspitDatabaseException DBエラー発生時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function selectTargetDateList(array $criteria): array
    {
        $sql = <<<SQL
SELECT
  Z_年月日.年月日 AS 年月日key
  , Z_年月日.年月日 + ' (' + LEFT (DateName(WEEKDAY, CAST(Z_年月日.年月日 AS DATETIME)), 1) + ')' 年月日
FROM [Z_年月日] AS Z_年月日 WITH(NOLOCK)
SQL;

        $sql .= <<<PARTS_1
 WHERE EXISTS (
    SELECT
      *
    FROM B_勤怠実績F WITH(NOLOCK)
      INNER JOIN [M_社員] AS M_社員 WITH(NOLOCK)
        ON M_社員.企業CD = B_勤怠実績F.企業CD
        AND M_社員.社員CD = B_勤怠実績F.社員CD
      INNER JOIN [M_店舗] AS M_店舗 WITH(NOLOCK)
        ON M_店舗.企業CD = B_勤怠実績F.企業CD
        AND M_店舗.店舗CD = B_勤怠実績F.店舗CD
      LEFT JOIN [M_企業修正] AS FC判定用企業修正 WITH(NOLOCK)
        ON FC判定用企業修正.企業CD = M_店舗.FCｵｰﾅｰ企業CD
        AND FC判定用企業修正.ＦＣ店舗設定 = 1
      LEFT JOIN [M_勤怠基本] AS M_勤怠基本 WITH(NOLOCK)
        ON M_勤怠基本.企業CD = ISNULL(FC判定用企業修正.企業CD, B_勤怠実績F.企業CD)
    WHERE
      B_勤怠実績F.年月日 = Z_年月日.年月日
      AND B_勤怠実績F.企業CD = :kigyoCode_1
      AND ISNULL(B_勤怠実績F.出勤時間, '') <> ''
      AND ISNULL(B_勤怠実績F.退勤時間, '') <> ''
PARTS_1;
        if ($criteria['employee'] === self::SHAIN_KUBUN_SHAIN) {
            //従業員：社員
            $sql .= ' AND M_社員.社員区分 = 0';
        } elseif ($criteria['employee'] === self::SHAIN_KUBUN_PA) {
            //従業員：PA
            $sql .= ' AND M_社員.社員区分 > 0';
        }
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            //店舗ログオン時
            if ($criteria['inputTenpo'] === self::INPUT_TENPO_OUEN_MOTO) {
                //応援元
                $sql .= ' AND B_勤怠実績F.店舗CD = :tenpoCode';
            }
        }
        if ($criteria['fcMode'] === FcMode::FC_SEE) {
            $sql .= " AND M_店舗.FCｵｰﾅｰ企業CD = :fcOwnerKigyoCode";
        }
        //従業員によりテーブルの項目を分岐
        if ($criteria['employee'] === self::SHAIN_KUBUN_PA) {
            //従業員：PA
            $shimeDay = 'M_勤怠基本.締日PA';
            $getsudoFlag = 'M_勤怠基本.月度ﾌﾗｸﾞPA';
        } else {
            $shimeDay = 'M_勤怠基本.締日';
            $getsudoFlag = 'M_勤怠基本.月度ﾌﾗｸﾞ';
        }
        $sql .= <<<PARTS_3
 AND B_勤怠実績F.年月日 >= (
     CASE $shimeDay WHEN 99 THEN :targetGetsudo_1 + '/01'
     ELSE CASE $getsudoFlag WHEN 0
          THEN REPLACE(LEFT(CONVERT(VARCHAR, DATEADD(dd, 1, CAST(:targetGetsudo_2 + '/' + CAST($shimeDay AS VARCHAR) AS DATETIME)), 111), 10), '-', '/')
          ELSE REPLACE(LEFT(CONVERT(VARCHAR, DATEADD(dd, 1, CAST(:targetGetsudoPrev + '/' + CAST($shimeDay AS VARCHAR) AS DATETIME)), 111), 10), '-', '/')
          END
     END
 )
 AND B_勤怠実績F.年月日 <= (
     CASE $shimeDay WHEN 99 THEN REPLACE(LEFT(CONVERT(VARCHAR, DATEADD(dd, - 1, CAST(:targetGetsudoNext_1 + '/01' AS DATETIME)), 111), 10), '-', '/')
     ELSE CASE $getsudoFlag WHEN 0
          THEN :targetGetsudoNext_2 + '/' + RIGHT('0' + CAST($shimeDay AS VARCHAR), 2)
          ELSE :targetGetsudo_3 + '/' + RIGHT('0' + CAST($shimeDay AS VARCHAR), 2)
          END
     END
 )
 )
PARTS_3;
        $sql .= ' ORDER BY Z_年月日.年月日';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $criteria['kigyoCode']);
        if ($criteria['fcMode'] === FcMode::FC_SEE) {
            $stmt->bindIntValue('fcOwnerKigyoCode', $this->getAspitSession()->workComCode());
        }
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            //店舗ログオン時
            if ($criteria['inputTenpo'] === self::INPUT_TENPO_OUEN_MOTO) {
                //応援元
                $stmt->bindIntValue('tenpoCode', $this->getAspitSession()->workBrcCode());
            }
        }
        $stmt->bindStrValue('targetGetsudo_1', $criteria['targetNengetsu']);
        $stmt->bindStrValue('targetGetsudo_2', $criteria['targetNengetsu']);
        $stmt->bindStrValue('targetGetsudo_3', $criteria['targetNengetsu']);
        $stmt->bindStrValue('targetGetsudoPrev', $criteria['targetGetsudoPrev']);
        $stmt->bindStrValue('targetGetsudoNext_1', $criteria['targetGetsudoNext']);
        $stmt->bindStrValue('targetGetsudoNext_2', $criteria['targetGetsudoNext']);
        return $stmt->selectKeyValueData();
    }

    /**
     * 応援元店舗リストを取得する
     *
     * @param string $kigyoCode  企業CD
     * @param string $nengappi   年月日
     * @param string $fcMode     FCﾓｰﾄﾞ
     * @param string $inputTenpo 入力店舗
     * @return array 従業員リスト
     * @throws AspitDatabaseException DBエラー発生時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function selectOuenMotoTenpoList(string $kigyoCode, string $nengappi, string $fcMode, string $inputTenpo): array
    {
        $sql = <<<SQL
SELECT
  M_店舗.店舗CD
  , M_店舗.店舗名称
FROM M_店舗 WITH(NOLOCK)
WHERE
  M_店舗.企業CD = :kigyoCode_1
SQL;
        $sql .= <<<PARTS
 AND EXISTS (
   SELECT
     *
   FROM B_勤怠実績F WITH(NOLOCK)
   LEFT JOIN B_応援実績F WITH(NOLOCK)
   ON B_応援実績F.企業CD = B_勤怠実績F.企業CD
   AND B_応援実績F.年月日 = B_勤怠実績F.年月日
   WHERE
     B_勤怠実績F.企業CD = M_店舗.企業CD
     AND B_勤怠実績F.店舗CD = M_店舗.店舗CD
     AND ISNULL(B_勤怠実績F.出勤時間, '') <> ''
     AND ISNULL(B_勤怠実績F.退勤時間, '') <> ''
     AND B_勤怠実績F.年月日 = :nengappi
PARTS;

        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            if ($inputTenpo === self::INPUT_TENPO_OUEN_MOTO) {
                //入力店舗：応援元
                $sql .= ' AND M_店舗.店舗CD = :tenpoCode';
            } else {
                //入力店舗：応援先
                $sql .= ' AND B_応援実績F.店舗CD = :tenpoCode';
            }
        }
        $sql .= ' )';
        if ($fcMode === FcMode::FC_SEE) {
            $sql .= ' AND M_店舗.FCｵｰﾅｰ企業CD = :kigyoCode_2';
        }
        $sql .= ' ORDER BY M_店舗.店舗CD';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindStrValue('nengappi', $nengappi);
        if ($fcMode === FcMode::FC_SEE) {
            $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        }
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            $stmt->bindIntValue('tenpoCode', $this->getAspitSession()->workBrcCode());
        }
        return $stmt->selectKeyValueData();
    }

    /**
     * 応援元店舗リストを取得する(応援設定初期表示時)
     *
     * @param string $kigyoCode  選択企業CD
     * @param string $nengappi   年月日
     * @param string $fcMode     FCﾓｰﾄﾞ
     * @param string $inputTenpo 入力店舗
     * @return array 従業員リスト
     * @throws AspitDatabaseException DBエラー発生時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function selectOuenMotoTenpoList_ForLoad(string $kigyoCode, string $nengappi, string $fcMode, string $inputTenpo): array
    {
        $sql = <<<SQL
SELECT 店舗.企業CD
      , 店舗.店舗CD
      , 店舗.店舗名称 
  FROM M_店舗 AS 店舗 WITH(NOLOCK) 
 WHERE 1 = 1
   AND 店舗.企業CD       = :kigyoCode
   AND 店舗.FCｵｰﾅｰ企業CD = :fcOwnerKigyoCode
   AND 店舗.店舗CD       = :tenpoCode
   AND EXISTS (SELECT * 
                  FROM B_勤怠実績F AS 勤怠 WITH(NOLOCK)
                 WHERE 勤怠.企業CD = 店舗.企業CD 
                   AND 勤怠.店舗CD = 店舗.店舗CD 
                   AND 勤怠.年月日 = :nengappi
                   AND ISNULL(勤怠.出勤時間, '') <> '' 
                   AND ISNULL(勤怠.退勤時間, '') <> '' 
               )
ORDER BY 店舗.企業CD, 店舗.店舗CD
SQL;

        $search2 = 'AND 店舗.店舗CD       = :tenpoCode';
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            //店舗ログオンかつ入力店舗：応援元の場合、応援元店舗は所属店舗のみのため、リプレイスを行わない
            if ($inputTenpo === self::INPUT_TENPO_OUEN_MOTO) {
                //入力店舗：応援元
                $search2 = '';
            }
            //それ以外の場合、店舗CDの絞り込みを削除する
        }
        $sql = str_replace($search2, '', $sql);

        //ジーログオン時、ログオン企業をFCｵｰﾅｰ企業CDとする店舗を対象とする
        if ($fcMode !== FcMode::FC_SEE) {
            $search = 'AND 店舗.FCｵｰﾅｰ企業CD = :fcOwnerKigyoCode';
            $sql = str_replace($search, '', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('nengappi', $nengappi);
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            if ($inputTenpo === self::INPUT_TENPO_OUEN_MOTO) {
                $stmt->bindIntValue('tenpoCode', $this->getAspitSession()->workBrcCode());
            }
        }
        if ($fcMode === FcMode::FC_SEE) {
            $stmt->bindIntValue('fcOwnerKigyoCode', $this->getAspitSession()->workComCode());
        }
        return $stmt->selectArrayData();
    }

    /**
     * 従業員リストを取得する
     *
     * @param string $kigyoCode         企業CD
     * @param string $nengappi          年月日
     * @param string $employeeKubun     社員区分
     * @param string $fcMode            FCﾓｰﾄﾞ
     * @param string $kintaiModifyKubun 勤怠修正区分
     * @param string $inputTenpo        入力店舗
     * @param string $ouenMotoTenpoCode 応援元店舗CD
     * @return array 従業員リスト
     * @throws AspitDatabaseException DBエラー発生時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function selectEmployeeList(string $kigyoCode, string $nengappi, string $employeeKubun, string $fcMode, string $kintaiModifyKubun, string $inputTenpo, string $ouenMotoTenpoCode): array
    {
        $sql = <<<SQL
SELECT
  M_社員.社員CD
  , M_社員.氏名
FROM M_社員 WITH(NOLOCK)
WHERE
  M_社員.企業CD = :kigyoCode_1
SQL;
        if ($employeeKubun === self::SHAIN_KUBUN_SHAIN) {
            //従業員：社員
            $sql .= ' AND M_社員.社員区分 = 0';
        } elseif ($employeeKubun === self::SHAIN_KUBUN_PA) {
            //従業員：PA
            $sql .= ' AND M_社員.社員区分 <> 0';
        }
        if ($this->getAspitSession()->workUserType() === UserType::TENPO && $kintaiModifyKubun === KintaiMaster::KINTAI_MODIFY_KUBUN_UNMODIFIABLE) {
            $sql .= ' AND M_社員.社員区分 <> 0';
        }
        $sql .= <<<PARTS_1
 AND EXISTS (
   SELECT
     *
   FROM B_勤怠実績F WITH(NOLOCK)
   LEFT JOIN B_応援実績F WITH(NOLOCK)
   ON B_応援実績F.企業CD = B_勤怠実績F.企業CD
   AND B_応援実績F.年月日 = B_勤怠実績F.年月日
PARTS_1;

        if ($fcMode === FcMode::FC_SEE) {
            $sql .= <<<PARTS_2
 INNER JOIN M_店舗 WITH(NOLOCK)
 ON M_店舗.企業CD = B_勤怠実績F.企業CD
 AND M_店舗.店舗CD = B_勤怠実績F.店舗CD
 AND M_店舗.FCｵｰﾅｰ企業CD = :kigyoCode_2
PARTS_2;
        }

        $sql .= <<<PARTS_3
 WHERE
   B_勤怠実績F.企業CD = M_社員.企業CD
   AND B_勤怠実績F.社員CD = M_社員.社員CD
   AND B_勤怠実績F.店舗CD = :tenpoCode_1
   AND ISNULL(B_勤怠実績F.出勤時間, '') <> ''
   AND ISNULL(B_勤怠実績F.退勤時間, '') <> ''
   AND B_勤怠実績F.年月日 = :nengappi_1
PARTS_3;

        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            if ($inputTenpo === self::INPUT_TENPO_OUEN_MOTO) {
                //入力店舗：応援元
                $sql .= ' AND M_社員.店舗CD = :tenpoCode_2';
            } else {
                //入力店舗：応援先
                $sql .= ' AND B_応援実績F.店舗CD = :tenpoCode_2';
            }
        }
        $sql .= ' ) ORDER BY M_社員.社員CD';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindStrValue('nengappi_1', $nengappi);
        $stmt->bindIntValue('tenpoCode_1', $ouenMotoTenpoCode);
        if ($fcMode === FcMode::FC_SEE) {
            $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        }
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            $stmt->bindIntValue('tenpoCode_2', $this->getAspitSession()->workBrcCode());
        }
        return $stmt->selectKeyValueData();
    }

    /**
     * 従業員リストを取得する(応援設定初期表示時)
     *
     * @param string $nengappi                    年月日
     * @param string $employeeKubun               社員区分
     * @param string $fcMode                      FCﾓｰﾄﾞ
     * @param string $kintaiModifyKubun           勤怠修正区分
     * @param string $inputTenpo                  入力店舗
     * @param array  $initializeOuenMotoTenpoInfo 応援元店舗情報
     * @return array 従業員リスト
     * @throws AspitDatabaseException DBエラー発生時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function selectEmployeeList_ForLoad(string $nengappi, string $employeeKubun, string $fcMode, string $kintaiModifyKubun, string $inputTenpo, array $initializeOuenMotoTenpoInfo): array
    {
        $sql = <<<SQL
SELECT 社員.社員CD
      , 社員.氏名 
  FROM M_社員 AS 社員 WITH (NOLOCK) 
 WHERE 社員.企業CD = :kigyoCode 
   AND 社員.店舗CD = :tenpoCode 
   AND EXISTS (SELECT * 
                 FROM B_勤怠実績F AS 勤怠 WITH (NOLOCK) 
                WHERE 勤怠.企業CD = 社員.企業CD 
                  AND 勤怠.社員CD = 社員.社員CD 
                  AND 勤怠.年月日 = :nengappi 
                  AND ISNULL(勤怠.出勤時間, '') <> '' 
                  AND ISNULL(勤怠.退勤時間, '') <> ''
              )
SQL;
        if ($employeeKubun === self::SHAIN_KUBUN_SHAIN) {
            //従業員：社員
            $sql .= ' AND 社員.社員区分 = 0';
        } elseif ($employeeKubun === self::SHAIN_KUBUN_PA) {
            //従業員：PA
            $sql .= ' AND 社員.社員区分 <> 0';
        }
        if ($this->getAspitSession()->workUserType() === UserType::TENPO && $kintaiModifyKubun === KintaiMaster::KINTAI_MODIFY_KUBUN_UNMODIFIABLE) {
            $sql .= ' AND 社員.社員区分 <> 0';
        }
        $sql .= ' ORDER BY 社員.社員CD';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $initializeOuenMotoTenpoInfo['企業CD']);
        $stmt->bindIntValue('tenpoCode', $initializeOuenMotoTenpoInfo['店舗CD']);
        $stmt->bindStrValue('nengappi', $nengappi);
        return $stmt->selectKeyValueData();
    }

    /**
     * 応援先店舗リストを取得する
     *
     * @param string $kigyoCode  ﾛｸﾞｵﾝ企業CD
     * @param string $shainCode  社員CD
     * @param string $fcMode     FCﾓｰﾄﾞ
     * @param string $baseDate   閉店基点日
     * @param string $targetDate 対象年月日
     * @return array 応援先店舗リスト
     * @throws AspitDatabaseException DBエラー発生時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseUnexpectedException
     */
    public function selectOuenSakiTenpoList(string $kigyoCode, string $shainCode, string $fcMode, string $baseDate, string $targetDate): array
    {
        $sql = ' SELECT'
            . ' M_店舗.店舗CD'
            . ' , M_店舗.店舗名称'
            . ' FROM ( '
            . $this->getSelectedTenpoSubQuery($fcMode, TenpoKubun::ALL, $baseDate, 'prefix')
            . ' ) AS 抽出店舗'
            . $this->createOuenSakiTenpoSql('0');

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode_1', $shainCode);
        $this->bindSelectedTenpoValue($stmt, $fcMode, TenpoKubun::ALL, $baseDate, 'prefix');
        $this->bindSelectedOuenTenpoSubQueryValue($stmt, "prefix", $kigyoCode, $targetDate, $shainCode, "1");
        return $stmt->selectKeyValueData();
    }

    /**
     * 応援交通費を取得する
     *
     * @param string $kigyoCode  企業CD
     * @param string $tenpoCode  店舗CD
     * @param string $shainCode  社員CD
     * @param string $fcMode     FCﾓｰﾄﾞ
     * @param string $baseDate   閉店基点日
     * @param string $targetDate 対象年月日
     * @return array 応援交通費、交通費支払元
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException データ無し時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseUnexpectedException
     */
    public function selectOuenSakiTenpoData(string $kigyoCode, string $tenpoCode, string $shainCode, string $fcMode, string $baseDate, string $targetDate): array
    {
        $sql = ' SELECT'
            . ' ISNULL(従業員別応援先店舗.応援交通費, 0) 応援交通費'
            . ' , ISNULL(従業員別応援先店舗.交通費支払元, 0) 交通費支払元'
            . ' FROM ( '
            . $this->getSelectedTenpoSubQuery($fcMode, TenpoKubun::ALL, $baseDate, 'prefix')
            . ' ) AS 抽出店舗'
            . $this->createOuenSakiTenpoSql($tenpoCode);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode_1', $shainCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $this->bindSelectedTenpoValue($stmt, $fcMode, TenpoKubun::ALL, $baseDate, 'prefix');
        $this->bindSelectedOuenTenpoSubQueryValue($stmt, "prefix", $kigyoCode, $targetDate, $shainCode, "1");
        return $stmt->selectFirstRow();
    }

    /**
     * 応援先店舗のSQL文を作成する
     *
     * @param string $tenpoCode 店舗CD
     * @return string
     */
    private function createOuenSakiTenpoSql(string $tenpoCode): string
    {
        $sql = ' LEFT JOIN [M_店舗] AS M_店舗 WITH(NOLOCK)'
            . '    ON M_店舗.企業CD = 抽出店舗.企業CD'
            . '    AND M_店舗.店舗CD = 抽出店舗.店舗CD'
            . ' INNER JOIN ('
            . $this->getSelectedOuenTenpoSubQuery("prefix", "1")
            . ' ) AS 従業員別応援先店舗'
            . '    ON 従業員別応援先店舗.企業CD = 抽出店舗.企業CD'
            . '    AND 従業員別応援先店舗.社員CD = :shainCode_1'
            . '    AND 従業員別応援先店舗.応援先店舗CD = 抽出店舗.店舗CD'
            . ' WHERE'
            . '   M_店舗.企業CD = :kigyoCode';

        if ($tenpoCode !== '0') {
            //応援交通費を取得する場合、店舗CDを指定する
            $sql .= ' AND M_店舗.店舗CD = :tenpoCode';
        }
        $sql .= ' ORDER BY M_店舗.店舗CD';

        return $sql;
    }

    /**
     * [M_勤怠ｺﾝﾄﾛｰﾙ]を取得する
     *
     * @param string $kigyoCode     ﾛｸﾞｵﾝ企業CD
     * @param string $tenpoCode     応援元店舗CD
     * @param string $employeeKubun 社員区分
     * @return array [M_勤怠ｺﾝﾄﾛｰﾙ]のデータ
     * @throws AspitNoRecordException データ無し時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKintaiControlMaster(string $kigyoCode, string $tenpoCode, string $employeeKubun): array
    {
        $sql = <<<SQL
SELECT
  M_勤怠ｺﾝﾄﾛｰﾙ.企業CD
  , M_勤怠ｺﾝﾄﾛｰﾙ.店舗CD
  , M_勤怠ｺﾝﾄﾛｰﾙ.PA識別ﾌﾗｸﾞ
  , M_勤怠ｺﾝﾄﾛｰﾙ.区分
  , M_勤怠ｺﾝﾄﾛｰﾙ.日数
  , M_勤怠ｺﾝﾄﾛｰﾙ.日付
FROM [M_勤怠ｺﾝﾄﾛｰﾙ] AS M_勤怠ｺﾝﾄﾛｰﾙ WITH(NOLOCK)
WHERE
  M_勤怠ｺﾝﾄﾛｰﾙ.PA識別ﾌﾗｸﾞ = :employeeKubun
  AND (
    (
      EXISTS (
        SELECT
          *
        FROM [M_店舗] AS M_店舗 WITH(NOLOCK)
          LEFT JOIN [M_企業修正] AS ＦＣ設定 WITH(NOLOCK)
            ON ＦＣ設定.企業CD = M_店舗.FCｵｰﾅｰ企業CD
        WHERE
          M_勤怠ｺﾝﾄﾛｰﾙ.企業CD = CASE WHEN ＦＣ設定.ＦＣ店舗設定 = 1 THEN M_店舗.FCｵｰﾅｰ企業CD ELSE M_店舗.企業CD END
          AND M_店舗.企業CD = :kigyoCode_1
          AND M_店舗.店舗CD = :tenpoCode_1
      )
      AND M_勤怠ｺﾝﾄﾛｰﾙ.店舗CD = 0
    )
    OR (
      M_勤怠ｺﾝﾄﾛｰﾙ.企業CD = :kigyoCode_2
      AND M_勤怠ｺﾝﾄﾛｰﾙ.店舗CD = :tenpoCode_2
    )
  )
ORDER BY
  M_勤怠ｺﾝﾄﾛｰﾙ.店舗CD DESC
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('employeeKubun', $employeeKubun);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        $stmt->bindIntValue('tenpoCode_1', $tenpoCode);
        $stmt->bindIntValue('tenpoCode_2', $tenpoCode);
        return $stmt->selectFirstRow();
    }

    /**
     * 勤怠データを取得する
     *
     * @param string $kigyoCode 企業CD
     * @param string $shainCode 社員CD
     * @param string $nengappi  年月日
     * @return array 勤怠データ
     * @throws AspitNoRecordException データ無し時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKintaiData(string $kigyoCode, string $shainCode, string $nengappi): array
    {
        $sql = <<<SQL
SELECT
  B_勤怠実績F.社員CD
  , M_社員.表示用社員CD AS 表示用社員コード
  , M_社員.氏名
  , B_勤怠実績F.年月日
  , B_勤怠実績F.年月日 + ' (' + LEFT (DateName(WEEKDAY, CAST(B_勤怠実績F.年月日 AS DATETIME)), 1) + ')' 表示用年月日
  , B_勤怠実績F.出勤時間
  , B_勤怠実績F.退勤時間
  , 応援元店舗.店舗CD AS 応援元店舗コード
  , ISNULL(応援元店舗.店舗名称, '') AS 応援元店舗名
  , M_部署.部署CD AS 応援元部署コード
  , M_部署.部署名称 AS 応援元部署名
 , B_勤怠実績F.交通費 AS 自店交通費
  , M_社員.交通費区分
  , CASE WHEN M_社員.交通費区分 = 0 THEN 'display-none'
    ELSE '' END AS 表示用自店交通費クラス名
  , ISNULL(M_管理区分1.管理区分名称, '') AS 管理区分名称1
  , ISNULL(M_管理区分2.管理区分名称, '') AS 管理区分名称2
  , ISNULL(M_管理区分3.管理区分名称, '') AS 管理区分名称3
  , CASE WHEN M_社員.新交通費開始日 > B_勤怠実績F.年月日 THEN M_社員.交通費 ELSE M_社員.新交通費 END AS 社員交通費
  , M_社員.応援区分
  , M_社員.社員区分
  , M_社員.備考
FROM B_勤怠実績F WITH(NOLOCK)
  LEFT JOIN [M_社員] AS M_社員 WITH(NOLOCK)
  ON M_社員.企業CD = B_勤怠実績F.企業CD
  AND M_社員.社員CD = B_勤怠実績F.社員CD
  LEFT JOIN [M_店舗] AS 応援元店舗 WITH(NOLOCK)
  ON 応援元店舗.企業CD = B_勤怠実績F.企業CD
  AND 応援元店舗.店舗CD = B_勤怠実績F.店舗CD
  LEFT JOIN [M_部署] AS M_部署 WITH(NOLOCK)
  ON M_部署.企業CD = B_勤怠実績F.企業CD
  AND M_部署.部署CD = B_勤怠実績F.部署CD
  LEFT JOIN [TMP_店舗別勤怠基本] AS TMP_店舗別勤怠基本 WITH(NOLOCK)
    ON B_勤怠実績F.企業CD = TMP_店舗別勤怠基本.企業CD
    AND B_勤怠実績F.店舗CD = TMP_店舗別勤怠基本.店舗CD
  LEFT JOIN M_管理区分 AS M_管理区分1 WITH(NOLOCK)
    ON M_社員.企業CD = M_管理区分1.企業CD
    AND M_社員.管理区分 = M_管理区分1.管理区分CD
  LEFT JOIN M_管理区分 AS M_管理区分2 WITH(NOLOCK)
    ON M_社員.企業CD = M_管理区分2.企業CD
    AND M_社員.管理区分2 = M_管理区分2.管理区分CD
  LEFT JOIN M_管理区分 AS M_管理区分3 WITH(NOLOCK)
    ON M_社員.企業CD = M_管理区分3.企業CD
    AND M_社員.管理区分3 = M_管理区分3.管理区分CD
WHERE
  B_勤怠実績F.企業CD = :kigyoCode
  AND B_勤怠実績F.社員CD = :shainCode
  AND B_勤怠実績F.年月日 = :nengappi
  AND ISNULL(B_勤怠実績F.出勤時間, '') <> ''
  AND ISNULL(B_勤怠実績F.退勤時間, '') <> ''
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode', $shainCode);
        $stmt->bindStrValue('nengappi', $nengappi);
        return $stmt->selectFirstRow();
    }

    /**
     * 応援データリストを取得する(ページングあり)
     *
     * @param array      $criteria 検索条件
     * @param PagingItem $pagingData
     * @return PagingItem 応援データリスト
     * @throws AspitDatabaseException
     */
    public function selectOuenPagingItem(array $criteria, PagingItem $pagingData): PagingItem
    {
        $stmt = $this->createOuenDataStatement($criteria);
        return $stmt->selectPageData($pagingData);
    }

    /**
     * 応援データリストを取得する(ページングなし)
     *
     * @param array $criteria 検索条件
     * @return array 応援データリスト
     * @throws AspitDatabaseException
     */
    public function selectOuenDataList(array $criteria): array
    {
        $stmt = $this->createOuenDataStatement($criteria);
        return $stmt->selectArrayData();
    }


    /**
     * 応援データリストを取得するステートメントを作成する
     *
     * @param array $criteria        検索条件
     *                               ['kigyoCode'         =>'企業CD',
     *                               'showErrorDataOnly'  =>'エラーデータのみ表示チェックボックス',
     *                               'errorData'          =>'応援先部署不明エラーデータ',
     *                               'searchConditions'   =>'検索条件',
     *                               'targetDate'         =>'対象期間',
     *                               'targetDateFrom'     =>'対象期間(FROM)',
     *                               'targetDateTo'       =>'対象期間(TO)',
     *                               'inputTenpo'         =>'入力店舗',
     *                               'employee'           =>'従業員',
     *                               'employeeCode'       =>'従業員CD',
     *                               'displayOrder'       =>'表示']
     * @return AspitStatement
     * @throws AspitDatabaseException
     */
    private function createOuenDataStatement(array $criteria): AspitStatement
    {
        $sql = <<<SQL
SELECT
  B_応援実績F.企業CD
  , B_応援実績F.社員CD
  , M_店舗部署設定.部署CD
  , B_応援実績F.年月日
  , ISNULL(M_社員.氏名, '') AS 氏名
  , ISNULL(M_社員.社員区分, 0) AS 社員区分
  , B_勤怠実績F.出勤時間
  , B_勤怠実績F.退勤時間
  , ISNULL(応援元店舗.店舗名称, '') AS 応援元店舗名
  , M_部署.部署名称 AS 応援元部署名
  , M_店舗.店舗CD AS 応援先店舗コード
  , M_部署.部署CD AS 応援先部署コード
  , ISNULL(M_店舗.店舗名称, '') AS 応援先店舗名
  , ISNULL(M_部署.部署名称, '') AS 応援先部署名
  , CASE WHEN B_応援実績F.応援開始時間 = '99:99' THEN '' ELSE B_応援実績F.応援開始時間 END AS 応援開始時間
  , CASE WHEN B_応援実績F.応援終了時間 = '99:99' THEN '' ELSE B_応援実績F.応援終了時間 END AS 応援終了時間
  , ISNULL(B_応援実績F.実労働時間, 0) AS 応援時間
  , M_社員.交通費 AS 社員交通費
  , B_応援実績F.応援交通費 AS 応援交通費
  , B_応援実績F.交通費支払元
  , B_応援実績F.ｶｳﾝﾄ1
  , B_応援実績F.ｶｳﾝﾄ2
  , B_応援実績F.ｶｳﾝﾄ3
  , B_応援実績F.ｶｳﾝﾄ4
  , B_応援実績F.ｶｳﾝﾄ5
  , ISNULL(TMP_店舗別勤怠基本.部署管理単位, 0) AS 部署管理単位
  , ISNULL(TMP_店舗別勤怠基本.時間表示方法, 1) AS 時間表示方法
  , RIGHT (B_応援実績F.年月日, 5) AS 日付
  , LEFT (DateName(WEEKDAY, CAST(B_応援実績F.年月日 AS DATETIME)), 1) AS 曜日
  , CASE WHEN ISNULL(B_応援実績F.実労働時間, 0) > 0 THEN
        CASE WHEN ISNULL(TMP_店舗別勤怠基本.部署管理単位, 0) = 1 AND M_店舗部署設定.部署CD IS NULL THEN 'record-cell-error-ouen'
        ELSE '' END
    ELSE 'record-cell-error-data'
    END AS 表示用明細行クラス名
  , CASE WHEN EXISTS (SELECT * FROM M_祝祭日 AS M_祝祭日 WITH(NOLOCK) WHERE M_祝祭日.年月日 = B_応援実績F.年月日) THEN 'holiday'
    ELSE CASE WHEN DatePart(WEEKDAY, CAST(B_応援実績F.年月日 AS DATETIME)) = 7 THEN 'saturday'
         WHEN DatePart(WEEKDAY, CAST(B_応援実績F.年月日 AS DATETIME)) = 1 THEN 'sunday'
         ELSE '' END
    END AS 表示用曜日クラス名
  , 応援元店舗.店舗CD AS 応援元店舗コード
  , M_社員.表示用社員CD
FROM B_応援実績F WITH(NOLOCK)
  INNER JOIN B_勤怠実績F WITH(NOLOCK)
    ON B_勤怠実績F.企業CD = B_応援実績F.企業CD
    AND B_勤怠実績F.社員CD = B_応援実績F.社員CD
    AND B_勤怠実績F.年月日 = B_応援実績F.年月日
  INNER JOIN [M_社員] AS M_社員 WITH(NOLOCK)
    ON M_社員.企業CD = B_応援実績F.企業CD
    AND M_社員.社員CD = B_応援実績F.社員CD
  INNER JOIN [M_店舗] AS M_店舗 WITH(NOLOCK)
    ON M_店舗.企業CD = B_応援実績F.企業CD
    AND M_店舗.店舗CD = B_応援実績F.店舗CD
  LEFT JOIN [M_部署] AS M_部署 WITH(NOLOCK)
    ON M_部署.企業CD = B_応援実績F.企業CD
    AND M_部署.部署CD = B_応援実績F.部署CD
  LEFT JOIN [M_店舗] AS 応援元店舗 WITH(NOLOCK)
    ON 応援元店舗.企業CD = B_勤怠実績F.企業CD
    AND 応援元店舗.店舗CD = B_勤怠実績F.店舗CD
  LEFT JOIN [TMP_店舗別勤怠基本] AS TMP_店舗別勤怠基本 WITH(NOLOCK)
    ON B_応援実績F.企業CD = TMP_店舗別勤怠基本.企業CD
    AND B_応援実績F.店舗CD = TMP_店舗別勤怠基本.店舗CD
  LEFT JOIN [M_店舗部署設定] AS M_店舗部署設定 WITH(NOLOCK)
    ON B_応援実績F.企業CD = M_店舗部署設定.企業CD
    AND B_応援実績F.店舗CD = M_店舗部署設定.店舗CD
    AND B_応援実績F.部署CD = M_店舗部署設定.部署CD
  LEFT JOIN [M_従業員別応援先店舗] AS M_従業員別応援先店舗 WITH(NOLOCK)
    ON B_応援実績F.企業CD = M_従業員別応援先店舗.企業CD
    AND B_応援実績F.社員CD = M_従業員別応援先店舗.社員CD
    AND B_応援実績F.店舗CD = M_従業員別応援先店舗.応援先店舗CD
SQL;
        if ($this->getAspitSession()->workUserType() !== UserType::TENPO) {
            $sql .= ' INNER JOIN ( '
                . $this->getSelectedTenpoSubQuery($criteria['fcMode'], TenpoKubun::ALL, $criteria['baseDate'], 'prefix')
                . ' ) 抽出店舗';
            if ($criteria['inputTenpo'] === self::INPUT_TENPO_OUEN_MOTO) {
                //入力店舗：応援元
                $sql .= ' ON 抽出店舗.企業CD = 応援元店舗.企業CD';
                $sql .= ' AND 抽出店舗.店舗CD = 応援元店舗.店舗CD';
            } else {
                //入力店舗：応援先
                $sql .= ' ON 抽出店舗.企業CD = B_応援実績F.企業CD';
                $sql .= ' AND 抽出店舗.店舗CD = B_応援実績F.店舗CD';
            }
        }
        $sql .= ' WHERE B_応援実績F.企業CD = :kigyoCode';
        if ($criteria['isMeisai']) {
            //明細表示処理の場合
            if ($this->getAspitSession()->workUserType() === UserType::TENPO || $criteria['tenpoPkey'] !== '0') {
                //店舗ログオン時 または 店舗選択時
                if ($criteria['inputTenpo'] === self::INPUT_TENPO_OUEN_MOTO) {
                    //入力店舗：応援元
                    $sql .= ' AND 応援元店舗.店舗CD = :tenpoCode';
                } else {
                    //入力店舗：応援先
                    $sql .= ' AND B_応援実績F.店舗CD = :tenpoCode';
                }
                if ($this->getAspitSession()->workUserType() === UserType::TENPO && $criteria['kintaiModifyKubun'] === KintaiMaster::KINTAI_MODIFY_KUBUN_UNMODIFIABLE) {
                    $sql .= ' AND M_社員.社員区分 <> 0';
                }
            }
            if ($criteria['showErrorDataOnly'] === self::SHOW_ERROR_DATA_ONLY_UNCHECKED) {
                //エラーデータのみ表示：未選択
                if ($criteria['searchConditions'] === self::TARGET_PERIOD_GETSUDO) {
                    //検索条件：月度
                    //従業員によりテーブルの項目を分岐
                    if ($criteria['employee'] === self::SHAIN_KUBUN_PA) {
                        //従業員：PA
                        $shimeDay = 'TMP_店舗別勤怠基本.締日PA';
                        $getsudoFlag = 'TMP_店舗別勤怠基本.月度ﾌﾗｸﾞPA';
                    } else {
                        $shimeDay = 'TMP_店舗別勤怠基本.締日';
                        $getsudoFlag = 'TMP_店舗別勤怠基本.月度ﾌﾗｸﾞ';
                    }
                    $sql .= <<<PARTS_1
 AND B_応援実績F.年月日 >= (
     CASE $shimeDay WHEN 99 THEN :targetGetsudo_1 + '/01'
     ELSE CASE $getsudoFlag WHEN 0
          THEN REPLACE(LEFT(CONVERT(VARCHAR, DATEADD(dd, 1, CAST(:targetGetsudo_2 + '/' + CAST($shimeDay AS VARCHAR) AS DATETIME)), 111), 10), '-', '/')
          ELSE REPLACE(LEFT(CONVERT(VARCHAR, DATEADD(dd, 1, CAST(:targetGetsudoPrev + '/' + CAST($shimeDay AS VARCHAR) AS DATETIME)), 111), 10), '-', '/')
          END
     END
 )
 AND B_応援実績F.年月日 <= (
     CASE $shimeDay WHEN 99 THEN REPLACE(LEFT(CONVERT(VARCHAR, DATEADD(dd, - 1, CAST(:targetGetsudoNext_1 + '/01' AS DATETIME)), 111), 10), '-', '/')
     ELSE CASE $getsudoFlag WHEN 0
          THEN :targetGetsudoNext_2 + '/' + RIGHT('0' + CAST($shimeDay AS VARCHAR), 2)
          ELSE :targetGetsudo_3 + '/' + RIGHT('0' + CAST($shimeDay AS VARCHAR), 2)
          END
     END
 )
PARTS_1;
                } else {
                    //検索条件：日付
                    $sql .= ' AND B_応援実績F.年月日 = :targetDate';
                }
                if ($criteria['employee'] === self::SHAIN_KUBUN_SHAIN) {
                    //従業員：社員
                    $sql .= ' AND M_社員.社員区分 = 0';
                } elseif ($criteria['employee'] === self::SHAIN_KUBUN_PA) {
                    //従業員：PA
                    $sql .= ' AND M_社員.社員区分 <> 0';
                }
                if ($criteria['employeeCode'] !== '') {
                    //従業員CDのテキストボックス
                    $sql .= ' AND M_社員.表示用社員CD = :employeeCode';
                }
            } else {
                //エラーデータのみ表示：選択
                if ($criteria['errorData'] === self::ERROR_DATA_INCLUDED) {
                    //応援先部署不明エラーデータ：含む
                    $sql .= <<<PARTS_2
 AND (
     B_応援実績F.実労働時間 = 0
     OR (
         ISNULL(TMP_店舗別勤怠基本.部署管理単位, 0) = 1
         AND M_店舗部署設定.部署CD IS NULL
         AND B_応援実績F.年月日 >= :targetDateFrom_1
         AND B_応援実績F.年月日 <= :targetDateTo_1
     )
 )
PARTS_2;
                } else {
                    //応援先部署不明エラーデータ：含まない
                    $sql .= ' AND B_応援実績F.実労働時間 = 0';
                }
                $sql .= ' AND B_応援実績F.年月日 > CASE WHEN M_社員.社員区分 = 0 THEN :kintaiShimeDay ELSE :kintaiShimeDayPA END';
                $sql .= ' AND B_応援実績F.年月日 >= :targetDateFrom_2';
                $sql .= ' AND B_応援実績F.年月日 <= :targetDateTo_2';
            }
            if ($criteria['displayOrder'] === self::DISPLAY_ORDER_DATE) {
                //表示：日付順
                $sql .= ' ORDER BY B_応援実績F.年月日,M_社員.表示用社員CD,B_応援実績F.応援開始時間,B_応援実績F.店舗CD,B_応援実績F.部署CD';
            } else {
                //表示：従業員順
                $sql .= ' ORDER BY M_社員.表示用社員CD,B_応援実績F.年月日,B_応援実績F.応援開始時間,B_応援実績F.店舗CD,B_応援実績F.部署CD';
            }

        } else {
            //応援設定レイヤ表示処理の場合
            if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
                //店舗ログオン時
                if ($criteria['inputTenpo'] === self::INPUT_TENPO_OUEN_MOTO) {
                    //入力店舗：応援元
                    $sql .= ' AND 応援元店舗.店舗CD = :tenpoCode';
                } else {
                    //入力店舗：応援先
                    $sql .= ' AND B_応援実績F.店舗CD = :tenpoCode';
                }
            }
            $sql .= ' AND B_応援実績F.年月日 = :nengappi'
                . ' AND B_応援実績F.社員CD = :shainCode'
                . ' ORDER BY B_応援実績F.応援開始時間';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($this->getAspitSession()->workUserType() !== UserType::TENPO) {
            $this->bindSelectedTenpoValue($stmt, $criteria['fcMode'], TenpoKubun::ALL, $criteria['baseDate'], 'prefix');
        }
        $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        if ($criteria['isMeisai']) {
            //明細表示処理の場合
            if ($this->getAspitSession()->workUserType() === UserType::TENPO || $criteria['tenpoPkey'] !== '0') {
                $stmt->bindIntValue('tenpoCode', $criteria['tenpoCode']);
            }
            if ($criteria['showErrorDataOnly'] === self::SHOW_ERROR_DATA_ONLY_UNCHECKED) {
                //エラーデータのみ表示：未選択
                if ($criteria['searchConditions'] === self::TARGET_PERIOD_GETSUDO) {
                    //検索条件：月度
                    $stmt->bindStrValue('targetGetsudo_1', $criteria['targetGetsudo']);
                    $stmt->bindStrValue('targetGetsudo_2', $criteria['targetGetsudo']);
                    $stmt->bindStrValue('targetGetsudo_3', $criteria['targetGetsudo']);
                    $stmt->bindStrValue('targetGetsudoPrev', $criteria['targetGetsudoPrev']);
                    $stmt->bindStrValue('targetGetsudoNext_1', $criteria['targetGetsudoNext']);
                    $stmt->bindStrValue('targetGetsudoNext_2', $criteria['targetGetsudoNext']);
                } else {
                    //検索条件：日付
                    $stmt->bindStrValue('targetDate', $criteria['targetDate']);
                }
                if ($criteria['employeeCode'] !== '') {
                    //従業員CDのテキストボックス
                    $stmt->bindIntValue('employeeCode', $criteria['employeeCode']);
                }
            } else {
                //エラーデータのみ表示：選択
                if ($criteria['errorData'] === self::ERROR_DATA_INCLUDED) {
                    //応援先部署不明エラーデータ：含む
                    $stmt->bindStrValue('targetDateFrom_1', $criteria['targetDateFrom']);
                    $stmt->bindStrValue('targetDateTo_1', $criteria['targetDateTo']);
                }
                $stmt->bindStrValue('kintaiShimeDay', $criteria['kintaiShimeDay']);
                $stmt->bindStrValue('kintaiShimeDayPA', $criteria['kintaiShimeDayPA']);
                $stmt->bindStrValue('targetDateFrom_2', $criteria['targetDateFrom']);
                $stmt->bindStrValue('targetDateTo_2', $criteria['targetDateTo']);
            }
        } else {
            //応援設定レイヤ表示処理の場合
            $stmt->bindStrValue('nengappi', $criteria['nengappi']);
            $stmt->bindIntValue('shainCode', $criteria['shainCode']);
            if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
                //店舗ログオン時
                $stmt->bindIntValue('tenpoCode', $this->getAspitSession()->workBrcCode());
            }
        }
        return $stmt;
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]レコード削除処理。
     *
     * @param string $createDateTime [WB_勤怠実績ﾃﾞｰﾀ更新F].[作成日時]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteTranData(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].WB_勤怠実績ﾃﾞｰﾀ更新F
WHERE [dbo].WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime
AND [dbo].WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitID
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * 勤怠データの[WB_勤怠実績ﾃﾞｰﾀ更新F]レコード登録処理。
     *
     * @param array $criteria        登録条件
     *                               ['updateDateTime' =>'[WB_勤怠実績ﾃﾞｰﾀ更新F].[作成日時]',
     *                               'kigyoCode'       =>'企業CD',
     *                               'ouenMotoTenpo'   =>'店舗CD',
     *                               'employee'        =>'社員CD',
     *                               'targetDate'      =>'年月日',
     *                               'shoriMode'       =>'処理モード（登録 or 削除）']
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException なぜか登録件数が０の時
     */
    public function insertTranKintaiData(array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO WB_勤怠実績ﾃﾞｰﾀ更新F (
作成日時
, AspitID
, 対象ﾌﾗｸﾞ
, 応援ﾌﾗｸﾞ
, 勤怠ﾁｪｯｸ区分
, 確認ﾌﾗｸﾞ
, 企業CD
, FCｵｰﾅｰ企業CD
, ＦＣ店舗設定
, 社員CD
, 氏名
, 社員区分
, 年月日
, 適用区分
, 祝祭日ﾌﾗｸﾞ
, 店舗CD
, 部署CD
, 業態CD
, 勤務区分
, 出勤ﾌﾗｸﾞ
, 打刻出勤時間
, 打刻退勤時間
, 打刻休憩1開始時間
, 打刻休憩1終了時間
, 打刻休憩2開始時間
, 打刻休憩2終了時間
, 打刻休憩3開始時間
, 打刻休憩3終了時間
, 出勤時間
, 退勤時間
, 休憩1開始時間
, 休憩1終了時間
, 休憩2開始時間
, 休憩2終了時間
, 休憩3開始時間
, 休憩3終了時間
, 実労働時間
, 単価1時間
, 単価2時間
, 単価3時間
, 単価4時間
, 休憩1時間
, 休憩2時間
, 休憩3時間
, ｶｳﾝﾄ1
, ｶｳﾝﾄ2
, ｶｳﾝﾄ3
, ｶｳﾝﾄ4
, ｶｳﾝﾄ5
, 応援区分
, 応援ﾃﾞｰﾀﾌﾗｸﾞ
, 応援先店舗CD
, 応援先部署CD
, 応援先業態CD
, 応援先FCｵｰﾅｰ企業CD
, 応援交通費
, 交通費支払元
, 勤怠締集計
, 勤怠締企業
, 勤怠締店舗
, 勤怠ｺﾝﾄﾛｰﾙ企業
, 勤怠ｺﾝﾄﾛｰﾙ店舗
, WEB修正区分
, 店舗確認済
, 打刻差異
, 出勤時間まるめ
, 休憩時間まるめ
, 日付切替時刻
, ｼﾌﾄ反映ﾌﾗｸﾞ
, ｼﾌﾄ反映済
, 退勤時間まるめ
, 交通費区分
, 社員交通費
, 自店交通費
, 交通費加算区分
, 修正ﾌﾗｸﾞ
, 部署管理単位
, 時間表示方法
, 交通費変更フラグ
, 応援交通費変更フラグ
, 交通費支払元変更フラグ
, 打刻なしﾌﾗｸﾞ
, 再計算対象ﾌﾗｸﾞ
, 所定内残業時間
, 遅刻早退時間
, 調整金額1
, 調整金額2
, 調整金額3
, 備考
, 表示用社員CD
, 基本単価
, 時間帯1単価
, 時間帯2単価
, 時間帯3単価
, 時間帯4単価
, 残業単価
, 休出単価
, ﾏｽﾀ単価
, ﾏｽﾀ1単価
, ﾏｽﾀ2単価
, ﾏｽﾀ3単価
, ﾏｽﾀ4単価
, ﾕｰｻﾞID
)
SELECT
:createDateTime
, :aspitID
, 1 AS 対象ﾌﾗｸﾞ
, 0 AS 応援ﾌﾗｸﾞ
, M_企業修正.勤怠確認区分 AS 勤怠ﾁｪｯｸ区分
, B_勤怠実績F.確認ﾌﾗｸﾞ AS 確認ﾌﾗｸﾞ
, B_勤怠実績F.企業CD AS 企業CD
, M_店舗.FCｵｰﾅｰ企業CD AS FCｵｰﾅｰ企業CD
, M_企業修正.ＦＣ店舗設定 AS ＦＣ店舗設定
, B_勤怠実績F.社員CD AS 社員CD
, M_社員.氏名 AS 氏名
, M_社員.社員区分 AS 社員区分
, B_勤怠実績F.年月日 AS 年月日
, ISNULL(TMP_日別店舗別単価時間設定.適用区分, 0) AS 適用区分
, CASE WHEN EXISTS (SELECT * FROM [M_祝祭日] AS M_祝祭日 WHERE M_祝祭日.年月日 = B_勤怠実績F.年月日) THEN 1 ELSE 0 END AS 祝祭日ﾌﾗｸﾞ
, B_勤怠実績F.店舗CD AS 店舗CD
, B_勤怠実績F.部署CD AS 部署CD
, M_店舗.業態CD AS 業態CD
, B_勤怠実績F.勤務区分 AS 勤務区分
, M_勤怠基本勤務区分設定.種別 AS 出勤ﾌﾗｸﾞ
, B_勤怠実績F.打刻出勤時間 AS 打刻出勤時間
, B_勤怠実績F.打刻退勤時間 AS 打刻退勤時間
, B_勤怠実績F.打刻休憩1開始時間 AS 打刻休憩1開始時間
, B_勤怠実績F.打刻休憩1終了時間 AS 打刻休憩1終了時間
, B_勤怠実績F.打刻休憩2開始時間 AS 打刻休憩2開始時間
, B_勤怠実績F.打刻休憩2終了時間 AS 打刻休憩2終了時間
, B_勤怠実績F.打刻休憩3開始時間 AS 打刻休憩3開始時間
, B_勤怠実績F.打刻休憩3終了時間 AS 打刻休憩3終了時間
, B_勤怠実績F.出勤時間 AS 出勤時間
, B_勤怠実績F.退勤時間 AS 退勤時間
, B_勤怠実績F.休憩1開始時間 AS 休憩1開始時間
, B_勤怠実績F.休憩1終了時間 AS 休憩1終了時間
, B_勤怠実績F.休憩2開始時間 AS 休憩2開始時間
, B_勤怠実績F.休憩2終了時間 AS 休憩2終了時間
, B_勤怠実績F.休憩3開始時間 AS 休憩3開始時間
, B_勤怠実績F.休憩3終了時間 AS 休憩3終了時間
, B_勤怠実績F.実労働時間 AS 実労働時間
, B_勤怠実績F.単価1時間 AS 単価1時間
, B_勤怠実績F.単価2時間 AS 単価2時間
, B_勤怠実績F.単価3時間 AS 単価3時間
, B_勤怠実績F.単価4時間 AS 単価4時間
, B_勤怠実績F.休憩1時間 AS 休憩1時間
, B_勤怠実績F.休憩2時間 AS 休憩2時間
, B_勤怠実績F.休憩3時間 AS 休憩3時間
, B_勤怠実績F.ｶｳﾝﾄ1 AS ｶｳﾝﾄ1
, B_勤怠実績F.ｶｳﾝﾄ2 AS ｶｳﾝﾄ2
, B_勤怠実績F.ｶｳﾝﾄ3 AS ｶｳﾝﾄ3
, B_勤怠実績F.ｶｳﾝﾄ4 AS ｶｳﾝﾄ4
, B_勤怠実績F.ｶｳﾝﾄ5 AS ｶｳﾝﾄ5
, M_社員.応援区分 AS 応援区分
, CASE WHEN :shoriMode = 'delete' THEN 0 ELSE 1 END AS 応援ﾃﾞｰﾀﾌﾗｸﾞ
, 0 AS 応援先店舗CD
, 0 AS 応援先部署CD
, M_店舗.業態CD AS 応援先業態CD
, M_店舗.FCｵｰﾅｰ企業CD AS 応援先FCｵｰﾅｰ企業CD
, 0 AS 応援交通費
, 0 AS 交通費支払元
, CASE WHEN B_勤怠実績締集計F.年月 IS NULL THEN 0 ELSE 1 END AS 勤怠締集計
, CASE WHEN
      CASE WHEN M_社員.社員区分 = 0
      THEN B_勤怠実績締F_企業.締年月度
      ELSE B_勤怠実績締F_企業.締年月度PA END IS NULL
  THEN 0
  ELSE 1 END AS 勤怠締企業
, CASE WHEN
      CASE WHEN M_社員.社員区分 = 0
      THEN B_勤怠実績締F_店舗.締年月度
      ELSE B_勤怠実績締F_店舗.締年月度PA END IS NULL
  THEN 0
  ELSE 1 END AS 勤怠締店舗
, CASE WHEN B_勤怠実績F.年月日 <= M_勤怠ｺﾝﾄﾛｰﾙ_企業.日付 THEN 0 ELSE 1 END AS 勤怠ｺﾝﾄﾛｰﾙ企業
, CASE WHEN B_勤怠実績F.年月日 <= M_勤怠ｺﾝﾄﾛｰﾙ_店舗.日付 THEN 0 ELSE 1 END AS 勤怠ｺﾝﾄﾛｰﾙ店舗
, CASE WHEN :workUserType = :userTypeTenpo THEN TMP_店舗別勤怠基本.WEB修正区分 ELSE 0 END AS WEB修正区分
, CASE WHEN
      CASE WHEN M_社員.社員区分 = 0
      THEN B_勤怠実績確認F.確認日時
      ELSE B_勤怠実績確認F.確認日時PA END IS NULL
  THEN 1
  ELSE 0 END AS 店舗確認済
, B_勤怠実績F.修正ﾌﾗｸﾞ AS 打刻差異
, TMP_店舗別勤怠基本.出勤時間まるめ分 AS 出勤時間まるめ
, TMP_店舗別勤怠基本.休憩時間まるめ分 AS 休憩時間まるめ
, TMP_店舗別勤怠基本.日付切替時刻 AS 日付切替時刻
, TMP_店舗別勤怠基本.ｼﾌﾄ反映ﾌﾗｸﾞ AS ｼﾌﾄ反映ﾌﾗｸﾞ
, 0 AS ｼﾌﾄ反映済
, TMP_店舗別勤怠基本.退勤時間まるめ分 AS 退勤時間まるめ
, M_社員.交通費区分 AS 交通費区分
, M_社員.交通費 AS 社員交通費
, :trafficCost_1 AS 自店交通費
, TMP_店舗別勤怠基本.交通費加算区分 AS 交通費加算区分
, B_勤怠実績F.修正ﾌﾗｸﾞ AS 修正ﾌﾗｸﾞ
, TMP_店舗別勤怠基本.部署管理単位 AS 部署管理単位
, TMP_店舗別勤怠基本.時間表示方法 AS 時間表示方法
, CASE WHEN M_社員.交通費区分 = 0 THEN
    0
  ELSE
    CASE WHEN B_勤怠実績F.交通費変更ﾌﾗｸﾞ = 1 THEN
      1
    ELSE
      CASE WHEN B_勤怠実績F.交通費 = :trafficCost_2 THEN 0 ELSE 1 END
    END
  END AS 交通費変更フラグ
, 0 AS 応援交通費変更フラグ
, 0 AS 交通費支払元変更フラグ
, B_勤怠実績F.打刻なしﾌﾗｸﾞ
, 1 AS 再計算対象ﾌﾗｸﾞ
, B_勤怠実績F.所定内残業時間
, B_勤怠実績F.遅刻早退時間 AS 遅刻早退時間
, B_勤怠実績F.調整金額1 AS 調整金額1
, B_勤怠実績F.調整金額2 AS 調整金額2
, B_勤怠実績F.調整金額3 AS 調整金額3
, B_勤怠実績F.備考 AS 備考
, B_勤怠実績F.表示用社員CD
, B_勤怠実績F.基本単価
, B_勤怠実績F.時間帯1単価
, B_勤怠実績F.時間帯2単価
, B_勤怠実績F.時間帯3単価
, B_勤怠実績F.時間帯4単価
, B_勤怠実績F.残業単価
, B_勤怠実績F.休出単価
, B_勤怠実績F.ﾏｽﾀ単価
, B_勤怠実績F.ﾏｽﾀ1単価
, B_勤怠実績F.ﾏｽﾀ2単価
, B_勤怠実績F.ﾏｽﾀ3単価
, B_勤怠実績F.ﾏｽﾀ4単価
, :userId
FROM B_勤怠実績F WITH(NOLOCK)
  INNER JOIN [M_社員] AS M_社員 WITH(NOLOCK)
    ON M_社員.企業CD = B_勤怠実績F.企業CD
    AND M_社員.社員CD = B_勤怠実績F.社員CD
  INNER JOIN [M_店舗] AS M_店舗 WITH(NOLOCK)
    ON M_店舗.企業CD = B_勤怠実績F.企業CD
    AND M_店舗.店舗CD = B_勤怠実績F.店舗CD
  LEFT JOIN [M_企業修正] AS M_企業修正 WITH(NOLOCK)
    ON M_企業修正.企業CD = B_勤怠実績F.企業CD
  LEFT JOIN B_勤怠実績締F AS B_勤怠実績締F_企業 WITH(NOLOCK)
    ON B_勤怠実績締F_企業.企業CD = B_勤怠実績F.企業CD
    AND B_勤怠実績締F_企業.店舗CD = 0
  LEFT JOIN B_勤怠実績締F AS B_勤怠実績締F_店舗 WITH(NOLOCK)
    ON B_勤怠実績締F_店舗.企業CD = B_勤怠実績F.企業CD
    AND B_勤怠実績締F_店舗.店舗CD = :tenpoCode_1
  LEFT JOIN [M_勤怠ｺﾝﾄﾛｰﾙ] AS M_勤怠ｺﾝﾄﾛｰﾙ_企業 WITH(NOLOCK)
    ON M_勤怠ｺﾝﾄﾛｰﾙ_企業.企業CD = B_勤怠実績F.企業CD
    AND M_勤怠ｺﾝﾄﾛｰﾙ_企業.店舗CD = 0
    AND M_勤怠ｺﾝﾄﾛｰﾙ_企業.PA識別ﾌﾗｸﾞ = :shainFlag_1
  LEFT JOIN [M_勤怠ｺﾝﾄﾛｰﾙ] AS M_勤怠ｺﾝﾄﾛｰﾙ_店舗 WITH(NOLOCK)
    ON M_勤怠ｺﾝﾄﾛｰﾙ_店舗.企業CD = B_勤怠実績F.企業CD
    AND M_勤怠ｺﾝﾄﾛｰﾙ_店舗.店舗CD = :tenpoCode_2
    AND M_勤怠ｺﾝﾄﾛｰﾙ_店舗.PA識別ﾌﾗｸﾞ = :shainFlag_2
  LEFT JOIN [M_勤怠基本勤務区分設定] AS M_勤怠基本勤務区分設定 WITH(NOLOCK)
    ON M_勤怠基本勤務区分設定.企業CD = B_勤怠実績F.企業CD
    AND M_勤怠基本勤務区分設定.区分 = B_勤怠実績F.勤務区分
  LEFT JOIN B_勤怠実績締集計F WITH(NOLOCK)
    ON B_勤怠実績締集計F.企業CD = B_勤怠実績F.企業CD
    AND B_勤怠実績締集計F.適用区分 = B_勤怠実績F.適用区分
    AND B_勤怠実績締集計F.年月 = LEFT(B_勤怠実績F.年月日,7)
    AND B_勤怠実績締集計F.社員CD = B_勤怠実績F.社員CD
  LEFT JOIN B_勤怠実績確認F WITH(NOLOCK)
    ON B_勤怠実績確認F.企業CD = B_勤怠実績F.企業CD
    AND B_勤怠実績確認F.店舗CD = B_勤怠実績F.店舗CD
  LEFT JOIN TMP_店舗別勤怠基本 AS TMP_店舗別勤怠基本 WITH(NOLOCK)
    ON TMP_店舗別勤怠基本.企業CD = B_勤怠実績F.企業CD
    AND TMP_店舗別勤怠基本.店舗CD = B_勤怠実績F.店舗CD
  LEFT JOIN B_期間別有休残F WITH(NOLOCK)
    ON B_期間別有休残F.企業CD = B_勤怠実績F.企業CD
    AND B_期間別有休残F.社員CD = B_勤怠実績F.社員CD
    AND B_期間別有休残F.開始日 <= B_勤怠実績F.年月日
    AND B_期間別有休残F.終了日 >= B_勤怠実績F.年月日
  LEFT JOIN TMP_日別店舗別単価時間設定 WITH(NOLOCK)
    ON TMP_日別店舗別単価時間設定.企業CD = B_勤怠実績F.企業CD
    AND TMP_日別店舗別単価時間設定.店舗CD = B_勤怠実績F.店舗CD
    AND TMP_日別店舗別単価時間設定.年月日 = B_勤怠実績F.年月日
WHERE
   B_勤怠実績F.企業CD = :kigyoCode
   AND B_勤怠実績F.社員CD = :shainCode
   AND B_勤怠実績F.年月日 = :nengappi
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $criteria['updateDateTime']);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        $stmt->bindIntValue('tenpoCode_1', $criteria['ouenMotoTenpo']);
        $stmt->bindIntValue('tenpoCode_2', $criteria['ouenMotoTenpo']);
        $stmt->bindIntValue('shainCode', $criteria['employee']);
        $stmt->bindStrValue('nengappi', $criteria['targetDate']);
        $stmt->bindStrValue('shoriMode', $criteria['shoriMode']);
        $stmt->bindStrValue('shainFlag_1', $criteria['shainFlag']);
        $stmt->bindStrValue('shainFlag_2', $criteria['shainFlag']);
        $stmt->bindIntValue('trafficCost_1', $criteria['trafficCost']);
        $stmt->bindIntValue('trafficCost_2', $criteria['trafficCost']);
        $stmt->bindStrValue('workUserType', $this->getAspitSession()->workUserType());
        $stmt->bindStrValue('userTypeTenpo', UserType::TENPO);

        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * 応援データの[WB_勤怠実績ﾃﾞｰﾀ更新F]レコード登録処理。
     *
     * @param array $criteria        登録条件
     *                               ['updateDateTime' =>'[WB_勤怠実績ﾃﾞｰﾀ更新F].[作成日時]',
     *                               'kigyoCode'       =>'企業CD',
     *                               'ouenMotoTenpo'   =>'店舗CD',
     *                               'employee'        =>'社員CD',
     *                               'targetDate'      =>'年月日']
     * @param array $data            [WB_勤怠実績ﾃﾞｰﾀ更新F]に登録する項目を保持する配列
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertTranOuenData(array $criteria, array $data): int
    {
        //SQL構築
        /** @noinspection SqlResolve */
        $sql = <<<SQL
INSERT INTO WB_勤怠実績ﾃﾞｰﾀ更新F (
作成日時
, AspitID
, 対象ﾌﾗｸﾞ
, 応援ﾌﾗｸﾞ
, 勤怠ﾁｪｯｸ区分
, 確認ﾌﾗｸﾞ
, 企業CD
, FCｵｰﾅｰ企業CD
, ＦＣ店舗設定
, 社員CD
, 氏名
, 社員区分
, 年月日
, 適用区分
, 祝祭日ﾌﾗｸﾞ
, 店舗CD
, 部署CD
, 業態CD
, 勤務区分
, 出勤ﾌﾗｸﾞ
, 打刻出勤時間
, 打刻退勤時間
, 出勤時間
, 退勤時間
, 実労働時間
, 単価1時間
, 単価2時間
, 単価3時間
, 単価4時間
, ｶｳﾝﾄ1
, ｶｳﾝﾄ2
, ｶｳﾝﾄ3
, ｶｳﾝﾄ4
, ｶｳﾝﾄ5
, 応援区分
, 応援ﾃﾞｰﾀﾌﾗｸﾞ
, 応援先店舗CD
, 応援先部署CD
, 応援先業態CD
, 応援先FCｵｰﾅｰ企業CD
, 応援交通費
, 交通費支払元
, 勤怠締集計
, 勤怠締企業
, 勤怠締店舗
, 勤怠ｺﾝﾄﾛｰﾙ企業
, 勤怠ｺﾝﾄﾛｰﾙ店舗
, WEB修正区分
, 店舗確認済
, 打刻差異
, 出勤時間まるめ
, 休憩時間まるめ
, 日付切替時刻
, ｼﾌﾄ反映ﾌﾗｸﾞ
, ｼﾌﾄ反映済
, 退勤時間まるめ
, 交通費区分
, 社員交通費
, 自店交通費
, 交通費加算区分
, 修正ﾌﾗｸﾞ
, 部署管理単位
, 時間表示方法
, 交通費変更フラグ
, 応援交通費変更フラグ
, 交通費支払元変更フラグ
, 打刻なしﾌﾗｸﾞ
, 再計算対象ﾌﾗｸﾞ
, 表示用社員CD
, 基本単価
, 時間帯1単価
, 時間帯2単価
, 時間帯3単価
, 時間帯4単価
, 残業単価
, 休出単価
, ﾏｽﾀ単価
, ﾏｽﾀ1単価
, ﾏｽﾀ2単価
, ﾏｽﾀ3単価
, ﾏｽﾀ4単価
, ﾕｰｻﾞID
)
SELECT
:createDateTime
, :aspitID
, 1 AS 対象ﾌﾗｸﾞ
, 1 AS 応援ﾌﾗｸﾞ
, M_企業修正.勤怠確認区分 AS 勤怠ﾁｪｯｸ区分
, B_勤怠実績F.確認ﾌﾗｸﾞ AS 確認ﾌﾗｸﾞ
, B_勤怠実績F.企業CD AS 企業CD
, M_店舗.FCｵｰﾅｰ企業CD AS FCｵｰﾅｰ企業CD
, M_企業修正.ＦＣ店舗設定 AS ＦＣ店舗設定
, B_勤怠実績F.社員CD AS 社員CD
, M_社員.氏名 AS 氏名
, M_社員.社員区分 AS 社員区分
, B_勤怠実績F.年月日 AS 年月日
, ISNULL(TMP_日別店舗別単価時間設定.適用区分, 0) AS 適用区分
, CASE WHEN EXISTS (SELECT * FROM [M_祝祭日] AS M_祝祭日 WHERE M_祝祭日.年月日 = B_勤怠実績F.年月日) THEN 1 ELSE 0 END AS 祝祭日ﾌﾗｸﾞ
, B_勤怠実績F.店舗CD AS 店舗CD
, B_勤怠実績F.部署CD AS 部署CD
, M_店舗.業態CD AS 業態CD
, B_勤怠実績F.勤務区分 AS 勤務区分
, M_勤怠基本勤務区分設定.種別 AS 出勤ﾌﾗｸﾞ
, B_勤怠実績F.打刻出勤時間 AS 打刻出勤時間
, B_勤怠実績F.打刻退勤時間 AS 打刻退勤時間
, :workStart AS 出勤時間
, :workEnd AS 退勤時間
, B_勤怠実績F.実労働時間 AS 実労働時間
, B_勤怠実績F.単価1時間 AS 単価1時間
, B_勤怠実績F.単価2時間 AS 単価2時間
, B_勤怠実績F.単価3時間 AS 単価3時間
, B_勤怠実績F.単価4時間 AS 単価4時間
, :count1 AS ｶｳﾝﾄ1
, :count2 AS ｶｳﾝﾄ2
, :count3 AS ｶｳﾝﾄ3
, :count4 AS ｶｳﾝﾄ4
, :count5 AS ｶｳﾝﾄ5
, M_社員.応援区分 AS 応援区分
, 1 AS 応援ﾃﾞｰﾀﾌﾗｸﾞ
, :ouenSakiTenpo_1 AS 応援先店舗CD
, :ouenSakiBusho AS 応援先部署CD
, M_店舗.業態CD AS 応援先業態CD
, M_店舗.FCｵｰﾅｰ企業CD AS 応援先FCｵｰﾅｰ企業CD
, :ouenTrafficCost_1 AS 応援交通費
, :trafficCostPaymentMoto_1 AS 交通費支払元
, CASE WHEN B_勤怠実績締集計F.年月 IS NULL THEN 0 ELSE 1 END AS 勤怠締集計
, CASE WHEN
      CASE WHEN M_社員.社員区分 = 0
      THEN B_勤怠実績締F_企業.締年月度
      ELSE B_勤怠実績締F_企業.締年月度PA END IS NULL
  THEN 0
  ELSE 1 END AS 勤怠締企業
, CASE WHEN
      CASE WHEN M_社員.社員区分 = 0
      THEN B_勤怠実績締F_店舗.締年月度
      ELSE B_勤怠実績締F_店舗.締年月度PA END IS NULL
  THEN 0
  ELSE 1 END AS 勤怠締店舗
, CASE WHEN B_勤怠実績F.年月日 <= M_勤怠ｺﾝﾄﾛｰﾙ_企業.日付 THEN 0 ELSE 1 END AS 勤怠ｺﾝﾄﾛｰﾙ企業
, CASE WHEN B_勤怠実績F.年月日 <= M_勤怠ｺﾝﾄﾛｰﾙ_店舗.日付 THEN 0 ELSE 1 END AS 勤怠ｺﾝﾄﾛｰﾙ店舗
, CASE WHEN :workUserType = :userTypeTenpo THEN TMP_店舗別勤怠基本.WEB修正区分 ELSE 0 END AS WEB修正区分
, CASE WHEN
      CASE WHEN M_社員.社員区分 = 0
      THEN B_勤怠実績確認F.確認日時
      ELSE B_勤怠実績確認F.確認日時PA END IS NULL
  THEN 1
  ELSE 0 END AS 店舗確認済
, B_勤怠実績F.修正ﾌﾗｸﾞ AS 打刻差異
, TMP_店舗別勤怠基本.出勤時間まるめ分 AS 出勤時間まるめ
, TMP_店舗別勤怠基本.休憩時間まるめ分 AS 休憩時間まるめ
, TMP_店舗別勤怠基本.日付切替時刻 AS 日付切替時刻
, TMP_店舗別勤怠基本.ｼﾌﾄ反映ﾌﾗｸﾞ AS ｼﾌﾄ反映ﾌﾗｸﾞ
, 0 AS ｼﾌﾄ反映済
, TMP_店舗別勤怠基本.退勤時間まるめ分 AS 退勤時間まるめ
, M_社員.交通費区分 AS 交通費区分
, M_社員.交通費 AS 社員交通費
, B_勤怠実績F.交通費 AS 自店交通費
, TMP_店舗別勤怠基本.交通費加算区分 AS 交通費加算区分
, B_勤怠実績F.修正ﾌﾗｸﾞ AS 修正ﾌﾗｸﾞ
, TMP_店舗別勤怠基本.部署管理単位 AS 部署管理単位
, TMP_店舗別勤怠基本.時間表示方法 AS 時間表示方法
, :isModifiedTrafficCost AS 交通費変更フラグ
, CASE WHEN ISNULL(従業員別応援先店舗.応援交通費,0) = :ouenTrafficCost_2 THEN 0 ELSE 1 END AS 応援交通費変更フラグ
, CASE WHEN 従業員別応援先店舗.交通費支払元 = :trafficCostPaymentMoto_2 THEN 0 ELSE 1 END AS 交通費支払元変更フラグ
, B_勤怠実績F.打刻なしﾌﾗｸﾞ
, 1 AS 再計算対象ﾌﾗｸﾞ
, B_勤怠実績F.表示用社員CD
, B_勤怠実績F.基本単価
, B_勤怠実績F.時間帯1単価
, B_勤怠実績F.時間帯2単価
, B_勤怠実績F.時間帯3単価
, B_勤怠実績F.時間帯4単価
, B_勤怠実績F.残業単価
, B_勤怠実績F.休出単価
, B_勤怠実績F.ﾏｽﾀ単価
, B_勤怠実績F.ﾏｽﾀ1単価
, B_勤怠実績F.ﾏｽﾀ2単価
, B_勤怠実績F.ﾏｽﾀ3単価
, B_勤怠実績F.ﾏｽﾀ4単価
, :userId
FROM B_勤怠実績F WITH(NOLOCK)
  INNER JOIN [M_社員] AS M_社員 WITH(NOLOCK)
    ON M_社員.企業CD = B_勤怠実績F.企業CD
    AND M_社員.社員CD = B_勤怠実績F.社員CD
  INNER JOIN [M_店舗] AS M_店舗 WITH(NOLOCK)
    ON M_店舗.企業CD = B_勤怠実績F.企業CD
    AND M_店舗.店舗CD = B_勤怠実績F.店舗CD
  LEFT JOIN [M_企業修正] AS M_企業修正 WITH(NOLOCK)
    ON M_企業修正.企業CD = B_勤怠実績F.企業CD
  LEFT JOIN B_勤怠実績締F AS B_勤怠実績締F_企業 WITH(NOLOCK)
    ON B_勤怠実績締F_企業.企業CD = B_勤怠実績F.企業CD
    AND B_勤怠実績締F_企業.店舗CD = 0
  LEFT JOIN B_勤怠実績締F AS B_勤怠実績締F_店舗 WITH(NOLOCK)
    ON B_勤怠実績締F_店舗.企業CD = B_勤怠実績F.企業CD
    AND B_勤怠実績締F_店舗.店舗CD = :tenpoCode_1
  LEFT JOIN [M_勤怠ｺﾝﾄﾛｰﾙ] AS M_勤怠ｺﾝﾄﾛｰﾙ_企業 WITH(NOLOCK)
    ON M_勤怠ｺﾝﾄﾛｰﾙ_企業.企業CD = B_勤怠実績F.企業CD
    AND M_勤怠ｺﾝﾄﾛｰﾙ_企業.店舗CD = 0
    AND M_勤怠ｺﾝﾄﾛｰﾙ_企業.PA識別ﾌﾗｸﾞ = :shainFlag_1
  LEFT JOIN [M_勤怠ｺﾝﾄﾛｰﾙ] AS M_勤怠ｺﾝﾄﾛｰﾙ_店舗 WITH(NOLOCK)
    ON M_勤怠ｺﾝﾄﾛｰﾙ_店舗.企業CD = B_勤怠実績F.企業CD
    AND M_勤怠ｺﾝﾄﾛｰﾙ_店舗.店舗CD = :tenpoCode_2
    AND M_勤怠ｺﾝﾄﾛｰﾙ_店舗.PA識別ﾌﾗｸﾞ = :shainFlag_2
  LEFT JOIN [M_勤怠基本勤務区分設定] AS M_勤怠基本勤務区分設定 WITH(NOLOCK)
    ON M_勤怠基本勤務区分設定.企業CD = B_勤怠実績F.企業CD
    AND M_勤怠基本勤務区分設定.区分 = B_勤怠実績F.勤務区分
  LEFT JOIN B_勤怠実績締集計F WITH(NOLOCK)
    ON B_勤怠実績締集計F.企業CD = B_勤怠実績F.企業CD
    AND B_勤怠実績締集計F.適用区分 = B_勤怠実績F.適用区分
    AND B_勤怠実績締集計F.年月 = LEFT(B_勤怠実績F.年月日,7)
    AND B_勤怠実績締集計F.社員CD = B_勤怠実績F.社員CD
  LEFT JOIN B_勤怠実績確認F WITH(NOLOCK)
    ON B_勤怠実績確認F.企業CD = B_勤怠実績F.企業CD
    AND B_勤怠実績確認F.店舗CD = B_勤怠実績F.店舗CD
  LEFT JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)
    ON TMP_店舗別勤怠基本.企業CD = B_勤怠実績F.企業CD
    AND TMP_店舗別勤怠基本.店舗CD = B_勤怠実績F.店舗CD
  LEFT JOIN B_期間別有休残F WITH(NOLOCK)
    ON B_期間別有休残F.企業CD = B_勤怠実績F.企業CD
    AND B_期間別有休残F.社員CD = B_勤怠実績F.社員CD
    AND B_期間別有休残F.開始日 <= B_勤怠実績F.年月日
    AND B_期間別有休残F.終了日 >= B_勤怠実績F.年月日
  LEFT JOIN TMP_日別店舗別単価時間設定 WITH(NOLOCK)
    ON TMP_日別店舗別単価時間設定.企業CD = B_勤怠実績F.企業CD
    AND TMP_日別店舗別単価時間設定.店舗CD = CASE WHEN TMP_店舗別勤怠基本.人件費適用区分 = 1 THEN :ouenSakiTenpo_3 ELSE B_勤怠実績F.店舗CD END
    AND TMP_日別店舗別単価時間設定.年月日 = B_勤怠実績F.年月日
SQL;

        $sql .= ' LEFT JOIN (';
        $sql .= $this->getSelectedOuenTenpoSubQuery("prefix", "1");
        $sql .= ' ) AS 従業員別応援先店舗';
        $sql .= ' ON  B_勤怠実績F.企業CD = 従業員別応援先店舗.企業CD';
        $sql .= ' AND 従業員別応援先店舗.応援先店舗CD = :ouenSakiTenpo_2';
        $sql .= ' WHERE';
        $sql .= '   B_勤怠実績F.企業CD = :kigyoCode';
        $sql .= '   AND B_勤怠実績F.社員CD = :shainCode';
        $sql .= '   AND B_勤怠実績F.年月日 = :nengappi';

        foreach ($data as $key => $row) {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $criteria['updateDateTime']);
            $stmt->bindStrValue('aspitID', $this->getAspitID());
            $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
            $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
            $stmt->bindIntValue('tenpoCode_1', $criteria['ouenMotoTenpo']);
            $stmt->bindIntValue('tenpoCode_2', $criteria['ouenMotoTenpo']);
            $stmt->bindIntValue('shainCode', $criteria['employee']);
            $stmt->bindStrValue('nengappi', $criteria['targetDate']);
            $stmt->bindStrValue('shainFlag_1', $criteria['shainFlag']);
            $stmt->bindStrValue('shainFlag_2', $criteria['shainFlag']);
            $stmt->bindStrValue('workUserType', $this->getAspitSession()->workUserType());
            $stmt->bindStrValue('userTypeTenpo', UserType::TENPO);
            //出勤時間
            $stmt->bindStrValue('workStart', $row['workStart']);
            //退勤時間
            $stmt->bindStrValue('workEnd', $row['workEnd']);
            //応援先店舗CD
            $stmt->bindIntValue('ouenSakiTenpo_1', $row['ouenSakiTenpo']);
            $stmt->bindIntValue('ouenSakiTenpo_2', $row['ouenSakiTenpo']);
            $stmt->bindIntValue('ouenSakiTenpo_3', $row['ouenSakiTenpo']);
            //応援先部署CD
            $stmt->bindIntValue('ouenSakiBusho', $row['ouenSakiBusho']);
            //応援交通費
            $stmt->bindIntValue('ouenTrafficCost_1', $row['ouenTrafficCost']);
            $stmt->bindIntValue('ouenTrafficCost_2', $row['ouenTrafficCost']);
            //交通費支払元
            $stmt->bindIntValue('trafficCostPaymentMoto_1', $row['trafficCostPaymentMoto']);
            $stmt->bindIntValue('trafficCostPaymentMoto_2', $row['trafficCostPaymentMoto']);
            //交通費変更フラグ
            $stmt->bindIntValue('isModifiedTrafficCost', $row['isModifiedTrafficCost']);
            //ｶｳﾝﾄ1～5
            $stmt->bindIntValue('count1', $row['count1']);
            $stmt->bindIntValue('count2', $row['count2']);
            $stmt->bindIntValue('count3', $row['count3']);
            $stmt->bindIntValue('count4', $row['count4']);
            $stmt->bindIntValue('count5', $row['count5']);
            $this->bindSelectedOuenTenpoSubQueryValue($stmt, "prefix", $criteria['kigyoCode'], $criteria['targetDate'], $criteria['employee'], "1");

            //INSERT実行
            $stmt->executeSql();
        }
        return 0;
    }

    /**
     * [M_社員].[交通費区分]が日単位(上限有り)の社員の自店交通費が上限値を超えたﾚｺｰﾄﾞを取得する
     *
     * @param string $createDateTime [WB_勤怠実績ﾃﾞｰﾀ更新F].[作成日時]
     * @return array 自店交通費が上限値を超えたﾚｺｰﾄﾞ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectTrafficCostMoreThanUpperLimitData(string $createDateTime): array
    {
        $sql = <<<SQL
SELECT
  WB_勤怠実績ﾃﾞｰﾀ更新F.年月日
  , WB_勤怠実績ﾃﾞｰﾀ更新F.氏名
  , WB_勤怠実績ﾃﾞｰﾀ更新F.表示用社員CD AS 社員CD
  , WB_勤怠実績ﾃﾞｰﾀ更新F.自店交通費 AS 入力値
  , B_勤怠実績F.交通費 AS 更新値
FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)
  LEFT JOIN B_勤怠実績F WITH(NOLOCK)
    ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = B_勤怠実績F.企業CD
    AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = B_勤怠実績F.年月日
    AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = B_勤怠実績F.社員CD
WHERE
  WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitID
  AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime
  AND WB_勤怠実績ﾃﾞｰﾀ更新F.対象ﾌﾗｸﾞ = 1
  AND WB_勤怠実績ﾃﾞｰﾀ更新F.交通費区分 = 2
  AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 0
  AND WB_勤怠実績ﾃﾞｰﾀ更新F.自店交通費 <> B_勤怠実績F.交通費
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        return $stmt->selectArrayData();
    }

    /**
     * MAX(カウント使用数)を取得する
     *
     * @param string $kigyoCode 企業CD
     * @return string MAX(カウント使用数)
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException データ無し時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function selectMaxCount(string $kigyoCode): string
    {
        $sql = <<<SQL
SELECT
  MAX(カウント使用数) AS カウント使用数
FROM TMP_店舗別勤怠基本 WITH(NOLOCK)
WHERE
  企業CD = :kigyoCode
  AND 店舗CD <> 0
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        return $stmt->selectFirstData();
    }

    /**
     * [TMP_店舗別勤怠基本].[ｶｳﾝﾄ名称]を取得する
     *
     * @param string $kigyoCode 企業CD
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectCountName(string $kigyoCode): array
    {
        $sql = <<<SQL
SELECT
  CASE WHEN ｶｳﾝﾄ1名称 = '' THEN 'カウント1' ELSE ｶｳﾝﾄ1名称 END AS ｶｳﾝﾄ1名称
  , CASE WHEN ｶｳﾝﾄ2名称 = '' THEN 'カウント2' ELSE ｶｳﾝﾄ2名称 END AS ｶｳﾝﾄ2名称
  , CASE WHEN ｶｳﾝﾄ3名称 = '' THEN 'カウント3' ELSE ｶｳﾝﾄ3名称 END AS ｶｳﾝﾄ3名称
  , CASE WHEN ｶｳﾝﾄ4名称 = '' THEN 'カウント4' ELSE ｶｳﾝﾄ4名称 END AS ｶｳﾝﾄ4名称
  , CASE WHEN ｶｳﾝﾄ5名称 = '' THEN 'カウント5' ELSE ｶｳﾝﾄ5名称 END AS ｶｳﾝﾄ5名称
FROM TMP_店舗別勤怠基本 WITH(NOLOCK)
WHERE
  企業CD = :kigyoCode
  AND 店舗CD <> 0
GROUP BY
  ｶｳﾝﾄ1名称
  , ｶｳﾝﾄ2名称
  , ｶｳﾝﾄ3名称
  , ｶｳﾝﾄ4名称
  , ｶｳﾝﾄ5名称
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        return $stmt->selectArrayData();
    }

    /**
     * 入力月度が確認済かチェック。
     *
     * @param array  $criteria
     * @param string $getsudo
     * @return string 勤怠修正区分
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function selectConfirmDate(array $criteria, string $getsudo): string
    {
        $sql = '';
        $sql .= ' SELECT';
        if ($criteria['shainKubun'] === Tbf010Dao::SHAIN_KUBUN_SHAIN) {
            $sql .= ' 確認日時';
        } else {
            $sql .= ' 確認日時PA';
        }
        $sql .= ' FROM B_勤怠実績確認F WITH(NOLOCK)';
        $sql .= ' WHERE';
        $sql .= '   企業CD = :kigyoCode';
        $sql .= '   AND 店舗CD = :tenpoCode';
        if ($criteria['shainKubun'] === Tbf010Dao::SHAIN_KUBUN_SHAIN) {
            $sql .= ' AND 月度 >= :getsudo';
        } else {
            $sql .= ' AND 月度PA >= :getsudo';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        $stmt->bindIntValue('tenpoCode', $criteria['ouenMotoTenpo']);
        $stmt->bindStrValue('getsudo', $getsudo);
        return $stmt->selectFirstData();
    }
}
