<?php
/**
 * สคริปต์สำหรับอัพเดท purchase_master
 * เปลี่ยน supcod จาก 306 (หรือรหัสผู้ขาย VA302) เป็น 775 (VA760)
 * และดึงข้อมูลที่อยู่, ผู้เสียภาษี, ข้อมูลธนาคาร จาก Vendor ID 775 ไปอัพเดทให้ครบถ้วน
 *
 * วิธีรันผ่าน Command line:
 * php update_pm_vendor_306_to_775.php
 *
 * หรือเรียกผ่าน Browser:
 * https://your-domain/mco/update_pm_vendor_306_to_775.php
 */

header('Content-Type: text/html; charset=utf-8');

defined('YII_DEBUG') or define('YII_DEBUG', true);
defined('YII_ENV') or define('YII_ENV', 'dev');

require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/vendor/yiisoft/yii2/Yii.php';
require __DIR__ . '/common/config/bootstrap.php';

$isConsole = (php_sapi_name() === 'cli');

if ($isConsole) {
    require __DIR__ . '/console/config/bootstrap.php';
    $config = yii\helpers\ArrayHelper::merge(
        require __DIR__ . '/common/config/main.php',
        require __DIR__ . '/common/config/main-local.php',
        require __DIR__ . '/console/config/main.php',
        require __DIR__ . '/console/config/main-local.php'
    );
    new yii\console\Application($config);
} else {
    require __DIR__ . '/backend/config/bootstrap.php';
    $config = yii\helpers\ArrayHelper::merge(
        require __DIR__ . '/common/config/main.php',
        require __DIR__ . '/common/config/main-local.php',
        require __DIR__ . '/backend/config/main.php',
        require __DIR__ . '/backend/config/main-local.php'
    );
    new yii\web\Application($config);
}

echo "<pre>\n";
echo "========================================================\n";
echo " เริ่มต้นกระบวนการอัพเดท purchase_master (306 -> 775)\n";
echo "========================================================\n";

// 1. ค้นหาข้อมูล Vendor 775
$v775 = \backend\models\Vendor::findOne(775);
if (!$v775) {
    echo "❌ ไม่พบข้อมูลผู้ขาย Vendor ID: 775 ในฐานข้อมูล!\n";
    echo "</pre>";
    exit;
}

echo "✅ พบข้อมูลผู้ขาย Vendor ID: 775\n";
echo "   รหัส: {$v775->code}\n";
echo "   ชื่อ: {$v775->name}\n";
echo "   เลขผู้เสียภาษี: {$v775->taxid}\n";
echo "   ธนาคาร: {$v775->bank_name}\n";
echo "   สาขา: {$v775->bank_branch}\n";
echo "   เลขที่บัญชี: {$v775->account_num}\n";
echo "   ชื่อบัญชี: {$v775->account_name}\n";

// เตรียมที่อยู่ของ Vendor 775
$addr01 = trim($v775->home_number . ' ' . $v775->street . ' ' . $v775->aisle);
$addr02 = trim($v775->district_name . ' ' . $v775->city_name);
$addr03 = trim($v775->province_name);
$zipcode = trim($v775->zipcode);

// หากในฟิลด์หลักว่าง ให้ลองตรวจสอบใน AddressInfo
if (empty($addr01) && empty($addr02) && empty($addr03)) {
    $ai = \backend\models\AddressInfo::find()->where(['party_id' => $v775->id, 'party_type_id' => 1])->one();
    if ($ai) {
        $addr01 = trim($ai->address . ' ' . $ai->street);
        $zipcode = trim($ai->zip_code);
    }
}

// หากยังไม่มี ให้ fallback ใช้ full_address
if (empty($addr01) && empty($addr02) && empty($addr03)) {
    $addr01 = trim($v775->full_address ?? '');
}

