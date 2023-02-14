<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Utility\Food\Seikyu;

/**
 * パラメータ引継ぎ関数のトレイト。
 *
 * @category Utility
 */
trait ParamsHandoverTrait
{
    /**
     * 引継ぎ検索条件リスト配列 にPOSTされた前画面の情報を引き継ぐ
     * 
     * @param array $arrPostParams フォームデータ配列(前画面からPOSTされた内容)
     * @param array $arrHandoverListSearchParams 引継ぎ検索条件リスト配列
     * @return array $arrHandoverListSearchParams 引継ぎ検索条件リスト配列(前画面の情報を引継ぎ済)
     */
    private function setParams_PostToHandover(array $arrPostParams, array $arrHandoverListSearchParams): array
    {
        foreach($arrHandoverListSearchParams as $strId => $key){
            //POST情報が存在する場合は引き継ぐ(POST情報に無い=増えた項目は配列で設定した初期値のまま)
            switch($key[0])
            {
                default:
                    $arrHandoverListSearchParams[$strId][2] = $arrPostParams[$strId];
            }
        }

        return $arrHandoverListSearchParams;
    }

    /**
     * 一部のPOST情報を編集(上書き)する
     * ※遷移先から戻ってきた際に遷移前の検索結果を再表示するために、検索処理と現在頁の表示に必要な情報のみ上書きする(now_page、画面の検索条件が対象となる)
     * 
     * @param array $arrPostParams フォームデータ配列(前画面からPOSTされた内容)
     * @param array $arrHandoverListSearchParams 引継ぎ検索条件リスト配列
     * @return array $arrPostParams 編集後のPOST情報
     */
    private function setParams_PostEdit(array $arrPostParams, array $arrHandoverListSearchParams): array
    {
        foreach($arrHandoverListSearchParams as $strId => $key){
            //自画面のﾌﾟﾛｸﾞﾗﾑIDだけ引き継ぐ
            if ($this->getProgramId() === $key[1]){
                switch($key[0])
                {
                    default:
                        $arrPostParams[$key[0]] = $arrHandoverListSearchParams[$strId][2];
                }
            }
        }

        return $arrPostParams;
    }

    /**
     * 引継ぎ検索条件リスト配列 に自画面の検索条件情報を引き継ぐ
     * 
     * @param array $arrSearchParams フォームデータ配列(自画面の検索条件)
     * @param int $intNowPage 現在のページ
     * @param array $arrHandoverListSearchParams 引継ぎ検索条件リスト配列
     * @return array $arrHandoverListSearchParams 引継ぎ検索条件リスト配列(前画面の情報を引継ぎ済)
     */
    private function setParams_HandoverToSearch(array $arrSearchParams, int $intNowPage, array $arrHandoverListSearchParams): array
    {
        foreach($arrHandoverListSearchParams as $strId => $key){
            //自画面のﾌﾟﾛｸﾞﾗﾑIDだけ引き継ぐ
            if ($this->getProgramId() === $key[1]){
                switch($key[0])
                {
                    case 'now_page':
                        if ($intNowPage >= 1){
                            $arrHandoverListSearchParams[$strId][2] = $intNowPage;
                        }
                        break;
                    default:
                        $arrHandoverListSearchParams[$strId][2] = empty($arrSearchParams[$key[0]])? '': $arrSearchParams[$key[0]];
                }
            }
        }

        return $arrHandoverListSearchParams;
    }
}