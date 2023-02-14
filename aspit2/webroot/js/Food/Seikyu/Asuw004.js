$(function() {
    $(document).ready(function() {
        Object.keys(jsArrShoninFlowJoukenData).forEach(function (key) {
            let shubetsuVal = jsArrShoninFlowJoukenData[key]['発行種別'];
            let kaisou1 = jsArrShoninFlowJoukenData[key]['承認階層1CD'];
            let kaisou2 = jsArrShoninFlowJoukenData[key]['承認階層2CD'];
            let kaisou3 = jsArrShoninFlowJoukenData[key]['承認階層3CD'];

            if (shubetsuVal === "2") {
                let selectedKigyo = document.getElementById('sel_Kigyo' + key);
                Object.keys(jsArrMyKigyoData).forEach(function (key) {
                    let kigyoOption = document.createElement('option');
                    kigyoOption.value = key;
                    kigyoOption.textContent = jsArrMyKigyoData[key];
                    selectedKigyo.appendChild(kigyoOption);
                });
                
                selectedKigyo.value = jsStrMyKigyoCd;
                document.getElementById('sel_Kigyo' + key).setAttribute("disabled", true);
            } else if (shubetsuVal === "1")
            {
                document.getElementById('sel_Kigyo' + key).removeAttribute("disabled");

                let selectedKigyo = document.getElementById('sel_Kigyo' + key);
                Object.keys(jsArrHakkoKigyoData).forEach(function (key) {
                    let kigyoOption = document.createElement('option');
                    kigyoOption.value = key;
                    kigyoOption.textContent = jsArrHakkoKigyoData[key];
                    selectedKigyo.appendChild(kigyoOption);
                });
                let kigyoOptions = selectedKigyo.options;
                Array.prototype.forEach.call(kigyoOptions ,function(option) {
                    if (option.value === kaisou1) {
                        option.selected = true;
                    }
                })
            }

            let arrSelectTempo = jsArrHakkoTempoData[kaisou1];
            let selectedTempo = document.getElementById('sel_Tempo' + key);
            let tempoOption = document.createElement('option');
            tempoOption.value = 0;
            tempoOption.textContent = '未設定';
            selectedTempo.appendChild(tempoOption);
            Object.keys(jsArrHakkoTempoData).forEach(function (key) {
                if(key === kaisou1) {
                    Object.keys(arrSelectTempo).forEach(function (key) {
                        let tempoOption = document.createElement('option');
                        tempoOption.value = key;
                        tempoOption.textContent = arrSelectTempo[key];
                        selectedTempo.appendChild(tempoOption);
                    });
                }
            });

            let options = selectedTempo.options;
            Array.prototype.forEach.call(options ,function(option) {
                if (option.value === kaisou2) {
                    option.selected = true;
                }
            })
            let selectedBumon = document.getElementById('sel_Bumon' + key);
            let bumonOption = document.createElement('option');
            bumonOption.value = 0;
            bumonOption.textContent = '未設定';
            selectedBumon.appendChild(bumonOption);

            Object.keys(jsArrHakkoTempoData).forEach(function (key) {
                if(key === kaisou1) {
                    let arrSelectTempo = jsArrHakkoTempoData[kaisou1];
                    Object.keys(arrSelectTempo).forEach(function (key) {
                        if(key === kaisou2) {
                            if(kaisou1 in jsArrHakkoBumonData){
                                let arrSelectBumon = jsArrHakkoBumonData[kaisou1][key];
                                if(arrSelectBumon !== undefined) {
                                    Object.keys(arrSelectBumon).forEach(function (key) {
                                        let bumonOption = document.createElement('option');
                                        bumonOption.value = key;
                                        bumonOption.textContent = arrSelectBumon[key];
                                        selectedBumon.appendChild(bumonOption);
                                    });
                                }
                            } 
                        }
                    });
                }
            });

            let options2 = selectedBumon.options;
            Array.prototype.forEach.call(options2 ,function(option2) {
                if (option2.value === kaisou3) {
                    option2.selected = true;
                }
            })
        });

        $('.js_kaisou1').select2({
            dropdownAutoWidth: true,
            width: '100%',
        });

        $('.js_kaisou2').select2({
            dropdownAutoWidth: true,
            width: '100%',
        });

        $('.js_kaisou3').select2({
            dropdownAutoWidth: true,
            width: '100%',
        });

        $('.js_RouteName').select2({
            dropdownAutoWidth: true,
            width: '100%',
        });
        
        $('.js_RouteNameBasic').select2({
            dropdownAutoWidth: true,
            width: '100%',
        });
    });
});


