<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Api\Dao;

//インポート
use App\Common\Dao\AspitStatement;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\NameMethod;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Exception\AspitUnimplementedException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;

/**
 * 「従業員」検索レイヤ用のDAOクラス。
 *
 * このクラスの修正時は以下ファイルも更新すること！！
 * ・doc\テキスト型の検索レイヤについて\employee.md
 *
 * ★「従業員」の注意事項：セレクトボックスはサポート無し。仕入先ログオン版はサポート無し。
 *
 * @category DataAccessObject
 * @version  Rev 18.3.28  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 吉村
 * @version  Rev 19.3.27  No.17_089 勤怠大改修PJ_3次（s-682） 従業員検索レイヤについて、"kigyoCode"未指定時にエラーとならないように修正
 */
class SelectboxEmployeeDao extends BaseSelectboxDao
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
     * 「従業員」リストデータ存在チェック処理。
     *
     * @param array $criteria  検索条件
     *                         [
     *                         'fcmode'     => 'FCMode',
     *                         'tenpoKubun' => '抽出店舗区分',
     *                         'baseDate'   => '閉店基点日(yyyy/MM/dd)',
     *                         'kigyoCode'  => '企業CD',
     *                         ]
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistList(array $criteria): bool
    {
        //プリペアドステートメント
        $stmt = $this->createStatement($criteria);

        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 「従業員」セレクトボックス用リストデータ取得処理。
     *
     * @param array $criteria 検索条件
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectList(array $criteria): array
    {
        //サポート無し
        throw new AspitUnimplementedException();
    }

    /**
     * 「従業員」検索レイヤ用リストデータ取得処理。
     *
     * @param array      $criteria   検索条件
     *                               [
     *                               'fcmode'                    => 'FCMode',
     *                               'tenpoKubun'                => '抽出店舗区分',
     *                               'baseDate'                  => '閉店基点日(yyyy/MM/dd)',
     *                               'kigyoCode'                 => '企業CD',
     *                               'searchEmployee_tenpo'      => '店舗CD',
     *                               'searchEmployee_busho'      => '部署CD',
     *                               'searchEmployee_codeFrom'   => '従業員コード(From)',
     *                               'searchEmployee_codeTo'     => '従業員コード(To)',
     *                               'searchEmployee_codeMethod' => '従業員コード(指定方法)',
     *                               'searchEmployee_name'       => '氏名',
     *                               'searchEmployee_nameMethod' => '氏名(指定方法)',
     *                               'searchEmployee_baseDate'   => '基準日',
     *                               'searchEmployee_filterType' => '表示対象',
     *                               'search'       => '0:検索、1:ページ遷移',
     *                               ]
     * @param PagingItem $pagingData ページネーション用
     * @return PagingItem
     * @throws AspitException DBエラー発生時
     */
    public function selectPageData(array $criteria, PagingItem $pagingData): PagingItem
    {
        //アクセスログの出力
        if ($criteria['search']) {
            $this->logger->access('従業員検索');
        }

        //プリペアドステートメント
        $stmt = $this->createStatement($criteria);

        //ページ制御取得
        $pagingData = $stmt->selectPageData($pagingData);

        //データ取得成功時アクセスログの出力
        if ($criteria['search'] && $pagingData->total > 0) {
            $this->logger->accessSuccess('従業員検索');
        }
        return $pagingData;
    }

    /**
     * プリペアドステートメントの作成処理。
     *
     * @param array $criteria  検索条件
     *                         [
     *                         'fcmode'                    => 'FCMode',
     *                         'tenpoKubun'                => '抽出店舗区分',
     *                         'baseDate'                  => '閉店基点日(yyyy/MM/dd)',
     *                         'kigyoCode'                 => '企業CD',
     *                         'searchEmployee_tenpo'      => '企業CD8桁+店舗CD4桁',
     *                         'searchEmployee_busho'      => '部署CD',
     *                         'searchEmployee_codeFrom'   => '従業員コード(From)',
     *                         'searchEmployee_codeTo'     => '従業員コード(To)',
     *                         'searchEmployee_codeMethod' => '従業員コード(指定方法)',
     *                         'searchEmployee_name'       => '氏名',
     *                         'searchEmployee_nameMethod' => '氏名(指定方法)',
     *                         'searchEmployee_baseDate'   => '基準日',
     *                         'searchEmployee_filterType' => '表示対象',
     *                         ]
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createStatement(array $criteria): AspitStatement
    {
        $aspitSession = $this->getAspitSession();
        //条件のデフォルト値をマージ
        $criteria += [
            'fcmode'                    => FcMode::NORMAL,
            'tenpoKubun'                => TenpoKubun::ALL,
            'baseDate'                  => '',
            'kigyoCode'                 => '',
            'searchEmployee_tenpo'      => '',
            'searchEmployee_busho'      => '',
            'searchEmployee_codeFrom'   => '',
            'searchEmployee_codeTo'     => '',
            'searchEmployee_codeMethod' => '',
            'searchEmployee_name'       => '',
            'searchEmployee_nameMethod' => '',
            'searchEmployee_baseDate'   => '',
            'searchEmployee_filterType' => '',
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

        $filterType = $criteria['searchEmployee_filterType'];
        if ($criteria['fcmode'] === FcMode::NORMAL) {
            $criteria['kigyoCode'] = $aspitSession->workComCode();
        }
        if ($aspitSession->workUserType() === UserType::TENPO) {
            $criteria['kigyoCode'] = $aspitSession->workComCode();
            $criteria['searchEmployee_tenpo'] = $aspitSession->workBrcCode();
        }
        if (!$criteria['searchEmployee_tenpo']) {
            $filterType = '0';
        }

        //SQL構築
        $sql = <<<SQL
SELECT
 TMP.[表示用社員CD] AS [社員CD]
,TMP.[氏名]
,TMP.所属区分
 FROM (
SELECT 0 AS [企業CD], 0 AS [表示用社員CD], '' AS [氏名], 0 AS 所属区分
) AS TMP
 ORDER BY
 TMP.所属区分
,TMP.[表示用社員CD]
,(CASE WHEN TMP.[企業CD] = :logonKigyoCode THEN 0 ELSE TMP.[企業CD] END)
SQL;
        $belongTo = false;
        $ouen = false;
        $search = 'SELECT 0 AS [企業CD], 0 AS [表示用社員CD], \'\' AS [氏名], 0 AS 所属区分';
        switch ($filterType) {
            case '0':
                //所属のみ
                $belongTo = true;
                $replace = $this->createSelectSql_belongTo($criteria);
                break;
            case '1':
                //応援のみ
                $ouen = true;
                $replace = $this->createSelectSql_ouen($criteria);
                break;
            default:
                //全員
                $belongTo = true;
                $ouen = true;
                $replace = $this->createSelectSql_belongTo($criteria)
                    . ' UNION ALL '
                    . $this->createSelectSql_ouen($criteria);
                break;
        }
        $sql = str_replace($search, $replace, $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('logonKigyoCode', $aspitSession->workComCode());
        if ($belongTo) {
            //所属
            $stmt = $this->bindValues_belongTo($stmt, $criteria);
        }
        if ($ouen) {
            //応援
            $stmt = $this->bindValues_ouen($stmt, $criteria);
        }
        return $stmt;
    }

    /**
     * 所属従業員を抽出するSQLを返却する。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'fcmode'                    => 'FCMode',
     *                        'tenpoKubun'                => '抽出店舗区分',
     *                        'baseDate'                  => '閉店基点日(yyyy/MM/dd)',
     *                        'kigyoCode'                 => '企業CD',
     *                        'searchEmployee_tenpo'      => '店舗CD',
     *                        'searchEmployee_busho'      => '部署CD',
     *                        'searchEmployee_codeFrom'   => '従業員コード(From)',
     *                        'searchEmployee_codeTo'     => '従業員コード(To)',
     *                        'searchEmployee_codeMethod' => '従業員コード(指定方法)',
     *                        'searchEmployee_name'       => '氏名',
     *                        'searchEmployee_nameMethod' => '氏名(指定方法)',
     *                        'searchEmployee_baseDate'   => '基準日',
     *                        'searchEmployee_filterType' => '表示対象',
     *                        ]
     * @return string 所属従業員を抽出するSQL
     */
    private function createSelectSql_belongTo(array $criteria): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [企業CD]
,[表示用社員CD]
,[氏名]
,0 AS 所属区分
 FROM [M_社員] WITH(NOLOCK)
 WHERE [入社年月日] <= :belongTo_baseDate_1
 AND [退社年月日] >= :belongTo_baseDate_2
SQL;
        //・企業指定
        if ($criteria['kigyoCode'] > 0 || $criteria['searchEmployee_tenpo'] > 0) {
            $sql .= ' AND [企業CD] = :belongTo_kigyoCode';
        }
        //・店舗指定
        if ($criteria['searchEmployee_tenpo'] > 0) {
            $sql .= ' AND CASE WHEN [M_社員].[新店舗開始日] > :belongTo_baseDate_3 THEN [M_社員].[店舗CD] ELSE [M_社員].[新店舗CD] END = :belongTo_tenpoCode';
        } else {
            $sql .= ' AND EXISTS '
                . '(SELECT * FROM ('
                . $this->getSelectedTenpoSubQuery($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'belongToTenpo_')
                . ') AS 抽出店舗'
                . '  WHERE 抽出店舗.企業CD = [M_社員].[企業CD]'
                . '    AND 抽出店舗.店舗CD = CASE WHEN [M_社員].[新店舗開始日] > :belongTo_baseDate_3 THEN [M_社員].[店舗CD] ELSE [M_社員].[新店舗CD] END'
                . ')';
        }
        //・部署指定
        if ($criteria['searchEmployee_busho'] > 0) {
            $sql .= ' AND CASE WHEN [M_社員].[新店舗開始日] > :belongTo_baseDate_4 THEN [M_社員].[部署CD] ELSE [M_社員].[新部署CD] END = :belongTo_bushoCode';
        }
        //・従業員コード
        // 従業員の絞込には表示用社員CDを利用する
        switch ($criteria['searchEmployee_codeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['searchEmployee_codeFrom'])) {
                    $sql .= ' AND [M_社員].[表示用社員CD] = :belongTo_codeFrom';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['searchEmployee_codeFrom'])) {
                    $sql .= ' AND [M_社員].[表示用社員CD] >= :belongTo_codeFrom';
                }
                if ($this->notEmpty($criteria['searchEmployee_codeTo'])) {
                    $sql .= ' AND [M_社員].[表示用社員CD] <= :belongTo_codeTo';
                }
                break;
        }
        //・氏名
        if ($this->notEmpty($criteria['searchEmployee_name'])) {
            if ($criteria['searchEmployee_nameMethod'] === NameMethod::EXACT_MATCH) {
                $sql .= ' AND ([M_社員].[氏名] = :belongTo_name OR [M_社員].[氏名] = :belongTo_nameKana)';
            } else {
                $sql .= ' AND ([M_社員].[氏名] LIKE :belongTo_name OR [M_社員].[氏名] LIKE :belongTo_nameKana)';
            }
        }
        return $sql;
    }

    /**
     * createSelectSql_belongTo() 用のパラメータバインド処理。
     *
     * @param AspitStatement $stmt     プリペアドステートメントクラスのオブジェクト。
     * @param array          $criteria 検索条件
     *                                 [
     *                                 'fcmode'                    => 'FCMode',
     *                                 'tenpoKubun'                => '抽出店舗区分',
     *                                 'baseDate'                  => '閉店基点日(yyyy/MM/dd)',
     *                                 'kigyoCode'                 => '企業CD',
     *                                 'searchEmployee_tenpo'      => '店舗CD',
     *                                 'searchEmployee_busho'      => '部署CD',
     *                                 'searchEmployee_codeFrom'   => '従業員コード(From)',
     *                                 'searchEmployee_codeTo'     => '従業員コード(To)',
     *                                 'searchEmployee_codeMethod' => '従業員コード(指定方法)',
     *                                 'searchEmployee_name'       => '氏名',
     *                                 'searchEmployee_nameMethod' => '氏名(指定方法)',
     *                                 'searchEmployee_baseDate'   => '基準日',
     *                                 'searchEmployee_filterType' => '表示対象',
     *                                 ]
     * @return AspitStatement バインド後の$stmtを返却。
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function bindValues_belongTo(AspitStatement $stmt, array $criteria): AspitStatement
    {
        //・入社年月日・退社年月日
        $stmt->bindStrValue('belongTo_baseDate_1', $criteria['searchEmployee_baseDate']);
        $stmt->bindStrValue('belongTo_baseDate_2', $criteria['searchEmployee_baseDate']);
        //・企業指定
        if ($criteria['kigyoCode'] > 0 || $criteria['searchEmployee_tenpo'] > 0) {
            if ($criteria['kigyoCode'] > 0) {
                $stmt->bindIntValue('belongTo_kigyoCode', $criteria['kigyoCode']);
            } else {
                $stmt->bindIntValue('belongTo_kigyoCode', intdiv(intval($criteria['searchEmployee_tenpo']), 10000));
            }
        }
        //・店舗指定
        $stmt->bindStrValue('belongTo_baseDate_3', $criteria['searchEmployee_baseDate']);
        if ($criteria['searchEmployee_tenpo'] > 0) {
            $stmt->bindIntValue('belongTo_tenpoCode', intval($criteria['searchEmployee_tenpo'] % 10000));
        } else {
            $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'belongToTenpo_');
        }
        //・部署指定
        if ($criteria['searchEmployee_busho'] > 0) {
            $stmt->bindStrValue('belongTo_baseDate_4', $criteria['searchEmployee_baseDate']);
            $stmt->bindIntValue('belongTo_bushoCode', $criteria['searchEmployee_busho']);
        }

        //・従業員コード
        switch ($criteria['searchEmployee_codeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['searchEmployee_codeFrom'])) {
                    $stmt->bindIntValue('belongTo_codeFrom', $criteria['searchEmployee_codeFrom']);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['searchEmployee_codeFrom'])) {
                    $stmt->bindIntValue('belongTo_codeFrom', $criteria['searchEmployee_codeFrom']);
                }
                if ($this->notEmpty($criteria['searchEmployee_codeTo'])) {
                    $stmt->bindIntValue('belongTo_codeTo', $criteria['searchEmployee_codeTo']);
                }
                break;
        }
        //・氏名
        if ($this->notEmpty($criteria['searchEmployee_name'])) {
            $name = $criteria['searchEmployee_name'];
            $nameKana = mb_convert_kana($name, 'kha');
            switch ($criteria['searchEmployee_nameMethod']) {
                case NameMethod::EXACT_MATCH:
                    break;
                case NameMethod::FORWARD_MATCH:
                    $name = $this->formatToForwardMatch($name);
                    $nameKana = $this->formatToForwardMatch($nameKana);
                    break;
                case NameMethod::BACKWARD_MATCH:
                    $name = $this->formatToBackwardMatch($name);
                    $nameKana = $this->formatToBackwardMatch($nameKana);
                    break;
                default:
                    //FUZZY_SEARCH
                    $name = $this->formatToFuzzySearch($name);
                    $nameKana = $this->formatToFuzzySearch($nameKana);
                    break;
            }
            $stmt->bindStrValue('belongTo_name', $name);
            $stmt->bindStrValue('belongTo_nameKana', $nameKana);
        }
        return $stmt;
    }


    /**
     * 応援従業員を抽出するSQLを返却する。
     *
     * 店舗の指定がある場合のみ有効。
     * 指定された店舗・部署へ応援可能な従業員が抽出対象。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'fcmode'                    => 'FCMode',
     *                        'tenpoKubun'                => '抽出店舗区分',
     *                        'baseDate'                  => '閉店基点日(yyyy/MM/dd)',
     *                        'kigyoCode'                 => '企業CD',
     *                        'searchEmployee_tenpo'      => '店舗CD',
     *                        'searchEmployee_busho'      => '部署CD',
     *                        'searchEmployee_codeFrom'   => '従業員コード(From)',
     *                        'searchEmployee_codeTo'     => '従業員コード(To)',
     *                        'searchEmployee_codeMethod' => '従業員コード(指定方法)',
     *                        'searchEmployee_name'       => '氏名',
     *                        'searchEmployee_nameMethod' => '氏名(指定方法)',
     *                        'searchEmployee_baseDate'   => '基準日',
     *                        'searchEmployee_filterType' => '表示対象',
     *                        ]
     * @return string 応援従業員を抽出するSQL
     */
    private function createSelectSql_ouen(array $criteria): string
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        //・応援可能な従業員は、[応援区分] = 1
        //・指定先店舗に応援可能な従業員は、[M_従業員別応援先店舗].[応援先店舗CD] = 指定先店舗にレコードがあるか、[M_従業員別応援先店舗]のレコードがない
        // 結果にはには表示用社員CDを利用し、他テーブルとの結合には社員CDを利用する
        $sql = <<<SQL
