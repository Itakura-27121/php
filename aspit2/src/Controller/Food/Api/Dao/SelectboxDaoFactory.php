<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Api\Dao;

//インポート
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Exception\AspitUnimplementedException;
use App\Common\Item\AspitItem;
use ReflectionClass;
use ReflectionException;

/**
 * セレクトボックス・検索レイヤ用のDAOのファクトリクラス。
 *
 * @category DataAccessObject
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 */
final class SelectboxDaoFactory
{
    /**
     * セレクトボックス・検索レイヤ用のDAOを作成して返却する。
     *
     * @param AspitItem $info Aspit基盤情報。
     * @param string    $type セレクトボックスの種類
     * @return BaseSelectboxDao
     * @throws AspitException $typeで指定された種類が未実装の場合
     */
    public static function createSelectboxDao(AspitItem $info, string $type): BaseSelectboxDao
    {
        //リフレクションを使用してDAOクラスを生成
        $className = 'App\Controller\Food\Api\Dao\Selectbox' . ucwords($type) . 'Dao';
        try {
            $refClass = new ReflectionClass($className);
            $dao = $refClass->newInstance($info);
        } /** @noinspection PhpRedundantCatchClauseInspection */ catch (ReflectionException $e) {
            throw new AspitUnimplementedException('未実装です：type＝' . $className, $e);
        }
        if ($dao instanceof BaseSelectboxDao) {
            return $dao;
        } else {
            throw new AspitUnexpectedException('想定外のエラーが発生しました：' . var_export($dao, true));
        }
    }
}