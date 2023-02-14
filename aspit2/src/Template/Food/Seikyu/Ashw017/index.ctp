<script>
  editData = <?= json_encode($objPagingData->data) ?>;
</script>
<?php
  //画面毎のcss、jsはここで指定
  $this->append('localCss', $this->Html->css('food/seikyu/ashw017.css',['timestamp' => 'force']));
  $this->append('localScripts', $this->Html->script('food/seikyu/ashw017.js',['timestamp' => 'force']));
  $json_arrCheckedList = json_encode($arrCheckedList);
  $json_arrHakkoKaiso2CdList = json_encode($arrHakkoKaiso2CdList);
  $json_arrHakkoKaiso3CdList = json_encode($arrHakkoKaiso3CdList);
?>
<script type="text/javascript">
  //チェックボックス状態保持
  js_arrCheckedList = <?php echo $json_arrCheckedList; ?>;
  //受取側店舗、部門表示用
  js_arrHakkoKaiso2CdList = <?php echo $json_arrHakkoKaiso2CdList; ?>;
  js_arrHakkoKaiso3CdList = <?php echo $json_arrHakkoKaiso3CdList; ?>;
  //検索条件
  strHakkoKaiso2Cd = '<?=$strHakkoKaiso2Cd ?>';
  strHakkoKaiso3Cd = '<?=$strHakkoKaiso3Cd ?>';
  intUploadSizeData = <?=$strUploadSizeData ?>;
  //デフォルト承認メッセージ;
  strDefaultSyoninMsg = '<?=$strDefaultSyoninMsg ?>';
  strDefaultKoukaiMsg = '<?=$strDefaultKoukaiMsg ?>';
