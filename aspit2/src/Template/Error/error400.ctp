<?php
//インポート
use App\View\AppView;
use Cake\Core\Configure;
use Cake\Error\Debugger;

//Viewクラス
/**
 * @var AppView    $this
 * @var string     $message
 * @var \Exception $error
 */

$this->layout = 'error';

if (Configure::read('debug')):
    $this->layout = 'dev_error';

    $this->assign('title', $message);
    $this->assign('templateName', 'error400.ctp');

    $this->start('file');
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
    <?= $this->element('auto_table_warning') ?>
    <?php
    if (extension_loaded('xdebug')):
        xdebug_print_function_stack();
    endif;

    $this->end();
endif;

switch ($code) {
    case 403:
        $this->layout = 'aspit_error400';
        $summary = '403 - 許可されていません: アクセスが拒否されました。';
        $detail = '指定した資格情報を使用して、このディレクトリまたはページを表示するアクセス許可がありません。';
        break;
    case 404:
        $this->layout = 'aspit_error400';
        $summary = '404 - ファイルまたはディレクトリが見つかりません。';
        $detail = '検索中のリソースは削除された可能性があります。または、名前が変更されたか、一時的に使用不可能になっています。';
        break;
}
if ($this->layout === 'aspit_error400') {
    $this->start('summary');
    echo $summary;
    $this->end();
    $this->start('detail');
    echo $detail;
    $this->end();
}
?>
<h2><?= h($message) ?></h2>
<p class="error">
    <strong><?= __d('cake', 'Error') ?>: </strong>
    <?= __d('cake', 'The requested address {0} was not found on this server.', "<strong>'{$url}'</strong>") ?>
</p>
