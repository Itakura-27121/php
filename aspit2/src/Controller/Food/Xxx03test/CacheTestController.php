<?php
namespace App\Controller\Food\Xxx03test;

use App\Controller\AppController;
use Cake\Cache\Cache;

class CacheTestController extends AppController
{
    public function index()
    {
        if ($this->request->is('POST')) {
            $data = $this->request->getData('CacheTest');
            if ($data) {
                Cache::write('CacheTest', $data);
            }
        }
    }
}
