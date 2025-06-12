<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\WebApi\Dao;

//インポート
use App\Common\Dao\AspitStatement;
use App\Common\Dao\BaseAspitDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseArgumentException;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitWebApiAccessData;
use App\Common\Utility\Food\GetsudoTrait;
use App\Common\Utility\Food\NendoTrait;
use App\Controller\WebApi\BaseWebApiController;

/**
 * WebAPIの業務系DAOの基底クラス。
 *
 * WebAPIの業務系DAOはこの基底クラスを継承し、データ抽出時に対象絞り込みを行わなければならない。
 *
 * @category DataAccessObject
 * @version  Rev 25.4.25  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） by 吉村
 */
abstract class BaseWebApiDao extends BaseAspitDao
{
    //region private プロパティ
    /** @var BaseWebApiController */
    private $controller;
    //endregion

    //region コンストラクタ

    /**
     * コンストラクタ。
     *
     * @param BaseWebApiController $controller   WebAPIの基盤コントローラー。
     * @param int                  $connectionNo 接続番号
     */
    public function __construct(BaseWebApiController $controller, int $connectionNo = 0)
    {
        //・BaseAspitDaoのコンストラクタを呼ぶ
        parent::__construct($controller, $connectionNo);
        $this->controller = $controller;
    }
    //endregion

    //region publicメソッド
    /**
     * 参照可店舗の存在チェック処理（『参照可否チェック』用）
     *
     * GET(単一)、PATCH、DELETEメソッドといったURLパスパラメータの企業CD、店舗CDの参照可否チェック用
     *
     * @param string $companyCode 企業CD
     * @param string $storeCode   店舗CD
     * @return bool 参照可店舗の有無
     * @throws AspitDatabaseException データベースエラーの場合
     */
    public function selectExistsTenpoRecord(string $companyCode, string $storeCode): bool
    {
        //SQL構築
        $sql = 'SELECT * FROM [M_店舗] WITH(NOLOCK)';
        //条件リスト＆パラメータ情報
        $conditionList = [];
        $parameterInfoList = new ParameterInfoList();
        //標準絞り込み
        $conditionList[] = $this->getStandardCondition('[M_店舗]', 'prefix');
        $this->addStandardConditionParam($parameterInfoList, 'prefix');
        //企業CD
        $conditionList[] = '[企業CD] = :companyCode';
        $parameterInfoList->addIntValue('companyCode', $companyCode);
        //店舗CD
        $conditionList[] = '[店舗CD] = :store_code';
        $parameterInfoList->addIntValue('store_code', $storeCode);

        //プリペアドステートメント
        $stmt = $this->prepare($sql . ' WHERE ' . implode(' AND ', $conditionList));
        $stmt->bindParameterInfoList($parameterInfoList);

        //存在チェック
        return $stmt->selectExistData();
    }

    //endregion

    //region protectedメソッド
    /**
     * 年度計算・月度計算のための決算月・決算日・年度フラグ・月度フラグ取得処理。
     *
     * @param string $kigyoCode 企業CD
     * @return string[] [決算月・決算日・年度フラグ・月度フラグ]
     * @throws AspitDatabaseException エラー発生時
     */
    protected function selectNendoGetsudoParams(string $kigyoCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [決算月],[決算日],[年度ﾌﾗｸﾞ],[月度ﾌﾗｸﾞ] FROM [M_企業] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);

