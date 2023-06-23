<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;

/**
 * 「商品情報基本マスタ」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 23.5.23  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 弓山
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
                '初期表示_業務用商品_基本' => 0,
                '初期表示_業務用商品_品質' => 0,
                '初期表示_家庭用商品_基本' => 0,
                '初期表示_家庭用商品_品質' => 0,
                '初期表示_酒類_基本'      => 0,
                '初期表示_必須項目'       => 0,
                '初期表示_カテゴリーなし'  => 0,
                '初期表示_PITS項目'      => 0,
                '承認機能利用フラグ'      => 0,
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
        ,M_FDB商品情報通知設定.通知方法_ポップアップ通知
        ,M_FDB商品情報通知設定.通知方法_登録依頼に追加
        ,M_FDB商品情報通知設定.未確認商品通知期間
        ,M_FDB商品情報通知設定.メニュー関連付け商品変更通知
        ,M_FDB商品情報通知設定.必須項目未登録商品通知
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
                '個別設定'                  => 0,
                '通知方法_メール通知'         => 0,
                '通知方法_ポップアップ通知'    => 0,
                '通知方法_登録依頼に追加'      => 0,
                '未確認商品通知期間'          => 0,
                'メニュー関連付け商品変更通知'  => 0,
                '必須項目未登録商品通知'       => 0,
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
        ,ﾕｰｻﾞID
        ,更新日時
        ) VALUES (
          :userType
         ,:kigyoCode
         ,:businessUseProductBasic
         ,:businessUseProductQuality
         ,:householdProductBasic
         ,:householdProductQuality
         ,:liquorBasic
         ,:requiredItem
         ,:noCategory
         ,:PTISItem
         ,:approvalFunctionUseFlag
         ,:logonUserId
         ,:updateDateTime)
        SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $aspitSession = $this->getAspitSession();
        $stmt->bindIntValue('userType', $aspitSession->workUserType());
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindStrValue('businessUseProductBasic', $updateInfo['businessUseProductBasic']);
        $stmt->bindStrValue('businessUseProductQuality', $updateInfo['businessUseProductQuality']);
        $stmt->bindStrValue('householdProductBasic', $updateInfo['householdProductBasic']);
        $stmt->bindStrValue('householdProductQuality', $updateInfo['householdProductQuality']);
        $stmt->bindStrValue('liquorBasic', $updateInfo['liquorBasic']);
        $stmt->bindStrValue('requiredItem', $updateInfo['requiredItem']);
        $stmt->bindStrValue('noCategory', $updateInfo['noCategory']);
        $stmt->bindStrValue('PTISItem', $updateInfo['PTISItem']);
        $stmt->bindStrValue('approvalFunctionUseFlag', $updateInfo['approvalFunctionUseFlag']);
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
        ,通知方法_ポップアップ通知
        ,通知方法_登録依頼に追加
        ,未確認商品通知期間
        ,メニュー関連付け商品変更通知
        ,必須項目未登録商品通知
        ,ﾕｰｻﾞID
        ,更新日時
        ) VALUES (
          :userType
         ,:kigyoCode
         ,:settingCategory
         ,:emailNotification
         ,:popupNotification
         ,:addToRegistrationRequest
         ,:unconfirmedProductNotificationPeriod
         ,:productChangeNotification
         ,:unregisteredProductNotification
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
        $stmt->bindStrValue('popupNotification', $updateInfo['popupNotification' . $tagName]);
        $stmt->bindStrValue('addToRegistrationRequest', $updateInfo['addToRegistrationRequest' . $tagName]);
        $stmt->bindStrValue('unconfirmedProductNotificationPeriod', $updateInfo['unconfirmedProductNotificationPeriod' . $tagName]);
        $stmt->bindStrValue('productChangeNotification', $updateInfo['productChangeNotification' . $tagName]);
        $stmt->bindStrValue('unregisteredProductNotification', $updateInfo['unregisteredProductNotification' . $tagName]);
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);

        return $stmt->executeSql();
    }

   //endregion

}
