<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Api\Dao;

//インポート
use App\Common\Dao\AspitStatement;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;

/**
 * 「メニュー部門」セレクトボックス・検索レイヤ用のDAOクラス。
 *
 *  このクラスの修正時は以下ファイルも更新すること！！
 *  ・doc\セレクトボックス・検索レイヤ共通部品の個別パラメータ\menuBumon.md
 *
 * @category DataAccessObject
 * @version  Rev 23.9.26 V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 * @version  Rev 24.2.29 V2A9-514 メニューマスタ内におけるレシピ原価反映の改修 by 鈴木隆士
 */
class SelectboxMenuBumonDao extends BaseSelectboxDao
{
    /** @var int 業態店舗区分：業態メニュー部門と店舗メニュー部門のUNION */
    const GYOTAI_TENPO_KUBUN_UNION = 0;

    /** @var int 業態店舗区分：業態メニュー部門 */
    const GYOTAI_TENPO_KUBUN_GYOTAI = 1;

    /** @var int 業態店舗区分：店舗メニュー部門 */
    const GYOTAI_TENPO_KUBUN_TENPO = 2;

    /** @var int 業態店舗区分：業態メニュー使用か店舗メニュー使用かを判断 */
    const GYOTAI_TENPO_KUBUN_ANALYZE = 3;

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
     * 「メニュー部門」リストデータ存在チェック処理。
     *
     * @param array $criteria 検索条件<br>
     *                        [<br>
     *                        'fcmode'           => 'FCMode',<br>
     *                        'tenpoKubun'       => '抽出店舗区分',<br>
     *                        'baseDate'         => '閉店基点日(yyyy/MM/dd)',<br>
     *                        'kigyoCode'        => '企業CD',<br>
     *                        'gyotaiCode'       => '業態CD',<br>
     *                        'tenpoCode'        => '店舗CD',<br>
     *                        'bumonCode'        => '部門CD',<br>
     *                        'menuGroupCode'    => 'メニューグループCD',<br>
     *                        'gyotaiTenpoKubun' => '業態店舗区分',<br>
     *                        'isSafety'         => '1 :食の安心機能(FMR060)で使用 0:通常使用',<br>
     *                        'tenpoMenuFlg'     => '1 :店舗絞込を行う 0: 行わない ※isSafetyが1の場合のみ有効'<br>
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
     * 「メニュー部門」セレクトボックス用リストデータ取得処理。
     *
     * @param array $criteria   検索条件<br>
     *                          [<br>
     *                          'fcmode'           => 'FCMode',<br>
     *                          'tenpoKubun'       => '抽出店舗区分',<br>
     *                          'baseDate'         => '閉店基点日(yyyy/MM/dd)',<br>
     *                          'kigyoCode'        => '企業CD',<br>
     *                          'gyotaiCode'       => '業態CD',<br>
     *                          'tenpoCode'        => '店舗CD',<br>
     *                          'bumonCode'        => '部門CD',<br>
     *                          'menuGroupCode'    => 'メニューグループCD',<br>
     *                          'gyotaiTenpoKubun' => '業態店舗区分',<br>
     *                          'groupingName'     => 0 or 1 (option): == 1 の場合、[企業CD] == [ﾒﾆｭｰ部門CD] の場合の名称が複数存在する場合に名称をグルーピングする<br>
     *                          'isSafety'         => '1 :食の安心機能(FMR060)で使用 0:通常使用',<br>
     *                          'tenpoMenuFlg'     => '1 :店舗絞込を行う 0: 行わない ※isSafetyが1の場合のみ有効'<br>
     *                          ]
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

        // グルーピングを行う場合の処理
        if ($criteria['groupingName']) {

            $beforeKigyoCode = -1;
            $beforeBumonCode = -1;
            $grouping = true;

            foreach ($rows as $row) {

                // 同一のキー（企業CDとメニュー部門CD）を持つデータが複数ある場合
                if ($row['ﾒﾆｭｰ部門CD'] == $beforeBumonCode &&
                    $row['企業CD'] == $beforeKigyoCode) {

                    // 2個目の重複データの場合、{$data} の最後の要素のメニュー部門名称に '　他' を付け加える
                    if ($grouping) {
                        $data[array_key_last($data)]['name'] .= '　他';
                        $grouping = false;
                    }
                    continue;
                }

                $item = [
                    'code'     => $row['ﾒﾆｭｰ部門CD'],
                    'name'     => $row['ﾒﾆｭｰ部門名称'],
                    'codeName' => sprintf('%04d', $row['ﾒﾆｭｰ部門CD']) . $row['ﾒﾆｭｰ部門名称'], // 0埋め4桁のﾒﾆｭｰ部門CD + ﾒﾆｭｰ部門名称
                ];
                $data[] = $item;

                $beforeKigyoCode = $row['企業CD'];
                $beforeBumonCode = $row['ﾒﾆｭｰ部門CD'];
                $grouping = true;
            }
            return $data;
        }

        foreach ($rows as $row) {
            $item = [
                'code'     => $row['ﾒﾆｭｰ部門CD'],
                'name'     => $row['ﾒﾆｭｰ部門名称'],
                'codeName' => sprintf('%04d', $row['ﾒﾆｭｰ部門CD']) . $row['ﾒﾆｭｰ部門名称'], // 0埋め4桁のﾒﾆｭｰ部門CD + ﾒﾆｭｰ部門名称
            ];
            $data[] = $item;
        }
        return $data;
    }

