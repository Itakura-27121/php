<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Api\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;

/**
 * セレクトボックス・検索レイヤ用のDAOの基底クラス。
 *
 * @category DataAccessObject
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 19.4.8   No.18_015 軽減税率対応(s-57) 検索レイヤのカスタムエラー画面対応 by 吉村
 */
abstract class BaseSelectboxDao extends BaseAspitFoodDao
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
     * リストデータ存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    abstract public function selectExistList(array $criteria): bool;

    /**
     * セレクトボックス用リストデータ取得処理。
     *
     * @param array $criteria 検索条件
     * @return array
     * @throws AspitException DBエラー発生時
     */
    abstract public function selectList(array $criteria): array;

    /**
     * セレクトボックス用デフォルト値取得処理。
     *
     * ※おそらくはSelectboxHacchuBunruiDao以外でオーバーライドされない。
     *
     * @param array $criteria 検索条件
     * @param array $data     セレクトボックス用リストデータ
     * @return string デフォルト値の指定がある場合、'null'以外。
     */
    public function selectDefaultValue(array $criteria, array $data): string
    {
        if ($criteria) {
            return 'null';
        }
        if ($data) {
            return 'null';
        }
        return 'null';
    }

    /**
     * 検索レイヤ用リストデータ取得処理。
     *
     * @param array      $criteria   検索条件
     * @param PagingItem $pagingData ページネーション用
     * @return PagingItem
     * @throws AspitException DBエラー発生時
     */
    abstract public function selectPageData(array $criteria, PagingItem $pagingData): PagingItem;

    /**
     * 検索レイヤのエラー時（データ無し含む）に独自のエラー画面を使用するかどうか。
     *
     * ※この関数がtrueを返却するようにオーバーライドする場合、xxxx_error.ctpの実装が必要。
     *
     * @param array $criteria 検索条件
     * @return bool 独自のエラー画面を使用する場合、true。
     */
    public function useCustomErrorPage(array $criteria): bool
    {
        return false;
    }
}