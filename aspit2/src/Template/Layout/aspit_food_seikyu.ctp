<?php

use App\View\AspitFoodSeikyuView;

/**
 * Aspit業務画面のレイアウトCTPファイル
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitInvoiceControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 * @var string        $urlOfPortal
 * @var string        $urlOfGlobalMenu
 * @var string        $urlOfLocalMenu
 * @var string        $programId
 * @var string        $browserTitle
 * @var string        $fcmode
 * @var array         $jsParameters
 * ・AspitInvoiceViewで設定したView変数
 * @var string        $aspit_food_css
 * @var string        $aspit_food_theme_css
 * @var string        $category_css
 * @var string        $program_css
 * @var string        $program_theme_css
 * @var string        $message_js
 * @var string        $aspit_invoice_js
 * @var string        $program_js
 *
 */
?>
<!DOCTYPE html>
<html lang="ja">
  <head>
  <title><?= $strHeaderTitle ?> | <?= $strUplinkType ?></title>

    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="format-detection" content="telephone=no">

    <?= $this->Html->css('https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.9.0/css/bootstrap-datepicker.min.css') . PHP_EOL ?>
    <?= $this->Html->css('https://code.jquery.com/ui/1.13.0/themes/base/jquery-ui.css') . PHP_EOL ?>
    <?= $this->Html->css('https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.2/css/select2.min.css') . PHP_EOL ?>
    <?= $this->Html->css('https://cdn.jsdelivr.net/gh/StephanWagner/jBox@v1.3.3/dist/jBox.all.min.css') . PHP_EOL ?>
    <?= $this->Html->css('food/seikyu/aspit_Seikyu.css', ['timestamp' => 'force']) . PHP_EOL ?>
    <?= $this->Html->css('food/seikyu/width_rate.css', ['timestamp' => 'force']) . PHP_EOL ?>
    <?= $this->fetch('localCss') ?>
  </head>
  <body>
    <header>
      <div id="header_inner">
        <h1 id="strHeaderTitle"><?= $strHeaderTitle ?></h1>
        <div class="office_area">
          <dl>
            <dt>企業：</dt>
            <dd><?= $strLogonComNameName ?>(<?= $strLogonComNameCode ?>)</dd>
            <dt>会員：</dt>
            <dd><?= $strLogonUserNameName ?>(<?= $strLogonUserNameCode ?>)</dd>
            <dt>種別：</dt>
            <dd><?= $strUplinkType ?></dd>
          </dl>
        </div>
        <?php if($strHeaderLink === 'top'): ?>
          <div class="top_btn_area">
            <a id="confirm_btn" href="../../portal/top" class="btn"><?= $this->Html->image('Food/Seikyu/top.png', ['alt' => 'トップ']) ?></a>
          </div>
        <?php else: ?>
          <div class="btn_area">
            <a id="confirm_btn" href="<?= $strUplink ?>" class="btn_green btn_menu">メニューに戻る</a>
          </div>
        <?php endif; ?>
      </div>
    </header>
    <main>
      <?= $this->fetch('content') ?>
    </main>
    <?= $this->Html->image('icon/LoadingWait.gif', ['id' => 'imageLoadingWait', 'class' => 'loading_wait']) ?>
    <div id="layerLoadingWaitBackground" class="loading_wait"></div>
    <?php /*▼▼▼ JavaScript ▼▼▼*/ ?>
    <?php /*◆ライブラリJS◆*/ ?>
    <?= $this->Html->script('https://code.jquery.com/jquery-3.6.0.min.js') . PHP_EOL ?>
    <?= $this->Html->script('https://code.jquery.com/ui/1.13.0/jquery-ui.js') . PHP_EOL ?>
    <?= $this->Html->script('https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.2/js/select2.min.js') . PHP_EOL ?>
    <?= $this->Html->script('https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.2/js/i18n/ja.js') . PHP_EOL ?>
    <?= $this->Html->script('https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.9.0/js/bootstrap-datepicker.min.js') . PHP_EOL ?>
    <?= $this->Html->script('https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.9.0/locales/bootstrap-datepicker.ja.min.js') . PHP_EOL ?>
    <?= $this->Html->script('https://cdn.jsdelivr.net/gh/StephanWagner/jBox@v1.3.3/dist/jBox.all.min.js') . PHP_EOL ?>
    <?= $this->Html->script('food/seikyu/aspit_Seikyu.js', ['timestamp' => 'force']) . PHP_EOL ?>
    <?= $this->fetch('localScripts') ?>
  </body>
</html>