$(function() {
  $('form').attr('autocomplete', 'off');

  $(document).ready(function() {
    $('#tab1_content').show();

    //**********************************************************************
    // HELPﾒｯｾｰｼﾞ
    //**********************************************************************
    $('.tooltip.help').each(function() {
      new jBox('Tooltip', {
        attach: $(this),
        trigger: 'click',
        adjustPosition: true,
        adjustTracker: true,
        closeButton: true,
        closeOnEsc: true,
        closeOnClick: 'body',
        addClass: 'tooltip_border',
        position: {
            x: 'right',
            y: 'center'
        },
        outside: 'x',
        onOpen: function () {
            this.source.addClass('cancel');
        },
        onClose: function () {
            this.source.removeClass('cancel');
        }
      });
    });
  });

  //**********************************************************************
  // ﾌｫｰｶｽ時に選択状態にする
  //**********************************************************************
  $('input').focus( function(){
    $(this).select();
  });

  $('.btnAllOn').on('click', function() {
    $('table tbody input[name="chk_Select"]').prop('checked', true);
  });
  $('.btnAllOff').on('click', function() {
    $('table tbody input[name="chk_Select"]').prop('checked', false);
  });

  $('.select2_01').on('select2:select', function (e) {
    const data = e.params.data;
    $(this).parent().find('.select_label').text(data.element.dataset.name);
  });

  $('.lnk_syounin_area').on('click', function() {
      if ($(this).hasClass('open')) {
          $(this).addClass('close').removeClass('open').text('▼承認状況を表示する');
          $('.syounin_area').slideUp();
      } else {
          $(this).addClass('open').removeClass('close').text('▲承認状況を非表示にする');
          $('.syounin_area').slideDown();
      }
  });
  $('.js-select').on('change', function (e) {
    $(this).parent().parent().find('.select_label').text($('.js-select option:selected').text());
  });

  $('.tab_item').on('click', function() {
    if ($(this).hasClass('active')) {
        return;
    }

    $('.tab_item').removeClass('active');
    $('.tab_content').hide();

    $(this).addClass('active');
    $('#' + $(this).attr("for") + '_content').show();
  });

  $('.lnk_search_conditions').on('click', function() {
    if ($(this).hasClass('open')) {
      $(this).addClass('close').removeClass('open').text('▼詳細条件を表示する');
      $('.search_conditions_area').slideUp();
    } else {
      $(this).addClass('open').removeClass('close').text('▲詳細条件を非表示にする');
      $('.search_conditions_area').slideDown();
    }
  });

  /*
   * bootstrap.calendar
   */
  //カレンダー項目 .txt_calendarにカレンダーアイコンを追加
  $('.txt_calendar').after('<img class="txt_calendar_icon" src="../../img/food/seikyu/calendar.png">')
  //カレンダー項目にカレンダー適用
  $('.txt_calendar').datepicker({
      language:'ja',
      autoclose: true,
  });
  //カレンダーアイコンクリック時、カレンダー項目にフォーカス
  $('.txt_calendar_icon').click(function(){
      $(this).prev().focus();
  });
  //カレンダー位置調整
  $('.txt_calendar').on('focus', function(){
    var target_offset = $(this).offset();
    console.log('top:' + $(this).offset().top);
    target_offset.top = target_offset.top + 35;
    setTimeout(function(){
        $('.datepicker-dropdown').offset(target_offset);
    },1);
  });
  //年月カレンダー項目 .txt_calendar_ymにカレンダーアイコンを追加
  $('.txt_calendar_ym').after('<img class="txt_calendar_ym_icon" src="../../img/food/seikyu/calendar.png">')
  //年月カレンダー項目に年月カレンダー適用
  $('.txt_calendar_ym').datepicker({
    language:'ja',
    format: "yyyy/mm",
    minViewMode: 1,
    maxViewMode: 2,
    autoclose: true,
  });
  //年月カレンダーアイコンクリック時、年月カレンダー項目にフォーカス
  $('.txt_calendar_ym_icon').click(function(){
    $(this).prev().focus();
  });
  //年月カレンダー位置調整
  $('.txt_calendar_ym').on('focus', function(){
    var target_offset = $(this).offset();
    console.log('top:' + $(this).offset().top);
    target_offset.top = target_offset.top + 35;
    setTimeout(function(){
      $('.datepicker-dropdown').offset(target_offset);
    },1);
  });

  //リスト部の表示件数変更時、検索フォームの表示件数にセットして送信
  $('#list_DispNum').change(function(){
    viewloadingWait();
    $('#sel_DispNum').val($('#list_DispNum').val());
    $('.search_form').submit();
  });

  $('a:not(.no_loading)').on('click', function() {
    viewloadingWait();
  });
});

