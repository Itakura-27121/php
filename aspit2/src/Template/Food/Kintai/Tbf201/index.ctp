<?php
//インポート
use App\Common\Enum\Food\FcMode;
use App\Controller\Food\Kintai\Tbf200Controller AS TBF200;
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
 * @var mixed[]       $patternSelectFormData
 * @var mixed[]       $dlPattern
 * @var string        $shoriMode
 * ・変数
 * @var string        $groupKey
 * @var string        $kubunCode
 * @var string        $kubunName
 * @var string        $trClasses
 * @var string        $editClasses
 * @version  18.11.1  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 * @version  19.4.2   No.17_089 勤怠大改修PJ_3次（s-682） 適用区分設定(tbf203)追加 by 力久
 * @version  Rev 24.4.24  V2A9-1023 有休管理新機能の追加（2次）（s-1106） by 鷺山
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
<li id="commandUpdate" class="text-button command-button command-important display-none">更新</li>
<li id="commandUseDLUpdate" class="text-button command-button">DL使用<br>一括更新</li>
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
        <div id="titleMainPatternConfig" class="title-main"><?= h($mainTitle); ?></div>
        <div class="title-sub"><?= lfToBr(h($subTitle)); ?></div>
    </div>
</div>
<div id="stepCount" class="title-remaining-step display-none"></div>
<div>
    <div id="step1" class="setting-step setting-step-current">ステップ１：パターン選択</div>
    <div class="setting-step-arrow"></div>
    <div id="step2" class="setting-step">ステップ２：項目選択</div>
    <div class="setting-step-arrow"></div>
    <div id="step3" class="setting-step">ステップ３：詳細設定</div>
    <div class="setting-step-arrow"></div>
    <div id="step4" class="setting-step">ステップ４：定期出力設定</div>
    <div class="setting-step-arrow"></div>
    <div id="step5" class="setting-step">ステップ５：抽出条件設定</div>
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
<?php if ($dlPattern): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'patternSelectForm', 'type' => 'post']); ?>
        <div id="resultContainer" class="criteria-group-content result-container">
            <?php
            $groupKey = '-99999';
            $kubunCode = '0';
            ?>
            <table id="criteriaTable" class="detail-table pattern-select-table">
                <thead>
                    <tr>
                        <td>パターン名</td>
                        <td>操作</td>
                        <td>説明</td>
                        <td>DL使用</td>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($dlPattern as $key => $row): ?>
                    <?php if ($row['企業CD'] === '0'): ?>
                        <?php if ($groupKey === '-99999' || $groupKey !== $row['給与ｿﾌﾄCD']): ?>
                            <?php
                            $groupKey = $row['給与ｿﾌﾄCD'];
                            $kubunCode = '0';
                            ?>
                            <tr class="patternGroupToggle" id="<?= $groupKey ?>">
                                <td colspan="4" class="group-header">
                                    <?= $this->AspitFood->toggleIconOn(['class' => 'image-icon toggleIconOn display-none']); ?>
                                    <?= $this->AspitFood->toggleIconOff(['class' => 'image-icon toggleIconOff']); ?>
                                    <span><?= h($row['給与ｿﾌﾄ名称']) ?></span>
                                </td>
                            </tr>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php if ($kubunCode !== $row['区分']
                        && ($row['区分'] === TBF200::DL_PATTERN_EMPLOYEE || $row['区分'] === TBF200::DL_PATTERN_KINTAI
                            || $row['区分'] === TBF200::DL_PATTERN_PAIDHOLIDAY_MNG || $row['区分'] === TBF200::DL_PATTERN_PAIDHOLIDAY_HST)): ?>
                        <?php
                        $kubunCode = $row['区分'];
                        switch ($kubunCode) {
                            case TBF200::DL_PATTERN_KINTAI:
                                $kubunName = '勤怠実績';
                                break;
                            case TBF200::DL_PATTERN_PAIDHOLIDAY_MNG:
                                $kubunName = '有休管理表情報';
                                break;
                            case TBF200::DL_PATTERN_PAIDHOLIDAY_HST:
                                $kubunName = '有休履歴一覧情報';
                                break;
                            default:
                                $kubunName = '従業員情報';
                                break;
                        }
                        ?>
                        <?php if ($row['企業CD'] === '0'): ?>
                            <tr class="patternGroup_<?= $groupKey ?> display-none">
                                <td colspan="4" class="group-header">
                                    <span><?= h($kubunName) ?></span>
                                </td>
                            </tr>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php
                    $trClasses = ($row['企業CD'] === '0') ? 'display-none' : '';
                    $editClasses = ($row['編集可否フラグ']) ? '' : 'display-none';
                    ?>
                    <tr class="patternGroup_<?= $groupKey ?> <?= $trClasses ?>">
                        <td>
                            <span><?= h($row['パターン名称']) ?></span>
                        </td>
                        <td>
                            <div class="action">
                                <div id="<?= $key ?>" class="reset-criteria-button text-button action-text-button patternEdit <?= $editClasses ?>">
                                    編集
                                </div>
                                <div id="<?= $key ?>" class="reset-criteria-button text-button action-text-button patternCopy">
                                    複写
                                </div>
                                <div id="<?= $key ?>" class="reset-criteria-button text-button action-text-button patternDelete <?= $editClasses ?>">
                                    削除
                                </div>
                            </div>
                            <?= $this->AspitFood->hidden('hidPatternCode_' . $key, ['val' => h($row['パターンCD'])]); ?>
                        </td>
                        <td>
                            <span><?= h($row['説明']) ?></span>
                        </td>
                        <td>
                            <?= $this->AspitFood->hidden('useDownload_' . $key, ['val' => '0']); ?>
                            <?= $this->AspitFood->checkbox('useDownload_' . $key, ['class' => 'use-download', 'checked' => h($row['画面表示フラグ'])]); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?= $this->AspitFood->hidden('fcmode', ['val' => h($fcmode)]); ?>
            <?= $this->AspitFood->hidden('meisaiCount', ['val' => count($dlPattern)]); ?>
            <?= $this->AspitFood->hidden('moveMotoStep', ['val' => '1']); ?>
        </div>
        <?= $this->AspitFood->hidden('shoriMode', ['val' => h($shoriMode)]); ?>
        <?= $this->AspitFood->hidden('resetFlag', ['val' => '0']); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<?php /*ステップ５：抽出条件設定で使用する検索レイヤのjs*/ ?>
<?php $this->addSearchLayerList('tenpo'); ?>
