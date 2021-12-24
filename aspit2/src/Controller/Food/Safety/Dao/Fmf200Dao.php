<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\Food\Safety\MasterKeyCode;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;


/**
 * 「商品情報アップロード比較確認」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.12.10 No.19_040  食の安心項目アップロード(s-980) 新規作成 by 川村
 */
class Fmf200Dao extends BaseAspitFoodDao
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

    //region 初期表示時の共通実行メソッド群

    /**
     * [L_商品情報UL履歴]の取得処理
     *
     * @param array $requestData 元画面引継値
     * @return array
     * @throws AspitDatabaseException
     */
    public function selectShohinInfoUploadHistory(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [アップロード日時]
,[確認フラグ]
,CASE [確認フラグ] WHEN 0 THEN N'未' WHEN 1 THEN N'済' END AS 確認状況
,[確認日時]
,[確認ユーザID]
,[商品情報取込結果]
,[ITF情報取込結果]
,[内訳情報取込結果]
,[画像情報取込結果]
FROM [L_商品情報UL履歴] WITH(NOLOCK)
WHERE [処理ID] = :shoriId
  AND [企業区分] = :userType
  AND [企業CD] = :kigyoCode
  AND [メーカーコード] = :makerCode
  AND [メーカープライベートコード] = :makerPrivateCode
  AND [共通商品コード] = :commonShohinCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $requestData['shoriId']);
        $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $requestData['commonShohinCode']);
        //SQL実行
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //対象データ無し
            return [];
        }
    }

    /**
     * ○○情報の表示用データ一括取得処理
     *
     * ・表示用データを三次元配列で取得する。
     * ・取得結果が成功していない情報は [] で返す。
     * ・項目名ごとに差異有りフラグやアップロード項目有フラグも持たせる。
     *
     * @param array $requestData 元画面引継値
     * @param array $headerList  L_商品情報UL履歴の取得データ
     * @return array
     * @throws AspitDatabaseException
     */
    public function getTargetHistoryList(array $requestData, array $headerList): array
    {
        $shohinList = [];
        $itfList = [];
        $uchiwakeList = [];
        $imageList = [];

        if ($headerList['商品情報取込結果'] === '1') {
            $this->logger->debug('Fmf200Dao->getTargetHistoryList：商品情報の取得');
            //表示項目リスト取得
            list($selectList, $createList) = $this->selectShowColumnNameByMasterKeyCode(MasterKeyCode::SHOHIN);
            //変更前表示用リスト取得
            $historyList = $this->selectHistoryFDBShohinInfo($requestData, $selectList);
            //変更後表示用リスト取得
            $historyULList = $this->selectHistoryFDBShohinInfoUL($requestData, $selectList);
            //アップロード対象項目リストの取得
            $uploadColumnList = $this->selectUploadColumnName($requestData['shoriId'], MasterKeyCode::SHOHIN);

            //取得データを整形
            $shohinList = $this->createTargetDataList($createList, $historyList, $historyULList, $uploadColumnList);
        }

        if ($headerList['ITF情報取込結果'] === '1') {
            $this->logger->debug('Fmf200Dao->getTargetHistoryList：ITF情報の取得');
            //表示項目リスト取得
            list($selectList, $createList) = $this->selectShowColumnNameByMasterKeyCode(MasterKeyCode::ITF);
            //変更前表示用リスト取得
            $historyList = $this->selectHistoryFDBITFInfo($requestData, $selectList);
            //変更後表示用リスト取得
            $historyULList = $this->selectHistoryFDBITFInfoUL($requestData, $selectList);
            //アップロード対象項目リストの取得
            $uploadColumnList = $this->selectUploadColumnName($requestData['shoriId'], MasterKeyCode::ITF);

            //取得データを整形
            $itfList = $this->createTargetDataList($createList, $historyList, $historyULList, $uploadColumnList);
        }

        if ($headerList['内訳情報取込結果'] === '1') {
            $this->logger->debug('Fmf200Dao->getTargetHistoryList：内訳情報の取得');
            //表示項目リスト取得
            list($selectList, $createList) = $this->selectShowColumnNameByMasterKeyCode(MasterKeyCode::UCHIWAKE);
            //変更前表示用リスト取得
            $historyList = $this->selectHistoryFDBUchiwakeInfo($requestData, $selectList);
            //変更後表示用リスト取得
            $historyULList = $this->selectHistoryFDBUchiwakeInfoUL($requestData, $selectList);
            //アップロード対象項目リストの取得
            $uploadColumnList = $this->selectUploadColumnName($requestData['shoriId'], MasterKeyCode::UCHIWAKE);

            //取得データを整形
            $uchiwakeList = $this->createTargetDataList($createList, $historyList, $historyULList, $uploadColumnList);
        }

        if ($headerList['画像情報取込結果'] === '1') {
            $this->logger->debug('Fmf200Dao->getTargetHistoryList：画像情報の取得');
            //表示項目リスト取得
            list($selectList, $createList) = $this->selectShowColumnNameByMasterKeyCode(MasterKeyCode::IMAGE);
            //変更前表示用リスト取得
            $historyList = $this->selectHistoryFDBImageInfo($requestData, $selectList);
            //変更後表示用リスト取得
            $historyULList = $this->selectHistoryFDBImageInfoUL($requestData, $selectList);
            //アップロード対象項目リストの取得
            $uploadColumnList = $this->selectUploadColumnName($requestData['shoriId'], MasterKeyCode::IMAGE);

            //取得データを整形
            $imageList = $this->createTargetDataList($createList, $historyList, $historyULList, $uploadColumnList);
        }

        return [$shohinList, $itfList, $uchiwakeList, $imageList];
    }

    /**
     * 指定情報の表示対象項目名取得処理
     *
     * ・以下を取得。
     * 　　SELECT用・・・登録ﾃｰﾌﾞﾙ名.[項目名] の形で取得。
     * 　　整形用　・・・項目名毎に取得。
     *         項目名 = [
     *             'ﾏｽﾀ識別CD'
     *             '項目連番'
     *             '型区分'
     *         ]
     * ・『SELECT用』は、後続の表示用データの取得メソッドにてSELECT文の取得項目として使用する。
     *    -> selectHistoryFDBShohinInfo()、selectHistoryFDBShohinInfoUL()など。
     * ・『整形用』は、後続の取得データの整形メソッドにて使用する。
     *    -> createTargetDataList()を参考。
     *
     * @param string $masterKeyCode ﾏｽﾀ識別CD
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectShowColumnNameByMasterKeyCode(string $masterKeyCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [登録ﾃｰﾌﾞﾙ名] + '.[' + [項目名] + ']' AS SELECT用
,[ﾏｽﾀ識別CD]
,[項目連番]
,[項目名]
,[型区分]
FROM [M_FDBﾏｽﾀ項目名管理] WITH(NOLOCK)
WHERE [ﾏｽﾀ識別CD] = :masterKeyCode
  AND [表示区分] = 1
ORDER BY [ｶﾃｺﾞﾘｰCD], [表示順]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('masterKeyCode', $masterKeyCode);
        //SQL実行
        $result = $stmt->selectArrayData();

        $select = [];
        $create = [];
        foreach ($result as $row) {
            $select[] = $row['SELECT用'];
            $create[$row['項目名']] = [
                'ﾏｽﾀ識別CD' => $row['ﾏｽﾀ識別CD'],
                '項目連番'    => $row['項目連番'],
                '型区分'     => $row['型区分'],
            ];
        }
        return [$select, $create];
    }

    /**
     * 指定情報のアップロード項目取得処理
     *
     * ・配列に変換して返す。
     *
     * @param string $shoriId       処理ID
     * @param string $masterKeyCode ﾏｽﾀ識別CD
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectUploadColumnName(string $shoriId, string $masterKeyCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [アップロード項目]
FROM [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_商品情報_ﾃﾞｰﾀ種別詳細] WITH(NOLOCK)
WHERE [処理ID] = :shoriId
  AND [ﾃﾞｰﾀ種別] = :masterKeyCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindIntValue('masterKeyCode', $masterKeyCode);
        //SQL実行
        try {
            return explode(',', $stmt->selectFirstData());
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * 取得データの整形処理
     *
     * ・表示用データを三次元配列に整形して返す。
     *   例）ITF情報用配列 = [
     *           ITFコードN = [
     *               項目名A = [
     *                     '変更前'
     *                   , '変更後'
     *                   , '差異有ﾌﾗｸﾞ'
     *                   , 'UL項目有ﾌﾗｸﾞ'
     *                   , '固定表示ﾌﾗｸﾞ'
     *               ]
     *               項目名B = [
     *                     '変更前'
     *                   , '変更後'
     *                   , '差異有ﾌﾗｸﾞ'
     *                   , 'UL項目有ﾌﾗｸﾞ'
     *                   , '固定表示ﾌﾗｸﾞ'
     *               ]
     *           ]
     *       ]
     *
     * @param array $showColumnList   表示項目リスト（整形用）
     * @param array $historyList      変更前表示用データリスト
     * @param array $historyULList    変更後表示用データリスト
     * @param array $uploadColumnList アップロード対象項目リスト
     * @return array
     * @throws AspitDatabaseException
     */
    private function createTargetDataList(array $showColumnList, array $historyList, array $historyULList, array $uploadColumnList): array
    {
        //・共通で固定表示する項目名を設定
        $requiredList = [
            '更新日付',
            'メーカーコード区分',
            'メーカーコード',
            'メーカープライベートコード',
            '共通商品コード',
        ];
        //・取得データに有るが、表示対象項目に無い項目を表示項目リストの先頭に追加
        $missingKeys = array_diff(array_keys($historyULList[0]), array_keys($showColumnList));
        $missingList = [];
        foreach ($missingKeys as $column) {
            $addColumns = [$column => ['ﾏｽﾀ識別CD' => '']];
            $missingList = array_merge($missingList, $addColumns);
        }
        $columnList = array_merge($missingList, $showColumnList);

        $array = [];
        foreach ($historyULList as $row => $data) {
            foreach ($columnList as $column => $item) {
                if ($row === 0 || $row !== 0 && !in_array($column, $requiredList)) {
                    //※固定表示する項目名は、表示用データリストの先頭のみ表示対象とする。
                    //・M_履歴_○○情報の取得データ
                    $before = $this->selectFDBMasterCodeNameAndConverter($item, $historyList[$row][$column]);
                    //・M_履歴_○○情報_ULの取得データ
                    $after = $this->selectFDBMasterCodeNameAndConverter($item, $data[$column]);
                    //・データの比較
                    $diff = ($before !== $after) ? '1' : '0';
                    $exist = in_array($column, $uploadColumnList) ? '1' : '0';
                    $required = in_array($column, $requiredList) ? '1' : '0';
                    //・上記結果を配列にセット
                    $array[$row][$column] = [
                        '変更前'       => $before,
                        '変更後'       => $after,
                        '差異有ﾌﾗｸﾞ'   => $diff,
                        'UL項目有ﾌﾗｸﾞ' => $exist,
                        '固定表示ﾌﾗｸﾞ'  => $required,
                    ];
                }
            }
        }
        return $array;
    }

    /**
     * [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ｺｰﾄﾞ名称]の取得
     *
     * ・型区分に対応した取得データの変換も担う。
     *
     * @param array       $masterDataList [M_FDBﾏｽﾀ項目名管理]から取得したマスタ情報
     *                                    [
     *                                    'ﾏｽﾀ識別CD' : 0～3（0:商品情報, 1:ITF情報, 2:内訳情報, 3:画像情報）
     *                                    '項目連番'  : 1～
     *                                    '型区分'    : 0～（0:数値, 1:文字列, 2:日付）
     *                                    ]
     * @param string|null $value          ｺｰﾄﾞ値
     * @return string
     * @throws AspitDatabaseException
     */
    private function selectFDBMasterCodeNameAndConverter(array $masterDataList, ?string $value): string
    {
        if (is_null($value)) {
            //NULLは空文字とする
            return '';
        }
        if ($masterDataList['ﾏｽﾀ識別CD'] === '' || $value === '') {
            //該当データは、M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄに存在し得ないのでそのまま返却
            return $value;
        }

        //SQL構築
        $sql = <<<SQL
SELECT [ｺｰﾄﾞ名称]
FROM [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ] WITH(NOLOCK)
WHERE [ﾏｽﾀ識別CD] = :masterKeyCode
  AND [項目連番] = :number
  AND [ｺｰﾄﾞ値] = :value
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('masterKeyCode', $masterDataList['ﾏｽﾀ識別CD']);
        $stmt->bindIntValue('number', $masterDataList['項目連番']);
        $stmt->bindStrValue('value', $value);
        //SQL実行
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            //無い場合は、型区分に応じた値に変換
            switch ($masterDataList['型区分']) {
                case '0':   //数値
                    $value = (string)+$value;
                    break;
                case '1':   //文字列
                    //そのまま
                    break;
                case '2':   //日付
                    //そのまま
                    break;
            }
            return $value;
        }
    }

    //endregion

    //region 【変更前】表示用データの取得メソッド群
    /**
     * 商品情報の取得
     *
     * @param array $requestData 元画面引継値
     * @param array $columnList  表示対象項目名
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectHistoryFDBShohinInfo(array $requestData, array $columnList): array
    {
        if ($this->getAspitSession()->workUserType() !== UserType::HONBU) {
            //仕入先・メーカーログオン時
            return $this->selectHistoryFDBShohinInfoForShiiresakiOrMaker($requestData, $columnList);
        } else {
            //本部ログオン時
            return $this->selectHistoryFDBShohinInfoForHonbu($requestData, $columnList);
        }
    }

    /**
     * 商品情報の取得（仕入先・メーカーログイン時）
     *
     * ▼参照テーブル
     * ・M_履歴_FDB商品情報_商品基本他
     * ・M_履歴_FDB商品情報_ｱﾚﾙｹﾞﾝ他
     * ・M_履歴_FDB商品情報_価格他
     * ・M_履歴_FDB商品情報_計算用栄養成分
     * ・M_履歴_FDB商品情報_表示1
     * ・M_履歴_FDB商品情報_表示2
     * ・M_履歴_FDB商品情報_表示用栄養成分
     * ・M_履歴_FDB商品情報_品質一般
     * ・M_履歴_FDB商品情報_品質詳細
     * ・M_履歴_FDB商品情報_品質詳細2
     * ・M_履歴_FDBASPIT使用期間
     *
     * @param array $requestData 元画面引継値
     * @param array $columnList  表示対象項目名
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectHistoryFDBShohinInfoForShiiresakiOrMaker(array $requestData, array $columnList): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT M_FDB商品情報_商品基本他.[更新日付]
, *
FROM [L_商品情報UL履歴] AS UL履歴 WITH(NOLOCK)
LEFT JOIN [M_履歴_FDB商品情報_商品基本他] AS M_FDB商品情報_商品基本他 WITH(NOLOCK)
  ON M_FDB商品情報_商品基本他.[業者CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_商品基本他.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_商品基本他.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_商品基本他.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_商品基本他.[変更日付] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_ｱﾚﾙｹﾞﾝ他] AS M_FDB商品情報_ｱﾚﾙｹﾞﾝ他 WITH(NOLOCK)
  ON M_FDB商品情報_ｱﾚﾙｹﾞﾝ他.[業者CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_ｱﾚﾙｹﾞﾝ他.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_ｱﾚﾙｹﾞﾝ他.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_ｱﾚﾙｹﾞﾝ他.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_ｱﾚﾙｹﾞﾝ他.[変更日付] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_価格他] AS M_FDB商品情報_価格他 WITH(NOLOCK)
  ON M_FDB商品情報_価格他.[業者CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_価格他.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_価格他.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_価格他.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_価格他.[変更日付] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_計算用栄養成分] AS M_FDB商品情報_計算用栄養成分 WITH(NOLOCK)
  ON M_FDB商品情報_計算用栄養成分.[業者CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_計算用栄養成分.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_計算用栄養成分.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_計算用栄養成分.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_計算用栄養成分.[変更日付] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_表示1] AS M_FDB商品情報_表示1 WITH(NOLOCK)
  ON M_FDB商品情報_表示1.[業者CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_表示1.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_表示1.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_表示1.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_表示1.[変更日付] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_表示2] AS M_FDB商品情報_表示2 WITH(NOLOCK)
  ON M_FDB商品情報_表示2.[業者CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_表示2.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_表示2.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_表示2.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_表示2.[変更日付] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_表示用栄養成分] AS M_FDB商品情報_表示用栄養成分 WITH(NOLOCK)
  ON M_FDB商品情報_表示用栄養成分.[業者CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_表示用栄養成分.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_表示用栄養成分.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_表示用栄養成分.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_表示用栄養成分.[変更日付] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_品質一般] AS M_FDB商品情報_品質一般 WITH(NOLOCK)
  ON M_FDB商品情報_品質一般.[業者CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_品質一般.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_品質一般.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_品質一般.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_品質一般.[変更日付] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_品質詳細] AS M_FDB商品情報_品質詳細 WITH(NOLOCK)
  ON M_FDB商品情報_品質詳細.[業者CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_品質詳細.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_品質詳細.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_品質詳細.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_品質詳細.[変更日付] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_品質詳細2] AS M_FDB商品情報_品質詳細2 WITH(NOLOCK)
  ON M_FDB商品情報_品質詳細2.[業者CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_品質詳細2.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_品質詳細2.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_品質詳細2.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_品質詳細2.[変更日付] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDBASPIT使用期間] AS M_FDBASPIT使用期間 WITH(NOLOCK)
  ON M_FDBASPIT使用期間.[業者CD] = UL履歴.[企業CD]
 AND M_FDBASPIT使用期間.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDBASPIT使用期間.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDBASPIT使用期間.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDBASPIT使用期間.[変更日付] = UL履歴.[アップロード日時]
WHERE UL履歴.[処理ID] = :shoriId
  AND UL履歴.[企業区分] = :userType
  AND UL履歴.[企業CD] = :kigyoCode
  AND UL履歴.[メーカーコード] = :makerCode
  AND UL履歴.[メーカープライベートコード] = :makerPrivateCode
  AND UL履歴.[共通商品コード] = :commonShohinCode
SQL;

        if ($this->getAspitSession()->workUserType() === UserType::MAKER) {
            //メーカーログオン時は、[業者CD] = 0 のデータを参照
            $sql = str_replace('[業者CD] = UL履歴.[企業CD]', '[業者CD] = 0', $sql);
        }

        //表示対象項目をカンマ区切り＆SELECT句に置き換え
        $sql = str_replace('*', implode(',', $columnList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $requestData['shoriId']);
        $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $requestData['commonShohinCode']);
        //SQL実行
        return $stmt->selectArrayData();
    }

    /**
     * 商品情報の取得（本部ログイン時）
     *
     * ▼参照テーブル
     * ・M_履歴_FDB商品情報_商品基本他_企業
     * ・M_履歴_FDB商品情報_ｱﾚﾙｹﾞﾝ他_企業
     * ・M_履歴_FDB商品情報_価格他_企業
     * ・M_履歴_FDB商品情報_計算用栄養成分_企業
     * ・M_履歴_FDB商品情報_表示1_企業
     * ・M_履歴_FDB商品情報_表示2_企業
     * ・M_履歴_FDB商品情報_表示用栄養成分_企業
     * ・M_履歴_FDB商品情報_品質一般_企業
     * ・M_履歴_FDB商品情報_品質詳細_企業
     * ・M_履歴_FDB商品情報_品質詳細2_企業
     * ・M_履歴_FDBASPIT使用期間_企業
     *
     * @param array $requestData 元画面引継値
     * @param array $columnList  表示対象項目名
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectHistoryFDBShohinInfoForHonbu(array $requestData, array $columnList): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT M_FDB商品情報_商品基本他.[更新日付]
, *
FROM [L_商品情報UL履歴] AS UL履歴 WITH(NOLOCK)
LEFT JOIN [M_履歴_FDB商品情報_商品基本他_企業] AS M_FDB商品情報_商品基本他 WITH(NOLOCK)
  ON M_FDB商品情報_商品基本他.[企業CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_商品基本他.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_商品基本他.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_商品基本他.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_商品基本他.[変更日付] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_ｱﾚﾙｹﾞﾝ他_企業] AS M_FDB商品情報_ｱﾚﾙｹﾞﾝ他 WITH(NOLOCK)
  ON M_FDB商品情報_ｱﾚﾙｹﾞﾝ他.[企業CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_ｱﾚﾙｹﾞﾝ他.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_ｱﾚﾙｹﾞﾝ他.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_ｱﾚﾙｹﾞﾝ他.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_ｱﾚﾙｹﾞﾝ他.[変更日付] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_価格他_企業] AS M_FDB商品情報_価格他 WITH(NOLOCK)
  ON M_FDB商品情報_価格他.[企業CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_価格他.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_価格他.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_価格他.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_価格他.[変更日付] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_計算用栄養成分_企業] AS M_FDB商品情報_計算用栄養成分 WITH(NOLOCK)
  ON M_FDB商品情報_計算用栄養成分.[企業CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_計算用栄養成分.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_計算用栄養成分.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_計算用栄養成分.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_計算用栄養成分.[変更日付] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_表示1_企業] AS M_FDB商品情報_表示1 WITH(NOLOCK)
  ON M_FDB商品情報_表示1.[企業CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_表示1.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_表示1.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_表示1.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_表示1.[変更日付] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_表示2_企業] AS M_FDB商品情報_表示2 WITH(NOLOCK)
  ON M_FDB商品情報_表示2.[企業CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_表示2.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_表示2.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_表示2.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_表示2.[変更日付] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_表示用栄養成分_企業] AS M_FDB商品情報_表示用栄養成分 WITH(NOLOCK)
  ON M_FDB商品情報_表示用栄養成分.[企業CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_表示用栄養成分.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_表示用栄養成分.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_表示用栄養成分.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_表示用栄養成分.[変更日付] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_品質一般_企業] AS M_FDB商品情報_品質一般 WITH(NOLOCK)
  ON M_FDB商品情報_品質一般.[企業CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_品質一般.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_品質一般.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_品質一般.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_品質一般.[変更日付] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_品質詳細_企業] AS M_FDB商品情報_品質詳細 WITH(NOLOCK)
  ON M_FDB商品情報_品質詳細.[企業CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_品質詳細.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_品質詳細.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_品質詳細.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_品質詳細.[変更日付] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_品質詳細2_企業] AS M_FDB商品情報_品質詳細2 WITH(NOLOCK)
  ON M_FDB商品情報_品質詳細2.[企業CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_品質詳細2.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_品質詳細2.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_品質詳細2.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_品質詳細2.[変更日付] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDBASPIT使用期間_企業] AS M_FDBASPIT使用期間 WITH(NOLOCK)
  ON M_FDBASPIT使用期間.[企業CD] = UL履歴.[企業CD]
 AND M_FDBASPIT使用期間.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDBASPIT使用期間.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDBASPIT使用期間.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDBASPIT使用期間.[変更日付] = UL履歴.[アップロード日時]
WHERE UL履歴.[処理ID] = :shoriId
  AND UL履歴.[企業区分] = :userType
  AND UL履歴.[企業CD] = :kigyoCode
  AND UL履歴.[メーカーコード] = :makerCode
  AND UL履歴.[メーカープライベートコード] = :makerPrivateCode
  AND UL履歴.[共通商品コード] = :commonShohinCode
SQL;

        //表示対象項目をカンマ区切り＆SELECT句に置き換え
        $sql = str_replace('*', implode(',', $columnList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $requestData['shoriId']);
        $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $requestData['commonShohinCode']);
        //SQL実行
        return $stmt->selectArrayData();
    }

    /**
     * ITF情報の取得
     *
     * @param array $requestData 元画面引継値
     * @param array $columnList  表示対象項目名
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectHistoryFDBITFInfo(array $requestData, array $columnList): array
    {
        if ($this->getAspitSession()->workUserType() !== UserType::HONBU) {
            //仕入先・メーカーログオン時
            return $this->selectHistoryFDBITFInfoForShiiresakiOrMaker($requestData, $columnList);
        } else {
            //本部ログオン時
            return $this->selectHistoryFDBITFInfoForHonbu($requestData, $columnList);
        }
    }

    /**
     * ITF情報の取得（仕入先・メーカーログイン時）
     *
     * ▼参照テーブル
     * ・M_履歴_FDBITF情報
     *
     * @param array $requestData 元画面引継値
     * @param array $columnList  表示対象項目名
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectHistoryFDBITFInfoForShiiresakiOrMaker(array $requestData, array $columnList): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT M_FDBITF情報.[更新日付]
, *
FROM [L_商品情報UL履歴] AS UL履歴 WITH(NOLOCK)
LEFT JOIN [M_履歴_FDBITF情報] AS M_FDBITF情報 WITH(NOLOCK)
  ON M_FDBITF情報.[業者CD] = UL履歴.[企業CD]
 AND M_FDBITF情報.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDBITF情報.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDBITF情報.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDBITF情報.[変更日付] = UL履歴.[アップロード日時]
WHERE UL履歴.[処理ID] = :shoriId
  AND UL履歴.[企業区分] = :userType
  AND UL履歴.[企業CD] = :kigyoCode
  AND UL履歴.[メーカーコード] = :makerCode
  AND UL履歴.[メーカープライベートコード] = :makerPrivateCode
  AND UL履歴.[共通商品コード] = :commonShohinCode
SQL;

        if ($this->getAspitSession()->workUserType() === UserType::MAKER) {
            //メーカーログオン時は、[業者CD] = 0 のデータを参照
            $sql = str_replace('[業者CD] = UL履歴.[企業CD]', '[業者CD] = 0', $sql);
        }

        //表示対象項目をカンマ区切り＆SELECT句に置き換え
        $sql = str_replace('*', implode(',', $columnList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $requestData['shoriId']);
        $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $requestData['commonShohinCode']);
        //SQL実行
        return $stmt->selectArrayData();
    }

    /**
     * ITF情報の取得（本部ログイン時）
     *
     * ▼参照テーブル
     * ・M_履歴_FDBITF情報_企業
     *
     * @param array $requestData 元画面引継値
     * @param array $columnList  表示対象項目名
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectHistoryFDBITFInfoForHonbu(array $requestData, array $columnList): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT M_FDBITF情報.[更新日付]
, *
FROM [L_商品情報UL履歴] AS UL履歴 WITH(NOLOCK)
LEFT JOIN [M_履歴_FDBITF情報_企業] AS M_FDBITF情報 WITH(NOLOCK)
  ON M_FDBITF情報.[企業CD] = UL履歴.[企業CD]
 AND M_FDBITF情報.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDBITF情報.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDBITF情報.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDBITF情報.[変更日付] = UL履歴.[アップロード日時]
WHERE UL履歴.[処理ID] = :shoriId
  AND UL履歴.[企業区分] = :userType
  AND UL履歴.[企業CD] = :kigyoCode
  AND UL履歴.[メーカーコード] = :makerCode
  AND UL履歴.[メーカープライベートコード] = :makerPrivateCode
  AND UL履歴.[共通商品コード] = :commonShohinCode
SQL;

        //表示対象項目をカンマ区切り＆SELECT句に置き換え
        $sql = str_replace('*', implode(',', $columnList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $requestData['shoriId']);
        $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $requestData['commonShohinCode']);
        //SQL実行
        return $stmt->selectArrayData();
    }

    /**
     * 内訳情報の取得
     *
     * @param array $requestData 元画面引継値
     * @param array $columnList  表示対象項目名
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectHistoryFDBUchiwakeInfo(array $requestData, array $columnList): array
    {
        if ($this->getAspitSession()->workUserType() !== UserType::HONBU) {
            //仕入先・メーカーログオン時
            return $this->selectHistoryFDBUchiwakeInfoForShiiresakiOrMaker($requestData, $columnList);
        } else {
            //本部ログオン時
            return $this->selectHistoryFDBUchiwakeInfoForHonbu($requestData, $columnList);
        }
    }

    /**
     * 内訳情報の取得（仕入先・メーカーログイン時）
     *
     * ▼参照テーブル
     * ・M_履歴_FDB内訳情報
     *
     * @param array $requestData 元画面引継値
     * @param array $columnList  表示対象項目名
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectHistoryFDBUchiwakeInfoForShiiresakiOrMaker(array $requestData, array $columnList): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT M_FDB内訳情報.[更新日付]
, *
FROM [L_商品情報UL履歴] AS UL履歴 WITH(NOLOCK)
LEFT JOIN [M_履歴_FDB内訳情報] AS M_FDB内訳情報 WITH(NOLOCK)
  ON M_FDB内訳情報.[業者CD] = UL履歴.[企業CD]
 AND M_FDB内訳情報.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB内訳情報.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB内訳情報.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB内訳情報.[変更日付] = UL履歴.[アップロード日時]
WHERE UL履歴.[処理ID] = :shoriId
  AND UL履歴.[企業区分] = :userType
  AND UL履歴.[企業CD] = :kigyoCode
  AND UL履歴.[メーカーコード] = :makerCode
  AND UL履歴.[メーカープライベートコード] = :makerPrivateCode
  AND UL履歴.[共通商品コード] = :commonShohinCode
SQL;

        if ($this->getAspitSession()->workUserType() === UserType::MAKER) {
            //メーカーログオン時は、[業者CD] = 0 のデータを参照
            $sql = str_replace('[業者CD] = UL履歴.[企業CD]', '[業者CD] = 0', $sql);
        }

        //表示対象項目をカンマ区切り＆SELECT句に置き換え
        $sql = str_replace('*', implode(',', $columnList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $requestData['shoriId']);
        $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $requestData['commonShohinCode']);
        //SQL実行
        return $stmt->selectArrayData();
    }

    /**
     * 内訳情報の取得（本部ログイン時）
     *
     * ▼参照テーブル
     * ・M_履歴_FDB内訳情報_企業
     *
     * @param array $requestData 元画面引継値
     * @param array $columnList  表示対象項目名
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectHistoryFDBUchiwakeInfoForHonbu(array $requestData, array $columnList): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT M_FDB内訳情報.[更新日付]
, *
FROM [L_商品情報UL履歴] AS UL履歴 WITH(NOLOCK)
LEFT JOIN [M_履歴_FDB内訳情報_企業] AS M_FDB内訳情報 WITH(NOLOCK)
  ON M_FDB内訳情報.[企業CD] = UL履歴.[企業CD]
 AND M_FDB内訳情報.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB内訳情報.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB内訳情報.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB内訳情報.[変更日付] = UL履歴.[アップロード日時]
WHERE UL履歴.[処理ID] = :shoriId
  AND UL履歴.[企業区分] = :userType
  AND UL履歴.[企業CD] = :kigyoCode
  AND UL履歴.[メーカーコード] = :makerCode
  AND UL履歴.[メーカープライベートコード] = :makerPrivateCode
  AND UL履歴.[共通商品コード] = :commonShohinCode
SQL;

        //表示対象項目をカンマ区切り＆SELECT句に置き換え
        $sql = str_replace('*', implode(',', $columnList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $requestData['shoriId']);
        $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $requestData['commonShohinCode']);
        //SQL実行
        return $stmt->selectArrayData();
    }

    /**
     * 画像情報の取得
     *
     * @param array $requestData 元画面引継値
     * @param array $columnList  表示対象項目名
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectHistoryFDBImageInfo(array $requestData, array $columnList): array
    {
        if ($this->getAspitSession()->workUserType() !== UserType::HONBU) {
            //仕入先・メーカーログオン時
            return $this->selectHistoryFDBImageInfoForShiiresakiOrMaker($requestData, $columnList);
        } else {
            //本部ログオン時
            return $this->selectHistoryFDBImageInfoForHonbu($requestData, $columnList);
        }
    }

    /**
     * 画像情報の取得（仕入先・メーカーログイン時）
     *
     * ▼参照テーブル
     * ・M_履歴_FDB画像情報
     *
     * @param array $requestData 元画面引継値
     * @param array $columnList  表示対象項目名
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectHistoryFDBImageInfoForShiiresakiOrMaker(array $requestData, array $columnList): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT M_FDB画像情報.[更新日付]
, *
FROM [L_商品情報UL履歴] AS UL履歴 WITH(NOLOCK)
LEFT JOIN [M_履歴_FDB画像情報] AS M_FDB画像情報 WITH(NOLOCK)
  ON M_FDB画像情報.[業者CD] = UL履歴.[企業CD]
 AND M_FDB画像情報.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB画像情報.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB画像情報.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB画像情報.[変更日付] = UL履歴.[アップロード日時]
WHERE UL履歴.[処理ID] = :shoriId
  AND UL履歴.[企業区分] = :userType
  AND UL履歴.[企業CD] = :kigyoCode
  AND UL履歴.[メーカーコード] = :makerCode
  AND UL履歴.[メーカープライベートコード] = :makerPrivateCode
  AND UL履歴.[共通商品コード] = :commonShohinCode
SQL;

        if ($this->getAspitSession()->workUserType() === UserType::MAKER) {
            //メーカーログオン時は、[業者CD] = 0 のデータを参照
            $sql = str_replace('[業者CD] = UL履歴.[企業CD]', '[業者CD] = 0', $sql);
        }

        //表示対象項目をカンマ区切り＆SELECT句に置き換え
        $sql = str_replace('*', implode(',', $columnList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $requestData['shoriId']);
        $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $requestData['commonShohinCode']);
        //SQL実行
        return $stmt->selectArrayData();
    }

    /**
     * 画像情報の取得（本部ログイン時）
     *
     * ▼参照テーブル
     * ・M_履歴_FDB画像情報_企業
     *
     * @param array $requestData 元画面引継値
     * @param array $columnList  表示対象項目名
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectHistoryFDBImageInfoForHonbu(array $requestData, array $columnList): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT M_FDB画像情報.[更新日付]
, *
FROM [L_商品情報UL履歴] AS UL履歴 WITH(NOLOCK)
LEFT JOIN [M_履歴_FDB画像情報_企業] AS M_FDB画像情報 WITH(NOLOCK)
  ON M_FDB画像情報.[企業CD] = UL履歴.[企業CD]
 AND M_FDB画像情報.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB画像情報.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB画像情報.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB画像情報.[変更日付] = UL履歴.[アップロード日時]
WHERE UL履歴.[処理ID] = :shoriId
  AND UL履歴.[企業区分] = :userType
  AND UL履歴.[企業CD] = :kigyoCode
  AND UL履歴.[メーカーコード] = :makerCode
  AND UL履歴.[メーカープライベートコード] = :makerPrivateCode
  AND UL履歴.[共通商品コード] = :commonShohinCode
SQL;

        //表示対象項目をカンマ区切り＆SELECT句に置き換え
        $sql = str_replace('*', implode(',', $columnList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $requestData['shoriId']);
        $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $requestData['commonShohinCode']);
        //SQL実行
        return $stmt->selectArrayData();
    }

    //endregion

    //region 【変更後】表示用データの取得メソッド群
    /**
     * 商品情報ULの取得
     *
     * @param array $requestData 元画面引継値
     * @param array $columnList  表示対象項目名
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectHistoryFDBShohinInfoUL(array $requestData, array $columnList): array
    {
        if ($this->getAspitSession()->workUserType() !== UserType::HONBU) {
            //仕入先・メーカーログオン時
            return $this->selectHistoryFDBShohinInfoULForShiiresakiOrMaker($requestData, $columnList);
        } else {
            //本部ログオン時
            return $this->selectHistoryFDBShohinInfoULForHonbu($requestData, $columnList);
        }
    }

    /**
     * 商品情報ULの取得（仕入先・メーカーログイン時）
     *
     * ▼参照テーブル
     * ・M_履歴_FDB商品情報_商品基本他_UL
     * ・M_履歴_FDB商品情報_ｱﾚﾙｹﾞﾝ他_UL
     * ・M_履歴_FDB商品情報_価格他_UL
     * ・M_履歴_FDB商品情報_計算用栄養成分_UL
     * ・M_履歴_FDB商品情報_表示1_UL
     * ・M_履歴_FDB商品情報_表示2_UL
     * ・M_履歴_FDB商品情報_表示用栄養成分_UL
     * ・M_履歴_FDB商品情報_品質一般_UL
     * ・M_履歴_FDB商品情報_品質詳細_UL
     * ・M_履歴_FDB商品情報_品質詳細2_UL
     * ・M_履歴_FDBASPIT使用期間_UL
     *
     * @param array $requestData 元画面引継値
     * @param array $columnList  表示対象項目名
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectHistoryFDBShohinInfoULForShiiresakiOrMaker(array $requestData, array $columnList): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT M_FDB商品情報_商品基本他.[更新日付]
, *
FROM [L_商品情報UL履歴] AS UL履歴 WITH(NOLOCK)
LEFT JOIN [M_履歴_FDB商品情報_商品基本他_UL] AS M_FDB商品情報_商品基本他 WITH(NOLOCK)
  ON M_FDB商品情報_商品基本他.[業者CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_商品基本他.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_商品基本他.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_商品基本他.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_商品基本他.[作成日時] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_ｱﾚﾙｹﾞﾝ他_UL] AS M_FDB商品情報_ｱﾚﾙｹﾞﾝ他 WITH(NOLOCK)
  ON M_FDB商品情報_ｱﾚﾙｹﾞﾝ他.[業者CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_ｱﾚﾙｹﾞﾝ他.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_ｱﾚﾙｹﾞﾝ他.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_ｱﾚﾙｹﾞﾝ他.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_ｱﾚﾙｹﾞﾝ他.[作成日時] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_価格他_UL] AS M_FDB商品情報_価格他 WITH(NOLOCK)
  ON M_FDB商品情報_価格他.[業者CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_価格他.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_価格他.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_価格他.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_価格他.[作成日時] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_計算用栄養成分_UL] AS M_FDB商品情報_計算用栄養成分 WITH(NOLOCK)
  ON M_FDB商品情報_計算用栄養成分.[業者CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_計算用栄養成分.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_計算用栄養成分.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_計算用栄養成分.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_計算用栄養成分.[作成日時] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_表示1_UL] AS M_FDB商品情報_表示1 WITH(NOLOCK)
  ON M_FDB商品情報_表示1.[業者CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_表示1.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_表示1.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_表示1.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_表示1.[作成日時] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_表示2_UL] AS M_FDB商品情報_表示2 WITH(NOLOCK)
  ON M_FDB商品情報_表示2.[業者CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_表示2.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_表示2.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_表示2.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_表示2.[作成日時] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_表示用栄養成分_UL] AS M_FDB商品情報_表示用栄養成分 WITH(NOLOCK)
  ON M_FDB商品情報_表示用栄養成分.[業者CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_表示用栄養成分.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_表示用栄養成分.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_表示用栄養成分.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_表示用栄養成分.[作成日時] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_品質一般_UL] AS M_FDB商品情報_品質一般 WITH(NOLOCK)
  ON M_FDB商品情報_品質一般.[業者CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_品質一般.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_品質一般.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_品質一般.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_品質一般.[作成日時] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_品質詳細_UL] AS M_FDB商品情報_品質詳細 WITH(NOLOCK)
  ON M_FDB商品情報_品質詳細.[業者CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_品質詳細.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_品質詳細.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_品質詳細.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_品質詳細.[作成日時] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_品質詳細2_UL] AS M_FDB商品情報_品質詳細2 WITH(NOLOCK)
  ON M_FDB商品情報_品質詳細2.[業者CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_品質詳細2.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_品質詳細2.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_品質詳細2.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_品質詳細2.[作成日時] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDBASPIT使用期間_UL] AS M_FDBASPIT使用期間 WITH(NOLOCK)
  ON M_FDBASPIT使用期間.[業者CD] = UL履歴.[企業CD]
 AND M_FDBASPIT使用期間.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDBASPIT使用期間.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDBASPIT使用期間.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDBASPIT使用期間.[作成日時] = UL履歴.[アップロード日時]
WHERE UL履歴.[処理ID] = :shoriId
  AND UL履歴.[企業区分] = :userType
  AND UL履歴.[企業CD] = :kigyoCode
  AND UL履歴.[メーカーコード] = :makerCode
  AND UL履歴.[メーカープライベートコード] = :makerPrivateCode
  AND UL履歴.[共通商品コード] = :commonShohinCode
SQL;

        if ($this->getAspitSession()->workUserType() === UserType::MAKER) {
            //メーカーログオン時は、[業者CD] = 0 のデータを参照
            $sql = str_replace('[業者CD] = UL履歴.[企業CD]', '[業者CD] = 0', $sql);
        }

        //表示対象項目をカンマ区切り＆SELECT句に置き換え
        $sql = str_replace('*', implode(',', $columnList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $requestData['shoriId']);
        $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $requestData['commonShohinCode']);
        //SQL実行
        return $stmt->selectArrayData();
    }

    /**
     * 商品情報の取得（本部ログイン時）
     *
     * ▼参照テーブル
     * ・M_履歴_FDB商品情報_商品基本他_企業_UL
     * ・M_履歴_FDB商品情報_ｱﾚﾙｹﾞﾝ他_企業_UL
     * ・M_履歴_FDB商品情報_価格他_企業_UL
     * ・M_履歴_FDB商品情報_計算用栄養成分_企業_UL
     * ・M_履歴_FDB商品情報_表示1_企業_UL
     * ・M_履歴_FDB商品情報_表示2_企業_UL
     * ・M_履歴_FDB商品情報_表示用栄養成分_企業_UL
     * ・M_履歴_FDB商品情報_品質一般_企業_UL
     * ・M_履歴_FDB商品情報_品質詳細_企業_UL
     * ・M_履歴_FDB商品情報_品質詳細2_企業_UL
     * ・M_履歴_FDBASPIT使用期間_企業_UL
     *
     * @param array $requestData 元画面引継値
     * @param array $columnList  表示対象項目名
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectHistoryFDBShohinInfoULForHonbu(array $requestData, array $columnList): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT M_FDB商品情報_商品基本他.[更新日付]
, *
FROM [L_商品情報UL履歴] AS UL履歴 WITH(NOLOCK)
LEFT JOIN [M_履歴_FDB商品情報_商品基本他_企業_UL] AS M_FDB商品情報_商品基本他 WITH(NOLOCK)
  ON M_FDB商品情報_商品基本他.[企業CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_商品基本他.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_商品基本他.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_商品基本他.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_商品基本他.[作成日時] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_ｱﾚﾙｹﾞﾝ他_企業_UL] AS M_FDB商品情報_ｱﾚﾙｹﾞﾝ他 WITH(NOLOCK)
  ON M_FDB商品情報_ｱﾚﾙｹﾞﾝ他.[企業CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_ｱﾚﾙｹﾞﾝ他.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_ｱﾚﾙｹﾞﾝ他.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_ｱﾚﾙｹﾞﾝ他.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_ｱﾚﾙｹﾞﾝ他.[作成日時] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_価格他_企業_UL] AS M_FDB商品情報_価格他 WITH(NOLOCK)
  ON M_FDB商品情報_価格他.[企業CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_価格他.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_価格他.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_価格他.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_価格他.[作成日時] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_計算用栄養成分_企業_UL] AS M_FDB商品情報_計算用栄養成分 WITH(NOLOCK)
  ON M_FDB商品情報_計算用栄養成分.[企業CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_計算用栄養成分.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_計算用栄養成分.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_計算用栄養成分.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_計算用栄養成分.[作成日時] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_表示1_企業_UL] AS M_FDB商品情報_表示1 WITH(NOLOCK)
  ON M_FDB商品情報_表示1.[企業CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_表示1.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_表示1.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_表示1.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_表示1.[作成日時] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_表示2_企業_UL] AS M_FDB商品情報_表示2 WITH(NOLOCK)
  ON M_FDB商品情報_表示2.[企業CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_表示2.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_表示2.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_表示2.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_表示2.[作成日時] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_表示用栄養成分_企業_UL] AS M_FDB商品情報_表示用栄養成分 WITH(NOLOCK)
  ON M_FDB商品情報_表示用栄養成分.[企業CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_表示用栄養成分.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_表示用栄養成分.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_表示用栄養成分.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_表示用栄養成分.[作成日時] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_品質一般_企業_UL] AS M_FDB商品情報_品質一般 WITH(NOLOCK)
  ON M_FDB商品情報_品質一般.[企業CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_品質一般.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_品質一般.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_品質一般.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_品質一般.[作成日時] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_品質詳細_企業_UL] AS M_FDB商品情報_品質詳細 WITH(NOLOCK)
  ON M_FDB商品情報_品質詳細.[企業CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_品質詳細.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_品質詳細.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_品質詳細.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_品質詳細.[作成日時] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDB商品情報_品質詳細2_企業_UL] AS M_FDB商品情報_品質詳細2 WITH(NOLOCK)
  ON M_FDB商品情報_品質詳細2.[企業CD] = UL履歴.[企業CD]
 AND M_FDB商品情報_品質詳細2.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB商品情報_品質詳細2.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB商品情報_品質詳細2.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB商品情報_品質詳細2.[作成日時] = UL履歴.[アップロード日時]
LEFT JOIN [M_履歴_FDBASPIT使用期間_企業_UL] AS M_FDBASPIT使用期間 WITH(NOLOCK)
  ON M_FDBASPIT使用期間.[企業CD] = UL履歴.[企業CD]
 AND M_FDBASPIT使用期間.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDBASPIT使用期間.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDBASPIT使用期間.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDBASPIT使用期間.[作成日時] = UL履歴.[アップロード日時]
WHERE UL履歴.[処理ID] = :shoriId
  AND UL履歴.[企業区分] = :userType
  AND UL履歴.[企業CD] = :kigyoCode
  AND UL履歴.[メーカーコード] = :makerCode
  AND UL履歴.[メーカープライベートコード] = :makerPrivateCode
  AND UL履歴.[共通商品コード] = :commonShohinCode
SQL;

        //表示対象項目をカンマ区切り＆SELECT句に置き換え
        $sql = str_replace('*', implode(',', $columnList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $requestData['shoriId']);
        $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $requestData['commonShohinCode']);
        //SQL実行
        return $stmt->selectArrayData();
    }

    /**
     * ITF情報の取得
     *
     * @param array $requestData 元画面引継値
     * @param array $columnList  表示対象項目名
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectHistoryFDBITFInfoUL(array $requestData, array $columnList): array
    {
        if ($this->getAspitSession()->workUserType() !== UserType::HONBU) {
            //仕入先・メーカーログオン時
            return $this->selectHistoryFDBITFInfoULForShiiresakiOrMaker($requestData, $columnList);
        } else {
            //本部ログオン時
            return $this->selectHistoryFDBITFInfoULForHonbu($requestData, $columnList);
        }
    }

    /**
     * ITF情報の取得（仕入先・メーカーログイン時）
     *
     * ▼参照テーブル
     * ・M_履歴_FDBITF情報_UL
     *
     * @param array $requestData 元画面引継値
     * @param array $columnList  表示対象項目名
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectHistoryFDBITFInfoULForShiiresakiOrMaker(array $requestData, array $columnList): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT M_FDBITF情報.[更新日付]
, *
FROM [L_商品情報UL履歴] AS UL履歴 WITH(NOLOCK)
LEFT JOIN [M_履歴_FDBITF情報_UL] AS M_FDBITF情報 WITH(NOLOCK)
  ON M_FDBITF情報.[業者CD] = UL履歴.[企業CD]
 AND M_FDBITF情報.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDBITF情報.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDBITF情報.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDBITF情報.[作成日時] = UL履歴.[アップロード日時]
WHERE UL履歴.[処理ID] = :shoriId
  AND UL履歴.[企業区分] = :userType
  AND UL履歴.[企業CD] = :kigyoCode
  AND UL履歴.[メーカーコード] = :makerCode
  AND UL履歴.[メーカープライベートコード] = :makerPrivateCode
  AND UL履歴.[共通商品コード] = :commonShohinCode
ORDER BY M_FDBITF情報.[ITFコード]
, M_FDBITF情報.[メーカーコード]
, M_FDBITF情報.[メーカープライベートコード]
, M_FDBITF情報.[共通商品コード]
SQL;

        if ($this->getAspitSession()->workUserType() === UserType::MAKER) {
            //メーカーログオン時は、[業者CD] = 0 のデータを参照
            $sql = str_replace('[業者CD] = UL履歴.[企業CD]', '[業者CD] = 0', $sql);
        }

        //表示対象項目をカンマ区切り＆SELECT句に置き換え
        $sql = str_replace('*', implode(',', $columnList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $requestData['shoriId']);
        $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $requestData['commonShohinCode']);
        //SQL実行
        return $stmt->selectArrayData();
    }

    /**
     * ITF情報の取得（本部ログイン時）
     *
     * ▼参照テーブル
     * ・M_履歴_FDBITF情報_企業_UL
     *
     * @param array $requestData 元画面引継値
     * @param array $columnList  表示対象項目名
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectHistoryFDBITFInfoULForHonbu(array $requestData, array $columnList): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT M_FDBITF情報.[更新日付]
, *
FROM [L_商品情報UL履歴] AS UL履歴 WITH(NOLOCK)
LEFT JOIN [M_履歴_FDBITF情報_企業_UL] AS M_FDBITF情報 WITH(NOLOCK)
  ON M_FDBITF情報.[企業CD] = UL履歴.[企業CD]
 AND M_FDBITF情報.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDBITF情報.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDBITF情報.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDBITF情報.[作成日時] = UL履歴.[アップロード日時]
WHERE UL履歴.[処理ID] = :shoriId
  AND UL履歴.[企業区分] = :userType
  AND UL履歴.[企業CD] = :kigyoCode
  AND UL履歴.[メーカーコード] = :makerCode
  AND UL履歴.[メーカープライベートコード] = :makerPrivateCode
  AND UL履歴.[共通商品コード] = :commonShohinCode
ORDER BY M_FDBITF情報.[ITFコード]
, M_FDBITF情報.[メーカーコード]
, M_FDBITF情報.[メーカープライベートコード]
, M_FDBITF情報.[共通商品コード]
SQL;

        //表示対象項目をカンマ区切り＆SELECT句に置き換え
        $sql = str_replace('*', implode(',', $columnList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $requestData['shoriId']);
        $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $requestData['commonShohinCode']);
        //SQL実行
        return $stmt->selectArrayData();
    }

    /**
     * 内訳情報の取得
     *
     * @param array $requestData 元画面引継値
     * @param array $columnList  表示対象項目名
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectHistoryFDBUchiwakeInfoUL(array $requestData, array $columnList): array
    {
        if ($this->getAspitSession()->workUserType() !== UserType::HONBU) {
            //仕入先・メーカーログオン時
            return $this->selectHistoryFDBUchiwakeInfoULForShiiresakiOrMaker($requestData, $columnList);
        } else {
            //本部ログオン時
            return $this->selectHistoryFDBUchiwakeInfoULForHonbu($requestData, $columnList);
        }
    }

    /**
     * 内訳情報の取得（仕入先・メーカーログイン時）
     *
     * ▼参照テーブル
     * ・M_履歴_FDB内訳情報_UL
     *
     * @param array $requestData 元画面引継値
     * @param array $columnList  表示対象項目名
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectHistoryFDBUchiwakeInfoULForShiiresakiOrMaker(array $requestData, array $columnList): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT M_FDB内訳情報.[更新日付]
, *
FROM [L_商品情報UL履歴] AS UL履歴 WITH(NOLOCK)
LEFT JOIN [M_履歴_FDB内訳情報_UL] AS M_FDB内訳情報 WITH(NOLOCK)
  ON M_FDB内訳情報.[業者CD] = UL履歴.[企業CD]
 AND M_FDB内訳情報.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB内訳情報.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB内訳情報.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB内訳情報.[作成日時] = UL履歴.[アップロード日時]
WHERE UL履歴.[処理ID] = :shoriId
  AND UL履歴.[企業区分] = :userType
  AND UL履歴.[企業CD] = :kigyoCode
  AND UL履歴.[メーカーコード] = :makerCode
  AND UL履歴.[メーカープライベートコード] = :makerPrivateCode
  AND UL履歴.[共通商品コード] = :commonShohinCode
ORDER BY M_FDB内訳情報.[内訳商品のメーカープライベートコード]
, M_FDB内訳情報.[メーカーコード]
, M_FDB内訳情報.[メーカープライベートコード]
, M_FDB内訳情報.[共通商品コード]
SQL;

        if ($this->getAspitSession()->workUserType() === UserType::MAKER) {
            //メーカーログオン時は、[業者CD] = 0 のデータを参照
            $sql = str_replace('[業者CD] = UL履歴.[企業CD]', '[業者CD] = 0', $sql);
        }

        //表示対象項目をカンマ区切り＆SELECT句に置き換え
        $sql = str_replace('*', implode(',', $columnList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $requestData['shoriId']);
        $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $requestData['commonShohinCode']);
        //SQL実行
        return $stmt->selectArrayData();
    }

    /**
     * 内訳情報の取得（本部ログイン時）
     *
     * ▼参照テーブル
     * ・M_履歴_FDB内訳情報_企業_UL
     *
     * @param array $requestData 元画面引継値
     * @param array $columnList  表示対象項目名
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectHistoryFDBUchiwakeInfoULForHonbu(array $requestData, array $columnList): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT M_FDB内訳情報.[更新日付]
, *
FROM [L_商品情報UL履歴] AS UL履歴 WITH(NOLOCK)
LEFT JOIN [M_履歴_FDB内訳情報_企業_UL] AS M_FDB内訳情報 WITH(NOLOCK)
  ON M_FDB内訳情報.[企業CD] = UL履歴.[企業CD]
 AND M_FDB内訳情報.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB内訳情報.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB内訳情報.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB内訳情報.[作成日時] = UL履歴.[アップロード日時]
WHERE UL履歴.[処理ID] = :shoriId
  AND UL履歴.[企業区分] = :userType
  AND UL履歴.[企業CD] = :kigyoCode
  AND UL履歴.[メーカーコード] = :makerCode
  AND UL履歴.[メーカープライベートコード] = :makerPrivateCode
  AND UL履歴.[共通商品コード] = :commonShohinCode
ORDER BY M_FDB内訳情報.[内訳商品のメーカープライベートコード]
, M_FDB内訳情報.[メーカーコード]
, M_FDB内訳情報.[メーカープライベートコード]
, M_FDB内訳情報.[共通商品コード]
SQL;

        //表示対象項目をカンマ区切り＆SELECT句に置き換え
        $sql = str_replace('*', implode(',', $columnList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $requestData['shoriId']);
        $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $requestData['commonShohinCode']);
        //SQL実行
        return $stmt->selectArrayData();
    }

    /**
     * 画像情報の取得
     *
     * @param array $requestData 元画面引継値
     * @param array $columnList  表示対象項目名
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectHistoryFDBImageInfoUL(array $requestData, array $columnList): array
    {
        if ($this->getAspitSession()->workUserType() !== UserType::HONBU) {
            //仕入先・メーカーログオン時
            return $this->selectHistoryFDBImageInfoULForShiiresakiOrMaker($requestData, $columnList);
        } else {
            //本部ログオン時
            return $this->selectHistoryFDBImageInfoULForHonbu($requestData, $columnList);
        }
    }

    /**
     * 画像情報の取得（仕入先・メーカーログイン時）
     *
     * ▼参照テーブル
     * ・M_履歴_FDB画像情報_UL
     *
     * @param array $requestData 元画面引継値
     * @param array $columnList  表示対象項目名
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectHistoryFDBImageInfoULForShiiresakiOrMaker(array $requestData, array $columnList): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT M_FDB画像情報.[更新日付]
, *
FROM [L_商品情報UL履歴] AS UL履歴 WITH(NOLOCK)
LEFT JOIN [M_履歴_FDB画像情報_UL] AS M_FDB画像情報 WITH(NOLOCK)
  ON M_FDB画像情報.[業者CD] = UL履歴.[企業CD]
 AND M_FDB画像情報.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB画像情報.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB画像情報.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB画像情報.[作成日時] = UL履歴.[アップロード日時]
WHERE UL履歴.[処理ID] = :shoriId
  AND UL履歴.[企業区分] = :userType
  AND UL履歴.[企業CD] = :kigyoCode
  AND UL履歴.[メーカーコード] = :makerCode
  AND UL履歴.[メーカープライベートコード] = :makerPrivateCode
  AND UL履歴.[共通商品コード] = :commonShohinCode
ORDER BY M_FDB画像情報.[画像区分]
, M_FDB画像情報.[メーカーコード]
, M_FDB画像情報.[メーカープライベートコード]
, M_FDB画像情報.[共通商品コード]
SQL;

        if ($this->getAspitSession()->workUserType() === UserType::MAKER) {
            //メーカーログオン時は、[業者CD] = 0 のデータを参照
            $sql = str_replace('[業者CD] = UL履歴.[企業CD]', '[業者CD] = 0', $sql);
        }

        //表示対象項目をカンマ区切り＆SELECT句に置き換え
        $sql = str_replace('*', implode(',', $columnList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $requestData['shoriId']);
        $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $requestData['commonShohinCode']);
        //SQL実行
        return $stmt->selectArrayData();
    }

    /**
     * 画像情報の取得（本部ログイン時）
     *
     * ▼参照テーブル
     * ・M_履歴_FDB画像情報_企業_UL
     *
     * @param array $requestData 元画面引継値
     * @param array $columnList  表示対象項目名
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectHistoryFDBImageInfoULForHonbu(array $requestData, array $columnList): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT M_FDB画像情報.[更新日付]
, *
FROM [L_商品情報UL履歴] AS UL履歴 WITH(NOLOCK)
LEFT JOIN [M_履歴_FDB画像情報_企業_UL] AS M_FDB画像情報 WITH(NOLOCK)
  ON M_FDB画像情報.[企業CD] = UL履歴.[企業CD]
 AND M_FDB画像情報.[メーカーコード] = UL履歴.[メーカーコード]
 AND M_FDB画像情報.[メーカープライベートコード] = UL履歴.[メーカープライベートコード]
 AND M_FDB画像情報.[共通商品コード] = UL履歴.[共通商品コード]
 AND M_FDB画像情報.[作成日時] = UL履歴.[アップロード日時]
WHERE UL履歴.[処理ID] = :shoriId
  AND UL履歴.[企業区分] = :userType
  AND UL履歴.[企業CD] = :kigyoCode
  AND UL履歴.[メーカーコード] = :makerCode
  AND UL履歴.[メーカープライベートコード] = :makerPrivateCode
  AND UL履歴.[共通商品コード] = :commonShohinCode
ORDER BY M_FDB画像情報.[画像区分]
, M_FDB画像情報.[メーカーコード]
, M_FDB画像情報.[メーカープライベートコード]
, M_FDB画像情報.[共通商品コード]
SQL;

        //表示対象項目をカンマ区切り＆SELECT句に置き換え
        $sql = str_replace('*', implode(',', $columnList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $requestData['shoriId']);
        $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $requestData['commonShohinCode']);
        //SQL実行
        return $stmt->selectArrayData();
    }

    //endregion

    //region updateメソッドでの利用を想定したサンプルメソッド

    /**
     * [L_商品情報UL履歴]の確認フラグ更新処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [L_商品情報UL履歴].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecord(array $requestData, string $updateDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [L_商品情報UL履歴] SET
 [確認フラグ] = 1
,[確認日時] = :updateDateTime_1
,[確認ユーザID] = :userId_1
,[ﾕｰｻﾞID] = :userId_2
,[更新日付] = :updateDateTime_2
WHERE [処理ID] = :shoriId
  AND [企業区分] = :userType
  AND [企業CD] = :kigyoCode
  AND [メーカーコード] = :makerCode
  AND [メーカープライベートコード] = :makerPrivateCode
  AND [共通商品コード] = :commonShohinCode
  AND [確認フラグ] = 0
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('updateDateTime_1', $updateDateTime);
        $stmt->bindStrValue('updateDateTime_2', $updateDateTime);
        $stmt->bindStrValue('userId_1', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('userId_2', $this->getAspitSession()->logonUserId());
        $stmt->bindIntValue('shoriId', $requestData['shoriId']);
        $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $requestData['commonShohinCode']);
        //更新処理
        return $stmt->executeSql();
    }

    //endregion
}
