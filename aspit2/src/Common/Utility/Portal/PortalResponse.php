<?php
namespace App\Common\Utility\Portal;

use Cake\Http\Response;

/**
 *
 * @author kitada 
 *        
 */
class PortalResponse extends Response {
	
    /**
     * Create a new instance with the Content-Disposition header set.
     *
     * @param string $filename The name of the file as the browser will download the response
     * @return static
     */
    public function withDownload($filename)
    {
        return $this->withHeader('Content-Disposition', 'attachment; filename*=UTF-8\'\'' . rawurlencode($filename) . '');
    }
}
