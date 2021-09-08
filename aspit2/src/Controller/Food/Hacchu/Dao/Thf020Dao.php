<?php
/**
 * Aspit
 *
 * @noinspection SpellCheckingInspection 発注入力ではASP互換の名前を使っているためスペルチェックしない
 */
declare(strict_types=1);

namespace App\Controller\Food\Hacchu\Dao;

//インポート
use App\Common\Dao\Food\Hacchu\HacchuDao;
use App\Common\Enum\Food\Hacchu\DailyShowItemID;
use App\Common\Enum\Food\Hacchu\DeliveryType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitRecordLimitOverException;
use App\Common\Item\AspitItem;
use App\Common\Item\Food\Hacchu\DeliveryPatternCriteria;
use App\Common\Item\Food\Hacchu\DeliveryPossibleData;
use App\Common\Item\Food\Hacchu\ShokuzaiCriteria;
use App\Common\Item\PagingItem;
use App\Common\Utility\NumberUtility;

/**
 * 「発注入力」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.5.15  No.18_027 【ウオクニ】小分け可否設定、発注入力画面のPHP対応(s-845、s-857) 新規作成 by 松尾
 * @version  Rev 20.5.25  No.131 PHP発注画面への「お気に入り」機能と「単価」列の追加（s-1061） by 吉村
 * @version  Rev 21.9.3   No.261 発注支援機能の強化（s-1122） by 鈴木
 */
