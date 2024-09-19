<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「配送・締時間設定(臨時)」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var int           $meisaiCount
 * @version  Rev 24.9.9   V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 川村
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<?php if ($meisaiCount > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>

    <?php /* ▼▼▼ カレンダー領域 ▼▼▼ */ ?>
    <div id="calenderArea_loadMeisai">
        <?php /* 凡例 */ ?>
        <span>【カレンダー内の情報説明】</span>
        <div class="sample-calender-grid-layout">
            <div class="sample-color sample-calender-check"></div>
            <div>：日付を選択時に背景色が変更されます。</div>
            <div class="sample-color sample-calender-haisou">配送設定あり</div>
            <div>：<span>臨時に配送可能に設定</span>している場合に表示されます。</div>
            <div class="sample-color sample-calender-shime-time">締時間設定あり</div>
            <div>：<span>締時間のみ設定</span>している場合に表示されます。</div>
            <div class="sample-color sample-calender-holiday">休日設定あり</div>
            <div>：<span>臨時に休日設定</span>している場合に表示されます。</div>
            <div></div><?php //行間空け用要素 ?>
            <div></div><?php //行間空け用要素 ?>
            <div class="sample-color sample-calender-public-holiday"></div>
            <div>：<span>祝日</span>は背景色が日曜と同等になります。</div>
        </div>
        <div id="calenderTopContainer_loadMeisai" class="flexbox-space-between">
            <div class="flexbox-flex-start">
                <div id="actionPagingPrev6_loadMeisai" class="calender-paging-button text-button">≪ 6週前へ</div>
                <div id="actionPagingPrev1_loadMeisai" class="calender-paging-button text-button">< 1週前へ</div>
            </div>
            <div class="flexbox-center">
                <div id="actionCheckCalender_loadMeisai" class="toggle-checkbox-button text-button">全選択</div>
                <div id="actionUncheckCalender_loadMeisai" class="toggle-checkbox-button text-button">全選択解除</div>
            </div>
            <div class="flexbox-flex-end">
                <div id="actionPagingNext1_loadMeisai" class="calender-paging-button text-button">1週後へ ></div>
                <div id="actionPagingNext6_loadMeisai" class="calender-paging-button text-button">6週後へ ≫</div>
            </div>
        </div>

        <?php /* ★ load_calender.ctp ロード ★ */ ?>
        <div id="calenderContainer_loadMeisai"></div>

        <div id="calenderBottomContainer_loadMeisai" class="flexbox-center">
            <div id="actionEnableFilter_loadMeisai" class="request-action-button text-button">
                選択日で設定を絞り込み
            </div>
            <div id="actionDisableFilter_loadMeisai" class="request-action-button text-button">
                検索実行直後の明細表示
            </div>
        </div>
    </div>
    <?php /* ▲▲▲ カレンダー領域 ▲▲▲ */ ?>

    <?php /* ▼▼▼ 設定対象選択領域 ▼▼▼ */ ?>
    <div id="selectionArea_loadMeisai">
        <?php /* 凡例 */ ?>
        <div class="sample-selection-grid-layout">
            <div class="sample-color sample-selection-eigyosho"></div>
            <div>：営業所</div>
            <div class="sample-color sample-selection-kigyo"></div>
            <div>：企業</div>
            <div class="sample-color sample-selection-tenpo"></div>
            <div>：店舗</div>
        </div>
        <div class="flexbox-flex-start">
            <div id="actionCheckSelection_loadMeisai" class="toggle-checkbox-button text-button">全選択</div>
            <div id="actionUncheckSelection_loadMeisai" class="toggle-checkbox-button text-button">全選択解除</div>
        </div>

        <?php /* ★ load_selection.ctp ロード ★ */ ?>
        <div id="selectionContainer_loadMeisai"></div>

        <div id="selectionBottomContainer_loadMeisai" class="flexbox-center">
            <div id="actionLoadLayer_loadMeisai" class="normal-button text-button">
                休日・追加配送・締時間<br>設定
            </div>
            <div id="actionDelete_loadMeisai" class="normal-button text-button base-color base-color-border">
                設定削除
            </div>
        </div>
    </div>
    <?php /* ▲▲▲ 設定対象選択領域 ▲▲▲ */ ?>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <?php
    /**
     * meisaiFormに含まれる名称かどうか判定
     *
     * TODO 見直し
     *
     * @param string $name 名称
     * @return bool meisaiFormに含まれる名称の場合true
     */
    $includeFormName = function (string $name) {
        $nameList = ['page', 'limit', 'aspitDummy', 'key', 'detailCount'];
        if (in_array($name, $nameList)) {
            return true;
        }
        $prefixList = ['code_', 'name_', 'kubun_', 'amount_', 'rate_', 'fileName_', 'deleteFlag_'];
        foreach ($prefixList as $prefix) {
            if (strpos($name, $prefix) === 0) {
                return true;
            }
        }
        return false;
    };
    ?>
    <?php foreach ($requestData as $name => $value): ?>
        <?php if (!$includeFormName($name)): ?>
            <?php if (is_array($value)): ?>
                <?php foreach ($value as $item): ?>
                    <input type="hidden" name="<?= h("{$name}[]") ?>" value="<?= h($item) ?>"/>
                <?php endforeach; ?>
            <?php else: ?>
                <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
            <?php endif; ?>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>
    <?= $this->AspitFood->hidden('modifiedTargetDate', ['id' => 'modifiedTargetDate_loadMeisai', 'val' => $requestData['targetDate']]) ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