//**********************************************************************
// 種別のチェンジイベント
//**********************************************************************
function changeEventShubetsu(obj){
    let i = obj.substr(12);
    $('#sel_Kigyo' + i + ' >option').remove();

    document.getElementById('sel_Kigyo' + i).removeAttribute("disabled");
    // 企業、店舗、部門のセレクトボックス初期化
    $('#sel_Kigyo' + i + ' >option').remove();
    let kigyoSpan = document.getElementById('select2-sel_Kigyo' + i + '-container')
    
    $('#sel_Tempo' + i + ' >option').remove();
    let tempoSpan = document.getElementById('select2-sel_Tempo' + i + '-container')

    $('#sel_Bumon' + i + ' >option').remove();
    let bumonSpan = document.getElementById('select2-sel_Bumon' + i + '-container')

    let shubetsuVal = document.getElementById('sel_Shubetsu' + i).value;
    // 新しいセレクトボックスの生成
    // 企業
    if (shubetsuVal === "2") {
        let selectedKigyo = document.getElementById('sel_Kigyo' + i);
        Object.keys(jsArrMyKigyoData).forEach(function (key) {
            let kigyoOption = document.createElement('option');
            kigyoOption.value = key;
            kigyoOption.textContent = jsArrMyKigyoData[key];
            selectedKigyo.appendChild(kigyoOption);
        });
        
        selectedKigyo.value = jsStrMyKigyoCd;
        kigyoSpan.title = jsArrMyKigyoData[jsStrMyKigyoCd];
        kigyoSpan.innerHTML = jsArrMyKigyoData[jsStrMyKigyoCd];
        document.getElementById('sel_Kigyo' + i).setAttribute("disabled", true);

        // 店舗
        let selectedTempo = document.getElementById('sel_Tempo' + i );
        let tempoOption = document.createElement('option');
        tempoOption.value = 0;
        tempoOption.textContent = '未設定';
        selectedTempo.appendChild(tempoOption);
        let arrSelectTempo = jsArrHakkoTempoData[jsStrMyKigyoCd];
        Object.keys(jsArrHakkoTempoData).forEach(function (key) {
            if(key === jsStrMyKigyoCd) {
                Object.keys(arrSelectTempo).forEach(function (key) {
                    let tempoOption = document.createElement('option');
                    tempoOption.value = key;
                    tempoOption.textContent = arrSelectTempo[key];
                    selectedTempo.appendChild(tempoOption);
                });
            }
        });

    } else {

        document.getElementById('sel_Kigyo' + i).removeAttribute("disabled");
        let selectedKigyo = document.getElementById('sel_Kigyo' + i);
        Object.keys(jsArrHakkoKigyoData).forEach(function (key) {
            let kigyoOption = document.createElement('option');
            kigyoOption.value = key;
            kigyoOption.textContent = jsArrHakkoKigyoData[key];
            selectedKigyo.appendChild(kigyoOption);
        });
        let selectKigyo = document.getElementById('sel_Kigyo' + i).value;
        kigyoSpan.title = jsArrHakkoKigyoData[selectKigyo];
        kigyoSpan.innerHTML = jsArrHakkoKigyoData[selectKigyo];

        // 店舗
        let selectedTempo = document.getElementById('sel_Tempo' + i );
        let tempoOption = document.createElement('option');
        tempoOption.value = 0;
        tempoOption.textContent = '未設定';
        selectedTempo.appendChild(tempoOption);
        let arrSelectTempo = jsArrHakkoTempoData[selectKigyo];
        Object.keys(jsArrHakkoTempoData).forEach(function (key) {
            if(key === selectKigyo) {
                Object.keys(arrSelectTempo).forEach(function (key) {
                    let tempoOption = document.createElement('option');
                    tempoOption.value = key;
                    tempoOption.textContent = arrSelectTempo[key];
                    selectedTempo.appendChild(tempoOption);
                });
            }
        });   
    }
    
    // 部門
    $('#sel_Bumon' + i + ' >option').remove();
    let selectedBumon = document.getElementById('sel_Bumon' + i );
    let bumonOption = document.createElement('option');
    bumonOption.value = 0;
    bumonOption.textContent = '未設定';
    selectedBumon.appendChild(bumonOption);
    
    let selectedTempo = document.getElementById('sel_Tempo' + i );
    selectedTempo.options[0].selected = true;
    tempoSpan.title = '未設定';
    tempoSpan.innerHTML = '未設定';    

    selectedBumon.options[0].selected = true;
    bumonSpan.title = '未設定';
    bumonSpan.innerHTML = '未設定';
}


