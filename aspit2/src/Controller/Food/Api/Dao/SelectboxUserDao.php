<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Api\Dao;

//インポート
use App\Common\Dao\AspitStatement;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseArgumentException;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Exception\AspitUnimplementedException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;

/**
 * 「ユーザ」検索レイヤ用のDAOクラス。
 *
 * このクラスの修正時は以下ファイルも更新すること！！
 * ・doc\テキスト型の検索レイヤについて\user.md
 *
 * ★「ユーザ」の注意事項：セレクトボックスはサポート無し。当面は本部ユーザのみの利用。
 *
 * @category DataAccessObject
 * @version  Rev 18.12.25 No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) 新規作成 by 吉村
 * @version  Rev 23.7.11  V2A9-98食の安心情報サービス　リニューアル 仕入先対応 by 徳永
 * @version  Rev 25.3.10  V2A9-1156 食の安心情報サービス機能拡張の件 (s-1371) by 伊藤
 */
class SelectboxUserDao extends BaseSelectboxDao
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
     * 「ユーザ」リストデータ存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistList(array $criteria): bool
    {
        //サポート無し
        throw new AspitUnimplementedException();
    }

    /**
     * 「ユーザ」セレクトボックス用リストデータ取得処理。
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
     * 「ユーザ」検索レイヤ用リストデータ取得処理。
     *
     * @param array      $criteria   検索条件
     *                               [
     *                               'searchUserType'        => '検索利用者区分・1:管理者、2:仕入先、3:本部、4:店舗、5:SVR、6:メーカー',
     *                               'searchUser_userId'     => 'ユーザID',
     *                               'searchUser_userName'   => 'ユーザ名',
     *                               'searchUser_belongName' => '本部・店舗・営業所名',
     *                               'search'                => '0:検索、1:ページ遷移',
     *                               ]
     * @param PagingItem $pagingData ページネーション用
     * @return PagingItem
     * @throws AspitException DBエラー発生時
     */
    public function selectPageData(array $criteria, PagingItem $pagingData): PagingItem
    {
        //アクセスログの出力
        if ($criteria['search']) {
            $this->logger->access('ユーザ検索');
        }

        //プリペアドステートメント
        $stmt = $this->createStatement($criteria);

        //ページ制御取得
        $pagingData = $stmt->selectPageData($pagingData);

        //データ取得成功時アクセスログの出力
        if ($criteria['search'] && $pagingData->total > 0) {
            $this->logger->accessSuccess('ユーザ検索');
        }
        return $pagingData;
    }

    /**
     * プリペアドステートメントの作成処理。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'searchUserType'        => '検索利用者区分・1:管理者、2:仕入先、3:本部、4:店舗、5:SVR、6:メーカー',
     *                        'searchUser_userId'     => 'ユーザID',
     *                        'searchUser_userName'   => 'ユーザ名',
     *                        'searchUser_belongName' => '本部・店舗・営業所名',
     *                        'requireSafetyModule'   => '食の安心モジュール使用判定条件 0:無、1:有',
     *                        ]
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createStatement(array $criteria): AspitStatement
    {
        $aspitSession = $this->getAspitSession();
        //条件のデフォルト値をマージ
        $criteria += [
            'searchUserType'        => $aspitSession->workUserType(),
            'searchUser_userId'     => '',
            'searchUser_userName'   => '',
            'searchUser_belongName' => '',
            'requireSafetyModule' => '0',
        ];

        $searchUserTypeList = explode(',', $criteria['searchUserType']);

        //利用可否確認・SQL構築
        switch ($aspitSession->workUserType()) {
            case UserType::ASPIT:
                //管理者はサポート無し
                throw new AspitUnexpectedException();
            case UserType::SHIIRE:
                //（Rev 25.3.10に実装）
                if ($criteria["requireSafetyModule"] === "1") {
                    $sql = <<<SQL
SELECT DISTINCT
[M_ユーザ].[ﾕｰｻﾞID]
,[M_仕入先営業所].[営業所名称] AS 所属名称
,ISNULL([M_ユーザ].[ﾕｰｻﾞ名], '') AS [ﾕｰｻﾞ名]
FROM [M_ユーザ] WITH(NOLOCK)
LEFT JOIN [M_仕入先] WITH(NOLOCK)
  ON [M_仕入先].[仕入先CD] = [M_ユーザ].[企業CD]
LEFT JOIN [M_仕入先営業所] WITH(NOLOCK)
  ON [M_仕入先営業所].[仕入先CD] = [M_ユーザ].[企業CD]
  AND [M_仕入先営業所].[営業所CD] = [M_ユーザ].[店舗CD]
LEFT JOIN [M_ﾒﾆｭｰ管理] WITH(NOLOCK)
  ON [M_ユーザ].[ﾕｰｻﾞID] = [M_ﾒﾆｭｰ管理].[ﾕｰｻﾞID]
  AND [M_ユーザ].[企業CD] = [M_ﾒﾆｭｰ管理].[企業CD]
LEFT JOIN [M_ﾒﾆｭｰ定義] WITH(NOLOCK)
  ON [M_ユーザ].[利用者区分] = [M_ﾒﾆｭｰ定義].[GPID]
  AND [M_ﾒﾆｭｰ管理].[ﾒﾆｭｰ番号] = [M_ﾒﾆｭｰ定義].[ﾒﾆｭｰID]
WHERE [M_仕入先].[仕入先CD] = :kigyoCode
  AND [M_ユーザ].[利用者区分] = 2
  AND [M_ユーザ].[ﾕｰｻﾞID] LIKE :userIdLike
  AND [M_ユーザ].[ﾕｰｻﾞ名] LIKE :userNameLike
  AND [M_ユーザ].[店舗名称] LIKE :belongNameLike
  AND [M_ﾒﾆｭｰ定義].[ｸﾞﾙｰﾌﾟ名称] = '食の安心情報'
  AND ([M_ユーザ].[ﾒｰﾙｱﾄﾞﾚｽ] <> '' AND [M_ユーザ].[ﾒｰﾙｱﾄﾞﾚｽ] IS NOT NULL)
ORDER BY
  [M_ユーザ].[ﾕｰｻﾞID]
SQL;
                } else {
                    //（Rev 23.7.11に実装）
                    $sql = <<<SQL
SELECT
[M_ユーザ].[ﾕｰｻﾞID]
,[M_仕入先営業所].[営業所名称] AS 所属名称
,ISNULL([M_ユーザ].[ﾕｰｻﾞ名], '') AS [ﾕｰｻﾞ名]
FROM [M_ユーザ] WITH(NOLOCK)
LEFT JOIN [M_仕入先] WITH(NOLOCK)
  ON [M_仕入先].[仕入先CD] = [M_ユーザ].[企業CD]
LEFT JOIN [M_仕入先営業所] WITH(NOLOCK)
  ON [M_仕入先営業所].[仕入先CD] = [M_ユーザ].[企業CD]
  AND [M_仕入先営業所].[営業所CD] = [M_ユーザ].[店舗CD]
WHERE [M_仕入先].[仕入先CD] = :kigyoCode
  AND [M_ユーザ].[利用者区分] = 2
  AND [M_ユーザ].[ﾕｰｻﾞID] LIKE :userIdLike
  AND [M_ユーザ].[ﾕｰｻﾞ名] LIKE :userNameLike
  AND [M_ユーザ].[店舗名称] LIKE :belongNameLike
ORDER BY
  [M_ユーザ].[ﾕｰｻﾞID]
SQL;
                }
                break;

            case UserType::HONBU:
            case UserType::TENPO:
            if ($criteria["requireSafetyModule"] === "1") {
                //（Rev 25.3.10に実装）
                $sql = <<<SQL
SELECT DISTINCT
 [M_ユーザ].[ﾕｰｻﾞID]
,[M_店舗].[店舗名称] AS 所属名称
,ISNULL([M_ユーザ].[ﾕｰｻﾞ名], '') AS [ﾕｰｻﾞ名]
FROM [M_ユーザ] WITH(NOLOCK)
INNER JOIN [M_店舗] WITH(NOLOCK)
   ON [M_店舗].[企業CD] = [M_ユーザ].[企業CD]
  AND [M_店舗].[店舗CD] = [M_ユーザ].[店舗CD]
LEFT JOIN [M_ﾒﾆｭｰ管理] WITH(NOLOCK)
  ON [M_ユーザ].[ﾕｰｻﾞID] = [M_ﾒﾆｭｰ管理].[ﾕｰｻﾞID]
  AND [M_ユーザ].[企業CD] = [M_ﾒﾆｭｰ管理].[企業CD]
LEFT JOIN [M_ﾒﾆｭｰ定義] WITH(NOLOCK)
  ON [M_ユーザ].[利用者区分] = [M_ﾒﾆｭｰ定義].[GPID]
  AND [M_ﾒﾆｭｰ管理].[ﾒﾆｭｰ番号] = [M_ﾒﾆｭｰ定義].[ﾒﾆｭｰID]
WHERE [M_店舗].[企業CD] = :kigyoCode
  AND [M_店舗].[店舗CD] = :tenpoCode
  AND [M_ユーザ].[利用者区分] IN (3, 4)
  AND [M_ユーザ].[ﾕｰｻﾞID] LIKE :userIdLike
  AND [M_ユーザ].[ﾕｰｻﾞ名] LIKE :userNameLike
  AND [M_ユーザ].[店舗名称] LIKE :belongNameLike
  AND [M_ﾒﾆｭｰ定義].[ｸﾞﾙｰﾌﾟ名称] = '食の安心情報'
  AND ([M_ユーザ].[ﾒｰﾙｱﾄﾞﾚｽ] <> '' AND [M_ユーザ].[ﾒｰﾙｱﾄﾞﾚｽ] IS NOT NULL)
ORDER BY
 [M_ユーザ].[ﾕｰｻﾞID]
SQL;
            } else {
                //OK（Rev 18.12.25に実装）
                $sql = <<<SQL
SELECT
 [M_ユーザ].[ﾕｰｻﾞID]
,[M_店舗].[店舗名称] AS 所属名称
,ISNULL([M_ユーザ].[ﾕｰｻﾞ名], '') AS [ﾕｰｻﾞ名]
FROM [M_ユーザ] WITH(NOLOCK)
INNER JOIN [M_店舗] WITH(NOLOCK)
   ON [M_店舗].[企業CD] = [M_ユーザ].[企業CD]
  AND [M_店舗].[店舗CD] = [M_ユーザ].[店舗CD]
WHERE [M_店舗].[企業CD] = :kigyoCode
  AND [M_店舗].[店舗CD] = :tenpoCode
  AND [M_ユーザ].[利用者区分] IN (3, 4)
  AND [M_ユーザ].[ﾕｰｻﾞID] LIKE :userIdLike
  AND [M_ユーザ].[ﾕｰｻﾞ名] LIKE :userNameLike
  AND [M_ユーザ].[店舗名称] LIKE :belongNameLike
ORDER BY
 [M_ユーザ].[ﾕｰｻﾞID]
SQL;
            }
            if ($aspitSession->workUserType() === UserType::HONBU) {
                    $sql = str_replace('AND [M_店舗].[店舗CD] = :tenpoCode', '', $sql);
                }
                $list = [];
                foreach ($searchUserTypeList as $userType) {
                    switch ($userType) {
                        case UserType::HONBU:
                            if ($aspitSession->workUserType() === UserType::HONBU) {
                                $list[] = $userType;
                                break;
                            } else {
                                throw new AspitDatabaseArgumentException($criteria['searchUserType']);
                            }
                        case UserType::TENPO:
                            $list[] = $userType;
                            break;
                        default:
                            throw new AspitDatabaseArgumentException($criteria['searchUserType']);
                    }
                }
                $sql = str_replace('[利用者区分] IN (3, 4)', '[利用者区分] IN (' . implode(', ', $list) . ')', $sql);
                break;
            case UserType::SVR:
                //SVRはサポート無し
                throw new AspitUnexpectedException();
            case UserType::MAKER:
                if ($criteria["requireSafetyModule"] === "1") {
                    //（Rev 25.3.10に実装）
                    $sql = <<<SQL
SELECT DISTINCT
 [M_ユーザ].[ﾕｰｻﾞID]
,ISNULL([M_ユーザ].[ﾕｰｻﾞ名], '') AS [ﾕｰｻﾞ名]
FROM [M_ユーザ] WITH(NOLOCK)
INNER JOIN [M_ﾒｰｶｰ] WITH(NOLOCK)
  ON [M_ﾒｰｶｰ].[ASPITﾒｰｶｰCD] = [M_ユーザ].[企業CD]
LEFT JOIN [M_ﾒﾆｭｰ管理] WITH(NOLOCK)
  ON [M_ユーザ].[ﾕｰｻﾞID] = [M_ﾒﾆｭｰ管理].[ﾕｰｻﾞID]
  AND [M_ユーザ].[企業CD] = [M_ﾒﾆｭｰ管理].[企業CD]
LEFT JOIN [M_ﾒﾆｭｰ定義] WITH(NOLOCK)
  ON [M_ユーザ].[利用者区分] = [M_ﾒﾆｭｰ定義].[GPID]
  AND [M_ﾒﾆｭｰ管理].[ﾒﾆｭｰ番号] = [M_ﾒﾆｭｰ定義].[ﾒﾆｭｰID]
WHERE [M_ﾒｰｶｰ].[ASPITﾒｰｶｰCD] = :kigyoCode
  AND [M_ユーザ].[利用者区分] = 6
  AND [M_ユーザ].[ﾕｰｻﾞID] LIKE :userIdLike
  AND [M_ユーザ].[ﾕｰｻﾞ名] LIKE :userNameLike
  AND [M_ﾒﾆｭｰ定義].[ｸﾞﾙｰﾌﾟ名称] = '食の安心情報'
  AND ([M_ユーザ].[ﾒｰﾙｱﾄﾞﾚｽ] <> '' AND [M_ユーザ].[ﾒｰﾙｱﾄﾞﾚｽ] IS NOT NULL)
ORDER BY
  [M_ユーザ].[ﾕｰｻﾞID]
SQL;
                } else {
                    //（Rev 23.7.11に実装）
                    $sql = <<<SQL
SELECT
 [M_ユーザ].[ﾕｰｻﾞID]
,ISNULL([M_ユーザ].[ﾕｰｻﾞ名], '') AS [ﾕｰｻﾞ名]
FROM [M_ユーザ] WITH(NOLOCK)
INNER JOIN [M_ﾒｰｶｰ] WITH(NOLOCK)
  ON [M_ﾒｰｶｰ].[ASPITﾒｰｶｰCD] = [M_ユーザ].[企業CD]
WHERE [M_ﾒｰｶｰ].[ASPITﾒｰｶｰCD] = :kigyoCode
  AND [M_ユーザ].[利用者区分] = 6
  AND [M_ユーザ].[ﾕｰｻﾞID] LIKE :userIdLike
  AND [M_ユーザ].[ﾕｰｻﾞ名] LIKE :userNameLike
ORDER BY
  [M_ユーザ].[ﾕｰｻﾞID]
SQL;
                }
                break;
            default:
                throw new AspitUnexpectedException();
        }
        if ($criteria['searchUser_userId'] === '') {
            $sql = str_replace(' AND [M_ユーザ].[ﾕｰｻﾞID] LIKE :userIdLike', '', $sql);
        }
        if ($criteria['searchUser_userName'] === '') {
            $sql = str_replace(' AND [M_ユーザ].[ﾕｰｻﾞ名] LIKE :userNameLike', '', $sql);
        }
        if ($criteria['searchUser_belongName'] === '') {
            $sql = str_replace(' AND [M_ユーザ].[店舗名称] LIKE :belongNameLike', '', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        switch ($aspitSession->workUserType()) {
            case UserType::ASPIT:
                //管理者はサポート無し
                throw new AspitUnexpectedException();
            case UserType::SHIIRE:
            case UserType::MAKER:
                $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
                break;
            case UserType::HONBU:
            case UserType::TENPO:
                $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
                if ($aspitSession->workUserType() === UserType::TENPO) {
                    $stmt->bindIntValue('tenpoCode', $aspitSession->workBrcCode());
                }
                break;
            case UserType::SVR:
                //SVRはサポート無し
                throw new AspitUnexpectedException();
            default:
                throw new AspitUnexpectedException();

        }
        if ($criteria['searchUser_userId'] !== '') {
            $userIdLike = $this->formatToFuzzySearch($criteria['searchUser_userId']);
            $stmt->bindStrValue('userIdLike', $userIdLike);
        }
        if ($criteria['searchUser_userName'] !== '') {
            $userNameLike = $this->formatToFuzzySearch($criteria['searchUser_userName']);
            $stmt->bindStrValue('userNameLike', $userNameLike);
        }
        if ($criteria['searchUser_belongName'] !== '') {
            $belongNameLike = $this->formatToFuzzySearch($criteria['searchUser_belongName']);
            $stmt->bindStrValue('belongNameLike', $belongNameLike);
        }
        return $stmt;
    }
}