    /**
     * 「メニュー部門」検索レイヤ用リストデータ取得処理。
     *
     * @param array $criteria   検索条件<br>
     *                          [<br>
     *                          'fcmode'           => 'FCMode',<br>
     *                          'tenpoKubun'       => '抽出店舗区分',<br>
     *                          'baseDate'         => '閉店基点日(yyyy/MM/dd)',<br>
     *                          'kigyoCode'        => '企業CD',<br>
     *                          'gyotaiCode'       => '業態CD',<br>
     *                          'tenpoCode'        => '店舗CD',<br>
     *                          'bumonCode'        => '部門CD',<br>
     *                          'menuGroupCode'    => 'メニューグループCD',<br>
     *                          'gyotaiTenpoKubun' => '業態店舗区分',<br>
     *                          'isSafety'         => '1 :食の安心機能(FMR060)で使用 0:通常使用',<br>
     *                          'tenpoMenuFlg'     => '1 :店舗絞込を行う 0: 行わない ※isSafetyが1の場合のみ有効'<br>
     *                          ]
     * @param PagingItem $pagingData ページネーション用
     * @return PagingItem
     * @throws AspitException DBエラー発生時
     */
    public function selectPageData(array $criteria, PagingItem $pagingData): PagingItem
    {
        //プリペアドステートメント
        $stmt = $this->createStatement($criteria);

        //ページ制御取得
        $pagingData = $stmt->selectPageData($pagingData);
        $stmt = NULL;

        //結果データ編集
        $data = [];
        foreach ($pagingData->data as $row) {
            $item = [
                'code' => $row['ﾒﾆｭｰ部門CD'],
                'name' => $row['ﾒﾆｭｰ部門名称'],
            ];
            $data[] = $item;
        }
        $pagingData->data = $data;
        return $pagingData;
    }

