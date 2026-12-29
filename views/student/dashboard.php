<?php include __DIR__ . '/../templates/header.php'; ?>

<div class="container" style="max-width: 1100px; margin: 30px auto; font-family: Arial, sans-serif;">
    
    <!-- Status Alerts / Notifications (if any) -->
    <div style="margin-bottom: 25px;">
        <div style="background: #e8f5e9; border-left: 5px solid #2e7d32; padding: 12px 15px; margin-bottom: 10px; border-radius: 4px; color: #1b5e20; font-weight: bold;">
            Room Allocation Request (#4) — APPROVED ("very bad")
        </div>
        <div style="background: #e8f5e9; border-left: 5px solid #2e7d32; padding: 12px 15px; margin-bottom: 10px; border-radius: 4px; color: #1b5e20; font-weight: bold;">
            Room Change Request (#2) — APPROVED ("my roommate is bad")
        </div>
        <div style="background: #ffebee; border-left: 5px solid #c62828; padding: 12px 15px; margin-bottom: 10px; border-radius: 4px; color: #b71c1c; font-weight: bold;">
            Room Change Request (#1) — REJECTED ("i dont like my room")
        </div>
    </div>

    <!-- Dashboard Grid Cards -->
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 25px;">
        
        <!-- Left Column -->
        <div style="display: flex; flex-direction: column; gap: 25px;">
            
            <!-- Room & Living Card -->
            <div style="background: #fff; padding: 25px; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); border: 1px solid #e0e0e0;">
                <h3 style="margin-top: 0; margin-bottom: 20px; color: #333; font-size: 18px; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px;">Room & Living</h3>
                <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; text-align: center;">
                    <a href="index.php?action=room_request" style="text-decoration: none; color: inherit;">
                        <div style="cursor: pointer; padding: 10px; transition: transform 0.2s;">
                            <div style="font-size: 28px; margin-bottom: 8px;">🛏️</div>
                            <span style="font-size: 13px; font-weight: bold; color: #444;">Room Preferences & Allocation</span>
                        </div>
                    </a>
                    <a href="index.php?action=roommate_finder" style="text-decoration: none; color: inherit;">
                        <div style="cursor: pointer; padding: 10px; transition: transform 0.2s;">
                            <div style="font-size: 28px; margin-bottom: 8px;">👥</div>
                            <span style="font-size: 13px; font-weight: bold; color: #444;">Roommate Finder</span>
                        </div>
                    </a>
                    <a href="#" style="text-decoration: none; color: inherit;">
                        <div style="cursor: pointer; padding: 10px;">
                            <div style="font-size: 28px; margin-bottom: 8px;">🔄</div>
                            <span style="font-size: 13px; font-weight: bold; color: #444;">Room Swap</span>
                        </div>
                    </a>
                    <!-- CORRECTED ROUTER LINK TO LAUNDRY BOOKING -->
                    <a href="index.php?action=laundry" style="text-decoration: none; color: inherit;">
                        <div style="cursor: pointer; padding: 10px; background: #f8f9fa; border-radius: 8px; border: 1px dashed #007bff;">
                            <div style="font-size: 28px; margin-bottom: 8px;">👕</div>
                            <span style="font-size: 13px; font-weight: bold; color: #007bff;">Laundry Booking</span>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Billing & Mess Cards Row -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 25px;">
                <!-- Billing & Clearance -->
                <div style="background: #fff; padding: 25px; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); border: 1px solid #e0e0e0;">
                    <h3 style="margin-top: 0; margin-bottom: 20px; color: #333; font-size: 18px; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px;">Billing & Clearance</h3>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; text-align: center;">
                        <a href="index.php?action=billing" style="text-decoration: none; color: inherit;">
                            <div style="cursor: pointer; padding: 10px;">
                                <div style="font-size: 28px; margin-bottom: 8px;">💳</div>
                                <span style="font-size: 13px; font-weight: bold; color: #444;">My Bills & Payments</span>
                            </div>
                        </a>
                        <div style="cursor: pointer; padding: 10px;">
                            <div style="font-size: 28px; margin-bottom: 8px;">🚪</div>
                            <span style="font-size: 13px; font-weight: bold; color: #444;">Hostel Checkout</span>
                        </div>
                    </div>
                </div>

                <!-- Mess & Dining -->
                <div style="background: #fff; padding: 25px; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); border: 1px solid #e0e0e0;">
                    <h3 style="margin-top: 0; margin-bottom: 20px; color: #333; font-size: 18px; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px;">Mess & Dining</h3>
                    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; text-align: center;">
                        <a href="index.php?action=weekly_menu" style="text-decoration: none; color: inherit;">
                            <div style="cursor: pointer; padding: 10px;">
                                <div style="font-size: 28px; margin-bottom: 8px;">🍽️</div>
                                <span style="font-size