<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food;


//インポート
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;

/**
 * [W_バッチ連携抽出条件]、および、[W_バッチ連携抽出条件_選択ＸＸＸ] のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.7.31  No.18_033  日別メニュー別、時間帯別売上一覧の帳票(s-760)・新規作成 by 吉村
 * @version  Rev 18.7.31  No.18_015  ３メソッドを追加「insertCriteria_Shiiresaki」「insertCriteria_Gyotai」「insertCriteria_Chiku」 by 松尾
 * @version  Rev 20.5.27  No.134 配送確認カレンダー画面のタブレット対応（s-1057） 「insertCriteria_Tenpo」の仕入先ユーザ対応 by 吉村
 */
class WBatchCriteriaDao extends BaseAspitFoodDao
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

    /**
     * [W_バッチ連携抽出条件] への登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param string $targetDateFrom 対象期間From
     * @param string $targetDateTo   対象期間To
     * @param array  $optionCriteria オプション条件（※連想配列型の配列）
     * @return int 登録行数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertCriteria(string $createDateTime, string $targetDateFrom, string $targetDateTo, array $optionCriteria): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
INSERT INTO [dbo].[W_バッチ連携抽出条件]
([作成日時]
,[AspitID]
,[対象期間From]
,[対象期間To]
,[オプション条件]
) VALUES
(:createDateTime
,:aspitId
,:targetDateFrom
,:targetDateTo
,:optionCriteria
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
        $stmt->bindStrValue('targetDateFrom', $targetDateFrom);
        $stmt->bindStrValue('targetDateTo', $targetDateTo);
        $stmt->bindStrValue('optionCriteria', json_encode($optionCriteria));
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [W_バッチ連携抽出条件_選択店舗] への登録処理。
     *
     * 「全ての店舗」選択時については標準的な条件での全件登録のため、登録なしとする場合や詳細な絞込が必要な場合は個別実装すること。
     *
     * @param string $createDateTime 作成日時
     * @param string $fcmode         FCMode、または、企業店舗選択。
     * @param string $tenpoKubun     抽出店舗区分。
     * @param string $baseDate       閉店基点日(yyyy/MM/dd)（※閉店店舗も抽出する際は空文字）。
     * @param array  $tenpoPkeyList  「企業CDの０埋め8桁+店舗CDの0埋め4桁」の配列。'0'を含む場合、または配列サイズがサイズ０の場合は「全ての店舗」として扱う。
     * @param string $kigyoCode      企業CD
     * @return int 登録行数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertCriteria_Tenpo(string $createDateTime, string $fcmode, string $tenpoKubun, string $baseDate, array $tenpoPkeyList, string $kigyoCode = ''): int
    {
        $aspitSession = $this->getAspitSession();
        if ($aspitSession->workUserType() === UserType::TENPO && !$tenpoPkeyList) {
            //店舗ユーザかつ、$tenpoPkeyListが空の場合は作業ユーザの企業・店舗
            $tenpoPkeyList = [sprintf('%08d%04d', $aspitSession->workComCode(), $aspitSession->workBrcCode())];
        }
        if ($tenpoPkeyList && !in_array('0', $tenpoPkeyList)) {
            //SQL構築
            $sql = <<<SQL
INSERT INTO [W_バッチ連携抽出条件_選択店舗]
([作成日時]
,[AspitID]
,[企業CD]
,[店舗CD]
) VALUES
(:createDateTime, :aspitId, :kigyoCode, :tenpoCode)
SQL;
            //SQLのVALUE部は置き換えを行う
            $suffixList = [];
            $sqlValueList = [];
            foreach ($tenpoPkeyList as $index => $tenpoPkey) {
                $suffix = str_pad((string)$index, 4, '0', STR_PAD_LEFT);
                $suffixList[$index] = $suffix;
                $sqlValueList[] = "(:createDateTime_{$suffix}, :aspitId_{$suffix}, :kigyoCode_{$suffix}, :tenpoCode_{$suffix})";
            }
            $sql = str_replace('(:createDateTime, :aspitId, :kigyoCode, :tenpoCode)', implode(',', $sqlValueList), $sql);

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            foreach ($tenpoPkeyList as $index => $tenpoPkey) {
                $suffix = $suffixList[$index];
                $stmt->bindStrValue('createDateTime_' . $suffix, $createDateTime);
                $stmt->bindStrValue('aspitId_' . $suffix, $aspitSession->aspitId());
                $stmt->bindIntValue('kigyoCode_' . $suffix, (int)substr($tenpoPkey, 0, 8));
                $stmt->bindIntValue('tenpoCode_' . $suffix, (int)substr($tenpoPkey, 8));
            }
        } else {
            //SQL構築
            $sql = <<<SQL
INSERT INTO [W_バッチ連携抽出条件_選択店舗]
([作成日時]
,[AspitID]
,[企業CD]
,[店舗CD]
)
SELECT
 :createDateTime AS 作成日時
,:aspitId AS AspitID
,抽出店舗.[企業CD]
,抽出店舗.[店舗CD]
 FROM (SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, '' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗
SQL;
            if ($kigyoCode) {
                $sql .= ' WHERE 抽出店舗.[企業CD] = :kigyoCode';
            }
            //抽出店舗の置き換えを行う
            $search = "(SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, '' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗";
            if ($aspitSession->workUserType() === UserType::SHIIRE) {
                $replace = '(' . $this->getSelectedTenpoSubQuery_shiiresaki($fcmode, $tenpoKubun, $baseDate, 'prefix', []) . ') AS 抽出店舗';
            } else {
                $replace = '(' . $this->getSelectedTenpoSubQuery_kigyo($fcmode, $tenpoKubun, $baseDate, 'prefix') . ') AS 抽出店舗';
            }
            $sql = str_replace($search, $replace, $sql);
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
            if ($kigyoCode) {
                $stmt->bindIntValue('kigyoCode', $kigyoCode);
            }
            $this->bindSelectedTenpoValue($stmt, $fcmode, $tenpoKubun, $baseDate, 'prefix');
        }
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [W_バッチ連携抽出条件_選択仕入先] への登録処理。
     *
     * 「全ての仕入先」選択時については標準的な条件での全件登録のため、登録なしとする場合や詳細な絞込が必要な場合は個別実装すること。
     *
     * @param string $createDateTime     作成日時
     * @param array  $shiiresakiCodeList 「仕入先CD」の配列。'0'を含む場合、または配列サイズがサイズ０の場合は「全ての仕入先」として扱う。
     * @param array  $criteria           「全ての仕入先」選択時の抽出条件（省略可。SelectboxShiiresakiDaoにある程度準じる。基本的な条件しか考慮していないので、さらに条件が必要な場合は各画面にて対応。）
     * @return int 登録行数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertCriteria_Shiiresaki(string $createDateTime, array $shiiresakiCodeList, array $criteria = []): int
    {
        $aspitSession = $this->getAspitSession();

        if ($shiiresakiCodeList && !in_array('0', $shiiresakiCodeList)) {
            //SQL構築（仕入先指定あり）
            $sql = <<<SQL
INSERT INTO [W_バッチ連携抽出条件_選択仕入先]
([作成日時]
,[AspitID]
,[仕入先CD]
) VALUES
(:createDateTime, :aspitId, :shiiresakiCode)
SQL;
            //SQLのVALUE部は置き換えを行う
            $suffixList = [];
            $sqlValueList = [];
            foreach ($shiiresakiCodeList as $index => $shiiresakiCode) {
                $suffix = str_pad((string)$index, 4, '0', STR_PAD_LEFT);
                $suffixList[$index] = $suffix;
                $sqlValueList[] = "(:createDateTime_{$suffix}, :aspitId_{$suffix}, :shiiresakiCode_{$suffix})";
            }
            $sql = str_replace('(:createDateTime, :aspitId, :shiiresakiCode)', implode(',', $sqlValueList), $sql);

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            foreach ($shiiresakiCodeList as $index => $shiiresakiCode) {
                $suffix = $suffixList[$index];
                $stmt->bindStrValue('createDateTime_' . $suffix, $createDateTime);
                $stmt->bindStrValue('aspitId_' . $suffix, $aspitSession->aspitId());
                $stmt->bindIntValue('shiiresakiCode_' . $suffix, $shiiresakiCode);
            }
        } else {
            //検索条件のデフォルト値をセット
            $criteria += [
                'fcmode'              => FcMode::NORMAL,
                'tenpoKubun'          => TenpoKubun::ALL,
                'baseDate'            => '',
                'flagRefineOnlyKigyo' => 0,
                'kigyoCode'           => '',
                'tenpoCode'           => '',
            ];
            if ($criteria['fcmode'] === FcMode::NORMAL) {
                $criteria['kigyoCode'] = $aspitSession->workComCode();
                if ($aspitSession->workUserType() === UserType::TENPO) {
                    $criteria['tenpoCode'] = $aspitSession->workBrcCode();
                }
            }
            //SQL構築（仕入先指定なし）
            $sql = <<<SQL
INSERT INTO [W_バッチ連携抽出条件_選択仕入先]
([作成日時]
,[AspitID]
,[仕入先CD]
)
SELECT DISTINCT
 :createDateTime AS 作成日時
,:aspitId AS AspitID
,[M_企業仕入先].[仕入先CD]
 FROM [M_企業仕入先] WITH(NOLOCK)
SQL;
            $parameterInfoList = new ParameterInfoList();
            $parameterInfoList->addStrValue('createDateTime', $createDateTime);
            $parameterInfoList->addStrValue('aspitId', $this->getAspitID());

            if ($criteria['flagRefineOnlyKigyo']) {
                $selectedKigyoSubQuery = $this->getSelectedKigyoSubQuery($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');
                $sql .= <<<PARTS
 WHERE EXISTS
(SELECT * FROM ({$selectedKigyoSubQuery}) AS 抽出企業
  WHERE 抽出企業.企業CD = [M_企業仕入先].[企業CD]
)
PARTS;
            } else {
                $selectedTenpoSubQuery = $this->getSelectedTenpoSubQuery($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');
                $sql .= <<<PARTS
 WHERE EXISTS
(SELECT * FROM [M_店舗仕入先選択] WITH(NOLOCK)
  WHERE [M_店舗仕入先選択].[企業CD] = [M_企業仕入先].[企業CD]
    AND [M_店舗仕入先選択].[仕入先CD] = [M_企業仕入先].[仕入先CD]
    AND EXISTS
        (SELECT * FROM ( $selectedTenpoSubQuery ) AS 抽出店舗
          WHERE 抽出店舗.企業CD = [M_店舗仕入先選択].[企業CD]
            AND 抽出店舗.店舗CD = [M_店舗仕入先選択].[店舗CD]
        )
    AND [M_店舗仕入先選択].[店舗CD] = :tenpoCode
)
PARTS;
                if ($criteria['tenpoCode']) {
                    $parameterInfoList->addIntValue('tenpoCode', $criteria['tenpoCode']);
                } else {
                    $sql = str_replace('AND [M_店舗仕入先選択].[店舗CD] = :tenpoCode', '', $sql);
                }
            }

            if ($criteria['kigyoCode']) {
                $sql .= " AND [M_企業仕入先].[企業CD] = :kigyoCode ";
                $parameterInfoList->addIntValue('kigyoCode', $criteria['kigyoCode']);
            }

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            if ($criteria['flagRefineOnlyKigyo']) {
                $this->bindSelectedKigyoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');
            } else {
                $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');
            }
            $stmt->bindParameterInfoList($parameterInfoList);
        }
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [W_バッチ連携抽出条件_選択業態] への登録処理。
     *
     * 「全ての業態」選択時については標準的な条件での全件登録のため、登録なしとする場合や詳細な絞込が必要な場合は個別実装すること。
     *
     * @param string $createDateTime 作成日時
     * @param array  $gyotaiPkeyList 「企業CDの０埋め8桁+業態CDの0埋め4桁」の配列。'0'を含む場合、または配列サイズがサイズ０の場合は「全ての業態」として扱う。
     * @param array  $criteria       「全ての業態」選択時の検索条件（省略可。基本的な条件しか考慮していないので、さらに条件が必要な場合は各画面にて対応。）
     * @return int 登録行数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertCriteria_Gyotai(string $createDateTime, array $gyotaiPkeyList, array $criteria = []): int
    {
        $aspitSession = $this->getAspitSession();
        if ($gyotaiPkeyList && !in_array('0', $gyotaiPkeyList)) {
            //SQL構築（業態指定あり）
            $sql = <<<SQL
INSERT INTO [W_バッチ連携抽出条件_選択業態]
([作成日時]
,[AspitID]
,[企業CD]
,[業態CD]
) VALUES
(:createDateTime, :aspitId, :kigyoCode, :gyotaiCode)
SQL;
            //SQLのVALUE部は置き換えを行う
            $suffixList = [];
            $sqlValueList = [];
            foreach ($gyotaiPkeyList as $index => $gyotaiPkey) {
                $suffix = str_pad((string)$index, 4, '0', STR_PAD_LEFT);
                $suffixList[$index] = $suffix;
                $sqlValueList[] = "(:createDateTime_{$suffix}, :aspitId_{$suffix}, :kigyoCode_{$suffix}, :gyotaiCode_{$suffix})";
            }
            $sql = str_replace('(:createDateTime, :aspitId, :kigyoCode, :gyotaiCode)', implode(',', $sqlValueList), $sql);

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            foreach ($gyotaiPkeyList as $index => $gyotaiPkey) {
                $suffix = $suffixList[$index];
                $stmt->bindStrValue('createDateTime_' . $suffix, $createDateTime);
                $stmt->bindStrValue('aspitId_' . $suffix, $aspitSession->aspitId());
                $stmt->bindIntValue('kigyoCode_' . $suffix, (int)substr($gyotaiPkey, 0, 8));
                $stmt->bindIntValue('gyotaiCode_' . $suffix, (int)substr($gyotaiPkey, 8));
            }
        } else {
            //検索条件のデフォルト値をセット
            $criteria += [
                'fcmode'     => FcMode::NORMAL,
                'tenpoKubun' => TenpoKubun::ALL,
                'baseDate'   => '',
                'kigyoCode'  => 0,
            ];
            if ($criteria['fcmode'] === FcMode::NORMAL) {
                $criteria['kigyoCode'] = $aspitSession->workComCode();
            }
            //SQL構築（業態指定なし）
            $sql = <<<SQL
INSERT INTO [W_バッチ連携抽出条件_選択業態]
([作成日時]
,[AspitID]
,[企業CD]
,[業態CD]
)
SELECT
 :createDateTime AS 作成日時
,:aspitId AS AspitID
,[M_業態].[企業CD]
,[M_業態].[業態CD]
 FROM [M_業態] WITH(NOLOCK)
 WHERE EXISTS (SELECT * FROM (SELECT 0 AS 企業CD) AS 抽出企業 WHERE 抽出企業.[企業CD] = [M_業態].[企業CD])
SQL;
            $search = '(SELECT 0 AS 企業CD) AS 抽出企業';
            $selectedKigyoSubQuery = $this->getSelectedKigyoSubQuery($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'kigyo_');
            $replace = "( $selectedKigyoSubQuery ) AS 抽出企業";
            $sql = str_replace($search, $replace, $sql);

            //企業の指定チェック
            if ($criteria['kigyoCode']) {
                $sql .= ' AND [M_業態].[企業CD] = :kigyoCode';
            }
            if ($criteria['fcmode'] !== FcMode::NORMAL) {
                //FCジー/FCザー/SVRは表示対象店舗の業態CDのみ抽出
                $selectedTenpoSubQuery = $this->getSelectedTenpoSubQuery($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'tenpo_');
                $sql .= <<<PARTS
 AND EXISTS
 (SELECT * FROM [M_店舗] WITH(NOLOCK)
  INNER JOIN ( $selectedTenpoSubQuery ) AS 抽出店舗
     ON 抽出店舗.企業CD = [M_店舗].[企業CD]
    AND 抽出店舗.店舗CD = [M_店舗].[店舗CD]
  WHERE [M_店舗].[企業CD] = [M_業態].[企業CD]
    AND [M_店舗].[業態CD] = [M_業態].[業態CD]
 )
PARTS;
            }

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
            $this->bindSelectedKigyoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'kigyo_');
            if ($criteria['kigyoCode']) {
                $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
            }
            if ($criteria['fcmode'] !== FcMode::NORMAL) {
                //FCジー/FCザー/SVRは表示対象店舗の業態CDのみ抽出
                $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'tenpo_');
            }
        }
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [W_バッチ連携抽出条件_選択地区] への登録処理。
     *
     * 「全ての地区」選択時については標準的な条件での全件登録のため、登録なしとする場合や詳細な絞込が必要な場合は個別実装すること。
     *
     * @param string $createDateTime 作成日時
     * @param array  $chikuPkeyList  「企業CDの０埋め8桁+地区CDの0埋め4桁」の配列。'0'を含む場合、または配列サイズがサイズ０の場合は「全ての地区」として扱う。
     * @param array  $criteria       地区セレクト用の検索条件（省略可。基本的な条件しか考慮していないので、さらに条件が必要な場合は各画面にて対応。）
     * @return int 登録行数
     * @throws AspitException DBエラー発生時
     */
    public function insertCriteria_Chiku(string $createDateTime, array $chikuPkeyList, array $criteria = []): int
    {
        $aspitSession = $this->getAspitSession();
        if ($chikuPkeyList && !in_array('0', $chikuPkeyList)) {
            //SQL構築（地区指定あり）
            $sql = <<<SQL
INSERT INTO [W_バッチ連携抽出条件_選択地区]
([作成日時]
,[AspitID]
,[企業CD]
,[地区CD]
) VALUES
(:createDateTime, :aspitId, :kigyoCode, :chikuCode)
SQL;
            //SQLのVALUE部は置き換えを行う
            $suffixList = [];
            $sqlValueList = [];
            foreach ($chikuPkeyList as $index => $chikuPkey) {
                $suffix = str_pad((string)$index, 4, '0', STR_PAD_LEFT);
                $suffixList[$index] = $suffix;
                $sqlValueList[] = "(:createDateTime_{$suffix}, :aspitId_{$suffix}, :kigyoCode_{$suffix}, :chikuCode_{$suffix})";
            }
            $sql = str_replace('(:createDateTime, :aspitId, :kigyoCode, :chikuCode)', implode(',', $sqlValueList), $sql);

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            foreach ($chikuPkeyList as $index => $chikuPkey) {
                $suffix = $suffixList[$index];
                $stmt->bindStrValue('createDateTime_' . $suffix, $createDateTime);
                $stmt->bindStrValue('aspitId_' . $suffix, $aspitSession->aspitId());
                $stmt->bindIntValue('kigyoCode_' . $suffix, (int)substr($chikuPkey, 0, 8));
                $stmt->bindIntValue('chikuCode_' . $suffix, (int)substr($chikuPkey, 8));
            }
        } else {
            //検索条件のデフォルト値をセット
            $criteria += [
                'fcmode'     => FcMode::NORMAL,
                'tenpoKubun' => TenpoKubun::ALL,
                'baseDate'   => '',
                'kigyoCode'  => '',
            ];
            if ($criteria['fcmode'] === FcMode::NORMAL) {
                $criteria['kigyoCode'] = $aspitSession->workComCode();
            }
            //SQL構築（地区指定なし）
            $sql = <<<SQL
INSERT INTO [W_バッチ連携抽出条件_選択地区]
([作成日時]
,[AspitID]
,[企業CD]
,[地区CD]
)
SELECT
 :createDateTime AS 作成日時
,:aspitId AS AspitID
,[M_地区].[企業CD]
,[M_地区].[地区CD]
 FROM [M_地区] WITH(NOLOCK)
 WHERE EXISTS (SELECT * FROM (SELECT 0 AS 企業CD) AS 抽出企業 WHERE 抽出企業.[企業CD] = [M_地区].[企業CD])
SQL;
            $search = '(SELECT 0 AS 企業CD) AS 抽出企業';
            $selectedKigyoSubQuery = $this->getSelectedKigyoSubQuery($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'kigyo_');
            $replace = "( $selectedKigyoSubQuery ) AS 抽出企業";
            $sql = str_replace($search, $replace, $sql);

            //企業の指定チェック
            if ($criteria['kigyoCode']) {
                $sql .= ' AND [M_地区].[企業CD] = :kigyoCode';
            }
            if ($criteria['fcmode'] !== FcMode::NORMAL) {
                //FCジー/FCザー/SVRは表示対象店舗の業態CDのみ抽出
                $selectedTenpoSubQuery = $this->getSelectedTenpoSubQuery($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'tenpo_');
                $sql .= <<<PARTS
 AND EXISTS
 (SELECT * FROM [M_店舗] WITH(NOLOCK)
  INNER JOIN ( $selectedTenpoSubQuery ) AS 抽出店舗
     ON 抽出店舗.企業CD = [M_店舗].[企業CD]
    AND 抽出店舗.店舗CD = [M_店舗].[店舗CD]
  WHERE [M_店舗].[企業CD] = [M_業態].[企業CD]
    AND [M_店舗].[業態CD] = [M_業態].[業態CD]
 )
PARTS;
            }

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
            $this->bindSelectedKigyoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'kigyo_');
            if ($criteria['kigyoCode']) {
                $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
            }
            if ($criteria['fcmode'] !== FcMode::NORMAL) {
                //FCジー/FCザー/SVRは表示対象店舗の業態CDのみ抽出
                $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'tenpo_');
            }
        }
        //INSERT実行
        return $stmt->executeSql();
    }
}