echo "   ที่อยู่สำหรับบันทึก: \n";
echo "     addr01: {$addr01}\n";
echo "     addr02: {$addr02}\n";
echo "     addr03: {$addr03}\n";
echo "     zipcod: {$zipcode}\n";
echo "--------------------------------------------------------\n";

// 2. ค้นหารายการใน purchase_master ที่ supcod = 306 หรือ 'VA302'
$query = \backend\models\PurchaseMaster::find()
    ->where([
        'or',
        ['supcod' => '306'],
        ['supcod' => 306],
        ['supcod' => 'VA302'],
        ['like', 'supnam', 'นิรันดร์ วังญาติ'] // เผื่อกรณี supcod บันทึกเป็นแบบอื่น
    ]);

$records = $query->all();
echo "🔍 พบรายการ purchase_master ที่ตรงตามเงื่อนไขทั้งหมด: " . count($records) . " รายการ\n\n";

$updatedCount = 0;
foreach ($records as $pm) {
    echo "• ตรวจสอบเอกสาร: {$pm->docnum} (ID: {$pm->id})\n";
    echo "  - Supcod เดิม: [{$pm->supcod}], Supnam เดิม: [{$pm->supnam}]\n";
    echo "  - TaxID เดิม: [{$pm->taxid}]\n";
    echo "  - ที่อยู่เดิม: [{$pm->addr01}] [{$pm->addr02}] [{$pm->addr03}] [{$pm->zipcod}]\n";

    // อัพเดทข้อมูล
    $pm->supcod = (string)$v775->id; // หรือ 775
    $pm->supnam = $v775->name;
    $pm->taxid = $v775->taxid;
    $pm->addr01 = $addr01;
    $pm->addr02 = $addr02;
    $pm->addr03 = $addr03;
    $pm->zipcod = $zipcode;
    $pm->telnum = $v775->phone;
    $pm->orgnum = ($v775->is_head == 1 || empty($v775->branch_name)) ? '00000' : $v775->branch_name;

    if ($pm->save(false)) {
        echo "  => ✅ อัพเดทสำเร็จ! เปลี่ยน supcod เป็น {$pm->supcod} ({$v775->code}) และอัพเดทที่อยู่+ผู้จำหน่ายเรียบร้อย\n\n";
        $updatedCount++;
    } else {
        echo "  => ❌ เกิดข้อผิดพลาดในการบันทึก: " . json_encode($pm->getErrors()) . "\n\n";
    }
}

// อัพเดทผ่าน SQL ตรงอีกครั้งเพื่อให้มั่นใจว่าไม่มีตกหล่น
$db = Yii::$app->db;
$sqlAffected = $db->createCommand("
    UPDATE `purchase_master` 
    SET `supcod` = :new_supcod,
        `supnam` = :new_supnam,
        `taxid` = :new_taxid,
        `addr01` = :new_addr01,
        `addr02` = :new_addr02,
        `addr03` = :new_addr03,
        `zipcod` = :new_zipcode,
        `telnum` = :new_phone,
        `orgnum` = :new_orgnum
    WHERE `supcod` = '306' OR `supcod` = 'VA302'
", [
    ':new_supcod' => (string)$v775->id,
    ':new_supnam' => $v775->name,
    ':new_taxid' => $v775->taxid,
    ':new_addr01' => $addr01,
    ':new_addr02' => $addr02,
    ':new_addr03' => $addr03,
    ':new_zipcode' => $zipcode,
    ':new_phone' => $v775->phone,
    ':new_orgnum' => ($v775->is_head == 1 || empty($v775->branch_name)) ? '00000' : $v775->branch_name,
])->execute();

echo "========================================================\n";
echo " สรุปผลการทำงาน:\n";
echo " - อัพเดทผ่านโมเดลสำเร็จ: {$updatedCount} รายการ\n";
echo " - อัพเดทผ่าน SQL ตรง: {$sqlAffected} แถว\n";
echo "========================================================\n";
echo "</pre>";
