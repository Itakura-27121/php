<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxEigyoshoDao;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;


/**
 * 「配送・締時間設定(基本)」画面のDAOクラス。
 *
 * TODO: DAOのテンプレートについては、全てSQL記述のサンプルなので、製造完了前に使用しないメソッドを「全て」削除すること
 * TODO: サンプルメソッドをそのままないしは改変して利用する場合、「region」によるグループ分けは再構成すること
 * TODO: 「プロトタイプ」「proto」と言ったサンプルの残骸が残らないようにしてください
 *
 * TODO: ソースコードのルールについて
 * TODO: ・以下のURLを確認しておくこと
 * TODO:   https://cosmicb-2s.backlog.com/alias/wiki/239299 - コーディング規約/PHP
 * TODO:   https://cosmicb-2s.backlog.com/alias/wiki/239310 - コーディング規約/SQL
 *
 * @category DataAccessObject
 * @version  Rev 24.7.4   V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 川村
 */
class Tmf870Dao extends BaseAspitFoodDao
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

    //region index等での利用を想定したメソッド群

    /**
     * 企業リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistKigyoList(array $criteria): bool
    {
        $dao = new SelectboxKigyoDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * 店舗リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistTenpoList(array $criteria): bool
    {
        $dao = new SelectboxTenpoDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * 営業所リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistEigyoshoList(array $criteria): bool
    {
        $dao = new SelectboxEigyoshoDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * 設定リストの取得処理。
     *
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSettingList(): array
    {
        $settingList = [];

        //・明細の"即受け追加受注"列の表示判定（存在する場合は表示）
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM [M_取引設定] WITH(NOLOCK)
WHERE [仕入先CD] = :workComCode
AND [追加配送区分] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());

        //存在チェック
        $settingList['existAdditionalJuchu'] = $stmt->selectExistData();

        return $settingList;
    }
    //endregion

    //region ワークテーブルの操作関連のサンプルメソッド群
    /**
     * ワークテーブル登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTable(string $createDateTime, array $criteria): int
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //INSERT実行
        $rowCount = $this->insertWorkByCriteria($createDateTime, $criteria);
        //行番号の更新
        $this->updateWorkRowNumber($createDateTime);
        return $rowCount;
    }

    /**
     * ワークテーブル事前削除
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WZ_PHPプロトタイプ用]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 検索条件指定によるワークテーブル登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WZ_PHPプロトタイプ用]
([作成日時]
,[AspitID]
,[プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
)
SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,[プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
 FROM [Z_プロトタイプ用] WITH(NOLOCK)
 WHERE [プロトタイプCD] > 0
SQL;
        //TODO: ParameterInfoListの利用は条件分岐パラメータが多い場合に推奨
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        //--------------------
        // コード
        //--------------------
        $protoCodeList = [];
        switch ($criteria['protoCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['protoCodeFrom'])) {
                    $sql .= ' AND [Z_プロトタイプ用].[プロトタイプCD] = :protoCodeFrom';
                    $parameterInfoList->addIntValue('protoCodeFrom', $criteria['protoCodeFrom']);
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($this->notEmpty($criteria['protoCodeList'])) {
                    $protoCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['protoCodeList']));
                }
                if ($protoCodeList) {
                    $parameterList = [];
                    for ($idx = 0; $idx < count($protoCodeList); $idx++) {
                        $parameter = 'protoCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                        $parameterList[] = ':' . $parameter;
                        $parameterInfoList->addIntValue($parameter, $protoCodeList[$idx]);
                    }
                    $sql .= ' AND [Z_プロトタイプ用].[プロトタイプCD] IN (' . implode(',', $parameterList) . ')';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['protoCodeFrom'])) {
                    $sql .= ' AND [Z_プロトタイプ用].[プロトタイプCD] LIKE :protoCodeLike';
                    //TODO: 前方一致検索では formatToForwardMatch() を使うこと
                    $protoCodeLike = $this->formatToForwardMatch($criteria['protoCodeFrom']);
                    $parameterInfoList->addStrValue('protoCodeLike', $protoCodeLike);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['protoCodeFrom'])) {
                    $sql .= ' AND [Z_プロトタイプ用].[プロトタイプCD] >= :protoCodeFrom';
                    $parameterInfoList->addIntValue('protoCodeFrom', $criteria['protoCodeFrom']);
                }
                if ($this->notEmpty($criteria['protoCodeTo'])) {
                    $sql .= ' AND [Z_プロトタイプ用].[プロトタイプCD] <= :protoCodeTo';
                    $parameterInfoList->addIntValue('protoCodeTo', $criteria['protoCodeTo']);
                }
                break;
        }

        //--------------------
        // 名称
        //--------------------
        if ($this->notEmpty($criteria['protoName'])) {
            $sql .= ' AND [Z_プロトタイプ用].[プロトタイプ名称] like :protoName';
            //TODO: あいまい検索では formatToFuzzySearch() を使うこと
            $protoNameLike = $this->formatToFuzzySearch($criteria['protoName']);
            $parameterInfoList->addStrValue('protoName', $protoNameLike);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }

    /**
     * ワークテーブルの行番号更新処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     * TODO: 並び替えを動的に変更する場合、このメソッドに引数を増やして対応することを想定
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRowNumber(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WZ_PHPプロトタイプ用] SET
 [行番号] = TMP.行番号
 FROM
(SELECT
 [WZ_PHPプロトタイプ用].[作成日時]
,[WZ_PHPプロトタイプ用].[AspitID]
,[WZ_PHPプロトタイプ用].[プロトタイプCD]
,ROW_NUMBER() OVER (ORDER BY [WZ_PHPプロトタイプ用].[プロトタイプCD]) AS 行番号
 FROM [WZ_PHPプロトタイプ用]
 WHERE [WZ_PHPプロトタイプ用].[作成日時] = :createDateTime
 AND [WZ_PHPプロトタイプ用].[AspitID] = :aspitId
) AS TMP
 WHERE TMP.[作成日時] = [WZ_PHPプロトタイプ用].[作成日時]
 AND TMP.[AspitID] = [WZ_PHPプロトタイプ用].[AspitID]
 AND TMP.[プロトタイプCD] = [WZ_PHPプロトタイプ用].[プロトタイプCD]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * ページ遷移や更新要求のリクエストによるワークテーブル更新処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByRequestData(string $createDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WZ_PHPプロトタイプ用] SET
 [プロトタイプ名称] = :name
,[プロトタイプ区分] = :kubun
,[プロトタイプ数量] = :amount
,[プロトタイプ倍率] = :rate
,[プロトタイプファイル名] = :fileName
,[削除フラグ] = :deleteFlag
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [プロトタイプCD] = :code
SQL;
        if (array_key_exists('key', $requestData)) {
            $maxKey = (int)$requestData['key'];
            for ($key = 0; $key <= $maxKey; $key++) {
                //行番号の情報があるレコードを１行ずつ更新する
                //TODO: デフォルト値の追加によりチェックボックス等の漏れを防止
                $requestData += [
                    'code_' . $key       => '',
                    'name_' . $key       => '',
                    'kubun_' . $key      => 0,
                    'amount_' . $key     => 0,
                    'rate_' . $key       => 0,
                    'fileName_' . $key   => '',
                    'deleteFlag_' . $key => 0,
                ];

                if ($this->notEmpty($requestData['code_' . $key])) {
                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $stmt->bindStrValue('createDateTime', $createDateTime);
                    $stmt->bindStrValue('aspitId', $this->getAspitID());
                    $stmt->bindIntValue('code', $requestData['code_' . $key]);
                    $stmt->bindStrValue('name', $requestData['name_' . $key]);
                    $stmt->bindIntValue('kubun', $requestData['kubun_' . $key]);
                    $stmt->bindIntValue('amount', $requestData['amount_' . $key]);
                    $stmt->bindDecValue('rate', $requestData['rate_' . $key]);
                    $stmt->bindStrValue('fileName', $requestData['fileName_' . $key]);
                    $stmt->bindBoolValue('deleteFlag', ($requestData['deleteFlag_' . $key] === '1'));
                    //更新処理
                    $stmt->executeSql();
                }
            }
        }
    }

    /**
     * [WZ_PHPプロトタイプ用]レコード取得処理（ページネーションあり）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string     $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai(string $createDateTime, PagingItem $pagingData): PagingItem
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [WZ_PHPプロトタイプ用] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] > 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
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
SELECT
 [プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
,[行番号]
,[削除フラグ]
 FROM [WZ_PHPプロトタイプ用] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
 ORDER BY [行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //複数項目取得
        $data = $stmt->selectArrayData();

        //TODO: ※必要があれば $data の加工も可能（※foreach時の「&」による参照渡しはこのような加工時のみ使用すること）
        //foreach ($data as &$row) {
        //    $row['加工情報'] = 1;
        //}

        //TODO ↓ ダミーデータ
        //TODO 項目名は変更される可能性がある。詳細設計書と合わせる。
        $dummy = [];
        $kubunOptions = [
            1 => '企業',
            2 => '営業所',
            3 => '店舗',
        ];
        $shimeTimeOptions = $this->getShimeTimeList();
        $maxWeek = 5;
        $maxWeekday = 7;
        $nextKubun = '1';
        $tenpoCount = 0;
        $kigyoName = '';
        $eigyoshoName = '';
        $isEigyosho = false;
        for ($i = $pagingData->rowNumberFrom(); $i < $pagingData->rowNumberTo(); $i++) {
            $record = [];
            $record['参照区分'] = $nextKubun;
            $record['上位名称'] = $isEigyosho ? $eigyoshoName : $kigyoName;
            $kigyoCode = 1000 + $i;
            $eigyoshoCode = 100 + $i;
            $tenpoCode = 10 + $i;
            if ($nextKubun === '1') {
                $code = $kigyoCode;
                $tenpoCount = rand(1, 3);
                $kigyoName = '企業' . $code . '_壱弐参肆伍陸質捌玖拾壱弐参肆伍陸質捌玖廿壱弐';
                $nextKubun = '3';
                $isEigyosho = false;
            } else {
                $code = $tenpoCode;
                $tenpoCount -= 1;
                if ($tenpoCount < 0) {
                    if (rand(0, 1)) {
                        $code = $kigyoCode;
                        $tenpoCount = rand(1, 3);
                        $kigyoName = '企業' . $code . '_壱弐参肆伍陸質捌玖拾壱弐参肆伍陸質捌玖廿壱弐';
                        $record['参照区分'] = '1';
                        $isEigyosho = false;
                    } else {
                        $code = $eigyoshoCode;
                        $tenpoCount = rand(1, 3);
                        $isEigyosho = true;
                        $eigyoshoName = '営業所' . $code . '_壱弐参肆伍陸質捌玖拾壱弐参肆伍陸質捌玖廿壱弐';
                        $record['参照区分'] = '2';
                    }
                    $record['上位名称'] = $kigyoName;
                    $nextKubun = '3';
                }
            }
            $holiday = array_reduce(
                range(1, $maxWeek),
                function ($carry, $week) use ($maxWeekday) {
                    return $carry . implode('', array_filter(
                            array_map(function ($weekday) use ($week) {
                                return rand(0, 50) < 1 ? $week . $weekday : '';
                            }, range(1, $maxWeekday))));
                }, ''
            );
            $exist = rand(0, 3) < 1 ? 1 : 0;
            $record += [
                'コード'              => $code,
                '名称'             => $kubunOptions[$record['参照区分']] . $code . '_壱弐参肆伍陸質捌玖拾壱弐参肆伍陸質捌玖廿壱弐',
                '配送休日'         => $this->getHolidaysString($holiday),
                '個別設定有無'     => $exist,
                '追加個別設定有無' => $exist ? rand(0, 1) : 0,
                'ピッキング有無'        => rand(0, 4) < 4 ? 1 : 0,
                '追加配送区分'     => $exist ? rand(0, 1) : 0,
                '行番号'           => $i,
            ];
            for ($j = 1; $j <= $maxWeekday; $j++) {
                $leadTimeList = $this->getWeekdaysList($j);
                $pickingList = $this->getWeekdaysList($j, 7);
                $record["受注日$j"] = mb_convert_kana($leadTimeList[array_rand($leadTimeList)], 'n');
                $record["ピッキング日$j"] = mb_convert_kana($pickingList[array_rand($pickingList)], 'n');
                $record["締時間$j"] = $shimeTimeOptions[array_rand($shimeTimeOptions)];
            }
            $dummy[] = $record;
        }
        $pagingData->data = $dummy;
        //TODO ↑ ダミーデータ

        return $pagingData;
    }

    /**
     * [WZ_PHPプロトタイプ用]レコード取得処理（ページネーションあり）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 選択明細データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectTargetInfo(array $requestData): array
    {
        //TODO ワークから行番号を条件に取得


        //TODO ↓ ダミーデータ
        //TODO 項目名は変更される可能性がある。詳細設計書と合わせる
        return [
            '企業名'     => '企業＿壱弐参肆伍陸質捌玖拾壱弐参肆伍陸質捌玖拾壱弐参',
            '営業所名'   => '営業所＿壱弐参肆伍陸質捌玖拾壱弐参肆伍陸質捌玖拾壱弐',
            '店舗名'     => '店舗＿壱弐参肆伍陸質捌玖拾壱弐参肆伍陸質捌玖拾壱弐参',
            '配送パターン名' => '配送パターン＿壱弐参肆伍陸質捌玖拾壱弐参肆伍陸質捌玖',
        ];
    }

    /**
     * [WZ_PHPプロトタイプ用]レコード取得処理（ページネーションあり）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 選択明細データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectParentData(array $requestData): array
    {
        //TODO ワークから行番号を条件に取得


        //TODO ↓ ダミーデータ
        //TODO 項目名は変更される可能性がある。詳細設計書と合わせる
        $publicHolidays = [
            '1' => '通常',
            '2' => '休日',
        ];
        $shimeTimeOptions = $this->getShimeTimeList();
        $maxWeekday = 7;

        $holiday = array_reduce(
            range(1, 5),
            function ($carry, $week) use ($maxWeekday) {
                return $carry . implode('', array_filter(
                        array_map(function ($weekday) use ($week) {
                            return rand(0, 50) < 1 ? $week . $weekday : '';
                        }, range(1, $maxWeekday))));
            }, ''
        );
        $publicHoliday = array_rand($publicHolidays);
        $record = [
            '上位名称'           => '上位名称＿壱弐参肆伍陸質捌玖拾壱弐参肆伍陸質捌玖拾',
            '配送休日'           => $holiday,
            '配送休日表示'       => $this->getHolidaysString($holiday),
            '祝祭日休業区分'     => $publicHoliday,
            '祝祭日休業区分表示' => $publicHolidays[$publicHoliday],
        ];
        for ($j = 1; $j <= $maxWeekday; $j++) {
            $leadTimeList = $this->getWeekdaysList($j);
            $leadTime = array_rand($leadTimeList);
            $leadTimeText = $leadTimeList[$leadTime];
            $shimeTime = array_rand($shimeTimeOptions);
            $pickingList = $this->getWeekdaysList($j, 7);
            $picking = array_rand($pickingList);

            $pos = mb_strrpos($leadTimeText, '（');
            if ($pos !== false) {
                $str = mb_substr($leadTimeText, 0, $pos);
            } else {
                $str = $leadTimeText;
            }
            $record["リードタイム$j"] = $leadTime;
            $record["リードタイム表示$j"] = mb_convert_kana($str, 'n');

            $pos = mb_strpos($leadTimeText, '（');
            if ($pos !== false) {
                $str = mb_substr($leadTimeText, $pos + 1, 1);
            } else {
                $str = $leadTimeText;
            }
            $record["締時間$j"] = $shimeTime;
            $record["締時間表示$j"] = $shimeTimeOptions[$shimeTime];
            $record["締時間曜日表示$j"] = empty($leadTimeText) ? '' : "{$str}　$shimeTimeOptions[$shimeTime]";
            $record["ピッキング日$j"] = $picking;
            $record["ピッキング日表示$j"] = empty($leadTimeText) ? '' : mb_convert_kana($pickingList[$picking], 'n');
        }
        return $record;
    }

    /**
     * [WZ_PHPプロトタイプ用]レコード取得処理（ページネーションあり）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 選択明細データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSingleRowMeisai(array $requestData): array
    {
        //TODO ワークから行番号を条件に取得


        //TODO ↓ ダミーデータ
        //TODO 項目名は変更される可能性がある。詳細設計書と合わせる
        $publicHolidays = [
            '1' => '通常',
            '2' => '休日',
        ];
        $leadTimeOptions = $this->getWeekdaysList();
        $pickingOptions = $this->getWeekdaysList(0, 7);
        $shimeTimeOptions = ['' => ''] + $this->getShimeTimeList();
        $maxWeekday = 7;
        $record = [
            '配送休日リスト'    => [],
            '祝祭日休業区分' => array_rand($publicHolidays),
        ];
        for ($j = 1; $j <= $maxWeekday; $j++) {
            $shimeTime = array_rand($shimeTimeOptions);
            $record["リードタイム$j"] = array_rand($leadTimeOptions);
            $record["ピッキング日$j"] = array_rand($pickingOptions);
            $record["締時間$j"] = $shimeTime;
            $record["締時間表示$j"] = $shimeTimeOptions[$shimeTime];
        }
        for ($week = 1; $week <= 5; $week++) {
            $array = [
                '第Ｎ曜日'   => (string)$week,
                '第Ｎ曜日名' => '第' . mb_convert_kana((string)$week, 'N') . '曜日',
            ];
            for ($j = 1; $j <= $maxWeekday; $j++) {
                $array["配送休日$j"] = rand(0, 1);
            }
            $record['配送休日リスト'][] = $array;
        }

        return $record;
    }

    /**
     * 締時間リストの取得処理。
     *
     * TODO 一旦作成
     * TODO Daoにも同じもの有り
     * TODO ダミーデータ用なので後々削除
     *
     * @param string $end      切替時刻
     * @param int    $interval 間隔（分）
     * @return array 締時間リスト
     */
    private function getShimeTimeList(string $end = '04:00', int $interval = 30): array
    {
        $timeArray = [];
        $endTime = date_create_immutable($end);
        $currentTime = $endTime->modify("+$interval minutes");
        $endTime = $endTime->modify('+1 day');

        while ($currentTime <= $endTime) {
            $time = $currentTime->format('H:i');
            $hour = (int)$currentTime->format('H');
            $formatTime = $time <= $end ? sprintf("%02d:%s (%s)", $hour + 24, $currentTime->format('i'), $time) : $time;
            $timeArray[$time] = $formatTime;
            $currentTime = $currentTime->modify("+$interval minutes");
        }
        return $timeArray;
    }

    /**
     * リードタイムリスト・ピッキングリストの取得処理。
     *
     * TODO 一旦作成
     * TODO Controllerにも同じもの有り
     * TODO ダミーデータ用なので後々削除
     *
     * @param int $weekday 基準曜日（1：日～7：土）、0の場合「（曜日）」は付与しない。
     * @param int $days    表示日数（7 or 14）
     * @return array 締時間リスト
     */
    private function getWeekdaysList(int $weekday = 0, int $days = 14): array
    {
        $baseOptions = [
            -1 => "",
            0  => "当日",
            1  => "前日",
            2  => "２日前",
            3  => "３日前",
            4  => "４日前",
            5  => "５日前",
            6  => "６日前",
            7  => "７日前",
            8  => "８日前",
            9  => "９日前",
            10 => "１０日前",
            11 => "１１日前",
            12 => "１２日前",
            13 => "１３日前",
            14 => "１４日前"
        ];
        $result = [];
        if ($weekday === 0) {
            //内容はそのまま
            $result = $baseOptions;
        } else {
            //基準曜日に対しての曜日を付与する
            foreach ($baseOptions as $key => $value) {
                if ($key < 0) {
                    $result[$key] = $value;
                } else {
                    $result[$key] = $value . '（' . DateTimeUtility::getWeekdayAbbrByWeekdayNumber((string)(($weekday - ($key % 7) + 6) % 7 + 1)) . '）';
                }
            }
        }
        foreach ($result as $key => $value) {
            if ($key > $days) {
                unset($result[$key]);
            }
        }
        return $result;
    }

    /**
     * リードタイムリスト・ピッキングリストの取得処理。
     *
     * TODO 一旦作成
     * TODO これは多分使う
     *
     * @param string $holiday 配送休日（2文字毎）
     * @return string 配送休日の文字列（例：配送休日 = '112356' → 第1日曜日、第2火曜日、第5金曜日）
     */
    private function getHolidaysString(string $holiday): string
    {
        return $holiday !== '' && strlen($holiday) % 2 === 0
            ? implode('、', array_map(
                function ($pair) {
                    return strlen($pair) === 2 ? '第' . $pair[0] . DateTimeUtility::getWeekdayAbbrByWeekdayNumber($pair[1]) . '曜日' : '';
                }, str_split($holiday, 2)
            )) : '';
    }
    //endregion

    //region getメソッドでの利用を想定したメソッド
    /**
     * 配送更新前チェック結果の取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitUnexpectedException 想定外のパラメータを検知
     */
    public function selectValidationUpdateHaisou(array $requestData): array
    {
        //・ワーク取得
        //TODO: $warkData = $dao->selectWorkByRowNumber($createDateTime, $rowNumber);

        //・チェック処理
        if ($requestData['isNormalJuchu']) {
            //通常受注の場合

            //TODO: ↓ダミー ワークテーブル.参照区分の想定
            $kubun = '1';

            //・配送締時間を取得
            switch ($kubun) {
                case '1': //参照区分=企業
                    //TODO: 企業の[M_発注締時間_追加]が存在しない場合、アラート表示なし
                    //TODO: if (!exist) {
                    //TODO: return ['valid', "～～"];
                    //TODO: }
                    //TODO: 企業の[M_配送基本2014_追加]が存在しない場合、アラート表示なし
                    //TODO: if (!exist) {
                    //TODO: return ['valid', "～～"];
                    //TODO: }
                    //TODO: 企業の[M_発注締時間]を取得
                    break;
                case '2': //参照区分=営業所
                    //TODO: 営業所の[M_発注締時間_追加]が存在しない場合、アラート表示なし
                    //TODO: if (!exist) {
                    //TODO: return ['valid', "～～"];
                    //TODO: }
                    //TODO: 営業所の[M_配送基本2014_追加]が存在しない場合、アラート表示なし
                    //TODO: if (!exist) {
                    //TODO: return ['valid', "～～"];
                    //TODO: }
                    //TODO: 営業所の[M_発注締時間]を取得
                    break;
                case '3': //参照区分=店舗
                    //TODO: 店舗の[M_発注締時間_追加]が存在しない場合、アラート表示なし
                    //TODO: if (!exist) {
                    //TODO: return ['valid', "～～"];
                    //TODO: }
                    //TODO: 店舗の[M_配送基本2014_追加]が存在しない場合、アラート表示なし
                    //TODO: if (!exist) {
                    //TODO: return ['valid', "～～"];
                    //TODO: }
                    //TODO: 店舗の[M_発注締時間]を取得
                    break;
                default:
                    //あり得ない
                    throw new AspitUnexpectedException();
            }
        } else {
            //追加受注の場合

            //TODO: ↓ダミー ワークテーブル.参照区分の想定
            $kubun = '1';

            //・配送締時間を取得
            switch ($kubun) {
                case '1': //参照区分=企業
                    //TODO: 企業の[M_発注締時間]が存在しない場合、アラート表示
                    //TODO: if (!exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    //TODO: 企業の[M_配送基本2014]が存在しない場合、アラート表示
                    //TODO: if (!exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    //TODO: 企業の[M_発注締時間_追加]を取得
                    break;
                case '2': //参照区分=営業所
                    //TODO: 営業所の[M_発注締時間]が存在しない場合、アラート表示
                    //TODO: if (!exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    //TODO: 営業所の[M_配送基本2014]が存在しない場合、アラート表示
                    //TODO: if (!exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    //TODO: 営業所の[M_発注締時間_追加]を取得
                    break;
                case '3': //参照区分=店舗
                    //TODO: 店舗の[M_発注締時間]が存在しない場合、アラート表示
                    //TODO: if (!exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    //TODO: 店舗の[M_配送基本2014]が存在しない場合、アラート表示
                    //TODO: if (!exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    //TODO: 店舗の[M_発注締時間_追加]を取得
                    break;
                default:
                    //あり得ない
                    throw new AspitUnexpectedException();
            }
        }

        //・締時間の整合性チェック
        //TODO: [M_配送基本2014]、画面の締時間  、[M_発注締時間_追加]
        //TODO: [M_配送基本2014]、[M_発注締時間]、画面の締時間
        //TODO:
        //TODO: if (M_配送基本2014 < M_配送基本2014_追加) {
        //TODO: return ['error', "～～"];
        //TODO: }
        //TODO: if (M_配送基本2014 == M_配送基本2014_追加) {
        //TODO: ・[M_配送基本2014].[納品日]が示す曜日の締時間
        //TODO: if (M_発注締時間 >= M_発注締時間_追加) {
        //TODO: return ['error', "～～"];
        //TODO: }
        //TODO: }

        //OK
        return ['valid', "～～"];
    }

    /**
     * 締時間更新前チェック結果の取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitUnexpectedException 想定外のパラメータを検知
     */
    public function selectValidationUpdateShimeTime(array $requestData): array
    {
        //・ワーク取得
        //TODO: $warkData = $dao->selectWorkByRowNumber($createDateTime, $rowNumber);

        //・チェック処理
        if ($requestData['isNormalJuchu']) {
            //通常受注の場合

            //TODO: ↓ダミー ワークテーブル.参照区分の想定
            $kubun = '1';

            //・配送締時間を取得
            switch ($kubun) {
                case '1': //参照区分=企業
                    //TODO: 企業の[M_発注締時間_追加]が存在しない場合、アラート表示なし
                    //TODO: if (!exist) {
                    //TODO: return ['valid', "～～"];
                    //TODO: }
                    //TODO: 企業の[M_配送基本2014]が存在しない場合、アラート表示なし
                    //TODO: if (!exist) {
                    //TODO: return ['valid', "～～"];
                    //TODO: }
                    break;
                case '2': //参照区分=営業所
                    //TODO: 営業所の[M_発注締時間_追加]が存在しない場合、アラート表示なし
                    //TODO: if (!exist) {
                    //TODO: return ['valid', "～～"];
                    //TODO: }
                    //TODO: 営業所の[M_配送基本2014]が存在しない場合、アラート表示なし
                    //TODO: if (!exist) {
                    //TODO: return ['valid', "～～"];
                    //TODO: }
                    break;
                case '3': //参照区分=店舗
                    //TODO: 店舗の[M_発注締時間_追加]が存在しない場合、アラート表示なし
                    //TODO: if (!exist) {
                    //TODO: return ['valid', "～～"];
                    //TODO: }
                    //TODO: 店舗の[M_配送基本2014]が存在しない場合、アラート表示なし
                    //TODO: if (!exist) {
                    //TODO: return ['valid', "～～"];
                    //TODO: }
                    break;
                default:
                    //あり得ない
                    throw new AspitUnexpectedException();
            }
        } else {
            //追加受注の場合

            //TODO: ↓ダミー ワークテーブル.参照区分の想定
            $kubun = '1';

            //・配送締時間を取得
            switch ($kubun) {
                case '1': //参照区分=企業
                    //TODO: 企業の[M_発注締時間]が存在しない場合、アラート表示
                    //TODO: if (!exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    //TODO: 企業の[M_配送基本2014]が存在しない場合、アラート表示
                    //TODO: if (!exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    break;
                case '2': //参照区分=営業所
                    //TODO: 営業所の[M_発注締時間_追加]が存在しない場合、アラート表示
                    //TODO: if (!exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    //TODO: 営業所の[M_配送基本2014]が存在しない場合、アラート表示
                    //TODO: if (!exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    break;
                case '3': //参照区分=店舗
                    //TODO: 店舗の[M_発注締時間_追加]が存在しない場合、アラート表示
                    //TODO: if (!exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    //TODO: 店舗の[M_配送基本2014]が存在しない場合、アラート表示
                    //TODO: if (!exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    break;
                default:
                    //あり得ない
                    throw new AspitUnexpectedException();
            }
        }

        //・締時間の整合性チェック
        //TODO: [M_配送基本2014]、画面の締時間  、[M_発注締時間_追加]
        //TODO: [M_配送基本2014]、[M_発注締時間]、画面の締時間
        //TODO:
        //TODO: ・[M_配送基本2014].[納品日]が示す曜日の締時間
        //TODO: if (M_発注締時間 >= M_発注締時間_追加) {
        //TODO: return ['error', "～～"];
        //TODO: }

        //OK
        return ['valid', "～～"];
    }

    /**
     * 配送削除前チェック結果の取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitUnexpectedException 想定外のパラメータを検知
     */
    public function selectValidationDeleteHaisou(array $requestData): array
    {
        //・ワーク取得
        //TODO: $warkData = $dao->selectWorkByRowNumber($createDateTime, $rowNumber);

        //・チェック処理
        if ($requestData['isNormalJuchu']) {
            //通常受注の場合

            //TODO: ↓ダミー ワークテーブル.参照区分の想定
            $kubun = '1';

            //・追加受注の配送締時間の存在チェック
            switch ($kubun) {
                case '1': //参照区分=企業
                    //TODO: 企業の[M_発注締時間_追加]が存在する場合、アラート表示
                    //TODO: if (exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    //TODO: 企業の[M_配送基本2014_追加]が存在する場合、アラート表示
                    //TODO: if (exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    break;
                case '2': //参照区分=営業所
                    //TODO: 営業所の[M_発注締時間_追加]が存在する場合、アラート表示
                    //TODO: if (exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    //TODO: 営業所の[M_配送基本2014_追加]が存在する場合、アラート表示
                    //TODO: if (exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    break;
                case '3': //参照区分=店舗
                    //TODO: 店舗の[M_発注締時間_追加]が存在する場合、アラート表示
                    //TODO: if (exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    //TODO: 店舗の[M_配送基本2014_追加]が存在する場合、アラート表示
                    //TODO: if (exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    break;
                default:
                    //あり得ない
                    throw new AspitUnexpectedException();
            }

            //標準のメッセージ
            return ['confirm', "上位設定に準拠します。よろしいですか？"];
        } else {
            //追加受注の場合

            //TODO: ↓ダミー ワークテーブル.参照区分の想定
            $kubun = '1';

            switch ($kubun) {
                case '1': //参照区分=企業
                    //TODO: 確認アラート表示
                    //TODO: return ['confirm', "上位設定に準拠します。よろしいですか？"];
                    break;
                case '2': //参照区分=営業所
                case '3': //参照区分=店舗
                    //標準のメッセージ
                    break;
                default:
                    //あり得ない
                    throw new AspitUnexpectedException();
            }

            //標準のメッセージ
            return ['confirm', "即受け追加受注設定を削除します。\nこの設定を削除すると発注入力済みのものが締められない可能性がありますが、よろしいでしょうか？"];
        }
    }

    /**
     * 締時間削除前チェック結果の取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitUnexpectedException 想定外のパラメータを検知
     */
    public function selectValidationDeleteShimeTime(array $requestData): array
    {
        //・ワーク取得
        //TODO: $warkData = $dao->selectWorkByRowNumber($createDateTime, $rowNumber);

        //・チェック処理
        if ($requestData['isNormalJuchu']) {
            //通常受注の場合

            //TODO: ↓ダミー ワークテーブル.参照区分の想定
            $kubun = '1';

            //TODO: ↓ 内容は配送削除前チェックと同じ
            //・追加受注の配送締時間の存在チェック
            switch ($kubun) {
                case '1': //参照区分=企業
                    //TODO: 企業の[M_発注締時間_追加]が存在する場合、アラート表示
                    //TODO: if (exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    //TODO: 企業の[M_配送基本2014_追加]が存在する場合、アラート表示
                    //TODO: if (exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    break;
                case '2': //参照区分=営業所
                    //TODO: 営業所の[M_発注締時間_追加]が存在する場合、アラート表示
                    //TODO: if (exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    //TODO: 営業所の[M_配送基本2014_追加]が存在する場合、アラート表示
                    //TODO: if (exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    break;
                case '3': //参照区分=店舗
                    //TODO: 店舗の[M_発注締時間_追加]が存在する場合、アラート表示
                    //TODO: if (exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    //TODO: 店舗の[M_配送基本2014_追加]が存在する場合、アラート表示
                    //TODO: if (exist) {
                    //TODO: return ['error', "～～"];
                    //TODO: }
                    break;
                default:
                    //あり得ない
                    throw new AspitUnexpectedException();
            }

            //標準のメッセージ
            return ['confirm', "上位設定に準拠します。よろしいですか？"];
        } else {
            //追加受注の場合

            //TODO: ↓ダミー ワークテーブル.参照区分の想定
            $kubun = '1';

            //・追加受注の上位締時間の非存在チェック
            switch ($kubun) {
                case '1': //参照区分=企業
                    //TODO: 確認アラート表示
                    //TODO: return ['confirm', "上位設定に準拠します。よろしいですか？"];
                    break;
                case '2': //参照区分=営業所
                    //TODO: 企業の[M_発注締時間_追加]が存在しない場合、確認アラート表示
                    //TODO: if (!exist) {
                    //TODO: return ['confirm', "～～"];
                    //TODO: }
                    break;
                case '3': //参照区分=店舗
                    //TODO: 営業所の[M_発注締時間_追加]が存在しない場合、確認アラート表示
                    //TODO: if (!exist) {
                    //TODO: 企業の[M_発注締時間_追加]が存在しない場合、確認アラート表示
                    //TODO: if (!exist) {
                    //TODO: return ['confirm', "～～"];
                    //TODO: }
                    //TODO: }
                    break;
                default:
                    //あり得ない
                    throw new AspitUnexpectedException();
            }

            //標準のメッセージ
            return ['confirm', "即受け追加受注設定を削除します。\nこの設定を削除すると発注入力済みのものが締められない可能性がありますが、よろしいでしょうか？"];
        }
    }
    //endregion

    //region updateメソッドでの利用を想定したサンプルメソッド

    /**
     * 配送設定のレコード更新処理。
     * - "通常受注"からレイヤを開いた場合は、[M_配送基本2014]が更新対象になる
     * - "即受け追加受注"からレイヤを開いた場合は、[M_配送基本2014_追加]が更新対象になる
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $workData       更新対象のワーク情報
     * @param string $updateDateTime 更新日付
     * @return string 結果メッセージ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateHaisou(array $requestData, array $workData, string $updateDateTime): string
    {
        //・マスタを更新
        //TODO: MERGE [M_配送基本2014]
        //TODO: MERGE [M_配送基本2014_追加]
        //TODO: DELETE INSERT [M_配送休日設定]

        //・リードタイムと発注締時間（24:00～28:00）の整合性チェック
        //TODO: 他の処理でも呼ぶので関数にする
        //TODO: ・ストアドプロシージャ『PM_WM_配送締時間設定_仕入先作成』を実行
        //TODO: ・ストアドプロシージャ『PM_WM_配送締時間設定_仕入先作成_追加』を実行
        //TODO: ・WM_配送締時間設定_仕入先から締時間を取得する
        //TODO: 　・トランザクションをロールバックする
        //TODO: 　・アラートを表示する
        //TODO:     return ""
        //TODO: ・WM_配送締時間設定_仕入先を削除する

        return "";
    }

    /**
     * 締時間設定のレコード更新処理。
     * - "通常受注"からレイヤを開いた場合は、[M_発注締時間]が更新対象になる
     * - "即受け追加受注"からレイヤを開いた場合は、[M_発注締時間_追加]が更新対象になる
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $workData       更新対象のワーク情報
     * @param string $updateDateTime 更新日付
     * @return string 結果メッセージ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateShimeTime(string $requestData, array $workData, string $updateDateTime): string
    {
        //・マスタを更新
        //TODO: DELETE INSERT [M_発注締時間]
        //TODO: DELETE INSERT [M_発注締時間_追加]

        //・リードタイムと発注締時間（24:00～28:00）の整合性チェック
        //TODO: 他の処理でも呼ぶので関数にする
        //TODO: ・ストアドプロシージャ『PM_WM_配送締時間設定_仕入先作成』を実行
        //TODO: ・ストアドプロシージャ『PM_WM_配送締時間設定_仕入先作成_追加』を実行
        //TODO: ・WM_配送締時間設定_仕入先から締時間を取得する
        //TODO: 　・トランザクションをロールバックする
        //TODO: 　・アラートを表示する
        //TODO:     return ""
        //TODO: ・WM_配送締時間設定_仕入先を削除する

        return "";
    }
    //endregion

    //region deleteメソッドでの利用を想定したメソッド
    /**
     * 配送設定のレコード削除処理。
     * - "通常受注"からレイヤを開いた場合は、[M_配送基本2014]が削除対象になる
     * - "即受け追加受注"からレイヤを開いた場合は、[M_配送基本2014_追加]が削除対象になる
     *
     * @param array $requestData 画面からのリクエストデータ
     * @param array $workData    更新対象のワーク情報
     * @return string 結果メッセージ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteHaisou(array $requestData, array $workData): string
    {
        //・マスタを削除
        //TODO: DELETE [M_配送基本2014]
        //TODO: DELETE [M_配送基本2014_追加]
        //TODO: DELETE [M_配送休日設定]

        //・リードタイムと発注締時間（24:00～28:00）の整合性チェック
        //TODO: 他の処理でも呼ぶので関数にする
        //TODO: ・ストアドプロシージャ『PM_WM_配送締時間設定_仕入先作成』を実行
        //TODO: ・ストアドプロシージャ『PM_WM_配送締時間設定_仕入先作成_追加』を実行
        //TODO: ・WM_配送締時間設定_仕入先から締時間を取得する
        //TODO: 　・トランザクションをロールバックする
        //TODO: 　・アラートを表示する
        //TODO:     return ""
        //TODO: ・WM_配送締時間設定_仕入先を削除する

        return "";
    }

    /**
     * 締時間設定のレコード削除処理。
     * - "通常受注"からレイヤを開いた場合は、[M_発注締時間]が削除対象になる
     * - "即受け追加受注"からレイヤを開いた場合は、[M_発注締時間_追加]が削除対象になる
     *
     * @param array $requestData 画面からのリクエストデータ
     * @param array $workData    更新対象のワーク情報
     * @return string 結果メッセージ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteShimeTime(array $requestData, array $workData): string
    {
        //・マスタを削除
        //TODO: DELETE [M_発注締時間]
        //TODO: DELETE [M_発注締時間_追加]

        //・リードタイムと発注締時間（24:00～28:00）の整合性チェック
        //TODO: 他の処理でも呼ぶので関数にする
        //TODO: ・ストアドプロシージャ『PM_WM_配送締時間設定_仕入先作成』を実行
        //TODO: ・ストアドプロシージャ『PM_WM_配送締時間設定_仕入先作成_追加』を実行
        //TODO: ・WM_配送締時間設定_仕入先から締時間を取得する
        //TODO: 　・トランザクションをロールバックする
        //TODO: 　・アラートを表示する
        //TODO:     return ""
        //TODO: ・WM_配送締時間設定_仕入先を削除する

        return "";
    }
    //endregion

}
