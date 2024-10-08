<?php
//インポート
use App\Common\Enum\Food\EnableFilter;
use App\Common\Item\PagingItem;
use App\Controller\Food\Master\Item\Tmf870Define;
use App\View\AspitFoodView;

/**
 * 「配送・締時間設定(基本)」の明細画面のCTPファイル。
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
 * @version  Rev 24.7.4   V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 川村
 */

//検索条件：配送
$isHaisouSearch = $requestData['searchType'] === Tmf870Define::SEARCH_TYPE_HAISOU;
?>

<?php if ($pagingData->total > 0): ?>
    <?php //凡例 ?>
    <div class="sample-container">
        <div class="sample-title">【背景色】</div>
        <div class="sample-kigyo"></div>
        <div class="sample-text">：企業</div>
        <div class="sample-eigyosho"></div>
        <div class="sample-text">：営業所</div>
        <div class="sample-tenpo"></div>
        <div class="sample-text">：店舗</div>
    </div>
    <?php if ($requestData['juchuType'] === Tmf870Define::JUCHU_TYPE_ADDITIONAL): ?>
        <div class="additional-juchu-notice">
            <div>即受け追加受注設定中</div>
            <div>
                ※即受け追加受注設定を行う場合は、一番右端の[即受け追加受注]の<br>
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
                <td class="normal-juchu description">
                    通常受注
                    <input type="hidden" class="id" value="description_normalJuchu">
                </td>
                <td class="code description">
                    コード
                    <input type="hidden" class="id" value="description_code">
                </td>
                <td class="name">名称</td>
                <td class="date"><?= h($isHaisouSearch ? '納品曜日' : '受注曜日') ?></td>
                <td class="weekday sunday">日</td>
                <td class="weekday">月</td>
                <td class="weekday">火</td>
                <td class="weekday">水</td>
                <td class="weekday">木</td>
                <td class="weekday">金</td>
                <td class="weekday saturday">土</td>
                <?php if ($isHaisouSearch): ?>
                    <td class="holiday description">
                        その他休日設定
                        <input type="hidden" class="id" value="description_holiday">
                    </td>
                <?php endif; ?>
                <?php if ($requestData['existAdditionalJuchu'] === '1'): ?>
                    <td class="additional-juchu description">
                        即受け追加受注
                        <input type="hidden" class="id" value="description_additionalJuchu">
                    </td>
                <?php endif; ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <?php
                $isShowParent = true;
                if ($requestData['juchuType'] === Tmf870Define::JUCHU_TYPE_NORMAL) {
                    $isShowMultiRows = $requestData['overwriteWithParent'] === EnableFilter::ENABLE || $row['通常受注有無'];
                } else {
                    $isShowMultiRows = $requestData['overwriteWithParent'] === EnableFilter::ENABLE || $row['通常受注有無'] && $row['追加受注有無'];
                    if ($row['通常受注有無'] && !$row['追加受注有無']) {
                        //上位設定参照の表示制御
                        $isShowParent = false;
                    }
                }
                $rowspan = $isHaisouSearch && $isShowMultiRows ? ($row['ピッキング有無'] ? 3 : 2) : 1;

                switch ($row['参照区分']) {
                    case Tmf870Define::ROW_TYPE_KIGYO: //企業
                        $trClass = 'juchu-kigyo';
                        break;
                    case Tmf870Define::ROW_TYPE_EIGYOSHO: //営業所
                        $trClass = 'juchu-eigyosho';
                        break;
                    case Tmf870Define::ROW_TYPE_TENPO: //店舗
                        $trClass = 'juchu-tenpo';
                        break;
                    default:
                        $trClass = '';
                        break;
                }
                ?>
                <tr class="<?= h($trClass) ?>">
                    <td class="normal-juchu" rowspan="<?= h($rowspan) ?>">
                        <?php if ($row['通常受注有無']): ?>
                            <div id="actionNormalJuchu_<?= h($row['行番号']) ?>" class="modify-button normal-button text-button"
                                 data-juchu-type="<?= h(Tmf870Define::JUCHU_TYPE_NORMAL) ?>"
                                 data-row-number="<?= h($row['行番号']) ?>">
                                設定修正
                            </div>
                        <?php else: ?>
                            <div id="actionNormalJuchu_<?= h($row['行番号']) ?>" class="entry-button normal-button text-button"
                                 data-juchu-type="<?= h(Tmf870Define::JUCHU_TYPE_NORMAL) ?>"
                                 data-row-number="<?= h($row['行番号']) ?>">
                                個別設定
                            </div>
                        <?php endif; ?>
                    </td>
                    <?php if ($row['参照区分'] === Tmf870Define::ROW_TYPE_KIGYO): ?>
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
                            受注日
                            <input type="hidden" class="id" value="description_juchuDate">
                        </td>
                        <?php if ($isShowMultiRows): ?>
                            <?php for ($i = 1; $i <= 7; $i++): ?>
                                <td class="weekday"><?= h($leadTimeList[$i][$row["納品日$i"]]) ?></td>
                            <?php endfor; ?>
                            <td class="holiday" rowspan="<?= h($rowspan) ?>"><?= h($row['配送休日表示']) ?></td>
                        <?php else: ?>
                            <?php if ($isShowParent): ?>
                                <td class="parent-notice" colspan="8"><?= h($row['上位設定参照']) ?></td>
                            <?php else: ?>
                                <td class="parent-notice" colspan="8"></td>
                            <?php endif; ?>
                        <?php endif; ?>
                    <?php else: ?>
                        <td class="date description">
                            受注締時間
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
                    <?php if ($requestData['existAdditionalJuchu'] === '1'): ?>
                        <td class="additional-juchu" rowspan="<?= h($rowspan) ?>">
                            <?php if ($row['追加配送区分'] && $row['通常受注有無']): ?>
                                <?php if ($row['追加受注有無']): ?>
                                    <div id="actionAdditionalJuchu_<?= h($row['行番号']) ?>" class="modify-button normal-button text-button"
                                         data-juchu-type="<?= h(Tmf870Define::JUCHU_TYPE_ADDITIONAL) ?>"
                                         data-row-number="<?= h($row['行番号']) ?>">
                                        設定修正
                                    </div>
                                <?php else: ?>
                                    <div id="actionAdditionalJuchu_<?= h($row['行番号']) ?>" class="entry-button normal-button text-button"
                                         data-juchu-type="<?= h(Tmf870Define::JUCHU_TYPE_ADDITIONAL) ?>"
                                         data-row-number="<?= h($row['行番号']) ?>">
                                        個別設定
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                </tr>
                <?php if ($isHaisouSearch && $isShowMultiRows): ?>
                    <tr>
                        <td class="date description">
                            受注締時間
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
                    <?php if ($row['ピッキング有無']): ?>
                        <tr>
                            <td class="date description">
                                ピッキング日
                                <input type="hidden" class="id" value="description_picking">
                            </td>
                            <?php for ($i = 1; $i <= 7; $i++): ?>
                                <td class="weekday"><?= h($pickingList[$i][$row["ピッキング日$i"]]) ?></td>
                            <?php endfor; ?>
                        </tr>
                    <?php endif; ?>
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

