<aside class="main-sidebar sidebar-light-green elevation-4">
    <!-- Brand Logo -->
    <a href="index.php?r=site/index" class="brand-link" style="text-align: center;">
<!--        <img src="--><?php //echo Yii::$app->request->baseUrl; ?><!--/uploads/logo/ab_logo.jpg" alt="mmc" class="brand-image">-->
        <img src="<?php echo Yii::$app->request->baseUrl; ?>/uploads/logo/mco_logo.png" alt="mco" width="50%">
<!--                <span style="margin-left: 20px; " class="brand-text font-weight-light">MCO GROUP</span>-->
    </a>

    <!-- Sidebar -->
    <div class="sidebar">
<!--        --><?php //if (!isset($_SESSION['driver_login'])): ?>
        <!-- Sidebar Menu -->
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu"
                data-accordion="false">
                <!-- Add icons to the links using the .nav-icon class
                     with font-awesome or any other icon font library -->
                <?php if(\Yii::$app->user->can('site/index')):?>
                <li class="nav-item">
                    <a href="index.php?r=search/index" class="nav-link search">
                        <i class="nav-icon fas fa-tachometer-alt"></i>
                        <p>
                            ภาพรวมระบบ
                            <!--                                <i class="right fas fa-angle-left"></i>-->
                        </p>
                    </a>
                </li>
                <?php endif;?>

                <?php
                $pendingRecallCount = \backend\controllers\RecallController::getPendingRecallCount();
                $canSeeRecall = \backend\models\User::isUserAdmin() || \Yii::$app->user->can('purch/approve') || \Yii::$app->user->can('pre_advance_approver') || \Yii::$app->user->can('approver') || \Yii::$app->user->can('recall/index');
                ?>
                <?php if ($canSeeRecall): ?>
                <li class="nav-item">
                    <a href="index.php?r=recall/index" class="nav-link recall <?= Yii::$app->controller->id == 'recall' ? 'active' : '' ?>">
                        <i class="nav-icon fas fa-undo-alt text-warning"></i>
                        <p>
                            คำร้องขอ Recall
                            <?php if ($pendingRecallCount > 0): ?>
                                <span class="badge badge-warning right font-weight-bold" style="color: #212529; background-color: #ffc107;"><?= $pendingRecallCount ?></span>
                            <?php endif; ?>
                        </p>
                    </a>
                </li>
                <?php endif; ?>

                <?php if(\Yii::$app->user->can('paymentterm/index') || \Yii::$app->user->can('paymentmethod/index') || \Yii::$app->user->can('employee/index') || \Yii::$app->user->can('bankaccount/index') || \Yii::$app->user->can('chart-of-account/index')):?>
                <li class="nav-item has-treeview has-sub">
                    <a href="#" class="nav-link">
                        <i class="nav-icon fas fa-cogs"></i>
                        <p>
                            ตั้งค่าทั่วไป
                            <i class="fas fa-angle-left right"></i>
                        </p>
                    </a>
                    <ul class="nav nav-treeview">
                        <?php if (\Yii::$app->user->can('paymentterm/index')): ?>
                        <li class="nav-item">
                            <a href="index.php?r=paymentterm/index" class="nav-link paymentterm">
                                <i class="far fa-circlez nav-icon"></i>
                                <p>เงื่อนไขการชําระ</p>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if (\Yii::$app->user->can('paymentmethod/index')): ?>
                            <li class="nav-item">
                                <a href="index.php?r=paymentmethod/index" class="nav-link paymentmethod">
                                    <i class="far fa-circlez nav-icon"></i>
                                    <p>วิธีการชําระเงิน</p>
                                </a>
                            </li>
                        <?php endif; ?>
                        <?php if (\Yii::$app->user->can('bankaccount/index')): ?>
                            <li class="nav-item">
                                <a href="index.php?r=bank-account/index" class="nav-link bank-account">
                                    <i class="far fa-circlez nav-icon"></i>
                                    <p>บัญชีธนาคาร</p>
                                </a>
                            </li>
                        <?php endif; ?>
                        <li class="nav-item">
                            <a href="index.php?r=account-category/index" class="nav-link account-category">
                                <i class="far fa-circlez nav-icon"></i>
                                <p>หมวดบัญชี</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="index.php?r=chart-of-account/index" class="nav-link chart-of-account">
                                <i class="far fa-circlez nav-icon"></i>
                                <p>ผังบัญชี</p>
                            </a>
                        </li>
                        <?php //if (\Yii::$app->user->can('currency/index')): ?>
                            <li class="nav-item">
                                <a href="index.php?r=currency/index" class="nav-link currency">
                                    <i class="far fa-circlez nav-icon"></i>
                                    <p>สกุลเงิน</p>
                                </a>
                            </li>
                        <?php //endif; ?>
                        <li class="nav-item">
                            <a href="index.php?r=payment-extra-option/index" class="nav-link payment-extra-option">
                                <i class="far fa-circlez nav-icon"></i>
                                <p>หัวข้อรับเงินอื่นๆ</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="index.php?r=vehicle-usage/vehicles" class="nav-link">
                                <i class="far fa-circlez nav-icon"></i>
                                <p>ข้อมูลรถยนต์</p>
                            </a>
                        </li>
                    </ul>
                </li>
                <?php endif;?>
                <?php
                $_vuCtrl = Yii::$app->controller->id;
                $_vuAct = Yii::$app->controller->action->id;
                $_isVuGroup = in_array($_vuCtrl, ['vehicle-usage', 'vehicle-maintenance'], true);
                ?>
                <li class="nav-item has-treeview has-sub <?= $_isVuGroup ? 'menu-open' : '' ?>">
                    <a href="#" class="nav-link <?= $_isVuGroup ? 'active' : '' ?>">
                        <i class="nav-icon fas fa-car"></i>
                        <p>
                            การใช้รถยนต์ประจำวัน
                            <i class="fas fa-angle-left right"></i>
                        </p>
                    </a>
                    <ul class="nav nav-treeview">
                        <li class="nav-item">
                            <a href="index.php?r=vehicle-usage/portal" class="nav-link <?= ($_vuCtrl === 'vehicle-usage' && $_vuAct === 'portal') ? 'active' : '' ?>">
                                <i class="far fa-circlez nav-icon"></i>
                                <p>บันทึกใช้รถ (Mobile Portal)</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="index.php?r=vehicle-usage/history" class="nav-link <?= ($_vuCtrl === 'vehicle-usage' && $_vuAct === 'history') ? 'active' : '' ?>">
                                <i class="far fa-circlez nav-icon"></i>
                                <p>ประวัติ / สรุปการใช้รถ</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="index.php?r=vehicle-usage/report" class="nav-link <?= ($_vuCtrl === 'vehicle-usage' && $_vuAct === 'report') ? 'active' : '' ?>">
                                <i class="far fa-circlez nav-icon"></i>
                                <p>รายงานสรุปการใช้รถ</p>
                            </a>
                        </li>
                        <?php
                        $_rateUserRec = !Yii::$app->user->isGuest ? \backend\models\User::findOne(Yii::$app->user->id) : null;
                        if (\backend\models\User::isUserAdmin() || ($_rateUserRec && (int)$_rateUserRec->user_group_id === 1)):
                        ?>
                        <li class="nav-item">
                            <a href="index.php?r=vehicle-usage/rates" class="nav-link <?= ($_vuCtrl === 'vehicle-usage' && $_vuAct === 'rates') ? 'active' : '' ?>">
                                <i class="far fa-circlez nav-icon"></i>
                                <p>Rate จ่ายพนักงาน/วัน</p>
                            </a>
                        </li>
                        <?php endif; ?>
                        <li class="nav-item">
                            <a href="index.php?r=vehicle-usage/vehicles" class="nav-link <?= ($_vuCtrl === 'vehicle-usage' && $_vuAct === 'vehicles') ? 'active' : '' ?>">
                                <i class="far fa-circlez nav-icon"></i>
                                <p>ข้อมูลรถยนต์</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="index.php?r=vehicle-maintenance/dashboard" class="nav-link <?= ($_vuCtrl === 'vehicle-maintenance' && $_vuAct === 'dashboard') ? 'active' : '' ?>">
                                <i class="far fa-circlez nav-icon"></i>
                                <p>จัดการแจ้งซ่อมรถ (Dashboard)</p>
                            </a>
                        </li>
                    </ul>
                </li>
                <?php if(\Yii::$app->user->can('department/index') || \Yii::$app->user->can('position/index') || \Yii::$app->user->can('employee/index')):?>
                    <li class="nav-item has-treeview has-sub">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-users-cog"></i>
                            <p>
                                พนักงาน
                                <i class="fas fa-angle-left right"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <?php if (\Yii::$app->user->can('department/index')): ?>
                                <li class="nav-item">
                                    <a href="index.php?r=department/index" class="nav-link department">
                                        <i class="far fa-circlez nav-icon"></i>
                                        <p>แผนก</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (\Yii::$app->user->can('position/index')): ?>
                                <li class="nav-item">
                                    <a href="index.php?r=position/index" class="nav-link position">
                                        <i class="far fa-circlez nav-icon"></i>
                                        <p>ตำแหน่ง</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (\Yii::$app->user->can('employee/index')): ?>
                                <li class="nav-item">
                                    <a href="index.php?r=employee/index" class="nav-link employee">
                                        <i class="far fa-circlez nav-icon"></i>
                                        <p>พนักงาน</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </li>
                <?php endif;?>

                <?php if(\Yii::$app->user->can('productgroup/index')||\Yii::$app->user->can('product/index')||\Yii::$app->user->can('warehouse/index')||\Yii::$app->user->can('product/index')||\Yii::$app->user->can('stocksum/index')||\Yii::$app->user->can('stocktrans/index')):?>

                <li class="nav-item has-treeview has-sub">
                    <a href="#" class="nav-link">
                        <i class="nav-icon fas fa-cubes"></i>
                        <p>
                            จัดการสต๊อกสินค้า
                            <i class="fas fa-angle-left right"></i>
                        </p>
                    </a>
                    <ul class="nav nav-treeview">
                        <?php if (\Yii::$app->user->can('productgroup/index')): ?>
                        <li class="nav-item">
                            <a href="index.php?r=productgroup/index" class="nav-link productgroup">
                                <i class="far fa-circlez nav-icon"></i>
                                <p>กลุ่มสินค้า</p>
                            </a>
                        </li>
                        <?php endif; ?>

                        <?php if (\Yii::$app->user->can('product/index')): ?>
                            <li class="nav-item">
                                <a href="index.php?r=unit" class="nav-link unit">
                                    <i class="far fa-circlez nav-icon"></i>
                                    <p>หน่วยนับ</p>
                                </a>
                            </li>
                        <?php endif; ?>
                        <?php if (\Yii::$app->user->can('productbrand/index')): ?>
                            <li class="nav-item">
                                <a href="index.php?r=productbrand" class="nav-link productbrand">
                                    <i class="far fa-circlez nav-icon"></i>
                                    <p>ยี่ห้อสินค้า</p>
                                </a>
                            </li>
                        <?php endif; ?>
                        <?php if (\Yii::$app->user->can('product/index')): ?>
                            <li class="nav-item">
                                <a href="index.php?r=product" class="nav-link product">
                                    <i class="far fa-circlez nav-icon"></i>
                                    <p>สินค้า</p>
                                </a>
                            </li>
                        <?php endif; ?>
                        <?php if (\Yii::$app->user->can('warehouse/index')): ?>
                        <li class="nav-item">
                            <a href="index.php?r=warehouse" class="nav-link warehouse">
                                <i class="far fa-circlez nav-icon"></i>
                                <p>คลังสินค้า</p>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if (\Yii::$app->user->can('stocksum/index')): ?>
                        <li class="nav-item">
                            <a href="index.php?r=stocksum" class="nav-link stocksum">
                                <i class="far fa-circlez nav-icon"></i>
                                <p>
                                    สินค้าคงเหลือ
                                    <!--                                <span class="right badge badge-danger">New</span>-->
                                </p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="index.php?r=stocksum/stock-report" class="nav-link stock-report">
                                <i class="far fa-circlez nav-icon"></i>
                                <p>
                                    รายงานสินค้าคงเหลือ
                                </p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="index.php?r=stocksum/borrow-return-report" class="nav-link borrow-return-report">
                                <i class="far fa-circlez nav-icon"></i>
                                <p>
                                    รายงานเบิก-คืนสินค้า
                                </p>
                            </a>
                        </li>
                        <?php endif;?>
                        <li class="nav-item">
                            <a href="index.php?r=inventory-report/stock-card" class="nav-link inventory-report">
                                <i class="far fa-circlez nav-icon"></i>
                                <p>รายงานสต็อกการ์ด</p>
                            </a>
                        </li>
                        <?php if (\Yii::$app->user->can('journaltrans/index')): ?>
                            <li class="nav-item">
                                <a href="index.php?r=journaltrans/index" class="nav-link journaltrans">
                                    <i class="far fa-circlez nav-icon"></i>
                                    <p>บันทึกรายการต่างๆ</p>
                                </a>
                            </li>
                        <?php endif; ?>
                        <?php if (\Yii::$app->user->can('stocktrans/index')): ?>
                            <li class="nav-item">
                                <a href="index.php?r=stocktrans" class="nav-link stocktrans">
                                    <i class="far fa-circlez nav-icon"></i>
                                    <p>
                                        ประวัติทำรายการ
                                        <!--                                <span class="right badge badge-danger">New</span>-->
                                    </p>
                                </a>
                            </li>
                        <?php endif;?>
                    </ul>
                </li>
                <?php endif;?>
                <?php if(\Yii::$app->user->can('pettycashvoucher/index')):?>
                    <li class="nav-item has-treeview has-sub">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-wallet"></i>
                            <p>
                                เงินสดย่อย
                                <i class="fas fa-angle-left right"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <?php if (\Yii::$app->user->can('pettycashvoucher/index')): ?>
                                <li class="nav-item">
                                    <a href="index.php?r=petty-cash-voucher/index" class="nav-link petty-cash-voucher">
                                        <i class="far fa-circlez nav-icon"></i>
                                        <p>บันทึกเงินสดย่อย</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php //if (\Yii::$app->user->can('pettycashadvance/index')): ?>
                                <li class="nav-item">
                                    <a href="index.php?r=petty-cash-advance/index" class="nav-link petty-cash-advance">
                                        <i class="far fa-circlez nav-icon"></i>
                                        <p>เบิกเงินทดแทน</p>
                                    </a>
                                </li>
                            <?php //endif; ?>
                            <?php //if (\Yii::$app->user->can('pettycashadvance/index')): ?>
                                <li class="nav-item">
                                    <a href="index.php?r=petty-cash-report/index" class="nav-link petty-cash-report">
                                        <i class="far fa-circlez nav-icon"></i>
                                        <p>รายงานเงินสดย่อย</p>
                                    </a>
                                </li>
                            <?php //endif; ?>
                            <?php //if (\Yii::$app->user->can('pettycashsetting/index')): ?>
                                <li class="nav-item">
                                    <a href="index.php?r=petty-cash-setting/index" class="nav-link petty-cash-setting">
                                        <i class="fas fa-cog nav-icon"></i>
                                        <p>ตั้งค่าวงเงินสดย่อย</p>
                                    </a>
                                </li>
                            <?php //endif; ?>
                        </ul>
                    </li>
                <?php endif;?>
                <?php if(\Yii::$app->user->can('invoice/index')):?>
                    <li class="nav-item has-treeview has-sub">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-file-invoice"></i>
                            <p>
                                เอกสารวางบิล/ใบเสร็จ
                                <i class="fas fa-angle-left right"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">

                            <?php if (\Yii::$app->user->can('invoice/index')): ?>
                                <li class="nav-item">
                                    <a href="index.php?r=invoice/index" class="nav-link invoice">
                                        <i class="far fa-circlez nav-icon"></i>
                                        <p>ใบแจ้งหนี้และอื่นๆ</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="index.php?r=invoice/debtor-report" class="nav-link debtor-report">
                                        <i class="far fa-circlez nav-icon"></i>
                                        <p>รายงานสถานะลูกหนี้</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php //if (\Yii::$app->user->can('billing-invoice/index')): ?>
                                <!-- <li class="nav-item">
                                    <a href="index.php?r=billing-invoice/index" class="nav-link billing-invoice">
                                        <i class="far fa-circlez nav-icon"></i>
                                        <p>วางบิล</p>
                                    </a>
                                </li> -->
                            <?php //endif; ?>
                            <?php //if (\Yii::$app->user->can('invoice/index')): ?>
                                <li class="nav-item">
                                    <a href="index.php?r=debit-note/index" class="nav-link debit-note">
                                        <i class="far fa-circlez nav-icon"></i>
                                        <p>เพิ่มหนี้</p>
                                    </a>
                                </li>
                            <?php //endif; ?>
                            <?php //if (\Yii::$app->user->can('invoice/index')): ?>
                                <li class="nav-item">
                                    <a href="index.php?r=credit-note/index" class="nav-link credit-note">
                                        <i class="far fa-circlez nav-icon"></i>
                                        <p>ลดหนี้</p>
                                    </a>
                                </li>
                            <?php //endif; ?>
                        </ul>
                    </li>
                <?php endif;?>
                <?php if(\Yii::$app->user->can('purch/index')):?>
                    <li class="nav-item has-treeview has-sub">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-shopping-cart"></i>
                            <p>
                                รายการสั่งซื้อ
                                <i class="fas fa-angle-left right"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <?php if (\Yii::$app->user->can('purchreq/index')): ?>
                                <li class="nav-item">
                                    <a href="index.php?r=vendor/index" class="nav-link vendor">
                                        <i class="far fa-circlez nav-icon"></i>
                                        <p>ผู้ขาย</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (\Yii::$app->user->can('purchreq/index')): ?>
                                <li class="nav-item">
                                    <a href="index.php?r=purchreq/index" class="nav-link purchreq">
                                        <i class="far fa-circlez nav-icon"></i>
                                        <p>ใบขอซื้อ</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (\Yii::$app->user->can('purch/index')): ?>
                                <li class="nav-item">
                                    <a href="index.php?r=purch/index" class="nav-link purch">
                                        <i class="far fa-circlez nav-icon"></i>
                                        <p>ใบสั่งซื้อ</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (\Yii::$app->user->can('purch/index')): ?>
                                <li class="nav-item">
                                    <a href="index.php?r=purch/report-vendor-summary" class="nav-link report-vendor-summary">
                                        <i class="far fa-circlez nav-icon"></i>
                                        <p>สรุปยอดสั่งซื้อ Vendor</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (\Yii::$app->user->can('purch/index')): ?>
                                <li class="nav-item">
                                    <a href="index.php?r=purchasemaster" class="nav-link purchasemaster">
                                        <i class="far fa-circlez nav-icon"></i>
                                        <p>บันทึกข้อมูลซื้อ(None PR)</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (\Yii::$app->user->can('purch/index')): ?>
                                <!-- <li class="nav-item">
                                    <a href="index.php?r=purch-payment" class="nav-link purch-payment">
                                        <i class="far fa-circlez nav-icon"></i>
                                        <p>โอนเงินคำสั่งซื้อ</p>
                                    </a>
                                </li> -->
                            <?php endif; ?>

                              <li class="nav-item">
                            <a href="index.php?r=check-duplicate/index" class="nav-link check-duplicate">
                                <i class="far fa-circlez nav-icon"></i>
                                <p>Check Duplicate</p>
                            </a>
                        </li>
