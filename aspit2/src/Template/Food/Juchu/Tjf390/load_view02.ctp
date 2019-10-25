<?php

use App\Common\Enum\Food\Juchu\HacchuKubun;

/**
 * ・Viewクラス
 * @var \App\View\AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var string                  $resultMessage
 * @var mixed[]                 $meisaiFormData
 * @var string                  $currentDateTime
 * @var mixed[]                 $hacchuShimeDataList
 * @var string                  $displayControlActionSearch
 * @var string                  $displayControlDownload
 * @var int                     $resultCode
 */
?>

<?php if ($resultMessage === ''): ?>
    <?= $this->Form->create(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="detailArea">
        <div id="currentTimeContainer">
            <span id="currentTime"><?= h($currentDateTime) ?></span>　現在
        </div>
        <div id="hacchuShimeInfo">
            <span>発注締処理対象企業（<?= h($meisaiFormData['countWording']) ?>／全件数）： </span>
            <span id="kigyoCount"><?= h($meisaiFormData['kigyoCount']) ?></span>
            <span>／<?= h(count($hacchuShimeDataList)) ?>社中</span>
            <?php if ($meisaiFormData['hacchuKubun'] === HacchuKubun::WEB_DAT || $meisaiFormData['hacchuKubun'] === HacchuKubun::FTP || $meisaiFormData['hacchuKubun'] === HacchuKubun::FAX): ?>
                <span>　　　　　受注データファイル作成状況：</span>
                <span id="juchuDataStatusWording"><?= h($meisaiFormData['juchuDataStatusWording']) ?></span>
            <?php endif; ?>
        </div>
        <table id="detailTableTJF390_Shiire">
            <thead>
            <tr>
                <td>処理状況</td>
                <td>企業CD</td>
                <td>企業名称</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($hacchuShimeDataList as $hacchuShimeData): ?>
                <tr>
                    <td><?= h($hacchuShimeData['処理ﾌﾗｸﾞ']) ?></td>
                    <td><?= h($hacchuShimeData['企業CD']) ?></td>
                    <td><?= h($hacchuShimeData['企業名称']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= $this->Form->end(); ?>
<?php else: ?>
    <div id="resultInfoArea">
        <div class="flexbox-center">
            <span class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
        </div>
    </div>
<?php endif; ?>
<input type="hidden" id="displayControlActionSearch" value="<?= h($displayControlActionSearch) ?>"/>
<input type="hidden" id="displayControlDownload" value="<?= h($displayControlDownload) ?>"/>
<input type="hidden" id="resultCode" value="<?= h($resultCode) ?>"/>