/**
* 日付チェック関数
* 入力値が日付であることをチェックする
* ADD Tainaka
* @param  {int}     判定対象の年
* @param  {int}     判定対象の月
* @param  {int}     判定対象の日
* @return {Boolean} true：日付である false : 日付でない
*/
function isDate(y,m,d) {
  dt=new Date(y,m-1,d);
  return(dt.getFullYear()==y && dt.getMonth()==m-1 && dt.getDate()==d);
}

/**
* 日付をyyyy/mm形式に書式変換する
* ADD Tainaka
* @param  {String} strDate       年月
* @return {String} strYYYYMMConv yyyy/mm形式の文字列
*/
function getConvertYM(strDate) {

  // 年月変換
  let strYYYYMM;
  let strYYYYMMConv;

  strYYYYMM = strDate.replace('/', '');
  strYYYYMMConv = '';

  // 日付変換
  switch ( true ){
    case strYYYYMM == '' :
      break;
    case isNaN(strYYYYMM) :
      break;
    case strYYYYMM.length == 6 :     // ６桁ならyyyymm01に編集
      strYYYYMMConv = strYYYYMM + '01'
      break;
  }

  // 日付として判定される場合のみ書式変換
  if ( isDate(strYYYYMMConv.substring(0,4), strYYYYMMConv.substring(4,6), strYYYYMMConv.substring(6,8)) ){
    strYYYYMMConv = strYYYYMMConv.substring(0,4) + '/' + strYYYYMMConv.substring(4,6);
  } else {
    strYYYYMMConv = strDate;
  }
  return strYYYYMMConv;
}

/**
* 日付をyyyy/mm/dd形式に書式変換する
* ADD Horiwaki
* @param  {String} strDate       年月
* @return {String} strYYYYMMDDConv yyyy/mm/dd形式の文字列
*/
function getConvert(strDate) {

  // 年月変換
  let strYYYYMM;
  let strYYYYMMDDConv;

  strYYYYMMDD = strDate.replace('/', '');
  strYYYYMMDDConv = '';

  // 日付変換
  switch ( true ){
    case strYYYYMMDD == '' :
      break;
    case isNaN(strYYYYMMDD) :
      break;
    case strYYYYMMDD.length == 6 :     // ６桁なら20yymmddに編集
      strYYYYMMDDConv = '20' + strYYYYMMDD;
      break;
    case strYYYYMMDD.length == 8 :     // ８桁ならyyyymmddに編集
      strYYYYMMDDConv = strYYYYMMDD;
      break;
  }

  // 日付として判定される場合のみ書式変換
  if ( isDate(strYYYYMMDDConv.substring(0,4), strYYYYMMDDConv.substring(4,6), strYYYYMMDDConv.substring(6,8)) ){
    strYYYYMMDDConv = strYYYYMMDDConv.substring(0,4) + '/' + strYYYYMMDDConv.substring(4,6) + '/' + strYYYYMMDDConv.substring(6,8);
  } else {
    strYYYYMMDDConv = strDate;
  }
  return strYYYYMMDDConv;
}

