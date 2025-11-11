<?php
// Prevent any output before PDF generation
ob_start();

require_once 'config.php';
require_once 'tcpdf-main/tcpdf.php';
requireLogin();
requireRole(ROLE_ADMIN);

try {
    // Get statistics
    $stats = [
        'total_tables' => $conn->query("SELECT COUNT(*) FROM tables")->fetchColumn(),
        'occupied_tables' => $conn->query("SELECT COUNT(*) FROM tables WHERE status = 'occupied'")->fetchColumn(),
        'total_orders' => $conn->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()")->fetchColumn(),
        'total_revenue' => $conn->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE DATE(created_at) = CURDATE()")->fetchColumn()
    ];

    // Get daily sales
    $stmt = $conn->prepare("
        SELECT 
            DATE(created_at) as date, 
            COUNT(*) as orders,
            SUM(total_amount) as total
        FROM orders
        WHERE DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY DATE(created_at)
        ORDER BY date
    ");
    $stmt->execute();
    $dailySales = $stmt->fetchAll();

    // Get popular items
    $stmt = $conn->prepare("
        SELECT mi.name, COUNT(*) as count
        FROM order_items oi
        JOIN menu_items mi ON oi.menu_item_id = mi.id
        GROUP BY mi.id, mi.name
        ORDER BY count DESC
        LIMIT 5
    ");
    $stmt->execute();
    $popularItems = $stmt->fetchAll();

    // Get recent orders with items
    $stmt = $conn->prepare("
        SELECT o.id, o.created_at, o.total_amount, t.table_number,
               GROUP_CONCAT(
                   CONCAT(oi.quantity, 'x ', mi.name, 
                         CASE WHEN oi.special_instructions IS NOT NULL 
                         THEN CONCAT(' (', oi.special_instructions, ')') 
                         ELSE '' END)
                   SEPARATOR ' | '
               ) as items
        FROM orders o
        JOIN tables t ON o.table_id = t.id
        JOIN order_items oi ON o.id = oi.order_id
        JOIN menu_items mi ON oi.menu_item_id = mi.id
        WHERE DATE(o.created_at) = CURDATE()
        GROUP BY o.id
        ORDER BY o.created_at DESC
        LIMIT 10
    ");
    $stmt->execute();
    $recentOrders = $stmt->fetchAll();

    // Create new PDF document
    class MYPDF extends TCPDF {
        // Page header
        public function Header() {
            // Logo
            $this->Image('logo.png', 15, 0, 20);
            
            // Title
            $this->SetFont('helvetica', 'B', 20);
            $this->Cell(0, 15, SITE_NAME . ' - Statistics Report', 0, false, 'C', 0, '', 0, false, 'M', 'M');
            
            // Generation time
            $this->SetFont('helvetica', 'I', 10);
            
            // Line break
            $this->Ln(20);
            
            // Add a decorative line
            $this->SetLineWidth(0.5);
            $this->SetDrawColor(200, 200, 200);
            $this->Line(10, $this->GetY(), 200, $this->GetY());
            $this->Ln(10);
        }

        // Page footer
        public function Footer() {
            $this->SetY(-15);
            $this->SetFont('helvetica', 'I', 8);
            $this->Cell(0, 10, 'Page '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(0, 10, 'Generated on: ' . date('Y-m-d H:i:s'), 0, false, 'R', 0, '', 0, false, 'M', 'M');
        }
    }

    // Create new PDF instance
    $pdf = new MYPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

    // Set document information
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor(SITE_NAME);
    $pdf->SetTitle('Statistics Report');

    // Set default header data
    $pdf->SetHeaderData(PDF_HEADER_LOGO, PDF_HEADER_LOGO_WIDTH, PDF_HEADER_TITLE, PDF_HEADER_STRING);

    // Set margins
    $pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
    $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
    $pdf->SetFooterMargin(PDF_MARGIN_FOOTER);

    // Set auto page breaks
    $pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);

    // Add a page
    $pdf->AddPage();

    // Set font
    $pdf->SetFont('helvetica', '', 12);

    // Daily Statistics Section
    $pdf->SetFillColor(41, 128, 185);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('helvetica', 'B', 14);
    $pdf->Cell(0, 10, 'Daily Statistics', 0, 1, 'L', true);
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('helvetica', '', 12);

    // Create table for daily statistics with gradient background
    $pdf->SetFillColor(240, 240, 240);
    $pdf->SetDrawColor(200, 200, 200);
    $pdf->SetLineWidth(0.3);
    
    // Table header
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->Cell(60, 10, 'Total Tables', 1, 0, 'L', true);
    $pdf->Cell(60, 10, 'Occupied Tables', 1, 0, 'L', true);
    $pdf->Cell(60, 10, "Today's Orders", 1, 0, 'L', true);
    $pdf->Ln();
    
    // Table data
    $pdf->SetFont('helvetica', '', 12);
    $pdf->Cell(60, 10, $stats['total_tables'], 1, 0, 'C', true);
    $pdf->Cell(60, 10, $stats['occupied_tables'], 1, 0, 'C', true);
    $pdf->Cell(60, 10, $stats['total_orders'], 1, 0, 'C', true);
    $pdf->Ln(20);

    // Recent Orders Section
    $pdf->SetFillColor(41, 128, 185);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('helvetica', 'B', 14);
    $pdf->Cell(0, 10, 'Recent Orders', 0, 1, 'L', true);
    $pdf->SetTextColor(0, 0, 0);

    // Create table for recent orders
    $pdf->SetFillColor(245, 245, 245);
    $pdf->SetDrawColor(220, 220, 220);
    $pdf->SetLineWidth(0.1);
    
    // Table header
    $pdf->SetFont('helvetica', 'B', 11);
    $pdf->Cell(25, 8, 'Order ID', 1, 0, 'L', true);
    $pdf->Cell(25, 8, 'Table', 1, 0, 'L', true);
    $pdf->Cell(30, 8, 'Time', 1, 0, 'L', true);
    $pdf->Cell(40, 8, 'Amount', 1, 0, 'L', true);
    $pdf->Cell(60, 8, 'Items', 1, 0, 'L', true);
    $pdf->Ln();

    // Table data
    $pdf->SetFont('helvetica', '', 10);
    $pdf->SetFillColor(255, 255, 255);
    
    foreach ($recentOrders as $order) {
        $pdf->Cell(25, 8, '#' . $order['id'], 1, 0, 'L', true);
        $pdf->Cell(25, 8, $order['table_number'], 1, 0, 'L', true);
        $pdf->Cell(30, 8, date('H:i', strtotime($order['created_at'])), 1, 0, 'L', true);
        $pdf->Cell(40, 8, '₹' . number_format($order['total_amount'], 2), 1, 0, 'L', true);
        $pdf->Cell(60, 8, $order['items'], 1, 0, 'L', true);
        $pdf->Ln();
    }
    
    $pdf->Ln(20);

    // Daily Sales Section
    $pdf->SetFillColor(41, 128, 185);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('helvetica', 'B', 14);
    $pdf->Cell(0, 10, 'Daily Sales (Last 7 Days)', 0, 1, 'L', true);
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('helvetica', '', 12);

    // Create table for daily sales
    $pdf->SetFillColor(240, 240, 240);
    $pdf->SetDrawColor(200, 200, 200);
    $pdf->SetLineWidth(0.3);
    
    // Table header
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->Cell(40, 10, 'Date', 1, 0, 'L', true);
    $pdf->Cell(40, 10, 'Orders', 1, 0, 'C', true);
    $pdf->Cell(50, 10, 'Revenue', 1, 0, 'C', true);
    $pdf->Cell(50, 10, 'Avg. Order', 1, 0, 'C', true);
    $pdf->Ln();

    // Table data
    $pdf->SetFont('helvetica', '', 12);
    foreach ($dailySales as $sale) {
        $pdf->Cell(40, 10, date('M d, Y', strtotime($sale['date'])), 1, 0, 'L');
        $pdf->Cell(40, 10, $sale['orders'], 1, 0, 'C');
        $pdf->Cell(50, 10, '₹' . number_format($sale['total'], 2), 1, 0, 'C');
        $pdf->Cell(50, 10, '₹' . number_format($sale['total'] / $sale['orders'], 2), 1, 0, 'C');
        $pdf->Ln();
    }
    $pdf->Ln(20);

    // Popular Items Section
    $pdf->SetFillColor(41, 128, 185);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('helvetica', 'B', 14);
    $pdf->Cell(0, 10, 'Popular Items', 0, 1, 'L', true);
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('helvetica', '', 12);

    // Create table for popular items
    $pdf->SetFillColor(240, 240, 240);
    $pdf->SetDrawColor(200, 200, 200);
    $pdf->SetLineWidth(0.3);
    
    // Table header
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->Cell(120, 10, 'Item Name', 1, 0, 'L', true);
    $pdf->Cell(60, 10, 'Order Count', 1, 0, 'C', true);
    $pdf->Ln();

    // Table data
    $pdf->SetFont('helvetica', '', 12);
    foreach ($popularItems as $item) {
        $pdf->Cell(120, 10, $item['name'], 1, 0, 'L');
        $pdf->Cell(60, 10, $item['count'], 1, 0, 'C');
        $pdf->Ln();
    }

    // Add a decorative line at the bottom
    $pdf->Ln(10);
    $pdf->SetLineWidth(0.5);
    $pdf->SetDrawColor(200, 200, 200);
    $pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());

    // Clear any previous output
    ob_end_clean();

    // Output the PDF
    $pdf->Output('ServeEase_Statistics_Report.pdf', 'D');

} catch (Exception $e) {
    // Clear any previous output
    ob_end_clean();
    
    // Log the error
    error_log("PDF Generation Error: " . $e->getMessage());
    
    // Redirect with error message
    $_SESSION['error'] = "Error generating PDF report. Please try again.";
    header('Location: index.php');
    exit();
} 