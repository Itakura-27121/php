<?php
//インポート
use App\Common\Enum\Food\EnableFilter;
use App\View\AspitFoodView;

/**
 * 「配送部門用配送・締時間設定(複写登録)」の確認画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $resultData
 * @var string        $createDateTime
 * @version  Rev 24.8.21  V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 伊藤
 */

//検索条件：配送
$isHaisouSearch = '1';
?>

<?php if (count($resultData) > 0): ?>
    <div class="flexbox-center copy-message-container">
        <span class="message-arrow"></span>
        <div>
            ※更新を行うと、「複写元」の設定情報を「複写先」に反映します。<br>
            <span class="text-notice">複写により、複写先で個別設定済みのデータは複写元の設定で上書きされます。ご注意ください。</span>
        </div>
    </div>
    <?php //凡例 ?>
    <div class="sample-container">
        <div class="sample-basic"></div>
        <div class="sample-text">：基本設定</div>
        <div class="sample-chiku"></div>
        <div class="sample-text">：地区</div>
        <div class="sample-tenpo"></div>
        <div class="sample-text">：店舗</div>
    </div>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'confirmForm', 'type' => 'post']); ?>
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
                <td class="date"><?= h($isHaisouSearch === '1' ? '納品曜日' : '発注曜日') ?></td>
                <td class="weekday sunday">日</td>
                <td class="weekday">月</td>
                <td class="weekday">火</td>
                <td class="weekday">水</td>
                <td class="weekday">木</td>
                <td class="weekday">金</td>
                <td class="weekday saturday">土</td>
                <?php if ($isHaisouSearch === '1'): ?>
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
                $isShowMultiRows = $requestData['overwriteWithParent'] === EnableFilter::ENABLE || $row['個別設定有無'];
                $parentNotice = '';

                switch ($row['参照区分']) {
                    case '1': //基本設定
                        $trClass = 'hacchu-basic';
                        break;
                    case '2': //地区
                        $trClass = 'hacchu-chiku';
                        $parentNotice = '※' . $row['上位名称'] . 'と同じになります。';
                        break;
                    case '3': //店舗
                        $trClass = 'hacchu-tenpo';
                        $textNotice = $row['上位区分'] ? 'の設定と同じになります' : 'と同じになります';
                        $parentNotice = '※' . $row['上位名称'] . $textNotice;

                        break;
                    default:
                        $trClass = '';
                        break;
                }
                ?>
                <tr class="<?= h($trClass) ?>">
                    <?php if ($row['参照区分'] === '1'): ?>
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
                    <?php if ($isHaisouSearch === '1'): ?>
                        <td class="date description">
                            発注日
                            <input type="hidden" class="id" value="description_juchuDate">
                        </td>
                        <?php if ($isShowMultiRows): ?>
                            <?php for ($i = 1; $i <= 7; $i++): ?>
                                <td class="weekday">
                                    <?= h($row["発注日$i"]) ?>
                                </td>
                            <?php endfor; ?>
                            <td class="picking"><?= h($row['ピッキング日']) ?></td>
                            <td class="holiday"><?= h($row['配送休日']) ?></td>
                        <?php else: ?>
                            <td class="parent-notice" colspan="9"><?= h($parentNotice) ?></td>
                        <?php endif; ?>
                    <?php else: ?>
                        <td class="date description">
                            発注締時間
                            <input type="hidden" class="id" value="description_shimeTime">
                        </td>
                        <?php if ($isShowMultiRows): ?>
                            <?php for ($i = 1; $i <= 7; $i++): ?>
                                <td class="weekday">
                                    <?= h($row["締時間$i"]) ?>
                                </td>
                            <?php endfor; ?>
                        <?php else: ?>
                            <td class="parent-notice" colspan="7"><?= h($parentNotice) ?></td>
                        <?php endif; ?>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($resultData)]); ?>
    <?= $this->AspitFood->hidden('createDateTime', ['val' => $createDateTime]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

