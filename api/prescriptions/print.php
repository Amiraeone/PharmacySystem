<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo 'Method Not Allowed';
    exit;
}

requireAuth();

$prescriptionId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($prescriptionId <= 0) {
    http_response_code(400);
    echo 'شناسه نسخه نامعتبر است';
    exit;
}

try {
    $database = new Database();
    $conn = $database->connect();

    $stmt = $conn->prepare("
        SELECT
            p.id,
            p.prescription_number,
            p.patient_name,
            p.prescription_date,
            p.total_amount,
            p.created_at,
            u.full_name AS technician_name
        FROM prescriptions p
        JOIN users u ON p.technician_id = u.id
        WHERE p.id = ?
        LIMIT 1
    ");
    $stmt->execute([$prescriptionId]);
    $prescription = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$prescription) {
        http_response_code(404);
        echo 'نسخه پیدا نشد';
        exit;
    }

    $itemsStmt = $conn->prepare("
        SELECT
            pi.quantity,
            pi.unit_price,
            pi.subtotal,
            m.name,
            m.name_fa,
            m.generic_name
        FROM prescription_items pi
        JOIN medicines m ON pi.medicine_id = m.id
        WHERE pi.prescription_id = ?
        ORDER BY pi.id ASC
    ");
    $itemsStmt->execute([$prescriptionId]);
    $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: text/html; charset=UTF-8');

    ?>
    <!DOCTYPE html>
    <html lang="fa" dir="rtl">
    <head>
        <meta charset="UTF-8">
        <title>چاپ نسخه <?php echo htmlspecialchars($prescription['prescription_number'], ENT_QUOTES, 'UTF-8'); ?></title>
        <style>
            body {
                font-family: Tahoma, Arial, sans-serif;
                margin: 24px;
                color: #222;
                background: #fff;
            }

            .container {
                max-width: 900px;
                margin: 0 auto;
            }

            .header {
                text-align: center;
                margin-bottom: 24px;
            }

            .header h1 {
                margin: 0 0 8px;
                font-size: 24px;
            }

            .meta {
                margin-bottom: 20px;
                line-height: 1.9;
            }

            .meta-row {
                display: flex;
                justify-content: space-between;
                gap: 16px;
                border-bottom: 1px solid #ddd;
                padding: 6px 0;
            }

            table {
                width: 100%;
                border-collapse: collapse;
                margin-top: 16px;
            }

            th, td {
                border: 1px solid #ccc;
                padding: 10px;
                text-align: center;
                font-size: 14px;
            }

            th {
                background: #f3f3f3;
            }

            .total {
                margin-top: 20px;
                text-align: left;
                font-size: 16px;
                font-weight: bold;
            }

            .footer {
                margin-top: 40px;
                display: flex;
                justify-content: space-between;
            }

            .signature {
                width: 220px;
                text-align: center;
                padding-top: 40px;
                border-top: 1px solid #333;
            }

            @media print {
                body {
                    margin: 0;
                }

                .no-print {
                    display: none;
                }
            }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>نسخه / فاکتور داروخانه</h1>
                <div>شماره نسخه: <?php echo htmlspecialchars($prescription['prescription_number'], ENT_QUOTES, 'UTF-8'); ?></div>
            </div>

            <div class="meta">
                <div class="meta-row">
                    <span>نام بیمار: <?php echo htmlspecialchars($prescription['patient_name'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <span>تاریخ نسخه: <?php echo htmlspecialchars((string) $prescription['prescription_date'], ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <div class="meta-row">
                    <span>ثبت کننده: <?php echo htmlspecialchars($prescription['technician_name'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <span>تاریخ ثبت: <?php echo htmlspecialchars((string) $prescription['created_at'], ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>ردیف</th>
                        <th>نام دارو</th>
                        <th>نام فارسی</th>
                        <th>نام ژنریک</th>
                        <th>تعداد</th>
                        <th>قیمت واحد</th>
                        <th>جمع</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($items)): ?>
                        <tr>
                            <td colspan="7">آیتمی برای این نسخه ثبت نشده است</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($items as $index => $item): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo htmlspecialchars((string) $item['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars((string) $item['name_fa'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars((string) $item['generic_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo (int) $item['quantity']; ?></td>
                                <td><?php echo number_format((float) $item['unit_price']); ?></td>
                                <td><?php echo number_format((float) $item['subtotal']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>

            <div class="total">
                مبلغ کل: <?php echo number_format((float) $prescription['total_amount']); ?>
            </div>

            <div class="footer">
                <div class="signature">امضای مسئول</div>
                <div class="signature">امضای دریافت کننده</div>
            </div>

            <div class="no-print" style="margin-top: 24px; text-align: center;">
                <button onclick="window.print()">چاپ</button>
            </div>
        </div>

        <script>
            window.onload = function () {
                window.print();
            };
        </script>
    </body>
    </html>
    <?php
} catch (Throwable $e) {
    http_response_code(500);
    echo 'خطا در چاپ نسخه: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
}
