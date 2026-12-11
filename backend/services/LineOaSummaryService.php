<?php

namespace backend\services;

use Yii;
use backend\models\VehicleUsage;

/**
 * LineOaSummaryService
 * สรุปยอดการใช้งานรถ คนขับ/ผู้ติดตาม ค่าแรง และค่าใช้จ่ายต่างๆ แล้วส่งเข้า LINE OA (Messaging API)
 */
class LineOaSummaryService
{
    const PUSH_URL = 'https://api.line.me/v2/bot/message/push';
    const BROADCAST_URL = 'https://api.line.me/v2/bot/message/broadcast';

    public function getAccessToken(): string
    {
        if (!empty(Yii::$app->params['line_oa_channel_access_token'])) {
            return trim((string)Yii::$app->params['line_oa_channel_access_token']);
        }
        $env = getenv('LINE_OA_CHANNEL_ACCESS_TOKEN');
        return $env ? trim((string)$env) : '';
    }

    public function getDefaultTargetIds(): array
    {
        $raw = Yii::$app->params['line_oa_target_id'] ?? getenv('LINE_OA_TARGET_ID') ?: '';
        if (is_array($raw)) {
            return array_values(array_filter(array_map('trim', $raw)));
        }
        return array_values(array_filter(array_map('trim', explode(',', (string)$raw))));
    }

