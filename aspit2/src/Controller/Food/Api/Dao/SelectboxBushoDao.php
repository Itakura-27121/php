<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Api\Dao;

//インポート
use App\Common\Dao\AspitStatement;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Exception\AspitUnimplementedException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;

/**
 * 「部署」セレクトボックス・検索レイヤ用のDAOクラス。
 *
 * このクラスの修正時は以下ファイルも更新すること！！
 * ・doc\セレクトボックス・検索レイヤ共通部品の個別パラメータ\busho.md
 *
 * ★「部署」の注意事項：[M_勤怠基本].[部署管理単位] の影響を受ける。
 * ★当面、部署検索レイヤは準備しない。
 *
 * @category DataAccessObject
 * @version  Rev 18.3.28  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 吉村
 * @version  Rev 19.2.14  No.17_088 勤怠大改修PJ_2次（s-682） by 吉村み
 */
class SelectboxBushoDao extends BaseSelectboxDao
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
     * 「部署」リストデータ存在チェック処理。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'fcmode'     => 'FCMode',
     *                        'tenpoKubun' => '抽出店舗区分',
     *                        'baseDate'   => '閉店基点日(yyyy/MM/dd)',
     *                        'kigyoCode'  => '企業CD',
     *                        'tenpoCode'  => '店舗CD（※単一指定・tenpoPKeyより優先）',
     *                        'tenpoPKey'  => '企業CD8桁+店舗CD4桁（※カンマ区切りで複数指定可）',
     *                        ]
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
     * 「部署」セレクトボックス用リストデータ取得処理。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'fcmode'     => 'FCMode',
     *                        'tenpoKubun' => '抽出店舗区分',
     *                        'baseDate'   => '閉店基点日(yyyy/MM/dd)',
     *                        'kigyoCode'  => '企業CD',
     *                        'tenpoCode'  => '店舗CD（※単一指定・tenpoPKeyより優先）',
     *                        'tenpoPKey'  => '企業CD8桁+店舗CD4桁（※カンマ区切りで複数指定可）',
     *                        ]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectList(array $criteria): array
    {
        //プリペアドステートメント
        $stmt = $this->createStatement($criteria);

        //複数項目取得
        $rows = $stmt->selectArrayData();
        $stmt = NULL;

        //結果データ作成
        $data = [];
        foreach ($rows as $row) {
            $item = [
                'pkey' => str_pad($row['企業CD'], 8, '0', STR_PAD_LEFT)
                    . str_pad($row['部署CD'], 4, '0', STR_PAD_LEFT),
                'code' => $row['部署CD'],
                'name' => $row['部署名称'],
            ];
            $data[] = $item;
        }
        return $data;
    }

    /**
     * 「部署」検索レイヤ用リストデータ取得処理。
     *
     * @param array      $criteria   検索条件
     *                               [
     *                               'fcmode'     => 'FCMode',
     *                               'tenpoKubun' => '抽出店舗区分',
     *                               'baseDate'   => '閉店基点日(yyyy/MM/dd)',
     *                               'kigyoCode'  => '企業CD',
     *                               'tenpoCode'  => '店舗CD（※単一指定・tenpoPKeyより優先）',
     *                               'tenpoPKey'  => '企業CD8桁+店舗CD4桁（※カンマ区切りで複数指定可）',
     *                               'codeFrom'   => '部署CD(From)',
     *                               'codeTo'     => '部署CD(To)',
     *                               'name'       => '部署名称',
     *                               ]
     * @param PagingItem $pagingData ページネーション用
     * @return PagingItem
     * @throws AspitException DBエラー発生時
     */
    public function selectPageData(array $criteria, PagingItem $pagingData): PagingItem
    {
        //当面はサポート無し
        throw new AspitUnimplementedException();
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
     * プリペアドステートメントの作成処理。
     *
     * @param array $criteria  検索条件
     *                         [
     *                         'fcmode'     => 'FCMode',
     *                         'tenpoKubun' => '抽出店舗区分',
     *                         'baseDate'   => '閉店基点日(yyyy/MM/dd)',
     *                         'kigyoCode'  => '企業CD',
     *                         'tenpoCode'  => '店舗CD（※単一指定・tenpoPKeyより優先）',
     *                         'tenpoPKey'  => '企業CD8桁+店舗CD4桁（※カンマ区切りで複数指定可）',
     *                         'codeFrom'   => '部署CD(From)',
     *                         'codeTo'     => '部署CD(To)',
     *                         'name'       => '部署名称',
     *                         ]
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createStatement(array $criteria): AspitStatement
    {
        //条件のデフォルト値をマージ
        $criteria += [
            'fcmode'     => FcMode::NORMAL,
            'tenpoKubun' => TenpoKubun::ALL,
            'baseDate'   => '',
            'kigyoCode'  => '',
            'tenpoCode'  => '',
            'tenpoPKey'  => '',
            'codeFrom'   => '0',
            'codeTo'     => '9999',
            'name'       => '',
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

        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            //店舗ログオンの場合、ログオン企業CDとログオン店舗CDをセット
            $criteria['kigyoCode'] = $this->getAspitSession()->workComCode();
            $criteria['tenpoCode'] = $this->getAspitSession()->workBrcCode();
        }

        $tenpoPKeyList = explode(',', $criteria['tenpoPKey']);
        $tenpoPKeyList = array_values(array_diff($tenpoPKeyList, ['']));
        if (in_array('0', $tenpoPKeyList)) {
            $tenpoPKeyList = [];
        }

        //SQL構築
        $sql = <<<SQL
SELECT
 TMP.[部署CD]
,TMP.[部署名称]
,TMP.[企業CD]
 FROM (
SELECT
 [M_部署].[部署CD]
,[M_部署].[部署名称]
,[M_部署].[企業CD]
,抽出店舗.ソート用企業
,MIN(CASE WHEN [TMP_店舗別勤怠基本].[部署管理単位] = 1
 THEN ISNULL([M_店舗部署設定].[部署表示順], 99999)
 ELSE 0
 END) AS 部署表示順
 FROM [M_部署] WITH(NOLOCK)
 INNER JOIN 
 (SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, '' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗
 ON 抽出店舗.[企業CD] = [M_部署].[企業CD]
 LEFT JOIN [TMP_店舗別勤怠基本] WITH (NOLOCK)
   ON [TMP_店舗別勤怠基本].[企業CD] = 抽出店舗.企業CD
  AND [TMP_店舗別勤怠基本].[店舗CD] = 抽出店舗.店舗CD
 LEFT JOIN [M_店舗部署設定] WITH (NOLOCK)
   ON [M_店舗部署設定].[企業CD] = 抽出店舗.企業CD
  AND [M_店舗部署設定].[店舗CD] = 抽出店舗.店舗CD
  AND [M_店舗部署設定].[部署CD] = [M_部署].[部署CD]
 WHERE (ISNULL([TMP_店舗別勤怠基本].[部署管理単位],0) = 0 OR [M_店舗部署設定].[部署表示順] IS NOT NULL)
 AND [M_部署].[部署CD] BETWEEN :codeFrom AND :codeTo
 AND [M_部署].[部署名称] LIKE :nameLike
 AND 抽出店舗.企業CD = :kigyoCode
 AND 抽出店舗.店舗CD = :tenpoCode
 GROUP BY
 [M_部署].[部署CD]
,[M_部署].[部署名称]
,[M_部署].[企業CD]
,抽出店舗.ソート用企業
) AS TMP
 ORDER BY
 TMP.ソート用企業
,TMP.部署表示順
,TMP.[部署CD]
SQL;
        $search = '(SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, \'\' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗';
        $replace = '(' . $this->getSelectedTenpoSubQuery($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix') . ') AS 抽出店舗';
        $sql = str_replace($search, $replace, $sql);
        //企業・店舗の指定チェック
        if (!$criteria['kigyoCode']) {
            $search = 'AND 抽出店舗.企業CD = :kigyoCode';
            $replace = '';
            $sql = str_replace($search, $replace, $sql);
        }
        if (!$criteria['tenpoCode']) {
            $search = 'AND 抽出店舗.店舗CD = :tenpoCode';
            if ($tenpoPKeyList) {
                $partsList = [];
                foreach ($tenpoPKeyList as $idx => $tenpoPKey) {
                    $kigyoCodeKey = 'kigyoPCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                    $tenpoCodeKey = 'tenpoPCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                    $partsList[] = '(抽出店舗.企業CD = :' . $kigyoCodeKey . ' AND 抽出店舗.店舗CD = :' . $tenpoCodeKey . ')';
                }
                $replace = 'AND (' . implode(' OR ', $partsList) . ')';
            } else {
                $replace = '';
            }
            $sql = str_replace($search, $replace, $sql);
        }
        if ($criteria['name'] === '') {
            $sql = str_replace('AND [M_部署].[部署名称] LIKE :nameLike', '', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');
        $stmt->bindIntValue('codeFrom', $criteria['codeFrom']);
        $stmt->bindIntValue('codeTo', $criteria['codeTo']);
        if ($criteria['name'] !== '') {
            $nameLike = $this->formatToFuzzySearch($criteria['name']);
            $stmt->bindStrValue('nameLike', $nameLike);
        }
        //企業・店舗の指定
        if ($criteria['kigyoCode']) {
            $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        }
        if ($criteria['tenpoCode']) {
            $stmt->bindIntValue('tenpoCode', $criteria['tenpoCode']);
        } else {
            if ($tenpoPKeyList) {
                foreach ($tenpoPKeyList as $idx => $tenpoPKey) {
                    $kigyoCodeKey = 'kigyoPCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                    $tenpoCodeKey = 'tenpoPCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                    $stmt->bindIntValue($kigyoCodeKey, intval(substr($tenpoPKey, 0, 8)));
                    $stmt->bindIntValue($tenpoCodeKey, intval(substr($tenpoPKey, 8, 4)));
                }
            }
        }
        return $stmt;
    }
}