class Thf020Dao extends HacchuDao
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
     * セッションキャッシュに保持するマスタ情報の取得処理
     *
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMHacchuControl(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
       REPLACE(CONVERT(VARCHAR, GETDATE(), 120), '-', '/') AS 現在日時
      ,[M_発注ｺﾝﾄﾛｰﾙ].[食材中分類表示]
      ,[M_発注ｺﾝﾄﾛｰﾙ].[ｿﾌﾒﾘ使用ﾌﾗｸﾞ]
      ,[M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示内容_選択なし]
      ,[M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示内容_全食材]
      ,[M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示内容_未登録]
      ,[M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示制御使用ﾌﾗｸﾞ_部門]
      ,[M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示制御使用ﾌﾗｸﾞ_仕入先]
      ,[M_発注ｺﾝﾄﾛｰﾙ].[複数部門発注機能]
      ,[M_発注ｺﾝﾄﾛｰﾙ].[使用日利用区分]
      ,[M_発注ｺﾝﾄﾛｰﾙ].[使用日初期値]
      ,[M_発注ｺﾝﾄﾛｰﾙ].[小分け入力利用区分]
      ,[M_発注ｺﾝﾄﾛｰﾙ].[小数発注区分_項目単位]
      ,[M_発注ｺﾝﾄﾛｰﾙ].[小数発注区分_部門集計単位]
      ,[M_発注ｺﾝﾄﾛｰﾙ].[発注支援区分]
      ,[M_発注ｺﾝﾄﾛｰﾙ].[発注支援方式_発注点発注方式]
      ,[M_発注ｺﾝﾄﾛｰﾙ].[発注支援方式_発注点発注方式_小数以下切上フラグ]
      ,[M_発注ｺﾝﾄﾛｰﾙ].[合計金額表示内容_合算金額]
      ,[M_発注ｺﾝﾄﾛｰﾙ].[合計金額表示内容_発注締済]
      ,[M_発注ｺﾝﾄﾛｰﾙ].[合計金額表示内容_未締]
      ,[M_発注ｺﾝﾄﾛｰﾙ].[ｵｰﾀﾞｰﾌﾞｯｸ設定有無]
      ,[M_発注ｺﾝﾄﾛｰﾙ].[発注入力ﾃﾞｰﾀの締時機]
      ,[M_発注ｺﾝﾄﾛｰﾙ].[発注入力お気に入り機能使用有無]
      ,[M_発注ｺﾝﾄﾛｰﾙ].[発注入力初期表示抽出区分]
      ,[M_企業修正].[食の安心情報ｻｰﾋﾞｽ使用区分]
   FROM [M_発注ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
  INNER JOIN [M_企業修正]
     ON [M_企業修正].[企業CD] = [M_発注ｺﾝﾄﾛｰﾙ].[企業CD]
  WHERE [M_発注ｺﾝﾄﾛｰﾙ].[企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        //１行を[項目名 => 値]形式の１次元配列で読み込む
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [];
        }
    }

    /**
     * 表示項目のデータリスト取得処理
     *
     * @param bool $isTablet         : 端末がタブレットのとき True
     * @param bool $isAddRowInputUse : 小分け入力利用区分が 0 でないとき True
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException 表示項目無しエラー発生時
     */
    public function selectColLabelDataList(bool $isTablet, bool $isAddRowInputUse): array
    {
        //SQL構築 ※「発注当日理論在庫」はPHP発注未対応項目
        $sql = <<<SQL
SELECT [MNT_発注表示項目].[項目ID]
      ,ISNULL(CONVERT(varchar(50),[MNT_特別ﾗﾍﾞﾙ置換].[置換ﾗﾍﾞﾙ]), [MNT_発注表示項目].[表示項目名]) AS 表示項目名
      ,[MNT_発注表示項目].[項目説明divID]
      ,[MNT_発注表示項目].[TBL項目名]
      ,[MNT_発注表示項目].[発注支援区分]
  FROM [MNT_発注表示項目] WITH(NOLOCK)
 INNER JOIN [M_企業別発注表示項目設定] WITH(NOLOCK)
    ON [M_企業別発注表示項目設定].[項目ID] = [MNT_発注表示項目].[項目ID]
   AND [M_企業別発注表示項目設定].[企業CD] = :kigyoCode
  LEFT JOIN [MNT_特別ﾗﾍﾞﾙ置換] WITH(NOLOCK)
    ON [MNT_特別ﾗﾍﾞﾙ置換].[元ﾗﾍﾞﾙ] = [MNT_発注表示項目].[表示項目名]
   AND [MNT_特別ﾗﾍﾞﾙ置換].[企業CD] = [M_企業別発注表示項目設定].[企業CD]
   AND [MNT_特別ﾗﾍﾞﾙ置換].[企業区分] = 3
 WHERE [MNT_発注表示項目].[表示区分] = 1
   AND [MNT_発注表示項目].[発注週間入力区分] = 0
   AND [MNT_発注表示項目].[表示項目名] <> '発注当日理論在庫'
SQL;
        $sql .= ' ORDER BY [M_企業別発注表示項目設定].[表示順] ';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        $colLabelDataList = $stmt->selectArrayData();

        if (!$colLabelDataList) {
            //データが無い場合は標準表示項目データを取得
            $sql = <<<SQL
SELECT [MNT_発注表示項目].[項目ID]
      ,ISNULL(CONVERT(varchar(50),[MNT_特別ﾗﾍﾞﾙ置換].[置換ﾗﾍﾞﾙ]), [MNT_発注表示項目].[表示項目名]) AS 表示項目名
      ,[MNT_発注表示項目].[項目説明divID]
      ,[MNT_発注表示項目].[TBL項目名]
      ,0 AS [発注支援区分]
  FROM [MNT_発注表示項目] WITH(NOLOCK)
  LEFT JOIN [MNT_特別ﾗﾍﾞﾙ置換] WITH(NOLOCK)
    ON [MNT_特別ﾗﾍﾞﾙ置換].[元ﾗﾍﾞﾙ] = [MNT_発注表示項目].[表示項目名]
   AND [MNT_特別ﾗﾍﾞﾙ置換].[企業CD] = :kigyoCode
   AND [MNT_特別ﾗﾍﾞﾙ置換].[企業区分] = 3
 WHERE [MNT_発注表示項目].[表示区分] = 1
   AND [MNT_発注表示項目].[発注週間入力区分] = 0
   AND [MNT_発注表示項目].[標準表示項目区分] <> 0
SQL;
            $sql .= ' ORDER BY [MNT_発注表示項目].[表示順] ';

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

            $colLabelDataList = $stmt->selectArrayData();
        }

        if (!$colLabelDataList) {
            throw new AspitException($this->getMessage(CODE_FOOD_NO_COLUMN_REQUEST_HELP_DESK));
        }

        //列のwidth設定用の値をセット
        foreach ($colLabelDataList as $key => $item) {
            switch ($item['項目ID']) {
                /* width: very-short 中央揃え */
                case DailyShowItemID::HACCHU_UNIT:  //発注単位
                case DailyShowItemID::UNIT: //単位
                    /* tabletのときはvery-very-short */
                    if ($isTablet) {
                        $colLabelDataList[$key] += ['className' => 'table-cell-center very-very-short-width-tablet'];
                    } else {
                        $colLabelDataList[$key] += ['className' => 'table-cell-center very-short-width-pc'];
                    }
                    break;
                case DailyShowItemID::OB_CONFIG:  //OB設定
                case DailyShowItemID::NOUHIN_DATE:  //納品日
                    $colLabelDataList[$key] += ['className' => 'table-cell-center very-short-width-' . ($isTablet ? 'tablet' : 'pc')];
                    break;
                case DailyShowItemID::SUMMARY:  //摘要（jQueryでのセレクト用にclassNameを付与しておく）
                    $colLabelDataList[$key] += ['className' => 'summary-cell table-cell-center very-short-width-' . ($isTablet ? 'tablet' : 'pc')];
                    break;
                /* width: very-short 右揃え */
                case DailyShowItemID::IRISU: //入数
                case DailyShowItemID::TANAOROSHI_NUMBER: //棚卸数
                case DailyShowItemID::HACCHU_POINT: //発注点
                case DailyShowItemID::ZAIKO: //適正在庫
                    $colLabelDataList[$key] += ['className' => 'table-cell-right very-short-width-' . ($isTablet ? 'tablet' : 'pc')];
                    break;
                /* width: short 中央揃え */
                case DailyShowItemID::HACCHU_UNIT_CODE: //発注単位CD
                case DailyShowItemID::PREVIOUS_HACCHU_DATE: //前回発注日
                case DailyShowItemID::UNIT_CODE: //単位CD
                    $colLabelDataList[$key] += ['className' => 'table-cell-center short-width-' . ($isTablet ? 'tablet' : 'pc')];
                    break;
                /* width: short 右揃え */
                case DailyShowItemID::HACCHU_SHIME_FINISHED_AMOUNT:  //発注締済量
                    /* tabletのときはvery-short */
                    if ($isTablet) {
                        $colLabelDataList[$key] += ['className' => 'table-cell-right very-short-width-tablet hacchu-complete-amount'];
                    } else {
                        $colLabelDataList[$key] += ['className' => 'table-cell-right short-width-pc hacchu-complete-amount'];
                    }
                    break;
                case DailyShowItemID::TANKA: //単価
                case DailyShowItemID::HACCHU_TANKA: //発注単価
                case DailyShowItemID::KINGAKU: //金額
                case DailyShowItemID::PREVIOUS_WEEK_AMOUNT: //前週実績
                case DailyShowItemID::PREVIOUS_AMOUNT: //前回実績
                    $colLabelDataList[$key] += ['className' => 'table-cell-right short-width-' . ($isTablet ? 'tablet' : 'pc')];
                    break;
                /* width: short 左揃え */
                case DailyShowItemID::SHOKUZAI_CODE:  //食材CD
                case DailyShowItemID::HAISOU_PATTERN_CODE:  //配送ﾊﾟﾀｰﾝCD
                case DailyShowItemID::SHIIRESAKI_CODE: //仕入先CD
                case DailyShowItemID::DAIBUNRUI_CODE: //大分類CD
                case DailyShowItemID::DAIBUNRUI_NAME: //大分類名
                case DailyShowItemID::CHUBUNRUI_CODE: //中分類CD
                case DailyShowItemID::CHUBUNRUI_NAME: //中分類名
                case DailyShowItemID::HACCHU_METHOD: //発注方法
                    $colLabelDataList[$key] += ['className' => 'table-cell-left short-width-' . ($isTablet ? 'tablet' : 'pc')];
                    break;
                /* width: middle-short 右揃え */
                case DailyShowItemID::HAISOU_PATTERN:  //配送ﾊﾟﾀｰﾝ
                    $colLabelDataList[$key] += ['className' => 'table-cell-left middle-short-width-' . ($isTablet ? 'tablet' : 'pc')];
                    break;
                /* width: middle 右揃え */
                case DailyShowItemID::HACCHU_AMOUNT:  //発注量
                    if (!$isAddRowInputUse) {
                        /* 小分け入力を利用しない場合、ボタン分の幅が必要無い */
                        $colLabelDataList[$key] += ['className' => 'table-cell-right short-width-' . ($isTablet ? 'tablet' : 'pc')];
                    } else {
                        $colLabelDataList[$key] += ['className' => 'table-cell-right middle-width-' . ($isTablet ? 'tablet' : 'pc')];
                    }
                    break;
                case DailyShowItemID::AUTO_CALCULATE_AMOUNT: //自動計算分(発注単位)
                case DailyShowItemID::CONST_AMOUNT: //定量数(発注単位)
                    $colLabelDataList[$key] += ['className' => 'table-cell-right middle-width-' . ($isTablet ? 'tablet' : 'pc')];
                    break;
                /* width: middle 左揃え */
                case DailyShowItemID::SHIIRESAKI_NAME: //仕入先名
                    $colLabelDataList[$key] += ['className' => 'table-cell-left middle-width-' . ($isTablet ? 'tablet' : 'pc')];
                    break;
                case DailyShowItemID::TOTAL_HACCHU_AMOUNT: //合計発注量（jQueryでのセレクト用にclassNameを付与しておく）
                    $colLabelDataList[$key] += ['className' => 'table-cell-right total-hacchu-amount short-width-' . ($isTablet ? 'tablet' : 'pc')];
                    break;
                /* width: long 左揃え */
                case DailyShowItemID::SHOKUZAI_NAME:  //食材名
                    $colLabelDataList[$key] += ['className' => 'table-cell-left long-width-' . ($isTablet ? 'tablet' : 'pc')];
            }
        }

        return $colLabelDataList;
    }

    /**
     * 部門チェック処理
     *
     * @param array $formData
     * @return array $result    array_shiftで先頭のboolを取得したあと、foreachで回しながらkeyとvalueでformDataに入れて使う
     *
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function checkBumon(array $formData): array
    {
        $result = [
            'bool'               => false,
            'bumonCodeExistFlag' => '0',
            'hidBumonCD'         => '0',
            'hidBumonMeisho'     => '',
        ];
        //SQL構築
        $sql = <<<SQL
SELECT [M_部門].[部門CD]
  FROM [M_部門] WITH(NOLOCK)
 WHERE [M_部門].[企業CD] = :kigyoCode
   AND [M_部門].[店舗CD] = :tenpoCode
   AND ISNULL([M_部門].[終了日付], '9999/99/99') >= CONVERT(VARCHAR, GETDATE(), 111)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $formData['hidTenpoCD']);
        $bumonList = $stmt->selectArrayData();

        if ($bumonList) {
            $result['bumonCodeExistFlag'] = '1';
        }
        if ($formData['hidBumonCD'] !== '0' && $result['bumonCodeExistFlag'] === '1' && $formData['hidZenBumonFlag'] === '0') {
            //SQL構築
            $sql = <<<SQL
SELECT [部門名称]
  FROM [M_部門] WITH(NOLOCK)
 WHERE [M_部門].[企業CD] = :kigyoCode
   AND [M_部門].[店舗CD] = :tenpoCode
   AND [M_部門].[部門CD] = :bumonCode
   AND ISNULL([M_部門].[終了日付], '9999/99/99') >= CONVERT(VARCHAR, GETDATE(), 111)
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
            $stmt->bindIntValue('tenpoCode', $formData['hidTenpoCD']);
            $stmt->bindIntValue('bumonCode', $formData['hidBumonCD']);
            try {
                $formData['hidBumonMeisho'] = $stmt->selectFirstData();
            } catch (AspitNoRecordException $e) {
                $result['hidBumonCD'] = '0';
                $result['hidBumonMeisho'] = '';
            }
        }

        $result['bool'] = true;
        return $result;
    }

    /**
     * 科目CDから科目名称を取得する
     *
     * @param string $kamokuCode
     * @return string $kamokuName
     *
     * @throws AspitException DBエラー発生時
     */
    public function getKamokuNameByKamokuCode(string $kamokuCode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT [科目名称]
  FROM [M_科目] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
   AND [科目CD] = :kamokuCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kamokuCode', $kamokuCode);
        return $stmt->selectFirstData();
    }

    /**
     * 科目指定ありの全部門発注 かつ 科目変換マスタにデータが存在する → 発注入力不可とする
     *
     * @param array $formData
     * @return array $result = [
     *               'resultMessage'                : エラーメッセージ
     *               'hacchuCriteriaSettingCommandDisplayFlag' : 発注条件設定ボタン表示有無
     *               'hacchuStatusListCommandDisplayFlag'      : 発注状況一覧ボタン表示有無
     *               ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function checkKamokuHenkanSetting(array $formData): array
    {
        $result = [
            'resultMessage'                           => '',
            'hacchuCriteriaSettingCommandDisplayFlag' => true,
            'hacchuStatusListCommandDisplayFlag'      => true,
        ];

        if ($formData['hidShiteiKamokuCD'] === '0' || $formData['hidZenBumonFlag'] === '0') {
            // 科目指定なし OR 全部門でない → チェックOK
            return $result;
        }

        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_科目変換設定] WITH(NOLOCK)
 WHERE [M_科目変換設定].[企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        if ($stmt->selectExistData()) {
            $result['resultMessage'] = "科目指定されている場合、全部門発注は行えません。\n\n発注条件設定画面で再度条件を選択してください。";
            $result['hacchuCriteriaSettingCommandDisplayFlag'] = true;
            $result['hacchuStatusListCommandDisplayFlag'] = false;
        }

        return $result;
    }

    /**
     * 発注支援機能を使用するかを判断する
     *
     * @param array  $formData
     * @param string $supportKubun  発注支援区分
     * @param string $supportMethod 発注支援方式_発注点発注方式
     * @return string '1' : 使用する  '0' : 使用しない  エラー発生時はエラーメッセージを返却
     *
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function checkHacchuSupportUse(array $formData, string $supportKubun, string $supportMethod): string
    {
        if ($formData['hidZenBumonFlag'] === '1') {
            // 全部門の場合 -> 発注支援機能を使用しない
            return '0';
        }

        if ($supportKubun !== '1' || $supportMethod !== '1') {
            // 発注支援区分, 発注支援方式_発注点発注方式のいずれかが 1 でない -> 発注支援機能を使用しない
            return '0';
        }

        //SQL構築
        $sql = <<<SQL
SELECT [自動発注区分]
  FROM [M_店舗] WITH(NOLOCK)
 WHERE [M_店舗].[企業CD] = :kigyoCode
   AND [M_店舗].[店舗CD] = :tenpoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $formData['hidTenpoCD']);
        try {
            if ($stmt->selectFirstData() === '0') {
                return '0';
            } else {
                return '1';
            }
        } catch (AspitNoRecordException $e) {
            return $this->getMessage(CODE_DB_ERROR);
        }
    }

    /**
     * アスピットメニュー選択のデータより、発注状況一覧・発注条件設定ボタンの表示可非を判断する
     *
     * @param array $formData
     * @return array $result = [
     *               'hacchuCriteriaSettingCommandDisplayFlag' : 発注条件設定ボタン表示可否フラグ
     *               'hacchuStatusListCommandDisplayFlag'      : 発注状況一覧ボタン表示可否フラグ
     *               ]
     *
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function getNotUsedPGMenu(array $formData): array
    {
        $result = [
            'hacchuCriteriaSettingCommandDisplayFlag' => $formData['hacchuCriteriaSettingCommandDisplayFlag'],
            'hacchuStatusListCommandDisplayFlag'      => $formData['hacchuStatusListCommandDisplayFlag'],
        ];

        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_未使用PGﾒﾆｭｰ] WITH(NOLOCK)
 WHERE [M_未使用PGﾒﾆｭｰ].[企業CD] = :kigyoCode
   AND [M_未使用PGﾒﾆｭｰ].[ﾕｰｻﾞID] = :userId
   AND [M_未使用PGﾒﾆｭｰ].[LinkURL] = '../th_order/thf01p/default.asp'
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        if ($stmt->selectExistData()) {
            $result['hacchuCriteriaSettingCommandDisplayFlag'] = false;
        }

        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_未使用PGﾒﾆｭｰ] WITH(NOLOCK)
 WHERE [M_未使用PGﾒﾆｭｰ].[企業CD] = :kigyoCode
   AND [M_未使用PGﾒﾆｭｰ].[ﾕｰｻﾞID] = :userId
   AND [M_未使用PGﾒﾆｭｰ].[LinkURL] = '../th_order/thf10p/default.asp'
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        if ($stmt->selectExistData()) {
            $result['hacchuStatusListCommandDisplayFlag'] = false;
        }

        return $result;
    }

    /**
     * 表示順マスタデータのリスト取得処理。
     *
     * @return array 表示順マスタデータの[表示順CD => 表示順名称]形式のリスト
     * @throws AspitNoRecordException 取得データなしの場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSortOrderList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [表示順CD]
,[表示順名称]
,[表示順SQL]
 FROM [MNT_発注入力表示順] WITH(NOLOCK)
 WHERE [企業CD] IN (0, :kigyoCode)
 ORDER BY
 [企業CD] DESC
,[表示順CD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        //key-value取得
        $list = $stmt->selectArrayData();
        if ($list) {
            //整形
            $result = [];
            foreach ($list as $item) {
                $result += [$item['表示順CD'] => [
                    '表示順名称'  => $item['表示順名称'],
                    '表示順SQL' => $item['表示順SQL'],
                ]];
            }
            return $result;
        } else {
            throw new AspitNoRecordException();
        }
    }

    /**
     * 発注棚卸差異日数の取得処理。
     *
     * @param array $formData
     * @return array $result = [
     *                              'tanaoroshiDate' => 最終棚卸日,
     *                              'dayCount_Master' => マスタ設定値,
     *                              'dayCount_Fact' => 実際の差異日数,
     *                              ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function getHacchuTanaoroshiDifference($formData): array
    {
        //初期化
        $result = [
            'tanaoroshiDate'  => '',
            'dayCount_Master' => '0',
            'dayCount_Fact'   => '0',
        ];
        //SQL構築（棚卸日を取得）
        $sql = <<<SQL
SELECT MAX([年月日]) AS [最終棚卸日]
  FROM [G_棚卸F] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
   AND [店舗CD] = :tenpoCode
   AND [部門CD] = :bumonCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $formData['hidTenpoCD']);
        $stmt->bindIntValue('bumonCode', $formData['hidBumonCD']);
        //単一項目取得
        try {
            $tempDate = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            $tempDate = '';
        }
        if ($tempDate === '') {
            return $result;
        } else {
            $result['tanaoroshiDate'] = date_create_immutable($tempDate)->format('Y/m/d');
        }
        //SQL構築（マスタの設定値を取得）
        $sql = <<<SQL
SELECT [差異日数]
  FROM [M_発注棚卸差異日数] WITH(NOLOCK)
 WHERE [M_発注棚卸差異日数].[企業CD] = :kigyoCode
   AND [M_発注棚卸差異日数].[店舗CD] = :tenpoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $formData['hidTenpoCD']);
        //単一項目取得
        try {
            $result['dayCount_Master'] = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            $result['dayCount_Master'] = '0';
        }
        //実際の差異日数を求める
        $date1 = date_create($formData['hidHatchuSoteibi']);
        $date2 = date_create($result['tanaoroshiDate']);
        $result['dayCount_Fact'] = date_diff($date1, $date2)->days;

        return $result;
    }

    /**
     * 発注点数量パターンリストの取得処理。
     *
     * @param string|int $tenpoCode 店舗CD
     * @return array $result = [
     *                              [発注点数量ﾊﾟﾀｰﾝCD] => [発注点数量ﾊﾟﾀｰﾝ名称],
     *                              settingKubun => （店舗設定, 業態設定, 設定無し）
     *                              ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function getHacchuAmountPatternDataList($tenpoCode): array
    {
        //初期化
        $result = [
            'settingKubun' => '0',
            'dataList'     => [0 => '支援機能を使わない'],
        ];
        //SQL構築（店舗設定の取得）
        $sql = <<<SQL
SELECT [発注点数量ﾊﾟﾀｰﾝCD]
      ,[発注点数量ﾊﾟﾀｰﾝ名称]
  FROM [M_発注点数量ﾊﾟﾀｰﾝ] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode_1
   AND EXISTS (
       SELECT * FROM [M_食材管理設定] WITH(NOLOCK)
        WHERE [企業CD] = :kigyoCode_2
          AND [業態CD] = 0
          AND [店舗CD] = :tenpoCode
          AND [発注点数量ﾊﾟﾀｰﾝCD] = [M_発注点数量ﾊﾟﾀｰﾝ].[発注点数量ﾊﾟﾀｰﾝCD]
   )
 ORDER BY [発注点数量ﾊﾟﾀｰﾝCD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        //SQL実行
        $temp = $stmt->selectKeyValueData();

        if ($temp) {
            $result['settingKubun'] = '2';  //店舗設定を使用
            $result['dataList'] += $temp;
        } else {
            //SQL構築（業態設定の取得）
            $sql = <<<SQL
SELECT [発注点数量ﾊﾟﾀｰﾝCD]
      ,[発注点数量ﾊﾟﾀｰﾝ名称]
  FROM [M_発注点数量ﾊﾟﾀｰﾝ] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode_1
   AND EXISTS (
       SELECT * FROM [M_食材管理設定] WITH(NOLOCK)
        WHERE [企業CD] = :kigyoCode_2
          AND [業態CD] = (
                         SELECT [業態CD]
                           FROM [M_店舗] WITH(NOLOCK)
                          WHERE [企業CD] = :kigyoCode_3
                            AND [店舗CD] = :tenpoCode
                         )
          AND [店舗CD] = 0
          AND [発注点数量ﾊﾟﾀｰﾝCD] = [M_発注点数量ﾊﾟﾀｰﾝ].[発注点数量ﾊﾟﾀｰﾝCD]
   )
 ORDER BY [発注点数量ﾊﾟﾀｰﾝCD]
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
            $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
            $stmt->bindIntValue('kigyoCode_3', $this->getAspitSession()->workComCode());
            $stmt->bindIntValue('tenpoCode', $tenpoCode);
            //単一項目取得
            $temp = $stmt->selectKeyValueData();

            if ($temp) {
                $result['settingKubun'] = '1';  //業態設定を使用
                $result['dataList'] += $temp;
            }
        }
        return $result;
    }

    /**
     * 摘要名称データ取得
     *
     * @param array $meisaiFormData
     * @return array $result = [ 摘要CD, 摘要名称, 摘要文言 ]
     * @throws AspitDatabaseException   DBエラー時
     */
    public function selectSummaryNameData(array $meisaiFormData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [M_摘要名称].[摘要CD]
      ,[M_摘要名称].[摘要名称]
      ,[M_摘要名称].[摘要文言]
  FROM [M_摘要名称] WITH(NOLOCK)
 WHERE [M_摘要名称].[企業CD] = :kigyoCode
   AND [M_摘要名称].[仕入先CD] = :shiiresakiCode
 UNION ALL
SELECT 0
      ,N'選択無し'
      ,''
 ORDER BY [摘要CD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shiiresakiCode', $meisaiFormData['shiiresakiCode']);

        return $stmt->selectArrayData();
    }

    /**
     * ワークの摘要データを取得
     *
     * @param array $meisaiFormData
     * @return array $result = [ 摘要CD, 摘要文言, 部門CD, 部門名称, 納品日 ]
     * @throws AspitDatabaseException   DBエラー時
     */
    public function selectWorkSummaryData(array $meisaiFormData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [WH_発注入力更新2018_実績].[摘要CD]
      ,[WH_発注入力更新2018_実績].[摘要文言]
      ,[WH_発注入力更新2018_実績].[部門CD]
      ,[M_部門].[部門名称]
      ,[WH_発注入力更新2018_実績].[納品日]
      ,[WH_発注入力更新2018_実績].[使用日]
  FROM [WH_発注入力更新2018_実績] WITH(NOLOCK)
  LEFT JOIN [M_部門] WITH(NOLOCK)
    ON [M_部門].[企業CD] = [WH_発注入力更新2018_実績].[企業CD]
   AND [M_部門].[店舗CD] = [WH_発注入力更新2018_実績].[店舗CD]
   AND [M_部門].[部門CD] = [WH_発注入力更新2018_実績].[部門CD]
 WHERE [WH_発注入力更新2018_実績].[AspitID] = :aspitId_1
   AND [WH_発注入力更新2018_実績].[作成日時] = :createDateTime_1
   AND [WH_発注入力更新2018_実績].[企業CD] = :kigyoCode_1
   AND [WH_発注入力更新2018_実績].[店舗CD] = :tenpoCode_1
   AND [WH_発注入力更新2018_実績].[企業食材CD] = :shokuzaiCode_1
   AND [WH_発注入力更新2018_実績].[仕入先CD] = :shiiresakiCode_1
   AND [WH_発注入力更新2018_実績].[配送部門CD] = :haisouBumonCode_1
   AND [WH_発注入力更新2018_実績].[納品日] = :nouhinDate_1
   AND [WH_発注入力更新2018_実績].[使用日] = :useDate_1
   AND [WH_発注入力更新2018_実績].[配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode_1
SQL;
        if ($meisaiFormData['hidZenBumonFlag'] === '0') {
            $sql .= ' AND [WH_発注入力更新2018_実績].[部門CD] = :bumonCode_1 ';
        }
        $sql .= ' UNION ';
        $sql .= <<<PARTS
SELECT DISTINCT
       [WH_発注入力更新2018_小分け追加行].[摘要CD]
      ,[WH_発注入力更新2018_小分け追加行].[摘要文言]
      ,[WH_発注入力更新2018_小分け追加行].[部門CD]
      ,[M_部門].[部門名称]
      ,[WH_発注入力更新2018_小分け追加行].[納品日]
      ,[WH_発注入力更新2018_小分け追加行].[使用日]
  FROM [WH_発注入力更新2018_小分け追加行] WITH(NOLOCK)
  LEFT JOIN [M_部門] WITH(NOLOCK)
    ON [M_部門].[企業CD] = [WH_発注入力更新2018_小分け追加行].[企業CD]
   AND [M_部門].[店舗CD] = [WH_発注入力更新2018_小分け追加行].[店舗CD]
   AND [M_部門].[部門CD] = [WH_発注入力更新2018_小分け追加行].[部門CD]
 WHERE [WH_発注入力更新2018_小分け追加行].[AspitID] = :aspitId_2
   AND [WH_発注入力更新2018_小分け追加行].[作成日時] = :createDateTime_2
   AND [WH_発注入力更新2018_小分け追加行].[企業CD] = :kigyoCode_2
   AND [WH_発注入力更新2018_小分け追加行].[店舗CD] = :tenpoCode_2
   AND [WH_発注入力更新2018_小分け追加行].[企業食材CD] = :shokuzaiCode_2
   AND [WH_発注入力更新2018_小分け追加行].[仕入先CD] = :shiiresakiCode_2
   AND [WH_発注入力更新2018_小分け追加行].[配送部門CD] = :haisouBumonCode_2
   AND [WH_発注入力更新2018_小分け追加行].[納品日] = :nouhinDate_2
   AND [WH_発注入力更新2018_小分け追加行].[使用日] = :useDate_2
   AND [WH_発注入力更新2018_小分け追加行].[配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode_2
PARTS;

        if ($meisaiFormData['hidZenBumonFlag'] === '0') {
            $sql .= ' AND [WH_発注入力更新2018_小分け追加行].[部門CD] = :bumonCode_2 ';
        }
        $sql .= ' ORDER BY [納品日], [部門CD] ';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $meisaiFormData['createDateTime']);
        $stmt->bindStrValue('createDateTime_2', $meisaiFormData['createDateTime']);
        $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode_1', $meisaiFormData['tenpoCode']);
        $stmt->bindIntValue('tenpoCode_2', $meisaiFormData['tenpoCode']);
        $stmt->bindStrValue('shokuzaiCode_1', $meisaiFormData['shokuzaiCode']);
        $stmt->bindStrValue('shokuzaiCode_2', $meisaiFormData['shokuzaiCode']);
        $stmt->bindIntValue('shiiresakiCode_1', $meisaiFormData['shiiresakiCode']);
        $stmt->bindIntValue('shiiresakiCode_2', $meisaiFormData['shiiresakiCode']);
        $stmt->bindIntValue('haisouBumonCode_1', $meisaiFormData['haisouBumonCode']);
        $stmt->bindIntValue('haisouBumonCode_2', $meisaiFormData['haisouBumonCode']);
        $stmt->bindStrValue('nouhinDate_1', $meisaiFormData['nouhinDate']);
        $stmt->bindStrValue('nouhinDate_2', $meisaiFormData['nouhinDate']);
        $stmt->bindStrValue('useDate_1', $meisaiFormData['useDate']);
        $stmt->bindStrValue('useDate_2', $meisaiFormData['useDate']);
        $stmt->bindIntValue('haisouPatternCode_1', $meisaiFormData['haisouPatternCode']);
        $stmt->bindIntValue('haisouPatternCode_2', $meisaiFormData['haisouPatternCode']);
        if ($meisaiFormData['hidZenBumonFlag'] === '0') {
            $stmt->bindIntValue('bumonCode_1', $meisaiFormData['bumonCode']);
            $stmt->bindIntValue('bumonCode_2', $meisaiFormData['bumonCode']);
        }

        return $stmt->selectArrayData();
    }

    /**
     * 摘要情報をワークに反映
     *
     * @param array  $shokuzaiFormData
     * @param string $key 摘要入力テーブルの該当行ID
     * @return bool  摘要CD <> 0 OR 摘要文言 <> '' で更新したとき TRUE
     * @throws AspitDatabaseException   DBエラー時
     */
    public function updateSummary(array $shokuzaiFormData, string $key): bool
    {
        //SQL構築（実績）
        $sql = <<<SQL
UPDATE [WH_発注入力更新2018_実績]
   SET [摘要CD] = :summaryCode
      ,[摘要文言] = :summaryMessage
      ,[摘要更新ﾌﾗｸﾞ] = 1
 WHERE [AspitID] = :aspitId
   AND [作成日時] = :createDateTime
   AND [企業CD] = :kigyoCode
   AND [店舗CD] = :tenpoCode
   AND [部門CD] = :bumonCode
   AND [納品日] = :nouhinDate
   AND [企業食材CD] = :shokuzaiCode
   AND [仕入先CD] = :shiiresakiCode
   AND [配送部門CD] = :haisouBumonCode
   AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
SQL;
        if ($shokuzaiFormData['useDateUseKubun'] !== '0') {
            $sql .= ' AND [使用日] = :useDate ';
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('summaryCode', $shokuzaiFormData['summaryCode_' . $key]);
        $stmt->bindStrValue('summaryMessage', $shokuzaiFormData['summaryMessage_' . $key]);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $shokuzaiFormData['createDateTime']);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $shokuzaiFormData['tenpoCode']);
        $stmt->bindIntValue('bumonCode', $shokuzaiFormData['bumonCode_' . $key]);
        $stmt->bindStrValue('nouhinDate', $shokuzaiFormData['nouhinDate_' . $key]);
        $stmt->bindStrValue('shokuzaiCode', $shokuzaiFormData['shokuzaiCode']);
        $stmt->bindIntValue('shiiresakiCode', $shokuzaiFormData['shiiresakiCode']);
        $stmt->bindIntValue('haisouBumonCode', $shokuzaiFormData['haisouBumonCode']);
        $stmt->bindIntValue('haisouPatternCode', $shokuzaiFormData['haisouPatternCode']);
        if ($shokuzaiFormData['useDateUseKubun'] !== '0') {
            $stmt->bindStrValue('useDate', $shokuzaiFormData['useDate_' . $key]);
        }
        $stmt->executeSql();

        //SQL構築（小分け追加行）
        $sql = <<<SQL
UPDATE [WH_発注入力更新2018_小分け追加行]
   SET [摘要CD] = :summaryCode
      ,[摘要文言] = :summaryMessage
      ,[摘要更新ﾌﾗｸﾞ] = 1
 WHERE [AspitID] = :aspitId
   AND [作成日時] = :createDateTime
   AND [企業CD] = :kigyoCode
   AND [店舗CD] = :tenpoCode
   AND [部門CD] = :bumonCode
   AND [納品日] = :nouhinDate
   AND [企業食材CD] = :shokuzaiCode
   AND [仕入先CD] = :shiiresakiCode
   AND [配送部門CD] = :haisouBumonCode
   AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
SQL;
        if ($shokuzaiFormData['useDateUseKubun'] !== '0') {
            $sql .= ' AND [使用日] = :useDate ';
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('summaryCode', $shokuzaiFormData['summaryCode_' . $key]);
        $stmt->bindStrValue('summaryMessage', $shokuzaiFormData['summaryMessage_' . $key]);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $shokuzaiFormData['createDateTime']);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $shokuzaiFormData['tenpoCode']);
        $stmt->bindIntValue('bumonCode', $shokuzaiFormData['bumonCode_' . $key]);
        $stmt->bindStrValue('nouhinDate', $shokuzaiFormData['nouhinDate_' . $key]);
        $stmt->bindStrValue('shokuzaiCode', $shokuzaiFormData['shokuzaiCode']);
        $stmt->bindIntValue('shiiresakiCode', $shokuzaiFormData['shiiresakiCode']);
        $stmt->bindIntValue('haisouBumonCode', $shokuzaiFormData['haisouBumonCode']);
        $stmt->bindIntValue('haisouPatternCode', $shokuzaiFormData['haisouPatternCode']);
        if ($shokuzaiFormData['useDateUseKubun'] !== '0') {
            $stmt->bindStrValue('useDate', $shokuzaiFormData['useDate_' . $key]);
        }
        $stmt->executeSql();

        return $shokuzaiFormData['summaryCode_' . $key] !== '0' || $shokuzaiFormData['summaryMessage_' . $key] !== '';
    }

    /**
     * 抽出最大件数を取得
     *
     * @return int 抽出最大件数
     */
    public function selectShokuzaiLimit(): int
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1
 [発注入力表示件数]
 FROM [M_発注表示件数] WITH(NOLOCK)
 WHERE [企業CD] IN (0, :kigyoCode)
 ORDER BY
 [企業CD] DESC
SQL;
        try {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
            //単一項目取得
            return (int)$stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return 10000;
        } catch (AspitDatabaseException $e) {
            return 10000;
        }
    }

    /**
     * 部門-発注分類の存在チェック
     *
     * @param array $formData
     * @return bool 部門-発注分類の存在有無
     *
     * @throws AspitDatabaseException DBエラー時
     */
    public function checkExistsBumonHacchuBunrui(array $formData): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_部門発注分類選択] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
   AND [店舗CD] = :tenpoCode
   AND [部門CD] = :bumonCode
   AND [発注分類CD] = :hacchuBunruiCode
   AND [業店判断ﾌﾗｸﾞ] = :tenpoGyotaiKubun
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $formData['tenpoCode']);
        $stmt->bindIntValue('bumonCode', $formData['bumonCode']);
        $stmt->bindIntValue('hacchuBunruiCode', $formData['hacchuBunruiCode']);
        // 業店判断ﾌﾗｸﾞ テーブル定義上：業態発注分類→0、店舗発注分類→1 のため、値を反転
        $stmt->bindIntValue('tenpoGyotaiKubun', $formData['tenGyoKubunOfHacchuBunrui'] === '0' ? '1' : '0');

        return $stmt->selectExistData();
    }

    /**
     * 全部門表示用の情報を取得
     *
     * @param array $formData
     * @param bool  $isTabletAndZenBumon 端末がタブレット かつ 全部門 のとき True
     * @return array 全部門表示用のデータリスト
     *
     * @throws AspitDatabaseException DBエラー時
     */
    public function selectZenBumonDataList(array $formData, bool $isTabletAndZenBumon): array
    {
        //部門名称の取得
        $sql = <<<SQL
SELECT [部門CD]
      ,[部門名称]
  FROM [M_部門] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
   AND [店舗CD] = :tenpoCode
   AND ISNULL([終了日付], '9999/99/99') >= CONVERT(VARCHAR, GETDATE(), 111)
SQL;
        if ($formData['hidZenBumonFlag'] === '0') {
            $sql .= ' AND [部門CD] = :bumonCode ';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $formData['tenpoCode']);
        if ($formData['hidZenBumonFlag'] === '0') {
            $stmt->bindIntValue('bumonCode', $formData['bumonCode']);
        }

        $bumonDataList = $stmt->selectArrayData();
        if (!$bumonDataList) {
            $bumonDataList = [
                0 => [
                    '部門CD' => '0',
                    '部門名称' => '',
                ],
            ];
        }

        //タブレット 全部門（5部門表示）の場合、部門名を半角最大18文字表示とする（タブレット横向きで改行を無くすため）
        //TODO: PHP版でも必要？
        if ($isTabletAndZenBumon && count($bumonDataList) === 5) {
            foreach ($bumonDataList as $key => $item) {
                //Shift-JISに変換 -> 半角1byte 全角2byteとして18byte分切り取り -> UTF-8に戻す
                $bumonDataList[$key]['部門名称'] = mb_convert_encoding(substr(mb_convert_encoding($item['部門名称'], 'sjis', 'utf8'), 0, 18), 'utf8', 'sjis');
            }
        }

        return $bumonDataList;
    }

    /**
     * 摘要管理マスタ情報を取得する
     *
     * @return bool [M_摘要管理].[摘要区分]を参照し、摘要使用不可の場合 False, それ以外は True
     *
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function checkSummaryKubun(): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT [摘要区分]
  FROM [M_摘要管理] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
   AND ISNULL([摘要区分], 0) <> 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->logonComCode());

        return $stmt->selectExistData();
    }

    /**
     * [WH_発注入力_入力更新]に対する検索条件を使用したワークデータ作成処理。
     *
     * @param string $createDateTime   [WH_発注入力_入力更新2018].[作成日時]
     * @param array  $formData         明細フォームデータ
     * @param array  $zenBumonDataList 全部門のデータリスト
     * @param array  $colLabelDataList 表示項目リスト
     * @return int 結果コード（正常時：CODE_SUCCESSFUL、食材無し：CODE_NO_RECORD、食材多すぎ：CODE_SEARCHED_RECORD_LIMIT_OVER）
     * @throws AspitDatabaseException        DBエラー発生時
     */
    public function insertWorkBySearchCriteria(string $createDateTime, array $formData, array $zenBumonDataList, array $colLabelDataList): int
    {
        //・表示対象となる食材データの抽出
        $formData['isAllBumon'] = $formData['hidZenBumonFlag'];
        $shokuzaiCriteria = new ShokuzaiCriteria($formData);
        $shokuzaiCriteria->setBaseDate($formData['hacchuSouteiDate']);
        $idList = [];
        foreach ($colLabelDataList as $key => $item) {
            $idList += [$key => ['項目ID' => $item['項目ID']]];
        }
        try {
            $shokuzaiDataList = $this->selectShokuzaiDataList($shokuzaiCriteria, $idList);
        } catch (AspitNoRecordException $e) {
            return CODE_NO_RECORD;
        } catch (AspitRecordLimitOverException $e) {
            return CODE_SEARCHED_RECORD_LIMIT_OVER;
        }

        //配送パターンを取得
        $useWorkOfThf100 = $formData['hidSenimoto'] === 'THF100_Input';
        $shiiresakiPatternList = [];
        $deliveryBumonPatternList = [];
        if ($formData['shiiresakiCode'] !== '0') {
            $deliveryPatternCriteriaForShiiresaki = $this->getDeliveryPatternCriteriaForShiiresaki($formData);
            $shiiresakiPatternList = $this->selectDeliveryPatternList($deliveryPatternCriteriaForShiiresaki, $useWorkOfThf100, $formData['createDateTime_THF100'], $formData['aspSessionID']);
        }
        if ($formData['deliveryBumonCode'] !== '0') {
            $deliveryPatternCriteriaForDeliveryBumon = $this->getDeliveryPatternCriteriaForDeliveryBumon($formData);
            $deliveryBumonPatternList = $this->selectDeliveryPatternList($deliveryPatternCriteriaForDeliveryBumon, $useWorkOfThf100, $formData['createDateTime_THF100'], $formData['aspSessionID']);
        }
        if ($formData['shiiresakiCode'] === '0' && $formData['deliveryBumonCode'] === '0') {
            $deliveryPatternCriteriaForShiiresaki = $this->getDeliveryPatternCriteriaForShiiresaki($formData);
            $shiiresakiPatternList = $this->selectDeliveryPatternList($deliveryPatternCriteriaForShiiresaki, $useWorkOfThf100, $formData['createDateTime_THF100'], $formData['aspSessionID']);
            $deliveryPatternCriteriaForDeliveryBumon = $this->getDeliveryPatternCriteriaForDeliveryBumon($formData);
            $deliveryBumonPatternList = $this->selectDeliveryPatternList($deliveryPatternCriteriaForDeliveryBumon, $useWorkOfThf100, $formData['createDateTime_THF100'], $formData['aspSessionID']);
        }
        $deliveryPatternList = array_merge($shiiresakiPatternList, $deliveryBumonPatternList);

        //配送可能な配送パターンに絞り込む
        if (true) {
            //通常発注の場合
            $deliveryPatternList = $this->setDeliveryPatternList($formData, $deliveryPatternList);
        } else {
            //即受追加発注の場合【Rev 18.5.15 : 即受追加は対応しない】
            return CODE_NO_RECORD;
        }
        //配送可能な配送パターンが無い場合は検索データ無し
        if (!$deliveryPatternList) {
            return CODE_NO_RECORD;
        }

        //ワークテーブルの事前削除
        $this->deleteWorkTable($createDateTime);
        //ワークテーブルの登録（最大表示件数チェック）
        $this->insertWorkTable($formData, $shokuzaiDataList, $deliveryPatternList, $zenBumonDataList, $createDateTime);

        return CODE_SUCCESSFUL;
    }

    /**
     * 配送パターン検索条件オブジェクトの生成
     *
     * @param array $formData
     * @return DeliveryPatternCriteria
     */
    private function getDeliveryPatternCriteriaForShiiresaki(array $formData): DeliveryPatternCriteria
    {
        $deliveryPatternCriteria = new DeliveryPatternCriteria();
        $deliveryPatternCriteria->setDeliveryType(DeliveryType::SHIIRESAKI);
        $deliveryPatternCriteria->setTenpoCode($formData['tenpoCode'] === '0' ? '' : $formData['tenpoCode']);
        $deliveryPatternCriteria->setHacchuDate($formData['hacchuSouteiDate']);
        $deliveryPatternCriteria->setDeliveryPatternCode($formData['deliveryPatternCode'] === '0' ? '' : $formData['deliveryPatternCode']);
        $deliveryPatternCriteria->setShiiresakiCode($formData['shiiresakiCode'] === '0' ? '' : $formData['shiiresakiCode']);
        $deliveryPatternCriteria->setDeliveryBumonCode($formData['deliveryBumonCode'] === '0' ? '' : $formData['deliveryBumonCode']);

        return $deliveryPatternCriteria;
    }

    /**
     * 配送パターン検索条件オブジェクトの生成
     *
     * @param array $formData
     * @return DeliveryPatternCriteria
     */
    private function getDeliveryPatternCriteriaForDeliveryBumon(array $formData): DeliveryPatternCriteria
    {
        $deliveryPatternCriteria = new DeliveryPatternCriteria();
        $deliveryPatternCriteria->setDeliveryType(DeliveryType::DELIVERY_BUMON);
        $deliveryPatternCriteria->setTenpoCode($formData['tenpoCode'] === '0' ? '' : $formData['tenpoCode']);
        $deliveryPatternCriteria->setHacchuDate($formData['hacchuSouteiDate']);
        $deliveryPatternCriteria->setDeliveryPatternCode($formData['deliveryPatternCode'] === '0' ? '' : $formData['deliveryPatternCode']);
        $deliveryPatternCriteria->setShiiresakiCode($formData['shiiresakiCode'] === '0' ? '' : $formData['shiiresakiCode']);
        $deliveryPatternCriteria->setDeliveryBumonCode($formData['deliveryBumonCode'] === '0' ? '' : $formData['deliveryBumonCode']);

        return $deliveryPatternCriteria;
    }

    /**
     * 配送パターンをチェックし、配送可能な配送パターンリストを生成する
     *
     * @param array $formData
     * @param array $deliveryPatternList 配送パターンリスト
     * @return array $deliveryPatternList_OK 配送可能な配送パターンリスト
     * @throws AspitDatabaseException  DBエラー時
     */
    private function setDeliveryPatternList(array $formData, array $deliveryPatternList): array
    {
        $dayLoop = 0;
        $requireCheckMostRecently = $formData['hidSenimoto'] === 'THF100_Input';
        $deliveryPatternList_OK = [];
        switch ($formData['hidSenimoto']) {
            case 'THF100_Circle':
                $dayLoopMax = 0;
                $nouhinDateCheckStart = $formData['hidNohimbi'];
                break;
            case 'THF100_Input':
                $dayLoopMax = 6;
                $nouhinDateCheckStart = $formData['hacchuSouteiDate'];
                break;
            default:
                $dayLoopMax = 27;
                $nouhinDateCheckStart = $formData['hacchuSouteiDate'];
        }
        //配送パターン単位でループ
        foreach ($deliveryPatternList as $key => $deliveryPattern) {
            //チェック用納品日を1日ずつ加算しながらループ
            while ($dayLoop <= $dayLoopMax) {
                //日付の更新
                $nouhinDateCheck = date_create_immutable($nouhinDateCheckStart)->modify('+' . $dayLoop . ' day')->format('Y/m/d');
                $deliveryPossibleData = $this->selectDeliveryPossibleData($deliveryPattern, $formData['hacchuSouteiDate'],
                    $nouhinDateCheck, $requireCheckMostRecently, $formData['createDateTime_THF100'], $formData['aspSessionID']);
                if ($deliveryPossibleData->isOk()) {
                    array_push($deliveryPatternList_OK, $deliveryPossibleData);
                    if ($formData['hidSenimoto'] !== 'THF100_Input') {
                        //発注状況一覧の発注入力ボタンから遷移でなければ、配送可能パターンを見つけた時点でループを抜ける
                        break;
                    }
                }
                $dayLoop++;
            }
            $dayLoop = 0;
        }
        return $deliveryPatternList_OK;
    }

    /**
     * ワークテーブル事前削除
     *
     * @param string $createDateTime
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WH_発注入力更新2018]
 WHERE [dbo].[WH_発注入力更新2018].[作成日時] = :createDateTime
   AND [dbo].[WH_発注入力更新2018].[AspitID] = :aspitID
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();

        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WH_発注入力更新2018_実績]
 WHERE [dbo].[WH_発注入力更新2018_実績].[作成日時] = :createDateTime
   AND [dbo].[WH_発注入力更新2018_実績].[AspitID] = :aspitID
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();

        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WH_発注入力更新2018_小分け追加行]
 WHERE [dbo].[WH_発注入力更新2018_小分け追加行].[作成日時] = :createDateTime
   AND [dbo].[WH_発注入力更新2018_小分け追加行].[AspitID] = :aspitID
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * ワークテーブル登録
     *
     * @param array  $formData
     * @param array  $shokuzaiDataList    食材データのリスト
     * @param array  $deliveryPatternList 配送可能な配送パターンのリスト
     * @param array  $zenBumonDataList    全部門のデータリスト
     * @param string $createDateTime      作成日時
     * @throws AspitDatabaseException        DBエラー発生時
     */
    public function insertWorkTable(array $formData, array $shokuzaiDataList, array $deliveryPatternList, array $zenBumonDataList, string $createDateTime)
    {
        $NUM_OF_PARAMS = 37;    //1件あたりのパラメータの個数（1回のSQL発行で2100個を超えるとNG）
        $tempTanka = 0;
        $paramList = [];

        /* ／‾‾‾‾‾‾‾‾‾‾[ 配送パターンごとのループ ]‾‾‾‾‾‾‾‾‾‾＼ */
        foreach ($deliveryPatternList as $deliveryPossibleData) {
            /* ／‾‾‾‾‾‾‾‾‾‾[ 食材データごとのループ ]‾‾‾‾‾‾‾‾‾‾＼ */
            foreach ($shokuzaiDataList as $shokuzaiKey => $shokuzaiData) {
                /** @var DeliveryPossibleData $deliveryPossibleData */
                $deliveryPattern = $deliveryPossibleData->getDeliveryPatternData();

                /* 配送情報が一致するかチェック
                 * 仕入先   -> 仕入先CD, 配送パターンCD が一致 かつ 食材データに配送部門が指定されていない
                 * 配送部門 -> 配送部門CD, 本部配送パターンCD が一致 */
                if (($deliveryPattern->getDeliveryType() === DeliveryType::SHIIRESAKI &&
                        $deliveryPattern->getShiiresakiCode() === $shokuzaiData['仕入先CD'] &&
                        $deliveryPattern->getDeliveryPatternCode() === $shokuzaiData['配送ﾊﾟﾀｰﾝCD']) &&
                    $shokuzaiData['配送部門CD'] === '0' ||
                    ($deliveryPattern->getDeliveryType() === DeliveryType::DELIVERY_BUMON &&
                        $deliveryPattern->getDeliveryBumonCode() === $shokuzaiData['配送部門CD'] &&
                        $deliveryPattern->getDeliveryPatternCode() === $shokuzaiData['配送ﾊﾟﾀｰﾝCD'])) {
                    //配送パターンの納品日が食材データの開始日、終了日内であるかチェック
                    if ($shokuzaiData['開始日'] <= $deliveryPossibleData->getNouhinDate() &&
                        $deliveryPossibleData->getNouhinDate() < $shokuzaiData['終了日']) {
                        //単価を計算
                        switch ($shokuzaiData['半製品区分']) {
                            case 0: //食材
                                if ($shokuzaiData['配送部門CD'] === '0') {
                                    //仕入先
                                    if ($shokuzaiData['店舗単価適用ﾌﾗｸﾞ'] === '1') {
                                        $tempTanka = $shokuzaiData['店舗売価'];
                                    } else {
                                        $tempTanka = $shokuzaiData['本部売価'];
                                    }
                                } else {
                                    //配送部門
                                    if ($deliveryPossibleData->getNouhinDate() < $shokuzaiData['新振替単価開始日']) {
                                        $transferKubun = '振替単価適用区分';
                                        $transferTanka = '振替単価';
                                    } else {
                                        $transferKubun = '新振替単価適用区分';
                                        $transferTanka = '新振替単価';
                                    }
                                    switch ($shokuzaiData[$transferKubun]) {
                                        case 0: //UP率
                                            if ($shokuzaiData['店舗単価適用ﾌﾗｸﾞ'] === '1') {
                                                $tempTanka = $shokuzaiData['店舗売価'];
                                            } else {
                                                $tempTanka = $shokuzaiData['本部売価'];
                                            }
                                            $tempTanka = $tempTanka * (1 + $shokuzaiData[$transferTanka] * 0.01);
                                            break;
                                        case 1: //UP金額
                                            if ($shokuzaiData['店舗単価適用ﾌﾗｸﾞ'] === '1') {
                                                $tempTanka = $shokuzaiData['店舗売価'];
                                            } else {
                                                $tempTanka = $shokuzaiData['本部売価'];
                                            }
                                            $tempTanka = $tempTanka + $shokuzaiData[$transferTanka];
                                            break;
                                        case 2: //金額
                                            $tempTanka = $shokuzaiData[$transferTanka];
                                    }
                                }
                                break;
                            case 1: //半製品
                                if ($deliveryPossibleData->getNouhinDate() < $shokuzaiData['新半製品開始日']) {
                                    $hanseihinGenka = '半製品原価';
                                } else {
                                    $hanseihinGenka = '新半製品原価';
                                }
                                if ($deliveryPossibleData->getNouhinDate() < $shokuzaiData['新振替単価開始日']) {
                                    $transferKubun = '振替単価適用区分';
                                    $transferTanka = '振替単価';
                                } else {
                                    $transferKubun = '新振替単価適用区分';
                                    $transferTanka = '新振替単価';
                                }
                                switch ($shokuzaiData[$transferKubun]) {
                                    case 0: //UP率
                                        $tempTanka = $shokuzaiData[$hanseihinGenka] * (1 + $shokuzaiData[$transferTanka] * 0.01);
                                        break;
                                    case 1: //UP金額
                                        $tempTanka = $shokuzaiData[$hanseihinGenka] + $shokuzaiData[$transferTanka];
                                        break;
                                    case 2: //金額
                                        $tempTanka = $shokuzaiData[$transferTanka];
                                }
                        }
                        //単価を小数点第3位で四捨五入（小数点第2位まで表示）
                        $tempTanka = NumberUtility::calculateHasuByDigit((string)$tempTanka, 2, NumberUtility::HASU_SHORI_METHOD_ROUND);
                        //発注単価 = 単価 * 入数
                        $tempHacchuTanka = $tempTanka * $shokuzaiData['入数'];
                        /* ／‾‾‾‾‾‾‾‾‾‾[ 部門ごとのループ ]‾‾‾‾‾‾‾‾‾‾＼ */
                        foreach ($zenBumonDataList as $zenBumonKey => $zenBumonData) {
                            //$paramListにワークテーブル登録用のパラメータを溜め込む
                            array_push($paramList, [
                                '作成日時'               => $createDateTime,
                                'AspitID'            => $this->getAspitID(),
                                '企業CD'               => $this->getAspitSession()->workComCode(),
                                '店舗CD'               => $formData['tenpoCode'],
                                '部門CD'               => $zenBumonData['部門CD'],
                                '納品日'                => $deliveryPossibleData->getNouhinDate(),
                                '指定科目CD'             => $formData['hidShiteiKamokuCD'],
                                '企業食材CD'             => $shokuzaiData['企業食材CD'],
                                '業者食材CD'             => $shokuzaiData['業者食材CD'],
                                '食材名'                => $shokuzaiData['企業食材名称'],
                                '食材ｶﾅ名'              => $shokuzaiData['企業食材ｶﾅ名称'],
                                '規格'                 => $shokuzaiData['規格'],
                                '入数'                 => $shokuzaiData['入数'],
                                '発注量制限数'             => $shokuzaiData['発注量制限数'],
                                '発注単位'               => $shokuzaiData['発注単位'],
                                '単価単位'               => $shokuzaiData['単価単位'],
                                '発注単価'               => $tempHacchuTanka,
                                '単価'                 => $tempTanka,
                                '仕入先CD'              => $shokuzaiData['配送部門CD'] === '0' ? $shokuzaiData['仕入先CD'] : '0',
                                '配送部門CD'             => $shokuzaiData['配送部門CD'],
                                '仕入先名'               => $shokuzaiData['仕入先配送部門名称'],
                                '営業所CD'              => $deliveryPattern->getEigyoshoCode() === '' ? '0' : $deliveryPattern->getEigyoshoCode(),
                                '大分類CD'              => $shokuzaiData['大分類CD'],
                                '大分類名'               => $shokuzaiData['大分類名称'],
                                '科目CD'               => $shokuzaiData['科目CD'],
                                '中分類CD'              => $shokuzaiData['中分類CD'],
                                '中分類名'               => is_null($shokuzaiData['中分類名称']) ? '' : $shokuzaiData['中分類名称'],
                                '発注分類CD'             => $shokuzaiData['発注分類CD'],
                                '優先順位'               => $shokuzaiData['優先順位'],
                                '食材表示指定色'            => $shokuzaiData['食材表示指定色'],
                                '配送ﾊﾟﾀｰﾝCD'          => $shokuzaiData['配送ﾊﾟﾀｰﾝCD'],
                                '配送ﾊﾟﾀｰﾝ名称'          => $shokuzaiData['配送ﾊﾟﾀｰﾝ名称'],
                                '発注日'                => $deliveryPossibleData->getHacchuSouteiDate(),
                                'ﾕｰｻﾞID'             => $this->getAspitSession()->logonUserId(),
                                '小数発注ﾌﾗｸﾞ_ﾃｷｽﾄﾎﾞｯｸｽ' => $shokuzaiData['小数発注ﾌﾗｸﾞ_ﾃｷｽﾄﾎﾞｯｸｽ'],
                                '小数発注ﾌﾗｸﾞ_部門集計'      => $shokuzaiData['小数発注ﾌﾗｸﾞ_部門集計'],
                                '小分け入力ﾌﾗｸﾞ'          => $shokuzaiData['小分け入力ﾌﾗｸﾞ'],
                            ]);
                        }
                        /* ＼__________[ 部門ごとのループ ]__________／ */
                    }
                }
            }
            /* ＼__________[ 食材データごとのループ ]__________／ */
        }
        /* ＼__________[ 配送パターンごとのループ ]__________／ */

        while (count($paramList) > 0) {
            //SQL構築
            $sql = '';
            $sql .= ' INSERT INTO';
            $sql .= '       [WH_発注入力更新2018] ';
            $sql .= '      ( ';
            $sql .= '       [作成日時] ';
            $sql .= '      ,[AspitID] ';
            $sql .= '      ,[企業CD] ';
            $sql .= '      ,[店舗CD] ';
            $sql .= '      ,[部門CD] ';
            $sql .= '      ,[納品日] ';
            $sql .= '      ,[指定科目CD] ';
            $sql .= '      ,[企業食材CD] ';
            $sql .= '      ,[業者食材CD] ';
            $sql .= '      ,[食材名] ';
            $sql .= '      ,[食材ｶﾅ名] ';
            $sql .= '      ,[規格] ';
            $sql .= '      ,[入数] ';
            $sql .= '      ,[発注量制限数] ';
            $sql .= '      ,[発注単位] ';
            $sql .= '      ,[単価単位] ';
            $sql .= '      ,[発注単価] ';
            $sql .= '      ,[単価] ';
            $sql .= '      ,[仕入先CD] ';
            $sql .= '      ,[配送部門CD] ';
            $sql .= '      ,[仕入先名] ';
            $sql .= '      ,[営業所CD] ';
            $sql .= '      ,[大分類CD] ';
            $sql .= '      ,[大分類名] ';
            $sql .= '      ,[科目CD] ';
            $sql .= '      ,[中分類CD] ';
            $sql .= '      ,[中分類名] ';
            $sql .= '      ,[発注分類CD] ';
            $sql .= '      ,[優先順位] ';
            $sql .= '      ,[食材表示指定色] ';
            $sql .= '      ,[配送ﾊﾟﾀｰﾝCD] ';
            $sql .= '      ,[配送ﾊﾟﾀｰﾝ名称] ';
            $sql .= '      ,[発注日] ';
            $sql .= '      ,[ﾕｰｻﾞID] ';
            $sql .= '      ,[小数発注ﾌﾗｸﾞ_ﾃｷｽﾄﾎﾞｯｸｽ] ';
            $sql .= '      ,[小数発注ﾌﾗｸﾞ_部門集計] ';
            $sql .= '      ,[小分け入力ﾌﾗｸﾞ] ';
            $sql .= '      ) ';

            $parameterCount = 0;
            $loopCount = 0;
            while (true) {
                if ($loopCount < count($paramList) && ($parameterCount += $NUM_OF_PARAMS) < 2100) {
                    //パラメータ追加可能
                    $sql .= $loopCount === 0 ? ' VALUES ' : ' , ';
                } else {
                    //パラメータ追加不可
                    $this->logger->debug('パラメータの個数が ' . (string)$parameterCount . ' 個になったため、SQLを発行します。');
                    break;
                }
                $sql .= ' ( ';
                $sql .= ' :createDateTime_' . $loopCount;
                $sql .= ',:aspitID_' . $loopCount;
                $sql .= ',:kigyoCode_' . $loopCount;
                $sql .= ',:tenpoCode_' . $loopCount;
                $sql .= ',:bumonCode_' . $loopCount;
                $sql .= ',:nouhinDate_' . $loopCount;
                $sql .= ',:shiteiKamokuCode_' . $loopCount;
                $sql .= ',:kigyoShokuzaiCode_' . $loopCount;
                $sql .= ',:gyoshaShokuzaiCode_' . $loopCount;
                $sql .= ',:shokuzaiName_' . $loopCount;
                $sql .= ',:shokuzaiKanaName_' . $loopCount;
                $sql .= ',:kikaku_' . $loopCount;
                $sql .= ',:unitSize_' . $loopCount;
                $sql .= ',:hacchuLimitNumber_' . $loopCount;
                $sql .= ',:hacchuUnit_' . $loopCount;
                $sql .= ',:tankaUnit_' . $loopCount;
                $sql .= ',:hacchuTanka_' . $loopCount;
                $sql .= ',:tanka_' . $loopCount;
                $sql .= ',:shiiresakiCode_' . $loopCount;
                $sql .= ',:deliveryBumonCode_' . $loopCount;
                $sql .= ',:shiiresakiName_' . $loopCount;
                $sql .= ',:eigyoshoCode_' . $loopCount;
                $sql .= ',:daibunruiCode_' . $loopCount;
                $sql .= ',:daibunruiName_' . $loopCount;
                $sql .= ',:kamokuCode_' . $loopCount;
                $sql .= ',:chubunruiCode_' . $loopCount;
                $sql .= ',:chubunruiName_' . $loopCount;
                $sql .= ',:hacchuBunruiCode_' . $loopCount;
                $sql .= ',:priorityRank_' . $loopCount;
                $sql .= ',:shokuzaiDisplayColor_' . $loopCount;
                $sql .= ',:deliveryPatternCode_' . $loopCount;
                $sql .= ',:deliveryPatternName_' . $loopCount;
                $sql .= ',:hacchuDate_' . $loopCount;
                $sql .= ',:userID_' . $loopCount;
                $sql .= ',:digitFlag_textBox_' . $loopCount;
                $sql .= ',:digitFlag_bumonSummary_' . $loopCount;
                $sql .= ',:splitInputFlag_' . $loopCount;
                $sql .= ' ) ';
                $loopCount++;
            }
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            while (--$loopCount >= 0) {
                $tempParamData = array_shift($paramList);
                $stmt->bindStrValue('createDateTime_' . $loopCount, $tempParamData['作成日時']);
                $stmt->bindStrValue('aspitID_' . $loopCount, $tempParamData['AspitID']);
                $stmt->bindIntValue('kigyoCode_' . $loopCount, $tempParamData['企業CD']);
                $stmt->bindIntValue('tenpoCode_' . $loopCount, $tempParamData['店舗CD']);
                $stmt->bindIntValue('bumonCode_' . $loopCount, $tempParamData['部門CD']);
                $stmt->bindStrValue('nouhinDate_' . $loopCount, $tempParamData['納品日']);
                $stmt->bindIntValue('shiteiKamokuCode_' . $loopCount, $tempParamData['指定科目CD']);
                $stmt->bindStrValue('kigyoShokuzaiCode_' . $loopCount, $tempParamData['企業食材CD']);
                $stmt->bindStrValue('gyoshaShokuzaiCode_' . $loopCount, $tempParamData['業者食材CD']);
                $stmt->bindStrValue('shokuzaiName_' . $loopCount, $tempParamData['食材名']);
                $stmt->bindStrValue('shokuzaiKanaName_' . $loopCount, $tempParamData['食材ｶﾅ名']);
                $stmt->bindStrValue('kikaku_' . $loopCount, $tempParamData['規格']);
                $stmt->bindDecValue('unitSize_' . $loopCount, (string)$tempParamData['入数']);
                $stmt->bindIntValue('hacchuLimitNumber_' . $loopCount, $tempParamData['発注量制限数']);
                $stmt->bindStrValue('hacchuUnit_' . $loopCount, $tempParamData['発注単位']);
                $stmt->bindStrValue('tankaUnit_' . $loopCount, $tempParamData['単価単位']);
                $stmt->bindDecValue('hacchuTanka_' . $loopCount, (string)$tempParamData['発注単価']);
                $stmt->bindDecValue('tanka_' . $loopCount, (string)$tempParamData['単価']);
                $stmt->bindIntValue('shiiresakiCode_' . $loopCount, $tempParamData['仕入先CD']);
                $stmt->bindIntValue('deliveryBumonCode_' . $loopCount, $tempParamData['配送部門CD']);
                $stmt->bindStrValue('shiiresakiName_' . $loopCount, $tempParamData['仕入先名']);
                $stmt->bindIntValue('eigyoshoCode_' . $loopCount, $tempParamData['営業所CD']);
                $stmt->bindIntValue('daibunruiCode_' . $loopCount, $tempParamData['大分類CD']);
                $stmt->bindStrValue('daibunruiName_' . $loopCount, $tempParamData['大分類名']);
                $stmt->bindIntValue('kamokuCode_' . $loopCount, $tempParamData['科目CD']);
                $stmt->bindIntValue('chubunruiCode_' . $loopCount, $tempParamData['中分類CD']);
                $stmt->bindStrValue('chubunruiName_' . $loopCount, $tempParamData['中分類名']);
                $stmt->bindIntValue('hacchuBunruiCode_' . $loopCount, $tempParamData['発注分類CD']);
                $stmt->bindIntValue('priorityRank_' . $loopCount, $tempParamData['優先順位']);
                $stmt->bindStrValue('shokuzaiDisplayColor_' . $loopCount, $tempParamData['食材表示指定色']);
                $stmt->bindIntValue('deliveryPatternCode_' . $loopCount, $tempParamData['配送ﾊﾟﾀｰﾝCD']);
                $stmt->bindStrValue('deliveryPatternName_' . $loopCount, $tempParamData['配送ﾊﾟﾀｰﾝ名称']);
                $stmt->bindStrValue('hacchuDate_' . $loopCount, $tempParamData['発注日']);
                $stmt->bindStrValue('userID_' . $loopCount, $tempParamData['ﾕｰｻﾞID']);
                $stmt->bindIntValue('digitFlag_textBox_' . $loopCount, $tempParamData['小数発注ﾌﾗｸﾞ_ﾃｷｽﾄﾎﾞｯｸｽ']);
                $stmt->bindIntValue('digitFlag_bumonSummary_' . $loopCount, $tempParamData['小数発注ﾌﾗｸﾞ_部門集計']);
                $stmt->bindIntValue('splitInputFlag_' . $loopCount, $tempParamData['小分け入力ﾌﾗｸﾞ']);
            }
            //SQL実行
            $stmt->executeSql();
        }
    }

    /**
     * 掛率の取得
     *
     * @param array $formData
     * @return string 掛率
     * @throws AspitNoRecordException 取得データ無し時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function getPriceRate(array $formData): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT [自動発注区分]
  FROM [M_店舗] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
   AND [店舗CD] = :tenpoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('tenpoCode', $formData['tenpoCode']);
        //SQL実行
        $autoHacchuKubun = $stmt->selectFirstData();

        //掛率の算出
        switch ($autoHacchuKubun) {
            case 1: //自動発注区分: 予測
                //SQL構築
                $sql = <<<SQL
SELECT SUM(CASE WHEN [対象日] BETWEEN :hacchuSouteiDate_1 AND :hacchuSouteiDate_2 THEN 1 ELSE 0 END) AS prevWeekDayCount
      ,SUM(CASE WHEN [対象日] BETWEEN :hacchuSouteiDate_3 AND :hacchuSouteiDate_4 THEN [予測売上額] ELSE 0 END) AS prevWeekKingaku
      ,SUM(CASE WHEN [対象日] BETWEEN :hacchuSouteiDate_5 AND :hacchuSouteiDate_6 THEN 1 ELSE 0 END) AS thisWeekDayCount
      ,SUM(CASE WHEN [対象日] BETWEEN :hacchuSouteiDate_7 AND :hacchuSouteiDate_8 THEN [予測売上額] ELSE 0 END) AS thisWeekKingaku
  FROM [H_日別売上予測F] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
   AND [店舗CD] = :tenpoCode
SQL;
                break;
            case 2: //自動発注区分: 予算
                //SQL構築
                $sql = <<<SQL
SELECT SUM(CASE WHEN [売上日] BETWEEN :hacchuSouteiDate_1 AND :hacchuSouteiDate_2 THEN 1 ELSE 0 END) AS prevWeekDayCount
      ,SUM(CASE WHEN [売上日] BETWEEN :hacchuSouteiDate_3 AND :hacchuSouteiDate_4 THEN [金額] ELSE 0 END) AS prevWeekKingaku
      ,SUM(CASE WHEN [売上日] BETWEEN :hacchuSouteiDate_5 AND :hacchuSouteiDate_6 THEN 1 ELSE 0 END) AS thisWeekDayCount
      ,SUM(CASE WHEN [売上日] BETWEEN :hacchuSouteiDate_7 AND :hacchuSouteiDate_8 THEN [金額] ELSE 0 END) AS thisWeekKingaku
  FROM [A_日別売上予算F] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
   AND [店舗CD] = :tenpoCode
SQL;
                break;
            default:
                //その他: 掛率 = 1
                return '1';
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $date = date_create_immutable($formData['hidHatchuSoteibi']);
        $stmt->bindStrValue('hacchuSouteiDate_1', $date->modify('-7 day')->format('Y/m/d'));
        $stmt->bindStrValue('hacchuSouteiDate_2', $date->modify('-1 day')->format('Y/m/d'));
        $stmt->bindStrValue('hacchuSouteiDate_3', $date->modify('-7 day')->format('Y/m/d'));
        $stmt->bindStrValue('hacchuSouteiDate_4', $date->modify('-1 day')->format('Y/m/d'));
        $stmt->bindStrValue('hacchuSouteiDate_5', $date->format('Y/m/d'));
        $stmt->bindStrValue('hacchuSouteiDate_6', $date->modify('+6 day')->format('Y/m/d'));
        $stmt->bindStrValue('hacchuSouteiDate_7', $date->format('Y/m/d'));
        $stmt->bindStrValue('hacchuSouteiDate_8', $date->modify('+6 day')->format('Y/m/d'));
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $formData['tenpoCode']);
        //SQL実行
        $data = $stmt->selectFirstRow();

        if ($data['prevWeekDayCount'] === '7' && $data['thisWeekDayCount'] === '7' && $data['prevWeekKingaku'] !== '0') {
            //前週予測(予算)日数および今週予測(予算)日数が 7日 かつ 前週予測売上額(予算金額)が 0 でない
            return (string)((float)$data['thisWeekKingaku'] / (float)$data['prevWeekKingaku']);
        } else {
            //上記以外: 掛率 = 1
            return '1';
        }
    }

    /**
     * 実績を取得して[WH_発注入力更新2018_実績]を作成する
     *
     * @param array  $formData
     * @param string $createDateTime    作成日時
     * @param string $initializeUseDate 使用日初期値
     * @param int    $limit             最大表示件数
     * @throws AspitDatabaseException        DBエラー発生時
     * @throws AspitRecordLimitOverException 表示件数オーバー時
     */
    public
    function insertWorkByHacchuData(array $formData, string $createDateTime, string $initializeUseDate, int $limit)
    {
        $insertCount = 0;

        //SQL構築
        //（このSQLでは全部門かつ使用日指定区分が全てのとき、実績の無い部門のレコードが不足する場合がある）
        $sql = 'INSERT INTO' . ' ';
        $sql .= <<<PARTS
[WH_発注入力更新2018_実績] (
       [作成日時]
      ,[AspitID]
      ,[企業CD]
      ,[店舗CD]
      ,[部門CD]
      ,[納品日]
      ,[指定科目CD]
      ,[企業食材CD]
      ,[仕入先CD]
      ,[配送部門CD]
      ,[配送ﾊﾟﾀｰﾝCD]
      ,[科目CD]
      ,[発注ID]
      ,[検索時発注量]
      ,[使用日]
      ,[検索時使用日]
      ,[発注量]
      ,[金額]
      ,[更新ﾌﾗｸﾞ]
      ,[発注締済量]
      ,[締済金額]
      ,[小分け行数]
      )
SELECT [WH_発注入力更新2018].[作成日時]
      ,[WH_発注入力更新2018].[AspitID]
      ,[WH_発注入力更新2018].[企業CD]
      ,[WH_発注入力更新2018].[店舗CD]
      ,[WH_発注入力更新2018].[部門CD]
      ,[WH_発注入力更新2018].[納品日]
      ,[WH_発注入力更新2018].[指定科目CD]
      ,[WH_発注入力更新2018].[企業食材CD]
      ,[WH_発注入力更新2018].[仕入先CD]
      ,[WH_発注入力更新2018].[配送部門CD]
      ,[WH_発注入力更新2018].[配送ﾊﾟﾀｰﾝCD]
      ,[WH_発注入力更新2018].[科目CD]
      ,CASE WHEN [発注締ﾌﾗｸﾞ] = 0 AND [WK_発注入力].[ID] <> 0 THEN [WK_発注入力].[ID] ELSE -1 END AS [発注ID]
      ,[WK_発注入力].[発注未締数量] AS [検索時発注量]
PARTS;
        switch ($formData['useDateKubun']) {
            case '1': //全て
                if ($initializeUseDate === '') {
                    $sqlUseDate = ' ISNULL([WK_発注入力].[実施日], \'\') ';
                } else {
                    $sqlUseDate = ' ISNULL([WK_発注入力].[実施日], CONVERT(VARCHAR, DATEADD(DAY, :initializeUseDate_1, [WH_発注入力更新2018].[納品日]), 111)) ';
                }
                break;
            case '2': //日付指定
                $sqlUseDate = ' :useDate_1 ';
                break;
            case '3': //納品日からの差分指定
                $sqlUseDate = ' CONVERT(VARCHAR, DATEADD(DAY, :useDateSub_1, [WH_発注入力更新2018].[納品日]), 111) ';
                break;
            default: //使用日を使用しない
                $sqlUseDate = ' \'\' ';
        }
        //配送部門への発注入力は使用日、小分け機能を利用しない
        $sql .= ' ,CASE WHEN [WH_発注入力更新2018].[仕入先CD] = 0 THEN \'\' ELSE ' . $sqlUseDate . ' END AS [使用日] ';
        $sql .= ' ,CASE WHEN [WH_発注入力更新2018].[仕入先CD] = 0 THEN \'\' ELSE ' . str_replace('_1', '_2', $sqlUseDate) . ' END AS [検索時使用日] ';

        if ($formData['hidZenshuJissekiHyojiKubun'] === '1' && $formData['hacchuAmountPattern'] === '0') {
            //前週同曜日実績を自動表示する かつ 発注支援機能を使用しない場合
            $sql .= ' ,CASE WHEN ISNULL([WK_発注入力].[発注未締数量], 0) + ISNULL([WK_発注入力].[発注締済数量], 0) = 0 ';
            $sql .= '  THEN CASE WHEN [WK_発注入力].[発注未締数量] IS NULL THEN NULL ELSE 0 END ';
            $sql .= '  ELSE [WK_発注入力].[発注未締数量] END AS [発注量] ';
            $sql .= ' ,CASE WHEN ISNULL([WK_発注入力].[発注未締数量], 0) + ISNULL([WK_発注入力].[発注締済数量_追加行含む], 0) = 0 THEN 0 ';
            $sql .= '  ELSE ROUND(ISNULL([WK_発注入力].[発注未締数量_追加行含む], 0) * [入数] * [単価] + 0.49, 0) END AS [金額] ';
            $sql .= ' ,CASE WHEN (ISNULL([WK_発注入力].[発注未締数量], 0) + ISNULL([WK_発注入力].[発注締済数量], 0) = 0) THEN 1 ELSE 0 END AS [更新ﾌﾗｸﾞ] ';
        } else {
            //前週同曜日実績を自動表示しない または 発注支援機能を使用する場合
            $sql .= ' ,[WK_発注入力].[発注未締数量] AS [発注量] ';
            $sql .= ' ,ROUND(ISNULL([WK_発注入力].[発注未締数量_追加行含む], 0) * [入数] * [単価] + 0.49, 0) AS [金額] ';
            $sql .= ' ,0 AS [更新ﾌﾗｸﾞ] ';
        }
        if ($formData['hacchuShimeCompleteDisplayFlag'] === '1' || $formData['hidZenBumonFlag']) {
            //発注締済量を表示する場合 または 全部門選択時
            $sql .= ' ,ISNULL([WK_発注入力].[発注締済数量_追加行含む], 0) AS [発注締済量] ';
            $sql .= ' ,ROUND(ISNULL([WK_発注入力].[発注締済数量_追加行含む], 0) * [入数] * [単価] + 0.49, 0) AS [締済金額] ';
        } else {
            //上記以外の場合は NULL
            $sql .= ' ,NULL AS [発注締済量] ';
            $sql .= ' ,NULL AS [締済金額] ';
        }
        //小分け行数は 1 で初期化（複数行ある場合は後でUPDATEされる）
        $sql .= ' ,1 AS [小分け行数] ';
        //FROM句
        $sql .= ' FROM [WH_発注入力更新2018] WITH(NOLOCK) ';
        $sql .= ' LEFT JOIN ( ';
        $sql .= '            SELECT [企業CD] ';
        $sql .= '                  ,[店舗CD] ';
        $sql .= '                  ,[部門CD] ';
        $sql .= '                  ,[納品日] ';
        $sql .= '                  ,[実施日] ';
        $sql .= '                  ,[科目CD] ';
        $sql .= '                  ,[企業食材CD] ';
        $sql .= '                  ,[仕入先CD] ';
        $sql .= '                  ,[本部配送部門CD] ';
        $sql .= '                  ,[配送ﾊﾟﾀｰﾝCD] ';
        $sql .= '                  ,SUM(CASE WHEN [発注締ﾌﾗｸﾞ] = 0 AND ISNULL([小分け行番号], 1) = 1 THEN [ID] ELSE 0 END) AS [ID] ';
        $sql .= '                  ,CASE WHEN MIN(ISNULL([小分け行番号], 2)) > 1 THEN NULL ELSE SUM(CASE WHEN [発注締ﾌﾗｸﾞ] = 0 AND ISNULL([小分け行番号], 1) = 1 THEN [発注数量] ELSE NULL END) END AS [発注未締数量] ';
        $sql .= '                  ,CASE WHEN MIN(ISNULL([小分け行番号], 2)) > 1 THEN NULL ELSE SUM(CASE WHEN [発注締ﾌﾗｸﾞ] = 1 AND ISNULL([小分け行番号], 1) = 1 THEN [発注数量] ELSE NULL END) END AS [発注締済数量] ';
        $sql .= '                  ,SUM(CASE WHEN [発注締ﾌﾗｸﾞ] = 0 THEN [発注数量] ELSE 0 END) AS [発注未締数量_追加行含む] ';
        $sql .= '                  ,SUM(CASE WHEN [発注締ﾌﾗｸﾞ] = 1 THEN [発注数量] ELSE 0 END) AS [発注締済数量_追加行含む] ';
        $sql .= '                  ,MIN([発注締ﾌﾗｸﾞ]) AS [発注締ﾌﾗｸﾞ] ';
        $sql .= '              FROM [H_発注F] WITH(NOLOCK) ';
        $sql .= '             GROUP BY ';
        $sql .= '                   [企業CD] ';
        $sql .= '                  ,[店舗CD] ';
        $sql .= '                  ,[部門CD] ';
        $sql .= '                  ,[納品日] ';
        $sql .= '                  ,[実施日] ';
        $sql .= '                  ,[科目CD] ';
        $sql .= '                  ,[企業食材CD] ';
        $sql .= '                  ,[仕入先CD] ';
        $sql .= '                  ,[本部配送部門CD] ';
        $sql .= '                  ,[配送ﾊﾟﾀｰﾝCD] ';
        $sql .= '           ) AS [WK_発注入力] ';
        $sql .= '   ON [WK_発注入力].[企業CD] = [WH_発注入力更新2018].[企業CD] ';
        $sql .= '  AND [WK_発注入力].[店舗CD] = [WH_発注入力更新2018].[店舗CD] ';
        $sql .= '  AND [WK_発注入力].[部門CD] = [WH_発注入力更新2018].[部門CD] ';
        $sql .= '  AND [WK_発注入力].[納品日] = [WH_発注入力更新2018].[納品日] ';
        $sql .= '  AND [WK_発注入力].[科目CD] = CASE WHEN [WH_発注入力更新2018].[指定科目CD] = [WH_発注入力更新2018].[科目CD] THEN 0 ';
        $sql .= '                               ELSE [WH_発注入力更新2018].[指定科目CD] END ';
        $sql .= '  AND [WK_発注入力].[企業食材CD] = [WH_発注入力更新2018].[企業食材CD] ';
        $sql .= '  AND [WK_発注入力].[仕入先CD] = [WH_発注入力更新2018].[仕入先CD] ';
        $sql .= '  AND [WK_発注入力].[本部配送部門CD] = [WH_発注入力更新2018].[配送部門CD] ';
        $sql .= '  AND [WK_発注入力].[配送ﾊﾟﾀｰﾝCD] = [WH_発注入力更新2018].[配送ﾊﾟﾀｰﾝCD] ';
        $sql .= '  AND ( ';
        if ($formData['useDateKubun'] === '1') {
            //使用日指定区分が全ての場合、締済の実績は使用日の規定値に合致しない場合は対象外とする
            $sql .= ' (ISNULL([WK_発注入力].[発注締ﾌﾗｸﾞ], 0) = 0 OR [WK_発注入力].[実施日] = ';
            if ($initializeUseDate === '') {
                $sql .= ' \'\' ';
            } else {
                $sql .= ' CONVERT(VARCHAR, DATEADD(DAY, :initializeUseDate_3, [WH_発注入力更新2018].[納品日]), 111) ';
            }
            $sql .= ' ) ';
        } elseif ($formData['useDateKubun'] === '2') {
            //日付指定
            $sql .= ' [WK_発注入力].[実施日] = :targetUseDate ';
        } elseif ($formData['useDateKubun'] === '3') {
            //差分指定
            $sql .= ' [WK_発注入力].[実施日] = CONVERT(VARCHAR, DATEADD(DAY, :targetUseDate, [WK_発注入力].[納品日]), 111) ';
        } elseif ($formData['useDateKubun'] === '0') {
            //使用日を使用しない場合、指定無しのもののみ抽出対象
            $sql .= ' ISNULL([WK_発注入力].[実施日], \'\') = \'\' ';
        }
        //配送部門への発注入力は使用日を考慮せず取得
        $sql .= ' OR [WH_発注入力更新2018].[仕入先CD] = 0 ) ';
        //WHERE句
        $sql .= ' WHERE [WH_発注入力更新2018].[AspitID] = :aspitID ';
        $sql .= '   AND [WH_発注入力更新2018].[作成日時] = :createDateTime ';
        $sql .= '   AND [WH_発注入力更新2018].[企業CD] = :kigyoCode ';
        $sql .= '   AND [WH_発注入力更新2018].[店舗CD] = :tenpoCode ';
        if ($formData['hidZenBumonFlag'] === '1' && $formData['useDateKubun'] === '1') {
            //全部門 かつ 使用日指定区分が「全て」の場合、使用日が「指定無し」のレコードは他の部門にも実績が無い場合のみ取得する
            $sql .= ' AND (ISNULL([WK_発注入力].[実施日], \'\') <> \'\' OR ';
            $sql .= '      NOT EXISTS (SELECT TOP 1 * ';
            $sql .= '                    FROM [H_発注F] WITH(NOLOCK) ';
            $sql .= '                   WHERE [H_発注F].[企業CD] = [WH_発注入力更新2018].[企業CD] ';
            $sql .= '                     AND [H_発注F].[店舗CD] = [WH_発注入力更新2018].[店舗CD] ';
            $sql .= '                     AND [H_発注F].[納品日] = [WH_発注入力更新2018].[納品日] ';
            $sql .= '                     AND [H_発注F].[科目CD] = [WH_発注入力更新2018].[指定科目CD] ';
            $sql .= '                     AND [H_発注F].[企業食材CD] = [WH_発注入力更新2018].[企業食材CD] ';
            $sql .= '                     AND [H_発注F].[仕入先CD] = [WH_発注入力更新2018].[仕入先CD] ';
            $sql .= '                     AND [H_発注F].[本部配送部門CD] = [WH_発注入力更新2018].[配送部門CD] ';
            $sql .= '                     AND [H_発注F].[配送ﾊﾟﾀｰﾝCD] = [WH_発注入力更新2018].[配送ﾊﾟﾀｰﾝCD] ';
            $sql .= '                     AND [H_発注F].[発注締ﾌﾗｸﾞ] <> 1 ';
            $sql .= '                     AND [H_発注F].[実施日] <> \'\' ';
            $sql .= '                 ) ';
            $sql .= '     ) ';
        }
        if ($formData['hidZenBumonFlag'] === '0') {
            $sql .= '   AND [WH_発注入力更新2018].[部門CD] = :bumonCode ';
        }

//プリペアドステートメント
        $stmt = $this->prepare($sql);
        switch ($formData['useDateKubun']) {
            case 1: //全て
                if ($initializeUseDate !== '') {
                    $stmt->bindIntValue('initializeUseDate_1', $initializeUseDate);
                    $stmt->bindIntValue('initializeUseDate_2', $initializeUseDate);
                    $stmt->bindIntValue('initializeUseDate_3', $initializeUseDate);
                }
                break;
            case 2: //日付指定
                $stmt->bindStrValue('useDate_1', $formData['useDateYMD']);
                $stmt->bindStrValue('useDate_2', $formData['useDateYMD']);
                $stmt->bindStrValue('targetUseDate', $formData['useDateYMD']);
                break;
            case 3: //納品日からの差分指定
                $stmt->bindIntValue('useDateSub_1', $formData['useDateSub']);
                $stmt->bindIntValue('useDateSub_2', $formData['useDateSub']);
                $stmt->bindIntValue('targetUseDate', $formData['useDateSub']);
        }
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $formData['tenpoCode']);
        if ($formData['hidZenBumonFlag'] === '0') {
            $stmt->bindIntValue('bumonCode', $formData['bumonCode']);
        }
        //SQL実行
        $insertCount += $stmt->executeSql();

        //全部門かつ使用日指定区分が全ての場合、不足しているレコードがあれば追加する
        if ($formData['hidZenBumonFlag'] === '1' && $formData['useDateKubun'] === '1') {
            $sql = <<<SQL
INSERT INTO [WH_発注入力更新2018_実績] (
       [作成日時]
      ,[AspitID]
      ,[企業CD]
      ,[店舗CD]
      ,[部門CD]
      ,[納品日]
      ,[指定科目CD]
      ,[企業食材CD]
      ,[仕入先CD]
      ,[配送部門CD]
      ,[配送ﾊﾟﾀｰﾝCD]
      ,[科目CD]
      ,[発注ID]
      ,[検索時発注量]
      ,[使用日]
      ,[検索時使用日]
      ,[発注量]
      ,[金額]
      ,[更新ﾌﾗｸﾞ]
      ,[発注締済量]
      ,[締済金額]
      ,[小分け行数]
      )
SELECT [WK_行].[作成日時]
      ,[WK_行].[AspitID]
      ,[WK_行].[企業CD]
      ,[WK_行].[店舗CD]
      ,[WK_列].[部門CD]
      ,[WK_行].[納品日]
      ,[WK_行].[指定科目CD]
      ,[WK_行].[企業食材CD]
      ,[WK_行].[仕入先CD]
      ,[WK_行].[配送部門CD]
      ,[WK_行].[配送ﾊﾟﾀｰﾝCD]
      ,[WK_行].[科目CD]
      ,-1 AS [発注ID]
      ,NULL AS [検索時発注量]
      ,[WK_行].[使用日]
      ,[WK_行].[使用日] AS [検索時使用日]
      ,NULL AS [発注量]
      ,0 AS [金額]
      ,0 AS [更新ﾌﾗｸﾞ]
      ,0 AS [発注締済量]
      ,0 AS [締済金額]
      ,1 AS [小分け行数]
  FROM (
SELECT DISTINCT
       [作成日時],
       [AspitID],
       [企業CD],
       [店舗CD],
       [納品日],
       [指定科目CD],
       [使用日],
       [科目CD],
       [企業食材CD],
       [仕入先CD],
       [配送部門CD],
       [配送ﾊﾟﾀｰﾝCD]
  FROM [WH_発注入力更新2018_実績]
 WHERE [WH_発注入力更新2018_実績].[AspitID] = :aspitID_1
   AND [WH_発注入力更新2018_実績].[作成日時] = :createDateTime_1
       ) [WK_行]
LEFT JOIN (
SELECT DISTINCT
       [企業CD],
       [店舗CD],
       [部門CD]
  FROM [WH_発注入力更新2018]
 WHERE [WH_発注入力更新2018].[AspitID] = :aspitID_2
   AND [WH_発注入力更新2018].[作成日時] = :createDateTime_2
       ) [WK_列]
    ON [WK_行].企業CD = [WK_列].企業CD
   AND [WK_行].店舗CD = [WK_列].店舗CD
 WHERE NOT EXISTS (
SELECT *
  FROM [WH_発注入力更新2018_実績]
 WHERE [WH_発注入力更新2018_実績].[AspitID] = :aspitID_3
   AND [WH_発注入力更新2018_実績].[作成日時] = :createDateTime_3
   AND [WK_行].[企業CD] = [WH_発注入力更新2018_実績].[企業CD]
   AND [WK_行].[店舗CD] = [WH_発注入力更新2018_実績].[店舗CD]
   AND [WK_列].[部門CD] = [WH_発注入力更新2018_実績].[部門CD]
   AND [WK_行].[納品日] = [WH_発注入力更新2018_実績].[納品日]
   AND [WK_行].[科目CD] = [WH_発注入力更新2018_実績].[科目CD]
   AND [WK_行].[企業食材CD] = [WH_発注入力更新2018_実績].[企業食材CD]
   AND [WK_行].[仕入先CD] = [WH_発注入力更新2018_実績].[仕入先CD]
   AND [WK_行].[配送部門CD] = [WH_発注入力更新2018_実績].[配送部門CD]
   AND [WK_行].[配送ﾊﾟﾀｰﾝCD] = [WH_発注入力更新2018_実績].[配送ﾊﾟﾀｰﾝCD]
   AND [WK_行].[使用日] =  [WH_発注入力更新2018_実績].[使用日]
       )
SQL;
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('aspitID_1', $this->getAspitID());
            $stmt->bindStrValue('createDateTime_1', $createDateTime);
            $stmt->bindStrValue('aspitID_2', $this->getAspitID());
            $stmt->bindStrValue('createDateTime_2', $createDateTime);
            $stmt->bindStrValue('aspitID_3', $this->getAspitID());
            $stmt->bindStrValue('createDateTime_3', $createDateTime);
            //SQL実行
            $insertCount += $stmt->executeSql();
        }

        if ($insertCount > $limit) {
            throw new AspitRecordLimitOverException($limit);
        }
    }

    /**
     * 実績を取得して[WH_発注入力更新実績2018_小分け追加行]を作成する
     *
     * @param string $createDateTime 作成日時
     * @param bool   $isZenBumon     全部門のときTRUE
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function insertWorkByHacchuDataSub(string $createDateTime, bool $isZenBumon)
    {
        //SQL構築
        $sql = 'INSERT INTO' . ' ';
        $sql .= <<<PARTS
[WH_発注入力更新2018_小分け追加行] (
       [作成日時]
      ,[AspitID]
      ,[企業CD]
      ,[店舗CD]
      ,[部門CD]
      ,[納品日]
      ,[指定科目CD]
      ,[企業食材CD]
      ,[仕入先CD]
      ,[配送部門CD]
      ,[配送ﾊﾟﾀｰﾝCD]
      ,[使用日]
      ,[検索時使用日]
      ,[小分け行番号]
      ,[発注ID]
      ,[検索時発注量]
      ,[発注量]
      ,[更新ﾌﾗｸﾞ]
      ,[摘要更新ﾌﾗｸﾞ]
      ,[検索後追加行ﾌﾗｸﾞ]
)
SELECT DISTINCT
       [WH_発注入力更新2018_実績].[作成日時]
      ,[WH_発注入力更新2018_実績].[AspitID]
      ,[WH_発注入力更新2018_実績].[企業CD]
      ,[WH_発注入力更新2018_実績].[店舗CD]
      ,[WH_発注入力更新2018_実績].[部門CD]
      ,[WH_発注入力更新2018_実績].[納品日]
      ,[WH_発注入力更新2018_実績].[指定科目CD]
      ,[WH_発注入力更新2018_実績].[企業食材CD]
      ,[WH_発注入力更新2018_実績].[仕入先CD]
      ,[WH_発注入力更新2018_実績].[配送部門CD]
      ,[WH_発注入力更新2018_実績].[配送ﾊﾟﾀｰﾝCD]
      ,[WH_発注入力更新2018_実績].[使用日]
      ,[WH_発注入力更新2018_実績].[検索時使用日]
      ,[Z_連番].[連番] AS [小分け行番号]
      ,ISNULL([H_発注F].[ID], -1)
      ,[H_発注F].[発注数量]
      ,[H_発注F].[発注数量]
      ,0
      ,0
      ,0
  FROM [WH_発注入力更新2018_実績] WITH(NOLOCK)
  LEFT JOIN (
    SELECT MAX(小分け行番号) AS [最大小分け行番号]
          ,[企業CD]
          ,[店舗CD]
          ,[部門CD]
          ,[納品日]
          ,[科目CD]
          ,[企業食材CD]
          ,[仕入先CD]
          ,[本部配送部門CD]
          ,[配送ﾊﾟﾀｰﾝCD]
          ,[実施日]
      FROM [H_発注F] WITH(NOLOCK)
     WHERE [H_発注F].[発注締ﾌﾗｸﾞ] = 0
     GROUP BY [企業CD]
             ,[店舗CD]
             ,[部門CD]
             ,[納品日]
             ,[科目CD]
             ,[企業食材CD]
             ,[仕入先CD]
             ,[本部配送部門CD]
             ,[配送ﾊﾟﾀｰﾝCD]
             ,[実施日]
       ) AS [WK_発注F]
    ON [WH_発注入力更新2018_実績].[企業CD] = [WK_発注F].[企業CD]
   AND [WH_発注入力更新2018_実績].[店舗CD] = [WK_発注F].[店舗CD]
PARTS;

        if (!$isZenBumon) {
            $sql .= ' AND [WH_発注入力更新2018_実績].[部門CD] = [WK_発注F].[部門CD] ';
        }

        $sql .= <<<PARTS
   AND [WH_発注入力更新2018_実績].[納品日] = [WK_発注F].[納品日]
   AND [WK_発注F].[科目CD] = CASE WHEN [WH_発注入力更新2018_実績].[指定科目CD] = [WH_発注入力更新2018_実績].[科目CD] THEN 0
                                 ELSE [WH_発注入力更新2018_実績].[指定科目CD] END
   AND [WH_発注入力更新2018_実績].[企業食材CD] = [WK_発注F].[企業食材CD]
   AND [WH_発注入力更新2018_実績].[仕入先CD] = [WK_発注F].[仕入先CD]
   AND [WH_発注入力更新2018_実績].[配送部門CD] = [WK_発注F].[本部配送部門CD]
   AND [WH_発注入力更新2018_実績].[配送ﾊﾟﾀｰﾝCD] = [WK_発注F].[配送ﾊﾟﾀｰﾝCD]
   AND [WH_発注入力更新2018_実績].[使用日] = [WK_発注F].[実施日]
 INNER JOIN [Z_連番] WITH(NOLOCK)
    ON [Z_連番].[連番] BETWEEN 2 AND 10
   AND [Z_連番].[連番] <= [WK_発注F].[最大小分け行番号]
  LEFT JOIN [H_発注F] WITH(NOLOCK)
    ON [WH_発注入力更新2018_実績].[企業CD] = [H_発注F].[企業CD]
   AND [WH_発注入力更新2018_実績].[店舗CD] = [H_発注F].[店舗CD]
   AND [WH_発注入力更新2018_実績].[部門CD] = [H_発注F].[部門CD]
   AND [WH_発注入力更新2018_実績].[納品日] = [H_発注F].[納品日]
   AND [H_発注F].[科目CD] = CASE WHEN [WH_発注入力更新2018_実績].[指定科目CD] = [WH_発注入力更新2018_実績].[科目CD] THEN 0
                                 ELSE [WH_発注入力更新2018_実績].[指定科目CD] END
   AND [WH_発注入力更新2018_実績].[企業食材CD] = [H_発注F].[企業食材CD]
   AND [WH_発注入力更新2018_実績].[仕入先CD] = [H_発注F].[仕入先CD]
   AND [WH_発注入力更新2018_実績].[配送部門CD] = [H_発注F].[本部配送部門CD]
   AND [WH_発注入力更新2018_実績].[配送ﾊﾟﾀｰﾝCD] = [H_発注F].[配送ﾊﾟﾀｰﾝCD]
   AND [WH_発注入力更新2018_実績].[使用日] = [H_発注F].[実施日]
   AND [H_発注F].[小分け行番号] = [Z_連番].[連番]
   AND [H_発注F].[小分け行番号] >= 2
   AND ISNULL([H_発注F].[発注締ﾌﾗｸﾞ], 0) = 0
 WHERE [WH_発注入力更新2018_実績].[作成日時] = :createDateTime
   AND [WH_発注入力更新2018_実績].[AspitID] = :aspitID
PARTS;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [WH_発注入力更新2018_実績]の行番号、小分け行数を更新
     *
     * @param string $createDateTime 作成日時
     * @param string $orderList      表示順（カンマ区切りの項目名リスト）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function updateRowNumber(string $createDateTime, string $orderList)
    {
        //SQL構築（行番号の更新）
        $sql = '';
        $sql .= 'UPDATE [WH_発注入力更新2018_実績] ';
        $sql .= '   SET [WH_発注入力更新2018_実績].[行番号] = [WK_MAIN].[行番号] ';
        $sql .= '  FROM ( ';
        $sql .= '        SELECT ROW_NUMBER() OVER(PARTITION BY [部門CD] ORDER BY ' . $orderList . ', 使用日) AS [行番号] ';
        $sql .= '              ,[WK_SUB].* ';
        $sql .= '          FROM ( ';
        $sql .= '                SELECT [WH_発注入力更新2018].* ';
        $sql .= '                      ,[WH_発注入力更新2018_実績].[使用日] ';
        $sql .= '                  FROM [WH_発注入力更新2018] WITH(NOLOCK) ';
        $sql .= '                 INNER JOIN [WH_発注入力更新2018_実績] ';
        $sql .= '                    ON [WH_発注入力更新2018_実績].[AspitID] = [WH_発注入力更新2018].[AspitID] ';
        $sql .= '                   AND [WH_発注入力更新2018_実績].[作成日時] = [WH_発注入力更新2018].[作成日時]';
        $sql .= '                   AND [WH_発注入力更新2018_実績].[企業CD] = [WH_発注入力更新2018].[企業CD]';
        $sql .= '                   AND [WH_発注入力更新2018_実績].[店舗CD] = [WH_発注入力更新2018].[店舗CD]';
        $sql .= '                   AND [WH_発注入力更新2018_実績].[部門CD] = [WH_発注入力更新2018].[部門CD]';
        $sql .= '                   AND [WH_発注入力更新2018_実績].[納品日] = [WH_発注入力更新2018].[納品日]';
        $sql .= '                   AND [WH_発注入力更新2018_実績].[指定科目CD] = [WH_発注入力更新2018].[指定科目CD]';
        $sql .= '                   AND [WH_発注入力更新2018_実績].[企業食材CD] = [WH_発注入力更新2018].[企業食材CD]';
        $sql .= '                   AND [WH_発注入力更新2018_実績].[仕入先CD] = [WH_発注入力更新2018].[仕入先CD]';
        $sql .= '                   AND [WH_発注入力更新2018_実績].[配送部門CD] = [WH_発注入力更新2018].[配送部門CD]';
        $sql .= '                   AND [WH_発注入力更新2018_実績].[配送ﾊﾟﾀｰﾝCD] = [WH_発注入力更新2018].[配送ﾊﾟﾀｰﾝCD] ';
        $sql .= '                 WHERE [WH_発注入力更新2018].[作成日時] = :createDateTime';
        $sql .= '                   AND [WH_発注入力更新2018].[AspitID]  = :aspitID';
        $sql .= '               ) AS [WK_SUB]';
        $sql .= '       ) AS [WK_MAIN]';
        $sql .= ' WHERE [WH_発注入力更新2018_実績].[AspitID] = [WK_MAIN].[AspitID]';
        $sql .= '   AND [WH_発注入力更新2018_実績].[作成日時] = [WK_MAIN].[作成日時]';
        $sql .= '   AND [WH_発注入力更新2018_実績].[企業CD] = [WK_MAIN].[企業CD]';
        $sql .= '   AND [WH_発注入力更新2018_実績].[店舗CD] = [WK_MAIN].[店舗CD]';
        $sql .= '   AND [WH_発注入力更新2018_実績].[部門CD] = [WK_MAIN].[部門CD]';
        $sql .= '   AND [WH_発注入力更新2018_実績].[納品日] = [WK_MAIN].[納品日]';
        $sql .= '   AND [WH_発注入力更新2018_実績].[指定科目CD] = [WK_MAIN].[指定科目CD]';
        $sql .= '   AND [WH_発注入力更新2018_実績].[企業食材CD] = [WK_MAIN].[企業食材CD]';
        $sql .= '   AND [WH_発注入力更新2018_実績].[仕入先CD] = [WK_MAIN].[仕入先CD]';
        $sql .= '   AND [WH_発注入力更新2018_実績].[配送部門CD] = [WK_MAIN].[配送部門CD]';
        $sql .= '   AND [WH_発注入力更新2018_実績].[配送ﾊﾟﾀｰﾝCD] = [WK_MAIN].[配送ﾊﾟﾀｰﾝCD]';
        $sql .= '   AND [WH_発注入力更新2018_実績].[使用日] = [WK_MAIN].[使用日] ';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [WH_発注入力更新2018_実績]の小分け行数を更新
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function updateAdditionalRowNumber(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WH_発注入力更新2018_実績]
   SET [WH_発注入力更新2018_実績].[小分け行数] = ISNULL([WK_発注入力].[小分け行数], 1)
  FROM (
        SELECT    MAX([WH_発注入力更新2018_小分け追加行].[小分け行番号]) AS [小分け行数]
                 ,[作成日時]
                 ,[AspitID]
                 ,[企業CD]
                 ,[店舗CD]
                 ,[部門CD]
                 ,[納品日]
                 ,[指定科目CD]
                 ,[企業食材CD]
                 ,[仕入先CD]
                 ,[配送部門CD]
                 ,[配送ﾊﾟﾀｰﾝCD]
                 ,[使用日]
          FROM [WH_発注入力更新2018_小分け追加行] WITH(NOLOCK)
         WHERE [WH_発注入力更新2018_小分け追加行].[作成日時] = :createDateTime
           AND [WH_発注入力更新2018_小分け追加行].[AspitID] = :aspitID
         GROUP BY [作成日時], [AspitID], [企業CD], [店舗CD], [部門CD], [納品日]
                 ,[指定科目CD], [企業食材CD], [仕入先CD], [配送部門CD], [配送ﾊﾟﾀｰﾝCD], [使用日]
        ) AS [WK_発注入力]
  WHERE [WH_発注入力更新2018_実績].[作成日時] = [WK_発注入力].[作成日時]
    AND [WH_発注入力更新2018_実績].[AspitID] = [WK_発注入力].[AspitID]
    AND [WH_発注入力更新2018_実績].[企業CD] = [WK_発注入力].[企業CD]
    AND [WH_発注入力更新2018_実績].[店舗CD] = [WK_発注入力].[店舗CD]
    AND [WH_発注入力更新2018_実績].[部門CD] = [WK_発注入力].[部門CD]
    AND [WH_発注入力更新2018_実績].[納品日] = [WK_発注入力].[納品日]
    AND [WH_発注入力更新2018_実績].[指定科目CD] = [WK_発注入力].[指定科目CD]
    AND [WH_発注入力更新2018_実績].[企業食材CD] = [WK_発注入力].[企業食材CD]
    AND [WH_発注入力更新2018_実績].[仕入先CD] = [WK_発注入力].[仕入先CD]
    AND [WH_発注入力更新2018_実績].[配送部門CD] = [WK_発注入力].[配送部門CD]
    AND [WH_発注入力更新2018_実績].[配送ﾊﾟﾀｰﾝCD] = [WK_発注入力].[配送ﾊﾟﾀｰﾝCD]
    AND [WH_発注入力更新2018_実績].[使用日] = [WK_発注入力].[使用日]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 仕入伝票分の実績を更新
     *
     * @param array  $formData
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function updateWorkByShiireData(array $formData, string $createDateTime)
    {
        //SQL構築
        $sql = ' UPDATE [WH_発注入力更新2018_実績] ';
        $sql .= '   SET ';
        if ($formData['hidZenshuJissekiHyojiKubun'] === '1' && $formData['hacchuAmountPattern'] === '0') {
            $sql .= ' [WH_発注入力更新2018_実績].[発注量] = CASE WHEN [更新ﾌﾗｸﾞ] = 1 ';
            $sql .= '                                            THEN [WK_前週実績].[前週実績] ';
            $sql .= '                                            ELSE [検索時発注量] END ';
            if ($formData['previousWeekJissekiDisplayFlag'] === '1') {
                $sql .= ' , ';
            }
        }
        if ($formData['previousWeekJissekiDisplayFlag'] === '1') {
            //前週実績を表示する場合
            $sql .= ' [WH_発注入力更新2018_実績].[前週実績] = ISNULL([WK_前週実績].[前週実績], 0) ';
        }
        //FROM句
        $sql .= ' FROM [WH_発注入力更新2018_実績] WITH(NOLOCK) ';
        $sql .= 'INNER JOIN ( ';
        $sql .= '            SELECT [S_仕入伝票HF].[企業CD] ';
        $sql .= '                  ,[S_仕入伝票HF].[店舗CD] ';
        $sql .= '                  ,[S_仕入伝票HF].[部門CD] ';
        $sql .= '                  ,[S_仕入伝票HF].[科目CD] ';
        $sql .= '                  ,[S_仕入伝票MF].[企業食材CD] ';
        $sql .= '                  ,[S_仕入伝票HF].[仕入日] ';
        $sql .= '                  ,SUM(CASE WHEN [伝票区分] = 1 THEN -[仕入数量] ELSE [仕入数量] END) AS [前週実績] ';
        $sql .= '              FROM [S_仕入伝票HF] WITH(NOLOCK) ';
        $sql .= '              LEFT JOIN [S_仕入伝票MF] WITH(NOLOCK) ';
        $sql .= '                ON [S_仕入伝票MF].[企業CD] = [S_仕入伝票HF].[企業CD] ';
        $sql .= '               AND [S_仕入伝票MF].[企業伝票番号] = [S_仕入伝票HF].[企業伝票番号] ';
        $sql .= '             WHERE [S_仕入伝票HF].[伝票区分] <> 2 ';
        $sql .= '               AND [S_仕入伝票HF].[企業CD] = :kigyoCode_1 ';
        $sql .= '               AND [S_仕入伝票HF].[店舗CD] = :tenpoCode_1 ';
        $sql .= '               AND [S_仕入伝票HF].[部門CD] = :bumonCode_1 ';
        $sql .= '               AND [仕入日] >= :hacchuSouteiDate ';
        $sql .= '             GROUP BY ';
        $sql .= '                   [S_仕入伝票HF].[企業CD] ';
        $sql .= '                  ,[S_仕入伝票HF].[店舗CD] ';
        $sql .= '                  ,[S_仕入伝票HF].[部門CD] ';
        $sql .= '                  ,[S_仕入伝票HF].[科目CD] ';
        $sql .= '                  ,[S_仕入伝票MF].[企業食材CD] ';
        $sql .= '                  ,[S_仕入伝票HF].[仕入日] ';
        $sql .= '           ) AS [WK_前週実績] ';
        $sql .= '   ON [WK_前週実績].[企業CD] = [WH_発注入力更新2018_実績].[企業CD] ';
        $sql .= '  AND [WK_前週実績].[店舗CD] = [WH_発注入力更新2018_実績].[店舗CD] ';
        $sql .= '  AND [WK_前週実績].[部門CD] = [WH_発注入力更新2018_実績].[部門CD] ';
        $sql .= '  AND [WK_前週実績].[科目CD] = CASE WHEN [WH_発注入力更新2018_実績].[指定科目CD] = 0 ';
        $sql .= '                               THEN [WH_発注入力更新2018_実績].[科目CD] ';
        $sql .= '                               ELSE [WH_発注入力更新2018_実績].[指定科目CD] END ';
        $sql .= '  AND [WK_前週実績].[企業食材CD] = [WH_発注入力更新2018_実績].[企業食材CD] ';
        $sql .= '  AND [WK_前週実績].[仕入日] = CONVERT(VARCHAR, DATEADD(DAY, -7, [WH_発注入力更新2018_実績].[納品日]), 111) ';
        //WHERE句
        $sql .= ' WHERE [WH_発注入力更新2018_実績].[AspitID] = :aspitID ';
        $sql .= '   AND [WH_発注入力更新2018_実績].[作成日時] = :createDateTime ';
        $sql .= '   AND [WH_発注入力更新2018_実績].[企業CD] = :kigyoCode_2 ';
        $sql .= '   AND [WH_発注入力更新2018_実績].[店舗CD] = :tenpoCode_2 ';
        if ($formData['hidZenBumonFlag'] === '0') {
            $sql .= ' AND [WH_発注入力更新2018_実績].[部門CD] = :bumonCode_2 ';
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $date = date_create_immutable($formData['hidHatchuSoteibi']);
        $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode_1', $formData['tenpoCode']);
        $stmt->bindIntValue('tenpoCode_2', $formData['tenpoCode']);
        $stmt->bindIntValue('bumonCode_1', $formData['bumonCode']);
        if ($formData['hidZenBumonFlag'] === '0') {
            $stmt->bindIntValue('bumonCode_2', $formData['bumonCode']);
        }
        $stmt->bindStrValue('hacchuSouteiDate', $date->modify('-7 day')->format('Y/m/d'));
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [G_振替F]の存在チェック
     *
     * @param array $formData
     * @return bool True:存在する  False: 存在しない
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function checkExistTransferFile(array $formData): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1 *
  FROM [G_振替F] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
   AND [振替日] >= :hacchuSouteiDate
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $date = date_create_immutable($formData['hidHatchuSoteibi']);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('hacchuSouteiDate', $date->modify('-7 day')->format('Y/m/d'));

        return $stmt->selectExistData();
    }

    /**
     * 振替伝票分の実績を更新
     *
     * @param array  $formData
     * @param string $createDateTime 作成日時
     * @param bool   $isTransferTo   True: 振替先  False: 振替元
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function updateWorkByTransferData(array $formData, string $createDateTime, bool $isTransferTo)
    {
        //SQL構築
        $sql = ' UPDATE [WH_発注入力更新2018_実績] ';
        $sql .= '   SET ';
        if ($formData['hidZenshuJissekiHyojiKubun'] === '1' && $formData['hacchuAmountPattern'] === '0') {
            $sql .= ' [WH_発注入力更新2018_実績].[発注量] = CASE WHEN [更新ﾌﾗｸﾞ] = 1 ';
            $sql .= '                                       THEN CASE WHEN [発注量] IS NULL AND [WK_前週実績].[前週実績] IS NULL THEN NULL ';
            $sql .= '                                            ELSE CASE WHEN [発注量] IS NULL THEN [WK_前週実績].[前週実績] ';
            $sql .= '                                                 ELSE [発注量] + ISNULL([WK_前週実績].[前週実績], 0) ';
            $sql .= '                                                 END ';
            $sql .= '                                            END ';
            $sql .= '                                       ELSE [検索時発注量] ';
            $sql .= '                                       END ';
            if ($formData['previousWeekJissekiDisplayFlag'] === '1') {
                $sql .= ' , ';
            }
        }
        if ($formData['previousWeekJissekiDisplayFlag'] === '1') {
            //前週実績を表示する場合
            $sql .= ' [WH_発注入力更新2018_実績].[前週実績] = [WH_発注入力更新2018_実績].[前週実績] + ISNULL([WK_前週実績].[前週実績], 0) ';
        }
        //FROM句
        $sql .= ' FROM [WH_発注入力更新2018_実績] WITH(NOLOCK) ';
        $sql .= ' LEFT JOIN ( ';
        $sql .= '            SELECT [WK_振替実績].[企業CD] ';
        $sql .= '                  ,[WK_振替実績].[店舗CD] ';
        $sql .= '                  ,[WK_振替実績].[部門CD] ';
        $sql .= '                  ,[WK_振替実績].[科目CD] ';
        $sql .= '                  ,[WK_振替実績].[企業食材CD] ';
        $sql .= '                  ,[WK_振替実績].[振替日] ';
        $sql .= '                  ,SUM([WK_振替実績].[数量]) AS [前週実績] ';
        $sql .= '              FROM ( ';
        $sql .= '                    SELECT [G_振替F].[企業CD] ';
        if ($isTransferTo) {
            $sql .= '                          ,[G_振替F].[振替先店舗CD] AS [店舗CD] ';
            $sql .= '                          ,[G_振替F].[振替先部門CD] AS [部門CD] ';
        } else {
            $sql .= '                          ,[G_振替F].[振替元店舗CD] AS [店舗CD] ';
            $sql .= '                          ,[G_振替F].[振替元部門CD] AS [部門CD] ';
        }
        $sql .= '                          ,[G_振替F].[科目CD] ';
        $sql .= '                          ,[G_振替F].[企業食材CD] ';
        $sql .= '                          ,[G_振替F].[振替日] ';
        if ($isTransferTo) {
            $sql .= '                          ,SUM([振替数量]) AS [数量] ';
        } else {
            $sql .= '                          ,-SUM([振替数量]) AS [数量] ';
        }
        $sql .= '                      FROM [G_振替F] WITH(NOLOCK) ';
        $sql .= '                     WHERE [G_振替F].[企業CD] = :kigyoCode_1 ';
        if ($isTransferTo) {
            $sql .= '                       AND [G_振替F].[振替先店舗CD] = :tenpoCode_1 ';
            $sql .= '                       AND [G_振替F].[振替先部門CD] = :bumonCode_1 ';
        } else {
            $sql .= '                       AND [G_振替F].[振替元店舗CD] = :tenpoCode_1 ';
            $sql .= '                       AND [G_振替F].[振替元部門CD] = :bumonCode_1 ';
        }
        $sql .= '                       AND [G_振替F].[振替日] = :hacchuSouteiDate ';
        $sql .= '                     GROUP BY ';
        $sql .= '                           [G_振替F].[企業CD] ';
        if ($isTransferTo) {
            $sql .= '                          ,[G_振替F].[振替先店舗CD] ';
            $sql .= '                          ,[G_振替F].[振替先部門CD] ';
        } else {
            $sql .= '                          ,[G_振替F].[振替元店舗CD] ';
            $sql .= '                          ,[G_振替F].[振替元部門CD] ';
        }
        $sql .= '                          ,[G_振替F].[科目CD] ';
        $sql .= '                          ,[G_振替F].[企業食材CD] ';
        $sql .= '                          ,[G_振替F].[振替日] ';
        $sql .= '                   ) AS [WK_振替実績] ';
        $sql .= '             GROUP BY ';
        $sql .= '                   [WK_振替実績].[企業CD] ';
        $sql .= '                  ,[WK_振替実績].[店舗CD] ';
        $sql .= '                  ,[WK_振替実績].[部門CD] ';
        $sql .= '                  ,[WK_振替実績].[科目CD] ';
        $sql .= '                  ,[WK_振替実績].[企業食材CD] ';
        $sql .= '                  ,[WK_振替実績].[振替日] ';
        $sql .= '           ) AS [WK_前週実績] ';
        $sql .= '   ON [WK_前週実績].[企業CD] = [WH_発注入力更新2018_実績].[企業CD] ';
        $sql .= '  AND [WK_前週実績].[店舗CD] = [WH_発注入力更新2018_実績].[店舗CD] ';
        $sql .= '  AND [WK_前週実績].[部門CD] = [WH_発注入力更新2018_実績].[部門CD] ';
        $sql .= '  AND [WK_前週実績].[科目CD] = CASE WHEN [WH_発注入力更新2018_実績].[指定科目CD] = 0 ';
        $sql .= '                               THEN [WH_発注入力更新2018_実績].[科目CD] ';
        $sql .= '                               ELSE [WH_発注入力更新2018_実績].[指定科目CD] END ';
        $sql .= '  AND [WK_前週実績].[企業食材CD] = [WH_発注入力更新2018_実績].[企業食材CD] ';
        $sql .= '  AND [WK_前週実績].[振替日] = CONVERT(VARCHAR, DATEADD(DAY, -7, [WH_発注入力更新2018_実績].[納品日]), 111) ';
        //WHERE句
        $sql .= ' WHERE [WH_発注入力更新2018_実績].[AspitID] = :aspitID ';
        $sql .= '   AND [WH_発注入力更新2018_実績].[作成日時] = :createDateTime ';
        $sql .= '   AND [WH_発注入力更新2018_実績].[企業CD] = :kigyoCode_2 ';
        $sql .= '   AND [WH_発注入力更新2018_実績].[店舗CD] = :tenpoCode_2 ';
        if ($formData['hidZenBumonFlag'] === '0') {
            $sql .= ' AND [WH_発注入力更新2018_実績].[部門CD] = :bumonCode_2 ';
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $date = date_create_immutable($formData['hidHatchuSoteibi']);
        $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode_1', $formData['tenpoCode']);
        $stmt->bindIntValue('tenpoCode_2', $formData['tenpoCode']);
        $stmt->bindIntValue('bumonCode_1', $formData['bumonCode']);
        if ($formData['hidZenBumonFlag'] === '0') {
            $stmt->bindIntValue('bumonCode_2', $formData['bumonCode']);
        }
        $stmt->bindStrValue('hacchuSouteiDate', $date->modify('-7 day')->format('Y/m/d'));
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 発注量、金額、前週実績の更新
     *
     * @param array  $formData
     * @param string $createDateTime 作成日時
     * @param string $priceRate      掛率
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function updateWorkByPriceRate(array $formData, string $createDateTime, string $priceRate)
    {
        //SQL構築
        $sql = '';
        $sql .= 'UPDATE [WH_発注入力更新2018_実績] ';
        $sql .= '   SET ';
        if ($formData['hidZenshuJissekiHyojiKubun'] === '1' && $formData['hacchuAmountPattern'] === '0') {
            //前週同曜日実績を自動表示する かつ 発注支援機能を使用しない とき
            //発注元量 = 0 かつ 発注締済量 = 0 の場合のみ前週値をセット それ以外は自動表示しない場合と同じ取得値をセット
            $sql .= ' [WH_発注入力更新2018_実績].[発注量] = CASE WHEN [更新ﾌﾗｸﾞ] = 1 ';
            $sql .= '                                       THEN CASE WHEN [発注量] IS NULL THEN NULL ';
            $sql .= '                                            ELSE CASE WHEN ISNULL([入数], 0) = 0 THEN 0 ';
            $sql .= '                                                 ELSE ROUND(ROUND(ISNULL([発注量], 0) / 入数 + 0.49, 0) * :priceRate_1, 0) ';
            $sql .= '                                                 END ';
            $sql .= '                                            END ';
            $sql .= '                                       ELSE [検索時発注量] END ';
            $sql .= ',[WH_発注入力更新2018_実績].[金額]   = CASE WHEN [更新ﾌﾗｸﾞ] = 1 ';
            $sql .= '                                       THEN CASE WHEN ISNULL([入数], 0) = 0 THEN 0 ';
            $sql .= '                                            ELSE ROUND(ROUND(ROUND(ISNULL([発注量], 0) / 入数 + 0.49, 0) * :priceRate_2, 0) * [入数] * [単価] + 0.49, 0) END ';
            $sql .= '                                       ELSE ROUND(ISNULL([検索時発注量], 0) * [入数] * [単価] + 0.49, 0) END ';
            //検索時発注量 <> 発注量の場合、1 をセットする
            $sql .= ',[WH_発注入力更新2018_実績].[更新ﾌﾗｸﾞ] = CASE WHEN [WH_発注入力更新2018_実績].[更新ﾌﾗｸﾞ] = 1 AND (ISNULL([発注量], 0) > 0) THEN 1 ELSE 0 END ';
            if ($formData['previousWeekJissekiDisplayFlag'] === '1') {
                $sql .= ',';
            }
        }
        if ($formData['previousWeekJissekiDisplayFlag'] === '1') {
            //前週実績を表示する場合
            $sql .= '[WH_発注入力更新2018_実績].[前週実績] = CASE WHEN ISNULL([入数], 0) = 0 THEN 0 ELSE ISNULL([WH_発注入力更新2018_実績].[前週実績] / 入数, 0) END ';
        }
        $sql .= ' FROM [WH_発注入力更新2018_実績] WITH(NOLOCK) ';
        $sql .= <<<PARTS
INNER JOIN [WH_発注入力更新2018] WITH(NOLOCK)
   ON [WH_発注入力更新2018_実績].[作成日時] = [WH_発注入力更新2018].[作成日時]
  AND [WH_発注入力更新2018_実績].[AspitID] = [WH_発注入力更新2018].[AspitID]
  AND [WH_発注入力更新2018_実績].[企業CD] = [WH_発注入力更新2018].[企業CD]
  AND [WH_発注入力更新2018_実績].[店舗CD] = [WH_発注入力更新2018].[店舗CD]
  AND [WH_発注入力更新2018_実績].[部門CD] = [WH_発注入力更新2018].[部門CD]
  AND [WH_発注入力更新2018_実績].[納品日] = [WH_発注入力更新2018].[納品日]
  AND [WH_発注入力更新2018_実績].[指定科目CD] = [WH_発注入力更新2018].[指定科目CD]
  AND [WH_発注入力更新2018_実績].[企業食材CD] = [WH_発注入力更新2018].[企業食材CD]
  AND [WH_発注入力更新2018_実績].[仕入先CD] = [WH_発注入力更新2018].[仕入先CD]
  AND [WH_発注入力更新2018_実績].[配送部門CD] = [WH_発注入力更新2018].[配送部門CD]
  AND [WH_発注入力更新2018_実績].[配送ﾊﾟﾀｰﾝCD] = [WH_発注入力更新2018].[配送ﾊﾟﾀｰﾝCD]
PARTS;
        $sql .= ' WHERE [WH_発注入力更新2018_実績].[作成日時] = :createDateTime ';
        $sql .= '   AND [WH_発注入力更新2018_実績].[AspitID] = :aspitID ';
        $sql .= '   AND [WH_発注入力更新2018_実績].[企業CD] = :kigyoCode ';
        $sql .= '   AND [WH_発注入力更新2018_実績].[店舗CD] = :tenpoCode ';
        if ($formData['hidZenBumonFlag'] === '0') {
            $sql .= ' AND [WH_発注入力更新2018_実績].[部門CD] = :bumonCode ';
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($formData['hidZenshuJissekiHyojiKubun'] === '1' && $formData['hacchuAmountPattern'] === '0') {
            $stmt->bindDecValue('priceRate_1', $priceRate);
            $stmt->bindDecValue('priceRate_2', $priceRate);
        }
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $formData['tenpoCode']);
        if ($formData['hidZenBumonFlag'] === '0') {
            $stmt->bindIntValue('bumonCode', $formData['bumonCode']);
        }
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 前回発注日、前回実績の更新
     *
     * @param array  $formData
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function updateWorkByPreviousData(array $formData, string $createDateTime)
    {
        //SQL構築（前回発注日の更新）
        $sql = <<<SQL
UPDATE [WH_発注入力更新2018_実績]
   SET [WH_発注入力更新2018_実績].[前回発注日] = [前回発注].[前回発注日]
  FROM [WH_発注入力更新2018_実績] WITH(NOLOCK)
  LEFT JOIN (
             SELECT [企業CD]
                   ,[店舗CD]
                   ,[部門CD]
                   ,[科目CD]
                   ,[企業食材CD]
                   ,[仕入先CD]
                   ,[本部配送部門CD]
                   ,[配送ﾊﾟﾀｰﾝCD]
                   ,[発注締ﾌﾗｸﾞ]
                   ,MAX([発注日]) AS [前回発注日]
               FROM [H_発注F] WITH(NOLOCK)
              GROUP BY
                   [企業CD]
                  ,[店舗CD]
                  ,[部門CD]
                  ,[科目CD]
                  ,[企業食材CD]
                  ,[仕入先CD]
                  ,[本部配送部門CD]
                  ,[配送ﾊﾟﾀｰﾝCD]
                  ,[発注締ﾌﾗｸﾞ]
  ) AS [前回発注]
    ON [前回発注].[企業CD] = [WH_発注入力更新2018_実績].[企業CD]
   AND [前回発注].[店舗CD] = [WH_発注入力更新2018_実績].[店舗CD]
   AND [前回発注].[部門CD] = [WH_発注入力更新2018_実績].[部門CD]
   AND [前回発注].[科目CD] = CASE WHEN [WH_発注入力更新2018_実績].[指定科目CD] = [WH_発注入力更新2018_実績].[科目CD]
                             THEN 0 ELSE [WH_発注入力更新2018_実績].[指定科目CD] END
   AND [前回発注].[企業食材CD] = [WH_発注入力更新2018_実績].[企業食材CD]
   AND [前回発注].[仕入先CD] = [WH_発注入力更新2018_実績].[仕入先CD]
   AND [前回発注].[本部配送部門CD] = [WH_発注入力更新2018_実績].[配送部門CD]
   AND [前回発注].[配送ﾊﾟﾀｰﾝCD] = [WH_発注入力更新2018_実績].[配送ﾊﾟﾀｰﾝCD]
   AND [前回発注].[発注締ﾌﾗｸﾞ] = 1
 WHERE [WH_発注入力更新2018_実績].[作成日時] = :createDateTime
   AND [WH_発注入力更新2018_実績].[AspitID] = :aspitID
   AND [WH_発注入力更新2018_実績].[企業CD] = :kigyoCode
   AND [WH_発注入力更新2018_実績].[店舗CD] = :tenpoCode
SQL;
        if ($formData['hidZenBumonFlag'] === '0') {
            $sql .= ' AND [WH_発注入力更新2018_実績].[部門CD] = :bumonCode ';
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('tenpoCode', $formData['tenpoCode']);
        $stmt->bindStrValue('bumonCode', $formData['bumonCode']);
        //SQL実行
        $stmt->executeSql();

        //SQL構築（前回実績の更新）
        $sql = <<<SQL
UPDATE [WH_発注入力更新2018_実績]
   SET [WH_発注入力更新2018_実績].[前回実績] = ISNULL([WK_前回発注量].[前回発注数量], 0)
  FROM [WH_発注入力更新2018_実績] WITH(NOLOCK)
  LEFT JOIN (
             SELECT [企業CD]
                   ,[店舗CD]
                   ,[部門CD]
                   ,[科目CD]
                   ,[企業食材CD]
                   ,[仕入先CD]
                   ,[本部配送部門CD]
                   ,[配送ﾊﾟﾀｰﾝCD]
                   ,[発注締ﾌﾗｸﾞ]
                   ,[発注日] AS [前回発注日]
                   ,SUM([発注数量]) AS [前回発注数量]
               FROM [H_発注F] WITH(NOLOCK)
              GROUP BY
                    [企業CD]
                   ,[店舗CD]
                   ,[部門CD]
                   ,[科目CD]
                   ,[企業食材CD]
                   ,[仕入先CD]
                   ,[本部配送部門CD]
                   ,[配送ﾊﾟﾀｰﾝCD]
                   ,[発注締ﾌﾗｸﾞ]
                   ,[発注日]
  ) AS [WK_前回発注量]
    ON [WK_前回発注量].[企業CD] = [WH_発注入力更新2018_実績].[企業CD]
   AND [WK_前回発注量].[店舗CD] = [WH_発注入力更新2018_実績].[店舗CD]
   AND [WK_前回発注量].[部門CD] = [WH_発注入力更新2018_実績].[部門CD]
   AND [WK_前回発注量].[科目CD] = CASE WHEN [WH_発注入力更新2018_実績].[指定科目CD] = [WH_発注入力更新2018_実績].[科目CD]
                                  THEN 0 ELSE [WH_発注入力更新2018_実績].[指定科目CD] END
   AND [WK_前回発注量].[企業食材CD] = [WH_発注入力更新2018_実績].[企業食材CD]
   AND [WK_前回発注量].[仕入先CD] = [WH_発注入力更新2018_実績].[仕入先CD]
   AND [WK_前回発注量].[本部配送部門CD] = [WH_発注入力更新2018_実績].[配送部門CD]
   AND [WK_前回発注量].[配送ﾊﾟﾀｰﾝCD] = [WH_発注入力更新2018_実績].[配送ﾊﾟﾀｰﾝCD]
   AND [WK_前回発注量].[発注締ﾌﾗｸﾞ] = 1
   AND [WK_前回発注量].[前回発注日] = [WH_発注入力更新2018_実績].[前回発注日]
 WHERE [WH_発注入力更新2018_実績].[作成日時] = :createDateTime
   AND [WH_発注入力更新2018_実績].[AspitID] = :aspitID
   AND [WH_発注入力更新2018_実績].[企業CD] = :kigyoCode
   AND [WH_発注入力更新2018_実績].[店舗CD] = :tenpoCode
SQL;
        if ($formData['hidZenBumonFlag'] === '0') {
            $sql .= ' AND [WH_発注入力更新2018_実績].[部門CD] = :bumonCode ';
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('tenpoCode', $formData['tenpoCode']);
        $stmt->bindStrValue('bumonCode', $formData['bumonCode']);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 摘要関連項目の更新処理（実績と小分け追加行）
     *
     * @param array  $formData
     * @param string $createDateTime [WH_発注入力_入力更新].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function updateWorkForSummaryData(array $formData, string $createDateTime)
    {
        //SQL構築（実績）
        $sql = <<<SQL
UPDATE [WH_発注入力更新2018_実績]
   SET [WH_発注入力更新2018_実績].[摘要区分] = ISNULL([WK_摘要管理].[摘要区分], 0)
      ,[WH_発注入力更新2018_実績].[摘要CD] = ISNULL([WK_摘要].[摘要CD], 0)
      ,[WH_発注入力更新2018_実績].[摘要文言] = ISNULL([WK_摘要].[摘要文言], '')
  FROM [WH_発注入力更新2018_実績] WITH(NOLOCK)
  LEFT JOIN (
       SELECT [企業CD]
             ,[仕入先CD]
             ,[摘要区分]
         FROM [M_摘要管理] WITH(NOLOCK)
  ) AS [WK_摘要管理]
    ON [WK_摘要管理].[企業CD] = [WH_発注入力更新2018_実績].[企業CD]
   AND [WK_摘要管理].[仕入先CD] = [WH_発注入力更新2018_実績].[仕入先CD]
  LEFT JOIN (
       SELECT DISTINCT
              [H_発注F].[企業CD]
             ,[H_発注F].[店舗CD]
             ,[H_発注F].[部門CD]
             ,[H_発注F].[納品日]
             ,[H_発注F].[科目CD]
             ,[H_発注F].[企業食材CD]
             ,[H_発注F].[仕入先CD]
             ,[H_発注F].[配送ﾊﾟﾀｰﾝCD]
             ,[H_発注F].[発注締ﾌﾗｸﾞ]
             ,[H_発注F].[摘要CD]
             ,[H_発注F].[摘要文言]
             ,[H_発注F].[実施日]
         FROM [H_発注F] WITH(NOLOCK)
  ) AS [WK_摘要]
    ON [WK_摘要].[企業CD] = [WH_発注入力更新2018_実績].[企業CD]
   AND [WK_摘要].[店舗CD] = [WH_発注入力更新2018_実績].[店舗CD]
   AND [WK_摘要].[部門CD] = [WH_発注入力更新2018_実績].[部門CD]
   AND [WK_摘要].[納品日] = [WH_発注入力更新2018_実績].[納品日]
   AND [WK_摘要].[科目CD] = [WH_発注入力更新2018_実績].[指定科目CD]
   AND [WK_摘要].[科目CD] = CASE WHEN [WH_発注入力更新2018_実績].[指定科目CD] = [WH_発注入力更新2018_実績].[科目CD]
                            THEN 0 ELSE [WH_発注入力更新2018_実績].[指定科目CD] END
   AND [WK_摘要].[企業食材CD] = [WH_発注入力更新2018_実績].[企業食材CD]
   AND [WK_摘要].[仕入先CD] = [WH_発注入力更新2018_実績].[仕入先CD]
   AND [WK_摘要].[配送ﾊﾟﾀｰﾝCD] = [WH_発注入力更新2018_実績].[配送ﾊﾟﾀｰﾝCD]
   AND [WK_摘要].[実施日] = [WH_発注入力更新2018_実績].[使用日]
   AND [WK_摘要].[発注締ﾌﾗｸﾞ] = 0
 WHERE [WH_発注入力更新2018_実績].[作成日時] = :createDateTime
   AND [WH_発注入力更新2018_実績].[AspitID] = :aspitID
   AND [WH_発注入力更新2018_実績].[企業CD] = :kigyoCode
   AND [WH_発注入力更新2018_実績].[店舗CD] = :tenpoCode
SQL;
        if ($formData['hidZenBumonFlag'] === '0') {
            $sql .= ' AND [WH_発注入力更新2018_実績].[部門CD] = :bumonCode ';
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $formData['tenpoCode']);
        if ($formData['hidZenBumonFlag'] === '0') {
            $stmt->bindIntValue('bumonCode', $formData['bumonCode']);
        }
        //SQL実行
        $stmt->executeSql();

        //SQL構築（小分け追加行）
        $sql = <<<SQL
UPDATE [WH_発注入力更新2018_小分け追加行]
   SET [WH_発注入力更新2018_小分け追加行].[摘要CD] = [WH_発注入力更新2018_実績].[摘要CD]
      ,[WH_発注入力更新2018_小分け追加行].[摘要文言] = [WH_発注入力更新2018_実績].[摘要文言]
  FROM [WH_発注入力更新2018_実績] WITH(NOLOCK)
 WHERE [WH_発注入力更新2018_小分け追加行].[作成日時] = :createDateTime
   AND [WH_発注入力更新2018_小分け追加行].[AspitID] = :aspitID
   AND [WH_発注入力更新2018_小分け追加行].[作成日時] = [WH_発注入力更新2018_実績].[作成日時]
   AND [WH_発注入力更新2018_小分け追加行].[AspitID] = [WH_発注入力更新2018_実績].[AspitID]
   AND [WH_発注入力更新2018_小分け追加行].[企業CD] = [WH_発注入力更新2018_実績].[企業CD]
   AND [WH_発注入力更新2018_小分け追加行].[店舗CD] = [WH_発注入力更新2018_実績].[店舗CD]
   AND [WH_発注入力更新2018_小分け追加行].[部門CD] = [WH_発注入力更新2018_実績].[部門CD]
   AND [WH_発注入力更新2018_小分け追加行].[納品日] = [WH_発注入力更新2018_実績].[納品日]
   AND [WH_発注入力更新2018_小分け追加行].[指定科目CD] = [WH_発注入力更新2018_実績].[指定科目CD]
   AND [WH_発注入力更新2018_小分け追加行].[企業食材CD] = [WH_発注入力更新2018_実績].[企業食材CD]
   AND [WH_発注入力更新2018_小分け追加行].[仕入先CD] = [WH_発注入力更新2018_実績].[仕入先CD]
   AND [WH_発注入力更新2018_小分け追加行].[配送部門CD] = [WH_発注入力更新2018_実績].[配送部門CD]
   AND [WH_発注入力更新2018_小分け追加行].[配送ﾊﾟﾀｰﾝCD] = [WH_発注入力更新2018_実績].[配送ﾊﾟﾀｰﾝCD]
   AND [WH_発注入力更新2018_小分け追加行].[使用日] = [WH_発注入力更新2018_実績].[使用日]
SQL;
        if ($formData['hidZenBumonFlag'] === '0') {
            $sql .= ' AND [WH_発注入力更新2018_小分け追加行].[部門CD] = :bumonCode ';
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        if ($formData['hidZenBumonFlag'] === '0') {
            $stmt->bindIntValue('bumonCode', $formData['bumonCode']);
        }
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 発注支援関連項目の更新
     *
     * @param array  $formData
     * @param string $createDateTime [WH_発注入力_入力更新].[作成日時]
     * @param string $ceilFlag [M_発注ｺﾝﾄﾛｰﾙ].[発注支援方式_発注点発注方式_小数以下切上フラグ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function updateWorkForSupportData(array $formData, string $createDateTime, string $ceilFlag)
    {
        //SQL構築【１．発注支援関連項目の更新】
        $sql = 'UPDATE [WH_発注入力更新2018] ';
        $sql .= <<<PARTS
   SET
       [WH_発注入力更新2018].[自動計算分] = CASE WHEN [WK_自動計算].[発注点] >= [WK_自動計算].[棚卸数]
                                            THEN CASE WHEN [WK_自動計算].[発注支援計算方法] = 3 OR [WK_自動計算].[発注支援計算方法] = 6
                                                 THEN [WK_自動計算].[適正在庫数] - [WK_自動計算].[棚卸数]
                                                 WHEN [WK_自動計算].[発注支援計算方法] = 4
                                                 THEN [WK_自動計算].[定量数]
                                                 ELSE 0 END
                                            ELSE 0 END
      ,[WH_発注入力更新2018].[在庫数] = [WK_自動計算].[棚卸数]
      ,[WH_発注入力更新2018].[発注方法] = CASE WHEN [WK_自動計算].[発注支援計算方法] = 3
                                          THEN '適正(発注点)'
                                          WHEN [WK_自動計算].[発注支援計算方法] = 4
                                          THEN '定量(発注点)'
                                          WHEN [WK_自動計算].[発注支援計算方法] = 6
                                          THEN '発注点=適正在庫'
                                          ELSE '' END
      ,[WH_発注入力更新2018].[発注点] = [WK_自動計算].[発注点]
      ,[WH_発注入力更新2018].[適正在庫] = [WK_自動計算].[適正在庫数]
      ,[WH_発注入力更新2018].[定量数] = [WK_自動計算].[定量数]
  FROM [WH_発注入力更新2018] WITH(NOLOCK)
PARTS;
        $sql .= ' LEFT JOIN ( ';
        $sql .= '      SELECT [TMP_発注入力].[企業食材CD] ';
        $sql .= '            ,[TMP_発注入力].[納品日] ';
        $sql .= '            ,ISNULL([TMP_食材管理設定].[発注支援計算方法], 0) AS [発注支援計算方法] ';
        $sql .= '            ,ISNULL([TMP_食材管理設定].[発注点], 0) AS [発注点] ';
        $sql .= '            ,ISNULL([TMP_食材管理設定].[適正在庫数], 0) AS [適正在庫数] ';
        $sql .= '            ,ISNULL([TMP_食材管理設定].[発注定量], 0) AS [定量数] ';
        $sql .= '            ,[TMP_棚卸].[棚卸数] ';
        $sql .= '        FROM [WH_発注入力更新2018] AS [TMP_発注入力] WITH(NOLOCK) ';
        $sql .= '        LEFT JOIN ( ';
        $sql .= '             SELECT [M_食材管理設定].[企業食材CD] ';
        $sql .= '                   ,[M_食材管理設定].[発注支援計算方法] ';
        $sql .= '                   ,[M_食材管理設定].[発注点] ';
        $sql .= '                   ,[M_食材管理設定].[適正在庫数] ';
        $sql .= '                   ,[M_食材管理設定].[発注定量_単価単位] AS [発注定量] ';
        $sql .= '               FROM [M_食材管理設定] WITH(NOLOCK) ';
        $sql .= '              WHERE [M_食材管理設定].[企業CD] = :kigyoCode_1 ';
        switch ($formData['hacchuAmountSettingKubun']) {
            case '1': //業態設定を使用する
                $sql .= '        AND [M_食材管理設定].[業態CD] = ( SELECT [業態CD] FROM [M_店舗] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode_2 AND [店舗CD] = :tenpoCode_1) ';
                $sql .= '        AND [M_食材管理設定].[店舗CD] = 0 ';
                break;
            case '2': //店舗設定を使用する
                $sql .= '        AND [M_食材管理設定].[業態CD] = 0 ';
                $sql .= '        AND [M_食材管理設定].[店舗CD] = :tenpoCode_1 ';
        }
        $sql .= '                AND [M_食材管理設定].[発注点数量ﾊﾟﾀｰﾝCD] = :patternCode ';
        $sql .= '             ) AS [TMP_食材管理設定] ';
        $sql .= '          ON [TMP_食材管理設定].[企業食材CD] = [TMP_発注入力].[企業食材CD] ';
        //TMP_棚卸
        $sql .= '        LEFT JOIN ( ';
        $sql .= '            SELECT [G_棚卸F].[部門CD] ';
        $sql .= '                  ,[G_棚卸F].[企業食材CD] ';
        $sql .= '                  ,[G_棚卸F].[棚卸数] ';
        $sql .= '              FROM [G_棚卸F] WITH(NOLOCK) ';
        $sql .= '             WHERE [企業CD] = :kigyoCode_3 ';
        $sql .= '               AND [店舗CD] = :tenpoCode_2 ';
        $sql .= '               AND [年月日] = :tanaoroshiDate ';
        $sql .= '      ) AS [TMP_棚卸] ';
        $sql .= '      ON [TMP_棚卸].[企業食材CD] = [TMP_発注入力].[企業食材CD] ';
        $sql .= '     AND [TMP_棚卸].[部門CD] = [TMP_発注入力].[部門CD] ';
        $sql .= ' WHERE [TMP_発注入力].[作成日時] = :createDateTime_1 ';
        $sql .= '   AND [TMP_発注入力].[AspitID] = :aspitID_1 ';
        $sql .= ' ) AS [WK_自動計算] ';
        $sql .= ' ON [WK_自動計算].[企業食材CD] = [WH_発注入力更新2018].[企業食材CD] ';
        $sql .= 'AND [WK_自動計算].[納品日] = [WH_発注入力更新2018].[納品日] ';
        //WHERE句
        $sql .= ' WHERE [WH_発注入力更新2018].[作成日時] = :createDateTime_2 ';
        $sql .= '   AND [WH_発注入力更新2018].[AspitID] = :aspitID_2 ';
        $sql .= '   AND [WH_発注入力更新2018].[企業CD] = :kigyoCode_4 ';
        $sql .= '   AND [WH_発注入力更新2018].[店舗CD] = :tenpoCode_3 ';
        $sql .= '   AND [WH_発注入力更新2018].[部門CD] = :bumonCode ';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
        if ($formData['hacchuAmountSettingKubun'] === '1') { //業態設定を使用する
            $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        }
        $stmt->bindIntValue('kigyoCode_3', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode_4', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode_1', $formData['tenpoCode']);
        $stmt->bindIntValue('tenpoCode_2', $formData['tenpoCode']);
        $stmt->bindIntValue('tenpoCode_3', $formData['tenpoCode']);
        $stmt->bindIntValue('patternCode', $formData['hacchuAmountPattern']);
        $stmt->bindStrValue('tanaoroshiDate', $formData['tanaoroshiDate']);
        $stmt->bindIntValue('bumonCode', $formData['bumonCode']);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('createDateTime_2', $createDateTime);
        $stmt->bindStrValue('aspitID_1', $this->getAspitID());
        $stmt->bindStrValue('aspitID_2', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();

        //SQL構築【２－１．発注量と金額の自動計算を行う（実績）】
        $sql = <<<SQL
UPDATE [WH_発注入力更新2018_実績]
   SET [WH_発注入力更新2018_実績].[発注量] = CASE WHEN [WH_発注入力更新2018].[発注点] >= [WH_発注入力更新2018].[在庫数]
                                        THEN CASE WHEN ___HACCHU_AMOUNT___ = 0 THEN NULL
                                             ELSE ___HACCHU_AMOUNT___ END
                                        ELSE NULL END
      ,[WH_発注入力更新2018_実績].[金額] = CASE WHEN [WH_発注入力更新2018].[発注点] >= [WH_発注入力更新2018].[在庫数]
                                      THEN ROUND(___HACCHU_AMOUNT___ * [WH_発注入力更新2018].[入数] * [WH_発注入力更新2018].[単価] + 0.49, 0)
                                      ELSE 0 END
  FROM [WH_発注入力更新2018] WITH(NOLOCK)
 WHERE [WH_発注入力更新2018].[作成日時] = :createDateTime
   AND [WH_発注入力更新2018].[AspitID] = :aspitID
   AND [WH_発注入力更新2018].[企業CD] = :kigyoCode
   AND [WH_発注入力更新2018].[店舗CD] = :tenpoCode
   AND [WH_発注入力更新2018].[部門CD] = :bumonCode
   AND [WH_発注入力更新2018].[在庫数] IS NOT NULL
   AND [WH_発注入力更新2018].[発注方法] <> ''
   AND [WH_発注入力更新2018].[作成日時] = [WH_発注入力更新2018_実績].[作成日時]
   AND [WH_発注入力更新2018].[AspitID] = [WH_発注入力更新2018_実績].[AspitID]
   AND [WH_発注入力更新2018].[企業CD] = [WH_発注入力更新2018_実績].[企業CD]
   AND [WH_発注入力更新2018].[店舗CD] = [WH_発注入力更新2018_実績].[店舗CD]
   AND [WH_発注入力更新2018].[部門CD] = [WH_発注入力更新2018_実績].[部門CD]
   AND [WH_発注入力更新2018].[納品日] = [WH_発注入力更新2018_実績].[納品日]
   AND [WH_発注入力更新2018].[指定科目CD] = [WH_発注入力更新2018_実績].[指定科目CD]
   AND [WH_発注入力更新2018].[企業食材CD] = [WH_発注入力更新2018_実績].[企業食材CD]
   AND [WH_発注入力更新2018].[仕入先CD] = [WH_発注入力更新2018_実績].[仕入先CD]
   AND [WH_発注入力更新2018].[配送部門CD] = [WH_発注入力更新2018_実績].[配送部門CD]
   AND [WH_発注入力更新2018].[配送ﾊﾟﾀｰﾝCD] = [WH_発注入力更新2018_実績].[配送ﾊﾟﾀｰﾝCD]
SQL;
        if ($formData['overwriteCheckbox'] !== '1') {
            $sql .= ' AND ISNULL([WH_発注入力更新2018_実績].[検索時発注量], 0) = 0 ';
        }
        // 数量項目の算出方法を置換する
        $sqlHacchuAmount1 = 'ROUND([WH_発注入力更新2018].[自動計算分] / [WH_発注入力更新2018].[入数] + 0.49, 0)';
        $sqlHacchuAmount2 = '[dbo].[fn_金額計算_小数端数処理]([WH_発注入力更新2018].[自動計算分] / [WH_発注入力更新2018].[入数], 2, 2)';
        
        if ($ceilFlag === '1') {
            $sql = str_replace('___HACCHU_AMOUNT___', $sqlHacchuAmount1, $sql);
        } else {
            $sql = str_replace('___HACCHU_AMOUNT___', 'CASE WHEN [WH_発注入力更新2018].[小数発注ﾌﾗｸﾞ_ﾃｷｽﾄﾎﾞｯｸｽ] = 1 THEN ' . $sqlHacchuAmount2 . ' ELSE ' . $sqlHacchuAmount1 . ' END', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $formData['tenpoCode']);
        $stmt->bindIntValue('bumonCode', $formData['bumonCode']);
        //SQL実行
        $stmt->executeSql();

        //SQL構築【３．自動計算が行われたレコードに更新ﾌﾗｸﾞを立てる】
        $sql = <<<SQL
UPDATE [WH_発注入力更新2018_実績]
   SET [WH_発注入力更新2018_実績].[更新ﾌﾗｸﾞ] = 1
 WHERE [WH_発注入力更新2018_実績].[作成日時] = :createDateTime
   AND [WH_発注入力更新2018_実績].[AspitID] = :aspitID
   AND [WH_発注入力更新2018_実績].[企業CD] = :kigyoCode
   AND [WH_発注入力更新2018_実績].[店舗CD] = :tenpoCode
   AND [WH_発注入力更新2018_実績].[部門CD] = :bumonCode
   AND ISNULL([WH_発注入力更新2018_実績].[検索時発注量], 0) <> ISNULL([WH_発注入力更新2018_実績].[発注量], 0)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $formData['tenpoCode']);
        $stmt->bindIntValue('bumonCode', $formData['bumonCode']);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 明細表示用データをワークからPagingItemとして取得する
     *
     * @param array      $formData
     * @param string     $createDateTime
     * @param PagingItem $pagingData  ページネーション用
     * @param bool       $useFavorite 発注入力お気に入り機能使用有無
     * @return PagingItem
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function selectWorkPagingItem(array $formData, string $createDateTime, PagingItem $pagingData, bool $useFavorite): PagingItem
    {
        //SQL構築（明細表示制御のため、項目ID 1 ～ 33 の項目には項目IDを別名として持たせる）
        //・ 1：OB設定
        //・ 2：摘要
        //・ 3：食材コード
        //・ 4：食材名【規格】
        //・ 5：納品日
        //・ 6：配送パターンCD
        //・ 7：配送パターン
        //・ 8：発注量
        //・ 9：発注締済量
        //・10：合計発注量
        //・11：発注単位CD
        //・12：発注単位
        //・13：入数
        //・14：単価
        //・15：発注単価
        //・16：金額
        //・17：前週実績
        //・18：前回発注日
        //・19：前回実績
        //・20：仕入先CD
        //・21：仕入先名
        //・22：大分類CD
        //・23：大分類名
        //・24：中分類CD
        //・25：中分類名
        //・26：単位CD
        //・27：単位
        //・28：自動計算分(発注単位)
        //・29：棚卸数
        //・30：発注方法
        //・31：発注点
        //・32：適正在庫
        //・33：定量数(発注単位)
        if ($formData['hidZenBumonFlag'] === '1') {
            //全部門の場合
            $sql = <<<PARTS
SELECT DISTINCT
       CASE WHEN MAX([WORK].[摘要CD]) <> 0 OR MAX([WORK].[摘要文言]) <> ''
       THEN '有' ELSE '' END AS [2]
      ,[WORK].[企業食材CD] AS [3]
      ,[WORK].[食材名] + CASE ISNULL([WORK].[規格], '')
                         WHEN '' THEN '' ELSE '【' + [WORK].[規格] + '】' END AS [4]
      ,[WORK].[納品日] AS [5]
      ,[WORK].[配送ﾊﾟﾀｰﾝCD] AS [6]
      ,[WORK].[配送ﾊﾟﾀｰﾝ名称] AS [7]
      ,0 AS [8]
      ,SUM(ISNULL([WORK].[発注締済量], 0)) AS [9]
      ,SUM(ISNULL([WORK].[発注量], 0)) AS [10]
      ,'' AS [26]
      ,[WORK].[発注単位] AS [12]
      ,[WORK].[入数] AS [13]
      ,[WORK].[単価] AS [14]
      ,[WORK].[発注単価] AS [15]
      ,SUM([WORK].[金額]) + SUM(ISNULL([WORK].[締済金額], 0)) AS [16]
      ,[WORK].[前週実績] AS [17]
      ,MAX([WORK].[前回発注日]) AS [18]
      ,SUM([WORK].[前回実績]) AS [19]
      ,[WORK].[仕入先CD] AS [20]
      ,[WORK].[仕入先名] AS [21]
      ,[WORK].[大分類CD] AS [22]
      ,[WORK].[大分類名] AS [23]
      ,[WORK].[中分類CD] AS [24]
      ,[WORK].[中分類名] AS [25]
      ,'' AS [26]
      ,[WORK].[単価単位] AS [27]
      ,[WORK].[自動計算分] AS [28]
      ,[WORK].[在庫数] AS [29]
      ,[WORK].[発注方法] AS [30]
      ,[WORK].[発注点] AS [31]
      ,[WORK].[適正在庫] AS [32]
      ,[WORK].[定量数] AS [33]
      ,[WORK].[業者食材CD]
      ,[WORK].[食材ｶﾅ名]
      ,'' AS [発注ID]
      ,0 AS [検索時発注量]
      ,[WORK].[発注量制限数]
      ,[WORK].[小数発注ﾌﾗｸﾞ_ﾃｷｽﾄﾎﾞｯｸｽ]
      ,[WORK].[小数発注ﾌﾗｸﾞ_部門集計]
      ,SUM(ISNULL([WORK].[締済金額], 0)) AS [締済金額]
      ,[WORK].[配送部門CD]
      ,[WORK].[営業所CD]
      ,[WORK].[科目CD]
      ,[WORK].[発注分類CD]
      ,[WORK].[優先順位]
      ,[WORK].[食材表示指定色]
      ,[WORK].[発注日]
      ,[WORK].[摘要区分]
      ,[WORK].[使用日]
      ,[WORK].[検索時使用日]
      ,'' AS [＊マーク]
      ,[WORK].[行番号]
      ,[WORK].[小分け入力ﾌﾗｸﾞ]
PARTS;
        } else {
            //全部門でない場合
            $sql = <<<PARTS
SELECT DISTINCT
       CASE WHEN [WORK].[摘要CD] <> 0 OR [WORK].[摘要文言] <> ''
       THEN '有' ELSE '' END AS [2]
      ,[WORK].[企業食材CD] AS [3]
      ,[WORK].[食材名] + CASE ISNULL([WORK].[規格], '')
                         WHEN '' THEN '' ELSE '【' + [WORK].[規格] + '】' END AS [4]
      ,[WORK].[納品日] AS [5]
      ,[WORK].[配送ﾊﾟﾀｰﾝCD] AS [6]
      ,[WORK].[配送ﾊﾟﾀｰﾝ名称] AS [7]
      ,[WORK].[発注量] AS [8]
      ,ISNULL([WORK].[発注締済量], 0) AS [9]
      ,CASE WHEN [WORK].[発注量] IS NULL AND ISNULL([WORK].[発注締済量], 0) = 0 THEN NULL
       ELSE ISNULL([WORK].[発注量], 0) + ISNULL([WORK].[発注締済量], 0) END AS [10]
      ,'' AS [11]
      ,[WORK].[発注単位] AS [12]
      ,[WORK].[入数] AS [13]
      ,[WORK].[単価] AS [14]
      ,[WORK].[発注単価] AS [15]
      ,[WORK].[金額] + ISNULL([WORK].[締済金額], 0) AS [16]
      ,[WORK].[前週実績] AS [17]
      ,[WORK].[前回発注日] AS [18]
      ,[WORK].[前回実績] AS [19]
      ,[WORK].[仕入先CD] AS [20]
      ,[WORK].[仕入先名] AS [21]
      ,[WORK].[大分類CD] AS [22]
      ,[WORK].[大分類名] AS [23]
      ,[WORK].[中分類CD] AS [24]
      ,[WORK].[中分類名] AS [25]
      ,'' AS [26]
      ,[WORK].[単価単位] AS [27]
      ,[WORK].[自動計算分] AS [28]
      ,[WORK].[在庫数] AS [29]
      ,[WORK].[発注方法] AS [30]
      ,[WORK].[発注点] AS [31]
      ,[WORK].[適正在庫] AS [32]
      ,[WORK].[定量数] AS [33]
      ,[WORK].[業者食材CD]
      ,[WORK].[食材ｶﾅ名]
      ,[WORK].[発注ID]
      ,[WORK].[検索時発注量]
      ,[WORK].[発注量制限数]
      ,[WORK].[小数発注ﾌﾗｸﾞ_ﾃｷｽﾄﾎﾞｯｸｽ]
      ,[WORK].[小数発注ﾌﾗｸﾞ_部門集計]
      ,ISNULL([WORK].[締済金額], 0)
      ,[WORK].[配送部門CD]
      ,[WORK].[営業所CD]
      ,[WORK].[科目CD]
      ,[WORK].[発注分類CD]
      ,[WORK].[優先順位]
      ,[WORK].[食材表示指定色]
      ,[WORK].[発注日]
      ,[WORK].[摘要区分]
      ,[WORK].[使用日]
      ,[WORK].[検索時使用日]
      ,CASE [WORK].[更新ﾌﾗｸﾞ] WHEN 1 THEN '＊' ELSE '' END AS [＊マーク]
      ,[WORK].[行番号]
      ,[WORK].[小分け入力ﾌﾗｸﾞ]
PARTS;
        }
        if ($useFavorite) {
            //お気に入りを表示する場合
            $sql .= <<<PARTS
      ,CASE WHEN EXISTS
       (SELECT * FROM [M_発注入力_お気に入り食材]
        WHERE [M_発注入力_お気に入り食材].[企業CD] = [WORK].[企業CD]
          AND [M_発注入力_お気に入り食材].[ﾕｰｻﾞID] = :logonUserId_1
          AND [M_発注入力_お気に入り食材].[企業食材CD] = [WORK].[企業食材CD]
       )
       THEN 1
       ELSE 0
       END AS お気に入り
PARTS;
        }

        //FROM句
        $sqlFrom = '';
        if ($formData['isRegistered'] !== '1') {
            //通常検索の場合、単純に小分け行１行目のデータを取得
            $sqlFrom .= ' FROM ' . $this->getQueryByWorkData() . ' AS [WORK] ';
            $sqlFrom .= 'WHERE [WORK].[AspitID] = :aspitID ';
            $sqlFrom .= '  AND [WORK].[作成日時] = :createDateTime ';
            $sqlFrom .= '  AND [WORK].[企業CD] = :kigyoCode ';
            $sqlFrom .= '  AND [WORK].[店舗CD] = :tenpoCode ';
            if ($formData['hidZenBumonFlag'] === '0') {
                //部門指定の場合は部門を条件に追加
                $sqlFrom .= '  AND [WORK].[部門CD] = :bumonCode ';
            }
            //この時点では小分け行１行目のみ取得
            $sqlFrom .= '  AND [WORK].[小分け行番号] = 1 ';
            if ($formData['favorite'] === 'on' || $formData['favorite'] === 'off') {
                //お気に入り食材での絞込み
                switch ($formData['favorite']) {
                    case 'on':
                        $sqlFrom .= ' AND EXISTS ';
                        break;
                    case 'off':
                        $sqlFrom .= ' AND NOT EXISTS ';
                        break;
                }
                $sqlFrom .= <<<PARTS
(SELECT * FROM [M_発注入力_お気に入り食材]
  WHERE [M_発注入力_お気に入り食材].[企業CD] = [WORK].[企業CD]
    AND [M_発注入力_お気に入り食材].[ﾕｰｻﾞID] = :logonUserId_2
    AND [M_発注入力_お気に入り食材].[企業食材CD] = [WORK].[企業食材CD]
)
PARTS;
            }
        } else {
            //入力済検索の場合、全ての小分け行を参照して実績が存在するデータの１行目を取得
            $sqlFrom .= ' FROM ( ';
            $sqlFrom .= '       SELECT DISTINCT ';
            $sqlFrom .= '              [AspitID] ';
            $sqlFrom .= '             ,[作成日時] ';
            $sqlFrom .= '             ,[企業CD] ';
            $sqlFrom .= '             ,[店舗CD] ';
            $sqlFrom .= '             ,[部門CD] ';
            $sqlFrom .= '             ,[納品日] ';
            $sqlFrom .= '             ,[指定科目CD] ';
            $sqlFrom .= '             ,[企業食材CD] ';
            $sqlFrom .= '             ,[仕入先CD] ';
            $sqlFrom .= '             ,[配送部門CD] ';
            $sqlFrom .= '             ,[配送ﾊﾟﾀｰﾝCD] ';
            $sqlFrom .= '             ,[使用日] ';
            $sqlFrom .= '         FROM ' . $this->getQueryByWorkData() . ' AS [WORK_SUB] ';
            $sqlFrom .= '        WHERE [AspitID] = :aspitID ';
            $sqlFrom .= '          AND [作成日時] = :createDateTime ';
            $sqlFrom .= '          AND [企業CD] = :kigyoCode ';
            $sqlFrom .= '          AND [店舗CD] = :tenpoCode ';
            if ($formData['hidZenBumonFlag'] === '0') {
                //部門指定の場合は部門を条件に追加
                $sqlFrom .= '          AND [部門CD] = :bumonCode ';
            }
            $sqlFrom .= '          AND ([検索時発注量] > 0 OR [使用日] <> [検索時使用日])';
            $sqlFrom .= '      ) AS [WORK_REGISTERED] ';
            $sqlFrom .= ' LEFT JOIN ' . $this->getQueryByWorkData() . ' AS [WORK] ';
            $sqlFrom .= '   ON [WORK_REGISTERED].[AspitID] = [WORK].[AspitID] ';
            $sqlFrom .= '  AND [WORK_REGISTERED].[作成日時] = [WORK].[作成日時] ';
            $sqlFrom .= '  AND [WORK_REGISTERED].[企業CD] = [WORK].[企業CD] ';
            $sqlFrom .= '  AND [WORK_REGISTERED].[店舗CD] = [WORK].[店舗CD] ';
            $sqlFrom .= '  AND [WORK_REGISTERED].[部門CD] = [WORK].[部門CD] ';
            $sqlFrom .= '  AND [WORK_REGISTERED].[納品日] = [WORK].[納品日] ';
            $sqlFrom .= '  AND [WORK_REGISTERED].[指定科目CD] = [WORK].[指定科目CD] ';
            $sqlFrom .= '  AND [WORK_REGISTERED].[企業食材CD] = [WORK].[企業食材CD] ';
            $sqlFrom .= '  AND [WORK_REGISTERED].[仕入先CD] = [WORK].[仕入先CD] ';
            $sqlFrom .= '  AND [WORK_REGISTERED].[配送部門CD] = [WORK].[配送部門CD] ';
            $sqlFrom .= '  AND [WORK_REGISTERED].[配送ﾊﾟﾀｰﾝCD] = [WORK].[配送ﾊﾟﾀｰﾝCD] ';
            $sqlFrom .= '  AND [WORK_REGISTERED].[使用日] = [WORK].[使用日] ';
            //この時点では小分け行１行目のみ取得
            $sqlFrom .= '  AND [WORK].[小分け行番号] = 1 ';
            if ($formData['favorite'] === 'on' || $formData['favorite'] === 'off') {
                //お気に入り食材での絞込み
                switch ($formData['favorite']) {
                    case 'on':
                        $sqlFrom .= ' WHERE EXISTS ';
                        break;
                    case 'off':
                        $sqlFrom .= ' WHERE NOT EXISTS ';
                        break;
                }
                $sqlFrom .= <<<PARTS
(SELECT * FROM [M_発注入力_お気に入り食材]
  WHERE [M_発注入力_お気に入り食材].[企業CD] = [WORK_REGISTERED].[企業CD]
    AND [M_発注入力_お気に入り食材].[ﾕｰｻﾞID] = :logonUserId_2
    AND [M_発注入力_お気に入り食材].[企業食材CD] = [WORK_REGISTERED].[企業食材CD]
)
PARTS;
            }
        }
        $sql .= $sqlFrom;


        if ($formData['hidZenBumonFlag'] === '1') {
            $sql .= 'GROUP BY ';
            $sql .= '      [WORK].[企業CD] ';
            $sql .= '     ,[WORK].[食材名] + CASE ISNULL([WORK].[規格], \'\') WHEN \'\' THEN \'\' ELSE \'【\' + [WORK].[規格] + \'】\' END ';
            $sql .= '     ,[WORK].[納品日] ';
            $sql .= '     ,[WORK].[配送ﾊﾟﾀｰﾝ名称] ';
            $sql .= '     ,[WORK].[発注単位] ';
            $sql .= '     ,[WORK].[入数] ';
            $sql .= '     ,[WORK].[単価] ';
            $sql .= '     ,[WORK].[発注単価] ';
            $sql .= '     ,[WORK].[前週実績] ';
            $sql .= '     ,[WORK].[仕入先名] ';
            $sql .= '     ,[WORK].[大分類名] ';
            $sql .= '     ,[WORK].[中分類名] ';
            $sql .= '     ,[WORK].[単価単位] ';
            $sql .= '     ,[WORK].[企業食材CD] ';
            $sql .= '     ,[WORK].[業者食材CD] ';
            $sql .= '     ,[WORK].[食材ｶﾅ名] ';
            $sql .= '     ,[WORK].[発注量制限数] ';
            $sql .= '     ,[WORK].[小数発注ﾌﾗｸﾞ_ﾃｷｽﾄﾎﾞｯｸｽ] ';
            $sql .= '     ,[WORK].[小数発注ﾌﾗｸﾞ_部門集計] ';
            $sql .= '     ,[WORK].[仕入先CD] ';
            $sql .= '     ,[WORK].[配送部門CD] ';
            $sql .= '     ,[WORK].[営業所CD] ';
            $sql .= '     ,[WORK].[大分類CD] ';
            $sql .= '     ,[WORK].[科目CD] ';
            $sql .= '     ,[WORK].[中分類CD] ';
            $sql .= '     ,[WORK].[発注分類CD] ';
            $sql .= '     ,[WORK].[優先順位] ';
            $sql .= '     ,[WORK].[食材表示指定色] ';
            $sql .= '     ,[WORK].[配送ﾊﾟﾀｰﾝCD] ';
            $sql .= '     ,[WORK].[発注日] ';
            $sql .= '     ,[WORK].[摘要区分] ';
            $sql .= '     ,[WORK].[自動計算分] ';
            $sql .= '     ,[WORK].[在庫数] ';
            $sql .= '     ,[WORK].[発注方法] ';
            $sql .= '     ,[WORK].[発注点] ';
            $sql .= '     ,[WORK].[適正在庫] ';
            $sql .= '     ,[WORK].[定量数] ';
            $sql .= '     ,[WORK].[使用日] ';
            $sql .= '     ,[WORK].[検索時使用日] ';
            $sql .= '     ,[WORK].[行番号] ';
            $sql .= '     ,[WORK].[小分け入力ﾌﾗｸﾞ] ';
        }
        $sql .= 'ORDER BY [WORK].[行番号] ';

        $aspitSession = $this->getAspitSession();
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitID', $aspitSession->aspitId());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        if ($useFavorite) {
            $stmt->bindStrValue('logonUserId_1', $aspitSession->logonUserId());
        }

        if ($formData['favorite'] === 'on' || $formData['favorite'] === 'off') {
            $stmt->bindStrValue('logonUserId_2', $aspitSession->logonUserId());
        }
        $stmt->bindIntValue('tenpoCode', $formData['tenpoCode']);
        if ($formData['hidZenBumonFlag'] === '0') {
            $stmt->bindIntValue('bumonCode', $formData['bumonCode']);
        }
        //PagingItemの取得
        $pagingData = $stmt->selectPageDataForVariable($pagingData);
        $stmt = NULL;

        return $pagingData;
    }

    /**
     * 未更新データの有無を取得
     *
     * @param string $createDateTime
     * @return bool
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function selectExistsInputData(string $createDateTime): bool
    {
        //SQL構築
        $sql = ' SELECT TOP 1 * ';
        $sql .= '  FROM ' . $this->getQueryByWorkData() . ' AS [WORK] ';
        $sql .= ' WHERE [WORK].[作成日時] = :createDateTime ';
        $sql .= '   AND [WORK].[AspitID]  = :aspitID ';
        $sql .= '   AND [WORK].[更新ﾌﾗｸﾞ] = 1 ';

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        return $stmt->selectExistData();
    }

    /**
     * [WH_発注入力更新2018] と [WH_発注入力更新2018_実績] と [WH_発注入力更新2018_小分け追加行] を結合したクエリを返す
     *
     * @return string [WH_発注入力更新2018] と [WH_発注入力更新2018_実績] と [WH_発注入力更新2018_小分け追加行] を結合したクエリ
     */
    private
    function getQueryByWorkData(): string
    {
        $query = '';
        $query .= ' ( ';
        $query .= '  SELECT [WH].[作成日時] ';
        $query .= '        ,[WH].[AspitID] ';
        $query .= '        ,[WH].[企業CD] ';
        $query .= '        ,[WH].[店舗CD] ';
        $query .= '        ,[WH].[部門CD] ';
        $query .= '        ,[WH].[納品日] ';
        $query .= '        ,[WH].[指定科目CD] ';
        $query .= '        ,[WH].[企業食材CD] ';
        $query .= '        ,[WH].[仕入先CD] ';
        $query .= '        ,[WH].[配送部門CD] ';
        $query .= '        ,[WH].[配送ﾊﾟﾀｰﾝCD] ';
        $query .= '        ,[実績].[使用日] ';
        $query .= '        ,[実績].[検索時使用日] ';
        $query .= '        ,[WH].[業者食材CD] ';
        $query .= '        ,[WH].[食材名] ';
        $query .= '        ,[WH].[食材ｶﾅ名] ';
        $query .= '        ,[WH].[規格] ';
        $query .= '        ,[WH].[入数] ';
        $query .= '        ,[WH].[仕入先名] ';
        $query .= '        ,[WH].[営業所CD] ';
        $query .= '        ,[WH].[配送ﾊﾟﾀｰﾝ名称] ';
        $query .= '        ,[WH].[発注量制限数] ';
        $query .= '        ,[WH].[小数発注ﾌﾗｸﾞ_ﾃｷｽﾄﾎﾞｯｸｽ] ';
        $query .= '        ,[WH].[小数発注ﾌﾗｸﾞ_部門集計] ';
        $query .= '        ,[WH].[発注単位] ';
        $query .= '        ,[WH].[単価単位] ';
        $query .= '        ,[WH].[発注単価] ';
        $query .= '        ,[WH].[単価] ';
        $query .= '        ,[WH].[科目CD] ';
        $query .= '        ,[WH].[大分類CD] ';
        $query .= '        ,[WH].[大分類名] ';
        $query .= '        ,[WH].[中分類CD] ';
        $query .= '        ,[WH].[中分類名] ';
        $query .= '        ,[WH].[発注分類CD] ';
        $query .= '        ,[WH].[優先順位] ';
        $query .= '        ,[WH].[食材表示指定色] ';
        $query .= '        ,[WH].[発注日] ';
        $query .= '        ,[WH].[自動計算分] ';
        $query .= '        ,[WH].[在庫数] ';
        $query .= '        ,[WH].[発注方法] ';
        $query .= '        ,[WH].[発注点] ';
        $query .= '        ,[WH].[適正在庫] ';
        $query .= '        ,[WH].[定量数] ';
        $query .= '        ,[実績].[発注ID] ';
        $query .= '        ,[実績].[発注締済量] ';
        $query .= '        ,[実績].[検索時発注量] ';
        $query .= '        ,[実績].[発注量] ';
        $query .= '        ,[実績].[金額] ';
        $query .= '        ,[実績].[締済金額] ';
        $query .= '        ,[実績].[前週実績] ';
        $query .= '        ,[実績].[前回発注日] ';
        $query .= '        ,[実績].[前回実績] ';
        $query .= '        ,[実績].[摘要区分] ';
        $query .= '        ,[実績].[摘要CD] ';
        $query .= '        ,[実績].[摘要文言] ';
        $query .= '        ,[実績].[更新ﾌﾗｸﾞ] ';
        $query .= '        ,[実績].[行番号] ';
        $query .= '        ,[WH].[小分け入力ﾌﾗｸﾞ] ';
        $query .= '        ,1 AS [小分け行番号] ';
        $query .= '    FROM [WH_発注入力更新2018] AS [WH] WITH(NOLOCK) ';
        $query .= '   INNER JOIN [WH_発注入力更新2018_実績] AS [実績] WITH(NOLOCK) ';
        $query .= '      ON [WH].[作成日時] = [実績].[作成日時] ';
        $query .= '     AND [WH].[AspitID] = [実績].[AspitID] ';
        $query .= '     AND [WH].[企業CD] = [実績].[企業CD] ';
        $query .= '     AND [WH].[店舗CD] = [実績].[店舗CD] ';
        $query .= '     AND [WH].[部門CD] = [実績].[部門CD] ';
        $query .= '     AND [WH].[納品日] = [実績].[納品日] ';
        $query .= '     AND [WH].[指定科目CD] = [実績].[指定科目CD] ';
        $query .= '     AND [WH].[企業食材CD] = [実績].[企業食材CD] ';
        $query .= '     AND [WH].[仕入先CD] = [実績].[仕入先CD] ';
        $query .= '     AND [WH].[配送部門CD] = [実績].[配送部門CD] ';
        $query .= '     AND [WH].[配送ﾊﾟﾀｰﾝCD] = [実績].[配送ﾊﾟﾀｰﾝCD] ';
        $query .= '   UNION ';
        $query .= '  SELECT [WH].[作成日時] ';
        $query .= '        ,[WH].[AspitID] ';
        $query .= '        ,[WH].[企業CD] ';
        $query .= '        ,[WH].[店舗CD] ';
        $query .= '        ,[WH].[部門CD] ';
        $query .= '        ,[WH].[納品日] ';
        $query .= '        ,[WH].[指定科目CD] ';
        $query .= '        ,[WH].[企業食材CD] ';
        $query .= '        ,[WH].[仕入先CD] ';
        $query .= '        ,[WH].[配送部門CD] ';
        $query .= '        ,[WH].[配送ﾊﾟﾀｰﾝCD] ';
        $query .= '        ,[追加行].[使用日] ';
        $query .= '        ,[追加行].[検索時使用日] ';
        $query .= '        ,[WH].[業者食材CD] ';
        $query .= '        ,[WH].[食材名] ';
        $query .= '        ,[WH].[食材ｶﾅ名] ';
        $query .= '        ,[WH].[規格] ';
        $query .= '        ,[WH].[入数] ';
        $query .= '        ,[WH].[仕入先名] ';
        $query .= '        ,[WH].[営業所CD] ';
        $query .= '        ,[WH].[配送ﾊﾟﾀｰﾝ名称] ';
        $query .= '        ,[WH].[発注量制限数] ';
        $query .= '        ,[WH].[小数発注ﾌﾗｸﾞ_ﾃｷｽﾄﾎﾞｯｸｽ] ';
        $query .= '        ,[WH].[小数発注ﾌﾗｸﾞ_部門集計] ';
        $query .= '        ,[WH].[発注単位] ';
        $query .= '        ,[WH].[単価単位] ';
        $query .= '        ,[WH].[発注単価] ';
        $query .= '        ,[WH].[単価] ';
        $query .= '        ,[WH].[科目CD] ';
        $query .= '        ,[WH].[大分類CD] ';
        $query .= '        ,[WH].[大分類名] ';
        $query .= '        ,[WH].[中分類CD] ';
        $query .= '        ,[WH].[中分類名] ';
        $query .= '        ,[WH].[発注分類CD] ';
        $query .= '        ,[WH].[優先順位] ';
        $query .= '        ,[WH].[食材表示指定色] ';
        $query .= '        ,[WH].[発注日] ';
        $query .= '        ,[WH].[自動計算分] ';
        $query .= '        ,[WH].[在庫数] ';
        $query .= '        ,[WH].[発注方法] ';
        $query .= '        ,[WH].[発注点] ';
        $query .= '        ,[WH].[適正在庫] ';
        $query .= '        ,[WH].[定量数] ';
        $query .= '        ,[追加行].[発注ID] ';
        $query .= '        ,[実績].[発注締済量] ';
        $query .= '        ,[追加行].[検索時発注量] ';
        $query .= '        ,[追加行].[発注量] ';
        $query .= '        ,[実績].[金額] ';
        $query .= '        ,[実績].[締済金額] ';
        $query .= '        ,[実績].[前週実績] ';
        $query .= '        ,[実績].[前回発注日] ';
        $query .= '        ,[実績].[前回実績] ';
        $query .= '        ,[実績].[摘要区分] ';
        $query .= '        ,[追加行].[摘要CD] ';
        $query .= '        ,[追加行].[摘要文言] ';
        $query .= '        ,[追加行].[更新ﾌﾗｸﾞ] ';
        $query .= '        ,[実績].[行番号] ';
        $query .= '        ,[WH].[小分け入力ﾌﾗｸﾞ] ';
        $query .= '        ,[追加行].[小分け行番号] ';
        $query .= '    FROM [WH_発注入力更新2018] AS [WH] WITH(NOLOCK) ';
        $query .= '   INNER JOIN [WH_発注入力更新2018_実績] AS [実績] WITH(NOLOCK) ';
        $query .= '      ON [WH].[作成日時] = [実績].[作成日時] ';
        $query .= '     AND [WH].[AspitID] = [実績].[AspitID] ';
        $query .= '     AND [WH].[企業CD] = [実績].[企業CD] ';
        $query .= '     AND [WH].[店舗CD] = [実績].[店舗CD] ';
        $query .= '     AND [WH].[部門CD] = [実績].[部門CD] ';
        $query .= '     AND [WH].[納品日] = [実績].[納品日] ';
        $query .= '     AND [WH].[指定科目CD] = [実績].[指定科目CD] ';
        $query .= '     AND [WH].[企業食材CD] = [実績].[企業食材CD] ';
        $query .= '     AND [WH].[仕入先CD] = [実績].[仕入先CD] ';
        $query .= '     AND [WH].[配送部門CD] = [実績].[配送部門CD] ';
        $query .= '     AND [WH].[配送ﾊﾟﾀｰﾝCD] = [実績].[配送ﾊﾟﾀｰﾝCD] ';
        $query .= '   INNER JOIN [WH_発注入力更新2018_小分け追加行] AS [追加行] WITH(NOLOCK) ';
        $query .= '      ON [実績].[作成日時] = [追加行].[作成日時] ';
        $query .= '     AND [実績].[AspitID] = [追加行].[AspitID] ';
        $query .= '     AND [実績].[企業CD] = [追加行].[企業CD] ';
        $query .= '     AND [実績].[店舗CD] = [追加行].[店舗CD] ';
        $query .= '     AND [実績].[部門CD] = [追加行].[部門CD] ';
        $query .= '     AND [実績].[納品日] = [追加行].[納品日] ';
        $query .= '     AND [実績].[指定科目CD] = [追加行].[指定科目CD] ';
        $query .= '     AND [実績].[企業食材CD] = [追加行].[企業食材CD] ';
        $query .= '     AND [実績].[仕入先CD] = [追加行].[仕入先CD] ';
        $query .= '     AND [実績].[配送部門CD] = [追加行].[配送部門CD] ';
        $query .= '     AND [実績].[配送ﾊﾟﾀｰﾝCD] = [追加行].[配送ﾊﾟﾀｰﾝCD] ';
        $query .= '     AND [実績].[使用日] = [追加行].[使用日] ';
        $query .= ' ) ';

        return $query;
    }

    /**
     * 追加行データリストの取得
     *
     * @param string $createDateTime
     * @param string $zenBumonFlag 1: 全部門のとき  0: 全部門でないとき
     * @return array [WH_発注入力更新2018_小分け追加行]から取得したデータ
     * @throws AspitDatabaseException DBエラー時
     */
    public
    function selectWorkAdditionalRowDataList(string $createDateTime, string $zenBumonFlag): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT
       [作成日時]
      ,[AspitID]
      ,[企業CD]
      ,[店舗CD]
      ,[納品日]
      ,[指定科目CD]
      ,[企業食材CD]
      ,[仕入先CD]
      ,[配送部門CD]
      ,[配送ﾊﾟﾀｰﾝCD]
      ,[使用日]
      ,[小分け行番号]
      ,CASE WHEN :zenBumonFlag_1 = 1 THEN 0 ELSE [検索時発注量] END AS [検索時発注量]
      ,CASE WHEN :zenBumonFlag_2 = 1 THEN 0 ELSE [発注量] END AS [発注量]
      ,CASE WHEN :zenBumonFlag_3 = 1 THEN 0 ELSE ISNULL([更新ﾌﾗｸﾞ], 0) END AS [更新ﾌﾗｸﾞ]
      ,CASE WHEN :zenBumonFlag_4 = 1 THEN '' ELSE CASE WHEN ISNULL([更新ﾌﾗｸﾞ], 0) = 0 THEN '' ELSE N'＊' END END AS [＊マーク]
      ,[検索後追加行ﾌﾗｸﾞ]
  FROM [WH_発注入力更新2018_小分け追加行] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitID
 ORDER BY [小分け行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('zenBumonFlag_1', $zenBumonFlag);
        $stmt->bindIntValue('zenBumonFlag_2', $zenBumonFlag);
        $stmt->bindIntValue('zenBumonFlag_3', $zenBumonFlag);
        $stmt->bindIntValue('zenBumonFlag_4', $zenBumonFlag);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());

        return $stmt->selectArrayData();
    }

    /**
     * 全部門発注量を取得する
     *
     * @param array  $formData
     * @param string $createDateTime
     * @param array  $pagingData
     * @return array 全部門発注量リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function selectZenBumonHacchuAmountDataList(array $formData, string $createDateTime, array $pagingData): array
    {
        //SQL構築
        $sql = <<<PARTS
SELECT [WORK].[部門CD]
      ,[WORK].[企業食材CD]
      ,CASE [WORK].[更新ﾌﾗｸﾞ] WHEN 1 THEN '＊' ELSE '' END AS [＊マーク]
      ,[WORK].[発注量]
      ,[WORK].[発注ID]
      ,[WORK].[検索時発注量]
      ,[WORK].[配送ﾊﾟﾀｰﾝCD]
      ,[WORK].[納品日]
      ,[WORK].[使用日]
      ,[WORK].[行番号]
      ,[WORK].[小分け行番号]
PARTS;
        //FROM句、ORDER BY句
        $sqlFrom = '';
        if ($formData['isRegistered'] !== '1') {
            //通常検索の場合、対象行番号の全データを取得
            $sqlFrom .= ' FROM ' . $this->getQueryByWorkData() . ' AS [WORK] ';
            $sqlFrom .= 'WHERE [WORK].[AspitID] = :aspitID ';
            $sqlFrom .= '  AND [WORK].[作成日時] = :createDateTime ';
            $sqlFrom .= '  AND [WORK].[企業CD] = :kigyoCode ';
            $sqlFrom .= '  AND [WORK].[店舗CD] = :tenpoCode ';
            $sqlFrom .= '  AND [WORK].[行番号] BETWEEN :minRowNumber AND :maxRowNumber ';
        } else {
            //入力済検索のとき、実績のある行番号の全部門、全小分けデータを取得する
            $sqlFrom .= ' FROM ( ';
            $sqlFrom .= '       SELECT DISTINCT ';
            $sqlFrom .= '              [AspitID] ';
            $sqlFrom .= '             ,[作成日時] ';
            $sqlFrom .= '             ,[企業CD] ';
            $sqlFrom .= '             ,[店舗CD] ';
            $sqlFrom .= '             ,[納品日] ';
            $sqlFrom .= '             ,[指定科目CD] ';
            $sqlFrom .= '             ,[企業食材CD] ';
            $sqlFrom .= '             ,[仕入先CD] ';
            $sqlFrom .= '             ,[配送部門CD] ';
            $sqlFrom .= '             ,[配送ﾊﾟﾀｰﾝCD] ';
            $sqlFrom .= '             ,[使用日] ';
            $sqlFrom .= '             ,[行番号] ';
            $sqlFrom .= '         FROM ' . $this->getQueryByWorkData() . ' AS [WORK_SUB] ';
            $sqlFrom .= '        WHERE [AspitID] = :aspitID ';
            $sqlFrom .= '          AND [作成日時] = :createDateTime ';
            $sqlFrom .= '          AND [企業CD] = :kigyoCode ';
            $sqlFrom .= '          AND [店舗CD] = :tenpoCode ';
            $sqlFrom .= '          AND [行番号] BETWEEN :minRowNumber AND :maxRowNumber ';
            $sqlFrom .= '          AND ([検索時発注量] > 0 OR [使用日] <> [検索時使用日])';
            $sqlFrom .= '      ) AS [WORK_REGISTERED] ';
            $sqlFrom .= ' LEFT JOIN ' . $this->getQueryByWorkData() . ' AS [WORK] ';
            $sqlFrom .= '   ON [WORK_REGISTERED].[AspitID] = [WORK].[AspitID] ';
            $sqlFrom .= '  AND [WORK_REGISTERED].[作成日時] = [WORK].[作成日時] ';
            $sqlFrom .= '  AND [WORK_REGISTERED].[企業CD] = [WORK].[企業CD] ';
            $sqlFrom .= '  AND [WORK_REGISTERED].[店舗CD] = [WORK].[店舗CD] ';
            $sqlFrom .= '  AND [WORK_REGISTERED].[納品日] = [WORK].[納品日] ';
            $sqlFrom .= '  AND [WORK_REGISTERED].[指定科目CD] = [WORK].[指定科目CD] ';
            $sqlFrom .= '  AND [WORK_REGISTERED].[企業食材CD] = [WORK].[企業食材CD] ';
            $sqlFrom .= '  AND [WORK_REGISTERED].[仕入先CD] = [WORK].[仕入先CD] ';
            $sqlFrom .= '  AND [WORK_REGISTERED].[配送部門CD] = [WORK].[配送部門CD] ';
            $sqlFrom .= '  AND [WORK_REGISTERED].[配送ﾊﾟﾀｰﾝCD] = [WORK].[配送ﾊﾟﾀｰﾝCD] ';
            $sqlFrom .= '  AND [WORK_REGISTERED].[使用日] = [WORK].[使用日] ';
            $sqlFrom .= '  AND [WORK_REGISTERED].[行番号] = [WORK].[行番号] ';
        }
        $sql .= $sqlFrom;
        $sql .= 'ORDER BY [WORK].[行番号], [WORK].[小分け行番号], [WORK].[部門CD] ';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $formData['tenpoCode']);
        if ($formData['hidZenBumonFlag'] === '0') {
            $stmt->bindIntValue('bumonCode', $formData['bumonCode']);
        }
        $stmt->bindIntValue('maxRowNumber', end($pagingData)['行番号']);
        $stmt->bindIntValue('minRowNumber', reset($pagingData)['行番号']);
        $tempResult = $stmt->selectArrayData();

        //小分け行ごとの合計発注量集計とデータの持ち方整形
        $tempRowKowake = '';
        $totalHacchuAmount = null;
        $workResult = [];   //部門ごとのデータを一時的に溜め込む
        $result = [];       //整形後のデータ
        $resultCount = count($tempResult);
        for ($index = 0; $index < $resultCount; $index++) {
            if ($tempRowKowake !== '' && /* 初回でなければ小分け行ブレイクごとにセット */
                $tempRowKowake !== $tempResult[$index]['行番号'] . '_' . str_pad($tempResult[$index]['小分け行番号'], 2, '0', STR_PAD_LEFT)) {
                //合計発注量のセット
                $workResult += ['合計発注量' => $totalHacchuAmount];
                //「行番号_小分け行番号」をキーとして部門データをセット
                $result += [$tempRowKowake => $workResult];
                $totalHacchuAmount = null;
                $workResult = [];
            }
            //部門CDをキーとして部門データをセット
            $workResult += [$tempResult[$index]['部門CD'] => $tempResult[$index]];
            //合計発注量の集計（発注量が null なら合計発注量は null のまま）
            if (!is_null($tempResult[$index]['発注量'])) {
                $totalHacchuAmount = (is_null($totalHacchuAmount) ? 0 : $totalHacchuAmount) + ($tempResult[$index]['発注量'] === '' ? 0 : (float)$tempResult[$index]['発注量']);
            }
            $tempRowKowake = $tempResult[$index]['行番号'] . '_' . str_pad($tempResult[$index]['小分け行番号'], 2, '0', STR_PAD_LEFT);
        }
        //最後のデータセット
        $workResult += ['合計発注量' => $totalHacchuAmount];
        $result += [$tempRowKowake => $workResult];

        return $result;
    }

    /**
     * 処理対象データリストをもとにワークにデータを登録する
     *
     * @param array $targetDataList
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function insertWorkByTargetDataList(array $targetDataList)
    {
        $NUM_OF_PARAMS = 14;    //1件あたりのパラメータの個数（1回のSQL発行で2100個を超えるとNG）
        while (count($targetDataList) > 0) {
            //SQL構築
            $sql = '';
            $sql .= 'INSERT INTO';
            $sql .= '       [WH_発注入力更新2018_小分け追加行] ( ';
            $sql .= '        [作成日時] ';
            $sql .= '       ,[AspitID] ';
            $sql .= '       ,[企業CD] ';
            $sql .= '       ,[店舗CD] ';
            $sql .= '       ,[部門CD] ';
            $sql .= '       ,[納品日] ';
            $sql .= '       ,[指定科目CD] ';
            $sql .= '       ,[企業食材CD] ';
            $sql .= '       ,[仕入先CD] ';
            $sql .= '       ,[配送部門CD] ';
            $sql .= '       ,[配送ﾊﾟﾀｰﾝCD] ';
            $sql .= '       ,[使用日] ';
            $sql .= '       ,[検索時使用日] ';
            $sql .= '       ,[小分け行番号] ';
            $sql .= '       ,[発注ID] ';
            $sql .= '       ,[検索時発注量] ';
            $sql .= '       ,[発注量] ';
            $sql .= '       ,[摘要CD] ';
            $sql .= '       ,[摘要文言] ';
            $sql .= '       ,[更新ﾌﾗｸﾞ] ';
            $sql .= '       ,[摘要更新ﾌﾗｸﾞ] ';
            $sql .= '       ,[検索後追加行ﾌﾗｸﾞ] ';
            $sql .= '       ) ';
            $sql .= 'SELECT [WK_画面入力値].[作成日時] ';
            $sql .= '      ,[WK_画面入力値].[AspitID] ';
            $sql .= '      ,[WK_画面入力値].[企業CD] ';
            $sql .= '      ,[WK_画面入力値].[店舗CD] ';
            $sql .= '      ,[WK_画面入力値].[部門CD] ';
            $sql .= '      ,[WK_画面入力値].[納品日] ';
            $sql .= '      ,[WK_画面入力値].[指定科目CD] ';
            $sql .= '      ,[WK_画面入力値].[企業食材CD] ';
            $sql .= '      ,[WK_画面入力値].[仕入先CD] ';
            $sql .= '      ,[WK_画面入力値].[配送部門CD] ';
            $sql .= '      ,[WK_画面入力値].[配送ﾊﾟﾀｰﾝCD] ';
            $sql .= '      ,[WK_画面入力値].[使用日] ';
            $sql .= '      ,[WK_画面入力値].[検索時使用日] ';
            $sql .= '      ,[WK_画面入力値].[小分け行番号] ';
            $sql .= '      ,[WK_画面入力値].[発注ID] ';
            $sql .= '      ,[WK_画面入力値].[検索時発注量] ';
            $sql .= '      ,[WK_画面入力値].[発注量] ';
            $sql .= '      ,[WH_発注入力更新2018_実績].[摘要CD] ';
            $sql .= '      ,[WH_発注入力更新2018_実績].[摘要文言] ';
            $sql .= '      ,CASE WHEN ISNULL([WK_画面入力値].[発注量], 0) <> ISNULL([WK_画面入力値].[検索時発注量], 0) THEN 1 ELSE 0 END ';
            $sql .= '      ,[WH_発注入力更新2018_実績].[摘要更新ﾌﾗｸﾞ] ';
            $sql .= '      ,[WK_画面入力値].[検索後追加行ﾌﾗｸﾞ] ';
            $sql .= '  FROM ( ';

            $parameterCount = 0;
            $loopCount = 0;
            while ($loopCount < count($targetDataList) && ($parameterCount += $NUM_OF_PARAMS) < 2100) {
                $sql .= $loopCount === 0 ? '' : ' UNION ';
                $sql .= '  SELECT :createDateTime_' . $loopCount . ' AS [作成日時]';
                $sql .= '        ,:aspitID_' . $loopCount . ' AS [AspitID]';
                $sql .= '        ,:kigyoCode_' . $loopCount . ' AS [企業CD]';
                $sql .= '        ,:tenpoCode_' . $loopCount . ' AS [店舗CD]';
                $sql .= '        ,:bumonCode_' . $loopCount . ' AS [部門CD]';
                $sql .= '        ,:nouhinDate_' . $loopCount . ' AS [納品日]';
                $sql .= '        ,:shiteiKamokuCode_' . $loopCount . ' AS [指定科目CD]';
                $sql .= '        ,:shokuzaiCode_' . $loopCount . ' AS [企業食材CD]';
                $sql .= '        ,:shiiresakiCode_' . $loopCount . ' AS [仕入先CD]';
                $sql .= '        ,:haisouBumonCode_' . $loopCount . ' AS [配送部門CD]';
                $sql .= '        ,:haisouPatternCode_' . $loopCount . ' AS [配送ﾊﾟﾀｰﾝCD]';
                $sql .= '        ,:useDate_' . $loopCount . ' AS [使用日]';
                $sql .= '        ,\'9999/99/99\' AS [検索時使用日]';
                $sql .= '        ,:addRowNumber_' . $loopCount . ' AS [小分け行番号]';
                $sql .= '        ,-1 AS [発注ID]';
                $sql .= '        ,NULL AS [検索時発注量]';
                $sql .= '        ,CASE WHEN :hacchuAmountStr_' . $loopCount . ' = \'\'';
                $sql .= '         THEN NULL ELSE CONVERT(numeric(8,1), :hacchuAmountDec_' . $loopCount . ') END AS [発注量]';
                $sql .= '        ,1 AS [検索後追加行ﾌﾗｸﾞ]';
                $loopCount++;
            }
            $sql .= ' ) AS [WK_画面入力値] ';
            $sql .= ' INNER JOIN [WH_発注入力更新2018_実績] WITH(NOLOCK) ';
            $sql .= '    ON [WH_発注入力更新2018_実績].[作成日時]    = [WK_画面入力値].[作成日時] ';
            $sql .= '   AND [WH_発注入力更新2018_実績].[AspitID]     = [WK_画面入力値].[AspitID] ';
            $sql .= '   AND [WH_発注入力更新2018_実績].[企業CD]      = [WK_画面入力値].[企業CD] ';
            $sql .= '   AND [WH_発注入力更新2018_実績].[店舗CD]      = [WK_画面入力値].[店舗CD] ';
            $sql .= '   AND [WH_発注入力更新2018_実績].[部門CD]      = [WK_画面入力値].[部門CD] ';
            $sql .= '   AND [WH_発注入力更新2018_実績].[納品日]      = [WK_画面入力値].[納品日] ';
            $sql .= '   AND [WH_発注入力更新2018_実績].[指定科目CD]  = [WK_画面入力値].[指定科目CD] ';
            $sql .= '   AND [WH_発注入力更新2018_実績].[企業食材CD]  = [WK_画面入力値].[企業食材CD] ';
            $sql .= '   AND [WH_発注入力更新2018_実績].[仕入先CD]    = [WK_画面入力値].[仕入先CD] ';
            $sql .= '   AND [WH_発注入力更新2018_実績].[配送部門CD]  = [WK_画面入力値].[配送部門CD] ';
            $sql .= '   AND [WH_発注入力更新2018_実績].[配送ﾊﾟﾀｰﾝCD] = [WK_画面入力値].[配送ﾊﾟﾀｰﾝCD] ';
            $sql .= '   AND [WH_発注入力更新2018_実績].[使用日]      = [WK_画面入力値].[使用日] ';
            $stmt = $this->prepare($sql);
            while (--$loopCount >= 0) {
                //プリペアドステートメント
                $tempTargetData = array_shift($targetDataList);
                $stmt->bindStrValue('createDateTime_' . $loopCount, $tempTargetData['作成日時']);
                $stmt->bindStrValue('aspitID_' . $loopCount, $this->getAspitID());
                $stmt->bindIntValue('kigyoCode_' . $loopCount, $this->getAspitSession()->workComCode());
                $stmt->bindIntValue('tenpoCode_' . $loopCount, $tempTargetData['店舗CD']);
                $stmt->bindIntValue('bumonCode_' . $loopCount, $tempTargetData['部門CD']);
                $stmt->bindStrValue('nouhinDate_' . $loopCount, $tempTargetData['納品日']);
                $stmt->bindIntValue('shiteiKamokuCode_' . $loopCount, $tempTargetData['指定科目CD']);
                $stmt->bindStrValue('shokuzaiCode_' . $loopCount, $tempTargetData['企業食材CD']);
                $stmt->bindIntValue('shiiresakiCode_' . $loopCount, $tempTargetData['仕入先CD']);
                $stmt->bindIntValue('haisouBumonCode_' . $loopCount, $tempTargetData['配送部門CD']);
                $stmt->bindIntValue('haisouPatternCode_' . $loopCount, $tempTargetData['配送ﾊﾟﾀｰﾝCD']);
                $stmt->bindStrValue('useDate_' . $loopCount, $tempTargetData['使用日']);
                $stmt->bindIntValue('addRowNumber_' . $loopCount, $tempTargetData['小分け行番号']);
                $stmt->bindStrValue('hacchuAmountStr_' . $loopCount, $tempTargetData['発注量'] === '' || $tempTargetData['発注量'] === '0' ? '' : $tempTargetData['発注量']);
                $stmt->bindDecValue('hacchuAmountDec_' . $loopCount, $tempTargetData['発注量'] === '' ? '0' : $tempTargetData['発注量']);
            }
            $stmt->executeSql();
        }
    }

    /**
     * 処理対象データリストをもとにワークにデータを更新する
     *
     * @param array $targetDataList
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function updateWorkByTargetDataList(array $targetDataList)
    {
        //SQL構築（実績）
        $sql = <<<SQL
UPDATE [WH_発注入力更新2018_実績]
   SET 発注量 = CASE WHEN :hacchuAmountStr = '' AND [検索時発注量] IS NULL THEN NULL ELSE CONVERT(NUMERIC(8,1), :hacchuAmountDec_1) END
      ,金額 = ROUND(:rowTotalHacchuAmount * [発注単価] + 0.49, 0)
      ,更新ﾌﾗｸﾞ = CASE ISNULL([検索時発注量], 0) WHEN :hacchuAmountDec_2
                  THEN CASE WHEN [検索時使用日] <> [使用日] AND [発注ID] <> -1 THEN 1 ELSE 0 END
                  ELSE 1 END
      ,小分け行数 = :addRowCount
  FROM [WH_発注入力更新2018_実績]
 INNER JOIN [WH_発注入力更新2018]
    ON [WH_発注入力更新2018].[作成日時] = [WH_発注入力更新2018_実績].[作成日時]
   AND [WH_発注入力更新2018].[AspitID] = [WH_発注入力更新2018_実績].[AspitID]
   AND [WH_発注入力更新2018].[企業CD] = [WH_発注入力更新2018_実績].[企業CD]
   AND [WH_発注入力更新2018].[店舗CD] = [WH_発注入力更新2018_実績].[店舗CD]
   AND [WH_発注入力更新2018].[部門CD] = [WH_発注入力更新2018_実績].[部門CD]
   AND [WH_発注入力更新2018].[納品日] = [WH_発注入力更新2018_実績].[納品日]
   AND [WH_発注入力更新2018].[指定科目CD] = [WH_発注入力更新2018_実績].[指定科目CD]
   AND [WH_発注入力更新2018].[企業食材CD] = [WH_発注入力更新2018_実績].[企業食材CD]
   AND [WH_発注入力更新2018].[仕入先CD] = [WH_発注入力更新2018_実績].[仕入先CD]
   AND [WH_発注入力更新2018].[配送部門CD] = [WH_発注入力更新2018_実績].[配送部門CD]
   AND [WH_発注入力更新2018].[配送ﾊﾟﾀｰﾝCD] = [WH_発注入力更新2018_実績].[配送ﾊﾟﾀｰﾝCD]
 WHERE [WH_発注入力更新2018_実績].[作成日時] = :createDateTime
   AND [WH_発注入力更新2018_実績].[AspitID] = :aspitID
   AND [WH_発注入力更新2018_実績].[企業CD] = :kigyoCode
   AND [WH_発注入力更新2018_実績].[店舗CD] = :tenpoCode
   AND [WH_発注入力更新2018_実績].[部門CD] = :bumonCode
   AND [WH_発注入力更新2018_実績].[納品日] = :nouhinDate
   AND [WH_発注入力更新2018_実績].[使用日] = :useDate
   AND [WH_発注入力更新2018_実績].[指定科目CD] = :shiteiKamokuCode
   AND [WH_発注入力更新2018_実績].[企業食材CD] = :shokuzaiCode
   AND [WH_発注入力更新2018_実績].[仕入先CD] = :shiiresakiCode
   AND [WH_発注入力更新2018_実績].[配送部門CD] = :haisouBumonCode
   AND [WH_発注入力更新2018_実績].[配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
SQL;
        //プリペアドステートメント
        foreach ($targetDataList as $targetData) {
            if ($targetData['小分け行番号'] === 1) {
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('hacchuAmountStr', $targetData['発注量'] === '' || $targetData['発注量'] === '0' ? '' : $targetData['発注量']);
                $stmt->bindDecValue('hacchuAmountDec_1', $targetData['発注量'] === '' ? '0' : $targetData['発注量']);
                $stmt->bindDecValue('hacchuAmountDec_2', $targetData['発注量'] === '' ? '0' : $targetData['発注量']);
                $stmt->bindDecValue('rowTotalHacchuAmount', $targetData['合計発注量']);
                $stmt->bindDecValue('addRowCount', $targetData['小分け行数']);
                $stmt->bindStrValue('createDateTime', $targetData['作成日時']);
                $stmt->bindStrValue('aspitID', $targetData['AspitID']);
                $stmt->bindIntValue('kigyoCode', $targetData['企業CD']);
                $stmt->bindIntValue('tenpoCode', $targetData['店舗CD']);
                $stmt->bindIntValue('bumonCode', $targetData['部門CD']);
                $stmt->bindStrValue('nouhinDate', $targetData['納品日']);
                $stmt->bindStrValue('useDate', $targetData['使用日']);
                $stmt->bindIntValue('shiteiKamokuCode', $targetData['指定科目CD']);
                $stmt->bindStrValue('shokuzaiCode', $targetData['企業食材CD']);
                $stmt->bindIntValue('shiiresakiCode', $targetData['仕入先CD']);
                $stmt->bindIntValue('haisouBumonCode', $targetData['配送部門CD']);
                $stmt->bindIntValue('haisouPatternCode', $targetData['配送ﾊﾟﾀｰﾝCD']);
                $stmt->executeSql();
            }
        }

        //SQL構築（小分け追加行）
        $sql = <<<SQL
UPDATE [WH_発注入力更新2018_小分け追加行]
   SET 発注量 = CASE WHEN :hacchuAmountStr = '' THEN NULL ELSE CONVERT(NUMERIC(8,1), :hacchuAmountDec_1) END
      ,更新ﾌﾗｸﾞ = CASE ISNULL([検索時発注量], 0) WHEN :hacchuAmountDec_2
                  THEN CASE WHEN [検索時使用日] <> [使用日] AND [発注ID] <> -1 THEN 1 ELSE 0 END
                  ELSE 1 END
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitID
   AND [企業CD] = :kigyoCode
   AND [店舗CD] = :tenpoCode
   AND [部門CD] = :bumonCode
   AND [納品日] = :nouhinDate
   AND [使用日] = :useDate
   AND [指定科目CD] = :shiteiKamokuCode
   AND [企業食材CD] = :shokuzaiCode
   AND [仕入先CD] = :shiiresakiCode
   AND [配送部門CD] = :haisouBumonCode
   AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
   AND [小分け行番号] = :addRowNumber
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        foreach ($targetDataList as $targetData) {
            if ($targetData['小分け行番号'] > 1) {
                $stmt->bindStrValue('hacchuAmountStr', $targetData['発注量']);
                $stmt->bindDecValue('hacchuAmountDec_1', $targetData['発注量'] === '' ? '0' : $targetData['発注量']);
                $stmt->bindDecValue('hacchuAmountDec_2', $targetData['発注量'] === '' ? '0' : $targetData['発注量']);
                $stmt->bindStrValue('createDateTime', $targetData['作成日時']);
                $stmt->bindStrValue('aspitID', $targetData['AspitID']);
                $stmt->bindIntValue('kigyoCode', $targetData['企業CD']);
                $stmt->bindIntValue('tenpoCode', $targetData['店舗CD']);
                $stmt->bindIntValue('bumonCode', $targetData['部門CD']);
                $stmt->bindStrValue('nouhinDate', $targetData['納品日']);
                $stmt->bindStrValue('useDate', $targetData['使用日']);
                $stmt->bindIntValue('shiteiKamokuCode', $targetData['指定科目CD']);
                $stmt->bindStrValue('shokuzaiCode', $targetData['企業食材CD']);
                $stmt->bindIntValue('shiiresakiCode', $targetData['仕入先CD']);
                $stmt->bindIntValue('haisouBumonCode', $targetData['配送部門CD']);
                $stmt->bindIntValue('haisouPatternCode', $targetData['配送ﾊﾟﾀｰﾝCD']);
                $stmt->bindIntValue('addRowNumber', $targetData['小分け行番号']);
                $stmt->executeSql();
            }
        }
    }

    /**
     * 処理対象データリストをもとにワークにデータを削除する
     *
     * @param array $targetDataList
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function deleteWorkByTargetDataList(array $targetDataList)
    {
        $NUM_OF_PARAMS = 15;    //1件あたりのパラメータの個数（1回のSQL発行で2100個を超えるとNG）
        while (count($targetDataList) > 0) {
            //SQL構築
            $sql = <<<SQL
DELETE FROM [dbo].[WH_発注入力更新2018_小分け追加行]
SQL;
            $parameterCount = 0;
            $loopCount = 0;
            while ($loopCount < count($targetDataList) && ($parameterCount += $NUM_OF_PARAMS) < 2100) {
                $sql .= $loopCount === 0 ? ' WHERE ( ' : ' OR ( ';
                $sql .= '       [作成日時] = :createDateTime_' . $loopCount;
                $sql .= '   AND [AspitID] = :aspitID_' . $loopCount;
                $sql .= '   AND [企業CD] = :kigyoCode_' . $loopCount;
                $sql .= '   AND [店舗CD] = :tenpoCode_' . $loopCount;
                $sql .= '   AND [納品日] = :nouhinDate_' . $loopCount;
                $sql .= '   AND [使用日] = :useDate_' . $loopCount;
                $sql .= '   AND [指定科目CD] = :shiteiKamokuCode_' . $loopCount;
                $sql .= '   AND [企業食材CD] = :shokuzaiCode_' . $loopCount;
                $sql .= '   AND [仕入先CD] = :shiiresakiCode_' . $loopCount;
                $sql .= '   AND [配送部門CD] = :haisouBumonCode_' . $loopCount;
                $sql .= '   AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode_' . $loopCount;
                $sql .= '   AND [小分け行番号] = :addRowNumber_' . $loopCount;
                $sql .= ' ) ';
                $loopCount++;
            }
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            while (--$loopCount >= 0) {
                $tempTargetData = array_shift($targetDataList);
                $stmt->bindStrValue('createDateTime_' . $loopCount, $tempTargetData['作成日時']);
                $stmt->bindStrValue('aspitID_' . $loopCount, $tempTargetData['AspitID']);
                $stmt->bindIntValue('kigyoCode_' . $loopCount, $tempTargetData['企業CD']);
                $stmt->bindIntValue('tenpoCode_' . $loopCount, $tempTargetData['店舗CD']);
                $stmt->bindStrValue('nouhinDate_' . $loopCount, $tempTargetData['納品日']);
                $stmt->bindStrValue('useDate_' . $loopCount, $tempTargetData['使用日']);
                $stmt->bindIntValue('shiteiKamokuCode_' . $loopCount, $tempTargetData['指定科目CD']);
                $stmt->bindStrValue('shokuzaiCode_' . $loopCount, $tempTargetData['企業食材CD']);
                $stmt->bindIntValue('shiiresakiCode_' . $loopCount, $tempTargetData['仕入先CD']);
                $stmt->bindIntValue('haisouBumonCode_' . $loopCount, $tempTargetData['配送部門CD']);
                $stmt->bindIntValue('haisouPatternCode_' . $loopCount, $tempTargetData['配送ﾊﾟﾀｰﾝCD']);
                $stmt->bindIntValue('addRowNumber_' . $loopCount, $tempTargetData['小分け行番号']);
            }
            $stmt->executeSql();
        }
    }

    /**
     * 合計金額を取得する
     *
     * @param array  $formData
     * @param string $createDateTime
     * @return array 合計金額データリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function selectTotalKingaku(array $formData, string $createDateTime): array
    {
        //SQL構築
        $sql = <<<PARTS
SELECT SUM(ISNULL([WORK].[金額], 0)) AS [合計金額表示内容_未締]
      ,SUM(ISNULL([WORK].[締済金額], 0)) AS [合計金額表示内容_発注締済]
      ,SUM(ISNULL([WORK].[金額], 0)) + SUM(ISNULL([WORK].[締済金額], 0)) AS [合計金額表示内容_合算金額]
      ,COUNT(*) AS [合計金額表示内容_件数]
PARTS;
        //FROM句
        $sqlFrom = '';
        if ($formData['isRegistered'] !== '1') {
            //通常検索の場合
            $sqlFrom .= ' FROM ' . $this->getQueryByWorkData() . ' AS [WORK] ';
            $sqlFrom .= 'WHERE [WORK].[AspitID] = :aspitID ';
            $sqlFrom .= '  AND [WORK].[作成日時] = :createDateTime ';
            $sqlFrom .= '  AND [WORK].[企業CD] = :kigyoCode ';
            $sqlFrom .= '  AND [WORK].[店舗CD] = :tenpoCode ';
            if ($formData['hidZenBumonFlag'] === '0') {
                $sqlFrom .= '  AND [WORK].[部門CD] = :bumonCode ';
            }
        } else {
            //入力済検索の場合
            $sqlFrom .= ' FROM ( ';
            $sqlFrom .= '       SELECT DISTINCT ';
            $sqlFrom .= '              [AspitID] ';
            $sqlFrom .= '             ,[作成日時] ';
            $sqlFrom .= '             ,[企業CD] ';
            $sqlFrom .= '             ,[店舗CD] ';
            $sqlFrom .= '             ,[部門CD] ';
            $sqlFrom .= '             ,[納品日] ';
            $sqlFrom .= '             ,[指定科目CD] ';
            $sqlFrom .= '             ,[企業食材CD] ';
            $sqlFrom .= '             ,[仕入先CD] ';
            $sqlFrom .= '             ,[配送部門CD] ';
            $sqlFrom .= '             ,[配送ﾊﾟﾀｰﾝCD] ';
            $sqlFrom .= '             ,[使用日] ';
            $sqlFrom .= '         FROM ' . $this->getQueryByWorkData() . ' AS [WORK_SUB] ';
            $sqlFrom .= '        WHERE [AspitID] = :aspitID ';
            $sqlFrom .= '          AND [作成日時] = :createDateTime ';
            $sqlFrom .= '          AND [企業CD] = :kigyoCode ';
            $sqlFrom .= '          AND [店舗CD] = :tenpoCode ';
            if ($formData['hidZenBumonFlag'] === '0') {
                $sqlFrom .= '          AND [部門CD] = :bumonCode ';
            }
            $sqlFrom .= '          AND ([検索時発注量] > 0 OR [使用日] <> [検索時使用日])';
            $sqlFrom .= '      ) AS [WORK_REGISTERED] ';
            $sqlFrom .= ' LEFT JOIN ' . $this->getQueryByWorkData() . ' AS [WORK] ';
            $sqlFrom .= '   ON [WORK_REGISTERED].[AspitID] = [WORK].[AspitID] ';
            $sqlFrom .= '  AND [WORK_REGISTERED].[作成日時] = [WORK].[作成日時] ';
            $sqlFrom .= '  AND [WORK_REGISTERED].[企業CD] = [WORK].[企業CD] ';
            $sqlFrom .= '  AND [WORK_REGISTERED].[店舗CD] = [WORK].[店舗CD] ';
            $sqlFrom .= '  AND [WORK_REGISTERED].[部門CD] = [WORK].[部門CD] ';
            $sqlFrom .= '  AND [WORK_REGISTERED].[納品日] = [WORK].[納品日] ';
            $sqlFrom .= '  AND [WORK_REGISTERED].[指定科目CD] = [WORK].[指定科目CD] ';
            $sqlFrom .= '  AND [WORK_REGISTERED].[企業食材CD] = [WORK].[企業食材CD] ';
            $sqlFrom .= '  AND [WORK_REGISTERED].[仕入先CD] = [WORK].[仕入先CD] ';
            $sqlFrom .= '  AND [WORK_REGISTERED].[配送部門CD] = [WORK].[配送部門CD] ';
            $sqlFrom .= '  AND [WORK_REGISTERED].[配送ﾊﾟﾀｰﾝCD] = [WORK].[配送ﾊﾟﾀｰﾝCD] ';
            $sqlFrom .= '  AND [WORK_REGISTERED].[使用日] = [WORK].[使用日] ';
        }
        //金額は１行目だけに持っている
        $sqlFrom .= '  AND [WORK].[小分け行番号] = 1 ';
        $sql .= $sqlFrom;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $formData['tenpoCode']);
        if ($formData['hidZenBumonFlag'] === '0') {
            $stmt->bindIntValue('bumonCode', $formData['bumonCode']);
        }
        return $stmt->selectArrayData();
    }

    /**
     * 入力済みデータが存在する使用日のリストを取得する
     *
     * @param array $formData
     * @return array 入力済みデータが存在する使用日のリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function selectExistUseDateList(array $formData): array
    {
        //SQL構築
        $sql = 'SELECT DISTINCT [WK_使用日].[使用日] ';
        $sql .= 'FROM ( ';
        $sql .= <<<PARTS
SELECT [使用日] FROM [WH_発注入力更新2018_実績] WITH(NOLOCK)
 WHERE [WH_発注入力更新2018_実績].[作成日時] = :createDateTime
   AND [WH_発注入力更新2018_実績].[AspitID] = :aspitID
   AND [WH_発注入力更新2018_実績].[企業CD] = :kigyoCode_1
   AND [WH_発注入力更新2018_実績].[店舗CD] = :tenpoCode_1
   AND [WH_発注入力更新2018_実績].[納品日] = :nouhinDate_1
   AND [WH_発注入力更新2018_実績].[企業食材CD] = :shokuzaiCode_1
   AND [WH_発注入力更新2018_実績].[仕入先CD] = :shiiresakiCode_1
   AND [WH_発注入力更新2018_実績].[配送部門CD] = :haisouBumonCode_1
   AND [WH_発注入力更新2018_実績].[配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode_1
PARTS;
        if ($formData['hidZenBumonFlag'] === '0') {
            $sql .= ' AND [WH_発注入力更新2018_実績].[部門CD] = :bumonCode_1 ';
        }
        $sql .= ' UNION ';
        $sql .= <<<PARTS
SELECT DISTINCT [実施日] AS [使用日] FROM [H_発注F] WITH(NOLOCK)
 WHERE [H_発注F].[企業CD] = :kigyoCode_2
   AND [H_発注F].[店舗CD] = :tenpoCode_2
   AND [H_発注F].[納品日] = :nouhinDate_2
   AND [H_発注F].[企業食材CD] = :shokuzaiCode_2
   AND [H_発注F].[仕入先CD] = :shiiresakiCode_2
   AND [H_発注F].[本部配送部門CD] = :haisouBumonCode_2
   AND [H_発注F].[配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode_2
   AND [H_発注F].[科目CD] = :kamokuCode
   AND [H_発注F].[発注締ﾌﾗｸﾞ] = 0
   AND [H_発注F].[実施日] <> :preUseDate
PARTS;
        if ($formData['hidZenBumonFlag'] === '0') {
            $sql .= ' AND [H_発注F].[部門CD] = :bumonCode_2 ';
        }
        $sql .= ') AS [WK_使用日]';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $formData['createDateTime']);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode_1', $formData['tenpoCode']);
        $stmt->bindIntValue('tenpoCode_2', $formData['tenpoCode']);
        if ($formData['hidZenBumonFlag'] === '0') {
            $stmt->bindIntValue('bumonCode_1', $formData['bumonCode']);
            $stmt->bindIntValue('bumonCode_2', $formData['bumonCode']);
        }
        $stmt->bindStrValue('nouhinDate_1', $formData['nouhinDate']);
        $stmt->bindStrValue('nouhinDate_2', $formData['nouhinDate']);
        $stmt->bindStrValue('shokuzaiCode_1', $formData['shokuzaiCode']);
        $stmt->bindStrValue('shokuzaiCode_2', $formData['shokuzaiCode']);
        $stmt->bindIntValue('shiiresakiCode_1', $formData['shiiresakiCode']);
        $stmt->bindIntValue('shiiresakiCode_2', $formData['shiiresakiCode']);
        $stmt->bindIntValue('haisouBumonCode_1', $formData['haisouBumonCode']);
        $stmt->bindIntValue('haisouBumonCode_2', $formData['haisouBumonCode']);
        $stmt->bindIntValue('haisouPatternCode_1', $formData['haisouPatternCode']);
        $stmt->bindIntValue('haisouPatternCode_2', $formData['haisouPatternCode']);
        $stmt->bindStrValue('kamokuCode', $formData['shiteiKamokuCode'] === $formData['kamokuCode'] ? '0' : $formData['shiteiKamokuCode']);
        $stmt->bindStrValue('preUseDate', $formData['preUseDate']);
        //SQL実行
        return $stmt->selectFirstCol();
    }

    /**
     * [WH_発注入力更新2018_実績] の使用日を更新する
     *
     * @param array $formData
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function updateUseDate(array $formData)
    {
        //SQL構築（WH_発注入力更新2018_実績 → 使用日と発注締済量、締済金額を更新）
        $sql = <<<SQL
UPDATE [WH_発注入力更新2018_実績]
   SET [使用日]     = :selectDate_1
      ,[発注締済量] = ISNULL([WK_発注].[発注締済量], 0)
      ,[締済金額]   = ROUND(ISNULL([WK_発注].[発注締済量], 0) * [WH_発注入力更新2018].[入数] * [WH_発注入力更新2018].[単価] + 0.49, 0)
  FROM [WH_発注入力更新2018_実績] WITH(NOLOCK)
 INNER JOIN [WH_発注入力更新2018] WITH(NOLOCK)
    ON [WH_発注入力更新2018].[作成日時]    = [WH_発注入力更新2018_実績].[作成日時]
   AND [WH_発注入力更新2018].[AspitID]     = [WH_発注入力更新2018_実績].[AspitID]
   AND [WH_発注入力更新2018].[企業CD]      = [WH_発注入力更新2018_実績].[企業CD]
   AND [WH_発注入力更新2018].[店舗CD]      = [WH_発注入力更新2018_実績].[店舗CD]
   AND [WH_発注入力更新2018].[部門CD]      = [WH_発注入力更新2018_実績].[部門CD]
   AND [WH_発注入力更新2018].[納品日]      = [WH_発注入力更新2018_実績].[納品日]
   AND [WH_発注入力更新2018].[指定科目CD]  = [WH_発注入力更新2018_実績].[指定科目CD]
   AND [WH_発注入力更新2018].[企業食材CD]  = [WH_発注入力更新2018_実績].[企業食材CD]
   AND [WH_発注入力更新2018].[仕入先CD]    = [WH_発注入力更新2018_実績].[仕入先CD]
   AND [WH_発注入力更新2018].[配送部門CD]  = [WH_発注入力更新2018_実績].[配送部門CD]
   AND [WH_発注入力更新2018].[配送ﾊﾟﾀｰﾝCD] = [WH_発注入力更新2018_実績].[配送ﾊﾟﾀｰﾝCD]
  LEFT JOIN (
       SELECT SUM(ISNULL([発注数量], 0)) AS [発注締済量]
             ,[企業CD], [店舗CD], [部門CD], [納品日], [科目CD], [企業食材CD]
             ,[仕入先CD], [本部配送部門CD], [配送ﾊﾟﾀｰﾝCD], [実施日]
         FROM [H_発注F] WITH(NOLOCK)
        WHERE [発注締ﾌﾗｸﾞ] = 1
        GROUP BY
              [企業CD], [店舗CD], [部門CD], [納品日], [科目CD], [企業食材CD]
             ,[仕入先CD], [本部配送部門CD], [配送ﾊﾟﾀｰﾝCD], [実施日]
  ) AS [WK_発注]
    ON [WK_発注].[企業CD]         = [WH_発注入力更新2018_実績].[企業CD]
   AND [WK_発注].[店舗CD]         = [WH_発注入力更新2018_実績].[店舗CD]
   AND [WK_発注].[部門CD]         = [WH_発注入力更新2018_実績].[部門CD]
   AND [WK_発注].[納品日]         = [WH_発注入力更新2018_実績].[納品日]
   AND [WK_発注].[科目CD]         = CASE WHEN [WH_発注入力更新2018_実績].[科目CD] = [WH_発注入力更新2018_実績].[指定科目CD] THEN 0 ELSE [WH_発注入力更新2018_実績].[指定科目CD] END
   AND [WK_発注].[企業食材CD]     = [WH_発注入力更新2018_実績].[企業食材CD]
   AND [WK_発注].[仕入先CD]       = [WH_発注入力更新2018_実績].[仕入先CD]
   AND [WK_発注].[本部配送部門CD] = [WH_発注入力更新2018_実績].[配送部門CD]
   AND [WK_発注].[配送ﾊﾟﾀｰﾝCD]    = [WH_発注入力更新2018_実績].[配送ﾊﾟﾀｰﾝCD]
   AND [WK_発注].[実施日]         = :selectDate_2
 WHERE [WH_発注入力更新2018_実績].[作成日時]    = :createDateTime
   AND [WH_発注入力更新2018_実績].[AspitID]     = :aspitID
   AND [WH_発注入力更新2018_実績].[企業CD]      = :kigyoCode
   AND [WH_発注入力更新2018_実績].[店舗CD]      = :tenpoCode
   AND [WH_発注入力更新2018_実績].[納品日]      = :nouhinDate
   AND [WH_発注入力更新2018_実績].[指定科目CD]  = :shiteiKamokuCode
   AND [WH_発注入力更新2018_実績].[企業食材CD]  = :shokuzaiCode
   AND [WH_発注入力更新2018_実績].[仕入先CD]    = :shiiresakiCode
   AND [WH_発注入力更新2018_実績].[配送部門CD]  = :haisouBumonCode
   AND [WH_発注入力更新2018_実績].[配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
   AND [WH_発注入力更新2018_実績].[使用日]      = :useDate
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('selectDate_1', $formData['selectDate']);
        $stmt->bindStrValue('selectDate_2', $formData['selectDate']);
        $stmt->bindStrValue('createDateTime', $formData['createDateTime']);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $formData['tenpoCode']);
        $stmt->bindStrValue('nouhinDate', $formData['nouhinDate']);
        $stmt->bindIntValue('shiteiKamokuCode', $formData['shiteiKamokuCode']);
        $stmt->bindStrValue('shokuzaiCode', $formData['shokuzaiCode']);
        $stmt->bindIntValue('shiiresakiCode', $formData['shiiresakiCode']);
        $stmt->bindIntValue('haisouBumonCode', $formData['haisouBumonCode']);
        $stmt->bindIntValue('haisouPatternCode', $formData['haisouPatternCode']);
        $stmt->bindStrValue('useDate', $formData['useDate']);
        //SQL実行
        $stmt->executeSql();

        //SQL構築（WH_発注入力更新2018_小分け追加行 → 使用日を更新）
        $sql = <<<SQL
UPDATE [WH_発注入力更新2018_小分け追加行]
   SET [使用日]      = :selectDate
 WHERE [作成日時]    = :createDateTime
   AND [AspitID]     = :aspitID
   AND [企業CD]      = :kigyoCode
   AND [店舗CD]      = :tenpoCode
   AND [納品日]      = :nouhinDate
   AND [指定科目CD]  = :shiteiKamokuCode
   AND [企業食材CD]  = :shokuzaiCode
   AND [仕入先CD]    = :shiiresakiCode
   AND [配送部門CD]  = :haisouBumonCode
   AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
   AND [使用日]      = :useDate
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('selectDate', $formData['selectDate']);
        $stmt->bindStrValue('createDateTime', $formData['createDateTime']);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $formData['tenpoCode']);
        $stmt->bindStrValue('nouhinDate', $formData['nouhinDate']);
        $stmt->bindIntValue('shiteiKamokuCode', $formData['shiteiKamokuCode']);
        $stmt->bindStrValue('shokuzaiCode', $formData['shokuzaiCode']);
        $stmt->bindIntValue('shiiresakiCode', $formData['shiiresakiCode']);
        $stmt->bindIntValue('haisouBumonCode', $formData['haisouBumonCode']);
        $stmt->bindIntValue('haisouPatternCode', $formData['haisouPatternCode']);
        $stmt->bindStrValue('useDate', $formData['useDate']);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [WH_発注入力更新2018_実績] に使用日を登録する
     *
     * @param array $formData
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function insertUseDate(array $formData)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WH_発注入力更新2018_実績]
       (
        [作成日時]
       ,[AspitID]
       ,[企業CD]
       ,[店舗CD]
       ,[部門CD]
       ,[納品日]
       ,[指定科目CD]
       ,[企業食材CD]
       ,[仕入先CD]
       ,[配送部門CD]
       ,[配送ﾊﾟﾀｰﾝCD]
       ,[使用日]
       ,[検索時使用日]
       ,[科目CD]
       ,[小分け行数]
       ,[摘要区分]
       ,[前週実績]
       ,[前回発注日]
       ,[前回実績]
       ,[発注締済量]
       ,[金額]
       ,[締済金額]
       )
SELECT [WH_発注入力更新2018_実績].[作成日時]
      ,[WH_発注入力更新2018_実績].[AspitID]
      ,[WH_発注入力更新2018_実績].[企業CD]
      ,[WH_発注入力更新2018_実績].[店舗CD]
      ,[WH_発注入力更新2018_実績].[部門CD]
      ,[WH_発注入力更新2018_実績].[納品日]
      ,[WH_発注入力更新2018_実績].[指定科目CD]
      ,[WH_発注入力更新2018_実績].[企業食材CD]
      ,[WH_発注入力更新2018_実績].[仕入先CD]
      ,[WH_発注入力更新2018_実績].[配送部門CD]
      ,[WH_発注入力更新2018_実績].[配送ﾊﾟﾀｰﾝCD]
      ,:selectDate_1
      ,'9999/99/99'
      ,[WH_発注入力更新2018_実績].[科目CD]
      ,1
      ,[WH_発注入力更新2018_実績].[摘要区分]
      ,[WH_発注入力更新2018_実績].[前週実績]
      ,[WH_発注入力更新2018_実績].[前回発注日]
      ,[WH_発注入力更新2018_実績].[前回実績]
      ,[WK_発注].[発注締済量]
      ,[WH_発注入力更新2018_実績].[金額]
      ,ROUND(ISNULL([WK_発注].[発注締済量], 0) * [WH_発注入力更新2018].[入数] * [WH_発注入力更新2018].[単価] + 0.49, 0)
  FROM [WH_発注入力更新2018_実績] WITH(NOLOCK)
 INNER JOIN [WH_発注入力更新2018] WITH(NOLOCK)
    ON [WH_発注入力更新2018].[作成日時]    = [WH_発注入力更新2018_実績].[作成日時]
   AND [WH_発注入力更新2018].[AspitID]     = [WH_発注入力更新2018_実績].[AspitID]
   AND [WH_発注入力更新2018].[企業CD]      = [WH_発注入力更新2018_実績].[企業CD]
   AND [WH_発注入力更新2018].[店舗CD]      = [WH_発注入力更新2018_実績].[店舗CD]
   AND [WH_発注入力更新2018].[部門CD]      = [WH_発注入力更新2018_実績].[部門CD]
   AND [WH_発注入力更新2018].[納品日]      = [WH_発注入力更新2018_実績].[納品日]
   AND [WH_発注入力更新2018].[指定科目CD]  = [WH_発注入力更新2018_実績].[指定科目CD]
   AND [WH_発注入力更新2018].[企業食材CD]  = [WH_発注入力更新2018_実績].[企業食材CD]
   AND [WH_発注入力更新2018].[仕入先CD]    = [WH_発注入力更新2018_実績].[仕入先CD]
   AND [WH_発注入力更新2018].[配送部門CD]  = [WH_発注入力更新2018_実績].[配送部門CD]
   AND [WH_発注入力更新2018].[配送ﾊﾟﾀｰﾝCD] = [WH_発注入力更新2018_実績].[配送ﾊﾟﾀｰﾝCD]
  LEFT JOIN (
       SELECT SUM(ISNULL([発注数量], 0)) AS [発注締済量]
             ,[企業CD], [店舗CD], [部門CD], [納品日], [科目CD], [企業食材CD]
             ,[仕入先CD], [本部配送部門CD], [配送ﾊﾟﾀｰﾝCD], [実施日]
         FROM [H_発注F] WITH(NOLOCK)
        WHERE [発注締ﾌﾗｸﾞ] = 1
        GROUP BY
              [企業CD], [店舗CD], [部門CD], [納品日], [科目CD], [企業食材CD]
             ,[仕入先CD], [本部配送部門CD], [配送ﾊﾟﾀｰﾝCD], [実施日]
  ) AS [WK_発注]
    ON [WK_発注].[企業CD]         = [WH_発注入力更新2018_実績].[企業CD]
   AND [WK_発注].[店舗CD]         = [WH_発注入力更新2018_実績].[店舗CD]
   AND [WK_発注].[部門CD]         = [WH_発注入力更新2018_実績].[部門CD]
   AND [WK_発注].[納品日]         = [WH_発注入力更新2018_実績].[納品日]
   AND [WK_発注].[科目CD]         = CASE WHEN [WH_発注入力更新2018_実績].[科目CD] = [WH_発注入力更新2018_実績].[指定科目CD] THEN 0 ELSE [WH_発注入力更新2018_実績].[指定科目CD] END
   AND [WK_発注].[企業食材CD]     = [WH_発注入力更新2018_実績].[企業食材CD]
   AND [WK_発注].[仕入先CD]       = [WH_発注入力更新2018_実績].[仕入先CD]
   AND [WK_発注].[本部配送部門CD] = [WH_発注入力更新2018_実績].[配送部門CD]
   AND [WK_発注].[配送ﾊﾟﾀｰﾝCD]    = [WH_発注入力更新2018_実績].[配送ﾊﾟﾀｰﾝCD]
   AND [WK_発注].[実施日]         = :selectDate_2
 WHERE [WH_発注入力更新2018_実績].[作成日時]    = :createDateTime
   AND [WH_発注入力更新2018_実績].[AspitID]     = :aspitID
   AND [WH_発注入力更新2018_実績].[企業CD]      = :kigyoCode
   AND [WH_発注入力更新2018_実績].[店舗CD]      = :tenpoCode
   AND [WH_発注入力更新2018_実績].[納品日]      = :nouhinDate
   AND [WH_発注入力更新2018_実績].[企業食材CD]  = :shokuzaiCode
   AND [WH_発注入力更新2018_実績].[仕入先CD]    = :shiiresakiCode
   AND [WH_発注入力更新2018_実績].[配送部門CD]  = :haisouBumonCode
   AND [WH_発注入力更新2018_実績].[配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
   AND [WH_発注入力更新2018_実績].[使用日]      = :useDate
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('selectDate_1', $formData['selectDate']);
        $stmt->bindStrValue('selectDate_2', $formData['selectDate']);
        $stmt->bindStrValue('createDateTime', $formData['createDateTime']);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $formData['tenpoCode']);
        $stmt->bindStrValue('nouhinDate', $formData['nouhinDate']);
        $stmt->bindStrValue('shokuzaiCode', $formData['shokuzaiCode']);
        $stmt->bindIntValue('shiiresakiCode', $formData['shiiresakiCode']);
        $stmt->bindIntValue('haisouBumonCode', $formData['haisouBumonCode']);
        $stmt->bindIntValue('haisouPatternCode', $formData['haisouPatternCode']);
        $stmt->bindStrValue('useDate', $formData['useDate']);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 更新対象データの取得
     *
     * @param array $formData
     * @return array 更新対象データリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public
    function selectUpdateTargetDataList(array $formData): array
    {
        //SQL構築
        $sql = '';
        $sql .= 'SELECT COUNT(*) AS [件数] ';
        $sql .= '      ,[WH_発注入力更新2018].[仕入先CD] ';
        $sql .= '      ,[WH_発注入力更新2018].[配送部門CD] ';
        $sql .= '      ,[WH_発注入力更新2018].[営業所CD] ';
        $sql .= '      ,[WH_発注入力更新2018].[配送ﾊﾟﾀｰﾝCD] ';
        $sql .= '      ,[WH_発注入力更新2018].[納品日] ';
        $sql .= '      ,[WH_発注入力更新2018].[仕入先名] ';
        $sql .= '      ,[WH_発注入力更新2018].[配送ﾊﾟﾀｰﾝ名称] ';
        $sql .= '  FROM [WH_発注入力更新2018] WITH(NOLOCK) ';
        $sql .= ' INNER JOIN ( ';
        $sql .= 'SELECT [作成日時], [AspitID], [企業CD], [店舗CD], [部門CD], [納品日], [指定科目CD], [企業食材CD], [仕入先CD], [配送部門CD], [配送ﾊﾟﾀｰﾝCD] ';
        $sql .= '  FROM [WH_発注入力更新2018_実績] WITH(NOLOCK) ';
        $sql .= ' WHERE [WH_発注入力更新2018_実績].[作成日時] = :createDateTime_1 ';
        $sql .= '   AND [WH_発注入力更新2018_実績].[AspitID] = :aspitID_1 ';
        $sql .= '   AND [WH_発注入力更新2018_実績].[企業CD] = :kigyoCode_1 ';
        $sql .= '   AND [WH_発注入力更新2018_実績].[店舗CD] = :tenpoCode_1 ';
        if ($formData['hidZenBumonFlag'] === '0') {
            $sql .= '   AND [WH_発注入力更新2018_実績].[部門CD] = :bumonCode_1 ';
        }
        $sql .= '   AND (   ([発注ID] = -1 AND [発注量] <> 0) ';
        $sql .= '        OR ([発注ID] <> -1 AND [更新ﾌﾗｸﾞ] = 1) ';
        $sql .= '        OR ([発注ID] <> -1 AND [摘要更新ﾌﾗｸﾞ] = 1) ';
        $sql .= '        OR ([発注ID] <> -1 AND [使用日] <> [検索時使用日]) ';
        $sql .= '       ) ';
        $sql .= ' UNION ALL ';
        $sql .= 'SELECT [作成日時], [AspitID], [企業CD], [店舗CD], [部門CD], [納品日], [指定科目CD], [企業食材CD], [仕入先CD], [配送部門CD], [配送ﾊﾟﾀｰﾝCD] ';
        $sql .= '  FROM [WH_発注入力更新2018_小分け追加行] WITH(NOLOCK) ';
        $sql .= ' WHERE [WH_発注入力更新2018_小分け追加行].[作成日時] = :createDateTime_2 ';
        $sql .= '   AND [WH_発注入力更新2018_小分け追加行].[AspitID] = :aspitID_2 ';
        $sql .= '   AND [WH_発注入力更新2018_小分け追加行].[企業CD] = :kigyoCode_2 ';
        $sql .= '   AND [WH_発注入力更新2018_小分け追加行].[店舗CD] = :tenpoCode_2 ';
        if ($formData['hidZenBumonFlag'] === '0') {
            $sql .= '   AND [WH_発注入力更新2018_小分け追加行].[部門CD] = :bumonCode_2 ';
        }
        $sql .= '   AND (   ([発注ID] = -1 AND [発注量] <> 0) ';
        $sql .= '        OR ([発注ID] <> -1 AND [更新ﾌﾗｸﾞ] = 1) ';
        $sql .= '        OR ([発注ID] <> -1 AND [摘要更新ﾌﾗｸﾞ] = 1) ';
        $sql .= '        OR ([発注ID] <> -1 AND [使用日] <> [検索時使用日]) ';
        $sql .= '       ) ';
        $sql .= '   ) AS [WK_実績] ';
        $sql .= '    ON [WH_発注入力更新2018].[作成日時] = [WK_実績].[作成日時] ';
        $sql .= '   AND [WH_発注入力更新2018].[AspitID] = [WK_実績].[AspitID] ';
        $sql .= '   AND [WH_発注入力更新2018].[企業CD] = [WK_実績].[企業CD] ';
        $sql .= '   AND [WH_発注入力更新2018].[店舗CD] = [WK_実績].[店舗CD] ';
        $sql .= '   AND [WH_発注入力更新2018].[部門CD] = [WK_実績].[部門CD] ';
        $sql .= '   AND [WH_発注入力更新2018].[納品日] = [WK_実績].[納品日] ';
        $sql .= '   AND [WH_発注入力更新2018].[指定科目CD] = [WK_実績].[指定科目CD] ';
        $sql .= '   AND [WH_発注入力更新2018].[企業食材CD] = [WK_実績].[企業食材CD] ';
        $sql .= '   AND [WH_発注入力更新2018].[仕入先CD] = [WK_実績].[仕入先CD] ';
        $sql .= '   AND [WH_発注入力更新2018].[配送部門CD] = [WK_実績].[配送部門CD] ';
        $sql .= '   AND [WH_発注入力更新2018].[配送ﾊﾟﾀｰﾝCD] = [WK_実績].[配送ﾊﾟﾀｰﾝCD] ';
        $sql .= ' GROUP BY ';
        $sql .= '       [WH_発注入力更新2018].[仕入先CD] ';
        $sql .= '      ,[WH_発注入力更新2018].[配送部門CD] ';
        $sql .= '      ,[WH_発注入力更新2018].[営業所CD] ';
        $sql .= '      ,[WH_発注入力更新2018].[配送ﾊﾟﾀｰﾝCD] ';
        $sql .= '      ,[WH_発注入力更新2018].[納品日] ';
        $sql .= '      ,[WH_発注入力更新2018].[仕入先名] ';
        $sql .= '      ,[WH_発注入力更新2018].[配送ﾊﾟﾀｰﾝ名称] ';
        $sql .= ' ORDER BY ';
        $sql .= '       [WH_発注入力更新2018].[仕入先CD] ';
        $sql .= '      ,[WH_発注入力更新2018].[配送部門CD] ';
        $sql .= '      ,[WH_発注入力更新2018].[配送ﾊﾟﾀｰﾝCD] ';
        $sql .= '      ,[WH_発注入力更新2018].[納品日] ';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $formData['createDateTime']);
        $stmt->bindStrValue('createDateTime_2', $formData['createDateTime']);
        $stmt->bindStrValue('aspitID_1', $this->getAspitID());
        $stmt->bindStrValue('aspitID_2', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode_1', $formData['tenpoCode']);
        $stmt->bindIntValue('tenpoCode_2', $formData['tenpoCode']);
        if ($formData['hidZenBumonFlag'] === '0') {
            $stmt->bindIntValue('bumonCode_1', $formData['bumonCode']);
            $stmt->bindIntValue('bumonCode_2', $formData['bumonCode']);
        }
        //SQL実行
        return $stmt->selectArrayData();
    }

    /**
     * お気に入り更新処理。
     *
     * @param string $shokuzaiCode 食材CD
     * @param bool   $checked      true:お気に入りにする、false：お気に入り解除
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateFavorite(string $shokuzaiCode, bool $checked)
    {
        $aspitSession = $this->getAspitSession();
        if ($checked) {
            $sql = 'INSERT INTO [M_発注入力_お気に入り食材] ([企業CD],[ﾕｰｻﾞID],[企業食材CD]) VALUES (:kigyoCode, :userId, :shokuzaiCode)';
        } else {
            $sql = 'DELETE FROM [M_発注入力_お気に入り食材] WHERE [企業CD] = :kigyoCode AND [ﾕｰｻﾞID] = :userId AND [企業食材CD] = :shokuzaiCode';
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindStrValue('shokuzaiCode', $shokuzaiCode);
        //SQL実行
        $stmt->executeSql();
    }
}