</script>
<div class="main_inner">
  <div class="tabs">
    <div class="contents">
      <div class="contents_inner">
        <?php //相関エラー表示 ?>
        <?php if(!empty($arrErrorList['area'])): ?>
        <div class='error_area'>
          <ul>
            <li><?= implode('</li><li>', $arrErrorList['area']) ?></li>
          </ul>
        </div>
        <?php elseif(!empty($arrSuccessList)): ?>
          <div class='success_area'>
            <ul>
              <li><?= implode('</li><li>', $arrSuccessList) ?></li>
            </ul>
          </div>
        <?php endif; ?>
        <?php ///相関エラー表示 ?>
        <?= $this->AspitFood->formCreate('search_form', ['type' => 'post', 'id' => 'search_form', 'class' => 'search_form']); ?>
          <input type="hidden" name="now_page" id="now_page" value="<?= h($objPagingData->page) ?>">
          <input type="hidden" name="hid_Ashw017_now_page" id="now_page" value="<?= h($objPagingData->page) ?>">

          <input type="hidden" name="hid_seikyusyo_no" id="hid_seikyusyo_no" value="">
          <input type="hidden" name="hid_kaitei_no" id="hid_kaitei_no" value="">
          <input type="hidden" name="form_type" id="form_type" value="">
          <input type="hidden" name="json_arrCheckedList" id="json_arrCheckedList" value="">
          <input type="hidden" name="hid_Ashw017_arrCheckedList" id="hid_Ashw017_arrCheckedList" value="">

          <?php //検索結果があれば検索フォームをたたむ ?>
          <?php if($arrSearchParams['bol_searched']): ?>
          <div class='search_conditions_area' style="display: none;">
          <?php else: ?>
          <div class='search_conditions_area'>
          <?php endif; ?>
          <dl class="table_input">
            <dt>
              表示件数
            </dt>
            <dd class="item1 flex">
              <div class="cp_ipselect cp_sl02 w10">
                <?php if($objPagingData->limitList): ?>
                  <?= $this->AspitSeikyu->viewListLine('sel_DispNum', 'sel_DispNum', 'js-select', $arrSearchParams['sel_DispNum']) ?>
                <?php endif; ?>
              </div>
              <?php if(!empty($arrErrorList['fields']['search']['sel_DispNum'])): ?>
              <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_DispNum']) ?></span>
              <?php endif; ?>
              <input type="hidden" name="hid_Ashw017_DispNum" id="now_page" value="<?= $arrSearchParams['sel_DispNum'] ?>">
            </dd>
            <dt>
              営業所
            </dt>
            <dd class="item1 selbox_relative">
              <div class="w91">
                <select id="sel_EigyoshoCd" name="sel_EigyoshoCd" class='js_eigyosyo'>
                  <option value='0' data-name=''>&nbsp;</option>
                  <?php foreach($arrEigyosyoCDList as $key => $item): ?>
                  <option value="<?= h($key) ?>" data-name='<?= h($item) ?>' <?php if($key == $arrSearchParams['sel_EigyoshoCd']) echo "selected" ?>><?= h($key) ?> <?= h($item) ?></option>
                  <?php endforeach; ?>
                </select>
                    <span class='select_label'></span>
                    <?php if(!empty($arrErrorList['fields']['search']['sel_EigyoshoCd'])): ?>
                    <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_EigyoshoCd']) ?></span>
                    <?php endif; ?>
              </div>
              <input type="hidden" name="hid_Ashw017_EigyoshoCd" value="<?= $arrSearchParams['sel_EigyoshoCd'] ?>">
            </dd>
            <dt>
            受取側
            </dt>
            <dd class="item1 selbox_relative">
              <div class="w91">
                <select id="sel_Uketori" name="sel_Uketori" class='js_uketori'>
                  <option value='' data-name=''>&nbsp;</option>
                  <?php foreach($arrUketoriList as $key => $item): ?>
                  <option value="<?= h($key) ?>" data-name='<?= h($item) ?>' <?php if($key == $arrSearchParams['sel_Uketori']) echo "selected" ?>><?= h($key) ?> <?= h($item) ?></option>
                  <?php endforeach; ?>
                </select>
                <span class='select_label'></span>
                <?php if(!empty($arrErrorList['fields']['search']['sel_Uketori'])): ?>
                <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_Uketori']) ?></span>
                <?php endif; ?>
              </div>
              <input type="hidden" name="hid_Ashw017_Uketori" value="<?= $arrSearchParams['sel_Uketori'] ?>">
            </dd>
            <dt>
            受取側 店舗
            </dt>
            <dd class="item1 selbox_relative">
              <div class="w91">
                <?= $this->Form->control('sel_TenpoCd', [
                  'type' => 'select',
                  'id' => 'sel_TenpoCd',
                  'class' => 'js_tenpo',
                  'label' => false,
                ]) ?>
                <?php if(!empty($arrErrorList['fields']['search']['sel_TenpoCd'])): ?>
                <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_TenpoCd']) ?></span>
                <?php endif; ?>
              </div>
              <input type="hidden" name="hid_Ashw017_TenpoCd" value="<?= $arrSearchParams['sel_TenpoCd'] ?>">
            </dd>
            <dt>
            受取側 部門
            </dt>
            <dd class="item1 selbox_relative">
              <div class="w91">
                <?= $this->Form->control('sel_BumonCd', [
                  'type' => 'select',
                  'id' => 'sel_BumonCd',
                  'class' => 'js_bumoncd',
                  'label' => false,
                ]) ?>
                <?php if(!empty($arrErrorList['fields']['search']['sel_BumonCd'])): ?>
                <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_BumonCd']) ?></span>
                <?php endif; ?>
              </div>
              <input type="hidden" name="hid_Ashw017_BumonCd" value="<?= $arrSearchParams['sel_BumonCd'] ?>">
            </dd>
            <dt>
              発行日
            </dt>
            <dd class="item1">
              <?= $this->Form->control('txt_HakkouDateSt', [
                'type' => 'text',
                'id' => 'txt_HakkouDateSt',
                'class' => 'txt txt_calendar w10',
                'label' => false,
                'value' => $arrSearchParams['txt_HakkouDateSt'],
                'templates' => ['inputContainer' => '{{content}}'],
                'autocomplete' => 'off'
              ]) ?>　　～　
              <?= $this->Form->control('txt_HakkouDateEd', [
                'type' => 'text',
                'id' => 'txt_HakkouDateEd',
                'class' => 'txt txt_calendar w10',
                'label' => false,
                'value' => $arrSearchParams['txt_HakkouDateEd'],
                'templates' => ['inputContainer' => '{{content}}'],
                'autocomplete' => 'off'
              ]) ?>
              <?php if(!empty($arrErrorList['fields']['search']['txt_HakkouDateSt'])): ?>
              <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['txt_HakkouDateSt']) ?></span>
              <?php endif; ?>
              <input type="hidden" name="hid_Ashw017_HakkouDateSt" value="<?= $arrSearchParams['txt_HakkouDateSt'] ?>">
              <input type="hidden" name="hid_Ashw017_HakkouDateEd" value="<?= $arrSearchParams['txt_HakkouDateEd'] ?>">
            </dd>
            <dt>
              締日
            </dt>
            <dd class="item1">
              <?= $this->Form->control('txt_ShimeDateSt', [
                'type' => 'text',
                'id' => 'txt_ShimeDateSt',
                'class' => 'txt txt_calendar w10',
                'label' => false,
                'value' => $arrSearchParams['txt_ShimeDateSt'],
                'templates' => ['inputContainer' => '{{content}}'],
                'autocomplete' => 'off'
              ]) ?>　　～　
              <?= $this->Form->control('txt_ShimeDateEd', [
                'type' => 'text',
                'id' => 'txt_ShimeDateEd',
                'class' => 'txt txt_calendar w10',
                'label' => false,
                'value' => $arrSearchParams['txt_ShimeDateEd'],
                'templates' => ['inputContainer' => '{{content}}'],
                'autocomplete' => 'off'
              ]) ?>
              <?php if(!empty($arrErrorList['fields']['search']['txt_ShimeDateSt'])): ?>
              <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['txt_ShimeDateSt']) ?></span>
              <?php endif; ?>
              <input type="hidden" name="hid_Ashw017_ShimeDateSt" value="<?= $arrSearchParams['txt_ShimeDateSt'] ?>">
              <input type="hidden" name="hid_Ashw017_ShimeDateEd" value="<?= $arrSearchParams['txt_ShimeDateEd'] ?>">
            </dd>
            <dt>
              入金期限
            </dt>
            <dd class="item1">
              <?= $this->Form->control('txt_NyukinlimDateSt', [
                'type' => 'text',
                'id' => 'txt_NyukinlimDateSt',
                'class' => 'txt txt_calendar w10',
                'label' => false,
                'value' => $arrSearchParams['txt_NyukinlimDateSt'],
                'templates' => ['inputContainer' => '{{content}}'],
                'autocomplete' => 'off'
              ]) ?>　　～　
              <?= $this->Form->control('txt_NyukinlimDateEd', [
                'type' => 'text',
                'id' => 'txt_NyukinlimDateEd',
                'class' => 'txt txt_calendar w10',
                'label' => false,
                'value' => $arrSearchParams['txt_NyukinlimDateEd'],
                'templates' => ['inputContainer' => '{{content}}'],
                'autocomplete' => 'off'
              ]) ?>
              <?php if(!empty($arrErrorList['fields']['search']['txt_NyukinlimDateSt'])): ?>
              <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['txt_NyukinlimDateSt']) ?></span>
              <?php endif; ?>
              <input type="hidden" name="hid_Ashw017_NyukinlimDateSt" value="<?= $arrSearchParams['txt_NyukinlimDateSt'] ?>">
              <input type="hidden" name="hid_Ashw017_NyukinlimDateEd" value="<?= $arrSearchParams['txt_NyukinlimDateEd'] ?>">
            </dd>
            <dt>
              登録日
            </dt>
            <dd class="item1">
              <?= $this->Form->control('txt_TourokuDateSt', [
                'type' => 'text',
                'id' => 'txt_TourokuDateSt',
                'class' => 'txt txt_calendar w10',
                'label' => false,
                'value' => $arrSearchParams['txt_TourokuDateSt'],
                'templates' => ['inputContainer' => '{{content}}'],
                'autocomplete' => 'off'
              ]) ?>　　～　
              <?= $this->Form->control('txt_TourokuDateEd', [
                'type' => 'text',
                'id' => 'txt_TourokuDateEd',
                'class' => 'txt txt_calendar w10',
                'label' => false,
                'value' => $arrSearchParams['txt_TourokuDateEd'],
                'templates' => ['inputContainer' => '{{content}}'],
                'autocomplete' => 'off'
              ]) ?>
              <?php if(!empty($arrErrorList['fields']['search']['txt_TourokuDateSt'])): ?>
              <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['txt_TourokuDateSt']) ?></span>
              <?php endif; ?>
              <input type="hidden" name="hid_Ashw017_TourokuDateSt" value="<?= $arrSearchParams['txt_TourokuDateSt'] ?>">
              <input type="hidden" name="hid_Ashw017_TourokuDateEd" value="<?= $arrSearchParams['txt_TourokuDateEd'] ?>">
            </dd>
            <dt>
              請求書番号
            </dt>
            <dd class="item1">
              <?= $this->Form->control('txt_SeikyuNoSt', [
                'type' => 'text',
                'id' => 'txt_SeikyuNoSt',
                'class' => 'txt w15',
                'label' => false,
                'value' => $arrSearchParams['txt_SeikyuNoSt'],
                'maxlength' => "20",
                'templates' => ['inputContainer' => '{{content}}'],
              ]) ?>　　～　
              <?= $this->Form->control('txt_SeikyuNoEd', [
                'type' => 'text',
                'id' => 'txt_SeikyuNoEd',
                'class' => 'txt w15',
                'label' => false,
                'value' => $arrSearchParams['txt_SeikyuNoEd'],
                'maxlength' => "20",
                'templates' => ['inputContainer' => '{{content}}'],
              ]) ?>
              <?php if(!empty($arrErrorList['fields']['search']['txt_SeikyuNoSt'])): ?>
              <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['txt_SeikyuNoSt']) ?></span>
              <?php endif; ?>
              <input type="hidden" name="hid_Ashw017_SeikyuNoSt" value="<?= $arrSearchParams['txt_SeikyuNoSt'] ?>">
              <input type="hidden" name="hid_Ashw017_SeikyuNoEd" value="<?= $arrSearchParams['txt_SeikyuNoEd'] ?>">
            </dd>
            <dt>
              請求書金額(税込)
            </dt>
            <dd class="item1">
              <?= $this->Form->control('txt_SeikyukinSt', [
                'type' => 'text',
                'id' => 'txt_SeikyukinSt',
                'class' => 'txt w12 txt_kin',
                'label' => false,
                'value' => $arrSearchParams['txt_SeikyukinSt'],
                'maxlength' => "14",
                'templates' => ['inputContainer' => '{{content}}'],
              ]) ?>　　～　
              <?= $this->Form->control('txt_SeikyukinEd', [
                'type' => 'text',
                'id' => 'txt_SeikyukinEd',
                'class' => 'txt w12 txt_kin',
                'label' => false,
                'value' => $arrSearchParams['txt_SeikyukinEd'],
                'maxlength' => "14",
                'templates' => ['inputContainer' => '{{content}}'],
              ]) ?>
              <?php if(!empty($arrErrorList['fields']['search']['txt_SeikyukinSt'])): ?>
              <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['txt_SeikyukinSt']) ?></span>
              <?php endif; ?>
              <input type="hidden" name="hid_Ashw017_SeikyukinSt" value="<?= $arrSearchParams['txt_SeikyukinSt'] ?>">
              <input type="hidden" name="hid_Ashw017_SeikyukinEd" value="<?= $arrSearchParams['txt_SeikyukinEd'] ?>">
            </dd>
            <dt>
              発行処理状況
            </dt>
            <dd class="item1">
              <ul>
                <?= $this->Form->control('chk_hakko_st', [
                    'type' => 'select',
                    'multiple' => 'checkbox',
                    'id' => 'chk_hakko_st',
                    'class' => 'checkbox_input',
                    'options'=>$arrHakkoStList,
                    'label' => false,
                    'value' => $arrSearchParams['chk_hakko_st'],
                    'templates' => [ 'checkboxWrapper' => '{{label}}',
                                    'inputContainer' => '{{content}}',
                                    'nestingLabel' => "<li>{{hidden}}<label class='checkbox_label'>".
                                    "{{input}}<span class='checkbox_dummy_input'></span>".
                                    "<span class='checkbox_text'>{{text}}</span></label></li>",
                                  ],
                ]) ?>

                <div class="hidden_area">
                  <?= $this->Form->control('hid_Ashw017_hakko_st', [
                      'type' => 'select',
                      'multiple' => 'checkbox',
                      'id' => 'hid_Ashw017_hakko_st',
                      'class' => 'checkbox_input',
                      'options'=>$arrHakkoStList,
                      'label' => false,
                      'value' => $arrSearchParams['chk_hakko_st'],
                      'templates' => [ 'checkboxWrapper' => '{{label}}',
                                      'inputContainer' => '{{content}}',
                                      'nestingLabel' => "<li>{{hidden}}<label class='checkbox_label'>".
                                      "{{input}}<span class='checkbox_dummy_input'></span>".
                                      "<span class='checkbox_text'>{{text}}</span></label></li>",
                                    ],
                  ]) ?>

                </div>
              </ul>
            </dd>
            <dt>
              受取処理状況
            </dt>
            <dd class="item1">
              <ul>
                <?= $this->Form->control('chk_uketori_st', [
                    'type' => 'select',
                    'multiple' => 'checkbox',
                    'id' => 'chk_uketori_st',
                    'class' => 'checkbox_input',
                    'options'=>$arrUketoriStList,
                    'label' => false,
                    'value' => $arrSearchParams['chk_uketori_st'],
                    'templates' => [ 'checkboxWrapper' => '{{label}}',
                                    'inputContainer' => '{{content}}',
                                    'nestingLabel' => "<li>{{hidden}}<label class='checkbox_label'>".
                                    "{{input}}<span class='checkbox_dummy_input'></span>".
                                    "<span class='checkbox_text'>{{text}}</span></label></li>",
                                  ],
                ]) ?>

                <div class="hidden_area">
                  <?= $this->Form->control('hid_Ashw017_uketori_st', [
                      'type' => 'select',
                      'multiple' => 'checkbox',
                      'id' => 'hid_Ashw017_uketori_st',
                      'class' => 'checkbox_input',
                      'options'=>$arrUketoriStList,
                      'label' => false,
                      'value' => $arrSearchParams['chk_uketori_st'],
                      'templates' => [ 'checkboxWrapper' => '{{label}}',
                                      'inputContainer' => '{{content}}',
                                      'nestingLabel' => "<li>{{hidden}}<label class='checkbox_label'>".
                                      "{{input}}<span class='checkbox_dummy_input'></span>".
                                      "<span class='checkbox_text'>{{text}}</span></label></li>",
                                    ],
                  ]) ?>

                </div>
              </ul>
            </dd>
            <dt>
            処理担当者
            </dt>
            <dd class="item1 selbox_relative">
              <div class="w91">
                <select id="sel_Tanto" name="sel_Tanto" class='js_tanto'>
                  <option value='' data-name=''>&nbsp;</option>
                  <?php foreach($arrUserList as $key => $item): ?>
                  <option value="<?= h($key) ?>" data-name='<?= h($item) ?>' <?php if($key == $arrSearchParams['sel_Tanto']) echo "selected" ?>> <?= h($item) ?></option>
                  <?php endforeach; ?>
                </select>
                <span class='select_label'></span>
                <?php if(!empty($arrErrorList['fields']['search']['sel_Tanto'])): ?>
                <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_Tanto']) ?></span>
                <?php endif; ?>
              </div>
              <input type="hidden" name="hid_Ashw017_Tanto" value="<?= $arrSearchParams['sel_Tanto'] ?>">
            </dd>
            <dt>
            承認ルート設定
            </dt>
            <dd class="item1 selbox_relative">
              <div class="w91">
                <select id="sel_SyoninRoot" name="sel_SyoninRoot" class='js_syoninroot'>
                  <option value='' data-name=''>&nbsp;</option>
                  <?php foreach($arrSyoninRoot as $key => $item): ?>
                  <option value="<?= h($key) ?>" data-name='<?= h($item) ?>' <?php if($key == $arrSearchParams['sel_SyoninRoot']) echo "selected" ?>><?= h($item) ?></option>
                  <?php endforeach; ?>
                </select>
                <span class='select_label'></span>
                <?php if(!empty($arrErrorList['fields']['search']['sel_SyoninRoot'])): ?>
                <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_SyoninRoot']) ?></span>
                <?php endif; ?>
              </div>
              <input type="hidden" name="hid_Ashw017_SyoninRoot" value="<?= $arrSearchParams['sel_SyoninRoot'] ?>">
            </dd>
            <dt>
              削除済データ
            </dt>
            <dd class="item1">
              <ul>
                <?= $this->Form->control('chk_sakujo_flg', [
                    'type' => 'select',
                    'multiple' => 'checkbox',
                    'id' => 'chk_sakujo_flg',
                    'class' => 'checkbox_input',
                    'options'=>$arrSakujoFlg,
                    'label' => false,
                    'value' => $arrSearchParams['chk_sakujo_flg'],
                    'templates' => [ 'checkboxWrapper' => '{{label}}',
                                    'inputContainer' => '{{content}}',
                                    'nestingLabel' => "<li>{{hidden}}<label class='checkbox_label'>".
                                    "{{input}}<span class='checkbox_dummy_input'></span>".
                                    "<span class='checkbox_text'>{{text}}</span></label></li>",
                                  ],
                ]) ?>

                <div class="hidden_area">
                  <?= $this->Form->control('hid_Ashw017_sakujo_flg', [
                      'type' => 'select',
                      'multiple' => 'checkbox',
                      'id' => 'hid_Ashw017_sakujo_flg',
                      'class' => 'checkbox_input',
                      'options'=>$arrSakujoFlg,
                      'label' => false,
                      'value' => $arrSearchParams['chk_sakujo_flg'],
                      'templates' => [ 'checkboxWrapper' => '{{label}}',
                                      'inputContainer' => '{{content}}',
                                      'nestingLabel' => "<li>{{hidden}}<label class='checkbox_label'>".
                                      "{{input}}<span class='checkbox_dummy_input'></span>".
                                      "<span class='checkbox_text'>{{text}}</span></label></li>",
                                    ],
                  ]) ?>

                </div>
              </ul>
            </dd>
          </div>
          <div class="search_btn_area">
            <a href="javascript:searchFormSubmit();" class="btn btn_green btn_search">検索</a>
            <?php //リクエスト結果を表示時は検索フォームをたたむ ?>
            <?php if($arrSearchParams['bol_searched']): ?>
            <a href="javascript:void(0);" class="lnk lnk_search_conditions close no_loading">▼詳細条件を表示する</a>
            <?php else: ?>
            <a href="javascript:void(0);" class="lnk lnk_search_conditions open no_loading">▲詳細条件を非表示にする</a>
            <?php endif ?>
          </div>
          <div class="nop">&nbsp;</div>
          <!-- オーバーレイ -->
          <div id="overlay" class="overlay"></div>
          <!-- モーダルウィンドウ -->
          <div id="modal_window_temp_area" class="modal_window_temp">
            <div id="upfile_area">
              <div id="input_file_area">
                <!-- ドラッグ&ドロップエリア -->
                <p id="drop_area">ここにファイルをドロップしてください<br>または</p>

                <!-- 通常のinput[type=file] -->
                <div id="upload_area">
                  <!-- <input type="file" name="fil_upload" id="fil_upload"> -->
                  <input type="file" name="fil_upload" id="fil_upload" >
                  <div id="btn_select_file"><span>ファイルを選択する</span></div>
                </div>
              </div>
            </div>
            <div class="file_data_area">
              <input type="hidden" name="file_data_no" id="file_data_no" value="0">
              <temp_object_list>
            </div>
            <div class="modal_btn">
              <a href="javascript:checkbox_select_cnt();" class="btn btn_green btn_confirm no_loading">確定</a>
              <a href="javascript:void(0);" class="btn btn_close no_loading">閉じる</a>
            </div>
          </div>
          <div class="modal_window_approval">
            <span class="form_message">選択された請求書を一括で承認します。</span>
            <dl>
              <dt class="font_bold">承認コメント</dt>
              <dd>
                  <?= $this->Form->control('txt_approval_message', [
                    'type' => 'text',
                    'id' => 'txt_approval_message',
                    'class' => 'txt w100',
                    'label' => false,
                    'value' => '',
                    'maxlength' => "50",
                    'templates' => ['inputContainer' => '{{content}}'],
                  ]) ?>
              </dd>
              <dd>
                <label class="checkbox_label modal_checkbox_label">
                    <input class="checkbox_input" type="checkbox" name="chk_ok_approval">
                    <span class="checkbox_dummy_input"></span>
                    <span class="checkbox_text">内容に相違がないことを確認済みです。</span>
                </label>
                <span class="check_message">※チェックすると「一括承認」ボタンが活性化します。</span>
              </dd>
            </dl>
            <div class="modal_btn">
              <a href="javascript:void(0);" class="btn btn_gray transition no_loading" id="btn_approval">一括承認</a>
              <a href="javascript:void(0);" class="btn btn_close no_loading">閉じる</a>
            </div>
          </div>
          <div class="modal_window_release">
            <dl>
              <dd>
                  <input type="radio" name="reception_status" value="1" id="reception_status1" checked>
                  <label for="reception_status1" class="radio_label">即時公開</label>
              </dd>
              <dd>
                  <input type="radio" name="reception_status" value="2" id="reception_status2">
                  <label for="reception_status2" class="radio_label">公開日時指定</label>
              </dd>
              <dd class="modal_window_release_flex dd_disabled" id="dd_specify_date">
                <?= $this->Form->control('txt_KoukaiDate', [
                  'type' => 'text',
                  'id' => 'txt_KoukaiDate',
                  'class' => 'txt txt_calendar w90 disabled',
                  'label' => false,
                  'value' => '',
                  'templates' => ['inputContainer' => '{{content}}'],
                  'autocomplete' => 'off'
                ]) ?>

                <div class="cp_ipselect cp_sl02 modal_window_release_flex_margin disabled " id="div_dspecify_Hour">
                <?= $this->Form->control('sel_Hour', [
                  'type' => 'select',
                  'id' => 'sel_Hour',
                  'class' => 'js-select',
                  'label' => false,
                  'options' => $arrHourList
                ]); ?>
                </div>
                ：
                <div class="cp_ipselect cp_sl02 disabled " id="div_dspecify_Minits">
                <?= $this->Form->control('sel_Minits', [
                  'type' => 'select',
                  'id' => 'sel_Minits',
                  'class' => 'js-select disabled',
                  'label' => false,
                  'options' => $arrMinitsList
                ]); ?>
                </div>
              </dd>

              <dt class="font_bold">公開コメント</dt>
              <dd>
                  <?= $this->Form->control('txt_release_message', [
                    'type' => 'text',
                    'id' => 'txt_release_message',
                    'class' => 'txt w100',
                    'maxlength' => "50",
                    'label' => false,
                    'value' => '',
                    'templates' => ['inputContainer' => '{{content}}'],
                  ]) ?>
              </dd>
              <dd>
                <label class="checkbox_label modal_checkbox_label">
                    <input class="checkbox_input" type="checkbox" name="chk_ok_release">
                    <span class="checkbox_dummy_input"></span>
                    <span class="checkbox_text">内容に相違がないことを確認済みです。</span>
                </label>
                <span class="check_message">※チェックすると「一括公開」ボタンが活性化します。</span>
              </dd>
            </dl>
            <div class="modal_btn">
              <a href="javascript:void(0);" class="btn btn_gray transition no_loading" id="btn_release">一括公開</a>
              <a href="javascript:void(0);" class="btn btn_close no_loading">閉じる</a>
            </div>
          </div>
        <?php //リクエストがあったら表示 ?>
        <?php if($arrSearchParams['bol_searched']): ?>
            <?php //検索結果が無い場合は、表示部中央赤文字「検索データはありませんでした。」を表示 ?>
            <?php if(!count($objPagingData->data)): ?>
            <div class="nodata">検索データはありませんでした。</div>
            <?php else: ?>
            <div class='btn_area'>
              <ul>
                <li>
                  <a href="javascript:void(0);" class="btn btn_green js_open_temp no_loading">資料添付</a>
                </li>
                <li>
                  <a href="javascript:void(0);" class="btn btn_green no_loading" id="btn_output_csv">CSV出力</a>
                </li>
                <li>
                  <a href="javascript:void(0);" class="btn btn_green js_open_approval no_loading">一括承認</a>
                </li>
                <li>
                  <a href="javascript:void(0);" class="btn btn_green js_open_release no_loading">一括公開</a>
                </li>
              </ul>
            </div>
            <?= $this->AspitSeikyu->viewPageIndex() ?>
          <div class='list_area'>
            <table>
              <colgroup>
                <col class='w5'><!-- 選択 -->
                <col class='w10'><!-- 請求書番号 -->
                <col class='w10'><!-- コード -->
                <col class='w25'><!-- 営業所名 -->
                <col class='w25'><!-- 名称 -->
                <col class='w8'><!-- 日付 -->
                <col class='w10'><!-- ご請求金額（税込） -->
                <col class='w7'><!-- 処理状況 -->
              </colgroup>
              <thead>
                <tr>
                  <th rowspan="4">
                      <label class="checkbox_label checkrow">
                        <input class="checkbox_input" type="checkbox" id="chk_Select_all">
                        <span class="checkbox_dummy_input"></span>
                      </label>
                  </th>
                  <th class="border_bottom_none">請求書番号</th>
                  <th class="border_bottom_none">営業所コード</th>
                  <th rowspan="4">営業所名</th>
                  <th class="border_bottom_none">発行先名</th>
                  <th class="border_bottom_none">発行日</th>
                  <th rowspan="4">ご請求金額（税込）</th>
                  <th class="border_bottom_none">発行処理状況</th>
                </tr>
                <tr>
                  <th class="border_topbottom_none">改訂番号</th>
                  <th class="border_topbottom_none">受取側 発行先コード</th>
                  <th class="border_topbottom_none">店舗名</th>
                  <th class="border_topbottom_none">締日</th>
                  <th class="border_topbottom_none">受取処理状況</th>
                </tr>
                <tr>
                  <th class="border_topbottom_none"> </th>
                  <th class="border_topbottom_none">受取側 店舗コード</th>
                  <th class="border_topbottom_none">部門名</th>
                  <th class="border_topbottom_none">入金期限</th>
                  <th class="border_topbottom_none">添付資料有無</th>
                </tr>
                <tr>
                  <th class="border_topbottom_none"> </th>
                  <th class="border_topbottom_none">受取側 部門コード</th>
                  <th class="border_topbottom_none"> </th>
                  <th class="border_topbottom_none"> </th>
                  <th class="border_topbottom_none"> </th>
                </tr>
              </thead>
              <tbody>
                <?php $cnt = 0; ?>
                <?php foreach ($objPagingData->data as $row): ?>
                  <tr class='odd row4'>
                    <td rowspan="4">
                      <label class="checkbox_label checkrow">
                        <input class="checkbox_input" type="checkbox" data-seikyuno="<?= h($row['請求書番号']) ?>" name="chk_Select[]" value=""
                          <?php if($arrCheckedList[$row['請求書番号']]['check'] === 1): ?>
                            checked
                          <?php endif; ?>
                           >
                        <span class="checkbox_dummy_input"></span>
                      </label>
                    </td>
                    <td class="border_bottom_none"><a class="link" href="javascript:gotoSyosai('<?= h($row['請求書番号']) ?>',<?= h($row['改訂番号']) ?>);"><?= h($row['請求書番号']) ?></a></td>
                    <td class="border_bottom_none"><?= ($row['営業所コード'] !== "0") ? h($row['営業所コード']): ""  ?></td>
                    <td rowspan="4"><?= h($row['営業所名']) ?></td>
                    <td class="border_bottom_none"><?= h($row['発行先名']) ?></td>
                    <td class="border_bottom_none">発:<?= h($row['発行日']) ?></td>
                    <td rowspan="4" class="kingaku_row"><?= h($row['請求金額']) ?></td>
                    <td class="border_bottom_none"><?= h($row['発行処理状況']) ?></td>
                  </tr>
                  <tr class='odd row4'>
                    <td class="border_bottom_none"><?= h($row['改訂番号']) ?></td>
                    <td class="border_bottom_none"><?= h($row['受取側発行先コード']) ?></td>
                    <td class="border_bottom_none"><?= h($row['店舗名']) ?></td>
                    <td class="border_bottom_none">締:<?= h($row['締日']) ?></td>
                    <td class="border_bottom_none"><?= h($row['受取処理状況']) ?></td>
                  </tr>
                  <tr class='odd row4 border_top_none'>
                    <td class="border_bottom_none"> </td>
                    <td class="border_bottom_none"><?= ($row['受取側店舗コード'] !== "0") ? h($row['受取側店舗コード']): "" ?></td>
                    <td class="border_bottom_none"><?= h($row['部門名']) ?></td>
                    <td class="border_bottom_none">入:<?= h($row['入金期限']) ?></td>
                    <td class="border_bottom_none"><?= h($row['添付資料有無']) ?></td>
                  </tr>
                  <tr class='odd row4 border_top_none'>
                    <td> </td>
                    <td><?= ($row['受取側部門コード'] !== "0") ? h($row['受取側部門コード']): "" ?></td>
                    <td> </td>
                    <td> </td>
                    <td> </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php endif; ?>
        <?php endif; ?>
        <?= $this->AspitFood->formEnd(); ?>
      </div>
    </div>
  </div>
</div>