    /**
     * プリペアドステートメントの作成処理。
     *
     * @param array $criteria        検索条件<br>
     *                               [<br>
     *                               'fcmode'           => 'FCMode',<br>
     *                               'tenpoKubun'       => '抽出店舗区分',<br>
     *                               'baseDate'         => '閉店基点日(yyyy/MM/dd)',<br>
     *                               'kigyoCode'        => '企業CD',<br>
     *                               'gyotaiCode'       => '業態CD',<br>
     *                               'tenpoCode'        => '店舗CD',<br>
     *                               'bumonCode'        => '部門CD',<br>
     *                               'menuGroupCode'    => 'メニューグループCD',<br>
     *                               'gyotaiTenpoKubun' => '業態店舗区分',<br>
     *                               'isSafety'         => '1 :食の安心機能(FMR060)で使用 0:通常使用',<br>
     *                               'tenpoMenuFlg'     => '1 :店舗絞込を行う 0: 行わない ※isSafetyが1の場合のみ有効'<br>
     *                               ]
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createStatement(array $criteria): AspitStatement
    {
        //条件のデフォルト値をマージ
        $criteria += [
            'tenpoCode'    => '0',
            'isSafety'     => '0',
            'tenpoMenuFlg' => '0'
        ];

        // 食の安心フラグが立っている場合、専用メソッドを呼び出す(FMR060で使用)
        if ($criteria['isSafety']) {
            return $this->selectSafetyMenuBumon($criteria);
        }

        //ここから標準実装

        //条件のデフォルト値をマージ
        $criteria += [
            'fcmode'           => FcMode::NORMAL,
            'tenpoKubun'       => TenpoKubun::ALL,
            'baseDate'         => '',
            'kigyoCode'        => 0,
            'gyotaiCode'       => 0,
            'tenpoCode'        => 0,
            'bumonCode'        => 0,
            'gyotaiTenpoKubun' => 0,
            'menuGroupCode'    => 0,
        ];

        //利用可否確認
        $aspitSession = $this->getAspitSession();
        switch ($aspitSession->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
            case UserType::SVR:
                //OK（Rev 24.2.29に実装）
                break;
            default:
                //他（仕入先・管理者・メーカー）はサポート無し
                throw new AspitUnexpectedException();
        }

        //SQL構築用の業態店舗区分取得
        $gyotaiTenpoKubun = $this->getGyotaiTenpoKubun($criteria);

        //SQL構築
        $parameterInfoList = new ParameterInfoList();
        $sqlList = [];

        if ($gyotaiTenpoKubun == self::GYOTAI_TENPO_KUBUN_UNION ||
            $gyotaiTenpoKubun == self::GYOTAI_TENPO_KUBUN_GYOTAI) {

            $sqlGyotai = <<<SQL
SELECT [M_ﾒﾆｭｰ部門].[ﾒﾆｭｰ部門CD]
      ,[M_ﾒﾆｭｰ部門].[ﾒﾆｭｰ部門名称]
      ,[M_ﾒﾆｭｰ部門].[企業CD]
  FROM [M_ﾒﾆｭｰ部門] WITH(NOLOCK)
 WHERE EXISTS
      (SELECT *
         FROM [M_店舗] WITH(NOLOCK)
        WHERE [M_店舗].[企業CD] = [M_ﾒﾆｭｰ部門].[企業CD]
          AND [M_店舗].[業態CD] = [M_ﾒﾆｭｰ部門].[業態CD]
          AND '追加条件'
      )
SQL;

            if ($criteria['fcmode'] == FcMode::NORMAL &&
                $this->getAspitSession()->workUserType() == UserType::TENPO) {

                $addWhereCriteria = '
          AND [M_店舗].[企業CD] = :kigyoCode_1
          AND [M_店舗].[店舗CD] = :tenpoCode_1';
                $parameterInfoList->addIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
                $parameterInfoList->addIntValue('tenpoCode_1', $this->getAspitSession()->workBrcCode());
            } else {

                $addWhereCriteria = '
          AND EXISTS
             (SELECT * FROM (SELECT 1 AS 企業CD, 1 AS 店舗CD
                            ) AS WK_店舗
                           WHERE WK_店舗.企業CD = [M_店舗].[企業CD]
                             AND WK_店舗.店舗CD = [M_店舗].[店舗CD]
             )';

                //企業・店舗の指定チェック
                if ($criteria['kigyoCode']) {
                    $search = 'WK_店舗.企業CD = [M_店舗].[企業CD]';
                    $replace = 'WK_店舗.企業CD = :kigyoCode_2';
                    $addWhereCriteria = str_replace($search, $replace, $addWhereCriteria);
                    $parameterInfoList->addIntValue('kigyoCode_2', $criteria['kigyoCode']);
                }
                if ($criteria['tenpoCode']) {
                    $search = 'WK_店舗.店舗CD = [M_店舗].[店舗CD]';
                    $replace = 'WK_店舗.店舗CD = :tenpoCode_2';
                    $addWhereCriteria = str_replace($search, $replace, $addWhereCriteria);
                    $parameterInfoList->addIntValue('tenpoCode_2', $criteria['tenpoCode']);
                }

                $addWhereCriteria =
                    str_replace("SELECT 1 AS 企業CD, 1 AS 店舗CD",
                        $this->getSelectedTenpoSubQuery_kigyo(
                            $criteria['fcmode'],
                            $criteria['tenpoKubun'],
                            $criteria['baseDate'],
                            'prefix_01'),
                        $addWhereCriteria);
            }

            $sqlGyotai = str_replace("AND '追加条件'", $addWhereCriteria, $sqlGyotai);

            if ($criteria['gyotaiCode'] != 0) {
                $sqlGyotai .= '   AND [M_ﾒﾆｭｰ部門].[業態CD] = :gyotaiCode_1';
                $parameterInfoList->addIntValue('gyotaiCode_1', $criteria['gyotaiCode']);
            }

            if ($criteria['bumonCode'] != 0) {
                $sqlGyotai .= '
   AND EXISTS
      (SELECT *
         FROM [M_部門別売上設定] WITH(NOLOCK)
        WHERE [M_部門別売上設定].[企業CD]     = [M_ﾒﾆｭｰ部門].[企業CD]
          AND [M_部門別売上設定].[業態CD]     = [M_ﾒﾆｭｰ部門].[業態CD]
          AND [M_部門別売上設定].[ﾒﾆｭｰ部門CD] = [M_ﾒﾆｭｰ部門].[ﾒﾆｭｰ部門CD]
          AND [M_部門別売上設定].[部門CD]     = :bumonCode
      )';
                $parameterInfoList->addIntValue('bumonCode', $criteria['bumonCode']);
            }

            if ($criteria['menuGroupCode'] != 0) {
                $sqlGyotai .= '   AND [M_ﾒﾆｭｰ部門].[ﾒﾆｭｰｸﾞﾙｰﾌﾟCD] = :menuGroupCode_1';
                $parameterInfoList->addIntValue('menuGroupCode_1', $criteria['menuGroupCode']);
            }

            $sqlList[] = $sqlGyotai;
        }

        if ($gyotaiTenpoKubun == self::GYOTAI_TENPO_KUBUN_UNION ||
            $gyotaiTenpoKubun == self::GYOTAI_TENPO_KUBUN_TENPO) {

            $sqlTenpo = <<<SQL
SELECT [M_店舗ﾒﾆｭｰ部門].[ﾒﾆｭｰ部門CD]
      ,[M_店舗ﾒﾆｭｰ部門].[ﾒﾆｭｰ部門名称]
      ,[M_店舗ﾒﾆｭｰ部門].[企業CD]
  FROM [M_店舗ﾒﾆｭｰ部門] WITH(NOLOCK)

SQL;

            if ($criteria['fcmode'] == FcMode::NORMAL &&
                $this->getAspitSession()->workUserType() == UserType::TENPO) {

                $sqlTenpo .= '
 WHERE [M_店舗ﾒﾆｭｰ部門].[企業CD] = :kigyoCode_3
   AND [M_店舗ﾒﾆｭｰ部門].[店舗CD] = :tenpoCode_3';
                $parameterInfoList->addIntValue('kigyoCode_3', $this->getAspitSession()->workComCode());
                $parameterInfoList->addIntValue('tenpoCode_3', $this->getAspitSession()->workBrcCode());
            } else {

                $addWhereCriteria = '
 WHERE EXISTS
      (SELECT * FROM (SELECT 2 AS 企業CD, 2 AS 店舗CD
                     ) AS WK_店舗
                    WHERE WK_店舗.企業CD = [M_店舗ﾒﾆｭｰ部門].[企業CD]
                      AND WK_店舗.店舗CD = [M_店舗ﾒﾆｭｰ部門].[店舗CD]
      )';

                //企業・店舗の指定チェック
                if ($criteria['kigyoCode']) {
                    $search = 'WK_店舗.企業CD = [M_店舗ﾒﾆｭｰ部門].[企業CD]';
                    $replace = 'WK_店舗.企業CD = :kigyoCode_4';
                    $addWhereCriteria = str_replace($search, $replace, $addWhereCriteria);
                    $parameterInfoList->addIntValue('kigyoCode_4', $criteria['kigyoCode']);
                }
                if ($criteria['tenpoCode']) {
                    $search = 'WK_店舗.店舗CD = [M_店舗ﾒﾆｭｰ部門].[店舗CD]';
                    $replace = 'WK_店舗.店舗CD = :tenpoCode_4';
                    $addWhereCriteria = str_replace($search, $replace, $addWhereCriteria);
                    $parameterInfoList->addIntValue('tenpoCode_4', $criteria['tenpoCode']);
                }

                $sqlTenpo .=
                    str_replace("SELECT 2 AS 企業CD, 2 AS 店舗CD",
                        $this->getSelectedTenpoSubQuery_kigyo(
                            $criteria['fcmode'],
                            $criteria['tenpoKubun'],
                            $criteria['baseDate'],
                            'prefix_02'),
                        $addWhereCriteria);
            }

            if ($criteria['gyotaiCode'] != 0) {
                $sqlTenpo .= '
   AND EXISTS
      (SELECT *
         FROM [M_店舗] WITH(NOLOCK)
        WHERE [M_店舗].[企業CD] = [M_店舗ﾒﾆｭｰ部門].[企業CD]
          AND [M_店舗].[店舗CD] = [M_店舗ﾒﾆｭｰ部門].[店舗CD]
          AND [M_店舗].[業態CD] = :gyotaiCode_2
      )';
                $parameterInfoList->addIntValue('gyotaiCode_2', $criteria['gyotaiCode']);
            }

            if ($criteria['menuGroupCode'] != 0) {
                $sqlTenpo .= '   AND [M_店舗ﾒﾆｭｰ部門].[ﾒﾆｭｰｸﾞﾙｰﾌﾟCD] = :menuGroupCode_2';
                $parameterInfoList->addIntValue('menuGroupCode_2', $criteria['menuGroupCode']);
            }

            $sqlList[] = $sqlTenpo;
        }

        $sql = 'SELECT DISTINCT [企業CD],[ﾒﾆｭｰ部門CD],[ﾒﾆｭｰ部門名称] FROM (' .
            implode(' UNION ', $sqlList) .
            ') AS メニュー部門 ORDER BY [企業CD],[ﾒﾆｭｰ部門CD],[ﾒﾆｭｰ部門名称]';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);

        if (!($criteria['fcmode'] == FcMode::NORMAL &&
            $this->getAspitSession()->workUserType() == UserType::TENPO)) {
            if ($gyotaiTenpoKubun == self::GYOTAI_TENPO_KUBUN_UNION ||
                $gyotaiTenpoKubun == self::GYOTAI_TENPO_KUBUN_GYOTAI) {
                $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix_01');
            }
            if ($gyotaiTenpoKubun == self::GYOTAI_TENPO_KUBUN_UNION ||
                $gyotaiTenpoKubun == self::GYOTAI_TENPO_KUBUN_TENPO) {
                $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix_02');
            }
        }
        return $stmt;
    }

    /**
     * 業態店舗区分取得処理<br>
     * gyotaiTenpoKubun == GYOTAI_TENPO_KUBUN_ANALYZE の場合に業態メニュー使用か店舗メニュー使用かを判断
     *
     * @param array $criteria          検索条件<br>
     *                                 [<br>
     *                                 'fcmode'           => 'FCMode',<br>
     *                                 'tenpoKubun'       => '抽出店舗区分',<br>
     *                                 'baseDate'         => '閉店基点日(yyyy/MM/dd)',<br>
     *                                 'tenpoCode'        => '店舗CD',<br>
     *                                 'bumonCode'        => '部門CD',<br>
     *                                 'gyotaiTenpoKubun' => '業態店舗区分',<br>
     *                                 ]
     * @return int 業態店舗区分<br>
     *                                 業態メニューと店舗メニューのUNION：0<br>
     *                                 業態メニュー：1<br>
     *                                 店舗メニュー：2
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function getGyotaiTenpoKubun(array $criteria): int
    {
        if ($criteria['bumonCode'] != 0 && $criteria['gyotaiTenpoKubun'] != self::GYOTAI_TENPO_KUBUN_GYOTAI) {
            return self::GYOTAI_TENPO_KUBUN_GYOTAI;
        }

        if ($criteria['gyotaiTenpoKubun'] == self::GYOTAI_TENPO_KUBUN_ANALYZE) {

            if ($this->getAspitSession()->workUserType() != UserType::TENPO &&
                $criteria['tenpoCode'] == 0) {
                return self::GYOTAI_TENPO_KUBUN_UNION;
            } else {

                $sql = '';
                if ($criteria['fcmode'] == FcMode::NORMAL && $this->getAspitSession()->workUserType() == UserType::TENPO) {
                    $sql .= <<<SQL
SELECT TOP 1 *
  FROM [M_店舗ﾒﾆｭｰ] WITH(NOLOCK)
 WHERE [M_店舗ﾒﾆｭｰ].[企業CD] = :kigyoCode
   AND [M_店舗ﾒﾆｭｰ].[店舗CD] = :tenpoCode
SQL;
                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
                    $stmt->bindIntValue('tenpoCode', $this->getAspitSession()->workBrcCode());
                } else {
                    $sql .= <<<SQL
SELECT TOP 1 *
  FROM [M_店舗ﾒﾆｭｰ] WITH(NOLOCK)
 WHERE EXISTS
       (SELECT *
          FROM (SELECT 0 AS 企業CD, 0 AS 店舗CD
               ) AS WK_店舗
         WHERE WK_店舗.[企業CD] = [M_店舗ﾒﾆｭｰ].[企業CD]
           AND WK_店舗.[店舗CD] = [M_店舗ﾒﾆｭｰ].[店舗CD]
       )
SQL;
                    $sql = str_replace("SELECT 0 AS 企業CD, 0 AS 店舗CD",
                        $this->getSelectedTenpoSubQuery_kigyo(
                            $criteria['fcmode'],
                            $criteria['tenpoKubun'],
                            $criteria['baseDate'],
                            'prefix_01'),
                        $sql);

                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix_01');
                }

                if ($stmt->selectExistData()) {
                    return self::GYOTAI_TENPO_KUBUN_TENPO;
                } else {
                    return self::GYOTAI_TENPO_KUBUN_GYOTAI;
                }
            }
        }
        return $criteria['gyotaiTenpoKubun'];
    }

    //region 食の安心用メソッド

    /**
     * 食の安心機能(FMR060)用のメニュー部門の取得処理。
     *
     * @param array $criteria 検索条件
     *
     * @return AspitStatement プリペアドステートメントクラスのオブジェクト。
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectSafetyMenuBumon(array $criteria): AspitStatement
    {

        $aspitSession = $this->getAspitSession();

        //利用可否確認
        switch ($aspitSession->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
                break;
            default:
                //他（管理者・仕入先・メーカー）はサポート無し
                throw new AspitUnexpectedException();
        }

        //店舗絞込が無い場合のSQL構築
        $sql_1 = <<<SQL
SELECT
    [M_ﾒﾆｭｰ部門].[ﾒﾆｭｰ部門CD]
    , [M_ﾒﾆｭｰ部門].[ﾒﾆｭｰ部門名称]
FROM
    [M_ﾒﾆｭｰ部門] WITH (NOLOCK)
WHERE
    [M_ﾒﾆｭｰ部門].[企業CD] = :kigyoCode
SQL;
        //店舗絞込がある場合のSQL構築
        $sql_2 = <<<SQL
(
    SELECT
        [M_ﾒﾆｭｰ部門].[ﾒﾆｭｰ部門CD]
        , [M_ﾒﾆｭｰ部門].[ﾒﾆｭｰ部門名称]
    FROM
        (SELECT 1 AS [企業CD], 1 AS [店舗CD], 1 AS [業態CD]) AS TMP
        INNER JOIN [M_ﾒﾆｭｰ部門] WITH (NOLOCK)
            ON TMP.[企業CD] = [M_ﾒﾆｭｰ部門].[企業CD]
            AND TMP.[業態CD] = [M_ﾒﾆｭｰ部門].[業態CD]
    WHERE
        TMP.[企業CD] = :kigyoCode_main_1
        AND TMP.[店舗CD] = :tenpoCode_1
        AND NOT EXISTS (
            SELECT
                [店舗CD]
            FROM
                [M_店舗ﾒﾆｭｰ] WITH (NOLOCK)
            WHERE
                [企業CD] = :kigyoCode_main_2
                AND [M_店舗ﾒﾆｭｰ].[店舗CD] = TMP.[店舗CD]
            GROUP BY
                [店舗CD]
        )
    UNION
    SELECT
        [M_店舗ﾒﾆｭｰ部門].[ﾒﾆｭｰ部門CD]
        , [M_店舗ﾒﾆｭｰ部門].[ﾒﾆｭｰ部門名称]
    FROM
        (SELECT 2 AS [企業CD], 2 AS [店舗CD], 2 AS [業態CD]) AS TMP
        INNER JOIN [M_店舗ﾒﾆｭｰ部門] WITH (NOLOCK)
            ON TMP.[企業CD] = [M_店舗ﾒﾆｭｰ部門].[企業CD]
            AND TMP.[店舗CD] = [M_店舗ﾒﾆｭｰ部門].[店舗CD]
    WHERE
        TMP.[企業CD] = :kigyoCode_main_3
        AND TMP.[店舗CD] = :tenpoCode_2
        AND EXISTS (
            SELECT
                [店舗CD]
            FROM
                [M_店舗ﾒﾆｭｰ] WITH (NOLOCK)
            WHERE
                [企業CD] = :kigyoCode_main_4
                AND [M_店舗ﾒﾆｭｰ].[店舗CD] = TMP.[店舗CD]
            GROUP BY
                [店舗CD]
        )
)
ORDER BY
    1, 2
SQL;

        if (!$criteria['tenpoMenuFlg']) {
            // [M_店舗ﾒﾆｭｰ部門]を考慮しないSQLのステートメントを返却
            $stmt = $this->prepare($sql_1);
            $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        } else {
            $sql_2 = str_replace("SELECT 1 AS [企業CD], 1 AS [店舗CD], 1 AS [業態CD]", $this->createSafetySubQuery("1"), $sql_2);
            $sql_2 = str_replace("SELECT 2 AS [企業CD], 2 AS [店舗CD], 2 AS [業態CD]", $this->createSafetySubQuery("2"), $sql_2);
            //プリペアドステートメント
            $stmt = $this->prepare($sql_2);
            $stmt->bindIntValue('kigyoCode_sub_1', $aspitSession->workComCode());
            $stmt->bindIntValue('kigyoCode_sub_2', $aspitSession->workComCode());
            $stmt->bindIntValue('kigyoCode_main_1', $aspitSession->workComCode());
            $stmt->bindIntValue('kigyoCode_main_2', $aspitSession->workComCode());
            $stmt->bindIntValue('kigyoCode_main_3', $aspitSession->workComCode());
            $stmt->bindIntValue('kigyoCode_main_4', $aspitSession->workComCode());
            $stmt->bindIntValue('tenpoCode_1', $criteria['tenpoCode']);
            $stmt->bindIntValue('tenpoCode_2', $criteria['tenpoCode']);
            $stmt->bindStrValue('baseDate_1', $criteria['baseDate']);
            $stmt->bindStrValue('baseDate_2', $criteria['baseDate']);
            if ($stmt->selectExistData()) {
                // [M_店舗ﾒﾆｭｰ部門]を考慮したレコードが存在する場合はこのステートメントを返却
                return $stmt;
            } else {
                // レコードが存在しなかった場合は[M_店舗ﾒﾆｭｰ部門]を考慮しないSQLのステートメントを返却
                $stmt = $this->prepare($sql_1);
                $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
            }
        }
        return $stmt;
    }

    /**
     * 食の安心機能(FMR060)メニュー部門取得用のサブクエリの作成処理。
     *
     * @param string $suffix
     * @return string サブクエリ
     */
    private function createSafetySubQuery(string $suffix): string
    {

        $sql = <<<SQL
SELECT
    [M_店舗].[企業CD]
    , [M_店舗].[店舗CD]
    , [M_店舗].[業態CD]
FROM
    [M_店舗] WITH (NOLOCK)
    LEFT JOIN [M_店舗詳細] WITH (NOLOCK)
        ON [M_店舗].[企業CD] = [M_店舗詳細].[企業CD]
        AND [M_店舗].[店舗CD] = [M_店舗詳細].[店舗CD]
    LEFT JOIN [M_企業修正] WITH (NOLOCK)
        ON [M_店舗].[企業CD] = [M_企業修正].[企業CD]
WHERE
    [M_店舗].[企業CD] = :kigyoCode_sub
    AND [M_店舗].[店舗区分] = 0
    AND (
        CASE
            WHEN [M_店舗詳細].[aspitﾃﾞｰﾀ終了日付] <> '9999/99/99'
                THEN CONVERT(VARCHAR, DATEADD(MONTH, [M_企業修正].[終了店舗表示期間], [M_店舗詳細].[aspitﾃﾞｰﾀ終了日付]), 111)
            ELSE '9999/99/99'
            END
    ) >= :baseDate
GROUP BY
    [M_店舗].[企業CD]
    , [M_店舗].[店舗CD]
    , [M_店舗].[店舗名称]
    , [M_店舗].[業態CD]
SQL;
        $sql = str_replace("baseDate", "baseDate_" . $suffix, $sql);
        return str_replace("kigyoCode_sub", "kigyoCode_sub_" . $suffix, $sql);
    }

    //endregion
}
