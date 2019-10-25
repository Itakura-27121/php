<?php

/**
 * ・Viewクラス
 * @var \App\View\AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var string                  $resultMessage
 * @var mixed[]                 $meisaiFormData
 * @var string                  $currentDateTime
 * @var mixed[][]               $hacchuShimeDataList
 * @var string                  $displayControlActionSearch
 * @var string                  $displayControlDownload
 * @var int                     $resultCode
 * @var bool                    $showKigyoInfo
 */
?>

<?php if ($resultMessage === ''): ?>
    <?= $this->Form->create(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="detailArea">
        <div id="currentTimeContainer">
            <span id="currentTime"><?= h($currentDateTime) ?></span>　現在
        </div>
        <table id="detailTableTJF390_Aspit">
            <thead>
            <tr>
                <td>処理状況</td>
                <td>仕入先CD</td>
                <td>仕入先名称</td>
                <td>営業所CD</td>
                <td>営業所名称</td>
                <td>受取方法</td>
                <?php if ($showKigyoInfo): ?>
                    <td>企業CD</td>
                    <td>企業名称</td>
                <?php endif; ?>
                <td>処理終了日時</td>
                <?php if ($showKigyoInfo): ?>
                    <td>ASPIT担当営業</td>
                <?php endif; ?>
                <td>営業所緊急窓口</td>
                <td>営業所緊急ﾒｰﾙｱﾄﾞﾚｽ</td>
                <td>営業所緊急電話番号</td>
                <td>営業所緊急FAX番号</td>
                <td>仕入先緊急窓口</td>
                <td>仕入先緊急ﾒｰﾙｱﾄﾞﾚｽ</td>
                <td>仕入先緊急電話番号</td>
                <td>仕入先緊急FAX番号</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($hacchuShimeDataList as $hacchuShimeData): ?>
                <tr>
                    <td><?= h($hacchuShimeData['処理ｽﾃｰﾀｽ']) ?></td>
                    <td><?= h($hacchuShimeData['仕入先CD']) ?></td>
                    <td><?= h($hacchuShimeData['仕入先名']) ?></td>
                    <td><?= h($hacchuShimeData['営業所CD']) ?></td>
                    <td><?= h($hacchuShimeData['営業所名']) ?></td>
                    <td><?= h($hacchuShimeData['発注区分名']) ?></td>
                    <?php if ($showKigyoInfo): ?>
                        <td class="kigyo-code"><?= h($hacchuShimeData['企業CD']) ?></td>
                        <td class="kigyo-name"><?= h($hacchuShimeData['企業名']) ?></td>
                    <?php endif; ?>
                    <td class="shori-end-time"><?= h($hacchuShimeData['処理終了時間']) ?></td>
                    <?php if ($showKigyoInfo): ?>
                        <td class="text-align-left"><?= h($hacchuShimeData['ASPIT営業担当']) ?></td>
                    <?php endif; ?>
                    <td class="text-align-left"><?= h($hacchuShimeData['営業所緊急窓口']) ?></td>
                    <td class="text-align-left"><?= h($hacchuShimeData['営業所緊急ﾒｰﾙｱﾄﾞﾚｽ']) ?></td>
                    <td class="text-align-left"><?= h($hacchuShimeData['営業所緊急電話番号']) ?></td>
                    <td class="text-align-left"><?= h($hacchuShimeData['営業所緊急FAX番号']) ?></td>
                    <td class="text-align-left"><?= h($hacchuShimeData['仕入先緊急窓口']) ?></td>
                    <td class="text-align-left"><?= h($hacchuShimeData['仕入先緊急ﾒｰﾙｱﾄﾞﾚｽ']) ?></td>
                    <td class="text-align-left"><?= h($hacchuShimeData['仕入先緊急電話番号']) ?></td>
                    <td class="text-align-left"><?= h($hacchuShimeData['仕入先緊急FAX番号']) ?></td>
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
