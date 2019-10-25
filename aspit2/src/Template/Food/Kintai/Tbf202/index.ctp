<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 * @var string        $mainTitle
 * @var string        $subTitle
 * @var string        $module
 * @var bool          $isPopup
 * @var string        $fcmode
 * @var string        $tenpoKubun
 * @var string        $baseDate
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var mixed[]       $convertList
 * @var string        $shoriMode
 * @version  18.11.1  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 * @version  19.4.2   No.17_089 勤怠大改修PJ_3次（s-682） 適用区分設定(tbf203)追加 by 力久
 */
?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->
<li id="commandSearchCondition" class="text-button command-button">条件設定</li>
<li id="commandPattern" class="text-button command-button">パターン<br>設定</li>
<li id="commandConvert" class="text-button command-button">変換表<br>設定</li>
<?php if($fcmode !== FcMode::FC_SEE && $fcmode !== FcMode::FC_SER): ?>
<li id="commandApplyKubun" class="text-button command-button">適用区分<br>設定</li>
<?php endif ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<li id="commandInsertForConvert" class="text-button command-button command-important">新規追加</li>
<li id="commandFixedTermOutputHistory" class="text-button command-button">定期出力<br>実行履歴</li>
<li id="commandLayoutDocument" class="text-button command-button display-none">レイアウト<br>資料</li>
<?php if ($isPopup): ?>
    <li id="commandWindowClose" class="text-button command-button">閉じる</li>
<?php elseif ($urlOfBackToMenu): ?>
    <li id="commandBackToMenu" class="text-button command-button">メニュー<br>に戻る</li>
<?php else: ?>
    <li id="commandBackToTop" class="text-button command-button">ＴＯＰ<br>に戻る</li>
<?php endif; ?>
<?php $this->end(); /*▲▲▲ コマンドリスト（右側）の終了 ▲▲▲*/ ?>

<?php $this->start('titleContents'); /*▼▼▼ タイトルコンテンツの開始 ▼▼▼*/ ?>
<!--タイトルコンテンツ-->
<div class="flexbox-space-between">
    <div>
        <div class="title-main"><?= h($mainTitle); ?></div>
        <div class="title-sub"><?= lfToBr(h($subTitle)); ?></div>
    </div>
</div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ 抽出条件コンテンツの開始 ▼▼▼*/ ?>
<!--抽出条件コンテンツ-->
<?php $this->end(); /*▲▲▲ 抽出条件コンテンツの終了 ▲▲▲*/ ?>

<?php /*▼▼▼ 以降はメインコンテンツ部分 ▼▼▼*/ ?>
<div id="messageContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
<div id="resultContainer">
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'convertListForm', 'type' => 'post']); ?>
    <div id="viewConvertList">
        <div class="criteria-none-tab">
            <table id="criteriaTable" class="detail-table">
                <thead>
                    <tr>
                        <td>変換区分</td>
                        <td>変換区分名</td>
                        <td>明細設定</td>
                        <td>削除</td>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($convertList as $key => $row): ?>
                        <tr>
                            <td>
                                <span><?= h($row['変換区分']) ?></span>
                                <?= $this->AspitFood->hidden('convertKubun', ['class' => 'convert-info', 'val' => $row['変換区分']]); ?>
                            </td>
                            <td>
                                <span><?= h($row['変換区分名']) ?></span>
                                <?= $this->AspitFood->hidden('convertKubunName', ['class' => 'convert-info', 'val' => $row['変換区分名']]); ?>
                            </td>
                            <td>
                                <span class="link-text convertDetailConfig">
                                    明細設定(<?= h($row['変換設定件数']) ?>件)
                                </span>
                            </td>
                            <td>
                                <div class="reset-criteria-button text-button delete-button delete-convert-kubun">
                                    削除
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?= $this->AspitFood->hidden('fcmode', ['val' => h($fcmode)]); ?>
    <?= $this->AspitFood->hidden('shoriMode', ['val' => h($shoriMode)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
</div>