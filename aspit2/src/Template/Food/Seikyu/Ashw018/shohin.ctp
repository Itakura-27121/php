<script>
  arrPostParams = <?= json_encode($arrPostParams) ?>;
  arrShohinData = <?= json_encode($arrShohinData) ?>;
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
              <label class="tab_item" onclick="move('tenpo');">店舗・部門明細</label>
              <label class="tab_item active" >商品明細</label>
              <label class="tab_item" onclick="move('rireki');">改訂履歴</label>
            </div>
            <div style="display: flex; gap: 30px;">
              <?php if(!$arrShohinData['削除ﾌﾗｸﾞ']): ?>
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
                      <input type="text" class="txt w100 disabled" value="<?= ($arrShohinData['営業所CD'] !== "0") ? h($arrShohinData['営業所CD'] . " " . $arrShohinData['営業所名']): "" ?>" readonly>
                    </dd>
                    <dt>
                      受取側 企業
                    </dt>
                    <dd class="item1 flex">
                      <input type="text" class="txt w100 disabled" value="<?= h($arrShohinData['受取側企業CD'] . " " . $arrShohinData['受取側企業名']) ?>" readonly>
                    </dd>
                    <dt>
                      受取側 店舗
                    </dt>
                    <dd class="item1 flex">
                      <input type="text" class="txt w100 disabled" value="<?= ($arrShohinData['受取側店舗CD'] !== "0") ? h($arrShohinData['受取側店舗CD'] . " " . $arrShohinData['受取側店舗名']): "" ?>" readonly>
                    </dd>
                    <dt>
                      受取側 部門
                    </dt>
                    <dd class="item1 flex">
                      <input type="text" class="txt w100 disabled" value="<?= ($arrShohinData['受取側部門CD'] !== "0")? h($arrShohinData['受取側部門CD'] . " " . $arrShohinData['受取側部門名']): "" ?>" readonly>
                    </dd>
                  </dl>
                  <dl class="table_input table_margin">
                    <dt>
                      請求書番号
                    </dt>
                    <dd class="item1 flex">
                      <input type="text" class="txt w30 disabled" value="<?= h($arrShohinData['請求書番号']) ?>" readonly>
                      <input type="text" class="txt w10 disabled" value="<?= h($arrShohinData['改訂番号']) ?>" readonly>
                    </dd>
                    <dt>
                      公開日時
                    </dt>
                    <dd class="item1 flex">
                      <input type="text" class="txt w40 disabled" value="<?= h($arrShohinData['公開日時']) ?>" readonly>
                    </dd>
                    <dt>
                      書式
                    </dt>
                    <dd class="item1 flex">
                      <input type="text" class="txt w80 disabled" value="<?= h($arrShohinData['書式']) ?>" readonly>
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
              switch($arrShohinData['消費税計算単位'])
              {
                case "企業単位":
                case "店舗部門単位":
              ?>
              <div class='list_area'>
                <table>
                  <colgroup>
                    <col class='w5'><!-- 修正ボタン -->
                    <col class='w12'><!-- 商品コード -->
                    <col style="width: 36%;"><!-- 商品名/備考 -->
                    <col class='w5'><!-- 税率 -->
                    <col class='w7'><!-- 数量 -->
                    <col class='w7'><!-- 単位 -->
                    <col class='w7'><!-- 入数 -->
                    <col class='w7'><!-- 単価 -->
                    <col class='w7'><!-- 金額(税抜) -->
                    <col class='w7'><!-- 消費税額 -->
                  </colgroup>
                  <thead>
                    <tr>
                      <th class="txt_left" colspan="10">店舗/部門/伝票日付/伝票番号/伝票備考</th>
                    </tr>
                    <tr>
                      <th>&nbsp;</th>
                      <th>商品コード</th>
                      <th>商品名/備考</th>
                      <th>税率</th>
                      <th>数量</th>
                      <th>単位</th>
                      <th>入数</th>
                      <th>単価</th>
                      <th>金額(税抜)</th>
                      <th>消費税額</th>
                    </tr>
                  </thead>
                  <tbody class="odd">
                    <?php foreach ($objHelperPagingData->data as $row): ?>
                      <?php
                      switch($row['ﾚｺｰﾄﾞ区分'])
                      {
                        case 1:
                        case 2:
                        case 3:
                          ?>
                          <tr>
                            <td colspan="10"><?= h($row['伝票階層CD'] . " " . $row['伝票階層名称']) ?></td>
                          </tr>
                          <?php
                          break;
                        case 4:
                          ?>
                          <tr>
                            <td>
                              <?php if($row['伝票修正ボタン'] === "修正"): ?>
                                <a href="javascript:void(0);" id="btn_edit" name="btn_edit" class="btn btn_gray">修正</a>
                              <?php endif ?>
                            </td>
                            <td colspan="5">伝票日付：<?= h($row['伝票伝票日付'])?> 伝票番号： <?= h($row['伝票伝票番号']) ?></td>
                            <td colspan="2"><?= h($row['伝票タイトル'] ) ?></td>
                            <td class="txt_right"><?= h(number_format($row['伝票伝票合計金額'])) ?></td>
                            <td>&nbsp;</td>
                          </tr>
                          <?php
                          break;
                        case 5:
                          if(!empty($row['伝票備考'])): ?>
                          <tr>
                            <td>&nbsp;</td>
                            <td colspan="9">備考：<?= h($row['伝票備考']) ?></td>
                          </tr>
                          <?php
                          endif;
                          break;
                        case 6:
                          ?>
                          <tr>
                            <td>&nbsp;</td>
                            <td><?= h($row['明細商品コード']) ?></td>
                            <td><?= h($row['明細商品名']) ?></td>
                            <td><?= h($row['明細税率']) ?></td>
                            <td class="txt_right"><?= h(number_format($row['明細数量'],3)) ?></td>
                            <td><?= h($row['明細単位']) ?></td>
                            <td class="txt_right"><?= h(number_format($row['明細入数'],3)) ?></td>
                            <td class="txt_right"><?= h(number_format($row['明細単価'],2)) ?></td>
                            <td class="txt_right"><?= h(number_format($row['明細金額'])) ?></td>
                            <td>&nbsp;</td>
                          </tr>
                          <?php
                          break;
                        case 7:
                          if(!empty($row['明細備考'])): ?>
                          <tr>
                            <td>&nbsp;</td>
                            <td colspan="9">備考：<?= h($row['明細備考']) ?></td>
                          </tr>
                          <?php
                          endif;
                          break;
                        case 9:
                          ?>
                          <tr>
                            <td>&nbsp;</td>
                            <td>&nbsp;</td>
                            <td>&nbsp;</td>
                            <td>&nbsp;</td>
                            <td>&nbsp;</td>
                            <td>&nbsp;</td>
                            <td><?= h($row['合計タイトル']) ?></td>
                            <td><?= h($row['合計税率']) ?></td>
                            <td class="txt_right"><?= h(number_format($row['合計金額（税抜）'])) ?></td>
                            <td>&nbsp;</td>
                          </tr>
                          <?php
                      }
                      ?>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
              <?php
                  break;
                case "伝票単位":
              ?>
              <div class='list_area'>
                <table>
                  <colgroup>
                    <col class='w5'><!-- 修正ボタン -->
                    <col class='w12'><!-- 商品コード -->
                    <col style="width: 36%;"><!-- 商品名/備考 -->
                    <col class='w5'><!-- 税率 -->
                    <col class='w7'><!-- 数量 -->
                    <col class='w7'><!-- 単位 -->
                    <col class='w7'><!-- 入数 -->
                    <col class='w7'><!-- 単価 -->
                    <col class='w7'><!-- 金額(税抜) -->
                    <col class='w7'><!-- 消費税額 -->
                  </colgroup>
                  <thead>
                    <tr>
                      <th class="txt_left" colspan="10">店舗/部門/伝票日付/伝票番号/伝票備考</th>
                    </tr>
                    <tr>
                      <th>&nbsp;</th>
                      <th>商品コード</th>
                      <th>商品名/備考</th>
                      <th>税率</th>
                      <th>数量</th>
                      <th>単位</th>
                      <th>入数</th>
                      <th>単価</th>
                      <th>金額(税抜)</th>
                      <th>消費税額</th>
                    </tr>
                  </thead>
                  <tbody class="odd">
                    <?php foreach ($objHelperPagingData->data as $row): ?>
                      <?php
                      switch($row['ﾚｺｰﾄﾞ区分'])
                      {
                        case 1:
                        case 2:
                        case 3:
                          ?>
                          <tr>
                            <td colspan="10"><?= h($row['伝票階層CD'] . " " . $row['伝票階層名称']) ?></td>
                          </tr>
                          <?php
                          break;
                        case 4:
                          ?>
                          <tr>
                            <td>
                              <?php if($row['伝票修正ボタン'] === "修正"): ?>
                                <a href="javascript:void(0);" id="btn_edit" name="btn_edit" class="btn btn_gray">修正</a>
                              <?php endif ?>
                            </td>
                            <td colspan="5">伝票日付：<?= h($row['伝票伝票日付'])?> 伝票番号： <?= h($row['伝票伝票番号']) ?></td>
                            <td colspan="2"><?= h($row['伝票タイトル'] ) ?></td>
                            <td class="txt_right"><?= h(number_format($row['伝票伝票合計金額'])) ?></td>
                            <td>&nbsp;</td>
                          </tr>
                          <?php
                          break;
                        case 5:
                          if(!empty($row['伝票備考'])): ?>
                          <tr>
                            <td>&nbsp;</td>
                            <td colspan="9">備考：<?= h($row['伝票備考']) ?></td>
                          </tr>
                          <?php
                          endif;
                          break;
                        case 6:
                          ?>
                          <tr>
                            <td>&nbsp;</td>
                            <td><?= h($row['明細商品コード']) ?></td>
                            <td><?= h($row['明細商品名']) ?></td>
                            <td><?= h($row['明細税率']) ?></td>
                            <td class="txt_right"><?= h(number_format($row['明細数量'],3)) ?></td>
                            <td><?= h($row['明細単位']) ?></td>
                            <td class="txt_right"><?= h(number_format($row['明細入数'],3)) ?></td>
                            <td class="txt_right"><?= h(number_format($row['明細単価'],2)) ?></td>
                            <td class="txt_right"><?= h(number_format($row['明細金額'])) ?></td>
                            <td>&nbsp;</td>
                          </tr>
                          <?php
                          break;
                        case 7:
                          if(!empty($row['明細備考'])): ?>
                          <tr>
                            <td>&nbsp;</td>
                            <td colspan="9">備考：<?= h($row['明細備考']) ?></td>
                          </tr>
                          <?php
                          endif;
                          break;
                        case 9:
                          ?>
                          <tr>
                            <td>&nbsp;</td>
                            <td>&nbsp;</td>
                            <td>&nbsp;</td>
                            <td>&nbsp;</td>
                            <td>&nbsp;</td>
                            <td>&nbsp;</td>
                            <td><?= h($row['合計タイトル']) ?></td>
                            <td><?= h($row['合計税率']) ?></td>
                            <td class="txt_right"><?= h(number_format($row['合計金額（税抜）'])) ?></td>
                            <td class="txt_right"><?= h(number_format($row['合計消費税額'])) ?></td>
                          </tr>
                          <?php
                      }
                      ?>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
              <?php
                  break;
              }
              ?>
              <?php if(!$arrShohinData['削除ﾌﾗｸﾞ']): ?>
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
                    <?php if(!$arrShohinData['削除ﾌﾗｸﾞ']): ?>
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