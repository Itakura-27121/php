<script>
  arrPostParams = <?= json_encode($arrPostParams) ?>;
  arrTenpoData = <?= json_encode($arrTenpoData) ?>;
  objHelperPagingData_data = <?= json_encode($objHelperPagingData->data) ?>;
  strTitleName = "<?= $strTitleName ?>";
</script>
<?php
//画面毎のcss、jsはここで指定
$this->append('localCss', $this->Html->css('food/seikyu/width_rate.css',['timestamp' => 'force']));
$this->append('localCss', $this->Html->css('food/seikyu/ashw018.css',['timestamp' => 'force']));
$this->append('localScripts', $this->Html->script('food/seikyu/ashw018.js',['timestamp' => 'force']));
?>
      <div class="main_inner">

        <div class="tabs">
          <div style="display: flex; justify-content: space-between;">
            <div style="display: flex;">
              <label class="tab_item" onclick="move('omote');">請求書おもて</label>
              <label class="tab_item active">店舗・部門明細</label>
              <label class="tab_item" onclick="move('shohin');">商品明細</label>
              <label class="tab_item" onclick="move('rireki');">改訂履歴</label>
            </div>
            <div style="display: flex; gap: 30px;">
              <?php if(!$arrTenpoData['削除ﾌﾗｸﾞ']): ?>
              <a href="javascript:void(0);" id="btn_preview" name="btn_preview" class="btn btn_green" onClick="previewPdf('<?= $arrPostParams["hid_seikyusyo_no"] ?>','<?= $arrPostParams["hid_kaitei_no"] ?>');">プレビュー</a>
              <?php endif ?>
              <a href="javascript:void(0);" id="btn_back" name="btn_back" class="btn btn_lightgray">戻る</a>
            </div>
          </div>

          <div class="contents">
            <div class="contents_inner">
              <?php //相関エラー表示 ?>
              <?php if(!empty($arrErrorList['area'])): ?>
                <div class='error_area'>
                  <ul>
                    <li><?= h(implode('</li><li>', $arrErrorList['area'])) ?></li>
                  </ul>
                </div>
              <?php endif; ?>

              <div style="display: flex;">
                <div class='search_conditions_area nomargin' style="flex-basis: 50%;">
                  <dl class="table_input">
                    <dt>
                      営業所
                    </dt>
                    <dd class="item1 flex">
                      <input type="text" class="txt w100 disabled" value="<?= ($arrTenpoData['営業所CD'] !== "0") ? h($arrTenpoData['営業所CD'] . " " . $arrTenpoData['営業所名']): "" ?>" readonly>
                    </dd>
                    <dt>
                      受取側 企業
                    </dt>
                    <dd class="item1 flex">
                      <input type="text" class="txt w100 disabled" value="<?= h($arrTenpoData['受取側企業CD'] . " " . $arrTenpoData['受取側企業名']) ?>" readonly>
                    </dd>
                    <dt>
                      受取側 店舗
                    </dt>
                    <dd class="item1 flex">
                      <input type="text" class="txt w100 disabled" value="<?= ($arrTenpoData['受取側店舗CD'] !== "0") ? h($arrTenpoData['受取側店舗CD'] . " " . $arrTenpoData['受取側店舗名']): "" ?>" readonly>
                    </dd>
                    <dt>
                      受取側 部門
                    </dt>
                    <dd class="item1 flex">
                      <input type="text" class="txt w100 disabled" value="<?= ($arrTenpoData['受取側部門CD'] !== "0")? h($arrTenpoData['受取側部門CD'] . " " . $arrTenpoData['受取側部門名']): "" ?>" readonly>
                    </dd>
                  </dl>
                  <dl class="table_input table_margin">
                    <dt>
                      請求書番号
                    </dt>
                    <dd class="item1 flex">
                      <input type="text" class="txt w30 disabled" value="<?= h($arrTenpoData['請求書番号']) ?>" readonly>
                      <input type="text" class="txt w10 disabled" value="<?= h($arrTenpoData['改訂番号']) ?>" readonly>
                    </dd>
                    <dt>
                      公開日時
                    </dt>
                    <dd class="item1 flex">
                      <input type="text" class="txt w40 disabled" value="<?= h($arrTenpoData['公開日時']) ?>" readonly>
                    </dd>
                    <dt>
                      書式
                    </dt>
                    <dd class="item1 flex">
                      <input type="text" class="txt w80 disabled" value="<?= h($arrTenpoData['書式']) ?>" readonly>
                    </dd>
                  </dl>
                </div>
              </div>

              <?= $this->AspitFood->formCreate('data_form', ['type' => 'post', 'id' => 'data_form', 'class' => 'data_form']); ?>
                <?php foreach($arrPostParams as $strKey => $strValue): ?>
                <input type='hidden' name='<?= h($strKey) ?>' id='<?= h($strKey) ?>' value='<?= h($strValue) ?>'>
                <?php endforeach ?>
                <?php foreach($arrHandoverListSearchParams as $strId => $key): ?>
                  <?php if (is_array($key[2]) === true) : ?>
                    <?php foreach($key[2] as $strVal): ?>
                      <?= $this->AspitFood->hidden($strId . '[]', ['val' => $strVal]); ?>
                    <?php endforeach ?>
                  <?php else : ?>
                    <?= $this->AspitFood->hidden($strId, ['val' => $key[2]]); ?>
                  <?php endif ?>
                <?php endforeach ?>
                <input type='hidden' name='hid_tenpu_download_uuid' id='hid_tenpu_download_uuid' value=''>
              <?= $this->AspitFood->formEnd(); ?>
              <?= $this->AspitFood->formCreate(NULL, [
                'id'  => 'gotoAshw017Form', 'type' => 'post', 'target' => '',
                'url' => $this->Url->build(['controller' => 'ashw017', 'prefix' => 'food/seikyu', '_base' =>false])
              ]); ?>
                <?= $this->AspitFood->hidden('form_type', ['val' => "back"]); ?>
                <?php foreach($arrHandoverListSearchParams as $strId => $key): ?>
                  <?php if (is_array($key[2]) === true) : ?>
                    <?php foreach($key[2] as $strVal): ?>
                      <?= $this->AspitFood->hidden($strId . '[]', ['val' => $strVal]); ?>
                    <?php endforeach ?>
                  <?php else : ?>
                    <?= $this->AspitFood->hidden($strId, ['val' => $key[2]]); ?>
                  <?php endif ?>
                <?php endforeach ?>
              <?= $this->AspitFood->formEnd(); ?>

              <?php if($objHelperPagingData->data): ?>
              <?= $this->AspitSeikyu->viewPageIndex('page_index_goto_page_ashw018', '行数') ?>
              <?php
              switch($arrTenpoData['消費税計算単位'])
              {
                case "企業単位":
                case "伝票単位":
              ?>
              <div class='list_area'>
                <table>
                  <colgroup>
                    <col class='w75'><!-- 摘要 -->
                    <col class='w10'><!-- 税率 -->
                    <col class='w15'><!-- 金額(税抜) -->
                  </colgroup>
                  <thead>
                    <tr>
                      <th>摘要</th>
                      <th>税率</th>
                      <th>金額(税抜)</th>
                    </tr>
                  </thead>
                  <tbody class="odd">
                    <?php
                    $strKaiso1 = "";
                    $strKaiso1Old = "";
                    $strKaiso2 = "";
                    $strKaiso2Old = "";
                    $strGokei = "";
                    $strGokeiOld = "";
                    foreach ($objHelperPagingData->data as $row):
                      $strKaiso1 = $row['摘要集計１階層CD'] . " " . $row['摘要集計１階層名称'];
                      if($strKaiso1Old === $strKaiso1) $strKaiso1 = "";
                      else $strKaiso1Old = $strKaiso1;
                      $strKaiso2 = $row['摘要集計２階層CD（１段ネスト）'] . " " . $row['摘要集計２階層名称（１段ネスト）'];
                      if($strKaiso2Old === $strKaiso2) $strKaiso2 = "";
                      else $strKaiso2Old = $strKaiso2;
                      $strGokei = $row['合計タイトル'];
                      if($strGokeiOld === $strGokei) $strGokei = "";
                      else $strGokeiOld = $strGokei;
                      ?>
                      <tr>
                        <?php if($row['ﾚｺｰﾄﾞ区分'] == 9): ?>
                        <td class="txt_right">
                        <?php else: ?>
                        <td>
                        <?php endif ?>
                          <?php if($row['ﾚｺｰﾄﾞ区分'] == 3) echo "　"; ?>
                          <?= h($strKaiso1) ?>
                          <?= h($strKaiso2) ?>
                          <?= h($strGokei) ?>
                          <?php if($row['ﾚｺｰﾄﾞ区分'] == 9) echo "　"; ?>
                        </td>
                        <?php if(in_array($row['ﾚｺｰﾄﾞ区分'], [3, 9])): ?>
                        <td class="txt_right"><?= h($row['税率']) ?></td>
                        <td class="txt_right"><?= h(number_format((int)$row['金額（税抜）'])) ?></td>
                        <?php elseif($row['ﾚｺｰﾄﾞ区分'] === 1): ?>
                        <td class="txt_right"><?= (empty($row['税率']))?         '&nbsp;': h($row['税率']) ?></td>
                        <td class="txt_right"><?= (empty($row['金額（税抜）']))? '&nbsp;': h(number_format((int)$row['金額（税抜）'])) ?></td>
                        <?php else: ?>
                        <td class="txt_right" style="height: 30px"><?= h($row['税率']) ?></td>
                        <td class="txt_right" style="height: 30px"><?= (empty($row['金額（税抜）']))? '&nbsp;': h(number_format((int)$row['金額（税抜）'])) ?></td>
                        <?php endif ?>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
              <?php
                  break;
                case "店舗部門単位":
              ?>
              <div class='list_area'>
                <table>
                  <colgroup>
                    <col class='w45'><!-- 摘要 -->
                    <col class='w10'><!-- 税率 -->
                    <col class='w15'><!-- 金額（税抜） -->
                    <col class='w15'><!-- 消費税額 -->
                    <col class='w15'><!-- 金額（税込） -->
                  </colgroup>
                  <thead>
                    <tr>
                      <th>摘要</th>
                      <th>税率</th>
                      <th>金額(税抜)</th>
                      <th>消費税額</th>
                      <th>金額(税込)</th>
                    </tr>
                  </thead>
                  <tbody class="odd">
                  <?php
                    $strKaiso1 = "";
                    $strKaiso1Old = "";
                    $strKaiso2 = "";
                    $strKaiso2Old = "";
                    $strGokei = "";
                    $strGokeiOld = "";
                    foreach ($objHelperPagingData->data as $row):
                      $strKaiso1 = $row['摘要集計１階層CD'] . " " . $row['摘要集計１階層名称'];
                      if($strKaiso1Old === $strKaiso1) $strKaiso1 = "";
                      else $strKaiso1Old = $strKaiso1;
                      $strKaiso2 = $row['摘要集計２階層CD（１段ネスト）'] . " " . $row['摘要集計２階層名称（１段ネスト）'];
                      if($strKaiso2Old === $strKaiso2) $strKaiso2 = "";
                      else $strKaiso2Old = $strKaiso2;
                      $strGokei = $row['合計タイトル'];
                      if($strGokeiOld === $strGokei) $strGokei = "";
                      else $strGokeiOld = $strGokei;
                      ?>
                      <tr>
                        <?php if($row['ﾚｺｰﾄﾞ区分'] == 9): ?>
                        <td class="txt_right">
                        <?php else: ?>
                        <td>
                        <?php endif ?>
                          <?php if($row['ﾚｺｰﾄﾞ区分'] == 3) echo "　"; ?>
                          <?= h($strKaiso1) ?>
                          <?= h($strKaiso2) ?>
                          <?= h($strGokei) ?>
                        </td>
                        <?php if(in_array($row['ﾚｺｰﾄﾞ区分'], [3, 9])): ?>
                        <td class="txt_right"><?= h($row['税率']) ?></td>
                        <td class="txt_right"><?= h(number_format((int)$row['金額（税抜）'])) ?></td>
                        <td class="txt_right"><?= h(number_format((int)$row['消費税額'])) ?></td>
                        <td class="txt_right"><?= h(number_format((int)$row['金額（税込）'])) ?></td>
                        <?php elseif($row['ﾚｺｰﾄﾞ区分'] === 1): ?>
                        <td class="txt_right"><?= (empty($row['税率']))?         '&nbsp;': h($row['税率']) ?></td>
                        <td class="txt_right"><?= (empty($row['金額（税抜）']))? '&nbsp;': h(number_format((int)$row['金額（税抜）'])) ?></td>
                        <td class="txt_right"><?= (empty($row['消費税額']))?     '&nbsp;': h(number_format((int)$row['消費税額'])) ?></td>
                        <td class="txt_right"><?= (empty($row['金額（税込）']))? '&nbsp;': h(number_format((int)$row['金額（税込）'])) ?></td>
                        <?php else: ?>
                        <td class="txt_right" style="height: 30px"><?= h($row['税率']) ?></td>
                        <td class="txt_right" style="height: 30px"><?= (empty($row['金額（税抜）']))? '&nbsp;': h(number_format((int)$row['金額（税抜）'])) ?></td>
                        <td class="txt_right" style="height: 30px"><?= (empty($row['消費税額']))?     '&nbsp;': h(number_format((int)$row['消費税額'])) ?></td>
                        <td class="txt_right" style="height: 30px"><?= (empty($row['金額（税込）']))? '&nbsp;': h(number_format((int)$row['金額（税込）'])) ?></td>
                        <?php endif ?>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
              <?php
                  break;
              }
              ?>
              <?php if(!$arrTenpoData['削除ﾌﾗｸﾞ']): ?>
              <div class='btn_area_commit'>
                <ul>
                  <li>
                    <a href="javascript:void(0);" id="btn_Shime" name="sel_Shime" class="btn btn_green" onClick="previewPdf('<?= $arrPostParams["hid_seikyusyo_no"] ?>','<?= $arrPostParams["hid_kaitei_no"] ?>');">プレビュー</a>
                  </li>
                </ul>
              </div>
              <?php endif; ?>
              <?php else: ?>
              <div class="nodata">データはありません。</div>
              <div class='btn_area_commit'>
                  <ul style="display: flex; flex-direction: row; gap: 10px;">
                    <?php if(!$arrTenpoData['削除ﾌﾗｸﾞ']): ?>
                    <li><a href="javascript:void(0);" id="btn_preview" name="btn_preview" class="btn btn_green" style="margin-bottom: 20px;" onClick="previewPdf('<?= $arrPostParams["hid_seikyusyo_no"] ?>','<?= $arrPostParams["hid_kaitei_no"] ?>');">プレビュー</a></li>
                    <?php endif ?>
                  </ul>
                </div>
              <?php endif; ?>

              <!-- オーバーレイ -->
              <div id="overlay" class="overlay"></div>
              <div class="modal_window_pdf">
                <div class="pdf_preview_div" id="pdf_preview_div"></div>
                <br /><br />
                <div class="modal_btn">
                  <a href="javascript:void(0);" class="btn btn_close no_loading">閉じる</a>
                </div>
              </div>
            </div><!-- <div class="contents_inner"></div> -->
          </div><!-- <div class="contents"> -->
        </div><!-- <div class="tabs"></div> -->
      </div>