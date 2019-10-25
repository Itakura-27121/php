#PHPの配列操作テクニック

```
$dataList = [
  ['企業CD' => 12345678,'店舗CD' => 1234,'年月日' => '2016/04/01'],
  ['企業CD' => 12345678,'店舗CD' => 1234,'年月日' => '2016/04/15'],
  ['企業CD' => 12345678,'店舗CD' => 3456,'年月日' => '2016/04/30'],
  ['企業CD' => 12345678,'店舗CD' => 5678,'年月日' => '2016/04/20'],
];
```

から重複しない店舗CDリストや年月日の最大値などを取得する方法。

１．店舗CDのリストを取得（重複を許す）

```
$tenpoList = array_map(function ($data) {
  return $data['店舗CD'];
}, $dataList);

array_map()：配列の要素に対して何らかの加工を行って返す関数を引数に渡すことで、配列から配列を作れる
```

２．１の店舗CDのリストから重複を排除（配列のINDEXは飛び飛び）

```
$tenpoList = array_unique($tenpoList);

array_unique()：配列をソートして重複を排除する（ただし、配列のINDEXは飛び飛び）
```

３．２の店舗CDのリストのINDEXを詰める

```
$tenpoList = array_merge($tenpoList);

array_merge()：複数の配列をマージして一つの配列にする（この時同時にINDEXも詰められる）
```

１～３をまとめて行うと

```
$tenpoList = array_merge(array_unique(array_map(function ($data) {
    return $data['店舗CD'];
}, $dataList)));
```



４．年月日の最大値を取得

```
$max = array_reduce($dataList, function($carry, $data){
  return (($carry < $data['年月日']) ? $data['年月日'] : $carry);
}, '0000/00/00');

array_reduce()：畳み込みと言われる処理を行う関数。
前回の値$carry と 配列の要素$dataに対して何らかの加工を行って新しい値を返す関数を引数に渡すことで、配列から単一の値を作れる
前回の値$carryの初期値は第３引数。

イメージ・・・
１回目：$carry＝'0000/00/00'、$data['年月日']＝'2016/04/01' → return '2016/04/01'
２回目：$carry＝'2016/04/01'、$data['年月日']＝'2016/04/15' → return '2016/04/15'
３回目：$carry＝'2016/04/15'、$data['年月日']＝'2016/04/30' → return '2016/04/30'
４回目：$carry＝'2016/04/30'、$data['年月日']＝'2016/04/20' → return '2016/04/30'
最終結果：'2016/04/30'
```