//**********************************************************************
// 企業名のチェンジイベント
//**********************************************************************
function changeEventKigyo(obj){
    let i = obj.substr(9);
    // 店舗、部門のセレクトボックス初期化
    $('#sel_Tempo' + i + ' >option').remove();
    let tempoSpan = document.getElementById('select2-sel_Tempo' + i + '-container')

    $('#sel_Bumon' + i + ' >option').remove();
    let bumonSpan = document.getElementById('select2-sel_Bumon' + i + '-container');

    // 企業取得
    let selectKigyo = document.getElementById('sel_Kigyo' + i ).value;
    
    // 新しいセレクトボックスの生成
    // 店舗
    let selectedTempo = document.getElementById('sel_Tempo' + i );
    let tempoOption = document.createElement('option');
    tempoOption.value = 0;
    tempoOption.textContent = '未設定';
    selectedTempo.appendChild(tempoOption);
    let arrSelectTempo = jsArrHakkoTempoData[selectKigyo];
    Object.keys(jsArrHakkoTempoData).forEach(function (key) {
        if(key === selectKigyo) {
            Object.keys(arrSelectTempo).forEach(function (key) {
                let tempoOption = document.createElement('option');
                tempoOption.value = key;
                tempoOption.textContent = arrSelectTempo[key];
                selectedTempo.appendChild(tempoOption);
            });
        }
    });

    // // 部門
    $('#sel_Bumon' + i + ' >option').remove();
    let selectedBumon = document.getElementById('sel_Bumon' + i );
    let bumonOption = document.createElement('option');
    bumonOption.value = 0;
    bumonOption.textContent = '未設定';
    selectedBumon.appendChild(bumonOption);

    selectedTempo.options[0].selected = true;
    tempoSpan.title = '未設定';
    tempoSpan.innerHTML = '未設定';

    selectedBumon.options[0].selected = true;
    bumonSpan.title = '未設定';
    bumonSpan.innerHTML = '未設定';
}


//**********************************************************************
// 店舗名のチェンジイベント
//**********************************************************************
function changeEventTempo(obj){
    let i = obj.substr(9); 
    // 店舗、部門のセレクトボックス初期化
    $('#sel_Bumon' + i + ' >option').remove();
    let bumonSpan = document.getElementById('select2-sel_Bumon' + i + '-container')

    // 企業取得
    let selectKigyo = document.getElementById('sel_Kigyo' + i ).value;
    // 店舗取得
    let selectTempo = document.getElementById('sel_Tempo' + i ).value;
    
    // 新しいセレクトボックスの生成
    // // 部門
    $('#sel_Bumon' + i + ' >option').remove();

    let selectedBumon = document.getElementById('sel_Bumon' + i );
    let bumonOption = document.createElement('option');
    bumonOption.value = 0;
    bumonOption.textContent = '未設定';
    selectedBumon.appendChild(bumonOption);
    Object.keys(jsArrHakkoTempoData).forEach(function (key) {
        if(key === selectKigyo) {
            let arrSelectTempo = jsArrHakkoTempoData[selectKigyo];
            Object.keys(arrSelectTempo).forEach(function (key) {
                if(key === selectTempo) {
                    if(selectKigyo in jsArrHakkoBumonData){
                        let arrSelectBumon = jsArrHakkoBumonData[selectKigyo][key];
                        if(arrSelectBumon !== undefined) {
                            Object.keys(arrSelectBumon).forEach(function (key) {
                                let bumonOption = document.createElement('option');
                                bumonOption.value = key;
                                bumonOption.textContent = arrSelectBumon[key];
                                selectedBumon.appendChild(bumonOption);
                            });
                        }
                    } 
                }
            });
        }
    });

    selectedBumon.options[0].selected = true;
    bumonSpan.title = '未設定';
    bumonSpan.innerHTML = '未設定';
}
 