    /**
     * สร้างข้อความสรุปยอดการใช้รถ คน และค่าแรง ตามช่วงวันที่
     */
    public function buildVehicleSummaryMessage(?string $dateFrom = null, ?string $dateTo = null, $vehicleId = null, ?string $jobNo = null): array
    {
        VehicleUsage::ensureTables();

        $dateFrom = $dateFrom ?: date('Y-m-d');
        $dateTo = $dateTo ?: $dateFrom;

        $query = VehicleUsage::find()
            ->with(['vehicle'])
            ->where(['>=', 'usage_date', $dateFrom])
            ->andWhere(['<=', 'usage_date', $dateTo])
            ->orderBy(['usage_date' => SORT_ASC, 'id' => SORT_ASC]);

        if (!empty($vehicleId)) {
            $query->andWhere(['vehicle_id' => (int)$vehicleId]);
        }
        if (!empty($jobNo)) {
            $query->andWhere(['like', 'job_no', trim($jobNo)]);
        }

        $rows = $query->all();

        $totalTrips = count($rows);
        $totalKm = 0.0;
        $totalFuelRateCost = 0.0;
        $totalActualFuel = 0.0;
        $totalTollOther = 0.0;
        $totalWage = 0.0;
        $grandTotal = 0.0;

        $byVehicle = [];
        $byPerson = [];
        $byJob = [];

        foreach ($rows as $row) {
            $km = (float)($row->distance_km ?? 0);
            $fuelRateCost = (float)($row->fuel_cost ?? 0);
            $actualFuel = (float)($row->actual_fuel_cost ?? 0);
            $tollOther = (float)($row->toll_cost ?? 0) + (float)($row->other_cost ?? 0);
            $wage = (float)($row->daily_rate ?? 0);
            $rowTotal = (float)($row->total_cost ?? 0);
            if ($rowTotal <= 0) {
                $rowTotal = $fuelRateCost + $tollOther + $wage;
            }

            $totalKm += $km;
            $totalFuelRateCost += $fuelRateCost;
            $totalActualFuel += $actualFuel;
            $totalTollOther += $tollOther;
            $totalWage += $wage;
            $grandTotal += $rowTotal;

            // สรุปตามรถ
            $plate = ($row->vehicle && !empty($row->vehicle->license_plate))
                ? $row->vehicle->license_plate
                : ('รถ #' . $row->vehicle_id);
            if (!isset($byVehicle[$plate])) {
                $byVehicle[$plate] = ['trips' => 0, 'km' => 0.0, 'cost' => 0.0];
            }
            $byVehicle[$plate]['trips']++;
            $byVehicle[$plate]['km'] += $km;
            $byVehicle[$plate]['cost'] += ($fuelRateCost + $tollOther);

            // สรุปตามคนขับ + ค่าแรง
            $driver = trim((string)($row->driver_name ?: 'ไม่ระบุ'));
            if (!isset($byPerson[$driver])) {
                $byPerson[$driver] = ['trips' => 0, 'wage' => 0.0, 'role' => 'คนขับ'];
            }
            $byPerson[$driver]['trips']++;
            $byPerson[$driver]['wage'] += $wage;

            // ผู้ติดตาม (ถ้ามีฟิลด์ companions_json / companion_names)
            if ($row->hasAttribute('companion_names') && !empty($row->companion_names)) {
                $comps = array_filter(array_map('trim', explode(',', (string)$row->companion_names)));
                foreach ($comps as $cname) {
                    if ($cname === $driver) {
                        continue;
                    }
                    if (!isset($byPerson[$cname])) {
                        $byPerson[$cname] = ['trips' => 0, 'wage' => 0.0, 'role' => 'ผู้ติดตาม'];
                    }
                    $byPerson[$cname]['trips']++;
                }
            }

            // สรุปตาม Job
            $jKey = trim((string)($row->job_no ?: 'ไม่ระบุ Job'));
            if (!isset($byJob[$jKey])) {
                $byJob[$jKey] = ['trips' => 0, 'km' => 0.0, 'cost' => 0.0];
            }
            $byJob[$jKey]['trips']++;
            $byJob[$jKey]['km'] += $km;
            $byJob[$jKey]['cost'] += $rowTotal;
        }

        $dateLabel = ($dateFrom === $dateTo)
            ? date('d/m/Y', strtotime($dateFrom))
            : date('d/m/Y', strtotime($dateFrom)) . ' - ' . date('d/m/Y', strtotime($dateTo));

        $lines = [];
        $lines[] = "🚗 สรุปการใช้รถและค่าแรง MCO";
        $lines[] = "📅 วันที่: {$dateLabel}";
        if (!empty($jobNo)) {
            $lines[] = "🔖 กรอง Job: {$jobNo}";
        }
        $lines[] = "━━━━━━━━━━━━━━";

        if ($totalTrips === 0) {
            $lines[] = "ไม่มีรายการบันทึกการใช้รถในช่วงวันที่ดังกล่าว";
            return [
                'count' => 0,
                'text' => implode("\n", $lines),
            ];
        }

        $lines[] = "📊 ภาพรวมทั้งหมด";
        $lines[] = "• จำนวนเที่ยว: " . number_format($totalTrips) . " เที่ยว";
        $lines[] = "• ระยะทางรวม: " . number_format($totalKm, 1) . " กม.";
        $lines[] = "• ค่ารถตาม Rate: " . number_format($totalFuelRateCost, 2) . " บาท";
        if ($totalActualFuel > 0) {
            $lines[] = "• ค่าน้ำมันเติมจริง: " . number_format($totalActualFuel, 2) . " บาท";
        }
        if ($totalTollOther > 0) {
            $lines[] = "• ทางด่วน/อื่นๆ: " . number_format($totalTollOther, 2) . " บาท";
        }
        $lines[] = "• ค่าแรงรวม: " . number_format($totalWage, 2) . " บาท";
        $lines[] = "💰 ยอดรวมทั้งสิ้น: " . number_format($grandTotal, 2) . " บาท";

        // สรุปตามรถ
        if (!empty($byVehicle)) {
            $lines[] = "";
            $lines[] = "🚙 สรุปตามรถ (" . count($byVehicle) . " คัน)";
            foreach ($byVehicle as $plate => $v) {
                $lines[] = "- {$plate}: {$v['trips']} เที่ยว | " . number_format($v['km'], 1) . " กม. | " . number_format($v['cost'], 2) . " บ.";
            }
        }

        // สรุปตามพนักงาน & ค่าแรง
        if (!empty($byPerson)) {
            $lines[] = "";
            $lines[] = "👷 สรุปตามพนักงาน (" . count($byPerson) . " คน)";
            foreach ($byPerson as $name => $p) {
                $wageStr = $p['wage'] > 0 ? (' | ค่าแรง ' . number_format($p['wage'], 2) . ' บ.') : '';
                $lines[] = "- {$name}: {$p['trips']} เที่ยว{$wageStr}";
            }
        }

        // สรุปตาม Job (แสดงสูงสุด 10 อันดับ)
        if (!empty($byJob)) {
            $lines[] = "";
            $lines[] = "📋 สรุปตาม Job (" . count($byJob) . " งาน)";
            $i = 0;
            foreach ($byJob as $jk => $jv) {
                if (++$i > 10) {
                    $lines[] = "...และอีก " . (count($byJob) - 10) . " Job";
                    break;
                }
                $lines[] = "- {$jk}: {$jv['trips']} เที่ยว | " . number_format($jv['km'], 1) . " กม. | " . number_format($jv['cost'], 2) . " บ.";
            }
        }

        $text = implode("\n", $lines);
        // LINE Messaging API จำกัดข้อความละไม่เกิน 5,000 ตัวอักษร
        if (mb_strlen($text) > 4900) {
            $text = mb_substr($text, 0, 4900) . "\n...(ข้อความถูกตัดเนื่องจากยาวเกินกำหนด)";
        }

        return [
            'count' => $totalTrips,
            'text' => $text,
        ];
    }

