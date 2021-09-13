<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\AppApi\Dao;

use App\Common\Dao\BaseAspitDao;
use App\Common\Dao\Food\Kintai\KintaiDao;
use App\Common\Enum\ConnectionNo;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitAppAccessData;
use App\Common\Item\AspitItem;
use App\Common\Item\Food\Kintai\KintaiMaster;

/**
 * モバイルアプリ用APIのシフト・休暇申請画面関連用のDAOクラス。
 *
 * ApplyShiftControllerから呼ばれる想定
 *
 * @category DataAccessObject
 * @version  Rev 21.7.29  V2A9-243 勤怠シフトアプリの開発 by 吉村
 */
class ApplyShiftDao extends BaseAspitDao
{
    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info, ConnectionNo::KINTAI);
    }

    /**
     * 勤怠マスタの取得処理。
     *
     * @param AspitAppAccessData $accessData アクセスデータ
     * @return KintaiMaster 勤怠マスタのレコードデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKintaiMaster(AspitAppAccessData $accessData): KintaiMaster
    {
        $dao = new ApplyWorkDao($this->info);
        return $dao->selectKintaiMaster($accessData);
    }

    /**
     * シフト開始時間の取得処理。
     *
     * @param AspitAppAccessData $accessData   アクセスデータ
     * @param KintaiMaster       $kintaiMaster 勤怠マスタのレコードデータ
     * @return string シフト開始時間
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShiftStartTime(AspitAppAccessData $accessData, KintaiMaster $kintaiMaster): string
    {
        $sql = 'SELECT [開始時間] FROM [M_ｼﾌﾄ基本] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($kintaiMaster->getByColName('FC企業CD')) {
            $stmt->bindIntValue('kigyoCode', $kintaiMaster->getByColName('FC企業CD'));
        } else {
            $stmt->bindIntValue('kigyoCode', $accessData->kigyoCode());
        }
        try {
            //単一項目取得
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '00:00';
        }
    }

    /**
     * シフトパターンリストの取得処理。
     *
     * @param AspitAppAccessData $accessData アクセスデータ
     * @return array シフトパターンリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShiftPatternList(AspitAppAccessData $accessData): array
    {
        $sql = 'SELECT [店舗CD],[新店舗CD] FROM [M_社員] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode AND [社員CD] = :employeeCode';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $accessData->kigyoCode());
        $stmt->bindIntValue('employeeCode', $accessData->employeeCode());
        try {
            //単一項目取得
            $employee = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }

        //シフトパターン取得
        $dao = new KintaiDao($this->info);
        $list = $dao->getShiftPatternList($accessData->kigyoCode(), "1", $employee['店舗CD'], $employee['新店舗CD']);
        return array_map(function ($item) {
            return [
                'patternCode' => $item['ﾊﾟﾀｰﾝｺｰﾄﾞ'],
                'patternName' => $item['ﾊﾟﾀｰﾝ名称'],
                'workTimeF'   => $item['開始時刻'],
                'workTimeT'   => $item['終了時刻'],
                'rest1TimeF'  => $item['休憩開始時刻1'],
                'rest1TimeT'  => $item['休憩終了時刻1'],
                'rest2TimeF'  => $item['休憩開始時刻2'],
                'rest2TimeT'  => $item['休憩終了時刻2'],
                'rest3TimeF'  => $item['休憩開始時刻3'],
                'rest3TimeT'  => $item['休憩終了時刻3'],
            ];
        }, $list);
    }

    /**
     * 勤務区分リストの取得処理。
     *
     * @param AspitAppAccessData $accessData   アクセスデータ
     * @param KintaiMaster       $kintaiMaster 勤怠マスタのレコードデータ
     * @return array 勤務区分リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectWorkTypeList(AspitAppAccessData $accessData, KintaiMaster $kintaiMaster): array
    {
        $dao = new ApplyWorkDao($this->info);
        return $dao->selectWorkTypeList($accessData, $kintaiMaster);
    }
}
