<?php
require __DIR__.'/../vendor/autoload.php';
$file = is_file(__DIR__.'/../public/sample/jv_import_sample.xlsx')
    ? __DIR__.'/../public/sample/jv_import_sample.xlsx'
    : __DIR__.'/../public/sample/voucher_jv_import_sample.xlsx';
$s = PhpOffice\PhpSpreadsheet\IOFactory::load($file);
echo 'file='.$file.PHP_EOL;
$sh = $s->getActiveSheet();
foreach (range('A', 'I') as $c) {
    echo $c.'3='.$sh->getCell($c.'3')->getValue().PHP_EOL;
}
echo 'A4='.$sh->getCell('A4')->getValue().' D4='.$sh->getCell('D4')->getValue().' E4='.$sh->getCell('E4')->getValue().PHP_EOL;