        try {
            //１行の全項目取得
            $data = $stmt->selectFirstRow();
            return [$data['決算月'], $data['決算日'], $data['年度ﾌﾗｸﾞ'], $data['月度ﾌﾗｸﾞ']];
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseArgumentException($kigyoCode);
        }
    }

    /**
     * AspitWebApiAccessDataの返却
     *
     * @return AspitWebApiAccessData アクセスAPIユーザ情報。
     */
    protected function getAspitWebApiAccessData(): AspitWebApiAccessData
    {
        return $this->controller->getAspitWebApiAccessData();
    }


    /**
     * 標準絞り込み用のSQL式を生成する。
     *
     * 当面は、利用者区分＝3(企業本部)のみ対応。
     * 企業本部用メインテーブルには企業CD、店舗CDが必要。
     *
     * @param string $tableName メインテーブル名
     * @param string $prefix    パラメータ用プレフィックス
     * @param string $baseDate  閉店起点日（※指定するかどうかは仕様の確認必要）
     * @return string 標準絞り込み用のSQL式
     * @throws AspitDatabaseException エラー発生時
     */
    protected function getStandardCondition(string $tableName, string $prefix, string $baseDate = ''): string
    {
        switch ($this->getAspitWebApiAccessData()->userType()) {
            case UserType::HONBU:
                //店舗サブクエリをベースに標準絞り込み用のSQL式を作る
                $template = "EXISTS (SELECT * FROM (__subQuery__) AS 企業店舗 WHERE 企業店舗.企業CD = $tableName.企業CD AND 企業店舗.店舗CD = $tableName.店舗CD)";
                return str_replace('__subQuery__', $this->getSubQuery_Store($prefix, $baseDate), $template);
            //case UserType::SHIIRE:
            //    未実装
            //case UserType::MAKER:
            //    未実装
            default:
                throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * 店舗サブクエリの取得処理。
     *
     * @param string $prefix   パラメータ用プレフィックス
     * @param string $baseDate 閉店起点日（※指定するかどうかは仕様の確認必要）
     * @return string 店舗サブクエリ
     * @throws AspitDatabaseException エラー発生時
     */
    protected function getSubQuery_Store(string $prefix, string $baseDate = ''): string
    {
        $conditionList = [];
        switch ($this->getAspitWebApiAccessData()->fcMode()) {
            case FcMode::NORMAL:
                $conditionList[] = "[企業CD] = :${prefix}_comCode_1";
                break;
            case FcMode::FC_SEE:
                $conditionList[] = "[FCｵｰﾅｰ企業CD] = :${prefix}_comCode_1";
                break;
            case FcMode::FC_SER:
                $conditionList[] = "([企業CD] = :${prefix}_comCode_1 OR [FCｻﾞｰ企業CD] = :${prefix}_comCode_2)";
                break;
            default:
                throw new AspitDatabaseUnexpectedException();
        }
        if ($this::isYmdString($baseDate)) {
            $conditionList[] = <<<PARTS
NOT EXISTS
 (SELECT * FROM [M_店舗詳細] WITH(NOLOCK)
  LEFT JOIN [M_企業修正] WITH(NOLOCK) ON [M_企業修正].[企業CD] = [M_店舗詳細].[企業CD]
  WHERE [M_店舗詳細].[企業CD] = [M_店舗].[企業CD]
  AND [M_店舗詳細].[店舗CD] = [M_店舗].[店舗CD]
  AND [M_店舗詳細].[aspitデータ終了日付] < '9999/99/99'
  AND [M_店舗詳細].[aspitデータ終了日付] < FORMAT(DATEADD(MONTH, -1 * ISNULL([M_企業修正].[終了店舗表示期間],0), :${prefix}_baseDate_1), 'yyyy/MM/dd')
 )
PARTS;
        }
        return 'SELECT [企業CD],[店舗CD],[店舗区分] FROM [M_店舗] WITH(NOLOCK) WHERE ' . implode(' AND ', $conditionList);
    }

    /**
     * 標準絞り込み用のパラメータバインドを行う（AspitStatement版）。
     *
     * 当面は、企業ユーザのみ対応。
     * パラメータ用プレフィックスはgetStandardCondition()と同じ値を指定しなければならない。
     *
     * @param AspitStatement $stmt     プリペアドステートメント
     * @param string         $prefix   パラメータ用プレフィックス
     * @param string         $baseDate 閉店起点日（※指定するかどうかは仕様の確認必要）
     * @throws AspitDatabaseException エラー発生時
     */
    protected function bindStandardConditionParam(AspitStatement $stmt, string $prefix, string $baseDate = '')
    {
        $aspitWebApiAccessData = $this->getAspitWebApiAccessData();
        switch ($aspitWebApiAccessData->userType()) {
            case UserType::HONBU:
                $stmt->bindIntValue("${prefix}_comCode_1", $aspitWebApiAccessData->comCode());
                if ($aspitWebApiAccessData->fcMode() === FcMode::FC_SER) {
                    $stmt->bindIntValue("${prefix}_comCode_2", $aspitWebApiAccessData->comCode());
                }
                if ($this::isYmdString($baseDate)) {
                    $stmt->bindStrValue("${prefix}_baseDate_1", $baseDate);
                }
                break;
            //case UserType::SHIIRE:
            //    未実装
            //case UserType::MAKER:
            //    未実装
            default:
                throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * 標準絞り込み用のパラメータバインドを行う（ParameterInfoList版）。
     *
     * 当面は、企業ユーザのみ対応。
     * パラメータ用プレフィックスはgetStandardCondition()と同じ値を指定しなければならない。
     *
     * @param ParameterInfoList $parameterInfoList パラメータ情報アイテムクラス
     * @param string            $prefix            パラメータ用プレフィックス
     * @param string            $baseDate          閉店起点日（※指定するかどうかは仕様の確認必要）
     * @throws AspitDatabaseException エラー発生時
     */
    protected function addStandardConditionParam(ParameterInfoList $parameterInfoList, string $prefix, string $baseDate = '')
    {
        $aspitWebApiAccessData = $this->getAspitWebApiAccessData();
        switch ($aspitWebApiAccessData->userType()) {
            case UserType::HONBU:
                $parameterInfoList->addIntValue("${prefix}_comCode_1", $aspitWebApiAccessData->comCode());
                if ($aspitWebApiAccessData->fcMode() === FcMode::FC_SER) {
                    $parameterInfoList->addIntValue("${prefix}_comCode_2", $aspitWebApiAccessData->comCode());
                }
                if ($this::isYmdString($baseDate)) {
                    $parameterInfoList->addStrValue("${prefix}_baseDate_1", $baseDate);
                }
                break;
            //case UserType::SHIIRE:
            //    未実装
            //case UserType::MAKER:
            //    未実装
            default:
                throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * 正しい年月日文字列か検査する処理。
     *
     * @param string $dateString 検査対象の文字列
     * @return bool 正しい'yyyy/MM/dd'文字列の場合true
     */
    private static function isYmdString(string $dateString): bool
    {
        if ($dateString === '') {
            return false;
        }
        return ($dateString === date('Y/m/d', strtotime($dateString)));
    }
    //endregion


    //トレイトの追加
    use GetsudoTrait;
    use NendoTrait;
}
