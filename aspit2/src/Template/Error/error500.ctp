<?php
//インポート
use App\Common\Item\AspitSession;
use App\View\AppView;
use Cake\Core\Configure;
use Cake\Error\Debugger;

//Viewクラス
/**
 * @var AppView    $this
 * @var string     $message
 * @var \Exception $error
 */

$this->layout = 'aspit_error500';
$this->start('errorText');
$aspitSession = new AspitSession($this->request->session());
echo '発生日時：' . date_create('now')->format('Y/m/d H:i:s') . PHP_EOL;
echo '企業コード：' . $aspitSession->logonComCode() . PHP_EOL;
echo '会員様コード：' . $aspitSession->logonUserId() . PHP_EOL;
$this->end();

if (Configure::read('debug')):
    //$this->layout = 'dev_error';

    $this->assign('title', $message);
    $this->assign('templateName', 'error500.ctp');

    $this->start('file'); //debug=trueの場合のコンテンツ…ココカラ
    ?>
    <?php if (($error->queryString)) : ?>
    <p class="notice">
        <strong>SQL Query: </strong>
        <?= h($error->queryString) ?>
    </p>
<?php endif; ?>
    <?php if (($error->params)) : ?>
    <strong>SQL Query Params: </strong>
    <?php Debugger::dump($error->params) ?>
<?php endif; ?>
    <?php if ($error instanceof Error) : ?>
    <strong>Error in: </strong>
    <?= sprintf('%s, line %s', str_replace(ROOT, 'ROOT', $error->getFile()), $error->getLine()) ?>
<?php endif; ?>
    <?php
    echo $this->element('auto_table_warning');

    if (extension_loaded('xdebug')):
        xdebug_print_function_stack();
    endif;

    echo '<!--__ASPIT_CUSTOM_ERROR__-->';

    $this->end(); //debug=trueの場合のコンテンツ…ココマデ
endif;
?>
<h2><?= __d('cake', 'An Internal Error Has Occurred') ?></h2>
<p class="error">
    <strong><?= __d('cake', 'Error') ?>: </strong>
    <?= h($message) ?>
</p>
<!--__ASPIT_CUSTOM_ERROR__-->
