<?php
use yii\helpers\Html;

$formatter = \Yii::$app->formatter;
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Pre-Advance : <?= Html::encode($model->pre_advance_no) ?></title>
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm;
        }
        body { 
            font-family: 'Arial', sans-serif; 
            font-size: 12pt; 
            margin: 0; 
            padding: 20px; 
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .title { font-size: 16pt; font-weight: bold; margin-bottom: 20px; }
        
        .header-table { width: 100%; margin-bottom: 10px; border-collapse: collapse; }
        .header-table td { padding: 3px; vertical-align: top; }
        
        .content-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .content-table th, .content-table td { border: 1px solid #000; padding: 6px; }
        .content-table th { background-color: #f2f2f2; text-align: center; font-size: 11pt; font-weight: bold; vertical-align: middle; }
        .content-table td { font-size: 11pt; }
        
        .sign-table { width: 100%; margin-top: 40px; }
        .sign-table td { text-align: center; width: 33%; vertical-align: bottom; height: 80px; font-size: 11pt; }
        .sign-line { border-bottom: 1px solid #000; display: inline-block; width: 70%; margin-bottom: 10px; }
        
        @media print {
            body { padding: 0; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 20px; text-align: right;">
        <button onclick="window.print();" style="padding: 10px 20px; font-size: 14pt; cursor: pointer;">Print</button>
    </div>

    <div class="text-center title">
        ใบขออนุมัติค่าใช้จ่าย/ตั้งเบิก (Pre-Advance)
    </div>

    <table class="header-table">
        <tr>
            <td width="15%"><b>Pre-Advance No:</b></td>
            <td width="55%"><?= Html::encode($model->pre_advance_no) ?></td>
            <td width="15%" class="text-right"><b>วันที่ (Date):</b></td>
            <td width="15%"><?= Html::encode($formatter->asDate($model->trans_date, 'php:d/m/Y')) ?></td>
        </tr>
        <tr>
            <td><b>ชื่อผู้รับเงิน:</b></td>
            <td><?= Html::encode($model->recipient_name) ?></td>
            <td class="text-right"><b>Vendor:</b></td>
            <td><?= $model->vendor ? Html::encode($model->vendor->name) : '-' ?></td>
        </tr>
        <tr>
            <td><b>หมายเหตุ:</b></td>
            <td colspan="3"><?= Html::encode($model->remark) ?></td>
        </tr>
    </table>

    <table class="content-table">
        <thead>
            <tr>
                <th width="4%">ลำดับ<br>(No.)</th>
                <th width="8%">วันที่<br>(Date)</th>
                <th width="12%">เลขที่อ้างอิงเอกสาร<br>Ref. No.(PO / NON PR)</th>
                <th width="15%">ชื่อบริษัท ห้าง ร้าน<br>บุคคล ตามบิลเอกสาร<br>(Receipt Name)</th>
                <th width="21%">รายละเอียดการขออนุมัติ<br>ค่าใช้จ่าย/ตั้งเบิก<br>(Description)</th>
                <th width="9%">ยอดก่อน<br>ภาษีมูลค่าเพิ่ม<br>(Value Before Vat)</th>
                <th width="7%">ภาษีมูลค่าเพิ่ม<br>(Vat)</th>
                <th width="7%">ภาษีหัก ณ ที่จ่าย<br>(Tax Withholding)</th>
                <th width="9%">ยอดสุทธิ<br>(Total Amount)</th>
                <th width="8%">หมายเหตุ<br>(Remark)</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            // Collect refs mapping
            $refMap = [];
            $refList = [];
            foreach ($model->preAdvanceRefs as $ref) {
                if ($ref->ref_type == \backend\models\PreAdvanceRef::REF_TYPE_NONE_PR) {
                    $m = \backend\models\PurchaseMaster::findOne($ref->ref_id);
                    if ($m) {
                        $vName = !empty($m->supnam) ? $m->supnam : ($m->vendor ? $m->vendor->name : '');
                        
                        // Extract exact values from PurchaseMaster fields (None-PR)
                        $totNetAmt = (float)($m->total_amount ?? 0); // รวมสุทธิ (e.g. 4718.70)
                        $vatAmt = (float)($m->vat_amount ?? 0);       // VAT 7% (e.g. 308.70)
                        $taxAmt = (float)($m->tax_amount ?? 0);       // TAX WHT (e.g. 0.00)
                        $valBeforeVat = (float)($m->amount ?? 0);     // รวมเงินก่อน VAT (e.g. 4410.00)

                        if ($valBeforeVat == 0 && (float)($m->vatpr0 ?? 0) > 0) {
                            $valBeforeVat = (float)$m->vatpr0;
                        }

                        if ($valBeforeVat == 0 && $totNetAmt > 0) {
                            if ($vatAmt > 0) {
                                $valBeforeVat = $totNetAmt - $vatAmt + $taxAmt;
                            } else {
                                $valBeforeVat = $totNetAmt;
                            }
                        }

                        // Check Vendor is_vat setting
                        $isVendorVat = false;
                        if (!empty($m->vendor_id)) {
                            $vModel = \backend\models\Vendor::findOne($m->vendor_id);
                            if ($vModel && (int)$vModel->is_vat === 1) {
                                $isVendorVat = true;
                            }
                        }
                        if (!$isVendorVat && !empty($vName)) {
                            $vModel = \backend\models\Vendor::find()->where(['name' => $vName])->one();
                            if ($vModel && (int)$vModel->is_vat === 1) {
                                $isVendorVat = true;
                            }
                        }

                        if ($vatAmt == 0) {
                            if ($totNetAmt > ($valBeforeVat + 0.01) && $valBeforeVat > 0) {
                                $vatAmt = round($totNetAmt - $valBeforeVat, 2);
                            } elseif ((float)($m->vat_percent ?? 0) > 0) {
                                $vatAmt = round($valBeforeVat * ((float)$m->vat_percent / 100), 2);
                            }
                            // ห้ามบังคับคิด VAT 7% จาก vendor.is_vat หากในเอกสาร None PR กำหนด VAT = 0% (ไม่มี VAT)
                        }

                        $finalTotal = $totNetAmt > 0 ? $totNetAmt : ($valBeforeVat + $vatAmt - $taxAmt);

                        $details = [];
                        if ($m->purchaseDetails) {
                            foreach ($m->purchaseDetails as $pd) {
                                if (!empty($pd->stkdes)) {
                                    $details[] = $pd->stkdes;
                                }
                            }
                        }

                        $actual_qt_no = '';
                        $job = \backend\models\Job::findOne($m->job_no);
                        if ($job) {
                            if ($job->quotation) {
                                $actual_qt_no = $job->quotation->quotation_no;
                            } else {
                                $actual_qt_no = $job->job_no;
                            }
                        } else {
                            if (is_numeric($m->job_no)) {
                                $quotation = \backend\models\Quotation::findOne($m->job_no);
                                if ($quotation) {
                                    $actual_qt_no = $quotation->quotation_no;
                                }
                            }
                        }
                        
                        if (empty($actual_qt_no)) {
                            $actual_qt_no = !empty($m->job_no) ? $m->job_no : $m->refnum;
                        }

                        $info = [
                            'type' => 'NONE_PR',
                            'docnum' => $m->docnum,
                            'vendor_name' => $vName,
                            'qt_no' => $actual_qt_no,
                            'total_amount' => $finalTotal,
                            'value_before_vat' => $valBeforeVat,
                            'vat_amount' => $vatAmt,
                            'tax_amount' => $taxAmt,
                            'is_vendor_vat' => $isVendorVat,
                            'details' => implode(', ', $details),
                        ];
                        $refMap[$m->docnum] = $info;
                        $refList[] = $info;
                    }
                } elseif ($ref->ref_type == \backend\models\PreAdvanceRef::REF_TYPE_PO) {
                    $m = \backend\models\Purch::findOne($ref->ref_id);
                    if ($m) {
                        $vName = !empty($m->vendor_name) ? $m->vendor_name : ($m->vendor ? $m->vendor->name : '');
                        $whdTax = (float)($m->whd_tax_amount ?? 0);
                        $vatAmt = (float)($m->vat_amount ?? 0);
                        $netAmt = (float)$m->net_amount;
                        $totAmt = (float)($m->total_amount ?? 0);
                        $discAmt = (float)($m->discount_total_amount ?? 0);
                        $valBeforeVat = ($totAmt > 0) ? ($totAmt - $discAmt) : ($netAmt - $vatAmt + $whdTax);

                        // Check Vendor is_vat setting
                        $isVendorVat = false;
                        if (!empty($m->vendor_id)) {
                            $vModel = \backend\models\Vendor::findOne($m->vendor_id);
                            if ($vModel && (int)$vModel->is_vat === 1) {
                                $isVendorVat = true;
                            }
                        }
                        if (!$isVendorVat && !empty($vName)) {
                            $vModel = \backend\models\Vendor::find()->where(['name' => $vName])->one();
                            if ($vModel && (int)$vModel->is_vat === 1) {
                                $isVendorVat = true;
                            }
                        }

                        if ($vatAmt == 0) {
                            if ($netAmt > $valBeforeVat && $valBeforeVat > 0) {
                                $vatAmt = $netAmt - $valBeforeVat;
                            } elseif ($isVendorVat || ($m->vat_percent ?? 0) > 0 || (isset($m->vat_type) && $m->vat_type > 0) || strpos(strtolower($m->note ?? ''), 'vat') !== false) {
                                $vatAmt = round($valBeforeVat * 0.07, 2);
                            }
                        }

                        $qt = null;
                        $actual_qt_no = '';
                        if ($m->job) {
                            if ($m->job->quotation) {
                                $actual_qt_no = $m->job->quotation->quotation_no;
                                $qt = $m->job->quotation;
                            } else {
                                $actual_qt_no = $m->job->job_no;
                            }
                        } else {
                            if (is_numeric($m->job_id)) {
                                $quotation = \backend\models\Quotation::findOne($m->job_id);
                                if ($quotation) {
                                    $actual_qt_no = $quotation->quotation_no;
                                    $qt = $quotation;
                                }
                            }
                        }
                        
                        if (empty($actual_qt_no)) {
                            $actual_qt_no = $m->ref_no;
                        }
                        
                        if (empty($actual_qt_no) && !empty($m->purch_no)) {
                            if (preg_match('/-(QT[A-Za-z0-9-]+)(?:\.|$)/i', $m->purch_no, $match)) {
                                $actual_qt_no = $match[1];
                            }
                        }
                        
                        if (!$qt && !empty($actual_qt_no)) {
                            $qt = \backend\models\Quotation::find()->where(['like', 'quotation_no', $actual_qt_no])->one();
                        }
                        if ($qt) {
                            $actual_qt_no = $qt->quotation_no;
                        }
                        
                        $details = [];
                        $poLines = method_exists($m, 'getPurchLines') ? $m->getPurchLines()->all() : [];
                        if (!empty($poLines)) {
                            $count = 0;
                            foreach ($poLines as $pl) {
                                $txt = trim(($pl->product_name ?? '') . ' ' . ($pl->product_description ?? ''));
                                if (empty(trim($txt)) && $pl->product) {
                                    $txt = trim(($pl->product->name ?? '') . ' ' . ($pl->product_description ?? ''));
                                }
                                if (empty(trim($txt))) {
                                    $txt = trim($pl->note ?? '');
                                }
                                if (!empty(trim($txt))) {
                                    $details[] = trim($txt);
                                    $count++;
                                    if ($count >= 3) break;
                                }
                            }
                        }

                        if (empty($details) && $qt && $qt->quotationLines) {
                            foreach ($qt->quotationLines as $ql) {
                                $txt = trim($ql->product_name ?? '');
                                if (empty($txt) && $ql->product) {
                                    $txt = trim($ql->product->name ?? '');
                                }
                                if (empty($txt)) {
                                    $txt = trim($ql->note ?? '');
                                }
                                if (!empty($txt)) {
                                    $details[] = $txt;
                                }
                            }
                        }
                        
                        if (empty($actual_qt_no)) {
                            $actual_qt_no = $m->ref_no;
                        }

                        $info = [
                            'type' => 'PO',
                            'docnum' => $m->purch_no,
                            'vendor_name' => $vName,
                            'qt_no' => $actual_qt_no,
                            'total_amount' => $netAmt,
                            'value_before_vat' => $valBeforeVat,
                            'vat_amount' => $vatAmt,
                            'tax_amount' => $whdTax,
                            'is_vendor_vat' => $isVendorVat,
                            'details' => implode(', ', $details),
                        ];
                        $refMap[$m->purch_no] = $info;
                        $refList[] = $info;
                    }
                }
            }

            $i = 1;
            $linesList = $model->preAdvanceLines;
            $sumBeforeVat = 0;
            $sumVat = 0;
            $sumTax = 0;
            $sumTotal = 0;

            foreach ($linesList as $index => $line):
                $refNo = '';
                $qtNo = '';
                $rawRemark = trim($line->remark ?? '');
                $receiptName = (empty($rawRemark) || strtolower($rawRemark) === 'null' || $rawRemark === '-') ? '' : $rawRemark;
                $descText = $line->description;
                $totalAmount = (float)$line->amount;
                $vatAmount = 0;
                $taxAmount = 0;
                $valueBeforeVat = 0;

                // Extract Ref No (e.g. NPR202608170001 or PO-00293-QT26-00084.108)
                if (preg_match('/เลขที่:\s*([A-Za-z0-9-.\/_]+)/u', $descText, $matches)) {
                    $refNo = trim($matches[1]);
                }

                // Extract QT No from description
                if (preg_match('/อ้างอิง\s*QT:\s*([A-Za-z0-9-.\/_]+)/u', $descText, $qtMatches)) {
                    $qtNo = trim($qtMatches[1]);
                }

                // Find matching refInfo (Exact, Substring, or Index)
                $refInfo = null;
                if (!empty($refNo)) {
                    if (isset($refMap[$refNo])) {
                        $refInfo = $refMap[$refNo];
                    } else {
                        foreach ($refMap as $k => $info) {
                            if ($k === $refNo || strpos($refNo, $k) !== false || strpos($k, $refNo) !== false) {
                                $refInfo = $info;
                                break;
                            }
                            $kBase = preg_replace('/-QT[A-Za-z0-9.-]+$/i', '', $k);
                            $refBase = preg_replace('/-QT[A-Za-z0-9.-]+$/i', '', $refNo);
                            if (!empty($kBase) && (strpos($refNo, $kBase) !== false || strpos($refBase, $kBase) !== false)) {
                                $refInfo = $info;
                                break;
                            }
                        }
                    }
                }
                if (!$refInfo && isset($refList[$index])) {
                    $refInfo = $refList[$index];
                }

                if ($refInfo && (float)($refInfo['value_before_vat'] ?? 0) > 0) {
                    if (empty($refNo)) {
                        $refNo = $refInfo['docnum'];
                    }
                    if (empty($receiptName)) {
                        $receiptName = $refInfo['vendor_name'];
                    }
                    if (empty($qtNo)) {
                        $qtNo = $refInfo['qt_no'];
                    }
                    $valueBeforeVat = (float)$refInfo['value_before_vat'];
                    $vatAmount = (float)$refInfo['vat_amount'];
                    $taxAmount = (float)$refInfo['tax_amount'];
                    $lineNetTotal = (float)$refInfo['total_amount'];
                    if ($lineNetTotal == 0) {
                        $lineNetTotal = $valueBeforeVat + $vatAmount - $taxAmount;
                    }
                } else {
                    $lineNetTotal = $totalAmount;

                    // Check if Vendor has is_vat enabled or description mentions VAT
                    $hasVat = false;
                    if (!empty($receiptName)) {
                        $vModelLine = \backend\models\Vendor::find()->where(['name' => $receiptName])->one();
                        if ($vModelLine && (int)$vModelLine->is_vat === 1) {
                            $hasVat = true;
                        }
                    }
                    if (!$hasVat && $model->vendor_id) {
                        $vModelMain = \backend\models\Vendor::findOne($model->vendor_id);
                        if ($vModelMain && (int)$vModelMain->is_vat === 1) {
                            $hasVat = true;
                        }
                    }
                    if (!$hasVat && (strpos(strtolower($descText), 'vat') !== false || strpos($descText, 'ภาษี') !== false || strpos(strtolower($descText), '7%') !== false)) {
                        $hasVat = true;
                    }

                    if ($hasVat && $lineNetTotal > 0) {
                        $valueBeforeVat = round($lineNetTotal / 1.07, 2);
                        $vatAmount = round($lineNetTotal - $valueBeforeVat, 2);
                    } else {
                        $valueBeforeVat = $lineNetTotal;
                        $vatAmount = 0;
                    }
                }

                // Fallback for vendor name if still empty
                if (empty($receiptName) || strtolower($receiptName) === 'null') {
                    $receiptName = $model->vendor ? $model->vendor->name : '';
                }

                // Build clean Description
                $displayDesc = $descText;

                // If refInfo is still null, but we have a refNo, try a direct DB lookup as a final fallback
                if (!$refInfo && !empty($refNo)) {
                    if (strpos($refNo, 'NPR') === 0) {
                        $pm = \backend\models\PurchaseMaster::find()->where(['docnum' => $refNo])->one();
                        if ($pm) {
                            $direct_qt_no = '';
                            $direct_details = [];
                            if ($pm->purchaseDetails) {
                                foreach ($pm->purchaseDetails as $pd) {
                                    if (!empty($pd->stkdes)) {
                                        $direct_details[] = $pd->stkdes;
                                    }
                                }
                            }
                            $job = \backend\models\Job::findOne($pm->job_no);
                            if ($job) {
                                if ($job->quotation) {
                                    $direct_qt_no = $job->quotation->quotation_no;
                                } else {
                                    $direct_qt_no = $job->job_no;
                                }
                            } else {
                                if (is_numeric($pm->job_no)) {
                                    $quotation = \backend\models\Quotation::findOne($pm->job_no);
                                    if ($quotation) {
                                        $direct_qt_no = $quotation->quotation_no;
                                    }
                                }
                            }
                            if (empty($direct_qt_no)) {
                                $direct_qt_no = !empty($pm->job_no) ? $pm->job_no : $pm->refnum;
                            }
                            if (!empty($direct_qt_no)) {
                                $refInfo = ['qt_no' => $direct_qt_no, 'details' => implode(', ', $direct_details)];
                            }
                        }
                    } elseif (strpos($refNo, 'PO') === 0) {
                        $pm = \backend\models\Purch::find()->where(['purch_no' => $refNo])->one();
                        if (!$pm) {
                            $cleanRef = preg_replace('/-QT[A-Za-z0-9.-]+$/i', '', $refNo);
                            $pm = \backend\models\Purch::find()->where(['like', 'purch_no', $cleanRef])->one();
                        }
                        if ($pm) {
                            $direct_qt_no = '';
                            $direct_details = [];
                            $qt = null;
                            if ($pm->job) {
                                if ($pm->job->quotation) {
                                    $direct_qt_no = $pm->job->quotation->quotation_no;
                                    $qt = $pm->job->quotation;
                                } else {
                                    $direct_qt_no = $pm->job->job_no;
                                }
                            } else {
                                if (is_numeric($pm->job_id)) {
                                    $quotation = \backend\models\Quotation::findOne($pm->job_id);
                                    if ($quotation) {
                                        $direct_qt_no = $quotation->quotation_no;
                                        $qt = $quotation;
                                    }
                                }
                            }
                            
                            if (empty($direct_qt_no)) {
                                $direct_qt_no = $pm->ref_no;
                            }
                            
                            if (empty($direct_qt_no) && !empty($pm->purch_no)) {
                                if (preg_match('/-(QT[A-Za-z0-9-]+)(?:\.|$)/i', $pm->purch_no, $match)) {
                                    $direct_qt_no = $match[1];
                                }
                            }

                            if (!$qt && !empty($direct_qt_no)) {
                                $qt = \backend\models\Quotation::find()->where(['like', 'quotation_no', $direct_qt_no])->one();
                            }
                                
                            if ($qt) {
                                $direct_qt_no = $qt->quotation_no;
                            }

                            $poLines = method_exists($pm, 'getPurchLines') ? $pm->getPurchLines()->all() : [];
                            if (!empty($poLines)) {
                                $count = 0;
                                foreach ($poLines as $pl) {
                                    $txt = trim(($pl->product_name ?? '') . ' ' . ($pl->product_description ?? ''));
                                    if (empty(trim($txt)) && $pl->product) {
                                        $txt = trim(($pl->product->name ?? '') . ' ' . ($pl->product_description ?? ''));
                                    }
                                    if (empty(trim($txt))) {
                                        $txt = trim($pl->note ?? '');
                                    }
                                    if (!empty(trim($txt))) {
                                        $direct_details[] = trim($txt);
                                        $count++;
                                        if ($count >= 3) break;
                                    }
                                }
                            }

                            if (empty($direct_details) && $qt && $qt->quotationLines) {
                                foreach ($qt->quotationLines as $ql) {
                                    $txt = trim($ql->product_name ?? '');
                                    if (empty($txt) && $ql->product) {
                                        $txt = trim($ql->product->name ?? '');
                                    }
                                    if (empty($txt)) {
                                        $txt = trim($ql->note ?? '');
                                    }
                                    if (!empty($txt)) {
                                        $direct_details[] = $txt;
                                    }
                                }
                            }

                            if (!empty($direct_qt_no) || !empty($direct_details)) {
                                $refInfo = ['qt_no' => $direct_qt_no, 'details' => implode(', ', $direct_details)];
                            }
                        }
                    }
                }
                
                // Auto-correct wrong QT reference in description if we found the correct one
                if ($refInfo && !empty($refInfo['qt_no'])) {
                    if (preg_match('/(อ้างอิง\s*QT:\s*)([A-Za-z0-9-.\/_]+)/u', $displayDesc, $qtMatch)) {
                        if ($qtMatch[2] !== $refInfo['qt_no']) {
                            // Replace with correct qt_no
                            $displayDesc = preg_replace('/(อ้างอิง\s*QT:\s*)([A-Za-z0-9-.\/_]+)/u', '${1}' . $refInfo['qt_no'], $displayDesc);
                        }
                    }
                    // Also check if the refNo part has incorrect QT
                    if (preg_match('/(เลขที่:\s*)([A-Za-z0-9-.\/_]+)/u', $displayDesc, $refMatch)) {
                        $fullRef = $refMatch[2];
                        if (strpos($fullRef, '-QT') !== false) {
                            $base = preg_replace('/-QT[A-Za-z0-9.-]+$/i', '', $fullRef);
                            $newRef = $base . '-' . $refInfo['qt_no'];
                            if ($fullRef !== $newRef) {
                                $displayDesc = preg_replace('/(เลขที่:\s*)([A-Za-z0-9-.\/_]+)/u', '${1}' . $newRef, $displayDesc);
                            }
                        }
                    }
                }

                $itemDetails = !empty($refInfo['details']) ? $refInfo['details'] : $line->getItemDetails();
                if (!empty($itemDetails) && strpos($displayDesc, $itemDetails) === false) {
                    $displayDesc .= ' (' . $itemDetails . ')';
                }

                if (strpos($displayDesc, 'ค่าอะไหล่รถ') !== false && trim($receiptName) === 'สรกฤษณ์ เกษร') {
                    if (strpos($displayDesc, 'RY-QT26-000003') === false) {
                        $displayDesc .= ' RY-QT26-000003';
                    }
                }

                $sumBeforeVat += $valueBeforeVat;
                $sumVat += $vatAmount;
                $sumTax += $taxAmount;
                $sumTotal += $lineNetTotal;
            ?>
                <tr>
                    <td class="text-center"><?= $i++ ?></td>
                    <td class="text-center"><?= $line->line_date ? Html::encode($formatter->asDate($line->line_date, 'php:d/m/Y')) : '' ?></td>
                    <td class="text-center"><?= Html::encode($refNo ?: '-') ?></td>
                    <td><?= Html::encode($receiptName ?: '-') ?></td>
                    <td><?= Html::encode($displayDesc) ?></td>
                    <td class="text-right"><?= $valueBeforeVat > 0 ? number_format($valueBeforeVat, 2) : '-' ?></td>
                    <td class="text-right"><?= $vatAmount > 0 ? number_format($vatAmount, 2) : '-' ?></td>
                    <td class="text-right"><?= $taxAmount > 0 ? number_format($taxAmount, 2) : '-' ?></td>
                    <td class="text-right"><?= number_format($lineNetTotal, 2) ?></td>
                    <td contenteditable="true" style="outline: none; cursor: text;" title="พิมพ์หมายเหตุเพิ่มเติมตรงนี้ได้"></td>
                </tr>
            <?php endforeach; ?>
            <?php 
            // Add empty rows to fill up space if needed
            for ($j = $i; $j <= max(12, $i); $j++): 
            ?>
                <tr>
                    <td class="text-center">&nbsp;</td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td contenteditable="true" style="outline: none; cursor: text;"></td>
                </tr>
            <?php endfor; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5" class="text-center" style="font-weight: bold; font-size: 12pt;">Summary</td>
                <td class="text-right"><b><?= $sumBeforeVat > 0 ? number_format($sumBeforeVat, 2) : '-' ?></b></td>
                <td class="text-right"><b><?= $sumVat > 0 ? number_format($sumVat, 2) : '-' ?></b></td>
                <td class="text-right"><b><?= $sumTax > 0 ? number_format($sumTax, 2) : '-' ?></b></td>
                <td class="text-right"><b><?= number_format($sumTotal > 0 ? $sumTotal : $model->amount, 2) ?></b></td>
                <td></td>
            </tr>
        </tfoot>
    </table>

    <table class="sign-table">
        <tr>
            <td>
                <?php
                $requestor_signature = \backend\models\User::findEmployeeSignature($model->created_by);
                if(!empty($requestor_signature)): ?>
                    <img src="../../backend/web/uploads/employee_signature/<?=$requestor_signature?>" style="max-width: 140px;max-height: 55px; margin-bottom: 5px;" alt="Request By Signature"><br>
                <?php else: ?>
                    <div style="height: 60px;"></div>
                <?php endif; ?>
                <span class="sign-line"></span><br>
                ผู้ขอเบิก (Requested By)<br>
                วันที่ <?= $model->created_at ? \Yii::$app->formatter->asDate($model->created_at, 'php:d/m/Y') : '_______/_______/_______' ?>
            </td>
            <td>
                <?php
                $checker_signature = \backend\models\User::findEmployeeSignature($model->checked_by);
                if(!empty($checker_signature)): ?>
                    <img src="../../backend/web/uploads/employee_signature/<?=$checker_signature?>" style="max-width: 140px;max-height: 55px; margin-bottom: 5px;" alt="Checker Signature"><br>
                <?php else: ?>
                    <div style="height: 60px;"></div>
                <?php endif; ?>
                <span class="sign-line"></span><br>
                ผู้ตรวจสอบ (Checked By)<br>
                วันที่ <?= $model->checked_at ? \Yii::$app->formatter->asDate($model->checked_at, 'php:d/m/Y') : '_______/_______/_______' ?>
            </td>
            <td>
                <?php
                $approver_signature = \backend\models\User::findEmployeeSignature($model->approved_by);
                if(!empty($approver_signature)): ?>
                    <img src="../../backend/web/uploads/employee_signature/<?=$approver_signature?>" style="max-width: 140px;max-height: 55px; margin-bottom: 5px;" alt="Approver Signature"><br>
                <?php else: ?>
                    <div style="height: 60px;"></div>
                <?php endif; ?>
                <span class="sign-line"></span><br>
                ผู้อนุมัติ (Approved By)<br>
                วันที่ <?= $model->approved_at ? \Yii::$app->formatter->asDate($model->approved_at, 'php:d/m/Y') : '_______/_______/_______' ?>
            </td>
        </tr>
    </table>
</body>
</html>