/**
* ｶﾝﾏ設定する
*
* @param  {object}  obj
* @param  {integer} type
* @return {object}  ｶﾝﾏ設定
*/
function setCammaFormat(obj, type) {
  let val;
  switch ( type ){
    case 1 :      // ｶﾝﾏ除去
      val = obj.val();
      val = val.replace(/,/g, '');
      obj.val(val);
      break;
    case 2 :      // ｶﾝﾏ付与
      val = parseInt(obj.val().replace(/,/g, ''));
      // 数値判定し、書式変換して値を入力項目へ返す
      if ( !isNumber(val) ){
          val = '';
      }
      val = numFormat(val, true, true, 0);
      obj.val(val);
    break;
  }
}

/**
* 数値チェック関数
* 入力値が数値 (符号あり小数 (- のみ許容)) であることをチェックする
*
* @param  {String} strVal 判定対象の文字列
* @return {Boolean}       true：数値である
*/
function isNumber(strVal) {
  // チェック条件パターン
  let pattern = /^[-]?([1-9]\d*|0)(\.\d+)?$/;
  // 数値チェック
  return pattern.test(strVal);
}

/**
* 数値フォーマット関数
* 数値のカンマ編集
*
* @param  {String} strVal 判定対象の文字列
* @param  {Boolean} blnFormat 判定対象の文字列
* @param  {Boolean} blnCamma 判定対象の文字列
* @param  {integer} intDigit 判定対象の文字列
* @return {Boolean}       true：数値である
*/
function numFormat(strVal, blnFormat, blnCamma, intDigit){
  let fltVal = parseFloat(strVal.toString().replace(/,/g,''));
  let ret;

  if ( strVal.toString().trim() == "" || !isNumber(fltVal) ){
      ret = strVal.toString().trim();
  }else{
    ret = fltVal.toLocaleString("ja-JP" ,{ minimumFractionDigits:intDigit, maximumFractionDigits:intDigit });
    if ( !blnFormat || !blnCamma ){
      ret = ret.replace(',','');
    }
  }
  return ret;
}

//ページインデックス処理用ページ移動
//.search_form フォームの #now_page hidden項目に値をセットして送信
function page_index_goto_page(page_no) {
  $('#now_page').val(page_no);
  $('.search_form').submit();
};

// ローディングON
function viewloadingWait() {
  $('.loading_wait').show();
  $('a').addClass('link_disabled');
}

// ローディングOFF
function removeloadingWait() {
  $('.loading_wait').hide();
  $('a').removeClass('link_disabled');
}

/**
 * バッチ処理呼出などの待ち合わせ処理
 *
 * aspit.waitProcessing(vParameterMap)
 * この処理では指定URLの戻りデータがキー「resultCode」の要素を持つJSONとなっている必要がある。
 * resultCodeの値は以下のいずれか。
 * ・CODE_SUCCESSFUL：正常終了
 * ・CODE_PROCESSING：待ち合わせ続行
 * ・その他のコード   ：エラー
 *
 * @param vParameterMap 以下の要素を持つオブジェクト
 *         {name        : 処理名（省略可）
 *         ,timeoutmsec : タイムアウトミリ秒
 *         ,url         : リクエストを送信する先のURL
 *         ,interval    : 待ち合わせ間隔（ミリ秒）
 *         ,data        : サーバに送信する値
 *         ,success     : 通信が成功したときの処理（第一引数がJSONオブジェクト）
 *         ,error       : エラー時(タイムアウト含む)の処理（省略可）
 *         ,complete    : 通信が完了したときの処理（省略可）
 *         }
 * @param {null|number} vFirstWait 初回の待ち合わせミリ秒数（推奨：5000以上(※５秒)）
 */
 function waitProcessing(vParameterMap, vFirstWait) {
  var xFuncOfSuccess = isFunction(vParameterMap.success) ? vParameterMap.success : null;
  var xParameterMap = vParameterMap;
  xParameterMap.name = vParameterMap.name ? vParameterMap.name : "waitProcessing";
  xParameterMap.success = function (json) {
      if( json === null || json.resultCode === undefined ){
          xFuncOfSuccess(json);
      } else {
          switch (json.resultCode) {
              case CODE_SUCCESSFUL:
                  //正常終了
                  if (xFuncOfSuccess) {
                      xFuncOfSuccess(json);
                  }
                  break;
              case CODE_PROCESSING:
                  //待ち合わせ続行
                  window.setTimeout(function () {
                      //aspit.waitProcessing(vParameterMap, null);
                      waitProcessing(vParameterMap, null);
                  }, (vParameterMap.interval ? vParameterMap.interval : 1000));
                  break;
              default:
                  //エラー
                  if (isFunction(vParameterMap.error)) {
                      vParameterMap.error(json);
                  }
                  break;
          }
      }
  };
  window.setTimeout(function () {
      ajaxJSON(xParameterMap);
  }, (vFirstWait ? vFirstWait : (vParameterMap.interval ? vParameterMap.interval : 1000)));
};

