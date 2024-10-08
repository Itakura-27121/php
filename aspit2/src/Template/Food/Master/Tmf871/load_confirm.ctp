<?php
//インポート
use App\Common\Enum\Food\EnableFilter;
use App\Controller\Food\Master\Item\Tmf870Define;
use App\View\AspitFoodView;

/**
 * 「配送・締時間設定(複写登録)」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $resultData
 * @var string        $createDateTime
 * @var array         $leadTimeList
 * @var array         $pickingList
 * @var array         $shimeTimeList
 * @version  Rev 24.7.4   V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 伊藤
 */

$isHaisouSearch = $requestData['searchType'] === Tmf870Define::SEARCH_TYPE_HAISOU;
?>

<?php if (count($resultData) > 0): ?>
    <div class="flexbox-center copy-message-container">
        <span class="message-arrow"></span>
        <div>
            ※更新を行うと、「複写元」の設定情報を「複写先」に反映します。<br>
            <span class="text-red">複写により、複写先で個別設定済みのデータは複写元の設定で上書きされます。ご注意ください。</span>
        </div>
    </div>
    <?php //凡例 ?>
    <div class="sample-container sample-confirm">
        <div class="sample-title">【背景色】</div>
        <div class="sample-kigyo"></div>
        <div class="sample-text">：企業</div>
        <div class="sample-eigyosho"></div>
        <div class="sample-text">：営業所</div>
        <div class="sample-tenpo"></div>
        <div class="sample-text">：店舗</div>
    </div>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'confirmForm', 'type' => 'post']); ?>
    <div class="criteria-none-tab">
        <div class="criteria-group-header">
            複写先
        </div>
        <div class="criteria-group-content">
            <table id="detailTable_loadMeisai" class="detail-table">
                <thead>
                <tr>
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
                </tr>
                </thead>
                <tbody>
                <?php foreach ($resultData as $key => $row): ?>
                    <?php
                    $isShowMultiRows = $requestData['overwriteWithParent'] === EnableFilter::ENABLE || $row['通常受注有無'];
                    $rowspan = $isHaisouSearch && $row['ピッキング有無'] ? 2 : 1;

                    switch ($row['参照区分']) {
                        case '1': //企業
                            $trClass = 'juchu-kigyo';
                            break;
                        case '2': //営業所
                            $trClass = 'juchu-eigyosho';
                            break;
                        case '3': //店舗
                            $trClass = 'juchu-tenpo';
                            break;
                        default:
                            $trClass = '';
                            break;
                    }
                    ?>
                    <tr class="<?= h($trClass) ?>">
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
                                    <td class="weekday">
                                        <?= h($leadTimeList[$i][$row["納品日$i"]]) ?>
                                    </td>
                                <?php endfor; ?>
                                <td class="holiday" rowspan="<?= h($rowspan) ?>"><?= h($row['配送休日表示']) ?></td>
                            <?php else: ?>
                                <td class="parent-notice" colspan="9"><?= h($row['上位設定参照']) ?></td>
                            <?php endif; ?>
                        <?php else: ?>
                            <td class="date description">
                                受注締時間
                                <input type="hidden" class="id" value="description_shimeTime">
                            </td>
                            <?php if ($isShowMultiRows): ?>
                                <?php for ($i = 1; $i <= 7; $i++): ?>
                                    <td class="weekday">
                                        <?= h($shimeTimeList[$row["締時間$i"]]) ?>
                                    </td>
                                <?php endfor; ?>
                            <?php else: ?>
                                <td class="parent-notice" colspan="9"><?= h($row['上位設定参照']) ?></td>
                            <?php endif; ?>
                        <?php endif; ?>
                    </tr>
                    <?php if ($isHaisouSearch): ?>
                        <?php if ($row['ピッキング有無']): ?>
                            <tr>
                                <td class="date description">
                                    ピッキング日
                                    <input type="hidden" class="id" value="description_picking">
                                </td>
                                <?php for ($i = 1; $i <= 7; $i++): ?>
                                    <td class="weekday">
                                        <?= h($pickingList[$i][$row["ピッキング日$i"]]) ?>
                                    </td>
                                <?php endfor; ?>
                            </tr>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <?php
    /**
     * confirmFormに含まれる名称かどうか判定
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
    <?= $this->AspitFood->hidden('createDateTime', ['val' => $createDateTime]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

