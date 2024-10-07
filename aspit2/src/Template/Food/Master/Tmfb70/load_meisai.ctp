<?php
//インポート
use App\Common\Enum\Food\EnableFilter;
use App\Common\Item\PagingItem;
use App\Controller\Food\Master\Item\Tmfb70Define;
use App\View\AspitFoodView;

/**
 * 「配送部門用配送・締時間設定(基本)」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @var array         $leadTimeList
 * @var array         $pickingList
 * @var array         $shimeTimeList
 * @version  Rev 24.8.21  V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 伊藤
 */
//検索条件：配送
$isHaisouSearch = $requestData['searchType'] === Tmfb70Define::SEARCH_TYPE_HAISOU;
//店舗名：店舗選択数
$tenpoSelectCount = count($requestData['tenpo']);
//店舗名：「全ての店舗」が選択されているか
$isExistTenpoAll = in_array("0", $requestData['tenpo'])
?>

<?php if ($pagingData->total > 0): ?>
    <?php //凡例 ?>
    <div class="sample-container">
        <div class="sample-title">【背景色】</div>
        <div class="sample-basic"></div>
        <div class="sample-text">：基本設定</div>
        <div class="sample-chiku"></div>
        <div class="sample-text">：地区</div>
        <div class="sample-tenpo"></div>
        <div class="sample-text">：店舗</div>
    </div>
    <?php if ($requestData['hacchuType'] === Tmfb70Define::HACCHU_TYPE_ADDITIONAL): ?>
        <div class="additional-hacchu-notice">
            <div>即受け追加発注設定中</div>
            <div>
                ※即受け追加発注設定を行う場合は、一番右端の[即受け追加発注]の<br>
                「設定修正」もしくは[個別設定」ボタンを押してください。
            </div>
        </div>
    <?php endif; ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadMeisai" class="flexbox-flex-start">
        <div class="flexbox-space-between width-full">
            <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_'); ?>
        </div>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="normal-hacchu description">
                    通常発注
                    <input type="hidden" class="id" value="description_normalHacchu">
                </td>
                <td class="code description">
                    コード
                    <input type="hidden" class="id" value="description_code">
                </td>
                <td class="name">名称</td>
                <td class="date"><?= h($isHaisouSearch ? '納品曜日' : '発注曜日') ?></td>
                <td class="weekday sunday">日</td>
                <td class="weekday">月</td>
                <td class="weekday">火</td>
                <td class="weekday">水</td>
                <td class="weekday">木</td>
                <td class="weekday">金</td>
                <td class="weekday saturday">土</td>
                <?php if ($isHaisouSearch): ?>
                    <td class="picking description">
                        ﾋﾟｯｷﾝｸﾞ日
                        <input type="hidden" class="id" value="description_pickingDate">
                    </td>
                    <td class="holiday description">
                        その他休日設定
                        <input type="hidden" class="id" value="description_holiday">
                    </td>
                <?php endif; ?>
                <td class="additional-hacchu description">即受け追加発注<input type="hidden" class="id" value="description_additionalHacchu"></td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <?php
                $isShowParent = true;
                if ($requestData['hacchuType'] === Tmfb70Define::HACCHU_TYPE_NORMAL) {
                    $isShowMultiRows = $requestData['overwriteWithParent'] === EnableFilter::ENABLE || $row['通常発注有無'];
                } else {
                    $isShowMultiRows = $requestData['overwriteWithParent'] === EnableFilter::ENABLE || $row['通常発注有無'] && $row['追加発注有無'];
                    if ($row['通常発注有無'] && !$row['追加発注有無']) {
                        //上位設定参照の表示制御
                        $isShowParent = false;
                    }
                }
                $rowspan = $isHaisouSearch && $isShowMultiRows ? 2 : 1;
                $isSettingBtn = false;

                switch ($row['参照区分']) {
                    case Tmfb70Define::ROW_TYPE_BASIC: //基本設定
                        $trClass = 'hacchu-basic';
                        if ($tenpoSelectCount > 0 && !$isExistTenpoAll) {
                            //通常発注,即受け追加発注のボタン表示制御
                            $isSettingBtn = true;
                        }
                        break;
                    case Tmfb70Define::ROW_TYPE_CHIKU: //地区
                        $trClass = 'hacchu-chiku';
                        if ($tenpoSelectCount > 0 && !$isExistTenpoAll) {
                            //通常発注,即受け追加発注のボタン表示制御
                            $isSettingBtn = true;
                        }
                        break;
                    case Tmfb70Define::ROW_TYPE_TENPO: //店舗
                        $trClass = 'hacchu-tenpo';
                        break;
                    default:
                        $trClass = '';
                        break;
                }
                ?>
                <tr class="<?= h($trClass) ?>">
                    <td class="normal-hacchu" rowspan="<?= h($rowspan) ?>">
                        <?php if (!$isSettingBtn): ?>
                            <?php if ($row['通常発注有無']): ?>
                                <div id="actionNormalHacchu_<?= h($row['行番号']) ?>" class="modify-button normal-button text-button"
                                     data-hacchu-type="<?= h(Tmfb70Define::HACCHU_TYPE_NORMAL) ?>"
                                     data-row-number="<?= h($row['行番号']) ?>">
                                    設定修正
                                </div>
                            <?php else: ?>
                                <div id="actionNormalHacchu_<?= h($row['行番号']) ?>" class="entry-button normal-button text-button"
                                     data-hacchu-type="<?= h(Tmfb70Define::HACCHU_TYPE_NORMAL) ?>"
                                     data-row-number="<?= h($row['行番号']) ?>">
                                    個別設定
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <?php if ($row['参照区分'] === Tmfb70Define::ROW_TYPE_BASIC): ?>
                        <td class="name" rowspan="<?= h($rowspan) ?>" colspan="2">
                            <?= h($row['名称']) ?>
                        </td>
                    <?php else: ?>
                        <td class="code" rowspan="<?= h($rowspan) ?>">
                            <?= h($row['コード']) ?>
                        </td>
                        <td class="name" rowspan="<?= h($rowspan) ?>">
                            <?= h($row['名称']) ?>
                        </td>
                    <?php endif; ?>
                    <?php if ($isHaisouSearch): ?>
                        <td class="date description">
                            発注日
                            <input type="hidden" class="id" value="description_hacchuDate">
                        </td>
                        <?php if ($isShowMultiRows): ?>
                            <?php for ($i = 1; $i <= 7; $i++): ?>
                                <td class="weekday"><?= h($leadTimeList[$i][$row["納品日$i"]]) ?></td>
                            <?php endfor; ?>
                        <?php else: ?>
                            <?php if ($isShowParent): ?>
                                <td class="parent-notice" colspan="7"><?= h($row['上位設定参照']) ?></td>
                            <?php else: ?>
                                <td class="parent-notice" colspan="7"></td>
                            <?php endif; ?>
                        <?php endif; ?>
                        <td class="picking" rowspan="<?= h($rowspan) ?>"><?= h($pickingList[$row["ピッキング日"]]) ?></td>
                        <td class="holiday" rowspan="<?= h($rowspan) ?>"><?= h($row['配送休日表示']) ?></td>
                    <?php else: ?>
                        <td class="date description">
                            発注締時間
                            <input type="hidden" class="id" value="description_shimeTime">
                        </td>
                        <?php if ($isShowMultiRows): ?>
                            <?php for ($i = 1; $i <= 7; $i++): ?>
                                <td class="weekday"><?= h($shimeTimeList[$row["締時間$i"]]) ?></td>
                            <?php endfor; ?>
                        <?php else: ?>
                            <?php if ($isShowParent): ?>
                                <td class="parent-notice" colspan="7"><?= h($row['上位設定参照']) ?></td>
                            <?php else: ?>
                                <td class="parent-notice" colspan="7"></td>
                            <?php endif; ?>
                        <?php endif; ?>
                    <?php endif; ?>
                    <td class="additional-hacchu" rowspan="<?= h($rowspan) ?>">
                        <?php if (!$isSettingBtn): ?>
                            <?php if ($row['通常発注有無']): ?>
                                <?php if ($row['追加発注有無']): ?>
                                    <div id="actionAdditionalHacchu_<?= h($row['行番号']) ?>" class="modify-button normal-button text-button"
                                         data-hacchu-type="<?= h(Tmfb70Define::HACCHU_TYPE_ADDITIONAL) ?>"
                                         data-row-number="<?= h($row['行番号']) ?>">
                                        設定修正
                                    </div>
                                <?php else: ?>
                                    <div id="actionAdditionalHacchu_<?= h($row['行番号']) ?>" class="entry-button normal-button text-button"
                                         data-hacchu-type="<?= h(Tmfb70Define::HACCHU_TYPE_ADDITIONAL) ?>"
                                         data-row-number="<?= h($row['行番号']) ?>">
                                        個別設定
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php if ($isHaisouSearch && $isShowMultiRows): ?>
                    <tr>
                        <td class="date description">
                            発注締時間
                            <input type="hidden" class="id" value="description_shimeTime">
                        </td>
                        <?php for ($i = 1; $i <= 7; $i++): ?>
                            <td class="weekday">
                                <?php if ($row["納品日$i"] > -1): ?>
                                    <?php //リードタイムが指す曜日の締時間を取得
                                    $leadTimeWeekday = ($i - 1 - $row["納品日$i"] % 7 + 7) % 7 + 1;
                                    ?>
                                    <?= h($shimeTimeList[$row["締時間$leadTimeWeekday"]]) ?>
                                <?php endif; ?>
                            </td>
                        <?php endfor; ?>
                    </tr>
                <?php endif; ?>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <?php
    /**
     * meisaiFormに含まれる名称かどうか判定
     *
     * @param string $name 名称
     * @return bool meisaiFormに含まれる名称の場合true
     */
    $includeFormName = function (string $name) {
        $nameList = ['page', 'limit', 'aspitDummy', 'key', 'detailCount'];
        if (in_array($name, $nameList)) {
            return true;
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

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

