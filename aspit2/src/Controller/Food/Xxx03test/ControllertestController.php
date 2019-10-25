<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx03test;

/**
 * コントローラー側での実験用コントローラー。
 *
 * PHP版の暫定版。
 * URL:/ASPIT_BASE/food/xxx03test/controllertest/ と対応
 *
 * @category Controller
 */
class ControllertestController extends BaseAspitTestController
{
    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/xxx03test/controllertest/index で呼ばれる
     */
    public function index()
    {
        $this->logger->debug('コントローラーの実験用画面初期表示');
        $this->logger->debug('HelpertestController->index：画面表示');
        $this->logger->debug('');
        $this->logger->debug('');


        $this->logger->debug('「GetsudoTrait」のメソッドテスト');
        $this->logger->debug('$this->getGetsudo($date, $shimeDay, $getsudoFlag)');
        $date = '2017/08/15';
        $shimeDay = '99';
        $getsudoFlag = '0';
        $this->logger->debug("date=$date, shimeDay=$shimeDay, getsudoFlag=$getsudoFlag");
        $this->logger->debug($this->getGetsudo($date, $shimeDay, $getsudoFlag));
        $this->logger->debug('');
        $shimeDay = '10';
        $getsudoFlag = '0';
        $this->logger->debug("date=$date, shimeDay=$shimeDay, getsudoFlag=$getsudoFlag");
        $this->logger->debug($this->getGetsudo($date, $shimeDay, $getsudoFlag));
        $this->logger->debug('');
        $shimeDay = '10';
        $getsudoFlag = '1';
        $this->logger->debug("date=$date, shimeDay=$shimeDay, getsudoFlag=$getsudoFlag");
        $this->logger->debug($this->getGetsudo($date, $shimeDay, $getsudoFlag));
        $this->logger->debug('');
        $shimeDay = '25';
        $getsudoFlag = '0';
        $this->logger->debug("date=$date, shimeDay=$shimeDay, getsudoFlag=$getsudoFlag");
        $this->logger->debug($this->getGetsudo($date, $shimeDay, $getsudoFlag));
        $this->logger->debug('');
        $shimeDay = '25';
        $getsudoFlag = '1';
        $this->logger->debug("date=$date, shimeDay=$shimeDay, getsudoFlag=$getsudoFlag");
        $this->logger->debug($this->getGetsudo($date, $shimeDay, $getsudoFlag));
        $this->logger->debug('');
        $this->logger->debug('');

        $this->logger->debug('$this->getGetsudoDate($getsudo, $shimeDay, $getsudoFlag)');
        $getsudo = '2017/08';
        $shimeDay = '99';
        $getsudoFlag = '0';
        $this->logger->debug("getsudo=$getsudo, shimeDay=$shimeDay, getsudoFlag=$getsudoFlag");
        $getsudoDate = $this->getGetsudoDate($getsudo, $shimeDay, $getsudoFlag);
        $this->logger->debug('$getsudoDate[from]=' . $getsudoDate['from']);
        $this->logger->debug('$getsudoDate[to]=' . $getsudoDate['to']);
        $this->logger->debug('');
        $shimeDay = '15';
        $getsudoFlag = '0';
        $this->logger->debug("getsudo=$getsudo, shimeDay=$shimeDay, getsudoFlag=$getsudoFlag");
        $getsudoDate = $this->getGetsudoDate($getsudo, $shimeDay, $getsudoFlag);
        $this->logger->debug('$getsudoDate[from]=' . $getsudoDate['from']);
        $this->logger->debug('$getsudoDate[to]=' . $getsudoDate['to']);
        $this->logger->debug('');
        $shimeDay = '15';
        $getsudoFlag = '1';
        $this->logger->debug("getsudo=$getsudo, shimeDay=$shimeDay, getsudoFlag=$getsudoFlag");
        $getsudoDate = $this->getGetsudoDate($getsudo, $shimeDay, $getsudoFlag);
        $this->logger->debug('$getsudoDate[from]=' . $getsudoDate['from']);
        $this->logger->debug('$getsudoDate[to]=' . $getsudoDate['to']);
        $this->logger->debug('');
        $this->logger->debug('');

        $this->logger->debug('$this->getGetsudoDateByDate($date, $shimeDay)');
        $date = '2017/08/15';
        $shimeDay = '99';
        $this->logger->debug("date=$date, shimeDay=$shimeDay");
        $getsudoDate = $this->getGetsudoDateByDate($date, $shimeDay);
        $this->logger->debug('$getsudoDate[from]=' . $getsudoDate['from']);
        $this->logger->debug('$getsudoDate[to]=' . $getsudoDate['to']);
        $this->logger->debug('');
        $shimeDay = '10';
        $this->logger->debug("date=$date, shimeDay=$shimeDay");
        $getsudoDate = $this->getGetsudoDateByDate($date, $shimeDay);
        $this->logger->debug('$getsudoDate[from]=' . $getsudoDate['from']);
        $this->logger->debug('$getsudoDate[to]=' . $getsudoDate['to']);
        $this->logger->debug('');
        $shimeDay = '25';
        $this->logger->debug("date=$date, shimeDay=$shimeDay");
        $getsudoDate = $this->getGetsudoDateByDate($date, $shimeDay);
        $this->logger->debug('$getsudoDate[from]=' . $getsudoDate['from']);
        $this->logger->debug('$getsudoDate[to]=' . $getsudoDate['to']);
        $this->logger->debug('');


        $this->logger->debug('PHPの関数の実験');
        $this->logger->debug('get_class($this)');
        $this->logger->debug(var_export(get_class($this), TRUE));
        $this->logger->debug('');
        $this->logger->debug('');


        $this->logger->debug('sprintf(\'コード「%s」は登録済みです。\', \'12345\')');
        $this->logger->debug(sprintf('コード「%s」は登録済みです。', '12345'));
        $this->logger->debug('');

        $this->logger->debug('sprintf(\'コード「%1s」は登録済みです。\', \'12345\')');
        $this->logger->debug(sprintf('コード「%1s」は登録済みです。', '12345'));
        $this->logger->debug('');

        $this->logger->debug('sprintf(\'コード「%1$s」は登録済みです。\', \'12345\')');
        $this->logger->debug(sprintf('コード「%1$s」は登録済みです。', '12345'));
        $this->logger->debug('');

        $this->logger->debug('sprintf(\'コード「%1」は登録済みです。\', \'12345\')');
        $this->logger->debug(sprintf('コード「%1」は登録済みです。', '12345'));
        $this->logger->debug('');
        $this->logger->debug('');

        $subject = 'SELECT [仕入先CD],[会計単位],[会計単位名],[予備エリア１],[ﾕｰｻﾞID],[更新日付] FROM [UM_K会計単位マスタ] WHERE [仕入先CD] = 10102905';
        $pattern = '/(FROM|JOIN)/i';
        $this->logger->debug('$subject = ');
        $this->logger->debug($subject);
        $this->logger->debug('$pattern = ');
        $this->logger->debug($pattern);
        $this->logger->debug('preg_match_all($pattern, $subject , $match);');
        preg_match_all($pattern, $subject, $match);
        $this->logger->debug('$match[0] = ');
        $this->logger->debug(var_export($match[0], TRUE));
        $this->logger->debug('');

        $subject = 'select [M_中分類].[中分類CD],[M_中分類].[中分類名称],[M_大分類].[大分類名称] from [M_中分類] with(nolock) left join [M_大分類] on [M_中分類].[企業CD] = [M_大分類].[企業CD] and [M_中分類].[大分類CD] = [M_大分類].[大分類CD]';
        $pattern = '/(FROM|JOIN)/i';
        $this->logger->debug('$subject = ');
        $this->logger->debug($subject);
        $this->logger->debug('$pattern = ');
        $this->logger->debug($pattern);
        $this->logger->debug('preg_match_all($pattern, $subject , $match);');
        preg_match_all($pattern, $subject, $match);
        $this->logger->debug('$match[0] = ');
        $this->logger->debug(var_export($match[0], TRUE));

    }
}
