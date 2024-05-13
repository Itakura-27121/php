<?php
//インポート
use App\Common\Utility\DateTimeUtility;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 */
?>
<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<?php if ($urlOfBackToMenu): ?>
    <li id="commandBackToMenu" class="text-button command-button">メニュー<br>に戻る</li>
<?php else: ?>
    <li id="commandBackToTop" class="text-button command-button">ＴＯＰ<br>に戻る</li>
<?php endif; ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（右側）の終了 ▲▲▲*/ ?>

<?php $this->start('titleContents'); /*▼▼▼ タイトルコンテンツの開始 ▼▼▼*/ ?>
<!--タイトルコンテンツ-->
<div class="flexbox-space-between">
    <div>
        <div class="title-main">ヘルパーのテスト</div>
    </div>
    <div class="flexbox-flex-end">
        <div>
        </div>
    </div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ 抽出条件コンテンツの開始 ▼▼▼*/ ?>

<div class="criteria-tab-area">
</div>

<div class="criteria-none-tab">

    <h2>アイコンの確認</h2>
    <div>
        <ul style="line-height: 25px">
            <li>AspitFoodHelper->loupeIcon()：<?= $this->AspitFood->loupeIcon() ?></li>
            <li>AspitFoodHelper->resetIcon()：<?= $this->AspitFood->resetIcon() ?></li>
            <li>AspitFoodHelper->cautionIcon()：<?= $this->AspitFood->cautionIcon() ?></li>
            <li>AspitFoodHelper->questionIcon()（※デフォルト）：<?= $this->AspitFood->questionIcon() ?></li>
            <li>AspitFoodHelper->questionIcon(['type'=>'red'])：<?= $this->AspitFood->questionIcon(['type' => 'red']) ?></li>
            <li>AspitFoodHelper->questionIcon(['type'=>'gray'])：<?= $this->AspitFood->questionIcon(['type' => 'gray']) ?></li>
            <li>AspitFoodHelper->questionIcon(['type'=>'white'])：<?= $this->AspitFood->questionIcon(['type' => 'white']) ?></li>
            <li>AspitFoodHelper->toggleIcon()（※初期非表示）：<?= $this->AspitFood->toggleIcons('test') ?></li>
            <li>AspitFoodHelper->toggleIconOn()：<?= $this->AspitFood->toggleIconOn() ?></li>
            <li>AspitFoodHelper->toggleIconOff()：<?= $this->AspitFood->toggleIconOff() ?></li>
            <li>AspitFoodHelper->toggleTriangleIcons()（※初期非表示）：<?= $this->AspitFood->toggleTriangleIcons('test') ?></li>
            <li>AspitFoodHelper->toggleTriangleIconOn()：<?= $this->AspitFood->toggleTriangleIconOn('test', true) ?></li>
            <li>AspitFoodHelper->toggleTriangleIconOff()：<?= $this->AspitFood->toggleTriangleIconOff('test', true) ?></li>
            <li>AspitFoodHelper->fileIcon()：<?= $this->AspitFood->fileIcon() ?></li>
            <li>AspitFoodHelper->pdfIcon()：<?= $this->AspitFood->pdfIcon() ?></li>
            <li>AspitFoodHelper->pdfIcon(['gray' => true])：<?= $this->AspitFood->pdfIcon(['gray' => true]) ?></li>
            <li>AspitFoodHelper->csvIcon()：<?= $this->AspitFood->csvIcon() ?></li>
            <li>AspitFoodHelper->requiredIcon()：<?= $this->AspitFood->requiredIcon() ?></li>
            <li>AspitFoodHelper->requiredIcon(['white'=>true])：<?= $this->AspitFood->requiredIcon(['white' => true]) ?></li>
            <li>AspitFoodHelper->folderIcon()：<?= $this->AspitFood->folderIcon() ?></li>
            <li>AspitFoodHelper->crossMarkIcon()：<?= $this->AspitFood->crossMarkIcon() ?></li>
            <li>AspitFoodHelper->loadingWaitIcon()：<?= $this->AspitFood->loadingWaitIcon() ?></li>
        </ul>
    </div>

    <hr>
    <h2>ボタンの確認</h2>
    <div>
        <ul style="line-height: 25px">
            <li>AspitFoodHelper->fileSelectButton('fileSelectButton')：<?= $this->AspitFood->fileSelectButton('fileSelectButton') ?></li>
            <li>AspitFoodHelper->fileCancelButton('fileCancelButton')：<?= $this->AspitFood->fileCancelButton('fileCancelButton') ?></li>
            <li>AspitFoodHelper->fileCancelButton('fileCancelButtonFalse', 'text-button file-cancel-button')：
                <?= $this->AspitFood->fileCancelButton('fileCancelButtonFalse', 'text-button file-cancel-button') ?>
            </li>
        </ul>
    </div>

    <hr>

    <h2>Htmlヘルパーのlink</h2>
    <p>
        $this->Html->link('プロトタイプ画面へ', ['controller' => '../xxx01sample/prototype', 'action' => 'index', 'fcmode' =>
        0]);<br>
        <?= $this->Html->link('プロトタイプ画面へ', ['controller' => '../xxx01sample/prototype', 'action' => 'index', 'fcmode' => 0]); ?>
    </p>

    <hr>

    <h2>Urlヘルパーのbuild</h2>
    <p>
        $this->Url->build(['controller' => '../uriage/taf100', 'action' => 'index']);<br>
        <?= $this->Url->build(['controller' => '../uriage/taf100', 'action' => 'index']); ?>
    </p>

    <p>
        $this->Url->build(['controller' => '../hacchu4s/tnf000', 'action' => 'index']);<br>
        <?= $this->Url->build(['controller' => '../hacchu4s/tnf000', 'action' => 'index']); ?>
    </p>

    <hr>

    <h2>Viewに実装した関数「$this->getMessage()」を直接呼んでみる</h2>
    <p>
        echo lfToBr(h($this->getMessage(CODE_DB_ERROR)));<br>
        echo '----------';<br>
        echo lfToBr(h($this->getMessage(3001)));<br>
        <?php
        echo '<br>';
        echo lfToBr(h($this->getMessage(CODE_DB_ERROR)));
        echo '<br>';
        echo '----------';
        echo '<br>';
        echo lfToBr(h($this->getMessage(3001)));
        ?>
    </p>

    <hr>

    <h2>PHPのDateで知っておきたいこと</h2>
    <div>
        <ul style="line-height: 25px; font-family: monospace">
            <li>date_create('2024/00/01')・・・<?= date_create('2024/00/01')->format(DateTimeUtility::DATE) ?></li>
            <li>date_create('2024/01/00')・・・<?= date_create('2024/01/00')->format(DateTimeUtility::DATE) ?></li>
            <li>date_create('2024/02/31')・・・<?= date_create('2024/02/31')->format(DateTimeUtility::DATE) ?></li>
            <li>date_create('2024/04/31')・・・<?= date_create('2024/04/31')->format(DateTimeUtility::DATE) ?></li>
            <li>date_create('2024/02/32')・・・<?= var_export(date_create('2024/02/32'), true) ?></li>
            <li>date_create('2024/13/01')・・・<?= var_export(date_create('2024/13/01'), true) ?></li>
        </ul>
    </div>

    <hr>

    <h2>DateTimeUtilityのメソッド</h2>
    <div>
        <ul style="line-height: 25px; font-family: monospace">
            <li>
                date_create()->format(DateTimeUtility::DATE)：<?= date_create()->format(DateTimeUtility::DATE) ?>
            </li>
            <li>
                date_create()->format(DateTimeUtility::DATE_TIME)：<?= date_create()->format(DateTimeUtility::DATE_TIME) ?>
            </li>
            <li>
                date_create()->format(DateTimeUtility::DATE_TIME_MS)：<?= date_create()->format(DateTimeUtility::DATE_TIME_MS) ?>
            </li>
        </ul>
    </div>
    <?php $hourList = ['0.0083', '0.0084', '1.25', '2.51', '3.74', '4.99', '5.9916', '5.9917']; ?>
    <div>
        <ul style="line-height: 25px; font-family: monospace">
            <?php foreach ($hourList as $hourValue): ?>
                <?php $result = DateTimeUtility::convertHourValueToHHMM($hourValue); ?>
                <li>DateTimeUtility::convertHourValueToHHMM('<?= $hourValue ?>')：'<?= $result ?>'</li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>


<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('requestAdditionContents'); /*▼▼▼ 要求部追加コンテンツの開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ 要求部追加コンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('descriptions'); /*▼▼▼ 項目説明レイヤの開始 ▼▼▼*/ ?>
<?php $this->end(); /*▲▲▲ 項目説明レイヤの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