//**********************************************************************
// 登録　データ送信
//**********************************************************************
function insert_data() {
    let insertLen = $('#shounin_table tr').length - 1;
    if(insertLen !== 0) {
        for (let i = 0; i <= insertLen; i++) {
            let shubetsuVal = $('#sel_Shubetsu' + i).val();   
            if (shubetsuVal === "2") 
            {
                document.getElementById('sel_Kigyo' + i).removeAttribute("disabled");
            }
        }
        document.getElementById('number_of_line').value = insertLen;
        $('#data_form #strFormType').val('insert');
    } else {
        $('#data_form #strFormType').val('delete');
    }
    $('.data_form').submit();
};
//**********************************************************************
// 行追加
//**********************************************************************
function add_row() {
    let len = $('#shounin_table tr').length - 1;
    // table要素を取得
    let tableElem = document.getElementById('shounin_table');

    // tbody要素にtr要素（行）を最後に追加
    let trElem = tableElem.tBodies[0].insertRow(-1);
    trElem.setAttribute("class","odd");
    trElem.setAttribute("id", len);

    // td要素を追加
    // チェックボックス
    let cellElem1 = trElem.insertCell(0);
    let cell1Label = cellElem1.appendChild(document.createElement("label"));
    cell1Label.setAttribute("class","checkbox_label checkrow");
    let cell1input = cell1Label.appendChild(document.createElement("input"));
    cell1input.setAttribute("class","checkbox_input");
    cell1input.setAttribute("type","checkbox");
    cell1input.setAttribute("id","checkbox" + len);
    let cell1span = cell1Label.appendChild(document.createElement("span"));
    cell1span.setAttribute("class","checkbox_dummy_input");
    

    // 発行種別
    let cellElem2 = trElem.insertCell(1);
    let cell2div1 = cellElem2.appendChild(document.createElement("div"));
    cell2div1.setAttribute("class","cp_ipselect cp_sl02");
    let cell2div2 = cell2div1.appendChild(document.createElement("div"));
    cell2div2.setAttribute("class","input select");
    let cell2select = cell2div2.appendChild(document.createElement("select"));
    cell2select.setAttribute("name","sel_Shubetsu" + len);
    cell2select.setAttribute("id","sel_Shubetsu" + len);
    cell2select.setAttribute("class","js-select");
    cell2select.setAttribute("onchange","changeEventShubetsu(this.id)");
    Object.keys(jsArrShubetsu).forEach(function (key) {
        let cell2option = document.createElement('option');
        cell2option.value = key;
        cell2option.textContent = jsArrShubetsu[key];
        cell2select.appendChild(cell2option);
    });
    cell2select.value = "2";

    // 企業名
    let cellElem3 = trElem.insertCell(2);
    let cell3div1 = cellElem3.appendChild(document.createElement("div"));
    cell3div1.setAttribute("class","cp_sl02");
    let cell3div2 = cell3div1.appendChild(document.createElement("div"));
    cell3div2.setAttribute("class","input select");
    let cell3select = cell3div2.appendChild(document.createElement("select"));
    cell3select.setAttribute("name","sel_Kigyo" + len);
    cell3select.setAttribute("id","sel_Kigyo" + len);
    cell3select.setAttribute("onchange","changeEventKigyo(this.id)");
    cell3select.setAttribute("class","js-select js_kaisou1");
    Object.keys(jsArrMyKigyoData).forEach(function (key) {
        let kigyoOption = document.createElement('option');
        kigyoOption.value = key;
        kigyoOption.textContent = jsArrMyKigyoData[key];
        cell3select.appendChild(kigyoOption);
    });
    cell3select.value = jsStrMyKigyoCd;
    cell3select.setAttribute("disabled", true);

    // 店舗名
    let cellElem4 = trElem.insertCell(3);
    let cell4div1 = cellElem4.appendChild(document.createElement("div"));
    cell4div1.setAttribute("class","cp_sl02");
    let cell4div2 = cell4div1.appendChild(document.createElement("div"));
    cell4div2.setAttribute("class","input select");
    let cell4select = cell4div2.appendChild(document.createElement("select"));
    cell4select.setAttribute("name","sel_Tempo" + len);
    cell4select.setAttribute("id","sel_Tempo" + len);
    cell4select.setAttribute("onchange","changeEventTempo(this.id)");
    cell4select.setAttribute("class","js-select js_kaisou2");
    

    // 部門名
    let cellElem5 = trElem.insertCell(4);
    let cell5div1 = cellElem5.appendChild(document.createElement("div"));
    cell5div1.setAttribute("class","cp_sl02");
    let cell5div2 = cell5div1.appendChild(document.createElement("div"));
    cell5div2.setAttribute("class","input select");
    let cell5select = cell5div2.appendChild(document.createElement("select"));
    cell5select.setAttribute("name","sel_Bumon" + len);
    cell5select.setAttribute("id","sel_Bumon" + len);
    cell5select.setAttribute("class","js-select js_kaisou3");

    // 承認ﾙｰﾄ名
    let cellElem6 = trElem.insertCell(5);
    let cell6div1 = cellElem6.appendChild(document.createElement("div"));
    cell6div1.setAttribute("class","cp_sl02");
    let cell6div2 = cell6div1.appendChild(document.createElement("div"));
    cell6div2.setAttribute("class","input select");
    let cell6select = cell6div2.appendChild(document.createElement("select"));
    cell6select.setAttribute("name","sel_RouteName" + len);
    cell6select.setAttribute("id","sel_RouteName" + len);
    cell6select.setAttribute("class","js-select js_RouteName");
    cell6select.setAttribute("onchange","changeEventShouninRoute(this.id)");
    Object.keys(jsArrShoninRoute).forEach(function (key) {
        let cell6option = document.createElement('option');
        cell6option.value = key;
        cell6option.textContent = jsArrShoninRoute[key];
        cell6select.appendChild(cell6option);
    });

    // 承認ﾙｰﾄ詳細
    let cellElem7 = trElem.insertCell(6);
    let cell7a = cellElem7.appendChild(document.createElement("a"));
    cell7a.setAttribute("href", "javascript:update_gotoAshw007();");
    cell7a.setAttribute("class","btn btn_white btn_detail");
    cell7a.setAttribute("id","btn_shousai" + len);
    cell7a.textContent = "詳細";

    // 評価順
    let cellElem8 = trElem.insertCell(7);
    let cell8div = cellElem8.appendChild(document.createElement("div"));
    cell8div.setAttribute("class","hyouka_btn_area");
    let cell8ul = cell8div.appendChild(document.createElement("ul"));
    let cell8li1 = cell8ul.appendChild(document.createElement("li"));
    let cell8li2 = cell8ul.appendChild(document.createElement("li"));
    let cell8a1 = cell8li1.appendChild(document.createElement("a"));
    let cell8a2 = cell8li2.appendChild(document.createElement("a"));

    cell8a1.setAttribute("href", "javascript:up_hyouka("+ len + ");");
    cell8a1.setAttribute("class","hyouka_btn btn_white");
    cell8a1.setAttribute("id","up_btn" + len);
    cell8a2.setAttribute("href", "javascript:down_hyouka("+ len + ");");
    cell8a2.setAttribute("class","hyouka_btn btn_white");
    cell8a2.setAttribute("id","down_btn" + len);
    cell8a1.textContent = "↑";
    cell8a2.textContent = "↓";

    let cell8input = cellElem8.appendChild(document.createElement("input"));
    cell8input.setAttribute("type","hidden");
    cell8input.setAttribute("id","txt_Hyouka" + len);
    hyoukaLen = len - 1;
    if(hyoukaLen < 0) {
        hyoukaLen = 0;
    }
    intHyouka = document.getElementById('txt_Hyouka' + hyoukaLen ).value;
    intHyouka = Number(intHyouka) + 1;

    cell8input.setAttribute("value", intHyouka);

    len = $('#shounin_table tr').length - 2;
    $('#sel_Tempo' + len + ' >option').remove();
    let selectedTempo = document.getElementById('sel_Tempo' + len );
    let tempoOption = document.createElement('option');
    tempoOption.value = 0;
    tempoOption.textContent = '未設定';
    selectedTempo.appendChild(tempoOption);
    let arrSelectTempo = jsArrHakkoTempoData[jsStrMyKigyoCd];
    if(arrSelectTempo !== undefined) {
        Object.keys(jsArrHakkoTempoData).forEach(function (key) {
            if(key === jsStrMyKigyoCd) {
                Object.keys(arrSelectTempo).forEach(function (key) {
                    let tempoOption = document.createElement('option');
                    tempoOption.value = key;
                    tempoOption.textContent = arrSelectTempo[key];
                    selectedTempo.appendChild(tempoOption);
                });
            }
        });
    }

    $('#sel_Bumon' + len + ' >option').remove();
    let selectedBumon = document.getElementById('sel_Bumon' + len );
    let bumonOption = document.createElement('option');
    bumonOption.value = 0;
    bumonOption.textContent = '未設定';
    selectedBumon.appendChild(bumonOption);

    $('.js_kaisou1').select2({
        dropdownAutoWidth: true,
        width: '100%',
    });

    $('.js_kaisou2').select2({
        dropdownAutoWidth: true,
        width: '100%',
    });

    $('.js_kaisou3').select2({
        dropdownAutoWidth: true,
        width: '100%',
    });

    $('.js_RouteName').select2({
        dropdownAutoWidth: true,
        width: '100%',
    });

    $('.js_RouteNameBasic').select2({
        dropdownAutoWidth: true,
        width: '100%',
    });

    //**********************************************************************
    // チェックボックス
    //**********************************************************************
    let button = document.getElementsByClassName('checkbox_input');
    for (i = 0; i < button.length; i++) {
        button[i].removeEventListener("click", delete_flg_set);
        button[i].addEventListener("click", delete_flg_set);
    }
}