SELECT
 [企業CD]
,[表示用社員CD]
,[氏名]
,1 AS 所属区分
 FROM [M_社員] WITH(NOLOCK)
 WHERE [入社年月日] <= :ouen_baseDate_1
 AND [退社年月日] >= :ouen_baseDate_2
 AND [応援区分] = 1
 AND (EXISTS
     (SELECT * FROM [M_従業員別応援先店舗] WITH(NOLOCK)
       WHERE [M_従業員別応援先店舗].[企業CD] = [M_社員].[企業CD]
         AND [M_従業員別応援先店舗].[社員CD] = [M_社員].[社員CD]
         AND [M_従業員別応援先店舗].[応援先店舗CD] = :ouen_tenpoCode_1
     )
  OR NOT EXISTS
     (SELECT * FROM [M_従業員別応援先店舗] WITH(NOLOCK)
       WHERE [M_従業員別応援先店舗].[企業CD] = [M_社員].[企業CD]
         AND [M_従業員別応援先店舗].[社員CD] = [M_社員].[社員CD]
     )
 )
SQL;
        //・企業指定
        if ($criteria['kigyoCode'] > 0) {
            $sql .= ' AND [企業CD] = :ouen_kigyoCode';
        }
        //・応援可能な従業員は、ログオンユーザが抽出可能な店舗に所属
        $selectedTenpoSubQuery = $this->getSelectedTenpoSubQuery($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'ouenTenpo_');
        if ($aspitSession->workUserType() === UserType::TENPO) {
            //・店舗ログオンの場合、さらに同一FCオーナーの店舗であること
            $sql .= <<<PARTS
 AND EXISTS 
(SELECT * FROM ($selectedTenpoSubQuery) AS 抽出店舗
  INNER JOIN [M_店舗] WITH(NOLOCK)
          ON [M_店舗].[企業CD] = 抽出店舗.企業CD
         AND [M_店舗].[店舗CD] = 抽出店舗.店舗CD
       WHERE 抽出店舗.企業CD = [M_社員].[企業CD]
         AND 抽出店舗.店舗CD = (CASE WHEN [M_社員].[新店舗開始日] > :ouen_baseDate_3 THEN [M_社員].[店舗CD] ELSE [M_社員].[新店舗CD] END)
         AND EXISTS 
             (SELECT * FROM [M_店舗] AS ログオン店舗 WITH(NOLOCK)
               WHERE ログオン店舗.[企業CD] = [M_店舗].[企業CD]
                 AND ログオン店舗.[店舗CD] = :ouen_logonTenpoCode
                 AND ログオン店舗.[FCｵｰﾅｰ企業CD] = [M_店舗].[FCｵｰﾅｰ企業CD]
             )
)
PARTS;
        } else {
            $sql .= <<<PARTS
 AND EXISTS 
(SELECT * FROM ($selectedTenpoSubQuery) AS 抽出店舗
  WHERE 抽出店舗.企業CD = [M_社員].[企業CD]
    AND 抽出店舗.店舗CD = (CASE WHEN [M_社員].[新店舗開始日] > :ouen_baseDate_3 THEN [M_社員].[店舗CD] ELSE [M_社員].[新店舗CD] END)
)
PARTS;
        }
        //・指定された店舗・部署に所属する従業員は除く
        if ($criteria['searchEmployee_busho'] > 0) {
            $sql .= ' AND ((CASE WHEN [M_社員].[新店舗開始日] > :ouen_baseDate_4 THEN [M_社員].[店舗CD] ELSE [M_社員].[新店舗CD] END) <> :ouen_tenpoCode_2
                        OR (CASE WHEN [M_社員].[新店舗開始日] > :ouen_baseDate_5 THEN [M_社員].[部署CD] ELSE [M_社員].[新部署CD] END) <> :ouen_bushoCode
                      )';
        } else {
            $sql .= ' AND (CASE WHEN [M_社員].[新店舗開始日] > :ouen_baseDate_4 THEN [M_社員].[店舗CD] ELSE [M_社員].[新店舗CD] END) <> :ouen_tenpoCode_2';
        }

        //・従業員コード
        // 従業員の絞込には表示用社員CDを利用する
        switch ($criteria['searchEmployee_codeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['searchEmployee_codeFrom'])) {
                    $sql .= ' AND [M_社員].[表示用社員CD] = :ouen_codeFrom';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['searchEmployee_codeFrom'])) {
                    $sql .= ' AND [M_社員].[表示用社員CD] >= :ouen_codeFrom';
                }
                if ($this->notEmpty($criteria['searchEmployee_codeTo'])) {
                    $sql .= ' AND [M_社員].[表示用社員CD] <= :ouen_codeTo';
                }
                break;
        }
        //・氏名
        if ($this->notEmpty($criteria['searchEmployee_name'])) {
            if ($criteria['searchEmployee_nameMethod'] === NameMethod::EXACT_MATCH) {
                $sql .= ' AND ([M_社員].[氏名] = :ouen_name OR [M_社員].[氏名] = :ouen_nameKana)';
            } else {
                $sql .= ' AND ([M_社員].[氏名] LIKE :ouen_name OR [M_社員].[氏名] LIKE :ouen_nameKana)';
            }
        }
        return $sql;
    }

    /**
     * createSelectSql_ouen() 用のパラメータバインド処理。
     *
     * @param AspitStatement $stmt     プリペアドステートメントクラスのオブジェクト。
     * @param array          $criteria 検索条件
     *                                 [
     *                                 'fcmode'                    => 'FCMode',
     *                                 'tenpoKubun'                => '抽出店舗区分',
     *                                 'baseDate'                  => '閉店基点日(yyyy/MM/dd)',
     *                                 'kigyoCode'                 => '企業CD',
     *                                 'searchEmployee_tenpo'      => '店舗CD',
     *                                 'searchEmployee_busho'      => '部署CD',
     *                                 'searchEmployee_codeFrom'   => '従業員コード(From)',
     *                                 'searchEmployee_codeTo'     => '従業員コード(To)',
     *                                 'searchEmployee_codeMethod' => '従業員コード(指定方法)',
     *                                 'searchEmployee_name'       => '氏名',
     *                                 'searchEmployee_nameMethod' => '氏名(指定方法)',
     *                                 'searchEmployee_baseDate'   => '基準日',
     *                                 'searchEmployee_filterType' => '表示対象',
     *                                 ]
     * @return AspitStatement バインド後の$stmtを返却。
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function bindValues_ouen(AspitStatement $stmt, array $criteria): AspitStatement
    {
        $aspitSession = $this->getAspitSession();
        //・入社年月日・退社年月日・応援先店舗CD
        $stmt->bindStrValue('ouen_baseDate_1', $criteria['searchEmployee_baseDate']);
        $stmt->bindStrValue('ouen_baseDate_2', $criteria['searchEmployee_baseDate']);
        $stmt->bindIntValue('ouen_tenpoCode_1', intval($criteria['searchEmployee_tenpo'] % 10000));
        //・企業指定
        if ($criteria['kigyoCode'] > 0) {
            $stmt->bindIntValue('ouen_kigyoCode', $criteria['kigyoCode']);
        }
        //・応援可能な従業員は、ログオンユーザが抽出可能な店舗に所属
        $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'ouenTenpo_');
        $stmt->bindStrValue('ouen_baseDate_3', $criteria['searchEmployee_baseDate']);
        if ($aspitSession->workUserType() === UserType::TENPO) {
            $stmt->bindIntValue('ouen_logonTenpoCode', $aspitSession->workBrcCode());
        }
        //・指定された店舗・部署に所属する従業員は除く
        $stmt->bindStrValue('ouen_baseDate_4', $criteria['searchEmployee_baseDate']);
        $stmt->bindIntValue('ouen_tenpoCode_2', intval($criteria['searchEmployee_tenpo'] % 10000));
        if ($criteria['searchEmployee_busho'] > 0) {
            $stmt->bindStrValue('ouen_baseDate_5', $criteria['searchEmployee_baseDate']);
            $stmt->bindIntValue('ouen_bushoCode', $criteria['searchEmployee_busho']);
        }

        //・従業員コード
        switch ($criteria['searchEmployee_codeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['searchEmployee_codeFrom'])) {
                    $stmt->bindIntValue('ouen_codeFrom', $criteria['searchEmployee_codeFrom']);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['searchEmployee_codeFrom'])) {
                    $stmt->bindIntValue('ouen_codeFrom', $criteria['searchEmployee_codeFrom']);
                }
                if ($this->notEmpty($criteria['searchEmployee_codeTo'])) {
                    $stmt->bindIntValue('ouen_codeTo', $criteria['searchEmployee_codeTo']);
                }
                break;
        }
        //・氏名
        if ($this->notEmpty($criteria['searchEmployee_name'])) {
            $name = $criteria['searchEmployee_name'];
            $nameKana = mb_convert_kana($name, 'kha');
            switch ($criteria['searchEmployee_nameMethod']) {
                case NameMethod::EXACT_MATCH:
                    break;
                case NameMethod::FORWARD_MATCH:
                    $name = $this->formatToForwardMatch($name);
                    $nameKana = $this->formatToForwardMatch($nameKana);
                    break;
                case NameMethod::BACKWARD_MATCH:
                    $name = $this->formatToBackwardMatch($name);
                    $nameKana = $this->formatToBackwardMatch($nameKana);
                    break;
                default:
                    //FUZZY_SEARCH
                    $name = $this->formatToFuzzySearch($name);
                    $nameKana = $this->formatToFuzzySearch($nameKana);
                    break;
            }
            $stmt->bindStrValue('ouen_name', $name);
            $stmt->bindStrValue('ouen_nameKana', $nameKana);
        }
        return $stmt;
    }
}