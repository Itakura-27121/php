<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx03test;

//インポート
use App\Controller\Food\Xxx03test\MemoryTest\MemoryTest_100;
use App\Controller\Food\Xxx03test\MemoryTest\MemoryTest_Small;

/**
 * メモリ消費テストの実験用コントローラー。
 *
 * PHP版の暫定版。
 * URL:/ASPIT_BASE/food/xxx03test/memoryTest/ と対応
 *
 * @category Controller
 */
class MemoryTestController extends BaseAspitTestController
{
    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/xxx03test/memoryTest/index で呼ばれる
     */
    public function index()
    {
        $this->logger->debug('MemoryTestController->index：画面表示');
        $this->viewBuilder()->setLayout('aspit_blank');
    }

    /**
     * 小さなクラスをnewする。
     *
     * URL:/ASPIT_BASE/food/xxx03test/memoryTest/test1 で呼ばれる
     */
    public function test1()
    {
        $this->logger->debug('MemoryTestController->test1：小さなクラスをnewする');

        $memoryUsageBefore = memory_get_usage();

        //・小さなクラスをnewする
        /** @noinspection PhpUnusedLocalVariableInspection */
        $test = new MemoryTest_Small();

        $memoryUsageAfter = memory_get_usage();

        $memoryUsageDiff = $memoryUsageAfter - $memoryUsageBefore;

        $this->viewBuilder()->setLayout('aspit_blank');
        $this->set(compact('memoryUsageBefore', 'memoryUsageAfter', 'memoryUsageDiff'));
    }

    /**
     * トレイト100個をインポートしたクラスをnewする。
     *
     * URL:/ASPIT_BASE/food/xxx03test/memoryTest/test2 で呼ばれる
     */
    public function test2()
    {
        $this->logger->debug('MemoryTestController->test2：トレイト100個をインポートしたクラスをnewする');

        $memoryUsageBefore = memory_get_usage();

        //・トレイト100個をインポートしたクラスをnewする
        /** @noinspection PhpUnusedLocalVariableInspection */
        $test = new MemoryTest_100();

        $memoryUsageAfter = memory_get_usage();

        $memoryUsageDiff = $memoryUsageAfter - $memoryUsageBefore;

        $this->viewBuilder()->setLayout('aspit_blank');
        $this->set(compact('memoryUsageBefore', 'memoryUsageAfter', 'memoryUsageDiff'));
    }
}