//**********************************************************************
// 行削除
//**********************************************************************
function delete_row() {    
    $('.delete_flg').remove();
}
//**********************************************************************
// 詳細ボタン押下時のイベント
//**********************************************************************
function update_gotoAsuw005(routeid) {
    $('#routeid').val(routeid);
    $('#state').val('update');
    $('#gotoAsuw005Form').submit();
    $('#routeid').val('');
};

//**********************************************************************
// 承認ﾙｰﾄ追加ボタン押下時のイベント（新規）
//**********************************************************************
function new_gotoAsuw005() {
    $('#state').val('new');
    $('#gotoAsuw005Form').submit();
    $('#state').val('');
};

//**********************************************************************
// 承認ﾙｰﾄ追加ボタン押下時のイベント（追加）
//**********************************************************************
function add_gotoAsuw005() {
    $('#state').val('add');
    $('#gotoAsuw005Form').submit();
    $('#state').val('');
};

//**********************************************************************
// 評価順UPボタン押下イベント
//**********************************************************************
function up_hyouka(row) {
        const selectedA = document.getElementById('up_btn' + row);
        parentNode = selectedA.parentNode;
        parentNode = parentNode.parentNode;
        parentNode = parentNode.parentNode;
        parentNode = parentNode.parentNode;
        const line1  = parentNode.parentNode;
        
        // 一番上の行のときは終了する
        if(line1.previousElementSibling === null) {
            return;
        }
        //　行のIDを取得し移動
        a = line1.id;
        $("#" + a).insertBefore(line1.previousElementSibling);
  }