<!--                            --><?php //if (\Yii::$app->user->can('stocktrans/index')): ?>
<!--                                <li class="nav-item">-->
<!--                                    <a href="index.php?r=stocktrans" class="nav-link stocktrans">-->
<!--                                        <i class="far fa-circlez nav-icon"></i>-->
<!--                                        <p>-->
<!--                                            ประวัติทำรายการ-->
<!--                                          -->
<!--                                        </p>-->
<!--                                    </a>-->
<!--                                </li>-->
<!--                            --><?php //endif;?>
                        </ul>
                    </li>
                <?php endif;?>
                <?php if(\Yii::$app->user->can('purch/index')):?>
                    <li class="nav-item has-treeview has-sub">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-file-invoice-dollar"></i>
                            <p>
                                A&F Dept
                                <i class="fas fa-angle-left right"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="index.php?r=accounting-dashboard/index" class="nav-link accounting-dashboard">
                                    <i class="far fa-circlez nav-icon text-info"></i>
                                    <p>Dashboard บัญชี</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="index.php?r=account-payable/worklist" class="nav-link account-payable">
                                    <i class="far fa-circlez nav-icon text-danger"></i>
                                    <p>รายการรอตั้งหนี้ (AP)</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="index.php?r=pre-advance/index" class="nav-link pre-advance">
                                    <i class="far fa-circlez nav-icon"></i>
                                    <p>Payment Advance</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="index.php?r=paymentvoucher/index" class="nav-link paymentvoucher">
                                    <i class="far fa-circlez nav-icon"></i>
                                    <p>Payment Voucher</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="index.php?r=wht/index" class="nav-link wht">
                                    <i class="far fa-circlez nav-icon"></i>
                                    <p>จัดการหัก ณ ที่จ่าย (WHT)</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="index.php?r=purchasetaxreport/index" class="nav-link purchasetaxreport">
                                    <i class="far fa-circlez nav-icon"></i>
                                    <p>รายงานภาษีซื้อ</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                <?php endif;?>
                <?php if(\Yii::$app->user->can('quotation/index')):?>
                    <li class="nav-item has-treeview has-sub">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-list-alt"></i>
                            <p>
                                รายการเสนอราคา
                                <i class="fas fa-angle-left right"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <?php if (\Yii::$app->user->can('customer/index')): ?>
                                <li class="nav-item">
                                    <a href="index.php?r=customer/index" class="nav-link customer">
                                        <i class="far fa-circlez nav-icon"></i>
                                        <p>ลูกค้า</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (\Yii::$app->user->can('quotation/index')): ?>
                                <li class="nav-item">
                                    <a href="index.php?r=quotation/index" class="nav-link quotation">
                                        <i class="far fa-circlez nav-icon"></i>
                                        <p>ใบเสนอราคา</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (\Yii::$app->user->can('job/index')): ?>
                                <li class="nav-item">
                                    <a href="index.php?r=job/index" class="nav-link job">
                                        <i class="far fa-circlez nav-icon"></i>
                                        <p>ใบงาน</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="index.php?r=delivery-note/index" class="nav-link delivery-note">
                                        <i class="far fa-circlez nav-icon"></i>
                                        <p>ใบตรวจรับงาน</p>
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php //if (\Yii::$app->user->can('job/index')): ?>
                                <li class="nav-item">
                                    <a href="index.php?r=vehicle-expense/list" class="nav-link vehicle-expense">
                                        <i class="far fa-circlez nav-icon"></i>
                                        <p>ค่าใช้จ่ายรถ</p>
                                    </a>
                                </li>
                            <?php //endif; ?>

                        </ul>
                    </li>
                <?php endif;?>
                <?php
                $currentUser = !Yii::$app->user->isGuest ? Yii::$app->user->identity : null;
                $isMcoAdmin = ($currentUser && $currentUser->username === 'mcoadmin');
                $sessionCompName = Yii::$app->session->get('company_name', '');
                $isAricatCompany = (!empty($sessionCompName) && stripos($sessionCompName, 'ARICAT') !== false);
                $showAricatMenu = ($isMcoAdmin || $isAricatCompany) && \Yii::$app->user->can('journaltransaricat/index');
                ?>
                <?php if ($showAricatMenu): ?>
                    <li class="nav-item has-treeview has-sub">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-archive"></i>
                            <p>
                                Aricat Thai
                                <i class="fas fa-angle-left right"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <?php //if (\Yii::$app->user->can('purchreq/index')): ?>
                                <li class="nav-item">
                                    <a href="index.php?r=agency/index" class="nav-link agency">
                                        <i class="far fa-circlez nav-icon"></i>
                                        <p>หน่วยงาน</p>
                                    </a>
                                </li>
                            <?php //endif; ?>
                            <?php //if (\Yii::$app->user->can('purchreq/index')): ?>
                                <li class="nav-item">
                                    <a href="index.php?r=employer/index" class="nav-link employer">
                                        <i class="far fa-circlez nav-icon"></i>
                                        <p>นายจ้าง</p>
                                    </a>
                                </li>
                            <?php //endif; ?>
                            <?php //if (\Yii::$app->user->can('purch/index')): ?>
                            <li class="nav-item">
                                <a href="index.php?r=worker/index" class="nav-link worker">
                                    <i class="far fa-circlez nav-icon"></i>
                                    <p>ลูกจ้าง</p>
                                </a>
                            </li>
                            <?php //endif; ?>
                            <?php //if (\Yii::$app->user->can('purch/index')): ?>
                            <li class="nav-item">
                                <a href="index.php?r=journaltransaricat/index" class="nav-link journaltransaricat">
                                    <i class="far fa-circlez nav-icon"></i>
                                    <p>บันทึกรายการ Aricat</p>
                                </a>
                            </li>
                            <?php //endif; ?>
                        </ul>
                    </li>
                <?php endif;?>
                <?php if (!Yii::$app->user->isGuest && \backend\models\User::canAccessExecutiveDashboard()): ?>
                    <li class="nav-item">
                        <a href="index.php?r=executive-dashboard/index" class="nav-link executive-dashboard text-warning font-weight-bold">
                            <i class="nav-icon fas fa-chart-line text-warning"></i>
                            <p>
                                Executive Dashboard
                                <span class="right badge badge-danger">ผู้บริหาร</span>
                            </p>
                        </a>
                    </li>
                <?php endif; ?>
                <?php //if(\Yii::$app->user->can('salereport/crosstab')):?>
                    <li class="nav-item has-treeview has-sub">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-chart-pie text-info"></i>
                            <p>
                                Report Portal
                                <i class="fas fa-angle-left right"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="index.php?r=report-portal/index" class="nav-link report-portal">
                                    <i class="fas fa-chart-line nav-icon text-primary"></i>
                                    <p>ศูนย์รวมรายงาน (Portal Hub)</p>
                                </a>
                            </li>
                            <?php if (\Yii::$app->user->can('job/index')): ?>
                                <li class="nav-item">
                                    <a href="index.php?r=job-report/index" class="nav-link job-report">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>สถานะใบงานรวม</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="index.php?r=driver-wage-report/index" class="nav-link driver-wage-report">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>ค่าเที่ยว/ค่าแรงพนักงานขับรถ</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </li>
                <?php //endif;?>
                <li class="nav-item">
                    <a href="index.php?r=ocr/index" class="nav-link ocr">
                        <i class="nav-icon fas fa-scan"></i>
                        <p>
                            สแกนเอกสารใหม่
                        </p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="index.php?r=temp-invoice/index" class="nav-link temp-invoice">
                        <i class="nav-icon fas fa-list"></i>
                        <p>
                            รายการสแกน OCR
                        </p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="index.php?r=ocr-pattern/index" class="nav-link ocr-pattern">
                        <i class="nav-icon fas fa-microchip"></i>
                        <p>
                            จัดการ OCR Pattern
                        </p>
                    </a>
                </li>
                <?php // if (isset($_SESSION['user_group_id'])): ?>
                <?php //if ($_SESSION['user_group_id'] == 1): ?>
                <?php  if (\backend\models\User::findName(\Yii::$app->user->id) == 'mcoadmin' || \backend\models\User::findName(\Yii::$app->user->id) == 'sorakrit'): ?>
                    <li class="nav-item has-treeview has-sub">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-user"></i>
                            <p>
                                ผู้ใช้งาน
                                <i class="fas fa-angle-left right"></i>
                                <!--                                <span class="badge badge-info right">6</span>-->
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <?php //if (\Yii::$app->user->can('usergroup/index')): ?>
                                <li class="nav-item">
                                    <a href="index.php?r=usergroup" class="nav-link usergroup">
                                        <i class="far fa-circlez nav-icon"></i>
                                        <p>กลุ่มผู้ใช้งาน</p>
                                    </a>
                                </li>
                            <?php //endif; ?>
                            <?php //if (\Yii::$app->user->can('user/index')): ?>
                                <li class="nav-item">
                                    <a href="index.php?r=user" class="nav-link user">
                                        <i class="far fa-circlez nav-icon"></i>
                                        <p>ผู้ใช้งาน</p>
                                    </a>
                                </li>
                            <?php //endif;?>

                            <li class="nav-item">
                                <a href="index.php?r=userpermission" class="nav-link userpermission">
                                    <i class="far fa-circlez nav-icon"></i>
                                    <p>กำหนดสิทธิ์รายบริษัท (Matrix)</p>
                                </a>
                            </li>
                            <?php //if (\Yii::$app->user->can('authitem/index')): ?>
                            <li class="nav-item">
                                <a href="index.php?r=authitem" class="nav-link authitem">
                                    <i class="far fa-circlez nav-icon"></i>
                                    <p>สิทธิ์การใช้งาน (RBAC)</p>
                                </a>
                            </li>
                            <?php //endif;?>
                            <?php //if (\Yii::$app->user->can('authitem/index')): ?>
                            <li class="nav-item">
                                <a href="index.php?r=action-log" class="nav-link action-log">
                                    <i class="far fa-circlez nav-icon"></i>
                                    <p>Action Log</p>
                                </a>
                            </li>
                            <?php //endif;?>

                        </ul>
                    </li>
                    <li class="nav-item has-treeview has-sub">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-database"></i>
                            <p>
                                สำรองข้อมูล
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="index.php?r=dbbackup/backuplist" class="nav-link dbbackup">
                                    <i class="far fa-file-archive nav-icon"></i>
                                    <p>สำรองข้อมูล</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="index.php?r=dbrestore/restorepage" class="nav-link dbrestore">
                                    <i class="fa fa-upload nav-icon"></i>
                                    <p>กู้คืนข้อมูล</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                <?php  endif;?>
                <?php //endif; ?>
                <?php //endif; ?>
            </ul>
        </nav>
        <!-- /.sidebar-menu -->

<!--        --><?php //endif; ?>

    </div>
    <!-- /.sidebar -->
</aside>

