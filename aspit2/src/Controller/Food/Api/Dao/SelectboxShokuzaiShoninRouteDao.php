<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Api\Dao;

//インポート
use App\Common\Dao\AspitStatement;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\KigyoTenpoSelection;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseArgumentException;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Exception\AspitUnimplementedException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;

/**
 * 「食材承認ルート」セレクトボックス・検索レイヤ用のDAOクラス。
 *
 * このクラスの修正時は以下ファイルも更新すること！！
 * ・doc\セレクトボックス・検索レイヤ共通部品の個別パラメータ\shokuzaiShoninRoute.md
 *
 * ★食材承認ルート検索レイヤは準備しない。
 * ★企業CDが一意にならない場合エラーとなることに注意。
 * ★FCジー・FCザーはサポート無し
 *
 * @category DataAccessObject
 * @version  Rev 18.12.20 No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) 新規作成 by 吉村
 * @version  Rev 25.8.8   V2A9-1040 SVRの食材マスタ編集権限付与対応（s-1324） SVRユーザに対応 by 吉村
 */
class SelectboxShokuzaiShoninRouteDao extends BaseSelectboxDao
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
     * 「食材承認ルート」リストデータ存在チェック処理。
     *
     * @param array $criteria 検索条件
     *                        企業本部・店舗・SVRユーザログオン時：
     *                        [
     *                        'fcmode'     => 'FCMode',
     *                        'tenpoKubun' => '抽出店舗区分',
     *                        'baseDate'   => '閉店基点日(yyyy/MM/dd)',
     *                        ]
     *                        仕入先ユーザログオン時：
     *                        [
     *                        'kigyoTenpo'      => '企業店舗選択',
     *                        'tenpoKubun'      => '抽出店舗区分',
     *                        'baseDate'        => '閉店基点日(yyyy/MM/dd)',
     *                        'maintenanceOnly' => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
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
     * 「食材承認ルート」セレクトボックス用リストデータ取得処理。
     *
     * @param array $criteria 検索条件
     *                        企業本部・店舗・SVRユーザログオン時：
     *                        [
     *                        'fcmode'          => 'FCMode',
     *                        'tenpoKubun'      => '抽出店舗区分',
     *                        'baseDate'        => '閉店基点日(yyyy/MM/dd)',
     *                        'kigyoCode'       => '企業CD',
     *                        'shiiresakiCode'  => '仕入先CD',
     *                        （※共通項目）
     *                        ]
     *                        仕入先ユーザログオン時：
     *                        [
     *                        'kigyoTenpo'      => '企業店舗選択',
     *                        'tenpoKubun'      => '抽出店舗区分',
     *                        'baseDate'        => '閉店基点日(yyyy/MM/dd)',
     *                        'maintenanceOnly' => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                        'kigyoCode'       => '企業CD',
     *                        （※共通項目）
     *                        ]
     *                        共通項目：
     *                        [
     *                        'masterDefault'   => 'code' or 'pkey'（マスタの[初期値区分]を元に初期選択する） or ''（マスタの[初期値区分]を参照しない）,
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
                'pkey'    => str_pad($row['企業CD'], 8, '0', STR_PAD_LEFT) . str_pad($row['食材承認ﾙｰﾄCD'], 4, '0', STR_PAD_LEFT),
                'code'    => $row['食材承認ﾙｰﾄCD'],
                'name'    => $row['食材承認ﾙｰﾄ名'],
                'default' => $row['初期値区分'],
            ];
            $data[] = $item;
        }
        return $data;
    }

    /**
     * 「食材承認ルート」検索レイヤ用リストデータ取得処理。
     *
     * @param array      $criteria   検索条件
     *                               企業本部・店舗・SVRユーザログオン時：
     *                               [
     *                               'fcmode'          => 'FCMode',
     *                               'tenpoKubun'      => '抽出店舗区分',
     *                               'baseDate'        => '閉店基点日(yyyy/MM/dd)',
     *                               'kigyoCode'       => '企業CD',
     *                               'shiiresakiCode'  => '仕入先CD',
     *                               （※共通項目）
     *                               ]
     *                               仕入先ユーザログオン時：
     *                               [
     *                               'kigyoTenpo'      => '企業店舗選択',
     *                               'tenpoKubun'      => '抽出店舗区分',
     *                               'baseDate'        => '閉店基点日(yyyy/MM/dd)',
     *                               'maintenanceOnly' => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                               'kigyoCode'       => '企業CD',
     *                               （※共通項目）
     *                               ]
     *                               共通項目：
     *                               [
     *                               'codeFrom'  => '食材承認ﾙｰﾄCD(From)',
     *                               'codeTo'    => '食材承認ﾙｰﾄCD(To)',
     *                               'name'      => '食材承認ﾙｰﾄ名',
     *                               ]
     * @param PagingItem $pagingData ページネーション用
     * @return PagingItem
     * @throws AspitException DBエラー発生時
     */
    public function selectPageData(array $criteria, PagingItem $pagingData): PagingItem
    {
        //サポート無し
        throw new AspitUnimplementedException();
    }

    /**
     * プリペアドステートメントの作成処理。
     *
     * @param array $criteria 検索条件
     *                        企業本部・店舗・SVRユーザログオン時：
     *                        [
     *                        'fcmode'          => 'FCMode',
     *                        'tenpoKubun'      => '抽出店舗区分',
     *                        'baseDate'        => '閉店基点日(yyyy/MM/dd)',
     *                        'kigyoCode'       => '企業CD',
     *                        'shiiresakiCode'  => '仕入先CD',
     *                        （※共通項目）
     *                        ]
     *                        仕入先ユーザログオン時：
     *                        [
     *                        'kigyoTenpo'      => '企業店舗選択',
     *                        'tenpoKubun'      => '抽出店舗区分',
     *                        'baseDate'        => '閉店基点日(yyyy/MM/dd)',
     *                        'maintenanceOnly' => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                        'kigyoCode'       => '企業CD',
     *                        （※共通項目）
     *                        ]
     *                        共通項目：
     *                        [
     *                        'codeFrom'  => '食材承認ﾙｰﾄCD(From)',
     *                        'codeTo'    => '食材承認ﾙｰﾄCD(To)',
     *                        'name'      => '食材承認ﾙｰﾄ名',
     *                        ]
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createStatement(array $criteria): AspitStatement
    {
        //条件のデフォルト値をマージ
        $criteria += [
            'fcmode'          => FcMode::NORMAL,
            'kigyoTenpo'      => KigyoTenpoSelection::KIGYO_SELECTION,
            'tenpoKubun'      => TenpoKubun::ALL,
            'baseDate'        => '',
            'maintenanceOnly' => 0,
            'shiiresakiCode'  => 0,
            'kigyoCode'       => 0,
            'codeFrom'        => 0,
            'codeTo'          => 9999,
            'name'            => '',
        ];

        //利用可否確認
        $aspitSession = $this->getAspitSession();
        switch ($aspitSession->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
                if ($criteria['fcmode'] === FcMode::NORMAL) {
                    //OK（Rev 18.12.20に実装）
                    $criteria['kigyoCode'] = $this->getAspitSession()->workComCode();
                } else {
                    //FCジー・FCザーはサポート無し
                    throw new AspitUnexpectedException();
                }
                break;
            case UserType::SHIIRE:
                //OK（Rev 18.12.20に実装）
                $criteria['shiiresakiCode'] = $this->getAspitSession()->workComCode();
                break;
            case UserType::SVR:
                //OK（Rev 25.8.8に実装）
                break;
            default:
                //他（管理者・SVR・メーカー）はサポート無し
                throw new AspitUnexpectedException();
        }

        //条件の詳細確認
        //・コード（From・To）
        $criteria['codeFrom'] = ctype_digit($criteria['codeFrom']) ? (int)$criteria['codeFrom'] : 0;
        $criteria['codeTo'] = ctype_digit($criteria['codeTo']) ? (int)$criteria['codeTo'] : 9999;
        //・仕入先CD
        $criteria['shiiresakiCode'] = ctype_digit($criteria['shiiresakiCode']) ? (int)$criteria['shiiresakiCode'] : 0;
        //・企業CD
        $criteria['kigyoCode'] = ctype_digit($criteria['kigyoCode']) ? (int)$criteria['kigyoCode'] : 0;
        //・仕入先設定の有無
        $existShiiresakiSetting = $this->selectExistShiiresakiSetting($criteria);

        //SQL構築
        if ($existShiiresakiSetting) {
            $sql = <<<SQL
SELECT
 [M_食材承認ルート].[企業CD]
,[M_食材承認ルート].[食材承認ﾙｰﾄCD]
,[M_食材承認ルート].[食材承認ﾙｰﾄ名]
,[M_食材承認ルート_仕入先].[初期値区分]
FROM [M_食材承認ルート] WITH(NOLOCK)
INNER JOIN [M_食材承認ルート_仕入先] WITH(NOLOCK)
   ON [M_食材承認ルート_仕入先].[企業CD] = [M_食材承認ルート].[企業CD]
  AND [M_食材承認ルート_仕入先].[仕入先CD] = :shiiresakiCode
  AND [M_食材承認ルート_仕入先].[食材承認ﾙｰﾄCD] = [M_食材承認ルート].[食材承認ﾙｰﾄCD]
WHERE [M_食材承認ルート].[企業CD] = :kigyoCode
  AND [M_食材承認ルート].[食材承認ﾙｰﾄCD] BETWEEN :codeFrom AND :codeTo
  AND [M_食材承認ルート].[食材承認ﾙｰﾄ名] LIKE :nameLike
ORDER BY
 [M_食材承認ルート].[企業CD]
,[M_食材承認ルート].[食材承認ﾙｰﾄCD]
SQL;
        } else {
            $sql = <<<SQL
SELECT
 [M_食材承認ルート].[企業CD]
,[M_食材承認ルート].[食材承認ﾙｰﾄCD]
,[M_食材承認ルート].[食材承認ﾙｰﾄ名]
,[M_食材承認ルート].[初期値区分]
FROM [M_食材承認ルート] WITH(NOLOCK)
WHERE [M_食材承認ルート].[企業CD] = :kigyoCode
  AND [M_食材承認ルート].[食材承認ﾙｰﾄCD] BETWEEN :codeFrom AND :codeTo
  AND [M_食材承認ルート].[食材承認ﾙｰﾄ名] LIKE :nameLike
  AND EXISTS
(SELECT * FROM [M_食材承認ルート設定] WITH(NOLOCK)
 WHERE [M_食材承認ルート設定].[企業CD] = [M_食材承認ルート].[企業CD]
 AND [M_食材承認ルート設定].[食材承認ﾙｰﾄCD] = [M_食材承認ルート].[食材承認ﾙｰﾄCD]
)
ORDER BY
 [M_食材承認ルート].[企業CD]
,[M_食材承認ルート].[食材承認ﾙｰﾄCD]
SQL;
        }

        if ($criteria['kigyoCode'] > 0) {
            //OK
        } else {
            //参照可能企業に絞り込み
            switch ($aspitSession->workUserType()) {
                case UserType::HONBU:
                case UserType::TENPO:
                case UserType::SVR:
                    $kigyoSubQuery = $this->getSelectedKigyoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');
                    break;
                default:
                    //他は企業CD必須
                    throw new AspitUnexpectedException();
            }
            $sql = str_replace('[M_食材承認ルート].[企業CD] = :kigyoCode', "EXISTS (SELECT * FROM ($kigyoSubQuery) AS 抽出企業 WHERE 抽出企業.[企業CD] = [M_食材承認ルート].[企業CD])", $sql);
        }

        if ($criteria['name'] === '') {
            $sql = str_replace(' AND [M_食材承認ルート].[食材承認ﾙｰﾄ名] LIKE :nameLike', '', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('codeFrom', $criteria['codeFrom']);
        $stmt->bindIntValue('codeTo', $criteria['codeTo']);
        if ($criteria['name'] !== '') {
            $nameLike = $this->formatToFuzzySearch($criteria['name']);
            $stmt->bindStrValue('nameLike', $nameLike);
        }
        if ($criteria['kigyoCode'] > 0) {
            $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        } else {
            switch ($aspitSession->workUserType()) {
                case UserType::HONBU:
                case UserType::TENPO:
                case UserType::SVR:
                    $this->bindSelectedKigyoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');
                    break;
                default:
                    //他は企業CD必須
                    throw new AspitUnexpectedException();
            }
        }
        if ($existShiiresakiSetting) {
            $stmt->bindIntValue('shiiresakiCode', $criteria['shiiresakiCode']);
        }
        return $stmt;
    }


    /**
     * 仕入先設定の有無を取得する処理。
     *
     * @param array $criteria 検索条件
     * @return bool 仕入先設定が存在する場合true
     * @throws AspitDatabaseArgumentException 企業CDが一意にならない場合はエラー
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectExistShiiresakiSetting(array $criteria): bool
    {
        $sql = <<<SQL
SELECT * FROM [M_食材承認ルート_仕入先] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
   AND [仕入先CD] = :shiiresakiCode
SQL;
        $stmt = $this->prepare($sql);
        if ($criteria['shiiresakiCode'] > 0) {
            $stmt->bindIntValue('shiiresakiCode', $criteria['shiiresakiCode']);
        } else {
            return false;
        }
        if ($criteria['kigyoCode'] > 0) {
            $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        } else {
            throw new AspitDatabaseArgumentException($criteria['kigyoCode']);
        }
        return $stmt->selectExistData();
    }

    /**
     * セレクトボックス用デフォルト値取得処理。
     *
     * 以下の仕様に従うように実装。
     * ・$criteriaの指定があり、「仕入先が一意に決まらない場合　もしくは　一意に決まるが仕入先用のルート設定が無い場合」→「M_食材承認ルート.初期値区分=1 の内容」
     * ・$criteriaの指定があり、「仕入先が一意に決まり、仕入先用のルート設定がある場合」→「M_食材承認ルート_仕入先.初期値区分=1 の内容」
     *
     * @param array $criteria 検索条件
     *                        企業本部・店舗・SVRユーザログオン時：
     *                        [
     *                        'fcmode'          => 'FCMode',
     *                        'tenpoKubun'      => '抽出店舗区分',
     *                        'baseDate'        => '閉店基点日(yyyy/MM/dd)',
     *                        'kigyoCode'       => '企業CD',
     *                        'shiiresakiCode'  => '仕入先CD',
     *                        （※共通項目）
     *                        ]
     *                        仕入先ユーザログオン時：
     *                        [
     *                        'kigyoTenpo'      => '企業店舗選択',
     *                        'tenpoKubun'      => '抽出店舗区分',
     *                        'baseDate'        => '閉店基点日(yyyy/MM/dd)',
     *                        'maintenanceOnly' => 0 or 1（メンテナンス企業限定フラグ・企業店舗選択＝1の場合のみ有効）
     *                        'kigyoCode'       => '企業CD',
     *                        （※共通項目）
     *                        ]
     *                        共通項目：
     *                        [
     *                        'masterDefault'   => 'code' or 'pkey'（マスタの[初期値区分]を元に初期選択する） or ''（マスタの[初期値区分]を参照しない）,
     *                        ]
     * @param array $data     セレクトボックス用リストデータ
     * @return string デフォルト値の指定がある場合、'null'以外。
     */
    public function selectDefaultValue(array $criteria, array $data): string
    {
        if (!$data) {
            return 'null';
        }
        if (count($data) === 1) {
            return 'null';
        }
        //条件のデフォルト値をマージ
        $criteria += [
            'masterDefault' => '',
        ];
        switch ($criteria['masterDefault']) {
            case 'code':
                $key = 'code';
                break;
            case 'pkey':
                $key = 'pkey';
                break;
            default:
                return 'null';
        }

        //結果データ作成
        $defaultList = [];
        foreach ($data as $item) {
            if ($item['default']) {
                $defaultList[] = $item[$key];
            }
        }
        if ($defaultList) {
            return implode(',', $defaultList);
        } else {
            return 'null';
        }
    }
}