//**********************************************************************
// 評価順downボタン押下イベント
//**********************************************************************
function down_hyouka(row) {
    let selectedA = document.getElementById('up_btn' + row);
    parentNode = selectedA.parentNode;
    parentNode = parentNode.parentNode;
    parentNode = parentNode.parentNode;
    parentNode = parentNode.parentNode;
    let line1  = parentNode.parentNode;
    
    // 一番下の行のときは終了する
    if(line1.nextElementSibling === null) {
        return;
    }
    //　行のIDを取得し移動
    a = line1.id;
    $("#" + a).insertAfter(line1.nextElementSibling);
    
};


///**********************************************************************
// 承認ﾙｰﾄIDチェンジイベント
//**********************************************************************
function changeEventShouninRoute(obj) {
    let i = obj.substr(13); 
    let routeVal = document.getElementById('sel_RouteName' + i).value;
    let selectedShousai = document.getElementById('btn_shousai' + i);
    selectedShousai.setAttribute("href", "javascript:update_gotoAshw007("+ routeVal + ");");
}


//**********************************************************************
// 全ての条件に当てはまらない場合の承認ﾙｰﾄIDチェンジイベント
//**********************************************************************
function changeEventShouninRouteBasic() {
    let routeVal = document.getElementById('sel_RouteNameBasic').value;
    let selectedShousai = document.getElementById('btn_shousaiBasic');
    selectedShousai.setAttribute("href", "javascript:update_gotoAshw007("+ routeVal + ");");
}

//**********************************************************************
// チェックボックス
//**********************************************************************
$(function(){
    let button = document.getElementsByClassName('checkbox_input');
    for (i = 0; i < button.length; i++) {
        button[i].addEventListener("click", delete_flg_set);
    }
});

function delete_flg_set() {
    let selectedRoute = this;
    parentNode = selectedRoute.parentNode;
    parentNode = parentNode.parentNode;
    parentNode = parentNode.parentNode;
    if($(this).hasClass('delete_flg')){
        this.classList.remove("delete_flg");
        parentNode.classList.remove("delete_flg");
    }else{
        this.classList.add("delete_flg");
        parentNode.classList.add("delete_flg");
    }
}   