//region Ajax関連処理
/**
* jQuery.ajaxメソッドの代替処理（JSON利用）
*
* aspit.ajaxJSON(vParameterMap)
* jQueryの処理に以下の処理を追加。
* ・カスタムエラー画面(セッションタイムアウト含む)受信時の処理
*
* @param vParameterMap 以下の要素を持つオブジェクト
*         {name        : 処理名（省略可）
*         ,timeoutmsec : タイムアウトミリ秒
*         ,url         : リクエストを送信する先のURL
*         ,data        : サーバに送信する値
*         ,success     : 通信が成功したときの処理（第一引数がJSONオブジェクト）
*         ,error       : エラー時(タイムアウト含む)の処理（省略可）
*         ,complete    : 通信が完了したときの処理（省略可）
*         }
*/
function ajaxJSON(vParameterMap) {
  var isDebug = false;
  var csrf = $('input[name=_csrfToken]').val();
  var xOptions = {
      url: vParameterMap.url,
      data: vParameterMap.data,
      type: (vParameterMap.type ? vParameterMap.type : "POST"),
      timeout: (vParameterMap["timeoutmsec"] ? vParameterMap["timeoutmsec"] : 0),
      cache: false,
      beforeSend: function(xhr) {
          xhr.setRequestHeader('X-CSRF-Token', csrf);
      },
      dataType: "text"
  };
  xOptions["success"] = (function (vName, vFuncSuccess) {
      return function (data, textStatus, jqXHR) {
          vFuncSuccess(data, textStatus, jqXHR);
      };
  })(vParameterMap.name, vParameterMap.success);
  xOptions["error"] = (function (vName, vFuncError) {
      return function (jqXHR, textStatus, errorThrown) {
          console.log('xOptions[error]');
          if (jqXHR["responseJSON"] && ("spCode" in jqXHR["responseJSON"])) {
              top.window.location.href = URL_ERROR + jqXHR["responseJSON"]["spCode"];
              return;
          }
          if (jqXHR.responseText && (isDebug || jqXHR.responseText.indexOf("__ASPIT_CUSTOM_ERROR__") > -1)) {
              //画面全体を受信したページに置換
              $("html").empty().append(jqXHR.responseText);
              return;
          }
          if (isFunction(vFuncError)) {
              vFuncError(jqXHR, textStatus, errorThrown);
          }
      };
  })(vParameterMap.name, vParameterMap.error);
  xOptions["complete"] = (function (vFuncComplete) {
      return function (jqXHR, textStatus) {
          if (isFunction(vFuncComplete)) {
              vFuncComplete(jqXHR, textStatus);
          }
      };
  })(vParameterMap.complete);
  $.ajax(xOptions);
};

/**
* 引数に指定されたオブジェクトが関数かどうか調べる。
*
* aspit.isFunction()
*
* @param {*} vObj 判断対象のオブジェクト
* @returns {boolean} vObjが関数の場合true
*/
function isFunction (vObj) {
  return (typeof (vObj) === "function");
};

