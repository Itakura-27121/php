<?php
//インポート
use App\Common\Enum\Food\EnableFilter;
use App\Controller\Food\Master\Item\Tmfb70Define;
use App\View\AspitFoodView;

/**
 * 「配送部門用配送・締時間設定(複写登録)」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $resultData
 * @var array         $leadTimeList
 * @var array         $pickingList
 * @var array         $shimeTimeList
 * @version  Rev 24.8.21  V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 伊藤
 */

$isHaisouSearch = $requestData['searchType'] === Tmfb70Define::SEARCH_TYPE_HAISOU;
?>

<?php if (count($resultData) > 0): ?>
    <div class="flexbox-flex-start">
        <span class="text-notice">※下記一覧より複写先の対象をチェックして「次へ」ボタンを押してください。</span>
    </div>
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
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadMeisai" class="flexbox-flex-start">
        <?= $this->AspitPaginator->toggle_checkbox_on('ページ内', 'loadMeisai_'); ?>
        <?= $this->AspitPaginator->toggle_checkbox_off('ページ内', 'loadMeisai_'); ?>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="copy">複写対象</td>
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
                        <input type="hidden" class="id" value="description_picking">
                    </td>
                    <td class="holiday description">
                        その他休日設定
                        <input type="hidden" class="id" value="description_holiday">
                    </td>
                <?php endif; ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($resultData as $key => $row): ?>
                <?php
                $isShowMultiRows = $requestData['overwriteWithParent'] === EnableFilter::ENABLE || $row['通常発注有無'];
                $rowspan = $isHaisouSearch && $row['ピッキング有無'] ? 2 : 1;
                $beforeRowChikuCode = "";

                switch ($row['参照区分']) {
                    case '1': //基本設定
                        $trClass = 'hacchu-basic';
                        break;
                    case '2': //地区
                        $trClass = 'hacchu-chiku';
                        break;
                    case '3': //店舗
                        $trClass = 'hacchu-tenpo';
                        break;
                    default:
                        $trClass = '';
                        break;
                }
                ?>
                <?php if ($requestData['hacchuType'] === Tmfb70Define::HACCHU_TYPE_ADDITIONAL): ?>
                    <?php if ($key === 0 && $row['参照区分'] !== '1'): ?>
                        <tr class="hacchu-basic">
                            <td class="copy"></td>
                            <td class="name" colspan="2">基本設定</td>
                            <td class="date description">
                                <?php if ($isHaisouSearch): ?>
                                    発注日
                                    <input type="hidden" class="id" value="description_hacchuDate">
                                <?php else: ?>
                                    発注締時間
                                    <input type="hidden" class="id" value="description_shimeTime">
                                <?php endif; ?>
                            </td>
                            <?php if ($isHaisouSearch): ?>
                                <td class="name" colspan="9"></td>
                            <?php else: ?>
                                <td class="name" colspan="7"></td>
                            <?php endif; ?>
                        </tr>
                    <?php endif; ?>
                    <?php if ($row['上位地区CD'] <> 0 && $beforeRowChikuCode <> $row['上位地区CD'] && $row['参照区分'] === '3'): ?>
                        <tr class="hacchu-chiku">
                            <td class="copy"></td>
                            <td class="code">
                                <?= h($row['上位地区CD']) ?>
                            </td>
                            <td class="name">
                                <?= h($row['上位名称']) ?>
                            </td>
                            <td class="date description">
                                <?php if ($isHaisouSearch): ?>
                                    発注日
                                    <input type="hidden" class="id" value="description_hacchuDate">
                                <?php else: ?>
                                    発注締時間
                                    <input type="hidden" class="id" value="description_shimeTime">
                                <?php endif; ?>
                            </td>
                            <?php if ($isHaisouSearch): ?>
                                <td class="name" colspan="9"></td>
                            <?php else: ?>
                                <td class="name" colspan="7"></td>
                            <?php endif; ?>
                        </tr>
                    <?php endif; ?>
                <?php endif; ?>
                <tr class="<?= h($trClass) ?>">
                    <td class="copy">
                        <?php if ($row['配送部門CD'] === $requestData['copyFromHaisouBumonCode']
                            && $row['地区CD'] === $requestData['copyFromChikuCode']
                            && $row['店舗CD'] === $requestData['copyFromTenpoCode']
                            && $row['配送パターンCD'] === $requestData['copyFromHaisouPatternCode']): ?>
                        <?php else: ?>
                            <?= $this->AspitFood->checkbox('copyFlag_' . $key, ['class' => 'copyFlag', 'checked' => $row['選択フラグ']]); ?>
                        <?php endif; ?>
                    </td>
                    <?php if ($row['参照区分'] === Tmfb70Define::ROW_TYPE_BASIC): ?>
                        <td class="name" colspan="2">
                            <?= h($row['名称']) ?>
                        </td>
                    <?php else: ?>
                        <td class="code">
                            <?= h($row['コード']) ?>
                        </td>
                        <td class="name">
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
                                <td class="weekday">
                                    <?= h($leadTimeList[$i][$row["納品日$i"]]) ?>
                                </td>
                            <?php endfor; ?>
                            <td class="picking" rowspan="<?= h($rowspan) ?>"><?= h($pickingList[$row["ピッキング日"]]) ?></td>
                            <td class="holiday"><?= h($row['配送休日表示']) ?></td>
                        <?php else: ?>
                            <td class="parent-notice" colspan="9"><?= h($row['上位設定参照']) ?></td>
                        <?php endif; ?>
                    <?php else: ?>
                        <td class="date description">
                            発注締時間
                            <input type="hidden" class="id" value="description_shimeTime">
                        </td>
                        <?php if ($isShowMultiRows): ?>
                            <?php for ($i = 1; $i <= 7; $i++): ?>
                                <td class="weekday">
                                    <?= h($shimeTimeList[$row["締時間$i"]]) ?>
                                </td>
                            <?php endfor; ?>
                        <?php else: ?>
                            <td class="parent-notice" colspan="7"><?= h($row['上位設定参照']) ?></td>
                        <?php endif; ?>
                    <?php endif; ?>
                </tr>
                <?= $this->AspitFood->hidden('kigyo_' . $key, ['val' => $row["企業CD"]]); ?>
                <?= $this->AspitFood->hidden('chiku_' . $key, ['val' => $row["地区CD"]]); ?>
                <?= $this->AspitFood->hidden('tenpo_' . $key, ['val' => $row["店舗CD"]]); ?>
                <?= $this->AspitFood->hidden('haisouBumon_' . $key, ['val' => $row["配送部門CD"]]); ?>
                <input type="hidden" name="key" value="<?= h($key) ?>"/>
                <?php $beforeRowChikuCode = $row['上位地区CD']; ?>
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
        $prefixList = ['code_', 'name_', 'kubun_', 'amount_', 'rate_', 'fileName_', 'copyFlag_'];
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

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($resultData)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