    /**
     * ส่งข้อความไปยัง LINE OA (Push หรือ Broadcast)
     */
    public function pushMessage(string $text, ?array $targetIds = null): array
    {
        $token = $this->getAccessToken();
        if ($token === '') {
            return [
                'success' => false,
                'message' => 'ยังไม่ได้ตั้งค่า line_oa_channel_access_token ใน backend/config/params-local.php',
            ];
        }

        $targets = $targetIds !== null ? $targetIds : $this->getDefaultTargetIds();
        if (empty($targets)) {
            return [
                'success' => false,
                'message' => 'ยังไม่ได้ตั้งค่า line_oa_target_id (User ID / Group ID หรือ "broadcast") ใน backend/config/params-local.php',
            ];
        }

        $errors = [];
        $sentCount = 0;

        foreach ($targets as $to) {
            if (strtolower($to) === 'broadcast') {
                $url = self::BROADCAST_URL;
                $payload = [
                    'messages' => [['type' => 'text', 'text' => $text]],
                ];
            } else {
                $url = self::PUSH_URL;
                $payload = [
                    'to' => $to,
                    'messages' => [['type' => 'text', 'text' => $text]],
                ];
            }

            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $token,
                ],
                CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
                CURLOPT_TIMEOUT => 30,
                CURLOPT_SSL_VERIFYPEER => false,
            ]);

            $raw = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);

            if ($curlErr) {
                $errors[] = "{$to}: {$curlErr}";
            } elseif ($httpCode < 200 || $httpCode >= 300) {
                $decoded = json_decode((string)$raw, true);
                $errMsg = $decoded['message'] ?? ('HTTP ' . $httpCode);
                $errors[] = "{$to}: {$errMsg}";
            } else {
                $sentCount++;
            }
        }

        if ($sentCount > 0 && empty($errors)) {
            return [
                'success' => true,
                'message' => "ส่งสรุปเข้า LINE OA เรียบร้อยแล้ว ({$sentCount} เป้าหมาย)",
            ];
        }

        return [
            'success' => $sentCount > 0,
            'message' => ($sentCount > 0 ? "ส่งสำเร็จ {$sentCount} เป้าหมาย แต่พบข้อผิดพลาด: " : 'ส่ง LINE OA ไม่สำเร็จ: ') . implode('; ', $errors),
        ];
    }

    /**
     * สรุปยอดและส่งเข้า LINE OA ในคำสั่งเดียว
     */
    public function sendVehicleSummary(?string $dateFrom = null, ?string $dateTo = null, $vehicleId = null, ?string $jobNo = null, ?array $targetIds = null): array
    {
        $summary = $this->buildVehicleSummaryMessage($dateFrom, $dateTo, $vehicleId, $jobNo);
        $pushRes = $this->pushMessage($summary['text'], $targetIds);
        $pushRes['preview'] = $summary['text'];
        $pushRes['count'] = $summary['count'];
        return $pushRes;
    }
}
