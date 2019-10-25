<?php

/**
 * ・Viewクラス
 * @var \App\View\AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string                  $urlOfBackToMenu
 * @var string                  $mainTitle
 * @var string                  $subTitle
 * @var string                  $categoryId
 * @var string                  $fcmode
 * @var string                  $tenpoKubun
 * @var string                  $baseDate
 * @var bool                    $isAspit
 * @var bool                    $isTenpo
 * ・コントローラーで設定したView変数
 * @var string                  $resultMessage
 * @var string                  $exeStatusFlag
 */
?>
<div class="flexbox-center">
    <div id="messageText" class="notice-message process-message"><p><?= h($resultMessage) ?></p></div>
    <input type="hidden" id="view03Check" name="view03Check" value="<?= h($exeStatusFlag) ?>">
    <input type="hidden" id="view03CheckErrorMessage" value="<?= h($resultMessage) ?>">
</div>
