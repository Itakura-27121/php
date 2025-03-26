<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\AspitItem;

/**
 * 「商品情報基本マスタ」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 23.5.23  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 弓山
 * @version  Rev 25.3.12  V2A9-1156 食の安心情報サービス機能拡張の件（s-1371） by 戸田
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

    //region データ取得SQL

    /**
     * 食の安心機能使用区分の取得処理。
     *
     * @return string 食の安心機能使用区分 1: 使用する 0: 使用しない
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     */
    public function selectFDBKubun(): string
    {
        switch ($this->getAspitSession()->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
                $sql = <<<SQL
SELECT [食の安心情報ｻｰﾋﾞｽ使用区分]
 FROM [M_企業修正] WITH(NOLOCK)
 WHERE [企業CD] = :workComCode
SQL;
                break;
            case UserType::SHIIRE:
                $sql = <<<SQL
SELECT [FDB使用区分]
 FROM [M_仕入先] WITH(NOLOCK)
 WHERE [仕入先CD] = :workComCode
SQL;
                break;
            case UserType::MAKER:
                //メーカーログイン時はチェック不要
                return '1';
            default:
                //サポート無し
                throw new AspitUnexpectedException();
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        try {
            //単一項目取得
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * 設定リストの取得処理。
     *
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShohinInfoMaster(): array
    {
        //SQL構築
        $sql = <<<SQL
        SELECT
         M_FDB商品情報基本.初期表示_業務用商品_基本
        ,M_FDB商品情報基本.初期表示_業務用商品_品質
        ,M_FDB商品情報基本.初期表示_家庭用商品_基本
        ,M_FDB商品情報基本.初期表示_家庭用商品_品質
        ,M_FDB商品情報基本.初期表示_酒類_基本
        ,M_FDB商品情報基本.初期表示_必須項目
        ,M_FDB商品情報基本.初期表示_カテゴリーなし
        ,M_FDB商品情報基本.初期表示_PITS項目
        ,M_FDB商品情報基本.承認機能利用フラグ
        ,M_FDB商品情報基本.ﾒｰﾙｱﾄﾞﾚｽ
        ,M_FDB商品情報基本.前回ﾁｪｯｸ日時
        FROM M_FDB商品情報基本 WITH(NOLOCK)
        WHERE M_FDB商品情報基本.利用者区分 = :userType
           AND M_FDB商品情報基本.[企業CD] = :kigyoCode
        SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $aspitSession = $this->getAspitSession();
        $stmt->bindIntValue('userType', $aspitSession->workUserType());
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        try {
            //１行の全項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //throw new AspitDatabaseUnexpectedException();
            return [
                '初期表示_業務用商品_基本' => 1,
                '初期表示_業務用商品_品質' => 1,
                '初期表示_家庭用商品_基本' => 1,
                '初期表示_家庭用商品_品質' => 1,
                '初期表示_酒類_基本'       => 1,
                '初期表示_必須項目'        => 1,
                '初期表示_カテゴリーなし'  => 1,
                '初期表示_PITS項目'        => 1,
                '承認機能利用フラグ'       => 0,
                'ﾒｰﾙｱﾄﾞﾚｽ'                 => '',
                '前回ﾁｪｯｸ日時'             => '',
            ];
        }
    }

    /**
     * 設定リストの取得処理。
     *
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShohinInfoMasterTab(string $settingCategory): array
    {
        //SQL構築
        $sql = <<<SQL
        SELECT
         1 as 個別設定
        ,M_FDB商品情報通知設定.通知方法_メール通知
        ,M_FDB商品情報通知設定.通知方法_登録依頼に追加
        , CASE
            WHEN M_FDB商品情報通知設定.未確認商品通知期間 > 0
                THEN CAST(M_FDB商品情報通知設定.未確認商品通知期間 AS VARCHAR)
            ELSE ''
            END AS 未確認商品通知期間
        ,M_FDB商品情報通知設定.メニュー関連付け商品変更通知
        ,M_FDB商品情報通知設定.必須項目未登録商品通知
        ,M_FDB商品情報通知設定.通知FLG_商品最終確認後10_11か月
        ,M_FDB商品情報通知設定.通知FLG_商品最終確認後12か月
        ,M_FDB商品情報通知設定.通知FLG_商品最終確認後24か月
        ,M_FDB商品情報通知設定.未確認商品非公開フラグ
        FROM M_FDB商品情報通知設定 WITH(NOLOCK)
        WHERE M_FDB商品情報通知設定.利用者区分 = :userType
           AND M_FDB商品情報通知設定.[企業CD] = :kigyoCode
           AND M_FDB商品情報通知設定.設定区分 = :settingCategory
        SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $aspitSession = $this->getAspitSession();
        $stmt->bindIntValue('userType', $aspitSession->workUserType());
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindIntValue('settingCategory', $settingCategory);
        try {
            //１行の全項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //throw new AspitDatabaseUnexpectedException();
            return [
                '個別設定'                        => 0,
                '通知方法_メール通知'             => 0,
                '通知方法_登録依頼に追加'         => 0,
                '未確認商品通知期間'              => '',
                'メニュー関連付け商品変更通知'    => 0,
                '必須項目未登録商品通知'          => 0,
                '通知FLG_商品最終確認後10_11か月' => 1,
                '通知FLG_商品最終確認後12か月'    => 1,
                '通知FLG_商品最終確認後24か月'    => 1,
                '未確認商品非公開フラグ'          => 1,
            ];
        }
    }
    //endregion


    //region 更新SQL
    /**
     * M_FDB商品情報基本の削除
     * @return int 削除件数
     * @throws AspitDatabaseException
     */
    public function deleteFDBBasicShohinInfo(): int
    {
        //SQL構築
        $sql = <<<SQL
        DELETE FROM M_FDB商品情報基本
        WHERE M_FDB商品情報基本.利用者区分 = :userType
                   AND M_FDB商品情報基本.[企業CD] = :kigyoCode
        SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $aspitSession = $this->getAspitSession();
        $stmt->bindIntValue('userType', $aspitSession->workUserType());
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        return $stmt->executeSql();
    }

    /**
     * M_FDB商品情報通知設定の削除
     * @return int 削除件数
     * @throws AspitDatabaseException
     */
    public function deleteFDBShohinInfoNotificationSettings(): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM M_FDB商品情報通知設定
 WHERE M_FDB商品情報通知設定.利用者区分 = :userType
   AND M_FDB商品情報通知設定.[企業CD] = :kigyoCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $aspitSession = $this->getAspitSession();
        $stmt->bindIntValue('userType', $aspitSession->workUserType());
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        return $stmt->executeSql();
    }

    /**
     * M_FDB商品情報基本 登録
     * @param array $updateInfo 更新情報
     * @return int 登録件数
     * @throws AspitDatabaseException
     */
    public function insertFDBBasicShohinInfo(array $updateInfo, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
        INSERT INTO M_FDB商品情報基本
        (利用者区分
        ,企業CD
        ,初期表示_業務用商品_基本
        ,初期表示_業務用商品_品質
        ,初期表示_家庭用商品_基本
        ,初期表示_家庭用商品_品質
        ,初期表示_酒類_基本
        ,初期表示_必須項目
        ,初期表示_カテゴリーなし
        ,初期表示_PITS項目
        ,承認機能利用フラグ
        ,ﾒｰﾙｱﾄﾞﾚｽ
        ,前回ﾁｪｯｸ日時
        ,ﾕｰｻﾞID
        ,更新日時
        ) VALUES (
          :userType
         ,:kigyoCode
         ,:businessUseShohinBasic
         ,:businessUseShohinQuality
         ,:householdShohinBasic
         ,:householdShohinQuality
         ,:liquorBasic
         ,:requiredItem
         ,:noCategory
         ,:PTISItem
         ,:approvalFunctionUseFlag
         ,:notificationMailAddress
         ,:lastTimeCheckDateTime
         ,:logonUserId
         ,:updateDateTime)
        SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $aspitSession = $this->getAspitSession();
        $stmt->bindIntValue('userType', $aspitSession->workUserType());
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindStrValue('businessUseShohinBasic', $updateInfo['businessUseShohinBasic']);
        $stmt->bindStrValue('businessUseShohinQuality', $updateInfo['businessUseShohinQuality']);
        $stmt->bindStrValue('householdShohinBasic', $updateInfo['householdShohinBasic']);
        $stmt->bindStrValue('householdShohinQuality', $updateInfo['householdShohinQuality']);
        $stmt->bindStrValue('liquorBasic', $updateInfo['liquorBasic']);
        $stmt->bindStrValue('requiredItem', $updateInfo['requiredItem']);
        $stmt->bindStrValue('noCategory', $updateInfo['noCategory']);
        $stmt->bindStrValue('PTISItem', $updateInfo['PTISItem']);
        $stmt->bindStrValue('approvalFunctionUseFlag', $updateInfo['approvalFunctionUseFlag']);
        $stmt->bindStrValue('notificationMailAddress', $updateInfo['notificationMailAddress']);
        $stmt->bindStrValue('lastTimeCheckDateTime', $updateInfo['lastTimeCheckDateTime']);
        $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);

        return $stmt->executeSql();
    }

    /**
     * M_FDB商品情報通知設定 登録
     * @param array $updateInfo 更新情報
     * @return int 登録件数
     * @throws AspitDatabaseException
     */
    public function insertFDBShohinInfoNotificationSettings(array $updateInfo, string $updateDateTime, string $tagName, string $settingCategory): int
    {
        //SQL構築
        $sql = <<<SQL
        INSERT INTO M_FDB商品情報通知設定
        (利用者区分
        ,企業CD
        ,設定区分
        ,通知方法_メール通知
        ,通知方法_登録依頼に追加
        ,未確認商品通知期間
        ,メニュー関連付け商品変更通知
        ,必須項目未登録商品通知
        ,通知FLG_商品最終確認後10_11か月
        ,通知FLG_商品最終確認後12か月
        ,通知FLG_商品最終確認後24か月
        ,未確認商品非公開フラグ
        ,ﾕｰｻﾞID
        ,更新日時
        ) VALUES (
          :userType
         ,:kigyoCode
         ,:settingCategory
         ,:emailNotification
         ,:addToRegistrationRequest
         ,:unconfirmedShohinNotificationPeriod
         ,:shohinChangeNotification
         ,:unregisteredShohinNotification
         ,:lastConfirmationDate10_11
         ,:lastConfirmationDate12
         ,:lastConfirmationDate24
         ,:displayLastConfirmationDate
         ,:logonUserId
         ,:updateDateTime)
        SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $aspitSession = $this->getAspitSession();
        $stmt->bindIntValue('userType', $aspitSession->workUserType());
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindStrValue('settingCategory', $settingCategory);
        $stmt->bindStrValue('emailNotification', $updateInfo['emailNotification' . $tagName]);
        $stmt->bindStrValue('addToRegistrationRequest', $updateInfo['addToRegistrationRequest' . $tagName]);
        $stmt->bindIntValue('unconfirmedShohinNotificationPeriod',
            $updateInfo['unconfirmedShohinNotificationPeriod' . $tagName] === '' ? 0 : $updateInfo['unconfirmedShohinNotificationPeriod' . $tagName]);
        $stmt->bindStrValue('shohinChangeNotification', $updateInfo['shohinChangeNotification' . $tagName]);
        $stmt->bindStrValue('unregisteredShohinNotification', $updateInfo['unregisteredShohinNotification' . $tagName]);
        if ($this->getAspitSession()->workUserType() !== UserType::MAKER || is_null($updateInfo['lastConfirmationDate10_11' . $tagName])) {
            $stmt->bindStrValue('lastConfirmationDate10_11', '0');
        } else {
            $stmt->bindStrValue('lastConfirmationDate10_11', $updateInfo['lastConfirmationDate10_11' . $tagName]);
        }
        if (is_null($updateInfo['lastConfirmationDate12' . $tagName])) {
            $stmt->bindStrValue('lastConfirmationDate12', '0');
        } else {
            $stmt->bindStrValue('lastConfirmationDate12', $updateInfo['lastConfirmationDate12' . $tagName]);
        }
        if (is_null($updateInfo['lastConfirmationDate24' . $tagName])) {
            $stmt->bindStrValue('lastConfirmationDate24', '0');
        } else {
            $stmt->bindStrValue('lastConfirmationDate24', $updateInfo['lastConfirmationDate24' . $tagName]);
        }
        if (is_null($updateInfo['displayLastConfirmationDate' . $tagName])) {
            $stmt->bindStrValue('displayLastConfirmationDate', '0');
        } else {
            $stmt->bindStrValue('displayLastConfirmationDate', $updateInfo['displayLastConfirmationDate' . $tagName]);
        }
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);

        return $stmt->executeSql();
    }

    //endregion

}