/**
* PDFの表示処理
*
* showPdf(vFile, vTitle[, vWidth[, vHeight[, vOptions[, vIsFileServer]]]])
*
* @param {string}  vFile           ファイル名
* @param {string}  vTitle          タイトル
* @param {number}  [vWidth]        幅（省略可）
* @param {number}  [vHeight]       高さ（省略可）
* @param {object}  [vOptions]      その他のオプション（省略可）
* @param {boolean} [vIsFileServer] ファイルサーバのPDFを表示の場合true（規定値：false）
*/
function showPdf(vFile, vTitle, vWidth, vHeight, vOptions, vIsFileServer) {
  var xFileServer = "0";
  if (vIsFileServer) {
      xFileServer = "1";
  }
  //URLパス生成
  var urlpath = location.pathname.split('/');
  if (urlpath[1] === undefined) {
    var aspithost = '/aspit2/';
  } else {
    var aspithost = '/' + urlpath[1] + '/';
  }
  var URL_SHOW_PDF = aspithost + 'food/api/pdf/show';
  var xUrl = URL_SHOW_PDF + "?file=" + vFile + "&title=" + vTitle + "&fileServer=" + xFileServer;
  var xOptionMap = vOptions;
  if (xOptionMap) {
      if ("scrollbars" in vOptions) {
          //指定を優先;
      } else {
          //aspit.openWindow()の導入前互換
          xOptionMap["scrollbars"] = "no";
      }
  } else {
      //aspit.openWindow()の導入前互換
      xOptionMap = {"scrollbars": "no"};
  }
  openWindow(xUrl, "", vWidth, vHeight, xOptionMap);
};

/**
 * ポップアップウィンドウの表示処理
 *
 * openWindow([vUrl[, vName[, vWidth[, vHeight[, vOptions]]]]])
 *
 * @param {string} [vUrl]     URL（省略時、後からPOSTするために使うURL_BLANK）
 * @param {string} [vName]    ウィンドウ名（省略可）
 * @param {number} [vWidth]   幅（省略可）
 * @param {number} [vHeight]  高さ（省略可）
 * @param {object} [vOptions] その他のオプション（省略可）
 * @return {object} ウィンドウオブジェクト
 */
function openWindow(vUrl, vName, vWidth, vHeight, vOptions) {
    var xUrl = '/html/index.html';
    if (vUrl) {
        xUrl = vUrl;
    }
    var xName = "";
    if (vName) {
        xName = vName;
    }
    var xOptionMap = {
        "width": 900,
        "height": 600,
        "left": 50,
        "top": 50,
        "menubar": "no",
        "toolbar": "no",
        "location": "no",
        "status": "no",
        "resizable": "yes",
        "scrollbars": "yes"
    };
    if (vWidth) {
        xOptionMap["width"] = vWidth;
    }
    if (vHeight) {
        xOptionMap["height"] = vHeight;
    }
    if (vOptions) {
        if ("left" in vOptions) {
            xOptionMap["left"] = vOptions["left"];
        }
        if ("top" in vOptions) {
            xOptionMap["top"] = vOptions["top"];
        }
        if ("menubar" in vOptions) {
            xOptionMap["menubar"] = vOptions["menubar"];
        }
        if ("toolbar" in vOptions) {
            xOptionMap["toolbar"] = vOptions["toolbar"];
        }
        if ("location" in vOptions) {
            xOptionMap["location"] = vOptions["location"];
        }
        if ("status" in vOptions) {
            xOptionMap["status"] = vOptions["status"];
        }
        if ("resizable" in vOptions) {
            xOptionMap["resizable"] = vOptions["resizable"];
        }
        if ("scrollbars" in vOptions) {
            xOptionMap["scrollbars"] = vOptions["scrollbars"];
        }
    }
    var xOption = "";

    for (let key in xOptionMap) {
        if (xOption) {
            xOption += ",";
        }
        xOption += key + "=" + xOptionMap[key];
    }

    return window.open(xUrl, xName, xOption);
};
