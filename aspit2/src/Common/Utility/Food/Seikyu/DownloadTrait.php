<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Utility\Food\Seikyu;

use Cake\Http\Response;

/**
 * ダウンロードユーティリティ関数のトレイト。
 *
 * @category Utility
 */
trait DownloadTrait
{
    /**
     * ファイルダウンロード
     *
     * @param string $strFilePath  ダウンロードファイルパス
     * @return Response レスポンス
     */
    public function fileDownload(string $strFilePath = ""): Response
    {
        $strFileName = basename($strFilePath);
        $objResponse = $this->response->withFile($strFilePath, ['download' => true, 'name' => $strFileName]);
        return $objResponse;
    }
}